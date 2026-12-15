<?php
/**
 * Admin audit log for wallet changes.
 *
 * Records which admin changed what: wallet credits / debits (single, bulk, CSV import),
 * withdrawal decisions, wallet restriction, KYC decisions and plugin settings changes.
 * Entries are written from the underlying data changes (user meta, post status, options)
 * so every admin code path is covered without touching it, and the request that caused
 * the change gives the entry its action and note.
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
 * Admin audit log.
 */
class Wallet_System_For_Woocommerce_Audit_Log {

	const DB_VERSION        = '1.0.0';
	const DB_VERSION_OPTION = 'wps_wsfw_audit_log_db_version';
	const RETENTION_OPTION  = 'wps_wsfw_audit_log_retention_months';
	const CRON_HOOK         = 'wps_wsfw_audit_log_cleanup';
	const TAB               = 'wallet-system-for-woocommerce-audit-log';
	const PER_PAGE          = 20;

	/**
	 * Instance.
	 *
	 * @var Wallet_System_For_Woocommerce_Audit_Log|null
	 */
	private static $instance = null;

	/**
	 * Request context (action / note), detected before the request handlers run.
	 *
	 * @var array|null
	 */
	private $context = null;

	/**
	 * Balance before the pending change, per user.
	 *
	 * @var array
	 */
	private $pending_old = array();

	/**
	 * Settings changed during this request: option => [old, new].
	 *
	 * @var array
	 */
	private $settings_changes = array();

	/**
	 * Withdrawal requests whose balance change was already logged in this request.
	 *
	 * @var array
	 */
	private $logged_withdrawals = array();

	/**
	 * Get the instance.
	 *
	 * @return Wallet_System_For_Woocommerce_Audit_Log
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
		add_action( 'admin_init', array( $this, 'detect_context' ), 0 );
		add_action( 'rest_api_init', array( $this, 'detect_context' ), 0 );

		// Wallet balance, restriction and KYC changes.
		add_filter( 'update_user_metadata', array( $this, 'capture_old_meta' ), 999, 3 );
		add_filter( 'add_user_metadata', array( $this, 'capture_old_meta' ), 999, 3 );
		add_action( 'updated_user_meta', array( $this, 'meta_changed' ), 10, 4 );
		add_action( 'added_user_meta', array( $this, 'meta_changed' ), 10, 4 );
		add_action( 'deleted_user_meta', array( $this, 'meta_deleted' ), 10, 3 );

		// Withdrawal decisions without a balance change (rejections, status edits).
		add_action( 'transition_post_status', array( $this, 'withdrawal_status_changed' ), 10, 3 );

		// Settings changes, written as one entry per request.
		add_action( 'updated_option', array( $this, 'option_updated' ), 10, 3 );
		add_action( 'added_option', array( $this, 'option_added' ), 10, 2 );
		add_action( 'shutdown', array( $this, 'flush_settings_changes' ) );

		// Retention.
		add_action( self::CRON_HOOK, array( $this, 'purge_old_entries' ) );
		add_action( 'admin_init', array( $this, 'schedule_cleanup' ) );

		// Admin screen.
		add_filter( 'wps_wsfw_plug_extra_tabs', array( $this, 'add_tab' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
		add_action( 'admin_post_wps_wsfw_export_audit_log', array( $this, 'export_csv' ) );

		// Other code (e.g. Pro modules) can write entries.
		add_action( 'wps_wsfw_audit_log_record', array( $this, 'record' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wps_wsfw_wallet_audit_log';
	}

	/**
	 * Create / upgrade the table.
	 */
	public function maybe_install() {
		if ( get_option( self::DB_VERSION_OPTION ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				admin_id bigint(20) unsigned NOT NULL DEFAULT 0,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				action varchar(40) NOT NULL DEFAULT '',
				old_balance decimal(20,4) NULL DEFAULT NULL,
				new_balance decimal(20,4) NULL DEFAULT NULL,
				amount decimal(20,4) NULL DEFAULT NULL,
				note text NULL,
				details longtext NULL,
				ip varchar(45) NOT NULL DEFAULT '',
				created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				KEY admin_id (admin_id),
				KEY user_id (user_id),
				KEY action (action),
				KEY created_at (created_at)
			) {$charset};"
		);
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Labels of the logged actions.
	 *
	 * @return array
	 */
	public static function actions() {
		return array(
			'credit'              => __( 'Credit', 'wallet-system-for-woocommerce' ),
			'debit'               => __( 'Debit', 'wallet-system-for-woocommerce' ),
			'bulk_credit'         => __( 'Bulk credit', 'wallet-system-for-woocommerce' ),
			'bulk_debit'          => __( 'Bulk debit', 'wallet-system-for-woocommerce' ),
			'import_credit'       => __( 'CSV import credit', 'wallet-system-for-woocommerce' ),
			'import_debit'        => __( 'CSV import debit', 'wallet-system-for-woocommerce' ),
			'withdrawal_approved' => __( 'Withdrawal approved', 'wallet-system-for-woocommerce' ),
			'withdrawal_rejected' => __( 'Withdrawal rejected', 'wallet-system-for-woocommerce' ),
			'withdrawal_pending'  => __( 'Withdrawal set to pending', 'wallet-system-for-woocommerce' ),
			'refund'              => __( 'Refund to wallet', 'wallet-system-for-woocommerce' ),
			'restrict'            => __( 'Wallet restricted', 'wallet-system-for-woocommerce' ),
			'unrestrict'          => __( 'Wallet unrestricted', 'wallet-system-for-woocommerce' ),
			'kyc_approved'        => __( 'KYC approved', 'wallet-system-for-woocommerce' ),
			'kyc_rejected'        => __( 'KYC rejected', 'wallet-system-for-woocommerce' ),
			'kyc_pending'         => __( 'KYC set to pending', 'wallet-system-for-woocommerce' ),
			'settings_change'     => __( 'Settings change', 'wallet-system-for-woocommerce' ),
		);
	}

	/**
	 * Whether the current user is an admin who can manage wallets.
	 *
	 * @return bool
	 */
	private function actor_is_admin() {
		return is_user_logged_in() && ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ) );
	}

	/**
	 * Whether this request is an admin one (wp-admin, admin-ajax, admin-post or REST).
	 *
	 * @return bool
	 */
	private function in_admin_request() {
		if ( wp_doing_cron() ) {
			return false;
		}
		return is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/**
	 * Work out what the request is doing before its handler runs (some handlers unset their POST keys).
	 */
	public function detect_context() {
		if ( null !== $this->context ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- read-only labelling; each handler verifies its own nonce.
		$post   = wp_unslash( $_POST );
		$ajax   = wp_doing_ajax() && isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		// phpcs:enable
		$text   = function ( $key ) use ( $post ) {
			return isset( $post[ $key ] ) && is_scalar( $post[ $key ] ) ? sanitize_textarea_field( (string) $post[ $key ] ) : '';
		};
		$action = '';
		$note   = '';

		if ( ! empty( $post['import_wallets'] ) ) {
			$action = 'import';
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$file = isset( $_FILES['import_wallet_for_users']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['import_wallet_for_users']['name'] ) ) : '';
			/* translators: %s: CSV file name. */
			$note = $file ? sprintf( __( 'CSV import: %s', 'wallet-system-for-woocommerce' ), $file ) : __( 'CSV import', 'wallet-system-for-woocommerce' );
		} elseif ( ! empty( $post['confirm_updatewallet'] ) ) {
			$action = 'bulk';
			$note   = $text( 'wsfw_wallet_transaction_details_for_users' );
		} elseif ( ! empty( $post['update_wallet'] ) ) {
			$action = 'single';
			$note   = $text( 'wps_wallet-edit-popup-transaction-detail' );
		} elseif ( 'change_wallet_withdrawan_status' === $ajax ) {
			$action = 'withdrawal';
			$id     = isset( $post['withdrawal_id'] ) ? absint( $post['withdrawal_id'] ) : 0;
			/* translators: %d: withdrawal request ID. */
			$note = sprintf( __( 'Withdrawal request #%d', 'wallet-system-for-woocommerce' ), $id );
		} elseif ( in_array( $ajax, array( 'wps_wallet_order_refund_action', 'wps_wallet_refund_partial_payment' ), true ) ) {
			$action = 'refund';
			$id     = isset( $post['order_id'] ) ? absint( $post['order_id'] ) : 0;
			/* translators: %d: order ID. */
			$note = $id ? sprintf( __( 'Order #%d', 'wallet-system-for-woocommerce' ), $id ) : '';
		} elseif ( 'wps_update_kyc_status' === $ajax ) {
			$action = 'kyc';
			$note   = $text( 'remark' );
		}

		$this->context = array(
			'action' => $action,
			'note'   => $note,
			'source' => $ajax,
		);
	}

	/**
	 * Context, detected on demand when admin_init has not run (e.g. REST, tests).
	 *
	 * @return array
	 */
	private function context() {
		if ( null === $this->context ) {
			$this->detect_context();
		}
		return $this->context;
	}

	/**
	 * Remember the balance before it changes.
	 *
	 * @param mixed  $check    short-circuit value (passed through).
	 * @param int    $user_id  user ID.
	 * @param string $meta_key meta key.
	 * @return mixed
	 */
	public function capture_old_meta( $check, $user_id, $meta_key ) {
		if ( 'wps_wallet' === $meta_key && null === $check ) {
			$this->pending_old[ (int) $user_id ] = (float) get_user_meta( $user_id, 'wps_wallet', true );
		}
		return $check;
	}

	/**
	 * A user meta value was added or changed.
	 *
	 * @param int    $meta_id    meta ID.
	 * @param int    $user_id    user ID.
	 * @param string $meta_key   meta key.
	 * @param mixed  $meta_value new value.
	 */
	public function meta_changed( $meta_id, $user_id, $meta_key, $meta_value ) {
		if ( ! in_array( $meta_key, array( 'wps_wallet', 'user_restriction_for_wallet', 'key_verification_status' ), true ) ) {
			return;
		}
		if ( ! $this->in_admin_request() || ! $this->actor_is_admin() ) {
			return;
		}
		$user_id = (int) $user_id;
		$ctx     = $this->context();

		if ( 'wps_wallet' === $meta_key ) {
			$old = isset( $this->pending_old[ $user_id ] ) ? $this->pending_old[ $user_id ] : 0.0;
			unset( $this->pending_old[ $user_id ] );
			$new = (float) $meta_value;
			if ( abs( $new - $old ) < 0.00001 ) {
				return;
			}
			// An admin's own wallet changing as a side effect of shopping is not an admin action.
			if ( '' === $ctx['action'] && get_current_user_id() === $user_id ) {
				return;
			}
			$dir    = $new > $old ? 'credit' : 'debit';
			$action = $dir;
			$note   = $ctx['note'];
			switch ( $ctx['action'] ) {
				case 'bulk':
					$action = 'bulk_' . $dir;
					break;
				case 'import':
					$action = 'import_' . $dir;
					break;
				case 'withdrawal':
					$action = 'withdrawal_approved';
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the handler.
					$this->logged_withdrawals[ isset( $_POST['withdrawal_id'] ) ? absint( wp_unslash( $_POST['withdrawal_id'] ) ) : 0 ] = true;
					break;
				case 'refund':
					$action = 'refund';
					break;
				case '':
					if ( '' === $note && '' !== $ctx['source'] ) {
						/* translators: %s: request action name. */
						$note = sprintf( __( 'Changed by admin request: %s', 'wallet-system-for-woocommerce' ), $ctx['source'] );
					}
					break;
			}
			$this->record(
				array(
					'user_id'     => $user_id,
					'action'      => $action,
					'old_balance' => $old,
					'new_balance' => $new,
					'note'        => $note,
				)
			);
			return;
		}

		$balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
		if ( 'user_restriction_for_wallet' === $meta_key ) {
			$this->record(
				array(
					'user_id'     => $user_id,
					'action'      => 'restrict',
					'old_balance' => $balance,
					'new_balance' => $balance,
				)
			);
			return;
		}

		// KYC.
		if ( in_array( $meta_value, array( 'approved', 'rejected', 'pending' ), true ) ) {
			$this->record(
				array(
					'user_id'     => $user_id,
					'action'      => 'kyc_' . $meta_value,
					'old_balance' => $balance,
					'new_balance' => $balance,
					'note'        => 'kyc' === $ctx['action'] ? $ctx['note'] : '',
				)
			);
		}
	}

	/**
	 * A user meta value was deleted.
	 *
	 * @param array  $meta_ids meta IDs.
	 * @param int    $user_id  user ID.
	 * @param string $meta_key meta key.
	 */
	public function meta_deleted( $meta_ids, $user_id, $meta_key ) {
		if ( 'user_restriction_for_wallet' !== $meta_key || empty( $meta_ids ) ) {
			return;
		}
		if ( ! $this->in_admin_request() || ! $this->actor_is_admin() ) {
			return;
		}
		$balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
		$this->record(
			array(
				'user_id'     => (int) $user_id,
				'action'      => 'unrestrict',
				'old_balance' => $balance,
				'new_balance' => $balance,
			)
		);
	}

	/**
	 * A withdrawal request changed status.
	 *
	 * @param string  $new_status new status.
	 * @param string  $old_status old status.
	 * @param WP_Post $post       post.
	 */
	public function withdrawal_status_changed( $new_status, $old_status, $post ) {
		if ( empty( $post->post_type ) || 'wallet_withdrawal' !== $post->post_type || $new_status === $old_status ) {
			return;
		}
		$map = array(
			'approved' => 'withdrawal_approved',
			'rejected' => 'withdrawal_rejected',
			'pending1' => 'withdrawal_pending',
		);
		if ( ! isset( $map[ $new_status ] ) || 'new' === $old_status || 'auto-draft' === $old_status ) {
			return;
		}
		if ( ! $this->in_admin_request() || ! $this->actor_is_admin() ) {
			return;
		}
		if ( 'approved' === $new_status && ! empty( $this->logged_withdrawals[ (int) $post->ID ] ) ) {
			return; // Already logged with the balance change.
		}
		$user_id = absint( get_post_meta( $post->ID, 'wallet_user_id', true ) );
		$balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
		$this->record(
			array(
				'user_id'     => $user_id,
				'action'      => $map[ $new_status ],
				'old_balance' => $balance,
				'new_balance' => $balance,
				'amount'      => (float) get_post_meta( $post->ID, 'wps_wallet_withdrawal_amount', true ),
				/* translators: 1: withdrawal request ID, 2: previous status. */
				'note'        => sprintf( __( 'Withdrawal request #%1$d (was %2$s)', 'wallet-system-for-woocommerce' ), $post->ID, $old_status ),
			)
		);
	}

	/**
	 * Whether a changed option is a wallet setting worth logging.
	 *
	 * @param string $option option name.
	 * @return bool
	 */
	private function is_tracked_option( $option ) {
		if ( ! preg_match( '/^(wps_wsfw_|wsfw_|wps_wallet_|wps_sfw_wallet)/', $option ) ) {
			return false;
		}
		/**
		 * Options that change as a side effect of admin actions and are not settings.
		 *
		 * @param array $ignored option names (exact) or prefixes ending in *.
		 */
		$ignored = apply_filters(
			'wps_wsfw_audit_log_ignored_options',
			array(
				self::DB_VERSION_OPTION,
				'wsfw_wallet_action_for_users',
				'wsfw_wallet_amount_for_users',
				'wps_wsfw_notice*',
				'wps_wsfw_*_last_*',
				'wps_wsfw_onboarding*',
				'wps_wsfw_*cron*',
				'wps_wsfw_*version*',
			)
		);
		foreach ( (array) $ignored as $pattern ) {
			$regex = '/^' . str_replace( '\*', '.*', preg_quote( (string) $pattern, '/' ) ) . '$/';
			if ( preg_match( $regex, $option ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * An option changed.
	 *
	 * @param string $option    option name.
	 * @param mixed  $old_value old value.
	 * @param mixed  $value     new value.
	 */
	public function option_updated( $option, $old_value, $value ) {
		if ( ! $this->is_tracked_option( $option ) || ! $this->in_admin_request() || ! $this->actor_is_admin() ) {
			return;
		}
		// Options written while crediting / debiting wallets etc. are side effects, not settings.
		$ctx = $this->context();
		if ( '' !== $ctx['action'] ) {
			return;
		}
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			return;
		}
		if ( maybe_serialize( $old_value ) === maybe_serialize( $value ) ) {
			return;
		}
		$first                              = isset( $this->settings_changes[ $option ] ) ? $this->settings_changes[ $option ][0] : $old_value;
		$this->settings_changes[ $option ] = array( $first, $value );
	}

	/**
	 * An option was added.
	 *
	 * @param string $option option name.
	 * @param mixed  $value  value.
	 */
	public function option_added( $option, $value ) {
		$this->option_updated( $option, null, $value );
	}

	/**
	 * Write the settings changes of this request as one entry.
	 */
	public function flush_settings_changes() {
		if ( empty( $this->settings_changes ) ) {
			return;
		}
		$changes                = $this->settings_changes;
		$this->settings_changes = array();
		$names                  = array_keys( $changes );
		$shown                  = array_slice( $names, 0, 8 );
		$note                   = implode( ', ', $shown );
		if ( count( $names ) > count( $shown ) ) {
			/* translators: %d: number of further settings. */
			$note .= ' ' . sprintf( __( '(+%d more)', 'wallet-system-for-woocommerce' ), count( $names ) - count( $shown ) );
		}
		$details = array();
		foreach ( $changes as $name => $pair ) {
			$details[ $name ] = array(
				'old' => $this->short_value( $pair[0] ),
				'new' => $this->short_value( $pair[1] ),
			);
		}
		$this->record(
			array(
				'user_id' => 0,
				'action'  => 'settings_change',
				'note'    => $note,
				'details' => $details,
			)
		);
	}

	/**
	 * A value shortened for the log.
	 *
	 * @param mixed $value value.
	 * @return string
	 */
	private function short_value( $value ) {
		$value = is_scalar( $value ) || null === $value ? (string) $value : wp_json_encode( $value );
		return strlen( $value ) > 500 ? substr( $value, 0, 500 ) . '…' : $value;
	}

	/**
	 * Client IP.
	 *
	 * @return string
	 */
	private function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Filter the IP stored with audit entries (e.g. to read a trusted proxy header).
		 *
		 * @param string $ip IP address.
		 */
		$ip = apply_filters( 'wps_wsfw_audit_log_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * Write an entry.
	 *
	 * @param array $entry user_id, action, old_balance, new_balance, amount, note, details, admin_id.
	 * @return int|false entry ID.
	 */
	public function record( $entry ) {
		global $wpdb;
		$entry = wp_parse_args(
			(array) $entry,
			array(
				'admin_id'    => get_current_user_id(),
				'user_id'     => 0,
				'action'      => '',
				'old_balance' => null,
				'new_balance' => null,
				'amount'      => null,
				'note'        => '',
				'details'     => null,
			)
		);
		if ( '' === $entry['action'] ) {
			return false;
		}
		if ( null === $entry['amount'] && null !== $entry['old_balance'] && null !== $entry['new_balance'] ) {
			$entry['amount'] = abs( (float) $entry['new_balance'] - (float) $entry['old_balance'] );
		}
		$this->maybe_install();
		$row = array(
			'admin_id'    => absint( $entry['admin_id'] ),
			'user_id'     => absint( $entry['user_id'] ),
			'action'      => substr( sanitize_key( $entry['action'] ), 0, 40 ),
			'old_balance' => null === $entry['old_balance'] ? null : round( (float) $entry['old_balance'], 4 ),
			'new_balance' => null === $entry['new_balance'] ? null : round( (float) $entry['new_balance'], 4 ),
			'amount'      => null === $entry['amount'] ? null : round( (float) $entry['amount'], 4 ),
			'note'        => sanitize_textarea_field( (string) $entry['note'] ),
			'details'     => null === $entry['details'] ? null : wp_json_encode( $entry['details'] ),
			'ip'          => $this->ip(),
			'created_at'  => current_time( 'mysql', true ),
		);
		// wpdb::insert writes NULL for null values.
		$ok = $wpdb->insert( self::table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Retention in months (0 = keep forever).
	 *
	 * @return int
	 */
	public static function retention_months() {
		return max( 0, (int) get_option( self::RETENTION_OPTION, 12 ) );
	}

	/**
	 * Schedule the daily cleanup.
	 */
	public function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Delete entries older than the retention period.
	 *
	 * @return int rows deleted.
	 */
	public function purge_old_entries() {
		$months = self::retention_months();
		if ( $months < 1 ) {
			return 0;
		}
		global $wpdb;
		$cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) );
		$table  = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
	}

	/**
	 * Read the list filters from the request.
	 *
	 * @param array $source request data.
	 * @return array
	 */
	public static function filters_from( $source ) {
		$get = function ( $key ) use ( $source ) {
			return isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $source[ $key ] ) ) : '';
		};
		$date = function ( $value ) {
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		};
		$action = sanitize_key( $get( 'audit_action' ) );
		return array(
			'admin'  => absint( $get( 'audit_admin' ) ),
			'user'   => $get( 'audit_user' ),
			'action' => isset( self::actions()[ $action ] ) ? $action : '',
			'from'   => $date( $get( 'audit_from' ) ),
			'to'     => $date( $get( 'audit_to' ) ),
		);
	}

	/**
	 * WHERE clause for the filters.
	 *
	 * @param array $filters filters.
	 * @return string prepared SQL (starts with WHERE 1=1).
	 */
	private static function where( $filters ) {
		global $wpdb;
		$sql = 'WHERE 1=1';
		if ( ! empty( $filters['admin'] ) ) {
			$sql .= $wpdb->prepare( ' AND admin_id = %d', $filters['admin'] );
		}
		if ( '' !== $filters['user'] ) {
			$ids = array();
			if ( ctype_digit( $filters['user'] ) ) {
				$ids[] = (int) $filters['user'];
			}
			$found = get_users(
				array(
					'search'         => '*' . $filters['user'] . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
					'fields'         => 'ID',
					'number'         => 200,
				)
			);
			$ids = array_unique( array_merge( $ids, array_map( 'intval', $found ) ) );
			$sql .= empty( $ids ) ? ' AND 1=0' : ' AND user_id IN (' . implode( ',', $ids ) . ')';
		}
		if ( '' !== $filters['action'] ) {
			$sql .= $wpdb->prepare( ' AND action = %s', $filters['action'] );
		}
		// Dates are picked in the site timezone; rows are stored in UTC.
		if ( '' !== $filters['from'] ) {
			$sql .= $wpdb->prepare( ' AND created_at >= %s', get_gmt_from_date( $filters['from'] . ' 00:00:00' ) );
		}
		if ( '' !== $filters['to'] ) {
			$sql .= $wpdb->prepare( ' AND created_at <= %s', get_gmt_from_date( $filters['to'] . ' 23:59:59' ) );
		}
		return $sql;
	}

	/**
	 * Query entries.
	 *
	 * @param array $filters filters.
	 * @param int   $page    page (1-based); 0 = all rows.
	 * @return array [ rows, total ]
	 */
	public static function query( $filters, $page = 1 ) {
		global $wpdb;
		$table = self::table();
		$where = self::where( $filters );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared above.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" );
		$limit = $page > 0 ? $wpdb->prepare( ' LIMIT %d OFFSET %d', self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE ) : '';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY created_at DESC, id DESC{$limit}" );
		// phpcs:enable
		return array( $rows ? $rows : array(), $total );
	}

	/**
	 * Admins that appear in the log.
	 *
	 * @return array id => name
	 */
	public static function logged_admins() {
		global $wpdb;
		$table = self::table();
		$ids   = $wpdb->get_col( "SELECT DISTINCT admin_id FROM {$table} WHERE admin_id > 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( $ids as $id ) {
			$out[ (int) $id ] = self::user_label( (int) $id );
		}
		asort( $out );
		return $out;
	}

	/**
	 * A user's display label.
	 *
	 * @param int $user_id user ID.
	 * @return string
	 */
	public static function user_label( $user_id ) {
		if ( ! $user_id ) {
			return '—';
		}
		$user = get_userdata( $user_id );
		/* translators: %d: user ID. */
		return $user ? $user->display_name . ' (' . $user->user_email . ')' : sprintf( __( 'Deleted user #%d', 'wallet-system-for-woocommerce' ), $user_id );
	}

	/**
	 * Local time of a row.
	 *
	 * @param string $gmt UTC datetime.
	 * @return string
	 */
	public static function local_time( $gmt ) {
		return get_date_from_gmt( $gmt, 'Y-m-d H:i:s' );
	}

	/**
	 * Add the "Audit Log" admin tab.
	 *
	 * @param array $tabs tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs[ self::TAB ] = array(
			'title' => esc_html__( 'Audit Log', 'wallet-system-for-woocommerce' ),
			'name'  => self::TAB,
		);
		return $tabs;
	}

	/**
	 * Save the retention setting.
	 */
	public function save_settings() {
		if ( empty( $_POST['wps_wsfw_audit_log_save'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['wps_wsfw_audit_log_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_wsfw_audit_log_nonce'] ) ), 'wps_wsfw_audit_log' ) ) {
			return;
		}
		$months = isset( $_POST['wps_wsfw_audit_log_retention'] ) ? absint( wp_unslash( $_POST['wps_wsfw_audit_log_retention'] ) ) : 12;
		update_option( self::RETENTION_OPTION, min( 120, $months ) );
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Audit log retention saved.', 'wallet-system-for-woocommerce' ) . '</p></div>';
			}
		);
	}

	/**
	 * A CSV cell that spreadsheet apps will not run as a formula.
	 *
	 * @param mixed $value value.
	 * @return string
	 */
	private static function csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $value ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * CSV rows for the filters.
	 *
	 * @param array $filters filters.
	 * @return array
	 */
	public static function csv_rows( $filters ) {
		list( $rows ) = self::query( $filters, 0 );
		$labels       = self::actions();
		$out          = array(
			array( 'ID', 'Date', 'Admin ID', 'Admin', 'User ID', 'User', 'Action', 'Old balance', 'New balance', 'Amount', 'Note', 'Details', 'IP' ),
		);
		foreach ( $rows as $row ) {
			$out[] = array_map(
				array( __CLASS__, 'csv_cell' ),
				array(
					$row->id,
					self::local_time( $row->created_at ),
					$row->admin_id,
					self::user_label( (int) $row->admin_id ),
					$row->user_id,
					$row->user_id ? self::user_label( (int) $row->user_id ) : '',
					isset( $labels[ $row->action ] ) ? $labels[ $row->action ] : $row->action,
					$row->old_balance,
					$row->new_balance,
					$row->amount,
					$row->note,
					$row->details,
					$row->ip,
				)
			);
		}
		return $out;
	}

	/**
	 * Download the filtered log as CSV.
	 */
	public function export_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wallet-system-for-woocommerce' ), 403 );
		}
		check_admin_referer( 'wps_wsfw_export_audit_log' );
		$rows = self::csv_rows( self::filters_from( $_GET ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wallet-audit-log-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		foreach ( $rows as $row ) {
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
