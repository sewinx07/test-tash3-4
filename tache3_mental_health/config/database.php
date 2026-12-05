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
            $dsn = 'mysql:host=localhost;dbname=mental_health_db;charset=utf8mb4';

            self::$pdo = new PDO($dsn, 'root', '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }
}
