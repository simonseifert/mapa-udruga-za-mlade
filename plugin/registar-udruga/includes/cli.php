<?php
/**
 * WP-CLI:
 *   wp registar uvoz <datoteka> [--primijeni] [--objavi] [--brisi-prazno]
 *   wp registar ocisti [--primijeni]
 *   wp registar izvoz [--sve]  (JSON na stdout)
 */
defined( 'ABSPATH' ) || exit;

WP_CLI::add_command( 'registar', new class() {

	/**
	 * Uvoz iz .xlsx, .csv ili .json. Bez --primijeni samo ispisuje pregled.
	 *
	 * <datoteka>
	 * [--primijeni]
	 * [--objavi]
	 * [--brisi-prazno]
	 */
	public function uvoz( $args, $assoc ) {
		[ $file ] = $args;
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( "Nema datoteke: $file" );
		}
		try {
			$recs = RUD_Import::read_file( $file, pathinfo( $file, PATHINFO_EXTENSION ) );
		} catch ( Exception $e ) {
			WP_CLI::error( $e->getMessage() );
		}
		$plan = RUD_Import::plan( $recs, [ 'clear_empty' => isset( $assoc['brisi-prazno'] ) ] );
		$c = array_count_values( array_column( $plan, 'action' ) );
		WP_CLI::log( sprintf( 'Zapisa: %d. Novih: %d, izmjena: %d, bez promjene: %d, preskočeno: %d', count( $plan ), $c['new'] ?? 0, $c['update'] ?? 0, $c['same'] ?? 0, $c['skip'] ?? 0 ) );
		foreach ( $plan as $p ) {
			if ( 'update' === $p['action'] ) {
				WP_CLI::log( '  ~ ' . $p['name'] . ': ' . implode( ', ', array_keys( $p['changes'] ) ) );
			}
			foreach ( $p['warnings'] ?? [] as $w ) {
				WP_CLI::log( '  ! ' . $p['name'] . ': ' . $w );
			}
		}
		if ( ! isset( $assoc['primijeni'] ) ) {
			WP_CLI::log( 'Pregled. Za upis dodajte --primijeni.' );
			return;
		}
		wp_set_current_user( 1 );
		$n = RUD_Import::apply( $plan, [ 'publish' => isset( $assoc['objavi'] ), 'file' => basename( $file ) ] );
		WP_CLI::success( sprintf( 'Dodano %d, izmijenjeno %d.', $n['new'], $n['update'] ) );
	}

	/**
	 * Jednokratno čišćenje postojećih zapisa: placeholderi ("NEMA OSTAVITI PRAZNO", "-"...) i neispravne
	 * vrijednosti (e-pošta, web, OIB, koordinate izvan karte, opis preko 600 znakova, dob) prema istoj provjeri kao uvoz.
	 * Bez --primijeni samo ispisuje popis.
	 *
	 * [--primijeni]
	 */
	public function ocisti( $args, $assoc ) {
		$apply = isset( $assoc['primijeni'] );
		$ids = get_posts( [ 'post_type' => RUD_Model::CPT, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ] );
		$meta = [ 'oib' => 'oib', 'address' => 'address', 'email' => 'email', 'phone' => 'phone', 'website' => 'website', 'social' => 'social', 'opis' => 'opis', 'lat' => 'lat', 'lng' => 'lng', 'dobMin' => 'dob_min', 'dobMax' => 'dob_max' ];
		$n = 0;
		$fields_n = 0;
		foreach ( $ids as $id ) {
			$cur = [];
			foreach ( $meta as $f => $m ) {
				$v = get_post_meta( $id, 'rud_' . $m, true );
				if ( '' !== $v ) {
					$cur[ $f ] = (string) $v;
				}
			}
			$res = RUD_Model::validate( $cur );
			$ch = [];
			foreach ( $cur as $f => $old ) {
				$new = $res['rec'][ $f ] ?? null;
				if ( in_array( $f, [ 'lat', 'lng', 'dobMin', 'dobMax' ], true ) && null !== $new && is_numeric( $old ) && (float) $new === (float) $old ) {
					continue;
				}
				if ( null === $new || '' === $new ) {
					$ch[ $f ] = [ $old, null ];
				} elseif ( trim( (string) $new ) !== trim( $old ) ) {
					$ch[ $f ] = [ $old, $new ];
				}
			}
			if ( ! $ch ) {
				continue;
			}
			$title = get_the_title( $id );
			// nepodatak koji nije placeholder (npr. dvije adrese u jednoj ćeliji, napomena) ne briše se sam: ručna odluka
			foreach ( $ch as $f => [ $old, $new ] ) {
				if ( null === $new && ! RUD_Model::is_placeholder( $old ) && in_array( $f, [ 'email', 'website', 'phone', 'address', 'social' ], true ) ) {
					WP_CLI::warning( sprintf( 'RUČNO #%d %s | %s: "%s" nije ispravno, ali nije placeholder, ostavljeno', $id, $title, $f, mb_substr( $old, 0, 80 ) ) );
					unset( $ch[ $f ] );
				}
			}
			if ( ! $ch ) {
				continue;
			}
			$n++;
			$fields_n += count( $ch );
			foreach ( $ch as $f => [ $old, $new ] ) {
				WP_CLI::log( sprintf( '#%d %s | %s: "%s" -> %s', $id, $title, $f, mb_substr( $old, 0, 80 ), null === $new ? '(prazno)' : '"' . mb_substr( (string) $new, 0, 80 ) . '"' ) );
			}
			if ( $apply ) {
				$rec = [];
				foreach ( $ch as $f => [ , $new ] ) {
					$rec[ $f ] = $new;
				}
				RUD_Import::write( $id, $rec, array_keys( $ch ) );
				RUD_Log::add( 'čišćenje', $id, 'placeholderi/neispravno: ' . implode( ', ', array_keys( $ch ) ), 0 );
			}
		}
		if ( $apply ) {
			RUD_REST::bust();
			WP_CLI::success( sprintf( 'Očišćeno %d polja u %d udruga.', $fields_n, $n ) );
		} else {
			WP_CLI::log( sprintf( 'Pregled: %d polja u %d udruga. Za upis dodajte --primijeni.', $fields_n, $n ) );
		}
	}

	/**
	 * Izvoz u JSON. Bez --sve samo objavljene udruge i javna polja.
	 *
	 * [--sve]
	 */
	public function izvoz( $args, $assoc ) {
		$all = isset( $assoc['sve'] );
		$ids = get_posts( [ 'post_type' => RUD_Model::CPT, 'post_status' => $all ? 'any' : 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ] );
		$items = array_map( fn( $id ) => RUD_Model::record( get_post( $id ), ! $all ), $ids );
		echo wp_json_encode( [ 'generated' => current_time( 'Y-m-d' ), 'count' => count( $items ), 'sifrarnik' => RUD_Model::sifrarnik(), 'items' => $items ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ), "\n";
	}
} );
