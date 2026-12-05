<?php
declare(strict_types=1);

/**
 * Tache 3 — Recherche des exercices d'activité (titre + type).
 */

mh_test('Recherche par titre : partielle et insensible à la casse', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId = mh_create_user($pdo, 'search_title');
        mh_insert_exercise($pdo, $userId, 'Marche rapide au parc', 'walking');
        mh_insert_exercise($pdo, $userId, 'Course matinale', 'running');

        $results = MentalHealthController::myExercises($userId, 'mArChE');

        mh_assert_count(1, $results, 'La recherche doit ignorer la casse et accepter un fragment.');
        mh_assert_same('Marche rapide au parc', $results[0]->getTitle());
    });
});

mh_test('Filtre par type d\'activité', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId = mh_create_user($pdo, 'search_type');
        mh_insert_exercise($pdo, $userId, 'Marche au parc', 'walking');
        mh_insert_exercise($pdo, $userId, 'Course matinale', 'running');
        mh_insert_exercise($pdo, $userId, 'Yoga du soir', 'yoga');

        $results = MentalHealthController::myExercises($userId, '', 'running');

        mh_assert_count(1, $results);
        mh_assert_same('running', $results[0]->getActivityType());
    });
});

mh_test('Recherche combinée : titre + type', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId = mh_create_user($pdo, 'search_combined');
        mh_insert_exercise($pdo, $userId, 'Marche au parc', 'walking');
        mh_insert_exercise($pdo, $userId, 'Course au parc', 'running');
        mh_insert_exercise($pdo, $userId, 'Yoga du soir', 'yoga');

        $results = MentalHealthController::myExercises($userId, 'parc', 'walking');

        mh_assert_count(1, $results);
        mh_assert_same('Marche au parc', $results[0]->getTitle());
    });
});

mh_test('Recherche vide : tous les exercices de l\'utilisateur', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId  = mh_create_user($pdo, 'search_empty');
        $otherId = mh_create_user($pdo, 'search_other');
        mh_insert_exercise($pdo, $userId, 'Marche au parc', 'walking');
        mh_insert_exercise($pdo, $userId, 'Course matinale', 'running');
        mh_insert_exercise($pdo, $userId, 'Yoga du soir', 'yoga');
        mh_insert_exercise($pdo, $otherId, 'Marche secrète', 'walking');

        $results = MentalHealthController::myExercises($userId);

        mh_assert_count(3, $results, 'La recherche vide ne doit pas mélanger les utilisateurs.');
        foreach ($results as $exercise) {
            mh_assert_same($userId, $exercise->getUserId(), 'Exercice appartenant à un autre utilisateur.');
        }
    });
});

mh_test('Recherche sans correspondance : liste vide et type invalide ignoré', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId = mh_create_user($pdo, 'search_none');
        mh_insert_exercise($pdo, $userId, 'Marche au parc', 'walking');

        mh_assert_count(0, MentalHealthController::myExercises($userId, 'introuvable'), 'Aucune correspondance attendue.');
        mh_assert_count(1, MentalHealthController::myExercises($userId, '', 'type_inexistant'), 'Un type inconnu doit être ignoré.');
    });
});

mh_test('Vue : message « Aucun résultat » lorsque la recherche est vide', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId = mh_create_user($pdo, 'search_view');

        $action          = 'mh_front_exercises';
        $pageTitle       = 'Mes exercices';
        $exercises       = MentalHealthController::myExercises($userId, 'introuvable');
        $errors          = [];
        $old             = [];
        $success         = '';
        $csrfToken       = 'test-token';
        $currentUsername = 'test';
        $currentRole     = 'user';
        $search          = 'introuvable';
        $typeFilter      = '';

        ob_start();
        require dirname(__DIR__) . '/views/mental_health/front_exercises.php';
        $html = (string)ob_get_clean();

        mh_assert_true(str_contains($html, 'Aucun résultat'), 'Le message « Aucun résultat » est absent de la vue.');
        mh_assert_true(str_contains($html, 'value="introuvable"'), 'La saisie de recherche doit être conservée.');
    });
});
