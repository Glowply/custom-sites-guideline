# Brand: مكتبة البري (El Barry Library)

Written 2026-12-07 from the logo the owner supplied. Where the client has nothing, it says "we choose" (**assumed** in BRIEF.md).

## Logo

- **Files:** `content/photos/logo-elbarry.png` (320 px, resized). The original is in `private/photos/`.
- **What it is:** a red square badge with a cream ring, an open-book drawing, and the Latin words "ElBarryLibrary" and "Book Store".
- **Versions:** one only (full colour). There's no SVG, no mark-only version and no light-on-dark version. Ask the client for an SVG or a bigger PNG if they have one.
- **Size on the site:** 76 px in the header (54 px on a phone), 128 px in the footer (110 px on a phone). The badge is square and its background is already red, so it sits on white or cream without a box around it.
- The Latin words in the logo are part of the image. The page text stays Arabic.

## Colours

Taken from the owner's prototype (round 1), which uses the logo's red and cream with a yellow accent. A Glowply template takes 4 inputs and works out the other tokens and the checked contrast. The colours are in `template/colors.json`, checked with check-colors.mjs: 0 failures.

| Colour | Hex | Used for |
|---|---|---|
| Logo red | #AF0E17 | buttons, links, section titles, the red hero panels and category bar |
| Yellow | #F5B700 | the hero button, and the buttons on the red panels (the "accent" input) |
| Cream | #F6EBD6 | the hero banner, category banners and the boxes (the "surface" token) |
| Warm cream | #F6E5BC | the footer band (the `store-x-footer` extra: the cream mixed with 12% yellow) |
| White | #FFFFFF | page background |
| Grey | #F3F3F3 | the wave behind the book rows (`store-x-wave`) |
| Dark grey | #444444 | body text |

The lines and waves on the red panels are `store-x-pattern`: the red mixed with 20% of the yellow.

The template also ships three other palettes (navy, green, coffee), because the template rules ask for alternatives. Only "أحمر وكريمي" (red and cream) is the client's.

## Fonts

We chose these (**assumed**). Both are free (Google Fonts, OFL) and switched on through the type seed (`template/type.json`, checked with check-type.mjs).

| Use | Arabic | Latin |
|---|---|---|
| Headings | Baloo Bhaijaan 2 700 | Baloo Bhaijaan 2 700 |
| Body | Tajawal 400 / 700 | Tajawal 400 / 700 |

The prototype's Lalezar isn't offered by the library; Baloo Bhaijaan 2 is the closest offered face. Body text is 16 px, with line height 1.6; headings have line height 1.45 (Baloo's minimum).

## Voice

- **How they talk:** unknown. **Assumed:** friendly Egyptian Arabic, short and plain («كتابك الجاي مستنيك هنا», «اختار كتابك الجاي»).
- **Words they use:** the store's own category names: أدب مترجم, علم نفس.
- **Words they avoid:** no hype, and no promises the client hasn't made (delivery, returns, "best", "original").

## Photos

- **What they have:** the 4 book covers from the store (good, front-on scans) and the logo.
- **Drawings:** three from the owner's prototype, as standalone SVGs in `content/art/`:
  - the book cart in the hero (`hero-books-cart.svg`);
  - the books and open notebook (`category-books.svg`) and the head with flowers (`category-psychology.svg`), for the two categories.

  They keep the prototype's own colours: they're pictures, not part of the template's colours.
- **What's missing:** category images in the store (the drawings above are ready for them), and a photo of the shop if the client wants one.
