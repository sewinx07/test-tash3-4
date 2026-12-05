<?php
declare(strict_types=1);

/**
 * MODULE 4 — Vue Espace professionnel / Administration : création de créneaux
 * et validation des consultations. Le layout est choisi selon le rôle.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$appointments  = $appointments ?? [];
$slots         = $slots ?? [];
$professionals = $professionals ?? [];
$isAdmin       = $isAdmin ?? false;
$errors        = $errors ?? [];
$old           = $old ?? [];
$success       = $success ?? '';

$proNames = [];
foreach ($professionals as $professional) {
    $proNames[(int)$professional['id']] = (string)$professional['username'];
}

$pendingCount   = 0;
$confirmedCount = 0;
foreach ($appointments as $appointment) {
    if ($appointment->getStatus() === 'pending') {
        $pendingCount++;
    } elseif ($appointment->getStatus() === 'confirmed') {
        $confirmedCount++;
    }
}
$availableSlots = 0;
foreach ($slots as $slot) {
    if ($slot->getStatus() === 'available') {
        $availableSlots++;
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
    <div class="stat-card petrol"><div class="stat-label">Consultations</div><div class="stat-value"><?= h(count($appointments)) ?></div><span class="stat-icon">&#128197;</span></div>
    <div class="stat-card warning"><div class="stat-label">En attente</div><div class="stat-value"><?= h($pendingCount) ?></div><span class="stat-icon">&#9203;</span></div>
    <div class="stat-card"><div class="stat-label">Confirmées</div><div class="stat-value"><?= h($confirmedCount) ?></div><span class="stat-icon">&#9989;</span></div>
    <div class="stat-card anthracite"><div class="stat-label">Créneaux libres</div><div class="stat-value"><?= h($availableSlots) ?></div><span class="stat-icon">&#128336;</span></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header"><h2>Créer un créneau</h2><span class="badge"><?= h($isAdmin ? 'Administration' : 'Espace pro') ?></span></div>
        <form id="slotCreateForm" method="post" action="index.php?action=mod4_slot_create" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="create_professional_id">Professionnel</label>
                    <select id="create_professional_id" name="professional_id">
                        <option value="">— Choisir un professionnel —</option>
                        <?php foreach ($professionals as $professional): ?>
                            <option value="<?= h($professional['id']) ?>" <?= (string)($old['professional_id'] ?? '') === (string)$professional['id'] ? 'selected' : '' ?>>
                                <?= h($professional['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="create-pro-error"></span>
                </div>
                <div class="field">
                    <label for="create_slot_date">Date et heure du créneau</label>
                    <input type="datetime-local" id="create_slot_date" name="slot_date" value="<?= h($old['slot_date'] ?? '') ?>">
                    <span class="field-error" id="create-date-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="create_duration">Durée (minutes)</label>
                        <input type="number" id="create_duration" name="duration" min="10" max="240" value="<?= h($old['duration'] ?? 30) ?>">
                        <span class="field-error" id="create-duration-error"></span>
                    </div>
                    <div class="field">
                        <label for="create_status">Statut</label>
                        <select id="create_status" name="status">
                            <?php foreach (['available' => 'Disponible', 'booked' => 'Réservé', 'closed' => 'Fermé'] as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= ($old['status'] ?? 'available') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="create-status-error"></span>
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Créer le créneau</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Validation des consultations</h2></div>
        <p>Le statut de chaque rendez-vous se met à jour automatiquement dès que vous modifiez la liste déroulante.</p>
        <ul>
            <li><span class="badge pending">En attente</span> — demande reçue, à instruire.</li>
            <li><span class="badge confirmed">Confirmé</span> — créneau réservé pour le patient.</li>
            <li><span class="badge completed">Terminé</span> — consultation effectuée.</li>
            <li><span class="badge cancelled">Annulé</span> — créneau libéré automatiquement.</li>
        </ul>
        <div class="alert alert-info">
            Les notes de suivi (2000 caractères maximum) sont enregistrées en même temps que le statut.
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h2>Toutes les consultations</h2><span class="badge"><?= h(count($appointments)) ?></span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Patient</th><th>Professionnel</th><th>Date</th><th>Motif</th><th>Statut</th><th>Notes de suivi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($appointments === []): ?>
                    <tr><td colspan="7" class="text-center muted">Aucune consultation enregistrée.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php /** @var AppointmentModel $appointment */ ?>
                        <tr>
                            <td>#<?= h($appointment->getId()) ?></td>
                            <td><strong><?= h($appointment->getPatientName() !== '' ? $appointment->getPatientName() : '—') ?></strong></td>
                            <td><?= h($appointment->getProfessionalName() !== '' ? $appointment->getProfessionalName() : '—') ?></td>
                            <td><?= h($appointment->getAppointmentDate()) ?></td>
                            <td><?= h($appointment->getReason()) ?></td>
                            <td>
                                <form id="statusForm-<?= h($appointment->getId()) ?>" data-id="<?= h($appointment->getId()) ?>" class="inline-form" method="post" action="index.php?action=mod4_appointment_status" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= h($appointment->getId()) ?>">
                                    <select name="status" class="badge" onchange="this.form.submit()" aria-label="Statut du rendez-vous <?= h($appointment->getId()) ?>">
                                        <?php foreach (['pending' => 'En attente', 'confirmed' => 'Confirmé', 'completed' => 'Terminé', 'cancelled' => 'Annulé'] as $value => $label): ?>
                                            <option value="<?= h($value) ?>" <?= $appointment->getStatus() === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <span class="field-error" id="status-notes-error-<?= h($appointment->getId()) ?>"></span>
                                <input type="text" form="statusForm-<?= h($appointment->getId()) ?>" name="follow_up_notes" maxlength="2000" value="<?= h($appointment->getFollowUpNotes() ?? '') ?>" placeholder="Notes de suivi" aria-label="Notes de suivi du rendez-vous <?= h($appointment->getId()) ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h2>Gestion des créneaux</h2><span class="badge"><?= h(count($slots)) ?> créneau(x)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Professionnel</th><th>Date</th><th>Durée</th><th>Statut</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($slots === []): ?>
                    <tr><td colspan="6" class="text-center muted">Aucun créneau planifié.</td></tr>
                <?php else: ?>
                    <?php foreach ($slots as $slot): ?>
                        <?php /** @var ConsultationSlotModel $slot */ ?>
                        <?php $slotProfessional = $proNames[$slot->getProfessionalId()] ?? ('#' . $slot->getProfessionalId()); ?>
                        <tr>
                            <td>#<?= h($slot->getId()) ?></td>
                            <td><?= h($slotProfessional) ?></td>
                            <td>
                                <form id="slotForm-<?= h($slot->getId()) ?>" data-id="<?= h($slot->getId()) ?>" class="inline-form" method="post" action="index.php?action=mod4_slot_update" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= h($slot->getId()) ?>">
                                    <select name="professional_id" aria-label="Professionnel du créneau <?= h($slot->getId()) ?>">
                                        <?php foreach ($professionals as $professional): ?>
                                            <option value="<?= h($professional['id']) ?>" <?= $slot->getProfessionalId() === (int)$professional['id'] ? 'selected' : '' ?>><?= h($professional['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="datetime-local" name="slot_date" value="<?= h(str_replace(' ', 'T', substr($slot->getSlotDate(), 0, 16))) ?>" aria-label="Date du créneau <?= h($slot->getId()) ?>">
                                    <span class="field-error" id="slot-date-error-<?= h($slot->getId()) ?>"></span>
                                    <input type="number" name="duration" min="10" max="240" value="<?= h($slot->getDuration()) ?>" aria-label="Durée du créneau <?= h($slot->getId()) ?>">
                                    <span class="field-error" id="slot-duration-error-<?= h($slot->getId()) ?>"></span>
                                    <select name="status" class="badge" aria-label="Statut du créneau <?= h($slot->getId()) ?>">
                                        <?php foreach (['available' => 'Disponible', 'booked' => 'Réservé', 'closed' => 'Fermé'] as $value => $label): ?>
                                            <option value="<?= h($value) ?>" <?= $slot->getStatus() === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td><span class="badge <?= h($slot->getStatus()) ?>"><?= h($slot->getStatus()) ?></span></td>
                            <td>
                                <div class="actions">
                                    <button type="submit" form="slotForm-<?= h($slot->getId()) ?>" class="btn btn-sm btn-warning">Enregistrer</button>
                                    <form id="slotDeleteForm-<?= h($slot->getId()) ?>" data-id="<?= h($slot->getId()) ?>" class="inline-form" method="post" action="index.php?action=mod4_slot_delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($slot->getId()) ?>">
                                        <span class="field-error" id="slot-delete-error-<?= h($slot->getId()) ?>"></span>
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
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
        function setError(id, message) {
            var el = document.getElementById(id);
            if (el) el.textContent = message;
            return message === '';
        }

        function isFuture(value) {
            if (!value) return false;
            var parsed = new Date(value);
            return !isNaN(parsed.getTime()) && parsed.getTime() > Date.now();
        }

        function validDuration(value) {
            var duration = Number(value);
            return value !== '' && !isNaN(duration) && duration >= 10 && duration <= 240;
        }

        var createForm = document.getElementById('slotCreateForm');
        if (createForm) {
            createForm.addEventListener('submit', function (event) {
                var ok = true;
                var professional = createForm.elements['professional_id'].value;
                var date = createForm.elements['slot_date'].value;
                var duration = createForm.elements['duration'].value;
                var status = createForm.elements['status'].value;

                ok = setError('create-pro-error', professional === '' ? "Choisissez un professionnel." : '') && ok;
                ok = setError('create-date-error', !isFuture(date) ? "Choisissez une date future." : '') && ok;
                ok = setError('create-duration-error', !validDuration(duration) ? "Durée entre 10 et 240 minutes." : '') && ok;
                ok = setError('create-status-error', status === '' ? "Choisissez un statut." : '') && ok;

                if (!ok) event.preventDefault();
            });
        }

        document.querySelectorAll('form[id^="statusForm-"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.getAttribute('data-id');
                var notes = form.elements['follow_up_notes'].value;
                var ok = setError('status-notes-error-' + id, notes.length > 2000 ? "2000 caractères maximum." : '');
                if (!ok) event.preventDefault();
            });
        });

        document.querySelectorAll('form[id^="slotForm-"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.getAttribute('data-id');
                var ok = true;
                ok = setError('slot-date-error-' + id, form.elements['slot_date'].value === '' ? "Choisissez une date." : '') && ok;
                ok = setError('slot-duration-error-' + id, !validDuration(form.elements['duration'].value) ? "Durée entre 10 et 240 minutes." : '') && ok;
                if (!ok) event.preventDefault();
            });
        });

        document.querySelectorAll('form[id^="slotDeleteForm-"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.getAttribute('data-id');
                var valid = form.elements['id'].value !== '';
                var ok = setError('slot-delete-error-' + id, valid ? '' : "Identifiant invalide.");
                if (!ok || !window.confirm("Supprimer définitivement ce créneau ?")) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
if (!empty($isAdmin)) {
    require dirname(__DIR__) . '/layouts/layout_admin.php';
} else {
    require dirname(__DIR__) . '/layouts/layout_pro.php';
}
