<?php
/**
 * Podloga karte (pmtiles, fontovi, ikone, oko 115 MB) živi u wp-content/uploads/registar-udruga/karta/,
 * a ne u mapi dodatka: WordPress pri svakom ažuriranju dodatka briše njegovu mapu, a mnogi poslužitelji
 * ne primaju zip veći od nekoliko MB. Dodatak se zato instalira kao mali zip, a karta se jednom prenese
 * kroz Postavke u dijelovima (svaki manji od post_max_size), provjeri SHA-256 iz karta.json i raspakira.
 * Ako karte nema u uploads, koristi se mapa basemap/ u dodatku (razvoj, ili ručno kopirano).
 */
defined( 'ABSPATH' ) || exit;

final class RUD_Basemap {

	const OPT = 'rud_karta';
	const CHUNK = 3 * MB_IN_BYTES;

	public static function init() {
		add_action( 'wp_ajax_rud_karta_dio', [ __CLASS__, 'ajax_chunk' ] );
		add_action( 'wp_ajax_rud_karta_kraj', [ __CLASS__, 'ajax_finish' ] );
		add_action( 'admin_notices', [ __CLASS__, 'admin_notice' ] );
	}

	private static function base() {
		$u = wp_upload_dir( null, false );
		return [ trailingslashit( $u['basedir'] ) . 'registar-udruga/', trailingslashit( set_url_scheme( $u['baseurl'] ) ) . 'registar-udruga/' ];
	}

	public static function dir() {
		return self::base()[0] . 'karta/';
	}

	public static function manifest() {
		$m = json_decode( (string) @file_get_contents( RUD_DIR . 'karta.json' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return is_array( $m ) ? $m : [];
	}

	public static function in_uploads() {
		return file_exists( self::dir() . 'pgz.pmtiles' );
	}

	public static function in_plugin() {
		return file_exists( RUD_DIR . 'basemap/pgz.pmtiles' );
	}

	/** Osnovni URL podloge, sa završnom kosom crtom. */
	public static function url() {
		return self::in_uploads() ? self::base()[1] . 'karta/' : RUD_URL . 'basemap/';
	}

	/** Je li postavljena upravo verzija karte koju ovaj dodatak očekuje. */
	public static function current() {
		$m = self::manifest();
		$o = (array) get_option( self::OPT, [] );
		return self::in_uploads() && ! empty( $m['sha256'] ) && ( $o['sha256'] ?? '' ) === $m['sha256'];
	}

	public static function admin_notice() {
		if ( ! current_user_can( 'rud_manage' ) || self::current() || self::in_plugin() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, 'rud-postavke' ) ) {
			return;
		}
		$msg = self::in_uploads() ? 'Dostupna je nova verzija karte za registar.' : 'Karta registra još nije postavljena, pa javna stranica prikazuje udruge bez podloge karte.';
		echo '<div class="notice notice-warning"><p>' . esc_html( $msg ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=' . RUD_Model::CPT . '&page=rud-postavke#rud-karta' ) ) . '">Postavi kartu</a></p></div>';
	}

	private static function check() {
		check_ajax_referer( 'rud_karta' );
		if ( ! current_user_can( 'rud_manage' ) ) {
			wp_send_json_error( [ 'msg' => 'Nemate ovlast.' ], 403 );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$b = self::base()[0];
		if ( ! wp_mkdir_p( $b ) || ! wp_is_writable( $b ) ) {
			wp_send_json_error( [ 'msg' => 'Mapa ' . $b . ' nije upisiva.' ], 500 );
		}
		return $b . 'karta-prijenos.part';
	}

	/** Dodaje jedan dio na kraj privremene datoteke. Pomak mora biti jednak trenutnoj veličini (nastavak nakon prekida). */
	public static function ajax_chunk() {
		$part = self::check();
		$m = self::manifest();
		$offset = isset( $_GET['offset'] ) ? (int) $_GET['offset'] : -1; // phpcs:ignore WordPress.Security.NonceVerification
		clearstatcache();
		$have = file_exists( $part ) ? filesize( $part ) : 0;
		if ( 0 === $offset && $have ) {
			wp_delete_file( $part );
			$have = 0;
		}
		if ( $offset !== $have ) {
			wp_send_json_success( [ 'size' => $have ] ); // klijent nastavlja od stvarne veličine
		}
		$in = fopen( 'php://input', 'rb' );
		$out = fopen( $part, 'ab' );
		if ( ! $in || ! $out ) {
			wp_send_json_error( [ 'msg' => 'Ne mogu pisati privremenu datoteku.' ], 500 );
		}
		$n = stream_copy_to_stream( $in, $out, self::CHUNK + 1 );
		fclose( $in );
		fclose( $out );
		clearstatcache();
		$size = filesize( $part );
		if ( $n > self::CHUNK || ( ! empty( $m['size'] ) && $size > (int) $m['size'] ) ) {
			wp_delete_file( $part );
			wp_send_json_error( [ 'msg' => 'Datoteka je veća od očekivane. Odaberite datoteku registar-karta-….rudk koja je došla s ovom verzijom dodatka.' ], 400 );
		}
		wp_send_json_success( [ 'size' => $size ] );
	}

	/** Provjera SHA-256 i raspakiravanje u karta/ (preko privremene mape, pa zamjena). */
	public static function ajax_finish() {
		$part = self::check();
		$m = self::manifest();
		clearstatcache();
		if ( ! file_exists( $part ) ) {
			wp_send_json_error( [ 'msg' => 'Nema prenesene datoteke.' ], 400 );
		}
		$sha = hash_file( 'sha256', $part );
		if ( empty( $m['sha256'] ) || ! hash_equals( $m['sha256'], $sha ) ) {
			wp_delete_file( $part );
			wp_send_json_error( [ 'msg' => 'Datoteka nije ispravna ili nije za ovu verziju dodatka (provjera SHA-256). Prenesite je ponovno.' ], 400 );
		}
		$err = self::unpack( $part );
		wp_delete_file( $part );
		if ( $err ) {
			wp_send_json_error( [ 'msg' => $err ], 500 );
		}
		update_option( self::OPT, [ 'sha256' => $sha, 't' => time(), 'files' => (int) ( $m['files'] ?? 0 ) ], false );
		RUD_Log::add( 'postavke', 0, 'karta postavljena (' . (int) ( $m['files'] ?? 0 ) . ' datoteka, ' . substr( $sha, 0, 8 ) . ')' );
		wp_send_json_success( [ 'msg' => 'Karta je postavljena.' ] );
	}

	private static function unpack( $file ) {
		$f = fopen( $file, 'rb' );
		if ( ! $f || 'RUDKARTA' !== fread( $f, 8 ) ) {
			return 'Neispravan format datoteke.';
		}
		$len = unpack( 'N', fread( $f, 4 ) )[1];
		$list = json_decode( (string) fread( $f, $len ), true );
		if ( ! is_array( $list ) ) {
			return 'Neispravno zaglavlje datoteke.';
		}
		$total = 12 + $len;
		foreach ( $list as $e ) {
			$p = (string) ( $e['p'] ?? '' );
			if ( ! preg_match( '#^[A-Za-z0-9 ._@/-]+$#', $p ) || str_contains( $p, '..' ) || str_starts_with( $p, '/' ) || ! preg_match( '#\.(pmtiles|pbf|json|png)$#', $p ) ) {
				return 'Neispravna putanja u datoteci: ' . $p;
			}
			$total += (int) $e['s'];
		}
		if ( $total !== filesize( $file ) ) {
			return 'Veličina datoteke ne odgovara popisu.';
		}
		$b = self::base()[0];
		$new = $b . 'karta-nova/';
		self::rrmdir( $new );
		foreach ( $list as $e ) {
			$dest = $new . $e['p'];
			wp_mkdir_p( dirname( $dest ) );
			$o = fopen( $dest, 'wb' );
			if ( ! $o || stream_copy_to_stream( $f, $o, (int) $e['s'] ) !== (int) $e['s'] ) {
				return 'Raspakiravanje nije uspjelo kod ' . $e['p'] . '.';
			}
			fclose( $o );
		}
		fclose( $f );
		$old = $b . 'karta-stara/';
		self::rrmdir( $old );
		if ( is_dir( self::dir() ) && ! rename( self::dir(), $old ) ) {
			return 'Ne mogu zamijeniti staru kartu.';
		}
		if ( ! rename( $new, self::dir() ) ) {
			return 'Ne mogu postaviti novu kartu.';
		}
		self::rrmdir( $old );
		return '';
	}

	/** Briše mapu samo unutar uploads/registar-udruga/. */
	public static function rrmdir( $dir ) {
		$root = self::base()[0];
		if ( ! is_dir( $dir ) || ! str_starts_with( wp_normalize_path( $dir ), wp_normalize_path( $root ) ) ) {
			return;
		}
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $x ) {
			$x->isDir() ? rmdir( $x->getPathname() ) : unlink( $x->getPathname() );
		}
		rmdir( $dir );
	}

	/** Kartica u Postavkama (izvan obrasca postavki). */
	public static function settings_card() {
		$m = self::manifest();
		$o = (array) get_option( self::OPT, [] );
		if ( self::current() ) {
			$status = 'Karta je postavljena (' . wp_date( 'j. n. Y.', (int) ( $o['t'] ?? time() ) ) . ').';
		} elseif ( self::in_uploads() ) {
			$status = 'Postavljena je starija verzija karte. Prenesite novu datoteku koja je došla s ovom verzijom dodatka.';
		} elseif ( self::in_plugin() ) {
			$status = 'Karta se učitava iz mape dodatka. Prijenos ovdje nije potreban, ali je preporučen: ažuriranje dodatka briše tu mapu.';
		} else {
			$status = 'Karta još nije postavljena.';
		}
		$name = 'registar-karta-' . substr( (string) ( $m['sha256'] ?? '' ), 0, 8 ) . '.rudk';
		$cfg = [
			'url' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'rud_karta' ),
			'chunk' => self::CHUNK,
			'size' => (int) ( $m['size'] ?? 0 ),
		];
		?>
		<div class="card" id="rud-karta" style="padding:16px 20px;max-width:none">
			<h2>Karta</h2>
			<p id="rud-karta-status"><?php echo esc_html( $status ); ?></p>
			<p class="description">Podloga karte dolazi kao zasebna datoteka <code><?php echo esc_html( $name ); ?></code> (<?php echo esc_html( size_format( (int) ( $m['size'] ?? 0 ), 0 ) ); ?>) uz ovu verziju dodatka. Prenosi se u dijelovima, pa ograničenje veličine prijenosa na poslužitelju ne smeta. Prekinuti prijenos nastavlja se od mjesta gdje je stao.</p>
			<p><label for="rud-karta-file">Datoteka karte</label><br><input type="file" id="rud-karta-file" accept=".rudk"></p>
			<p><button type="button" class="button button-primary" id="rud-karta-go">Prenesi kartu</button></p>
			<p><progress id="rud-karta-prog" max="100" value="0" style="width:100%;max-width:480px" hidden></progress></p>
			<p id="rud-karta-msg" role="status" aria-live="polite"></p>
		</div>
		<script>
		(function () {
			const C = <?php echo wp_json_encode( $cfg ); ?>;
			const $ = id => document.getElementById(id), msg = t => { $('rud-karta-msg').textContent = t; };
			const call = async (action, q, body) => {
				const r = await fetch(C.url + '?action=' + action + '&_ajax_nonce=' + C.nonce + (q || ''), { method: 'POST', credentials: 'same-origin', body: body || null, headers: { 'Content-Type': 'application/octet-stream' } });
				let j = null; try { j = await r.json(); } catch (e) {}
				if (!j || !j.success) throw new Error((j && j.data && j.data.msg) || ('Greška poslužitelja (' + r.status + ').'));
				return j.data;
			};
			$('rud-karta-go').addEventListener('click', async () => {
				const f = $('rud-karta-file').files[0];
				if (!f) { msg('Najprije odaberite datoteku karte.'); return; }
				if (C.size && f.size !== C.size) { msg('Ova datoteka nije za ovu verziju dodatka (očekivana veličina ' + C.size + ' B).'); return; }
				const btn = $('rud-karta-go'), p = $('rud-karta-prog');
				btn.disabled = true; p.hidden = false;
				try {
					let off = (await call('rud_karta_dio', '&offset=-1')).size, tries = 0; // nastavak od već prenesenog
					if (off > f.size) off = 0;
					while (off < f.size) {
						try {
							const d = await call('rud_karta_dio', '&offset=' + off, f.slice(off, Math.min(off + C.chunk, f.size)));
							off = d.size; tries = 0;
						} catch (e) { if (++tries > 4) throw e; await new Promise(r => setTimeout(r, 2000 * tries)); }
						p.value = Math.floor(off / f.size * 100);
						msg('Prenosim kartu: ' + p.value + ' %');
					}
					msg('Provjeravam i raspakiravam...');
					const d = await call('rud_karta_kraj');
					msg(d.msg); $('rud-karta-status').textContent = d.msg;
				} catch (e) { msg(e.message + ' Kliknite ponovno "Prenesi kartu" za nastavak.'); }
				btn.disabled = false;
			});
		})();
		</script>
		<?php
	}
}
RUD_Basemap::init();
