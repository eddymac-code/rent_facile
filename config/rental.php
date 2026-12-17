<?php

declare(strict_types=1);

return [
    // ISO 4217 code used when formatting money in the UI. Amounts are stored in minor units (cents).
    'currency' => env('RENTAL_CURRENCY', 'USD'),

    'seed_owner' => [
        'name' => env('SEED_OWNER_NAME', 'Owner'),
        'email' => env('SEED_OWNER_EMAIL'),
        'password' => env('SEED_OWNER_PASSWORD'),
    ],
];
