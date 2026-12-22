<?php
/**
 * Program Reseller: komisi dari setiap pembayaran lunas oleh pengguna yang mendaftar lewat
 * tautan/kode reseller, dan dari pesanan yang dibayar reseller sendiri (untuk undangan klien).
 * Persentase komisi diatur di Undangan → Pengaturan (bawaan 30%).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Mitra {

	const DB_VERSION  = '1';
	const PDP_VERSION = '2026-12-22';
	const META        = '_udb_mitra';
	const CODE_META   = '_udb_mitra_kode';
	const CLICK_META  = '_udb_mitra_klik';
	const REF_META    = '_udb_referrer';
	const COOKIE      = 'udb_ref';
	const COOKIE_DAYS = 30;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'install' ), 5 );
		add_action( 'init', array( __CLASS__, 'capture' ), 1 );
		add_action( 'user_register', array( __CLASS__, 'attach' ), 20 );
		add_action( 'udb_pesanan_lunas', array( __CLASS__, 'commission' ) );
		add_action( 'udb_portal_route_reseller', array( __CLASS__, 'route' ), 10, 2 );
		add_action( 'udb_portal_route_mitra', array( __CLASS__, 'route' ), 10, 2 ); // Alamat lama.
		add_filter( 'udb_portal_nav', array( __CLASS__, 'nav' ), 30 );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_udb_mitra', array( __CLASS__, 'admin_action' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/** Email pemberitahuan (Pasal 21) untuk pengguna yang didaftarkan sebagai reseller oleh admin. */
	private static function notify_added( $user, $code ) {
		$privacy = get_privacy_policy_url();
		$body    = sprintf( __( "Halo %1\$s,\n\nAdmin %2\$s mendaftarkan akun Anda sebagai reseller sesuai persetujuan Anda.\n\nKode reseller: %3\$s\nTautan Anda: %4\$s\n\nData yang kami simpan untuk program ini: nama, email, kode reseller, riwayat rujukan dan komisi, serta rekening & WhatsApp bila Anda mengisinya. Tujuannya hanya untuk mencatat dan membayar komisi. Anda dapat melihat, mengubah, atau berhenti kapan saja di %5\$s; saat berhenti, data rekening dihapus.\n%6\$s\nBila Anda tidak merasa menyetujui ini, balas email ini atau berhenti dari halaman tersebut.", 'undangan-digital-bali' ),
			$user->display_name,
			get_bloginfo( 'name' ),
			$code,
			self::link( $code ),
			UDB_Portal::url( 'reseller' ),
			$privacy ? sprintf( __( 'Kebijakan Privasi: %s', 'undangan-digital-bali' ), $privacy ) . "\n" : ''
		);
		wp_mail( $user->user_email, sprintf( __( '[%s] Akun Anda kini terdaftar sebagai reseller', 'undangan-digital-bali' ), get_bloginfo( 'name' ) ), $body );
	}

	public static function register_exporter( $exporters ) {
		$exporters['udb-reseller'] = array( 'exporter_friendly_name' => __( 'Program Reseller', 'undangan-digital-bali' ), 'callback' => array( __CLASS__, 'export' ) );
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['udb-reseller'] = array( 'eraser_friendly_name' => __( 'Program Reseller', 'undangan-digital-bali' ), 'callback' => array( __CLASS__, 'erase' ) );
		return $erasers;
	}

	public static function export( $email ) {
		$u    = get_user_by( 'email', $email );
		$data = array();
		$m    = $u ? self::get( $u->ID ) : null;
		if ( $m ) {
			$t     = self::totals( $u->ID );
			$items = array();
			foreach ( array( 'kode' => __( 'Kode', 'undangan-digital-bali' ), 'status' => __( 'Status', 'undangan-digital-bali' ), 'sejak' => __( 'Bergabung', 'undangan-digital-bali' ), 'bank' => __( 'Bank', 'undangan-digital-bali' ), 'nomor' => __( 'Nomor rekening', 'undangan-digital-bali' ), 'nama' => __( 'Atas nama', 'undangan-digital-bali' ), 'wa' => __( 'WhatsApp', 'undangan-digital-bali' ) ) as $k => $l ) {
				if ( ! empty( $m[ $k ] ) ) {
					$items[] = array( 'name' => $l, 'value' => $m[ $k ] );
				}
			}
			$items[] = array( 'name' => __( 'Komisi tertunda', 'undangan-digital-bali' ), 'value' => UDB_Paket::rupiah( $t['tertunda'] ) );
			$items[] = array( 'name' => __( 'Komisi dibayar', 'undangan-digital-bali' ), 'value' => UDB_Paket::rupiah( $t['dibayar'] ) );
			$data[]  = array( 'group_id' => 'udb-reseller', 'group_label' => __( 'Program Reseller', 'undangan-digital-bali' ), 'item_id' => 'reseller-' . $u->ID, 'data' => $items );
		}
		return array( 'data' => $data, 'done' => true );
	}

	/** Hapus data mitra; catatan komisi disimpan untuk kewajiban pembukuan (tanpa data rekening). */
	public static function erase( $email ) {
		$u = get_user_by( 'email', $email );
		$m = $u ? self::get( $u->ID ) : null;
		if ( ! $m ) {
			return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
		}
		$m['status'] = 'berhenti';
		foreach ( array( 'bank', 'nomor', 'nama', 'wa', 'catatan', 'pdp' ) as $k ) {
			unset( $m[ $k ] );
		}
		self::log( $m, 'data dihapus lewat permintaan hapus data pribadi' );
		update_user_meta( $u->ID, self::META, $m );
		delete_user_meta( $u->ID, self::CLICK_META );
		return array( 'items_removed' => true, 'items_retained' => true, 'messages' => array( __( 'Riwayat nilai komisi disimpan untuk pembukuan; data rekening dan kontak reseller dihapus.', 'undangan-digital-bali' ) ), 'done' => true );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'udb_komisi';
	}

	public static function install() {
		if ( get_option( 'udb_mitra_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			pesanan_id bigint(20) unsigned NOT NULL,
			mitra_id bigint(20) unsigned NOT NULL,
			pembeli_id bigint(20) unsigned NOT NULL,
			nilai int(10) unsigned NOT NULL DEFAULT 0,
			persen tinyint(3) unsigned NOT NULL DEFAULT 30,
			jumlah int(10) unsigned NOT NULL DEFAULT 0,
			status varchar(10) NOT NULL DEFAULT 'tertunda',
			dibuat datetime NOT NULL,
			dibayar datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY pesanan (pesanan_id),
			KEY mitra_status (mitra_id,status)
		) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'udb_mitra_db', self::DB_VERSION );
	}

	public static function rate() {
		return max( 0, min( 100, (int) UDB_Settings::get( 'persen_komisi', 30 ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Data mitra                                                          */
	/* ------------------------------------------------------------------ */

	public static function get( $user_id ) {
		$m = get_user_meta( (int) $user_id, self::META, true );
		return is_array( $m ) && ! empty( $m['kode'] ) ? $m : null;
	}

	public static function is_active( $user_id ) {
		$m = self::get( $user_id );
		return $m && 'aktif' === ( $m['status'] ?? 'aktif' );
	}

	public static function is_reseller( $user_id ) {
		$m = self::get( $user_id );
		return $m && 'aktif' === ( $m['status'] ?? 'aktif' ); // Semua mitra kini reseller.
	}

	public static function sanitize_code( $code ) {
		return substr( strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) ), 0, 16 );
	}

	/** User ID mitra aktif untuk sebuah kode, atau 0. */
	public static function find( $code ) {
		$code = self::sanitize_code( $code );
		if ( '' === $code ) {
			return 0;
		}
		$ids = get_users( array( 'meta_key' => self::CODE_META, 'meta_value' => $code, 'fields' => 'ID', 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$id  = $ids ? (int) $ids[0] : 0;
		return $id && self::is_active( $id ) ? $id : 0;
	}

	private static function new_code( $user ) {
		$base = self::sanitize_code( remove_accents( current( explode( ' ', $user->display_name ) ) ) );
		$base = substr( $base ? $base : 'MITRA', 0, 8 );
		do {
			$code = $base . strtoupper( wp_generate_password( 4, false ) );
		} while ( get_users( array( 'meta_key' => self::CODE_META, 'meta_value' => $code, 'fields' => 'ID', 'number' => 1 ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return self::sanitize_code( $code );
	}

	public static function link( $code ) {
		return add_query_arg( 'ref', $code, home_url( '/' ) );
	}

	/** Kode dari cookie kunjungan (untuk mengisi kolom kode referal saat daftar). */
	public static function cookie_code() {
		return isset( $_COOKIE[ self::COOKIE ] ) ? self::sanitize_code( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}

	/* ------------------------------------------------------------------ */
	/* Pelacakan rujukan                                                   */
	/* ------------------------------------------------------------------ */

	/** ?ref=KODE di URL mana pun: simpan kode mitra (bukan data pengunjung) di cookie 30 hari. */
	public static function capture() {
		if ( is_admin() || empty( $_GET['ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$code = self::sanitize_code( wp_unslash( $_GET['ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$id   = self::find( $code );
		if ( ! $id || ( is_user_logged_in() && get_current_user_id() === $id ) || self::cookie_code() === $code || headers_sent() ) {
			return;
		}
		setcookie( self::COOKIE, $code, array( 'expires' => time() + self::COOKIE_DAYS * DAY_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		$_COOKIE[ self::COOKIE ] = $code;
		update_user_meta( $id, self::CLICK_META, (int) get_user_meta( $id, self::CLICK_META, true ) + 1 );
	}

	/** Pengguna baru dicatat sebagai rujukan mitra (kode di formulir daftar diutamakan, lalu cookie). */
	public static function attach( $user_id ) {
		if ( UDB_Bayar::$creating_guest ) {
			return;
		}
		$code = isset( $_POST['ref'] ) ? self::sanitize_code( wp_unslash( $_POST['ref'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$id   = self::find( $code ? $code : self::cookie_code() );
		if ( $id && $id !== (int) $user_id ) {
			update_user_meta( $user_id, self::REF_META, $id );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Komisi                                                              */
	/* ------------------------------------------------------------------ */

	public static function commission( $order ) {
		if ( ! UDB_Paket::komisi( $order->paket ) ) {
			return; // Paket hemat (Bronze) dijual tanpa komisi mitra.
		}
		$buyer = (int) $order->user_id;
		$ref   = (int) get_user_meta( $buyer, self::REF_META, true );
		$mitra = ( $ref && $ref !== $buyer && self::is_active( $ref ) ) ? $ref : ( self::is_active( $buyer ) ? $buyer : 0 );
		$rate  = $mitra ? self::rate_for( $mitra ) : 0;
		if ( ! $mitra || ! $rate || (int) $order->jumlah <= 0 ) {
			return;
		}
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . self::table() . ' (pesanan_id, mitra_id, pembeli_id, nilai, persen, jumlah, status, dibuat) VALUES (%d, %d, %d, %d, %d, %d, %s, %s)', // phpcs:ignore WordPress.DB.PreparedSQL
				$order->id,
				$mitra,
				$buyer,
				$order->jumlah,
				$rate,
				(int) round( $order->jumlah * $rate / 100 ),
				'tertunda',
				current_time( 'mysql', true )
			)
		);
		$wpdb->update( UDB_Bayar::table(), array( 'mitra_id' => $mitra ), array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function rows( $mitra_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT k.*, p.kode, p.paket, p.jenis FROM ' . self::table() . ' k LEFT JOIN ' . UDB_Bayar::table() . ' p ON p.id = k.pesanan_id WHERE k.mitra_id = %d ORDER BY k.id DESC LIMIT 200', $mitra_id ) ); // phpcs:ignore WordPress.DB
	}

	public static function totals( $mitra_id ) {
		global $wpdb;
		$t = wp_list_pluck( $wpdb->get_results( $wpdb->prepare( 'SELECT status, SUM(jumlah) s FROM ' . self::table() . ' WHERE mitra_id = %d GROUP BY status', $mitra_id ) ), 's', 'status' ); // phpcs:ignore WordPress.DB
		return array( 'tertunda' => (int) ( $t['tertunda'] ?? 0 ), 'dibayar' => (int) ( $t['dibayar'] ?? 0 ) );
	}

	public static function referrals( $mitra_id ) {
		return (int) ( new WP_User_Query( array( 'meta_key' => self::REF_META, 'meta_value' => (int) $mitra_id, 'fields' => 'ID', 'count_total' => true, 'number' => 1 ) ) )->get_total(); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/** Nama pembeli disamarkan untuk mitra, mis. "Wa*** S***". */
	public static function mask( $user_id ) {
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			return '—';
		}
		$out = array();
		foreach ( array_slice( explode( ' ', trim( $u->display_name ) ), 0, 2 ) as $w ) {
			$out[] = mb_substr( $w, 0, 2 ) . '***';
		}
		return implode( ' ', $out );
	}

	/* ------------------------------------------------------------------ */
	/* Portal                                                              */
	/* ------------------------------------------------------------------ */

	public static function nav( $nav ) {
		if ( UDB_Bayar::is_guest() ) {
			return $nav;
		}
		$out = array();
		foreach ( $nav as $k => $v ) {
			if ( 'profil' === $k ) {
				$out['reseller'] = __( 'Reseller', 'undangan-digital-bali' );
			}
			$out[ $k ] = $v;
		}
		return $out;
	}

	private static function bank_from_post() {
		return array(
			'bank'  => isset( $_POST['bank'] ) ? sanitize_text_field( wp_unslash( $_POST['bank'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'nomor' => isset( $_POST['nomor'] ) ? preg_replace( '/[^0-9\-\s]/', '', sanitize_text_field( wp_unslash( $_POST['nomor'] ) ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'nama'  => isset( $_POST['nama'] ) ? sanitize_text_field( wp_unslash( $_POST['nama'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'wa'    => isset( $_POST['wa'] ) ? preg_replace( '/[^0-9+]/', '', sanitize_text_field( wp_unslash( $_POST['wa'] ) ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		);
	}

	public static function route( $arg, $is_post ) {
		if ( UDB_Bayar::is_guest() ) {
			UDB_Portal::redirect( 'daftar', array( 'redirect_to' => rawurlencode( UDB_Portal::url( 'reseller' ) ) ) );
		}
		$uid = get_current_user_id();
		if ( $is_post ) {
			if ( ! isset( $_POST['_udbnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), 'udb_mitra' ) ) {
				UDB_Portal::flash( 'error', __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
			} else {
				$op   = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
				$m    = self::get( $uid );
				$bank = self::bank_from_post();
				if ( 'berhenti' === $op && $m ) {
					$m['status']   = 'berhenti';
					$m['bank']     = '';
					$m['nomor']    = '';
					$m['nama']     = '';
					$m['wa']       = '';
					update_user_meta( $uid, self::META, $m );
					UDB_Portal::redirect( 'reseller', array( 'pesan' => 'mitra-berhenti' ) );
				} elseif ( in_array( $op, array( 'daftar', 'simpan' ), true ) ) {
					if ( ! $bank['bank'] || strlen( preg_replace( '/\D/', '', $bank['nomor'] ) ) < 6 || ! $bank['nama'] ) {
						UDB_Portal::flash( 'error', __( 'Lengkapi nama bank, nomor rekening, dan nama pemilik rekening untuk pembayaran komisi.', 'undangan-digital-bali' ) );
					} elseif ( 'daftar' === $op && empty( $_POST['pdp_consent_mitra'] ) ) {
						UDB_Portal::flash( 'error', __( 'Centang persetujuan ketentuan dan pemrosesan data mitra untuk melanjutkan.', 'undangan-digital-bali' ) );
					} else {
						if ( ! $m ) {
							$code = self::new_code( wp_get_current_user() );
							$m    = array( 'kode' => $code, 'tipe' => 'reseller', 'sejak' => current_time( 'mysql', true ) );
							update_user_meta( $uid, self::CODE_META, $code );
						}
						if ( 'daftar' === $op ) {
							$m['status'] = 'aktif';
							$m['pdp']    = array(
								'tujuan'  => 'program-mitra',
								'konteks' => 'daftar-mitra',
								'versi'   => isset( $_POST['pdp_notice_version'] ) ? sanitize_text_field( wp_unslash( $_POST['pdp_notice_version'] ) ) : self::PDP_VERSION,
								'waktu'   => current_time( 'mysql', true ),
							);
						}
						update_user_meta( $uid, self::META, array_merge( $m, $bank ) );
						UDB_Portal::redirect( 'reseller', array( 'pesan' => 'daftar' === $op ? 'mitra-aktif' : 'mitra-disimpan' ) );
					}
				}
			}
		}
		UDB_Portal::render_page( 'mitra', __( 'Program Reseller', 'undangan-digital-bali' ), array( 'mitra' => self::get( $uid ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Admin                                                               */
	/* ------------------------------------------------------------------ */

	public static function admin_menu() {
		add_submenu_page( 'edit.php?post_type=' . UDB_POST_TYPE, __( 'Reseller & Komisi', 'undangan-digital-bali' ), __( 'Reseller', 'undangan-digital-bali' ), 'manage_options', 'udb-mitra', array( __CLASS__, 'admin_page' ) );
	}

	/** Nama paket tanpa komisi, mis. "Bronze" ('' bila semua paket berkomisi). */
	public static function excluded() {
		$out = array();
		foreach ( UDB_Paket::all() as $k => $p ) {
			if ( (int) $p['harga'] > 0 && ! UDB_Paket::komisi( $k ) ) {
				$out[] = $p['nama'];
			}
		}
		return implode( ', ', $out );
	}

	/** Komisi untuk satu mitra: persen khusus bila diatur admin, selain itu persen umum. */
	public static function rate_for( $user_id ) {
		$m = self::get( $user_id );
		if ( $m && isset( $m['persen'] ) && '' !== $m['persen'] ) {
			return max( 0, min( 100, (int) $m['persen'] ) );
		}
		return self::rate();
	}

	public static function status_labels() {
		return array(
			'aktif'    => __( 'Aktif', 'undangan-digital-bali' ),
			'nonaktif' => __( 'Dinonaktifkan admin', 'undangan-digital-bali' ),
			'berhenti' => __( 'Berhenti', 'undangan-digital-bali' ),
		);
	}

	/** Catatan perubahan oleh admin (20 terakhir), untuk akuntabilitas pengolahan data mitra. */
	private static function log( &$m, $what ) {
		$log   = isset( $m['log'] ) && is_array( $m['log'] ) ? $m['log'] : array();
		$log[] = array( 'waktu' => current_time( 'mysql', true ), 'admin' => get_current_user_id(), 'aksi' => $what );
		$m['log'] = array_slice( $log, -20 );
	}

	private static function admin_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-mitra' ) );
	}

	public static function admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'undangan-digital-bali' ), 403 );
		}
		$uid = isset( $_POST['user'] ) ? absint( $_POST['user'] ) : 0;
		check_admin_referer( 'udb_mitra_admin_' . $uid );
		$op   = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$back = isset( $_POST['back'] ) && 'edit' === $_POST['back'] ? array( 'user' => $uid ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$m    = self::get( $uid );
		$msg  = 'ok';
		global $wpdb;

		if ( 'tambah' === $op ) {
			$who  = isset( $_POST['akun'] ) ? sanitize_text_field( wp_unslash( $_POST['akun'] ) ) : '';
			$user = is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who );
			if ( ! $user ) {
				$msg = 'tak-ada';
			} elseif ( empty( $_POST['setuju'] ) ) {
				$msg = 'perlu-setuju';
			} elseif ( self::get( $user->ID ) && 'aktif' === ( self::get( $user->ID )['status'] ?? 'aktif' ) ) {
				$msg = 'sudah';
			} else {
				$m    = self::get( $user->ID );
				$code = $m ? $m['kode'] : self::new_code( $user );
				$m    = array_merge(
					$m ? $m : array( 'kode' => $code, 'tipe' => 'reseller', 'sejak' => current_time( 'mysql', true ) ),
					array(
						'status' => 'aktif',
						'pdp'    => array( 'tujuan' => 'program-mitra', 'konteks' => 'didaftarkan-admin', 'versi' => self::PDP_VERSION, 'waktu' => current_time( 'mysql', true ), 'admin' => get_current_user_id() ),
					)
				);
				update_user_meta( $user->ID, self::CODE_META, $code );
				self::log( $m, 'didaftarkan sebagai reseller' );
				update_user_meta( $user->ID, self::META, $m );
				self::notify_added( $user, $code );
				wp_safe_redirect( self::admin_url( array( 'user' => $user->ID, 'msg' => 'ditambah' ) ) );
				exit;
			}
			wp_safe_redirect( self::admin_url( array( 'msg' => $msg ) ) );
			exit;
		}

		if ( ! $m && 'bayar' !== $op ) {
			wp_safe_redirect( self::admin_url( array( 'msg' => 'tak-ada' ) ) );
			exit;
		}

		if ( 'nonaktif' === $op || 'aktifkan' === $op ) {
			$m['status'] = 'nonaktif' === $op ? 'nonaktif' : 'aktif';
			self::log( $m, 'nonaktif' === $op ? 'dinonaktifkan' : 'diaktifkan' );
			update_user_meta( $uid, self::META, $m );
		} elseif ( 'bayar' === $op ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . " SET status = 'dibayar', dibayar = %s WHERE mitra_id = %d AND status = 'tertunda'", current_time( 'mysql', true ), $uid ) ); // phpcs:ignore WordPress.DB
			if ( $m ) {
				self::log( $m, 'semua komisi tertunda ditandai dibayar' );
				update_user_meta( $uid, self::META, $m );
			}
		} elseif ( 'simpan' === $op ) {
			$user = get_userdata( $uid );
			$name = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
			$mail = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
			$code = isset( $_POST['kode'] ) ? self::sanitize_code( wp_unslash( $_POST['kode'] ) ) : $m['kode']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( strlen( $code ) < 4 ) {
				$msg = 'kode-pendek';
			} elseif ( $code !== $m['kode'] && get_users( array( 'meta_key' => self::CODE_META, 'meta_value' => $code, 'fields' => 'ID', 'number' => 1, 'exclude' => array( $uid ) ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
				$msg = 'kode-dipakai';
			} elseif ( $mail && $user && $mail !== $user->user_email && email_exists( $mail ) ) {
				$msg = 'email-dipakai';
			} else {
				$upd = array( 'ID' => $uid );
				if ( $name ) {
					$upd['display_name'] = $name;
				}
				if ( $mail && is_email( $mail ) ) {
					$upd['user_email'] = $mail;
				}
				if ( count( $upd ) > 1 ) {
					wp_update_user( $upd );
				}
				$status  = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : $m['status'];
				$persen  = isset( $_POST['persen'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['persen'] ) ) ) : '';
				$changes = array();
				if ( $code !== $m['kode'] ) {
					$changes[] = 'kode ' . $m['kode'] . ' → ' . $code;
					update_user_meta( $uid, self::CODE_META, $code );
					$m['kode'] = $code;
				}
				if ( isset( self::status_labels()[ $status ] ) && $status !== ( $m['status'] ?? 'aktif' ) ) {
					$changes[] = 'status → ' . $status;
					$m['status'] = $status;
				}
				$m          = array_merge( $m, self::bank_from_post() );
				if ( 'berhenti' === $m['status'] ) {
					foreach ( array( 'bank', 'nomor', 'nama', 'wa' ) as $bk ) {
						$m[ $bk ] = ''; // Berhenti = data rekening tidak disimpan lagi (minimisasi, Pasal 16).
					}
				}
				$m['persen'] = '' === $persen ? '' : max( 0, min( 100, (int) $persen ) );
				$m['catatan'] = isset( $_POST['catatan'] ) ? sanitize_textarea_field( wp_unslash( $_POST['catatan'] ) ) : '';
				self::log( $m, $changes ? 'akun diubah (' . implode( ', ', $changes ) . ')' : 'akun diubah' );
				update_user_meta( $uid, self::META, $m );
				$msg = 'disimpan';
			}
			$back = array( 'user' => $uid );
		} elseif ( 'komisi' === $op ) {
			$kid = isset( $_POST['komisi'] ) ? absint( $_POST['komisi'] ) : 0;
			$to  = isset( $_POST['ke'] ) ? sanitize_key( wp_unslash( $_POST['ke'] ) ) : '';
			if ( $kid && in_array( $to, array( 'tertunda', 'dibayar', 'batal' ), true ) ) {
				$wpdb->update( self::table(), array( 'status' => $to, 'dibayar' => 'dibayar' === $to ? current_time( 'mysql', true ) : null ), array( 'id' => $kid, 'mitra_id' => $uid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::log( $m, 'komisi #' . $kid . ' → ' . $to );
				update_user_meta( $uid, self::META, $m );
			}
			$back = array( 'user' => $uid );
		} elseif ( 'hapus' === $op ) {
			// Hentikan keanggotaan & hapus data rekening; akun WordPress dan riwayat komisi tetap ada.
			$m['status'] = 'berhenti';
			foreach ( array( 'bank', 'nomor', 'nama', 'wa' ) as $k ) {
				$m[ $k ] = '';
			}
			self::log( $m, 'keanggotaan dihentikan admin, data rekening dihapus' );
			update_user_meta( $uid, self::META, $m );
			$back = array();
			$msg  = 'dihapus';
		}
		wp_safe_redirect( self::admin_url( array_merge( $back, array( 'msg' => $msg ) ) ) );
		exit;
	}

	private static function notice() {
		$msg = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$map = array(
			'ok'            => array( 'success', __( 'Disimpan.', 'undangan-digital-bali' ) ),
			'disimpan'      => array( 'success', __( 'Akun reseller disimpan.', 'undangan-digital-bali' ) ),
			'ditambah'      => array( 'success', __( 'Pengguna kini reseller aktif. Lengkapi rekening pembayaran komisinya di bawah.', 'undangan-digital-bali' ) ),
			'dihapus'       => array( 'success', __( 'Keanggotaan reseller dihentikan dan data rekening dihapus. Riwayat komisi tetap tersimpan.', 'undangan-digital-bali' ) ),
			'tak-ada'       => array( 'error', __( 'Pengguna tidak ditemukan. Masukkan email atau nama pengguna akun yang sudah terdaftar.', 'undangan-digital-bali' ) ),
			'sudah'         => array( 'warning', __( 'Pengguna itu sudah menjadi reseller aktif.', 'undangan-digital-bali' ) ),
			'perlu-setuju'  => array( 'error', __( 'Centang konfirmasi bahwa pengguna sudah menyetujui ketentuan program reseller.', 'undangan-digital-bali' ) ),
			'kode-pendek'   => array( 'error', __( 'Kode reseller minimal 4 huruf/angka.', 'undangan-digital-bali' ) ),
			'kode-dipakai'  => array( 'error', __( 'Kode itu sudah dipakai reseller lain.', 'undangan-digital-bali' ) ),
			'email-dipakai' => array( 'error', __( 'Email itu sudah dipakai akun lain.', 'undangan-digital-bali' ) ),
		);
		if ( isset( $map[ $msg ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $msg ][0] ), esc_html( $map[ $msg ][1] ) );
		}
	}

	private static function form_open( $uid, $back = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'udb_mitra_admin_' . $uid );
		echo '<input type="hidden" name="action" value="udb_mitra"><input type="hidden" name="user" value="' . (int) $uid . '">';
		if ( $back ) {
			echo '<input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
		}
	}

	public static function admin_page() {
		$edit = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $edit && self::get( $edit ) ) {
			self::admin_edit( $edit );
			return;
		}
		$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$filter = isset( $_GET['st'] ) ? sanitize_key( wp_unslash( $_GET['st'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$args   = array( 'meta_key' => self::CODE_META, 'number' => 500 ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $q ) {
			$args['search']         = '*' . $q . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}
		$users  = get_users( $args );
		$labels = self::status_labels();
		?>
		<div class="wrap udb-adm">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Reseller & Komisi', 'undangan-digital-bali' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-dasbor&tab=reseller' ) ); ?>"><?php esc_html_e( 'Lihat dasbor reseller', 'undangan-digital-bali' ); ?></a>
			<hr class="wp-header-end">
			<?php self::notice(); ?>
			<p><?php echo esc_html( sprintf( __( 'Komisi umum %d%% dari setiap pembayaran lunas: dari pengguna yang mendaftar lewat tautan reseller, dan dari pesanan yang dibayar reseller sendiri untuk kliennya. Persen khusus per reseller bisa diatur di halaman Kelola.', 'undangan-digital-bali' ), self::rate() ) ); ?></p>

			<details class="udb-adm__add" <?php echo ! $users ? 'open' : ''; ?>>
				<summary class="button button-primary"><?php esc_html_e( '+ Tambah reseller', 'undangan-digital-bali' ); ?></summary>
				<div class="udb-adm__card">
					<?php self::form_open( 0 ); ?>
						<input type="hidden" name="op" value="tambah">
						<p><label><strong><?php esc_html_e( 'Email atau nama pengguna akun', 'undangan-digital-bali' ); ?></strong><br><input type="text" name="akun" class="regular-text" required placeholder="nama@email.com"></label></p>
						<p><label><input type="checkbox" name="setuju" value="1" required> <?php esc_html_e( 'Pengguna ini sudah menyetujui ketentuan program reseller dan pemrosesan data mitranya (nama, kontak, rekening) untuk pembayaran komisi.', 'undangan-digital-bali' ); ?></label></p>
						<p class="description"><?php esc_html_e( 'Kode reseller dibuat otomatis dan bisa diubah setelahnya. Akun harus sudah terdaftar di situs.', 'undangan-digital-bali' ); ?></p>
						<p><button class="button button-primary"><?php esc_html_e( 'Jadikan reseller', 'undangan-digital-bali' ); ?></button></p>
					</form>
				</div>
			</details>

			<form method="get" class="udb-adm__filter">
				<input type="hidden" name="post_type" value="<?php echo esc_attr( UDB_POST_TYPE ); ?>"><input type="hidden" name="page" value="udb-mitra">
				<input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Cari nama atau email…', 'undangan-digital-bali' ); ?>">
				<select name="st"><option value=""><?php esc_html_e( 'Semua status', 'undangan-digital-bali' ); ?></option>
					<?php foreach ( $labels as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $filter, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
				</select>
				<button class="button"><?php esc_html_e( 'Saring', 'undangan-digital-bali' ); ?></button>
			</form>

			<table class="widefat striped udb-adm__table">
				<thead><tr>
					<th><?php esc_html_e( 'Reseller', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Kode', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Klik · Pendaftar', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Komisi tertunda', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Sudah dibayar', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Rekening', 'undangan-digital-bali' ); ?></th>
					<th><?php esc_html_e( 'Aksi', 'undangan-digital-bali' ); ?></th>
				</tr></thead>
				<tbody>
				<?php $shown = 0; ?>
				<?php foreach ( $users as $u ) : ?>
					<?php
					$m = self::get( $u->ID );
					if ( ! $m || ( $filter && ( $m['status'] ?? 'aktif' ) !== $filter ) ) {
						continue;
					}
					++$shown;
					$t  = self::totals( $u->ID );
					$st = $m['status'] ?? 'aktif';
					?>
					<tr>
						<td><a href="<?php echo esc_url( self::admin_url( array( 'user' => $u->ID ) ) ); ?>"><strong><?php echo esc_html( $u->display_name ); ?></strong></a><br><small><?php echo esc_html( $u->user_email ); ?></small></td>
						<td><code><?php echo esc_html( $m['kode'] ); ?></code><?php echo isset( $m['persen'] ) && '' !== $m['persen'] ? '<br><small>' . esc_html( sprintf( __( 'Komisi khusus %d%%', 'undangan-digital-bali' ), $m['persen'] ) ) . '</small>' : ''; ?></td>
						<td><span class="udb-pill udb-pill--<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $labels[ $st ] ?? $st ); ?></span></td>
						<td><?php echo (int) get_user_meta( $u->ID, self::CLICK_META, true ); ?> · <?php echo (int) self::referrals( $u->ID ); ?></td>
						<td><strong><?php echo esc_html( UDB_Paket::rupiah( $t['tertunda'] ) ); ?></strong></td>
						<td><?php echo esc_html( UDB_Paket::rupiah( $t['dibayar'] ) ); ?></td>
						<td><?php echo esc_html( trim( ( $m['bank'] ?? '' ) . ' ' . ( $m['nomor'] ?? '' ) ) ); ?><br><small><?php echo esc_html( ( $m['nama'] ?? '' ) . ( ! empty( $m['wa'] ) ? ' · WA ' . $m['wa'] : '' ) ); ?></small></td>
						<td class="udb-adm__actions">
							<a class="button button-small" href="<?php echo esc_url( self::admin_url( array( 'user' => $u->ID ) ) ); ?>"><?php esc_html_e( 'Kelola', 'undangan-digital-bali' ); ?></a>
							<?php self::form_open( $u->ID ); ?>
								<?php if ( $t['tertunda'] ) : ?>
									<button class="button button-small button-primary" name="op" value="bayar" onclick="return confirm('<?php echo esc_js( sprintf( __( 'Tandai komisi %s sudah ditransfer ke reseller ini?', 'undangan-digital-bali' ), UDB_Paket::rupiah( $t['tertunda'] ) ) ); ?>')"><?php esc_html_e( 'Tandai dibayar', 'undangan-digital-bali' ); ?></button>
								<?php endif; ?>
								<?php if ( 'aktif' === $st ) : ?>
									<button class="button button-small" name="op" value="nonaktif"><?php esc_html_e( 'Nonaktifkan', 'undangan-digital-bali' ); ?></button>
								<?php else : ?>
									<button class="button button-small" name="op" value="aktifkan"><?php esc_html_e( 'Aktifkan', 'undangan-digital-bali' ); ?></button>
								<?php endif; ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $shown ) : ?>
					<tr><td colspan="8"><?php echo esc_html( $q || $filter ? __( 'Tidak ada reseller yang cocok.', 'undangan-digital-bali' ) : __( 'Belum ada reseller. Tambahkan dari tombol di atas, atau pengguna bisa bergabung sendiri dari menu Reseller di portal.', 'undangan-digital-bali' ) ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private static function admin_edit( $uid ) {
		$u      = get_userdata( $uid );
		$m      = self::get( $uid );
		$t      = self::totals( $uid );
		$rows   = self::rows( $uid );
		$labels = self::status_labels();
		$kl     = array( 'tertunda' => __( 'Tertunda', 'undangan-digital-bali' ), 'dibayar' => __( 'Dibayar', 'undangan-digital-bali' ), 'batal' => __( 'Dibatalkan', 'undangan-digital-bali' ) );
		$refs   = get_users( array( 'meta_key' => self::REF_META, 'meta_value' => $uid, 'number' => 50, 'orderby' => 'registered', 'order' => 'DESC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		?>
		<div class="wrap udb-adm">
			<p><a href="<?php echo esc_url( self::admin_url() ); ?>">← <?php esc_html_e( 'Semua reseller', 'undangan-digital-bali' ); ?></a></p>
			<h1 class="wp-heading-inline"><?php echo esc_html( sprintf( __( 'Kelola reseller: %s', 'undangan-digital-bali' ), $u->display_name ) ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( get_edit_user_link( $uid ) ); ?>"><?php esc_html_e( 'Profil WordPress', 'undangan-digital-bali' ); ?></a>
			<hr class="wp-header-end">
			<?php self::notice(); ?>

			<div class="udb-kpis">
				<div><span><?php esc_html_e( 'Komisi tertunda', 'undangan-digital-bali' ); ?></span><b><?php echo esc_html( UDB_Paket::rupiah( $t['tertunda'] ) ); ?></b></div>
				<div><span><?php esc_html_e( 'Sudah dibayar', 'undangan-digital-bali' ); ?></span><b><?php echo esc_html( UDB_Paket::rupiah( $t['dibayar'] ) ); ?></b></div>
				<div><span><?php esc_html_e( 'Klik tautan', 'undangan-digital-bali' ); ?></span><b><?php echo (int) get_user_meta( $uid, self::CLICK_META, true ); ?></b></div>
				<div><span><?php esc_html_e( 'Pendaftar', 'undangan-digital-bali' ); ?></span><b><?php echo (int) self::referrals( $uid ); ?></b></div>
				<div><span><?php esc_html_e( 'Persen komisi', 'undangan-digital-bali' ); ?></span><b><?php echo (int) self::rate_for( $uid ); ?>%</b></div>
			</div>

			<div class="udb-adm__grid">
				<div class="udb-adm__card">
					<h2><?php esc_html_e( 'Akun & rekening', 'undangan-digital-bali' ); ?></h2>
					<?php self::form_open( $uid, 'edit' ); ?>
						<input type="hidden" name="op" value="simpan">
						<table class="form-table" role="presentation">
							<tr><th><label for="udb-dn"><?php esc_html_e( 'Nama tampilan', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-dn" name="display_name" class="regular-text" value="<?php echo esc_attr( $u->display_name ); ?>"></td></tr>
							<tr><th><label for="udb-em"><?php esc_html_e( 'Email', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-em" type="email" name="user_email" class="regular-text" value="<?php echo esc_attr( $u->user_email ); ?>"></td></tr>
							<tr><th><label for="udb-kd"><?php esc_html_e( 'Kode reseller', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-kd" name="kode" class="regular-text code" maxlength="16" value="<?php echo esc_attr( $m['kode'] ); ?>" style="text-transform:uppercase"><p class="description"><?php echo esc_html( sprintf( __( 'Tautan: %s — mengganti kode membuat tautan lama tidak berlaku.', 'undangan-digital-bali' ), self::link( $m['kode'] ) ) ); ?></p></td></tr>
							<tr><th><label for="udb-st"><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></label></th><td><select id="udb-st" name="status"><?php foreach ( $labels as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['status'] ?? 'aktif', $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></td></tr>
							<tr><th><label for="udb-ps"><?php esc_html_e( 'Komisi khusus (%)', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-ps" type="number" min="0" max="100" name="persen" class="small-text" value="<?php echo esc_attr( $m['persen'] ?? '' ); ?>" placeholder="<?php echo (int) self::rate(); ?>"> <span class="description"><?php esc_html_e( 'Kosongkan untuk memakai persen umum. Berlaku untuk pembayaran berikutnya.', 'undangan-digital-bali' ); ?></span></td></tr>
							<tr><th><label for="udb-bk"><?php esc_html_e( 'Bank', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-bk" name="bank" class="regular-text" value="<?php echo esc_attr( $m['bank'] ?? '' ); ?>"></td></tr>
							<tr><th><label for="udb-no"><?php esc_html_e( 'Nomor rekening', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-no" name="nomor" class="regular-text" value="<?php echo esc_attr( $m['nomor'] ?? '' ); ?>"></td></tr>
							<tr><th><label for="udb-nm"><?php esc_html_e( 'Atas nama', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-nm" name="nama" class="regular-text" value="<?php echo esc_attr( $m['nama'] ?? '' ); ?>"></td></tr>
							<tr><th><label for="udb-wa"><?php esc_html_e( 'WhatsApp', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-wa" name="wa" class="regular-text" value="<?php echo esc_attr( $m['wa'] ?? '' ); ?>"></td></tr>
							<tr><th><label for="udb-ct"><?php esc_html_e( 'Catatan admin', 'undangan-digital-bali' ); ?></label></th><td><textarea id="udb-ct" name="catatan" rows="3" class="large-text"><?php echo esc_textarea( $m['catatan'] ?? '' ); ?></textarea><p class="description"><?php esc_html_e( 'Hanya terlihat oleh administrator.', 'undangan-digital-bali' ); ?></p></td></tr>
						</table>
						<p><button class="button button-primary"><?php esc_html_e( 'Simpan akun', 'undangan-digital-bali' ); ?></button></p>
					</form>
				</div>

				<div>
					<div class="udb-adm__card">
						<h2><?php esc_html_e( 'Pendaftar lewat reseller ini', 'undangan-digital-bali' ); ?></h2>
						<?php if ( ! $refs ) : ?>
							<p class="description"><?php esc_html_e( 'Belum ada pendaftar.', 'undangan-digital-bali' ); ?></p>
						<?php else : ?>
							<ul class="udb-adm__list">
								<?php foreach ( $refs as $r ) : ?>
									<li><a href="<?php echo esc_url( get_edit_user_link( $r->ID ) ); ?>"><?php echo esc_html( $r->display_name ); ?></a> <small><?php echo esc_html( mysql2date( 'j M Y', $r->user_registered ) ); ?></small></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
					<div class="udb-adm__card">
						<h2><?php esc_html_e( 'Riwayat perubahan', 'undangan-digital-bali' ); ?></h2>
						<?php $log = array_reverse( isset( $m['log'] ) && is_array( $m['log'] ) ? $m['log'] : array() ); ?>
						<?php if ( ! $log ) : ?>
							<p class="description"><?php esc_html_e( 'Belum ada perubahan oleh admin.', 'undangan-digital-bali' ); ?></p>
						<?php else : ?>
							<ul class="udb-adm__list">
								<?php foreach ( $log as $l ) : ?>
									<?php $a = get_userdata( (int) $l['admin'] ); ?>
									<li><?php echo esc_html( $l['aksi'] ); ?> <small><?php echo esc_html( get_date_from_gmt( $l['waktu'], 'j M Y H:i' ) . ' · ' . ( $a ? $a->display_name : '—' ) ); ?></small></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
					<div class="udb-adm__card udb-adm__danger">
						<h2><?php esc_html_e( 'Hentikan keanggotaan', 'undangan-digital-bali' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Tautan reseller tidak berlaku lagi dan data rekening dihapus. Akun pengguna dan riwayat komisi tetap ada.', 'undangan-digital-bali' ); ?></p>
						<?php self::form_open( $uid ); ?>
							<button class="button button-link-delete" name="op" value="hapus" onclick="return confirm('<?php echo esc_js( __( 'Hentikan keanggotaan reseller ini dan hapus data rekeningnya? Tidak bisa dibatalkan (pengguna bisa mendaftar lagi).', 'undangan-digital-bali' ) ); ?>')"><?php esc_html_e( 'Hentikan & hapus data rekening', 'undangan-digital-bali' ); ?></button>
						</form>
					</div>
				</div>
			</div>

			<div class="udb-adm__card">
				<h2><?php esc_html_e( 'Komisi', 'undangan-digital-bali' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Pesanan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pembeli', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Nilai', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Komisi', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Ubah', 'undangan-digital-bali' ); ?></th></tr></thead>
					<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'Belum ada komisi.', 'undangan-digital-bali' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $r ) : ?>
						<?php $b = get_userdata( $r->pembeli_id ); ?>
						<tr>
							<td><strong><?php echo esc_html( $r->kode ? $r->kode : '#' . $r->pesanan_id ); ?></strong><br><small><?php echo esc_html( get_date_from_gmt( $r->dibuat, 'j M Y' ) ); ?></small></td>
							<td><?php echo esc_html( $b ? $b->display_name : '—' ); ?></td>
							<td><?php echo esc_html( UDB_Paket::rupiah( $r->nilai ) ); ?></td>
							<td><strong><?php echo esc_html( UDB_Paket::rupiah( $r->jumlah ) ); ?></strong> <small>(<?php echo (int) $r->persen; ?>%)</small></td>
							<td><span class="udb-pill udb-pill--<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( $kl[ $r->status ] ?? $r->status ); ?></span><?php echo $r->dibayar ? '<br><small>' . esc_html( get_date_from_gmt( $r->dibayar, 'j M Y' ) ) . '</small>' : ''; ?></td>
							<td>
								<?php self::form_open( $uid, 'edit' ); ?>
									<input type="hidden" name="op" value="komisi"><input type="hidden" name="komisi" value="<?php echo (int) $r->id; ?>">
									<?php foreach ( $kl as $k => $l ) : ?>
										<?php if ( $k !== $r->status ) : ?>
											<button class="button button-small" name="ke" value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></button>
										<?php endif; ?>
									<?php endforeach; ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}

UDB_Mitra::init();
