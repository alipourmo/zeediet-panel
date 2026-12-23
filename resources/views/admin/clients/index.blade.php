@extends('layouts.app')

@section('title', 'مراجعان')
@section('content')
    <div class="page-header"><div><p class="eyebrow">پرونده‌ها</p><h1>مراجعان</h1><p class="muted">پرونده‌های ثبت‌شده، قابل جست‌وجو بر اساس نام، موبایل یا شماره پرونده</p></div>
@can('clients.create')<a href="{{ route('admin.clients.create') }}" class="button button-primary"><x-icon name="plus" /> پرونده جدید</a>
@endcan</div>
    <div class="action-group" style="margin-bottom:16px">
        @can('clients.create')
            <a class="button button-secondary" href="{{ route('admin.clients.import') }}"><x-icon name="plus" /> ورود CSV</a>
        @endcan
        @can('clients.view')
            <a class="button button-secondary" href="{{ route('admin.clients.export') }}">خروجی CSV</a>
        @endcan
    </div>
    <section class="panel">
        <form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="نام، موبایل، کد ملی یا شماره پرونده" aria-label="جست‌وجوی مراجعان"></label><select name="status" class="filter-select" aria-label="وضعیت پرونده"><option value="active" @selected($status==='active')>فعال</option><option value="inactive" @selected($status==='inactive')>غیرفعال</option><option value="archived" @selected($status==='archived')>بایگانی‌شده</option><option value="all" @selected($status==='all')>همه وضعیت‌ها</option></select><button class="button button-secondary" type="submit">اعمال فیلتر</button>
@if($search || $status!=='active')<a href="{{ route('admin.clients.index') }}" class="button button-quiet">پاک‌کردن</a>
@endif</form>
        @if($clients->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="users-round" /></div><h3>{{ $search ? 'پرونده‌ای پیدا نشد' : 'پرونده‌ای برای نمایش وجود ندارد' }}</h3><p>{{ $search ? 'عبارت جست‌وجو یا فیلتر را تغییر دهید.' : 'با ایجاد نخستین پرونده، فهرست واقعی در این بخش نمایش داده می‌شود.' }}</p>
@can('clients.create')<a href="{{ route('admin.clients.create') }}" class="button button-primary">ثبت مراجع</a>
@endcan</div>
        @else<div class="table-wrap"><table><thead><tr><th>شماره پرونده</th><th>نام مراجع</th><th>موبایل</th><th>تاریخ ثبت</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
            @foreach($clients as $client)<tr><td data-label="شماره پرونده"><code dir="ltr">{{ $client->file_number }}</code></td><td data-label="نام"><strong>{{ $client->full_name }}</strong></td><td data-label="موبایل" dir="ltr">{{ $client->mobile }}</td><td data-label="تاریخ ثبت">{{ $client->registration_date?->format('Y-m-d') }}</td><td data-label="وضعیت"><span class="badge {{ $client->status==='active' ? 'badge-success' : 'badge-neutral' }}">{{ ['active'=>'فعال','inactive'=>'غیرفعال','archived'=>'بایگانی‌شده'][$client->status] ?? $client->status }}</span></td><td data-label="عملیات"><div class="action-group"><a class="button button-secondary button-sm" href="{{ route('admin.clients.show', $client) }}">پرونده</a>
@can('clients.edit')<a class="button button-quiet button-sm" href="{{ route('admin.clients.edit', $client) }}">ویرایش</a>
@endcan</div></td></tr>
@endforeach
        </tbody></table></div><div class="pagination-wrap">{{ $clients->links() }}</div>
@endif
    </section>
@endsection
