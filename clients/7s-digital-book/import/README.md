# 7S Digital Book: importing the library build into the client's store

The design was built and approved on the library (glowplylibrary.com/7s-digital-book/, mockup v4,
2026-11-30; see OWNER-NOTES.md). This folder moves it onto the client's store,
7s-digital-book.myglowply.com, staged first (the Rona note in OWNER-NOTES.md): imported with
everything switched off, then switched on with the owner's OK.

## What the client's store had (2026-12-01)

- The «سوق · كتب» (souq-books) template: header 314, footer 315, shop 312, product 313, six Souq
  Global Blocks, home page 316.
- The merchant's 5 books, all in «Uncategorized», and two empty categories of theirs, «7s» and
  «7s Digital Book». None of these are touched (rule 6).
- The merchant's own logo in Glowply's site settings. The 7S header shows the store logo setting, so
  it stays.
- WooCommerce shows prices with 2 decimals (the library build uses 0).

## The steps

| Step | Script | Visitors see a change? | Done |
|---|---|---|---|
| Backup | `wp db export ~/backups/pre-7s-import-<stamp>.sql`, wp-config copy, the design options | No | 2026-12-01 12:31 |
| Export from the library | `export-library.php` (read-only) → `lib7s.json`, kept off git | No | 2026-12-01 |
| Staged import | `import-staged.php` | No | 2026-12-01 12:35 |
| Switch on | `switch-on.php` | **Yes** | waiting for the owner |
| Undo the switch-on | `switch-off.php` | Yes, back to Souq | — |

`GLOWPLY_ALLOW_AGENTS` was not needed: the scripts run under WP-CLI (`wp eval-file`) and call
Breakdance's own helpers (`set_meta`, `set_global_option`, `generateCacheForPost`), not abilities.

## What the staged import made (record: option `glowply_7s_import`)

| Library id | Store id | What |
|---|---|---|
| 121 | 343 | Global Block «7S — كارت القسم» (the category card the home page repeats) |
| 27 | 344 | Header (off) |
| 44 | 345 | Footer (off) |
| 59 | 346 | Shop and all categories (off) |
| 62 | 347 | Product page (off) |
| 65 | 348 | 404 (off) |
| 47 | 349 | Home page «الرئيسية — 7S», draft, slug `7s-home` |
| 74 | 342 | Hero photo `sv-hero-books.jpg` |

Plus the 49 `store-*` Variables and 111 class selectors, added next to Souq's (no shared names; the
Souq design uses none of them). Links were rewritten from the library address to the store's, the
hero photo's id and sizes to the store's copy, and the block id in the home page's category loop.

## Open before switch-on

- **Categories.** The header links to «كتب الإنجليزي» and «كتب البيزنس», and the home page's
  categories section lists the store's categories (empty ones and «Uncategorized» hidden). The store
  has neither category, so today the links would 404 and the section would be empty. Rule 8 says
  create them with the design (with the library's photos, cut from the client's own covers, and the
  books in them: 4 English, 1 business); the 2026-11-30 note said the earlier prompt's "never add
  categories" won for this import. Ask the owner.
- **Prices with 0 decimals**, as on the library (`woocommerce_price_num_decimals`)? A display
  setting, but it is the store's, so ask.
