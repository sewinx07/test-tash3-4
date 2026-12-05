-- =====================================================================
-- Tache 3 — Santé mentale
-- Journal d'humeur + exercices d'activité
-- Base autonome : mental_health_db
-- Mot de passe de tous les comptes de démonstration : Hippocrates2026!
-- =====================================================================

CREATE DATABASE IF NOT EXISTS mental_health_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mental_health_db;

-- Réinstallation propre (base dédiée à cette application uniquement).
DROP TABLE IF EXISTS activity_exercises;
DROP TABLE IF EXISTS mood_entries;
DROP TABLE IF EXISTS reminder_states;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS notification_scan_runs;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- 01 — UTILISATEURS (table minimale partagée par les deux entités)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    phone      VARCHAR(30)  NULL,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status     ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 02 — JOURNAL D'HUMEUR
-- Une entrée = un utilisateur, une date/heure, un niveau 1..10 et 5 facteurs.
-- `entry_date` est une colonne générée : elle sert à imposer la règle
-- « au plus une entrée par utilisateur et par jour ».
-- ---------------------------------------------------------------------
CREATE TABLE mood_entries (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    entry_datetime    DATETIME NOT NULL,
    entry_date        DATE GENERATED ALWAYS AS (DATE(entry_datetime)) STORED,
    mood_level        TINYINT NOT NULL,
    factor_sleep      TINYINT(1) NOT NULL DEFAULT 0,
    factor_work       TINYINT(1) NOT NULL DEFAULT 0,
    factor_relations  TINYINT(1) NOT NULL DEFAULT 0,
    factor_sport      TINYINT(1) NOT NULL DEFAULT 0,
    factor_motivation TINYINT(1) NOT NULL DEFAULT 0,
    note              TEXT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notified_at       DATETIME NULL,
    UNIQUE KEY uq_mood_user_day (user_id, entry_date),
    KEY idx_mood_user_datetime (user_id, entry_datetime),
    KEY idx_mood_notified (notified_at),
    CONSTRAINT fk_mood_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_mood_level CHECK (mood_level BETWEEN 1 AND 10),
    CONSTRAINT chk_factor_sleep CHECK (factor_sleep IN (0, 1)),
    CONSTRAINT chk_factor_work CHECK (factor_work IN (0, 1)),
    CONSTRAINT chk_factor_relations CHECK (factor_relations IN (0, 1)),
    CONSTRAINT chk_factor_sport CHECK (factor_sport IN (0, 1)),
    CONSTRAINT chk_factor_motivation CHECK (factor_motivation IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 03 — EXERCICES D'ACTIVITÉ
-- `duration` est exprimée en minutes (entier strictement positif).
-- ---------------------------------------------------------------------
CREATE TABLE activity_exercises (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    title         VARCHAR(150) NOT NULL,
    activity_type ENUM('walking', 'running', 'swimming', 'cycling', 'yoga', 'strength', 'other')
                  NOT NULL DEFAULT 'other',
    duration      INT NOT NULL,
    scheduled_at  DATETIME NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notified_at   DATETIME NULL,
    KEY idx_exercise_user (user_id),
    KEY idx_exercise_type (activity_type),
    KEY idx_exercise_scheduled (scheduled_at),
    KEY idx_exercise_notified (notified_at),
    CONSTRAINT fk_exercise_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_exercise_duration CHECK (duration BETWEEN 1 AND 600)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 04 — NOTIFICATIONS (e-mail / SMS)
-- Une ligne par destinataire, canal et entité : la clé unique empêche
-- tout doublon lors des reprises par le scan planifié.
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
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

-- Historique des analyses planifiées (dernier passage, volumes traités).
CREATE TABLE notification_scan_runs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    started_at  DATETIME NOT NULL,
    finished_at DATETIME NULL,
    scanned     INT NOT NULL DEFAULT 0,
    notified    INT NOT NULL DEFAULT 0,
    failed      INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 05 — ÉTAT DES RAPPELS PAR UTILISATEUR
-- « Vu » (dismissed_at) et « Rappeler plus tard » (snoozed_until) sont
-- mémorisés séparément pour chaque utilisateur et chaque élément.
-- ---------------------------------------------------------------------
CREATE TABLE reminder_states (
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

-- =====================================================================
-- DONNÉES DE DÉMONSTRATION
-- =====================================================================

INSERT INTO users (id, username, email, phone, password, role, status) VALUES
(1, 'admin',    'admin@mental.local', '+21620000001', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'admin', 'active'),
(2, 'sophie_m', 'user@mental.local',  '+21620000002', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active'),
(3, 'karim_b',  'user2@mental.local', '+21620000003', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active'),
(4, 'ines_t',   'user3@mental.local', '+21620000004', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active');

INSERT INTO mood_entries
    (user_id, entry_datetime, mood_level, factor_sleep, factor_work, factor_relations, factor_sport, factor_motivation, note, notified_at)
VALUES
(2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '20:30:00'), 8, 1, 0, 0, 1, 1, 'Bonne journée après une marche.', NOW()),
(2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '21:00:00'), 6, 0, 1, 1, 0, 1, 'Journée chargée au travail, mais discussion utile.', NOW()),
(3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:15:00'), 7, 1, 1, 0, 0, 0, 'Sommeil correct, pression professionnelle.', NOW()),
(4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:00:00'), 9, 0, 0, 0, 1, 1, 'Natation matinale très motivante.', NOW());

INSERT INTO activity_exercises (user_id, title, activity_type, duration, notified_at, scheduled_at) VALUES
(2, 'Marche au parc',      'walking',  45, NOW(), DATE_ADD(NOW(), INTERVAL 10 MINUTE)),
(2, 'Yoga du soir',        'yoga',     30, NOW(), DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(3, 'Course matinale',     'running',  30, NOW(), DATE_ADD(NOW(), INTERVAL 45 MINUTE)),
(4, 'Natation détente',    'swimming', 60, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY)),
(2, 'Renforcement doux',   'strength', 25, NOW(), NULL);
