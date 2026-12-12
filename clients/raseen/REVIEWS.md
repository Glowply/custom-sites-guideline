# Reviews: رصين / RASEEN

Every time the owner or the client sees work, log it here: what they saw, what they said, and what we changed. Two review rounds are included after the direction pick (proposed rule P2).

## Direction — 2026-12-10

- **Asked for:** «عايزك تعمل التيمبلت ده وتضيفه في GLOWPLY LIBRARY بس متغيرش فيه اي حاجه», with the owner's own home page file `02-mens-fashion-RASEEN.html`, and a prompt asking for one mockup, checked with the guideline's checkers, before anything is written to glowplylibrary.com.
- **Shown:** mockup v1 = the owner's file, unchanged (`private/02-mens-fashion-RASEEN.html`, not committed: its photos are the owner's), and `mockups/home-v1-1440.png`, `home-v1-390.png`, `home-v1-320.png`.
- **Checks:**
  - screenshots at 1440, 390 and 320 (`mockups/build/shot.mjs`): no sideways scroll, no broken images. The only English is the RASEEN wordmark and «© 2026 RASEEN». At 390 and 320 the hero photo runs past the edge, clipped by the hero (as designed);
  - colours: `template/colors.json` (the file's palette plus three alternates), check-colors: every palette ok, 152 pass, 0 warn, 0 fail. Seeded, the original palette gives the file's exact colours: text #111111, muted #6A6864, border #D9D7D3, button hover #333333, the stone header and hero #DEDCD7 (`store-x-stone`), the soft text on black #BDBAB5 (`store-x-soft`), the feature panel #BDBCB9 (the accent, highlight scheme). The light strip `store-x-band` comes to #E6E4E2 against the file's #E6E5E2 (one step, invisible);
  - type: `template/type.json` (Alexandria for headings and text), check-type: all checks pass;
  - lint of the file's CSS as it stands (`check-type.mjs --lint`): 58 fail, 2 warn, all of them type values (below).
- **Where the template rules would change the file, and the build keeps the file** (the owner's words beat the template rules: OWNER-NOTES, Rona, 2026-11-28). Each goes in the design's `ownerOverrides`:
  1. **Type values stay as in the file:** fixed sizes in px (11–30px, the 84px «روح جديدة», the 120–290px RASEEN), weights 600 and 800 next to 400/500/700, its line-heights, and letter-spacing on the wordmark and the tags. Lint: 58 fail. What it means: a merchant who changes the font in Store Setup gets the new font at these same sizes, not resized to match it. Alexandria 600 and 800 are loaded as well (Glowply loads 400, 500 and 700), or those headings would come out at 700.
  2. **English on the page:** the RASEEN wordmark in the hero and the footer, and «© 2026 RASEEN». The header wordmark becomes the store's logo (Glowply's logo element, with a RASEEN wordmark image as the library's logo), so a merchant's own logo shows there.
  3. **The black top bar** with «شحن مجاني للطلبات فوق 1,500 ج.م», «تتبّع طلبك» and «المساعدة»: the rules leave announcement bars to Glowply and forbid delivery thresholds nobody has confirmed.
  4. **Hand-made product cards** instead of Glowply's native card: the photo on a grey frame, the white heart, «أضف للسلة» showing on hover, the «جديد» and «خصم 15%» tags, the price and the colour count («3 ألوان»). The heart does nothing: Glowply stores have no wishlist. The tags and colour counts come from each product, so a product without them shows none.
  5. **Promises nobody has confirmed:** the services strip (delivery in 2–4 days, exchange within 14 days, guaranteed quality, cash or card) and the payment line in the footer (BRIEF.md, "Claims").
  6. **The newsletter box** in the footer (the rules forbid newsletter forms).
  7. **Motion:** the product photo's slow zoom and the cart button fading in on hover (the prompt asked for no animation).
- **Built as the rules say, with no visible change:** colours as `--store-*` tokens and the font as the type seed's tokens; each section a root Section with one scheme class; the header nav and footer links as Menu elements (rule 7); search and cart as Glowply's own search and mini cart; the product rows from WooCommerce (newest for «وصل حديثاً», featured for «الأفضل من رصين»); the category band from the store's categories. Every link goes to a real page (shop, category, cart, checkout, account) instead of `#`.
- **Answer:** approved. "Approved, build it" (2026-12-10). Built on glowplylibrary.com as template `raseen`, its own library site (glowplylibrary.com/raseen/).

## Build — 2026-12-10

- **Built:** template `raseen` on its own library site, https://glowplylibrary.com/raseen/ (build/README.md has the ids). Home page, header, footer, and the shop and product templates (the file has no shop or product page, so those two follow its look with the builder's store parts).
- **Checked against the file's own shots,** logged out at 1440, 390 and 320: the home page matches at every width (3268px tall against the file's 3271 at 1440). No sideways scroll, no broken image, on home, shop and a product page.
- **More places where the build keeps the file over a template rule** (to add to `ownerOverrides`, after the seven above):
  8. **Colours no token gives stay literal:** the feature's two greys (#3F3D3A, #2E2D2B), the footer's legal text (#8E8B86) and its two borders (#2A2A2A, #3A3A3A), the hero photo's shadow.
  9. **The cart count shows at 0,** «السلة (0)» as in the file (the rules hide it when the cart is empty).
- **Mechanical, no visible change:** the file's one breakpoint (980px) is the builder's 1023px (tablet portrait); hover-only parts of the card show without hover from there down, as the file does on touch screens.
- **Differences a visitor can see, not fixable from the design** (build/README.md): prices say «EGP», not «ج.م»; the card button says WooCommerce's «إضافة إلى السلة», not «أضف للسلة».
- **Assumed:** «تتبّع طلبك» goes to the account's orders and «المساعدة» to the account (there is no help page); the newsletter form stores the submissions on the site (the file's form went nowhere).
- **Answer:** waiting for the owner.

## The owner's check — 2026-12-12

- **Said:** «هي المنتجات كل ما ادوس عليها مش شغاله كان مفيش منتجات واتاكد ان كل الزراير شغاله وكل حاجه شغاله عشان لما عميل يعمل ايمبورت يكون كل حاجه شغاله عنده»: clicking a product led to a page with no product; check that every button works, here and on a store after the import.
- **Cause:** the library site was in WooCommerce's "coming soon" mode, so logged-out visitors got «متجرنا قيد العمل» on every shop, category and product page. Switched off, as on every other library site.
- **Changed:**
  - the product page's reviews: WooCommerce's own Arabic form instead of Breakdance's English «Write a review» button (not visible until «مراجعات» is opened);
  - the library's cart page: its three English lines now in Arabic;
  - «الأفضل من رصين»: on a store with no featured product yet, its best sellers, so the row is never empty there (on the library, the same 4 products as before).
- **Checked:** every link and button, logged out, at 1440, 390 and 320, with real clicks (`build/click-test.mjs`, build/README.md).
- **Import:** the checklist is in build/README.md ("What the import has to do"): rewrite the library links, point the 4 category links at the store's categories, check the store's own "coming soon" setting, run the click test on the store.
- **Open:** the heart on the cards still does nothing (no wishlist on Glowply stores). Asked the owner.

## Following template-guideline — 2026-12-12

- **Said:** «https://github.com/Glowply/template-guideline امشي علي الجايد لاين دي»: build RASEEN the way the guideline says, so a merchant who picks it from the Template Library gets a store that works.
- **Checked against the guideline** (its local copy, `ship-now/`, `base-kit/`, OWNER-RULES), and changed what didn't follow it:
  - **The picker couldn't import it.** The site's design library was switched off, so the three export calls broke ("critical error"). Switched on (`copy_from_frontend_enabled`, `relies_on_global_settings`, `relies_on_design_presets`, `full_site_import_enabled`), on RASEEN only. All three now answer; the export lists home, cart, checkout and my-account.
  - **A store would have lost its cart, checkout and account.** The picker deletes the store's own three pages before an import and the export carries only builder pages. They are now builder pages with the same look as the shop (title, then WooCommerce's cart, checkout or account), the old content backed up (`build/fix-5.mjs`).
  - **The category links were typed** (قمصان، بدل، بناطيل، الأساسيات, pointing at the library's categories). Now the header and the footer's «تسوّق» list the store's own top-level categories with products, in the store's order (header 4, footer 6), and «المتجر» when there are none (`build/fix-6.mjs`). Same look and spacing at 1440 and in the phone menu.
  - **Empty rows and band.** With no products, «وصل حديثاً» says «المنتجات هتظهر هنا» to visitors; «الأفضل من رصين» and the category band disappear for visitors. The store's owner sees what to do instead («أضف أول منتج», «روح للمنتجات», «روح للأقسام») (`build/fix-7.mjs`, checked logged out with `build/check-empty.mjs`).
- **Assumed:**
  - the header shows the first 4 categories and the footer 6, with no «المزيد» item (the guideline's base kit has one; the owner's file has none, so the file wins);
  - the header now says «بدل وبليزرات», the category's real name, where the file says «بدل»: a store's menu has to show the store's own names;
  - the empty-state wording is mine (Egyptian Arabic, like the owner's notes), in the guideline's type and colour tokens: it isn't in the owner's file.
- **Not done, and why:**
  - **The real-store check (OWNER-RULES 7)** imports into the test store donotremovetest. That store holds 2 products somebody else is testing with (GLO-268), and the check refuses to run on a store with products it didn't make, after it has already imported. Not run, nothing changed there. Ran its read-only page check on the library instead: home, shop, a product, cart and account at 1440 and 390, no overflow, nothing cut off, no broken image, no empty box, no English apart from RASEEN.
  - **The feed entry and thumbnail (OWNER-RULES 2):** not added. The first prompt said to change no site settings on the shared library; the owner decides.
- **Answer:** waiting for the owner.
