<?php
declare(strict_types=1);

/**
 * Tache 3 — Pré-alerte e-mail/SMS des actions planifiées (facultative).
 *
 * Usage (depuis la racine de l'application) :
 *     php bin/send-reminders.php [fenêtre_minutes] [limite]
 *
 * Exemple de cron (toutes les 10 minutes) :
 *     * /10 * * * * cd /chemin/tache3_mental_health && php bin/send-reminders.php >> storage/logs/reminders.log 2>&1
 *
 * Nécessite MAIL_ENABLED ou SMS_ENABLED ainsi que les contacts admin.
 */

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/services/NotificationService.php';

$window = isset($argv[1]) && ctype_digit((string)$argv[1]) ? (int)$argv[1] : 15;
$limit  = isset($argv[2]) && ctype_digit((string)$argv[2]) ? (int)$argv[2] : 100;

try {
    $stats = NotificationService::notifyUpcoming($window, $limit);
    fwrite(STDOUT, sprintf(
        "Pré-alertes terminées : %d élément(s) examiné(s), %d notifié(s), %d échec(s).\n",
        $stats['scanned'],
        $stats['notified'],
        $stats['failed']
    ));
    exit(0);
} catch (Throwable $exception) {
    NotificationService::logError('send-reminders : ' . $exception->getMessage());
    fwrite(STDERR, 'Pré-alertes impossibles : ' . $exception->getMessage() . "\n");
    exit(1);
}
