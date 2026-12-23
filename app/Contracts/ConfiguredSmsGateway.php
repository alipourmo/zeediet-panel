<?php
namespace App\Contracts;

use App\Models\SmsProvider;

interface ConfiguredSmsGateway extends SmsGateway
{
    public static function fromProvider(SmsProvider $provider): SmsGateway;
}
