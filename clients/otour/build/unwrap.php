<?php
// Removes the text-wrapper rules ("X > .bde-f-text", no :not) that this build's generator wrote once and no longer
// writes. Only rules whose full selector ends in ">.bde-f-text" and that the current design.css does not contain.
// OT_DRY=1 lists only.
$slug = getenv('OT_SLUG');
$css = file_get_contents(getenv('HOME') . "/otour-build/$slug/gen/design.css");
$norm = function ($s) { return preg_replace('/\s+/', ' ', preg_replace('/\s*>\s*/', '>', trim($s))); };
$keep = [];
if (preg_match_all('/([^{}\n]+)\{/', $css, $m)) { foreach ($m[1] as $s) { foreach (explode(',', $s) as $x) { $keep[$norm($x)] = 1; } } }
$r = wp_get_ability('breakdance/get-css-selectors')->execute(['include_properties' => true]);
if (is_wp_error($r)) { echo 'ERR ', $r->get_error_message(), "\n"; return; }
$del = []; $seen = 0;
$walk = function ($list, $parent) use (&$walk, &$del, &$seen, $norm, $keep) {
  foreach ($list as $s) {
    $seen++;
    $name = $s['name'];
    if ($parent === null) { $full = ($s['type'] ?? '') === 'class' ? ".$name" : $name; }
    else { $full = strpos($name, '&') !== false ? str_replace('&', $parent, $name) : "$parent $name"; }
    $n = $norm($full);
    if (preg_match("/>\\.bde-f-text(:not\\(\\[class\\*=\"[a-z]+-\"\\]\\))?$/", $n) && !isset($keep[$n])) { $del[$s["id"]] = $n; }
    $walk($s['children'] ?? [], $full);
  }
};
$walk($r['selectors'], null);
echo "$seen rules, ", count($del), " to remove:\n", implode("\n", $del), "\n";
if (!getenv('OT_DRY') && $del) { $x = wp_get_ability('breakdance/delete-css-selectors')->execute(['ids' => array_map('strval', array_keys($del))]); echo is_wp_error($x) ? 'ERR ' . $x->get_error_message() : json_encode($x), "\n"; }
