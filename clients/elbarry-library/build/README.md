# مكتبة البري: the library build (template `elbarry-library`)

Mockup v2 was approved on 2026-12-07 ("Approved, build it"). This folder records how it was built on
glowplylibrary.com, and where the import stands.

- **Live on the library:** https://glowplylibrary.com/elbarry-library/, its own library site (site 154,
  like the other templates), with the store's 4 books and 2 categories, a shop/category page and a
  book page. How it got there, and its ids: `site/README.md`.
- **First built on:** the library's main site (blog 1). It held no other design or seeds (checked
  2026-12-07, before seeding). Nothing that was already there was edited, switched off or deleted, and
  no site setting was changed. That first build's page (361) is now a draft.
- **Not yet on the client's store:** see "Import" below.

## The first build, on the main site

These ids are on the main site (blog 1). The design was then copied to site 154 with new ids
(`site/README.md`); the element ids inside each post stayed the same.

| Id | What |
|---|---|
| Page 361 | «الرئيسية — مكتبة البري», published, slug `elbarry-library`. Six root Sections (100–105), each `store-scheme-default` with its padding and width reset |
| Header 363 | «مكتبة البري — الهيدر». Conditions: page 361 only, so no other library page changes |
| Footer 365 | «مكتبة البري — الفوتر». Conditions: page 361 only |
| Global Blocks 367, 371, 378, 383, 389 | The one item each terms loop repeats: header bar, footer, hero panel, category banner, categories box |
| Media 360 | The hero drawing, `elbarry-hero-books-cart.png` (660×396, transparent), rendered from `../content/art/hero-books-cart.svg` |
| Selectors | 67 `glowplylib-*` classes (collection `elbarry-library`), plus 3 empty ones html-to-page made for classes with no rules (`glowplylib-hdr-nav`, `-ftr-side`, `-rail`) |
| Seeds | 52 `store-*` Variables (30 colour including the 4 extras, 18 type, 4 layout) and the 5 scheme selectors. `glowply/template-seed-status`: ok. The options as they were before seeding are backed up on the server in `~/backups/elbarry-library-preseed-20261207-151239` |

Element ids worth knowing:

- **Header 363:** SiteLogo 123 (in slot 100), search 101 (modal, icon toggle, autocomplete off), mini cart 104
  (sidebar, `sidebar_position` right, checkout as the primary button, opens on add, continue shopping to
  the shop, count hidden when empty, subtotal hidden, full screen from phone landscape), category loop 116.
- **Footer 365:** SiteLogo 122 (in slot 113), category loop 103, social slot 116 (empty: see below).
- **Page 361:** hero image 116 (attachment 360, eager, decorative), newest row 133 and sale row 144
  (Products List, 12 products, newest first, slider 6/5/4/3/2 per view, 22px gap (14px on small
  phones), no pagination, arrows on), category loops 122 (hero panel), 139 (banners) and 168 (box).
- **Every category loop** uses the PHP term query: `product_cat`, top level, no empty categories, without
  the default category (`get_option('default_product_cat')`), the merchant's order (`menu_order`), at most 8.
- **The banner's category image** (block 383, element 102) shows only when the category has one (display
  condition "dynamic data is not empty"), so there is no grey placeholder tile.

## How it was built

1. `node make-css.mjs` → `elbarry.css`: the approved mockup's CSS (`../mockups/build/home-sections.html`),
   with every class prefixed `glowplylib-` and a few rules patched for the build (listed in the script).
   Imported with `insert-stylesheet`.
2. `node make-parts.mjs` → `parts/*.html`: the header, the six sections and the footer, as html-to-page
   markup with the loops and `bd-woo` markers. The differences from the mockup's markup are listed at the
   top of the script.
3. Both files pass `check-type.mjs --lint` (0 fail, 0 warn), and the CSS has no colour literal.
4. html-to-page into header 363, footer 365 and each Section of page 361 (no warnings). Then edit-post
   for SiteLogo, search, mini cart, the products rows, the loop queries and the hero image, and
   set-element-conditions for the category image.

Large calls (the stylesheet, the markup) went through `tools/ssh-ability.sh` with params files written by
node, the same abilities the MCP tools call.

## Checked (2026-12-07)

- `preview-post`: each Section prints its scheme class; the hero image has no `loading="lazy"`.
- Headless Chrome, logged out, 1440, 390 and 320, with `dir="rtl" lang="ar"` forced (the library's
  main site is English-default): `shots/library-rtl-*.png` (not committed: `shots/` is git-ignored). No sideways scroll, no broken image. The
  header stays at the top while scrolling.
- The first pass showed every section shrunk to its content, and the header bar's category loop
  stretched across the bar. Both are fixed in `make-css.mjs` and noted in BUILD-NOTES.md.
- Text in English on the library page:
  - «No products found.» The library has no products, so both rows are empty. On the store, the rows
    have the client's books and WooCommerce's Arabic strings.
  - «Copy to clipboard»: invisible copy buttons the library adds to every Section. It isn't part of
    the design and isn't imported.
- Not checked: the cart drawer and search overlay opened, English at `/en/`, and the shop, product,
  cart and checkout pages (this template ships only the home page, header and footer).

## Import into the client's store: not done

The prompt gave no way into the client's store. Its Import line, «how a library template gets into a
store, and who can run it», was left blank, and there was no SSH or login. So the import stopped
there: "can't get in". Nothing was written to the store.

What the store holds today, read from its public API without logging in (2026-12-07):

| | Count |
|---|---|
| Products (published) | 4 |
| Product categories | 2: أدب مترجم (3 books), علم نفس (1 book). Neither has an image |
| Media files (public media list) | 7 |
| Orders | can't be read without logging in (the API answers 401) |

The store's home page today, logged out: `shots/store-now-1440.png`, `-390.png`, `-320.png` (the
imported «سوق» template, unchanged; not committed).

Once there is a way in, the 7S route (`../../7s-digital-book/import/README.md`) applies, with two
differences:

- Export from site 154 with `--url=https://glowplylibrary.com/elbarry-library/`, using its ids
  (`site/README.md`, "The store import, from here").
- The two templates there (shop/category and book page) go across as well, switched off like the
  header and footer.

The steps:

1. Back up the store.
2. Count products, orders and media.
3. Import staged: the header, footer and two templates switched off, the home page as a draft, the
   Global Blocks, the hero image (remap id 9 and its URLs), and the selectors and Variables. Visitors
   see no change. The books, categories and logo stay on the library: the store has its own.
4. Count again.

Switching on comes after that, with the owner's OK, because it changes what visitors see. The store
uses `souq-*` classes, which don't clash with `glowplylib-*`.
