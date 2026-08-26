<?php
/**
 * Registers the [wclp_price_box] shortcode: a Bravilor-style price box
 * (Huurprijs / Koopprijs, month pills, bullet points, "Direct bestellen" +
 * "Offerte aanvragen") for the current product.
 *
 * Reuses the same pricing rows already stored by the Lease Pricing product
 * tab (WCLP_Admin_Product::META_KEY), so it stays in sync with the admin UI
 * automatically. "Direct bestellen" posts add-to-cart + wclp_pricing_option,
 * the same field WCLP_Cart already reads, so the correct price is applied
 * at checkout with no extra wiring.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Price_Box_Shortcode.
 */
class WCLP_Price_Box_Shortcode {

	/**
	 * Shortcode tag.
	 *
	 * @var string
	 */
	const TAG = 'wclp_price_box';

	/**
	 * Counter used to give each rendered box a unique DOM id, so multiple
	 * instances on the same page (or the same product rendered twice) don't
	 * collide.
	 *
	 * @var int
	 */
	private $instance = 0;

	/**
	 * Whether the shared <style> block has already been printed on this page.
	 *
	 * @var bool
	 */
	private $styles_printed = false;

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Renders the shortcode.
	 *
	 * @param array|string $atts Shortcode attributes. Supports 'popup_id': the
	 *                           ID of an Elementor Pro Popup-type template to
	 *                           open when "Offerte aanvragen" is clicked, e.g.
	 *                           [wclp_price_box popup_id="2278"]. Omit to fall
	 *                           back to a plain mailto: link.
	 *
	 * @return string
	 */
	public function render( $atts = array() ) {
		global $product;

		$atts = shortcode_atts( array( 'popup_id' => 0 ), $atts, self::TAG );

		// Elementor's Theme Builder widgets don't always leave $product set
		// by the time a Shortcode/Text Editor widget runs, even on a single
		// product page. Fall back to the current post ID in that case.
		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( get_the_ID() );
		}

		if ( ! $product instanceof WC_Product ) {
			return '<!-- wclp_price_box: no product found (not on a product page / $product not set) -->';
		}

		$rent_options = $this->get_enabled_rows( $product );

		if ( empty( $rent_options ) ) {
			return '<!-- wclp_price_box: product #' . $product->get_id() . ' has no enabled Lease Pricing rows -->';
		}

		return $this->render_box( $product, $rent_options, absint( $atts['popup_id'] ) );
	}

	/**
	 * Returns this product's enabled Lease Pricing rows, keyed by their
	 * original position in product meta (kept in sync with WCLP_Cart's
	 * pricing-row lookup, which indexes against the same, unfiltered meta).
	 *
	 * @param WC_Product $product Product object.
	 *
	 * @return array
	 */
	private function get_enabled_rows( WC_Product $product ) {
		$rows = get_post_meta( $product->get_id(), WCLP_Admin_Product::META_KEY, true );
		$rows = is_array( $rows ) ? $rows : array();

		return array_filter(
			$rows,
			function ( $row ) {
				return is_array( $row ) && ! empty( $row['enabled'] ) && 'yes' === $row['enabled'];
			}
		);
	}

	/**
	 * Builds the box markup for a product and its enabled rent rows.
	 *
	 * @param WC_Product $product      Product object.
	 * @param array      $rent_options Enabled Lease Pricing rows, keyed by original index.
	 * @param int        $popup_id     Elementor popup template ID, or 0 for none.
	 *
	 * @return string
	 */
	private function render_box( WC_Product $product, array $rent_options, $popup_id ) {
		$product_id = $product->get_id();

		// Purchase price: the product's own live WooCommerce price.
		$buy_regular = $product->get_regular_price();
		$buy_price   = $product->is_on_sale() ? $product->get_sale_price() : $buy_regular;

		$first_key   = array_key_first( $rent_options );
		$first       = $rent_options[ $first_key ];
		$quote_email = get_option( 'admin_email' );

		// Rent pills are always shown (so customers can see what's on
		// offer), but only actually selectable when the "Enable Rent
		// option" toggle is checked for this product. Otherwise "Koop"
		// (Purchase) is the only selectable, and default, choice.
		$rent_enabled  = WCLP_Admin_Product::is_rent_enabled( $product_id );
		$default_value = $rent_enabled ? $first_key : 'purchase';

		$this->instance++;
		$box_id = 'wclp-pb-' . $product_id . '-' . $this->instance;

		ob_start();
		?>
		<div id="<?php echo esc_attr( $box_id ); ?>" class="wclp-pb">
			<h2 class="wclp-pb-title"><?php echo esc_html( $product->get_name() ); ?></h2>

			<div class="wclp-pb-prices">
				<div class="wclp-pb-price-col">
					<?php if ( '' !== $first['discount_price'] && (float) $first['discount_price'] < (float) $first['regular_price'] ) : ?>
						<span class="wclp-pb-badge"><?php esc_html_e( 'ACTIE', 'woocommerce-lease-purchase-pricing' ); ?></span>
					<?php endif; ?>
					<span class="wclp-pb-label"><?php esc_html_e( 'Huurprijs:', 'woocommerce-lease-purchase-pricing' ); ?></span>
					<div>
						<span class="wclp-pb-was" data-role="rent-was"><?php echo wp_kses_post( wc_price( $first['regular_price'] ) ); ?></span>
						<span class="wclp-pb-now" data-role="rent-now"><?php echo wp_kses_post( wc_price( $first['discount_price'] ) ); ?> <?php esc_html_e( 'p.m.', 'woocommerce-lease-purchase-pricing' ); ?></span>
					</div>
				</div>
				<div class="wclp-pb-divider"></div>
				<div class="wclp-pb-price-col">
					<span class="wclp-pb-label"><?php esc_html_e( 'Koopprijs:', 'woocommerce-lease-purchase-pricing' ); ?></span>
					<div>
						<?php if ( $buy_price !== $buy_regular ) : ?>
							<span class="wclp-pb-was"><?php echo wp_kses_post( wc_price( $buy_regular ) ); ?></span>
						<?php endif; ?>
						<span class="wclp-pb-now"><?php echo wp_kses_post( wc_price( $buy_price ) ); ?></span>
					</div>
				</div>
			</div>

			<p class="wclp-pb-heading"><?php esc_html_e( 'Mogelijke looptijden in maanden', 'woocommerce-lease-purchase-pricing' ); ?></p>

			<div class="wclp-pb-pills">
				<?php foreach ( $rent_options as $index => $row ) : ?>
					<button
						type="button"
						class="wclp-pb-pill<?php echo ( $rent_enabled && $index === $first_key ) ? ' is-selected' : ''; ?><?php echo ! $rent_enabled ? ' is-disabled' : ''; ?>"
						data-value="<?php echo esc_attr( $index ); ?>"
						data-was="<?php echo esc_attr( wc_price( $row['regular_price'] ) ); ?>"
						data-now="<?php echo esc_attr( wc_price( $row['discount_price'] ) ); ?>"
						<?php disabled( ! $rent_enabled ); ?>
					><?php echo esc_html( absint( $row['months'] ) ); ?> <?php esc_html_e( 'mnd', 'woocommerce-lease-purchase-pricing' ); ?></button>
				<?php endforeach; ?>
				<button type="button" class="wclp-pb-pill<?php echo ! $rent_enabled ? ' is-selected' : ''; ?>" data-value="purchase"><?php esc_html_e( 'Koop', 'woocommerce-lease-purchase-pricing' ); ?></button>
			</div>

			<?php if ( ! $rent_enabled ) : ?>
				<p class="wclp-pb-rent-unavailable"><?php esc_html_e( 'Renting is currently not available for this product — purchase only.', 'woocommerce-lease-purchase-pricing' ); ?></p>
			<?php endif; ?>

			<ul class="wclp-pb-bullets">
				<?php foreach ( WCLP_Admin_Product::get_bullet_points() as $bullet ) : ?>
					<li><?php echo esc_html( $bullet ); ?></li>
				<?php endforeach; ?>
			</ul>

			<form class="wclp-pb-actions" action="" method="post">
				<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product_id ); ?>" />
				<input type="hidden" name="wclp_pricing_option" value="<?php echo esc_attr( $default_value ); ?>" />
				<a
					class="wclp-pb-btn wclp-pb-btn-quote"
					href="mailto:<?php echo esc_attr( $quote_email ); ?>?subject=<?php echo rawurlencode( sprintf( 'Offerte aanvraag: %s', $product->get_name() ) ); ?>"
					<?php if ( $popup_id ) : ?>
						data-wclp-popup-id="<?php echo esc_attr( $popup_id ); ?>"
					<?php endif; ?>
				><?php esc_html_e( 'Offerte aanvragen', 'woocommerce-lease-purchase-pricing' ); ?> &rsaquo;</a>
				<button type="submit" class="wclp-pb-btn wclp-pb-btn-order">
					<?php esc_html_e( 'Direct bestellen', 'woocommerce-lease-purchase-pricing' ); ?> &#128722;
				</button>
			</form>
		</div>

		<?php $this->print_styles(); ?>

		<script>
		( function () {
			var box = document.getElementById( '<?php echo esc_js( $box_id ); ?>' );
			if ( ! box ) {
				return;
			}
			var pills    = box.querySelectorAll( '.wclp-pb-pill' );
			var hidden   = box.querySelector( 'input[name="wclp_pricing_option"]' );
			var rentWas  = box.querySelector( '[data-role="rent-was"]' );
			var rentNow  = box.querySelector( '[data-role="rent-now"]' );
			var quoteBtn = box.querySelector( '.wclp-pb-btn-quote' );

			pills.forEach( function ( pill ) {
				pill.addEventListener( 'click', function () {
					pills.forEach( function ( p ) { p.classList.remove( 'is-selected' ); } );
					pill.classList.add( 'is-selected' );
					hidden.value = pill.getAttribute( 'data-value' );

					if ( 'purchase' !== pill.getAttribute( 'data-value' ) ) {
						rentWas.innerHTML = pill.getAttribute( 'data-was' );
						rentNow.innerHTML = pill.getAttribute( 'data-now' ) + ' ' + '<?php echo esc_js( __( 'p.m.', 'woocommerce-lease-purchase-pricing' ) ); ?>';
					}
				} );
			} );

			if ( quoteBtn ) {
				quoteBtn.addEventListener( 'click', function ( event ) {
					var popupId = quoteBtn.getAttribute( 'data-wclp-popup-id' );

					if ( popupId && window.elementorProFrontend && elementorProFrontend.modules && elementorProFrontend.modules.popup ) {
						event.preventDefault();
						elementorProFrontend.modules.popup.showPopup( { id: parseInt( popupId, 10 ) } );
					}
					// Elementor Pro's popup module isn't loaded (e.g. Elementor Pro
					// inactive) — fall through to the mailto: link instead.
				} );
			}
		}() );
		</script>
		<?php
		return ob_get_clean();
	}

	/**
	 * Prints the shared <style> block once per page, regardless of how many
	 * boxes are rendered on it.
	 */
	private function print_styles() {
		if ( $this->styles_printed ) {
			return;
		}

		$this->styles_printed = true;
		?>
		<style>
			.wclp-pb { max-width: 620px; padding: 24px; background: #fffdf5; border-radius: 8px; font-family: inherit; }
			.wclp-pb-title { margin: 0 0 20px; font-size: 30px; }
			.wclp-pb-prices { display: flex; align-items: center; gap: 16px; margin-bottom: 20px; }
			.wclp-pb-divider { width: 1px; align-self: stretch; background: #d8d5c8; }
			.wclp-pb-badge { display: inline-block; background: #f7d417; font-size: 11px; font-weight: 700; padding: 2px 6px; border-radius: 3px; margin-right: 6px; }
			.wclp-pb-label { font-weight: 600; }
			.wclp-pb-was { text-decoration: line-through; color: #9a9a9a; margin-right: 8px; }
			.wclp-pb-now { font-weight: 700; font-size: 18px; }
			.wclp-pb-heading { font-weight: 700; margin: 0 0 10px; }
			.wclp-pb-pills { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
			.wclp-pb-pill { padding: 14px 18px; border: 1px solid #d8d5c8; border-radius: 6px; background: #fff; cursor: pointer; font-size: 14px; }
			.wclp-pb-pill.is-selected { background: #f2f0e6; border-color: #b8b4a0; }
			.wclp-pb-pill.is-disabled { opacity: 0.5; cursor: not-allowed; }
			.wclp-pb-rent-unavailable { margin: -10px 0 20px; font-size: 13px; font-style: italic; color: #7a7666; }
			.wclp-pb-bullets { list-style: none; margin: 0 0 24px; padding: 0; }
			.wclp-pb-bullets li { position: relative; padding-left: 26px; margin-bottom: 8px; }
			.wclp-pb-bullets li::before { content: "\2714"; position: absolute; left: 0; color: #4c7a2f; font-weight: 700; }
			.wclp-pb-actions { display: flex; gap: 12px; }
			.wclp-pb-btn { flex: 1; text-align: center; padding: 14px 18px; border-radius: 6px; border: none; font-weight: 700; font-size: 15px; cursor: pointer; text-decoration: none; }
			.wclp-pb-btn-quote { background: #6f9c3f; color: #fff; }
			.wclp-pb-btn-order { background: #ececec; color: #2b2b2b; }
		</style>
		<?php
	}
}
