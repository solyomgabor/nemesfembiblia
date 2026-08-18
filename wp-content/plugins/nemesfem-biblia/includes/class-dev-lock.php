<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fejlesztési zár: a nyilvános oldal HTTP Basic Auth mögött van.
 * WordPressbe belépett adminok és a fizetési callbackek ki vannak véve.
 */
final class NFB_Dev_Lock {
	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 0 );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
	}

	public static function enabled(): bool {
		if ( defined( 'NFB_DEV_LOCK' ) ) {
			return (bool) NFB_DEV_LOCK;
		}
		return ! empty( NFB_Settings::get()['dev_lock_enabled'] );
	}

	public static function guard(): void {
		if ( ! self::enabled() ) {
			return;
		}
		if ( self::should_skip() ) {
			return;
		}
		if ( self::credentials_ok() ) {
			return;
		}

		header( 'WWW-Authenticate: Basic realm="Nemesfem Biblia - fejlesztés"' );
		header( 'Cache-Control: no-store' );
		status_header( 401 );
		wp_die(
			esc_html__( 'Az oldal fejlesztés alatt van. A megtekintéshez felhasználónév és jelszó szükséges.', 'nemesfem-biblia' ),
			esc_html__( 'Fejlesztés alatt', 'nemesfem-biblia' ),
			array( 'response' => 401 )
		);
	}

	public static function admin_notice(): void {
		if ( ! current_user_can( 'manage_options' ) || ! self::enabled() ) {
			return;
		}
		$user = (string) NFB_Settings::get()['dev_lock_user'];
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__(
			'A weboldal fejlesztési zárral védett: a látogatók csak felhasználónévvel és jelszóval látják. Kikapcsolás: Beállítások → Nemesfém Biblia. Felhasználó: ',
			'nemesfem-biblia'
		);
		echo '<code>' . esc_html( $user ) . '</code>';
		echo '</p></div>';
	}

	private static function should_skip(): bool {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return true;
		}
		if ( wp_doing_cron() ) {
			return true;
		}
		if ( is_user_logged_in() ) {
			return true;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$skip_parts = array(
			'wc-api',
			'wc-ajax',
			'simplepay',
			'wp-cron.php',
		);
		foreach ( $skip_parts as $part ) {
			if ( $part !== '' && str_contains( $uri, $part ) ) {
				return true;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) ) {
			return true;
		}

		return false;
	}

	private static function credentials_ok(): bool {
		$s        = NFB_Settings::get();
		$expected_user = (string) $s['dev_lock_user'];
		$expected_pass = (string) $s['dev_lock_pass'];
		if ( $expected_user === '' || $expected_pass === '' ) {
			return false;
		}

		self::hydrate_basic_auth();

		$user = isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) $_SERVER['PHP_AUTH_USER'] : '';
		$pass = isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) $_SERVER['PHP_AUTH_PW'] : '';

		return hash_equals( $expected_user, $user ) && hash_equals( $expected_pass, $pass );
	}

	private static function hydrate_basic_auth(): void {
		if ( ! empty( $_SERVER['PHP_AUTH_USER'] ) ) {
			return;
		}

		$header = '';
		if ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
			$header = (string) $_SERVER['HTTP_AUTHORIZATION'];
		} elseif ( ! empty( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			$header = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
		}

		if ( $header === '' || ! str_starts_with( $header, 'Basic ' ) ) {
			return;
		}

		$decoded = base64_decode( substr( $header, 6 ), true );
		if ( ! is_string( $decoded ) || ! str_contains( $decoded, ':' ) ) {
			return;
		}

		[ $user, $pass ] = explode( ':', $decoded, 2 );
		$_SERVER['PHP_AUTH_USER'] = $user;
		$_SERVER['PHP_AUTH_PW']   = $pass;
	}
}
