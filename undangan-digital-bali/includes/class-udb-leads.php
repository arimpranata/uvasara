<?php
/**
 * Leads B2B: calon klien usaha (WO, EO, fotografer, venue, percetakan, instansi).
 *
 * - Formulir publik (UDB_Leads::form(), shortcode [udb_kerja_sama]) dengan pemberitahuan UU PDP.
 * - Undangan → Leads: pipeline status, jadwal tindak lanjut, catatan, WhatsApp dengan templat pesan,
 *   tambah manual, impor/ekspor CSV, dan pintasan pencarian prospek di Google Maps.
 * - Pesan ke prospek selalu dikirim admin sendiri, satu per satu; plugin tidak mengirim massal.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Leads {

	const DB_VERSION  = '1';
	const PDP_VERSION = '2026-12-22';
	const TPL_OPTION  = 'udb_leads_pesan';
	const KEEP_DAYS   = 730; // Lead yang tidak menjadi klien dihapus setelah ini.
	const IMPORT_MAX  = 1000;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'install' ), 6 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_udb_lead_kirim', array( __CLASS__, 'fallback_post' ) );
		add_action( 'admin_post_nopriv_udb_lead_kirim', array( __CLASS__, 'fallback_post' ) );
		add_shortcode( 'udb_kerja_sama', array( __CLASS__, 'form' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_udb_leads', array( __CLASS__, 'admin_action' ) );
		add_action( 'udb_bayar_harian', array( __CLASS__, 'cleanup' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'udb_leads';
	}

	public static function install() {
		if ( get_option( 'udb_leads_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nama varchar(100) NOT NULL DEFAULT '',
			usaha varchar(150) NOT NULL DEFAULT '',
			jenis varchar(20) NOT NULL DEFAULT 'lain',
			email varchar(120) NOT NULL DEFAULT '',
			wa varchar(20) NOT NULL DEFAULT '',
			kota varchar(80) NOT NULL DEFAULT '',
			volume varchar(10) NOT NULL DEFAULT '',
			pesan text NOT NULL,
			sumber varchar(10) NOT NULL DEFAULT 'manual',
			asal varchar(200) NOT NULL DEFAULT '',
			status varchar(12) NOT NULL DEFAULT 'baru',
			catatan text NOT NULL,
			tindak_lanjut date NULL,
			pdp text NOT NULL,
			dibuat datetime NOT NULL,
			diubah datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY email (email),
			KEY wa (wa)
		) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'udb_leads_db', self::DB_VERSION );
	}

	/* ------------------------------------------------------------------ */
	/* Pilihan                                                             */
	/* ------------------------------------------------------------------ */

	public static function jenis() {
		return array(
			'wo'         => __( 'Wedding organizer (WO)', 'undangan-digital-bali' ),
			'eo'         => __( 'Event organizer (EO)', 'undangan-digital-bali' ),
			'foto'       => __( 'Fotografer / videografer', 'undangan-digital-bali' ),
			'mua'        => __( 'Sanggar rias / MUA', 'undangan-digital-bali' ),
			'venue'      => __( 'Venue / hotel / vila', 'undangan-digital-bali' ),
			'catering'   => __( 'Catering / dekorasi', 'undangan-digital-bali' ),
			'percetakan' => __( 'Percetakan / suvenir', 'undangan-digital-bali' ),
			'instansi'   => __( 'Perusahaan / instansi', 'undangan-digital-bali' ),
			'lain'       => __( 'Lainnya', 'undangan-digital-bali' ),
		);
	}

	public static function volume() {
		return array(
			'1-3'   => __( '1–3 acara per bulan', 'undangan-digital-bali' ),
			'4-10'  => __( '4–10 acara per bulan', 'undangan-digital-bali' ),
			'10+'   => __( 'Lebih dari 10 acara per bulan', 'undangan-digital-bali' ),
			'belum' => __( 'Belum tahu', 'undangan-digital-bali' ),
		);
	}

	public static function statuses() {
		return array(
			'baru'      => __( 'Baru', 'undangan-digital-bali' ),
			'dihubungi' => __( 'Dihubungi', 'undangan-digital-bali' ),
			'tertarik'  => __( 'Tertarik', 'undangan-digital-bali' ),
			'deal'      => __( 'Jadi klien', 'undangan-digital-bali' ),
			'batal'     => __( 'Tidak lanjut', 'undangan-digital-bali' ),
			'jangan'    => __( 'Jangan hubungi', 'undangan-digital-bali' ),
		);
	}

	public static function sources() {
		return array( 'web' => __( 'Formulir web', 'undangan-digital-bali' ), 'manual' => __( 'Ditambah admin', 'undangan-digital-bali' ), 'impor' => __( 'Impor CSV', 'undangan-digital-bali' ) );
	}

	/** Nomor WhatsApp dalam format 62…, atau '' bila tidak masuk akal. */
	public static function normalize_wa( $n ) {
		$d = preg_replace( '/\D/', '', (string) $n );
		if ( '' !== $d && '0' === $d[0] ) {
			$d = '62' . ltrim( $d, '0' );
		} elseif ( '' !== $d && '8' === $d[0] ) {
			$d = '62' . $d;
		}
		return strlen( $d ) >= 9 && strlen( $d ) <= 15 ? $d : '';
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
	}

	private static function clean( $p ) {
		$cut = function ( $k, $n ) use ( $p ) {
			return mb_substr( trim( sanitize_text_field( (string) ( $p[ $k ] ?? '' ) ) ), 0, $n );
		};
		$jenis = sanitize_key( $p['jenis'] ?? '' );
		$vol   = (string) ( $p['volume'] ?? '' );
		return array(
			'nama'   => $cut( 'nama', 100 ),
			'usaha'  => $cut( 'usaha', 150 ),
			'jenis'  => isset( self::jenis()[ $jenis ] ) ? $jenis : 'lain',
			'email'  => mb_substr( sanitize_email( (string) ( $p['email'] ?? '' ) ), 0, 120 ),
			'wa'     => self::normalize_wa( $p['wa'] ?? '' ),
			'kota'   => $cut( 'kota', 80 ),
			'volume' => isset( self::volume()[ $vol ] ) ? $vol : '',
			'pesan'  => mb_substr( trim( sanitize_textarea_field( (string) ( $p['pesan'] ?? '' ) ) ), 0, 1000 ),
		);
	}

	private static function insert( $d ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$wpdb->insert( self::table(), array_merge( array( 'pesan' => '', 'catatan' => '', 'pdp' => '', 'dibuat' => $now, 'diubah' => $now ), $d ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	/** Lead yang sama (email atau WhatsApp), atau null. */
	private static function duplicate( $email, $wa ) {
		global $wpdb;
		if ( '' === $email && '' === $wa ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE (email <> '' AND email = %s) OR (wa <> '' AND wa = %s) ORDER BY id DESC LIMIT 1", $email, $wa ) ); // phpcs:ignore WordPress.DB
	}

	private static function append_note( $lead, $text ) {
		return trim( '[' . current_time( 'j M Y H:i' ) . '] ' . $text . "\n" . $lead->catatan );
	}

	/* ------------------------------------------------------------------ */
	/* Formulir publik                                                     */
	/* ------------------------------------------------------------------ */

	public static function routes() {
		register_rest_route( 'udb/v1', '/lead', array(
			'methods'             => 'POST',
			'callback'            => function ( WP_REST_Request $req ) {
				$r = self::submit( $req->get_params() );
				return is_wp_error( $r ) ? $r : array( 'ok' => true );
			},
			'permission_callback' => '__return_true', // Formulir publik: tanpa nonce karena halaman di-cache; dilindungi honeypot & batas kiriman.
		) );
	}

	/** Kiriman tanpa JavaScript. */
	public static function fallback_post() {
		$r    = self::submit( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification -- lihat routes().
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'lead', is_wp_error( $r ) ? $r->get_error_code() : 'ok', remove_query_arg( 'lead', $back ) ) . '#form-kerja-sama' );
		exit;
	}

	private static function errors() {
		return array(
			'nama'   => __( 'Isi nama dan nama usaha Anda.', 'undangan-digital-bali' ),
			'kontak' => __( 'Isi email atau nomor WhatsApp yang benar agar kami bisa membalas.', 'undangan-digital-bali' ),
			'cepat'  => __( 'Terlalu banyak kiriman. Coba lagi beberapa menit lagi.', 'undangan-digital-bali' ),
		);
	}

	private static function submit( $p ) {
		if ( ! empty( $p['website'] ) ) {
			return true; // Honeypot.
		}
		$d = self::clean( $p );
		$e = self::errors();
		if ( '' === $d['nama'] || '' === $d['usaha'] ) {
			return new WP_Error( 'nama', $e['nama'], array( 'status' => 400 ) );
		}
		if ( ( '' === $d['email'] && '' === $d['wa'] ) || ( ! empty( $p['email'] ) && ! is_email( $d['email'] ) ) || ( ! empty( $p['wa'] ) && '' === $d['wa'] ) ) {
			return new WP_Error( 'kontak', $e['kontak'], array( 'status' => 400 ) );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'udb_rl_' . md5( 'lead|' . $ip . wp_salt() );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			return new WP_Error( 'cepat', $e['cepat'], array( 'status' => 429 ) );
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

		$d['sumber'] = 'web';
		$d['asal']   = mb_substr( esc_url_raw( strtok( (string) wp_get_referer(), '?' ) ), 0, 200 );
		$d['pdp']    = wp_json_encode(
			array(
				'tujuan'  => 'penawaran-kerja-sama',
				'konteks' => 'form-kerja-sama',
				'versi'   => mb_substr( sanitize_text_field( (string) ( $p['pdp_notice_version'] ?? self::PDP_VERSION ) ), 0, 20 ),
				'waktu'   => current_time( 'mysql', true ),
				'promosi' => ! empty( $p['pdp_consent_promosi'] ),
			)
		);
		$old = self::duplicate( $d['email'], $d['wa'] );
		if ( $old ) {
			// Menghubungi lagi: data lama tidak ditimpa (pengirim belum tentu orang yang sama); isian baru
			// melengkapi kolom kosong dan seluruhnya tercatat di catatan.
			global $wpdb;
			$isi = implode( ' · ', array_filter( array( $d['nama'], $d['usaha'], $d['email'], $d['wa'], $d['kota'], $d['pesan'], ! empty( $p['pdp_consent_promosi'] ) ? __( 'setuju info promo', 'undangan-digital-bali' ) : '' ) ) );
			$set = array(
				'catatan' => mb_substr( self::append_note( $old, __( 'Mengirim formulir lagi:', 'undangan-digital-bali' ) . ' ' . $isi ), 0, 5000 ),
				'diubah'  => current_time( 'mysql', true ),
				'status'  => in_array( $old->status, array( 'batal', 'jangan' ), true ) ? 'baru' : $old->status,
			);
			foreach ( array( 'nama', 'usaha', 'email', 'wa', 'kota', 'volume', 'pesan', 'pdp' ) as $k ) {
				if ( '' === (string) $old->$k && '' !== (string) $d[ $k ] ) {
					$set[ $k ] = $d[ $k ];
				}
			}
			$wpdb->update( self::table(), $set, array( 'id' => $old->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$id = (int) $old->id;
		} else {
			$id = self::insert( $d );
		}
		$to = (string) UDB_Settings::get( 'email_admin', get_option( 'admin_email' ) );
		// Email hanya memuat nama usaha; kontak dan pesan dibuka di wp-admin.
		wp_mail(
			$to,
			sprintf( '[%s] Lead B2B baru: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $d['usaha'] ),
			sprintf( "Ada permintaan kerja sama baru.\n\nUsaha: %s\nJenis: %s\nKota: %s\n\nBuka dan balas di:\n%s", $d['usaha'], self::jenis()[ $d['jenis'] ], $d['kota'] ? $d['kota'] : '-', self::url( array( 'lead' => $id ) ) )
		);
		do_action( 'udb_lead_baru', $id );
		return $id;
	}

	/** Cetak/kembalikan formulir kerja sama. */
	public static function form() {
		$st   = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$err  = self::errors();
		$priv = get_privacy_policy_url();
		$wa   = UDB_Bayar::wa_url( __( 'Halo Uvasara, saya sudah mengisi formulir kerja sama dan ingin berdiskusi.', 'undangan-digital-bali' ) );
		$site = get_bloginfo( 'name' );
		ob_start();
		?>
		<div class="udb-lead" id="form-kerja-sama">
			<div class="udb-lead__ok" data-lead-ok tabindex="-1" <?php echo 'ok' === $st ? '' : 'hidden'; ?>>
				<h3><?php esc_html_e( 'Terima kasih, permintaan Anda sudah kami terima', 'undangan-digital-bali' ); ?></h3>
				<p><?php esc_html_e( 'Tim kami akan menghubungi Anda lewat kontak yang Anda isi.', 'undangan-digital-bali' ); ?></p>
				<?php if ( $wa ) : ?><p><a class="btn btn--ghost" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ingin lebih cepat? Buka WhatsApp', 'undangan-digital-bali' ); ?></a></p><?php endif; ?>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-api="<?php echo esc_url( rest_url( 'udb/v1/lead' ) ); ?>" <?php echo 'ok' === $st ? 'hidden' : ''; ?>>
				<input type="hidden" name="action" value="udb_lead_kirim">
				<p class="udb-lead__err" data-lead-err role="alert" <?php echo isset( $err[ $st ] ) ? '' : 'hidden'; ?>><?php echo esc_html( $err[ $st ] ?? '' ); ?></p>
				<div class="udb-lead__row">
					<label><span><?php esc_html_e( 'Nama Anda', 'undangan-digital-bali' ); ?></span><input type="text" name="nama" maxlength="100" required autocomplete="name"></label>
					<label><span><?php esc_html_e( 'Nama usaha', 'undangan-digital-bali' ); ?></span><input type="text" name="usaha" maxlength="150" required autocomplete="organization"></label>
				</div>
				<div class="udb-lead__row">
					<label><span><?php esc_html_e( 'Bidang usaha', 'undangan-digital-bali' ); ?></span><select name="jenis"><?php foreach ( self::jenis() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
					<label><span><?php esc_html_e( 'Kota', 'undangan-digital-bali' ); ?></span><input type="text" name="kota" maxlength="80" autocomplete="address-level2"></label>
				</div>
				<div class="udb-lead__row">
					<label><span><?php esc_html_e( 'WhatsApp', 'undangan-digital-bali' ); ?></span><input type="tel" name="wa" maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx"></label>
					<label><span><?php esc_html_e( 'Email', 'undangan-digital-bali' ); ?></span><input type="email" name="email" maxlength="120" autocomplete="email"></label>
				</div>
				<p class="udb-lead__hint"><?php esc_html_e( 'Isi salah satu: WhatsApp atau email.', 'undangan-digital-bali' ); ?></p>
				<label><span><?php esc_html_e( 'Perkiraan jumlah acara', 'undangan-digital-bali' ); ?></span><select name="volume"><?php foreach ( self::volume() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, 'belum' ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
				<label><span><?php esc_html_e( 'Kebutuhan Anda (opsional)', 'undangan-digital-bali' ); ?></span><textarea name="pesan" rows="4" maxlength="1000"></textarea></label>
				<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="udb-lead__hp">
				<input type="hidden" name="pdp_context" value="form-kerja-sama">
				<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( self::PDP_VERSION ); ?>">
				<div class="udb-lead__pdp">
					<p><?php echo esc_html( sprintf( __( '%s memakai data ini untuk membalas dan menyiapkan penawaran kerja sama yang Anda minta.', 'undangan-digital-bali' ), $site ) ); ?><?php if ( $priv ) : ?> <a href="<?php echo esc_url( $priv ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'undangan-digital-bali' ); ?></a><?php endif; ?></p>
					<details>
						<summary><?php esc_html_e( 'Rincian pemrosesan data pribadi', 'undangan-digital-bali' ); ?></summary>
						<ul>
							<li><?php esc_html_e( 'Dasar pemrosesan: memenuhi permintaan Anda sebelum perjanjian kerja sama (UU 27/2022 Pasal 20 ayat 2 huruf b). Info promo hanya dengan persetujuan Anda.', 'undangan-digital-bali' ); ?></li>
							<li><?php esc_html_e( 'Tujuan: membalas permintaan, menyusun penawaran, dan mencatat tindak lanjutnya.', 'undangan-digital-bali' ); ?></li>
							<li><?php esc_html_e( 'Data: nama, nama dan bidang usaha, kota, WhatsApp dan/atau email, perkiraan jumlah acara, dan pesan Anda.', 'undangan-digital-bali' ); ?></li>
							<li><?php echo esc_html( sprintf( __( 'Penyimpanan: selama kerja sama berjalan. Bila tidak berlanjut, data dihapus otomatis %d bulan setelah kontak terakhir.', 'undangan-digital-bali' ), (int) round( self::KEEP_DAYS / 30.4 ) ) ); ?></li>
							<li><?php esc_html_e( 'Penerima: hanya admin pengelola situs. Bila kami membalas lewat WhatsApp, pesan melewati layanan Meta yang servernya di luar negeri.', 'undangan-digital-bali' ); ?></li>
							<li><?php esc_html_e( 'Hak Anda: meminta akses, perbaikan, penghapusan, atau berhenti dihubungi, lewat kontak di Kebijakan Privasi. Kami menanggapi dalam 3 × 24 jam.', 'undangan-digital-bali' ); ?></li>
						</ul>
					</details>
					<label class="udb-lead__check"><input type="checkbox" name="pdp_consent_promosi" value="1"> <span><?php esc_html_e( 'Saya juga ingin menerima info promo dan fitur baru (opsional).', 'undangan-digital-bali' ); ?></span></label>
				</div>
				<button type="submit" class="btn btn--gold btn--lg"><?php esc_html_e( 'Kirim permintaan', 'undangan-digital-bali' ); ?></button>
				<p class="udb-lead__hint"><?php echo esc_html( sprintf( __( 'Dengan menekan "Kirim permintaan", Anda meminta %s memproses data di atas untuk membalas Anda.', 'undangan-digital-bali' ), $site ) ); ?></p>
			</form>
		</div>
		<script>
		(function () {
			var box = document.getElementById('form-kerja-sama'), f = box && box.querySelector('form');
			if (!f || !window.fetch || !window.FormData || f.dataset.ready) return;
			f.dataset.ready = '1';
			var err = box.querySelector('[data-lead-err]'), ok = box.querySelector('[data-lead-ok]'), btn = f.querySelector('button[type=submit]');
			var fail = function (t) { err.textContent = t; err.hidden = false; btn.disabled = false; err.scrollIntoView({ block: 'center' }); };
			f.addEventListener('submit', function (e) {
				e.preventDefault();
				err.hidden = true; btn.disabled = true;
				fetch(f.dataset.api, { method: 'POST', credentials: 'same-origin', body: new FormData(f) })
					.then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
					.then(function (x) {
						if (!x.ok) { fail(x.d.message || <?php echo wp_json_encode( __( 'Gagal mengirim. Coba lagi.', 'undangan-digital-bali' ) ); ?>); return; }
						f.hidden = true; ok.hidden = false; ok.focus();
					})
					.catch(function () { fail(<?php echo wp_json_encode( __( 'Gagal mengirim. Periksa koneksi lalu coba lagi.', 'undangan-digital-bali' ) ); ?>); });
			});
		})();
		</script>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ */
	/* Privasi                                                             */
	/* ------------------------------------------------------------------ */

	/** Harian: hapus lead yang tidak menjadi klien dan lama tidak disentuh. */
	public static function cleanup() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . " WHERE status <> 'deal' AND diubah < %s", gmdate( 'Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function register_exporter( $e ) {
		$e['udb-leads'] = array( 'exporter_friendly_name' => __( 'Leads kerja sama', 'undangan-digital-bali' ), 'callback' => array( __CLASS__, 'export' ) );
		return $e;
	}

	public static function register_eraser( $e ) {
		$e['udb-leads'] = array( 'eraser_friendly_name' => __( 'Leads kerja sama', 'undangan-digital-bali' ), 'callback' => array( __CLASS__, 'erase' ) );
		return $e;
	}

	public static function export( $email ) {
		global $wpdb;
		$out = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE email = %s', $email ) ) as $r ) { // phpcs:ignore WordPress.DB
			$data = array();
			foreach ( array( 'nama', 'usaha', 'jenis', 'email', 'wa', 'kota', 'volume', 'pesan', 'catatan', 'status', 'dibuat' ) as $k ) {
				if ( '' !== (string) $r->$k ) {
					$data[] = array( 'name' => ucfirst( $k ), 'value' => $r->$k );
				}
			}
			$out[] = array( 'group_id' => 'udb-leads', 'group_label' => __( 'Leads kerja sama', 'undangan-digital-bali' ), 'item_id' => 'lead-' . $r->id, 'data' => $data );
		}
		return array( 'data' => $out, 'done' => true );
	}

	public static function erase( $email ) {
		global $wpdb;
		$n = '' !== (string) $email ? (int) $wpdb->delete( self::table(), array( 'email' => $email ) ) : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	/* ------------------------------------------------------------------ */
	/* Admin                                                               */
	/* ------------------------------------------------------------------ */

	public static function admin_menu() {
		global $wpdb;
		$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status = 'baru' AND sumber = 'web'" ); // phpcs:ignore WordPress.DB
		add_submenu_page( 'edit.php?post_type=' . UDB_POST_TYPE, __( 'Leads B2B', 'undangan-digital-bali' ), __( 'Leads B2B', 'undangan-digital-bali' ) . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'manage_options', 'udb-leads', array( __CLASS__, 'admin_page' ) );
	}

	private static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'post_type' => UDB_POST_TYPE, 'page' => 'udb-leads' ), $args ), admin_url( 'edit.php' ) );
	}

	public static function template() {
		$t = (string) get_option( self::TPL_OPTION, '' );
		return '' !== $t ? $t : __( "Halo {nama}, saya dari Uvasara, layanan undangan digital di Bali.\n\nKami bekerja sama dengan usaha seperti {usaha}: undangan digital untuk klien Anda, dengan komisi mitra untuk setiap paket yang memenuhi syarat.\n\nBoleh saya kirimkan contohnya? Info lengkap: {tautan}\n\nBila tidak berkenan dihubungi lagi, cukup balas TIDAK. Terima kasih.", 'undangan-digital-bali' );
	}

	private static function message( $lead ) {
		$link = function_exists( 'uvasara_b2b_url' ) ? uvasara_b2b_url() : UDB_Portal::url( 'mitra' );
		return strtr( self::template(), array( '{nama}' => $lead->nama ? $lead->nama : __( 'Bapak/Ibu', 'undangan-digital-bali' ), '{usaha}' => $lead->usaha ? $lead->usaha : __( 'Anda', 'undangan-digital-bali' ), '{tautan}' => $link ) );
	}

	private static function csv_cell( $v ) {
		$v = (string) $v;
		return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; // Cegah rumus saat dibuka di Excel.
	}

	public static function admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'undangan-digital-bali' ), 403 );
		}
		check_admin_referer( 'udb_leads' );
		global $wpdb;
		$op   = isset( $_REQUEST['op'] ) ? sanitize_key( wp_unslash( $_REQUEST['op'] ) ) : '';
		$id   = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		$lead = $id ? self::get( $id ) : null;
		$post = wp_unslash( $_POST );
		$now  = current_time( 'mysql', true );
		$args = array( 'msg' => 'disimpan' );

		if ( 'simpan' === $op ) {
			$d = self::clean( $post );
			if ( '' === $d['usaha'] && '' === $d['nama'] ) {
				wp_safe_redirect( self::url( array( 'msg' => 'kurang', 'lead' => $lead ? $id : 'baru' ) ) );
				exit;
			}
			$st                 = sanitize_key( $post['status'] ?? 'baru' );
			$tl                 = (string) ( $post['tindak_lanjut'] ?? '' );
			$d['status']        = isset( self::statuses()[ $st ] ) ? $st : 'baru';
			$d['tindak_lanjut'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $tl ) ? $tl : null;
			$d['catatan']       = mb_substr( sanitize_textarea_field( (string) ( $post['catatan'] ?? '' ) ), 0, 5000 );
			$d['asal']          = mb_substr( sanitize_text_field( (string) ( $post['asal'] ?? '' ) ), 0, 200 );
			$d['diubah']        = $now;
			if ( $lead ) {
				$wpdb->update( self::table(), $d, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$dup = self::duplicate( $d['email'], $d['wa'] );
				if ( $dup ) {
					wp_safe_redirect( self::url( array( 'msg' => 'ganda', 'lead' => $dup->id ) ) );
					exit;
				}
				$id = self::insert( $d + array( 'sumber' => 'manual' ) );
			}
			$args['lead'] = $id;
		} elseif ( 'status' === $op && $lead ) {
			$st = sanitize_key( $post['status'] ?? '' );
			if ( isset( self::statuses()[ $st ] ) ) {
				$wpdb->update( self::table(), array( 'status' => $st, 'diubah' => $now ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			$args += array_filter( array( 'st' => sanitize_key( $post['f_st'] ?? '' ), 'jenis' => sanitize_key( $post['f_jenis'] ?? '' ), 's' => sanitize_text_field( $post['f_s'] ?? '' ) ) );
		} elseif ( 'wa' === $op && $lead && $lead->wa && 'jangan' !== $lead->status ) {
			$set = array( 'diubah' => $now, 'catatan' => self::append_note( $lead, __( 'WhatsApp dibuka.', 'undangan-digital-bali' ) ) );
			if ( 'baru' === $lead->status ) {
				$set['status'] = 'dihubungi';
			}
			$wpdb->update( self::table(), $set, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			// Lead dari formulir sudah menunggu balasan: buka percakapan kosong, bukan pesan perkenalan.
			$text = 'web' === $lead->sumber ? sprintf( __( 'Halo %1$s, terima kasih sudah menghubungi Uvasara tentang kerja sama untuk %2$s.', 'undangan-digital-bali' ), $lead->nama, $lead->usaha ) : self::message( $lead );
			wp_redirect( 'https://wa.me/' . $lead->wa . '?text=' . rawurlencode( $text ) ); // phpcs:ignore WordPress.Security.SafeRedirect -- alamat tetap wa.me.
			exit;
		} elseif ( 'hapus' === $op && $lead ) {
			$wpdb->delete( self::table(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$args = array( 'msg' => 'dihapus' );
		} elseif ( 'pesan' === $op ) {
			update_option( self::TPL_OPTION, mb_substr( sanitize_textarea_field( (string) ( $post['templat'] ?? '' ) ), 0, 1500 ), false );
		} elseif ( 'ekspor' === $op ) {
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="leads-' . current_time( 'Y-m-d' ) . '.csv"' );
			$out  = fopen( 'php://output', 'w' );
			$cols = array( 'nama', 'usaha', 'jenis', 'email', 'wa', 'kota', 'volume', 'pesan', 'sumber', 'asal', 'status', 'catatan', 'tindak_lanjut', 'dibuat' );
			fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			fputcsv( $out, $cols, ',', '"', '' );
			foreach ( $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
				fputcsv( $out, array_map( function ( $c ) use ( $r ) { return self::csv_cell( $r[ $c ] ); }, $cols ), ',', '"', '' );
			}
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			exit;
		} elseif ( 'impor' === $op ) {
			$args = self::import( isset( $_FILES['csv'] ) ? $_FILES['csv'] : null, sanitize_text_field( (string) ( $post['asal'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/** Impor CSV: baris pertama = nama kolom. Duplikat (email/WA) dilewati. */
	private static function import( $f, $asal ) {
		if ( ! $f || UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) || (int) $f['size'] > MB_IN_BYTES || 'csv' !== strtolower( pathinfo( $f['name'], PATHINFO_EXTENSION ) ) ) {
			return array( 'msg' => 'csv' );
		}
		$h     = fopen( $f['tmp_name'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$first = preg_replace( '/^\xEF\xBB\xBF/', '', (string) fgets( $h ) );
		$sep   = substr_count( $first, ';' ) > substr_count( $first, ',' ) ? ';' : ',';
		$head  = array_map( function ( $x ) { return sanitize_key( str_replace( ' ', '_', trim( $x ) ) ); }, str_getcsv( trim( $first ), $sep, '"', '' ) );
		$alias = array( 'whatsapp' => 'wa', 'telepon' => 'wa', 'no_wa' => 'wa', 'hp' => 'wa', 'nama_usaha' => 'usaha', 'perusahaan' => 'usaha', 'kontak' => 'nama', 'bidang' => 'jenis', 'alamat' => 'kota' );
		$head  = array_map( function ( $x ) use ( $alias ) { return $alias[ $x ] ?? $x; }, $head );
		if ( ! array_intersect( $head, array( 'usaha', 'nama' ) ) ) {
			fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			return array( 'msg' => 'csv' );
		}
		$ok   = 0;
		$skip = 0;
		while ( $ok + $skip < self::IMPORT_MAX && false !== ( $row = fgetcsv( $h, 0, $sep, '"', '' ) ) ) {
			if ( array( null ) === $row ) {
				continue;
			}
			$raw = array();
			foreach ( $head as $i => $k ) {
				$raw[ $k ] = $row[ $i ] ?? '';
			}
			$d = self::clean( $raw );
			if ( ( '' === $d['usaha'] && '' === $d['nama'] ) || ( '' === $d['email'] && '' === $d['wa'] ) || self::duplicate( $d['email'], $d['wa'] ) ) {
				$skip++;
				continue;
			}
			$d['catatan'] = mb_substr( sanitize_textarea_field( (string) ( $raw['catatan'] ?? '' ) ), 0, 5000 );
			$d['asal']    = mb_substr( ! empty( $raw['asal'] ) ? sanitize_text_field( $raw['asal'] ) : $asal, 0, 200 );
			self::insert( $d + array( 'sumber' => 'impor' ) );
			$ok++;
		}
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return array( 'msg' => 'impor', 'n' => $ok, 'lewat' => $skip );
	}

	private static function open_form( $op, $id = 0, $attr = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" ' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- atribut tetap dari kode.
		wp_nonce_field( 'udb_leads' );
		echo '<input type="hidden" name="action" value="udb_leads"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
	}

	private static function options( $list, $sel ) {
		foreach ( $list as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( (string) $sel, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
	}

	private static function contact_buttons( $l ) {
		if ( 'jangan' === $l->status ) {
			echo '<em>' . esc_html__( 'Minta tidak dihubungi', 'undangan-digital-bali' ) . '</em>';
			return;
		}
		if ( $l->wa ) {
			self::open_form( 'wa', $l->id, 'target="_blank" style="display:inline"' );
			echo '<button class="button button-small button-primary">WhatsApp</button></form> ';
		}
		if ( $l->email ) {
			echo '<a class="button button-small" href="' . esc_url( 'mailto:' . $l->email ) . '">Email</a> ';
		}
	}

	public static function admin_page() {
		// phpcs:disable WordPress.Security.NonceVerification
		$sel = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : '';
		$msg = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
		$st  = isset( $_GET['st'] ) ? sanitize_key( wp_unslash( $_GET['st'] ) ) : '';
		$jn  = isset( $_GET['jenis'] ) ? sanitize_key( wp_unslash( $_GET['jenis'] ) ) : '';
		$q   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$n   = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		$lw  = isset( $_GET['lewat'] ) ? absint( $_GET['lewat'] ) : 0;
		// phpcs:enable
		$msgs = array(
			'disimpan' => array( 'success', __( 'Disimpan.', 'undangan-digital-bali' ) ),
			'dihapus'  => array( 'success', __( 'Lead dihapus.', 'undangan-digital-bali' ) ),
			'kurang'   => array( 'error', __( 'Isi nama atau nama usaha.', 'undangan-digital-bali' ) ),
			'ganda'    => array( 'warning', __( 'Email atau WhatsApp itu sudah ada. Ini datanya.', 'undangan-digital-bali' ) ),
			'csv'      => array( 'error', __( 'Berkas tidak bisa dibaca. Gunakan CSV maksimal 1 MB dengan baris pertama berisi nama kolom, minimal "usaha".', 'undangan-digital-bali' ) ),
			/* translators: 1: imported, 2: skipped */
			'impor'    => array( 'success', sprintf( __( '%1$d lead diimpor, %2$d dilewati (sudah ada atau tanpa kontak).', 'undangan-digital-bali' ), $n, $lw ) ),
		);
		echo '<div class="wrap udb-adm">';
		$lead = is_numeric( $sel ) ? self::get( (int) $sel ) : null;
		if ( $lead || 'baru' === $sel ) {
			self::edit_page( $lead, $msgs[ $msg ] ?? null );
			echo '</div>';
			return;
		}
		global $wpdb;
		$t      = self::table();
		$today  = current_time( 'Y-m-d' );
		$counts = wp_list_pluck( $wpdb->get_results( "SELECT status, COUNT(*) n FROM $t GROUP BY status" ), 'n', 'status' ); // phpcs:ignore WordPress.DB
		$due    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE tindak_lanjut IS NOT NULL AND tindak_lanjut <= %s AND status NOT IN ('deal','batal','jangan')", $today ) ); // phpcs:ignore WordPress.DB
		$where  = array( '1=1' );
		$arg    = array();
		if ( 'jatuh-tempo' === $st ) {
			$where[] = "tindak_lanjut IS NOT NULL AND tindak_lanjut <= %s AND status NOT IN ('deal','batal','jangan')";
			$arg[]   = $today;
		} elseif ( isset( self::statuses()[ $st ] ) ) {
			$where[] = 'status = %s';
			$arg[]   = $st;
		}
		if ( isset( self::jenis()[ $jn ] ) ) {
			$where[] = 'jenis = %s';
			$arg[]   = $jn;
		}
		if ( '' !== $q ) {
			$where[] = '(nama LIKE %s OR usaha LIKE %s OR kota LIKE %s OR email LIKE %s OR wa LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			array_push( $arg, $like, $like, $like, $like, $like );
		}
		$sql  = "SELECT * FROM $t WHERE " . implode( ' AND ', $where ) . ' ORDER BY (tindak_lanjut IS NULL), tindak_lanjut ASC, diubah DESC LIMIT 500';
		$rows = $wpdb->get_results( $arg ? $wpdb->prepare( $sql, $arg ) : $sql ); // phpcs:ignore WordPress.DB
		$sum  = array_sum( $counts );
		$page = function_exists( 'uvasara_b2b_url' ) ? uvasara_b2b_url() : '';
		?>
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Leads B2B', 'undangan-digital-bali' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( self::url( array( 'lead' => 'baru' ) ) ); ?>"><?php esc_html_e( 'Tambah lead', 'undangan-digital-bali' ); ?></a>
		<?php if ( $page ) : ?><a class="page-title-action" href="<?php echo esc_url( $page ); ?>" target="_blank"><?php esc_html_e( 'Lihat halaman formulir', 'undangan-digital-bali' ); ?></a><?php endif; ?>
		<hr class="wp-header-end">
		<?php if ( isset( $msgs[ $msg ] ) ) : ?><div class="notice notice-<?php echo esc_attr( $msgs[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $msgs[ $msg ][1] ); ?></p></div><?php endif; ?>

		<div class="udb-kpis">
			<div class="udb-kpi"><span><?php esc_html_e( 'Perlu ditindaklanjuti', 'undangan-digital-bali' ); ?></span><b><?php echo (int) $due; ?></b><small><a href="<?php echo esc_url( self::url( array( 'st' => 'jatuh-tempo' ) ) ); ?>"><?php esc_html_e( 'jadwalnya hari ini atau lewat', 'undangan-digital-bali' ); ?></a></small></div>
			<?php foreach ( array( 'baru', 'dihubungi', 'tertarik', 'deal' ) as $k ) : ?>
				<div class="udb-kpi"><span><?php echo esc_html( self::statuses()[ $k ] ); ?></span><b><?php echo (int) ( $counts[ $k ] ?? 0 ); ?></b><small><a href="<?php echo esc_url( self::url( array( 'st' => $k ) ) ); ?>"><?php echo esc_html( 'deal' === $k && $sum ? sprintf( __( '%d%% dari semua lead', 'undangan-digital-bali' ), round( ( $counts['deal'] ?? 0 ) / $sum * 100 ) ) : __( 'lihat', 'undangan-digital-bali' ) ); ?></a></small></div>
			<?php endforeach; ?>
		</div>

		<div class="udb-adm__card">
			<h2><?php esc_html_e( 'Cari calon klien', 'undangan-digital-bali' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Membuka hasil Google Maps di tab baru. Catat usaha yang cocok lewat "Tambah lead" atau impor CSV. Pakai kontak usaha yang memang dipublikasikan, dan hormati yang menolak (status "Jangan hubungi").', 'undangan-digital-bali' ); ?></p>
			<p data-udb-cari>
				<select aria-label="<?php esc_attr_e( 'Bidang', 'undangan-digital-bali' ); ?>"><?php foreach ( array( 'wedding organizer', 'event organizer', 'fotografer pernikahan', 'sanggar rias pengantin', 'wedding venue', 'dekorasi pernikahan', 'percetakan undangan' ) as $k ) : ?><option><?php echo esc_html( $k ); ?></option><?php endforeach; ?></select>
				<input type="text" value="Denpasar" list="udb-kota" aria-label="<?php esc_attr_e( 'Kota', 'undangan-digital-bali' ); ?>"><datalist id="udb-kota"><?php foreach ( array( 'Denpasar', 'Badung', 'Gianyar', 'Ubud', 'Tabanan', 'Singaraja', 'Karangasem', 'Klungkung', 'Bangli', 'Negara', 'Mataram', 'Surabaya', 'Jakarta' ) as $k ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php endforeach; ?></datalist>
				<button type="button" class="button"><?php esc_html_e( 'Cari di Google Maps', 'undangan-digital-bali' ); ?> ↗</button>
			</p>
			<script>(function(){var b=document.querySelector('[data-udb-cari]');b.querySelector('button').addEventListener('click',function(){window.open('https://www.google.com/maps/search/'+encodeURIComponent(b.querySelector('select').value+' '+b.querySelector('input').value),'_blank','noopener');});})();</script>
		</div>

		<form method="get" class="udb-adm__filter">
			<input type="hidden" name="post_type" value="<?php echo esc_attr( UDB_POST_TYPE ); ?>"><input type="hidden" name="page" value="udb-leads">
			<input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Cari nama, usaha, kota, kontak…', 'undangan-digital-bali' ); ?>">
			<select name="st" aria-label="<?php esc_attr_e( 'Status', 'undangan-digital-bali' ); ?>"><option value=""><?php esc_html_e( 'Semua status', 'undangan-digital-bali' ); ?></option><?php self::options( array( 'jatuh-tempo' => __( 'Perlu ditindaklanjuti', 'undangan-digital-bali' ) ) + self::statuses(), $st ); ?></select>
			<select name="jenis" aria-label="<?php esc_attr_e( 'Bidang', 'undangan-digital-bali' ); ?>"><option value=""><?php esc_html_e( 'Semua bidang', 'undangan-digital-bali' ); ?></option><?php self::options( self::jenis(), $jn ); ?></select>
			<button class="button"><?php esc_html_e( 'Saring', 'undangan-digital-bali' ); ?></button>
		</form>

		<table class="widefat striped udb-adm__table">
			<thead><tr><th><?php esc_html_e( 'Usaha', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Bidang · kota', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Sumber', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Tindak lanjut', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Hubungi', 'undangan-digital-bali' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?><tr><td colspan="6"><?php echo esc_html( $sum ? __( 'Tidak ada lead yang cocok.', 'undangan-digital-bali' ) : __( 'Belum ada lead. Bagikan halaman formulir kerja sama, atau tambahkan calon klien sendiri.', 'undangan-digital-bali' ) ); ?></td></tr><?php endif; ?>
			<?php foreach ( $rows as $l ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( self::url( array( 'lead' => $l->id ) ) ); ?>"><strong><?php echo esc_html( $l->usaha ? $l->usaha : $l->nama ); ?></strong></a><?php echo $l->usaha && $l->nama ? '<br><small>' . esc_html( $l->nama ) . '</small>' : ''; ?></td>
					<td><?php echo esc_html( self::jenis()[ $l->jenis ] ?? $l->jenis ); ?><?php echo $l->kota ? '<br><small>' . esc_html( $l->kota ) . '</small>' : ''; ?></td>
					<td><?php echo esc_html( self::sources()[ $l->sumber ] ?? $l->sumber ); ?><br><small><?php echo esc_html( get_date_from_gmt( $l->dibuat, 'j M Y' ) ); ?></small></td>
					<td><?php echo $l->tindak_lanjut ? ( $l->tindak_lanjut <= $today && ! in_array( $l->status, array( 'deal', 'batal', 'jangan' ), true ) ? '<strong style="color:#9b3b26">' . esc_html( mysql2date( 'j M Y', $l->tindak_lanjut ) ) . '</strong>' : esc_html( mysql2date( 'j M Y', $l->tindak_lanjut ) ) ) : '—'; ?></td>
					<td>
						<?php self::open_form( 'status', $l->id ); ?>
							<input type="hidden" name="f_st" value="<?php echo esc_attr( $st ); ?>"><input type="hidden" name="f_jenis" value="<?php echo esc_attr( $jn ); ?>"><input type="hidden" name="f_s" value="<?php echo esc_attr( $q ); ?>">
							<select name="status" onchange="this.form.submit()" aria-label="<?php echo esc_attr( sprintf( __( 'Status %s', 'undangan-digital-bali' ), $l->usaha ) ); ?>"><?php self::options( self::statuses(), $l->status ); ?></select><noscript><button class="button button-small">OK</button></noscript>
						</form>
					</td>
					<td class="udb-adm__actions"><?php self::contact_buttons( $l ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<div class="udb-adm__grid" style="margin-top:16px">
			<div class="udb-adm__card">
				<h2><?php esc_html_e( 'Pesan perkenalan WhatsApp', 'undangan-digital-bali' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Dipakai tombol WhatsApp untuk lead yang Anda tambahkan atau impor. Penanda: {nama}, {usaha}, {tautan}. Pesan dibuka di WhatsApp dan Anda yang menekan kirim.', 'undangan-digital-bali' ); ?></p>
				<?php self::open_form( 'pesan' ); ?>
					<textarea name="templat" rows="9" class="large-text" maxlength="1500" aria-label="<?php esc_attr_e( 'Templat pesan', 'undangan-digital-bali' ); ?>"><?php echo esc_textarea( self::template() ); ?></textarea>
					<p><button class="button"><?php esc_html_e( 'Simpan pesan', 'undangan-digital-bali' ); ?></button></p>
				</form>
			</div>
			<div class="udb-adm__card">
				<h2><?php esc_html_e( 'Impor & ekspor', 'undangan-digital-bali' ); ?></h2>
				<p class="description"><?php echo esc_html( sprintf( __( 'CSV dengan kolom: usaha, nama, jenis, wa, email, kota, catatan. Maksimal %d baris; kontak yang sudah ada dilewati.', 'undangan-digital-bali' ), self::IMPORT_MAX ) ); ?></p>
				<?php self::open_form( 'impor', 0, 'enctype="multipart/form-data"' ); ?>
					<p><input type="file" name="csv" accept=".csv,text/csv" required aria-label="<?php esc_attr_e( 'Berkas CSV', 'undangan-digital-bali' ); ?>"></p>
					<p><label><?php esc_html_e( 'Asal data', 'undangan-digital-bali' ); ?><br><input type="text" name="asal" class="regular-text" maxlength="200" required placeholder="<?php esc_attr_e( 'mis. Pameran pernikahan Januari', 'undangan-digital-bali' ); ?>"></label></p>
					<p><button class="button"><?php esc_html_e( 'Impor CSV', 'undangan-digital-bali' ); ?></button></p>
				</form>
				<?php self::open_form( 'ekspor' ); ?><p><button class="button"><?php esc_html_e( 'Ekspor semua ke CSV', 'undangan-digital-bali' ); ?></button></p></form>
			</div>
		</div>
		</div>
		<?php
	}

	private static function edit_page( $l, $notice ) {
		$is = (bool) $l;
		$l  = $l ? $l : (object) array( 'id' => 0, 'nama' => '', 'usaha' => '', 'jenis' => 'wo', 'email' => '', 'wa' => '', 'kota' => '', 'volume' => '', 'pesan' => '', 'sumber' => 'manual', 'asal' => '', 'status' => 'baru', 'catatan' => '', 'tindak_lanjut' => '', 'pdp' => '', 'dibuat' => '' );
		$pdp = json_decode( (string) $l->pdp, true );
		$row = function ( $id, $label, $html ) {
			echo '<tr><th><label for="udb-l-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- html di-escape pemanggil.
		};
		$in  = function ( $k, $type = 'text', $max = 150 ) use ( $l ) {
			return '<input id="udb-l-' . esc_attr( $k ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $k ) . '" class="regular-text" maxlength="' . (int) $max . '" value="' . esc_attr( $l->$k ) . '">';
		};
		?>
		<p><a href="<?php echo esc_url( self::url() ); ?>">← <?php esc_html_e( 'Semua lead', 'undangan-digital-bali' ); ?></a></p>
		<h1><?php echo esc_html( $is ? ( $l->usaha ? $l->usaha : $l->nama ) : __( 'Tambah lead', 'undangan-digital-bali' ) ); ?></h1>
		<?php if ( $notice ) : ?><div class="notice notice-<?php echo esc_attr( $notice[0] ); ?>"><p><?php echo esc_html( $notice[1] ); ?></p></div><?php endif; ?>
		<div class="udb-adm__grid">
			<div class="udb-adm__card">
				<?php self::open_form( 'simpan', $l->id ); ?>
				<table class="form-table" role="presentation">
					<?php
					$row( 'usaha', __( 'Nama usaha', 'undangan-digital-bali' ), $in( 'usaha' ) );
					$row( 'nama', __( 'Nama kontak', 'undangan-digital-bali' ), $in( 'nama', 'text', 100 ) );
					ob_start();
					self::options( self::jenis(), $l->jenis );
					$row( 'jenis', __( 'Bidang', 'undangan-digital-bali' ), '<select id="udb-l-jenis" name="jenis">' . ob_get_clean() . '</select>' );
					$row( 'wa', 'WhatsApp', $in( 'wa', 'tel', 20 ) );
					$row( 'email', 'Email', $in( 'email', 'email', 120 ) );
					$row( 'kota', __( 'Kota', 'undangan-digital-bali' ), $in( 'kota', 'text', 80 ) );
					ob_start();
					self::options( array( '' => '—' ) + self::volume(), $l->volume );
					$row( 'volume', __( 'Jumlah acara', 'undangan-digital-bali' ), '<select id="udb-l-volume" name="volume">' . ob_get_clean() . '</select>' );
					$row( 'asal', __( 'Asal data', 'undangan-digital-bali' ), $in( 'asal', 'text', 200 ) . '<p class="description">' . esc_html__( 'Dari mana kontak ini, mis. alamat situs atau nama pameran.', 'undangan-digital-bali' ) . '</p>' );
					$row( 'pesan', __( 'Pesan / kebutuhan', 'undangan-digital-bali' ), '<textarea id="udb-l-pesan" name="pesan" rows="4" class="large-text" maxlength="1000">' . esc_textarea( $l->pesan ) . '</textarea>' );
					ob_start();
					self::options( self::statuses(), $l->status );
					$row( 'status', __( 'Status', 'undangan-digital-bali' ), '<select id="udb-l-status" name="status">' . ob_get_clean() . '</select>' );
					$row( 'tindak_lanjut', __( 'Tindak lanjut', 'undangan-digital-bali' ), '<input id="udb-l-tindak_lanjut" type="date" name="tindak_lanjut" value="' . esc_attr( (string) $l->tindak_lanjut ) . '">' );
					$row( 'catatan', __( 'Catatan', 'undangan-digital-bali' ), '<textarea id="udb-l-catatan" name="catatan" rows="6" class="large-text">' . esc_textarea( $l->catatan ) . '</textarea>' );
					?>
				</table>
				<p><button class="button button-primary"><?php esc_html_e( 'Simpan lead', 'undangan-digital-bali' ); ?></button></p>
				</form>
			</div>
			<?php if ( $is ) : ?>
			<div>
				<div class="udb-adm__card"><h2><?php esc_html_e( 'Hubungi', 'undangan-digital-bali' ); ?></h2><p><?php self::contact_buttons( $l ); ?></p>
					<p class="description"><?php echo esc_html( sprintf( __( '%1$s, %2$s.', 'undangan-digital-bali' ), self::sources()[ $l->sumber ] ?? $l->sumber, get_date_from_gmt( $l->dibuat, 'j M Y H:i' ) ) ); ?>
					<?php if ( is_array( $pdp ) ) : ?><br><?php echo esc_html( ! empty( $pdp['promosi'] ) ? __( 'Setuju menerima info promo.', 'undangan-digital-bali' ) : __( 'Tidak meminta info promo: hubungi hanya soal permintaannya.', 'undangan-digital-bali' ) ); ?><?php endif; ?></p></div>
				<div class="udb-adm__card udb-adm__danger"><h2><?php esc_html_e( 'Hapus lead', 'undangan-digital-bali' ); ?></h2><?php self::open_form( 'hapus', $l->id, 'onsubmit="return confirm(\'' . esc_js( __( 'Hapus lead ini beserta catatannya? Tidak bisa dibatalkan.', 'undangan-digital-bali' ) ) . '\')"' ); ?><button class="button button-link-delete"><?php esc_html_e( 'Hapus permanen', 'undangan-digital-bali' ); ?></button></form></div>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}
}

UDB_Leads::init();
