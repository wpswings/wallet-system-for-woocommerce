<?php
/**
 * Wallet velocity limits (transfer / withdrawal) and the maximum share of an order payable by wallet.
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
 * Server-side wallet limits.
 *
 * Limits (blank or 0 = no limit):
 * - transfer_per_txn, transfer_daily, transfer_monthly, transfer_count_daily
 * - withdrawal_daily, withdrawal_monthly
 * - max_order_percent: largest share of an order total the wallet may pay.
 *
 * Each limit can be overridden per user role. When a user has several roles with an override,
 * the most generous one wins (0 = no limit).
 */
class Wallet_System_For_Woocommerce_Wallet_Limits {

	const OPTION       = 'wsfw_wallet_limits';
	const TRANSFER_LOG = 'wps_wsfw_transfer_log';
	const GATEWAY_ID   = 'wps_wcb_wallet_payment_gateway';
	const TAB          = 'wallet-system-for-woocommerce-wallet-limits';
	const FEE_ID       = 'via_wallet_partial_payment';

	/**
	 * Instance.
	 *
	 * @var Wallet_System_For_Woocommerce_Wallet_Limits|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return Wallet_System_For_Woocommerce_Wallet_Limits
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	private function __construct() {
		add_filter( 'wps_wsfw_plug_extra_tabs', array( $this, 'add_tab' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );

		// Max % of order payable by wallet.
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ), 30 );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'cap_partial_fee' ), 25 );
		add_action( 'wp_ajax_calculate_amount_after_wallet', array( $this, 'precheck_manual_partial' ), 5 );
		add_action( 'wp_ajax_calculate_amount_total_after_wallet', array( $this, 'precheck_total_partial' ), 5 );
		add_filter( 'wps_wsfw_wallet_gateway_payment_error', array( $this, 'gateway_payment_error' ), 10, 2 );
	}

	/**
	 * Limit keys and their labels.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'transfer_per_txn'     => __( 'Max transfer per transaction', 'wallet-system-for-woocommerce' ),
			'transfer_daily'       => __( 'Max transfer amount per day', 'wallet-system-for-woocommerce' ),
			'transfer_monthly'     => __( 'Max transfer amount per month', 'wallet-system-for-woocommerce' ),
			'transfer_count_daily' => __( 'Max number of transfers per day', 'wallet-system-for-woocommerce' ),
			'withdrawal_daily'     => __( 'Max withdrawal amount per day', 'wallet-system-for-woocommerce' ),
			'withdrawal_monthly'   => __( 'Max withdrawal amount per month', 'wallet-system-for-woocommerce' ),
			'max_order_percent'    => __( 'Max % of order total payable by wallet', 'wallet-system-for-woocommerce' ),
		);
	}

	/**
	 * Stored settings.
	 *
	 * @return array{enable: string, global: array, roles: array}
	 */
	public function get_settings() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'enable' => isset( $s['enable'] ) && 'on' === $s['enable'] ? 'on' : '',
			'global' => isset( $s['global'] ) && is_array( $s['global'] ) ? $s['global'] : array(),
			'roles'  => isset( $s['roles'] ) && is_array( $s['roles'] ) ? $s['roles'] : array(),
		);
	}

	/**
	 * Effective limit for a user, or null when there is none.
	 *
	 * @param int    $user_id user id.
	 * @param string $key     limit key.
	 * @return float|null
	 */
	public function get_limit( $user_id, $key ) {
		$s = $this->get_settings();
		if ( 'on' !== $s['enable'] ) {
			return null;
		}
		$value = isset( $s['global'][ $key ] ) && '' !== $s['global'][ $key ] ? (float) $s['global'][ $key ] : 0.0;

		$user = $user_id ? get_userdata( $user_id ) : false;
		if ( $user ) {
			$overrides = array();
			foreach ( (array) $user->roles as $role ) {
				if ( isset( $s['roles'][ $role ][ $key ] ) && '' !== $s['roles'][ $role ][ $key ] ) {
					$overrides[] = (float) $s['roles'][ $role ][ $key ];
				}
			}
			if ( $overrides ) {
				$value = in_array( 0.0, $overrides, true ) ? 0.0 : max( $overrides );
			}
		}

		if ( 'max_order_percent' === $key && $value >= 100 ) {
			$value = 0.0;
		}
		/**
		 * Filter a wallet limit (0 = no limit).
		 *
		 * @param float  $value   limit.
		 * @param int    $user_id user id.
		 * @param string $key     limit key.
		 */
		$value = (float) apply_filters( 'wps_wsfw_wallet_limit', $value, $user_id, $key );
		return $value > 0 ? $value : null;
	}

	/*
	|--------------------------------------------------------------------------
	| Periods and usage.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Start of today and of this month as UTC timestamps (site timezone boundaries).
	 *
	 * @param int|null $now timestamp.
	 * @return array{day: int, month: int}
	 */
	public static function period_starts( $now = null ) {
		$now   = null === $now ? time() : (int) $now;
		$local = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() );
		return array(
			'day'   => $local->setTime( 0, 0, 0 )->getTimestamp(),
			'month' => $local->setDate( (int) $local->format( 'Y' ), (int) $local->format( 'm' ), 1 )->setTime( 0, 0, 0 )->getTimestamp(),
		);
	}

	/**
	 * Transfer usage for today and this month.
	 *
	 * @param int $user_id user id.
	 * @return array{day_amount: float, day_count: int, month_amount: float}
	 */
	public function transfer_usage( $user_id ) {
		$p     = self::period_starts();
		$usage = array(
			'day_amount'   => 0.0,
			'day_count'    => 0,
			'month_amount' => 0.0,
		);
		foreach ( $this->get_transfer_log( $user_id ) as $entry ) {
			if ( $entry['t'] >= $p['month'] ) {
				$usage['month_amount'] += $entry['a'];
			}
			if ( $entry['t'] >= $p['day'] ) {
				$usage['day_amount'] += $entry['a'];
				++$usage['day_count'];
			}
		}
		return $usage;
	}

	/**
	 * Stored transfer log.
	 *
	 * @param int $user_id user id.
	 * @return array<int, array{t: int, a: float}>
	 */
	private function get_transfer_log( $user_id ) {
		$log = get_user_meta( $user_id, self::TRANSFER_LOG, true );
		$out = array();
		foreach ( is_array( $log ) ? $log : array() as $entry ) {
			if ( isset( $entry['t'], $entry['a'] ) ) {
				$out[] = array(
					't' => (int) $entry['t'],
					'a' => (float) $entry['a'],
				);
			}
		}
		return $out;
	}

	/**
	 * Record a completed transfer (base currency). Entries older than this month are dropped.
	 *
	 * @param int   $user_id user id.
	 * @param float $amount  amount.
	 * @param int   $time    timestamp.
	 */
	public static function record_transfer( $user_id, $amount, $time = null ) {
		$self  = self::instance();
		$month = self::period_starts()['month'];
		$log   = array_filter(
			$self->get_transfer_log( $user_id ),
			function ( $e ) use ( $month ) {
				return $e['t'] >= $month;
			}
		);
		$log[] = array(
			't' => null === $time ? time() : (int) $time,
			'a' => (float) $amount,
		);
		update_user_meta( $user_id, self::TRANSFER_LOG, array_values( $log ) );
	}

	/**
	 * Withdrawal usage (pending + approved requests) for today and this month.
	 *
	 * @param int $user_id user id.
	 * @return array{day_amount: float, month_amount: float}
	 */
	public function withdrawal_usage( $user_id ) {
		$p     = self::period_starts();
		$usage = array(
			'day_amount'   => 0.0,
			'month_amount' => 0.0,
		);
		// Direct query: the withdrawal statuses (pending1, approved) are only registered in wp-admin,
		// and WP_Query ignores unregistered statuses on the front end.
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT p.ID, p.post_date_gmt, am.meta_value AS amount
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} um ON um.post_id = p.ID AND um.meta_key = 'wallet_user_id' AND um.meta_value = %s
				LEFT JOIN {$wpdb->postmeta} am ON am.post_id = p.ID AND am.meta_key = 'wps_wallet_withdrawal_amount'
				WHERE p.post_type = 'wallet_withdrawal' AND p.post_status IN ( 'pending1', 'approved', 'publish' ) AND p.post_date_gmt >= %s",
				(string) $user_id,
				gmdate( 'Y-m-d H:i:s', $p['month'] )
			)
		);
		foreach ( (array) $rows as $row ) {
			$amount = (float) $row->amount;
			$time   = (int) strtotime( $row->post_date_gmt . ' UTC' );
			$usage['month_amount'] += $amount;
			if ( $time >= $p['day'] ) {
				$usage['day_amount'] += $amount;
			}
		}
		return $usage;
	}
	/*
	|--------------------------------------------------------------------------
	| Transfer / withdrawal checks.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Check a transfer or withdrawal against the user's limits.
	 *
	 * @param int    $user_id user id.
	 * @param string $action  'transfer' or 'withdrawal'.
	 * @param float  $amount  amount in base currency.
	 * @return string error message, '' when allowed.
	 */
	public function check( $user_id, $action, $amount ) {
		$amount = (float) $amount;
		if ( $amount <= 0 || ! in_array( $action, array( 'transfer', 'withdrawal' ), true ) ) {
			return '';
		}
		$money = function ( $value ) {
			$value = (float) apply_filters( 'wps_wsfw_show_converted_price', max( 0, $value ) );
			return wp_strip_all_tags( html_entity_decode( wc_price( $value ) ) );
		};

		if ( 'transfer' === $action ) {
			$per_txn = $this->get_limit( $user_id, 'transfer_per_txn' );
			if ( null !== $per_txn && $amount > $per_txn ) {
				/* translators: %s: amount */
				return sprintf( __( 'You can transfer at most %s in a single transfer.', 'wallet-system-for-woocommerce' ), $money( $per_txn ) );
			}
			$usage = $this->transfer_usage( $user_id );
			$count = $this->get_limit( $user_id, 'transfer_count_daily' );
			if ( null !== $count && $usage['day_count'] >= (int) $count ) {
				/* translators: %d: number of transfers */
				return sprintf( _n( 'You have reached the limit of %d transfer per day. Please try again tomorrow.', 'You have reached the limit of %d transfers per day. Please try again tomorrow.', (int) $count, 'wallet-system-for-woocommerce' ), (int) $count );
			}
			$daily = $this->get_limit( $user_id, 'transfer_daily' );
			if ( null !== $daily && $usage['day_amount'] + $amount > $daily ) {
				/* translators: %s: remaining amount */
				return sprintf( __( 'This transfer exceeds your daily transfer limit. You can transfer %s more today.', 'wallet-system-for-woocommerce' ), $money( $daily - $usage['day_amount'] ) );
			}
			$monthly = $this->get_limit( $user_id, 'transfer_monthly' );
			if ( null !== $monthly && $usage['month_amount'] + $amount > $monthly ) {
				/* translators: %s: remaining amount */
				return sprintf( __( 'This transfer exceeds your monthly transfer limit. You can transfer %s more this month.', 'wallet-system-for-woocommerce' ), $money( $monthly - $usage['month_amount'] ) );
			}
			return '';
		}

		$usage = $this->withdrawal_usage( $user_id );
		$daily = $this->get_limit( $user_id, 'withdrawal_daily' );
		if ( null !== $daily && $usage['day_amount'] + $amount > $daily ) {
			/* translators: %s: remaining amount */
			return sprintf( __( 'This request exceeds your daily withdrawal limit. You can withdraw %s more today.', 'wallet-system-for-woocommerce' ), $money( $daily - $usage['day_amount'] ) );
		}
		$monthly = $this->get_limit( $user_id, 'withdrawal_monthly' );
		if ( null !== $monthly && $usage['month_amount'] + $amount > $monthly ) {
			/* translators: %s: remaining amount */
			return sprintf( __( 'This request exceeds your monthly withdrawal limit. You can withdraw %s more this month.', 'wallet-system-for-woocommerce' ), $money( $monthly - $usage['month_amount'] ) );
		}
		return '';
	}

	/*
	|--------------------------------------------------------------------------
	| Max % of order payable by wallet.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Cart total before the wallet discount (items + tax + shipping).
	 *
	 * @param WC_Cart $cart cart.
	 * @return float
	 */
	public function cart_base_total( $cart ) {
		return max( 0.0, (float) $cart->get_cart_contents_total() + (float) $cart->get_cart_contents_tax() + (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax() );
	}

	/**
	 * Largest amount the wallet may pay for the current cart, or null.
	 *
	 * @param WC_Cart|null $cart cart.
	 * @return float|null
	 */
	public function max_wallet_for_cart( $cart = null ) {
		$cart    = $cart ? $cart : ( function_exists( 'WC' ) ? WC()->cart : null );
		$percent = $this->get_limit( get_current_user_id(), 'max_order_percent' );
		if ( null === $percent || ! $cart instanceof WC_Cart ) {
			return null;
		}
		return round( $this->cart_base_total( $cart ) * $percent / 100, wc_get_price_decimals() );
	}

	/**
	 * Hide the full wallet gateway when only part of an order may be paid by wallet.
	 *
	 * @param array $gateways gateways.
	 * @return array
	 */
	public function filter_gateways( $gateways ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}
		if ( isset( $gateways[ self::GATEWAY_ID ] ) && null !== $this->get_limit( get_current_user_id(), 'max_order_percent' ) ) {
			unset( $gateways[ self::GATEWAY_ID ] );
		}
		return $gateways;
	}

	/**
	 * Whether the wallet gateway is withheld by the max % rule (used to keep offering partial payment).
	 *
	 * @return bool
	 */
	public static function gateway_withheld() {
		return null !== self::instance()->get_limit( get_current_user_id(), 'max_order_percent' );
	}

	/**
	 * Cap the "Via wallet" partial-payment fee (core adds it at priority 20).
	 *
	 * @param WC_Cart $cart cart.
	 */
	public function cap_partial_fee( $cart ) {
		$max = $this->max_wallet_for_cart( $cart );
		if ( null === $max ) {
			return;
		}
		$fees = $cart->fees_api()->get_fees();
		if ( ! isset( $fees[ self::FEE_ID ] ) ) {
			return;
		}
		$current = abs( (float) $fees[ self::FEE_ID ]->amount );
		if ( $current <= $max ) {
			return;
		}
		$fees[ self::FEE_ID ]->amount = -1 * $max;
		$fees[ self::FEE_ID ]->total  = -1 * $max;
		$cart->fees_api()->set_fees( $fees );
		if ( WC()->session ) {
			WC()->session->set( 'custom_fee', $max );
			WC()->session->set( 'is_wallet_partial_payment_block', $max );
		}
	}

	/**
	 * Message telling the customer how much wallet they may use.
	 *
	 * @param float $max max amount.
	 * @return string
	 */
	private function percent_message( $max ) {
		$percent = $this->get_limit( get_current_user_id(), 'max_order_percent' );
		/* translators: 1: percent, 2: amount */
		return sprintf( __( 'You can pay up to %1$s%% of this order (%2$s) from your wallet.', 'wallet-system-for-woocommerce' ), wc_format_localized_decimal( $percent ), wp_strip_all_tags( html_entity_decode( wc_price( $max ) ) ) );
	}

	/**
	 * Manual partial amount: reject amounts above the allowed share before core stores them.
	 */
	public function precheck_manual_partial() {
		if ( ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		check_ajax_referer( 'ajax-nonce', 'nonce' );
		$max    = $this->max_wallet_for_cart();
		$amount = isset( $_POST['amount'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['amount'] ) ) : 0;
		if ( null !== $max && $amount > $max ) {
			wp_send_json(
				array(
					'status'  => false,
					'message' => $this->percent_message( $max ),
				)
			);
		}
	}

	/**
	 * Total-pay partial: lower the requested wallet amount to the allowed share.
	 */
	public function precheck_total_partial() {
		if ( ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		check_ajax_referer( 'ajax-nonce', 'nonce' );
		$max = $this->max_wallet_for_cart();
		if ( null !== $max && isset( $_POST['wallet_amount'] ) && (float) sanitize_text_field( wp_unslash( $_POST['wallet_amount'] ) ) > $max ) {
			$_POST['wallet_amount'] = (string) $max;
		}
	}

	/**
	 * Block full wallet payment in the gateway when only part of the order may be paid by wallet.
	 *
	 * @param string   $error error.
	 * @param WC_Order $order order.
	 * @return string
	 */
	public function gateway_payment_error( $error, $order ) {
		if ( '' !== $error || ! $order instanceof WC_Order ) {
			return $error;
		}
		$percent = $this->get_limit( $order->get_customer_id(), 'max_order_percent' );
		if ( null !== $percent && (float) $order->get_total() > 0 ) {
			/* translators: %s: percent */
			return sprintf( __( 'Only %s%% of an order can be paid from the wallet. Please choose another payment method; you can still use your wallet for part of the order.', 'wallet-system-for-woocommerce' ), wc_format_localized_decimal( $percent ) );
		}
		return $error;
	}

	/*
	|--------------------------------------------------------------------------
	| Admin.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Add the "Wallet Limits" tab after General.
	 *
	 * @param array $tabs tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$new = array(
			self::TAB => array(
				'title' => esc_html__( 'Wallet Limits', 'wallet-system-for-woocommerce' ),
				'name'  => self::TAB,
			),
		);
		$pos = array_search( 'wallet-system-for-woocommerce-general', array_keys( $tabs ), true );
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
	public function sanitize( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$clean = function ( $values ) {
			$out = array();
			foreach ( array_keys( self::fields() ) as $key ) {
				$v = isset( $values[ $key ] ) ? trim( (string) $values[ $key ] ) : '';
				if ( '' === $v || ! is_numeric( $v ) ) {
					$out[ $key ] = '';
					continue;
				}
				$v = max( 0, (float) $v );
				if ( 'transfer_count_daily' === $key ) {
					$v = (int) floor( $v );
				} elseif ( 'max_order_percent' === $key ) {
					$v = min( 100, $v );
				}
				$out[ $key ] = (string) $v;
			}
			return $out;
		};
		$roles = array();
		foreach ( isset( $raw['roles'] ) && is_array( $raw['roles'] ) ? $raw['roles'] : array() as $role => $values ) {
			$role = sanitize_key( $role );
			if ( '' === $role || ! wp_roles()->is_role( $role ) ) {
				continue;
			}
			$values = $clean( $values );
			if ( array_filter( $values, 'strlen' ) ) {
				$roles[ $role ] = $values;
			}
		}
		return array(
			'enable' => isset( $raw['enable'] ) && 'on' === $raw['enable'] ? 'on' : '',
			'global' => $clean( isset( $raw['global'] ) ? $raw['global'] : array() ),
			'roles'  => $roles,
		);
	}

	/**
	 * Save tab settings.
	 */
	public function save_settings() {
		if ( empty( $_POST['wps_wsfw_wallet_limits_save'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['wps_wsfw_wallet_limits_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_wsfw_wallet_limits_nonce'] ) ), 'wps_wsfw_wallet_limits' ) ) {
			return;
		}
		$raw = isset( $_POST['wsfw_wallet_limits'] ) ? map_deep( wp_unslash( $_POST['wsfw_wallet_limits'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option( self::OPTION, $this->sanitize( $raw ) );
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Wallet limits saved.', 'wallet-system-for-woocommerce' ) . '</p></div>';
			}
		);
	}
}
