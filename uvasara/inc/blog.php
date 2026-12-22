<?php
/**
 * Blog: halaman Blog, pengaturan Membaca, dan pemasangan artikel awal (sekali jalan).
 *
 * Saat pertama dibuka oleh administrator setelah tema diperbarui:
 * - membuat halaman "Blog" (dan halaman "Beranda" bila beranda masih berupa daftar tulisan),
 *   lalu mengatur Pengaturan → Membaca: beranda statis + halaman tulisan = Blog.
 *   Tampilan beranda tidak berubah karena tetap memakai front-page.php.
 * - memasang artikel dari inc/blog-posts.php (yang slug-nya belum ada) lengkap dengan kategori,
 *   tag, gambar unggulan, dan meta Rank Math.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

require_once UVASARA_DIR . '/inc/blog-posts.php';

const UVASARA_BLOG_VERSION = '2';

add_action(
	'admin_init',
	function () {
		if ( get_option( 'uvasara_blog_v' ) === UVASARA_BLOG_VERSION || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		update_option( 'uvasara_blog_v', UVASARA_BLOG_VERSION ); // Tandai dulu agar tidak berjalan ganda.
		$n = uvasara_blog_install();
		set_transient( 'uvasara_blog_notice', $n, HOUR_IN_SECONDS );
	}
);

add_action(
	'admin_notices',
	function () {
		$n = get_transient( 'uvasara_blog_notice' );
		if ( false === $n || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( 'uvasara_blog_notice' );
		$blog = (int) get_option( 'page_for_posts' );
		printf(
			'<div class="notice notice-success is-dismissible"><p>%1$s %2$s</p></div>',
			esc_html( sprintf( __( 'Blog Uvasara siap: %d artikel baru dipasang dan halaman Blog dibuat.', 'uvasara' ), (int) $n ) ),
			$blog ? '<a href="' . esc_url( get_permalink( $blog ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Lihat Blog', 'uvasara' ) . ' ↗</a> · <a href="' . esc_url( admin_url( 'edit.php' ) ) . '">' . esc_html__( 'Kelola artikel', 'uvasara' ) . '</a>' : ''
		);
	}
);

/** Halaman Blog + pengaturan Membaca. Mengembalikan ID halaman Blog. */
function uvasara_blog_setup_pages() {
	$blog = (int) get_option( 'page_for_posts' );
	if ( ! $blog ) {
		$p    = get_page_by_path( 'blog' );
		$blog = $p ? (int) $p->ID : (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Blog', 'post_name' => 'blog' ) );
	}
	if ( 'page' !== get_option( 'show_on_front' ) || ! get_option( 'page_on_front' ) ) {
		$p     = get_page_by_path( 'beranda' );
		$front = $p ? (int) $p->ID : (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Beranda', 'post_name' => 'beranda' ) );
		update_option( 'page_on_front', $front );
		update_option( 'show_on_front', 'page' );
	}
	update_option( 'page_for_posts', $blog );
	return $blog;
}

/** Salin gambar tema/plugin ke Media sebagai gambar unggulan. */
function uvasara_blog_image( $src, $post_id, $title ) {
	list( $where, $file ) = $src;
	$path = 'plugin' === $where && defined( 'UDB_DIR' ) ? UDB_DIR . 'assets/images/types/' . $file : UVASARA_DIR . '/assets/img/' . $file;
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	copy( $path, $tmp );
	$id = media_handle_sideload( array( 'name' => sanitize_file_name( get_post_field( 'post_name', $post_id ) . '-' . $file ), 'tmp_name' => $tmp ), $post_id, $title );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	update_post_meta( $id, '_uvasara_img_v', (string) filemtime( $path ) );
	return (int) $id;
}

/* Sekali jalan (1.19.1): nama paket baru di artikel bawaan yang sudah terpasang dan jawaban FAQ tersimpan. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'uvasara_nama_paket_v1' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		update_option( 'uvasara_nama_paket_v1', 1 );
		$ganti = array(
			'<strong>Silver</strong>'     => '<strong>Kalih</strong>',
			'<strong>Gold</strong>'       => '<strong>Tige</strong>',
			'<strong>Titanium</strong>'   => '<strong>Papat</strong>',
			'paket Gold ke atas'          => 'paket Tige ke atas',
			'paket Gold dan Titanium'     => 'paket Tige dan Papat',
		);
		foreach ( uvasara_blog_posts() as $a ) {
			$p   = get_page_by_path( $a['slug'], OBJECT, 'post' );
			$new = $p ? strtr( $p->post_content, $ganti ) : '';
			if ( $p && $new !== $p->post_content ) {
				wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $new ) ) );
			}
		}
		$teks = get_theme_mod( 'uvasara_kebijakan_kerja' );
		if ( is_string( $teks ) && '' !== $teks ) {
			set_theme_mod( 'uvasara_kebijakan_kerja', preg_replace( array( '/\bBronze\b/', '/\bSilver\b/', '/\bGold\b/', '/\bTitanium\b/' ), array( 'Siki', 'Kalih', 'Tige', 'Papat' ), $teks ) );
		}
	}
);

function uvasara_blog_install() {
	uvasara_blog_setup_pages();
	$links = array(
		'{fitur}'    => uvasara_fitur_url(),
		'{harga}'    => uvasara_harga_url(),
		'{contoh}'   => uvasara_contoh_url(),
		'{buat}'     => uvasara_cta_url(),
		'{reseller}' => uvasara_mitra_url(),
	);
	$made = array();
	$i    = 0;
	foreach ( uvasara_blog_posts() as $a ) {
		if ( get_page_by_path( $a['slug'], OBJECT, 'post' ) ) {
			continue;
		}
		$cat = term_exists( $a['category'], 'category' );
		if ( ! $cat ) {
			$cat = wp_insert_term( $a['category'], 'category' );
		}
		$cat = is_array( $cat ) ? (int) $cat['term_id'] : 0;
		$id  = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $a['title'],
				'post_name'     => $a['slug'],
				'post_excerpt'  => $a['excerpt'],
				'post_content'  => strtr( trim( $a['content'] ), $links ),
				'post_author'   => get_current_user_id(),
				'post_category' => $cat ? array( $cat ) : array(),
				'tags_input'    => $a['tags'],
				// Tanggal berjarak satu hari agar urutan di Blog rapi (terbaru = artikel pertama).
				'post_date'     => ! empty( $a['date'] ) ? $a['date'] : wp_date( 'Y-m-d H:i:s', time() - $i * DAY_IN_SECONDS ),
			),
			true
		);
		$i++;
		if ( is_wp_error( $id ) ) {
			continue;
		}
		$img = uvasara_blog_image( $a['image'], $id, $a['title'] );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
		foreach (
			array(
				'rank_math_title'                => $a['seo']['title'],
				'rank_math_description'          => $a['seo']['desc'],
				'rank_math_focus_keyword'        => implode( ',', $a['seo']['kw'] ),
				'rank_math_facebook_title'       => $a['seo']['title'],
				'rank_math_facebook_description' => $a['seo']['desc'],
				'rank_math_twitter_use_facebook' => 'on',
			) as $k => $v
		) {
			update_post_meta( $id, $k, $v );
		}
		$made[ $a['slug'] ] = $id;
	}
	// Tautan antarartikel: {post:slug} → alamat artikel.
	$all = array();
	foreach ( uvasara_blog_posts() as $a ) {
		$p = get_page_by_path( $a['slug'], OBJECT, 'post' );
		if ( $p ) {
			$all[ '{post:' . $a['slug'] . '}' ] = get_permalink( $p );
		}
	}
	foreach ( $made as $id ) {
		$c = get_post_field( 'post_content', $id );
		$n = strtr( $c, $all );
		if ( $n !== $c ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $n ) );
		}
	}
	uvasara_blog_refresh_images();
	if ( function_exists( 'uvasara_rank_math_active' ) && uvasara_rank_math_active() ) {
		uvasara_seo_apply( false ); // Meta Beranda & Blog (beranda kini halaman statis).
	}
	flush_rewrite_rules( false );
	return count( $made );
}

/**
 * Sekali jalan (blog v2): ganti gambar unggulan artikel yang dulu disalin dari foto tema lama
 * (ragam-bali.jpg versi lama memuat model non-lokal) dengan foto tema terbaru.
 */
function uvasara_blog_refresh_images() {
	foreach ( uvasara_blog_posts() as $a ) {
		if ( 'theme' !== $a['image'][0] || 'ragam-bali.jpg' !== $a['image'][1] ) {
			continue;
		}
		$p = get_page_by_path( $a['slug'], OBJECT, 'post' );
		if ( ! $p ) {
			continue;
		}
		$old = (int) get_post_thumbnail_id( $p );
		if ( $old && get_post_meta( $old, '_uvasara_img_v', true ) === (string) filemtime( UVASARA_DIR . '/assets/img/ragam-bali.jpg' ) ) {
			continue; // Sudah memakai foto terbaru.
		}
		$new = uvasara_blog_image( $a['image'], $p->ID, $a['title'] );
		if ( ! $new ) {
			continue;
		}
		set_post_thumbnail( $p->ID, $new );
		if ( $old && $old !== $new ) {
			wp_delete_attachment( $old, true ); // Hapus salinan foto lama dari Media.
		}
	}
}
