<?php

return [

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],

        'vendor' => [
            'driver' => 'session',
            'provider' => 'vendors',
        ],

        'vendor_employee' => [
            'driver' => 'session',
            'provider' => 'vendor_employees',
        ],

        'api' => [
            'driver' => 'passport',
            'provider' => 'users',
        ],

        'customer' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'delivery_men' => [
            'driver' => 'session',
            'provider' => 'delivery_men',
        ],

        // 🟢 Custom guard para VENDOR API TOKEN (rápido)
        'vendor-token' => [
            'driver' => 'vendor-token', // Este driver lo implementas tú (custom guard)
            'provider' => 'vendors',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],

        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],

        'vendors' => [
            'driver' => 'eloquent',
            'model' => App\Models\Vendor::class,
        ],

        'vendor_employees' => [
            'driver' => 'eloquent',
            'model' => App\Models\VendorEmployee::class,
        ],

        'delivery_men' => [
            'driver' => 'database',
            'table' => 'delivery_men',
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
        'admins' => [
            'provider' => 'admins',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
        'vendor_employees' => [
            'provider' => 'vendor_employees',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
        'vendors' => [
            'provider' => 'vendors',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
        'delivery_men' => [
            'provider' => 'delivery_men',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];