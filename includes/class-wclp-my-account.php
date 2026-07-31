<?php
/**
 * Adds a "My Rentals" tab to WooCommerce My Account, listing the current
 * customer's rented products across all their orders.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_My_Account.
 */
class WCLP_My_Account {

	/**
	 * My Account endpoint slug.
	 *
	 * @var string
	 */
	const ENDPOINT = 'my-rentals';

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_endpoint' ) );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_query_var' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_item' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( $this, 'endpoint_title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render_endpoint_content' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Registers the "my-rentals" My Account rewrite endpoint. Runs on every
	 * request (rewrite endpoints must be re-registered on init); the
	 * rewrite rules themselves are only flushed on activation.
	 */
	public function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	/**
	 * Registers the endpoint as a recognized WooCommerce query var.
	 *
	 * @param array $vars Existing query vars.
	 *
	 * @return array
	 */
	public function add_query_var( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Inserts "My Rentals" into the My Account navigation, right after Orders.
	 *
	 * @param array $items Existing menu items, keyed by endpoint.
	 *
	 * @return array
	 */
	public function add_menu_item( $items ) {
		$new_items = array();

		foreach ( $items as $key => $label ) {
			$new_items[ $key ] = $label;

			if ( 'orders' === $key ) {
				$new_items[ self::ENDPOINT ] = __( 'My Rentals', 'woocommerce-lease-purchase-pricing' );
			}
		}

		if ( ! isset( $new_items[ self::ENDPOINT ] ) ) {
			$new_items[ self::ENDPOINT ] = __( 'My Rentals', 'woocommerce-lease-purchase-pricing' );
		}

		return $new_items;
	}

	/**
	 * Sets the browser/page title for the endpoint.
	 *
	 * @return string
	 */
	public function endpoint_title() {
		return __( 'My Rentals', 'woocommerce-lease-purchase-pricing' );
	}

	/**
	 * Enqueues the account stylesheet, only on the My Account page.
	 */
	public function enqueue_assets() {
		if ( ! is_account_page() ) {
			return;
		}

		wp_enqueue_style( 'wclp-account', WCLP_PLUGIN_URL . 'assets/css/account.css', array(), WCLP_VERSION );
	}

	/**
	 * Renders the My Rentals table for the currently logged-in customer.
	 * Reuses WooCommerce's own `.woocommerce-orders-table` markup/classes so
	 * the table automatically inherits WooCommerce's existing responsive
	 * (stacked-on-mobile) styling, in addition to the plugin's own fallback.
	 */
	public function render_endpoint_content() {
		$rentals = $this->get_rentals_for_customer( get_current_user_id() );

		if ( empty( $rentals ) ) {
			?>
			<p><?php esc_html_e( 'You have no rented products yet.', 'woocommerce-lease-purchase-pricing' ); ?></p>
			<?php
			return;
		}
		?>
		<table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive wclp-my-rentals-table">
			<thead>
				<tr>
					<th class="woocommerce-orders-table__header woocommerce-orders-table__header-product">
						<span class="nobr"><?php esc_html_e( 'Product', 'woocommerce-lease-purchase-pricing' ); ?></span>
					</th>
					<th class="woocommerce-orders-table__header woocommerce-orders-table__header-months">
						<span class="nobr"><?php esc_html_e( 'Months', 'woocommerce-lease-purchase-pricing' ); ?></span>
					</th>
					<th class="woocommerce-orders-table__header woocommerce-orders-table__header-monthly-price">
						<span class="nobr"><?php esc_html_e( 'Monthly Price', 'woocommerce-lease-purchase-pricing' ); ?></span>
					</th>
					<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-date">
						<span class="nobr"><?php esc_html_e( 'Order Date', 'woocommerce-lease-purchase-pricing' ); ?></span>
					</th>
					<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-status">
						<span class="nobr"><?php esc_html_e( 'Order Status', 'woocommerce-lease-purchase-pricing' ); ?></span>
					</th>
					<th class="woocommerce-orders-table__header woocommerce-orders-table__header-order-actions">&nbsp;</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rentals as $rental ) : ?>
					<tr class="woocommerce-orders-table__row order">
						<td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-product" data-title="<?php esc_attr_e( 'Product', 'woocommerce-lease-purchase-pricing' ); ?>">
							<?php echo esc_html( $rental['product'] ); ?>
						</td>
						<td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-months" data-title="<?php esc_attr_e( 'Months', 'woocommerce-lease-purchase-pricing' ); ?>">
							<?php echo esc_html( $rental['months'] ); ?>
						</td>
						<td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-monthly-price" data-title="<?php esc_attr_e( 'Monthly Price', 'woocommerce-lease-purchase-pricing' ); ?>">
							<?php echo wp_kses_post( wc_price( $rental['monthly_price'] ) ); ?>
						</td>
						<td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-date" data-title="<?php esc_attr_e( 'Order Date', 'woocommerce-lease-purchase-pricing' ); ?>">
							<?php echo esc_html( $rental['order_date'] ); ?>
						</td>
						<td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-status" data-title="<?php esc_attr_e( 'Order Status', 'woocommerce-lease-purchase-pricing' ); ?>">
							<?php echo esc_html( $rental['status'] ); ?>
						</td>
						<td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-order-actions" data-title="">
							<a href="<?php echo esc_url( $rental['view_url'] ); ?>" class="woocommerce-button button view">
								<?php esc_html_e( 'View Order', 'woocommerce-lease-purchase-pricing' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Queries the current customer's rented order items directly from
	 * WooCommerce's own order item tables — no custom table is created.
	 * wc_get_orders() first scopes to this customer's orders (works with
	 * both HPOS and legacy post-based order storage), then a single query
	 * pulls only the rent line items belonging to those orders.
	 *
	 * @param int $customer_id Current user ID.
	 *
	 * @return array
	 */
	private function get_rentals_for_customer( $customer_id ) {
		global $wpdb;

		$order_ids = wc_get_orders(
			array(
				'customer_id' => $customer_id,
				'limit'       => -1,
				'return'      => 'ids',
			)
		);

		if ( empty( $order_ids ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					oi.order_item_id,
					oi.order_id,
					oi.order_item_name AS product_name,
					pmonths.meta_value AS months,
					pdiscount.meta_value AS discount_price,
					pregular.meta_value AS regular_price
				FROM {$wpdb->prefix}woocommerce_order_items oi
				INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta ptype
					ON ptype.order_item_id = oi.order_item_id AND ptype.meta_key = '_wclp_pricing_type'
				LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta pmonths
					ON pmonths.order_item_id = oi.order_item_id AND pmonths.meta_key = '_wclp_months'
				LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta pdiscount
					ON pdiscount.order_item_id = oi.order_item_id AND pdiscount.meta_key = '_wclp_discount_price'
				LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta pregular
					ON pregular.order_item_id = oi.order_item_id AND pregular.meta_key = '_wclp_regular_price'
				WHERE oi.order_item_type = 'line_item'
					AND ptype.meta_value = 'rent'
					AND oi.order_id IN ($placeholders)
				ORDER BY oi.order_item_id DESC",
				$order_ids
			),
			ARRAY_A
		);

		$rentals = array();

		foreach ( (array) $rows as $row ) {
			$order = wc_get_order( $row['order_id'] );

			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$monthly_price = '' !== $row['discount_price'] ? $row['discount_price'] : $row['regular_price'];
			$date_created  = $order->get_date_created();

			$rentals[] = array(
				'product'       => $row['product_name'],
				'months'        => absint( $row['months'] ),
				'monthly_price' => $monthly_price,
				'order_date'    => $date_created ? $date_created->date_i18n( get_option( 'date_format' ) ) : '',
				'status'        => wc_get_order_status_name( $order->get_status() ),
				'view_url'      => $order->get_view_order_url(),
			);
		}

		return $rentals;
	}
}
