<?php

return [
    'measure_visits' => env('MARKETPLACE_MEASURE_VISITS', false),
    'release' => env('MARKETPLACE_RELEASE'),
    'couriers' => json_decode((string) env('MARKETPLACE_COURIER_URLS', '{}'), true, flags: JSON_THROW_ON_ERROR),
    'cancellation_statuses' => array_filter(array_map('trim', explode(',', (string) env('MARKETPLACE_CANCELLATION_STATUSES', 'confirmed,accepted,processing')))),
    'cod_enabled' => (bool) env('MARKETPLACE_COD_ENABLED', false),
    'onboarding' => ['document' => (bool) env('SELLER_DOCUMENT_REQUIRED', true), 'gst' => (bool) env('SELLER_GST_REQUIRED', true)],
    'notices' => [
        'templates' => [
            'stock' => env('SELLER_STOCK_TEMPLATE', 'SKU :sku · :status.'),
            'payout' => 'Payout request :status. Approval does not establish a transfer.',
            'order' => env('ORDER_NOTICE_TEMPLATE', 'Order :number changed to :status.'),
            'adjustment' => env('ADJUSTMENT_NOTICE_TEMPLATE', 'Your :kind request for :number is now :status.'),
            'invitation' => 'You have been invited to :seller. Visit the seller workspace to accept.',
            'account' => env('SELLER_ACCOUNT_TEMPLATE', 'Business profile :status.'),
            'seller' => env('SELLER_NOTICE_TEMPLATE', 'Seller order :number · :status.'),
        ],
        'sms' => ['url' => env('SMS_NOTICE_URL'), 'token' => env('SMS_NOTICE_TOKEN')],
        'whatsapp' => ['url' => env('WHATSAPP_NOTICE_URL'), 'token' => env('WHATSAPP_NOTICE_TOKEN')],
    ],
    'recent_limit' => (int) env('MARKETPLACE_RECENT_LIMIT', 20),
    'returns' => [
        'days' => env('MARKETPLACE_RETURN_DAYS'),
        'products' => [],
        'categories' => [],
    ],
    'cod' => [
        'refunds' => env('MARKETPLACE_COD_REFUNDS', 'disabled'),
        'excluded_offers' => array_map('trim', explode(',', (string) env('MARKETPLACE_COD_EXCLUDED_OFFERS', ''))),
        'sellers' => array_values(array_filter(array_map('trim', explode(',', (string) env('MARKETPLACE_COD_SELLERS', ''))))),
        'pins' => array_values(array_filter(array_map('trim', explode(',', (string) env('MARKETPLACE_COD_PINS', ''))))),
        'minimum' => env('MARKETPLACE_COD_MIN_MINOR'),
        'maximum' => env('MARKETPLACE_COD_MAX_MINOR'),
        'multi_seller' => (bool) env('MARKETPLACE_COD_MULTI_SELLER', true),
    ],
    'priced_checkout_placement_enabled' => (bool) env('MARKETPLACE_PRICED_CHECKOUT_PLACEMENT_ENABLED', false),
    'webhook_secrets' => [
        'generic' => env('MARKETPLACE_GENERIC_WEBHOOK_SECRET'),
    ],
    'checkout_quote_minutes' => (int) env('MARKETPLACE_CHECKOUT_QUOTE_MINUTES', 15),
    'stock_reservation_minutes' => (int) env('MARKETPLACE_STOCK_RESERVATION_MINUTES', 30),
    'backup' => [
        'archive_password' => env('MARKETPLACE_BACKUP_PASSWORD'),
        'schedule_enabled' => (bool) env('MARKETPLACE_BACKUP_SCHEDULE_ENABLED', false),
        'cron' => env('MARKETPLACE_BACKUP_CRON', '0 2 * * *'),
        'mysqldump_path' => env('MARKETPLACE_MYSQLDUMP_PATH', 'mysqldump'),
    ],
];
