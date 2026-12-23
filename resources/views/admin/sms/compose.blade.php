@extends('layouts.app')
@section('title','ارسال پیامک')
@section('content')
@include('admin.sms.header')
<section class="panel form-panel">
<form method="POST" action="{{ route('admin.sms.send') }}" class="form-grid sms-form" x-data="{templates:@js($templates->pluck('body','id')), body:''}">
@csrf
<div class="field"><label>نوع ارسال<select name="category"><option value="manual">دستی</option><option value="bulk">گروهی</option></select></label></div>
<div class="field"><label>قالب<select @change="body = templates[$event.target.value] || ''"><option value="">متن آزاد</option>
@foreach($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach
</select></label></div>
<div class="field field-full"><label>شناسه پرونده‌های مراجعان<input name="client_ids" required dir="ltr" value="{{ old('client_ids') }}" placeholder="12, 34, 56"></label><small class="field-hint">برای ارسال دستی یک شناسه و برای گروهی شناسه‌ها را با ویرگول جدا کنید.</small></div>
<div class="field field-full"><label>متن پیام<textarea name="body" required maxlength="1000" rows="5" x-model="body">{{ old('body') }}</textarea></label></div>
<div class="field"><label>زمان ارسال اختیاری<input type="datetime-local" name="scheduled_at" dir="ltr"></label></div>
<label class="checkbox-row"><input type="checkbox" name="confirm" value="1" required> گیرندگان و متن را بررسی کردم.</label>
<div class="form-footer"><button class="button button-primary">ثبت در صف ارسال</button></div>
</form></section>
@endsection
