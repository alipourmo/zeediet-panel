@extends('layouts.app')

@section('title', $package->name)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/packages.css') }}?v={{ filemtime(public_path('css/packages.css')) }}">
@endpush

@section('content')
<div class="packages-page" dir="rtl">
    <header class="packages-header">
        <div><p class="eyebrow">جزئیات بسته</p><h1>{{ $package->name }}</h1><p>{{ $package->description ?: 'توضیحی برای این بسته ثبت نشده است.' }}</p></div>
        <div class="packages-actions">
            <a class="button button-secondary" href="{{ route('admin.packages.index') }}"><x-icon name="arrow-right" :size="17" /> بازگشت</a>
            @if($package->is_active)
                <a class="button button-primary" href="{{ route('admin.client-packages.create', ['package_id' => $package->id]) }}"><x-icon name="plus" :size="17" /> تخصیص به مراجع</a>
            @endif
            @if($assignments->total() === 0)
                <a class="button button-secondary" href="{{ route('admin.packages.edit', $package) }}">ویرایش</a>
            @endif
            <form method="POST" action="{{ route('admin.packages.status', $package) }}" onsubmit="return confirm('وضعیت بسته تغییر کند؟')">
                @csrf @method('PATCH')
                <button class="button button-secondary" type="submit">{{ $package->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button>
            </form>
        </div>
    </header>
    <section class="packages-summary">
        @foreach([['package','وضعیت',$package->is_active ? 'فعال' : 'غیرفعال'],['clock-3','تعداد جلسات',number_format($package->total_sessions)],['receipt-text','قیمت پایه',\App\Services\MoneyFormatter::format($package->getRawOriginal('price')).' تومان']] as [$icon,$label,$value])
            <article><span class="packages-summary-icon"><x-icon :name="$icon" /></span><div><span>{{ $label }}</span><strong>{{ $value }}</strong></div></article>
        @endforeach
    </section>
    <section class="package-section">
        <h2>خدمات مجاز</h2>
        <div class="package-service-options">
            @forelse($package->services as $service)
                <div class="package-service-choice"><x-icon name="check" :size="17" /><span><strong>{{ $service->name }}</strong><small>{{ $service->category?->name ?? 'بدون دسته' }}</small></span></div>
            @empty
                <p class="package-help">خدمتی برای این بسته ثبت نشده است.</p>
            @endforelse
        </div>
        @if($assignments->total() > 0)<p class="package-help">مشخصات بسته پس از تخصیص برای حفظ سوابق قفل شده است.</p>@endif
    </section>
    <section class="package-section">
        <div class="package-section-heading"><h2>تخصیص به مراجعان</h2><span class="badge badge-neutral">{{ number_format($assignments->total()) }} تخصیص</span></div>
        @forelse($assignments as $assignment)
            <div class="package-assignment-row">
                <div><strong>{{ $assignment->client?->full_name ?? 'مراجع در دسترس نیست' }}</strong><small>{{ $assignment->purchase_date?->format('Y-m-d') }}</small></div>
                <span class="badge badge-neutral">{{ ['active'=>'فعال','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده','expired'=>'منقضی'][$assignment->status] ?? $assignment->status }}</span>
                <span>{{ number_format((int) $assignment->transactions_sum_sessions) }} از {{ number_format($assignment->purchased_sessions) }} جلسه</span>
                <a class="button button-secondary button-sm" href="{{ route('admin.client-packages.show', $assignment) }}">جزئیات</a>
            </div>
        @empty
            <p class="package-help">این بسته هنوز برای مراجعی ثبت نشده است.</p>
        @endforelse
        <div class="pagination-wrap">{{ $assignments->links() }}</div>
    </section>
</div>
@endsection
