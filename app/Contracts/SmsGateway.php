<?php

namespace App\Contracts;

interface SmsGateway
{
    /**
     * Send one SMS and return the provider's receipt/reference value.
     *
     * @throws \RuntimeException When the provider is unavailable or rejects the request.
     */
    public function send(string $to, string $text): string;
}
