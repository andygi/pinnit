<?php
/**
 * Shortcode registration tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Owner;
use Pinnit\Repository;
use Pinnit\Shortcodes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Shortcode component.
 *
 * @covers \Pinnit\Shortcodes
 */
class ShortcodeTest extends TestCase {

	/**
	 * The service under test.
	 *
	 * @var Shortcodes
	 */
	private $shortcodes;

	/**
	 * Register shortcodes for every test.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$this->shortcodes = new Shortcodes();
		$this->shortcodes->register();

		$this->reset_render_state();
	}

	/**
	 * Both Pinnit tags register.
	 *
	 * @return void
	 */
	public function test_all_tags_register(): void {
		$this->assertTrue( shortcode_exists( 'pinnit_button' ) );
		$this->assertTrue( shortcode_exists( 'pinnit_list' ) );
		$this->assertFalse( shortcode_exists( 'show_gd_mylist_btn' ), 'Legacy aliases were removed by decision.' );
		$this->assertFalse( shortcode_exists( 'show_gd_mylist_list' ), 'Legacy aliases were removed by decision.' );
	}

	/**
	 * `[pinnit_button item_id]` renders a pinned-state mount.
	 *
	 * @return void
	 */
	public function test_pinnit_button_renders_mount(): void {
		$post_id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create() );

		$html = do_shortcode( '[pinnit_button item_id="' . $post_id . '"]' );

		$this->assertStringContainsString( 'data-pinnit="', $html );
		$this->assertSame( $post_id, $this->mount_props( $html )['itemId'] );
	}

	/**
	 * Without item_id, the button falls back to the current loop post.
	 *
	 * @return void
	 */
	public function test_pinnit_button_defaults_to_current_post(): void {
		$post_id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create() );
		$this->go_to( get_permalink( $post_id ) );

		$html = do_shortcode( '[pinnit_button]' );

		$this->assertStringContainsString( 'data-pinnit="', $html );
		$this->assertSame( $post_id, $this->mount_props( $html )['itemId'] );
	}

	/**
	 * Outside the loop and without item_id, the shortcode renders nothing
	 * (and therefore enqueues no assets).
	 *
	 * @return void
	 */
	public function test_pinnit_button_without_item_renders_nothing(): void {
		$this->assertSame( '', do_shortcode( '[pinnit_button]' ) );
		$this->assertFalse( wp_script_is( \Pinnit\Frontend::SCRIPT_HANDLE, 'enqueued' ) );
	}

	/**
	 * `[pinnit_list]` renders the list mount with per_page respected.
	 *
	 * @return void
	 */
	public function test_pinnit_list_renders_mount(): void {
		wp_set_current_user( self::factory()->user->create() );

		$html = do_shortcode( '[pinnit_list per_page="7"]' );

		$props = $this->mount_props( $html );
		$this->assertSame( 'list', $props['component'] );
		$this->assertSame( 7, $props['perPage'] );
	}

	/**
	 * The share_box attribute only surfaces sharing when the setting allows.
	 *
	 * @return void
	 */
	public function test_share_box_attribute_is_gated(): void {
		wp_set_current_user( self::factory()->user->create() );

		$enabled = do_shortcode( '[pinnit_list share_box="yes"]' );
		$this->assertTrue( $this->mount_props( $enabled )['shareBox'] );

		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'sharing_enabled' => false ) ) );

		$disabled = do_shortcode( '[pinnit_list share_box="yes"]' );
		$this->assertFalse( $this->mount_props( $disabled )['shareBox'] );
	}

	/**
	 * `[pinnit_list]` defaults to no visible count line; `show_count="yes"`
	 * renders a visible "Total items" line and `show_count="no"` suppresses it.
	 *
	 * @return void
	 */
	public function test_show_count_toggles_visible_count_line(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$post_id = self::factory()->post->create( array( 'post_title' => 'Counted Item' ) );
		Repository::add_item( Owner::from_user( $user_id ), $post_id );

		$default = do_shortcode( '[pinnit_list]' );
		$this->assertStringNotContainsString( 'Total items:', $default );
		$this->assertFalse( $this->mount_props( $default )['showCount'] );

		$with = do_shortcode( '[pinnit_list show_count="yes"]' );
		$this->assertStringContainsString( 'Total items: 1', $with );
		$this->assertTrue( $this->mount_props( $with )['showCount'] );

		$without = do_shortcode( '[pinnit_list show_count="no"]' );
		$this->assertStringNotContainsString( 'Total items:', $without );
		$this->assertFalse( $this->mount_props( $without )['showCount'] );
		$this->assertStringContainsString( 'Counted Item', $without, 'The list itself still renders.' );
	}

	/**
	 * The `pinnit_button` action echoes the same mount as the shortcode.
	 *
	 * @return void
	 */
	public function test_button_hook_echoes_mount(): void {
		$post_id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create() );

		ob_start();
		do_action( 'pinnit_button', $post_id );
		$html = ob_get_clean();

		$props = $this->mount_props( $html );
		$this->assertSame( 'button', $props['component'] );
		$this->assertSame( $post_id, $props['itemId'] );

		$shortcode = do_shortcode( '[pinnit_button item_id="' . $post_id . '"]' );
		$this->assertSame(
			$this->mount_props( $shortcode ),
			$props,
			'Hook and shortcode render identical props.'
		);
	}

	/**
	 * The `pinnit_button` action echoes nothing without a valid item ID.
	 *
	 * @return void
	 */
	public function test_button_hook_without_item_echoes_nothing(): void {
		ob_start();
		do_action( 'pinnit_button', 0 );
		$html = ob_get_clean();

		$this->assertSame( '', $html );
	}

	/**
	 * The `pinnit_list` action echoes the list mount with attributes honored.
	 *
	 * @return void
	 */
	public function test_list_hook_echoes_mount(): void {
		wp_set_current_user( self::factory()->user->create() );

		ob_start();
		do_action(
			'pinnit_list',
			array(
				'per_page'   => 7,
				'show_count' => true,
			)
		);
		$html = ob_get_clean();

		$props = $this->mount_props( $html );
		$this->assertSame( 'list', $props['component'] );
		$this->assertSame( 7, $props['perPage'] );
		$this->assertTrue( $props['showCount'] );
	}

	/**
	 * The `pinnit_list` action respects the sharing setting like the shortcode.
	 *
	 * @return void
	 */
	public function test_list_hook_respects_settings(): void {
		wp_set_current_user( self::factory()->user->create() );
		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'sharing_enabled' => false ) ) );

		ob_start();
		do_action( 'pinnit_list', array( 'share_box' => true ) );
		$html = ob_get_clean();

		$this->assertFalse( $this->mount_props( $html )['shareBox'] );
	}

	/**
	 * Guest owners see their own list through the shortcode.
	 *
	 * @return void
	 */
	public function test_guest_sees_own_list(): void {
		$_COOKIE[ \Pinnit\Identity::GUEST_COOKIE ] = \Pinnit\Identity::generate_token();
		$post_id                                   = self::factory()->post->create( array( 'post_title' => 'Guest Pinned' ) );

		$guest  = \Pinnit\Identity::owner_for_write();
		$result = Repository::add_item( $guest, $post_id );
		$this->assertNotWPError( $result );

		$html = do_shortcode( '[pinnit_list]' );

		$this->assertStringContainsString( 'Guest Pinned', $html );
		$this->assertSame( 1, $this->mount_props( $html )['total'] );
	}

	/**
	 * Extract the decoded data-pinnit props of the first mount in HTML.
	 *
	 * @param string $html Rendered HTML.
	 * @return array<string, mixed>
	 */
	private function mount_props( string $html ): array {
		return json_decode( html_entity_decode( $this->mount_json( $html ) ), true );
	}

	/**
	 * Extract the raw data-pinnit attribute of the first mount in HTML.
	 *
	 * @param string $html Rendered HTML.
	 * @return string
	 */
	private function mount_json( string $html ): string {
		$this->assertMatchesRegularExpression( '/data-pinnit="([^"]+)"/', $html );
		preg_match( '/data-pinnit="([^"]+)"/', $html, $matches );

		return $matches[1];
	}
}
