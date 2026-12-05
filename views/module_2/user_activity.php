<?php
declare(strict_types=1);

/**
 * MODULE 2 — Vue Front Office (style Medilab) : journal des séances
 * d'entraînement, totaux d'activité et historique complet (CRUD).
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$sessions = $sessions ?? [];
$totals   = $totals ?? ['total_minutes' => 0, 'total_calories' => 0, 'count' => 0];
$programs = $programs ?? [];
$errors   = $errors ?? [];
$old      = $old ?? [];
$success  = $success ?? '';

$programTitles = [];
foreach ($programs as $programItem) {
    $programTitles[(int)$programItem->getId()] = $programItem->getTitle();
}
$hasOldEdit = isset($old['id']) && (string)$old['id'] !== '';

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

<section>
    <div class="card-header">
        <div>
            <h1>Activité physique</h1>
            <p class="muted">Journalisez vos séances et suivez votre progression au fil des semaines.</p>
        </div>
        <a class="btn btn-outline" href="index.php?action=mod1_profile">Mon profil santé</a>
    </div>

    <div class="grid grid-3">
        <div class="stat-card petrol">
            <div class="stat-label">Séances enregistrées</div>
            <div class="stat-value"><?= h($totals['count']) ?></div>
            <span class="stat-icon" aria-hidden="true">&#127942;</span>
        </div>
        <div class="stat-card">
            <div class="stat-label">Temps total</div>
            <div class="stat-value"><?= h($totals['total_minutes']) ?> <small>min</small></div>
            <span class="stat-icon" aria-hidden="true">&#9201;</span>
        </div>
        <div class="stat-card warning">
            <div class="stat-label">Calories brûlées</div>
            <div class="stat-value"><?= h($totals['total_calories']) ?> <small>kcal</small></div>
            <span class="stat-icon" aria-hidden="true">&#128293;</span>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-header"><h2>Journaliser une séance</h2><span class="badge">Nouvelle entrée</span></div>
            <form id="sessionForm" method="post" action="index.php?action=mod2_session_create" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="form-grid">
                    <div class="form-row">
                        <div class="field">
                            <label for="session_date">Date de la séance</label>
                            <input type="date" id="session_date" name="session_date" value="<?= h($old['session_date'] ?? date('Y-m-d')) ?>" required>
                            <span class="field-error" id="session-date-error"></span>
                        </div>
                        <div class="field">
                            <label for="duration">Durée (minutes)</label>
                            <input type="number" id="duration" name="duration" min="1" max="600" value="<?= h($old['duration'] ?? '') ?>" required>
                            <span class="field-error" id="session-duration-error"></span>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="field">
                            <label for="calories_burned">Calories brûlées</label>
                            <input type="number" id="calories_burned" name="calories_burned" min="0" max="5000" value="<?= h($old['calories_burned'] ?? '') ?>" required>
                            <span class="field-error" id="session-calories-error"></span>
                        </div>
                        <div class="field">
                            <label for="program_id">Programme (facultatif)</label>
                            <select id="program_id" name="program_id">
                                <option value="">Aucun programme</option>
                                <?php foreach ($programs as $programOption): ?>
                                    <option value="<?= h($programOption->getId()) ?>" <?= ($old['program_id'] ?? '') === (string)$programOption->getId() ? 'selected' : '' ?>>
                                        <?= h($programOption->getTitle()) ?> — <?= h($programOption->getLevel()) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-error" id="session-program-error"></span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="note">Note</label>
                        <input type="text" id="note" name="note" maxlength="255" placeholder="Ex. : marche rapide, circuit training..." value="<?= h($old['note'] ?? '') ?>">
                        <span class="field-error" id="session-note-error"></span>
                    </div>
                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary">Enregistrer la séance</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Programmes disponibles</h2>
                <span class="badge"><?= h(count($programs)) ?> programme(s)</span>
            </div>
            <?php if ($programs === []): ?>
                <div class="empty-state">
                    <div class="icon-badge" aria-hidden="true">&#127891;</div>
                    <p>Aucun programme sportif n'est disponible pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($programs as $program): ?>
                    <div class="card" style="box-shadow:none;margin-bottom:12px;">
                        <strong><?= h($program->getTitle()) ?></strong>
                        <span class="badge"><?= h($program->getLevel()) ?></span>
                        <p class="muted" style="margin:6px 0 0;">Objectif : <?= h($program->getObjective()) ?></p>
                        <?php if ($program->getDescription() !== null && $program->getDescription() !== ''): ?>
                            <p class="muted" style="margin:4px 0 0;"><?= h($program->getDescription()) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Historique des séances</h2>
            <span class="badge"><?= h(count($sessions)) ?> séance(s)</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th><th>Durée</th><th>Calories</th><th>Programme</th><th>Note</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sessions === []): ?>
                        <tr><td colspan="6" class="text-center muted">Aucune séance enregistrée. Commencez par journaliser votre première séance.</td></tr>
                    <?php else: ?>
                        <?php foreach ($sessions as $session): ?>
                            <?php /** @var WorkoutSessionModel $session */ ?>
                            <?php $sessionProgramId = $session->getProgramId(); ?>
                            <tr>
                                <td><?= h($session->getSessionDate()) ?></td>
                                <td><?= h($session->getDuration()) ?> min</td>
                                <td><?= h($session->getCaloriesBurned()) ?> kcal</td>
                                <td><?= $sessionProgramId !== null && isset($programTitles[$sessionProgramId]) ? h($programTitles[$sessionProgramId]) : '—' ?></td>
                                <td><?= h($session->getNote() ?? '—') ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="btn btn-sm btn-outline js-edit-session"
                                                data-id="<?= h($session->getId()) ?>"
                                                data-date="<?= h($session->getSessionDate()) ?>"
                                                data-duration="<?= h($session->getDuration()) ?>"
                                                data-calories="<?= h($session->getCaloriesBurned()) ?>"
                                                data-program="<?= h($session->getProgramId() ?? '') ?>"
                                                data-note="<?= h($session->getNote() ?? '') ?>">Modifier</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card <?= $hasOldEdit ? '' : 'hidden' ?>" id="editSessionCard">
        <div class="card-header">
            <h2>Modifier la séance</h2>
            <button type="button" class="btn btn-sm btn-outline js-cancel-edit">Fermer</button>
        </div>
        <form id="editSessionForm" method="post" action="index.php?action=mod2_session_update" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" id="editSessionId" value="<?= h($old['id'] ?? '') ?>">
            <span class="field-error" id="edit-session-id-error"></span>
            <div class="form-grid">
                <div class="form-row">
                    <div class="field">
                        <label for="edit_session_date">Date de la séance</label>
                        <input type="date" id="edit_session_date" name="session_date" value="<?= h($old['session_date'] ?? '') ?>" required>
                        <span class="field-error" id="edit-session-date-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_duration">Durée (minutes)</label>
                        <input type="number" id="edit_duration" name="duration" min="1" max="600" value="<?= h($old['duration'] ?? '') ?>" required>
                        <span class="field-error" id="edit-session-duration-error"></span>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="edit_calories_burned">Calories brûlées</label>
                        <input type="number" id="edit_calories_burned" name="calories_burned" min="0" max="5000" value="<?= h($old['calories_burned'] ?? '') ?>" required>
                        <span class="field-error" id="edit-session-calories-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_program_id">Programme (facultatif)</label>
                        <select id="edit_program_id" name="program_id">
                            <option value="">Aucun programme</option>
                            <?php foreach ($programs as $programOption): ?>
                                <option value="<?= h($programOption->getId()) ?>" <?= isset($old['id']) && ($old['program_id'] ?? '') === (string)$programOption->getId() ? 'selected' : '' ?>>
                                    <?= h($programOption->getTitle()) ?> — <?= h($programOption->getLevel()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="edit-session-program-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="edit_note">Note</label>
                    <input type="text" id="edit_note" name="note" maxlength="255" value="<?= h($old['note'] ?? '') ?>">
                    <span class="field-error" id="edit-session-note-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Mettre à jour la séance</button>
                    <button type="button" class="btn btn-outline js-cancel-edit">Annuler</button>
                </div>
            </div>
        </form>
        <form id="deleteSessionForm" method="post" action="index.php?action=mod2_session_delete" novalidate style="margin-top:16px;">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" id="deleteSessionId" value="<?= h($old['id'] ?? '') ?>">
            <span class="field-error" id="delete-session-error"></span>
            <button type="submit" class="btn btn-danger" onclick="return confirm('Supprimer définitivement cette séance ?');">Supprimer la séance</button>
        </form>
    </div>
</section>

<script>
    (function () {
        function setError(id, message) {
            var el = document.getElementById(id);
            if (el) el.textContent = message;
            return message === '';
        }

        function isRealDate(value) {
            if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
            var parts = value.split('-');
            var year = Number(parts[0]);
            var month = Number(parts[1]);
            var day = Number(parts[2]);
            var date = new Date(year, month - 1, day);
            return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day;
        }

        function validateSessionForm(form, prefix) {
            var ok = true;
            function flag(key, message) {
                if (!setError(prefix + '-' + key + '-error', message)) ok = false;
            }
            var date = form.elements['session_date'].value.trim();
            var duration = form.elements['duration'].value.trim();
            var calories = form.elements['calories_burned'].value.trim();
            var programId = form.elements['program_id'].value.trim();
            var note = form.elements['note'].value;

            if (!isRealDate(date)) {
                flag('date', 'Choisissez une date valide au format AAAA-MM-JJ.');
            } else {
                flag('date', '');
            }
            if (!/^\d+$/.test(duration) || Number(duration) < 1 || Number(duration) > 600) {
                flag('duration', 'La durée doit être comprise entre 1 et 600 minutes.');
            } else {
                flag('duration', '');
            }
            if (!/^\d+$/.test(calories) || Number(calories) < 0 || Number(calories) > 5000) {
                flag('calories', 'Les calories doivent être comprises entre 0 et 5000.');
            } else {
                flag('calories', '');
            }
            if (programId !== '' && !/^\d+$/.test(programId)) {
                flag('program', 'Sélectionnez un programme valide.');
            } else {
                flag('program', '');
            }
            if (note.length > 255) {
                flag('note', '255 caractères maximum.');
            } else {
                flag('note', '');
            }
            return ok;
        }

        var createForm = document.getElementById('sessionForm');
        if (createForm) {
            createForm.addEventListener('submit', function (event) {
                if (!validateSessionForm(createForm, 'session')) {
                    event.preventDefault();
                }
            });
        }

        var editForm = document.getElementById('editSessionForm');
        var editCard = document.getElementById('editSessionCard');

        if (editForm) {
            editForm.addEventListener('submit', function (event) {
                var valid = validateSessionForm(editForm, 'edit-session');
                if (!/^\d+$/.test(editForm.elements['id'].value.trim())) {
                    setError('edit-session-id-error', 'Sélectionnez d\'abord une séance.');
                    valid = false;
                } else {
                    setError('edit-session-id-error', '');
                }
                if (!valid) event.preventDefault();
            });
        }

        var deleteForm = document.getElementById('deleteSessionForm');
        if (deleteForm) {
            deleteForm.addEventListener('submit', function (event) {
                if (!/^\d+$/.test(deleteForm.elements['id'].value.trim())) {
                    setError('delete-session-error', 'Sélectionnez d\'abord une séance.');
                    event.preventDefault();
                } else {
                    setError('delete-session-error', '');
                }
            });
        }

        document.querySelectorAll('.js-edit-session').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!editForm || !editCard) return;
                editForm.elements['id'].value = button.dataset.id;
                editForm.elements['session_date'].value = button.dataset.date;
                editForm.elements['duration'].value = button.dataset.duration;
                editForm.elements['calories_burned'].value = button.dataset.calories;
                editForm.elements['program_id'].value = button.dataset.program || '';
                editForm.elements['note'].value = button.dataset.note || '';
                var deleteId = document.getElementById('deleteSessionId');
                if (deleteId) deleteId.value = button.dataset.id;
                setError('edit-session-id-error', '');
                setError('delete-session-error', '');
                editCard.classList.remove('hidden');
                editCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        document.querySelectorAll('.js-cancel-edit').forEach(function (button) {
            button.addEventListener('click', function () {
                if (editCard) editCard.classList.add('hidden');
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
