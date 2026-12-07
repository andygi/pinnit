<?php
/**
 * Legacy GD Mylist migration tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Identity;
use Pinnit\Migration;
use Pinnit\Repository;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @covers \Pinnit\Migration
 */
class MigrationTest extends TestCase {

	private const GUEST_LEGACY_ID = '123456789001';

	private int $user_id;
	private int $post_a;
	private int $post_b;

	public function setUp(): void {
		parent::setUp();

		$this->user_id = self::factory()->user->create();
		$this->post_a  = self::factory()->post->create();
		$this->post_b  = self::factory()->post->create();
	}

	public function test_missing_source_table_is_reported(): void {
		$result = Migration::run();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'pinnit_migration_source_missing', $result->get_error_code() );
		$this->assertSame( 'idle', Migration::status()['status'] );
	}

	public function test_wrong_source_schema_is_reported(): void {
		global $wpdb;

		$table = $this->create_legacy_table();
		$wpdb->query( "ALTER TABLE `{$table}` DROP COLUMN `insert_date`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- test fixture.

		$result = Migration::run();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'pinnit_migration_source_invalid', $result->get_error_code() );
		$this->assertContains( 'insert_date', $result->get_error_data()['missing'] );
	}

	public function test_migration_maps_user_rows_and_skips_other_guests(): void {
		$this->create_legacy_table(
			array(
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_b,
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => self::GUEST_LEGACY_ID,
				),
				array(
					'item_id' => (string) $this->post_b,
					'user_id' => '555000111222',
				),
			)
		);

		$result = Migration::run();

		$this->assertNotInstanceOf( \WP_Error::class, $result, $result instanceof \WP_Error ? $result->get_error_message() : '' );
		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( 2, $result['imported'] );
		$this->assertSame( 2, $result['skipped_guest'] );

		// The matching user owns both rows.
		$owner = \Pinnit\Owner::from_user( $this->user_id );
		$this->assertTrue( Repository::has_item( $owner, $this->post_a ) );
		$this->assertTrue( Repository::has_item( $owner, $this->post_b ) );
	}

	public function test_matching_legacy_cookie_imports_that_guest_list(): void {
		$this->create_legacy_table(
			array(
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => self::GUEST_LEGACY_ID,
				),
				array(
					'item_id' => (string) $this->post_b,
					'user_id' => '999888777666',
				),
			)
		);

		$token                             = Identity::generate_token();
		$_COOKIE[ Identity::GUEST_COOKIE ] = $token;

		$result = Migration::run( array( 'guest_legacy_id' => self::GUEST_LEGACY_ID ) );

		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( 1, $result['imported'] );
		$this->assertSame( 1, $result['skipped_guest'] );

		$guest = \Pinnit\Owner::from_guest_hash( Identity::hash_token( $token ) );
		$this->assertTrue( Repository::has_item( $guest, $this->post_a ) );
		$this->assertFalse( Repository::has_item( $guest, $this->post_b ) );
	}

	/**
	 * Legacy settings with a safe Pinnit equivalent are mapped on the first
	 * run only; retries never re-apply them.
	 *
	 * @return void
	 */
	public function test_migration_maps_legacy_settings_once(): void {
		update_option( 'gd_mylist_settings', array( 'is_anonymous_allowed' => 'false' ) );
		$this->create_legacy_table( array() );

		$result = Migration::run();

		$this->assertSame( 'complete', $result['status'] );
		$this->assertFalse( Settings::get( 'guest_lists_enabled' ), 'Legacy anonymous=false disables guest lists.' );
		$this->assertFalse( $result['settings_mapped']['mapped']['guest_lists_enabled'] );

		// A retry must not re-apply settings, even if the legacy option changed.
		update_option( 'gd_mylist_settings', array( 'is_anonymous_allowed' => 'true' ) );
		$retry = Migration::run();

		$this->assertSame( 'complete', $retry['status'] );
		$this->assertFalse(
			Settings::get( 'guest_lists_enabled' ),
			'Settings map only on the fresh run; the retry keeps the mapped value.'
		);

		delete_option( 'gd_mylist_settings' );
	}

	/**
	 * A missing legacy settings option records the skip and leaves Pinnit
	 * settings untouched.
	 *
	 * @return void
	 */
	public function test_migration_without_legacy_settings_maps_nothing(): void {
		delete_option( 'gd_mylist_settings' );
		$this->create_legacy_table( array() );

		$result = Migration::run();

		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( array(), $result['settings_mapped']['mapped'] );
		$this->assertSame( 'missing', $result['settings_mapped']['skipped']['gd_mylist_settings'] );
	}

	public function test_malformed_rows_and_missing_posts_are_skipped(): void {
		$this->create_legacy_table(
			array(
				array(
					'item_id' => 'not-numeric',
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => '',
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => '',
				),
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => 'not-a-user',
				),
				array(
					'item_id' => '99999999',
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_b,
					'user_id' => (string) $this->user_id,
				),
			)
		);

		$result = Migration::run();

		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( 1, $result['imported'] );
		$this->assertSame( 4, $result['skipped_malformed'] );
		$this->assertSame( 1, $result['skipped_missing_post'] );
		$this->assertSame( 0, $result['skipped_guest'] );
	}

	public function test_duplicate_legacy_rows_import_once(): void {
		$this->create_legacy_table(
			array(
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
			)
		);

		$result = Migration::run();

		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( 1, $result['imported'] );
		$this->assertSame( 2, $result['skipped_dupe'] );
		$this->assertSame( 1, Repository::count_items( \Pinnit\Owner::from_user( $this->user_id ) ) );
	}

	public function test_repeat_migration_is_safe_and_source_is_preserved(): void {
		$table  = $this->create_legacy_table(
			array(
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $this->post_b,
					'user_id' => (string) $this->user_id,
				),
			)
		);
		$before = $this->legacy_row_count( $table );

		$first  = Migration::run();
		$second = Migration::run();

		$this->assertSame( 2, $first['imported'] );
		$this->assertSame( 'complete', $second['status'] );
		$this->assertSame( 0, $second['imported'], 'Repeat runs import nothing new.' );
		$this->assertSame( 0, $second['skipped_dupe'], 'Rows before the resume point are not reprocessed.' );
		$this->assertSame( $before, $this->legacy_row_count( $table ), 'The legacy table must never change.' );
		$this->assertSame( 2, Repository::count_items( \Pinnit\Owner::from_user( $this->user_id ) ) );
	}

	public function test_migration_resumes_from_recorded_progress(): void {
		$this->create_legacy_table(
			array(
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
			)
		);

		// Simulate a previously interrupted run that already passed row 1.
		update_option(
			Migration::STATUS_OPTION,
			array(
				'status'   => 'failed',
				'imported' => 0,
				'last_id'  => 1,
			)
		);

		$result = Migration::run();

		$this->assertSame( 'complete', $result['status'] );
		$this->assertSame( 0, $result['imported'], 'Rows before the resume point are not re-imported.' );
	}

	public function test_failed_partial_migration_preserves_progress_and_retries_failed_row(): void {
		register_post_type(
			'book',
			array(
				'public' => true,
			)
		);
		$book_id = self::factory()->post->create( array( 'post_type' => 'book' ) );

		$table       = $this->create_legacy_table(
			array(
				array(
					'item_id' => (string) $this->post_a,
					'user_id' => (string) $this->user_id,
				),
				array(
					'item_id' => (string) $book_id,
					'user_id' => (string) $this->user_id,
				),
			)
		);
		$source_rows = $this->legacy_row_count( $table );

		$failed = Migration::run();
		$this->assertSame( 'failed', $failed['status'] );
		$this->assertSame( 1, $failed['last_id'], 'The failed row remains eligible while prior progress is retained.' );
		$this->assertSame( 1, $failed['imported'] );
		$this->assertSame( $source_rows, $this->legacy_row_count( $table ), 'Failure leaves the source table untouched.' );

		Settings::save(
			array(
				'allowed_post_types' => array( 'post', 'page', 'book' ),
			)
		);
		$retried = Migration::run();
		$this->assertSame( 'complete', $retried['status'] );
		$this->assertSame( 1, $retried['imported'] );
		$this->assertSame( 0, $retried['skipped_dupe'], 'Retry resumes after the last successfully processed row.' );
		$this->assertSame( 2, Repository::count_items( \Pinnit\Owner::from_user( $this->user_id ) ) );
		$this->assertSame( $source_rows, $this->legacy_row_count( $table ), 'Retry continues to leave the source table untouched.' );
	}

	public function test_status_defaults_to_idle(): void {
		$status = Migration::status();

		$this->assertSame( 'idle', $status['status'] );
		$this->assertSame( 0, $status['imported'] );
		$this->assertSame( 0, $status['last_id'] );
	}
}
