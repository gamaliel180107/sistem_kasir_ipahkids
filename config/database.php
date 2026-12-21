<?php
declare(strict_types=1);

$demo = getenv('IPAH_QRIS_DEMO') === '1';
$sqliteDemo = $demo && getenv('IPAH_DEMO_MYSQL') !== '1';

return [
    // Mode QRIS simulasi memakai database SQLite terpisah.
    'connection' => $sqliteDemo ? 'sqlite' : (getenv('DB_CONNECTION') ?: 'mysql'),

    'mysql' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_DATABASE') ?: 'ipah_kids_kasir',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],

    'sqlite' => [
        'database' => $sqliteDemo ? dirname(__DIR__) . '/storage/qris-demo.sqlite' : (getenv('DB_SQLITE_PATH') ?: dirname(__DIR__) . '/storage/database.sqlite'),
    ],
];
