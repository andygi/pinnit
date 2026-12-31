<?php
/**
 * Schema installation and upgrade tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Schema component.
 *
 * @covers \Pinnit\Schema
 */
class SchemaTest extends TestCase {

	/**
	 * Test: install creates tables with unique constraints.
	 */
	public function test_install_creates_tables_with_unique_constraints(): void {
		global $wpdb;

		$items  = Schema::items_table();
		$shares = Schema::shares_table();

		$this->assertSame( $items, $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $items ) ) );
		$this->assertSame( $shares, $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $shares ) ) );

		$indexes = $wpdb->get_results( "SHOW INDEX FROM `{$items}`", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from prefix.
		$names   = array_column( $indexes, 'Key_name' );
		$this->assertContains( 'owner_item', $names );
		$this->assertContains( 'item_id', $names );
		$this->assertContains( 'PRIMARY', $names );

		$this->assertSame( '1', Schema::installed_version() );
	}

	/**
	 * Test: install is idempotent.
	 */
	public function test_install_is_idempotent(): void {
		$before = $this->items_row_count();

		Schema::install();
		Schema::install();

		$this->assertSame( 0, $this->items_row_count() - $before );
		$this->assertSame( '1', Schema::installed_version() );
	}

	/**
	 * Test: install preserves existing rows.
	 */
	public function test_install_preserves_existing_rows(): void {
		global $wpdb;

		$wpdb->insert(
			Schema::items_table(),
			array(
				'owner_type' => 'user',
				'owner_ref'  => '1',
				'item_id'    => 42,
				'created_at' => '2026-01-01 00:00:00',
			),
			array( '%s', '%s', '%d', '%s' )
		);

		Schema::install();

		$this->assertSame( 1, $this->items_row_count() );
		$this->assertSame( '1', Schema::installed_version() );
	}

	/**
	 * Test: upgrade runs when version is stale.
	 */
	public function test_upgrade_runs_when_version_is_stale(): void {
		global $wpdb;

		update_option( 'pinnit_schema_version', '0' );
		$wpdb->query( 'DROP TABLE IF EXISTS `' . Schema::shares_table() . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from prefix.

		$schema = new Schema();
		$schema->maybe_upgrade();

		$this->assertSame( '1', Schema::installed_version() );
		$this->assertNotNull(
			$wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', Schema::shares_table() ) )
		);
	}

	/**
	 * Test: uninstall drops tables and retention is explicit.
	 */
	public function test_uninstall_drops_tables_and_retention_is_explicit(): void {
		Schema::uninstall();

		global $wpdb;
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', Schema::items_table() ) ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', Schema::shares_table() ) ) );
	}

	/**
	 * Number of rows currently stored in the items table.
	 */
	private function items_row_count(): int {
		global $wpdb;

		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM `' . Schema::items_table() . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from prefix.
	}
}
