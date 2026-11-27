<?php
/**
 * Album acara: tamu bergabung lewat QR, memotret dari peramban,
 * gambar tersingkap bersamaan sesuai jadwal.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

const UVASARA_COOKIE_DAYS = 60;

/**
 * Film presets. Visual recipes live in assets/js/album.js.
 */
function uvasara_presets() {
	return array(
		'kamasan' => array( 'name' => 'Kamasan', 'desc' => __( 'Hangat dan bersahaja seperti lukisan wayang Kamasan.', 'uvasara' ) ),
		'prada'   => array( 'name' => 'Prada', 'desc' => __( 'Kilau keemasan, cocok untuk pawiwahan.', 'uvasara' ) ),
		'batuan'  => array( 'name' => 'Batuan', 'desc' => __( 'Hitam-putih bertekstur, seperti goresan tinta.', 'uvasara' ) ),
		'kelir'   => array( 'name' => 'Kelir', 'desc' => __( 'Kontras dramatis bak bayang di balik layar wayang.', 'uvasara' ) ),
		'segara'  => array( 'name' => 'Segara', 'desc' => __( 'Sejuk kebiruan, untuk acara di tepi pantai.', 'uvasara' ) ),
		'senja'   => array( 'name' => 'Senja Ubud', 'desc' => __( 'Lembut dan pudar, jingga keunguan.', 'uvasara' ) ),
	);
}

add_action( 'init', function () {
	register_post_type( 'uvasara_album', array(
		'labels'        => array(
			'name'          => __( 'Album Acara', 'uvasara' ),
			'singular_name' => __( 'Album', 'uvasara' ),
			'add_new_item'  => __( 'Buat Album', 'uvasara' ),
			'edit_item'     => __( 'Atur Album', 'uvasara' ),
			'all_items'     => __( 'Semua Album', 'uvasara' ),
		),
		'public'              => true,
		'exclude_from_search' => true,
		'has_archive'         => false,
		'rewrite'             => array( 'slug' => 'album', 'with_front' => false ),
		'menu_icon'           => 'dashicons-camera-alt',
		'supports'            => array( 'title', 'thumbnail', 'author' ),
		'show_in_rest'        => false,
	) );
} );

add_action( 'after_switch_theme', 'flush_rewrite_rules' );

// Album pages must never be indexed.
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_singular( 'uvasara_album' ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	unset( $types['uvasara_album'], $types['uvasara_kisah'], $types['uvasara_faq'] );
	return $types;
} );

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function uvasara_album_settings( $id ) {
	$get = function ( $key, $default = '' ) use ( $id ) {
		$v = get_post_meta( $id, '_uvs_' . $key, true );
		return '' === $v ? $default : $v;
	};
	return array(
		'event_start' => $get( 'event_start' ),
		'event_end'   => $get( 'event_end' ),
		'reveal'      => $get( 'reveal', 'after' ),
		'reveal_at'   => $get( 'reveal_at' ),
		'preset'      => $get( 'preset', 'kamasan' ),
		'preset_free' => (bool) $get( 'preset_free', 0 ),
		'max_guests'  => (int) $get( 'max_guests', 5 ),
		'shots'       => (int) $get( 'shots', 24 ),
		'frame'       => (bool) $get( 'frame', 1 ),
		'frame_text'  => $get( 'frame_text', get_the_title( $id ) ),
		'access_code' => $get( 'access_code' ),
	);
}

/**
 * Save album settings from a request array (admin or front-end form).
 */
function uvasara_album_save_settings( $id, array $src, $allow_quota = false ) {
	$presets = uvasara_presets();
	$map     = array(
		'event_start' => 'sanitize_text_field',
		'event_end'   => 'sanitize_text_field',
		'reveal_at'   => 'sanitize_text_field',
		'frame_text'  => 'sanitize_text_field',
		'access_code' => 'sanitize_text_field',
	);
	foreach ( $map as $key => $fn ) {
		if ( isset( $src[ 'uvs_' . $key ] ) ) {
			update_post_meta( $id, '_uvs_' . $key, call_user_func( $fn, wp_unslash( $src[ 'uvs_' . $key ] ) ) );
		}
	}
	if ( isset( $src['uvs_reveal'] ) && in_array( $src['uvs_reveal'], array( 'live', 'after', 'custom' ), true ) ) {
		update_post_meta( $id, '_uvs_reveal', $src['uvs_reveal'] );
	}
	if ( isset( $src['uvs_preset'] ) && isset( $presets[ $src['uvs_preset'] ] ) ) {
		update_post_meta( $id, '_uvs_preset', $src['uvs_preset'] );
	}
	if ( isset( $src['uvs_shots'] ) ) {
		update_post_meta( $id, '_uvs_shots', max( 1, min( 200, absint( $src['uvs_shots'] ) ) ) );
	}
	update_post_meta( $id, '_uvs_preset_free', empty( $src['uvs_preset_free'] ) ? 0 : 1 );
	update_post_meta( $id, '_uvs_frame', empty( $src['uvs_frame'] ) ? 0 : 1 );

	if ( $allow_quota && isset( $src['uvs_max_guests'] ) ) {
		update_post_meta( $id, '_uvs_max_guests', absint( $src['uvs_max_guests'] ) );
	}
}

/**
 * Timestamp when photos become visible to everyone. 0 = already visible (live).
 */
function uvasara_album_reveal_ts( $id ) {
	$s = uvasara_album_settings( $id );
	if ( 'live' === $s['reveal'] ) {
		return 0;
	}
	$when = 'custom' === $s['reveal'] ? $s['reveal_at'] : ( $s['event_end'] ? $s['event_end'] : $s['event_start'] );
	if ( ! $when ) {
		return 0;
	}
	$ts = strtotime( get_gmt_from_date( $when ) . ' UTC' );
	if ( 'after' === $s['reveal'] && ! $s['event_end'] ) {
		$ts += DAY_IN_SECONDS / 2;
	}
	return $ts ? $ts : 0;
}

function uvasara_album_is_revealed( $id ) {
	return time() >= uvasara_album_reveal_ts( $id );
}

function uvasara_album_is_owner( $id, $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : $user_id;
	if ( ! $user_id ) {
		return false;
	}
	return (int) get_post_field( 'post_author', $id ) === (int) $user_id || user_can( $user_id, 'edit_others_posts' );
}

/* -------------------------------------------------------------------------
 * Guests & access
 * ---------------------------------------------------------------------- */

function uvasara_cookie_name( $type, $id ) {
	return 'uvs_' . $type . '_' . (int) $id;
}

function uvasara_set_cookie( $name, $value ) {
	$_COOKIE[ $name ] = $value;
	if ( headers_sent() ) {
		return;
	}
	setcookie( $name, $value, array(
		'expires'  => time() + UVASARA_COOKIE_DAYS * DAY_IN_SECONDS,
		'path'     => COOKIEPATH ? COOKIEPATH : '/',
		'domain'   => COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	) );
}

function uvasara_album_has_access( $id ) {
	$code = uvasara_album_settings( $id )['access_code'];
	if ( ! $code || uvasara_album_is_owner( $id ) ) {
		return true;
	}
	$cookie = uvasara_cookie_name( 'akses', $id );
	return isset( $_COOKIE[ $cookie ] ) && hash_equals( wp_hash( $id . '|' . $code ), (string) $_COOKIE[ $cookie ] );
}

/**
 * Current guest for this album: array( token, name ) or null.
 */
function uvasara_album_guest( $id ) {
	$cookie = uvasara_cookie_name( 'tamu', $id );
	if ( empty( $_COOKIE[ $cookie ] ) && ! empty( $_COOKIE[ 'mk_tamu_' . (int) $id ] ) ) {
		$cookie = 'mk_tamu_' . (int) $id; // Cookie tamu dari versi sebelum 1.6.0.
	}
	if ( empty( $_COOKIE[ $cookie ] ) ) {
		return null;
	}
	$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $_COOKIE[ $cookie ] );
	$name  = $token ? get_post_meta( $id, '_uvs_guest_' . $token, true ) : '';
	return $name ? array( 'token' => $token, 'name' => $name ) : null;
}

function uvasara_album_guest_count( $id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s",
		$id,
		$wpdb->esc_like( '_uvs_guest_' ) . '%'
	) );
}

function uvasara_album_photo_ids( $id, $guest_token = '' ) {
	$args = array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_parent'    => $id,
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'meta_key'       => '_uvs_guest',
	);
	if ( $guest_token ) {
		$args['meta_value'] = $guest_token;
	}
	return get_posts( $args );
}

function uvasara_album_remaining( $id, $guest ) {
	if ( ! $guest ) {
		return 0;
	}
	return max( 0, uvasara_album_settings( $id )['shots'] - count( uvasara_album_photo_ids( $id, $guest['token'] ) ) );
}

/**
 * Handle access-code and join forms posted to the album page.
 */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'uvasara_album' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	$id     = get_queried_object_id();
	$action = isset( $_POST['uvs_action'] ) ? sanitize_key( $_POST['uvs_action'] ) : '';
	$back   = get_permalink( $id );

	if ( ! isset( $_POST['_uvs_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_uvs_nonce'] ), 'uvasara_album_' . $id ) ) {
		wp_safe_redirect( add_query_arg( 'galat', 'sesi', $back ) );
		exit;
	}

	if ( 'akses' === $action ) {
		$code  = uvasara_album_settings( $id )['access_code'];
		$given = isset( $_POST['uvs_code'] ) ? sanitize_text_field( wp_unslash( $_POST['uvs_code'] ) ) : '';
		if ( $code && hash_equals( strtolower( $code ), strtolower( $given ) ) ) {
			uvasara_set_cookie( uvasara_cookie_name( 'akses', $id ), wp_hash( $id . '|' . $code ) );
			wp_safe_redirect( $back );
		} else {
			wp_safe_redirect( add_query_arg( 'galat', 'kode', $back ) );
		}
		exit;
	}

	if ( 'gabung' === $action && uvasara_album_has_access( $id ) ) {
		$name = isset( $_POST['uvs_name'] ) ? sanitize_text_field( wp_unslash( $_POST['uvs_name'] ) ) : '';
		$name = mb_substr( trim( $name ), 0, 40 );
		if ( '' === $name ) {
			wp_safe_redirect( add_query_arg( 'galat', 'nama', $back ) );
			exit;
		}
		if ( uvasara_album_guest( $id ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$max = uvasara_album_settings( $id )['max_guests'];
		if ( $max > 0 && uvasara_album_guest_count( $id ) >= $max ) {
			wp_safe_redirect( add_query_arg( 'galat', 'penuh', $back ) );
			exit;
		}
		$token = wp_generate_password( 24, false );
		add_post_meta( $id, '_uvs_guest_' . $token, $name, true );
		uvasara_set_cookie( uvasara_cookie_name( 'tamu', $id ), $token );
		wp_safe_redirect( add_query_arg( 'sambut', 1, $back ) );
		exit;
	}

	if ( 'ucapan' === $action && uvasara_album_has_access( $id ) ) {
		$guest = uvasara_album_guest( $id );
		$text  = isset( $_POST['uvs_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['uvs_message'] ) ) : '';
		$text  = mb_substr( trim( $text ), 0, 500 );
		if ( ! $guest && ! uvasara_album_is_owner( $id ) ) {
			wp_safe_redirect( $back . '#doa-restu' );
			exit;
		}
		if ( '' === $text ) {
			wp_safe_redirect( add_query_arg( 'galat', 'ucapan', $back ) . '#doa-restu' );
			exit;
		}
		wp_insert_comment( array(
			'comment_post_ID'  => $id,
			'comment_author'   => $guest ? $guest['name'] : wp_get_current_user()->display_name,
			'comment_content'  => $text,
			'comment_type'     => 'uvasara_doa',
			'comment_approved' => 1,
			'user_id'          => get_current_user_id(),
			'comment_meta'     => $guest ? array( '_uvs_guest' => $guest['token'] ) : array(),
		) );
		wp_safe_redirect( $back . '#doa-restu' );
		exit;
	}
} );

/**
 * Guestbook ("doa restu") messages for an album.
 */
function uvasara_album_wishes( $id ) {
	return get_comments( array(
		'post_id' => $id,
		'type'    => 'uvasara_doa',
		'status'  => 'approve',
		'order'   => 'DESC',
		'number'  => 100,
	) );
}

/* -------------------------------------------------------------------------
 * REST: upload & list photos
 * ---------------------------------------------------------------------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'uvasara/v1', '/album/(?P<id>\d+)/foto', array(
		array(
			'methods'             => 'POST',
			'callback'            => 'uvasara_rest_upload',
			'permission_callback' => '__return_true',
		),
		array(
			'methods'             => 'GET',
			'callback'            => 'uvasara_rest_list',
			'permission_callback' => '__return_true',
		),
	) );
} );

function uvasara_rest_album( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	if ( 'uvasara_album' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return new WP_Error( 'uvasara_404', __( 'Album tidak ditemukan.', 'uvasara' ), array( 'status' => 404 ) );
	}
	if ( ! uvasara_album_has_access( $id ) ) {
		return new WP_Error( 'uvasara_akses', __( 'Album ini dikunci.', 'uvasara' ), array( 'status' => 403 ) );
	}
	return $id;
}

function uvasara_rest_upload( WP_REST_Request $req ) {
	$id = uvasara_rest_album( $req );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$guest = uvasara_album_guest( $id );
	if ( ! $guest ) {
		return new WP_Error( 'uvasara_tamu', __( 'Silakan bergabung ke album terlebih dahulu.', 'uvasara' ), array( 'status' => 401 ) );
	}
	if ( uvasara_rate_limited( 'foto' . $id . $guest['token'], 30, 5 * MINUTE_IN_SECONDS ) ) {
		return new WP_Error( 'uvasara_cepat', __( 'Terlalu banyak unggahan. Tunggu sebentar, ya.', 'uvasara' ), array( 'status' => 429 ) );
	}
	if ( uvasara_album_remaining( $id, $guest ) < 1 ) {
		return new WP_Error( 'uvasara_habis', __( 'Jatah jepretanmu sudah habis. Suksma!', 'uvasara' ), array( 'status' => 429 ) );
	}

	$files = $req->get_file_params();
	if ( empty( $files['foto'] ) || UPLOAD_ERR_OK !== $files['foto']['error'] ) {
		return new WP_Error( 'uvasara_file', __( 'Gambar tidak terkirim.', 'uvasara' ), array( 'status' => 400 ) );
	}
	if ( $files['foto']['size'] > 12 * MB_IN_BYTES ) {
		return new WP_Error( 'uvasara_besar', __( 'Ukuran gambar terlalu besar.', 'uvasara' ), array( 'status' => 413 ) );
	}
	$check = wp_check_filetype_and_ext( $files['foto']['tmp_name'], $files['foto']['name'] );
	if ( ! in_array( $check['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return new WP_Error( 'uvasara_jenis', __( 'Jenis berkas tidak didukung.', 'uvasara' ), array( 'status' => 415 ) );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	if ( ! uvasara_clean_image( $files['foto']['tmp_name'], $check['type'] ) ) {
		return new WP_Error( 'uvasara_jenis', __( 'Jenis berkas tidak didukung.', 'uvasara' ), array( 'status' => 415 ) );
	}
	clearstatcache();
	$files['foto']['size']  = filesize( $files['foto']['tmp_name'] );
	$_FILES['foto']         = $files['foto'];
	$_FILES['foto']['name'] = 'foto-' . wp_generate_password( 20, false ) . '.jpg'; // Nama acak: alamat foto tidak bisa ditebak.

	$attachment_id = media_handle_upload( 'foto', $id, array(
		'post_title'  => $guest['name'],
		'post_author' => (int) get_post_field( 'post_author', $id ),
		'post_name'   => 'foto-' . strtolower( wp_generate_password( 12, false ) ), // Nama tamu tidak masuk ke URL.
	), array( 'test_form' => false ) );

	if ( is_wp_error( $attachment_id ) ) {
		return new WP_Error( 'uvasara_simpan', $attachment_id->get_error_message(), array( 'status' => 500 ) );
	}

	update_post_meta( $attachment_id, '_uvs_guest', $guest['token'] );
	update_post_meta( $attachment_id, '_uvs_guest_name', $guest['name'] );
	$preset = isset( $req['preset'] ) ? sanitize_key( $req['preset'] ) : '';
	if ( $preset && isset( uvasara_presets()[ $preset ] ) ) {
		update_post_meta( $attachment_id, '_uvs_preset', $preset );
	}

	return array(
		'ok'        => true,
		'remaining' => uvasara_album_remaining( $id, $guest ),
		'photo'     => uvasara_album_is_revealed( $id ) ? uvasara_photo_data( $attachment_id ) : null,
	);
}

/**
 * Batas laju per alamat IP. @return bool true bila batas terlampaui.
 */
function uvasara_rate_limited( $bucket, $max, $window ) {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'uvasara_rl_' . md5( $bucket . '|' . $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * Tulis ulang foto sebagai JPEG tanpa metadata (lokasi GPS, perangkat), sisi terpanjang 2048 px.
 * Diubah di tempat agar berkas unggahan tetap sah bagi media_handle_upload().
 */
function uvasara_clean_image( $path, $type ) {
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

/*
 * Foto tamu tidak boleh terbuka lewat jalur umum WordPress: REST media dan halaman lampiran
 * akan membocorkan foto sebelum album tersingkap.
 */
add_filter( 'rest_attachment_query', function ( $args ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		$args['meta_query']   = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array();
		$args['meta_query'][] = array( 'key' => '_uvs_guest', 'compare' => 'NOT EXISTS' );
	}
	return $args;
} );

add_filter( 'rest_prepare_attachment', function ( $response, $post ) {
	if ( get_post_meta( $post->ID, '_uvs_guest', true ) && ! current_user_can( 'edit_post', $post->ID ) ) {
		return new WP_Error( 'rest_post_invalid_id', __( 'Tidak ditemukan.', 'uvasara' ), array( 'status' => 404 ) );
	}
	return $response;
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( is_attachment() && get_post_meta( get_queried_object_id(), '_uvs_guest', true ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 1 );

function uvasara_rest_list( WP_REST_Request $req ) {
	$id = uvasara_rest_album( $req );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( ! uvasara_album_is_revealed( $id ) && ! uvasara_album_is_owner( $id ) ) {
		return array( 'revealed' => false, 'photos' => array() );
	}
	return array(
		'revealed' => true,
		'photos'   => array_map( 'uvasara_photo_data', uvasara_album_photo_ids( $id ) ),
	);
}

function uvasara_photo_data( $attachment_id ) {
	$full  = wp_get_attachment_image_src( $attachment_id, 'full' );
	$thumb = wp_get_attachment_image_src( $attachment_id, 'medium_large' );
	return array(
		'id'    => (int) $attachment_id,
		'full'  => $full ? $full[0] : '',
		'thumb' => $thumb ? $thumb[0] : ( $full ? $full[0] : '' ),
		'w'     => $full ? (int) $full[1] : 0,
		'h'     => $full ? (int) $full[2] : 0,
		'guest' => (string) get_post_meta( $attachment_id, '_uvs_guest_name', true ),
		'time'  => get_the_date( 'H:i', $attachment_id ),
	);
}

/**
 * Data passed to album.js.
 */
function uvasara_album_js_data( $id ) {
	$s     = uvasara_album_settings( $id );
	$guest = uvasara_album_guest( $id );
	$start = $s['event_start'] ? strtotime( $s['event_start'] ) : 0;
	return array(
		'id'          => (int) $id,
		'rest'        => esc_url_raw( rest_url( 'uvasara/v1/album/' . $id . '/foto' ) ),
		'nonce'       => wp_create_nonce( 'wp_rest' ),
		'shareUrl'    => get_permalink( $id ),
		'title'       => get_the_title( $id ),
		'guest'       => $guest ? $guest['name'] : '',
		'remaining'   => uvasara_album_remaining( $id, $guest ),
		'shots'       => $s['shots'],
		'preset'      => $s['preset'],
		'presetFree'  => $s['preset_free'],
		'presets'     => uvasara_presets(),
		'frame'       => $s['frame'],
		'frameText'   => $s['frame_text'],
		'dateLabel'   => $start ? date_i18n( 'j F Y', $start ) : date_i18n( 'j F Y' ),
		'revealAt'    => uvasara_album_reveal_ts( $id ) * 1000,
		'revealed'    => uvasara_album_is_revealed( $id ),
		'live'        => 'live' === $s['reveal'],
		'isOwner'     => uvasara_album_is_owner( $id ),
		'loggedIn'    => is_user_logged_in(),
		'fontFamily'  => 'Lora',
		'i18n'        => array(
			'saved'      => __( 'Tersimpan di lontar ✦', 'uvasara' ),
			'failed'     => __( 'Gagal mengirim. Mencoba lagi…', 'uvasara' ),
			'empty'      => __( 'Jatah jepretan habis. Suksma!', 'uvasara' ),
			'noCamera'   => __( 'Kamera tidak bisa dibuka. Gunakan tombol unggah di bawah.', 'uvasara' ),
			'copied'     => __( 'Tautan disalin', 'uvasara' ),
			'left'       => __( 'sisa', 'uvasara' ),
			'days'       => __( 'hari', 'uvasara' ),
			'hours'      => __( 'jam', 'uvasara' ),
			'minutes'    => __( 'menit', 'uvasara' ),
			'seconds'    => __( 'detik', 'uvasara' ),
		),
	);
}

/* -------------------------------------------------------------------------
 * Admin meta box
 * ---------------------------------------------------------------------- */

add_action( 'add_meta_boxes_uvasara_album', function () {
	add_meta_box( 'uvasara_album_settings', __( 'Pengaturan Album', 'uvasara' ), function ( $post ) {
		wp_nonce_field( 'uvasara_album_admin', 'uvasara_album_admin_nonce' );
		uvasara_album_fields( $post->ID, true );
		printf(
			'<p><strong>%s</strong> %d · <strong>%s</strong> %d · <a href="%s" target="_blank">%s</a></p>',
			esc_html__( 'Tamu:', 'uvasara' ),
			(int) uvasara_album_guest_count( $post->ID ),
			esc_html__( 'Gambar:', 'uvasara' ),
			count( uvasara_album_photo_ids( $post->ID ) ),
			esc_url( get_permalink( $post ) ),
			esc_html__( 'Buka album & QR →', 'uvasara' )
		);
	}, 'uvasara_album', 'normal', 'high' );
} );

add_action( 'save_post_uvasara_album', function ( $post_id ) {
	if ( ! isset( $_POST['uvasara_album_admin_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['uvasara_album_admin_nonce'] ), 'uvasara_album_admin' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	uvasara_album_save_settings( $post_id, $_POST, current_user_can( 'manage_options' ) ); // phpcs:ignore
} );

add_filter( 'manage_uvasara_album_posts_columns', function ( $cols ) {
	$cols['uvs_guests'] = __( 'Tamu', 'uvasara' );
	$cols['uvs_photos'] = __( 'Gambar', 'uvasara' );
	return $cols;
} );

add_action( 'manage_uvasara_album_posts_custom_column', function ( $col, $id ) {
	$s = uvasara_album_settings( $id );
	if ( 'uvs_guests' === $col ) {
		echo (int) uvasara_album_guest_count( $id ) . ' / ' . ( $s['max_guests'] ? (int) $s['max_guests'] : '∞' );
	}
	if ( 'uvs_photos' === $col ) {
		echo count( uvasara_album_photo_ids( $id ) );
	}
}, 10, 2 );

/**
 * Album settings fields, shared by admin meta box and front-end form.
 */
function uvasara_album_fields( $id, $allow_quota = false ) {
	$s       = $id ? uvasara_album_settings( $id ) : array(
		'event_start' => '', 'event_end' => '', 'reveal' => 'after', 'reveal_at' => '',
		'preset' => 'kamasan', 'preset_free' => false, 'max_guests' => 5, 'shots' => 24,
		'frame' => true, 'frame_text' => '', 'access_code' => '',
	);
	$dt      = function ( $v ) {
		return $v ? gmdate( 'Y-m-d\TH:i', strtotime( $v ) ) : '';
	};
	?>
	<div class="uvs-fields">
		<div class="uvs-row">
			<label><span><?php esc_html_e( 'Acara dimulai', 'uvasara' ); ?></span>
				<input type="datetime-local" name="uvs_event_start" value="<?php echo esc_attr( $dt( $s['event_start'] ) ); ?>" required></label>
			<label><span><?php esc_html_e( 'Acara selesai', 'uvasara' ); ?></span>
				<input type="datetime-local" name="uvs_event_end" value="<?php echo esc_attr( $dt( $s['event_end'] ) ); ?>"></label>
		</div>

		<fieldset class="uvs-choice">
			<legend><?php esc_html_e( 'Kapan gambar tersingkap?', 'uvasara' ); ?></legend>
			<label><input type="radio" name="uvs_reveal" value="live" <?php checked( $s['reveal'], 'live' ); ?>> <?php esc_html_e( 'Langsung, selama acara', 'uvasara' ); ?></label>
			<label><input type="radio" name="uvs_reveal" value="after" <?php checked( $s['reveal'], 'after' ); ?>> <?php esc_html_e( 'Segera setelah acara selesai', 'uvasara' ); ?></label>
			<label><input type="radio" name="uvs_reveal" value="custom" <?php checked( $s['reveal'], 'custom' ); ?>> <?php esc_html_e( 'Pada waktu tertentu', 'uvasara' ); ?></label>
			<input type="datetime-local" name="uvs_reveal_at" value="<?php echo esc_attr( $dt( $s['reveal_at'] ) ); ?>" aria-label="<?php esc_attr_e( 'Waktu tersingkap', 'uvasara' ); ?>">
		</fieldset>

		<fieldset class="uvs-presets">
			<legend><?php esc_html_e( 'Preset film', 'uvasara' ); ?></legend>
			<?php foreach ( uvasara_presets() as $key => $p ) : ?>
				<label class="uvs-preset uvs-preset--<?php echo esc_attr( $key ); ?>">
					<input type="radio" name="uvs_preset" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['preset'], $key ); ?>>
					<span class="uvs-preset__swatch"></span>
					<strong><?php echo esc_html( $p['name'] ); ?></strong>
					<small><?php echo esc_html( $p['desc'] ); ?></small>
				</label>
			<?php endforeach; ?>
			<label class="uvs-check"><input type="checkbox" name="uvs_preset_free" value="1" <?php checked( $s['preset_free'] ); ?>> <?php esc_html_e( 'Tamu boleh memilih preset sendiri', 'uvasara' ); ?></label>
		</fieldset>

		<div class="uvs-row">
			<label><span><?php esc_html_e( 'Jepretan per tamu', 'uvasara' ); ?></span>
				<input type="number" min="1" max="200" name="uvs_shots" value="<?php echo esc_attr( $s['shots'] ); ?>"></label>
			<?php if ( $allow_quota ) : ?>
				<label><span><?php esc_html_e( 'Kuota tamu (0 = tanpa batas)', 'uvasara' ); ?></span>
					<input type="number" min="0" name="uvs_max_guests" value="<?php echo esc_attr( $s['max_guests'] ); ?>"></label>
			<?php else : ?>
				<label><span><?php esc_html_e( 'Kuota tamu', 'uvasara' ); ?></span>
					<input type="text" value="<?php echo esc_attr( $s['max_guests'] ? $s['max_guests'] : '∞' ); ?>" disabled></label>
			<?php endif; ?>
		</div>

		<div class="uvs-row">
			<label><span><?php esc_html_e( 'Tulisan pada bingkai polaroid', 'uvasara' ); ?></span>
				<input type="text" name="uvs_frame_text" maxlength="40" value="<?php echo esc_attr( $s['frame_text'] ); ?>" placeholder="<?php esc_attr_e( 'mis. Gede & Ayu', 'uvasara' ); ?>"></label>
			<label><span><?php esc_html_e( 'Kode akses (opsional)', 'uvasara' ); ?></span>
				<input type="text" name="uvs_access_code" maxlength="20" value="<?php echo esc_attr( $s['access_code'] ); ?>" autocomplete="off"></label>
		</div>
		<label class="uvs-check"><input type="checkbox" name="uvs_frame" value="1" <?php checked( $s['frame'] ); ?>> <?php esc_html_e( 'Cetak setiap gambar dalam bingkai polaroid', 'uvasara' ); ?></label>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Front-end create / edit and ZIP download
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_uvasara_save_album', function () {
	if ( ! isset( $_POST['_uvs_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_uvs_nonce'] ), 'uvasara_save_album' ) ) {
		wp_die( esc_html__( 'Sesi kedaluwarsa, silakan coba lagi.', 'uvasara' ) );
	}
	$title = isset( $_POST['uvs_title'] ) ? sanitize_text_field( wp_unslash( $_POST['uvs_title'] ) ) : '';
	$id    = isset( $_POST['uvs_id'] ) ? absint( $_POST['uvs_id'] ) : 0;

	if ( $id ) {
		if ( 'uvasara_album' !== get_post_type( $id ) || ! uvasara_album_is_owner( $id ) ) {
			wp_die( esc_html__( 'Kamu tidak berhak mengubah album ini.', 'uvasara' ) );
		}
		if ( $title ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => $title ) );
		}
	} else {
		$id = wp_insert_post( array(
			'post_type'   => 'uvasara_album',
			'post_status' => 'publish',
			'post_title'  => $title ? $title : __( 'Album Tanpa Nama', 'uvasara' ),
			'post_author' => get_current_user_id(),
		) );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		update_post_meta( $id, '_uvs_max_guests', (int) apply_filters( 'uvasara_free_guest_quota', 5 ) );
	}

	uvasara_album_save_settings( $id, $_POST, current_user_can( 'manage_options' ) ); // phpcs:ignore

	if ( ! empty( $_FILES['uvs_cover']['name'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$cover = media_handle_upload( 'uvs_cover', $id, array(), array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ) );
		if ( ! is_wp_error( $cover ) ) {
			set_post_thumbnail( $id, $cover );
		}
	}

	wp_safe_redirect( add_query_arg( 'tersimpan', 1, get_permalink( $id ) ) );
	exit;
} );

add_action( 'admin_post_nopriv_uvasara_save_album', function () {
	auth_redirect();
} );

add_action( 'admin_post_uvasara_zip', function () {
	$id = isset( $_GET['album'] ) ? absint( $_GET['album'] ) : 0;
	if ( ! $id || ! isset( $_GET['_uvs_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_uvs_nonce'] ), 'uvasara_zip_' . $id ) || ! uvasara_album_is_owner( $id ) ) {
		wp_die( esc_html__( 'Tidak diizinkan.', 'uvasara' ) );
	}
	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( esc_html__( 'Server tidak mendukung ZIP. Hubungi penyedia hosting.', 'uvasara' ) );
	}
	$tmp = wp_tempnam( 'uvasara-album' );
	$zip = new ZipArchive();
	$zip->open( $tmp, ZipArchive::OVERWRITE );
	foreach ( uvasara_album_photo_ids( $id ) as $i => $pid ) {
		$file = get_attached_file( $pid );
		if ( $file && file_exists( $file ) ) {
			$guest = sanitize_file_name( get_post_meta( $pid, '_uvs_guest_name', true ) );
			$zip->addFile( $file, sprintf( '%03d-%s-%s', $i + 1, $guest ? $guest : 'tamu', basename( $file ) ) );
		}
	}
	$zip->close();
	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $id ) ) . '.zip"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp ); // phpcs:ignore
	wp_delete_file( $tmp );
	exit;
} );

function uvasara_zip_url( $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=uvasara_zip&album=' . (int) $id ), 'uvasara_zip_' . $id, '_uvs_nonce' );
}
