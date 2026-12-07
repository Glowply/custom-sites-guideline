<?php
/**
 * Copies the library's fixed `glowplylib-pdp-price` class onto the store (2026-12-07, after switch-on).
 * The store has shipping rates, so Glowply appends its shipping note (glowply-ship-pnote) inside the
 * book page's price row, where the old price has order 1: the note landed between the two prices.
 * The library's class now has a child `& .glowply-ship-pnote` (flex-basis 100%, order 2), added there
 * with insert-stylesheet (../build/site/templates/templates.css). This replaces the store's copy of
 * that one selector with the library's, after checking the store's copy is the one the import brought.
 *
 *   scp pdp-price-selector.json <client>:elbarry-import/   (the library's selector, as JSON)
 *   ssh <client> 'cd public_html && wp eval-file - --user=1' < price-note.php
 */
use function Breakdance\Data\get_global_option;
use function Breakdance\Data\set_global_option;

$dir = getenv('HOME') . '/elbarry-import';
$record_file = $dir . '/record.json';
$rec = json_decode((string) @file_get_contents($record_file), true);
if (!$rec || empty($rec['switched_on'])) {
    WP_CLI::error('The El Barry design is not switched on');
}
if (!empty($rec['price_note'])) {
    WP_CLI::error('Already done at ' . $rec['price_note']['at']);
}
$new = json_decode((string) @file_get_contents($dir . '/pdp-price-selector.json'), true);
if (!$new || ($new['name'] ?? '') !== 'glowplylib-pdp-price') {
    WP_CLI::error('pdp-price-selector.json missing or not glowplylib-pdp-price');
}
$lib = json_decode(file_get_contents($dir . '/libelbarry.json'), true);
$imported = null;
foreach (json_decode($lib['options']['breakdance_oxy_selectors_json_string'], true) as $s) {
    if ($s['id'] === $new['id']) {
        $imported = $s;
    }
}
$sels = get_global_option('oxy_selectors_json_string') ?: array();
$at = null;
foreach ($sels as $i => $s) {
    if ($s['id'] === $new['id']) {
        $at = $i;
    }
}
if ($at === null || !$imported) {
    WP_CLI::error('glowplylib-pdp-price is not on the store or not in the import');
}
if (wp_json_encode($sels[$at]) !== wp_json_encode($imported)) {
    WP_CLI::error("The store's glowplylib-pdp-price differs from the imported one: not overwriting it");
}
$rec['price_note'] = array('at' => gmdate('c'), 'before' => $sels[$at]);
file_put_contents($record_file, wp_json_encode($rec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
$sels[$at] = $new;
set_global_option('oxy_selectors_json_string', $sels);
\Breakdance\BreakdanceOxygen\Selectors\getOxySelectors(true);
\Breakdance\Render\generateCacheForGlobalSettings();
WP_CLI::success('glowplylib-pdp-price now has the shipping-note rule');
