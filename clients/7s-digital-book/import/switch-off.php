<?php
/**
 * Undo switch-on.php: the Souq design back on, the 7S templates off, the old front page and the
 * old design options restored from the record. The 7S posts, photo, variables and classes stay
 * (switched off), so switch-on.php can run again. Nothing is deleted.
 */
use function Breakdance\Data\get_meta;
use function Breakdance\Data\set_meta;

$rec = get_option('glowply_7s_import');
if (!$rec || empty($rec['switched_on']) || empty($rec['before'])) {
    WP_CLI::error('Not switched on (glowply_7s_import)');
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
foreach (array(27, 44, 59, 62, 65) as $old) {
    $set_disabled($rec['posts'][$old], true);
}
foreach (array(312, 313, 314, 315) as $id) {
    $set_disabled($id, false);
}
wp_update_post(array('ID' => $rec['posts'][47], 'post_status' => 'draft'));
\Breakdance\Render\generateCacheForGlobalSettings();
unset($rec['switched_on'], $rec['before']);
$rec['switched_off'] = gmdate('c');
update_option('glowply_7s_import', $rec, false);
WP_CLI::success('Souq design back on; 7S staged again.');
