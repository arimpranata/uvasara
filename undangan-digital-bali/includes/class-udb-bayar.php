<?php
/**
 * Pratinjau tanpa akun, pesanan paket, pembayaran transfer bank, unggah bukti, dan verifikasi admin.
 *
 * Alur:
 * - Pengunjung bisa langsung membuat undangan pratinjau tanpa mendaftar. Di belakang layar dibuat
 *   akun tamu sementara (dihapus otomatis setelah 30 hari bila tidak didaftarkan).
 * - Saat menekan Publikasikan: tamu diarahkan ke Daftar (undangannya ikut pindah ke akun baru),
 *   lalu ke halaman pembayaran.
 * - Pesanan: pilih paket → transfer ke rekening → unggah bukti → admin memverifikasi → paket aktif.
 * - Satu paket = satu undangan. Undangan berikutnya dibeli sebagai add-on (persentase harga paket).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Bayar {

	const DB_VERSION  = '3';
	const PDP_VERSION = '2026-11-12';
	const GUEST_META  = '_udb_tamu';
	const ORDER_META  = '_udb_pesanan';
	const ADDON_META  = '_udb_addon';
	const GUEST_DAYS  = 30;
	const PROOF_DAYS  = 365;
	const COOKIE      = 'udb_tamu';

	/** True saat akun tamu sedang dibuat (dipakai modul Mitra agar tidak dicatat sebagai pendaftar). */
	public static $creating_guest = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'install' ), 5 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'udb_bayar_harian', array( __CLASS__, 'daily' ) );
		add_action( 'set_auth_cookie', array( __CLASS__, 'merge_guest' ), 10, 6 );
		add_action( 'udb_portal_route_bayar', array( __CLASS__, 'route_bayar' ), 10, 2 );
		add_action( 'udb_portal_route_pesanan', array( __CLASS__, 'route_pesanan' ), 10, 2 );
		add_action( 'udb_portal_route_bukti', array( __CLASS__, 'route_bukti' ), 10, 2 );
		add_filter( 'udb_portal_nav', array( __CLASS__, 'nav' ), 20 );
		add_filter( 'udb_upgrade_url', array( __CLASS__, 'upgrade_url' ), 10, 3 );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_udb_pesanan', array( __CLASS__, 'admin_action' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Tabel                                                               */
	/* ------------------------------------------------------------------ */

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'udb_pesanan';
	}

	public static function install() {
		if ( get_option( 'udb_bayar_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			kode varchar(20) NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			paket varchar(20) NOT NULL,
			jenis varchar(10) NOT NULL DEFAULT 'paket',
			jumlah int(10) unsigned NOT NULL DEFAULT 0,
			harga int(10) unsigned NOT NULL DEFAULT 0,
			diskon int(10) unsigned NOT NULL DEFAULT 0,
			voucher varchar(32) NOT NULL DEFAULT '',
			promo varchar(80) NOT NULL DEFAULT '',
			promo_diskon int(10) unsigned NOT NULL DEFAULT 0,
			promo_gabung tinyint(1) unsigned NOT NULL DEFAULT 0,
			promo_akhir datetime NULL,
			status varchar(12) NOT NULL DEFAULT 'menunggu',
			bukti varchar(80) NOT NULL DEFAULT '',
			pengirim varchar(100) NOT NULL DEFAULT '',
			catatan varchar(255) NOT NULL DEFAULT '',
			mitra_id bigint(20) unsigned NOT NULL DEFAULT 0,
			pdp text NULL,
			dibuat datetime NOT NULL,
			diunggah datetime NULL,
			diputus datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY kode (kode),
			KEY user_status (user_id,status),
			KEY status (status)
		) $c;"
		);
		update_option( 'udb_bayar_db', self::DB_VERSION );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'udb_bayar_harian' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'udb_bayar_harian' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Pengaturan pembayaran                                               */
	/* ------------------------------------------------------------------ */

	public static function bank() {
		return array(
			'bank'  => (string) UDB_Settings::get( 'bank_nama', 'BCA' ),
			'nomor' => (string) UDB_Settings::get( 'bank_nomor', '4160199712' ),
			'nama'  => (string) UDB_Settings::get( 'bank_atas_nama', 'IB Putu Arim Pranata' ),
		);
	}

	public static function wa_number() {
		$d = preg_replace( '/\D/', '', (string) UDB_Settings::get( 'wa_admin', '087769642500' ) );
		if ( $d && '0' === $d[0] ) {
			$d = '62' . substr( $d, 1 );
		}
		return $d;
	}

	public static function wa_url( $text ) {
		$n = self::wa_number();
		return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode( $text ) : '';
	}

	/** Diskon undangan tambahan (add-on) dalam persen: harga add-on = harga paket dikurangi persentase ini. */
	public static function addon_rate() {
		return max( 0, min( 99, (int) UDB_Settings::get( 'persen_addon', 30 ) ) );
	}

	public static function status_labels() {
		return array(
			'menunggu'   => __( 'Menunggu pembayaran', 'undangan-digital-bali' ),
			'verifikasi' => __( 'Menunggu verifikasi', 'undangan-digital-bali' ),
			'lunas'      => __( 'Lunas', 'undangan-digital-bali' ),
			'ditolak'    => __( 'Bukti ditolak', 'undangan-digital-bali' ),
			'batal'      => __( 'Dibatalkan', 'undangan-digital-bali' ),
		);
	}

	public static function jenis_label( $jenis ) {
		$l = array(
			'paket'   => __( 'Paket', 'undangan-digital-bali' ),
			'addon'   => __( 'Undangan tambahan (add-on)', 'undangan-digital-bali' ),
			'upgrade' => __( 'Naik paket', 'undangan-digital-bali' ),
		);
		return $l[ $jenis ] ?? $jenis;
	}

	/* ------------------------------------------------------------------ */
	/* Akun tamu (pratinjau tanpa daftar)                                   */
	/* ------------------------------------------------------------------ */

	public static function is_guest( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		return $user_id > 0 && (bool) get_user_meta( $user_id, self::GUEST_META, true );
	}

	/** Buat akun tamu dan masukkan pengunjung. Mengembalikan user ID atau WP_Error. */
	public static function create_guest() {
		if ( ! UDB_Auth::registration_open() ) {
			return new WP_Error( 'closed', __( 'Pendaftaran sedang ditutup. Silakan masuk untuk membuat undangan.', 'undangan-digital-bali' ) );
		}
		if ( ! empty( $_POST['website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- honeypot, nonce diperiksa di handle_create().
			return new WP_Error( 'spam', __( 'Permintaan ditolak.', 'undangan-digital-bali' ) );
		}
		if ( UDB_Auth::throttled( 'tamu', 5, HOUR_IN_SECONDS, true ) ) {
			return new WP_Error( 'limit', __( 'Terlalu banyak undangan pratinjau dari jaringan ini. Coba lagi nanti atau daftar akun.', 'undangan-digital-bali' ) );
		}
		self::$creating_guest = true;
		$id = wp_insert_user(
			array(
				'user_login'   => 'pratinjau-' . strtolower( wp_generate_password( 10, false ) ),
				'user_pass'    => wp_generate_password( 32, true, true ),
				'display_name' => __( 'Tamu', 'undangan-digital-bali' ),
				'role'         => UDB_ROLE,
			)
		);
		self::$creating_guest = false;
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_user_meta( $id, self::GUEST_META, time() );
		wp_set_current_user( $id );
		wp_set_auth_cookie( $id, true, is_ssl() );
		self::set_cookie( $id . '|' . self::sign( $id ), time() + self::GUEST_DAYS * DAY_IN_SECONDS );
		return $id;
	}

	private static function sign( $id ) {
		return substr( wp_hash( 'udb-tamu|' . (int) $id ), 0, 20 );
	}

	private static function set_cookie( $value, $expire ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie( self::COOKIE, $value, array( 'expires' => $expire, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		$_COOKIE[ self::COOKIE ] = $value;
	}

	/**
	 * Saat pengguna masuk/mendaftar (email, Google, dll.) di perangkat yang punya undangan tamu,
	 * undangan dan berkasnya dipindahkan ke akun tersebut lalu akun tamu dihapus.
	 */
	public static function merge_guest( $cookie, $expire, $expiration, $user_id, $scheme = '', $token = '' ) {
		$raw = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		if ( ! $raw || false === strpos( $raw, '|' ) ) {
			return;
		}
		list( $guest, $sig ) = explode( '|', $raw, 2 );
		$guest = (int) $guest;
		if ( ! $guest || $guest === (int) $user_id || ! hash_equals( self::sign( $guest ), $sig ) || ! self::is_guest( $guest ) || self::is_guest( $user_id ) ) {
			return;
		}
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_author' => (int) $user_id ), array( 'post_author' => $guest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_user_cache( $guest );
		wp_cache_flush_group( 'posts' );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $guest );
		self::set_cookie( '', time() - YEAR_IN_SECONDS );
	}

	/** Harian: hapus akun tamu kedaluwarsa dan bukti transfer yang melewati masa simpan. */
	public static function daily() {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$old = get_users(
			array(
				'meta_key'     => self::GUEST_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'   => time() - self::GUEST_DAYS * DAY_IN_SECONDS, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare' => '<',
				'meta_type'    => 'NUMERIC',
				'fields'       => 'ID',
				'number'       => 200,
			)
		);
		foreach ( $old as $uid ) {
			$posts = get_posts( array( 'author' => $uid, 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
			foreach ( $posts as $pid ) {
				'attachment' === get_post_type( $pid ) ? wp_delete_attachment( $pid, true ) : wp_delete_post( $pid, true );
			}
			wp_delete_user( $uid );
		}
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, bukti FROM ' . self::table() . " WHERE bukti <> '' AND diputus IS NOT NULL AND diputus < %s LIMIT 200", gmdate( 'Y-m-d H:i:s', time() - self::PROOF_DAYS * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		foreach ( $rows as $r ) {
			self::delete_proof_file( $r->bukti );
			$wpdb->update( self::table(), array( 'bukti' => '' ), array( 'id' => $r->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/* ------------------------------------------------------------------ */
	/* Kuota: satu paket = satu undangan                                   */
	/* ------------------------------------------------------------------ */

	/** Jumlah undangan berbayar milik pengguna (pesanan lunas + undangan berpaket yang diatur admin). */
	public static function paid_units( $user_id ) {
		global $wpdb;
		$orders = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE user_id = %d AND status = 'lunas' AND jenis IN ('paket','addon')", $user_id ) ); // phpcs:ignore WordPress.DB
		$manual = 0;
		$ids    = get_posts( array( 'post_type' => UDB_POST_TYPE, 'author' => $user_id, 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'numberposts' => -1, 'fields' => 'ids' ) );
		foreach ( $ids as $id ) {
			if ( UDB_Paket::DEFAULT !== UDB_Paket::of( $id ) && ! get_post_meta( $id, self::ORDER_META, true ) ) {
				$manual++;
			}
		}
		return $orders + $manual;
	}

	public static function slots( $user_id ) {
		return max( 1, self::paid_units( $user_id ) );
	}

	public static function can_create( $user_id ) {
		if ( user_can( $user_id, 'edit_others_udb_undangans' ) ) {
			return true;
		}
		return UDB_Access::count_for_user( $user_id, array( 'publish', 'draft', 'pending', 'future', 'private' ) ) < self::slots( $user_id );
	}

	/** Pesanan lunas (paket/add-on) yang belum dipasang ke undangan. */
	public static function unassigned_credit( $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE user_id = %d AND status = 'lunas' AND jenis IN ('paket','addon') AND post_id = 0 ORDER BY id ASC LIMIT 1", $user_id ) ); // phpcs:ignore WordPress.DB
	}

	/** Pasang paket dari pesanan lunas ke undangan. */
	public static function apply_order( $order, $post_id ) {
		global $wpdb;
		UDB_Paket::set( $post_id, $order->paket );
		if ( 'upgrade' !== $order->jenis ) {
			update_post_meta( $post_id, self::ORDER_META, (int) $order->id );
			if ( 'addon' === $order->jenis ) {
				update_post_meta( $post_id, self::ADDON_META, 1 );
			}
		}
		$wpdb->update( self::table(), array( 'post_id' => (int) $post_id ), array( 'id' => (int) $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** Dipanggil setelah undangan baru dibuat: pakai kredit paket yang belum terpakai. */
	public static function assign_credit( $post_id ) {
		$credit = self::unassigned_credit( (int) get_post_field( 'post_author', $post_id ) );
		if ( $credit ) {
			self::apply_order( $credit, $post_id );
			return true;
		}
		return false;
	}

	/* ------------------------------------------------------------------ */
	/* Harga                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Jenis pesanan untuk undangan tertentu (0 = belum ada undangan).
	 *
	 * @return string paket | addon | upgrade
	 */
	public static function jenis_for( $user_id, $post_id ) {
		if ( $post_id && UDB_Paket::DEFAULT !== UDB_Paket::of( $post_id ) ) {
			return 'upgrade';
		}
		return self::paid_units( $user_id ) > 0 ? 'addon' : 'paket';
	}

	public static function price( $key, $jenis, $post_id = 0 ) {
		$all  = UDB_Paket::all();
		$base = isset( $all[ $key ] ) ? (int) $all[ $key ]['harga'] : 0;
		if ( 'addon' === $jenis ) {
			return (int) round( $base * ( 100 - self::addon_rate() ) / 100 );
		}
		if ( 'upgrade' === $jenis ) {
			$now  = (int) ( $all[ UDB_Paket::of( $post_id ) ]['harga'] ?? 0 );
			$diff = max( 0, $base - $now );
			return get_post_meta( $post_id, self::ADDON_META, true ) ? (int) round( $diff * ( 100 - self::addon_rate() ) / 100 ) : $diff;
		}
		return $base;
	}

	/** Paket yang boleh dipilih untuk pesanan ini, key => harga. */
	public static function options( $jenis, $post_id = 0 ) {
		$out = array();
		$now = $post_id ? (int) ( UDB_Paket::all()[ UDB_Paket::of( $post_id ) ]['harga'] ?? 0 ) : 0;
		foreach ( UDB_Paket::all() as $key => $p ) {
			if ( (int) $p['harga'] <= 0 || ( 'upgrade' === $jenis && (int) $p['harga'] <= $now ) ) {
				continue;
			}
			$out[ $key ] = self::price( $key, $jenis, $post_id );
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* URL                                                                 */
	/* ------------------------------------------------------------------ */

	public static function order_url( $key = '', $post_id = 0 ) {
		$key  = UDB_Paket::key_from( $key );
		$args = UDB_Paket::exists( $key ) && 'pratinjau' !== $key ? array( 'paket' => $key ) : array();
		return UDB_Portal::url( 'bayar' . ( $post_id ? '/' . (int) $post_id : '' ), $args );
	}

	public static function upgrade_url( $url, $post_id, $key ) {
		return self::order_url( $key, $post_id );
	}

	/** Tujuan setelah tombol Publikasikan ditekan tanpa paket: Daftar (tamu) atau Pembayaran. */
	public static function publish_redirect( $post_id ) {
		$pay = self::order_url( '', $post_id );
		if ( self::is_guest() ) {
			UDB_Portal::redirect( 'daftar', array( 'redirect_to' => rawurlencode( $pay ), 'pesan' => 'daftar-publikasi' ) );
		}
		wp_safe_redirect( add_query_arg( 'pesan', 'pilih-paket', $pay ) );
		exit;
	}

	public static function nav( $nav ) {
		if ( self::is_guest() ) {
			unset( $nav['profil'] );
			return $nav;
		}
		$out = array();
		foreach ( $nav as $k => $v ) {
			if ( 'profil' === $k ) {
				$out['pesanan'] = __( 'Pembayaran', 'undangan-digital-bali' );
			}
			$out[ $k ] = $v;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Data pesanan                                                        */
	/* ------------------------------------------------------------------ */

	public static function get( $id_or_kode ) {
		global $wpdb;
		$col = is_numeric( $id_or_kode ) ? 'id' : 'kode';
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE $col = %s", (string) $id_or_kode ) ); // phpcs:ignore WordPress.DB
	}

	public static function for_user( $user_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE user_id = %d AND status <> 'batal' ORDER BY id DESC LIMIT 100", $user_id ) ); // phpcs:ignore WordPress.DB
	}

	/** Pesanan yang masih terbuka untuk undangan ini (atau tanpa undangan bila $post_id = 0). */
	public static function open_for( $user_id, $post_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE user_id = %d AND post_id = %d AND status IN ('menunggu','verifikasi','ditolak') ORDER BY id DESC LIMIT 1", $user_id, $post_id ) ); // phpcs:ignore WordPress.DB
	}

	private static function new_kode() {
		do {
			$kode = 'UVS' . gmdate( 'ymd' ) . '-' . strtoupper( wp_generate_password( 4, false ) );
		} while ( self::get( $kode ) );
		return $kode;
	}

	public static function create( $user_id, $post_id, $key, $jenis ) {
		global $wpdb;
		$kode  = self::new_kode();
		$base  = self::price( $key, $jenis, $post_id );
		$promo = UDB_Promo::columns( $key, $jenis, $base );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array_merge( $promo, array(
				'kode'    => $kode,
				'user_id' => (int) $user_id,
				'post_id' => (int) $post_id,
				'paket'   => $key,
				'jenis'   => $jenis,
				'jumlah'  => $base - $promo['promo_diskon'],
				'harga'   => $base,
				'status'  => 'menunggu',
				'dibuat'  => current_time( 'mysql', true ),
			) )
		);
		return self::get( $kode );
	}

	public static function url( $order ) {
		return UDB_Portal::url( 'pesanan/' . $order->kode );
	}

	/* ------------------------------------------------------------------ */
	/* Halaman portal                                                      */
	/* ------------------------------------------------------------------ */

	private static function require_account( $back ) {
		if ( self::is_guest() ) {
			UDB_Portal::redirect( 'daftar', array( 'redirect_to' => rawurlencode( $back ) ) );
		}
	}

	/** /akun/bayar/{undangan?}/ : pilih paket lalu buat pesanan. */
	public static function route_bayar( $arg, $is_post ) {
		$uid     = get_current_user_id();
		$post_id = absint( $arg );
		$back    = self::order_url( isset( $_GET['paket'] ) ? sanitize_key( wp_unslash( $_GET['paket'] ) ) : '', $post_id ); // phpcs:ignore WordPress.Security.NonceVerification
		self::require_account( $back );
		$post = $post_id ? UDB_Portal::owned_post( $post_id ) : null;

		$open = self::open_for( $uid, $post_id );
		if ( $open && 'menunggu' !== $open->status ) {
			wp_safe_redirect( self::url( $open ) );
			exit;
		}
		if ( $post && UDB_Paket::DEFAULT === UDB_Paket::of( $post_id ) && self::assign_credit( $post_id ) ) {
			UDB_Portal::redirect( 'edit/' . $post_id, array( 'pesan' => 'paket-dipasang' ) );
		}
		$jenis   = self::jenis_for( $uid, $post_id );
		$options = self::options( $jenis, $post_id );
		if ( ! $options ) {
			UDB_Portal::redirect( $post_id ? 'edit/' . $post_id : '', array( 'pesan' => 'paket-tertinggi' ) );
		}

		if ( $is_post ) {
			$key = isset( $_POST['paket'] ) ? sanitize_key( wp_unslash( $_POST['paket'] ) ) : '';
			if ( ! isset( $_POST['_udbnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), 'udb_bayar' ) ) {
				UDB_Portal::flash( 'error', __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
			} elseif ( ! isset( $options[ $key ] ) ) {
				UDB_Portal::flash( 'error', __( 'Pilih paket terlebih dahulu.', 'undangan-digital-bali' ) );
			} else {
				global $wpdb;
				// Satu pesanan terbuka per undangan: pesanan lama yang belum dibayar diganti.
				$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . " SET status = 'batal', diputus = %s WHERE user_id = %d AND post_id = %d AND status = 'menunggu'", current_time( 'mysql', true ), $uid, $post_id ) ); // phpcs:ignore WordPress.DB
				$order = self::create( $uid, $post_id, $key, $jenis );
				$vcode = isset( $_POST['voucher'] ) && class_exists( 'UDB_Voucher' ) ? UDB_Voucher::sanitize_code( wp_unslash( $_POST['voucher'] ) ) : '';
				if ( $vcode ) {
					self::use_voucher( $order, $vcode ); // Berhenti di sini bila voucher membuat pesanan gratis.
				}
				wp_safe_redirect( self::url( $order ) );
				exit;
			}
		}
		$selected = isset( $_GET['paket'] ) ? sanitize_key( wp_unslash( $_GET['paket'] ) ) : ( $open ? $open->paket : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $options[ $selected ] ) ) {
			$selected = isset( $options['gold'] ) ? 'gold' : key( $options );
		}
		UDB_Portal::render_page(
			'bayar',
			__( 'Pilih Paket', 'undangan-digital-bali' ),
			array(
				'post'     => $post,
				'jenis'    => $jenis,
				'options'  => $options,
				'selected' => $selected,
			)
		);
	}

	/** /akun/pesanan/{kode?}/ : daftar pesanan, rincian transfer, unggah bukti. */
	public static function route_pesanan( $arg, $is_post ) {
		self::require_account( UDB_Portal::url( 'pesanan' . ( $arg ? '/' . $arg : '' ) ) );
		if ( '' === $arg ) {
			UDB_Portal::render_page( 'pesanan', __( 'Pembayaran', 'undangan-digital-bali' ), array( 'orders' => self::for_user( get_current_user_id() ) ) );
			return;
		}
		$order = self::get( sanitize_text_field( $arg ) );
		if ( ! $order || ( (int) $order->user_id !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			status_header( 404 );
			UDB_Portal::render_page( '404', __( 'Pesanan tidak ditemukan', 'undangan-digital-bali' ) );
			return;
		}
		if ( $is_post ) {
			self::handle_order_post( $order );
		} else {
			$order = UDB_Promo::sync( $order );
		}
		UDB_Portal::render_page( 'pesanan', sprintf( __( 'Pesanan %s', 'undangan-digital-bali' ), $order->kode ), array( 'order' => $order ) );
	}

	private static function handle_order_post( $order ) {
		if ( ! isset( $_POST['_udbnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), 'udb_pesanan_' . $order->id ) ) {
			UDB_Portal::flash( 'error', __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
			return;
		}
		global $wpdb;
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		if ( 'batal' === $op && 'menunggu' === $order->status ) {
			$wpdb->update( self::table(), array( 'status' => 'batal', 'diputus' => current_time( 'mysql', true ) ), array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			UDB_Portal::redirect( 'pesanan', array( 'pesan' => 'pesanan-batal' ) );
		}
		if ( in_array( $op, array( 'voucher', 'hapus_voucher' ), true ) && in_array( $order->status, array( 'menunggu', 'ditolak' ), true ) && class_exists( 'UDB_Voucher' ) ) {
			if ( 'hapus_voucher' === $op ) {
				UDB_Voucher::remove( $order );
				wp_safe_redirect( add_query_arg( 'pesan', 'voucher-hapus', self::url( $order ) ) );
				exit;
			}
			self::use_voucher( $order, UDB_Voucher::sanitize_code( wp_unslash( $_POST['voucher'] ?? '' ) ) );
		}
		if ( 'bukti' !== $op || ! in_array( $order->status, array( 'menunggu', 'ditolak' ), true ) ) {
			return;
		}
		$pengirim = isset( $_POST['pengirim'] ) ? sanitize_text_field( wp_unslash( $_POST['pengirim'] ) ) : '';
		if ( '' === $pengirim ) {
			UDB_Portal::flash( 'error', __( 'Isi nama pemilik rekening pengirim.', 'undangan-digital-bali' ) );
			return;
		}
		if ( empty( $_POST['pdp_consent_bukti'] ) ) {
			UDB_Portal::flash( 'error', __( 'Centang persetujuan pemrosesan bukti transfer untuk melanjutkan.', 'undangan-digital-bali' ) );
			return;
		}
		$file = self::store_proof( isset( $_FILES['bukti'] ) ? $_FILES['bukti'] : null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( is_wp_error( $file ) ) {
			UDB_Portal::flash( 'error', $file->get_error_message() );
			return;
		}
		if ( $order->bukti ) {
			self::delete_proof_file( $order->bukti );
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'status'   => 'verifikasi',
				'bukti'    => $file,
				'pengirim' => mb_substr( $pengirim, 0, 100 ),
				'catatan'  => '',
				'diunggah' => current_time( 'mysql', true ),
				'pdp'      => wp_json_encode(
					array(
						'tujuan'  => 'verifikasi-pembayaran',
						'konteks' => isset( $_POST['pdp_context'] ) ? sanitize_key( wp_unslash( $_POST['pdp_context'] ) ) : 'bukti-transfer',
						'versi'   => isset( $_POST['pdp_notice_version'] ) ? sanitize_text_field( wp_unslash( $_POST['pdp_notice_version'] ) ) : self::PDP_VERSION,
						'waktu'   => current_time( 'mysql', true ),
						'user'    => get_current_user_id(),
					)
				),
			),
			array( 'id' => $order->id )
		);
		self::notify_admin( self::get( $order->id ) );
		wp_safe_redirect( add_query_arg( 'pesan', 'bukti-terkirim', self::url( $order ) ) );
		exit;
	}

	/**
	 * Pasang voucher lalu arahkan kembali ke halaman pesanan. Diskon penuh: pesanan langsung lunas.
	 */
	public static function use_voucher( $order, $code ) {
		$res = $code ? UDB_Voucher::apply( $order, $code ) : new WP_Error( 'empty', __( 'Masukkan kode voucher.', 'undangan-digital-bali' ) );
		if ( is_wp_error( $res ) ) {
			set_transient( 'udb_vmsg_' . get_current_user_id(), $res->get_error_message(), MINUTE_IN_SECONDS );
			wp_safe_redirect( add_query_arg( 'pesan', 'voucher-gagal', self::url( $order ) ) );
			exit;
		}
		if ( (int) $res->jumlah <= 0 ) {
			global $wpdb;
			$wpdb->update( self::table(), array( 'pengirim' => __( 'Voucher', 'undangan-digital-bali' ), 'catatan' => sprintf( 'Gratis dengan voucher %s', $res->voucher ) ), array( 'id' => $res->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::approve( self::get( $res->id ) );
			wp_safe_redirect( add_query_arg( 'pesan', 'voucher-gratis', self::url( $res ) ) );
			exit;
		}
		wp_safe_redirect( add_query_arg( 'pesan', 'voucher-ok', self::url( $res ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Berkas bukti transfer (tidak masuk Media, tidak bisa dibuka publik) */
	/* ------------------------------------------------------------------ */

	private static function proof_dir() {
		$up  = wp_upload_dir( null, false );
		$dir = trailingslashit( $up['basedir'] ) . 'udb-bukti';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $dir;
	}

	private static function store_proof( $f ) {
		if ( ! $f || ! isset( $f['error'] ) || UPLOAD_ERR_NO_FILE === (int) $f['error'] ) {
			return new WP_Error( 'none', __( 'Pilih foto atau PDF bukti transfer.', 'undangan-digital-bali' ) );
		}
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
			return new WP_Error( 'upload', __( 'Berkas gagal diunggah. Coba lagi.', 'undangan-digital-bali' ) );
		}
		if ( (int) $f['size'] > 5 * MB_IN_BYTES ) {
			return new WP_Error( 'size', __( 'Ukuran berkas maksimal 5 MB.', 'undangan-digital-bali' ) );
		}
		$mimes = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' );
		$check = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $mimes );
		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			return new WP_Error( 'type', __( 'Format berkas harus JPG, PNG, WEBP, atau PDF.', 'undangan-digital-bali' ) );
		}
		$name = strtolower( wp_generate_password( 32, false ) ) . '.' . $check['ext'];
		if ( ! move_uploaded_file( $f['tmp_name'], self::proof_dir() . '/' . $name ) ) {
			return new WP_Error( 'move', __( 'Berkas gagal disimpan. Coba lagi.', 'undangan-digital-bali' ) );
		}
		return $name;
	}

	public static function delete_proof_file( $name ) {
		$name = basename( (string) $name );
		$path = self::proof_dir() . '/' . $name;
		if ( $name && file_exists( $path ) ) {
			wp_delete_file( $path );
		}
	}

	/** /akun/bukti/{id}/ : tampilkan bukti untuk pembeli dan admin saja. */
	public static function route_bukti( $arg ) {
		$order = self::get( absint( $arg ) );
		if ( ! $order || ! $order->bukti || ( (int) $order->user_id !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			status_header( 404 );
			exit;
		}
		$path = self::proof_dir() . '/' . basename( $order->bukti );
		if ( ! file_exists( $path ) ) {
			status_header( 404 );
			exit;
		}
		$type = wp_check_filetype( $path );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
		header( 'Content-Disposition: inline; filename="bukti-' . $order->kode . '.' . $type['ext'] . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Verifikasi admin                                                    */
	/* ------------------------------------------------------------------ */

	public static function approve( $order ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'status' => 'lunas', 'catatan' => '', 'diputus' => current_time( 'mysql', true ) ), array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$order = self::get( $order->id );
		if ( $order->post_id && get_post( $order->post_id ) ) {
			self::apply_order( $order, $order->post_id );
		} elseif ( 'upgrade' !== $order->jenis ) {
			// Belum ada undangan di pesanan: pasang ke undangan pratinjau tertua milik pembeli, bila ada.
			$ids = get_posts( array( 'post_type' => UDB_POST_TYPE, 'author' => $order->user_id, 'post_status' => array( 'draft', 'pending', 'publish' ), 'numberposts' => -1, 'orderby' => 'date', 'order' => 'ASC', 'fields' => 'ids' ) );
			foreach ( $ids as $id ) {
				if ( UDB_Paket::DEFAULT === UDB_Paket::of( $id ) && ! get_post_meta( $id, self::ORDER_META, true ) ) {
					self::apply_order( $order, $id );
					break;
				}
			}
		}
		$order = self::get( $order->id );
		/** Pesanan terverifikasi lunas (dipakai modul Mitra untuk mencatat komisi). */
		do_action( 'udb_pesanan_lunas', $order );
		self::notify_user( $order, 'lunas' );
	}

	/** Hapus pesanan, berkas bukti, dan komisi yang belum dibayar. */
	public static function delete( $order ) {
		global $wpdb;
		if ( $order->bukti ) {
			self::delete_proof_file( $order->bukti );
		}
		if ( class_exists( 'UDB_Mitra' ) ) {
			$wpdb->delete( UDB_Mitra::table(), array( 'pesanan_id' => (int) $order->id, 'status' => 'tertunda' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		if ( $order->post_id && (int) get_post_meta( $order->post_id, self::ORDER_META, true ) === (int) $order->id ) {
			delete_post_meta( $order->post_id, self::ORDER_META ); // Paket tetap; dianggap diatur admin.
		}
		$wpdb->delete( self::table(), array( 'id' => (int) $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		do_action( 'udb_pesanan_dihapus', $order );
	}

	public static function reject( $order, $reason ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'status' => 'ditolak', 'catatan' => mb_substr( $reason, 0, 255 ), 'diputus' => current_time( 'mysql', true ) ), array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::notify_user( self::get( $order->id ), 'ditolak' );
	}

	public static function admin_menu() {
		global $wpdb;
		$n = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status = 'verifikasi'" ); // phpcs:ignore WordPress.DB
		add_submenu_page(
			'edit.php?post_type=' . UDB_POST_TYPE,
			__( 'Pesanan & Pembayaran', 'undangan-digital-bali' ),
			__( 'Pesanan', 'undangan-digital-bali' ) . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ),
			'manage_options',
			'udb-pesanan',
			array( __CLASS__, 'admin_page' )
		);
	}

	public static function admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'undangan-digital-bali' ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_admin_referer( 'udb_pesanan_admin_' . $id );
		$order = self::get( $id );
		$op    = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$msg   = '';
		if ( $order && 'hapus' === $op ) {
			self::delete( $order );
			$msg = 'dihapus';
		} elseif ( $order && 'terima' === $op && in_array( $order->status, array( 'menunggu', 'verifikasi', 'ditolak' ), true ) ) {
			self::approve( $order );
			$msg = 'diterima';
		} elseif ( $order && 'tolak' === $op && 'verifikasi' === $order->status ) {
			$reason = isset( $_POST['alasan'] ) ? sanitize_text_field( wp_unslash( $_POST['alasan'] ) ) : '';
			self::reject( $order, $reason ? $reason : __( 'Bukti transfer belum sesuai.', 'undangan-digital-bali' ) );
			$msg = 'ditolak';
		}
		wp_safe_redirect( add_query_arg( array( 'post_type' => UDB_POST_TYPE, 'page' => 'udb-pesanan', 'msg' => $msg, 'status' => isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '' ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public static function admin_page() {
		global $wpdb;
		$labels = self::status_labels();
		$tab    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'verifikasi'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab    = isset( $labels[ $tab ] ) || 'semua' === $tab ? $tab : 'verifikasi';
		$where  = 'semua' === $tab ? '' : $wpdb->prepare( 'WHERE status = %s', $tab );
		$rows   = $wpdb->get_results( 'SELECT * FROM ' . self::table() . " $where ORDER BY id DESC LIMIT 200" ); // phpcs:ignore WordPress.DB
		$counts = wp_list_pluck( $wpdb->get_results( 'SELECT status, COUNT(*) n FROM ' . self::table() . ' GROUP BY status' ), 'n', 'status' ); // phpcs:ignore WordPress.DB
		$paket  = UDB_Paket::all();
		$msg    = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$base   = admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-pesanan' );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Pesanan & Pembayaran', 'undangan-digital-bali' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( UDB_Dasbor::url( array( 'tab' => 'pesanan' ) ) ); ?>"><?php esc_html_e( 'Lihat dasbor pesanan', 'undangan-digital-bali' ); ?></a>
			<hr class="wp-header-end">
			<?php if ( 'diterima' === $msg ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Pembayaran diterima. Paket sudah aktif dan pembeli diberi tahu lewat email.', 'undangan-digital-bali' ); ?></p></div>
			<?php elseif ( 'dihapus' === $msg ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Pesanan dihapus.', 'undangan-digital-bali' ); ?></p></div>
			<?php elseif ( 'ditolak' === $msg ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Bukti ditolak. Pembeli diberi tahu dan bisa mengunggah ulang.', 'undangan-digital-bali' ); ?></p></div>
			<?php endif; ?>
			<p><?php echo esc_html( sprintf( __( 'Pembayaran masuk ke %1$s %2$s a.n. %3$s. Cocokkan nominal dan kode pesanan di berita transfer sebelum menerima.', 'undangan-digital-bali' ), self::bank()['bank'], self::bank()['nomor'], self::bank()['nama'] ) ); ?></p>
			<ul class="subsubsub">
				<?php
				$tabs = array_merge( array( 'verifikasi' => $labels['verifikasi'] ), $labels, array( 'semua' => __( 'Semua', 'undangan-digital-bali' ) ) );
				$i    = 0;
				foreach ( $tabs as $k => $l ) :
					?>
					<li><?php echo $i++ ? ' | ' : ''; ?><a href="<?php echo esc_url( add_query_arg( 'status', $k, $base ) ); ?>" class="<?php echo $tab === $k ? 'current' : ''; ?>"><?php echo esc_html( $l ); ?> <span class="count">(<?php echo (int) ( 'semua' === $k ? array_sum( $counts ) : ( $counts[ $k ] ?? 0 ) ); ?>)</span></a></li>
				<?php endforeach; ?>
			</ul>
			<table class="widefat striped" style="margin-top:12px">
				<thead><tr>
					<th><?php esc_html_e( 'Kode', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Pembeli', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Pesanan', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Jumlah', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Bukti', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Aksi', 'undangan-digital-bali' ); ?></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'Belum ada pesanan di sini.', 'undangan-digital-bali' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $r ) : ?>
					<?php $u = get_userdata( $r->user_id ); ?>
					<tr>
						<td><strong><?php echo esc_html( $r->kode ); ?></strong><br><small><?php echo esc_html( get_date_from_gmt( $r->dibuat, 'j M Y H:i' ) ); ?></small></td>
						<td><?php echo $u ? esc_html( $u->display_name ) . '<br><small>' . esc_html( $u->user_email ) . '</small>' : '—'; ?></td>
						<td><?php echo esc_html( self::jenis_label( $r->jenis ) . ' · ' . ( $paket[ $r->paket ]['nama'] ?? $r->paket ) ); ?>
							<?php if ( $r->post_id ) : ?><br><small><a href="<?php echo esc_url( UDB_Portal::url( 'edit/' . $r->post_id ) ); ?>"><?php echo esc_html( get_the_title( $r->post_id ) ); ?></a></small><?php endif; ?></td>
						<td><?php echo esc_html( UDB_Paket::rupiah( $r->jumlah ) ); ?><?php echo (int) $r->promo_diskon ? '<br><small>' . esc_html( sprintf( __( '%1$s (−%2$s)', 'undangan-digital-bali' ), $r->promo, UDB_Paket::rupiah( $r->promo_diskon ) ) ) . '</small>' : ''; ?><?php echo $r->voucher ? '<br><small>' . esc_html( sprintf( __( 'Voucher %1$s (−%2$s)', 'undangan-digital-bali' ), $r->voucher, UDB_Paket::rupiah( $r->diskon ) ) ) . '</small>' : ''; ?></td>
						<td><?php if ( $r->bukti ) : ?><a href="<?php echo esc_url( UDB_Portal::url( 'bukti/' . $r->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat bukti', 'undangan-digital-bali' ); ?></a><br><small><?php echo esc_html( $r->pengirim ); ?></small><?php else : ?>—<?php endif; ?></td>
						<td><?php echo esc_html( $labels[ $r->status ] ?? $r->status ); ?><?php echo $r->catatan ? '<br><small>' . esc_html( $r->catatan ) . '</small>' : ''; ?></td>
						<td>
							<?php if ( in_array( $r->status, array( 'menunggu', 'verifikasi', 'ditolak' ), true ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
									<?php wp_nonce_field( 'udb_pesanan_admin_' . $r->id ); ?>
									<input type="hidden" name="action" value="udb_pesanan"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
									<button class="button button-primary" name="op" value="terima" onclick="return confirm('<?php echo esc_js( __( 'Dana sudah masuk ke rekening dan nominalnya sesuai?', 'undangan-digital-bali' ) ); ?>')"><?php esc_html_e( 'Terima', 'undangan-digital-bali' ); ?></button>
								</form>
							<?php endif; ?>
							<?php if ( 'verifikasi' === $r->status ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="var a=prompt('<?php echo esc_js( __( 'Alasan penolakan (dikirim ke pembeli):', 'undangan-digital-bali' ) ); ?>');if(a===null)return false;this.alasan.value=a;">
									<?php wp_nonce_field( 'udb_pesanan_admin_' . $r->id ); ?>
									<input type="hidden" name="action" value="udb_pesanan"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>"><input type="hidden" name="alasan" value="">
									<button class="button" name="op" value="tolak"><?php esc_html_e( 'Tolak', 'undangan-digital-bali' ); ?></button>
								</form>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
								<?php wp_nonce_field( 'udb_pesanan_admin_' . $r->id ); ?>
								<input type="hidden" name="action" value="udb_pesanan"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
								<button class="button-link button-link-delete" name="op" value="hapus" onclick="return confirm('<?php echo esc_js( 'lunas' === $r->status ? __( 'Hapus pesanan LUNAS ini? Catatan pesanan, bukti transfer, dan komisi yang belum dibayar ikut terhapus. Paket yang sudah aktif di undangan tidak dicabut. Tidak bisa dibatalkan.', 'undangan-digital-bali' ) : __( 'Hapus pesanan ini beserta bukti transfernya? Tidak bisa dibatalkan.', 'undangan-digital-bali' ) ); ?>')"><?php esc_html_e( 'Hapus', 'undangan-digital-bali' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Email                                                               */
	/* ------------------------------------------------------------------ */

	private static function notify_admin( $order ) {
		$to = (string) UDB_Settings::get( 'email_admin', get_option( 'admin_email' ) );
		$p  = UDB_Paket::all()[ $order->paket ]['nama'] ?? $order->paket;
		wp_mail(
			$to,
			sprintf( '[%s] Bukti transfer %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $order->kode ),
			sprintf(
				"Bukti transfer baru menunggu verifikasi.\n\nKode: %s\nPesanan: %s %s\nJumlah: %s\n\nPeriksa dan terima di:\n%s",
				$order->kode,
				self::jenis_label( $order->jenis ),
				$p,
				UDB_Paket::rupiah( $order->jumlah ),
				admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-pesanan' )
			)
		);
	}

	private static function notify_user( $order, $what ) {
		$u = get_userdata( $order->user_id );
		if ( ! $u || ! $u->user_email ) {
			return;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$p    = UDB_Paket::all()[ $order->paket ]['nama'] ?? $order->paket;
		if ( 'lunas' === $what ) {
			$link = $order->post_id ? UDB_Portal::url( 'edit/' . $order->post_id ) : UDB_Portal::url( 'baru' );
			wp_mail( $u->user_email, sprintf( '[%s] Pembayaran %s diterima', $site, $order->kode ), sprintf( "Halo %s,\n\nPembayaran untuk paket %s sudah kami terima. Paket aktif dan undangan bisa dipublikasikan:\n%s\n\nTerima kasih.", $u->display_name, $p, $link ) );
		} else {
			wp_mail( $u->user_email, sprintf( '[%s] Bukti transfer %s perlu diunggah ulang', $site, $order->kode ), sprintf( "Halo %s,\n\nBukti transfer untuk pesanan %s belum dapat kami verifikasi: %s\n\nUnggah ulang di:\n%s", $u->display_name, $order->kode, $order->catatan, self::url( $order ) ) );
		}
	}
}

UDB_Bayar::init();
