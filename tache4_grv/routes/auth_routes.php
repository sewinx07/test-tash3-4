<?php
declare(strict_types=1);

/**
 * Tache 4 — Routes d'authentification.
 * Fichier chargé automatiquement par index.php (routes/*.php).
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/AuthController.php';

switch ($action) {
    case 'grv_login':
        if (Security::isAuthenticated()) {
            header('Location: index.php?action=home');
            exit;
        }
        $pageTitle = 'Connexion — Hippocrates G.RV';
        require __DIR__ . '/../views/auth/login.php';
        $routeHandled = true;
        break;

    case 'grv_login_submit':
        AuthController::login();
        $routeHandled = true;
        break;

    case 'grv_logout':
        AuthController::logout();
        $routeHandled = true;
        break;
}
