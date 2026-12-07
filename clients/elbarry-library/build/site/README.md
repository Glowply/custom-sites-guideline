# مكتبة البري: its own library site

The owner looks for a client template as its own library subsite, like 7s-digital-book, rona and the
others (OWNER-NOTES, 2026-12-07). The first build went onto a page of the library's main site
(blog 1, page 361), where it couldn't be found. This folder moved it to
**https://glowplylibrary.com/elbarry-library/** (site 154) and added the client's books and categories.

## Status (2026-12-07): live on the library

- Site 154 was created by this session with the owner's OK («Allow you to create it»).
- Home page, header, footer, the two categories, the four books, the shop/category page and the book
  page all render logged out, with no sideways scroll and no broken image, at 1440, 390 and 320.
  Every link stays on the site.
- The main site's page 361 is now a draft (see "The main site" below).

## What's on site 154

| Id | What |
|---|---|
| Page 17 | «الرئيسية», the front page (from main-site page 361) |
| Header 15, footer 16 | Everywhere on the site, like the other templates. The category bar and the footer's category column are Menu elements (rule 7) |
| Global Blocks 10–14 | The items the remaining category loops repeat (10 and 11 are no longer used: the header and footer loops became menus) |
| Templates 33, 36 | «مكتبة البري — المتجر وكل الأقسام» (all product archives) and «مكتبة البري — صفحة الكتاب» (product) |
| Media 9 | The hero drawing |
| Media 18, 19 | The category drawings, as category images |
| Media 21–27 | The book covers, from the store |
| Media 28 | The client's logo, set in Glowply's site settings (width 76) |
| Categories 16, 17 | أدب مترجم (3 books, order 0), علم نفس (1 book, order 1) |
| Products 20, 22, 24, 26 | The store's books (store ids 298, 316, 318, 321), oldest first |
| Selectors, Variables | As on the main site, plus `glowplylib-hdr-menu`, `-ftr-menu`, `-mnu-home`, `-mnu-all` (menus.css) and the template classes (templates/templates.css) |

Site settings that differ from a new site, matching the other templates:

- theme `breakdance-zero` (already active);
- `breakdance_is_theme_disabled` true;
- EGP, currency after the number with a space, 0 decimals;
- the WooCommerce pages titled المتجر، السلة، إتمام الطلب، حسابي.

## The steps, in the order they ran

| Script | What it did |
|---|---|
| `export-main.php` (read-only) | Dumped posts 361, 363, 365, 367, 371, 378, 383, 389, the design options and the hero drawing from the main site → `main.json` (off git) |
| `wp site create --slug=elbarry-library --title="مكتبة البري"`, then the settings above | The site |
| `make-site.php` | Hero, global settings, Variables, selectors and seed options; blocks, header, footer and home page, with block ids and the hero remapped |
| `node make-catalog.mjs catalog.json`, `catalog.php` | The store's books and categories (from its public Store API, read-only; `catalog.json` off git) |
| `menus.css` (insert-stylesheet), `menus.php` | Site-relative links («/shop/») made absolute: on a subsite they led to the main site. Header and footer category lists rebuilt as Menu elements |
| `clean-globals.php` | Removed the main site's own button and palette settings that came along with the global settings (see BUILD-NOTES) |
| `logo.php` | The client's logo in the site settings |
| `templates/make-templates.mjs` | The shop/category and book-page templates |

Each PHP script refuses to run on the main site or twice. Each keeps what it made, or the value before,
in an option: `glowply_elbarry_site`, `glowply_elbarry_catalog`, `glowply_elbarry_menus` (the header,
footer and home trees before), and `glowply_elbarry_globals_before`.

## Choices (assumed, for the owner's OK)

- **The menus never collapse into a drawer.** Rule 7 mentions a burger on phones, but the template rules
  say not to imitate a mobile menu drawer, and the approved mockup scrolls the bar sideways. So the
  menu's phone setting is "never" and the bar scrolls, as before.
- **The menus are typed links now.** A category the merchant adds later shows up in the hero panel and
  the categories box (still loops), but goes into the menus by hand, like any menu.
- **The shop and book pages** follow the 7S and Huda templates. They weren't in the approved mockup,
  and without them the category links led to empty pages.

## Still open

- **Phones:** at 390 the cart button in the home page's book rows wraps onto two lines, because the
  slider shows two 130px cards. It fits at 1440, and on the shop and book pages.
- **The category page title** reads «التصنيف: أدب مترجم»: WooCommerce's archive title, the same
  on 7S.
- **Fixed 2026-12-07: the shipping note on the book page.** A store with shipping rates gets Glowply's
  «الشحن: …» note inside the price row, where it sat between the two prices. `templates/templates.css` now
  has `.glowplylib-pdp-price .glowply-ship-pnote` (order 2, full width), added here with
  insert-stylesheet and copied to the store (`../../import/price-note.php`).
- **The header nests the menu's `<nav>` in the bar's own `<nav>`** (two navigation landmarks for one
  menu). Small; the bar's container could become a `<div>`.

## The main site

- Page 361 is now a draft. The subsite owns `/elbarry-library/`, so the page couldn't be reached anyway.
- Header 363, footer 365 and blocks 367–389 still exist, but show nowhere: their conditions name page
  361 only.
- The main site's selectors, Variables and seed options from this build are still there. The backup
  from before seeding is `~/backups/elbarry-library-preseed-20261207-151239`.
- Removing any of this is for the owner to decide.

## The store import

Done staged on 2026-12-07 from this site's ids: `../../import/README.md`. The books, categories and logo
stayed on the library (the store has its own), and so did the hero drawing (media 9): the store's media
couldn't be touched, so its URL still points here. **Don't delete media 9 or this site** while the store
uses the design.
