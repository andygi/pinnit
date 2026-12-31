<?php
/**
 * Identity and ownership tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Identity;
use Pinnit\Owner;
use Pinnit\Repository;
use Pinnit\Schema;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Identity component.
 *
 * @covers \Pinnit\Identity
 * @covers \Pinnit\Owner
 */
class IdentityTest extends TestCase {

	/**
	 * Test: logged in owner is derived server side.
	 */
	public function test_logged_in_owner_is_derived_server_side(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );

		$owner = Identity::owner_for_write();

		$this->assertInstanceOf( Owner::class, $owner );
		$this->assertTrue( $owner->is_user() );
		$this->assertSame( $user_id, $owner->user_id() );
		$this->assertSame( (string) $user_id, $owner->ref() );
		$this->assertFalse( $owner->is_read_only() );
	}

	/**
	 * Test: posted owner ids are ignored.
	 */
	public function test_posted_owner_ids_are_ignored(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );

		// A client tries to claim another owner; the request body is irrelevant.
		$_POST['userId']   = '999999';
		$_REQUEST['owner'] = '999999';

		$owner = Identity::owner_for_write();

		$this->assertSame( $user_id, $owner->user_id() );
	}

	/**
	 * Test: guest owner requires valid token.
	 */
	public function test_guest_owner_requires_valid_token(): void {
		wp_set_current_user( 0 );

		$this->assertInstanceOf(
			\WP_Error::class,
			Identity::owner_for_write(),
			'No cookie means no guest write access.'
		);

		$_COOKIE[ Identity::GUEST_COOKIE ] = 'not-a-token';
		$this->assertInstanceOf( \WP_Error::class, Identity::owner_for_write() );
	}

	/**
	 * Test: valid guest token resolves owner.
	 */
	public function test_valid_guest_token_resolves_owner(): void {
		wp_set_current_user( 0 );
		$token                             = Identity::generate_token();
		$_COOKIE[ Identity::GUEST_COOKIE ] = $token;

		$owner = Identity::owner_for_write();

		$this->assertInstanceOf( Owner::class, $owner );
		$this->assertSame( Owner::TYPE_GUEST, $owner->type() );
		$this->assertSame( Identity::hash_token( $token ), $owner->ref() );
		$this->assertSame( 64, strlen( $owner->ref() ), 'Only the hash is stored, never the token.' );
	}

	/**
	 * Test: guest lists disabled fails closed.
	 */
	public function test_guest_lists_disabled_fails_closed(): void {
		wp_set_current_user( 0 );
		Settings::save( array( 'guest_lists_enabled' => false ) );

		$token                             = Identity::generate_token();
		$_COOKIE[ Identity::GUEST_COOKIE ] = $token;

		$error = Identity::owner_for_write();

		$this->assertInstanceOf( \WP_Error::class, $error );
		$this->assertSame( 'pinnit_login_required', $error->get_error_code() );
	}

	/**
	 * Test: token generation and verification.
	 */
	public function test_token_generation_and_verification(): void {
		$token = Identity::generate_token();

		$this->assertSame( 43, strlen( $token ) );
		$this->assertTrue( Identity::is_valid_token( $token ) );
		$this->assertFalse( Identity::is_valid_token( $token . 'x' ) );
		$this->assertFalse( Identity::is_valid_token( '' ) );
		$this->assertTrue( Identity::verify_token( Identity::hash_token( $token ), $token ) );
		$other = Identity::generate_token();
		$this->assertFalse( Identity::verify_token( Identity::hash_token( $token ), $other ) );
	}

	/**
	 * Test: share id grants read only owner.
	 */
	public function test_share_id_grants_read_only_owner(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		$share_id = Identity::ensure_share_id( $owner );
		$this->assertIsString( $share_id );
		$this->assertTrue( Identity::is_valid_share_id( $share_id ) );

		// The same owner reuses one share handle.
		$this->assertSame( $share_id, Identity::ensure_share_id( $owner ) );

		wp_set_current_user( 0 );
		$shared = Identity::owner_for_share( $share_id );

		$this->assertInstanceOf( Owner::class, $shared );
		$this->assertTrue( $shared->is_read_only() );
		$this->assertSame( $owner->ref(), $shared->ref() );

		// Read-only owners see the list but can never mutate it.
		$post_id = self::factory()->post->create();
		$this->assertInstanceOf( \WP_Error::class, Repository::add_item( $shared, $post_id ) );
		$this->assertInstanceOf( \WP_Error::class, Repository::remove_item( $shared, $post_id ) );
		$this->assertInstanceOf( \WP_Error::class, Identity::ensure_share_id( $shared ) );
		$this->assertFalse( Identity::revoke_share( $shared, $share_id ) );
	}

	/**
	 * Test: invalid share ids are rejected.
	 */
	public function test_invalid_share_ids_are_rejected(): void {
		$error = Identity::owner_for_share( '../etc/passwd' );
		$this->assertInstanceOf( \WP_Error::class, $error );

		$error = Identity::owner_for_share( str_repeat( 'a', 32 ) );
		$this->assertInstanceOf( \WP_Error::class, $error );
		$this->assertSame( 'pinnit_invalid_share', $error->get_error_code() );
	}

	/**
	 * Test: owner can revoke share.
	 */
	public function test_owner_can_revoke_share(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$owner    = Identity::owner_for_write();
		$share_id = Identity::ensure_share_id( $owner );

		$this->assertTrue( Identity::revoke_share( $owner, $share_id ) );

		wp_set_current_user( 0 );
		$this->assertInstanceOf( \WP_Error::class, Identity::owner_for_share( $share_id ) );
	}

	/**
	 * Test: ownership isolation between users.
	 */
	public function test_ownership_isolation_between_users(): void {
		global $wpdb;

		$user_a  = self::factory()->user->create();
		$user_b  = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		wp_set_current_user( $user_a );
		$this->assertSame( 'added', Repository::add_item( Identity::owner_for_write(), $post_id )['status'] );

		wp_set_current_user( $user_b );
		$this->assertFalse( Repository::has_item( Identity::owner_for_write(), $post_id ) );
		$this->assertSame( 0, Repository::count_items( Identity::owner_for_write() ) );

		$rows = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM `' . Schema::items_table() . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from prefix.
		$this->assertSame( 1, $rows );
	}
}
