@extends('layouts.app')

@section('title', 'گزارش‌های مدیریتی')
@section('content')
    <div class="page-header"><div><p class="eyebrow">گزارش‌های تجمیعی · بدون اطلاعات هویتی</p><h1>گزارش‌های مدیریتی</h1><p class="muted">خلاصه عملیاتی در بازه انتخاب‌شده؛ داده‌ها به‌صورت تجمیعی نمایش داده می‌شوند.</p></div></div>
    <section class="panel report-filter-panel"><form method="GET" class="toolbar report-filter"><label class="field"><span>از تاریخ</span><input type="date" name="from" value="{{ $from }}" required></label><label class="field"><span>تا تاریخ</span><input type="date" name="to" value="{{ $to }}" required></label><button class="button button-secondary" type="submit">اعمال بازه</button></form></section>
    <section class="stats-grid report-summary"><article class="stat-card"><div class="stat-icon coral"><x-icon name="clock-3" /></div><div><span>نوبت‌ها</span><strong>{{ number_format($summary['appointments']) }}</strong><small>بر اساس تاریخ نوبت</small></div></article><article class="stat-card"><div class="stat-icon soft"><x-icon name="users-round" /></div><div><span>پرونده‌های تازه</span><strong>{{ number_format($summary['new_clients']) }}</strong><small>بر اساس تاریخ ثبت</small></div></article><article class="stat-card"><div class="stat-icon dark"><x-icon name="activity" /></div><div><span>آنالیزها</span><strong>{{ number_format($summary['assessments']) }}</strong><small>بر اساس تاریخ اندازه‌گیری</small></div></article><article class="stat-card"><div class="stat-icon soft"><x-icon name="package" /></div><div><span>جلسات دستگاه</span><strong>{{ number_format($summary['sessions']) }}</strong><small>بر اساس تاریخ جلسه</small></div></article><article class="stat-card"><div class="stat-icon coral"><x-icon name="refresh-cw" /></div><div><span>پیگیری‌های ایجادشده</span><strong>{{ number_format($summary['followups']) }}</strong><small>بر اساس تاریخ ایجاد</small></div></article></section>
    <div class="report-period-note">بازه گزارش: <strong dir="ltr">{{ $from }} — {{ $to }}</strong>. این نسخه شامل نام/موبایل مراجع و مبلغ یا درآمد نیست.</div>
    <section class="report-breakdowns">
@foreach($breakdowns as $breakdown)<article class="panel report-breakdown"><div class="panel-heading"><h2>{{ $breakdown['title'] }}</h2></div><div class="table-wrap"><table><thead><tr><th>وضعیت</th><th>تعداد در بازه</th></tr></thead><tbody>
@foreach($breakdown['items'] as $item)<tr><td data-label="وضعیت">{{ [
                'pending'=>'در انتظار','confirmed'=>'تأییدشده','checked_in'=>'پذیرش‌شده','in_progress'=>'در حال انجام','completed'=>'انجام‌شده','cancelled'=>'لغوشده','no_show'=>'عدم حضور',
                'draft'=>'پیش‌نویس','pending_review'=>'در انتظار بررسی','approved'=>'تأییدشده','rejected'=>'ردشده',
                'scheduled'=>'زمان‌بندی‌شده','missed'=>'عدم حضور','open'=>'باز','waiting'=>'در انتظار','archived'=>'بایگانی‌شده',
            ][$item['status']] ?? $item['status'] }}</td><td data-label="تعداد">{{ number_format($item['count']) }}</td></tr>
@endforeach</tbody></table></div></article>
@endforeach</section>
@endsection
