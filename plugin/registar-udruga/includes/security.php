<?php
/**
 * Sigurnosne mjere iz §9.1 i zapis promjena korisničkih računa iz §9.2.
 * - samo dvije uloge u izborniku: Administrator i Urednik registra
 * - odjava nakon neaktivnosti (zadano 30 min, filter rud_idle_minutes); otvoreni obrazac ne gubi tekst,
 *   WordPress traži ponovnu prijavu u prozoru
 * - kolačić prijave najviše 12 sati
 * - zapis: prijava, neuspjela prijava, novi korisnik, promjena uloge ili e-pošte, brisanje korisnika
 * - bez otkrivanja korisničkih imena: REST popis korisnika samo za prijavljene, ?author=N vodi na naslovnicu,
 *   korisnici nisu u wp-sitemap.xml
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Security {

	const META = 'rud_last_seen';

	public static function init() {
		add_filter( 'xmlrpc_enabled', '__return_false' ); // registar ne koristi XML-RPC; manje površine za napad
		add_filter( 'xmlrpc_methods', '__return_empty_array' ); // ni neprijavljene metode (system.listMethods, pingback.ping)
		add_filter( 'wp_headers', fn( $h ) => array_diff_key( $h, [ 'X-Pingback' => 1 ] ) );
		add_filter( 'wp_is_application_passwords_available_for_user', fn( $ok, $user ) => $ok && user_can( $user, 'manage_options' ), 10, 2 );
		add_filter( 'login_display_language_dropdown', '__return_false' );
		add_filter( 'editable_roles', [ __CLASS__, 'roles' ] );
		add_filter( 'rest_endpoints', [ __CLASS__, 'hide_user_endpoints' ] );
		add_action( 'template_redirect', [ __CLASS__, 'block_author_archives' ], 0 );
		add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
		add_filter( 'auth_cookie_expiration', fn() => 12 * HOUR_IN_SECONDS, 99 );
		add_action( 'init', [ __CLASS__, 'idle_check' ], 1 );
		add_filter( 'heartbeat_received', [ __CLASS__, 'heartbeat' ], 10, 2 );
		add_action( 'admin_footer', [ __CLASS__, 'activity_js' ] );
		add_action( 'wp_login', [ __CLASS__, 'on_login' ], 10, 2 );
		add_action( 'wp_login_failed', function ( $login ) {
			RUD_Log::add( 'korisnik: neuspjela prijava', 0, sanitize_user( (string) $login ) );
		} );
		add_action( 'user_register', function ( $id ) {
			$u = get_userdata( $id );
			RUD_Log::add( 'korisnik: dodan', 0, $u ? $u->user_login . ' (' . implode( ', ', self::role_names( $u->roles ) ) . ')' : '#' . $id );
		} );
		add_action( 'profile_update', [ __CLASS__, 'on_profile_update' ], 10, 3 );
		add_action( 'set_user_role', function ( $id, $role, $old ) {
			if ( $old && [ $role ] !== array_values( $old ) ) {
				$u = get_userdata( $id );
				RUD_Log::add( 'korisnik: uloga', 0, ( $u ? $u->user_login : '#' . $id ) . ': ' . implode( ', ', self::role_names( $old ) ) . ' → ' . implode( ', ', self::role_names( [ $role ] ) ) );
			}
		}, 10, 3 );
		add_action( 'delete_user', function ( $id ) {
			$u = get_userdata( $id );
			RUD_Log::add( 'korisnik: obrisan', 0, $u ? $u->user_login : '#' . $id );
		} );
	}

	public static function roles( $roles ) {
		return array_intersect_key( $roles, array_flip( [ 'administrator', 'rud_urednik' ] ) );
	}

	/** /wp-json/wp/v2/users (i /users/{id}) samo za prijavljene; ostali dobivaju 404 "rest_no_route". */
	public static function hide_user_endpoints( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( preg_match( '#^/wp/v2/users(/|$)#', $route ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}

	/** ?author=N i /author/ime/ otkrivaju korisničko ime; registar nema stranice autora, pa vodi na naslovnicu. */
	public static function block_author_archives() {
		if ( isset( $_GET['author'] ) || is_author() ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	private static function role_names( array $roles ) {
		$all = wp_roles()->get_names();
		return array_map( fn( $r ) => translate_user_role( $all[ $r ] ?? $r ), $roles );
	}

	public static function idle_minutes() {
		return max( 5, (int) apply_filters( 'rud_idle_minutes', 30 ) );
	}

	public static function on_login( $login, $user ) {
		update_user_meta( $user->ID, self::META, time() );
		RUD_Log::add( 'korisnik: prijava', 0, $login, $user->ID );
	}

	public static function idle_check() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$id = get_current_user_id();
		$last = (int) get_user_meta( $id, self::META, true );
		if ( $last && time() - $last > self::idle_minutes() * MINUTE_IN_SECONDS ) {
			RUD_Log::add( 'korisnik: odjava zbog neaktivnosti', 0, wp_get_current_user()->user_login );
			delete_user_meta( $id, self::META );
			wp_logout();
			if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				return; // heartbeat tada otvara prozor za ponovnu prijavu, uneseni tekst ostaje
			}
			if ( is_admin() ) {
				wp_safe_redirect( wp_login_url( set_url_scheme( 'http://' . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) ) ) );
				exit;
			}
			return;
		}
		// heartbeat ne znači da je korisnik aktivan; aktivnost javlja activity_js
		$is_heartbeat = wp_doing_ajax() && 'heartbeat' === ( $_POST['action'] ?? '' );
		if ( ! $is_heartbeat ) {
			update_user_meta( $id, self::META, time() );
		}
	}

	public static function heartbeat( $response, $data ) {
		if ( ! empty( $data['rud_active'] ) && is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::META, time() );
		}
		return $response;
	}

	public static function activity_js() {
		?>
<script>
(function($){var a=false;['mousemove','keydown','click','scroll','touchstart'].forEach(function(e){document.addEventListener(e,function(){a=true;},{passive:true,capture:true});});
$(document).on('heartbeat-send',function(e,d){if(a){d.rud_active=1;a=false;}});})(jQuery);
</script>
		<?php
	}

	public static function on_profile_update( $id, $old, $new = [] ) {
		$u = get_userdata( $id );
		if ( ! $u ) {
			return;
		}
		$changes = [];
		if ( $old->user_email !== $u->user_email ) {
			$changes[] = 'e-pošta';
		}
		if ( $old->user_pass !== $u->user_pass ) {
			$changes[] = 'lozinka';
		}
		if ( $old->display_name !== $u->display_name ) {
			$changes[] = 'ime';
		}
		if ( $changes ) {
			RUD_Log::add( 'korisnik: uređen', 0, $u->user_login . ': ' . implode( ', ', $changes ) );
		}
	}
}
RUD_Security::init();
