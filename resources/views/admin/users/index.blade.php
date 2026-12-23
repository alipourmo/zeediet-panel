@extends('layouts.app')

@section('title', 'کاربران')
@section('content')
    <div class="page-header"><div><p class="eyebrow">مدیریت</p><h1>کاربران و کارکنان</h1><p class="muted">ساخت حساب، تخصیص نقش و مدیریت دسترسی ورود</p></div><a href="{{ route('admin.users.create') }}" class="button button-primary"><x-icon name="plus" /> ایجاد کاربر</a></div>

    @if(session('temporary_password'))
        <div class="alert alert-warning"><span><x-icon name="circle-alert" /></span><div><strong>رمز موقت (فقط همین بار نمایش داده می‌شود):</strong><code class="temp-password" dir="ltr">{{ session('temporary_password') }}</code><p class="small-note">این رمز را امن به کاربر برسانید. در اولین ورود، تغییر رمز اجباری است. از ارسال آن در کانال ناامن خودداری کنید.</p></div></div>
    @endif

    <section class="panel">
        <form method="GET" action="{{ route('admin.users.index') }}" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="جست‌وجو بر اساس نام یا موبایل" aria-label="جست‌وجوی کاربران"></label><button class="button button-secondary" type="submit">جست‌وجو</button>
@if($search)<a href="{{ route('admin.users.index') }}" class="button button-quiet">پاک‌کردن</a>
@endif</form>
        @if($users->isEmpty())
            <div class="empty-state"><div class="empty-icon"><x-icon name="users-round" /></div><h3>{{ $search ? 'کاربری پیدا نشد' : 'هنوز کاربری ثبت نشده' }}</h3><p>{{ $search ? 'عبارت جست‌وجو را تغییر دهید.' : 'برای شروع، اولین حساب کاربری را ایجاد کنید.' }}</p>
@unless($search)<a href="{{ route('admin.users.create') }}" class="button button-primary">ایجاد کاربر</a>
@endunless</div>
        @else
            <div class="table-wrap"><table><thead><tr><th>نام</th><th>موبایل</th><th>نقش‌ها</th><th>وضعیت</th><th>آخرین ورود</th><th>عملیات</th></tr></thead><tbody>
                @foreach($users as $user)
                    <tr><td data-label="نام"><strong>{{ $user->name }}</strong><small class="table-sub">{{ $user->email ?? '—' }}</small></td><td data-label="موبایل" dir="ltr" class="numeric-cell">{{ $user->mobile }}</td><td data-label="نقش‌ها"><div class="chip-row">
@foreach($user->roles as $role)<span class="badge badge-neutral">{{ $role->display_name }}</span>
@endforeach</div></td><td data-label="وضعیت"><span class="badge {{ $user->is_active ? 'badge-success' : 'badge-danger' }}">{{ $user->is_active ? 'فعال' : 'غیرفعال' }}</span>
@if($user->force_password_change)<small class="table-sub">تغییر رمز در ورود</small>
@endif</td><td data-label="آخرین ورود">{{ $user->last_login_at?->format('Y-m-d H:i') ?? 'هرگز' }}</td><td data-label="عملیات"><div class="action-group">
                        <a href="{{ route('admin.users.edit', $user) }}" class="button button-secondary button-sm">ویرایش</a>
                        @if(!$user->is(auth()->user()))
                            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm('از تغییر وضعیت این حساب مطمئن هستید؟')">@csrf @method('PATCH')<button class="button button-quiet button-sm" type="submit">{{ $user->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.users.password-reset', $user) }}" onsubmit="return confirm('رمز موقت جدید ایجاد شود؟')">@csrf<button class="button button-quiet button-sm" type="submit">بازنشانی رمز</button></form>
                    </div></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="pagination-wrap">{{ $users->links() }}</div>
        @endif
    </section>
@endsection
