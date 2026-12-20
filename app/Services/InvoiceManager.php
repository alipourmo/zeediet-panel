<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\ClientPackage;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvoiceManager
{
    public function createDraft(int $clientId, array $data, User $actor): Invoice
    {
        [$items, $subtotal] = $this->normalizeItems($data['items']);
        $discount = MoneyMath::cents($data['discount_amount'] ?? '0');
        $tax = MoneyMath::cents($data['tax_amount'] ?? '0');
        $totals = $this->totals($subtotal, $discount, $tax);

        return DB::transaction(function () use ($clientId, $data, $actor, $items, $discount, $tax, $totals): Invoice {
            $invoice = Invoice::create([
                'client_id' => $clientId,
                'invoice_number' => $this->nextInvoiceNumber(),
                'status' => 'draft',
                'total_amount' => MoneyMath::decimal($totals['total']),
                'discount_amount' => MoneyMath::decimal($discount),
                'tax_amount' => MoneyMath::decimal($tax),
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $actor->id,
            ]);
            $this->insertItems($invoice, $items);

            return $invoice->refresh();
        });
    }

    public function updateDraft(Invoice $invoice, array $data): void
    {
        [$items, $subtotal] = $this->normalizeItems($data['items']);
        $discount = MoneyMath::cents($data['discount_amount'] ?? '0');
        $tax = MoneyMath::cents($data['tax_amount'] ?? '0');
        $totals = $this->totals($subtotal, $discount, $tax);
        $invoice->items()->delete();
        $invoice->update([
            'total_amount' => MoneyMath::decimal($totals['total']),
            'discount_amount' => MoneyMath::decimal($discount),
            'tax_amount' => MoneyMath::decimal($tax),
            'due_date' => $data['due_date'] ?? null,
        ]);
        $this->insertItems($invoice, $items);
    }

    public function issue(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'draft', 422, 'فقط پیش‌نویس قابل صدور است.');
            abort_unless($locked->items()->exists(), 422, 'فاکتور بدون ردیف قابل صدور نیست.');
            abort_if(MoneyMath::cents($locked->getRawOriginal('total_amount')) < 1, 422, 'فاکتور با مبلغ صفر قابل صدور نیست.');
            $locked->update(['status' => 'issued']);
            app(AuditLogger::class)->record('invoices.issued', $locked, ['status' => 'draft'], ['status' => 'issued', 'invoice_number' => $locked->invoice_number, 'total_amount' => $locked->getRawOriginal('total_amount')]);
        });
    }

    public function recordPayment(Invoice $invoice, array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $actor): Payment {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['issued', 'partially_paid'], true), 422, 'فقط فاکتور صادرشده و تسویه‌نشده پرداخت می‌پذیرد.');
            $amount = MoneyMath::cents($data['amount']);
            abort_if($amount < 1, 422, 'مبلغ پرداخت باید بیشتر از صفر باشد.');
            $committed = $this->netPaidCents($locked) + $this->pendingPaymentsCents($locked);
            abort_if($committed + $amount > MoneyMath::cents($locked->getRawOriginal('total_amount')), 422, 'مجموع پرداخت‌های ثبت‌شده از مانده فاکتور بیشتر می‌شود.');

            $payment = Payment::create([
                'invoice_id' => $locked->id,
                'client_id' => $locked->client_id,
                'amount' => MoneyMath::decimal($amount),
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'status' => $data['status'],
                'received_by' => $actor->id,
            ]);
            $this->refreshInvoicePaymentStatus($locked);
            app(AuditLogger::class)->record('payments.recorded', $payment, [], [
                'invoice_id' => $locked->id,
                'client_id' => $locked->client_id,
                'amount' => $payment->getRawOriginal('amount'),
                'payment_method' => $payment->payment_method,
                'status' => $payment->status,
            ]);

            return $payment;
        });
    }

    public function resolvePayment(Payment $payment, string $status): void
    {
        abort_unless(in_array($status, ['completed', 'failed'], true), 422);
        DB::transaction(function () use ($payment, $status): void {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedPayment->status === 'pending', 422, 'فقط پرداخت در انتظار قابل تعیین تکلیف است.');
            $invoice = $lockedPayment->invoice_id ? Invoice::whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail() : null;
            if ($status === 'completed' && $invoice) {
                abort_unless(in_array($invoice->status, ['issued', 'partially_paid'], true), 422, 'وضعیت فاکتور اجازه تأیید این پرداخت را نمی‌دهد.');
                $pending = $this->pendingPaymentsCents($invoice) - MoneyMath::cents($lockedPayment->getRawOriginal('amount'));
                $committed = $this->netPaidCents($invoice) + max(0, $pending);
                abort_if($committed + MoneyMath::cents($lockedPayment->getRawOriginal('amount')) > MoneyMath::cents($invoice->getRawOriginal('total_amount')), 422, 'تأیید پرداخت از مبلغ فاکتور بیشتر می‌شود.');
            }
            $oldStatus = $lockedPayment->status;
            $lockedPayment->update(['status' => $status]);
            if ($invoice) {
                $this->refreshInvoicePaymentStatus($invoice);
            }
            app(AuditLogger::class)->record('payments.status_changed', $lockedPayment, ['status' => $oldStatus], [
                'status' => $lockedPayment->status,
                'invoice_id' => $lockedPayment->invoice_id,
                'amount' => $lockedPayment->getRawOriginal('amount'),
            ]);
        });
    }

    public function refund(Payment $payment, array $data, User $actor): Refund
    {
        return DB::transaction(function () use ($payment, $data, $actor): Refund {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedPayment->status === 'completed', 422, 'بازپرداخت فقط برای پرداخت تکمیل‌شده ثبت می‌شود.');
            $invoice = $lockedPayment->invoice_id ? Invoice::whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail() : null;
            $paidCents = MoneyMath::cents($lockedPayment->getRawOriginal('amount'));
            $refundedCents = 0;
            foreach (Refund::where('payment_id', $lockedPayment->id)->get(['amount']) as $existingRefund) {
                $refundedCents += MoneyMath::cents($existingRefund->getRawOriginal('amount'));
            }
            $refundCents = MoneyMath::cents($data['amount']);
            abort_if($refundCents < 1 || $refundCents > $paidCents - $refundedCents, 422, 'مبلغ بازپرداخت باید مثبت و از مانده پرداخت‌شده بیشتر نباشد.');

            $refund = Refund::create([
                'payment_id' => $lockedPayment->id,
                'amount' => MoneyMath::decimal($refundCents),
                'reason' => $data['reason'],
                'refunded_by' => $actor->id,
            ]);
            if ($refundCents === $paidCents - $refundedCents) {
                $lockedPayment->update(['status' => 'refunded']);
            }
            if ($invoice) {
                $this->refreshInvoicePaymentStatus($invoice);
            }
            app(AuditLogger::class)->record('payments.refunded', $refund, [], [
                'payment_id' => $lockedPayment->id,
                'invoice_id' => $lockedPayment->invoice_id,
                'amount' => $refund->getRawOriginal('amount'),
            ]);

            return $refund;
        });
    }

    public function paymentSummary(Invoice $invoice): array
    {
        $paid = $this->netPaidCents($invoice);
        $pending = $this->pendingPaymentsCents($invoice);
        $total = MoneyMath::cents($invoice->getRawOriginal('total_amount'));

        return [
            'paid' => MoneyMath::decimal($paid),
            'pending' => MoneyMath::decimal($pending),
            'balance' => MoneyMath::decimal(max(0, $total - $paid)),
            'paid_cents' => $paid,
            'pending_cents' => $pending,
            'total_cents' => $total,
        ];
    }

    public function cancel(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['draft', 'issued', 'partially_paid', 'paid'], true), 422, 'فاکتور در این وضعیت قابل لغو نیست.');
            abort_if(Payment::where('invoice_id', $locked->id)->whereIn('status', ['completed', 'pending'])->exists(), 422, 'ابتدا پرداخت‌های تکمیل‌شده را بازپرداخت و پرداخت‌های در انتظار را تعیین تکلیف کنید.');
            $oldStatus = $locked->status;
            $locked->update(['status' => 'cancelled']);
            app(AuditLogger::class)->record('invoices.cancelled', $locked, ['status' => $oldStatus], ['status' => 'cancelled']);
        });
    }

    private function netPaidCents(Invoice $invoice): int
    {
        $paymentIds = Payment::where('invoice_id', $invoice->id)->whereIn('status', ['completed', 'refunded'])->pluck('id');
        $paid = 0;
        foreach (Payment::whereIn('id', $paymentIds)->get(['amount']) as $payment) {
            $paid += MoneyMath::cents($payment->getRawOriginal('amount'));
        }
        $refunded = 0;
        foreach (Refund::whereIn('payment_id', $paymentIds)->get(['amount']) as $refund) {
            $refunded += MoneyMath::cents($refund->getRawOriginal('amount'));
        }

        return max(0, $paid - $refunded);
    }

    private function pendingPaymentsCents(Invoice $invoice): int
    {
        $pending = 0;
        foreach (Payment::where('invoice_id', $invoice->id)->where('status', 'pending')->get(['amount']) as $payment) {
            $pending += MoneyMath::cents($payment->getRawOriginal('amount'));
        }

        return $pending;
    }

    private function refreshInvoicePaymentStatus(Invoice $invoice): void
    {
        if ($invoice->status === 'cancelled' || $invoice->status === 'draft') {
            return;
        }
        $paid = $this->netPaidCents($invoice);
        $total = MoneyMath::cents($invoice->getRawOriginal('total_amount'));
        $status = $paid >= $total ? 'paid' : ($paid > 0 ? 'partially_paid' : 'issued');
        $invoice->update(['status' => $status]);
        $clientPackage = ClientPackage::where('invoice_id', $invoice->id)->lockForUpdate()->first();
        if ($clientPackage) {
            $clientPackage->update(['paid_amount' => MoneyMath::decimal($paid)]);
        }
    }

    private function normalizeItems(array $rawItems): array
    {
        abort_if(count($rawItems) < 1 || count($rawItems) > 30, 422, 'فاکتور باید بین ۱ تا ۳۰ ردیف داشته باشد.');
        $items = [];
        $subtotal = 0;
        foreach ($rawItems as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            abort_if($description === '' || mb_strlen($description) > 500, 422, 'شرح هر ردیف الزامی است و حداکثر ۵۰۰ نویسه دارد.');
            $quantityHundredths = MoneyMath::hundredths($row['quantity'] ?? '');
            $unitPriceCents = MoneyMath::cents($row['unit_price'] ?? '');
            abort_if($quantityHundredths < 1 || $quantityHundredths > 100_000, 422, 'تعداد هر ردیف باید بین ۰٫۰۱ و ۱٬۰۰۰ باشد.');
            $lineCents = MoneyMath::lineTotalCents($quantityHundredths, $unitPriceCents);
            $subtotal += $lineCents;
            abort_if($subtotal > MoneyMath::MAX_CENTS, 422, 'جمع ردیف‌های فاکتور از سقف مبلغ قابل ذخیره بیشتر است.');
            $items[] = [
                'description' => $description,
                'quantity' => MoneyMath::decimal($quantityHundredths),
                'unit_price' => MoneyMath::decimal($unitPriceCents),
                'total' => MoneyMath::decimal($lineCents),
            ];
        }

        return [$items, $subtotal];
    }

    private function totals(int $subtotal, int $discount, int $tax): array
    {
        abort_if($discount > $subtotal, 422, 'تخفیف نمی‌تواند از جمع ردیف‌های فاکتور بیشتر باشد.');
        abort_if($tax > MoneyMath::MAX_CENTS || $subtotal - $discount + $tax > MoneyMath::MAX_CENTS, 422, 'مبلغ نهایی از سقف قابل ذخیره بیشتر است.');

        return ['subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'total' => $subtotal - $discount + $tax];
    }

    private function insertItems(Invoice $invoice, array $items): void
    {
        foreach ($items as $item) {
            $invoice->items()->create($item);
        }
    }

    private function nextInvoiceNumber(): string
    {
        $sequence = DB::table('invoice_sequences')->where('name', 'invoice')->lockForUpdate()->first();
        abort_unless($sequence, 500, 'ردیف شماره‌گذاری فاکتور پیکربندی نشده است.');
        DB::table('invoice_sequences')->where('name', 'invoice')->update([
            'next_number' => $sequence->next_number + 1,
            'updated_at' => now(),
        ]);

        return 'ZD-INV-'.str_pad((string) $sequence->next_number, 6, '0', STR_PAD_LEFT);
    }
}
