<?php
declare(strict_types=1);

/**
 * Tache 4 — Front Office : CRUD des rendez-vous (R.V) de l'utilisateur connecté.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$appointments = $appointments ?? [];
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
$formAction = $isEditing ? 'grv_update' : 'grv_create';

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
$next          = null;
foreach ($appointments as $appointment) {
    $reminderTotal += $appointment->getReminderCount();
    if ($appointment->getStartDatetime() >= $now) {
        $upcoming++;
        if ($next === null || $appointment->getStartDatetime() < $next->getStartDatetime()) {
            $next = $appointment;
        }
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
        <h1>Mes rendez-vous</h1>
        <p class="muted">Créez, modifiez et supprimez vos R.V, puis gérez leurs rappels.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=grv_reminders">Mes rappels</a>
</div>

<div class="grid grid-4">
    <div class="stat-card petrol">
        <div class="stat-label">Rendez-vous</div>
        <div class="stat-value"><?= h(count($appointments)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128197;</span>
    </div>
    <div class="stat-card">
        <div class="stat-label">À venir</div>
        <div class="stat-value"><?= h($upcoming) ?></div>
        <span class="muted">Date de début future.</span>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Prochain R.V</div>
        <div class="stat-value" style="font-size:1.1rem;">
            <?= h($next !== null ? $next->getStartDatetime() : '—') ?>
        </div>
        <span class="muted"><?= h($next !== null ? $next->getReason() : 'Aucun R.V à venir.') ?></span>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Rappels liés</div>
        <div class="stat-value"><?= h($reminderTotal) ?></div>
        <span class="muted">Supprimés avec leur R.V.</span>
    </div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $isEditing ? 'Modifier le R.V' : 'Nouveau R.V' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=grv_front">Nouveau R.V</a>
            <?php else: ?>
                <span class="badge">Date future</span>
            <?php endif; ?>
        </div>
        <form id="appointmentForm" method="post" action="index.php?action=<?= h($formAction) ?>"
              data-original-start="<?= h($originalStart) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= h($editId) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-row">
                    <div class="field">
                        <label for="filtre">Filtre</label>
                        <input type="text" id="filtre" name="filtre" maxlength="100" list="filtre-options"
                               value="<?= h($filtreValue) ?>" required placeholder="Ex. : Consultation">
                        <span class="hint">Catégorie du R.V (1 à 100 caractères).</span>
                        <span class="field-error" id="appointment-filtre-error"></span>
                    </div>
                    <div class="field">
                        <label for="plats">Plats (optionnel)</label>
                        <input type="text" id="plats" name="plats" maxlength="255"
                               value="<?= h($platsValue) ?>" placeholder="Ex. : régime méditerranéen">
                        <span class="hint">Préférence alimentaire liée au R.V (255 caractères max).</span>
                        <span class="field-error" id="appointment-plats-error"></span>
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
                    <input type="text" id="reason" name="reason" maxlength="255"
                           value="<?= h($reasonValue) ?>" required placeholder="Ex. : bilan nutritionnel">
                    <span class="hint">Entre 3 et 255 caractères.</span>
                    <span class="field-error" id="appointment-reason-error"></span>
                </div>
                <div class="field">
                    <label for="start_datetime">Date et heure de début</label>
                    <input type="datetime-local" id="start_datetime" name="start_datetime"
                           value="<?= h($startValue) ?>" required>
                    <span class="hint">Le R.V ne peut pas démarrer dans le passé.</span>
                    <span class="field-error" id="appointment-start-error"></span>
                </div>
                <div class="field">
                    <label for="location">Lieu</label>
                    <input type="text" id="location" name="location" maxlength="255"
                           value="<?= h($locationValue) ?>" required placeholder="Ex. : Cabinet A - Espace santé">
                    <span class="hint">Entre 2 et 255 caractères.</span>
                    <span class="field-error" id="appointment-location-error"></span>
                </div>
                <div class="field">
                    <label for="notes">Notes (optionnel)</label>
                    <textarea id="notes" name="notes" maxlength="2000" placeholder="Informations complémentaires..."><?= h($notesValue) ?></textarea>
                    <span class="hint">2000 caractères maximum.</span>
                    <span class="field-error" id="appointment-notes-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Créer le R.V' ?></button>
                    <?php if ($isEditing): ?>
                        <a class="btn btn-outline" href="index.php?action=grv_front">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Règles du module</h2><span class="badge">Validation</span></div>
        <ul>
            <li>La date de début d'un nouveau R.V ne peut pas être <strong>dans le passé</strong>.</li>
            <li>Un utilisateur ne peut pas avoir <strong>deux R.V à la même date et heure</strong>.</li>
            <li>La raison et le lieu sont obligatoires ; le filtre est obligatoire.</li>
            <li>Un rappel doit toujours être programmé <strong>avant le début du R.V</strong>.</li>
            <li>Supprimer un R.V <strong>supprime automatiquement ses rappels</strong> (ON DELETE CASCADE).</li>
        </ul>
        <div class="alert alert-info">
            Les contrôles sont effectués en JavaScript pour le confort de saisie, puis de nouveau en PHP côté serveur.
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h2>Mes R.V enregistrés</h2>
        <span class="badge"><?= h(count($appointments)) ?> R.V</span>
    </div>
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
                    <tr><td colspan="9" class="text-center muted">Aucun R.V enregistré. Remplissez le formulaire ci-dessus.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td>#<?= h($appointment->getId()) ?></td>
                            <td><strong><?= h($appointment->getUserName()) ?></strong></td>
                            <td><span class="badge"><?= h($appointment->getFiltre()) ?></span></td>
                            <td><?= h($appointment->getPlats() ?? '—') ?></td>
                            <td><?= h($appointment->getReason()) ?></td>
                            <td><?= h($appointment->getStartDatetime()) ?></td>
                            <td><?= h($appointment->getLocation()) ?></td>
                            <td><?= h($appointment->getReminderCount()) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_front&amp;edit=<?= h($appointment->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=grv_delete"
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
        var form = document.getElementById('appointmentForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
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

            setError('appointment-filtre-error', filtre.length < 1 || filtre.length > 100 ? 'Le filtre doit contenir entre 1 et 100 caractères.' : '');
            setError('appointment-plats-error', plats.length > 255 ? '255 caractères maximum.' : '');
            setError('appointment-reason-error', reason.length < 3 || reason.length > 255 ? 'La raison doit contenir entre 3 et 255 caractères.' : '');
            setError('appointment-notes-error', notes.length > 2000 ? '2000 caractères maximum.' : '');
            setError('appointment-location-error', location.length < 2 || location.length > 255 ? 'Le lieu doit contenir entre 2 et 255 caractères.' : '');
            setError('appointment-start-error', !startOk ? 'Choisissez une date et une heure valides.' : ((past && !unchanged) ? 'La date de début ne peut pas être dans le passé.' : ''));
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
require dirname(__DIR__) . '/layouts/layout.php';
