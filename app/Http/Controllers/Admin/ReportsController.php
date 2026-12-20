<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\DeviceSession;
use App\Models\FollowUpTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(Request $request): View
    {
        $from = (string) $request->query('from', today()->subDays(29)->toDateString());
        $to = (string) $request->query('to', today()->toDateString());
        $request->merge(['from' => $from, 'to' => $to]);
        $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $appointments = Appointment::query()->whereBetween('appointment_date', [$from, $to]);
        $assessments = BodyAssessment::query()->whereBetween(DB::raw('DATE(assessment_date)'), [$from, $to]);
        $sessions = DeviceSession::query()->whereBetween('session_date', [$from, $to]);
        $clients = Client::query()->whereBetween('registration_date', [$from, $to]);
        $followups = FollowUpTask::query()->whereBetween(DB::raw('DATE(created_at)'), [$from, $to]);

        $summary = [
            'appointments' => (clone $appointments)->count(),
            'new_clients' => (clone $clients)->count(),
            'assessments' => (clone $assessments)->count(),
            'sessions' => (clone $sessions)->count(),
            'followups' => (clone $followups)->count(),
        ];
        $breakdowns = [
            ['title' => 'وضعیت نوبت‌ها', 'items' => $this->statusCounts($appointments, Appointment::STATUSES)],
            ['title' => 'وضعیت آنالیزها', 'items' => $this->statusCounts($assessments, BodyAssessment::STATUSES)],
            ['title' => 'وضعیت جلسه‌های دستگاه', 'items' => $this->statusCounts($sessions, DeviceSession::STATUSES)],
            ['title' => 'وضعیت پیگیری‌های ایجادشده', 'items' => $this->statusCounts($followups, FollowUpTask::STATUSES)],
        ];

        return view('admin.reports.index', compact('from', 'to', 'summary', 'breakdowns'));
    }

    private function statusCounts($query, array $statuses): array
    {
        $counts = (clone $query)->select('status', DB::raw('COUNT(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status');

        return collect($statuses)->map(fn (string $status): array => [
            'status' => $status,
            'count' => (int) ($counts[$status] ?? 0),
        ])->all();
    }
}
