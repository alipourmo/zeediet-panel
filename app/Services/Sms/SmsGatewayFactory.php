<?php
namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use App\Contracts\ConfiguredSmsGateway;
use App\Models\SmsProvider;
use RuntimeException;

class SmsGatewayFactory
{
    public function make(SmsProvider $provider): SmsGateway
    {
        $driver = config('sms.drivers')[$provider->driver]['class'] ?? null;
        if (! is_string($driver) || ! is_subclass_of($driver, ConfiguredSmsGateway::class)) {
            throw new RuntimeException('درگاه ناشناخته است.');
        }
        return $driver::fromProvider($provider);
    }

    public function legacy(): SmsGateway
    {
        $driver = config('sms.driver');
        if ($driver === 'disabled') { throw new RuntimeException('درگاه پیامک فعال نشده است.'); }
        $settings = config('sms.'.$driver, []);
        $provider = new SmsProvider(['driver'=>$driver, 'sender'=>$settings['from'] ?? '',
            'credentials'=>['username'=>$settings['username'] ?? '', 'password'=>$settings['password'] ?? '']]);
        return $this->make($provider);
    }
}
