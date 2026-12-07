<?php
/**
 * Admin tab: read-only audit log of admin wallet changes.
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

if ( ! class_exists( 'Wallet_System_For_Woocommerce_Audit_Log' ) ) {
	return;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
$wps_al_filters = Wallet_System_For_Woocommerce_Audit_Log::filters_from( $_GET );
$wps_al_page    = isset( $_GET['audit_paged'] ) ? max( 1, absint( wp_unslash( $_GET['audit_paged'] ) ) ) : 1;
// phpcs:enable

list( $wps_al_rows, $wps_al_total ) = Wallet_System_For_Woocommerce_Audit_Log::query( $wps_al_filters, $wps_al_page );

$wps_al_actions = Wallet_System_For_Woocommerce_Audit_Log::actions();
$wps_al_admins  = Wallet_System_For_Woocommerce_Audit_Log::logged_admins();
$wps_al_pages   = max( 1, (int) ceil( $wps_al_total / Wallet_System_For_Woocommerce_Audit_Log::PER_PAGE ) );
$wps_al_base    = admin_url( 'admin.php?page=wallet_system_for_woocommerce_menu&wsfw_tab=' . Wallet_System_For_Woocommerce_Audit_Log::TAB );
$wps_al_args    = array(
	'audit_admin'  => $wps_al_filters['admin'] ? $wps_al_filters['admin'] : '',
	'audit_user'   => $wps_al_filters['user'],
	'audit_action' => $wps_al_filters['action'],
	'audit_from'   => $wps_al_filters['from'],
	'audit_to'     => $wps_al_filters['to'],
);
$wps_al_args    = array_filter( $wps_al_args, 'strlen' );
$wps_al_export  = wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'wps_wsfw_export_audit_log' ), $wps_al_args ), admin_url( 'admin-post.php' ) ), 'wps_wsfw_export_audit_log' );
$wps_al_money   = function ( $value ) {
	return null === $value ? '—' : wp_strip_all_tags( wc_price( $value ) );
};
?>
<div class="wps-wsfw-audit-log">
	<p class="description"><?php esc_html_e( 'Every change an admin makes to customer wallets: credits and debits (single, bulk and CSV import), withdrawal decisions, wallet restriction, KYC decisions and wallet settings. Entries cannot be edited or deleted here.', 'wallet-system-for-woocommerce' ); ?></p>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wps-wsfw-audit-log-filters" style="margin:12px 0;display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end">
		<input type="hidden" name="page" value="wallet_system_for_woocommerce_menu" />
		<input type="hidden" name="wsfw_tab" value="<?php echo esc_attr( Wallet_System_For_Woocommerce_Audit_Log::TAB ); ?>" />
		<label><?php esc_html_e( 'Admin', 'wallet-system-for-woocommerce' ); ?><br />
			<select name="audit_admin">
				<option value=""><?php esc_html_e( 'All admins', 'wallet-system-for-woocommerce' ); ?></option>
				<?php foreach ( $wps_al_admins as $wps_al_id => $wps_al_name ) : ?>
					<option value="<?php echo esc_attr( $wps_al_id ); ?>" <?php selected( $wps_al_filters['admin'], $wps_al_id ); ?>><?php echo esc_html( $wps_al_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'Customer', 'wallet-system-for-woocommerce' ); ?><br />
			<input type="search" name="audit_user" value="<?php echo esc_attr( $wps_al_filters['user'] ); ?>" placeholder="<?php esc_attr_e( 'ID, email or name', 'wallet-system-for-woocommerce' ); ?>" />
		</label>
		<label><?php esc_html_e( 'Action', 'wallet-system-for-woocommerce' ); ?><br />
			<select name="audit_action">
				<option value=""><?php esc_html_e( 'All actions', 'wallet-system-for-woocommerce' ); ?></option>
				<?php foreach ( $wps_al_actions as $wps_al_key => $wps_al_label ) : ?>
					<option value="<?php echo esc_attr( $wps_al_key ); ?>" <?php selected( $wps_al_filters['action'], $wps_al_key ); ?>><?php echo esc_html( $wps_al_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'From', 'wallet-system-for-woocommerce' ); ?><br />
			<input type="date" name="audit_from" value="<?php echo esc_attr( $wps_al_filters['from'] ); ?>" />
		</label>
		<label><?php esc_html_e( 'To', 'wallet-system-for-woocommerce' ); ?><br />
			<input type="date" name="audit_to" value="<?php echo esc_attr( $wps_al_filters['to'] ); ?>" />
		</label>
		<span>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'wallet-system-for-woocommerce' ); ?></button>
			<a class="button" href="<?php echo esc_url( $wps_al_base ); ?>"><?php esc_html_e( 'Reset', 'wallet-system-for-woocommerce' ); ?></a>
			<a class="button button-primary" href="<?php echo esc_url( $wps_al_export ); ?>"><?php esc_html_e( 'Export CSV', 'wallet-system-for-woocommerce' ); ?></a>
		</span>
	</form>

	<p>
		<?php
		/* translators: %s: number of entries. */
		echo esc_html( sprintf( _n( '%s entry', '%s entries', $wps_al_total, 'wallet-system-for-woocommerce' ), number_format_i18n( $wps_al_total ) ) );
		?>
	</p>

	<table class="widefat striped wps-wsfw-audit-log-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Date', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Admin', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Customer', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Action', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Old balance', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'New balance', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Note', 'wallet-system-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'IP', 'wallet-system-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $wps_al_rows ) ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No entries found.', 'wallet-system-for-woocommerce' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $wps_al_rows as $wps_al_row ) : ?>
				<tr>
					<td><?php echo esc_html( Wallet_System_For_Woocommerce_Audit_Log::local_time( $wps_al_row->created_at ) ); ?></td>
					<td><?php echo esc_html( Wallet_System_For_Woocommerce_Audit_Log::user_label( (int) $wps_al_row->admin_id ) ); ?></td>
					<td><?php echo $wps_al_row->user_id ? esc_html( Wallet_System_For_Woocommerce_Audit_Log::user_label( (int) $wps_al_row->user_id ) ) : '—'; ?></td>
					<td><?php echo esc_html( isset( $wps_al_actions[ $wps_al_row->action ] ) ? $wps_al_actions[ $wps_al_row->action ] : $wps_al_row->action ); ?></td>
					<td><?php echo esc_html( $wps_al_money( $wps_al_row->old_balance ) ); ?></td>
					<td><?php echo esc_html( $wps_al_money( $wps_al_row->new_balance ) ); ?></td>
					<td>
						<?php echo esc_html( $wps_al_row->note ); ?>
						<?php if ( ! empty( $wps_al_row->details ) ) : ?>
							<details><summary><?php esc_html_e( 'Changes', 'wallet-system-for-woocommerce' ); ?></summary>
								<?php
								$wps_al_details = json_decode( $wps_al_row->details, true );
								foreach ( is_array( $wps_al_details ) ? $wps_al_details : array() as $wps_al_opt => $wps_al_pair ) {
									printf(
										'<div><code>%1$s</code>: %2$s &rarr; %3$s</div>',
										esc_html( $wps_al_opt ),
										esc_html( isset( $wps_al_pair['old'] ) && '' !== $wps_al_pair['old'] ? $wps_al_pair['old'] : '∅' ),
										esc_html( isset( $wps_al_pair['new'] ) && '' !== $wps_al_pair['new'] ? $wps_al_pair['new'] : '∅' )
									);
								}
								?>
							</details>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $wps_al_row->ip ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( $wps_al_pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'      => add_query_arg( array_merge( $wps_al_args, array( 'audit_paged' => '%#%' ) ), $wps_al_base ),
						'format'    => '',
						'current'   => $wps_al_page,
						'total'     => $wps_al_pages,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
					)
				)
			);
			?>
		</div></div>
	<?php endif; ?>

	<form method="post" style="margin-top:24px">
		<h3><?php esc_html_e( 'Retention', 'wallet-system-for-woocommerce' ); ?></h3>
		<p>
			<label>
				<?php esc_html_e( 'Keep entries for', 'wallet-system-for-woocommerce' ); ?>
				<input type="number" min="0" max="120" step="1" name="wps_wsfw_audit_log_retention" value="<?php echo esc_attr( Wallet_System_For_Woocommerce_Audit_Log::retention_months() ); ?>" style="width:80px" />
				<?php esc_html_e( 'months', 'wallet-system-for-woocommerce' ); ?>
			</label>
		</p>
		<p class="description"><?php esc_html_e( 'Older entries are deleted once a day. Use 0 to keep entries forever.', 'wallet-system-for-woocommerce' ); ?></p>
		<?php wp_nonce_field( 'wps_wsfw_audit_log', 'wps_wsfw_audit_log_nonce' ); ?>
		<p><button type="submit" name="wps_wsfw_audit_log_save" value="1" class="button button-primary"><?php esc_html_e( 'Save', 'wallet-system-for-woocommerce' ); ?></button></p>
	</form>
</div>
