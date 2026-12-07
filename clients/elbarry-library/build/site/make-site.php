<?php
/**
 * Rebuilds the El Barry design on its own library subsite (glowplylibrary.com/elbarry-library/), from
 * export-main.php's dump of the main-site build (main.json):
 *  - the hero drawing goes into this site's media library;
 *  - the global settings, Variables (store-*), class selectors (glowplylib-*, store-scheme-*) and the
 *    Glowply seed options (colours, scheme CSS, seed record), as they are on the main site;
 *  - the five Global Blocks, the header and footer (everywhere on this site, like the other library
 *    templates) and the home page, which becomes the front page.
 * Block ids in the loops and the hero's id and URLs are remapped. Run once, on the new subsite only:
 * it refuses on the main site, on a site that already has a design, and a second time
 * (record: option glowply_elbarry_site).
 *
 *   scp main.json <library>:elbarry-site/main.json
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < make-site.php
 */
use function Breakdance\Data\get_global_option;
use function Breakdance\Data\set_global_option;
use function Breakdance\Data\set_meta;

if (get_current_blog_id() === 1) {
    WP_CLI::error('Run this on the subsite (--url=…/elbarry-library/), not the main site');
}
if (get_option('glowply_elbarry_site')) {
    WP_CLI::error('Already built: ' . wp_json_encode(get_option('glowply_elbarry_site')));
}
$bd_posts = get_posts(array('post_type' => array('breakdance_header', 'breakdance_footer', 'breakdance_block', 'breakdance_template'),
    'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids'));
if ($bd_posts || get_global_option('oxy_selectors_json_string') || get_global_option('variables_json_string')) {
    WP_CLI::error('This site already has a design; nothing written');
}
$lib = json_decode(file_get_contents(getenv('HOME') . '/elbarry-site/main.json'), true);
if (!$lib || empty($lib['posts'])) {
    WP_CLI::error('main.json missing or empty');
}
$by_id = array();
foreach ($lib['posts'] as $p) {
    $by_id[$p['ID']] = $p;
}
$record = array('at' => gmdate('c'), 'source' => $lib['source'], 'posts' => array());

// 1. The hero drawing.
$home = json_decode($by_id[361]['meta']['_breakdance_data'], true)['tree_json_string'];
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
$find(json_decode($home, true)['root']);
if (!$hero || (int) $hero['id'] !== (int) $lib['hero']['id']) {
    WP_CLI::error('Hero image not found in the home page');
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$tmp = download_url($lib['hero']['url'], 60);
if (is_wp_error($tmp)) {
    WP_CLI::error('Hero download: ' . $tmp->get_error_message());
}
$hero_id = media_handle_sideload(array('name' => $lib['hero']['file'], 'tmp_name' => $tmp), 0, $lib['hero']['title']);
if (is_wp_error($hero_id)) {
    @unlink($tmp);
    WP_CLI::error('Hero import: ' . $hero_id->get_error_message());
}
update_post_meta($hero_id, '_wp_attachment_image_alt', $lib['hero']['alt']);
$record['hero_id'] = $hero_id;
update_option('glowply_elbarry_site', $record, false);
$url_map = array();
foreach ($hero['sizes'] ?? array() as $size => $info) {
    $src = wp_get_attachment_image_src($hero_id, $size);
    $url_map[$info['url']] = $src ? $src[0] : wp_get_attachment_url($hero_id);
}
$url_map[$hero['url']] = wp_get_attachment_url($hero_id);
WP_CLI::log("hero drawing: attachment $hero_id");

// 2. Design options, as on the main site (this site has none of its own yet).
update_option('breakdance_global_settings_json_string', $lib['options']['breakdance_global_settings_json_string']);
foreach (array('variables_collections_json_string', 'variables_json_string', 'oxy_selectors_collections_json_string',
    'oxy_selectors_json_string') as $o) {
    set_global_option($o, json_decode($lib['options']['breakdance_' . $o], true));
}
\Breakdance\BreakdanceOxygen\Selectors\getOxySelectors(true);
foreach (array('glowply_template_colors', 'glowply_store_scheme_css', 'glowply_template_seed') as $o) {
    update_option($o, $lib['options'][$o]);
}
\Breakdance\Render\generateCacheForGlobalSettings();
$record['options'] = true;
WP_CLI::log(count(json_decode($lib['options']['breakdance_variables_json_string'], true)) . ' variables, '
    . count(json_decode($lib['options']['breakdance_oxy_selectors_json_string'], true)) . ' selectors, global settings and seed options');

// 3. The posts: the blocks first (the loops repeat them), the home page last.
$rewrite = function ($t) use ($url_map) {
    foreach ($url_map as $a => $b) {
        $t = str_replace(array($a, str_replace('/', '\/', $a)), array($b, str_replace('/', '\/', $b)), $t);
    }
    return $t;
};
$everywhere = array('type' => 'everywhere', 'ruleGroups' => array(), 'disabled' => false, 'priority' => 1);
$new = array();
foreach (array(367, 371, 378, 383, 389, 363, 365, 361) as $old) {
    $p = $by_id[$old];
    $is_home = $old === 361;
    $id = wp_insert_post(wp_slash(array(
        'post_title' => $is_home ? 'الرئيسية' : $p['post_title'],
        'post_name' => $is_home ? 'الرئيسية' : $p['post_name'],
        'post_type' => $p['post_type'],
        'post_status' => 'publish',
        'post_content' => '',
    )), true);
    if (is_wp_error($id)) {
        WP_CLI::error("Create $old: " . $id->get_error_message());
    }
    $t = $rewrite(json_decode($p['meta']['_breakdance_data'], true)['tree_json_string']);
    foreach ($new as $o => $n) {
        $t = str_replace('"global_block":' . $o . ',', '"global_block":' . $n . ',', $t);
        $t = str_replace('"global_block":' . $o . '}', '"global_block":' . $n . '}', $t);
    }
    if ($is_home) {
        $t = str_replace('"id":' . $hero['id'] . ',"filename"', '"id":' . $hero_id . ',"filename"', $t, $n_img);
        if ($n_img !== 1) {
            WP_CLI::error("Home page: hero id replaced $n_img times (expected 1)");
        }
    }
    preg_match_all('/"global_block":(\d+)/', $t, $m);
    foreach ($m[1] as $gb) {
        if (!in_array((int) $gb, $new, true)) {
            WP_CLI::error("$old still points at block $gb");
        }
    }
    if (strpos($t, 'wp-content/uploads/2026/') !== false || strpos($t, 'wp-content\/uploads\/2026\/') !== false) {
        WP_CLI::error("$old still uses a main-site upload");
    }
    set_meta($id, '_breakdance_data', array('tree_json_string' => $t));
    if (isset($p['meta']['_breakdance_template_settings'])) {
        set_meta($id, '_breakdance_template_settings', wp_json_encode($everywhere));
    }
    if (isset($p['meta']['_breakdance_block_settings'])) {
        set_meta($id, '_breakdance_block_settings', json_decode($p['meta']['_breakdance_block_settings'], true));
    }
    $new[$old] = $id;
    $record['posts'][$old] = $id;
    update_option('glowply_elbarry_site', $record, false);
    WP_CLI::log("{$p['post_type']} «{$p['post_title']}»: $old -> $id");
}

// 4. The home page is this site's front page.
update_option('show_on_front', 'page');
update_option('page_on_front', $new[361]);
foreach ($new as $id) {
    \Breakdance\Render\generateCacheForPost($id);
}
update_option('glowply_elbarry_site', $record, false);
WP_CLI::success('Built: ' . wp_json_encode($record));
