<?php
declare(strict_types=1);

/**
 * Tache 3 — Back Office : CRUD de toutes les entrées d'humeur.
 * L'administrateur choisit l'utilisateur concerné dans le formulaire.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$moods   = $moods ?? [];
$users   = $users ?? [];
$errors  = $errors ?? [];
$old     = $old ?? [];
$success = $success ?? '';

$factorLabels = [
    'factor_sleep'      => 'Sommeil',
    'factor_work'       => 'Travail',
    'factor_relations'  => 'Relations',
    'factor_sport'      => 'Sport',
    'factor_motivation' => 'Motivation',
];

$editId  = (int)($_GET['edit'] ?? ($old['id'] ?? 0));
$editing = null;
if ($editId > 0) {
    foreach ($moods as $candidate) {
        if ($candidate->getId() === $editId) {
            $editing = $candidate;
            break;
        }
    }
}
$isEditing  = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'mh_admin_mood_update' : 'mh_admin_mood_create';

$userValue = $old['user_id'] ?? ($editing !== null ? (string)$editing->getUserId() : '');
$dateValue = $old['entry_datetime']
    ?? ($editing !== null ? MentalHealthController::toLocalInput($editing->getEntryDatetime()) : date('Y-m-d\TH:i'));
$moodValue = $old['mood_level'] ?? ($editing !== null ? (string)$editing->getMoodLevel() : '5');
$noteValue = $old['note'] ?? ($editing !== null ? ($editing->getNote() ?? '') : '');

$factorState = [];
foreach ($factorLabels as $field => $label) {
    if (array_key_exists($field, $old)) {
        $factorState[$field] = (string)$old[$field] === '1';
    } elseif ($editing !== null) {
        $factorState[$field] = match ($field) {
            'factor_sleep'      => $editing->hasFactorSleep(),
            'factor_work'       => $editing->hasFactorWork(),
            'factor_relations'  => $editing->hasFactorRelations(),
            'factor_sport'      => $editing->hasFactorSport(),
            default             => $editing->hasFactorMotivation(),
        };
    } else {
        $factorState[$field] = false;
    }
}

$total = count($moods);
$sum   = 0;
$distinctUsers = [];
foreach ($moods as $mood) {
    $sum += $mood->getMoodLevel();
    $distinctUsers[$mood->getUserId()] = true;
}
$average = $total > 0 ? round($sum / $total, 1) : 0.0;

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
    <div class="stat-card petrol"><div class="stat-label">Entrées totales</div><div class="stat-value"><?= h($total) ?></div><span class="stat-icon" aria-hidden="true">&#128203;</span></div>
    <div class="stat-card"><div class="stat-label">Utilisateurs suivis</div><div class="stat-value"><?= h(count($distinctUsers)) ?></div><span class="stat-icon" aria-hidden="true">&#128101;</span></div>
    <div class="stat-card warning"><div class="stat-label">Humeur moyenne</div><div class="stat-value"><?= h($average) ?>/10</div><div class="progress-track"><div class="progress-fill" style="width: <?= h((float)$average * 10) ?>%"></div></div></div>
    <div class="stat-card anthracite"><div class="stat-label">Comptes</div><div class="stat-value"><?= h(count($users)) ?></div><span class="stat-icon" aria-hidden="true">&#128274;</span></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $isEditing ? 'Modifier une entrée' : 'Créer une entrée' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=mh_admin">Nouvelle entrée</a>
            <?php else: ?>
                <span class="badge">Back Office</span>
            <?php endif; ?>
        </div>
        <form id="adminMoodForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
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
                    <span class="field-error" id="admin-mood-user-error"></span>
                </div>
                <div class="field">
                    <label for="entry_datetime">Date et heure</label>
                    <input type="datetime-local" id="entry_datetime" name="entry_datetime" value="<?= h($dateValue) ?>" required>
                    <span class="hint">La date ne peut pas être dans le futur.</span>
                    <span class="field-error" id="admin-mood-date-error"></span>
                </div>
                <div class="field">
                    <label for="mood_level">Niveau d'humeur (1 &agrave; 10)</label>
                    <input type="number" id="mood_level" name="mood_level" min="1" max="10" step="1" value="<?= h($moodValue) ?>" required>
                    <span class="field-error" id="admin-mood-level-error"></span>
                </div>
                <div class="field">
                    <label>Facteurs d'influence</label>
                    <div class="form-row" style="flex-wrap:wrap;gap:8px 18px;">
                        <?php foreach ($factorLabels as $field => $label): ?>
                            <label style="display:flex;align-items:center;gap:8px;font-weight:400;">
                                <input type="checkbox" name="<?= h($field) ?>" value="1" <?= $factorState[$field] ? 'checked' : '' ?>>
                                <span><?= h($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="field">
                    <label for="note">Note personnelle</label>
                    <textarea id="note" name="note" maxlength="1000" placeholder="Note laissée par l'utilisateur..."><?= h($noteValue) ?></textarea>
                    <span class="hint">1000 caractères maximum.</span>
                    <span class="field-error" id="admin-mood-note-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Créer l\'entrée' ?></button>
                    <?php if ($isEditing): ?>
                        <a class="btn btn-outline" href="index.php?action=mh_admin">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Contraintes du module</h2><span class="badge">SQL + PHP</span></div>
        <ul>
            <li>Chaque entrée est reliée à un utilisateur par <code>user_id</code>.</li>
            <li>La liste utilise une jointure <code>mood_entries JOIN users</code>.</li>
            <li>Une seule entrée d'humeur par utilisateur et par jour.</li>
            <li>Un utilisateur ne peut pas être supprimé s'il possède encore des entrées (<code>ON DELETE RESTRICT</code>).</li>
            <li>Le niveau est contraint entre 1 et 10 en base et en PHP.</li>
        </ul>
        <div class="alert alert-info">
            La suppression d'une entrée d'humeur est définitive ; l'utilisateur, lui, n'est pas supprimé.
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h2>Toutes les entrées d'humeur</h2><span class="badge"><?= h($total) ?> entrée(s)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Utilisateur</th><th>Date et heure</th><th>Niveau</th><th>Facteurs</th><th>Note</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($moods === []): ?>
                    <tr><td colspan="7" class="text-center muted">Aucune entrée d'humeur enregistrée.</td></tr>
                <?php else: ?>
                    <?php foreach ($moods as $mood): ?>
                        <?php
                        $activeFactors = [];
                        if ($mood->hasFactorSleep()) { $activeFactors[] = 'Sommeil'; }
                        if ($mood->hasFactorWork()) { $activeFactors[] = 'Travail'; }
                        if ($mood->hasFactorRelations()) { $activeFactors[] = 'Relations'; }
                        if ($mood->hasFactorSport()) { $activeFactors[] = 'Sport'; }
                        if ($mood->hasFactorMotivation()) { $activeFactors[] = 'Motivation'; }
                        ?>
                        <tr>
                            <td>#<?= h($mood->getId()) ?></td>
                            <td><strong><?= h($mood->getUserName()) ?></strong><br><span class="muted">#<?= h($mood->getUserId()) ?></span></td>
                            <td><?= h($mood->getEntryDatetime()) ?></td>
                            <td>
                                <?= h($mood->getMoodLevel()) ?>/10
                                <div class="progress-track" style="margin-top:4px;max-width:110px;">
                                    <div class="progress-fill" style="width: <?= h($mood->getMoodLevel() * 10) ?>%"></div>
                                </div>
                            </td>
                            <td>
                                <?php if ($activeFactors === []): ?>
                                    <span class="muted">—</span>
                                <?php else: ?>
                                    <?php foreach ($activeFactors as $factor): ?><span class="badge"><?= h($factor) ?></span><?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td><?= h($mood->getNote() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mh_admin&amp;edit=<?= h($mood->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mh_admin_mood_delete" data-validate="delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($mood->getId()) ?>">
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
        var form = document.getElementById('adminMoodForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var user = form.elements['user_id'].value;
            var value = form.elements['entry_datetime'].value.trim();
            var mood = form.elements['mood_level'].value.trim();
            var note = form.elements['note'].value;
            var parsed = value ? new Date(value) : null;
            var dateOk = parsed !== null && !isNaN(parsed.getTime());
            setError('admin-mood-user-error', !/^\d+$/.test(user) || Number(user) <= 0 ? 'Choisissez un utilisateur.' : '');
            setError('admin-mood-date-error', !dateOk ? 'Choisissez une date et une heure valides.' : (parsed.getTime() > Date.now() ? 'La date ne peut pas être dans le futur.' : ''));
            setError('admin-mood-level-error', !/^\d+$/.test(mood) || Number(mood) < 1 || Number(mood) > 10 ? 'Le niveau doit être un entier entre 1 et 10.' : '');
            setError('admin-mood-note-error', note.length > 1000 ? '1000 caractères maximum.' : '');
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
                if (!window.confirm('Supprimer définitivement cette entrée d\'humeur ?')) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
