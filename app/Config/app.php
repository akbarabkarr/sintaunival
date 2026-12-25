<?php

declare(strict_types=1);

return [
    'name' => (string) env('APP_NAME', 'SINTA WEB'),
    'institution' => (string) env('APP_INSTITUTION', 'Universitas Al-Khairiyah'),
    'env' => (string) env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'timezone' => (string) env('APP_TIMEZONE', 'Asia/Jakarta'),
    'locale' => 'id',

    'session' => [
        'name' => (string) env('SESSION_NAME', 'sinta_session'),
        'lifetime' => (int) env('SESSION_LIFETIME', 0),
        'idle_timeout' => (int) env('SESSION_IDLE_TIMEOUT', 7200),
        'regenerate_every' => (int) env('SESSION_REGENERATE_EVERY', 1800),
    ],

    'uploads' => [
        'max_size' => (int) env('UPLOAD_MAX_SIZE', 5 * 1024 * 1024),
        'allowed_extensions' => ['pdf', 'doc', 'docx'],
    ],

    'pagination' => [
        'per_page' => 15,
    ],
];
