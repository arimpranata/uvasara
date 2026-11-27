<?php
/**
 * Kalender Bali (pawukon): wuku, saptawara, pancawara untuk tanggal Masehi mana pun.
 *
 * Jangkar: Galungan = Buda Kliwon wuku Dungulan = 28 Februari 2024 (hari ke-73 siklus 210 hari,
 * dihitung dari Redite Paing wuku Sinta). Rumus yang sama dipakai di assets/app.js.
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

function uvc_wuku_names() {
	return array( 'Sinta', 'Landep', 'Ukir', 'Kulantir', 'Tolu', 'Gumbreg', 'Wariga', 'Warigadean', 'Julungwangi', 'Sungsang', 'Dungulan', 'Kuningan', 'Langkir', 'Medangsia', 'Pujut', 'Pahang', 'Krulut', 'Merakih', 'Tambir', 'Medangkungan', 'Matal', 'Uye', 'Menail', 'Prangbakat', 'Bala', 'Ugu', 'Wayang', 'Klawu', 'Dukut', 'Watugunung' );
}

function uvc_saptawara_names() {
	return array( 'Redite', 'Soma', 'Anggara', 'Buda', 'Wraspati', 'Sukra', 'Saniscara' );
}

function uvc_pancawara_names() {
	return array( 'Umanis', 'Paing', 'Pon', 'Wage', 'Kliwon' );
}

/**
 * @param string $ymd Tanggal "Y-m-d".
 * @return array{saptawara:string,pancawara:string,wuku:string}|null
 */
function uvc_pawukon( $ymd ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $ymd ) ) {
		return null;
	}
	$anchor = new DateTime( '2024-02-28', new DateTimeZone( 'UTC' ) );
	$day    = new DateTime( $ymd, new DateTimeZone( 'UTC' ) );
	$diff   = (int) round( ( $day->getTimestamp() - $anchor->getTimestamp() ) / DAY_IN_SECONDS );
	$i      = ( ( 73 + $diff ) % 210 + 210 ) % 210;
	return array(
		'saptawara' => uvc_saptawara_names()[ $i % 7 ],
		'pancawara' => uvc_pancawara_names()[ ( $i + 1 ) % 5 ],
		'wuku'      => uvc_wuku_names()[ intdiv( $i, 7 ) ],
	);
}

/* -------------------------------------------------------------------------
 * Wariga lengkap: wewaran, sasih, penanggal/pangelong.
 *
 * Wewaran dihitung dari siklus pawukon 210 hari. Penanggal/pangelong memakai pengalantaka:
 * satu hari lunar maju setiap hari dan ngunaratri (dua hari lunar dalam sehari) setiap 63 hari,
 * dengan jangkar 7 April 2026 (pangelong 5/6 sasih Kedasa). Sasih dihitung dari tilem: tilem
 * Kesanga adalah tilem terdekat ke 17 Maret; bila di antara dua tilem Kesanga ada 13 sasih,
 * sasih ke-3 adalah Mala Jiyestha (nampih). Hasil dicocokkan dengan kalenderbali.com untuk
 * Desember 2025 – Desember 2028: wewaran, sasih, purnama & tilem sama persis.
 * ---------------------------------------------------------------------- */

function uvc_days_from( $ymd, $base ) {
	return (int) round( ( strtotime( $ymd . ' 00:00:00 UTC' ) - strtotime( $base . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS );
}

/** Indeks hari lunar (0–29; 0–14 penanggal 1–15, 15–29 pangelong 1–15) dan apakah ngunaratri. */
function uvc_lunar( $ymd ) {
	$t = uvc_days_from( $ymd, '2026-04-07' );
	$k = (int) floor( $t / 63 );
	return array( ( ( 20 + $t + $k ) % 30 + 30 ) % 30, 0 === ( ( $t % 63 ) + 63 ) % 63 );
}

function uvc_is_tilem( $ymd ) {
	list( $e, $n ) = uvc_lunar( $ymd );
	return 29 === $e || ( $n && 0 === $e );
}

function uvc_kesanga_tilem( $year ) {
	static $cache = array();
	if ( isset( $cache[ $year ] ) ) {
		return $cache[ $year ];
	}
	$best = null;
	for ( $dd = -20; $dd <= 20; $dd++ ) {
		$x = gmdate( 'Y-m-d', strtotime( $year . '-03-17 UTC' ) + $dd * DAY_IN_SECONDS );
		if ( uvc_is_tilem( $x ) && ( null === $best || abs( $dd ) < abs( $best[1] ) ) ) {
			$best = array( $x, $dd );
		}
	}
	return $cache[ $year ] = $best[0];
}

function uvc_sasih( $ymd ) {
	$y  = (int) substr( $ymd, 0, 4 );
	$k0 = uvc_kesanga_tilem( $y );
	if ( $ymd <= $k0 ) {
		$k1 = $k0;
		$k0 = uvc_kesanga_tilem( $y - 1 );
	} else {
		$k1 = uvc_kesanga_tilem( $y + 1 );
	}
	$ends = array();
	for ( $x = strtotime( $k0 . ' UTC' ) + DAY_IN_SECONDS; $x <= strtotime( $k1 . ' UTC' ); $x += DAY_IN_SECONDS ) {
		if ( uvc_is_tilem( gmdate( 'Y-m-d', $x ) ) ) {
			$ends[] = gmdate( 'Y-m-d', $x );
		}
	}
	$names = array( 'Kedasa', 'Jiyestha', 'Sadha', 'Kasa', 'Karo', 'Ketiga', 'Kapat', 'Kelima', 'Kenam', 'Kepitu', 'Kewulu', 'Kesanga' );
	if ( 13 === count( $ends ) ) {
		array_splice( $names, 2, 0, 'Mala Jiyestha' );
	}
	foreach ( $ends as $i => $end ) {
		if ( $ymd <= $end ) {
			return $names[ $i ];
		}
	}
	return '';
}

/**
 * Wariga lengkap untuk satu tanggal.
 *
 * @return array|null
 */
function uvc_wariga( $ymd ) {
	if ( ! preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', (string) $ymd ) ) {
		return null;
	}
	$i  = ( ( 73 + uvc_days_from( $ymd, '2024-02-28' ) ) % 210 + 210 ) % 210;
	$s  = $i % 7;
	$p  = ( $i + 1 ) % 5;
	$us = array( 5, 4, 3, 7, 8, 6, 9 )[ $s ];
	$up = array( 5, 9, 7, 4, 8 )[ $p ];
	$u  = $us + $up;
	$cw = $i < 71 ? $i % 4 : ( $i > 72 ? ( $i - 2 ) % 4 : 2 );
	$aw = $i < 71 ? $i % 8 : ( $i > 72 ? ( $i - 2 ) % 8 : 6 );
	$sw = $i < 4 ? 0 : ( $i - 3 ) % 9;
	list( $e, $ngun ) = uvc_lunar( $ymd );
	$lab = function ( $x ) {
		return $x < 15 ? array( 'Penanggal', $x + 1 ) : array( 'Pangelong', $x - 14 );
	};
	list( $half, $num ) = $lab( $e );
	$prev = $lab( ( $e + 29 ) % 30 );
	$ps   = array( 'Sumur Sinaba', 'Wisesa Segara', 'Bumi Kepetak', 'Satria Wibawa', 'Lebu Katiup Angin', 'Tunggak Semi', 'Bumi Kepetak', 'Sumur Sinaba', 'Wisesa Segara', 'Satria Wirang', 'Wisesa Segara', 'Satria Wirang', 'Satria Wibawa', 'Lebu Katiup Angin', 'Sumur Sinaba', 'Sumur Sinaba', 'Wisesa Segara', 'Bumi Kepetak', 'Satria Wibawa', 'Lebu Katiup Angin', 'Satria Wibawa', 'Lebu Katiup Angin', 'Satria Wirang', 'Tunggak Semi', 'Bumi Kepetak', 'Satria Wirang', 'Tunggak Semi', 'Lebu Katiup Angin', 'Sumur Sinaba', 'Wisesa Segara', 'Bumi Kepetak', 'Satria Wibawa', 'Wisesa Segara', 'Satria Wirang', 'Tunggak Semi' );
	$li   = array( 'Kala Sungsang', 'Gajah', 'Patrem', 'Uluku', 'Lawean', 'Kelapa', 'Dupa', 'Kiriman', 'Lembu', 'Pedati', 'Kuda', 'Yuyu', 'Asu', 'Perahu Sarat', 'Depat', 'Tangis', 'Gajah Mina', 'Lumbung', 'Kartika', 'Tiwa-tiwa', 'Sangkatikel', 'Salah Ukur', 'Bade', 'Kumba', 'Naga', 'Angsa Angrem', 'Bubu Bolong', 'Perahu Pegat', 'Mengelut', 'Udang', 'Begoong', 'Panah', 'Sungenge', 'Puwuh Atarung', 'Rarung Pagelangan' );
	$par  = array( 'Laku Bumi', 'Laku Api', 'Laku Angin', 'Laku Pandita Sakti', 'Aras Tuding', 'Aras Kembang', 'Laku Bintang', 'Laku Bulan', 'Laku Surya', 'Laku Air', 'Laku Bumi', 'Laku Api' );
	return array(
		'saptawara'  => uvc_saptawara_names()[ $s ],
		'pancawara'  => uvc_pancawara_names()[ $p ],
		'wuku'       => uvc_wuku_names()[ intdiv( $i, 7 ) ],
		'ekawara'    => $u % 2 ? 'Luang' : '-',
		'dwiwara'    => $u % 2 ? 'Pepet' : 'Menga',
		'triwara'    => array( 'Pasah', 'Beteng', 'Kajeng' )[ $i % 3 ],
		'caturwara'  => array( 'Sri', 'Laba', 'Jaya', 'Menala' )[ $cw ],
		'sadwara'    => array( 'Tungleh', 'Aryang', 'Urukung', 'Paniron', 'Was', 'Maulu' )[ $i % 6 ],
		'astawara'   => array( 'Sri', 'Indra', 'Guru', 'Yama', 'Ludra', 'Brahma', 'Kala', 'Uma' )[ $aw ],
		'sangawara'  => array( 'Dangu', 'Jangur', 'Gigis', 'Nohan', 'Ogan', 'Erangan', 'Urungan', 'Tulus', 'Dadi' )[ $sw ],
		'dasawara'   => array( 'Pandita', 'Pati', 'Suka', 'Duka', 'Sri', 'Manuh', 'Manusa', 'Raja', 'Dewa', 'Raksasa' )[ $u % 10 ],
		'urip'       => $us . ' + ' . $up . ' = ' . $u,
		'jejepan'    => array( 'Mina', 'Taru', 'Sato', 'Patra', 'Wong', 'Paksi' )[ $i % 6 ],
		'watekmadya' => array( 'Wong', 'Gajah', 'Watu', 'Buta', 'Suku' )[ $u % 5 ],
		'watekalit'  => array( 'Lintah', 'Uler', 'Gajah', 'Lembu' )[ $u % 4 ],
		'pancasuda'  => $ps[ $s * 5 + $p ],
		'lintang'    => $li[ $s * 5 + $p ],
		'pararasan'  => $par[ $u - 7 ],
		'sasih'      => uvc_sasih( $ymd ),
		'penanggal'  => $ngun ? $prev[0] . ' ' . $prev[1] . ' / ' . $half . ' ' . $num : $half . ' ' . $num,
		'ngunaratri' => $ngun,
		'purnama'    => 14 === $e || ( $ngun && 15 === $e ),
		'tilem'      => 29 === $e || ( $ngun && 0 === $e ),
	);
}

/** Tautan ke halaman Ala Ayuning Dewasa kalenderbali.com untuk tanggal tersebut. */
function uvc_kalenderbali_url( $ymd ) {
	list( $y, $m, $d ) = array_map( 'intval', explode( '-', $ymd ) );
	return 'https://kalenderbali.com/ala-ayuning-dewasa/?tg=' . $d . '&bl=' . $m . '&th=' . $y;
}
