<?php

return [
    'cod_enabled' => (bool) env('MARKETPLACE_COD_ENABLED', false),
    'priced_checkout_placement_enabled' => (bool) env('MARKETPLACE_PRICED_CHECKOUT_PLACEMENT_ENABLED', false),
    'webhook_secrets' => [
        'generic' => env('MARKETPLACE_GENERIC_WEBHOOK_SECRET'),
    ],
    'checkout_quote_minutes' => (int) env('MARKETPLACE_CHECKOUT_QUOTE_MINUTES', 15),
    'stock_reservation_minutes' => (int) env('MARKETPLACE_STOCK_RESERVATION_MINUTES', 30),
    'backup' => [
        'schedule_enabled' => (bool) env('MARKETPLACE_BACKUP_SCHEDULE_ENABLED', false),
        'cron' => env('MARKETPLACE_BACKUP_CRON', '0 2 * * *'),
        'mysqldump_path' => env('MARKETPLACE_MYSQLDUMP_PATH', 'mysqldump'),
    ],
];
