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
		add_filter( 'woocommerce_get_item_data', array( $this, 'add_item_data' ), 10, 2 );
	}

	/**
	 * Reads the pricing option selected on the product page (via the hidden
	 * "wclp_pricing_option" field) and attaches its data to the cart item.
	 * The stored product itself is never touched.
	 *
	 * "Purchase" is a sentinel meaning "use the product's own WooCommerce
	 * price as-is" — no cart item data is attached for it, so the item goes
	 * through checkout as an ordinary product line (normal price, no
	 * pricing-related order item meta), which also means it's automatically
	 * excluded from the rent-only Lease Orders / My Rentals lists.
	 *
	 * @param array $cart_item_data Cart item data being built for this add-to-cart request.
	 * @param int   $product_id    ID of the product being added to the cart.
	 *
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		if ( ! isset( $_POST['wclp_pricing_option'] ) ) {
			return $cart_item_data;
		}

		$posted_option = sanitize_text_field( wp_unslash( $_POST['wclp_pricing_option'] ) );

		if ( '' === $posted_option || 'purchase' === $posted_option ) {
			return $cart_item_data;
		}

		$index = absint( $posted_option );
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
	 * The frontend deliberately shows and lets customers click every Rent
	 * row regardless of the "Enable Rent option" toggle (no visual/disabled
	 * state) — but a Rent row is still rejected here, server-side, when that
	 * toggle is off. A rejected selection falls through as an ordinary
	 * purchase item at the product's own price (see add_cart_item_data()),
	 * so the toggle is what actually decides whether the product can be
	 * rented.
	 *
	 * @param int $product_id Product ID.
	 * @param int $index      Row index as submitted from the product page.
	 *
	 * @return array|null Sanitized row data, or null if invalid/disabled/not rentable.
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

		$row = wp_parse_args(
			$row,
			array(
				'type'           => 'purchase',
				'months'         => 0,
				'regular_price'  => '',
				'discount_price' => '',
				'description'    => '',
			)
		);

		if ( 'rent' === $row['type'] && ! WCLP_Admin_Product::is_rent_enabled( $product_id ) ) {
			return null;
		}

		return $row;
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

	/**
	 * Displays the selected pricing option under the product title on the
	 * cart and checkout pages (Purchase/Rent, months, regular and
	 * discounted price), sourced entirely from the cart item data stored
	 * in add_cart_item_data().
	 *
	 * @param array $item_data Existing cart item display rows.
	 * @param array $cart_item Cart item.
	 *
	 * @return array
	 */
	public function add_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item[ self::CART_ITEM_KEY ] ) ) {
			return $item_data;
		}

		$pricing = $cart_item[ self::CART_ITEM_KEY ];
		$is_rent = 'rent' === $pricing['pricing_type'];

		$item_data[] = array(
			'name'  => '',
			'value' => $is_rent
				? esc_html__( 'Rent', 'woocommerce-lease-purchase-pricing' )
				: esc_html__( 'Purchase', 'woocommerce-lease-purchase-pricing' ),
		);

		if ( $is_rent && $pricing['months'] > 0 ) {
			$months = absint( $pricing['months'] );

			$item_data[] = array(
				'name'  => '',
				/* translators: %s: number of months */
				'value' => sprintf( esc_html( _n( '%s Month', '%s Months', $months, 'woocommerce-lease-purchase-pricing' ) ), number_format_i18n( $months ) ),
			);
		}

		$price_suffix = $is_rent ? '/' . esc_html__( 'month', 'woocommerce-lease-purchase-pricing' ) : '';

		$item_data[] = array(
			'name'  => '',
			/* translators: %s: regular price, struck through */
			'value' => sprintf( esc_html__( 'Regular %s', 'woocommerce-lease-purchase-pricing' ), '<del>' . wc_price( $pricing['regular_price'] ) . '</del>' ),
		);

		$item_data[] = array(
			'name'  => '',
			/* translators: %s: discounted price */
			'value' => sprintf( esc_html__( 'Now %s', 'woocommerce-lease-purchase-pricing' ), '<ins>' . wc_price( $pricing['discount_price'] ) . '</ins>' . $price_suffix ),
		);

		return $item_data;
	}
}
