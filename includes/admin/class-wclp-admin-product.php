<?php
/**
 * Adds the "Lease Pricing" Product Data tab for simple products.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Admin_Product.
 */
class WCLP_Admin_Product {

	/**
	 * Post meta key used to store all pricing rows as a single serialized array.
	 *
	 * @var string
	 */
	const META_KEY = '_wc_lease_pricing';

	/**
	 * Post meta key for the "show standard bullet points" toggle.
	 *
	 * @var string
	 */
	const BULLET_POINTS_META_KEY = '_wclp_show_bullet_points';

	/**
	 * Post meta key for the "enable rent option" toggle. Unchecked by
	 * default: Rent pricing rows still display and are clickable on the
	 * product page either way (no disabled/visual state there), but a Rent
	 * selection is only actually honored at checkout — see
	 * WCLP_Cart::get_pricing_row() — once an admin explicitly checks this.
	 *
	 * @var string
	 */
	const RENT_ENABLED_META_KEY = '_wclp_enable_rent';

	/**
	 * Hooks everything up.
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Registers the "Lease Pricing" tab. Hidden automatically for non-simple
	 * product types via the show_if_simple class (WooCommerce core JS).
	 *
	 * @param array $tabs Existing product data tabs.
	 *
	 * @return array
	 */
	public function add_product_data_tab( $tabs ) {
		$tabs['lease_pricing'] = array(
			'label'    => __( 'Lease Pricing', 'woocommerce-lease-purchase-pricing' ),
			'target'   => 'lease_pricing_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 25,
		);

		return $tabs;
	}

	/**
	 * The fixed "standard bullet points" copy. Shared, single source of
	 * truth for both the admin preview (render_panel()) and the frontend
	 * display (WCLP_Frontend::render_bullet_points()), so the two can never
	 * drift out of sync.
	 *
	 * @return string[]
	 */
	public static function get_bullet_points() {
		return array(
			__( 'Premium Swiss-quality coffee machine for the workplace', 'woocommerce-lease-purchase-pricing' ),
			__( 'Full-service lease contract managed by our official service partner', 'woocommerce-lease-purchase-pricing' ),
			__( 'Includes a complimentary tasting package of our signature Medium Roast and Dark Roast coffee blends', 'woocommerce-lease-purchase-pricing' ),
			__( 'Customized ingredient plans (coffee beans, milk, sugar, etc.) available with your quotation', 'woocommerce-lease-purchase-pricing' ),
			__( 'All prices are exclusive of VAT', 'woocommerce-lease-purchase-pricing' ),
		);
	}

	/**
	 * Whether renting is enabled for a product. Off by default — Rent
	 * pricing rows still display and are clickable on the product page
	 * either way, but a Rent selection is only actually honored at
	 * checkout once this is checked; see WCLP_Cart::get_pricing_row().
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return bool
	 */
	public static function is_rent_enabled( $product_id ) {
		return 'yes' === get_post_meta( $product_id, self::RENT_ENABLED_META_KEY, true );
	}

	/**
	 * Renders the panel markup for the "Lease Pricing" tab.
	 */
	public function render_panel() {
		global $post;

		$rows = get_post_meta( $post->ID, self::META_KEY, true );

		if ( ! is_array( $rows ) ) {
			$rows = array();
		}

		$show_bullet_points = get_post_meta( $post->ID, self::BULLET_POINTS_META_KEY, true );
		$rent_enabled       = self::is_rent_enabled( $post->ID );
		?>
		<div id="lease_pricing_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<div class="wclp-enable-rent-box<?php echo $rent_enabled ? ' is-checked' : ''; ?>">
					<p class="form-field wclp-enable-rent-field">
						<label for="wclp_enable_rent">
							<input
								type="checkbox"
								id="wclp_enable_rent"
								name="wclp_enable_rent"
								value="yes"
								<?php checked( $rent_enabled, true ); ?>
							/>
							<?php esc_html_e( 'Enable Rent option on the product page', 'woocommerce-lease-purchase-pricing' ); ?>
						</label>
						<span
							class="wclp-enable-rent-status"
							data-rentable-text="<?php esc_attr_e( 'Rentable', 'woocommerce-lease-purchase-pricing' ); ?>"
							data-purchase-only-text="<?php esc_attr_e( 'Purchase only', 'woocommerce-lease-purchase-pricing' ); ?>"
						>
							<?php echo $rent_enabled ? esc_html__( 'Rentable', 'woocommerce-lease-purchase-pricing' ) : esc_html__( 'Purchase only', 'woocommerce-lease-purchase-pricing' ); ?>
						</span>
					</p>
					<p class="description"><?php esc_html_e( 'Unchecked by default: the pricing rows below are still shown and clickable on the product page either way, but customers can only actually complete a purchase — a Rent selection is not honored at checkout until you check this.', 'woocommerce-lease-purchase-pricing' ); ?></p>
				</div>

				<p class="form-field wclp-show-bullet-points-field">
					<label for="wclp_show_bullet_points">
						<input
							type="checkbox"
							id="wclp_show_bullet_points"
							name="wclp_show_bullet_points"
							value="yes"
							<?php checked( $show_bullet_points, 'yes' ); ?>
						/>
						<?php esc_html_e( 'Show standard bullet points below pricing on the product page', 'woocommerce-lease-purchase-pricing' ); ?>
					</label>
				</p>
				<p class="description"><?php esc_html_e( 'This is the fixed text customers will see (shared across all products):', 'woocommerce-lease-purchase-pricing' ); ?></p>
				<ul class="wclp-bullet-points-preview">
					<?php foreach ( self::get_bullet_points() as $bullet ) : ?>
						<li><?php echo esc_html( $bullet ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<div class="options_group wclp-lease-pricing-group">
				<table class="widefat wclp-lease-pricing-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Months', 'woocommerce-lease-purchase-pricing' ); ?></th>
							<th><?php esc_html_e( 'Regular Price', 'woocommerce-lease-purchase-pricing' ); ?></th>
							<th><?php esc_html_e( 'Discount Price', 'woocommerce-lease-purchase-pricing' ); ?></th>
							<th><?php esc_html_e( 'Description', 'woocommerce-lease-purchase-pricing' ); ?></th>
							<th><?php esc_html_e( 'Enabled', 'woocommerce-lease-purchase-pricing' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody id="wclp-lease-pricing-rows">
						<?php
						if ( empty( $rows ) ) {
							$this->render_row( 0 );
						} else {
							foreach ( $rows as $index => $row ) {
								$this->render_row( $index, $row );
							}
						}
						?>
					</tbody>
				</table>

				<p>
					<button type="button" class="button button-secondary" id="wclp-add-pricing-row">
						<?php esc_html_e( '+ Add Pricing', 'woocommerce-lease-purchase-pricing' ); ?>
					</button>
				</p>
			</div>
		</div>

		<script type="text/html" id="wclp-row-template">
			<?php $this->render_row( '__INDEX__' ); ?>
		</script>
		<?php
	}

	/**
	 * Renders a single pricing row. Used both for existing saved rows and,
	 * with index `__INDEX__`, as the JS template for newly added rows.
	 *
	 * Every row created here is a Rent/lease term — there is no Purchase
	 * row type to pick anymore; Purchase is shown on the frontend using the
	 * product's own regular WooCommerce price (see WCLP_Frontend).
	 *
	 * @param int|string $index Row index (numeric, or `__INDEX__` placeholder).
	 * @param array      $row   Row data.
	 */
	private function render_row( $index, $row = array() ) {
		$row = wp_parse_args(
			$row,
			array(
				'months'         => '',
				'regular_price'  => '',
				'discount_price' => '',
				'description'    => '',
				'enabled'        => 'yes',
			)
		);

		$name_prefix = 'wclp_lease_pricing[' . esc_attr( $index ) . ']';
		?>
		<tr class="wclp-pricing-row">
			<td class="wclp-col-months">
				<input
					type="number"
					min="0"
					step="1"
					class="wclp-months"
					name="<?php echo esc_attr( $name_prefix ); ?>[months]"
					value="<?php echo esc_attr( $row['months'] ); ?>"
				/>
			</td>
			<td class="wclp-col-regular-price">
				<input
					type="text"
					inputmode="decimal"
					class="wc_input_price"
					name="<?php echo esc_attr( $name_prefix ); ?>[regular_price]"
					value="<?php echo esc_attr( $row['regular_price'] ); ?>"
				/>
			</td>
			<td class="wclp-col-discount-price">
				<input
					type="text"
					inputmode="decimal"
					class="wc_input_price"
					name="<?php echo esc_attr( $name_prefix ); ?>[discount_price]"
					value="<?php echo esc_attr( $row['discount_price'] ); ?>"
				/>
			</td>
			<td class="wclp-col-description">
				<input
					type="text"
					class="wclp-description"
					name="<?php echo esc_attr( $name_prefix ); ?>[description]"
					value="<?php echo esc_attr( $row['description'] ); ?>"
				/>
			</td>
			<td class="wclp-col-enabled">
				<input
					type="checkbox"
					name="<?php echo esc_attr( $name_prefix ); ?>[enabled]"
					value="yes"
					<?php checked( $row['enabled'], 'yes' ); ?>
				/>
			</td>
			<td class="wclp-col-remove">
				<button type="button" class="button wclp-remove-row">
					<?php esc_html_e( 'Remove', 'woocommerce-lease-purchase-pricing' ); ?>
				</button>
			</td>
		</tr>
		<?php
	}

	/**
	 * Sanitizes and saves the pricing rows into a single serialized meta field.
	 *
	 * WordPress automatically serializes array values passed to update_post_meta(),
	 * so no manual serialize()/unserialize() calls are needed.
	 *
	 * @param int $post_id Product ID being saved.
	 */
	public function save( $post_id ) {
		// Validate the nonce WooCommerce renders for the Product Data metabox.
		if ( ! isset( $_POST['woocommerce_meta_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		// The Lease Pricing tab only applies to simple products.
		$product_type = isset( $_POST['product-type'] ) ? sanitize_text_field( wp_unslash( $_POST['product-type'] ) ) : 'simple';

		if ( 'simple' !== $product_type ) {
			delete_post_meta( $post_id, self::META_KEY );
			delete_post_meta( $post_id, self::BULLET_POINTS_META_KEY );
			delete_post_meta( $post_id, self::RENT_ENABLED_META_KEY );
			return;
		}

		$this->save_bullet_points_toggle( $post_id );
		$this->save_rent_enabled_toggle( $post_id );
		$this->save_pricing_rows( $post_id );
	}

	/**
	 * Saves the "show standard bullet points" checkbox.
	 *
	 * @param int $post_id Product ID being saved.
	 */
	private function save_bullet_points_toggle( $post_id ) {
		$show = ! empty( $_POST['wclp_show_bullet_points'] ) ? 'yes' : 'no';

		update_post_meta( $post_id, self::BULLET_POINTS_META_KEY, $show );
	}

	/**
	 * Saves the "Enable Rent option" checkbox.
	 *
	 * @param int $post_id Product ID being saved.
	 */
	private function save_rent_enabled_toggle( $post_id ) {
		$enabled = ! empty( $_POST['wclp_enable_rent'] ) ? 'yes' : 'no';

		update_post_meta( $post_id, self::RENT_ENABLED_META_KEY, $enabled );
	}

	/**
	 * Sanitizes and saves the pricing rows into a single serialized meta field.
	 *
	 * WordPress automatically serializes array values passed to update_post_meta(),
	 * so no manual serialize()/unserialize() calls are needed.
	 *
	 * @param int $post_id Product ID being saved.
	 */
	private function save_pricing_rows( $post_id ) {
		if ( ! isset( $_POST['wclp_lease_pricing'] ) || ! is_array( $_POST['wclp_lease_pricing'] ) ) {
			delete_post_meta( $post_id, self::META_KEY );
			return;
		}

		$posted_rows = wp_unslash( $_POST['wclp_lease_pricing'] );
		$rows        = array();

		foreach ( $posted_rows as $posted_row ) {
			$row = $this->sanitize_row( $posted_row );

			// Ignore empty rows (no regular price entered).
			if ( null === $row ) {
				continue;
			}

			$rows[] = $row;
		}

		if ( empty( $rows ) ) {
			delete_post_meta( $post_id, self::META_KEY );
		} else {
			update_post_meta( $post_id, self::META_KEY, array_values( $rows ) );
		}
	}

	/**
	 * Sanitizes a single posted pricing row. Every row is stored as a Rent
	 * row — 'type' is no longer read from the form (there is no Pricing
	 * Type field), it's fixed to 'rent' so the rest of the plugin (cart,
	 * order meta, admin/account rent lists) keeps working unchanged.
	 *
	 * @param mixed $posted_row Raw row data from $_POST.
	 *
	 * @return array|null Sanitized row, or null if the row is empty/invalid.
	 */
	private function sanitize_row( $posted_row ) {
		if ( ! is_array( $posted_row ) ) {
			return null;
		}

		$regular_price = isset( $posted_row['regular_price'] ) ? wc_format_decimal( sanitize_text_field( $posted_row['regular_price'] ) ) : '';

		// A row without a regular price is considered empty and is ignored.
		if ( '' === $regular_price ) {
			return null;
		}

		return array(
			'type'           => 'rent',
			'months'         => isset( $posted_row['months'] ) ? (string) absint( $posted_row['months'] ) : '0',
			'regular_price'  => $regular_price,
			'discount_price' => isset( $posted_row['discount_price'] ) ? wc_format_decimal( sanitize_text_field( $posted_row['discount_price'] ) ) : '',
			'description'    => isset( $posted_row['description'] ) ? sanitize_text_field( $posted_row['description'] ) : '',
			'enabled'        => ! empty( $posted_row['enabled'] ) ? 'yes' : 'no',
		);
	}

	/**
	 * Enqueues admin assets only on the product edit screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		if ( 'product' !== get_post_type() ) {
			return;
		}

		wp_enqueue_style( 'wclp-admin', WCLP_PLUGIN_URL . 'assets/css/admin.css', array(), WCLP_VERSION );
		wp_enqueue_script( 'wclp-admin', WCLP_PLUGIN_URL . 'assets/js/admin.js', array(), WCLP_VERSION, true );
	}
}
