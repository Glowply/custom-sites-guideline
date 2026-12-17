<?php
// Set only meta.thumbnailUrl of the picker entry whose url is https://glowplylibrary.com/<slug>/ by replacing its old URL text once.
[$slug, $new] = [getenv('OT_SLUG'), getenv('OT_NEW')];
$f = getenv('HOME') . '/public_html/wp-content/glowply_websites.json';
$raw = file_get_contents($f); $j = json_decode($raw, true);
$hit = array_values(array_filter($j, function ($e) use ($slug) { return ($e['url'] ?? '') === "https://glowplylibrary.com/$slug/"; }));
if (count($hit) !== 1) { fwrite(STDERR, "entries for $slug: " . count($hit) . "\n"); exit(1); }
$old = $hit[0]['meta']['thumbnailUrl'];
$forms = [$old => $new, str_replace('/', '\/', $old) => str_replace('/', '\/', $new)];
$n = 0; foreach ($forms as $a => $b) { $c = substr_count($raw, $a); if ($c) { $raw = str_replace($a, $b, $raw); $n += $c; } }
if ($n !== 1) { fwrite(STDERR, "old url found $n times; nothing written\n"); exit(1); }
$after = json_decode($raw, true); if (!is_array($after) || count($after) !== count($j)) { fwrite(STDERR, "json check failed\n"); exit(1); }
foreach ($j as $k => $e) { $x = $after[$k]; if ($x['url'] === "https://glowplylibrary.com/$slug/") { $x['meta']['thumbnailUrl'] = $old; } if ($x !== $e) { fwrite(STDERR, "entry $k would change beyond the thumbnail\n"); exit(1); } }
file_put_contents($f, $raw);
echo "$slug: $old -> $new\n";
