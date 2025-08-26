<?php
declare(strict_types=1);

class Database {
    private static string $host = "localhost";
    private static string $db   = "pqrs";
    private static string $user = "root";
    private static string $pass = "";
    private static ?PDO $conn = null;

    public static function connect(): PDO {
        if (self::$conn === null) {
            $dsn = "mysql:host=".self::$host.";dbname=".self::$db.";charset=utf8mb4";
            self::$conn = new PDO($dsn, self::$user, self::$pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        }
        return self::$conn;
    }
}
