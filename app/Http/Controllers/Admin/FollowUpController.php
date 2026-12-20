<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FollowUpHistory;
use App\Models\FollowUpTask;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'ready');
        $search = trim((string) $request->query('q', ''));
        $request->validate([
            'filter' => ['nullable', Rule::in(['ready', 'waiting', 'overdue', 'all', 'completed'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $canViewClientMobile = $request->user()->hasPermissionTo('clients.view');
        $base = FollowUpTask::query()->with(['client', 'assignee'])
            ->when($filter !== 'completed', fn (Builder $query) => $query->whereIn('status', ['open', 'waiting']))
            ->when($filter === 'ready', fn (Builder $query) => $query->whereBetween('due_at', [today()->startOfDay(), now()]))
            ->when($filter === 'waiting', fn (Builder $query) => $query->where('due_at', '>', now()))
            ->when($filter === 'overdue', fn (Builder $query) => $query->where('due_at', '<', now()))
            ->when($filter === 'completed', fn (Builder $query) => $query->whereIn('status', ['completed', 'cancelled']))
            ->when($search !== '', function (Builder $query) use ($search, $canViewClientMobile): void {
                $query->where(function (Builder $inner) use ($search, $canViewClientMobile): void {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhereHas('client', function (Builder $client) use ($search, $canViewClientMobile): void {
                            $client->where('first_name', 'like', '%'.$search.'%')
                                ->orWhere('last_name', 'like', '%'.$search.'%')
                                ->orWhere('file_number', 'like', '%'.$search.'%');
                            if ($canViewClientMobile) {
                                $client->orWhere('mobile', 'like', '%'.MobileNumber::normalize($search).'%');
                            }
                        });
                });
            });

        $tasks = $base->orderBy('due_at')->paginate(15)->withQueryString();
        $counts = [
            'ready' => FollowUpTask::whereIn('status', ['open', 'waiting'])->whereBetween('due_at', [today()->startOfDay(), now()])->count(),
            'waiting' => FollowUpTask::whereIn('status', ['open', 'waiting'])->where('due_at', '>', now())->count(),
            'overdue' => FollowUpTask::whereIn('status', ['open', 'waiting'])->where('due_at', '<', now())->count(),
            'completed_today' => FollowUpTask::where('status', 'completed')->whereDate('completed_at', today())->count(),
        ];

        return view('admin.followups.index', compact('tasks', 'filter', 'search', 'counts', 'canViewClientMobile'));
    }

    public function create(): View
    {
        $clientId = request()->session()->getOldInput('client_id');
        $initialClient = $clientId ? Client::where('status', 'active')->find($clientId) : null;
        $staff = User::where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', ['admin', 'receptionist', 'nutritionist']))
            ->orderBy('name')->get(['id', 'name']);

        return view('admin.followups.create', compact('initialClient', 'staff'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'task_type' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'priority' => ['required', Rule::in(FollowUpTask::PRIORITIES)],
        ]);

        $client = Client::whereKey($data['client_id'])->where('status', 'active')->firstOrFail();
        if (! empty($data['appointment_id'])) {
            abort_unless((int) $client->appointments()->whereKey($data['appointment_id'])->value('id') === (int) $data['appointment_id'], 422, 'نوبت انتخاب‌شده متعلق به این مراجع نیست.');
        }
        if (! empty($data['assigned_to'])) {
            $assignee = User::whereKey($data['assigned_to'])->where('is_active', true)->firstOrFail();
            abort_unless(collect(['admin', 'receptionist', 'nutritionist'])->contains(fn ($role) => $assignee->hasRole($role)), 422, 'مسئول پیگیری باید کارمند فعال باشد.');
        }

        $task = DB::transaction(function () use ($data, $request, $audit, $client): FollowUpTask {
            $task = FollowUpTask::create([
                'client_id' => $client->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'assigned_to' => $data['assigned_to'] ?? $request->user()->id,
                'task_type' => $data['task_type'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'due_at' => str_replace('T', ' ', $data['due_at']).':00',
                'status' => 'open',
                'priority' => $data['priority'],
                'created_by' => $request->user()->id,
            ]);
            FollowUpHistory::create([
                'task_id' => $task->id,
                'action' => 'created',
                'summary' => 'وظیفه پیگیری ایجاد شد.',
                'user_id' => $request->user()->id,
            ]);
            $audit->record('followups.created', $task, [], ['client_id' => $client->id, 'status' => 'open', 'priority' => $task->priority]);

            return $task;
        });

        return redirect()->route('admin.followups.show', $task)->with('status', 'وظیفه پیگیری ثبت شد.');
    }

    public function show(FollowUpTask $followup): View
    {
        return view('admin.followups.show', ['task' => $followup->load(['client', 'appointment', 'assignee', 'creator', 'histories.user'])]);
    }

    public function contact(FollowUpTask $followup, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(['call', 'sms', 'in_person', 'other'])],
            'outcome' => ['required', 'string', 'max:50'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'follow_up_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        DB::transaction(function () use ($followup, $request, $data, $audit): void {
            $task = FollowUpTask::whereKey($followup->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($task->status, ['open', 'waiting'], true), 422, 'برای وظیفه بسته‌شده اقدام تماسی ثبت نمی‌شود.');
            $oldDueAt = $task->due_at->format('Y-m-d H:i:s');
            $nextAt = ! empty($data['follow_up_at']) ? str_replace('T', ' ', $data['follow_up_at']).':00' : null;
            FollowUpHistory::create([
                'task_id' => $task->id,
                'action' => 'contact',
                'channel' => $data['channel'],
                'outcome' => $data['outcome'],
                'summary' => $data['summary'] ?? null,
                'follow_up_at' => $nextAt,
                'user_id' => $request->user()->id,
            ]);
            if ($nextAt) {
                $task->update(['due_at' => $nextAt, 'status' => 'waiting']);
            }
            $audit->record('followups.contact_logged', $task, ['due_at' => $oldDueAt], ['channel' => $data['channel'], 'outcome' => $data['outcome'], 'next_due_at' => $nextAt]);
        });

        return back()->with('status', 'اقدام پیگیری در تاریخچه ثبت شد. پیامک از این فرم ارسال نمی‌شود.');
    }

    public function defer(FollowUpTask $followup, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'due_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'summary' => ['nullable', 'string', 'max:1000'],
        ]);
        $dueAt = str_replace('T', ' ', $data['due_at']).':00';

        DB::transaction(function () use ($followup, $request, $data, $dueAt, $audit): void {
            $task = FollowUpTask::whereKey($followup->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($task->status, ['open', 'waiting'], true), 422, 'وظیفه بسته‌شده قابل تعویق نیست.');
            $oldDue = $task->due_at->format('Y-m-d H:i:s');
            $task->update(['due_at' => $dueAt, 'status' => 'waiting']);
            FollowUpHistory::create([
                'task_id' => $task->id,
                'action' => 'deferred',
                'summary' => $data['summary'] ?? null,
                'follow_up_at' => $dueAt,
                'user_id' => $request->user()->id,
            ]);
            $audit->record('followups.deferred', $task, ['due_at' => $oldDue], ['due_at' => $dueAt]);
        });

        return back()->with('status', 'موعد پیگیری به‌روزرسانی شد.');
    }

    public function complete(FollowUpTask $followup, Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['summary' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($followup, $request, $data, $audit): void {
            $task = FollowUpTask::whereKey($followup->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($task->status, ['open', 'waiting'], true), 422, 'این وظیفه قبلاً بسته شده است.');
            $oldStatus = $task->status;
            $task->update(['status' => 'completed', 'completed_at' => now()]);
            FollowUpHistory::create([
                'task_id' => $task->id,
                'action' => 'completed',
                'summary' => $data['summary'] ?? null,
                'user_id' => $request->user()->id,
            ]);
            $audit->record('followups.completed', $task, ['status' => $oldStatus], ['status' => 'completed']);
        });

        return back()->with('status', 'وظیفه پیگیری تکمیل شد.');
    }
}
