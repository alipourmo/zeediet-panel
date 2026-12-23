<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/zee-favicon.png') }}">
    <title>@yield('title', 'داشبورد') | ZeeDiet</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/client-record.css') }}?v={{ filemtime(public_path('css/client-record.css')) }}">
    @stack('styles')
</head>
<body class="app-shell" x-data="{ sidebarOpen: false, isSubmitting: false }" @submit.capture="isSubmitting = true">
    <div class="loading-overlay" x-cloak x-show="isSubmitting" x-transition.opacity role="status" aria-live="polite"><span class="loading-spinner"></span><span>در حال پردازش…</span></div>
    <div class="mobile-overlay" x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" aria-hidden="true"></div>
    <aside class="sidebar" :class="{ 'sidebar-open': sidebarOpen }">
        <div class="brand">
            <a class="brand-link" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('images/zee-logo-en.png') }}" alt="ZeeDiet Nutrition Clinic" class="brand-wordmark">
            </a>
            <button type="button" class="sidebar-close" @click="sidebarOpen = false" aria-label="بستن منو"><x-icon name="x" /></button>
        </div>
        <nav class="sidebar-navigation" aria-label="منوی اصلی" tabindex="0">
        @php($menuItems = collect(config('navigation'))->filter(fn ($item) => auth()->user()?->hasPermissionTo($item['permission'])))
        @foreach($menuItems->groupBy('group') as $group => $items)
            <div class="nav-group">
                <div class="nav-label">{{ $group }}</div>
                @foreach($items as $item)
                    <a class="nav-link {{ request()->routeIs($item['route']) || ($item['route'] === 'admin.users.index' && request()->routeIs('admin.users.*')) || ($item['route'] === 'admin.roles.index' && request()->routeIs('admin.roles.*')) ? 'active' : '' }}" href="{{ route($item['route']) }}" @click="sidebarOpen = false">
                        <span class="nav-icon" aria-hidden="true"><x-icon :name="$item['icon']" /></span><span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
        </nav>
        <div class="sidebar-bottom sidebar-profile">
            <span class="user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <span class="user-name">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-quiet button-sm" type="submit" aria-label="خروج">خروج</button>
            </form>
        </div>
    </aside>

    <div class="main-shell">
        <div class="mobile-menu-bar">
            <button class="menu-toggle" type="button" @click="sidebarOpen = true" aria-label="باز کردن منو"><x-icon name="menu" /></button>
        </div>

        <main class="page-content">
            @if(session('status'))
                <div class="alert alert-success" role="status"><span><x-icon name="check" /></span><div>{{ session('status') }}</div></div>
            @endif
            @if($errors->any())
                <div class="alert alert-error" role="alert"><span><x-icon name="circle-alert" /></span><div><strong>لطفاً موارد زیر را بررسی کنید:</strong><ul>
@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach</ul></div></div>
            @endif
            @yield('content')
        </main>
        <footer class="footer">ZeeDiet Smart Clinic <span>·</span> سامانه مدیریت کلینیک</footer>
    </div>
</body>
</html>
