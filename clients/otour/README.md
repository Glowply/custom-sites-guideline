# عطور: four perfume store designs on Glowply Library

The owner's four prototypes, each built as it is («متغيرش اي حاجه», REVIEWS.md) as its own library subsite. The client's store wasn't given, so nothing has been imported anywhere.

| Design | Library site | Built |
|---|---|---|
| عَبير — متجر عطور | https://glowplylibrary.com/abeer-perfumes/ (blog 156) | home, shop, product, cart, checkout, account |
| أَثير — عطور فاخرة | https://glowplylibrary.com/atheer-perfumes/ (blog 157) | home, shop, product, cart, checkout, account |
| دار العود — عطور شرقية | https://glowplylibrary.com/dar-aloud/ (blog 158) | home, shop, product, cart, checkout, account |
| سَكينة — عطور المنزل | https://glowplylibrary.com/sakina-home/ (blog 159) | home, shop, product, cart, checkout, account |

## How a site is built

`build/` holds the scripts; they run on the library server from `~/otour-build/` (see the header of each file).

1. `wp site create --slug=<slug> --title=<name>`, then `setup.php` on the new site (it refuses any other site).
2. `gen.php <slug>` turns the prototype (`~/otour-build/<slug>/proto.html`, a copy of `private/0N-*.html`) into the builder's HTML and one stylesheet. Per-site choices (menu and button links, categories, extra products) are in `sites.php`.
3. `build.php`, one step at a time: `media`, `catalog`, `css`, `header`, `footer`, `home`, `cards`, `shop`, `product`, `pages`, `empty`, `fill` (`slugs` and `relink` moved the first build's English category addresses to name-based ones; `backup.php` saves a site's builder data and categories first). Each step records what it made in `~/otour-build/<slug>/record.json` and won't run twice.
4. After a CSS change: `gen.php`, then `css1.php` (imports the stylesheet again).
5. Check against the prototype in headless Chrome at 1440, 390 and 320 (`compare.js` lists the differences element by element).

## What each site holds

- **Header and footer** (templates for the whole site). The footer carries the prototype's own script: the «تمت إضافة … إلى السلة» message after adding to the cart, the favourite heart, and the newsletter thank-you.
- **Home page:** each part of the prototype's page is its own Section, so a merchant can hide it.
- **Shop, category and search results:** one template. The prototype's section heading with the page's own title, then the prototype's product card over that page's products, paged.
  With no products (an empty category, a search with no match) it shows one line, «لا توجد منتجات هنا حاليًا.», from the global block «<name> — لا توجد منتجات», which a merchant can edit.
- **Product page:** one template. Gallery with thumbnails, breadcrumbs, title, price, short description, the buy button, the store's tabs, then «منتجات مشابهة» in the prototype's card.
- **Cart, checkout and account:** WooCommerce's own pages, in a section with the prototype's container and the page title.
- **Sample catalogue** from the prototype: its categories (with photos) and products (prices, sale prices, badges and notes), library only. Badges and notes are custom fields (`_ot_badge`, `_ot_meta`); a card shows them only when the product has one. Every sample product carries `_otour_sample`.
- **The new subsite's own settings:** theme off (as on the other library sites), EGP after the number with no decimals, the four store pages titled in Arabic. Nothing on the main site or on other subsites was changed.

## Where a site differs from its prototype

- **Pages the prototype doesn't have** (shop, product, cart, checkout, account) are built from its own parts: container, section heading, product card, buttons, colours and fonts. *Assumed* (BRIEF.md).
- **Prices read "EGP", not «ج.م».** The store prints the currency; no Glowply setting changes it yet (BUILD-NOTES.md).
- **The cart count** shows the real count and hides at 0; the prototype shows a demo "2".
- **A card's worded button** (أثير's «أضف إلى الحقيبة») keeps the prototype's words on simple products. On products with options it shows the store's «اختر الخيارات», which says what it does there.
- **Category tiles drawn one by one** (أثير's four bento tiles) stay as drawn, each linked to its own category. Adding a category doesn't add a tile.
- **Search and cart** open the builder's search panel and cart drawer; the prototype only draws the icons.
- **Links the prototype leaves as "#"** (help pages, social icons) stay "#"; the menu, buttons and footer shop links go to the shop, a category or a product (`sites.php`).
- **The favourite heart** toggles on the page only: there is no wishlist.
- **دار العود's «صمّم بوكسك»** opens the gift boxes category: there is no box designer. The box is one sample product, «بوكس الهدية», at the section's 1,200 ج.م.
- **«منتجات مشابهة»** on a product page hides when no other product shares its category.
- **سَكينة's room cards** («الصالة», «غرفة النوم» …) open the shop: the store has no rooms. «اختر حسب الغرفة» still jumps to them.
- **Every category holds at least one product** on the library (step `fill`, 2026-12-12). The prototypes sell nothing in عَبير's أطقم الهدايا, أَثير's الزيوت العطرية and سَكينة's معطرات الجو, أجهزة التعطير and البخور المنزلي. «مجموعة الاكتشاف» is also listed in أطقم الهدايا, and the others got one sample product each, from the tile's own photo and words (BRIEF.md). A store import brings none of them.
- **Category addresses come from the category names** (`/product-category/الفوّاحات/`; steps `slugs` and `relink`, 2026-12-12), as they will on a store: the import rewrites the library's addresses to the store's own, and the store's categories are made by name (rule 8). No button links to one product: the import brings no products, so «اطلب المجموعة», «اكتشف العطر» and سَكينة's hero card open the shop.
- **Kept as the prototype draws it:** the footer is wider than a phone screen on أَثير (at 320) and سَكينة (at 390 and 320), so its left edge is cut off; at 320, سَكينة's newsletter button «اشترك» is off the screen entirely. The prototypes do exactly the same (measured element by element).
- **The newsletter form** shows the prototype's thank-you message and sends nothing.
- **Rows called best sellers** show the products marked featured, or the newest: there is no sales data on a template.
- **Photos the prototype shifts inside a card** (`object-position`) are cropped to the card's shape at that point, since a card can't shift each product's photo.
- **Breakpoints:** the prototype's 1100, 900 and 640 px become the builder's 1119, 1023 and 767 px.
- **The blurred header** keeps its look, with the blur on a layer behind it, so the cart drawer can open full height.

## Where a site differs from the Glowply template rules, and why

The owner asked for the prototypes unchanged, so these rules give way (the rest still hold):

- **Colours and fonts are the prototype's own** (its variables, hex values, Alexandria and Cairo, which the builder loads from Google). No `store-*` seed and no scheme classes, so a merchant can't recolour or change fonts through Glowply's setup yet. Seeding each design's palette and type would be the next step for that.
- **Product cards are the prototype's card,** not the native WooCommerce card, on the home page, the shop and related products.
- **The shop parts take the prototype's colours and fonts** through the builder's `--bde-woo-*` variables, set on the store sections and the header, plus a few rules for the gallery, title and notices.
- **What the prototype types itself stays typed:** the top bar, the social circles ("#"), the payments line, the newsletter form, the favourite heart, and the claims listed in BRIEF.md. A merchant must confirm or remove each claim before going live.

## Still to fill in on a client's store

Logo (the name is typed in the prototype's font), contact details, social links, policy pages and links, payment and delivery terms behind the claims, real products and photos.
