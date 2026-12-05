<?php
declare(strict_types=1);

/**
 * Tache 3 — Rappels in-app des exercices planifiés.
 */

function mh_reminder_time(string $modifier): string
{
    return date('Y-m-d H:i:s', strtotime($modifier));
}

function mh_reminder_ids(array $items): array
{
    return array_map(static fn (array $item): int => (int)$item['id'], $items);
}

mh_test('Rappels : fenêtre de 15 minutes et éléments en retard', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId  = mh_create_user($pdo, 'reminder_window');
        $dueId   = mh_insert_exercise($pdo, $userId, 'Rappel proche', 'walking', 30, mh_reminder_time('+5 minutes'));
        $lateId  = mh_insert_exercise($pdo, $userId, 'Rappel en retard', 'yoga', 30, mh_reminder_time('-20 minutes'));
        mh_insert_exercise($pdo, $userId, 'Trop loin', 'running', 30, mh_reminder_time('+45 minutes'));
        mh_insert_exercise($pdo, $userId, 'Sans rappel', 'other', 30, null);

        $items = MentalHealthController::dueReminders($userId);

        mh_assert_count(2, $items, 'Seuls les éléments dus ou en retard doivent remonter.');
        $ids = mh_reminder_ids($items);
        mh_assert_true(in_array($dueId, $ids, true), 'Le rappel proche est absent.');
        mh_assert_true(in_array($lateId, $ids, true), 'Le rappel en retard est absent.');

        $byId = [];
        foreach ($items as $item) {
            $byId[$item['id']] = $item;
        }
        mh_assert_same(false, $byId[$dueId]['overdue']);
        mh_assert_same(true, $byId[$lateId]['overdue']);
        mh_assert_same('Marche', $byId[$dueId]['type_label']);
        mh_assert_true(isset($byId[$dueId]['datetime_iso']) && preg_match('/[+-]\d{2}:\d{2}$|Z$/', $byId[$dueId]['datetime_iso']) === 1, 'La date ISO doit inclure un fuseau.');
        mh_assert_true(str_contains($byId[$dueId]['url'], 'action=mh_front_exercises'), 'Le lien vers l\'élément est absent.');
    });
});

mh_test('Rappels : « Vu » masque l\'élément pour cet utilisateur uniquement', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId  = mh_create_user($pdo, 'reminder_dismiss');
        $otherId = mh_create_user($pdo, 'reminder_other');
        $itemId  = mh_insert_exercise($pdo, $userId, 'À marquer vu', 'walking', 30, mh_reminder_time('+2 minutes'));
        $otherItem = mh_insert_exercise($pdo, $otherId, 'Autre utilisateur', 'running', 30, mh_reminder_time('+2 minutes'));

        mh_assert_count(1, MentalHealthController::dueReminders($userId));
        $ack = MentalHealthController::acknowledgeReminder($userId, $itemId, 'dismiss');
        mh_assert_same(true, $ack['ok']);
        mh_assert_count(0, MentalHealthController::dueReminders($userId), 'Un élément vu ne doit plus être affiché.');

        // L'élément d'un autre utilisateur ne doit jamais être accessible.
        $foreign = MentalHealthController::acknowledgeReminder($userId, $otherItem, 'dismiss');
        mh_assert_same(false, $foreign['ok']);
        mh_assert_same('not_found', $foreign['error']);
        mh_assert_count(1, MentalHealthController::dueReminders($otherId), 'L\'autre utilisateur doit toujours voir son rappel.');
    });
});

mh_test('Rappels : report de 5 minutes puis réapparition', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $userId = mh_create_user($pdo, 'reminder_snooze');
        $itemId = mh_insert_exercise($pdo, $userId, 'À reporter', 'cycling', 20, mh_reminder_time('+3 minutes'));

        $ack = MentalHealthController::acknowledgeReminder($userId, $itemId, 'snooze', 5);
        mh_assert_same(true, $ack['ok']);
        mh_assert_same('snooze', $ack['action']);
        mh_assert_true($ack['snoozed_until'] !== null, 'snoozed_until doit être enregistré.');
        mh_assert_count(0, MentalHealthController::dueReminders($userId), 'Un rappel reporté doit être masqué.');

        // Simule l'échéance du report pour vérifier la réapparition.
        $pdo->prepare('UPDATE reminder_states SET snoozed_until = :past WHERE user_id = :uid AND item_id = :item')
            ->execute([':past' => mh_reminder_time('-1 minute'), ':uid' => $userId, ':item' => $itemId]);
        mh_assert_count(1, MentalHealthController::dueReminders($userId), 'Le rappel doit réapparaître après le report.');

        $invalid = MentalHealthController::acknowledgeReminder($userId, $itemId, 'snooze', 7);
        mh_assert_same(false, $invalid['ok']);
        mh_assert_same('invalid_minutes', $invalid['error']);
    });
});

mh_test('Pré-alerte : un seul e-mail/SMS par exercice planifié', function (): void {
    mh_with_transaction(function (PDO $pdo): void {
        $email = new MhRecordingChannel('email');
        NotificationService::setChannels(['email' => $email]);
        NotificationService::setAdminRecipients(mh_test_admin());

        try {
            // Isole le test des exercices planifiés déjà présents dans les données de démonstration.
            $pdo->exec('UPDATE activity_exercises SET scheduled_at = NULL WHERE scheduled_at IS NOT NULL');

            $userId = mh_create_user($pdo, 'reminder_prealert');
            mh_insert_exercise($pdo, $userId, 'Pré-alerte', 'running', 30, mh_reminder_time('+5 minutes'));

            $first  = NotificationService::notifyUpcoming(15, 100);
            $second = NotificationService::notifyUpcoming(15, 100);

            mh_assert_same(1, $first['scanned']);
            mh_assert_same(1, $first['notified']);
            mh_assert_same(0, $second['scanned'], 'Une pré-alerte déjà envoyée ne doit pas être renvoyée.');
            mh_assert_count(2, $email->sent, 'Utilisateur + administrateur attendus une seule fois.');
        } finally {
            mh_reset_notification_overrides();
        }
    });
});
