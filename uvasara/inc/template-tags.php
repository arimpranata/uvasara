<?php
/**
 * Template helpers, ornaments and icons.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

/**
 * First published page using a given page template.
 */
function uvasara_page_by_template( $template ) {
	$pages = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'meta_key'       => '_wp_page_template',
		'meta_value'     => $template,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	return $pages ? (int) $pages[0] : 0;
}

/**
 * Permalink of the page using a template, or a fallback.
 */
function uvasara_template_url( $template, $fallback = '' ) {
	$id = uvasara_page_by_template( $template );
	return $id ? get_permalink( $id ) : ( $fallback ? $fallback : home_url( '/' ) );
}

/**
 * URL of a bundled theme photo (assets/img/{name}.jpg).
 */
function uvasara_img( $name ) {
	// Versi = waktu berkas, agar foto pengganti dengan nama sama tidak tertahan cache peramban/CDN.
	$file = UVASARA_DIR . '/assets/img/' . $name . '.jpg';
	$ver  = file_exists( $file ) ? '?v=' . filemtime( $file ) : '';
	return UVASARA_URI . '/assets/img/' . $name . '.jpg' . $ver;
}

function uvasara_rupiah( $amount ) {
	return 'Rp' . number_format( (int) $amount, 0, ',', '.' );
}

/**
 * Gunungan (kayonan) — the wayang "tree of life" used as the brand's motif.
 */
function uvasara_gunungan( $class = '' ) {
	return '<svg class="gunungan ' . esc_attr( $class ) . '" viewBox="0 0 120 160" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">'
		. '<path d="M60 4C74 26 110 62 114 104c2 24-14 36-54 36S4 128 6 104C10 62 46 26 60 4Z"/>'
		. '<path d="M60 18c12 18 40 48 43 84 2 20-11 28-43 28s-45-8-43-28c3-36 31-66 43-84Z" opacity=".6"/>'
		. '<path d="M60 30v72"/>'
		. '<path d="M60 48c12-6 22 2 18 10-3 6-10 2-8-2M60 48c-12-6-22 2-18 10 3 6 10 2 8-2"/>'
		. '<path d="M60 70c16-6 30 4 25 14-4 7-13 2-10-3M60 70c-16-6-30 4-25 14 4 7 13 2 10-3"/>'
		. '<path d="M60 36c5-3 9 0 7 4M60 36c-5-3-9 0-7 4"/>'
		. '<path d="M42 114 60 102l18 12M46 114v16h28v-16M55 130v-9h10v9"/>'
		. '<path d="M60 140v16M52 156h16"/>'
		. '</svg>';
}

/**
 * Small filled gunungan mark for the logo.
 */
function uvasara_mark() {
	return '<svg class="brand-mark" viewBox="0 0 24 30" aria-hidden="true"><path fill="currentColor" d="M12 0c3 5 10 12 11 20 .4 5-3 7-11 7S.6 25 1 20C2 12 9 5 12 0Z"/><path d="M12 7v15M12 12c3-1.5 5 .5 4 2.5M12 12c-3-1.5-5 .5-4 2.5M12 17c3.5-1.5 6 1 5 3M12 17c-3.5-1.5-6 1-5 3" stroke="var(--bg)" stroke-width="1.2" fill="none" stroke-linecap="round"/><path d="M12 27v3" stroke="currentColor" stroke-width="1.6"/></svg>';
}

/**
 * Patra-style divider ornament.
 */
function uvasara_ornament( $class = '' ) {
	return '<svg class="ornament ' . esc_attr( $class ) . '" viewBox="0 0 220 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"><path d="M0 12h78M142 12h78"/><path d="M78 12c6-7 14-6 13 0-1 4-6 3-5 0M142 12c-6-7-14-6-13 0 1 4 6 3 5 0"/><path d="M110 2l9 10-9 10-9-10 9-10Z"/><path d="M110 7l4 5-4 5-4-5 4-5Z" fill="currentColor"/><circle cx="94" cy="12" r="1.4" fill="currentColor"/><circle cx="126" cy="12" r="1.4" fill="currentColor"/></svg>';
}

/**
 * Carved corner (karang) for framed cards.
 */
function uvasara_corner( $pos ) {
	return '<svg class="corner corner--' . esc_attr( $pos ) . '" viewBox="0 0 40 40" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"><path d="M2 38V14C2 6 6 2 14 2h24"/><path d="M8 38V18c0-6 4-10 10-10h20" opacity=".55"/><path d="M14 15c5-1 8 4 5 7-2 2-5 0-3-2"/></svg>';
}

function uvasara_corners() {
	return uvasara_corner( 'tl' ) . uvasara_corner( 'tr' ) . uvasara_corner( 'bl' ) . uvasara_corner( 'br' );
}

/**
 * Section eyebrow label with a tiny gunungan.
 */
function uvasara_label( $text ) {
	return '<p class="eyebrow">' . uvasara_mark() . '<span>' . esc_html( $text ) . '</span></p>';
}

/**
 * Inline line icons.
 */
function uvasara_icon( $name ) {
	$paths = array(
		'camera'   => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
		'qr'       => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2v2M14 18h2v2M18 18h2v2"/>',
		'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2 .6 3 2.8 3 6"/>',
		'lock'     => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'play'     => '<path d="M8 5l11 7-11 7z"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
		'flip'     => '<path d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3M18 3v4h-4M6 21v-4h4"/>',
		'check'    => '<path d="M5 12l5 5 9-10"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
		'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h10"/>',
		'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
		'film'     => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 3v18M16 3v18M4 8h4M4 13h4M4 18h4M16 8h4M16 13h4M16 18h4"/>',
		'link'     => '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>',
		'list'     => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
		'clock'    => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>';
}

/**
 * Brand (custom logo or wordmark).
 */
function uvasara_brand() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	printf(
		'<a class="brand" href="%1$s" rel="home">%2$s<span>%3$s</span></a>',
		esc_url( home_url( '/' ) ),
		uvasara_mark(), // phpcs:ignore
		esc_html( get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : 'Uvasara' )
	);
}

/**
 * Harga: halaman bertemplat Harga bila ada, selain itu bagian #harga di beranda.
 */
function uvasara_harga_url() {
	return uvasara_template_url( 'page-templates/harga.php', home_url( '/' ) . '#harga' );
}

/** Halaman Fitur, atau bagian fitur di beranda. */
function uvasara_fitur_url() {
	return uvasara_template_url( 'page-templates/fitur.php', home_url( '/' ) . '#fitur' );
}

/** Halaman Contoh Undangan per kategori, atau contoh pernikahan di portal. */
function uvasara_contoh_url() {
	$fallback = class_exists( 'UDB_Portal' ) ? UDB_Portal::url( 'contoh/wiwaha' ) : home_url( '/' ) . '#ragam';
	return uvasara_template_url( 'page-templates/contoh.php', $fallback );
}

/**
 * Menu buatan admin: sembunyikan tautan yang menyesatkan pengunjung
 * (RAB Pernikahan berakhir di halaman masuk, "Kabar" kembali ke beranda).
 */
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	$home = trailingslashit( home_url( '/' ) );
	return array_filter( $items, function ( $item ) use ( $home ) {
		if ( ! is_user_logged_in() && function_exists( 'uvc_app_url' ) && 0 === strpos( $item->url, uvc_app_url() ) ) {
			return false;
		}
		return ! ( in_array( $item->title, array( 'Kabar', 'Blog' ), true ) && trailingslashit( $item->url ) === $home );
	} );
} );

/**
 * Menu with sensible default links when no menu is assigned yet.
 */
function uvasara_menu( $location, $class = 'menu' ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => $class,
			'depth'          => 'primary' === $location ? 2 : 1,
		) );
		return;
	}

	$home     = home_url( '/' );
	$blog     = get_option( 'page_for_posts' ) ? array( __( 'Blog', 'uvasara' ) => get_permalink( get_option( 'page_for_posts' ) ) ) : array();
	$harga    = uvasara_harga_url();
	$acara    = uvasara_template_url( 'page-templates/acara.php', $home . '#cara-kerja' );
	$privacy  = get_privacy_policy_url() ? array( __( 'Privasi', 'uvasara' ) => get_privacy_policy_url() ) : array();
	$biaya    = function_exists( 'uvc_app_url' ) && is_user_logged_in() ? uvc_app_url() : ''; // Di balik login: tamu situs tidak diberi tautan yang berakhir di halaman masuk.
	$defaults = array(
		'primary'       => array(
			__( 'Beranda', 'uvasara' ) => $home,
			__( 'Fitur', 'uvasara' )   => uvasara_fitur_url(),
		) + ( uvasara_udb_active() ? array( __( 'Contoh Undangan', 'uvasara' ) => uvasara_contoh_url() ) : array() ) + array(
			__( 'Harga', 'uvasara' )      => $harga,
		) + ( class_exists( 'UDB_Mitra' ) ? array( __( 'Mitra', 'uvasara' ) => uvasara_mitra_url() ) : array() ) + ( function_exists( 'uvc_app_url' ) ? array( __( 'RAB Pernikahan', 'uvasara' ) => $biaya ? $biaya : uvasara_fitur_url() . '#rencana-biaya' ) : array() ) + $blog,
		'footer_produk' => array(
			__( 'Fitur', 'uvasara' )      => uvasara_fitur_url(),
			__( 'Contoh Undangan', 'uvasara' ) => uvasara_contoh_url(),
			__( 'Cara Kerja', 'uvasara' ) => uvasara_fitur_url() . '#cara-kerja',
			__( 'Harga', 'uvasara' )      => $harga,
			__( 'Tanya Jawab', 'uvasara' ) => $home . '#tanya',
		) + ( class_exists( 'UDB_Mitra' ) ? array( __( 'Program Mitra', 'uvasara' ) => uvasara_mitra_url() ) : array() ) + ( class_exists( 'UDB_Leads' ) ? array( __( 'Kerja Sama WO & EO', 'uvasara' ) => uvasara_b2b_url() ) : array() ) + ( $biaya ? array( __( 'RAB Pernikahan Bali', 'uvasara' ) => $biaya ) : array() ),
		'footer_acara'  => array(
			__( 'Pernikahan', 'uvasara' )          => uvasara_contoh_url() . '#pernikahan',
			__( 'Upacara Adat Bali', 'uvasara' )   => uvasara_contoh_url() . '#upacara',
			__( 'Perayaan', 'uvasara' )            => uvasara_contoh_url() . '#perayaan',
			__( 'Bisnis & Organisasi', 'uvasara' ) => uvasara_contoh_url() . '#bisnis',
		),
		'footer_sumber' => $blog + array(
			__( 'Preset film', 'uvasara' ) => uvasara_fitur_url() . '#preset',
			__( 'Kontak', 'uvasara' )       => 'mailto:' . uvasara_opt( 'contact_email' ),
			__( 'Masuk', 'uvasara' )        => uvasara_login_url(),
		),
		'footer_legal'  => $privacy + array(
			__( 'Pengaturan cookie', 'uvasara' ) => '#cookie',
		),
	);

	if ( empty( $defaults[ $location ] ) ) {
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $defaults[ $location ] as $label => $url ) {
		$attr = '#cookie' === $url ? ' data-cookie-open' : '';
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( $url ), $attr, esc_html( $label ) ); // phpcs:ignore
	}
	echo '</ul>';
}

/**
 * Language switcher (Polylang / WPML if active).
 */
function uvasara_language_switcher() {
	if ( function_exists( 'pll_the_languages' ) ) {
		$langs = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0 ) );
		if ( $langs ) {
			echo '<div class="lang">';
			$i = 0;
			foreach ( $langs as $lang ) {
				if ( $i++ ) {
					echo '<span>/</span>';
				}
				printf(
					'<a href="%s" class="%s" lang="%s">%s</a>',
					esc_url( $lang['url'] ),
					$lang['current_lang'] ? 'is-active' : '',
					esc_attr( $lang['locale'] ),
					esc_html( strtoupper( $lang['slug'] ) )
				);
			}
			echo '</div>';
		}
		return;
	}
	if ( has_action( 'wpml_add_language_selector' ) ) {
		echo '<div class="lang">';
		do_action( 'wpml_add_language_selector' );
		echo '</div>';
	}
}

/**
 * Card-style post meta.
 */
function uvasara_post_meta() {
	$cats = get_the_category();
	printf(
		'<p class="post-meta">%s<time datetime="%s">%s</time> · %s</p>',
		$cats ? '<span class="tag">' . esc_html( $cats[0]->name ) . '</span>' : '',
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date() ),
		/* translators: %d: minutes */
		esc_html( sprintf( __( '%d menit baca', 'uvasara' ), max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) ) ) )
	);
}

/**
 * Kalimat batas Kamera Tamu dari pengaturan plugin yang benar-benar berlaku
 * (bukan angka tetap), mis. "Maksimal 25 peserta dan 150 foto per acara, dengan batas 15 foto per peserta."
 */
function uvasara_kamera_limit_text() {
	if ( ! function_exists( 'uvk_opt' ) ) {
		return '';
	}
	/* translators: 1: max participants, 2: max photos per event, 3: photos per participant */
	return sprintf( __( 'Maksimal %1$s peserta dan %2$s foto per acara, dengan batas %3$s foto per peserta.', 'uvasara' ), number_format_i18n( (int) uvk_opt( 'max_tamu' ) ), number_format_i18n( (int) uvk_opt( 'max_foto' ) ), number_format_i18n( (int) uvk_opt( 'shots' ) ) );
}

/** Apakah paket (kunci UDB_Paket) menyertakan Kamera Tamu. */
function uvasara_paket_has_kamera( $key ) {
	if ( ! $key || ! class_exists( 'UDB_Paket' ) ) {
		return false;
	}
	$all = UDB_Paket::all();
	return ! empty( $all[ $key ]['fitur']['kamera'] );
}
