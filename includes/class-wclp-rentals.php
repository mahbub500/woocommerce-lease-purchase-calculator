<?php
/**
 * Shared data-access helper for querying rented order items.
 *
 * Used by both the admin "Lease Orders" list table and the customer-facing
 * "My Rentals" My Account tab, so the underlying query and per-row hydration
 * only need to be maintained in one place.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Rentals.
 */
class WCLP_Rentals {

	/**
	 * Queries WooCommerce's own order item tables for rented line items.
	 *
	 * Reads only from WooCommerce's existing woocommerce_order_items /
	 * woocommerce_order_itemmeta tables — no custom table is created. These
	 * tables are unaffected by HPOS.
	 *
	 * @param int[] $order_ids Optional. Restrict to these order IDs (e.g. one customer's orders).
	 *
	 * @return array Raw rows: order_item_id, order_id, product_name, months, discount_price, regular_price.
	 */
	public static function get_rented_line_items( array $order_ids = array() ) {
		global $wpdb;

		$order_id_filter = '';
		$params          = array();

		if ( ! empty( $order_ids ) ) {
			$placeholders    = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );
			$order_id_filter = " AND oi.order_id IN ($placeholders)";
			$params          = $order_ids;
		}

		$sql = "SELECT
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
			WHERE oi.order_item_type = 'line_item' AND ptype.meta_value = 'rent'{$order_id_filter}
			ORDER BY oi.order_item_id DESC";

		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		return (array) $wpdb->get_results( $sql, ARRAY_A );
	}

	/**
	 * Resolves one raw row into its order object plus the common display
	 * fields shared by every consumer of this data. Callers add whatever
	 * order-specific fields they additionally need (customer name, email,
	 * edit/view URL, etc.) using the returned 'order' object.
	 *
	 * @param array $row Raw row from get_rented_line_items().
	 *
	 * @return array|null Hydrated data, or null if the order no longer exists.
	 */
	public static function hydrate_row( array $row ) {
		$order = wc_get_order( $row['order_id'] );

		if ( ! $order instanceof WC_Order ) {
			return null;
		}

		$monthly_price = '' !== $row['discount_price'] ? $row['discount_price'] : $row['regular_price'];
		$date_created  = $order->get_date_created();

		return array(
			'order'         => $order,
			'product'       => $row['product_name'],
			'months'        => absint( $row['months'] ),
			'monthly_price' => $monthly_price,
			'order_date'    => $date_created ? $date_created->date_i18n( get_option( 'date_format' ) ) : '',
			'status'        => wc_get_order_status_name( $order->get_status() ),
		);
	}
}
