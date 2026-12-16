<?php

return [
    'submit_test_refunds' => (bool) env('RAZORPAY_SUBMIT_TEST_REFUNDS', false),
    'enabled' => (bool) env('RAZORPAY_ENABLED', false),
    'mode' => env('RAZORPAY_MODE', 'test'),
    'key_id' => env('RAZORPAY_KEY_ID'),
    'key_secret' => env('RAZORPAY_KEY_SECRET'),
    'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
];
