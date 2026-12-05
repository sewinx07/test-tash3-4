<?php
declare(strict_types=1);

/**
 * Tache 3 — Amorçage du lanceur de tests autonome.
 *
 * Le projet n'utilise volontairement ni Composer ni PHPUnit : ce fichier
 * fournit une poignée d'assertions et un utilitaire de transaction pour des
 * tests d'intégration directement branchés sur la base `mental_health_db`.
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/Security.php';
require_once dirname(__DIR__) . '/controllers/MentalHealthController.php';
require_once dirname(__DIR__) . '/services/NotificationService.php';

/** @var array<string, callable> $GLOBALS['mh_tests'] */
$GLOBALS['mh_tests'] = [];

function mh_test(string $name, callable $callback): void
{
    $GLOBALS['mh_tests'][$name] = $callback;
}

function mh_assert_true(bool $condition, string $message = 'Condition attendue vraie.'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function mh_assert_same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $detail = $message !== '' ? $message . ' ' : '';
        throw new RuntimeException($detail . 'Attendu : ' . var_export($expected, true)
            . ' — obtenu : ' . var_export($actual, true));
    }
}

/** @param array<int, mixed> $items */
function mh_assert_count(int $expected, array $items, string $message = ''): void
{
    if (count($items) !== $expected) {
        throw new RuntimeException(($message !== '' ? $message . ' ' : '')
            . 'Attendu ' . $expected . ' élément(s), obtenu ' . count($items) . '.');
    }
}

function mh_pdo(): PDO
{
    return Database::getConnexion();
}

/**
 * Exécute un scénario dans une transaction puis annule systématiquement les
 * écritures : la base de démonstration n'est jamais modifiée durablement.
 */
function mh_with_transaction(callable $callback): void
{
    $pdo = mh_pdo();
    $pdo->beginTransaction();
    try {
        $callback($pdo);
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

function mh_create_user(PDO $pdo, string $prefix = 'test', string $phone = '+21620009999'): int
{
    $suffix = bin2hex(random_bytes(4));
    $stmt   = $pdo->prepare(
        'INSERT INTO users (username, email, phone, password, role, status)
         VALUES (:username, :email, :phone, :password, \'user\', \'active\')'
    );
    $stmt->execute([
        ':username' => $prefix . '_' . $suffix,
        ':email'    => $prefix . '_' . $suffix . '@tests.local',
        ':phone'    => $phone,
        ':password' => password_hash('Tests2026!', PASSWORD_DEFAULT),
    ]);

    return (int)$pdo->lastInsertId();
}

function mh_insert_exercise(PDO $pdo, int $userId, string $title, string $type, int $duration = 30, ?string $scheduledAt = null): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_exercises (user_id, title, activity_type, duration, scheduled_at)
         VALUES (:uid, :title, :type, :duration, :scheduled_at)'
    );
    $stmt->execute([
        ':uid'          => $userId,
        ':title'        => $title,
        ':type'         => $type,
        ':duration'     => $duration,
        ':scheduled_at' => $scheduledAt,
    ]);

    return (int)$pdo->lastInsertId();
}
