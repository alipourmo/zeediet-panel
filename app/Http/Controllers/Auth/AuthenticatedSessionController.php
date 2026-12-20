<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! auth()->check()) {
            return view('auth.login');
        }

        $user = auth()->user();
        $isClientPortal = $user->hasRole('client') && ! $user->hasRole('admin') && ! $user->hasPermissionTo('dashboard.view');

        return redirect()->route($isClientPortal ? 'client.portal.dashboard' : 'admin.dashboard');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'mobile' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'mobile.required' => 'شماره موبایل را وارد کنید.',
            'password.required' => 'رمز عبور را وارد کنید.',
        ]);

        $mobile = MobileNumber::normalize($data['mobile']);
        $key = $this->throttleKey($mobile, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'mobile' => 'تلاش‌های ورود بیش از حد مجاز است. چند دقیقه دیگر دوباره تلاش کنید.',
            ]);
        }

        if (! Auth::attempt([
            'mobile' => $mobile,
            'password' => $data['password'],
            'is_active' => true,
        ], (bool) ($data['remember'] ?? false))) {
            RateLimiter::hit($key, 600);
            throw ValidationException::withMessages([
                'mobile' => 'شماره موبایل یا رمز عبور صحیح نیست.',
            ]);
        }

        RateLimiter::clear($key);
        /** @var User $user */
        $user = $request->user();
        $isClientPortal = $user->hasRole('client') && ! $user->hasRole('admin') && ! $user->hasPermissionTo('dashboard.view');
        if ($isClientPortal && ! $user->client()->where('status', 'active')->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'mobile' => 'حساب مراجع به پرونده فعال متصل نیست؛ برای راهنمایی با کلینیک تماس بگیرید.',
            ]);
        }
        if (! $isClientPortal && ! $user->hasRole('admin') && ! $user->hasPermissionTo('dashboard.view')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'mobile' => 'دسترسی پنل این نوع حساب فعال نیست.',
            ]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->record('auth.login', $user, [], ['user_id' => $user->id]);

        if ($user->force_password_change) {
            return redirect()->route('account.password.edit')->with('status', 'برای امنیت حساب، رمز عبور موقت را تغییر دهید.');
        }

        return $isClientPortal
            ? redirect()->route('client.portal.dashboard')
            : redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        if ($user = $request->user()) {
            $audit->record('auth.logout', $user, [], ['user_id' => $user->id]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'با موفقیت خارج شدید.');
    }

    private function throttleKey(string $mobile, string $ip): string
    {
        return 'login:'.hash('sha256', Str::lower($mobile).'|'.$ip);
    }
}
