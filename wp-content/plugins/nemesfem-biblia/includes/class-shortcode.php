<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NFB_Shortcode {
	public static function init(): void {
		add_shortcode( 'nfb_landing', array( __CLASS__, 'render' ) );
		add_shortcode( 'nfb_sample_chapter', array( __CLASS__, 'render_sample_chapter' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_sample_page' ), 8 );
	}

	/**
	 * A beleolvasó oldalt a plugin tölti ki — nem kell shortcode az Elementor-oldalon.
	 */
	public static function maybe_render_sample_page(): void {
		if ( ! self::is_sample_request() ) {
			return;
		}

		NFB_Assets::mark_needed();
		add_filter( 'nfb_load_landing_assets', '__return_true' );

		$title = 'Első fejezet – Nemesfém Biblia';
		add_filter(
			'pre_get_document_title',
			static function () use ( $title ) {
				return $title;
			}
		);

		status_header( 200 );
		nocache_headers();

		echo '<!DOCTYPE html><html ' . get_language_attributes() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<head>';
		echo '<meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
		echo '<title>' . esc_html( $title ) . '</title>';
		wp_head();
		echo '</head><body class="nfb-sample-body">';
		echo self::render_sample_chapter(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_footer();
		echo '</body></html>';
		exit;
	}

	private static function is_sample_request(): bool {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( ! empty( $_GET['elementor-preview'] ) || ! empty( $_GET['elementor_library'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		if ( ! empty( $_GET['nfb_sample'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}

		$path = self::request_path();
		if ( $path === '' ) {
			return false;
		}
		if ( str_starts_with( $path, 'beleolvaso' ) || str_starts_with( $path, 'bele-olvaso' ) ) {
			return true;
		}

		$configured = trim( (string) NFB_Settings::get()['sample_page_url'] );
		if ( $configured === '' ) {
			return false;
		}
		$cfg = trim( (string) wp_parse_url( $configured, PHP_URL_PATH ), '/' );
		return $cfg !== '' && $cfg === $path;
	}

	private static function request_path(): string {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home = $home !== '' ? rtrim( $home, '/' ) : '';
		if ( $home !== '' && $home !== '/' && str_starts_with( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		return trim( $path, '/' );
	}

	public static function render( $atts = array() ): string {
		NFB_Assets::mark_needed();
		if ( ! wp_style_is( 'nfb-landing', 'enqueued' ) ) {
			NFB_Assets::enqueue();
		}

		$path = NFB_PLUGIN_DIR . 'templates/landing-body.html';
		if ( ! file_exists( $path ) ) {
			return '<!-- nfb_landing: missing template -->';
		}

		$html = (string) file_get_contents( $path );
		$html = self::inject_product_ids( $html );
		$html = self::inject_images( $html );
		$html = self::inject_privacy_url( $html );
		$html = self::inject_sample_url( $html );

		return $html;
	}

	public static function render_sample_chapter( $atts = array() ): string {
		unset( $atts );
		NFB_Assets::mark_needed();
		if ( ! wp_style_is( 'nfb-landing', 'enqueued' ) ) {
			NFB_Assets::enqueue();
		}

		$file_path   = NFB_PLUGIN_DIR . 'templates/sample-chapter.html';
		$s           = NFB_Settings::get();
		$db_html     = trim( (string) $s['sample_chapter_html'] );
		$chapter_img = esc_url( NFB_PLUGIN_URL . 'assets/img/chapter-pengo-1945.jpg' );

		if ( $db_html !== '' ) {
			$content = wp_kses_post( wpautop( $db_html ) );
		} elseif ( file_exists( $file_path ) ) {
			$content = (string) file_get_contents( $file_path );
			$content = str_replace( '{{NFB_CHAPTER_IMG}}', $chapter_img, $content );
			$content = wp_kses_post( $content );
		} else {
			$content = self::sample_placeholder_html();
		}

		ob_start();
		?>
		<div class="nfb-landing nfb-sample-page">
			<section class="sec read-page">
				<div class="wrap">
					<div class="read-page-head reveal in">
						<span class="eyebrow">Beleolvasó</span>
						<h1>Első fejezet</h1>
						<p class="read-page-lead">„Mi történik, ha lekapcsolják az áramot?”</p>
						<div class="read-page-actions">
							<a href="<?php echo esc_url( home_url( '/#ajanlat' ) ); ?>" class="btn btn-gold">Rendelés <span class="arr">→</span></a>
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-ghost">Vissza a főoldalra <span class="arr">→</span></a>
						</div>
					</div>
					<div class="read-page-card reveal in">
						<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="read-page-cta reveal in">
						<p>Ha a hangvétel és a gondolkodásmód közel áll Önhöz, a teljes könyv a rendelési blokknál érhető el.</p>
						<a href="<?php echo esc_url( home_url( '/#ajanlat' ) ); ?>" class="btn btn-gold">Rendeljen most <span class="arr">→</span></a>
					</div>
				</div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function inject_privacy_url( string $html ): string {
		$url = get_privacy_policy_url();
		if ( ! $url ) {
			$url = home_url( '/adatkezeles/' );
		}
		return str_replace( '{{NFB_PRIVACY_URL}}', esc_url( $url ), $html );
	}

	private static function inject_images( string $html ): string {
		$map = array(
			'{{NFB_IMG_1}}' => esc_url( NFB_PLUGIN_URL . 'assets/img/landing-1.png' ),
			'{{NFB_IMG_2}}' => esc_url( NFB_PLUGIN_URL . 'assets/img/landing-2.png' ),
			'{{NFB_IMG_2B}}' => esc_url( NFB_PLUGIN_URL . 'assets/img/landing-2b.png' ),
			'{{NFB_IMG_2C}}' => esc_url( NFB_PLUGIN_URL . 'assets/img/landing-2c.png' ),
		);
		return strtr( $html, $map );
	}

	private static function inject_sample_url( string $html ): string {
		$s   = NFB_Settings::get();
		$url = trim( (string) $s['sample_page_url'] );
		if ( $url === '' ) {
			$url = home_url( '/?nfb_sample=1' );
		}
		return str_replace( '{{NFB_SAMPLE_URL}}', esc_url( $url ), $html );
	}

	/**
	 * Document order: hard book, hard workbook, soft book, soft workbook.
	 */
	private static function inject_product_ids( string $html ): string {
		$s = NFB_Settings::get();
		$pids = array(
			(int) $s['pid_hard_book'],
			(int) $s['pid_hard_workbook'],
			(int) $s['pid_soft_book'],
			(int) $s['pid_soft_workbook'],
		);

		$i = 0;
		$html = preg_replace_callback(
			'/data-pid="0"/',
			static function () use ( &$i, $pids ) {
				$pid = isset( $pids[ $i ] ) ? $pids[ $i ] : 0;
				$i++;
				return 'data-pid="' . esc_attr( (string) $pid ) . '"';
			},
			$html
		);

		$html = self::sync_prices_from_woo( $html ?: '', $s );
		return $html ?: '';
	}

	private static function sync_prices_from_woo( string $html, array $s ): string {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return $html;
		}

		foreach ( array( 'pid_soft_book', 'pid_soft_workbook', 'pid_hard_book', 'pid_hard_workbook' ) as $key ) {
			$pid = (int) $s[ $key ];
			if ( $pid <= 0 ) {
				continue;
			}
			$product = wc_get_product( $pid );
			if ( ! $product ) {
				continue;
			}
			$price = (int) round( (float) $product->get_price() );
			if ( $price <= 0 ) {
				continue;
			}
			$html = preg_replace(
				'/data-pid="' . preg_quote( (string) $pid, '/' ) . '"(\s+)data-price="\d+"/i',
				'data-pid="' . $pid . '"$1data-price="' . $price . '"',
				$html,
				1
			);
			$html = preg_replace(
				'/data-price="\d+"(\s+)data-pid="' . preg_quote( (string) $pid, '/' ) . '"/i',
				'data-price="' . $price . '"$1data-pid="' . $pid . '"',
				$html,
				1
			);
		}

		return $html;
	}

	private static function sample_placeholder_html(): string {
		return wp_kses_post(
			wpautop(
				"Az első fejezet teljes szövegét ezen az oldalon érdemes megjeleníteni.\n\n"
				. "A shortcode már készen áll, így elég létrehozni egy új WordPress oldalt „Beleolvasó” címmel, és beilleszteni rá a [nfb_sample_chapter] shortcode-ot.\n\n"
				. "A végleges fejezetszöveget a Beállítások → Nemesfém Biblia oldalon tudja majd megadni, így nem kell a plugin fájlokat újra szerkeszteni."
			)
		);
	}
}
