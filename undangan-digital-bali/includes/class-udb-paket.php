<?php
/**
 * Paket per undangan: Pratinjau, Siki, Kalih, Tige, Papat.
 * Kunci di basis data tetap bronze, silver, gold, titanium agar pesanan lama tidak berubah.
 *
 * Fitur undangan aktif otomatis sesuai paketnya: publikasi mulai Siki, amplop digital,
 * galeri slide, dan pantauan kunjungan mulai Kalih, Kamera Tamu mulai Tige,
 * bantuan pengisian oleh tim di Papat. Paket diatur administrator setelah pembayaran diterima
 * (kotak "Paket" di editor portal). Undangan milik administrator selalu mendapat semua fitur.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Paket {

	const META    = '_udb_paket';
	const DEFAULT = 'pratinjau';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'migrate' ), 20 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'guard_publish' ), 10, 2 );
		add_filter( 'manage_' . UDB_POST_TYPE . '_posts_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_' . UDB_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_udb_terbitkan', array( __CLASS__, 'admin_publish' ) );
	}

	/** Aksi cepat di daftar Undangan (wp-admin): administrator menerbitkan tanpa menunggu pembayaran. */
	public static function row_actions( $actions, $post ) {
		if ( UDB_POST_TYPE !== $post->post_type || ! current_user_can( 'manage_options' ) ) {
			return $actions;
		}
		$op  = 'publish' === $post->post_status ? 'draft' : 'publish';
		$url = wp_nonce_url( add_query_arg( array( 'action' => 'udb_terbitkan', 'id' => $post->ID, 'op' => $op ), admin_url( 'admin-post.php' ) ), 'udb_terbitkan_' . $post->ID );
		$actions['udb_terbitkan'] = '<a href="' . esc_url( $url ) . '">' . ( 'publish' === $op ? esc_html__( 'Terbitkan sekarang', 'undangan-digital-bali' ) : esc_html__( 'Tarik ke draf', 'undangan-digital-bali' ) ) . '</a>';
		$actions['udb_portal']    = '<a href="' . esc_url( UDB_Portal::url( 'edit/' . $post->ID ) ) . '">' . esc_html__( 'Buka di editor portal', 'undangan-digital-bali' ) . '</a>';
		return $actions;
	}

	public static function admin_publish() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'undangan-digital-bali' ), 403 );
		}
		check_admin_referer( 'udb_terbitkan_' . $id );
		if ( UDB_POST_TYPE === get_post_type( $id ) ) {
			$op = isset( $_GET['op'] ) && 'draft' === $_GET['op'] ? 'draft' : 'publish';
			wp_update_post( array( 'ID' => $id, 'post_status' => $op ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . UDB_POST_TYPE ) );
		exit;
	}

	/**
	 * Daftar paket. Harga bisa diubah di Undangan → Pengaturan.
	 *
	 * @return array[] key => { nama, harga, ringkas, poin[], fitur{publish,lengkap,kamera,bantuan}, unggulan, komisi (false = tanpa komisi mitra) }
	 */
	public static function all() {
		$paket = array(
			'pratinjau' => array(
				'nama'     => 'Pratinjau',
				'harga'    => 0,
				'ringkas'  => 'Coba dulu sebelum memilih paket.',
				'poin'     => array( 'Buat undangan dari 16 jenis acara', 'Pratinjau langsung di bingkai ponsel', 'RAB Pernikahan & Kalender Wariga', 'Tanpa kartu atau pembayaran' ),
				'fitur'    => array( 'publish' => false, 'lengkap' => true, 'kamera' => false, 'bantuan' => false ), // Pratinjau memperlihatkan semua bagian.
				'unggulan' => false,
			),
			'bronze'    => array(
				'nama'     => 'Siki',
				'harga'    => 99000,
				'ringkas'  => 'Undangan hemat yang siap dibagikan.',
				'poin'     => array( 'Semua jenis acara & gaya desain', 'Publikasi undangan dengan tautan sendiri', 'RSVP, buku tamu & tautan personal', 'Musik, peta lokasi, hitung mundur' ),
				'fitur'    => array( 'publish' => true, 'lengkap' => false, 'kamera' => false, 'bantuan' => false ),
				'unggulan' => false,
				'komisi'   => false,
			),
			'silver'    => array(
				'nama'     => 'Kalih',
				'harga'    => 299000,
				'ringkas'  => 'Undangan siap dibagikan ke semua tamu.',
				'poin'     => array( 'Semua fitur Siki', 'Amplop digital & QRIS', 'Galeri foto slide', 'Pantau siapa yang membuka undangan' ),
				'fitur'    => array( 'publish' => true, 'lengkap' => true, 'kamera' => false, 'bantuan' => false ),
				'unggulan' => false,
			),
			'gold'      => array(
				'nama'     => 'Tige',
				'harga'    => 599000,
				'ringkas'  => 'Undangan plus album foto dari para tamu.',
				'poin'     => array( 'Semua fitur Kalih', 'Kamera Tamu lewat QR, tanpa aplikasi', 'Galeri foto tamu di halaman undangan', 'Kelola & unduh semua foto (.zip)' ),
				'fitur'    => array( 'publish' => true, 'lengkap' => true, 'kamera' => true, 'bantuan' => false ),
				'unggulan' => true,
			),
			'titanium'  => array(
				'nama'     => 'Papat',
				'harga'    => 1500000,
				'ringkas'  => 'Kami siapkan, Anda tinggal memeriksa.',
				'poin'     => array( 'Semua fitur Tige', 'Pengisian undangan oleh tim kami', 'Satu putaran revisi konten', 'Bantuan prioritas lewat WhatsApp' ),
				'fitur'    => array( 'publish' => true, 'lengkap' => true, 'kamera' => true, 'bantuan' => true ),
				'unggulan' => false,
			),
		);
		foreach ( array( 'bronze', 'silver', 'gold', 'titanium' ) as $key ) {
			$harga = (int) UDB_Settings::get( 'harga_' . $key, 0 );
			if ( $harga > 0 ) {
				$paket[ $key ]['harga'] = $harga;
			}
		}
		return apply_filters( 'udb_paket', $paket );
	}

	public static function exists( $key ) {
		return isset( self::all()[ $key ] );
	}

	/** Apakah penjualan paket ini menghasilkan komisi mitra. */
	public static function komisi( $key ) {
		$p = self::all()[ $key ] ?? array();
		return ! isset( $p['komisi'] ) || $p['komisi'];
	}

	/** Kunci paket dari kunci atau nama tampilnya (mis. "Kalih" → silver). */
	public static function key_from( $name ) {
		$name = sanitize_key( $name );
		foreach ( self::all() as $k => $p ) {
			if ( $name === $k || sanitize_key( $p['nama'] ) === $name ) {
				return $k;
			}
		}
		return $name;
	}

	/** Kunci paket sebuah undangan. */
	public static function of( $post_id ) {
		$key = (string) get_post_meta( $post_id, self::META, true );
		return self::exists( $key ) ? $key : self::DEFAULT;
	}

	public static function get( $post_id ) {
		return self::all()[ self::of( $post_id ) ];
	}

	/** Apakah fitur aktif untuk undangan ini (publish | lengkap | kamera | bantuan). */
	public static function allows( $post_id, $feature ) {
		$author = (int) get_post_field( 'post_author', $post_id );
		if ( $author && user_can( $author, 'manage_options' ) ) {
			return true; // Undangan milik administrator (contoh & uji coba).
		}
		$p = self::get( $post_id );
		return (bool) apply_filters( 'udb_paket_allows', ! empty( $p['fitur'][ $feature ] ), $post_id, $feature, self::of( $post_id ) );
	}

	/** Paket terendah yang membuka fitur tertentu. */
	public static function min_for( $feature ) {
		foreach ( self::all() as $key => $p ) {
			if ( ! empty( $p['fitur'][ $feature ] ) ) {
				return $key;
			}
		}
		return '';
	}

	public static function set( $post_id, $key ) {
		if ( self::exists( $key ) ) {
			update_post_meta( $post_id, self::META, $key );
		}
	}

	/** Tautan untuk meningkatkan paket (halaman Harga atau pesan ke admin). */
	public static function upgrade_url( $post_id, $key = '' ) {
		$key  = $key ? $key : self::min_for( 'publish' );
		$name = self::exists( $key ) ? self::all()[ $key ]['nama'] : '';
		$url  = function_exists( 'uvasara_order_url' ) ? uvasara_order_url( $name, $post_id ) : add_query_arg( 'paket', $key, home_url( '/harga/' ) );
		return apply_filters( 'udb_upgrade_url', $url, $post_id, $key );
	}

	public static function rupiah( $n ) {
		return $n ? 'Rp' . number_format( (int) $n, 0, ',', '.' ) : 'Gratis';
	}

	/**
	 * Sekali jalan: undangan yang sudah ada sebelum paket diperkenalkan mendapat Tige,
	 * sehingga undangan yang sedang terbit tidak kehilangan fitur.
	 */
	public static function migrate() {
		if ( get_option( 'udb_paket_migrated' ) ) {
			return;
		}
		$ids = get_posts( array( 'post_type' => UDB_POST_TYPE, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => self::META, 'compare' => 'NOT EXISTS' ) ) ) );
		foreach ( $ids as $id ) {
			update_post_meta( $id, self::META, 'gold' );
		}
		update_option( 'udb_paket_migrated', 1 );
	}

	/** Jalur lain (wp-admin, REST) juga tidak bisa menerbitkan undangan tanpa paket yang sesuai. */
	public static function guard_publish( $data, $postarr ) {
		if ( UDB_POST_TYPE !== $data['post_type'] || 'publish' !== $data['post_status'] || empty( $postarr['ID'] ) ) {
			return $data;
		}
		if ( ! self::allows( (int) $postarr['ID'], 'publish' ) && ! current_user_can( 'manage_options' ) ) { // Administrator boleh menerbitkan langsung.
			$data['post_status'] = 'draft';
		}
		return $data;
	}

	public static function column( $cols ) {
		$cols['udb_paket'] = __( 'Paket', 'undangan-digital-bali' );
		return $cols;
	}

	public static function column_value( $col, $post_id ) {
		if ( 'udb_paket' === $col ) {
			echo esc_html( self::get( $post_id )['nama'] );
		}
	}
}

UDB_Paket::init();
