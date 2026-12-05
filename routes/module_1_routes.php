<?php
declare(strict_types=1);

/**
 * MODULE 1 — Enregistrement des routes Utilisateurs & Sécurité.
 * CORE : fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions préfixées par « mod1_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/UserSecurityController.php';

switch ($action) {
    /* ------------------ Authentification ------------------ */
    case 'mod1_login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            UserSecurityController::login();
        }
        $pageTitle = 'Connexion — Hippocrates';
        $viewMode  = 'login';
        require __DIR__ . '/../views/module_1/auth_and_profile.php';
        $routeHandled = true;
        break;

    case 'mod1_register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            UserSecurityController::register();
        }
        $pageTitle = 'Inscription — Hippocrates';
        $viewMode  = 'register';
        require __DIR__ . '/../views/module_1/auth_and_profile.php';
        $routeHandled = true;
        break;

    case 'mod1_logout':
        UserSecurityController::logout();
        break;

    /* ------------------ Profil santé (Front Office) ------------------ */
    case 'mod1_profile':
        Security::requireAuth();
        $pageTitle  = 'Mon profil santé — Hippocrates';
        $viewMode   = 'profile';
        $profile    = UserSecurityController::findProfile(Security::currentUserId());
        $bmiSummary = UserSecurityController::bmiSummary($profile);
        require __DIR__ . '/../views/module_1/auth_and_profile.php';
        $routeHandled = true;
        break;

    case 'mod1_profile_save':
        UserSecurityController::saveProfile();
        break;

    case 'mod1_profile_delete':
        UserSecurityController::deleteProfile();
        break;

    /* ------------------ Utilisateurs (Back Office) ------------------ */
    case 'mod1_admin_users':
        Security::requireRole('admin');
        $pageTitle = 'Gestion des utilisateurs — Hippocrates';
        $users     = UserSecurityController::allUsers();
        $stats     = UserSecurityController::userStats();
        require __DIR__ . '/../views/module_1/admin_users.php';
        $routeHandled = true;
        break;

    case 'mod1_admin_users_create':
        UserSecurityController::createUser();
        break;

    case 'mod1_admin_users_update':
        UserSecurityController::updateUser();
        break;

    case 'mod1_admin_users_delete':
        UserSecurityController::deleteUser();
        break;
}
