# Reviews: مكتبة البري (El Barry Library)

Every time the client or the owner sees work, log it here: what they saw, what they said, and what we changed. Two review rounds are included after the direction pick (proposed rule P2).

## Direction — 2026-12-07

- **Asked for:** one simple direction, chosen by us, "exactly like" https://www.thebookhome.com (BRIEF.md, "Taste").
- **Shown:** `mockups/home-v1.html` and `home-v1-1440.png`, `home-v1-390.png`, `home-v1-320.png`. Red and cream from the logo, Cairo and Tajawal, and the store's 4 books on the native card.
- **Checks:**
  - colours: check-colors, 0 fail;
  - type: check-type, passed;
  - lint of the template markup: 0 fail, 0 warn;
  - screenshots at 1440, 390 and 320: no sideways scroll, no broken images. The only English is the store's "EGP".
- **Answer:** not approved. The owner sent their own prototype instead (round 1).

## Round 1 — 2026-12-07

- **Shown:** v1 (above).
- **Their list:**
  1. «اعمل ده بظبط» ("make this exactly"), with their own HTML prototype of the home page (kept in `private/`, not committed). It shows:
     - a header with the logo, a search field, wishlist, cart and login, and a red category bar;
     - a hero of three panels: red cover grids at both sides and a cream banner in the middle («رحلتك مع القراءة تبدأ من هنا», a book-cart drawing and a yellow «إضغط هنا» button);
     - four book rows with coral «خصم» ribbons, wishlist hearts and «المزيد» buttons, on a grey wave;
     - six cream category banners with large red names and drawings;
     - a «تصفّح بالسعر» box, a «التصنيفات الرئيسية» box, and a cream footer with socials, payment chips and «Made with Glowply».
- **Done:** mockup v2 (`mockups/home-v2.html`, `home-v2-1440.png`, `home-v2-390.png`, `home-v2-320.png`; side by side with the prototype in `private/compare-prototype-v2-1440.png`, not committed).
  - **Taken from the prototype:**
    - its colours: red #AF0E17, cream #F6EBD6, yellow #F5B700, text #444, footer cream;
    - a rounded Arabic display face for headings (Baloo Bhaijaan 2, the closest offered font to its Lalezar);
    - the header with labelled icons and the red category bar;
    - the three-panel hero, with the wavy pattern, the stripes and dashed circle, and the hexagon banner;
    - the book-cart drawing and the yellow button;
    - boxed section titles, the grey wave behind the rows, the slider arrows and «المزيد»;
    - the cream category banners with their drawings and the red corner circle;
    - the price and categories boxes, and the scalloped cream footer.
  - **Not taken, because the store doesn't have it or it would be a claim nobody has made:**
    - the categories the store doesn't have (كتب أطفال، رعب، رومانسي، تطوير الذات، تربية and the long list in the footer);
    - «إصدارات مكتبة البري» (says they publish books), «الأكثر مبيعًا» (no sales data), «ترشيحات مكتبة البري» (no featured books), the notebooks row (no notebooks);
    - the hero slides' offers, and the made-up books and prices in the cover grids;
    - kids' books, stationery and delivery in the footer line;
    - price steps of 30, 50 and 80 EGP, which would open empty pages (the books cost 100–150): 100, 150 and 200 instead.
  - **Not taken, because the template rules don't allow it:**
    - Lalezar (not an offered font);
    - hand-made book cards and «خصم X%» ribbons: the native card is used, with the store's own «تخفيض!» badge;
    - the hero carousel (one static banner);
    - wishlist hearts, the currency and flag switcher, the WhatsApp float, back-to-top, the typed payment chips, the typed social links and «Made with Glowply»;
    - the burger drawer on phones (the category bar scrolls sideways);
    - the inline search field (a search icon opens the search);
    - 21 px section titles (the template's section-title size is used).
  - The two rows are «أحدث الإصدارات» (newest) and «عروض مكتبة البري» (on sale): both true by construction, and both show the store's 4 books today.
  - «إضغط هنا» is spelled «اضغط هنا».
- **Checks:**
  - colours: check-colors, every palette ok (1 warning on the original: inverse text on surface, 6.80);
  - type: check-type, passed;
  - lint: 0 fail, 0 warn;
  - screenshots at 1440, 390 and 320: no sideways scroll, no broken images, only "EGP" in English.
- **Answer:** approved. "Approved, build it" (2026-12-07). Built on glowplylibrary.com as template `elbarry-library`.

## Round 2 — <date>

- **Shown:**
- **Their list:**
  1.
- **Done:**
