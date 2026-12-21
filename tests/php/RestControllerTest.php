<?php
/**
 * REST API route integration tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Identity;
use Pinnit\REST_Controller;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the RestController component.
 *
 * @covers \Pinnit\REST_Controller
 */
class RestControllerTest extends TestCase {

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
	 * Items list: server-derived owner, newest first, headers present.
	 *
	 * @return void
	 */
	public function test_items_list_for_logged_in_owner(): void {
		$user_id = self::factory()->user->create();
		$first   = self::factory()->post->create( array( 'post_date' => '2026-01-02 00:00:00' ) );
		$second  = self::factory()->post->create( array( 'post_date' => '2026-01-03 00:00:00' ) );

		$this->add_items_via_repository( $user_id, array( $first, $second ) );

		$response = $this->dispatch( 'GET', '/pinnit/v1/items' );

		$this->assertSame( 200, $response->get_status() );
		$items = $response->get_data()['items'];
		$this->assertSame( array( $second, $first ), wp_list_pluck( $items, 'id' ), 'Newest first.' );
		$this->assertSame( get_post( $second )->post_title, $items[0]['title'], 'Items are hydrated with titles.' );
		$this->assertSame( get_permalink( $second ), $items[0]['url'] );
		$this->assertSame( 2, $response->get_data()['total'] );
		$this->assertSame( '2', $response->get_headers()['X-WP-Total'] );
		$this->assertSame( '1', $response->get_headers()['X-WP-TotalPages'] );
	}

	/**
	 * Pagination honors page/per_page and bounds per_page at 100.
	 *
	 * @return void
	 */
	public function test_items_pagination_is_bounded(): void {
		$user_id = self::factory()->user->create();
		$posts   = array();
		for ( $i = 12; $i >= 1; $i-- ) {
			$posts[] = self::factory()->post->create( array( 'post_date' => sprintf( '2026-01-%02d 00:00:00', $i ) ) );
		}

		$this->add_items_via_repository( $user_id, $posts );

		$page_two = $this->dispatch(
			'GET',
			'/pinnit/v1/items',
			array(
				'page'     => 2,
				'per_page' => 10,
			)
		);
		$this->assertSame( 200, $page_two->get_status() );
		$this->assertCount( 2, $page_two->get_data()['items'] );
		$this->assertSame( 2, $page_two->get_data()['page'] );

		$overflow = $this->dispatch( 'GET', '/pinnit/v1/items', array( 'per_page' => 500 ) );
		$this->assertSame( 200, $overflow->get_status() );
		$this->assertSame( 100, $overflow->get_data()['per_page'], 'per_page is capped at MAX_PER_PAGE.' );

		$past_end = $this->dispatch( 'GET', '/pinnit/v1/items', array( 'page' => 99 ) );
		$this->assertSame( 200, $past_end->get_status() );
		$this->assertSame( array(), $past_end->get_data()['items'] );
	}

	/**
	 * Adding an item: valid post, duplicate pin, then ineligible cases.
	 *
	 * @return void
	 */
	public function test_add_item_validation(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		wp_set_current_user( $user_id );

		$added = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $post_id ) );
		$this->assertSame( 200, $added->get_status() );
		$this->assertSame( 'added', $added->get_data()['status'] );

		$duplicate = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $post_id ) );
		$this->assertSame( 'exists', $duplicate->get_data()['status'] );

		$missing = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $post_id + 4242 ) );
		$this->assertSame( 404, $missing->get_status() );
		$this->assertSame( 'pinnit_item_not_found', $missing->get_data()['code'] );

		$attachment = self::factory()->attachment->create_object(
			DIR_TESTDATA . '/images/canola.jpg',
			0,
			array( 'post_mime_type' => 'image/jpeg' )
		);
		$disallowed = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $attachment ) );
		$this->assertSame( 422, $disallowed->get_status() );
		$this->assertSame( 'pinnit_item_not_allowed', $disallowed->get_data()['code'] );

		$invalid = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => 0 ) );
		$this->assertSame( 400, $invalid->get_status(), 'Schema validation rejects non-positive IDs.' );
	}

	/**
	 * Removing an item is idempotent: removed and not_found both return 200.
	 *
	 * @return void
	 */
	public function test_remove_item_is_idempotent(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		$this->add_items_via_repository( $user_id, array( $post_id ) );
		wp_set_current_user( $user_id );

		$removed = $this->dispatch( 'DELETE', '/pinnit/v1/items/' . $post_id );
		$this->assertSame( 200, $removed->get_status() );
		$this->assertSame( 'removed', $removed->get_data()['status'] );

		$again = $this->dispatch( 'DELETE', '/pinnit/v1/items/' . $post_id );
		$this->assertSame( 200, $again->get_status() );
		$this->assertSame( 'not_found', $again->get_data()['status'] );
	}

	/**
	 * DELETE /items clears the whole list for the current owner. This is the
	 * erasure path for guests, who have no WordPress account.
	 *
	 * @return void
	 */
	public function test_clear_items_route_removes_every_row(): void {
		$user_id = self::factory()->user->create();
		$first   = self::factory()->post->create();
		$second  = self::factory()->post->create();
		$this->add_items_via_repository( $user_id, array( $first, $second ) );
		wp_set_current_user( $user_id );

		$response = $this->dispatch( 'DELETE', '/pinnit/v1/items' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'cleared', $response->get_data()['status'] );
		$this->assertSame( 2, $response->get_data()['removed'] );

		$list = $this->dispatch( 'GET', '/pinnit/v1/items' );
		$this->assertSame( 0, $list->get_data()['total'] );
	}

	/**
	 * A guest can clear only their own browser-bound list.
	 *
	 * @return void
	 */
	public function test_guest_can_clear_own_list(): void {
		$token                             = Identity::generate_token();
		$_COOKIE[ Identity::GUEST_COOKIE ] = $token;
		$post_id                           = self::factory()->post->create();
		$this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $post_id ) );

		$response = $this->dispatch( 'DELETE', '/pinnit/v1/items' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 1, $response->get_data()['removed'] );
	}

	/**
	 * Clearing requires an identity, like every other write.
	 *
	 * @return void
	 */
	public function test_clear_items_requires_identity(): void {
		$response = $this->dispatch( 'DELETE', '/pinnit/v1/items' );

		$this->assertSame( 401, $response->get_status() );
	}

	/**
	 * Guest identity comes from the cookie only; without it writes fail closed.
	 *
	 * @return void
	 */
	public function test_guest_writes_require_own_cookie_identity(): void {
		$token                             = Identity::generate_token();
		$_COOKIE[ Identity::GUEST_COOKIE ] = $token;
		$post_id                           = self::factory()->post->create();

		$added = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $post_id ) );
		$this->assertSame( 200, $added->get_status() );
		$this->assertSame( 'added', $added->get_data()['status'] );

		// A different browser token must not see or remove the first list.
		$_COOKIE[ Identity::GUEST_COOKIE ] = Identity::generate_token();
		$foreign_list                      = $this->dispatch( 'GET', '/pinnit/v1/items' );
		$this->assertSame( array(), $foreign_list->get_data()['items'] );
		$foreign_remove = $this->dispatch( 'DELETE', '/pinnit/v1/items/' . $post_id );
		$this->assertSame( 'not_found', $foreign_remove->get_data()['status'] );

		// No cookie at all: fail closed.
		unset( $_COOKIE[ Identity::GUEST_COOKIE ] );
		$anonymous = $this->dispatch( 'POST', '/pinnit/v1/items', array( 'item_id' => $post_id ) );
		$this->assertSame( 401, $anonymous->get_status() );
		$this->assertSame( 'pinnit_guest_identity_required', $anonymous->get_data()['code'] );
	}

	/**
	 * Disabling guest lists blocks anonymous writes with login_required.
	 *
	 * @return void
	 */
	public function test_guest_writes_blocked_when_disabled(): void {
		Settings::save( array_merge( Settings::all(), array( 'guest_lists_enabled' => false ) ) );

		$response = $this->dispatch( 'GET', '/pinnit/v1/items' );

		$this->assertSame( 401, $response->get_status() );
		$this->assertSame( 'pinnit_login_required', $response->get_data()['code'] );
	}

	/**
	 * A logged-in user's list is not shared with guest identity in the same
	 * browser.
	 *
	 * @return void
	 */
	public function test_user_and_guest_owners_are_isolated(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create();

		$_COOKIE[ Identity::GUEST_COOKIE ] = Identity::generate_token();
		$this->add_items_via_repository( $user_id, array( $post_id ) );

		wp_set_current_user( 0 );
		$guest_list = $this->dispatch( 'GET', '/pinnit/v1/items' );
		$this->assertSame( array(), $guest_list->get_data()['items'] );
	}

	/**
	 * Settings read/write requires manage_options.
	 *
	 * @return void
	 */
	public function test_settings_requires_capability(): void {
		$anonymous = $this->dispatch( 'GET', '/pinnit/v1/settings' );
		$this->assertSame( 401, $anonymous->get_status(), 'Anonymous requests are unauthorized.' );

		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$forbidden = $this->dispatch( 'GET', '/pinnit/v1/settings' );
		$this->assertSame( 403, $forbidden->get_status(), 'Editors lack manage_options.' );

		$write_forbidden = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'sharing_enabled' => false ) )
		);
		$this->assertSame( 403, $write_forbidden->get_status() );
		$this->assertSame( 'pinnit_rest_forbidden', $write_forbidden->get_data()['code'] );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$allowed = $this->dispatch( 'GET', '/pinnit/v1/settings' );
		$this->assertSame( 200, $allowed->get_status() );
		$this->assertSame( Settings::all(), $allowed->get_data() );
	}

	/**
	 * Settings writes merge over current values and sanitize input.
	 *
	 * @return void
	 */
	public function test_settings_write_merges_and_sanitizes(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$partial = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'sharing_enabled' => false ) )
		);
		$this->assertSame( 200, $partial->get_status() );
		$body = $partial->get_data();
		$this->assertFalse( $body['sharing_enabled'] );
		$this->assertTrue( $body['guest_lists_enabled'], 'Omitted keys keep their current value.' );

		$cleanup = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode(
				array(
					'allowed_post_types'  => array( 'post', 'bogus_type' ),
					'guest_lists_enabled' => false,
				)
			)
		);
		$this->assertSame( 200, $cleanup->get_status() );
		$body = $cleanup->get_data();
		$this->assertSame( array( 'post' ), $body['allowed_post_types'], 'Unknown post types are dropped.' );
		$this->assertFalse( $body['guest_lists_enabled'] );

		$coerced = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'guest_lists_enabled' => 'no' ) )
		);
		$this->assertSame( 400, $coerced->get_status(), 'REST input must be real booleans; loose strings are rejected by the schema.' );

		$list_like = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'allowed_post_types' => 'post,bogus_type' ) )
		);
		$this->assertSame( 200, $list_like->get_status(), 'Core treats scalars as comma-separated lists for array args.' );
		$this->assertSame( array( 'post' ), $list_like->get_data()['allowed_post_types'] );

		$invalid = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'allowed_post_types' => array( 'a' => 'post' ) ) )
		);
		$this->assertSame( 400, $invalid->get_status(), 'Associative maps are rejected for array args.' );
	}

	/**
	 * The button CSS class setting round-trips through the settings route
	 * and is sanitized server-side.
	 *
	 * @return void
	 */
	public function test_settings_roundtrip_button_css_classes(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$saved = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'button_css_classes' => 'theme-cta  onclick=alert(1) theme-cta' ) )
		);
		$this->assertSame( 200, $saved->get_status() );
		$this->assertSame( 'theme-cta', $saved->get_data()['button_css_classes'] );

		$reread = $this->dispatch( 'GET', '/pinnit/v1/settings' );
		$this->assertSame( 'theme-cta', $reread->get_data()['button_css_classes'] );
	}

	/**
	 * The button icon and label settings round-trip through the settings
	 * route; schema-invalid input is rejected.
	 *
	 * @return void
	 */
	public function test_settings_roundtrip_button_icon_and_labels(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$saved = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode(
				array(
					'button_icon'   => 'pin',
					'button_labels' => array(
						'add'        => 'Save it',
						'clear_list' => 'Empty my list',
					),
				)
			)
		);
		$this->assertSame( 200, $saved->get_status() );
		$this->assertSame( 'pin', $saved->get_data()['button_icon'] );
		$this->assertSame( 'Save it', $saved->get_data()['button_labels']['add'] );
		$this->assertSame( '', $saved->get_data()['button_labels']['remove'], 'Untouched labels stay empty (translated default).' );

		$reread = $this->dispatch( 'GET', '/pinnit/v1/settings' );
		$this->assertSame( 'pin', $reread->get_data()['button_icon'] );
		$this->assertSame( 'Save it', $reread->get_data()['button_labels']['add'] );

		$bad_icon = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'button_icon' => 'star' ) )
		);
		$this->assertSame( 400, $bad_icon->get_status(), 'Only heart/pin/none are valid icon choices.' );

		$no_icon = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'button_icon' => 'none' ) )
		);
		$this->assertSame( 200, $no_icon->get_status(), 'The none choice (text-only button) is a valid icon setting.' );
		$this->assertSame( 'none', $no_icon->get_data()['button_icon'] );

		$bad_labels = $this->dispatch(
			'POST',
			'/pinnit/v1/settings',
			array(),
			wp_json_encode( array( 'button_labels' => array( 'unknown_key' => 'x' ) ) )
		);
		$this->assertSame( 400, $bad_labels->get_status(), 'Label objects accept only known keys.' );
	}

	/**
	 * CSRF: core's cookie authentication rejects bad wp_rest nonces before
	 * routes run. Missing nonces downgrade to anonymous; invalid ones error.
	 *
	 * @return void
	 */
	public function test_missing_and_invalid_rest_nonces_fail_closed(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$GLOBALS['wp_rest_auth_cookie'] = true;

		unset( $_SERVER['HTTP_X_WP_NONCE'], $_REQUEST['_wpnonce'] );
		$missing = rest_cookie_check_errors( null );
		$this->assertTrue( $missing, 'A missing nonce downgrades to anonymous; permission callbacks must fail closed.' );
		$this->assertSame( 0, get_current_user_id() );

		wp_set_current_user( $user_id );
		$_SERVER['HTTP_X_WP_NONCE'] = 'expired-or-forged';
		$invalid                    = rest_cookie_check_errors( null );
		$this->assertWPError( $invalid );
		$this->assertSame( 'rest_cookie_invalid_nonce', $invalid->get_error_code() );

		$_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce( 'wp_rest' );
		$this->assertNotWPError( rest_cookie_check_errors( null ) );
	}

	/**
	 * Dispatch a REST request against the plugin namespace.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $route  Route path.
	 * @param array<string, mixed> $params Query params.
	 * @param string|null          $body   Raw JSON body.
	 * @return \WP_REST_Response
	 */
	private function dispatch( string $method, string $route, array $params = array(), ?string $body = null ) {
		$request = new \WP_REST_Request( $method, $route );
		$request->set_query_params( $params );

		if ( null !== $body ) {
			$request->set_body( $body );
			$request->set_header( 'Content-Type', 'application/json' );
		}

		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Seed items through the repository as a given user.
	 *
	 * @param int   $user_id User ID.
	 * @param int[] $items   Post IDs.
	 * @return void
	 */
	private function add_items_via_repository( int $user_id, array $items ): void {
		wp_set_current_user( $user_id );
		$owner = Identity::owner_for_write();

		foreach ( $items as $item_id ) {
			$result = \Pinnit\Repository::add_item( $owner, $item_id );
			$this->assertNotWPError( $result );
		}
	}
}
