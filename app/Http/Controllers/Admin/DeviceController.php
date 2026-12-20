<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(): View
    {
        return view('admin.devices.index', ['devices' => Device::with('services')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.devices.form', ['device' => new Device(), 'services' => $this->deviceAssignableServices()->orderBy('name')->get(), 'editing' => false]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $this->assertActiveServices($data['service_ids'] ?? []);
        $device = DB::transaction(function () use ($data, $audit): Device {
            $device = Device::create([
                'name' => $data['name'],
                'device_type' => $data['device_type'],
                'model' => $data['model'] ?? null,
                'serial_number' => $data['serial_number'] ?: null,
                'description' => $data['description'] ?? null,
                'is_active' => true,
            ]);
            $device->services()->sync($data['service_ids'] ?? []);
            $audit->record('devices.created', $device, [], ['device_type' => $device->device_type, 'service_ids' => $data['service_ids'] ?? []]);

            return $device;
        });

        return redirect()->route('admin.devices.index')->with('status', 'دستگاه ثبت شد.');
    }

    public function edit(Device $device): View
    {
        return view('admin.devices.form', [
            'device' => $device->load('services'),
            'services' => $this->deviceAssignableServices()->orderBy('name')->get(),
            'editing' => true,
        ]);
    }

    public function update(Device $device, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate($this->rules($device));
        $this->assertActiveServices($data['service_ids'] ?? []);
        DB::transaction(function () use ($device, $data, $audit): void {
            $old = ['device_type' => $device->device_type, 'service_ids' => $device->services()->pluck('services.id')->all()];
            $device->update([
                'name' => $data['name'],
                'device_type' => $data['device_type'],
                'model' => $data['model'] ?? null,
                'serial_number' => $data['serial_number'] ?: null,
                'description' => $data['description'] ?? null,
            ]);
            $device->services()->sync($data['service_ids'] ?? []);
            $audit->record('devices.updated', $device, $old, ['device_type' => $device->device_type, 'service_ids' => $data['service_ids'] ?? []]);
        });

        return redirect()->route('admin.devices.index')->with('status', 'اطلاعات دستگاه به‌روزرسانی شد.');
    }

    public function toggleStatus(Device $device, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($device, $audit): void {
            $old = $device->is_active;
            $device->update(['is_active' => ! $old]);
            $audit->record('devices.status_changed', $device, ['is_active' => $old], ['is_active' => $device->is_active]);
        });

        return back()->with('status', $device->is_active ? 'دستگاه فعال شد.' : 'دستگاه غیرفعال شد.');
    }

    private function assertActiveServices(array $ids): void
    {
        if ($ids && $this->deviceAssignableServices()->whereIn('id', $ids)->count() !== count(array_unique($ids))) {
            abort(422, 'یک یا چند خدمت انتخاب‌شده غیرفعال یا دستگاهی نیست.');
        }
    }

    private function deviceAssignableServices()
    {
        return Service::where('is_active', true)
            ->where(function ($query): void {
                $query->where('service_type', 'device')
                    ->orWhere('requires_operator', true)
                    ->orWhereHas('category', fn ($category) => $category->whereIn('appointment_resource', ['device', 'device_and_nutritionist']));
            });
    }

    private function rules(?Device $device = null): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'device_type' => ['required', Rule::in(array_keys(config('devices.types')))],
            'model' => ['nullable', 'string', 'max:200'],
            'serial_number' => ['nullable', 'string', 'max:100', Rule::unique('devices', 'serial_number')->ignore($device?->id)],
            'description' => ['nullable', 'string', 'max:3000'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'distinct', 'exists:services,id'],
        ];
    }
}
