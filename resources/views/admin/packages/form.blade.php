@extends('layouts.app')

@section('title', $editing ? 'ویرایش بسته' : 'تعریف بسته')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/packages.css') }}?v={{ filemtime(public_path('css/packages.css')) }}">
@endpush

@section('content')
<div class="packages-page" dir="rtl">
    <header class="packages-header">
        <div><p class="eyebrow">بسته‌های خدماتی</p><h1>{{ $editing ? 'ویرایش بسته' : 'تعریف بسته جدید' }}</h1><p>مشخصات بسته و خدمات قابل استفاده از اعتبار آن را انتخاب کنید.</p></div>
        <a class="button button-secondary" href="{{ route('admin.packages.index') }}"><x-icon name="arrow-right" :size="17" /> بازگشت</a>
    </header>
    <form method="POST" action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="package-editor">
        @csrf
        @if($editing) @method('PUT') @endif
        <section class="package-section">
            <h2>مشخصات بسته</h2>
            <div class="form-grid">
                <div class="field field-full"><label for="name">نام بسته <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $package?->name) }}" maxlength="200" required></div>
                <div class="field"><label for="total_sessions">تعداد جلسات <span class="required">*</span></label><input id="total_sessions" name="total_sessions" type="number" min="1" max="1000" dir="ltr" value="{{ old('total_sessions', $package?->total_sessions) }}" required></div>
                <div class="field"><label for="price">قیمت پایه به تومان <span class="required">*</span></label><input id="price" name="price" type="number" min="0" max="9999999999999.99" step="0.01" dir="ltr" value="{{ old('price', $package?->getRawOriginal('price')) }}" required></div>
                <div class="field field-full"><label for="description">توضیحات</label><textarea id="description" name="description" rows="3" maxlength="5000">{{ old('description', $package?->description) }}</textarea></div>
            </div>
        </section>
        @php
            $selectedIds = array_map('strval', (array) (old('service_picker_submitted') ? old('service_ids', []) : ($editing ? $package->services->pluck('id')->all() : [])));
        @endphp
        <section class="package-section" x-data="{ query: '', selected: @js($selectedIds), matches(value) { return !this.query.trim() || value.toLocaleLowerCase('fa').includes(this.query.trim().toLocaleLowerCase('fa')) } }">
            <div class="package-section-heading"><h2>خدمات مجاز <span class="required">*</span></h2><span class="badge badge-soft" x-text="selected.length + ' انتخاب‌شده'"></span></div>
            <p class="package-help">یک یا چند خدمت را انتخاب کنید. هر جلسه از اعتبار مشترک بسته کم می‌شود.</p>
            <input type="hidden" name="service_picker_submitted" value="1">
            <label class="packages-search"><x-icon name="search" :size="18" /><input type="search" x-model="query" placeholder="جست‌وجوی خدمت" aria-label="جست‌وجوی خدمات"></label>
            @forelse($services->groupBy(fn ($service) => $service->category?->name ?? 'بدون دسته') as $category => $items)
                <div class="package-service-group" x-show="!query || Array.from($el.querySelectorAll('[data-search]')).some(item => matches(item.dataset.search))">
                    <h3>{{ $category }}</h3>
                    <div class="package-service-options">
                        @foreach($items as $service)
                            <label class="package-service-choice" data-search="{{ $service->name.' '.$service->code.' '.$category }}" x-show="matches($el.dataset.search)">
                                <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" x-model="selected" @checked(in_array((string) $service->id, $selectedIds, true))>
                                <span><strong>{{ $service->name }}</strong><small>{{ $service->code ?: $category }}{{ $service->is_active ? '' : ' · غیرفعال' }}</small></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="empty-inline">خدمت فعالی برای انتخاب وجود ندارد.</p>
            @endforelse
        </section>
        <div class="package-save"><p>پس از تخصیص بسته به مراجع، مشخصات آن برای حفظ سوابق قفل می‌شود.</p><button class="button button-primary" type="submit" @disabled($services->isEmpty())>{{ $editing ? 'ذخیره تغییرات' : 'ثبت بسته' }}</button></div>
    </form>
</div>
@endsection