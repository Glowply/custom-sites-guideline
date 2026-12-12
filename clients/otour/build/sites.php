<?php
/* Per-site settings for gen.php and build.php. Everything a prototype leaves open ("#" links, which category a
   product is in) is chosen here and marked assumed in clients/otour/BRIEF.md. Placeholders: {{HOME}} {{SHOP}}
   {{ACCOUNT}} {{CART}} {{CAT:key}} {{PROD:key}}. Links not listed stay "#" (help pages, social accounts).
   A category's key is internal: its address comes from its name. Nothing links to one product ({{PROD:}}):
   a store import brings no products, so such a link would open "not found"; those buttons open the shop.
   'fill': library-only sample products for categories no prototype product belongs in (assumed). */
return [
  'abeer-perfumes' => [
    'P' => 'abeer',
    'name_plain' => 'عبير',
    // Category tiles in the prototype's order.
    'cats' => ['men-perfumes', 'women-perfumes', 'unisex-perfumes', 'samples', 'gift-sets'],
    'nav' => ['الرئيسية' => '{{HOME}}', 'العطور' => '{{SHOP}}', 'العائلات العطرية' => '{{SHOP}}', 'الهدايا' => '{{CAT:gift-sets}}', 'العروض' => '{{SHOP}}'],
    'links' => [
      'تسوّق الآن' => '{{SHOP}}', 'اكتشف عائلتك العطرية' => '{{SHOP}}', 'كل الفئات' => '{{SHOP}}', 'عرض الكل' => '{{SHOP}}',
      'اطلب المجموعة' => '{{SHOP}}',
      'عطور رجالي' => '{{CAT:men-perfumes}}', 'عطور حريمي' => '{{CAT:women-perfumes}}', 'أطقم الهدايا' => '{{CAT:gift-sets}}', 'العروض' => '{{SHOP}}',
      'تتبّع طلبك' => '{{ACCOUNT}}',
    ],
    // Assumed: the prototype shows the products without their categories.
    'product_cats' => [
      'سِحر الورد' => ['women-perfumes'], 'وردة الصباح' => ['women-perfumes'], 'جلد ذهبي' => ['men-perfumes'], 'قرنفل وعنبر' => ['unisex-perfumes'],
      'نسيم البحر' => ['men-perfumes'], 'أرز الصيف' => ['unisex-perfumes'], 'ضوء العسل' => ['unisex-perfumes'], 'في حبّك' => ['women-perfumes'],
      'مجموعة الاكتشاف' => ['samples'],
    ],
    // Products the page sells outside the rows (a button links to them). From the prototype's own words.
    // «أطقم الهدايا» holds no prototype product: the discovery set (5 samples) is a set, so it is listed there too.
    'fill' => ['add_to' => ['مجموعة الاكتشاف' => 'gift-sets']],
    'extras' => [
      ['key' => 'discovery', 'name' => 'مجموعة الاكتشاف', 'price' => 350, 'img' => '13', 'meta' => '5 عينات بحجم 5 مل'],
    ],
  ],
  'atheer-perfumes' => [
    'P' => 'atheer',
    'name_plain' => 'أثير',
    // The four bento tiles of «اختر عالمك العطري», in the prototype's order: one category each.
    'tiles' => ['extrait', 'eau-de-parfum', 'gift-boxes', 'perfume-oils'],
    // «قصتنا» has no page or section in the prototype: it stays "#".
    'nav' => ['المجموعات' => '{{SHOP}}', 'الإصدارات المحدودة' => '{{SHOP}}', 'الهدايا' => '{{CAT:gift-boxes}}'],
    'links' => [
      'اكتشف المجموعة' => '{{SHOP}}', 'ابحث عن هدية' => '{{CAT:gift-boxes}}', 'عرض الكل' => '{{SHOP}}', 'اكتشف العطر' => '{{SHOP}}',
      'المجموعات' => '{{SHOP}}', 'الإصدارات المحدودة' => '{{SHOP}}', 'صناديق الهدايا' => '{{CAT:gift-boxes}}',
    ],
    // From each card's note (its concentration). Assumed: «منتصف الليل» (eau de toilette) has no tile of its own, so
    // it gets a category without a tile (WooCommerce would file it under «Uncategorized»),
    // and «صندوق المخمل» is also a gift box.
    // «عود ملكي» is filed under its section's own label, «عطر الموسم».
    'extra_cats' => [['slug' => 'eau-de-toilette', 'name' => 'أو دو تواليت'], ['slug' => 'season', 'name' => 'عطر الموسم']],
    'product_cats' => [
      'ليل الدنيم' => ['extrait'], 'فانيلا وتوابل' => ['eau-de-parfum'], 'منتصف الليل' => ['eau-de-toilette'], 'جَنان الذهبي' => ['extrait'],
      'عاجي' => ['eau-de-parfum'], 'جلد ذهبي' => ['extrait'], 'صندوق المخمل' => ['extrait', 'gift-boxes'], 'نار في العتمة' => ['eau-de-parfum'],
      'عود ملكي' => ['season'],
    ],
    // «عود ملكي», the season's perfume: its own section sells it at 4,800 ج.م for 100 مل.
    'fill' => ['new' => [['cat' => 'perfume-oils', 'name' => 'زيت عطري', 'meta' => 'تركيبة بلا كحول', 'price' => 2600, 'img' => '05']]],
    'extras' => [
      ['key' => 'oud', 'name' => 'عود ملكي', 'price' => 4800, 'img' => '10', 'meta' => '100 مل'],
    ],
  ],
  'dar-aloud' => [
    'P' => 'daroud',
    'name_plain' => 'دار العود',
    // Category tiles in the prototype's order.
    'cats' => ['dehn-oud', 'bakhoor', 'musk', 'oriental-perfumes', 'incense-burners', 'gift-boxes'],
    // «العود» names the whole house's range: the shop.
    'nav' => ['العود' => '{{SHOP}}', 'دهن العود' => '{{CAT:dehn-oud}}', 'البخور' => '{{CAT:bakhoor}}', 'المسك' => '{{CAT:musk}}', 'المباخر' => '{{CAT:incense-burners}}', 'الهدايا' => '{{CAT:gift-boxes}}'],
    'links' => [
      'تسوّق العود' => '{{SHOP}}', 'بوكسات الهدايا' => '{{CAT:gift-boxes}}', 'كل الفئات' => '{{SHOP}}', 'عرض الكل' => '{{SHOP}}',
      // There is no box designer: the button opens the gift boxes.
      'صمّم بوكسك' => '{{CAT:gift-boxes}}',
      'دهن العود' => '{{CAT:dehn-oud}}', 'البخور' => '{{CAT:bakhoor}}', 'المسك' => '{{CAT:musk}}',
    ],
    // From each card's note.
    'product_cats' => [
      'دهن عود كمبودي' => ['dehn-oud'], 'جَنان' => ['oriental-perfumes'], 'ليالي دبي' => ['oriental-perfumes'], 'مسك الطهارة' => ['musk'],
      'مبخرة السوق' => ['incense-burners'], 'مبخرة الخزف' => ['incense-burners'], 'أعواد بخور العود' => ['bakhoor'], 'معمول الشيوخ' => ['bakhoor'],
      'بوكس الهدية' => ['gift-boxes'],
    ],
    // The gift box section sells a box «يبدأ من 1,200 ج.م» with three products and a handwritten card.
    'extras' => [
      ['key' => 'giftbox', 'name' => 'بوكس الهدية', 'price' => 1200, 'img' => '12', 'meta' => '3 منتجات · بطاقة بخط اليد'],
    ],
  ],
  'sakina-home' => [
    'P' => 'sakina',
    'name_plain' => 'سكينة',
    // Category tiles in the prototype's order (each tile's small line becomes the category's description).
    'cats' => ['candles', 'diffusers', 'room-sprays', 'electric-diffusers', 'home-incense'],
    // «الهدايا» has no tile: a category without one, for the two sets the cards call gifts.
    'nav' => ['الشموع' => '{{CAT:candles}}', 'الفوّاحات' => '{{CAT:diffusers}}', 'معطرات الجو' => '{{CAT:room-sprays}}', 'البخور المنزلي' => '{{CAT:home-incense}}', 'الهدايا' => '{{CAT:gifts}}'],
    'links' => [
      'تسوّق الآن' => '{{SHOP}}', 'كل المنتجات' => '{{SHOP}}', 'عرض الكل' => '{{SHOP}}', 'تسوّق فوّاحة الكهرمان' => '{{SHOP}}',
      'الشموع' => '{{CAT:candles}}', 'الفوّاحات' => '{{CAT:diffusers}}', 'معطرات الجو' => '{{CAT:room-sprays}}', 'أطقم الهدايا' => '{{CAT:gifts}}',
      // The room cards: there are no rooms in the store, so each opens the shop.
      'الصالةروائح دافئة من العود والفانيلا ترحّب بضيوفك.تسوّق روائح الصالة' => '{{SHOP}}',
      'غرفة النوملافندر ومسك ناعم يساعدانك على الاسترخاء.تسوّق روائح غرفة النوم' => '{{SHOP}}',
      'الحمّامروائح منعشة ونظيفة من الحمضيات والنعناع.تسوّق روائح الحمّام' => '{{SHOP}}',
      'المدخلانطباع أول لا يُنسى من خشب الأرز والياسمين.تسوّق روائح المدخل' => '{{SHOP}}',
    ],
    'extra_cats' => [['slug' => 'gifts', 'name' => 'أطقم الهدايا']],
    // From each card's note (شمعة / فوّاحة); the two sets also in أطقم الهدايا.
    'product_cats' => [
      'شمعة الحجر الأسود' => ['candles'], 'طقم الكهرمان' => ['diffusers', 'gifts'], 'نسمة الشباك' => ['diffusers'], 'شمعة لافندر' => ['candles'],
      'أقحوان البودرة' => ['diffusers'], 'خشب الماهوجني' => ['candles'], 'جرار الكهرمان' => ['candles', 'gifts'], 'بيج هادئ' => ['diffusers'],
      'فوّاحة الكهرمان' => ['diffusers'],
    ],
    // The hero's «الأكثر مبيعًا هذا الأسبوع» card sells «فوّاحة الكهرمان» at 780 ج.م; its photo is the hero's.
    // Three tiles hold no prototype product: one sample each, from the tile's own photo and words.
    'fill' => ['new' => [
      ['cat' => 'room-sprays', 'name' => 'رذاذ الغرف', 'meta' => 'معطّر للغرف والمفارش', 'price' => 350, 'img' => '04'],
      ['cat' => 'electric-diffusers', 'name' => 'فوّاحة كهربائية', 'meta' => 'جهاز تعطير', 'price' => 1450, 'img' => '05'],
      ['cat' => 'home-incense', 'name' => 'أعواد البخور', 'meta' => 'بخور منزلي', 'price' => 280, 'img' => '06'],
    ]],
    'extras' => [
      ['key' => 'amber', 'name' => 'فوّاحة الكهرمان', 'price' => 780, 'img' => '01', 'meta' => 'فوّاحة بأعواد'],
    ],
  ],
];
