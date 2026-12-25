-- Tables for Ilia's Homepage. MySQL runs this once, when the database volume is empty.
-- To change the schema later: add a new numbered file here (02-..., 03-...) for fresh installs,
-- and run the same SQL by hand on existing databases (no migration tool on purpose).

SET NAMES utf8mb4;

-- Admin users. Created with bin/create-admin.php, never through the API.
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL,
    password    VARCHAR(255) NOT NULL,               -- password_hash()
    phone       VARCHAR(20)  NOT NULL,               -- international format, receives the login codes
    role        VARCHAR(20)  NOT NULL DEFAULT 'admin',
    is_deleted  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Step 2 of login: the SMS code. Only hashes are stored.
CREATE TABLE login_codes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    challenge_hash  CHAR(64)     NOT NULL,            -- sha256 of the challenge id given to the browser
    code_hash       CHAR(64)     NOT NULL,            -- HMAC-SHA256 of the 6-digit code
    attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at      DATETIME     NOT NULL,
    used_at         DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_login_codes_challenge (challenge_hash),
    KEY ix_login_codes_user (user_id),
    CONSTRAINT fk_login_codes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Logged-in sessions. The refresh token lives in an httpOnly cookie; only its sha256 is stored.
CREATE TABLE user_sessions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    refresh_token  CHAR(64)     NOT NULL,
    user_agent     VARCHAR(255) NULL,
    ip             VARCHAR(45)  NULL,
    is_revoked     TINYINT(1)   NOT NULL DEFAULT 0,
    expires_at     DATETIME     NOT NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_sessions_token (refresh_token),
    KEY ix_user_sessions_user (user_id),
    CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fixed-window rate limit counters (replaces Redis)
CREATE TABLE rate_limits (
    bucket        VARCHAR(191) NOT NULL PRIMARY KEY,  -- e.g. "auth:ip:172.18.0.1"
    hits          INT UNSIGNED NOT NULL,
    window_start  DATETIME     NOT NULL,
    KEY ix_rate_limits_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
