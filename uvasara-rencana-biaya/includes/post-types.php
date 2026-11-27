<?php
/**
 * Jenis konten: uvc_rencana (RAB pernikahan milik pengguna) dan uvc_vendor (direktori vendor partner).
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'uvc_register_post_types' );

function uvc_register_post_types() {
	register_post_type( 'uvc_rencana', array(
		'label'           => __( 'RAB Pernikahan', 'uvasara-biaya' ),
		'public'          => false,
		'show_ui'         => false,
		'supports'        => array( 'title', 'author' ),
		'capability_type' => 'post',
	) );

	register_post_type( 'uvc_vendor', array(
		'labels'       => array(
			'name'          => __( 'Direktori Vendor', 'uvasara-biaya' ),
			'singular_name' => __( 'Vendor', 'uvasara-biaya' ),
			'add_new_item'  => __( 'Tambah Vendor', 'uvasara-biaya' ),
			'edit_item'     => __( 'Ubah Vendor', 'uvasara-biaya' ),
			'all_items'     => __( 'Direktori Vendor', 'uvasara-biaya' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'uvc-rencana',
		'supports'     => array( 'title', 'thumbnail' ),
	) );
}

function uvc_vendor_fields() {
	return array(
		'kategori'  => __( 'Kategori', 'uvasara-biaya' ),
		'deskripsi' => __( 'Keterangan singkat (mis. Catering 300 pax)', 'uvasara-biaya' ),
		'harga'     => __( 'Harga mulai (Rp)', 'uvasara-biaya' ),
		'cashback'  => __( 'Cashback partner (Rp, 0 = tidak ada)', 'uvasara-biaya' ),
		'kontak'    => __( 'WhatsApp (mis. 62812...)', 'uvasara-biaya' ),
		'wilayah'   => __( 'Wilayah (mis. Gianyar)', 'uvasara-biaya' ),
	);
}

add_action( 'add_meta_boxes_uvc_vendor', function () {
	add_meta_box( 'uvc-vendor', __( 'Detail Vendor', 'uvasara-biaya' ), function ( $post ) {
		wp_nonce_field( 'uvc_vendor', 'uvc_vendor_nonce' );
		echo '<table class="form-table" role="presentation">';
		foreach ( uvc_vendor_fields() as $key => $label ) {
			$val = get_post_meta( $post->ID, '_uvc_' . $key, true );
			echo '<tr><th><label for="uvc-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
			if ( 'kategori' === $key ) {
				echo '<select id="uvc-kategori" name="uvc_kategori">';
				foreach ( uvc_categories() as $k => $c ) {
					echo '<option value="' . esc_attr( $k ) . '" ' . selected( $val, $k, false ) . '>' . esc_html( $c['nama'] ) . '</option>';
				}
				echo '</select>';
			} else {
				$type = in_array( $key, array( 'harga', 'cashback' ), true ) ? 'number' : 'text';
				echo '<input class="regular-text" type="' . esc_attr( $type ) . '" min="0" id="uvc-' . esc_attr( $key ) . '" name="uvc_' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '">';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}, 'uvc_vendor', 'normal', 'high' );
} );

add_action( 'save_post_uvc_vendor', function ( $post_id ) {
	if ( ! isset( $_POST['uvc_vendor_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['uvc_vendor_nonce'] ), 'uvc_vendor' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array_keys( uvc_vendor_fields() ) as $key ) {
		if ( ! isset( $_POST[ 'uvc_' . $key ] ) ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ 'uvc_' . $key ] ); // phpcs:ignore
		$val = in_array( $key, array( 'harga', 'cashback' ), true ) ? absint( $raw ) : sanitize_text_field( $raw );
		if ( 'kategori' === $key && ! isset( uvc_categories()[ $val ] ) ) {
			$val = 'lain';
		}
		update_post_meta( $post_id, '_uvc_' . $key, $val );
	}
} );

add_filter( 'manage_uvc_vendor_posts_columns', function ( $cols ) {
	return array_merge( $cols, array(
		'uvc_kategori' => __( 'Kategori', 'uvasara-biaya' ),
		'uvc_harga'    => __( 'Harga mulai', 'uvasara-biaya' ),
		'uvc_cashback' => __( 'Cashback', 'uvasara-biaya' ),
	) );
} );

add_action( 'manage_uvc_vendor_posts_custom_column', function ( $col, $id ) {
	$cats = uvc_categories();
	if ( 'uvc_kategori' === $col ) {
		$k = get_post_meta( $id, '_uvc_kategori', true );
		echo esc_html( isset( $cats[ $k ] ) ? $cats[ $k ]['nama'] : '' );
	} elseif ( 'uvc_harga' === $col ) {
		echo esc_html( uvc_rupiah( (int) get_post_meta( $id, '_uvc_harga', true ) ) );
	} elseif ( 'uvc_cashback' === $col ) {
		$c = (int) get_post_meta( $id, '_uvc_cashback', true );
		echo $c ? esc_html( uvc_rupiah( $c ) ) : '—';
	}
}, 10, 2 );

function uvc_rupiah( $n ) {
	return 'Rp' . number_format( (int) $n, 0, ',', '.' );
}

/**
 * Direktori vendor untuk aplikasi.
 */
function uvc_vendor_directory() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'uvc_vendor', 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		$kontak = preg_replace( '/\D/', '', (string) get_post_meta( $p->ID, '_uvc_kontak', true ) );
		$out[]  = array(
			'id'        => (int) $p->ID,
			'nama'      => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'kategori'  => (string) get_post_meta( $p->ID, '_uvc_kategori', true ),
			'deskripsi' => (string) get_post_meta( $p->ID, '_uvc_deskripsi', true ),
			'harga'     => (int) get_post_meta( $p->ID, '_uvc_harga', true ),
			'cashback'  => (int) get_post_meta( $p->ID, '_uvc_cashback', true ),
			'wilayah'   => (string) get_post_meta( $p->ID, '_uvc_wilayah', true ),
			'wa'        => $kontak ? 'https://wa.me/' . $kontak : '',
			'foto'      => (string) get_the_post_thumbnail_url( $p, 'thumbnail' ),
		);
	}
	return $out;
}

function uvc_activate() {
	uvc_register_post_types();
	if ( ! get_option( 'uvc_seeded' ) ) {
		foreach ( uvc_sample_vendors() as $v ) {
			$id = wp_insert_post( array( 'post_type' => 'uvc_vendor', 'post_status' => 'publish', 'post_title' => $v[0] ) );
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_uvc_kategori', $v[1] );
				update_post_meta( $id, '_uvc_deskripsi', $v[2] );
				update_post_meta( $id, '_uvc_harga', $v[3] );
				update_post_meta( $id, '_uvc_cashback', $v[4] );
				update_post_meta( $id, '_uvc_wilayah', 'Bali' );
				update_post_meta( $id, '_uvc_contoh', 1 );
			}
		}
		update_option( 'uvc_seeded', 1 );
	}
	flush_rewrite_rules();
}
