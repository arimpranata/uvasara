<?php
/**
 * REST API /wp-json/uvc/v1/: daftar, buat, buka, simpan, hapus rencana.
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	$logged_in = function () {
		return is_user_logged_in();
	};
	$owner = function ( WP_REST_Request $req ) {
		return uvc_can_edit_plan( (int) $req['id'] );
	};

	register_rest_route( 'uvc/v1', '/rencana', array(
		array( 'methods' => 'GET', 'callback' => 'uvc_rest_list', 'permission_callback' => $logged_in ),
		array( 'methods' => 'POST', 'callback' => 'uvc_rest_create', 'permission_callback' => $logged_in ),
	) );
	register_rest_route( 'uvc/v1', '/rencana/(?P<id>\d+)', array(
		array( 'methods' => 'GET', 'callback' => 'uvc_rest_get', 'permission_callback' => $owner ),
		array( 'methods' => 'POST', 'callback' => 'uvc_rest_save', 'permission_callback' => $owner ),
		array( 'methods' => 'DELETE', 'callback' => 'uvc_rest_delete', 'permission_callback' => $owner ),
	) );
} );

function uvc_plan_summary( $post ) {
	$data = uvc_get_plan( $post->ID );
	$ctx  = uvc_plan_context( $data );
	$used = 0;
	foreach ( (array) $data['vendor'] as $v ) {
		if ( 'simpan' !== $v['status'] ) {
			$used += (int) $v['harga'];
		}
	}
	return array(
		'id'       => (int) $post->ID,
		'nama'     => $data['nama'],
		'tanggal'  => $ctx['undangan'] && $ctx['undangan']['tanggal'] ? $ctx['undangan']['tanggal'] : $data['tanggal'],
		'anggaran' => (int) $data['anggaran'],
		'terpakai' => $used,
		'undangan' => $ctx['undangan'] ? $ctx['undangan']['judul'] : '',
	);
}

function uvc_rest_list() {
	return array_map( 'uvc_plan_summary', uvc_user_plans( get_current_user_id() ) );
}

function uvc_rest_payload( $id ) {
	$data = uvc_get_plan( $id );
	return array(
		'id'   => (int) $id,
		'data' => $data,
		'ctx'  => uvc_plan_context( $data ),
	);
}

function uvc_rest_create( WP_REST_Request $req ) {
	if ( count( uvc_user_plans( get_current_user_id() ) ) >= 20 ) {
		return new WP_Error( 'uvc_batas', __( 'Batas 20 rencana per akun tercapai.', 'uvasara-biaya' ), array( 'status' => 400 ) );
	}
	$id = uvc_create_plan( get_current_user_id(), sanitize_key( (string) $req->get_param( 'paket' ) ), absint( $req->get_param( 'undangan' ) ) );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	return uvc_rest_payload( $id );
}

function uvc_rest_get( WP_REST_Request $req ) {
	$id = (int) $req['id'];
	return uvc_get_plan( $id ) ? uvc_rest_payload( $id ) : new WP_Error( 'uvc_404', __( 'Rencana tidak ditemukan.', 'uvasara-biaya' ), array( 'status' => 404 ) );
}

function uvc_rest_save( WP_REST_Request $req ) {
	$id   = (int) $req['id'];
	$data = uvc_sanitize_plan( $req->get_param( 'data' ), (int) get_post_field( 'post_author', $id ) );
	update_post_meta( $id, UVC_META, $data );
	wp_update_post( array( 'ID' => $id, 'post_title' => $data['nama'] ) );
	do_action( 'uvc_plan_saved', $id, $data );
	return uvc_rest_payload( $id );
}

function uvc_rest_delete( WP_REST_Request $req ) {
	wp_delete_post( (int) $req['id'], true );
	return array( 'ok' => true );
}
