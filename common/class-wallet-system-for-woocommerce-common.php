<?php
/**
 * Order Factory
 *
 * The WooCommerce order factory creating the right order objects.
 *
 * @version 2.5.0
 * @package Wallet_System_For_Woocommerce
 */

use Automattic\WooCommerce\Utilities\OrderUtil;
/**
 * The common functionality of the plugin.
 *
 * @link       https://wpswings.com/
 * @since      1.0.0
 *
 * @package    Wallet_System_For_Woocommerce
 * @subpackage Wallet_System_For_Woocommerce/common
 */

/**
 * The common functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the common stylesheet and JavaScript.
 * namespace wallet_system_for_woocommerce_common.
 *
 * @package    Wallet_System_For_Woocommerce
 * @subpackage Wallet_System_For_Woocommerce/common
 * @author     WP Swings <webmaster@wpswings.com>
 */
class Wallet_System_For_Woocommerce_Common {
	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the JavaScript for the common side of the site.
	 *
	 * @since    1.0.0
	 */
	public function wsfw_common_enqueue_scripts() {
		$enable = get_option( 'wps_wsfw_enable', '' );
		if ( ! isset( $enable ) || 'on' !== $enable ) {
			return;
		}

		wp_register_script( $this->plugin_name . 'common', WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_URL . 'common/src/js/wallet-system-for-woocommerce-common.js', array( 'jquery' ), $this->version, false );
		wp_localize_script(
			$this->plugin_name . 'common',
			'wsfw_common_param',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
			)
		);
		wp_enqueue_script( $this->plugin_name . 'common' );
	}


	/**
	 * Make rechargeable product purchasable
	 *
	 * @param boolean           $is_purchasable check product is purchasable or not.
	 * @param WC_Product object $product product object.
	 * @return boolean
	 */
	public function wps_wsfw_wallet_recharge_product_purchasable( $is_purchasable, $product ) {
		$product_id = get_option( 'wps_wsfw_rechargeable_product_id', '' );
		if ( ! empty( $product_id ) ) {
			if ( $product_id == $product->get_id() ) {
				$is_purchasable = true;
			}
		}
		return $is_purchasable;
	}

	/**
	 * Show message for guest user.
	 *
	 * @param string $wpg_message message to be shown on form submission.
	 * @param string $type error type.
	 * @return void
	 */
	public function show_message_for_guest_user( $wpg_message, $type = 'error' ) {
		$wpg_notice = '<div class="woocommerce"><p class="' . esc_attr( $type ) . '">' . $wpg_message . '</p>	</div>';
		echo wp_kses_post( $wpg_notice );
	}

	/**
	 * Shortcodes for wallet.
	 *
	 * @return void
	 */
	public function wps_wsfw_wallet_shortcodes() {
		add_shortcode( 'WPS_WALLET_RECHARGE', array( $this, 'wps_wsfw_elementor_wallet_recharge' ) );
		add_shortcode( 'WPS_WALLET_TRANSFER', array( $this, 'wps_wsfw_elementor_wallet_transfer' ) );
		add_shortcode( 'WPS_WITHDRAWAL_REQUEST', array( $this, 'wps_wsfw_elementor_wallet_withdrawal' ) );
		add_shortcode( 'WPS_WALLET_TRANSACTIONS', array( $this, 'wps_wsfw_elementor_wallet_transactions' ) );
	}

	/**
	 * Show wallet recharge page according to shortcode.
	 *
	 * @return string
	 */
	public function wps_wsfw_elementor_wallet_recharge() {
		ob_start();
		if ( ! is_user_logged_in() ) {
			$this->show_message_for_guest_user( esc_html__( 'You are not logged in, please log in first for recharging the wallet.', 'wallet-system-for-woocommerce' ), 'woocommerce-error' );
		} else {
			include WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_PATH . 'elementor-widget/wps-wsfw-elementor-wallet-recharge.php';
		}
		return ob_get_clean();
	}

	/**
	 * Show wallet transfer page according to shortcode.
	 *
	 * @return string
	 */
	public function wps_wsfw_elementor_wallet_transfer() {
		ob_start();
		if ( ! is_user_logged_in() ) {
			$this->show_message_for_guest_user( esc_html__( 'You are not logged in, please log in first for transferring the wallet amount.', 'wallet-system-for-woocommerce' ), 'woocommerce-error' );
		} else {
			include WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_PATH . 'elementor-widget/wps-wsfw-elementor-wallet-transfer.php';
		}
		return ob_get_clean();
	}

	/**
	 * Show wallet withdrawal page according to shortcode.
	 *
	 * @return string
	 */
	public function wps_wsfw_elementor_wallet_withdrawal() {
		ob_start();
		if ( ! is_user_logged_in() ) {
			$this->show_message_for_guest_user( esc_html__( 'You are not logged in, please log in first for requesting wallet withdrawal.', 'wallet-system-for-woocommerce' ), 'woocommerce-error' );
		} else {
			include WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_PATH . 'elementor-widget/wps-wsfw-elementor-wallet-withdrawal.php';
		}
		return ob_get_clean();
	}

	/**
	 * Show wallet transaction page according to shortcode.
	 *
	 * @return string
	 */
	public function wps_wsfw_elementor_wallet_transactions() {
		ob_start();
		if ( ! is_user_logged_in() ) {
			$this->show_message_for_guest_user( esc_html__( 'You are not logged in, please log in first to see wallet transactions.', 'wallet-system-for-woocommerce' ), 'woocommerce-error' );
		} else {
			include WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_PATH . 'elementor-widget/wps-wsfw-elementor-wallet-transactions.php';
		}
		return ob_get_clean();
	}

	/**
	 * Show message on form submit
	 *
	 * @param string $wpg_message message to be shown on form submission.
	 * @param string $type error type.
	 * @return void
	 */
	public function show_message_on_wallet_form_submit( $wpg_message, $type = 'woocommerce-error' ) {
		$wpg_notice = '<div class="woocommerce"><p class="' . esc_attr( $type ) . '">' . $wpg_message . '</p>	</div>';
		echo wp_kses_post( $wpg_notice );
	}


	/** Cashback functionality start here */

	/**
	 * This function is used to give cashback on order complete
	 *
	 * @param int    $order_id order id.
	 * @param string $old_status old status.
	 * @param string $new_status new status.
	 * @return void
	 */
	public function wsfw_cashback_on_complete_order( $order_id, $old_status, $new_status ) {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$order          = wc_get_order( $order_id );

		if ( 'on' != get_option( 'wps_wsfw_enable_cashback' ) ) {
			return;
		}

		$userid = $order->get_user_id();
		// Check if the user is eligible for cashback based on user role.
		if ( ! $this->wps_wsfw_restrict_cashback_amount_user_role_wise( $userid ) ) {

			return false;
		}

		$payment_method = $order->get_payment_method();
		$restrict_gatewaay  = ! empty( get_option( 'wps_wsfw_multiselect_cashback_restrict' ) ) ? get_option( 'wps_wsfw_multiselect_cashback_restrict' ) : array();
		if ( in_array( $payment_method, $restrict_gatewaay ) ) {
			return;
		}

		if ( $old_status != $new_status ) {

			$order                  = wc_get_order( $order_id );

			if ( empty( $userid ) ) {
				return;
			}
			$order_items            = $order->get_items();
			$order_total            = $order->get_total();
			$order_shipping = $order->get_shipping_total();
			$order_total_tax = $order->get_total_tax();

			if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
				// HPOS usage is enabled.
				$order_total_meta = $order->get_meta( 'wps_wsfw_order_total', true );
				if ( ! empty( $order_total_meta ) ) {
					$order_total = $order_total_meta;
				}
			} else {
				$order_total_meta = get_post_meta( $order_id, 'wps_wsfw_order_total', true );
				if ( ! empty( $order_total_meta ) ) {
					$order_total = $order_total_meta;
				}
			}

			$order_currency         = $order->get_currency();
			$walletamount           = get_user_meta( $userid, 'wps_wallet', true );
			$walletamount           = empty( $walletamount ) ? 0 : $walletamount;
			$wps_wallet_cashback_bal = get_user_meta( $userid, 'wps_wallet_cashback_bal', true );
			$wps_wallet_cashback_bal = empty( $wps_wallet_cashback_bal ) ? 0 : $wps_wallet_cashback_bal;
			$walletamount     = apply_filters( 'wps_wsfw_convert_to_base_price', $walletamount );

			$wallet_user            = get_user_by( 'id', $userid );
			$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
			$send_email_enable      = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );
			$payment_method         = $order->get_payment_method();
			$wallet_id              = get_option( 'wps_wsfw_rechargeable_product_id', '' );
			$cashback_process       = get_option( 'wps_wsfw_multiselect_category' );
			$cashback_process       = is_array( $cashback_process ) && ! empty( $cashback_process ) ? $cashback_process : array();
			$updated                = false;
			$cashback_amount_order  = 0;
			$credited_amount        = 0;
			$wps_send_mail          = false;
			$wsfw_cashbak_type      = get_option( 'wps_wsfw_cashback_type' );
			$wsfw_max_cashbak_amount = ! empty( get_option( 'wps_wsfw_cashback_amount_max' ) ) ? get_option( 'wps_wsfw_cashback_amount_max' ) : 20;
			$order_subtotal       = $order->get_subtotal();
			if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
				// HPOS usage is enabled.

				$order_subtotal_meta = $order->get_meta( 'wps_wsfw_order_subtotal', true );
				if ( ! empty( $order_subtotal_meta ) ) {
					$order_subtotal = $order_subtotal_meta;
				}
			} else {

				$order_subtotal_meta = get_post_meta( $order_id, 'wps_wsfw_order_subtotal', true );
				if ( ! empty( $order_subtotal_meta ) ) {
					$order_subtotal = $order_subtotal_meta;
				}
			}

			$wsfw_min_cart_amount = ! empty( get_option( 'wps_wsfw_cart_amount_min' ) ) ? get_option( 'wps_wsfw_cart_amount_min' ) : '';
			if ( floatval( $order_subtotal ) < floatval( $wsfw_min_cart_amount ) ) {
				return;
			}

			if ( ! empty( $cashback_process ) && in_array( $new_status, $cashback_process ) ) {

				if ( ! empty( $order_items ) ) {
					foreach ( $order_items as $item_id => $item ) {
						$product_id = $item->get_product_id();
						if ( isset( $product_id ) && ! empty( $product_id ) && $product_id == $wallet_id ) {
							if ( 'on' == get_option( 'wps_wsfw_cashback_wallet_recharge' ) ) {
								$allow_refund = true;
							} else {
								$allow_refund = false;
							}
						} else {
							$allow_refund = true;
						}
					}
				}

				if ( $allow_refund ) {
					$wps_cash_back_provided = '';
					if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
						// HPOS usage is enabled.
						$wps_cash_back_provided = $order->get_meta( 'wps_cash_back_provided', true );
					} else {
						$wps_cash_back_provided = get_post_meta( $order_id, 'wps_cash_back_provided', true );
					}

					$wps_wsfw_cashback_rule = get_option( 'wps_wsfw_cashback_rule', '' );

					if ( ! isset( $wps_cash_back_provided ) || empty( $wps_cash_back_provided ) ) {
						if ( 'cartwise' === $wps_wsfw_cashback_rule ) {
							if ( $order_total > 0 ) {
								$cashback_amount_order = $this->wsfw_get_calculated_cashback_amount( $order_total, $product_id, 1 );
								/**
								 * Filter the cashback credited for an order (cart-wise rule).
								 *
								 * @since 2.8.3
								 * @param float    $cashback_amount_order cashback amount.
								 * @param WC_Order $order                 order.
								 * @param string   $rule                  cashback rule (cartwise|catwise).
								 */
								$cashback_amount_order = (float) apply_filters( 'wps_wsfw_order_cashback_amount', $cashback_amount_order, $order, 'cartwise' );
								if ( $cashback_amount_order > 0 ) {
									$credited_amount     = apply_filters( 'wps_wsfw_convert_to_base_price', $cashback_amount_order );
									$walletamount       += $credited_amount;
									$wps_wallet_cashback_bal += $credited_amount;
									update_user_meta( $userid, 'wps_wallet', $walletamount );
									update_user_meta( $userid, 'wps_wallet_cashback_bal', $wps_wallet_cashback_bal );

									if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
										// HPOS usage is enabled.
										$order->update_meta_data( 'wps_cashback_receive_amount1', $credited_amount );
										$order->update_meta_data( 'wps_cash_back_provided', 'done' );
										$order->save();

									} else {
										update_post_meta( $order_id, 'wps_cashback_receive_amount2', $credited_amount );
										update_post_meta( $order_id, 'wps_cash_back_provided', 'done' );
									}
									$wps_send_mail = true;
								}
							}
						} elseif ( ! empty( $order_items ) ) {
							foreach ( $order_items as $order_key => $order_values ) {
								$product_id   = $order_values->get_product_id();
								$qty = $order_values->get_quantity();
								$wps_cat_wise = $this->wps_get_cashback_cat_wise( $product_id );

								if ( $wps_cat_wise ) {
									$product_obj = wc_get_product( $product_id );
									if ( is_object( $product_obj ) ) {
										$product_price         = $order->get_line_subtotal( $order_values );
										$cashback_amount_order = $this->wsfw_get_calculated_cashback_amount( $product_price, $product_id, $qty );
										$product_cats_ids = wc_get_product_term_ids( $product_id, 'product_cat' );
										$is_pro_plugin = false;
										$is_pro_plugin = apply_filters( 'wsfw_check_pro_plugin_common', $is_pro_plugin );

										$pro_cashback_amount_order = apply_filters( 'wsfw_wallet_cashback_using_catwise', $product_cats_ids, $product_id, $qty );
										 // LOAD THE WC LOGGER.
										if ( ! is_array( $pro_cashback_amount_order ) && 0 == $pro_cashback_amount_order ) {
											$cashback_amount_order += $pro_cashback_amount_order;
										} else {
											$cashback_amount_order = $cashback_amount_order;

										}

										if ( $cashback_amount_order > 0 ) {
											// Ensure $credited_amount is defined and is a numeric value.
											if ( ! isset( $credited_amount ) || ! is_numeric( $credited_amount ) ) {
												$credited_amount = 0; // Default to 0 if not set or not numeric.
											}

											// Get the cashback amount from the filter.
											$cashback_base_price = apply_filters( 'wps_wsfw_convert_to_base_price', $cashback_amount_order );

											// Check if $cashback_base_price is an array and get the value at index 0.
											if ( is_array( $cashback_base_price ) && isset( $cashback_base_price[0] ) ) {
												$cashback_base_price = $cashback_base_price[0];
											}
											// Ensure the filtered value is numeric.
											if ( ! is_numeric( $cashback_base_price ) ) {
												$cashback_base_price = 0; // Default to 0 if the result is not numeric.
											}
											if ( $is_pro_plugin ) {

												if ( ! empty( $pro_cashback_amount_order ) ) {
													$credited_amount += $pro_cashback_amount_order;
												} else {
													$credited_amount += $cashback_amount_order;
												}
											} else {

												$credited_amount += $cashback_base_price;
											}

											$updated = true;

										}
									}
								}
							}

							if ( $updated ) {
								if ( 'percent' === $wsfw_cashbak_type ) {
									if ( $credited_amount <= $wsfw_max_cashbak_amount ) {
										$credited_amount = $credited_amount;
									} else {
										$credited_amount = $wsfw_max_cashbak_amount;
									}
								} else {
									$credited_amount = $credited_amount;
								}
							}

							/** This filter is documented in the cart-wise branch above. */
							$credited_amount = (float) apply_filters( 'wps_wsfw_order_cashback_amount', $updated ? (float) $credited_amount : 0, $order, 'catwise' );

							if ( $credited_amount > 0 ) {
								$walletamount         += $credited_amount;
								$cashback_amount_order = $credited_amount;
								$wps_wallet_cashback_bal += $credited_amount;
								update_user_meta( $userid, 'wps_wallet', $walletamount );
								update_user_meta( $userid, 'wps_wallet_cashback_bal', $wps_wallet_cashback_bal );
								if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
									// HPOS usage is enabled.
									$order->update_meta_data( 'wps_cashback_receive_amount3', $credited_amount );
									$order->update_meta_data( 'wps_cash_back_provided', 'done' );
									$order->save();

								} else {
									update_post_meta( $order_id, 'wps_cashback_receive_amount4', $credited_amount );
									update_post_meta( $order_id, 'wps_cash_back_provided', 'done' );
								}
								$wps_send_mail = true;
							}
						}
					}

					if ( $wps_send_mail ) {
						$balance   = $order->get_currency() . ' ' . $cashback_amount_order;
						if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
							$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
							$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
							$mail_text .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through cashback.', 'wallet-system-for-woocommerce' );
							$to         = $wallet_user->user_email;
							$from       = get_option( 'admin_email' );
							$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
							$headers    = 'MIME-Version: 1.0' . "\r\n";
							$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
							$headers   .= 'From: ' . $from . "\r\n" .
								'Reply-To: ' . $to . "\r\n";

							if ( key_exists( 'wps_wswp_wallet_credit_cashback', WC()->mailer()->emails ) ) {

								$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit_cashback'];

								if ( ! empty( $customer_email ) ) {
									$user       = get_user_by( 'id', $userid );
									$balance_mail = $balance;
									$user_name       = $user->first_name . ' ' . $user->last_name;
									$customer_email->trigger( $userid, $user_name, $balance_mail, '' );
								}
							} else {
								$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );

							}
						}
						$transaction_type = __( 'Wallet credited through cashback ', 'wallet-system-for-woocommerce' ) . ' <a href="' . admin_url( 'post.php?post=' . $order_id . '&action=edit' ) . '" >#' . $order_id . '</a>';
						$transaction_data = array(
							'user_id'          => $userid,
							'amount'           => $cashback_amount_order,
							'currency'         => $order->get_currency(),
							'payment_method'   => $payment_method,
							'transaction_type' => htmlentities( $transaction_type ),
							'transaction_type_1' => 'credit',
							'credit_source'      => 'cashback', // Credit expiry / recharge bonus (WPS-8566).
							'order_id'         => $order_id,
							'note'             => '',
						);
						$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
					}
				}
			}

			/** Cashback refund process start here */

			if ( 'completed' == $old_status && 'refunded' == $new_status ) {

				if ( ! empty( $order_items ) ) {
					foreach ( $order_items as $item_id => $item ) {
						$product_id = $item->get_product_id();
						if ( isset( $product_id ) && ! empty( $product_id ) && $product_id != $wallet_id ) {
							$allow_refund = true;
						} else {
							$allow_refund = false;
						}
					}
				}

				if ( $allow_refund ) {
					$wps_cashback_receive_amount = '';
					if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
						// HPOS usage is enabled.
						$wps_cashback_receive_amount = $order->get_meta( 'wps_cashback_receive_amount5', true );
					} else {
						$wps_cashback_receive_amount = get_post_meta( $order_id, 'wps_cashback_receive_amount6', true );
					}
					$updated                     = false;

					if ( $wps_cashback_receive_amount > 0 ) {
						$wps_cash_back_refunded = '';
						if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
							// HPOS usage is enabled.
							$wps_cash_back_refunded = $order->get_meta( 'wps_cash_back_refunded', true );
						} else {
							$wps_cash_back_refunded = get_post_meta( $order_id, 'wps_cash_back_refunded', true );
						}
						if ( ! isset( $wps_cash_back_refunded ) || empty( $wps_cash_back_refunded ) ) {
							$walletamount        = get_user_meta( $userid, 'wps_wallet', true );
							$walletamount        = empty( $walletamount ) ? 0 : $walletamount;
							$wps_cashback_amount = $walletamount - $wps_cashback_receive_amount;
							$debited_amount      = apply_filters( 'wps_wsfw_convert_to_base_price', $wps_cashback_amount );
							update_user_meta( $userid, 'wps_wallet', $debited_amount );

							if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
								// HPOS usage is enabled.
								$order->update_meta_data( 'wps_cash_back_refunded', 'done' );
								$order->save();

							} else {
								update_post_meta( $order_id, 'wps_cash_back_refunded', 'done' );
							}
							$updated = true;
						}
					}

					if ( $updated ) {
						$balance   = $order->get_currency() . ' ' . $wps_cashback_receive_amount;
						if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
							$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
							$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
							;
							$mail_text .= __( 'Wallet debited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through order refunded.', 'wallet-system-for-woocommerce' );
							$to         = $wallet_user->user_email;
							$from       = get_option( 'admin_email' );
							$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
							$headers    = 'MIME-Version: 1.0' . "\r\n";
							$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
							$headers   .= 'From: ' . $from . "\r\n" .
								'Reply-To: ' . $to . "\r\n";

							if ( key_exists( 'wps_wswp_wallet_debit', WC()->mailer()->emails ) ) {

								$customer_email = WC()->mailer()->emails['wps_wswp_wallet_debit'];
								if ( ! empty( $customer_email ) ) {
									$user       = get_user_by( 'id', $userid );
									$balance_mail = $balance;
									$user_name       = $user->first_name . ' ' . $user->last_name;
									$customer_email->trigger( $userid, $user_name, $balance_mail, '' );
								}
							} else {

								$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
							}
						}
						$transaction_type = __( 'Wallet debited through ', 'wallet-system-for-woocommerce' ) . $new_status . ' <a href="' . admin_url( 'post.php?post=' . $order_id . '&action=edit' ) . '" >#' . $order_id . '</a>';
						$transaction_data = array(
							'user_id'          => $userid,
							'amount'           => $wps_cashback_receive_amount,
							'currency'         => $order->get_currency(),
							'payment_method'   => $payment_method,
							'transaction_type' => htmlentities( $transaction_type ),
							'transaction_type_1' => 'debit',
							'order_id'         => $order_id,
							'note'             => '',
						);
						$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
					}
				}
			}

			/** Cashback return after order cancelation */

			$wsfw_array_ordr_status = array( 'processing', 'on-hold', 'pending', 'completed' );
			if ( in_array( $old_status, $wsfw_array_ordr_status ) && 'cancelled' == $new_status ) {
				if ( ! empty( $order_items ) ) {
					foreach ( $order_items as $item_id => $item ) {
						$product_id = $item->get_product_id();
						if ( isset( $product_id ) && ! empty( $product_id ) && $product_id != $wallet_id ) {
							$allow_refund = true;
						} else {
							$allow_refund = false;
						}
					}
				}

				if ( $allow_refund ) {
					$wps_cashback_receive_amount = '';
					if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
						// HPOS usage is enabled.
						$wps_cashback_receive_amount = $order->get_meta( 'wps_cashback_receive_amount7', true );
					} else {
						$wps_cashback_receive_amount = get_post_meta( $order_id, 'wps_cashback_receive_amount8', true );
					}
					$updated                     = false;

					if ( $wps_cashback_receive_amount > 0 ) {
						$wps_cash_back_refunded = '';
						if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
							// HPOS usage is enabled.
							$wps_cash_back_refunded = $order->get_meta( 'wps_cash_back_cancelled', true );
						} else {
							$wps_cash_back_refunded = get_post_meta( $order_id, 'wps_cash_back_cancelled', true );
						}
						if ( ! isset( $wps_cash_back_refunded ) || empty( $wps_cash_back_refunded ) ) {
							$walletamount        = get_user_meta( $userid, 'wps_wallet', true );
							$walletamount        = empty( $walletamount ) ? 0 : $walletamount;
							$wps_cashback_amount = $walletamount - $wps_cashback_receive_amount;
							$debited_amount      = apply_filters( 'wps_wsfw_convert_to_base_price', $wps_cashback_amount );
							update_user_meta( $userid, 'wps_wallet', $debited_amount );
							if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
								// HPOS usage is enabled.
								$order->update_meta_data( 'wps_cash_back_cancelled', 'done' );
								$order->save();

							} else {
								update_post_meta( $order_id, 'wps_cash_back_cancelled', 'done' );
							}

							$updated = true;
						}
					}

					if ( $updated ) {
						$balance   = $order->get_currency() . ' ' . $wps_cashback_receive_amount;
						if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
							$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
							$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
							;
							$mail_text .= __( 'Wallet debited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through order cancelled.', 'wallet-system-for-woocommerce' );
							$to         = $wallet_user->user_email;
							$from       = get_option( 'admin_email' );
							$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
							$headers    = 'MIME-Version: 1.0' . "\r\n";
							$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
							$headers   .= 'From: ' . $from . "\r\n" .
								'Reply-To: ' . $to . "\r\n";

							if ( key_exists( 'wps_wswp_wallet_debit', WC()->mailer()->emails ) ) {

								$customer_email = WC()->mailer()->emails['wps_wswp_wallet_debit'];
								if ( ! empty( $customer_email ) ) {
									$user       = get_user_by( 'id', $userid );
									$balance_mail = $balance;
									$user_name       = $user->first_name . ' ' . $user->last_name;
									$customer_email->trigger( $userid, $user_name, $balance_mail, '' );
								}
							} else {

								$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
							}
						}
						$transaction_type = __( 'Wallet debited through ', 'wallet-system-for-woocommerce' ) . $new_status . ' <a href="' . admin_url( 'post.php?post=' . $order_id . '&action=edit' ) . '" >#' . $order_id . '</a>';
						$transaction_data = array(
							'user_id'          => $userid,
							'amount'           => $wps_cashback_receive_amount,
							'currency'         => $order->get_currency(),
							'payment_method'   => $payment_method,
							'transaction_type' => htmlentities( $transaction_type ),
							'transaction_type_1' => 'debit',
							'order_id'         => $order_id,
							'note'             => '',
						);
						$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
					}
				}
			}
		}
	}

	/**
	 * This function is used to calculate cashback.
	 *
	 * @param [type] $order_total contain order totol amount.
	 * @param [type] $product_id contain product id.
	 * @param [type] $qty contain quantity.
	 * @return int
	 */
	public function wsfw_get_calculated_cashback_amount( $order_total, $product_id, $qty ) {
		$cashback_amount         = 0;
		$wsfw_max_cashbak_amount = ! empty( get_option( 'wps_wsfw_cashback_amount_max' ) ) ? get_option( 'wps_wsfw_cashback_amount_max' ) : 0;
		$wsfw_cashbak_amount     = ! empty( get_option( 'wps_wsfw_cashback_amount' ) ) ? get_option( 'wps_wsfw_cashback_amount' ) : 0;
		$wsfw_cashbak_type       = get_option( 'wps_wsfw_cashback_type' );
		$wsfw_min_cart_amount    = ! empty( get_option( 'wps_wsfw_cart_amount_min' ) ) ? get_option( 'wps_wsfw_cart_amount_min' ) : 0;
		$wps_wsfw_cashback_rule  = get_option( 'wps_wsfw_cashback_rule', '' );

		if ( 'cartwise' === $wps_wsfw_cashback_rule ) {
			if ( $order_total > $wsfw_min_cart_amount ) {

				if ( 'percent' === $wsfw_cashbak_type ) {

					$total                        = $order_total;
					$total                        = apply_filters( 'wps_wsfw_wallet_calculate_cashback_on_total_amount_order_atatus', $order_total );
					$wsfw_percent_cashback_amount = $total * ( $wsfw_cashbak_amount / 100 );

					if ( ! empty( $wsfw_max_cashbak_amount ) ) {
						if ( $wsfw_percent_cashback_amount <= $wsfw_max_cashbak_amount ) {
							$cashback_amount += $wsfw_percent_cashback_amount;
						} else {
							$cashback_amount += $wsfw_max_cashbak_amount;
						}
					} else {
						$cashback_amount += $wsfw_percent_cashback_amount;
					}
				} elseif ( $wsfw_cashbak_amount > 0 ) {
						$cashback_amount += $wsfw_cashbak_amount;
				}
			}
		} else {
			$product_cats_ids = wc_get_product_term_ids( $product_id, 'product_cat' );
			$wps_wsfwp_cashback_amount = apply_filters( 'wsfw_wallet_cashback_using_catwise', $product_cats_ids, $product_id, $qty );

			if ( ! empty( $order_total ) ) {
				if ( 'percent' === $wsfw_cashbak_type ) {

					$total                        = $order_total;
					$total                        = apply_filters( 'wps_wsfw_wallet_calculate_cashback_on_total_amount_order_atatus', $order_total );
					$wsfw_percent_cashback_amount = $total * ( $wsfw_cashbak_amount / 100 );
					$wps_wsfwp_cashback_type = get_term_meta( $product_cats_ids, '_wps_wsfwp_cashback_type', true );
					if ( 'percent' == $wps_wsfwp_cashback_type && $wps_wsfwp_cashback_type ) {

						if ( ! empty( $wsfw_max_cashbak_amount ) ) {
							if ( $wps_wsfwp_cashback_amount <= $wsfw_max_cashbak_amount ) {
								$cashback_amount += $wps_wsfwp_cashback_amount;
							} else {
								$cashback_amount += $wsfw_max_cashbak_amount;
							}
						} else {
							$cashback_amount += $wps_wsfwp_cashback_amount;
						}
					} else {
						$cashback_amount += $wsfw_percent_cashback_amount;
					}
				} elseif ( $wps_wsfwp_cashback_amount > 0 && ! ( is_array( $wps_wsfwp_cashback_amount ) ) ) {
						$cashback_amount += $wps_wsfwp_cashback_amount;
				} else if ( $wsfw_cashbak_amount > 0 ) {
					$cashback_amount += $wsfw_cashbak_amount;
				}
			}
		}

		return $cashback_amount;
	}

	/**
	 * This funtion is used to give category wise cashback.
	 *
	 * @param int $product_id product id.
	 * @return bool
	 */
	public function wps_get_cashback_cat_wise( $product_id ) {
		if ( ! empty( $product_id ) ) {
			$terms                              = get_the_terms( $product_id, 'product_cat' );

			$max_id = '';
			if ( ! empty( $terms ) ) {
				$max_id = $terms[0]->term_id;
				$max_value = get_term_meta( $terms[0]->term_id, '_wps_wsfwp_category_rule', true );
				foreach ( $terms as $key => $value ) {
					$temp = get_term_meta( $value->term_id, '_wps_wsfwp_category_rule', true );
					if ( $max_value < $temp ) {
						$max_value = $temp;
						$max_id = $value->term_id;
					}
				}
			}

			$term_id = $max_id;
			$wps_wsfw_multiselect_category_rule = get_option( 'wps_wsfw_multiselect_category_rule', array() );
			$wps_wsfwp_category_rule = get_term_meta( $term_id, '_wps_wsfwp_category_rule', true );
			$check = false;
			$check = apply_filters( 'wsfw_check_pro_plugin_common', $check );
			if ( true == $check && ! empty( $wps_wsfwp_category_rule ) ) {
				$wps_wsfw_multiselect_category_rule = array();
				$wps_wsfw_multiselect_category_rule[] = $wps_wsfwp_category_rule;
			}
			$wps_wsfw_multiselect_category_rule = is_array( $wps_wsfw_multiselect_category_rule ) && ! empty( $wps_wsfw_multiselect_category_rule ) ? $wps_wsfw_multiselect_category_rule : array();
			$flag                               = false;
			if ( ! empty( $wps_wsfw_multiselect_category_rule ) && is_array( $wps_wsfw_multiselect_category_rule ) ) {
				if ( ! empty( $terms ) && is_array( $terms ) ) {
					foreach ( $terms as $terms_key => $terms_values ) {
						$product_cat_slug = $terms_values->name;
						if ( in_array( $product_cat_slug, $wps_wsfw_multiselect_category_rule ) ) {
							$flag = true;
						}
					}
				}
			}
		}
		return $flag;
		;
	}

	/** Comment feature start here */

	/**
	 * This function is used to give.
	 *
	 * @param int    $comment_ids comment id.
	 * @param string $comment_approved status.
	 * @return void
	 */
	public function wps_wsfw_comment_amount_function( $comment_ids, $comment_approved ) {

		$user_id = get_current_user_id();
		$updated = false;
		if ( 1 === $comment_approved ) {
			$wps_wsfw_enable                         = get_option( 'wps_wsfw_enable', '' );
			$wps_wsfw_wallet_action_comment_enable   = get_option( 'wps_wsfw_wallet_action_comment_enable', '' );
			$wps_wsfw_wallet_action_comment_amount   = ! empty( get_option( 'wps_wsfw_wallet_action_comment_amount' ) ) ? get_option( 'wps_wsfw_wallet_action_comment_amount' ) : 1;
			$wps_wsfw_wallet_action_restrict_comment = get_option( 'wps_wsfw_wallet_action_restrict_comment', '' );
			$current_currency                        = apply_filters( 'wps_wsfw_get_current_currency', get_woocommerce_currency() );
			$amount = '';
			if ( 'on' === $wps_wsfw_enable && 'on' === $wps_wsfw_wallet_action_comment_enable ) {

				$walletamount           = get_user_meta( $user_id, 'wps_wallet', true );
				$walletamount           = empty( $walletamount ) ? 0 : $walletamount;
				$wallet_user            = get_user_by( 'id', $user_id );
				$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
				$send_email_enable      = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );
				// The limit is counted from the database, not from the WC session: the session
				// snapshot was taken when the form rendered, so posting repeatedly without
				// reloading the page (or with a fresh session) skipped the limit entirely.
				if ( $user_id > 0 && ! $this->wps_wsfw_comment_reward_limit_reached( $user_id, $comment_ids ) ) {
					$wps_wsfw_comment_done = get_option( $comment_ids . '_wps_wsfw_comment_done', 'not_done' );

					if ( 'not_done' === $wps_wsfw_comment_done ) {
						$amount          = $wps_wsfw_wallet_action_comment_amount;
						$credited_amount = apply_filters( 'wps_wsfw_convert_to_base_price', $wps_wsfw_wallet_action_comment_amount );
						$walletamount    += $credited_amount;
						update_user_meta( $user_id, 'wps_wallet', $walletamount );
						update_option( $comment_ids . '_wps_wsfw_comment_done', 'done' );
						$updated = true;
					}
				}
			}
		}
		if ( $updated ) {
			$balance   = $current_currency . ' ' . $amount;
			if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
				$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
				$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
				;
				$mail_text .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through product review.', 'wallet-system-for-woocommerce' );
				$to         = $wallet_user->user_email;
				$from       = get_option( 'admin_email' );
				$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
				$headers    = 'MIME-Version: 1.0' . "\r\n";
				$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
				$headers   .= 'From: ' . $from . "\r\n" .
					'Reply-To: ' . $to . "\r\n";

				if ( key_exists( 'wps_wswp_wallet_credit', WC()->mailer()->emails ) ) {

					$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit'];
					if ( ! empty( $customer_email ) ) {
						$user       = get_user_by( 'id', $user_id );
						$balance_mail = $balance;
						$user_name       = $user->first_name . ' ' . $user->last_name;
						$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
					}
				} else {

					$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
				}
			}

			$transaction_type = __( 'Wallet credited through ', 'wallet-system-for-woocommerce' ) . ' <a href="' . admin_url( 'comment.php?action=editcomment&c=' . $comment_ids ) . '" >#' . $comment_ids . '</a>';
			$transaction_data = array(
				'user_id'          => $user_id,
				'amount'           => $amount,
				'currency'         => $current_currency,
				'payment_method'   => 'Product review',
				'transaction_type' => htmlentities( $transaction_type ),
				'transaction_type_1' => 'credit',
				'order_id'         => $comment_ids,
				'note'             => '',
			);
			$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
		}
	}

	/**
	 * Whether the user has already been rewarded for the configured number of
	 * comments on the post this comment belongs to.
	 *
	 * @param int $user_id    User id of the comment author.
	 * @param int $comment_id Comment being rewarded.
	 * @return bool
	 */
	private function wps_wsfw_comment_reward_limit_reached( $user_id, $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment || (int) $comment->user_id !== (int) $user_id ) {
			return true;
		}

		$limit = get_option( 'wps_wsfw_wallet_action_restrict_comment', '' );
		$limit = '' === $limit ? 1 : (int) $limit;

		$other_comment_ids = get_comments(
			array(
				'user_id'         => $user_id,
				'post_id'         => $comment->comment_post_ID,
				'comment__not_in' => array( $comment->comment_ID ),
				'status'          => 'all',
				'fields'          => 'ids',
			)
		);

		$rewarded = 0;
		foreach ( $other_comment_ids as $other_comment_id ) {
			if ( 'done' === get_option( $other_comment_id . '_wps_wsfw_comment_done', 'not_done' ) ) {
				++$rewarded;
			}
		}

		return $rewarded >= $limit;
	}

	/**
	 * Undocumented function
	 *
	 * @param string $new_status new status.
	 * @param string $old_status old status.
	 * @param string $comment comment.
	 * @return void
	 */
	public function wps_wsfw_give_amount_on_comment( $new_status, $old_status, $comment ) {
		global $current_user;
		$updated = false;
		if ( $old_status != $new_status ) {
			$comment_id                              = $comment->comment_ID;
			$user_id                                 = $comment->user_id;
			$wps_wsfw_enable                         = get_option( 'wps_wsfw_enable', '' );
			$wps_wsfw_wallet_action_comment_enable   = get_option( 'wps_wsfw_wallet_action_comment_enable', '' );
			$wps_wsfw_wallet_action_comment_amount   = ! empty( get_option( 'wps_wsfw_wallet_action_comment_amount' ) ) ? get_option( 'wps_wsfw_wallet_action_comment_amount' ) : 1;
			$current_currency                        = apply_filters( 'wps_wsfw_get_current_currency', get_woocommerce_currency() );
			if ( 'approved' == $new_status ) {

				$walletamount           = get_user_meta( $user_id, 'wps_wallet', true );
				$walletamount           = empty( $walletamount ) ? 0 : $walletamount;
				$wallet_user            = get_user_by( 'id', $user_id );
				$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
				$send_email_enable      = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );

				if ( 'on' === $wps_wsfw_enable && 'on' === $wps_wsfw_wallet_action_comment_enable && $user_id > 0 && ! $this->wps_wsfw_comment_reward_limit_reached( $user_id, $comment_id ) ) {
					$wps_wsfw_comment_done = get_option( $comment_id . '_wps_wsfw_comment_done', 'not_done' );
					if ( 'not_done' === $wps_wsfw_comment_done ) {

						$amount          = $wps_wsfw_wallet_action_comment_amount;
						$credited_amount = apply_filters( 'wps_wsfw_convert_to_base_price', $wps_wsfw_wallet_action_comment_amount );
						$walletamount    += $credited_amount;
						update_user_meta( $user_id, 'wps_wallet', $walletamount );
						update_option( $comment_id . '_wps_wsfw_comment_done', 'done' );
						$updated = true;
					}
				}
			}
		}
		if ( $updated ) {
			$balance   = $current_currency . ' ' . $amount;
			if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
				$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
				$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
				;
				$mail_text .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through product review.', 'wallet-system-for-woocommerce' );
				$to         = $wallet_user->user_email;
				$from       = get_option( 'admin_email' );
				$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
				$headers    = 'MIME-Version: 1.0' . "\r\n";
				$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
				$headers   .= 'From: ' . $from . "\r\n" .
					'Reply-To: ' . $to . "\r\n";

				if ( key_exists( 'wps_wswp_wallet_credit', WC()->mailer()->emails ) ) {

					$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit'];
					if ( ! empty( $customer_email ) ) {
						$user       = get_user_by( 'id', $user_id );
						$balance_mail = $balance;
						$user_name       = $user->first_name . ' ' . $user->last_name;
						$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
					}
				} else {

					$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
				}
			}

			$transaction_type = __( 'Wallet credited through ', 'wallet-system-for-woocommerce' ) . ' <a href="' . admin_url( 'comment.php?action=editcomment&c=' . $comment_id ) . '" >#' . $comment_id . '</a>';
			$transaction_data = array(
				'user_id'          => $user_id,
				'amount'           => $amount,
				'currency'         => $current_currency,
				'payment_method'   => 'Product review',
				'transaction_type' => htmlentities( $transaction_type ),
				'transaction_type_1' => 'credit',
				'order_id'         => $comment_id,
				'note'             => '',
			);
			$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
		}
	}

	/**
	 * Function is used for the sending the track data
	 *
	 * @param bool $override is the bool value to override tracking value.
	 * @name wsfw_wpswings_wallet_tracker_send_event
	 * @since 1.0.0
	 */
	public function wsfw_wpswings_wallet_tracker_send_event( $override = false ) {
		require_once WC()->plugin_path() . '/includes/class-wc-tracker.php';

		$last_send = get_option( 'wpswings_tracker_last_send' );
		if ( ! apply_filters( 'wpswings_tracker_send_override', $override ) ) {
			// Send a maximum of once per week by default.
			$last_send = $this->wps_wsfw_last_send_time();
			if ( $last_send && $last_send > apply_filters( 'wpswings_tracker_last_send_interval', strtotime( '-1 week' ) ) ) {
				return;
			}
		} else {
			// Make sure there is at least a 1 hour delay between override sends, we don't want duplicate calls due to double clicking links.
			$last_send = $this->wps_wsfw_last_send_time();
			if ( $last_send && $last_send > strtotime( '-1 hours' ) ) {
				return;
			}
		}
		// Update time first before sending to ensure it is set.
		update_option( 'wpswings_tracker_last_send', time() );
		$params = WC_Tracker::get_tracking_data();
		$params['extensions']['wallet_system_for_woocommerce'] = array(
			'version' => WALLET_SYSTEM_FOR_WOOCOMMERCE_VERSION,
			'site_url' => home_url(),
			'wallet_active_users' => $this->wps_wsfw_wallet_active_users_count(),
		);
		$params = apply_filters( 'wpswings_tracker_params', $params );

		$api_url = 'https://tracking.wpswings.com/wp-json/mps-route/v1/mps-testing-data/';

		$sucess = wp_safe_remote_post(
			$api_url,
			array(
				'method'      => 'POST',
				'body'        => wp_json_encode( $params ),
			)
		);
	}



	/**
	 * Wallet active users count.
	 *
	 * @return int
	 */
	public function wps_wsfw_wallet_active_users_count() {
		$args['meta_query'] = array(
			'relation' => 'OR',
			array(
				'key'     => 'wps_wallet',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => 'wps_wallet',
				'compare' => 'NOT EXISTS',

			),
		);
		$user_data = new WP_User_Query( $args );
		$user_data = $user_data->get_results();
		$wps_wallet = array();
		if ( ! empty( $user_data ) ) {
			foreach ( $user_data as $all_user ) {
				$wps_wallet[] = get_user_meta( $all_user->ID, 'wps_wallet', true );
			}
		}
		$count = 0;
		foreach ( $wps_wallet as $key => $value ) {
			if ( $value > 0 ) {
				$count += count( $value );
			}
		}
		return $count;
	}

	/**
	 * Get the updated time.
	 *
	 * @name wps_wsfw_last_send_time
	 *
	 * @since 1.0.0
	 */
	public function wps_wsfw_last_send_time() {
		return apply_filters( 'wpswings_tracker_last_send_time', get_option( 'wpswings_tracker_last_send', false ) );
	}


	/**
	 * Add wallet for vendor module function.
	 *
	 * @param [type] $payment_mode is the payment method.
	 * @return mixed
	 */
	public function wsfw_admin_mvx_list_mxfdxfodules( $payment_mode ) {
		$payment_mode['wallet_payment'] = __( 'Wallet', 'wallet-system-for-woocommerce' );
		return $payment_mode;
	}

	/**
	 * Add status to order function
	 *
	 * @param [type] $payment_mode is the payment status.
	 * @return mixed
	 */
	public function wsfw_mvx_parent_order_to_vendor_order_statuses_to_sync( $payment_mode ) {
		$payment_mode = array( 'on-hold', 'pending', 'processing', 'cancelled', 'failed', 'completed' );
		return $payment_mode;
	}

	/**
	 * Add status to order function through multivendor
	 *
	 * @param [type] $order_id is the order id.
	 * @param [type] $old_status is the previous status.
	 * @param [type] $new_status is the new status.
	 * @return void
	 */
	public function wsfw_wsfw_commission_ordeer_status_change( $order_id, $old_status, $new_status ) {

		$parent_order_id = '';
		if ( function_exists( 'mvx_get_order' ) ) {
			$is_vendor_order = ( $order_id ) ? mvx_get_order( $order_id ) : false;
			$parent_order_id = wp_get_post_parent_id( $order_id );
			if ( ! empty( $is_vendor_order ) ) {
				if ( ! empty( $is_vendor_order->order ) ) {
					if ( ! empty( $is_vendor_order->order->parent_id ) ) {
						$parent_order_id = $is_vendor_order->order->parent_id;
					}
				}
			}
		}

		if ( $parent_order_id ) {

			if ( class_exists( 'MVX_Commission' ) ) {
				$wallet_paid = '';
				$order = wc_get_order( $order_id );
				if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
					// HPOS usage is enabled.
					$wallet_paid = $order->get_meta( '_paid_status_through_wallet', true );
				} else {
					$wallet_paid = get_post_meta( $order_id, '_paid_status_through_wallet', true );
				}
				if ( 'paid' == $wallet_paid ) {
					return;
				}

				$obj = new MVX_Commission();
				$commission_id = '';
				if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
					// HPOS usage is enabled.
					$commission_id = $order->get_meta( '_commission_id', true );
				} else {
					$commission_id = get_post_meta( $order_id, '_commission_id', true );
				}
				$commission = $obj->get_commission( $commission_id );

				$vendor = $commission->vendor;

				$commission_status = get_post_meta( $commission_id, '_paid_status', true );
				$commission_amount = get_post_meta( $commission_id, '_commission_amount', true );
				$payment_method = get_user_meta( $vendor->id, '_vendor_payment_mode', true );
				$wallet_payment_gateway = new Wallet_System_For_Woocommerce();

				update_post_meta( $commission_id, '_paid_status', 'paid' );

				if ( empty( $commission_amount ) ) {
					return;
				}

				if ( 'wallet_payment' == $payment_method || 'wallet' == $payment_method ) {
					$walletamount           = get_user_meta( $vendor->id, 'wps_wallet', true );
					$walletamount           = empty( $walletamount ) ? 0 : $walletamount;
					$walletamount = $walletamount + $commission_amount;
					$order     = wc_get_order( $order_id );
					update_user_meta( $vendor->id, 'wps_wallet', $walletamount );
					if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
						// HPOS usage is enabled.
						$order->update_meta_data( '_paid_status_through_wallet', 'paid' );
						$order->save();

					} else {
						update_post_meta( $order_id, '_paid_status_through_wallet', 'paid' );
					}

					$transaction_type = esc_html__( 'Wallet credited through Commission ', 'wallet-system-for-woocommerce' ) . ' <a href="' . admin_url( 'comment.php?action=editcomment&c=' . $order_id ) . '" >#' . $order_id . '</a>';
					$transaction_data = array(
						'user_id'          => $vendor->id,
						'amount'           => $commission_amount,
						'currency'         => '',
						'payment_method'   => esc_html__(
							'Commission',
							'wallet-system-for-woocommerce'
						),
						'transaction_type' => htmlentities( $transaction_type ),
						'transaction_type_1' => 'credit',
						'order_id'         => '',
						'note'             => '',
					);
					$transaction_id = $wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
					$obj->add_commission_note( $commission_id, __( 'Commission paid to vendor through wallet', 'wallet-system-for-woocommerce' ), $vendor->id );

				}
			}
		}
	}
	/**
	 * Function to support Wallet Payment in Woocommerce Block.
	 *
	 * @return void
	 */
	public function wsp_wsfw_woocommerce_gateway_wallet_woocommerce_block_support() {

		if ( ! class_exists( 'Wallet_Credit_Payment_Gateway' ) ) {
			return;
		}

		if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			require_once WALLET_SYSTEM_FOR_WOOCOMMERCE_DIR_PATH . 'includes/wcblocks/class-wc-gateway-wallet-system-payments-blocks-support.php';

			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Wallet_System_Payments_Blocks_Support() );
				}
			);
		}
	}


	/**
	 * This function is  used for tax in checkout block.
	 *
	 * @param [type] $tax_totals is the tax total of order.
	 * @param [type] $item is the order item.
	 * @return mixed
	 */
	public function wps_wsfw_woocommerce_order_get_tax_totals( $tax_totals, $item ) {

		$order_id = $item->get_id();

		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			// HPOS usage is enabled.
			$check_wallet_thankyou = $item->get_meta( 'is_block_initiated', true );
		} else {
			$check_wallet_thankyou = get_post_meta( $order_id, 'is_block_initiated', true );
		}

		if ( 'done' == $check_wallet_thankyou ) {

			foreach ( $item->get_fees() as $item_fee ) {
				$fee_name    = $item_fee->get_name();
				$wallet_name = __( 'Via wallet', 'wallet-system-for-woocommerce' );
				$index = 0;
				if ( $wallet_name === $fee_name ) {

					foreach ( $tax_totals as $key => $value ) {

						if ( 0 == $index ) {

							$value->amount = $item->get_total_tax();
							$value->formatted_amount = wc_price( $item->get_total_tax() );
							$index++;
						}
					}
				}
			}
		}

		return $tax_totals;
	}

	/**
	 * Undocumented function
	 *
	 * @param string $win_wheel_type as winning type.
	 * @param int    $wps_claim_points as winning award.
	 * @return string
	 */
	public function wps_wps_gamification_feature_for_wallet_callback( $win_wheel_type, $wps_claim_points ) {

		$updated = false;
		$user_id = get_current_user_id();
		$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
		$wallet_user            = get_user_by( 'id', $user_id );
		$current_currency = apply_filters( 'wps_wsfw_get_current_currency', get_woocommerce_currency() );

		$wps_wsfwp_win_wheel_rule_type = get_option( 'wps_wsfwp_win_wheel_rule_type' );

		if ( empty( $wps_wsfwp_win_wheel_rule_type ) ) {
			return $win_wheel_type;
		} elseif ( 'wallet' == $wps_wsfwp_win_wheel_rule_type ) {
				$walletamount = get_user_meta( $user_id, 'wps_wallet', true );

			if ( $wps_claim_points > 0 ) {
				$amount          = $wps_claim_points;
				$credited_amount = apply_filters( 'wps_wsfw_convert_to_base_price', $amount );
				$walletamount    += $credited_amount;
				update_user_meta( $user_id, 'wps_wallet', $walletamount );
				$updated = true;
			}

			if ( $updated ) {

				$balance   = $current_currency . ' ' . $wps_claim_points;
				if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
					$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
					$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
					$mail_text .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through successfully Win Wheel.', 'wallet-system-for-woocommerce' );
					$to         = $wallet_user->user_email;
					$from       = get_option( 'admin_email' );
					$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
					$headers    = 'MIME-Version: 1.0' . "\r\n";
					$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
					$headers   .= 'From: ' . $from . "\r\n" .
					'Reply-To: ' . $to . "\r\n";

					if ( key_exists( 'wps_wswp_wallet_credit', WC()->mailer()->emails ) ) {

						$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit'];
						if ( ! empty( $customer_email ) ) {
							$user       = get_user_by( 'id', $user_id );
							$balance_mail = $balance;
							$user_name       = $user->first_name . ' ' . $user->last_name;
							$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
						}
					} else {

						$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
					}
				}

				$transaction_type = __( 'Wallet credited through Win Wheel ', 'wallet-system-for-woocommerce' );
				$transaction_data = array(
					'user_id'          => $user_id,
					'amount'           => $wps_claim_points,
					'currency'         => $current_currency,
					'payment_method'   => 'Win Wheel',
					'transaction_type' => htmlentities( $transaction_type ),
					'transaction_type_1' => 'credit',
					'order_id'         => '',
					'note'             => '',
				);
				$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
			}

				return $wps_wsfwp_win_wheel_rule_type;

		} else if ( 'both' == $wps_wsfwp_win_wheel_rule_type ) {

			$walletamount = get_user_meta( $user_id, 'wps_wallet', true );

			if ( $wps_claim_points > 0 ) {
				$amount          = $wps_claim_points;
				$credited_amount = apply_filters( 'wps_wsfw_convert_to_base_price', $amount );
				$walletamount    += $credited_amount;
				update_user_meta( $user_id, 'wps_wallet', $walletamount );
				$updated = true;
			}

			if ( $updated ) {

				$balance   = $current_currency . ' ' . $wps_claim_points;
				if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
					$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
					$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
					$mail_text .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through successfully Win Wheel.', 'wallet-system-for-woocommerce' );
					$to         = $wallet_user->user_email;
					$from       = get_option( 'admin_email' );
					$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
					$headers    = 'MIME-Version: 1.0' . "\r\n";
					$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
					$headers   .= 'From: ' . $from . "\r\n" .
					'Reply-To: ' . $to . "\r\n";

					if ( key_exists( 'wps_wswp_wallet_credit', WC()->mailer()->emails ) ) {

						$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit'];
						if ( ! empty( $customer_email ) ) {
							$user       = get_user_by( 'id', $user_id );
							$balance_mail = $balance;
							$user_name       = $user->first_name . ' ' . $user->last_name;
							$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
						}
					} else {

						$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
					}
				}

				$transaction_type = __( 'Wallet credited through Win Wheel ', 'wallet-system-for-woocommerce' );
				$transaction_data = array(
					'user_id'          => $user_id,
					'amount'           => $wps_claim_points,
					'currency'         => $current_currency,
					'payment_method'   => 'Win Wheel',
					'transaction_type' => htmlentities( $transaction_type ),
					'transaction_type_1' => 'credit',
					'order_id'         => '',
					'note'             => '',
				);
				$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
			}

			return $win_wheel_type;

		} else if ( 'point' == $wps_wsfwp_win_wheel_rule_type ) {
			return $win_wheel_type;
		}
	}

	/**
	 * Assign wallet id to existing user.
	 *
	 * @return void
	 */
	public function wps_wsfw_assign_unique_wallet_id_to_user() {
		$users = get_users( array( 'fields' => 'ID' ) );

		foreach ( $users as $user_id ) {
			$existing_wallet_id = get_user_meta( $user_id, 'wps_wallet_id', true );

			if ( empty( $existing_wallet_id ) ) {
				$wallet_id = $this->wps_wsfw_generate_unique_wallet_id( $user_id );
				update_user_meta( $user_id, 'wps_wallet_id', $wallet_id );
			}
		}

		update_option( 'wps_wallet_id_cron_completed', true );
	}

	/**
	 * Assing wallet id to new register user.
	 *
	 * @param int $user_id as user id.
	 * @return void
	 */
	public function wps_wsfw_assign_wallet_id_to_new_user( $user_id ) {
		$existing_wallet_id = get_user_meta( $user_id, 'wps_wallet_id', true );

		if ( empty( $existing_wallet_id ) ) {
			$wallet_id = $this->wps_wsfw_generate_unique_wallet_id( $user_id );
			update_user_meta( $user_id, 'wps_wallet_id', $wallet_id );
		}
	}

	/**
	 * Function to generate unique wallet id.
	 *
	 * @param int $user_id as user id.
	 * @return string
	 */
	public function wps_wsfw_generate_unique_wallet_id( $user_id ) {
		$wallet_prefix = 'wps';

		do {
			// Generate a 4-digit random number.
			$random_number = wp_rand( 1000, 9999 );

			// Combine prefix, user ID, and random number.
			$wallet_id = $wallet_prefix . $user_id . $random_number;

			// Check if wallet ID already exists in user meta.
			$existing_user = get_users(
				array(
					'meta_key'   => 'wps_wallet_id',
					'meta_value' => $wallet_id,
					'fields'     => 'ID',
					'number'     => 1,
				)
			);

		} while ( ! empty( $existing_user ) );

		return $wallet_id;
	}

	/**
	 * Deduct Wallet amount for WooCommerce subscription renewal.
	 *
	 * @param int    $amount_to_charge as amount.
	 * @param object $subscription as subscription object.
	 * @return void
	 */
	public function wps_wsfw_process_woo_sub_renewal_order_payment_from_wallet( $amount_to_charge, $subscription ) {

		$order_id    = $subscription->get_id();
		$customer_id = $subscription->get_user_id();
		$payment_method_id = $subscription->get_payment_method();

		if ( 'wps_wcb_wallet_payment_gateway' == $payment_method_id ) {

			$payment_success = false;

			$wallet_bal = get_user_meta( $customer_id, 'wps_wallet', true );

			if ( $wallet_bal >= $amount_to_charge ) {
				$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
				$current_currency = apply_filters( 'wps_wsfw_get_current_currency', get_woocommerce_currency() );

				$transaction_type = __( 'Wallet debit for subscription renewal payment for order ', 'wallet-system-for-woocommerce' ) . ' <a href="' . admin_url( 'post.php?post=' . $order_id . '&action=edit' ) . '" >#' . $order_id . '</a>';
				$wallet_transfer_data = array(
					'user_id'          => $customer_id,
					'amount'           => $amount_to_charge,
					'currency'         => $current_currency,
					'payment_method'   => __( 'Wallet Payment', 'wallet-system-for-woocommerce' ),
					'transaction_type' => $transaction_type,
					'transaction_type_1' => 'debit',
					'order_id'         => $order_id,
					'note'             => '',

				);

				$wallet_payment_gateway->insert_transaction_data_in_table( $wallet_transfer_data );

				$wallet_bal -= $amount_to_charge;
				update_user_meta( $customer_id, 'wps_wallet', abs( $wallet_bal ) );
				$payment_success = true;
			}
			if ( $payment_success ) {
				$subscription->payment_complete(); // Mark subscription as paid.
				$message = __( 'Payment completed from customer wallet', 'wallet-system-for-woocommerce' );
				$subscription->add_order_note( $message );
			} else {
				$subscription->update_status( 'failed' ); // Mark as failed.
				$message = __( 'customer has not sufficient fund in their wallet', 'wallet-system-for-woocommerce' );
				$subscription->add_order_note( $message );
			}
		}
		// Process payment via your custom gateway function.
	}

	/**
	 * Function to schedule the cron job for wallet notification.
	 *
	 * @return void
	 */
	public function wps_wsfw_cron_for_wallet_notification() {
		$wps_sfw_offset = get_option( 'gmt_offset' );
		$wps_sfw_time   = time() + $wps_sfw_offset * 60 * 60;
		if ( ! wp_next_scheduled( 'wps_wsfw_daily_wallet_thresold' ) ) {
			wp_schedule_event( $wps_sfw_time, 'daily', 'wps_wsfw_daily_wallet_thresold' );
		}
	}

	/**
	 * Function to send the wallet notification to user.
	 *
	 * @return void
	 */
	public function wps_wsfw_daily_wallet_thresold_callback() {
		$wsfw_wallet_enable_low_balance_wallet = get_option( 'wsfw_wallet_enable_low_balance_wallet' );
		$wps_wsfwp_low_balance_wallet_value = get_option( 'wps_wsfwp_low_balance_wallet_value' );

		if ( 'on' == $wsfw_wallet_enable_low_balance_wallet && ! empty( $wps_wsfwp_low_balance_wallet_value ) ) {
			$users = get_users( array( 'fields' => 'ID' ) );
			foreach ( $users as $user_id ) {
				$walletamount = get_user_meta( $user_id, 'wps_wallet', true );

				if ( empty( $walletamount ) ) {
					$walletamount = 0;
				}
				if ( $walletamount < $wps_wsfwp_low_balance_wallet_value ) {

					$user                   = get_user_by( 'id', $user_id );
					$name                   = $user->first_name . ' ' . $user->last_name;

					$to         = $user->user_email;

					$from       = get_option( 'admin_email' );

					$subject    = __( 'Wallet Less Balance notification', 'wallet-system-for-woocommerce' );

					$headers    = 'MIME-Version: 1.0' . "\r\n";
					$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
					$headers   .= 'From: ' . $from . "\r\n" .
					'Reply-To: ' . $to . "\r\n";

					$mail_text  = esc_html__( 'Hello ', 'wallet-system-for-woocommerce' ) . esc_html( $name ) . ",\r\n";
					$mail_text .= __( 'Your Wallet Balance i.e ', 'wallet-system-for-woocommerce' ) . wp_kses_post( wc_price( $walletamount ) ) . __( ' is less than wallet thresold value i.e ', 'wallet-system-for-woocommerce' ) . wp_kses_post( wc_price( $wps_wsfwp_low_balance_wallet_value ) ) . __( ' Please recharge your wallet to continue using our services.', 'wallet-system-for-woocommerce' );

					$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
					if ( key_exists( 'wps_wswp_wallet_low_balance_notification', WC()->mailer()->emails ) ) {

						$customer_email = WC()->mailer()->emails['wps_wswp_wallet_low_balance_notification'];
						if ( ! empty( $customer_email ) ) {
							$customer_email->trigger( $user_id, $name, $walletamount, $wps_wsfwp_low_balance_wallet_value );
						}
					} else {

						$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
					}
				}
			}
		}
	}

	/**
	 * Function to auto refund wallet payment on order status change.
	 *
	 * @param [int]  $order_id as order id.
	 * @param [type] $old_status as old order status.
	 * @param [type] $new_status as new order status.
	 * @return void
	 */
	public function wps_wallet_auto_refund_if_wallet_payment( $order_id, $old_status, $new_status ) {

		if ( 'refunded' !== $new_status ) {
			return;
		}

		// Check if setting is enabled.
		$auto_refund_enabled = get_option( 'wsfw_wallet_payment_refund_order_payment' ); // adjust if needed.

		if ( 'on' !== $auto_refund_enabled ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Check if payment was made using Wallet.

		if ( $order->get_payment_method() !== 'wps_wcb_wallet_payment_gateway' ) { // Replace 'wallet' with your gateway ID.
			return;
		}

		$user_id = $order->get_user_id();

		if ( ! $user_id ) {
			return;
		}

		// Exclude any amount already credited to the wallet through the admin "Refund to user wallet" action.
		$refunded_total = (float) $order->get_total_refunded() - (float) $order->get_meta( '_wps_wallet_refunded_to_wallet_total' );

		if ( $refunded_total <= 0 ) {
			return;
		}

		// Check if already refunded to wallet (avoid duplicate credit).
		if ( $order->get_meta( '_wallet_refunded_on_status_change' ) === 'yes' ) {
			return;
		}

		// Refund to wallet (replace with your actual credit function).
		if ( $refunded_total > 0 ) {

			$send_email_enable      = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );
			$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
			$balance   = $order->get_currency() . ' ' . $refunded_total;
			$wallet_user            = get_user_by( 'id', $user_id );

			$wallet_bal = get_user_meta( $user_id, 'wps_wallet', true );

			$wallet_bal = (float) $wallet_bal + (float) $refunded_total;

			update_user_meta( $user_id, 'wps_wallet', $wallet_bal );

			if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
				$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
				$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
				;
				$mail_text .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through order refunded.', 'wallet-system-for-woocommerce' );
				$to         = $wallet_user->user_email;
				$from       = get_option( 'admin_email' );
				$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
				$headers    = 'MIME-Version: 1.0' . "\r\n";
				$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
				$headers   .= 'From: ' . $from . "\r\n" .
					'Reply-To: ' . $to . "\r\n";

				if ( key_exists( 'wps_wswp_wallet_credit', WC()->mailer()->emails ) ) {

					$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit'];
					if ( ! empty( $customer_email ) ) {
						$user       = get_user_by( 'id', $user_id );
						$balance_mail = $refunded_total;
						$user_name       = $user->first_name . ' ' . $user->last_name;
						$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
					}
				} else {

					$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
				}
			}
			$transaction_type = __( 'Wallet credited through ', 'wallet-system-for-woocommerce' ) . $new_status . ' status <a href="' . admin_url( 'post.php?post=' . $order_id . '&action=edit' ) . '" >#' . $order_id . '</a>';
			$transaction_data = array(
				'user_id'          => $user_id,
				'amount'           => $refunded_total,
				'currency'         => $order->get_currency(),
				'payment_method'   => __( 'Wallet Payment', 'wallet-system-for-woocommerce' ),
				'transaction_type' => htmlentities( $transaction_type ),
				'transaction_type_1' => 'credit',
				'order_id'         => $order_id,
				'note'             => '',
			);
			$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
			$order->update_meta_data( '_wallet_refunded_on_status_change', 'yes' );
			$order->save();
		}
	}

	/**
	 * Undocumented function.
	 *
	 * @param int    $order_id order_id.
	 * @param string $old_status old_status.
	 * @param string $new_status new_status.
	 * @return void
	 */
	public function wps_wallet_auto_deduct_cashback_order_cancel_or_refund( $order_id, $old_status, $new_status ) {
		if ( 'cancelled' === $new_status || 'refunded' === $new_status ) {

			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}

			if ( $order->get_meta( '_wallet_cashback_on_status_refund_or_cancel' ) === 'yes' ) {
				return;
			}

			$wps_cashback_receive_amount = '';
			if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
				// HPOS usage is enabled.
				$wps_cashback_receive_amount = $order->get_meta( 'wps_cashback_receive_amount1', true );
				if ( empty( $wps_cashback_receive_amount ) ) {
					$wps_cashback_receive_amount = $order->get_meta( 'wps_cashback_receive_amount2', true );
				} elseif ( empty( $wps_cashback_receive_amount ) ) {
					$wps_cashback_receive_amount = $order->get_meta( 'wps_cashback_receive_amount3', true );
				} elseif ( empty( $wps_cashback_receive_amount ) ) {
					$wps_cashback_receive_amount = $order->get_meta( 'wps_cashback_receive_amount4', true );
				}
			} else {
				$wps_cashback_receive_amount = get_post_meta( $order_id, 'wps_cashback_receive_amount1', true );
				if ( empty( $wps_cashback_receive_amount ) ) {
					$wps_cashback_receive_amount = get_post_meta( $order_id, 'wps_cashback_receive_amount2', true );
				} elseif ( empty( $wps_cashback_receive_amount ) ) {
					$wps_cashback_receive_amount = get_post_meta( $order_id, 'wps_cashback_receive_amount3', true );
				} elseif ( empty( $wps_cashback_receive_amount ) ) {
					$wps_cashback_receive_amount = get_post_meta( $order_id, 'wps_cashback_receive_amount4', true );
				}
			}

			if ( $wps_cashback_receive_amount > 0 ) {
				$user_id = $order->get_user_id();

				$wallet_bal = get_user_meta( $user_id, 'wps_wallet', true );
				$wps_wallet_cashback_bal = get_user_meta( $user_id, 'wps_wallet_cashback_bal', true );

				$wallet_bal = (float) $wallet_bal - (float) $wps_cashback_receive_amount;
				$wps_wallet_cashback_bal = (float) $wps_wallet_cashback_bal - (float) $wps_cashback_receive_amount;

				update_user_meta( $user_id, 'wps_wallet', $wallet_bal );
				update_user_meta( $user_id, 'wps_wallet_cashback_bal', $wps_wallet_cashback_bal );

				$send_email_enable      = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );
				$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
				$balance   = $order->get_currency() . ' ' . $wps_cashback_receive_amount;
				$wallet_user            = get_user_by( 'id', $user_id );

				if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
					$user_name  = $wallet_user->first_name . ' ' . $wallet_user->last_name;
					$mail_text  = sprintf( 'Hello %s', $user_name ) . ",\r\n";
					;
					$mail_text .= __( 'Wallet debited by cashback amount of ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through order refunded or cancelled.', 'wallet-system-for-woocommerce' );
					$to         = $wallet_user->user_email;
					$from       = get_option( 'admin_email' );
					$subject    = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
					$headers    = 'MIME-Version: 1.0' . "\r\n";
					$headers   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
					$headers   .= 'From: ' . $from . "\r\n" .
						'Reply-To: ' . $to . "\r\n";

					if ( key_exists( 'wps_wswp_wallet_debit', WC()->mailer()->emails ) ) {

						$customer_email = WC()->mailer()->emails['wps_wswp_wallet_debit'];
						if ( ! empty( $customer_email ) ) {
							$user       = get_user_by( 'id', $user_id );
							$balance_mail = $wps_cashback_receive_amount;
							$user_name       = $user->first_name . ' ' . $user->last_name;
							$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
						}
					} else {

						$wallet_payment_gateway->send_mail_on_wallet_updation( $to, $subject, $mail_text, $headers );
					}
				}
				$transaction_type = __( 'Wallet debited by cashback amount of ', 'wallet-system-for-woocommerce' ) . $new_status . ' status <a href="' . admin_url( 'post.php?post=' . $order_id . '&action=edit' ) . '" >#' . $order_id . '</a>';
				$transaction_data = array(
					'user_id'          => $user_id,
					'amount'           => $wps_cashback_receive_amount,
					'currency'         => $order->get_currency(),
					'payment_method'   => __( 'Wallet Cashback Payment', 'wallet-system-for-woocommerce' ),
					'transaction_type' => htmlentities( $transaction_type ),
					'transaction_type_1' => 'debit',
					'order_id'         => $order_id,
					'note'             => '',
				);
				$wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
				$order->update_meta_data( '_wallet_cashback_on_status_refund_or_cancel', 'yes' );
				$order->save();

			}
		}
	}

	/**
	 * Function to restrict cashback amount user role wise.
	 *
	 * @param  string $user_id is the user id.
	 * @return bool
	 */
	public function wps_wsfw_restrict_cashback_amount_user_role_wise( $user_id ) {

		$flag                                    = false;
		$user_role                               = get_user_by( 'ID', $user_id );
		$user_role                               = ! empty( $user_role->roles ) ? $user_role->roles[0] : '';
		$wps_wsfw_enable_user_role_wise_cashback = get_option( 'wps_wsfw_enable_user_role_wise_cashback' );
		$wps_wsfw_user_role_cashback_restrict    = get_option( 'wps_wsfw_user_role_cashback_restrict' );
		$wps_wsfw_user_role_cashback_restrict    = ! empty( $wps_wsfw_user_role_cashback_restrict ) && is_array( $wps_wsfw_user_role_cashback_restrict ) ? $wps_wsfw_user_role_cashback_restrict : array();

		// If the feature is disabled or no restrictions are set, allow cashback (return false).
		if ( empty( $wps_wsfw_enable_user_role_wise_cashback ) || empty( $wps_wsfw_user_role_cashback_restrict ) ) {

			$flag = true;
		}

		// If enabled and user's role is in restricted list, restrict cashback.
		if ( 'on' === $wps_wsfw_enable_user_role_wise_cashback && in_array( $user_role, $wps_wsfw_user_role_cashback_restrict ) ) {

			$flag = true;
		}

		// Default: allow cashback.
		return $flag;
	}

	/**
	 * Returns converted price of wallet balance.
	 *
	 * @param float $wallet_bal wallet balance.
	 * @return float
	 */
	public function wps_wsfwp_show_common_converted_price( $wallet_bal ) {

		if ( class_exists( 'WOOCS' ) ) {
			global $WOOCS; // phpcs:ignore issues due to plugin compatibility.

			$amount = $WOOCS->woocs_exchange_value( $wallet_bal ); // phpcs:ignore issues due to plugin compatibility.

			return $amount;
		} else if ( function_exists( 'wmc_get_price' ) ) {

			$wallet_bal = wmc_get_price( $wallet_bal );
			return $wallet_bal;
		} else if ( class_exists( 'WOOMULTI_CURRENCY_Data' ) ) {
			$multi_currency_settings = WOOMULTI_CURRENCY_Data::get_ins();
			$wmc_currencies = $multi_currency_settings->get_list_currencies();
			$current_currency = $multi_currency_settings->get_current_currency();
			$current_currency_rate = floatval( $wmc_currencies[ $current_currency ]['rate'] );
		} else {
			return $wallet_bal;
		}
	}
	/**
	 * Convert the amount into base currency amount.
	 *
	 * @param string $price price.
	 * @return string
	 */
	public function wps_wsfwp_common_convert_to_base_price( $price ) {

		$wps_sfw_active_plugins = get_option( 'active_plugins' );
		if ( in_array( 'woocommerce-currency-switcher/index.php', $wps_sfw_active_plugins ) ) {

			if ( class_exists( 'WOOCS' ) ) {
				global $WOOCS; // phpcs:ignore issues due to plugin compatibility.
				$amount = '';
				if ( $WOOCS->is_multiple_allowed ) { // phpcs:ignore issues due to plugin compatibility.
					 $currrent = $WOOCS->current_currency; // phpcs:ignore issues due to plugin compatibility.
					if ( $currrent != $WOOCS->default_currency ) { // phpcs:ignore issues due to plugin compatibility.
						$currencies = $WOOCS->get_currencies(); // phpcs:ignore issues due to plugin compatibility.
						$rate = $currencies[ $currrent ]['rate'];
						$amount = $price / ( $rate );
						return $amount;
					} else {
						return $price;
					}
				}
			}
		}

		if ( function_exists( 'wmc_revert_price' ) ) {

			$price = wmc_revert_price( $price );
			return $price;
		}

		return $price;
	}
}
