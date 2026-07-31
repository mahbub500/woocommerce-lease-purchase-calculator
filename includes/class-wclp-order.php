<?php
/**
 * Copies the selected lease/purchase pricing option into order item meta.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Order.
 */
class WCLP_Order {

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_order_item_meta' ), 10, 4 );
	}

	/**
	 * Copies the cart item's selected pricing option onto the order line
	 * item as plain, already-formatted meta.
	 *
	 * Using non-underscore-prefixed meta keys means WooCommerce displays
	 * them automatically wherever it renders order item meta — the admin
	 * Edit Order screen, the customer's My Account order view, the Thank
	 * You page, and order emails — via wc_display_item_meta(), with no
	 * template overrides required. The order is saved by WooCommerce right
	 * after this hook runs, so no explicit save call is needed here.
	 *
	 * @param WC_Order_Item_Product $item          Order line item being created.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values        Cart item data.
	 * @param WC_Order              $order         Order being created.
	 */
	public function add_order_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values[ WCLP_Cart::CART_ITEM_KEY ] ) ) {
			return;
		}

		$pricing = $values[ WCLP_Cart::CART_ITEM_KEY ];
		$is_rent = 'rent' === $pricing['pricing_type'];

		// Hidden, locale-independent meta for reliable programmatic lookups
		// (e.g. the Lease Orders admin list). Not shown to customers since
		// wc_display_item_meta() skips underscore-prefixed keys.
		$item->add_meta_data( '_wclp_pricing_type', $pricing['pricing_type'], true );
		$item->add_meta_data( '_wclp_months', $is_rent ? absint( $pricing['months'] ) : 0, true );
		$item->add_meta_data( '_wclp_regular_price', $pricing['regular_price'], true );
		$item->add_meta_data( '_wclp_discount_price', $pricing['discount_price'], true );

		$item->add_meta_data(
			__( 'Pricing Type', 'woocommerce-lease-purchase-pricing' ),
			$is_rent
				? __( 'Rent', 'woocommerce-lease-purchase-pricing' )
				: __( 'Purchase', 'woocommerce-lease-purchase-pricing' )
		);

		if ( $is_rent && ! empty( $pricing['months'] ) ) {
			$months = absint( $pricing['months'] );

			$item->add_meta_data(
				__( 'Months', 'woocommerce-lease-purchase-pricing' ),
				sprintf(
					/* translators: %s: number of months */
					_n( '%s Month', '%s Months', $months, 'woocommerce-lease-purchase-pricing' ),
					number_format_i18n( $months )
				)
			);
		}

		$price_suffix = $is_rent ? '/' . esc_html__( 'month', 'woocommerce-lease-purchase-pricing' ) : '';

		$item->add_meta_data(
			__( 'Regular Price', 'woocommerce-lease-purchase-pricing' ),
			wc_price( $pricing['regular_price'] )
		);

		$item->add_meta_data(
			__( 'Discount Price', 'woocommerce-lease-purchase-pricing' ),
			wc_price( $pricing['discount_price'] ) . $price_suffix
		);

		if ( '' !== $pricing['description'] ) {
			$item->add_meta_data(
				__( 'Description', 'woocommerce-lease-purchase-pricing' ),
				sanitize_text_field( $pricing['description'] )
			);
		}
	}
}
