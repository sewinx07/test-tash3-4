<?php
declare(strict_types=1);

/**
 * MODULE 1 — Gestion des utilisateurs & sécurité.
 * Hérite de Security : requireAuth(), requireRole() et les helpers CSRF
 * restent disponibles directement sur le contrôleur d'authentification.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/HealthProfileModel.php';

final class UserSecurityController extends Security
{
    /* ================================================================
       Helpers privés (flash messages, redirections, CSRF)
       ================================================================ */

    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old'] = $old;
        self::redirect($action);
    }

    private static function succeed(string $action, string $message): void
    {
        $_SESSION['hippocrates_success'] = $message;
        self::redirect($action);
    }

    private static function requireCsrf(): void
    {
        if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    private static function dashboardFor(string $role): string
    {
        return match ($role) {
            'admin'         => 'mod1_admin_users',
            'professionnel' => 'mod4_manage',
            default         => 'mod1_profile',
        };
    }

    /* ================================================================
       Authentification
       ================================================================ */

    public static function register(): void
    {
        self::requireCsrf();

        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');
        $errors   = [];

        if ($username === '' || mb_strlen($username) < 3 || mb_strlen($username) > 30 || !preg_match('/^[A-Za-z0-9_]+$/', $username)) {
            $errors[] = 'Le nom d\'utilisateur doit contenir 3 à 30 caractères alphanumériques ou tirets bas.';
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (mb_strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.';
        }
        if ($password !== $confirm) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }

        $pdo = Database::getConnexion();

        if ($errors === []) {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $check->execute([':u' => $username, ':e' => $email]);
            if ($check->fetch() !== false) {
                $errors[] = 'Ce nom d\'utilisateur ou cette adresse e-mail est déjà utilisé.';
            }
        }

        if ($errors !== []) {
            self::failWith('mod1_register', $errors, ['username' => $username, 'email' => $email]);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, :r, :s)');
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':p' => $hash,
            ':r' => 'user',
            ':s' => 'active',
        ]);
        $id = (int)$pdo->lastInsertId();

        session_regenerate_id(true);
        $_SESSION['user_id']   = $id;
        $_SESSION['username']  = $username;
        $_SESSION['role']      = 'user';
        $_SESSION['last_activity'] = time();

        self::succeed('mod1_profile', 'Bienvenue sur Hippocrates, ' . $username . ' !');
    }

    public static function login(): void
    {
        self::requireCsrf();

        $login    = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $errors   = [];

        if ($login === '' || $password === '') {
            $errors[] = 'Veuillez saisir votre identifiant et votre mot de passe.';
        }

        if ($errors !== []) {
            self::failWith('mod1_login', $errors, ['login' => $login]);
        }

        // Règle métier avancée : limitation temporaire après 5 tentatives échouées.
        $attemptKey = mb_strtolower($login);
        $attempts   = $_SESSION['hippocrates_login_attempts'][$attemptKey] ?? ['count' => 0, 'locked_until' => 0];
        if ((int)$attempts['locked_until'] > time()) {
            $remaining = (int)$attempts['locked_until'] - time();
            self::failWith('mod1_login', [
                'Trop de tentatives de connexion échouées. Réessayez dans ' . $remaining . ' seconde(s).',
            ], ['login' => $login]);
        }

        $pdo  = Database::getConnexion();
        // Deux marqueurs distincts : PDO en mode natif interdit leur réutilisation.
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :login_email OR username = :login_username LIMIT 1');
        $stmt->execute([':login_email' => $login, ':login_username' => $login]);
        $row = $stmt->fetch();

        if ($row === false || !password_verify($password, (string)$row['password'])) {
            $count = (int)$attempts['count'] + 1;
            $lockedUntil = $count >= 5 ? time() + 300 : 0;
            $_SESSION['hippocrates_login_attempts'][$attemptKey] = [
                'count'        => $count >= 5 ? 0 : $count,
                'locked_until' => $lockedUntil,
            ];
            $msg = $lockedUntil > 0
                ? 'Trop de tentatives échouées. Compte temporairement verrouillé pendant 5 minutes.'
                : 'Identifiant ou mot de passe incorrect.';
            self::failWith('mod1_login', [$msg], ['login' => $login]);
        }
        if (($row['status'] ?? '') !== 'active') {
            self::failWith('mod1_login', ['Ce compte est bloqué. Contactez l\'administrateur.']);
        }

        unset($_SESSION['hippocrates_login_attempts'][$attemptKey]);
        session_regenerate_id(true);
        $_SESSION['user_id']       = (int)$row['id'];
        $_SESSION['username']      = (string)$row['username'];
        $_SESSION['role']          = (string)$row['role'];
        $_SESSION['last_activity'] = time();

        self::succeed(self::dashboardFor((string)$row['role']), 'Connexion réussie.');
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

        header('Location: index.php?action=mod1_login');
        exit;
    }

    /* ================================================================
       Requêtes de lecture pour les vues
       ================================================================ */

    public static function findProfile(int $userId): ?HealthProfileModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM health_profiles WHERE user_id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : HealthProfileModel::fromArray($row);
    }

    /** @return array<int, UserModel> */
    public static function allUsers(): array
    {
        $stmt = Database::getConnexion()->query(
            'SELECT u.*, hp.age AS profile_age, hp.weight AS profile_weight, hp.height AS profile_height
             FROM users u
             LEFT JOIN health_profiles hp ON hp.user_id = u.id
             ORDER BY u.id ASC'
        );
        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return $users;
    }

    /**
     * Règle métier avancée : calcul de l'IMC, catégorie OMS et conseil santé.
     * @return array{bmi:?float, category:string, badge:string, advice:string}
     */
    public static function bmiSummary(?HealthProfileModel $profile): array
    {
        if ($profile === null || $profile->getWeight() === null || $profile->getHeight() === null || $profile->getHeight() <= 0) {
            return [
                'bmi'      => null,
                'category' => 'Non calculé',
                'badge'    => 'badge',
                'advice'   => 'Renseignez votre poids et votre taille pour calculer votre IMC.',
            ];
        }
        $meters = $profile->getHeight() / 100;
        $bmi = round($profile->getWeight() / ($meters * $meters), 1);

        if ($bmi < 18.5) {
            return [
                'bmi'      => $bmi,
                'category' => 'Insuffisance pondérale',
                'badge'    => 'badge pending',
                'advice'   => 'Privilégiez un apport nutritionnel suffisant et un suivi personnalisé.',
            ];
        }
        if ($bmi < 25.0) {
            return [
                'bmi'      => $bmi,
                'category' => 'Corpulence normale',
                'badge'    => 'badge confirmed',
                'advice'   => 'Maintenez votre équilibre entre activité physique régulière et alimentation variée.',
            ];
        }
        if ($bmi < 30.0) {
            return [
                'bmi'      => $bmi,
                'category' => 'Surpoids',
                'badge'    => 'badge pending',
                'advice'   => 'Un programme sportif progressif et un suivi nutritionnel peuvent vous aider.',
            ];
        }
        return [
            'bmi'      => $bmi,
            'category' => 'Obésité',
            'badge'    => 'badge cancelled',
            'advice'   => 'Nous vous recommandons de consulter un professionnel de santé pour un accompagnement adapté.',
        ];
    }

    /** @return array{total:int, active:int, admins:int, professionals:int} */
    public static function userStats(): array
    {
        $stmt = Database::getConnexion()->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins,
                SUM(CASE WHEN role = 'professionnel' THEN 1 ELSE 0 END) AS professionals
             FROM users"
        );
        $row = $stmt->fetch() ?: [];
        return [
            'total'         => (int)($row['total'] ?? 0),
            'active'        => (int)($row['active'] ?? 0),
            'admins'        => (int)($row['admins'] ?? 0),
            'professionals' => (int)($row['professionals'] ?? 0),
        ];
    }

    /* ================================================================
       CRUD — Profil santé (Front Office)
       ================================================================ */

    public static function saveProfile(): void
    {
        self::requireAuth();
        self::requireCsrf();

        $age    = trim((string)($_POST['age'] ?? ''));
        $weight = trim((string)($_POST['weight'] ?? ''));
        $height = trim((string)($_POST['height'] ?? ''));
        $notes  = trim((string)($_POST['medical_notes'] ?? ''));
        $errors = [];

        if ($age === '' && $weight === '' && $height === '' && $notes === '') {
            $errors[] = 'Veuillez renseigner au moins une information avant d\'enregistrer votre profil.';
        }
        if ($age !== '' && (!ctype_digit($age) || (int)$age < 1 || (int)$age > 120)) {
            $errors[] = 'L\'âge doit être un entier compris entre 1 et 120.';
        }
        if ($weight !== '' && (!is_numeric($weight) || (float)$weight < 20 || (float)$weight > 400)) {
            $errors[] = 'Le poids doit être compris entre 20 et 400 kg.';
        }
        if ($height !== '' && (!is_numeric($height) || (float)$height < 80 || (float)$height > 250)) {
            $errors[] = 'La taille doit être comprise entre 80 et 250 cm.';
        }
        if (mb_strlen($notes) > 1000) {
            $errors[] = 'Les notes médicales ne peuvent pas dépasser 1000 caractères.';
        }
        if ($errors !== []) {
            self::failWith('mod1_profile', $errors, ['age' => $age, 'weight' => $weight, 'height' => $height, 'medical_notes' => $notes]);
        }

        $pdo = Database::getConnexion();
        $stmt = $pdo->prepare(
            'INSERT INTO health_profiles (user_id, age, weight, height, medical_notes)
             VALUES (:uid, :age, :weight, :height, :notes)
             ON DUPLICATE KEY UPDATE age = VALUES(age), weight = VALUES(weight),
                                     height = VALUES(height), medical_notes = VALUES(notes)'
        );
        $stmt->execute([
            ':uid'    => self::currentUserId(),
            ':age'    => $age === '' ? null : (int)$age,
            ':weight' => $weight === '' ? null : (float)$weight,
            ':height' => $height === '' ? null : (float)$height,
            ':notes'  => $notes === '' ? null : $notes,
        ]);

        self::succeed('mod1_profile', 'Profil santé enregistré avec succès.');
    }

    public static function deleteProfile(): void
    {
        self::requireAuth();
        self::requireCsrf();

        $stmt = Database::getConnexion()->prepare('DELETE FROM health_profiles WHERE user_id = :uid');
        $stmt->execute([':uid' => self::currentUserId()]);

        self::succeed('mod1_profile', 'Profil santé supprimé.');
    }

    /* ================================================================
       CRUD — Utilisateurs (Back Office, réservé aux administrateurs)
       ================================================================ */

    public static function createUser(): void
    {
        self::requireRole('admin');
        self::requireCsrf();

        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = (string)($_POST['role'] ?? 'user');
        $status   = (string)($_POST['status'] ?? 'active');
        $old      = ['username' => $username, 'email' => $email, 'role' => $role, 'status' => $status];
        $errors   = [];

        if (mb_strlen($username) < 3 || mb_strlen($username) > 30 || !preg_match('/^[A-Za-z0-9_]+$/', $username)) {
            $errors[] = 'Nom d\'utilisateur invalide (3-30 caractères alphanumériques).';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (mb_strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Mot de passe trop faible (8 caractères, majuscule, minuscule, chiffre).';
        }
        if (!in_array($role, ['user', 'professionnel', 'admin'], true)) {
            $errors[] = 'Rôle invalide.';
        }
        if (!in_array($status, ['active', 'blocked'], true)) {
            $errors[] = 'Statut invalide.';
        }

        $pdo = Database::getConnexion();
        if ($errors === []) {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $check->execute([':u' => $username, ':e' => $email]);
            if ($check->fetch() !== false) {
                $errors[] = 'Nom d\'utilisateur ou e-mail déjà existant.';
            }
        }
        if ($errors !== []) {
            self::failWith('mod1_admin_users', $errors, $old);
        }

        $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, :r, :s)');
        $stmt->execute([
            ':u' => $username,
            ':e' => $email,
            ':p' => password_hash($password, PASSWORD_DEFAULT),
            ':r' => $role,
            ':s' => $status,
        ]);

        self::succeed('mod1_admin_users', 'Utilisateur créé avec succès.');
    }

    public static function updateUser(): void
    {
        self::requireRole('admin');
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $role   = (string)($_POST['role'] ?? '');
        $status = (string)($_POST['status'] ?? '');
        $errors = [];

        if ($id <= 0) {
            $errors[] = 'Identifiant utilisateur invalide.';
        }
        if ($id === self::currentUserId()) {
            $errors[] = 'Vous ne pouvez pas modifier votre propre rôle ou statut depuis cette liste.';
        }
        if (!in_array($role, ['user', 'professionnel', 'admin'], true)) {
            $errors[] = 'Rôle invalide.';
        }
        if (!in_array($status, ['active', 'blocked'], true)) {
            $errors[] = 'Statut invalide.';
        }

        $pdo = Database::getConnexion();
        if ($errors === []) {
            $targetStmt = $pdo->prepare('SELECT role, status FROM users WHERE id = :id LIMIT 1');
            $targetStmt->execute([':id' => $id]);
            $target = $targetStmt->fetch();
            if ($target === false) {
                $errors[] = 'Utilisateur introuvable.';
            } elseif (($target['role'] ?? '') === 'admin' && ($target['status'] ?? '') === 'active'
                && ($role !== 'admin' || $status !== 'active')) {
                $activeAdmins = (int)$pdo->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'"
                )->fetchColumn();
                if ($activeAdmins <= 1) {
                    $errors[] = 'Impossible de bloquer ou rétrograder le dernier administrateur actif.';
                }
            }
        }
        if ($errors !== []) {
            self::failWith('mod1_admin_users', $errors);
        }

        $stmt = $pdo->prepare('UPDATE users SET role = :r, status = :s WHERE id = :id');
        $stmt->execute([':r' => $role, ':s' => $status, ':id' => $id]);

        self::succeed('mod1_admin_users', 'Utilisateur mis à jour.');
    }

    public static function deleteUser(): void
    {
        self::requireRole('admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0 || $id === self::currentUserId()) {
            self::failWith('mod1_admin_users', ['Suppression impossible : identifiant invalide ou compte connecté.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::succeed('mod1_admin_users', 'Utilisateur supprimé.');
    }
}
