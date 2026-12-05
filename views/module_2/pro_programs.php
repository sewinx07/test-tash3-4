<?php
declare(strict_types=1);

/**
 * MODULE 2 — Vue Espace professionnel : gestion complète (CRUD) des
 * programmes sportifs assignés ou partagés aux utilisateurs.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$programs = $programs ?? [];
$users    = $users ?? [];
$errors   = $errors ?? [];
$old      = $old ?? [];
$success  = $success ?? '';

$levelLabels = [
    'beginner'     => 'Débutant',
    'intermediate' => 'Intermédiaire',
    'advanced'     => 'Avancé',
];
$userNames = [];
foreach ($users as $userItem) {
    $userNames[(int)$userItem->getId()] = $userItem->getUsername();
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
            <h1>Programmes sportifs</h1>
            <p class="muted">Concevez, assignez et mettez à jour les programmes d'activité physique de vos patients.</p>
        </div>
        <span class="badge"><?= h(count($programs)) ?> programme(s)</span>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-header"><h2>Créer un programme</h2><span class="badge">Nouveau</span></div>
            <form id="programForm" method="post" action="index.php?action=mod2_program_create" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="title">Titre du programme</label>
                        <input type="text" id="title" name="title" maxlength="150" value="<?= h($old['title'] ?? '') ?>" required>
                        <span class="field-error" id="program-title-error"></span>
                    </div>
                    <div class="form-row">
                        <div class="field">
                            <label for="level">Niveau</label>
                            <select id="level" name="level">
                                <?php foreach ($levelLabels as $value => $label): ?>
                                    <option value="<?= h($value) ?>" <?= ($old['level'] ?? 'beginner') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-error" id="program-level-error"></span>
                        </div>
                        <div class="field">
                            <label for="assigned_user_id">Assigner à un utilisateur (facultatif)</label>
                            <select id="assigned_user_id" name="assigned_user_id">
                                <option value="">Programme partagé (aucun patient)</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= h($user->getId()) ?>" <?= ($old['assigned_user_id'] ?? '') === (string)$user->getId() ? 'selected' : '' ?>>
                                        <?= h($user->getUsername()) ?> — <?= h($user->getRole()) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-error" id="program-assigned-error"></span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="objective">Objectif</label>
                        <input type="text" id="objective" name="objective" maxlength="255" value="<?= h($old['objective'] ?? '') ?>" required>
                        <span class="field-error" id="program-objective-error"></span>
                    </div>
                    <div class="field">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" maxlength="1000" placeholder="Contenu, fréquence, durée, précisions..."><?= h($old['description'] ?? '') ?></textarea>
                        <span class="field-error" id="program-description-error"></span>
                    </div>
                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary">Créer le programme</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><h2>Guide de création</h2><span class="badge">Espace pro</span></div>
            <ul>
                <li>Le <strong>titre</strong> doit contenir entre 3 et 150 caractères.</li>
                <li>L'<strong>objectif</strong> décrit la finalité du programme (3 à 255 caractères).</li>
                <li>Le <strong>niveau</strong> peut être débutant, intermédiaire ou avancé.</li>
                <li>Un programme <strong>non assigné</strong> reste visible par tous les patients.</li>
                <li>Chaque modification est protégée par un jeton <code>csrf_token</code>.</li>
            </ul>
            <div class="alert alert-info">
                Les séances enregistrées par vos patients peuvent être reliées à l'un de vos programmes.
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Mes programmes</h2><span class="badge"><?= h(count($programs)) ?> élément(s)</span></div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Titre</th><th>Niveau</th><th>Objectif</th><th>Assigné à</th><th>Créé le</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($programs === []): ?>
                        <tr><td colspan="7" class="text-center muted">Aucun programme sportif créé pour le moment.</td></tr>
                    <?php else: ?>
                        <?php foreach ($programs as $program): ?>
                            <?php /** @var SportProgramModel $program */ ?>
                            <?php $assignedId = $program->getAssignedUserId(); ?>
                            <tr>
                                <td>#<?= h($program->getId()) ?></td>
                                <td><strong><?= h($program->getTitle()) ?></strong></td>
                                <td><span class="badge"><?= h($levelLabels[$program->getLevel()] ?? $program->getLevel()) ?></span></td>
                                <td><?= h($program->getObjective()) ?></td>
                                <td><?= $assignedId !== null && isset($userNames[$assignedId]) ? h($userNames[$assignedId]) : 'Tous les patients' ?></td>
                                <td><?= h($program->getCreatedAt() ?? '—') ?></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="btn btn-sm btn-outline js-edit-program"
                                                data-id="<?= h($program->getId()) ?>"
                                                data-title="<?= h($program->getTitle()) ?>"
                                                data-level="<?= h($program->getLevel()) ?>"
                                                data-objective="<?= h($program->getObjective()) ?>"
                                                data-description="<?= h($program->getDescription() ?? '') ?>"
                                                data-assigned="<?= h($program->getAssignedUserId() ?? '') ?>">Modifier</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card <?= $hasOldEdit ? '' : 'hidden' ?>" id="editProgramCard">
        <div class="card-header">
            <h2>Modifier le programme</h2>
            <button type="button" class="btn btn-sm btn-outline js-cancel-edit">Fermer</button>
        </div>
        <form id="editProgramForm" method="post" action="index.php?action=mod2_program_update" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" id="editProgramId" value="<?= h($old['id'] ?? '') ?>">
            <span class="field-error" id="edit-program-id-error"></span>
            <div class="form-grid">
                <div class="field">
                    <label for="edit_title">Titre du programme</label>
                    <input type="text" id="edit_title" name="title" maxlength="150" value="<?= h($old['title'] ?? '') ?>" required>
                    <span class="field-error" id="edit-program-title-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="edit_level">Niveau</label>
                        <select id="edit_level" name="level">
                            <?php foreach ($levelLabels as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= isset($old['id']) && ($old['level'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="edit-program-level-error"></span>
                    </div>
                    <div class="field">
                        <label for="edit_assigned_user_id">Assigner à un utilisateur (facultatif)</label>
                        <select id="edit_assigned_user_id" name="assigned_user_id">
                            <option value="">Programme partagé (aucun patient)</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= h($user->getId()) ?>" <?= isset($old['id']) && ($old['assigned_user_id'] ?? '') === (string)$user->getId() ? 'selected' : '' ?>>
                                    <?= h($user->getUsername()) ?> — <?= h($user->getRole()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="edit-program-assigned-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="edit_objective">Objectif</label>
                    <input type="text" id="edit_objective" name="objective" maxlength="255" value="<?= h($old['objective'] ?? '') ?>" required>
                    <span class="field-error" id="edit-program-objective-error"></span>
                </div>
                <div class="field">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" maxlength="1000"><?= h($old['description'] ?? '') ?></textarea>
                    <span class="field-error" id="edit-program-description-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Mettre à jour le programme</button>
                    <button type="button" class="btn btn-outline js-cancel-edit">Annuler</button>
                </div>
            </div>
        </form>
        <form id="deleteProgramForm" method="post" action="index.php?action=mod2_program_delete" novalidate style="margin-top:16px;">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" id="deleteProgramId" value="<?= h($old['id'] ?? '') ?>">
            <span class="field-error" id="delete-program-error"></span>
            <button type="submit" class="btn btn-danger" onclick="return confirm('Supprimer définitivement ce programme sportif ?');">Supprimer le programme</button>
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

        var levels = ['beginner', 'intermediate', 'advanced'];

        function validateProgramForm(form, prefix) {
            var ok = true;
            function flag(key, message) {
                if (!setError(prefix + '-' + key + '-error', message)) ok = false;
            }
            var title = form.elements['title'].value.trim();
            var level = form.elements['level'].value;
            var objective = form.elements['objective'].value.trim();
            var description = form.elements['description'].value.trim();
            var assigned = form.elements['assigned_user_id'].value.trim();

            if (title.length < 3 || title.length > 150) {
                flag('title', 'Le titre doit contenir entre 3 et 150 caractères.');
            } else {
                flag('title', '');
            }
            if (levels.indexOf(level) === -1) {
                flag('level', 'Choisissez un niveau valide.');
            } else {
                flag('level', '');
            }
            if (objective.length < 3 || objective.length > 255) {
                flag('objective', 'L\'objectif doit contenir entre 3 et 255 caractères.');
            } else {
                flag('objective', '');
            }
            if (description.length > 1000) {
                flag('description', '1000 caractères maximum.');
            } else {
                flag('description', '');
            }
            if (assigned !== '' && !/^\d+$/.test(assigned)) {
                flag('assigned', 'Sélectionnez un utilisateur valide.');
            } else {
                flag('assigned', '');
            }
            return ok;
        }

        var createForm = document.getElementById('programForm');
        if (createForm) {
            createForm.addEventListener('submit', function (event) {
                if (!validateProgramForm(createForm, 'program')) {
                    event.preventDefault();
                }
            });
        }

        var editForm = document.getElementById('editProgramForm');
        var editCard = document.getElementById('editProgramCard');

        if (editForm) {
            editForm.addEventListener('submit', function (event) {
                var valid = validateProgramForm(editForm, 'edit-program');
                if (!/^\d+$/.test(editForm.elements['id'].value.trim())) {
                    setError('edit-program-id-error', 'Sélectionnez d\'abord un programme.');
                    valid = false;
                } else {
                    setError('edit-program-id-error', '');
                }
                if (!valid) event.preventDefault();
            });
        }

        var deleteForm = document.getElementById('deleteProgramForm');
        if (deleteForm) {
            deleteForm.addEventListener('submit', function (event) {
                if (!/^\d+$/.test(deleteForm.elements['id'].value.trim())) {
                    setError('delete-program-error', 'Sélectionnez d\'abord un programme.');
                    event.preventDefault();
                } else {
                    setError('delete-program-error', '');
                }
            });
        }

        document.querySelectorAll('.js-edit-program').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!editForm || !editCard) return;
                editForm.elements['id'].value = button.dataset.id;
                editForm.elements['title'].value = button.dataset.title;
                editForm.elements['level'].value = button.dataset.level;
                editForm.elements['objective'].value = button.dataset.objective;
                editForm.elements['description'].value = button.dataset.description || '';
                editForm.elements['assigned_user_id'].value = button.dataset.assigned || '';
                var deleteId = document.getElementById('deleteProgramId');
                if (deleteId) deleteId.value = button.dataset.id;
                setError('edit-program-id-error', '');
                setError('delete-program-error', '');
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
require dirname(__DIR__) . '/layouts/layout_pro.php';
