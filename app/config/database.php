<?php
require_once __DIR__ . '/config.php';
class Database {
    private static $pdo = null;
    public static function getConnection(): PDO {
        if (!self::$pdo) {
            $config = require __DIR__ . '/config.php';
            $host = $config['DB_HOST'];
            $dbname = $config['DB_NAME'];
            $username = $config['DB_USER'];
            $password = $config['DB_PASS'];
            $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $username, $password);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        }
        return self::$pdo;
    }
}
?>