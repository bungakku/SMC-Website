# Changelog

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
