<?php
/**
 * Main plugin service container.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_action;
use function load_plugin_textdomain;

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

		( new Schema() )->register();
		( new Settings() )->register();
		( new Identity() )->register();
		( new REST_Controller() )->register();
		( new Admin_Settings_Page() )->register();
		( new Frontend() )->register();
		( new Shortcodes() )->register();
		( new Block() )->register();
		( new Privacy() )->register();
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
