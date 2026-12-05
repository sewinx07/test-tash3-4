<?php
declare(strict_types=1);

/**
 * Tache 3 — Routes d'authentification.
 * Fichier chargé automatiquement par index.php (routes/*.php).
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/AuthController.php';

switch ($action) {
    case 'mh_login':
        if (Security::isAuthenticated()) {
            header('Location: index.php?action=home');
            exit;
        }
        $pageTitle = 'Connexion — Hippocrates Santé mentale';
        require __DIR__ . '/../views/auth/login.php';
        $routeHandled = true;
        break;

    case 'mh_login_submit':
        AuthController::login();
        $routeHandled = true;
        break;

    case 'mh_logout':
        AuthController::logout();
        $routeHandled = true;
        break;
}
