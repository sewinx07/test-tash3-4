<?php
declare(strict_types=1);

require_once __DIR__ . '/NotificationChannel.php';
require_once __DIR__ . '/EmailChannel.php';
require_once __DIR__ . '/SmsChannel.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../models/UserModel.php';

/**
 * Tache 3 — Service de notification (e-mail + SMS).
 *
 * Points clés :
 *  - `notify()` est le point d'entrée public demandé ;
 *  - les fournisseurs sont injectables (tests) ou lus depuis l'environnement ;
 *  - chaque destinataire/canal est journalisé dans `notifications` avec une
 *    clé unique, ce qui évite tout doublon lors des reprises ;
 *  - une panne de fournisseur est capturée, journalisée et ne bloque jamais
 *    l'action métier.
 */
final class NotificationService
{
    public const CHANNELS = ['email', 'sms'];

    private const EVENTS = [
        'mood_created' => [
            'title'  => 'Journal d\'humeur',
            'action' => 'Nouvelle entrée d\'humeur',
        ],
        'exercise_created' => [
            'title'  => 'Exercice d\'activité',
            'action' => 'Nouvel exercice d\'activité',
        ],
        'exercise_reminder' => [
            'title'  => 'Rappel d\'exercice',
            'action' => 'Rappel d\'exercice planifié',
        ],
    ];

    /** @var array<string, NotificationChannelInterface>|null */
    private static ?array $overrideChannels = null;

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $overrideAdmins = null;

    /** @param array<string, NotificationChannelInterface>|null $channels */
    public static function setChannels(?array $channels): void
    {
        self::$overrideChannels = $channels;
    }

    /**
     * Injection réservée aux tests : en production, les contacts admin
     * proviennent exclusivement des variables d'environnement.
     *
     * @param array<int, array<string, mixed>>|null $admins
     */
    public static function setAdminRecipients(?array $admins): void
    {
        self::$overrideAdmins = $admins;
    }

    /** @return array<string, NotificationChannelInterface> */
    public static function channels(): array
    {
        if (self::$overrideChannels !== null) {
            return self::$overrideChannels;
        }

        $channels = [];
        if (mh_env_bool('MAIL_ENABLED', false)) {
            $channels['email'] = EmailChannel::fromEnv();
        }
        if (mh_env_bool('SMS_ENABLED', false)) {
            $channels['sms'] = SmsChannel::fromEnv();
        }

        return $channels;
    }

    /**
     * Contacts administrateurs : uniquement depuis l'environnement.
     *
     * @return array<int, array{id:?int, username:string, email:string, phone:string}>
     */
    public static function adminRecipients(): array
    {
        if (self::$overrideAdmins !== null) {
            return self::$overrideAdmins;
        }

        $emails = mh_env_list('ADMIN_NOTIFICATION_EMAILS');
        $phones = mh_env_list('ADMIN_NOTIFICATION_PHONES');
        $count  = max(count($emails), count($phones));
        $admins = [];

        for ($i = 0; $i < $count; $i++) {
            $admins[] = [
                'id'       => null,
                'username' => 'admin',
                'email'    => $emails[$i] ?? '',
                'phone'    => $phones[$i] ?? '',
            ];
        }

        return $admins;
    }

    /**
     * Notifie l'utilisateur et le(s) administrateur(s) pour un événement.
     *
     * @param array<int, UserModel|array<string, mixed>> $admins
     * @param array<string, mixed> $context  entity_type, entity_id, title, type, datetime, description
     * @param array<int, string>   $channels canaux demandés (email, sms)
     * @return array{sent:int, failed:int, skipped:int, errors:array<int, string>}
     */
    public static function notify(
        UserModel $user,
        array $admins,
        string $event,
        array $context = [],
        array $channels = self::CHANNELS
    ): array {
        $result = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => []];

        $event               = strtolower(preg_replace('/[^a-zA-Z_]/', '', $event) ?? 'event');
        $context['event']    = $event;
        $entityType          = (string)($context['entity_type'] ?? '');
        $entityId            = (int)($context['entity_id'] ?? 0);

        [$subject, $message] = self::buildMessage($user, $event, $context);
        $recipients          = self::recipients($user, $admins);
        $providers           = self::channels();
        $requested           = array_values(array_intersect(self::CHANNELS, $channels));

        $pdo = Database::getConnexion();

        foreach ($requested as $channel) {
            $provider = $providers[$channel] ?? null;
            foreach ($recipients as $recipient) {
                $address = $channel === 'email' ? $recipient['email'] : $recipient['phone'];
                if (trim($address) === '' || $provider === null) {
                    $result['skipped']++;
                    continue;
                }

                $existing = self::findNotification($pdo, $entityType, $entityId, $recipient['key'], $channel);
                if ($existing !== null && $existing['status'] === 'sent') {
                    $result['skipped']++;
                    continue;
                }

                $notificationId = self::startNotification(
                    $pdo,
                    $existing,
                    $entityType,
                    $entityId,
                    $recipient,
                    (int)($user->getId() ?? 0),
                    $channel,
                    $address
                );

                try {
                    $accepted = $provider->send($address, $subject, $message);
                    if (!$accepted) {
                        throw new RuntimeException('Le fournisseur a refusé le message.');
                    }
                    self::finishNotification($pdo, $notificationId, 'sent', null);
                    $result['sent']++;
                } catch (Throwable $exception) {
                    $error = get_class($exception) . ' : ' . $exception->getMessage();
                    self::finishNotification($pdo, $notificationId, 'failed', $error);
                    self::logError($error);
                    $result['failed']++;
                    $result['errors'][] = $error;
                }
            }
        }

        if ($entityType !== '' && $entityId > 0 && $result['failed'] === 0 && $result['sent'] > 0) {
            self::markEntityNotified($entityType, $entityId);
        }

        return $result;
    }

    /**
     * Hook « création de modèle » : appelé juste après un INSERT métier.
     *
     * @param array<string, mixed> $details
     * @return array{sent:int, failed:int, skipped:int, errors:array<int, string>}
     */
    public static function onModelCreated(string $entityType, int $entityId, int $userId, array $details = []): array
    {
        try {
            $stmt = Database::getConnexion()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $row = $stmt->fetch();
            if ($row === false) {
                throw new RuntimeException('Utilisateur introuvable pour la notification.');
            }

            $user    = UserModel::fromArray($row);
            $context = array_merge($details, [
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
            ]);

            return self::notify($user, self::adminRecipients(), $details['event'] ?? ($entityType . '_created'), $context);
        } catch (Throwable $exception) {
            self::logError('onModelCreated : ' . $exception->getMessage());
            return ['sent' => 0, 'failed' => 1, 'skipped' => 0, 'errors' => [$exception->getMessage()]];
        }
    }

    /**
     * Analyse planifiée : reprend les enregistrements dont `notified_at` est NULL.
     *
     * @return array{scanned:int, notified:int, failed:int, run_id:int}
     */
    public static function scanMissed(int $limit = 100): array
    {
        $pdo   = Database::getConnexion();
        $limit = max(1, min(1000, $limit));
        $runId = self::startScan($pdo);

        $stats = ['scanned' => 0, 'notified' => 0, 'failed' => 0, 'run_id' => $runId];

        if (self::channels() === []) {
            // Aucun canal actif : ne pas compter les éléments comme des échecs,
            // ils seront traités au prochain scan une fois un canal configuré.
            self::finishScan($pdo, $runId, $stats);
            return $stats;
        }

        $moods = $pdo->prepare(
            'SELECT id, user_id, entry_datetime, mood_level, note
             FROM mood_entries
             WHERE notified_at IS NULL
             ORDER BY id ASC
             LIMIT ' . $limit
        );
        $moods->execute();

        foreach ($moods->fetchAll() as $row) {
            $stats['scanned']++;
            $note = trim((string)($row['note'] ?? ''));
            $result = self::onModelCreated('mood_entry', (int)$row['id'], (int)$row['user_id'], [
                'event'       => 'mood_created',
                'title'       => 'Humeur ' . (int)$row['mood_level'] . '/10',
                'type'        => 'Journal d\'humeur',
                'datetime'    => (string)$row['entry_datetime'],
                'description' => $note !== '' ? $note : 'Aucune note.',
            ]);
            $stats[$result['failed'] === 0 && $result['sent'] > 0 ? 'notified' : 'failed']++;
        }

        $exercises = $pdo->prepare(
            'SELECT id, user_id, title, activity_type, duration, created_at
             FROM activity_exercises
             WHERE notified_at IS NULL
             ORDER BY id ASC
             LIMIT ' . $limit
        );
        $exercises->execute();

        foreach ($exercises->fetchAll() as $row) {
            $stats['scanned']++;
            $result = self::onModelCreated('exercise', (int)$row['id'], (int)$row['user_id'], [
                'event'       => 'exercise_created',
                'title'       => (string)$row['title'],
                'type'        => self::activityLabel((string)$row['activity_type']),
                'datetime'    => (string)$row['created_at'],
                'description' => (int)$row['duration'] . ' minutes.',
            ]);
            $stats[$result['failed'] === 0 && $result['sent'] > 0 ? 'notified' : 'failed']++;
        }

        self::finishScan($pdo, $runId, $stats);
        return $stats;
    }

    public static function lastScanAt(): ?string
    {
        $stmt = Database::getConnexion()->query(
            'SELECT finished_at FROM notification_scan_runs WHERE finished_at IS NOT NULL ORDER BY id DESC LIMIT 1'
        );
        $value = $stmt->fetchColumn();

        return $value === false ? null : (string)$value;
    }

    /**
     * Pré-alerte facultative par e-mail/SMS pour les actions planifiées
     * arrivant à échéance. Un seul envoi réussi par exercice est conservé.
     *
     * @return array{scanned:int, notified:int, failed:int}
     */
    public static function notifyUpcoming(int $windowMinutes = 15, int $limit = 100): array
    {
        $window = max(1, min(120, $windowMinutes));
        $limit  = max(1, min(500, $limit));
        $stats  = ['scanned' => 0, 'notified' => 0, 'failed' => 0];

        if (self::channels() === []) {
            return $stats;
        }

        $tz     = self::timezone();
        $now    = new DateTimeImmutable('now', $tz);
        $nowSql = $now->format('Y-m-d H:i:s');
        $endSql = $now->modify('+' . $window . ' minutes')->format('Y-m-d H:i:s');

        $stmt = Database::getConnexion()->prepare(
            "SELECT e.id, e.user_id, e.title, e.activity_type, e.duration, e.scheduled_at
             FROM activity_exercises e
             LEFT JOIN reminder_states rs
                ON rs.item_type = 'exercise' AND rs.item_id = e.id AND rs.user_id = e.user_id
             WHERE e.scheduled_at IS NOT NULL
               AND e.scheduled_at <= :window_end
               AND rs.dismissed_at IS NULL
               AND (rs.snoozed_until IS NULL OR rs.snoozed_until <= :now)
               AND NOT EXISTS (
                    SELECT 1 FROM notifications n
                    WHERE n.entity_type = 'exercise_reminder' AND n.entity_id = e.id AND n.status = 'sent'
               )
             ORDER BY e.scheduled_at ASC
             LIMIT " . $limit
        );
        $stmt->execute([':window_end' => $endSql, ':now' => $nowSql]);

        foreach ($stmt->fetchAll() as $row) {
            $stats['scanned']++;
            $result = self::onModelCreated('exercise_reminder', (int)$row['id'], (int)$row['user_id'], [
                'event'       => 'exercise_reminder',
                'title'       => (string)$row['title'],
                'type'        => self::activityLabel((string)$row['activity_type']),
                'datetime'    => (string)$row['scheduled_at'],
                'description' => (int)$row['duration'] . ' minutes.',
            ]);
            $stats[$result['failed'] === 0 && $result['sent'] > 0 ? 'notified' : 'failed']++;
        }

        return $stats;
    }

    /* ================================================================
       Helpers internes
       ================================================================ */

    /**
     * @param array<int, UserModel|array<string, mixed>> $admins
     * @return array<int, array{key:string, email:string, phone:string, username:string}>
     */
    private static function recipients(UserModel $user, array $admins): array
    {
        $recipients = [];
        $recipients[] = [
            'key'      => 'user:' . (int)($user->getId() ?? 0),
            'email'    => trim($user->getEmail()),
            'phone'    => trim($user->getPhone()),
            'username' => $user->getUsername(),
        ];

        foreach ($admins as $index => $admin) {
            if ($admin instanceof UserModel) {
                $email = trim($admin->getEmail());
                $phone = trim($admin->getPhone());
                $id    = (int)($admin->getId() ?? 0);
                $name  = $admin->getUsername();
            } else {
                $email = trim((string)($admin['email'] ?? ''));
                $phone = trim((string)($admin['phone'] ?? ''));
                $id    = (int)($admin['id'] ?? 0);
                $name  = (string)($admin['username'] ?? 'admin');
            }

            $key = 'admin:' . ($id > 0 ? 'id:' . $id : ($email !== '' ? $email : ($phone !== '' ? $phone : 'index:' . $index)));
            $recipients[] = [
                'key'      => $key,
                'email'    => $email,
                'phone'    => $phone,
                'username' => $name,
            ];
        }

        $unique = [];
        foreach ($recipients as $recipient) {
            $unique[$recipient['key']] = $recipient;
        }

        return array_values($unique);
    }

    /**
     * @param array<string, mixed> $context
     * @return array{0:string, 1:string}
     */
    private static function buildMessage(UserModel $user, string $event, array $context): array
    {
        $definition = self::EVENTS[$event] ?? ['title' => 'Notification', 'action' => 'Nouvel événement'];
        $action     = $definition['action'];
        $username   = self::oneLine($user->getUsername());
        $title      = self::oneLine((string)($context['title'] ?? '—'));
        $type       = self::oneLine((string)($context['type'] ?? $definition['title']));
        $datetime   = self::oneLine((string)($context['datetime'] ?? date('Y-m-d H:i:s')));
        $description = trim((string)($context['description'] ?? ''));
        if ($description === '') {
            $description = 'Aucune description.';
        }

        $subject = 'Hippocrates — ' . $action . ' (' . $username . ')';
        $message = implode("\n", [
            $action . '.',
            '',
            'Utilisateur : ' . $username,
            'Titre : ' . $title,
            'Type : ' . $type,
            'Date/heure : ' . $datetime,
            'Description : ' . $description,
            '',
            'Connectez-vous à Hippocrates pour consulter le détail.',
        ]);

        return [$subject, $message];
    }

    private static function oneLine(string $value): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $value) ?? $value);
    }

    private static function activityLabel(string $type): string
    {
        $labels = [
            'walking'  => 'Marche',
            'running'  => 'Course',
            'swimming' => 'Natation',
            'cycling'  => 'Vélo',
            'yoga'     => 'Yoga',
            'strength' => 'Musculation',
            'other'    => 'Autre',
        ];

        return $labels[$type] ?? $type;
    }

    private static function timezone(): DateTimeZone
    {
        try {
            return new DateTimeZone((string)mh_env('APP_TIMEZONE', 'Africa/Tunis'));
        } catch (Throwable) {
            return new DateTimeZone('UTC');
        }
    }

    /** @return array{id:int, status:string}|null */
    private static function findNotification(PDO $pdo, string $entityType, int $entityId, string $key, string $channel): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, status FROM notifications
             WHERE entity_type = :et AND entity_id = :eid AND recipient_key = :rkey AND channel = :channel
             LIMIT 1'
        );
        $stmt->execute([
            ':et'      => $entityType,
            ':eid'     => $entityId,
            ':rkey'    => $key,
            ':channel' => $channel,
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : ['id' => (int)$row['id'], 'status' => (string)$row['status']];
    }

    /** @param array{id:int, status:string}|null $existing */
    private static function startNotification(
        PDO $pdo,
        ?array $existing,
        string $entityType,
        int $entityId,
        array $recipient,
        int $userId,
        string $channel,
        string $address
    ): int {
        if ($existing !== null) {
            $stmt = $pdo->prepare(
                'UPDATE notifications
                 SET recipient_address = :address, status = \'pending\', attempts = attempts + 1, error_message = NULL
                 WHERE id = :id'
            );
            $stmt->execute([':address' => $address, ':id' => $existing['id']]);

            return $existing['id'];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO notifications
                (entity_type, entity_id, user_id, recipient_role, recipient_key, recipient_address, channel, status, attempts)
             VALUES
                (:et, :eid, :uid, :role, :rkey, :address, :channel, \'pending\', 1)'
        );
        $stmt->execute([
            ':et'      => $entityType,
            ':eid'     => $entityId,
            ':uid'     => $userId,
            ':role'    => str_starts_with($recipient['key'], 'admin:') ? 'admin' : 'user',
            ':rkey'    => $recipient['key'],
            ':address' => $address,
            ':channel' => $channel,
        ]);

        return (int)$pdo->lastInsertId();
    }

    private static function finishNotification(PDO $pdo, int $id, string $status, ?string $error): void
    {
        $stmt = $pdo->prepare(
            'UPDATE notifications
             SET status = :status, error_message = :error, sent_at = :sent_at, updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':status'  => $status,
            ':error'   => $error === null ? null : mb_substr($error, 0, 500),
            ':sent_at' => $status === 'sent' ? date('Y-m-d H:i:s') : null,
            ':id'      => $id,
        ]);
    }

    private static function markEntityNotified(string $entityType, int $entityId): void
    {
        $tables = [
            'mood_entry' => 'mood_entries',
            'exercise'   => 'activity_exercises',
        ];
        if (!isset($tables[$entityType])) {
            return;
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE ' . $tables[$entityType] . ' SET notified_at = NOW() WHERE id = :id AND notified_at IS NULL'
        );
        $stmt->execute([':id' => $entityId]);
    }

    private static function startScan(PDO $pdo): int
    {
        $stmt = $pdo->prepare('INSERT INTO notification_scan_runs (started_at) VALUES (NOW())');
        $stmt->execute();

        return (int)$pdo->lastInsertId();
    }

    /** @param array{scanned:int, notified:int, failed:int, run_id:int} $stats */
    private static function finishScan(PDO $pdo, int $runId, array $stats): void
    {
        $stmt = $pdo->prepare(
            'UPDATE notification_scan_runs
             SET finished_at = NOW(), scanned = :scanned, notified = :notified, failed = :failed
             WHERE id = :id'
        );
        $stmt->execute([
            ':scanned'  => $stats['scanned'],
            ':notified' => $stats['notified'],
            ':failed'   => $stats['failed'],
            ':id'       => $runId,
        ]);
    }

    public static function logError(string $message): void
    {
        $line = '[' . date('c') . '] ' . $message . PHP_EOL;
        $dir  = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/notifications.log', $line, FILE_APPEND | LOCK_EX);
        error_log('[Hippocrates notification] ' . $message);
    }
}
