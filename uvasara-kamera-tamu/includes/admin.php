<?php
/**
 * Kotak "Kamera Tamu" di layar ubah undangan: QR, jadwal, moderasi foto.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', function ( $post_type ) {
	if ( ! in_array( $post_type, (array) uvk_opt( 'post_types' ), true ) ) {
		return;
	}
	// Undangan Digital Bali 2.2+: sudah ada tab Kamera Tamu & Galeri Foto di editornya.
	if ( uvk_udb_hooks() && UDB_POST_TYPE === $post_type ) {
		return;
	}
	add_meta_box( 'uvk-kamera', __( 'Kamera Tamu', 'uvasara-kamera' ), 'uvk_meta_box', $post_type, 'normal', 'high' );
} );

function uvk_meta_box( $post ) {
	global $wpdb;
	wp_nonce_field( 'uvk_meta', 'uvk_meta_nonce' );
	$dt     = function ( $v ) {
		list( $ts ) = uvk_parse_date( $v );
		return $ts ? wp_date( 'Y-m-d\TH:i', $ts ) : '';
	};
	$state  = uvk_state( $post->ID );
	list( $start, $end ) = uvk_window( $post->ID );
	$photos = uvk_photos( $post->ID, '' );
	$guests = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . uvk_table( 'tamu' ) . ' WHERE post_id = %d', $post->ID ) ); // phpcs:ignore
	$labels = array(
		'belum'   => __( 'Belum dimulai', 'uvasara-kamera' ),
		'aktif'   => __( 'Aktif', 'uvasara-kamera' ),
		'selesai' => __( 'Selesai', 'uvasara-kamera' ),
	);
	?>
	<div class="uvk-box">
		<?php if ( 'publish' !== $post->post_status ) : ?>
			<p class="uvk-box__warn"><?php esc_html_e( 'Terbitkan undangan ini agar QR bisa dipakai tamu.', 'uvasara-kamera' ); ?></p>
		<?php endif; ?>
		<div class="uvk-box__cols">
			<div class="uvk-box__qr">
				<div data-uvk-admin-qr="<?php echo esc_url( uvk_camera_url( $post->ID ) ); ?>" data-title="<?php echo esc_attr( uvk_frame_text( $post->ID ) ); ?>"></div>
				<p><input type="text" readonly class="widefat" value="<?php echo esc_url( uvk_camera_url( $post->ID ) ); ?>" onclick="this.select()"></p>
				<p>
					<button type="button" class="button" data-uvk-qr-png><?php esc_html_e( 'Unduh QR (PNG)', 'uvasara-kamera' ); ?></button>
					<a class="button" href="<?php echo esc_url( uvk_camera_url( $post->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Coba kamera', 'uvasara-kamera' ); ?></a>
				</p>
				<p class="description"><?php esc_html_e( 'Tempel QR di undangan cetak/meja, atau pakai shortcode [qr_kamera_tamu] di halaman undangan.', 'uvasara-kamera' ); ?></p>
			</div>
			<div class="uvk-box__form">
				<p><strong><?php esc_html_e( 'Status kamera:', 'uvasara-kamera' ); ?></strong>
					<span class="uvk-pill uvk-pill--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $labels[ $state ] ); ?></span>
					<?php if ( $start ) : ?>
						<br><span class="description"><?php echo esc_html( wp_date( 'j M Y H:i', $start ) . ' – ' . wp_date( 'j M Y H:i', $end ) ); ?></span>
					<?php else : ?>
						<br><span class="description"><?php esc_html_e( 'Belum ada jadwal: kamera aktif kapan saja.', 'uvasara-kamera' ); ?></span>
					<?php endif; ?>
				</p>
				<p><label><?php esc_html_e( 'Acara mulai', 'uvasara-kamera' ); ?><br>
					<input type="datetime-local" name="uvk_mulai" value="<?php echo esc_attr( $dt( get_post_meta( $post->ID, '_uvk_mulai', true ) ) ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Acara selesai', 'uvasara-kamera' ); ?><br>
					<input type="datetime-local" name="uvk_selesai" value="<?php echo esc_attr( $dt( get_post_meta( $post->ID, '_uvk_selesai', true ) ) ); ?>"></label></p>
				<?php if ( uvk_opt( 'date_key' ) ) : ?>
					<p class="description"><?php printf( esc_html__( 'Kosongkan untuk memakai tanggal dari plugin undangan (meta "%s").', 'uvasara-kamera' ), esc_html( uvk_opt( 'date_key' ) ) ); ?></p>
				<?php endif; ?>
				<p><label><?php esc_html_e( 'Tulisan bingkai polaroid', 'uvasara-kamera' ); ?><br>
					<input type="text" class="widefat" maxlength="40" name="uvk_bingkai" value="<?php echo esc_attr( get_post_meta( $post->ID, '_uvk_bingkai', true ) ); ?>" placeholder="<?php echo esc_attr( wp_strip_all_tags( get_the_title( $post ) ) ); ?>"></label></p>
				<p><?php printf( esc_html__( '%1$d tamu · %2$d foto', 'uvasara-kamera' ), (int) $guests, count( $photos ) ); ?></p>
			</div>
		</div>

		<?php if ( $photos ) : ?>
			<h4><?php esc_html_e( 'Foto dari tamu', 'uvasara-kamera' ); ?></h4>
			<div class="uvk-box__photos">
				<?php foreach ( $photos as $p ) : ?>
					<figure class="uvk-adm-foto is-<?php echo esc_attr( $p['status'] ); ?>" data-foto="<?php echo (int) $p['id']; ?>">
						<a href="<?php echo esc_url( $p['full'] ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $p['thumb'] ); ?>" alt="" loading="lazy"></a>
						<figcaption><?php echo esc_html( $p['nama'] . ' · ' . $p['jam'] ); ?></figcaption>
						<div>
							<button type="button" class="button-link" data-status="tampil"><?php esc_html_e( 'Tampilkan', 'uvasara-kamera' ); ?></button>
							<button type="button" class="button-link" data-status="sembunyi"><?php esc_html_e( 'Sembunyikan', 'uvasara-kamera' ); ?></button>
							<button type="button" class="button-link button-link-delete" data-status="hapus"><?php esc_html_e( 'Hapus', 'uvasara-kamera' ); ?></button>
						</div>
					</figure>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['uvk_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['uvk_meta_nonce'] ), 'uvk_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array( 'mulai', 'selesai', 'bingkai' ) as $f ) {
		if ( isset( $_POST[ 'uvk_' . $f ] ) ) {
			update_post_meta( $post_id, '_uvk_' . $f, sanitize_text_field( wp_unslash( $_POST[ 'uvk_' . $f ] ) ) );
		}
	}
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! uvk_is_invitation( get_the_ID() ) || ( uvk_udb_hooks() && uvk_is_udb( get_the_ID() ) ) ) {
		return;
	}
	wp_enqueue_script( 'uvk-qrcode', UVK_URL . 'assets/vendor/qrcode.js', array(), '1.4.4', true );
	wp_enqueue_script( 'uvk-admin', UVK_URL . 'assets/admin.js', array( 'uvk-qrcode' ), UVK_VERSION, true );
	wp_localize_script( 'uvk-admin', 'UVK_ADMIN', array(
		'api'     => esc_url_raw( rest_url( 'uvk/v1/foto/' ) ),
		'nonce'   => wp_create_nonce( 'wp_rest' ),
		'confirm' => __( 'Hapus foto ini secara permanen?', 'uvasara-kamera' ),
	) );
	wp_add_inline_style( 'wp-admin', '
		.uvk-box__cols{display:grid;grid-template-columns:220px 1fr;gap:24px}
		.uvk-box__qr [data-uvk-admin-qr]{background:#fff;border:1px solid #dcdcde;padding:12px;border-radius:8px}
		.uvk-box__qr svg{width:100%;height:auto;display:block}
		.uvk-box__warn{background:#fcf0e3;padding:8px 12px;border-left:4px solid #dba617}
		.uvk-pill{display:inline-block;padding:2px 10px;border-radius:99px;background:#f0f0f1;font-weight:600}
		.uvk-pill--aktif{background:#d1f0d9;color:#1a6b34}.uvk-pill--belum{background:#fcf0e3;color:#8a5a00}
		.uvk-box__photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px}
		.uvk-adm-foto{margin:0;background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:6px;font-size:12px}
		.uvk-adm-foto img{width:100%;height:120px;object-fit:cover;border-radius:4px;display:block}
		.uvk-adm-foto.is-sembunyi img,.uvk-adm-foto.is-tunggu img{opacity:.35}
		.uvk-adm-foto.is-tampil [data-status=tampil],.uvk-adm-foto.is-sembunyi [data-status=sembunyi]{display:none}
		@media(max-width:782px){.uvk-box__cols{grid-template-columns:1fr}}
	' );
} );

// Kolom daftar undangan.
add_action( 'admin_init', function () {
	foreach ( (array) uvk_opt( 'post_types' ) as $pt ) {
		add_filter( "manage_{$pt}_posts_columns", function ( $cols ) {
			$cols['akt'] = __( 'Kamera Tamu', 'uvasara-kamera' );
			return $cols;
		} );
		add_action( "manage_{$pt}_posts_custom_column", function ( $col, $id ) {
			global $wpdb;
			if ( 'akt' !== $col ) {
				return;
			}
			$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . uvk_table( 'foto' ) . ' WHERE post_id = %d', $id ) ); // phpcs:ignore
			/* translators: %d: number of photos */
			printf( '%s · <a href="%s" target="_blank">%s</a>', esc_html( sprintf( _n( '%d foto', '%d foto', $n, 'uvasara-kamera' ), $n ) ), esc_url( uvk_camera_url( $id ) ), esc_html__( 'Kamera', 'uvasara-kamera' ) );
		}, 10, 2 );
	}
} );
