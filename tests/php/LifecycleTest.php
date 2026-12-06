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
 * @covers \Pinnit\Schema
 * @covers \Pinnit\Settings
 */
class LifecycleTest extends TestCase {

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
		$this->assertFalse( $this->option_row_exists( 'pinnit_legacy_migration' ) );
	}

	private function include_uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}

		include PINNIT_PATH . 'uninstall.php';
	}

	private function table_exists( string $table ): ?string {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	}
}
