<?php
/**
 * El Barry library subsite: the client's logo (supplied by the owner, content/photos/logo-elbarry.png) in
 * Glowply's site settings, as the other library templates have theirs, so the header and footer
 * SiteLogo show it instead of the placeholder. Width 76, the mockup's header logo. Library only: on the
 * store, the logo is the merchant's own setting. Refuses when a logo is already set.
 *
 *   scp ../../content/photos/logo-elbarry.png <library>:elbarry-site/
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < logo.php
 */
if (get_current_blog_id() === 1) {
    WP_CLI::error('Run this on the subsite, not the main site');
}
$saved = get_option('glowply_site_elements', array());
if (!empty($saved['logo']['image_url'])) {
    WP_CLI::error('A logo is already set: ' . $saved['logo']['image_url']);
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$src = getenv('HOME') . '/elbarry-site/logo-elbarry.png';
$tmp = wp_tempnam('logo-elbarry.png');
copy($src, $tmp);
$id = media_handle_sideload(array('name' => 'logo-elbarry.png', 'tmp_name' => $tmp), 0, 'مكتبة البري');
if (is_wp_error($id)) {
    @unlink($tmp);
    WP_CLI::error('Logo import: ' . $id->get_error_message());
}
update_post_meta($id, '_wp_attachment_image_alt', 'مكتبة البري');
$saved = is_array($saved) ? $saved : array();
$saved['logo'] = array('image_id' => $id, 'image_url' => wp_get_attachment_url($id), 'width' => 76, 'link' => 'home', 'custom_link' => '');
update_option('glowply_site_elements', $saved);
$site = get_option('glowply_elbarry_site');
foreach (array(363, 365) as $old) {
    if (!empty($site['posts'][$old])) {
        \Breakdance\Render\generateCacheForPost($site['posts'][$old]);
    }
}
WP_CLI::success("Logo: attachment $id, width 76");
