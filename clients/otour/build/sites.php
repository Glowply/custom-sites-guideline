<?php
/* Per-site settings for gen.php and build.php. Everything a prototype leaves open ("#" links, which category a
   product is in) is chosen here and marked assumed in clients/otour/BRIEF.md. Placeholders: {{HOME}} {{SHOP}}
   {{ACCOUNT}} {{CART}} {{CAT:slug}} {{PROD:key}}. Links not listed stay "#" (help pages, social accounts). */
return [
  'abeer-perfumes' => [
    'P' => 'abeer',
    'name_plain' => 'عبير',
    // Category tiles in the prototype's order.
    'cats' => ['men-perfumes', 'women-perfumes', 'unisex-perfumes', 'samples', 'gift-sets'],
    'nav' => ['الرئيسية' => '{{HOME}}', 'العطور' => '{{SHOP}}', 'العائلات العطرية' => '{{SHOP}}', 'الهدايا' => '{{CAT:gift-sets}}', 'العروض' => '{{SHOP}}'],
    'links' => [
      'تسوّق الآن' => '{{SHOP}}', 'اكتشف عائلتك العطرية' => '{{SHOP}}', 'كل الفئات' => '{{SHOP}}', 'عرض الكل' => '{{SHOP}}',
      'اطلب المجموعة' => '{{PROD:discovery}}',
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
      'اكتشف المجموعة' => '{{SHOP}}', 'ابحث عن هدية' => '{{CAT:gift-boxes}}', 'عرض الكل' => '{{SHOP}}', 'اكتشف العطر' => '{{PROD:oud}}',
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
    'extras' => [
      ['key' => 'oud', 'name' => 'عود ملكي', 'price' => 4800, 'img' => '10', 'meta' => '100 مل'],
    ],
  ],
];
