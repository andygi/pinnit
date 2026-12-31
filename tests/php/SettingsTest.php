<?php
/**
 * Settings sanitization tests.
 *
 * @package Pinnit
 */

namespace Pinnit\Tests;

use Pinnit\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tests for the Settings component.
 *
 * @covers \Pinnit\Settings
 */
class SettingsTest extends TestCase {

	/**
	 * Test: defaults are applied.
	 */
	public function test_defaults_are_applied(): void {
		$this->assertTrue( Settings::get( 'guest_lists_enabled' ) );
		$this->assertTrue( Settings::get( 'sharing_enabled' ) );
		$this->assertSame( array( 'post', 'page' ), Settings::get( 'allowed_post_types' ) );
		$this->assertFalse( Settings::get( 'delete_on_uninstall' ) );
	}

	/**
	 * Test: sanitize drops unknown keys and types.
	 */
	public function test_sanitize_drops_unknown_keys_and_types(): void {
		$clean = Settings::sanitize(
			array(
				'guest_lists_enabled' => 1,
				'sharing_enabled'     => 'no',
				'allowed_post_types'  => array( 'post', 'attachment', 'unknown_type', 'page' ),
				'delete_on_uninstall' => '1',
				'evil_key'            => 'payload',
			)
		);

		$this->assertSame(
			array( 'guest_lists_enabled', 'sharing_enabled', 'allowed_post_types', 'auto_insert_button', 'button_css_classes', 'button_icon', 'button_labels', 'delete_on_uninstall' ),
			array_keys( $clean )
		);
		$this->assertTrue( $clean['guest_lists_enabled'] );
		$this->assertFalse( $clean['sharing_enabled'] );
		$this->assertNotContains( 'attachment', $clean['allowed_post_types'] );
		$this->assertNotContains( 'unknown_type', $clean['allowed_post_types'] );
		$this->assertTrue( $clean['delete_on_uninstall'] );
	}

	/**
	 * Test: auto insert button sanitizes and defaults off.
	 */
	public function test_auto_insert_button_sanitizes_and_defaults_off(): void {
		$this->assertFalse( Settings::get( 'auto_insert_button' ) );

		$on = Settings::sanitize( array( 'auto_insert_button' => '1' ) );
		$this->assertTrue( $on['auto_insert_button'] );

		$junk = Settings::sanitize( array( 'auto_insert_button' => 'banana' ) );
		$this->assertFalse( $junk['auto_insert_button'] );
	}

	/**
	 * Test: sanitize falls back to defaults on bad input.
	 */
	public function test_sanitize_falls_back_to_defaults_on_bad_input(): void {
		$clean = Settings::sanitize( array( 'allowed_post_types' => 'not-a-list' ) );

		$this->assertSame( array( 'post', 'page' ), $clean['allowed_post_types'] );
	}

	/**
	 * Test: button css classes default is empty.
	 */
	public function test_button_css_classes_default_is_empty(): void {
		$this->assertSame( '', Settings::get( 'button_css_classes' ) );
	}

	/**
	 * Test: button css classes are sanitized and deduplicated.
	 */
	public function test_button_css_classes_are_sanitized_and_deduplicated(): void {
		$clean = Settings::sanitize(
			array( 'button_css_classes' => '  my-theme__btn   theme-cta  my-theme__btn  ' )
		);
		$this->assertSame( 'my-theme__btn theme-cta', $clean['button_css_classes'] );
	}

	/**
	 * Test: button css classes strip executable and invalid content.
	 */
	public function test_button_css_classes_strip_executable_and_invalid_content(): void {
		$clean = Settings::sanitize(
			array( 'button_css_classes' => 'ok-class onclick=alert(1) "quoted" <script> 9bad?"' )
		);
		$this->assertSame( 'ok-class', $clean['button_css_classes'] );
	}

	/**
	 * Test: button css classes reject pinnit structural classes.
	 */
	public function test_button_css_classes_reject_pinnit_structural_classes(): void {
		$clean = Settings::sanitize(
			array(
				'button_css_classes' => 'pinnit-button wp-element-button is-pinned pinnit-button-fallback theme-plain',
			)
		);
		$this->assertSame( 'theme-plain', $clean['button_css_classes'] );
	}

	/**
	 * Test: button css classes non string falls back to empty.
	 */
	public function test_button_css_classes_non_string_falls_back_to_empty(): void {
		$clean = Settings::sanitize( array( 'button_css_classes' => array( 'not', 'a', 'string' ) ) );
		$this->assertSame( '', $clean['button_css_classes'] );
	}

	/**
	 * Test: button icon defaults to heart and is whitelisted.
	 */
	public function test_button_icon_defaults_to_heart_and_is_whitelisted(): void {
		$this->assertSame( 'heart', Settings::get( 'button_icon' ) );

		$pin = Settings::sanitize( array( 'button_icon' => 'pin' ) );
		$this->assertSame( 'pin', $pin['button_icon'] );

		$none = Settings::sanitize( array( 'button_icon' => 'none' ) );
		$this->assertSame( 'none', $none['button_icon'] );

		$junk = Settings::sanitize( array( 'button_icon' => 'star' ) );
		$this->assertSame( 'heart', $junk['button_icon'], 'Unknown icon choices fall back to the heart.' );

		$non_string = Settings::sanitize( array( 'button_icon' => array( 'pin' ) ) );
		$this->assertSame( 'heart', $non_string['button_icon'] );
	}

	/**
	 * Test: button labels default to empty translated map.
	 */
	public function test_button_labels_default_to_empty_translated_map(): void {
		$this->assertSame(
			array( 'add', 'remove', 'login', 'retry', 'remove_item', 'clear_list', 'previous', 'next', 'copy_link', 'disable_sharing', 'create_share' ),
			array_keys( Settings::button_label_defaults() )
		);
		$this->assertSame(
			array_fill_keys( array_keys( Settings::button_label_defaults() ), '' ),
			Settings::get( 'button_labels' ),
			'Empty defaults mean "use Pinnit\'s translated strings".'
		);
	}

	/**
	 * Test: button labels keep known keys and strip markup.
	 */
	public function test_button_labels_keep_known_keys_and_strip_markup(): void {
		$clean = Settings::sanitize(
			array(
				'button_labels' => array(
					'add'      => 'Save it <b>now</b>',
					'remove'   => 42,
					'evil_key' => 'payload',
				),
			)
		);

		$this->assertSame( 'Save it now', $clean['button_labels']['add'], 'Markup is stripped to plain text.' );
		$this->assertSame( '', $clean['button_labels']['remove'], 'Non-string values fall back to empty (translated default).' );
		$this->assertSame(
			array_keys( Settings::button_label_defaults() ),
			array_keys( $clean['button_labels'] ),
			'Only known label keys are kept, and every known key is present.'
		);
	}

	/**
	 * Test: button labels non array falls back to defaults.
	 */
	public function test_button_labels_non_array_falls_back_to_defaults(): void {
		$clean = Settings::sanitize( array( 'button_labels' => 'not-a-map' ) );
		$this->assertSame( Settings::button_label_defaults(), $clean['button_labels'] );
	}

	/**
	 * Test: save and roundtrip.
	 */
	public function test_save_and_roundtrip(): void {
		$this->assertTrue( Settings::save( array( 'delete_on_uninstall' => true ) ) );
		$this->assertTrue( Settings::get( 'delete_on_uninstall' ) );
		$this->assertTrue( (bool) get_option( Settings::OPTION )['delete_on_uninstall'] );
	}

	/**
	 * Test: drop removes all pinnit options.
	 */
	public function test_drop_removes_all_pinnit_options(): void {
		Settings::save( array( 'guest_lists_enabled' => false ) );

		Settings::drop();

		$this->assertFalse( $this->option_row_exists( Settings::OPTION ) );
		$this->assertFalse( $this->option_row_exists( 'pinnit_schema_version' ) );
	}
}
