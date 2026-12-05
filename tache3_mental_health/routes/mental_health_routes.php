<?php
declare(strict_types=1);

/**
 * Tache 3 — Routes du module Santé mentale.
 * Préfixe réservé : « mh_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/MentalHealthController.php';

switch ($action) {
    /* ---------------- Front Office : données de l'utilisateur connecté ---------------- */
    case 'mh_front':
        Security::requireAuth();
        $pageTitle = 'Mon journal d\'humeur — Hippocrates';
        $moods     = MentalHealthController::myMoodEntries(Security::currentUserId());
        require __DIR__ . '/../views/mental_health/front_moods.php';
        $routeHandled = true;
        break;

    case 'mh_front_exercises':
        Security::requireAuth();
        $pageTitle  = 'Mes exercices d\'activité — Hippocrates';
        $search     = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $typeFilter = isset($_GET['type']) && is_string($_GET['type']) ? trim($_GET['type']) : '';
        $exercises  = MentalHealthController::myExercises(Security::currentUserId(), $search, $typeFilter);
        require __DIR__ . '/../views/mental_health/front_exercises.php';
        $routeHandled = true;
        break;

    /* ---------------- Rappels in-app (JSON, utilisateur connecté) ---------------- */
    case 'mh_reminders_due':
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        if (!Security::isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'unauthenticated'], JSON_UNESCAPED_UNICODE);
            $routeHandled = true;
            break;
        }
        echo json_encode([
            'ok'             => true,
            'generated_at'   => date(DateTimeInterface::ATOM),
            'timezone'       => date_default_timezone_get(),
            'window_minutes' => (int)mh_env('REMINDER_WINDOW_MINUTES', '15'),
            'items'          => MentalHealthController::dueReminders(Security::currentUserId()),
        ], JSON_UNESCAPED_UNICODE);
        $routeHandled = true;
        break;

    case 'mh_reminder_state':
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'method_not_allowed'], JSON_UNESCAPED_UNICODE);
            $routeHandled = true;
            break;
        }
        if (!Security::isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'unauthenticated'], JSON_UNESCAPED_UNICODE);
            $routeHandled = true;
            break;
        }
        if (!Security::verifyCsrfToken(isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'invalid_csrf'], JSON_UNESCAPED_UNICODE);
            $routeHandled = true;
            break;
        }

        $result = MentalHealthController::acknowledgeReminder(
            Security::currentUserId(),
            (int)($_POST['id'] ?? 0),
            isset($_POST['action']) ? (string)$_POST['action'] : '',
            (int)($_POST['minutes'] ?? 0)
        );
        if (!$result['ok']) {
            http_response_code(($result['error'] ?? '') === 'not_found' ? 404 : 422);
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        $routeHandled = true;
        break;

    case 'mh_mood_create':
        MentalHealthController::createMood(false);
        $routeHandled = true;
        break;

    case 'mh_mood_update':
        MentalHealthController::updateMood(false);
        $routeHandled = true;
        break;

    case 'mh_mood_delete':
        MentalHealthController::deleteMood(false);
        $routeHandled = true;
        break;

    case 'mh_exercise_create':
        MentalHealthController::createExercise(false);
        $routeHandled = true;
        break;

    case 'mh_exercise_update':
        MentalHealthController::updateExercise(false);
        $routeHandled = true;
        break;

    case 'mh_exercise_delete':
        MentalHealthController::deleteExercise(false);
        $routeHandled = true;
        break;

    /* ---------------- Back Office : toutes les données (admin) ---------------- */
    case 'mh_admin':
        Security::requireRole('admin');
        $pageTitle = 'Journal d\'humeur — Administration';
        $moods     = MentalHealthController::allMoodEntries();
        $users     = MentalHealthController::allUsers();
        require __DIR__ . '/../views/mental_health/admin_moods.php';
        $routeHandled = true;
        break;

    case 'mh_admin_exercises':
        Security::requireRole('admin');
        $pageTitle = 'Exercices d\'activité — Administration';
        $exercises = MentalHealthController::allExercises();
        $users     = MentalHealthController::allUsers();
        require __DIR__ . '/../views/mental_health/admin_exercises.php';
        $routeHandled = true;
        break;

    case 'mh_admin_mood_create':
        MentalHealthController::createMood(true);
        $routeHandled = true;
        break;

    case 'mh_admin_mood_update':
        MentalHealthController::updateMood(true);
        $routeHandled = true;
        break;

    case 'mh_admin_mood_delete':
        MentalHealthController::deleteMood(true);
        $routeHandled = true;
        break;

    case 'mh_admin_exercise_create':
        MentalHealthController::createExercise(true);
        $routeHandled = true;
        break;

    case 'mh_admin_exercise_update':
        MentalHealthController::updateExercise(true);
        $routeHandled = true;
        break;

    case 'mh_admin_exercise_delete':
        MentalHealthController::deleteExercise(true);
        $routeHandled = true;
        break;
}
