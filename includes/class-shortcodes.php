<?php
/**
 * Shortcodes: the Pinnit tags.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function absint;
use function add_action;
use function add_shortcode;
use function shortcode_atts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Pinnit shortcodes and theme action hooks.
 *
 * Shortcodes:
 * - `[pinnit_button item_id="123"]` — pin/unpin toggle for one item.
 *   `item_id` defaults to the current post ID inside the loop.
 * - `[pinnit_list per_page="20" share_box="no" show_count="no"]` — the
 *   viewer's own list; `show_count="yes"` renders a visible total line.
 *
 * Theme action hooks (the supported integration surface for themes):
 * - `do_action( 'pinnit_button', $item_id )` — echoes the button mount
 *   for one item; echoes nothing without a valid item ID.
 * - `do_action( 'pinnit_list', $atts )` — echoes the list mount; `$atts`
 *   is the shortcode attribute array (`per_page`, `share_box`,
 *   `show_count`), all optional.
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

		add_action( 'pinnit_button', array( $this, 'echo_button' ) );
		add_action( 'pinnit_list', array( $this, 'echo_list' ) );
	}

	/**
	 * `pinnit_button` action: echo the button mount for one item.
	 *
	 * @param mixed $item_id Post ID to pin/unpin.
	 * @return void
	 */
	public function echo_button( $item_id = 0 ): void {
		$item_id = absint( $item_id );

		if ( 0 === $item_id ) {
			return;
		}

		echo Frontend::render_button( $item_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- render_button returns safe, escaped HTML.
	}

	/**
	 * `pinnit_list` action: echo the list mount.
	 *
	 * @param mixed $atts Attribute array (`per_page`, `share_box`, `show_count`).
	 * @return void
	 */
	public function echo_list( $atts = array() ): void {
		$atts = is_array( $atts ) ? $atts : array();

		echo Frontend::render_list( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput -- render_list returns safe, escaped HTML.
	}

	/**
	 * `[pinnit_button]`.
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
	 * `[pinnit_list]`.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public function render_list( $atts ): string {
		$atts = shortcode_atts(
			array(
				'per_page'   => 20,
				'share_box'  => 'no',
				'show_count' => 'no',
			),
			$atts,
			'pinnit_list'
		);

		return Frontend::render_list(
			array(
				'per_page'   => absint( $atts['per_page'] ),
				'share_box'  => $this->is_truthy( $atts['share_box'] ),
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
