<?php
namespace App;

class DB {
    private static $pdo = null;

    public static function getPath(): string {
        return __DIR__ . '/../data/database.sqlite';
    }

    public static function getConnection(): \PDO {
        if (self::$pdo === null) {
            $path = self::getPath();
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $needInit = !file_exists($path);
            $pdo = new \PDO('sqlite:' . $path);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }
}
