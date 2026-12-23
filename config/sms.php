<?php

return [
    'drivers' => [
        'melipayamak' => ['label' => 'ملی پیامک', 'class' => \App\Services\Sms\MeliPayamakSmsGateway::class,
            'fields' => ['username' => ['label' => 'نام کاربری', 'secret' => false], 'password' => ['label' => 'رمز عبور', 'secret' => true]]],
        'json' => ['label' => 'JSON API', 'class' => \App\Services\Sms\JsonSmsGateway::class,
            'fields' => ['token' => ['label' => 'توکن', 'secret' => true]]],
    ],
    // No SMS is sent until the provider is explicitly enabled in the environment.
    'driver' => env('SMS_DRIVER', 'disabled'),
    'json_allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('SMS_JSON_ALLOWED_HOSTS', '')))))),
    'meli_delivery_map' => json_decode((string) env('SMS_MELI_DELIVERY_MAP', '{}'), true) ?: [],

    'melipayamak' => [
        'username' => env('MELIPAYAMAK_USERNAME', ''),
        'password' => env('MELIPAYAMAK_PASSWORD', ''),
        'from' => env('MELIPAYAMAK_FROM', ''),
        'timeout' => (int) env('MELIPAYAMAK_TIMEOUT', 10),
    ],
];
