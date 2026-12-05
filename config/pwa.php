<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Would you like the install button to appear on all pages?
      Set true/false
    |--------------------------------------------------------------------------
    */

    'install-button' => true,

    /*
    |--------------------------------------------------------------------------
    | PWA Manifest Configuration
    |--------------------------------------------------------------------------
    |  php artisan erag:update-manifest
    */

    'manifest' => [
        // Set per install in .env, then run php artisan erag:update-manifest
        'name' => env('PWA_NAME', env('APP_NAME', 'POS')),
        'short_name' => env('PWA_SHORT_NAME', env('PWA_NAME', env('APP_NAME', 'POS'))),
        'background_color' => env('PWA_THEME_COLOR', '#067647'),
        'display' => 'standalone',
        'description' => 'Point of Sale and Inventory Management System',
        'theme_color' => env('PWA_THEME_COLOR', '#067647'),
        'icons' => [
            [

                'src' => 'icon-192x192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
            [
                'src' => 'icon-512x512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Debug Configuration
    |--------------------------------------------------------------------------
    | Toggles the application's debug mode based on the environment variable
    */

    'debug' => env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Livewire Integration
    |--------------------------------------------------------------------------
    | Set to true if you're using Livewire in your application to enable
    | Livewire-specific PWA optimizations or features.
    */

    'livewire-app' => false,
];
