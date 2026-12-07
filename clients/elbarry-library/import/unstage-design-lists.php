<?php
/**
 * Puts Breakdance's Variables and class-selector lists (and their collections) back exactly as the
 * pre-import backup holds them. Run once on 2026-12-07, minutes after the first import-staged.php run:
 * adding the build's 52 Variables and 89 classes changed nothing visitors see, but every page then
 * loaded two more Google fonts, a new variables.css, and a selectors.css twice the size. They now come
 * with switch-on.php instead. The imported posts (switched off, draft) stay.
 *
 *   ssh <client> 'cd public_html && BACKUP=~/backups/elbarry-pre-import-<stamp> wp eval-file - --user=1' \
 *     < unstage-design-lists.php
 */
$backup = getenv('BACKUP');
$opts = json_decode((string) @file_get_contents($backup . '/design-options.json'), true);
if (!$opts) {
    WP_CLI::error("No design-options.json in BACKUP ($backup)");
}
$record_file = getenv('HOME') . '/elbarry-import/record.json';
$record = json_decode((string) @file_get_contents($record_file), true);
if (!$record || empty($record['posts'])) {
    WP_CLI::error('No import record');
}
if (!empty($record['design_lists_restored'])) {
    WP_CLI::error('Already restored at ' . $record['design_lists_restored']);
}
$names = array('breakdance_variables_json_string', 'breakdance_variables_collections_json_string',
    'breakdance_oxy_selectors_json_string', 'breakdance_oxy_selectors_collections_json_string');
foreach ($names as $o) {
    if (!array_key_exists($o, $opts)) {
        WP_CLI::error("$o is not in the backup");
    }
}
foreach ($names as $o) {
    update_option($o, $opts[$o]);
    WP_CLI::log("$o restored (" . strlen((string) $opts[$o]) . ' bytes)');
}
\Breakdance\BreakdanceOxygen\Selectors\getOxySelectors(true);
\Breakdance\Render\generateCacheForGlobalSettings();
$record['design_lists_restored'] = gmdate('c');
$record['variables_pending'] = $record['variables'] ?? array();
$record['selectors_pending'] = $record['selectors'] ?? array();
unset($record['variables'], $record['selectors']);
file_put_contents($record_file, wp_json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
WP_CLI::success('Variables and selectors are as before the import');
