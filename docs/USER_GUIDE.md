# Staff Guide

Login: `https://yourdomain/admin` – enter your **User ID or email**, then password.

## Logo & look
- **Logo**: Site settings → General → Logo (transparent PNG/WebP, square or round). Used in the header, footer, share cards and marksheets. The school emblem is built in by default.
- **Browser icon**: leave empty to use the built-in emblem icon, or upload your own.
- **Motto**: Site settings → General → Motto (shown under the school name in the footer).
- **Watermark**: the soft emblem on the banner, page headers and footer band can be turned off in Site settings → Home page.
- **Colours, fonts, logo size & position, menu, layout**: Admin → **Appearance** (see below). Defaults come from the logo (navy + gold).
- Motion is gentle (waves, drifting shapes, fades) and switches off automatically for visitors who prefer reduced motion.

## Appearance (Admin → Appearance)
Administrators only. Left: controls in folded sections. Right: live preview of the real site.
1. Pick a **colour set** for a quick start, or open a section and change single items.
2. Watch the preview. Use **Desktop / Tablet / Mobile** to check each screen, and the page list to look at other pages.
3. Press **Save changes**. Nothing is public until then ("Unsaved changes" shows while you have edits).
- **Empty box = Auto** (the school's standard value). The faint number inside is the current value. A value you type is kept, even if it equals the standard one; use ↺ to hand it back to Auto. ↺ puts one item back; **Reset this section** / **Reset all** go further.
- **Desktop / Tablet / Mobile boxes**: fill only the screens you want to change. For most items an empty smaller screen follows the larger one (Mobile → Tablet → Desktop). **School name size, tagline show/hide, menu text size and menu spacing are separate per screen**: an empty box means that screen's own standard value (the faint number).
- **Logo position** moves the logo left/right/above/below the school name (e.g. *above* on mobile). **Highlighted word** colours part of the name (type e.g. `Cathedral`).
- Green/red text under colours is the **contrast check**: keep it green (4.5:1 or more) so text stays readable for everyone.
- A pale text on a pale background, or a huge logo, can look bad – the preview shows it before you save.
- **School name lines** (Header & logo): *Automatic* wraps the name to fit; *One line* never wraps (long names end in "…" – best for desktop only); *Only at my line breaks* breaks only where you typed `<br>`. Choose per screen size; an empty box = Automatic.
- **School name in the header (optional)**: type the name with `<br>` where a new line should start, e.g. `St. Mary's Cathedral<br>Higher Secondary School`. Only the header uses it. Empty = the name from Site settings.

## Home page design (Admin → Home page design)
Administrators only. Chooses how the **middle of the home page** is laid out (between the header and the footer). The text, pictures, news and colours stay the same; only the arrangement changes.
1. Open **Home page design**. Each card shows a small picture of the layout.
2. Press **Preview** to see your real home page in that design. A dark bar at the top says it is a preview; visitors do not see it and nothing is saved.
3. Happy? Press **Use this design**. To go back, press **Use this design** on **Classic**. You can switch as often as you like; nothing is lost.
- **Classic** is the original design and is used until you choose another one.
- **Heritage**: calm and traditional – arched photo, drop-cap welcome. **Campus**: bold and modern – tall photo, solid quick-link tiles, news in tabs. **Notice Board**: busy schools – notices, events and news come first. **Immersive**: modern with a sense of depth – the hero photo moves slightly with the mouse, cards lift and tilt, the welcome photo swings in as you scroll. Movement is switched off automatically for visitors who prefer reduced motion, on phones and tablets, with Save-Data and on slow devices; they see a still, equally complete page. Use a hero photo with the subject in the middle.
- **Colours** are not changed by a design. If you like, use **Fill in these colours in Appearance** on a card: it opens Appearance with that colour set filled in; press **Save changes** there to keep it, or leave without saving.
- The header, menu, ticker and footer are still set in **Appearance**. Inner pages are not affected.
- Photos, home banners, welcome text, quick links, counts and texts are edited in the same places as before (Home banners, Pages & menu, Site settings, Texts & labels). The **Home banners** photos work best when the important part is in the middle of the picture, because the designs crop them differently.
- If a design is ever removed in a later version, the site falls back to Classic by itself.

## Texts & labels (Admin → Texts & labels)
Change the headings, buttons and short messages visitors see (e.g. *Events, Campus News & Notices*, *Photo Gallery* headings, *Send message*, *Find your result*, footer column names).
- Open a section, type your wording. **Empty box = standard wording** (shown faintly and under the box). ↺ puts one text back; **Reset all texts** (bottom) puts everything back.
- Use **Find a text** to jump to one (e.g. type *notices*).
- Keep placeholders such as `{n}` (a number) or `{page}` / `{pages}` where shown.
- Plain text only (no HTML). Page titles and menu names stay in *Pages & menu*; school name, tagline, motto in *Site settings*; slide and quick-link titles in their own lists.

## Sample text generator
- On **New / Edit** of a **page**, **post** or **album**, open the box **Sample text generator** above the form.
- Optional: type a **Topic**, choose **Paragraphs** (1–5), press **Generate**. Title, short summary and text are filled with placeholder sentences; read them, change what you like, then **Save**.
- It fills **only empty boxes**. To start over, tick **Replace what is already written** (in the editor, Undo restores the old text).
- The sentences are deliberately general (no names, dates or figures) – replace them with the real text before publishing.
- The installer's demo content uses the same kind of text (choose *Readable sample text* or *Lorem ipsum* in the installer).

## Import from Word
- On **New / Edit** of a **page** or **post**, open **Import from Word** above the form.
- Choose a `.docx` file (not the old `.doc` – in Word use *Save As → Word Document*). Read the **preview**, then press **Insert into the text box**.
- Use Word's own **Title / Heading 1 / Heading 2 / Heading 3** styles for headings (not just big bold text) so they become proper headings. Bullets, numbering and tables are kept.
- Pick **After the existing text** or **Replace the existing text**. **Undo** in the editor reverses it. Nothing is saved until you press **Save**.
- With the tick-box on, an **empty** title and summary are filled from the document; typed ones are never overwritten.
- Pictures go to the Media library when you press Insert. Use PNG / JPG / GIF pictures and give them a description in Word (right-click → *View Alt Text*), or add it later with the editor's image button.
- Always read the result before publishing: complicated layouts (text boxes, columns, coloured text) are simplified.

## Search
- **Visitors:** click the magnifier at the right end of the header, type and press Enter. On a phone, open the ☰ menu – the search box is at the top.
- **Turn off / on:** Site settings → **Search** → *Website search*.
- **Change the words** (placeholder, button, messages): **Texts & labels → Search**.
- **Found:** published pages, live news/notices/events, documents (by title), photo albums. **Not found:** drafts, scheduled posts, hidden items, menu-link entries and **exam results**.
- Something missing? Check it is *published* (and its parent page too), and that the title/text really contains the word. The address `/search` belongs to the search page: a new top-level page called "Search" automatically becomes `search-page`.

## Map on the Contact page
Site settings → Contact → **Google Map**: in Google Maps find the school → **Share → Embed a map → COPY HTML** → paste the whole code into the box → Save. (A normal place link from the address bar also works; short `maps.app.goo.gl` links do not.) Empty the box to remove the map.

## Social icons
Site settings → Links & footer: paste the full link (https://…) for Facebook, Instagram, YouTube, X, WhatsApp (`https://wa.me/91XXXXXXXXXX`) and LinkedIn. Icons show in the top bar, footer and Contact page. Leave a field empty to hide that icon.

## Media Block (home page: photos + videos)
- **Left column – photos**: the 8 newest photos from Admin → Photo gallery rotate automatically. Upload or delete photos there.
- **Right column – video**: Admin → YouTube videos → Add. Paste any YouTube link (watch, youtu.be, shorts, embed). The first active video is shown; with several (up to 6) visitors step through with arrows. Drag to reorder. Optional short description and custom cover image. Untick "Show on the site" to hide one.
- Heading: Site settings → Home page → "Media block" (default "Photos & Videos"; type "Media Block" or anything else).
- Both columns are equal width on desktop and stack on phones. If only one kind exists it is shown centred; with neither, the block is hidden.

## YouTube and Vimeo in pages and posts
- **Inside any page or post**: type `[youtube https://www.youtube.com/watch?v=XXXXXXXXXXX]`, `[vimeo https://vimeo.com/123456789]` or `[video LINK]` (either site) on its own line in the text.
- **Campus News video**: see *News & posts* below – one video per post in the **Video** box.
- Videos use the privacy-enhanced YouTube domain (Vimeo with Do-Not-Track on) and load only when a visitor presses play.
- The "YouTube channel" button in the Media Block appears when the channel link is set in Site settings → Links & footer.

## User IDs
Admin → Users → add/edit a person → **User ID (login, optional)**. 3–40 characters: letters, numbers, `.` `_` `-` (no spaces, not case-sensitive, must be unique). Anyone with a User ID can sign in with it or with their email. Wrong-password attempts are limited (5 per ID/email, then a 15-minute wait).

## Roles
| Role | Can do |
|---|---|
| Admin | Everything incl. users, settings, backups |
| Editor | Pages, ticker, news, gallery, banners, documents, media, messages |
| Results | Exam results only |

## Ticker (News ticker menu)
- **Add**: text, optional link, optional *Start* and *Expiry* date/time, tick *Published*.
- Auto-hides after expiry; shows from start time.
- ▲▼ to reorder; untick Published to hide; delete to remove.
- Hover/focus/pause button stops scrolling on the site.

## Home page: Events, Campus News & Notices
One section, three equal cards – Notices, Upcoming Events, Campus News – shown as tabs in that order on tablets and phones (cards have the same size however many entries each shows). Everything comes from **News & posts**; the **Category** decides the column:
| Column (in display order) | Category (default) | Shows |
|---|---|---|
| Notices | Announcements | Latest first, *New* tag for 7 days, paperclip if files attached |
| Upcoming Events | Events | Upcoming first (soonest date first), then recent past ones marked *Past* |
| Campus News | News | Latest first; the newest post with an image becomes the big feature |

To add an **event**: News & posts → New → Category *Events* → set **Event date & time** (leave the time at 00:00 for an all-day event) → Publish.
To make a notice **important**: tick **Pin to the top** (shows an *Important* tag and stays first).
To change which category feeds a column, or **how many items each column shows** (1–10, set separately for Events, Campus News and Notices): **Site settings → Home page tab** (the first six boxes; **News & posts** also has a *Change how many* link). If the numbers differ, each card simply keeps its own height.
**Video in Campus News:** edit the post → paste a YouTube or Vimeo link (or its embed code) into **Video**. If it is the big feature entry, it plays inside the card; other entries show a small play badge and open the post, where the video plays above the text. Add a **Featured image** to choose the video's cover picture.
If a column has nothing, it shows a friendly empty message; if all three are empty, the section is hidden.

## News & posts
- Title, category, publish date, image, **video (YouTube or Vimeo link, optional)**, body, attachments (file or link).
- Status: **Draft** (hidden) · **Published** · **Scheduled** (future date; appears automatically).
- Optional **Event date** (events) and **Pin to top** (important notices).
- `/news` lists everything with Load More + category filter; each column's *View all* opens that category.

## Pages & menu
- Pages & menu → choose **Parent** to make a drop-down child.
- *Show in menu / footer* controls placement; ▲▼ reorders within a level.
- Attach PDFs/documents to a page: *Documents & Downloads* → New → choose the page → upload file. They show as a download list on that page (e.g. fee structure, NBSE disclosure).
- Home, News, Gallery, Exam Results, Contact use special templates (one each).
- **Inner-page heading and side menu** (Site settings → *Inner pages*): by default every page shows just its title above the content. Choose *Coloured title banner with breadcrumb* for the old look, and *Show* under "In this section" menu to list a page's related pages beside the text.
- **Line break in the school name:** in Site settings → School name type `<br>` where the name should start a new line, e.g. `ST. MARY'S CATHEDRAL<br>Higher Secondary School`. Header and footer break there; browser tab, e-mails and search engines show it as one line.
- **Show the title on the page**: untick to hide that page's big heading (the page keeps its menu name). On Home this hides the heading under "Welcome". Page content is not touched.

## Photo gallery
Create an album, select many photos at once. Cover image is optional (first photo is used if empty).

## Home banners
Home banners → image, optional heading / sub-heading, optional button text + link, *Show on the site*. ▲▼ reorder.

## Exam results
- Add one student: Exam Results → New (subjects added as rows; totals/grade auto).
- Bulk: Import / export → download template → fill → upload CSV. Same Roll+Class+Term+Year updates the row.
- **Subjects without Internal or Practical marks:** leave that box empty (or type `-` in the CSV). It shows as **–** on the result and marksheet; a real score of zero is typed as **0** and shows as 0. Works per subject and per column. Such a subject is graded out of its own maximum (e.g. Internal 10 + External 70 = 80). Choose dash or blank cell in Exam Results → Settings.
### NBSE Classes VIII and IX: two-phase marking and subject-specific schemes (1.11.0)
- **Switch:** Exam results → **Marking schemes**. OFF (default) = everything works as before for every class. ON = the rules you set apply. Press **Set up Classes 8 and 9** once to create the standard schemes and turn the switch on.
- **Two-phase subjects (Classes 8 and 9):** enter Phase I and Phase II External and Internal separately. Leave a box **empty** if the marks are not available (it is *not* zero). A subject shows **Awaited** only while an **External** mark of Phase I or Phase II is still empty. An empty **Internal** box is simply *not allotted*: it shows a dash, is not counted and is not part of the maximum (so the grade is taken on the marks that apply, for example out of 80), and it never makes the subject Awaited. Type **0** only when the student really scored zero. Type **AB** in an External box for an absent student.
- **Pass rule:** at least 16 in the External marks of **each** phase (Internals are ignored for pass / fail). If Phase II External is below 16 the Phase II marks are not counted (shown as a dash) and the subject is FAIL. Grades come only from G.T out of 100 and FAIL replaces the grade.
- **Other subjects (IT, ITeS, vocational, practical):** use the schemes **External 80 + Internal 20**, **External 80 + Practical 20**, **External 50 + Practical 50**, or create your own scheme (Components on/off, maximum, shown on marksheet, minimum, pass %; only the External part can be marked *Must be entered*). Add a **rule** (class + subject) to apply it. No pass mark is applied until you set one in the scheme.
- **Internal or Practical not allotted:** subjects that have Practical instead of Internal marks (or none) need no special setting: whatever is left empty is a dash and is ignored. A subject with *no* marks at all (for example a Practical-only subject whose Practical is still empty) shows Awaited because there is nothing to grade yet.
- **Public result and marksheet (1.11.2):** all subjects of a student appear in **one table under one header**, even when subjects use different schemes. A subject that has no Internal / Practical (or phase) marks shows a dash in that column. Subjects stay in the order they were entered.
- **Classes XI and XII (1.11.3):** press **Add Classes XI–XII schemes** (Marking schemes page) to create *External 70 + Practical 30* (Science), *External 50 + Practical 50* (IP / ITeS) and *External 80 + Internal 20* (Arts). Then add **rules**: for example class `11 science, 12 science` + subjects `Physics, Chemistry` → 70 + 30; same classes + `IP, ITeS` → 50 + 50; class `11 arts, 12 arts` with the subject box empty → 80 + 20. The pass marks in these schemes (21 External + 12 Practical for 70 + 30; 33 % of the total for the others) are to be checked against the current NBSE circular; change them in the scheme if needed.
- **E2 instead of FAIL:** every scheme has **When the pass rule is not met, print** (FAIL, E2 or E1). The XI–XII schemes print **E2**, as the Nagaland Board has no "Fail" for a subject. The subject still counts as not passed; only the printed grade changes.
- **Different maximums in one column:** the header lists them, for example *Practical (20/30/50)*, and each mark shows its own /max.
- **Signatures and grade key on the printout:** the marksheet ends with the grade key (A1 … E2), the pass rule of each scheme, and signature lines for **Controller of Examinations** (left) and **Principal** (right) (Exam results → Settings → Signature lines to hide them; captions can be changed in Texts & labels).
- **Existing results are never recalculated** by editing schemes, rules or the switch. Each saved subject remembers the scheme it was calculated with. In the entry form the **Scheme** box of a saved subject says *Keep as saved*; choose another scheme only to re-calculate that one subject when you save.
- **Heading maximum marks (1.12.0):** Exam results → Settings → *Heading maximum marks*. Default list **Internal 10/20 · External 40/70/80 · Practical 30/50 · Total 100** is printed in the column headings of the public result and the marksheet, so a printout can be ticked by hand against the applicable maximum. Change the four texts, or choose *automatic* to derive them from the subjects on the sheet.
- **Grades:** A1, A2, B1, B2, C1, C2, D, E1, E2 everywhere (never A+ / B+).
- **Bottom of the marksheet:** marks table, counter-sign area (Controller of Examinations left, Principal right), grading scheme, then notes on the maximum marks of Internal, External and Practical.
- **Maximum-mark notes (1.13.1):** Exam results → Settings → *Maximum-mark notes under the grading scheme*. *Automatic* (default) works them out from each student's subjects. *Print my list* prints what you type: for Internal, External and Practical, up to three lines of **Maximum marks** + **Applicable subjects** (separate names with commas; empty = all subjects), e.g. *Internal 50 – English, Alt. English*. Set *Leave them out* to hide subjects a student does not have (names must match the sheet). *Do not print* removes the notes. Presentation only – marks and grades never change.
- **NBSE norms by class (1.12.0):** Exam results → **NBSE norms by class**. OFF by default. ON = Classes VIII–X print *Qualified / Needs improvement*; Classes XI–XII print *Pass / Fail* with aggregate and division. Classes below VIII are not affected. Profiles can be edited and reset. Check the figures against your current NBSE circular.
- **Class sheet:** Exam results → Class sheet → pick Class, Term, Year, Subject to see the printed-sheet layout; **Download CSV** gives the same columns, **Marks CSV (for import)** gives the raw marks (AB kept) that you can edit and import again.
- **Import one subject for a whole class:** Exam results → Import / export → **Subject sheet import**. Columns: `Roll No`, optional `Name` (only needed to add a student who has no result yet), then `P-I Ext, P-I Int, P-II Ext, P-II Int` (two-phase) or `Internal, External, Practical`. Only filled cells are saved, so you can import Phase I today and Phase II later. The report lists skipped rows, duplicate rolls and any Tot / G.T / Grade in your sheet that differs from the calculation.
- **Checking a class sheet:** after importing, open the Class sheet and compare it with the paper sheet; rows with FAIL and the *Remarks* column state the reason (for example "Phase II below the pass mark (16) – not counted").
- Public search: Roll No + Class + Term + Year. Marksheet is printable (A4, one page): logo top-left, school name beside it, bordered page. Use the browser's Print → Save as PDF; tick "Background graphics" if the header colours look faint.

## System check
Admin → **System check** (administrators). The first table is instant. **Run live security test** also requests sensitive addresses (config file, source code, logs, backups, uploads) from outside to prove they are blocked on your hosting. Run it after the first upload, after every update, and after changing hosting settings. Anything marked **Fix** needs action; **Check** is advice.

## Backups
Admin → Backups → Create. Download and keep safe. Also copy `uploads/` folder now and then.

## Tips
- Compress huge photos? Not needed: uploads are auto-resized to WebP.
- Pasting from Word: paste as usual – extra Word formatting is cleaned up; use the *Clear formatting* button (Tx) if something still looks odd. Disallowed tags are stripped automatically.
- Editor: **Format** menu has everything the toolbar has plus more; **Table** menu adds/removes rows and columns; **Insert → Link** lists your pages. Images come from the media library (**Insert image → browse button**). The `<>` button shows the HTML. On a phone use the full-screen button for comfortable editing.
