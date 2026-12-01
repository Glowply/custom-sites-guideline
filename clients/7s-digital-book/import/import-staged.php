<?php
/**
 * Staged import of the 7S library build into the client's store. Nothing a visitor sees changes:
 *  - the hero photo goes into the media library;
 *  - the 7S Variables (store-*) and class selectors are added next to the current ones
 *    (no name is shared; the current design uses none of them);
 *  - the category-card Global Block, header, footer, shop, product and 404 templates are created
 *    with their conditions switched off (disabled: true);
 *  - the home page is created as a draft.
 * Global settings, the Glowply colour file, the template switch and the front page wait for
 * switch-on.php (the owner's OK). Nothing is deleted or overwritten.
 *
 *   scp lib7s.json <client>:7s-import/lib7s.json
 *   ssh <client> 'cd public_html && wp eval-file - --user=<first admin id>' < import-staged.php
 *
 * Refuses to run twice: the record is the option glowply_7s_import (ids made, for undo).
 */
use function Breakdance\Data\get_global_option;
use function Breakdance\Data\set_global_option;
use function Breakdance\Data\set_meta;

if (get_option('glowply_7s_import')) {
    WP_CLI::error('Already imported: ' . wp_json_encode(get_option('glowply_7s_import')));
}
$lib = json_decode(file_get_contents(getenv('HOME') . '/7s-import/lib7s.json'), true);
if (!$lib || empty($lib['posts'])) {
    WP_CLI::error('lib7s.json missing or empty');
}
$from = rtrim($lib['source'], '/') . '/';           // https://glowplylibrary.com/7s-digital-book/
$to = home_url('/');
$by_id = array();
foreach ($lib['posts'] as $p) {
    $by_id[$p['ID']] = $p;
}
$record = array('at' => gmdate('c'), 'source' => $from, 'posts' => array());

// 1. The hero photo (the only uploaded image the build uses; the logo comes from the store's own setting).
$home_tree = json_decode($by_id[47]['meta']['_breakdance_data'], true)['tree_json_string'];
$tree = json_decode($home_tree, true);
$hero = null;
$find = function ($n) use (&$find, &$hero) {
    $img = $n['data']['properties']['content']['image'] ?? null;
    if (is_array($img) && !empty($img['media']['url'])) {
        $hero = $img['media'];
    }
    foreach ($n['children'] ?? array() as $c) {
        $find($c);
    }
};
$find($tree['root']);
if (!$hero) {
    WP_CLI::error('No hero image found in the home page');
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$tmp = download_url($hero['url'], 60);
if (is_wp_error($tmp)) {
    WP_CLI::error('Hero download: ' . $tmp->get_error_message());
}
$hero_id = media_handle_sideload(array('name' => $hero['filename'], 'tmp_name' => $tmp), 0, $hero['alt']);
if (is_wp_error($hero_id)) {
    @unlink($tmp);
    WP_CLI::error('Hero import: ' . $hero_id->get_error_message());
}
update_post_meta($hero_id, '_wp_attachment_image_alt', $hero['alt']);
$record['hero_id'] = $hero_id;
$url_map = array();
foreach ($hero['sizes'] as $size => $info) {
    $src = wp_get_attachment_image_src($hero_id, $size);
    $url_map[$info['url']] = $src ? $src[0] : wp_get_attachment_url($hero_id);
}
$url_map[$hero['url']] = wp_get_attachment_url($hero_id);
WP_CLI::log("hero photo: attachment $hero_id");

// 2. Variables and class selectors, added next to the store's own.
$vars = get_global_option('variables_json_string') ?: array();
$lib_vars = json_decode($lib['options']['breakdance_variables_json_string'], true);
$have = array_column($vars, 'id');
$added_vars = array();
foreach ($lib_vars as $v) {
    if (in_array($v['id'], $have, true)) {
        WP_CLI::error('Variable already exists: ' . $v['id']);
    }
    $vars[] = $v;
    $added_vars[] = $v['id'];
}
$sels = get_global_option('oxy_selectors_json_string') ?: array();
$lib_sels = json_decode($lib['options']['breakdance_oxy_selectors_json_string'], true);
$have = array_merge(array_column($sels, 'id'), array_column($sels, 'name'));
$added_sels = array();
foreach ($lib_sels as $s) {
    if (in_array($s['id'], $have, true) || in_array($s['name'], $have, true)) {
        WP_CLI::error('Selector already exists: ' . $s['name']);
    }
    $sels[] = $s;
    $added_sels[] = $s['id'];
}
$union = function ($a, $b) {
    return array_values(array_unique(array_merge((array) $a, (array) $b)));
};
set_global_option('variables_collections_json_string', $union(get_global_option('variables_collections_json_string'),
    json_decode($lib['options']['breakdance_variables_collections_json_string'], true)));
set_global_option('variables_json_string', $vars);
set_global_option('oxy_selectors_collections_json_string', $union(get_global_option('oxy_selectors_collections_json_string'),
    json_decode($lib['options']['breakdance_oxy_selectors_collections_json_string'], true)));
set_global_option('oxy_selectors_json_string', $sels);
\Breakdance\BreakdanceOxygen\Selectors\getOxySelectors(true);
\Breakdance\Render\generateCacheForGlobalSettings();
$record['variables'] = $added_vars;
$record['selectors'] = $added_sels;
WP_CLI::log(count($added_vars) . ' variables and ' . count($added_sels) . ' selectors added');

// 3. The posts: the block first (the home page's category loop repeats it), the home page last.
$rewrite = function ($tree_json) use ($url_map, $from, $to) {
    foreach ($url_map as $a => $b) {
        $tree_json = str_replace(array($a, str_replace('/', '\/', $a)), array($b, str_replace('/', '\/', $b)), $tree_json);
    }
    return str_replace(array($from, str_replace('/', '\/', $from)), array($to, str_replace('/', '\/', $to)), $tree_json);
};
$new = array();
foreach (array(121, 27, 44, 59, 62, 65, 47) as $old) {
    $p = $by_id[$old];
    $is_home = $old === 47;
    $id = wp_insert_post(wp_slash(array(
        'post_title' => $is_home ? 'الرئيسية — 7S' : $p['post_title'],
        'post_name' => $is_home ? '7s-home' : $p['post_name'],
        'post_type' => $p['post_type'],
        'post_status' => $is_home ? 'draft' : 'publish',
        'post_content' => '',
    )), true);
    if (is_wp_error($id)) {
        WP_CLI::error("Create $old: " . $id->get_error_message());
    }
    $data = json_decode($p['meta']['_breakdance_data'], true);
    $t = $rewrite($data['tree_json_string']);
    if ($is_home) {
        $t = str_replace('"global_block":121', '"global_block":' . $new[121], $t, $n_block);
        $t = str_replace('"id":' . $hero['id'] . ',"filename"', '"id":' . $hero_id . ',"filename"', $t, $n_img);
        if ($n_block !== 1 || $n_img !== 1) {
            WP_CLI::error("Home page remap: block $n_block, image $n_img (expected 1 each)");
        }
    }
    if (strpos($t, 'glowplylibrary.com') !== false) {
        WP_CLI::warning("$old still mentions glowplylibrary.com");
    }
    set_meta($id, '_breakdance_data', array('tree_json_string' => $t));
    if (isset($p['meta']['_breakdance_template_settings'])) {
        $ts = json_decode(json_decode($p['meta']['_breakdance_template_settings'], true), true);
        $ts['disabled'] = true;
        set_meta($id, '_breakdance_template_settings', wp_json_encode($ts));
    }
    if (isset($p['meta']['_breakdance_block_settings'])) {
        set_meta($id, '_breakdance_block_settings', json_decode($p['meta']['_breakdance_block_settings'], true));
    }
    $new[$old] = $id;
    $record['posts'][$old] = $id;
    update_option('glowply_7s_import', $record, false);
    WP_CLI::log("{$p['post_type']} «{$p['post_title']}»: $old -> $id");
}
foreach ($new as $id) {
    \Breakdance\Render\generateCacheForPost($id);
}
update_option('glowply_7s_import', $record, false);
WP_CLI::success('Staged: ' . wp_json_encode($record));
