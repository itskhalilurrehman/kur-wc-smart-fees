<?php
/**
 * Plugin Name:       KUR WooCommerce Smart Checkout Fees & Audit Logger
 * Plugin URI:        https://khalilurrehman.com/
 * Description:       Adds conditional WooCommerce checkout fees, live AJAX fee recalculation, and a custom SQL audit table using WPCS best practices.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * WC requires at least: 7.5
 * Author:            Khalil Ur Rehman
 * Author URI:        https://khalilurrehman.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kur-wc-smart-fees
 *
 * @package KUR_WC_Smart_Fees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KUR_WCSF_VERSION', '1.1.0' );
define( 'KUR_WCSF_DIR', plugin_dir_path( __FILE__ ) );
define( 'KUR_WCSF_URL', plugin_dir_url( __FILE__ ) );

require_once KUR_WCSF_DIR . 'includes/class-kur-wcsf-db.php';
require_once KUR_WCSF_DIR . 'includes/class-kur-wcsf-checkout.php';
require_once KUR_WCSF_DIR . 'includes/class-kur-wcsf-admin.php';
require_once KUR_WCSF_DIR . 'includes/class-kur-wcsf-blocks.php';

/**
 * Declare support for HPOS order storage and the Cart and Checkout blocks.
 *
 * @return void
 */
function kur_wcsf_declare_compatibility() {
	if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		return;
	}

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
}
add_action( 'before_woocommerce_init', 'kur_wcsf_declare_compatibility' );

/**
 * Initialize plugin only when WooCommerce is active.
 *
 * @return void
 */
function kur_wcsf_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	new KUR_WCSF_Checkout();
	new KUR_WCSF_Admin();
	new KUR_WCSF_Blocks();
}
add_action( 'plugins_loaded', 'kur_wcsf_init' );

/**
 * Create custom database audit table on plugin activation.
 *
 * @return void
 */
function kur_wcsf_activate() {
	KUR_WCSF_DB::create_table();
}
register_activation_hook( __FILE__, 'kur_wcsf_activate' );
