<?php

return [
    'driver' => env('SMS_DRIVER', 'log'),

    'default_country_code' => env('SMS_DEFAULT_COUNTRY_CODE', '254'),

    'africastalking' => [
        'username' => env('AT_USERNAME'),
        'api_key' => env('AT_API_KEY'),
        'sender_id' => env('AT_SENDER_ID'),
        'sandbox' => env('AT_SANDBOX', false),
    ],
];
