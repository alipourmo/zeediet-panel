<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Client;
use App\Models\Device;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentManager
{
    public function __construct(private AppointmentSchedule $schedule)
    {
    }

    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled', 'no_show'],
        'confirmed' => ['checked_in', 'cancelled', 'no_show'],
        'checked_in' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed'],
        'completed' => [],
        'cancelled' => [],
        'no_show' => [],
    ];

    public function create(array $data, array $serviceIds, User $actor): Appointment
    {
        return DB::transaction(function () use ($data, $serviceIds, $actor): Appointment {
            $client = Client::whereKey($data['client_id'])->lockForUpdate()->firstOrFail();
            abort_if($client->status !== 'active', 422, 'برای مراجع غیرفعال یا بایگانی‌شده نوبت ثبت نمی‌شود.');
            $services = $this->activeServices($serviceIds);
            $requirements = $this->requirementsFor($services);
            $device = $this->lockAndValidateDevice($data['device_id'] ?? null, $services, $requirements);
            $this->lockAndValidateStaff($data['assigned_staff_id'] ?? null, $requirements['nutritionist']);
            $this->lockAndValidateOperator($data['assigned_operator_id'] ?? null, $requirements['operator']);
            $this->schedule->assertWithinHours($requirements['schedule_resources'], $data['appointment_date'], $data['start_time'], $data['end_time']);
            $this->assertNoOverlap($data, (int) $client->id, $data['assigned_staff_id'] ?? null, $data['assigned_operator_id'] ?? null, $device?->id);

            $appointment = Appointment::create([
                'client_id' => $client->id,
                'assigned_staff_id' => $data['assigned_staff_id'] ?: null,
                'assigned_operator_id' => $data['assigned_operator_id'] ?: null,
                'device_id' => $device?->id,
                'appointment_date' => $data['appointment_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
            $appointment->services()->sync($services->mapWithKeys(fn (Service $service): array => [
                $service->id => ['duration_minutes' => $service->duration_minutes],
            ])->all());
            AppointmentStatusHistory::create([
                'appointment_id' => $appointment->id,
                'old_status' => null,
                'new_status' => 'pending',
                'changed_by' => $actor->id,
            ]);
            app(AuditLogger::class)->record('appointments.created', $appointment, [], [
                'client_id' => $client->id,
                'assigned_staff_id' => $appointment->assigned_staff_id,
                'assigned_operator_id' => $appointment->assigned_operator_id,
                'device_id' => $appointment->device_id,
                'appointment_date' => $appointment->appointment_date->toDateString(),
                'service_ids' => $services->modelKeys(),
            ]);

            return $appointment;
        });
    }

    public function reschedule(Appointment $appointment, array $data, array $serviceIds, User $actor): Appointment
    {
        return DB::transaction(function () use ($appointment, $data, $serviceIds, $actor): Appointment {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['pending', 'confirmed'], true), 422, 'این نوبت پس از پذیرش قابل جابه‌جایی نیست.');
            $client = Client::whereKey($data['client_id'])->lockForUpdate()->firstOrFail();
            abort_if($client->status !== 'active', 422, 'برای مراجع غیرفعال یا بایگانی‌شده نوبت ثبت نمی‌شود.');
            $services = $this->activeServices($serviceIds);
            $requirements = $this->requirementsFor($services);
            $device = $this->lockAndValidateDevice($data['device_id'] ?? null, $services, $requirements);
            $this->lockAndValidateStaff($data['assigned_staff_id'] ?? null, $requirements['nutritionist']);
            $this->lockAndValidateOperator($data['assigned_operator_id'] ?? null, $requirements['operator']);
            $this->schedule->assertWithinHours($requirements['schedule_resources'], $data['appointment_date'], $data['start_time'], $data['end_time']);
            $this->assertNoOverlap($data, (int) $client->id, $data['assigned_staff_id'] ?? null, $data['assigned_operator_id'] ?? null, $device?->id, $locked->id);

            $old = [
                'appointment_date' => $locked->appointment_date->toDateString(),
                'start_time' => $locked->start_time,
                'end_time' => $locked->end_time,
                'client_id' => $locked->client_id,
                'assigned_staff_id' => $locked->assigned_staff_id,
                'device_id' => $locked->device_id,
                'assigned_operator_id' => $locked->assigned_operator_id,
            ];
            $locked->update([
                'client_id' => $client->id,
                'assigned_staff_id' => $data['assigned_staff_id'] ?: null,
                'assigned_operator_id' => $data['assigned_operator_id'] ?: null,
                'device_id' => $device?->id,
                'appointment_date' => $data['appointment_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'notes' => $data['notes'] ?? null,
            ]);
            $locked->services()->sync($services->mapWithKeys(fn (Service $service): array => [
                $service->id => ['duration_minutes' => $service->duration_minutes],
            ])->all());
            app(AuditLogger::class)->record('appointments.rescheduled', $locked, $old, [
                'appointment_date' => $locked->appointment_date->toDateString(),
                'start_time' => $locked->start_time,
                'end_time' => $locked->end_time,
                'client_id' => $locked->client_id,
                'assigned_staff_id' => $locked->assigned_staff_id,
                'device_id' => $locked->device_id,
                'assigned_operator_id' => $locked->assigned_operator_id,
            ]);

            return $locked;
        });
    }

    public function changeStatus(Appointment $appointment, string $newStatus, ?string $reason, User $actor): void
    {
        DB::transaction(function () use ($appointment, $newStatus, $reason, $actor): void {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $allowed = self::TRANSITIONS[$locked->status] ?? [];
            if (! in_array($newStatus, $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'تغییر وضعیت انتخاب‌شده از این مرحله مجاز نیست.']);
            }
            if ($newStatus === 'cancelled' && trim((string) $reason) === '') {
                throw ValidationException::withMessages(['reason' => 'برای لغو نوبت، دلیل را ثبت کنید.']);
            }

            $oldStatus = $locked->status;
            $locked->update(['status' => $newStatus]);
            AppointmentStatusHistory::create([
                'appointment_id' => $locked->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $actor->id,
                'reason' => $reason,
            ]);
            app(AuditLogger::class)->record('appointments.status_changed', $locked, ['status' => $oldStatus], ['status' => $newStatus]);
        });
    }

    private function activeServices(array $ids)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $services = Service::whereIn('id', $ids)->where('is_active', true)->with(['category', 'bodyRegions'])->get();
        abort_if($services->count() !== count($ids), 422, 'یک یا چند خدمت انتخاب‌شده غیرفعال یا نامعتبر است.');

        return $services;
    }

    /** @return array{device: bool, nutritionist: bool, operator: bool, schedule_resources: list<string>} */
    private function requirementsFor($services): array
    {
        $device = false;
        $nutritionist = false;
        $operator = false;
        foreach ($services as $service) {
            $resource = $service->category?->appointment_resource;
            if (! in_array($resource, ['device', 'nutritionist', 'device_and_nutritionist'], true)) {
                throw ValidationException::withMessages(['service_ids' => 'برای دسته هر خدمت، منبع زمان‌بندی را در تنظیمات خدمت مشخص کنید.']);
            }
            $device = $device
                || in_array($resource, ['device', 'device_and_nutritionist'], true)
                || $service->service_type === 'device'
                || $service->requires_operator;
            $nutritionist = $nutritionist
                || in_array($resource, ['nutritionist', 'device_and_nutritionist'], true)
                || $service->requires_specialist;
            $operator = $operator || $service->requires_operator;
        }

        $scheduleResources = [];
        if ($device) {
            $scheduleResources[] = 'device';
        }
        if ($nutritionist) {
            $scheduleResources[] = 'nutritionist';
        }

        return [
            'device' => $device,
            'nutritionist' => $nutritionist,
            'operator' => $operator,
            'schedule_resources' => $scheduleResources,
        ];
    }

    private function lockAndValidateDevice(?int $deviceId, $services, array $requirements): ?Device
    {
        if (! $requirements['device']) {
            if ($deviceId) {
                throw ValidationException::withMessages(['device_id' => 'برای این خدمات، رزرو دستگاه لازم نیست.']);
            }

            return null;
        }
        if (! $deviceId) {
            throw ValidationException::withMessages(['device_id' => 'برای خدمت دستگاهی، یک دستگاه مشخص انتخاب کنید.']);
        }

        $device = Device::whereKey($deviceId)->where('is_active', true)->lockForUpdate()->first();
        if (! $device) {
            throw ValidationException::withMessages(['device_id' => 'دستگاه انتخاب‌شده فعال نیست.']);
        }
        $deviceServiceIds = $services
            ->filter(fn (Service $service): bool => in_array($service->category?->appointment_resource, ['device', 'device_and_nutritionist'], true) || $service->service_type === 'device' || $service->requires_operator)
            ->modelKeys();
        $linkedIds = $device->services()->whereIn('services.id', $deviceServiceIds)->pluck('services.id')->map(fn ($id): int => (int) $id)->all();
        if (count(array_diff($deviceServiceIds, $linkedIds)) > 0) {
            throw ValidationException::withMessages(['device_id' => 'دستگاه انتخاب‌شده برای همه خدمات دستگاهی این نوبت مجاز نیست.']);
        }

        return $device;
    }

    private function lockAndValidateStaff(?int $staffId, bool $mustBeNutritionist = false): void
    {
        if (! $staffId) {
            if ($mustBeNutritionist) {
                throw ValidationException::withMessages(['assigned_staff_id' => 'برای این خدمت، مسئول دارای نقش متخصص تغذیه انتخاب کنید.']);
            }

            return;
        }

        $staff = User::whereKey($staffId)->where('is_active', true)->lockForUpdate()->first();
        if (! $staff) {
            throw ValidationException::withMessages(['assigned_staff_id' => 'مسئول انتخاب‌شده فعال نیست.']);
        }
        $staffRole = collect(['admin', 'receptionist', 'nutritionist', 'operator'])
            ->contains(fn (string $role): bool => $staff->hasRole($role));
        abort_unless($staffRole, 422, 'فقط حساب کارکنان فعال را می‌توان به‌عنوان مسئول نوبت انتخاب کرد.');
        if ($mustBeNutritionist) {
            abort_unless($staff->hasRole('nutritionist'), 422, 'برای این خدمت، مسئول باید نقش متخصص تغذیه داشته باشد.');
        }
    }

    private function lockAndValidateOperator(?int $operatorId, bool $mustBeOperator): void
    {
        if (! $operatorId) {
            if ($mustBeOperator) {
                throw ValidationException::withMessages(['assigned_operator_id' => 'برای این خدمت، اپراتور انتخاب کنید.']);
            }

            return;
        }
        if (! $mustBeOperator) {
            throw ValidationException::withMessages(['assigned_operator_id' => 'برای خدمات انتخاب‌شده، اپراتور لازم نیست.']);
        }

        $operator = User::whereKey($operatorId)->where('is_active', true)->lockForUpdate()->first();
        if (! $operator) {
            throw ValidationException::withMessages(['assigned_operator_id' => 'اپراتور انتخاب‌شده فعال نیست.']);
        }
        abort_unless($operator->hasRole('operator'), 422, 'مسئول اجرایی خدمت دستگاهی باید نقش اپراتور داشته باشد.');
    }

    private function assertNoOverlap(array $data, int $clientId, ?int $staffId, ?int $operatorId, ?int $deviceId, ?int $ignoreId = null): void
    {
        $conflict = Appointment::query()
            ->whereDate('appointment_date', $data['appointment_date'])
            ->where('status', '!=', 'cancelled')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($ignoreId, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
            ->where(function (Builder $query) use ($clientId, $staffId, $operatorId, $deviceId): void {
                $query->where('client_id', $clientId);
                if ($staffId) {
                    $query->orWhere('assigned_staff_id', $staffId);
                }
                if ($operatorId) {
                    $query->orWhere('assigned_operator_id', $operatorId);
                }
                if ($deviceId) {
                    $query->orWhere('device_id', $deviceId);
                }
            })->lockForUpdate()->first() !== null;

        abort_if($conflict, 422, 'این بازه با نوبت دیگری برای مراجع، متخصص، اپراتور یا دستگاه انتخاب‌شده تداخل دارد.');
    }
}
