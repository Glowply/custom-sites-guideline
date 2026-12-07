# Brief: مكتبة البري (El Barry Library)

Intake on 2026-12-07 from the session prompt, the client's store as it stands, and the logo and book photos the owner supplied. Nothing here came from talking to the client yet. Anything marked **assumed** is our choice and needs the client's OK.

**Status:** live on its own library site https://glowplylibrary.com/elbarry-library/ (2026-12-07), with the store's books and categories (build/site/README.md). On the client's store: imported staged (switched off, home page a draft) on 2026-12-07, with no product, order, media or setting changed; switching on waits for the owner (import/README.md)
**Store:** https://elbarry-library.myglowply.com/ · domain at launch: not given (**assumed**: stays on the Glowply subdomain for now)
**Deadline:** none given
**Slug and template id:** `elbarry-library` (**assumed**: the prompt left the template id blank)
**How it's built:** as a template on glowplylibrary.com, then imported into the client's store. That's the prompt's route, not the usual custom-site route. The library's "Glowply template rules" apply to this build.

## Must know (gate for stage 2)

- **What they sell:** books. On 2026-12-07 the store has 4 products in 2 categories: أدب مترجم (3 books) and علم نفس (1 book). All 4 are on sale, from 100 to 150 EGP (were 120 to 200 EGP). The list is in content/PRODUCTS.md.
- **Who buys:** unknown. **Assumed:** Arabic readers in Egypt who find the shop on social media.
- **Country and currency:** Egypt, EGP (the store's currency).
- **Payment:** cash on delivery is the only payment method switched on in the store (the public cart data, 2026-12-07). The client hasn't confirmed it, so the site promises nothing about it yet.
- **Shipping:** unknown. No delivery times, costs or zones go on the site until the client gives them.
- **Returns:** unknown. No returns promise on the site.
- **WhatsApp:** unknown. No WhatsApp button until the client gives a number (it goes in private/).
- **Pages:** the home page is what this build makes. The shop, category, product, cart, checkout and account pages are the store's own (WooCommerce, styled by Glowply), and the template only colours them. About, contact and policy pages are still to come: the client must write them.
- **What the site must do that a template doesn't:** look like the owner's own prototype of the home page (below), in the logo's red and cream.

## Taste

- **Sites they like, and what about them:** https://www.thebookhome.com. The owner wrote «عايزه اعمل زي الموقع ده بظبط» ("make it exactly like this site"). The brief also asks for a *simple* store with no animation, custom illustration or effects, built within the template rules. So we took that site's look and layout, not its content or brand:
  - **Taken:** red and white with cream panels; outlined section titles; a red panel beside the newest books; cream category banners with large red names; a browse-by-price row; a cream footer.
  - **Left out:**
    - their sliders and animation (the brief says no animation);
    - their illustrations, photos, name and logo (another shop's brand);
    - wishlist hearts (the store has no wishlist);
    - best-seller rows (no sales data, and the template rules forbid them);
    - repeated product rails (there are only 4 books).
- **The owner's own prototype (round 1, 2026-12-07):** after v1, the owner sent an HTML prototype of the home page with «اعمل ده بظبط» ("make this exactly"). It replaces thebookhome.com as the reference. The prototype is kept in `private/` and not committed. REVIEWS.md (round 1) lists what v2 took from it and what it left out, and why. In short:
  - **Taken:** its colours, layout, decoration and wording.
  - **Left out, because the store doesn't have it:** categories, rows, offers and claims the store doesn't have.
  - **Left out, because the template rules don't allow it:** the hand-made cards, the carousel, Lalezar, the wishlist, the burger drawer, and the typed payment and social chips.
- **Sites they don't like, and why:** not given.
- **Words for how it should feel:** not given. **Assumed:** clean, ordinary, warm, a real bookshop.

## Claims we can make

Every line of the mockup is either the client's own store data or plain navigation. No promises are made.

| Text on the page | Source |
|---|---|
| «رحلتك مع القراءة تبدأ من هنا» | The owner's prototype; a greeting, not a claim |
| «روايات مترجمة وكتب علم نفس!» and the footer line «مكتبة أونلاين للروايات المترجمة وكتب علم النفس» | The store's two categories, أدب مترجم and علم نفس (2026-12-07). The prototype's line named kids' books and stationery, which the store doesn't sell |
| Book names, prices and sale prices | The store's products, as the store prints them (2026-12-07) |
| «وصل حديثًا: آخر الكتب اللي نزلت على المكتبة» and the row «أحدث الإصدارات» | The row is "newest" (sorted by date), so it's true by construction |
| «عروض مكتبة البري» | The row shows on-sale books only, so it's true by construction (all 4 books are on sale today) |
| Browse by price (100, 150 and 200 EGP) | Links to the shop filtered by price, nothing promised |

Not on the page, because nobody has told us: delivery times, cash on delivery, returns, "original copies", best-sellers, reviews, a phone number, an address. Also not on the page, though the owner's prototype has them: «إصدارات مكتبة البري» (it would say the shop publishes books), the hero slides' offers, and categories the store doesn't have.

## Notes

- **products.csv not used.** The prompt pointed to a products.csv in Downloads. It's a clothing catalogue (sweatshirts, sets and dresses, P01–P33), not this bookshop's, so we didn't use it. Ask the owner whether it was attached by mistake. Adding products to the client's store is out of scope anyway: the prompt allows the import only.
- **Hero drawing:** v2's hero uses the book-cart drawing from the owner's prototype (`content/art/hero-books-cart.svg`). v1's stock photo (`content/photos/hero-books-tea.jpg`, Pixabay 2597033, by StockSnap, Pixabay licence) is no longer used. It stays only because v1 is kept for the record.
- **Logo:** the owner supplied it (original in private/). The resized copy is in content/photos/.
- **Prices** show as the store prints them today: "150,00 EGP" and the badge «تخفيض!». Showing «150 ج.م» would need a store setting (decimals and currency symbol). The prompt says to change no store settings, so we've left it for the client.
- **Category images:** the store's two categories have none. The banners show the category name, the red corner circle and a doodle until the client adds an image to each category. Adding images would mean editing categories, which this job may not do. The prototype's drawings, ready to use, are `content/art/category-books.svg` (for أدب مترجم) and `content/art/category-psychology.svg` (for علم نفس).
- **Fonts** (**assumed**): Baloo Bhaijaan 2 for headings and Tajawal for body text, both free on Google Fonts and both offered by the library (its "Playful" pair). The owner's prototype uses Lalezar for headings, which the library doesn't offer; Baloo Bhaijaan 2 is the closest offered face (rounded and heavy). v1 used Cairo.
- **Card ratio** (**assumed**): 4/5, so the covers sit in a slightly taller white frame, as in the prototype.
- **Built on the library's main site** (**assumed**, then corrected): the prompt named glowplylibrary.com and allowed only new pages and templates there, so no subsite was made for this template. The owner couldn't find it there: client templates are their own subsites (OWNER-NOTES, 2026-12-07). The owner then OK'd creating site 154 («Allow you to create it»), and the build moved there (build/site/README.md). The main site's page is now a draft.
- **On the library site, the header and footer show everywhere** and the pages are Arabic, like the other templates. The main site's copies show nowhere now.
- **The library site's own settings** (**assumed**, matching the other templates): EGP with no decimals, and the WooCommerce pages titled in Arabic. The client's logo is set in that site's Glowply settings. The store's settings stay as they are.
- **The category bar and the footer's category list are menus** (rule 7), with the store's two categories typed in. A category the client adds later appears in the hero panel and the categories box by itself, but goes into the menus by hand.
- **The category bar scrolls sideways on phones** (**assumed**): it never folds into a burger menu, as in the approved mockup and Glowply's rule against imitation mobile drawers.
- **Shop/category and book pages** (**assumed**): not in the mockup. They follow the 7S and Huda templates, so the category links don't lead to empty pages.
- **The home link in the category bar isn't bold** (**assumed**): the mockup marked it as the current page, but the header shows on every page.
- **No social icons yet:** Glowply's Social Icons element isn't on the library, so the footer keeps an empty slot for it. It needs adding on the store once the client gives their links.
- **The client still has to fill in:** the logo's size in Glowply's site settings (the store already has a logo set; the new header and footer show that one, at the size set there), contact details and social links, the policy pages, and an image for each category (the banners show their drawings only then).
