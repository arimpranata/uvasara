<?php
/**
 * Interaksi tamu di halaman undangan:
 * - RSVP + buku tamu (ucapan & doa), dengan persetujuan tampil publik (UU PDP Pasal 20, 22).
 * - Amplop digital: rekening & QRIS.
 * - Galeri foto slide dari pemilik undangan.
 * - Pelacakan pembukaan tautan personal (?kepada=Nama).
 *
 * Bagian dirender di server lalu dipindahkan ke slot di atas Salam Penutup, seperti galeri Kamera Tamu.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Tamu {

	const DB_VERSION  = '1';
	const PDP_VERSION = '2026-11-11';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'install' ), 5 );
		add_filter( 'udb_schema_sections', array( __CLASS__, 'sections' ) );
		add_filter( 'udb_editor_tab_groups', array( __CLASS__, 'tab_groups' ), 20 );
		add_action( 'udb_editor_panels', array( __CLASS__, 'panel' ), 10, 2 );
		add_action( 'udb_invitation_footer', array( __CLASS__, 'render_slide' ), 5, 2 );
		add_action( 'udb_invitation_footer', array( __CLASS__, 'render_interaksi' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'deleted_post', array( __CLASS__, 'purge' ) );
	}

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'udb_' . $name;
	}

	public static function install() {
		if ( self::DB_VERSION === get_option( 'udb_tamu_db' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::table( 'rsvp' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL,
			nama varchar(80) NOT NULL DEFAULT '',
			hadir varchar(10) NOT NULL DEFAULT '',
			jumlah tinyint(3) unsigned NOT NULL DEFAULT 1,
			ucapan text NOT NULL,
			tampil tinyint(1) NOT NULL DEFAULT 0,
			status varchar(10) NOT NULL DEFAULT 'tampil',
			pdp_versi varchar(20) NOT NULL DEFAULT '',
			dibuat datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . self::table( 'kunjungan' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL,
			nama varchar(80) NOT NULL DEFAULT '',
			pertama datetime NOT NULL,
			terakhir datetime NOT NULL,
			jumlah int(10) unsigned NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			KEY post_nama (post_id,nama)
		) $c;" );
		update_option( 'udb_tamu_db', self::DB_VERSION );
	}

	/** Data terkait ikut terhapus saat undangan dihapus permanen. */
	public static function purge( $post_id ) {
		global $wpdb;
		$wpdb->delete( self::table( 'rsvp' ), array( 'post_id' => (int) $post_id ), array( '%d' ) );
		$wpdb->delete( self::table( 'kunjungan' ), array( 'post_id' => (int) $post_id ), array( '%d' ) );
	}

	/* ---------------------------------------------------------------------
	 * Pengaturan per undangan (tab editor)
	 * ------------------------------------------------------------------ */

	public static function sections( $s ) {
		$s['slide']  = array(
			'title'    => __( 'Galeri Slide', 'undangan-digital-bali' ),
			'intro'    => __( 'Foto pilihan Anda yang tampil sebagai slide di undangan, di atas Salam Penutup.', 'undangan-digital-bali' ),
			'fields'   => array(
				'show'  => array( 'type' => 'checkbox', 'label' => __( 'Tampilkan galeri slide', 'undangan-digital-bali' ), 'default' => false ),
				'title' => array( 'type' => 'text', 'label' => __( 'Judul', 'undangan-digital-bali' ), 'default' => __( 'Galeri', 'undangan-digital-bali' ) ),
			),
			'repeater' => array(
				'key'         => 'items',
				'label'       => __( 'Foto', 'undangan-digital-bali' ),
				'add_label'   => __( 'Tambah foto', 'undangan-digital-bali' ),
				'title_field' => 'caption',
				'fields'      => array(
					'photo'   => array( 'type' => 'image', 'label' => __( 'Foto', 'undangan-digital-bali' ), 'default' => 0 ),
					'caption' => array( 'type' => 'text', 'label' => __( 'Keterangan (opsional)', 'undangan-digital-bali' ), 'default' => '' ),
				),
				'default'     => array(),
			),
		);
		$s['rsvp']   = array(
			'title'  => __( 'RSVP & Buku Tamu', 'undangan-digital-bali' ),
			'intro'  => __( 'Tamu mengisi konfirmasi kehadiran dan ucapan langsung di undangan. Lihat hasilnya di tab "Kehadiran & Kunjungan".', 'undangan-digital-bali' ),
			'fields' => array(
				'show'        => array( 'type' => 'checkbox', 'label' => __( 'Tampilkan formulir RSVP', 'undangan-digital-bali' ), 'default' => true ),
				'title'       => array( 'type' => 'text', 'label' => __( 'Judul', 'undangan-digital-bali' ), 'default' => __( 'Konfirmasi Kehadiran', 'undangan-digital-bali' ) ),
				'text'        => array( 'type' => 'text', 'label' => __( 'Kalimat ajakan', 'undangan-digital-bali' ), 'default' => __( 'Mohon kabari kami apakah Anda dapat hadir.', 'undangan-digital-bali' ) ),
				'askCount'    => array( 'type' => 'checkbox', 'label' => __( 'Tanyakan jumlah orang yang hadir', 'undangan-digital-bali' ), 'default' => true ),
				'showWishes'  => array( 'type' => 'checkbox', 'label' => __( 'Tampilkan buku tamu (ucapan & doa)', 'undangan-digital-bali' ), 'default' => true ),
				'wishesTitle' => array( 'type' => 'text', 'label' => __( 'Judul buku tamu', 'undangan-digital-bali' ), 'default' => __( 'Ucapan & Doa', 'undangan-digital-bali' ) ),
			),
		);
		$s['hadiah'] = array(
			'title'    => __( 'Amplop Digital', 'undangan-digital-bali' ),
			'intro'    => __( 'Rekening dan QRIS untuk tamu yang ingin memberi tanda kasih. Nomor rekening tampil untuk siapa pun yang membuka undangan.', 'undangan-digital-bali' ),
			'fields'   => array(
				'show'  => array( 'type' => 'checkbox', 'label' => __( 'Tampilkan amplop digital', 'undangan-digital-bali' ), 'default' => false ),
				'title' => array( 'type' => 'text', 'label' => __( 'Judul', 'undangan-digital-bali' ), 'default' => __( 'Tanda Kasih', 'undangan-digital-bali' ) ),
				'text'  => array( 'type' => 'text', 'label' => __( 'Kalimat', 'undangan-digital-bali' ), 'default' => __( 'Doa restu Anda adalah hadiah terindah. Bila ingin memberi tanda kasih, dapat melalui:', 'undangan-digital-bali' ) ),
				'qris'  => array( 'type' => 'image', 'label' => __( 'Gambar QRIS (opsional)', 'undangan-digital-bali' ), 'default' => 0 ),
			),
			'repeater' => array(
				'key'         => 'accounts',
				'label'       => __( 'Rekening', 'undangan-digital-bali' ),
				'add_label'   => __( 'Tambah rekening / dompet digital', 'undangan-digital-bali' ),
				'title_field' => 'bank',
				'fields'      => array(
					'bank'   => array( 'type' => 'text', 'label' => __( 'Bank / dompet digital', 'undangan-digital-bali' ), 'default' => '', 'placeholder' => 'BCA' ),
					'number' => array( 'type' => 'text', 'label' => __( 'Nomor rekening', 'undangan-digital-bali' ), 'default' => '' ),
					'name'   => array( 'type' => 'text', 'label' => __( 'Atas nama', 'undangan-digital-bali' ), 'default' => '' ),
				),
				'default'     => array(),
			),
		);
		return $s;
	}

	public static function tab_groups( $groups ) {
		foreach ( $groups as $gid => $g ) {
			unset( $groups[ $gid ]['tabs']['slide'], $groups[ $gid ]['tabs']['rsvp'], $groups[ $gid ]['tabs']['hadiah'] );
		}
		if ( isset( $groups['tampilan'] ) ) {
			$groups['tampilan']['tabs']['slide'] = array( 'label' => __( 'Galeri Slide', 'undangan-digital-bali' ), 'icon' => 'dashicons-images-alt2' );
		}
		$tamu = array(
			'label' => __( 'Interaksi Tamu', 'undangan-digital-bali' ),
			'tabs'  => array(
				'rsvp'      => array( 'label' => __( 'RSVP & Buku Tamu', 'undangan-digital-bali' ), 'icon' => 'dashicons-yes-alt' ),
				'kehadiran' => array( 'label' => __( 'Kehadiran & Kunjungan', 'undangan-digital-bali' ), 'icon' => 'dashicons-chart-bar' ),
				'hadiah'    => array( 'label' => __( 'Amplop Digital', 'undangan-digital-bali' ), 'icon' => 'dashicons-money-alt' ),
			),
		);
		$out = array();
		foreach ( $groups as $gid => $g ) {
			$out[ $gid ] = $g;
			if ( 'acara' === $gid ) {
				$out['tamu'] = $tamu;
			}
		}
		if ( ! isset( $out['tamu'] ) ) {
			$out['tamu'] = $tamu;
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------ */

	public static function rsvp_rows( $post_id, $public = false ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::table( 'rsvp' ) . ' WHERE post_id = %d';
		if ( $public ) {
			$sql .= " AND tampil = 1 AND status = 'tampil' AND ucapan <> ''";
		}
		return $wpdb->get_results( $wpdb->prepare( $sql . ' ORDER BY id DESC LIMIT 500', $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function visits( $post_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'kunjungan' ) . ' WHERE post_id = %d ORDER BY terakhir DESC LIMIT 1000', $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function public_wish( $r ) {
		return array(
			'id'     => (int) $r->id,
			'nama'   => $r->nama,
			'ucapan' => $r->ucapan,
			'hadir'  => $r->hadir,
			'waktu'  => UDB_Types::date_id( substr( get_date_from_gmt( $r->dibuat ), 0, 10 ), false ),
		);
	}

	private static function rate_limited( $bucket, $max, $window ) {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'udb_rl_' . md5( $bucket . '|' . $ip );
		$count = (int) get_transient( $key );
		if ( $count >= $max ) {
			return true;
		}
		set_transient( $key, $count + 1, $window );
		return false;
	}

	/** Amplop digital, galeri slide, dan pantauan kunjungan: mulai paket Silver (atau contoh & pratinjau). */
	public static function lengkap( $id ) {
		return ! $id || UDB_Paket::allows( $id, 'lengkap' );
	}

	private static function public_invitation( $id ) {
		return UDB_POST_TYPE === get_post_type( $id ) && 'publish' === get_post_status( $id ) && ! post_password_required( $id );
	}

	/* ---------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------ */

	public static function routes() {
		$id = '(?P<id>\d+)';
		register_rest_route( 'udb/v1', "/rsvp/$id", array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'rest_rsvp' ),
			'permission_callback' => function ( $req ) {
				return self::public_invitation( (int) $req['id'] );
			},
		) );
		register_rest_route( 'udb/v1', "/ucapan/$id", array(
			'methods'             => 'GET',
			'callback'            => function ( $req ) {
				return array_map( array( __CLASS__, 'public_wish' ), self::rsvp_rows( (int) $req['id'], true ) );
			},
			'permission_callback' => function ( $req ) {
				return self::public_invitation( (int) $req['id'] );
			},
		) );
		register_rest_route( 'udb/v1', "/kunjungan/$id", array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'rest_visit' ),
			'permission_callback' => function ( $req ) {
				return self::public_invitation( (int) $req['id'] );
			},
		) );
		register_rest_route( 'udb/v1', '/rsvp-entri/(?P<entri>\d+)', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'rest_moderate' ),
			'permission_callback' => function ( $req ) {
				global $wpdb;
				$post = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT post_id FROM ' . self::table( 'rsvp' ) . ' WHERE id = %d', (int) $req['entri'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				return $post && current_user_can( 'edit_post', $post );
			},
		) );
	}

	public static function rest_rsvp( WP_REST_Request $req ) {
		global $wpdb;
		$id   = (int) $req['id'];
		$conf = UDB_Schema::get( $id )['rsvp'] ?? array();
		if ( isset( $conf['show'] ) && ! $conf['show'] ) {
			return new WP_Error( 'udb_rsvp_off', __( 'Formulir RSVP tidak aktif.', 'undangan-digital-bali' ), array( 'status' => 403 ) );
		}
		if ( '' !== (string) $req->get_param( 'website' ) ) { // Honeypot.
			return array( 'ok' => true );
		}
		if ( self::rate_limited( 'rsvp' . $id, 6, 10 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'udb_rsvp_cepat', __( 'Terlalu banyak kiriman. Coba lagi beberapa menit lagi.', 'undangan-digital-bali' ), array( 'status' => 429 ) );
		}
		$nama   = mb_substr( trim( sanitize_text_field( (string) $req->get_param( 'nama' ) ) ), 0, 80 );
		$hadir  = sanitize_key( (string) $req->get_param( 'hadir' ) );
		$ucapan = mb_substr( trim( sanitize_textarea_field( (string) $req->get_param( 'ucapan' ) ) ), 0, 500 );
		if ( '' === $nama ) {
			return new WP_Error( 'udb_rsvp_nama', __( 'Tuliskan nama Anda.', 'undangan-digital-bali' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $hadir, array( 'hadir', 'tidak', 'ragu' ), true ) ) {
			return new WP_Error( 'udb_rsvp_hadir', __( 'Pilih konfirmasi kehadiran.', 'undangan-digital-bali' ), array( 'status' => 400 ) );
		}
		$tampil = $ucapan && rest_sanitize_boolean( $req->get_param( 'tampil' ) ) ? 1 : 0;
		$wpdb->insert( self::table( 'rsvp' ), array(
			'post_id'   => $id,
			'nama'      => $nama,
			'hadir'     => $hadir,
			'jumlah'    => 'hadir' === $hadir ? max( 1, min( 20, absint( $req->get_param( 'jumlah' ) ) ) ) : 0,
			'ucapan'    => $ucapan,
			'tampil'    => $tampil,
			'status'    => 'tampil',
			'pdp_versi' => self::PDP_VERSION,
			'dibuat'    => current_time( 'mysql', true ),
		), array( '%d', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s' ) );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'rsvp' ) . ' WHERE id = %d', $wpdb->insert_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array( 'ok' => true, 'ucapan' => $tampil && $row ? self::public_wish( $row ) : null );
	}

	public static function rest_visit( WP_REST_Request $req ) {
		global $wpdb;
		$id   = (int) $req['id'];
		$nama = mb_substr( trim( sanitize_text_field( (string) $req->get_param( 'nama' ) ) ), 0, 80 );
		if ( ! self::lengkap( $id ) ) {
			return array( 'ok' => true ); // Paket tanpa pantauan: kunjungan tidak dicatat.
		}
		if ( self::rate_limited( 'buka' . $id . $nama, 20, HOUR_IN_SECONDS ) ) {
			return array( 'ok' => true );
		}
		$t     = self::table( 'kunjungan' );
		$now   = current_time( 'mysql', true );
		$found = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE post_id = %d AND nama = %s", $id, $nama ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $found ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET jumlah = jumlah + 1, terakhir = %s WHERE id = %d", $now, $found ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$wpdb->insert( $t, array( 'post_id' => $id, 'nama' => $nama, 'pertama' => $now, 'terakhir' => $now, 'jumlah' => 1 ), array( '%d', '%s', '%s', '%s', '%d' ) );
		}
		return array( 'ok' => true );
	}

	public static function rest_moderate( WP_REST_Request $req ) {
		global $wpdb;
		$entri  = (int) $req['entri'];
		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( 'hapus' === $status ) {
			$wpdb->delete( self::table( 'rsvp' ), array( 'id' => $entri ), array( '%d' ) );
		} elseif ( in_array( $status, array( 'tampil', 'sembunyi' ), true ) ) {
			$wpdb->update( self::table( 'rsvp' ), array( 'status' => $status ), array( 'id' => $entri ), array( '%s' ), array( '%d' ) );
		} else {
			return new WP_Error( 'udb_status', __( 'Status tidak dikenal.', 'undangan-digital-bali' ), array( 'status' => 400 ) );
		}
		return array( 'ok' => true, 'status' => $status );
	}

	/* ---------------------------------------------------------------------
	 * Panel editor: Kehadiran & Kunjungan
	 * ------------------------------------------------------------------ */

	public static function panel( $post, $panel_nav ) {
		$rows   = self::rsvp_rows( $post->ID );
		$visits = self::visits( $post->ID );
		$hadir  = 0;
		$orang  = 0;
		$tidak  = 0;
		foreach ( $rows as $r ) {
			if ( 'hadir' === $r->hadir ) {
				$hadir++;
				$orang += (int) $r->jumlah;
			} elseif ( 'tidak' === $r->hadir ) {
				$tidak++;
			}
		}
		$labels = array( 'hadir' => __( 'Hadir', 'undangan-digital-bali' ), 'tidak' => __( 'Tidak hadir', 'undangan-digital-bali' ), 'ragu' => __( 'Masih ragu', 'undangan-digital-bali' ) );
		$fmt    = function ( $gmt ) {
			return wp_date( 'j M Y, H:i', strtotime( $gmt . ' UTC' ) );
		};
		?>
		<section class="udb-panel" data-panel="kehadiran" role="tabpanel" data-udb-tamu data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>" data-api="<?php echo esc_url( rest_url( 'udb/v1/rsvp-entri/' ) ); ?>">
			<h3 class="udb-panel__title"><?php esc_html_e( 'Kehadiran & Kunjungan', 'undangan-digital-bali' ); ?></h3>
			<p class="udb-intro"><?php esc_html_e( 'Konfirmasi dan ucapan dari formulir RSVP, serta siapa saja yang sudah membuka tautan personalnya. Ubah tampil/sembunyi/hapus langsung berlaku.', 'undangan-digital-bali' ); ?></p>
			<div class="udb-stats">
				<div><b><?php echo (int) $hadir; ?></b><span><?php esc_html_e( 'konfirmasi hadir', 'undangan-digital-bali' ); ?></span></div>
				<div><b><?php echo (int) $orang; ?></b><span><?php esc_html_e( 'perkiraan orang', 'undangan-digital-bali' ); ?></span></div>
				<div><b><?php echo (int) $tidak; ?></b><span><?php esc_html_e( 'tidak hadir', 'undangan-digital-bali' ); ?></span></div>
				<div><b><?php echo count( $visits ); ?></b><span><?php esc_html_e( 'tautan dibuka', 'undangan-digital-bali' ); ?></span></div>
			</div>

			<h4 class="udb-subtitle"><?php esc_html_e( 'RSVP & ucapan', 'undangan-digital-bali' ); ?>
				<?php if ( $rows ) : ?><button type="button" class="pt-link" data-udb-csv="rsvp"><?php esc_html_e( 'Unduh CSV', 'undangan-digital-bali' ); ?></button><?php endif; ?></h4>
			<?php if ( ! $rows ) : ?>
				<p class="udb-empty"><?php esc_html_e( 'Belum ada konfirmasi. Formulir muncul di undangan setelah dipublikasikan.', 'undangan-digital-bali' ); ?></p>
			<?php else : ?>
				<div class="udb-table-wrap"><table class="udb-table" data-table="rsvp">
					<thead><tr><th><?php esc_html_e( 'Nama', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Kehadiran', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Orang', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Ucapan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Waktu', 'undangan-digital-bali' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr data-id="<?php echo (int) $r->id; ?>">
							<td><?php echo esc_html( $r->nama ); ?></td>
							<td><?php echo esc_html( $labels[ $r->hadir ] ?? $r->hadir ); ?></td>
							<td><?php echo (int) $r->jumlah; ?></td>
							<td><?php echo esc_html( $r->ucapan ); ?>
								<?php if ( $r->ucapan ) : ?><small class="udb-muted"><?php echo $r->tampil ? esc_html__( 'boleh tampil publik', 'undangan-digital-bali' ) : esc_html__( 'hanya untuk Anda', 'undangan-digital-bali' ); ?></small><?php endif; ?></td>
							<td><?php echo esc_html( $fmt( $r->dibuat ) ); ?></td>
							<td class="udb-actions">
								<?php if ( $r->tampil && $r->ucapan ) : ?>
									<button type="button" class="pt-link" data-udb-status="<?php echo 'tampil' === $r->status ? 'sembunyi' : 'tampil'; ?>"><?php echo 'tampil' === $r->status ? esc_html__( 'Sembunyikan', 'undangan-digital-bali' ) : esc_html__( 'Tampilkan', 'undangan-digital-bali' ); ?></button>
								<?php endif; ?>
								<button type="button" class="pt-link udb-danger" data-udb-status="hapus"><?php esc_html_e( 'Hapus', 'undangan-digital-bali' ); ?></button>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table></div>
			<?php endif; ?>

			<h4 class="udb-subtitle"><?php esc_html_e( 'Siapa yang sudah membuka undangan', 'undangan-digital-bali' ); ?>
				<?php if ( $visits ) : ?><button type="button" class="pt-link" data-udb-csv="visits"><?php esc_html_e( 'Unduh CSV', 'undangan-digital-bali' ); ?></button><?php endif; ?></h4>
			<p class="udb-help"><?php esc_html_e( 'Tercatat dari tautan personal (?kepada=Nama) di tab Tamu & Link. Kunjungan tanpa nama digabung sebagai "Tautan umum".', 'undangan-digital-bali' ); ?></p>
			<?php if ( ! self::lengkap( $post->ID ) ) : ?>
				<p class="udb-empty"><?php esc_html_e( 'Pantauan kunjungan tersedia mulai paket Silver.', 'undangan-digital-bali' ); ?> <a href="<?php echo esc_url( UDB_Paket::upgrade_url( $post->ID, 'silver' ) ); ?>"><?php esc_html_e( 'Naik paket', 'undangan-digital-bali' ); ?></a></p>
			<?php elseif ( ! $visits ) : ?>
				<p class="udb-empty"><?php esc_html_e( 'Belum ada yang membuka tautan.', 'undangan-digital-bali' ); ?></p>
			<?php else : ?>
				<div class="udb-table-wrap"><table class="udb-table" data-table="visits">
					<thead><tr><th><?php esc_html_e( 'Tamu', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pertama dibuka', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Terakhir', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Kali', 'undangan-digital-bali' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $visits as $v ) : ?>
						<tr><td><?php echo esc_html( '' !== $v->nama ? $v->nama : __( 'Tautan umum', 'undangan-digital-bali' ) ); ?></td><td><?php echo esc_html( $fmt( $v->pertama ) ); ?></td><td><?php echo esc_html( $fmt( $v->terakhir ) ); ?></td><td><?php echo (int) $v->jumlah; ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table></div>
			<?php endif; ?>
			<?php
			if ( $panel_nav ) {
				$panel_nav( 'kehadiran' );
			}
			?>
		</section>
		<script>
		(function () {
			var box = document.querySelector('[data-udb-tamu]');
			if (!box || box.dataset.ready) return;
			box.dataset.ready = '1';
			box.addEventListener('click', function (e) {
				var b = e.target.closest('[data-udb-status]');
				if (b) {
					var tr = b.closest('tr'), st = b.getAttribute('data-udb-status');
					if (st === 'hapus' && !window.confirm('Hapus entri ini?')) return;
					b.disabled = true;
					fetch(box.dataset.api + tr.dataset.id, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': box.dataset.nonce }, body: JSON.stringify({ status: st }) })
						.then(function (r) { if (!r.ok) throw r; return r.json(); })
						.then(function () {
							if (st === 'hapus') { tr.remove(); return; }
							b.setAttribute('data-udb-status', st === 'tampil' ? 'sembunyi' : 'tampil');
							b.textContent = st === 'tampil' ? 'Sembunyikan' : 'Tampilkan';
							b.disabled = false;
						})
						.catch(function () { b.disabled = false; window.alert('Gagal menyimpan. Muat ulang halaman lalu coba lagi.'); });
					return;
				}
				var c = e.target.closest('[data-udb-csv]');
				if (!c) return;
				var t = box.querySelector('[data-table="' + c.getAttribute('data-udb-csv') + '"]');
				var csv = '﻿' + Array.prototype.map.call(t.rows, function (row) {
					return Array.prototype.slice.call(row.cells, 0, row.cells.length - (t.dataset.table === 'rsvp' ? 1 : 0)).map(function (cell) { return '"' + cell.innerText.replace(/"/g, '""').replace(/\n/g, ' ') + '"'; }).join(',');
				}).join('\r\n');
				var a = document.createElement('a');
				a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
				a.download = (c.getAttribute('data-udb-csv') === 'rsvp' ? 'rsvp-' : 'kunjungan-') + '<?php echo (int) $post->ID; ?>.csv';
				document.body.appendChild(a); a.click(); a.remove();
			});
		})();
		</script>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Halaman undangan
	 * ------------------------------------------------------------------ */

	private static function context( $payload, $args ) {
		$id = ! empty( $args['post'] ) ? (int) $args['post'] : 0;
		if ( $id && ( ! self::public_invitation( $id ) && ! current_user_can( 'edit_post', $id ) ) ) {
			return null;
		}
		$data = $id ? UDB_Schema::get( $id ) : null;
		return array( $id, $data, ! $id ); // [post id, data, contoh?]
	}

	private static function assets() {
		static $done = false;
		if ( $done ) {
			return '';
		}
		$done = true;
		return '<link rel="stylesheet" href="' . esc_url( UDB_URL . 'assets/app/tamu.css?ver=' . UDB_VERSION ) . '">'
			. '<script src="' . esc_url( UDB_URL . 'assets/app/tamu.js?ver=' . UDB_VERSION ) . '" defer></script>';
	}

	/** Galeri slide (sebelum bagian lain). */
	public static function render_slide( $payload, $args ) {
		$ctx = self::context( $payload, $args );
		if ( ! $ctx ) {
			return;
		}
		list( $id, $data, $demo ) = $ctx;
		$items = array();
		if ( $demo ) {
			// Contoh: foto jenis acara itu sendiri + dua foto galeri yang sesuai jenisnya (assets/images/galeri/).
			$type = $payload['type'] ?? '';
			if ( $type && class_exists( 'UDB_Types_Acara' ) && UDB_Types::exists( $type ) ) {
				$items[] = array( 'src' => UDB_Types_Acara::image_url( $type ), 'caption' => '' );
			}
			foreach ( array( 2, 3 ) as $n ) {
				$file = 'images/galeri/' . sanitize_key( $type ) . '-' . $n . '.jpg';
				if ( $type && file_exists( UDB_DIR . 'assets/' . $file ) ) {
					$items[] = array( 'src' => UDB_URL . 'assets/' . $file . '?v=' . filemtime( UDB_DIR . 'assets/' . $file ), 'caption' => '' );
				}
			}
			$items = apply_filters( 'udb_demo_gallery', $items, $type );
			$title = __( 'Galeri', 'undangan-digital-bali' );
		} else {
			$conf = $data['slide'] ?? array();
			if ( empty( $conf['show'] ) || ! self::lengkap( $id ) ) {
				return;
			}
			foreach ( (array) ( $conf['items'] ?? array() ) as $it ) {
				$src = ! empty( $it['photo'] ) ? wp_get_attachment_image_url( (int) $it['photo'], 'large' ) : '';
				if ( $src ) {
					$items[] = array( 'src' => $src, 'caption' => (string) ( $it['caption'] ?? '' ) );
				}
			}
			$title = $conf['title'] ?? '';
		}
		if ( ! $items ) {
			return;
		}
		echo self::assets(); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<div class="udb-x udb-x--slide" data-udb-slot="sebelum-penutup" hidden>
			<?php if ( $title ) : ?><h2 class="udb-x__title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			<div class="udb-slide" data-udb-slide>
				<div class="udb-slide__track">
					<?php foreach ( $items as $i => $it ) : ?>
						<figure class="udb-slide__item"><img src="<?php echo esc_url( $it['src'] ); ?>" alt="<?php echo esc_attr( $it['caption'] ); ?>" loading="<?php echo $i ? 'lazy' : 'eager'; ?>">
							<?php if ( $it['caption'] ) : ?><figcaption><?php echo esc_html( $it['caption'] ); ?></figcaption><?php endif; ?></figure>
					<?php endforeach; ?>
				</div>
				<?php if ( count( $items ) > 1 ) : ?>
					<button type="button" class="udb-slide__nav udb-slide__nav--prev" aria-label="<?php esc_attr_e( 'Foto sebelumnya', 'undangan-digital-bali' ); ?>">‹</button>
					<button type="button" class="udb-slide__nav udb-slide__nav--next" aria-label="<?php esc_attr_e( 'Foto berikutnya', 'undangan-digital-bali' ); ?>">›</button>
					<div class="udb-slide__dots" aria-hidden="true"><?php foreach ( $items as $i => $it ) : ?><span<?php echo 0 === $i ? ' class="is-on"' : ''; ?>></span><?php endforeach; ?></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/** RSVP, buku tamu, amplop digital, dan pencatat kunjungan. */
	public static function render_interaksi( $payload, $args ) {
		$ctx = self::context( $payload, $args );
		if ( ! $ctx ) {
			return;
		}
		list( $id, $data, $demo ) = $ctx;
		$rsvp   = $demo ? array( 'show' => true, 'askCount' => true, 'showWishes' => true ) + self::defaults( 'rsvp' ) : ( $data['rsvp'] ?? self::defaults( 'rsvp' ) );
		$hadiah = $demo ? array( 'show' => true, 'accounts' => array( array( 'bank' => 'BCA', 'number' => '1234567890', 'name' => 'Nama Penerima' ) ), 'qris' => 0 ) + self::defaults( 'hadiah' ) : ( $data['hadiah'] ?? array() );
		$wishes = array();
		if ( $demo ) {
			$wishes = array(
				array( 'nama' => 'Komang', 'ucapan' => 'Selamat dan sukses selalu, semoga acaranya lancar!', 'hadir' => 'hadir', 'waktu' => '' ),
				array( 'nama' => 'Dewi', 'ucapan' => 'Ikut berbahagia. Doa terbaik dari kami sekeluarga.', 'hadir' => 'tidak', 'waktu' => '' ),
			);
		} elseif ( ! empty( $rsvp['showWishes'] ) ) {
			$wishes = array_map( array( __CLASS__, 'public_wish' ), array_slice( self::rsvp_rows( $id, true ), 0, 50 ) );
		}
		$show_rsvp   = ! empty( $rsvp['show'] );
		$show_hadiah = self::lengkap( $id ) && ! empty( $hadiah['show'] ) && ( ! empty( $hadiah['accounts'] ) || ! empty( $hadiah['qris'] ) );
		$param       = isset( $_GET['kepada'] ) ? sanitize_text_field( wp_unslash( $_GET['kepada'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$privacy     = get_privacy_policy_url();
		echo self::assets(); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<div class="udb-x" data-udb-slot="sebelum-penutup" data-udb-tamu-page="<?php echo (int) $id; ?>" data-api="<?php echo esc_url( rest_url( 'udb/v1/' ) ); ?>" data-demo="<?php echo $demo ? '1' : '0'; ?>" hidden>
			<?php if ( $show_rsvp ) : ?>
				<section class="udb-x__block" id="rsvp">
					<h2 class="udb-x__title"><?php echo esc_html( $rsvp['title'] ?? '' ); ?></h2>
					<?php if ( ! empty( $rsvp['text'] ) ) : ?><p class="udb-x__lead"><?php echo esc_html( $rsvp['text'] ); ?></p><?php endif; ?>
					<form class="udb-rsvp" data-udb-rsvp novalidate>
						<label class="udb-f"><span><?php esc_html_e( 'Nama', 'undangan-digital-bali' ); ?></span>
							<input name="nama" maxlength="80" required value="<?php echo esc_attr( $param ); ?>" autocomplete="name"></label>
						<fieldset class="udb-f udb-choice"><legend><?php esc_html_e( 'Kehadiran', 'undangan-digital-bali' ); ?></legend>
							<label><input type="radio" name="hadir" value="hadir" required> <?php esc_html_e( 'Hadir', 'undangan-digital-bali' ); ?></label>
							<label><input type="radio" name="hadir" value="tidak"> <?php esc_html_e( 'Tidak hadir', 'undangan-digital-bali' ); ?></label>
							<label><input type="radio" name="hadir" value="ragu"> <?php esc_html_e( 'Masih ragu', 'undangan-digital-bali' ); ?></label>
						</fieldset>
						<?php if ( ! empty( $rsvp['askCount'] ) ) : ?>
							<label class="udb-f udb-f--count"><span><?php esc_html_e( 'Jumlah orang yang hadir', 'undangan-digital-bali' ); ?></span>
								<select name="jumlah"><?php for ( $n = 1; $n <= 10; $n++ ) : ?><option value="<?php echo (int) $n; ?>"><?php echo (int) $n; ?></option><?php endfor; ?></select></label>
						<?php endif; ?>
						<label class="udb-f"><span><?php esc_html_e( 'Ucapan & doa (opsional)', 'undangan-digital-bali' ); ?></span>
							<textarea name="ucapan" rows="3" maxlength="500"></textarea></label>
						<input type="text" name="website" tabindex="-1" autocomplete="off" class="udb-hp" aria-hidden="true">
						<input type="hidden" name="pdp_context" value="rsvp-undangan">
						<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( self::PDP_VERSION ); ?>">
						<?php if ( ! empty( $rsvp['showWishes'] ) ) : ?>
							<label class="udb-check"><input type="checkbox" name="tampil" value="1"> <span><?php esc_html_e( 'Tampilkan nama dan ucapan saya di buku tamu undangan ini (bisa dilihat semua yang membuka undangan).', 'undangan-digital-bali' ); ?></span></label>
						<?php endif; ?>
						<details class="udb-pdp"><summary><?php esc_html_e( 'Rincian pemrosesan data pribadi', 'undangan-digital-bali' ); ?></summary>
							<p><?php esc_html_e( 'Pengundang (pemilik undangan) menerima nama, konfirmasi kehadiran, jumlah orang, dan ucapan Anda untuk menyiapkan acara; kami menyimpannya atas nama pengundang. Ucapan hanya tampil publik bila Anda mencentang persetujuan di atas. Data disimpan selama undangan ada dan terhapus bila undangan dihapus. Untuk melihat, memperbaiki, atau menghapus data Anda, hubungi pengundang atau kami.', 'undangan-digital-bali' ); ?>
							<?php if ( $privacy ) : ?> <a href="<?php echo esc_url( $privacy ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'undangan-digital-bali' ); ?></a><?php endif; ?></p>
						</details>
						<button type="submit" class="udb-btn"><?php esc_html_e( 'Kirim konfirmasi', 'undangan-digital-bali' ); ?></button>
						<p class="udb-note"><?php esc_html_e( 'Dengan menekan "Kirim konfirmasi", Anda meminta pengundang mencatat data di atas.', 'undangan-digital-bali' ); ?></p>
						<p class="udb-msg" data-udb-msg role="status" hidden></p>
					</form>
				</section>
			<?php endif; ?>

			<?php if ( $show_rsvp && ! empty( $rsvp['showWishes'] ) ) : ?>
				<section class="udb-x__block" id="ucapan">
					<h2 class="udb-x__title"><?php echo esc_html( $rsvp['wishesTitle'] ?? __( 'Ucapan & Doa', 'undangan-digital-bali' ) ); ?></h2>
					<ul class="udb-wishes" data-udb-wishes>
						<?php foreach ( $wishes as $w ) : ?>
							<li><b><?php echo esc_html( $w['nama'] ); ?></b><?php if ( 'hadir' === $w['hadir'] ) : ?><span class="udb-tag"><?php esc_html_e( 'Hadir', 'undangan-digital-bali' ); ?></span><?php endif; ?><p><?php echo esc_html( $w['ucapan'] ); ?></p><?php if ( $w['waktu'] ) : ?><small><?php echo esc_html( $w['waktu'] ); ?></small><?php endif; ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="udb-empty" data-udb-wishes-empty<?php echo $wishes ? ' hidden' : ''; ?>><?php esc_html_e( 'Jadilah yang pertama menuliskan ucapan.', 'undangan-digital-bali' ); ?></p>
				</section>
			<?php endif; ?>

			<?php if ( $show_hadiah ) : ?>
				<section class="udb-x__block" id="amplop">
					<h2 class="udb-x__title"><?php echo esc_html( $hadiah['title'] ?? '' ); ?></h2>
					<?php if ( ! empty( $hadiah['text'] ) ) : ?><p class="udb-x__lead"><?php echo esc_html( $hadiah['text'] ); ?></p><?php endif; ?>
					<div class="udb-gifts">
						<?php foreach ( (array) ( $hadiah['accounts'] ?? array() ) as $acc ) : ?>
							<?php if ( empty( $acc['number'] ) ) { continue; } ?>
							<div class="udb-gift"><span class="udb-gift__bank"><?php echo esc_html( $acc['bank'] ?? '' ); ?></span><b class="udb-gift__no"><?php echo esc_html( $acc['number'] ); ?></b><span><?php echo esc_html( $acc['name'] ?? '' ); ?></span>
								<button type="button" class="udb-btn udb-btn--ghost" data-udb-copy="<?php echo esc_attr( preg_replace( '/\s+/', '', $acc['number'] ) ); ?>"><?php esc_html_e( 'Salin nomor', 'undangan-digital-bali' ); ?></button></div>
						<?php endforeach; ?>
						<?php if ( ! empty( $hadiah['qris'] ) ) : ?>
							<?php $qris = wp_get_attachment_image_url( (int) $hadiah['qris'], 'medium_large' ); ?>
							<?php if ( $qris ) : ?><figure class="udb-gift udb-gift--qris"><img src="<?php echo esc_url( $qris ); ?>" alt="<?php esc_attr_e( 'QRIS', 'undangan-digital-bali' ); ?>" loading="lazy"><figcaption><?php esc_html_e( 'Pindai dengan aplikasi bank atau dompet digital', 'undangan-digital-bali' ); ?></figcaption></figure><?php endif; ?>
						<?php endif; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! $demo && self::lengkap( $id ) ) : ?>
				<p class="udb-x__fine"><?php esc_html_e( 'Pengundang dapat melihat kapan undangan ini dibuka melalui tautan Anda.', 'undangan-digital-bali' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function defaults( $section ) {
		$s   = self::sections( array() )[ $section ];
		$out = array();
		foreach ( $s['fields'] as $k => $f ) {
			$out[ $k ] = $f['default'];
		}
		return $out;
	}
}

UDB_Tamu::init();
