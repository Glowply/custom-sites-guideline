<?php
/**
 * Read-only. Dumps the El Barry build from its library site (site 154) as JSON on stdout:
 * the Breakdance posts (raw meta, exactly as stored), the design options, the hero drawing,
 * and which Global Blocks each post repeats.
 *
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file -' \
 *     < export-library.php > libelbarry.json
 *
 * Post ids are site 154's (build/site/README.md): blocks 12-14, header 15, footer 16, home page 17,
 * shop/category template 33, book-page template 36.
 */
if (get_current_blog_id() === 1) {
    WP_CLI::error('Run with --url=https://glowplylibrary.com/elbarry-library/');
}
$ids = array(12, 13, 14, 15, 16, 17, 33, 36);
$out = array('source' => home_url('/'), 'blog_id' => get_current_blog_id(), 'posts' => array(), 'options' => array());
foreach ($ids as $id) {
    $p = get_post($id);
    if (!$p) {
        WP_CLI::error("No post $id");
    }
    $meta = array();
    foreach (array('_breakdance_data', '_breakdance_template_settings', '_breakdance_block_settings') as $k) {
        $v = get_post_meta($id, $k, true);
        if ($v !== '') {
            $meta[$k] = $v;
        }
    }
    preg_match_all('/"global_block":(\d+)/', (string) ($meta['_breakdance_data'] ?? ''), $m);
    $out['posts'][] = array(
        'ID' => $id, 'post_title' => $p->post_title, 'post_type' => $p->post_type,
        'post_status' => $p->post_status, 'post_name' => $p->post_name, 'meta' => $meta,
        'blocks_used' => array_values(array_unique(array_map('intval', $m[1]))),
    );
}
foreach (array('breakdance_global_settings_json_string', 'breakdance_oxy_selectors_json_string',
    'breakdance_variables_json_string', 'breakdance_oxy_selectors_collections_json_string',
    'breakdance_variables_collections_json_string', 'glowply_template_colors', 'glowply_store_scheme_css',
    'glowply_template_type', 'glowply_template_layout', 'woocommerce_price_num_decimals') as $o) {
    $out['options'][$o] = get_option($o);
}
$hero = 9;
$out['hero'] = array('id' => $hero, 'url' => wp_get_attachment_url($hero),
    'alt' => get_post_meta($hero, '_wp_attachment_image_alt', true));
echo wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
