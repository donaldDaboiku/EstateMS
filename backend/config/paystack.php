<?php

return [
    'secret_key' => env('PAYSTACK_SECRET_KEY'),
    'public_key' => env('PAYSTACK_PUBLIC_KEY'),
    'currency' => env('PAYSTACK_CURRENCY', 'NGN'),
    'callback_url' => env('PAYSTACK_CALLBACK_URL', env('FRONTEND_URL', 'http://localhost:5173').'/billing/callback'),
    'mock_mode' => env('PAYSTACK_MOCK_MODE', env('PAYSTACK_SECRET_KEY') ? false : true),
];
