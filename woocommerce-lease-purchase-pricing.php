<?php
/**
 * Plugin Name:       WooCommerce Lease & Purchase Pricing
 * Description:       Adds unlimited lease/purchase pricing rows to WooCommerce simple products.
 * Version:           1.0.0
 * Author:            Mahbubur Rahman
 * Text Domain:       woocommerce-lease-purchase-pricing
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

define( 'WCLP_VERSION', '1.0.0' );
define( 'WCLP_PLUGIN_FILE', __FILE__ );
define( 'WCLP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCLP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-install.php';
require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-plugin.php';

register_activation_hook( __FILE__, array( 'WCLP_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WCLP_Install', 'deactivate' ) );

/**
 * Returns the main plugin instance.
 *
 * @return WCLP_Plugin
 */
function wclp() {
	return WCLP_Plugin::instance();
}

wclp();
