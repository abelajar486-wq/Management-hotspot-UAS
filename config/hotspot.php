<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Active driver
    |--------------------------------------------------------------------------
    |
    | "mock"     : data contoh untuk pengembangan UI (JANGAN dianggap data asli)
    | "mikrotik" : driver placeholder yang akan diisi pada bagian integrasi API
    |
    */

    'driver' => env('HOTSPOT_DRIVER', 'mock'),

    /*
    |--------------------------------------------------------------------------
    | MikroTik RouterOS API (placeholder)
    |--------------------------------------------------------------------------
    |
    | Tidak ada kredensial yang di-hardcode di aplikasi. Semua nilai dibaca
    | dari environment server. Bagian ini sengaja dikosongkan agar dapat diisi
    | pada tahap integrasi API.
    |
    */

    'mikrotik' => [
        'base_url' => env('HOTSPOT_BASE_URL'),
        'username' => env('HOTSPOT_USERNAME'),
        'password' => env('HOTSPOT_PASSWORD'),
        'port' => (int) env('HOTSPOT_PORT', 8728),
        'ssl' => (bool) env('HOTSPOT_SSL', false),
        'ssl_verify' => (bool) env('HOTSPOT_SSL_VERIFY', true),
        'timeout' => (int) env('HOTSPOT_TIMEOUT', 10),
        'server' => env('HOTSPOT_SERVER', 'hotspot1'),
        'profiles' => array_filter(explode(',', env('HOTSPOT_PROFILES', 'default,uprof1'))),
        'hotspot_profile_default' => env('HOTSPOT_DEFAULT_PROFILE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults for hotspot accounts
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'profile' => env('HOTSPOT_DEFAULT_PROFILE', 'default'),
        'time_limit_minutes' => (int) env('HOTSPOT_DEFAULT_TIME_LIMIT', 1440),
    ],

    /*
    |--------------------------------------------------------------------------
    | UI / preview
    |--------------------------------------------------------------------------
    |
    | Saat driver = mock, antarmuka menampilkan banner "mode pratinjau".
    | Jangan pernah menampilkan data mock sebagai data asli router.
    |
    */

    'show_mock_banner' => env('HOTSPOT_SHOW_MOCK_BANNER', true),

];
