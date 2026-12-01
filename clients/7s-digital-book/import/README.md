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
| Categories + whole pounds | `categories.php` (the owner's OK) | Yes | 2026-12-01 |
| Switch on | `switch-on.php` (the owner's OK) | **Yes** | 2026-12-01 |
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

## The owner's answers (2026-12-01)

- **Switch on now.** Done: the 7S templates are on, Souq's 312–315 are off (not deleted), home page 349 is the front page.
- **Categories: create both and move the books.** «كتب الإنجليزي» (77) and «كتب البيزنس» (78), with the library's photos (attachments 350, 351), English first; the 4 English books and the business book moved there from «Uncategorized». Each book's old categories are in the record (`glowply_7s_import['categories']`). The merchant's «7s» and «7s Digital Book» are untouched.
- **Whole pounds.** `woocommerce_price_num_decimals` 0 (was 2, in the record).

## The client's WhatsApp material (2026-12-01, `content-2026-12-01.php`)

- «50 Rules & 500 Examples» (product 353, photo 352) in «كتب الإنجليزي», 499 before, sale 299 (the owner's price), published 2026-12-01.
- 300Sentences (332) got the client's description (it had none).
- Logo: the gold 7S mark cut out of the client's logo (`../content/7s-logo-mark.png`, attachment 354), width 44. Was the full logo plate (295) at 80.
- WhatsApp number, Facebook and Instagram in Glowply's site settings (from `private/contact.json`, not committed); Social Icons element added to the 7S footer (345).
- Old values: `glowply_7s_import['content_2026_12_01']`. The run stopped at its footer check (it compared Arabic against escaped JSON, now fixed); a one-off finished the footer and wrote the record, with the settings' old values rebuilt from what was read before the run.

## Checked after switch-on

Logged out at 1440, 390 and 320 (home, shop, a category, a product; shots in `shots/`, not committed): the same design as the library, nothing cut off, both category links answer 200.

- **The product page shows «الشحن: 90 EGP»** on a digital book. That comes from the store's own shipping settings, not the design; shipping is the client's (ABILITIES.md, "Never" 5), so it's a question for the owner.
