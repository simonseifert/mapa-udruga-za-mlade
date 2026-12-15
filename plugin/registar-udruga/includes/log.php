<?php
/**
 * Osnovni zapis aktivnosti (tko je što promijenio i kada), točka 4. zahtjeva.
 * Bez IP adresa i bez podataka posjetitelja javnog dijela.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Log {

	const CRON = 'rud_log_ocisti';
	const OPT_MJESECI = 'rud_log_mjeseci';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'rud_log';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		$c = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			t datetime NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action varchar(64) NOT NULL,
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			detail text NULL,
			PRIMARY KEY  (id),
			KEY t (t),
			KEY post_id (post_id)
		) $c;" );
	}

	public static function add( $action, $post_id = 0, $detail = '', $user_id = null ) {
		global $wpdb;
		$wpdb->insert( self::table(), [
			't' => current_time( 'mysql' ), 'user_id' => null === $user_id ? get_current_user_id() : (int) $user_id, 'action' => $action,
			'post_id' => (int) $post_id, 'detail' => $detail,
		] );
	}

	public static function recent( $limit = 200, $offset = 0 ) {
		return self::query( [], $limit, $offset );
	}

	/** WHERE dio za filtre: user (ID, 0 = sustav), action (točan naziv), from / to (Y-m-d). */
	private static function where( array $f ) {
		global $wpdb;
		$w = [];
		if ( isset( $f['user'] ) && '' !== $f['user'] ) {
			$w[] = $wpdb->prepare( 'user_id = %d', (int) $f['user'] );
		}
		if ( ! empty( $f['action'] ) ) {
			$w[] = $wpdb->prepare( 'action = %s', $f['action'] );
		}
		if ( ! empty( $f['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['from'] ) ) {
			$w[] = $wpdb->prepare( 't >= %s', $f['from'] . ' 00:00:00' );
		}
		if ( ! empty( $f['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['to'] ) ) {
			$w[] = $wpdb->prepare( 't <= %s', $f['to'] . ' 23:59:59' );
		}
		return $w ? 'WHERE ' . implode( ' AND ', $w ) : '';
	}

	/** Zapisi po filtrima, najnoviji prvi. $limit 0 = svi (za CSV). */
	public static function query( array $f = [], $limit = 50, $offset = 0 ) {
		global $wpdb;
		$t = self::table();
		$where = self::where( $f );
		$lim = $limit > 0 ? $wpdb->prepare( 'LIMIT %d OFFSET %d', $limit, $offset ) : '';
		return $wpdb->get_results( "SELECT * FROM $t $where ORDER BY id DESC $lim" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	public static function count( array $f = [] ) {
		global $wpdb;
		$t = self::table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t " . self::where( $f ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	public static function distinct( $col ) {
		global $wpdb;
		$t = self::table();
		$col = 'user_id' === $col ? 'user_id' : 'action';
		return $wpdb->get_col( "SELECT DISTINCT $col FROM $t ORDER BY $col" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/** Dnevno čišćenje starih zapisa, samo ako je u Postavkama zadan broj mjeseci veći od 0 (0 = čuvaj zauvijek). */
	public static function cleanup() {
		global $wpdb;
		$m = max( 0, min( 120, (int) get_option( self::OPT_MJESECI, 0 ) ) );
		if ( $m < 1 ) {
			return 0;
		}
		$cut = gmdate( 'Y-m-d H:i:s', strtotime( "-{$m} months", strtotime( current_time( 'mysql' ) ) ) ); // WordPress drži PHP na UTC, pa je to isti sat kao u stupcu t
		$n = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE t < %s', $cut ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $n > 0 ) {
			self::add( 'zapis: očišćeno', 0, $n . ' zapisa starijih od ' . $m . ' mjeseci', 0 );
		}
		return $n;
	}

	public static function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function init() {
		add_action( self::CRON, [ __CLASS__, 'cleanup' ] );
		add_action( 'transition_post_status', function ( $new, $old, $post ) {
			if ( RUD_Model::CPT !== $post->post_type || $new === $old || 'auto-draft' === $new || 'inherit' === $new ) {
				return;
			}
			$names = [ 'publish' => 'objavljeno', 'draft' => 'nacrt', 'arhivirano' => 'arhivirano', 'trash' => 'u smeću', 'pending' => 'na čekanju' ];
			$from = $names[ $old ] ?? $old;
			$to = $names[ $new ] ?? $new;
			$new_post = in_array( $old, [ 'auto-draft', 'new' ], true );
			self::add( $new_post ? 'dodano' : 'status', $post->ID, $new_post ? $to : "$from → $to" );
		}, 10, 3 );
		add_action( 'post_updated', function ( $id, $after, $before ) {
			if ( RUD_Model::CPT === $after->post_type && $after->post_status === $before->post_status && 'auto-draft' !== $after->post_status ) {
				self::add( 'uređeno', $id );
			}
		}, 10, 3 );
		add_action( 'before_delete_post', function ( $id, $post ) {
			if ( RUD_Model::CPT === $post->post_type ) {
				self::add( 'obrisano', $id, $post->post_title );
			}
		}, 10, 2 );
		foreach ( RUD_Model::TAX as [ $tax, , $single ] ) {
			foreach ( [ 'created' => 'šifrarnik: dodano', 'edited' => 'šifrarnik: uređeno', 'delete' => 'šifrarnik: obrisano' ] as $hook => $label ) {
				add_action( "{$hook}_{$tax}", function ( $term_id ) use ( $label, $single, $tax ) {
					$t = get_term( $term_id, $tax );
					self::add( $label, 0, $single . ': ' . ( $t && ! is_wp_error( $t ) ? $t->name : '#' . $term_id ) );
				} );
			}
		}
	}
}
RUD_Log::init();
