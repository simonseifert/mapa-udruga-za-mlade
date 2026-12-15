<?php
/**
 * Uređivanje udruge u administraciji: jedan obrazac s grupama polja, kategorije kao kvačice,
 * oznaka na karti koja se povlači mišem, logo iz medijske knjižnice, statusi Nacrt / Objavljeno / Arhivirano.
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Admin_Edit {

	public static function init() {
		add_action( 'add_meta_boxes_' . RUD_Model::CPT, [ __CLASS__, 'boxes' ] );
		add_action( 'save_post_' . RUD_Model::CPT, [ __CLASS__, 'save' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
		add_action( 'wp_ajax_rud_geokod', [ __CLASS__, 'ajax_geocode' ] );
		add_filter( 'enter_title_here', fn( $t, $p ) => RUD_Model::CPT === $p->post_type ? 'Naziv udruge' : $t, 10, 2 );
		add_filter( 'admin_post_thumbnail_html', fn( $h, $id ) => RUD_Model::CPT === get_post_type( $id ) ? str_replace( [ 'Postavi istaknutu sliku', 'Set featured image' ], 'Postavi naslovnu fotografiju', $h ) . '<p class="description">Velika fotografija na vrhu profila. Nije obavezna.</p>' : $h, 10, 2 );
		add_action( 'post_submitbox_misc_actions', [ __CLASS__, 'status_hint' ] );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'keep_archived' ], 10, 2 );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'require_alt' ], 11, 2 );
		add_action( 'admin_notices', [ __CLASS__, 'notices' ] );

		// popis udruga
		add_filter( 'manage_' . RUD_Model::CPT . '_posts_columns', [ __CLASS__, 'columns' ] );
		add_action( 'manage_' . RUD_Model::CPT . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
		add_filter( 'display_post_states', [ __CLASS__, 'states' ], 10, 2 );
		add_filter( 'post_row_actions', [ __CLASS__, 'row_actions' ], 10, 2 );
		add_action( 'admin_action_rud_arhiviraj', [ __CLASS__, 'action_archive' ] );
		add_action( 'restrict_manage_posts', [ __CLASS__, 'list_filters' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'location_query' ] );
		// skupno skrivanje po kriteriju
		add_filter( 'bulk_actions-edit-' . RUD_Model::CPT, [ __CLASS__, 'bulk_actions' ] );
		add_filter( 'handle_bulk_actions-edit-' . RUD_Model::CPT, [ __CLASS__, 'handle_bulk' ], 10, 3 );
		add_filter( 'edit_' . RUD_Model::CPT . '_per_page', fn( $n ) => get_user_option( 'edit_' . RUD_Model::CPT . '_per_page' ) ? $n : 250 );
		add_action( 'pre_get_posts', function ( $q ) {
			if ( $q->is_main_query() && RUD_Model::CPT === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
				$q->set( 'orderby', 'title' );
				$q->set( 'order', 'ASC' );
			}
		} );
		// Čista instalacija služi samo registru: bez Objava i Komentara u izborniku.
		add_action( 'admin_menu', function () {
			if ( apply_filters( 'rud_hide_blog_menus', true ) ) {
				remove_menu_page( 'edit.php' );
				remove_menu_page( 'edit-comments.php' );
			}
		}, 99 );
		add_action( 'add_meta_boxes_' . RUD_Model::CPT, function () {
			global $wp_meta_boxes;
			if ( isset( $wp_meta_boxes[ RUD_Model::CPT ]['side']['low']['postimagediv'] ) ) {
				$wp_meta_boxes[ RUD_Model::CPT ]['side']['low']['postimagediv']['title'] = 'Naslovna fotografija';
			}
		}, 99 );
	}

	public static function boxes() {
		remove_meta_box( 'slugdiv', RUD_Model::CPT, 'normal' );
		add_meta_box( 'rud_podaci', 'Podaci o udruzi', [ __CLASS__, 'box_main' ], RUD_Model::CPT, 'normal', 'high' );
		add_meta_box( 'rud_lokacija', 'Lokacija na karti', [ __CLASS__, 'box_map' ], RUD_Model::CPT, 'normal', 'high' );
		add_meta_box( 'rud_kategorije', 'Kategorije (filteri na javnoj stranici)', [ __CLASS__, 'box_terms' ], RUD_Model::CPT, 'normal', 'default' );
		add_meta_box( 'rud_logo_box', 'Logo', [ __CLASS__, 'box_logo' ], RUD_Model::CPT, 'side', 'default' );
		add_meta_box( 'rud_info', 'Iz tablice Grada', [ __CLASS__, 'box_info' ], RUD_Model::CPT, 'side', 'low' );
	}

	private static function v( $id, $k ) {
		return (string) get_post_meta( $id, 'rud_' . $k, true );
	}

	public static function box_main( WP_Post $p ) {
		wp_nonce_field( 'rud_save', 'rud_nonce' );
		$id = $p->ID;
		$op = get_the_terms( $id, 'rud_opcina' );
		$op = $op && ! is_wp_error( $op ) ? $op[0]->term_id : 0;
		$opcine = get_terms( [ 'taxonomy' => 'rud_opcina', 'hide_empty' => false, 'orderby' => 'name' ] );
		?>
		<div class="rud-grid">
			<fieldset class="rud-fs">
				<legend>Osnovno</legend>
				<p><label for="rud_opcina">Grad ili općina sjedišta</label>
					<select id="rud_opcina" name="rud[opcina]">
						<option value="0">Odaberi</option>
						<?php foreach ( is_wp_error( $opcine ) ? [] : $opcine as $t ) : ?>
							<option value="<?php echo (int) $t->term_id; ?>" <?php selected( $op, $t->term_id ); ?>><?php echo esc_html( $t->name ); ?></option>
						<?php endforeach; ?>
					</select></p>
				<p><label for="rud_oib">OIB</label>
					<input id="rud_oib" name="rud[oib]" value="<?php echo esc_attr( self::v( $id, 'oib' ) ); ?>" inputmode="numeric" maxlength="11" pattern="\d{11}" class="regular-text">
					<span class="description">11 znamenki (provjerava se kontrolna znamenka). Po OIB-u se udruga prepoznaje pri uvozu tablice.</span></p>
				<p><label for="rud_status">Status u Registru udruga RH</label>
					<select id="rud_status" name="rud[status]">
						<?php foreach ( [ '' => 'Nije provjereno', 'AKTIVAN' => 'Aktivna', 'MIROVANJE' => 'U mirovanju', 'LIKVIDACIJA' => 'U likvidaciji', 'BRISAN' => 'Brisana iz Registra' ] as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( self::v( $id, 'status' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select></p>
			</fieldset>
			<fieldset class="rud-fs">
				<legend>Kontakt</legend>
				<p><label for="rud_address">Adresa sjedišta</label><input id="rud_address" name="rud[address]" value="<?php echo esc_attr( self::v( $id, 'address' ) ); ?>" class="large-text" placeholder="Ulica i broj, mjesto"></p>
				<p><label for="rud_email">E-pošta</label><input id="rud_email" name="rud[email]" type="email" multiple aria-describedby="rud_email_d" value="<?php echo esc_attr( self::v( $id, 'email' ) ); ?>" class="large-text"><span class="description" id="rud_email_d">Više adresa odvojite zarezom.</span></p>
				<p><label for="rud_phone">Telefon</label><input id="rud_phone" name="rud[phone]" value="<?php echo esc_attr( self::v( $id, 'phone' ) ); ?>" class="large-text"></p>
				<p><label for="rud_website">Web stranica</label><input id="rud_website" name="rud[website]" value="<?php echo esc_attr( self::v( $id, 'website' ) ); ?>" class="large-text" placeholder="www.primjer.hr"></p>
				<p><label for="rud_social">Društvene mreže</label><textarea id="rud_social" name="rud[social]" rows="2" class="large-text" placeholder="Jedna poveznica po retku (Facebook, Instagram...)"><?php echo esc_textarea( self::v( $id, 'social' ) ); ?></textarea></p>
			</fieldset>
			<fieldset class="rud-fs rud-wide">
				<legend>Opis i dob</legend>
				<p><label for="rud_opis">Kratki opis za mlade</label>
					<textarea id="rud_opis" name="rud[opis]" rows="4" class="large-text" maxlength="600" data-count="rud_opis_n"><?php echo esc_textarea( self::v( $id, 'opis' ) ); ?></textarea>
					<span class="description">Dvije do tri rečenice: čime se bave i kako se uključiti. <span id="rud_opis_n"></span></span></p>
				<p class="rud-row"><span><label for="rud_dob_min">Dob od</label><input id="rud_dob_min" name="rud[dob_min]" type="number" min="0" max="99" value="<?php echo esc_attr( self::v( $id, 'dob_min' ) ); ?>" class="small-text"></span>
					<span><label for="rud_dob_max">do</label><input id="rud_dob_max" name="rud[dob_max]" type="number" min="0" max="99" value="<?php echo esc_attr( self::v( $id, 'dob_max' ) ); ?>" class="small-text"> godina</span>
					<span class="description">Dobne skupine na javnoj stranici računaju se iz ovog raspona.</span></p>
			</fieldset>
		</div>
		<?php
	}

	public static function box_map( WP_Post $p ) {
		$lat = self::v( $p->ID, 'lat' );
		$lng = self::v( $p->ID, 'lng' );
		$rucno = self::v( $p->ID, 'pin_rucno' );
		?>
		<p class="description">Kad upišete adresu sjedišta, oznaka se sama postavi na kartu (ili kliknite "Pronađi adresu na karti"). Provjerite je i po potrebi kliknite na kartu ili povucite oznaku na točno mjesto. Oznaku možete postaviti i upisom u polja Geografska širina i Geografska dužina ispod karte (bez povlačenja). Ako lokacija nije sigurna, ostavite je praznu: udruga se tada vidi u popisu, ali ne i na karti.</p>
		<p class="rud-geo"><button type="button" class="button" id="rud-geo">Pronađi adresu na karti</button> <span id="rud-geo-msg" role="status" aria-live="polite"></span></p>
		<div id="rud-map" class="rud-map" role="region" aria-label="Karta za postavljanje lokacije"></div>
		<p class="rud-row">
			<span><label for="rud_lat">Geografska širina</label><input id="rud_lat" name="rud[lat]" value="<?php echo esc_attr( $lat ); ?>" class="regular-text" inputmode="decimal"></span>
			<span><label for="rud_lng">Geografska dužina</label><input id="rud_lng" name="rud[lng]" value="<?php echo esc_attr( $lng ); ?>" class="regular-text" inputmode="decimal"></span>
			<button type="button" class="button" id="rud-clear-pin">Ukloni s karte</button>
		</p>
		<input type="hidden" id="rud_pin_rucno" name="rud[pin_rucno]" value="<?php echo $rucno ? '1' : ''; ?>">
		<input type="hidden" id="rud_precision" name="rud[precision]" value="">
		<?php if ( $rucno ) : ?><p class="description">Oznaku je ručno postavio urednik. Uvoz tablice je neće pomaknuti.</p><?php endif; ?>
		<?php if ( ! $rucno && self::v( $p->ID, 'lat' ) && ! RUD_Model::pin_ok( self::v( $p->ID, 'precision' ) ) ) : ?><p class="description rud-miss">Lokacija je pronađena samo približno (mjesto ili kvart), pa se oznaka ne prikazuje na javnoj karti. Povuci oznaku na točnu adresu i spremi.</p><?php endif; ?>
		<?php
	}

	public static function box_terms( WP_Post $p ) {
		foreach ( [ 'interesi', 'podrucja', 'aktivnosti', 'skupine' ] as $key ) {
			[ $tax, $plural ] = RUD_Model::TAX[ $key ];
			$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false ] );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			usort( $terms, fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'rud_red', true ) <=> (int) get_term_meta( $b->term_id, 'rud_red', true ) );
			$have = wp_get_object_terms( $p->ID, $tax, [ 'fields' => 'ids' ] );
			$have = is_wp_error( $have ) ? [] : $have;
			$hint = [
				'interesi' => 'Prema ovome mladi biraju na vrhu stranice. Najviše 3. Boju oznake na karti daje prvi označeni interes u ovom popisu.',
				'podrucja' => 'Prvo odabrano je glavno područje.',
				'aktivnosti' => '', 'skupine' => '',
			][ $key ];
			echo '<fieldset class="rud-terms"><legend>' . esc_html( $plural ) . '</legend>';
			if ( $hint ) {
				echo '<p class="description">' . esc_html( $hint ) . '</p>';
			}
			echo '<div class="rud-checks"' . ( 'interesi' === $key ? ' data-max="3"' : '' ) . '>';
			foreach ( $terms as $t ) {
				$c = 'interesi' === $key ? get_term_meta( $t->term_id, 'rud_boja', true ) : '';
				printf(
					'<label%s><input type="checkbox" name="rud_tax[%s][]" value="%d" %s> %s</label>',
					$c ? ' style="--c:' . esc_attr( $c ) . '" class="has-c"' : '',
					esc_attr( $tax ), (int) $t->term_id, checked( in_array( $t->term_id, $have, true ), true, false ), esc_html( $t->name )
				);
			}
			echo '</div></fieldset>';
		}
		if ( current_user_can( 'manage_sifrarnik' ) ) {
			echo '<p class="description">Popise kategorija uređuje administrator u izborniku Registar udruga.</p>';
		}
	}

	public static function box_logo( WP_Post $p ) {
		$logo = (int) self::v( $p->ID, 'logo' );
		$src = $logo ? wp_get_attachment_image_url( $logo, 'thumbnail' ) : '';
		?>
		<div class="rud-logo">
			<img id="rud-logo-img" src="<?php echo esc_url( $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>>
			<input type="hidden" id="rud_logo" name="rud[logo]" value="<?php echo $logo ?: ''; ?>">
			<p><button type="button" class="button" id="rud-logo-pick"><?php echo $logo ? 'Zamijeni logo' : 'Odaberi logo'; ?></button>
				<button type="button" class="button-link" id="rud-logo-rm" <?php echo $logo ? '' : 'hidden'; ?>>Ukloni</button></p>
			<p class="description">PNG, JPG ili WebP, kvadratni ako je moguće.</p>
			<p><label for="rud_logo_alt"><strong>Opis logotipa za čitače zaslona</strong></label>
				<input type="text" class="widefat" id="rud_logo_alt" name="rud[logo_alt]" value="<?php echo esc_attr( self::v( $p->ID, 'logo_alt' ) ); ?>" placeholder="npr. Logotip udruge <?php echo esc_attr( $p->post_title ); ?>"></p>
			<p><label for="rud_naslovna_alt"><strong>Opis naslovne fotografije</strong></label>
				<input type="text" class="widefat" id="rud_naslovna_alt" name="rud[naslovna_alt]" value="<?php echo esc_attr( self::v( $p->ID, 'naslovna_alt' ) ); ?>" placeholder="što je na fotografiji, npr. Članovi kluba na treningu"></p>
			<p class="description">Obavezno kad je slika dodana (pristupačnost, WCAG). Bez opisa udruga se sprema kao nacrt.</p>
		</div>
		<?php
	}

	/** Slika bez opisa ne smije na javnu stranicu (§5.11, WCAG 1.1.1). */
	public static function require_alt( $data, $raw ) {
		if ( RUD_Model::CPT !== $data['post_type'] || 'publish' !== $data['post_status'] || ! isset( $raw['rud'] ) || ! is_array( $raw['rud'] ) ) {
			return $data;
		}
		$in = wp_unslash( $raw['rud'] );
		$thumb = isset( $raw['_thumbnail_id'] ) ? (int) $raw['_thumbnail_id'] : (int) get_post_thumbnail_id( (int) ( $raw['ID'] ?? 0 ) );
		$missing = [];
		if ( (int) ( $in['logo'] ?? 0 ) > 0 && '' === trim( (string) ( $in['logo_alt'] ?? '' ) ) ) {
			$missing[] = 'logotipa';
		}
		if ( $thumb > 0 && '' === trim( (string) ( $in['naslovna_alt'] ?? '' ) ) ) {
			$missing[] = 'naslovne fotografije';
		}
		if ( $missing ) {
			$data['post_status'] = 'draft';
			set_transient( 'rud_notice_' . get_current_user_id(), 'Udruga nije objavljena: upišite opis ' . implode( ' i ', $missing ) . ' (polje u kutiji Logo), pa kliknite Objavi.', 60 );
		}
		return $data;
	}

	public static function box_info( WP_Post $p ) {
		$raw = json_decode( self::v( $p->ID, 'izvorno' ), true );
		$views = [ (int) get_post_meta( $p->ID, 'rud_n_profil', true ), (int) get_post_meta( $p->ID, 'rud_n_karta', true ) ];
		echo '<p><strong>Otvaranja:</strong> profil ' . (int) $views[0] . ', na karti ' . (int) $views[1] . '</p>';
		if ( ! $raw ) {
			echo '<p class="description">Udruga nije uvezena iz tablice.</p>';
			return;
		}
		echo '<p class="description">Izvorni upisi iz tablice, sačuvani pri migraciji. Kategorije desno su prijedlog izveden iz njih.</p>';
		foreach ( [ 'podrucje' => 'Područje', 'aktivnost' => 'Aktivnost', 'skupina' => 'Skupina' ] as $k => $l ) {
			if ( ! empty( $raw[ $k ] ) ) {
				echo '<p><strong>' . esc_html( $l ) . ':</strong> ' . esc_html( implode( ', ', (array) $raw[ $k ] ) ) . '</p>';
			}
		}
	}

	public static function save( $id, WP_Post $p ) {
		if ( ! isset( $_POST['rud_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rud_nonce'] ), 'rud_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_udruga', $id ) ) {
			return;
		}
		$in = isset( $_POST['rud'] ) && is_array( $_POST['rud'] ) ? wp_unslash( $_POST['rud'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- svako polje se čisti ispod
		$set = function ( $k, $v ) use ( $id ) {
			null === $v || '' === $v ? delete_post_meta( $id, 'rud_' . $k ) : update_post_meta( $id, 'rud_' . $k, $v );
		};
		$str = fn( $k ) => isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? (string) $in[ $k ] : '';
		$v = RUD_Model::validate( [
			'oib' => $str( 'oib' ), 'address' => $str( 'address' ), 'email' => $str( 'email' ), 'phone' => $str( 'phone' ),
			'website' => $str( 'website' ), 'social' => $str( 'social' ), 'opis' => $str( 'opis' ),
			'dobMin' => $str( 'dob_min' ), 'dobMax' => $str( 'dob_max' ), 'lat' => $str( 'lat' ), 'lng' => $str( 'lng' ),
		] );
		$r = $v['rec'];
		foreach ( [ 'oib', 'address', 'email', 'phone', 'website', 'social', 'opis' ] as $k ) {
			$set( $k, $r[ $k ] );
		}
		$set( 'status', in_array( $in['status'] ?? '', [ 'AKTIVAN', 'MIROVANJE', 'LIKVIDACIJA', 'BRISAN' ], true ) ? $in['status'] : null );
		$set( 'dob_min', $r['dobMin'] );
		$set( 'dob_max', $r['dobMax'] );
		$lat = $r['lat'];
		$lng = $r['lng'];
		$old = [ get_post_meta( $id, 'rud_lat', true ), get_post_meta( $id, 'rud_lng', true ) ];
		if ( null === $lat || null === $lng ) {
			$set( 'lat', null );
			$set( 'lng', null );
		} else {
			$set( 'lat', $lat );
			$set( 'lng', $lng );
			if ( ! empty( $in['pin_rucno'] ) && ( (string) $lat !== (string) $old[0] || (string) $lng !== (string) $old[1] ) ) {
				$set( 'pin_rucno', 1 );
				$set( 'precision', 'rucno' );
			} elseif ( isset( $in['precision'] ) && is_string( $in['precision'] ) && preg_match( '/^[a-z_\-]{1,30}$/', $in['precision'] ) && ( (string) $lat !== (string) $old[0] || (string) $lng !== (string) $old[1] ) ) {
				// oznaka postavljena pretraživanjem adrese: preciznost iz rezultata, pa približne lokacije ostaju skrivene na javnoj karti
				$set( 'pin_rucno', null );
				$set( 'precision', $in['precision'] );
			}
		}
		if ( $v['warn'] ) {
			RUD_Model::notice( 'Neke vrijednosti nisu spremljene ili su promijenjene: ' . implode( ' ', $v['warn'] ) );
		}
		$logo = (int) ( $in['logo'] ?? 0 );
		$set( 'logo', $logo && wp_attachment_is_image( $logo ) ? $logo : null );
		$set( 'logo_alt', mb_substr( RUD_Model::clean( $in['logo_alt'] ?? '' ), 0, 200 ) );
		$set( 'naslovna_alt', mb_substr( RUD_Model::clean( $in['naslovna_alt'] ?? '' ), 0, 200 ) );

		$op = (int) ( $in['opcina'] ?? 0 );
		wp_set_object_terms( $id, $op ? [ $op ] : [], 'rud_opcina', false );
		$tax_in = isset( $_POST['rud_tax'] ) && is_array( $_POST['rud_tax'] ) ? wp_unslash( $_POST['rud_tax'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( [ 'rud_interes', 'rud_podrucje', 'rud_aktivnost', 'rud_skupina' ] as $tax ) {
			$ids = array_values( array_filter( array_map( 'intval', (array) ( $tax_in[ $tax ] ?? [] ) ) ) );
			if ( 'rud_interes' === $tax && count( $ids ) > RUD_Model::INTERESA_MAX ) {
				$ids = array_slice( $ids, 0, RUD_Model::INTERESA_MAX );
				RUD_Model::notice( 'Interesi: najviše ' . RUD_Model::INTERESA_MAX . ', spremljena su prva ' . RUD_Model::INTERESA_MAX . '.' );
			}
			// zadrži postojeći redoslijed (glavno područje ostaje prvo), nove dodaj na kraj
			$prev = get_post_meta( $id, 'rud_red_' . $tax, true );
			$slugs = [];
			foreach ( $ids as $tid ) {
				$t = get_term( $tid, $tax );
				if ( $t && ! is_wp_error( $t ) ) {
					$slugs[] = $t->slug;
				}
			}
			if ( is_array( $prev ) ) {
				usort( $slugs, fn( $x, $y ) => ( false === ( $i = array_search( $x, $prev, true ) ) ? 99 : $i ) <=> ( false === ( $j = array_search( $y, $prev, true ) ) ? 99 : $j ) );
			}
			RUD_Import::set_terms( $id, $tax, $slugs );
		}
		RUD_REST::bust();
	}

	/** Status "Arhivirano" u kutiji za objavu. */
	public static function status_hint( WP_Post $p ) {
		if ( RUD_Model::CPT !== $p->post_type ) {
			return;
		}
		echo '<div class="misc-pub-section rud-arch">';
		if ( 'arhivirano' === $p->post_status ) {
			echo '<strong>Arhivirano.</strong> Ne vidi se na javnoj stranici. Gumb Objavi je vraća na stranicu.<br><label><input type="checkbox" name="rud_vrati" value="1"> Vrati iz arhive kao nacrt</label>';
		} else {
			echo '<label><input type="checkbox" name="rud_arhiviraj" value="1"> Arhiviraj (povuci s javne stranice, zapis ostaje)</label>';
		}
		echo '</div>';
	}

	public static function keep_archived( $data, $raw ) {
		if ( RUD_Model::CPT !== $data['post_type'] ) {
			return $data;
		}
		if ( ! empty( $raw['rud_arhiviraj'] ) && current_user_can( 'publish_udruge' ) ) {
			$data['post_status'] = 'arhivirano';
		} elseif ( ! empty( $raw['ID'] ) && 'arhivirano' === get_post_status( (int) $raw['ID'] ) && empty( $raw['publish'] ) && in_array( $data['post_status'], [ 'draft', 'pending' ], true ) && empty( $raw['rud_vrati'] ) ) {
			// spremanje arhivirane udruge ostavlja je u arhivi; vraća se gumbom Objavi ili "Vrati kao nacrt"
			$data['post_status'] = 'arhivirano';
		} elseif ( ! empty( $raw['rud_vrati'] ) ) {
			$data['post_status'] = 'draft';
		}
		return $data;
	}

	public static function notices() {
		$k = 'rud_notice_' . get_current_user_id();
		$m = get_transient( $k );
		if ( $m ) {
			delete_transient( $k );
			$m = is_array( $m ) ? $m : [ [ (string) $m, 'warning' ] ];
			foreach ( $m as [ $text, $type ] ) {
				echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
			}
		}
	}

	public static function columns( $c ) {
		$out = [];
		foreach ( $c as $k => $v ) {
			if ( 'date' === $k ) {
				continue;
			}
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['rud_kontakt'] = 'Kontakt';
				$out['rud_karta'] = 'Na karti';
			}
		}
		$out['rud_mod'] = 'Ažurirano';
		return $out;
	}

	public static function column( $col, $id ) {
		if ( 'rud_kontakt' === $col ) {
			$e = get_post_meta( $id, 'rud_email', true );
			$t = get_post_meta( $id, 'rud_phone', true );
			echo esc_html( $e ?: '' ) . ( $e && $t ? '<br>' : '' ) . esc_html( $t ?: '' );
			if ( ! $e && ! $t ) {
				echo '<span class="rud-miss">Nema kontakta</span>';
			}
		} elseif ( 'rud_karta' === $col ) {
			$pr = get_post_meta( $id, 'rud_precision', true );
			if ( ! get_post_meta( $id, 'rud_lat', true ) ) {
				echo '<span class="rud-miss">Ne</span>';
			} elseif ( ! RUD_Model::pin_ok( $pr ) ) {
				echo '<span class="rud-miss">Ne, lokacija nije precizna</span>';
			} else {
				echo 'rucno' === $pr ? 'Da, ručno' : ( 'road' === $pr ? 'Da, ulica' : 'Da' );
			}
		} elseif ( 'rud_mod' === $col ) {
			echo esc_html( get_the_modified_date( 'j. n. Y.', $id ) );
		}
	}

	public static function states( $states, $p ) {
		if ( RUD_Model::CPT === $p->post_type && 'arhivirano' === $p->post_status && ( $_GET['post_status'] ?? '' ) !== 'arhivirano' ) { // phpcs:ignore WordPress.Security.NonceVerification
			$states['arhivirano'] = 'Arhivirano';
		}
		if ( RUD_Model::CPT === $p->post_type && 'arhivirano' === $p->post_status && ( $d = get_post_meta( $p->ID, 'rud_skriveno', true ) ) ) {
			$states['rud_skriveno'] = 'Skriveno skupno ' . date_i18n( 'j. n. Y.', strtotime( $d ) );
		}
		return $states;
	}

	public static function row_actions( $a, $p ) {
		if ( RUD_Model::CPT !== $p->post_type || ! current_user_can( 'publish_udruge' ) || 'trash' === $p->post_status ) {
			return $a;
		}
		unset( $a['inline hide-if-no-js'] );
		$to = 'arhivirano' === $p->post_status ? 'draft' : 'arhivirano';
		$url = wp_nonce_url( admin_url( 'admin.php?action=rud_arhiviraj&post=' . $p->ID . '&to=' . $to ), 'rud_arh_' . $p->ID );
		$a['rud_arh'] = '<a href="' . esc_url( $url ) . '">' . ( 'arhivirano' === $to ? 'Arhiviraj' : 'Vrati iz arhive (kao nacrt)' ) . '</a>';
		if ( 'publish' === $p->post_status ) {
			$a['view'] = '<a href="' . esc_url( home_url( '/udruga/' . $p->post_name . '/' ) ) . '" target="_blank">Pogledaj na stranici</a>';
		}
		return $a;
	}

	public static function action_archive() {
		$id = (int) ( $_GET['post'] ?? 0 );
		check_admin_referer( 'rud_arh_' . $id );
		if ( ! current_user_can( 'edit_udruga', $id ) || ! current_user_can( 'publish_udruge' ) ) {
			wp_die( 'Nemate ovlast.' );
		}
		if ( RUD_Model::CPT !== get_post_type( $id ) ) {
			wp_die( 'Nepoznata udruga.' );
		}
		$to = ( $_GET['to'] ?? '' ) === 'arhivirano' ? 'arhivirano' : 'draft';
		RUD_Model::notice( 'arhivirano' === $to ? 'Udruga je arhivirana i više se ne vidi na javnoj stranici.' : 'Udruga je vraćena iz arhive kao nacrt.', 'success' );
		wp_update_post( [ 'ID' => $id, 'post_status' => $to, 'rud_vrati' => 'draft' === $to ? 1 : 0, 'rud_arhiviraj' => 'arhivirano' === $to ? 1 : 0 ] );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=' . RUD_Model::CPT ) );
		exit;
	}

	public static function list_filters( $type ) {
		if ( RUD_Model::CPT !== $type ) {
			return;
		}
		foreach ( [ 'rud_opcina' => [ 'Svi gradovi i općine', 'Filtriraj po gradu ili općini' ], 'rud_interes' => [ 'Svi interesi', 'Filtriraj po interesu' ] ] as $tax => [ $all, $label ] ) {
			echo '<label class="screen-reader-text" for="' . esc_attr( $tax ) . '">' . esc_html( $label ) . '</label>';
			wp_dropdown_categories( [
				'taxonomy' => $tax, 'name' => $tax, 'id' => $tax, 'show_option_all' => $all, 'hide_empty' => false,
				'value_field' => 'slug', 'selected' => sanitize_title( wp_unslash( $_GET[ $tax ] ?? '' ) ), 'orderby' => 'name', // phpcs:ignore WordPress.Security.NonceVerification
			] );
		}
		$cur = sanitize_key( $_GET['rud_lok'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		echo '<label class="screen-reader-text" for="rud_lok">Filtriraj po lokaciji na karti</label>';
		echo '<select name="rud_lok" id="rud_lok"><option value="">Sve lokacije</option>';
		foreach ( [ 'bez' => 'Bez oznake na karti', 'ulica' => 'Oznaka na ulici, bez kućnog broja', 'rucno' => 'Ručno postavljena oznaka' ] as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
		$nema = sanitize_key( $_GET['rud_nema'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		echo '<label class="screen-reader-text" for="rud_nema">Filtriraj po podatku koji nedostaje</label>';
		echo '<select name="rud_nema" id="rud_nema"><option value="">Svi podaci</option>';
		foreach ( self::NEMA as $k => [ $l ] ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $nema, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}

	/** Filtar "nema podatka": ključ => [ oznaka, meta polja koja moraju biti prazna ]. */
	const NEMA = [
		'telefon' => [ 'Bez telefona', [ 'phone' ] ],
		'email'   => [ 'Bez e-pošte', [ 'email' ] ],
		'kontakt' => [ 'Bez telefona i e-pošte', [ 'phone', 'email' ] ],
		'adresa'  => [ 'Bez adrese', [ 'address' ] ],
		'web'     => [ 'Bez weba i društvenih mreža', [ 'website', 'social' ] ],
	];

	public static function bulk_actions( $a ) {
		if ( current_user_can( 'publish_udruge' ) ) {
			$a['rud_sakrij'] = 'Sakrij s javne stranice (arhiviraj)';
			$a['rud_vrati_javno'] = 'Vrati iz arhive na javnu stranicu';
		}
		return $a;
	}

	public static function handle_bulk( $to, $action, $ids ) {
		if ( ! in_array( $action, [ 'rud_sakrij', 'rud_vrati_javno' ], true ) || ! current_user_can( 'publish_udruge' ) ) {
			return $to;
		}
		$done = 0;
		$skip = [];
		foreach ( array_map( 'intval', (array) $ids ) as $id ) {
			$st = get_post_status( $id );
			if ( RUD_Model::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_udruga', $id ) ) {
				continue;
			}
			if ( 'rud_sakrij' === $action ) {
				if ( 'publish' === $st ) { // samo objavljene, pa vraćanje iz arhive ne objavi nacrt koji nikad nije bio javan
					wp_update_post( [ 'ID' => $id, 'post_status' => 'arhivirano', 'rud_arhiviraj' => 1 ] );
					update_post_meta( $id, 'rud_skriveno', current_time( 'Y-m-d' ) ); // oznaka u popisu: razlikuje skupno skrivene od ranije arhiviranih
					$done++;
				}
				continue;
			}
			if ( 'arhivirano' !== $st ) {
				continue;
			}
			// ista pravila kao gumb Objavi: slika bez opisa ne ide na javnu stranicu
			$logo = (int) get_post_meta( $id, 'rud_logo', true );
			$nasl = (int) get_post_thumbnail_id( $id );
			$alt = fn( $img, $k ) => '' !== trim( (string) get_post_meta( $id, 'rud_' . $k, true ) ) || '' !== trim( (string) get_post_meta( $img, '_wp_attachment_image_alt', true ) );
			if ( ( $logo && ! $alt( $logo, 'logo_alt' ) ) || ( $nasl && ! $alt( $nasl, 'naslovna_alt' ) ) ) {
				$skip[] = get_the_title( $id );
				continue;
			}
			wp_update_post( [ 'ID' => $id, 'post_status' => 'publish' ] );
			delete_post_meta( $id, 'rud_skriveno' );
			$done++;
		}
		RUD_REST::bust();
		RUD_Model::notice( 'rud_sakrij' === $action
			? sprintf( 'Sakriveno s javne stranice: %d. Zapisi su u Arhivirano i vraćaju se istom skupnom radnjom.', $done )
			: sprintf( 'Vraćeno na javnu stranicu: %d.', $done ), 'success' );
		if ( $skip ) {
			RUD_Model::notice( 'Nisu vraćene jer slika nema opis (upišite ga u kutiji Logo pa kliknite Objavi): ' . implode( ', ', array_slice( $skip, 0, 10 ) ) . ( count( $skip ) > 10 ? ' i još ' . ( count( $skip ) - 10 ) : '' ) . '.' );
		}
		return remove_query_arg( [ 'rud_sakrij', 'rud_vrati_javno' ], $to );
	}

	/** Filtar popisa po lokaciji (§4: udruge bez precizne lokacije treba moći pronaći i dopuniti). */
	public static function location_query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || RUD_Model::CPT !== $q->get( 'post_type' ) ) {
			return;
		}
		$lok = sanitize_key( $_GET['rud_lok'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$mq = [ 'relation' => 'AND' ];
		if ( 'bez' === $lok ) {
			$mq[] = [ 'relation' => 'OR',
				[ 'key' => 'rud_lat', 'compare' => 'NOT EXISTS' ],
				[ 'key' => 'rud_precision', 'value' => RUD_Model::PIN_COARSE, 'compare' => 'IN' ],
			];
		} elseif ( 'ulica' === $lok ) {
			$mq[] = [ 'key' => 'rud_precision', 'value' => 'road' ];
		} elseif ( 'rucno' === $lok ) {
			$mq[] = [ 'key' => 'rud_precision', 'value' => 'rucno' ];
		}
		$nema = sanitize_key( $_GET['rud_nema'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		foreach ( self::NEMA[ $nema ][1] ?? [] as $f ) {
			$mq[] = [ 'relation' => 'OR', [ 'key' => 'rud_' . $f, 'compare' => 'NOT EXISTS' ], [ 'key' => 'rud_' . $f, 'value' => '' ] ];
		}
		if ( count( $mq ) > 1 ) {
			$q->set( 'meta_query', $mq );
		}
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || RUD_Model::CPT !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'rud-admin', RUD_URL . 'assets/admin.css', [], RUD_VERSION );
		if ( in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			wp_enqueue_media();
			wp_enqueue_style( 'rud-maplibre', RUD_URL . 'vendor/maplibre-gl.css', [], RUD_VERSION );
			wp_enqueue_script( 'rud-maplibre', RUD_URL . 'vendor/maplibre-gl.js', [], RUD_VERSION, true );
			wp_enqueue_script( 'rud-pmtiles', RUD_URL . 'vendor/pmtiles.js', [], RUD_VERSION, true );
			wp_enqueue_script( 'rud-basemaps', RUD_URL . 'vendor/basemaps.js', [], RUD_VERSION, true );
			wp_enqueue_script( 'rud-admin', RUD_URL . 'assets/admin.js', [ 'rud-maplibre', 'rud-pmtiles', 'rud-basemaps', 'jquery' ], RUD_VERSION, true );
			wp_localize_script( 'rud-admin', 'RUD_ADMIN', [ 'base' => RUD_URL, 'map' => RUD_Basemap::url(), 'ajax' => admin_url( 'admin-ajax.php' ), 'geoNonce' => wp_create_nonce( 'rud_geokod' ), 'coarse' => RUD_Model::PIN_COARSE ] );
		}
	}
	/**
	 * Pretraživanje adrese (OpenStreetMap Nominatim, isti izvor kao pri migraciji).
	 * Upit šalje poslužitelj, ne preglednik urednika. Rezultati se pamte 30 dana, a upiti se razmiču
	 * najmanje 1 s (pravila korištenja Nominatima). Traži se samo unutar Primorsko-goranske županije.
	 */
	public static function ajax_geocode() {
		check_ajax_referer( 'rud_geokod', 'nonce' );
		if ( ! current_user_can( 'edit_udruge' ) ) {
			wp_send_json_error( [ 'msg' => 'Nemate ovlast.' ], 403 );
		}
		$q = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) ) ) );
		if ( mb_strlen( $q ) < 3 || mb_strlen( $q ) > 200 ) {
			wp_send_json_error( [ 'msg' => 'Upišite adresu sjedišta (ulica i broj, mjesto).' ] );
		}
		$key = 'rud_geo_' . md5( mb_strtolower( $q ) );
		$hits = get_transient( $key );
		if ( false === $hits ) {
			$wait = 1.1 - ( microtime( true ) - (float) get_transient( 'rud_geo_last' ) );
			if ( $wait > 0 ) {
				usleep( (int) ( min( $wait, 1.1 ) * 1e6 ) );
			}
			set_transient( 'rud_geo_last', microtime( true ), 10 );
			$url = add_query_arg( [
				'q' => rawurlencode( $q ), 'format' => 'jsonv2', 'limit' => 5, 'countrycodes' => 'hr',
				'viewbox' => '13.9,45.75,15.35,44.35', 'bounded' => 1, 'accept-language' => 'hr',
			], 'https://nominatim.openstreetmap.org/search' );
			$r = wp_remote_get( $url, [ 'timeout' => 10, 'user-agent' => 'RegistarUdruga/' . RUD_VERSION . ' (WordPress; ' . home_url( '/' ) . ')' ] );
			if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
				wp_send_json_error( [ 'msg' => 'Pretraživanje adresa trenutno ne radi. Postavite oznaku klikom na kartu.' ] );
			}
			$hits = [];
			foreach ( (array) json_decode( wp_remote_retrieve_body( $r ), true ) as $x ) {
				if ( ! is_array( $x ) || ! isset( $x['lat'], $x['lon'] ) ) {
					continue;
				}
				$t = isset( $x['addresstype'] ) && is_string( $x['addresstype'] ) && preg_match( '/^[a-z_\-]{1,30}$/', $x['addresstype'] ) ? $x['addresstype'] : 'place';
				$hits[] = [ 'lat' => round( (float) $x['lat'], 7 ), 'lng' => round( (float) $x['lon'], 7 ), 'label' => (string) ( $x['display_name'] ?? '' ), 'type' => $t ];
			}
			set_transient( $key, $hits, 30 * DAY_IN_SECONDS );
		}
		wp_send_json_success( [ 'hits' => $hits ] );
	}
}
RUD_Admin_Edit::init();
