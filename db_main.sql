-- ==============================================
-- FILE NAME: db_main.sql
-- ==============================================
-- PURPOSE: Defines and creates the db_task_manager_main
-- database and its schema.
--
-- Additional notes:
-- Run once during setup. Sample rows are included at
-- the end and may be removed. Targets MySQL 8.0.16 or
-- later so CHECK constraints are enforced (A3).
-- ==============================================

CREATE DATABASE IF NOT EXISTS db_task_manager_main
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_task_manager_main;

-- Remove this statement if existing data must be kept.
DROP TABLE IF EXISTS tasks;

CREATE TABLE tasks
(
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title         VARCHAR(255) NOT NULL,
    description   TEXT NULL,
    priority      TINYINT NOT NULL DEFAULT 2,
    due_date      DATE NULL,
    is_completed  TINYINT(1) NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at  TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_priority
        CHECK (priority IN (1, 2, 3))
) ENGINE=InnoDB;

CREATE INDEX idx_due_date     ON tasks (due_date);
CREATE INDEX idx_is_completed ON tasks (is_completed);
CREATE INDEX idx_priority     ON tasks (priority);

-- Optional sample rows for testing (A7).
INSERT INTO tasks
    (title, description, priority, due_date, is_completed)
VALUES
    ('Write project notes', 'Draft summary for week.', 2,
     CURDATE(), 0),
    ('Pay utility bill', 'Electricity and water.', 3,
     DATE_SUB(CURDATE(), INTERVAL 2 DAY), 0),
    ('Read one chapter', 'Chapter on query design.', 1,
     DATE_ADD(CURDATE(), INTERVAL 5 DAY), 0),
    ('Archive old files', 'Move finished work aside.', 1,
     NULL, 1);