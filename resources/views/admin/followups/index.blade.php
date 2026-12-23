@extends('layouts.app')

@section('title', 'پیگیری مراجعان')
@section('content')
    <div class="page-header"><div><p class="eyebrow">ارتباط با مراجع</p><h1>کارتابل پیگیری</h1><p class="muted">وظایف پیگیری و تاریخچه اقدامات؛ ارسال پیامک در این بخش انجام نمی‌شود.</p></div>
@can('followups.manage')<a class="button button-primary" href="{{ route('admin.followups.create') }}"><x-icon name="plus" /> پیگیری جدید</a>
@endcan</div>
    <section class="stats-grid appointment-stats">
        <article class="stat-card"><div class="stat-icon coral"><x-icon name="clock-3" /></div><div><span>سررسید امروز</span><strong>{{ number_format($counts['ready']) }}</strong><small>برای اقدام امروز</small></div></article>
        <article class="stat-card"><div class="stat-icon soft"><x-icon name="refresh-cw" /></div><div><span>آینده</span><strong>{{ number_format($counts['waiting']) }}</strong><small>وظایف زمان‌بندی‌شده</small></div></article>
        <article class="stat-card"><div class="stat-icon dark"><x-icon name="circle-alert" /></div><div><span>عقب‌افتاده</span><strong>{{ number_format($counts['overdue']) }}</strong><small>نیازمند رسیدگی</small></div></article>
        <article class="stat-card"><div class="stat-icon soft"><x-icon name="check" /></div><div><span>تکمیل‌شده امروز</span><strong>{{ number_format($counts['completed_today']) }}</strong><small>امروز بسته شده</small></div></article>
    </section>
    <section class="panel">
        <form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="{{ $canViewClientMobile ? 'نام، موبایل یا شماره پرونده' : 'نام یا شماره پرونده' }}" aria-label="جست‌وجوی پیگیری"></label><select class="filter-select" name="filter" aria-label="فیلتر وضعیت"><option value="ready" @selected($filter==='ready')>سررسید امروز</option><option value="overdue" @selected($filter==='overdue')>عقب‌افتاده</option><option value="waiting" @selected($filter==='waiting')>آینده</option><option value="all" @selected($filter==='all')>باز و زمان‌بندی‌شده</option><option value="completed" @selected($filter==='completed')>بسته‌شده</option></select><button class="button button-secondary" type="submit">اعمال فیلتر</button></form>
        @if($tasks->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="refresh-cw" /></div><h3>وظیفه‌ای برای نمایش نیست</h3><p>{{ $search ? 'عبارت جست‌وجو یا فیلتر را تغییر دهید.' : 'برای ثبت نخستین پیگیری، یک وظیفه جدید بسازید.' }}</p>
@can('followups.manage')<a class="button button-primary" href="{{ route('admin.followups.create') }}">ثبت پیگیری</a>
@endcan</div>
        @else<div class="table-wrap"><table><thead><tr><th>موعد</th><th>مراجع</th><th>موضوع</th><th>مسئول</th><th>اولویت</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
            @foreach($tasks as $task)<tr><td data-label="موعد"><strong>{{ $task->due_at->format('Y-m-d H:i') }}</strong><small class="table-sub">{{ $task->due_at->diffForHumans() }}</small></td><td data-label="مراجع"><span class="event-name">{{ $task->client->full_name }}</span><small class="table-sub">{{ $task->client->file_number }}</small></td><td data-label="موضوع">{{ $task->title }}<small class="table-sub">{{ $task->task_type }}</small></td><td data-label="مسئول">{{ $task->assignee?->name ?? 'تعیین‌نشده' }}</td><td data-label="اولویت"><span class="badge {{ $task->priority==='high' ? 'badge-danger' : 'badge-neutral' }}">{{ ['low'=>'کم','normal'=>'عادی','high'=>'زیاد'][$task->priority] }}</span></td><td data-label="وضعیت"><span class="badge {{ $task->status==='completed' ? 'badge-success' : ($task->status==='cancelled' ? 'badge-neutral' : ($task->due_at->isPast() ? 'badge-danger' : 'badge-soft')) }}">{{ ['open'=>'باز','waiting'=>'زمان‌بندی‌شده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده'][$task->status] }}</span></td><td data-label="عملیات"><a class="button button-secondary button-sm" href="{{ route('admin.followups.show', $task) }}">جزئیات</a></td></tr>
@endforeach
        </tbody></table></div><div class="pagination-wrap">{{ $tasks->links() }}</div>
@endif
    </section>
@endsection
