<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'active';
        $search = trim($filters['q'] ?? '');
        $packages = Package::query()->with('services')->withCount('clientPackages')
            ->when($status !== 'all', fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $match) use ($search): void {
                $match->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('services', fn (Builder $service) => $service->where('name', 'like', '%'.$search.'%'));
            }))
            ->orderBy('name')->paginate(15)->withQueryString();

        $summary = [
            'active' => Package::where('is_active', true)->count(),
            'inactive' => Package::where('is_active', false)->count(),
            'assignments' => \App\Models\ClientPackage::where('status', 'active')->count(),
        ];

        return view('admin.packages.index', compact('packages', 'status', 'search', 'summary'));
    }

    public function show(Package $package): View
    {
        $package->load('services.category');
        $assignments = $package->clientPackages()->with('client')
            ->withSum('transactions', 'sessions')
            ->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('admin.packages.show', compact('package', 'assignments'));
    }

    public function create(): View
    {
        $services = Service::with('category')->where('is_active', true)->orderBy('name')->get();

        return view('admin.packages.form', ['package' => null, 'services' => $services, 'editing' => false]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $services = Service::whereIn('id', $data['service_ids'])->where('is_active', true)->get();
        abort_if($services->count() !== count(array_unique($data['service_ids'])), 422, 'یک یا چند خدمت انتخاب‌شده فعال نیست.');

        $package = DB::transaction(function () use ($data, $services, $audit): Package {
            $package = Package::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'total_sessions' => $data['total_sessions'],
                'price' => $data['price'],
                'validity_days' => null,
                'is_active' => true,
            ]);
            $package->services()->sync($services->modelKeys());
            $audit->record('packages.created', $package, [], [
                'name' => $package->name,
                'total_sessions' => $package->total_sessions,
                'price' => $package->getRawOriginal('price'),
                'service_ids' => $services->modelKeys(),
            ]);

            return $package;
        });

        return redirect()->route('admin.packages.index')->with('status', 'بسته خدماتی ثبت شد.');
    }

    public function edit(Package $package): View
    {
        abort_if($package->clientPackages()->exists(), 422, 'بسته دارای Snapshot مراجع است و قابل ویرایش نیست.');
        $services = Service::query()->with('category')->where('is_active', true)
            ->orWhereHas('packages', fn (Builder $query) => $query->whereKey($package->id))
            ->orderBy('name')->get();
        $package->load('services');

        return view('admin.packages.form', compact('package', 'services') + ['editing' => true]);
    }

    public function update(Package $package, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $services = Service::whereIn('id', $data['service_ids'])
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereHas('packages', fn (Builder $packages) => $packages->whereKey($package->id)))
            ->get();
        abort_if($services->count() !== count(array_unique($data['service_ids'])), 422, 'خدمت غیرفعال و انتخاب‌نشده را نمی‌توان به بسته افزود.');

        DB::transaction(function () use ($package, $data, $services, $audit): void {
            $locked = Package::whereKey($package->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->clientPackages()->exists(), 422, 'بسته‌ای که برای مراجع ثبت شده قابل ویرایش نیست؛ ابتدا آن را غیرفعال کنید و بسته تازه بسازید.');
            $old = ['name' => $locked->name, 'total_sessions' => $locked->total_sessions, 'price' => $locked->getRawOriginal('price')];
            $locked->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'total_sessions' => $data['total_sessions'],
                'price' => $data['price'],
            ]);
            $locked->services()->sync($services->modelKeys());
            $audit->record('packages.updated', $locked, $old, [
                'name' => $locked->name,
                'total_sessions' => $locked->total_sessions,
                'price' => $locked->getRawOriginal('price'),
                'service_ids' => $services->modelKeys(),
            ]);
        });

        return redirect()->route('admin.packages.index')->with('status', 'بسته خدماتی به‌روزرسانی شد.');
    }

    public function toggleStatus(Package $package, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($package, $audit): void {
            $locked = Package::whereKey($package->id)->lockForUpdate()->firstOrFail();
            $old = $locked->is_active;
            $locked->update(['is_active' => ! $old]);
            $audit->record('packages.status_changed', $locked, ['is_active' => $old], ['is_active' => $locked->is_active]);
        });

        return back()->with('status', 'وضعیت بسته تغییر کرد.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'total_sessions' => ['required', 'integer', 'min:1', 'max:1000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['required', 'integer', 'distinct', 'exists:services,id'],
        ]);
    }
}
