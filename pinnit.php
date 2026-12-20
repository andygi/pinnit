<?php
/**
 * Plugin Name: Pinnit
 * Plugin URI: https://www.gekode.eu/pinnit
 * Description: Pinnit is a wishlist plugin: visitors pin posts, keep a personal wishlist, and share it as a read-only link.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.3
 * Author: AndyGi
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: pinnit
 *
 * @package Pinnit
 */

namespace Pinnit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'PINNIT_VERSION' ) ) {
	define( 'PINNIT_VERSION', '1.0.0' );
}

if ( ! defined( 'PINNIT_FILE' ) ) {
	define( 'PINNIT_FILE', __FILE__ );
}

if ( ! defined( 'PINNIT_PATH' ) ) {
	define( 'PINNIT_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'PINNIT_URL' ) ) {
	define( 'PINNIT_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'PINNIT_SCHEMA_VERSION' ) ) {
	define( 'PINNIT_SCHEMA_VERSION', '1' );
}

require_once PINNIT_PATH . 'includes/autoloader.php';

register_activation_hook(
	__FILE__,
	static function ( $network_wide ): void {
		// v1 targets single-site installations: on multisite, stop a network
		// activation here with an explanation. The hook fires before WordPress
		// adds the plugin to the active list, so wp_die leaves it deactivated.
		if ( $network_wide && is_multisite() ) {
			wp_die(
				esc_html__( 'Pinnit v1 supports single-site WordPress installations only. Network activation on multisite is not supported, so Pinnit was not activated. If you use multisite, activate Pinnit on each site individually instead.', 'pinnit' ),
				esc_html__( 'Pinnit cannot be network-activated', 'pinnit' ),
				array( 'response' => 200 )
			);
		}

		Schema::install();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		// Deactivation deliberately preserves user data (docs/data-model.md).
	}
);

Plugin::instance()->register();
