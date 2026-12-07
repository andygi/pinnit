<?php
/**
 * Owner identity resolution and guest token handling.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_action;
use function current_time;
use function get_current_user_id;
use function hash_equals;
use function headers_sent;
use function is_ssl;
use function is_user_logged_in;
use function random_bytes;
use function setcookie;
use function strtr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Derives list owners server-side and manages the guest bearer token.
 *
 * Security contract (docs/threat-model.md): client input never selects an
 * owner. Logged-in identity comes from WordPress; guest identity comes from
 * a strictly validated unguessable cookie. Share IDs resolve to read-only
 * owners only.
 */
final class Identity {

	public const GUEST_COOKIE = 'pinnit_guest_token';
	public const TOKEN_TTL    = 30 * DAY_IN_SECONDS;

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'issue_guest_token' ) );
	}

	/**
	 * Resolve the owner for a write or owner-read.
	 *
	 * @return Owner|\WP_Error
	 */
	public static function owner_for_write() {
		$user_id = get_current_user_id();

		if ( $user_id > 0 ) {
			return Owner::from_user( $user_id );
		}

		if ( ! Settings::get( 'guest_lists_enabled' ) ) {
			return new \WP_Error(
				'pinnit_login_required',
				__( 'You must be logged in to use wishlists.', 'pinnit' ),
				array( 'status' => 401 )
			);
		}

		$hash = self::guest_hash_from_cookie();
		if ( null === $hash ) {
			return new \WP_Error(
				'pinnit_guest_identity_required',
				__( 'No valid wishlist identity was found in this browser.', 'pinnit' ),
				array( 'status' => 401 )
			);
		}

		return Owner::from_guest_hash( $hash );
	}

	/**
	 * Resolve the read-only owner behind a share ID.
	 *
	 * @param string $share_id Share identifier.
	 * @return Owner|\WP_Error
	 */
	public static function owner_for_share( string $share_id ) {
		if ( ! Settings::get( 'sharing_enabled' ) ) {
			return new \WP_Error(
				'pinnit_sharing_disabled',
				__( 'Wishlist sharing is disabled.', 'pinnit' ),
				array( 'status' => 403 )
			);
		}

		if ( ! self::is_valid_share_id( $share_id ) ) {
			return new \WP_Error(
				'pinnit_invalid_share',
				__( 'This wishlist link is not valid.', 'pinnit' ),
				array( 'status' => 400 )
			);
		}

		global $wpdb;
		$table = Schema::shares_table();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT owner_type, owner_ref FROM %i WHERE share_id = %s',
				$table,
				$share_id
			)
		);

		if ( ! $row || ! in_array( $row->owner_type, array( Owner::TYPE_USER, Owner::TYPE_GUEST ), true ) ) {
			return new \WP_Error(
				'pinnit_invalid_share',
				__( 'This wishlist link is not valid.', 'pinnit' ),
				array( 'status' => 404 )
			);
		}

		$user_id = Owner::TYPE_USER === $row->owner_type ? absint( $row->owner_ref ) : 0;

		return Owner::from_share( $row->owner_type, $row->owner_ref, $user_id );
	}

	/**
	 * The owner's existing share handle, if any. Never creates one.
	 *
	 * @param Owner $owner Server-derived owner.
	 * @return string|null Share ID, or null when none exists.
	 */
	public static function find_share_id( Owner $owner ): ?string {
		global $wpdb;
		$table   = Schema::shares_table();
		$columns = $owner->columns();

		$existing = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT share_id FROM %i WHERE owner_type = %s AND owner_ref = %s',
				$table,
				$columns['owner_type'],
				$columns['owner_ref']
			)
		);

		return is_string( $existing ) && '' !== $existing ? $existing : null;
	}

	/**
	 * Create (or return) the share handle for an owner. Read handles only.
	 *
	 * @param Owner $owner Server-derived owner.
	 * @return string|\WP_Error Share ID, or error for read-only owners.
	 */
	public static function ensure_share_id( Owner $owner ) {
		if ( $owner->is_read_only() ) {
			return new \WP_Error(
				'pinnit_forbidden',
				__( 'Shared wishlists cannot create new share links.', 'pinnit' ),
				array( 'status' => 403 )
			);
		}

		global $wpdb;
		$table    = Schema::shares_table();
		$columns  = $owner->columns();
		$existing = self::find_share_id( $owner );

		if ( is_string( $existing ) && '' !== $existing ) {
			return $existing;
		}

		$share_id = bin2hex( random_bytes( 16 ) );
		$inserted = $wpdb->insert(
			$table,
			array(
				'share_id'   => $share_id,
				'owner_type' => $columns['owner_type'],
				'owner_ref'  => $columns['owner_ref'],
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s' )
		);

		if ( ! $inserted ) {
			return new \WP_Error(
				'pinnit_share_create_failed',
				__( 'The share link could not be created.', 'pinnit' ),
				array( 'status' => 500 )
			);
		}

		return $share_id;
	}

	/**
	 * Revoke a share handle. Only list owners may revoke (enforced by caller).
	 *
	 * @param Owner  $owner    Server-derived owner.
	 * @param string $share_id Share to remove.
	 * @return bool
	 */
	public static function revoke_share( Owner $owner, string $share_id ): bool {
		if ( $owner->is_read_only() || ! self::is_valid_share_id( $share_id ) ) {
			return false;
		}

		global $wpdb;
		$table   = Schema::shares_table();
		$columns = $owner->columns();

		return (bool) $wpdb->delete(
			$table,
			array(
				'share_id'   => $share_id,
				'owner_type' => $columns['owner_type'],
				'owner_ref'  => $columns['owner_ref'],
			),
			array( '%s', '%s', '%s' )
		);
	}

	/**
	 * Revoke the caller's own share handle, whatever its ID.
	 *
	 * @param Owner $owner Server-derived owner.
	 * @return bool True when a share row was deleted.
	 */
	public static function revoke_share_for( Owner $owner ): bool {
		if ( $owner->is_read_only() ) {
			return false;
		}

		global $wpdb;
		$table   = Schema::shares_table();
		$columns = $owner->columns();

		return (bool) $wpdb->delete(
			$table,
			array(
				'owner_type' => $columns['owner_type'],
				'owner_ref'  => $columns['owner_ref'],
			),
			array( '%s', '%s' )
		);
	}

	/**
	 * Issue a fresh guest token cookie when eligible.
	 *
	 * Runs on `init`: guests get a token before any page or endpoint uses it.
	 *
	 * @return void
	 */
	public function issue_guest_token(): void {
		if ( is_user_logged_in() || ! Settings::get( 'guest_lists_enabled' ) ) {
			return;
		}

		if ( null !== self::guest_hash_from_cookie() ) {
			return;
		}

		if ( headers_sent() ) {
			return;
		}

		self::send_guest_cookie( self::generate_token() );
	}

	/**
	 * Generate a 32-byte base64url token.
	 *
	 * @return string
	 */
	public static function generate_token(): string {
		return rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- URL-safe token encoding, not obfuscation.
	}

	/**
	 * Validate a candidate guest token's format.
	 *
	 * @param string $token Candidate token.
	 * @return bool
	 */
	public static function is_valid_token( string $token ): bool {
		return (bool) preg_match( '/^[A-Za-z0-9_-]{43}$/', $token );
	}

	/**
	 * Validate a candidate share ID's format.
	 *
	 * @param string $share_id Candidate share ID.
	 * @return bool
	 */
	public static function is_valid_share_id( string $share_id ): bool {
		return (bool) preg_match( '/^[a-f0-9]{32}$/', $share_id );
	}

	/**
	 * Stored owner hash for the current browser's guest token, or null.
	 *
	 * @return string|null
	 */
	public static function guest_hash_from_cookie(): ?string {
		$raw = isset( $_COOKIE[ self::GUEST_COOKIE ] ) ? sanitize_text_field( wp_unslash( (string) $_COOKIE[ self::GUEST_COOKIE ] ) ) : '';

		if ( '' === $raw || ! self::is_valid_token( $raw ) ) {
			return null;
		}

		return self::hash_token( $raw );
	}

	/**
	 * Hash a guest token for storage and lookup.
	 *
	 * @param string $token Validated token.
	 * @return string 64-character hex.
	 */
	public static function hash_token( string $token ): string {
		return hash( 'sha256', $token );
	}

	/**
	 * Constant-time comparison of a stored hash against a candidate token.
	 *
	 * @param string $stored_hash Stored SHA-256 hex.
	 * @param string $token       Candidate token.
	 * @return bool
	 */
	public static function verify_token( string $stored_hash, string $token ): bool {
		if ( ! self::is_valid_token( $token ) ) {
			return false;
		}

		return hash_equals( $stored_hash, self::hash_token( $token ) );
	}

	/**
	 * Send the guest cookie with hardened flags.
	 *
	 * @param string $token Token to store in the browser.
	 * @return void
	 */
	private static function send_guest_cookie( string $token ): void {
		if ( ! headers_sent() ) {
			setcookie(
				self::GUEST_COOKIE,
				$token,
				array(
					'expires'  => time() + self::TOKEN_TTL,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
	}
}
