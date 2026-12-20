@extends('layouts.client')

@section('title', 'برنامه غذایی')
@section('content')
    <div class="page-header"><div><p class="eyebrow">برنامه منتشرشده · {{ $nutritionPlan->published_at?->format('Y-m-d') }}</p><h1>{{ $nutritionPlan->title }}</h1><p class="muted">نسخه {{ number_format($nutritionPlan->latestVersion->version_number) }}</p></div><a href="{{ route('client.portal.dashboard') }}" class="button button-quiet">بازگشت به پنل</a></div>
    <section class="panel client-plan-content"><div class="panel-heading"><div><h2>محتوای برنامه</h2><p class="muted">نسخه جاری منتشرشده توسط متخصص تغذیه</p></div><span class="badge badge-success">منتشرشده</span></div><article class="plan-version-content">{{ $nutritionPlan->latestVersion->content }}</article></section>
@endsection
