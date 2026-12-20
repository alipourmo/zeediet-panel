<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'رمز فعلی صحیح نیست.',
            'password.confirmed' => 'تکرار رمز عبور با رمز جدید مطابقت ندارد.',
        ]);

        $user = $request->user();
        DB::transaction(function () use ($user, $data, $audit): void {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'force_password_change' => false,
            ])->save();
            $audit->record('auth.password_changed', $user, [], ['user_id' => $user->id]);
        });

        $request->session()->regenerate();

        return redirect()->route($user->hasRole('client') && ! $user->hasPermissionTo('dashboard.view') && ! $user->hasRole('admin')
            ? 'client.portal.dashboard'
            : 'admin.dashboard')->with('status', 'رمز عبور با موفقیت تغییر کرد.');
    }
}
