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
newest first, and on a store with no featured product yet its 4 best sellers (loop 136 in PHP mode, `fix-4.mjs`),
so neither row is ever empty on a store that has products.

## How it was built

1. `site/catalog.php` (run with `wp eval-file` on the subsite): photos, categories, products, the logo setting.
2. `node make-parts.mjs` → `parts/*.html`: the file's markup with the library prefix, real links, slots for the
   logo, menus and form, and loops for the band and the rows. The differences are listed at the top of the script.
3. `raseen.css`: the file's CSS, rule for rule, on the seeded tokens (header comment lists the differences).
   Imported with `insert-stylesheet` (`css_prefix: "glowplylib-"`).
4. Header, footer and home: `header-edit.mjs`, `footer-edit.mjs`, `home-build.mjs`, `home-edit.mjs`; the
   templates: `templates/make-templates.mjs`. Then four passes after looking at the result: `fix-1.mjs` to
   `fix-4.mjs` (each says what it fixed). `lib.mjs` runs the abilities over SSH (set `LIBRARY_SSH=<user@host>` first) and keeps the ids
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

## Checked again (2026-12-12), after «المنتجات كل ما ادوس عليها مش شغاله»

The owner found that clicking a product opened a page with no product. **The cause:** the RASEEN site was in
WooCommerce's "coming soon" mode (`woocommerce_coming_soon = yes`, the default on a new store), so every shop,
category and product page showed «أشياء رائعة تلوح في الأفق… متجرنا قيد العمل» to anyone not logged in as an
admin. It went unnoticed on 2026-12-10, when the pages still showed; something switched it on after. Set to `no`,
as on the other 39 library sites. It's the library site's own setting: an import doesn't carry it.

`click-test.mjs` now clicks through the site like a visitor (headless Chrome, logged out, real mouse clicks).
On 1440, 390 and 320 (`shots/click-*.txt`, not committed):

- **Every link** on the home page (header, footer, cards, band, buttons), the shop, a category, a product and
  the account page is clicked; the page it opens must not be a 404 or "coming soon", must carry the design and
  must have what it is for (a product page its add-to-cart button, a category its products…).
- **Every button:** add to cart from a card (the mini cart opens, the count goes to 1); the mini cart's close,
  «إتمام الطلب» to the checkout form; on a product page + and «إضافة إلى السلة» (adds 2), the photo opens the
  full-screen viewer, «مراجعات» opens the review form; the cart page's + and remove; sorting by price; the search
  icon and the «بحث» label, a search for «قميص»; the newsletter refuses an empty email and accepts a real one;
  on phones the burger opens the menu.
- Visible English on home, shop, product, cart and account: none, apart from RASEEN and EGP.

Fixed on the way:

- The product page's reviews showed Breakdance's «Write a review» button, in English: the tabs now show
  WooCommerce's own form inline, in Arabic (tabs 111, `content.form.open_in_modal: false`, `fix-4.mjs`).
- The library's cart page (WooCommerce's block cart, page 5) had three English lines saved in it from when
  WooCommerce made it: «Your cart is currently empty!», «New in store», «You may be interested in…». Now Arabic.
  A merchant who picks the template from the library gets this page, so it matters on stores too.

Still not done, on purpose:

- **No order can be placed on the library:** the checkout says «لا يوجد طرق دفع», as on every library site
  (none has a payment method switched on). On a store, its own payment methods show there.
- **The heart on the cards does nothing** (no wishlist on Glowply stores). Waiting for the owner.

Not checked: English at `/en/`.

## Checked against template-guideline (2026-12-12)

The owner asked to follow https://github.com/Glowply/template-guideline (its local copy, ahead of GitHub). What a
merchant's pick from the Template Library needs, and what was changed for it:

| Guideline check | Before | Now |
|---|---|---|
| Design library export on (BUILD-PROMPT step 4) | off: the three export calls broke | on, RASEEN only: settings 5,860 B, selectors 75,811 B |
| Export lists home, cart, checkout, my-account (SHIP-NOW rule 9) | home only | `[46, 5, 6, 7]`: builder pages, `fix-5.mjs` |
| Category nav from the store's categories (BASE-KIT) | 4 typed links, header and footer | terms loops: top level, with products, store's order, default excluded; header 4, footer 6 (`fix-6.mjs`) |
| Every product row and band has an empty state | none | «وصل حديثاً», «الأفضل من رصين», the band (`fix-7.mjs`, `check-empty.mjs`) |
| Block references survive the import | n/a | every new block is referenced from a page, header or footer, never from another block (the importer brings blocks first, then maps their ids into headers, footers and pages) |
| No "coming soon" on library sites (OWNER-RULES 5) | on (fixed earlier today) | off |
| Real-store check on donotremovetest (OWNER-RULES 7) | | **not run**: that store has 2 products from another test (GLO-268), and the check refuses after it has already imported. Its read-only page check ran on the library instead (`shots/guideline-shoot/`): 5 pages × 1440 and 390, no overflow, nothing cut off, no broken image, no empty box, English only «RASEEN» |
| Feed entry and thumbnail (OWNER-RULES 2) | | not added: the first prompt said to change no settings on the shared library |

- **Pages:** cart 5, checkout 6, my-account 7 each hold a Section (`store-scheme-default`) with the shop's title
  wrapper (`glowplylib-wrap glowplylib-sec glowplylib-woo-page`) and the WooCommerce element. The old content is
  backed up (on the server, `~/raseen-site/backup-woo-pages-*.json`, and in `shots/`).
- **Menus:** header 35 has MenuCustomArea 127 (loop 128, item block 118, empty block
  114 «المتجر»); footer 40 has area 148 (loop 149, item block 125). Menu 138 (روابط سريعة) is unchanged. In the phone
  menu the rows match the old MenuLinks (x 0, width 390, 57px tall, 20px padding, the top border).
- **Empty states** on home 46: loop 122 → block 131, loop 136 → block 137, band 117 → block 143. Visitors and the
  owner (administrator or shop manager) see different parts; what visitors see was checked logged out, the
  owner's part was not (it needs a signed-in browser).
- **Click test after these changes** (logged out, `shots/click-*.txt`): 1440 67 ok, 390 61 ok, 320 61 ok. The only
  failure at every width is the heart on the cards (no wishlist). One earlier 1440 run lost the checkout page while
  it was still loading; the reruns passed.

## Import into the client's store: not done

The prompt gave no store address and no way into it (`Import: <how a library template gets into a store, and
who can run it>` was left blank), so the import stops here. It needs the store's address and SSH (or the
owner's import route). When it comes, as for El Barry: count products, orders and media before, stage the
import switched off, count again, and switch on only with the owner's OK.

What the import has to do so that everything keeps working on the store:

1. **Links:** every link in the design is the library's full address (`https://glowplylibrary.com/raseen/…`):
   rewrite it to the store's (BUILD-NOTES, "Moving a library build onto a client's store").
2. **Category links:** nothing to do. The header and the footer's «تسوّق» list the store's own top-level
   categories (fix-6); a store with none shows «المتجر».
3. **The category band** shows the store's top-level categories that have a photo (at most 3). With none, it
   hides for visitors and tells the owner to add category photos (fix-7). Tell the client too.
4. **"Coming soon" on the store:** if `woocommerce_coming_soon` is `yes` there, visitors see no product at
   all. It's the store's own setting: don't change it, tell the owner.
5. **After the switch-on,** run `node click-test.mjs <store address> --width=1440 --no-submit` (and 390, 320),
   logged out. It clicks every link and button, flags a 404, a "coming soon" page, an empty row or band, and
   leaves nothing behind: it empties the cart it fills and, with `--no-submit`, sends no form.
