@extends('layouts.app')

@section('title', $editing ? 'ویرایش بسته' : 'تعریف بسته')
@section('content')
    <div class="page-header"><div><p class="eyebrow">بسته‌های خدماتی</p><h1>{{ $editing ? 'ویرایش بسته' : 'تعریف بسته جدید' }}</h1><p class="muted">فقط خدماتی که مدیر انتخاب می‌کند داخل بسته قرار می‌گیرند؛ مدت اعتبار تا تعیین سیاست کلینیک اعمال نمی‌شود.</p></div><a href="{{ route('admin.packages.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ $editing ? route('admin.packages.update',$package) : route('admin.packages.store') }}" class="form-grid">@csrf @if($editing)@method('PUT')@endif
        <div class="field field-full"><label for="name">نام بسته <span class="required">*</span></label><input id="name" name="name" value="{{ old('name',$package?->name) }}" maxlength="200" required></div>
        <div class="field"><label for="total_sessions">تعداد جلسه <span class="required">*</span></label><input id="total_sessions" name="total_sessions" type="number" min="1" max="1000" step="1" dir="ltr" value="{{ old('total_sessions',$package?->total_sessions) }}" required></div>
        <div class="field"><label for="price">قیمت پایه به تومان <span class="required">*</span></label><input id="price" name="price" type="number" min="0" step="0.01" dir="ltr" value="{{ old('price',$package?->getRawOriginal('price')) }}" required><small class="field-hint">قیمت پایه بسته است؛ مبلغ ثبت‌شده هنگام تخصیص هر بسته، Snapshot مستقل دارد.</small></div>
        <fieldset class="field field-full"><legend>خدمات داخل بسته <span class="required">*</span></legend><div class="package-service-options">@forelse($services as $service)<label class="role-option"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array((string)$service->id,array_map('strval',(array)old('service_ids',$editing ? $package->services->pluck('id')->all() : [])),true))><span><strong>{{ $service->name }}</strong><small>{{ $service->category?->name ?? 'بدون دسته' }}</small></span></label>@empty<div class="empty-inline">خدمت فعالی وجود ندارد. ابتدا خدمت را تعریف و فعال کنید.</div>@endforelse</div></fieldset>
        <div class="field field-full"><label for="description">توضیحات <span class="muted">(اختیاری)</span></label><textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description',$package?->description) }}</textarea></div>
        <div class="form-footer field-full"><p class="small-note">با ثبت اولین بسته برای یک مراجع، تعریف بسته و خدمت‌های آن قفل می‌شود تا Snapshot تاریخی تغییر نکند.</p><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره بسته' : 'ثبت بسته' }}</button></div>
    </form></section>
@endsection
