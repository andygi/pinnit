<?php
/**
 * Plugin Name: Pinnit
 * Plugin URI: https://github.com/andygi/pinnit
 * Description: Pinnit development scaffold. Wishlist features are not implemented yet.
 * Version: 0.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.3
 * Author: AndyGi
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: pinnit
 * Domain Path: /languages
 */

namespace Pinnit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PINNIT_VERSION', '0.1.0' );
define( 'PINNIT_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-plugin.php';

Plugin::instance()->register();
