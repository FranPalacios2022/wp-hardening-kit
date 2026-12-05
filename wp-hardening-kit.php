<?php
/**
 * Plugin Name:       WP Hardening Kit
 * Description:       Lightweight, toggleable hardening for WordPress: hides version info, disables XML-RPC, blocks user enumeration, sends security headers and more.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Francisco Palacios
 * Author URI:        https://github.com/FranPalacios2022
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-hardening-kit
 *
 * @package WPHK
 */

defined( 'ABSPATH' ) || exit;

define( 'WPHK_VERSION', '1.0.0' );
define( 'WPHK_FILE', __FILE__ );

require_once __DIR__ . '/src/Options.php';
require_once __DIR__ . '/src/Hardening.php';
require_once __DIR__ . '/src/SiteHealth.php';
require_once __DIR__ . '/src/SettingsPage.php';

add_action(
	'plugins_loaded',
	static function () {
		$options = new \WPHK\Options();

		( new \WPHK\Hardening( $options ) )->register();
		( new \WPHK\SiteHealth() )->register();

		if ( is_admin() ) {
			( new \WPHK\SettingsPage( $options ) )->register();
		}
	}
);
