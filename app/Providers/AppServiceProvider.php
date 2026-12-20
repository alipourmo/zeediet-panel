<?php

namespace App\Providers;

use App\Console\Commands\CreateAdmin;
use App\Contracts\SmsGateway;
use App\Models\User;
use App\Services\Sms\MeliPayamakSmsGateway;
use RuntimeException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, function ($app): SmsGateway {
            if (config('sms.driver') !== 'melipayamak') {
                throw new RuntimeException('درگاه پیامک فعال نشده است.');
            }

            $settings = config('sms.melipayamak');

            return new MeliPayamakSmsGateway(
                (string) ($settings['username'] ?? ''),
                (string) ($settings['password'] ?? ''),
                (string) ($settings['from'] ?? ''),
                max(1, (int) ($settings['timeout'] ?? 10)),
            );
        });
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->hasRole('admin')) {
                return true;
            }

            return $user->hasPermissionTo($ability) ? true : null;
        });

        if ($this->app->runningInConsole()) {
            $this->commands([CreateAdmin::class]);
        }
    }
}
