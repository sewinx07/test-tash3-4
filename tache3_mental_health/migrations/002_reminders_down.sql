-- =====================================================================
-- Tache 3 — Migration 002 (DOWN) : retrait des rappels planifiés
-- =====================================================================

USE mental_health_db;

DROP TABLE IF EXISTS reminder_states;

ALTER TABLE activity_exercises
    DROP INDEX idx_exercise_scheduled,
    DROP COLUMN scheduled_at;
