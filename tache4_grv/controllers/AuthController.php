<?php
declare(strict_types=1);

/**
 * Tache 4 — Authentification minimale (connexion / déconnexion).
 * L'inscription n'est pas incluse : les comptes de démonstration sont fournis
 * par `database.sql`, ce qui garde le périmètre centré sur le module G.RV.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';

final class AuthController
{
    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function failWith(array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect('grv_login');
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    public static function login(): void
    {
        self::requireCsrf();

        $login    = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            self::failWith(['Veuillez saisir votre identifiant et votre mot de passe.'], ['login' => $login]);
        }

        $pdo  = Database::getConnexion();
        // Deux marqueurs distincts : PDO en mode natif interdit leur réutilisation.
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :login_email OR username = :login_username LIMIT 1');
        $stmt->execute([':login_email' => $login, ':login_username' => $login]);
        $row = $stmt->fetch();

        if ($row === false || !password_verify($password, (string)$row['password'])) {
            self::failWith(['Identifiant ou mot de passe incorrect.'], ['login' => $login]);
        }
        if (($row['status'] ?? '') !== 'active') {
            self::failWith(['Ce compte est bloqué. Contactez l\'administrateur.'], ['login' => $login]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id']       = (int)$row['id'];
        $_SESSION['username']      = (string)$row['username'];
        $_SESSION['role']          = (string)$row['role'];
        $_SESSION['last_activity'] = time();

        $destination = ($row['role'] ?? '') === 'admin' ? 'grv_admin' : 'grv_front';
        $_SESSION['hippocrates_success'] = 'Connexion réussie.';
        self::redirect($destination);
    }

    public static function logout(): void
    {
        self::requireCsrf();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        self::redirect('grv_login');
    }
}
