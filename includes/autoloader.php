<?php
/**
 * Minimal class autoloader for the plugin runtime.
 *
 * Maps `Pinnit\Foo_Bar` to `includes/class-foo-bar.php`. The plugin ships
 * without a Composer autoloader so the WordPress.org package stays
 * source-readable and dependency-free.
 *
 * @package Pinnit
 */

namespace Pinnit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	static function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'Pinnit\\' ) ) {
			return;
		}

		$relative = strtolower( str_replace( array( 'Pinnit\\', '_' ), array( '', '-' ), $class_name ) );
		$path     = PINNIT_PATH . 'includes/class-' . $relative . '.php';

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);
