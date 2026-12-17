<?php
// php colour-system.php <slug>...: per library subsite, which colour system it exports (seeded --store-* Variables = new format, or the five bde-palette colours).
function c($s, $a) { $ch = curl_init("https://glowplylibrary.com/$s/wp-admin/admin-ajax.php"); curl_setopt_array($ch, [CURLOPT_POST => 1, CURLOPT_POSTFIELDS => "action=$a", CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 20]); return json_decode((string) curl_exec($ch), true); }
foreach (array_slice($argv, 1) as $s) {
  $v = c($s, 'breakdance_get_variables_for_design_library'); $g = c($s, 'breakdance_get_global_settings_for_design_library');
  $n = 0; foreach ((array) ($v['variables'] ?? []) as $x) if (strpos($x['cssVariableName'] ?? '', 'store-') === 0) $n++;
  $pal = json_encode($g['globalSettings']['settings']['colors'] ?? null);
  printf("%-24s store-* variables %3d   bde-palette %s\n", $s, $n, strpos((string) $pal, 'bde-palette-text') !== false ? 'yes' : 'no');
}
