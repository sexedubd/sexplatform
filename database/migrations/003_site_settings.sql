-- Apply once to an existing SexEdu PostgreSQL database.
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
