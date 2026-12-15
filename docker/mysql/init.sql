-- Runs once on first container start (MySQL entrypoint).
-- The main database and app user are already created from the
-- MYSQL_DATABASE / MYSQL_USER / MYSQL_PASSWORD environment variables.

-- Ensure the schema uses full Unicode (emoji + Devanagari names).
ALTER DATABASE `servicehub`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Sessions/connection defaults for the app user.
SET GLOBAL time_zone = '+00:00';

-- Idempotent guard table so this file is safe to re-run in shared setups.
CREATE TABLE IF NOT EXISTS `_docker_init_marker` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `initialized_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
