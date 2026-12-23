@extends('layouts.client')

@section('title', 'پنل مراجع')
@section('content')
    <div class="page-header"><div><p class="eyebrow">سلام {{ $client->first_name }}</p><h1>پنل مراجع ZeeDiet</h1><p class="muted">نوبت‌ها و اطلاعات تأییدشده پرونده شما</p></div><span class="badge badge-success">حساب امن</span></div>

    <section class="client-portal-sections">
        <article class="panel client-portal-section"><div class="panel-heading"><div><h2>نوبت‌های پیش‌رو</h2><p class="muted">نوبت‌های فعال آینده</p></div></div>
@if($appointments->isEmpty())<div class="empty-state"><h3>نوبت پیش‌رویی ثبت نشده است</h3><p>برای رزرو یا تغییر نوبت با پذیرش کلینیک تماس بگیرید.</p></div>
@else<div class="table-wrap"><table><thead><tr><th>تاریخ</th><th>زمان</th><th>خدمت</th><th>وضعیت</th></tr></thead><tbody>
@foreach($appointments as $appointment)<tr><td data-label="تاریخ"><span x-data="jalaliDateLabel(@js($appointment->appointment_date->format('Y-m-d')), @js(config('app.timezone')))" x-text="label">{{ $appointment->appointment_date->format('Y-m-d') }}</span></td><td data-label="زمان" dir="ltr">{{ substr($appointment->start_time,0,5) }}–{{ substr($appointment->end_time,0,5) }}</td><td data-label="خدمت">{{ $appointment->services->pluck('name')->join('، ') ?: '—' }}</td><td data-label="وضعیت">{{ ['pending'=>'در انتظار تأیید','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام'][$appointment->status] ?? 'ثبت‌شده' }}</td></tr>
@endforeach</tbody></table></div>
@endif</article>

        <article class="panel client-portal-section"><div class="panel-heading"><div><h2>گزارش‌های آنالیز</h2><p class="muted">فقط گزارش‌های تأییدشده</p></div></div>
@if($assessments->isEmpty())<div class="empty-state"><h3>گزارش تأییدشده‌ای برای نمایش نیست</h3></div>
@else<div class="client-portal-list">
@foreach($assessments as $report)<a class="client-portal-list-item" href="{{ route('client.portal.assessments.show',$report) }}"><span><strong>آنالیز بدن · {{ $report->assessment_date->format('Y-m-d') }}</strong><small>گزارش تأییدشده</small></span><span class="text-link">مشاهده <x-icon name="arrow-left" /></span></a>
@endforeach</div>
@endif</article>

        <article class="panel client-portal-section"><div class="panel-heading"><div><h2>برنامه‌های غذایی</h2><p class="muted">فقط نسخه‌های منتشرشده</p></div></div>
@if($plans->isEmpty())<div class="empty-state"><h3>برنامه منتشرشده‌ای برای نمایش نیست</h3></div>
@else<div class="client-portal-list">
@foreach($plans as $plan)<a class="client-portal-list-item" href="{{ route('client.portal.plans.show',$plan) }}"><span><strong>{{ $plan->title }}</strong><small>{{ $plan->published_at?->format('Y-m-d') ?? '—' }} · نسخه {{ $plan->latestVersion?->version_number ?? '—' }}</small></span><span class="text-link">مشاهده <x-icon name="arrow-left" /></span></a>
@endforeach</div>
@endif</article>

        <article class="panel client-portal-section"><div class="panel-heading"><div><h2>فاکتورها</h2><p class="muted">فاکتورهای صادرشده و تسویه‌شده</p></div></div>
@if($invoices->isEmpty())<div class="empty-state"><h3>فاکتوری برای نمایش نیست</h3></div>
@else<div class="client-portal-list">
@foreach($invoices as $invoice)<a class="client-portal-list-item" href="{{ route('client.portal.invoices.show',$invoice) }}"><span><strong dir="ltr">{{ $invoice->invoice_number }}</strong><small>{{ \App\Services\MoneyFormatter::format($invoice->getRawOriginal('total_amount')) }} تومان</small></span><span class="badge {{ $invoice->status==='paid' ? 'badge-success' : 'badge-soft' }}">{{ $invoice->status==='paid' ? 'تسویه‌شده' : 'قابل پرداخت' }}</span></a>
@endforeach</div>
@endif</article>
    </section>
@endsection
