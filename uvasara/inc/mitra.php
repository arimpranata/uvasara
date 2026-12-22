<?php
/**
 * Program Mitra (sebelumnya "Reseller"): halaman Mitra, menu utama, dan penggantian istilah.
 *
 * - Halaman "Mitra" (templat page-templates/mitra.php) dibuat sekali saat admin membuka wp-admin.
 * - Menu utama mendapat tautan "Mitra" setelah "Harga", baik menu bawaan maupun menu buatan admin.
 * - Istilah "Reseller" di plugin Undangan Digital Bali ditampilkan sebagai "Mitra" lewat filter
 *   terjemahan, tanpa mengubah berkas plugin. Alamat portal tetap: /akun/mitra/ dan /akun/reseller/.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

/** Alamat halaman Mitra (cadangan: bagian Mitra di halaman Harga). */
function uvasara_mitra_url() {
	return uvasara_template_url( 'page-templates/mitra.php', uvasara_harga_url() . '#mitra' );
}

/** Alamat pendaftaran mitra di portal (tamu diarahkan ke daftar/masuk lebih dulu oleh plugin). */
function uvasara_mitra_join_url() {
	return class_exists( 'UDB_Portal' ) ? UDB_Portal::url( 'mitra' ) : uvasara_mitra_url();
}

/** Kalimat pengecualian komisi, mis. " Paket Bronze tidak menghasilkan komisi." */
function uvasara_mitra_exclude_text() {
	$x = method_exists( 'UDB_Mitra', 'excluded' ) ? UDB_Mitra::excluded() : '';
	/* translators: %s: package names */
	return $x ? ' ' . sprintf( __( 'Paket %s tidak menghasilkan komisi.', 'uvasara' ), $x ) : '';
}

/* Buat halaman Mitra sekali. */
add_action( 'admin_init', function () {
	if ( get_option( 'uvasara_mitra_page_v1' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'uvasara_mitra_page_v1', 1 );
	$found = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/mitra.php', 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $found ) {
		return;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Mitra', 'uvasara' ),
			'post_name'    => 'mitra',
			'post_content' => '',
		),
		true
	);
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-templates/mitra.php' );
		if ( function_exists( 'uvasara_rank_math_active' ) && uvasara_rank_math_active() && function_exists( 'uvasara_seo_apply' ) ) {
			uvasara_seo_apply( false );
		}
	}
} );

/* Menu utama buatan admin: sisipkan "Mitra" setelah "Harga" bila belum ada. */
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( empty( $args->theme_location ) || 'primary' !== $args->theme_location ) {
		return $items;
	}
	$url = uvasara_mitra_url();
	if ( false !== strpos( $items, esc_url( $url ) ) || preg_match( '#>\s*Mitra\s*<#i', $items ) ) {
		return $items;
	}
	$current = is_page_template( 'page-templates/mitra.php' ) ? ' current-menu-item' : '';
	$li      = '<li class="menu-item menu-item-mitra' . $current . '"><a href="' . esc_url( $url ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Mitra', 'uvasara' ) . '</a></li>';
	$harga   = preg_quote( esc_url( uvasara_harga_url() ), '#' );
	$out     = preg_replace( '#(<li[^>]*>\s*<a[^>]*href="' . $harga . '"[^>]*>.*?</a>\s*</li>)#s', '$1' . $li, $items, 1, $n );
	return $n ? $out : $items . $li;
}, 10, 2 );

/* Istilah: "Reseller" di plugin tampil sebagai "Mitra". */
add_filter( 'gettext_undangan-digital-bali', 'uvasara_mitra_term', 10, 1 );
add_filter( 'gettext_with_context_undangan-digital-bali', 'uvasara_mitra_term', 10, 1 );
function uvasara_mitra_term( $text ) {
	if ( false === stripos( $text, 'reseller' ) ) {
		return $text;
	}
	return str_replace( array( 'Reseller', 'reseller', 'RESELLER' ), array( 'Mitra', 'mitra', 'MITRA' ), $text );
}
