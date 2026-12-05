-- =====================================================================
-- Tache 3 — Migration 001 (DOWN) : retrait des notifications
-- Supprime les tables et colonnes ajoutées par 001_notifications_up.sql.
-- =====================================================================

USE mental_health_db;

DROP TABLE IF EXISTS notification_scan_runs;
DROP TABLE IF EXISTS notifications;

ALTER TABLE mood_entries
    DROP INDEX idx_mood_notified,
    DROP COLUMN notified_at;

ALTER TABLE activity_exercises
    DROP INDEX idx_exercise_notified,
    DROP COLUMN notified_at;

ALTER TABLE users
    DROP COLUMN phone;
