<?php
declare(strict_types=1);

/**
 * Tache 3 — Journal d'humeur et exercices d'activité.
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
require_once __DIR__ . '/../models/MoodEntryModel.php';
require_once __DIR__ . '/../models/ActivityExerciseModel.php';
require_once __DIR__ . '/../services/NotificationService.php';

final class MentalHealthController
{
    /** Types d'activité autorisés (clé stockée en base, libellé affiché). */
    public const ACTIVITY_TYPES = [
        'walking'   => 'Marche',
        'running'   => 'Course',
        'swimming'  => 'Natation',
        'cycling'   => 'Vélo',
        'yoga'      => 'Yoga',
        'strength'  => 'Musculation',
        'other'     => 'Autre',
    ];

    private const FACTOR_FIELDS = [
        'factor_sleep',
        'factor_work',
        'factor_relations',
        'factor_sport',
        'factor_motivation',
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

    /** @return array<int, MoodEntryModel> */
    public static function myMoodEntries(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT m.*, u.username AS user_name
             FROM mood_entries m
             JOIN users u ON u.id = m.user_id
             WHERE m.user_id = :uid
             ORDER BY m.entry_datetime DESC, m.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $entries = [];
        foreach ($stmt->fetchAll() as $row) {
            $entries[] = MoodEntryModel::fromArray($row);
        }
        return $entries;
    }

    /** @return array<int, MoodEntryModel> */
    public static function allMoodEntries(): array
    {
        $stmt = Database::getConnexion()->query(
            'SELECT m.*, u.username AS user_name
             FROM mood_entries m
             JOIN users u ON u.id = m.user_id
             ORDER BY m.entry_datetime DESC, m.id DESC'
        );

        $entries = [];
        foreach ($stmt->fetchAll() as $row) {
            $entries[] = MoodEntryModel::fromArray($row);
        }
        return $entries;
    }

    public static function findMoodEntry(int $id, ?int $userId = null): ?MoodEntryModel
    {
        $sql    = 'SELECT m.*, u.username AS user_name
                   FROM mood_entries m
                   JOIN users u ON u.id = m.user_id
                   WHERE m.id = :id';
        $params = [':id' => $id];
        if ($userId !== null) {
            $sql .= ' AND m.user_id = :uid';
            $params[':uid'] = $userId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : MoodEntryModel::fromArray($row);
    }

    /**
     * Exercices de l'utilisateur connecté, avec recherche facultative.
     *
     * @param string $search       Fragment de titre (recherche partielle, insensible à la casse).
     * @param string $activityType Clé d'un type de `ACTIVITY_TYPES` ; toute autre valeur est ignorée.
     * @return array<int, ActivityExerciseModel>
     */
    public static function myExercises(int $userId, string $search = '', string $activityType = ''): array
    {
        $search       = trim($search);
        $activityType = trim($activityType);

        // Le caractère « ! » sert d'échappement LIKE : les jokers saisis par
        // l'utilisateur sont neutralisés, la requête reste entièrement paramétrée.
        $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
        $search = mb_substr($search, 0, 150);

        $conditions = ['e.user_id = :uid'];
        $params     = [':uid' => $userId];

        if ($search !== '') {
            $conditions[]      = "LOWER(e.title) LIKE LOWER(:search) ESCAPE '!'";
            $params[':search'] = '%' . $search . '%';
        }
        if (array_key_exists($activityType, self::ACTIVITY_TYPES)) {
            $conditions[]    = 'e.activity_type = :type';
            $params[':type'] = $activityType;
        }

        $stmt = Database::getConnexion()->prepare(
            'SELECT e.*, u.username AS user_name
             FROM activity_exercises e
             JOIN users u ON u.id = e.user_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY e.created_at DESC, e.id DESC'
        );
        $stmt->execute($params);

        $exercises = [];
        foreach ($stmt->fetchAll() as $row) {
            $exercises[] = ActivityExerciseModel::fromArray($row);
        }
        return $exercises;
    }

    /** @return array<int, ActivityExerciseModel> */
    public static function allExercises(): array
    {
        $stmt = Database::getConnexion()->query(
            'SELECT e.*, u.username AS user_name
             FROM activity_exercises e
             JOIN users u ON u.id = e.user_id
             ORDER BY e.created_at DESC, e.id DESC'
        );

        $exercises = [];
        foreach ($stmt->fetchAll() as $row) {
            $exercises[] = ActivityExerciseModel::fromArray($row);
        }
        return $exercises;
    }

    public static function findExercise(int $id, ?int $userId = null): ?ActivityExerciseModel
    {
        $sql    = 'SELECT e.*, u.username AS user_name
                   FROM activity_exercises e
                   JOIN users u ON u.id = e.user_id
                   WHERE e.id = :id';
        $params = [':id' => $id];
        if ($userId !== null) {
            $sql .= ' AND e.user_id = :uid';
            $params[':uid'] = $userId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : ActivityExerciseModel::fromArray($row);
    }

    /* ================================================================
       Validations serveur
       ================================================================ */

    /**
     * @param array<string, mixed> $post
     * @return array{errors:array<int,string>, user_id:int, entry_datetime:string, mood_level:int, factor_sleep:int, factor_work:int, factor_relations:int, factor_sport:int, factor_motivation:int, note:string}
     */
    private static function validateMoodInput(array $post, bool $isAdmin, int $sessionUserId): array
    {
        $errors = [];
        $userId = $isAdmin ? (int)($post['user_id'] ?? 0) : $sessionUserId;

        if ($isAdmin) {
            if ($userId <= 0 || self::findUser($userId) === null) {
                $errors[] = 'Veuillez sélectionner un utilisateur valide.';
            }
        }

        $rawDateTime = trim((string)($post['entry_datetime'] ?? ''));
        $dateTime    = self::parseDateTime($rawDateTime);
        if ($dateTime === null) {
            $errors[] = 'La date et l\'heure doivent être valides (format AAAA-MM-JJTHH:mm).';
        } elseif ($dateTime > new DateTime()) {
            $errors[] = 'La date et l\'heure ne peuvent pas être dans le futur.';
        }

        $moodRaw = trim((string)($post['mood_level'] ?? ''));
        $moodOk  = ctype_digit($moodRaw) && (int)$moodRaw >= 1 && (int)$moodRaw <= 10;
        if (!$moodOk) {
            $errors[] = 'Le niveau d\'humeur doit être un entier compris entre 1 et 10.';
        }

        $factors = [];
        foreach (self::FACTOR_FIELDS as $field) {
            $value = isset($post[$field]) ? trim((string)$post[$field]) : '0';
            if ($value !== '0' && $value !== '1') {
                $errors[] = 'Valeur de facteur invalide.';
                $value = '0';
            }
            $factors[$field] = $value === '1' ? 1 : 0;
        }

        $note = trim((string)($post['note'] ?? ''));
        if (mb_strlen($note) > 1000) {
            $errors[] = 'La note ne peut pas dépasser 1000 caractères.';
        }

        return [
            'errors'             => $errors,
            'user_id'            => $userId,
            'entry_datetime'     => $dateTime instanceof DateTime ? $dateTime->format('Y-m-d H:i:s') : '',
            'mood_level'         => $moodOk ? (int)$moodRaw : 0,
            'factor_sleep'       => $factors['factor_sleep'],
            'factor_work'        => $factors['factor_work'],
            'factor_relations'   => $factors['factor_relations'],
            'factor_sport'       => $factors['factor_sport'],
            'factor_motivation'  => $factors['factor_motivation'],
            'note'               => $note,
        ];
    }

    /** @param array<string, mixed> $post */
    private static function moodOld(array $post, bool $isAdmin): array
    {
        $old = [
            'entry_datetime' => trim((string)($post['entry_datetime'] ?? '')),
            'mood_level'     => trim((string)($post['mood_level'] ?? '')),
            'note'           => trim((string)($post['note'] ?? '')),
        ];
        foreach (self::FACTOR_FIELDS as $field) {
            $old[$field] = isset($post[$field]) && (string)$post[$field] === '1' ? '1' : '0';
        }
        if ($isAdmin) {
            $old['user_id'] = trim((string)($post['user_id'] ?? ''));
        }
        return $old;
    }

    /**
     * @param array<string, mixed> $post
     * @return array{errors:array<int,string>, user_id:int, title:string, activity_type:string, duration:int, scheduled_at:?string}
     */
    private static function validateExerciseInput(array $post, bool $isAdmin, int $sessionUserId): array
    {
        $errors = [];
        $userId = $isAdmin ? (int)($post['user_id'] ?? 0) : $sessionUserId;

        if ($isAdmin) {
            if ($userId <= 0 || self::findUser($userId) === null) {
                $errors[] = 'Veuillez sélectionner un utilisateur valide.';
            }
        }

        $title        = trim((string)($post['title'] ?? ''));
        $type         = trim((string)($post['activity_type'] ?? ''));
        $durationRaw  = trim((string)($post['duration'] ?? ''));
        $scheduledRaw = trim((string)($post['scheduled_at'] ?? ''));
        $scheduledAt  = null;

        $titleLength = mb_strlen($title);
        if ($titleLength < 3 || $titleLength > 150) {
            $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (!array_key_exists($type, self::ACTIVITY_TYPES)) {
            $errors[] = 'Le type d\'activité sélectionné est invalide.';
        }
        if (!ctype_digit($durationRaw) || (int)$durationRaw < 1 || (int)$durationRaw > 600) {
            $errors[] = 'La durée doit être un nombre entier positif compris entre 1 et 600 minutes.';
        }
        if ($scheduledRaw !== '') {
            $scheduledDate = self::parseDateTime($scheduledRaw);
            if ($scheduledDate === null) {
                $errors[] = 'La date/heure planifiée est invalide.';
            } else {
                $scheduledAt = $scheduledDate->format('Y-m-d H:i:s');
            }
        }

        return [
            'errors'        => $errors,
            'user_id'       => $userId,
            'title'         => $title,
            'activity_type' => $type,
            'duration'      => ctype_digit($durationRaw) ? (int)$durationRaw : 0,
            'scheduled_at'  => $scheduledAt,
        ];
    }

    /** @param array<string, mixed> $post */
    private static function exerciseOld(array $post, bool $isAdmin): array
    {
        $old = [
            'title'         => trim((string)($post['title'] ?? '')),
            'activity_type' => trim((string)($post['activity_type'] ?? '')),
            'duration'      => trim((string)($post['duration'] ?? '')),
            'scheduled_at'  => trim((string)($post['scheduled_at'] ?? '')),
        ];
        if ($isAdmin) {
            $old['user_id'] = trim((string)($post['user_id'] ?? ''));
        }
        return $old;
    }

    /** Vérifie la règle « au plus une entrée d'humeur par utilisateur et par jour ». */
    private static function moodDayExists(int $userId, string $date, ?int $excludeId = null): bool
    {
        $sql    = 'SELECT id FROM mood_entries WHERE user_id = :uid AND DATE(entry_datetime) = :day';
        $params = [':uid' => $userId, ':day' => $date];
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
       CRUD — Journal d'humeur (FO = ses données, BO = toutes les données)
       ================================================================ */

    public static function createMood(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $data = self::validateMoodInput($_POST, $isAdmin, Security::currentUserId());
        $old  = self::moodOld($_POST, $isAdmin);
        $view = $isAdmin ? 'mh_admin' : 'mh_front';

        if ($data['entry_datetime'] !== '') {
            $day = substr($data['entry_datetime'], 0, 10);
            if (self::moodDayExists($data['user_id'], $day)) {
                $data['errors'][] = 'Cet utilisateur a déjà une entrée d\'humeur pour cette journée.';
            }
        }
        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO mood_entries
                (user_id, entry_datetime, mood_level, factor_sleep, factor_work,
                 factor_relations, factor_sport, factor_motivation, note)
             VALUES
                (:uid, :dt, :mood, :fsleep, :fwork, :frelations, :fsport, :fmotivation, :note)'
        );
        $stmt->execute([
            ':uid'            => $data['user_id'],
            ':dt'             => $data['entry_datetime'],
            ':mood'           => $data['mood_level'],
            ':fsleep'         => $data['factor_sleep'],
            ':fwork'          => $data['factor_work'],
            ':frelations'     => $data['factor_relations'],
            ':fsport'         => $data['factor_sport'],
            ':fmotivation'    => $data['factor_motivation'],
            ':note'           => $data['note'] === '' ? null : $data['note'],
        ]);

        $moodId  = (int)Database::getConnexion()->lastInsertId();
        $factors = [];
        foreach ([
            'factor_sleep'      => 'Sommeil',
            'factor_work'       => 'Travail',
            'factor_relations'  => 'Relations',
            'factor_sport'      => 'Sport',
            'factor_motivation' => 'Motivation',
        ] as $field => $label) {
            if ($data[$field] === 1) {
                $factors[] = $label;
            }
        }
        $description = $data['note'] !== '' ? $data['note'] : 'Aucune note.';
        if ($factors !== []) {
            $description .= ' Facteurs : ' . implode(', ', $factors) . '.';
        }
        NotificationService::onModelCreated('mood_entry', $moodId, $data['user_id'], [
            'event'       => 'mood_created',
            'title'       => 'Humeur ' . $data['mood_level'] . '/10',
            'type'        => 'Journal d\'humeur',
            'datetime'    => $data['entry_datetime'],
            'description' => $description,
        ]);

        self::succeed($view, 'L\'entrée d\'humeur a été enregistrée.');
    }

    public static function updateMood(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $userId = Security::currentUserId();
        $view   = $isAdmin ? 'mh_admin' : 'mh_front';
        $entry  = $id > 0 ? self::findMoodEntry($id, $isAdmin ? null : $userId) : null;

        if ($entry === null) {
            self::failWith($view, ['Entrée d\'humeur introuvable.']);
        }

        $data = self::validateMoodInput($_POST, $isAdmin, $userId);
        $old  = self::moodOld($_POST, $isAdmin);
        $old['id'] = $id;

        if ($data['entry_datetime'] !== '') {
            $day = substr($data['entry_datetime'], 0, 10);
            if (self::moodDayExists($data['user_id'], $day, $id)) {
                $data['errors'][] = 'Cet utilisateur a déjà une entrée d\'humeur pour cette journée.';
            }
        }
        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old, ['edit' => $id]);
        }

        $sql = 'UPDATE mood_entries
                SET user_id = :uid, entry_datetime = :dt, mood_level = :mood,
                    factor_sleep = :fsleep, factor_work = :fwork,
                    factor_relations = :frelations, factor_sport = :fsport,
                    factor_motivation = :fmotivation, note = :note
                WHERE id = :id';
        $params = [
            ':uid'         => $data['user_id'],
            ':dt'          => $data['entry_datetime'],
            ':mood'        => $data['mood_level'],
            ':fsleep'      => $data['factor_sleep'],
            ':fwork'       => $data['factor_work'],
            ':frelations'  => $data['factor_relations'],
            ':fsport'      => $data['factor_sport'],
            ':fmotivation' => $data['factor_motivation'],
            ':note'        => $data['note'] === '' ? null : $data['note'],
            ':id'          => $id,
        ];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :owner';
            $params[':owner'] = $userId;
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        self::succeed($view, 'L\'entrée d\'humeur a été mise à jour.');
    }

    public static function deleteMood(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id   = (int)($_POST['id'] ?? 0);
        $view = $isAdmin ? 'mh_admin' : 'mh_front';
        if ($id <= 0) {
            self::failWith($view, ['Identifiant d\'entrée invalide.']);
        }

        $sql    = 'DELETE FROM mood_entries WHERE id = :id';
        $params = [':id' => $id];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :uid';
            $params[':uid'] = Security::currentUserId();
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() < 1) {
            self::failWith($view, ['Entrée d\'humeur introuvable.']);
        }

        self::succeed($view, 'L\'entrée d\'humeur a été supprimée.');
    }

    /* ================================================================
       CRUD — Exercices d'activité (FO = ses données, BO = toutes les données)
       ================================================================ */

    public static function createExercise(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $data = self::validateExerciseInput($_POST, $isAdmin, Security::currentUserId());
        $old  = self::exerciseOld($_POST, $isAdmin);
        $view = $isAdmin ? 'mh_admin_exercises' : 'mh_front_exercises';

        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO activity_exercises (user_id, title, activity_type, duration, scheduled_at)
             VALUES (:uid, :title, :type, :duration, :scheduled_at)'
        );
        $stmt->execute([
            ':uid'          => $data['user_id'],
            ':title'        => $data['title'],
            ':type'         => $data['activity_type'],
            ':duration'     => $data['duration'],
            ':scheduled_at' => $data['scheduled_at'],
        ]);

        NotificationService::onModelCreated('exercise', (int)Database::getConnexion()->lastInsertId(), $data['user_id'], [
            'event'       => 'exercise_created',
            'title'       => $data['title'],
            'type'        => self::ACTIVITY_TYPES[$data['activity_type']] ?? $data['activity_type'],
            'datetime'    => $data['scheduled_at'] ?? date('Y-m-d H:i:s'),
            'description' => $data['duration'] . ' minutes.',
        ]);

        self::succeed($view, 'L\'exercice d\'activité a été créé.');
    }

    public static function updateExercise(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $userId = Security::currentUserId();
        $view   = $isAdmin ? 'mh_admin_exercises' : 'mh_front_exercises';
        $entry  = $id > 0 ? self::findExercise($id, $isAdmin ? null : $userId) : null;

        if ($entry === null) {
            self::failWith($view, ['Exercice introuvable.']);
        }

        $data = self::validateExerciseInput($_POST, $isAdmin, $userId);
        $old  = self::exerciseOld($_POST, $isAdmin);
        $old['id'] = $id;
        if ($data['errors'] !== []) {
            self::failWith($view, $data['errors'], $old, ['edit' => $id]);
        }

        $sql = 'UPDATE activity_exercises
                SET user_id = :uid, title = :title, activity_type = :type,
                    duration = :duration, scheduled_at = :scheduled_at
                WHERE id = :id';
        $params = [
            ':uid'          => $data['user_id'],
            ':title'        => $data['title'],
            ':type'         => $data['activity_type'],
            ':duration'     => $data['duration'],
            ':scheduled_at' => $data['scheduled_at'],
            ':id'           => $id,
        ];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :owner';
            $params[':owner'] = $userId;
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        // Toute modification du planning réinitialise « Vu » / « Rappeler plus tard ».
        if ($entry->getScheduledAt() !== $data['scheduled_at']) {
            $reset = Database::getConnexion()->prepare(
                "DELETE FROM reminder_states WHERE item_type = 'exercise' AND item_id = :id"
            );
            $reset->execute([':id' => $id]);
        }

        self::succeed($view, 'L\'exercice d\'activité a été mis à jour.');
    }

    public static function deleteExercise(bool $isAdmin = false): void
    {
        $isAdmin ? Security::requireRole('admin') : Security::requireAuth();
        self::requireCsrf();

        $id   = (int)($_POST['id'] ?? 0);
        $view = $isAdmin ? 'mh_admin_exercises' : 'mh_front_exercises';
        if ($id <= 0) {
            self::failWith($view, ['Identifiant d\'exercice invalide.']);
        }

        $sql    = 'DELETE FROM activity_exercises WHERE id = :id';
        $params = [':id' => $id];
        if (!$isAdmin) {
            $sql .= ' AND user_id = :uid';
            $params[':uid'] = Security::currentUserId();
        }

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() < 1) {
            self::failWith($view, ['Exercice introuvable.']);
        }

        $reset = Database::getConnexion()->prepare(
            "DELETE FROM reminder_states WHERE item_type = 'exercise' AND item_id = :id"
        );
        $reset->execute([':id' => $id]);

        self::succeed($view, 'L\'exercice d\'activité a été supprimé.');
    }

    /* ================================================================
       Rappels in-app des actions planifiées
       ================================================================ */

    /**
     * Éléments planifiés de l'utilisateur courant entrant dans la fenêtre
     * de rappel (15 minutes par défaut) ou déjà en retard.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function dueReminders(int $userId, ?int $windowMinutes = null): array
    {
        $window = $windowMinutes ?? (int)mh_env('REMINDER_WINDOW_MINUTES', '15');
        $window = max(1, min(120, $window));
        $tz     = self::appTimezone();
        $now    = new DateTimeImmutable('now', $tz);
        $nowSql = $now->format('Y-m-d H:i:s');
        $endSql = $now->modify('+' . $window . ' minutes')->format('Y-m-d H:i:s');

        $stmt = Database::getConnexion()->prepare(
            "SELECT e.id, e.title, e.activity_type, e.duration, e.scheduled_at, rs.snoozed_until
             FROM activity_exercises e
             LEFT JOIN reminder_states rs
                ON rs.item_type = 'exercise' AND rs.item_id = e.id AND rs.user_id = e.user_id
             WHERE e.user_id = :uid
               AND e.scheduled_at IS NOT NULL
               AND e.scheduled_at <= :window_end
               AND rs.dismissed_at IS NULL
               AND (rs.snoozed_until IS NULL OR rs.snoozed_until <= :now)
             ORDER BY e.scheduled_at ASC, e.id ASC
             LIMIT 50"
        );
        $stmt->execute([
            ':uid'        => $userId,
            ':window_end' => $endSql,
            ':now'        => $nowSql,
        ]);

        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $scheduled = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)$row['scheduled_at'], $tz);
            if (!$scheduled instanceof DateTimeImmutable) {
                continue;
            }

            $type    = (string)$row['activity_type'];
            $items[] = [
                'id'            => (int)$row['id'],
                'title'         => (string)$row['title'],
                'activity_type' => $type,
                'type_label'    => self::ACTIVITY_TYPES[$type] ?? $type,
                'datetime'      => $scheduled->format('d/m/Y à H:i'),
                'datetime_iso'  => $scheduled->format(DateTimeInterface::ATOM),
                'description'   => (int)$row['duration'] . ' minutes',
                'overdue'       => (string)$row['scheduled_at'] < $nowSql,
                'url'           => 'index.php?action=mh_front_exercises&edit=' . (int)$row['id'],
            ];
        }

        return $items;
    }

    /**
     * Mémorise « Vu » ou « Rappeler plus tard » pour l'utilisateur courant.
     *
     * @return array{ok:bool, action?:string, error?:string, message?:string, snoozed_until?:?string, snoozed_until_iso?:?string}
     */
    public static function acknowledgeReminder(int $userId, int $itemId, string $action, int $minutes = 0): array
    {
        $action = strtolower(trim($action));
        if ($itemId <= 0) {
            return ['ok' => false, 'error' => 'invalid_item', 'message' => 'Identifiant invalide.'];
        }
        if (!in_array($action, ['dismiss', 'snooze'], true)) {
            return ['ok' => false, 'error' => 'invalid_action', 'message' => 'Action inconnue.'];
        }
        if ($action === 'snooze' && !in_array($minutes, [5, 10, 30], true)) {
            return ['ok' => false, 'error' => 'invalid_minutes', 'message' => 'Délai de rappel invalide.'];
        }

        $pdo  = Database::getConnexion();
        $stmt = $pdo->prepare('SELECT id FROM activity_exercises WHERE id = :id AND user_id = :uid LIMIT 1');
        $stmt->execute([':id' => $itemId, ':uid' => $userId]);
        if ($stmt->fetchColumn() === false) {
            return ['ok' => false, 'error' => 'not_found', 'message' => 'Élément introuvable.'];
        }

        $tz       = self::appTimezone();
        $now      = new DateTimeImmutable('now', $tz);
        $nowSql   = $now->format('Y-m-d H:i:s');
        $snooze   = $action === 'snooze' ? $now->modify('+' . $minutes . ' minutes') : null;
        $snoozeSql = $snooze?->format('Y-m-d H:i:s');

        $upsert = $pdo->prepare(
            "INSERT INTO reminder_states (user_id, item_type, item_id, dismissed_at, snoozed_until)
             VALUES (:uid, 'exercise', :item_id, :dismissed_at, :snoozed_until)
             ON DUPLICATE KEY UPDATE
                dismissed_at = VALUES(dismissed_at),
                snoozed_until = VALUES(snoozed_until),
                updated_at = NOW()"
        );
        $upsert->execute([
            ':uid'           => $userId,
            ':item_id'       => $itemId,
            ':dismissed_at'  => $action === 'dismiss' ? $nowSql : null,
            ':snoozed_until' => $snoozeSql,
        ]);

        return [
            'ok'                => true,
            'action'            => $action,
            'snoozed_until'     => $snoozeSql,
            'snoozed_until_iso' => $snooze?->format(DateTimeInterface::ATOM),
        ];
    }

    /* ================================================================
       Petits helpers partagés avec les vues
       ================================================================ */

    private static function appTimezone(): DateTimeZone
    {
        $name = (string)mh_env('APP_TIMEZONE', 'Africa/Tunis');
        try {
            return new DateTimeZone($name);
        } catch (Throwable) {
            return new DateTimeZone('UTC');
        }
    }

    public static function toLocalInput(string $sqlDateTime): string
    {
        return self::localDateTime($sqlDateTime);
    }

    /** @return array<int, string> */
    public static function activityTypes(): array
    {
        return self::ACTIVITY_TYPES;
    }
}
