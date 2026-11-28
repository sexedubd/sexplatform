-- Editorial workflow migration (safe to run more than once)
ALTER TABLE articles ADD COLUMN IF NOT EXISTS workflow_status VARCHAR(20) NOT NULL DEFAULT 'draft';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS submitted_by BIGINT REFERENCES admin_users(id) ON DELETE SET NULL;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS reviewed_by BIGINT REFERENCES admin_users(id) ON DELETE SET NULL;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS workflow_updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW();
UPDATE articles SET workflow_status = CASE WHEN is_published THEN 'published' ELSE 'draft' END
WHERE workflow_status = 'draft' AND is_published = TRUE;
ALTER TABLE articles DROP CONSTRAINT IF EXISTS articles_workflow_status_check;
ALTER TABLE articles ADD CONSTRAINT articles_workflow_status_check CHECK (workflow_status IN ('draft','review','published'));
CREATE INDEX IF NOT EXISTS idx_articles_workflow ON articles(workflow_status, updated_at DESC);
