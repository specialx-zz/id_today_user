<?php
declare(strict_types=1);

return [
    'host' => getenv('IDH_DB_HOST') ?: getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('IDH_DB_PORT') ?: getenv('DB_PORT') ?: 3306),
    'database' => getenv('IDH_DB_NAME') ?: getenv('DB_NAME') ?: 'id_today_surgery',
    'username' => getenv('IDH_DB_USER') ?: getenv('DB_USER') ?: 'root',
    'password' => getenv('IDH_DB_PASSWORD') ?: getenv('DB_PASSWORD') ?: '',
    'charset' => getenv('IDH_DB_CHARSET') ?: 'utf8mb4',
];
