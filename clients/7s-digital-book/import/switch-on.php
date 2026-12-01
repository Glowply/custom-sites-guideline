<?php
/**
 * Switch the staged 7S design on (run only on the owner's OK). What visitors see changes here.
 *  - global settings, glowply_template_colors and glowply_store_scheme_css from the library build
 *    (the old values are kept in the record, for switch-off.php);
 *  - the store's template record (glowply_onboarding_template) now names the 7S design, so the
 *    dashboard card and Store Setup's colour snapshot follow the design that is on;
 *  - the 7S header, footer, shop, product and 404 templates on, the Souq ones off (disabled: true);
 *  - the 7S home page published and made the front page.
 * Nothing is deleted. Needs import-staged.php's record (option glowply_7s_import).
 *
 *   ssh <client> 'cd public_html && wp eval-file - --user=<first admin id>' < switch-on.php
 */
use function Breakdance\Data\get_meta;
use function Breakdance\Data\set_meta;

$rec = get_option('glowply_7s_import');
if (!$rec || empty($rec['posts'])) {
    WP_CLI::error('No staged import (glowply_7s_import)');
}
if (!empty($rec['switched_on'])) {
    WP_CLI::error('Already switched on at ' . $rec['switched_on']);
}
$lib = json_decode(file_get_contents(getenv('HOME') . '/7s-import/lib7s.json'), true);
$p = $rec['posts'];
$souq = array(312, 313, 314, 315);

$rec['before'] = array();
foreach (array('breakdance_global_settings_json_string', 'glowply_template_colors', 'glowply_store_scheme_css',
    'glowply_onboarding_template', 'page_on_front', 'show_on_front') as $o) {
    $rec['before'][$o] = get_option($o, null);
}
update_option('glowply_7s_import', $rec, false);

// Design options.
update_option('breakdance_global_settings_json_string', $lib['options']['breakdance_global_settings_json_string']);
$colors = $lib['options']['glowply_template_colors'];
$colors['status'] = 'imported';
$colors['source'] = $lib['source'];
$colors['imported_at'] = time();
update_option('glowply_template_colors', $colors);
update_option('glowply_store_scheme_css', $lib['options']['glowply_store_scheme_css']);
update_option('glowply_onboarding_template', array(
    'name' => '7S Digital Book', 'url' => $lib['source'], 'type' => 'complete_site',
    'categories' => array('ecommerce', 'books'), 'thumbnail_url' => '', 'imported_at' => time(),
), false);

// Templates: ours on, Souq's off.
$set_disabled = function ($id, $disabled) {
    $ts = json_decode((string) get_meta($id, '_breakdance_template_settings'), true);
    if (!is_array($ts)) {
        WP_CLI::error("No template settings on $id");
    }
    $ts['disabled'] = $disabled;
    set_meta($id, '_breakdance_template_settings', wp_json_encode($ts));
};
foreach (array(27, 44, 59, 62, 65) as $old) {
    $set_disabled($p[$old], false);
}
foreach ($souq as $id) {
    $set_disabled($id, true);
}

// Home page.
wp_update_post(array('ID' => $p[47], 'post_status' => 'publish'));
update_option('show_on_front', 'page');
update_option('page_on_front', $p[47]);

\Breakdance\Render\generateCacheForGlobalSettings();
foreach ($p as $id) {
    \Breakdance\Render\generateCacheForPost($id);
}
$rec['switched_on'] = gmdate('c');
update_option('glowply_7s_import', $rec, false);
WP_CLI::success('7S design is on. Souq templates switched off: ' . implode(', ', $souq));
