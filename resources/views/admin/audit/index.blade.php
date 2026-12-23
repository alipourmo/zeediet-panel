@extends('layouts.app')

@section('title', 'گزارش ممیزی')
@section('content')
    <div class="page-header"><div><p class="eyebrow">امنیت و ردیابی</p><h1>گزارش ممیزی</h1><p class="muted">ثبت عملیات حساس؛ رمزها و اطلاعات ورود در این گزارش ذخیره نمی‌شوند.</p></div></div>
    <section class="panel">
        <form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="action" value="{{ $action }}" placeholder="فیلتر نوع رویداد، مانند users.created" dir="ltr" aria-label="فیلتر رویداد"></label><button class="button button-secondary">فیلتر</button>
@if($action)<a class="button button-quiet" href="{{ route('admin.audit.index') }}">پاک‌کردن</a>
@endif</form>
        @if($logs->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="clipboard-list" /></div><h3>رویدادی پیدا نشد</h3><p>{{ $action ? 'فیلتر را تغییر دهید.' : 'با انجام عملیات مدیریتی، رویدادها در اینجا ثبت می‌شوند.' }}</p></div>
        @else<div class="table-wrap"><table><thead><tr><th>رویداد</th><th>کاربر</th><th>موضوع</th><th>IP</th><th>زمان</th><th>جزئیات امن</th></tr></thead><tbody>
@foreach($logs as $log)<tr><td data-label="رویداد"><code dir="ltr">{{ $log->action }}</code></td><td data-label="کاربر">{{ $log->user?->name ?? 'سامانه' }}</td><td data-label="موضوع">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}</td><td data-label="IP" dir="ltr">{{ $log->ip_address ?? '—' }}</td><td data-label="زمان">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td><td data-label="جزئیات"><details><summary>مشاهده</summary><pre class="audit-json" dir="ltr">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
@endforeach</tbody></table></div><div class="pagination-wrap">{{ $logs->links() }}</div>
@endif
    </section>
@endsection
