# Database

## Setup
Created by the installer from `install/schema.sql` (utf8mb4, InnoDB).

## Tables (20)
users, login_attempts, rate_limits, settings, pages, ticker_items, categories, posts, post_attachments, documents, media, albums, album_photos, banners, videos, messages, results, result_subjects, result_schemes, result_scheme_rules, audit_log.

## Schema version & upgrades
Current version: **10** (setting `db_version`). Appearance (1.3.0) uses only the `settings` table: key `appearance` (sparse JSON of changed values) and the legacy `color_primary` / `color_accent`. No schema change.

Version 10 (1.12.0) changes no structure: it rewrites the grade label of saved classic subject rows (and classic-only result headers) to the A1–E2 key (`res_relabel_classic_grades()`), from the stored marks and the current maxima; marks, totals and scheme rows are not touched. Version 9 (1.11.1) changes no structure: it re-evaluates saved scheme subject rows once (`res_recalc_scheme_rows()`), because a blank Internal / Practical no longer leaves a subject Awaited. Version 8 (1.11.0, additive only) adds the tables `result_schemes` (id, name, kind `phased`/`simple`, config JSON, active) and `result_scheme_rules` (class_key, subject_key, term, year, scheme_id, sort_order), the columns `results.outcome` and `result_subjects.p1_ext, p1_int, p2_ext, p2_int, absent, scheme_id, cfg, outcome`, and lets `result_subjects.external` be NULL (an absent or not-yet-entered External). Rows saved before 1.11.0 keep NULL in the new columns and are read as Classic. For a scheme row the existing columns hold the final values (`external` = Tot, `internal` = IN, `total` = G.T, `grade`) and the raw phase marks are in `p1_*` / `p2_*`; `cfg` is the frozen copy of the scheme the row was calculated with. Setting `res_schemes_on` (`1` / `0`, default `0`) is the master switch. Version 2 adds `posts.event_date` and `posts.pinned`; version 3 adds the `videos` table; version 4 adds `users.username` (optional sign-in User ID); version 5 adds `pages.show_title` (1 = show the page heading, default); version 7 adds `posts.video_url` (optional YouTube/Vimeo link, stored in canonical form); version 6 lets `result_subjects.internal` and `result_subjects.practical` be NULL (NULL = the subject has no such marks, 0 = scored zero; `external` stays NOT NULL). Home page design (1.10.0) uses only the `settings` table: key `home_design` (`classic`, `heritage`, `campus` or `noticeboard`); no schema change, version stays 7. Editable texts (1.5.0) use only the `settings` table: key `labels` (sparse JSON of changed texts) plus the older `home_eyebrow`, `home_welcome_title`, `home_media_*`, `ticker_label`.
Uploading a newer code version over an older install **upgrades the database automatically** on the next page load (safe, idempotent, logged to `storage/logs/error.log` only on failure). Take a backup first anyway.

## Time handling
App sets PHP and MySQL session time zone from `config.php` (`Asia/Kolkata`). Ticker/post visibility is evaluated at query time → expiry and scheduling need no cron.

## Backup
- **Manual:** Admin → Backups → *Create backup now* → download `.sql.gz`. Last 20 kept in `storage/backups/` (web-blocked).
- **Automatic:** cron `php /home/USER/.../public_html/cron-backup.php` (see DEPLOY.md).
- **Files:** DB dump does **not** include images/documents. Download `uploads/` via File Manager (zip) regularly.
- Hostinger also offers its own weekly/daily backups — use both.

## Restore
1. hPanel → phpMyAdmin → select DB → Import → choose the `.sql` (or `.sql.gz`).
2. Restore `uploads/` if files were lost.
3. Keep the existing `config.php` (or recreate with the same DB credentials).

## Reset admin password
phpMyAdmin → `users` → edit row → set `password_hash` to a hash made with `php -r "echo password_hash('NewPass123',PASSWORD_ARGON2ID);"` (or `PASSWORD_DEFAULT`).
