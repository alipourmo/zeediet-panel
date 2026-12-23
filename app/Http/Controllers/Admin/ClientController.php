<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'active');
        $allowedStatuses = ['active', 'inactive', 'archived'];
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([...$allowedStatuses, 'all'])],
        ]);

        $clients = Client::query()
            ->when(in_array($status, $allowedStatuses, true), fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('file_number', 'like', '%'.$search.'%')
                        ->orWhere('mobile', 'like', '%'.$search.'%')
                        ->orWhere('national_code', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('admin.clients.index', compact('clients', 'search', 'status'));
    }

    public function create(): View
    {
        return view('admin.clients.form', ['client' => new Client(), 'editing' => false, 'profileExtended' => Schema::hasTable('client_documents')]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge([
            'mobile' => MobileNumber::normalize((string) $request->input('mobile')),
            'national_code' => $request->filled('national_code') ? MobileNumber::digits((string) $request->input('national_code')) : null,
        ]);

        $data = $request->validate($this->rules());
        $client = DB::transaction(function () use ($data, $request, $audit): Client {
            $client = Client::create([
                ...$data,
                'file_number' => 'TMP'.Str::upper(Str::random(12)),
                'registration_date' => now()->toDateString(),
                'status' => 'active',
                'created_by' => $request->user()->id,
            ]);
            $client->forceFill(['file_number' => 'ZD'.str_pad((string) $client->id, 8, '0', STR_PAD_LEFT)])->save();
            $audit->record('clients.created', $client, [], ['client_id' => $client->id]);

            return $client;
        });

        return redirect()->route(
            $request->user()->hasPermissionTo('clients.view') ? 'admin.clients.show' : 'admin.clients.create',
            $request->user()->hasPermissionTo('clients.view') ? ['client' => $client] : []
        )->with('status', 'پرونده مراجع ساخته شد.');
    }

    public function createPortalAccount(Client $client, Request $request, AuditLogger $audit): RedirectResponse
    {
        $temporaryPassword = Str::password(20, symbols: false);
        DB::transaction(function () use ($client, $temporaryPassword, $audit): User {
            $lockedClient = Client::whereKey($client->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedClient->status === 'active', 422, 'فقط پرونده فعال می‌تواند به پنل مراجع متصل شود.');
            abort_unless($lockedClient->user_id === null, 422, 'برای این پرونده قبلاً حساب پنل ساخته شده است.');
            if (User::where('mobile', $lockedClient->mobile)->exists()) {
                throw ValidationException::withMessages(['portal_account' => 'این موبایل قبلاً برای حساب کاربری استفاده شده است؛ ابتدا حساب موجود را بررسی کنید.']);
            }

            $clientRole = Role::where('name', 'client')->firstOrFail();
            $user = User::create([
                'name' => $lockedClient->full_name,
                'mobile' => $lockedClient->mobile,
                'password' => $temporaryPassword,
                'is_active' => true,
                'force_password_change' => true,
            ]);
            $user->roles()->sync([$clientRole->id]);
            $lockedClient->update(['user_id' => $user->id]);
            $audit->record('client_portal.account_created', $lockedClient, [], [
                'user_id' => $user->id,
                'role' => 'client',
            ]);
            $audit->record('users.created_for_client_portal', $user, [], ['client_id' => $lockedClient->id]);

            return $user;
        });

        return redirect()->route('admin.clients.show', $client)
            ->with('status', 'حساب پنل مراجع ساخته شد؛ رمز موقت فقط اکنون نمایش داده می‌شود و در ورود نخست باید تغییر کند.')
            ->with('temporary_password', $temporaryPassword);
    }

    public function show(Client $client, Request $request): View
    {
        $viewer = $request->user();
        $profileExtended = Schema::hasTable('client_documents');
        $tabs = ['specs' => 'مشخصات', 'info' => 'اطلاعات'];
        if ($viewer->hasPermissionTo('appointments.view')) {
            $tabs['appointments'] = 'نوبت‌ها';
        }
        if ($viewer->hasPermissionTo('clients.notes.manage') || $viewer->hasPermissionTo('clients.view_sensitive') || $viewer->hasRole('admin')) {
            $tabs['history'] = 'شرح حال';
        }
        if ($viewer->hasPermissionTo('assessments.view')) {
            $tabs['assessments'] = 'آنالیزها';
        }
        if ($viewer->hasPermissionTo('clients.view_sensitive')) {
            $tabs['labs'] = 'آزمایش‌ها';
            $tabs['documents'] = 'مدارک';
        }
        if ($viewer->hasPermissionTo('nutrition_plans.view')) {
            $tabs['plans'] = 'برنامه‌ها';
        }
        if ($viewer->hasPermissionTo('finance.view')) {
            $tabs['invoices'] = 'پرداخت‌ها';
        }
        $tab = (string) $request->query('tab', 'specs');
        abort_unless(isset($tabs[$tab]), 403);
        $records = match ($tab) {
            'appointments' => $client->appointments()->orderByDesc('appointment_date')->orderByDesc('start_time')->paginate(15)->withQueryString(),
            'assessments' => \App\Models\BodyAssessment::where('client_id', $client->id)->latest('assessment_date')->paginate(15)->withQueryString(),
            'plans' => \App\Models\NutritionPlan::where('client_id', $client->id)->latest()->paginate(15)->withQueryString(),
            'invoices' => \App\Models\Invoice::where('client_id', $client->id)->latest()->paginate(15)->withQueryString(),
            'labs', 'documents' => $profileExtended ? $client->documents()
                ->where('category', $tab === 'labs' ? 'lab' : 'document')
                ->latest()->paginate(15)->withQueryString() : null,
            default => null,
        };
        $notes = $client->notes()->with('author')->where(function (Builder $query) use ($viewer): void {
            $query->where('note_type', 'general');
            if ($viewer->hasPermissionTo('clients.view_sensitive')) {
                $query->orWhere('note_type', 'medical');
            }
            if ($viewer->hasRole('admin')) {
                $query->orWhere('note_type', 'private');
            } else {
                $query->orWhere(fn (Builder $private) => $private->where('note_type', 'private')->where('user_id', $viewer->id));
            }
        })->latest()->paginate(10);

        return view('admin.clients.show', [
            'client' => $client->load(['user', 'creator'])->loadCount('appointments'),
            'notes' => $notes,
            'tabs' => $tabs,
            'tab' => $tab,
            'records' => $records,
            'profileExtended' => $profileExtended,
            'sensitiveNotes' => $viewer->hasPermissionTo('clients.view_sensitive'),
        ]);
    }

    public function edit(Client $client): View
    {
        return view('admin.clients.form', ['client' => $client, 'editing' => true, 'profileExtended' => Schema::hasTable('client_documents')]);
    }

    public function update(Client $client, Request $request, AuditLogger $audit): RedirectResponse
    {
        $canViewClientMobile = $request->user()->hasPermissionTo('clients.view');
        $request->merge([
            'mobile' => $canViewClientMobile
                ? MobileNumber::normalize((string) $request->input('mobile'))
                : $client->mobile,
            'national_code' => $request->filled('national_code') ? MobileNumber::digits((string) $request->input('national_code')) : null,
        ]);
        $data = $request->validate($this->rules($client));
        if (! $canViewClientMobile) {
            unset($data['mobile']);
        }
        $beforeKeys = array_keys($data);

        DB::transaction(function () use ($client, $data, $audit, $beforeKeys): void {
            $lockedClient = Client::whereKey($client->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $lockedClient->status;
            $oldMobile = $lockedClient->mobile;
            $lockedClient->loadMissing('user');
            $lockedClient->update($data);
            if ($lockedClient->user && $oldMobile !== $lockedClient->mobile) {
                $lockedClient->user->update(['mobile' => $lockedClient->mobile]);
                $audit->record('client_portal.mobile_synced', $lockedClient->user, [], ['client_id' => $lockedClient->id, 'mobile_changed' => true]);
            }
            if ($lockedClient->user && $oldStatus !== $lockedClient->status) {
                $lockedClient->user->update(['is_active' => $lockedClient->status === 'active']);
                $audit->record('client_portal.account_status_synced', $lockedClient->user, [], [
                    'client_id' => $lockedClient->id,
                    'is_active' => $lockedClient->status === 'active',
                ]);
            }
            $audit->record('clients.updated', $lockedClient, [], ['fields_changed' => $beforeKeys]);
        });

        $destination = $canViewClientMobile
            ? route('admin.clients.show', $client)
            : route('admin.clients.edit', $client);

        return redirect($destination)->with('status', 'پرونده مراجع به‌روزرسانی شد.');
    }

    public function storeNote(Client $client, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'note_type' => ['required', Rule::in(['general', 'medical', 'private'])],
            'content' => ['required', 'string', 'min:2', 'max:10000'],
        ]);

        if (in_array($data['note_type'], ['medical', 'private'], true)) {
            abort_unless($request->user()->hasPermissionTo('clients.view_sensitive'), 403);
        }

        DB::transaction(function () use ($client, $request, $data, $audit): void {
            $note = $client->notes()->create([
                'user_id' => $request->user()->id,
                'note_type' => $data['note_type'],
                'content' => $data['content'],
            ]);
            $audit->record('clients.note_added', $note, [], ['client_id' => $client->id, 'note_type' => $note->note_type]);
        });

        return back()->with('status', 'یادداشت در پرونده ثبت شد.');
    }

    public function search(Request $request): JsonResponse
    {
        $viewer = $request->user();
        $clientOnly = $viewer->hasRole('client') && ! $viewer->hasRole('admin') && ! $viewer->hasPermissionTo('dashboard.view');
        $canViewFull = $viewer->hasPermissionTo('clients.view');
        abort_unless(! $clientOnly && ($canViewFull || $viewer->hasPermissionTo('clients.lookup')), 403);
        $term = trim((string) $request->query('q', ''));
        $request->validate(['q' => ['nullable', 'string', 'max:80']]);
        if (mb_strlen($term) < 2) {
            return response()->json(['data' => []]);
        }

        $clients = Client::where('status', 'active')
            ->where(function (Builder $query) use ($term, $canViewFull): void {
                $query->where('first_name', 'like', '%'.$term.'%')
                    ->orWhere('last_name', 'like', '%'.$term.'%')
                    ->orWhere('file_number', 'like', '%'.$term.'%');
                if ($canViewFull) {
                    $query->orWhere('mobile', 'like', '%'.MobileNumber::normalize($term).'%');
                }
            })
            ->orderBy('last_name')->limit(10)->get($canViewFull
                ? ['id', 'first_name', 'last_name', 'mobile', 'file_number']
                : ['id', 'first_name', 'last_name', 'file_number']);

        return response()->json(['data' => $clients->map(fn (Client $client): array => [
            'id' => $client->id,
            'label' => $client->full_name,
            'mobile' => $canViewFull ? $client->mobile : null,
            'file_number' => $client->file_number,
        ])]);
    }

    private function rules(?Client $client = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'mobile' => [
                'required',
                'regex:/^\+?[0-9]{8,15}$/',
                Rule::unique('clients', 'mobile')->ignore($client?->id),
                ...($client?->user_id ? [Rule::unique('users', 'mobile')->ignore($client->user_id)] : []),
            ],
            'national_code' => ['nullable', 'regex:/^[0-9]{10}$/'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'referral_source' => ['nullable', 'string', 'max:100'],
            ...(Schema::hasTable('client_documents') ? [
                'email' => ['nullable', 'email', 'max:255'],
                'landline' => ['nullable', 'string', 'max:30'],
                'passport' => ['nullable', 'string', 'max:50'],
                'education' => ['nullable', 'string', 'max:100'],
                'marital_status' => ['nullable', Rule::in(['single', 'married', 'other'])],
                'occupation' => ['nullable', 'string', 'max:100'],
                'city' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:2000'],
            ] : []),
            'status' => [$client ? 'required' : 'sometimes', Rule::in(['active', 'inactive', 'archived'])],
        ];
    }
}
