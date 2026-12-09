<?php
// config/config.php -- les parametres de connexion, en UN seul endroit (cours : classe Config)
class Config
{
    const DB_HOST = '127.0.0.1';
    const DB_PORT = '3308'; // <-- port MySQL/WAMP de CETTE machine (3306 sur un WAMP classique)
    const DB_NAME = 'myhome';
    const DB_USER = 'root';
    const DB_PASS = '';

    public static function dsn(): string
    {
        return 'mysql:host=' . self::DB_HOST . ';port=' . self::DB_PORT
             . ';dbname=' . self::DB_NAME . ';charset=utf8mb4';
    }
}
