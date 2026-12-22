<?php
/**
 * Halaman "Kerja Sama" untuk WO, EO, dan usaha lain (formulir leads dari plugin Undangan Digital Bali).
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

function uvasara_b2b_url() {
	return uvasara_template_url( 'page-templates/kerja-sama.php', uvasara_mitra_url() );
}

/* Buat halaman sekali, setelah plugin yang memuat formulirnya terpasang. */
add_action( 'admin_init', function () {
	if ( get_option( 'uvasara_b2b_page_v1' ) || ! class_exists( 'UDB_Leads' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'uvasara_b2b_page_v1', 1 );
	$found = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/kerja-sama.php', 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $found ) {
		return;
	}
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Kerja Sama', 'uvasara' ), 'post_name' => 'kerja-sama', 'post_content' => '' ), true );
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-templates/kerja-sama.php' );
		if ( uvasara_rank_math_active() ) {
			uvasara_seo_apply( false );
		}
	}
} );
