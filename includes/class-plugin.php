<?php
/**
 * Main plugin service container.
 *
 * @package Pinnit
 */

namespace Pinnit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Pinnit's WordPress integration.
 */
final class Plugin {
	/**
	 * Shared plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the shared plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load plugin translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'pinnit',
			false,
			dirname( plugin_basename( PINNIT_FILE ) ) . '/languages'
		);
	}
}
