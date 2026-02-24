<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Low Stock Threshold
    |--------------------------------------------------------------------------
    | When the quantity of a Stock record falls to or below this value the
    | LowStockDetected event is fired and an admin notification is queued.
    */
    'low_stock_threshold' => env('LOW_STOCK_THRESHOLD', 5),

    /*
    |--------------------------------------------------------------------------
    | Admin Notification Email
    |--------------------------------------------------------------------------
    */
    'admin_email' => env('INVENTORY_ADMIN_EMAIL', 'admin@example.com'),

    /*
    |--------------------------------------------------------------------------
    | Warehouse Inventory Cache TTL (seconds)
    |--------------------------------------------------------------------------
    */
    'cache_ttl' => env('INVENTORY_CACHE_TTL', 300),
];
