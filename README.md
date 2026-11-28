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
- Render deployment target

## Current foundation
- Responsive Premium Dark + Teal landing page
- Bangla / English language switch
- Initial PostgreSQL schema for topics and reviewed articles
- PDO PostgreSQL connection helper
- Docker image for Render-compatible Apache hosting

## Local development
1. Install PHP 8.3 with PDO PostgreSQL extension.
2. Set DATABASE_URL if using PostgreSQL.
3. Run: php -S 127.0.0.1:8080 -t public
4. Open http://127.0.0.1:8080.

## Structure
- public/ — website and assets
- src/ — application services
- database/schema.sql — initial PostgreSQL schema
- Dockerfile — container build

## Deployment status
The application foundation is committed. Render web service and PostgreSQL provisioning have not yet been performed.

## Quality and policy additions
- GitHub Actions workflow runs PHP syntax checks and builds the Docker image on pushes and pull requests to main.
- Public privacy notice and editorial / source-review policy pages.
- robots.txt blocks crawler access to administrative and internal paths.

The public deployment hostname and sitemap URL should be configured after the production domain is confirmed.

## Admin content management
- `/admin/topics.php` — create, edit, publish and manage learning topics (admin role).
- `/admin/articles.php` — assign an article to a topic while editing.
- `/learn.php` — visitors can filter the public learning library by published topic.
- Topics with assigned articles cannot be deleted until those articles are reassigned or removed.

## SEO routes and indexing
- `/topics/{slug}` renders a published topic landing page.
- `/articles/{slug}` renders a published article using a clean URL.
- `/sitemap.xml` is generated dynamically from published topics and articles.
- `/robots.txt` is served dynamically and advertises the sitemap when `APP_BASE_URL` is configured.
- Set `APP_BASE_URL` to the final canonical HTTPS origin (for example, the actual Render service URL or verified custom domain) in the production environment. Do not use a placeholder hostname.


## Editorial workflow

Run the migration on an existing PostgreSQL database before using the review queue:

```bash
psql "$DATABASE_URL" -f database/migrations/20261128_editorial_workflow.sql
```

Content states are `draft`, `review`, and `published`. Editors can create and edit drafts and submit them for review; they cannot edit already-published articles or publish content. Admins can review submissions, return them to draft, or approve and publish them. Publishing requires a source name, a valid source URL, and a review date. Workflow transitions are recorded in the admin audit log.

Admin review queue: `/admin/review.php`.

## Website settings and system health
- Admin-only /admin/settings.php controls the site name, bilingual tagline, meta descriptions, and optional logo URL.
- Public homepage branding and meta description read from site_settings, with safe defaults if the database is not available.
- Admin-only /admin/system.php reports PHP, PDO PostgreSQL, database connection/version, and required migration-table status without exposing secrets.
- Apply database/migrations/003_site_settings.sql once to an existing PostgreSQL database before using Website Settings.
