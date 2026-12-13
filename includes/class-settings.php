<?php
/**
 * Plugin settings service.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_action;
use function register_setting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single namespaced option with whitelisted keys and typed sanitization.
 */
final class Settings {

	public const OPTION = 'pinnit_settings';

	/**
	 * Cached settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Default button label keys. Empty means "use Pinnit's translated
	 * strings" so existing translations and string-translation plugins keep
	 * working.
	 *
	 * @return array<string, string>
	 */
	public static function button_label_defaults(): array {
		return array(
			'add'             => '',
			'remove'          => '',
			'login'           => '',
			'retry'           => '',
			'remove_item'     => '',
			'clear_list'      => '',
			'previous'        => '',
			'next'            => '',
			'copy_link'       => '',
			'disable_sharing' => '',
			'create_share'    => '',
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'guest_lists_enabled' => true,
			'sharing_enabled'     => true,
			'allowed_post_types'  => array( 'post', 'page' ),
			'auto_insert_button'  => false,
			'button_css_classes'  => '',
			'button_icon'         => 'heart',
			'button_labels'       => self::button_label_defaults(),
			'delete_on_uninstall' => false,
		);
	}

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_setting' ) );
	}

	/**
	 * Register the option with the Settings API for later admin screens.
	 *
	 * @return void
	 */
	public function register_setting(): void {
		register_setting(
			'pinnit',
			self::OPTION,
			array(
				'type'              => 'object',
				'default'           => self::defaults(),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Get a setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$settings = self::all();

		return $settings[ $key ] ?? self::defaults()[ $key ] ?? null;
	}

	/**
	 * Get all settings, defaults applied.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			$stored      = is_array( $stored ) ? $stored : array();
			self::$cache = array_merge( self::defaults(), $stored );
		}

		return self::$cache;
	}

	/**
	 * Persist settings after sanitization.
	 *
	 * @param array<string, mixed> $settings Raw settings.
	 * @return bool
	 */
	public static function save( array $settings ): bool {
		$clean       = self::sanitize( $settings );
		self::$cache = null;

		// A registered default makes get_option() non-false even when the
		// row is absent, which would make update_option() skip the insert.
		$existing = get_option( self::OPTION, false );

		if ( false === $existing ) {
			return add_option( self::OPTION, $clean, '', false );
		}

		return update_option( self::OPTION, $clean, false );
	}

	/**
	 * Whitelist and type-cast raw settings input.
	 *
	 * @param mixed $settings Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $settings ): array {
		$defaults = self::defaults();
		$settings = is_array( $settings ) ? $settings : array();

		$allowed_post_types = get_post_types( array( 'public' => true ) );
		unset( $allowed_post_types['attachment'] );

		return array(
			'guest_lists_enabled' => self::to_bool( $settings['guest_lists_enabled'] ?? null, $defaults['guest_lists_enabled'] ),
			'sharing_enabled'     => self::to_bool( $settings['sharing_enabled'] ?? null, $defaults['sharing_enabled'] ),
			'allowed_post_types'  => self::sanitize_post_types(
				$settings['allowed_post_types'] ?? $defaults['allowed_post_types'],
				$allowed_post_types
			),
			'auto_insert_button'  => self::to_bool( $settings['auto_insert_button'] ?? null, $defaults['auto_insert_button'] ),
			'button_css_classes'  => self::sanitize_class_list( $settings['button_css_classes'] ?? $defaults['button_css_classes'] ),
			'button_icon'         => self::sanitize_icon( $settings['button_icon'] ?? $defaults['button_icon'] ),
			'button_labels'       => self::sanitize_labels( $settings['button_labels'] ?? $defaults['button_labels'] ),
			'delete_on_uninstall' => self::to_bool( $settings['delete_on_uninstall'] ?? null, $defaults['delete_on_uninstall'] ),
		);
	}

	/**
	 * Keep only the known icon choices.
	 *
	 * @param mixed $value Raw value.
	 * @return string `heart`, `pin`, or `none`.
	 */
	private static function sanitize_icon( $value ): string {
		if ( 'pin' === $value ) {
			return 'pin';
		}
		if ( 'none' === $value ) {
			return 'none';
		}

		return 'heart';
	}

	/**
	 * Whitelist and sanitize custom button labels.
	 *
	 * Values are plain text: `sanitize_text_field` strips tags and control
	 * characters. Unknown keys are dropped; missing keys fall back to the
	 * empty-string default ("use Pinnit's translated strings").
	 *
	 * @param mixed $labels Raw labels.
	 * @return array<string, string>
	 */
	private static function sanitize_labels( $labels ): array {
		$defaults = self::button_label_defaults();

		if ( ! is_array( $labels ) ) {
			return $defaults;
		}

		$clean = array();
		foreach ( $defaults as $key => $empty ) {
			$raw           = isset( $labels[ $key ] ) && is_string( $labels[ $key ] ) ? $labels[ $key ] : '';
			$clean[ $key ] = sanitize_text_field( $raw );
		}

		return $clean;
	}

	/**
	 * Normalize a space-separated CSS class list for the pin button.
	 *
	 * Extra classes let site owners match their theme's button styles. Each
	 * token is reduced to a safe class name (`sanitize_html_class` drops
	 * everything but letters, digits, hyphens, and underscores, so no
	 * executable content survives), duplicates are removed, and Pinnit's own
	 * structural classes are rejected — the renderers always add those
	 * themselves and must stay in control of them.
	 *
	 * @param mixed $value Raw value, typically a space-separated string.
	 * @return string Clean space-separated class list.
	 */
	public static function sanitize_class_list( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$reserved = array(
			'pinnit-button',
			'pinnit-button-fallback',
			'pinnit-button-wrap',
			'pinnit-button__icon',
			'pinnit-button__label',
			'pinnit-button__status',
			'pinnit-root',
			'wp-element-button',
			'is-pinned',
			'is-login-required',
			'is-busy',
		);

		$tokens = preg_split( '/\s+/', trim( $value ), -1, PREG_SPLIT_NO_EMPTY );

		if ( ! is_array( $tokens ) ) {
			return '';
		}

		$clean = array();

		foreach ( $tokens as $token ) {
			// Only accept tokens that are already valid class names; tokens
			// that sanitize_html_class would rewrite (onclick=alert(1),
			// <script>, "quoted") are dropped, not mangled into class names.
			$class = sanitize_html_class( $token );

			if ( '' === $class || $class !== $token || in_array( $class, $reserved, true ) || in_array( $class, $clean, true ) ) {
				continue;
			}

			$clean[] = $class;
		}

		return implode( ' ', $clean );
	}

	/**
	 * Interpret common boolean strings safely.
	 *
	 * @param mixed $value    Raw value.
	 * @param bool  $fallback Fallback for null or unrecognized input.
	 * @return bool
	 */
	private static function to_bool( $value, bool $fallback ): bool {
		if ( null === $value ) {
			return $fallback;
		}

		$filtered = filter_var( $value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE );

		return null === $filtered ? $fallback : $filtered;
	}

	/**
	 * Keep only known public post types.
	 *
	 * @param mixed                 $post_types Raw list.
	 * @param array<string, string> $allowed    Allowed post type names.
	 * @return string[]
	 */
	private static function sanitize_post_types( $post_types, array $allowed ): array {
		if ( ! is_array( $post_types ) ) {
			return self::defaults()['allowed_post_types'];
		}

		$clean = array_values(
			array_unique(
				array_filter(
					array_map( 'sanitize_key', $post_types ),
					static fn( string $type ): bool => isset( $allowed[ $type ] )
				)
			)
		);

		return empty( $clean ) ? self::defaults()['allowed_post_types'] : $clean;
	}

	/**
	 * Drop all Pinnit options. Called only from deliberate uninstall.
	 *
	 * @return void
	 */
	public static function drop(): void {
		delete_option( self::OPTION );
		delete_option( 'pinnit_schema_version' );
		self::$cache = null;
	}
}
