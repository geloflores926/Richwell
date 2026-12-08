<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $host    = getenv('DB_HOST')    ?: '127.0.0.1';
            $port    = getenv('DB_PORT')    ?: '3306';
            $name    = getenv('DB_NAME')    ?: 'campus_bites';
            $user    = getenv('DB_USER')    ?: 'root';
            $pass    = getenv('DB_PASS')    ?: '';
            $charset = 'utf8mb4';

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}
