<?php
declare(strict_types=1);

/**
 * Tache 3 — Scan planifié des notifications manquées.
 *
 * Usage (depuis la racine de l'application) :
 *     php bin/scan-notifications.php [limite]
 *
 * Exemple de planification (cron, toutes les 5 minutes) :
 *     * /5 * * * * cd /chemin/tache3_mental_health && php bin/scan-notifications.php >> storage/logs/scan.log 2>&1
 */

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/services/NotificationService.php';

$limit = 100;
if (isset($argv[1]) && ctype_digit((string)$argv[1])) {
    $limit = (int)$argv[1];
}

try {
    $stats = NotificationService::scanMissed($limit);
    $last  = NotificationService::lastScanAt();
    fwrite(STDOUT, sprintf(
        "Scan terminé : %d enregistrement(s), %d notifié(s), %d échec(s). Dernier scan : %s\n",
        $stats['scanned'],
        $stats['notified'],
        $stats['failed'],
        $last ?? '—'
    ));
    exit(0);
} catch (Throwable $exception) {
    NotificationService::logError('scan-notifications : ' . $exception->getMessage());
    fwrite(STDERR, 'Scan impossible : ' . $exception->getMessage() . "\n");
    exit(1);
}
