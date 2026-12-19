<?php

return [

    // A session token unused for this long is rejected (FR-2.2).
    'token_idle_minutes' => (int) env('TOKEN_IDLE_MINUTES', 60),

    // Password given to the seeded demo accounts. Never written in the repository.
    'demo_password' => env('DEMO_PASSWORD'),

    // Times are stored in UTC and shown in this zone.
    'timezone' => 'Africa/Tripoli',

    'sms_driver' => env('SMS_DRIVER', 'log'),

    'max_photos_per_part' => 8,
    'max_photo_kb' => 5120,

    // Delivery cities and their fee in dirhams (1 LYD = 1000).
    // The fees are sample values for development; change them to real ones.
    'cities' => [
        'tripoli' => 15000,
        'benghazi' => 15000,
        'misrata' => 15000,
        'zawiya' => 20000,
        'zliten' => 20000,
        'khoms' => 20000,
        'gharyan' => 20000,
        'sirte' => 30000,
        'ajdabiya' => 30000,
        'bayda' => 30000,
        'derna' => 35000,
        'tobruk' => 40000,
        'sabha' => 45000,
    ],
];
