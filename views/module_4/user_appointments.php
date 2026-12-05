<?php
declare(strict_types=1);

/**
 * MODULE 4 — Vue Front Office : réservation et historique des rendez-vous (style Medilab).
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$appointments  = $appointments ?? [];
$slots         = $slots ?? [];
$professionals = $professionals ?? [];
$errors        = $errors ?? [];
$old           = $old ?? [];
$success       = $success ?? '';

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
        <p class="muted">Réservez un créneau avec un professionnel et suivez l'historique de vos consultations.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=mod1_profile">Mon profil santé</a>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Prendre rendez-vous</h2>
        <form id="bookingForm" method="post" action="index.php?action=mod4_appointment_book" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="professional_id">Professionnel</label>
                    <select id="professional_id" name="professional_id">
                        <option value="">— Choisir un professionnel —</option>
                        <?php foreach ($professionals as $professional): ?>
                            <option value="<?= h($professional['id']) ?>" <?= (string)($old['professional_id'] ?? '') === (string)$professional['id'] ? 'selected' : '' ?>>
                                <?= h($professional['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="booking-pro-error"></span>
                </div>
                <div class="field">
                    <label for="slot_id">Créneau disponible</label>
                    <select id="slot_id" name="slot_id">
                        <option value="">— Choisir un créneau —</option>
                        <?php foreach ($slots as $slot): ?>
                            <option value="<?= h($slot->getId()) ?>" <?= (string)($old['slot_id'] ?? '') === (string)$slot->getId() ? 'selected' : '' ?>>
                                <?= h($slot->getSlotDate()) ?> &middot; <?= h($slot->getDuration()) ?> min
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="booking-slot-error"></span>
                </div>
                <div class="field">
                    <label for="appointment_date">Date et heure souhaitées</label>
                    <input type="datetime-local" id="appointment_date" name="appointment_date" value="<?= h($old['appointment_date'] ?? '') ?>">
                    <span class="hint">Choisissez une date postérieure à l'heure actuelle.</span>
                    <span class="field-error" id="booking-date-error"></span>
                </div>
                <div class="field">
                    <label for="reason">Motif de la consultation</label>
                    <input type="text" id="reason" name="reason" maxlength="255" value="<?= h($old['reason'] ?? '') ?>" placeholder="Ex. : suivi, douleurs, bilan...">
                    <span class="field-error" id="booking-reason-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Demander ce rendez-vous</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Comment ça marche ?</h2>
        <ul>
            <li>Sélectionnez un professionnel puis un créneau encore disponible.</li>
            <li>Indiquez une date future et un motif de 5 à 255 caractères.</li>
            <li>Votre demande est enregistrée avec le statut <span class="badge pending">En attente</span>.</li>
            <li>Le professionnel confirme la consultation ; vous pouvez annuler avant cette étape.</li>
        </ul>
        <div class="alert alert-info">
            Créneaux actuellement proposés : <strong><?= h(count($slots)) ?></strong>. Si aucun créneau ne vous convient, revenez plus tard.
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h2>Historique de mes rendez-vous</h2>
        <span class="badge"><?= h(count($appointments)) ?> rendez-vous</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Professionnel</th><th>Date</th><th>Motif</th><th>Statut</th><th>Notes de suivi</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($appointments === []): ?>
                    <tr><td colspan="7" class="empty-state">
                        <div class="icon-badge" aria-hidden="true">&#128197;</div>
                        <p>Aucun rendez-vous pour le moment. Réservez votre premier créneau ci-dessus.</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php /** @var AppointmentModel $appointment */ ?>
                        <tr>
                            <td>#<?= h($appointment->getId()) ?></td>
                            <td><strong><?= h($appointment->getProfessionalName() !== '' ? $appointment->getProfessionalName() : '—') ?></strong></td>
                            <td><?= h($appointment->getAppointmentDate()) ?></td>
                            <td><?= h($appointment->getReason()) ?></td>
                            <td><span class="badge <?= h($appointment->getStatus()) ?>"><?= h($appointment->getStatus()) ?></span></td>
                            <td><?= h($appointment->getFollowUpNotes() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <?php if (in_array($appointment->getStatus(), ['pending', 'confirmed'], true)): ?>
                                        <form id="rescheduleForm-<?= h($appointment->getId()) ?>" data-id="<?= h($appointment->getId()) ?>" class="inline-form" method="post" action="index.php?action=mod4_appointment_reschedule" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= h($appointment->getId()) ?>">
                                            <input type="datetime-local" name="appointment_date" value="<?= h(str_replace(' ', 'T', substr($appointment->getAppointmentDate(), 0, 16))) ?>" aria-label="Nouvelle date du rendez-vous">
                                            <select name="slot_id" aria-label="Nouveau créneau">
                                                <option value="0">Conserver le créneau</option>
                                                <?php foreach ($slots as $slot): ?>
                                                    <option value="<?= h($slot->getId()) ?>"><?= h($slot->getSlotDate()) ?> &middot; <?= h($slot->getDuration()) ?> min</option>
                                                <?php endforeach; ?>
                                            </select>
                                            <span class="field-error" id="reschedule-date-error-<?= h($appointment->getId()) ?>"></span>
                                            <button type="submit" class="btn btn-sm btn-warning">Replanifier</button>
                                        </form>
                                        <form id="cancelForm-<?= h($appointment->getId()) ?>" data-id="<?= h($appointment->getId()) ?>" class="inline-form" method="post" action="index.php?action=mod4_appointment_cancel" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= h($appointment->getId()) ?>">
                                            <span class="field-error" id="cancel-error-<?= h($appointment->getId()) ?>"></span>
                                            <button type="submit" class="btn btn-sm btn-danger">Annuler</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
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

        var booking = document.getElementById('bookingForm');
        if (booking) {
            booking.addEventListener('submit', function (event) {
                var ok = true;
                var professional = booking.elements['professional_id'].value;
                var slot = booking.elements['slot_id'].value;
                var date = booking.elements['appointment_date'].value;
                var reason = booking.elements['reason'].value.trim();

                ok = setError('booking-pro-error', professional === '' ? "Choisissez un professionnel." : '') && ok;
                ok = setError('booking-slot-error', slot === '' ? "Choisissez un créneau disponible." : '') && ok;
                ok = setError('booking-date-error', !isFuture(date) ? "La date doit être dans le futur." : '') && ok;
                ok = setError('booking-reason-error', reason.length < 5 || reason.length > 255 ? "Le motif doit contenir 5 à 255 caractères." : '') && ok;

                if (!ok) event.preventDefault();
            });
        }

        document.querySelectorAll('form[id^="rescheduleForm-"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.getAttribute('data-id');
                var date = form.elements['appointment_date'].value;
                var ok = setError('reschedule-date-error-' + id, !isFuture(date) ? "Choisissez une date future." : '');
                if (!ok) event.preventDefault();
            });
        });

        document.querySelectorAll('form[id^="cancelForm-"]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.getAttribute('data-id');
                var valid = form.elements['id'].value !== '';
                var ok = setError('cancel-error-' + id, valid ? '' : "Identifiant invalide.");
                if (!ok || !window.confirm("Annuler ce rendez-vous ? Le créneau sera libéré.")) {
                    event.preventDefault();
                }
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
