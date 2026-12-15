<?php
/**
 * Setup wizard screen.
 *
 * Variables from Wallet_System_For_Woocommerce_Setup_Wizard::render():
 *
 * @var string   $step   current step slug.
 * @var array    $values form values.
 * @var string[] $errors validation errors.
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

$wsfw_wizard = Wallet_System_For_Woocommerce_Setup_Wizard::instance();
$wsfw_steps  = Wallet_System_For_Woocommerce_Setup_Wizard::steps();
$wsfw_keys   = array_keys( $wsfw_steps );
$wsfw_index  = array_search( $step, $wsfw_keys, true );
$wsfw_prev   = $wsfw_wizard->previous_step( $step );
$wsfw_next   = $wsfw_wizard->next_step( $step );
$wsfw_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '';

/**
 * Print a switch (checkbox) row.
 *
 * @param string $key    field key.
 * @param string $label  label.
 * @param string $help   help text.
 * @param array  $values form values.
 */
$wsfw_switch = function ( $key, $label, $help, $values ) {
	$id = 'wsfw-wizard-' . $key;
	?>
	<div class="wsfw-wizard-field wsfw-wizard-field--switch">
		<label for="<?php echo esc_attr( $id ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="wsfw_wizard[<?php echo esc_attr( $key ); ?>]" value="on" <?php checked( 'on', $values[ $key ] ); ?> />
			<span class="wsfw-wizard-label"><?php echo esc_html( $label ); ?></span>
		</label>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

/**
 * Print a number row.
 *
 * @param string $key    field key.
 * @param string $label  label.
 * @param string $help   help text.
 * @param array  $values form values.
 * @param string $suffix unit shown after the field.
 */
$wsfw_number = function ( $key, $label, $help, $values, $suffix = '' ) {
	$id = 'wsfw-wizard-' . $key;
	?>
	<div class="wsfw-wizard-field">
		<label class="wsfw-wizard-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<span class="wsfw-wizard-input">
			<input type="number" min="0" step="0.01" id="<?php echo esc_attr( $id ); ?>" name="wsfw_wizard[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $values[ $key ] ); ?>" />
			<?php if ( '' !== $suffix ) : ?>
				<span class="wsfw-wizard-suffix"><?php echo esc_html( $suffix ); ?></span>
			<?php endif; ?>
		</span>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};
?>
<div class="wrap wsfw-wizard">
	<h1 class="wsfw-wizard-title"><?php esc_html_e( 'Wallet Setup Wizard', 'wallet-system-for-woocommerce' ); ?></h1>

	<ol class="wsfw-wizard-steps">
		<?php foreach ( $wsfw_keys as $wsfw_i => $wsfw_key ) : ?>
			<?php
			$wsfw_class = 'wsfw-wizard-step';
			if ( $wsfw_i < $wsfw_index ) {
				$wsfw_class .= ' is-done';
			} elseif ( $wsfw_i === $wsfw_index ) {
				$wsfw_class .= ' is-active';
			}
			?>
			<li class="<?php echo esc_attr( $wsfw_class ); ?>" <?php echo $wsfw_i === $wsfw_index ? 'aria-current="step"' : ''; ?>>
				<span class="wsfw-wizard-step-number"><?php echo esc_html( (string) ( $wsfw_i + 1 ) ); ?></span>
				<span class="wsfw-wizard-step-label"><?php echo esc_html( $wsfw_steps[ $wsfw_key ] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>

	<div class="wsfw-wizard-card">
		<?php if ( $errors ) : ?>
			<div class="notice notice-error inline wsfw-wizard-errors" role="alert">
				<p><strong><?php esc_html_e( 'Please fix the following and save again:', 'wallet-system-for-woocommerce' ); ?></strong></p>
				<ul>
					<?php foreach ( $errors as $wsfw_error ) : ?>
						<li><?php echo esc_html( $wsfw_error ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( 'ready' === $step ) : ?>
			<?php
			$wsfw_limits_on = 'on' === $values['limits'] && array_filter(
				array( $values['limit_transfer_per_txn'], $values['limit_transfer_daily'], $values['limit_withdrawal_daily'], $values['limit_max_order_percent'] ),
				'strlen'
			);
			$wsfw_summary   = array(
				array( __( 'Wallet', 'wallet-system-for-woocommerce' ), 'on' === $values['enable'], 'wallet-system-for-woocommerce-general' ),
				array( __( 'Wallet recharge', 'wallet-system-for-woocommerce' ), 'on' === $values['recharge'], 'wallet-system-for-woocommerce-general' ),
				array( __( 'Partial payment', 'wallet-system-for-woocommerce' ), 'on' === $values['partial'], 'wallet-system-for-woocommerce-general' ),
				array( __( 'Refund to wallet', 'wallet-system-for-woocommerce' ), 'on' === $values['refund'], 'wallet-system-for-woocommerce-general' ),
				array( __( 'KYC verification', 'wallet-system-for-woocommerce' ), 'on' === $values['kyc'], 'wallet-system-for-woocommerce-wallet-kyc' ),
				array( __( 'Transfer / withdrawal limits', 'wallet-system-for-woocommerce' ), (bool) $wsfw_limits_on, 'wallet-system-for-woocommerce-wallet-limits' ),
				array( __( 'Cashback', 'wallet-system-for-woocommerce' ), 'on' === $values['cashback'], 'wallet-system-for-woocommerce-cashback' ),
				array( __( 'Signup bonus', 'wallet-system-for-woocommerce' ), 'on' === $values['signup'], 'wallet-system-for-woocommerce-wallet-actions' ),
				array( __( 'Daily visit reward', 'wallet-system-for-woocommerce' ), 'on' === $values['daily'], 'wallet-system-for-woocommerce-wallet-actions' ),
			);
			?>
			<h2><?php esc_html_e( 'Your wallet is ready', 'wallet-system-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Here is what is set up. You can change any of it later in the full settings.', 'wallet-system-for-woocommerce' ); ?></p>
			<table class="widefat striped wsfw-wizard-summary">
				<tbody>
					<?php foreach ( $wsfw_summary as $wsfw_row ) : ?>
						<tr>
							<td><?php echo esc_html( $wsfw_row[0] ); ?></td>
							<td>
								<span class="wsfw-wizard-badge <?php echo $wsfw_row[1] ? 'is-on' : 'is-off'; ?>">
									<?php echo $wsfw_row[1] ? esc_html__( 'On', 'wallet-system-for-woocommerce' ) : esc_html__( 'Off', 'wallet-system-for-woocommerce' ); ?>
								</span>
							</td>
							<td><a href="<?php echo esc_url( Wallet_System_For_Woocommerce_Setup_Wizard::tab_url( $wsfw_row[2] ) ); ?>"><?php esc_html_e( 'Settings', 'wallet-system-for-woocommerce' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( 'on' !== $values['enable'] ) : ?>
				<p class="wsfw-wizard-warning"><?php esc_html_e( 'The wallet is turned off, so customers will not see it. Go back to Basics to turn it on.', 'wallet-system-for-woocommerce' ); ?></p>
			<?php endif; ?>
			<div class="wsfw-wizard-actions">
				<a class="button" href="<?php echo esc_url( Wallet_System_For_Woocommerce_Setup_Wizard::url( $wsfw_prev ) ); ?>"><?php esc_html_e( 'Back', 'wallet-system-for-woocommerce' ); ?></a>
				<a class="button button-primary" href="<?php echo esc_url( Wallet_System_For_Woocommerce_Setup_Wizard::tab_url( 'wallet-system-for-woocommerce-general' ) ); ?>"><?php esc_html_e( 'Go to wallet settings', 'wallet-system-for-woocommerce' ); ?></a>
			</div>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( Wallet_System_For_Woocommerce_Setup_Wizard::url( $step ) ); ?>">
				<?php wp_nonce_field( 'wps_wsfw_wizard_' . $step, 'wps_wsfw_wizard_nonce' ); ?>
				<input type="hidden" name="wps_wsfw_wizard_step" value="<?php echo esc_attr( $step ); ?>" />

				<?php if ( 'basics' === $step ) : ?>
					<h2><?php esc_html_e( 'Wallet basics', 'wallet-system-for-woocommerce' ); ?></h2>
					<p><?php esc_html_e( 'Turn on the wallet and choose how customers can add and spend money.', 'wallet-system-for-woocommerce' ); ?></p>
					<?php
					$wsfw_switch( 'enable', __( 'Enable wallet', 'wallet-system-for-woocommerce' ), __( 'Shows the wallet in My Account and turns on the Wallet payment method at checkout.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_switch( 'recharge', __( 'Allow wallet recharge', 'wallet-system-for-woocommerce' ), __( 'Customers can add money to their wallet.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_switch( 'partial', __( 'Allow partial payment', 'wallet-system-for-woocommerce' ), __( 'Customers can pay part of an order from the wallet and the rest with another method.', 'wallet-system-for-woocommerce' ), $values );
					?>
					<div class="wsfw-wizard-field">
						<span class="wsfw-wizard-label"><?php esc_html_e( 'Partial payment option', 'wallet-system-for-woocommerce' ); ?></span>
						<label><input type="radio" name="wsfw_wizard[partial_mode]" value="manual_pay" <?php checked( 'manual_pay', $values['partial_mode'] ); ?> /> <?php esc_html_e( 'Customer enters the amount', 'wallet-system-for-woocommerce' ); ?></label><br />
						<label><input type="radio" name="wsfw_wizard[partial_mode]" value="total_pay" <?php checked( 'total_pay', $values['partial_mode'] ); ?> /> <?php esc_html_e( 'Use the full wallet balance', 'wallet-system-for-woocommerce' ); ?></label>
					</div>
					<?php
					$wsfw_switch( 'refund', __( 'Refund wallet payments to the wallet', 'wallet-system-for-woocommerce' ), __( 'When an order paid by wallet is refunded, the money goes back to the wallet automatically.', 'wallet-system-for-woocommerce' ), $values );
					?>

				<?php elseif ( 'security' === $step ) : ?>
					<h2><?php esc_html_e( 'Security & limits', 'wallet-system-for-woocommerce' ); ?></h2>
					<p><?php esc_html_e( 'Protect balances and control how much money can move. Leave a limit blank for no limit.', 'wallet-system-for-woocommerce' ); ?></p>
					<?php
					$wsfw_switch( 'kyc', __( 'Require KYC verification', 'wallet-system-for-woocommerce' ), __( 'Customers upload documents for you to approve. Choose which actions need KYC in the Wallet KYC tab.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_switch( 'limits', __( 'Enable wallet limits', 'wallet-system-for-woocommerce' ), __( 'Checked on the server for every transfer, withdrawal and wallet payment.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_number( 'limit_transfer_per_txn', __( 'Max transfer per transaction', 'wallet-system-for-woocommerce' ), '', $values, $wsfw_symbol );
					$wsfw_number( 'limit_transfer_daily', __( 'Max transfer amount per day', 'wallet-system-for-woocommerce' ), '', $values, $wsfw_symbol );
					$wsfw_number( 'limit_withdrawal_daily', __( 'Max withdrawal amount per day', 'wallet-system-for-woocommerce' ), '', $values, $wsfw_symbol );
					$wsfw_number( 'limit_max_order_percent', __( 'Max % of an order payable by wallet', 'wallet-system-for-woocommerce' ), __( 'Below 100% the full Wallet payment method is hidden and only partial payment is offered.', 'wallet-system-for-woocommerce' ), $values, '%' );
					?>
					<p class="description"><?php esc_html_e( 'Monthly limits, transfer counts and per-role limits are in the Wallet Limits tab.', 'wallet-system-for-woocommerce' ); ?></p>
					<div class="wsfw-wizard-field">
						<label class="wsfw-wizard-label" for="wsfw-wizard-withdrawal_email"><?php esc_html_e( 'Email for withdrawal requests', 'wallet-system-for-woocommerce' ); ?></label>
						<input type="email" class="regular-text" id="wsfw-wizard-withdrawal_email" name="wsfw_wizard[withdrawal_email]" value="<?php echo esc_attr( $values['withdrawal_email'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Where new withdrawal requests are sent.', 'wallet-system-for-woocommerce' ); ?></p>
					</div>

				<?php elseif ( 'rewards' === $step ) : ?>
					<h2><?php esc_html_e( 'Rewards', 'wallet-system-for-woocommerce' ); ?></h2>
					<p><?php esc_html_e( 'Give customers a reason to use the wallet.', 'wallet-system-for-woocommerce' ); ?></p>
					<?php $wsfw_switch( 'cashback', __( 'Give cashback on orders', 'wallet-system-for-woocommerce' ), __( 'Cashback is added to the wallet when an order is completed.', 'wallet-system-for-woocommerce' ), $values ); ?>
					<div class="wsfw-wizard-field">
						<span class="wsfw-wizard-label"><?php esc_html_e( 'Cashback type', 'wallet-system-for-woocommerce' ); ?></span>
						<label><input type="radio" name="wsfw_wizard[cashback_type]" value="percent" <?php checked( 'percent', $values['cashback_type'] ); ?> /> <?php esc_html_e( 'Percentage of the order', 'wallet-system-for-woocommerce' ); ?></label><br />
						<label><input type="radio" name="wsfw_wizard[cashback_type]" value="fixed" <?php checked( 'fixed', $values['cashback_type'] ); ?> /> <?php esc_html_e( 'Fixed amount', 'wallet-system-for-woocommerce' ); ?></label>
					</div>
					<?php
					$wsfw_number( 'cashback_amount', __( 'Cashback amount', 'wallet-system-for-woocommerce' ), __( 'A percentage or an amount, depending on the type above.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_number( 'cashback_min_cart', __( 'Minimum cart amount', 'wallet-system-for-woocommerce' ), __( 'Orders below this get no cashback.', 'wallet-system-for-woocommerce' ), $values, $wsfw_symbol );
					$wsfw_number( 'cashback_max', __( 'Maximum cashback', 'wallet-system-for-woocommerce' ), __( 'The most cashback one order can earn.', 'wallet-system-for-woocommerce' ), $values, $wsfw_symbol );
					$wsfw_switch( 'signup', __( 'Signup bonus', 'wallet-system-for-woocommerce' ), __( 'Credited to the wallet when a customer registers.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_number( 'signup_amount', __( 'Signup bonus amount', 'wallet-system-for-woocommerce' ), '', $values, $wsfw_symbol );
					$wsfw_switch( 'daily', __( 'Daily visit reward', 'wallet-system-for-woocommerce' ), __( 'Credited once a day when a logged-in customer visits the store.', 'wallet-system-for-woocommerce' ), $values );
					$wsfw_number( 'daily_amount', __( 'Daily visit amount', 'wallet-system-for-woocommerce' ), '', $values, $wsfw_symbol );
					?>
				<?php endif; ?>

				<div class="wsfw-wizard-actions">
					<?php if ( '' !== $wsfw_prev ) : ?>
						<a class="button" href="<?php echo esc_url( Wallet_System_For_Woocommerce_Setup_Wizard::url( $wsfw_prev ) ); ?>"><?php esc_html_e( 'Back', 'wallet-system-for-woocommerce' ); ?></a>
					<?php endif; ?>
					<a class="button-link wsfw-wizard-skip" href="<?php echo esc_url( Wallet_System_For_Woocommerce_Setup_Wizard::url( $wsfw_next ) ); ?>"><?php esc_html_e( 'Skip this step', 'wallet-system-for-woocommerce' ); ?></a>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save & continue', 'wallet-system-for-woocommerce' ); ?></button>
				</div>
			</form>
		<?php endif; ?>
	</div>

	<p class="wsfw-wizard-exit">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Wallet_System_For_Woocommerce_Setup_Wizard::SETTINGS_PAGE ) ); ?>"><?php esc_html_e( 'Exit wizard', 'wallet-system-for-woocommerce' ); ?></a>
	</p>
</div>
