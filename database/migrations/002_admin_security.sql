-- Apply once to an existing SexEdu PostgreSQL database.
CREATE TABLE IF NOT EXISTS admin_login_attempts (
 id BIGSERIAL PRIMARY KEY,
 ip_hash CHAR(64) NOT NULL,
 email_hash CHAR(64) NOT NULL,
 succeeded BOOLEAN NOT NULL DEFAULT FALSE,
 attempted_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_admin_login_attempts_lookup
 ON admin_login_attempts(ip_hash,email_hash,attempted_at DESC)
 WHERE succeeded=FALSE;
