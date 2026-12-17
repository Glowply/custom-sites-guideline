# Owner notes

What the owner has told an AI while working, kept so the next AI knows it (OWNER-RULES rule 5). **Read this at the start of every session.** If you have a memory of your own, save these there too.

**Adding a note:** whenever the owner gives a note, correction or preference, add it here in the same session, newest first: the date, the client (or "all"), the note in the owner's words (any language), and how to apply it. Commit it and push that commit (the owner's standing OK, rule 5), after checking that no `private/` file, contact detail or login is in it. A newer note beats an older note or rule: say so in the note.

Notes that became standing rules are marked **→ rule N** (OWNER-RULES.txt).

---

## 2026-12-17 — عطور: the four perfume sites (`abeer-perfumes`, `atheer-perfumes`, `dar-aloud`, `sakina-home`)

- **Make sure they work when a client imports them, and publish them in the picker.** «ممكن تتاكد انهم شغالين عشان لما العميل يعملهم import في موقعه وعايزه تنشرهم في glowply websites» (2026-12-17). How to apply:
  - Before a template goes into the picker, check what a store's import would bring. `clients/otour/build/guideline/tools/export-audit.php` covers links, parts and photos. `tools/as-store.js` shows a page without the template site's own settings, which is how its colours arrive on a store.
  - **Correction to the 2026-12-12 note below:** a store import does **not** rewrite full library addresses (BUILD-NOTES.md). Link with `[breakdance_dynamic field='home_url']/…`.
  - The four were switched on in the picker at 11:22 UTC that day, outside the AI's session. The check then found that their colours don't come along on an import: they use the builder's new colour system, and no store import writes its settings yet. The owner was asked whether they stay on in the meantime and gave no answer; they stayed on.
- **Move the four onto the five-colour palette.** Asked whether to give the section colours to the scheme classes or to move to the five-colour palette the other active templates use, the owner chose "Five-colour palette" (2026-12-17). The owner had earlier asked why the colours don't import with the global settings, and why the section CSS isn't simply inside Breakdance. How to apply:
  - **Newer than the 2026-12-12 notes and the builder's template rules:** for these four, template-guideline `ship-now/SHIP-NOW.md` wins. Colours come only from the five `--bde-palette-*` entries and the page background, through `global-settings.json`. There's no colour, type or layout seed, no `--store-*` token and no `store-scheme-*` class.
  - Keep each site's four palettes as the original plus three numbered sets, and its look as close to the rebuild as the five colours allow.
  - Fonts come from the global settings, one of SHIP-NOW's approved pairs.
  - The library demo must show what a store gets after an import: no colour record, no scheme CSS, no storefront stylesheet.

## 2026-12-13 — عطور: the four perfume sites (`abeer-perfumes`, `atheer-perfumes`, `dar-aloud`, `sakina-home`)

- **Any photo a merchant uploads has to work and look good; no photo slot may need a set size.** «هو ينفع تدخل علي القوالب تعدلهم عشان اي عميل يستورد القالب ميكونش محتاج صور بمقاسات معينه زي صوره الهيرو لانها كبيره جدا والعميل هيبقي محتاج يجيب صوره نفس المقاس انا مش عايزه كده عايزه اي صورة يحطها تنفع ويبقي شكلها حلو» (2026-12-13). Applies to every template, not only these four.
  - Every photo fills a fixed-shape frame with `object-fit: cover`. The frame never takes its size from the photo.
  - Keep frames between 4:5 and 1:1 where the design allows. Portrait phone photos and square packshots then both lose little to the crop; very tall or very wide frames crop most photos badly.
  - Put `--store-surface` behind every photo, so a transparent or white-background packshot sits inside the design's frame instead of floating.
  - Before calling a template done, swap every photo for a 16:9 photo, a 9:16 photo and a transparent packshot, at 1440 and 390.
- **Don't clear the test store; use another one.** I asked what to do about two products on donotremovetest that the real-store check didn't make («GLO-268 …», added 2026-11-26). The owner answered «Use another store» (2026-12-13).
  - Leave donotremovetest's products alone.
  - Run the real-store check on a different test store that the owner names. None is named yet, so ask; never pick a client's store.
  - **Skipped for now.** Asked which test store to use, the owner answered «Skip it for now» (2026-12-13). The four perfume sites stay inactive in the picker without the real-store check. Don't run it, and don't ask for a store again, until the owner brings it up.

## 2026-12-12 — عطور: the four perfume sites (`abeer-perfumes`, `atheer-perfumes`, `dar-aloud`, `sakina-home`)

- **Everything has to work after a client imports it.** «هي المنتجات كل ما ادوس عليها مش شغاله كان مفيش منتجات واتاكد ان كل الزراير شغاله وكل حاجه شغاله عشان لما عميل يعمل ايمبورت يكون كل حاجه شغاله عنده» (2026-12-12). How to apply:
  - Click every link and button on every page, as a shopper, before calling a design done. A category that opens empty counts as broken.
  - A store import brings no products or categories. (This line also said the import rewrites the library's addresses to the store's own. That was wrong: corrected 2026-12-17, note above.) Category addresses therefore have to come from the category names (rule 8), and nothing may link to one product.
- **Follow the template guideline.** «https://github.com/Glowply/template-guideline امشي علي الجايد لاين دي» (2026-12-12). Asked whether that means a full rebuild of the four sites to the guideline, the owner chose "Full guideline rebuild". Asked where the 3–4 palettes come from, the owner chose "You design them". How to apply:
  - **Newer than the 2026-12-10 note below:** for these four sites the guideline now wins over «متغيرش اي حاجه». The prototype stays the visual reference wherever the guideline allows it.
  - Rebuild each site to the guideline:
    - colour, type and layout seeds;
    - 3–4 palettes per site, the first the prototype's own, the others designed from its colours and passed by the colour checker;
    - fonts from the catalogue, so أَثير's Amiri becomes Markazi Text;
    - store-scheme sections, the native product card, the logo element;
    - category menu and tiles from the store's own categories;
    - links only to the shop and pages every store has, no `#`;
    - empty states on every row.
  - Then turn each site's import switches on, add its picker entry inactive with its thumbnail, and run the real-store check (guideline OWNER-RULES 2 and 7). Nothing is activated in the picker without the owner's sign-off.

## 2026-12-11 — All (the owner's HTML prototypes of fashion stores)

- **Build each prototype as its own library site, exactly as it is.** «اعمل المواقع دي كلها · كل بروتوتايب اعمله موقع لوحده وضيفه في GLOWPLY LIBRARY · متغيرش اي حاجه اعمل البروتوتايب زي ماهو» (2026-12-11, with seven HTML prototypes and the simple, one-direction prompt). How to apply:
  - **One site per prototype.** Each becomes its own subsite, `glowplylibrary.com/<slug>/`. Its sample catalogue is made from the prototype's own photos, product names and prices.
  - **Change nothing.** The prototype's stylesheet, fonts, colours, wording, sections and script go in as they are.
  - **Where the Glowply template rules ask for something else, the prototype wins.** Examples: offered fonts only, the native product card, the site logo element, no wishlist or newsletter. List each difference in the client folder's REVIEWS.md.
  - **Seeds:** the colour and type seeds still carry the prototype's colours and fonts, for the store pages.
  - **What the prototype doesn't show** (store pages, the cart drawer) is the platform's default under the prototype's header and footer.
  - **Tooling:** `tools/proto-site/`. The prototype files stay in each client folder's `private/`.
  - **Newer than El Barry:** this beats the El Barry note below (2026-12-07). There, the session prompt made the template rules win over the owner's prototype. Here the owner said to change nothing, so the prototype wins.

## 2026-12-10 — عطور: four perfume prototypes (`abeer-perfumes`, `atheer-perfumes`, `dar-aloud`, `sakina-home`)

- **Each prototype is its own library site, built exactly as it is.** «اعمل المواقع دي كلها، كل بروتوتايب اعمله موقع لوحده وضيفه في GLOWPLY LIBRARY، متغيرش اي حاجه اعمل البروتوتايب زي ماهو» (2026-12-10, with four HTML prototypes: عبير, أثير, دار العود, سكينة, in the simple one-direction prompt). How to apply:
  - The owner's prototypes are the approved designs: there is no mockup round of our own. Log the owner's words as the approval in REVIEWS.md.
  - One new subsite per prototype, `glowplylibrary.com/<slug>/`, like El Barry.
  - Keep the prototype's look, sections, wording, colours, fonts and photos. This newer note beats the template rules where they disagree (as in the Rona note, "follow it exactly"); list every rule it overrides in the client's README, and every claim the prototype makes that a merchant must confirm.
  - Make it work as a store behind the same look: the prototype's products and categories as sample content on the library, product rows and category tiles as loops bound to them, a real cart.

## 2026-12-07 — مكتبة البري / El Barry Library (elbarry-library.myglowply.com, template `elbarry-library`)

- **A reference site, exactly.** «عايزه اعمل زي الموقع ده بظبط https://www.thebookhome.com» (in a prompt that also asked for a simple store built under the library's template rules). v1 took that site's look and layout (red, white and cream, outlined section titles, a red panel beside the newest books, cream category banners, a price row, a cream footer). It left out its content and brand, its sliders and animation, and anything the store doesn't have (BRIEF.md, "Taste").
- **Make the owner's own prototype exactly.** «اعمل ده بظبط» (with an HTML prototype of the home page in the logo's red, cream and yellow, Lalezar headings, a three-panel hero, four book rows, six category banners and a cream footer). This beats the thebookhome.com note: the owner's prototype is now the reference. v2 follows its colours, layout, decoration and wording. Two things still win, because that session's prompt said so ("the Glowply template rules … win over the repo"; "never invent a claim about the client"):
  - the template rules: native card, offered fonts, no wishlist, carousel, burger drawer or typed payment chips;
  - the store's real content: only its 2 categories, no publisher, best-seller or featured rows, and no offers or delivery lines nobody gave.

  List every difference for the owner in REVIEWS.md, split into "the store doesn't have it" and "the template rules don't allow it", so they can lift a template rule if they want. The prototype's drawings can be reused: they're in `clients/elbarry-library/content/art/` as standalone SVGs. The prototype itself stays in `private/`.
- **v2 approved.** "Approved, build it" (2026-12-07): build the library template `elbarry-library` from mockup v2, then import it into the client's store.
- **A template is its own library site, with the store's books and categories on it.** «انت ضيفت الموقع فين عشان مش لاقياه في glowply library, و عايزاك تضيف المنتجات اللي في الموقع ده https://elbarry-library.myglowply.com/ وتظبط الكاتجوريز» (2026-12-07, after the build went onto a page of the library's main site). How to apply:
  - The owner looks for a client template as its own subsite, `glowplylibrary.com/<slug>/`, like 7s-digital-book, rona and the others. A page on the main site (blog 1) can't be found there, so build on the subsite.
  - Put the client's real books on that library site: names, prices, sale prices, covers and categories, read from the store.
  - Set up the categories with their images showing (rule 8).
  - This is library only: a template import carries no products (the Huda note).

## 2026-12-01 — 7S Digital Book (7s-digital-book.myglowply.com, template `7s-digital-book`)

- **Import the library build into the client's store.** "import it into the client's store" (with SSH to the library and to the client's store, no "test or live" line). Staged first, as the Rona note says: everything imported switched off, then switched on with the owner's OK (`clients/7s-digital-book/import/README.md`).
- **Switch it on now.** Asked whether to switch the staged design on: "Switch on now". The Souq templates are switched off, not deleted; `switch-off.php` undoes it.
- **Create the design's categories and move the books.** Asked whether to create «كتب الإنجليزي» and «كتب البيزنس» on the client's store: "Create both, move books". Rule 8 applies after all: the 2026-11-30 "never add categories" came from that session's prompt and doesn't carry over. The 4 English books and the business book move into them from «Uncategorized» (each book's old categories are recorded); the merchant's own «7s» and «7s Digital Book» stay as they are.
- **Whole-pound prices.** "Yes, 0 decimals": `woocommerce_price_num_decimals` 0 on the client's store, as on the library.
- **The client's WhatsApp material: add the missing book, and the WhatsApp and social links.** "these are text sent on whatsapp by the cusomer, please add any product that isnt already added, also he sent whatasapp and social media links" (with the logo, five book photos, descriptions, six prices without names, Facebook, Instagram and a WhatsApp number). Only «50 Rules & 500 Examples» was missing: added in «كتب الإنجليزي» with the client's photo and words, 499 before, as a **draft until the owner gives its price**. 300Sentences had no description and got the client's; the other books keep theirs. The logo is now the gold 7S mark cut out of the client's logo (transparent PNG, `clients/7s-digital-book/content/7s-logo-mark.png`). The WhatsApp number, Facebook and Instagram are in Glowply's site settings, and Social Icons are in the 7S footer. The number stays out of the repo (rule 3; it's in `private/contact.json`).
- **50 Rules & 500 Examples costs 299.** Asked its sale price: "299". Published at 299 against 499.
- **Keep the prices already on the site.** Asked which book each of the six prices belongs to: "you can look at the site I think most of them already added". Existing prices are not changed; the prices are sale prices against the 499/399 before-price ("Sale price, keep 499/399").

## 2026-11-30 — all

- **The repo has to tell the AI what it can do on a customer's site.** "does it in this repo, tell the AI what he can do on customers site? like abilities and stuff" (2026-11-30). It didn't: the repo said how to run an ability but never what a store offers or where the edges are. [ABILITIES.md](ABILITIES.md) now holds it — the `GLOWPLY_ALLOW_AGENTS` switch, the 74 abilities grouped by job (37 read, 37 write), what abilities can't do and what to use instead, and the never-on-a-client-store list — and `tools/ssh-abilities.sh` lists what one store actually registers. Read it before a store build, and keep it current when Breakdance or builder-patch changes what exists.

## 2026-11-30 — Yomna store (yomna-store.myglowply.com, template `yomna-store`)

- **The hero exactly like the owner's reference, and a better categories section.** "ممكن بس السكشن الهيرو تخليه بالشكل ده بظبط وتحسنلي شكل سيكشن الكاتجوريز" (2026-11-30, with a hero picture: light ivory with big soft arches behind the text, a wine band at the far edge, a large photo of a wine velvet abaya with gold embroidery under a thin gold arch line, two close-up photos beside it with arched corners, «كولكشن الشتاء» between two short lines, the title, the lead and a wine button). Mockup v2 follows it exactly, with the reference's own photos cut from the picture (as for Huda), and its wording («الشتاء»; its «ملافع» typo stays «ملاحف»). The categories section is redesigned in the same look (arched photos with a thin gold arch line). The rest of v1 is unchanged. Show the mockup before building.

## 2026-11-30 — 7S Digital Book (7s-digital-book.myglowply.com, template `7s-digital-book`)

- **v4 approved.** "Approved, rebuild it" (2026-11-30): rebuild the library template from mockup v4 (on-sale books and the catalogue band).
- **A product section like the owner's reference after the categories, and another product section with a different look.** "ممكن تعمل السكشن ده بعد سكشن الكاتجوريز وتضيف سكشن تاني للمنتجات بس يبقي بشكل مختلف" (2026-11-30, with an English "Trending now / Bestselling E-books" section: text block with a small label, big title, lead and a dark pill button, beside three book cards with a heart, author, star rating, price and cart icon). Mockup v4: the reference section shows the books **on sale** («كتب بسعر أقل»), not best-sellers (the template rules allow no best-sellers row until Glowply can hide it before anything has sold, and there's no sales data to back the claim); "join millions of readers", ratings and authors are left out (not true or not on the store), and the cards are Glowply's native card (template rule), so no heart (there is no wishlist). The second, different section is a navy band with the whole catalogue on a light panel. Show the mockup before rebuilding.
- **v3 approved.** "Approved, rebuild it" (2026-11-30): rebuild the library template from mockup v3 (the reference categories section).
- **The categories section like the owner's reference.** "قسم الاقسام عايزه يبقي بالشكل ده" (2026-11-30, pointing at the two square category tiles, with an English "Explore categories / Find your next read" section: a gold pill badge, a title with a gold part, a lead, a "view all" link at the inline-end, and six white cards, each an arched photo with a thin gold arch line, the name and an arrow). Mockup v3 follows it in Arabic with the store's own categories (two today), not the reference's six (Self-help, Fiction… are not what the client sells); the gold title text is a darker gold extra (`store-x-gold-text`) so it stays readable on the light section. Show the mockup before rebuilding.
- **v2 approved.** "Approved, rebuild it" (2026-11-30): rebuild the library template from mockup v2 (the reference hero, navy and gold).
- **The hero like the owner's reference, its colours on the whole site, in Arabic.** "غيرلي شكل الهيرو خليه كده بس بنفس الاللوان اللي في الصوره وغير الوان الموقع بناءا عليه و طبعا يكون بالعربي" (2026-11-30, with an English "7S Digital Book Catalog" hero mockup: dark navy, a gold pill badge, a big serif title with a gold part, a gold subtitle, a gold pill button and an outlined one, three icon features, the books-and-tablet photo; plus that photo alone). Mockup v2 follows its layout, navy and gold, in Arabic, with the photo the owner sent; the site palette is rebuilt from navy and gold. Its three features («Instant download», «Read anytime», «Secure & safe payment») are claims nobody has confirmed for this client, so v2 shows three true facts about the books instead; restore them only when the client confirms (P4). Show the mockup before rebuilding.
- **Approved.** "Approved, build it" (the one mockup, `clients/7s-digital-book/mockups/`).
- **Look at the client's store for the products and categories.** "ممكن تدخل علي لينك الويب سايت عشان تشوف المنتجات المنتجات الديجيتال والاقسام" (with the simple, one-direction prompt). Read the store itself (public Store API, read-only) for the digital products, prices, photos and categories, and design around them: `clients/7s-digital-book/content/PRODUCTS.md`. The store had 5 books in one category («Uncategorized»); the mockup suggests two categories from the client's own banners, and the prompt's "never add categories on the client's store" wins over rule 8 for this import.

## 2026-11-29 — Huda / Malmas (glowplylibrary.com/huda/, template `huda`)

- **Make the home page like a reference picture, handmade, in Arabic.** "ممكن تدخل هنا علي الموقع ده https://glowplylibrary.com/huda/ وتغيره لكده بس انا عايزه الورد اللي في الهيرو يبقي هاند ميد وطبعا بالعربي والاقسام بالعربي هو موقع هاند ميد" (with a "Bloom & Petal" florist home page: split hero with a big flower photo, round category photos, a bestsellers panel, a testimonial, a stats row, a closing band, a light footer, thick burgundy rules between bands). Follow the reference's layout and look; the hero photo is the client's own handmade bouquet, never a real-flower or generated photo; all copy and categories in Arabic. Still no invented claims: the testimonial became a brand note signed «ملمس», the "10k+ customers / same-day / fresh daily" stats became the three categories, "bestsellers" became the newest products («مختارات ملمس»). Overrides of the template rules are listed in `clients/huda/build/README.md`.
- **Give the sample products prices.** "Yes, add prices" (2026-11-29, asked whether the 8 price-less sample products should get sample prices so the cards look like the reference). Done on the library only: bags 480–650, candles 150–220, bouquets 750–850 EGP (`clients/huda/build/prices.sh`). They were empty before; a template import carries no products.
- **Products instead of the brand note, two more product sections, and the reference's hero.** "بدل الجزء ده بمنتجات مثلا او اي حاجه تانيه ضيف 2سكشن منتجات واعمل الهيرو ده بدل اللي موجود حاليا" (2026-11-29, pointing at the brand note and three category items under the round categories, and at the reference's hero). The note area became a second product panel («هدايا على ذوقك»); two category sections were added (شنط and شموع, each a big category photo beside its products, linking to the category); the hero now matches the reference (framed photo with margins and a shadow). When asked which photo, the owner chose "Crop the reference photo": the hero photo is the vase of flowers cut from the owner's reference picture and upscaled (`clients/huda/build/content/hero-vase.jpg`). This newer note replaces the earlier hero photo (the client's bouquet) for Huda.
- **The hero exactly like the owner's mockup.** "خلي الهيرو كده" (2026-11-29, with a photo of handmade chenille flowers in a pink floral vase and a hero mockup: the photo in an arch with a thin arch outline, a soft leaf shadow on the cream background, the same Arabic text, a pill button). Done: the arch photo is cut from the mockup (it shows the flowers on a light background), the leaf shadow is drawn as a transparent PNG, the button is a pill. Replaces v3's vase hero. When the owner sends a mockup of their own, take its photo and look from the mockup itself.

## 2026-11-28 — Ravox (ravox-brand-shoes.myglowply.com, template `ravox`)

- **A reference site to follow.** "https://soledemo.markatty.store/ اعمل زي الموقع ده" (with a "simple, no animation, no effects" brief). Take the reference's look (colours, dark hero with a big product photo, bold type, rounded photos) into the simple layout; leave out what the brief or the template rules exclude (stickers, animation, timers, English, invented claims), and say in BRIEF.md what was taken and what was left.
- **We can make the logo.** "وممكن تعمله لوجو": when a client has no logo, make a simple one (a wordmark plus an icon), outlined SVG and transparent PNG in `content/logo/`. The template doesn't carry it: it goes in the store's logo setting.
- **Approved.** "Approved, build it" (the one mockup, `clients/ravox/mockups/`).
- **Then: make it like the reference itself.** "https://soledemo.markatty.store بس انا عايزه يبقي زي ده" (after seeing the simple build). This newer note beats the earlier "simple, one direction, no effects" level for Ravox: follow the reference site's look and section order, in Arabic, with the client's content. Still never invent claims (no countdowns, limited pairs, free-shipping thresholds, warranties), and list every template rule the reference look overrides in `ownerOverrides`. Show a new mockup before rebuilding.
- **The client's own logo, its colours, and motion like the reference.** "بص ده اللوجو فا اعمله بالالوان دي وعايزاه يبقي بيتحرك زي الويبسايت ده https://soledemo.markatty.store هل انت متقيد بقيود عشان متعملش زيه" (2026-11-29, with the RAVOX KICKS logo: black lettering shaped like a sneaker, a red sole). Use the client's logo (it replaces the one we made), recolour the design to the logo's black, red and white, and animate the site like the reference. This newer note lifts the earlier "no animation". Answer to the question: the only limits kept are no invented claims and what a template can't carry (the reference's 3D viewer and colour/size picker); motion respects visitors who ask for reduced motion.
- **The branded models are genuine.** "They're genuine" (2026-11-29, about the catalogue's Nike, Adidas, Puma, Hoka, Skechers and Balenciaga models): the owner confirms they are genuine products the client may sell. Added to the library under the catalogue's names, with no «original» or other claims. They are sample content on the library only; a template import carries no products.
- **Put the catalogue's products on the site, replacing the others, with any prices.** "ممكن تحط المنتجات دي" (with the client's PDF catalogue), then "ممكن تبدل كل المنتات اللي موجوده في الموقع للمنتجات اللي في الملف وحط اي اسعار" (2026-11-29). Done on the library: the client's 7 Ravox models with placeholder prices; stand-ins drafted. Models carrying other brands' names and logos (Nike, Adidas, Puma, Hoka, Skechers, Balenciaga) were not added: ask the owner whether they're genuine and allowed before listing any.
- **v3 approved.** "Approved, rebuild it" (2026-11-29): rebuild the library template from mockup v3 (the client's logo, black/red/white, motion).
- **v2 approved.** "Approved, rebuild it" (2026-11-29): rebuild the library template from mockup v2.

## 2026-11-28 — all clients

- **Keep the notes in the repo.** "Add a rule to the repo to instruct any AI connected to the repo to create a memory that any notes taken by the user using the AI be pushed to the repo, to instruct the next AI connecting to the repo … and to always update the repo with notes from the user." → rule 5
- **Never delete the merchant's products or categories.** "Should not ever ever ever delete any products or categories created by the merchant on his own website." Not empty ones, not ones that look like duplicates or tests. → rule 6
- **Menus are not Global Blocks.** "Not using global blocks in menus." Build menus with the builder's Menu element. → rule 7
- **A design's categories come with it.** "Import the categories set in the design library design if [it] should." When a library design's menu or tiles use categories the store lacks, create them with the design's exact names and the merchant's own photos. → rule 8

## 2026-11-28 — Rona (rona.myglowply.com, template `rona`)

- **The menu broke on phones; make it a real menu.** "المنيو بايظه شويه وممكن تخليها مينو مش جلوبال بلوك." The header's category loop (a Term Loop repeating a Global Block) overlapped on phones. Now a Breakdance Menu element with «المزيد» and a burger on phones. → rule 7
- **Category names are the owner's.** «عيش وعجين» became «عيش ومعجنات», and the owner added مصنعات، لحوم بلدي، منتجات فلاحي، منتجات المطبخ البيتي، الحلويات والبسكوتات. Use the owner's names exactly; keep categories you weren't asked to remove.
- **Create the categories on the store, with images, and make them show.** "ممكن تدخل وتعمل الكاتجوري وتحط الصور وتخليها تظهر في الاقسام." Done with the client's photos already in the media library (no new media), products put into categories by their names, tiles raised to show all filled categories. → rule 8
- **When the owner sends a reference, follow it exactly.** "عايزه الهيرو زي الصوره دي بظبط." The owner's explicit request beats the template rules: build it as asked, list each rule it overrides in the design's `ownerOverrides` (`clients/<slug>/mockups/template-inputs.json`), and tell the owner once what each override means; don't keep refusing.
- **The owner can change the client's text.** "بدل مجمدات وبهارات خليها متجر رونى": the hero title became the store name.
- **Make a mockup the owner can open anywhere.** The mockup HTML didn't load in the file preview (photos in another folder). Always also give a self-contained page (photos built in) or a link.
- **Going live: staged first.** When the owner gives store access without saying how, import with everything switched off, show that visitors see no change, then switch on the owner's OK (`clients/rona/import/README.md`).
