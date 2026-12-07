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

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'pinnit migrate-legacy', array( $this, 'run_legacy_migration' ) );
		}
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

	/**
	 * User-initiated legacy migration entry point (WP-CLI).
	 *
	 * [--guest-legacy-id=<id>]
	 * : The legacy gb_mylist_guest cookie value from the current browser, to
	 * import that guest list. Without it, only authenticated users' rows move.
	 *
	 * [--batch=<n>]
	 * : Rows per batch. Default 100.
	 *
	 * @param array<int, string>    $args       Positional args.
	 * @param array<string, string> $assoc_args Flags.
	 * @return void
	 */
	public function run_legacy_migration( array $args, array $assoc_args ) {
		$args = array();
		if ( ! empty( $assoc_args['guest-legacy-id'] ) ) {
			$args['guest_legacy_id'] = (string) $assoc_args['guest-legacy-id'];
		}
		if ( ! empty( $assoc_args['batch'] ) ) {
			$args['batch_size'] = absint( $assoc_args['batch'] );
		}

		$result = Migration::run( $args );

		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}

		\WP_CLI::success(
			sprintf(
				'Imported %d, duplicates %d, malformed %d, missing posts %d, guests skipped %d.',
				$result['imported'],
				$result['skipped_dupe'],
				$result['skipped_malformed'],
				$result['skipped_missing_post'],
				$result['skipped_guest']
			)
		);
	}
}
