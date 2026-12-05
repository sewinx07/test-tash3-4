<?php
declare(strict_types=1);

/**
 * Tache 3 — Notifications e-mail / SMS.
 */

final class MhRecordingChannel implements NotificationChannelInterface
{
    /** @var array<int, array{recipient:string, subject:string, message:string}> */
    public array $sent = [];

    public function __construct(private string $channelName, private bool $fail = false)
    {
    }

    public function name(): string
    {
        return $this->channelName;
    }

    public function send(string $recipient, string $subject, string $message): bool
    {
        if ($this->fail) {
            throw new RuntimeException('Panne fournisseur simulée.');
        }

        $this->sent[] = ['recipient' => $recipient, 'subject' => $subject, 'message' => $message];
        return true;
    }
}

function mh_reset_notification_overrides(): void
{
    NotificationService::setChannels(null);
    NotificationService::setAdminRecipients(null);
}

function mh_test_admin(): array
{
    return [[
        'id'       => null,
        'username' => 'admin_test',
        'email'    => 'admin@example.test',
        'phone'    => '+21620002222',
    ]];
}

mh_test('Notification : utilisateur et administrateur sur e-mail et SMS', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $email = new MhRecordingChannel('email');
        $sms   = new MhRecordingChannel('sms');
        NotificationService::setChannels(['email' => $email, 'sms' => $sms]);
        NotificationService::setAdminRecipients(mh_test_admin());

        try {
            $userId = mh_create_user($pdo, 'notif_both', '+21620001111');
            $user   = MentalHealthController::findUser($userId);
            mh_assert_true($user !== null, 'Utilisateur de test introuvable.');

            $result = NotificationService::notify($user, NotificationService::adminRecipients(), 'exercise_created', [
                'entity_type' => 'exercise',
                'entity_id'   => 900001,
                'title'       => 'Marche de test',
                'type'        => 'Marche',
                'datetime'    => '2026-12-05 10:00:00',
                'description' => '30 minutes.',
            ]);

            mh_assert_same(4, $result['sent'], 'Quatre envois attendus (2 destinataires × 2 canaux).');
            mh_assert_same(0, $result['failed']);
            mh_assert_count(2, $email->sent);
            mh_assert_count(2, $sms->sent);

            $emailRecipients = array_column($email->sent, 'recipient');
            mh_assert_true(in_array('admin@example.test', $emailRecipients, true), 'Admin absent des e-mails.');
            mh_assert_true(in_array($user->getEmail(), $emailRecipients, true), 'Utilisateur absent des e-mails.');

            $smsRecipients = array_column($sms->sent, 'recipient');
            mh_assert_true(in_array('+21620002222', $smsRecipients, true), 'Admin absent des SMS.');
            mh_assert_true(in_array('+21620001111', $smsRecipients, true), 'Utilisateur absent des SMS.');

            $rows = $pdo->query(
                "SELECT recipient_role, channel, status FROM notifications
                 WHERE entity_type = 'exercise' AND entity_id = 900001"
            )->fetchAll();
            mh_assert_count(4, $rows);
            foreach ($rows as $row) {
                mh_assert_same('sent', $row['status']);
            }
        } finally {
            mh_reset_notification_overrides();
        }
    });
});

mh_test('Notification : aucun doublon lors d\'un second appel', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $email = new MhRecordingChannel('email');
        $sms   = new MhRecordingChannel('sms');
        NotificationService::setChannels(['email' => $email, 'sms' => $sms]);
        NotificationService::setAdminRecipients(mh_test_admin());

        try {
            $userId = mh_create_user($pdo, 'notif_once');
            $user   = MentalHealthController::findUser($userId);
            $context = [
                'entity_type' => 'mood_entry',
                'entity_id'   => 900002,
                'title'       => 'Humeur 7/10',
                'type'        => 'Journal d\'humeur',
                'datetime'    => '2026-12-05 18:00:00',
                'description' => 'Note de test.',
            ];

            $first  = NotificationService::notify($user, NotificationService::adminRecipients(), 'mood_created', $context);
            $second = NotificationService::notify($user, NotificationService::adminRecipients(), 'mood_created', $context);

            mh_assert_same(4, $first['sent']);
            mh_assert_same(0, $second['sent'], 'Aucun nouvel envoi ne doit être effectué.');
            mh_assert_same(4, $second['skipped']);
            mh_assert_count(2, $email->sent, 'Les e-mails ne doivent pas être dupliqués.');
            mh_assert_count(2, $sms->sent, 'Les SMS ne doivent pas être dupliqués.');

            $count = (int)$pdo->query(
                "SELECT COUNT(*) FROM notifications WHERE entity_type = 'mood_entry' AND entity_id = 900002"
            )->fetchColumn();
            mh_assert_same(4, $count);
        } finally {
            mh_reset_notification_overrides();
        }
    });
});

mh_test('Scan : détection des enregistrements non notifiés', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $pdo->exec('UPDATE mood_entries SET notified_at = NOW() WHERE notified_at IS NULL');
        $pdo->exec('UPDATE activity_exercises SET notified_at = NOW() WHERE notified_at IS NULL');

        $email = new MhRecordingChannel('email');
        $sms   = new MhRecordingChannel('sms');
        NotificationService::setChannels(['email' => $email, 'sms' => $sms]);
        NotificationService::setAdminRecipients(mh_test_admin());

        try {
            $userId = mh_create_user($pdo, 'scan_user', '+21620003333');
            $stmt   = $pdo->prepare(
                'INSERT INTO mood_entries
                    (user_id, entry_datetime, mood_level, factor_sleep, note)
                 VALUES (:uid, :dt, 5, 0, :note)'
            );
            $stmt->execute([
                ':uid'  => $userId,
                ':dt'   => date('Y-m-d 09:00:00'),
                ':note' => 'Entrée créée sans notification.',
            ]);
            $moodId = (int)$pdo->lastInsertId();

            $stats = NotificationService::scanMissed(100);

            mh_assert_same(1, $stats['scanned']);
            mh_assert_same(1, $stats['notified']);
            mh_assert_same(0, $stats['failed']);
            mh_assert_count(2, $email->sent, 'Le scan doit notifier l\'utilisateur et l\'admin.');

            $notifiedAt = $pdo->query(
                'SELECT notified_at FROM mood_entries WHERE id = ' . $moodId
            )->fetchColumn();
            mh_assert_true($notifiedAt !== null && $notifiedAt !== false, 'notified_at doit être renseigné après un scan réussi.');
        } finally {
            mh_reset_notification_overrides();
        }
    });
});

mh_test('Notification : panne fournisseur non bloquante puis reprise', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $failing = new MhRecordingChannel('email', true);
        NotificationService::setChannels(['email' => $failing]);
        NotificationService::setAdminRecipients(mh_test_admin());

        try {
            $userId = mh_create_user($pdo, 'notif_fail', '+21620004444');
            $stmt   = $pdo->prepare(
                'INSERT INTO activity_exercises (user_id, title, activity_type, duration)
                 VALUES (:uid, :title, :type, 20)'
            );
            $stmt->execute([':uid' => $userId, ':title' => 'Exercice résilient', ':type' => 'walking']);
            $exerciseId = (int)$pdo->lastInsertId();

            $user    = MentalHealthController::findUser($userId);
            $context = [
                'entity_type' => 'exercise',
                'entity_id'   => $exerciseId,
                'title'       => 'Exercice résilient',
                'type'        => 'Marche',
                'datetime'    => date('Y-m-d H:i:s'),
                'description' => '20 minutes.',
            ];

            $result = NotificationService::notify($user, NotificationService::adminRecipients(), 'exercise_created', $context);

            mh_assert_same(0, $result['sent']);
            mh_assert_same(2, $result['failed'], 'Les deux destinataires doivent échouer sans exception.');
            $notifiedAt = $pdo->query('SELECT notified_at FROM activity_exercises WHERE id = ' . $exerciseId)->fetchColumn();
            mh_assert_true($notifiedAt === null, 'Un échec ne doit pas marquer l\'élément comme notifié.');

            $failedRows = (int)$pdo->query(
                "SELECT COUNT(*) FROM notifications
                 WHERE entity_type = 'exercise' AND entity_id = {$exerciseId} AND status = 'failed'"
            )->fetchColumn();
            mh_assert_same(2, $failedRows);

            $recovered = new MhRecordingChannel('email');
            NotificationService::setChannels(['email' => $recovered]);
            $retry = NotificationService::notify($user, NotificationService::adminRecipients(), 'exercise_created', $context);

            mh_assert_same(2, $retry['sent'], 'La reprise doit réutiliser les lignes en échec.');
            mh_assert_count(2, $recovered->sent, 'Les deux destinataires doivent être renvoyés après reprise.');
            $notifiedAt = $pdo->query('SELECT notified_at FROM activity_exercises WHERE id = ' . $exerciseId)->fetchColumn();
            mh_assert_true($notifiedAt !== null && $notifiedAt !== false, 'Une reprise réussie doit renseigner notified_at.');
        } finally {
            mh_reset_notification_overrides();
        }
    });
});
