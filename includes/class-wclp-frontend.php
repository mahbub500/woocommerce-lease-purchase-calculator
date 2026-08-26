<?php
/**
 * Displays the Lease/Purchase pricing box on the single product page.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Frontend.
 */
class WCLP_Frontend {

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_pricing_box' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_bullet_points' ), 26 );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_selected_option_field' ) );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'filter_add_to_cart_text' ), 10, 2 );
	}

	/**
	 * Enqueues frontend assets, only on product pages.
	 */
	public function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}

		wp_enqueue_style( 'wclp-frontend', WCLP_PLUGIN_URL . 'assets/css/frontend.css', array(), WCLP_VERSION );

		wp_enqueue_script( 'wclp-frontend', WCLP_PLUGIN_URL . 'assets/js/frontend.js', array(), WCLP_VERSION, true );

		wp_localize_script(
			'wclp-frontend',
			'wclpFrontend',
			array(
				'buyNowText'  => __( 'Buy Now', 'woocommerce-lease-purchase-pricing' ),
				'rentNowText' => __( 'Rent Now', 'woocommerce-lease-purchase-pricing' ),
			)
		);
	}

	/**
	 * Per-request cache of enabled rows, keyed by product ID, so repeated
	 * calls for the same product (pricing box, hidden field, button text)
	 * don't re-filter the same meta three times.
	 *
	 * @var array
	 */
	private $enabled_rows_cache = array();

	/**
	 * Returns the enabled lease/purchase pricing rows for a product, keyed
	 * by their original position in product meta.
	 *
	 * Original keys are deliberately preserved (no array_values() re-index)
	 * because the radio value built from these keys must match the index
	 * WCLP_Cart::get_pricing_row() looks up against the full, unfiltered
	 * meta array — re-indexing here would let a disabled row silently shift
	 * a customer's selection onto the wrong pricing row.
	 *
	 * @param WC_Product $product Product object.
	 *
	 * @return array
	 */
	private function get_enabled_rows( WC_Product $product ) {
		$product_id = $product->get_id();

		if ( isset( $this->enabled_rows_cache[ $product_id ] ) ) {
			return $this->enabled_rows_cache[ $product_id ];
		}

		$rows = get_post_meta( $product_id, WCLP_Admin_Product::META_KEY, true );

		if ( ! is_array( $rows ) ) {
			$rows = array();
		}

		$enabled_rows = array_filter(
			$rows,
			function ( $row ) {
				return is_array( $row ) && ! empty( $row['enabled'] ) && 'yes' === $row['enabled'];
			}
		);

		$this->enabled_rows_cache[ $product_id ] = $enabled_rows;

		return $enabled_rows;
	}

	/**
	 * Builds a synthetic "Purchase" pricing row from the product's own,
	 * live WooCommerce price — there is no admin-configured Purchase row
	 * anymore, so this always reflects the product's actual current price
	 * (including its current sale price, if any).
	 *
	 * @param WC_Product $product Product object.
	 *
	 * @return array|null Purchase row, or null if the product has no price set.
	 */
	private function get_purchase_row( WC_Product $product ) {
		$regular_price = $product->get_regular_price();

		if ( '' === $regular_price ) {
			return null;
		}

		return array(
			'type'           => 'purchase',
			'months'         => 0,
			'regular_price'  => $regular_price,
			'discount_price' => $product->is_on_sale() ? $product->get_sale_price() : $regular_price,
			'description'    => '',
		);
	}

	/**
	 * Returns the full set of pricing options for a product: the synthetic
	 * Purchase option first, then every enabled Rent row from product meta.
	 * Purchase is only shown alongside at least one Rent option — a product
	 * with no lease pricing configured shows no box at all and behaves like
	 * a normal WooCommerce product.
	 *
	 * Rent rows are always included here (and always visible on the
	 * frontend) regardless of the "Enable Rent option" toggle — that toggle
	 * only controls whether a Rent option can actually be selected/rented;
	 * see is_option_selectable().
	 *
	 * @param WC_Product $product Product object.
	 *
	 * @return array
	 */
	private function get_pricing_options( WC_Product $product ) {
		$rent_rows = $this->get_enabled_rows( $product );

		if ( empty( $rent_rows ) ) {
			return array();
		}

		$purchase_row = $this->get_purchase_row( $product );

		if ( null === $purchase_row ) {
			return $rent_rows;
		}

		return array( 'purchase' => $purchase_row ) + $rent_rows;
	}

	/**
	 * Whether a given pricing row can actually be selected. Purchase is
	 * always selectable; a Rent row is only selectable when the "Enable
	 * Rent option" toggle is checked for this product.
	 *
	 * @param WC_Product $product Product object.
	 * @param array      $row     Pricing row data.
	 *
	 * @return bool
	 */
	private function is_option_selectable( WC_Product $product, array $row ) {
		$is_rent = isset( $row['type'] ) && 'rent' === $row['type'];

		return ! $is_rent || WCLP_Admin_Product::is_rent_enabled( $product->get_id() );
	}

	/**
	 * Returns the key of the option that should be selected by default: the
	 * first selectable option (Purchase, when Rent isn't enabled), falling
	 * back to the very first option if none are selectable.
	 *
	 * @param WC_Product $product Product object.
	 * @param array      $options Pricing options, as returned by get_pricing_options().
	 *
	 * @return int|string
	 */
	private function get_default_option_key( WC_Product $product, array $options ) {
		foreach ( $options as $key => $row ) {
			if ( $this->is_option_selectable( $product, $row ) ) {
				return $key;
			}
		}

		return array_key_first( $options );
	}

	/**
	 * Renders the pricing box for the current product, if it has any
	 * enabled lease pricing rows.
	 */
	public function render_pricing_box() {
		global $product;

		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return;
		}

		$enabled_rows = $this->get_pricing_options( $product );

		if ( empty( $enabled_rows ) ) {
			return;
		}

		$default_key = $this->get_default_option_key( $product, $enabled_rows );
		?>
		<div class="wclp-pricing-box">
			<?php
			foreach ( $enabled_rows as $index => $row ) {
				$this->render_option( $product->get_id(), $index, $row, $index === $default_key, ! $this->is_option_selectable( $product, $row ) );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Renders the fixed "standard bullet points" list below the pricing box,
	 * when enabled for this product via the Lease Pricing tab checkbox. The
	 * wording itself comes from WCLP_Admin_Product::get_bullet_points(), the
	 * single source also used for the admin preview.
	 */
	public function render_bullet_points() {
		global $product;

		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return;
		}

		if ( 'yes' !== get_post_meta( $product->get_id(), WCLP_Admin_Product::BULLET_POINTS_META_KEY, true ) ) {
			return;
		}
		?>
		<ul class="wclp-standard-bullets">
			<?php foreach ( WCLP_Admin_Product::get_bullet_points() as $bullet ) : ?>
				<li><?php echo esc_html( $bullet ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Outputs a hidden field, inside the add-to-cart form, that holds the
	 * currently selected pricing option index. Kept in sync with the
	 * pricing box radios by frontend.js.
	 */
	public function render_selected_option_field() {
		global $product;

		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return;
		}

		$enabled_rows = $this->get_pricing_options( $product );

		if ( empty( $enabled_rows ) ) {
			return;
		}
		?>
		<input type="hidden" id="wclp_selected_pricing_option" name="wclp_pricing_option" value="<?php echo esc_attr( $this->get_default_option_key( $product, $enabled_rows ) ); ?>" />
		<?php
	}

	/**
	 * Sets the initial Add to Cart button label to match the pricing option
	 * that is selected by default (the first enabled row). frontend.js takes
	 * over from here whenever the customer changes the selection.
	 *
	 * @param string     $text    Default button text.
	 * @param WC_Product $product Product object.
	 *
	 * @return string
	 */
	public function filter_add_to_cart_text( $text, $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return $text;
		}

		$enabled_rows = $this->get_pricing_options( $product );

		if ( empty( $enabled_rows ) ) {
			return $text;
		}

		$default_key = $this->get_default_option_key( $product, $enabled_rows );
		$default_row = $enabled_rows[ $default_key ];
		$type        = isset( $default_row['type'] ) && 'rent' === $default_row['type'] ? 'rent' : 'purchase';

		return 'rent' === $type
			? __( 'Rent Now', 'woocommerce-lease-purchase-pricing' )
			: __( 'Buy Now', 'woocommerce-lease-purchase-pricing' );
	}

	/**
	 * Renders a single pricing option.
	 *
	 * @param int        $product_id  Product ID (used to build a unique input id).
	 * @param int|string $index       This row's original key in product meta ('purchase', or a numeric rent-row key) — also the radio value.
	 * @param array      $row         Pricing row data.
	 * @param bool       $is_selected Whether this option should be checked by default.
	 * @param bool       $is_disabled Whether this option is shown for reference only and can't be selected (a Rent row while "Enable Rent option" is off).
	 */
	private function render_option( $product_id, $index, $row, $is_selected = false, $is_disabled = false ) {
		$type           = isset( $row['type'] ) && 'rent' === $row['type'] ? 'rent' : 'purchase';
		$regular_price  = isset( $row['regular_price'] ) ? $row['regular_price'] : '';
		$discount_price = isset( $row['discount_price'] ) ? $row['discount_price'] : '';
		$has_discount   = '' !== $discount_price && (float) $discount_price !== (float) $regular_price;
		$price_suffix   = 'rent' === $type ? '/' . esc_html__( 'month', 'woocommerce-lease-purchase-pricing' ) : '';
		$input_id       = 'wclp_option_' . absint( $product_id ) . '_' . sanitize_html_class( (string) $index );

		$months_label = '';

		if ( 'rent' === $type && ! empty( $row['months'] ) ) {
			$months = absint( $row['months'] );
			/* translators: %s: number of months */
			$months_label = sprintf( _n( '%s Month', '%s Months', $months, 'woocommerce-lease-purchase-pricing' ), number_format_i18n( $months ) );
		}
		?>
		<div class="wclp-pricing-option<?php echo $is_disabled ? ' wclp-option-disabled' : ''; ?>">
			<input
				type="radio"
				id="<?php echo esc_attr( $input_id ); ?>"
				name="wclp_pricing_option"
				value="<?php echo esc_attr( $index ); ?>"
				data-type="<?php echo esc_attr( $type ); ?>"
				<?php checked( $is_selected ); ?>
				<?php disabled( $is_disabled ); ?>
			/>
			<label for="<?php echo esc_attr( $input_id ); ?>" class="wclp-option-content">
				<span class="wclp-option-heading">
					<?php
					echo 'rent' === $type
						? esc_html__( 'Rent', 'woocommerce-lease-purchase-pricing' )
						: esc_html__( 'Purchase', 'woocommerce-lease-purchase-pricing' );
					?>
				</span>

				<?php if ( $months_label ) : ?>
					<span class="wclp-option-months"><?php echo esc_html( $months_label ); ?></span>
				<?php endif; ?>

				<span class="wclp-option-prices">
					<?php if ( $has_discount ) : ?>
						<span class="wclp-price-regular"><?php echo wp_kses_post( wc_price( $regular_price ) ); ?></span>
						<span class="wclp-price-now">
							<?php echo wp_kses_post( wc_price( $discount_price ) ); ?><?php echo esc_html( $price_suffix ); ?>
						</span>
					<?php else : ?>
						<span class="wclp-price-now">
							<?php echo wp_kses_post( wc_price( $regular_price ) ); ?><?php echo esc_html( $price_suffix ); ?>
						</span>
					<?php endif; ?>
				</span>

				<?php if ( $is_disabled ) : ?>
					<span class="wclp-option-unavailable"><?php esc_html_e( 'Not available to rent', 'woocommerce-lease-purchase-pricing' ); ?></span>
				<?php endif; ?>
			</label>
		</div>
		<?php
	}
}
