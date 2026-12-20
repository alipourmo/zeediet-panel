<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\BodyAssessment;
use App\Models\DeviceSession;
use App\Models\FollowUpTask;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $stats = [];
        $appointmentsToday = collect();

        if ($user->hasPermissionTo('appointments.view')) {
            $stats[] = ['label' => 'نوبت‌های امروز', 'value' => Appointment::whereDate('appointment_date', today())->whereNotIn('status', ['cancelled', 'no_show'])->count(), 'note' => 'نوبت فعال برای امروز', 'icon' => '◷', 'tone' => 'coral'];
            $appointmentsToday = Appointment::with(['client', 'services'])
                ->whereDate('appointment_date', today())
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->orderBy('start_time')->limit(8)->get();
        }
        if ($user->hasPermissionTo('clients.view')) {
            $stats[] = ['label' => 'پرونده‌های فعال', 'value' => \App\Models\Client::where('status', 'active')->count(), 'note' => 'مراجعان فعال', 'icon' => '♙', 'tone' => 'soft'];
        }
        if ($user->hasPermissionTo('assessments.view')) {
            $stats[] = ['label' => 'آنالیز در انتظار بررسی', 'value' => BodyAssessment::where('status', 'pending_review')->count(), 'note' => 'نیازمند بررسی متخصص', 'icon' => '⌁', 'tone' => 'dark'];
        }
        if ($user->hasPermissionTo('sessions.view')) {
            $stats[] = ['label' => 'جلسه‌های امروز', 'value' => DeviceSession::whereDate('session_date', today())->where('status', 'scheduled')->count(), 'note' => 'زمان‌بندی‌شده', 'icon' => '◷', 'tone' => 'soft'];
        }
        if ($user->hasPermissionTo('followups.view')) {
            $stats[] = ['label' => 'پیگیری عقب‌افتاده', 'value' => FollowUpTask::whereIn('status', ['open', 'waiting'])->where('due_at', '<', now())->count(), 'note' => 'نیازمند اقدام', 'icon' => '↻', 'tone' => 'coral'];
        }
        if ($user->hasPermissionTo('finance.view')) {
            $stats[] = ['label' => 'فاکتورهای تسویه‌نشده', 'value' => Invoice::whereIn('status', ['issued', 'partially_paid'])->count(), 'note' => 'بدون نمایش مبلغ یا درآمد', 'icon' => '₪', 'tone' => 'dark'];
        }
        if ($user->hasPermissionTo('roles.manage')) {
            $stats[] = ['label' => 'نقش‌های تعریف‌شده', 'value' => Role::count(), 'note' => 'نقش‌های دسترسی', 'icon' => '⚿', 'tone' => 'soft'];
        }
        if ($user->hasPermissionTo('users.manage')) {
            $stats[] = ['label' => 'کاربران فعال', 'value' => User::where('is_active', true)->count(), 'note' => 'حساب‌های فعال کارکنان', 'icon' => '♟', 'tone' => 'coral'];
        }
        if ($user->hasPermissionTo('audit.view')) {
            $stats[] = ['label' => 'رویدادهای ممیزی', 'value' => AuditLog::count(), 'note' => 'رویدادهای قابل پیگیری', 'icon' => '▤', 'tone' => 'dark'];
            $recentActivity = AuditLog::with('user')->latest('created_at')->limit(8)->get();
        } else {
            $recentActivity = null;
        }

        return view('admin.dashboard', compact('stats', 'recentActivity', 'appointmentsToday'));
    }
}
