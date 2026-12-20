<?php

class Database
{
    public static function connection(): PDO
    {
        static $pdo = null;

        if (!$pdo instanceof PDO) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '5432';
            $name = getenv('DB_NAME') ?: 'presis6';
            $user = getenv('DB_USER') ?: 'postgres';
            $password = getenv('DB_PASSWORD');
            $password = $password === false ? 'admin123' : $password;

            $pdo = new PDO(
                "pgsql:host={$host};port={$port};dbname={$name}",
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }

        return $pdo;
    }
}
