<?php
declare(strict_types=1);

function forjaDatabase(string $database = ''): PDO
{
    static $connections = [];
    $database = $database ?: (getenv('DB_DATABASE') ?: 'forja_hosting');
    if (isset($connections[$database])) {
        return $connections[$database];
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: 'mariadb',
        getenv('DB_PORT') ?: '3306',
        $database
    );

    $connections[$database] = new PDO(
        $dsn,
        getenv('DB_USERNAME') ?: 'forja_app',
        getenv('DB_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $connections[$database];
}

function forjaRootDatabase(): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: 'mariadb',
        getenv('DB_PORT') ?: '3306'
    );
    $connection = new PDO(
        $dsn,
        'root',
        getenv('DB_ROOT_PASSWORD') ?: '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $connection;
}
