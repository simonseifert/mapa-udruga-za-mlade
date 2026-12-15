<?php
/**
 * Doterivanje administracije za udruge: hrvatske poruke i nazivi statusa, bez opcija koje registar ne koristi
 * (vidljivost, datum objave, "Moji", "Svi datumi", "Privatno", "Čeka recenziju"), nadzorna ploča Registra,
 * pretraga popisa i po OIB-u i e-pošti, te provjera boje interesa prije slanja obrasca.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Admin_Polish {

	public static function init() {
		add_filter( 'post_updated_messages', [ __CLASS__, 'messages' ] );
		add_filter( 'bulk_post_updated_messages', [ __CLASS__, 'bulk_messages' ], 10, 2 );
		foreach ( [ 'gettext', 'gettext_with_context' ] as $f ) {
			add_filter( $f, [ __CLASS__, 'nacrt' ], 20, 1 );
		}
		foreach ( [ 'ngettext', 'ngettext_with_context' ] as $f ) {
			add_filter( $f, [ __CLASS__, 'nacrt' ], 20, 1 );
		}
		add_filter( 'views_edit-' . RUD_Model::CPT, fn( $v ) => array_diff_key( $v, [ 'mine' => 1 ] ) );
		add_filter( 'disable_months_dropdown', fn( $d, $pt ) => RUD_Model::CPT === $pt ? true : $d, 10, 2 );
		add_filter( 'posts_search', [ __CLASS__, 'search' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
		add_action( 'wp_dashboard_setup', [ __CLASS__, 'dashboard' ], 99 );
		add_filter( 'pre_insert_term', [ __CLASS__, 'check_colour' ], 10, 2 );
	}

	/** Je li otvoren zaslon udruga (popis, uređivanje, novi zapis)? Samo tu se mijenja naziv statusa. */
	private static function on_screen() {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $s && RUD_Model::CPT === $s->post_type;
	}

	/** WordPress zove ovaj status "Skica", u registru je to "Nacrt" (samo na zaslonima udruga). */
	public static function nacrt( $text ) {
		if ( ! is_string( $text ) || ! str_contains( $text, 'kic' ) || ! self::on_screen() ) {
			return $text;
		}
		return strtr( $text, [ 'Skica' => 'Nacrt', 'Skice' => 'Nacrti', 'Skicu' => 'Nacrt', 'skicu' => 'nacrt', 'skica' => 'nacrt', 'skice' => 'nacrti', 'Skic' => 'Nacrt' ] );
	}

	/* ------------------------------------------------------------------ poruke */

	public static function messages( $m ) {
		$m[ RUD_Model::CPT ] = [
			0 => '',
			1 => 'Promjene su spremljene.',
			2 => 'Polje je spremljeno.',
			3 => 'Polje je obrisano.',
			4 => 'Promjene su spremljene.',
			5 => isset( $_GET['revision'] ) ? sprintf( 'Udruga je vraćena na izmjenu od %s.', wp_post_revision_title( (int) $_GET['revision'], false ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification
			6 => 'Udruga je objavljena.',
			7 => 'Udruga je spremljena.',
			8 => 'Udruga je poslana na pregled.',
			9 => 'Promjene su spremljene.',
			10 => 'Nacrt je spremljen.',
		];
		return $m;
	}

	public static function bulk_messages( $b, $n ) {
		$p = fn( $c, $one, $few, $many ) => number_format_i18n( $c ) . ' ' . RUD_Admin_Pages::plural( $c, $one, $few, $many );
		$b[ RUD_Model::CPT ] = [
			'updated'   => 1 === ( $n['updated'] ?? 0 ) ? 'Promjene su spremljene (1 udruga).' : 'Promjene su spremljene (' . $p( (int) ( $n['updated'] ?? 0 ), 'udruga', 'udruge', 'udruga' ) . ').',
			'locked'    => 1 === ( $n['locked'] ?? 0 ) ? 'Udruga nije promijenjena jer je trenutno uređuje drugi korisnik.' : $p( (int) ( $n['locked'] ?? 0 ), 'udruga', 'udruge', 'udruga' ) . ' nije promijenjeno jer ih trenutno uređuju drugi korisnici.',
			'deleted'   => 1 === ( $n['deleted'] ?? 0 ) ? 'Udruga je trajno obrisana.' : 'Trajno obrisano: ' . $p( (int) ( $n['deleted'] ?? 0 ), 'udruga', 'udruge', 'udruga' ) . '.',
			'trashed'   => 1 === ( $n['trashed'] ?? 0 ) ? 'Udruga je premještena u smeće.' : 'Premješteno u smeće: ' . $p( (int) ( $n['trashed'] ?? 0 ), 'udruga', 'udruge', 'udruga' ) . '.',
			'untrashed' => 1 === ( $n['untrashed'] ?? 0 ) ? 'Udruga je vraćena iz smeća.' : 'Vraćeno iz smeća: ' . $p( (int) ( $n['untrashed'] ?? 0 ), 'udruga', 'udruge', 'udruga' ) . '.',
		];
		return $b;
	}

	/* ------------------------------------------------------------------ pretraga */

	/** Pretraga popisa udruga traži i po OIB-u i e-pošti (meta), uz naziv. Sve je pripremljeno ($wpdb->prepare). */
	public static function search( $search, $q ) {
		global $wpdb;
		if ( ! is_admin() || ! $q->is_main_query() || RUD_Model::CPT !== $q->get( 'post_type' ) || ! $q->is_search() ) {
			return $search;
		}
		$terms = (array) $q->get( 'search_terms' );
		if ( ! $terms ) {
			return $search;
		}
		$parts = [];
		foreach ( $terms as $t ) {
			$neg = str_starts_with( $t, '-' );
			$like = '%' . $wpdb->esc_like( $neg ? substr( $t, 1 ) : $t ) . '%';
			$meta = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} rm WHERE rm.post_id = {$wpdb->posts}.ID AND rm.meta_key IN ('rud_oib','rud_email') AND rm.meta_value LIKE %s)", $like );
			$parts[] = $neg
				? $wpdb->prepare( "({$wpdb->posts}.post_title NOT LIKE %s AND NOT $meta)", $like )
				: $wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s OR $meta)", $like );
		}
		return ' AND (' . implode( ' AND ', $parts ) . ') ';
	}

	/* ------------------------------------------------------------------ zasloni */

	public static function assets( $hook ) {
		$s = get_current_screen();
		if ( ! $s ) {
			return;
		}
		if ( RUD_Model::CPT === $s->post_type && in_array( $hook, [ 'edit.php', 'post.php', 'post-new.php' ], true ) ) {
			wp_enqueue_script( 'rud-admin-ui', RUD_URL . 'assets/admin-ui.js', [ 'jquery' ], RUD_VERSION, true );
		}
		if ( 'rud_interes' === ( $s->taxonomy ?? '' ) ) {
			wp_enqueue_script( 'rud-term', RUD_URL . 'assets/term.js', [ 'jquery' ], RUD_VERSION, true );
		}
	}

	/* ------------------------------------------------------------------ boja interesa */

	/** Prekasno je za prozor "dodano": kod dodavanja (i AJAX-om) odbij presvijetlu boju prije nego što se pojam stvori. */
	public static function check_colour( $term, $taxonomy ) {
		if ( 'rud_interes' !== $taxonomy || ! isset( $_POST['rud_boja'], $_POST['rud_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rud_term_nonce'] ), 'rud_term' ) ) {
			return $term;
		}
		$b = sanitize_hex_color( wp_unslash( $_POST['rud_boja'] ) );
		if ( $b && RUD_Model::contrast_white( $b ) < 4.5 ) {
			return new WP_Error( 'rud_boja', self::colour_msg( $b ) );
		}
		return $term;
	}

	public static function colour_msg( $hex ) {
		return sprintf( 'Boja %s je presvijetla za bijeli tekst (kontrast %s : 1, treba najmanje 4,5 : 1). Odaberite tamniju boju.', $hex, str_replace( '.', ',', number_format( RUD_Model::contrast_white( $hex ), 1, '.', '' ) ) );
	}

	/* ------------------------------------------------------------------ nadzorna ploča */

	public static function dashboard() {
		foreach ( [ 'dashboard_right_now', 'dashboard_activity', 'dashboard_quick_press', 'dashboard_primary', 'dashboard_secondary', 'dashboard_site_health', 'dashboard_recent_comments', 'dashboard_recent_drafts', 'dashboard_incoming_links', 'dashboard_plugins' ] as $id ) {
			remove_meta_box( $id, 'dashboard', 'normal' );
			remove_meta_box( $id, 'dashboard', 'side' );
		}
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		if ( current_user_can( 'edit_udruge' ) ) {
			wp_add_dashboard_widget( 'rud_dashboard', 'Registar udruga', [ __CLASS__, 'widget' ] );
		}
	}

	public static function widget() {
		$c = wp_count_posts( RUD_Model::CPT );
		$rows = [ 'Objavljeno' => (int) ( $c->publish ?? 0 ), 'Nacrti' => (int) ( $c->draft ?? 0 ) + (int) ( $c->pending ?? 0 ), 'Arhivirano' => (int) ( $c->arhivirano ?? 0 ) ];
		echo '<ul class="rud-dash-counts" style="display:flex;gap:12px;margin:0 0 12px;padding:0;list-style:none">';
		foreach ( $rows as $l => $n ) {
			echo '<li style="flex:1;background:#f6f7f7;border:1px solid #dcdcde;border-radius:8px;padding:8px 10px"><strong style="display:block;font-size:22px;line-height:1.2">' . (int) $n . '</strong>' . esc_html( $l ) . '</li>';
		}
		echo '</ul><p>';
		$links = [ [ 'post-new.php?post_type=' . RUD_Model::CPT, 'Dodaj udrugu', 'edit_udruge', true ], [ 'edit.php?post_type=' . RUD_Model::CPT, 'Sve udruge', 'edit_udruge', false ], [ 'edit.php?post_type=' . RUD_Model::CPT . '&page=rud-statistika', 'Statistika', 'rud_view_stats', false ] ];
		foreach ( $links as [ $u, $l, $cap, $primary ] ) {
			if ( current_user_can( $cap ) ) {
				echo '<a class="button' . ( $primary ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( $u ) ) . '">' . esc_html( $l ) . '</a> ';
			}
		}
		echo '</p>';
	}
}
RUD_Admin_Polish::init();
