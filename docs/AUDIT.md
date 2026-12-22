# Audit report – v1.2.4

Scope: security, PHP 8.1–8.4 compatibility, accessibility (WCAG 2.1 AA via axe-core), SEO, performance, deployment hygiene.
Method: full code review of auth/CSRF/CRUD/upload/sanitiser/results/backup code, 185+ automated attack and regression checks (XSS, SQLi, CSRF, role matrix, uploads, path traversal, session handling, hostile input), axe-core on all public and admin pages at desktop and phone widths, SEO/metadata checks, layout-shift and keyboard-focus checks.

## Result
No critical or high-severity flaw found. No SQL injection, stored/reflected XSS, CSRF bypass, privilege escalation, file-upload execution or path traversal reproduced. Medium/low issues found were fixed (below).

## Fixed in 1.2.4
| # | Severity | Finding | Fix |
|---|---|---|---|
| 1 | Medium | `?cat[]=x` (array instead of text) caused HTTP 500 on public pages; same class possible in POST fields | Arrays dropped from `$_GET`; every sanitiser/collector returns empty for arrays; contact fields scalar-guarded |
| 2 | Medium | Host header was trusted for sitemap/canonical/mail links (host-spoofing / poisoned links) | `site_origin()`; optional fixed `site_url` in config; Host sanitised otherwise |
| 3 | Medium | Login timing differed for unknown vs known user (account enumeration) | Dummy Argon2id verify for unknown users |
| 4 | Low | CSP lacked `object-src 'none'`; no COOP; no HSTS | Added; HSTS only when served over HTTPS |
| 5 | Low | Admin, marksheet and result pages cacheable by browsers/proxies | `Cache-Control: no-store` |
| 6 | Low | Backup file names predictable | Random 8-hex suffix; download pattern tightened |
| 7 | Low | Sessions not expired server-side; rate-limit table grew forever | `gc_maxlifetime` 2 h; random purge of old rows |
| 8 | Low | Contact form could be flooded from many IPs | Global cap 120/hour plus per-IP limits; mail From uses site domain |
| 9 | Low | Huge-dimension image upload could exhaust memory | Pixel/memory check with friendly message |
| 10 | Low | Client IP behind proxy would be the proxy's | Optional `trusted_proxy` config |
| 11 | Low | `config.php`/`cron-backup.php` protected only via mod_rewrite | Second layer with `FilesMatch` |
| 12 | A11y | Logo link name ≠ visible text; news cards skipped heading level; editor buttons; 404 contrast | Fixed |

## Scanner review – VibeScan (1.3.3)
- `site.js` load-more `innerHTML`: server output was already escaped and the CSP blocks inline handlers, but the code now uses an inert `DOMParser` + scrub so it no longer depends on either. Fixed.
- `admin.js` `innerHTML` (picker dialog, image preview, editor): picker/preview used constant markup only (false positive, now DOM-built anyway). The editor loaded stored/typed HTML unfiltered: now allow-list cleaned client-side too; server sanitiser unchanged and authoritative. Fixed. Tests: `test_xss_ui.py` (hostile stored body, hostile source-view input, hostile load-more reply; with the old code the markup stayed in the page, only the CSP stopped it running).
- "No brute-force protection on login": false positive – `auth_login()` (`app/lib/auth.php`) already locks after 5 failures per User ID/email or 10 per IP for 15 minutes, with equalised timing; covered by `test_admin.py` and `test_userid.py` (attempts are refused after repeated failures, by User ID and by email). The scanner only looked at the controller line.
- Item 4 ("System/Installation warning"): the report text was cut off, so only its title is known. Assumed to mean the installer left on the server. Hardened in 1.4.1: installer deletes itself after success; when present on an installed site it returns a bare 404 for GET and POST (no "already installed" text, no admin link, not cacheable); `/install/schema.sql` was already blocked by the `.htaccess` `.sql` rule; upgrade zips never contain `install/`. Tests: `test_installer.py` (13 checks, incl. self-removal under a non-dev SAPI and a working site afterwards). Accepted: an uploaded-but-not-yet-installed site is open to whoever reaches `/install/` first – install immediately (documented in INSTALL.md). If the scanner meant something else, send the full text of item 4.

## Editor replacement (1.4.0)
- Reported fault: typed text invisible in the page editor. Root cause measured in Chrome (toolbar `top: 54px` inside `overflow:hidden` → 54 px overlap; the first line of the canvas was covered by the toolbar). Fixed by replacing the editor.
- New editor = TinyMCE 8 (GPL), self-hosted, CSP unchanged (no `unsafe-eval`, no third-party host). Pasting images as data/blob is off; images only from the media library.
- Server clean-up extended with `clean_style()` (allow-list of properties, strict value patterns). Tests: `test_security.py` (position/z-index/url()/expression()/!important/comment tricks dropped), `test_editor_ui.py` (typing visible and not covered by toolbar, every format round-trips editor → server → editor byte-stable, existing pages/posts load unchanged, media picker above editor dialogs, mobile layout, fallback textarea), `test_xss_ui.py` ported (hostile stored body, hostile source-dialog input).
- Note: opening a post whose stored body contains `on…=` attributes (only possible by editing the database directly) logs blocked-inline-handler CSP reports in the browser console while TinyMCE parses it inertly; nothing executes and the markup is removed from the editor.
- axe (WCAG 2.1 AA): 0 violations on Edit page / Edit post / New page, desktop and mobile.

## Appearance (1.3.0)
- Input: server-side whitelist per control (hex colours only, numeric clamp/step, fixed option lists, tag-stripped short text); unknown keys, arrays and bad values dropped. Fuzz tests with `</style><script>`, `;}body{display:none`, `url(javascript:)`, oversized numbers, array/scalar `ap` – nothing reaches the page.
- Admin only (`settings` permission), CSRF on save and draft endpoints, every save audited. Editors get 403.
- Preview: `?ap_preview=1` is honoured only for a signed-in administrator; page is `no-store` + `noindex`; the draft lives in that admin's session and is never served to anyone else. CSP gains `frame-src 'self'` only (no `unsafe-eval`).
- Preview script accepts messages only from the parent window of the same origin and only whitelisted body classes.
- Accessibility: admin page and public pages with heavy customisation pass axe (WCAG 2.1 AA + best-practice) on desktop/tablet/mobile; contrast pair warnings in the editor.
- Review pass (1.3.2): per-screen values for name size, tagline, menu size/spacing no longer leak onto phones; preview mode survives links/forms/redirects; contrast check accounts for the see-through header; preview draft expires after 30 min.
- Tests: `test_appearance.py` (backend, 60+ checks), `test_appearance_ui.py` (browser: live preview, devices, presets, resets, contrast badge, save/reset-all, axe).

## Accepted / residual risks
- Appearance: an administrator can still choose unattractive combinations (e.g. a huge logo); the preview and contrast hints are guidance, not locks.
- `img-src` allows `https:` so editors can paste external image links; scripts/styles/frames stay locked to self (+ YouTube no-cookie for videos). Tighten later if external images are never used.
- Demo content in *Lorem ipsum* style contains `<h3>` right after the page title on the Admissions page; the readable sample text uses `<h2>` there (no skipped level). Either way, replace it with real content and use H2 first.
- Whether `.htaccess` is honoured, PHP execution inside `uploads/`, and HTTPS/HSTS can only be proven on the live server → use **Admin → System check → Run live security test**.
- Login throttling is per account name and per IP; behind a proxy set `trusted_proxy`.
- Single-owner design: any "admin" can do everything; give editors/results officers the lower roles.

## Manual checks on Hostinger (once, after go-live)
From your own computer, each must show an error page (403/404), never code or text:
```
https://YOURDOMAIN/config.php
https://YOURDOMAIN/app/bootstrap.php
https://YOURDOMAIN/storage/logs/error.log
https://YOURDOMAIN/storage/backups/
https://YOURDOMAIN/docs/INSTALL.md
https://YOURDOMAIN/cron-backup.php
https://YOURDOMAIN/uploads/
https://YOURDOMAIN/install/        (must be gone)
```
Then: http:// address redirects to https://; padlock shows; Admin → System check shows no **Fix**.

## 1.10.1 review notes (update cards order and equal size)
- Display order comes from one array in `app/views/partials/updates.php` (Notices, Events, News); the tab bar, the cards and the stacked / no-script order all derive from it, so there is no CSS `order` trick and tab order, reading order and visual order stay the same (WCAG 1.3.2 / 2.4.3). `assets/js/site.js` is unchanged: it opens the first column that has entries.
- Equal size is pure CSS in `home.css`: three `minmax(0,1fr)` columns with stretch alignment; the old `upd-uneven` class (cards keep their own height) was removed with its CSS. At 980 px and below, the three cards share one grid cell and the inactive ones are `visibility:hidden` (not `display:none`), so the tallest card sets the height and tab changes do not move the page; hidden cards are not focusable or announced (checked). Without script the cards stack in equal-height rows.
- No new markup attributes, scripts, requests or settings; output escaping unchanged. Lazy images in hidden tab cards may now load when the section scrolls into view instead of on tab click (same few thumbnails, same origin).
- Test evidence: `test_v1101` (4 count combinations x 9 widths from 320 to 1440 px: order of cards and tabs, identical boxes and equal gaps, tab switching keeps the section height, no overflow, keyboard arrows, hidden cards unfocusable, empty-Notices case, script-off layouts at three widths, axe on the block) and the full earlier suite incl. the three design suites; two obsolete assertions about "cards keep own height" were replaced by the new rule.

## 1.10.0 review notes (home page designs)
- **Setting:** one new key, `home_design`. It is validated against the registry in `app/lib/homedesign.php` on save and on every read; an unknown, stale or hand-edited value falls back to `classic`. The value is never used to build a file path, class name or query: the design file, template name and CSS file are looked up from the registry by that id, and the `hd-<id>` body class is printed with `e()`.
- **Admin page:** `admin/home-design` requires sign-in and the `settings` permission (editor role: 403, no menu entry); the POST is CSRF-checked, writes only `home_design`, and is audit-logged. "Fill in these colours" links open Appearance with a `#colours-<id>` anchor that fills the unsaved draft only.
- **Preview:** `?design=<id>` is honoured only for a signed-in user with `settings` permission and only as a plain string that matches a registry id; anonymous, editor, unknown and array values are ignored. Preview responses send `Cache-Control: no-store`, `X-Robots-Tag: noindex` and a noindex meta tag, and the bar is shown only to that user.
- **Isolation:** switching never touches pages, posts, banners, counts, labels, Appearance or other settings (content and settings checksums compared before and after; reverting to Classic gives byte-identical HTML). Header, menu, ticker and footer markup is shared by all designs.
- **Classic unchanged:** `home.php` is now a dispatcher; Classic is the old template cut into section partials. Classic HTML is byte-identical to the 1.9.1 output in 8 content states. `site.css` was split into `site.css` + `home.css` by script: computed styles, element positions and pixel screenshots are identical at 1280, 820 and 390 px on the home page and inner pages, plus 163 hover / focus / active / slider / tab / menu / search states and extra pages (404, empty search, album). Against the original 1.4.1 pages the only difference is the extra `home.css` link on the home page.
- **Assets:** CSS only (Heritage 7.3 KB, Campus 6.0 KB, Notice Board 4.4 KB raw; 1.4–2.2 KB compressed), no new JavaScript, fonts, images or third-party requests; the home page loads exactly site + home + one design stylesheet (none extra for Classic). Content-Security-Policy unchanged. Home layout shift 0.002 (desktop) / 0.009 (phone).
- **Accessibility:** axe (WCAG 2 A/AA + best practice) on the home page main area: 0 violations for every design at 1280 and 390 px, and colour contrast checked for all four colour sets x four designs x two widths (0 violations). Campus and Notice Board clip the hero with `overflow:clip` so a focused slider button can never scroll the hidden slide area sideways (Classic unchanged).
- **Residual:** designs crop banner photos differently (documented in the guide); a design that is removed in a later version falls back to Classic.
- Test evidence: `test_hd_infra` 35 checks; `test_hd_design` per design (Heritage 138, Campus 139, Notice Board 136): ten content states, six viewports (no horizontal scroll or overflow, no JavaScript errors), slider, tabs, counts, request list, size limit, colour changes made in Appearance, and reverting to Classic; plus the complete earlier suite (all pass).

## 1.9.1 review notes (settings discoverability)
- Admin-only wording and layout; no new route, setting or column. Settings fields reordered inside the existing 'Home page' group. Tab buttons carry `data-key` (slug of the group name, built server-side with `e()`); `admin.js` compares the URL `#part` with those keys only (never used as a selector or HTML), `decodeURIComponent` is wrapped in try/catch, so a malformed hash is ignored. `hashchange` is handled.
- The News & posts hint prints three integers from `home_count()` (clamped 1–10); the link is shown only when `can('settings')`, so editor users see the numbers but no link.
- Public pages untouched (diff against the 1.4.1 default pages: 0 on 14 URLs).
- Test evidence: `test_v191` (tab keys, deep link, hashchange, unknown/odd/malformed hash, boxes on the first screen at 1280×900, values, hint numbers, link target, editor role, axe on both pages, phone width) and the full earlier suite all pass.

## 1.9.0 review notes (home counts, post videos)
- **Counts:** `home_count()` reads `home_items_events|news|notices`, falls back to the old shared `home_items`, then 4, and always clamps to 1–10 (so a hand-edited database value cannot produce 0 or hundreds of rows); the settings save clamps the same way. SQL `LIMIT` is an integer from that clamp.
- **Video link:** `video_parse()` is the single gatekeeper (used on Save and again on render): http/https only, host exactly `youtube.com` / `youtu.be` / `youtube-nocookie.com` family (existing `youtube_id()`) or `vimeo.com` / `player.vimeo.com`; the id must be an 11-character YouTube id or a 6–12 digit Vimeo id, an optional unlisted hash 8–16 hex. The result is rebuilt as a canonical link, so nothing from the pasted text (query strings, attributes, other iframe attributes) is stored or echoed. Look-alike hosts (`youtube.com.evil.com`, `evil.com/vimeo.com/…`, `…@evil.com`), `javascript:`/`data:` and pasted `<script>` are rejected (tested).
- **Output:** the server never writes an `<iframe>`; it writes a link with `data-yt` / `data-vimeo` (+ `data-h`). `site.js` validates the id/hash again with a regular expression before creating the iframe and sets `src` to the fixed `youtube-nocookie.com` / `player.vimeo.com` origin. CSP: `player.vimeo.com` added to `frame-src` only; still no `unsafe-eval` or `unsafe-inline` scripts.
- **Privacy / performance:** no third-party request until a visitor presses play, except YouTube's thumbnail when a YouTube video has no Featured image (same behaviour as the Media Block).
- **Markup:** the playable cover is not placed inside the card's text link (no nested interactive elements); the cover is a real link (`href` = the video page, opens in a new tab if JavaScript is off) with screen-reader text; the badge on lists has a text alternative from the editable "Video" label. axe: no violations on the home section, a post page and the news list.
- **Database:** one nullable column; migration is idempotent and runs on the first request (`$has('video_url')`); templates tolerate a missing column (`post_video()` reads `video_url` with a default).
- **Left unchanged on purpose:** `ytLoad()` still sets the redundant `allowfullscreen` attribute (Chrome logs a harmless note when a YouTube video is played); the default pages' HTML is identical to 1.4.1 (diff 0 on 14 URLs).

## 1.8.0 review notes (Import from Word)
- Client-side feature; no new route, no database column. Pictures use the existing `/admin/media/upload` (login, CSRF, `content` permission, `Upload::image` re-validation) one at a time. The panel sits outside the `<form>`; its inputs have no `name`.
- The converter bundle is same-origin, loaded on demand with a normal `<script src>`; the **CSP is unchanged** (no `unsafe-eval`, no inline script). The bundle contains `new Function(...)` calls (promise library); in Chrome they are not reached during conversion and no CSP violation is reported (checked on preview, insert and error paths) – re-check if the bundle is ever updated.
- Converter output is parsed in an inert `DOMParser` document, reduced to the editor's allow-list (links limited to http/https/mailto/tel; `javascript:`, `#` and unknown schemes dropped; class/id/style removed except the picture's alignment style), then passed to TinyMCE, and on Save to the server's `clean_html()` (data: pictures, `javascript:` links and scripts are removed there as well). The preview applies the admin allow-list and permits only `data:image/png|jpeg|gif;base64` pictures. No `innerHTML` is assigned anywhere in `admin.js`.
- Input checks before conversion: extension `.docx`, zip signature `PK`, 1 byte – 20 MB; corrupt or non-Word archives end in a friendly message, never in a partly filled form.
- Preview never uploads; a refused or unsupported picture is replaced by nothing (no broken/`data:` image is inserted) and reported.
- **Open item:** upstream licence wording of BungAku-DXC differs between `bungaku-dxc.php` (BSD 2-clause) and `readme.txt` (GPLv2+), and the engine appears to derive from mammoth.js (BSD 2-clause, copyright notice must stay with it). `assets/js/vendor/NOTICE.txt` lists the libraries and marks what to complete before the source is published.

## 1.7.1 review notes (installer sample text)
- `install/sampletext.php` is a PHP twin of the admin generator; it runs only inside the installer, which deletes itself (the new file is removed with the rest of `/install`). Output goes through `htmlspecialchars()`; all values are bound parameters.
- New installer field `demo_text` is an allow-list (`lorem`, anything else = readable sample text), so old forms and tampered values are safe. Random generator is seeded (`mt_srand(1707)`) only for the demo content; passwords, the site secret and tokens still come from `random_bytes` / `password_hash`.
- Seeded text stays neutral: no invented school facts; phone `+91 00000 00000`, hours `00:00`, address line "to be added" (the town is the one already given).

## 1.7.0 review notes (sample text generator)
- Client-side only; no new route, no database column, nothing posted. The panel sits outside the `<form>` and its inputs have no `name`, so they can never be submitted.
- The Topic is cut to 60 characters, control characters and `<` `>` are removed; in the body it is HTML-escaped (`&`, `<`, `>`, quotes) before it reaches the editor; title and summary are set through `.value`. The file still contains no `innerHTML`/`insertAdjacentHTML`. The server's existing `clean_html()` / `clean_text()` still run on save, so the server stays the authority.
- Replace/empty rules prevent accidental loss of typed content; editor changes go through TinyMCE's undo manager.
- Field IDs come from a server-side map (`sample` key on the entity) encoded with `json_encode` in an escaped attribute.

## 1.6.0 review notes (site search)
- Input: `q` is read with `clean_text()` (control characters removed, max 80 chars), split into at most 6 terms of 2–40 characters; arrays are ignored. SQL uses prepared statements with `LIKE ? ESCAPE '|'`, wildcards (`%`, `_`) and the escape character are escaped, so user text can never act as a pattern or reach the query string. Precision is re-checked in PHP on tag-stripped text (class names / attributes never match).
- Output: every title, label, location, excerpt and the query itself go through `e()`; the only markup added is `<mark>`, produced after escaping from match ranges (not from user HTML). Document links open with `rel="noopener noreferrer"`.
- Exposure: only `published` pages whose whole parent chain is published, posts that are live (`published` or scheduled-and-due), `status=1` documents on published pages, `status=1` albums. Exam `results` tables are never queried. `noindex,nofollow` meta + `Disallow: /search`; not in sitemap.
- Abuse: per-IP throttle (40 / 60 s, `rate_limits` table) → HTTP 429; candidate set capped at 300 rows per type; no unbounded loops.
- Setting `search_enabled` is an allow-list (`0` disables; anything else = on); `/search` returns 404 when off.
- Front end: one small module in `site.js` (no `innerHTML`, no inline handlers); CSP unchanged.

## 1.5.0 review notes (titles, header name, editable texts)
- Editable texts: stored as plain text only (tags stripped, control characters removed, per-entry length limit, unknown keys ignored); every use is escaped at output (`e(lbl())`), including attribute values. Saved by `settings`-permission users only, CSRF-protected, audited. Checked with script/`onerror` payloads on every public template: nothing unescaped.
- Header name text: only `<br>` is kept as a marker; everything else is stripped and the rest escaped. The mode value is an allow-list (`auto|one|break`), so no CSS can be injected.
- Live preview receives the header name as plain text and builds nodes with `createTextNode` (no `innerHTML`).
- `show_title` is a 0/1 column; the heading stays in the page as a screen-reader heading when hidden (accessibility and SEO unchanged).

## 1.5.3 review notes (map embed)
- `map_embed_url()` is the single gatekeeper (used when saving and again when rendering): scheme `https` only, host exactly `www.google.com`, `google.com` or `maps.google.com`, no user-info or port, no whitespace/quotes/angle brackets/backslashes, no `..`, `//` or encoded `%2e`/`%2f` in the path, embed path must be `/maps/embed…` with a query; ordinary address links are rebuilt from the place name into a fixed `https://maps.google.com/maps?q=…&z=15&output=embed` URL (the place is `rawurlencode`d). The frame `src` is output through `e()`. CSP `frame-src` is unchanged (self, www.google.com, maps.google.com, youtube-nocookie).
- Tests: 20 refused inputs (other hosts, look-alike hosts, user-info, port, quotes/script injection, `..`, encoded dots, short links, non-https, empty iframe, truncated iframe), 8 accepted forms incl. a 635-character embed link, admin round trip (value saved whole; bad link refused with message; old value kept), Contact page output, foreign value already in the database never framed.

## 1.5.2 review notes (name breaks, inner-page heading)
- The School name is still stored as typed and always output through `e()`. New helpers (`name_breaks`, `plain_name`, `school_name`, `school_name_html`) only convert `<br>` variants (regex `<\s*br\s*/?\s*>`, case-insensitive) to newlines/spaces; `school_name_html()` re-emits a literal `<br>` between escaped lines. Verified with `<script>` in the name: shown as text on every public page.
- `page_banner` / `section_menu` are allow-listed selects; any other stored value behaves as the default (plain heading / menu hidden).
- Every inner page still has exactly one `<h1>` (visible, or `sr-only` when the title is switched off).

## 1.5.1 review notes (marksheet, optional marks)
- Marksheet: no new inputs; the logo comes from the existing `logo` setting through `media_url()` and is output escaped, `alt=""` (decorative; the school name is the heading next to it).
- Optional marks: Internal/Practical text is normalised server-side (`res_opt`): empty / dash variants / `NA` / `N/A` / `nil` → NULL, anything else numeric is clamped to 0…maximum, non-numeric garbage becomes 0 as before. External is clamped and never NULL. All values go through prepared statements; the "dash or blank" setting is an allow-list (`dash|blank`, anything else = dash).
- The screen-reader text for an empty cell comes from the editable label `results.na` (plain text, escaped).

## Test evidence (local, PHP 8.3, MariaDB)
1.10.1 additions: update-card order and equal-size suite (see 1.10.1 review notes).
1.10.0 additions: home design infrastructure 35 checks, three design suites ~135 checks each, colour-contrast matrix 32 combinations, Classic byte-identity and CSS-split equivalence (see 1.10.0 review notes).
1.9.0 additions: v1.9.0 suite ~150 checks (PHP parser on 22 valid and 23 hostile links, shortcodes, DB version 7, CSP, counts 1–10 independently incl. old shared setting, junk database values, settings form seeding and clamping, video field validation/canonical storage/embed-code input, home card/list/post page/news cards markup, click-to-load for YouTube and Vimeo with unlisted hash, keyboard, 5 viewports from 320 to 1280 px with three count combinations, uneven vs equal card heights, axe on three views). Older suites updated only where they asserted DB version 6 or the removed shared setting; all green.
1.8.0 additions: v1.8.0 browser ~75 checks with generated .docx files (panel only on pages and posts, outside the form, converter requested only after a file is chosen, preview of bold/italic/underline/lists/tables/links/pictures, `javascript:` link and typed `<script>` neutralised, Title/Heading mapping, lone Heading 1 becomes the title with levels shifted, several Heading 1 stay sections, fill-empty-only rules and the tick-box, append vs replace, Undo, pictures uploaded only on Insert and in order, unsupported/refused pictures reported, alt text kept, long title/summary cut, eight bad-file cases, save and public page render, posts form, phone layout, axe on the open panel, no console or CSP errors). All earlier suites re-run green on fresh databases.
1.7.1 additions: installer 35 checks (word banks and patterns identical in `admin.js` and `sampletext.php`; form shows the style select; readable sample install has no Lorem/ipsum, 15 pages, 12 news items, 3 ticker lines, 3 banners, album with 6 photos, 16 different titles, tables/lists/quote per page, same content on every fresh install, every page renders, search finds a seeded title; Lorem mode unchanged; old form and tampered value fall back to readable text; unticked box gives plain placeholder pages) and a grammar audit of 300 seeds x (all strings + 12 page layouts). a11y/SEO/performance re-run on the readable demo content.
1.7.0 additions: v1.7.0 browser 47 checks (panel on pages/posts/albums only, closed by default, outside the form, fills title/summary/text, empty-only rule, replace, topic in title/summary/first paragraph, Undo, hostile topic escaped, Enter key, 1–5 paragraph clamp, length limits, save to database and public page, image-only body kept, editor-blocked fallback, phone layout, axe on the panel) and a grammar sweep of 600 generated pieces (3,000 paragraphs: a/an, sentence form and length, duplicated words, junk tokens, title shape, topic present). All earlier suites re-run green on fresh databases.
1.6.0 additions: v1.6.0 backend ~70 checks (pages/news/documents/albums found with correct links; drafts, scheduled posts, hidden parents, link entries, inactive documents/albums, exam-result names excluded; HTML-only words not matched; `%` `_` `|` literal; script/attribute injection escaped; highlight; pagination 25 hits / clamp / bad page values; short, empty, none states; noindex, robots, sitemap; setting off = 404 and no markup; label override; throttle 429) · v1.6.0 browser ~55 checks (button size/position/no layout shift, open/close by click, Esc, ✕, outside click, Space/Enter, focus handling, submit, no-JS fallback, sticky and non-sticky header, 10-item menu, resize, phone drawer, results, pager, no overflow at 1280/900/390, axe on 8 states, no console errors). All earlier suites re-run green on fresh databases.
1.5.2 additions: name-break backend 40+ checks (4 spellings × 10 pages: no literal `<br>`, title/og/JSON-LD/copyright plain, header and footer keep the break, markup escaped, marksheet/result institute plain) · banner and section-menu switches incl. invalid values · browser test (settings round trip, heading below header, no overflow at 1280 and 390 px on 8 page types, axe clean on plain pages and banner mode) · with banner + menu on, HTML identical to 1.4.1 (diffs 0).
1.5.1 additions: v1.5.1 backend 48 checks (migration 5→6 keeps zeros, import/export/round trip with NULL vs 0, per-subject maximum / grade / percentage, form NULL vs 0 and unchanged re-save, card + marksheet dashes, blank mode, invalid setting, label override) · v1.5.1 browser 31 checks (print layout at A4 width: logo 25 mm, left, aligned with table, one page; PDF text; phone width without overflow; admin form live total; axe on card, marksheet, admin form and settings) · default HTML identical to 1.4.1 on 14 URLs. All earlier suites re-run green on fresh databases.

1.5.0 additions: v1.5.0 backend 81 checks (migration 4→5, title switch on every template, header name sanitising, labels save/escape/limits/reset, registry ⇄ views integrity) · v1.5.0 browser 40 checks (desktop/tablet/phone, axe on new admin screen and hidden-title page) · default HTML identical to 1.4.1 on 12 URLs. All earlier suites re-run green on fresh databases.

Security 192 · Admin 95 · Brand 36 · Media 39 · User-ID 36 · Editor UI 51 · XSS UI 19 · Installer 13 · Upgrade 15 · SEO all pass · axe: 0 violations on public and admin pages except demo-content heading order · CLS 0.002–0.005 · home ≈ 365 KB, CSS 53 KB, JS 18 KB.
PHP 8.4: static scan clean (no deprecated implicit-nullable params, `${}` interpolation, dynamic props, or removed functions); not run on 8.4 locally.
