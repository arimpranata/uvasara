<?php
/**
 * Galeri foto tamu & QR di halaman undangan.
 *
 * Shortcode: [galeri_tamu id="123" judul="Galeri Tamu"]  dan  [qr_kamera_tamu id="123"]
 * Hook tema/plugin: do_action( 'uvk_galeri', $post_id );
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

function uvk_enqueue_front() {
	wp_enqueue_style( 'uvk-galeri', UVK_URL . 'assets/gallery.css', array(), UVK_VERSION );
	wp_register_script( 'uvk-qrcode', UVK_URL . 'assets/vendor/qrcode.js', array(), '1.4.4', true );
	wp_enqueue_script( 'uvk-galeri', UVK_URL . 'assets/gallery.js', array( 'uvk-qrcode' ), UVK_VERSION, true );
	wp_localize_script( 'uvk-galeri', 'UVK_GALERI', array( 'api' => esc_url_raw( rest_url( 'uvk/v1/galeri/' ) ) ) );
}

/**
 * HTML galeri. Tetap dirender saat kosong agar foto pertama bisa muncul tanpa muat ulang.
 */
function uvk_gallery_html( $post_id, $title = '', $enqueue = true ) {
	static $done = array();
	if ( isset( $done[ $post_id ] ) || ! uvk_is_invitation( $post_id ) ) {
		return '';
	}
	$done[ $post_id ] = true;
	if ( $enqueue ) {
		uvk_enqueue_front();
	}

	$open   = uvk_gallery_open( $post_id );
	$photos = $open ? uvk_photos( $post_id ) : array();
	$title  = $title ? $title : __( 'Galeri dari Para Tamu', 'uvasara-kamera' );
	$state  = uvk_state( $post_id );

	ob_start();
	?>
	<section class="uvk-galeri" id="galeri-tamu" data-uvk-galeri="<?php echo (int) $post_id; ?>" data-live="<?php echo 'selesai' === $state && $open ? '0' : '1'; ?>">
		<p class="uvk-galeri__eyebrow"><?php esc_html_e( 'Kamera Tamu', 'uvasara-kamera' ); ?></p>
		<h2 class="uvk-galeri__title"><?php echo esc_html( $title ); ?></h2>
		<p class="uvk-galeri__lead" data-uvk-count="<?php echo count( $photos ); ?>">
			<?php
			if ( ! $open ) {
				$ts = uvk_reveal_ts( $post_id );
				/* translators: 1: date, 2: time */
				printf( esc_html__( 'Foto dari tamu terbuka di sini pada %1$s, pukul %2$s.', 'uvasara-kamera' ), esc_html( uvk_fmt( $post_id, $ts, 'j F Y' ) ), esc_html( uvk_fmt( $post_id, $ts, 'H:i' ) ) );
			} elseif ( $photos ) {
				/* translators: %s: number of photos */
				printf( esc_html( _n( '%s momen diabadikan oleh tamu.', '%s momen diabadikan oleh tamu.', count( $photos ), 'uvasara-kamera' ) ), '<b>' . esc_html( number_format_i18n( count( $photos ) ) ) . '</b>' );
			} else {
				esc_html_e( 'Foto dari tamu akan muncul di sini.', 'uvasara-kamera' );
			}
			?>
		</p>
		<div class="uvk-galeri__grid" data-uvk-grid>
			<?php foreach ( $photos as $p ) : ?>
				<figure class="uvk-foto" data-id="<?php echo (int) $p['id']; ?>">
					<a href="<?php echo esc_url( $p['full'] ); ?>" data-uvk-lightbox data-nama="<?php echo esc_attr( $p['nama'] ); ?>">
						<img src="<?php echo esc_url( $p['thumb'] ); ?>" alt="<?php echo esc_attr( sprintf( __( 'Foto dari %s', 'uvasara-kamera' ), $p['nama'] ) ); ?>" loading="lazy" width="<?php echo (int) $p['w']; ?>" height="<?php echo (int) $p['h']; ?>">
					</a>
					<figcaption><?php echo esc_html( $p['nama'] ); ?> <span><?php echo esc_html( $p['jam'] ); ?></span></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * QR kamera. Bila halaman undangan dibuka dengan ?to=Nama, nama itu ikut ke kamera.
 */
function uvk_qr_html( $post_id, $label = '' ) {
	if ( ! uvk_is_invitation( $post_id ) ) {
		return '';
	}
	uvk_enqueue_front();

	$url   = uvk_camera_url( $post_id );
	$param = uvk_opt( 'name_param' );
	if ( $param && ! empty( $_GET[ $param ] ) ) { // phpcs:ignore
		$url = add_query_arg( $param, rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) ), $url ); // phpcs:ignore
	}
	$label = $label ? $label : __( 'Pindai untuk ikut memotret', 'uvasara-kamera' );

	ob_start();
	?>
	<div class="uvk-qr">
		<div class="uvk-qr__code" data-uvk-qr="<?php echo esc_url( $url ); ?>"></div>
		<p class="uvk-qr__label"><?php echo esc_html( $label ); ?></p>
		<p class="uvk-qr__sub"><?php printf( esc_html__( 'Setiap tamu bisa mengambil %d foto saat acara berlangsung — tanpa aplikasi.', 'uvasara-kamera' ), (int) uvk_opt( 'shots' ) ); ?></p>
		<a class="uvk-qr__link" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Buka kamera di ponsel ini', 'uvasara-kamera' ); ?></a>
	</div>
	<?php
	return ob_get_clean();
}

function uvk_shortcode_post_id( $atts ) {
	$id = isset( $atts['id'] ) ? absint( $atts['id'] ) : 0;
	return $id ? $id : get_the_ID();
}

add_shortcode( 'galeri_tamu', function ( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0, 'judul' => '' ), $atts, 'galeri_tamu' );
	return uvk_gallery_html( uvk_shortcode_post_id( $atts ), $atts['judul'] );
} );

add_shortcode( 'qr_kamera_tamu', function ( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0, 'label' => '' ), $atts, 'qr_kamera_tamu' );
	return uvk_qr_html( uvk_shortcode_post_id( $atts ), $atts['label'] );
} );

add_action( 'uvk_galeri', function ( $post_id = 0 ) {
	echo uvk_gallery_html( $post_id ? $post_id : get_the_ID() ); // phpcs:ignore
} );

// Galeri otomatis di akhir isi undangan.
add_filter( 'the_content', function ( $content ) {
	if ( ! uvk_opt( 'auto_gallery' ) || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id = get_the_ID();
	if ( ! uvk_is_invitation( $id ) || has_shortcode( $content, 'galeri_tamu' ) ) {
		return $content;
	}
	return $content . uvk_gallery_html( $id );
}, 20 );

// Cadangan: undangan yang tidak memakai the_content (template plugin sendiri) tetap mendapat galeri di bawah halaman.
add_action( 'wp_footer', function () {
	if ( ! uvk_opt( 'auto_gallery' ) || ! is_singular() ) {
		return;
	}
	$id = get_queried_object_id();
	if ( uvk_is_invitation( $id ) ) {
		echo uvk_gallery_html( $id ); // phpcs:ignore — kosong bila sudah tampil.
	}
}, 5 );
