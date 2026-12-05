<?php
declare(strict_types=1);

// =====================================================================
// Hippocrates — Contrôleur frontal unique (CORE partagé).
// Les membres n'éditent JAMAIS ce fichier : les routeurs sont chargés
// automatiquement depuis routes/*.php.
// =====================================================================

// 1. Session sécurisée — options AVANT session_start().
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

// 2. Expiration après 30 minutes d'inactivité.
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. En-têtes de sécurité HTTP.
//    'unsafe-inline' est autorisé pour <script> afin d'exécuter la validation
//    JavaScript locale des formulaires dans les vues (choix pédagogique).
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'");

// 4. Dépendances du core et variables partagées par toutes les vues.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/Security.php';

$csrfToken       = Security::getCsrfToken();
$currentUsername = (string)($_SESSION['username'] ?? '');
$currentRole     = (string)($_SESSION['role'] ?? '');
$userId          = Security::currentUserId();
$pageTitle       = 'Hippocrates';

// Messages flash : extraits une seule fois puis effacés de la session.
$errors   = $_SESSION['hippocrates_errors'] ?? [];
$old      = $_SESSION['hippocrates_old'] ?? [];
$success  = $_SESSION['hippocrates_success'] ?? '';
unset($_SESSION['hippocrates_errors'], $_SESSION['hippocrates_old'], $_SESSION['hippocrates_success']);
if (!is_array($errors)) {
    $errors = [];
}
if (!is_array($old)) {
    $old = [];
}
$routeHandled = false;

$action = $_GET['action'] ?? 'home';
if (!is_string($action)) {
    $action = 'home';
}

// 5. Redirection centrale selon le rôle.
if ($action === 'home') {
    if (Security::isAuthenticated()) {
        $destination = match ($currentRole) {
            'admin'         => 'mod1_admin_users',
            'professionnel' => 'mod4_manage',
            default         => 'mod1_profile',
        };
    } else {
        $destination = 'mod1_login';
    }
    header('Location: index.php?action=' . $destination);
    exit;
}

// 6. Auto-chargement dynamique des routeurs — aucun membre ne touche index.php.
foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
    if ($routeHandled) {
        break;
    }
}

// 7. Aucun routeur n'a reconnu l'action : page 404.
if (!$routeHandled) {
    http_response_code(404);
    $pageTitle = 'Page introuvable — Hippocrates';
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="views/layouts/hippocrates.css">
    </head>
    <body class="front">
        <main class="shell">
            <section class="card text-center" style="max-width:560px;margin:70px auto;">
                <div class="icon-badge" aria-hidden="true">?</div>
                <h1>Page introuvable</h1>
                <p class="muted">La ressource demandée n'existe pas. Revenez à l'accueil Hippocrates.</p>
                <a class="btn btn-primary" href="index.php">Retour à l'accueil</a>
            </section>
        </main>
    </body>
    </html>
    <?php
}
