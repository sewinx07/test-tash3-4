<?php
declare(strict_types=1);

/**
 * MODULE 6 — Enregistrement des routes Bien-être mental & Relaxation.
 * CORE : fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions préfixées par « mod6_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/MentalHealthController.php';

switch ($action) {
    /* ------------------ Front Office : humeur & relaxation ------------------ */
    case 'mod6_mental':
        Security::requireAuth();
        $pageTitle = 'Bien-être mental — Hippocrates';
        $moods     = MentalHealthController::myMoodEntries(Security::currentUserId());
        $exercises = MentalHealthController::allExercises();
        $stats     = MentalHealthController::moodStats(Security::currentUserId());
        require __DIR__ . '/../views/module_6/user_mental.php';
        $routeHandled = true;
        break;

    case 'mod6_mood_create':
        MentalHealthController::createMood();
        break;

    case 'mod6_mood_update':
        MentalHealthController::updateMood();
        break;

    case 'mod6_mood_delete':
        MentalHealthController::deleteMood();
        break;

    /* ------------------ Back Office : exercices de relaxation ------------------ */
    case 'mod6_exercises':
        Security::requireRole('admin');
        $pageTitle = 'Exercices de relaxation — Hippocrates';
        $exercises = MentalHealthController::allExercises();
        require __DIR__ . '/../views/module_6/admin_exercises.php';
        $routeHandled = true;
        break;

    case 'mod6_exercise_create':
        MentalHealthController::createExercise();
        break;

    case 'mod6_exercise_update':
        MentalHealthController::updateExercise();
        break;

    case 'mod6_exercise_delete':
        MentalHealthController::deleteExercise();
        break;
}
