<?php
declare(strict_types=1);

/**
 * Tache 4 — Rendez-vous (R.V) et rappels.
 *
 * Toute la logique métier, les validations serveur et les requêtes SQL sont
 * centralisées ici. Les modèles restent purement orientés données.
 * Les méthodes `$isAdmin = false` travaillent sur les données de l'utilisateur
 * connecté ; `$isAdmin = true` autorise l'administrateur à gérer tous les
 * utilisateurs depuis le Back Office.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ReminderModel.php';

final class GrvController
{
    /** Fréquences autorisées (clé stockée en base, libellé affiché). */
    public const FREQUENCIES = [
        'once'   => 'Ponctuel',
        'daily'  => 'Quotidien',
        'weekly' => 'Hebdomadaire',
    ];

    /** Statuts autorisés (clé stockée en base, libellé affiché). */
    public const STATUSES = [
        'active'   => 'Active',
        'disabled' => 'Désactivée',
    ];

    /* ================================================================
       Helpers privés (flash messages, redirections, CSRF, dates)
       ================================================================ */

    private static function redirect(string $action, array $query = []): void
    {
        $url = 'index.php?action=' . rawurlencode($action);
        foreach ($query as $key => $value) {
            $url .= '&' . rawurlencode((string)$key) . '=' . rawurlencode((string)$value);
        }
        header('Location: ' . $url);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = [], array $query = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect($action, $query);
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

    /** Analyse une valeur datetime-local (AAAA-MM-JJTHH:mm) ou SQL. */
    private static function parseDateTime(string $value): ?DateTime
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = DateTime::createFromFormat($format, $value);
            $last = DateTime::getLastErrors();
            if ($date instanceof DateTime && (!is_array($last) || ($last['warning_count'] === 0 && $last['error_count'] === 0))) {
                $date->setTime((int)$date->format('H'), (int)$date->format('i'), 0);
                return $date;
            }
        }

        return null;
    }

    private static function localDateTime(string $sqlDateTime): string
    {
        return str_replace(' ', 'T', substr($sqlDateTime, 0, 16));
    }

    /** « Maintenant » arrondi à la minute, pour tolérer la minute en cours. */
    private static function nowToMinute(): DateTime
    {
        $now = new DateTime();
        $now->setTime((int)$now->format('H'), (int)$now->format('i'), 0);
        return $now;
    }

    /* ================================================================
       Requêtes de lecture pour les vues (SQL + jointures uniquement ici)
       ================================================================ */

    /** @return array<int, UserModel> */
    public static function allUsers(): array
    {
        $stmt  = Database::getConnexion()->query('SELECT * FROM users ORDER BY username ASC');
        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return $users;
    }

    public static function findUser(int $id): ?UserModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : UserModel::fromArray($row);
    }

    /** @return array<int, AppointmentModel> */
    public static function myAppointments(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, u.username AS user_name,
                    (SELECT COUNT(*) FROM reminders r WHERE r.rv_id = a.id) AS reminder_count
             FROM appointments a
             JOIN users u ON u.id = a.user_id
             WHERE a.user_id = :uid
             ORDER BY a.start_datetime DESC, a.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $appointments = [];
        foreach ($stmt->fetchAll() as $row) {
            $appointments[] = AppointmentModel::fromArray($row);
        }
        return $appointments;
    }

    /** @return array<int, AppointmentModel> */
    public static function allAppointments(): array
    {
        $stmt = Database::getConnexion()->query(
            'SELECT a.*, u.username AS user_name,
                    (SELECT COUNT(*) FROM reminders r WHERE r.rv_id = a.id) AS reminder_count
             FROM appointments a
             JOIN users u ON u.id = a.user_id
             ORDER BY a.start_datetime DESC, a.id DESC'
        );

        $appointments = [];
        foreach ($stmt->fetchAll() as $row) {
            $appointments[] = AppointmentModel::fromArray($row);
        }
        return $appointments;
    }

    public static function findAppointment(int $id, ?int $userId = null): ?AppointmentModel
    {
        $sql    = 'SELECT a.*, u.username AS user_name,
                          (SELECT COUNT(*) FROM reminders r WHERE r.rv_id = a.id) AS reminder_count
                   FROM appointments a
                   JOIN users u ON u.id = a.user_id
                   WHERE a.id = :id';
        $params = [':id' => $id];
        if ($userId !== null) {
            $sql .= ' AND a.user_id = :uid';
            $params[':uid'] = $userId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : AppointmentModel::fromArray($row);
    }

    /** R.V disponibles pour le sélecteur du formulaire de rappel (Front Office). */
    public static function appointmentsForUser(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT a.*, u.username AS user_name,
                    (SELECT COUNT(*) FROM reminders r WHERE r.rv_id = a.id) AS reminder_count
             FROM appointments a
             JOIN users u ON u.id = a.user_id
             WHERE a.user_id = :uid
             ORDER BY a.start_datetime DESC, a.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $appointments = [];
        foreach ($stmt->fetchAll() as $row) {
            $appointments[] = AppointmentModel::fromArray($row);
        }
        return $appointments;
    }

    /** @return array<int, ReminderModel> */
    public static function myReminders(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT r.*, u.username AS user_name,
                    a.start_datetime AS rv_start, a.reason AS rv_reason
             FROM reminders r
             JOIN users u ON u.id = r.user_id
             JOIN appointments a ON a.id = r.rv_id
             WHERE r.user_id = :uid
             ORDER BY r.remind_at DESC, r.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $reminders = [];
        foreach ($stmt->fetchAll() as $row) {
            $reminders[] = ReminderModel::fromArray($row);
        }
        return $reminders;
    }

    /** @return array<int, ReminderModel> */
    public static function allReminders(): array
    {
        $stmt = Database::getConnexion()->query(
            'SELECT r.*, u.username AS user_name,
                    a.start_datetime AS rv_start, a.reason AS rv_reason
             FROM reminders r
             JOIN users u ON u.id = r.user_id
             JOIN appointments a ON a.id = r.rv_id
             ORDER BY r.remind_at DESC, r.id DESC'
        );

        $reminders = [];
        foreach ($stmt->fetchAll() as $row) {
            $reminders[] = ReminderModel::fromArray($row);
        }
        return $reminders;
    }

    public static function findReminder(int $id, ?int $userId = null): ?ReminderModel
    {
        $sql    = 'SELECT r.*, u.username AS user_name,
                          a.start_datetime AS rv_start, a.reason AS rv_reason
                   FROM reminders r
                   JOIN users u ON u.id = r.user_id
                   JOIN appointments a ON a.id = r.rv_id
                   WHERE r.id = :id';
        $params = [':id' => $id];
        if ($userId !== null) {
            $sql .= ' AND r.user_id = :uid';
            $params[':uid'] = $userId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : ReminderModel::fromArray($row);
    }

    /* ================================================================
       Validations serveur
       ================================================================ */

    /**
     * @param array<string, mixed> $post
     * @return array{errors:array<int,string>, user_id:int, filtre:string, plats:string, reason:string, notes:string, start_datetime:string, location:string}
     */
    private static function validateAppointmentInput(array $post, bool $isAdmin, int $sessionUserId, ?AppointmentModel $existing): array
    {
        $errors = [];
        $userId = $isAdmin ? (int)($post['user_id'] ?? 0) : $sessionUserId;

        if ($isAdmin && ($userId <= 0 || self::findUser($userId) === null)) {
            $errors[] = 'Veuillez sélectionner un utilisateur valide.';
        }

        $filtre       = trim((string)($post['filtre'] ?? ''));
        $filtreLength = mb_strlen($filtre);
        if ($filtreLength < 1 || $filtreLength > 100) {
            $errors[] = 'Le filtre doit contenir entre 1 et 100 caractères.';
        }

        $plats = trim((string)($post['plats'] ?? ''));
        if (mb_strlen($plats) > 255) {
            $errors[] = 'Les plats ne peuvent pas dépasser 255 caractères.';
        }

        $reason       = trim((string)($post['reason'] ?? ''));
        $reasonLength = mb_strlen($reason);
        if ($reasonLength < 3 || $reasonLength > 255) {
            $errors[] = 'La raison doit contenir entre 3 et 255 caractères.';
        }

        $notes = trim((string)($post['notes'] ?? ''));
        if (mb_strlen($notes) > 2000) {
            $errors[] = 'Les notes ne peuvent pas dépasser 2000 caractères.';
        }

        $rawStart = trim((string)($post['start_datetime'] ?? ''));
        $start    = self::parseDateTime($rawStart);
        $startSql = '';
        if ($start === null) {
            $errors[] = 'La date et l\'heure de début doivent être valides (format AAAA-MM-JJTHH:mm).';
        } else {
            $startSql = $start->format('Y-m-d H:i:s');

            // Règle : un R.V ne peut pas démarrer dans le passé.
            // En modification, une date inchangée reste acceptée (R.V historique).
            $startChanged = $existing === null || $existing->getStartDatetime() !== $startSql;
            if ($startChanged && $start < self::nowToMinute()) {
                $errors[] = 'La date de début du R.V ne peut pas être dans le passé.';
            }
        }

        $location       = trim((string)($post['location'] ?? ''));
        $locationLength = mb_strlen($location);
        if ($locationLength < 2 || $locationLength > 255) {
            $errors[] = 'Le lieu doit contenir entre 2 et 255 caractères.';
        }

        // Règle : pas deux R.V pour le même utilisateur à la même date/heure.
        if ($startSql !== '' && $userId > 0 && self::appointmentClash($userId, $startSql, $existing?->getId())) {
            $errors[] = 'Cet utilisateur a déjà un R.V à cette date et à cette heure.';
        }

        return [
            'errors'         => $errors,
            'user_id'        => $userId,
            'filtre'         => $filtre,
            'plats'          => $plats,
            'reason'         => $reason,
            'notes'          => $notes,
            'start_datetime' => $startSql,
            'location'       => $location,
        ];
    }

    /** @param array<string, mixed> $post */
    private static function appointmentOld(array $post, bool $isAdmin): array
    {
        $old = [
            'filtre'         => trim((string)($post['filtre'] ?? '')),
            'plats'          => trim((string)($post['plats'] ?? '')),
            'reason'         => trim((string)($post['reason'] ?? '')),
            'notes'          => trim((string)($post['notes'] ?? '')),
            'start_datetime' => trim((string)($post['start_datetime'] ?? '')),
            'location'       => trim((string)($post['location'] ?? '')),
        ];
        if ($isAdmin) {
            $old['user_id'] = trim((string)($post['user_id'] ?? ''));
        }
        return $old;
    }

    /**
     * @param array<string, mixed> $post
     * @return array{errors:array<int,string>, rv_id:int, user_id:int, filtre:string, remind_at:string, frequency:string, status:string}
     */
    private static function validateReminderInput(array $post, bool $isAdmin, int $sessionUserId): array
    {
        $errors = [];
        $rvId   = (int)($post['rv_id'] ?? 0);
        // En Front Office, la jointure restreint la recherche au propriétaire du R.V.
        $rv     = $rvId > 0 ? self::findAppointment($rvId, $isAdmin ? null : $sessionUserId) : null;

        if ($rv === null) {
            $errors[] = 'Veuillez sélectionner un R.V valide.';
        }

        $filtre       = trim((string)($post['filtre'] ?? ''));
        $filtreLength = mb_strlen($filtre);
        if ($filtreLength < 1 || $filtreLength > 100) {
            $errors[] = 'Le filtre du rappel doit contenir entre 1 et 100 caractères.';
        }

        $rawRemind = trim((string)($post['remind_at'] ?? ''));
        $remindAt  = self::parseDateTime($rawRemind);
        $remindSql = '';
        if ($remindAt === null) {
            $errors[] = 'La date et l\'heure du rappel doivent être valides (format AAAA-MM-JJTHH:mm).';
        } else {
            $remindSql = $remindAt->format('Y-m-d H:i:s');

            // Règle : le rappel doit être programmé avant le début du R.V.
            if ($rv !== null) {
                $rvStart = self::parseDateTime($rv->getStartDatetime());
                if ($rvStart instanceof DateTime && $remindAt >= $rvStart) {
                    $errors[] = 'Le rappel doit être programmé avant le début du R.V.';
                }
            }
        }

        $frequency = trim((string)($post['frequency'] ?? ''));
        if (!array_key_exists($frequency, self::FREQUENCIES)) {
            $errors[] = 'La fréquence sélectionnée est invalide.';
        }

        $status = trim((string)($post['status'] ?? ''));
        if (!array_key_exists($status, self::STATUSES)) {
            $errors[] = 'Le statut sélectionné est invalide.';
        }

        return [
            'errors'      => $errors,
            'rv_id'       => $rvId,
            'user_id'     => $rv !== null ? $rv->getUserId() : 0,
            'filtre'      => $filtre,
            'remind_at'   => $remindSql,
            'frequency'   => $frequency,
            'status'      => $status,
        ];
    }

    /** @param array<string, mixed> $post */
    private static function reminderOld(array $post): array
    {
        return [
            'rv_id'     => trim((string)($post['rv_id'] ?? '')),
            'filtre'    => trim((string)($post['filtre'] ?? '')),
            'remind_at' => trim((string)($post['remind_at'] ?? '')),
            'frequency' => trim((string)($post['frequency'] ?? '')),
            'status'    => trim((string)($post['status'] ?? '')),
        ];
    }

    /** Vérifie l'unicité (utilisateur, date/heure de début) d'un R.V. */
    private static function appointmentClash(int $userId, string $startSql, ?int $excludeId = null): bool
    {
        $sql    = 'SELECT id FROM appointments WHERE user_id = :uid AND start_datetime = :dt';
        $params = [':uid' => $userId, ':dt' => $startSql];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch() !== false;
    }

    /* ================================================================
       CRUD — Rendez-vous (FO = ses données, BO = toutes les données)
       ================================================================ */

    public static function createAppointment(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $data = self::validateAppointmentInput($_POST, $isAdmin, Security::currentUserId(), null);
        $old  = self::appointmentOld($_POST, $isAdmin);
        $view = $isAdmin ? 'grv_admin' : 'grv_front';

        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old);
        }

        try {
            $stmt = Database::getConnexion()->prepare(
                'INSERT INTO appointments
                    (user_id, filtre, plats, reason, notes, start_datetime, location)
                 VALUES
                    (:uid, :filtre, :plats, :reason, :notes, :start, :location)'
            );
            $stmt->execute([
                ':uid'      => $data['user_id'],
                ':filtre'   => $data['filtre'],
                ':plats'    => $data['plats'] === '' ? null : $data['plats'],
                ':reason'   => $data['reason'],
                ':notes'    => $data['notes'] === '' ? null : $data['notes'],
                ':start'    => $data['start_datetime'],
                ':location' => $data['location'],
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                self::failWith($view, ['Cet utilisateur a déjà un R.V à cette date et à cette heure.'], $old);
            }
            throw $exception;
        }

        self::succeed($view, 'Le R.V a été créé.');
    }

    public static function updateAppointment(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id       = (int)($_POST['id'] ?? 0);
        $userId   = Security::currentUserId();
        $view     = $isAdmin ? 'grv_admin' : 'grv_front';
        $existing = $id > 0 ? self::findAppointment($id, $isAdmin ? null : $userId) : null;

        if ($existing === null) {
            self::failWith($view, ['R.V introuvable.']);
        }

        $data = self::validateAppointmentInput($_POST, $isAdmin, $userId, $existing);
        $old  = self::appointmentOld($_POST, $isAdmin);
        $old['id'] = $id;

        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old, ['edit' => $id]);
        }

        try {
            $sql = 'UPDATE appointments
                    SET user_id = :uid, filtre = :filtre, plats = :plats,
                        reason = :reason, notes = :notes,
                        start_datetime = :start, location = :location
                    WHERE id = :id';
            $params = [
                ':uid'      => $data['user_id'],
                ':filtre'   => $data['filtre'],
                ':plats'    => $data['plats'] === '' ? null : $data['plats'],
                ':reason'   => $data['reason'],
                ':notes'    => $data['notes'] === '' ? null : $data['notes'],
                ':start'    => $data['start_datetime'],
                ':location' => $data['location'],
                ':id'       => $id,
            ];
            if (!$isAdmin) {
                $sql .= ' AND user_id = :owner';
                $params[':owner'] = $userId;
            }

            $stmt = Database::getConnexion()->prepare($sql);
            $stmt->execute($params);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                self::failWith($view, ['Cet utilisateur a déjà un R.V à cette date et à cette heure.'], $old, ['edit' => $id]);
            }
            throw $exception;
        }

        self::succeed($view, 'Le R.V a été mis à jour.');
    }

    public static function deleteAppointment(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id   = (int)($_POST['id'] ?? 0);
        $view = $isAdmin ? 'grv_admin' : 'grv_front';
        if ($id <= 0) {
            self::failWith($view, ['Identifiant de R.V invalide.']);
        }

        $appointment = self::findAppointment($id, $isAdmin ? null : Security::currentUserId());
        if ($appointment === null) {
            self::failWith($view, ['R.V introuvable.']);
        }

        $sql    = 'DELETE FROM appointments WHERE id = :id';
        $params = [':id' => $id];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :uid';
            $params[':uid'] = Security::currentUserId();
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        $removed = $appointment->getReminderCount();
        $message = $removed > 0
            ? 'Le R.V et ses ' . $removed . ' rappel(s) associé(s) ont été supprimés.'
            : 'Le R.V a été supprimé.';
        self::succeed($view, $message);
    }

    /* ================================================================
       CRUD — Rappels (FO = ses données, BO = toutes les données)
       ================================================================ */

    public static function createReminder(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $data = self::validateReminderInput($_POST, $isAdmin, Security::currentUserId());
        $old  = self::reminderOld($_POST);
        $view = $isAdmin ? 'grv_admin_reminders' : 'grv_reminders';

        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO reminders (user_id, rv_id, filtre, remind_at, frequency, status)
             VALUES (:uid, :rv, :filtre, :remind, :frequency, :status)'
        );
        $stmt->execute([
            ':uid'       => $data['user_id'],
            ':rv'        => $data['rv_id'],
            ':filtre'    => $data['filtre'],
            ':remind'    => $data['remind_at'],
            ':frequency' => $data['frequency'],
            ':status'    => $data['status'],
        ]);

        self::succeed($view, 'Le rappel a été créé.');
    }

    public static function updateReminder(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $userId = Security::currentUserId();
        $view   = $isAdmin ? 'grv_admin_reminders' : 'grv_reminders';
        $entry  = $id > 0 ? self::findReminder($id, $isAdmin ? null : $userId) : null;

        if ($entry === null) {
            self::failWith($view, ['Rappel introuvable.']);
        }

        $data = self::validateReminderInput($_POST, $isAdmin, $userId);
        $old  = self::reminderOld($_POST);
        $old['id'] = $id;

        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old, ['edit' => $id]);
        }

        $sql = 'UPDATE reminders
                SET user_id = :uid, rv_id = :rv, filtre = :filtre,
                    remind_at = :remind, frequency = :frequency, status = :status
                WHERE id = :id';
        $params = [
            ':uid'       => $data['user_id'],
            ':rv'        => $data['rv_id'],
            ':filtre'    => $data['filtre'],
            ':remind'    => $data['remind_at'],
            ':frequency' => $data['frequency'],
            ':status'    => $data['status'],
            ':id'        => $id,
        ];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :owner';
            $params[':owner'] = $userId;
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        self::succeed($view, 'Le rappel a été mis à jour.');
    }

    public static function deleteReminder(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id   = (int)($_POST['id'] ?? 0);
        $view = $isAdmin ? 'grv_admin_reminders' : 'grv_reminders';
        if ($id <= 0) {
            self::failWith($view, ['Identifiant de rappel invalide.']);
        }

        $sql    = 'DELETE FROM reminders WHERE id = :id';
        $params = [':id' => $id];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :uid';
            $params[':uid'] = Security::currentUserId();
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() < 1) {
            self::failWith($view, ['Rappel introuvable.']);
        }

        self::succeed($view, 'Le rappel a été supprimé.');
    }

    /* ================================================================
       Petits helpers partagés avec les vues
       ================================================================ */

    public static function toLocalInput(string $sqlDateTime): string
    {
        return self::localDateTime($sqlDateTime);
    }

    /** @return array<int, string> */
    public static function frequencies(): array
    {
        return self::FREQUENCIES;
    }

    /** @return array<int, string> */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
