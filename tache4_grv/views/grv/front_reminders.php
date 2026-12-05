<?php
declare(strict_types=1);

/**
 * Tache 4 — Front Office : CRUD des rappels de l'utilisateur connecté.
 * Le rappel est rattaché à un R.V ; l'utilisateur est déduit du R.V.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$reminders    = $reminders ?? [];
$appointments = $appointments ?? [];
$errors       = $errors ?? [];
$old          = $old ?? [];
$success      = $success ?? '';

$frequencies = GrvController::frequencies();
$statuses    = GrvController::statuses();

$editParam = $_GET['edit'] ?? ($old['id'] ?? 0);
$editId    = is_scalar($editParam) ? (int)$editParam : 0;

$editing = null;
if ($editId > 0) {
    foreach ($reminders as $candidate) {
        if ($candidate->getId() === $editId) {
            $editing = $candidate;
            break;
        }
    }
}
$isEditing  = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'grv_reminder_update' : 'grv_reminder_create';

$rvValue       = $old['rv_id'] ?? ($editing !== null ? (string)$editing->getRvId() : '');
$filtreValue   = $old['filtre'] ?? ($editing !== null ? $editing->getFiltre() : '');
$remindValue   = $old['remind_at']
    ?? ($editing !== null
        ? GrvController::toLocalInput($editing->getRemindAt())
        : date('Y-m-d\TH:i', strtotime('+30 minutes')));
$frequencyValue = $old['frequency'] ?? ($editing !== null ? $editing->getFrequency() : 'once');
$statusValue    = $old['status'] ?? ($editing !== null ? $editing->getStatus() : 'active');

$now             = date('Y-m-d H:i:s');
$activeCount     = 0;
$disabledCount   = 0;
$upcomingRemind  = 0;
foreach ($reminders as $reminder) {
    if ($reminder->getStatus() === 'active') {
        $activeCount++;
    } else {
        $disabledCount++;
    }
    if ($reminder->getRemindAt() >= $now) {
        $upcomingRemind++;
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
        <h1>Mes rappels</h1>
        <p class="muted">Programmez un rappel avant le début d'un de vos R.V.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=grv_front">Mes rendez-vous</a>
</div>

<div class="grid grid-4">
    <div class="stat-card petrol">
        <div class="stat-label">Rappels</div>
        <div class="stat-value"><?= h(count($reminders)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#9200;</span>
    </div>
    <div class="stat-card">
        <div class="stat-label">Actifs</div>
        <div class="stat-value"><?= h($activeCount) ?></div>
        <span class="muted">Statut « Active ».</span>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Désactivés</div>
        <div class="stat-value"><?= h($disabledCount) ?></div>
        <span class="muted">Statut « Désactivée ».</span>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">À venir</div>
        <div class="stat-value"><?= h($upcomingRemind) ?></div>
        <span class="muted">Date de rappel future.</span>
    </div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2><?= $isEditing ? 'Modifier le rappel' : 'Nouveau rappel' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders">Nouveau rappel</a>
            <?php else: ?>
                <span class="badge">Avant le R.V</span>
            <?php endif; ?>
        </div>
        <?php if ($appointments === []): ?>
            <div class="alert alert-info">
                Vous n'avez aucun R.V. <a href="index.php?action=grv_front">Créez d'abord un rendez-vous</a> pour pouvoir programmer un rappel.
            </div>
        <?php endif; ?>
        <form id="reminderForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= h($editId) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="rv_id">R.V concerné</label>
                    <select id="rv_id" name="rv_id" required>
                        <option value="">— Choisir un R.V —</option>
                        <?php foreach ($appointments as $appointment): ?>
                            <option value="<?= h($appointment->getId()) ?>"
                                    data-start="<?= h(GrvController::toLocalInput($appointment->getStartDatetime())) ?>"
                                    <?= (string)$rvValue === (string)$appointment->getId() ? 'selected' : '' ?>>
                                <?= h($appointment->getStartDatetime()) ?> — <?= h($appointment->getReason()) ?> (<?= h($appointment->getFiltre()) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="hint">L'utilisateur du rappel est automatiquement celui du R.V.</span>
                    <span class="field-error" id="reminder-rv-error"></span>
                </div>
                <div class="field">
                    <label for="filtre">Filtre du rappel</label>
                    <input type="text" id="filtre" name="filtre" maxlength="100" list="reminder-filtre-options"
                           value="<?= h($filtreValue) ?>" required placeholder="Ex. : Consultation">
                    <span class="hint">Entre 1 et 100 caractères.</span>
                    <span class="field-error" id="reminder-filtre-error"></span>
                </div>
                <datalist id="reminder-filtre-options">
                    <option value="Consultation"></option>
                    <option value="Suivi"></option>
                    <option value="Urgence"></option>
                    <option value="Contrôle"></option>
                </datalist>
                <div class="field">
                    <label for="remind_at">Date et heure du rappel</label>
                    <input type="datetime-local" id="remind_at" name="remind_at" value="<?= h($remindValue) ?>" required>
                    <span class="hint">Doit être strictement antérieure au début du R.V.</span>
                    <span class="field-error" id="reminder-date-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="frequency">Fréquence</label>
                        <select id="frequency" name="frequency">
                            <?php foreach ($frequencies as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= (string)$frequencyValue === (string)$value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="reminder-frequency-error"></span>
                    </div>
                    <div class="field">
                        <label for="status">Statut</label>
                        <select id="status" name="status">
                            <?php foreach ($statuses as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= (string)$statusValue === (string)$value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="reminder-status-error"></span>
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary" <?= $appointments === [] ? 'disabled' : '' ?>><?= $isEditing ? 'Enregistrer les modifications' : 'Créer le rappel' ?></button>
                    <?php if ($isEditing): ?>
                        <a class="btn btn-outline" href="index.php?action=grv_reminders">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Règles du module</h2><span class="badge">Validation</span></div>
        <ul>
            <li>Le rappel est obligatoirement rattaché à un <strong>R.V de l'utilisateur connecté</strong>.</li>
            <li>La date du rappel doit être <strong>strictement antérieure</strong> au début du R.V.</li>
            <li>Fréquence autorisée : Ponctuel, Quotidien, Hebdomadaire.</li>
            <li>Statut autorisé : Active, Désactivée.</li>
            <li>La liste des rappels utilise une jointure <code>reminders JOIN appointments JOIN users</code>.</li>
            <li>Supprimer le R.V associé supprime aussi le rappel (cascade).</li>
        </ul>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h2>Mes rappels enregistrés</h2>
        <span class="badge"><?= h(count($reminders)) ?> rappel(s)</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Utilisateur</th><th>R.V</th><th>Filtre</th>
                    <th>Rappel</th><th>Fréquence</th><th>Statut</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reminders === []): ?>
                    <tr><td colspan="8" class="text-center muted">Aucun rappel enregistré. Utilisez le formulaire ci-dessus.</td></tr>
                <?php else: ?>
                    <?php foreach ($reminders as $reminder): ?>
                        <tr>
                            <td>#<?= h($reminder->getId()) ?></td>
                            <td><strong><?= h($reminder->getUserName()) ?></strong></td>
                            <td>
                                <span class="badge">#<?= h($reminder->getRvId()) ?></span>
                                <?= h($reminder->getRvReason()) ?>
                                <br><span class="muted">Début : <?= h($reminder->getRvStart()) ?></span>
                            </td>
                            <td><?= h($reminder->getFiltre()) ?></td>
                            <td><?= h($reminder->getRemindAt()) ?></td>
                            <td><span class="badge"><?= h($frequencies[$reminder->getFrequency()] ?? $reminder->getFrequency()) ?></span></td>
                            <td>
                                <span class="badge <?= $reminder->getStatus() === 'active' ? '' : 'muted' ?>">
                                    <?= h($statuses[$reminder->getStatus()] ?? $reminder->getStatus()) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders&amp;edit=<?= h($reminder->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=grv_reminder_delete" data-validate="delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($reminder->getId()) ?>">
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
        var form = document.getElementById('reminderForm');
        if (!form) return;
        var allowedFrequencies = <?= json_encode(array_keys($frequencies), JSON_UNESCAPED_UNICODE) ?>;
        var allowedStatuses = <?= json_encode(array_keys($statuses), JSON_UNESCAPED_UNICODE) ?>;

        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var select = form.elements['rv_id'];
            var rv = select.value;
            var option = select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
            var rawStart = option ? option.getAttribute('data-start') : '';
            var rvStart = rawStart ? new Date(rawStart) : null;
            var filtre = form.elements['filtre'].value.trim();
            var remind = form.elements['remind_at'].value.trim();
            var remindDate = remind ? new Date(remind) : null;
            var remindOk = remindDate !== null && !isNaN(remindDate.getTime());
            var startOk = rvStart !== null && !isNaN(rvStart.getTime());
            var frequency = form.elements['frequency'].value;
            var status = form.elements['status'].value;

            setError('reminder-rv-error', !/^\d+$/.test(rv) || Number(rv) <= 0 ? 'Choisissez un R.V.' : '');
            setError('reminder-filtre-error', filtre.length < 1 || filtre.length > 100 ? 'Le filtre doit contenir entre 1 et 100 caractères.' : '');
            setError('reminder-date-error',
                !remindOk ? 'Choisissez une date et une heure valides.' :
                ((startOk && remindDate.getTime() >= rvStart.getTime()) ? 'Le rappel doit être programmé avant le début du R.V.' : ''));
            setError('reminder-frequency-error', allowedFrequencies.indexOf(frequency) === -1 ? 'Choisissez une fréquence valide.' : '');
            setError('reminder-status-error', allowedStatuses.indexOf(status) === -1 ? 'Choisissez un statut valide.' : '');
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
                if (!window.confirm('Supprimer définitivement ce rappel ?')) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
