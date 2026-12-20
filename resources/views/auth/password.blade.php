@extends('layouts.guest')

@section('title', 'تغییر رمز عبور')
@section('content')
    <h1 class="guest-title">تغییر رمز عبور</h1>
    <p class="muted">برای ادامه، رمز موقت حساب را با رمز جدید جایگزین کنید.</p>
    <form method="POST" action="{{ route('account.password.update') }}" class="form-stack">
        @csrf @method('PUT')
        <div class="field"><label for="current_password">رمز فعلی</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label for="password">رمز جدید</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required><small class="field-hint">حداقل ۱۲ نویسه، شامل حرف و عدد.</small></div>
        <div class="field"><label for="password_confirmation">تکرار رمز جدید</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></div>
        <button class="button button-primary button-block" type="submit">ذخیره رمز جدید</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="logout-inline">@csrf<button type="submit" class="text-link">خروج از حساب</button></form>
@endsection
