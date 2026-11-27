-- ============================================================
-- FitTrack — Database Setup
-- Run this in phpMyAdmin or via: mysql -u root < database_setup.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS project_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE project_db;

-- ── Person 1 & 5: Users ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password      VARCHAR(255)  NOT NULL,
    age           INT           DEFAULT NULL,
    height        DECIMAL(5,2)  DEFAULT NULL,
    weight        DECIMAL(5,2)  DEFAULT NULL,
    reset_token   VARCHAR(64)   DEFAULT NULL,
    token_expiry  DATETIME      DEFAULT NULL,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
);

-- ── Person 3: Workouts ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS workouts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    workout_name  VARCHAR(150)  NOT NULL,
    duration      INT           NOT NULL COMMENT 'minutes',
    calories      INT           NOT NULL,
    date          DATE          NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Person 4: Progress (weight entries) ─────────────────────
CREATE TABLE IF NOT EXISTS progress (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    weight        DECIMAL(5,2)  NOT NULL,
    date          DATE          NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Person 4: Goals (target weight) ─────────────────────────
CREATE TABLE IF NOT EXISTS goals (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL UNIQUE,
    target_weight DECIMAL(5,2)  NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Person 2: Calorie Goals (daily target) ───────────────────
CREATE TABLE IF NOT EXISTS calorie_goals (
    user_id           INT NOT NULL PRIMARY KEY,
    daily_calorie_goal INT NOT NULL DEFAULT 500,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Person 6: Achievements (badges) ─────────────────────────
CREATE TABLE IF NOT EXISTS achievements (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    badge_name    VARCHAR(100) NOT NULL,
    earned_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_badge (user_id, badge_name),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Person 6 (extra): Food Calories Log ──────────────────
CREATE TABLE IF NOT EXISTS food_log (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT          NOT NULL,
    food_name VARCHAR(150) NOT NULL,
    calories  INT          NOT NULL,
    date      DATE         NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
