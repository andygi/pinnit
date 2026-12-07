<?php
/**
 * Admin settings screen.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_action;
use function add_options_page;
use function current_user_can;
use function esc_html__;
use function get_admin_page_title;
use function get_plugin_page_hookname;
use function get_post_types;
use function is_readable;
use function wp_add_inline_script;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_json_encode;
use function wp_set_script_translations;
use function wp_die;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Settings > Pinnit screen and its assets.
 *
 * The React interface only reads and writes through the `pinnit/v1` REST
 * routes with the `manage_options` permission enforced server-side; the UI
 * itself never widens privileges.
 */
final class Admin_Settings_Page {

	/**
	 * Settings page slug under Settings.
	 */
	public const PAGE_SLUG = 'pinnit';

	/**
	 * Capability required for every settings operation.
	 */
	public const CAPABILITY = 'manage_options';

	/**
	 * Script handle for the admin bundle.
	 */
	public const SCRIPT_HANDLE = 'pinnit-admin';

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the screen under Settings.
	 *
	 * @return void
	 */
	public function add_page(): void {
		add_options_page(
			__( 'Pinnit', 'pinnit' ),
			__( 'Pinnit', 'pinnit' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the mount point for the React settings app.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage Pinnit settings.', 'pinnit' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( (string) get_admin_page_title() ); ?></h1>
			<div id="pinnit-settings-root"></div>
		</div>
		<?php
	}

	/**
	 * Enqueue the admin bundle only on Pinnit's own screen.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( $this->page_hook() !== $hook_suffix ) {
			return;
		}

		$asset_path = PINNIT_PATH . 'build/admin.asset.php';
		if ( ! is_readable( $asset_path ) ) {
			// The bundle is built with `pnpm build`; nothing to load without it.
			return;
		}

		$metadata = require $asset_path; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.IncludingNonPHPFile
		$metadata = is_array( $metadata ) ? $metadata : array();

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			PINNIT_URL . 'build/admin.js',
			isset( $metadata['dependencies'] ) && is_array( $metadata['dependencies'] ) ? $metadata['dependencies'] : array(),
			isset( $metadata['version'] ) ? (string) $metadata['version'] : PINNIT_VERSION,
			true
		);

		wp_enqueue_style( 'wp-components' );
		wp_set_script_translations( self::SCRIPT_HANDLE, 'pinnit', PINNIT_PATH . 'languages' );

		wp_add_inline_script(
			self::SCRIPT_HANDLE,
			'window.pinnitSettings = ' . wp_json_encode( $this->script_data() ) . ';',
			'before'
		);
	}

	/**
	 * Data handed to the React app.
	 *
	 * @return array<string, mixed>
	 */
	public function script_data(): array {
		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}
			$post_types[] = array(
				'name'  => $post_type->name,
				'label' => $post_type->labels->singular_name,
			);
		}

		return array(
			'restNamespace' => REST_Controller::NAMESPACE_V1,
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'settings'      => Settings::all(),
			'postTypes'     => $post_types,
		);
	}

	/**
	 * The admin hook name for this screen.
	 *
	 * @return string
	 */
	private function page_hook(): string {
		return get_plugin_page_hookname( self::PAGE_SLUG, 'options-general.php' );
	}
}
