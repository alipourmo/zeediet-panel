@extends('layouts.app')

@section('title', 'داشبورد')
@section('content')
    <div class="page-header">
        <div><p class="eyebrow">نمای کلی</p><h1>داشبورد</h1><p class="muted">نمای عملیاتی بر اساس مجوزهای حساب شما</p></div>
    </div>

    @if(count($stats))
        <section class="stats-grid dashboard-stats" aria-label="آمار سامانه">
            @foreach($stats as $stat)
                <article class="stat-card">
                    <div class="stat-icon {{ $stat['tone'] }}"><x-icon :name="$stat['icon']" /></div>
                    <div><span>{{ $stat['label'] }}</span><strong>{{ number_format($stat['value']) }}</strong><small>{{ $stat['note'] }}</small></div>
                </article>
            @endforeach
        </section>
    @else
        <div class="notice-card"><span class="notice-icon"><x-icon name="info" /></span><p>برای نمایش آمار داشبورد، مجوز مشاهده یکی از دامنه‌ها را دریافت کنید.</p></div>
    @endif

    @can('appointments.view')
        <section class="panel dashboard-appointments">
            <div class="panel-heading dashboard-appointment-heading">
                <div><h2>نوبت‌ها</h2><p class="muted">{{ $period === 'week' ? 'نوبت‌های فعال این هفته' : 'نوبت‌های فعال امروز' }}</p></div>
                <div class="dashboard-period-controls">
                    <div class="period-toggle" aria-label="بازه نوبت‌ها">
                        <a class="{{ $period === 'today' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['period' => 'today']) }}" @if($period === 'today') aria-current="true" @endif>امروز</a>
                        <a class="{{ $period === 'week' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['period' => 'week']) }}" @if($period === 'week') aria-current="true" @endif>این هفته</a>
                    </div>
                    <a href="{{ $period === 'week' ? route('admin.appointments.calendar') : route('admin.appointments.index', ['date' => today()->toDateString()]) }}" class="text-link">همه نوبت‌ها <x-icon name="arrow-left" /></a>
                </div>
            </div>
            @if($appointments->isEmpty())
                <div class="empty-state"><div class="empty-icon"><x-icon name="clock-3" /></div><h3>{{ $period === 'week' ? 'نوبت فعالی برای این هفته نیست' : 'نوبت فعالی برای امروز نیست' }}</h3></div>
            @else
                <div class="table-wrap"><table>
                    <thead><tr>@if($period === 'week')<th>تاریخ</th>@endif<th>ساعت</th><th>مراجع</th><th>خدمت</th><th>وضعیت</th><th></th></tr></thead>
                    <tbody>
                        @foreach($appointments as $appointment)
                            <tr>
                                @if($period === 'week')
                                    <td data-label="تاریخ"><span x-data="jalaliDateLabel(@js($appointment->appointment_date->format('Y-m-d')), @js(config('app.timezone')))" x-text="label">{{ $appointment->appointment_date->format('Y-m-d') }}</span></td>
                                @endif
                                <td data-label="ساعت">{{ substr($appointment->start_time, 0, 5) }}</td>
                                <td data-label="مراجع">{{ $appointment->client->full_name }}<small class="table-sub">{{ $appointment->client->file_number }}</small></td>
                                <td data-label="خدمت">{{ $appointment->services->pluck('name')->join('، ') ?: '—' }}</td>
                                <td data-label="وضعیت">{{ ['pending'=>'در انتظار','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام','completed'=>'انجام‌شده'][$appointment->status] ?? $appointment->status }}</td>
                                <td data-label="جزئیات"><a class="button button-secondary button-sm" href="{{ route('admin.appointments.show', $appointment) }}">مشاهده</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    @endcan
@endsection
