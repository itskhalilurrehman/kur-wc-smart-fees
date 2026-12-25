<?php
/**
 * Admin Settings & Fee Audit Log Viewer.
 *
 * @package KUR_WC_Smart_Fees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_WCSF_Admin
 */
class KUR_WCSF_Admin {

	/**
	 * Option name in wp_options.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'kur_wcsf_settings';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
	}

	/**
	 * Add submenu under WooCommerce.
	 *
	 * @return void
	 */
	public function register_submenu() {
		add_submenu_page(
			'woocommerce',
			__( 'Smart Checkout Fees', 'kur-wc-smart-fees' ),
			__( 'Smart Fees & Logs', 'kur-wc-smart-fees' ),
			'manage_woocommerce',
			'kur-wc-smart-fees',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Validate and store settings securely.
	 *
	 * @return void
	 */
	public function save_settings() {
		if ( ! isset( $_POST['kur_wcsf_submit'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'kur-wc-smart-fees' ) );
		}

		if (
			! isset( $_POST['kur_wcsf_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kur_wcsf_nonce'] ) ), 'kur_wcsf_save' )
		) {
			wp_die( esc_html__( 'Invalid security token.', 'kur-wc-smart-fees' ) );
		}

		$data = array(
			'small_order_threshold' => isset( $_POST['small_order_threshold'] ) ? max( 0, floatval( wp_unslash( $_POST['small_order_threshold'] ) ) ) : 50.00,
			'small_order_fee'       => isset( $_POST['small_order_fee'] ) ? max( 0, floatval( wp_unslash( $_POST['small_order_fee'] ) ) ) : 5.00,
			'enable_priority'       => isset( $_POST['enable_priority'] ) ? 1 : 0,
			'priority_label'        => isset( $_POST['priority_label'] ) ? sanitize_text_field( wp_unslash( $_POST['priority_label'] ) ) : __( 'Priority Same-Day Dispatch', 'kur-wc-smart-fees' ),
			'priority_fee'          => isset( $_POST['priority_fee'] ) ? max( 0, floatval( wp_unslash( $_POST['priority_fee'] ) ) ) : 15.00,
		);

		update_option( self::OPTION_KEY, $data );

		add_settings_error(
			'kur_wcsf_notices',
			'kur_wcsf_updated',
			__( 'Checkout fee rules updated.', 'kur-wc-smart-fees' ),
			'updated'
		);
	}

	/**
	 * Render admin page with configuration form and recent SQL logs.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$defaults = array(
			'small_order_threshold' => 50.00,
			'small_order_fee'       => 5.00,
			'enable_priority'       => 1,
			'priority_label'        => __( 'Priority Same-Day Dispatch', 'kur-wc-smart-fees' ),
			'priority_fee'          => 15.00,
		);
		$options  = wp_parse_args( get_option( self::OPTION_KEY, array() ), $defaults );
		$logs     = KUR_WCSF_DB::get_recent_logs( 15 );
		$currency = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'WooCommerce Smart Checkout Fees & Audit Log', 'kur-wc-smart-fees' ); ?></h1>
			<?php settings_errors( 'kur_wcsf_notices' ); ?>

			<form method="post" action="">
				<?php wp_nonce_field( 'kur_wcsf_save', 'kur_wcsf_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="small_order_threshold"><?php echo esc_html__( 'Small Order Threshold', 'kur-wc-smart-fees' ) . ' (' . esc_html( $currency ) . ')'; ?></label></th>
						<td><input type="number" step="0.01" min="0" id="small_order_threshold" name="small_order_threshold" value="<?php echo esc_attr( $options['small_order_threshold'] ); ?>" /><p class="description"><?php echo esc_html__( 'Compared with the item total after coupons, with tax if your cart shows prices including tax.', 'kur-wc-smart-fees' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="small_order_fee"><?php echo esc_html__( 'Small Order Fee', 'kur-wc-smart-fees' ) . ' (' . esc_html( $currency ) . ')'; ?></label></th>
						<td><input type="number" step="0.01" min="0" id="small_order_fee" name="small_order_fee" value="<?php echo esc_attr( $options['small_order_fee'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Priority Dispatch Option', 'kur-wc-smart-fees' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enable_priority" value="1" <?php checked( 1, absint( $options['enable_priority'] ) ); ?> />
								<?php echo esc_html__( 'Allow shoppers to select Priority Dispatch at checkout', 'kur-wc-smart-fees' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="priority_label"><?php echo esc_html__( 'Priority Fee Label', 'kur-wc-smart-fees' ); ?></label></th>
						<td><input type="text" id="priority_label" name="priority_label" class="regular-text" value="<?php echo esc_attr( $options['priority_label'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="priority_fee"><?php echo esc_html__( 'Priority Fee Amount', 'kur-wc-smart-fees' ) . ' (' . esc_html( $currency ) . ')'; ?></label></th>
						<td><input type="number" step="0.01" min="0" id="priority_fee" name="priority_fee" value="<?php echo esc_attr( $options['priority_fee'] ); ?>" /></td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Fee Rules', 'kur-wc-smart-fees' ), 'primary', 'kur_wcsf_submit' ); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Recent Order Fee Audit Logs', 'kur-wc-smart-fees' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Log ID', 'kur-wc-smart-fees' ); ?></th>
						<th><?php echo esc_html__( 'Order ID', 'kur-wc-smart-fees' ); ?></th>
						<th><?php echo esc_html__( 'Fee Label', 'kur-wc-smart-fees' ); ?></th>
						<th><?php echo esc_html__( 'Amount', 'kur-wc-smart-fees' ); ?></th>
						<th><?php echo esc_html__( 'Logged At (UTC)', 'kur-wc-smart-fees' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $logs ) ) : ?>
						<tr><td colspan="5"><?php echo esc_html__( 'No checkout fees logged yet.', 'kur-wc-smart-fees' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $logs as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $row->id ); ?></td>
								<td>#<?php echo esc_html( $row->order_id ); ?></td>
								<td><?php echo esc_html( $row->fee_label ); ?></td>
								<td><?php echo wp_kses_post( wc_price( $row->fee_amount ) ); ?></td>
								<td><?php echo esc_html( $row->created_at ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
