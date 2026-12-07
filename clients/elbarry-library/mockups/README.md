# mockups/

One direction, as the prompt asked: a simple, ordinary bookshop in the client's red and cream, laid out like thebookhome.com (BRIEF.md, "Taste").

| File | What |
|---|---|
| `home-v1.html` | The home page mockup, one self-contained file (photos built in; fonts and the library's WooCommerce CSS load from the web) |
| `home-v1-1440.png`, `home-v1-390.png`, `home-v1-320.png` | Full-page screenshots, headless Chrome |
| `build/home-sections.html` | The template's own markup and CSS: what html-to-page gets in the build. Linted with `check-type.mjs --lint` (0 fail, 0 warn) |
| `build/build-mockup.mjs` | Puts the sections together with the colour, type and layout tokens (`../template/`) into `home-v1.html` |
| `build/shot.mjs` | Screenshots at 1440, 390 and 320. It reports sideways scroll, broken images and English text |

Rebuild: `node build/build-mockup.mjs`, then `node build/shot.mjs home-v1.html home-v1`.

## v1 (2026-12-07), section by section, and how each one is built

| Section | Scheme | In the build |
|---|---|---|
| Header: logo at the start, 3 links in the middle, search and cart at the end; a menu button on phones | default | Template rules, header layout A. SiteLogo element; categories from a terms loop; `bd-woo="search"` (modal) and `bd-woo="mini-cart"` |
| Hero: heading, one line, «تصفّح كل الكتب» → /shop/, arched photo | inverse (red) | Section + html-to-page; the photo is imported to the library media |
| «أحدث الإصدارات»: red "وصل حديثًا" panel beside the 4 newest books | default; panel inverse | `bd-woo="products"` set to newest. The card is the native WooCommerce card, with no CSS of ours on it |
| «تصفّح الأقسام»: one cream tile per category, red name, «تصفّح القسم» | default; tiles use the surface token | Terms loop (term_name, term_permalink). No image, because the categories have none |
| «تصفّح بالسعر»: up to 100 / 150 / 200 EGP, and all books | default | Links to `/shop/?max_price=…` |
| Footer: logo, one line, shop and account links, © | alt (cream) | Section + terms loop for the category links |

Colours and type come only from the tokens (`--store-*`); the mockup's CSS has no colour or font literals. Spacing uses logical properties only, and the media queries are the library's breakpoints (1023 / 767 / 479).

## What the mockup fakes, and what will differ in the build

- **Header and footer markers.** The search and cart icons, the menu button and the logo image are stand-ins. Breakdance draws the real ones; they look much the same.
- **Global settings.** The mockup borrows an existing library template's compiled global settings file, so the native card's button, links and fonts follow the tokens the way they will after our seeds.
- **Prices** are shown as the store prints them now («150,00 EGP», badge «تخفيض!»). See BRIEF.md, Notes.
- **`max_price` links** depend on the shop's price filter. Check them on the library build. If the store ignores them, the price row is dropped, not faked.
- **Only 4 books exist**, so the newest row shows all of them and there's no second product row.
