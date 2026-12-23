<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/zee-favicon.png') }}">
    <title>@yield('title', 'ورود') | ZeeDiet</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-shell" x-data="{ isSubmitting: false }" @submit.capture="isSubmitting = true">
    <div class="loading-overlay" x-cloak x-show="isSubmitting" x-transition.opacity role="status" aria-live="polite"><span class="loading-spinner"></span><span>در حال پردازش…</span></div>
    <main class="guest-card">
        <div class="guest-brand"><img src="{{ asset('images/zee-logo-en.png') }}" alt="ZeeDiet Nutrition Clinic" class="guest-wordmark"><span>مدیریت هوشمند کلینیک</span></div>
        @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
        @if($errors->any())<div class="alert alert-error" role="alert"><ul>
@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach</ul></div>
@endif
        @yield('content')
        <p class="guest-footnote">دسترسی فقط برای کاربران ایجادشده توسط مدیر</p>
    </main>
</body>
</html>
