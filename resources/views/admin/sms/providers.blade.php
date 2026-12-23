@extends('layouts.app')
@section('title','درگاه‌های پیامک')
@section('content')
@include('admin.sms.header')
@foreach($providers as $provider)
<section class="panel form-panel sms-section"><details><summary>{{ $provider->name }} · {{ $provider->identifier }} · {{ $provider->enabled ? 'فعال' : 'غیرفعال' }}</summary>
@include('admin.sms.provider-form',['item'=>$provider])
<form method="POST" action="{{ route('admin.sms.providers.credit',$provider) }}">@csrf<button class="button button-secondary" @disabled(!$provider->enabled)>دریافت اعتبار</button>
<small>{{ $provider->credit ?? 'نامشخص' }} · {{ $provider->credit_checked_at?->format('Y-m-d H:i') }}</small></form>
</details></section>
@endforeach
<section class="panel form-panel sms-section"><h2>افزودن درگاه</h2>@include('admin.sms.provider-form',['item'=>null])</section>
@endsection
