<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AppointmentSchedule;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    private const EDITABLE = ['clinic_name', 'clinic_phone', 'clinic_address', 'appointment_time_format'];

    public function edit(AppointmentSchedule $schedule): View
    {
        $settings = SystemSetting::whereIn('key', self::EDITABLE)->pluck('value', 'key')->all();
        $appointmentHours = $schedule->current();
        $scheduleDays = AppointmentSchedule::DAYS;
        $scheduleResources = AppointmentSchedule::RESOURCES;

        return view('admin.settings.edit', compact('settings', 'appointmentHours', 'scheduleDays', 'scheduleResources'));
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $rules = [
            'clinic_name' => ['required', 'string', 'max:150'],
            'clinic_phone' => ['nullable', 'string', 'max:30'],
            'clinic_address' => ['nullable', 'string', 'max:1000'],
            'appointment_time_format' => ['required', 'string', 'in:H:i,H:i:s'],
            'appointment_hours' => ['required', 'array:saturday,sunday,monday,tuesday,wednesday,thursday,friday'],
        ];
        foreach (AppointmentSchedule::DAYS as $day => $meta) {
            $rules['appointment_hours.'.$day] = ['required', 'array:device,nutritionist'];
            foreach (AppointmentSchedule::RESOURCES as $resource => $label) {
                $prefix = 'appointment_hours.'.$day.'.'.$resource;
                $rules[$prefix] = ['required', 'array:enabled,start,end'];
                $rules[$prefix.'.enabled'] = ['required', 'boolean'];
                $rules[$prefix.'.start'] = ['nullable', 'date_format:H:i'];
                $rules[$prefix.'.end'] = ['nullable', 'date_format:H:i'];
            }
        }
        $data = $request->validate($rules);
        $hours = $data['appointment_hours'];
        foreach (AppointmentSchedule::DAYS as $day => $meta) {
            foreach (AppointmentSchedule::RESOURCES as $resource => $label) {
                $slot = &$hours[$day][$resource];
                $slot['enabled'] = (bool) $slot['enabled'];
                if ($slot['enabled']) {
                    if (empty($slot['start']) || empty($slot['end'])) {
                        throw ValidationException::withMessages([
                            'appointment_hours.'.$day.'.'.$resource.'.start' => 'برای بازه فعال، ساعت شروع و پایان را وارد کنید.',
                        ]);
                    }
                    if ($slot['end'] <= $slot['start']) {
                        throw ValidationException::withMessages([
                            'appointment_hours.'.$day.'.'.$resource.'.end' => 'ساعت پایان باید بعد از ساعت شروع باشد.',
                        ]);
                    }
                } else {
                    $slot['start'] = null;
                    $slot['end'] = null;
                }
                unset($slot);
            }
        }
        $data['appointment_hours'] = $hours;

        $old = SystemSetting::whereIn('key', [...self::EDITABLE, 'appointment_hours'])->pluck('value', 'key')->all();
        DB::transaction(function () use ($data, $request, $audit, $old): void {
            $hours = $data['appointment_hours'];
            unset($data['appointment_hours']);
            foreach ($data as $key => $value) {
                SystemSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'value_type' => 'string', 'group' => $key === 'appointment_time_format' ? 'appointments' : 'clinic', 'is_public' => $key === 'clinic_name', 'updated_by' => $request->user()->id],
                );
            }
            $encodedHours = json_encode($hours, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            SystemSetting::updateOrCreate(
                ['key' => 'appointment_hours'],
                ['value' => $encodedHours, 'value_type' => 'json', 'group' => 'appointments', 'is_public' => false, 'updated_by' => $request->user()->id],
            );
            $audit->record('settings.updated', null, $old, [...$data, 'appointment_hours' => $hours]);
        });

        return back()->with('status', 'تنظیمات و ساعات کاری نوبت ذخیره شد.');
    }
}
