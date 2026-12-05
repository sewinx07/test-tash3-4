<?php
declare(strict_types=1);

/**
 * MODULE 3 — Vue Front Office : suivi quotidien des repas (style Medilab).
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$meals   = $meals ?? [];
$foods   = $foods ?? [];
$totals  = $totals ?? ['calories' => 0.0, 'proteins' => 0.0, 'carbs' => 0.0, 'fats' => 0.0, 'count' => 0];
$today   = $today ?? date('Y-m-d');
$errors  = $errors ?? [];
$old     = $old ?? [];
$success = $success ?? '';

$editing   = !empty($old['id']);
$createOld = $editing ? [] : $old;
$editOld   = $editing ? $old : [];

$mealTypes = [
    'breakfast' => 'Petit-déjeuner',
    'lunch'     => 'Déjeuner',
    'dinner'    => 'Dîner',
    'snack'     => 'Collation',
];

$calorieTarget = 2000.0;
$proteinTarget = 120.0;
$carbsTarget   = 250.0;
$fatsTarget    = 70.0;
$caloriePct = min(100.0, (float)$totals['calories'] / $calorieTarget * 100);
$proteinPct = min(100.0, (float)$totals['proteins'] / $proteinTarget * 100);
$carbsPct   = min(100.0, (float)$totals['carbs'] / $carbsTarget * 100);
$fatsPct    = min(100.0, (float)$totals['fats'] / $fatsTarget * 100);

ob_start();
?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card-header">
    <div>
        <h1>Mon suivi nutritionnel</h1>
        <p class="muted">Bilan de la journée du <?= h($today) ?> &middot; calories et macronutriments calculés automatiquement.</p>
    </div>
    <span class="badge"><?= h($totals['count']) ?> repas enregistré(s)</span>
</div>

<div class="grid grid-4">
    <div class="stat-card petrol">
        <div class="stat-label">Calories</div>
        <div class="stat-value"><?= h(number_format((float)$totals['calories'], 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128293;</span>
        <span class="muted">kcal</span>
    </div>
    <div class="stat-card">
        <div class="stat-label">Protéines</div>
        <div class="stat-value"><?= h(number_format((float)$totals['proteins'], 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128296;</span>
        <span class="muted">g</span>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Glucides</div>
        <div class="stat-value"><?= h(number_format((float)$totals['carbs'], 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#127835;</span>
        <span class="muted">g</span>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Lipides</div>
        <div class="stat-value"><?= h(number_format((float)$totals['fats'], 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#129730;</span>
        <span class="muted">g</span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Objectifs indicatifs</h2>
        <span class="badge">Repères généraux</span>
    </div>
    <div class="grid grid-2">
        <div>
            <p class="muted">Calories &middot; <?= h(number_format((float)$totals['calories'], 1)) ?> / <?= h($calorieTarget) ?> kcal</p>
            <div class="progress-track"><div class="progress-fill" style="width: <?= h(round($caloriePct, 1)) ?>%;"></div></div>
        </div>
        <div>
            <p class="muted">Protéines &middot; <?= h(number_format((float)$totals['proteins'], 1)) ?> / <?= h($proteinTarget) ?> g</p>
            <div class="progress-track"><div class="progress-fill" style="width: <?= h(round($proteinPct, 1)) ?>%;"></div></div>
        </div>
        <div>
            <p class="muted">Glucides &middot; <?= h(number_format((float)$totals['carbs'], 1)) ?> / <?= h($carbsTarget) ?> g</p>
            <div class="progress-track"><div class="progress-fill" style="width: <?= h(round($carbsPct, 1)) ?>%;"></div></div>
        </div>
        <div>
            <p class="muted">Lipides &middot; <?= h(number_format((float)$totals['fats'], 1)) ?> / <?= h($fatsTarget) ?> g</p>
            <div class="progress-track"><div class="progress-fill" style="width: <?= h(round($fatsPct, 1)) ?>%;"></div></div>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Ajouter un repas</h2>
            <span class="badge">Front Office</span>
        </div>
        <form id="mealCreateForm" class="js-meal-form" method="post" action="index.php?action=mod3_meal_create" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="form-grid">
                <div class="form-row">
                    <div class="field">
                        <label for="create_meal_date">Date du repas</label>
                        <input type="date" id="create_meal_date" name="meal_date" value="<?= h($createOld['meal_date'] ?? $today) ?>" required>
                        <span class="field-error" id="create-date-error"></span>
                    </div>
                    <div class="field">
                        <label for="create_meal_type">Type de repas</label>
                        <select id="create_meal_type" name="meal_type" required>
                            <option value="">— Choisir —</option>
                            <?php foreach ($mealTypes as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= ($createOld['meal_type'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="create-type-error"></span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="create_food_id">Aliment</label>
                        <select id="create_food_id" name="food_id" required>
                            <option value="">— Choisir un aliment —</option>
                            <?php foreach ($foods as $food): ?>
                                <?php /** @var FoodModel $food */ ?>
                                <option value="<?= h($food->getId()) ?>" <?= (int)($createOld['food_id'] ?? 0) === $food->getId() ? 'selected' : '' ?>>
                                    <?= h($food->getName()) ?> &middot; <?= h($food->getCaloriesPer100g()) ?> kcal/100g
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="create-food-error"></span>
                    </div>
                    <div class="field">
                        <label for="create_quantity">Quantité (grammes)</label>
                        <input type="number" id="create_quantity" name="quantity" min="1" max="2000" step="0.01"
                               value="<?= h($createOld['quantity'] ?? '100') ?>" required>
                        <span class="field-error" id="create-quantity-error"></span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter le repas</button>
            </div>
        </form>
    </div>

    <div class="card" id="editMealCard" <?= $editing ? '' : 'style="display:none;"' ?>>
        <div class="card-header">
            <h2>Modifier le repas</h2>
            <button type="button" class="btn btn-sm btn-outline" id="cancelEditMeal">Annuler</button>
        </div>
        <form id="mealEditForm" class="js-meal-form" method="post" action="index.php?action=mod3_meal_update" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" id="edit_id" value="<?= h($editOld['id'] ?? '') ?>">
            <div class="form-grid">
                <div class="form-row">
                    <div class="field">
                        <label for="edit_meal_date">Date du repas</label>
                        <input type="date" id="edit_meal_date" name="meal_date" value="<?= h($editOld['meal_date'] ?? '') ?>" required>
                        <span class="field-error" id="edit-date-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_meal_type">Type de repas</label>
                        <select id="edit_meal_type" name="meal_type" required>
                            <option value="">— Choisir —</option>
                            <?php foreach ($mealTypes as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= ($editOld['meal_type'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="edit-type-error"></span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="edit_food_id">Aliment</label>
                        <select id="edit_food_id" name="food_id" required>
                            <option value="">— Choisir un aliment —</option>
                            <?php foreach ($foods as $food): ?>
                                <?php /** @var FoodModel $food */ ?>
                                <option value="<?= h($food->getId()) ?>" <?= (int)($editOld['food_id'] ?? 0) === $food->getId() ? 'selected' : '' ?>>
                                    <?= h($food->getName()) ?> &middot; <?= h($food->getCaloriesPer100g()) ?> kcal/100g
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="edit-food-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_quantity">Quantité (grammes)</label>
                        <input type="number" id="edit_quantity" name="quantity" min="1" max="2000" step="0.01"
                               value="<?= h($editOld['quantity'] ?? '') ?>" required>
                        <span class="field-error" id="edit-quantity-error"></span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Repas enregistrés</h2>
        <span class="badge"><?= h(count($meals)) ?> au total</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Aliment</th>
                    <th>Quantité</th>
                    <th class="number">Calories</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($meals === []): ?>
                    <tr><td colspan="6" class="empty-state">Aucun repas enregistré pour le moment. Utilisez le formulaire ci-dessus pour commencer votre suivi.</td></tr>
                <?php else: ?>
                    <?php foreach ($meals as $meal): ?>
                        <?php /** @var MealModel $meal */ ?>
                        <?php $ratio = $meal->getQuantity() / 100; ?>
                        <tr>
                            <td><?= h($meal->getMealDate()) ?></td>
                            <td><span class="badge"><?= h($mealTypes[$meal->getMealType()] ?? $meal->getMealType()) ?></span></td>
                            <td>
                                <strong><?= h($meal->getFoodName()) ?></strong>
                                <br><span class="muted">
                                    P <?= h(number_format($meal->getProteinsPer100g() * $ratio, 1)) ?> g &middot;
                                    G <?= h(number_format($meal->getCarbsPer100g() * $ratio, 1)) ?> g &middot;
                                    L <?= h(number_format($meal->getFatsPer100g() * $ratio, 1)) ?> g
                                </span>
                            </td>
                            <td><?= h(number_format($meal->getQuantity(), 2)) ?> g</td>
                            <td class="number"><strong><?= h(number_format($meal->getCalculatedCalories(), 1)) ?></strong> kcal</td>
                            <td>
                                <div class="actions">
                                    <button type="button"
                                            class="btn btn-sm btn-outline js-edit-meal"
                                            data-id="<?= h($meal->getId()) ?>"
                                            data-date="<?= h($meal->getMealDate()) ?>"
                                            data-type="<?= h($meal->getMealType()) ?>"
                                            data-food="<?= h($meal->getFoodId()) ?>"
                                            data-quantity="<?= h($meal->getQuantity()) ?>">Modifier</button>
                                    <form class="inline-form js-delete-meal" method="post" action="index.php?action=mod3_meal_delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($meal->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                        <span class="field-error" id="delete-<?= h($meal->getId()) ?>-error"></span>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (function () {
        function setError(id, message) {
            var el = document.getElementById(id);
            if (el) el.textContent = message;
            return message === '';
        }

        function validateMealForm(form, prefix) {
            var ok = true;
            var date = form.elements['meal_date'].value.trim();
            var type = form.elements['meal_type'].value;
            var food = form.elements['food_id'].value;
            var quantity = form.elements['quantity'].value.trim();
            var dateOk = /^\d{4}-\d{2}-\d{2}$/.test(date);
            if (dateOk) {
                var parts = date.split('-');
                var year = parseInt(parts[0], 10);
                var month = parseInt(parts[1], 10);
                var day = parseInt(parts[2], 10);
                var parsed = new Date(year, month - 1, day);
                dateOk = parsed.getFullYear() === year && parsed.getMonth() === month - 1 && parsed.getDate() === day;
            }
            var qty = Number(quantity);

            if (!setError(prefix + '-date-error', dateOk ? '' : 'Choisissez une date valide.')) ok = false;
            if (!setError(prefix + '-type-error', type === '' ? 'Choisissez un type de repas.' : '')) ok = false;
            if (!setError(prefix + '-food-error', parseInt(food, 10) > 0 ? '' : 'Choisissez un aliment.')) ok = false;
            if (!setError(prefix + '-quantity-error', quantity === '' || isNaN(qty) || qty < 1 || qty > 2000 ? 'Quantité entre 1 et 2000 grammes.' : '')) ok = false;
            return ok;
        }

        var createForm = document.getElementById('mealCreateForm');
        if (createForm) {
            createForm.addEventListener('submit', function (event) {
                if (!validateMealForm(createForm, 'create')) event.preventDefault();
            });
        }

        var editForm = document.getElementById('mealEditForm');
        if (editForm) {
            editForm.addEventListener('submit', function (event) {
                if (!validateMealForm(editForm, 'edit')) event.preventDefault();
            });
        }

        var editCard = document.getElementById('editMealCard');
        var editButtons = document.querySelectorAll('.js-edit-meal');
        for (var i = 0; i < editButtons.length; i++) {
            editButtons[i].addEventListener('click', function () {
                if (!editForm) return;
                var button = this;
                editForm.elements['id'].value = button.dataset.id;
                editForm.elements['meal_date'].value = button.dataset.date;
                editForm.elements['meal_type'].value = button.dataset.type;
                editForm.elements['food_id'].value = button.dataset.food;
                editForm.elements['quantity'].value = button.dataset.quantity;
                setError('edit-date-error', '');
                setError('edit-type-error', '');
                setError('edit-food-error', '');
                setError('edit-quantity-error', '');
                if (editCard) {
                    editCard.style.display = '';
                    editCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }

        var cancelEdit = document.getElementById('cancelEditMeal');
        if (cancelEdit) {
            cancelEdit.addEventListener('click', function () {
                if (editCard) editCard.style.display = 'none';
            });
        }

        var deleteForms = document.querySelectorAll('.js-delete-meal');
        for (var j = 0; j < deleteForms.length; j++) {
            deleteForms[j].addEventListener('submit', function (event) {
                var form = this;
                var id = form.elements['id'].value.trim();
                var errorId = 'delete-' + id + '-error';
                if (!/^\d+$/.test(id) || parseInt(id, 10) <= 0) {
                    setError(errorId, 'Repas invalide.');
                    event.preventDefault();
                    return;
                }
                if (!window.confirm('Supprimer définitivement ce repas ?')) {
                    setError(errorId, 'Suppression annulée.');
                    event.preventDefault();
                }
            });
        }
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
