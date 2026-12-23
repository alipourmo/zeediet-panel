<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\DeviceSession;
use App\Models\FollowUpTask;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $period = request()->query('period') === 'week' ? 'week' : 'today';
        $today = today(config('app.timezone'));
        $weekStart = $today->copy()->subDays(($today->dayOfWeek + 1) % 7);
        $weekEnd = $weekStart->copy()->addDays(6);
        $stats = [];
        $appointments = collect();

        if ($user->hasPermissionTo('appointments.view')) {
            $active = Appointment::query()->whereNotIn('status', ['cancelled', 'no_show']);
            $stats[] = ['label' => 'نوبت‌های امروز', 'value' => (clone $active)->whereDate('appointment_date', $today)->count(), 'note' => 'نوبت فعال برای امروز', 'icon' => 'calendar-days', 'tone' => 'coral'];
            $stats[] = ['label' => 'نوبت‌های این هفته', 'value' => (clone $active)->whereBetween('appointment_date', [$weekStart->toDateString(), $weekEnd->toDateString()])->count(), 'note' => 'از شنبه تا جمعه', 'icon' => 'calendar-days', 'tone' => 'soft'];
            $appointments = (clone $active)->with(['client', 'services'])
                ->when($period === 'week', fn ($query) => $query->whereBetween('appointment_date', [$weekStart->toDateString(), $weekEnd->toDateString()]), fn ($query) => $query->whereDate('appointment_date', $today))
                ->orderBy('appointment_date')->orderBy('start_time')->limit(8)->get();
        }
        if ($user->hasPermissionTo('clients.view')) {
            $stats[] = ['label' => 'پرونده‌های فعال', 'value' => Client::where('status', 'active')->count(), 'note' => 'مراجعان فعال', 'icon' => 'users-round', 'tone' => 'soft'];
        }
        if ($user->hasPermissionTo('sessions.view')) {
            $stats[] = ['label' => 'جلسه‌های امروز', 'value' => DeviceSession::whereDate('session_date', $today)->where('status', 'scheduled')->count(), 'note' => 'زمان‌بندی‌شده', 'icon' => 'clock-3', 'tone' => 'soft'];
        }
        if ($user->hasPermissionTo('followups.view')) {
            $stats[] = ['label' => 'پیگیری عقب‌افتاده', 'value' => FollowUpTask::whereIn('status', ['open', 'waiting'])->where('due_at', '<', now())->count(), 'note' => 'نیازمند اقدام', 'icon' => 'refresh-cw', 'tone' => 'coral'];
        }
        if ($user->hasPermissionTo('finance.view')) {
            $stats[] = ['label' => 'فاکتورهای تسویه‌نشده', 'value' => Invoice::whereIn('status', ['issued', 'partially_paid'])->count(), 'note' => 'بدون نمایش مبلغ یا درآمد', 'icon' => 'receipt-text', 'tone' => 'dark'];
        }
        if ($user->hasPermissionTo('users.manage')) {
            $stats[] = ['label' => 'کاربران فعال', 'value' => User::where('is_active', true)->count(), 'note' => 'حساب‌های فعال کارکنان', 'icon' => 'users', 'tone' => 'coral'];
        }
        return view('admin.dashboard', compact('stats', 'appointments', 'period'));
    }
}
