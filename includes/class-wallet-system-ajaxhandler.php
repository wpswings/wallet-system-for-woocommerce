<?php
/**
 * Handles all admin ajax requests.
 *
 * @link       https://wpswings.com/
 * @since      1.0.0
 *
 * @package    Wallet_System_For_Woocommerce
 * @subpackage Wallet_System_For_Woocommerce/includes
 */

/**
 * Handles all admin ajax requests.
 *
 * All the functions required for handling admin ajax requests
 * required by the plugin.
 *
 * @since      1.0.0
 * @package    Wallet_System_For_Woocommerce
 * @subpackage Wallet_System_For_Woocommerce/includes
 * @author     WP Swings <webmaster@wpswings.com>
 */
class Wallet_System_AjaxHandler {

	/**
	 * Construct.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		add_action( 'wp_ajax_calculate_amount_after_wallet', array( &$this, 'calculate_amount_after_wallet' ) );
		add_action( 'wp_ajax_unset_wallet_session', array( &$this, 'unset_wallet_session' ) );
		add_action( 'wp_ajax_calculate_amount_total_after_wallet', array( &$this, 'calculate_amount_total_after_wallet' ) );
		add_action( 'wp_ajax_change_wallet_fund_request_status', array( &$this, 'change_wallet_fund_request_status_callback' ) );
	}

	/**
	 * Set the session when partial payment is enabled
	 *
	 * @return void
	 */
	public function calculate_amount_after_wallet() {

		if ( is_user_logged_in() ) {
			check_ajax_referer( 'ajax-nonce', 'nonce' );
			$message = array();
			if ( isset( $_POST['checked'] ) && 'true' === $_POST['checked'] ) {
				WC()->session->set( 'is_wallet_partial_payment', 'true' );
			} else {
				WC()->session->set( 'is_wallet_partial_payment', 'false' );
			}
			$wallet_amount = empty( $_POST['wallet_amount'] ) ? 0 : sanitize_text_field( wp_unslash( $_POST['wallet_amount'] ) );
			$amount        = empty( $_POST['amount'] ) ? 0 : sanitize_text_field( wp_unslash( $_POST['amount'] ) );

			$user_id                = get_current_user_id();
			$actual_wallet_balance  = (float) get_user_meta( $user_id, 'wps_wallet', true );
			$actual_wallet_balance  = (float) apply_filters( 'wps_wsfw_show_converted_price', $actual_wallet_balance );
			$wallet_amount          = min( $wallet_amount, max( 0, $actual_wallet_balance ) );

			if ( '' == $amount || $amount <= 0 ) {
				$message['status']  = false;
				$message['message'] = esc_html__( 'Please enter amount greater than 0', 'wallet-system-for-woocommerce' );
				wp_send_json( $message );
			}
			$max_allowed = Wallet_System_For_Woocommerce_Payment_Exclusion::clamp_partial_amount( $amount, WC()->cart );
			if ( $max_allowed < (float) $amount ) {
				$message['status']  = false;
				$message['message'] = $max_allowed > 0
					/* translators: %s: amount */
					? sprintf( esc_html__( 'Some items in your cart can not be paid with the wallet. You can use up to %s from your wallet.', 'wallet-system-for-woocommerce' ), wp_strip_all_tags( wc_price( $max_allowed ) ) )
					: esc_html__( 'Wallet payment is not available for the items in your cart.', 'wallet-system-for-woocommerce' );
				wp_send_json( $message );
			}
			if ( $wallet_amount >= $amount ) {
				$wallet_amount     -= $amount;
				$total_amount = WC()->cart->get_total( 'edit' );
				$total_amount_partial = floatval( $total_amount ) - floatval( $amount );

				$message['status']  = true;
				$message['message'] = esc_html__( 'Wallet balance after using amount from it: ', 'wallet-system-for-woocommerce' ) . wc_price( $wallet_amount );
				$message['price']   = wc_price( $amount );
				WC()->session->set( 'custom_fee', $amount );
				WC()->session->set( 'is_wallet_partial_payment_checkout', 'true' );
				WC()->session->set( 'is_wallet_partial_payment_block', $amount );
				WC()->session->set( 'is_wallet_partial_payment_cart_total_value', $total_amount_partial );
				wp_send_json( $message );
			} else {
				$message['status']  = false;
				$message['message'] = esc_html__( 'Please enter amount less than or equal to wallet balance', 'wallet-system-for-woocommerce' );
			}

			wp_send_json( $message );
		}
	}

	/**
	 * This function is used to Pay total payment throught partial payment method.
	 *
	 * @return void
	 */
	public function calculate_amount_total_after_wallet() {
		if ( is_user_logged_in() ) {
			check_ajax_referer( 'ajax-nonce', 'nonce' );
			$message = array();

			if ( isset( $_POST['checked'] ) && 'true' === $_POST['checked'] ) {
				WC()->session->set( 'is_wallet_partial_payment', 'true' );
			} else {
				WC()->session->set( 'is_wallet_partial_payment', 'false' );
			}

			$wallet_amount = empty( $_POST['wallet_amount'] ) ? 0 : sanitize_text_field( wp_unslash( $_POST['wallet_amount'] ) );

			$user_id               = get_current_user_id();
			$actual_wallet_balance = (float) get_user_meta( $user_id, 'wps_wallet', true );
			$actual_wallet_balance = (float) apply_filters( 'wps_wsfw_show_converted_price', $actual_wallet_balance );
			$wallet_amount         = min( $wallet_amount, max( 0, $actual_wallet_balance ) );
			$wallet_amount         = Wallet_System_For_Woocommerce_Payment_Exclusion::clamp_partial_amount( $wallet_amount, WC()->cart );

			if ( ! empty( $wallet_amount ) ) {
				$message['status']  = true;
				$message['message'] = esc_html__( 'Wallet amount used successfully: ', 'wallet-system-for-woocommerce' );
				$total_amount = WC()->cart->get_total( 'edit' );
				$total_amount_partial = floatval( $total_amount ) - floatval( $wallet_amount );

				WC()->session->set( 'custom_fee', $wallet_amount );
				WC()->session->set( 'is_wallet_partial_payment_checkout', 'true' );
				WC()->session->set( 'is_wallet_partial_payment_block', $wallet_amount );
				WC()->session->set( 'is_wallet_partial_payment_cart_total_value', $total_amount_partial );

			} else {
				$message['status']  = false;
				$message['message'] = esc_html__( 'Wallet amount is empty: ', 'wallet-system-for-woocommerce' );
			}
			wp_send_json( $message );
			wp_die();
		}
	}

	/**
	 * Unset the session on disabling partial payment
	 *
	 * @return void
	 */
	public function unset_wallet_session() {
		WC()->session->__unset( 'custom_fee' );
		WC()->session->__unset( 'is_wallet_partial_payment' );
		WC()->session->__unset( 'is_wallet_partial_payment_checkout' );
		WC()->session->__unset( 'is_wallet_partial_payment_block' );

		echo 'true';
		wp_die();
	}

	/**
	 * Wallet Fund Request status changed. function
	 *
	 * @return void
	 */
	public function change_wallet_fund_request_status_callback() {
		if ( is_user_logged_in() ) {
			check_ajax_referer( 'ajax-nonce', 'nonce' );

			$request_id        = empty( $_POST['request_id'] ) ? 0 : absint( wp_unslash( $_POST['request_id'] ) );
			$status            = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
			$allowed_statuses  = array( 'approved', 'rejected' );
			$message           = array(
				'msg'     => esc_html__( 'There is an error in database', 'wallet-system-for-woocommerce' ),
				'msgType' => 'error',
			);
			$user_id           = get_current_user_id();
			$current_currency  = apply_filters( 'wps_wsfw_get_current_currency', get_woocommerce_currency() );
			$withdrawal_request = $request_id ? get_post( $request_id ) : false;

			if ( empty( $withdrawal_request ) || 'wallet_fund_request' !== $withdrawal_request->post_type ) {
				$wps_wsfw_error_text = esc_html__( 'Invalid wallet fund request.', 'wallet-system-for-woocommerce' );
				$message             = array(
					'msg'     => $wps_wsfw_error_text,
					'msgType' => 'error',
				);
			} elseif ( ! in_array( $status, $allowed_statuses, true ) ) {
				$wps_wsfw_error_text = esc_html__( 'Invalid wallet fund request status.', 'wallet-system-for-woocommerce' );
				$message             = array(
					'msg'     => $wps_wsfw_error_text,
					'msgType' => 'error',
				);
			} else {
				$requesting_user_id = absint( get_post_meta( $request_id, 'wallet_user_id', true ) );
				$requested_user_id  = absint( get_post_meta( $request_id, 'requested_user_id', true ) );
				$withdrawal_balance = (float) get_post_meta( $request_id, 'wps_wallet_fund_request_amount', true );
				$user1              = get_user_by( 'id', $requesting_user_id );
				$user2              = get_user_by( 'id', $user_id );

				if ( $requested_user_id !== $user_id ) {
					$wps_wsfw_error_text = esc_html__( 'You are not authorized to perform this action', 'wallet-system-for-woocommerce' );
					$message             = array(
						'msg'     => $wps_wsfw_error_text,
						'msgType' => 'error',
					);
				} elseif ( empty( $requesting_user_id ) || empty( $requested_user_id ) || $withdrawal_balance <= 0 || empty( $user1 ) || empty( $user2 ) ) {
					$wps_wsfw_error_text = esc_html__( 'Invalid wallet fund request data.', 'wallet-system-for-woocommerce' );
					$message             = array(
						'msg'     => $wps_wsfw_error_text,
						'msgType' => 'error',
					);
				} elseif ( 'pending1' !== $withdrawal_request->post_status ) {
					$wps_wsfw_error_text = esc_html__( 'This wallet fund request has already been processed.', 'wallet-system-for-woocommerce' );
					$message             = array(
						'msg'     => $wps_wsfw_error_text,
						'msgType' => 'error',
					);
				} elseif ( 'approved' === $status ) {
					global $wpdb;
					// Serialise approvals on the payer's wallet (same lock name as the POS and wallet transfer) and re-check the
					// request status inside the lock, so concurrent approvals of one request cannot pay it out twice.
					$wallet_lock_name = 'wsfw_wallet_lock_' . $user_id;
					$wallet_locked    = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $wallet_lock_name, 10 ) );
					clean_post_cache( $request_id );

					if ( ! $wallet_locked || 'pending1' !== get_post_status( $request_id ) ) {
						$wps_wsfw_error_text = esc_html__( 'This wallet fund request has already been processed.', 'wallet-system-for-woocommerce' );
						$message             = array(
							'msg'     => $wps_wsfw_error_text,
							'msgType' => 'error',
						);
					} else {
						$requesting_user_wallet = (float) get_user_meta( $requesting_user_id, 'wps_wallet', true );
						$user_wallet            = (float) get_user_meta( $user_id, 'wps_wallet', true );

						if ( $user_wallet >= $withdrawal_balance ) {
							$requesting_user_wallet += $withdrawal_balance;
							$returnid = update_user_meta( $requesting_user_id, 'wps_wallet', $requesting_user_wallet );

							if ( $returnid ) {
								$wallet_payment_gateway = new Wallet_System_For_Woocommerce();
								$send_email_enable      = get_option( 'wps_wsfw_enable_email_notification_for_wallet_update', '' );
								$name1                  = $user1->first_name . ' ' . $user1->last_name;
								$name2                  = $user2->first_name . ' ' . $user2->last_name;
								$balance                = $current_currency . ' ' . $withdrawal_balance;

								if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
									$mail_text1  = esc_html__( 'Hello ', 'wallet-system-for-woocommerce' ) . esc_html( $name1 ) . ",\r\n";
									$mail_text1 .= __( 'Wallet credited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through wallet fund request by ', 'wallet-system-for-woocommerce' ) . $name2;
									$to1         = $user1->user_email;
									$from        = get_option( 'admin_email' );
									$subject     = __( 'Wallet updating notification', 'wallet-system-for-woocommerce' );
									$headers1    = 'MIME-Version: 1.0' . "\r\n";
									$headers1   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
									$headers1   .= 'From: ' . $from . "\r\n" .
									'Reply-To: ' . $to1 . "\r\n";

									if ( key_exists( 'wps_wswp_wallet_credit', WC()->mailer()->emails ) ) {
										$customer_email = WC()->mailer()->emails['wps_wswp_wallet_credit'];

										if ( ! empty( $customer_email ) ) {
											$user         = get_user_by( 'id', $requesting_user_id );
											$currency     = get_woocommerce_currency();
											$balance_mail = $balance;
											$user_name    = $user->first_name . ' ' . $user->last_name;
											$email_status = $customer_email->trigger( $requesting_user_id, $user_name, $balance_mail, '' );
										}
									} else {
										$wallet_payment_gateway->send_mail_on_wallet_updation( $to1, $subject, $mail_text1, $headers1 );
									}
								}

								$transaction_type     = __( 'Wallet credited by user ', 'wallet-system-for-woocommerce' ) . $user2->user_email . __( ' to user ', 'wallet-system-for-woocommerce' ) . $user1->user_email;
								$wallet_transfer_data = array(
									'user_id'            => $requesting_user_id,
									'amount'             => $withdrawal_balance,
									'currency'           => $current_currency,
									'payment_method'     => __( 'Wallet Fund Request', 'wallet-system-for-woocommerce' ),
									'transaction_type'   => $transaction_type,
									'transaction_type_1' => 'credit',
									'order_id'           => '',
									'note'               => '',
								);

								$wallet_payment_gateway->insert_transaction_data_in_table( $wallet_transfer_data );

								$user_wallet -= $withdrawal_balance;
								$update_user = update_user_meta( $user_id, 'wps_wallet', $user_wallet );

								if ( $update_user ) {
									$balance = $current_currency . ' ' . $withdrawal_balance;

									if ( isset( $send_email_enable ) && 'on' === $send_email_enable ) {
										$mail_text2  = esc_html__( 'Hello ', 'wallet-system-for-woocommerce' ) . esc_html( $name2 ) . ",\r\n";
										$mail_text2 .= __( 'Wallet debited by ', 'wallet-system-for-woocommerce' ) . esc_html( $balance ) . __( ' through wallet fund request to ', 'wallet-system-for-woocommerce' ) . $name1;
										$to2         = $user2->user_email;
										$headers2    = 'MIME-Version: 1.0' . "\r\n";
										$headers2   .= 'Content-Type: text/html;  charset=UTF-8' . "\r\n";
										$headers2   .= 'From: ' . $from . "\r\n" .
										'Reply-To: ' . $to2 . "\r\n";

										if ( key_exists( 'wps_wswp_wallet_debit', WC()->mailer()->emails ) ) {
											$customer_email = WC()->mailer()->emails['wps_wswp_wallet_debit'];

											if ( ! empty( $customer_email ) ) {
												$user         = get_user_by( 'id', $user_id );
												$currency     = get_woocommerce_currency();
												$balance_mail = $balance;
												$user_name    = $user->first_name . ' ' . $user->last_name;
												$customer_email->trigger( $user_id, $user_name, $balance_mail, '' );
											}
										} else {
											$wallet_payment_gateway->send_mail_on_wallet_updation( $to2, $subject, $mail_text2, $headers2 );
										}
									}

									$transaction_type = __( 'Wallet debited from user ', 'wallet-system-for-woocommerce' ) . $user2->user_email . __( ' wallet, transferred to user ', 'wallet-system-for-woocommerce' ) . $user1->user_email;
									$transaction_data = array(
										'user_id'            => $user_id,
										'amount'             => $withdrawal_balance,
										'currency'           => $current_currency,
										'payment_method'     => __( 'Wallet Fund Request', 'wallet-system-for-woocommerce' ),
										'transaction_type'   => $transaction_type,
										'transaction_type_1' => 'debit',
										'order_id'           => '',
										'note'               => '',
									);

									$result = $wallet_payment_gateway->insert_transaction_data_in_table( $transaction_data );
									$withdrawal_request->post_status = 'approved';
									wp_update_post( $withdrawal_request );
									$wps_wsfw_error_text = esc_html__( 'Wallet fund request is approved for user #', 'wallet-system-for-woocommerce' ) . $requesting_user_id;
									$message             = array(
										'msg'     => $wps_wsfw_error_text,
										'msgType' => 'success',
									);
								} else {
									$wps_wsfw_error_text = esc_html__( 'There is an error in database', 'wallet-system-for-woocommerce' );
									$message             = array(
										'msg'     => $wps_wsfw_error_text,
										'msgType' => 'error',
									);
								}
							}
						} else {
							$wps_wsfw_error_text = esc_html__( 'There is an error in database', 'wallet-system-for-woocommerce' );
							$message             = array(
								'msg'     => $wps_wsfw_error_text,
								'msgType' => 'error',
							);
						}
					}

					if ( $wallet_locked ) {
						$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $wallet_lock_name ) );
					}
				} elseif ( 'rejected' === $status ) {
					$withdrawal_request->post_status = 'rejected';
					wp_update_post( $withdrawal_request );
					$wps_wsfw_error_text = esc_html__( 'Wallet fund request is rejected for user #', 'wallet-system-for-woocommerce' ) . $requesting_user_id;
					$message             = array(
						'msg'     => $wps_wsfw_error_text,
						'msgType' => 'success',
					);
				}
			}


			wp_send_json( $message );
		}
		wp_die();
	}
}
