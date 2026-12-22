# Changelog

## 1.13.1 – Marksheet: Controller left / Principal right, more room to sign, editable maximum-mark notes
- **Signatures swapped:** *Controller of Examinations* now stands on the left and *Principal* on the right, each title under its own line (markup order = visual order). The two titles can still be reworded under Texts & labels (Results).
- **More vertical space** between the marks table and the signature lines (≈ 22 mm → 34 mm on paper and wide screens; also larger on phones). The sheet still prints on one A4 page.
- **Maximum-mark notes are editable:** Exam results → **Results settings → Maximum-mark notes under the grading scheme**. Choose **Automatic** (as before, the default), **Print my list** or **Do not print**. With the list: for Internal, External and Practical up to three lines of *maximum marks* + *applicable subjects* (empty = all subjects, wording editable as "all subjects" under Texts & labels). Optional: leave out subjects a student does not have, so one list serves Science, Arts and Commerce sheets. Nothing is recalculated; marks, totals, grades and results are untouched.
- No database migration. New settings: `res_mn_mode` (`auto` | `list` | `off`), `res_mn_filter` (`0` | `1`), `res_mnotes` (JSON).

## 1.13.0 – New home page design "Immersive" (depth and motion, opt-in)
- **Fifth design in Admin → Home page design: Immersive.** Classic stays the default; nothing changes for visitors until an administrator presses **Use this design**. Preview it first (admin-only bar, not indexed, nothing saved).
- **What it looks like:** a taller hero whose photo shifts slightly against the headline when the mouse moves (parallax) with a soft light that follows the pointer; quick-link cards overlap the hero edge; layered shadows and accent underlines on headings; welcome photo swings in as it scrolls into view; quick-link and update cards tilt a few degrees in 3D under the mouse. Same sections, same text, same photos, same links as Classic.
- **Light by design:** about 1.8 KB (CSS) + 1.2 KB (JavaScript) compressed, one extra stylesheet and one extra deferred script, loaded **only on the home page and only while Immersive is active**. No libraries, no WebGL, no fonts, images or third-party requests; Content-Security-Policy unchanged.
- **Always falls back to a plain, complete page:** no JavaScript, "reduce motion" system setting, touch screens and phones, Save-Data, low-memory (2 GB or less) or low-core (2 or fewer) devices, and browsers without scroll-driven animation all get the static layout (depth shadows and layout stay, movement goes). Keyboard, screen reader, slider, tabs, lightbox and links behave exactly as in Classic.
- **No database, backend or content change.** Setting `home_design` accepts one more value (`immersive`); switching back to Classic restores byte-identical Classic HTML. Results, admissions, inner pages and admin are untouched.
- **Internals:** designs may declare an optional `'js'` file in the registry (`home_design_js()`); the layout prints it only for the active design. Existing designs declare none.
- **Not included (deferred, needs assets/approval):** video hero, isometric campus map, 360° tour, 3D model viewer, WebGL/Three.js.

## 1.12.0 – Exam results: maximum marks in the headings, A1–E2 everywhere, new bottom of the marksheet, NBSE norms by class
- **Column headings show the maximum marks** (public result and printed marksheet, identical): **Internal 10/20 · External 40/70/80 · Practical 30/50 · Total 100**, maximum on a second line under the name. The list is editable and can be switched to *automatic* (headings derived from the subjects on the sheet) in **Exam results → Settings → Heading maximum marks**. Look only – no mark, total, grade or result changes. With the list on, the small per-mark /max is not repeated in every cell (the printout is ticked by hand against the heading).
- **Grades A1, A2, B1, B2 … E1, E2 instead of A+, B+ …** for classic subjects too (the Board's 9-point key: A1 91–100, A2 81–90, B1 71–80, B2 61–70, C1 51–60, C2 41–50, D 40, E1 31–39, E2 30 and below), also in the entry form preview. **Migration 10** relabels the grade of already-saved classic rows once (marks and totals untouched; scheme rows untouched).
- **Bottom of the marksheet, in this order:** marks table → **counter-sign area** (Principal / Controller of Examinations) → **grading scheme** (key + pass rules) → **maximum-mark notes** for Internal, External and Practical (which subjects use which maximum). The old fixed "Grades: A+ ≥ 90 …" line is gone.
- **Phones:** very wide marksheets (9 columns) now fit the width of the sheet at 320–430 px; before, the table was 480 px wide inside a 365 px box and Total / Grade were cut off.
- **NBSE norms by class (new page: Exam results → NBSE norms by class, OFF by default):** a display layer, nothing is recalculated.
  - Classes VIII, IX, X: **Qualified / Needs improvement** (grade D = 40 qualifies); a failing subject prints its key grade (E1 / E2), never "Fail".
  - Classes XI, XII: marks, **Pass / Fail** per subject (33 % of the subject; 70 + 30 science schemes keep their own rule), overall result from the **aggregate of the best 5 passed subjects** (at least 165 / 500; First 300+, Second 225–299, Third 165–224). Figures scale pro rata when a subject is not out of 100.
  - Pre-primary to Class VII: no NBSE rule found – unchanged. Profiles are editable and can be reset.
- **Fix:** the XI–XII schemes added in 1.11.3 no longer print **E2** by default (the Board prints marks and Pass / Fail for XI–XII); **E2 remains an optional per-scheme setting**.
- **Fix:** refreshing a result header (after a scheme change) now keeps the class, so the XI–XII aggregate rule survives.
- Database version 10.

## 1.11.4 – Exam results: "print on fail" restricted to E1 / E2
- **Fix:** the scheme option *When the pass rule is not met, print* now accepts only **FAIL, E2 or E1**. Before, a hand-crafted request could store a passing grade (for example A1) there and a failed subject would print that grade. The form always offered only the three safe values; the server now enforces the same. A scheme already carrying any other value is read as FAIL.
- **Wording:** the notes about the Classes XI–XII pass marks now say clearly that they are **assumptions to confirm against the current NBSE circular** and are per subject only (no 165 / 500 aggregate and no divisions).
- **Unchanged:** marks, totals, grades, pass rules, schemes, rules, marksheet, CSV, entry form. No database change (still version 9).

## 1.11.3 – Exam results: Classes XI–XII schemes, maximum marks in the header, E2 instead of FAIL, signatures
- **Maximum marks in the header:** when subjects in one table use different maximums for a column, the header now lists them, for example **Practical (20/30/50)** or **External (50/70)**, and every mark still carries its own small /max. A column with a single maximum looks as before (Internal /20). No Total maximum in the header.
- **Classes XI and XII (NBSE HSSLC):** three ready-made schemes, added with one click (**Exam results → Marking schemes → Add Classes XI–XII schemes**; the button disappears once they exist): *External 70 + Practical 30* (Science), *External 50 + Practical 50* (IP / ITeS), *External 80 + Internal 20* (Arts). The switch is not touched and **no rule is added automatically**: add rules for the classes and subjects you use (for example class `11 science, 12 science` with Physics, Chemistry → 70 + 30 and IP, ITeS → 50 + 50; class `11 arts, 12 arts` with no subject → 80 + 20).
- **Pass rules in those schemes (confirm against your latest NBSE circular):** 70 + 30 needs at least 21 in External and 12 in Practical; 50 + 50 and 80 + 20 need at least 33 % of the total.
- **E2 instead of FAIL:** each scheme has a new **When the pass rule is not met, print** option (FAIL by default; E2 or E1). The three XI–XII schemes use **E2**, as the Nagaland Board does not print FAIL for a subject. The subject's pass / fail logic is unchanged (it still counts as not passed), only the printed grade changes; the overall grade follows when every failed subject uses the same grade. The Classes VIII and IX schemes keep FAIL unless you change them.
- **Printed marksheet:** **Principal** and **Controller of Examinations** signature lines at the bottom of every printed marksheet (Classic and scheme results). Hide them with **Exam results → Settings → Signature lines**; the two captions are editable in **Texts & labels**. The grade key (A1 91–100 … E2 30 and below) and, for schemes, the pass rule of each scheme and the note about E2 are printed under the table.
- **Small fix:** the scrolling table of a Classic result on a phone can now be reached with the keyboard.
- **Unchanged:** marks, totals, grades A1–E2, Awaited, CSV import and export, the entry form, Classic marking and the master switch. No database change (still version 9). Classic marksheets are no longer byte-identical to 1.11.2 because of the signature lines (switch them off to compare).

## 1.11.2 – Exam results: all subjects in one continuous table
- **One table, one header:** a result that mixes marking layouts (for example 80 + 20 subjects, a subject with Practical, two-phase subjects and Classic subjects) now shows **all subjects in a single table under one common header**, on the public result card and on the printed marksheet. Before, each layout got its own table with a repeated header.
- **Columns:** the header is the union of the columns the subjects use. A subject that has no such mark shows a dash (for example *Internal –* for a subject with only External and Practical). The existing columns, order, alignment, grade badges, Sl. No. column, overall line, notes, legend and *Print marksheet* button are unchanged.
- **Subject order:** subjects keep the order they were saved in (they are no longer grouped by layout).
- **Two-phase subjects mixed with other layouts:** they share the Internal / External / Total columns (IN = Internal, Tot = External, G.T = Total) and the P-I and P-II columns come first. Results with only two-phase subjects keep the usual P-I, P-II, Tot, IN, G.T header.
- **Different maximum marks:** the header shows a column's maximum when every subject agrees (Internal /20, External /80); when subjects differ (for example Practical /20 and Practical /50) the header shows the name only and each mark carries its own small /max.
- **Phones:** tables of seven or more columns (two-phase mixed with other layouts) scroll sideways with the Sl. No., Subject and Grade columns pinned; narrower tables fit the screen as before. The printed marksheet of such a result scrolls on a phone screen and prints as before.
- **Unchanged:** marks, totals, grades, Awaited / FAIL, overall total / percentage / grade, CSV import and export, the entry forms, Classic results (still the exact old markup), and the master switch. Presentation only: no database change (still version 9).

## 1.11.1 – Exam results: Internal and Practical marks that are not allotted are never "Awaited"
- **Awaited now comes only from a missing External mark** (Phase I or Phase II External for two-phase subjects; External for other schemes). An Internal or Practical mark that is left empty is treated as *not allotted* for that subject: a dash on the sheet, card and marksheet, not counted in the total, **not part of the subject maximum**, and it never holds the result back. The grade is taken on the marks that apply (a subject with External 64 and no Internal is graded as 64 out of 80). A typed **0** is still a real zero and is counted with its maximum.
- **No more "compulsory" Internal / Practical:** the *Internal marks are compulsory* tick (two-phase) and the *Compulsory* ticks for Internal and Practical (other schemes) are gone; the old values are ignored. Only External can be marked *Must be entered*.
- **Nothing to grade yet:** a scheme subject with no applicable mark entered at all (for example a Practical-only subject with Practical still empty) still shows Awaited, because there is no mark to grade.
- **Unchanged:** Phase II below 16 or absent is still not counted and FAIL; a blank Phase II External is still Awaited (not FAIL, not zero); the pass rule, grade key, switch, rules, imports and Classic marking are as in 1.11.0.
- **Database 9 (one-time, automatic):** saved scheme subjects are re-evaluated once with the new rule. Only rows whose total, grade, result or IN actually change are written (these are rows that were Awaited only because an Internal or Practical was empty), and the overall total and grade of those students are refreshed. Raw marks, Classic rows and all other rows are untouched. No schema change.
- Includes everything in 1.11.0.

## 1.11.0 – Exam results: NBSE two-phase marking for Classes VIII and IX, and subject-specific marking schemes
- **Master switch (off by default):** **Exam results → Marking schemes**. While it is **OFF** the module behaves exactly as in 1.10.1 for every class: same entry form, same results, same card, marksheet, CSV and export (compared byte by byte on 14 pages and files). Turning it **ON** applies the rules you choose, and only to the classes they name. One click on **Set up Classes 8 and 9** creates the schemes and the two rules and turns the switch on.
- **Two-phase marking (Classes VIII and IX):** each subject has Phase I and Phase II, each External /40 plus Internal /10. The report columns are **P-I (40), P-II (40), Tot (80), IN (20), G.T (100), Grade**. A student passes a subject only with at least **16** in the External marks of Phase I **and** at least **16** in Phase II; Internal marks never decide pass or fail. If Phase II External is below 16 (or the student was absent) Phase II is **left blank** and is **not added** (Phase I is carried forward, internals of Phase II are not added) and the subject is **FAIL**, whatever the Internal marks or G.T. Pass marks, maximums and the Internal switch are settings of the scheme, not fixed in the code.
- **Grades from G.T only:** grade is taken from the final G.T out of 100 (A1 91–100, A2 81–90, B1 71–80, B2 61–70, C1 51–60, C2 41–50, D 40, E1 31–39, E2 30 and below); FAIL replaces the grade. Grades typed or imported for a single phase are ignored.
- **Phase I and Phase II entered separately:** the entry form has separate P-I and P-II boxes (and separate Internal boxes). A box left empty is **not entered**, never zero: a subject whose Phase II is still empty shows **Awaited** (not FAIL) and can be completed later; type **AB** in an External box for an absent student.
- **Other subjects:** schemes for **External 80 + Internal 20**, **External 80 + Practical 20**, **External 50 + Practical 50** are included, and you can create your own (Internal / External / Practical each on or off, maximum, compulsory or optional, shown on the marksheet or not, minimum mark, overall pass %). Components that do not apply show a dash. IT / ITeS / vocational subjects are not forced into 40 + 40 + 20. No pass mark is applied to a scheme until you set one.
- **Rules:** a rule picks a scheme by **Class** (required) and optionally subject, term and year; the most specific rule wins. Class is always required, so no rule can reach a class you did not name.
- **Nothing is silently recalculated:** every saved subject row keeps a frozen copy of the scheme it was calculated with. Editing a scheme, adding a rule or turning the switch off changes **only** rows saved or re-saved afterwards. Existing results stay Classic until you choose otherwise in the row's **Scheme** box (*Keep as saved* is the default).
- **Class sheet:** **Exam results → Class sheet** shows one subject for a whole class in the layout of the printed sheet (R.N, P-I, P-II, Tot, IN, G.T, Grade, Remarks), with blank Phase II and FAIL clearly marked; **Download CSV** and **Marks CSV (for import)**.
- **Subject sheet import:** **Import / export → Subject sheet import** loads one subject for a whole class from a CSV (Roll No, optional Name, then the P-I / P-II or Internal / External / Practical columns). Only filled cells are saved, so Phase I and Phase II can be loaded on different days; other subjects of the student are untouched. Tot / IN / G.T / Grade columns in the file are only **compared** with the calculation (differences are listed) and never stored. Duplicate rolls, unknown columns, over-maximum and non-numeric marks are reported row by row. The old 5-column student CSV still works for Classic subjects and refuses a two-phase subject with a pointer to the new import.
- **Public result and marksheet:** classic results look exactly as before. Results with schemes show one table per marking layout (so a student can have a two-phase table, an 80 + 20 table and a Classic table), a dash with a screen-reader note for a Phase II that is not counted, **FAIL** and **Awaited** badges, the overall total, percentage, grade and result, and a legend with the grade key and pass rule on the printed marksheet.
- **Live totals:** the entry form calculates totals, grade and PASS / FAIL as you type with the same rules as the server (400 random cases compared, 0 differences).
- **Editable texts:** new labels under **Texts & labels → Exam results page** (P-I, P-II, Tot, IN, G.T, Result, Pass, FAIL, Awaited, AB and notes).
- **Database:** version **8** (additive only): new tables `result_schemes` and `result_scheme_rules`; new columns on `results` (`outcome`) and `result_subjects` (`p1_ext`, `p1_int`, `p2_ext`, `p2_int`, `absent`, `scheme_id`, `cfg`, `outcome`); `result_subjects.external` may now be NULL. No existing value is changed or recalculated. **Upgrade:** upload the files over the old ones and open the admin once; the switch is OFF, so nothing changes until you turn it on. Includes everything in 1.10.1.

## 1.10.1 – Update cards: new order, equal size
- **Order:** the home-page section now reads **Notices, Upcoming Events, Campus News** – left to right on desktop, as tabs on tablet and phone (Notices is the open tab), and in the stacked order when scripts are off. If Notices has nothing yet, the first column that has entries opens instead.
- **Equal cards:** the three cards now have exactly the same width (the middle column used to be a little wider) and the same height, with aligned edges, whatever number of entries each shows (1.9.0 let a short card keep its own height; that is replaced). Text, colours, spacing and contents of the cards are unchanged.
- **Tablet and phone:** the tabs now share one fixed height (the tallest card), so the page no longer jumps when you switch tab; no horizontal overflow at any width tested (320–1440 px).
- All four home designs use the new order. Heritage's three open columns now also have equal width and equal-length dividers; Notice Board keeps its own arrangement (Notices wide on the left, Events beside it, News across the bottom); Campus keeps its tabs, now in the new order.
- The section heading text ("Events, Campus News & Notices") is unchanged; edit it under **Texts & labels → Home page – Events, News & Notices** if you want it to read in the new order.
- No database change; files only. Includes everything in 1.10.0.

## 1.10.0 – Choose your home page design
- **Where:** **Admin → Home page design** (menu entry right below Appearance; administrators only). Four designs, each shown as a small picture with a **Preview** and a **Use this design** button.
  - **Classic** – the home page exactly as before (default; nothing changes unless you pick another design).
  - **Heritage** – photo in an arch beside the heading, ribbon of quick links, drop-cap welcome, open ruled news columns.
  - **Campus** – tall photo hero, bold quick-link tiles on its edge, photo-first welcome, news / events / notices as tabs on every screen size.
  - **Notice Board** – slim hero, notices, events and news first, compact quick links and welcome – for schools that publish a lot.
- **Preview before you decide:** **Preview** opens your real home page in that design with a dark bar on top. Only you (signed in) see it; visitors keep the design in use, search engines are told not to index it, and nothing is saved.
- **Reversible, nothing lost:** switching writes **one** setting (`home_design`). Your page text, banners, posts, counts, quick links, labels, colours and every other setting stay as they are; switch back to Classic at any time and the page is identical to the one before.
- **Colours stay yours:** a design never changes Appearance. Each design card offers an optional **Fill in these colours in Appearance** link; it only fills the colour boxes (you still press **Save changes** there), and you can ignore it.
- **Scope:** only the area between the header and the footer on the **home page** changes. Header, menu, ticker and footer are still controlled by Appearance, and inner pages do not change.
- **Light on bandwidth:** the home page loads the Classic styles plus **one** design file (4–7 KB each, 1.4–2.2 KB compressed; none for Classic); inner pages no longer load home-page-only styles (about 4 KB less per page). No new fonts, images, scripts or third-party requests; nothing is downloaded and no code is fetched from outside.
- **For developers:** new designs are added in `app/lib/homedesign.php` (registry), `app/views/home/<id>.php` (layout, built from the shared section partials in `app/views/home/parts/`) and `assets/css/home-<id>.css` (rules scoped to `body.hd-<id>`).
- Internal: `site.css` is split into `site.css` (all pages) and `home.css` (home page only; Classic look unchanged, verified rule by rule and pixel by pixel). `home.php` is now a small dispatcher.
- **Database:** no change (version stays 7). **Upgrade:** upload the files over the old ones; the site keeps using Classic until you choose another design. Includes everything in 1.9.1.

## 1.9.1 – Card-count boxes easier to find
- **Where:** **Site settings → Home page** – the six card boxes (category + *how many to show* for Upcoming Events, Campus News, Notices) are now the **first** things on that tab (they were far down the page).
- **Link from the posts list:** **News & posts** shows "The home page shows N upcoming events, N campus news and N notices." with a **Change how many** link (admin users) that opens the Home page tab directly.
- **Direct links:** `/admin/settings#home-page` opens that tab; works for every settings tab (`#general`, `#inner-pages`, `#search`, `#home-page`, `#ticker`, `#contact`, `#links-footer`). Unknown or malformed `#…` parts are ignored.
- No database change, no change to how counts work. Upgrade: files only. Includes everything in 1.9.0.

## 1.9.0 – Card counts per column + videos in Campus News
- **How many entries each home-page column shows** – three separate boxes under **Site settings → Home page**: *Upcoming Events*, *Campus News* and *Notices – how many to show* (1 to 10 each, default 4). They replace the single shared "items per column" box. An upgraded site starts with its old shared number in all three boxes; blank = default. Values outside 1–10 are corrected on Save.
- **Layout with unequal counts:** when the three numbers are equal the cards stay equal in height exactly as before; when they differ, each card keeps its own height (no empty space under a short list). One Campus News entry shows just the feature; up to ten show the feature plus a list. Phones keep the Events / News / Notices tabs.
- **Video on any post (Campus News):** new optional **Video** box on **News & posts → New / Edit** (after Featured image). Paste a **YouTube or Vimeo link** (watch, youtu.be, shorts, embed, player.vimeo.com, unlisted-video links) **or the whole embed code**; it is checked, stored as a plain link and an unrecognised link is refused with a message (what you typed stays in the box).
  - **Home page:** if the feature entry of the Campus News column has a video, its cover plays **inside the card** (16:9, click to play); list entries with a video get a small play badge. The title, date and summary link to the post as before.
  - **Post page:** the video sits above the text, in place of the big picture. **News list:** cards of posts with a video carry a play badge. Admin list: *Video* tag.
  - **Cover picture:** the post's Featured image (recommended, especially for Vimeo, which has no automatic cover); otherwise YouTube's own thumbnail; otherwise a neutral cover with the play button.
  - Players load **only after a click** (YouTube privacy domain; Vimeo with Do-Not-Track on). Nothing else loads from YouTube/Vimeo on the page.
  - In the text of any page or post you can also type `[vimeo LINK]` or `[video LINK]` (YouTube or Vimeo); `[youtube LINK]` works as before.
  - New wording item under **Texts & labels → Home page – Events, News & Notices**: "Video" marker (tooltip / screen-reader text on the play badge).
- **Database:** `posts.video_url` (version 7) – added automatically on the first page load after uploading the files. Content-Security-Policy: `https://player.vimeo.com` added to `frame-src` (no other change).
- Includes everything in 1.8.0.

## 1.8.0 – Import from Word (.docx)
- **Where:** Admin → **Pages & menu** and **News & posts** → *New / Edit* – a box **Import from Word** above the form (next to the Sample text generator; click to open). Not shown for albums, banners, videos or documents (they have no text box).
- **What it does:** choose a `.docx` file → a **preview** appears → press **Insert into the text box**. Kept: headings, bold / italic / underline, bullet and numbered lists, tables, web and e-mail links, pictures (with their Word description as alt text), footnotes as plain text. Word *Title* style → page title; *Heading 1* → H2, *Heading 2* → H3, *Heading 3–6* → H4 (the page's own title is the only H1). Page-internal links (contents list) and `javascript:` links are dropped.
- **Title and summary:** with *Fill an empty title and summary from the document* ticked (default), an **empty** title is taken from the Word *Title* (or from a single *Heading 1* at the top – the headings below then move up one level so none is skipped) and an **empty** summary from the subtitle or the first full paragraph (cut at a word, 180 characters). Boxes that already have text are never overwritten; a Word title that is not used stays in the text as a heading.
- **Where to put it:** *After the existing text* (default) or *Replace the existing text*. The editor's **Undo** takes either back. Nothing is saved until you press **Save**.
- **Pictures:** converted in the browser; they are saved to the **Media library** only when you press Insert (preview never uploads), one after another, as `word-image-N`. PNG, JPG and GIF are kept; other formats (TIFF, EMF…) and pictures the server refuses are left out with a note. Pictures without a description get a note (add it with the editor's image button).
- **Safety:** all conversion happens in your browser (no document leaves your computer except the pictures you insert); the file must end in `.docx`, start with the zip signature and be at most 20 MB; the converter script (≈520 KB, `assets/js/vendor/docx-converter.js`) is loaded **only when a file is chosen**, works under the site's strict Content-Security-Policy (no `unsafe-eval` added), and the server still cleans everything on Save. Old `.doc` files are refused with a hint to save as `.docx`.
- **Engine:** the conversion engine of **BungAku-DXC 1.2.0** (your Word-to-HTML plugin) with a new, small glue layer for this CMS. Licence notes for the bundled libraries: `assets/js/vendor/NOTICE.txt` (see "TO CHECK" there before publishing the source).
- Upgrade: files only, no database change (DB version stays 6). Includes everything in 1.7.1.

## 1.7.1 – Installer uses the sample text generator
- **Installer:** the sample content (page text, banners, ticker, events, news, notices, photo album, footer/meta text) is now written with the same **readable sample text** as the admin generator instead of Lorem ipsum. New field **Sample text style** under the sample-content checkbox: *Readable sample text* (default) or *Lorem ipsum* (the old content, unchanged).
- Neutral wording only (no names, dates, numbers or claims); phone `+91 00000 00000`, hours `00:00 – 00:00`, address "Address line to be added, Lerie, Kohima, Nagaland". All 16 seeded titles differ. Tables and lists keep obvious placeholders ("Staff member 1", "Class 1", "₹ 0,000").
- Same demo content on every fresh install (seeded), so screenshots and bug reports are comparable.
- Admissions demo page now starts with an H2 (no skipped heading level).
- **Applies to new installs only** – use the full zip. The upgrade zip never contains `/install`, and existing sites keep their content.
- No change to the website or admin themselves apart from the version number. DB version stays 6.

## 1.7.0 – Sample text generator (instead of Lorem ipsum)
- **Where:** Admin → **Pages & menu**, **News & posts** and **Photo gallery** → *New / Edit* – a **Sample text generator** box above the form (click to open). Based on the small text-generator file you supplied.
- **What it does:** fills the **title**, the **short summary** (Pages: SEO description · News & posts: Short summary · Albums: Description) and the **text** (paragraphs in the editor) with readable placeholder sentences – no "Lorem ipsum". Optional **Topic** (e.g. `admissions`) is worked into the title, the summary and the first paragraph. **Paragraphs:** 1–5 (default 2).
- **Safe by default:** only **empty** boxes are filled; tick **Replace what is already written** to overwrite. A body that holds only a picture counts as filled. Nothing is saved until you press **Save**; in the editor, **Undo** brings the previous text back. Pressing Enter in the Topic box generates (it does not save the form).
- **Wording:** neutral sentences only – no names, dates, numbers or claims about the school, so nothing can be mistaken for real information. Titles come in several shapes ("The Quiet Process", "Notes on admissions", "A Clever Look at Admissions", …); sentence patterns were checked for grammar (a/an, verb forms, no repeated words) over 600 runs (3,000 paragraphs). Fits the field's length limit (summary is cut cleanly at a word).
- Works with or without the visual editor (if the editor fails to load, the text goes into the plain box).
- Browser-only: nothing new is stored; the topic is never sent anywhere. The demo content made by the installer is unchanged (still Lorem ipsum).
- Includes everything in 1.6.0 (search). Upgrade: files only, no database change (DB version stays 6).

## 1.6.0 – Site search
- **Where:** a **magnifier button at the right end of the header** (desktop/tablet, next to the menu, visible on every page and while scrolling). Click it (or press Enter/Space on it): a search bar slides down under the header, ready to type; **Esc**, the ✕ button or a click elsewhere closes it. On **phones** the search box sits at the **top of the menu drawer** (tap the ☰ button) – the header there is too narrow for an extra icon. Without JavaScript the button is a normal link to the search page.
- **Results page** (`/search?q=…`): count, then one entry per hit with a small label (Page / News / Announcements / Events / Notice / Photo album + file type), where it lives (e.g. "About Us"), the title and a short excerpt with the **matched words highlighted**. 10 per page with Newer/Older buttons. No hit = a friendly message plus links to the main pages.
- **What is searched:** published **pages** (title, body, short description), **news, notices and events** that are already live, **documents** (title; opens the file in a new tab) and **photo albums** (title, description). Draft/scheduled items, pages under a hidden parent, menu-link entries, hidden documents/albums are never shown. **Exam results are never searched** (no student names or marks can be found).
- **How it matches:** every word typed must occur (up to 6 words, 2+ letters each); capital letters and accents don't matter; `%`, `_` and `|` are taken literally. Titles rank above excerpts above body text; a phrase match in the title ranks highest.
- **Switch + wording:** Admin → Site settings → **Search** → *Website search* (On / Off – off removes the button and the page). Placeholder, button, headings, messages: Admin → **Texts & labels → Search**.
- **Safe by design:** the query is bound as a parameter (never joined into SQL), shown escaped, highlighted by an escaped `<mark>` only; each visitor is limited to 40 searches per minute (then "Too many requests"); the search page is `noindex` and listed as `Disallow` in robots.txt, not in the sitemap.
- **`/search` is now reserved:** a new top-level page called "Search" automatically gets the address `search-page` (same rule as `admin`, `uploads` …). A page you already have at `/search` is hidden behind the search page – change its address under Pages.
- Upgrade: files only, no database change (DB version stays 6).

## 1.5.3 – Google Map on the Contact page
- **Cause:** Google's embed links are 600–900 characters long, but the map field cut everything after 500 characters, so the map never loaded. Pasting Google's whole `<iframe …>` code (what the Share → Embed a map → COPY HTML button gives) was not accepted at all.
- **Now (Site settings → Contact → Google Map):** paste the **whole iframe code** – the link inside it is picked out and saved complete. The bare embed link also works, and so does an ordinary Google Maps place link from the address bar (shown through Google's key-free embed view). Empty = no map.
- **Safe by design:** only `https` links on google.com / maps.google.com are accepted; anything else (other sites, `javascript:`, short links such as maps.app.goo.gl, links with quotes or `..`) is refused with a message saying what to paste instead. The Contact page re-checks the stored value before showing it. The page's security policy already allowed Google frames and is unchanged.
- **If your map link was saved before:** it was cut off, so paste it again once.
- Upgrade: files only, no database change (DB version stays 6).

## 1.5.2 – School name line breaks, no inner-page banner
- **`<br>` showing as text in the footer (and other places) – fixed.** A `<br>` typed into Site settings → School name worked in the header but was printed literally in the footer, the copyright line, the browser tab title, search-engine data, contact-form e-mail subjects, the marksheet/result heading and the admin screens. Now: the **header and footer** break the name into lines where you typed `<br>` (`<br>`, `<br/>`, `<BR />` all work); **everywhere else** the break becomes a single space. Anything else typed in the name is still shown as plain text (never run as code). The School name field's help text now says this. The optional *Header text* in Appearance still overrides the header only.
- **Inner-page title banner removed (default).** Every page except Home used to start with a blue banner holding the breadcrumb ("Home / About Us") and the title. Now the page title is a plain heading with a thin gold underline directly above the content; no banner, no breadcrumb. News articles, albums, results, gallery and contact pages follow the same rule. The per-page *Show the title on the page* switch still works (off = heading kept for screen readers only).
- **"In this section" menu (child pages beside/above the text) is now off by default.** The same pages are still in the main menu drop-downs.
- **Switches to bring them back:** Admin → Site settings → **Inner pages** → *Heading of inner pages* (Plain heading / Coloured title banner with breadcrumb) and *"In this section" menu* (Hide / Show when the page has related pages). With banner + menu switched on, public pages are byte-for-byte the same as 1.4.1.
- Upgrade: files only, no database change (DB version stays 6). Sites upgrading from 1.5.1 get the plain look at once; to keep the old banner, choose it under Site settings → Inner pages.

## 1.5.1 – Marksheet logo and "no marks" subjects
- **Printed marksheet – logo and layout.** Cause of the poor print: the page's phone layout also matched the width of an A4 sheet, so printing stacked the logo above the name and drew the border only around the content. Now the phone layout applies on screens only. Print = logo **25 mm, top-left, aligned with the table edge**, school name centred beside it (balanced over two lines), a full-page double border, logo colours kept, rows never split across pages. Verified: one A4 page, logo at 25 mm, left edge level with the marks table. On phones the marksheet now fits without sideways scrolling (tighter table text on narrow screens).
- **Internal / Practical marks – dash or blank instead of 0.** Per subject, leave **Internal** and/or **Practical** empty (or type `-`, `–`, `NA`, `N/A`, `nil`) when that subject has none. It is saved as "no marks", shown as **–** (or an empty cell) on the result card and the marksheet, and **0 is shown only when a student really scored 0**. Each subject and each column is decided on its own: English may have no practical while Science has one; Hindi may have neither.
- **Choice of display:** Exam Results → Settings → *Subject has no Internal/Practical marks* → dash (default) or blank cell. Screen readers announce "Not applicable" in both cases (wording editable in Texts & labels → Exam results).
- **Totals follow the subject.** A missing part is left out of that subject's maximum: English with 8 internal + 62 external and no practical is graded out of 80, not 100; the overall maximum is the sum of the subjects' own maximums (e.g. 437 / 520). Fully filled results are unchanged (still out of 100 per subject by default). The admin form shows the same live total.
- **CSV:** empty / `-` / `NA` cells in Internal or Practical import as "no marks"; export writes empty cells for them (so export → edit → import keeps them). **External** stays required (empty counts as 0). Template sample now shows subjects without Internal/Practical.
- **Existing results keep their zeros** (nothing is changed automatically). To turn old zeros into "no marks": open the result and clear the box, or export the CSV, empty those cells and import again.
- Admin: the result form's last table header is now labelled for screen readers.
- Database version 6: `result_subjects.internal` and `.practical` accept "no value" (added automatically on first visit; existing numbers untouched). Upgrade is files-only plus that automatic step.
- With nothing changed, public pages are byte-for-byte the same as 1.4.1 apart from whitespace (checked on 14 URLs).

## 1.5.0 – Titles and wording you can control
- **Hide a page's title.** Pages → edit → tick/untick **Show the title on the page**. Off = the big heading at the top of that page is hidden (the page keeps its name in the menu, the browser tab and for search engines; a screen-reader heading stays). On the **Home** page it removes the heading under "Welcome" (the one that read "Home"). If an explicit Welcome heading is typed in Texts & labels it still shows. The coloured title band shrinks to a slim breadcrumb strip. Pages list shows a "title hidden" tag. Default = shown, so nothing changes until you untick it.
- **School name in the header.** Appearance → Header & logo: **School name lines** (Automatic wrap / One line / Only at my line breaks – set separately for desktop, tablet and phone) and **School name in the header (optional)** where you type `<br>` for a line break (e.g. `St. Mary's Cathedral<br>Higher Secondary School`). Empty = the name from Site settings. One-line mode shows "…" instead of running under the menu button. Live preview updates as you type.
- **Texts & labels** (new: Admin → Site → Texts & labels). 86 headings, button names, form labels, empty-state messages and tags that were fixed in the code are now editable: Home page blocks, Events/News/Notices block, News and posts, Photo gallery, Contact page (and the "message sent" notice), Exam results form and marksheet, footer column headings, ticker label, "Home" in the breadcrumb, skip link / menu button (screen readers). Each shows its default, a ↺ reset, and a search box. Empty = default. Only changes are stored. Texts with numbers use placeholders (`{n}`, `{page}`, `{pages}`).
- Existing text settings (welcome eyebrow/heading, photos & videos heading, ticker label) are the same settings as before; they now also appear in Texts & labels and stay in step with Site settings.
- Texts are plain text (tags are removed), length-limited and escaped on output. The footer credit line is not editable.
- With nothing changed, public pages are byte-for-byte the same as 1.4.1 apart from whitespace (checked on 12 URLs).
- Fixed: the Appearance preview flattened typed line breaks while previewing.
- Database version 5: `pages.show_title` (added automatically on first visit, default 1). Upgrade is files-only plus that automatic step.

## 1.4.1 – Installer hardening (VibeScan item 4)
- The installer now **deletes itself** after a successful install (`index.php`, `lorem.php`, `schema.sql`, folder). If the server will not let it, it keeps a deny-all `.htaccess` and the dashboard/System check keep warning until the folder is removed by hand. Not done on PHP's built-in development server, or when `config.php` had to be created by hand.
- An installed site's `/install/` now answers a bare **404** (GET and POST) with `Cache-Control: no-store` – it no longer says "already installed" or links to the admin.
- Docs: INSTALL/DEPLOY updated, first-visitor risk before installing explained.
- Note: this is based on the title of VibeScan item 4 ("System/Installation warning"); the report text was cut off – see `docs/AUDIT.md`.
- No database change (still version 4).

## 1.4.0 – New visual editor (TinyMCE)
- **Fixed: text typed into the page/news editor was hidden.** The old toolbar was `position: sticky` inside a box with `overflow: hidden`, which pushed it 54 px down over the first lines of the writing area (more on phones, where the toolbar wraps to several rows). Whatever sat at the top of the content – including newly typed text – was underneath it.
- **Replaced the home-made editor with TinyMCE 8** (self-hosted in `assets/vendor/tinymce`, no CDN, GPL-2.0-or-later). Real editing canvas, reliable typing/cursor/selection/undo, paste clean-up, tables with row/column tools, find & replace, full-screen mode, source-code view, word count, spell-check.
- **New formatting:** headings (H2–H4), font family and size, text colour and highlight (school colour palette + any colour), alignment (left/centre/right/justify), indent, lists, links (pick a page of the site from a list, open in new tab), images (**Choose from the media library**, alt text, align left/right/centre), tables (with header row), quote, divider, superscript/subscript, clear formatting.
- **Safe by design:** the server's HTML clean-up now also accepts a short allow-list of `style` properties (colour, background, font, size, alignment, indent, float, width…). Anything else – `position`, `z-index`, `url()`, `expression()`, `!important`, comments – is dropped, as before for scripts, frames and `on…` handlers. Existing content is unchanged and loads into the new editor as-is.
- Phone layout: toolbar wraps (no hidden buttons), editor grows with the text; the page keeps the caret clear of the sticky bars while you type.
- If the editor cannot load (blocked script, offline), the plain HTML box stays available so nothing can be lost.
- Public pages: images aligned left/right get a gutter and un-float on phones.
- Added: `docs/DEPENDENCIES.md` entry and bundled licence files for TinyMCE.
- No database change (still version 4).

## 1.3.3 – Scanner findings (VibeScan)
- **Front end:** "Load more" (news) now parses the server's reply in an inert document and strips scripts, frames, `on…` handlers and `javascript:` addresses before adding cards. No `innerHTML` is used any more in `site.js`.
- **Admin:** no `innerHTML` assignments left in `admin.js`. The rich-text editor cleans stored or typed HTML with the same allow-list as the server (the server still cleans again on save). Image preview and picker dialog are built with DOM calls. Unused helper code removed.
- Login brute-force protection was already in place (see AUDIT.md); no change.
- No database change (still version 4).

## 1.3.2 – Appearance review fixes
- **Fixed: desktop values leaking onto phones.** School name size, tagline show/hide, menu text size and menu spacing now apply per screen: Desktop only on desktop, Tablet only on tablets, Mobile only on phones (empty = that screen's own standard value, shown faintly in the box). Other settings still pass down (Desktop → Tablet → Mobile) when the smaller screen is empty.
- **Preview** stays active across links whose address contains "admin", search/contact/results forms and the redirects after them; "load more" keeps working in preview. Admin and download links are left alone.
- **Preview page list** shows every page (was the first 14).
- **Contrast check** now also tests header text against the page colour showing through the slightly see-through header.
- **Unsaved preview draft** expires after 30 minutes.
- Appearance page uses the full width in older browsers too.
- Docs: only empty ("Auto") values are left unstored; a value typed into a Desktop/Tablet/Mobile box is kept even if it equals the standard one.
- No database change (still version 4).

## 1.3.1
- **Welcome photo is now fully square** (photo and the gold block behind it), on desktop and mobile; the Corner roundness setting no longer affects it.
- Header row gets a small vertical padding so a stacked (logo above name) header never touches the edge. Default header height unchanged.
- No database change (still version 4).

## 1.3.0 – Appearance customiser
Inspired by the BungAku Theme's WordPress Customizer, rebuilt for this CMS: **Admin → Appearance** (administrators only), with a live preview beside the controls.
- **Live preview**: your real site in a frame (Desktop / Tablet / Mobile, any page). Changes show instantly; nothing goes live until **Save changes**. Unsaved drafts are never visible to visitors.
- **Header & logo**: show/hide logo, logo position (left / right / above / below the name), logo size, name & tagline alignment and size, tagline show/hide, highlighted word(s) in the school name, header colours, header height, fixed or scrolling header – each size/alignment can be set **separately for desktop, tablet and mobile** (empty = automatic).
- **Menu**: text size, spacing, colours, underline, drop-down panel colours, mobile menu colours, hamburger button size/colours.
- **Colours**: main + accent, page background, text, heading, link and link-hover colours. Five ready **colour sets** (School navy, Heritage maroon, Forest green, Royal blue, Charcoal & gold). A **contrast checker** under text/background pairs warns below 4.5:1.
- **Typography**: body & heading font (built-in Inter/Fraunces or safe system fonts – nothing is downloaded from third parties), body size, line height, heading scale.
- **Layout**: page width, space between sections (compact / normal / spacious), sidebar left/right and width, corner roundness (0–20 px).
- **Top bar, footer, news cards**: top bar show/hide + colours + icon size, social icon colours, footer columns/spacing/colours, news columns, show/hide image, category, date, excerpt, "read more", excerpt length. "Calm mode" switches decorative animation off.
- Every control has a ↺ reset; each section has "Reset this section"; "Reset all" restores the standard look. Empty (Auto) values are not stored, so future design updates still apply to anything you did not change.
- The old **Site settings → Colours** fields moved here (existing colours are kept automatically).
- No custom-CSS box by design: every value is validated (colours, ranges, fixed lists), so a typo cannot break or compromise the site.
- Database: new setting key `appearance` (no schema change, still version 4). Upgrade = upload files; nothing else.
- Test coverage: `docs/AUDIT.md` → "Appearance (1.3.0)".

## 1.2.5
- **Sharper corners** across the whole site and admin: buttons, cards, boards, panels, inputs, tags and tables now use small radii (4–8 px) instead of 12–22 px / pill shapes. Round icon buttons (slider arrows, pause, social, lightbox) became rounded squares to match. Round logo, dots and the video play button stay round.
- Home "Welcome" photo corners softened (leaf shape reduced).
- To tune: `assets/css/site.css`, top `:root` → `--r` (default 6px), `--r-lg` (cards/boards, 8px), `--r-sm` (4px), `--r-leaf` (Welcome photo; 0 since 1.3.1). Admin: `--r` in `assets/css/admin.css`. Set all to `0` for fully square.
- **Bigger mobile menu button**: 53 px square with a 32 px icon and a visible border (was a 46 px button with an 18 px icon).
- Fix: on phones the social icons in the top bar were half hidden under the header; the top bar now shows both rows.
- No database change (still version 4).

## 1.2.4 – Audit release
Full security, PHP 8.4, accessibility, SEO and performance audit. Details: `docs/AUDIT.md`. No database change (still version 4).
- **New: Admin → System check** – one click confirms PHP/extensions, folder permissions, debug off, HTTPS, leftover `install/`, backups, and *live-tests* that `config.php`, `app/`, logs, backups, `docs/` and PHP-in-`uploads/` are really blocked on your hosting.
- Security: `?param[]=x` on public pages no longer causes a server error (also hardened every form field against array input); sanitiser/CRUD ignore non-text values.
- Security: CSP now includes `object-src 'none'`; added `Cross-Origin-Opener-Policy`; HSTS sent automatically when the site is on HTTPS; admin pages and result/marksheet pages are never cached (`no-store`).
- Security: unknown-user and wrong-password logins now take the same time (no account-name probing); sessions expire server-side after 2 hours idle; rate-limit table self-cleans.
- Security: backup file names carry a random suffix; `.htaccess` blocks `config.php`/`cron-backup.php` by file name as a second layer.
- Optional `config.php` keys: `site_url` (fixed public address used in sitemap, canonical links and e-mails – stops Host-header spoofing) and `trusted_proxy` (set `true` only behind Cloudflare/proxy so visitor IPs are read correctly). See `docs/CONFIG.md`.
- Contact form: extra global hourly cap against spam floods; mail "From" uses the site's own domain.
- Uploads: very large images are refused with a clear message instead of exhausting memory.
- Accessibility: header logo link name matches visible text; news card titles use correct heading level; editor toolbar button names include their visible label; 404 number has enough contrast.

## 1.2.3
- **Sign in with User ID or email**: the login box now accepts either. Set a User ID per person in Admin → Users (optional; 3–40 characters, letters/numbers/dot/dash/underscore, not case-sensitive, unique). People without a User ID keep signing in with email.
- Installer: optional "Admin user ID" field.
- Failed-attempt throttling now applies to whichever ID or email was typed.
- Database version 4 (adds `users.username`); upgrades automatically. After upgrading, the existing admin should open Admin → Users → edit their account and set a User ID.

## 1.2.2
- **Media Block** replaces the home-page photo mosaic and the separate video panel: one section with two equal 50% columns — photo carousel on the left, YouTube player on the right — stacking vertically on tablets and phones.
- Photo carousel: latest 8 photos from the Photo gallery, gentle fade + slow zoom, arrows, counter, pause/play, swipe, keyboard arrows; pauses on hover/focus and when off-screen; no autoplay for visitors who prefer reduced motion. Images load one ahead, not all at once.
- Video column: first active video; several videos can be stepped through with arrows (up to 6). Videos still load only on click (youtube-nocookie). Sharper HD poster with automatic fallback.
- If there are only photos or only videos, the block shows that one centred; with neither, it is hidden.
- Heading text editable in Site settings → Home page → "Media block" (default "Photos & Videos"). The "Photo Gallery" page and menu item keep their names.
- No database change (still version 3).

## 1.2.1
- **Social icons**: Facebook, Instagram, YouTube, X (Twitter), WhatsApp, LinkedIn. Fill the links in Site settings → Links & footer; icons then appear in the top bar, footer and Contact page. Empty links are hidden; only http(s) links are accepted.
- **YouTube videos on the home page**: new Admin → YouTube videos. First video plays large, up to four more are listed beside it (swipe row on phones). Videos load only on click (youtube-nocookie), so the page stays fast. Heading editable in Site settings → Home page. Section is hidden while there are no videos.
- **`[youtube LINK]` shortcode**: put it on its own line in any page or post to embed a click-to-load player there.
- Database version 3 (adds table `videos`); upgrades automatically on first page load.
- Installer's sample-content option now also fills placeholder social links (Facebook/Instagram/YouTube home pages) so the icons are visible; replace them in settings.

## 1.2.0
- School emblem integrated: transparent logo (WebP) in header (shrinks on scroll, tilts on hover), footer badge, favicon + touch icon, default share card, marksheet; soft watermark on banner, page headers and footer band (toggle in settings).
- Palette retuned to the logo: navy primary, gold accent, red highlights; navy hero placeholders.
- Fluid visuals: animated wave edge under the banner, liquid section edges, drifting glow/ring and leaf-shaped photo on the welcome block, scroll progress line, staggered entrances, hover micro-interactions. CSS-only, compositor animations, honours reduced motion.
- Installer: Lorem Ipsum sample content for every page, banners, ticker, events, news, notices, photos and contact details (optional tick).
- New settings: motto, emblem watermark toggle.
- Performance: home page about 345 KB uncompressed on first load, CLS under 0.02 in tests.

## 1.1.0
- Main menu redesigned: inline text links, no drop-down arrows, no boxes/fills. Gradient underline draws in on hover/focus with a colour shift; drop-down panel uses the same effect; mobile drawer uses +/− toggles.
- New home section **Events, Campus News & Notices** (3 columns, tabs on phones). Replaces the old "News & Announcements" card strip.
- Posts: new *Event date & time* and *Pin to top* fields; event date shown on the post page.
- Site settings: items per column + category mapping for the section (`home_news_count` retired).
- `/favicon.ico` route; fixes for admin list pages, relative redirects, backup table on mobile.
- Automatic database upgrade (schema v2).

## 1.0.0
- First release.
