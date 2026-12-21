<?php
/**
 * Repository trust-boundary tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Identity;
use Pinnit\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Repository component.
 *
 * @covers \Pinnit\Repository
 */
class RepositoryTest extends TestCase {

	/**
	 * Test: add remove and list roundtrip.
	 */
	public function test_add_remove_and_list_roundtrip(): void {
		$user_id = self::factory()->user->create();
		$first   = self::factory()->post->create( array( 'post_date' => '2026-01-02 00:00:00' ) );
		$second  = self::factory()->post->create( array( 'post_date' => '2026-01-03 00:00:00' ) );

		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		$this->assertSame( 'added', Repository::add_item( $owner, $first )['status'] );
		$this->assertSame( 'added', Repository::add_item( $owner, $second )['status'] );

		$list = Repository::get_items( $owner, array( 'per_page' => 10 ) );
		$this->assertSame( 2, $list['total'] );
		$this->assertSame( array( $second, $first ), $list['items'], 'Newest pins come first.' );

		$this->assertSame( 'removed', Repository::remove_item( $owner, $first )['status'] );
		$this->assertSame( 'not_found', Repository::remove_item( $owner, $first )['status'] );
		$this->assertSame( 1, Repository::count_items( $owner ) );
	}

	/**
	 * Test: adding twice is idempotent.
	 */
	public function test_adding_twice_is_idempotent(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		$this->assertSame( 'added', Repository::add_item( $owner, $post_id )['status'] );
		$this->assertSame( 'exists', Repository::add_item( $owner, $post_id )['status'] );
		$this->assertSame( 1, Repository::count_items( $owner ) );
	}

	/**
	 * Test: pagination is bounded.
	 */
	public function test_pagination_is_bounded(): void {
		$user_id = self::factory()->user->create();

		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		for ( $i = 0; $i < 15; $i++ ) {
			Repository::add_item( $owner, self::factory()->post->create() );
		}

		$page_one = Repository::get_items(
			$owner,
			array(
				'page'     => 1,
				'per_page' => 10,
			)
		);
		$page_two = Repository::get_items(
			$owner,
			array(
				'page'     => 2,
				'per_page' => 10,
			)
		);

		$this->assertCount( 10, $page_one['items'] );
		$this->assertCount( 5, $page_two['items'] );
		$this->assertSame( 15, $page_one['total'] );

		$oversized = Repository::get_items( $owner, array( 'per_page' => 9999 ) );
		$this->assertSame( Repository::MAX_PER_PAGE, $oversized['per_page'] );
	}

	/**
	 * Test: invalid items are rejected with structured errors.
	 */
	public function test_invalid_items_are_rejected_with_structured_errors(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		$error = Repository::add_item( $owner, 0 );
		$this->assertInstanceOf( \WP_Error::class, $error );
		$this->assertSame( 'pinnit_invalid_item', $error->get_error_code() );
		$this->assertSame( 400, $error->get_error_data()['status'] );

		$error = Repository::add_item( $owner, 99999999 );
		$this->assertSame( 'pinnit_item_not_found', $error->get_error_code() );
		$this->assertSame( 404, $error->get_error_data()['status'] );
	}

	/**
	 * Test: disallowed post types are rejected.
	 */
	public function test_disallowed_post_types_are_rejected(): void {
		$user_id = self::factory()->user->create();
		$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );

		// Attachment is public but excluded from the allowed set.
		$attachment_id = self::factory()->attachment->create_object(
			array(
				'file'        => 'image.jpg',
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
			)
		);

		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		$this->assertSame( 'added', Repository::add_item( $owner, $page_id )['status'] );

		$error = Repository::add_item( $owner, (int) $attachment_id );
		$this->assertInstanceOf( \WP_Error::class, $error );
		$this->assertSame( 'pinnit_item_not_allowed', $error->get_error_code() );
	}
}
