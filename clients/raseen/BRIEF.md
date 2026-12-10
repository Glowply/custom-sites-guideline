# Brief: رصين / RASEEN (ملابس رجالي)

Intake on 2026-12-10 from the session prompt and the owner's own home page file, `02-mens-fashion-RASEEN.html` (kept in `private/`, not committed). Nothing here came from talking to a client. Anything marked **assumed** is our choice and needs the owner's or the client's OK.

**Status:** built on the library (https://glowplylibrary.com/raseen/, 2026-12-10); the import into the client's store waits for the store's address and a way in
**Store:** not given. The prompt left the client's store and how the import runs blank (`<how a library template gets into a store, and who can run it>`), so the import can't be done until the owner gives the store's address and a way in.
**Deadline:** none given
**Slug and template id:** `raseen` (**assumed**: the prompt left the template id blank; the file's brand is RASEEN, «رصين»)
**How it's built:** as a template on glowplylibrary.com, then imported into the client's store (the prompt's route). On the library the builder's "Glowply template rules" win over this repo, but the owner's own words win over both: «عايزك تعمل التيمبلت ده وتضيفه في GLOWPLY LIBRARY بس متغيرش فيه اي حاجه» ("build this template and add it to Glowply Library, but don't change anything in it"). See "The owner's file" below.

## Must know (gate for stage 2)

- **What they sell:** men's clothing («ملابس رجالي», the prompt). The file shows shirts, suits and blazers, trousers and basics: 8 products in two rows, from 450 to 2,450 EGP (content/PRODUCTS.md). They are the owner's sample products, not a client's catalogue.
- **Who buys:** unknown. **Assumed:** men in Egypt who shop from Instagram and want an everyday, tidy wardrobe.
- **Country and currency:** Egypt, EGP (**assumed** from «ج.م» in the file).
- **Payment:** the file says «الدفع عند الاستلام · بطاقات بنكية · محافظ إلكترونية» and «عند الاستلام أو بالبطاقة». Nobody has confirmed what the client offers. See "Claims".
- **Shipping:** the file says free delivery over 1,500 EGP and delivery in 2–4 working days. Not confirmed. See "Claims".
- **Returns:** the file says exchange within 14 days. Not confirmed. See "Claims".
- **WhatsApp:** not given.
- **Pages:** the home page is what the file shows and what this build makes. The shop, category, product, cart and checkout pages are WooCommerce's, styled by Glowply. About, contact and policy pages: not given.
- **What the site must do that a template doesn't:** look exactly like the owner's file.

## The owner's file

The owner supplied a finished home page (one self-contained HTML file, 13 photos built in) and asked for it unchanged. So the mockup is that file, byte for byte (sha256 `58a1edb1…f8e350`). This replaces the prompt's "one direction, you choose it".

- **Kept exactly:** layout, copy, colours, font (Alexandria), sizes, photos, the products and prices shown, and every section: the black top bar, the stone header with the centred RASEEN wordmark, the big RASEEN hero with the cut-out model, the black category band, «وصل حديثاً», the «روح جديدة» feature, «الأفضل من رصين», the services strip and the black footer with the newsletter form.
- **Where the template rules disagree with the file, the file wins** (the owner's words beat the rules, OWNER-NOTES, Rona, 2026-11-28). Each such rule is listed in REVIEWS.md (direction) and will go in the design's `ownerOverrides`.
- **Under the surface the template mechanics stay** wherever they change nothing a visitor sees: colours are the `--store-*` tokens seeded to the file's exact values (template/colors.json, 0 fail), the font is the type seed's Alexandria (template/type.json, all checks pass), each section is a root Section with a scheme class, and the products come from WooCommerce.

## Taste

- **Sites they like:** the owner's file is the reference.
- **Sites they don't like:** not given.
- **Words for how it should feel:** the prompt: "a clean, ordinary shop that looks good, nothing fancy". The file: black, white and stone grey, big bold type, editorial fashion photos.

## Claims we can make

Every promise in the file, and where it comes from (proposed rule P4). The owner wrote all of them; no client has confirmed any. They stay because the owner asked for the file unchanged, but they are true only once the store really does what they say.

| Text on the page | Source |
|---|---|
| «شحن مجاني للطلبات فوق 1,500 ج.م» (top bar) | The owner's file, 2026-12-10. Not confirmed by a client |
| «توصيل سريع · خلال 2–4 أيام عمل» | The owner's file. Not confirmed |
| «استبدال سهل · خلال 14 يوم» | The owner's file. Not confirmed |
| «جودة مضمونة · خامات مختارة بعناية» | The owner's file. Not confirmed |
| «دفع آمن · عند الاستلام أو بالبطاقة» and «الدفع عند الاستلام · بطاقات بنكية · محافظ إلكترونية» | The owner's file. Not confirmed; the store must have these payment methods switched on |
| «تشكيلة جديدة 2026», «موسم جديد» | The owner's file |
| «خصم 15%» on the hoodie (980 against 1,150) | The owner's file; true as long as the product's sale price is 15% off |
| Product names, prices, colour counts («3 ألوان») and «جديد» tags | The owner's file (sample products) |

## Notes

- **products.csv not found.** The prompt attached `Downloads\products.csv`, but the file isn't there (checked 2026-12-10). The products in this build are the 8 in the owner's file.
- **Photos** (**assumed**): the 13 photos built into the owner's file, used as they are (originals in `private/photos/`, not committed). Where they come from isn't known; the template rules allow only licensed photos, never AI-generated ones. The owner should say if any of them can't go on the library.
- **The alternative palettes** (**assumed**): a template ships 3–4 palettes and the file has one, so navy, olive and brown were added for Store Setup (template/colors.json). The original palette is the file's.
- **Layout values** (**assumed** from the file): card ratio 4/5, section space 80px, radius 0.
