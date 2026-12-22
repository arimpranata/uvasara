<?php
/**
 * Customizer options (Tampilan → Sesuaikan → Uvasara).
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default value for every option.
 */
function uvasara_defaults() {
	return array(
		'promo_enabled' => false,
		'promo_label'   => __( 'Diskon Rahina Galungan', 'uvasara' ),
		'promo_percent' => '−10%',
		'promo_end'     => '',
		'promo_cta'     => __( 'Pesan sekarang', 'uvasara' ),

		'hero_eyebrow'  => __( 'Undangan digital untuk momen penting Anda', 'uvasara' ),
		'hero_title_1'  => __( 'Buat undangan digital untuk', 'uvasara' ),
		'hero_title_2'  => __( 'acara yang ingin dikenang.', 'uvasara' ),
		'hero_text'     => __( 'Dari pawiwahan dan upacara adat hingga ulang tahun, acara keluarga, komunitas, dan bisnis. Buat undangan yang mudah dibagikan, kelola RSVP, dan kumpulkan momen tamu melalui QR Kamera Tamu.', 'uvasara' ),
		'cta_text'      => class_exists( 'UDB_Portal' ) ? __( 'Buat pratinjau gratis', 'uvasara' ) : __( 'Buat album gratis', 'uvasara' ),
		'cta_url'       => '',
		'proof_text'    => '',

		'video_url'     => '',
		'video_title'   => __( 'Saksikan lakonnya.', 'uvasara' ),
		'video_text'    => __( 'Uvasara dirancang untuk segala rupa acara — pawiwahan, otonan, metatah, ulang tahun, reuni, hingga tirtayatra bersama sahabat.', 'uvasara' ),

		'stat_1_num'    => '',
		'stat_1_label'  => __( 'Upacara', 'uvasara' ),
		'stat_2_num'    => '',
		'stat_2_label'  => __( 'Tamu', 'uvasara' ),
		'stat_3_num'    => '',
		'stat_3_label'  => __( 'Gambar', 'uvasara' ),

		'packages'      => uvasara_default_packages(),
		'pricing_note'  => __( 'Sekali bayar untuk satu undangan, tanpa biaya bulanan.', 'uvasara' ),
		'payments_enabled' => false,

		'contact_phone' => '087769642500',
		'contact_email' => get_option( 'admin_email' ),
		'contact_addr'  => __( 'Denpasar, Bali', 'uvasara' ),
		'footer_tagline'=> __( 'Satu QR. Satu lontar. Sejuta kenangan.', 'uvasara' ),

		'kebijakan_aktif'    => __( 'Undangan tetap aktif dan bisa dibuka tamu minimal 12 bulan setelah tanggal acara.', 'uvasara' ),
		'kebijakan_foto'     => __( 'Foto dari Kamera Tamu disimpan minimal 6 bulan setelah acara. Unduh semua foto (.zip) dari menu Galeri Foto sebelum masa itu berakhir.', 'uvasara' ),
		'kebijakan_kerja'    => __( 'Paket Pratinjau, Siki, Kalih, dan Tige Anda isi sendiri di portal dan langsung jadi. Untuk Papat, tim kami menyelesaikan undangan dalam 1–3 hari kerja setelah data lengkap kami terima.', 'uvasara' ),
		'kebijakan_refund'   => __( 'Pembayaran dapat dikembalikan penuh bila undangan belum dipublikasikan dan permintaan diajukan paling lambat 7 hari setelah pembayaran. Setelah undangan terbit, pembayaran tidak dapat dikembalikan.', 'uvasara' ),

		'cookie_enabled'=> true,
		'privacy_url'   => '',
		'ga_id'         => '',
	);
}

/**
 * Get a theme option with its default.
 */
function uvasara_opt( $key ) {
	$defaults = uvasara_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'uvasara_' . $key, $default );
}

/**
 * Paket bawaan, format "Nama|harga|ringkasan|fitur; fitur". Tanda * pada nama = paket unggulan.
 */
function uvasara_default_packages() {
	$shots = function_exists( 'uvk_opt' ) ? (int) uvk_opt( 'shots' ) : 15;
	return implode( "\n", array(
		__( 'Pratinjau|0|Coba dulu sebelum memilih paket.|Satu undangan; Lihat pratinjau di ponsel; RAB Pernikahan nikah; Tanpa kartu atau pembayaran', 'uvasara' ),
		__( 'Siki|99000|Undangan hemat yang siap dibagikan.|Publikasi undangan; RSVP & buku tamu; Musik, peta, hitung mundur', 'uvasara' ),
		__( 'Kalih|299000|Undangan siap dibagikan ke semua tamu.|Publikasi undangan; Tautan personal & konfirmasi WhatsApp; Lokasi dan rangkaian acara', 'uvasara' ),
		/* translators: %d: photos per guest */
		sprintf( __( 'Tige*|599000|Undangan plus album foto dari tamu.|Semua fitur Kalih; QR kamera tamu, %d foto per tamu; Galeri di halaman undangan; Unduh semua foto', 'uvasara' ), $shots ),
		__( 'Papat|1500000|Kami siapkan, kamu tinggal memeriksa.|Semua fitur Tige; Pengisian awal oleh tim kami; Satu putaran revisi konten', 'uvasara' ),
	) );
}

/**
 * Paket dari Customizer.
 *
 * @return array[] each { name, price, text, features[], featured }
 */
function uvasara_packages() {
	if ( class_exists( 'UDB_Paket' ) ) {
		$out = array();
		foreach ( UDB_Paket::all() as $key => $p ) {
			$out[] = array( 'key' => $key, 'name' => $p['nama'], 'price' => (int) $p['harga'], 'text' => $p['ringkas'], 'features' => $p['poin'], 'featured' => ! empty( $p['unggulan'] ) );
		}
		return $out;
	}
	$packages = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) uvasara_opt( 'packages' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 2 || '' === $parts[0] ) {
			continue;
		}
		$packages[] = array(
			'name'     => rtrim( $parts[0], '*' ),
			'price'    => (int) preg_replace( '/\D/', '', $parts[1] ),
			'text'     => isset( $parts[2] ) ? $parts[2] : '',
			'features' => isset( $parts[3] ) ? array_values( array_filter( array_map( 'trim', explode( ';', $parts[3] ) ) ) ) : array(),
			'featured' => '*' === substr( $parts[0], -1 ),
		);
	}
	return $packages;
}

/**
 * Nomor telepon/WhatsApp yang benar-benar bisa dihubungi. Nomor contoh seperti 0812-0000-0000
 * dianggap belum diisi, agar tidak tampil di situs.
 */
function uvasara_contact_phone() {
	$phone = (string) uvasara_opt( 'contact_phone' );
	return preg_match( '/0{6,}/', preg_replace( '/\D/', '', $phone ) ) ? '' : $phone;
}

/** Tautan WhatsApp untuk kontak utama, atau '' bila nomor belum diisi. */
function uvasara_whatsapp_url( $text = '' ) {
	$digits = preg_replace( '/\D/', '', uvasara_contact_phone() );
	if ( ! $digits ) {
		return '';
	}
	if ( '0' === $digits[0] ) {
		$digits = '62' . substr( $digits, 1 );
	}
	return 'https://wa.me/' . $digits . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

/** URL pemesanan paket berbayar: WhatsApp, atau email bila nomor belum diisi. */
function uvasara_order_url( $package, $invitation_id = 0 ) { // $package: kunci paket (silver, …) atau namanya.
	/* translators: %s: package name */
	$text = sprintf( __( 'Halo Uvasara, saya ingin memesan paket %s.', 'uvasara' ), $package );
	if ( $invitation_id ) {
		/* translators: 1: invitation title, 2: invitation id */
		$text .= ' ' . sprintf( __( 'Untuk undangan "%1$s" (#%2$d).', 'uvasara' ), get_the_title( $invitation_id ), $invitation_id );
	}
	if ( class_exists( 'UDB_Bayar' ) ) {
		return UDB_Bayar::order_url( sanitize_key( strtolower( (string) $package ) ), (int) $invitation_id );
	}
	$wa   = uvasara_whatsapp_url( $text );
	return $wa ? $wa : 'mailto:' . uvasara_opt( 'contact_email' ) . '?subject=' . rawurlencode( $text );
}

/**
 * Promo end as unix timestamp (ms), or 0 for rolling per-visitor countdown.
 */
function uvasara_promo_end_timestamp() {
	$end = uvasara_opt( 'promo_end' );
	if ( ! $end ) {
		return 0;
	}
	$ts = strtotime( get_gmt_from_date( $end ) . ' UTC' );
	return $ts ? $ts * 1000 : 0;
}

/**
 * Harga tampil sebuah paket, termasuk promo otomatis dari plugin.
 *
 * @return array { normal, akhir, nama (nama promo, '' bila tidak ada) }
 */
function uvasara_paket_price( $key, $jenis = 'paket' ) {
	if ( class_exists( 'UDB_Promo' ) ) {
		return UDB_Promo::price( $key, $jenis );
	}
	$n = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::price( $key, $jenis ) : 0;
	return array( 'normal' => $n, 'akhir' => $n, 'nama' => '' );
}

/** Harga untuk tabel: harga promo dengan harga normal dicoret. */
function uvasara_paket_price_html( $key, $jenis = 'paket' ) {
	$p = uvasara_paket_price( $key, $jenis );
	return ( $p['akhir'] < $p['normal'] ? '<s class="harga-was">' . esc_html( uvasara_rupiah( $p['normal'] ) ) . '</s> ' : '' ) . esc_html( uvasara_rupiah( $p['akhir'] ) );
}

/** Apakah penjualan paket ini menghasilkan komisi mitra. */
function uvasara_paket_komisi( $key ) {
	return ! method_exists( 'UDB_Paket', 'komisi' ) || UDB_Paket::komisi( $key );
}

/**
 * Isi bilah promo: promo otomatis yang aktif (Undangan → Promo), atau bilah manual dari Customizer.
 *
 * @return array|null { label, badge, end (ms, 0 = tanpa hitung mundur) }
 */
function uvasara_promo_bar() {
	$p = class_exists( 'UDB_Promo' ) ? UDB_Promo::bar() : null;
	if ( $p ) {
		return array( 'label' => $p['nama'], 'badge' => $p['label'], 'end' => (int) $p['akhir'] );
	}
	if ( uvasara_opt( 'promo_enabled' ) && uvasara_promo_end_timestamp() > time() * 1000 ) {
		return array( 'label' => uvasara_opt( 'promo_label' ), 'badge' => uvasara_opt( 'promo_percent' ), 'end' => uvasara_promo_end_timestamp() );
	}
	return null;
}

/**
 * URL for the main "create album" CTA.
 */
function uvasara_cta_url() {
	$url = uvasara_opt( 'cta_url' );
	if ( $url ) {
		return $url;
	}
	if ( uvasara_udb_active() ) {
		// Pengunjung baru langsung ke formulir daftar; setelah daftar portal membuka Buat Undangan.
		$open = ! class_exists( 'UDB_Auth' ) || UDB_Auth::registration_open();
		return UDB_Portal::url( is_user_logged_in() || ! $open ? 'baru' : 'daftar' );
	}
	$page = uvasara_page_by_template( 'page-templates/buat-album.php' );
	return $page ? get_permalink( $page ) : wp_registration_url();
}

/** Plugin Undangan Digital Bali aktif (portal /akun/). */
function uvasara_udb_active() {
	return class_exists( 'UDB_Portal' );
}

/** URL "akun saya": portal undangan bila ada, selain itu halaman Album Saya. */
function uvasara_account_url() {
	return uvasara_udb_active() ? UDB_Portal::url( '' ) : uvasara_template_url( 'page-templates/album-saya.php', admin_url() );
}

function uvasara_login_url() {
	return uvasara_udb_active() ? UDB_Portal::url( 'masuk' ) : wp_login_url( uvasara_template_url( 'page-templates/album-saya.php' ) );
}

function uvasara_account_label() {
	return uvasara_udb_active() ? __( 'Undangan saya', 'uvasara' ) : __( 'Album saya', 'uvasara' );
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp ) {
	$wp->add_panel( 'uvasara', array(
		'title'    => __( 'Uvasara', 'uvasara' ),
		'priority' => 30,
	) );

	$sections = array(
		'uvasara_promo'   => __( 'Bilah Promo (manual, bila tidak ada promo di Undangan → Promo)', 'uvasara' ),
		'uvasara_hero'    => __( 'Beranda — Hero', 'uvasara' ),
		'uvasara_video'   => __( 'Beranda — Video & Statistik', 'uvasara' ),
		'uvasara_pricing' => __( 'Harga', 'uvasara' ),
		'uvasara_contact' => __( 'Kontak & Footer', 'uvasara' ),
		'uvasara_kebijakan' => __( 'Kebijakan Layanan (jawaban FAQ)', 'uvasara' ),
		'uvasara_privacy' => __( 'Cookie & Analitik', 'uvasara' ),
	);
	foreach ( $sections as $id => $title ) {
		$wp->add_section( $id, array( 'title' => $title, 'panel' => 'uvasara' ) );
	}

	$fields = array(
		'promo_enabled' => array( 'uvasara_promo', 'checkbox', __( 'Tampilkan bilah promo (hanya tampil bila tanggal berakhir diisi)', 'uvasara' ) ),
		'promo_label'   => array( 'uvasara_promo', 'text', __( 'Teks promo', 'uvasara' ) ),
		'promo_percent' => array( 'uvasara_promo', 'text', __( 'Lencana diskon', 'uvasara' ) ),
		'promo_end'     => array( 'uvasara_promo', 'text', __( 'Berakhir pada (YYYY-MM-DD HH:MM)', 'uvasara' ) ),
		'promo_cta'     => array( 'uvasara_promo', 'text', __( 'Teks tombol promo', 'uvasara' ) ),

		'hero_eyebrow'  => array( 'uvasara_hero', 'text', __( 'Salam pembuka', 'uvasara' ) ),
		'hero_title_1'  => array( 'uvasara_hero', 'text', __( 'Judul baris 1', 'uvasara' ) ),
		'hero_title_2'  => array( 'uvasara_hero', 'text', __( 'Judul baris 2 (miring)', 'uvasara' ) ),
		'hero_text'     => array( 'uvasara_hero', 'textarea', __( 'Deskripsi', 'uvasara' ) ),
		'cta_text'      => array( 'uvasara_hero', 'text', __( 'Teks tombol utama', 'uvasara' ) ),
		'cta_url'       => array( 'uvasara_hero', 'url', __( 'URL tombol utama (kosong = formulir daftar)', 'uvasara' ) ),
		'proof_text'    => array( 'uvasara_hero', 'text', __( 'Bukti sosial (isi hanya dengan angka nyata, kosong = disembunyikan)', 'uvasara' ) ),

		'video_url'     => array( 'uvasara_video', 'url', __( 'URL video YouTube', 'uvasara' ) ),
		'video_title'   => array( 'uvasara_video', 'text', __( 'Judul video', 'uvasara' ) ),
		'video_text'    => array( 'uvasara_video', 'textarea', __( 'Teks video', 'uvasara' ) ),
		'stat_1_num'    => array( 'uvasara_video', 'text', __( 'Statistik 1 — angka (isi hanya dengan angka nyata; kosong = disembunyikan)', 'uvasara' ) ),
		'stat_1_label'  => array( 'uvasara_video', 'text', __( 'Statistik 1 — label', 'uvasara' ) ),
		'stat_2_num'    => array( 'uvasara_video', 'text', __( 'Statistik 2 — angka', 'uvasara' ) ),
		'stat_2_label'  => array( 'uvasara_video', 'text', __( 'Statistik 2 — label', 'uvasara' ) ),
		'stat_3_num'    => array( 'uvasara_video', 'text', __( 'Statistik 3 — angka', 'uvasara' ) ),
		'stat_3_label'  => array( 'uvasara_video', 'text', __( 'Statistik 3 — label', 'uvasara' ) ),

		'packages'      => array( 'uvasara_pricing', 'textarea', __( 'Paket (dipakai hanya bila plugin Undangan Digital Bali tidak aktif; bila aktif, paket & harga diatur di Undangan → Pengaturan): satu baris per paket, format "Nama|harga|ringkasan|fitur; fitur". Tanda * setelah nama = paket unggulan.', 'uvasara' ) ),
		'pricing_note'  => array( 'uvasara_pricing', 'textarea', __( 'Catatan di bawah daftar harga', 'uvasara' ) ),
		'payments_enabled' => array( 'uvasara_pricing', 'checkbox', __( 'Tampilkan logo metode pembayaran di footer (centang setelah pembayaran online aktif)', 'uvasara' ) ),

		'contact_phone' => array( 'uvasara_contact', 'text', __( 'Telepon / WhatsApp', 'uvasara' ) ),
		'contact_email' => array( 'uvasara_contact', 'email', __( 'Email', 'uvasara' ) ),
		'contact_addr'  => array( 'uvasara_contact', 'text', __( 'Alamat', 'uvasara' ) ),
		'footer_tagline'=> array( 'uvasara_contact', 'text', __( 'Semboyan footer', 'uvasara' ) ),

		'kebijakan_aktif'  => array( 'uvasara_kebijakan', 'textarea', __( 'Berapa lama undangan aktif? (sesuaikan dengan kebijakan Anda)', 'uvasara' ) ),
		'kebijakan_foto'   => array( 'uvasara_kebijakan', 'textarea', __( 'Berapa lama foto disimpan setelah acara?', 'uvasara' ) ),
		'kebijakan_kerja'  => array( 'uvasara_kebijakan', 'textarea', __( 'Berapa lama proses pengerjaan?', 'uvasara' ) ),
		'kebijakan_refund' => array( 'uvasara_kebijakan', 'textarea', __( 'Kebijakan refund', 'uvasara' ) ),
		'cookie_enabled'=> array( 'uvasara_privacy', 'checkbox', __( 'Tampilkan banner persetujuan cookie', 'uvasara' ) ),
		'privacy_url'   => array( 'uvasara_privacy', 'url', __( 'URL Kebijakan Privasi (kosong = halaman privasi WordPress)', 'uvasara' ) ),
		'ga_id'         => array( 'uvasara_privacy', 'text', __( 'Google Analytics ID (G-XXXX) — hanya aktif setelah tamu setuju', 'uvasara' ) ),
	);

	$defaults = uvasara_defaults();
	foreach ( $fields as $key => $f ) {
		list( $section, $type, $label ) = $f;
		$sanitize = 'sanitize_text_field';
		if ( 'checkbox' === $type ) {
			$sanitize = 'wp_validate_boolean';
		} elseif ( 'url' === $type ) {
			$sanitize = 'esc_url_raw';
		} elseif ( 'email' === $type ) {
			$sanitize = 'sanitize_email';
		} elseif ( 'number' === $type ) {
			$sanitize = 'absint';
		} elseif ( 'textarea' === $type ) {
			$sanitize = 'sanitize_textarea_field';
		}
		$wp->add_setting( 'uvasara_' . $key, array(
			'default'           => $defaults[ $key ],
			'sanitize_callback' => $sanitize,
		) );
		$wp->add_control( 'uvasara_' . $key, array(
			'section' => $section,
			'type'    => $type,
			'label'   => $label,
		) );
	}
} );
