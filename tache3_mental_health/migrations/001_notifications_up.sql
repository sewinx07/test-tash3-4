-- =====================================================================
-- Tache 3 — Migration 001 (UP) : notifications e-mail / SMS
-- À exécuter sur une base existante avant d'activer les notifications.
-- Réversible via 001_notifications_down.sql.
-- =====================================================================

USE mental_health_db;

ALTER TABLE users
    ADD COLUMN phone VARCHAR(30) NULL AFTER email;

ALTER TABLE mood_entries
    ADD COLUMN notified_at DATETIME NULL AFTER note,
    ADD KEY idx_mood_notified (notified_at);

ALTER TABLE activity_exercises
    ADD COLUMN notified_at DATETIME NULL AFTER duration,
    ADD KEY idx_exercise_notified (notified_at);

CREATE TABLE IF NOT EXISTS notifications (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    entity_type       VARCHAR(30) NOT NULL,
    entity_id         INT NOT NULL,
    user_id           INT NOT NULL,
    recipient_role    ENUM('user', 'admin') NOT NULL,
    recipient_key     VARCHAR(190) NOT NULL,
    recipient_address VARCHAR(190) NOT NULL,
    channel           ENUM('email', 'sms') NOT NULL,
    status            ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    attempts          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    error_message     VARCHAR(500) NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    sent_at           DATETIME NULL,
    UNIQUE KEY uq_notification_recipient (entity_type, entity_id, recipient_key, channel),
    KEY idx_notification_status (status),
    KEY idx_notification_user (user_id),
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_scan_runs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    started_at  DATETIME NOT NULL,
    finished_at DATETIME NULL,
    scanned     INT NOT NULL DEFAULT 0,
    notified    INT NOT NULL DEFAULT 0,
    failed      INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les données de démonstration existantes ne doivent pas déclencher un
-- envoi massif au premier scan : elles sont considérées comme déjà traitées.
UPDATE mood_entries       SET notified_at = NOW() WHERE notified_at IS NULL;
UPDATE activity_exercises SET notified_at = NOW() WHERE notified_at IS NULL;
