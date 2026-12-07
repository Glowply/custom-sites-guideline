# mockups/

- **v1:** one direction, as the prompt asked: a simple, ordinary bookshop in the client's red and cream, laid out like thebookhome.com.
- **v2 (round 1):** follows the owner's own prototype («اعمل ده بظبط»), as far as the template rules and the store's real content allow.

REVIEWS.md has both rounds; BRIEF.md has "Taste".

| File | What |
|---|---|
| `home-v2.html` | The current home page mockup, one self-contained file (photos and drawings built in; fonts and the library's WooCommerce CSS load from the web) |
| `home-v2-1440.png`, `home-v2-390.png`, `home-v2-320.png` | Full-page screenshots, headless Chrome |
| `home-v1.html`, `home-v1-*.png` | v1, kept for the record |
| `build/home-sections.html` | The template's own markup and CSS: what html-to-page gets in the build. Linted with `check-type.mjs --lint` (0 fail, 0 warn) |
| `build/native-cards.html` | The store's 4 books as WooCommerce prints them in a product list today; the build puts them in every product row |
| `build/build-mockup.mjs` | Puts the sections together with the colour, type and layout tokens (`../template/`) into `home-v2.html` |
| `build/shot.mjs` | Screenshots at 1440, 390 and 320, always logged out (a fresh Chrome profile). It reports sideways scroll, broken images and English text. `--rtl` forces `dir="rtl" lang="ar"`, for the English-default library |
| `build/svg-to-png.mjs` | Renders a drawing to a transparent PNG for the media library (the hero picture, `../build/`) |

Rebuild: `node build/build-mockup.mjs`, then `node build/shot.mjs home-v2.html home-v2 1440,390,320`.

## v2 (2026-12-07), section by section, and how each one is built

| Section | Scheme | In the build |
|---|---|---|
| Header: logo at the start; بحث, المشتريات and حسابي as icons with labels at the end; a red category bar under it (scrolls sideways on phones). Sticky | default; bar inverse | Header layout A with the brand row inside it. SiteLogo element; `bd-woo="search"` (modal) and `bd-woo="mini-cart"`; the bar's categories from a terms loop |
| Hero, three panels: red «وصل حديثًا» with a wavy pattern; the cream banner with a hexagon pattern, the title, the line, the book-cart drawing and a yellow «اضغط هنا»; red «تصفّح الأقسام» with stripes, a dashed circle and the category links. On tablets the banner goes on top and the panels sit side by side | default; panels inverse; banner alt | Section + html-to-page. The patterns are CSS masks and gradients in token colours (`store-x-pattern`, `store-border`); the drawing is an image imported to the library media |
| «أحدث الإصدارات»: boxed title, the newest books in a slider, «المزيد», on a grey wave | default | `bd-woo="products"`, newest, slider layout (6 / 5 / 4 / 3 / 2 per view). The native card, with no CSS of ours on it. The wave is a mask in `store-x-wave` |
| Category banners: cream, a large red name, the drawing, a doodle, a dashed circle and a red corner circle on the first | default; banners use the surface token | Terms loop (term_name, term_permalink, term image). The drawing shows once the client adds category images |
| «عروض مكتبة البري»: as the first row, on-sale books | default | `bd-woo="products"`, on sale, slider |
| «تصفّح بالسعر»: a box with a tag-icon title across its top border; up to 100 / 150 / 200 EGP, and all books | default | Links to `/shop/?max_price=…` |
| «التصنيفات الرئيسية»: the same box, with the category links | default | Terms loop |
| Footer: a warm cream band with a scalloped top edge; links, the logo and one line, a slot for social icons, © | default; band `store-x-footer` | Section + terms loop. SocialIcons element (empty until the client adds links) |

Colours and type come only from the tokens (`--store-*` and the four `--store-x-*` extras); the mockup's CSS has no colour or font literals. The drawings are pictures with their own colours. Spacing uses logical properties only, and the media queries are the library's breakpoints (1119 / 1023 / 767 / 479).

## What the mockup fakes, and what will differ in the build

- **Header and footer markers.** The search and cart icons, the logo image and the slider arrows are stand-ins. Breakdance draws the real ones; they look much the same. With 4 books there's nothing to slide, so the arrows show switched off.
- **Global settings.** The mockup borrows an existing library template's compiled global settings file, so the native card's button, links and fonts follow the tokens the way they will after our seeds.
- **Prices** are shown as the store prints them now («150,00 EGP», badge «تخفيض!»). See BRIEF.md, Notes.
- **`max_price` links** depend on the shop's price filter. Check them on the library build. If the store ignores them, the price box is dropped, not faked.
- **Category drawings.** The mockup shows the prototype's drawings in the category banners. On the store they show only once the client adds them as category images (BRIEF.md, Notes); until then the banner shows the name, the doodle and the circles.

## v1 (2026-12-07)

Header with links, search and cart; a red hero with an arched stock photo; the 4 newest books beside a red «وصل حديثًا» panel; one cream tile per category; a price row; a cream footer. Cairo and Tajawal. Not approved: the owner sent their own prototype (REVIEWS.md, round 1).
