-- =====================================================================
-- Migration — Module 5 : contraintes Articles / Catégories
-- À exécuter UNE SEULE FOIS sur une base hippocrates_db existante.
-- Pour une installation neuve, database.sql contient déjà ces contraintes.
-- =====================================================================

USE hippocrates_db;

-- 1. Un titre d'article doit être unique (règle métier « pas de doublon »).
--    La collation utf8mb4_unicode_ci rend la comparaison insensible à la casse.
ALTER TABLE articles
    ADD CONSTRAINT uq_articles_title UNIQUE (title);

-- 2. Une catégorie ne peut pas être supprimée tant qu'elle contient des articles.
--    On remplace la suppression en cascade par RESTRICT.
ALTER TABLE articles
    DROP FOREIGN KEY fk_articles_category;

ALTER TABLE articles
    ADD CONSTRAINT fk_articles_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE RESTRICT;
