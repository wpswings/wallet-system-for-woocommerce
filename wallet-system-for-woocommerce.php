<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://wpswings.com/
 * @since             1.0.0
 * @package           Wallet_System_For_Woocommerce
 *
 * @wordpress-plugin
 * Plugin Name:       Wallet System For WooCommerce
 * Plugin URI:        https://wordpress.org/plugins/wallet-system-for-woocommerce
 * Description:       <code><strong>Wallet System for WooCommerce</strong></code> is a digital wallet plugin where users can add or delete balances in bulk, give refunds and earn cashback. <a href="https://wpswings.com/woocommerce-plugins/?utm_source=wpswings-wallet-shop&utm_medium=wallet-org-backend&utm_campaign=shop-page" target="_blank"> Elevate your e-commerce store by exploring more on <strong> WP Swings </strong></a>.
 * Version:           2.8.3
 * Author:            WP Swings
 * Author URI:        https://wpswings.com/?utm_source=wpswings-wallet-official&utm_medium=wallet-org-backend&utm_campaign=official
 * Text Domain:       wallet-system-for-woocommerce
 * Domain Path:       /languages
 * Requires Plugins: woocommerce
 * WC Requires at least: 5.5.0
 * WC tested up to: 11.3.1
 * WP Requires at least: 6.7.0
 * WP tested up to: 7.2
 * Requires PHP: 7.4
 *
 * License:           GNU General Public License v3.0
 * License URI:       http://www.gnu.org/licenses/gpl-3.0.html
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
include_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( is_plugin_active( 'woocommerce-wallet-system/woocommerce-wallet-system.php' ) ) {
	$plug = get_plugins();
	if ( isset( $plug['woocommerce-wallet-system/woocommerce-wallet-system.php'] ) ) {
		if ( $plug['woocommerce-wallet-system/woocommerce-wallet-system.php']['Version'] < '1.0.5' ) {
			unset( $_GET['activate'] );
			deactivate_plugins( plugin_basename( 'woocommerce-wallet-system/woocommerce-wallet-system.php' ) );
		}
	}
}

$active_plugins = (array) get_option( 'active_plugins', array() );
if ( is_multisite() ) {
	$active_plugins = array_merge( $active_plugins, get_site_option( 'active_sitewide_plugins', array() ) );
}
$activated = true;
if ( ! ( array_key_exists( 'woocommerce/woocommerce.php', $active_plugins ) || in_array( 'woocommerce/woocommerce.php', $active_plugins ) ) ) {
	$activated = false;
}
if ( $activated ) {
	/**
	 * Define plugin constants.
	 *
	 * @since             1.0.0
	 */
	function define_wallet_system_for_woocommerce_constants() {

		$wp_upload = wp_upload_dir();
		wallet_system_for_woocommerce_constants( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_UPLOAD_DIR', $wp_upload['basedir'] );
		wallet_system_for_woocommerce_constants( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_VERSION', '2.8.3' );
		wallet_system_for_woocommerce_constants( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_PATH', plugin_dir_path( __FILE__ ) );
		wallet_system_for_woocommerce_constants( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL', plugin_dir_url( __FILE__ ) );
		wallet_system_for_woocommerce_constants( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_SERVER_URL', 'https://wpswings.com' );
		wallet_system_for_woocommerce_constants( 'WALLET_SYSTEM_FOR_WOOCOMMERCE_ITEM_REFERENCE', 'Wallet System for WooCommerce' );
	}

	/**
	 * Callable function for defining plugin constants.
	 *
	 * @param   String $key    Key for contant.
	 * @param   String $value   value for contant.
	 * @since             1.0.0
	 */
	function wallet_system_for_woocommerce_constants( $key, $value ) {

		if ( ! defined( $key ) ) {

			define( $key, $value );
		}
	}

	/**
	 * The code that runs during plugin activation.
	 * This action is documented in includes/class-wallet-system-for-woocommerce-activator.php
	 *
	 * @param boolean $network_wide networkwide activate.
	 * @return void
	 */
	function activate_wallet_system_for_woocommerce( $network_wide ) {
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-activator.php';
		Wallet_System_For_Woocommerce_Activator::wallet_system_for_woocommerce_activate( $network_wide );
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-pos-activator.php';
		Wallet_System_For_Woocommerce_Pos_Activator::maybe_upgrade();
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-setup-wizard.php';
		Wallet_System_For_Woocommerce_Setup_Wizard::on_activation();
		$wps_wsfw_active_plugin = get_option( 'wps_all_plugins_active', false );
		if ( is_array( $wps_wsfw_active_plugin ) && ! empty( $wps_wsfw_active_plugin ) ) {
			$wps_wsfw_active_plugin['wallet-system-for-woocommerce'] = array(
				'plugin_name' => __( 'Wallet System for WooCommerce', 'wallet-system-for-woocommerce' ),
				'active'      => '1',
			);
		} else {
			$wps_wsfw_active_plugin = array();
			$wps_wsfw_active_plugin['wallet-system-for-woocommerce'] = array(
				'plugin_name' => __( 'Wallet System for WooCommerce', 'wallet-system-for-woocommerce' ),
				'active'      => '1',
			);
		}
		update_option( 'wps_all_plugins_active', $wps_wsfw_active_plugin );
	}

	/**
	 * The code that runs during plugin deactivation.
	 * This action is documented in includes/class-wallet-system-for-woocommerce-deactivator.php
	 */
	function deactivate_wallet_system_for_woocommerce() {
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-deactivator.php';
		Wallet_System_For_Woocommerce_Deactivator::wallet_system_for_woocommerce_deactivate();
		$wps_wsfw_deactive_plugin = get_option( 'wps_all_plugins_active', false );
		if ( is_array( $wps_wsfw_deactive_plugin ) && ! empty( $wps_wsfw_deactive_plugin ) ) {
			foreach ( $wps_wsfw_deactive_plugin as $wps_wsfw_deactive_key => $wps_wsfw_deactive ) {
				if ( 'wallet-system-for-woocommerce' === $wps_wsfw_deactive_key ) {
					$wps_wsfw_deactive_plugin[ $wps_wsfw_deactive_key ]['active'] = '0';
				}
			}
		}
		update_option( 'wps_all_plugins_active', $wps_wsfw_deactive_plugin );
		wp_clear_scheduled_hook( 'wps_wgm_check_for_notification_update' );
	}

	register_activation_hook( __FILE__, 'activate_wallet_system_for_woocommerce' );
	register_deactivation_hook( __FILE__, 'deactivate_wallet_system_for_woocommerce' );

	/**
	 * The core plugin class that is used to define internationalization,
	 * admin-specific hooks, and public-facing site hooks.
	 */
	require plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce.php';

	add_action( 'admin_notices', 'wps_wsfw_show_deactivation_notice_for_pro', 20 );

	/**
	 * This function is used to show deactivation notice.
	 *
	 * @return void
	 */
	function wps_wsfw_show_deactivation_notice_for_pro() {

		$plug = get_plugins();
		if ( isset( $plug['woocommerce-wallet-system/woocommerce-wallet-system.php'] ) ) {
			?>
			<div class="notice notice-error is-dismissible">
					<p><strong><?php esc_html_e( 'The WooCommerce Wallet System ', 'wallet-system-for-woocommerce' ); ?></strong><?php esc_html_e( 'has been renamed as ', 'wallet-system-for-woocommerce' ); ?><strong><?php esc_html_e( 'Wallet System for WooCommerce Pro', 'wallet-system-for-woocommerce' ); ?></strong><?php esc_html_e( ". Please update the plugin's latest version ", 'wallet-system-for-woocommerce' ); ?><strong><?php esc_html_e( '1.0.5.', 'wallet-system-for-woocommerce' ); ?></strong></p>
				</div>
			<?php
		}
	}

	/**
	 * Creating table whenever a new blog is created
	 *
	 * @param object $new_site New site object.
	 * @return void
	 */
	function wps_wsfw_on_create_blog( $new_site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . '/wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active_for_network( 'wallet-system-for-woocommerce/wallet-system-for-woocommerce.php' ) ) {
			$blog_id = $new_site->blog_id;
			switch_to_blog( $blog_id );
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-activator.php';
			Wallet_System_For_Woocommerce_Activator::create_table_and_product();
			restore_current_blog();
		}
	}
	add_action( 'wp_initialize_site', 'wps_wsfw_on_create_blog', 900 );

	/**
	 * Deleting the table whenever a blog is deleted.
	 *
	 * @param array $tables tables.
	 * @return array
	 */
	function wps_wsfw_on_delete_blog( $tables ) {
		global $wpdb;
		$tables[] = $wpdb->prefix . 'wps_wsfw_wallet_transaction';
		return $tables;
	}
	add_filter( 'wpmu_drop_tables', 'wps_wsfw_on_delete_blog' );


	/**
	 * This function is used to escpe html.
	 *
	 * @return array
	 */
	function wps_wsfw_lite_allowed_html() {
		// Return the complete html elements defined by us.
		$allowed_html = array(

			'path' => array(
				'd'               => array(),
				'stroke'          => array(),
				'stroke-width'    => array(),
				'stroke-linecap'  => array(),
				'stroke-linejoin' => array(),
			),

			'circle' => array(
				'cx'           => array(),
				'cy'           => array(),
				'r'            => array(),
				'stroke'       => array(),
				'stroke-width' => array(),
			),
		);
		return $allowed_html;
	}

	/**
	 * Begins execution of the plugin.
	 *
	 * Since everything within the plugin is registered via hooks,
	 * then kicking off the plugin from this point in the file does
	 * not affect the page life cycle.
	 *
	 * @since    1.0.0
	 */
	function run_wallet_system_for_woocommerce() {
		define_wallet_system_for_woocommerce_constants();

		$wsfw_wsfw_plugin_standard = new Wallet_System_For_Woocommerce();
		$wsfw_wsfw_plugin_standard->wsfw_run();
		$GLOBALS['wsfw_wps_wsfw_obj'] = $wsfw_wsfw_plugin_standard;
	}
	run_wallet_system_for_woocommerce();

	require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-pos-activator.php';
	add_action( 'plugins_loaded', array( 'Wallet_System_For_Woocommerce_Pos_Activator', 'maybe_upgrade' ) );

	/**
	 * Delete transaction exports left in the web root by versions before 2.8.0.
	 *
	 * Older versions wrote Transaction_Data.csv to a relative path, which resolved to the directory of the
	 * entry script (usually wp-admin/) and was publicly downloadable.
	 *
	 * @return void
	 */
	function wps_wsfw_remove_legacy_transaction_export() {
		if ( get_option( 'wps_wsfw_legacy_export_removed' ) ) {
			return;
		}
		$remaining = false;
		foreach ( array( ABSPATH . 'wp-admin/Transaction_Data.csv', ABSPATH . 'wp-admin/network/Transaction_Data.csv', ABSPATH . 'Transaction_Data.csv' ) as $legacy_file ) {
			if ( file_exists( $legacy_file ) ) {
				wp_delete_file( $legacy_file );
				$remaining = $remaining || file_exists( $legacy_file );
			}
		}
		// Keep retrying on later requests if a file could not be deleted.
		if ( ! $remaining ) {
			update_option( 'wps_wsfw_legacy_export_removed', 1 );
		}
	}
	add_action( 'init', 'wps_wsfw_remove_legacy_transaction_export' );

	require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-pos-auth.php';
	add_action( 'plugins_loaded', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'register_role' ) );
	add_filter( 'determine_current_user', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'force_application_password_for_pos' ), 21 );
	add_filter( 'rest_authentication_errors', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'restore_application_password_user' ), 200 );
	add_action( 'show_user_profile', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'render_profile_field' ) );
	add_action( 'edit_user_profile', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'render_profile_field' ) );
	add_action( 'personal_options_update', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'save_profile_field' ) );
	add_action( 'edit_user_profile_update', array( 'Wallet_System_For_Woocommerce_Pos_Auth', 'save_profile_field' ) );

	require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-pos-wallet.php';

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-auth-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Auth_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-register-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Register_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-customer-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Customer_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-checkout-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Checkout_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-refund-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Refund_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-receipt-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Receipt_Rest_Api', 'register_routes' ) );

	require_once plugin_dir_path( __FILE__ ) . 'includes/class-wallet-system-for-woocommerce-pos-page.php';
	add_action( 'init', array( 'Wallet_System_For_Woocommerce_Pos_Page', 'register_rewrite_rule' ) );
	add_action( 'template_redirect', array( 'Wallet_System_For_Woocommerce_Pos_Page', 'maybe_render_app' ) );

	require_once plugin_dir_path( __FILE__ ) . 'admin/class-wallet-system-for-woocommerce-pos-admin.php';
	add_filter( 'wps_add_plugins_menus_array', array( 'Wallet_System_For_Woocommerce_Pos_Admin', 'add_menu' ), 15 );

	require_once plugin_dir_path( __FILE__ ) . 'package/rest-api/class-wallet-system-for-woocommerce-pos-product-rest-api.php';
	add_action( 'rest_api_init', array( 'Wallet_System_For_Woocommerce_Pos_Product_Rest_Api', 'register_routes' ) );


	// Add settings link on plugin page.
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wallet_system_for_woocommerce_settings_link' );

	/**
	 * Settings link.
	 *
	 * @since    1.0.0
	 * @param   Array $links    Settings link array.
	 */
	function wallet_system_for_woocommerce_settings_link( $links ) {

		$my_link = array(
			'<a href="' . admin_url( 'admin.php?page=wallet_system_for_woocommerce_menu' ) . '">' . __( 'Settings', 'wallet-system-for-woocommerce' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=wps-wsfw-setup-wizard' ) ) . '">' . __( 'Setup wizard', 'wallet-system-for-woocommerce' ) . '</a>',
		);
		return array_merge( $my_link, $links );
	}

	/**
	 * Adding custom setting links at the plugin activation list.
	 *
	 * @param array  $links_array array containing the links to plugin.
	 * @param string $plugin_file_name plugin file name.
	 * @return array
	 */
	function wallet_system_for_woocommerce_custom_settings_at_plugin_tab( $links_array, $plugin_file_name ) {
		if ( strpos( $plugin_file_name, basename( __FILE__ ) ) ) {
			$links_array[] = '<a href="https://demo.wpswings.com/wallet-system-for-woocommerce-pro/?utm_source=wpswings-wallet-demo&utm_medium=wallet-org-backend&utm_campaign=wallet-demo" target="_blank"><img src="' . esc_html( WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL ) . 'admin/image/Demo.svg" class="wps-info-img" alt="Demo image">' . __( 'Demo', 'wallet-system-for-woocommerce' ) . '</a>';
			$links_array[] = '<a href="https://docs.wpswings.com/wallet-system-for-woocommerce/?utm_source=wpswings-wallet-doc&utm_medium=wallet-org-backend&utm_campaign=wallet-doc" target="_blank"><img src="' . esc_html( WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL ) . 'admin/image/Documentation.svg" class="wps-info-img" alt="documentation image">' . __( 'Documentation', 'wallet-system-for-woocommerce' ) . '</a>';
			$links_array[] = '<a href="https://www.youtube.com/watch?v=C5mwA5kttRU&feature=youtu.be" target="_blank"><img src="' . esc_html( WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL ) . 'admin/image/YouTube.png" class="wps-info-img" alt="video image">' . __( 'Video', 'wallet-system-for-woocommerce' ) . '</a>';
			$links_array[] = '<a href="https://wpswings.com/submit-query/?utm_source=wpswings-wallet-query&utm_medium=wallet-org-backend&utm_campaign=submit-query" target="_blank"><img src="' . esc_html( WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL ) . 'admin/image/Support.svg" class="wps-info-img" alt="support image">' . __( 'Support', 'wallet-system-for-woocommerce' ) . '</a>';
			$links_array[] = '<a href="https://wpswings.com/woocommerce-services/?utm_source=wpswings-wallet-services&utm_medium=wallet-org-backend&utm_campaign=woocommerce-services" target="_blank"><img src="' . esc_html( WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL ) . 'admin/image/Services.svg" class="wps-info-img" alt="support image">' . __( 'Services', 'wallet-system-for-woocommerce' ) . '</a>';
		}
		return $links_array;
	}
	add_filter( 'plugin_row_meta', 'wallet_system_for_woocommerce_custom_settings_at_plugin_tab', 10, 2 );

} else {
	// To deactivate plugin if woocommerce is not installed.
	add_action( 'admin_init', 'wps_wsfw_plugin_deactivate' );

	/**
	 * Call Admin notices
	 *
	 * @name wps_wsfw_plugin_deactivate()
	 */
	function wps_wsfw_plugin_deactivate() {
		deactivate_plugins( plugin_basename( __FILE__ ), true );
		unset( $_GET['activate'] );
		add_action( 'admin_notices', 'wps_wsfw_plugin_error_notice' );
	}

	/**
	 * Show warning message if woocommerce is not install
	 *
	 * @name wps_wsfw_plugin_error_notice()
	 */
	function wps_wsfw_plugin_error_notice() {
		?>
		<div class="error notice is-dismissible">
			<p>
				<?php esc_html_e( 'WooCommerce is not activated, Please activate WooCommerce first to install Wallet System For WooCommerce.', 'wallet-system-for-woocommerce' ); ?>
			</p>
		</div>
		<?php
	}
}



add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
add_action( 'admin_notices', 'wps_banner_notification_plugin_html' );
if ( ! function_exists( 'wps_banner_notification_plugin_html' ) ) {

	/**
	 * Common Function To show banner image.
	 *
	 * @return void
	 */
	function wps_banner_notification_plugin_html() {

		$screen = get_current_screen();
		if ( ! $screen || empty( $screen->id ) ) {
			return;
		}

		$secure_nonce      = wp_create_nonce( 'wps-wallet-thankyou-order-nonce' );
		$id_nonce_verified = wp_verify_nonce( $secure_nonce, 'wps-wallet-thankyou-order-nonce' );
		if ( ! $id_nonce_verified ) {
			wp_die( esc_html__( 'Nonce Not verified', 'wallet-system-for-woocommerce' ) );
		}

		$target_screens = array( 'plugins', 'dashboard', 'wp-swings_page_home' );

		// Check whether to show on specific pages or screens.
		if ( in_array( $screen->id, $target_screens, true ) ) {

			$banner_id = get_option( 'wps_wgm_notify_new_banner_id', false );
			if ( ! empty( $banner_id ) ) {

				$hidden_banner_id = get_option( 'wps_wgm_notify_hide_baneer_notification', false );
				$banner_image     = get_option( 'wps_wgm_notify_new_banner_image', '' );
				$banner_url       = get_option( 'wps_wgm_notify_new_banner_url', '' );
				if ( $hidden_banner_id < $banner_id && ! empty( $banner_image ) && ! empty( $banner_url ) ) {

					?>
					<div class="wps-offer-notice notice notice-warning is-dismissible">
						<div class="notice-container">
							<a href="<?php echo esc_url( $banner_url ); ?>" target="_blank"><img src="<?php echo esc_url( $banner_image ); ?>" alt="Subscription cards"/></a>
						</div>
						<button type="button" class="notice-dismiss dismiss_banner" id="dismiss-banner"><span class="screen-reader-text">Dismiss this notice.</span></button>
					</div>
					<?php
				}
			}
		}
	}
}

add_action( 'admin_notices', 'wps_wsfw_banner_notification_html' );
/**
 * Function to show banner image based on wallet.
 *
 * @return void
 */
function wps_wsfw_banner_notification_html() {

	$secure_nonce      = wp_create_nonce( 'wps-wallet-thankyou-order-nonce' );
	$id_nonce_verified = wp_verify_nonce( $secure_nonce, 'wps-wallet-thankyou-order-nonce' );
	if ( ! $id_nonce_verified ) {
		wp_die( esc_html__( 'Nonce Not verified', 'wallet-system-for-woocommerce' ) );
	}

	if ( ( isset( $_GET['page'] ) && 'wallet_system_for_woocommerce_menu' === $_GET['page'] ) ) {

		$banner_id = get_option( 'wps_wgm_notify_new_banner_id', false );
		if ( ! empty( $banner_id ) ) {

			$hidden_banner_id = get_option( 'wps_wgm_notify_hide_baneer_notification', false );
			$banner_image     = get_option( 'wps_wgm_notify_new_banner_image', '' );
			$banner_url       = get_option( 'wps_wgm_notify_new_banner_url', '' );
			if ( $hidden_banner_id < $banner_id && ! empty( $banner_image ) && ! empty( $banner_url ) ) {

				?>
				<div class="wps-offer-notice notice notice-warning is-dismissible">
					<div class="notice-container">
						<a href="<?php echo esc_url( $banner_url ); ?>"target="_blank"><img src="<?php echo esc_url( $banner_image ); ?>" alt="Wallet cards"/></a>
					</div>
					<button type="button" class="notice-dismiss dismiss_banner" id="dismiss-banner"><span class="screen-reader-text">Dismiss this notice.</span></button>
				</div>
				<?php
			}
		}
	}
}

/**
 * Dynamically Generate referral Code
 *
 * @name wps_wpr_create_referral_code
 * @author WP Swings <webmaster@wpswings.com>
 * @link https://www.wpswings.com/
 */
function wps_wsfw_create_referral_code() {

	$length      = 10;
	$pkey        = '';
	$alphabets   = range( 'A', 'Z' );
	$numbers     = range( '0', '9' );
	$final_array = array_merge( $alphabets, $numbers );

	while ( $length-- ) {
		$key   = array_rand( $final_array );
		$pkey .= $final_array[ $key ];
	}
	return $pkey;
}

add_action( 'admin_head', 'wps_wsfw_hide_rechargeable_addon_fields' );

/**
 * Hide rechargeable addon fields in admin when the addon is not active.
 *
 * Printed on admin_head so it never leaks into AJAX/REST responses.
 *
 * @return void
 */
function wps_wsfw_hide_rechargeable_addon_fields() {
	if ( function_exists( 'wps_wsfwrpa_get_ledger_table' ) || ( class_exists( 'Wallet_System_For_Woocommerce_Credit_Expiry' ) && Wallet_System_For_Woocommerce_Credit_Expiry::engine_active() ) ) {
		return;
	}
	?>
	<style>
		.wps_wallet-checkbox-field,
		.wps_wallet-bonus-field,
		.wps_wallet-edit-popup-field:has(#wps_wallet_expiry_period),
		.wps_wallet-custom-expiry-field {
			display: none !important;
		}
	</style>
	<?php
}
  
