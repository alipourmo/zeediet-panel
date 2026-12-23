<div class="page-header"><div><p class="eyebrow">مدیریت پیامک‌ها</p><h1>{{ ['dashboard'=>'داشبورد پیامک','providers'=>'درگاه‌های پیامک','rules'=>'قوانین خودکار','scheduled'=>'پیام‌های زمان‌بندی‌شده','templates'=>'قالب‌های پیامک','compose'=>'ارسال دستی و گروهی','history'=>'تاریخچه و گزارش تحویل','settings'=>'تنظیمات پیامک'][$page] }}</h1></div></div>
<nav class="sms-nav" aria-label="صفحات پیامک">
@foreach(['dashboard'=>'داشبورد','providers'=>'درگاه‌ها','rules'=>'قوانین','scheduled'=>'زمان‌بندی','templates'=>'قالب‌ها','compose'=>'ارسال','history'=>'تاریخچه','settings'=>'تنظیمات'] as $route=>$label)
    @if(in_array($route,['dashboard','scheduled','history']) || ($route === 'compose' && auth()->user()->can('sms.send')) || (in_array($route,['providers','rules','templates','settings']) && auth()->user()->can('sms.manage')))
        <a class="button {{ $page === $route ? 'button-primary' : 'button-secondary' }}" href="{{ route('admin.sms.'.$route) }}" @if($page === $route) aria-current="page" @endif>{{ $label }}</a>
    @endif
@endforeach
</nav>
@if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sms.css') }}?v={{ filemtime(public_path('css/sms.css')) }}">
@endpush
