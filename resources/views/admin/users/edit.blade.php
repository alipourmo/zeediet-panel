@extends('layouts.app')

@section('title', 'ویرایش کاربر')
@section('content')
    <div class="page-header"><div><p class="eyebrow">مدیریت کاربران</p><h1>ویرایش حساب کاربری</h1><p class="muted">شناسه موبایل برای ورود استفاده می‌شود؛ تغییر نقش‌ها در Audit Log ثبت خواهد شد.</p></div><a href="{{ route('admin.users.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('admin.users.update', $user) }}" class="form-grid">@csrf @method('PUT')
        <div class="field"><label for="name">نام کامل <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"></div>
        <div class="field"><label for="mobile">شماره موبایل <span class="required">*</span></label><input id="mobile" name="mobile" type="tel" inputmode="tel" dir="ltr" value="{{ old('mobile', $user->mobile) }}" required></div>
        <div class="field"><label for="email">ایمیل <span class="muted">(اختیاری)</span></label><input id="email" name="email" type="email" dir="ltr" value="{{ old('email', $user->email) }}"></div>
        <fieldset class="field field-full"><legend>نقش‌ها <span class="required">*</span></legend><div class="role-options">
            @foreach($roles as $role)<label class="role-option"><input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, (array) old('role_ids', $user->roles->pluck('id')->all())))><span><strong>{{ $role->display_name }}</strong><small>{{ $role->description }}</small></span></label>
@endforeach
        </div></fieldset>
        @if($user->is(auth()->user()))<p class="small-note field-full">نقش حساب فعلی در این فرم قابل تغییر نیست.</p>
@endif
        <div class="form-footer field-full"><p class="small-note">رمز عبور از این فرم تغییر نمی‌کند؛ برای بازنشانی امن از عملیات اختصاصی فهرست کاربران استفاده کنید.</p><button class="button button-primary" type="submit">ذخیره تغییرات</button></div>
    </form></section>
@endsection
