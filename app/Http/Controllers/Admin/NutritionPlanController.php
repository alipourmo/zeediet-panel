<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanVersion;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NutritionPlanController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $request->validate([
            'status' => ['nullable', Rule::in(NutritionPlan::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $plans = NutritionPlan::query()->with(['client', 'nutritionist', 'latestVersion'])
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhereHas('client', fn (Builder $client) => $client->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')
                            ->orWhere('file_number', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('updated_at')->paginate(15)->withQueryString();

        $counts = [
            'draft' => NutritionPlan::where('status', 'draft')->count(),
            'published' => NutritionPlan::where('status', 'published')->count(),
            'archived' => NutritionPlan::where('status', 'archived')->count(),
        ];

        return view('admin.nutrition-plans.index', compact('plans', 'status', 'search', 'counts'));
    }

    public function create(): View
    {
        $clientId = request()->session()->getOldInput('client_id');
        $initialClient = $clientId ? Client::where('status', 'active')->find($clientId) : null;

        return view('admin.nutrition-plans.create', compact('initialClient'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validatePlan($request);
        $client = Client::whereKey($data['client_id'])->where('status', 'active')->firstOrFail();

        $plan = DB::transaction(function () use ($data, $client, $request, $audit): NutritionPlan {
            $plan = NutritionPlan::create([
                'client_id' => $client->id,
                'nutritionist_id' => $request->user()->id,
                'title' => $data['title'],
                'status' => 'draft',
            ]);
            $version = $plan->versions()->create([
                'version_number' => 1,
                'content' => $data['content'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $audit->record('nutrition_plans.created', $plan, [], [
                'client_id' => $client->id,
                'version_id' => $version->id,
                'version_number' => 1,
                'status' => 'draft',
            ]);

            return $plan;
        });

        return redirect()->route('admin.nutrition-plans.show', $plan)->with('status', 'پیش‌نویس برنامه غذایی و نسخه نخست ثبت شد.');
    }

    public function show(NutritionPlan $plan): View
    {
        return view('admin.nutrition-plans.show', ['plan' => $plan->load(['client', 'nutritionist', 'versions.creator'])]);
    }

    public function addVersion(NutritionPlan $plan, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validatePlan($request, false);

        DB::transaction(function () use ($plan, $request, $data, $audit): void {
            $locked = NutritionPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'archived', 422, 'برای برنامه بایگانی‌شده نسخه جدید ثبت نمی‌شود.');
            $lastVersion = NutritionPlanVersion::where('plan_id', $locked->id)->max('version_number') ?? 0;
            $nextVersion = $lastVersion + 1;
            $old = ['title' => $locked->title, 'status' => $locked->status, 'published_at' => $locked->published_at?->toDateTimeString()];

            $version = $locked->versions()->create([
                'version_number' => $nextVersion,
                'content' => $data['content'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $locked->update([
                'title' => $data['title'],
                'status' => 'draft',
                'published_at' => null,
            ]);
            $audit->record('nutrition_plans.version_created', $locked, $old, [
                'title' => $locked->title,
                'version_id' => $version->id,
                'version_number' => $nextVersion,
                'status' => 'draft',
            ]);
        });

        return redirect()->route('admin.nutrition-plans.show', $plan)->with('status', 'نسخه تازه به‌صورت پیش‌نویس ثبت شد؛ برای انتشار، آن را جداگانه منتشر کنید.');
    }

    public function publish(NutritionPlan $plan, Request $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($plan, $request, $audit): void {
            $locked = NutritionPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'archived', 422, 'برنامه بایگانی‌شده قابل انتشار نیست.');
            abort_unless($locked->status === 'draft', 422, 'فقط پیش‌نویس برنامه قابل انتشار است.');
            abort_unless($locked->versions()->exists(), 422, 'برای انتشار، ابتدا یک نسخه ثبت کنید.');
            $old = ['status' => $locked->status, 'published_at' => $locked->published_at?->toDateTimeString()];
            $locked->update(['status' => 'published', 'published_at' => now()]);
            $audit->record('nutrition_plans.published', $locked, $old, [
                'status' => 'published',
                'published_at' => $locked->published_at?->toDateTimeString(),
                'latest_version' => $locked->versions()->max('version_number'),
            ]);
        });

        return back()->with('status', 'نسخه جاری برنامه غذایی منتشر شد.');
    }

    private function validatePlan(Request $request, bool $requireClient = true): array
    {
        return $request->validate([
            'client_id' => [$requireClient ? 'required' : 'nullable', 'integer', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:50000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
