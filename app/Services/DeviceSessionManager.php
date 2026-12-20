<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientPackage;
use App\Models\Device;
use App\Models\DeviceSession;
use App\Models\Package;
use App\Models\PackageTransaction;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeviceSessionManager
{
    public function assignPackage(array $data, User $actor): ClientPackage
    {
        return DB::transaction(function () use ($data, $actor): ClientPackage {
            $client = Client::whereKey($data['client_id'])->lockForUpdate()->firstOrFail();
            abort_if($client->status !== 'active', 422, 'برای پرونده غیرفعال یا بایگانی‌شده بسته ثبت نمی‌شود.');
            $package = Package::whereKey($data['package_id'])->lockForUpdate()->firstOrFail();
            abort_if(! $package->is_active, 422, 'بسته غیرفعال قابل تخصیص نیست.');

            $clientPackage = ClientPackage::create([
                'client_id' => $client->id,
                'package_id' => $package->id,
                'purchased_sessions' => $package->total_sessions,
                'paid_amount' => '0.00',
                'purchase_date' => $data['purchase_date'],
                'status' => 'active',
                'created_by' => $actor->id,
            ]);
            $invoice = app(InvoiceManager::class)->createDraft($client->id, [
                'items' => [[
                    'description' => 'بسته خدماتی: '.$package->name,
                    'quantity' => '1',
                    'unit_price' => $package->getRawOriginal('price'),
                ]],
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'due_date' => null,
            ], $actor);
            $clientPackage->update(['invoice_id' => $invoice->id]);
            app(AuditLogger::class)->record('invoices.created_from_package', $invoice, [], [
                'client_id' => $client->id,
                'client_package_id' => $clientPackage->id,
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => $invoice->getRawOriginal('total_amount'),
            ]);
            PackageTransaction::create([
                'client_package_id' => $clientPackage->id,
                'transaction_type' => 'purchase',
                'sessions' => $package->total_sessions,
                'notes' => 'اعتبار بسته ثبت شد؛ پیش‌نویس فاکتور جداگانه ساخته شد و پرداخت ثبت نشده است.',
                'created_by' => $actor->id,
            ]);
            app(AuditLogger::class)->record('packages.assigned_to_client', $clientPackage, [], [
                'client_id' => $client->id,
                'package_id' => $package->id,
                'invoice_id' => $invoice->id,
                'purchased_sessions' => $package->total_sessions,
                'paid_amount' => $clientPackage->getRawOriginal('paid_amount'),
            ]);

            return $clientPackage;
        });
    }

    public function schedule(array $data, User $actor, ?ClientPackage $clientPackage = null): DeviceSession
    {
        return DB::transaction(function () use ($data, $actor, $clientPackage): DeviceSession {
            $appointment = ! empty($data['appointment_id'])
                ? Appointment::whereKey($data['appointment_id'])->lockForUpdate()->firstOrFail()
                : null;
            $client = Client::whereKey($data['client_id'])->lockForUpdate()->firstOrFail();
            abort_if($client->status !== 'active', 422, 'برای پرونده غیرفعال یا بایگانی‌شده جلسه ثبت نمی‌شود.');
            if ($appointment) {
                abort_unless((int) $appointment->client_id === (int) $client->id, 422, 'نوبت انتخاب‌شده متعلق به این مراجع نیست.');
                abort_unless(in_array($appointment->status, ['pending', 'confirmed', 'checked_in', 'in_progress'], true), 422, 'جلسه را فقط می‌توان به نوبت فعال پیوند داد.');
            }
            $device = Device::whereKey($data['device_id'])->lockForUpdate()->firstOrFail();
            $service = Service::whereKey($data['service_id'])->lockForUpdate()->firstOrFail();
            abort_if(! $device->is_active || ! $service->is_active, 422, 'دستگاه یا خدمت غیرفعال است.');
            abort_unless($device->services()->whereKey($service->id)->exists(), 422, 'این خدمت به‌صورت صریح برای دستگاه انتخاب‌شده تعریف نشده است.');

            if ($clientPackage) {
                $lockedPackage = ClientPackage::whereKey($clientPackage->id)->lockForUpdate()->firstOrFail();
                abort_unless((int) $lockedPackage->client_id === (int) $client->id, 422, 'بسته انتخاب‌شده متعلق به این مراجع نیست.');
                abort_unless($lockedPackage->status === 'active', 422, 'بسته فعال نیست.');
                abort_unless($lockedPackage->package()->whereHas('services', fn ($query) => $query->whereKey($service->id))->exists(), 422, 'خدمت انتخاب‌شده در این بسته نیست.');
                $remaining = (int) $lockedPackage->transactions()->sum('sessions');
                $reserved = $lockedPackage->deviceSessions()->where('status', 'scheduled')->count();
                abort_if($remaining - $reserved < 1, 422, 'پس از درنظرگرفتن جلسه‌های رزروشده، موجودی بسته کافی نیست.');
            }

            $operatorId = $data['operator_id'] ?? null;
            if ($appointment) {
                abort_unless((int) $appointment->device_id === (int) $device->id, 422, 'دستگاه جلسه باید با دستگاه رزروشده در نوبت یکسان باشد.');
                abort_unless($appointment->services()->whereKey($service->id)->exists(), 422, 'خدمت انتخاب‌شده در نوبت مرتبط ثبت نشده است.');
                abort_unless($appointment->appointment_date->toDateString() === $data['session_date'], 422, 'تاریخ جلسه باید با تاریخ نوبت پیوندخورده یکسان باشد.');
                if ($appointment->assigned_operator_id) {
                    abort_if($operatorId && (int) $operatorId !== (int) $appointment->assigned_operator_id, 422, 'اپراتور جلسه باید با اپراتور ثبت‌شده در نوبت یکسان باشد.');
                    $operatorId = $appointment->assigned_operator_id;
                }
            }

            if ($service->requires_operator) {
                abort_if(! $operatorId, 422, 'برای این خدمت، اپراتور انتخاب کنید.');
            }
            $operator = null;
            if ($operatorId) {
                $operator = User::whereKey($operatorId)->where('is_active', true)->lockForUpdate()->first();
                abort_if(! $operator || ! $operator->hasRole('operator'), 422, 'اپراتور انتخاب‌شده فعال یا مجاز نیست.');
            }

            $session = DeviceSession::create([
                'client_id' => $client->id,
                'device_id' => $device->id,
                'service_id' => $service->id,
                'client_package_id' => $clientPackage?->id,
                'operator_id' => $operator?->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'session_date' => $data['session_date'],
                'status' => 'scheduled',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
            app(AuditLogger::class)->record('device_sessions.scheduled', $session, [], [
                'client_id' => $client->id,
                'device_id' => $device->id,
                'service_id' => $service->id,
                'operator_id' => $session->operator_id,
                'client_package_id' => $clientPackage?->id,
                'session_date' => $session->session_date->toDateString(),
            ]);

            return $session;
        });
    }

    public function close(DeviceSession $session, string $status, ?string $reason, User $actor): void
    {
        abort_unless(in_array($status, ['cancelled', 'missed'], true), 422);
        DB::transaction(function () use ($session, $status, $reason, $actor): void {
            $locked = DeviceSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'scheduled', 422, 'فقط جلسه زمان‌بندی‌شده قابل تغییر وضعیت است.');
            $oldStatus = $locked->status;
            $locked->update(['status' => $status, 'status_note' => $reason]);
            app(AuditLogger::class)->record('device_sessions.status_changed', $locked, ['status' => $oldStatus], ['status' => $status]);
        });
    }

    public function complete(DeviceSession $session, User $actor): void
    {
        DB::transaction(function () use ($session, $actor): void {
            $locked = DeviceSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'scheduled', 422, 'فقط جلسه زمان‌بندی‌شده قابل تکمیل است.');
            $oldStatus = $locked->status;

            if ($locked->client_package_id) {
                $clientPackage = ClientPackage::whereKey($locked->client_package_id)->lockForUpdate()->firstOrFail();
                abort_unless($clientPackage->status === 'active', 422, 'بسته مصرفی فعال نیست.');
                abort_unless((int) $clientPackage->client_id === (int) $locked->client_id, 422, 'مالکیت بسته با مراجع جلسه تطابق ندارد.');
                $remaining = (int) $clientPackage->transactions()->sum('sessions');
                abort_if($remaining < 1, 422, 'اعتبار جلسات بسته کافی نیست.');
                $sessionNumber = (int) $clientPackage->transactions()->where('transaction_type', 'consumption')->count() + 1;

                PackageTransaction::create([
                    'client_package_id' => $clientPackage->id,
                    'transaction_type' => 'consumption',
                    'sessions' => -1,
                    'reference_type' => 'device_session',
                    'reference_id' => $locked->id,
                    'notes' => 'مصرف در تکمیل جلسه دستگاه.',
                    'created_by' => $actor->id,
                ]);
                $locked->update(['status' => 'completed', 'session_number' => $sessionNumber]);
                if ($remaining === 1) {
                    $clientPackage->update(['status' => 'completed']);
                }
            } else {
                $locked->update(['status' => 'completed']);
            }

            app(AuditLogger::class)->record('device_sessions.completed', $locked, ['status' => $oldStatus], [
                'status' => 'completed',
                'client_package_id' => $locked->client_package_id,
                'session_number' => $locked->session_number,
            ]);
        });
    }

}
