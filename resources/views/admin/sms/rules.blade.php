@extends('layouts.app')
@section('title','قوانین خودکار')
@section('content')
@include('admin.sms.header')
<p class="muted">یادآوری برای نوبت‌های در انتظار و تأییدشده، با بررسی رضایت مراجع انجام می‌شود.</p>
@foreach($rules as $item)
<section class="panel form-panel sms-section"><details><summary>{{ $item->name }} · {{ $item->enabled ? 'فعال' : 'غیرفعال' }}</summary>
@include('admin.sms.rule-form')</details></section>
@endforeach
<section class="panel form-panel sms-section"><h2>قانون جدید</h2>@include('admin.sms.rule-form',['item'=>null])</section>
@endsection
