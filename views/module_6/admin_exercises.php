<?php
declare(strict_types=1);

/**
 * MODULE 6 — Vue Back Office (style AdminLTE) : CRUD complet des exercices
 * de relaxation proposés dans le lecteur du Front Office.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$exercises = $exercises ?? [];
$errors    = $errors ?? [];
$old       = $old ?? [];
$success   = $success ?? '';

/* Une fiche peut être préchargée pour modification via ?edit=identifiant. */
$editId  = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = null;
if ($editId > 0) {
    foreach ($exercises as $candidate) {
        if ($candidate->getId() === $editId) {
            $editing = $candidate;
            break;
        }
    }
}

$formAction      = $editing !== null ? 'mod6_exercise_update' : 'mod6_exercise_create';
$titleValue      = $editing !== null ? $editing->getTitle() : ($old['title'] ?? '');
$typeValue       = $editing !== null ? $editing->getType() : ($old['type'] ?? 'breathing');
$durationValue   = $editing !== null ? $editing->getDuration() : ($old['duration'] ?? 10);
$descriptionVal  = $editing !== null ? $editing->getDescription() : ($old['description'] ?? '');

$total     = count($exercises);
$byType    = ['breathing' => 0, 'meditation' => 0, 'stretching' => 0];
foreach ($exercises as $exercise) {
    if (isset($byType[$exercise->getType()])) {
        $byType[$exercise->getType()]++;
    }
}
$typeLabels = ['breathing' => 'Respiration', 'meditation' => 'Méditation', 'stretching' => 'Étirement'];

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
        <div class="stat-label">Total exercices</div>
        <div class="stat-value"><?= h($total) ?></div>
        <span class="stat-icon" aria-hidden="true">&#129504;</span>
    </div>
    <?php foreach ($byType as $type => $count): ?>
        <div class="stat-card <?= $type === 'stretching' ? 'warning' : '' ?>">
            <div class="stat-label"><?= h($typeLabels[$type]) ?></div>
            <div class="stat-value"><?= h($count) ?></div>
            <div class="progress-track" style="margin-top:8px;">
                <div class="progress-fill" style="width: <?= h($total > 0 ? ($count / $total) * 100 : 0) ?>%"></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2><?= $editing !== null ? 'Modifier l\'exercice' : 'Créer un exercice' ?></h2>
            <?php if ($editing !== null): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=mod6_exercises">Nouvel exercice</a>
            <?php else: ?>
                <span class="badge">Back Office</span>
            <?php endif; ?>
        </div>
        <form id="exerciseForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($editing !== null): ?>
                <input type="hidden" name="id" value="<?= h($editing->getId()) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="title">Titre de l'exercice</label>
                    <input type="text" id="title" name="title" value="<?= h($titleValue) ?>" required>
                    <span class="hint">Entre 3 et 150 caractères.</span>
                    <span class="field-error" id="ex-title-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="type">Type</label>
                        <select id="type" name="type">
                            <?php foreach ($typeLabels as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= (string)$typeValue === (string)$value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="ex-type-error"></span>
                    </div>
                    <div class="field">
                        <label for="duration">Durée (minutes)</label>
                        <input type="number" id="duration" name="duration" min="1" max="180" step="1" value="<?= h($durationValue) ?>" required>
                        <span class="field-error" id="ex-duration-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="description">Description &amp; consignes</label>
                    <textarea id="description" name="description" placeholder="Décrivez le déroulé de l'exercice et ses consignes de respiration..."><?= h($descriptionVal) ?></textarea>
                    <span class="hint">Au moins 10 caractères. Ce texte est affiché dans le lecteur du Front Office.</span>
                    <span class="field-error" id="ex-description-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">
                        <?= $editing !== null ? 'Enregistrer les modifications' : 'Créer l\'exercice' ?>
                    </button>
                    <?php if ($editing !== null): ?>
                        <a class="btn btn-outline" href="index.php?action=mod6_exercises">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>À propos du lecteur</h2><span class="badge">Front Office</span></div>
        <ul>
            <li>Chaque exercice est visible dans <code>Mon bien-être mental</code>.</li>
            <li>La description sert de consigne affichée pendant la guidance.</li>
            <li>Le type <code>breathing</code> active le rythme 4-2-6 (inspiration, pause, expiration).</li>
            <li>Les types <code>meditation</code> et <code>stretching</code> utilisent un rythme 4-4-4.</li>
            <li>Toutes les actions POST sont protégées par un jeton <code>csrf_token</code>.</li>
        </ul>
        <div class="alert alert-info">
            La suppression d'un exercice conserve les entrées d'humeur associées : le lien est automatiquement neutralisé.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Liste des exercices</h2><span class="badge"><?= h($total) ?> exercice(s)</span></div>
    <?php if ($exercises === []): ?>
        <div class="empty-state">
            <div class="icon-badge" aria-hidden="true">&#129504;</div>
            <p>Aucun exercice de relaxation enregistré.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Titre</th><th>Type</th><th>Durée</th><th>Description</th><th>Créé le</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exercises as $exercise): ?>
                        <tr>
                            <td>#<?= h($exercise->getId()) ?></td>
                            <td><strong><?= h($exercise->getTitle()) ?></strong></td>
                            <td><span class="badge"><?= h($typeLabels[$exercise->getType()] ?? $exercise->getType()) ?></span></td>
                            <td><?= h($exercise->getDuration()) ?> min</td>
                            <td><?= h($exercise->getDescription()) ?></td>
                            <td><?= h($exercise->getCreatedAt() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod6_exercises&amp;edit=<?= h($exercise->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mod6_exercise_delete" data-validate="delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($exercise->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                        <span class="field-error" id="ex-delete-<?= h($exercise->getId()) ?>-error"></span>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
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
            var title = form.elements['title'].value.trim();
            var type = form.elements['type'].value;
            var duration = form.elements['duration'].value.trim();
            var description = form.elements['description'].value.trim();
            setError("ex-title-error", title.length < 3 || title.length > 150 ? "Le titre doit contenir entre 3 et 150 caracteres." : "");
            setError("ex-type-error", ["breathing", "meditation", "stretching"].indexOf(type) === -1 ? "Choisissez un type valide." : "");
            setError("ex-duration-error", !/^\d+$/.test(duration) || Number(duration) < 1 || Number(duration) > 180 ? "La duree doit etre entre 1 et 180 minutes." : "");
            setError("ex-description-error", description.length < 10 ? "La description doit contenir au moins 10 caracteres." : "");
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
                    if (errorEl) errorEl.textContent = "Identifiant invalide.";
                    event.preventDefault();
                    return;
                }
                if (!window.confirm("Supprimer definitivement cet exercice ?")) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
