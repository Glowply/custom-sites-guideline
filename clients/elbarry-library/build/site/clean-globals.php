<?php
/**
 * El Barry library subsite: removes from the global settings what make-site.php copied from the main
 * site's own settings (there before the design was seeded, ~/backups/elbarry-library-preseed-*) and the
 * design never set: the secondary button's outline, width, background, 8px corners, 300ms transition and
 * 16×24 padding, and a two-colour palette. They made the product cards' «إضافة إلى السلة» wrap onto two
 * lines. What stays is what the Glowply seed writes (as on the 7S template). The value before is kept in
 * option glowply_elbarry_globals_before. Refuses to run twice.
 *
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < clean-globals.php
 */
if (get_current_blog_id() === 1) {
    WP_CLI::error('Run this on the subsite, not the main site');
}
if (get_option('glowply_elbarry_globals_before') !== false) {
    WP_CLI::error('Already cleaned');
}
$raw = get_option('breakdance_global_settings_json_string');
$g = json_decode(json_decode($raw));          // stored as a JSON string of the JSON
if (!$g || empty($g->settings)) {
    WP_CLI::error('Unexpected global settings format');
}
update_option('glowply_elbarry_globals_before', $raw, false);
$removed = array();
foreach (array('background', 'outline', 'width', 'no_fill_on_hover', 'corners', 'corner_radius', 'effects', 'size') as $k) {
    if (isset($g->settings->buttons->secondary->$k)) {
        unset($g->settings->buttons->secondary->$k);
        $removed[] = "buttons.secondary.$k";
    }
}
if (isset($g->settings->colors->palette)) {
    unset($g->settings->colors->palette);
    $removed[] = 'colors.palette';
}
update_option('breakdance_global_settings_json_string', wp_json_encode(wp_json_encode($g)));
\Breakdance\Render\generateCacheForGlobalSettings();
WP_CLI::success('Removed ' . implode(', ', $removed));
