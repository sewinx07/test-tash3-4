<?php
declare(strict_types=1);

/**
 * MODULE 4 — Enregistrement des routes Rendez-vous & Consultations.
 * CORE : fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions préfixées par « mod4_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/AppointmentController.php';

switch ($action) {
    /* ------------------ Front Office : rendez-vous ------------------ */
    case 'mod4_appointments':
        Security::requireAuth();
        $pageTitle    = 'Mes rendez-vous — Hippocrates';
        $appointments = AppointmentController::myAppointments(Security::currentUserId());
        $slots        = AppointmentController::availableSlots();
        $professionals = AppointmentController::professionals();
        require __DIR__ . '/../views/module_4/user_appointments.php';
        $routeHandled = true;
        break;

    case 'mod4_appointment_book':
        AppointmentController::book();
        break;

    case 'mod4_appointment_reschedule':
        AppointmentController::reschedule();
        break;

    case 'mod4_appointment_cancel':
        AppointmentController::cancel();
        break;

    /* ------------------ Espace pro / Admin : consultations ------------------ */
    case 'mod4_manage':
        Security::requireAnyRole('professionnel', 'admin');
        $pageTitle     = 'Gestion des consultations — Hippocrates';
        $appointments  = AppointmentController::allAppointments();
        $slots         = AppointmentController::allSlots();
        $professionals = AppointmentController::professionals();
        $cancelCounts  = AppointmentController::patientCancelCounts();
        $isAdmin       = (($_SESSION['role'] ?? '') === 'admin');
        require __DIR__ . '/../views/module_4/manage_appointments.php';
        $routeHandled = true;
        break;

    case 'mod4_slot_create':
        AppointmentController::slotCreate();
        break;

    case 'mod4_slot_batch':
        AppointmentController::slotBatchCreate();
        break;

    case 'mod4_slot_update':
        AppointmentController::slotUpdate();
        break;

    case 'mod4_slot_delete':
        AppointmentController::slotDelete();
        break;

    case 'mod4_appointment_status':
        AppointmentController::appointmentStatus();
        break;
}
