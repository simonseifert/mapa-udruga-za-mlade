<?php
/**
 * Izvoz podataka: jedna funkcija stupaca i redaka za administraciju i za stalne javne adrese
 * /otvoreni-podaci/registar-udruga.csv|json|xlsx (ugovor 6.7 i 6.9), te zapisivač XLSX bez vanjskih biblioteka
 * (ZipArchive + minimalni SpreadsheetML, jedan list, tekst kao "inline" nizovi, brojevi kao brojevi).
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Export {

	const FORMATS = [ 'csv', 'json', 'xlsx' ];

	public static function init() {
		add_action( 'template_redirect', [ __CLASS__, 'serve_open_data' ], 0 );
	}

	/** Stalne adrese otvorenih podataka (apsolutni URL). */
	public static function open_url( $fmt ) {
		return home_url( '/otvoreni-podaci/registar-udruga.' . $fmt );
	}

	/* ------------------------------------------------------------------ podaci */

	/** Zapisi za izvoz. $all = sve udruge i interna polja; inače samo objavljene i javna polja. */
	public static function items( $status = 'publish', array $tax_query = [], $all = false ) {
		$q = [ 'post_type' => RUD_Model::CPT, 'post_status' => $status, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ];
		if ( $tax_query ) {
			$q['tax_query'] = $tax_query;
		}
		$ids = get_posts( $q );
		update_meta_cache( 'post', $ids );
		update_object_term_cache( $ids, RUD_Model::CPT );
		return array_map( fn( $id ) => RUD_Model::record( get_post( $id ), ! $all ), $ids );
	}

	/** Tablica za CSV i XLSX: prvi redak su zaglavlja. Brojevi (dob, koordinate) ostaju brojevi. */
	public static function table( array $items, $all, array $sif ) {
		$lbl = [];
		foreach ( $sif as $k => $list ) {
			$lbl[ $k ] = array_column( $list, 'label', 'key' );
		}
		$names = fn( $k, $v ) => implode( '; ', array_map( fn( $x ) => $lbl[ $k ][ $x ] ?? $x, (array) $v ) );
		$cols = [ 'Naziv', 'Grad/općina', 'Adresa', 'E-pošta', 'Telefon', 'Web', 'Društvene mreže', 'Dob od', 'Dob do', 'Interesi', 'Područja djelovanja', 'Aktivnosti', 'Ciljane skupine', 'Opis', 'Širina', 'Dužina', 'Ažurirano', 'Poveznica' ];
		if ( $all ) {
			array_splice( $cols, 1, 0, [ 'OIB', 'Status u Registru RH', 'Objava' ] );
		}
		$rows = [ $cols ];
		foreach ( $items as $r ) {
			$row = [ $r['name'], $r['opcina'], $r['address'], $r['email'], $r['phone'], $r['website'], $r['social'], $r['dobMin'], $r['dobMax'], $names( 'interesi', $r['interesi'] ), $names( 'podrucja', $r['podrucja'] ), $names( 'aktivnosti', $r['aktivnosti'] ), $names( 'skupine', $r['skupine'] ), $r['opis'], $r['lat'], $r['lng'], $r['azurirano'], home_url( '/udruga/' . $r['slug'] . '/' ) ];
			if ( $all ) {
				array_splice( $row, 1, 0, [ $r['oib'], $r['status'] ?? '', $r['objava'] ] );
			}
			$rows[] = $row;
		}
		return $rows;
	}

	public static function json( array $items, array $sif ) {
		return wp_json_encode( [ 'generated' => current_time( 'Y-m-d' ), 'count' => count( $items ), 'sifrarnik' => $sif, 'items' => $items ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
	}

	/* ------------------------------------------------------------------ CSV */

	/** Zaštita od formula u Excelu (=, +, -, @ na početku ćelije); telefon "+385 91 ..." nije formula pa ostaje bez apostrofa. */
	public static function csv_guard( $v ) {
		return is_string( $v ) && preg_match( '/^[=+\-@\t\r]/', $v ) && ! preg_match( '/^\+?[\d\s\/().-]+$/', $v ) ? "'" . $v : $v;
	}

	/** CSV s UTF-8 BOM i točkom-zarezom (Excel prepoznaje č, ć, š, ž, đ). */
	public static function csv( array $rows ) {
		$out = fopen( 'php://memory', 'w+' );
		fwrite( $out, "\xEF\xBB\xBF" );
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( [ __CLASS__, 'csv_guard' ], $row ), ';', '"', '' );
		}
		rewind( $out );
		$s = stream_get_contents( $out );
		fclose( $out );
		return $s;
	}

	/* ------------------------------------------------------------------ XLSX */

	private static function col( $i ) {
		$s = '';
		for ( $i++; $i > 0; $i = intdiv( $i - 1, 26 ) ) {
			$s = chr( 65 + ( $i - 1 ) % 26 ) . $s;
		}
		return $s;
	}

	private static function xml( $v ) {
		$v = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $v );
		return htmlspecialchars( $v, ENT_XML1 | ENT_COMPAT, 'UTF-8' );
	}

	/**
	 * XLSX kao niz bajtova. $rows = redovi ćelija (string, int, float ili null); $bold = indeksi redaka podebljanog teksta
	 * (zadano zaglavlje). Zaglavlje je zamrznuto. Tekst nikad nije formula (inlineStr), pa nije potrebna zaštita od "=".
	 */
	public static function xlsx( array $rows, $sheet = 'Registar', array $bold = [ 0 ] ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( 'Na poslužitelju nije dostupno PHP proširenje zip, pa XLSX nije moguć. Preuzmite CSV.' );
		}
		$ncols = 1;
		foreach ( $rows as $r ) {
			$ncols = max( $ncols, count( $r ) );
		}
		$width = array_fill( 0, $ncols, 10 );
		$data = '';
		foreach ( $rows as $ri => $row ) {
			$cells = '';
			foreach ( array_values( $row ) as $ci => $v ) {
				if ( null === $v || '' === $v ) {
					continue;
				}
				$ref = self::col( $ci ) . ( $ri + 1 );
				$s = in_array( $ri, $bold, true ) ? ' s="1"' : '';
				if ( is_int( $v ) || is_float( $v ) ) {
					$cells .= '<c r="' . $ref . '"' . $s . '><v>' . $v . '</v></c>';
					$len = strlen( (string) $v );
				} else {
					$cells .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . self::xml( $v ) . '</t></is></c>';
					$len = mb_strlen( (string) $v );
				}
				$width[ $ci ] = max( $width[ $ci ], min( 50, $len + 2 ) );
			}
			$data .= '<row r="' . ( $ri + 1 ) . '">' . $cells . '</row>';
		}
		$cols = '';
		foreach ( $width as $i => $w ) {
			$cols .= '<col min="' . ( $i + 1 ) . '" max="' . ( $i + 1 ) . '" width="' . $w . '" customWidth="1"/>';
		}
		$ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
		$head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
		$files = [
			'[Content_Types].xml' => $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
			'_rels/.rels' => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
			'xl/workbook.xml' => $head . '<workbook xmlns="' . $ns . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . self::xml( mb_substr( $sheet, 0, 31 ) ) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
			'xl/_rels/workbook.xml.rels' => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
			'xl/styles.xml' => $head . '<styleSheet xmlns="' . $ns . '"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
			'xl/worksheets/sheet1.xml' => $head . '<worksheet xmlns="' . $ns . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData></worksheet>',
		];
		require_once ABSPATH . 'wp-admin/includes/file.php'; // wp_tempnam na javnim adresama
		$tmp = wp_tempnam( 'rud-xlsx' );
		$z = new ZipArchive();
		if ( true !== $z->open( $tmp, ZipArchive::OVERWRITE ) ) {
			wp_die( 'XLSX nije moguće napraviti.' );
		}
		foreach ( $files as $name => $xml ) {
			$z->addFromString( $name, $xml );
		}
		$z->close();
		$bytes = (string) file_get_contents( $tmp );
		wp_delete_file( $tmp );
		return $bytes;
	}

	/* ------------------------------------------------------------------ slanje */

	public static function mime( $fmt ) {
		return [
			'csv' => 'text/csv; charset=utf-8',
			'json' => 'application/json; charset=utf-8',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		][ $fmt ];
	}

	/** Sadržaj izvoza u traženom obliku (zajedničko administraciji i javnim adresama). */
	public static function body( $fmt, array $items, $all ) {
		$sif = RUD_Model::sifrarnik();
		if ( 'json' === $fmt ) {
			return self::json( $items, $sif );
		}
		$rows = self::table( $items, $all, $sif );
		return 'xlsx' === $fmt ? self::xlsx( $rows, 'Registar udruga' ) : self::csv( $rows );
	}

	/** Preuzimanje u administraciji. */
	public static function download( $fmt, $body, $fname ) {
		nocache_headers();
		header( 'Content-Type: ' . self::mime( $fmt ) );
		header( 'Content-Disposition: attachment; filename="' . $fname . '"' );
		header( 'Content-Length: ' . strlen( $body ) );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- datoteka za preuzimanje, ne HTML
		exit;
	}

	/* ------------------------------------------------------------------ stalne javne adrese */

	/** Kad su se javni podaci zadnji put promijenili (unix vrijeme). */
	public static function last_modified() {
		global $wpdb;
		$post = (string) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'", RUD_Model::CPT ) );
		return max( (int) get_option( 'rud_podaci_izmijenjeno', 0 ), $post ? (int) strtotime( $post . ' UTC' ) : 0 ) ?: time();
	}

	/** /otvoreni-podaci/registar-udruga.{csv,json,xlsx}: uvijek trenutno objavljeni javni podaci, ista polja kao javni izvoz u administraciji. */
	public static function serve_open_data() {
		$fmt = get_query_var( 'rud_open' );
		if ( ! $fmt ) {
			return;
		}
		if ( ! in_array( $fmt, self::FORMATS, true ) ) {
			status_header( 404 );
			exit;
		}
		$lm = self::last_modified();
		$etag = '"' . md5( RUD_VERSION . $fmt . $lm . wp_json_encode( RUD_Model::javno() ) ) . '"';
		header( 'Cache-Control: ' . ( RUD_Preview::locked() ? 'private, no-store' : 'public, max-age=300' ) );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $lm ) . ' GMT' );
		header( 'ETag: ' . $etag );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'X-Content-Type-Options: nosniff' );
		$ims = isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? strtotime( (string) $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) : 0;
		$inm = trim( (string) ( $_SERVER['HTTP_IF_NONE_MATCH'] ?? '' ) );
		if ( ( $inm && $inm === $etag ) || ( ! $inm && $ims && $ims >= $lm ) ) {
			status_header( 304 );
			exit;
		}
		$body = self::body( $fmt, self::items( 'publish', [], false ), false );
		header( 'Content-Type: ' . self::mime( $fmt ) );
		header( 'Content-Disposition: inline; filename="registar-udruga.' . $fmt . '"' );
		header( 'Content-Length: ' . strlen( $body ) );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
RUD_Export::init();
