<?php
/**
 * The design's two categories (rule 8, the owner's OK 2026-12-01) and whole-pound prices.
 *  - creates «كتب الإنجليزي» and «كتب البيزنس» under the library's exact names (so the header's
 *    links match), each with the library's photo (cut from the client's own covers), English first;
 *  - moves the books into them by title, as on the library (4 English, 1 business), replacing
 *    «Uncategorized» on those books; each book's old categories are kept in the record;
 *  - woocommerce_price_num_decimals 0 (old value in the record).
 * Creates and changes only; never deletes or renames the merchant's categories (rule 6).
 * Record: glowply_7s_import['categories'].
 */
$rec = get_option('glowply_7s_import');
if (!$rec) {
    WP_CLI::error('No staged import');
}
if (!empty($rec['categories'])) {
    WP_CLI::error('Categories already done: ' . wp_json_encode($rec['categories']));
}
$lib = json_decode(file_get_contents(getenv('HOME') . '/7s-import/lib7s.json'), true);
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$norm = function ($s) {
    return trim(str_replace(array('«', '»'), '', $s));
};
$products = array();
foreach (get_posts(array('post_type' => 'product', 'numberposts' => -1, 'post_status' => 'any')) as $p) {
    $products[$norm($p->post_title)] = $p->ID;
}
$out = array('terms' => array(), 'products' => array(), 'media' => array());
$order = 0;
foreach ($lib['terms'] as $t) {
    if (empty($t['products'])) {
        continue; // «Uncategorized» on the library
    }
    if (term_exists($t['name'], 'product_cat')) {
        WP_CLI::error("Category already exists: {$t['name']}");
    }
    $made = wp_insert_term($t['name'], 'product_cat');
    if (is_wp_error($made)) {
        WP_CLI::error($made->get_error_message());
    }
    $tid = $made['term_id'];
    $slug = get_term($tid)->slug;
    if ($slug !== $t['slug']) {
        WP_CLI::warning("Slug differs from the library: $slug vs {$t['slug']}");
    }
    update_term_meta($tid, 'order', $order++);
    if ($t['thumb_url']) {
        $tmp = download_url($t['thumb_url'], 60);
        if (is_wp_error($tmp)) {
            WP_CLI::error('Photo download: ' . $tmp->get_error_message());
        }
        $mid = media_handle_sideload(array('name' => basename($t['thumb_url']), 'tmp_name' => $tmp), 0, $t['name']);
        if (is_wp_error($mid)) {
            WP_CLI::error('Photo import: ' . $mid->get_error_message());
        }
        update_post_meta($mid, '_wp_attachment_image_alt', $t['name']);
        update_term_meta($tid, 'thumbnail_id', $mid);
        $out['media'][] = $mid;
    }
    $out['terms'][] = $tid;
    foreach ($t['products'] as $title) {
        $pid = $products[$norm($title)] ?? 0;
        if (!$pid) {
            WP_CLI::warning("No book titled «{$title}» on the store");
            continue;
        }
        $out['products'][$pid] = wp_get_post_terms($pid, 'product_cat', array('fields' => 'ids'));
        wp_set_object_terms($pid, array($tid), 'product_cat', false);
        WP_CLI::log("«{$title}» ($pid) -> {$t['name']} ($tid)");
    }
}
$out['price_num_decimals_before'] = get_option('woocommerce_price_num_decimals');
update_option('woocommerce_price_num_decimals', 0);
if (function_exists('wc_delete_product_transients')) {
    wc_delete_product_transients();
}
$rec['categories'] = $out;
update_option('glowply_7s_import', $rec, false);
WP_CLI::success(wp_json_encode($out, JSON_UNESCAPED_UNICODE));
