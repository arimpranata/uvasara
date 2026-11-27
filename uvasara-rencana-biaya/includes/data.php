<?php
/**
 * Data templat: kategori biaya pernikahan Bali, paket anggaran, checklist 12 bulan,
 * contoh vendor partner dan contoh hari baik.
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Kategori biaya + porsi anggaran (persen) untuk paket menengah.
 */
function uvc_categories() {
	return apply_filters( 'uvc_categories', array(
		'banten'   => array( 'nama' => __( 'Banten & Upakara', 'uvasara-biaya' ), 'ikon' => 'banten', 'porsi' => 15 ),
		'pemuput'  => array( 'nama' => __( 'Sulinggih & Pemangku', 'uvasara-biaya' ), 'ikon' => 'pemuput', 'porsi' => 5 ),
		'catering' => array( 'nama' => __( 'Catering', 'uvasara-biaya' ), 'ikon' => 'catering', 'porsi' => 28 ),
		'dekorasi' => array( 'nama' => __( 'Dekorasi & Tenda', 'uvasara-biaya' ), 'ikon' => 'dekorasi', 'porsi' => 14 ),
		'mua'      => array( 'nama' => __( 'Payas / MUA', 'uvasara-biaya' ), 'ikon' => 'mua', 'porsi' => 9 ),
		'busana'   => array( 'nama' => __( 'Busana Adat', 'uvasara-biaya' ), 'ikon' => 'busana', 'porsi' => 5 ),
		'foto'     => array( 'nama' => __( 'Foto & Video', 'uvasara-biaya' ), 'ikon' => 'foto', 'porsi' => 10 ),
		'hiburan'  => array( 'nama' => __( 'Hiburan Adat', 'uvasara-biaya' ), 'ikon' => 'hiburan', 'porsi' => 5 ),
		'venue'    => array( 'nama' => __( 'Venue & Gedung', 'uvasara-biaya' ), 'ikon' => 'venue', 'porsi' => 4 ),
		'undangan' => array( 'nama' => __( 'Undangan & Suvenir', 'uvasara-biaya' ), 'ikon' => 'undangan', 'porsi' => 3 ),
		'lain'     => array( 'nama' => __( 'Lain-lain', 'uvasara-biaya' ), 'ikon' => 'lain', 'porsi' => 2 ),
	) );
}

/**
 * Paket anggaran awal. Porsi tiap kategori sama; yang berbeda total anggarannya.
 */
function uvc_packages() {
	return apply_filters( 'uvc_packages', array(
		'sederhana' => array( 'nama' => __( 'Sederhana', 'uvasara-biaya' ), 'anggaran' => 50000000, 'tamu' => 150, 'ket' => __( 'Upacara di rumah, ±150 tamu', 'uvasara-biaya' ) ),
		'menengah'  => array( 'nama' => __( 'Menengah', 'uvasara-biaya' ), 'anggaran' => 85000000, 'tamu' => 300, 'ket' => __( 'Upacara & resepsi, ±300 tamu', 'uvasara-biaya' ) ),
		'lengkap'   => array( 'nama' => __( 'Lengkap', 'uvasara-biaya' ), 'anggaran' => 150000000, 'tamu' => 500, 'ket' => __( 'Resepsi di venue, ±500 tamu', 'uvasara-biaya' ) ),
	) );
}

/**
 * Checklist 12 bulan. Butir dengan 'auto' dicentang otomatis dari plugin lain:
 * dewasa (hari baik dipilih), undangan (undangan dibuat), sebar (undangan terbit),
 * kamera (Kamera Tamu aktif).
 */
function uvc_checklist_template() {
	$groups = array(
		'12–9 bulan'     => array(
			array( 'Tentukan Dewasa Ayu (hari baik)', 'dewasa' ),
			array( 'Musyawarah keluarga besar & banjar' ),
			array( 'Tetapkan total anggaran' ),
			array( 'Tentukan lokasi upacara & resepsi' ),
			array( 'Susun perkiraan jumlah tamu' ),
			array( 'Booking sulinggih & pemangku' ),
			array( 'Survei & booking venue' ),
		),
		'8–6 bulan'      => array(
			array( 'Pesan banten ke griya' ),
			array( 'Pilih & booking catering' ),
			array( 'Pilih & booking dekorasi / tenda' ),
			array( 'Booking payas / MUA' ),
			array( 'Booking foto & video' ),
			array( 'Booking hiburan adat (gamelan, tari)' ),
			array( 'DP catering & dekorasi' ),
		),
		'5–3 bulan'      => array(
			array( 'Fitting payas & baju adat' ),
			array( 'Buat undangan digital', 'undangan' ),
			array( 'Susun daftar tamu & link pribadi' ),
			array( 'Pesan suvenir' ),
			array( 'Siapkan seserahan / tegen-tegenan' ),
			array( 'Urus dokumen pernikahan (KTP, KK, surat banjar)' ),
			array( 'Rencanakan prewedding' ),
		),
		'2–1 bulan'      => array(
			array( 'Sebar undangan digital', 'sebar' ),
			array( 'Aktifkan Kamera Tamu untuk hari H', 'kamera' ),
			array( 'Konfirmasi ulang semua vendor' ),
			array( 'Susun rundown upacara & resepsi' ),
			array( 'Tes makanan (food testing)' ),
			array( 'Siapkan amplop & buku tamu' ),
			array( 'Atur transportasi keluarga' ),
		),
		'Minggu terakhir' => array(
			array( 'Pelunasan vendor H-7' ),
			array( 'Gladi bersih bersama sulinggih' ),
			array( 'Cek ulang banten & sarana upacara' ),
			array( 'Siapkan uang punia & sesari' ),
			array( 'Bagikan rundown ke panitia' ),
			array( 'Istirahat cukup & jaga kesehatan' ),
		),
		'Hari H'         => array(
			array( 'Pasang QR Kamera Tamu di meja tamu' ),
			array( 'Serahkan amplop vendor ke penanggung jawab' ),
			array( 'Nikmati hari bahagia' ),
		),
		'Setelah acara'  => array(
			array( 'Urus akta nikah pasca acara' ),
			array( 'Unduh semua foto dari Kamera Tamu' ),
			array( 'Ucapan terima kasih ke keluarga & tamu' ),
			array( 'Tutup pembukuan & arsipkan nota' ),
			array( 'Ulas vendor yang dipakai' ),
			array( 'Klaim cashback vendor partner' ),
		),
	);
	$items = array();
	$n     = 0;
	foreach ( $groups as $bulan => $rows ) {
		foreach ( $rows as $row ) {
			$items[] = array(
				'id'    => 'c' . ( ++$n ),
				'teks'  => $row[0],
				'bulan' => $bulan,
				'done'  => false,
				'auto'  => isset( $row[1] ) ? $row[1] : '',
			);
		}
	}
	return apply_filters( 'uvc_checklist_template', $items );
}

/**
 * Contoh vendor partner untuk direktori. Fiktif; ganti di wp-admin → RAB Pernikahan → Direktori Vendor.
 */
function uvc_sample_vendors() {
	return array(
		array( 'Foto & Video Bali', 'foto', 'Fotografer & videografer', 8500000, 100000 ),
		array( 'Payas Agung MUA', 'mua', 'Make up & payas agung', 7200000, 300000 ),
		array( 'Florist Bali Decor', 'dekorasi', 'Dekorasi & florist', 12000000, 250000 ),
		array( 'Catering Sari Bali', 'catering', 'Catering 300 pax', 24000000, 35000 ),
		array( 'Gamelan Tabuh', 'hiburan', 'Hiburan adat', 4500000, 0 ),
		array( 'Wantilan Puri', 'venue', 'Venue & gedung', 14000000, 0 ),
		array( 'Griya Banten Sari', 'banten', 'Banten pawiwahan lengkap', 12000000, 0 ),
		array( 'Busana Adat Kencana', 'busana', 'Sewa busana adat pengantin', 3500000, 150000 ),
	);
}

/**
 * Contoh hari baik. Wewaran & wuku dihitung otomatis; hari baik tetap perlu dikonfirmasi ke sulinggih/griya.
 */
function uvc_sample_dewasa() {
	return array(
		array( 'tanggal' => '2027-03-06', 'catatan' => __( 'Contoh', 'uvasara-biaya' ) ),
		array( 'tanggal' => '2027-05-21', 'catatan' => __( 'Contoh', 'uvasara-biaya' ) ),
		array( 'tanggal' => '2027-07-18', 'catatan' => __( 'Contoh', 'uvasara-biaya' ) ),
		array( 'tanggal' => '2027-10-09', 'catatan' => __( 'Contoh', 'uvasara-biaya' ) ),
	);
}

function uvc_settings() {
	$s = get_option( 'uvc_settings', array() );
	return wp_parse_args( is_array( $s ) ? $s : array(), array(
		'voucher' => 'UVASARA',
		'dewasa'  => uvc_sample_dewasa(),
	) );
}

/**
 * Daftar hari baik lengkap dengan wewaran & wuku.
 */
function uvc_dewasa_list() {
	$out = array();
	foreach ( (array) uvc_settings()['dewasa'] as $row ) {
		$p = uvc_pawukon( isset( $row['tanggal'] ) ? $row['tanggal'] : '' );
		if ( $p ) {
			$out[] = array_merge( $row, $p );
		}
	}
	usort( $out, function ( $a, $b ) {
		return strcmp( $a['tanggal'], $b['tanggal'] );
	} );
	return $out;
}
