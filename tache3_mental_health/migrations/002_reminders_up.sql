-- =====================================================================
-- Tache 3 — Migration 002 (UP) : rappels des actions planifiées
-- Ajoute la date planifiée des exercices et l'état des rappels par
-- utilisateur. Réversible via 002_reminders_down.sql.
-- =====================================================================

USE mental_health_db;

ALTER TABLE activity_exercises
    ADD COLUMN scheduled_at DATETIME NULL AFTER duration,
    ADD KEY idx_exercise_scheduled (scheduled_at);

CREATE TABLE IF NOT EXISTS reminder_states (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    item_type     ENUM('exercise') NOT NULL DEFAULT 'exercise',
    item_id       INT NOT NULL,
    dismissed_at  DATETIME NULL,
    snoozed_until DATETIME NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reminder_state (user_id, item_type, item_id),
    KEY idx_reminder_snoozed (snoozed_until),
    CONSTRAINT fk_reminder_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
