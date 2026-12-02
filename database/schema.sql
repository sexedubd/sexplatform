-- SexEdu PostgreSQL schema
CREATE TABLE IF NOT EXISTS topics (
 id BIGSERIAL PRIMARY KEY, slug VARCHAR(120) UNIQUE NOT NULL,
 title_bn VARCHAR(220) NOT NULL, title_en VARCHAR(220) NOT NULL,
 summary_bn TEXT NOT NULL DEFAULT '', summary_en TEXT NOT NULL DEFAULT '',
 is_published BOOLEAN NOT NULL DEFAULT FALSE,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(), updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS articles (
 id BIGSERIAL PRIMARY KEY, topic_id BIGINT REFERENCES topics(id) ON DELETE SET NULL,
 slug VARCHAR(180) UNIQUE NOT NULL, title_bn VARCHAR(250) NOT NULL, title_en VARCHAR(250) NOT NULL,
 body_bn TEXT NOT NULL, body_en TEXT NOT NULL, source_name VARCHAR(250), source_url TEXT,
 reviewed_at DATE, is_published BOOLEAN NOT NULL DEFAULT FALSE,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(), updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_articles_published ON articles(is_published, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_articles_topic ON articles(topic_id);

CREATE TABLE IF NOT EXISTS admin_users (
 id BIGSERIAL PRIMARY KEY,
 email VARCHAR(254) UNIQUE NOT NULL,
 password_hash TEXT NOT NULL,
 role VARCHAR(30) NOT NULL DEFAULT 'editor' CHECK (role IN ('admin','editor')),
 is_active BOOLEAN NOT NULL DEFAULT TRUE,
 auth_version INTEGER NOT NULL DEFAULT 1,
 last_login_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
ALTER TABLE admin_users ADD COLUMN IF NOT EXISTS auth_version INTEGER NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS admin_audit_log (
 id BIGSERIAL PRIMARY KEY,
 admin_user_id BIGINT REFERENCES admin_users(id) ON DELETE SET NULL,
 action VARCHAR(100) NOT NULL,
 entity_type VARCHAR(80),
 entity_id BIGINT,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_audit_created ON admin_audit_log(created_at DESC);

-- Editorial workflow fields
ALTER TABLE articles ADD COLUMN IF NOT EXISTS workflow_status VARCHAR(20) NOT NULL DEFAULT 'draft';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS submitted_by BIGINT REFERENCES admin_users(id) ON DELETE SET NULL;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS reviewed_by BIGINT REFERENCES admin_users(id) ON DELETE SET NULL;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS workflow_updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW();
UPDATE articles SET workflow_status = CASE WHEN is_published THEN 'published' ELSE 'draft' END WHERE is_published = TRUE AND workflow_status = 'draft';
ALTER TABLE articles DROP CONSTRAINT IF EXISTS articles_workflow_status_check;
ALTER TABLE articles ADD CONSTRAINT articles_workflow_status_check CHECK (workflow_status IN ('draft','review','published'));
CREATE INDEX IF NOT EXISTS idx_articles_workflow ON articles(workflow_status, updated_at DESC);

-- Login throttling: stores only one-way hashes of the submitted email and remote IP.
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

-- Website settings managed from the admin panel.
CREATE TABLE IF NOT EXISTS site_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT NOT NULL DEFAULT '',
 updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
INSERT INTO site_settings(setting_key,setting_value) VALUES
 ('site_name','SexEdu'),
 ('tagline_bn','জানুন · বুঝুন · সচেতন থাকুন'),
 ('tagline_en','Learn · Understand · Stay informed'),
 ('meta_description_bn','যৌন ও প্রজননস্বাস্থ্য সম্পর্কে নির্ভরযোগ্য, বিজ্ঞানভিত্তিক এবং বয়স-উপযোগী শিক্ষা—সহজ বাংলায়।'),
 ('meta_description_en','Reliable, science-based and age-appropriate sexual and reproductive health education.'),
 ('logo_url','')
ON CONFLICT(setting_key) DO NOTHING;

-- One-time email OTP for the initial Admin bootstrap. OTPs are password-hashed.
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
