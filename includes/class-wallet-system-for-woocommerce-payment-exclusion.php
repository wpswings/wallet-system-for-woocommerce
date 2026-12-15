<?php
/**
 * Exclude products / categories from being paid with the wallet.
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
 * Lets the store owner exclude products and categories from wallet payment.
 *
 * - Settings: excluded products, excluded categories, behaviour when the cart has an excluded item.
 * - Per-product "Disallow wallet payment" checkbox.
 * - Cart with an excluded item: the wallet gateway is hidden. Depending on the setting, partial
 *   wallet payment is either turned off too, or limited to the eligible items' total.
 * - A notice on cart / checkout (classic and blocks) explains why.
 */
class Wallet_System_For_Woocommerce_Payment_Exclusion {

	const GATEWAY_ID   = 'wps_wcb_wallet_payment_gateway';
	const PRODUCT_META = '_wps_wsfw_disallow_wallet_payment';
	const OPT_PRODUCTS = 'wsfw_wallet_exclude_products';
	const OPT_CATS     = 'wsfw_wallet_exclude_categories';
	const OPT_MODE     = 'wsfw_wallet_exclude_mode';

	/**
	 * Instance.
	 *
	 * @var Wallet_System_For_Woocommerce_Payment_Exclusion|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return Wallet_System_For_Woocommerce_Payment_Exclusion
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
		add_filter( 'wsfw_general_settings_array', array( $this, 'add_settings' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ), 20 );
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'product_checkbox' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product_checkbox' ) );

		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ), 20 );
		add_filter( 'wps_wsfw_partial_payment_max_amount', array( $this, 'partial_payment_max_amount' ), 10, 2 );

		add_action( 'woocommerce_before_cart', array( $this, 'print_notice' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'print_notice' ), 5 );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'block_notice' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'block_notice' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Rules.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Excluded product IDs from settings.
	 *
	 * @return int[]
	 */
	public function get_excluded_products() {
		$ids = get_option( self::OPT_PRODUCTS, array() );
		return array_values( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) );
	}

	/**
	 * Excluded product_cat term IDs from settings.
	 *
	 * @return int[]
	 */
	public function get_excluded_categories() {
		$ids = get_option( self::OPT_CATS, array() );
		return array_values( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) );
	}

	/**
	 * Behaviour when the cart has an excluded item: 'hide' (no wallet at all) or 'partial'.
	 *
	 * @return string
	 */
	public function get_mode() {
		return 'partial' === get_option( self::OPT_MODE, 'hide' ) ? 'partial' : 'hide';
	}

	/**
	 * Whether a product (or variation) may not be paid with the wallet.
	 *
	 * @param WC_Product|int $product product.
	 * @return bool
	 */
	public function is_product_excluded( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product instanceof WC_Product ) {
			return false;
		}
		$ids = array_filter( array( $product->get_id(), $product->get_parent_id() ) );

		$excluded = (bool) array_intersect( $ids, $this->get_excluded_products() );

		if ( ! $excluded ) {
			foreach ( $ids as $id ) {
				if ( 'yes' === get_post_meta( $id, self::PRODUCT_META, true ) ) {
					$excluded = true;
					break;
				}
			}
		}

		$cats = $this->get_excluded_categories();
		if ( ! $excluded && $cats ) {
			$main  = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			$terms = wc_get_product_term_ids( $main, 'product_cat' );
			foreach ( $terms as $term_id ) {
				$terms = array_merge( $terms, get_ancestors( $term_id, 'product_cat', 'taxonomy' ) );
			}
			$excluded = (bool) array_intersect( array_map( 'absint', $terms ), $cats );
		}

		/**
		 * Filter whether a product is excluded from wallet payment.
		 *
		 * @param bool       $excluded excluded.
		 * @param WC_Product $product  product.
		 */
		return (bool) apply_filters( 'wps_wsfw_is_product_excluded_from_wallet', $excluded, $product );
	}

	/**
	 * Split the cart into excluded item names and the eligible amount.
	 *
	 * @param WC_Cart|null $cart cart.
	 * @return array{excluded: string[], eligible_total: float}
	 */
	public function analyse_cart( $cart = null ) {
		$cart   = $cart ? $cart : ( function_exists( 'WC' ) ? WC()->cart : null );
		$result = array(
			'excluded'       => array(),
			'eligible_total' => 0.0,
		);
		if ( ! $cart instanceof WC_Cart ) {
			return $result;
		}
		foreach ( $cart->get_cart() as $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			if ( $this->is_product_excluded( $product ) ) {
				$result['excluded'][ $product->get_id() ] = $product->get_name();
			} else {
				$line                      = (float) ( isset( $item['line_total'] ) ? $item['line_total'] : 0 ) + (float) ( isset( $item['line_tax'] ) ? $item['line_tax'] : 0 );
				$result['eligible_total'] += $line;
			}
		}
		$result['eligible_total'] = max( 0.0, round( $result['eligible_total'], wc_get_price_decimals() ) );
		return $result;
	}

	/**
	 * Whether the current cart contains an excluded item.
	 *
	 * @return bool
	 */
	public function cart_has_excluded() {
		$data = $this->analyse_cart();
		return ! empty( $data['excluded'] );
	}

	/*
	|--------------------------------------------------------------------------
	| Checkout enforcement.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Hide the wallet gateway when the cart contains an excluded item.
	 * Store API (Cart & Checkout blocks) reads the same list, so blocks are covered.
	 *
	 * @param array $gateways gateways.
	 * @return array
	 */
	public function filter_gateways( $gateways ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}
		if ( isset( $gateways[ self::GATEWAY_ID ] ) && $this->cart_has_excluded() ) {
			unset( $gateways[ self::GATEWAY_ID ] );
		}
		return $gateways;
	}

	/**
	 * Largest amount partial wallet payment may cover.
	 *
	 * @param float|null   $max  current limit (null = no limit).
	 * @param WC_Cart|null $cart cart.
	 * @return float|null
	 */
	public function partial_payment_max_amount( $max, $cart = null ) {
		$data = $this->analyse_cart( $cart );
		if ( empty( $data['excluded'] ) ) {
			return $max;
		}
		$limit = 'partial' === $this->get_mode() ? $data['eligible_total'] : 0.0;
		return null === $max ? $limit : min( (float) $max, $limit );
	}

	/**
	 * Helper used by core code: how much of $amount may be paid from the wallet.
	 *
	 * @param float        $amount requested amount.
	 * @param WC_Cart|null $cart   cart.
	 * @return float
	 */
	public static function clamp_partial_amount( $amount, $cart = null ) {
		$max = apply_filters( 'wps_wsfw_partial_payment_max_amount', null, $cart );
		return null === $max ? (float) $amount : min( (float) $amount, max( 0.0, (float) $max ) );
	}

	/**
	 * Whether partial wallet payment may be offered for the current cart.
	 *
	 * @return bool
	 */
	public static function partial_payment_allowed() {
		$max = apply_filters( 'wps_wsfw_partial_payment_max_amount', null, null );
		return null === $max || (float) $max > 0;
	}

	/*
	|--------------------------------------------------------------------------
	| Notices.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Notice text for the current cart, or ''.
	 *
	 * @return string
	 */
	public function notice_text() {
		if ( ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}
		$data = $this->analyse_cart();
		if ( empty( $data['excluded'] ) ) {
			return '';
		}
		$names = implode( ', ', array_map( 'wp_strip_all_tags', $data['excluded'] ) );
		if ( 'partial' === $this->get_mode() && 'on' === get_option( 'wsfw_wallet_partial_payment_method_enabled', 'off' ) && $data['eligible_total'] > 0 ) {
			/* translators: 1: amount, 2: product names */
			$text = sprintf( __( 'Your wallet can pay up to %1$s of this order. It cannot be used for: %2$s.', 'wallet-system-for-woocommerce' ), wc_price( $data['eligible_total'] ), esc_html( $names ) );
		} else {
			/* translators: %s: product names */
			$text = sprintf( __( 'Wallet payment is not available for this order because your cart contains: %s.', 'wallet-system-for-woocommerce' ), esc_html( $names ) );
		}
		return (string) apply_filters( 'wps_wsfw_wallet_exclusion_notice', $text, $data );
	}

	/**
	 * Classic cart / checkout notice.
	 */
	public function print_notice() {
		$text = $this->notice_text();
		if ( '' !== $text ) {
			wc_print_notice( $text, 'notice' );
		}
	}

	/**
	 * Cart / Checkout block notice.
	 *
	 * @param string $html block html.
	 * @return string
	 */
	public function block_notice( $html ) {
		$text = $this->notice_text();
		if ( '' === $text ) {
			return $html;
		}
		return '<div class="woocommerce-info wps-wsfw-wallet-exclusion-notice" role="status">' . wp_kses_post( $text ) . '</div>' . $html;
	}

	/*
	|--------------------------------------------------------------------------
	| Admin.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Add settings fields before the submit button of the general tab.
	 *
	 * @param array $settings settings.
	 * @return array
	 */
	public function add_settings( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}

		$product_options = array();
		foreach ( $this->get_excluded_products() as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$product_options[ $id ] = wp_strip_all_tags( $product->get_formatted_name() );
			}
		}
		$cat_options = array();
		$terms       = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_options[ $term->term_id ] = $term->name;
			}
		}

		$fields = array(
			array(
				'title'       => __( 'Exclude Products From Wallet Payment', 'wallet-system-for-woocommerce' ),
				'type'        => 'multiselect',
				'description' => __( 'Search products that can not be paid with the wallet. You can also tick "Disallow wallet payment" on the product edit screen.', 'wallet-system-for-woocommerce' ),
				'name'        => self::OPT_PRODUCTS,
				'id'          => self::OPT_PRODUCTS,
				'value'       => array_map( 'strval', array_keys( $product_options ) ),
				'class'       => 'wsfw-multiselect-class wps-wsfw-product-search',
				'options'     => $product_options,
			),
			array(
				'title'       => __( 'Exclude Categories From Wallet Payment', 'wallet-system-for-woocommerce' ),
				'type'        => 'multiselect',
				'description' => __( 'Products in these categories (and their sub-categories) can not be paid with the wallet.', 'wallet-system-for-woocommerce' ),
				'name'        => self::OPT_CATS,
				'id'          => self::OPT_CATS,
				'value'       => array_map( 'strval', $this->get_excluded_categories() ),
				'class'       => 'wsfw-multiselect-class wps-defaut-multiselect',
				'options'     => $cat_options,
			),
			array(
				'title'       => __( 'When Cart Has An Excluded Item', 'wallet-system-for-woocommerce' ),
				'type'        => 'select',
				'description' => __( 'The wallet gateway is always hidden. Choose whether partial wallet payment is also turned off, or allowed for the eligible items only.', 'wallet-system-for-woocommerce' ),
				'name'        => self::OPT_MODE,
				'id'          => self::OPT_MODE,
				'value'       => $this->get_mode(),
				'class'       => 'wsfw-select-class',
				'options'     => array(
					'hide'    => __( 'Do not allow wallet payment', 'wallet-system-for-woocommerce' ),
					'partial' => __( 'Allow partial wallet payment for eligible items', 'wallet-system-for-woocommerce' ),
				),
			),
		);

		$last = end( $settings );
		if ( is_array( $last ) && isset( $last['type'] ) && in_array( $last['type'], array( 'submit', 'button' ), true ) ) {
			$button = array_pop( $settings );
			return array_merge( $settings, $fields, array( $button ) );
		}
		return array_merge( $settings, $fields );
	}

	/**
	 * Sanitize the ID lists after the core general-tab save (it stores them as text arrays).
	 *
	 * @param mixed $value value.
	 * @return int[]
	 */
	public static function sanitize_id_list( $value ) {
		return array_values( array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : array() ) ) ) );
	}

	/**
	 * Ajax product search for the excluded products field.
	 *
	 * @param string $hook hook.
	 */
	public function admin_scripts( $hook ) {
		if ( ! wp_script_is( 'wps-wsfw-select2', 'enqueued' ) ) {
			return;
		}
		$args = wp_json_encode(
			array(
				'ajaxurl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'search-products' ),
				'placeholder' => __( 'Search for a product…', 'wallet-system-for-woocommerce' ),
			)
		);
		$js   = 'jQuery(function($){var a=' . $args . ';$(".wps-wsfw-product-search").each(function(){$(this).select2({width:"100%",placeholder:a.placeholder,minimumInputLength:3,ajax:{url:a.ajaxurl,dataType:"json",delay:250,data:function(p){return{term:p.term,action:"woocommerce_json_search_products_and_variations",security:a.nonce};},processResults:function(d){var r=[];$.each(d||{},function(id,t){r.push({id:id,text:$("<div>").html(t).text()});});return{results:r};}}});});});';
		wp_add_inline_script( 'wps-wsfw-select2', $js );
	}

	/**
	 * Product edit checkbox.
	 */
	public function product_checkbox() {
		echo '<div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::PRODUCT_META,
				'label'       => __( 'Disallow wallet payment', 'wallet-system-for-woocommerce' ),
				'description' => __( 'Customers can not pay for this product with their wallet.', 'wallet-system-for-woocommerce' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save product edit checkbox.
	 *
	 * @param WC_Product $product product.
	 */
	public function save_product_checkbox( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product save nonce.
		$product->update_meta_data( self::PRODUCT_META, isset( $_POST[ self::PRODUCT_META ] ) ? 'yes' : 'no' );
	}
}
