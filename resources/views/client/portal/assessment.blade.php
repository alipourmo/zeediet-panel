@extends('layouts.client')

@section('title', 'گزارش آنالیز')
@section('content')
    <div class="page-header"><div><p class="eyebrow">آنالیز بدن · {{ $report->assessment_date->format('Y-m-d H:i') }}</p><h1>گزارش تأییدشده</h1><p class="muted">دستگاه: {{ $report->device?->name ?? 'ثبت‌نشده' }}</p></div><a href="{{ route('client.portal.dashboard') }}" class="button button-quiet">بازگشت به پنل</a></div>
    <section class="stats-grid client-assessment-summary"><article class="stat-card"><div><span>قد زمان اندازه‌گیری</span><strong>{{ $report->height_cm !== null ? $report->height_cm.' cm' : '—' }}</strong></div></article><article class="stat-card"><div><span>امتیاز بدن</span><strong>{{ $report->body_score ?? '—' }}</strong></div></article><article class="stat-card"><div><span>وزن هدف پیشنهادی</span><strong>{{ $report->target_weight_kg !== null ? $report->target_weight_kg.' kg' : '—' }}</strong></div></article></section>
    @php($grouped=$report->measurements->groupBy('measurement_group'))
    @php($regions=['right_arm'=>'بازوی راست','left_arm'=>'بازوی چپ','trunk'=>'تنه','right_leg'=>'پای راست','left_leg'=>'پای چپ'])
    @forelse($grouped as $group=>$measurements)<section class="panel client-assessment-group"><div class="panel-heading"><div><h2>{{ config('body_metrics.groups.'.$group, $group ?: 'شاخص‌های اندازه‌گیری') }}</h2><p class="muted">شاخص‌های ثبت‌شده در گزارش تأییدشده</p></div></div><div class="table-wrap"><table><thead><tr><th>شاخص</th><th>مقدار</th><th>واحد</th><th>ناحیه</th><th>محدوده مرجع</th></tr></thead><tbody>
@foreach($measurements as $measurement)<tr><td data-label="شاخص">{{ $measurement->label_snapshot }}</td><td data-label="مقدار"><strong>{{ $measurement->text_value ?? $measurement->value ?? '—' }}</strong></td><td data-label="واحد">{{ $measurement->unit ?? '—' }}</td><td data-label="ناحیه">{{ $measurement->body_region ? ($regions[$measurement->body_region] ?? $measurement->body_region) : '—' }}</td><td data-label="مرجع">{{ $measurement->reference_min ?? '—' }} – {{ $measurement->reference_max ?? '—' }}</td></tr>
@endforeach</tbody></table></div></section>
@empty<div class="panel empty-state"><h3>شاخص اندازه‌گیری برای نمایش موجود نیست</h3></div>
@endforelse
    <p class="small-note client-portal-disclaimer">این صفحه بازتاب داده‌های ثبت‌شده در گزارش تأییدشده است و جایگزین ارزیابی متخصص نیست.</p>
@endsection
