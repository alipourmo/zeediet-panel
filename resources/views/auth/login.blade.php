@extends('layouts.guest')

@section('title', 'ورود')
@section('content')
    <h1 class="guest-title">ورود به حساب</h1>
    <p class="muted">با شماره موبایل و رمز عبور خود وارد شوید.</p>
    <form method="POST" action="{{ route('login.store') }}" class="form-stack">
        @csrf
        <div class="field">
            <label for="mobile">شماره موبایل</label>
            <input id="mobile" name="mobile" type="tel" inputmode="tel" autocomplete="username" dir="ltr" value="{{ old('mobile') }}" placeholder="09xxxxxxxxx" required autofocus>
            @error('mobile')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="password">رمز عبور</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <label class="checkbox-row"><input type="checkbox" name="remember" value="1"><span>مرا به خاطر بسپار</span></label>
        <button class="button button-primary button-block" type="submit">ورود امن <span aria-hidden="true"><x-icon name="arrow-left" /></span></button>
    </form>
@endsection
