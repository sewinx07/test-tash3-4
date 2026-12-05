-- =====================================================================
-- Hippocrates — Plateforme web de suivi du bien-être et de mise en relation
--        avec les professionnels de santé
-- Projet Web Technologies — ESPRIT 2026-2027
-- Schéma complet : 12 tables (users + 11 tables de modules)
-- Tous les comptes de démonstration utilisent : Hippocrates2026!
-- =====================================================================

CREATE DATABASE IF NOT EXISTS hippocrates_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hippocrates_db;

-- ---------------------------------------------------------------------
-- 01 — COMPTES (partagé, référence de tous les modules)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('user', 'professionnel', 'admin') NOT NULL DEFAULT 'user',
    status     ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 02 — MODULE 1 : PROFIL SANTÉ
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS health_profiles (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    age           INT NULL,
    weight        DECIMAL(5,2) NULL,
    height        DECIMAL(5,2) NULL,
    medical_notes TEXT NULL,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_hp_user (user_id),
    CONSTRAINT fk_hp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 03 — MODULE 2 : PROGRAMMES SPORTIFS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sport_programs (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    professional_id INT NOT NULL,
    assigned_user_id INT NULL,
    title           VARCHAR(150) NOT NULL,
    level           ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'beginner',
    objective       VARCHAR(255) NOT NULL,
    description     TEXT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sp_professional (professional_id),
    KEY idx_sp_patient (assigned_user_id),
    CONSTRAINT fk_sp_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sp_patient FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 04 — MODULE 2 : SÉANCES D'ENTRAÎNEMENT
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS workout_sessions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    program_id      INT NULL,
    session_date    DATE NOT NULL,
    duration        INT NOT NULL,
    calories_burned INT NOT NULL DEFAULT 0,
    note            VARCHAR(255) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ws_user_date (user_id, session_date),
    KEY idx_ws_program (program_id),
    CONSTRAINT fk_ws_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ws_program FOREIGN KEY (program_id) REFERENCES sport_programs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 05 — MODULE 3 : CATALOGUE DES ALIMENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS foods (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(150) NOT NULL UNIQUE,
    calories_per_100g DECIMAL(7,2) NOT NULL,
    proteins          DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    carbs             DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    fats              DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_foods_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 06 — MODULE 3 : REPAS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS meals (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    food_id    INT NOT NULL,
    meal_date  DATE NOT NULL,
    meal_type  ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    quantity   DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_meals_user_date (user_id, meal_date),
    KEY idx_meals_food (food_id),
    CONSTRAINT fk_meals_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_meals_food FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 07 — MODULE 4 : CRÉNEAUX DE CONSULTATION
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultation_slots (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    professional_id  INT NOT NULL,
    slot_date        DATETIME NOT NULL,
    duration         INT NOT NULL DEFAULT 30,
    status           ENUM('available', 'booked', 'closed') NOT NULL DEFAULT 'available',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_slot_pro_date (professional_id, slot_date),
    KEY idx_slot_status (status),
    CONSTRAINT fk_slot_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 08 — MODULE 4 : RENDEZ-VOUS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    professional_id  INT NOT NULL,
    slot_id          INT NULL,
    appointment_date DATETIME NOT NULL,
    reason           VARCHAR(255) NOT NULL,
    status           ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    follow_up_notes  TEXT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_appt_patient_date (patient_id, appointment_date),
    KEY idx_appt_pro_date (professional_id, appointment_date),
    KEY idx_appt_status (status),
    KEY idx_appt_slot (slot_id),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_slot FOREIGN KEY (slot_id) REFERENCES consultation_slots(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 09 — MODULE 5 : CATÉGORIES D'ARTICLES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10 — MODULE 5 : ARTICLES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS articles (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    author_id    INT NOT NULL,
    category_id  INT NOT NULL,
    title        VARCHAR(200) NOT NULL,
    content      TEXT NOT NULL,
    status       ENUM('draft', 'pending', 'published', 'rejected') NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    published_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_articles_title (title),
    KEY idx_articles_status (status),
    KEY idx_articles_category (category_id),
    KEY idx_articles_author (author_id),
    CONSTRAINT fk_articles_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_articles_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11 — MODULE 6 : EXERCICES DE RELAXATION
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS relaxation_exercises (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    type        ENUM('breathing', 'meditation', 'stretching') NOT NULL DEFAULT 'breathing',
    duration    INT NOT NULL,
    description TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_exercises_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12 — MODULE 6 : HUMEURS QUOTIDIENNES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mood_entries (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    exercise_id  INT NULL,
    entry_date   DATE NOT NULL,
    mood_level   TINYINT NOT NULL,
    stress_score TINYINT NOT NULL,
    note         TEXT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mood_user_date (user_id, entry_date),
    KEY idx_mood_exercise (exercise_id),
    CONSTRAINT fk_mood_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mood_exercise FOREIGN KEY (exercise_id) REFERENCES relaxation_exercises(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DONNÉES DE DÉMONSTRATION — mot de passe : Hippocrates2026!
-- =====================================================================

INSERT INTO users (id, username, email, password, role, status) VALUES
(1, 'admin',     'admin@hippocrates.com', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'admin',         'active'),
(2, 'dr_sophie', 'pro@hippocrates.com',   '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'professionnel', 'active'),
(3, 'dr_karim',  'pro2@hippocrates.com',  '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'professionnel', 'active'),
(4, 'sophie_m',  'user@hippocrates.com',  '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',          'active'),
(5, 'karim_b',   'user2@hippocrates.com', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',          'active'),
(6, 'ines_t',    'user3@hippocrates.com', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',          'active');

INSERT INTO health_profiles (user_id, age, weight, height, medical_notes) VALUES
(4, 28, 62.50, 168.00, 'Aucun traitement en cours. Objectif : reprendre une activité régulière.'),
(5, 35, 78.20, 175.00, 'Suivi nutritionnel en cours.'),
(6, 24, 55.00, 162.00, 'Sensibilité au stress, accompagnement bien-être en cours.');

INSERT INTO sport_programs (id, professional_id, assigned_user_id, title, level, objective, description) VALUES
(1, 2, 4, 'Remise en forme douce', 'beginner', '3 séances par semaine, 30 minutes', 'Programme progressif de marche et de renforcement articulaire.'),
(2, 2, NULL, 'Renforcement cardiovasculaire', 'intermediate', 'Améliorer l''endurance', 'Circuit training adapté avec fractions de 5 minutes.'),
(3, 3, 6, 'Mobilité et posture', 'beginner', 'Réduire les tensions cervicales', 'Étirements guidés et exercices de respiration.');

INSERT INTO workout_sessions (user_id, program_id, session_date, duration, calories_burned, note) VALUES
(4, 1, '2026-11-10', 30, 180, 'Marche rapide'),
(4, 1, '2026-11-12', 35, 210, 'Séance complète'),
(5, 2, '2026-11-11', 45, 340, 'Circuit training'),
(6, 3, '2026-11-13', 20, 85, 'Étirements du matin');

INSERT INTO foods (id, name, calories_per_100g, proteins, carbs, fats) VALUES
(1, 'Flocons d''avoine', 389.00, 16.90, 66.30, 6.90),
(2, 'Banane', 89.00, 1.10, 22.80, 0.30),
(3, 'Blanc de poulet', 165.00, 31.00, 0.00, 3.60),
(4, 'Riz complet', 111.00, 2.60, 23.00, 0.90),
(5, 'Saumon', 208.00, 20.00, 0.00, 13.00),
(6, 'Brocoli', 34.00, 2.80, 6.60, 0.40),
(7, 'Yaourt nature', 59.00, 10.00, 4.70, 0.40),
(8, 'Amandes', 579.00, 21.20, 21.60, 49.90);

INSERT INTO meals (user_id, food_id, meal_date, meal_type, quantity) VALUES
(4, 1, '2026-11-16', 'breakfast', 60.00),
(4, 2, '2026-11-16', 'snack', 120.00),
(4, 3, '2026-11-16', 'lunch', 150.00),
(5, 4, '2026-11-16', 'lunch', 200.00),
(5, 5, '2026-11-16', 'dinner', 180.00),
(6, 7, '2026-11-16', 'breakfast', 150.00);

INSERT INTO consultation_slots (id, professional_id, slot_date, duration, status) VALUES
(1, 2, '2026-11-20 09:30:00', 30, 'booked'),
(2, 2, '2026-11-20 10:00:00', 30, 'available'),
(3, 2, '2026-11-21 11:00:00', 45, 'available'),
(4, 3, '2026-11-21 14:00:00', 30, 'booked'),
(5, 3, '2026-11-22 09:00:00', 30, 'available');

INSERT INTO appointments (id, patient_id, professional_id, slot_id, appointment_date, reason, status, follow_up_notes) VALUES
(1, 4, 2, 1, '2026-11-20 09:30:00', 'Bilan de suivi activité physique', 'confirmed', NULL),
(2, 5, 3, 4, '2026-11-21 14:00:00', 'Consultation nutrition', 'pending', NULL),
(3, 6, 2, NULL, '2026-11-18 11:15:00', 'Suivi bien-être mental', 'completed', 'Humeur stable, poursuivre les exercices de respiration.');

INSERT INTO categories (id, name, description) VALUES
(1, 'Nutrition', 'Conseils alimentaires et équilibre'),
(2, 'Activité physique', 'Bouger au quotidien'),
(3, 'Santé mentale', 'Gestion du stress et du sommeil'),
(4, 'Prévention', 'Dépistage et habitudes saines');

INSERT INTO articles (id, author_id, category_id, title, content, status, published_at) VALUES
(1, 2, 1, 'Construire une assiette équilibrée', 'Une assiette équilibrée associe des légumes, une source de protéines et des féculents complets. Variez les couleurs et adaptez les portions à votre niveau d''activité.', 'published', '2026-11-02 10:00:00'),
(2, 3, 2, 'La marche, un allié quotidien', 'Trente minutes de marche par jour contribuent à améliorer la circulation et le bien-être général. Commencez progressivement et restez régulier.', 'published', '2026-11-05 09:00:00'),
(3, 2, 3, 'Respirer pour mieux gérer le stress', 'La respiration abdominale lente aide à réduire la tension. Inspirez quatre secondes, retenez deux secondes puis expirez six secondes.', 'published', '2026-11-10 14:30:00'),
(4, 3, 4, 'Les bases d''un sommeil réparateur', 'Une heure de coucher régulière, une chambre sombre et une pause écran avant le coucher favorisent un sommeil de meilleure qualité.', 'pending', NULL);

INSERT INTO relaxation_exercises (id, title, type, duration, description) VALUES
(1, 'Respiration 4-7-8', 'breathing', 5, 'Inspirez 4 secondes, retenez 7 secondes, expirez 8 secondes. Répétez 4 cycles.'),
(2, 'Méditation corps entier', 'meditation', 10, 'Balayez mentalement chaque partie du corps en relâchant les tensions.'),
(3, 'Étirements cervicalux', 'stretching', 8, 'Mouvements lents de la nuque et des épaules pour libérer les tensions.');

INSERT INTO mood_entries (user_id, exercise_id, entry_date, mood_level, stress_score, note) VALUES
(4, 1, '2026-11-14', 8, 3, 'Bonne journée après la séance de marche.'),
(4, 2, '2026-11-15', 9, 2, 'Méditation très relaxante.'),
(6, 3, '2026-11-15', 6, 6, 'Stress en baisse grâce aux étirements.');

-- ---------------------------------------------------------------------
-- Rappel : promotion des rôles depuis phpMyAdmin (onglet SQL de users)
-- UPDATE users SET role = 'admin' WHERE email = 'user@hippocrates.com';
-- UPDATE users SET role = 'professionnel' WHERE email = 'user2@hippocrates.com';
-- Débloquer un compte : UPDATE users SET status = 'active' WHERE id = 4;
-- ---------------------------------------------------------------------
