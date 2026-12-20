<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceSession;
use App\Models\DeviceSessionMeasurement;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceSessionMeasurementController extends Controller
{
    public function store(DeviceSession $session, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'measurement_type' => ['required', 'string', 'max:50'],
            'value' => ['nullable', 'numeric', 'decimal:0,2', 'between:-9999.99,9999.99'],
            'text_value' => ['nullable', 'string', 'max:200'],
            'unit' => ['nullable', 'string', 'max:20'],
        ]);
        $data['measurement_type'] = trim($data['measurement_type']);
        $data['text_value'] = isset($data['text_value']) ? trim($data['text_value']) : null;
        $data['text_value'] = $data['text_value'] === '' ? null : $data['text_value'];
        abort_if($data['measurement_type'] === '', 422, 'نام سنجه نمی‌تواند خالی باشد.');
        $hasNumericValue = array_key_exists('value', $data) && $data['value'] !== null;
        $hasTextValue = $data['text_value'] !== null;
        abort_unless($hasNumericValue !== $hasTextValue, 422, 'برای سنجه دقیقاً یک مقدار عددی یا متنی وارد کنید.');

        DB::transaction(function () use ($session, $request, $data, $audit): void {
            $locked = DeviceSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['scheduled', 'completed'], true), 422, 'برای جلسه لغوشده یا عدم حضور سنجه ثبت نمی‌شود.');
            $measurement = DeviceSessionMeasurement::create([
                'session_id' => $locked->id,
                'measurement_type' => trim($data['measurement_type']),
                'value' => $data['value'] ?? null,
                'text_value' => $data['text_value'] ?? null,
                'unit' => $data['unit'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);
            $audit->record('device_sessions.measurement_recorded', $locked, [], [
                'measurement_id' => $measurement->id,
                'measurement_type' => $measurement->measurement_type,
            ]);
        });

        return back()->with('status', 'سنجه به تاریخچه جلسه افزوده شد؛ مقدار آن در Audit Log کپی نمی‌شود.');
    }
}
