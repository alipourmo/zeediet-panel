<?php

namespace App\Providers;

use App\Console\Commands\CreateAdmin;
use App\Contracts\SmsGateway;
use App\Models\User;
use App\Services\AppointmentTimeDisplay;
use App\Services\Sms\SmsGatewayFactory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(AppointmentTimeDisplay::class);

        $this->app->bind(SmsGateway::class, fn ($app): SmsGateway => $app->make(SmsGatewayFactory::class)->legacy());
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
