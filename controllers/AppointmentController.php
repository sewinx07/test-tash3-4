<?php
declare(strict_types=1);

/**
 * MODULE 4 — Gestion des rendez-vous et des créneaux de consultation.
 * Toutes les requêtes SQL sont centralisées ici ; les modèles restent purement données.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/ConsultationSlotModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/UserModel.php';

final class AppointmentController
{
    private const APPOINTMENT_STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];
    private const SLOT_STATUSES        = ['available', 'booked', 'closed'];

    /* ================================================================
       Helpers privés (flash, redirections, CSRF, dates)
       ================================================================ */

    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect($action);
    }

    private static function succeed(string $action, string $message): void
    {
        $_SESSION['hippocrates_success'] = $message;
        self::redirect($action);
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    /** Analyse une valeur datetime-local (AAAA-MM-JJTHH:mm). */
    private static function parseDateTime(string $value): ?DateTime
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
        if (!$date instanceof DateTime) {
            return null;
        }
        $date->setTime((int)$date->format('H'), (int)$date->format('i'), 0);

        return $date;
    }

    /* ================================================================
       Requêtes de lecture pour les vues
       ================================================================ */

    /** @return array<int, AppointmentModel> */
    public static function myAppointments(int $userId): array
    {
        Security::requireAuth();

        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, u.username AS professional_name, s.duration AS slot_duration
             FROM appointments a
             JOIN users u ON u.id = a.professional_id
             LEFT JOIN consultation_slots s ON s.id = a.slot_id
             WHERE a.patient_id = :uid
             ORDER BY a.appointment_date DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $appointments = [];
        foreach ($stmt->fetchAll() as $row) {
            $appointments[] = AppointmentModel::fromArray($row);
        }
        return $appointments;
    }

    /** @return array<int, ConsultationSlotModel> */
    public static function availableSlots(): array
    {
        Security::requireAuth();

        $stmt = Database::getConnexion()->prepare(
            "SELECT s.*, u.username AS professional_name
             FROM consultation_slots s
             JOIN users u ON u.id = s.professional_id
             WHERE s.status = 'available' AND s.slot_date > NOW()
             ORDER BY s.slot_date ASC"
        );
        $stmt->execute();

        $slots = [];
        foreach ($stmt->fetchAll() as $row) {
            $slots[] = ConsultationSlotModel::fromArray($row);
        }
        return $slots;
    }

    /** @return array<int, array{id:int, username:string}> */
    public static function professionals(): array
    {
        Security::requireAuth();

        $stmt = Database::getConnexion()->prepare(
            "SELECT id, username FROM users
             WHERE role = 'professionnel' AND status = 'active'
             ORDER BY username ASC"
        );
        $stmt->execute();

        $professionals = [];
        foreach ($stmt->fetchAll() as $row) {
            $professionals[] = [
                'id'       => (int)($row['id'] ?? 0),
                'username' => (string)($row['username'] ?? ''),
            ];
        }
        return $professionals;
    }

    /** @return array<int, AppointmentModel> */
    public static function allAppointments(): array
    {
        Security::requireAnyRole('professionnel', 'admin');

        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, pro.username AS professional_name, patient.username AS patient_name, s.duration AS slot_duration
             FROM appointments a
             JOIN users pro ON pro.id = a.professional_id
             JOIN users patient ON patient.id = a.patient_id
             LEFT JOIN consultation_slots s ON s.id = a.slot_id
             ORDER BY a.appointment_date DESC'
        );
        $stmt->execute();

        $appointments = [];
        foreach ($stmt->fetchAll() as $row) {
            $appointments[] = AppointmentModel::fromArray($row);
        }
        return $appointments;
    }

    /**
     * Règle métier avancée : nombre d'annulations par patient (indicateur de fiabilité).
     * @return array<int, int>
     */
    public static function patientCancelCounts(): array
    {
        Security::requireAnyRole('professionnel', 'admin');

        $stmt = Database::getConnexion()->query(
            "SELECT patient_id, COUNT(*) AS nb
             FROM appointments
             WHERE status = 'cancelled'
             GROUP BY patient_id"
        );
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int)$row['patient_id']] = (int)$row['nb'];
        }
        return $counts;
    }

    /** @return array<int, ConsultationSlotModel> */
    public static function allSlots(): array
    {
        Security::requireAnyRole('professionnel', 'admin');

        $stmt = Database::getConnexion()->prepare(
            'SELECT s.*, u.username AS professional_name
             FROM consultation_slots s
             JOIN users u ON u.id = s.professional_id
             ORDER BY s.slot_date ASC'
        );
        $stmt->execute();

        $slots = [];
        foreach ($stmt->fetchAll() as $row) {
            $slots[] = ConsultationSlotModel::fromArray($row);
        }
        return $slots;
    }

    public static function findAppointment(int $id): ?AppointmentModel
    {
        Security::requireAuth();

        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, pro.username AS professional_name, patient.username AS patient_name, s.duration AS slot_duration
             FROM appointments a
             JOIN users pro ON pro.id = a.professional_id
             JOIN users patient ON patient.id = a.patient_id
             LEFT JOIN consultation_slots s ON s.id = a.slot_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : AppointmentModel::fromArray($row);
    }

    /** Vérifie si un créneau actif chevauche l'intervalle [start, start + duration]. */
    private static function hasOverlappingSlot(
        int $professionalId,
        DateTime $start,
        int $duration,
        ?int $excludeSlotId = null
    ): bool {
        $end = (clone $start)->modify('+' . $duration . ' minutes');
        $sql = "SELECT id FROM consultation_slots
                WHERE professional_id = :pro
                  AND status <> 'closed'
                  AND slot_date < :end_dt
                  AND DATE_ADD(slot_date, INTERVAL duration MINUTE) > :start_dt";
        $params = [
            ':pro'      => $professionalId,
            ':end_dt'   => $end->format('Y-m-d H:i:s'),
            ':start_dt' => $start->format('Y-m-d H:i:s'),
        ];
        if ($excludeSlotId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params[':exclude_id'] = $excludeSlotId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    public static function findSlot(int $id): ?ConsultationSlotModel
    {
        Security::requireAuth();

        $stmt = Database::getConnexion()->prepare(
            'SELECT s.*, u.username AS professional_name
             FROM consultation_slots s
             JOIN users u ON u.id = s.professional_id
             WHERE s.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : ConsultationSlotModel::fromArray($row);
    }

    /* ================================================================
       Front Office — réservation, replanification, annulation
       ================================================================ */

    public static function book(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $professionalId = (int)($_POST['professional_id'] ?? 0);
        $slotId         = (int)($_POST['slot_id'] ?? 0);
        $rawDate        = (string)($_POST['appointment_date'] ?? '');
        $reason         = trim((string)($_POST['reason'] ?? ''));
        $date           = self::parseDateTime($rawDate);
        $old            = [
            'professional_id'  => $professionalId,
            'slot_id'          => $slotId,
            'appointment_date' => $rawDate,
            'reason'           => $reason,
        ];
        $errors = [];

        if ($professionalId <= 0) {
            $errors[] = 'Veuillez choisir un professionnel valide.';
        } elseif ($professionalId === Security::currentUserId()) {
            $errors[] = 'Vous ne pouvez pas prendre rendez-vous avec vous-même.';
        }
        if ($slotId <= 0) {
            $errors[] = 'Veuillez choisir un créneau valide.';
        }
        if ($date === null || $date <= new DateTime()) {
            $errors[] = 'La date du rendez-vous doit être dans le futur (AAAA-MM-JJTHH:mm).';
        }
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            $errors[] = 'Le motif doit contenir entre 5 et 255 caractères.';
        }

        $pdo = Database::getConnexion();

        if ($errors === []) {
            $pro = $pdo->prepare(
                "SELECT id FROM users WHERE id = :id AND role = 'professionnel' AND status = 'active' LIMIT 1"
            );
            $pro->execute([':id' => $professionalId]);
            if ($pro->fetch() === false) {
                $errors[] = 'Le professionnel sélectionné n\'est pas disponible.';
            } elseif ($date instanceof DateTime && $status !== 'closed' && self::hasOverlappingSlot($professionalId, $date, $duration)) {
                $errors[] = 'Ce créneau chevauche un créneau déjà planifié pour ce professionnel.';
            }
        }

        if ($errors === []) {
            $slot = $pdo->prepare(
                "SELECT id FROM consultation_slots
                 WHERE id = :id AND professional_id = :pro AND status = 'available' LIMIT 1"
            );
            $slot->execute([':id' => $slotId, ':pro' => $professionalId]);
            if ($slot->fetch() === false) {
                $errors[] = 'Le créneau sélectionné n\'est plus disponible.';
            }
        }

        if ($errors !== []) {
            self::failWith('mod4_appointments', $errors, $old);
        }

        try {
            $pdo->beginTransaction();

            $insert = $pdo->prepare(
                'INSERT INTO appointments (patient_id, professional_id, slot_id, appointment_date, reason, status)
                 VALUES (:patient, :pro, :slot, :date, :reason, :status)'
            );
            $insert->execute([
                ':patient' => Security::currentUserId(),
                ':pro'     => $professionalId,
                ':slot'    => $slotId,
                ':date'    => $date->format('Y-m-d H:i:s'),
                ':reason'  => $reason,
                ':status'  => 'pending',
            ]);

            $reserve = $pdo->prepare(
                "UPDATE consultation_slots SET status = 'booked' WHERE id = :id AND status = 'available'"
            );
            $reserve->execute([':id' => $slotId]);
            if ($reserve->rowCount() !== 1) {
                throw new RuntimeException('Créneau déjà réservé.');
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::failWith('mod4_appointments', ['Impossible de réserver ce rendez-vous. Veuillez réessayer.'], $old);
        }

        self::succeed('mod4_appointments', 'Votre demande de rendez-vous a été enregistrée.');
    }

    public static function reschedule(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id       = (int)($_POST['id'] ?? 0);
        $slotId   = (int)($_POST['slot_id'] ?? 0);
        $rawDate  = (string)($_POST['appointment_date'] ?? '');
        $date     = self::parseDateTime($rawDate);
        $old      = ['id' => $id, 'slot_id' => $slotId, 'appointment_date' => $rawDate];
        $errors   = [];

        if ($id <= 0) {
            $errors[] = 'Identifiant de rendez-vous invalide.';
        }
        if ($date === null || $date <= new DateTime()) {
            $errors[] = 'La nouvelle date doit être dans le futur (AAAA-MM-JJTHH:mm).';
        }

        $appointment = $id > 0 ? self::findAppointment($id) : null;
        if ($appointment === null || $appointment->getPatientId() !== Security::currentUserId()) {
            $errors[] = 'Rendez-vous introuvable.';
        } elseif (!in_array($appointment->getStatus(), ['pending', 'confirmed'], true)) {
            $errors[] = 'Ce rendez-vous ne peut plus être replanifié.';
        }

        if ($errors !== []) {
            self::failWith('mod4_appointments', $errors, $old);
        }

        $oldSlotId = $appointment->getSlotId();
        $pdo       = Database::getConnexion();

        if ($slotId > 0 && $slotId !== $oldSlotId) {
            $slot = $pdo->prepare(
                "SELECT id FROM consultation_slots
                 WHERE id = :id AND professional_id = :pro AND status = 'available' LIMIT 1"
            );
            $slot->execute([':id' => $slotId, ':pro' => $appointment->getProfessionalId()]);
            if ($slot->fetch() === false) {
                self::failWith('mod4_appointments', ['Le nouveau créneau n\'est pas disponible.'], $old);
            }
        }

        try {
            $pdo->beginTransaction();

            $update = $pdo->prepare(
                "UPDATE appointments SET appointment_date = :date, slot_id = :slot
                 WHERE id = :id AND patient_id = :patient AND status IN ('pending', 'confirmed')"
            );
            $update->execute([
                ':date'    => $date->format('Y-m-d H:i:s'),
                ':slot'    => $slotId > 0 ? $slotId : $oldSlotId,
                ':id'      => $id,
                ':patient' => Security::currentUserId(),
            ]);
            if ($update->rowCount() < 1) {
                throw new RuntimeException('Mise à jour impossible.');
            }

            if ($slotId > 0 && $slotId !== $oldSlotId) {
                $reserve = $pdo->prepare(
                    "UPDATE consultation_slots SET status = 'booked' WHERE id = :id AND status = 'available'"
                );
                $reserve->execute([':id' => $slotId]);
                if ($reserve->rowCount() !== 1) {
                    throw new RuntimeException('Créneau déjà réservé.');
                }
                if ($oldSlotId !== null) {
                    $free = $pdo->prepare("UPDATE consultation_slots SET status = 'available' WHERE id = :id");
                    $free->execute([':id' => $oldSlotId]);
                }
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::failWith('mod4_appointments', ['Impossible de replanifier ce rendez-vous.'], $old);
        }

        self::succeed('mod4_appointments', 'Votre rendez-vous a été replanifié.');
    }

    public static function cancel(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod4_appointments', ['Identifiant de rendez-vous invalide.']);
        }

        $appointment = self::findAppointment($id);
        if ($appointment === null || $appointment->getPatientId() !== Security::currentUserId()) {
            self::failWith('mod4_appointments', ['Rendez-vous introuvable.']);
        }
        if (!in_array($appointment->getStatus(), ['pending', 'confirmed'], true)) {
            self::failWith('mod4_appointments', ['Ce rendez-vous ne peut plus être annulé.']);
        }

        // Règle métier simple : pas d'annulation directe à moins de 24h pour un RDV confirmé.
        if ($appointment->getStatus() === 'confirmed') {
            $apptDt = DateTime::createFromFormat('Y-m-d H:i:s', $appointment->getAppointmentDate());
            if ($apptDt instanceof DateTime && ($apptDt->getTimestamp() - time()) < 86400) {
                self::failWith('mod4_appointments', [
                    'Un rendez-vous confirmé ne peut plus être annulé moins de 24 heures avant l\'horaire prévu.',
                ]);
            }
        }

        $pdo = Database::getConnexion();
        try {
            $pdo->beginTransaction();

            $update = $pdo->prepare(
                "UPDATE appointments SET status = 'cancelled'
                 WHERE id = :id AND patient_id = :patient AND status IN ('pending', 'confirmed')"
            );
            $update->execute([':id' => $id, ':patient' => Security::currentUserId()]);
            if ($update->rowCount() < 1) {
                throw new RuntimeException('Annulation impossible.');
            }

            $slotId = $appointment->getSlotId();
            if ($slotId !== null) {
                $free = $pdo->prepare("UPDATE consultation_slots SET status = 'available' WHERE id = :id");
                $free->execute([':id' => $slotId]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::failWith('mod4_appointments', ['Impossible d\'annuler ce rendez-vous.']);
        }

        self::succeed('mod4_appointments', 'Rendez-vous annulé. Le créneau est de nouveau disponible.');
    }

    /* ================================================================
       Espace pro / Admin — CRUD des créneaux et validation
       ================================================================ */

    public static function slotCreate(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $professionalId = (int)($_POST['professional_id'] ?? 0);
        $rawDate        = (string)($_POST['slot_date'] ?? '');
        $duration       = (int)($_POST['duration'] ?? 0);
        $status         = (string)($_POST['status'] ?? 'available');
        $date           = self::parseDateTime($rawDate);
        $old            = [
            'professional_id' => $professionalId,
            'slot_date'       => $rawDate,
            'duration'        => $duration,
            'status'          => $status,
        ];
        $errors = [];

        if ($professionalId <= 0) {
            $errors[] = 'Veuillez choisir un professionnel valide.';
        } elseif ($professionalId === Security::currentUserId()) {
            $errors[] = 'Vous ne pouvez pas prendre rendez-vous avec vous-même.';
        }
        if ($date === null || $date <= new DateTime()) {
            $errors[] = 'La date du créneau doit être dans le futur (AAAA-MM-JJTHH:mm).';
        }
        if ($duration < 10 || $duration > 240) {
            $errors[] = 'La durée doit être comprise entre 10 et 240 minutes.';
        }
        if (!in_array($status, self::SLOT_STATUSES, true)) {
            $errors[] = 'Statut de créneau invalide.';
        }

        $pdo = Database::getConnexion();
        if ($errors === []) {
            $pro = $pdo->prepare(
                "SELECT id FROM users WHERE id = :id AND role = 'professionnel' AND status = 'active' LIMIT 1"
            );
            $pro->execute([':id' => $professionalId]);
            if ($pro->fetch() === false) {
                $errors[] = 'Le professionnel sélectionné n\'est pas disponible.';
            } elseif ($date instanceof DateTime && $status !== 'closed' && self::hasOverlappingSlot($professionalId, $date, $duration)) {
                $errors[] = 'Ce créneau chevauche un créneau déjà planifié pour ce professionnel.';
            }
        }
        if ($errors !== []) {
            self::failWith('mod4_manage', $errors, $old);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO consultation_slots (professional_id, slot_date, duration, status)
             VALUES (:pro, :date, :duration, :status)'
        );
        $stmt->execute([
            ':pro'      => $professionalId,
            ':date'     => $date->format('Y-m-d H:i:s'),
            ':duration' => $duration,
            ':status'   => $status,
        ]);

        self::succeed('mod4_manage', 'Créneau de consultation créé avec succès.');
    }

    public static function slotUpdate(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $id             = (int)($_POST['id'] ?? 0);
        $professionalId = (int)($_POST['professional_id'] ?? 0);
        $rawDate        = (string)($_POST['slot_date'] ?? '');
        $duration       = (int)($_POST['duration'] ?? 0);
        $status         = (string)($_POST['status'] ?? 'available');
        $date           = self::parseDateTime($rawDate);
        $errors         = [];

        if ($id <= 0) {
            $errors[] = 'Identifiant de créneau invalide.';
        }
        if ($professionalId <= 0) {
            $errors[] = 'Veuillez choisir un professionnel valide.';
        } elseif ($professionalId === Security::currentUserId()) {
            $errors[] = 'Vous ne pouvez pas prendre rendez-vous avec vous-même.';
        }
        if ($date === null) {
            $errors[] = 'Date du créneau invalide (AAAA-MM-JJTHH:mm).';
        }
        if ($duration < 10 || $duration > 240) {
            $errors[] = 'La durée doit être comprise entre 10 et 240 minutes.';
        }
        if (!in_array($status, self::SLOT_STATUSES, true)) {
            $errors[] = 'Statut de créneau invalide.';
        }
        if ($errors === [] && $date instanceof DateTime && $status !== 'closed' && self::hasOverlappingSlot($professionalId, $date, $duration, $id)) {
            $errors[] = 'Ce créneau chevauche un autre créneau existant pour ce professionnel.';
        }
        if ($errors !== []) {
            self::failWith('mod4_manage', $errors);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE consultation_slots
             SET professional_id = :pro, slot_date = :date, duration = :duration, status = :status
             WHERE id = :id'
        );
        $stmt->execute([
            ':pro'      => $professionalId,
            ':date'     => $date->format('Y-m-d H:i:s'),
            ':duration' => $duration,
            ':status'   => $status,
            ':id'       => $id,
        ]);

        self::succeed('mod4_manage', 'Créneau mis à jour.');
    }

    public static function slotDelete(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod4_manage', ['Identifiant de créneau invalide.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM consultation_slots WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::succeed('mod4_manage', 'Créneau supprimé.');
    }

    /**
     * Règle métier avancée : génération en lot de créneaux sur une journée,
     * avec détection automatique des chevauchements.
     */
    public static function slotBatchCreate(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $professionalId = (int)($_POST['professional_id'] ?? 0);
        $batchDate      = trim((string)($_POST['batch_date'] ?? ''));
        $startTime      = trim((string)($_POST['start_time'] ?? ''));
        $endTime        = trim((string)($_POST['end_time'] ?? ''));
        $duration       = (int)($_POST['duration'] ?? 30);
        $errors         = [];

        if ($professionalId <= 0) {
            $errors[] = 'Veuillez choisir un professionnel valide.';
        }
        $startDt = DateTime::createFromFormat('Y-m-d H:i', $batchDate . ' ' . $startTime);
        $endDt   = DateTime::createFromFormat('Y-m-d H:i', $batchDate . ' ' . $endTime);
        if (!$startDt instanceof DateTime || !$endDt instanceof DateTime) {
            $errors[] = 'Date ou horaires invalides.';
        } elseif ($startDt <= new DateTime()) {
            $errors[] = 'L\'heure de début du lot doit être dans le futur.';
        } elseif ($endDt <= $startDt) {
            $errors[] = 'L\'heure de fin doit être postérieure à l\'heure de début.';
        }
        if ($duration < 15 || $duration > 120) {
            $errors[] = 'La durée unitaire du lot doit être comprise entre 15 et 120 minutes.';
        }

        $pdo = Database::getConnexion();
        if ($errors === []) {
            $pro = $pdo->prepare(
                "SELECT id FROM users WHERE id = :id AND role = 'professionnel' AND status = 'active' LIMIT 1"
            );
            $pro->execute([':id' => $professionalId]);
            if ($pro->fetch() === false) {
                $errors[] = 'Le professionnel sélectionné n\'est pas disponible.';
            }
        }
        if ($errors !== []) {
            self::failWith('mod4_manage', $errors);
        }

        $created = 0;
        $skipped = 0;
        $cursor  = clone $startDt;
        $insert  = $pdo->prepare(
            "INSERT INTO consultation_slots (professional_id, slot_date, duration, status)
             VALUES (:pro, :date, :duration, 'available')"
        );

        while (true) {
            $slotEnd = (clone $cursor)->modify('+' . $duration . ' minutes');
            if ($slotEnd > $endDt || ($created + $skipped) >= 24) {
                break;
            }
            if (self::hasOverlappingSlot($professionalId, $cursor, $duration)) {
                $skipped++;
            } else {
                $insert->execute([
                    ':pro'      => $professionalId,
                    ':date'     => $cursor->format('Y-m-d H:i:s'),
                    ':duration' => $duration,
                ]);
                $created++;
            }
            $cursor = $slotEnd;
        }

        if ($created === 0) {
            self::failWith('mod4_manage', ['Aucun créneau n\'a pu être généré (intervalle trop court ou conflits existants).']);
        }
        $msg = $created . ' créneau(x) généré(s)';
        if ($skipped > 0) {
            $msg .= ' (' . $skipped . ' ignoré(s) pour cause de chevauchement)';
        }
        self::succeed('mod4_manage', $msg . '.');
    }

    public static function appointmentStatus(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $notes  = trim((string)($_POST['follow_up_notes'] ?? ''));
        $errors = [];

        if ($id <= 0) {
            $errors[] = 'Identifiant de rendez-vous invalide.';
        }
        if (!in_array($status, self::APPOINTMENT_STATUSES, true)) {
            $errors[] = 'Statut de rendez-vous invalide.';
        }
        if (mb_strlen($notes) > 2000) {
            $errors[] = 'Les notes de suivi ne peuvent pas dépasser 2000 caractères.';
        }

        if ($errors !== []) {
            self::failWith('mod4_manage', $errors);
        }

        $appointment = self::findAppointment($id);
        if ($appointment === null) {
            self::failWith('mod4_manage', ['Rendez-vous introuvable.']);
        }

        $pdo = Database::getConnexion();
        try {
            $pdo->beginTransaction();

            $update = $pdo->prepare(
                'UPDATE appointments SET status = :status, follow_up_notes = :notes WHERE id = :id'
            );
            $update->execute([
                ':status' => $status,
                ':notes'  => $notes === '' ? null : $notes,
                ':id'     => $id,
            ]);

            $slotId = $appointment->getSlotId();
            if ($slotId !== null && $status === 'cancelled') {
                $free = $pdo->prepare("UPDATE consultation_slots SET status = 'available' WHERE id = :id");
                $free->execute([':id' => $slotId]);
            } elseif ($slotId !== null && $status === 'confirmed') {
                $reserve = $pdo->prepare("UPDATE consultation_slots SET status = 'booked' WHERE id = :id");
                $reserve->execute([':id' => $slotId]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::failWith('mod4_manage', ['Impossible de mettre à jour ce rendez-vous.']);
        }

        self::succeed('mod4_manage', 'Statut du rendez-vous mis à jour.');
    }
}
