<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\NutritionPlan;
use App\Services\InvoiceManager;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    public function index(Request $request): View
    {
        $client = $this->clientFor($request);
        $appointments = $client->appointments()->with('services')
            ->whereDate('appointment_date', '>=', today())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('appointment_date')->orderBy('start_time')->limit(5)->get();
        $assessments = BodyAssessment::where('client_id', $client->id)->where('status', 'approved')
            ->latest('assessment_date')->limit(5)->get();
        $plans = NutritionPlan::where('client_id', $client->id)->where('status', 'published')
            ->with('latestVersion')->latest('published_at')->limit(5)->get();
        $invoices = Invoice::where('client_id', $client->id)->whereIn('status', ['issued', 'partially_paid', 'paid'])
            ->latest()->limit(5)->get();

        return view('client.portal.dashboard', compact('client', 'appointments', 'assessments', 'plans', 'invoices'));
    }

    public function assessment(Request $request, int $assessment): View
    {
        $client = $this->clientFor($request);
        $report = BodyAssessment::where('client_id', $client->id)
            ->where('status', 'approved')
            ->with('measurements')
            ->findOrFail($assessment);

        return view('client.portal.assessment', compact('client', 'report'));
    }

    public function plan(Request $request, int $plan): View
    {
        $client = $this->clientFor($request);
        $nutritionPlan = NutritionPlan::where('client_id', $client->id)
            ->where('status', 'published')
            ->with('latestVersion')
            ->findOrFail($plan);
        abort_unless($nutritionPlan->latestVersion, 404);

        return view('client.portal.plan', compact('client', 'nutritionPlan'));
    }

    public function invoice(Request $request, int $invoice, InvoiceManager $manager): View
    {
        $client = $this->clientFor($request);
        $record = Invoice::where('client_id', $client->id)
            ->whereIn('status', ['issued', 'partially_paid', 'paid'])
            ->with('items')
            ->findOrFail($invoice);

        return view('client.portal.invoice', [
            'client' => $client,
            'invoice' => $record,
            'paymentSummary' => $manager->paymentSummary($record),
        ]);
    }

    private function clientFor(Request $request): Client
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('client'), 403);

        return Client::where('user_id', $user->id)->where('status', 'active')->firstOrFail();
    }
}
