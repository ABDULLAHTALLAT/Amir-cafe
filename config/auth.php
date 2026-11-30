<?php

return [
    'defaults' => ['guard' => 'web', 'passwords' => 'users'],

    // Staff and customers sign in separately: a customer account never opens a staff screen.
    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
        'customer' => ['driver' => 'session', 'provider' => 'customers'],
    ],

    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => App\Models\User::class],
        'customers' => ['driver' => 'eloquent', 'model' => App\Models\Customer::class],
    ],

    'passwords' => [
        'users' => ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
    ],

    'password_timeout' => 10800,
];
