@extends('layouts.app')
@section('title','قالب‌های پیامک')
@section('content')
@include('admin.sms.header')
<p class="small-note">متغیرهای مجاز <bdi>@{{ first_name }} · @{{ clinic_name }} · @{{ appointment_date }} · @{{ appointment_time }}</bdi></p>
@foreach($templates as $item)
<section class="panel form-panel sms-section"><details><summary>{{ $item->name }} · {{ $item->enabled ? 'فعال' : 'غیرفعال' }}</summary>
@include('admin.sms.template-form')</details></section>
@endforeach
<section class="panel form-panel sms-section"><h2>قالب جدید</h2>@include('admin.sms.template-form',['item'=>null])</section>
@endsection
