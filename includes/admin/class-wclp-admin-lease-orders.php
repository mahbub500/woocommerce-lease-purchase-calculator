<?php
/**
 * Registers the WooCommerce → Lease Orders admin submenu page.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Admin_Lease_Orders.
 */
class WCLP_Admin_Lease_Orders {

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
	}

	/**
	 * Adds the "Lease Orders" submenu under the WooCommerce menu.
	 */
	public function add_menu_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Lease Orders', 'woocommerce-lease-purchase-pricing' ),
			__( 'Lease Orders', 'woocommerce-lease-purchase-pricing' ),
			'manage_woocommerce',
			'wclp-lease-orders',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Renders the Lease Orders list table page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		require_once WCLP_PLUGIN_DIR . 'includes/admin/class-wclp-lease-orders-list-table.php';

		$list_table = new WCLP_Lease_Orders_List_Table();
		$list_table->prepare_items();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Lease Orders', 'woocommerce-lease-purchase-pricing' ); ?></h1>
			<form method="get">
				<input type="hidden" name="page" value="wclp-lease-orders" />
				<?php $list_table->search_box( __( 'Search Orders', 'woocommerce-lease-purchase-pricing' ), 'wclp-lease-orders-search' ); ?>
				<?php $list_table->display(); ?>
			</form>
		</div>
		<?php
	}
}
