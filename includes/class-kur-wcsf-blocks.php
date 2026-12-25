<?php
/**
 * Checkout Block Integration.
 *
 * @package KUR_WC_Smart_Fees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_WCSF_Blocks
 */
class KUR_WCSF_Blocks {

	/**
	 * Store API extension namespace.
	 *
	 * @var string
	 */
	const EXTENSION_NAMESPACE = 'kur-wc-smart-fees';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'extend_store_api' ) );
		add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue_block_script' ) );
	}

	/**
	 * Expose the priority option to the block and handle its changes.
	 *
	 * @return void
	 */
	public function extend_store_api() {
		if (
			! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ||
			! function_exists( 'woocommerce_store_api_register_update_callback' )
		) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => self::EXTENSION_NAMESPACE,
				'data_callback'   => array( $this, 'get_cart_data' ),
				'schema_callback' => array( $this, 'get_cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);

		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => self::EXTENSION_NAMESPACE,
				'callback'  => array( $this, 'update_priority' ),
			)
		);
	}

	/**
	 * Cart data used by the checkout block script.
	 *
	 * @return array
	 */
	public function get_cart_data() {
		return array( 'priority' => KUR_WCSF_Checkout::is_priority_selected() );
	}

	/**
	 * Schema for the cart data.
	 *
	 * @return array
	 */
	public function get_cart_schema() {
		return array(
			'priority' => array(
				'description' => __( 'Whether priority dispatch is selected.', 'kur-wc-smart-fees' ),
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/**
	 * Save the shopper's choice. The Store API then recalculates the cart.
	 *
	 * @param array $data Data sent by the checkout block script.
	 * @return void
	 */
	public function update_priority( $data ) {
		if ( WC()->session && isset( $data['priority'] ) ) {
			WC()->session->set( KUR_WCSF_Checkout::SESSION_KEY, true === $data['priority'] );
		}
	}

	/**
	 * Enqueue the checkout block script.
	 *
	 * @return void
	 */
	public function enqueue_block_script() {
		$priority = KUR_WCSF_Checkout::get_priority_settings();

		if ( ! $priority['enabled'] || is_admin() ) {
			return;
		}

		wp_enqueue_script(
			'kur-wcsf-checkout-block',
			KUR_WCSF_URL . 'assets/js/checkout-fees-block.js',
			array( 'wc-blocks-checkout', 'wp-element', 'wp-plugins' ),
			KUR_WCSF_VERSION,
			true
		);

		$price = html_entity_decode( wp_strip_all_tags( wc_price( $priority['fee'] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		wp_localize_script(
			'kur-wcsf-checkout-block',
			'kurWcsfBlockParams',
			array(
				'namespace' => self::EXTENSION_NAMESPACE,
				'heading'   => __( 'Fulfillment Speed', 'kur-wc-smart-fees' ),
				'label'     => $priority['label'] . ' (+' . $price . ')',
				'error'     => __( 'Sorry, that option could not be updated. Please refresh the page and try again.', 'kur-wc-smart-fees' ),
			)
		);
	}
}
