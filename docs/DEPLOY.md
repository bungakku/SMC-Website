# Deploy on Hostinger (Business plan)

1. hPanel → **PHP Configuration**: choose PHP 8.3/8.4; ensure extensions `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `dom` are on.
2. hPanel → **Databases**: create DB + user.
3. **File Manager** → `public_html/` → upload `stmarys-site.zip` → Extract (files must sit directly in `public_html`, not a sub-folder).
4. Run `/install/` (see INSTALL.md), then delete `install/`.
5. Domain connected → hPanel → **SSL**: install free SSL.
6. Edit `.htaccess`: uncomment the three lines under *Force HTTPS*:
   ```
   RewriteCond %{HTTPS} off
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```
7. Cron (hPanel → Advanced → Cron Jobs), daily 02:00:
   `php /home/USER/domains/DOMAIN/public_html/cron-backup.php`
   (exact path: hPanel → File Manager → right-click `cron-backup.php` → path).

## Subfolder / temporary URL
Works in a subfolder too (base path auto-detected). Domain = root is the target.

## Go-live checklist
- [ ] `install/` gone (the installer removes itself; check Admin → System check shows no **Fix** for it)
- [ ] HTTPS forced
- [ ] Admin → **System check** → *Run live security test* shows no red "Fix" items
- [ ] `site_url` set in `config.php` (see CONFIG.md)
- [ ] Logo + favicon uploaded (Settings → General)
- [ ] Placeholder banners/photos replaced or deleted
- [ ] School address/phone/email set
- [ ] Real content in every page; empty pages unpublished or hidden from menu
- [ ] Exam Results tested with one real row
- [ ] Staff accounts created (roles below), default admin password changed
- [ ] First backup created + downloaded
- [ ] `uploads/` copy kept off-server

## Updating
1. Admin → Backups → create + download a backup.
2. Upload new files over the old ones. **Never overwrite** `config.php`, `uploads/`, `storage/`; do not re-upload `install/`.
3. Open the site once: database upgrades itself (see DATABASE.md). The server may keep serving the old files for a short while (PHP's code cache); if something new (a menu entry, a page) shows "not found" right after uploading, wait a minute and reload.
4. Admin → System check → Run live security test.
