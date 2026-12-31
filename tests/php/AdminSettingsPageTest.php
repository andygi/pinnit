<?php
/**
 * Admin settings page tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Admin_Settings_Page;
use WPDieException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the AdminSettingsPage component.
 *
 * @covers \Pinnit\Admin_Settings_Page
 */
class AdminSettingsPageTest extends TestCase {

	/**
	 * Emulate a loaded admin menu so page hooks resolve as in production.
	 *
	 * @return void
	 */
	private function load_admin_menu(): void {
		$GLOBALS['admin_page_hooks'] = array( 'options-general.php' => 'settings' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$page = new Admin_Settings_Page();
		$page->register();
		do_action( 'admin_menu' );
	}

	/**
	 * The page is registered under Settings with manage_options.
	 *
	 * @return void
	 */
	public function test_page_is_registered_under_settings(): void {
		$this->load_admin_menu();

		$this->assertArrayHasKey( 'settings_page_pinnit', $GLOBALS['_registered_pages'] ?? array() );
		$this->assertSame( 'settings_page_pinnit', get_plugin_page_hookname( 'pinnit', 'options-general.php' ) );
	}

	/**
	 * Rendering requires the settings capability.
	 *
	 * @return void
	 */
	public function test_render_requires_capability(): void {
		$page = new Admin_Settings_Page();

		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );

		$output = '';
		try {
			ob_start();
			$page->render();
			$output = (string) ob_get_clean();
			$this->fail( 'Subscribers must not be able to render the settings screen.' );
		} catch ( WPDieException $exception ) {
			ob_end_clean();
			$this->assertStringContainsString( 'not allowed', $exception->getMessage() );
		}

		$this->assertSame( '', $output );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		ob_start();
		$page->render();
		$output = ob_get_clean();
		$this->assertStringContainsString( 'id="pinnit-settings-root"', $output );
	}

	/**
	 * Assets are enqueued only on Pinnit's own screen.
	 *
	 * @return void
	 */
	public function test_assets_enqueue_only_on_pinnit_screen(): void {
		$this->load_admin_menu();
		$page = new Admin_Settings_Page();

		$page->enqueue_assets( 'edit.php' );
		$this->assertFalse( wp_script_is( Admin_Settings_Page::SCRIPT_HANDLE, 'registered' ) );

		$page->enqueue_assets( 'settings_page_pinnit' );
		if ( ! is_readable( PINNIT_PATH . 'build/admin.asset.php' ) ) {
			$this->markTestIncomplete( 'The admin bundle has not been built (pnpm build).' );
		}

		$this->assertTrue( wp_script_is( Admin_Settings_Page::SCRIPT_HANDLE, 'registered' ) );
		$deps = wp_scripts()->registered[ Admin_Settings_Page::SCRIPT_HANDLE ]->deps;
		$this->assertContains( 'wp-api-fetch', $deps );
		$this->assertContains( 'wp-components', $deps );

		$inline = wp_scripts()->get_inline_script_data( Admin_Settings_Page::SCRIPT_HANDLE, 'before' );
		$this->assertStringContainsString( 'pinnitSettings', (string) $inline );
		$this->assertStringContainsString( '"settings"', (string) $inline );
	}

	/**
	 * Script data exposes the REST namespace, nonce, settings, and post types.
	 *
	 * @return void
	 */
	public function test_script_data_contract(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$data = ( new Admin_Settings_Page() )->script_data();

		$this->assertSame( 'pinnit/v1', $data['restNamespace'] );
		$this->assertNotEmpty( $data['nonce'] );
		$this->assertSame( \Pinnit\Settings::all(), $data['settings'] );

		$names = wp_list_pluck( $data['postTypes'], 'name' );
		$this->assertContains( 'post', $names );
		$this->assertContains( 'page', $names );
		$this->assertNotContains( 'attachment', $names );
	}
}
