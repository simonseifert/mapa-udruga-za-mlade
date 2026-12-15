<?php
/**
 * Zatvoreni pregled prije javne objave.
 *
 * Dok je registar zatvoren (opcija rud_zatvoreno = '1', zadano pri prvoj aktivaciji), javnu stranicu,
 * profile /udruga/…, otvorene podatke /otvoreni-podaci/… i REST /registar/v1/ vide samo:
 *   - prijavljeni korisnici s ovlašću edit_udruge (administrator, Urednik registra),
 *   - preglednik koji je otvorio tajnu poveznicu za pregled (?pregled=KLJUČ postavi kolačić na 30 dana).
 * Svi ostali dobiju jednostavnu stranicu "u pripremi". Nova poveznica poništava sve stare.
 * Javna objava je jedan klik u Postavkama (kvačica "Registar je javno dostupan").
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Preview {

	const OPT = 'rud_zatvoreno';
	const KEY = 'rud_pregled_kljuc';
	const COOKIE = 'rud_pregled';
	const DAYS = 30;

	public static function init() {
		add_action( 'template_redirect', [ __CLASS__, 'gate' ], -1 );
		add_action( 'admin_notices', [ __CLASS__, 'admin_notice' ] );
		add_action( 'admin_post_rud_pregled_novi', [ __CLASS__, 'handle_new_key' ] );
	}

	public static function locked() {
		return '1' === (string) get_option( self::OPT, '' );
	}

	public static function key() {
		$k = (string) get_option( self::KEY, '' );
		if ( strlen( $k ) < 20 ) {
			$k = wp_generate_password( 24, false );
			update_option( self::KEY, $k, false );
		}
		return $k;
	}

	public static function link() {
		return add_query_arg( 'pregled', self::key(), RUD_Frontend::base_path() );
	}

	private static function cookie_value() {
		return hash_hmac( 'sha256', 'rud-pregled', self::key() );
	}

	private static function has_cookie() {
		$c = isset( $_COOKIE[ self::COOKIE ] ) ? (string) $_COOKIE[ self::COOKIE ] : '';
		return '' !== $c && hash_equals( self::cookie_value(), $c );
	}

	/** Prijavljeni urednik ili administrator. U REST-u nema nonce-a pa se korisnik čita iz kolačića prijave. */
	private static function editor() {
		if ( current_user_can( 'edit_udruge' ) ) {
			return true;
		}
		if ( defined( 'LOGGED_IN_COOKIE' ) && ! empty( $_COOKIE[ LOGGED_IN_COOKIE ] ) ) {
			$uid = wp_validate_auth_cookie( (string) $_COOKIE[ LOGGED_IN_COOKIE ], 'logged_in' );
			return $uid && user_can( $uid, 'edit_udruge' );
		}
		return false;
	}

	public static function can_view() {
		return ! self::locked() || self::editor() || self::has_cookie();
	}

	/** permission_callback za javne REST rute. */
	public static function rest_ok() {
		if ( self::can_view() ) {
			return true;
		}
		return new WP_Error( 'rud_zatvoreno', 'Registar još nije javno dostupan.', [ 'status' => 403 ] );
	}

	private static function is_registry() {
		return get_query_var( 'rud_udruga' ) || get_query_var( 'rud_open' ) || RUD_Frontend::is_registry_request();
	}

	public static function gate() {
		// Poveznica za pregled: postavi kolačić i makni ključ iz adrese (da se ne dijeli dalje iz trake preglednika).
		if ( isset( $_GET['pregled'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$given = sanitize_text_field( wp_unslash( $_GET['pregled'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( hash_equals( self::key(), $given ) ) {
				setcookie( self::COOKIE, self::cookie_value(), [
					'expires' => time() + self::DAYS * DAY_IN_SECONDS,
					'path' => COOKIEPATH ?: '/',
					'domain' => COOKIE_DOMAIN ?: '',
					'secure' => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				] );
				$_COOKIE[ self::COOKIE ] = self::cookie_value();
				nocache_headers();
				wp_safe_redirect( remove_query_arg( 'pregled' ) );
				exit;
			}
		}
		if ( ! self::locked() || ! self::is_registry() ) {
			return;
		}
		nocache_headers(); // dok je zatvoreno, ništa od registra ne smije završiti u javnoj predmemoriji
		if ( self::can_view() ) {
			return;
		}
		self::closed_page();
	}

	private static function closed_page() {
		status_header( 503 );
		header( 'Retry-After: 86400' );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		$login = wp_login_url( home_url( add_query_arg( [] ) ) );
		echo '<!doctype html><html lang="hr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
			. '<meta name="robots" content="noindex,nofollow"><title>Mapa udruga za mlade</title></head>'
			. '<body style="margin:0;font:17px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;color:#1a1a1a;background:#f6f5f2">'
			. '<main style="max-width:520px;margin:18vh auto 0;padding:0 24px">'
			. '<h1 style="font-size:28px;line-height:1.2;margin:0 0 12px">Mapa udruga za mlade</h1>'
			. '<p style="margin:0 0 24px">Stranica je u pripremi i uskoro će biti dostupna.</p>'
			. '<p style="margin:0"><a href="' . esc_url( $login ) . '" style="color:#1a1a1a">Prijava za urednike</a></p>'
			. '</main></body></html>';
		exit;
	}

	/** Mala oznaka na javnoj stranici dok je zatvoreno, da nitko ne misli da je već javno. */
	public static function badge() {
		if ( ! self::locked() ) {
			return '';
		}
		return '<div role="status" style="position:fixed;left:50%;bottom:12px;transform:translateX(-50%);z-index:99999;'
			. 'background:#1a1a1a;color:#fff;font:600 13px/1.3 system-ui,sans-serif;padding:7px 14px;border-radius:999px;'
			. 'pointer-events:none;box-shadow:0 2px 10px rgba(0,0,0,.25)">Pregled: stranica još nije javna</div>';
	}

	public static function admin_notice() {
		if ( ! self::locked() || ! current_user_can( 'edit_udruge' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ! in_array( $screen->id, [ 'dashboard', 'plugins' ], true ) && false === strpos( (string) $screen->id, 'udruga' ) ) {
			return;
		}
		$msg = 'Registar još nije javno dostupan. Vide ga samo prijavljeni urednici i osobe s poveznicom za pregled.';
		if ( current_user_can( 'rud_manage' ) ) {
			$msg .= ' <a href="' . esc_url( admin_url( 'edit.php?post_type=' . RUD_Model::CPT . '&page=rud-postavke#rud-objava' ) ) . '">Javna objava i poveznica za pregled</a>';
		}
		echo '<div class="notice notice-warning"><p>' . wp_kses( $msg, [ 'a' => [ 'href' => [] ] ] ) . '</p></div>';
	}

	/** Kartica u Postavkama registra. */
	public static function settings_card() {
		$locked = self::locked();
		?>
		<div class="card" id="rud-objava" style="padding:16px 20px">
			<h2>Javna objava</h2>
			<p><label><input type="checkbox" name="javno_dostupno" value="1" <?php checked( ! $locked ); ?>> Registar je javno dostupan</label></p>
			<p class="description">Dok ovo nije uključeno, javnu stranicu, profile udruga i otvorene podatke vide samo prijavljeni urednici i administratori te osobe koje otvore poveznicu za pregled ispod. Svi ostali vide poruku da je stranica u pripremi.</p>
			<?php if ( $locked ) : ?>
				<p><label for="rud_pregled_link"><strong>Poveznica za pregled</strong></label><br>
					<input type="text" id="rud_pregled_link" class="large-text code" readonly value="<?php echo esc_attr( self::link() ); ?>" onclick="this.select()"></p>
				<p class="description">Pošaljite je onima koji trebaju vidjeti registar prije objave, bez korisničkog računa. Vrijedi na tom pregledniku 30 dana. Gumb "Nova poveznica" poništava sve dosad poslane poveznice.</p>
				<p><button type="submit" class="button" form="rud-pregled-novi">Nova poveznica</button></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Zasebni obrazac (izvan obrasca postavki) za novu poveznicu. */
	public static function new_key_form() {
		echo '<form id="rud-pregled-novi" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. '<input type="hidden" name="action" value="rud_pregled_novi">';
		wp_nonce_field( 'rud_pregled_novi', 'rud_pregled_nonce' );
		echo '</form>';
	}

	/** Spremanje iz Postavki; vraća opis promjene za zapis aktivnosti ili ''. */
	public static function save_from_settings( $post ) {
		$was = self::locked();
		$locked = empty( $post['javno_dostupno'] );
		if ( $was === $locked ) {
			return '';
		}
		update_option( self::OPT, $locked ? '1' : '0' );
		return $locked ? 'registar ZATVOREN za javnost (samo pregled)' : 'registar JAVNO OBJAVLJEN';
	}

	public static function handle_new_key() {
		check_admin_referer( 'rud_pregled_novi', 'rud_pregled_nonce' );
		if ( ! current_user_can( 'rud_manage' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		update_option( self::KEY, wp_generate_password( 24, false ), false );
		RUD_Log::add( 'postavke', 0, 'nova poveznica za pregled (stare više ne vrijede)' );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . RUD_Model::CPT . '&page=rud-postavke&rud_msg=' . rawurlencode( 'Napravljena je nova poveznica za pregled. Stare više ne vrijede.' ) . '#rud-objava' ) );
		exit;
	}
}
RUD_Preview::init();
