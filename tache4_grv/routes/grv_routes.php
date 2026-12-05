<?php
declare(strict_types=1);

/**
 * Tache 4 — Routes du module G.RV (rendez-vous + rappels).
 * Préfixe réservé : « grv_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/GrvController.php';

switch ($action) {
    /* ---------------- Front Office : données de l'utilisateur connecté ---------------- */
    case 'grv_front':
        Security::requireAuth();
        $pageTitle    = 'Mes rendez-vous — Hippocrates';
        $appointments = GrvController::myAppointments(Security::currentUserId());
        require __DIR__ . '/../views/grv/front_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_reminders':
        Security::requireAuth();
        $pageTitle    = 'Mes rappels — Hippocrates';
        $reminders    = GrvController::myReminders(Security::currentUserId());
        $appointments = GrvController::appointmentsForUser(Security::currentUserId());
        require __DIR__ . '/../views/grv/front_reminders.php';
        $routeHandled = true;
        break;

    case 'grv_create':
        GrvController::createAppointment(false);
        $routeHandled = true;
        break;

    case 'grv_update':
        GrvController::updateAppointment(false);
        $routeHandled = true;
        break;

    case 'grv_delete':
        GrvController::deleteAppointment(false);
        $routeHandled = true;
        break;

    case 'grv_reminder_create':
        GrvController::createReminder(false);
        $routeHandled = true;
        break;

    case 'grv_reminder_update':
        GrvController::updateReminder(false);
        $routeHandled = true;
        break;

    case 'grv_reminder_delete':
        GrvController::deleteReminder(false);
        $routeHandled = true;
        break;

    /* ---------------- Back Office : toutes les données (admin) ---------------- */
    case 'grv_admin':
        Security::requireRole('admin');
        $pageTitle    = 'Rendez-vous — Administration';
        $appointments = GrvController::allAppointments();
        $users        = GrvController::allUsers();
        require __DIR__ . '/../views/grv/admin_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_admin_reminders':
        Security::requireRole('admin');
        $pageTitle    = 'Rappels — Administration';
        $reminders    = GrvController::allReminders();
        $appointments = GrvController::allAppointments();
        $users        = GrvController::allUsers();
        require __DIR__ . '/../views/grv/admin_reminders.php';
        $routeHandled = true;
        break;

    case 'grv_admin_create':
        GrvController::createAppointment(true);
        $routeHandled = true;
        break;

    case 'grv_admin_update':
        GrvController::updateAppointment(true);
        $routeHandled = true;
        break;

    case 'grv_admin_delete':
        GrvController::deleteAppointment(true);
        $routeHandled = true;
        break;

    case 'grv_admin_reminder_create':
        GrvController::createReminder(true);
        $routeHandled = true;
        break;

    case 'grv_admin_reminder_update':
        GrvController::updateReminder(true);
        $routeHandled = true;
        break;

    case 'grv_admin_reminder_delete':
        GrvController::deleteReminder(true);
        $routeHandled = true;
        break;
}
