<?php
declare(strict_types=1);

/**
 * Tache 3 — Connexion PDO unique à la base `mental_health_db`.
 * Toutes les requêtes de l'application passent par ce singleton.
 */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    private function __clone(): void
    {
    }

    public function __wakeup(): void
    {
        throw new RuntimeException('Un singleton ne peut pas être désérialisé.');
    }

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $host = getenv('DB_HOST') ?: 'localhost';
            $port = getenv('DB_PORT') ?: '3306';
            $name = getenv('DB_NAME') ?: 'mental_health_db';
            $user = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
            $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }
}
