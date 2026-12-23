@extends('layouts.app')

@section('title', $editing ? 'ویرایش دستگاه' : 'افزودن دستگاه')
@section('content')
    <div class="page-header"><div><p class="eyebrow">تجهیزات کلینیک</p><h1>{{ $editing ? 'ویرایش دستگاه' : 'ثبت دستگاه واقعی' }}</h1><p class="muted">گزینه‌ها فقط انواع اعلام‌شده را نشان می‌دهند؛ مدل، تعداد و شناسه را از برچسب دستگاه وارد کنید.</p></div><a href="{{ route('admin.devices.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ $editing ? route('admin.devices.update', $device) : route('admin.devices.store') }}" class="form-grid">@csrf @if($editing)@method('PUT')
@endif
        <div class="field"><label for="device_type">نوع دستگاه <span class="required">*</span></label><select id="device_type" name="device_type" required><option value="">انتخاب کنید</option>
@foreach(config('devices.types') as $code=>$label)<option value="{{ $code }}" @selected(old('device_type', $device->device_type)===$code)>{{ $label }}</option>
@endforeach</select></div>
        <div class="field"><label for="name">نام/شناسه نمایشی <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $device->name) }}" maxlength="200" placeholder="نامی که کارکنان برای تشخیص دستگاه می‌شناسند" required></div>
        <div class="field"><label for="model">مدل <span class="muted">(اختیاری)</span></label><input id="model" name="model" value="{{ old('model', $device->model) }}" maxlength="200"></div>
        <div class="field"><label for="serial_number">شماره سریال <span class="muted">(اختیاری)</span></label><input id="serial_number" name="serial_number" value="{{ old('serial_number', $device->serial_number) }}" maxlength="100" dir="ltr"></div>
        <fieldset class="field field-full"><legend>خدمات قابل ارائه <span class="muted">(اختیاری؛ قابل تنظیم بعداً)</span></legend><div class="service-choices">
@forelse($services as $service)<label class="service-choice"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, (array) old('service_ids', $editing ? $device->services->pluck('id')->all() : [])))><span><strong>{{ $service->name }}</strong><small>تعرفه/مدت در ماژول خدمات نگهداری می‌شود</small></span></label>
@empty<div class="empty-inline">هنوز خدمتی تعریف نشده؛ می‌توانید خدمات را بعداً متصل کنید.</div>
@endforelse</div></fieldset>
        <div class="field field-full"><label for="description">توضیحات</label><textarea id="description" name="description" rows="3" maxlength="3000">{{ old('description', $device->description) }}</textarea></div>
        <div class="form-footer field-full"><span class="small-note">دستگاه ثبت نمی‌شود مگر اینکه مدیر مشخصات واقعی آن را وارد کند.</span><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره تغییرات' : 'ثبت دستگاه' }}</button></div>
    </form></section>
@endsection
