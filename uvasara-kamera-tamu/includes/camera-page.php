<?php
/**
 * Halaman kamera berdiri sendiri: /kamera-tamu/{id}/{kunci}/
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

function uvk_register_rewrite() {
	add_rewrite_rule( '^kamera-tamu/kelola/([0-9]+)/?$', 'index.php?uvk_kelola=$matches[1]', 'top' );
	add_rewrite_rule( '^kamera-tamu/([0-9]+)/([a-z0-9]+)/?$', 'index.php?uvk_kamera=$matches[1]&uvk_k=$matches[2]', 'top' );
}
add_action( 'init', 'uvk_register_rewrite' );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'uvk_kamera';
	$vars[] = 'uvk_k';
	$vars[] = 'akt_kamera'; // Adsterra Kamera Tamu.
	$vars[] = 'akt_k';
	$vars[] = 'akt_kelola';
	return $vars;
} );

/**
 * Kenali alamat kamera langsung dari path, tanpa bergantung pada aturan rewrite tersimpan.
 * Aturan lama/usang (mis. dari Adsterra Kamera Tamu) membuat WordPress menampilkan beranda.
 */
add_action( 'parse_request', function ( $wp ) {
	$path = trim( (string) $wp->request, '/' );
	if ( preg_match( '#^kamera-tamu/kelola/([0-9]+)$#', $path, $m ) ) {
		$wp->query_vars = array( 'uvk_kelola' => $m[1] );
	} elseif ( preg_match( '#^kamera-tamu/([0-9]+)/([A-Za-z0-9]+)$#', $path, $m ) ) {
		$wp->query_vars = array( 'uvk_kamera' => $m[1], 'uvk_k' => strtolower( $m[2] ) );
	} else {
		foreach ( array( 'kamera', 'k', 'kelola' ) as $v ) {
			foreach ( array( 'akt_' ) as $legacy ) {
				if ( isset( $wp->query_vars[ $legacy . $v ] ) && ! isset( $wp->query_vars[ 'uvk_' . $v ] ) ) {
					$wp->query_vars[ 'uvk_' . $v ] = $wp->query_vars[ $legacy . $v ];
				}
			}
		}
	}
} );

// Jangan biarkan WordPress mengalihkan alamat kamera ke beranda.
add_filter( 'redirect_canonical', function ( $redirect ) {
	return ( get_query_var( 'uvk_kamera' ) || get_query_var( 'uvk_kelola' ) ) ? false : $redirect;
} );

// Segarkan aturan rewrite sekali setelah plugin dipasang/diperbarui (tanpa perlu ke Pengaturan → Permalink).
add_action( 'init', function () {
	if ( get_option( 'uvk_rewrite_version' ) !== UVK_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'uvk_rewrite_version', UVK_VERSION );
	}
}, 99 );

/** Minta plugin cache (LiteSpeed, WP Rocket, W3TC, dll.) tidak menyimpan halaman ini. */
function uvk_no_page_cache() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	if ( ! headers_sent() ) {
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
}

add_action( 'template_redirect', function () {
	$id = (int) get_query_var( 'uvk_kamera' );
	if ( ! $id ) {
		return;
	}
	$key = (string) get_query_var( 'uvk_k' );
	uvk_no_page_cache();

	if ( ! uvk_key_valid( $id, $key ) ) {
		status_header( 404 );
		$invalid = true;
	} else {
		status_header( 200 );
		$invalid = false;
	}

	$data = $invalid ? array() : array(
		'id'         => $id,
		'k'          => $key,
		'api'        => esc_url_raw( rest_url( 'uvk/v1/' ) ),
		'nonce'      => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'judul'      => html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ),
		'bingkai'    => uvk_frame_text( $id ),
		'tanggal'    => uvk_fmt( $id, uvk_window( $id )[0] ? uvk_window( $id )[0] : time(), 'j F Y' ),
		'undangan'   => get_permalink( $id ),
		'preset'     => uvk_opt( 'preset' ),
		'presetBebas'=> (bool) uvk_opt( 'preset_free' ),
		'presets'    => uvk_presets(),
		'polaroid'   => (bool) uvk_opt( 'frame' ),
		'namaParam'  => uvk_opt( 'name_param' ),
		'state'      => uvk_state_payload( $id ),
	);

	include UVK_DIR . 'templates/camera.php';
	exit;
}, 1 );
