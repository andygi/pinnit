<?php
/**
 * Block registration for the Pinnit wishlist list.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function absint;
use function add_action;
use function register_block_type;
use function wp_register_script;
use function wp_set_script_translations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the dynamic `pinnit/list` block. Rendering goes through the same
 * mount-point renderer as the shortcodes; the editor script is the only
 * editor-only asset and loads just with the block editor.
 */
final class Block {

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the block type and its editor script.
	 *
	 * @return void
	 */
	public function register_block(): void {
		$asset_path = PINNIT_PATH . 'build/block.asset.php';
		if ( is_readable( $asset_path ) ) {
			$metadata = require $asset_path; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.IncludingNonPHPFile
			$metadata = is_array( $metadata ) ? $metadata : array();

			wp_register_script(
				'pinnit-block-editor',
				PINNIT_URL . 'build/block.js',
				isset( $metadata['dependencies'] ) && is_array( $metadata['dependencies'] ) ? $metadata['dependencies'] : array(),
				isset( $metadata['version'] ) ? (string) $metadata['version'] : PINNIT_VERSION,
				true
			);
			wp_set_script_translations( 'pinnit-block-editor', 'pinnit', PINNIT_PATH . 'languages' );
		}

		$block_json = PINNIT_PATH . 'src/block';
		if ( ! is_readable( $block_json . '/block.json' ) ) {
			return;
		}

		register_block_type(
			$block_json,
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Server-side render for the block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ): string {
		$attributes = is_array( $attributes ) ? $attributes : array();

		return Frontend::render_list(
			array(
				'per_page'  => isset( $attributes['perPage'] ) ? absint( $attributes['perPage'] ) : 20,
				'share_box' => ! empty( $attributes['shareBox'] ),
			)
		);
	}
}
