<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NFB_Settings {
	public const OPTION_KEY = 'nfb_settings';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function defaults(): array {
		return array(
			'pid_soft_book'      => 0,
			'pid_soft_workbook'  => 0,
			'pid_hard_book'      => 0,
			'pid_hard_workbook'  => 0,
			'fallback_soft_book' => 9900,
			'fallback_soft_wb'   => 11900,
			'fallback_hard_book' => 12900,
			'fallback_hard_wb'   => 14900,
			'sample_page_url'    => '',
			'sample_chapter_html'=> '',
			'dev_lock_enabled'   => 1,
			'dev_lock_user'      => 'nfb',
			'dev_lock_pass'      => 'AranyBiblia2026',
		);
	}

	public static function get(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	public static function get_pid( string $key ): int {
		$all = self::get();
		return isset( $all[ $key ] ) ? absint( $all[ $key ] ) : 0;
	}

	public static function allowed_product_ids(): array {
		$s = self::get();
		$ids = array(
			(int) $s['pid_soft_book'],
			(int) $s['pid_soft_workbook'],
			(int) $s['pid_hard_book'],
			(int) $s['pid_hard_workbook'],
		);
		return array_values( array_filter( array_unique( $ids ) ) );
	}

	public static function menu(): void {
		add_options_page(
			'Nemesfém Biblia',
			'Nemesfém Biblia',
			'manage_options',
			'nemesfem-biblia',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register(): void {
		register_setting(
			'nfb_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	public static function sanitize( $input ): array {
		$out   = self::defaults();
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		if ( ! is_array( $input ) ) {
			return $out;
		}

		foreach ( array( 'pid_soft_book', 'pid_soft_workbook', 'pid_hard_book', 'pid_hard_workbook', 'fallback_soft_book', 'fallback_soft_wb', 'fallback_hard_book', 'fallback_hard_wb' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = absint( $input[ $key ] );
			} elseif ( isset( $saved[ $key ] ) ) {
				$out[ $key ] = absint( $saved[ $key ] );
			}
		}

		$out['sample_page_url'] = isset( $input['sample_page_url'] )
			? esc_url_raw( (string) $input['sample_page_url'] )
			: ( isset( $saved['sample_page_url'] ) ? esc_url_raw( (string) $saved['sample_page_url'] ) : '' );
		$out['sample_chapter_html'] = isset( $input['sample_chapter_html'] )
			? wp_kses_post( (string) $input['sample_chapter_html'] )
			: ( isset( $saved['sample_chapter_html'] ) ? wp_kses_post( (string) $saved['sample_chapter_html'] ) : '' );

		$out['dev_lock_enabled'] = empty( $input['dev_lock_enabled'] ) ? 0 : 1;
		$out['dev_lock_user']    = isset( $input['dev_lock_user'] )
			? sanitize_user( (string) $input['dev_lock_user'], true )
			: (string) $out['dev_lock_user'];
		if ( $out['dev_lock_user'] === '' ) {
			$out['dev_lock_user'] = 'nfb';
		}

		$new_pass = isset( $input['dev_lock_pass'] ) ? (string) $input['dev_lock_pass'] : '';
		if ( $new_pass !== '' ) {
			$out['dev_lock_pass'] = sanitize_text_field( $new_pass );
		} elseif ( ! empty( $saved['dev_lock_pass'] ) ) {
			$out['dev_lock_pass'] = (string) $saved['dev_lock_pass'];
		}

		return $out;
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get();
		$fields = array(
			'pid_hard_book'     => 'Kemény fedeles könyv termék ID',
			'pid_hard_workbook' => 'Kemény fedeles könyv + munkafüzet ID',
			'pid_soft_book'     => 'Puha fedeles könyv termék ID',
			'pid_soft_workbook' => 'Puha fedeles könyv + munkafüzet ID',
		);
		?>
		<div class="wrap">
			<h1>Nemesfém Biblia beállítások</h1>
			<p>Állítsd be a WooCommerce termék-azonosítókat. Bundle és dedikálás nincs a rendelésben (megrendelői döntés).</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'nfb_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $fields as $key => $label ) : ?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<input name="<?php echo esc_attr( self::OPTION_KEY . '[' . $key . ']' ); ?>"
									id="<?php echo esc_attr( $key ); ?>"
									type="number" min="0" step="1"
									value="<?php echo esc_attr( (string) $s[ $key ] ); ?>"
									class="regular-text" />
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<h2>Beleolvasó oldal</h2>
				<p>A főoldal „Első fejezet megnyitása” gombja ide visz. A fejezet szövegét a plugin tölti ki — az Elementor-oldalra nem kell shortcode.</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sample_page_url">Beleolvasó oldal URL</label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION_KEY . '[sample_page_url]' ); ?>"
								id="sample_page_url" type="url"
								value="<?php echo esc_attr( (string) $s['sample_page_url'] ); ?>"
								class="regular-text code" placeholder="<?php echo esc_attr( home_url( '/bele-olvaso/' ) ); ?>" />
							<p class="description">Például <code><?php echo esc_html( home_url( '/beleolvaso-1-fejezet/' ) ); ?></code>. Ha üres, a <code>/?nfb_sample=1</code> útvonalra mutat.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sample_chapter_html">Első fejezet szövege</label></th>
						<td>
							<textarea name="<?php echo esc_attr( self::OPTION_KEY . '[sample_chapter_html]' ); ?>"
								id="sample_chapter_html" rows="14" class="large-text code"><?php echo esc_textarea( (string) $s['sample_chapter_html'] ); ?></textarea>
							<p class="description">Ide beilleszthető a teljes beleolvasó szöveg. Alap HTML formázás megengedett.</p>
						</td>
					</tr>
				</table>
				<h2>Fejlesztési zár</h2>
				<p>Amíg ez be van kapcsolva, a nyilvános oldal csak felhasználónévvel és jelszóval nyílik meg. A WP adminba belépett felhasználók és a fizetési callbackek nem kérik.</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Zár bekapcsolva</th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY . '[dev_lock_enabled]' ); ?>" value="1" <?php checked( ! empty( $s['dev_lock_enabled'] ) ); ?> />
								Látogatóknak belépés kell
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dev_lock_user">Felhasználónév</label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION_KEY . '[dev_lock_user]' ); ?>"
								id="dev_lock_user" type="text" autocomplete="off"
								value="<?php echo esc_attr( (string) $s['dev_lock_user'] ); ?>"
								class="regular-text" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dev_lock_pass">Jelszó</label></th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION_KEY . '[dev_lock_pass]' ); ?>"
								id="dev_lock_pass" type="text" autocomplete="off"
								value="<?php echo esc_attr( (string) $s['dev_lock_pass'] ); ?>"
								class="regular-text" />
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
