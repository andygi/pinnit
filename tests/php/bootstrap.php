<?php
/**
 * PHPUnit bootstrap for Pinnit integration tests.
 *
 * Expects to run inside a wp-env tests container (WP_PHPUNIT__DIR provided
 * by the wp-phpunit package; database constants via tests/php/wp-tests-config.php).
 *
 * @package Pinnit
 */

if ( ! defined( 'PINNIT_FILE' ) ) {
	define( 'PINNIT_FILE', dirname( __DIR__, 2 ) . '/pinnit.php' );
}

$wp_phpunit_dir = getenv( 'WP_PHPUNIT__DIR' );

if ( ! $wp_phpunit_dir || ! is_dir( $wp_phpunit_dir ) ) {
	fwrite( STDERR, "Set WP_PHPUNIT__DIR to the wp-phpunit package directory (vendor/wp/phpunit).\n" );
	exit( 1 );
}

define( 'WP_TESTS_CONFIG_FILE_PATH', dirname( __DIR__ ) . '/php/wp-tests-config.php' );

// Give access to tests_add_filter().
require_once $wp_phpunit_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require PINNIT_FILE;
	}
);

require $wp_phpunit_dir . '/includes/bootstrap.php';

// WP_UnitTestCase exists only after the WordPress bootstrap above.
require_once __DIR__ . '/TestCase.php';
