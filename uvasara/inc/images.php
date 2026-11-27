<?php
/**
 * Foto jenis acara dari tema.
 *
 * Plugin Undangan Digital Bali membentuk URL foto sebagai UDB_URL . 'assets/' . $gambar.
 * Tema mengganti beberapa foto bawaan plugin dengan foto subjek Indonesia/Bali yang
 * ada di assets/img/types/, tanpa mengubah berkas plugin: nilai `gambar` (dan `hero`)
 * diisi path relatif dari folder assets plugin ke folder tema.
 *
 * @package Uvasara
 */

defined( 'ABSPATH' ) || exit;

/** Path relatif dari $from_url (folder) ke $to_url, atau '' bila beda host. */
function uvasara_relative_url( $from_url, $to_url ) {
	$a = wp_parse_url( $from_url );
	$b = wp_parse_url( $to_url );
	if ( empty( $a['host'] ) || empty( $b['host'] ) || strtolower( $a['host'] ) !== strtolower( $b['host'] ) || ( $a['port'] ?? '' ) !== ( $b['port'] ?? '' ) ) {
		return '';
	}
	$from = array_values( array_filter( explode( '/', $a['path'] ?? '' ), 'strlen' ) );
	$to   = array_values( array_filter( explode( '/', $b['path'] ?? '' ), 'strlen' ) );
	$i    = 0;
	while ( $i < count( $from ) && $i < count( $to ) - 1 && $from[ $i ] === $to[ $i ] ) {
		++$i;
	}
	return str_repeat( '../', count( $from ) - $i ) . implode( '/', array_slice( $to, $i ) );
}

/** Ganti foto jenis acara bawaan plugin dengan foto tema bila berkasnya ada. */
function uvasara_type_images( $types ) {
	if ( ! defined( 'UDB_URL' ) ) {
		return $types;
	}
	$base = UDB_URL . 'assets/';
	foreach ( array( 'wiwaha', 'otonan', 'ulang-tahun', 'sweet-sixteen', 'graduation', 'grand-opening', 'product-launching', 'exhibition', 'rapat' ) as $key ) {
		if ( ! isset( $types[ $key ] ) || ! file_exists( get_template_directory() . '/assets/img/types/' . $key . '.jpg' ) ) {
			continue;
		}
		$rel = uvasara_relative_url( $base, get_template_directory_uri() . '/assets/img/types/' . $key . '.jpg' );
		if ( '' === $rel ) {
			continue;
		}
		$rel .= '?v=' . filemtime( get_template_directory() . '/assets/img/types/' . $key . '.jpg' );
		$types[ $key ]['gambar'] = $rel;
		if ( ! empty( $types[ $key ]['hero'] ) ) {
			$types[ $key ]['hero'] = $rel;
		}
	}
	return $types;
}
add_filter( 'udb_types', 'uvasara_type_images', 30 );
