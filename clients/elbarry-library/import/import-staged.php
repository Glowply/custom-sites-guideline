<?php
/**
 * Staged import of the El Barry library build into the client's store. Nothing a visitor sees or
 * downloads changes, and no option changes:
 *  - the three Global Blocks, header, footer, shop/category and book-page templates are created
 *    with their conditions switched off (disabled: true);
 *  - the home page is created as a draft.
 * No product, category, order, customer or media is added, edited or deleted. The hero drawing stays
 * on the library (its URL is kept as it is): adding it to the store's media wasn't allowed.
 * The build's Variables and class selectors, global settings, the Glowply colour file, the template
 * switch and the front page wait for switch-on.php (the owner's OK). Nothing is deleted or overwritten.
 *
 * The run on 2026-12-07 used an earlier version that also added the Variables and selectors. That
 * changed nothing visitors see, but every page then loaded the build's two Google fonts, a new
 * variables.css and a selectors.css twice the size, so unstage-design-lists.php put both lists back
 * from the backup the same afternoon. This version leaves them out.
 *
 *   scp libelbarry.json <client>:elbarry-import/libelbarry.json
 *   ssh <client> 'cd public_html && wp eval-file - --user=<first admin id>' < import-staged.php
 *
 * The record (ids made, for undo) is a file, ~/elbarry-import/record.json, not an option, so no store
 * setting holds it. Refuses to run twice.
 */
use function Breakdance\Data\set_meta;

$dir = getenv('HOME') . '/elbarry-import';
$record_file = $dir . '/record.json';
if (file_exists($record_file)) {
    WP_CLI::error('Already imported: ' . file_get_contents($record_file));
}
$lib = json_decode(file_get_contents($dir . '/libelbarry.json'), true);
if (!$lib || empty($lib['posts'])) {
    WP_CLI::error('libelbarry.json missing or empty');
}
if (is_multisite()) {
    WP_CLI::error('This is a multisite: run it on the client store only');
}
$from = rtrim($lib['source'], '/') . '/';           // https://glowplylibrary.com/elbarry-library/
$to = home_url('/');
if (strpos($to, 'glowplylibrary.com') !== false) {
    WP_CLI::error("This is the library ($to), not the client's store");
}
$by_id = array();
foreach ($lib['posts'] as $p) {
    $by_id[$p['ID']] = $p;
}
foreach (array(12, 13, 14, 15, 16, 17, 33, 36) as $id) {
    if (!isset($by_id[$id])) {
        WP_CLI::error("libelbarry.json has no post $id");
    }
}
// Nothing of ours may be here already.
foreach ($lib['posts'] as $p) {
    $title = $p['ID'] === 17 ? 'الرئيسية — مكتبة البري' : $p['post_title'];
    $found = get_posts(array('post_type' => $p['post_type'], 'post_status' => 'any', 'title' => $title, 'fields' => 'ids'));
    if ($found) {
        WP_CLI::error("Already here: {$p['post_type']} «{$title}» (" . implode(',', $found) . ')');
    }
}
if (get_page_by_path('elbarry-home', OBJECT, 'page')) {
    WP_CLI::error('A page with slug elbarry-home exists');
}
if (!is_dir($dir)) {
    mkdir($dir, 0700, true);
}
$record = array('at' => gmdate('c'), 'source' => $from, 'store' => $to, 'posts' => array());
$save = function () use (&$record, $record_file) {
    file_put_contents($record_file, wp_json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
};

// The posts: the blocks first (the home page's category loops repeat them), the home page last.
// Links to the library become links to the store; the hero drawing's URLs (wp-content/uploads) stay.
$esc = function ($s) {
    return str_replace('/', '\/', $s);
};
$rewrite = function ($t) use ($from, $to, $esc) {
    $keep = $from . 'wp-content/';
    $t = str_replace(array($keep, $esc($keep)), array('@@KEEP@@', '@@KEEP_ESC@@'), $t);
    $t = str_replace(array($from, $esc($from)), array($to, $esc($to)), $t);
    return str_replace(array('@@KEEP@@', '@@KEEP_ESC@@'), array($keep, $esc($keep)), $t);
};
$new = array();
foreach (array(12, 13, 14, 15, 16, 33, 36, 17) as $old) {
    $p = $by_id[$old];
    $is_home = $old === 17;
    $id = wp_insert_post(wp_slash(array(
        'post_title' => $is_home ? 'الرئيسية — مكتبة البري' : $p['post_title'],
        'post_name' => $is_home ? 'elbarry-home' : urldecode($p['post_name']),
        'post_type' => $p['post_type'],
        'post_status' => $is_home ? 'draft' : 'publish',
        'post_content' => '',
    )), true);
    if (is_wp_error($id)) {
        WP_CLI::error("Create $old: " . $id->get_error_message());
    }
    $record['posts'][$old] = $id;
    $save();
    $data = json_decode($p['meta']['_breakdance_data'], true);
    $t = $rewrite($data['tree_json_string']);
    if ($is_home) {
        foreach (array(12, 13, 14) as $b) {
            $t = str_replace('"global_block":' . $b . ',', '"global_block":' . $new[$b] . ',', $t, $n);
            $t = str_replace('"global_block":' . $b . '}', '"global_block":' . $new[$b] . '}', $t, $n2);
            if ($n + $n2 < 1) {
                WP_CLI::error("Home page: block $b not found to remap");
            }
            $record['block_refs'][$b] = $n + $n2;
        }
        if (preg_match('/"global_block":(12|13|14)[,}]/', $t)) {
            WP_CLI::error('Home page: a library block id is left');
        }
    }
    $left = preg_replace('#https?:(\\\\)?/(\\\\)?/glowplylibrary\.com(\\\\)?/elbarry-library(\\\\)?/wp-content(\\\\)?/[^"]*#', '', $t);
    if (strpos($left, 'glowplylibrary.com') !== false) {
        WP_CLI::error("$old: a library link is left after the rewrite");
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
    WP_CLI::log("{$p['post_type']} «{$p['post_title']}»: $old -> $id");
}
foreach ($new as $id) {
    \Breakdance\Render\generateCacheForPost($id);
}
$record['done'] = gmdate('c');
$save();
WP_CLI::success('Staged: ' . wp_json_encode($record['posts']));
