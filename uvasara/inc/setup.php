<?php
/**
 * Theme setup, menus and assets.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'uvasara', UVASARA_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 220, 'flex-height' => true, 'flex-width' => true ) );

	add_image_size( 'uvasara-card', 720, 540, true );
	add_image_size( 'uvasara-photo', 1200, 1500, false );

	register_nav_menus( array(
		'primary'        => __( 'Menu Utama', 'uvasara' ),
		'footer_produk'  => __( 'Footer — Produk', 'uvasara' ),
		'footer_acara'   => __( 'Footer — Untuk Acara', 'uvasara' ),
		'footer_sumber'  => __( 'Footer — Sumber', 'uvasara' ),
		'footer_legal'   => __( 'Footer — Legal', 'uvasara' ),
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	// Huruf di-host sendiri (assets/fonts): tanpa permintaan ke Google Fonts.
	wp_enqueue_style( 'uvasara-main', UVASARA_URI . '/assets/css/main.css', array(), UVASARA_VERSION . '.' . filemtime( UVASARA_DIR . '/assets/css/main.css' ) );

	wp_enqueue_script( 'uvasara-main', UVASARA_URI . '/assets/js/main.js', array(), UVASARA_VERSION . '.' . filemtime( UVASARA_DIR . '/assets/js/main.js' ), true );
	wp_localize_script( 'uvasara-main', 'UVASARA', array(
		'promoEnd'   => ( $uvasara_bar = uvasara_promo_bar() ) ? $uvasara_bar['end'] : 0,
		'gaId'       => uvasara_opt( 'ga_id' ),
	) );

	if ( is_singular( 'uvasara_album' ) ) {
		wp_enqueue_script( 'uvasara-qrcode', UVASARA_URI . '/assets/vendor/qrcode.js', array(), '1.4.4', true );
		wp_enqueue_script( 'uvasara-album', UVASARA_URI . '/assets/js/album.js', array( 'uvasara-qrcode' ), UVASARA_VERSION, true );
		wp_localize_script( 'uvasara-album', 'UVASARA_ALBUM', uvasara_album_js_data( get_queried_object_id() ) );
	}

	if ( is_singular( 'post' ) && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
} );

add_filter( 'body_class', function ( $classes ) {
	if ( uvasara_promo_bar() ) {
		$classes[] = 'has-promo';
	}
	return $classes;
} );

add_filter( 'excerpt_length', function () {
	return 24;
} );

add_filter( 'excerpt_more', function () {
	return '…';
} );

/**
 * Sekali jalan: pindahkan data dari tema lama "Adsterra" (sebelumnya bernama sama dengan prefix adsterra_).
 * Isian Customizer & menu, album, kisah tamu, tanya jawab, dan doa restu ikut ke Uvasara.
 */
add_action( 'after_setup_theme', function () {
	if ( get_option( 'uvasara_migrated_from_adsterra' ) ) {
		return;
	}
	global $wpdb;

	foreach ( array( 'album', 'kisah', 'faq' ) as $type ) {
		$wpdb->update( $wpdb->posts, array( 'post_type' => 'uvasara_' . $type ), array( 'post_type' => 'adsterra_' . $type ) );
	}
	$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = REPLACE( meta_key, '_adsterra_', '_uvasara_' ) WHERE meta_key LIKE '\\_adsterra\\_%'" ); // phpcs:ignore
	$wpdb->update( $wpdb->comments, array( 'comment_type' => 'uvasara_doa' ), array( 'comment_type' => 'adsterra_doa' ) );

	// WordPress sudah membuat theme_mods_uvasara saat tema diaktifkan, jadi isian lama digabungkan
	// tanpa menimpa yang sudah diatur di Uvasara.
	$old = get_option( 'theme_mods_adsterra' );
	if ( is_array( $old ) ) {
		$mods = get_option( 'theme_mods_uvasara' );
		$mods = is_array( $mods ) ? $mods : array();
		foreach ( $old as $key => $value ) {
			$key = 0 === strpos( (string) $key, 'adsterra_' ) ? 'uvasara_' . substr( $key, 9 ) : $key; // nav_menu_locations, custom_logo, dll. tetap.
			if ( ! array_key_exists( $key, $mods ) || ( 'nav_menu_locations' === $key && empty( $mods[ $key ] ) ) ) {
				$mods[ $key ] = $value;
			}
		}
		update_option( 'theme_mods_uvasara', $mods );
	}

	update_option( 'uvasara_migrated_from_adsterra', 1 );
}, 1 );

/**
 * Sekali jalan: kunci data album lama berawalan _mk_ diganti menjadi _uvs_ (post & komentar).
 */
add_action( 'after_setup_theme', function () {
	if ( get_option( 'uvasara_migrated_mk_keys' ) ) {
		return;
	}
	global $wpdb;
	$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = REPLACE( meta_key, '_mk_', '_uvs_' ) WHERE meta_key LIKE '\\_mk\\_%'" ); // phpcs:ignore
	$wpdb->query( "UPDATE {$wpdb->commentmeta} SET meta_key = REPLACE( meta_key, '_mk_', '_uvs_' ) WHERE meta_key LIKE '\\_mk\\_%'" ); // phpcs:ignore
	update_option( 'uvasara_migrated_mk_keys', 1 );
}, 2 );

/**
 * Situs berbahasa Indonesia: bila bahasa WordPress masih bawaan Inggris, tetapkan lang="id-ID"
 * untuk tema, portal, undangan, dan kamera. Situs dwibahasa (Polylang/WPML) tidak diubah.
 */
add_filter( 'language_attributes', function ( $output ) {
	if ( function_exists( 'pll_current_language' ) || has_action( 'wpml_add_language_selector' ) || 0 !== strpos( get_locale(), 'en' ) ) {
		return $output;
	}
	return preg_replace( '/lang="[^"]*"/', 'lang="id-ID"', $output );
} );

/**
 * Sekali jalan: buat halaman Fitur, Harga, dan Contoh Undangan dengan templatnya masing-masing.
 * Halaman yang sudah ada (berdasarkan templat atau slug) dipakai ulang, bukan diduplikasi.
 */
add_action( 'init', function () {
	if ( get_option( 'uvasara_pages_v2' ) ) {
		return;
	}
	$pages = array(
		array( 'page-templates/fitur.php', __( 'Fitur', 'uvasara' ), 'fitur' ),
		array( 'page-templates/harga.php', __( 'Harga', 'uvasara' ), 'harga' ),
		array( 'page-templates/contoh.php', __( 'Contoh Undangan', 'uvasara' ), 'contoh-undangan' ),
	);
	foreach ( $pages as $p ) {
		if ( uvasara_page_by_template( $p[0] ) ) {
			continue;
		}
		$existing = get_page_by_path( $p[2] );
		if ( $existing ) {
			update_post_meta( $existing->ID, '_wp_page_template', $p[0] );
			continue;
		}
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p[1],
			'post_name'    => $p[2],
			'post_content' => '',
			'meta_input'   => array( '_wp_page_template' => $p[0] ),
		) );
	}
	update_option( 'uvasara_pages_v2', 1 );
}, 30 );

/**
 * Sekali jalan: bila admin sudah memasang menu utama sendiri, tambahkan halaman Fitur, Contoh Undangan,
 * dan Harga yang belum ada di menu itu (menu bawaan tema sudah memuat semuanya).
 */
add_action( 'init', function () {
	if ( get_option( 'uvasara_menu_pages_v1' ) || ! get_option( 'uvasara_pages_v2' ) ) {
		return;
	}
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) ) {
		$menu  = (int) $locations['primary'];
		$items = wp_get_nav_menu_items( $menu );
		$have  = array();
		foreach ( (array) $items as $it ) {
			$have[] = (int) $it->object_id;
		}
		foreach ( array( 'page-templates/fitur.php', 'page-templates/contoh.php', 'page-templates/harga.php' ) as $tpl ) {
			$page = uvasara_page_by_template( $tpl );
			if ( $page && ! in_array( $page, $have, true ) ) {
				wp_update_nav_menu_item( $menu, 0, array(
					'menu-item-object-id' => $page,
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
				) );
			}
		}
	}
	update_option( 'uvasara_menu_pages_v1', 1 );
}, 40 );

/** Sekali jalan: hapus label hero lama "Untuk Pawiwahan & Acara Keluarga" dari Customizer. */
add_action( 'init', function () {
	if ( get_option( 'uvasara_hero_eyebrow_v2' ) ) {
		return;
	}
	$v = (string) get_theme_mod( 'uvasara_hero_eyebrow', '' );
	if ( '' !== $v && false !== stripos( $v, 'pawiwahan' ) ) {
		remove_theme_mod( 'uvasara_hero_eyebrow' );
	}
	update_option( 'uvasara_hero_eyebrow_v2', 1 );
}, 40 );


/*
 * Sekali jalan (copy v3, panduan branding "Undangan untuk Beragam Acara"): hapus teks hero lama
 * yang tersimpan di Customizer agar copy baru tampil. Pemilik tetap bisa mengubahnya lagi.
 */
add_action( 'init', function () {
	if ( get_option( 'uvasara_copy_v3b' ) ) {
		return;
	}
	foreach ( array( 'hero_eyebrow', 'hero_title_1', 'hero_title_2', 'hero_text', 'cta_text', 'video_text', 'pricing_note' ) as $k ) {
		remove_theme_mod( 'uvasara_' . $k );
	}
	update_option( 'uvasara_copy_v3b', 1 );
}, 41 );
