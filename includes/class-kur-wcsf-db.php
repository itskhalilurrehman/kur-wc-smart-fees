<?php
/**
 * Custom Database Table & Safe Prepared Query Handler.
 *
 * @package KUR_WC_Smart_Fees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_WCSF_DB
 */
class KUR_WCSF_DB {

	/**
	 * Return full table name with WordPress prefix.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'kur_wcsf_fee_logs';
	}

	/**
	 * Create custom audit table via dbDelta.
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			fee_label varchar(190) NOT NULL,
			fee_amount decimal(10,2) NOT NULL DEFAULT '0.00',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY order_id (order_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Insert a new fee log entry safely.
	 *
	 * @param int    $order_id   WooCommerce order ID.
	 * @param string $fee_label  Applied fee title.
	 * @param float  $fee_amount Applied fee amount.
	 * @return int|false
	 */
	public static function insert_log( $order_id, $fee_label, $fee_amount ) {
		global $wpdb;

		$table_name = self::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin audit table.
		return $wpdb->insert(
			$table_name,
			array(
				'order_id'   => absint( $order_id ),
				'fee_label'  => sanitize_text_field( $fee_label ),
				'fee_amount' => floatval( $fee_amount ),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%f', '%s' )
		);
	}

	/**
	 * Delete the log entries of one order.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return int|false
	 */
	public static function delete_order_logs( $order_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin audit table.
		return $wpdb->delete(
			self::get_table_name(),
			array( 'order_id' => absint( $order_id ) ),
			array( '%d' )
		);
	}

	/**
	 * Retrieve recent fee logs using $wpdb->prepare().
	 *
	 * @param int $limit Number of rows to fetch.
	 * @return array
	 */
	public static function get_recent_logs( $limit = 20 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$safe_limit = max( 1, min( 100, absint( $limit ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin audit view.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from internal helper.
				"SELECT id, order_id, fee_label, fee_amount, created_at FROM {$table_name} ORDER BY id DESC LIMIT %d",
				$safe_limit
			)
		);

		return is_array( $results ) ? $results : array();
	}
}
