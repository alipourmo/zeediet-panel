<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientPackage;
use App\Models\Package;
use App\Services\DeviceSessionManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientPackageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'completed', 'cancelled', 'expired', 'all'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'active';
        $clientPackages = ClientPackage::query()
            ->with(['client', 'package'])
            ->withSum('transactions', 'sessions')
            ->withCount(['deviceSessions as scheduled_sessions' => fn (Builder $query) => $query->where('status', 'scheduled')])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->whereHas('client', fn (Builder $client) => $client->where('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('file_number', 'like', '%'.$search.'%'))
                        ->orWhereHas('package', fn (Builder $package) => $package->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('admin.client-packages.index', compact('clientPackages', 'search', 'status'));
    }

    public function create(): View
    {
        $clientId = old('client_id', request()->query('client_id'));
        $initialClient = is_scalar($clientId) ? Client::where('status', 'active')->find($clientId) : null;
        $packages = Package::where('is_active', true)->with('services')->orderBy('name')->get();
        $requestedPackage = request()->query('package_id');
        $selectedPackageId = is_scalar($requestedPackage) && $packages->contains('id', (int) $requestedPackage)
            ? (int) $requestedPackage : null;

        return view('admin.client-packages.create', compact('initialClient', 'packages', 'selectedPackageId'));
    }

    public function store(Request $request, DeviceSessionManager $manager): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'purchase_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $clientPackage = $manager->assignPackage($data, $request->user());

        return redirect()->route('admin.client-packages.show', $clientPackage)->with('status', 'بسته برای مراجع ثبت شد. ثبت پرداخت و فاکتور مالی در ماژول مالی انجام خواهد شد.');
    }

    public function show(ClientPackage $clientPackage): View
    {
        return view('admin.client-packages.show', [
            'clientPackage' => $clientPackage->load(['client', 'package.services', 'invoice', 'creator', 'transactions.creator', 'deviceSessions.device', 'deviceSessions.service', 'deviceSessions.operator']),
            'remaining' => $clientPackage->remainingSessions(),
        ]);
    }
}
