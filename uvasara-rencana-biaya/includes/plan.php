<?php
/**
 * RAB pernikahan: dibuat dari templat, disimpan sebagai post uvc_rencana (meta _uvc_data),
 * dan dikaitkan dengan satu undangan.
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

const UVC_META = '_uvc_data';

function uvc_vendor_statuses() {
	return array(
		'simpan' => __( 'Disimpan', 'uvasara-biaya' ),
		'dp'     => __( 'DP', 'uvasara-biaya' ),
		'lunas'  => __( 'Lunas', 'uvasara-biaya' ),
	);
}

/**
 * Rencana baru dari templat paket. Bila dikaitkan ke undangan, nama & tanggal diambil darinya.
 */
function uvc_create_plan( $user_id, $paket = 'menengah', $undangan = 0 ) {
	$packages = uvc_packages();
	$paket    = isset( $packages[ $paket ] ) ? $paket : 'menengah';
	$kategori = array();
	foreach ( uvc_categories() as $id => $c ) {
		$kategori[] = array( 'id' => $id, 'nama' => $c['nama'], 'ikon' => $c['ikon'], 'porsi' => $c['porsi'] );
	}
	$data = array(
		'nama'      => __( 'Rencana Pawiwahan', 'uvasara-biaya' ),
		'undangan'  => 0,
		'tanggal'   => '',
		'anggaran'  => $packages[ $paket ]['anggaran'],
		'tamu'      => $packages[ $paket ]['tamu'],
		'paket'     => $paket,
		'kategori'  => $kategori,
		'vendor'    => array(),
		'checklist' => uvc_checklist_template(),
		'dewasa'    => '',
	);
	if ( $undangan && uvc_user_owns_invitation( $undangan, $user_id ) ) {
		$data['undangan'] = (int) $undangan;
		$data['nama']     = html_entity_decode( get_the_title( $undangan ), ENT_QUOTES, 'UTF-8' );
		$data['tanggal']  = uvc_invitation_date( $undangan );
	}
	$id = wp_insert_post( array(
		'post_type'   => 'uvc_rencana',
		'post_status' => 'publish',
		'post_title'  => $data['nama'],
		'post_author' => (int) $user_id,
	) );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	update_post_meta( $id, UVC_META, $data );
	return $id;
}

function uvc_get_plan( $id ) {
	$data = get_post_meta( $id, UVC_META, true );
	return is_array( $data ) ? $data : null;
}

function uvc_can_edit_plan( $id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$post    = get_post( $id );
	if ( ! $user_id || ! $post || 'uvc_rencana' !== $post->post_type ) {
		return false;
	}
	return (int) $post->post_author === (int) $user_id || user_can( $user_id, 'edit_others_posts' );
}

function uvc_user_plans( $user_id ) {
	return get_posts( array(
		'post_type'      => 'uvc_rencana',
		'post_status'    => 'publish',
		'author'         => (int) $user_id,
		'posts_per_page' => 50,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	) );
}

/**
 * Bersihkan data kiriman aplikasi.
 */
function uvc_sanitize_plan( $in, $user_id ) {
	$in   = is_array( $in ) ? $in : array();
	$txt  = function ( $v, $max = 120 ) {
		return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
	};
	$date = function ( $v ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? (string) $v : '';
	};
	$id   = function ( $v ) {
		return substr( preg_replace( '/[^a-z0-9_-]/i', '', (string) $v ), 0, 40 );
	};

	$out = array(
		'nama'      => $txt( isset( $in['nama'] ) ? $in['nama'] : '' ),
		'undangan'  => 0,
		'tanggal'   => $date( isset( $in['tanggal'] ) ? $in['tanggal'] : '' ),
		'anggaran'  => min( 100000000000, absint( isset( $in['anggaran'] ) ? $in['anggaran'] : 0 ) ),
		'tamu'      => min( 100000, absint( isset( $in['tamu'] ) ? $in['tamu'] : 0 ) ),
		'paket'     => $id( isset( $in['paket'] ) ? $in['paket'] : '' ),
		'kategori'  => array(),
		'vendor'    => array(),
		'checklist' => array(),
		'dewasa'    => $date( isset( $in['dewasa'] ) ? $in['dewasa'] : '' ),
	);
	$undangan = absint( isset( $in['undangan'] ) ? $in['undangan'] : 0 );
	if ( $undangan && uvc_user_owns_invitation( $undangan, $user_id ) ) {
		$out['undangan'] = $undangan;
	}
	foreach ( array_slice( (array) ( isset( $in['kategori'] ) ? $in['kategori'] : array() ), 0, 40 ) as $k ) {
		$out['kategori'][] = array(
			'id'    => $id( isset( $k['id'] ) ? $k['id'] : '' ),
			'nama'  => $txt( isset( $k['nama'] ) ? $k['nama'] : '', 60 ),
			'ikon'  => $id( isset( $k['ikon'] ) ? $k['ikon'] : 'lain' ),
			'porsi' => min( 100, max( 0, (float) ( isset( $k['porsi'] ) ? $k['porsi'] : 0 ) ) ),
		);
	}
	$statuses = uvc_vendor_statuses();
	foreach ( array_slice( (array) ( isset( $in['vendor'] ) ? $in['vendor'] : array() ), 0, 200 ) as $v ) {
		$status          = isset( $v['status'] ) && isset( $statuses[ $v['status'] ] ) ? $v['status'] : 'simpan';
		$out['vendor'][] = array(
			'id'       => $id( isset( $v['id'] ) ? $v['id'] : wp_generate_password( 8, false ) ),
			'nama'     => $txt( isset( $v['nama'] ) ? $v['nama'] : '', 80 ),
			'kategori' => $id( isset( $v['kategori'] ) ? $v['kategori'] : 'lain' ),
			'harga'    => absint( isset( $v['harga'] ) ? $v['harga'] : 0 ),
			'dibayar'  => absint( isset( $v['dibayar'] ) ? $v['dibayar'] : 0 ),
			'status'   => $status,
			'dir'      => absint( isset( $v['dir'] ) ? $v['dir'] : 0 ),
			'catatan'  => $txt( isset( $v['catatan'] ) ? $v['catatan'] : '', 160 ),
			'kontak'   => $txt( isset( $v['kontak'] ) ? $v['kontak'] : '', 40 ),
			'wilayah'  => $txt( isset( $v['wilayah'] ) ? $v['wilayah'] : '', 60 ),
		);
	}
	foreach ( array_slice( (array) ( isset( $in['checklist'] ) ? $in['checklist'] : array() ), 0, 200 ) as $c ) {
		$out['checklist'][] = array(
			'id'    => $id( isset( $c['id'] ) ? $c['id'] : '' ),
			'teks'  => $txt( isset( $c['teks'] ) ? $c['teks'] : '', 120 ),
			'bulan' => $txt( isset( $c['bulan'] ) ? $c['bulan'] : '', 40 ),
			'done'  => ! empty( $c['done'] ),
			'auto'  => $id( isset( $c['auto'] ) ? $c['auto'] : '' ),
		);
	}
	if ( '' === $out['nama'] ) {
		$out['nama'] = __( 'Rencana Pawiwahan', 'uvasara-biaya' );
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Undangan & Kamera Tamu
 * ---------------------------------------------------------------------- */

function uvc_udb_active() {
	return defined( 'UDB_POST_TYPE' ) && class_exists( 'UDB_Schema' );
}

function uvc_user_owns_invitation( $post_id, $user_id ) {
	$post = get_post( $post_id );
	return uvc_udb_active() && $post && UDB_POST_TYPE === $post->post_type && ( (int) $post->post_author === (int) $user_id || user_can( $user_id, 'edit_others_posts' ) );
}

function uvc_user_invitations( $user_id ) {
	if ( ! uvc_udb_active() ) {
		return array();
	}
	$out = array();
	foreach ( get_posts( array(
		'post_type'      => UDB_POST_TYPE,
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'author'         => (int) $user_id,
		'posts_per_page' => 100,
	) ) as $p ) {
		$out[] = array(
			'id'      => (int) $p->ID,
			'judul'   => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'tanggal' => uvc_invitation_date( $p->ID ),
		);
	}
	return $out;
}

/** Tanggal acara dari tab "Waktu & Tempat" undangan. */
function uvc_invitation_date( $post_id ) {
	if ( ! uvc_udb_active() || UDB_POST_TYPE !== get_post_type( $post_id ) ) {
		return '';
	}
	$d = UDB_Schema::get( $post_id );
	return isset( $d['event']['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d['event']['date'] ) ? $d['event']['date'] : '';
}

/**
 * Keterangan dari plugin lain untuk dashboard & checklist otomatis.
 */
function uvc_plan_context( $data ) {
	$inv = ! empty( $data['undangan'] ) ? (int) $data['undangan'] : 0;
	$ctx = array(
		'undangan'      => null,
		'auto'          => array(
			'dewasa'   => ! empty( $data['dewasa'] ),
			'undangan' => false,
			'sebar'    => false,
			'kamera'   => false,
		),
		'kamera'        => null,
	);
	if ( $inv && uvc_udb_active() && get_post( $inv ) ) {
		$status = get_post_status( $inv );
		$ctx['undangan'] = array(
			'id'      => $inv,
			'judul'   => html_entity_decode( get_the_title( $inv ), ENT_QUOTES, 'UTF-8' ),
			'tanggal' => uvc_invitation_date( $inv ),
			'status'  => $status,
			'lihat'   => 'publish' === $status ? get_permalink( $inv ) : '',
			'edit'    => class_exists( 'UDB_Portal' ) ? UDB_Portal::url( 'edit/' . $inv ) : get_edit_post_link( $inv, 'raw' ),
		);
		$ctx['auto']['undangan'] = true;
		$ctx['auto']['sebar']    = 'publish' === $status;

		// Uvasara Kamera Tamu.
		if ( function_exists( 'uvk_state' ) && function_exists( 'uvk_is_invitation' ) && uvk_is_invitation( $inv ) ) {
			$state         = uvk_state( $inv );
			$ctx['kamera'] = array(
				'status' => $state,
				'foto'   => function_exists( 'uvk_photo_count' ) ? uvk_photo_count( $inv ) : 0,
				'tamu'   => function_exists( 'uvk_guest_count' ) ? uvk_guest_count( $inv ) : 0,
				'galeri' => function_exists( 'uvk_portal_gallery_url' ) && class_exists( 'UDB_Portal' ) ? uvk_portal_gallery_url( $inv ) : '',
			);
			$ctx['auto']['kamera'] = 'nonaktif' !== $state;
		}
	}
	return $ctx;
}
