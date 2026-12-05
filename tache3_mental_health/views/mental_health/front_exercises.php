<?php
declare(strict_types=1);

/**
 * Tache 3 — Front Office : CRUD des exercices d'activité de l'utilisateur connecté.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$exercises = $exercises ?? [];
$errors    = $errors ?? [];
$old       = $old ?? [];
$success   = $success ?? '';

$typeLabels = MentalHealthController::activityTypes();

$search     = trim((string)($search ?? ''));
$typeFilter = (string)($typeFilter ?? '');
if (!array_key_exists($typeFilter, $typeLabels)) {
    $typeFilter = '';
}
$hasFilters = $search !== '' || $typeFilter !== '';

$editId  = (int)($_GET['edit'] ?? ($old['id'] ?? 0));
$editing = null;
if ($editId > 0) {
    foreach ($exercises as $candidate) {
        if ($candidate->getId() === $editId) {
            $editing = $candidate;
            break;
        }
    }
}
$isEditing  = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'mh_exercise_update' : 'mh_exercise_create';

$titleValue    = $old['title'] ?? ($editing !== null ? $editing->getTitle() : '');
$typeValue     = $old['activity_type'] ?? ($editing !== null ? $editing->getActivityType() : 'walking');
$durationValue = $old['duration'] ?? ($editing !== null ? (string)$editing->getDuration() : '30');
$scheduledValue = $old['scheduled_at'] ?? ($editing !== null && $editing->getScheduledAt() !== null
    ? str_replace(' ', 'T', substr($editing->getScheduledAt(), 0, 16))
    : '');

$totalDuration = 0;
$typeTotals    = array_fill_keys(array_keys($typeLabels), 0);
foreach ($exercises as $exercise) {
    $totalDuration += $exercise->getDuration();
    if (isset($typeTotals[$exercise->getActivityType()])) {
        $typeTotals[$exercise->getActivityType()]++;
    }
}
$mainType      = '—';
$mainTypeCount = 0;
foreach ($typeTotals as $type => $count) {
    if ($count > $mainTypeCount) {
        $mainTypeCount = $count;
        $mainType      = $typeLabels[$type];
    }
}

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
        <h1>Mes exercices d'activité</h1>
        <p class="muted">Enregistrez les activités pratiquées, leur type et leur durée.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=mh_front">Mon journal d'humeur</a>
</div>

<div class="grid grid-4">
    <div class="stat-card petrol">
        <div class="stat-label">Exercices</div>
        <div class="stat-value"><?= h(count($exercises)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#127939;</span>
    </div>
    <div class="stat-card">
        <div class="stat-label">Durée totale</div>
        <div class="stat-value"><?= h($totalDuration) ?> min</div>
        <span class="muted">Toutes activités confondues.</span>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Type principal</div>
        <div class="stat-value" style="font-size:1.25rem;"><?= h($mainType) ?></div>
        <span class="muted"><?= h($mainTypeCount) ?> exercice(s)</span>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Durée maximale</div>
        <div class="stat-value">600 min</div>
        <span class="muted">Contrôle serveur.</span>
    </div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $isEditing ? 'Modifier l\'exercice' : 'Nouvel exercice' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=mh_front_exercises">Nouvel exercice</a>
            <?php else: ?>
                <span class="badge">Durée positive</span>
            <?php endif; ?>
        </div>
        <form id="exerciseForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= h($editId) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="title">Titre de l'exercice</label>
                    <input type="text" id="title" name="title" maxlength="150" value="<?= h($titleValue) ?>" required placeholder="Ex. : marche rapide au parc">
                    <span class="hint">Entre 3 et 150 caractères.</span>
                    <span class="field-error" id="exercise-title-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="activity_type">Type d'activité</label>
                        <select id="activity_type" name="activity_type">
                            <?php foreach ($typeLabels as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= (string)$typeValue === (string)$value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="exercise-type-error"></span>
                    </div>
                    <div class="field">
                        <label for="duration">Durée (minutes)</label>
                        <input type="number" id="duration" name="duration" min="1" max="600" step="1" value="<?= h($durationValue) ?>" required>
                        <span class="field-error" id="exercise-duration-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="scheduled_at">Date/heure planifiée <span class="muted">(facultatif)</span></label>
                    <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="<?= h($scheduledValue) ?>">
                    <span class="hint">Un rappel s'affichera 15 minutes avant, puis restera visible si l'échéance est dépassée.</span>
                    <span class="field-error" id="exercise-scheduled-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Ajouter l\'exercice' ?></button>
                    <?php if ($isEditing): ?>
                        <a class="btn btn-outline" href="index.php?action=mh_front_exercises">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Types disponibles</h2><span class="badge">Liste fermée</span></div>
        <div class="grid grid-2">
            <?php foreach ($typeLabels as $type => $label): ?>
                <div style="border:1px solid var(--border);border-radius:8px;padding:10px 12px;">
                    <strong><?= h($label) ?></strong>
                    <div class="muted" style="font-size:.85rem;"><?= h($type) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="alert alert-info" style="margin-top:14px;">
            Le type est validé côté serveur : toute valeur hors de cette liste est refusée.
        </div>
    </div>
</div>

<div class="card search-card" style="margin-top:20px;">
    <form class="search-form" method="get" action="index.php" role="search" aria-label="Rechercher dans mes exercices">
        <input type="hidden" name="action" value="mh_front_exercises">
        <div class="field">
            <label for="exercise-search">Rechercher par titre</label>
            <input type="search" id="exercise-search" name="q" maxlength="150" value="<?= h($search) ?>" placeholder="Ex. : marche, yoga…">
        </div>
        <div class="field">
            <label for="exercise-type-filter">Type d'activité</label>
            <select id="exercise-type-filter" name="type">
                <option value="">Tous les types</option>
                <?php foreach ($typeLabels as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= $typeFilter === (string)$value ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="btn-row search-actions">
            <button type="submit" class="btn btn-primary">Rechercher</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-outline" href="index.php?action=mh_front_exercises">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h2>Mes exercices enregistrés</h2>
        <span class="badge"><?= h(count($exercises)) ?> résultat(s)</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Utilisateur</th><th>Titre</th><th>Type</th><th>Durée</th><th>Planifié le</th><th>Créé le</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($exercises === []): ?>
                    <tr>
                        <td colspan="8" class="text-center muted">
                            <?php if ($hasFilters): ?>
                                <strong>Aucun résultat</strong> pour cette recherche. Modifiez le titre ou le type d'activité.
                            <?php else: ?>
                                Aucun exercice enregistré. Utilisez le formulaire ci-dessus.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($exercises as $exercise): ?>
                        <tr>
                            <td>#<?= h($exercise->getId()) ?></td>
                            <td><strong><?= h($exercise->getUserName()) ?></strong></td>
                            <td><?= h($exercise->getTitle()) ?></td>
                            <td><span class="badge"><?= h($typeLabels[$exercise->getActivityType()] ?? $exercise->getActivityType()) ?></span></td>
                            <td><?= h($exercise->getDuration()) ?> min</td>
                            <td><?= h($exercise->getScheduledAt() !== null ? str_replace('T', ' ', $exercise->getScheduledAt()) : '—') ?></td>
                            <td><?= h($exercise->getCreatedAt() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mh_front_exercises&amp;edit=<?= h($exercise->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mh_exercise_delete" data-validate="delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($exercise->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                        <span class="field-error"></span>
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
        var form = document.getElementById('exerciseForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var title    = form.elements['title'].value.trim();
            var type     = form.elements['activity_type'].value;
            var duration = form.elements['duration'].value.trim();
            var scheduled = form.elements['scheduled_at'] ? form.elements['scheduled_at'].value.trim() : '';
            var allowed  = <?= json_encode(array_keys($typeLabels), JSON_UNESCAPED_UNICODE) ?>;
            setError('exercise-title-error', title.length < 3 || title.length > 150 ? 'Le titre doit contenir entre 3 et 150 caractères.' : '');
            setError('exercise-type-error', allowed.indexOf(type) === -1 ? 'Choisissez un type valide.' : '');
            setError('exercise-duration-error', !/^\d+$/.test(duration) || Number(duration) < 1 || Number(duration) > 600 ? 'La durée doit être un entier entre 1 et 600 minutes.' : '');
            setError('exercise-scheduled-error', scheduled !== '' && Number.isNaN(new Date(scheduled).getTime()) ? 'La date/heure planifiée est invalide.' : '');
            if (!ok) event.preventDefault();
        });
    })();

    (function () {
        var forms = document.querySelectorAll('form[data-validate="delete"]');
        Array.prototype.forEach.call(forms, function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.elements['id'] ? form.elements['id'].value.trim() : '';
                var errorEl = form.querySelector('.field-error');
                if (!/^\d+$/.test(id) || Number(id) <= 0) {
                    if (errorEl) errorEl.textContent = 'Identifiant invalide.';
                    event.preventDefault();
                    return;
                }
                if (!window.confirm('Supprimer définitivement cet exercice ?')) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_user.php';
