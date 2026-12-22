<?php
/**
 * Cache: bersihkan cache halaman/CSS otomatis saat tema atau plugin Uvasara diperbarui,
 * plus tombol "Bersihkan cache" di bilah admin.
 *
 * Mendukung LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache,
 * SiteGround Optimizer, Breeze, Autoptimize, Cache Enabler, Hummingbird, dan cache objek WordPress.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

function uvasara_purge_all_caches() {
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'rocket_clean_minify' ) ) {
		rocket_clean_minify();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	do_action( 'breeze_clear_all_cache' );
	if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
		autoptimizeCache::clearall();
	}
	do_action( 'cache_enabler_clear_complete_cache' );
	do_action( 'wphb_clear_page_cache' );
	wp_cache_flush();
	update_option( 'uvasara_cache_purged', time(), false );
}

/** Sidik versi tema + plugin Uvasara; bila berubah, cache dibersihkan. */
function uvasara_versions_fingerprint() {
	$v = array( UVASARA_VERSION );
	foreach ( array( 'UDB_VERSION', 'UVK_VERSION', 'UVC_VERSION', 'UVS_VERSION' ) as $c ) {
		$v[] = defined( $c ) ? constant( $c ) : '-';
	}
	return implode( '|', $v );
}

add_action(
	'admin_init',
	function () {
		if ( get_option( 'uvasara_cache_ver' ) !== uvasara_versions_fingerprint() ) {
			update_option( 'uvasara_cache_ver', uvasara_versions_fingerprint(), false );
			uvasara_purge_all_caches();
			set_transient( 'uvasara_cache_notice', 1, 10 * MINUTE_IN_SECONDS );
		}
	}
);
add_action( 'upgrader_process_complete', 'uvasara_purge_all_caches', 20, 0 );
add_action( 'after_switch_theme', 'uvasara_purge_all_caches' );
add_action( 'udb_promo_berubah', 'uvasara_purge_all_caches', 10, 0 ); // Harga promo mulai, berakhir, atau diubah.
add_action( 'update_option_udb_settings', 'uvasara_purge_all_caches', 10, 0 ); // Harga paket diubah.

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'uvasara-cache',
				'title' => '⟳ ' . __( 'Bersihkan cache', 'uvasara' ),
				'href'  => wp_nonce_url( add_query_arg( array( 'action' => 'uvasara_purge', 'back' => rawurlencode( ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' ) ) ), admin_url( 'admin-post.php' ) ), 'uvasara_purge' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'meta'  => array( 'title' => __( 'Bersihkan cache halaman, CSS, dan JS setelah memperbarui tema/plugin', 'uvasara' ) ),
			)
		);
	},
	90
);

add_action(
	'admin_post_uvasara_purge',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'uvasara' ), 403 );
		}
		check_admin_referer( 'uvasara_purge' );
		uvasara_purge_all_caches();
		set_transient( 'uvasara_cache_notice', 2, 10 * MINUTE_IN_SECONDS );
		$back = isset( $_GET['back'] ) ? esc_url_raw( rawurldecode( wp_unslash( $_GET['back'] ) ) ) : admin_url();
		wp_safe_redirect( wp_validate_redirect( $back, admin_url() ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		$n = get_transient( 'uvasara_cache_notice' );
		if ( ! $n || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( 'uvasara_cache_notice' );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 1 === (int) $n ? __( 'Tema/plugin Uvasara diperbarui: cache halaman dan CSS sudah dibersihkan otomatis. Bila tampilan masih lama, bersihkan juga cache CDN (mis. Cloudflare) dan muat ulang peramban (Ctrl/Cmd + Shift + R).', 'uvasara' ) : __( 'Cache dibersihkan.', 'uvasara' ) ) . '</p></div>';
	}
);
