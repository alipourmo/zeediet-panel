@extends('layouts.app')
@section('title','تنظیمات پیامک')
@section('content')
@include('admin.sms.header')
<section class="panel form-panel sms-section"><form method="POST" action="{{ route('admin.sms.settings.update') }}" class="form-grid sms-form">
@csrf @method('PUT')
<label class="checkbox-row"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($settings['enabled'])> فعال‌سازی ارسال پیامک</label>
<div class="field"><label>درگاه پیش‌فرض<select name="default_provider_id"><option value="">انتخاب کنید</option>
@foreach($providers as $provider)<option value="{{ $provider->id }}" @selected($settings['default_provider_id'] == $provider->id)>{{ $provider->name }}</option>@endforeach
</select></label></div>
<div class="field"><label>سقف روزانه پیام<input type="number" name="daily_limit" min="1" max="100000" required value="{{ $settings['daily_limit'] }}"></label></div>
<div class="field"><label>سقف هر ارسال گروهی<input type="number" name="bulk_limit" min="1" max="5000" required value="{{ $settings['bulk_limit'] }}"></label></div>
<div class="field"><label>هزینه تخمینی هر بخش به تومان<input type="number" name="segment_cost" min="0" step="0.0001" value="{{ $settings['segment_cost'] }}"></label></div>
<div class="form-footer"><button class="button button-primary">ذخیره تنظیمات</button></div>
</form></section>
<section class="panel form-panel sms-section"><h2>ثبت رضایت مراجع</h2>
<p class="muted">فقط رضایتی را ثبت کنید که از مراجع دریافت شده است. لغو رضایت، ارسال‌های در انتظار را متوقف می‌کند.</p>
<form method="POST" action="{{ route('admin.sms.consent') }}" class="form-grid sms-form">@csrf
<div class="field"><label>شناسه مراجع<input type="number" name="client_id" required min="1"></label></div>
<div class="field"><label>نوع رضایت<select name="type"><option value="sms_transactional">پیام‌های خدماتی</option><option value="sms_bulk">پیام‌های گروهی</option></select></label></div>
<div class="field"><label>وضعیت<select name="granted"><option value="1">رضایت داده شده</option><option value="0">لغوشده</option></select></label></div>
<label class="checkbox-row"><input type="checkbox" name="confirm_consent" value="1" required> وضعیت رضایت را بررسی کردم.</label>
<div class="form-footer"><button class="button button-secondary">ثبت رضایت</button></div>
</form></section>
@endsection
