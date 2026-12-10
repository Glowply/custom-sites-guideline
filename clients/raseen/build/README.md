# RASEEN (رصين): the library build

Template `raseen`, built 2026-12-10 on its own library site, **https://glowplylibrary.com/raseen/** (blog 155),
from mockup v1 = the owner's file, unchanged (approved: "Approved, build it"). Nothing on the library's other
sites was touched. The network tables were backed up before the site was made:
`~/backups/library-network-pre-raseen-20261210-125232.sql` on the library server.

## What's on the site

| What | Id | Notes |
|---|---|---|
| Header (everywhere) | 35 | Top bar row `store-scheme-inverse` inside a `store-scheme-default` header; SiteLogo 121 (the RASEEN wordmark image, 153px; 112.55px from 1023px down), category menu 122 (Menu element, 4 links, burger from tablet portrait, off-canvas), search 108 (modal, icon toggle, autocomplete off), mini cart 114 (sidebar, `sidebar_position` right, checkout primary, opens on add, continue shopping to the shop, full screen from phone landscape, subtotal hidden, **count shown at 0**: the file's «السلة (0)») |
| Footer (everywhere) | 40 | Services strip (`store-scheme-default` on the band colour) and footer (`store-scheme-inverse`): menus 137 «تسوّق» and 138 «روابط سريعة» (never a burger), newsletter form 139 (email, «اشتراك», stores the submissions) |
| Home page «الرئيسية» (front page) | 46 | Sections 100 hero (default), 101 category band (inverse), 102 «وصل حديثاً» (default), 103 «روح جديدة» (highlight), 104 «الأفضل من رصين» (default). Hero image 106 (attachment 13, eager), feature image 130 (attachment 14) |
| Card blocks | 53, 58 | The file's product card for the two rows (loops 122 and 136 on page 46); tag 102 shows only when the product has one |
| Band block | 49 | One category in the band (terms loop 117) |
| Shop and categories template | 66 | Breadcrumbs, the archive title without «الأرشيف:», WooCommerce's shop loop |
| Product template | 70 | Breadcrumbs, gallery and thumbnails, title, price, excerpt, add to cart, tabs, related products |
| Stylesheet | collection `raseen` | `raseen.css` and `templates/templates.css`, class prefix `glowplylib-` |
| Catalogue | | 4 categories (plus WooCommerce's default one), 8 products, 14 images (hero, feature, logo, 3 category photos, 8 product photos): `site/catalog.php` (below) |

The band's terms loop is in PHP query mode: `product_cat`, top level, not empty, only categories with a photo,
without the default category, the merchant's order, at most 3. The rows: the 4 newest products; the 4 featured,
newest first.

## How it was built

1. `site/catalog.php` (run with `wp eval-file` on the subsite): photos, categories, products, the logo setting.
2. `node make-parts.mjs` → `parts/*.html`: the file's markup with the library prefix, real links, slots for the
   logo, menus and form, and loops for the band and the rows. The differences are listed at the top of the script.
3. `raseen.css`: the file's CSS, rule for rule, on the seeded tokens (header comment lists the differences).
   Imported with `insert-stylesheet` (`css_prefix: "glowplylib-"`).
4. Header, footer and home: `header-edit.mjs`, `footer-edit.mjs`, `home-build.mjs`, `home-edit.mjs`; the
   templates: `templates/make-templates.mjs`. Then three passes after looking at the result: `fix-1.mjs`,
   `fix-2.mjs`, `fix-3.mjs` (each says what it fixed). `lib.mjs` runs the abilities over SSH (set `LIBRARY_SSH=<user@host>` first) and keeps the ids
   in `made.json`, so a step that ran is skipped. `tree.mjs <post id>` prints a post's elements.

## Checked (2026-12-10)

Headless Chrome, logged out, 1440, 390 and 320 (`shots/library-*.png`, not committed):

- **Home against the file's own shots** (`../mockups/home-v1-*.png`): the same at every width. Page height 3268
  against 3271 at 1440, 4368 against 4377 at 390.
- Home, shop and a product page: no sideways scroll, no broken image.
- Alexandria loads with every weight (variable font); the headings use 600, the hero 700, «روح جديدة» 800.
- The search opens as a pop-up; the cart opens from the left on Arabic pages, «لا توجد منتجات في سلة المشتريات».
- The «جديد» and «خصم 15%» tags show only on the products that have them.

Where it differs from the file, and why:

- **Prices say «EGP», not «ج.م».** WooCommerce's symbol; no Glowply setting changes it yet (BUILD-NOTES).
- **The card's button says «إضافة إلى السلة», not «أضف للسلة».** WooCommerce's own text for the button; changing it
  needs code on the store.
- **The heart on the cards does nothing.** Glowply stores have no wishlist (override 4).

Not checked: a full order (add to cart, checkout), the form's sent message, English at `/en/`.

## Import into the client's store: not done

The prompt gave no store address and no way into it (`Import: <how a library template gets into a store, and
who can run it>` was left blank), so the import stops here. It needs the store's address and SSH (or the
owner's import route). When it comes, as for El Barry: count products, orders and media before, stage the
import switched off, count again, and switch on only with the owner's OK.
