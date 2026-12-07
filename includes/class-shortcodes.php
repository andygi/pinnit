<?php
/**
 * Shortcodes: new Pinnit tags and legacy GD Mylist aliases.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function absint;
use function add_shortcode;
use function shortcode_atts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Pinnit shortcodes and the v1 legacy aliases agreed in
 * Phase 0 (planning/00-DISCOVERY-RESULTS.md).
 *
 * New tags:
 * - `[pinnit_button item_id="123"]` — pin/unpin toggle for one item.
 *   `item_id` defaults to the current post ID inside the loop.
 * - `[pinnit_list per_page="20" share_box="no"]` — the viewer's own list.
 *
 * Legacy aliases (same rendering, legacy attribute names):
 * - `[show_gd_mylist_btn item_id="123" styletarget="…" echo="…"]`
 *   (`styletarget` and `echo` are accepted and ignored — see
 *   planning/04a-legacy-audit.md §3.)
 * - `[show_gd_mylist_list share_list="yes" show_count="yes"]`
 *
 * All tags render a server-side mount point with a no-JavaScript fallback;
 * the React bundle enhances it when present.
 */
final class Shortcodes {

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'pinnit_button', array( $this, 'render_button' ) );
		add_shortcode( 'pinnit_list', array( $this, 'render_list' ) );
		add_shortcode( 'show_gd_mylist_btn', array( $this, 'render_legacy_button' ) );
		add_shortcode( 'show_gd_mylist_list', array( $this, 'render_legacy_list' ) );
	}

	/**
	 * `[pinnit_button]` / `[show_gd_mylist_btn]`.
	 *
	 * @param array<string, mixed> $atts    Attributes.
	 * @param string|null          $content Enclosed content (ignored).
	 * @param string               $tag     Shortcode tag.
	 * @return string
	 */
	public function render_button( $atts, $content = null, $tag = 'pinnit_button' ): string {
		unset( $content );

		$atts = shortcode_atts(
			array( 'item_id' => 0 ),
			$atts,
			$tag
		);

		$item_id = absint( $atts['item_id'] );
		if ( 0 === $item_id ) {
			$item_id = absint( get_the_ID() );
		}

		if ( 0 === $item_id ) {
			return '';
		}

		return Frontend::render_button( $item_id );
	}

	/**
	 * `[show_gd_mylist_btn]` with legacy attribute names.
	 *
	 * Legacy parity (planning/04a-legacy-audit.md §3): `item_id` selects the
	 * item; `styletarget` was only copied into a data attribute and never
	 * styled by the plugin; `echo` was extracted but never used. Both are
	 * accepted and ignored so existing markup keeps working.
	 *
	 * @param array<string, mixed> $atts    Attributes.
	 * @param string|null          $content Enclosed content (ignored).
	 * @param string               $tag     Shortcode tag.
	 * @return string
	 */
	public function render_legacy_button( $atts, $content = null, $tag = 'show_gd_mylist_btn' ): string {
		return $this->render_button( $atts, $content, $tag );
	}

	/**
	 * `[pinnit_list]`.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public function render_list( $atts ): string {
		$atts = shortcode_atts(
			array(
				'per_page'  => 20,
				'share_box' => 'no',
			),
			$atts,
			'pinnit_list'
		);

		return Frontend::render_list(
			array(
				'per_page'  => absint( $atts['per_page'] ),
				'share_box' => $this->is_truthy( $atts['share_box'] ),
			)
		);
	}

	/**
	 * `[show_gd_mylist_list]` with legacy attribute names.
	 *
	 * Legacy mapping (planning/04a-legacy-audit.md §3): `share_list="yes"`
	 * (the legacy default) enabled the share box; `show_count="yes"` (also
	 * the legacy default) displayed a "Total items" line, and `show_count`
	 * values other than yes suppressed it. The legacy handler printed its
	 * markup and returned nothing; Pinnit returns it, which places the list
	 * in the same position without the print side effect.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public function render_legacy_list( $atts ): string {
		$atts = shortcode_atts(
			array(
				'share_list' => 'yes',
				'show_count' => 'yes',
			),
			$atts,
			'show_gd_mylist_list'
		);

		return Frontend::render_list(
			array(
				'per_page'   => 20,
				'share_box'  => $this->is_truthy( $atts['share_list'] ),
				'show_count' => $this->is_truthy( $atts['show_count'] ),
			)
		);
	}

	/**
	 * Interpret shortcode boolean strings ("yes"/"true"/"1").
	 *
	 * @param mixed $value Raw attribute.
	 * @return bool
	 */
	private function is_truthy( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		return in_array(
			strtolower( trim( (string) $value ) ),
			array( '1', 'yes', 'true', 'on' ),
			true
		);
	}
}
