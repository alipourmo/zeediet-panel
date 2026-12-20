<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\AuditLogger;
use App\Services\InvoiceManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $request->validate([
            'status' => ['nullable', Rule::in(Invoice::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $invoices = Invoice::query()->with('client')
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('invoice_number', 'like', '%'.$search.'%')
                        ->orWhereHas('client', fn (Builder $client) => $client->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')
                            ->orWhere('file_number', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('created_at')->paginate(20)->withQueryString();
        $counts = [
            'draft' => Invoice::where('status', 'draft')->count(),
            'issued' => Invoice::whereIn('status', ['issued', 'partially_paid'])->count(),
            'paid' => Invoice::where('status', 'paid')->count(),
        ];

        return view('admin.invoices.index', compact('invoices', 'status', 'search', 'counts'));
    }

    public function create(): View
    {
        $clientId = request()->session()->getOldInput('client_id');
        $initialClient = $clientId ? Client::where('status', 'active')->find($clientId) : null;

        return view('admin.invoices.form', ['invoice' => null, 'initialClient' => $initialClient, 'editing' => false]);
    }

    public function store(Request $request, InvoiceManager $manager, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validateInvoice($request, true);
        $invoice = DB::transaction(function () use ($manager, $data, $request, $audit): Invoice {
            $client = Client::whereKey($data['client_id'])->where('status', 'active')->lockForUpdate()->firstOrFail();
            $invoice = $manager->createDraft($client->id, $data, $request->user());
            $audit->record('invoices.created', $invoice, [], [
                'client_id' => $client->id,
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => $invoice->getRawOriginal('total_amount'),
                'items_count' => $invoice->items()->count(),
            ]);

            return $invoice;
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'پیش‌نویس فاکتور ثبت شد.');
    }

    public function show(Invoice $invoice, InvoiceManager $manager): View
    {
        $invoice->load(['client', 'creator', 'items', 'payments.receiver', 'payments.refunds.refundedBy']);
        $refundableCents = [];
        foreach ($invoice->payments as $payment) {
            $refunded = 0;
            foreach ($payment->refunds as $refund) {
                $refunded += \App\Services\MoneyMath::cents($refund->getRawOriginal('amount'));
            }
            $refundableCents[$payment->id] = max(0, \App\Services\MoneyMath::cents($payment->getRawOriginal('amount')) - $refunded);
        }

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'paymentSummary' => $manager->paymentSummary($invoice),
            'refundableCents' => $refundableCents,
        ]);
    }

    public function edit(Invoice $invoice): View
    {
        abort_unless($invoice->status === 'draft', 422, 'فقط پیش‌نویس فاکتور قابل ویرایش است.');
        $invoice->load(['client', 'items']);

        return view('admin.invoices.form', ['invoice' => $invoice, 'initialClient' => $invoice->client, 'editing' => true]);
    }

    public function update(Invoice $invoice, Request $request, InvoiceManager $manager, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validateInvoice($request, false);
        DB::transaction(function () use ($invoice, $data, $manager, $audit): void {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'draft', 422, 'فقط پیش‌نویس فاکتور قابل ویرایش است.');
            $old = ['total_amount' => $locked->getRawOriginal('total_amount'), 'discount_amount' => $locked->getRawOriginal('discount_amount'), 'tax_amount' => $locked->getRawOriginal('tax_amount')];
            $manager->updateDraft($locked, $data);
            $audit->record('invoices.draft_updated', $locked, $old, [
                'total_amount' => $locked->fresh()->getRawOriginal('total_amount'),
                'items_count' => $locked->items()->count(),
            ]);
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'پیش‌نویس فاکتور به‌روزرسانی شد.');
    }

    public function issue(Invoice $invoice, InvoiceManager $manager): RedirectResponse
    {
        $manager->issue($invoice);

        return back()->with('status', 'فاکتور صادر شد و Snapshot آن دیگر قابل ویرایش نیست.');
    }

    public function cancel(Invoice $invoice, InvoiceManager $manager): RedirectResponse
    {
        $manager->cancel($invoice);

        return back()->with('status', 'فاکتور لغو شد؛ این عملیات پرداخت یا بازپرداخت ثبت نمی‌کند.');
    }

    public function storePayment(Invoice $invoice, Request $request, InvoiceManager $manager): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['completed', 'pending', 'failed'])],
        ]);
        $manager->recordPayment($invoice, $data, $request->user());

        return back()->with('status', 'پرداخت دستی ثبت شد؛ هیچ درگاه یا تراکنش آنلاین از این فرم اجرا نمی‌شود.');
    }

    public function resolvePayment(Payment $payment, Request $request, InvoiceManager $manager): RedirectResponse
    {
        abort_unless($payment->invoice_id, 422, 'این پرداخت به فاکتور متصل نیست.');
        $data = $request->validate(['status' => ['required', Rule::in(['completed', 'failed'])]]);
        $manager->resolvePayment($payment, $data['status']);

        return redirect()->route('admin.invoices.show', $payment->invoice_id)->with('status', 'وضعیت پرداخت ثبت شد.');
    }

    public function refund(Payment $payment, Request $request, InvoiceManager $manager): RedirectResponse
    {
        abort_unless($payment->invoice_id, 422, 'این پرداخت به فاکتور متصل نیست.');
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        $manager->refund($payment, $data, $request->user());

        return redirect()->route('admin.invoices.show', $payment->invoice_id)->with('status', 'بازپرداخت در دفتر ثبت شد؛ انتقال وجه بیرون از سامانه انجام می‌شود.');
    }

    private function validateInvoice(Request $request, bool $requireClient): array
    {
        return $request->validate([
            'client_id' => [$requireClient ? 'required' : 'nullable', 'integer', 'exists:clients,id'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:1000'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'discount_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'tax_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }
}
