<?php
/**
 * Core plugin bootstrap.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Plugin.
 */
final class WCLP_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var WCLP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance of the plugin.
	 *
	 * @return WCLP_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Loads the plugin once WooCommerce is confirmed active.
	 */
	public function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_wc_notice' ) );
			return;
		}

		load_plugin_textdomain(
			'woocommerce-lease-purchase-pricing',
			false,
			dirname( plugin_basename( WCLP_PLUGIN_FILE ) ) . '/languages'
		);

		$this->includes();

		// Cart and order hooks must run in both frontend and admin-ajax
		// contexts (coupon apply, cart-fragment refresh, checkout order review).
		// My Account also registers its rewrite endpoint here (not only on the
		// frontend) because WordPress can rebuild rewrite rules from wp-admin
		// too (e.g. saving Permalinks settings) and the endpoint must survive that.
		new WCLP_Cart();
		new WCLP_Order();
		new WCLP_My_Account();
		new WCLP_Price_Box_Shortcode();

		if ( is_admin() ) {
			new WCLP_Admin_Product();
			new WCLP_Admin_Lease_Orders();
		} else {
			new WCLP_Frontend();
		}
	}

	/**
	 * Requires all class files needed by the plugin.
	 */
	private function includes() {
		require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-rentals.php';
		require_once WCLP_PLUGIN_DIR . 'includes/admin/class-wclp-admin-product.php';
		require_once WCLP_PLUGIN_DIR . 'includes/admin/class-wclp-admin-lease-orders.php';
		require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-frontend.php';
		require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-cart.php';
		require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-order.php';
		require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-my-account.php';
		require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-price-box-shortcode.php';
	}

	/**
	 * Shows an admin notice when WooCommerce is missing.
	 */
	public function missing_wc_notice() {
		echo '<div class="notice notice-error"><p>' .
			esc_html__( 'WooCommerce Lease & Purchase Pricing requires WooCommerce to be installed and active.', 'woocommerce-lease-purchase-pricing' ) .
			'</p></div>';
	}
}
