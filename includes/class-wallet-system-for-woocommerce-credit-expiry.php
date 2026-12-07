<?php
/**
 * Credit expiry ledger and recharge bonus rules in core.
 *
 * - Every credit that should expire becomes a "lot" in a ledger table: the expiring part of it, what is
 *   still unspent (remaining) and its expiry date. Spending reduces the lots that expire first (FIFO by
 *   expiry date), so customers never lose money they could still have used.
 * - A daily cron expires what is left of overdue lots (debit transaction "Credit expired") and emails a
 *   reminder N days before.
 * - Expiry per source: admin credits, cashback, referral, signup and daily-visit rewards (days, 0 = never);
 *   the single admin credit popup can also set it per credit.
 * - Recharge bonus rules: "recharge >= X, get Y (fixed / %)", with optional expiry of the bonus.
 * - Rechargeable Products Addon: while it is active and its credits have not been imported, core leaves
 *   expiry to the addon. "Import addon credits" copies its active lots into the core ledger and marks
 *   them "migrated" there, after which core takes over.
 *
 * @link       https://wpswings.com/
 * @since      2.8.3
 *
 * @package    Wallet_System_For_Woocommerce
 * @subpackage Wallet_System_For_Woocommerce/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Credit expiry + recharge bonus.
 */
class Wallet_System_For_Woocommerce_Credit_Expiry {

	const OPTION            = 'wps_wsfw_credit_expiry';
	const DB_VERSION        = '1.0.0';
	const DB_VERSION_OPTION = 'wps_wsfw_credit_ledger_db_version';
	const CRON_HOOK         = 'wps_wsfw_credit_expiry_daily';
	const TAB               = 'wallet-system-for-woocommerce-credit-expiry-settings';
	const SOURCES           = array( 'admin', 'cashback', 'referral', 'signup', 'daily_visit' );

	/**
	 * Instance.
	 *
	 * @var Wallet_System_For_Woocommerce_Credit_Expiry|null
	 */
	private static $instance = null;

	/**
	 * Balance before the pending change, per user.
	 *
	 * @var array
	 */
	private $pending_old = array();

	/**
	 * Set while this class changes a balance itself (not a spend).
	 *
	 * @var bool
	 */
	private $internal = false;

	/**
	 * Get the instance.
	 *
	 * @return Wallet_System_For_Woocommerce_Credit_Expiry
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'maybe_install' ), 5 );
		add_action( 'init', array( $this, 'schedule' ), 20 );
		add_action( self::CRON_HOOK, array( $this, 'run_daily' ) );

		add_action( 'wps_wsfw_wallet_transaction_inserted', array( $this, 'on_transaction' ), 10, 2 );

		// Spending = any decrease of the wallet balance.
		add_filter( 'update_user_metadata', array( $this, 'capture_old_balance' ), 998, 3 );
		add_action( 'updated_user_meta', array( $this, 'balance_changed' ), 10, 4 );

		add_action( 'wps_wsfw_after_wallet_balance', array( $this, 'render_expiring_soon' ) );

		add_filter( 'wps_wsfw_plug_extra_tabs', array( $this, 'add_tab' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_import_addon' ) );
	}

	/*
	|----------------------------------------------------------------------
	| Settings / state.
	|----------------------------------------------------------------------
	*/

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enable'             => '',
			'sources'            => array_fill_keys( self::SOURCES, 0 ),
			'reminder_enable'    => 'on',
			'reminder_days'      => 7,
			'expiring_soon_days' => 30,
			'bonus_enable'       => '',
			'bonus_rules'        => array(),
			'addon_imported'     => '',
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		$d = self::defaults();
		$s = array_merge( $d, array_intersect_key( $s, $d ) );
		$s['sources']     = array_merge( $d['sources'], is_array( $s['sources'] ) ? array_map( 'absint', $s['sources'] ) : array() );
		$s['bonus_rules'] = is_array( $s['bonus_rules'] ) ? $s['bonus_rules'] : array();
		return $s;
	}

	/**
	 * Whether the Rechargeable Products Addon (with its own ledger) is active.
	 *
	 * @return bool
	 */
	public static function addon_active() {
		return function_exists( 'wps_wsfwrpa_get_ledger_table' );
	}

	/**
	 * Whether core may handle credit expiry / bonus (not while the addon still owns the credits).
	 *
	 * @return bool
	 */
	public static function core_allowed() {
		return ! self::addon_active() || 'yes' === self::settings()['addon_imported'];
	}

	/**
	 * Whether the core expiry engine is running.
	 *
	 * @return bool
	 */
	public static function engine_active() {
		return 'on' === self::settings()['enable'] && self::core_allowed();
	}

	/**
	 * "Use default" label for a source.
	 *
	 * @param string $source source.
	 * @return string
	 */
	public static function default_label( $source ) {
		$days = (int) self::settings()['sources'][ $source ];
		/* translators: %d: days. */
		return $days > 0 ? sprintf( _n( 'Default (expires in %d day)', 'Default (expires in %d days)', $days, 'wallet-system-for-woocommerce' ), $days ) : __( 'Default (no expiration)', 'wallet-system-for-woocommerce' );
	}

	/**
	 * Ledger table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wps_wsfw_wallet_credit_ledger';
	}

	/**
	 * Create / upgrade the ledger (columns compatible with the addon's ledger, plus remaining / source).
	 */
	public function maybe_install() {
		if ( get_option( self::DB_VERSION_OPTION ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				order_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
				product_id bigint(20) unsigned NOT NULL DEFAULT 0,
				transaction_id bigint(20) unsigned NOT NULL DEFAULT 0,
				source varchar(30) NOT NULL DEFAULT '',
				amount decimal(20,4) NOT NULL DEFAULT 0,
				deduct_amount decimal(20,4) NOT NULL DEFAULT 0,
				remaining decimal(20,4) NOT NULL DEFAULT 0,
				currency varchar(10) NOT NULL DEFAULT '',
				credited_date datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				expiry_date datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				status varchar(20) NOT NULL DEFAULT 'active',
				expired_date datetime NULL DEFAULT NULL,
				expired_amount decimal(20,4) NULL DEFAULT NULL,
				reminder_sent tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY user_status_expiry (user_id,status,expiry_date),
				KEY status_expiry (status,expiry_date),
				KEY transaction_id (transaction_id)
			) {$wpdb->get_charset_collate()};"
		);
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Schedule the daily run.
	 */
	public function schedule() {
		$scheduled = wp_next_scheduled( self::CRON_HOOK );
		if ( self::engine_active() && ! $scheduled ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'daily', self::CRON_HOOK );
		} elseif ( ! self::engine_active() && $scheduled ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}
	}

	/*
	|----------------------------------------------------------------------
	| Lots.
	|----------------------------------------------------------------------
	*/

	/**
	 * Add a lot.
	 *
	 * @param int    $user_id         user.
	 * @param float  $amount          credited amount.
	 * @param float  $expiring_amount part of it that expires.
	 * @param string $expiry_gmt      expiry (UTC, Y-m-d H:i:s).
	 * @param string $source          source.
	 * @param array  $extra           order_id, transaction_id, product_id, order_item_id.
	 * @return int lot ID or 0.
	 */
	public function add_lot( $user_id, $amount, $expiring_amount, $expiry_gmt, $source, $extra = array() ) {
		global $wpdb;
		$expiring_amount = round( min( (float) $expiring_amount, (float) $amount ), 4 );
		if ( $user_id <= 0 || $expiring_amount <= 0 || ! strtotime( $expiry_gmt ) ) {
			return 0;
		}
		$this->maybe_install();
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			self::table(),
			array(
				'user_id'        => (int) $user_id,
				'order_id'       => isset( $extra['order_id'] ) ? absint( $extra['order_id'] ) : 0,
				'order_item_id'  => isset( $extra['order_item_id'] ) ? absint( $extra['order_item_id'] ) : 0,
				'product_id'     => isset( $extra['product_id'] ) ? absint( $extra['product_id'] ) : 0,
				'transaction_id' => isset( $extra['transaction_id'] ) ? absint( $extra['transaction_id'] ) : 0,
				'source'         => sanitize_key( $source ),
				'amount'         => round( (float) $amount, 4 ),
				'deduct_amount'  => $expiring_amount,
				'remaining'      => $expiring_amount,
				'currency'       => (string) get_option( 'woocommerce_currency' ),
				'credited_date'  => isset( $extra['credited_date'] ) ? $extra['credited_date'] : current_time( 'mysql', true ),
				'expiry_date'    => gmdate( 'Y-m-d H:i:s', strtotime( $expiry_gmt . ' UTC' ) ),
				'status'         => 'active',
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Active lots of a user, soonest expiry first.
	 *
	 * @param int $user_id user.
	 * @return array
	 */
	public function active_lots( $user_id ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND status = 'active' AND remaining > 0 ORDER BY expiry_date ASC, id ASC", $user_id ) );
	}

	/**
	 * A transaction was recorded: create a lot for expiring credits, apply the recharge bonus.
	 *
	 * @param int   $transaction_id transaction row.
	 * @param array $data           transaction data.
	 */
	public function on_transaction( $transaction_id, $data ) {
		if ( empty( $data['credit_source'] ) || ! isset( $data['transaction_type_1'] ) || 'credit' !== $data['transaction_type_1'] || ! self::core_allowed() ) {
			return;
		}
		$source  = sanitize_key( $data['credit_source'] );
		$user_id = absint( $data['user_id'] );
		$amount  = $this->transaction_amount( $transaction_id, $data );

		if ( 'recharge' === $source ) {
			$this->apply_recharge_bonus( $user_id, $amount, isset( $data['order_id'] ) ? absint( $data['order_id'] ) : 0 );
			return;
		}
		if ( ! self::engine_active() ) {
			return;
		}
		$expiry   = '';
		$expiring = $amount;
		if ( isset( $data['credit_expiry'] ) ) {
			if ( 'none' === $data['credit_expiry'] ) {
				return;
			}
			$expiry   = (string) $data['credit_expiry'];
			$expiring = isset( $data['credit_expiring_amount'] ) ? (float) $data['credit_expiring_amount'] : $amount;
		} elseif ( in_array( $source, self::SOURCES, true ) || 'recharge_bonus' === $source ) {
			$days = isset( $data['credit_expiry_days'] ) ? absint( $data['credit_expiry_days'] ) : (int) self::settings()['sources'][ $source ];
			if ( $days < 1 ) {
				return;
			}
			$expiry = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
		}
		if ( '' === $expiry ) {
			return;
		}
		$this->add_lot(
			$user_id,
			$amount,
			$expiring,
			$expiry,
			$source,
			array(
				'order_id'       => isset( $data['order_id'] ) && is_numeric( $data['order_id'] ) ? $data['order_id'] : 0,
				'transaction_id' => $transaction_id,
			)
		);
	}

	/**
	 * Stored (base currency) amount of a transaction.
	 *
	 * @param int   $transaction_id transaction.
	 * @param array $data           data.
	 * @return float
	 */
	private function transaction_amount( $transaction_id, $data ) {
		global $wpdb;
		$stored = $wpdb->get_var( $wpdb->prepare( "SELECT amount FROM {$wpdb->prefix}wps_wsfw_wallet_transaction WHERE id = %d", $transaction_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return null !== $stored ? (float) $stored : (float) $data['amount'];
	}

	/*
	|----------------------------------------------------------------------
	| Spending (FIFO).
	|----------------------------------------------------------------------
	*/

	/**
	 * Remember the balance before it changes.
	 *
	 * @param mixed  $check    short-circuit (passed through).
	 * @param int    $user_id  user.
	 * @param string $meta_key key.
	 * @return mixed
	 */
	public function capture_old_balance( $check, $user_id, $meta_key ) {
		if ( 'wps_wallet' === $meta_key && null === $check ) {
			$this->pending_old[ (int) $user_id ] = (float) get_user_meta( $user_id, 'wps_wallet', true );
		}
		return $check;
	}

	/**
	 * A decrease of the balance spends the lots that expire first.
	 *
	 * @param int    $meta_id    meta ID.
	 * @param int    $user_id    user.
	 * @param string $meta_key   key.
	 * @param mixed  $meta_value new value.
	 */
	public function balance_changed( $meta_id, $user_id, $meta_key, $meta_value ) {
		if ( 'wps_wallet' !== $meta_key || ! isset( $this->pending_old[ (int) $user_id ] ) ) {
			return;
		}
		$old = $this->pending_old[ (int) $user_id ];
		unset( $this->pending_old[ (int) $user_id ] );
		$spent = $old - (float) $meta_value;
		if ( $this->internal || $spent <= 0.00001 || ! self::engine_active() ) {
			return;
		}
		$this->consume( (int) $user_id, $spent );
	}

	/**
	 * Reduce the lots of a user by a spent amount, soonest expiry first.
	 *
	 * @param int   $user_id user.
	 * @param float $amount  amount spent.
	 */
	public function consume( $user_id, $amount ) {
		global $wpdb;
		$table = self::table();
		foreach ( $this->active_lots( $user_id ) as $lot ) {
			if ( $amount <= 0.00001 ) {
				break;
			}
			$take      = min( (float) $lot->remaining, $amount );
			$remaining = round( (float) $lot->remaining - $take, 4 );
			$amount   -= $take;
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'remaining' => $remaining,
					'status'    => $remaining <= 0 ? 'consumed' : 'active',
				),
				array( 'id' => $lot->id )
			);
		}
	}

	/*
	|----------------------------------------------------------------------
	| Expiry + reminders.
	|----------------------------------------------------------------------
	*/

	/**
	 * Daily job.
	 */
	public function run_daily() {
		if ( ! self::engine_active() ) {
			return;
		}
		$this->expire_due();
		$this->send_reminders();
	}

	/**
	 * Expire what is left of overdue lots.
	 *
	 * @param int $now timestamp (tests).
	 * @return int lots expired.
	 */
	public function expire_due( $now = null ) {
		global $wpdb;
		$table = self::table();
		$now   = gmdate( 'Y-m-d H:i:s', null === $now ? time() : $now );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$lots  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'active' AND expiry_date <= %s ORDER BY user_id, expiry_date LIMIT 500", $now ) );
		$count = 0;
		foreach ( $lots as $lot ) {
			// Claim the lot so a parallel run can not expire it twice.
			$claimed = $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'expiring' WHERE id = %d AND status = 'active'", $lot->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( 1 !== (int) $claimed ) {
				continue;
			}
			$user_id = (int) $lot->user_id;
			wp_cache_delete( $user_id, 'user_meta' );
			$balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
			$expire  = round( max( 0, min( (float) $lot->remaining, $balance ) ), 4 );
			if ( $expire > 0 ) {
				$this->internal = true;
				update_user_meta( $user_id, 'wps_wallet', round( $balance - $expire, 4 ) );
				$this->internal = false;
				if ( class_exists( 'Wallet_System_For_Woocommerce' ) ) {
					( new Wallet_System_For_Woocommerce() )->insert_transaction_data_in_table(
						array(
							'user_id'            => $user_id,
							'amount'             => $expire,
							'currency'           => (string) get_option( 'woocommerce_currency' ),
							'payment_method'     => __( 'Credit expiry', 'wallet-system-for-woocommerce' ),
							/* translators: %s: credit date. */
							'transaction_type'   => htmlentities( sprintf( __( 'Credit expired (credited %s)', 'wallet-system-for-woocommerce' ), date_i18n( get_option( 'date_format' ), strtotime( $lot->credited_date . ' UTC' ) ) ) ),
							'transaction_type_1' => 'debit',
							'order_id'           => (int) $lot->order_id,
							'note'               => '',
						)
					);
				}
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'status'         => 'expired',
					'remaining'      => 0,
					'expired_amount' => $expire,
					'expired_date'   => current_time( 'mysql', true ),
				),
				array( 'id' => $lot->id )
			);
			++$count;
		}
		return $count;
	}

	/**
	 * Email customers whose credits expire within the reminder window (once per lot).
	 *
	 * @param int $now timestamp (tests).
	 * @return int emails sent.
	 */
	public function send_reminders( $now = null ) {
		global $wpdb;
		$s = self::settings();
		if ( 'on' !== $s['reminder_enable'] || (int) $s['reminder_days'] < 1 ) {
			return 0;
		}
		$now   = null === $now ? time() : $now;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$lots = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'active' AND remaining > 0 AND reminder_sent = 0 AND expiry_date > %s AND expiry_date <= %s ORDER BY user_id, expiry_date", gmdate( 'Y-m-d H:i:s', $now ), gmdate( 'Y-m-d H:i:s', $now + (int) $s['reminder_days'] * DAY_IN_SECONDS ) ) );
		$by   = array();
		foreach ( $lots as $lot ) {
			$by[ (int) $lot->user_id ][] = $lot;
		}
		$sent = 0;
		foreach ( $by as $user_id => $user_lots ) {
			$balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
			$total   = min( $balance, array_sum( wp_list_pluck( $user_lots, 'remaining' ) ) );
			$ids     = implode( ',', array_map( 'intval', wp_list_pluck( $user_lots, 'id' ) ) );
			$wpdb->query( "UPDATE {$table} SET reminder_sent = 1 WHERE id IN ({$ids})" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $total <= 0 ) {
				continue;
			}
			if ( $this->mail_reminder( $user_id, $total, $user_lots[0]->expiry_date ) ) {
				++$sent;
			}
		}
		return $sent;
	}

	/**
	 * Reminder email.
	 *
	 * @param int    $user_id user.
	 * @param float  $amount  amount expiring.
	 * @param string $first   first expiry (UTC).
	 * @return bool
	 */
	private function mail_reminder( $user_id, $amount, $first ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ! is_email( $user->user_email ) ) {
			return false;
		}
		$subject = __( 'Your wallet credit is expiring soon', 'wallet-system-for-woocommerce' );
		$url     = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'wps-wallet' ) : home_url( '/' );
		$body    = '<p>' . esc_html(
			sprintf(
				/* translators: 1: amount, 2: date. */
				__( '%1$s of your wallet balance expires on %2$s. Use it before then so you don\'t lose it.', 'wallet-system-for-woocommerce' ),
				wp_strip_all_tags( wc_price( $amount ) ),
				date_i18n( get_option( 'date_format' ), strtotime( $first . ' UTC' ) )
			)
		) . '</p><p><a href="' . esc_url( $url ) . '">' . esc_html__( 'View your wallet', 'wallet-system-for-woocommerce' ) . '</a></p>';
		/**
		 * Filter the expiry reminder email body.
		 *
		 * @param string $body    html.
		 * @param int    $user_id user.
		 * @param float  $amount  amount.
		 */
		$body = apply_filters( 'wps_wsfw_credit_expiry_reminder_body', $body, $user_id, $amount );
		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			$mailer = WC()->mailer();
			return (bool) $mailer->send( $user->user_email, $subject, $mailer->wrap_message( $subject, $body ) );
		}
		return wp_mail( $user->user_email, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * Amount expiring soon for a user (capped at the balance).
	 *
	 * @param int $user_id user.
	 * @param int $days    window, default from settings.
	 * @return array amount, date (UTC of the first expiry) or empty.
	 */
	public function expiring_soon( $user_id, $days = null ) {
		$days  = null === $days ? (int) self::settings()['expiring_soon_days'] : (int) $days;
		$limit = time() + max( 1, $days ) * DAY_IN_SECONDS;
		$total = 0.0;
		$first = '';
		foreach ( $this->active_lots( $user_id ) as $lot ) {
			if ( strtotime( $lot->expiry_date . ' UTC' ) > $limit ) {
				break;
			}
			$total += (float) $lot->remaining;
			$first  = '' === $first ? $lot->expiry_date : $first;
		}
		$total = min( $total, max( 0, (float) get_user_meta( $user_id, 'wps_wallet', true ) ) );
		return $total > 0 ? array(
			'amount' => $total,
			'date'   => $first,
		) : array();
	}

	/**
	 * "Expiring soon" under the balance on the wallet page.
	 *
	 * @param int $user_id user.
	 */
	public function render_expiring_soon( $user_id ) {
		if ( ! self::engine_active() || ! $user_id ) {
			return;
		}
		$soon = $this->expiring_soon( (int) $user_id );
		if ( ! $soon ) {
			return;
		}
		$amount = apply_filters( 'wps_wsfw_show_converted_price', $soon['amount'] );
		$cur    = apply_filters( 'wps_wsfw_get_current_currency', get_woocommerce_currency() );
		echo '<p class="wps-wsfw-expiring-soon" style="margin-top:6px;font-size:0.9em">' . wp_kses_post(
			sprintf(
				/* translators: 1: amount, 2: date. */
				__( '%1$s expiring soon (first on %2$s)', 'wallet-system-for-woocommerce' ),
				'<strong>' . wc_price( $amount, array( 'currency' => $cur ) ) . '</strong>',
				esc_html( date_i18n( get_option( 'date_format' ), strtotime( $soon['date'] . ' UTC' ) ) )
			)
		) . '</p>';
	}

	/*
	|----------------------------------------------------------------------
	| Recharge bonus.
	|----------------------------------------------------------------------
	*/

	/**
	 * Best matching bonus for a recharge amount.
	 *
	 * @param float $amount recharge.
	 * @return array|null rule + bonus.
	 */
	public static function bonus_for( $amount ) {
		$s = self::settings();
		if ( 'on' !== $s['bonus_enable'] ) {
			return null;
		}
		$best = null;
		foreach ( $s['bonus_rules'] as $rule ) {
			if ( (float) $amount + 0.00001 < (float) $rule['min'] ) {
				continue;
			}
			if ( null === $best || (float) $rule['min'] > (float) $best['min'] ) {
				$best = $rule;
			}
		}
		if ( ! $best ) {
			return null;
		}
		$bonus = 'percent' === $best['type'] ? (float) $amount * (float) $best['value'] / 100 : (float) $best['value'];
		$bonus = round( $bonus, wc_get_price_decimals() );
		return $bonus > 0 ? $best + array( 'bonus' => $bonus ) : null;
	}

	/**
	 * Credit the recharge bonus (once per order).
	 *
	 * @param int   $user_id  user.
	 * @param float $amount   recharge amount.
	 * @param int   $order_id order.
	 * @return float bonus credited.
	 */
	public function apply_recharge_bonus( $user_id, $amount, $order_id ) {
		$rule = self::bonus_for( $amount );
		if ( ! $rule || $user_id <= 0 ) {
			return 0.0;
		}
		$order = $order_id ? wc_get_order( $order_id ) : null;
		if ( $order ) {
			if ( $order->get_meta( '_wps_wsfw_recharge_bonus' ) ) {
				return 0.0;
			}
			$order->update_meta_data( '_wps_wsfw_recharge_bonus', $rule['bonus'] );
			$order->save_meta_data();
		}
		$bonus   = (float) $rule['bonus'];
		$balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
		update_user_meta( $user_id, 'wps_wallet', $balance + $bonus );
		$data = array(
			'user_id'            => $user_id,
			'amount'             => $bonus,
			'currency'           => (string) get_option( 'woocommerce_currency' ),
			'payment_method'     => __( 'Recharge bonus', 'wallet-system-for-woocommerce' ),
			/* translators: %s: order number. */
			'transaction_type'   => htmlentities( $order ? sprintf( __( 'Recharge bonus for order #%s', 'wallet-system-for-woocommerce' ), $order->get_order_number() ) : __( 'Recharge bonus', 'wallet-system-for-woocommerce' ) ),
			'transaction_type_1' => 'credit',
			'credit_source'      => 'recharge_bonus',
			'credit_expiry_days' => absint( $rule['expiry_days'] ),
			'order_id'           => $order_id,
			'note'               => '',
		);
		if ( absint( $rule['expiry_days'] ) < 1 ) {
			$data['credit_expiry'] = 'none';
		}
		if ( class_exists( 'Wallet_System_For_Woocommerce' ) ) {
			( new Wallet_System_For_Woocommerce() )->insert_transaction_data_in_table( $data );
		}
		if ( $order ) {
			/* translators: %s: bonus. */
			$order->add_order_note( sprintf( __( 'Wallet recharge bonus of %s credited.', 'wallet-system-for-woocommerce' ), wp_strip_all_tags( wc_price( $bonus ) ) ) );
		}
		return $bonus;
	}

	/*
	|----------------------------------------------------------------------
	| Addon import.
	|----------------------------------------------------------------------
	*/

	/**
	 * Copy the addon's active credits into the core ledger and mark them migrated there.
	 *
	 * @return int|WP_Error lots imported.
	 */
	public function import_addon() {
		global $wpdb;
		if ( ! self::addon_active() ) {
			return new WP_Error( 'no_addon', __( 'The Rechargeable Products Addon is not active.', 'wallet-system-for-woocommerce' ) );
		}
		$addon = wps_wsfwrpa_get_ledger_table();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $addon ) ) !== $addon ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return new WP_Error( 'no_table', __( 'The addon ledger table was not found.', 'wallet-system-for-woocommerce' ) );
		}
		$this->maybe_install();
		$rows  = $wpdb->get_results( "SELECT * FROM {$addon} WHERE status = 'active'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = 0;
		foreach ( $rows as $row ) {
			$deduct = isset( $row->deduct_amount ) && (float) $row->deduct_amount > 0 ? (float) $row->deduct_amount : (float) $row->amount;
			$id     = $this->add_lot(
				(int) $row->user_id,
				(float) $row->amount,
				$deduct,
				$row->expiry_date,
				'addon',
				array(
					'order_id'      => isset( $row->order_id ) ? $row->order_id : 0,
					'order_item_id' => isset( $row->order_item_id ) ? $row->order_item_id : 0,
					'product_id'    => isset( $row->product_id ) ? $row->product_id : 0,
					'credited_date' => $row->credited_date,
				)
			);
			if ( $id ) {
				$wpdb->update( $addon, array( 'status' => 'migrated' ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				++$count;
			}
		}
		$s                   = self::settings();
		$s['addon_imported'] = 'yes';
		update_option( self::OPTION, $s );
		return $count;
	}

	/**
	 * Handle the "Import addon credits" button.
	 */
	public function maybe_import_addon() {
		if ( empty( $_POST['wps_wsfw_credit_expiry_import'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['wps_wsfw_credit_expiry_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_wsfw_credit_expiry_nonce'] ) ), 'wps_wsfw_credit_expiry' ) ) {
			return;
		}
		$result = $this->import_addon();
		add_action(
			'admin_notices',
			function () use ( $result ) {
				if ( is_wp_error( $result ) ) {
					echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
				} else {
					/* translators: %d: number of credits. */
					echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( '%d addon credits imported. Core now handles credit expiry; you can deactivate the addon\'s expiry.', 'wallet-system-for-woocommerce' ), $result ) ) . '</p></div>';
				}
			}
		);
	}

	/*
	|----------------------------------------------------------------------
	| Admin.
	|----------------------------------------------------------------------
	*/

	/**
	 * Add the settings tab after Wallet Actions.
	 *
	 * @param array $tabs tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$new = array(
			self::TAB => array(
				'title' => esc_html__( 'Credit Expiry & Bonus', 'wallet-system-for-woocommerce' ),
				'name'  => self::TAB,
			),
		);
		$pos = array_search( 'wallet-system-for-woocommerce-wallet-actions', array_keys( $tabs ), true );
		if ( false === $pos ) {
			return $tabs + $new;
		}
		return array_slice( $tabs, 0, $pos + 1, true ) + $new + array_slice( $tabs, $pos + 1, null, true );
	}

	/**
	 * Sanitize posted settings.
	 *
	 * @param array $raw raw.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$raw     = is_array( $raw ) ? $raw : array();
		$current = self::settings();
		$out     = self::defaults();

		$out['enable']             = isset( $raw['enable'] ) && 'on' === $raw['enable'] ? 'on' : '';
		$out['reminder_enable']    = isset( $raw['reminder_enable'] ) && 'on' === $raw['reminder_enable'] ? 'on' : '';
		$out['reminder_days']      = isset( $raw['reminder_days'] ) ? min( 365, absint( $raw['reminder_days'] ) ) : 7;
		$out['expiring_soon_days'] = isset( $raw['expiring_soon_days'] ) ? min( 365, max( 1, absint( $raw['expiring_soon_days'] ) ) ) : 30;
		$out['bonus_enable']       = isset( $raw['bonus_enable'] ) && 'on' === $raw['bonus_enable'] ? 'on' : '';
		$out['addon_imported']     = $current['addon_imported'];
		foreach ( self::SOURCES as $source ) {
			$out['sources'][ $source ] = isset( $raw['sources'][ $source ] ) ? min( 3650, absint( $raw['sources'][ $source ] ) ) : 0;
		}
		$rules = array();
		foreach ( isset( $raw['bonus_rules'] ) && is_array( $raw['bonus_rules'] ) ? $raw['bonus_rules'] : array() as $rule ) {
			$min   = isset( $rule['min'] ) && is_numeric( $rule['min'] ) ? (float) $rule['min'] : -1;
			$value = isset( $rule['value'] ) && is_numeric( $rule['value'] ) ? (float) $rule['value'] : 0;
			$type  = isset( $rule['type'] ) && 'percent' === $rule['type'] ? 'percent' : 'fixed';
			if ( $min < 0 || $value <= 0 ) {
				continue;
			}
			if ( 'percent' === $type ) {
				$value = min( 100, $value );
			}
			$rules[] = array(
				'min'         => $min,
				'type'        => $type,
				'value'       => $value,
				'expiry_days' => isset( $rule['expiry_days'] ) ? min( 3650, absint( $rule['expiry_days'] ) ) : 0,
			);
		}
		usort(
			$rules,
			function ( $a, $b ) {
				return $a['min'] <=> $b['min'];
			}
		);
		$out['bonus_rules'] = $rules;
		return $out;
	}

	/**
	 * Save settings.
	 */
	public function save_settings() {
		if ( empty( $_POST['wps_wsfw_credit_expiry_save'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['wps_wsfw_credit_expiry_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_wsfw_credit_expiry_nonce'] ) ), 'wps_wsfw_credit_expiry' ) ) {
			return;
		}
		$raw = isset( $_POST['wps_wsfw_credit_expiry'] ) ? map_deep( wp_unslash( $_POST['wps_wsfw_credit_expiry'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option( self::OPTION, self::sanitize( $raw ) );
		$this->schedule();
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Credit expiry settings saved.', 'wallet-system-for-woocommerce' ) . '</p></div>';
			}
		);
	}
}

if ( ! function_exists( 'wps_wsfw_credit_ledger_table' ) ) {
	/**
	 * Ledger holding credits with expiry: the core ledger once core handles expiry, else the addon's.
	 *
	 * @return string table name, '' when there is none.
	 */
	function wps_wsfw_credit_ledger_table() {
		if ( Wallet_System_For_Woocommerce_Credit_Expiry::core_allowed() ) {
			return Wallet_System_For_Woocommerce_Credit_Expiry::table();
		}
		return function_exists( 'wps_wsfwrpa_get_ledger_table' ) ? wps_wsfwrpa_get_ledger_table() : '';
	}
}
