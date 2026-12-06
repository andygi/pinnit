<?php
/**
 * Versioned schema installation and upgrades.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_action;
use function current_user_can;
use function get_option;
use function update_option;
use function is_multisite;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installs and upgrades the Pinnit tables. Repeatable and non-destructive.
 */
final class Schema {

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
	}

	/**
	 * Items table name for the current site.
	 *
	 * @return string
	 */
	public static function items_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'pinnit_items';
	}

	/**
	 * Shares table name for the current site.
	 *
	 * @return string
	 */
	public static function shares_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'pinnit_shares';
	}

	/**
	 * Installed schema version for the current site (empty when absent).
	 *
	 * @return string
	 */
	public static function installed_version(): string {
		return (string) get_option( 'pinnit_schema_version', '' );
	}

	/**
	 * Create or update tables. Safe to run repeatedly (dbDelta semantics).
	 *
	 * @return void
	 */
	public static function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( self::items_table_sql() );
		dbDelta( self::shares_table_sql() );

		update_option( 'pinnit_schema_version', PINNIT_SCHEMA_VERSION, false );
	}

	/**
	 * Apply pending schema upgrades on admin requests.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		if ( is_multisite() && ! current_user_can( 'manage_network' ) ) {
			return;
		}

		if ( self::installed_version() === PINNIT_SCHEMA_VERSION ) {
			return;
		}

		self::install();
	}

	/**
	 * Drop Pinnit tables for the current site. Permanent-cleanup path only;
	 * called from uninstall.php behind the explicit retention choice.
	 *
	 * @return void
	 */
	public static function uninstall(): void {
		global $wpdb;

		foreach ( array( self::shares_table(), self::items_table() ) as $table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
		}
	}

	/**
	 * CREATE TABLE statement for the items table.
	 *
	 * @return string
	 */
	private static function items_table_sql(): string {
		global $wpdb;

		$table   = self::items_table();
		$charset = $wpdb->get_charset_collate();

		return "CREATE TABLE {$table} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	owner_type varchar(10) NOT NULL,
	owner_ref varchar(64) NOT NULL,
	item_id bigint(20) unsigned NOT NULL,
	created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
	PRIMARY KEY  (id),
	UNIQUE KEY owner_item (owner_type, owner_ref, item_id),
	KEY item_id (item_id)
) {$charset}";
	}

	/**
	 * CREATE TABLE statement for the shares table.
	 *
	 * @return string
	 */
	private static function shares_table_sql(): string {
		global $wpdb;

		$table   = self::shares_table();
		$charset = $wpdb->get_charset_collate();

		return "CREATE TABLE {$table} (
	share_id char(32) NOT NULL,
	owner_type varchar(10) NOT NULL,
	owner_ref varchar(64) NOT NULL,
	created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
	PRIMARY KEY  (share_id),
	UNIQUE KEY owner (owner_type, owner_ref)
) {$charset}";
	}
}
