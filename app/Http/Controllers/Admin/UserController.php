<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $users = User::with('roles')->when($search !== '', function (Builder $query) use ($search): void {
            $query->where(fn (Builder $q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('mobile', 'like', '%'.$search.'%'));
        })->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(Request $request): View
    {
        $roles = Role::query()
            ->when(! $request->user()->hasRole('admin'), fn (Builder $query) => $query->where('name', '!=', 'admin'))
            ->orderBy('display_name')->get();

        return view('admin.users.create', compact('roles'));
    }

    public function edit(User $user, Request $request): View
    {
        $roles = Role::query()
            ->when(! $request->user()->hasRole('admin'), fn (Builder $query) => $query->where('name', '!=', 'admin'))
            ->orderBy('display_name')->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(User $user, Request $request, AuditLogger $audit): RedirectResponse
    {
        $mobile = MobileNumber::normalize((string) $request->input('mobile', $user->mobile));
        $request->merge(['mobile' => $mobile]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'regex:/^\\+?[0-9]{8,15}$/', Rule::unique('users', 'mobile')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);

        $roleIds = array_map('intval', $data['role_ids']);
        $clientProfile = Client::where('user_id', $user->id)->first();
        if ($clientProfile) {
            $clientRoleId = (int) Role::where('name', 'client')->value('id');
            abort_unless($roleIds === [$clientRoleId], 422, 'نقش حساب متصل به پرونده باید «مراجع» بماند.');
            abort_unless($data['mobile'] === $clientProfile->mobile, 422, 'شماره موبایل حساب مراجع را از فرم پرونده ویرایش کنید تا اتصال حفظ شود.');
        }
        $adminRoleId = (int) Role::where('name', 'admin')->value('id');
        if (! $request->user()->hasRole('admin') && in_array($adminRoleId, $roleIds, true)) {
            abort(403);
        }
        if ($user->is($request->user()) && $user->roles()->pluck('roles.id')->sort()->values()->all() !== collect($roleIds)->sort()->values()->all()) {
            abort(422, 'برای جلوگیری از قفل‌شدن دسترسی، نقش حساب خودتان را تغییر ندهید.');
        }
        if ($user->is_active && $user->hasRole('admin') && ! in_array($adminRoleId, $roleIds, true)) {
            $anotherActiveAdmin = User::where('is_active', true)->where('id', '!=', $user->id)
                ->whereHas('roles', fn (Builder $query) => $query->where('name', 'admin'))->exists();
            abort_unless($anotherActiveAdmin, 422, 'آخرین مدیر فعال را نمی‌توان از نقش مدیر خارج کرد.');
        }

        DB::transaction(function () use ($user, $data, $roleIds, $audit): void {
            $old = ['name' => $user->name, 'email' => $user->email, 'role_ids' => $user->roles()->pluck('roles.id')->all()];
            $user->update(['name' => $data['name'], 'mobile' => $data['mobile'], 'email' => $data['email'] ?? null]);
            $user->roles()->sync($roleIds);
            $audit->record('users.updated', $user, $old, ['name' => $user->name, 'email' => $user->email, 'role_ids' => $roleIds]);
        });

        return redirect()->route('admin.users.index')->with('status', 'اطلاعات کاربر و نقش‌های او به‌روزرسانی شد.');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $mobile = MobileNumber::normalize((string) $request->input('mobile'));
        $request->merge(['mobile' => $mobile]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'regex:/^\+?[0-9]{8,15}$/', 'unique:users,mobile'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ], [
            'role_ids.required' => 'حداقل یک نقش انتخاب کنید.',
            'mobile.regex' => 'شماره موبایل را با کد کشور یا به شکل معتبر وارد کنید.',
        ]);

        $adminRoleId = Role::where('name', 'admin')->value('id');
        if (! $request->user()->hasRole('admin') && in_array((int) $adminRoleId, array_map('intval', $data['role_ids']), true)) {
            abort(403);
        }

        $temporaryPassword = Str::password(20, symbols: false);
        $user = DB::transaction(function () use ($data, $temporaryPassword, $audit): User {
            $user = User::create([
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => $data['email'] ?? null,
                'password' => $temporaryPassword,
                'is_active' => true,
                'force_password_change' => true,
            ]);
            $user->roles()->sync($data['role_ids']);
            $audit->record('users.created', $user, [], [
                'role_ids' => array_map('intval', $data['role_ids']),
            ]);

            return $user;
        });

        return redirect()->route('admin.users.index')
            ->with('status', 'کاربر ساخته شد. رمز موقت فقط اکنون نمایش داده می‌شود؛ آن را امن به کاربر برسانید.')
            ->with('temporary_password', $temporaryPassword);
    }

    public function toggleStatus(User $user, Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'نمی‌توانید وضعیت حساب خودتان را تغییر دهید.');

        if ($user->is_active && $user->hasRole('admin')) {
            $otherActiveAdmins = User::where('is_active', true)
                ->where('id', '!=', $user->id)
                ->whereHas('roles', fn (Builder $query) => $query->where('name', 'admin'))
                ->exists();
            abort_unless($otherActiveAdmins, 422, 'آخرین مدیر فعال را نمی‌توان غیرفعال کرد.');
        }

        DB::transaction(function () use ($user, $audit): void {
            $old = $user->is_active;
            $user->forceFill(['is_active' => ! $old])->save();
            $audit->record('users.status_changed', $user, ['is_active' => $old], ['is_active' => $user->is_active]);
        });

        return back()->with('status', $user->is_active ? 'حساب فعال شد.' : 'حساب غیرفعال شد.');
    }

    public function resetPassword(User $user, AuditLogger $audit): RedirectResponse
    {
        $temporaryPassword = Str::password(20, symbols: false);
        DB::transaction(function () use ($user, $temporaryPassword, $audit): void {
            $user->forceFill(['password' => $temporaryPassword, 'force_password_change' => true])->save();
            $audit->record('users.password_reset', $user, [], ['force_password_change' => true]);
        });

        return back()->with('status', 'رمز موقت بازنشانی شد؛ فقط اکنون نمایش داده می‌شود.')
            ->with('temporary_password', $temporaryPassword);
    }
}
