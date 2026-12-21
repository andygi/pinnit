<?php
/**
 * Personal-data export and erase tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Owner;
use Pinnit\Privacy;
use Pinnit\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Privacy component.
 *
 * @covers \Pinnit\Privacy
 */
class PrivacyTest extends TestCase {

	/**
	 * The exporter is registered under the WordPress privacy API.
	 *
	 * @return void
	 */
	public function test_exporter_and_eraser_are_registered(): void {
		( new Privacy() )->register();

		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$erasers   = apply_filters( 'wp_privacy_personal_data_erasers', array() );

		$this->assertArrayHasKey( 'pinnit', $exporters );
		$this->assertArrayHasKey( 'pinnit', $erasers );
	}

	/**
	 * The exporter reports a user's pinned items with title and URL.
	 *
	 * @return void
	 */
	public function test_exporter_lists_pinned_items(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create( array( 'post_title' => 'Exported Item' ) );
		Repository::add_item( Owner::from_user( $user_id ), $post_id );

		$email  = get_userdata( $user_id )->user_email;
		$result = ( new Privacy() )->export_user_data( $email );

		$this->assertNotEmpty( $result['data'] );
		$this->assertTrue( $result['done'], 'One page covers small lists.' );

		$values = array();
		foreach ( $result['data'][0]['data'] as $pairs ) {
			foreach ( $pairs as $pair ) {
				$values[] = $pair['value'];
			}
		}

		$this->assertContains( 'Exported Item', $values );
		$this->assertContains( get_permalink( $post_id ), $values );
		$this->assertContains( $post_id, $values );
	}

	/**
	 * An email with no WordPress account exports nothing and is done.
	 *
	 * @return void
	 */
	public function test_exporter_unknown_email_exports_nothing(): void {
		$result = ( new Privacy() )->export_user_data( 'nobody@example.org' );

		$this->assertSame( array(), $result['data'] );
		$this->assertTrue( $result['done'] );
	}

	/**
	 * The eraser removes every row for the user and reports the count.
	 *
	 * @return void
	 */
	public function test_eraser_removes_user_rows(): void {
		$user_id = self::factory()->user->create();
		$post_a  = self::factory()->post->create();
		$post_b  = self::factory()->post->create();
		$owner   = Owner::from_user( $user_id );
		Repository::add_item( $owner, $post_a );
		Repository::add_item( $owner, $post_b );

		$email  = get_userdata( $user_id )->user_email;
		$result = ( new Privacy() )->erase_user_data( $email );

		$this->assertSame( 2, $result['items_removed'] );
		$this->assertFalse( $result['items_retained'] );
		$this->assertTrue( $result['done'] );
		$this->assertFalse( Repository::has_item( $owner, $post_a ) );
		$this->assertFalse( Repository::has_item( $owner, $post_b ) );
	}

	/**
	 * Erasing an unknown email is a safe no-op.
	 *
	 * @return void
	 */
	public function test_eraser_unknown_email_is_noop(): void {
		$result = ( new Privacy() )->erase_user_data( 'nobody@example.org' );

		$this->assertSame( 0, $result['items_removed'] );
		$this->assertTrue( $result['done'] );
	}
}
