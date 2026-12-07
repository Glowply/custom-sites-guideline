<?php
/**
 * Undo switch-on.php: the Souq design back on, the El Barry templates off, and every option
 * switch-on.php changed (design options, Variables, selectors, front page) put back from the record.
 * The El Barry posts stay, switched off, with the home page as a draft again, so switch-on.php can run
 * again. Nothing is deleted. NOT RUN YET (written with switch-on.php, 2026-12-07).
 *
 *   ssh <client> 'cd public_html && wp eval-file - --user=1' < switch-off.php
 */
use function Breakdance\Data\get_meta;
use function Breakdance\Data\set_meta;

$record_file = getenv('HOME') . '/elbarry-import/record.json';
$rec = json_decode((string) @file_get_contents($record_file), true);
if (!$rec || empty($rec['switched_on']) || empty($rec['before'])) {
    WP_CLI::error('Not switched on (~/elbarry-import/record.json)');
}
foreach ($rec['before'] as $o => $v) {
    if ($v === null) {
        delete_option($o);
    } else {
        update_option($o, $v);
    }
}
$set_disabled = function ($id, $disabled) {
    $ts = json_decode((string) get_meta($id, '_breakdance_template_settings'), true);
    $ts['disabled'] = $disabled;
    set_meta($id, '_breakdance_template_settings', wp_json_encode($ts));
};
$p = $rec['posts'];
foreach (array($p[15], $p[16], $p[33], $p[36]) as $id) {
    $set_disabled($id, true);
}
foreach (array(306, 307, 308, 309) as $id) {
    $set_disabled($id, false);
}
wp_update_post(array('ID' => $p[17], 'post_status' => 'draft'));
\Breakdance\BreakdanceOxygen\Selectors\getOxySelectors(true);
\Breakdance\Render\generateCacheForGlobalSettings();
foreach (array(306, 307, 308, 309, 310) as $id) {
    \Breakdance\Render\generateCacheForPost($id);
}
$rec['switched_off'] = gmdate('c');
unset($rec['switched_on'], $rec['before']);
file_put_contents($record_file, wp_json_encode($rec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
WP_CLI::success('Souq design back on; El Barry staged again.');
