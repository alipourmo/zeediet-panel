@extends('layouts.app')

@section('title', 'جزئیات جلسه')
@section('content')
    <div class="page-header"><div><p class="eyebrow">جلسه دستگاه · #{{ $session->id }}</p><h1>{{ $session->service->name }}</h1><p class="muted">{{ $session->client->full_name }} · {{ $session->client->file_number }}</p></div><div class="header-actions"><a href="{{ route('admin.sessions.index') }}" class="button button-quiet">بازگشت</a>
@if($session->status==='scheduled')
@can('sessions.manage')<form method="POST" action="{{ route('admin.sessions.complete',$session) }}" onsubmit="return confirm('جلسه تکمیل شود؟')">@csrf<button class="button button-primary" type="submit">تکمیل جلسه</button></form>
@endcan @endif</div></div>
    @if(session('status'))<div class="alert alert-success" role="status"><span><x-icon name="check" /></span><div>{{ session('status') }}</div></div>
@endif
    <section class="panel session-summary"><div><span>تاریخ جلسه</span><strong>{{ $session->session_date->format('Y-m-d') }}</strong></div><div><span>دستگاه</span><strong>{{ $session->device->name }}</strong></div><div><span>وضعیت</span><strong>{{ ['scheduled'=>'زمان‌بندی‌شده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده','missed'=>'عدم حضور'][$session->status] }}</strong></div><div><span>اپراتور</span><strong>{{ $session->operator?->name ?? '—' }}</strong></div><div><span>شماره در بسته</span><strong>{{ $session->session_number ? number_format($session->session_number) : '—' }}</strong></div><div><span>بسته</span><strong>
@if($session->clientPackage)
@can('packages.manage')<a class="text-link" href="{{ route('admin.client-packages.show',$session->clientPackage) }}">{{ $session->clientPackage->package->name }}</a>
@else{{ $session->clientPackage->package->name }}
@endcan @else مستقل @endif</strong></div></section>
    @can('sessions.manage')
@if($session->status_note)<section class="panel session-status-note"><strong>یادداشت وضعیت</strong><p>{{ $session->status_note }}</p></section>
@endif
    @if($session->notes)<section class="panel session-status-note"><strong>یادداشت جلسه</strong><p>{{ $session->notes }}</p></section>
@endif
    <section class="panel detail-card session-measurements"><div class="panel-heading"><div><h2>سنجه‌های ثبت‌شده</h2><p class="muted">نوع سنجه و واحد به‌صورت آزاد ثبت می‌شوند؛ مقدارهای اندازه‌گیری وارد Audit Log نمی‌شوند.</p></div></div>
        @if($session->measurements->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="activity" /></div><h3>سنجه‌ای ثبت نشده است</h3></div>
@else<div class="table-wrap"><table><thead><tr><th>زمان ثبت</th><th>سنجه</th><th>مقدار</th><th>واحد</th><th>ثبت‌کننده</th></tr></thead><tbody>
@foreach($session->measurements as $measurement)<tr><td data-label="زمان">{{ $measurement->created_at->format('Y-m-d H:i') }}</td><td data-label="سنجه">{{ $measurement->measurement_type }}</td><td data-label="مقدار">{{ $measurement->value ?? $measurement->text_value ?? '—' }}</td><td data-label="واحد">{{ $measurement->unit ?? '—' }}</td><td data-label="ثبت‌کننده">{{ $measurement->recorder->name }}</td></tr>
@endforeach</tbody></table></div>
@endif
    </section>
@endcan
    @can('sessions.manage')
@if(in_array($session->status,['scheduled','completed'],true))<section class="panel form-panel session-measurement-form"><h2>افزودن سنجه</h2><form method="POST" action="{{ route('admin.sessions.measurements.store',$session) }}" class="form-grid">@csrf<div class="field"><label for="measurement_type">نام سنجه <span class="required">*</span></label><input id="measurement_type" name="measurement_type" maxlength="50" required placeholder="عنوان ثبت‌شده/دلخواه"></div><div class="field"><label for="unit">واحد</label><input id="unit" name="unit" maxlength="20" placeholder="اختیاری"></div><div class="field"><label for="value">مقدار عددی</label><input id="value" name="value" type="number" step="0.01" min="-9999.99" max="9999.99" dir="ltr"></div><div class="field"><label for="text_value">یا مقدار متنی</label><input id="text_value" name="text_value" maxlength="200" placeholder="مثلاً طبقه‌بندی دستگاه"></div><div class="form-footer field-full"><p class="small-note">دقیقاً یک مقدار عددی یا متنی وارد کنید. رکوردهای سنجه پس از ثبت حذف یا ویرایش نمی‌شوند.</p><button class="button button-primary" type="submit">ثبت سنجه</button></div></form></section>
@endif @endcan
@endsection
