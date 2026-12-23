@extends('layouts.app')

@section('title', 'تنظیمات سیستم')
@section('content')
    <div class="page-header"><div><p class="eyebrow">مدیریت</p><h1>تنظیمات پایه</h1><p class="muted">اطلاعات نمایشی کلینیک؛ مقادیر مالی پایه در تومان تثبیت شده است.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')
        <div class="form-grid">
            <div class="field field-full"><label for="clinic_name">نام کلینیک <span class="required">*</span></label><input id="clinic_name" name="clinic_name" value="{{ old('clinic_name', $settings['clinic_name'] ?? 'کلینیک تغذیه ZeeDiet') }}" required maxlength="150"></div>
            <div class="field"><label for="clinic_phone">تلفن کلینیک</label><input id="clinic_phone" name="clinic_phone" type="tel" dir="ltr" value="{{ old('clinic_phone', $settings['clinic_phone'] ?? '') }}" maxlength="30"></div>
            <div class="field field-full"><label for="clinic_address">نشانی</label><textarea id="clinic_address" name="clinic_address" rows="3" maxlength="1000">{{ old('clinic_address', $settings['clinic_address'] ?? '') }}</textarea></div>
            <div class="field"><label>واحد پول</label><div class="static-value">تومان <span class="badge badge-neutral">مقدار تأییدشده</span></div><small class="field-hint">برای جلوگیری از ابهام در سوابق مالی، از این صفحه قابل تغییر نیست.</small></div>
            <div class="field"><label>منطقه زمانی کلینیک</label><div class="static-value" dir="ltr">{{ config('app.timezone') }}</div><small class="field-hint">ساعات نوبت بر اساس زمان محلی تهران تفسیر می‌شوند.</small></div>
            <div class="field"><label for="appointment_time_format">قالب نمایش ساعت نوبت</label><select id="appointment_time_format" name="appointment_time_format">
                <option value="H:i" @selected(old('appointment_time_format', $settings['appointment_time_format'] ?? 'H:i') === 'H:i')>ساعت و دقیقه (16:00)</option>
                <option value="H:i:s" @selected(old('appointment_time_format', $settings['appointment_time_format'] ?? 'H:i') === 'H:i:s')>ساعت، دقیقه و ثانیه (16:00:00)</option>
            </select><small class="field-hint">این گزینه فقط نمایش ساعت نوبت را تغییر می‌دهد.</small></div>
        </div>

        <section class="appointment-hours-settings">
            <h2>ساعات کاری هفتگی</h2>
            <p class="muted">هر ردیف را می‌توانید جداگانه فعال/غیرفعال و ویرایش کنید. جمعه در حالت پیش‌فرض تعطیل است؛ این برنامه برای نوبت‌های خدمت‌محور اعمال می‌شود.</p>
            @foreach($scheduleDays as $day=>$dayMeta)
                <fieldset class="appointment-hours-day">
                    <legend>{{ $dayMeta['label'] }}</legend>
                    <div class="appointment-hours-groups">
                        @foreach($scheduleResources as $resource=>$resourceLabel)
                            @php($slot=$appointmentHours[$day][$resource])
                            <div class="appointment-hours-slot">
                                <strong>{{ $resourceLabel }}</strong>
                                <label class="checkbox-row"><input type="hidden" name="appointment_hours[{{ $day }}][{{ $resource }}][enabled]" value="0"><input type="checkbox" name="appointment_hours[{{ $day }}][{{ $resource }}][enabled]" value="1" @checked((bool)old('appointment_hours.'.$day.'.'.$resource.'.enabled', $slot['enabled']))><span>فعال</span></label>
                                <label class="field"><span>از</span><input type="time" dir="ltr" name="appointment_hours[{{ $day }}][{{ $resource }}][start]" value="{{ old('appointment_hours.'.$day.'.'.$resource.'.start', $slot['start']) }}"></label>
                                <label class="field"><span>تا</span><input type="time" dir="ltr" name="appointment_hours[{{ $day }}][{{ $resource }}][end]" value="{{ old('appointment_hours.'.$day.'.'.$resource.'.end', $slot['end']) }}"></label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </section>
        <div class="form-footer"><span class="small-note">هر تغییر در تنظیمات ثبت ممیزی می‌شود.</span><button class="button button-primary" type="submit">ذخیره تنظیمات</button></div>
    </form></section>
@endsection
