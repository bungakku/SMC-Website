# St. Mary's Cathedral HSS, Lerie–Kohima — Website + CMS

Standalone PHP + MySQL site. No WordPress, no Composer, no Node build.

## Stack (why)
- PHP 8.x + MySQL (PDO): matches Hostinger Business; zero build step; any staff can upload via File Manager.
- Own mini-CMS (`/admin`): pages/menu tree, ticker, news, gallery, banners, documents, media, exam results, users, backups.
- Self-hosted fonts (Fraunces, Inter). No CDN, no tracking.

## Docs
| File | Purpose |
|---|---|
| INSTALL.md | First-time install |
| DEPLOY.md | Hostinger deploy, SSL, go-live checklist |
| DATABASE.md | DB setup, schema, backup, restore |
| CONFIG.md | `config.php`, settings, server rules |
| DEPENDENCIES.md | Requirements, bundled assets, licences |
| USER_GUIDE.md | Day-to-day editing for school staff |
| CHANGELOG.md | What changed per version |

## Layout
```
index.php          front controller
.htaccess          rewrites + hardening
app/               code (blocked from web)
assets/            css, js, fonts, images
uploads/           media + documents (writable)
storage/           logs, backups, sessions (blocked from web)
install/           one-time installer (delete after use)
cron-backup.php    CLI-only backup for cron
```
