<?php

return [
    'owner' => [
        'name' => env('SEED_OWNER_NAME', 'Hendra Pratama'),
        'username' => env('SEED_OWNER_USERNAME', 'owner'),
        'password' => env('SEED_OWNER_PASSWORD', 'GantiPasswordAwal!123'),
        'phone' => env('SEED_OWNER_PHONE', '0812-8801-1001'),
    ],

    'kasir' => [
        'name' => env('SEED_KASIR_NAME', 'Rina Kusuma'),
        'username' => env('SEED_KASIR_USERNAME', 'kasir1'),
        'password' => env('SEED_KASIR_PASSWORD', 'kasir123'),
        'phone' => env('SEED_KASIR_PHONE', '0813-7740-2002'),
    ],
];
