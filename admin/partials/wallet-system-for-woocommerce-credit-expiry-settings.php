<?php
/**
 * Admin tab: credit expiry + recharge bonus.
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

if ( ! class_exists( 'Wallet_System_For_Woocommerce_Credit_Expiry' ) ) {
	return;
}

$wps_ce          = Wallet_System_For_Woocommerce_Credit_Expiry::settings();
$wps_ce_sources  = array(
	'admin'       => __( 'Admin credits (single, bulk, CSV import)', 'wallet-system-for-woocommerce' ),
	'cashback'    => __( 'Cashback', 'wallet-system-for-woocommerce' ),
	'referral'    => __( 'Referral rewards', 'wallet-system-for-woocommerce' ),
	'signup'      => __( 'Signup reward', 'wallet-system-for-woocommerce' ),
	'daily_visit' => __( 'Daily visit reward', 'wallet-system-for-woocommerce' ),
);
$wps_ce_rules    = $wps_ce['bonus_rules'];
$wps_ce_rules[]  = array(
	'min'         => '',
	'type'        => 'fixed',
	'value'       => '',
	'expiry_days' => '',
); // One empty row to add a rule.
$wps_ce_symbol   = get_woocommerce_currency_symbol();
$wps_ce_addon    = Wallet_System_For_Woocommerce_Credit_Expiry::addon_active();
$wps_ce_imported = 'yes' === $wps_ce['addon_imported'];
?>
<form method="post" class="wps-wsfw-credit-expiry">
	<?php if ( $wps_ce_addon && ! $wps_ce_imported ) : ?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'The Rechargeable Products Addon is active and still manages credit expiry, so the settings below are not applied yet. Import its credits to let the core plugin take over; imported addon credits are marked "migrated" in the addon so they are not expired twice.', 'wallet-system-for-woocommerce' ); ?></p>
			<p><button type="submit" name="wps_wsfw_credit_expiry_import" value="1" class="button"><?php esc_html_e( 'Import addon credits', 'wallet-system-for-woocommerce' ); ?></button></p>
		</div>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Credit expiry', 'wallet-system-for-woocommerce' ); ?></h3>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Enable', 'wallet-system-for-woocommerce' ); ?></th>
			<td>
				<label><input type="checkbox" name="wps_wsfw_credit_expiry[enable]" value="on" <?php checked( 'on', $wps_ce['enable'] ); ?> /> <?php esc_html_e( 'Let wallet credits expire', 'wallet-system-for-woocommerce' ); ?></label>
				<p class="description"><?php esc_html_e( 'Spending always uses the credit that expires first. Once a day, what is left of expired credit is removed from the wallet with a "Credit expired" transaction.', 'wallet-system-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php foreach ( $wps_ce_sources as $wps_ce_key => $wps_ce_label ) : ?>
			<tr>
				<th scope="row"><label for="<?php echo esc_attr( 'wps_ce_' . $wps_ce_key ); ?>"><?php echo esc_html( $wps_ce_label ); ?></label></th>
				<td>
					<?php esc_html_e( 'Expire after', 'wallet-system-for-woocommerce' ); ?>
					<input type="number" min="0" max="3650" step="1" id="<?php echo esc_attr( 'wps_ce_' . $wps_ce_key ); ?>" name="<?php echo esc_attr( 'wps_wsfw_credit_expiry[sources][' . $wps_ce_key . ']' ); ?>" value="<?php echo esc_attr( $wps_ce['sources'][ $wps_ce_key ] ); ?>" style="width:90px" />
					<?php esc_html_e( 'days (0 = never)', 'wallet-system-for-woocommerce' ); ?>
					<?php if ( 'admin' === $wps_ce_key ) : ?>
						<p class="description"><?php esc_html_e( 'The single credit popup can override this per credit.', 'wallet-system-for-woocommerce' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Reminder email', 'wallet-system-for-woocommerce' ); ?></th>
			<td>
				<label><input type="checkbox" name="wps_wsfw_credit_expiry[reminder_enable]" value="on" <?php checked( 'on', $wps_ce['reminder_enable'] ); ?> /> <?php esc_html_e( 'Email customers', 'wallet-system-for-woocommerce' ); ?></label>
				<input type="number" min="1" max="365" step="1" name="wps_wsfw_credit_expiry[reminder_days]" value="<?php echo esc_attr( $wps_ce['reminder_days'] ); ?>" style="width:70px" />
				<?php esc_html_e( 'days before credit expires', 'wallet-system-for-woocommerce' ); ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( '"Expiring soon" in My Account', 'wallet-system-for-woocommerce' ); ?></th>
			<td>
				<?php esc_html_e( 'Show credit expiring within', 'wallet-system-for-woocommerce' ); ?>
				<input type="number" min="1" max="365" step="1" name="wps_wsfw_credit_expiry[expiring_soon_days]" value="<?php echo esc_attr( $wps_ce['expiring_soon_days'] ); ?>" style="width:70px" />
				<?php esc_html_e( 'days', 'wallet-system-for-woocommerce' ); ?>
			</td>
		</tr>
	</table>

	<h3><?php esc_html_e( 'Recharge bonus', 'wallet-system-for-woocommerce' ); ?></h3>
	<p>
		<label><input type="checkbox" name="wps_wsfw_credit_expiry[bonus_enable]" value="on" <?php checked( 'on', $wps_ce['bonus_enable'] ); ?> /> <?php esc_html_e( 'Give a bonus on wallet recharges', 'wallet-system-for-woocommerce' ); ?></label>
	</p>
	<p class="description"><?php esc_html_e( 'The rule with the highest minimum that the recharge reaches is applied, once per order. Bonus expiry needs credit expiry to be enabled. Leave a row blank to remove it.', 'wallet-system-for-woocommerce' ); ?></p>
	<table class="widefat striped" style="max-width:760px">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Recharge at least', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Bonus', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Type', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Bonus expires after (days, 0 = never)', 'wallet-system-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $wps_ce_rules as $wps_ce_i => $wps_ce_rule ) : ?>
				<?php $wps_ce_name = 'wps_wsfw_credit_expiry[bonus_rules][' . (int) $wps_ce_i . ']'; ?>
				<tr>
					<td><?php echo esc_html( $wps_ce_symbol ); ?> <input type="number" min="0" step="0.01" name="<?php echo esc_attr( $wps_ce_name . '[min]' ); ?>" value="<?php echo esc_attr( $wps_ce_rule['min'] ); ?>" style="width:110px" /></td>
					<td><input type="number" min="0" step="0.01" name="<?php echo esc_attr( $wps_ce_name . '[value]' ); ?>" value="<?php echo esc_attr( $wps_ce_rule['value'] ); ?>" style="width:110px" /></td>
					<td>
						<select name="<?php echo esc_attr( $wps_ce_name . '[type]' ); ?>">
							<option value="fixed" <?php selected( 'fixed', $wps_ce_rule['type'] ); ?>><?php echo esc_html( $wps_ce_symbol . ' ' . __( 'fixed', 'wallet-system-for-woocommerce' ) ); ?></option>
							<option value="percent" <?php selected( 'percent', $wps_ce_rule['type'] ); ?>><?php esc_html_e( '% of recharge', 'wallet-system-for-woocommerce' ); ?></option>
						</select>
					</td>
					<td><input type="number" min="0" max="3650" step="1" name="<?php echo esc_attr( $wps_ce_name . '[expiry_days]' ); ?>" value="<?php echo esc_attr( $wps_ce_rule['expiry_days'] ); ?>" style="width:90px" /></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php esc_html_e( 'Save to get another empty row.', 'wallet-system-for-woocommerce' ); ?></p>

	<?php wp_nonce_field( 'wps_wsfw_credit_expiry', 'wps_wsfw_credit_expiry_nonce' ); ?>
	<p><button type="submit" name="wps_wsfw_credit_expiry_save" value="1" class="button button-primary"><?php esc_html_e( 'Save settings', 'wallet-system-for-woocommerce' ); ?></button></p>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=wallet_credits_expiry' ) ); ?>"><?php esc_html_e( 'View all credits with expiry', 'wallet-system-for-woocommerce' ); ?></a></p>
</form>
