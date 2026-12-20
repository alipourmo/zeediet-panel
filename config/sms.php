<?php

return [
    // No SMS is sent until the provider is explicitly enabled in the environment.
    'driver' => env('SMS_DRIVER', 'disabled'),

    'melipayamak' => [
        'username' => env('MELIPAYAMAK_USERNAME', ''),
        'password' => env('MELIPAYAMAK_PASSWORD', ''),
        'from' => env('MELIPAYAMAK_FROM', ''),
        'timeout' => (int) env('MELIPAYAMAK_TIMEOUT', 10),
    ],
];
