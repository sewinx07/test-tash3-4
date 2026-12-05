<?php
declare(strict_types=1);

/**
 * Tache 3 — Connexion PDO unique à la base `mental_health_db`.
 * Toutes les requêtes de l'application passent par ce singleton.
 */
require_once __DIR__ . '/env.php';

final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public function __wakeup()
    {
        throw new RuntimeException('Un singleton ne peut pas être désérialisé.');
    }

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $host = mh_env('DB_HOST', 'localhost');
            $port = mh_env('DB_PORT', '3306');
            $name = mh_env('DB_NAME', 'mental_health_db');
            $user = mh_env('DB_USER', 'root');
            $pass = mh_env('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

            self::$pdo = new PDO($dsn, (string)$user, (string)$pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }

    /** Utilisé par les tests pour repartir d'une connexion propre. */
    public static function reset(): void
    {
        self::$pdo = null;
    }
}
