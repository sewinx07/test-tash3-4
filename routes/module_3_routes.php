<?php
declare(strict_types=1);

/**
 * MODULE 3 — Enregistrement des routes Nutrition & Catalogue des aliments.
 * CORE : fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions préfixées par « mod3_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/NutritionController.php';

switch ($action) {
    /* ------------------ Repas quotidiens (Front Office) ------------------ */
    case 'mod3_nutrition':
        Security::requireAuth();
        $pageTitle = 'Nutrition — Hippocrates';
        $today     = date('Y-m-d');
        $userId    = Security::currentUserId();
        $meals     = NutritionController::myMeals($userId);
        $foods     = NutritionController::allFoods();
        $totals    = NutritionController::dailyTotals($userId, $today);
        $targets   = NutritionController::personalizedTargets($userId, $today);
        require __DIR__ . '/../views/module_3/user_nutrition.php';
        $routeHandled = true;
        break;

    case 'mod3_meal_create':
        NutritionController::createMeal();
        break;

    case 'mod3_meal_update':
        NutritionController::updateMeal();
        break;

    case 'mod3_meal_delete':
        NutritionController::deleteMeal();
        break;

    /* ------------------ Catalogue des aliments (Back Office) ------------------ */
    case 'mod3_foods':
        Security::requireRole('admin');
        $pageTitle = 'Catalogue des aliments — Hippocrates';
        $foods     = NutritionController::allFoods();
        require __DIR__ . '/../views/module_3/admin_foods.php';
        $routeHandled = true;
        break;

    case 'mod3_food_create':
        NutritionController::createFood();
        break;

    case 'mod3_food_update':
        NutritionController::updateFood();
        break;

    case 'mod3_food_delete':
        NutritionController::deleteFood();
        break;
}
