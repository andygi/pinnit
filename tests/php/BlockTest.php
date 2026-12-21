<?php
/**
 * Block registration and server-side render tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Block;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Block component.
 *
 * @covers \Pinnit\Block
 */
class BlockTest extends TestCase {

	/**
	 * The block registers on init and appears in the registry. The init hook
	 * wiring is exercised by the real init fired during the test bootstrap;
	 * here the registration callback runs directly because re-firing init
	 * would re-run core's own registrations on current WordPress.
	 *
	 * @return void
	 */
	public function test_block_registers_on_init(): void {
		$this->reset_render_state();
		$this->register_list_block();

		$block_type = \WP_Block_Type_Registry::get_instance()->get_registered( 'pinnit/list' );

		$this->assertNotNull( $block_type, 'pinnit/list is registered.' );
		$this->assertTrue( $block_type->is_dynamic(), 'The block uses a server render callback.' );
	}

	/**
	 * The block render goes through the shared list renderer.
	 *
	 * @return void
	 */
	public function test_block_render_outputs_mount(): void {
		$this->reset_render_state();
		$this->register_list_block();
		wp_set_current_user( self::factory()->user->create() );

		$html = do_blocks( '<!-- wp:pinnit/list {"perPage":9,"shareBox":true} /-->' );

		$this->assertStringContainsString( 'data-pinnit="', $html );

		preg_match( '/data-pinnit="([^"]+)"/', $html, $matches );
		$props = json_decode( html_entity_decode( $matches[1] ), true );

		$this->assertSame( 'list', $props['component'] );
		$this->assertSame( 9, $props['perPage'] );
		$this->assertTrue( $props['shareBox'] );
	}

	/**
	 * Attribute defaults apply when the markup omits them.
	 *
	 * @return void
	 */
	public function test_block_render_uses_defaults(): void {
		$this->reset_render_state();
		$this->register_list_block();
		wp_set_current_user( self::factory()->user->create() );

		$html = do_blocks( '<!-- wp:pinnit/list /-->' );

		preg_match( '/data-pinnit="([^"]+)"/', $html, $matches );
		$props = json_decode( html_entity_decode( $matches[1] ), true );

		$this->assertSame( 20, $props['perPage'] );
		$this->assertFalse( $props['shareBox'] );
	}

	/**
	 * Non-array attributes fail safe to defaults.
	 *
	 * @return void
	 */
	public function test_block_render_tolerates_bad_attributes(): void {
		$block = new Block();

		$html = $block->render( 'not-an-array' );

		$this->assertStringContainsString( 'data-pinnit="', $html );
	}
}
