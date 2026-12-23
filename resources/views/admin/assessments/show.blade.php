@extends('layouts.app')

@section('title', 'گزارش آنالیز بدن')
@section('content')
    @php($statusLabels=['draft'=>'پیش‌نویس','pending_review'=>'در انتظار بررسی','approved'=>'تأییدشده','rejected'=>'ردشده'])
    <div class="page-header"><div><p class="eyebrow">گزارش آنالیز #{{ $assessment->id }}</p><h1>{{ $assessment->client->full_name }}</h1><p class="muted">{{ $assessment->assessment_date->format('Y-m-d H:i') }} · {{ $assessment->client->file_number }}</p></div><span class="badge {{ $assessment->status==='approved' ? 'badge-success' : ($assessment->status==='rejected' ? 'badge-danger' : 'badge-neutral') }}">{{ $statusLabels[$assessment->status] ?? $assessment->status }}</span></div>
    @if($assessment->status!=='approved')<div class="notice-card"><span class="notice-icon"><x-icon name="circle-alert" /></span><p>این گزارش هنوز تأیید نشده و برای پنل مراجع در دسترس نیست.</p></div>
@endif

    <section class="panel assessment-summary"><div class="panel-heading"><div><h2>خلاصه گزارش</h2><p class="muted">دستگاه: {{ $assessment->device?->name ?? 'ثبت‌نشده/ورود دستی' }}</p></div></div><div class="profile-grid"><div><span>قد</span><strong>{{ $assessment->height_cm !== null ? $assessment->height_cm.' cm' : '—' }}</strong></div><div><span>امتیاز بدن</span><strong>{{ $assessment->body_score ?? '—' }}</strong></div><div><span>وزن هدف</span><strong>{{ $assessment->target_weight_kg !== null ? $assessment->target_weight_kg.' kg' : '—' }}</strong></div><div><span>کنترل وزن</span><strong>{{ $assessment->weight_control_kg !== null ? $assessment->weight_control_kg.' kg' : '—' }}</strong></div><div><span>کنترل چربی</span><strong>{{ $assessment->fat_control_kg !== null ? $assessment->fat_control_kg.' kg' : '—' }}</strong></div><div><span>کنترل عضله</span><strong>{{ $assessment->muscle_control_kg !== null ? $assessment->muscle_control_kg.' kg' : '—' }}</strong></div><div><span>ثبت‌کننده</span><strong>{{ $assessment->operator?->name ?? '—' }}</strong></div><div><span>بررسی‌کننده</span><strong>{{ $assessment->nutritionist?->name ?? 'در انتظار' }}</strong></div></div></section>

    <section class="assessment-groups">
        @forelse($groupedMeasurements as $groupCode=>$measurements)<article class="panel assessment-group"><div class="panel-heading"><div><h2>{{ $groups[$groupCode] ?? $groupCode }}</h2><p class="muted">{{ $measurements->count() }} مقدار ثبت‌شده</p></div></div><div class="table-wrap"><table><thead><tr><th>شاخص</th><th>مقدار</th><th>واحد</th><th>ناحیه</th><th>مرجع</th><th>ارزیابی دستگاه</th></tr></thead><tbody>
@foreach($measurements as $measurement)<tr><td data-label="شاخص">{{ $measurement->label_snapshot }}</td><td data-label="مقدار"><strong>{{ $measurement->text_value ?? $measurement->value ?? '—' }}</strong></td><td data-label="واحد">{{ $measurement->unit ?? '—' }}</td><td data-label="ناحیه">{{ $measurement->body_region ? (['right_arm'=>'بازوی راست','left_arm'=>'بازوی چپ','trunk'=>'تنه','right_leg'=>'پای راست','left_leg'=>'پای چپ'][$measurement->body_region] ?? $measurement->body_region) : '—' }}
@if($measurement->frequency_khz) · {{ $measurement->frequency_khz }} kHz @endif</td><td data-label="مرجع">{{ $measurement->reference_min ?? '—' }} – {{ $measurement->reference_max ?? '—' }}</td><td data-label="ارزیابی">{{ $measurement->evaluation ?? '—' }}</td></tr>
@endforeach</tbody></table></div></article>
        @empty<div class="panel empty-state"><h3>شاخصی ثبت نشده</h3><p>فقط شاخص‌های واردشده در گزارش نمایش داده می‌شوند.</p></div>
@endforelse
    </section>
    @if($assessment->notes)<section class="panel assessment-notes-view"><div class="panel-heading"><h2>یادداشت</h2></div><p class="long-text">{{ $assessment->notes }}</p></section>
@endif
    @if($assessment->approvals->isNotEmpty())<section class="panel assessment-history"><div class="panel-heading"><h2>تاریخچه بررسی</h2></div><div class="notes-list">
@foreach($assessment->approvals as $approval)<article class="note-card"><div class="note-meta"><span class="badge {{ $approval->action==='approved'?'badge-success':'badge-danger' }}">{{ $approval->action==='approved'?'تأیید':'رد' }}</span><span>{{ $approval->approver->name }}</span><time>{{ $approval->created_at->format('Y-m-d H:i') }}</time></div>
@if($approval->comment)<p>{{ $approval->comment }}</p>
@endif</article>
@endforeach</div></section>
@endif

    @if($canReview)<section class="panel review-panel"><div class="panel-heading"><div><h2>بررسی متخصص</h2><p class="muted">پس از تأیید، گزارش برای پنل مراجع قابل نمایش می‌شود.</p></div></div><form method="POST" action="{{ route('admin.assessments.review', $assessment) }}" class="review-form" x-data="{ action: 'approved' }">@csrf<div class="field"><label for="action">تصمیم</label><select id="action" name="action" x-model="action"><option value="approved">تأیید گزارش</option><option value="rejected">رد برای اصلاح</option></select></div><div class="field"><label for="comment">توضیح</label><textarea id="comment" name="comment" rows="3" maxlength="3000" x-bind:required="action==='rejected'" placeholder="در صورت رد، علت و اصلاح لازم را بنویسید">{{ old('comment') }}</textarea></div><button class="button button-primary" type="submit">ثبت تصمیم</button></form></section>
@endif
@endsection
