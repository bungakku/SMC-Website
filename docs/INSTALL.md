# Install

## Requirements
- PHP 8.1+ (8.4 OK) with `pdo_mysql`, `mbstring`, `gd` (WebP), `dom`, `fileinfo`
- MySQL 5.7+/MariaDB 10.4+ (`utf8mb4`)
- Apache/LiteSpeed with `.htaccess` (mod_rewrite)

## Steps
1. Create an empty MySQL database + user (hPanel → Databases → MySQL Databases). Note host, name, user, password.
2. Upload **contents** of this folder to `public_html/`.
3. Open `https://yourdomain/install/`.
4. Fill DB details, school name, admin name/email/password (10+ chars, letters + numbers), timezone (`Asia/Kolkata`).
5. Tick **sample content** only if you want a demo ticker item, notice, news post, event and album (deletable later).
6. Submit → `config.php` is written, tables + 15 default pages are created.
7. **Delete the `install/` folder** (File Manager). Dashboard warns until you do.
8. Log in at `/admin` → Site settings: set logo, address, phone, email, social/external links.

## Re-install
Installer refuses to run if `config.php` exists or users exist. To start over: drop tables, delete `config.php`, re-upload `install/`.

## Default pages
Home · About Us (Vision, Mission, Staff, NBSE Mandatory Public Disclosure) · Academics (Exam Results) · Facilities (Hostel & Transport) · Admissions (Fee Structure) · News & Events · Photo Gallery · Contact.
All bodies say "Content for this page will be added soon." — no school facts are pre-filled.
