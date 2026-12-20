<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientPackage;
use App\Models\DeviceSession;
use App\Models\PackageTransaction;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PackageTransactionController extends Controller
{
    public function resolveSession(DeviceSession $session, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['no_change', 'consume', 'adjustment'])],
            'adjustment_sessions' => ['nullable', 'integer', 'between:-1000,1000'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($session, $request, $data, $audit): void {
            $lockedSession = DeviceSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($lockedSession->status, ['cancelled', 'missed'], true), 422, 'تصمیم اعتباری فقط برای جلسه لغوشده یا عدم حضور ثبت می‌شود.');
            abort_unless($lockedSession->client_package_id, 422, 'این جلسه به بسته اعتباری متصل نیست.');
            $clientPackage = ClientPackage::whereKey($lockedSession->client_package_id)->lockForUpdate()->firstOrFail();
            abort_unless($clientPackage->status !== 'cancelled', 422, 'برای بسته لغوشده تصمیم اعتباری تازه ثبت نمی‌شود.');
            abort_if(PackageTransaction::where('reference_type', 'device_session')->where('reference_id', $lockedSession->id)->exists(), 422, 'برای این جلسه قبلاً تصمیم اعتباری ثبت شده است.');

            $oldBalance = (int) $clientPackage->transactions()->sum('sessions');
            $reservedSessions = $clientPackage->deviceSessions()->where('status', 'scheduled')->count();
            $oldPackageStatus = $clientPackage->status;
            $type = 'adjustment';
            $delta = 0;
            $sessionNumber = null;
            if ($data['decision'] === 'consume') {
                abort_if($oldBalance < 1, 422, 'اعتبار باقی‌مانده برای مصرف کافی نیست.');
                $type = 'consumption';
                $delta = -1;
                $sessionNumber = (int) $clientPackage->transactions()->where('transaction_type', 'consumption')->count() + 1;
                $lockedSession->update(['session_number' => $sessionNumber]);
            } elseif ($data['decision'] === 'adjustment') {
                $delta = (int) ($data['adjustment_sessions'] ?? 0);
                abort_if($delta === 0, 422, 'برای اصلاح دفتر، تعداد جلسه غیرصفر وارد کنید.');
                abort_if($oldBalance + $delta < 0, 422, 'اصلاح انتخاب‌شده موجودی اعتبار را منفی می‌کند.');
            }
            abort_if($delta < 0 && $oldBalance + $delta < $reservedSessions, 422, 'این تصمیم اعتبار رزروشده برای جلسه‌های زمان‌بندی‌شده را مصرف می‌کند. ابتدا آن جلسه‌ها را تعیین تکلیف کنید.');

            PackageTransaction::create([
                'client_package_id' => $clientPackage->id,
                'transaction_type' => $type,
                'sessions' => $delta,
                'reference_type' => 'device_session',
                'reference_id' => $lockedSession->id,
                'notes' => $data['reason'],
                'created_by' => $request->user()->id,
            ]);
            $newBalance = $oldBalance + $delta;
            if ($newBalance === 0 && $clientPackage->status === 'active') {
                $clientPackage->update(['status' => 'completed']);
            } elseif ($delta > 0 && $clientPackage->status === 'completed') {
                $clientPackage->update(['status' => 'active']);
            }
            $audit->record('packages.session_credit_decided', $lockedSession, ['balance' => $oldBalance, 'package_status' => $oldPackageStatus], [
                'decision' => $data['decision'],
                'transaction_type' => $type,
                'sessions_delta' => $delta,
                'session_number' => $sessionNumber,
                'balance' => $newBalance,
                'package_status' => $clientPackage->status,
                'client_package_id' => $clientPackage->id,
            ]);
        });

        return back()->with('status', 'تصمیم اعتباری موردی ثبت شد؛ هیچ بازپرداخت مالی در این بخش انجام نمی‌شود.');
    }

    public function cancelClientPackage(ClientPackage $clientPackage, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'remaining_action' => ['required', Rule::in(['preserve', 'write_off'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($clientPackage, $request, $data, $audit): void {
            $locked = ClientPackage::whereKey($clientPackage->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'active', 422, 'فقط بسته فعال قابل لغو است.');
            abort_if($locked->deviceSessions()->where('status', 'scheduled')->exists(), 422, 'ابتدا جلسه‌های زمان‌بندی‌شده را تعیین تکلیف کنید.');
            abort_if($locked->deviceSessions()->whereIn('status', ['cancelled', 'missed'])->whereDoesntHave('packageCreditDecision')->exists(), 422, 'ابتدا برای همه جلسه‌های لغوشده/عدم حضور تصمیم اعتباری ثبت کنید.');
            $oldBalance = (int) $locked->transactions()->sum('sessions');
            $delta = $data['remaining_action'] === 'write_off' ? -$oldBalance : 0;
            PackageTransaction::create([
                'client_package_id' => $locked->id,
                'transaction_type' => 'adjustment',
                'sessions' => $delta,
                'reference_type' => 'client_package_cancel',
                'reference_id' => $locked->id,
                'notes' => $data['reason'],
                'created_by' => $request->user()->id,
            ]);
            $locked->update(['status' => 'cancelled']);
            $audit->record('packages.client_package_cancelled', $locked, ['status' => 'active', 'balance' => $oldBalance], [
                'status' => 'cancelled',
                'remaining_action' => $data['remaining_action'],
                'sessions_delta' => $delta,
                'balance' => $oldBalance + $delta,
            ]);
        });

        return back()->with('status', 'بسته لغو شد. این عملیات پرداخت یا بازپرداختی انجام نداده است.');
    }
}
