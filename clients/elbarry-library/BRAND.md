# Brand: مكتبة البري (El Barry Library)

Written 2026-12-07 from the logo the owner supplied. Where the client has nothing, it says "we choose" (**assumed** in BRIEF.md).

## Logo

- **Files:** `content/photos/logo-elbarry.png` (320 px, resized). The original is in `private/photos/`.
- **What it is:** a red square badge with a cream ring, an open-book drawing, and the Latin words "ElBarryLibrary" and "Book Store".
- **Versions:** one only (full colour). There's no SVG, no mark-only version and no light-on-dark version. Ask the client for an SVG or a bigger PNG if they have one.
- **Size on the site:** 64 px in the header (48 px on a phone), 88 px in the footer. The badge is square and its background is already red, so it sits on white or cream without a box around it.
- The Latin words in the logo are part of the image. The page text stays Arabic.

## Colours

Taken from the logo. A Glowply template takes 4 inputs and works out the other tokens and the checked contrast (`template/colors.json`, checked with check-colors.mjs: 0 failures).

| Colour | Hex | Used for |
|---|---|---|
| Logo red | #AE0F18 | buttons, links, section titles, the hero band, the "new" panel, sale badges |
| Cream | #F6EDD7 | category tiles and the footer (the "surface" token) |
| White | #FFFFFF | page background |
| Dark red-brown | #2C0406 | body text (derived from the red, for contrast) |

The template also ships three other palettes (navy, green, coffee), because the template rules ask for alternatives. Only "أحمر وكريمي" (red and cream) is the client's.

## Fonts

We chose these (**assumed**). Both are free (Google Fonts, OFL) and switched on through the type seed (`template/type.json`, checked with check-type.mjs).

| Use | Arabic | Latin |
|---|---|---|
| Headings | Cairo 700 | Cairo 700 |
| Body | Tajawal 400 / 700 | Tajawal 400 / 700 |

Body text is 16 px on a phone, with line height 1.8.

## Voice

- **How they talk:** unknown. **Assumed:** friendly Egyptian Arabic, short and plain («كتابك الجاي مستنيك هنا», «اختار كتابك الجاي»).
- **Words they use:** the store's own category names: أدب مترجم, علم نفس.
- **Words they avoid:** no hype, and no promises the client hasn't made (delivery, returns, "best", "original").

## Photos

- **What they have:** the 4 book covers from the store (good, front-on scans) and the logo.
- **What's missing:** a hero or shop photo. For now the hero is a stock photo (BRIEF.md, Notes). If the client has a photo of their shelves or books, it goes in the hero.
