<?php
/* otour: first setup of a NEW library subsite made for one prototype (like elbarry-library, site 154).
   Run: OT_SLUG=<slug> wp --url=glowplylibrary.com/<slug>/ --user=glowply eval-file ~/otour-build/setup.php
   Refuses on the main site, on a site whose path isn't the slug, and on a site that already has builder posts. */
if (!defined('WP_CLI')) { return; }
$slug = getenv('OT_SLUG');
if (!$slug || get_current_blog_id() === 1 || trim(get_blog_details()->path, '/') !== $slug) { WP_CLI::error('wrong site'); }
$B = getenv('HOME') . "/otour-build/$slug";
$recFile = "$B/record.json";
$rec = file_exists($recFile) ? (json_decode(file_get_contents($recFile), true) ?: []) : [];
if (!empty($rec['done']['setup'])) { WP_CLI::error('setup already done'); }
$bd = get_posts(['post_type' => ['breakdance_header','breakdance_footer','breakdance_block','breakdance_template','breakdance_popup'], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids']);
if ($bd) { WP_CLI::error('site already has builder posts'); }
$was = [];
foreach (['template','stylesheet','breakdance_is_theme_disabled','woocommerce_currency','woocommerce_currency_pos','woocommerce_price_num_decimals'] as $o) { $was[$o] = get_option($o); }
switch_theme('breakdance-zero');
update_option('breakdance_is_theme_disabled', 'true');
$zr = WP_PLUGIN_DIR . '/glowply-builder-breakdance-3.0.1/plugin/themeless/themes'; update_option('template_root', $zr); update_option('stylesheet_root', $zr); wp_clean_themes_cache();
update_option('woocommerce_currency', 'EGP');
update_option('woocommerce_currency_pos', 'right_space');
update_option('woocommerce_price_num_decimals', '0');
$titles = ['woocommerce_shop_page_id' => 'المتجر', 'woocommerce_cart_page_id' => 'السلة', 'woocommerce_checkout_page_id' => 'إتمام الطلب', 'woocommerce_myaccount_page_id' => 'حسابي'];
$pages = [];
foreach ($titles as $o => $t) { $id = (int) get_option($o); if ($id) { $pages[$id] = get_the_title($id); wp_update_post(['ID' => $id, 'post_title' => $t]); } }
wc_delete_product_transients();
$rec['site'] = ['blog_id' => get_current_blog_id(), 'url' => home_url('/')];
$rec['done']['setup'] = ['at' => gmdate('c'), 'was' => $was, 'page_titles_was' => $pages, 'theme' => get_option('stylesheet')];
file_put_contents($recFile, json_encode($rec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo wp_json_encode($rec['done']['setup'], JSON_UNESCAPED_UNICODE), "\n";
