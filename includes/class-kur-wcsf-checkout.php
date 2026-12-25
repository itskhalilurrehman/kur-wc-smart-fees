<?php
/**
 * WooCommerce Checkout Fee Calculation, AJAX Handler & Order Hook.
 *
 * @package KUR_WC_Smart_Fees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_WCSF_Checkout
 */
class KUR_WCSF_Checkout {

	/**
	 * Session key for priority handling selection.
	 *
	 * @var string
	 */
	const SESSION_KEY = 'kur_wcsf_priority_handling';

	/**
	 * Cart fee ID for the small-order fee.
	 *
	 * @var string
	 */
	const SMALL_ORDER_FEE_ID = 'kur_wcsf_small_order';

	/**
	 * Cart fee ID for the priority dispatch fee.
	 *
	 * @var string
	 */
	const PRIORITY_FEE_ID = 'kur_wcsf_priority';

	/**
	 * Order item meta key that marks fees added by this plugin.
	 *
	 * @var string
	 */
	const FEE_META_KEY = '_kur_wcsf_fee';

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Fires for the classic checkout only, so the block checkout does not load this script.
		add_action( 'woocommerce_before_checkout_form', array( $this, 'enqueue_checkout_assets' ) );
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'render_priority_checkbox' ) );
		add_action( 'wp_ajax_kur_wcsf_toggle_priority', array( $this, 'ajax_toggle_priority' ) );
		add_action( 'wp_ajax_nopriv_kur_wcsf_toggle_priority', array( $this, 'ajax_toggle_priority' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply_conditional_fees' ) );
		add_action( 'woocommerce_checkout_create_order_fee_item', array( $this, 'mark_order_fee' ), 10, 2 );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'log_order_fees' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'log_order_fees' ) );
		add_action( 'woocommerce_cart_emptied', array( $this, 'reset_priority' ) );
	}

	/**
	 * Enqueue checkout JavaScript when the classic checkout form is shown.
	 *
	 * @return void
	 */
	public function enqueue_checkout_assets() {
		wp_enqueue_script(
			'kur-wcsf-checkout',
			KUR_WCSF_URL . 'assets/js/checkout-fees.js',
			array( 'jquery', 'wc-checkout' ),
			KUR_WCSF_VERSION,
			true
		);

		wp_localize_script(
			'kur-wcsf-checkout',
			'kurWcsfParams',
			array(
				'ajaxUrl' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'   => wp_create_nonce( 'kur_wcsf_ajax_nonce' ),
				'error'   => __( 'Sorry, that option could not be updated. Please refresh the page and try again.', 'kur-wc-smart-fees' ),
			)
		);
	}

	/**
	 * Render optional Priority Handling toggle inside the checkout order summary.
	 *
	 * @return void
	 */
	public function render_priority_checkbox() {
		$priority = self::get_priority_settings();

		if ( ! $priority['enabled'] || ! WC()->session ) {
			return;
		}

		$checked     = self::is_priority_selected();
		$fee_amount  = $priority['fee'];
		$label_title = $priority['label'];
		?>
		<tr class="kur-wcsf-priority-row">
			<th><?php echo esc_html__( 'Fulfillment Speed', 'kur-wc-smart-fees' ); ?></th>
			<td>
				<label for="kur_wcsf_priority_toggle">
					<input
						type="checkbox"
						id="kur_wcsf_priority_toggle"
						name="kur_wcsf_priority_toggle"
						value="1"
						<?php checked( true, $checked ); ?>
					/>
					<?php
					echo esc_html( $label_title ) . ' (+' . wp_kses_post( wc_price( $fee_amount ) ) . ')';
					?>
				</label>
			</td>
		</tr>
		<?php
	}

	/**
	 * Handle AJAX toggle with strict nonce verification.
	 *
	 * @return void
	 */
	public function ajax_toggle_priority() {
		check_ajax_referer( 'kur_wcsf_ajax_nonce', 'nonce' );

		if ( ! WC()->session ) {
			wp_send_json_error( array( 'message' => __( 'Session unavailable.', 'kur-wc-smart-fees' ) ), 400 );
		}

		$is_checked = isset( $_POST['checked'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['checked'] ) );
		WC()->session->set( self::SESSION_KEY, $is_checked );

		wp_send_json_success(
			array(
				'active' => $is_checked,
			)
		);
	}

	/**
	 * Apply conditional checkout fees to the WooCommerce cart.
	 *
	 * @param WC_Cart $cart Active WooCommerce cart instance.
	 * @return void
	 */
	public function apply_conditional_fees( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( ! $cart instanceof WC_Cart || $cart->is_empty() ) {
			return;
		}

		$options = get_option( KUR_WCSF_Admin::OPTION_KEY, array() );

		// 1. Small-order handling fee if subtotal is below threshold.
		$min_threshold = isset( $options['small_order_threshold'] ) ? floatval( $options['small_order_threshold'] ) : 50.00;
		$small_fee     = isset( $options['small_order_fee'] ) ? floatval( $options['small_order_fee'] ) : 5.00;
		$subtotal      = $this->get_items_total( $cart );

		if ( $min_threshold > 0 && $small_fee > 0 && $subtotal < $min_threshold ) {
			$cart->fees_api()->add_fee(
				array(
					'id'      => self::SMALL_ORDER_FEE_ID,
					'name'    => __( 'Small Order Handling Fee', 'kur-wc-smart-fees' ),
					'amount'  => $small_fee,
					'taxable' => true,
				)
			);
		}

		// 2. Priority dispatch fee if selected in session.
		$priority = self::get_priority_settings();

		if ( $priority['enabled'] && $priority['fee'] > 0 && self::is_priority_selected() ) {
			$cart->fees_api()->add_fee(
				array(
					'id'      => self::PRIORITY_FEE_ID,
					'name'    => sanitize_text_field( $priority['label'] ),
					'amount'  => $priority['fee'],
					'taxable' => true,
				)
			);
		}
	}

	/**
	 * Get the item total that is compared with the small-order threshold.
	 *
	 * Uses the total after coupons, including tax when the store shows cart
	 * prices with tax, so the rule matches what the shopper sees.
	 *
	 * @param WC_Cart $cart Active WooCommerce cart instance.
	 * @return float
	 */
	private function get_items_total( $cart ) {
		$total = floatval( $cart->get_cart_contents_total() );

		if ( $cart->display_prices_including_tax() ) {
			$total += floatval( $cart->get_cart_contents_tax() );
		}

		$total = round( $total, wc_get_price_decimals() );

		/**
		 * Filter the item total compared with the small-order threshold.
		 *
		 * @param float   $total Item total.
		 * @param WC_Cart $cart  Active cart.
		 */
		return floatval( apply_filters( 'kur_wcsf_small_order_total', $total, $cart ) );
	}

	/**
	 * Get the priority dispatch settings with defaults applied.
	 *
	 * @return array{enabled: bool, label: string, fee: float}
	 */
	public static function get_priority_settings() {
		$options = get_option( KUR_WCSF_Admin::OPTION_KEY, array() );

		return array(
			'enabled' => ! isset( $options['enable_priority'] ) || 1 === absint( $options['enable_priority'] ),
			'label'   => ! empty( $options['priority_label'] ) ? $options['priority_label'] : __( 'Priority Same-Day Dispatch', 'kur-wc-smart-fees' ),
			'fee'     => isset( $options['priority_fee'] ) ? floatval( $options['priority_fee'] ) : 15.00,
		);
	}

	/**
	 * Whether the shopper has selected priority dispatch.
	 *
	 * @return bool
	 */
	public static function is_priority_selected() {
		return WC()->session && (bool) WC()->session->get( self::SESSION_KEY, false );
	}

	/**
	 * Clear the priority selection once the cart is emptied.
	 *
	 * WooCommerce empties the cart after a successful payment, so the choice
	 * survives a declined card or a cancelled off-site payment.
	 *
	 * @return void
	 */
	public function reset_priority() {
		if ( WC()->session ) {
			WC()->session->set( self::SESSION_KEY, false );
		}
	}

	/**
	 * Mark order fee items that this plugin added.
	 *
	 * @param WC_Order_Item_Fee $item    Order fee item.
	 * @param string            $fee_key Cart fee ID.
	 * @return void
	 */
	public function mark_order_fee( $item, $fee_key ) {
		if ( in_array( $fee_key, array( self::SMALL_ORDER_FEE_ID, self::PRIORITY_FEE_ID ), true ) ) {
			$item->add_meta_data( self::FEE_META_KEY, $fee_key, true );
		}
	}

	/**
	 * Record this plugin's fees in the audit table when an order is placed.
	 *
	 * A payment retry can reuse the same order, so earlier rows for the order
	 * are replaced instead of logged again.
	 *
	 * @param WC_Order $order Newly created order object.
	 * @return void
	 */
	public function log_order_fees( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		KUR_WCSF_DB::delete_order_logs( $order->get_id() );

		foreach ( $order->get_fees() as $fee ) {
			if ( ! $fee->get_meta( self::FEE_META_KEY ) ) {
				continue;
			}

			KUR_WCSF_DB::insert_log(
				$order->get_id(),
				$fee->get_name(),
				$fee->get_total()
			);
		}
	}
}
