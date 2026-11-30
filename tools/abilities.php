<?php
/**
 * Lists every ability registered on the store this WP-CLI runs in: name, read or write, label.
 * Read by ssh-abilities.sh through `wp eval-file -`. Changes nothing.
 *
 * An empty list, or only a handful of core ones, means GLOWPLY_ALLOW_AGENTS is not set in
 * wp-config.php: glowply-builder-patch then keeps every breakdance/* and glowply/* ability
 * unregistered (ABILITIES.md, "The switch").
 */
$rows = [];
foreach (wp_get_abilities() as $ability) {
    $annotations = $ability->get_meta_item('annotations');
    $rows[] = [
        'name'  => $ability->get_name(),
        'mode'  => !empty($annotations['readonly']) ? 'read' : 'write',
        'label' => $ability->get_label(),
    ];
}
usort($rows, function ($a, $b) { return strcmp($a['name'], $b['name']); });
echo wp_json_encode(['count' => count($rows), 'abilities' => $rows],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
