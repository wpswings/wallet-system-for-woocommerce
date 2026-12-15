<?php
/**
 * Admin tab: wallet transfer / withdrawal limits and max % of an order payable by wallet.
 *
 * @link       https://wpswings.com/
 * @since      2.8.3
 *
 * @package    Wallet_System_For_Woocommerce
 * @subpackage Wallet_System_For_Woocommerce/admin/partials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Wallet_System_For_Woocommerce_Wallet_Limits' ) ) {
	return;
}

$wps_wl          = Wallet_System_For_Woocommerce_Wallet_Limits::instance();
$wps_wl_settings = $wps_wl->get_settings();
$wps_wl_fields   = Wallet_System_For_Woocommerce_Wallet_Limits::fields();
$wps_wl_roles    = wp_roles()->get_names();
$wps_wl_symbol   = get_woocommerce_currency_symbol();
$wps_wl_input    = function ( $name, $key, $value, $placeholder ) use ( $wps_wl_symbol ) {
	$step   = 'transfer_count_daily' === $key ? '1' : '0.01';
	$max    = 'max_order_percent' === $key ? ' max="100"' : '';
	$suffix = 'max_order_percent' === $key ? '%' : ( 'transfer_count_daily' === $key ? '' : $wps_wl_symbol );
	printf(
		'<input type="number" min="0" step="%1$s"%2$s name="%3$s" value="%4$s" placeholder="%5$s" style="width:100px" /> %6$s',
		esc_attr( $step ),
		$max, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static string.
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( $placeholder ),
		esc_html( $suffix )
	);
};
?>
<form method="post" class="wps-wsfw-wallet-limits">
	<h3><?php esc_html_e( 'Wallet limits', 'wallet-system-for-woocommerce' ); ?></h3>
	<p>
		<label><input type="checkbox" name="wsfw_wallet_limits[enable]" value="on" <?php checked( 'on', $wps_wl_settings['enable'] ); ?> /> <?php esc_html_e( 'Enable wallet limits', 'wallet-system-for-woocommerce' ); ?></label>
	</p>
	<p class="description"><?php esc_html_e( 'Limits are checked on the server for every transfer, withdrawal request and wallet payment. Leave a field blank or 0 for no limit. Days and months follow the site timezone.', 'wallet-system-for-woocommerce' ); ?></p>

	<table class="form-table" role="presentation">
		<?php foreach ( $wps_wl_fields as $wps_wl_key => $wps_wl_label ) : ?>
			<tr>
				<th scope="row"><?php echo esc_html( $wps_wl_label ); ?></th>
				<td>
					<?php
					$wps_wl_input(
						'wsfw_wallet_limits[global][' . $wps_wl_key . ']',
						$wps_wl_key,
						isset( $wps_wl_settings['global'][ $wps_wl_key ] ) ? $wps_wl_settings['global'][ $wps_wl_key ] : '',
						__( 'No limit', 'wallet-system-for-woocommerce' )
					);
					if ( 'max_order_percent' === $wps_wl_key ) {
						echo '<p class="description">' . esc_html__( 'Below 100%, the Wallet payment method is hidden and customers can pay this share of the order with partial wallet payment (enable it in the General tab).', 'wallet-system-for-woocommerce' ) . '</p>';
					}
					?>
				</td>
			</tr>
		<?php endforeach; ?>
	</table>

	<h3><?php esc_html_e( 'Per-role overrides (optional)', 'wallet-system-for-woocommerce' ); ?></h3>
	<p class="description"><?php esc_html_e( 'Blank uses the limit above. 0 means no limit for that role. If a user has several roles, the most generous override applies.', 'wallet-system-for-woocommerce' ); ?></p>
	<div style="overflow-x:auto;max-width:100%;">
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Role', 'wallet-system-for-woocommerce' ); ?></th>
					<?php foreach ( $wps_wl_fields as $wps_wl_label ) : ?>
						<th><?php echo esc_html( $wps_wl_label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $wps_wl_roles as $wps_wl_role => $wps_wl_role_name ) : ?>
					<tr>
						<td><?php echo esc_html( translate_user_role( $wps_wl_role_name ) ); ?></td>
						<?php foreach ( $wps_wl_fields as $wps_wl_key => $wps_wl_label ) : ?>
							<td>
								<?php
								$wps_wl_input(
									'wsfw_wallet_limits[roles][' . $wps_wl_role . '][' . $wps_wl_key . ']',
									$wps_wl_key,
									isset( $wps_wl_settings['roles'][ $wps_wl_role ][ $wps_wl_key ] ) ? $wps_wl_settings['roles'][ $wps_wl_role ][ $wps_wl_key ] : '',
									''
								);
								?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php wp_nonce_field( 'wps_wsfw_wallet_limits', 'wps_wsfw_wallet_limits_nonce' ); ?>
	<p><button type="submit" name="wps_wsfw_wallet_limits_save" value="1" class="button button-primary"><?php esc_html_e( 'Save Settings', 'wallet-system-for-woocommerce' ); ?></button></p>
</form>
