<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientPackage;
use App\Models\Device;
use App\Models\DeviceSession;
use App\Models\Service;
use App\Models\User;
use App\Services\DeviceSessionManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeviceSessionController extends Controller
{
    public function index(Request $request): View
    {
        $date = (string) $request->query('date', today()->format('Y-m-d'));
        if ($date === '') {
            $date = today()->format('Y-m-d');
        }
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $request->validate([
            'date' => ['nullable', Rule::when($date === 'all', ['in:all'], ['date_format:Y-m-d'])],
            'status' => ['nullable', Rule::in(DeviceSession::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $sessions = DeviceSession::query()->with(['client', 'device', 'service', 'operator', 'clientPackage.package', 'packageCreditDecision'])
            ->when($date !== 'all', fn (Builder $query) => $query->whereDate('session_date', $date))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->whereHas('client', fn (Builder $client) => $client->where('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('file_number', 'like', '%'.$search.'%'))
                        ->orWhereHas('service', fn (Builder $service) => $service->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('session_date')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.sessions.index', compact('sessions', 'date', 'status', 'search'));
    }

    public function show(DeviceSession $session, Request $request): View
    {
        $session->load(['client', 'device', 'service', 'operator', 'creator', 'clientPackage.package']);
        if ($request->user()->hasPermissionTo('sessions.manage')) {
            $session->load('measurements.recorder');
        }

        return view('admin.sessions.show', compact('session'));
    }

    public function create(): View
    {
        $clientId = request()->session()->getOldInput('client_id');
        $initialClient = $clientId ? Client::where('status', 'active')->find($clientId) : null;

        return view('admin.sessions.create', $this->formData($initialClient, null));
    }

    public function createForPackage(ClientPackage $clientPackage): View
    {
        abort_unless($clientPackage->status === 'active', 422, 'ثبت جلسه از این بسته در دسترس نیست.');
        $clientPackage->load(['client', 'package.services']);

        return view('admin.sessions.create', $this->formData($clientPackage->client, $clientPackage) + [
            'remaining' => $clientPackage->remainingSessions(),
        ]);
    }

    public function store(Request $request, DeviceSessionManager $manager): RedirectResponse
    {
        $data = $this->validateSession($request);
        $session = $manager->schedule($data, $request->user());

        return redirect()->route('admin.sessions.index', ['date' => $session->session_date->toDateString()])->with('status', 'جلسه در وضعیت زمان‌بندی‌شده ثبت شد.');
    }

    public function storeForPackage(ClientPackage $clientPackage, Request $request, DeviceSessionManager $manager): RedirectResponse
    {
        $data = $this->validateSession($request, false);
        $data['client_id'] = $clientPackage->client_id;
        $session = $manager->schedule($data, $request->user(), $clientPackage);

        return redirect()->route('admin.sessions.index', ['date' => $session->session_date->toDateString()])->with('status', 'جلسه برای بسته زمان‌بندی شد؛ اعتبار هنگام تکمیل تراکنشی مصرف می‌شود.');
    }

    public function complete(DeviceSession $session, Request $request, DeviceSessionManager $manager): RedirectResponse
    {
        $manager->complete($session, $request->user());

        return back()->with('status', 'جلسه تکمیل و در صورت وابستگی به بسته، اعتبار آن به‌صورت تراکنشی مصرف شد.');
    }

    public function close(DeviceSession $session, Request $request, DeviceSessionManager $manager): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['cancelled', 'missed'])],
            'status_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $manager->close($session, $data['status'], $data['status_note'] ?? null, $request->user());

        return back()->with('status', 'وضعیت جلسه ثبت شد؛ درباره اعتبار بسته تصمیم خودکار گرفته نشده است.');
    }

    private function validateSession(Request $request, bool $requireClient = true): array
    {
        return $request->validate([
            'client_id' => [$requireClient ? 'required' : 'nullable', 'integer', 'exists:clients,id'],
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'operator_id' => ['nullable', 'integer', 'exists:users,id'],
            'session_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function formData(?Client $initialClient, ?ClientPackage $clientPackage): array
    {
        $serviceIds = $clientPackage?->package?->services?->pluck('id')->all();
        $services = Service::query()->where('is_active', true)
            ->when($serviceIds !== null, fn (Builder $query) => $query->whereIn('id', $serviceIds))
            ->whereHas('devices', fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('name')->get();
        $devices = Device::query()->where('is_active', true)
            ->when($serviceIds !== null, fn (Builder $query) => $query->whereHas('services', fn (Builder $service) => $service->whereIn('services.id', $serviceIds)))
            ->with(['services' => fn (Builder $query) => $query->where('is_active', true)->orderBy('name')])
            ->orderBy('name')->get();
        $operators = User::where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->where('name', 'operator'))
            ->orderBy('name')->get(['id', 'name']);

        return compact('initialClient', 'clientPackage', 'services', 'devices', 'operators');
    }
}
