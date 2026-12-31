<?php
/**
 * Share routes and shared-read semantics.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Identity;
use Pinnit\Owner;
use Pinnit\Repository;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Share component.
 *
 * @covers \Pinnit\REST_Controller
 * @covers \Pinnit\Identity
 * @covers \Pinnit\Share_View
 */
class ShareTest extends TestCase {

	/**
	 * Register routes for every test.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		do_action( 'rest_api_init' );
		unset( $_SERVER['HTTP_X_WP_NONCE'] );
	}

	/**
	 * Creating a share returns an unguessable ID and canonical URL; calling
	 * again returns the same handle (idempotent).
	 *
	 * @return void
	 */
	public function test_create_share_is_idempotent(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );

		$first = $this->dispatch( 'POST', '/pinnit/v1/share' );
		$this->assertSame( 200, $first->get_status() );

		$body = $first->get_data();
		$this->assertMatchesRegularExpression( '/^[a-f0-9]{32}$/', $body['share_id'] );
		$this->assertTrue( $body['read_only'] );
		$this->assertSame( home_url( '/' ) . '?pinnit_share=' . $body['share_id'], $body['share_url'] );

		$second = $this->dispatch( 'POST', '/pinnit/v1/share' );
		$this->assertSame( 200, $second->get_status() );
		$this->assertSame( $body['share_id'], $second->get_data()['share_id'], 'Creating twice must not mint a second handle.' );
		$this->assertSame( 1, $this->share_row_count() );
	}

	/**
	 * Guests with their own cookie can share their list.
	 *
	 * @return void
	 */
	public function test_guest_can_create_share(): void {
		$_COOKIE[ Identity::GUEST_COOKIE ] = Identity::generate_token();

		$response = $this->dispatch( 'POST', '/pinnit/v1/share' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertMatchesRegularExpression( '/^[a-f0-9]{32}$/', $response->get_data()['share_id'] );
	}

	/**
	 * A share ID grants bearer read-only access to exactly one list.
	 *
	 * @return void
	 */
	public function test_shared_read_is_bearer_and_read_only(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();
		$owner   = Owner::from_user( $user_id );
		Repository::add_item( $owner, $post_id );

		wp_set_current_user( $user_id );
		$created  = $this->dispatch( 'POST', '/pinnit/v1/share' );
		$share_id = $created->get_data()['share_id'];

		wp_set_current_user( 0 );

		// The owner's own list is not exposed to an anonymous share viewer.
		$foreign = $this->dispatch( 'GET', '/pinnit/v1/items' );
		$this->assertSame( 401, $foreign->get_status(), 'Anonymous viewers have no list identity.' );

		$shared = $this->dispatch( 'GET', '/pinnit/v1/share/' . $share_id );
		$this->assertSame( 200, $shared->get_status() );
		$this->assertSame( array( $post_id ), wp_list_pluck( $shared->get_data()['items'], 'id' ) );
		$this->assertSame( 1, $shared->get_data()['total'] );
		$this->assertSame( '1', $shared->get_headers()['X-WP-Total'] );

		// A wrong-but-well-formed ID reads nothing.
		$wrong = $this->dispatch( 'GET', '/pinnit/v1/share/' . str_repeat( 'a', 32 ) );
		$this->assertSame( 404, $wrong->get_status() );
		$this->assertSame( 'pinnit_invalid_share', $wrong->get_data()['code'] );

		// Malformed IDs never reach the handler (route regex).
		$malformed = $this->dispatch( 'GET', '/pinnit/v1/share/not-a-share-id' );
		$this->assertSame( 404, $malformed->get_status() );
	}

	/**
	 * Shared reads are paginated like own reads.
	 *
	 * @return void
	 */
	public function test_shared_read_pagination(): void {
		$user_id = self::factory()->user->create();
		$owner   = Owner::from_user( $user_id );

		for ( $i = 7; $i >= 1; $i-- ) {
			$post_id = self::factory()->post->create( array( 'post_date' => sprintf( '2026-02-%02d 00:00:00', $i ) ) );
			Repository::add_item( $owner, $post_id );
		}

		wp_set_current_user( $user_id );
		$share_id = $this->dispatch( 'POST', '/pinnit/v1/share' )->get_data()['share_id'];

		wp_set_current_user( 0 );

		$page_two = $this->dispatch(
			'GET',
			'/pinnit/v1/share/' . $share_id,
			array(
				'page'     => 2,
				'per_page' => 5,
			)
		);

		$this->assertSame( 200, $page_two->get_status() );
		$this->assertCount( 2, $page_two->get_data()['items'] );
		$this->assertSame( 7, $page_two->get_data()['total'] );
		$this->assertSame( '7', $page_two->get_headers()['X-WP-Total'] );
		$this->assertSame( '2', $page_two->get_headers()['X-WP-TotalPages'] );
	}

	/**
	 * Disabling sharing fails closed for reads and share creation; an owner
	 * may still revoke an existing handle.
	 *
	 * @return void
	 */
	public function test_sharing_disabled_fails_closed(): void {
		$user_id = self::factory()->user->create();
		$owner   = Owner::from_user( $user_id );
		Repository::add_item( $owner, self::factory()->post->create() );

		wp_set_current_user( $user_id );
		$share_id = $this->dispatch( 'POST', '/pinnit/v1/share' )->get_data()['share_id'];

		Settings::save( array_merge( Settings::all(), array( 'sharing_enabled' => false ) ) );

		$created = $this->dispatch( 'POST', '/pinnit/v1/share' );
		$this->assertSame( 403, $created->get_status(), 'Share creation is blocked when sharing is disabled.' );
		$this->assertSame( 'pinnit_sharing_disabled', $created->get_data()['code'] );

		$shared = $this->dispatch( 'GET', '/pinnit/v1/share/' . $share_id );
		$this->assertSame( 403, $shared->get_status() );
		$this->assertSame( 'pinnit_sharing_disabled', $shared->get_data()['code'] );

		$revoked = $this->dispatch( 'DELETE', '/pinnit/v1/share' );
		$this->assertSame( 200, $revoked->get_status(), 'Owners may always revoke their own handle.' );
		$this->assertSame( 'revoked', $revoked->get_data()['status'] );
		$this->assertSame( 0, $this->share_row_count() );
	}

	/**
	 * Revoking the share handle invalidates the link; revoking without one is
	 * a calm not_found.
	 *
	 * @return void
	 */
	public function test_revoke_share_invalidates_link(): void {
		$user_id = self::factory()->user->create();
		$owner   = Owner::from_user( $user_id );
		Repository::add_item( $owner, self::factory()->post->create() );

		wp_set_current_user( $user_id );
		$share_id = $this->dispatch( 'POST', '/pinnit/v1/share' )->get_data()['share_id'];

		$revoked = $this->dispatch( 'DELETE', '/pinnit/v1/share' );
		$this->assertSame( 200, $revoked->get_status() );
		$this->assertSame( 'revoked', $revoked->get_data()['status'] );

		$after = $this->dispatch( 'GET', '/pinnit/v1/share/' . $share_id );
		$this->assertSame( 404, $after->get_status(), 'A revoked link must stop resolving.' );

		$again = $this->dispatch( 'DELETE', '/pinnit/v1/share' );
		$this->assertSame( 200, $again->get_status() );
		$this->assertSame( 'not_found', $again->get_data()['status'] );

		// A fresh handle can be created after revocation.
		$recreated = $this->dispatch( 'POST', '/pinnit/v1/share' );
		$this->assertSame( 200, $recreated->get_status() );
		$this->assertNotSame( $share_id, $recreated->get_data()['share_id'] );
	}

	/**
	 * Only the owner's handle is revoked; other owners' links stay valid.
	 *
	 * @return void
	 */
	public function test_revoke_is_scoped_to_own_share(): void {
		$alice = self::factory()->user->create();
		$bob   = self::factory()->user->create();

		wp_set_current_user( $alice );
		$alice_share = $this->dispatch( 'POST', '/pinnit/v1/share' )->get_data()['share_id'];

		wp_set_current_user( $bob );
		$bob_share = $this->dispatch( 'POST', '/pinnit/v1/share' )->get_data()['share_id'];

		$this->dispatch( 'DELETE', '/pinnit/v1/share' );

		wp_set_current_user( 0 );
		$this->assertSame( 404, $this->dispatch( 'GET', '/pinnit/v1/share/' . $bob_share )->get_status() );
		$this->assertSame( 200, $this->dispatch( 'GET', '/pinnit/v1/share/' . $alice_share )->get_status() );
	}

	/**
	 * A share-resolved owner cannot write through the repository even if it
	 * somehow reaches a write path.
	 *
	 * @return void
	 */
	public function test_share_owner_cannot_write(): void {
		$user_id = self::factory()->user->create();
		$owner   = Owner::from_user( $user_id );
		$post_id = self::factory()->post->create();
		Repository::add_item( $owner, $post_id );

		wp_set_current_user( $user_id );
		$share_id = $this->dispatch( 'POST', '/pinnit/v1/share' )->get_data()['share_id'];

		wp_set_current_user( 0 );
		$share_owner = Identity::owner_for_share( $share_id );
		$this->assertNotWPError( $share_owner );
		$this->assertTrue( $share_owner->is_read_only() );

		$this->assertWPError( Repository::add_item( $share_owner, $post_id ) );
		$this->assertWPError( Repository::remove_item( $share_owner, $post_id ) );
	}

	/**
	 * Count rows in the shares table.
	 *
	 * @return int
	 */
	private function share_row_count(): int {
		global $wpdb;

		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . \Pinnit\Schema::shares_table() );
	}

	/**
	 * Dispatch a REST request against the plugin namespace.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $route  Route path.
	 * @param array<string, mixed> $params Query params.
	 * @return \WP_REST_Response
	 */
	private function dispatch( string $method, string $route, array $params = array() ) {
		$request = new \WP_REST_Request( $method, $route );
		$request->set_query_params( $params );

		return rest_get_server()->dispatch( $request );
	}
}
