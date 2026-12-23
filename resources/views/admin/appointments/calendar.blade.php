@extends('layouts.app')

@section('title', 'تقویم نوبت‌ها')
@section('content')
    @php($statusLabels=['pending'=>'در انتظار','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام','completed'=>'انجام‌شده','cancelled'=>'لغوشده','no_show'=>'عدم حضور'])
    <div class="page-header">
        <div><p class="eyebrow">عملیات پذیرش</p><h1>تقویم هفتگی نوبت‌ها</h1><p class="muted">تقویم شمسی · هفته از شنبه · منطقه زمانی کلینیک: {{ config('app.timezone') }}</p></div>
        <div class="header-actions">
            <a class="button button-secondary" href="{{ route('admin.appointments.index') }}">نمای فهرست</a>
            @can('appointments.create')<a class="button button-primary" href="{{ route('admin.appointments.create') }}"><x-icon name="plus" /> ثبت نوبت</a>
@endcan
        </div>
    </div>

    <section class="panel calendar-toolbar">
        <a class="button button-secondary" href="{{ route('admin.appointments.calendar', ['week'=>$previousWeek]) }}" aria-label="هفته قبل">هفته قبل <x-icon name="arrow-left" /></a>
        <strong class="calendar-week-label" data-week-start="{{ $weekStart }}" data-week-end="{{ $weekEnd }}">{{ $weekStart }} – {{ $weekEnd }}</strong>
        <a class="button button-secondary" href="{{ route('admin.appointments.calendar', ['week'=>now()->toDateString()]) }}">این هفته</a>
        <a class="button button-secondary" href="{{ route('admin.appointments.calendar', ['week'=>$nextWeek]) }}" aria-label="هفته بعد"><x-icon name="arrow-right" /> هفته بعد</a>
    </section>

    <section class="appointment-calendar" aria-label="تقویم هفتگی" data-calendar-timezone="{{ config('app.timezone') }}">
        @foreach($calendarDays as $day)
            @php($dayAppointments=$appointmentsByDay->get($day['date'], collect()))
            <article class="calendar-day {{ $day['is_today'] ? 'calendar-day-today' : '' }} {{ !($day['hours']['device']['enabled'] || $day['hours']['nutritionist']['enabled']) ? 'calendar-day-closed' : '' }}">
                <header class="calendar-day-header">
                    <div><span class="calendar-jalali-date" data-gregorian-date="{{ $day['date'] }}">{{ $day['date'] }}</span>
@if($day['is_today'])<span class="badge badge-soft">امروز</span>
@endif</div>
                    <small dir="ltr">{{ $day['date'] }}</small>
                </header>
                <div class="calendar-hours">
                    @if($day['hours']['device']['enabled'])<span>دستگاه {{ $day['hours']['device']['start'] }}–{{ $day['hours']['device']['end'] }}</span>
@endif
                    @if($day['hours']['nutritionist']['enabled'])<span>متخصص {{ $day['hours']['nutritionist']['start'] }}–{{ $day['hours']['nutritionist']['end'] }}</span>
@endif
                    @if(!$day['hours']['device']['enabled'] && !$day['hours']['nutritionist']['enabled'])<span class="muted">تعطیل</span>
@endif
                </div>
                @can('appointments.create')<a class="calendar-add" href="{{ route('admin.appointments.create', ['date'=>$day['date']]) }}"><x-icon name="plus" /> افزودن نوبت</a>
@endcan
                <div class="calendar-events">
                    @forelse($dayAppointments as $appointment)
                        <a class="calendar-event calendar-event-{{ $appointment->status }}" href="{{ route('admin.appointments.show', $appointment) }}">
                            <strong dir="ltr">{{ substr($appointment->start_time, 0, 5) }}–{{ substr($appointment->end_time, 0, 5) }}</strong>
                            <span>{{ $appointment->client->full_name }}</span>
                            <small>{{ $appointment->services->pluck('name')->join('، ') ?: 'خدمتی ثبت نشده' }}</small>
                            <small>{{ $appointment->device?->name ? 'دستگاه: '.$appointment->device->name : '' }}{{ $appointment->assignedStaff ? ' · متخصص: '.$appointment->assignedStaff->name : '' }}{{ $appointment->assignedOperator ? ' · اپراتور: '.$appointment->assignedOperator->name : '' }}</small>
                            <em>{{ $statusLabels[$appointment->status] ?? $appointment->status }}</em>
                        </a>
                    @empty
                        <p class="calendar-empty">نوبتی ثبت نشده است.</p>
                    @endforelse
                </div>
            </article>
        @endforeach
    </section>

    <script>
        (() => {
            const timezone = document.querySelector('[data-calendar-timezone]')?.dataset.calendarTimezone || 'Asia/Tehran';
            const persianDate = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: timezone
            });
            const monthYear = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                month: 'long', year: 'numeric', timeZone: timezone
            });
            const asDate = value => new Date(`${value}T00:00:00Z`);
            document.querySelectorAll('[data-gregorian-date]').forEach(node => {
                node.textContent = persianDate.format(asDate(node.dataset.gregorianDate));
            });
            const range = document.querySelector('.calendar-week-label');
            if (range) {
                const start = asDate(range.dataset.weekStart);
                const end = asDate(range.dataset.weekEnd);
                range.textContent = `${monthYear.format(start)} · ${persianDate.format(start)} تا ${persianDate.format(end)}`;
            }
        })();
    </script>
@endsection
