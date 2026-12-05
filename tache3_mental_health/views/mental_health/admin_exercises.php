<?php
declare(strict_types=1);

/**
 * Tache 3 — Back Office : CRUD de tous les exercices d'activité.
 * L'administrateur choisit l'utilisateur concerné dans le formulaire.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$exercises = $exercises ?? [];
$users     = $users ?? [];
$errors    = $errors ?? [];
$old       = $old ?? [];
$success   = $success ?? '';

$typeLabels = MentalHealthController::activityTypes();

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
$formAction = $isEditing ? 'mh_admin_exercise_update' : 'mh_admin_exercise_create';

$userValue     = $old['user_id'] ?? ($editing !== null ? (string)$editing->getUserId() : '');
$titleValue    = $old['title'] ?? ($editing !== null ? $editing->getTitle() : '');
$typeValue     = $old['activity_type'] ?? ($editing !== null ? $editing->getActivityType() : 'walking');
$durationValue = $old['duration'] ?? ($editing !== null ? (string)$editing->getDuration() : '30');
$scheduledValue = $old['scheduled_at'] ?? ($editing !== null && $editing->getScheduledAt() !== null
    ? str_replace(' ', 'T', substr($editing->getScheduledAt(), 0, 16))
    : '');

$totalDuration = 0;
$distinctUsers = [];
foreach ($exercises as $exercise) {
    $totalDuration += $exercise->getDuration();
    $distinctUsers[$exercise->getUserId()] = true;
}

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
    <div class="stat-card petrol"><div class="stat-label">Exercices</div><div class="stat-value"><?= h(count($exercises)) ?></div><span class="stat-icon" aria-hidden="true">&#127939;</span></div>
    <div class="stat-card"><div class="stat-label">Utilisateurs</div><div class="stat-value"><?= h(count($distinctUsers)) ?></div><span class="stat-icon" aria-hidden="true">&#128101;</span></div>
    <div class="stat-card warning"><div class="stat-label">Durée cumulée</div><div class="stat-value"><?= h($totalDuration) ?> min</div></div>
    <div class="stat-card anthracite"><div class="stat-label">Types autorisés</div><div class="stat-value"><?= h(count($typeLabels)) ?></div></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $isEditing ? 'Modifier un exercice' : 'Créer un exercice' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=mh_admin_exercises">Nouvel exercice</a>
            <?php else: ?>
                <span class="badge">Back Office</span>
            <?php endif; ?>
        </div>
        <form id="adminExerciseForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= h($editId) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="user_id">Utilisateur concerné</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">— Choisir un utilisateur —</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= h($user->getId()) ?>" <?= (string)$userValue === (string)$user->getId() ? 'selected' : '' ?>>
                                <?= h($user->getUsername()) ?> &middot; <?= h($user->getEmail()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="admin-exercise-user-error"></span>
                </div>
                <div class="field">
                    <label for="title">Titre de l'exercice</label>
                    <input type="text" id="title" name="title" maxlength="150" value="<?= h($titleValue) ?>" required>
                    <span class="hint">Entre 3 et 150 caractères.</span>
                    <span class="field-error" id="admin-exercise-title-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="activity_type">Type d'activité</label>
                        <select id="activity_type" name="activity_type">
                            <?php foreach ($typeLabels as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= (string)$typeValue === (string)$value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="admin-exercise-type-error"></span>
                    </div>
                    <div class="field">
                        <label for="duration">Durée (minutes)</label>
                        <input type="number" id="duration" name="duration" min="1" max="600" step="1" value="<?= h($durationValue) ?>" required>
                        <span class="field-error" id="admin-exercise-duration-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="scheduled_at">Date/heure planifiée <span class="muted">(facultatif)</span></label>
                    <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="<?= h($scheduledValue) ?>">
                    <span class="hint">Déclenche le rappel in-app de l'utilisateur concerné.</span>
                    <span class="field-error" id="admin-exercise-scheduled-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Créer l\'exercice' ?></button>
                    <?php if ($isEditing): ?>
                        <a class="btn btn-outline" href="index.php?action=mh_admin_exercises">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Contraintes du module</h2><span class="badge">SQL + PHP</span></div>
        <ul>
            <li>Chaque exercice appartient à un utilisateur via <code>user_id</code>.</li>
            <li>La liste utilise une jointure <code>activity_exercises JOIN users</code>.</li>
            <li>La durée est un entier strictement positif (1 à 600 minutes).</li>
            <li>Le type doit appartenir à la liste fermée affichée ci-dessous.</li>
            <li>Supprimer un exercice ne supprime pas l'utilisateur.</li>
        </ul>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;">
            <?php foreach ($typeLabels as $value => $label): ?>
                <span class="badge"><?= h($label) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h2>Tous les exercices</h2><span class="badge"><?= h(count($exercises)) ?> exercice(s)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Utilisateur</th><th>Titre</th><th>Type</th><th>Durée</th><th>Planifié le</th><th>Créé le</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($exercises === []): ?>
                    <tr><td colspan="8" class="text-center muted">Aucun exercice enregistré.</td></tr>
                <?php else: ?>
                    <?php foreach ($exercises as $exercise): ?>
                        <tr>
                            <td>#<?= h($exercise->getId()) ?></td>
                            <td><strong><?= h($exercise->getUserName()) ?></strong><br><span class="muted">#<?= h($exercise->getUserId()) ?></span></td>
                            <td><?= h($exercise->getTitle()) ?></td>
                            <td><span class="badge"><?= h($typeLabels[$exercise->getActivityType()] ?? $exercise->getActivityType()) ?></span></td>
                            <td><?= h($exercise->getDuration()) ?> min</td>
                            <td><?= h($exercise->getScheduledAt() !== null ? str_replace('T', ' ', $exercise->getScheduledAt()) : '—') ?></td>
                            <td><?= h($exercise->getCreatedAt() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mh_admin_exercises&amp;edit=<?= h($exercise->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mh_admin_exercise_delete" data-validate="delete" novalidate>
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
        var form = document.getElementById('adminExerciseForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var user = form.elements['user_id'].value;
            var title = form.elements['title'].value.trim();
            var type = form.elements['activity_type'].value;
            var duration = form.elements['duration'].value.trim();
            var scheduled = form.elements['scheduled_at'] ? form.elements['scheduled_at'].value.trim() : '';
            var allowed = <?= json_encode(array_keys($typeLabels), JSON_UNESCAPED_UNICODE) ?>;
            setError('admin-exercise-user-error', !/^\d+$/.test(user) || Number(user) <= 0 ? 'Choisissez un utilisateur.' : '');
            setError('admin-exercise-title-error', title.length < 3 || title.length > 150 ? 'Le titre doit contenir entre 3 et 150 caractères.' : '');
            setError('admin-exercise-type-error', allowed.indexOf(type) === -1 ? 'Choisissez un type valide.' : '');
            setError('admin-exercise-duration-error', !/^\d+$/.test(duration) || Number(duration) < 1 || Number(duration) > 600 ? 'La durée doit être un entier entre 1 et 600 minutes.' : '');
            setError('admin-exercise-scheduled-error', scheduled !== '' && Number.isNaN(new Date(scheduled).getTime()) ? 'La date/heure planifiée est invalide.' : '');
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
require dirname(__DIR__) . '/layouts/layout_admin.php';
