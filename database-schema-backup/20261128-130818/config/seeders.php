<?php

return [
    // Isi password ini di file .env lokal. Jangan commit .env ke Git.
    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Admin Mind Map BK'),
        'username' => env('SEED_ADMIN_USERNAME', 'admin'),
        'email' => env('SEED_ADMIN_EMAIL', 'admin@mindmap-bk.test'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

    'dummy_password' => env('SEED_DUMMY_PASSWORD'),
];
