<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (! $user->is_active || ($user->hasRole('client') && ! $user->hasRole('admin') && ! $user->hasPermissionTo('dashboard.view') && ! $user->client()->where('status', 'active')->exists()))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['mobile' => 'دسترسی این حساب فعال نیست.']);
        }
        if ($user?->force_password_change && ! $request->routeIs('account.password.*', 'logout')) {
            return redirect()->route('account.password.edit')
                ->with('status', 'برای امنیت حساب، ابتدا رمز عبور موقت را تغییر دهید.');
        }

        return $next($request);
    }
}
