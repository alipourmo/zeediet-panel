<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/zee-favicon.png') }}">
    <title>@yield('title', 'پنل مراجع') | ZeeDiet</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell client-portal-shell">
    <header class="topbar client-portal-topbar">
        <a href="{{ route('client.portal.dashboard') }}" class="brand-link"><img src="{{ asset('images/zee-logo-en.png') }}" alt="ZeeDiet" class="brand-wordmark"><span>پنل مراجع</span></a>
        <div class="topbar-user"><span class="user-name">{{ $client->full_name }}</span><a class="button button-quiet button-sm" href="{{ route('account.password.edit') }}">تغییر رمز</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-quiet button-sm" type="submit">خروج</button></form></div>
    </header>
    <main class="page-content client-portal-content">
        <div class="client-portal-identity"><span>شماره پرونده</span><code dir="ltr">{{ $client->file_number }}</code></div>
        @if(session('status'))<div class="alert alert-success" role="status"><span><x-icon name="check" /></span><div>{{ session('status') }}</div></div>
@endif
        @if($errors->any())<div class="alert alert-error" role="alert"><span><x-icon name="circle-alert" /></span><div><ul>
@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach</ul></div></div>
@endif
        @yield('content')
    </main>
    <footer class="footer">ZeeDiet · اطلاعات نمایش‌داده‌شده فقط به پرونده متصل به این حساب تعلق دارد.</footer>
</body>
</html>
