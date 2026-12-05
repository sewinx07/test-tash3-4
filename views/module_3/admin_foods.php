<?php
declare(strict_types=1);

/**
 * MODULE 3 — Vue Back Office (style AdminLTE) : administration du catalogue
 * des aliments avec statistiques, création, mise à jour et suppression.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$foods   = $foods ?? [];
$errors  = $errors ?? [];
$old     = $old ?? [];
$success = $success ?? '';

$editing   = !empty($old['id']);
$createOld = $editing ? [] : $old;
$editOld   = $editing ? $old : [];

$foodCount = count($foods);
$sumCalories = 0.0;
$sumProteins = 0.0;
$sumCarbs    = 0.0;
$sumFats     = 0.0;
$maxCalories = 0.0;
foreach ($foods as $food) {
    /** @var FoodModel $food */
    $sumCalories += $food->getCaloriesPer100g();
    $sumProteins += $food->getProteins();
    $sumCarbs    += $food->getCarbs();
    $sumFats     += $food->getFats();
    $maxCalories  = max($maxCalories, $food->getCaloriesPer100g());
}
$avgCalories = $foodCount > 0 ? round($sumCalories / $foodCount, 1) : 0.0;
$avgProteins = $foodCount > 0 ? round($sumProteins / $foodCount, 1) : 0.0;
$avgCarbs    = $foodCount > 0 ? round($sumCarbs / $foodCount, 1) : 0.0;
$avgFats     = $foodCount > 0 ? round($sumFats / $foodCount, 1) : 0.0;

ob_start();
?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Erreurs :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="stat-card petrol">
        <div class="stat-label">Aliments</div>
        <div class="stat-value"><?= h($foodCount) ?></div>
        <span class="stat-icon" aria-hidden="true">&#127858;</span>
    </div>
    <div class="stat-card">
        <div class="stat-label">Calories moyennes</div>
        <div class="stat-value"><?= h(number_format($avgCalories, 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128293;</span>
        <span class="muted">kcal / 100 g</span>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Protéines moyennes</div>
        <div class="stat-value"><?= h(number_format($avgProteins, 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128296;</span>
        <span class="muted">g / 100 g</span>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Record calorique</div>
        <div class="stat-value"><?= h(number_format($maxCalories, 1)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128200;</span>
        <span class="muted">kcal / 100 g</span>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h2>Créer un aliment</h2><span class="badge">Back Office</span></div>
        <form id="foodCreateForm" class="js-food-form" method="post" action="index.php?action=mod3_food_create" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="create_name">Nom de l'aliment</label>
                    <input type="text" id="create_name" name="name" maxlength="150"
                           value="<?= h($createOld['name'] ?? '') ?>" required>
                    <span class="field-error" id="create-name-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="create_calories">Calories / 100 g</label>
                        <input type="number" id="create_calories" name="calories_per_100g" min="0" step="0.01"
                               value="<?= h($createOld['calories_per_100g'] ?? '') ?>" required>
                        <span class="field-error" id="create-calories-error"></span>
                    </div>
                    <div class="field">
                        <label for="create_proteins">Protéines (g)</label>
                        <input type="number" id="create_proteins" name="proteins" min="0" step="0.01"
                               value="<?= h($createOld['proteins'] ?? '0') ?>" required>
                        <span class="field-error" id="create-proteins-error"></span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="create_carbs">Glucides (g)</label>
                        <input type="number" id="create_carbs" name="carbs" min="0" step="0.01"
                               value="<?= h($createOld['carbs'] ?? '0') ?>" required>
                        <span class="field-error" id="create-carbs-error"></span>
                    </div>
                    <div class="field">
                        <label for="create_fats">Lipides (g)</label>
                        <input type="number" id="create_fats" name="fats" min="0" step="0.01"
                               value="<?= h($createOld['fats'] ?? '0') ?>" required>
                        <span class="field-error" id="create-fats-error"></span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Créer l'aliment</button>
            </div>
        </form>
    </div>

    <div class="card" id="editFoodCard" <?= $editing ? '' : 'style="display:none;"' ?>>
        <div class="card-header">
            <h2>Modifier l'aliment</h2>
            <button type="button" class="btn btn-sm btn-outline" id="cancelEditFood">Annuler</button>
        </div>
        <form id="foodEditForm" class="js-food-form" method="post" action="index.php?action=mod3_food_update" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" id="edit_food_id" value="<?= h($editOld['id'] ?? '') ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="edit_name">Nom de l'aliment</label>
                    <input type="text" id="edit_name" name="name" maxlength="150"
                           value="<?= h($editOld['name'] ?? '') ?>" required>
                    <span class="field-error" id="edit-name-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="edit_calories">Calories / 100 g</label>
                        <input type="number" id="edit_calories" name="calories_per_100g" min="0" step="0.01"
                               value="<?= h($editOld['calories_per_100g'] ?? '') ?>" required>
                        <span class="field-error" id="edit-calories-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_proteins">Protéines (g)</label>
                        <input type="number" id="edit_proteins" name="proteins" min="0" step="0.01"
                               value="<?= h($editOld['proteins'] ?? '') ?>" required>
                        <span class="field-error" id="edit-proteins-error"></span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="edit_carbs">Glucides (g)</label>
                        <input type="number" id="edit_carbs" name="carbs" min="0" step="0.01"
                               value="<?= h($editOld['carbs'] ?? '') ?>" required>
                        <span class="field-error" id="edit-carbs-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_fats">Lipides (g)</label>
                        <input type="number" id="edit_fats" name="fats" min="0" step="0.01"
                               value="<?= h($editOld['fats'] ?? '') ?>" required>
                        <span class="field-error" id="edit-fats-error"></span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Catalogue des aliments</h2><span class="badge"><?= h($foodCount) ?> aliment(s)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Aliment</th>
                    <th class="number">Calories / 100 g</th>
                    <th class="number">Protéines</th>
                    <th class="number">Glucides</th>
                    <th class="number">Lipides</th>
                    <th>Créé le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($foods === []): ?>
                    <tr><td colspan="8" class="empty-state">Aucun aliment dans le catalogue. Créez-en un pour alimenter le suivi nutritionnel.</td></tr>
                <?php else: ?>
                    <?php foreach ($foods as $food): ?>
                        <?php /** @var FoodModel $food */ ?>
                        <tr>
                            <td>#<?= h($food->getId()) ?></td>
                            <td><strong><?= h($food->getName()) ?></strong></td>
                            <td class="number"><?= h(number_format($food->getCaloriesPer100g(), 2)) ?></td>
                            <td class="number"><?= h(number_format($food->getProteins(), 2)) ?> g</td>
                            <td class="number"><?= h(number_format($food->getCarbs(), 2)) ?> g</td>
                            <td class="number"><?= h(number_format($food->getFats(), 2)) ?> g</td>
                            <td><?= h($food->getCreatedAt() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <button type="button"
                                            class="btn btn-sm btn-outline js-edit-food"
                                            data-id="<?= h($food->getId()) ?>"
                                            data-name="<?= h($food->getName()) ?>"
                                            data-calories="<?= h($food->getCaloriesPer100g()) ?>"
                                            data-proteins="<?= h($food->getProteins()) ?>"
                                            data-carbs="<?= h($food->getCarbs()) ?>"
                                            data-fats="<?= h($food->getFats()) ?>">Modifier</button>
                                    <form class="inline-form js-delete-food" method="post" action="index.php?action=mod3_food_delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($food->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                        <span class="field-error" id="delete-<?= h($food->getId()) ?>-error"></span>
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

<div class="alert alert-info">
    Les valeurs sont exprimées pour 100 g d'aliment. Les repas déjà enregistrés recalculent automatiquement
    leurs calories et macronutriments à partir de ces données.
</div>

<script>
    (function () {
        function setError(id, message) {
            var el = document.getElementById(id);
            if (el) el.textContent = message;
            return message === '';
        }

        function validateFoodForm(form, prefix) {
            var ok = true;
            var name = form.elements['name'].value.trim();
            if (!setError(prefix + '-name-error', name.length < 2 || name.length > 150 ? 'Nom entre 2 et 150 caractères.' : '')) ok = false;

            var fields = [
                ['calories_per_100g', 'calories'],
                ['proteins', 'proteins'],
                ['carbs', 'carbs'],
                ['fats', 'fats']
            ];
            for (var i = 0; i < fields.length; i++) {
                var raw = form.elements[fields[i][0]].value.trim();
                var value = Number(raw);
                var message = raw === '' || isNaN(value) || value < 0 ? 'Saisissez un nombre positif ou nul.' : '';
                if (!setError(prefix + '-' + fields[i][1] + '-error', message)) ok = false;
            }
            return ok;
        }

        var createForm = document.getElementById('foodCreateForm');
        if (createForm) {
            createForm.addEventListener('submit', function (event) {
                if (!validateFoodForm(createForm, 'create')) event.preventDefault();
            });
        }

        var editForm = document.getElementById('foodEditForm');
        if (editForm) {
            editForm.addEventListener('submit', function (event) {
                if (!validateFoodForm(editForm, 'edit')) event.preventDefault();
            });
        }

        var editCard = document.getElementById('editFoodCard');
        var editButtons = document.querySelectorAll('.js-edit-food');
        for (var i = 0; i < editButtons.length; i++) {
            editButtons[i].addEventListener('click', function () {
                if (!editForm) return;
                var button = this;
                editForm.elements['id'].value = button.dataset.id;
                editForm.elements['name'].value = button.dataset.name;
                editForm.elements['calories_per_100g'].value = button.dataset.calories;
                editForm.elements['proteins'].value = button.dataset.proteins;
                editForm.elements['carbs'].value = button.dataset.carbs;
                editForm.elements['fats'].value = button.dataset.fats;
                setError('edit-name-error', '');
                setError('edit-calories-error', '');
                setError('edit-proteins-error', '');
                setError('edit-carbs-error', '');
                setError('edit-fats-error', '');
                if (editCard) {
                    editCard.style.display = '';
                    editCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }

        var cancelEdit = document.getElementById('cancelEditFood');
        if (cancelEdit) {
            cancelEdit.addEventListener('click', function () {
                if (editCard) editCard.style.display = 'none';
            });
        }

        var deleteForms = document.querySelectorAll('.js-delete-food');
        for (var j = 0; j < deleteForms.length; j++) {
            deleteForms[j].addEventListener('submit', function (event) {
                var form = this;
                var id = form.elements['id'].value.trim();
                var errorId = 'delete-' + id + '-error';
                if (!/^\d+$/.test(id) || parseInt(id, 10) <= 0) {
                    setError(errorId, 'Aliment invalide.');
                    event.preventDefault();
                    return;
                }
                if (!window.confirm('Supprimer définitivement cet aliment ?')) {
                    setError(errorId, 'Suppression annulée.');
                    event.preventDefault();
                }
            });
        }
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
