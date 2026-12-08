<?php
/**
 * Shared test-case setup for Pinnit integration tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Frontend;
use Pinnit\Schema;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Guarantees a clean Pinnit schema for every test.
 */
abstract class TestCase extends \WP_UnitTestCase {

	/**
	 * Reset Pinnit storage between tests.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		// The WP test suite rewrites CREATE TABLE into CREATE TEMPORARY TABLE;
		// Pinnit's schema tests must exercise real tables and constraints.
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );

		Schema::uninstall();
		delete_option( 'pinnit_schema_version' );
		Schema::install();
		Settings::save( Settings::defaults() ); // Rebuilds the static settings cache.

		$_COOKIE = array();
	}

	/**
	 * Tear down current-user state.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		wp_set_current_user( 0 );

		parent::tearDown();
	}

	/**
	 * Reset request-scoped render state that persists across tests: the
	 * conditional-enqueue flag, the script/style queue, and the block
	 * registry entry created by earlier init hooks.
	 *
	 * @return void
	 */
	protected function reset_render_state(): void {
		$rendered = new \ReflectionProperty( Frontend::class, 'rendered' );
		$rendered->setAccessible( true );
		$rendered->setValue( null, false );

		wp_dequeue_script( Frontend::SCRIPT_HANDLE );
		wp_dequeue_style( Frontend::SCRIPT_HANDLE );

		if ( \WP_Block_Type_Registry::get_instance()->is_registered( 'pinnit/list' ) ) {
			unregister_block_type( 'pinnit/list' );
		}
	}

	/**
	 * Re-register the pinnit/list block after reset_render_state() unregistered
	 * it. Calls Pinnit's own registration callback instead of re-firing the
	 * init action: on current WordPress, init re-registers core block types,
	 * block bindings sources, icon collections, and icons, and those duplicate
	 * registrations raise _doing_it_wrong notices that the WP test suite
	 * reports as failures.
	 *
	 * @return void
	 */
	protected function register_list_block(): void {
		( new \Pinnit\Block() )->register_block();
	}

	/**
	 * Whether an option row exists. get_option() is not usable here because
	 * register_setting() supplies a default that masks deletion.
	 *
	 * @param string $name Option name.
	 * @return bool
	 */
	protected function option_row_exists( string $name ): bool {
		global $wpdb;

		return null !== $wpdb->get_var(
			$wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s", $name )
		);
	}
}
