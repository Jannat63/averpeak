# Averpeak: Editorial Portfolio, Case Studies & Blog

Averpeak (`https://averpeak.com/`) is a shared portfolio, case-study platform, and editorial blog for **Ahsan Jannat** (`SEO · AEO · GEO · Meta Ads`) and **Siam** (`SEO · AEO · GEO`).

Plain PHP, HTML, CSS and vanilla JavaScript — no build step or framework dependencies. Supports **MySQL** in production (`blog/data/config.php`) and **SQLite** automatically for local testing.

## Routes & Files

- `/` (`index.php`) — Redesigned editorial homepage (hero, specialists, selected case studies, blog invitation).
- `/case-studies/` (`case-studies/index.php`) — Case Studies Hub with category filters, featured project, grid, and pagination.
- `/case-studies/{slug}` (`case-studies/index.php`) — Dynamic single case study page with metrics, metadata bar, numbered sections, 10 flexible content blocks, and related work.
- `/blog/` (`blog/index.php`) — Blog Hub with category/tag filtering, search, and pagination.
- `/blog/{slug}` (`blog/index.php`) — Single blog post with sticky TOC, structured data, and related articles.
- `/blog/author` & `/blog/author?who=ahsan` (`blog/author.php`) — Author profiles.
- `/admin` (`blog/admin.php` + `blog/admin-cs.php`) — Unified CMS for **Case Studies**, **Case Study Categories**, **Blog Posts**, **Authors**, **Media**, and **Security**.
- `/sitemap.xml` (`sitemap.php`) — Dynamic XML sitemap covering `/`, `/case-studies/`, published case studies, `/blog/`, authors, and published posts.

## Case Study CMS Quick Guide (`/admin`)

1. Open `/admin` and sign in.
2. Go to **Case Studies** > **New Case Study** (`/admin?view=write-case-study`).
3. Fill in **Core Project Details** (title, summary, industry, duration, timeline, services), pick **Category** and **Lead Specialist** (`Ahsan Jannat` or `Siam`).
4. Add verified **Key Metrics** (`+ Add Metric Row`) and mark one to feature on cards if applicable.
5. Fill narrative sections (`Challenge`, `Objectives`, `Strategy`, `Implementation`, `Results`, `Key Takeaways`) and optionally add/reorder **Flexible Content Blocks** (`rich_text`, `image`, `gallery`, `metrics`, `chart`, `quote`, `comparison`, `table`, `video_embed`, `list`).
6. Upload **Hero/Card/OG images** (JPG, PNG, WebP, AVIF under 4 MB) with descriptive alt text.
7. Set **Status** (`Draft`, `Published`, or `Archived`) and **Publish Date** (future date = Scheduled). Use **Preview saved draft** to check both desktop and mobile widths before publishing.

## Deployment & Rollback Notes

- **Non-destructive DB setup:** New tables (`case_study_categories`, `case_studies`, `admin_audit_log`) are created automatically via `CREATE TABLE IF NOT EXISTS` in `blog/lib.php` without altering existing `posts` or `settings` rows.
- **Backup before deploy:** Export your MySQL database and back up `blog/uploads/` and `blog/data/config.php` before uploading new files.
- **Local testing:** Run `start-windows.bat` or `sh start-mac-linux.sh`, then visit `http://localhost:8080/` and `http://localhost:8080/admin`.
- **Rollback:** Keep a copy of the previous `index.html`, `sitemap.xml`, `.htaccess`, and `blog/` files; restoring them reverts the site cleanly without touching existing `posts` data.
