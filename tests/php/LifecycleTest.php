<?php
/**
 * Lifecycle tests: deactivation retention and deliberate uninstall.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Identity;
use Pinnit\Repository;
use Pinnit\Schema;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Lifecycle component.
 *
 * @covers \Pinnit\Schema
 * @covers \Pinnit\Settings
 */
class LifecycleTest extends TestCase {

	/**
	 * Test: reactivation preserves user data.
	 */
	public function test_reactivation_preserves_user_data(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		wp_set_current_user( $user_id );
		Repository::add_item( Identity::owner_for_write(), $post_id );

		// Simulate deactivation (no-op) followed by reactivation's install.
		Schema::install();

		wp_set_current_user( $user_id );
		$this->assertSame( 1, Repository::count_items( Identity::owner_for_write() ) );
	}

	/**
	 * Test: activation hook installs schema on single site.
	 */
	public function test_activation_hook_installs_schema_on_single_site(): void {
		// Simulate a fresh activation: no schema version, no tables.
		Schema::uninstall();
		delete_option( 'pinnit_schema_version' );

		$this->assertSame( '', Schema::installed_version() );

		do_action( 'activate_' . plugin_basename( PINNIT_FILE ), false );

		$this->assertSame( PINNIT_SCHEMA_VERSION, Schema::installed_version() );
		$this->assertNotNull( $this->table_exists( Schema::items_table() ) );
		$this->assertNotNull( $this->table_exists( Schema::shares_table() ) );
	}

	/**
	 * Test: activation hook network flag on single site still installs.
	 */
	public function test_activation_hook_network_flag_on_single_site_still_installs(): void {
		// is_multisite() is false in this suite, so the network-activation
		// guard must not trigger even with the network flag set. The multisite
		// branch itself cannot run in a single-site test environment.
		Schema::uninstall();
		delete_option( 'pinnit_schema_version' );

		do_action( 'activate_' . plugin_basename( PINNIT_FILE ), true );

		$this->assertSame( PINNIT_SCHEMA_VERSION, Schema::installed_version() );
	}

	/**
	 * Test: uninstall without optin retains data.
	 */
	public function test_uninstall_without_optin_retains_data(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		wp_set_current_user( $user_id );
		Repository::add_item( Identity::owner_for_write(), $post_id );
		wp_set_current_user( 0 );

		$this->include_uninstall();

		$this->assertNotNull( $this->table_exists( Schema::items_table() ), 'Data must be retained by default.' );
		$this->assertTrue( $this->option_row_exists( Settings::OPTION ) );
		$this->assertSame( 1, Repository::count_items( \Pinnit\Owner::from_user( $user_id ) ) );
	}

	/**
	 * Test: uninstall with optin drops data.
	 */
	public function test_uninstall_with_optin_drops_data(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		wp_set_current_user( $user_id );
		Repository::add_item( Identity::owner_for_write(), $post_id );
		wp_set_current_user( 0 );

		Settings::save( array( 'delete_on_uninstall' => true ) );

		$this->include_uninstall();

		$this->assertNull( $this->table_exists( Schema::items_table() ) );
		$this->assertNull( $this->table_exists( Schema::shares_table() ) );
		$this->assertFalse( $this->option_row_exists( Settings::OPTION ) );
		$this->assertFalse( $this->option_row_exists( 'pinnit_schema_version' ) );
	}

	/**
	 * Load uninstall.php as WordPress does when the plugin is deleted.
	 */
	private function include_uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}

		include PINNIT_PATH . 'uninstall.php';
	}

	/**
	 * Whether a database table with the given name exists.
	 *
	 * @param string $table Full table name, including the prefix.
	 * @return string|null The table name when it exists, otherwise null.
	 */
	private function table_exists( string $table ): ?string {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	}
}
