<?php
/**
 * The client's WhatsApp material of 2026-12-01, on the store. Old values go to the record
 * glowply_7s_import['content_2026_12_01'] for undo. Nothing is deleted or renamed.
 *  - the missing book «50 Rules & 500 Examples» as a draft (it is published once the owner
 *    gives its price): like the other books (simple product, 499 before), in «كتب الإنجليزي»,
 *    the client's photo, the client's description;
 *  - 300Sentences gets the client's description (it had none; the others keep theirs);
 *  - the logo: the gold 7S mark cut out of the client's logo, transparent;
 *  - WhatsApp number and the Facebook / Instagram links in Glowply's site settings, and the
 *    Social Icons element in the 7S footer. Contact details come from contact.json
 *    (clients/7s-digital-book/private/, never committed).
 * Files expected in ~/7s-import/: contact.json, 50-rules-500-examples.jpg, 7s-logo-mark.png.
 */
use function Breakdance\Data\get_meta;
use function Breakdance\Data\set_meta;

$rec = get_option('glowply_7s_import');
if (!$rec) {
    WP_CLI::error('No import record');
}
if (!empty($rec['content_2026_12_01'])) {
    WP_CLI::error('Already done: ' . wp_json_encode($rec['content_2026_12_01']));
}
$dir = getenv('HOME') . '/7s-import/';
$contact = json_decode(file_get_contents($dir . 'contact.json'), true);
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$import = function ($file, $alt) use ($dir) {
    $tmp = wp_tempnam($file);
    copy($dir . $file, $tmp);
    $id = media_handle_sideload(array('name' => $file, 'tmp_name' => $tmp), 0, $alt);
    if (is_wp_error($id)) {
        WP_CLI::error("$file: " . $id->get_error_message());
    }
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    return $id;
};
$out = array('media' => array());

// 1. The new book, as a draft.
foreach (get_posts(array('post_type' => 'product', 'numberposts' => -1, 'post_status' => 'any')) as $p) {
    if (stripos($p->post_title, '50 Rules') !== false || stripos($p->post_title, '50Grammar') !== false) {
        WP_CLI::error("Already on the store: {$p->ID} {$p->post_title}");
    }
}
$cat = get_term_by('name', 'كتب الإنجليزي', 'product_cat');
$img = $import('50-rules-500-examples.jpg', 'كتاب 50 Rules & 500 Examples');
$out['media'][] = $img;
$product = new WC_Product_Simple();
$product->set_name('50 Rules & 500 Examples');
$product->set_status('draft');
$product->set_regular_price('499');
$product->set_description("كتاب 50 Rules & 500 Examples لتعلّم جرامر اللغة الإنجليزية من المستوى A1 لـ C2.\n\nمتكوّن من 50 قاعدة بمحتوى بصري، وعليهم 500 مثال و50 تدريب.");
$product->set_image_id($img);
if ($cat) {
    $product->set_category_ids(array($cat->term_id));
}
$out['product'] = $product->save();
WP_CLI::log("50 Rules & 500 Examples: product {$out['product']} (draft, 499, no sale price yet)");

// 2. 300Sentences: the client's description, only if it has none.
$ps = get_page_by_path('300sentences', OBJECT, 'product');
if ($ps && trim($ps->post_content) === '') {
    wp_update_post(array('ID' => $ps->ID, 'post_content' => 'كتاب تعليمي لتعلّم أهم وأكثر 300 جملة استخدامًا في اللغة الإنجليزية، متقسّمة ومتدرّجة من المستوى المبتدئ للمتقدّم (من A1 لـ C2)، عشان تساعد المتعلّم يبني حصيلة لغوية قوية وعملية.'));
    $out['description_added'] = $ps->ID;
    WP_CLI::log("300Sentences ({$ps->ID}): description added");
}

// 3. Logo, WhatsApp and social links in Glowply's site settings.
$se = get_option('glowply_site_elements');
$out['site_elements_before'] = $se;
$logo = $import('7s-logo-mark.png', '7S Digital Book');
$out['media'][] = $logo;
$se['logo']['image_id'] = $logo;
$se['logo']['image_url'] = wp_get_attachment_url($logo);
$se['logo']['width'] = 44;
$se['whatsapp']['number'] = $contact['whatsapp_number'];
$se['whatsapp']['enabled'] = true;
$social = $se['social'];
$social['facebook'] = $contact['facebook'];
$social['instagram'] = $contact['instagram'];
$social['whatsapp'] = $contact['whatsapp_number'];
$se['social'] = function_exists('glowply_site_elements_sanitize_social') ? glowply_site_elements_sanitize_social($social) : $social;
update_option('glowply_site_elements', $se);
WP_CLI::log('Logo, WhatsApp number and social links set');

// 4. Social Icons in the 7S footer, under the store's name and line.
$footer = $rec['posts'][44];
$data = get_meta($footer, '_breakdance_data');
$out['footer_before'] = $data;
$tree = json_decode($data['tree_json_string'], false);
$brand = $tree->root->children[0]->children[0]->children[0]->children[0];
if (count($brand->children) !== 2 || strpos(json_encode($brand->children[0], JSON_UNESCAPED_UNICODE), 'كتب ديجيتال') === false) {
    WP_CLI::error('The footer is not the one imported; not changing it');
}
$brand->children[] = (object) array(
    'id' => $tree->_nextNodeId,
    'data' => (object) array('type' => 'GlowplyElements\\SocialIcons', 'properties' => null),
    'children' => array(),
);
$tree->_nextNodeId++;
set_meta($footer, '_breakdance_data', array('tree_json_string' => wp_json_encode($tree, JSON_UNESCAPED_UNICODE)));
\Breakdance\Render\generateCacheForPost($footer);
WP_CLI::log("Social Icons added to the footer ($footer)");

$rec['content_2026_12_01'] = $out;
update_option('glowply_7s_import', $rec, false);
WP_CLI::success('Done. Record keys: ' . implode(', ', array_keys($out)));
