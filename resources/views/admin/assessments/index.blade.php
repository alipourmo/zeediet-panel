@extends('layouts.app')

@section('title', 'آنالیز بدن')
@section('content')
    <div class="page-header"><div><p class="eyebrow">ماژول تخصصی</p><h1>آنالیز بدن</h1><p class="muted">گزارش‌های تأییدنشده از پنل مراجع قابل دسترسی نیستند.</p></div>
@can('assessments.create')<a href="{{ route('admin.assessments.create') }}" class="button button-primary"><x-icon name="plus" /> ثبت آنالیز</a>
@endcan</div>
    <section class="panel"><form method="GET" class="toolbar"><select class="filter-select" name="status" aria-label="وضعیت گزارش"><option value="">همه وضعیت‌ها</option>
@foreach(['draft'=>'پیش‌نویس','pending_review'=>'در انتظار بررسی','approved'=>'تأییدشده','rejected'=>'ردشده'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
@endforeach</select><button class="button button-secondary">اعمال فیلتر</button></form>
        @if($assessments->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="activity" /></div><h3>گزارشی برای نمایش وجود ندارد</h3><p>پس از ثبت داده واقعی دستگاه یا ورود دستی، گزارش‌ها در اینجا فهرست می‌شوند.</p>
@can('assessments.create')<a href="{{ route('admin.assessments.create') }}" class="button button-primary">ثبت آنالیز</a>
@endcan</div>
        @else<div class="table-wrap"><table><thead><tr><th>تاریخ</th><th>مراجع</th><th>دستگاه</th><th>ثبت‌کننده</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
@foreach($assessments as $assessment)<tr><td data-label="تاریخ">{{ $assessment->assessment_date->format('Y-m-d H:i') }}</td><td data-label="مراجع"><strong>{{ $assessment->client->full_name }}</strong><small class="table-sub"><code dir="ltr">{{ $assessment->client->file_number }}</code></small></td><td data-label="دستگاه">{{ $assessment->device?->name ?? 'ورود دستی/ثبت‌نشده' }}</td><td data-label="ثبت‌کننده">{{ $assessment->operator?->name ?? '—' }}</td><td data-label="وضعیت"><span class="badge {{ $assessment->status==='approved' ? 'badge-success' : ($assessment->status==='rejected' ? 'badge-danger' : 'badge-neutral') }}">{{ ['draft'=>'پیش‌نویس','pending_review'=>'در انتظار بررسی','approved'=>'تأییدشده','rejected'=>'ردشده'][$assessment->status] ?? $assessment->status }}</span></td><td data-label="عملیات"><a class="button button-secondary button-sm" href="{{ route('admin.assessments.show', $assessment) }}">مشاهده</a></td></tr>
@endforeach</tbody></table></div><div class="pagination-wrap">{{ $assessments->links() }}</div>
@endif
    </section>
@endsection
