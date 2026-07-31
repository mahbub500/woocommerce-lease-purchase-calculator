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
	 * Queries WooCommerce's own order item tables for rented line items and
	 * hydrates each with its parent order's customer/date/status data.
	 *
	 * Reads only from WooCommerce's existing woocommerce_order_items /
	 * woocommerce_order_itemmeta tables — no custom table is created. These
	 * tables are unaffected by HPOS, and wc_get_order() abstracts the order
	 * itself so this works whether HPOS is enabled or not.
	 *
	 * @return array
	 */
	private function get_rented_items() {
		global $wpdb;

		$rows = $wpdb->get_results(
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
			WHERE oi.order_item_type = 'line_item' AND ptype.meta_value = 'rent'
			ORDER BY oi.order_item_id DESC",
			ARRAY_A
		);

		$items = array();

		foreach ( (array) $rows as $row ) {
			$order = wc_get_order( $row['order_id'] );

			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$monthly_price = '' !== $row['discount_price'] ? $row['discount_price'] : $row['regular_price'];
			$customer_name = trim( $order->get_formatted_billing_full_name() );
			$date_created  = $order->get_date_created();

			$items[] = array(
				'order_id'      => $order->get_id(),
				'edit_url'      => $order->get_edit_order_url(),
				'customer'      => '' !== $customer_name ? $customer_name : __( 'Guest', 'woocommerce-lease-purchase-pricing' ),
				'email'         => $order->get_billing_email(),
				'product'       => $row['product_name'],
				'months'        => absint( $row['months'] ),
				'monthly_price' => $monthly_price,
				'order_date'    => $date_created ? $date_created->date_i18n( get_option( 'date_format' ) ) : '',
				'status'        => wc_get_order_status_name( $order->get_status() ),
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
