<?php
/**
 * Invoice panel on the order edit screen.
 *
 * @package Nota_Invoice_Sync
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Nota_Inv_Admin_Order_Metabox {

	const NONCE  = 'nota_inv_order_action';
	const ACTION = 'nota_inv_order_action';

	/**
	 * Lock scope for the manual create button (see handle_action()).
	 */
	const LOCK_SCOPE = 'manual';
	const PAYMENT_ACTION = 'nota_inv_check_payment';
	const REFRESH_ACTION = 'nota_inv_refresh_status';
	const DISMISS_NUDGE_ACTION = 'nota_inv_dismiss_nudge';

	/**
	 * Rolling window the Pro-upsell nudge counts manual invoices over.
	 */
	const NUDGE_WINDOW = 7 * DAY_IN_SECONDS;

	/**
	 * How long the nudge stays quiet after being shown, or after being
	 * explicitly dismissed — dismissing is a stronger "not now" signal, so
	 * it buys a longer quiet period than simply having been shown once.
	 */
	const NUDGE_AUTO_SNOOZE  = 7 * DAY_IN_SECONDS;
	const NUDGE_DISMISS_SNOOZE = 30 * DAY_IN_SECONDS;

	/**
	 * @var Nota_Inv_Admin_Order_Metabox|null
	 */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ), 30, 2 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_action' ) );
		add_action( 'admin_post_' . self::PAYMENT_ACTION, array( $this, 'handle_payment_check' ) );
		add_action( 'admin_post_' . self::REFRESH_ACTION, array( $this, 'handle_refresh_status' ) );
		add_action( 'admin_post_' . self::DISMISS_NUDGE_ACTION, array( $this, 'handle_dismiss_nudge' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
	}

	/**
	 * Register the meta box for both legacy and HPOS order screens.
	 *
	 * @param string $screen_id Screen id.
	 * @param mixed  $object    Post or order.
	 * @return void
	 */
	public function register( $screen_id, $object = null ) {
		$screens = array( 'shop_order', 'woocommerce_page_wc-orders' );

		if ( ! in_array( $screen_id, $screens, true ) ) {
			return;
		}

		add_meta_box(
			'nota-inv-invoice',
			__( 'Lexware Office invoice', 'nota-invoice-sync' ),
			array( $this, 'render' ),
			$screen_id,
			'side',
			'default'
		);
	}

	/**
	 * Render the panel.
	 *
	 * @param mixed $object Post or order object.
	 * @return void
	 */
	public function render( $object ) {
		$order = $object instanceof WC_Order ? $object : wc_get_order( is_object( $object ) ? $object->ID : $object );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$invoice_id = (string) $order->get_meta( NOTA_INV_META_INVOICE_ID );
		$number     = (string) $order->get_meta( NOTA_INV_META_INVOICE_NUMBER );
		$status     = (string) $order->get_meta( NOTA_INV_META_INVOICE_STATUS );
		$error      = (string) $order->get_meta( NOTA_INV_META_LAST_ERROR );
		$edoc_profile = (string) $order->get_meta( NOTA_INV_META_EDOC_PROFILE );
		$settings   = Nota_Inv_Settings::instance();

		if ( $settings->is( 'test_mode' ) ) {
			echo '<p class="nota-inv-testmode">' . esc_html__( 'Test mode is on — payloads are logged, nothing is sent.', 'nota-invoice-sync' ) . '</p>';
		}

		if ( '' !== $invoice_id ) {
			echo '<div class="nota-inv-head">';
			echo '<div class="nota-inv-head-line">';

			if ( '' !== $number ) {
				echo '<span class="nota-inv-number">' . esc_html( $number ) . '</span>';
			}

			if ( 'draft' === $status ) {
				echo '<span class="nota-inv-badge is-warning">' . esc_html__( 'Draft', 'nota-invoice-sync' ) . '</span>';
			} elseif ( '' !== $status ) {
				printf(
					'<span class="nota-inv-badge is-success">%s</span>',
					esc_html(
						sprintf(
							/* translators: %s: voucher status such as open or paid. */
							__( 'Finalised (%s)', 'nota-invoice-sync' ),
							$status
						)
					)
				);

				if ( '' !== $edoc_profile ) {
					printf(
						'<span class="nota-inv-badge is-neutral">%s</span>',
						esc_html( $edoc_profile )
					);
				}
			}

			echo '</div>';

			if ( 'draft' === $status ) {
				echo '<p class="nota-inv-head-desc">' . esc_html__( 'Editable and removable in Lexware Office. Not booked, no e-invoice yet.', 'nota-invoice-sync' ) . '</p>';
			} elseif ( '' !== $status ) {
				echo '<p class="nota-inv-head-desc">' . esc_html__( 'Permanent, can only be reversed with a credit note.', 'nota-invoice-sync' ) . '</p>';
			}

			echo '</div>';

			echo '<div class="nota-inv-actions">';

			printf(
				'<a href="%s" target="_blank" rel="noopener" class="button">%s <span class="dashicons dashicons-external" aria-hidden="true"></span></a>',
				esc_url( Nota_Inv_Invoice_Service::deeplink( $invoice_id ) ),
				esc_html__( 'Open in Lexware Office', 'nota-invoice-sync' )
			);

			// Pro teaser: real PDF download (admin + customer My Account) has
			// no code in this edition, only this disabled button and a link
			// to the Pro page — same finalised-only gate the Pro edition uses.
			if ( '' !== $status && 'draft' !== $status ) {
				printf(
					'<span class="nota-inv-locked-action"><button type="button" class="button" disabled="disabled"><span class="dashicons dashicons-pdf" aria-hidden="true"></span> %s</button> <a href="%s" target="_blank" rel="noopener" class="nota-inv-pro-tag">%s</a></span>',
					esc_html__( 'Download PDF', 'nota-invoice-sync' ),
					esc_url( Nota_Inv_Admin_Pro_Link::info_url() ),
					esc_html__( 'Pro', 'nota-invoice-sync' )
				);
			}

			echo '</div>';

			echo '<p class="nota-inv-links">';

			printf(
				'<a href="%s">%s</a>',
				esc_url(
					wp_nonce_url(
						admin_url( 'admin-post.php?action=' . self::REFRESH_ACTION . '&order_id=' . $order->get_id() ),
						self::NONCE
					)
				),
				esc_html__( 'Refresh invoice status', 'nota-invoice-sync' )
			);

			printf(
				'<a href="%s">%s</a>',
				esc_url(
					wp_nonce_url(
						admin_url( 'admin-post.php?action=' . self::PAYMENT_ACTION . '&order_id=' . $order->get_id() ),
						self::NONCE
					)
				),
				esc_html__( 'Check payment status', 'nota-invoice-sync' )
			);

			echo '</p>';

			$payment_info = get_transient( 'nota_inv_payment_' . $order->get_id() );

			if ( is_array( $payment_info ) && ! empty( $payment_info['summary'] ) ) {
				echo '<p class="nota-inv-panel-box">';
				echo '<strong>' . esc_html__( 'Lexware payment status:', 'nota-invoice-sync' ) . '</strong><br />';
				echo esc_html( $payment_info['summary'] );
				echo '</p>';
			}
		} else {
			echo '<p class="nota-inv-empty">' . esc_html__( 'No invoice has been created for this order yet.', 'nota-invoice-sync' ) . '</p>';
		}

		if ( '' !== $error ) {
			echo '<div class="nota-inv-notice-inline"><strong>' . esc_html__( 'Last error:', 'nota-invoice-sync' ) . '</strong><br />';
			echo esc_html( $error ) . '</div>';
		}

		$this->render_create_button( $order, $invoice_id, $status );

		$this->render_credit_note_teaser( $invoice_id );
		$this->render_delivery_note_teaser( $order );
	}

	/**
	 * "Create invoice now" / "Create again" / "Create corrected invoice".
	 *
	 * A finalised invoice is permanent; issuing a second one next to it
	 * would book the sale twice. So once the invoice is finalised, a new
	 * one is only offered after it was voided in Lexware Office —
	 * handle_action() re-checks the status in Lexware Office first.
	 *
	 * @param WC_Order $order      Order.
	 * @param string   $invoice_id Current invoice id, '' if none.
	 * @param string   $status     Stored invoice status.
	 * @return void
	 */
	private function render_create_button( WC_Order $order, $invoice_id, $status ) {
		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION . '&order_id=' . $order->get_id() . '&expect=' . rawurlencode( $invoice_id ) ),
			self::NONCE
		);

		if ( '' === $invoice_id ) {
			printf(
				'<p class="nota-inv-create"><a href="%s" class="button button-primary">%s</a></p>',
				esc_url( $url ),
				esc_html__( 'Create invoice now', 'nota-invoice-sync' )
			);
			return;
		}

		if ( '' === $status || 'draft' === $status ) {
			printf(
				'<p><a href="%s" class="button" onclick="return confirm(%s);">%s</a></p>',
				esc_url( $url ),
				esc_attr( wp_json_encode( __( 'Create a NEW draft invoice in Lexware Office? The existing draft stays there — delete it in Lexware Office so it is not finalised by mistake.', 'nota-invoice-sync' ) ) ),
				esc_html__( 'Create again', 'nota-invoice-sync' )
			);
			echo '<p class="description">' . esc_html__( 'Creating again produces a second draft in Lexware Office. The old draft is not removed.', 'nota-invoice-sync' ) . '</p>';
			return;
		}

		if ( 'voided' === $status ) {
			printf(
				'<p><a href="%s" class="button" onclick="return confirm(%s);">%s</a></p>',
				esc_url( $url ),
				esc_attr( wp_json_encode( __( 'Create a corrected invoice in Lexware Office? The voided invoice stays in Lexware Office; this order then links to the new one.', 'nota-invoice-sync' ) ) ),
				esc_html__( 'Create corrected invoice', 'nota-invoice-sync' )
			);
			return;
		}

		echo '<p class="description">' . esc_html__( 'A finalised invoice cannot simply be created again — that would invoice the order twice. To correct it, cancel it in Lexware Office (Stornieren). Once "Refresh invoice status" shows it as voided, a corrected invoice can be created here.', 'nota-invoice-sync' ) . '</p>';
	}

	/**
	 * Pro teaser: shown exactly where the Pro edition renders its credit note
	 * (Gutschrift) section. Purely visual — the button is disabled, nothing is
	 * wired to it, and no credit note code exists in this edition at all.
	 *
	 * @param string $invoice_id Invoice UUID, empty if none yet.
	 * @return void
	 */
	private function render_credit_note_teaser( $invoice_id ) {
		if ( '' === $invoice_id ) {
			return;
		}

		self::locked_section_open( 'undo', __( 'Credit note', 'nota-invoice-sync' ) );
		echo '<p><button type="button" class="button button-small" disabled="disabled">' . esc_html__( 'Create credit note for a refund', 'nota-invoice-sync' ) . '</button></p>';
		printf(
			'<p class="description"><strong><a href="%s" target="_blank" rel="noopener">%s →</a></strong></p>',
			esc_url( Nota_Inv_Admin_Pro_Link::info_url() ),
			esc_html__( 'Credit notes (Gutschrift) for refunds — itemised with the right tax rates and emailed to the customer — are available in Nota Invoice Sync Pro', 'nota-invoice-sync' )
		);
		echo '</div></details>';
	}

	/**
	 * Opens a Pro teaser row, styled like the Pro edition's document
	 * sections but closed and tagged PRO. Markup only.
	 *
	 * @param string $icon  Dashicons name without the "dashicons-" prefix.
	 * @param string $title Section title.
	 * @return void
	 */
	private static function locked_section_open( $icon, $title ) {
		echo '<details class="nota-inv-doc nota-inv-locked">';
		echo '<summary>';
		echo '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
		echo '<span class="nota-inv-doc-title">' . esc_html( $title ) . '</span>';
		echo '<span class="nota-inv-pro-tag">PRO</span>';
		echo '</summary>';
		echo '<div class="nota-inv-doc-body">';
	}

	/**
	 * Pro teaser: shown where the Pro edition renders its delivery note
	 * (Lieferschein) section. Purely visual, like the credit note teaser —
	 * no delivery note code exists in this edition.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private function render_delivery_note_teaser( WC_Order $order ) {
		if ( 0 === count( $order->get_items( 'line_item' ) ) ) {
			return;
		}

		self::locked_section_open( 'car', __( 'Delivery note', 'nota-invoice-sync' ) );
		echo '<p><button type="button" class="button button-small" disabled="disabled">' . esc_html__( 'Create delivery note (PDF)', 'nota-invoice-sync' ) . '</button></p>';
		printf(
			'<p class="description"><strong><a href="%s" target="_blank" rel="noopener">%s →</a></strong></p>',
			esc_url( Nota_Inv_Admin_Pro_Link::info_url() ),
			esc_html__( 'Delivery notes (Lieferschein) from Lexware Office, also bulk-printed as one PDF, are available in Nota Invoice Sync Pro', 'nota-invoice-sync' )
		);
		echo '</div></details>';

		// Once per order box: this teaser is the last Pro hint in it. Kept
		// outside the closed row so it stays visible.
		echo '<div class="nota-inv-trial">';
		Nota_Inv_Admin_Pro_Link::render_trial_line();
		echo '</div>';
	}

	/**
	 * Re-fetch GET /v1/invoices/{id} and update the stored status/number if
	 * they no longer match Lexware Office.
	 *
	 * The plugin only ever records the voucher status once, right when the
	 * invoice is created — nothing else watches for it changing later. If a
	 * draft invoice is finalised directly in Lexware Office rather than
	 * through this plugin, this button is the only way to catch up.
	 *
	 * @return void
	 */
	public function handle_refresh_status() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'nota-invoice-sync' ) );
		}

		check_admin_referer( self::NONCE );

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$order    = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof WC_Order ) {
			wp_die( esc_html__( 'Order not found.', 'nota-invoice-sync' ) );
		}

		$invoice_id = (string) $order->get_meta( NOTA_INV_META_INVOICE_ID );

		if ( '' === $invoice_id ) {
			wp_safe_redirect( $order->get_edit_order_url() );
			exit;
		}

		// Test mode = no API traffic at all, including this read-only query.
		if ( Nota_Inv_Settings::instance()->is( 'test_mode' ) ) {
			wp_safe_redirect(
				add_query_arg( 'nota_inv_result', 'refresh_test', $order->get_edit_order_url() )
			);
			exit;
		}

		$client = new Nota_Inv_Api_Client();
		// 404 is passed as quiet: for a draft deleted in Lexware Office it
		// is an expected answer, handled just below.
		$detail = $client->get( '/v1/invoices/' . rawurlencode( $invoice_id ), array(), array( 404 ) );

		if ( Nota_Inv_Invoice_Service::is_not_found( $detail ) && Nota_Inv_Invoice_Service::forget_deleted_draft( $order, $invoice_id ) ) {
			wp_safe_redirect(
				add_query_arg( 'nota_inv_result', 'refresh_deleted', $order->get_edit_order_url() )
			);
			exit;
		}

		if ( is_wp_error( $detail ) ) {
			Nota_Inv_Logger::error(
				sprintf( 'Could not refresh status for invoice %s (order %d): %s', $invoice_id, $order_id, $detail->get_error_message() )
			);
			wp_safe_redirect(
				add_query_arg( 'nota_inv_result', 'refresh_error', $order->get_edit_order_url() )
			);
			exit;
		}

		$changed = false;

		if ( ! empty( $detail['voucherStatus'] ) && (string) $detail['voucherStatus'] !== (string) $order->get_meta( NOTA_INV_META_INVOICE_STATUS ) ) {
			$order->update_meta_data( NOTA_INV_META_INVOICE_STATUS, (string) $detail['voucherStatus'] );
			$changed = true;
		}

		if ( ! empty( $detail['voucherNumber'] ) && (string) $detail['voucherNumber'] !== (string) $order->get_meta( NOTA_INV_META_INVOICE_NUMBER ) ) {
			$order->update_meta_data( NOTA_INV_META_INVOICE_NUMBER, (string) $detail['voucherNumber'] );
			$changed = true;
		}

		if ( ! empty( $detail['electronicDocumentProfile'] ) && (string) $detail['electronicDocumentProfile'] !== (string) $order->get_meta( NOTA_INV_META_EDOC_PROFILE ) ) {
			$order->update_meta_data( NOTA_INV_META_EDOC_PROFILE, (string) $detail['electronicDocumentProfile'] );
			$changed = true;
		}

		if ( $changed ) {
			$order->save();
			Nota_Inv_Logger::debug( sprintf( 'Order %d: invoice status refreshed from Lexware Office.', $order_id ) );
		}

		wp_safe_redirect(
			add_query_arg( 'nota_inv_result', $changed ? 'refresh_ok' : 'refresh_unchanged', $order->get_edit_order_url() )
		);
		exit;
	}

	/**
	 * Query GET /v1/payments/{invoiceId} and record what came back.
	 *
	 * Read-only against the Lexware API. The raw response is written to the
	 * log so the exact schema can be inspected; a short human summary is kept
	 * in a transient for the panel.
	 *
	 * @return void
	 */
	public function handle_payment_check() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'nota-invoice-sync' ) );
		}

		check_admin_referer( self::NONCE );

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$order    = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof WC_Order ) {
			wp_die( esc_html__( 'Order not found.', 'nota-invoice-sync' ) );
		}

		$invoice_id = (string) $order->get_meta( NOTA_INV_META_INVOICE_ID );

		if ( '' === $invoice_id ) {
			wp_safe_redirect( $order->get_edit_order_url() );
			exit;
		}

		// Test mode = no API traffic at all, including this read-only query.
		if ( Nota_Inv_Settings::instance()->is( 'test_mode' ) ) {
			set_transient(
				'nota_inv_payment_' . $order_id,
				array( 'summary' => __( 'Test mode is on — no API request was sent to Lexware Office.', 'nota-invoice-sync' ) ),
				10 * MINUTE_IN_SECONDS
			);

			wp_safe_redirect( $order->get_edit_order_url() );
			exit;
		}

		$client   = new Nota_Inv_Api_Client();
		$response = $client->get( '/v1/payments/' . rawurlencode( $invoice_id ) );

		if ( is_wp_error( $response ) ) {
			$summary = sprintf(
				/* translators: %s: error message. */
				__( 'Not available: %s', 'nota-invoice-sync' ),
				$response->get_error_message()
			);

			Nota_Inv_Logger::error(
				sprintf( 'Payment status for invoice %s (order %d): %s', $invoice_id, $order_id, $response->get_error_message() )
			);
		} else {
			// Log the full raw structure once so the real schema is on record.
			Nota_Inv_Logger::error(
				sprintf( 'Payment status raw response for invoice %s (order %d)', $invoice_id, $order_id ),
				array( 'response' => $response )
			);

			$parts = array();

			if ( isset( $response['paymentStatus'] ) ) {
				$parts[] = sprintf( 'Status: %s', $response['paymentStatus'] );
			}
			if ( isset( $response['openAmount'] ) ) {
				$parts[] = sprintf( 'Open: %s %s', $response['openAmount'], isset( $response['currency'] ) ? $response['currency'] : '' );
			}
			if ( isset( $response['paidDate'] ) && $response['paidDate'] ) {
				$parts[] = sprintf( 'Paid on: %s', substr( (string) $response['paidDate'], 0, 10 ) );
			}
			if ( isset( $response['paymentItems'] ) && is_array( $response['paymentItems'] ) ) {
				$parts[] = sprintf( 'Payment items: %d', count( $response['paymentItems'] ) );
			}

			$summary = empty( $parts )
				? __( 'Response received — see the log for details.', 'nota-invoice-sync' )
				: implode( ' · ', $parts );
		}

		set_transient( 'nota_inv_payment_' . $order_id, array( 'summary' => $summary ), 10 * MINUTE_IN_SECONDS );

		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}

	/**
	 * Handle the manual create button.
	 *
	 * @return void
	 */
	public function handle_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'nota-invoice-sync' ) );
		}

		check_admin_referer( self::NONCE );

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;

		// The invoice id the button was rendered for. A second click (or a
		// stale tab) arrives with the old id and is refused below.
		$expected = isset( $_GET['expect'] ) ? sanitize_text_field( wp_unslash( $_GET['expect'] ) ) : null;

		// One manual run per order at a time: the whole "check in Lexware
		// Office, create" sequence, not just the create step that
		// Invoice_Service locks on its own. Without it two quick clicks
		// could both pass the check and create two invoices.
		if ( ! $order_id || ! Nota_Inv_Lock::acquire( $order_id, self::LOCK_SCOPE ) ) {
			$status = $order_id ? 'recreate_locked' : 'error';
		} else {
			try {
				$status = $this->run_manual_create( $order_id, $expected );
			} finally {
				// Released before the redirect: exit would skip a later finally.
				Nota_Inv_Lock::release( $order_id, self::LOCK_SCOPE );
			}
		}

		$order = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof WC_Order ) {
			wp_die( esc_html__( 'Order not found.', 'nota-invoice-sync' ) );
		}

		wp_safe_redirect( add_query_arg( 'nota_inv_result', $status, $order->get_edit_order_url() ) );
		exit;
	}

	/**
	 * The manual create run, called while holding the manual-run lock.
	 *
	 * @param int         $order_id Order id.
	 * @param string|null $expected Invoice id the button was rendered for, null if not sent.
	 * @return string Result code for the admin notice.
	 */
	private function run_manual_create( $order_id, $expected ) {
		// Loaded only now, with the lock held, and with the meta re-read
		// from the database rather than from this request's object cache.
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order ) {
			return 'error';
		}

		$order->read_meta_data( true );

		$force = $this->plan_manual_create( $order, $expected );

		if ( is_string( $force ) ) {
			return $force;
		}

		$service = new Nota_Inv_Invoice_Service();
		$result  = $service->create_for_order( $order_id, $force );

		if ( is_wp_error( $result ) ) {
			return 'error';
		}

		if ( ! empty( $result['test_mode'] ) ) {
			return 'test';
		}

		// A genuine new invoice: create_for_order() is only reached with no
		// invoice linked, or with $force for a draft/voided one, so an
		// "already invoiced" skip never lands here.
		$this->record_manual_invoice();

		return 'ok';
	}

	/**
	 * Decide what the manual create button may do for this order right now.
	 *
	 * @param WC_Order    $order    Order, freshly loaded.
	 * @param string|null $expected Invoice id the button was rendered for, null if not sent.
	 * @return bool|string Value for create_for_order()'s $force, or a result code that blocks.
	 */
	private function plan_manual_create( WC_Order $order, $expected ) {
		$invoice_id = (string) $order->get_meta( NOTA_INV_META_INVOICE_ID );

		if ( null !== $expected && $expected !== $invoice_id ) {
			return 'recreate_changed';
		}

		if ( '' === $invoice_id ) {
			return false;
		}

		if ( Nota_Inv_Settings::instance()->is( 'test_mode' ) ) {
			// Nothing is sent in test mode; the payload is only logged.
			return true;
		}

		return $this->check_before_recreate( $order, $invoice_id );
	}

	/**
	 * Decide, against Lexware Office itself, whether the order may get a
	 * new invoice although it already has one. The stored status can be
	 * out of date (e.g. a draft finalised in Lexware Office), so it is
	 * re-read first. Only drafts and voided invoices may be replaced.
	 *
	 * @param WC_Order $order      Order.
	 * @param string   $invoice_id Current invoice id.
	 * @return bool|string Value for create_for_order()'s $force, or a result code that blocks.
	 */
	private function check_before_recreate( WC_Order $order, $invoice_id ) {
		$client = new Nota_Inv_Api_Client();
		$detail = $client->get( '/v1/invoices/' . rawurlencode( $invoice_id ), array(), array( 404 ) );

		if ( Nota_Inv_Invoice_Service::is_not_found( $detail ) ) {
			// A deleted draft: unlink it, then create normally.
			return Nota_Inv_Invoice_Service::forget_deleted_draft( $order, $invoice_id ) ? false : 'recreate_check_error';
		}

		if ( is_wp_error( $detail ) || ! is_array( $detail ) ) {
			return 'recreate_check_error';
		}

		$status = ! empty( $detail['voucherStatus'] ) ? (string) $detail['voucherStatus'] : (string) $order->get_meta( NOTA_INV_META_INVOICE_STATUS );

		if ( $status !== (string) $order->get_meta( NOTA_INV_META_INVOICE_STATUS ) ) {
			$order->update_meta_data( NOTA_INV_META_INVOICE_STATUS, $status );
			$order->save();
		}

		if ( 'draft' === $status ) {
			return true;
		}

		if ( 'voided' !== $status ) {
			return 'recreate_blocked';
		}

		$number = (string) $order->get_meta( NOTA_INV_META_INVOICE_NUMBER );

		// Always noted: the order's link to the voided invoice is replaced.
		$order->add_order_note(
			sprintf(
				/* translators: %s: invoice number. */
				__( 'Lexware Office invoice %s is voided. A corrected invoice is created and replaces it on this order; the voided invoice stays in Lexware Office.', 'nota-invoice-sync' ),
				'' !== $number ? $number : $invoice_id
			)
		);

		return true;
	}

	/**
	 * Record that a manual invoice was just created — feeds two independent,
	 * free-edition-only nudges: the Pro-upsell notice below (rolling 7-day
	 * count), and the one-time review request on the order list screen (see
	 * class-admin-order-list.php — lifetime total). Nothing about the order
	 * or customer is recorded, only a timestamp and a running count.
	 *
	 * @return void
	 */
	private function record_manual_invoice() {
		$log = get_option( 'nota_inv_manual_invoice_log', array() );

		if ( ! is_array( $log ) ) {
			$log = array();
		}

		$log[] = time();

		$cutoff = time() - self::NUDGE_WINDOW;
		$log    = array_values(
			array_filter(
				$log,
				static function ( $timestamp ) use ( $cutoff ) {
					return (int) $timestamp >= $cutoff;
				}
			)
		);

		update_option( 'nota_inv_manual_invoice_log', $log, false );

		$total = (int) get_option( 'nota_inv_total_manual_invoices', 0 );
		update_option( 'nota_inv_total_manual_invoices', $total + 1, false );
	}

	/**
	 * How many manual invoices were created in the last 7 days, or 0 if
	 * that count doesn't clear the nudge threshold, or the nudge is
	 * currently snoozed. 0 doubles as "don't show the nudge" throughout.
	 *
	 * @return int
	 */
	private function recent_manual_invoice_count() {
		if ( time() < (int) get_option( 'nota_inv_nudge_suppressed_until', 0 ) ) {
			return 0;
		}

		$log = get_option( 'nota_inv_manual_invoice_log', array() );

		if ( ! is_array( $log ) ) {
			return 0;
		}

		$cutoff = time() - self::NUDGE_WINDOW;
		$count  = 0;

		foreach ( $log as $timestamp ) {
			if ( (int) $timestamp >= $cutoff ) {
				$count++;
			}
		}

		/**
		 * Filter how many manual invoices in the last 7 days trigger the
		 * Pro-upsell nudge on the order screen.
		 *
		 * @param int $threshold Default 10.
		 */
		$threshold = (int) apply_filters( 'nota_inv_manual_invoice_nudge_threshold', 10 );

		return $count >= $threshold ? $count : 0;
	}

	/**
	 * Pro-upsell nudge, shown right after a successful manual invoice
	 * creation once the weekly count clears the threshold. Snoozes itself
	 * for 7 days as soon as it is shown, or 30 days if explicitly
	 * dismissed, so it surfaces at most a few times a month even for a
	 * shop that keeps hitting the threshold every week. Free edition only
	 * — no equivalent code exists in Pro.
	 *
	 * @return void
	 */
	private function maybe_show_pro_nudge() {
		$count = $this->recent_manual_invoice_count();

		if ( 0 === $count ) {
			return;
		}

		update_option( 'nota_inv_nudge_suppressed_until', time() + self::NUDGE_AUTO_SNOOZE, false );

		printf(
			'<div class="notice notice-info"><p>%s <a href="%s" target="_blank" rel="noopener">%s</a> &middot; %s &middot; <a href="%s">%s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %d: number of invoices created by hand in the last 7 days. */
					_n(
						"That's %d invoice you've created by hand this week.",
						"That's %d invoices you've created by hand this week.",
						$count,
						'nota-invoice-sync'
					),
					$count
				)
			),
			esc_url( Nota_Inv_Admin_Pro_Link::info_url() ),
			esc_html__( 'Pro creates them automatically →', 'nota-invoice-sync' ),
			Nota_Inv_Admin_Pro_Link::trial_html(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_url()/esc_html__().
			esc_url(
				wp_nonce_url(
					admin_url( 'admin-post.php?action=' . self::DISMISS_NUDGE_ACTION ),
					self::NONCE
				)
			),
			esc_html__( 'Dismiss', 'nota-invoice-sync' )
		);
	}

	/**
	 * "Dismiss" on the Pro-upsell nudge — snoozes it for 30 days rather
	 * than the usual 7, since an explicit dismissal is a stronger signal
	 * than simply having seen it once.
	 *
	 * @return void
	 */
	public function handle_dismiss_nudge() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'nota-invoice-sync' ) );
		}

		check_admin_referer( self::NONCE );

		update_option( 'nota_inv_nudge_suppressed_until', time() + self::NUDGE_DISMISS_SNOOZE, false );

		$referer = wp_get_referer();
		wp_safe_redirect( $referer ? $referer : admin_url() );
		exit;
	}

	/**
	 * Show the outcome after a manual run.
	 *
	 * @return void
	 */
	public function maybe_show_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, only selects which static notice text to display, no state change.
		if ( empty( $_GET['nota_inv_result'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
		$result = sanitize_key( wp_unslash( $_GET['nota_inv_result'] ) );

		if ( 'ok' === $result ) {
			echo '<div class="notice notice-success is-dismissible"><p>' .
				esc_html__( 'Invoice created in Lexware Office.', 'nota-invoice-sync' ) .
				'</p></div>';
			$this->maybe_show_pro_nudge();
			return;
		}

		if ( 'test' === $result ) {
			echo '<div class="notice notice-info is-dismissible"><p>' .
				esc_html__( 'Test mode: the invoice payload was written to the log but nothing was sent to Lexware Office.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'recreate_locked' === $result ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' .
				esc_html__( 'An invoice for this order is already being created by another process. Please wait a moment and refresh.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'recreate_changed' === $result ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' .
				esc_html__( 'Nothing was created: the invoice of this order changed in the meantime (for example through a second click). Check the order below.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'recreate_blocked' === $result ) {
			echo '<div class="notice notice-error is-dismissible"><p>' .
				esc_html__( 'No new invoice was created: the current invoice is finalised. Cancel it in Lexware Office first (Stornieren), then try again.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'recreate_check_error' === $result ) {
			echo '<div class="notice notice-error is-dismissible"><p>' .
				esc_html__( 'No new invoice was created: the current invoice could not be checked in Lexware Office. See WooCommerce → Status → Logs.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'refresh_ok' === $result ) {
			echo '<div class="notice notice-success is-dismissible"><p>' .
				esc_html__( 'Invoice status refreshed from Lexware Office.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'refresh_unchanged' === $result ) {
			echo '<div class="notice notice-info is-dismissible"><p>' .
				esc_html__( 'Checked Lexware Office — the invoice status is unchanged.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'refresh_test' === $result ) {
			echo '<div class="notice notice-info is-dismissible"><p>' .
				esc_html__( 'Test mode is on — no API request was sent to Lexware Office.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'refresh_deleted' === $result ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' .
				esc_html__( 'The draft invoice no longer exists in Lexware Office (it was deleted there). The link was removed from this order — you can create a new invoice now.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		if ( 'refresh_error' === $result ) {
			echo '<div class="notice notice-error is-dismissible"><p>' .
				esc_html__( 'Could not refresh the invoice status. Check the log for details.', 'nota-invoice-sync' ) .
				'</p></div>';
			return;
		}

		echo '<div class="notice notice-error is-dismissible"><p>' .
			esc_html__( 'The invoice could not be created. See the panel on the order for details.', 'nota-invoice-sync' ) .
			'</p></div>';
	}
}
