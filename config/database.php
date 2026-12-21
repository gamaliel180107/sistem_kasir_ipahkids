<?php
declare(strict_types=1);

return [
    'connection' => getenv('DB_CONNECTION') ?: 'mysql',

    'mysql' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_DATABASE') ?: 'ipah_kids_kasir',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],

    'sqlite' => [
        'database' => getenv('DB_SQLITE_PATH') ?: dirname(__DIR__) . '/storage/database.sqlite',
    ],
];
