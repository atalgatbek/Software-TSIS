-- MySQL / MariaDB schema (InfinityFree). setup.php runs this automatically;
-- it can also be imported manually in phpMyAdmin.
-- Timestamps are Unix seconds (INT) so the same queries work on SQLite in tests.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    -- utf8mb4_bin: exact, case- and accent-sensitive comparison (review R1).
    -- Not ascii_bin as the reviewer suggested: with ascii_bin a non-ASCII
    -- username in a query fails with "Illegal mix of collations" (HTTP 500).
    username VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(16) NOT NULL,
    created_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate-limit events. Despite the name it is shared by the login limits and the
-- contact form limit (each uses its own scope inside the keyed hash).
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    key_hash CHAR(64) NOT NULL,
    attempted_at INT UNSIGNED NOT NULL,
    INDEX idx_attempts_key_time (key_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(254) NOT NULL,
    body TEXT NOT NULL,
    lang CHAR(2) NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    INDEX idx_messages_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
