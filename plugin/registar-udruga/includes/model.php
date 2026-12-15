<?php
/**
 * Podatkovni model: tip sadržaja "udruga", šifrarnici (taksonomije), statusi objave, uloge
 * i pretvorba zapisa u oblik koji čita javno sučelje.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Model {

	const CPT = 'udruga';

	/** Šifrarnici: ključ u JSON-u => [taksonomija, naziv (mn.), naziv (jd.)] */
	const TAX = [
		'interesi'   => [ 'rud_interes',   'Interesi',            'Interes' ],
		'podrucja'   => [ 'rud_podrucje',  'Područja djelovanja', 'Područje djelovanja' ],
		'aktivnosti' => [ 'rud_aktivnost', 'Vrste aktivnosti',    'Vrsta aktivnosti' ],
		'skupine'    => [ 'rud_skupina',   'Ciljane skupine',     'Ciljana skupina' ],
		'dobne'      => [ 'rud_dobna',     'Dobne skupine',       'Dobna skupina' ],
		'opcina'     => [ 'rud_opcina',    'Gradovi i općine',    'Grad ili općina' ],
	];

	/**
	 * Svih 36 gradova i općina Primorsko-goranske županije (14 gradova, 22 općine), točni nazivi kao u šifrarniku.
	 * Pri aktivaciji i nadogradnji dodaju se oni kojih još nema; postojeći pojmovi se ne mijenjaju.
	 */
	const OPCINE = [
		'Grad Bakar', 'Grad Cres', 'Grad Crikvenica', 'Grad Čabar', 'Grad Delnice', 'Grad Kastav', 'Grad Kraljevica', 'Grad Krk',
		'Grad Mali Lošinj', 'Grad Novi Vinodolski', 'Grad Opatija', 'Grad Rab', 'Grad Rijeka', 'Grad Vrbovsko',
		'Općina Baška', 'Općina Brod Moravice', 'Općina Čavle', 'Općina Dobrinj', 'Općina Fužine', 'Općina Jelenje', 'Općina Klana',
		'Općina Kostrena', 'Općina Lokve', 'Općina Lopar', 'Općina Lovran', 'Općina Malinska-Dubašnica', 'Općina Matulji',
		'Općina Mošćenička Draga', 'Općina Mrkopalj', 'Općina Omišalj', 'Općina Punat', 'Općina Ravna Gora', 'Općina Skrad',
		'Općina Vinodolska', 'Općina Viškovo', 'Općina Vrbnik',
	];

	/** Tekstualna polja (meta ključ => oznaka). */
	const FIELDS = [
		'oib'     => 'OIB',
		'address' => 'Adresa sjedišta',
		'email'   => 'E-pošta',
		'phone'   => 'Telefon',
		'website' => 'Web stranica',
		'social'  => 'Društvene mreže',
		'opis'    => 'Kratki opis',
		'status'  => 'Status u Registru udruga RH',
	];

	/** Dobne skupine (Zakon o mladima: mladi su osobe od 15 do 30 godina). */
	const DOBNE = [ 'do14' => [ 0, 14 ], '15-18' => [ 15, 18 ], '19-24' => [ 19, 24 ], '25-30' => [ 25, 30 ] ];

	/** Zadane boje interesa; urednik ih može promijeniti na pojmu. */
	const BOJE = [
		'sport' => '#15803d', 'glazba' => '#6d28d9', 'ples' => '#be185d', 'scena' => '#b91c1c', 'dizajn' => '#b45309',
		'tech' => '#1d4ed8', 'priroda' => '#0f766e', 'putovanja' => '#c2410c', 'pomaganje' => '#0e7490',
		'aktivizam' => '#86198f', 'karijera' => '#475569', 'zdravlje' => '#4d7c0f',
	];
	const KRATKO = [
		'sport' => 'Sport', 'scena' => 'Gluma i film', 'dizajn' => 'Likovnost i foto', 'tech' => 'Tehnologija',
		'priroda' => 'Priroda', 'putovanja' => 'Putovanja', 'pomaganje' => 'Pomaganje', 'aktivizam' => 'Aktivizam',
		'karijera' => 'Karijera', 'zdravlje' => 'Zdravlje',
	];

	/** Javna polja: Grad odlučuje što se prikazuje (točka 7. zahtjeva). */
	const DEFAULT_JAVNO = [ 'adresa' => true, 'oib' => false, 'telefon' => true, 'email' => true, 'web' => true, 'mreze' => true, 'karta' => true ];

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'save_post_' . self::CPT, [ __CLASS__, 'derive_on_save' ], 20, 2 );
		add_action( 'init', [ __CLASS__, 'maybe_upgrade' ], 99 );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'normalise_status' ], 12 );
	}

	public static function register() {
		$caps = [
			'edit_post' => 'edit_udruga', 'read_post' => 'read_udruga', 'delete_post' => 'delete_udruga',
			'edit_posts' => 'edit_udruge', 'edit_others_posts' => 'edit_others_udruge', 'publish_posts' => 'publish_udruge',
			'read_private_posts' => 'read_private_udruge', 'delete_posts' => 'delete_udruge',
			'delete_others_posts' => 'delete_others_udruge', 'delete_published_posts' => 'delete_published_udruge',
			'edit_published_posts' => 'edit_published_udruge', 'create_posts' => 'edit_udruge',
			'delete_private_posts' => 'delete_private_udruge', 'edit_private_posts' => 'edit_private_udruge',
		];
		register_post_type( self::CPT, [
			'labels' => [
				'name' => 'Udruge', 'singular_name' => 'Udruga', 'add_new' => 'Dodaj udrugu', 'add_new_item' => 'Dodaj udrugu',
				'edit_item' => 'Uredi udrugu', 'new_item' => 'Nova udruga', 'search_items' => 'Traži udruge',
				'not_found' => 'Nema udruga', 'not_found_in_trash' => 'Nema udruga u smeću', 'all_items' => 'Sve udruge',
				'menu_name' => 'Registar udruga', 'item_published' => 'Udruga je objavljena.', 'item_updated' => 'Promjene su spremljene.',
				'item_reverted_to_draft' => 'Udruga je vraćena u nacrt.', 'item_trashed' => 'Udruga je premještena u smeće.',
				'featured_image' => 'Naslovna fotografija', 'set_featured_image' => 'Postavi naslovnu fotografiju',
				'remove_featured_image' => 'Ukloni naslovnu fotografiju', 'use_featured_image' => 'Upotrijebi kao naslovnu fotografiju',
			],
			'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_position' => 5,
			'menu_icon' => 'dashicons-location-alt', 'supports' => [ 'title', 'thumbnail', 'revisions' ],
			'capability_type' => [ 'udruga', 'udruge' ], 'capabilities' => $caps, 'map_meta_cap' => true,
			'show_in_rest' => false, 'rewrite' => false, 'query_var' => false,
		] );

		foreach ( self::TAX as $key => [ $tax, $plural, $single ] ) {
			register_taxonomy( $tax, self::CPT, [
				'labels' => [
					'name' => $plural, 'singular_name' => $single, 'add_new_item' => 'Dodaj: ' . strtolower( $single ),
					'edit_item' => 'Uredi: ' . strtolower( $single ), 'search_items' => 'Traži', 'menu_name' => $plural,
					'back_to_items' => '← Natrag na popis',
				],
				'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'show_admin_column' => in_array( $key, [ 'interesi', 'opcina' ], true ),
				'hierarchical' => false, 'meta_box_cb' => false, 'rewrite' => false, 'show_in_rest' => false,
				'capabilities' => [
					'manage_terms' => 'manage_sifrarnik', 'edit_terms' => 'manage_sifrarnik',
					'delete_terms' => 'manage_sifrarnik', 'assign_terms' => 'edit_udruge',
				],
			] );
		}

		// Arhivirano: povučeno iz javnog prikaza, ali sačuvano (točka 4. zahtjeva).
		register_post_status( 'arhivirano', [
			'label' => 'Arhivirano', 'public' => false, 'internal' => false, 'protected' => true,
			'show_in_admin_all_list' => true, 'show_in_admin_status_list' => true,
			'label_count' => _n_noop( 'Arhivirano <span class="count">(%s)</span>', 'Arhivirano <span class="count">(%s)</span>' ),
		] );
	}

	/**
	 * Uloge: administrator ima sve, "Urednik registra" uređuje i objavljuje udruge.
	 * Idempotentno: nedostajuće ovlasti se dodaju, a uloga se ne briše i ne ponovno stvara, pa promjene
	 * koje je Grad napravio (npr. uklonjena ovlast) ostaju. Ovlast koja već postoji u ulozi (i kad je
	 * isključena) se ne dira.
	 */
	public static function install_roles() {
		$editor_caps = [
			'read', 'upload_files', 'edit_udruge', 'edit_others_udruge', 'publish_udruge', 'read_private_udruge',
			'edit_published_udruge', 'edit_private_udruge', 'rud_view_stats',
		];
		// brisanje samo administrator (urednik arhivira)
		$delete_caps = [ 'delete_udruge', 'delete_others_udruge', 'delete_published_udruge', 'delete_private_udruge' ];
		$role = get_role( 'rud_urednik' );
		if ( ! $role ) {
			add_role( 'rud_urednik', 'Urednik registra', array_fill_keys( $editor_caps, true ) );
		} else {
			foreach ( $editor_caps as $c ) {
				if ( ! array_key_exists( $c, $role->capabilities ) ) {
					$role->add_cap( $c );
				}
			}
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_merge( $editor_caps, $delete_caps, [ 'manage_sifrarnik', 'rud_manage', 'rud_import' ] ) as $c ) {
				if ( ! array_key_exists( $c, $admin->capabilities ) ) {
					$admin->add_cap( $c );
				}
			}
		}
	}

	/**
	 * Nadogradnja pri promjeni verzije: uloge, tablica zapisa, adrese /udruga/ i /otvoreni-podaci/.
	 * Pokreće se samo u administraciji (prijavljen korisnik), u WP-cronu ili iz WP-CLI-ja, nikad na zahtjevu
	 * posjetitelja, a zaključak u opciji sprječava istovremeno pokretanje. Zove se na "init", kad su adrese registrirane.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'rud_db_version' ) === RUD_VERSION ) {
			return;
		}
		$ok = wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( is_admin() && is_user_logged_in() && ! wp_doing_ajax() );
		if ( ! $ok ) {
			return;
		}
		// add_option je atomski: samo jedan zahtjev dobije zaključak (zastarjeli zaključak starije od 5 min se preuzima)
		if ( ! add_option( 'rud_upgrade_lock', time(), '', false ) ) {
			if ( time() - (int) get_option( 'rud_upgrade_lock' ) < 5 * MINUTE_IN_SECONDS ) {
				return;
			}
			update_option( 'rud_upgrade_lock', time(), false );
		}
		$prev = (string) get_option( 'rud_db_version', '0' );
		self::install_roles();
		RUD_Log::install();
		if ( version_compare( $prev, '0.1.3', '<' ) ) {
			self::seed_opcine(); // 0.1.3: svih 36 gradova i općina županije
		}
		RUD_Log::schedule_cleanup();
		RUD_Frontend::rewrites();
		flush_rewrite_rules();
		RUD_REST::bust();
		update_option( 'rud_db_version', RUD_VERSION );
		delete_option( 'rud_upgrade_lock' );
	}

	/**
	 * Registar ne koristi privatne, tempirane ni objave "na čekanju", ni zaporku: sve to postaje nacrt.
	 * Vrijedi za sve ulaze (obrazac, brza izmjena, WP-CLI, uvoz).
	 */
	public static function normalise_status( $data ) {
		if ( self::CPT !== ( $data['post_type'] ?? '' ) ) {
			return $data;
		}
		if ( in_array( $data['post_status'] ?? '', [ 'private', 'future', 'pending' ], true ) ) {
			$data['post_status'] = 'draft';
		}
		$data['post_password'] = '';
		return $data;
	}

	/**
	 * Dodaje gradove i općine kojih još nema (idempotentno: provjera po poveznici i po nazivu bez obzira na
	 * velika slova i dijakritike). Postojeći pojmovi se ne mijenjaju ni preimenuju.
	 * @return int broj dodanih
	 */
	public static function seed_opcine() {
		$have = [];
		$terms = get_terms( [ 'taxonomy' => 'rud_opcina', 'hide_empty' => false ] );
		foreach ( is_wp_error( $terms ) ? [] : $terms as $t ) {
			$have[ $t->slug ] = $have[ self::fold( $t->name ) ] = true;
		}
		$n = 0;
		foreach ( self::OPCINE as $name ) {
			if ( isset( $have[ sanitize_title( $name ) ] ) || isset( $have[ self::fold( $name ) ] ) ) {
				continue;
			}
			if ( ! is_wp_error( wp_insert_term( $name, 'rud_opcina', [ 'slug' => sanitize_title( $name ) ] ) ) ) {
				$n++;
			}
		}
		return $n;
	}

	/** Početni šifrarnik (prijedlog iz SIFRARNIK-PRIJEDLOG.md) ako je prazan. */
	public static function seed_terms() {
		self::seed_opcine();
		$s = json_decode( (string) file_get_contents( RUD_DIR . 'data-sifrarnik.json' ), true );
		if ( ! $s ) {
			return;
		}
		foreach ( $s as $key => $list ) {
			$tax = self::TAX[ $key ][0] ?? null;
			if ( ! $tax ) {
				continue;
			}
			foreach ( $list as $i => $row ) {
				$t = get_term_by( 'slug', $row['key'], $tax );
				if ( ! $t ) {
					$r = wp_insert_term( $row['label'], $tax, [ 'slug' => $row['key'] ] );
					if ( is_wp_error( $r ) ) {
						continue;
					}
					$tid = $r['term_id'];
					update_term_meta( $tid, 'rud_red', $i );
					if ( 'interesi' === $key ) {
						if ( isset( self::BOJE[ $row['key'] ] ) ) {
							update_term_meta( $tid, 'rud_boja', self::BOJE[ $row['key'] ] );
						}
						if ( isset( self::KRATKO[ $row['key'] ] ) ) {
							update_term_meta( $tid, 'rud_kratko', self::KRATKO[ $row['key'] ] );
						}
					}
				}
			}
		}
	}

	/** Čišćenje teksta bez gubitka %XX znakova u poveznicama (sanitize_text_field ih briše). */
	public static function clean( $v, $multiline = false ) {
		$v = wp_strip_all_tags( (string) $v );
		$v = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v );
		$v = $multiline ? preg_replace( "/[ \t]+/u", ' ', str_replace( "\r", '', $v ) ) : preg_replace( '/\s+/u', ' ', $v );
		return trim( $v );
	}

	public static function javno() {
		$o = get_option( 'rud_javno' );
		return array_merge( self::DEFAULT_JAVNO, is_array( $o ) ? array_map( 'boolval', $o ) : [] );
	}

	/** Šifrarnik u obliku za javno sučelje, poredan kako ga je urednik složio. */
	public static function sifrarnik() {
		$out = [];
		foreach ( self::TAX as $key => [ $tax ] ) {
			if ( 'opcina' === $key ) {
				continue;
			}
			$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false ] );
			if ( is_wp_error( $terms ) ) {
				$terms = [];
			}
			usort( $terms, fn( $a, $b ) => ( (int) get_term_meta( $a->term_id, 'rud_red', true ) <=> (int) get_term_meta( $b->term_id, 'rud_red', true ) ) ?: strcmp( $a->name, $b->name ) );
			$out[ $key ] = array_map( function ( $t ) use ( $key ) {
				$row = [ 'key' => $t->slug, 'label' => $t->name ];
				if ( 'interesi' === $key ) {
					$b = get_term_meta( $t->term_id, 'rud_boja', true );
					$k = get_term_meta( $t->term_id, 'rud_kratko', true );
					if ( $b && preg_match( '/^#[0-9a-f]{6}$/i', $b ) ) {
						$row['boja'] = $b;
					}
					if ( $k ) {
						$row['kratko'] = $k;
					}
				}
				return $row;
			}, $terms );
		}
		return $out;
	}

	public static function objava_of( $status ) {
		return [ 'publish' => 'objavljeno', 'draft' => 'nacrt', 'pending' => 'nacrt', 'arhivirano' => 'arhivirano', 'future' => 'nacrt', 'private' => 'nacrt' ][ $status ] ?? 'nacrt';
	}

	/** Preciznosti geokodiranja koje su preširoke za oznaku na karti (cijelo mjesto, kvart, bez rezultata). */
	const PIN_COARSE = [ 'locality', 'neighbourhood', 'suburb', 'hamlet', 'city_district', 'city', 'town', 'village', 'county', 'state', 'postcode', 'no-result' ];

	public static function pin_ok( $precision ) {
		return ! in_array( (string) $precision, self::PIN_COARSE, true );
	}

	/* ---------------------------------------------------------------- provjera podataka */

	/** Područje osnovne karte (isto kao maxBounds u administraciji i na javnoj karti). */
	const LAT_RANGE = [ 44.0, 46.1 ];
	const LNG_RANGE = [ 13.0, 16.6 ];
	const OPIS_MAX = 600;
	const INTERESA_MAX = 3;

	public static function fold( $s ) {
		$s = strtr( (string) $s, [ 'đ' => 'd', 'Đ' => 'D' ] );
		return strtolower( trim( preg_replace( '/\s+/u', ' ', remove_accents( $s ) ) ) );
	}

	/** "NEMA", "NEMA OSTAVITI PRAZNO", "-", "/", "n/a" i slično nisu podatak. */
	public static function is_placeholder( $v ) {
		return (bool) preg_match( '/^(nema( ostaviti prazno)?|ostaviti prazno|n\/?a|nepoznato|-+|\/+|\.+)$/', self::fold( $v ) );
	}

	/** OIB: 11 znamenki i kontrolna znamenka po ISO 7064 (MOD 11,10). */
	public static function oib_ok( $oib ) {
		if ( ! preg_match( '/^\d{11}$/', (string) $oib ) ) {
			return false;
		}
		$a = 10;
		for ( $i = 0; $i < 10; $i++ ) {
			$a = ( (int) $oib[ $i ] + $a ) % 10;
			$a = ( 0 === $a ? 10 : $a ) * 2 % 11;
		}
		return ( ( 11 - $a ) % 10 ) === (int) $oib[10];
	}

	/** Poveznica smije biti http(s) ili bez sheme (www.primjer.hr); javascript:, data: i slično ne. */
	public static function url_bad( $u ) {
		if ( ! preg_match( '/^\s*([a-z][a-z0-9+.\-]*):(\/\/)?/i', $u, $m ) ) {
			return false;
		}
		$scheme = strtolower( $m[1] );
		if ( in_array( $scheme, [ 'http', 'https' ], true ) ) {
			return false;
		}
		return ! empty( $m[2] ) || in_array( $scheme, [ 'javascript', 'data', 'vbscript', 'file', 'blob', 'about', 'mailto', 'tel', 'ftp', 'ws', 'wss' ], true );
	}

	/** Naziv grada ili općine iz šifrarnika (bez obzira na velika slova i dijakritike), inače null. */
	public static function opcina_match( $name ) {
		static $map = null;
		if ( null === $map || did_action( 'created_rud_opcina' ) || did_action( 'edited_rud_opcina' ) ) {
			$map = [];
			$terms = get_terms( [ 'taxonomy' => 'rud_opcina', 'hide_empty' => false ] );
			$bare = [];
			foreach ( is_wp_error( $terms ) ? [] : $terms as $t ) {
				$k = trim( preg_replace( '/[^a-z0-9]+/', ' ', self::fold( $t->name ) ) );
				$map[ $k ] = $t->name;
				// "Rijeka" za "Grad Rijeka", "Kostrena" za "Općina Kostrena" (samo kad je jednoznačno)
				$b = preg_replace( '/^(grad|opcina) /', '', $k );
				if ( $b !== $k ) {
					$bare[ $b ][] = $t->name;
				}
			}
			foreach ( $bare as $b => $names ) {
				if ( 1 === count( $names ) && ! isset( $map[ $b ] ) ) {
					$map[ $b ] = $names[0];
				}
			}
		}
		return $map[ trim( preg_replace( '/[^a-z0-9]+/', ' ', self::fold( $name ) ) ) ] ?? null;
	}

	/**
	 * Jedna provjera za sve ulaze (obrazac, uvoz tablice/CSV/JSON, WP-CLI, čišćenje).
	 * Provjerava samo ključeve koji postoje u zapisu (oblik uvoza: name, email, lat, dobMin, interesi...).
	 * @return array [ 'rec' => očišćeni zapis, 'warn' => [poruka], 'drop' => [polja koja su odbačena] ]
	 */
	public static function validate( array $rec ) {
		$warn = $drop = [];
		$out = $rec;
		$bad = function ( $f, $label, $why ) use ( &$warn, &$drop, &$out ) {
			$warn[] = $label . ': ' . $why;
			$drop[] = $f;
			$out[ $f ] = null;
		};
		$text = function ( $f, $label, $multi = false ) use ( &$out, $rec, $bad ) {
			if ( ! array_key_exists( $f, $rec ) ) {
				return null;
			}
			$v = $rec[ $f ];
			if ( null === $v ) {
				return $out[ $f ] = null;
			}
			if ( ! is_scalar( $v ) ) {
				$bad( $f, $label, 'neispravan oblik podatka, pa nije spremljeno.' );
				return null;
			}
			$c = self::clean( $v, $multi );
			if ( '' === $c ) {
				return $out[ $f ] = null;
			}
			if ( self::is_placeholder( $c ) ) {
				$bad( $f, $label, '"' . $c . '" nije podatak, pa je ostavljeno prazno.' );
				return null;
			}
			return $out[ $f ] = $c;
		};

		if ( array_key_exists( 'name', $rec ) ) {
			$n = is_scalar( $rec['name'] ) ? mb_substr( self::clean( $rec['name'] ), 0, 200 ) : '';
			$out['name'] = $n;
		}
		foreach ( [ 'address' => 'Adresa', 'phone' => 'Telefon' ] as $f => $l ) {
			$text( $f, $l, 'phone' === $f );
		}
		if ( null !== ( $v = $text( 'email', 'E-pošta' ) ) ) {
			// Više adresa (razmak, zarez ili točka-zarez) se čuva kao "a, b"; javna stranica ih prikazuje zasebno.
			$ok = [];
			$wrong = [];
			foreach ( preg_split( '/[\s,;]+/', $v, -1, PREG_SPLIT_NO_EMPTY ) as $part ) {
				$e = trim( $part, " \t\n\r\0\x0B.,;<>\"'" ); // zalutala točka ili zarez na kraju je tipfeler
				if ( strlen( $e ) <= 254 && is_email( $e ) ) {
					$ok[] = $e;
				} else {
					$wrong[] = $part;
				}
			}
			if ( ! $ok || ( $wrong && count( $wrong ) > count( $ok ) ) ) {
				$bad( 'email', 'E-pošta', '"' . mb_substr( $v, 0, 80 ) . '" nije ispravna adresa, pa nije spremljena.' );
			} else {
				$out['email'] = implode( ', ', array_unique( $ok ) );
				if ( $wrong ) { // samo upozorenje: ispravne adrese ostaju spremljene
					$warn[] = 'E-pošta: ' . ( 'Dio "' . mb_substr( implode( ' ', $wrong ), 0, 60 ) . '" nije adresa i izostavljen je; spremljeno: ' . $out['email'] . '.' );
				}
			}
		}
		if ( null !== ( $v = $text( 'website', 'Web stranica' ) ) && ( self::url_bad( $v ) || mb_strlen( $v ) > 300 ) ) {
			$bad( 'website', 'Web stranica', '"' . mb_substr( $v, 0, 60 ) . '" nije web adresa (http ili https), pa nije spremljena.' );
		}
		if ( null !== ( $v = $text( 'social', 'Društvene mreže', true ) ) ) {
			$keep = [];
			foreach ( preg_split( '/\n/', $v ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				if ( self::url_bad( $line ) || self::is_placeholder( $line ) ) {
					$warn[] = 'Društvene mreže: redak "' . mb_substr( $line, 0, 60 ) . '" nije web adresa (http ili https), pa nije spremljen.';
					continue;
				}
				$keep[] = $line;
			}
			if ( count( $keep ) < count( array_filter( array_map( 'trim', explode( "\n", $v ) ) ) ) && ! $keep ) {
				$drop[] = 'social';
			}
			$out['social'] = $keep ? implode( "\n", $keep ) : null;
		}
		if ( array_key_exists( 'oib', $rec ) ) {
			$raw = is_scalar( $rec['oib'] ) ? trim( (string) $rec['oib'] ) : '';
			$d = preg_replace( '/\D/', '', $raw );
			if ( '' === $d ) {
				$out['oib'] = null;
				if ( '' !== $raw && ! self::is_placeholder( $raw ) ) {
					$bad( 'oib', 'OIB', 'mora imati 11 znamenki, pa nije spremljen.' );
				}
			} elseif ( ! self::oib_ok( $d ) ) {
				$bad( 'oib', 'OIB', strlen( $d ) !== 11 ? 'mora imati 11 znamenki, pa nije spremljen.' : 'kontrolna znamenka ne odgovara (provjerite tipfeler), pa nije spremljen.' );
			} else {
				$out['oib'] = $d;
			}
		}
		if ( null !== ( $v = $text( 'opis', 'Opis', true ) ) && mb_strlen( $v ) > self::OPIS_MAX ) {
			$out['opis'] = rtrim( mb_substr( $v, 0, self::OPIS_MAX ) );
			$warn[] = 'Opis: ima ' . mb_strlen( $v ) . ' znakova, skraćen je na ' . self::OPIS_MAX . '.';
		}
		if ( array_key_exists( 'lat', $rec ) || array_key_exists( 'lng', $rec ) ) {
			$num = fn( $v ) => is_scalar( $v ) && is_numeric( $x = str_replace( ',', '.', trim( (string) $v ) ) ) ? (float) $x : null;
			$lat = $num( $rec['lat'] ?? null );
			$lng = $num( $rec['lng'] ?? null );
			$had = ( '' !== trim( (string) ( is_scalar( $rec['lat'] ?? null ) ? $rec['lat'] : '' ) ) ) || ( '' !== trim( (string) ( is_scalar( $rec['lng'] ?? null ) ? $rec['lng'] : '' ) ) );
			if ( null === $lat || null === $lng || $lat < self::LAT_RANGE[0] || $lat > self::LAT_RANGE[1] || $lng < self::LNG_RANGE[0] || $lng > self::LNG_RANGE[1] ) {
				if ( $had ) {
					$warn[] = 'Koordinate: moraju biti brojevi na području karte (širina 44 do 46,1, dužina 13 do 16,6), pa nisu spremljene.';
					$drop[] = 'lat';
					$drop[] = 'lng';
				}
				$out['lat'] = $out['lng'] = null;
			} else {
				$out['lat'] = round( $lat, 7 );
				$out['lng'] = round( $lng, 7 );
			}
		}
		if ( array_key_exists( 'dobMin', $rec ) || array_key_exists( 'dobMax', $rec ) ) {
			$age = function ( $f, $l ) use ( $rec, &$warn, &$drop ) {
				$v = $rec[ $f ] ?? null;
				if ( null === $v || '' === $v ) {
					return null;
				}
				if ( is_scalar( $v ) && is_numeric( $v ) && $v >= 0 && $v <= 99 && (int) $v == $v ) {
					return (int) $v;
				}
				$warn[] = $l . ': mora biti cijeli broj od 0 do 99, pa nije spremljeno.';
				$drop[] = $f;
				return null;
			};
			$a = $age( 'dobMin', 'Dob od' );
			$b = $age( 'dobMax', 'Dob do' );
			if ( null !== $a && null !== $b && $a > $b ) {
				[ $a, $b ] = [ $b, $a ];
				$warn[] = "Dob: \"od\" je bio veći od \"do\", zamijenjeno je ($a do $b).";
			}
			$out['dobMin'] = $a;
			$out['dobMax'] = $b;
		}
		if ( array_key_exists( 'interesi', $rec ) ) {
			$i = array_values( array_filter( (array) $rec['interesi'], 'is_string' ) );
			if ( count( $i ) > self::INTERESA_MAX ) {
				$warn[] = 'Interesi: najviše ' . self::INTERESA_MAX . ', zadržana su prva ' . self::INTERESA_MAX . '.';
				$i = array_slice( $i, 0, self::INTERESA_MAX );
			}
			$out['interesi'] = $i;
		}
		foreach ( [ 'podrucja', 'aktivnosti', 'skupine' ] as $f ) {
			if ( array_key_exists( $f, $rec ) ) {
				$out[ $f ] = array_values( array_filter( (array) $rec[ $f ], 'is_string' ) );
			}
		}
		if ( array_key_exists( 'opcina', $rec ) && null !== $rec['opcina'] && '' !== $rec['opcina'] ) {
			$o = is_scalar( $rec['opcina'] ) ? self::clean( $rec['opcina'] ) : '';
			$hit = '' === $o ? null : self::opcina_match( $o );
			if ( $hit ) {
				$out['opcina'] = $hit;
			} else {
				$bad( 'opcina', 'Grad/općina', '"' . mb_substr( $o, 0, 60 ) . '" nema u šifrarniku, pa je ostavljeno prazno.' );
			}
		}
		if ( array_key_exists( 'status', $rec ) && ! in_array( $rec['status'], [ null, '', 'AKTIVAN', 'MIROVANJE', 'LIKVIDACIJA', 'BRISAN' ], true ) ) {
			$bad( 'status', 'Status', 'nepoznata vrijednost, pa nije spremljen.' );
		}
		if ( array_key_exists( 'precision', $rec ) && null !== $rec['precision'] && ( ! is_string( $rec['precision'] ) || ! preg_match( '/^[a-z_\-]{1,30}$/', $rec['precision'] ) ) ) {
			$out['precision'] = null;
		}
		if ( array_key_exists( 'slug', $rec ) ) {
			$out['slug'] = is_string( $rec['slug'] ) ? sanitize_title( $rec['slug'] ) : '';
		}
		return [ 'rec' => $out, 'warn' => $warn, 'drop' => array_values( array_unique( $drop ) ) ];
	}

	/** Kontrast bijelog teksta na zadanoj boji (WCAG 2.x), npr. #ffff00 daje 1,07. */
	public static function contrast_white( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return 0.0;
		}
		$l = 0.0;
		foreach ( [ 0.2126, 0.7152, 0.0722 ] as $i => $w ) {
			$c = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$l += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return 1.05 / ( $l + 0.05 );
	}

	/** Poruka za urednika na sljedećem učitavanju administracije (može ih biti više). */
	public static function notice( $msg, $type = 'warning' ) {
		$k = 'rud_notice_' . get_current_user_id();
		$cur = get_transient( $k );
		$cur = is_array( $cur ) ? $cur : ( $cur ? [ [ (string) $cur, 'warning' ] ] : [] );
		$cur[] = [ (string) $msg, $type ];
		set_transient( $k, $cur, 120 );
	}

	/** Zapis u obliku koji čita javno sučelje. $public = filtriraj prema postavkama javnih polja. */
	public static function record( WP_Post $p, bool $public = true ) {
		$m = fn( $k ) => ( '' === ( $v = get_post_meta( $p->ID, 'rud_' . $k, true ) ) ) ? null : $v;
		$num = fn( $k ) => is_numeric( $v = get_post_meta( $p->ID, 'rud_' . $k, true ) ) ? (float) $v : null;
		$int = fn( $k ) => is_numeric( $v = get_post_meta( $p->ID, 'rud_' . $k, true ) ) ? (int) $v : null;
		$slugs = function ( $tax ) use ( $p ) {
			$t = get_the_terms( $p->ID, $tax );
			if ( ! $t || is_wp_error( $t ) ) {
				return [];
			}
			$order = get_post_meta( $p->ID, 'rud_red_' . $tax, true );
			$s = wp_list_pluck( $t, 'slug' );
			if ( is_array( $order ) ) {
				usort( $s, fn( $a, $b ) => ( array_search( $a, $order, true ) === false ? 99 : array_search( $a, $order, true ) ) <=> ( array_search( $b, $order, true ) === false ? 99 : array_search( $b, $order, true ) ) );
			}
			return array_values( $s );
		};
		$op = get_the_terms( $p->ID, 'rud_opcina' );
		$logo = (int) get_post_meta( $p->ID, 'rud_logo', true );
		$nasl = (int) get_post_thumbnail_id( $p->ID );
		$r = [
			'id' => $p->ID, 'slug' => $p->post_name, 'name' => $p->post_title,
			'opcina' => ( $op && ! is_wp_error( $op ) ) ? $op[0]->name : null,
			'email' => $m( 'email' ), 'phone' => $m( 'phone' ), 'website' => $m( 'website' ), 'social' => $m( 'social' ),
			'address' => $m( 'address' ), 'oib' => $m( 'oib' ), 'status' => $m( 'status' ),
			'lat' => $num( 'lat' ), 'lng' => $num( 'lng' ), 'precision' => $m( 'precision' ),
			'dobMin' => $int( 'dob_min' ), 'dobMax' => $int( 'dob_max' ),
			'opis' => $m( 'opis' ),
			'logo' => $logo ? ( wp_get_attachment_image_url( $logo, 'medium' ) ?: null ) : null,
			'naslovna' => $nasl ? ( wp_get_attachment_image_url( $nasl, 'large' ) ?: null ) : null,
			'logoAlt' => $logo ? ( $m( 'logo_alt' ) ?? ( get_post_meta( $logo, '_wp_attachment_image_alt', true ) ?: null ) ) : null,
			'naslovnaAlt' => $nasl ? ( $m( 'naslovna_alt' ) ?? ( get_post_meta( $nasl, '_wp_attachment_image_alt', true ) ?: null ) ) : null,
			'objava' => self::objava_of( $p->post_status ),
			'azurirano' => get_post_modified_time( 'Y-m-d', false, $p ),
			'podrucja' => $slugs( 'rud_podrucje' ), 'aktivnosti' => $slugs( 'rud_aktivnost' ), 'skupine' => $slugs( 'rud_skupina' ),
			'dobne' => $slugs( 'rud_dobna' ), 'interesi' => $slugs( 'rud_interes' ),
		];
		if ( $public ) {
			// §4: bez dovoljno precizne lokacije nema oznake na karti (udruga ostaje u popisu i na profilu)
			if ( ! self::pin_ok( $r['precision'] ) ) {
				$r['lat'] = $r['lng'] = null;
			}
			$j = self::javno();
			$hide = [ 'adresa' => [ 'address' ], 'oib' => [ 'oib' ], 'telefon' => [ 'phone' ], 'email' => [ 'email' ], 'web' => [ 'website' ], 'mreze' => [ 'social' ], 'karta' => [ 'lat', 'lng', 'precision' ] ];
			foreach ( $hide as $flag => $keys ) {
				if ( empty( $j[ $flag ] ) ) {
					foreach ( $keys as $k ) {
						$r[ $k ] = null;
					}
				}
			}
			unset( $r['status'] );
		}
		return $r;
	}

	/** Dobne skupine iz raspona godina, da se nikad ne razilaze. */
	public static function dobne_for( $lo, $hi, array $skupine = [] ) {
		if ( ! is_numeric( $lo ) || ! is_numeric( $hi ) ) {
			$r = [];
			if ( in_array( 'djeca', $skupine, true ) ) {
				$r[] = [ 0, 14 ];
			}
			if ( in_array( 'mladi', $skupine, true ) ) {
				$r[] = [ 15, 30 ];
			}
			if ( ! $r ) {
				return [];
			}
			$lo = min( array_column( $r, 0 ) );
			$hi = max( array_column( $r, 1 ) );
		}
		$out = [];
		foreach ( self::DOBNE as $k => [ $a, $b ] ) {
			if ( ! ( $lo > $b || $hi < $a ) ) {
				$out[] = $k;
			}
		}
		return $out;
	}

	public static function derive_on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$sk = wp_get_object_terms( $post_id, 'rud_skupina', [ 'fields' => 'slugs' ] );
		$d = self::dobne_for( get_post_meta( $post_id, 'rud_dob_min', true ), get_post_meta( $post_id, 'rud_dob_max', true ), is_array( $sk ) ? $sk : [] );
		wp_set_object_terms( $post_id, $d, 'rud_dobna', false );
		RUD_REST::bust();
	}
}
RUD_Model::init();
