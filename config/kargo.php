<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default carrier
    |--------------------------------------------------------------------------
    | The carrier code used when a call does not name one.
    */
    'default_carrier' => env('KARGO_DEFAULT_CARRIER', 'yurtici'),

    /*
    |--------------------------------------------------------------------------
    | Scheduled tracking
    |--------------------------------------------------------------------------
    | Registers `kargo:track` in the scheduler (you still need the usual
    | `schedule:run` cron entry). `limit` is the most shipments one run
    | refreshes. Set enabled to false to schedule the command yourself.
    */
    'schedule' => [
        'enabled' => (bool) env('KARGO_SCHEDULE_ENABLED', true),
        'cron' => env('KARGO_TRACK_CRON', '*/15 * * * *'),
        'limit' => (int) env('KARGO_TRACK_LIMIT', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Table names
    |--------------------------------------------------------------------------
    | Used by the migrations and the models. Change them before you run the
    | migrations.
    */
    'tables' => [
        'shipments' => 'shipments',
        'shipment_events' => 'shipment_events',
    ],

    /*
    |--------------------------------------------------------------------------
    | Load the package migrations
    |--------------------------------------------------------------------------
    | Set this to false after publishing the migrations
    | (php artisan vendor:publish --tag=kargo-migrations), otherwise the
    | tables would be created twice.
    */
    'load_migrations' => true,

    /*
    |--------------------------------------------------------------------------
    | Carrier credentials (placeholders)
    |--------------------------------------------------------------------------
    | Read from the environment but NOT used in 1.0.0: no carrier driver ships
    | with the package yet. They are redacted when dumped.
    */
    'carriers' => [
        'yurtici' => ['username' => env('KARGO_YURTICI_USERNAME'), 'password' => env('KARGO_YURTICI_PASSWORD')],
        'aras' => ['username' => env('KARGO_ARAS_USERNAME'), 'password' => env('KARGO_ARAS_PASSWORD')],
        'mng' => ['username' => env('KARGO_MNG_USERNAME'), 'password' => env('KARGO_MNG_PASSWORD')],
        'ptt' => ['username' => env('KARGO_PTT_USERNAME'), 'password' => env('KARGO_PTT_PASSWORD')],
        'surat' => ['username' => env('KARGO_SURAT_USERNAME'), 'password' => env('KARGO_SURAT_PASSWORD')],
        'ups_tr' => ['username' => env('KARGO_UPS_TR_USERNAME'), 'password' => env('KARGO_UPS_TR_PASSWORD')],
        'hepsijet' => ['username' => env('KARGO_HEPSIJET_USERNAME'), 'password' => env('KARGO_HEPSIJET_PASSWORD')],
        'kolaygelsin' => ['username' => env('KARGO_KOLAYGELSIN_USERNAME'), 'password' => env('KARGO_KOLAYGELSIN_PASSWORD')],
        'sendeo' => ['username' => env('KARGO_SENDEO_USERNAME'), 'password' => env('KARGO_SENDEO_PASSWORD')],
        'trendyol_express' => ['username' => env('KARGO_TRENDYOL_EXPRESS_USERNAME'), 'password' => env('KARGO_TRENDYOL_EXPRESS_PASSWORD')],
    ],

];
