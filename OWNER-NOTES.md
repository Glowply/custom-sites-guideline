# Owner notes

What the owner has told an AI while working, kept so the next AI knows it (OWNER-RULES rule 5). **Read this at the start of every session.** If you have a memory of your own, save these there too.

**Adding a note:** whenever the owner gives a note, correction or preference, add it here in the same session, newest first: the date, the client (or "all"), the note in the owner's words (any language), and how to apply it. Commit it and push that commit (the owner's standing OK, rule 5), after checking that no `private/` file, contact detail or login is in it. A newer note beats an older note or rule: say so in the note.

Notes that became standing rules are marked **→ rule N** (OWNER-RULES.txt).

---

## 2026-11-29 — Huda / Malmas (glowplylibrary.com/huda/, template `huda`)

- **Make the home page like a reference picture, handmade, in Arabic.** "ممكن تدخل هنا علي الموقع ده https://glowplylibrary.com/huda/ وتغيره لكده بس انا عايزه الورد اللي في الهيرو يبقي هاند ميد وطبعا بالعربي والاقسام بالعربي هو موقع هاند ميد" (with a "Bloom & Petal" florist home page: split hero with a big flower photo, round category photos, a bestsellers panel, a testimonial, a stats row, a closing band, a light footer, thick burgundy rules between bands). Follow the reference's layout and look; the hero photo is the client's own handmade bouquet, never a real-flower or generated photo; all copy and categories in Arabic. Still no invented claims: the testimonial became a brand note signed «ملمس», the "10k+ customers / same-day / fresh daily" stats became the three categories, "bestsellers" became the newest products («مختارات ملمس»). Overrides of the template rules are listed in `clients/huda/build/README.md`.
- **Give the sample products prices.** "Yes, add prices" (2026-11-29, asked whether the 8 price-less sample products should get sample prices so the cards look like the reference). Done on the library only: bags 480–650, candles 150–220, bouquets 750–850 EGP (`clients/huda/build/prices.sh`). They were empty before; a template import carries no products.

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
