<?php
/**
 * Read-only. Dumps the El Barry build from the library's main site (blog 1) as JSON on stdout, so
 * make-site.php can rebuild it on its own subsite: the Breakdance posts (raw meta, as stored), the
 * design options and the hero drawing. Post ids are the main-site build's (2026-12-07, mockup v2).
 *
 *   ssh <library> 'cd public_html && wp eval-file -' < export-main.php > main.json
 */
$ids = array(367, 371, 378, 383, 389, 363, 365, 361);
$out = array('source' => home_url('/'), 'page_url' => get_permalink(361), 'posts' => array(), 'options' => array());
foreach ($ids as $id) {
    $p = get_post($id);
    $meta = array();
    foreach (array('_breakdance_data', '_breakdance_template_settings', '_breakdance_block_settings') as $k) {
        $v = get_post_meta($id, $k, true);
        if ($v !== '') {
            $meta[$k] = $v;
        }
    }
    $out['posts'][] = array('ID' => $id, 'post_title' => $p->post_title, 'post_type' => $p->post_type,
        'post_status' => $p->post_status, 'post_name' => $p->post_name, 'meta' => $meta);
}
foreach (array('breakdance_global_settings_json_string', 'breakdance_oxy_selectors_json_string',
    'breakdance_variables_json_string', 'breakdance_oxy_selectors_collections_json_string',
    'breakdance_variables_collections_json_string', 'glowply_template_colors', 'glowply_store_scheme_css',
    'glowply_template_seed') as $o) {
    $out['options'][$o] = get_option($o);
}
$out['hero'] = array('id' => 360, 'url' => wp_get_attachment_url(360), 'file' => basename(get_attached_file(360)),
    'alt' => (string) get_post_meta(360, '_wp_attachment_image_alt', true), 'title' => get_the_title(360));
echo wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
