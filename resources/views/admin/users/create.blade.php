@extends('layouts.app')

@section('title', 'ایجاد کاربر')
@section('content')
    <div class="page-header"><div><p class="eyebrow">مدیریت کاربران</p><h1>ایجاد حساب کاربری</h1><p class="muted">یک رمز موقت امن ساخته می‌شود و تغییر آن در ورود اول اجباری است.</p></div><a href="{{ route('admin.users.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('admin.users.store') }}" class="form-grid">@csrf
        <div class="field"><label for="name">نام کامل <span class="required">*</span></label><input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name"></div>
        <div class="field"><label for="mobile">شماره موبایل <span class="required">*</span></label><input id="mobile" name="mobile" type="tel" inputmode="tel" dir="ltr" value="{{ old('mobile') }}" placeholder="09xxxxxxxxx" required></div>
        <div class="field"><label for="email">ایمیل <span class="muted">(اختیاری)</span></label><input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" autocomplete="email"></div>
        <fieldset class="field field-full"><legend>نقش‌ها <span class="required">*</span></legend><div class="role-options">
            @foreach($roles as $role)<label class="role-option"><input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, (array) old('role_ids', [])))><span><strong>{{ $role->display_name }}</strong><small>{{ $role->description }}</small></span></label>
@endforeach
        </div></fieldset>
        <div class="form-footer field-full"><p class="small-note">رمز عبور در سرور تولید می‌شود و در دیتابیس به‌صورت هش ذخیره خواهد شد.</p><button class="button button-primary" type="submit">ایجاد حساب</button></div>
    </form></section>
@endsection
