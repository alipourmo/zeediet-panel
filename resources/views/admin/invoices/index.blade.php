@extends('layouts.app')

@section('title', 'فاکتورها')
@section('content')
    <div class="page-header"><div><p class="eyebrow">امور مالی · تومان</p><h1>فاکتورها</h1><p class="muted">پیش‌نویس‌ها قابل ویرایش‌اند؛ صدور و ثبت پرداخت، اقدام جداگانه و ممیزی‌شده است.</p></div>
@can('finance.manage')<a class="button button-primary" href="{{ route('admin.invoices.create') }}"><x-icon name="plus" /> فاکتور دستی</a>
@endcan</div>
    <section class="stats-grid appointment-stats"><article class="stat-card"><div class="stat-icon soft"><x-icon name="clock-4" /></div><div><span>پیش‌نویس</span><strong>{{ number_format($counts['draft']) }}</strong><small>آماده ویرایش/صدور</small></div></article><article class="stat-card"><div class="stat-icon coral"><x-icon name="clock-3" /></div><div><span>صادرشده / نیمه‌پرداخت</span><strong>{{ number_format($counts['issued']) }}</strong><small>نیازمند پیگیری</small></div></article><article class="stat-card"><div class="stat-icon dark"><x-icon name="check" /></div><div><span>تسویه‌شده</span><strong>{{ number_format($counts['paid']) }}</strong><small>پرداخت ثبت‌شده</small></div></article></section>
    <section class="panel"><form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="شماره فاکتور، نام یا شماره پرونده" aria-label="جست‌وجوی فاکتور"></label><select class="filter-select" name="status" aria-label="وضعیت فاکتور"><option value="">همه وضعیت‌ها</option>
@foreach(['draft'=>'پیش‌نویس','issued'=>'صادرشده','partially_paid'=>'نیمه‌پرداخت','paid'=>'تسویه‌شده','cancelled'=>'لغوشده'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
@endforeach</select><button class="button button-secondary" type="submit">اعمال</button></form>
        @if($invoices->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="receipt-text" /></div><h3>فاکتوری پیدا نشد</h3><p>با شرح، تعداد و قیمت دستی، پیش‌نویس بسازید.</p>
@can('finance.manage')<a class="button button-primary" href="{{ route('admin.invoices.create') }}">ساخت پیش‌نویس</a>
@endcan</div>
@else<div class="table-wrap"><table><thead><tr><th>شماره</th><th>مراجع</th><th>مبلغ</th><th>وضعیت</th><th>موعد</th><th>تاریخ ایجاد</th><th>عملیات</th></tr></thead><tbody>
@foreach($invoices as $invoice)<tr><td data-label="شماره"><strong dir="ltr">{{ $invoice->invoice_number }}</strong></td><td data-label="مراجع">{{ $invoice->client->full_name }}<small class="table-sub">{{ $invoice->client->file_number }}</small></td><td data-label="مبلغ">{{ \App\Services\MoneyFormatter::format($invoice->getRawOriginal('total_amount')) }} تومان</td><td data-label="وضعیت"><span class="badge {{ $invoice->status==='paid' ? 'badge-success' : ($invoice->status==='cancelled' ? 'badge-neutral' : 'badge-soft') }}">{{ ['draft'=>'پیش‌نویس','issued'=>'صادرشده','partially_paid'=>'نیمه‌پرداخت','paid'=>'تسویه‌شده','cancelled'=>'لغوشده'][$invoice->status] }}</span></td><td data-label="موعد">{{ $invoice->due_date?->format('Y-m-d') ?? '—' }}</td><td data-label="ایجاد">{{ $invoice->created_at->format('Y-m-d') }}</td><td data-label="عملیات"><a class="button button-secondary button-sm" href="{{ route('admin.invoices.show',$invoice) }}">جزئیات</a></td></tr>
@endforeach</tbody></table></div><div class="pagination-wrap">{{ $invoices->links() }}</div>
@endif
    </section>
@endsection
