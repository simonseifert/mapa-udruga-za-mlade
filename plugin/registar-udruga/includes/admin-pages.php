<?php
/**
 * Stranice u izborniku "Registar udruga": Uvoz, Izvoz, Statistika, Zapis aktivnosti, Postavke,
 * te dodatna polja na kategorijama (boja i kratki naziv interesa, redoslijed).
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Admin_Pages {

	const PARENT = 'edit.php?post_type=udruga';

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_post_rud_uvoz', [ __CLASS__, 'handle_upload' ] );
		add_action( 'admin_post_rud_uvoz_primijeni', [ __CLASS__, 'handle_apply' ] );
		add_action( 'admin_post_rud_izvoz', [ __CLASS__, 'handle_export' ] );
		add_action( 'admin_post_rud_stat_csv', [ __CLASS__, 'handle_stat_csv' ] );
		add_action( 'admin_post_rud_zapis_csv', [ __CLASS__, 'handle_log_csv' ] );
		add_action( 'admin_post_rud_postavke', [ __CLASS__, 'handle_settings' ] );
		foreach ( RUD_Model::TAX as $key => [ $tax ] ) {
			add_action( "{$tax}_add_form_fields", fn() => self::term_fields( null, $key ) );
			add_action( "{$tax}_edit_form_fields", fn( $t ) => self::term_fields( $t, $key ) );
			add_action( "created_{$tax}", [ __CLASS__, 'term_save' ] );
			add_action( "edited_{$tax}", [ __CLASS__, 'term_save' ] );
		}
		add_action( 'admin_enqueue_scripts', function () {
			$s = get_current_screen();
			if ( $s && ( str_contains( $s->id, 'rud-' ) || in_array( $s->taxonomy ?? '', array_column( RUD_Model::TAX, 0 ), true ) ) ) {
				wp_enqueue_style( 'rud-admin', RUD_URL . 'assets/admin.css', [], RUD_VERSION );
			}
		} );
	}

	public static function menu() {
		add_submenu_page( self::PARENT, 'Uvoz iz tablice', 'Uvoz', 'rud_import', 'rud-uvoz', [ __CLASS__, 'page_import' ] );
		add_submenu_page( self::PARENT, 'Izvoz podataka', 'Izvoz', 'edit_udruge', 'rud-izvoz', [ __CLASS__, 'page_export' ] );
		add_submenu_page( self::PARENT, 'Statistika', 'Statistika', 'rud_view_stats', 'rud-statistika', [ __CLASS__, 'page_stats' ] );
		add_submenu_page( self::PARENT, 'Zapis aktivnosti', 'Zapis aktivnosti', 'rud_manage', 'rud-zapis', [ __CLASS__, 'page_log' ] );
		add_submenu_page( self::PARENT, 'Postavke registra', 'Postavke', 'rud_manage', 'rud-postavke', [ __CLASS__, 'page_settings' ] );
	}

	private static function head( $title, $intro = '' ) {
		echo '<div class="wrap rud-page"><h1>' . esc_html( $title ) . '</h1>';
		if ( $intro ) {
			echo '<p class="description" style="max-width:760px;font-size:14px">' . wp_kses_post( $intro ) . '</p>';
		}
		if ( ! empty( $_GET['rud_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['rud_msg'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( ! empty( $_GET['rud_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['rud_err'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
	}

	public static function plural( $n, $one, $few, $many ) {
		$t = $n % 10;
		$h = $n % 100;
		return ( 1 === $t && 11 !== $h ) ? $one : ( ( $t >= 2 && $t <= 4 && ( $h < 12 || $h > 14 ) ) ? $few : $many );
	}

	private static function back( $page, $args = [] ) {
		wp_safe_redirect( add_query_arg( array_merge( [ 'post_type' => 'udruga', 'page' => $page ], array_map( 'rawurlencode', $args ) ), admin_url( 'edit.php' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ uvoz */

	private static function plan_key() {
		return 'rud_uvoz_plan_' . get_current_user_id();
	}

	public static function page_import() {
		self::head( 'Uvoz iz tablice', 'Učitajte tablicu Grada (.xlsx ili .csv, stupci kao u dosadašnjem registru) ili JSON izvoz registra. Prvo se prikazuje <strong>pregled</strong>: što bi se dodalo i što promijenilo. Ništa se ne upisuje dok ne potvrdite. Udruge se prepoznaju po OIB-u, a ako ga nema, po nazivu.' );
		$plan = get_transient( self::plan_key() );
		if ( is_array( $plan ) && ! empty( $plan['rows'] ) ) {
			self::render_plan( $plan );
			echo '</div>';
			return;
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="card" style="padding:16px 20px">
			<input type="hidden" name="action" value="rud_uvoz"><?php wp_nonce_field( 'rud_uvoz' ); ?>
			<p><label for="rud_file"><strong>Datoteka</strong></label><br><input type="file" id="rud_file" name="rud_file" accept=".xlsx,.csv,.json" required></p>
			<p><label><input type="checkbox" name="objavi" value="1"> Nove udruge objavljuju se odmah (inače se spremaju kao nacrt za provjeru)</label></p>
			<p><label><input type="checkbox" name="brisi_prazno" value="1"> Prazna ćelija u tablici briše postojeći podatak (inače ga ostavlja)</label></p>
			<p><button class="button button-primary">Prikaži pregled</button></p>
		</form>
		<?php
		echo '</div>';
	}

	private static function render_plan( array $plan ) {
		$rows = $plan['rows'];
		$c = array_count_values( array_column( $rows, 'action' ) );
		$lab = [ 'new' => 'Nova', 'update' => 'Izmjena', 'same' => 'Bez promjene', 'skip' => 'Preskočeno' ];
		$fl = [ 'name' => 'Naziv', 'opcina' => 'Grad/općina', 'email' => 'E-pošta', 'phone' => 'Telefon', 'website' => 'Web', 'social' => 'Mreže', 'oib' => 'OIB', 'address' => 'Adresa', 'dobMin' => 'Dob od', 'dobMax' => 'Dob do', 'podrucja' => 'Područja', 'aktivnosti' => 'Aktivnosti', 'skupine' => 'Skupine', 'interesi' => 'Interesi', 'lat' => 'Širina', 'lng' => 'Dužina', 'opis' => 'Opis' ];
		$show = fn( $v ) => is_array( $v ) ? implode( ', ', $v ) : (string) $v;
		$nw = count( array_filter( array_column( $rows, 'warnings' ) ) );
		echo '<h2>Pregled: ' . esc_html( $plan['file'] ) . '</h2>';
		if ( ! empty( $plan['at'] ) ) {
			echo '<p class="description">Pregled je napravljen ' . esc_html( wp_date( 'j. n. Y. \u H:i', (int) $plan['at'] ) ) . '. Ako je datoteka u međuvremenu promijenjena, odustanite i učitajte je ponovno.</p>';
		}
		echo '<div class="rud-stats">';
		foreach ( $lab as $k => $l ) {
			echo '<div class="rud-stat"><b>' . (int) ( $c[ $k ] ?? 0 ) . '</b>' . esc_html( $l ) . '</div>';
		}
		echo '<div class="rud-stat"><b>' . (int) $nw . '</b>Redaka s upozorenjem</div></div>';
		if ( $nw ) {
			echo '<p>Upozorenja znače da neka vrijednost ne zadovoljava pravila (OIB, e-pošta, web, koordinate, opis, dob, interesi, grad). Takva se vrijednost <strong>ne upisuje</strong>, a postojeći podatak ostaje.</p>';
		}
		if ( empty( $c['new'] ) && empty( $c['update'] ) ) {
			echo '<p><strong>Nema promjena.</strong> Registar je već usklađen s ovom tablicom.</p>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0 0 16px;display:flex;gap:8px">
			<input type="hidden" name="action" value="rud_uvoz_primijeni"><?php wp_nonce_field( 'rud_uvoz_primijeni' ); ?>
			<?php if ( ! empty( $c['new'] ) || ! empty( $c['update'] ) ) : ?>
				<?php $tot = (int) ( ( $c['new'] ?? 0 ) + ( $c['update'] ?? 0 ) ); ?>
				<button class="button button-primary" name="go" value="1">Primijeni <?php echo esc_html( $tot . ' ' . self::plural( $tot, 'promjenu', 'promjene', 'promjena' ) ); ?></button>
			<?php endif; ?>
			<button class="button" name="cancel" value="1">Odustani</button>
		</form>
		<table class="rud-table"><thead><tr><th>Udruga</th><th>Što se događa</th><th>Upozorenja</th></tr></thead><tbody>
		<?php
		usort( $rows, fn( $a, $b ) => array_search( $a['action'], array_keys( $lab ), true ) <=> array_search( $b['action'], array_keys( $lab ), true ) );
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( $r['name'] ) . '</td><td><span class="rud-tag ' . esc_attr( $r['action'] ) . '">' . esc_html( $lab[ $r['action'] ] ) . '</span>';
			if ( ! empty( $r['note'] ) ) {
				echo ' ' . esc_html( $r['note'] );
			}
			if ( $r['changes'] ) {
				echo '<ul class="rud-chg">';
				foreach ( $r['changes'] as $f => [ $o, $n ] ) {
					echo '<li><strong>' . esc_html( $fl[ $f ] ?? $f ) . ':</strong> ' . ( '' !== $show( $o ) ? '<del>' . esc_html( $show( $o ) ) . '</del> → ' : '' ) . '<ins>' . esc_html( '' !== $show( $n ) ? $show( $n ) : '(prazno)' ) . '</ins></li>';
				}
				echo '</ul>';
			}
			echo '</td><td>';
			if ( ! empty( $r['warnings'] ) ) {
				echo '<ul class="rud-chg rud-warn">';
				foreach ( $r['warnings'] as $w ) {
					echo '<li>' . esc_html( $w ) . '</li>';
				}
				echo '</ul>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function handle_upload() {
		check_admin_referer( 'rud_uvoz' );
		if ( ! current_user_can( 'rud_import' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		$f = $_FILES['rud_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $f || UPLOAD_ERR_OK !== $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
			self::back( 'rud-uvoz', [ 'rud_err' => 'Datoteka nije učitana.' ] );
		}
		if ( $f['size'] > 10 * MB_IN_BYTES ) {
			self::back( 'rud-uvoz', [ 'rud_err' => 'Datoteka je veća od 10 MB.' ] );
		}
		$name = sanitize_file_name( $f['name'] );
		$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		try {
			$recs = RUD_Import::read_file( $f['tmp_name'], $ext );
		} catch ( Exception $e ) {
			self::back( 'rud-uvoz', [ 'rud_err' => $e->getMessage() ] );
		}
		if ( ! $recs ) {
			self::back( 'rud-uvoz', [ 'rud_err' => 'U datoteci nema nijedne udruge.' ] );
		}
		$opt = [ 'clear_empty' => ! empty( $_POST['brisi_prazno'] ), 'publish' => ! empty( $_POST['objavi'] ), 'file' => $name ];
		$rows = RUD_Import::plan( $recs, $opt );
		set_transient( self::plan_key(), [ 'rows' => $rows, 'file' => $name, 'opt' => $opt, 'at' => time() ], HOUR_IN_SECONDS );
		self::back( 'rud-uvoz' );
	}

	public static function handle_apply() {
		check_admin_referer( 'rud_uvoz_primijeni' );
		if ( ! current_user_can( 'rud_import' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		$plan = get_transient( self::plan_key() );
		delete_transient( self::plan_key() );
		if ( ! empty( $_POST['cancel'] ) || ! is_array( $plan ) ) {
			self::back( 'rud-uvoz', [ 'rud_msg' => 'Uvoz je otkazan, ništa nije promijenjeno.' ] );
		}
		$n = RUD_Import::apply( $plan['rows'], $plan['opt'] );
		self::back( 'rud-uvoz', [ 'rud_msg' => sprintf( 'Uvoz je gotov: %d novih udruga, %d izmijenjenih.', $n['new'], $n['update'] ) ] );
	}

	/* ------------------------------------------------------------------ izvoz */

	public static function page_export() {
		self::head( 'Izvoz podataka', 'Javni izvoz (samo objavljene udruge i javna polja) je i na javnoj stranici, pod Otvoreni podaci. Ovdje možete preuzeti i <strong>potpuni izvoz</strong> sa svim udrugama i internim poljima, za arhivu ili obradu u Excelu.' );
		$form = function ( $label, $fmt, $all, $primary = false ) {
			printf(
				'<form method="post" action="%s" style="display:inline-block;margin:0 8px 8px 0"><input type="hidden" name="action" value="rud_izvoz"><input type="hidden" name="fmt" value="%s"><input type="hidden" name="sve" value="%d">%s<button class="button%s">%s</button></form>',
				esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $fmt ), $all ? 1 : 0, wp_nonce_field( 'rud_izvoz', '_wpnonce', true, false ), $primary ? ' button-primary' : '', esc_html( $label )
			);
		};
		echo '<div class="card" style="padding:16px 20px"><h2>Sve udruge, sva polja</h2><p>Uključuje nacrte i arhivirane udruge, OIB i status u Registru udruga RH. Filtri su neobavezni: bez njih se izvoze sve udruge.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="rud-export-filters"><input type="hidden" name="action" value="rud_izvoz"><input type="hidden" name="sve" value="1">' . wp_nonce_field( 'rud_izvoz', '_wpnonce', true, false );
		echo '<p><label>Objava <select name="objava"><option value="">sve</option><option value="publish">objavljene</option><option value="draft">nacrti</option><option value="arhivirano">arhivirane</option></select></label> ';
		foreach ( [ 'rud_opcina' => 'Grad/općina', 'rud_interes' => 'Interes', 'rud_podrucje' => 'Područje', 'rud_skupina' => 'Ciljana skupina', 'rud_dobna' => 'Dobna skupina' ] as $tax => $lbl ) {
			$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false ] );
			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}
			echo '<label>' . esc_html( $lbl ) . ' <select name="f[' . esc_attr( $tax ) . ']"><option value="">sve</option>';
			foreach ( $terms as $t ) {
				echo '<option value="' . esc_attr( $t->slug ) . '">' . esc_html( $t->name ) . '</option>';
			}
			echo '</select></label> ';
		}
		echo '</p><button class="button button-primary" name="fmt" value="xlsx">Preuzmi XLSX (Excel)</button> <button class="button" name="fmt" value="csv">Preuzmi CSV</button> <button class="button" name="fmt" value="json">Preuzmi JSON</button></form>';
		echo '</div><div class="card" style="padding:16px 20px"><h2>Javni podaci</h2><p>Isto što je objavljeno na stranici Otvoreni podaci.</p>';
		$form( 'Preuzmi XLSX', 'xlsx', false, true );
		$form( 'Preuzmi CSV', 'csv', false );
		$form( 'Preuzmi JSON', 'json', false );
		echo '</div><div class="card" style="padding:16px 20px"><h2>Stalne adrese otvorenih podataka</h2><p>Ove adrese uvijek daju trenutne objavljene javne podatke (ista polja kao javni izvoz iznad). Može ih se objaviti na portalu otvorenih podataka, bez ručnog preuzimanja.</p><ul style="list-style:disc;margin-left:20px">';
		foreach ( RUD_Export::FORMATS as $f ) {
			echo '<li><a href="' . esc_url( RUD_Export::open_url( $f ) ) . '"><code>' . esc_html( RUD_Export::open_url( $f ) ) . '</code></a></li>';
		}
		echo '</ul></div></div>';
	}

	public static function handle_export() {
		check_admin_referer( 'rud_izvoz' );
		if ( ! current_user_can( 'edit_udruge' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		$all = ! empty( $_POST['sve'] );
		$fmt = sanitize_key( $_POST['fmt'] ?? '' );
		$fmt = in_array( $fmt, RUD_Export::FORMATS, true ) ? $fmt : 'csv';
		$status = $all ? [ 'publish', 'draft', 'pending', 'arhivirano' ] : 'publish';
		$obj = sanitize_key( $_POST['objava'] ?? '' );
		if ( $all && in_array( $obj, [ 'publish', 'draft', 'arhivirano' ], true ) ) {
			$status = 'draft' === $obj ? [ 'draft', 'pending' ] : $obj;
		}
		$tq = [];
		$fdesc = [];
		foreach ( (array) ( $_POST['f'] ?? [] ) as $tax => $slug ) {
			$tax = sanitize_key( $tax );
			$slug = sanitize_title( wp_unslash( $slug ) );
			if ( $slug && taxonomy_exists( $tax ) && 0 === strpos( $tax, 'rud_' ) ) {
				$tq[] = [ 'taxonomy' => $tax, 'field' => 'slug', 'terms' => $slug ];
				$fdesc[] = $slug;
			}
		}
		$items = RUD_Export::items( $status, $tq, $all );
		if ( $obj && $all ) {
			$fdesc[] = $obj;
		}
		RUD_Log::add( 'izvoz', 0, ( $all ? 'potpuni ' : 'javni ' ) . strtoupper( $fmt ) . ', ' . count( $items ) . ' udruga' . ( $fdesc ? ', filtri: ' . implode( ', ', $fdesc ) : '' ) );
		$fname = 'registar-udruga-' . ( $all ? 'potpuni-' : '' ) . ( $fdesc ? 'filtrirano-' : '' ) . current_time( 'Y-m-d' ) . '.' . $fmt;
		RUD_Export::download( $fmt, RUD_Export::body( $fmt, $items, $all ), $fname );
	}

	/* ------------------------------------------------------------------ statistika */

	public static function page_stats() {
		self::head( 'Statistika', 'Zbirni broj otvaranja profila i prikaza udruge na karti. Brojač ne koristi kolačiće i ne sprema IP adrese ni pojmove pretrage. Kratkotrajan anoniman otisak (30 minuta) sprječava da se isti posjet broji više puta, pa za brojač ne treba privola posjetitelja.' );
		$ids = get_posts( [ 'post_type' => RUD_Model::CPT, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ] );
		update_meta_cache( 'post', $ids );
		$rows = [];
		$tp = $tk = 0;
		foreach ( $ids as $id ) {
			$p = (int) get_post_meta( $id, 'rud_n_profil', true );
			$k = (int) get_post_meta( $id, 'rud_n_karta', true );
			$tp += $p;
			$tk += $k;
			$rows[] = [ $id, get_the_title( $id ), $p, $k ];
		}
		usort( $rows, fn( $a, $b ) => ( $b[2] + $b[3] ) <=> ( $a[2] + $a[3] ) ?: strcmp( $a[1], $b[1] ) );
		$counts = wp_count_posts( RUD_Model::CPT );
		echo '<div class="rud-stats">';
		$ukupno = (int) $counts->publish + (int) $counts->draft + (int) $counts->pending + (int) ( $counts->arhivirano ?? 0 );
		foreach ( [ [ $ukupno, 'udruga ukupno' ], [ (int) $counts->publish, 'aktivnih (objavljenih)' ], [ (int) $counts->draft + (int) $counts->pending, 'nacrta' ], [ (int) ( $counts->arhivirano ?? 0 ), 'neaktivnih (arhiviranih)' ], [ $tp, 'otvaranja profila' ], [ $tk, 'prikaza na karti' ] ] as [ $n, $l ] ) {
			echo '<div class="rud-stat"><b>' . (int) $n . '</b>' . esc_html( $l ) . '</div>';
		}
		echo '</div>';
		echo '<h2>Raspodjela aktivnih udruga</h2><p>Udruga s više kategorija broji se u svakoj od njih.</p><div class="rud-dist">';
		foreach ( self::distribution( $ids ) as $lbl => $cnt ) {
			echo '<table class="rud-table"><thead><tr><th>' . esc_html( $lbl ) . '</th><th class="n">Udruga</th></tr></thead><tbody>';
			foreach ( $cnt as $name => $n ) {
				echo '<tr><td>' . esc_html( $name ) . '</td><td class="n">' . (int) $n . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
		printf( '<form method="post" action="%s" style="margin:12px 0"><input type="hidden" name="action" value="rud_stat_csv">%s<button class="button" name="fmt" value="xlsx">Preuzmi izvještaj (XLSX)</button> <button class="button" name="fmt" value="csv">Preuzmi izvještaj (CSV)</button></form>', esc_url( admin_url( 'admin-post.php' ) ), wp_nonce_field( 'rud_stat_csv', '_wpnonce', true, false ) );
		echo '<h2>Pregledi po udruzi</h2><table class="rud-table"><thead><tr><th>Udruga</th><th class="n">Profil</th><th class="n">Na karti</th></tr></thead><tbody>';
		foreach ( $rows as [ $id, $t, $p, $k ] ) {
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( $t ) . '</a></td><td class="n">' . (int) $p . '</td><td class="n">' . (int) $k . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/** Broj objavljenih udruga po kategoriji, za statistiku i izvještaj. */
	private static function distribution( array $ids ) {
		$out = [];
		foreach ( [ 'rud_opcina' => 'Grad / općina', 'rud_podrucje' => 'Područje djelovanja', 'rud_interes' => 'Interes', 'rud_skupina' => 'Ciljana skupina', 'rud_dobna' => 'Dobna skupina' ] as $tax => $lbl ) {
			$c = [];
			$none = 0;
			foreach ( $ids as $id ) {
				$t = get_the_terms( $id, $tax );
				if ( ! $t || is_wp_error( $t ) ) {
					$none++;
					continue;
				}
				foreach ( $t as $term ) {
					$c[ $term->name ] = ( $c[ $term->name ] ?? 0 ) + 1;
				}
			}
			arsort( $c );
			if ( $none ) {
				$c['(nije upisano)'] = $none;
			}
			$out[ $lbl ] = $c;
		}
		return $out;
	}

	public static function handle_stat_csv() {
		check_admin_referer( 'rud_stat_csv' );
		if ( ! current_user_can( 'rud_view_stats' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		$ids = get_posts( [ 'post_type' => RUD_Model::CPT, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ] );
		update_meta_cache( 'post', $ids );
		$counts = wp_count_posts( RUD_Model::CPT );
		$fmt = 'xlsx' === sanitize_key( $_POST['fmt'] ?? '' ) ? 'xlsx' : 'csv';
		RUD_Log::add( 'izvoz', 0, 'statistika ' . strtoupper( $fmt ) );
		$rows = [];
		$bold = [];
		$add = function ( array $row, $b = false ) use ( &$rows, &$bold ) {
			$b && $bold[] = count( $rows );
			$rows[] = $row;
		};
		$add( [ 'Statistika registra udruga', current_time( 'Y-m-d' ) ], true );
		$add( [] );
		$add( [ 'Aktivnih (objavljenih)', (int) $counts->publish ] );
		$add( [ 'Nacrta', (int) $counts->draft + (int) $counts->pending ] );
		$add( [ 'Neaktivnih (arhiviranih)', (int) ( $counts->arhivirano ?? 0 ) ] );
		foreach ( self::distribution( $ids ) as $lbl => $cnt ) {
			$add( [] );
			$add( [ $lbl, 'Udruga' ], true );
			foreach ( $cnt as $name => $n ) {
				$add( [ $name, $n ] );
			}
		}
		$add( [] );
		$add( [ 'Udruga', 'Otvaranja profila', 'Prikaza na karti' ], true );
		foreach ( $ids as $id ) {
			$add( [ get_post_field( 'post_title', $id ), (int) get_post_meta( $id, 'rud_n_profil', true ), (int) get_post_meta( $id, 'rud_n_karta', true ) ] );
		}
		$fname = 'registar-udruga-statistika-' . current_time( 'Y-m-d' ) . '.' . $fmt;
		RUD_Export::download( $fmt, 'xlsx' === $fmt ? RUD_Export::xlsx( $rows, 'Statistika', $bold ) : RUD_Export::csv( $rows ), $fname );
	}

	/* ------------------------------------------------------------------ zapis aktivnosti */

	const LOG_PER_PAGE = 50;

	/** Filteri zapisa iz GET-a ili POST-a (korisnik, radnja, od, do). */
	private static function log_filters( array $src ) {
		$f = [];
		if ( isset( $src['korisnik'] ) && '' !== $src['korisnik'] ) {
			$f['user'] = (int) $src['korisnik'];
		}
		$a = isset( $src['radnja'] ) ? sanitize_text_field( wp_unslash( $src['radnja'] ) ) : '';
		if ( $a ) {
			$f['action'] = $a;
		}
		foreach ( [ 'od' => 'from', 'do' => 'to' ] as $k => $name ) {
			$d = isset( $src[ $k ] ) ? sanitize_text_field( wp_unslash( $src[ $k ] ) ) : '';
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
				$f[ $name ] = $d;
			}
		}
		return $f;
	}

	public static function page_log() {
		self::head( 'Zapis aktivnosti', 'Tko je što promijenio u registru i kada. Po ' . self::LOG_PER_PAGE . ' zapisa na stranici; filtrirajte po korisniku, radnji i datumu.' );
		$f = self::log_filters( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
		$total = RUD_Log::count( $f );
		$pages = max( 1, (int) ceil( $total / self::LOG_PER_PAGE ) );
		$pg = min( $pages, max( 1, (int) ( $_GET['paged'] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$rows = RUD_Log::query( $f, self::LOG_PER_PAGE, ( $pg - 1 ) * self::LOG_PER_PAGE );
		$user_name = function ( $id ) {
			$u = $id ? get_userdata( (int) $id ) : null;
			return $u ? $u->display_name : ( $id ? 'korisnik #' . (int) $id : 'sustav' );
		};
		echo '<form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '" class="rud-export-filters"><input type="hidden" name="post_type" value="udruga"><input type="hidden" name="page" value="rud-zapis"><p>';
		echo '<label>Korisnik <select name="korisnik"><option value="">svi</option>';
		foreach ( RUD_Log::distinct( 'user_id' ) as $uid ) {
			echo '<option value="' . (int) $uid . '"' . selected( isset( $f['user'] ) && (int) $uid === $f['user'], true, false ) . '>' . esc_html( $user_name( $uid ) ) . '</option>';
		}
		echo '</select></label> <label>Radnja <select name="radnja"><option value="">sve</option>';
		foreach ( RUD_Log::distinct( 'action' ) as $act ) {
			echo '<option value="' . esc_attr( $act ) . '"' . selected( ( $f['action'] ?? '' ) === $act, true, false ) . '>' . esc_html( $act ) . '</option>';
		}
		echo '</select></label> <label>Od <input type="date" name="od" value="' . esc_attr( $f['from'] ?? '' ) . '"></label> <label>Do <input type="date" name="do" value="' . esc_attr( $f['to'] ?? '' ) . '"></label> ';
		echo '<button class="button button-primary">Filtriraj</button> ';
		if ( $f ) {
			echo '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=udruga&page=rud-zapis' ) ) . '">Poništi filtre</a>';
		}
		echo '</p></form>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 12px"><input type="hidden" name="action" value="rud_zapis_csv">' . wp_nonce_field( 'rud_zapis_csv', '_wpnonce', true, false );
		foreach ( [ 'korisnik' => $f['user'] ?? '', 'radnja' => $f['action'] ?? '', 'od' => $f['from'] ?? '', 'do' => $f['to'] ?? '' ] as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
		}
		echo '<button class="button">Preuzmi ' . ( $f ? 'filtrirani zapis' : 'cijeli zapis' ) . ' (CSV)</button> <span class="description">' . (int) $total . ' ' . esc_html( self::plural( $total, 'zapis', 'zapisa', 'zapisa' ) ) . '</span></form>';
		echo '<table class="rud-table"><thead><tr><th>Vrijeme</th><th>Korisnik</th><th>Radnja</th><th>Udruga</th><th>Detalji</th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="5">' . ( $f ? 'Nema zapisa za ove filtre.' : 'Još nema zapisa.' ) . '</td></tr>';
		}
		foreach ( $rows as $r ) {
			$title = $r->post_id ? get_the_title( (int) $r->post_id ) : '';
			echo '<tr><td>' . esc_html( mysql2date( 'j. n. Y. H:i', $r->t ) ) . '</td><td>' . esc_html( $user_name( $r->user_id ) ) . '</td><td>' . esc_html( $r->action ) . '</td><td>'
				. ( $title && get_post( (int) $r->post_id ) ? '<a href="' . esc_url( get_edit_post_link( (int) $r->post_id ) ) . '">' . esc_html( $title ) . '</a>' : '' ) . '</td><td>' . esc_html( (string) $r->detail ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( $pages > 1 ) {
			$links = paginate_links( [
				'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $pg, 'total' => $pages,
				'prev_text' => '&laquo; Prethodna', 'next_text' => 'Sljedeća &raquo;',
			] );
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( (string) $links ) . '</div></div>';
		}
		echo '</div>';
	}

	public static function handle_log_csv() {
		check_admin_referer( 'rud_zapis_csv' );
		if ( ! current_user_can( 'rud_manage' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		$f = self::log_filters( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		$rows = [ [ 'Vrijeme', 'Korisnik', 'Radnja', 'Udruga', 'Detalji' ] ];
		foreach ( RUD_Log::query( $f, 0 ) as $r ) {
			$u = $r->user_id ? get_userdata( (int) $r->user_id ) : null;
			$rows[] = [ $r->t, $u ? $u->display_name : ( $r->user_id ? 'korisnik #' . (int) $r->user_id : 'sustav' ), $r->action, $r->post_id ? get_the_title( (int) $r->post_id ) : '', (string) $r->detail ];
		}
		RUD_Log::add( 'izvoz', 0, 'zapis aktivnosti CSV, ' . ( count( $rows ) - 1 ) . ' zapisa' . ( $f ? ' (filtrirano)' : '' ) );
		RUD_Export::download( 'csv', RUD_Export::csv( $rows ), 'registar-udruga-zapis-' . current_time( 'Y-m-d' ) . '.csv' );
	}

	/* ------------------------------------------------------------------ postavke */

	public static function page_settings() {
		self::head( 'Postavke registra' );
		$j = RUD_Model::javno();
		$labels = [ 'adresa' => 'Adresa sjedišta', 'telefon' => 'Telefon', 'email' => 'E-pošta', 'web' => 'Web stranica', 'mreze' => 'Društvene mreže', 'karta' => 'Lokacija na karti', 'oib' => 'OIB' ];
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="rud_postavke"><?php wp_nonce_field( 'rud_postavke' ); ?>
			<?php RUD_Preview::settings_card(); ?>
			<div class="card" style="padding:16px 20px">
				<h2>Javna polja</h2>
				<p>Što se prikazuje na javnoj stranici i u otvorenim podacima. Isključeno polje ostaje u bazi i vidi se samo u administraciji.</p>
				<?php foreach ( $labels as $k => $l ) : ?>
					<p><label><input type="checkbox" name="javno[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $j[ $k ] ) ); ?>> <?php echo esc_html( $l ); ?></label></p>
				<?php endforeach; ?>
			</div>
			<div class="card" style="padding:16px 20px">
				<h2>Gdje se prikazuje registar</h2>
				<p><label><input type="checkbox" name="naslovnica" value="1" <?php checked( get_option( 'rud_naslovnica', '1' ) ); ?>> Na naslovnici ove stranice</label></p>
				<p class="description">Ako je isključeno, registar se prikazuje na stranici koja sadrži kratki kod <code>[registar_udruga]</code>. Profil udruge uvijek ima adresu <code><?php echo esc_html( home_url( '/udruga/naziv-udruge/' ) ); ?></code>.</p>
			</div>
			<div class="card" style="padding:16px 20px">
				<h2>Zapis aktivnosti</h2>
				<p><label for="rud_log_mjeseci">Zapis aktivnosti čuva se</label> <input type="number" id="rud_log_mjeseci" name="log_mjeseci" min="0" max="120" step="1" class="small-text" value="<?php echo (int) get_option( RUD_Log::OPT_MJESECI, 0 ); ?>"> mjeseci</p>
				<p class="description">0 znači zauvijek (zadano). Kad je broj veći od 0, zapisi stariji od toga svaki se dan brišu, a brisanje se upiše u zapis.</p>
			</div>
			<div class="card" style="padding:16px 20px">
				<h2>Brisanje dodatka</h2>
				<p><label><input type="checkbox" name="obrisi_pri_deinstalaciji" value="1" <?php checked( get_option( RUD_Uninstall::OPTION ) ); ?>> Pri brisanju dodatka obrišu se i svi podaci registra</label></p>
				<p class="description"><strong>Pažnja:</strong> ako je ovo uključeno, brisanje dodatka u WordPressu trajno briše sve udruge, šifrarnike, postavke, zapis aktivnosti i ulogu Urednik registra. Povratka nema, pa prije toga preuzmi potpuni izvoz. Slike u medijskoj biblioteci ostaju. Ako je isključeno (zadano), svi podaci ostaju u bazi i nakon brisanja dodatka.</p>
			</div>
			<p><button class="button button-primary">Spremi postavke</button></p>
		</form>
		<?php
		RUD_Preview::new_key_form();
		RUD_Basemap::settings_card();
		echo '</div>';
	}

	public static function handle_settings() {
		check_admin_referer( 'rud_postavke' );
		if ( ! current_user_can( 'rud_manage' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		$in = isset( $_POST['javno'] ) && is_array( $_POST['javno'] ) ? wp_unslash( $_POST['javno'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$j = [];
		foreach ( array_keys( RUD_Model::DEFAULT_JAVNO ) as $k ) {
			$j[ $k ] = ! empty( $in[ $k ] );
		}
		$before = RUD_Model::javno();
		update_option( 'rud_javno', $j );
		update_option( 'rud_naslovnica', empty( $_POST['naslovnica'] ) ? '' : '1' );
		$del_before = (bool) get_option( RUD_Uninstall::OPTION );
		$del = ! empty( $_POST['obrisi_pri_deinstalaciji'] );
		update_option( RUD_Uninstall::OPTION, $del ? '1' : '', false );
		$lm_before = (int) get_option( RUD_Log::OPT_MJESECI, 0 );
		$lm = max( 0, min( 120, (int) ( $_POST['log_mjeseci'] ?? 0 ) ) );
		update_option( RUD_Log::OPT_MJESECI, $lm, false );
		RUD_Log::schedule_cleanup();
		RUD_REST::bust();
		$diff = array_keys( array_diff_assoc( array_map( 'intval', $j ), array_map( 'intval', $before ) ) );
		$detail = $diff ? 'javna polja: ' . implode( ', ', array_map( fn( $k ) => $k . ( $j[ $k ] ? ' uključeno' : ' isključeno' ), $diff ) ) : 'spremljeno';
		if ( $del !== $del_before ) {
			$detail .= ( $diff ? '; ' : ': ' ) . 'brisanje podataka pri deinstalaciji ' . ( $del ? 'UKLJUČENO' : 'isključeno' );
		}
		if ( $lm !== $lm_before ) {
			$detail .= ( 'spremljeno' === $detail ? ': ' : '; ' ) . 'čuvanje zapisa ' . ( $lm ? $lm . ' mjeseci' : 'zauvijek' );
			$detail = str_replace( 'spremljeno: ', '', $detail );
		}
		$objava = RUD_Preview::save_from_settings( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $objava ) {
			$detail = 'spremljeno' === $detail ? $objava : $detail . '; ' . $objava;
		}
		RUD_Log::add( 'postavke', 0, $detail );
		self::back( 'rud-postavke', [ 'rud_msg' => 'Postavke su spremljene.' ] );
	}

	/* ------------------------------------------------------------------ polja kategorija */

	public static function term_fields( $t, $key ) {
		$red = $t ? (int) get_term_meta( $t->term_id, 'rud_red', true ) : 50;
		$rows = [ [ 'rud_red', 'Redoslijed', '<input type="number" name="rud_red" id="rud_red" value="' . (int) $red . '" class="small-text"> <span class="description">Manji broj je prije u popisu filtera.</span>' ] ];
		if ( 'interesi' === $key ) {
			$b = $t ? (string) get_term_meta( $t->term_id, 'rud_boja', true ) : '';
			$k = $t ? (string) get_term_meta( $t->term_id, 'rud_kratko', true ) : '';
			$rows[] = [ 'rud_boja', 'Boja', '<input type="color" name="rud_boja" id="rud_boja" value="' . esc_attr( $b ?: '#475569' ) . '"> <span class="description">Boja gumba, točke u popisu i oznake na karti. Mora biti dovoljno tamna za bijeli tekst (kontrast najmanje 4,5 : 1), inače se ne sprema.</span>' ];
			$rows[] = [ 'rud_kratko', 'Kratki naziv', '<input type="text" name="rud_kratko" id="rud_kratko" value="' . esc_attr( $k ) . '" maxlength="20"> <span class="description">Na gumbu na vrhu stranice, npr. "Gluma i film". Prazno = puni naziv.</span>' ];
		}
		wp_nonce_field( 'rud_term', 'rud_term_nonce' );
		foreach ( $rows as [ $id, $label, $html ] ) {
			if ( $t ) {
				echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<div class="form-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
	}

	public static function term_save( $term_id ) {
		if ( ! isset( $_POST['rud_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rud_term_nonce'] ), 'rud_term' ) || ! current_user_can( 'manage_sifrarnik' ) ) {
			return;
		}
		if ( isset( $_POST['rud_red'] ) ) {
			update_term_meta( $term_id, 'rud_red', (int) $_POST['rud_red'] );
		}
		if ( isset( $_POST['rud_boja'] ) ) {
			$b = sanitize_hex_color( wp_unslash( $_POST['rud_boja'] ) );
			if ( $b && RUD_Model::contrast_white( $b ) < 4.5 ) {
				RUD_Model::notice( sprintf( 'Boja %s je presvijetla za bijeli tekst (kontrast %s : 1, treba najmanje 4,5 : 1). Boja nije promijenjena, odaberite tamniju.', $b, number_format_i18n( RUD_Model::contrast_white( $b ), 1 ) ), 'error' );
			} else {
				$b ? update_term_meta( $term_id, 'rud_boja', $b ) : delete_term_meta( $term_id, 'rud_boja' );
			}
		}
		if ( isset( $_POST['rud_kratko'] ) ) {
			$k = sanitize_text_field( wp_unslash( $_POST['rud_kratko'] ) );
			$k ? update_term_meta( $term_id, 'rud_kratko', $k ) : delete_term_meta( $term_id, 'rud_kratko' );
		}
		RUD_REST::bust();
	}
}
RUD_Admin_Pages::init();
