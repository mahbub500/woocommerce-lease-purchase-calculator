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
	}

	/**
	 * Enqueues the frontend stylesheet, only on product pages.
	 */
	public function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}

		wp_enqueue_style( 'wclp-frontend', WCLP_PLUGIN_URL . 'assets/css/frontend.css', array(), WCLP_VERSION );
	}

	/**
	 * Renders the pricing box for the current product, if it has any
	 * enabled lease/purchase pricing rows.
	 */
	public function render_pricing_box() {
		global $product;

		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return;
		}

		$rows = get_post_meta( $product->get_id(), WCLP_Admin_Product::META_KEY, true );

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return;
		}

		$enabled_rows = array_values(
			array_filter(
				$rows,
				function ( $row ) {
					return is_array( $row ) && ! empty( $row['enabled'] ) && 'yes' === $row['enabled'];
				}
			)
		);

		if ( empty( $enabled_rows ) ) {
			return;
		}
		?>
		<div class="wclp-pricing-box">
			<?php
			foreach ( $enabled_rows as $index => $row ) {
				$this->render_option( $product->get_id(), $index, $row );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Renders a single selectable pricing option.
	 *
	 * @param int   $product_id Product ID (used to build a unique input id).
	 * @param int   $index      Position of this row among the enabled rows.
	 * @param array $row        Pricing row data.
	 */
	private function render_option( $product_id, $index, $row ) {
		$type           = isset( $row['type'] ) && 'rent' === $row['type'] ? 'rent' : 'purchase';
		$regular_price  = isset( $row['regular_price'] ) ? $row['regular_price'] : '';
		$discount_price = isset( $row['discount_price'] ) ? $row['discount_price'] : '';
		$has_discount   = '' !== $discount_price && (float) $discount_price !== (float) $regular_price;
		$price_suffix   = 'rent' === $type ? '/' . esc_html__( 'month', 'woocommerce-lease-purchase-pricing' ) : '';
		$input_id       = 'wclp_option_' . absint( $product_id ) . '_' . absint( $index );

		$months_label = '';

		if ( 'rent' === $type && ! empty( $row['months'] ) ) {
			$months = absint( $row['months'] );
			/* translators: %s: number of months */
			$months_label = sprintf( _n( '%s Month', '%s Months', $months, 'woocommerce-lease-purchase-pricing' ), number_format_i18n( $months ) );
		}
		?>
		<div class="wclp-pricing-option">
			<input
				type="radio"
				id="<?php echo esc_attr( $input_id ); ?>"
				name="wclp_pricing_option"
				value="<?php echo esc_attr( $index ); ?>"
				<?php checked( 0, $index ); ?>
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
			</label>
		</div>
		<?php
	}
}
