<?php
/**
 * Shared-wishlist request resolution.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_query_arg;
use function home_url;
use function sanitize_text_field;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the `?pinnit_share={share_id}` query parameter used by share
 * links. Share IDs are bearer read tokens: a valid ID grants read-only
 * access to that one list (see docs/threat-model.md).
 */
final class Share_View {

	/**
	 * Query parameter carrying the share ID.
	 */
	public const QUERY_ARG = 'pinnit_share';

	/**
	 * The share ID requested by the current URL, or null.
	 *
	 * @return string|null Valid 32-char hex share ID, or null when absent/invalid.
	 */
	public static function requested_share_id(): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- share IDs are unguessable bearer tokens, not user intent.
		$raw = isset( $_GET[ self::QUERY_ARG ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ self::QUERY_ARG ] ) ) : '';

		if ( '' === $raw || ! Identity::is_valid_share_id( $raw ) ) {
			return null;
		}

		return $raw;
	}

	/**
	 * Canonical share URL for a share ID.
	 *
	 * @param string $share_id Share identifier.
	 * @return string
	 */
	public static function share_url( string $share_id ): string {
		return add_query_arg( self::QUERY_ARG, $share_id, home_url( '/' ) );
	}
}
