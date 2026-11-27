<?php
/**
 * Kelola galeri foto: satu panel yang dipakai di tab editor, menu portal "Galeri Foto",
 * wp-admin (Undangan → Galeri Foto) dan halaman mandiri /kamera-tamu/kelola/{id}/.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'uvk_kelola';
	return $vars;
} );

function uvk_manage_url( $post_id ) {
	if ( uvk_udb_hooks() && class_exists( 'UDB_Portal' ) ) {
		return uvk_portal_gallery_url( $post_id );
	}
	if ( get_option( 'permalink_structure' ) ) {
		return home_url( user_trailingslashit( 'kamera-tamu/kelola/' . (int) $post_id ) );
	}
	return add_query_arg( 'uvk_kelola', (int) $post_id, home_url( '/' ) );
}

function uvk_zip_url( $post_id ) {
	$base = get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'kamera-tamu/kelola/' . (int) $post_id ) ) : add_query_arg( 'uvk_kelola', (int) $post_id, home_url( '/' ) );
	return wp_nonce_url( add_query_arg( 'unduh', 'zip', $base ), 'uvk_zip_' . $post_id );
}

function uvk_photo_count( $post_id, $status = '' ) {
	global $wpdb;
	$sql = 'SELECT COUNT(*) FROM ' . uvk_table( 'foto' ) . ' WHERE post_id = %d';
	return (int) ( $status
		? $wpdb->get_var( $wpdb->prepare( $sql . ' AND status = %s', $post_id, $status ) ) // phpcs:ignore
		: $wpdb->get_var( $wpdb->prepare( $sql, $post_id ) ) ); // phpcs:ignore
}

function uvk_guest_count( $post_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . uvk_table( 'tamu' ) . ' WHERE post_id = %d', $post_id ) ); // phpcs:ignore
}

function uvk_state_labels() {
	return array(
		'nonaktif' => __( 'Nonaktif', 'uvasara-kamera' ),
		'belum'    => __( 'Belum dibuka', 'uvasara-kamera' ),
		'aktif'    => __( 'Kamera terbuka', 'uvasara-kamera' ),
		'selesai'  => __( 'Sudah ditutup', 'uvasara-kamera' ),
	);
}

/**
 * Panel kelola. $context: editor | portal | admin | mandiri.
 */
function uvk_manager_html( $post_id, $context = 'portal' ) {
	$state  = uvk_state( $post_id );
	list( $start, $end ) = uvk_window( $post_id );
	$photos = uvk_photos( $post_id, '' );
	$labels = uvk_state_labels();
	$title  = uvk_frame_text( $post_id );

	ob_start();
	?>
	<div class="uvk-manager" data-context="<?php echo esc_attr( $context ); ?>">
		<div class="uvk-m-status">
			<span class="uvk-m-pill uvk-m-pill--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $labels[ $state ] ); ?></span>
			<?php if ( 'nonaktif' === $state ) : ?>
				<span><?php esc_html_e( 'Aktifkan di tab Pengaturan Kamera agar tamu bisa memotret.', 'uvasara-kamera' ); ?></span>
			<?php elseif ( $start ) : ?>
				<span>
					<?php
					/* translators: 1: date, 2: open time, 3: close time */
					printf( esc_html__( 'Kamera dibuka %1$s, pukul %2$s–%3$s', 'uvasara-kamera' ), esc_html( uvk_fmt( $post_id, $start, 'l, j F Y' ) ), esc_html( wp_date( 'H:i', $start, uvk_tz( $post_id )[0] ) ), esc_html( uvk_fmt( $post_id, $end, 'H:i' ) ) );
					?>
				</span>
			<?php endif; ?>
			<?php if ( 'publish' !== get_post_status( $post_id ) ) : ?>
				<span class="uvk-m-warn"><?php esc_html_e( 'Undangan belum dipublikasikan, QR belum bisa dipakai tamu.', 'uvasara-kamera' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="uvk-m-grid">
			<div class="uvk-m-card uvk-m-card--qr">
				<div class="uvk-m-qr" data-uvk-admin-qr="<?php echo esc_url( uvk_camera_url( $post_id ) ); ?>" data-title="<?php echo esc_attr( $title ); ?>"></div>
				<div class="uvk-m-qrinfo">
					<strong><?php esc_html_e( 'QR Kamera Tamu', 'uvasara-kamera' ); ?></strong>
					<p><?php esc_html_e( 'Cetak untuk meja tamu atau undangan cetak. Di undangan digital, tamu cukup menekan tombol "Buka Kamera Tamu".', 'uvasara-kamera' ); ?></p>
					<input type="text" readonly value="<?php echo esc_url( uvk_camera_url( $post_id ) ); ?>" aria-label="<?php esc_attr_e( 'Tautan kamera', 'uvasara-kamera' ); ?>" onclick="this.select()">
					<div class="uvk-m-actions">
						<button type="button" class="uvk-m-btn" data-uvk-qr-png><?php esc_html_e( 'Unduh QR (PNG)', 'uvasara-kamera' ); ?></button>
						<a class="uvk-m-btn uvk-m-btn--ghost" href="<?php echo esc_url( uvk_camera_url( $post_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Coba kamera', 'uvasara-kamera' ); ?></a>
					</div>
				</div>
			</div>
			<div class="uvk-m-card uvk-m-card--stats">
				<p><b><?php echo esc_html( number_format_i18n( count( $photos ) ) ); ?></b><span><?php esc_html_e( 'Foto', 'uvasara-kamera' ); ?></span></p>
				<p><b><?php echo esc_html( number_format_i18n( uvk_guest_count( $post_id ) ) ); ?></b><span><?php esc_html_e( 'Tamu', 'uvasara-kamera' ); ?></span></p>
				<p><b><?php echo (int) uvk_opt( 'shots' ); ?></b><span><?php esc_html_e( 'Jatah/tamu', 'uvasara-kamera' ); ?></span></p>
				<div class="uvk-m-actions">
					<a class="uvk-m-btn" href="<?php echo esc_url( uvk_zip_url( $post_id ) ); ?>"><?php esc_html_e( 'Unduh semua (.zip)', 'uvasara-kamera' ); ?></a>
					<a class="uvk-m-btn uvk-m-btn--ghost" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>#galeri-tamu" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat di undangan', 'uvasara-kamera' ); ?></a>
				</div>
			</div>
		</div>

		<div class="uvk-m-photos">
			<div class="uvk-m-head">
				<strong><?php esc_html_e( 'Foto dari tamu', 'uvasara-kamera' ); ?></strong>
				<?php if ( $photos ) : ?>
					<span><?php esc_html_e( 'Foto tersembunyi tidak tampil di galeri undangan.', 'uvasara-kamera' ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( ! $photos ) : ?>
				<p class="uvk-m-empty"><?php esc_html_e( 'Belum ada foto. Foto dari tamu akan muncul di sini dan di galeri undangan, di atas Salam Penutup.', 'uvasara-kamera' ); ?></p>
			<?php else : ?>
				<div class="uvk-m-list">
					<?php foreach ( $photos as $p ) : ?>
						<figure class="uvk-adm-foto is-<?php echo esc_attr( $p['status'] ); ?>" data-foto="<?php echo (int) $p['id']; ?>">
							<a href="<?php echo esc_url( $p['full'] ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $p['thumb'] ); ?>" alt="<?php echo esc_attr( $p['nama'] ); ?>" loading="lazy"></a>
							<figcaption><?php echo esc_html( $p['nama'] ); ?> <span><?php echo esc_html( $p['jam'] ); ?></span></figcaption>
							<div class="uvk-m-foto-actions">
								<button type="button" data-status="tampil"><?php esc_html_e( 'Tampilkan', 'uvasara-kamera' ); ?></button>
								<button type="button" data-status="sembunyi"><?php esc_html_e( 'Sembunyikan', 'uvasara-kamera' ); ?></button>
								<button type="button" class="is-danger" data-status="hapus"><?php esc_html_e( 'Hapus', 'uvasara-kamera' ); ?></button>
							</div>
						</figure>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Aset panel kelola sebagai tag langsung (halaman portal & editor memuat aset terbatas).
 */
function uvk_manager_assets() {
	static $printed = false;
	if ( $printed ) {
		return '';
	}
	$printed = true;
	return '<link rel="stylesheet" href="' . esc_url( UVK_URL . 'assets/manager.css?ver=' . UVK_VERSION ) . '">'
		. '<script>window.UVK_ADMIN = ' . wp_json_encode( array(
			'api'     => esc_url_raw( rest_url( 'uvk/v1/foto/' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'confirm' => __( 'Hapus foto ini secara permanen?', 'uvasara-kamera' ),
		) ) . ';</script>'
		. '<script src="' . esc_url( UVK_URL . 'assets/vendor/qrcode.js?ver=1.4.4' ) . '" defer></script>'
		. '<script src="' . esc_url( UVK_URL . 'assets/admin.js?ver=' . UVK_VERSION ) . '" defer></script>';
}

/* -------------------------------------------------------------------------
 * Halaman mandiri /kamera-tamu/kelola/{id}/ (+ unduh .zip)
 * ---------------------------------------------------------------------- */

add_action( 'template_redirect', function () {
	$id = (int) get_query_var( 'uvk_kelola' );
	if ( ! $id ) {
		return;
	}
	uvk_no_page_cache();

	if ( ! is_user_logged_in() ) {
		$back  = get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'kamera-tamu/kelola/' . $id ) ) : add_query_arg( 'uvk_kelola', $id, home_url( '/' ) );
		$login = wp_login_url( $back );
		if ( uvk_udb_active() && class_exists( 'UDB_Portal' ) ) {
			$login = UDB_Portal::url( 'masuk', array( 'redirect_to' => rawurlencode( $back ) ) );
		}
		wp_safe_redirect( $login );
		exit;
	}
	if ( ! uvk_is_invitation( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		status_header( 403 );
		wp_die( esc_html__( 'Kamu tidak punya akses ke undangan ini.', 'uvasara-kamera' ), 403 );
	}
	if ( isset( $_GET['unduh'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'uvk_zip_' . $id );
		uvk_send_zip( $id );
	}
	// Undangan Digital Bali: kelola di dalam portal.
	if ( uvk_udb_hooks() && uvk_is_udb( $id ) ) {
		wp_safe_redirect( uvk_portal_gallery_url( $id ) );
		exit;
	}
	include UVK_DIR . 'templates/manage.php';
	exit;
}, 1 );

function uvk_send_zip( $post_id ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( esc_html__( 'Server tidak mendukung ZIP. Hubungi penyedia hosting.', 'uvasara-kamera' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php'; // wp_tempnam() di halaman depan.
	$tmp = wp_tempnam( 'kamera-tamu' );
	$zip = new ZipArchive();
	$zip->open( $tmp, ZipArchive::OVERWRITE );
	$i = 0;
	foreach ( array_reverse( uvk_photos( $post_id, '' ) ) as $p ) {
		$row  = uvk_photo_row( $p['id'] );
		$file = $row ? get_attached_file( $row->attachment_id ) : '';
		if ( $file && file_exists( $file ) ) {
			$zip->addFile( $file, sprintf( '%03d-%s-%s', ++$i, sanitize_file_name( $p['nama'] ? $p['nama'] : 'tamu' ), basename( $file ) ) );
		}
	}
	if ( ! $i ) {
		$zip->addFromString( 'kosong.txt', __( 'Belum ada foto dari tamu.', 'uvasara-kamera' ) );
	}
	$zip->close();
	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="galeri-tamu-' . sanitize_file_name( get_post_field( 'post_name', $post_id ) ) . '.zip"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	wp_delete_file( $tmp );
	exit;
}

/* -------------------------------------------------------------------------
 * wp-admin: menu "Galeri Foto" di bawah menu undangan
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	$types = (array) uvk_opt( 'post_types' );
	if ( ! $types ) {
		return;
	}
	add_submenu_page(
		'edit.php?post_type=' . $types[0],
		__( 'Galeri Foto Tamu', 'uvasara-kamera' ),
		__( 'Galeri Foto', 'uvasara-kamera' ),
		'edit_posts',
		'uvk-galeri',
		'uvk_admin_gallery_page'
	);
} );

function uvk_admin_gallery_page() {
	$id = isset( $_GET['undangan'] ) ? absint( $_GET['undangan'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="wrap">';
	if ( $id && uvk_is_invitation( $id ) && current_user_can( 'edit_post', $id ) ) {
		printf( '<p><a href="%s">← %s</a></p>', esc_url( remove_query_arg( 'undangan' ) ), esc_html__( 'Semua galeri', 'uvasara-kamera' ) );
		echo '<h1>' . esc_html( get_the_title( $id ) ) . '</h1>';
		echo uvk_manager_html( $id, 'admin' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo uvk_manager_assets(); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo '<h1>' . esc_html__( 'Galeri Foto Tamu', 'uvasara-kamera' ) . '</h1>';
		echo uvk_gallery_index_html( 'admin' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo uvk_manager_assets(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';
}

/**
 * Daftar undangan beserta jumlah foto. Admin melihat semua, pemilik melihat miliknya.
 */
function uvk_gallery_index_html( $context ) {
	$args = array(
		'post_type'      => (array) uvk_opt( 'post_types' ),
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => 200,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	);
	if ( 'portal' === $context || ! current_user_can( 'edit_others_posts' ) ) {
		$args['author'] = get_current_user_id();
	}
	$posts  = get_posts( $args );
	$labels = uvk_state_labels();

	ob_start();
	echo '<div class="uvk-manager uvk-index">';
	if ( ! $posts ) {
		echo '<p class="uvk-m-empty">' . esc_html__( 'Belum ada undangan.', 'uvasara-kamera' ) . '</p>';
	}
	foreach ( $posts as $p ) {
		$state = uvk_state( $p->ID );
		list( $start ) = uvk_window( $p->ID );
		$cover = uvk_photos( $p->ID, 'tampil' );
		$url   = 'admin' === $context ? add_query_arg( 'undangan', $p->ID ) : uvk_portal_gallery_url( $p->ID );
		?>
		<a class="uvk-index__item" href="<?php echo esc_url( $url ); ?>">
			<span class="uvk-index__thumbs">
				<?php foreach ( array_slice( $cover, 0, 3 ) as $c ) : ?>
					<img src="<?php echo esc_url( $c['thumb'] ); ?>" alt="" loading="lazy">
				<?php endforeach; ?>
				<?php if ( ! $cover ) : ?>
					<i aria-hidden="true"></i>
				<?php endif; ?>
			</span>
			<span class="uvk-index__body">
				<strong><?php echo esc_html( get_the_title( $p ) ); ?></strong>
				<span>
					<span class="uvk-m-pill uvk-m-pill--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $labels[ $state ] ); ?></span>
					<?php echo esc_html( $start ? uvk_fmt( $p->ID, $start, 'j M Y' ) : '' ); ?>
				</span>
				<span><?php echo esc_html( sprintf( /* translators: 1: photos, 2: guests */ __( '%1$d foto · %2$d tamu', 'uvasara-kamera' ), uvk_photo_count( $p->ID ), uvk_guest_count( $p->ID ) ) ); ?></span>
			</span>
			<span class="uvk-index__go" aria-hidden="true">→</span>
		</a>
		<?php
	}
	echo '</div>';
	return ob_get_clean();
}
