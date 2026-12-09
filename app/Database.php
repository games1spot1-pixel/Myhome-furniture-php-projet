<?php
// app/Database.php -- connexion PDO UNIQUE (Singleton, cours v1)
class Database
{
    private static $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                Config::dsn(),
                Config::DB_USER,
                Config::DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreurs -> exceptions (try/catch)
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch() donne des tableaux associatifs
                ]
            );
        }
        return self::$pdo;
    }
}
