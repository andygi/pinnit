<?php
/**
 * Frontend mount-point rendering tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Frontend;
use Pinnit\Identity;
use Pinnit\Owner;
use Pinnit\Repository;
use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Frontend component.
 *
 * @covers \Pinnit\Frontend
 */
class FrontendTest extends TestCase {

	/**
	 * Whether this test created the stub build manifest.
	 *
	 * @var bool
	 */
	private $stubbed_build = false;

	/**
	 * Register assets and reset request state.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$this->stub_build();
		$this->reset_render_state();
		$this->register_list_block();
		// CI has no built assets: register_assets() on the bootstrap init
		// ran before stub_build() created the manifest, so re-register here.
		( new Frontend() )->register_assets();
		unset( $_GET[ \Pinnit\Share_View::QUERY_ARG ] );
		$_COOKIE = array();
	}

	/**
	 * Remove the stub build manifest if we created it.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		if ( $this->stubbed_build ) {
			unlink( PINNIT_PATH . 'build/frontend.asset.php' );
		}

		parent::tearDown();
	}

	/**
	 * Create a minimal build/frontend.asset.php so asset registration can be
	 * exercised without a JS build. Only when no real build exists.
	 *
	 * @return void
	 */
	private function stub_build(): void {
		if ( file_exists( PINNIT_PATH . 'build/frontend.asset.php' ) ) {
			return;
		}

		if ( ! is_dir( PINNIT_PATH . 'build' ) ) {
			mkdir( PINNIT_PATH . 'build', 0755, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- test fixture.
		}

		file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
			PINNIT_PATH . 'build/frontend.asset.php',
			'<?php return array( "dependencies" => array(), "version" => "test" );'
		);
		$this->stubbed_build = true;
	}

	/**
	 * The button mount carries component props and a server-rendered fallback.
	 *
	 * @return void
	 */
	public function test_button_mount_markup(): void {
		$post_id = self::factory()->post->create();
		$owner   = Owner::from_user( self::factory()->user->create() );
		Repository::add_item( $owner, $post_id );
		wp_set_current_user( $owner->user_id() );

		$html = Frontend::render_button( $post_id );

		$this->assertStringContainsString( 'class="pinnit-root"', $html );
		$this->assertStringContainsString( 'data-pinnit="', $html );

		$props = $this->mount_props( $html );
		$this->assertSame( 'button', $props['component'] );
		$this->assertSame( $post_id, $props['itemId'] );
		$this->assertSame( 'pinned', $props['initialState'] );
		$this->assertNotEmpty( $props['restNonce'], 'Logged-in mounts carry the REST nonce.' );
		$this->assertSame( 'pinnit/v1', $props['restNamespace'] );

		$this->assertStringContainsString( 'aria-pressed="true"', $html );
		$this->assertStringContainsString( 'Remove from wishlist', $html );
		$this->assertStringContainsString(
			'class="pinnit-button-fallback wp-element-button"',
			$html,
			'The fallback carries the shared WordPress button class so block themes style it.'
		);
	}

	/**
	 * The configured button CSS classes reach both fallbacks and the mount props.
	 *
	 * @return void
	 */
	public function test_button_classes_reach_fallbacks_and_props(): void {
		Settings::save( array( 'button_css_classes' => 'theme-cta theme-plain' ) );

		$post_id = self::factory()->post->create();
		$owner   = Owner::from_user( self::factory()->user->create() );
		Repository::add_item( $owner, $post_id );
		wp_set_current_user( $owner->user_id() );

		$html = Frontend::render_button( $post_id );

		$this->assertStringContainsString(
			'class="pinnit-button-fallback wp-element-button theme-cta theme-plain"',
			$html,
			'The fallback keeps Pinnit\'s structural classes and appends the configured ones.'
		);
		$this->assertSame( 'theme-cta theme-plain', $this->mount_props( $html )['buttonClasses'] );
	}

	/**
	 * Invalid button class input is sanitized away; the fallback stays safe.
	 *
	 * @return void
	 */
	public function test_button_classes_survive_invalid_setting_content(): void {
		Settings::save( array( 'button_css_classes' => '<script>alert(1)</script> onclick=alert(1)' ) );

		$post_id = self::factory()->post->create();

		$html = Frontend::render_button( $post_id );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'onclick', $html );
		$this->assertStringContainsString( 'class="pinnit-button-fallback wp-element-button"', $html );
		$this->assertSame( '', $this->mount_props( $html )['buttonClasses'] );
	}

	/**
	 * The login-required fallback also carries the configured classes.
	 *
	 * @return void
	 */
	public function test_login_required_button_carries_configured_classes(): void {
		Settings::save(
			array(
				'guest_lists_enabled' => false,
				'button_css_classes'  => 'theme-quiet',
			)
		);

		$post_id = self::factory()->post->create();
		wp_set_current_user( 0 );

		$html = Frontend::render_button( $post_id );

		$this->assertStringContainsString( 'pinnit-button-fallback wp-element-button theme-quiet', $html );
		$this->assertSame( 'theme-quiet', $this->mount_props( $html )['buttonClasses'] );
	}

	/**
	 * The configured button icon renders in the fallback and reaches the props.
	 *
	 * @return void
	 */
	public function test_button_icon_renders_in_fallback_and_props(): void {
		$post_id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create() );

		$heart = Frontend::render_button( $post_id );
		$this->assertStringContainsString( 'viewBox="0 0 24 24"', $heart, 'The default heart icon renders in the fallback.' );
		$this->assertSame( 'heart', $this->mount_props( $heart )['icon'] );

		Settings::save( array( 'button_icon' => 'pin' ) );
		$pin = Frontend::render_button( $post_id );
		$this->assertStringContainsString( 'viewBox="0 0 640 640"', $pin, 'The pin icon renders in the fallback.' );
		$this->assertSame( 'pin', $this->mount_props( $pin )['icon'] );

		Settings::save( array( 'button_icon' => 'none' ) );
		$none = Frontend::render_button( $post_id );
		$this->assertStringNotContainsString( 'pinnit-button__icon', $none, 'The none choice renders no icon in the fallback.' );
		$this->assertSame( 'none', $this->mount_props( $none )['icon'] );
	}

	/**
	 * Custom button labels render in the fallback and reach the mount props;
	 * unset labels keep the translated default.
	 *
	 * @return void
	 */
	public function test_custom_button_labels_reach_fallback_and_props(): void {
		Settings::save(
			array(
				'button_labels' => array(
					'add'    => 'Save it for later',
					'remove' => 'Drop it',
					'login'  => 'Sign in first',
				),
			)
		);

		$post_id = self::factory()->post->create();

		$owner = Owner::from_user( self::factory()->user->create() );
		wp_set_current_user( $owner->user_id() );
		$unpinned = Frontend::render_button( $post_id );
		$this->assertStringContainsString( 'Save it for later', $unpinned );
		$this->assertSame( 'Save it for later', $this->mount_props( $unpinned )['labels']['add'] );

		Repository::add_item( $owner, $post_id );
		$pinned = Frontend::render_button( $post_id );
		$this->assertStringContainsString( 'Drop it', $pinned );
		$this->assertSame( 'Drop it', $this->mount_props( $pinned )['labels']['remove'] );
		$this->assertStringNotContainsString( 'Add to wishlist', $pinned );

		Settings::save(
			array(
				'guest_lists_enabled' => false,
				'button_labels'       => array(
					'add'    => 'Save it for later',
					'remove' => 'Drop it',
					'login'  => 'Sign in first',
				),
			)
		);
		wp_set_current_user( 0 );
		$login = Frontend::render_button( $post_id );
		$this->assertStringContainsString( 'Sign in first', $login, 'The login-required fallback uses the custom label.' );
		$this->assertStringNotContainsString( 'Log in to use wishlists.', $login );
	}

	/**
	 * The list mount carries the shared button classes and custom labels so
	 * every Pinnit button can match the site's theme and language.
	 *
	 * @return void
	 */
	public function test_list_mount_carries_button_classes_and_labels(): void {
		Settings::save(
			array(
				'button_css_classes' => 'theme-cta',
				'button_labels'      => array( 'clear_list' => 'Empty my list' ),
			)
		);

		$owner = Owner::from_user( self::factory()->user->create() );
		wp_set_current_user( $owner->user_id() );

		$props = $this->mount_props( Frontend::render_list() );

		$this->assertSame( 'theme-cta', $props['buttonClasses'] );
		$this->assertSame( 'Empty my list', $props['labels']['clear_list'] );
	}

	/**
	 * A guest without a cookie sees the not-pinned state.
	 *
	 * @return void
	 */
	public function test_button_for_guest_defaults_to_unpinned(): void {
		$post_id = self::factory()->post->create();

		$html = Frontend::render_button( $post_id );

		$props = $this->mount_props( $html );
		$this->assertSame( 'none', $props['initialState'] );
		$this->assertSame( '', $props['restNonce'], 'Guest mounts carry no REST nonce.' );
		$this->assertStringContainsString( 'aria-pressed="false"', $html );
	}

	/**
	 * The list mount renders a hydrated no-JS fallback and correct totals.
	 *
	 * @return void
	 */
	public function test_list_mount_renders_hydrated_fallback(): void {
		$first  = self::factory()->post->create( array( 'post_title' => 'First Item' ) );
		$second = self::factory()->post->create( array( 'post_title' => 'Second Item' ) );
		$owner  = Owner::from_user( self::factory()->user->create() );
		Repository::add_item( $owner, $first );
		Repository::add_item( $owner, $second );
		wp_set_current_user( $owner->user_id() );

		$html = Frontend::render_list( array( 'per_page' => 20 ) );

		$this->assertStringContainsString( '<ul class="pinnit-list-fallback">', $html );
		$this->assertStringContainsString( 'Second Item', $html );
		$this->assertStringContainsString( 'First Item', $html );
		$this->assertStringContainsString( get_permalink( $first ), $html );

		$props = $this->mount_props( $html );
		$this->assertSame( 'list', $props['component'] );
		$this->assertSame( 2, $props['total'] );
		$this->assertCount( 2, $props['initialItems'] );
		$this->assertSame( 'id', array_keys( $props['initialItems'][0] ) === array( 'id', 'title', 'url' ) ? 'id' : '', 'Hydrated items expose id, title, url.' );
		$this->assertFalse( $props['shareBox'] );
	}

	/**
	 * Deleted posts disappear from the display but not from the total.
	 *
	 * @return void
	 */
	public function test_fallback_omits_deleted_posts_but_keeps_total(): void {
		$post_id = self::factory()->post->create( array( 'post_title' => 'Doomed Item' ) );
		$owner   = Owner::from_user( self::factory()->user->create() );
		Repository::add_item( $owner, $post_id );
		wp_delete_post( $post_id, true );
		wp_set_current_user( $owner->user_id() );

		$html = Frontend::render_list();

		$this->assertStringNotContainsString( 'Doomed Item', $html );
		$props = $this->mount_props( $html );
		$this->assertSame( 1, $props['total'], 'The row stays counted so pagination stays honest.' );
		$this->assertSame( array(), $props['initialItems'] );
	}

	/**
	 * With guest lists disabled and no identity, the list fails closed to a
	 * login-required state.
	 *
	 * @return void
	 */
	public function test_list_login_required_state(): void {
		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'guest_lists_enabled' => false ) ) );

		$html = Frontend::render_list();

		$props = $this->mount_props( $html );
		$this->assertTrue( $props['loginRequired'] );
		$this->assertStringContainsString( 'Log in to use wishlists.', $html );
	}

	/**
	 * A valid share query parameter renders the read-only shared view.
	 *
	 * @return void
	 */
	public function test_share_query_renders_shared_view(): void {
		$user_id = self::factory()->user->create();
		$post_id = self::factory()->post->create( array( 'post_title' => 'Shared Item' ) );
		$owner   = Owner::from_user( $user_id );
		Repository::add_item( $owner, $post_id );
		$share_id = Identity::ensure_share_id( $owner );
		$this->assertIsString( $share_id );

		$_GET[ \Pinnit\Share_View::QUERY_ARG ] = $share_id;

		$html = Frontend::render_list();

		$props = $this->mount_props( $html );
		$this->assertTrue( $props['shared'] );
		$this->assertSame( $share_id, $props['shareId'] );
		$this->assertStringContainsString( 'Shared Item', $html );
	}

	/**
	 * An invalid share ID renders the invalid-share state, not an error.
	 *
	 * @return void
	 */
	public function test_invalid_share_query_renders_invalid_state(): void {
		// Well-formed but unknown: the shared view fails closed.
		$_GET[ \Pinnit\Share_View::QUERY_ARG ] = str_repeat( 'a', 32 );

		$html = Frontend::render_list();

		$props = $this->mount_props( $html );
		$this->assertTrue( $props['invalidShare'] );
		$this->assertStringContainsString( 'not valid', $html );
	}

	/**
	 * The share box only renders when both the attribute and the setting
	 * allow it.
	 *
	 * @return void
	 */
	public function test_share_box_requires_setting(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );

		$with = Frontend::render_list( array( 'share_box' => true ) );
		$this->assertTrue( $this->mount_props( $with )['shareBox'] );

		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'sharing_enabled' => false ) ) );

		$without = Frontend::render_list( array( 'share_box' => true ) );
		$this->assertFalse( $this->mount_props( $without )['shareBox'], 'A disabled sharing setting suppresses the share box.' );
	}

	/**
	 * Assets are conditionally enqueued: only after a mount rendered.
	 *
	 * @return void
	 */
	public function test_assets_enqueue_only_when_mounted(): void {
		$this->assertFalse(
			wp_script_is( Frontend::SCRIPT_HANDLE, 'registered' ) && wp_script_is( Frontend::SCRIPT_HANDLE, 'enqueued' )
		);

		Frontend::render_button( self::factory()->post->create() );

		$this->assertTrue( wp_script_is( Frontend::SCRIPT_HANDLE, 'enqueued' ), 'A rendered mount enqueues the bundle.' );
		$this->assertTrue( wp_style_is( Frontend::SCRIPT_HANDLE, 'enqueued' ) );
	}

	/**
	 * With guest lists disabled and no viewer, the button renders a disabled
	 * login-required state instead of an active add button (legacy parity
	 * for the "Please login first" button).
	 *
	 * @return void
	 */
	public function test_button_login_required_when_guests_disabled(): void {
		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'guest_lists_enabled' => false ) ) );
		$post_id = self::factory()->post->create();

		$html = Frontend::render_button( $post_id );

		$props = $this->mount_props( $html );
		$this->assertTrue( $props['loginRequired'] );
		$this->assertStringContainsString( 'disabled', $html );
		$this->assertStringContainsString( 'Log in to use wishlists.', $html );
		$this->assertStringContainsString( 'wp-element-button', $html );
		$this->assertStringNotContainsString( 'aria-pressed', $html, 'No toggle state is offered.' );
	}

	/**
	 * Content in a custom public post type is pinnable when the setting
	 * allows it. WooCommerce products use this same mechanism when
	 * WooCommerce is active.
	 *
	 * @return void
	 */
	public function test_custom_public_post_type_pinnable_when_allowed(): void {
		register_post_type( 'pinnit_cpt_fixture', array( 'public' => true ) );
		\Pinnit\Settings::save(
			array_merge( \Pinnit\Settings::all(), array( 'allowed_post_types' => array( 'post', 'page', 'pinnit_cpt_fixture' ) ) )
		);

		try {
			$user_id = self::factory()->user->create();
			$cpt_id  = self::factory()->post->create(
				array(
					'post_type'  => 'pinnit_cpt_fixture',
					'post_title' => 'Fixture Type Item',
				)
			);
			Repository::add_item( Owner::from_user( $user_id ), $cpt_id );
			wp_set_current_user( $user_id );

			$html = Frontend::render_list();

			$this->assertStringContainsString( 'Fixture Type Item', $html );
			$this->assertSame( 1, $this->mount_props( $html )['total'] );
		} finally {
			unregister_post_type( 'pinnit_cpt_fixture' );
		}
	}

	/**
	 * Pinned content that is not published (private, draft) is hidden from
	 * the display but stays counted, matching the legacy publish-only read.
	 *
	 * @return void
	 */
	public function test_list_omits_private_content_but_keeps_total(): void {
		$user_id = self::factory()->user->create();
		$private = self::factory()->post->create(
			array(
				'post_title'  => 'Private Item',
				'post_status' => 'private',
			)
		);
		Repository::add_item( Owner::from_user( $user_id ), $private );
		wp_set_current_user( $user_id );

		$html = Frontend::render_list();

		$this->assertStringNotContainsString( 'Private Item', $html );
		$this->assertSame( 1, $this->mount_props( $html )['total'], 'The row stays counted so pagination stays honest.' );
	}

	/**
	 * Render content through the_content filters inside the main loop.
	 *
	 * @param int $post_id Post whose content to render.
	 * @return string Filtered content.
	 */
	private function render_content( int $post_id ): string {
		$this->go_to( get_permalink( $post_id ) );
		$this->assertTrue( have_posts() );
		the_post();

		$frontend = new Frontend();
		$frontend->register();

		return apply_filters( 'the_content', (string) get_post_field( 'post_content', $post_id ) );
	}

	/**
	 * Without the setting, content is untouched.
	 *
	 * @return void
	 */
	public function test_auto_insert_disabled_by_default(): void {
		$post_id = self::factory()->post->create( array( 'post_content' => 'Hello world.' ) );
		wp_set_current_user( self::factory()->user->create() );

		$html = $this->render_content( $post_id );

		$this->assertStringNotContainsString( 'data-pinnit=', $html );
		$this->assertStringContainsString( 'Hello world.', $html );
	}

	/**
	 * With the setting on, the button mount is appended on a single post.
	 *
	 * @return void
	 */
	public function test_auto_insert_appends_button_on_single_post(): void {
		$post_id = self::factory()->post->create( array( 'post_content' => 'Hello world.' ) );
		wp_set_current_user( self::factory()->user->create() );
		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'auto_insert_button' => true ) ) );

		$html = $this->render_content( $post_id );

		$this->assertStringContainsString( 'Hello world.', $html );
		$this->assertSame( 1, substr_count( $html, 'data-pinnit=' ), 'Exactly one mount is appended.' );
		$props = $this->mount_props( $html );
		$this->assertSame( 'button', $props['component'] );
		$this->assertSame( $post_id, $props['itemId'] );
	}

	/**
	 * Pages never get the automatic button.
	 *
	 * @return void
	 */
	public function test_auto_insert_skips_pages(): void {
		$page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => 'A page.',
			)
		);
		wp_set_current_user( self::factory()->user->create() );
		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'auto_insert_button' => true ) ) );

		$html = $this->render_content( $page_id );

		$this->assertStringNotContainsString( 'data-pinnit=', $html );
	}

	/**
	 * Posts of a non-pinnable post type do not get the automatic button:
	 * the post type must be in allowed_post_types.
	 *
	 * @return void
	 */
	public function test_auto_insert_requires_pinnable_post_type(): void {
		$post_id = self::factory()->post->create( array( 'post_content' => 'Hello world.' ) );
		wp_set_current_user( self::factory()->user->create() );
		\Pinnit\Settings::save(
			array_merge(
				\Pinnit\Settings::all(),
				array(
					'auto_insert_button' => true,
					'allowed_post_types' => array( 'page' ),
				)
			)
		);

		$html = $this->render_content( $post_id );

		$this->assertStringNotContainsString( 'data-pinnit=', $html );
	}

	/**
	 * Content that already contains a Pinnit mount (shortcode or block)
	 * does not get a second one.
	 *
	 * @return void
	 */
	public function test_auto_insert_is_duplicate_safe(): void {
		$post_id = self::factory()->post->create( array( 'post_content' => 'Before. [pinnit_button] After.' ) );
		wp_set_current_user( self::factory()->user->create() );
		( new \Pinnit\Shortcodes() )->register();
		\Pinnit\Settings::save( array_merge( \Pinnit\Settings::all(), array( 'auto_insert_button' => true ) ) );

		$html = $this->render_content( $post_id );

		$this->assertSame( 1, substr_count( $html, 'data-pinnit=' ), 'The shortcode mount prevents the automatic one.' );
	}

	/**
	 * Decode the data-pinnit props JSON out of a mount string.
	 *
	 * @param string $html Mount HTML.
	 * @return array<string, mixed>
	 */
	private function mount_props( string $html ): array {
		$this->assertMatchesRegularExpression( '/data-pinnit="([^"]+)"/', $html );

		preg_match( '/data-pinnit="([^"]+)"/', $html, $matches );

		return json_decode( html_entity_decode( $matches[1] ), true );
	}
}
