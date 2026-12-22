<?php
/**
 * Front-end portal: sign-in, dashboard, type chooser, editor with live
 * preview, publishing and profile. Lives at /akun/ (configurable).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Portal {

	const PDP_NOTICE_VERSION = '2026-11-09';

	/** Flash message shown on the next page. */
	private static $notice = array();

	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'dispatch' ), 1 );
		add_filter( 'lostpassword_url', array( __CLASS__, 'lostpassword_url' ), 20 );
		add_filter( 'register_url', array( __CLASS__, 'register_url' ), 20 );
	}

	public static function slug() {
		$slug = sanitize_title( UDB_Settings::get( 'portal_slug', 'akun' ) );
		return $slug ? $slug : 'akun';
	}

	public static function rewrite() {
		$slug = preg_quote( self::slug(), '#' );
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?udb_portal=1&udb_route=', 'top' );
		add_rewrite_rule( '^' . $slug . '/(.+?)/?$', 'index.php?udb_portal=1&udb_route=$matches[1]', 'top' );
	}

	public static function query_vars( $vars ) {
		$vars[] = 'udb_portal';
		$vars[] = 'udb_route';
		return $vars;
	}

	/** Build a portal URL. Works with pretty and plain permalinks. */
	public static function url( $route = '', $args = array() ) {
		$route = trim( (string) $route, '/' );
		if ( get_option( 'permalink_structure' ) ) {
			$url = home_url( '/' . self::slug() . '/' . ( $route ? $route . '/' : '' ) );
		} else {
			$url = add_query_arg(
				array(
					'udb_portal' => 1,
					'udb_route'  => $route,
				),
				home_url( '/' )
			);
		}
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	public static function lostpassword_url( $url ) {
		return self::url( 'lupa-sandi' );
	}

	public static function register_url( $url ) {
		return self::url( 'daftar' );
	}

	public static function redirect( $route, $args = array() ) {
		wp_safe_redirect( self::url( $route, $args ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Dispatcher                                                          */
	/* ------------------------------------------------------------------ */

	public static function dispatch() {
		if ( ! get_query_var( 'udb_portal' ) ) {
			return;
		}
		nocache_headers();
		// Plugin cache (LiteSpeed, WP Rocket, dll.) tidak membaca header standar: halaman portal yang
		// tersimpan di cache membawa nonce lama sehingga Simpan/Publikasikan gagal "Sesi kedaluwarsa".
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) {
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}
		do_action( 'litespeed_control_set_nocache', 'portal undangan' );
		add_filter( 'show_admin_bar', '__return_false' );

		$route = trim( (string) get_query_var( 'udb_route' ), '/' );
		$parts = '' === $route ? array( '' ) : explode( '/', $route );
		$page  = $parts[0];
		$arg   = isset( $parts[1] ) ? $parts[1] : '';
		$is_post = 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		switch ( $page ) {
			case 'masuk':
			case 'daftar':
			case 'lupa-sandi':
			case 'reset-sandi':
				if ( is_user_logged_in() && 'reset-sandi' !== $page && ! UDB_Bayar::is_guest() ) {
					self::redirect( '' );
				}
				$errors = $is_post ? UDB_Auth::handle( $page ) : array();
				self::render_auth( $page, $errors );
				break;

			case 'keluar':
				UDB_Auth::logout();
				break;

			case 'oauth':
				$provider = sanitize_key( $arg );
				if ( isset( $parts[2] ) && 'callback' === $parts[2] ) {
					UDB_OAuth::callback( $provider );
				} else {
					UDB_OAuth::start( $provider );
				}
				break;

			case 'contoh':
				$type = UDB_Types::exists( $arg ) ? $arg : UDB_Types::DEFAULT;
				$t    = UDB_Types::get( $type );
				$demo = UDB_Schema::defaults( $type );
				// phpcs:disable WordPress.Security.NonceVerification -- public, read-only demo options.
				$gaya  = isset( $_GET['gaya'] ) ? sanitize_key( wp_unslash( $_GET['gaya'] ) ) : '';
				$warna = isset( $_GET['warna'] ) ? sanitize_key( wp_unslash( $_GET['warna'] ) ) : '';
				// phpcs:enable
				$styles = UDB_Schema::sections( $type )['design']['fields']['style']['options'];
				if ( isset( $styles[ $gaya ] ) ) {
					$demo['design']['style'] = $gaya;
				}
				if ( isset( UDB_Types::palettes()[ $warna ] ) ) {
					$demo['design']['theme'] = $warna;
				}
				UDB_Frontend::render(
					UDB_Schema::payload_from_data( $demo, $type, sprintf( 'Contoh Undangan %s', $t['label'] ) ),
					array(
						'url'     => self::url( 'contoh/' . $type ),
						'noindex' => 1,
					)
				);
				break;

			case '':
				self::require_login();
				self::render_page( 'dashboard', __( 'Undangan Saya', 'undangan-digital-bali' ) );
				break;

			case 'baru':
				if ( ! is_user_logged_in() ) {
					// Pratinjau tanpa daftar: akun tamu dibuat saat undangan pertama disimpan.
					if ( $is_post ) {
						if ( ! isset( $_POST['_udbnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), 'udb_create' ) ) {
							self::flash( 'error', __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
						} else {
							$guest = UDB_Bayar::create_guest();
							if ( is_wp_error( $guest ) ) {
								self::flash( 'error', $guest->get_error_message() );
							} else {
								self::handle_create( true );
							}
						}
					}
					self::render_page( 'new', __( 'Buat Undangan', 'undangan-digital-bali' ) );
					break;
				}
				if ( $is_post ) {
					self::handle_create();
				} elseif ( ! UDB_Bayar::can_create( get_current_user_id() ) ) {
					if ( UDB_Bayar::paid_units( get_current_user_id() ) > 0 ) {
						self::redirect( 'bayar', array( 'pesan' => 'tambah-undangan' ) );
					}
					self::flash( 'info', self::quota_message() );
				}
				self::render_page( 'new', __( 'Buat Undangan', 'undangan-digital-bali' ) );
				break;

			case 'edit':
				self::require_login();
				$post = self::owned_post( $arg );
				if ( $is_post ) {
					self::handle_save( $post );
				}
				self::render_page( 'editor', __( 'Edit Undangan', 'undangan-digital-bali' ), array( 'post' => $post ), true );
				break;

			case 'pratinjau':
				self::require_login();
				self::handle_preview( self::owned_post( $arg ) );
				break;

			case 'hapus':
				self::require_login();
				self::handle_delete( self::owned_post( $arg, 'delete_post' ) );
				break;

			case 'profil':
				self::require_login();
				if ( UDB_Bayar::is_guest() ) {
					self::redirect( 'daftar', array( 'redirect_to' => rawurlencode( self::url( '' ) ) ) );
				}
				$errors = $is_post ? UDB_Auth::handle_profile() : array();
				self::render_page( 'profile', __( 'Profil', 'undangan-digital-bali' ), array( 'errors' => $errors ) );
				break;

			default:
				if ( has_action( 'udb_portal_route_' . $page ) ) {
					self::require_login();
					/** Rute portal tambahan: /akun/{page}/{arg}/ */
					do_action( 'udb_portal_route_' . $page, $arg, $is_post );
					break;
				}
				status_header( 404 );
				self::render_page( '404', __( 'Halaman tidak ditemukan', 'undangan-digital-bali' ) );
		}
		exit;
	}

	public static function require_login() {
		if ( ! is_user_logged_in() ) {
			$route = trim( (string) get_query_var( 'udb_route' ), '/' );
			$current = self::url( $route );
			$first   = strtok( $route, '/' );
			if ( in_array( $first, array( 'bayar', 'mitra', 'reseller' ), true ) && UDB_Auth::registration_open() ) {
				// Pesan paket / gabung mitra dari situs: daftar dulu, lalu kembali ke halaman ini.
				$q = isset( $_GET['paket'] ) ? array( 'paket' => sanitize_key( wp_unslash( $_GET['paket'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				self::redirect( 'daftar', array( 'redirect_to' => rawurlencode( add_query_arg( $q, $current ) ) ) );
			}
			self::redirect( 'masuk', array( 'redirect_to' => rawurlencode( $current ) ) );
		}
	}

	/** Load an invitation the current user may edit, or stop with 404. */
	public static function owned_post( $id, $cap = 'edit_post' ) {
		$post = get_post( absint( $id ) );
		if ( ! $post || UDB_POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( $cap, $post->ID ) ) {
			status_header( 404 );
			self::render_page( '404', __( 'Undangan tidak ditemukan', 'undangan-digital-bali' ) );
			exit;
		}
		return $post;
	}

	/* ------------------------------------------------------------------ */
	/* Actions                                                             */
	/* ------------------------------------------------------------------ */

	/** Pesan saat kuota undangan akun sudah terpakai. */
	public static function quota_message() {
		/* translators: %d: add-on percentage */
		return sprintf( __( 'Satu paket berlaku untuk satu undangan. Akun ini sudah memakai kuota undangannya: pilih paket untuk undangan yang ada, lalu undangan berikutnya bisa ditambahkan sebagai add-on dengan diskon %d%% dari harga paket.', 'undangan-digital-bali' ), UDB_Bayar::addon_rate() );
	}

	private static function handle_create( $nonce_ok = false ) {
		if ( ! $nonce_ok && ( ! isset( $_POST['_udbnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), 'udb_create' ) ) ) {
			self::flash( 'error', __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
			return;
		}
		if ( ! current_user_can( 'edit_udb_undangans' ) ) {
			self::flash( 'error', __( 'Akun Anda tidak dapat membuat undangan.', 'undangan-digital-bali' ) );
			return;
		}
		$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		if ( ! UDB_Types::exists( $type ) ) {
			self::flash( 'error', __( 'Pilih tipe undangan terlebih dahulu.', 'undangan-digital-bali' ) );
			return;
		}
		// Undangan anak: data & foto anak tampil publik, wajib persetujuan orang tua/wali (UU PDP Pasal 25).
		if ( UDB_Types::is_minor( $type ) && empty( $_POST['pdp_consent_anak'] ) ) {
			self::flash( 'error', __( 'Undangan ini memuat data anak. Centang pernyataan orang tua/wali untuk melanjutkan.', 'undangan-digital-bali' ) );
			return;
		}
		if ( '' === $title ) {
			$t     = UDB_Types::get( $type );
			$title = sprintf( 'Undangan %s', $t['short'] );
		}
		if ( ! UDB_Bayar::can_create( get_current_user_id() ) ) {
			if ( UDB_Bayar::paid_units( get_current_user_id() ) > 0 ) {
				self::redirect( 'bayar', array( 'pesan' => 'tambah-undangan' ) );
			}
			self::flash( 'error', self::quota_message() );
			return;
		}
		if ( UDB_Access::limit_reached( get_current_user_id() ) ) {
			self::flash( 'error', sprintf( __( 'Batas jumlah undangan untuk akun Anda adalah %d.', 'undangan-digital-bali' ), (int) UDB_Settings::get( 'max_per_user', 0 ) ) );
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => UDB_POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => $title,
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			self::flash( 'error', $id->get_error_message() );
			return;
		}
		update_post_meta( $id, UDB_Types::META_KEY, $type );
		update_post_meta( $id, UDB_Schema::META_KEY, UDB_Schema::defaults( $type ) );
		UDB_Bayar::assign_credit( $id ); // Paket/add-on yang sudah dibayar langsung terpasang.
		if ( UDB_Types::is_minor( $type ) ) {
			// Bukti persetujuan (UU PDP Pasal 24): waktu, versi teks, tujuan, dan akun yang menyatakan.
			update_post_meta( $id, '_udb_pdp_consent', array(
				'tujuan'  => 'anak',
				'konteks' => 'buat-undangan',
				'versi'   => self::PDP_NOTICE_VERSION,
				'waktu'   => current_time( 'mysql', true ),
				'user'    => get_current_user_id(),
			) );
		}
		self::redirect( 'edit/' . $id, array( 'pesan' => 'created' ) );
	}

	private static function handle_save( $post ) {
		$status = UDB_Form::save_request( $post->ID );
		if ( false === $status ) {
			self::flash( 'error', __( 'Sesi kedaluwarsa, perubahan belum tersimpan. Silakan coba lagi.', 'undangan-digital-bali' ) );
			return;
		}
		$action = isset( $_POST['udb_action'] ) ? sanitize_key( wp_unslash( $_POST['udb_action'] ) ) : 'save'; // phpcs:ignore WordPress.Security.NonceVerification -- verified in save_request().
		$title  = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : $post->post_title; // phpcs:ignore WordPress.Security.NonceVerification
		$update = array(
			'ID'         => $post->ID,
			'post_title' => '' !== $title ? $title : $post->post_title,
		);
		$blocked = '';
		if ( 'publish' === $action ) {
			if ( ! current_user_can( 'publish_udb_undangans' ) ) {
				$blocked = 'no-publish';
			} elseif ( ! UDB_Paket::allows( $post->ID, 'publish' ) && ! current_user_can( 'manage_options' ) ) {
				$blocked = 'need-paket';
			} else {
				$update['post_status'] = 'publish';
			}
		} elseif ( 'unpublish' === $action ) {
			$update['post_status'] = 'draft';
		}
		UDB_Galeri::save( $post->ID ); // Persetujuan tampil di galeri beranda.
		if ( current_user_can( 'manage_options' ) && isset( $_POST['udb_paket'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verified in save_request().
			UDB_Paket::set( $post->ID, sanitize_key( wp_unslash( $_POST['udb_paket'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		$result = wp_update_post( $update, true );
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', sprintf( __( 'Isi undangan tersimpan, tetapi judul/status gagal diperbarui: %s', 'undangan-digital-bali' ), $result->get_error_message() ) );
			return;
		}
		if ( 'publish' === $action && ! $blocked && 'publish' !== get_post_status( $post->ID ) ) {
			$blocked = 'need-paket'; // Dikembalikan ke draf oleh pemeriksaan paket.
		}
		if ( 'need-paket' === $blocked ) {
			UDB_Bayar::publish_redirect( $post->ID ); // Tamu: daftar dulu; pengguna: pilih paket & bayar.
		}

		$codes = array(
			'publish'   => 'published',
			'unpublish' => 'unpublished',
			'save'      => 'saved',
		);
		$code  = 'import_ok' === $status ? 'imported' : ( 'import_fail' === $status ? 'import-fail' : ( $blocked ? $blocked : ( isset( $codes[ $action ] ) ? $codes[ $action ] : 'saved' ) ) );
		$tab   = isset( $_POST['udb_tab'] ) ? sanitize_key( wp_unslash( $_POST['udb_tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		self::redirect( 'edit/' . $post->ID, array_filter( array( 'pesan' => $code, 'tab' => $tab ) ) );
	}

	private static function handle_delete( $post ) {
		if ( ! isset( $_POST['_udbnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), 'udb_delete_' . $post->ID ) ) {
			self::redirect( '', array( 'pesan' => 'expired' ) );
		}
		wp_trash_post( $post->ID );
		self::redirect( '', array( 'pesan' => 'deleted' ) );
	}

	/** Preview: GET shows saved data, POST shows the unsaved form data. */
	private static function handle_preview( $post ) {
		$type = UDB_Types::of( $post->ID );
		$data = null;
		if ( isset( $_POST['udb_nonce'] ) ) {
			$data = UDB_Form::data_from_request( $post->ID );
		}
		if ( ! $data ) {
			$data = UDB_Schema::get( $post->ID );
		}
		$title = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : $post->post_title; // phpcs:ignore WordPress.Security.NonceVerification -- verified in data_from_request().
		$skip  = ! empty( $_REQUEST['skip'] ); // phpcs:ignore WordPress.Security.NonceVerification
		UDB_Frontend::render(
			UDB_Schema::payload_from_data( $data, $type, $title ),
			array(
				'url'     => get_permalink( $post ),
				'noindex' => 1,
				'options' => $skip ? array( 'skipCover' => true ) : array(),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Notices                                                             */
	/* ------------------------------------------------------------------ */

	public static function flash( $type, $message ) {
		self::$notice = array(
			'type'    => $type,
			'message' => $message,
		);
	}

	/** Message from ?pesan= (after redirects) or from flash(). */
	public static function notice() {
		if ( self::$notice ) {
			return self::$notice;
		}
		$code = isset( $_GET['pesan'] ) ? sanitize_key( wp_unslash( $_GET['pesan'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$map  = array(
			'created'         => array( 'success', __( 'Undangan dibuat. Silakan lengkapi isinya, lalu publikasikan.', 'undangan-digital-bali' ) ),
			'saved'           => array( 'success', __( 'Perubahan disimpan.', 'undangan-digital-bali' ) ),
			'published'       => array( 'success', __( 'Undangan dipublikasikan dan siap dibagikan.', 'undangan-digital-bali' ) ),
			'need-paket'      => array( 'error', __( 'Perubahan disimpan, tetapi paket Pratinjau belum termasuk publikasi. Pilih paket Bronze atau lebih tinggi untuk menerbitkan undangan.', 'undangan-digital-bali' ) ),
			'no-publish'      => array( 'error', __( 'Perubahan disimpan, tetapi akun Anda belum dapat menerbitkan undangan. Hubungi admin.', 'undangan-digital-bali' ) ),
			'unpublished'     => array( 'info', __( 'Undangan dikembalikan menjadi draf dan tidak bisa dibuka tamu.', 'undangan-digital-bali' ) ),
			'imported'        => array( 'success', __( 'Data undangan berhasil diimpor.', 'undangan-digital-bali' ) ),
			'import-fail'     => array( 'error', __( 'Impor gagal: format data tidak valid.', 'undangan-digital-bali' ) ),
			'deleted'         => array( 'info', __( 'Undangan dipindahkan ke tempat sampah.', 'undangan-digital-bali' ) ),
			'expired'         => array( 'error', __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) ),
			'registered'      => array( 'success', __( 'Akun berhasil dibuat. Selamat datang!', 'undangan-digital-bali' ) ),
			'welcome'         => array( 'success', __( 'Berhasil masuk.', 'undangan-digital-bali' ) ),
			'logged-out'      => array( 'info', __( 'Anda telah keluar.', 'undangan-digital-bali' ) ),
			'reset-sent'      => array( 'success', __( 'Jika email terdaftar, link atur ulang kata sandi sudah dikirim. Periksa juga folder spam.', 'undangan-digital-bali' ) ),
			'reset-ok'        => array( 'success', __( 'Kata sandi diperbarui. Silakan masuk dengan kata sandi baru.', 'undangan-digital-bali' ) ),
			'profile-saved'   => array( 'success', __( 'Profil disimpan.', 'undangan-digital-bali' ) ),
			'linked'          => array( 'success', __( 'Akun berhasil dihubungkan.', 'undangan-digital-bali' ) ),
			'oauth-cancel'    => array( 'info', __( 'Masuk dibatalkan.', 'undangan-digital-bali' ) ),
			'oauth-error'     => array( 'error', __( 'Gagal masuk dengan akun tersebut. Silakan coba lagi atau gunakan email.', 'undangan-digital-bali' ) ),
			'oauth-state'     => array( 'error', __( 'Sesi masuk kedaluwarsa. Silakan coba lagi.', 'undangan-digital-bali' ) ),
			'oauth-no-email'  => array( 'error', __( 'Akun tersebut tidak membagikan alamat email. Izinkan akses email atau daftar dengan email.', 'undangan-digital-bali' ) ),
			'oauth-admin'     => array( 'error', __( 'Akun administrator harus masuk dengan kata sandi, lalu menghubungkan akun dari halaman profil.', 'undangan-digital-bali' ) ),
			'oauth-taken'     => array( 'error', __( 'Akun tersebut sudah terhubung dengan pengguna lain.', 'undangan-digital-bali' ) ),
			'oauth-closed'    => array( 'error', __( 'Pendaftaran akun baru sedang ditutup.', 'undangan-digital-bali' ) ),
			'oauth-disabled'  => array( 'error', __( 'Metode masuk ini belum diaktifkan.', 'undangan-digital-bali' ) ),
			'daftar-publikasi' => array( 'info', __( 'Undangan Anda tersimpan. Buat akun gratis untuk menyimpannya secara permanen, lalu pilih paket untuk publikasi.', 'undangan-digital-bali' ) ),
			'pilih-paket'     => array( 'info', __( 'Perubahan disimpan. Untuk menerbitkan undangan, pilih paket lalu selesaikan pembayaran.', 'undangan-digital-bali' ) ),
			'tambah-undangan' => array( 'info', sprintf( __( 'Satu paket berlaku untuk satu undangan. Undangan berikutnya bisa ditambahkan sebagai add-on dengan diskon %d%% dari harga paket.', 'undangan-digital-bali' ), UDB_Bayar::addon_rate() ) ),
			'paket-dipasang'  => array( 'success', __( 'Paket yang sudah Anda bayar dipasang ke undangan ini. Sekarang bisa dipublikasikan.', 'undangan-digital-bali' ) ),
			'paket-tertinggi' => array( 'info', __( 'Undangan ini sudah memakai paket tertinggi.', 'undangan-digital-bali' ) ),
			'bukti-terkirim'  => array( 'success', __( 'Bukti transfer terkirim. Kami akan memverifikasi dan mengabari Anda lewat email.', 'undangan-digital-bali' ) ),
			'voucher-ok'      => array( 'success', __( 'Voucher dipakai. Jumlah transfer sudah diperbarui.', 'undangan-digital-bali' ) ),
			'voucher-hapus'   => array( 'info', __( 'Voucher dilepas dari pesanan ini.', 'undangan-digital-bali' ) ),
			'voucher-gratis'  => array( 'success', __( 'Voucher menanggung seluruh biaya. Paket sudah aktif, tidak perlu transfer.', 'undangan-digital-bali' ) ),
			'voucher-gagal'   => array( 'error', ( $udb_vm = get_transient( 'udb_vmsg_' . get_current_user_id() ) ) ? $udb_vm : __( 'Voucher tidak dapat dipakai.', 'undangan-digital-bali' ) ),
			'pesanan-batal'   => array( 'info', __( 'Pesanan dibatalkan.', 'undangan-digital-bali' ) ),
			'mitra-aktif'     => array( 'success', __( 'Selamat, Anda resmi menjadi reseller. Bagikan tautan di bawah ini.', 'undangan-digital-bali' ) ),
			'mitra-disimpan'  => array( 'success', __( 'Rekening disimpan.', 'undangan-digital-bali' ) ),
			'mitra-berhenti'  => array( 'info', __( 'Anda tidak lagi menjadi reseller. Data rekening sudah dihapus.', 'undangan-digital-bali' ) ),
		);
		if ( isset( $map[ $code ] ) ) {
			return array(
				'type'    => $map[ $code ][0],
				'message' => $map[ $code ][1],
			);
		}
		return array();
	}

	/* ------------------------------------------------------------------ */
	/* Rendering                                                           */
	/* ------------------------------------------------------------------ */

	public static function asset( $path ) {
		return UDB_Frontend::asset( $path );
	}

	/** Strip theme assets and load only what the editor needs. */
	public static function isolate_assets() {
		global $wp_scripts, $wp_styles;
		if ( $wp_scripts ) {
			$wp_scripts->queue = array();
		}
		if ( $wp_styles ) {
			$wp_styles->queue = array();
		}
		UDB_Form::enqueue();
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'udb-portal', self::asset( 'portal/portal.css' ), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- version in URL.
		wp_enqueue_script( 'udb-portal', self::asset( 'portal/portal.js' ), array( 'udb-editor' ), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}

	/**
	 * Logged-in page.
	 *
	 * @param string $view    Template name in templates/portal/.
	 * @param string $title   Page title.
	 * @param array  $vars    Variables for the template.
	 * @param bool   $wp_head Load WordPress head/footer (needed for the media library).
	 */
	public static function render_page( $view, $title, $vars = array(), $wp_head = false ) {
		$udb_view    = $view;
		$udb_title   = $title;
		$udb_vars    = $vars;
		$udb_wp_head = $wp_head;
		$udb_notice  = self::notice();
		$udb_user    = wp_get_current_user();
		if ( $wp_head ) {
			remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'isolate_assets' ), PHP_INT_MAX );
		}
		include UDB_DIR . 'templates/portal/layout.php';
	}

	public static function render_auth( $page, $errors ) {
		$udb_page   = $page;
		$udb_errors = $errors;
		$udb_notice = self::notice();
		include UDB_DIR . 'templates/portal/auth.php';
	}

	/** Small inline envelope illustration in the colours of a palette. */
	public static function envelope_svg( $palette_key, $class = '' ) {
		$p   = UDB_Types::palettes();
		$p   = isset( $p[ $palette_key ] ) ? $p[ $palette_key ] : reset( $p );
		$svg = '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 120 84" aria-hidden="true">'
			. '<rect x="1" y="1" width="118" height="82" rx="4" fill="#F4EBDD" stroke="' . esc_attr( $p['light'] ) . '"/>'
			. '<path d="M1 83 L60 38 L119 83" fill="#FBF6EE" stroke="' . esc_attr( $p['accent'] ) . '" stroke-opacity=".35"/>'
			. '<path d="M1 1 L60 48 L119 1" fill="#EFE3CE" stroke="' . esc_attr( $p['accent'] ) . '" stroke-opacity=".6"/>'
			. '<circle cx="60" cy="47" r="9" fill="' . esc_attr( $p['seal'] ) . '"/>'
			. '<circle cx="60" cy="47" r="5.5" fill="none" stroke="' . esc_attr( $p['light'] ) . '" stroke-width="1"/>'
			. '</svg>';
		return $svg;
	}

	/** Ikon jenis undangan dalam warna terang palet (dipakai di portal, menggantikan amplop). */
	public static function type_icon_svg( $type, $palette_key = '', $class = '' ) {
		$p = UDB_Types::palettes();
		$p = isset( $p[ $palette_key ] ) ? $p[ $palette_key ] : ( $p[ UDB_Types::get( $type )['defaults']['design']['theme'] ?? 'emas' ] ?? reset( $p ) );
		return UDB_Types::icon_svg( $type, $p['light'], trim( 'pt-icon ' . $class ) );
	}

	public static function status_label( $status ) {
		$labels = array(
			'publish' => __( 'Terbit', 'undangan-digital-bali' ),
			'draft'   => __( 'Draf', 'undangan-digital-bali' ),
			'pending' => __( 'Menunggu', 'undangan-digital-bali' ),
			'future'  => __( 'Terjadwal', 'undangan-digital-bali' ),
			'private' => __( 'Pribadi', 'undangan-digital-bali' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}
}
