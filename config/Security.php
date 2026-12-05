<?php
declare(strict_types=1);

/**
 * Hippocrates — Shared security core (committed once on main, never edited by members).
 *
 * Centralises every static guard and CSRF helper so that no module controller
 * ever has to include another member's file. Module 1's UserSecurityController
 * extends this class, which keeps requireAuth(), requireRole() and the CSRF
 * helpers directly available on the authentication controller as required.
 */
class Security
{
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: index.php?action=mod1_login');
            exit;
        }
    }

    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    public static function hasAnyRole(string ...$roles): bool
    {
        return self::isAuthenticated() && in_array($_SESSION['role'] ?? null, $roles, true);
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            self::forbidden();
        }
    }

    public static function requireAnyRole(string ...$roles): void
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'] ?? null, $roles, true)) {
            self::forbidden();
        }
    }

    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /** Returns an escaped hidden input ready to be printed inside every POST form. */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::getCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function currentUserId(): int
    {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    private static function forbidden(): void
    {
        http_response_code(403);
        die('Access denied: you do not have the required permissions.');
    }
}
