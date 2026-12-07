# مكتبة البري: importing the library build into the client's store

The design is built on the library at https://glowplylibrary.com/elbarry-library/ (site 154,
`../build/site/README.md`). This folder moves it onto the client's store,
https://elbarry-library.myglowply.com/, staged first: everything imported switched off, so visitors
see the store exactly as before. Switching on waits for the owner's OK.

The prompt's rules for the store:

- do the import and nothing else;
- never delete, edit or add products, categories, orders, customers or media;
- change no settings;
- count products, orders and media before and after;
- stop before anything that would change what visitors see.

SSH was given in chat on 2026-12-07; the login is in `../private/` (not in git).

## Status (2026-12-07): staged, not switched on

## What the store had (read-only checks, 2026-12-07)

- WordPress 7.1.5, glowply-builder 3.0.1.2 (Breakdance), glowply-builder-patch 1.8.2, WooCommerce 10.7.0.
  A single site.
- The «سوق · كتب» template (souq-books):
  - header 308, footer 309;
  - shop 306, product 307;
  - six Souq Global Blocks (300–305);
  - home page 310, the front page.
- `GLOWPLY_ALLOW_AGENTS` not set. It wasn't needed and stays unset: the scripts run under
  `wp eval-file` with Breakdance's own helpers.
- 108 class selectors, all `souq-*`; no Variables.
- No page uses a `--store-*` token or a `store-scheme-*` / `store-gallery` class, so nothing of the
  build's clashes with Souq.
- The store's categories أدب مترجم (73) and علم نفس (74) have the same slugs as the library's, so the
  menu links only needed the address changed.

## Before and after

Counted with `counts.php`. It also takes an md5 of every one of the store's 520 options (all but
transients), so the before/after diff shows any setting that changed.

| | Before (16:24 UTC) | After (16:31 UTC) |
|---|---|---|
| Products | 4 published (+2 empty auto-drafts) | 4 published (+2 empty auto-drafts) |
| Orders | 0 (HPOS) | 0 |
| Media files | 7 in the media library (43 files on disk with their sizes) | 7 (43) |
| Categories | 3 (with Uncategorized) | 3 |
| Customers | 0 | 0 |
| Options (settings) | 520 | 520, none changed |
| Breakdance posts | 6 pages, 9 templates, 1 header, 1 footer, 6 blocks | 7 pages, 11 templates, 2 headers, 2 footers, 9 blocks |

Breakdance's CSS cache under `uploads/breakdance/` went from 60 to 76 files: the new posts' CSS. It's
cache, not media.

The live pages, fetched logged out before and after and compared line by line (nonces aside):

- home, shop, the أدب مترجم category and the cart are identical;
- the book page differs only in the order of its related books, which WooCommerce shuffles on every
  load;
- `global-settings.css` and `selectors.css` are byte-identical.

## The steps

| Step | Script | Visitors see a change? | Done (UTC) |
|---|---|---|---|
| Read-only checks and counts | `counts.php` | No | 16:24 |
| Backup | `wp db export`, wp-config copy, the design options → `~/backups/elbarry-pre-import-20261207-162754` | No | 16:27 |
| Export from the library | `export-library.php` (read-only) → `libelbarry.json`, off git, copied to `~/elbarry-import/` | No | 16:25 |
| Staged import | `import-staged.php` | No | 16:29 |
| Variables and classes taken back out | `unstage-design-lists.php` | No (it undid a change in what pages load) | 16:31 |
| Switch on | `switch-on.php`: needs the owner's OK. Not run | **Yes** | — |
| Undo the switch-on | `switch-off.php`. Not run | Yes, back to Souq | — |

The first run of `import-staged.php` also added the build's 52 Variables and 89 class selectors next to
Souq's, as 7S did. Nothing looked different, but every page then loaded more:

- the build's two Google fonts (Baloo Bhaijaan 2, Tajawal), added to the store's font request;
- a new `variables.css`;
- a `selectors.css` twice its size (25.8 → 49.8 KB).

Since the rule was to change no settings, `unstage-design-lists.php` put the four Breakdance lists back
exactly as the backup holds them, and the Variables and classes moved to `switch-on.php`.
`import-staged.php` here is the corrected version; the record says what ran.

## What the staged import made

The record is a file, `~/elbarry-import/record.json`, not an option, so the store's settings stay
identical.

| Library (site 154) | Store | What |
|---|---|---|
| 12 | 324 | Global Block «مكتبة البري: قسم في الهيرو» |
| 13 | 325 | Global Block «مكتبة البري: بانر قسم» |
| 14 | 326 | Global Block «مكتبة البري: قسم في صندوق التصنيفات» |
| 15 | 327 | Header, everywhere, **off** |
| 16 | 328 | Footer, everywhere, **off** |
| 33 | 329 | Shop and all categories, **off** |
| 36 | 330 | Book page, **off** |
| 17 | 331 | Home page «الرئيسية — مكتبة البري», **draft**, slug `elbarry-home`, using blocks 324–326 |

Links were rewritten from the library's address to the store's. The header and footer logo reads the
store's own logo setting.

**The hero drawing stays on the library** (assumed). Its URLs point at
`glowplylibrary.com/elbarry-library/wp-content/uploads/…`: adding it to the store's media was ruled
out. Breakdance builds the image from the URLs saved in the page, so it works as it is. If the owner
allows one media file, copy it in at switch-on and remap the URLs, as 7S's `import-staged.php` does.

## Switching on (the owner's decision)

`switch-on.php` saves every old value in the record first, then:

- adds the Variables and classes;
- sets the library build's global settings, Glowply colour file and scheme CSS;
- names El Barry in `glowply_onboarding_template`;
- switches the El Barry templates on and Souq's 306–309 off;
- publishes page 331 and makes it the front page.

`switch-off.php` puts everything back. Both follow 7S's scripts, which ran on a store, but these two
have not run yet.

Questions for the owner that come with switch-on:

- **Settings:** switch-on changes design settings (global settings, colours, front page). The prompt
  said to change no settings, so it needs the owner's word.
- **Prices** show «150,00 EGP» (2 decimals, the store's setting). The library shows 0 decimals. Whole
  pounds would be a store setting: the client's or the owner's call.
- **Category images:** the store's two categories have none, so the banners show the name and the
  doodle only. The library's drawings could be given to them, but that's editing categories and adding
  media.
