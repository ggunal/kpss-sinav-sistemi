<?php
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'name' => getenv('DB_NAME') ?: 'kpss',
        'user' => getenv('DB_USER') ?: 'kpss',
        'pass' => getenv('DB_PASS') ?: 'kpss',
    ],
];
