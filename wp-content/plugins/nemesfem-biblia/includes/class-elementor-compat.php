<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress 7 + Elementor szerkesztő kompatibilitás.
 *
 * WP 7 / Elementor 4.x Document-Isolation-Policy (DIP) headereket küldhet úgy,
 * hogy a szerkesztő keret és a preview iframe külön agent clusterbe kerül.
 * Ekkor a böngésző ezt dobja:
 * "Blocked a frame … from accessing a cross-origin frame" / elementorFrontend.
 */
final class NFB_Elementor_Compat {
	public static function init(): void {
		add_filter( 'elementor/editor/use_document_isolation_policy', '__return_false' );
		add_action( 'send_headers', array( __CLASS__, 'strip_isolation_headers' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'strip_isolation_headers' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'strip_isolation_headers' ), 0 );
	}

	public static function strip_isolation_headers(): void {
		if ( ! self::is_elementor_surface() ) {
			return;
		}

		foreach ( array(
			'Document-Isolation-Policy',
			'Cross-Origin-Opener-Policy',
			'Cross-Origin-Embedder-Policy',
			'Cross-Origin-Resource-Policy',
		) as $header ) {
			if ( function_exists( 'header_remove' ) ) {
				header_remove( $header );
			}
		}
	}

	private static function is_elementor_surface(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : '';
		if ( in_array( $action, array( 'elementor', 'elementor_ajax' ), true ) ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) ) {
			return true;
		}

		if ( defined( 'ELEMENTOR_VERSION' ) && is_admin() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
			if ( str_starts_with( $page, 'elementor' ) ) {
				return true;
			}
		}

		return false;
	}
}
