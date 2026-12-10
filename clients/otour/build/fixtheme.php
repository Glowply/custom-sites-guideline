<?php
/* Store the "theme off" switch and the zero theme's folder the way the working library sites hold them.
   Only on an otour site (refuses others). */
$slug = (string) getenv('OT_SLUG');
if (!$slug || get_current_blog_id() === 1 || trim(get_blog_details()->path, '/') !== $slug) { WP_CLI::error('wrong site'); }
$root = WP_PLUGIN_DIR . '/glowply-builder-breakdance-3.0.1/plugin/themeless/themes';
if (!is_dir("$root/breakdance-zero")) { WP_CLI::error("no zero theme at $root"); }
$was = ['breakdance_is_theme_disabled' => get_option('breakdance_is_theme_disabled'), 'template_root' => get_option('template_root'), 'stylesheet_root' => get_option('stylesheet_root')];
update_option('breakdance_is_theme_disabled', 'true');
update_option('template_root', $root);
update_option('stylesheet_root', $root);
wp_clean_themes_cache();
echo wp_json_encode(['was' => $was, 'now' => ['disabled' => \Breakdance\Themeless\ThemeDisabler\is_theme_disabled(), 'dir' => get_template_directory()]], JSON_UNESCAPED_SLASHES), "\n";
