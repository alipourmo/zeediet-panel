@extends('layouts.app')

@section('title', 'بسته‌های خدماتی')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/packages.css') }}?v={{ filemtime(public_path('css/packages.css')) }}">
@endpush

@section('content')
<div class="packages-page" dir="rtl">
    <header class="packages-header">
        <div><p class="eyebrow">مدیریت خدمات</p><h1>بسته‌های خدماتی</h1><p>تعریف و مدیریت بسته‌ها، خدمات مجاز و اعتبار جلسات</p></div>
        <div class="packages-actions">
            <a class="button button-secondary" href="{{ route('admin.client-packages.index') }}"><x-icon name="users-round" :size="17" /> بسته‌های مراجعان</a>
            <a class="button button-primary" href="{{ route('admin.packages.create') }}"><x-icon name="plus" :size="18" /> تعریف بسته</a>
        </div>
    </header>
    <section class="packages-summary" aria-label="آمار بسته‌ها">
            @foreach([['package','بسته فعال',$summary['active']],['package-open','بسته غیرفعال',$summary['inactive']],['clipboard-list','اعتبار فعال مراجعان',$summary['assignments']]] as [$icon,$label,$count])
            <article><span class="packages-summary-icon"><x-icon :name="$icon" /></span><div><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong></div></article>
        @endforeach
    </section>
    <section class="packages-catalog">
        <form method="GET" class="packages-filter">
            <label class="packages-search"><x-icon name="search" :size="18" /><input name="q" value="{{ $search }}" placeholder="جست‌وجوی نام بسته یا خدمت" aria-label="جست‌وجوی بسته"></label>
            <select name="status" aria-label="وضعیت بسته">
                @foreach(['active'=>'فعال','inactive'=>'غیرفعال','all'=>'همه وضعیت‌ها'] as $value=>$label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="button button-secondary">اعمال فیلتر</button>
            @if($search !== '' || $status !== 'active')<a class="text-link" href="{{ route('admin.packages.index') }}">پاک کردن</a>@endif
        </form>
        @if($packages->isEmpty())
            <div class="panel empty-state"><div class="empty-icon"><x-icon name="package" /></div><h3>بسته‌ای پیدا نشد</h3><p>فیلترها را تغییر دهید یا بسته جدید تعریف کنید.</p><a class="button button-primary" href="{{ route('admin.packages.create') }}">تعریف بسته</a></div>
        @else
            <div class="packages-grid">
            @foreach($packages as $package)
                <article class="package-card">
                    <div class="package-card-top"><span class="package-mark"><x-icon name="package" :size="21" /></span><span class="badge {{ $package->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $package->is_active ? 'فعال' : 'غیرفعال' }}</span></div>
                    <h2><a href="{{ route('admin.packages.show', $package) }}">{{ $package->name }}</a></h2>
                    @if($package->description)<p class="package-description">{{ \Illuminate\Support\Str::limit($package->description, 110) }}</p>@endif
                    <div class="package-facts">
                        <div><span>تعداد جلسات</span><strong>{{ number_format($package->total_sessions) }}</strong></div>
                        <div><span>قیمت پایه</span><strong>{{ \App\Services\MoneyFormatter::format($package->getRawOriginal('price')) }} <small>تومان</small></strong></div>
                    </div>
                    <div class="package-services"><span>خدمات مجاز</span><div class="chip-row">
                        @forelse($package->services->take(4) as $service)<span class="badge badge-neutral">{{ $service->name }}</span>
                        @empty<span class="muted">خدمتی انتخاب نشده</span>@endforelse
                        @if($package->services->count() > 4)<span class="badge badge-neutral">+{{ $package->services->count() - 4 }}</span>@endif
                    </div></div>
                    <div class="package-card-footer">
                        <a class="text-link" href="{{ route('admin.packages.show', $package) }}">جزئیات <x-icon name="arrow-left" :size="16" /></a>
                        <span class="muted">{{ number_format($package->client_packages_count) }} تخصیص</span>
                    </div>
                </article>
            @endforeach
            </div>
            <div class="pagination-wrap">{{ $packages->links() }}</div>
        @endif
    </section>
</div>
@endsection
