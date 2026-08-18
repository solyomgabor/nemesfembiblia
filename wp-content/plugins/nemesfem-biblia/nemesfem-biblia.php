<?php
/**
 * Plugin Name: Nemesfém Biblia
 * Description: Landing (Elementor Free), WooCommerce közvetlen rendelés és termék-ID beállítások a NEMESFÉM BIBLIA előrendeléshez.
 * Version: 1.1.76
 * Author: Sólyom Gábor
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: nemesfem-biblia
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NFB_VERSION', '1.1.76' );
define( 'NFB_PLUGIN_FILE', __FILE__ );
define( 'NFB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NFB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once NFB_PLUGIN_DIR . 'includes/class-settings.php';
require_once NFB_PLUGIN_DIR . 'includes/class-assets.php';
require_once NFB_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once NFB_PLUGIN_DIR . 'includes/class-order-handler.php';
require_once NFB_PLUGIN_DIR . 'includes/class-contact-form.php';
require_once NFB_PLUGIN_DIR . 'includes/class-elementor-compat.php';
require_once NFB_PLUGIN_DIR . 'includes/class-dev-lock.php';

final class NFB_Plugin {
	public static function init(): void {
		NFB_Elementor_Compat::init();
		NFB_Settings::init();
		NFB_Dev_Lock::init();
		NFB_Assets::init();
		NFB_Shortcode::init();
		NFB_Order_Handler::init();
		NFB_Contact_Form::init();

		add_action( 'admin_notices', array( __CLASS__, 'woocommerce_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'memory_notice' ) );
	}

	public static function memory_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$limit = wp_convert_hr_to_bytes( (string) WP_MEMORY_LIMIT );
		if ( $limit >= 128 * MB_IN_BYTES ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'A WordPress memória limit túl alacsony az Elementor szerkesztőhöz (most: ',
			'nemesfem-biblia'
		);
		echo esc_html( (string) WP_MEMORY_LIMIT );
		echo esc_html__(
			'). Tedd a wp-config.php-ba a „That\'s all, stop editing!” sor elé: define( \'WP_MEMORY_LIMIT\', \'256M\' ); define( \'WP_MAX_MEMORY_LIMIT\', \'512M\' ); — majd frissítsd az Elementor → Rendszerinformáció oldalon, hogy már nem 40M.',
			'nemesfem-biblia'
		);
		echo '</p></div>';
	}

	public static function woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( class_exists( 'WooCommerce' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'A Nemesfém Biblia bővítményhez szükséges a WooCommerce. Telepítsd és aktiváld a WooCommerce-t a rendelési folyamat működéséhez.', 'nemesfem-biblia' );
		echo '</p></div>';
	}
}

add_action( 'plugins_loaded', array( 'NFB_Plugin', 'init' ) );
