<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'guard' => 'admin', // default guard for admin
        'passwords' => 'admins',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    */
    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],

        'guru' => [
            'driver' => 'session',
            'provider' => 'gurus',
        ],

        'murid' => [
            'driver' => 'session',
            'provider' => 'murid',
        ],

        'api-admin' => [
            'driver' => 'sanctum',
            'provider' => 'admins',
        ],

        'api-guru' => [
            'driver' => 'sanctum',
            'provider' => 'gurus',
        ],

        'api-murid' => [
            'driver' => 'sanctum',
            'provider' => 'murid',
        ],

        // Fallback guards point to active Admin provider (legacy users table removed)
        'web' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],

        'api' => [
            'driver' => 'sanctum',
            'provider' => 'admins',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    */
    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],

        'gurus' => [
            'driver' => 'eloquent',
            'model' => App\Models\Guru::class,
        ],

        'murid' => [
            'driver' => 'eloquent',
            'model' => App\Models\Murid::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */
    'passwords' => [],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */
    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
