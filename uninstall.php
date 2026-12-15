<?php
/**
 * Pinnit uninstall handler.
 *
 * Permanent cleanup runs only when the explicit `delete_on_uninstall`
 * setting is true. Otherwise all Pinnit data is retained (docs/data-model.md).
 *
 * @package Pinnit
 */

namespace Pinnit;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) || ! defined( 'ABSPATH' ) ) {
	exit;
}

// The autoloader resolves class paths from PINNIT_PATH, which pinnit.php
// defines on normal load. During uninstall the main plugin file is not
// loaded, so define it here before any class is autoloaded.
if ( ! defined( 'PINNIT_PATH' ) ) {
	define( 'PINNIT_PATH', plugin_dir_path( __FILE__ ) );
}

require_once __DIR__ . '/includes/autoloader.php';

$pinnit_uninstall_settings = get_option( Settings::OPTION, array() );

if ( ! is_array( $pinnit_uninstall_settings ) || true !== ( $pinnit_uninstall_settings['delete_on_uninstall'] ?? false ) ) {
	return;
}

Schema::uninstall();
Settings::drop();
