<?php
/**
 * Javni REST:
 *   GET  /wp-json/registar/v1/podaci   sve objavljene udruge + šifrarnik + postavke, u predmemoriji
 *   POST /wp-json/registar/v1/brojac   zbirni brojač otvaranja (bez kolačića, bez spremanja IP-a i pojmova pretrage)
 * Vraća SAMO objavljene zapise i SAMO javna polja, filtrirano na poslužitelju.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_REST {

	const CACHE = 'rud_podaci_v1';
	const THROTTLE = 30 * MINUTE_IN_SECONDS;

	public static function init() {
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
		foreach ( RUD_Model::TAX as [ $tax ] ) {
			add_action( "created_$tax", [ __CLASS__, 'bust' ] );
			add_action( "edited_$tax", [ __CLASS__, 'bust' ] );
			add_action( "delete_$tax", [ __CLASS__, 'bust' ] );
		}
		add_action( 'transition_post_status', function ( $n, $o, $p ) {
			if ( RUD_Model::CPT === $p->post_type ) {
				self::bust();
			}
		}, 10, 3 );
		add_action( 'deleted_post', [ __CLASS__, 'bust' ] );
		add_action( 'update_option_rud_javno', [ __CLASS__, 'bust' ] );
	}

	public static function bust() {
		delete_transient( self::CACHE );
		update_option( 'rud_podaci_izmijenjeno', time(), false ); // Last-Modified za /otvoreni-podaci/
	}

	public static function routes() {
		register_rest_route( 'registar/v1', '/podaci', [
			'methods' => 'GET', 'permission_callback' => [ 'RUD_Preview', 'rest_ok' ], 'callback' => [ __CLASS__, 'podaci' ],
		] );
		register_rest_route( 'registar/v1', '/brojac', [
			'methods' => 'POST', 'permission_callback' => [ 'RUD_Preview', 'rest_ok' ], 'callback' => [ __CLASS__, 'brojac' ],
			'args' => [
				'id' => [ 'required' => true, 'type' => 'integer' ],
				'kind' => [ 'required' => true, 'type' => 'string', 'enum' => [ 'profil', 'karta' ] ],
			],
		] );
	}

	public static function build() {
		$ids = get_posts( [ 'post_type' => RUD_Model::CPT, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ] );
		update_meta_cache( 'post', $ids );
		update_object_term_cache( $ids, RUD_Model::CPT );
		$items = [];
		foreach ( $ids as $id ) {
			$items[] = RUD_Model::record( get_post( $id ), true );
		}
		$data = [
			'generated' => current_time( 'Y-m-d' ),
			'count' => count( $items ),
			'sifrarnik' => RUD_Model::sifrarnik(),
			'settings' => [ 'javno' => RUD_Model::javno() ],
			'items' => $items,
		];
		$json = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		set_transient( self::CACHE, $json, DAY_IN_SECONDS );
		return $json;
	}

	public static function podaci( WP_REST_Request $req ) {
		$json = get_transient( self::CACHE );
		if ( ! is_string( $json ) ) {
			$json = self::build();
		}
		$etag = '"' . md5( $json ) . '"';
		if ( trim( (string) $req->get_header( 'if_none_match' ) ) === $etag ) {
			$r = new WP_REST_Response( null, 304 );
		} else {
			$r = new WP_REST_Response( json_decode( $json, true ), 200 );
			self::gzip();
		}
		$r->header( 'ETag', $etag );
		$r->header( 'Cache-Control', RUD_Preview::locked() ? 'private, no-store' : 'public, max-age=60' );
		return $r;
	}

	/**
	 * Sažimanje odgovora u PHP-u (gzip), za poslužitelje bez mod_deflate: podaci s oko 180 KB padaju na oko 30 KB.
	 * ob_gzhandler sam provjerava Accept-Encoding i postavlja Vary; preskače se ako sažimanje već radi nešto drugo.
	 */
	public static function gzip() {
		if ( headers_sent() || ! function_exists( 'ob_gzhandler' ) || ini_get( 'zlib.output_compression' ) ) {
			return;
		}
		foreach ( ob_list_handlers() as $h ) {
			if ( false !== stripos( $h, 'gz' ) || false !== stripos( $h, 'zlib' ) ) {
				return;
			}
		}
		ob_start( 'ob_gzhandler' );
	}

	public static function brojac( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		$p = get_post( $id );
		if ( ! $p || RUD_Model::CPT !== $p->post_type || 'publish' !== $p->post_status ) {
			return new WP_REST_Response( null, 204 );
		}
		if ( self::throttled( $id, (string) $req['kind'] ) ) {
			return new WP_REST_Response( null, 204 );
		}
		global $wpdb;
		$key = 'rud_n_' . $req['kind'];
		// Atomski +1, bez čitanja-pisanja koje bi gubilo brojeve pri istovremenim posjetima.
		$updated = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = %s", $id, $key ) );
		if ( ! $updated ) {
			add_post_meta( $id, $key, 1, true );
		}
		wp_cache_delete( $id, 'post_meta' );
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Zaštita brojača od napuhavanja (F5). Bez kolačića i bez spremanja IP adrese: za 30 minuta se čuva samo
	 * soljeni HMAC (wp_hash: IP + udruga + vrsta) kao istjecajući zapis; iz njega se IP ne može vratiti, a
	 * nakon isteka nestaje (WordPress ih čisti svojim dnevnim zadatkom delete_expired_transients). Isti posjetitelj se za istu udrugu i vrstu broji najviše jednom u 30 minuta.
	 * Poznati botovi i zahtjevi bez User-Agenta se ne broje. Odgovor je uvijek 204, da ništa ne otkriva.
	 * IP je REMOTE_ADDR; iza proxyja ga treba prepraviti filterom rud_client_ip.
	 */
	private static function throttled( $id, $kind ) {
		$ua = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
		if ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|scan|monitor|preview|fetch|headless|lighthouse|curl|wget|python|java|go-http|httpclient|libwww|okhttp|facebookexternalhit|embedly|pingdom|uptime/i', $ua ) ) {
			return true;
		}
		$ip = (string) apply_filters( 'rud_client_ip', $_SERVER['REMOTE_ADDR'] ?? '' );
		$k = 'rud_b_' . wp_hash( $ip . '|' . $id . '|' . $kind, 'nonce' );
		if ( false !== get_transient( $k ) ) {
			return true;
		}
		set_transient( $k, 1, self::THROTTLE );
		return false;
	}
}
RUD_REST::init();
