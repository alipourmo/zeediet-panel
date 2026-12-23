@extends('layouts.app')

@section('title', 'نوبت‌ها')
@section('content')
    <div class="page-header"><div><p class="eyebrow">عملیات پذیرش</p><h1>نوبت‌ها</h1><p class="muted">برنامه نوبت‌ها و وضعیت پذیرش</p></div><div class="header-actions"><a class="button button-secondary" href="{{ route('admin.appointments.calendar') }}">تقویم شمسی</a>
@can('appointments.create')<a class="button button-primary" href="{{ route('admin.appointments.create') }}"><x-icon name="plus" /> ثبت نوبت</a>
@endcan</div></div>
    <section class="stats-grid appointment-stats">
        <article class="stat-card"><div class="stat-icon coral"><x-icon name="clock-3" /></div><div><span>کل نوبت‌های امروز</span><strong>{{ number_format($stats['today_total']) }}</strong><small>مبنای آمار: امروز</small></div></article>
        <article class="stat-card"><div class="stat-icon soft"><x-icon name="clock-4" /></div><div><span>در انتظار</span><strong>{{ number_format($stats['today_pending']) }}</strong><small>نیازمند تعیین وضعیت</small></div></article>
        <article class="stat-card"><div class="stat-icon dark"><x-icon name="check" /></div><div><span>تأییدشده</span><strong>{{ number_format($stats['today_confirmed']) }}</strong><small>برای امروز</small></div></article>
        <article class="stat-card"><div class="stat-icon soft"><x-icon name="x" /></div><div><span>لغوشده</span><strong>{{ number_format($stats['today_cancelled']) }}</strong><small>برای امروز</small></div></article>
    </section>
    @php
        $navigationDate = $date === 'all' ? today()->toImmutable() : \Carbon\CarbonImmutable::parse($date, config('app.timezone'));
        $dateFilters = array_filter(['q' => $search, 'status' => $status], fn ($value) => $value !== '');
    @endphp
    <nav class="action-group" aria-label="جابجایی تاریخ نوبت‌ها" style="margin-bottom:16px;flex-wrap:wrap">
        <a class="button button-secondary" href="{{ route('admin.appointments.index', $dateFilters + ['date' => $navigationDate->subDay()->toDateString()]) }}"><x-icon name="arrow-right" /> روز قبل</a>
        <a class="button {{ $date === today()->toDateString() ? 'button-primary' : 'button-secondary' }}" href="{{ route('admin.appointments.index', $dateFilters + ['date' => today()->toDateString()]) }}" @if($date === today()->toDateString()) aria-current="date" @endif>نوبت‌های امروز</a>
        <a class="button button-secondary" href="{{ route('admin.appointments.index', $dateFilters + ['date' => $navigationDate->addDay()->toDateString()]) }}">روز بعد <x-icon name="arrow-left" /></a>
    </nav>
    <section class="panel">
        <form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="{{ $canViewClientMobile ? 'نام، موبایل یا شماره پرونده' : 'نام یا شماره پرونده' }}" aria-label="جست‌وجوی نوبت"></label><div x-data="jalaliDateInput(@js($date==='all' ? '' : $date), @js(config('app.timezone')))" class="jalali-date-filter"><input class="filter-input" type="text" dir="ltr" inputmode="numeric" x-ref="jalaliDate" x-model="jalali" @input="convert" placeholder="تاریخ شمسی" aria-label="تاریخ نوبت"><input type="hidden" name="date" :value="gregorian"></div><select class="filter-select" name="status" aria-label="وضعیت نوبت"><option value="">همه وضعیت‌ها</option>
@foreach(['pending'=>'در انتظار','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام','completed'=>'انجام‌شده','cancelled'=>'لغوشده','no_show'=>'عدم حضور'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
@endforeach</select><button class="button button-secondary" type="submit">اعمال فیلتر</button><a class="button button-quiet" href="{{ route('admin.appointments.index', ['date'=>'all']) }}">همه تاریخ‌ها</a></form>
        @if($appointments->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="clock-3" /></div><h3>نوبتی برای نمایش پیدا نشد</h3><p>{{ $search || $status ? 'فیلترها را تغییر دهید یا نوبت تازه‌ای ثبت کنید.' : 'در این تاریخ هنوز نوبتی ثبت نشده است.' }}</p>
@can('appointments.create')<a class="button button-primary" href="{{ route('admin.appointments.create') }}">ثبت نوبت</a>
@endcan</div>
        @else<div class="table-wrap"><table><thead><tr><th>زمان</th><th>مراجع</th><th>خدمت</th><th>دستگاه / مسئول</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
            @foreach($appointments as $appointment)<tr><td data-label="زمان"><strong>{{ $appointment->formattedStartTime() }}</strong><small class="table-sub"><span x-data="jalaliDateLabel(@js($appointment->appointment_date->format('Y-m-d')), @js(config('app.timezone')))" x-text="label">{{ $appointment->appointment_date->format('Y-m-d') }}</span> · تا {{ $appointment->formattedEndTime() }}</small></td><td data-label="مراجع">
@if($canViewClientMobile)<a class="table-link" href="{{ route('admin.clients.show', $appointment->client) }}">{{ $appointment->client->full_name }}</a>
@else{{ $appointment->client->full_name }}
@endif
@if($canViewClientMobile)<small class="table-sub" dir="ltr">{{ $appointment->client->mobile }}</small>
@endif</td><td data-label="خدمت">{{ $appointment->services->pluck('name')->join('، ') ?: '—' }}</td><td data-label="دستگاه / مسئول">{{ $appointment->device?->name ?? '—' }}<small class="table-sub">متخصص/مسئول: {{ $appointment->assignedStaff?->name ?? 'تعیین‌نشده' }}</small><small class="table-sub">اپراتور: {{ $appointment->assignedOperator?->name ?? '—' }}</small></td><td data-label="وضعیت"><span class="badge {{ in_array($appointment->status,['confirmed','checked_in','completed'],true) ? 'badge-success' : ($appointment->status==='cancelled' ? 'badge-danger' : 'badge-neutral') }}">{{ ['pending'=>'در انتظار','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام','completed'=>'انجام‌شده','cancelled'=>'لغوشده','no_show'=>'عدم حضور'][$appointment->status] ?? $appointment->status }}</span></td><td data-label="عملیات"><a class="button button-secondary button-sm" href="{{ route('admin.appointments.show', $appointment) }}">جزئیات</a></td></tr>
@endforeach
        </tbody></table></div><div class="pagination-wrap">{{ $appointments->links() }}</div>
@endif
    </section>
@endsection
