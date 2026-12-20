<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Device;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentManager;
use App\Services\AppointmentSchedule;
use App\Services\MobileNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $date = trim((string) $request->query('date', today()->toDateString()));
        $date = $date === '' ? 'all' : $date;
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $request->merge(['date' => $date]);
        $request->validate([
            'date' => [$date === 'all' ? Rule::in(['all']) : 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['', ...Appointment::STATUSES])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $base = Appointment::query()->when($date !== 'all', fn (Builder $query) => $query->whereDate('appointment_date', $date));

        $canViewClientMobile = $request->user()->hasPermissionTo('clients.view');
        $appointments = (clone $base)->with(['client', 'services', 'assignedStaff', 'assignedOperator', 'device'])
            ->when(in_array($status, Appointment::STATUSES, true), fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search, $canViewClientMobile): void {
                $query->whereHas('client', function (Builder $client) use ($search, $canViewClientMobile): void {
                    $client->where('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('file_number', 'like', '%'.$search.'%');
                    if ($canViewClientMobile) {
                        $client->orWhere('mobile', 'like', '%'.MobileNumber::normalize($search).'%');
                    }
                });
            })->orderBy('appointment_date')->orderBy('start_time')->paginate(20)->withQueryString();

        $today = Appointment::whereDate('appointment_date', today());
        $stats = [
            'today_total' => (clone $today)->count(),
            'today_pending' => (clone $today)->where('status', 'pending')->count(),
            'today_confirmed' => (clone $today)->where('status', 'confirmed')->count(),
            'today_cancelled' => (clone $today)->where('status', 'cancelled')->count(),
        ];

        return view('admin.appointments.index', compact('appointments', 'date', 'status', 'search', 'stats', 'canViewClientMobile'));
    }

    public function calendar(Request $request, AppointmentSchedule $schedule): View
    {
        $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $selectedDate = CarbonImmutable::parse((string) $request->query('week', now()->toDateString()), config('app.timezone'));
        $weekStart = $selectedDate->startOfDay()->subDays(($selectedDate->dayOfWeek + 1) % 7);
        $weekEnd = $weekStart->addDays(6);
        $calendarDays = [];
        $hours = $schedule->current();
        for ($offset = 0; $offset < 7; $offset++) {
            $date = $weekStart->addDays($offset);
            $dayKey = $schedule->dayKeyForDate($date->toDateString());
            $calendarDays[] = [
                'date' => $date->toDateString(),
                'day_key' => $dayKey,
                'hours' => $hours[$dayKey],
                'is_today' => $date->toDateString() === now()->toDateString(),
            ];
        }

        $appointments = Appointment::with(['client', 'services', 'assignedStaff', 'assignedOperator', 'device'])
            ->whereBetween('appointment_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->orderBy('appointment_date')->orderBy('start_time')->get();
        $appointmentsByDay = $appointments->groupBy(fn (Appointment $appointment): string => $appointment->appointment_date->toDateString());
        $canViewClientMobile = $request->user()->hasPermissionTo('clients.view');

        return view('admin.appointments.calendar', [
            'calendarDays' => $calendarDays,
            'appointmentsByDay' => $appointmentsByDay,
            'weekStart' => $weekStart->toDateString(),
            'weekEnd' => $weekEnd->toDateString(),
            'previousWeek' => $weekStart->subDays(7)->toDateString(),
            'nextWeek' => $weekStart->addDays(7)->toDateString(),
            'canViewClientMobile' => $canViewClientMobile,
        ]);
    }

    public function create(Request $request): View
    {
        $clientId = $request->session()->getOldInput('client_id');
        $initialClient = $clientId ? Client::where('status', 'active')->find($clientId) : null;

        return view('admin.appointments.form', [
            'appointment' => new Appointment(),
            'initialClient' => $initialClient,
            'services' => $this->activeServices(),
            'staff' => $this->activeStaff(),
            'operators' => $this->activeOperators(),
            'devices' => $this->activeDevices(),
            'appointmentResources' => $this->appointmentResources(),
            'initialDate' => $request->session()->getOldInput('appointment_date', $request->query('date', today()->toDateString())),
            'editing' => false,
        ]);
    }

    public function store(Request $request, AppointmentManager $manager): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $appointment = $manager->create($data, $data['service_ids'], $request->user());

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'نوبت ثبت شد.');
    }

    public function show(Appointment $appointment, Request $request): View
    {
        return view('admin.appointments.show', [
            'appointment' => $appointment->load(['client', 'assignedStaff', 'assignedOperator', 'device', 'services', 'creator', 'statusHistory.changedBy']),
            'transitions' => AppointmentManager::TRANSITIONS[$appointment->status] ?? [],
            'canViewClientMobile' => $request->user()->hasPermissionTo('clients.view'),
            'canViewClientRecord' => $request->user()->hasPermissionTo('clients.view'),
        ]);
    }

    public function edit(Appointment $appointment, Request $request): View
    {
        abort_unless(in_array($appointment->status, ['pending', 'confirmed'], true), 422, 'این نوبت پس از پذیرش قابل جابه‌جایی نیست.');
        $appointment->load(['client', 'services', 'assignedOperator']);
        $oldClientId = $request->session()->getOldInput('client_id');
        $initialClient = $oldClientId ? Client::where('status', 'active')->find($oldClientId) : $appointment->client;

        return view('admin.appointments.form', [
            'appointment' => $appointment,
            'initialClient' => $initialClient,
            'services' => $this->activeServices(),
            'staff' => $this->activeStaff(),
            'operators' => $this->activeOperators(),
            'devices' => $this->activeDevices(),
            'appointmentResources' => $this->appointmentResources(),
            'editing' => true,
        ]);
    }

    public function update(Appointment $appointment, Request $request, AppointmentManager $manager): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $manager->reschedule($appointment, $data, $data['service_ids'], $request->user());

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'زمان نوبت به‌روزرسانی شد.');
    }

    public function updateStatus(Appointment $appointment, Request $request, AppointmentManager $manager): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Appointment::STATUSES)],
            'reason' => ['nullable', 'string', 'max:1500'],
        ]);
        $manager->changeStatus($appointment, $data['status'], $data['reason'] ?? null, $request->user());

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'وضعیت نوبت تغییر کرد.');
    }

    private function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'appointment_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'assigned_staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'assigned_operator_id' => ['nullable', 'integer', 'exists:users,id'],
            'device_id' => ['nullable', 'integer', 'exists:devices,id'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'distinct', 'exists:services,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function activeServices()
    {
        return Service::where('is_active', true)->with(['category.parent', 'bodyRegions', 'prices' => fn ($query) => $query
            ->whereDate('effective_from', '<=', today())
            ->where(fn ($price) => $price->whereNull('effective_to')->orWhereDate('effective_to', '>=', today()))])
            ->orderBy('name')->get();
    }

    private function activeStaff()
    {
        return User::where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', ['admin', 'receptionist', 'nutritionist', 'operator']))
            ->orderBy('name')->get(['id', 'name']);
    }

    private function activeOperators()
    {
        return User::where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->where('name', 'operator'))
            ->orderBy('name')->get(['id', 'name']);
    }

    private function activeDevices()
    {
        return Device::where('is_active', true)->with('services:id,name')->orderBy('name')->get();
    }

    private function appointmentResources(): array
    {
        return [
            'device' => 'دستگاه',
            'nutritionist' => 'متخصص تغذیه',
            'device_and_nutritionist' => 'دستگاه و متخصص تغذیه',
        ];
    }
}
