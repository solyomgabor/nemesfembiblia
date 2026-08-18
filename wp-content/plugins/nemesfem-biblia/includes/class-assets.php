<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NFB_Assets {
	private static bool $should_load = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'favicon_tags' ), 2 );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'force_enqueue' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'force_enqueue' ) );
	}

	/**
	 * Site favicon (arany rúd / sötét háttér). Nem írja felül a WP „Webhelyikon” beállítást.
	 */
	public static function favicon_tags(): void {
		if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
			return;
		}

		$base = NFB_PLUGIN_URL . 'assets/img/';
		$ver  = rawurlencode( NFB_VERSION );

		echo '<link rel="icon" href="' . esc_url( $base . 'favicon.svg' ) . '?v=' . $ver . '" type="image/svg+xml">' . "\n";
		echo '<link rel="icon" href="' . esc_url( $base . 'favicon.ico' ) . '?v=' . $ver . '" sizes="any">' . "\n";
		echo '<link rel="icon" href="' . esc_url( $base . 'favicon-32.png' ) . '?v=' . $ver . '" type="image/png" sizes="32x32">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $base . 'apple-touch-icon.png' ) . '?v=' . $ver . '" sizes="180x180">' . "\n";
	}

	public static function force_enqueue(): void {
		self::$should_load = true;
		self::enqueue();
	}

	public static function mark_needed(): void {
		self::$should_load = true;
	}

	public static function enqueue(): void {
		$post_id = get_queried_object_id();
		$content = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
		$load    = self::$should_load
			|| is_front_page()
			|| ( is_page() && has_shortcode( $content, 'nfb_landing' ) )
			|| ( is_page() && has_shortcode( $content, 'nfb_sample_chapter' ) )
			|| ! empty( $_GET['nfb_sample'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		/**
		 * Allow forcing assets (e.g. Elementor preview / custom templates).
		 *
		 * @param bool $load Whether to load landing assets.
		 */
		$load = (bool) apply_filters( 'nfb_load_landing_assets', $load );

		if ( ! $load ) {
			return;
		}

		wp_enqueue_style(
			'nfb-landing',
			NFB_PLUGIN_URL . 'assets/css/landing.css',
			array(),
			NFB_VERSION
		);

		wp_enqueue_style(
			'nfb-fonts',
			'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,500;1,600&family=Manrope:wght@300;400;500;600;700;800&display=swap',
			array(),
			null
		);

		wp_enqueue_script(
			'nfb-landing',
			NFB_PLUGIN_URL . 'assets/js/landing.js',
			array(),
			NFB_VERSION,
			true
		);

		wp_localize_script(
			'nfb-landing',
			'NFB',
			array(
				'orderBase'  => home_url( '/' ),
				'nonce'      => wp_create_nonce( 'nfb_order' ),
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'contactNonce' => wp_create_nonce( 'nfb_contact' ),
			)
		);
	}
}
