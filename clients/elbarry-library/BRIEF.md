# Brief: مكتبة البري (El Barry Library)

Intake on 2026-12-07 from the session prompt, the client's store as it stands, and the logo and book photos the owner supplied. Nothing here came from talking to the client yet. Anything marked **assumed** is our choice and needs the client's OK.

**Status:** direction (one mockup shown, waiting for approval)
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
- **What the site must do that a template doesn't:** look like the client's red-and-cream logo, in the spirit of thebookhome.com (below).

## Taste

- **Sites they like, and what about them:** https://www.thebookhome.com. The owner wrote «عايزه اعمل زي الموقع ده بظبط» ("make it exactly like this site"). The brief also asks for a *simple* store with no animation, custom illustration or effects, built within the template rules. So we took that site's look and layout, not its content or brand:
  - **Taken:** red and white with cream panels; outlined section titles; a red panel beside the newest books; cream category banners with large red names; a browse-by-price row; a cream footer.
  - **Left out:**
    - their sliders and animation (the brief says no animation);
    - their illustrations, photos, name and logo (another shop's brand);
    - wishlist hearts (the store has no wishlist);
    - best-seller rows (no sales data, and the template rules forbid them);
    - repeated product rails (there are only 4 books).
- **Sites they don't like, and why:** not given.
- **Words for how it should feel:** not given. **Assumed:** clean, ordinary, warm, a real bookshop.

## Claims we can make

Every line of the mockup is either the client's own store data or plain navigation. No promises are made.

| Text on the page | Source |
|---|---|
| «روايات مترجمة وكتب علم نفس» | The store's two categories, أدب مترجم and علم نفس (2026-12-07) |
| Book names, prices and sale prices | The store's products, as the store prints them (2026-12-07) |
| «وصل حديثًا: آخر الكتب اللي نزلت على المكتبة» | The product row is "newest" (sorted by date), so it's true by construction |
| Browse by price (100, 150 and 200 EGP) | Links to the shop filtered by price, nothing promised |

Not on the page, because nobody has told us: delivery times, cash on delivery, returns, "original copies", best-sellers, reviews, a phone number, an address.

## Notes

- **products.csv not used.** The prompt pointed to a products.csv in Downloads. It's a clothing catalogue (sweatshirts, sets and dresses, P01–P33), not this bookshop's, so we didn't use it. Ask the owner whether it was attached by mistake. Adding products to the client's store is out of scope anyway: the prompt allows the import only.
- **Hero photo** (**assumed**): a stock photo of an open book and tea (Pixabay 2597033, by StockSnap, Pixabay licence), the same photo template-guideline's souq books demo uses. The client sent no shop or lifestyle photos. Replace it with the client's own photo if they have one.
- **Logo:** the owner supplied it (original in private/). The resized copy is in content/photos/.
- **Prices** show as the store prints them today: "150,00 EGP" and the badge «تخفيض!». Showing «150 ج.م» would need a store setting (decimals and currency symbol). The prompt says to change no store settings, so we've left it for the client.
- **Category images:** the store's two categories have none, so the category tiles use the category name and an icon. Adding images would mean editing categories, which this job may not do.
- **Fonts** (**assumed**): Cairo for headings and Tajawal for body text, both free on Google Fonts. The client named none.
