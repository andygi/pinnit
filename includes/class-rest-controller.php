<?php
/**
 * REST API routes for wishlists and settings.
 *
 * @package Pinnit
 */

namespace Pinnit;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use function add_action;
use function absint;
use function current_user_can;
use function register_rest_route;
use function rest_ensure_response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Versioned REST namespace `pinnit/v1`.
 *
 * Authorization contract (docs/api.md):
 * - Wishlist routes resolve the owner server-side through Identity; request
 *   input never selects an owner. Guests must present their own cookie token.
 * - Settings routes require the `manage_options` capability.
 * - CSRF protection for cookie-authenticated (logged-in) requests is WordPress
 *   core's `wp_rest` nonce requirement; this controller adds nothing that
 *   weakens it.
 */
final class REST_Controller {

	/**
	 * REST namespace.
	 */
	public const NAMESPACE_V1 = 'pinnit/v1';

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register all routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE_V1,
			'/items',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'can_write_list' ),
					'args'                => array(
						'page'     => array(
							'type'              => 'integer',
							'default'           => 1,
							'minimum'           => 1,
							'sanitize_callback' => 'absint',
						),
						'per_page' => array(
							'type'              => 'integer',
							'default'           => 20,
							'minimum'           => 1,
							'maximum'           => Repository::MAX_PER_PAGE,
							'sanitize_callback' => 'absint',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_item' ),
					'permission_callback' => array( $this, 'can_write_list' ),
					'args'                => array(
						'item_id' => array(
							'required'          => true,
							'type'              => 'integer',
							'minimum'           => 1,
							'sanitize_callback' => 'absint',
						),
					),
				),
				array(
					// Clear the caller's whole list. This is the erasure path
					// for guests, who have no WordPress account to attribute
					// personal-data erasure requests to.
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'clear_items' ),
					'permission_callback' => array( $this, 'can_write_list' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/items/(?P<item_id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'remove_item' ),
				'permission_callback' => array( $this, 'can_write_list' ),
				'args'                => array(
					'item_id' => array(
						'type'              => 'integer',
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/share',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_share' ),
					'permission_callback' => array( $this, 'can_write_list' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'revoke_share' ),
					'permission_callback' => array( $this, 'can_write_list' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/share/(?P<share_id>[a-f0-9]{32})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_shared_items' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'     => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'type'              => 'integer',
						'default'           => 20,
						'minimum'           => 1,
						'maximum'           => Repository::MAX_PER_PAGE,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'can_manage_settings' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => array( $this, 'can_manage_settings' ),
					'args'                => $this->settings_args(),
				),
			)
		);
	}

	/**
	 * Permission callback for wishlist routes: resolve the owner server-side.
	 *
	 * A returning WP_Error fails the request with its status (401 for guests
	 * without identity or when guest lists are disabled).
	 *
	 * @return true|WP_Error
	 */
	public function can_write_list() {
		$owner = Identity::owner_for_write();

		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		return true;
	}

	/**
	 * Permission callback for settings routes.
	 *
	 * @return true|WP_Error
	 */
	public function can_manage_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'pinnit_rest_forbidden',
				__( 'You are not allowed to manage Pinnit settings.', 'pinnit' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * List the current owner's items, newest first.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_items( WP_REST_Request $request ) {
		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$result = Repository::get_items(
			$owner,
			array(
				'page'     => $request->get_param( 'page' ),
				'per_page' => $request->get_param( 'per_page' ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$response = rest_ensure_response( $this->hydrated_payload( $result ) );
		$total    = (int) $result['total'];
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) (int) ceil( $total / max( 1, (int) $result['per_page'] ) ) );

		return $response;
	}

	/**
	 * Pin an item for the current owner. Re-pinning is reported, not an error.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function add_item( WP_REST_Request $request ) {
		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$result = Repository::add_item( $owner, (int) $request->get_param( 'item_id' ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * Remove an item for the current owner. Removing a missing pin is
	 * idempotent: both outcomes return 200 with a status field.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function remove_item( WP_REST_Request $request ) {
		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$result = Repository::remove_item( $owner, absint( $request->get_param( 'item_id' ) ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * Clear the current owner's whole list. This is the erasure path for
	 * guests, who have no WordPress account to attribute personal-data
	 * erasure requests to.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function clear_items() {
		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$result = Repository::clear_items( $owner );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * Read all settings.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_settings() {
		return rest_ensure_response( Settings::all() );
	}

	/**
	 * Update settings. Omitted keys keep their current value; provided values
	 * are validated by the route schema and sanitized by Settings::sanitize().
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_settings( WP_REST_Request $request ) {
		$input = $request->get_json_params();
		if ( ! is_array( $input ) ) {
			$input = $request->get_body_params();
		}
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$current = Settings::all();
		$merged  = array();
		foreach ( array_keys( $current ) as $key ) {
			$merged[ $key ] = array_key_exists( $key, $input ) ? $input[ $key ] : $current[ $key ];
		}

		$sanitized = Settings::sanitize( $merged );
		$saved     = Settings::save( $merged );

		// update_option() returns false when nothing changed; that is success.
		if ( ! $saved && Settings::all() !== $sanitized ) {
			return new WP_Error(
				'pinnit_settings_save_failed',
				__( 'The settings could not be saved.', 'pinnit' ),
				array( 'status' => 500 )
			);
		}

		return rest_ensure_response( Settings::all() );
	}

	/**
	 * Create (or return) the share handle for the current owner.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_share() {
		if ( ! Settings::get( 'sharing_enabled' ) ) {
			return new WP_Error(
				'pinnit_sharing_disabled',
				__( 'Wishlist sharing is disabled.', 'pinnit' ),
				array( 'status' => 403 )
			);
		}

		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$share_id = Identity::ensure_share_id( $owner );

		if ( is_wp_error( $share_id ) ) {
			return $share_id;
		}

		return rest_ensure_response(
			array(
				'share_id'  => $share_id,
				'share_url' => $this->build_share_url( $share_id ),
				'read_only' => true,
			)
		);
	}

	/**
	 * Revoke the current owner's share handle.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function revoke_share() {
		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$revoked = Identity::revoke_share_for( $owner );

		return rest_ensure_response( array( 'status' => $revoked ? 'revoked' : 'not_found' ) );
	}

	/**
	 * Read a shared list. Bearer token semantics: knowing the share ID grants
	 * read-only access; writes are impossible through this route.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_shared_items( WP_REST_Request $request ) {
		$owner = Identity::owner_for_share( (string) $request->get_param( 'share_id' ) );

		if ( is_wp_error( $owner ) ) {
			return $owner;
		}

		$result = Repository::get_items(
			$owner,
			array(
				'page'     => $request->get_param( 'page' ),
				'per_page' => $request->get_param( 'per_page' ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$response = rest_ensure_response( $this->hydrated_payload( $result ) );
		$total    = (int) $result['total'];
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) (int) ceil( $total / max( 1, (int) $result['per_page'] ) ) );

		return $response;
	}

	/**
	 * Turn a repository list result into an API payload.
	 *
	 * `items` carries hydrated `{id, title, url}` objects (one extra query,
	 * shared with the no-JS fallback). Unavailable posts (deleted,
	 * unpublished) are omitted from `items` but remain in `total`, so the
	 * frontend pagination stays consistent with storage.
	 *
	 * @param array{items: int[], total: int, page: int, per_page: int} $result Repository result.
	 * @return array<string, mixed>
	 */
	private function hydrated_payload( array $result ): array {
		$result['items'] = Frontend::hydrate( $result['items'] );

		return $result;
	}

	/**
	 * Build the canonical share URL for a share ID.
	 *
	 * @param string $share_id Share identifier.
	 * @return string
	 */
	private function build_share_url( string $share_id ): string {
		return Share_View::share_url( $share_id );
	}

	/**
	 * Route args schema for the settings write route.
	 *
	 * @return array<string, mixed>
	 */
	private function settings_args(): array {
		return array(
			'guest_lists_enabled' => array(
				'type'    => 'boolean',
				'default' => Settings::get( 'guest_lists_enabled' ),
			),
			'sharing_enabled'     => array(
				'type'    => 'boolean',
				'default' => Settings::get( 'sharing_enabled' ),
			),
			'allowed_post_types'  => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
			'auto_insert_button'  => array(
				'type'    => 'boolean',
				'default' => Settings::get( 'auto_insert_button' ),
			),
			'button_css_classes'  => array(
				'type' => 'string',
			),
			'button_icon'         => array(
				'type' => 'string',
				'enum' => array( 'heart', 'pin', 'none' ),
			),
			'button_labels'       => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array_fill_keys(
					array_keys( Settings::button_label_defaults() ),
					array( 'type' => 'string' )
				),
			),
			'delete_on_uninstall' => array(
				'type'    => 'boolean',
				'default' => Settings::get( 'delete_on_uninstall' ),
			),
		);
	}
}
