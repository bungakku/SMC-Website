# Configuration

## `config.php` (generated; keep private, never overwrite)
| Key | Meaning |
|---|---|
| db_host / db_name / db_user / db_pass | MySQL connection |
| timezone | PHP + MySQL zone, default `Asia/Kolkata` |
| secret | random key signing marksheet links |
| debug | `true` shows errors (keep `false` in production) |
| site_url | optional, e.g. `'https://smc.example.org'` (no trailing slash). Fixes the public address used in sitemap, canonical/share links and e-mails. Recommended once the domain is final |
| trusted_proxy | optional, `true` only if the site sits behind Cloudflare or another proxy (so visitor IPs for rate limits are read from `CF-Connecting-IP` / `X-Forwarded-For`). Leave unset on plain Hostinger |

Errors are logged to `storage/logs/error.log`.

## Admin → Site settings
- General: school name, tagline, motto, logo, favicon (default: built-in emblem), SEO description, default share image (default: emblem card).
- Home page: emblem watermark show/hide, welcome heading texts, quick-link cards, Events/News/Notices section (how many entries each column shows – 1 to 10, set separately for Events, Campus News and Notices – and which category feeds each column).
- Home page design (1.10.0): not on this page – **Admin → Home page design**. Setting key `home_design` (`classic` default, `heritage`, `campus`, `noticeboard`, `immersive`); an unknown or removed value falls back to Classic. Nothing else is stored. A design may declare an optional `'js'` flag in the registry (`app/lib/homedesign.php`); its script `assets/js/home-<id>.js` is then loaded only on the home page while that design is active.
- Ticker: label, scroll speed (20–200 px/s, default 60).
- Contact: address, phone, public email, office hours, contact-form recipient, Google Maps embed link, Facebook/Instagram/YouTube.
- Footer: description, useful/external links (e.g. NBSE), copyright text.
- Colours, fonts, header, menu and layout: moved to **Admin → Appearance** (setting keys `appearance` JSON, plus legacy `color_primary` / `color_accent`). No free-form CSS is accepted: colours must be `#rgb`/`#rrggbb`, numbers are clamped, choices come from fixed lists.

## Admin → Exam Results → Results settings
- Marking schemes (1.11.0): not on this page – **Exam results → Marking schemes**. Setting key `res_schemes_on` (`1` = rules apply, `0` or missing = every class uses the Classic marking above; default `0`). Schemes and rules live in the tables `result_schemes` and `result_scheme_rules`.
- Heading maximum marks (1.12.0): Exam results → Settings. Keys `res_hd_on` (`1` print the list, default; `0` automatic), `res_hd_internal` (`10/20`), `res_hd_external` (`40/70/80`), `res_hd_practical` (`30/50`), `res_hd_total` (`100`); only digits and `. / , + -` are kept, 24 characters.
- NBSE norms by class (1.12.0): Exam results → NBSE norms by class. Keys `res_norms_on` (`1` / `0`, default `0`) and `res_norms` (JSON of the four profiles `viii`, `ix`, `x`, `xi_xii`; missing = built-in defaults). Display only, no recalculation. Captions: Texts & labels → `results.qualified`, `results.needs_improvement`, `results.subject_result`, `results.aggregate`, `results.division`, `results.div_first|second|third`, `results.max_notes`.
- Signature lines on the printed marksheet (1.11.3): Exam results → Settings → *Signature lines*; setting key `res_sign_on` (`1` show, default; `0` hide). Captions: Texts & labels → `results.sign_principal`, `results.sign_controller`.
Default max marks per component (Internal 10, External 70, Practical 20), grade table is fixed: A+ ≥90, A ≥80, B+ ≥70, B ≥60, C ≥50, D ≥40, F below.

## Server rules (`.htaccess`)
- All requests → `index.php` (except real files).
- Blocks `app/`, `storage/`, `config.php`, `cron-backup.php`, `docs/`, dotfiles.
- `uploads/` cannot execute scripts.
- Gzip + long cache for `/assets`.
- HTTPS redirect: commented; enable after SSL.
- Delete `docs/` from the server after reading if you like (already web-blocked).

## Security built in
Argon2id passwords · CSRF on every form · login throttling · rate-limited public search/contact · CSP with nonce · strict upload allow-list (images re-encoded to WebP; documents pdf/doc(x)/xls(x)/ppt(x)/csv/txt, max 25 MB, images 12 MB) · HTML sanitiser for page/post bodies · audit log.

## Upload limits
Hostinger default `upload_max_filesize` may be lower than 25 MB. Raise in hPanel → PHP Configuration → Options.
