@extends('layouts.app')

@section('title', $editing ? 'ویرایش پرونده' : 'ثبت مراجع')
@section('content')
    <div class="page-header"><div><p class="eyebrow">پرونده مراجع</p><h1>{{ $editing ? 'ویرایش اطلاعات پایه' : 'ثبت پرونده مراجع' }}</h1><p class="muted">شماره پرونده پس از ثبت به‌صورت خودکار ساخته می‌شود؛ اطلاعات حساس اختیاری است.</p></div><a href="{{ auth()->user()->hasPermissionTo('clients.view') ? ($editing ? route('admin.clients.show', $client) : route('admin.clients.index')) : route('admin.dashboard') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ $editing ? route('admin.clients.update', $client) : route('admin.clients.store') }}" class="form-grid">@csrf @if($editing)@method('PUT')
@endif
        <div class="field"><label for="first_name">نام <span class="required">*</span></label><input id="first_name" name="first_name" value="{{ old('first_name', $client->first_name ?? '') }}" maxlength="100" required></div>
        <div class="field"><label for="last_name">نام خانوادگی <span class="required">*</span></label><input id="last_name" name="last_name" value="{{ old('last_name', $client->last_name ?? '') }}" maxlength="100" required></div>
        @if(!$editing || auth()->user()->hasPermissionTo('clients.view'))<div class="field"><label for="mobile">شماره موبایل <span class="required">*</span></label><input id="mobile" name="mobile" type="tel" inputmode="tel" dir="ltr" value="{{ old('mobile', $client->mobile ?? '') }}" placeholder="09xxxxxxxxx" required><small class="field-hint">شماره موبایل یکتا است و برای جلوگیری از پرونده تکراری کنترل می‌شود.</small></div>
@else<div class="field"><label>شماره موبایل</label><div class="static-value">برای سطح دسترسی فعلی قابل مشاهده نیست.</div></div>
@endif
        <div class="field"><label for="national_code">کد ملی <span class="muted">(اختیاری)</span></label><input id="national_code" name="national_code" inputmode="numeric" dir="ltr" value="{{ old('national_code', $client->national_code ?? '') }}" maxlength="10"></div>
        <div class="field"><label for="birth_date">تاریخ تولد <span class="muted">(اختیاری)</span></label><input id="birth_date" name="birth_date" type="date" dir="ltr" value="{{ old('birth_date', isset($client) ? $client->birth_date?->format('Y-m-d') : '') }}"></div>
        <div class="field"><label for="gender">جنسیت <span class="muted">(اختیاری)</span></label><select id="gender" name="gender"><option value="">انتخاب نشده</option><option value="female" @selected(old('gender', $client->gender ?? '')==='female')>زن</option><option value="male" @selected(old('gender', $client->gender ?? '')==='male')>مرد</option><option value="other" @selected(old('gender', $client->gender ?? '')==='other')>سایر</option></select></div>
        <div class="field"><label for="referral_source">منبع آشنایی <span class="muted">(اختیاری)</span></label><input id="referral_source" name="referral_source" value="{{ old('referral_source', $client->referral_source ?? '') }}" maxlength="100"></div>
        @if($profileExtended)
        @foreach(['landline'=>'شماره ثابت', 'email'=>'ایمیل', 'passport'=>'شماره پاسپورت', 'education'=>'تحصیلات', 'occupation'=>'شغل', 'city'=>'شهر'] as $field => $label)
            <div class="field">
                <label for="{{ $field }}">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}"
                    @if(in_array($field, ['landline', 'email', 'passport'], true)) dir="ltr" @endif
                    value="{{ old($field, $client->$field ?? '') }}" maxlength="{{ $field === 'email' ? 255 : 100 }}">
            </div>
        @endforeach
        <div class="field"><label for="marital_status">وضعیت تأهل</label>
            <select id="marital_status" name="marital_status">
                <option value="">انتخاب نشده</option>
                @foreach(['single'=>'مجرد','married'=>'متأهل','other'=>'سایر'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('marital_status', $client->marital_status ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field-full"><label for="address">نشانی</label><textarea id="address" name="address" rows="3" maxlength="2000">{{ old('address', $client->address ?? '') }}</textarea></div>
        @endif
        @if($editing)<div class="field"><label for="status">وضعیت پرونده</label><select id="status" name="status"><option value="active" @selected(old('status', $client->status)==='active')>فعال</option><option value="inactive" @selected(old('status', $client->status)==='inactive')>غیرفعال</option><option value="archived" @selected(old('status', $client->status)==='archived')>بایگانی‌شده</option></select></div>
@endif
        <div class="form-footer field-full"><p class="small-note">پرونده‌ها به‌جای حذف دائمی، غیرفعال یا بایگانی می‌شوند.</p><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره پرونده' : 'ثبت پرونده' }}</button></div>
    </form></section>
@endsection
