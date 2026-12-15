<?php
/**
 * Multi-step setup wizard for the basic wallet configuration.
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
 * Setup wizard.
 *
 * Walks a store owner through the settings a wallet needs to work:
 * 1. Basics   – enable wallet (and its payment method), recharge, partial payment, refund to wallet.
 * 2. Security – KYC, transfer / withdrawal limits, max % of an order payable by wallet, withdrawal email.
 * 3. Rewards  – cashback, signup bonus, daily visit reward.
 * 4. Ready    – summary with links to the full settings tabs.
 *
 * Every step writes the same options the regular settings tabs use, so both stay in sync.
 * Steps are saved server-side (nonce + manage_woocommerce) and work without JavaScript.
 */
class Wallet_System_For_Woocommerce_Setup_Wizard {

	const PAGE               = 'wps-wsfw-setup-wizard';
	const STATUS_OPTION      = 'wps_wsfw_setup_wizard_status';
	const REDIRECT_TRANSIENT = 'wps_wsfw_setup_wizard_redirect';
	const CAPABILITY         = 'manage_woocommerce';
	const SETTINGS_PAGE      = 'wallet_system_for_woocommerce_menu';
	const GATEWAY_OPTION     = 'woocommerce_wps_wcb_wallet_payment_gateway_settings';

	/**
	 * Instance.
	 *
	 * @var Wallet_System_For_Woocommerce_Setup_Wizard|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return Wallet_System_For_Woocommerce_Setup_Wizard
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
		add_action( 'admin_menu', array( $this, 'register_page' ), 99 );
		add_action( 'admin_init', array( $this, 'maybe_redirect_after_activation' ), 5 );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_notices', array( $this, 'setup_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Called from the plugin activation hook: open the wizard once, unless it was already finished.
	 */
	public static function on_activation() {
		if ( '' === (string) get_option( self::STATUS_OPTION, '' ) ) {
			set_transient( self::REDIRECT_TRANSIENT, 1, 60 );
		}
	}

	/**
	 * Wizard steps.
	 *
	 * @return array slug => label.
	 */
	public static function steps() {
		return array(
			'basics'   => __( 'Basics', 'wallet-system-for-woocommerce' ),
			'security' => __( 'Security & Limits', 'wallet-system-for-woocommerce' ),
			'rewards'  => __( 'Rewards', 'wallet-system-for-woocommerce' ),
			'ready'    => __( 'Ready', 'wallet-system-for-woocommerce' ),
		);
	}

	/**
	 * Wizard URL.
	 *
	 * @param string $step step slug.
	 * @return string
	 */
	public static function url( $step = '' ) {
		$args = array( 'page' => self::PAGE );
		if ( '' !== $step ) {
			$args['step'] = $step;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Settings tab URL.
	 *
	 * @param string $tab tab name.
	 * @return string
	 */
	public static function tab_url( $tab ) {
		return add_query_arg(
			array(
				'page'     => self::SETTINGS_PAGE,
				'wsfw_tab' => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Current step from the request.
	 *
	 * @return string
	 */
	public function current_step() {
		$steps = self::steps();
		$step  = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		return isset( $steps[ $step ] ) ? $step : (string) key( $steps );
	}

	/**
	 * Step after the given one.
	 *
	 * @param string $step step slug.
	 * @return string
	 */
	public function next_step( $step ) {
		$keys = array_keys( self::steps() );
		$pos  = array_search( $step, $keys, true );
		return ( false !== $pos && isset( $keys[ $pos + 1 ] ) ) ? $keys[ $pos + 1 ] : 'ready';
	}

	/**
	 * Step before the given one.
	 *
	 * @param string $step step slug.
	 * @return string
	 */
	public function previous_step( $step ) {
		$keys = array_keys( self::steps() );
		$pos  = array_search( $step, $keys, true );
		return ( false !== $pos && $pos > 0 ) ? $keys[ $pos - 1 ] : '';
	}

	/**
	 * Register the (hidden) wizard page.
	 */
	public function register_page() {
		add_submenu_page( '', __( 'Wallet Setup Wizard', 'wallet-system-for-woocommerce' ), __( 'Wallet Setup Wizard', 'wallet-system-for-woocommerce' ), self::CAPABILITY, self::PAGE, array( $this, 'render' ) );
	}

	/**
	 * Is the wizard page being shown.
	 *
	 * @return bool
	 */
	private function is_wizard_page() {
		return isset( $_GET['page'] ) && self::PAGE === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Open the wizard once after activation.
	 */
	public function maybe_redirect_after_activation() {
		if ( ! get_transient( self::REDIRECT_TRANSIENT ) ) {
			return;
		}
		delete_transient( self::REDIRECT_TRANSIENT );

		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( self::CAPABILITY ) || '' !== (string) get_option( self::STATUS_OPTION, '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Handle step saves and the dismiss link.
	 */
	public function handle_actions() {
		if ( isset( $_GET['wps_wsfw_wizard_dismiss'], $_GET['_wpnonce'] ) ) {
			if ( current_user_can( self::CAPABILITY ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wps_wsfw_wizard_dismiss' ) ) {
				update_option( self::STATUS_OPTION, 'dismissed' );
				wp_safe_redirect( remove_query_arg( array( 'wps_wsfw_wizard_dismiss', '_wpnonce' ) ) );
				exit;
			}
			return;
		}

		if ( ! $this->is_wizard_page() || empty( $_POST['wps_wsfw_wizard_step'] ) ) {
			return;
		}
		$step = sanitize_key( wp_unslash( $_POST['wps_wsfw_wizard_step'] ) );
		if ( ! array_key_exists( $step, self::steps() ) || 'ready' === $step ) {
			return;
		}
		if ( ! current_user_can( self::CAPABILITY ) || ! isset( $_POST['wps_wsfw_wizard_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wps_wsfw_wizard_nonce'] ) ), 'wps_wsfw_wizard_' . $step ) ) {
			wp_die( esc_html__( 'Failed security check', 'wallet-system-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$data   = isset( $_POST['wsfw_wizard'] ) && is_array( $_POST['wsfw_wizard'] ) ? map_deep( wp_unslash( $_POST['wsfw_wizard'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- map_deep sanitized.
		$errors = $this->save_step( $step, $data );

		if ( $errors ) {
			set_transient( $this->errors_key(), array( 'errors' => $errors, 'data' => $data ), 120 );
			wp_safe_redirect( self::url( $step ) );
			exit;
		}

		$next = $this->next_step( $step );
		if ( 'ready' === $next ) {
			update_option( self::STATUS_OPTION, 'completed' );
		}
		wp_safe_redirect( self::url( $next ) );
		exit;
	}

	/**
	 * Per-user transient key for validation errors.
	 *
	 * @return string
	 */
	private function errors_key() {
		return 'wps_wsfw_wizard_errors_' . get_current_user_id();
	}

	/**
	 * Validate and save one step. Nothing is saved when there are errors.
	 *
	 * @param string $step step slug.
	 * @param array  $data posted values (already sanitize_text_field'd).
	 * @return string[] error messages.
	 */
	public function save_step( $step, $data ) {
		$data = is_array( $data ) ? $data : array();
		switch ( $step ) {
			case 'basics':
				return $this->save_basics( $data );
			case 'security':
				return $this->save_security( $data );
			case 'rewards':
				return $this->save_rewards( $data );
		}
		return array();
	}

	/**
	 * Checkbox value as the plugin stores it.
	 *
	 * @param array  $data posted values.
	 * @param string $key  field key.
	 * @return string 'on' or ''.
	 */
	private function switch_value( $data, $key ) {
		return ( isset( $data[ $key ] ) && 'on' === $data[ $key ] ) ? 'on' : '';
	}

	/**
	 * Validate an optional non-negative amount.
	 *
	 * @param array    $data   posted values.
	 * @param string   $key    field key.
	 * @param string   $label  field label for the error.
	 * @param string[] $errors errors (by reference).
	 * @param float    $max    optional upper bound.
	 * @return string normalised value ('' when blank).
	 */
	private function amount_value( $data, $key, $label, &$errors, $max = null ) {
		$raw = isset( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';
		if ( '' === $raw ) {
			return '';
		}
		if ( ! is_numeric( $raw ) || (float) $raw < 0 ) {
			/* translators: %s: field label. */
			$errors[] = sprintf( __( '%s must be a number of 0 or more.', 'wallet-system-for-woocommerce' ), $label );
			return '';
		}
		if ( null !== $max && (float) $raw > $max ) {
			/* translators: 1: field label, 2: maximum value. */
			$errors[] = sprintf( __( '%1$s must be between 0 and %2$s.', 'wallet-system-for-woocommerce' ), $label, $max );
			return '';
		}
		return (string) ( 0 + $raw );
	}

	/**
	 * Step 1: basics.
	 *
	 * @param array $data posted values.
	 * @return string[]
	 */
	private function save_basics( $data ) {
		$partial_mode = isset( $data['partial_mode'] ) && 'total_pay' === $data['partial_mode'] ? 'total_pay' : 'manual_pay';
		$enable       = $this->switch_value( $data, 'enable' );

		update_option( 'wps_wsfw_enable', $enable );
		update_option( 'wsfw_enable_wallet_recharge', $this->switch_value( $data, 'recharge' ) );
		update_option( 'wsfw_wallet_partial_payment_method_enabled', $this->switch_value( $data, 'partial' ) );
		update_option( 'wsfw_wallet_partial_payment_method_options', $partial_mode );
		update_option( 'wsfw_wallet_payment_refund_order_payment', $this->switch_value( $data, 'refund' ) );

		// Keep the Wallet payment method in step with the main switch, as the General tab does.
		$gateway = get_option( self::GATEWAY_OPTION );
		if ( is_array( $gateway ) ) {
			$gateway['enabled'] = 'on' === $enable ? 'yes' : 'no';
			update_option( self::GATEWAY_OPTION, $gateway );
		}
		return array();
	}

	/**
	 * Step 2: security and limits.
	 *
	 * @param array $data posted values.
	 * @return string[]
	 */
	private function save_security( $data ) {
		$errors = array();
		$labels = class_exists( 'Wallet_System_For_Woocommerce_Wallet_Limits' ) ? Wallet_System_For_Woocommerce_Wallet_Limits::fields() : array();
		$limits = array();
		foreach ( array( 'transfer_per_txn', 'transfer_daily', 'withdrawal_daily', 'max_order_percent' ) as $key ) {
			$label          = isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
			$limits[ $key ] = $this->amount_value( $data, 'limit_' . $key, $label, $errors, 'max_order_percent' === $key ? 100 : null );
		}

		$email = isset( $data['withdrawal_email'] ) ? trim( (string) $data['withdrawal_email'] ) : '';
		if ( '' !== $email && ! is_email( $email ) ) {
			$errors[] = __( 'Enter a valid email address for withdrawal requests.', 'wallet-system-for-woocommerce' );
		}
		if ( $errors ) {
			return $errors;
		}

		update_option( 'wsfw_enable_wallet_kyc', $this->switch_value( $data, 'kyc' ) );
		update_option( 'wsfwp_withdrawal_admin_withdrawal_request_email', sanitize_email( $email ) );

		if ( class_exists( 'Wallet_System_For_Woocommerce_Wallet_Limits' ) ) {
			$service  = Wallet_System_For_Woocommerce_Wallet_Limits::instance();
			$settings = $service->get_settings();
			// Only the four limits shown here change; other limits and role overrides are kept.
			$settings['global'] = array_merge( $settings['global'], $limits );
			$settings['enable'] = $this->switch_value( $data, 'limits' );
			update_option( Wallet_System_For_Woocommerce_Wallet_Limits::OPTION, $service->sanitize( $settings ) );
		}
		return array();
	}

	/**
	 * Step 3: rewards.
	 *
	 * @param array $data posted values.
	 * @return string[]
	 */
	private function save_rewards( $data ) {
		$errors   = array();
		$cashback = $this->switch_value( $data, 'cashback' );
		$type     = isset( $data['cashback_type'] ) && 'fixed' === $data['cashback_type'] ? 'fixed' : 'percent';
		$amount   = $this->amount_value( $data, 'cashback_amount', __( 'Cashback amount', 'wallet-system-for-woocommerce' ), $errors, 'percent' === $type ? 100 : null );
		$min_cart = $this->amount_value( $data, 'cashback_min_cart', __( 'Minimum cart amount', 'wallet-system-for-woocommerce' ), $errors );
		$max_back = $this->amount_value( $data, 'cashback_max', __( 'Maximum cashback', 'wallet-system-for-woocommerce' ), $errors );
		$signup   = $this->amount_value( $data, 'signup_amount', __( 'Signup bonus', 'wallet-system-for-woocommerce' ), $errors );
		$daily    = $this->amount_value( $data, 'daily_amount', __( 'Daily visit reward', 'wallet-system-for-woocommerce' ), $errors );

		if ( 'on' === $cashback && ( '' === $amount || 0.0 === (float) $amount ) ) {
			$errors[] = __( 'Enter a cashback amount, or turn cashback off.', 'wallet-system-for-woocommerce' );
		}
		if ( 'on' === $this->switch_value( $data, 'signup' ) && ( '' === $signup || 0.0 === (float) $signup ) ) {
			$errors[] = __( 'Enter a signup bonus amount, or turn the signup bonus off.', 'wallet-system-for-woocommerce' );
		}
		if ( 'on' === $this->switch_value( $data, 'daily' ) && ( '' === $daily || 0.0 === (float) $daily ) ) {
			$errors[] = __( 'Enter a daily visit amount, or turn the daily visit reward off.', 'wallet-system-for-woocommerce' );
		}
		if ( $errors ) {
			return $errors;
		}

		update_option( 'wps_wsfw_enable_cashback', $cashback );
		update_option( 'wps_wsfw_cashback_type', $type );
		update_option( 'wps_wsfw_cashback_amount', $amount );
		update_option( 'wps_wsfw_cart_amount_min', $min_cart );
		update_option( 'wps_wsfw_cashback_amount_max', $max_back );
		if ( 'on' === $cashback && '' === (string) get_option( 'wps_wsfw_cashback_rule', '' ) ) {
			update_option( 'wps_wsfw_cashback_rule', 'cartwise' );
		}

		update_option( 'wps_wsfw_wallet_action_registration_enable', $this->switch_value( $data, 'signup' ) );
		update_option( 'wps_wsfw_wallet_action_registration_amount', $signup );
		update_option( 'wps_wsfw_wallet_action_daily_enable', $this->switch_value( $data, 'daily' ) );
		update_option( 'wps_wsfw_wallet_action_daily_amount', $daily );
		return array();
	}

	/**
	 * Current values for the form (posted values win after a failed save).
	 *
	 * @return array
	 */
	public function values() {
		$limits = array();
		$enable = '';
		if ( class_exists( 'Wallet_System_For_Woocommerce_Wallet_Limits' ) ) {
			$settings = Wallet_System_For_Woocommerce_Wallet_Limits::instance()->get_settings();
			$limits   = $settings['global'];
			$enable   = $settings['enable'];
		}
		$limit = function ( $key ) use ( $limits ) {
			return isset( $limits[ $key ] ) ? (string) $limits[ $key ] : '';
		};
		$on = function ( $option ) {
			return 'on' === get_option( $option ) ? 'on' : '';
		};

		return array(
			'enable'                     => $on( 'wps_wsfw_enable' ),
			'recharge'                   => $on( 'wsfw_enable_wallet_recharge' ),
			'partial'                    => $on( 'wsfw_wallet_partial_payment_method_enabled' ),
			'partial_mode'               => 'total_pay' === get_option( 'wsfw_wallet_partial_payment_method_options', 'manual_pay' ) ? 'total_pay' : 'manual_pay',
			'refund'                     => $on( 'wsfw_wallet_payment_refund_order_payment' ),
			'kyc'                        => $on( 'wsfw_enable_wallet_kyc' ),
			'limits'                     => $enable,
			'limit_transfer_per_txn'     => $limit( 'transfer_per_txn' ),
			'limit_transfer_daily'       => $limit( 'transfer_daily' ),
			'limit_withdrawal_daily'     => $limit( 'withdrawal_daily' ),
			'limit_max_order_percent'    => $limit( 'max_order_percent' ),
			'withdrawal_email'           => (string) get_option( 'wsfwp_withdrawal_admin_withdrawal_request_email', '' ),
			'cashback'                   => $on( 'wps_wsfw_enable_cashback' ),
			'cashback_type'              => 'fixed' === get_option( 'wps_wsfw_cashback_type', 'percent' ) ? 'fixed' : 'percent',
			'cashback_amount'            => (string) get_option( 'wps_wsfw_cashback_amount', '' ),
			'cashback_min_cart'          => (string) get_option( 'wps_wsfw_cart_amount_min', '' ),
			'cashback_max'               => (string) get_option( 'wps_wsfw_cashback_amount_max', '' ),
			'signup'                     => $on( 'wps_wsfw_wallet_action_registration_enable' ),
			'signup_amount'              => (string) get_option( 'wps_wsfw_wallet_action_registration_amount', '' ),
			'daily'                      => $on( 'wps_wsfw_wallet_action_daily_enable' ),
			'daily_amount'               => (string) get_option( 'wps_wsfw_wallet_action_daily_amount', '' ),
		);
	}

	/**
	 * "Run setup wizard" notice until it is completed or dismissed.
	 */
	public function setup_notice() {
		if ( '' !== (string) get_option( self::STATUS_OPTION, '' ) || ! current_user_can( self::CAPABILITY ) || $this->is_wizard_page() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$ids    = array( 'dashboard', 'plugins', 'wp-swings_page_' . self::SETTINGS_PAGE, 'wpswings_page_' . self::SETTINGS_PAGE );
		if ( ! $screen || ! in_array( $screen->id, $ids, true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( add_query_arg( 'wps_wsfw_wizard_dismiss', '1' ), 'wps_wsfw_wizard_dismiss' );
		?>
		<div class="notice notice-info wps-wsfw-wizard-notice">
			<p><strong><?php esc_html_e( 'Wallet System for WooCommerce', 'wallet-system-for-woocommerce' ); ?></strong> &ndash; <?php esc_html_e( 'Set up the wallet basics in a few quick steps.', 'wallet-system-for-woocommerce' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Run setup wizard', 'wallet-system-for-woocommerce' ); ?></a>
				<a class="button" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'wallet-system-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Wizard styles.
	 *
	 * @param string $hook page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( ! $this->is_wizard_page() ) {
			return;
		}
		$version = defined( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_VERSION' ) ? WALLET_SYSTEM_FOR_WOOCOMMERCE_VERSION : '1.0.0';
		wp_enqueue_style( 'wps-wsfw-setup-wizard', plugin_dir_url( __DIR__ ) . 'admin/src/scss/wallet-system-for-woocommerce-setup-wizard.css', array(), $version );
	}

	/**
	 * Render the wizard.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$step   = $this->current_step();
		$values = $this->values();
		$errors = array();
		$stored = get_transient( $this->errors_key() );
		if ( is_array( $stored ) ) {
			delete_transient( $this->errors_key() );
			$errors = isset( $stored['errors'] ) ? (array) $stored['errors'] : array();
			if ( ! empty( $stored['data'] ) && is_array( $stored['data'] ) ) {
				// Show what the user typed. Unticked boxes are absent from a post, so they count as off.
				$switches = array( 'enable', 'recharge', 'partial', 'refund', 'kyc', 'limits', 'cashback', 'signup', 'daily' );
				foreach ( array_keys( $values ) as $key ) {
					if ( isset( $stored['data'][ $key ] ) ) {
						$values[ $key ] = (string) $stored['data'][ $key ];
					} elseif ( in_array( $key, $switches, true ) ) {
						$values[ $key ] = '';
					}
				}
			}
		}
		if ( 'ready' === $step && '' === (string) get_option( self::STATUS_OPTION, '' ) ) {
			update_option( self::STATUS_OPTION, 'completed' );
		}

		include plugin_dir_path( __DIR__ ) . 'admin/partials/wallet-system-for-woocommerce-setup-wizard.php';
	}
}
