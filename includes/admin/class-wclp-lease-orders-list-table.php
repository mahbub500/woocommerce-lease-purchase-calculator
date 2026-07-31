<?php
/**
 * WP_List_Table listing every rented order item across all WooCommerce orders.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

require_once WCLP_PLUGIN_DIR . 'includes/class-wclp-rentals.php';

/**
 * Class WCLP_Lease_Orders_List_Table.
 */
class WCLP_Lease_Orders_List_Table extends WP_List_Table {

	/**
	 * Rows per page.
	 *
	 * @var int
	 */
	const PER_PAGE = 20;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'lease_order',
				'plural'   => 'lease_orders',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Defines the table columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'order_id'      => __( 'Order ID', 'woocommerce-lease-purchase-pricing' ),
			'customer'      => __( 'Customer', 'woocommerce-lease-purchase-pricing' ),
			'email'         => __( 'Email', 'woocommerce-lease-purchase-pricing' ),
			'product'       => __( 'Product', 'woocommerce-lease-purchase-pricing' ),
			'months'        => __( 'Months', 'woocommerce-lease-purchase-pricing' ),
			'monthly_price' => __( 'Monthly Price', 'woocommerce-lease-purchase-pricing' ),
			'order_date'    => __( 'Order Date', 'woocommerce-lease-purchase-pricing' ),
			'status'        => __( 'Status', 'woocommerce-lease-purchase-pricing' ),
		);
	}

	/**
	 * Fetches, searches and paginates the rented order items.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array() );

		$current_page = $this->get_pagenum();
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';

		$all_items = $this->get_rented_items();

		if ( '' !== $search ) {
			$all_items = array_values(
				array_filter(
					$all_items,
					function ( $item ) use ( $search ) {
						$haystack = $item['order_id'] . ' ' . $item['customer'] . ' ' . $item['email'] . ' ' . $item['product'];

						return false !== stripos( $haystack, $search );
					}
				)
			);
		}

		$total_items = count( $all_items );

		$this->items = array_slice( $all_items, ( $current_page - 1 ) * self::PER_PAGE, self::PER_PAGE );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => self::PER_PAGE,
				'total_pages' => (int) ceil( $total_items / self::PER_PAGE ),
			)
		);
	}

	/**
	 * Fetches and hydrates every rented line item across all orders, via the
	 * shared WCLP_Rentals query helper.
	 *
	 * @return array
	 */
	private function get_rented_items() {
		$items = array();

		foreach ( WCLP_Rentals::get_rented_line_items() as $row ) {
			$hydrated = WCLP_Rentals::hydrate_row( $row );

			if ( null === $hydrated ) {
				continue;
			}

			$order         = $hydrated['order'];
			$customer_name = trim( $order->get_formatted_billing_full_name() );

			$items[] = array(
				'order_id'      => $order->get_id(),
				'edit_url'      => $order->get_edit_order_url(),
				'customer'      => '' !== $customer_name ? $customer_name : __( 'Guest', 'woocommerce-lease-purchase-pricing' ),
				'email'         => $order->get_billing_email(),
				'product'       => $hydrated['product'],
				'months'        => $hydrated['months'],
				'monthly_price' => $hydrated['monthly_price'],
				'order_date'    => $hydrated['order_date'],
				'status'        => $hydrated['status'],
			);
		}

		return $items;
	}

	/**
	 * Default column renderer.
	 *
	 * @param array  $item        Row data.
	 * @param string $column_name Column key.
	 *
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		if ( 'monthly_price' === $column_name ) {
			return wp_kses_post( wc_price( $item['monthly_price'] ) );
		}

		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	/**
	 * Renders the Order ID column as a link to the order edit screen.
	 *
	 * @param array $item Row data.
	 *
	 * @return string
	 */
	protected function column_order_id( $item ) {
		return sprintf(
			'<a href="%1$s">#%2$s</a>',
			esc_url( $item['edit_url'] ),
			esc_html( $item['order_id'] )
		);
	}

	/**
	 * Message shown when there are no rented products.
	 */
	public function no_items() {
		esc_html_e( 'No rented products found.', 'woocommerce-lease-purchase-pricing' );
	}
}
