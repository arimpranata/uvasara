<?php
/**
 * REST API: gabung, status, unggah foto, galeri, moderasi.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	$id = '(?P<id>\d+)';

	register_rest_route( 'uvk/v1', "/kamera/$id/status", array(
		'methods'             => 'GET',
		'callback'            => 'uvk_rest_status',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'uvk/v1', "/kamera/$id/gabung", array(
		'methods'             => 'POST',
		'callback'            => 'uvk_rest_join',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'uvk/v1', "/kamera/$id/foto", array(
		'methods'             => 'POST',
		'callback'            => 'uvk_rest_upload',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'uvk/v1', "/galeri/$id", array(
		'methods'             => 'GET',
		'callback'            => 'uvk_rest_gallery',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'uvk/v1', '/foto/(?P<foto>\d+)', array(
		'methods'             => 'POST',
		'callback'            => 'uvk_rest_moderate',
		'permission_callback' => function ( WP_REST_Request $req ) {
			$row = uvk_photo_row( (int) $req['foto'] );
			return $row && current_user_can( 'edit_post', $row->post_id );
		},
	) );
} );

function uvk_error( $code, $message, $status ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

/**
 * Validasi undangan + kunci QR dari permintaan.
 */
function uvk_rest_invitation( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	if ( ! uvk_key_valid( $id, (string) $req->get_param( 'k' ) ) ) {
		return uvk_error( 'uvk_qr', __( 'QR tidak dikenali. Pindai ulang QR dari undangan.', 'uvasara-kamera' ), 404 );
	}
	return $id;
}

function uvk_state_payload( $id ) {
	$guest = uvk_guest( $id );
	list( $start, $end ) = uvk_window( $id );
	return array(
		'status'  => uvk_state( $id ),
		'uji'     => uvk_can_test( $id ),
		'mulai'   => $start * 1000,
		'selesai' => $end * 1000,
		'nama'    => $guest ? $guest->nama : '',
		'sisa'    => uvk_shots_left( $guest ),
		'jatah'   => (int) uvk_opt( 'shots' ),
	);
}

function uvk_rest_status( WP_REST_Request $req ) {
	$id = uvk_rest_invitation( $req );
	return is_wp_error( $id ) ? $id : uvk_state_payload( $id );
}

function uvk_rest_join( WP_REST_Request $req ) {
	$id = uvk_rest_invitation( $req );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$nama = mb_substr( trim( sanitize_text_field( (string) $req->get_param( 'nama' ) ) ), 0, 60 );
	if ( '' === $nama ) {
		return uvk_error( 'uvk_nama', __( 'Tuliskan namamu dulu, ya.', 'uvasara-kamera' ), 400 );
	}
	if ( ! uvk_guest( $id ) ) {
		global $wpdb;
		// Satu wifi acara bisa dipakai banyak tamu, jadi batas per IP dibuat longgar.
		if ( uvk_rate_limited( 'gabung' . $id, 120, 10 * MINUTE_IN_SECONDS ) ) {
			return uvk_error( 'uvk_cepat', __( 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.', 'uvasara-kamera' ), 429 );
		}
		$tamu = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . uvk_table( 'tamu' ) . ' WHERE post_id = %d', $id ) ); // phpcs:ignore
		if ( $tamu >= (int) uvk_opt( 'max_tamu' ) ) {
			return uvk_error( 'uvk_penuh', __( 'Kuota tamu kamera untuk acara ini sudah penuh.', 'uvasara-kamera' ), 403 );
		}
		uvk_create_guest( $id, $nama );
	}
	return uvk_state_payload( $id );
}

function uvk_rest_upload( WP_REST_Request $req ) {
	global $wpdb;
	$id = uvk_rest_invitation( $req );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$guest = uvk_guest( $id );
	if ( ! $guest ) {
		return uvk_error( 'uvk_tamu', __( 'Tuliskan namamu dulu sebelum memotret.', 'uvasara-kamera' ), 401 );
	}
	$state = uvk_state( $id );
	if ( 'aktif' !== $state && ! uvk_can_test( $id ) ) {
		$messages = array(
			'belum'    => __( 'Kamera baru bisa dibuka pada tanggal yang ditentukan.', 'uvasara-kamera' ),
			'selesai'  => __( 'Waktu memotret sudah usai. Suksma!', 'uvasara-kamera' ),
			'nonaktif' => __( 'Kamera tamu tidak diaktifkan untuk undangan ini.', 'uvasara-kamera' ),
		);
		return uvk_error( 'uvk_waktu', $messages[ $state ], 403 );
	}
	if ( uvk_shots_left( $guest ) < 1 ) {
		return uvk_error( 'uvk_habis', __( 'Jatah fotomu sudah habis. Suksma!', 'uvasara-kamera' ), 429 );
	}

	if ( uvk_rate_limited( 'foto' . $guest->id, 30, 5 * MINUTE_IN_SECONDS ) ) {
		return uvk_error( 'uvk_cepat', __( 'Terlalu banyak unggahan. Tunggu sebentar, ya.', 'uvasara-kamera' ), 429 );
	}
	$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . uvk_table( 'foto' ) . ' WHERE post_id = %d', $id ) ); // phpcs:ignore
	if ( $total >= (int) uvk_opt( 'max_foto' ) ) {
		return uvk_error( 'uvk_penuh', __( 'Kuota foto untuk acara ini sudah penuh.', 'uvasara-kamera' ), 403 );
	}

	$files = $req->get_file_params();
	if ( empty( $files['foto'] ) || UPLOAD_ERR_OK !== $files['foto']['error'] ) {
		return uvk_error( 'uvk_file', __( 'Foto tidak terkirim. Coba lagi.', 'uvasara-kamera' ), 400 );
	}
	if ( $files['foto']['size'] > 12 * MB_IN_BYTES ) {
		return uvk_error( 'uvk_besar', __( 'Ukuran foto terlalu besar.', 'uvasara-kamera' ), 413 );
	}
	$check = wp_check_filetype_and_ext( $files['foto']['tmp_name'], $files['foto']['name'] );
	if ( ! in_array( $check['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return uvk_error( 'uvk_jenis', __( 'Jenis berkas tidak didukung.', 'uvasara-kamera' ), 415 );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	if ( ! uvk_clean_image( $files['foto']['tmp_name'], $check['type'] ) ) {
		return uvk_error( 'uvk_jenis', __( 'Jenis berkas tidak didukung.', 'uvasara-kamera' ), 415 );
	}
	clearstatcache();
	$files['foto']['size']  = filesize( $files['foto']['tmp_name'] );
	$_FILES['foto']         = $files['foto'];
	$_FILES['foto']['name'] = 'foto-' . wp_generate_password( 20, false ) . '.jpg'; // Nama acak: alamat foto tidak bisa ditebak.

	$attachment_id = media_handle_upload( 'foto', $id, array(
		/* translators: %s: guest name */
		'post_title'  => sprintf( __( 'Foto dari %s', 'uvasara-kamera' ), $guest->nama ),
		'post_author' => (int) get_post_field( 'post_author', $id ),
		'post_name'   => 'foto-' . strtolower( wp_generate_password( 12, false ) ), // Nama tamu tidak masuk ke URL.
	), array( 'test_form' => false ) );

	if ( is_wp_error( $attachment_id ) ) {
		return uvk_error( 'uvk_simpan', $attachment_id->get_error_message(), 500 );
	}
	update_post_meta( $attachment_id, '_uvk_tamu', (int) $guest->id );

	$wpdb->insert( uvk_table( 'foto' ), array(
		'post_id'       => $id,
		'tamu_id'       => (int) $guest->id,
		'attachment_id' => (int) $attachment_id,
		'status'        => uvk_opt( 'moderation' ) ? 'tunggu' : 'tampil',
		'dibuat'        => current_time( 'mysql', true ),
	), array( '%d', '%d', '%d', '%s', '%s' ) );

	do_action( 'uvk_photo_saved', (int) $wpdb->insert_id, $id, $guest );

	return array(
		'ok'     => true,
		'sisa'   => uvk_shots_left( $guest ),
		'tunggu' => (bool) uvk_opt( 'moderation' ),
		'terbuka' => uvk_gallery_open( $id ),
	);
}

/**
 * Tulis ulang foto sebagai JPEG tanpa metadata (lokasi GPS, perangkat), sisi terpanjang 2048 px.
 * Diubah di tempat agar berkas unggahan tetap sah bagi media_handle_upload().
 */
function uvk_clean_image( $path, $type ) {
	$editor = wp_get_image_editor( $path );
	if ( is_wp_error( $editor ) ) {
		if ( 'image/jpeg' !== $type ) {
			return false;
		}
	} else {
		$editor->maybe_exif_rotate();
		$size = $editor->get_size();
		if ( max( $size['width'], $size['height'] ) > 2048 ) {
			$editor->resize( 2048, 2048, false );
		}
		$editor->set_quality( 88 );
		$saved = $editor->save( $path . '-bersih.jpg', 'image/jpeg' );
		if ( is_wp_error( $saved ) ) {
			return false;
		}
		copy( $saved['path'], $path );
		wp_delete_file( $saved['path'] );
	}
	$data = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( "\xFF\xD8" !== substr( $data, 0, 2 ) ) {
		return false;
	}
	$out = "\xFF\xD8";
	$i   = 2;
	$n   = strlen( $data );
	while ( $i + 4 <= $n && "\xFF" === $data[ $i ] && 0xDA !== ord( $data[ $i + 1 ] ) ) {
		$len = unpack( 'n', substr( $data, $i + 2, 2 ) )[1];
		if ( ! in_array( ord( $data[ $i + 1 ] ), array( 0xE1, 0xED, 0xFE ), true ) ) { // EXIF/XMP, IPTC, komentar.
			$out .= substr( $data, $i, $len + 2 );
		}
		$i += $len + 2;
	}
	return false !== file_put_contents( $path, $out . substr( $data, $i ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

function uvk_rest_gallery( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	if ( ! uvk_is_invitation( $id ) || ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'edit_post', $id ) ) ) {
		return uvk_error( 'uvk_404', __( 'Undangan tidak ditemukan.', 'uvasara-kamera' ), 404 );
	}
	if ( ! uvk_gallery_open( $id ) ) {
		return array( 'foto' => array(), 'terkunci' => true, 'buka' => uvk_reveal_ts( $id ) * 1000 );
	}
	return array( 'foto' => uvk_photos( $id, 'tampil', (int) $req->get_param( 'setelah' ) ) );
}

/*
 * Foto tamu tidak boleh terbuka lewat jalur umum WordPress: REST media dan halaman lampiran
 * akan melewati jadwal buka galeri.
 */
add_filter( 'rest_attachment_query', function ( $args ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		$args['meta_query']   = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array();
		$args['meta_query'][] = array( 'key' => '_uvk_tamu', 'compare' => 'NOT EXISTS' );
	}
	return $args;
} );

add_filter( 'rest_prepare_attachment', function ( $response, $post ) {
	if ( get_post_meta( $post->ID, '_uvk_tamu', true ) && ! current_user_can( 'edit_post', $post->ID ) ) {
		return uvk_error( 'rest_post_invalid_id', __( 'Tidak ditemukan.', 'uvasara-kamera' ), 404 );
	}
	return $response;
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( is_attachment() && get_post_meta( get_queried_object_id(), '_uvk_tamu', true ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 1 );

function uvk_photo_row( $foto_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . uvk_table( 'foto' ) . ' WHERE id = %d', $foto_id ) ); // phpcs:ignore
}

/**
 * Admin: status = tampil | sembunyi | hapus.
 */
function uvk_rest_moderate( WP_REST_Request $req ) {
	global $wpdb;
	$row    = uvk_photo_row( (int) $req['foto'] );
	$status = sanitize_key( (string) $req->get_param( 'status' ) );
	if ( 'hapus' === $status ) {
		wp_delete_attachment( $row->attachment_id, true ); // Juga menghapus baris foto (lihat install.php).
		$wpdb->delete( uvk_table( 'foto' ), array( 'id' => $row->id ), array( '%d' ) );
		return array( 'ok' => true, 'status' => 'hapus' );
	}
	if ( ! in_array( $status, array( 'tampil', 'sembunyi' ), true ) ) {
		return uvk_error( 'uvk_status', __( 'Status tidak dikenal.', 'uvasara-kamera' ), 400 );
	}
	$wpdb->update( uvk_table( 'foto' ), array( 'status' => $status ), array( 'id' => $row->id ), array( '%s' ), array( '%d' ) );
	return array( 'ok' => true, 'status' => $status );
}
