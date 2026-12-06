<?php
/**
 * Plugin Name: Pinnit Local Query Counter
 * Description: Adds a query-count header in the disposable wp-env only.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	ob_start();

	add_action(
		'shutdown',
		static function () {
			global $wpdb;

			if ( defined( 'SAVEQUERIES' ) && SAVEQUERIES && isset( $wpdb->queries ) && is_array( $wpdb->queries ) && ! headers_sent() ) {
				header( 'X-Pinnit-Query-Count: ' . count( $wpdb->queries ) );
			}
		},
		0
	);
}
