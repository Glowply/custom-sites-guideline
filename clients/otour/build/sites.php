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
];
