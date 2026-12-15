<?php
/**
 * Brisanje podataka registra pri deinstalaciji dodatka (F2).
 * Zadano se NIŠTA ne briše: registar Grada ne smije nestati slučajno. Briše se samo ako je administrator
 * u Postavkama uključio "Pri brisanju dodatka obriši i sve podatke registra" (opcija rud_obrisi_pri_deinstalaciji).
 * Ova datoteka ne ovisi o ostatku dodatka jer se uninstall.php izvršava bez učitanog dodatka.
 * plan() je probni rad: vraća što bi se obrisalo, ništa ne mijenja.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Uninstall {

	const OPTION = 'rud_obrisi_pri_deinstalaciji';
	const CPT = 'udruga';

	/** Ovlasti koje je dodatak dodao (administratoru i ulozi urednika). */
	private static function caps() {
		$caps = [];
		foreach ( [ 'administrator', 'rud_urednik' ] as $r ) {
			$role = get_role( $r );
			if ( $role ) {
				foreach ( array_keys( $role->capabilities ) as $c ) {
					if ( preg_match( '/(^rud_|udruga$|udruge$|^manage_sifrarnik$)/', $c ) ) {
						$caps[ $c ] = true;
					}
				}
			}
		}
		return array_keys( $caps );
	}

	/** Što bi se obrisalo (brojevi i nazivi). */
	public static function plan() {
		global $wpdb;
		$tt = $wpdb->term_taxonomy;
		$table = $wpdb->prefix . 'rud_log';
		$term_ids = $wpdb->get_col( "SELECT DISTINCT term_id FROM $tt WHERE taxonomy LIKE 'rud\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		return [
			'posts' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", self::CPT ) ),
			'terms' => count( $term_ids ),
			'taxonomies' => $wpdb->get_col( "SELECT DISTINCT taxonomy FROM $tt WHERE taxonomy LIKE 'rud\\_%'" ), // phpcs:ignore WordPress.DB.PreparedSQL
			'options' => $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'rud\\_%' OR option_name LIKE '\\_transient\\_rud\\_%' OR option_name LIKE '\\_transient\\_timeout\\_rud\\_%' ORDER BY option_name" ), // phpcs:ignore WordPress.DB.PreparedSQL
			'usermeta' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key LIKE 'rud\\_%'" ), // phpcs:ignore WordPress.DB.PreparedSQL
			'log_table' => $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ? $table : null,
			'role' => get_role( 'rud_urednik' ) ? 'rud_urednik' : null,
			'caps' => self::caps(),
		];
	}

	/** Briše podatke. $dry = true samo vraća plan. */
	public static function run( $dry = true ) {
		$plan = self::plan();
		if ( $dry ) {
			return $plan;
		}
		global $wpdb;
		// udruge s metapodacima, vezama na pojmove i revizijama (wp_delete_post radi sve to)
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", self::CPT ) );
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		// pojmovi i meta pojmova (taksonomije nisu registrirane u uninstallu, pa izravno u bazi)
		$rows = $wpdb->get_results( "SELECT term_taxonomy_id, term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy LIKE 'rud\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		foreach ( $rows as $r ) {
			$wpdb->delete( $wpdb->term_relationships, [ 'term_taxonomy_id' => (int) $r->term_taxonomy_id ] );
			$wpdb->delete( $wpdb->term_taxonomy, [ 'term_taxonomy_id' => (int) $r->term_taxonomy_id ] );
			$shared = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE term_id = %d", $r->term_id ) );
			if ( ! $shared ) { // pojam koji dijeli neka druga taksonomija ostaje
				$wpdb->delete( $wpdb->termmeta, [ 'term_id' => (int) $r->term_id ] );
				$wpdb->delete( $wpdb->terms, [ 'term_id' => (int) $r->term_id ] );
			}
		}
		wp_clear_scheduled_hook( 'rud_log_ocisti' );
		// opcije i privremeni podaci
		foreach ( $plan['options'] as $o ) {
			delete_option( $o );
		}
		$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'rud\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		// podloga karte u uploads/registar-udruga/ (prenesena kroz Postavke)
		$u = wp_upload_dir( null, false );
		$kd = trailingslashit( $u['basedir'] ) . 'registar-udruga';
		if ( is_dir( $kd ) ) {
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $kd, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
			foreach ( $it as $x ) {
				$x->isDir() ? rmdir( $x->getPathname() ) : unlink( $x->getPathname() );
			}
			rmdir( $kd );
		}
		// tablica zapisa
		if ( $plan['log_table'] ) {
			$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $plan['log_table'] ) . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		// uloga i ovlasti (ovlasti se uklanjaju prije uloge; korisnici s tom ulogom ostaju bez uloge)
		foreach ( [ 'administrator', 'rud_urednik' ] as $r ) {
			$role = get_role( $r );
			if ( $role ) {
				foreach ( $plan['caps'] as $c ) {
					$role->remove_cap( $c );
				}
			}
		}
		remove_role( 'rud_urednik' );
		return $plan;
	}
}
