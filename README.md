# SexEdu
**জানুন। বুঝুন। সচেতন থাকুন।**

SexEdu is a Bangla-first, bilingual educational platform for reliable, science-based and age-appropriate sexual and reproductive health information.

## Principles
- Educational health information only; no pornography or explicit entertainment content.
- Age-appropriate language, dignity, privacy and personal safety.
- Editorial review and trustworthy references for health articles.
- Any future sponsored or affiliate placement must be clearly disclosed and kept separate from medical information.

## Stack
- PHP 8.3, PostgreSQL, Docker / Apache
- Render Free Web Service deployment target

## Current foundation
- Responsive Premium Dark + Teal landing page
- Bangla / English language switch
- PostgreSQL schema for topics, articles, admin users, editorial workflow, audit trail and settings
- PDO PostgreSQL connection helper
- Docker image for Render-compatible Apache hosting
- Health-check endpoint at `/health.php`

## Local development
1. Install PHP 8.3 with PDO PostgreSQL extension.
2. Set `DATABASE_URL` if using PostgreSQL.
3. Run: `php -S 127.0.0.1:8080 -t public`
4. Open http://127.0.0.1:8080.

## Structure
- `public/` — website and assets
- `src/` — application services
- `database/schema.sql` — initial PostgreSQL schema
- `database/migrations/` — incremental database migrations
- `Dockerfile` — PHP 8.3 Apache container
- `render.yaml` — Render Free web-service Blueprint

## Render Free deployment
1. Connect this GitHub repository to Render.
2. Create the Blueprint from the committed `render.yaml`.
3. Set `DATABASE_URL` to a PostgreSQL connection string before using the learning library or admin dashboard.
4. Set `APP_BASE_URL` to the final HTTPS service URL if you use a custom canonical hostname. If omitted, the app uses Render's `RENDER_EXTERNAL_URL`.
5. Deploy and verify `/health.php`, then visit the homepage.

The Blueprint creates only a **Free web service**. It does not create a paid service or a Render database.

### Important free-tier database limitation
Render Free PostgreSQL databases expire 30 days after creation and have no backups. They are suitable only for temporary testing, not as the permanent database for a live educational platform. Choose a PostgreSQL provider with a suitable free tier and a clear backup/export plan, then place its connection string in Render's `DATABASE_URL` environment variable. Keep the connection string private; never commit it to GitHub.

Render Free web services spin down after 15 minutes without inbound traffic and can take about a minute to wake up. Their local filesystem is ephemeral, so do not store uploads, sessions, or database files on the web-service filesystem. The app uses PostgreSQL for relational data.

Free plans have resource and usage limits and are intended for hobby/testing workloads, not production availability guarantees.

## Quality checks
- GitHub Actions runs PHP syntax checks and builds the Docker image on pushes and pull requests to main.
- The Render health check verifies the PHP runtime and PostgreSQL PHP extension; database connectivity is checked separately in the admin System Health page.
- Public privacy notice and editorial / source-review policy pages.
- `robots.txt` blocks crawler access to administrative and internal paths.

## Admin content management
- `/admin/topics.php` — create, edit, publish and manage learning topics (admin role).
- `/admin/articles.php` — assign an article to a topic while editing.
- `/admin/review.php` — review editorial submissions.
- `/learn.php` — visitors can filter the public learning library by published topic.
- Topics with assigned articles cannot be deleted until those articles are reassigned or removed.

## SEO routes and indexing
- `/topics/{slug}` renders a published topic landing page.
- `/articles/{slug}` renders a published article using a clean URL.
- `/sitemap.xml` is generated dynamically from published topics and articles.
- `/robots.txt` is served dynamically and advertises the sitemap.
- Set `APP_BASE_URL` to the final canonical HTTPS origin when using a custom domain. Otherwise, Render's `RENDER_EXTERNAL_URL` is used.

## Database setup and migrations
For a fresh database, apply `database/schema.sql` once.

For an existing database, apply the incremental migrations in order, if they have not already been applied:
```bash
psql "$DATABASE_URL" -f database/migrations/20261128_editorial_workflow.sql
psql "$DATABASE_URL" -f database/migrations/002_admin_security.sql
psql "$DATABASE_URL" -f database/migrations/003_site_settings.sql
```

Do not apply a migration repeatedly unless it is explicitly designed to be repeatable. These listed migrations use idempotent table/column creation where applicable.

## Editorial workflow
Content states are `draft`, `review`, and `published`. Editors can create and edit drafts and submit them for review; they cannot edit already-published articles or publish content. Admins can review submissions, return them to draft, or approve and publish them. Publishing requires a source name, a valid source URL, and a review date. Workflow transitions are recorded in the admin audit log.

## Website settings and system health
- Admin-only `/admin/settings.php` controls the site name, bilingual tagline, meta descriptions, and optional logo URL.
- Public homepage branding and meta description read from `site_settings`, with safe defaults if the database is not available.
- Admin-only `/admin/system.php` reports PHP, PDO PostgreSQL, database connection/version, and required migration-table status without exposing secrets.
- Apply `database/migrations/003_site_settings.sql` once to an existing PostgreSQL database before using Website Settings.
