CREATE TABLE login_attempts (
    attempt_key CHAR(64) PRIMARY KEY,
    attempts INTEGER NOT NULL,
    window_started_at INTEGER NOT NULL,
    locked_until INTEGER NULL
);

CREATE INDEX idx_login_attempts_window_started_at
    ON login_attempts (window_started_at);
