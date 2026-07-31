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
	 * Renders the panel markup for the "Lease Pricing" tab.
	 */
	public function render_panel() {
		global $post;

		$rows = get_post_meta( $post->ID, self::META_KEY, true );

		if ( ! is_array( $rows ) ) {
			$rows = array();
		}
		?>
		<div id="lease_pricing_data" class="panel woocommerce_options_panel">
			<div class="options_group wclp-lease-pricing-group">
				<table class="widefat wclp-lease-pricing-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Pricing Type', 'woocommerce-lease-purchase-pricing' ); ?></th>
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
	 * @param int|string $index Row index (numeric, or `__INDEX__` placeholder).
	 * @param array      $row   Row data.
	 */
	private function render_row( $index, $row = array() ) {
		$row = wp_parse_args(
			$row,
			array(
				'type'           => 'purchase',
				'months'         => '',
				'regular_price'  => '',
				'discount_price' => '',
				'description'    => '',
				'enabled'        => 'yes',
			)
		);

		$is_rent      = 'rent' === $row['type'];
		$months_class = $is_rent ? '' : 'wclp-hidden';
		$name_prefix  = 'wclp_lease_pricing[' . esc_attr( $index ) . ']';
		?>
		<tr class="wclp-pricing-row">
			<td class="wclp-col-type">
				<select class="wclp-pricing-type" name="<?php echo esc_attr( $name_prefix ); ?>[type]">
					<option value="purchase" <?php selected( $row['type'], 'purchase' ); ?>>
						<?php esc_html_e( 'Purchase', 'woocommerce-lease-purchase-pricing' ); ?>
					</option>
					<option value="rent" <?php selected( $row['type'], 'rent' ); ?>>
						<?php esc_html_e( 'Rent', 'woocommerce-lease-purchase-pricing' ); ?>
					</option>
				</select>
			</td>
			<td class="wclp-col-months <?php echo esc_attr( $months_class ); ?>">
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
			return;
		}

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
	 * Sanitizes a single posted pricing row.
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

		$type = isset( $posted_row['type'] ) ? sanitize_text_field( $posted_row['type'] ) : 'purchase';

		if ( ! in_array( $type, array( 'purchase', 'rent' ), true ) ) {
			$type = 'purchase';
		}

		$discount_price = isset( $posted_row['discount_price'] ) ? wc_format_decimal( sanitize_text_field( $posted_row['discount_price'] ) ) : '';
		$description    = isset( $posted_row['description'] ) ? sanitize_text_field( $posted_row['description'] ) : '';
		$enabled        = ! empty( $posted_row['enabled'] ) ? 'yes' : 'no';

		$row = array( 'type' => $type );

		if ( 'rent' === $type ) {
			$row['months'] = isset( $posted_row['months'] ) ? (string) absint( $posted_row['months'] ) : '0';
		}

		$row['regular_price']  = $regular_price;
		$row['discount_price'] = $discount_price;
		$row['description']    = $description;
		$row['enabled']        = $enabled;

		return $row;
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
