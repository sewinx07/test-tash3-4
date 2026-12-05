<?php
declare(strict_types=1);

/**
 * Tache 4 — Back Office : CRUD de tous les rendez-vous (R.V).
 * L'administrateur choisit l'utilisateur concerné dans le formulaire.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$appointments = $appointments ?? [];
$users        = $users ?? [];
$errors       = $errors ?? [];
$old          = $old ?? [];
$success      = $success ?? '';

$editParam = $_GET['edit'] ?? ($old['id'] ?? 0);
$editId    = is_scalar($editParam) ? (int)$editParam : 0;

$editing = null;
if ($editId > 0) {
    foreach ($appointments as $candidate) {
        if ($candidate->getId() === $editId) {
            $editing = $candidate;
            break;
        }
    }
}
$isEditing  = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'grv_admin_update' : 'grv_admin_create';

$userValue     = $old['user_id'] ?? ($editing !== null ? (string)$editing->getUserId() : '');
$filtreValue   = $old['filtre'] ?? ($editing !== null ? $editing->getFiltre() : '');
$platsValue    = $old['plats'] ?? ($editing !== null ? ($editing->getPlats() ?? '') : '');
$reasonValue   = $old['reason'] ?? ($editing !== null ? $editing->getReason() : '');
$notesValue    = $old['notes'] ?? ($editing !== null ? ($editing->getNotes() ?? '') : '');
$locationValue = $old['location'] ?? ($editing !== null ? $editing->getLocation() : '');
$startValue    = $old['start_datetime']
    ?? ($editing !== null
        ? GrvController::toLocalInput($editing->getStartDatetime())
        : date('Y-m-d\TH:i', strtotime('+1 hour')));
$originalStart = $editing !== null ? GrvController::toLocalInput($editing->getStartDatetime()) : '';

$now           = date('Y-m-d H:i:s');
$upcoming      = 0;
$reminderTotal = 0;
$distinctUsers = [];
foreach ($appointments as $appointment) {
    $distinctUsers[$appointment->getUserId()] = true;
    $reminderTotal += $appointment->getReminderCount();
    if ($appointment->getStartDatetime() >= $now) {
        $upcoming++;
    }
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
    <div class="stat-card petrol"><div class="stat-label">Rendez-vous</div><div class="stat-value"><?= h(count($appointments)) ?></div><span class="stat-icon" aria-hidden="true">&#128197;</span></div>
    <div class="stat-card"><div class="stat-label">Utilisateurs concernés</div><div class="stat-value"><?= h(count($distinctUsers)) ?></div><span class="stat-icon" aria-hidden="true">&#128101;</span></div>
    <div class="stat-card warning"><div class="stat-label">R.V à venir</div><div class="stat-value"><?= h($upcoming) ?></div><span class="muted">Date de début future.</span></div>
    <div class="stat-card anthracite"><div class="stat-label">Rappels liés</div><div class="stat-value"><?= h($reminderTotal) ?></div><span class="muted">Cascade à la suppression.</span></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $isEditing ? 'Modifier un R.V' : 'Créer un R.V' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin">Nouveau R.V</a>
            <?php else: ?>
                <span class="badge">Back Office</span>
            <?php endif; ?>
        </div>
        <form id="adminAppointmentForm" method="post" action="index.php?action=<?= h($formAction) ?>"
              data-original-start="<?= h($originalStart) ?>" novalidate>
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
                    <span class="field-error" id="admin-appointment-user-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="filtre">Filtre</label>
                        <input type="text" id="filtre" name="filtre" maxlength="100" list="filtre-options"
                               value="<?= h($filtreValue) ?>" required>
                        <span class="field-error" id="admin-appointment-filtre-error"></span>
                    </div>
                    <div class="field">
                        <label for="plats">Plats (optionnel)</label>
                        <input type="text" id="plats" name="plats" maxlength="255" value="<?= h($platsValue) ?>">
                        <span class="field-error" id="admin-appointment-plats-error"></span>
                    </div>
                </div>
                <datalist id="filtre-options">
                    <option value="Consultation"></option>
                    <option value="Suivi"></option>
                    <option value="Urgence"></option>
                    <option value="Contrôle"></option>
                </datalist>
                <div class="field">
                    <label for="reason">Raison du R.V</label>
                    <input type="text" id="reason" name="reason" maxlength="255" value="<?= h($reasonValue) ?>" required>
                    <span class="hint">Entre 3 et 255 caractères.</span>
                    <span class="field-error" id="admin-appointment-reason-error"></span>
                </div>
                <div class="field">
                    <label for="start_datetime">Date et heure de début</label>
                    <input type="datetime-local" id="start_datetime" name="start_datetime" value="<?= h($startValue) ?>" required>
                    <span class="hint">La date ne peut pas être dans le passé (sauf R.V historique inchangé).</span>
                    <span class="field-error" id="admin-appointment-start-error"></span>
                </div>
                <div class="field">
                    <label for="location">Lieu</label>
                    <input type="text" id="location" name="location" maxlength="255" value="<?= h($locationValue) ?>" required>
                    <span class="field-error" id="admin-appointment-location-error"></span>
                </div>
                <div class="field">
                    <label for="notes">Notes (optionnel)</label>
                    <textarea id="notes" name="notes" maxlength="2000"><?= h($notesValue) ?></textarea>
                    <span class="hint">2000 caractères maximum.</span>
                    <span class="field-error" id="admin-appointment-notes-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Créer le R.V' ?></button>
                    <?php if ($isEditing): ?>
                        <a class="btn btn-outline" href="index.php?action=grv_admin">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Contraintes du module</h2><span class="badge">SQL + PHP</span></div>
        <ul>
            <li>Chaque R.V est relié à un utilisateur par <code>user_id</code>.</li>
            <li>La liste utilise une jointure <code>appointments JOIN users</code>.</li>
            <li>Clé unique <code>(user_id, start_datetime)</code> : pas de doublon utilisateur/heure.</li>
            <li>Un rappel doit être antérieur au début de son R.V.</li>
            <li>Un utilisateur ne peut pas être supprimé s'il possède encore des R.V (<code>ON DELETE RESTRICT</code>).</li>
            <li>Supprimer un R.V supprime ses rappels (<code>ON DELETE CASCADE</code>).</li>
        </ul>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;">
            <?php foreach (GrvController::frequencies() as $label): ?><span class="badge"><?= h($label) ?></span><?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h2>Tous les R.V</h2><span class="badge"><?= h(count($appointments)) ?> R.V</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Utilisateur</th><th>Filtre</th><th>Plats</th><th>Raison</th>
                    <th>Début</th><th>Lieu</th><th>Rappels</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($appointments === []): ?>
                    <tr><td colspan="9" class="text-center muted">Aucun R.V enregistré.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td>#<?= h($appointment->getId()) ?></td>
                            <td><strong><?= h($appointment->getUserName()) ?></strong><br><span class="muted">#<?= h($appointment->getUserId()) ?></span></td>
                            <td><span class="badge"><?= h($appointment->getFiltre()) ?></span></td>
                            <td><?= h($appointment->getPlats() ?? '—') ?></td>
                            <td><?= h($appointment->getReason()) ?></td>
                            <td><?= h($appointment->getStartDatetime()) ?></td>
                            <td><?= h($appointment->getLocation()) ?></td>
                            <td><?= h($appointment->getReminderCount()) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin&amp;edit=<?= h($appointment->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=grv_admin_delete"
                                          data-validate="delete" data-reminders="<?= h($appointment->getReminderCount()) ?>" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($appointment->getId()) ?>">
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
        var form = document.getElementById('adminAppointmentForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var user = form.elements['user_id'].value;
            var filtre = form.elements['filtre'].value.trim();
            var plats = form.elements['plats'].value.trim();
            var reason = form.elements['reason'].value.trim();
            var notes = form.elements['notes'].value;
            var location = form.elements['location'].value.trim();
            var start = form.elements['start_datetime'].value.trim();
            var original = form.getAttribute('data-original-start') || '';
            var parsed = start ? new Date(start) : null;
            var startOk = parsed !== null && !isNaN(parsed.getTime());
            var past = startOk && parsed.getTime() < Date.now() - 60000;
            var unchanged = original !== '' && start === original;

            setError('admin-appointment-user-error', !/^\d+$/.test(user) || Number(user) <= 0 ? 'Choisissez un utilisateur.' : '');
            setError('admin-appointment-filtre-error', filtre.length < 1 || filtre.length > 100 ? 'Le filtre doit contenir entre 1 et 100 caractères.' : '');
            setError('admin-appointment-plats-error', plats.length > 255 ? '255 caractères maximum.' : '');
            setError('admin-appointment-reason-error', reason.length < 3 || reason.length > 255 ? 'La raison doit contenir entre 3 et 255 caractères.' : '');
            setError('admin-appointment-notes-error', notes.length > 2000 ? '2000 caractères maximum.' : '');
            setError('admin-appointment-location-error', location.length < 2 || location.length > 255 ? 'Le lieu doit contenir entre 2 et 255 caractères.' : '');
            setError('admin-appointment-start-error', !startOk ? 'Choisissez une date et une heure valides.' : ((past && !unchanged) ? 'La date de début ne peut pas être dans le passé.' : ''));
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
                var count = Number(form.getAttribute('data-reminders') || 0);
                var message = count > 0
                    ? 'Supprimer ce R.V supprimera aussi ' + count + ' rappel(s) associé(s). Continuer ?'
                    : 'Supprimer définitivement ce R.V ?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
