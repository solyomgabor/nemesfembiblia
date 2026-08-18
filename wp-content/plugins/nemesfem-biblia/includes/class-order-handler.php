<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NFB_Order_Handler {
	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_handle' ), 5 );
	}

	public static function maybe_handle(): void {
		if ( empty( $_GET['nfb_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_die( esc_html__( 'A WooCommerce nincs aktív.', 'nemesfem-biblia' ), 503 );
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'nfb_order' ) ) {
			wp_die( esc_html__( 'Érvénytelen biztonsági token. Frissítsd az oldalt, és próbáld újra.', 'nemesfem-biblia' ), 403 );
		}

		$pid = isset( $_GET['pid'] ) ? absint( $_GET['pid'] ) : 0;
		$qty = isset( $_GET['qty'] ) ? absint( $_GET['qty'] ) : 1;

		if ( $qty < 1 ) {
			$qty = 1;
		}
		if ( $qty > 99 ) {
			$qty = 99;
		}

		$allowed = NFB_Settings::allowed_product_ids();
		if ( $pid <= 0 || ! in_array( $pid, $allowed, true ) ) {
			wp_die( esc_html__( 'Érvénytelen termék. Ellenőrizd a Nemesfém Biblia termék-ID beállításokat.', 'nemesfem-biblia' ), 400 );
		}

		$product = wc_get_product( $pid );
		if ( ! $product || ! $product->is_purchasable() ) {
			wp_die( esc_html__( 'A kiválasztott termék nem vásárolható.', 'nemesfem-biblia' ), 400 );
		}

		if ( is_null( WC()->cart ) ) {
			wc_load_cart();
		}

		WC()->cart->empty_cart();

		$added = WC()->cart->add_to_cart( $pid, $qty );
		if ( ! $added ) {
			wp_die( esc_html__( 'Nem sikerült a kosárba tenni a terméket.', 'nemesfem-biblia' ), 500 );
		}

		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}
}
