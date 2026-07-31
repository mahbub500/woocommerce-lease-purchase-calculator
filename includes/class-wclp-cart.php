<?php
/**
 * Applies the selected lease/purchase pricing option to cart items.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Cart.
 */
class WCLP_Cart {

	/**
	 * Cart item data array key holding the selected pricing option.
	 *
	 * @var string
	 */
	const CART_ITEM_KEY = 'wclp_pricing';

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_cart_item_price' ) );
	}

	/**
	 * Reads the pricing option selected on the product page (via the hidden
	 * "wclp_pricing_option" field) and attaches its data to the cart item.
	 * The stored product itself is never touched.
	 *
	 * @param array $cart_item_data Cart item data being built for this add-to-cart request.
	 * @param int   $product_id    ID of the product being added to the cart.
	 *
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		if ( ! isset( $_POST['wclp_pricing_option'] ) || '' === $_POST['wclp_pricing_option'] ) {
			return $cart_item_data;
		}

		$index = absint( wp_unslash( $_POST['wclp_pricing_option'] ) );
		$row   = $this->get_pricing_row( $product_id, $index );

		if ( null === $row ) {
			return $cart_item_data;
		}

		$type = 'rent' === $row['type'] ? 'rent' : 'purchase';

		$cart_item_data[ self::CART_ITEM_KEY ] = array(
			'pricing_type'   => $type,
			'months'         => 'rent' === $type ? absint( $row['months'] ) : 0,
			'regular_price'  => wc_format_decimal( $row['regular_price'] ),
			'discount_price' => wc_format_decimal( $row['discount_price'] ),
			'description'    => sanitize_text_field( $row['description'] ),
			'pricing_index'  => $index,
		);

		return $cart_item_data;
	}

	/**
	 * Retrieves and validates a single pricing row from product meta,
	 * guarding against a tampered or stale index.
	 *
	 * @param int $product_id Product ID.
	 * @param int $index      Row index as submitted from the product page.
	 *
	 * @return array|null Sanitized row data, or null if invalid/disabled.
	 */
	private function get_pricing_row( $product_id, $index ) {
		$rows = get_post_meta( $product_id, WCLP_Admin_Product::META_KEY, true );

		if ( ! is_array( $rows ) || ! isset( $rows[ $index ] ) || ! is_array( $rows[ $index ] ) ) {
			return null;
		}

		$row = $rows[ $index ];

		if ( empty( $row['enabled'] ) || 'yes' !== $row['enabled'] ) {
			return null;
		}

		return wp_parse_args(
			$row,
			array(
				'type'           => 'purchase',
				'months'         => 0,
				'regular_price'  => '',
				'discount_price' => '',
				'description'    => '',
			)
		);
	}

	/**
	 * Overrides each cart item's price with its selected pricing option's
	 * discounted price ("Now" price) — the monthly discounted price for
	 * Rent rows, the discounted price for Purchase rows.
	 *
	 * This runs on every totals calculation (cart, checkout, order review,
	 * cart-fragment AJAX refreshes), so coupons, taxes and shipping are all
	 * computed against the correct price. Only the in-memory cart product
	 * clone is changed via set_price() — the product post/meta in the
	 * database is never modified.
	 *
	 * @param WC_Cart $cart Cart instance.
	 */
	public function apply_cart_item_price( $cart ) {
		// Allow AJAX (cart fragments, coupon apply, order review) but skip plain admin screens.
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item[ self::CART_ITEM_KEY ] ) ) {
				continue;
			}

			$pricing = $cart_item[ self::CART_ITEM_KEY ];
			$price   = '' !== $pricing['discount_price'] ? $pricing['discount_price'] : $pricing['regular_price'];

			if ( '' === $price ) {
				continue;
			}

			$cart_item['data']->set_price( $price );
		}
	}
}
