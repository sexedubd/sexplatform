-- Apply once to an existing Neon/PostgreSQL database before deploying OTP setup.
CREATE TABLE IF NOT EXISTS admin_setup_otps (
 id BIGSERIAL PRIMARY KEY,
 email_hash CHAR(64) UNIQUE NOT NULL,
 otp_hash TEXT NOT NULL,
 ip_hash CHAR(64) NOT NULL,
 expires_at TIMESTAMPTZ NOT NULL,
 attempts SMALLINT NOT NULL DEFAULT 0 CHECK (attempts >= 0 AND attempts <= 5),
 consumed_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_admin_setup_otps_expiry ON admin_setup_otps(expires_at);

CREATE TABLE IF NOT EXISTS admin_setup_otp_requests (
 id BIGSERIAL PRIMARY KEY,
 email_hash CHAR(64) NOT NULL,
 ip_hash CHAR(64) NOT NULL,
 requested_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_admin_setup_otp_requests_email
 ON admin_setup_otp_requests(email_hash, requested_at DESC);
CREATE INDEX IF NOT EXISTS idx_admin_setup_otp_requests_ip
 ON admin_setup_otp_requests(ip_hash, requested_at DESC);
