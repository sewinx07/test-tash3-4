-- =====================================================================
-- Tache 4 — G.RV
-- Rendez-vous (R.V) + rappels
-- Base autonome : grv_db
-- Mot de passe de tous les comptes de démonstration : Hippocrates2026!
-- =====================================================================

CREATE DATABASE IF NOT EXISTS grv_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE grv_db;

-- Réinstallation propre (base dédiée à cette application uniquement).
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- 01 — UTILISATEURS (table minimale partagée par les deux entités)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status     ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 02 — RENDEZ-VOUS (R.V)
-- Un R.V appartient à un utilisateur. La clé unique (user_id, start_datetime)
-- interdit deux R.V au même utilisateur à la même date/heure.
-- `filtre` = catégorie/tag du R.V, `plats` = préférence alimentaire optionnelle.
-- ---------------------------------------------------------------------
CREATE TABLE appointments (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    filtre         VARCHAR(100) NOT NULL,
    plats          VARCHAR(255) NULL,
    reason         VARCHAR(255) NOT NULL,
    notes          TEXT NULL,
    start_datetime DATETIME NOT NULL,
    location       VARCHAR(255) NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rv_user_start (user_id, start_datetime),
    KEY idx_rv_start (start_datetime),
    CONSTRAINT fk_rv_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_rv_filtre CHECK (CHAR_LENGTH(filtre) BETWEEN 1 AND 100),
    CONSTRAINT chk_rv_reason CHECK (CHAR_LENGTH(reason) BETWEEN 3 AND 255),
    CONSTRAINT chk_rv_location CHECK (CHAR_LENGTH(location) BETWEEN 2 AND 255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 03 — RAPPELS
-- Un rappel référence un R.V et son propriétaire. La suppression du R.V
-- supprime automatiquement ses rappels (ON DELETE CASCADE).
-- `remind_at` doit rester antérieur à `appointments.start_datetime`
-- (règle contrôlée en PHP, une contrainte CHECK ne pouvant pas lire
-- une autre table).
-- ---------------------------------------------------------------------
CREATE TABLE reminders (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    rv_id      INT NOT NULL,
    filtre     VARCHAR(100) NOT NULL,
    remind_at  DATETIME NOT NULL,
    frequency  ENUM('once', 'daily', 'weekly') NOT NULL DEFAULT 'once',
    status     ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reminder_user (user_id),
    KEY idx_reminder_rv (rv_id),
    KEY idx_reminder_at (remind_at),
    CONSTRAINT fk_reminder_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reminder_rv FOREIGN KEY (rv_id)
        REFERENCES appointments(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_reminder_filtre CHECK (CHAR_LENGTH(filtre) BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DONNÉES DE DÉMONSTRATION
-- =====================================================================

INSERT INTO users (id, username, email, password, role, status) VALUES
(1, 'admin',    'admin@grv.local', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'admin', 'active'),
(2, 'sophie_m', 'user@grv.local',  '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active'),
(3, 'karim_b',  'user2@grv.local', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active'),
(4, 'ines_t',   'user3@grv.local', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active');

INSERT INTO appointments
    (id, user_id, filtre, plats, reason, notes, start_datetime, location)
VALUES
(1, 2, 'Consultation', 'Régime méditerranéen', 'Suivi nutritionnel', 'Apporter le carnet alimentaire',
    TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00'), 'Cabinet A - Espace santé'),
(2, 2, 'Suivi', NULL, 'Bilan mensuel', NULL,
    TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 7 DAY), '14:30:00'), 'Visioconférence'),
(3, 3, 'Urgence', 'Repas léger', 'Douleur abdominale', 'Prévoir les analyses',
    TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00'), 'Urgences - Bloc B'),
(4, 4, 'Consultation', 'Végétarien', 'Contrôle annuel', NULL,
    TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '16:00:00'), 'Cabinet C'),
(5, 3, 'Suivi', NULL, 'Contrôle tension', NULL,
    TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:00:00'), 'Cabinet B');

INSERT INTO reminders (user_id, rv_id, filtre, remind_at, frequency, status) VALUES
(2, 1, 'Consultation', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00'), 'once',   'active'),
(2, 1, 'Consultation', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00'), 'daily',  'active'),
(2, 2, 'Suivi',        TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 6 DAY), '14:30:00'), 'once',   'disabled'),
(3, 3, 'Urgence',      TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:30:00'), 'once',   'active'),
(4, 4, 'Consultation', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '16:00:00'), 'weekly', 'active');
