<?php
/**
 * Penghubung ke undangan: kunci QR, jadwal acara, tamu.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

const UVK_COOKIE_DAYS = 30;

function uvk_is_invitation( $post ) {
	$post = get_post( $post );
	return $post && in_array( $post->post_type, (array) uvk_opt( 'post_types' ), true );
}

/**
 * Kunci acak per undangan; tanpa kunci ini URL kamera tidak bisa ditebak.
 */
function uvk_key( $post_id ) {
	$key = get_post_meta( $post_id, '_uvk_kunci', true );
	if ( ! $key ) {
		$key = strtolower( wp_generate_password( 10, false ) );
		update_post_meta( $post_id, '_uvk_kunci', $key );
	}
	return $key;
}

function uvk_key_valid( $post_id, $key ) {
	return uvk_is_invitation( $post_id ) && 'publish' === get_post_status( $post_id ) && is_string( $key ) && $key && hash_equals( uvk_key( $post_id ), strtolower( $key ) );
}

function uvk_camera_url( $post_id ) {
	if ( get_option( 'permalink_structure' ) ) {
		return home_url( user_trailingslashit( 'kamera-tamu/' . (int) $post_id . '/' . uvk_key( $post_id ) ) );
	}
	return add_query_arg( array( 'uvk_kamera' => (int) $post_id, 'uvk_k' => uvk_key( $post_id ) ), home_url( '/' ) );
}

/**
 * Ubah nilai tanggal dari plugin undangan menjadi timestamp.
 * Mendukung timestamp, "Y-m-d", "Y-m-d H:i", "Y-m-d\TH:i", "d/m/Y", "d-m-Y H:i", dan teks yang dipahami strtotime.
 *
 * @return array{0:int,1:bool} [timestamp, hanya_tanggal]
 */
function uvk_parse_date( $value ) {
	if ( is_array( $value ) ) {
		$value = reset( $value );
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return array( 0, false );
	}
	if ( ctype_digit( $value ) && strlen( $value ) >= 9 ) {
		return array( (int) $value, false );
	}
	if ( preg_match( '#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})(.*)$#', $value, $m ) ) {
		$value = sprintf( '%04d-%02d-%02d%s', $m[3], $m[2], $m[1], $m[4] );
	}
	$date_only = (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value );
	try {
		$dt = new DateTime( $value, wp_timezone() );
	} catch ( Exception $e ) {
		return array( 0, false );
	}
	return array( $dt->getTimestamp(), $date_only );
}

/**
 * Jendela waktu kamera aktif: [mulai, selesai] (timestamp), atau [0, 0] bila tanpa jadwal.
 */
function uvk_window( $post_id ) {
	// Undangan Digital Bali: tanggal & jam dari tab "Pengaturan Kamera".
	if ( uvk_is_udb( $post_id ) ) {
		return uvk_udb_window( $post_id );
	}
	list( $start, $date_only ) = uvk_parse_date( get_post_meta( $post_id, '_uvk_mulai', true ) );
	list( $end ) = uvk_parse_date( get_post_meta( $post_id, '_uvk_selesai', true ) );

	if ( ! $start && uvk_opt( 'date_key' ) ) {
		list( $start, $date_only ) = uvk_parse_date( get_post_meta( $post_id, uvk_opt( 'date_key' ), true ) );
		if ( uvk_opt( 'end_key' ) ) {
			list( $end ) = uvk_parse_date( get_post_meta( $post_id, uvk_opt( 'end_key' ), true ) );
			// Jam selesai tanpa tanggal ("22:00") dibaca pada hari acara.
			$raw = trim( (string) get_post_meta( $post_id, uvk_opt( 'end_key' ), true ) );
			if ( $start && preg_match( '/^\d{1,2}[:.]\d{2}$/', $raw ) ) {
				$end = ( new DateTime( wp_date( 'Y-m-d', $start ) . ' ' . str_replace( '.', ':', $raw ), wp_timezone() ) )->getTimestamp();
			}
		}
	}
	if ( ! $start ) {
		return array( 0, 0 );
	}
	if ( ! $end || $end <= $start ) {
		$end = $start + ( $date_only ? DAY_IN_SECONDS : (int) uvk_opt( 'duration' ) * HOUR_IN_SECONDS );
	}
	$start -= (int) uvk_opt( 'before_min' ) * MINUTE_IN_SECONDS;
	return array( (int) $start, (int) $end );
}

/**
 * Status kamera: nonaktif | belum | aktif | selesai.
 * Undangan Digital Bali: kamera hanya terbuka pada tanggal yang ditentukan.
 * Jenis undangan lain tanpa jadwal: selalu aktif.
 */
function uvk_state( $post_id ) {
	if ( uvk_is_udb( $post_id ) && ! uvk_udb_enabled( $post_id ) ) {
		return 'nonaktif';
	}
	list( $start, $end ) = uvk_window( $post_id );
	if ( ! $start ) {
		return uvk_is_udb( $post_id ) ? 'nonaktif' : 'aktif';
	}
	$now = time();
	if ( $now < $start ) {
		return 'belum';
	}
	return $now > $end ? 'selesai' : 'aktif';
}

/**
 * Waktu galeri terbuka untuk pengunjung (timestamp); 0 = langsung tampil selama acara.
 */
function uvk_reveal_ts( $post_id ) {
	$live = uvk_is_udb( $post_id ) ? ! empty( uvk_udb_camera( $post_id )['liveGallery'] ) : uvk_opt( 'live_gallery' );
	return $live ? 0 : (int) uvk_window( $post_id )[1];
}

/**
 * Foto hanya terlihat setelah waktu buka. Pengelola undangan selalu melihatnya.
 */
function uvk_gallery_open( $post_id ) {
	$ts = uvk_reveal_ts( $post_id );
	return ! $ts || time() >= $ts || current_user_can( 'edit_post', $post_id );
}

/**
 * Batas laju per alamat IP. @return bool true bila batas terlampaui.
 */
function uvk_rate_limited( $bucket, $max, $window ) {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'uvk_rl_' . md5( $bucket . '|' . $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * Pengelola undangan boleh memotret kapan saja untuk uji coba.
 */
function uvk_can_test( $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

function uvk_frame_text( $post_id ) {
	$text = get_post_meta( $post_id, '_uvk_bingkai', true );
	if ( ! $text && uvk_is_udb( $post_id ) ) {
		$text = uvk_udb_frame_text( $post_id );
	}
	return $text ? $text : html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' );
}

/* -------------------------------------------------------------------------
 * Tamu
 * ---------------------------------------------------------------------- */

function uvk_cookie_name( $post_id ) {
	return 'uvk_tamu_' . (int) $post_id;
}

function uvk_guest( $post_id ) {
	global $wpdb;
	$name = uvk_cookie_name( $post_id );
	if ( empty( $_COOKIE[ $name ] ) && ! empty( $_COOKIE[ 'akt_tamu_' . (int) $post_id ] ) ) {
		$name = 'akt_tamu_' . (int) $post_id; // Tamu yang bergabung saat masih Adsterra Kamera Tamu.
	}
	if ( empty( $_COOKIE[ $name ] ) ) {
		return null;
	}
	$token = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $_COOKIE[ $name ] );
	if ( 32 !== strlen( $token ) ) {
		return null;
	}
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . uvk_table( 'tamu' ) . ' WHERE token = %s AND post_id = %d', $token, $post_id ) ); // phpcs:ignore
}

function uvk_create_guest( $post_id, $nama ) {
	global $wpdb;
	$token = wp_generate_password( 32, false );
	$wpdb->insert( uvk_table( 'tamu' ), array(
		'post_id' => (int) $post_id,
		'token'   => $token,
		'nama'    => $nama,
		'dibuat'  => current_time( 'mysql', true ),
	), array( '%d', '%s', '%s', '%s' ) );

	$_COOKIE[ uvk_cookie_name( $post_id ) ] = $token;
	if ( ! headers_sent() ) {
		setcookie( uvk_cookie_name( $post_id ), $token, array(
			'expires'  => time() + UVK_COOKIE_DAYS * DAY_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
	}
	return uvk_guest( $post_id );
}

function uvk_shots_used( $guest_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . uvk_table( 'foto' ) . ' WHERE tamu_id = %d', $guest_id ) ); // phpcs:ignore
}

function uvk_shots_left( $guest ) {
	return $guest ? max( 0, (int) uvk_opt( 'shots' ) - uvk_shots_used( $guest->id ) ) : (int) uvk_opt( 'shots' );
}

/* -------------------------------------------------------------------------
 * Foto
 * ---------------------------------------------------------------------- */

/**
 * Foto yang tampil di galeri undangan (terbaru dulu).
 *
 * @param int    $post_id ID undangan.
 * @param string $status  'tampil' untuk publik, '' untuk semua (admin).
 */
function uvk_photos( $post_id, $status = 'tampil', $after_id = 0 ) {
	global $wpdb;
	$where = $wpdb->prepare( 'f.post_id = %d AND f.id > %d', $post_id, $after_id );
	if ( $status ) {
		$where .= $wpdb->prepare( ' AND f.status = %s', $status );
	}
	$rows = $wpdb->get_results( 'SELECT f.*, t.nama FROM ' . uvk_table( 'foto' ) . ' f LEFT JOIN ' . uvk_table( 'tamu' ) . " t ON t.id = f.tamu_id WHERE $where ORDER BY f.id DESC LIMIT 500" ); // phpcs:ignore
	return array_values( array_filter( array_map( 'uvk_photo_data', $rows ) ) );
}

function uvk_photo_data( $row ) {
	$full = wp_get_attachment_image_src( $row->attachment_id, 'full' );
	if ( ! $full ) {
		return null;
	}
	$thumb = wp_get_attachment_image_src( $row->attachment_id, 'medium_large' );
	return array(
		'id'     => (int) $row->id,
		'full'   => $full[0],
		'thumb'  => $thumb ? $thumb[0] : $full[0],
		'w'      => (int) $full[1],
		'h'      => (int) $full[2],
		'nama'   => (string) $row->nama,
		'jam'    => wp_date( 'H:i', strtotime( $row->dibuat . ' UTC' ) ),
		'status' => $row->status,
	);
}

/**
 * Zona waktu tampilan: zona undangan (WIB/WITA/WIT) untuk Undangan Digital Bali,
 * selain itu zona situs. @return array{0:DateTimeZone,1:string}
 */
function uvk_tz( $post_id ) {
	if ( uvk_is_udb( $post_id ) ) {
		$d       = uvk_udb_data( $post_id );
		$label   = isset( $d['event']['timezone'] ) ? $d['event']['timezone'] : 'WITA';
		$offsets = array( 'WIB' => '+07:00', 'WITA' => '+08:00', 'WIT' => '+09:00' );
		return array( new DateTimeZone( isset( $offsets[ $label ] ) ? $offsets[ $label ] : '+08:00' ), isset( $offsets[ $label ] ) ? $label : 'WITA' );
	}
	return array( wp_timezone(), '' );
}

/**
 * Format waktu dalam zona undangan; jam diberi label zona (mis. "18:00 WITA").
 */
function uvk_fmt( $post_id, $ts, $format ) {
	list( $tz, $label ) = uvk_tz( $post_id );
	$out = wp_date( $format, $ts, $tz );
	return ( $label && preg_match( '/[GHgh]/', $format ) ) ? $out . ' ' . $label : $out;
}
