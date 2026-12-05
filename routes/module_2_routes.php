<?php
declare(strict_types=1);

/**
 * MODULE 2 — Enregistrement des routes Activité physique & Programmes sportifs.
 * CORE : fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions préfixées par « mod2_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/ActivityController.php';

switch ($action) {
    /* ------------------ Séances (Front Office) ------------------ */
    case 'mod2_activity':
        Security::requireAuth();
        $pageTitle  = 'Activité physique — Hippocrates';
        $userId     = Security::currentUserId();
        $sessions   = ActivityController::mySessions($userId);
        $totals     = ActivityController::sessionTotals($userId);
        $weekly     = ActivityController::weeklyProgress($userId);
        $userWeight = ActivityController::userWeight($userId);
        $programs   = ActivityController::allPrograms($userId);
        require __DIR__ . '/../views/module_2/user_activity.php';
        $routeHandled = true;
        break;

    case 'mod2_session_create':
        ActivityController::createSession();
        break;

    case 'mod2_session_update':
        ActivityController::updateSession();
        break;

    case 'mod2_session_delete':
        ActivityController::deleteSession();
        break;

    /* ------------------ Programmes (Espace professionnel) ------------------ */
    case 'mod2_programs':
        Security::requireRole('professionnel');
        $pageTitle = 'Programmes sportifs — Hippocrates';
        $programs  = ActivityController::myPrograms(Security::currentUserId());
        $users     = ActivityController::allUsers();
        require __DIR__ . '/../views/module_2/pro_programs.php';
        $routeHandled = true;
        break;

    case 'mod2_program_create':
        ActivityController::createProgram();
        break;

    case 'mod2_program_update':
        ActivityController::updateProgram();
        break;

    case 'mod2_program_delete':
        ActivityController::deleteProgram();
        break;
}
