# عطور: four perfume store designs on Glowply Library

The owner's four prototypes, each its own library subsite. They were first built exactly as drawn (2026-12-10). Then they were rebuilt to the template guideline (2026-12-12, owner: «امشي علي الجايد لاين دي», full rebuild), so a store can import them and recolour them in Store Setup. The client's store wasn't given, so nothing has been imported into a store.

| Design | Library site | Class prefix | In the template picker |
|---|---|---|---|
| عَبير — متجر عطور | https://glowplylibrary.com/abeer-perfumes/ (blog 156) | `abr-` | «عَبير · عطور», inactive |
| أَثير — عطور فاخرة | https://glowplylibrary.com/atheer-perfumes/ (blog 157) | `ath-` | «أَثير · عطور فاخرة», inactive |
| دار العود — عطور شرقية | https://glowplylibrary.com/dar-aloud/ (blog 158) | `dar-` | «دار العود · عود وبخور», inactive |
| سَكينة — عطور المنزل | https://glowplylibrary.com/sakina-home/ (blog 159) | `skn-` | «سَكينة · عطور البيت», inactive |

Each entry stays inactive until the owner signs off (template-guideline OWNER-RULES 6). Its thumbnail is the home page, full length at 1440, on the library's main site.

## How a site is built (the guideline rebuild)

Everything is in `build/guideline/` and `template/<slug>/`. The PHP runs on the library server from `~/otour-build/`.

1. **Colours, type and layout:** `template/<slug>/colors.json`, `type.json`, `layout.json`. They're checked with template-guideline's own colour and type engines, which also write the seeds (`seed.json`, `type-seed.json`). `tools/gtool.sh` runs the engines in headless Chrome.
2. **Parts:** `kit/kit.sh <slug>` writes the header, footer, each home section, the shop, product and page parts, and the stylesheet. They come from:
   - the shared parts (`kit/parts.sh`, `kit/base.css`);
   - the site's own file (`kit/site-<slug>.sh`: its sections and their CSS).
   Every part passes the guideline's HTML and CSS lint with no errors or warnings.
3. **Build:** `tpl.php` runs one step at a time, on that site only:
   - `backup`, `seed` (colour, type and layout seeds; status checked after);
   - `css`, `header`, `footer`, `home`, `conds`, `shop`, `product`, `pages`;
   - `grids` (the shop and related-product rows: 4 / 3 / 2 per row, like the home rows; WooCommerce's default is 1 on phones);
   - `library` (the design-library switches stores need), `clean` (the first build's unused rules, after a fresh backup).
   Each step records what it did in `~/otour-build/<slug>/tpl/record.json`, and won't run twice without `OT_AGAIN=1`.
4. **Picker:** `feed.php`, run on the main site, imports each thumbnail and adds the site with `glowply/add-website`, `active: false`.
5. **Look:** take the home page at 1440 with `tools/shot.sh`, or any width with `tools/cdp.ps1`. For the real-store check's own page checks, use `tools/rs-make.sh` and `tools/rs.ps1` (below).

## What each site holds

- **Colours:** five inputs per palette. The prototype's own palette comes first, then three more sets (BRIEF.md).
  - Every colour in the CSS is a `--store-*` token, so each palette recolours the whole site.
  - Each section carries one scheme class (`store-scheme-default`, `-alt`, `-inverse`, `-highlight` or `-media`).
- **Fonts:** the prototype's pair, through the type seed:
  - عَبير: Alexandria and Cairo;
  - أَثير: Markazi Text and Almarai;
  - دار العود: El Messiri and Tajawal;
  - سَكينة: Readex Pro and IBM Plex Sans Arabic.
  The CSS sets no `font-family`, so Store Setup's font switch reaches everything.
- **Header** (layout A):
  - the store's logo;
  - its top-level categories (a terms loop: menu order, empty ones hidden, up to 6), and «كل المنتجات»;
  - search (a panel, products only) and the account link;
  - the cart drawer (checkout first, opens on add, full screen on phones).
- **Home:** each section is its own root Section, so a merchant can hide it.
  - عَبير: hero with two photos, the scent-family band, category tiles, «وصل حديثًا», «مش عارف تختار عطرك؟» (opens the shop), «اخترنالك».
  - أَثير: dark hero, category photo tiles, «أحدث العطور», «كل عطر حكاية من تلات طبقات» (the notes, beside an arched photo), «اخترنالك».
  - دار العود: dark hero with an arched photo, the scent band, arched category tiles, «وصل حديثًا», «هدية بطابع شرقي» (opens the shop), «اخترنالك».
  - سَكينة: hero, category tiles, «وصل حديثًا», «ريحة لكل ركن في بيتك» (four room cards, each opening the shop), «اخترنالك».
- **Product rows:** WooCommerce's own products element with its own card. «وصل حديثًا» shows the newest 8, and «اخترنالك» the 4 marked featured. Every product row, the shop's included, shows 4 per row on desktop, 3 on tablets and 2 on phones.
- **Category tiles:** a terms loop (top-level categories, up to 8). A category with no photo shows a plain box, not a placeholder (step `conds`).
- **Photos take any size or shape** (owner, 2026-12-13: «عايزه اي صورة يحطها تنفع ويبقي شكلها حلو»). This covers the hero, promo, feature, arch, room and category-tile photos:
  - each photo fills a fixed-shape frame with `object-fit: cover`, so it's cropped to fit, never stretched and never leaves a gap;
  - each photo has the palette's surface colour behind it, so a transparent or white-background packshot sits inside the design's frame instead of floating;
  - frames are close to square: 4:5 or 1:1, abeer's hero pair about 4:5, sakina's room cards 3:4 (4:3 on phones). A portrait phone photo and a square packshot both lose little to the crop.
  - A merchant needs no particular photo size. The largest frames are about 570px wide on a computer screen, so only a photo narrower than that shows soft.
- **Shop and categories:** breadcrumbs, the page title without «الأرشيف:» or «التصنيف:», then WooCommerce's shop.
- **Product page:** gallery, title, price, short description and buy button, the store's tabs, related products.
- **Cart, checkout and account:** WooCommerce's own elements on WooCommerce's pages, in a plain Section.
- **Footer** (inverse):
  - the about line;
  - a shop column (all products and the category loop);
  - the cart and account;
  - an empty social slot and an empty policies slot;
  - «جميع الحقوق محفوظة».
- **Sample catalogue:** the first build's categories and products (BRIEF.md), library only. A store import brings none of them.

## Where a site differs from its prototype

- **Gone, because the guideline forbids them:** the top bars, the newsletter, the favourite hearts, the payment line, the claims (BRIEF.md) and the motion. The word bands stand still.
- **Cards and store parts are WooCommerce's own,** styled only through the seeds. The prototype's own card, badges and notes are gone.
- **Category tiles come from the store's categories,** in menu order, so adding a category adds a tile. أَثير's four hand-placed bento tiles are now an even row of photo tiles.
- **The copy is rewritten in Egyptian Arabic,** without the prototypes' claims (BRIEF.md).
- **أَثير's headings use Markazi Text,** not Amiri, which Store Setup doesn't offer.
- **Photo frames are closer to square,** so any photo fits (2026-12-13):
  - عَبير's two hero photos are less tall (about 4:5 instead of 3:5);
  - عَبير's promo photo and سَكينة's hero photo are square (they were 4:3 and 5:4).
- **The header logo** is the store's logo. On the library it shows the library's default logo until a merchant uploads one.
- **The product tabs** show only «مراجعات (0)» on the sample products, which have no long description or attributes.
- **The product photo sits in a square frame** with margins at its sides, because the sample photos are portrait. The guideline fixes the gallery at 1/1 with the whole photo shown (`--store-media-ratio`), so square packshots fill it.

## The first build's leftovers

- **Old global blocks:** the first build's product and category cards and its «لا توجد منتجات» block stay published. Breakdance won't draft them, and template-guideline OWNER-RULES 4 forbids deleting them. No page uses them, and the 13–15 classes they use stay with them.
- **Every other rule of the first build was deleted** on 2026-12-12 (85–103 per site), after a backup in `~/otour-build/<slug>/tpl/`.
- **The first build's scripts** are the other files in `build/`. Its full README is in git history (commit `dcfa44e`).

## Checks

- **Lint:** all 46 parts (11–12 per site) pass the guideline's HTML and CSS lint with no findings (2026-12-13).
- **Seeds:** `glowply/template-seed-status` reports ok on all four sites.
- **Export to stores:**
  - the four design-library switches are on;
  - the exported classes hold no colour literal;
  - the export list is the home page plus the cart, checkout and account pages (checked on عَبير and سَكينة).
- **Coming-soon off:** the four sites started in WooCommerce's coming-soon mode for store pages, which hid the shop, products, cart and account from visitors. It was turned off on 2026-12-12 (OWNER-RULES 5).
- **Logged-out pages:** see "The real-store check" below.

## The real-store check (template-guideline OWNER-RULES 7)

Not run: the owner skipped it for now (2026-12-13, OWNER-NOTES.md).
- **Why it couldn't run:** the test store, donotremovetest.myglowply.com, holds two products the check didn't make («GLO-268 …», added 2026-11-26), and the check refuses to run on such a store.
- **The owner's choices:** keep those products («Use another store»), then skip the check for now («Skip it for now») rather than name another store.
- **For a later session:** run it on a test store the owner names, before any of the four is turned on in the picker (template-guideline OWNER-RULES 6 and 7).

What ran instead is the check's own logged-out part (its `shoot` mode) on the library sites: home, shop, a product, the cart with one item and my-account, at 1440 and 390. That's 40 pages.

- **All 40:** status 200, no sign-in redirect, no coming-soon page, nothing scrolling sideways, no text cut off, no broken image or placeholder, no empty-looking section, no visible English.
- **The one finding on every page:** 3 English words only screen readers hear (the library's attar-beauty template has the same skip link). They come from the platform and the store, not this design: the builder's skip link («Skip to main content»), the search label («Search for:») and the currency symbol («EGP»).
- **Fixed on the way (2026-12-13):** the shop and related-product rows were one product per row on phones (step `grids`).
- **Any photo (2026-12-13):** on every home page, at 1440 and 390, a page script swapped every photo for three stand-ins:
  - the worst shape for its frame: a 16:9 photo in portrait frames, a 9:16 photo in landscape ones;
  - a transparent PNG packshot.
  
  Every frame stayed filled and kept its shape, and text over photos stayed readable. The home pages passed the check again after the change.
- **Picker thumbnails:** عَبير's and سَكينة's were taken before the frame change, so they differ slightly from the live home pages. No ability changes a thumbnail: there are only `add-website` and `set-websites-active`.

## Still to fill in on a client's store

Logo, social links, policy pages, payment and delivery terms, real products and photos.
