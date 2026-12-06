<?php
/**
 * WordPress test-suite config for wp-env tests containers.
 *
 * Loaded by wp-phpunit via WP_TESTS_CONFIG_FILE_PATH. Values come from the
 * environment set inside the wp-env tests containers, with matching defaults.
 *
 * @package Pinnit
 */

if ( ! defined( 'ABSPATH' ) ) {
	// The tests WordPress install inside the wp-env tests containers.
	define( 'ABSPATH', getenv( 'WP_TESTS_ABSPATH' ) ? getenv( 'WP_TESTS_ABSPATH' ) : '/var/www/html/' );
}

if ( ! defined( 'WP_TESTS_DB_HOST' ) ) {
	define( 'WP_TESTS_DB_HOST', getenv( 'WORDPRESS_DB_HOST' ) ? getenv( 'WORDPRESS_DB_HOST' ) : 'tests-mysql' );
}

if ( ! defined( 'WP_TESTS_DB_NAME' ) ) {
	define( 'WP_TESTS_DB_NAME', getenv( 'WORDPRESS_DB_NAME' ) ? getenv( 'WORDPRESS_DB_NAME' ) : 'tests-wordpress' );
}

if ( ! defined( 'WP_TESTS_DB_USER' ) ) {
	define( 'WP_TESTS_DB_USER', getenv( 'WORDPRESS_DB_USER' ) ? getenv( 'WORDPRESS_DB_USER' ) : 'root' );
}

if ( ! defined( 'WP_TESTS_DB_PASSWORD' ) ) {
	define( 'WP_TESTS_DB_PASSWORD', getenv( 'WORDPRESS_DB_PASSWORD' ) ? getenv( 'WORDPRESS_DB_PASSWORD' ) : 'password' );
}

if ( ! defined( 'DB_HOST' ) ) {
	define( 'DB_HOST', WP_TESTS_DB_HOST );
}

if ( ! defined( 'DB_NAME' ) ) {
	define( 'DB_NAME', WP_TESTS_DB_NAME );
}

if ( ! defined( 'DB_USER' ) ) {
	define( 'DB_USER', WP_TESTS_DB_USER );
}

if ( ! defined( 'DB_PASSWORD' ) ) {
	define( 'DB_PASSWORD', WP_TESTS_DB_PASSWORD );
}

if ( ! defined( 'DB_CHARSET' ) ) {
	define( 'DB_CHARSET', 'utf8mb4' );
}

if ( ! defined( 'DB_COLLATE' ) ) {
	define( 'DB_COLLATE', '' );
}

$table_prefix = getenv( 'WP_TESTS_TABLE_PREFIX' ) ? getenv( 'WP_TESTS_TABLE_PREFIX' ) : 'wptests_';

if ( ! defined( 'WP_TESTS_DOMAIN' ) ) {
	define( 'WP_TESTS_DOMAIN', 'example.org' );
}

if ( ! defined( 'WP_TESTS_EMAIL' ) ) {
	define( 'WP_TESTS_EMAIL', 'admin@example.org' );
}

if ( ! defined( 'WP_TESTS_TITLE' ) ) {
	define( 'WP_TESTS_TITLE', 'Pinnit Tests' );
}

if ( ! defined( 'WP_PHP_BINARY' ) ) {
	define( 'WP_PHP_BINARY', 'php' );
}

if ( ! defined( 'WP_PHPUNIT__TESTS_CONFIG' ) ) {
	define( 'WP_PHPUNIT__TESTS_CONFIG', __FILE__ );
}
