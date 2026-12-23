<?php
/**
 * Plugin Name:       Section Kit
 * Description:       Page sections on Secure Custom Fields: a Flexible Content form instead of the block editor, the markup in the theme's sections/<slug>/view.php, escaping helpers, site contacts, read-only field groups outside the local project, Latin slugs.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.3
 * Text Domain:       section-kit
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 *
 * @package Section_Kit
 */

defined( 'ABSPATH' ) || exit;

const SECKIT_VERSION = '0.1.0';

require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/sections.php';
require_once __DIR__ . '/inc/field-groups.php';
require_once __DIR__ . '/inc/site-contacts.php';
require_once __DIR__ . '/inc/transliteration.php';

/**
 * Translations shipped with the plugin (languages/section-kit-<locale>.mo).
 *
 * @return void
 */
function seckit_load_textdomain() {
	load_plugin_textdomain( 'section-kit', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'seckit_load_textdomain', 0 );
