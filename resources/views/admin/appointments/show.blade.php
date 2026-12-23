@extends('layouts.app')

@section('title', 'جزئیات نوبت')
@section('content')
    @php($statusLabels=['pending'=>'در انتظار','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام','completed'=>'انجام‌شده','cancelled'=>'لغوشده','no_show'=>'عدم حضور'])
    <div class="page-header"><div><p class="eyebrow">جزئیات نوبت #{{ $appointment->id }}</p><h1>{{ $appointment->client->full_name }}</h1><p class="muted"><span x-data="jalaliDateLabel(@js($appointment->appointment_date->format('Y-m-d')), @js(config('app.timezone')))" x-text="label">{{ $appointment->appointment_date->format('Y-m-d') }}</span> · {{ $appointment->formattedStartTime() }} تا {{ $appointment->formattedEndTime() }}</p></div><div class="header-actions"><span class="badge {{ in_array($appointment->status,['confirmed','checked_in','completed'],true) ? 'badge-success' : ($appointment->status==='cancelled' ? 'badge-danger' : 'badge-neutral') }}">{{ $statusLabels[$appointment->status] ?? $appointment->status }}</span>
@if(in_array($appointment->status,['pending','confirmed'],true))
@can('appointments.edit')<a href="{{ route('admin.appointments.edit', $appointment) }}" class="button button-secondary">جابه‌جایی</a>
@endcan @endif</div></div>

    <div class="details-grid">
        <section class="panel"><div class="panel-heading"><div><h2>اطلاعات نوبت</h2></div></div><div class="profile-grid compact"><div><span>تاریخ</span><strong x-data="jalaliDateLabel(@js($appointment->appointment_date->format('Y-m-d')), @js(config('app.timezone')))" x-text="label">{{ $appointment->appointment_date->format('Y-m-d') }}</strong></div><div><span>زمان</span><strong dir="ltr">{{ $appointment->formattedStartTime() }} – {{ $appointment->formattedEndTime() }}</strong></div><div><span>مراجع</span><strong>
@if($canViewClientRecord)<a class="text-link" href="{{ route('admin.clients.show', $appointment->client) }}">{{ $appointment->client->full_name }}</a>
@else{{ $appointment->client->full_name }}
@endif</strong></div>
@if($canViewClientMobile)<div><span>موبایل</span><strong dir="ltr">{{ $appointment->client->mobile }}</strong></div>
@endif<div><span>متخصص / مسئول</span><strong>{{ $appointment->assignedStaff?->name ?? 'تعیین‌نشده' }}</strong></div><div><span>اپراتور</span><strong>{{ $appointment->assignedOperator?->name ?? 'تعیین‌نشده' }}</strong></div><div><span>دستگاه</span><strong>{{ $appointment->device?->name ?? 'نیاز ندارد/تعیین نشده' }}</strong></div><div><span>ثبت‌کننده</span><strong>{{ $appointment->creator?->name ?? '—' }}</strong></div><div class="field-full"><span>خدمت‌ها</span><strong>{{ $appointment->services->pluck('name')->join('، ') ?: '—' }}</strong></div><div class="field-full"><span>یادداشت</span><strong class="long-text">{{ $appointment->notes ?: 'یادداشتی ثبت نشده' }}</strong></div></div></section>
        <section class="panel"><div class="panel-heading"><div><h2>تاریخچه وضعیت</h2><p class="muted">هر تغییر وضعیت در تاریخچه ثبت می‌شود.</p></div></div>
            @if($appointment->statusHistory->isEmpty())<div class="empty-state"><p>تاریخچه‌ای وجود ندارد.</p></div>
@else<div class="timeline">
@foreach($appointment->statusHistory as $history)<article class="timeline-item"><span class="timeline-dot"></span><div><strong>{{ $statusLabels[$history->new_status] ?? $history->new_status }}</strong><p>{{ $history->changedBy?->name ?? 'سامانه' }} · {{ $history->created_at->format('Y-m-d H:i') }}</p>
@if($history->reason)<small>دلیل: {{ $history->reason }}</small>
@endif</div></article>
@endforeach</div>
@endif
        </section>
    </div>

    @if($transitions)
        @can('appointments.status.manage')<section class="panel status-panel"><div class="panel-heading"><div><h2>تغییر وضعیت</h2><p class="muted">وضعیت‌های مجاز برای مرحله فعلی</p></div></div><form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" class="status-form" x-data="{ status: '' }">@csrf @method('PATCH')<div class="field"><label for="status">وضعیت بعدی</label><select id="status" name="status" x-model="status" required><option value="">انتخاب کنید</option>
@foreach($transitions as $next)<option value="{{ $next }}">{{ $statusLabels[$next] ?? $next }}</option>
@endforeach</select></div><div class="field"><label for="reason">دلیل یا توضیح</label><input id="reason" name="reason" maxlength="1500" x-bind:required="status==='cancelled'" placeholder="برای لغو، دلیل الزامی است"></div><button class="button button-primary" type="submit">ثبت وضعیت</button></form></section>
@endcan
    @endif
@endsection
