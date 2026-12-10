<?php
/* Send a few CSS rules to an otour site (they replace those selectors' properties at that breakpoint). */
$slug = (string) getenv('OT_SLUG');
if (!$slug || get_current_blog_id() === 1 || trim(get_blog_details()->path, '/') !== $slug) { WP_CLI::error('wrong site'); }
$cfg = (require getenv('HOME') . '/otour-build/sites.php')[$slug];
$css = file_get_contents(getenv('OT_CSS'));
$r = wp_get_ability('breakdance/insert-stylesheet')->execute(['stylesheet' => $css, 'collection' => $cfg['name_plain'], 'variables_collection' => $cfg['name_plain'], 'css_prefix' => $cfg['P'] . '-']);
echo is_wp_error($r) ? $r->get_error_message() : wp_json_encode(array_diff_key($r, ['created' => 1]) + ['created_n' => count($r['created'] ?? [])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
