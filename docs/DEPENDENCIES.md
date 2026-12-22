# Dependencies

## Runtime
- PHP 8.1+ (`pdo_mysql`, `mbstring`, `gd` with WebP, `dom`, `fileinfo`)
- MySQL/MariaDB
- Apache/LiteSpeed + `.htaccess`

## Libraries
No Composer, jQuery or CDN at runtime. The admin pages with a text editor load one bundled library, **TinyMCE 8.11.1** (see below); the public site loads no third-party script.

## Bundled assets
| Asset | Source | Licence |
|---|---|---|
| Fraunces variable (woff2) | Fontsource `@fontsource-variable/fraunces` 5.3.0 | SIL OFL 1.1 |
| Inter variable (woff2) | Fontsource `@fontsource-variable/inter` 5.3.0 | SIL OFL 1.1 |
| TinyMCE 8.11.1 – visual editor (`assets/vendor/tinymce`, trimmed: core, silver theme, oxide skin, default icons, plugins lists/advlist/link/autolink/image/table/code/charmap/fullscreen/searchreplace/wordcount/autoresize; ≈1.7 MB, admin only) | npm `tinymce` | GPL-2.0-or-later (`license_key: 'gpl'`); licence text in `assets/vendor/tinymce/LICENSE.txt` |
| Home page designs (1.10.0): `app/lib/homedesign.php`, `app/views/home/*`, `assets/css/home*.css` | Written for this site | School's own – no new libraries, fonts, images or scripts |
| Exam result marking schemes (1.11.0): `app/lib/resultcalc.php`, `app/admin/results_schemes.php`, `app/views/partials/result_groups.php`, `app/views/admin/result_scheme*.php`, `result_sheet.php` | Written for this site | School's own – no new libraries, fonts, images or scripts |
| School emblem (logo, favicon, share card) | Supplied by the school | School's own |
| Placeholder banners/photos | Generated gradients | Replace with school's own |

## Updating TinyMCE
Download the same trimmed set from the npm package `tinymce` (copy only the files already present in `assets/vendor/tinymce`), then bump the version here. Editor options live in `assets/js/admin.js` (`initEditors`); the matching server-side clean-up is `clean_html()` / `clean_style()` in `app/lib/sanitize.php` – keep the allowed tags/style properties of both in sync. Distributing the CMS to others means distributing TinyMCE under GPL-2.0-or-later (or buying a Tiny commercial licence).

## Browser support
Current Chrome, Edge, Firefox, Safari (iOS 15+). Uses `<dialog>`, `IntersectionObserver`, CSS `@view-transition` (progressive).

## Third-party requests (only when videos are used)
- Thumbnails from `i.ytimg.com` load on the home page when a YouTube video is added (replace with a custom cover image in Admin → YouTube videos to avoid it).
- The player (`www.youtube-nocookie.com`, or `player.vimeo.com` for Vimeo videos) loads only after a visitor presses play. These hosts are allowed in the Content-Security-Policy (`app/bootstrap.php`, `frame-src`); no other external host is used. Vimeo videos need no thumbnail request (the post's Featured image or a neutral cover is shown).
