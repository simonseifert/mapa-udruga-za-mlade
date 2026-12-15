<?php
/**
 * Uvoz udruga iz tablice Grada (.xlsx ili .csv) ili iz JSON-a (izvoz registra / probna migracija).
 *
 * Uvijek u dva koraka: prvo PREGLED (što bi se dodalo ili promijenilo), pa tek onda PRIMJENA.
 * Uparivanje: prvo po OIB-u, zatim po nazivu (bez velikih slova, dijakritika i interpunkcije).
 * Ponovni uvoz iste tablice ne mijenja ništa.
 * Slobodni tekst iz tablice (područje, aktivnost, skupina) mapira se na šifrarnik istim pravilima
 * kao u probnoj migraciji (prototype/tools/build_data.py), a izvorni tekst se čuva uz udrugu.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Import {

	const PODRUCJA = [
		'sport' => [ 'sport' ], 'kultura' => [ 'kultur(a|e)? i umjet', '^kultura$', 'umjetnost' ], 'obrazovanje' => [ 'obrazov', 'odgoj' ],
		'znanost' => [ 'znanost', 'istra[žz]', 'i stra[žz]' ], 'tehnika' => [ 'tehni', 'informat' ], 'socijala' => [ 'socijal', 'humanit' ],
		'zdravlje' => [ 'zdravlj' ], 'prava' => [ 'ljudska prava' ], 'demokracija' => [ 'demokrat' ], 'medjunarodno' => [ 'me[đd]unarod' ],
		'okolis' => [ 'okoli', 'prirod', 'odr[žz]iv' ], 'gospodarstvo' => [ 'gospodar' ], 'hobi' => [ 'hobi', 'slobodno vrijeme' ],
		'ostalo' => [ 'duhovn', 'za[šs]tita i spa[šs]', 'ostala podru', 'stru[čc]ni rad' ],
	];
	const AKTIVNOSTI = [
		'edukacija' => [ 'informir', 'eduk', 'radionic', 'te[čc]aj', 'seminar', 'coaching', 'konzultac', 'jezik', 'obrazov', 'odgoj', 'znanstven', 'kongres', 'skupov', 'ljetne [šs]kole', 'poduk' ],
		'slobodno' => [ 'slobodnog vremena', 'dru[žz]enj', 'rekreac', 'rad s djecom i mladima', 'duhovn' ],
		'natjecanja' => [ 'sport', 'natjecanj', 'turnir', 'susret' ],
		'kultura' => [ 'kultur', 'umjetni', 'glazb', 'scensk', 'festival', 'ples', 'predstav', 'likovn', 'ba[šs]tin', 'zbor', 'pjevanj', 'nastup', 'karneval', 'izlo[žz]b', 'priredb' ],
		'volontiranje' => [ 'volont', 'aktiviz', 'humanitar', 'praks' ], 'mobilnost' => [ 'me[đd]unarod', 'mobilnost' ],
		'podrska' => [ 'savjet', 'psih', 'podr[šs]k', 'pomo[ćc]', 'terapij', 'zdravstven', 'javnozdrav', 'rana intervencija' ],
		'prevencija' => [ 'prevenc', 'preventiv' ], 'inkluzija' => [ 'manje mogu', 'invalid', 'rehabilit', 'socijaln' ],
	];
	const SKUPINE = [
		'djeca' => [ '^djeca$', 'djeca i mladi$', '^djeca i mladi$' ], 'mladi' => [ 'mladi' ],
		'teskoce' => [ 'posebnim potrebama', 'govorno', 'nagluh', 'invalid' ], 'rizik' => [ 'rizi[čc]n', 'manje mogu' ],
		'odrasli' => [ 'obitelj', 'roditelj', 'volonter', 'stru[čc]njac', 'odrasl' ],
	];
	const INTERESI = [
		'sport' => [ 'sport', 'boćar', 'bo[ćc]', 'nogomet', 'košark', 'rukomet', 'odbojk', 'atlet', 'plivan', 'vesla', 'jedri', 'tenis', 'karate', 'judo', 'taekwon', 'gimnast', 'biciklis', 'ronil', 'skija', 'kuglan', 'streljaš', 'šah' ],
		'glazba' => [ 'glazb', 'zbor', 'puhač', 'orkest', 'tambur', 'band', 'limen', 'rock', 'jazz', 'muzi', 'pjev' ],
		'ples' => [ 'ples', 'folklor', 'kud ', 'kulturno.umjetni' ], 'scena' => [ 'kazali', 'teatar', 'glum', 'film', 'scensk', 'dram' ],
		'dizajn' => [ 'likov', 'foto', 'dizajn', '\bart\b', 'umjetni' ],
		'tech' => [ 'tehni', 'informat', 'robot', 'znanost', 'istraž', 'astronom', 'radio.?klub', 'modelar' ],
		'priroda' => [ 'planin', 'prirod', 'okoli', 'ekolo', 'izvidn', 'odred', 'speleo', 'alpin', 'životinj' ],
		'putovanja' => [ 'me[đd]unarod', 'mobilnost', 'erasmus', 'aiesec', 'esn', 'razmjen' ],
		'pomaganje' => [ 'volont', 'humanit', 'socijal', 'crven', 'pomo[ćc]', 'podr[šs]k', 'invalid', 'gluh', 'slijep', 'down' ],
		'aktivizam' => [ 'ljudska prava', 'aktiviz', 'ravnoprav', 'lgbt', '\bmir', 'gra[đd]ansk', 'prava' ],
		'karijera' => [ 'gospodar', 'poduzet', 'karijer', 'student', 'praks' ], 'zdravlje' => [ 'zdravlj', 'psih', 'prevenc', 'savjet' ],
	];
	const PRIORITET = [ 'sport', 'tehnika', 'kultura', 'okolis', 'zdravlje', 'znanost', 'socijala', 'prava', 'obrazovanje', 'hobi', 'medjunarodno', 'gospodarstvo', 'demokracija', 'ostalo' ];
	const OPCINA_FIX = [ 'Grad RIjeka' => 'Grad Rijeka', 'Dramalj, Grad Crikvenica' => 'Grad Crikvenica', 'Općina Crikvenica' => 'Grad Crikvenica', 'Vinodolska općina' => 'Općina Vinodolska' ];

	/** Stupci tablice Grada, prepoznaju se po nazivu, ne po redoslijedu. */
	const HEADERS = [
		'name' => [ 'naziv' ], 'opcina' => [ 'sjediste', 'grad', 'opcina' ], 'email' => [ 'e-mail', 'e- mail', 'email', 'e-posta' ],
		'phone' => [ 'telefon', 'mobitel' ], 'website' => [ 'web' ], 'social' => [ 'drustvene', 'mreze' ],
		'podrucje' => [ 'podrucje' ], 'dob' => [ 'po godina', 'dob', 'godine' ], 'skupina' => [ 'ciljana skupina' ],
		'aktivnost' => [ 'vrsta aktivnosti', 'aktivnost' ], 'oib' => [ 'oib' ], 'address' => [ 'adresa' ],
	];

	public static function fold( $s ) {
		return RUD_Model::fold( $s );
	}

	public static function name_key( $s ) {
		return trim( preg_replace( '/[^a-z0-9]+/', ' ', self::fold( $s ) ) );
	}

	private static function match_all( $raw, $table ) {
		$t = mb_strtolower( trim( (string) $raw ) );
		$out = [];
		foreach ( $table as $k => $res ) {
			foreach ( $res as $r ) {
				if ( preg_match( '/' . $r . '/u', $t ) ) {
					$out[] = $k;
					break;
				}
			}
		}
		return $out;
	}

	private static function split_list( $s ) {
		$s = trim( (string) $s );
		if ( '' === $s || RUD_Model::is_placeholder( $s ) ) {
			return [];
		}
		return array_values( array_filter( array_map( 'trim', preg_split( '/[,;\n]+/u', $s ) ), 'strlen' ) );
	}

	private static function clean( $v ) {
		$v = trim( preg_replace( '/[ \t]+/u', ' ', str_replace( "\r", '', (string) $v ) ) );
		return ( '' === $v || RUD_Model::is_placeholder( $v ) ) ? null : $v;
	}

	/** Jedan redak tablice Grada u zapis registra. */
	public static function from_sheet_row( array $row ) {
		$name = self::clean( preg_replace( '/\s+/u', ' ', (string) ( $row['name'] ?? '' ) ) );
		if ( ! $name ) {
			return null;
		}
		$raw = [ 'podrucje' => self::split_list( $row['podrucje'] ?? '' ), 'aktivnost' => self::split_list( $row['aktivnost'] ?? '' ), 'skupina' => self::split_list( $row['skupina'] ?? '' ) ];
		$rec = [
			'name' => $name, 'opcina' => self::clean( $row['opcina'] ?? '' ), 'email' => self::clean( $row['email'] ?? '' ),
			'phone' => self::clean( $row['phone'] ?? '' ), 'website' => self::clean( $row['website'] ?? '' ),
			'social' => self::clean( $row['social'] ?? '' ), 'oib' => self::clean( preg_replace( '/\D/', '', (string) ( $row['oib'] ?? '' ) ) ),
			'address' => self::clean( $row['address'] ?? '' ), 'izvorno' => $raw,
		];
		if ( $rec['opcina'] ) {
			$rec['opcina'] = self::OPCINA_FIX[ $rec['opcina'] ] ?? $rec['opcina'];
		}
		foreach ( [ 'podrucje' => [ 'podrucja', self::PODRUCJA ], 'aktivnost' => [ 'aktivnosti', self::AKTIVNOSTI ], 'skupina' => [ 'skupine', self::SKUPINE ] ] as $f => [ $out, $table ] ) {
			$keys = [];
			foreach ( $raw[ $f ] as $r ) {
				$ks = ( 'skupina' === $f && 'djeca i mladi' === mb_strtolower( trim( $r ) ) ) ? [ 'djeca', 'mladi' ] : self::match_all( $r, $table );
				foreach ( $ks as $k ) {
					if ( ! in_array( $k, $keys, true ) ) {
						$keys[] = $k;
					}
				}
			}
			$rec[ $out ] = $keys;
		}
		// glavno područje: ono iz naziva, zatim specifičnije ispred općenitih
		$nm = mb_strtolower( $name );
		usort( $rec['podrucja'], function ( $a, $b ) use ( $nm ) {
			$in = fn( $k ) => (bool) self::match_all( $nm, [ $k => self::PODRUCJA[ $k ] ] );
			return [ ! $in( $a ), array_search( $a, self::PRIORITET, true ) ] <=> [ ! $in( $b ), array_search( $b, self::PRIORITET, true ) ];
		} );
		if ( preg_match_all( '/\d+/', (string) ( $row['dob'] ?? '' ), $m ) && count( $m[0] ) >= 2 ) {
			$rec['dobMin'] = (int) $m[0][0];
			$rec['dobMax'] = (int) $m[0][1];
		} else {
			$rec['dobMin'] = $rec['dobMax'] = null;
		}
		$hay = mb_strtolower( implode( ' ', array_merge( [ $name ], $raw['aktivnost'], array_slice( $raw['podrucje'], 0, 1 ) ) ) );
		$by_name = self::match_all( $nm, self::INTERESI );
		$rest = array_diff( self::match_all( $hay, self::INTERESI ), $by_name );
		$rec['interesi'] = array_slice( array_values( array_merge( $by_name, $rest ) ), 0, 3 );
		return $rec;
	}

	const MAX_ROWS = 5000;
	const MAX_UNZIPPED = 30 * MB_IN_BYTES;

	/** Pročitaj datoteku u listu zapisa. */
	public static function read_file( $path, $ext ) {
		$ext = strtolower( $ext );
		if ( 'json' === $ext ) {
			$d = json_decode( (string) file_get_contents( $path ), true );
			$items = $d['items'] ?? ( is_array( $d ) && isset( $d[0] ) ? $d : null );
			if ( ! is_array( $items ) ) {
				throw new Exception( 'JSON nema popis udruga (items).' );
			}
			if ( count( $items ) > self::MAX_ROWS ) {
				throw new Exception( 'Datoteka ima više od ' . self::MAX_ROWS . ' zapisa. Podijeli je na manje dijelove.' );
			}
			return array_values( array_filter( $items, 'is_array' ) );
		}
		if ( 'csv' === $ext ) {
			$rows = self::read_csv( $path );
		} elseif ( 'xlsx' === $ext ) {
			$rows = self::read_xlsx( $path );
		} elseif ( 'xls' === $ext ) {
			throw new Exception( 'Stari .xls format nije podržan. U Excelu odaberite Spremi kao > Excel radna knjiga (.xlsx) ili CSV.' );
		} else {
			throw new Exception( 'Podržane su datoteke .xlsx, .csv i .json.' );
		}
		return self::rows_to_records( $rows );
	}

	private static function rows_to_records( array $rows ) {
		// zaglavlje = prvi redak koji ima stupac s nazivom
		$hi = null;
		foreach ( array_slice( $rows, 0, 10, true ) as $i => $r ) {
			foreach ( $r as $c ) {
				if ( str_contains( self::fold( $c ), 'naziv' ) ) {
					$hi = $i;
					break 2;
				}
			}
		}
		if ( null === $hi ) {
			throw new Exception( 'U tablici nije pronađen stupac s nazivom udruge.' );
		}
		$map = [];
		foreach ( $rows[ $hi ] as $col => $h ) {
			$fh = self::fold( $h );
			if ( '' === $fh ) {
				continue;
			}
			// "ciljana skupina (po godina)" je dob, ne skupina: provjeri dob prije skupine
			foreach ( [ 'dob', 'name', 'oib', 'address', 'opcina', 'email', 'phone', 'website', 'social', 'podrucje', 'aktivnost', 'skupina' ] as $f ) {
				foreach ( self::HEADERS[ $f ] as $needle ) {
					if ( str_contains( $fh, $needle ) && ! in_array( $f, $map, true ) ) {
						$map[ $col ] = $f;
						continue 3;
					}
				}
			}
		}
		$out = [];
		foreach ( array_slice( $rows, $hi + 1 ) as $r ) {
			$row = [];
			foreach ( $map as $col => $f ) {
				$row[ $f ] = $r[ $col ] ?? '';
			}
			$rec = self::from_sheet_row( $row );
			if ( $rec ) {
				$out[] = $rec;
			}
		}
		return $out;
	}

	private static function read_csv( $path ) {
		$s = (string) file_get_contents( $path );
		$s = preg_replace( '/^\xEF\xBB\xBF/', '', $s );
		if ( ! mb_check_encoding( $s, 'UTF-8' ) ) {
			$s = mb_convert_encoding( $s, 'UTF-8', 'Windows-1250' );
		}
		$first = strtok( $s, "\n" );
		$delim = substr_count( $first, ';' ) > substr_count( $first, ',' ) ? ';' : ',';
		$fh = fopen( 'php://temp', 'r+' );
		fwrite( $fh, $s );
		rewind( $fh );
		$rows = [];
		while ( ( $r = fgetcsv( $fh, 0, $delim, '"', '' ) ) !== false ) {
			$rows[] = $r;
			if ( count( $rows ) > self::MAX_ROWS + 10 ) {
				throw new Exception( 'Tablica ima više od ' . self::MAX_ROWS . ' redaka. Podijeli je na manje dijelove.' );
			}
		}
		fclose( $fh );
		return $rows;
	}

	/** Minimalni čitač .xlsx (prvi list), bez vanjskih biblioteka. */
	private static function read_xlsx( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new Exception( 'Poslužitelju nedostaje PHP proširenje zip. Spremite tablicu kao CSV.' );
		}
		$z = new ZipArchive();
		if ( true !== $z->open( $path ) ) {
			throw new Exception( 'Datoteka nije ispravan .xlsx.' );
		}
		// zaštita od "zip bombe": zbroj raspakirane veličine potrebnih datoteka je ograničen prije raspakiranja
		$total = 0;
		$xml = function ( $n ) use ( $z, &$total ) {
			$st = $z->statName( $n );
			if ( false === $st ) {
				return null;
			}
			$total += (int) $st['size'];
			if ( $total > self::MAX_UNZIPPED ) {
				throw new Exception( 'Datoteka je nakon raspakiranja prevelika (preko ' . (int) ( self::MAX_UNZIPPED / MB_IN_BYTES ) . ' MB). Spremite tablicu kao CSV ili je skratite.' );
			}
			$c = $z->getFromName( $n );
			return false === $c ? null : simplexml_load_string( $c, 'SimpleXMLElement', LIBXML_NONET );
		};
		$shared = [];
		if ( $ss = $xml( 'xl/sharedStrings.xml' ) ) {
			foreach ( $ss->si as $si ) {
				$t = '';
				if ( isset( $si->t ) ) {
					$t = (string) $si->t;
				}
				foreach ( $si->r as $run ) {
					$t .= (string) $run->t;
				}
				$shared[] = $t;
			}
		}
		// prvi list prema workbook.xml i vezama
		$sheet = 'xl/worksheets/sheet1.xml';
		$wb = $xml( 'xl/workbook.xml' );
		$rels = $xml( 'xl/_rels/workbook.xml.rels' );
		if ( $wb && $rels ) {
			$first = $wb->sheets->sheet[0] ?? null;
			if ( $first ) {
				$rid = (string) $first->attributes( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' )['id'];
				foreach ( $rels->Relationship as $rel ) {
					if ( (string) $rel['Id'] === $rid ) {
						$sheet = 'xl/' . ltrim( preg_replace( '#^/?xl/#', '', (string) $rel['Target'] ), '/' );
					}
				}
			}
		}
		$ws = $xml( $sheet );
		$z->close();
		if ( ! $ws ) {
			throw new Exception( 'U .xlsx datoteci nije pronađen list s podacima.' );
		}
		$rows = [];
		foreach ( $ws->sheetData->row as $row ) {
			$r = [];
			foreach ( $row->c as $c ) {
				$ref = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $c['r'] ) );
				if ( '' === $ref || strlen( $ref ) > 3 ) {
					continue;
				}
				$col = 0;
				foreach ( str_split( $ref ) as $ch ) {
					$col = $col * 26 + ( ord( $ch ) - 64 );
				}
				if ( $col > 200 ) {
					continue;
				}
				$type = (string) $c['t'];
				if ( 's' === $type ) {
					$v = $shared[ (int) $c->v ] ?? '';
				} elseif ( 'inlineStr' === $type ) {
					$v = (string) $c->is->t;
				} else {
					$v = (string) $c->v;
				}
				$r[ $col - 1 ] = $v;
			}
			if ( $r ) {
				$max = max( array_keys( $r ) );
				$rows[] = array_replace( array_fill( 0, $max + 1, '' ), $r );
				if ( count( $rows ) > self::MAX_ROWS + 10 ) {
					throw new Exception( 'Tablica ima više od ' . self::MAX_ROWS . ' redaka. Podijeli je na manje dijelove.' );
				}
			}
		}
		return $rows;
	}

	/* ---------------------------------------------------------------- pregled i primjena */

	const COMPARE = [ 'name', 'opcina', 'email', 'phone', 'website', 'social', 'oib', 'address', 'dobMin', 'dobMax', 'podrucja', 'aktivnosti', 'skupine', 'interesi', 'lat', 'lng', 'opis' ];

	/**
	 * @param array $records zapisi iz read_file
	 * @param array $opt     ['source' => 'sheet'|'json', 'clear_empty' => bool]
	 * @return array plan: [ ['action'=>'new'|'update'|'same'|'skip', 'post_id'=>?, 'name'=>, 'changes'=>[polje=>[staro,novo]], 'rec'=>] ]
	 */
	public static function plan( array $records, array $opt = [] ) {
		$by_oib = $by_name = [];
		$ids = get_posts( [ 'post_type' => RUD_Model::CPT, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
		update_meta_cache( 'post', $ids );
		foreach ( $ids as $id ) {
			$o = get_post_meta( $id, 'rud_oib', true );
			if ( $o ) {
				$by_oib[ $o ] = $id;
			}
			$by_name[ self::name_key( get_post_field( 'post_title', $id, 'raw' ) ) ] = $id;
		}
		$plan = [];
		$seen = [];
		foreach ( $records as $rec ) {
			if ( ! is_array( $rec ) ) {
				continue;
			}
			$v = RUD_Model::validate( $rec );
			$rec = $v['rec'];
			$warn = $v['warn'];
			$drop = $v['drop'];
			$name = trim( (string) ( $rec['name'] ?? '' ) );
			if ( '' === $name ) {
				continue;
			}
			$id = ( ! empty( $rec['oib'] ) && isset( $by_oib[ $rec['oib'] ] ) ) ? $by_oib[ $rec['oib'] ] : ( $by_name[ self::name_key( $name ) ] ?? null );
			$key = $id ?: 'n:' . self::name_key( $name );
			if ( isset( $seen[ $key ] ) ) {
				$plan[] = [ 'action' => 'skip', 'post_id' => $id, 'name' => $name, 'changes' => [], 'note' => 'dvaput u datoteci', 'rec' => $rec, 'warnings' => $warn ];
				continue;
			}
			$seen[ $key ] = true;
			if ( ! $id ) {
				$plan[] = [ 'action' => 'new', 'post_id' => null, 'name' => $name, 'changes' => [], 'rec' => $rec, 'warnings' => $warn ];
				continue;
			}
			$cur = RUD_Model::record( get_post( $id ), false );
			$changes = [];
			foreach ( self::COMPARE as $f ) {
				if ( ! array_key_exists( $f, $rec ) || in_array( $f, $drop, true ) ) {
					continue; // odbačena vrijednost ne briše postojeći podatak
				}
				$new = $rec[ $f ];
				$old = $cur[ $f ] ?? null;
				if ( in_array( $f, [ 'lat', 'lng' ], true ) && get_post_meta( $id, 'rud_pin_rucno', true ) ) {
					continue; // ručno postavljena oznaka se ne prepisuje
				}
				if ( ( null === $new || '' === $new || [] === $new ) && empty( $opt['clear_empty'] ) ) {
					continue; // prazna ćelija ne briše postojeći podatak
				}
				$norm = fn( $v ) => is_array( $v ) ? implode( ',', $v ) : ( is_float( $v ) || is_int( $v ) ? (string) round( (float) $v, 6 ) : trim( preg_replace( '/\s+/u', ' ', (string) $v ) ) );
				if ( $norm( $new ) !== $norm( $old ) ) {
					$changes[ $f ] = [ $old, $new ];
				}
			}
			$plan[] = [ 'action' => $changes ? 'update' : 'same', 'post_id' => $id, 'name' => $name, 'changes' => $changes, 'rec' => $rec, 'warnings' => $warn ];
		}
		return $plan;
	}

	public static function apply( array $plan, array $opt = [] ) {
		$n = [ 'new' => 0, 'update' => 0 ];
		wp_defer_term_counting( true );
		foreach ( $plan as $row ) {
			if ( 'new' === $row['action'] ) {
				$rec = $row['rec'];
				$status = 'draft';
				if ( isset( $rec['objava'] ) ) {
					$status = [ 'objavljeno' => 'publish', 'nacrt' => 'draft', 'neaktivno' => 'arhivirano', 'arhivirano' => 'arhivirano' ][ $rec['objava'] ] ?? 'draft';
				} elseif ( ! empty( $opt['publish'] ) ) {
					$status = 'publish';
				}
				$id = wp_insert_post( [ 'post_type' => RUD_Model::CPT, 'post_title' => $rec['name'], 'post_name' => $rec['slug'] ?? '', 'post_status' => $status ], true );
				if ( is_wp_error( $id ) ) {
					continue;
				}
				self::write( $id, $rec, array_keys( $rec ) );
				RUD_Log::add( 'uvoz', $id, ( $opt['file'] ?? 'datoteka' ) . ': nova udruga (' . $status . ')' );
				$n['new']++;
			} elseif ( 'update' === $row['action'] ) {
				$fields = array_keys( $row['changes'] );
				$rec = array_intersect_key( $row['rec'], array_flip( $fields ) );
				if ( isset( $rec['name'] ) ) {
					wp_update_post( [ 'ID' => $row['post_id'], 'post_title' => $rec['name'] ] );
				}
				self::write( $row['post_id'], $row['rec'], $fields );
				RUD_Log::add( 'uvoz', $row['post_id'], ( $opt['file'] ?? 'datoteka' ) . ': izmijenjeno: ' . implode( ', ', $fields ) );
				$n['update']++;
			}
		}
		wp_defer_term_counting( false );
		RUD_REST::bust();
		RUD_Log::add( 'uvoz', 0, sprintf( '%s: %d novih, %d izmijenjenih', $opt['file'] ?? 'datoteka', $n['new'], $n['update'] ) );
		return $n;
	}

	/** Upiši odabrana polja zapisa u udrugu. */
	public static function write( $id, array $rec, array $fields ) {
		$meta = [ 'email' => 'email', 'phone' => 'phone', 'website' => 'website', 'social' => 'social', 'oib' => 'oib', 'address' => 'address', 'opis' => 'opis', 'status' => 'status', 'precision' => 'precision', 'lat' => 'lat', 'lng' => 'lng', 'dobMin' => 'dob_min', 'dobMax' => 'dob_max' ];
		foreach ( $fields as $f ) {
			if ( isset( $meta[ $f ] ) ) {
				$v = $rec[ $f ] ?? null;
				null === $v || '' === $v ? delete_post_meta( $id, 'rud_' . $meta[ $f ] ) : update_post_meta( $id, 'rud_' . $meta[ $f ], is_string( $v ) ? RUD_Model::clean( $v, true ) : $v );
			}
		}
		if ( in_array( 'izvorno', $fields, true ) && ! empty( $rec['izvorno'] ) ) {
			update_post_meta( $id, 'rud_izvorno', wp_json_encode( $rec['izvorno'], JSON_UNESCAPED_UNICODE ) );
		}
		if ( in_array( 'opcina', $fields, true ) ) {
			self::set_opcina( $id, $rec['opcina'] ?? null );
		}
		foreach ( [ 'podrucja' => 'rud_podrucje', 'aktivnosti' => 'rud_aktivnost', 'skupine' => 'rud_skupina', 'interesi' => 'rud_interes' ] as $f => $tax ) {
			if ( in_array( $f, $fields, true ) ) {
				self::set_terms( $id, $tax, (array) ( $rec[ $f ] ?? [] ) );
			}
		}
		// dobne se uvijek izvode iz raspona godina (RUD_Model::derive_on_save)
		$sk = wp_get_object_terms( $id, 'rud_skupina', [ 'fields' => 'slugs' ] );
		self::set_terms( $id, 'rud_dobna', RUD_Model::dobne_for( get_post_meta( $id, 'rud_dob_min', true ), get_post_meta( $id, 'rud_dob_max', true ), is_array( $sk ) ? $sk : [] ) );
	}

	/** Postavi pojmove po ključu (slug); nepoznati ključevi se preskaču, ne stvaraju se novi pojmovi. */
	public static function set_terms( $id, $tax, array $slugs ) {
		$ids = [];
		$order = [];
		foreach ( $slugs as $s ) {
			$t = get_term_by( 'slug', $s, $tax );
			if ( $t ) {
				$ids[] = (int) $t->term_id;
				$order[] = $t->slug;
			}
		}
		wp_set_object_terms( $id, $ids, $tax, false );
		update_post_meta( $id, 'rud_red_' . $tax, $order ); // redoslijed: prvo područje je glavno
	}

	public static function set_opcina( $id, $name ) {
		if ( ! $name ) {
			wp_set_object_terms( $id, [], 'rud_opcina', false );
			return;
		}
		// novi pojam se ne stvara iz uvoza (tipfeler bi trajno zagadio filtere); nepoznato ostaje kako je bilo
		$hit = RUD_Model::opcina_match( $name );
		$t = $hit ? get_term_by( 'name', $hit, 'rud_opcina' ) : null;
		if ( $t ) {
			wp_set_object_terms( $id, [ (int) $t->term_id ], 'rud_opcina', false );
		}
	}
}
