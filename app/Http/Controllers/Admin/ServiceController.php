<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\BodyRegion;
use App\Models\ServiceCategory;
use App\Models\ServicePrice;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceController extends Controller
{
    private const DEFAULT_PRICE = '1000000.00';

    public function index(): View
    {
        $services = Service::with(['category.parent', 'bodyRegions', 'prices' => fn ($relation) => $this->currentPriceQuery($relation->getQuery())])
            ->orderBy('name')->paginate(20);

        return view('admin.services.index', compact('services') + [
            'appointmentResources' => $this->appointmentResources(),
            'serviceTypes' => Service::TYPES,
            'deliveryModes' => Service::DELIVERY_MODES,
        ]);
    }

    public function create(): View
    {
        return view('admin.services.form', [
            'service' => new Service(),
            'currentPrice' => self::DEFAULT_PRICE,
            'editing' => false,
            'categories' => $this->categories(),
            'bodyRegions' => BodyRegion::orderBy('sort_order')->orderBy('name')->get(),
            'serviceTypes' => Service::TYPES,
            'deliveryModes' => Service::DELIVERY_MODES,
            'appointmentResources' => $this->appointmentResources(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $this->assertLeafCategory((int) $data['category_id']);
        $normalizedPrice = $this->normalizedOptionalPrice($data['price'] ?? self::DEFAULT_PRICE) ?? self::DEFAULT_PRICE;

        $service = DB::transaction(function () use ($data, $normalizedPrice, $request, $audit): Service {
            $service = Service::create([
                'code' => $data['code'] ?? null,
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'service_type' => $data['service_type'],
                'delivery_mode' => $data['delivery_mode'] ?? null,
                'description' => $data['description'] ?? null,
                'duration_minutes' => $data['duration_minutes'] ?? null,
                'requires_operator' => (bool) ($data['requires_operator'] ?? false),
                'requires_specialist' => (bool) ($data['requires_specialist'] ?? false),
                'is_active' => true,
            ]);
            $service->bodyRegions()->sync($data['body_region_ids'] ?? []);
            if ($normalizedPrice !== null) {
                ServicePrice::create([
                    'service_id' => $service->id,
                    'price' => $normalizedPrice,
                    'created_by' => $request->user()->id,
                    'effective_from' => today()->toDateString(),
                ]);
            }
            $audit->record('services.created', $service, [], [
                'service_id' => $service->id,
                'code' => $service->code,
                'category_id' => $service->category_id,
                'service_type' => $service->service_type,
                'price_toman' => $normalizedPrice,
            ]);

            return $service;
        });

        return redirect()->route('admin.services.index')->with('status', 'خدمت ثبت شد؛ تعرفه اولیه مصوب یک‌میلیون تومان است و قابل ویرایش خواهد بود.');
    }

    public function edit(Service $service): View
    {
        $service->load(['category.parent', 'bodyRegions']);
        $currentPrice = $service->currentPrice()?->getRawOriginal('price') ?? self::DEFAULT_PRICE;

        return view('admin.services.form', compact('service', 'currentPrice') + [
            'editing' => true,
            'serviceReferences' => $this->references($service),
            'categories' => $this->categories(),
            'bodyRegions' => BodyRegion::orderBy('sort_order')->orderBy('name')->get(),
            'serviceTypes' => Service::TYPES,
            'deliveryModes' => Service::DELIVERY_MODES,
            'appointmentResources' => $this->appointmentResources(),
        ]);
    }

    public function update(Service $service, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate($this->rules($service));
        $this->assertLeafCategory((int) $data['category_id']);
        $normalizedPrice = $this->normalizedOptionalPrice($data['price'] ?? null);

        $service->loadMissing(['category', 'bodyRegions']);
        DB::transaction(function () use ($service, $data, $normalizedPrice, $request, $audit): void {
            $oldPrice = $service->currentPrice()?->getRawOriginal('price');
            $old = [
                'code' => $service->code,
                'name' => $service->name,
                'category_id' => $service->category_id,
                'service_type' => $service->service_type,
                'delivery_mode' => $service->delivery_mode,
                'body_region_ids' => $service->bodyRegions->modelKeys(),
                'duration_minutes' => $service->duration_minutes,
                'requires_operator' => $service->requires_operator,
                'requires_specialist' => $service->requires_specialist,
                'price_toman' => $oldPrice,
            ];
            $service->update([
                'code' => $data['code'] ?? null,
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'service_type' => $data['service_type'],
                'delivery_mode' => $data['delivery_mode'] ?? null,
                'description' => $data['description'] ?? null,
                'duration_minutes' => $data['duration_minutes'] ?? null,
                'requires_operator' => (bool) ($data['requires_operator'] ?? false),
                'requires_specialist' => (bool) ($data['requires_specialist'] ?? false),
            ]);
            $service->bodyRegions()->sync($data['body_region_ids'] ?? []);
            if ($normalizedPrice !== null) {
                $this->applyPrice($service, $normalizedPrice, $request->user()->id);
            }
            $audit->record('services.updated', $service, $old, [
                'code' => $service->code,
                'name' => $service->name,
                'category_id' => $service->category_id,
                'service_type' => $service->service_type,
                'delivery_mode' => $service->delivery_mode,
                'body_region_ids' => $service->bodyRegions()->pluck('body_regions.id')->all(),
                'duration_minutes' => $service->duration_minutes,
                'requires_operator' => $service->requires_operator,
                'requires_specialist' => $service->requires_specialist,
                'price_toman' => $normalizedPrice ?? $oldPrice,
            ]);
        });

        return redirect()->route('admin.services.index')->with('status', 'اطلاعات خدمت به‌روزرسانی شد.');
    }

    public function toggleStatus(Service $service, Request $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($service, $request, $audit): void {
            $old = $service->is_active;
            $service->update(['is_active' => ! $old]);
            $audit->record('services.status_changed', $service, ['is_active' => $old], ['is_active' => $service->is_active]);
        });

        return back()->with('status', $service->is_active ? 'خدمت فعال شد.' : 'خدمت غیرفعال شد.');
    }

    public function destroy(Service $service, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($service, $audit): void {
            $locked = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($this->references($locked) !== []) {
                throw ValidationException::withMessages([
                    'service_delete' => 'این خدمت در نوبت، دستگاه، بسته یا جلسه استفاده شده است. برای حفظ سوابق آن را غیرفعال کنید.',
                ]);
            }

            $audit->record('services.deleted', $locked, [
                'name' => $locked->name,
                'code' => $locked->code,
                'category_id' => $locked->category_id,
                'service_type' => $locked->service_type,
                'is_active' => $locked->is_active,
                'prices' => $locked->prices()->get(['price', 'effective_from', 'effective_to'])->toArray(),
            ]);
            $locked->delete();
        });

        return redirect()->route('admin.services.index')->with('status', 'خدمت حذف شد.');
    }

    private function references(Service $service): array
    {
        $tables = [
            'appointment_services' => 'نوبت‌ها',
            'device_services' => 'دستگاه‌ها',
            'package_services' => 'بسته‌ها',
            'device_sessions' => 'جلسات دستگاه',
        ];

        return array_filter($tables, fn (string $label, string $table): bool =>
            DB::table($table)->where('service_id', $service->id)->exists(), ARRAY_FILTER_USE_BOTH);
    }

    private function rules(?Service $service = null): array
    {
        return [
            'code' => ['nullable', 'string', 'max:40', 'alpha_dash', $service ? Rule::unique('services', 'code')->ignore($service->id) : Rule::unique('services', 'code')],
            'category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'service_type' => ['required', Rule::in(array_keys(Service::TYPES))],
            'delivery_mode' => ['nullable', Rule::in(array_keys(Service::DELIVERY_MODES))],
            'description' => ['nullable', 'string', 'max:3000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'price' => ['nullable', 'regex:/^[0-9]{1,13}(?:\.[0-9]{1,2})?$/'],
            'requires_operator' => ['sometimes', 'boolean'],
            'requires_specialist' => ['sometimes', 'boolean'],
            'body_region_ids' => ['nullable', 'array'],
            'body_region_ids.*' => ['integer', 'distinct', 'exists:body_regions,id'],
        ];
    }

    private function assertLeafCategory(int $categoryId): void
    {
        abort_unless(
            ServiceCategory::whereKey($categoryId)
                ->whereDoesntHave('children')
                ->whereIn('appointment_resource', ServiceCategory::APPOINTMENT_RESOURCES)
                ->exists(),
            422,
            'یک زیردسته انتهایی با منبع زمان‌بندی معتبر انتخاب کنید.',
        );
    }

    private function categories()
    {
        return ServiceCategory::with('parent')
            ->whereDoesntHave('children')
            ->whereIn('appointment_resource', ServiceCategory::APPOINTMENT_RESOURCES)
            ->orderBy('parent_id')->orderBy('sort_order')->orderBy('name')
            ->get()
            ->mapWithKeys(fn (ServiceCategory $category): array => [
                $category->id => trim(($category->parent?->name ? $category->parent->name.' / ' : '').$category->name),
            ]);
    }

    private function normalizedOptionalPrice(string|int|null $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $this->normalizeMoney($value);
    }

    private function appointmentResources(): array
    {
        return [
            'device' => 'دستگاه',
            'nutritionist' => 'متخصص تغذیه',
            'device_and_nutritionist' => 'دستگاه و متخصص تغذیه',
        ];
    }

    private function normalizeMoney(string|int|null $value): string
    {
        $value = trim((string) $value);
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';

        return $whole.'.'.str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function applyPrice(Service $service, string $price, int $userId): void
    {
        $current = $service->prices()->whereNull('effective_to')->orderByDesc('effective_from')->lockForUpdate()->first();
        if (! $current) {
            $service->prices()->create(['price' => $price, 'created_by' => $userId, 'effective_from' => today()->toDateString()]);
            return;
        }

        if ($this->normalizeMoney($current->getRawOriginal('price')) === $price) {
            return;
        }

        if ($current->effective_from->isSameDay(today())) {
            // Date-level tariff history: repeated edits on the same date replace that date's pending tariff.
            $current->update(['price' => $price, 'created_by' => $userId]);
            return;
        }

        $current->update(['effective_to' => today()->subDay()->toDateString()]);
        $service->prices()->create(['price' => $price, 'created_by' => $userId, 'effective_from' => today()->toDateString()]);
    }

    private function currentPriceQuery(Builder $query): Builder
    {
        return $query->whereDate('effective_from', '<=', today())
            ->where(fn (Builder $price) => $price->whereNull('effective_to')->orWhereDate('effective_to', '>=', today()))
            ->orderByDesc('effective_from');
    }
}
