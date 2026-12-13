# Brief: عطور (four perfume store designs)

**Status:** library only. Rebuilt to the template guideline on 2026-12-12 (owner: «امشي علي الجايد لاين دي», full rebuild); in the template picker, inactive until the owner signs off (README.md)
**Library sites:** one per prototype, on glowplylibrary.com (see README.md)
**Client's store:** not given (the prompt's store and import lines were left as placeholders)

The owner sent four HTML prototypes of perfume store home pages and asked for each to be built, unchanged, as its own Glowply Library site (2026-12-10, OWNER-NOTES.md). The prototypes say of themselves: "Store name, products and prices are sample content." So these are store designs for a perfume client, with sample names, products and prices. The originals are in `private/` (they hold licensed stock photos; never committed).

| # | Prototype | Store name in it | Template id / library site |
|---|---|---|---|
| 1 | `01-fragrances-perfumes.html` | عَبير — متجر عطور | `abeer-perfumes` |
| 2 | `02-luxury-perfumes.html` | أَثير — عطور فاخرة | `atheer-perfumes` |
| 3 | `03-arabic-oriental-perfumes.html` | دار العود — عطور شرقية | `dar-aloud` |
| 4 | `04-home-fragrances.html` | سَكينة — عطور المنزل | `sakina-home` |

## Must know

- **What they sell:** perfumes (1, 2), oud, bakhoor and musk (3), home fragrance (4). The products, sizes and prices are the prototypes' sample content.
- **Who buys:** not given.
- **Country and currency:** Egypt, EGP (the prototypes price in ج.م). *Assumed.*
- **Payment, shipping, returns:** not given. The prototypes mention cash on delivery, free shipping above a threshold, free gift wrapping, delivery within 48 hours, testers before buying. None of these was confirmed: see "Claims" below.
- **WhatsApp, social links:** not given (the prototypes link to "#").
- **Pages:** the prototypes show the home page only. The shop, category and product pages and the cart are built in the same look so every link works. *Assumed.*
- **Products CSV:** the prompt mentions `products.csv`, but no such file was found in Downloads, Desktop or Documents. The products on each site are the ones in its prototype. *Assumed.*
- **Which category each product is in:** the prototypes don't say. Chosen in `build/sites.php`. *Assumed.*
  - عَبير: from the product's name and note.
  - أَثير: from each card's concentration note (إكستريه / أو دو بارفان / أو دو تواليت). «منتصف الليل» is the one أو دو تواليت, a category with no tile; «عود ملكي» is under its section's label «عطر الموسم»; «صندوق المخمل» is also in صناديق الهدايا.
  - دار العود: from each card's note (دهن عود, عطر شرقي, مسك, مبخرة, بخور) into the six category tiles. «بوكس الهدية» (the gift box section's offer) is in بوكسات الهدايا. The hero's «مبخرة الشمعدان 1,250 ج.م» stays plain text, as in the prototype: it is not a product and links nowhere.
  - سَكينة: from each card's note (شمعة / فوّاحة) into الشموع المعطّرة or الفوّاحات; the two sets (طقم الكهرمان, جرار الكهرمان) also in أطقم الهدايا, a category with no tile that the menu's «الهدايا» opens. «فوّاحة الكهرمان», the hero's best seller at 780 ج.م, is a sample product with the hero's photo. The room cards open the shop.
- **Sample products for categories the prototypes sell nothing in** (library only, so a click on the tile shows a product; 2026-12-12). Names and notes are the tile's own words; the prices are ours. *Assumed.*
  - عَبير: «مجموعة الاكتشاف» (5 samples) is a set, so it is also in أطقم الهدايا.
  - أَثير: «زيت عطري», «تركيبة بلا كحول», 2,600 ج.م, the الزيوت العطرية tile's photo.
  - سَكينة: «رذاذ الغرف» (معطّر للغرف والمفارش) 350 ج.م, «فوّاحة كهربائية» (جهاز تعطير) 1,450 ج.م and «أعواد البخور» (بخور منزلي) 280 ج.م, each with its tile's photo.
- **Links the prototypes leave as "#":** menu and buttons go to the shop or a category (`build/sites.php`); none goes to one product, which a store import wouldn't bring. Help pages, social accounts and أَثير's «قصتنا» stay "#": there is no such page. *Assumed.*

## Taste

- The prototypes' look: their colours, fonts, photos, section order and shapes (arches, photo tiles, word bands).
- Level asked in the prompt: simple, clean, no animation or effects.
- Since 2026-12-12 the template guideline wins where the two differ (the owner's call), so the sites no longer match the prototypes exactly (README.md, "Where a site differs from its prototype").

## The guideline rebuild: choices made (2026-12-12)

- **Palettes:** the owner asked me to design them («You design them»). Each site has its prototype's colours plus three sets, all passing the guideline's colour check (`template/<slug>/colors.json`). Names stores see: *Assumed.*
  - عَبير: وردي وعنابي (the prototype), كحلي, زيتوني, فحمي.
  - أَثير: أسود وذهبي (the prototype), عنابي, زمردي, كحلي ملكي.
  - دار العود: عود وذهب (the prototype), عنبري, كحلي, زيتوني.
  - سَكينة: مريمية (the prototype), رملي, أزرق رمادي, لافندر.
- **Fonts:** each prototype's own pair, except أَثير's headings: Amiri isn't offered in Store Setup (the guideline lists it as measured, not offered), so they use Markazi Text, the serif Glowply's Classic pair moved to. *Assumed.*
- **Picker names and categories:** «عَبير · عطور», «أَثير · عطور فاخرة», «دار العود · عود وبخور» (ecommerce, fashion, like the library's other perfume templates) and «سَكينة · عطور البيت» (ecommerce, homedecor). *Assumed.*
- **Left out because the guideline forbids them:** the top bars, the newsletter, the favourite hearts, the payment line, the prototypes' claims (below) and their motion (the word bands stand still). *Rule.*
- **Left empty for the merchant:** the footer's social and policy slots (no accounts or policy pages were given). *Assumed.*
- **Hero and section copy** is rewritten in Egyptian Arabic (a guideline rule) on each prototype's themes, without its claims; only دار العود's headline «أصالة العطر الشرقي» is the prototype's own. Every button opens the shop. *Assumed.*

## Claims the prototypes make (not confirmed for any merchant)

The first build (2026-12-10) kept these because the owner asked for the prototypes unchanged. The guideline rebuild (2026-12-12) shows none of them. If one comes back, a merchant must confirm it first (proposed rule P4).

| Site | Claim | Where |
|---|---|---|
| 1 | «شحن مجاني للطلبات فوق 1,500 ج.م · الدفع عند الاستلام متاح» | top bar |
| 1 | «عطور أصلية», «عينات تجربة قبل الشراء», «تغليف هدايا مجاني», «توصيل لكل المحافظات» | hero |
| 1 | Discovery set: 5 × 5 ml for 350 ج.م, its value off the first full bottle | discovery section |
| 1 | «خصم 10% على أول طلب» | newsletter |
| 1–4 | «الدفع عند الاستلام · البطاقات البنكية · المحافظ الإلكترونية» | footer |
| 2 | «تغليف فاخر مجاني مع كل طلب · توصيل خلال 48 ساعة» | top bar |
| 2 | «تُصنع بكميات محدودة», «إصدار محدود», «قبل أن تنفد» | hero, rows |
| 3 | «تغليف هدايا مجاني في المواسم والأعياد · الدفع عند الاستلام» | top bar |
| 3 | «دهن عود أصلي», «الدفع عند الاستلام» | hero |
| 3 | Gift box from 1,200 ج.م, handwritten card | gift box section |
| 4 | «شحن مجاني للطلبات فوق 1,000 ج.م · روائح طبيعية آمنة للمنزل» | top bar |
| 4 | «شموع صويا طبيعية» | category line |
| 1, 4 | «الأكثر مبيعًا», «اختيارات عملائنا» (best sellers) | product rows; on the library they show the products marked featured |
