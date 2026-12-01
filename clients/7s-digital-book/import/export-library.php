<?php
/**
 * Read-only. Dumps the 7S build from the library subsite as JSON on stdout:
 * the Breakdance posts (raw meta, exactly as stored), the design options and the hero photo.
 *
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/7s-digital-book/ eval-file -' \
 *     < export-library.php > lib7s.json
 *
 * Post ids are the library's (2026-11-30 build, mockup v4).
 */
$ids = array(27, 44, 47, 59, 62, 65, 121);
$out = array('source' => home_url('/'), 'posts' => array(), 'options' => array(), 'terms' => array());
foreach ($ids as $id) {
    $p = get_post($id);
    $meta = array();
    foreach (array('_breakdance_data', '_breakdance_template_settings', '_breakdance_block_settings') as $k) {
        $v = get_post_meta($id, $k, true);
        if ($v !== '') {
            $meta[$k] = $v;
        }
    }
    $out['posts'][] = array(
        'ID' => $id, 'post_title' => $p->post_title, 'post_type' => $p->post_type,
        'post_status' => $p->post_status, 'post_name' => $p->post_name, 'meta' => $meta,
    );
}
foreach (array('breakdance_global_settings_json_string', 'breakdance_oxy_selectors_json_string',
    'breakdance_variables_json_string', 'breakdance_oxy_selectors_collections_json_string',
    'breakdance_variables_collections_json_string', 'glowply_template_colors', 'glowply_store_scheme_css',
    'woocommerce_price_num_decimals') as $o) {
    $out['options'][$o] = get_option($o);
}
foreach (get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false)) as $t) {
    $thumb = (int) get_term_meta($t->term_id, 'thumbnail_id', true);
    $out['terms'][] = array('term_id' => $t->term_id, 'name' => $t->name, 'slug' => $t->slug,
        'thumb_url' => $thumb ? wp_get_attachment_url($thumb) : '',
        'products' => get_posts(array('post_type' => 'product', 'fields' => 'ids', 'numberposts' => -1,
            'tax_query' => array(array('taxonomy' => 'product_cat', 'terms' => $t->term_id))))
            ? array_map('get_the_title', get_posts(array('post_type' => 'product', 'fields' => 'ids', 'numberposts' => -1,
                'tax_query' => array(array('taxonomy' => 'product_cat', 'terms' => $t->term_id))))) : array());
}
echo wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
