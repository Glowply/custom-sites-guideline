<?php
/**
 * Switch the staged El Barry design on. Run only on the owner's OK: what visitors see changes here.
 * Written 2026-12-07 after the staged import, from 7S's tested switch-on.php. Run on 2026-12-07 at
 * 16:41 UTC with the owner's OK («شغّله»).
 *  - the build's 52 Variables and 89 class selectors are added next to Souq's (kept out of the staged
 *    import: they put the build's fonts and CSS on every page);
 *  - global settings, glowply_template_colors and glowply_store_scheme_css from the library build;
 *  - glowply_onboarding_template names the El Barry design, so the dashboard card and Store Setup's
 *    colour snapshot follow the design that is on;
 *  - the El Barry header, footer, shop/category and book-page templates on, Souq's (306-309) off;
 *  - the El Barry home page (331) published and made the front page.
 * Every old value goes into the record first, for switch-off.php. Nothing is deleted. No product,
 * category, order, customer or media changes. Prices keep the store's 2 decimals (a store setting).
 *
 *   ssh <client> 'cd public_html && wp eval-file - --user=1' < switch-on.php
 */
use function Breakdance\Data\get_global_option;
use function Breakdance\Data\get_meta;
use function Breakdance\Data\set_global_option;
use function Breakdance\Data\set_meta;

$dir = getenv('HOME') . '/elbarry-import';
$record_file = $dir . '/record.json';
$rec = json_decode((string) @file_get_contents($record_file), true);
if (!$rec || empty($rec['posts']) || empty($rec['done'])) {
    WP_CLI::error('No staged import (~/elbarry-import/record.json)');
}
if (!empty($rec['switched_on'])) {
    WP_CLI::error('Already switched on at ' . $rec['switched_on']);
}
$lib = json_decode(file_get_contents($dir . '/libelbarry.json'), true);
$p = $rec['posts'];
$ours = array($p[15], $p[16], $p[33], $p[36]);
$souq = array(306, 307, 308, 309);
$save = function () use (&$rec, $record_file) {
    file_put_contents($record_file, wp_json_encode($rec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
};

// Check everything before changing anything.
foreach (array_merge($ours, $souq) as $id) {
    if (!is_array(json_decode((string) get_meta($id, '_breakdance_template_settings'), true))) {
        WP_CLI::error("No template settings on $id");
    }
}
if (get_post_status($p[17]) !== 'draft') {
    WP_CLI::error("Home page {$p[17]} is not the staged draft");
}
$vars = get_global_option('variables_json_string') ?: array();
$lib_vars = json_decode($lib['options']['breakdance_variables_json_string'], true) ?: array();
$have = array_merge(array_column($vars, 'id'), array_column($vars, 'cssVariableName'));
foreach ($lib_vars as $v) {
    if (in_array($v['id'], $have, true) || in_array($v['cssVariableName'] ?? '', $have, true)) {
        WP_CLI::error('Variable already exists: ' . $v['id']);
    }
}
$sels = get_global_option('oxy_selectors_json_string') ?: array();
$lib_sels = json_decode($lib['options']['breakdance_oxy_selectors_json_string'], true) ?: array();
$have = array_merge(array_column($sels, 'id'), array_column($sels, 'name'));
foreach ($lib_sels as $s) {
    if (in_array($s['id'], $have, true) || in_array($s['name'], $have, true)) {
        WP_CLI::error('Selector already exists: ' . $s['name']);
    }
}

// The old values, for switch-off.php (null: the option wasn't there).
$rec['before'] = array();
foreach (array('breakdance_global_settings_json_string', 'glowply_template_colors', 'glowply_store_scheme_css',
    'glowply_onboarding_template', 'page_on_front', 'show_on_front',
    'breakdance_variables_json_string', 'breakdance_variables_collections_json_string',
    'breakdance_oxy_selectors_json_string', 'breakdance_oxy_selectors_collections_json_string') as $o) {
    $rec['before'][$o] = get_option($o, null);
}
$save();

// Variables and selectors.
$union = function ($a, $b) {
    return array_values(array_unique(array_filter(array_merge((array) $a, (array) $b))));
};
set_global_option('variables_collections_json_string', $union(get_global_option('variables_collections_json_string'),
    array_merge((array) json_decode($lib['options']['breakdance_variables_collections_json_string'], true), array_column($lib_vars, 'collection'))));
set_global_option('variables_json_string', array_merge($vars, $lib_vars));
set_global_option('oxy_selectors_collections_json_string', $union(get_global_option('oxy_selectors_collections_json_string'),
    array_merge((array) json_decode($lib['options']['breakdance_oxy_selectors_collections_json_string'], true), array_column($lib_sels, 'collection'))));
set_global_option('oxy_selectors_json_string', array_merge($sels, $lib_sels));

// Design options.
update_option('breakdance_global_settings_json_string', $lib['options']['breakdance_global_settings_json_string']);
$colors = $lib['options']['glowply_template_colors'];
$colors['status'] = 'imported';
$colors['source'] = $lib['source'];
$colors['imported_at'] = time();
update_option('glowply_template_colors', $colors);
update_option('glowply_store_scheme_css', $lib['options']['glowply_store_scheme_css']);
update_option('glowply_onboarding_template', array(
    'name' => 'مكتبة البري', 'url' => $lib['source'], 'type' => 'complete_site',
    'categories' => array('ecommerce', 'books'), 'thumbnail_url' => '', 'imported_at' => time(),
), false);

// Templates: ours on, Souq's off.
$set_disabled = function ($id, $disabled) {
    $ts = json_decode((string) get_meta($id, '_breakdance_template_settings'), true);
    $ts['disabled'] = $disabled;
    set_meta($id, '_breakdance_template_settings', wp_json_encode($ts));
};
foreach ($ours as $id) {
    $set_disabled($id, false);
}
foreach ($souq as $id) {
    $set_disabled($id, true);
}

// Home page.
wp_update_post(array('ID' => $p[17], 'post_status' => 'publish'));
update_option('show_on_front', 'page');
update_option('page_on_front', $p[17]);

\Breakdance\BreakdanceOxygen\Selectors\getOxySelectors(true);
\Breakdance\Render\generateCacheForGlobalSettings();
foreach ($p as $id) {
    \Breakdance\Render\generateCacheForPost($id);
}
$rec['switched_on'] = gmdate('c');
$save();
WP_CLI::success('El Barry design is on. Souq templates switched off: ' . implode(', ', $souq));
