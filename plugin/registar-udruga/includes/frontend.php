<?php
/**
 * Javni dio. Registar je cijela stranica s vlastitim zaglavljem i podnožjem (dizajn iz prototipa),
 * pa ne ovisi o temi. Prikazuje se na naslovnici (zadano) i na svakoj stranici sa [registar_udruga].
 * Profil udruge ima trajnu poveznicu /udruga/{slug}/.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Frontend {

	public static function init() {
		add_shortcode( 'registar_udruga', fn() => '' ); // oznaka stranice; sadržaj iscrtava predložak
		add_action( 'init', [ __CLASS__, 'rewrites' ] );
		add_filter( 'query_vars', fn( $v ) => array_merge( $v, [ 'rud_udruga', 'rud_open' ] ) );
		add_action( 'template_redirect', [ __CLASS__, 'maybe_render' ], 1 );
	}

	public static function rewrites() {
		add_rewrite_rule( '^udruga/([^/]+)/?$', 'index.php?rud_udruga=$matches[1]', 'top' );
		// stalne adrese otvorenih podataka (obrada u RUD_Export::serve_open_data)
		add_rewrite_rule( '^otvoreni-podaci/registar-udruga\.(csv|json|xlsx)$', 'index.php?rud_open=$matches[1]', 'top' );
	}

	/** Je li ovo stranica registra? */
	public static function is_registry_request() {
		if ( get_query_var( 'rud_udruga' ) ) {
			return true;
		}
		if ( is_front_page() && get_option( 'rud_naslovnica', '1' ) ) {
			return true;
		}
		if ( is_singular( 'page' ) ) {
			$p = get_queried_object();
			return $p && has_shortcode( $p->post_content, 'registar_udruga' );
		}
		return false;
	}

	public static function base_path() {
		if ( get_option( 'rud_naslovnica', '1' ) ) {
			return home_url( '/' );
		}
		$pages = get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 's' => '[registar_udruga]', 'numberposts' => 1 ] );
		return $pages ? get_permalink( $pages[0] ) : home_url( '/' );
	}

	public static function maybe_render() {
		$slug = get_query_var( 'rud_udruga' );
		if ( $slug ) {
			// Trajna poveznica profila: /udruga/{slug}/ vodi na profil u aplikaciji.
			$slug = sanitize_title( $slug );
			$p = get_page_by_path( $slug, OBJECT, RUD_Model::CPT );
			if ( ! $p || 'publish' !== $p->post_status ) {
				status_header( 404 );
			}
			self::render( $p && 'publish' === $p->post_status ? $p : null, $slug );
			exit;
		}
		if ( self::is_registry_request() ) {
			self::render();
			exit;
		}
	}

	/** Sve što se prikazuje bez JavaScripta: javna polja iz istih podataka kao REST (predmemorija). */
	private static function noscript( $udruga = null ) {
		$json = get_transient( RUD_REST::CACHE );
		if ( ! is_string( $json ) ) {
			$json = RUD_REST::build();
		}
		$d = json_decode( $json, true );
		$items = is_array( $d['items'] ?? null ) ? $d['items'] : [];
		$lbl = [];
		foreach ( (array) ( $d['sifrarnik'] ?? [] ) as $k => $list ) {
			$lbl[ $k ] = array_column( $list, 'label', 'key' );
		}
		$names = fn( $k, $v ) => implode( ', ', array_map( fn( $x ) => $lbl[ $k ][ $x ] ?? $x, (array) $v ) );
		$home = esc_url( self::base_path() );
		$o = '<noscript><main style="max-width:760px;margin:0 auto;padding:24px 16px;font:16px/1.5 system-ui,sans-serif;color:#111;background:#fff">';
		$o .= '<p>Za kartu i filtere uključi JavaScript. Ovdje je jednostavan popis.</p>';
		if ( $udruga ) {
			$r = RUD_Model::record( $udruga, true );
			$o .= '<h1>' . esc_html( $r['name'] ) . '</h1><dl>';
			$row = function ( $label, $val, $link = '' ) use ( &$o ) {
				if ( null === $val || '' === $val ) {
					return;
				}
				$o .= '<dt style="font-weight:700;margin-top:8px">' . esc_html( $label ) . '</dt><dd style="margin:0">' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $val ) . '</a>' : nl2br( esc_html( $val ) ) ) . '</dd>';
			};
			$web = (string) $r['website'];
			$row( 'Opis', $r['opis'] );
			$row( 'Grad/općina', $r['opcina'] );
			$row( 'Adresa', $r['address'] );
			$row( 'E-pošta', $r['email'], $r['email'] ? 'mailto:' . $r['email'] : '' );
			$row( 'Telefon', $r['phone'] );
			$row( 'Web stranica', $web, $web && ! preg_match( '#^https?://#i', $web ) ? 'https://' . $web : $web );
			$row( 'Društvene mreže', $r['social'] );
			$row( 'Dob', null !== $r['dobMin'] || null !== $r['dobMax'] ? trim( ( $r['dobMin'] ?? '' ) . ' do ' . ( $r['dobMax'] ?? '' ), ' ' ) . ' godina' : '' );
			$row( 'Interesi', $names( 'interesi', $r['interesi'] ) );
			$row( 'Područja djelovanja', $names( 'podrucja', $r['podrucja'] ) );
			$row( 'Aktivnosti', $names( 'aktivnosti', $r['aktivnosti'] ) );
			$row( 'Ciljane skupine', $names( 'skupine', $r['skupine'] ) );
			$o .= '</dl><p><a href="' . $home . '">Svi podaci o udrugama</a></p></main></noscript>';
			return $o;
		}
		$o .= '<h1>Mapa udruga za mlade</h1><p>' . (int) count( $items ) . ' udruga</p><ul>';
		foreach ( $items as $r ) {
			$meta = array_filter( [ $r['opcina'] ?? '', $names( 'interesi', $r['interesi'] ?? [] ) ] );
			$o .= '<li><a href="' . esc_url( home_url( '/udruga/' . rawurlencode( (string) $r['slug'] ) . '/' ) ) . '">' . esc_html( $r['name'] ) . '</a>' . ( $meta ? ' (' . esc_html( implode( '; ', $meta ) ) . ')' : '' ) . '</li>';
		}
		return $o . '</ul></main></noscript>';
	}

	public static function render( $udruga = null, $slug = '' ) {
		$html = file_get_contents( RUD_DIR . 'public/app.html' );
		$cfg = [
			'api' => esc_url_raw( rest_url( 'registar/v1/' ) ),
			'base' => RUD_URL,
			'map' => RUD_Basemap::url(),
			'home' => self::base_path(),
			'v' => RUD_VERSION,
		];
		$robots = get_option( 'blog_public' ) ? '<meta name="robots" content="index,follow">' : '<meta name="robots" content="noindex,nofollow">';
		$head = '';
		if ( $udruga ) {
			// Naslov i opis profila za tražilice i dijeljenje poveznice; aplikacija sama otvara profil.
			$title = get_the_title( $udruga ) . ' | Mapa udruga za mlade';
			$desc = (string) get_post_meta( $udruga->ID, 'rud_opis', true );
			$head .= '<link rel="canonical" href="' . esc_url( home_url( '/udruga/' . $udruga->post_name . '/' ) ) . '">';
			if ( $desc ) {
				$head .= '<meta name="description" content="' . esc_attr( wp_trim_words( $desc, 30 ) ) . '">';
			}
			$html = preg_replace_callback( '#<title>.*?</title>#s', fn() => '<title>' . esc_html( $title ) . '</title>', $html, 1 );
			$cfg['open'] = $udruga->post_name;
		} elseif ( $slug ) {
			$cfg['open'] = $slug; // aplikacija prikazuje "udruga nije pronađena"
		}
		$cfg_js = '<script>window.RUD_CFG=' . wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';'
			// /udruga/{slug}/ otvara profil; aplikacija koristi #/udruga/{slug}
			. 'if(RUD_CFG.open&&!location.hash)history.replaceState(null,"",location.pathname+location.search+"#/udruga/"+encodeURIComponent(RUD_CFG.open));'
			. '</script>';
		$admin = is_user_logged_in() ? admin_url( 'edit.php?post_type=' . RUD_Model::CPT ) : wp_login_url( admin_url( 'edit.php?post_type=' . RUD_Model::CPT ) );
		$html = strtr( $html, [
			'{{BASE}}' => esc_url( RUD_URL ),
			'{{CFG}}' => $cfg_js . $head,
			'{{ADMIN}}' => esc_url( $admin ),
			'{{ROBOTS}}' => $robots,
		] );
		// Bez JavaScripta i za tražilice: jednostavan popis (ili profil) u <noscript>, prije </body>; oznake predloška se ne diraju.
		$ns = self::noscript( $udruga ) . RUD_Preview::badge();
		$pos = strripos( $html, '</body>' );
		$html = false === $pos ? $html . $ns : substr_replace( $html, $ns, $pos, 0 );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		RUD_REST::gzip();
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- predložak iz plugina, umetnute vrijednosti su escapane
	}
}
RUD_Frontend::init();
