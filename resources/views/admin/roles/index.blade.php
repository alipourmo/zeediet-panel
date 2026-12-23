@extends('layouts.app')

@section('title', 'نقش‌ها و مجوزها')
@section('content')
    <div class="page-header"><div><p class="eyebrow">مدیریت دسترسی</p><h1>نقش‌ها و مجوزها</h1><p class="muted">مجوزها سمت سرور بررسی می‌شوند؛ پنهان‌کردن منو به‌تنهایی کنترل امنیتی نیست.</p></div><a href="{{ route('admin.roles.create') }}" class="button button-primary"><x-icon name="plus" /> نقش جدید</a></div>
    <section class="role-grid">
        @forelse($roles as $role)
            <article class="panel role-card"><div class="role-card-head"><div><h2>{{ $role->display_name }}</h2><span class="badge {{ $role->is_system ? 'badge-neutral' : 'badge-soft' }}">{{ $role->is_system ? 'سیستمی' : 'سفارشی' }}</span></div><span class="role-count">{{ number_format($role->users_count) }} کاربر</span></div>
                <p class="muted">{{ $role->description ?: 'بدون توضیح' }}</p><div class="chip-row">
@forelse($role->permissions as $permission)<span class="badge badge-neutral">{{ $permission->display_name }}</span>
@empty<span class="muted">مجوزی تخصیص نیافته</span>
@endforelse</div>
                <div class="role-card-actions"><a href="{{ route('admin.roles.edit', $role) }}" class="button button-secondary button-sm">تنظیم مجوزها</a>
@if(!$role->is_system)<form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('این نقش حذف شود؟')">@csrf @method('DELETE')<button class="button button-danger-quiet button-sm" type="submit">حذف</button></form>
@endif</div>
            </article>
        @empty<div class="empty-state"><h3>نقشی تعریف نشده است</h3></div>
@endforelse
    </section>
@endsection
