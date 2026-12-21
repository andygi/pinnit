<?php
/**
 * Frontend rendering: mount points, fallbacks, and conditional assets.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function absint;
use function add_action;
use function esc_attr;
use function get_permalink;
use function get_post;
use function get_posts;
use function get_the_title;
use function in_the_loop;
use function is_feed;
use function is_main_query;
use function is_singular;
use function is_user_logged_in;
use function wp_create_nonce;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_json_encode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders Pinnit mount points for shortcodes, blocks, and future features.
 *
 * Every mount is a `<div data-pinnit="...">` element carrying safe initial
 * props as JSON. Inside the element sits a server-rendered fallback (the
 * current list page, or the button state) that stays useful when JavaScript
 * fails; the React bundle replaces it on mount.
 *
 * Assets load only when a mount actually rendered: the first mount enqueues
 * the frontend bundle, which WordPress prints in the page footer.
 */
final class Frontend {

	/**
	 * Script handle for the frontend bundle.
	 */
	public const SCRIPT_HANDLE = 'pinnit-frontend';

	/**
	 * CSS class marking a mount point.
	 */
	public const MOUNT_CLASS = 'pinnit-root';

	/**
	 * Whether a mount rendered on this request.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_assets' ) );
		add_filter( 'the_content', array( $this, 'auto_insert_button' ), 20 );
	}

	/**
	 * Optionally append the pin button to singular post content.
	 *
	 * Runs when the `auto_insert_button` setting is on. Follows the agreed
	 * Pinnit behavior: posts get the automatic button, pages never do, and
	 * the post type must be pinnable. No button is added when the content
	 * already contains a Pinnit mount (shortcode or block), so nothing
	 * renders twice.
	 *
	 * @param string $content Post content.
	 * @return string Content, with the button mount appended when applicable.
	 */
	public function auto_insert_button( string $content ): string {
		if ( ! Settings::get( 'auto_insert_button' ) ) {
			return $content;
		}

		if ( ! is_singular( 'post' ) || ! is_main_query() || ! in_the_loop() || is_feed() ) {
			return $content;
		}

		if ( ! in_array( 'post', (array) Settings::get( 'allowed_post_types' ), true ) ) {
			return $content;
		}

		$item_id = absint( get_the_ID() );
		if ( 0 === $item_id ) {
			return $content;
		}

		if ( false !== stripos( $content, 'data-pinnit=' ) ) {
			return $content;
		}

		return $content . "\n" . self::render_button( $item_id );
	}

	/**
	 * Register (not enqueue) the frontend bundle.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		$asset_path = PINNIT_PATH . 'build/frontend.asset.php';
		if ( ! is_readable( $asset_path ) ) {
			return;
		}

		$metadata = require $asset_path; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.IncludingNonPHPFile
		$metadata = is_array( $metadata ) ? $metadata : array();

		wp_register_script(
			self::SCRIPT_HANDLE,
			PINNIT_URL . 'build/frontend.js',
			isset( $metadata['dependencies'] ) && is_array( $metadata['dependencies'] ) ? $metadata['dependencies'] : array(),
			isset( $metadata['version'] ) ? (string) $metadata['version'] : PINNIT_VERSION,
			true
		);

		wp_register_style( self::SCRIPT_HANDLE, PINNIT_URL . 'build/style-frontend.css', array(), isset( $metadata['version'] ) ? (string) $metadata['version'] : PINNIT_VERSION );
		wp_style_add_data( self::SCRIPT_HANDLE, 'rtl', 'replace' );

		wp_set_script_translations( self::SCRIPT_HANDLE, 'pinnit', PINNIT_PATH . 'languages' );
	}

	/**
	 * Enqueue the bundle when a mount rendered on the page.
	 *
	 * @return void
	 */
	public static function mark_rendered(): void {
		if ( self::$rendered ) {
			return;
		}
		self::$rendered = true;

		if ( wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_enqueue_script( self::SCRIPT_HANDLE );
			wp_enqueue_style( self::SCRIPT_HANDLE );
		}
	}

	/**
	 * Whether the bundle was registered (i.e. built).
	 *
	 * @return bool
	 */
	public static function has_bundle(): bool {
		return wp_script_is( self::SCRIPT_HANDLE, 'registered' );
	}

	/**
	 * Render a button mount for one item.
	 *
	 * @param int $item_id Post ID.
	 * @return string HTML.
	 */
	public static function render_button( int $item_id ): string {
		$owner = Identity::owner_for_write();

		// Site-owner classes from the button CSS class setting; Pinnit's own
		// structural classes are always added separately below.
		$extra_classes = (string) Settings::get( 'button_css_classes' );
		$class_attr    = trim( 'pinnit-button-fallback wp-element-button ' . $extra_classes );
		$icon          = (string) Settings::get( 'button_icon' );
		$labels        = (array) Settings::get( 'button_labels' );

		if ( is_wp_error( $owner ) && 'pinnit_login_required' === $owner->get_error_code() ) {
			// Guests are disabled and the viewer is logged out: a disabled,
			// non-interactive button (legacy parity for the login prompt).
			return self::mount(
				array(
					'component'     => 'button',
					'itemId'        => $item_id,
					'loginRequired' => true,
					'buttonClasses' => $extra_classes,
					'icon'          => $icon,
					'labels'        => $labels,
				),
				'<button type="button" class="' . esc_attr( $class_attr ) . '" disabled>' . esc_html( self::button_label( 'login', __( 'Log in to use wishlists.', 'pinnit' ) ) ) . '</button>'
			);
		}

		$pinned = ! is_wp_error( $owner ) && Repository::has_item( $owner, $item_id );

		$props = array(
			'component'     => 'button',
			'itemId'        => $item_id,
			'initialState'  => $pinned ? 'pinned' : 'none',
			'buttonClasses' => $extra_classes,
			'icon'          => $icon,
			'labels'        => $labels,
		);

		$label = $pinned
			? self::button_label( 'remove', __( 'Remove from wishlist', 'pinnit' ) )
			: self::button_label( 'add', __( 'Add to wishlist', 'pinnit' ) );

		return self::mount(
			$props,
			sprintf(
				'<button type="button" class="%1$s" aria-pressed="%2$s">%3$s<span class="pinnit-button__label">%4$s</span></button>',
				esc_attr( $class_attr ),
				$pinned ? 'true' : 'false',
				self::icon_svg( $icon, $pinned ),
				esc_html( $label )
			)
		);
	}

	/**
	 * A custom button label, or the given translated default when empty.
	 *
	 * @param string $key      Label key (see Settings::button_label_defaults()).
	 * @param string $fallback Translated default string.
	 * @return string
	 */
	public static function button_label( string $key, string $fallback ): string {
		$labels = (array) Settings::get( 'button_labels' );
		$custom = isset( $labels[ $key ] ) && is_string( $labels[ $key ] )
			? trim( $labels[ $key ] )
			: '';

		return '' !== $custom ? $custom : $fallback;
	}

	/**
	 * Inline SVG for the configured pin-button icon (no icon library).
	 *
	 * The pin path is Font Awesome Free 7.3.1 (thumbtack, solid), ©
	 * Fonticons, Inc., CC BY 4.0 — https://fontawesome.com/license/free.
	 * Attribution is also recorded in readme.txt.
	 *
	 * @param string $icon   `heart`, `pin`, or `none` (no icon).
	 * @param bool   $filled Whether the icon is in the "active" state.
	 * @return string SVG markup (static, safe paths only), or '' when `$icon` is `none`.
	 */
	public static function icon_svg( string $icon, bool $filled ): string {
		if ( 'none' === $icon ) {
			return '';
		}

		if ( 'pin' === $icon ) {
			$path = 'M160 96C160 78.3 174.3 64 192 64L448 64C465.7 64 480 78.3 480 96C480 113.7 465.7 128 448 128L418.5 128L428.8 262.1C465.9 283.3 494.6 318.5 507 361.8L510.8 375.2C513.6 384.9 511.6 395.2 505.6 403.3C499.6 411.4 490 416 480 416L160 416C150 416 140.5 411.3 134.5 403.3C128.5 395.3 126.5 384.9 129.3 375.2L133 361.8C145.4 318.5 174 283.3 211.2 262.1L221.5 128L192 128C174.3 128 160 113.7 160 96zM288 464L352 464L352 576C352 593.7 337.7 608 320 608C302.3 608 288 593.7 288 576L288 464z';
			$view = '0 0 640 640';
			$sw   = '24';
		} else {
			$path = 'M12 21s-7.5-4.6-10-9.3C.4 8.6 2 4.5 5.8 4.1c2.2-.2 4 .9 5.2 2.6A5.7 5.7 0 0 1 16.2 4c3.8.4 5.4 4.5 3.8 7.7C17.5 16.4 12 21 12 21z';
			$view = '0 0 24 24';
			$sw   = '2';
		}

		return sprintf(
			'<svg class="pinnit-button__icon" viewBox="%1$s" width="18" height="18" aria-hidden="true" focusable="false" fill="%2$s" stroke="currentColor" stroke-width="%3$s"><path d="%4$s"/></svg>',
			$view,
			$filled ? 'currentColor' : 'none',
			$sw,
			$path
		);
	}

	/**
	 * Render a list mount.
	 *
	 * @param array{per_page?: int, share_box?: bool, show_count?: bool} $atts Attributes.
	 * @return string HTML.
	 */
	public static function render_list( array $atts = array() ): string {
		$per_page   = isset( $atts['per_page'] ) ? max( 1, min( Repository::MAX_PER_PAGE, absint( $atts['per_page'] ) ) ) : 20;
		$show_count = ! isset( $atts['show_count'] ) || (bool) $atts['show_count'];
		$share_id   = Share_View::requested_share_id();

		if ( null !== $share_id ) {
			return self::render_shared_list( $share_id, $per_page, $show_count );
		}

		$owner = Identity::owner_for_write();
		if ( is_wp_error( $owner ) ) {
			$message = Settings::get( 'guest_lists_enabled' )
				? __( 'Log in or keep browsing to start a wishlist.', 'pinnit' )
				: __( 'Log in to use wishlists.', 'pinnit' );

			return self::mount(
				array(
					'component'     => 'list',
					'loginRequired' => true,
				),
				'<p class="pinnit-list-fallback pinnit-list-fallback--empty">' . esc_html( $message ) . '</p>'
			);
		}

		$list      = Repository::get_items( $owner, array( 'per_page' => $per_page ) );
		$items     = is_wp_error( $list ) ? array() : self::hydrate( $list['items'] );
		$share_box = ! empty( $atts['share_box'] ) && Settings::get( 'sharing_enabled' );
		$share_id  = $share_box ? Identity::find_share_id( $owner ) : null;

		$props = array(
			'component'      => 'list',
			'perPage'        => $per_page,
			'initialItems'   => $items,
			'total'          => is_wp_error( $list ) ? 0 : (int) $list['total'],
			'shared'         => false,
			'shareBox'       => $share_box,
			'showCount'      => $show_count,
			'initialShareId' => is_string( $share_id ) ? $share_id : null,
			'buttonClasses'  => (string) Settings::get( 'button_css_classes' ),
			'labels'         => (array) Settings::get( 'button_labels' ),
		);

		$fallback = self::fallback_list( $items, $props['total'], $show_count );

		return self::mount( $props, $fallback );
	}

	/**
	 * Render a read-only shared list from a share ID.
	 *
	 * @param string $share_id   Share identifier.
	 * @param int    $per_page   Page size.
	 * @param bool   $show_count Whether to display the item count.
	 * @return string HTML.
	 */
	public static function render_shared_list( string $share_id, int $per_page, bool $show_count = true ): string {
		$owner = Identity::owner_for_share( $share_id );

		if ( is_wp_error( $owner ) ) {
			return self::mount(
				array(
					'component'    => 'list',
					'shared'       => true,
					'invalidShare' => true,
				),
				'<p class="pinnit-list-fallback pinnit-list-fallback--empty">' . esc_html__( 'This wishlist link is not valid.', 'pinnit' ) . '</p>'
			);
		}

		$list  = Repository::get_items( $owner, array( 'per_page' => $per_page ) );
		$items = is_wp_error( $list ) ? array() : self::hydrate( $list['items'] );

		$props = array(
			'component'    => 'list',
			'perPage'      => $per_page,
			'initialItems' => $items,
			'total'        => is_wp_error( $list ) ? 0 : (int) $list['total'],
			'shared'       => true,
			'shareId'      => $share_id,
			'showCount'    => $show_count,
		);

		return self::mount( $props, self::fallback_list( $items, $props['total'], $show_count ) );
	}

	/**
	 * Common mount wrapper with request-level props.
	 *
	 * @param array<string, mixed> $props    Component props.
	 * @param string               $fallback Server-rendered fallback HTML.
	 * @return string HTML.
	 */
	private static function mount( array $props, string $fallback ): string {
		self::mark_rendered();

		$props['restNamespace'] = REST_Controller::NAMESPACE_V1;
		$props['restNonce']     = is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '';

		return sprintf(
			'<div class="%1$s" data-pinnit="%2$s">%3$s</div>',
			esc_attr( self::MOUNT_CLASS ),
			esc_attr( (string) wp_json_encode( $props ) ),
			$fallback
		);
	}

	/**
	 * Server-rendered list fallback (useful without JavaScript).
	 *
	 * @param array<int, array{id: int, title: string, url: string}> $items     Hydrated items of the first page.
	 * @param int                                                    $total     Total pinned items.
	 * @param bool                                                   $show_count Whether to display the item count.
	 * @return string HTML.
	 */
	private static function fallback_list( array $items, int $total, bool $show_count = true ): string {
		if ( empty( $items ) ) {
			return '<p class="pinnit-list-fallback pinnit-list-fallback--empty">' . esc_html__( 'Your wishlist is empty.', 'pinnit' ) . '</p>';
		}

		$out = '';

		if ( $show_count && $total > 0 ) {
			$out .= '<p class="pinnit-list-fallback__count">' . esc_html(
				sprintf(
					/* translators: %d: number of items. */
					__( 'Total items: %d', 'pinnit' ),
					$total
				)
			) . '</p>';
		}

		$out .= sprintf(
			'<ul class="pinnit-list-fallback">%1$s</ul>',
			implode(
				'',
				array_map(
					static fn( array $item ): string => sprintf(
						'<li><a href="%1$s">%2$s</a></li>',
						esc_url( $item['url'] ),
						esc_html( $item['title'] )
					),
					$items
				)
			)
		);

		if ( $total > count( $items ) ) {
			$remaining = $total - count( $items );
			$out      .= '<p class="pinnit-list-fallback__more">' . esc_html(
				sprintf(
					/* translators: %d: number of additional items on later pages. */
					_n( '%d more item on a later page.', '%d more items on later pages.', $remaining, 'pinnit' ),
					$remaining
				)
			) . '</p>';
		}

		return $out;
	}

	/**
	 * Hydrate item IDs into {id, title, url} with one query.
	 *
	 * Unavailable posts (deleted, unpublished) are omitted from the display;
	 * rows stay in storage and the counted total.
	 *
	 * @param int[] $ids Post IDs.
	 * @return array<int, array{id: int, title: string, url: string}>
	 */
	public static function hydrate( array $ids ): array {
		$ids = array_map( 'absint', $ids );

		if ( empty( $ids ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post__in'            => $ids,
				'post_type'           => Settings::get( 'allowed_post_types' ),
				'post_status'         => 'publish',
				'posts_per_page'      => count( $ids ),
				'orderby'             => 'post__in',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			$items[] = array(
				'id'    => (int) $post->ID,
				'title' => (string) get_the_title( $post ),
				'url'   => (string) get_permalink( $post ),
			);
		}

		return $items;
	}
}
