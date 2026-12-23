@extends('layouts.app')

@section('title', $editing ? 'ویرایش خدمت' : 'خدمت جدید')
@section('content')
    <div class="page-header"><div><p class="eyebrow">خدمات و تعرفه‌ها</p><h1>{{ $editing ? 'ویرایش خدمت' : 'تعریف خدمت' }}</h1><p class="muted">ساختار، دسته و نیازهای اجرایی را ثبت کنید؛ مدت نامشخص خالی می‌ماند و تعرفه آغازین مصوب یک‌میلیون تومان است.</p></div><div class="header-actions"><a href="{{ route('admin.service-categories.index') }}" class="button button-secondary">مدیریت دسته‌ها</a><a href="{{ route('admin.services.index') }}" class="button button-quiet">بازگشت</a></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}" class="form-grid service-editor">@csrf @if($editing)@method('PUT')
@endif
        <div class="field"><label for="code">کد خدمت <span class="muted">(اختیاری)</span></label><input id="code" name="code" value="{{ old('code', $service->code) }}" maxlength="40" dir="ltr" placeholder="N-WL-001"></div>
        <div class="field"><label for="name">نام خدمت <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $service->name) }}" maxlength="200" required></div>
        <div class="field"><label for="category_id">دسته و زیردسته <span class="required">*</span></label><select id="category_id" name="category_id" required><option value="">انتخاب کنید</option>
@foreach($categories as $id=>$label)<option value="{{ $id }}" @selected((string)old('category_id', $service->category_id)===(string)$id)>{{ $label }}</option>
@endforeach</select><small class="field-hint">منبع زمان‌بندی از دسته‌ی نهایی می‌آید؛ زیرگروه‌ها در ساختار مصوب خدمات تعریف شده‌اند.</small></div>
        <div class="field"><label for="service_type">نوع خدمت <span class="required">*</span></label><select id="service_type" name="service_type" required><option value="">انتخاب کنید</option>
@foreach($serviceTypes as $codeType=>$label)<option value="{{ $codeType }}" @selected(old('service_type', $service->service_type)===$codeType)>{{ $label }}</option>
@endforeach</select></div>
        <div class="field"><label for="delivery_mode">نوع ارائه</label><select id="delivery_mode" name="delivery_mode"><option value="">هنوز مشخص نشده</option>
@foreach($deliveryModes as $mode=>$label)<option value="{{ $mode }}" @selected(old('delivery_mode', $service->delivery_mode)===$mode)>{{ $label }}</option>
@endforeach</select></div>
        <div class="field"><label for="duration_minutes">مدت استاندارد، دقیقه</label><input id="duration_minutes" name="duration_minutes" type="number" min="1" max="1440" step="1" value="{{ old('duration_minutes', $service->duration_minutes) }}" placeholder="تا اعلام کلینیک خالی بماند"></div>
        <div class="field"><label for="price">تعرفه به تومان</label><div class="money-input"><input id="price" name="price" type="number" min="0" max="9999999999999.99" step="0.01" dir="ltr" value="{{ old('price', $currentPrice) }}" placeholder="تعرفه اعلام نشده"><span>تومان</span></div><small class="field-hint">تعرفه پایه‌ی مصوب ۱٬۰۰۰٬۰۰۰ تومان است؛ در ایجاد خدمت مقدار اولیه دارد و قابل ویرایش است.</small></div>
        <fieldset class="field field-full service-requirements"><legend>نیازهای اجرا</legend><div class="role-options">
            <label class="role-option"><input type="hidden" name="requires_operator" value="0"><input type="checkbox" name="requires_operator" value="1" @checked((bool)old('requires_operator', $service->requires_operator))><span><strong>نیاز به اپراتور</strong><small class="field-hint">در نوبت، اپراتور دارای نقش مربوطه باید جداگانه تخصیص داده شود.</small></span></label>
            <label class="role-option"><input type="hidden" name="requires_specialist" value="0"><input type="checkbox" name="requires_specialist" value="1" @checked((bool)old('requires_specialist', $service->requires_specialist))><span><strong>نیاز به متخصص تغذیه</strong><small class="field-hint">ساعات متخصص و مسئول دارای نقش متخصص تغذیه کنترل می‌شود.</small></span></label>
        </div></fieldset>
        <fieldset class="field field-full service-regions"><legend>ناحیه‌های بدن <span class="muted">(در صورت کاربرد)</span></legend><div class="role-options">@php($selectedRegions=(array)old('body_region_ids', $editing ? $service->bodyRegions->modelKeys() : []))
@forelse($bodyRegions as $region)<label class="role-option"><input type="checkbox" name="body_region_ids[]" value="{{ $region->id }}" @checked(in_array($region->id, $selectedRegions))><span>{{ $region->name }}</span></label>
@empty<div class="empty-inline">ناحیه بدنی تعریف نشده است.</div>
@endforelse</div></fieldset>
        <div class="field field-full"><label for="description">توضیحات <span class="muted">(اختیاری)</span></label><textarea id="description" name="description" rows="4" maxlength="3000">{{ old('description', $service->description) }}</textarea></div>
        <div class="form-footer field-full"><p class="small-note">تعرفه‌های ثبت‌شده تاریخچه دارند؛ خالی گذاشتن تعرفه، تاریخچه را تغییر نمی‌دهد.</p><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره تغییرات' : 'ثبت خدمت' }}</button></div>
    </form></section>
    @if($editing)
        <section class="panel form-panel" style="margin-top:16px">
            <div class="page-header" style="margin-bottom:0">
                <div>
                    <h2 style="font-size:16px;font-weight:700;margin:0">حذف خدمت</h2>
                    @if(count($serviceReferences))
                        <p class="muted">این خدمت در {{ implode('، ', $serviceReferences) }} استفاده شده است. برای حفظ سوابق، آن را غیرفعال کنید.</p>
                    @else
                        <p class="muted">حذف خدمت و تعرفه‌های آن دائمی است.</p>
                    @endif
                </div>
                <div class="header-actions">
                    @if(count($serviceReferences) && $service->is_active)
                        <form method="POST" action="{{ route('admin.services.status', $service) }}" onsubmit="return confirm('خدمت غیرفعال شود؟')">
                            @csrf @method('PATCH')
                            <button class="button button-secondary" type="submit">غیرفعال‌سازی</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('این خدمت و تاریخچه تعرفه آن برای همیشه حذف شود؟')">
                        @csrf @method('DELETE')
                        <button class="button button-danger-quiet" type="submit" @disabled(count($serviceReferences))>حذف خدمت</button>
                    </form>
                </div>
            </div>
        </section>
    @endif
@endsection
