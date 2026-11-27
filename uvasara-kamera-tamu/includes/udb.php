<?php
/**
 * Integrasi dengan Undangan Digital Bali (post type udb_undangan).
 *
 * - Tab editor "Kamera Tamu": Pengaturan Kamera (tanggal & jam buka) + Galeri Foto (kelola).
 * - Menu portal "Galeri Foto" (/akun/galeri/) dan tombol di kartu dashboard & bilah link editor.
 * - Galeri di halaman undangan, tepat di atas Salam Penutup.
 * Memakai hooks Undangan Digital Bali 2.2+; versi lama mendapat galeri di akhir halaman.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

function uvk_udb_active() {
	return defined( 'UDB_POST_TYPE' ) && class_exists( 'UDB_Schema' );
}

/** Undangan Digital Bali dengan hooks integrasi (2.2.0+). */
function uvk_udb_hooks() {
	return uvk_udb_active() && defined( 'UDB_VERSION' ) && version_compare( UDB_VERSION, '2.2.0', '>=' );
}

function uvk_is_udb( $post_id ) {
	return uvk_udb_active() && UDB_POST_TYPE === get_post_type( $post_id );
}

function uvk_udb_data( $post_id ) {
	return uvk_is_udb( $post_id ) ? UDB_Schema::get( $post_id ) : array();
}

/** Pengaturan tab Kamera Tamu sebuah undangan. */
function uvk_udb_camera( $post_id ) {
	$d = uvk_udb_data( $post_id );
	return isset( $d['kamera'] ) && is_array( $d['kamera'] ) ? $d['kamera'] : array();
}

function uvk_udb_enabled( $post_id ) {
	if ( ! uvk_paket_allows( $post_id ) ) {
		return false;
	}
	$k = uvk_udb_camera( $post_id );
	return ! isset( $k['show'] ) || ! empty( $k['show'] );
}

/** Paket undangan (Undangan Digital Bali 2.4+) menentukan apakah Kamera Tamu aktif. */
function uvk_paket_allows( $post_id ) {
	return ! class_exists( 'UDB_Paket' ) || UDB_Paket::allows( $post_id, 'kamera' );
}

/* -------------------------------------------------------------------------
 * Skema: bagian "kamera" disimpan bersama data undangan (_udb_data)
 * ---------------------------------------------------------------------- */

add_filter( 'udb_schema_sections', function ( $sections ) {
	$sections['kamera'] = array(
		'title'  => __( 'Pengaturan Kamera', 'uvasara-kamera' ),
		'intro'  => sprintf(
			/* translators: %d: shots per guest */
			__( 'Tamu memotret dari ponsel lewat tombol di undangan atau QR, maksimal %d foto per tamu. Foto terbuka sebagai galeri di atas Salam Penutup setelah kamera ditutup. Kamera hanya bisa dibuka pada tanggal dan jam di bawah.', 'uvasara-kamera' ),
			(int) uvk_opt( 'shots' )
		),
		'fields' => array(
			'show'         => array( 'type' => 'checkbox', 'label' => __( 'Aktifkan Kamera Tamu & galeri foto', 'uvasara-kamera' ), 'default' => true ),
			'date'         => array( 'type' => 'date', 'label' => __( 'Tanggal kamera dibuka', 'uvasara-kamera' ), 'default' => '', 'help' => __( 'Kosongkan untuk memakai tanggal acara di tab Waktu & Tempat.', 'uvasara-kamera' ) ),
			'timeStart'    => array( 'type' => 'time', 'label' => __( 'Jam buka', 'uvasara-kamera' ), 'default' => '', 'help' => __( 'Kosongkan = mulai pukul 00:00.', 'uvasara-kamera' ) ),
			'timeEnd'      => array( 'type' => 'time', 'label' => __( 'Jam tutup', 'uvasara-kamera' ), 'default' => '', 'help' => __( 'Kosongkan = sampai pukul 23:59. Zona waktu mengikuti tab Waktu & Tempat.', 'uvasara-kamera' ) ),
			'liveGallery'  => array( 'type' => 'checkbox', 'label' => __( 'Tampilkan foto langsung selama acara', 'uvasara-kamera' ), 'default' => false, 'help' => __( 'Bila tidak dicentang, tamu baru bisa melihat foto setelah kamera ditutup. Kamu tetap bisa melihatnya kapan saja.', 'uvasara-kamera' ) ),
			'galleryTitle' => array( 'type' => 'text', 'label' => __( 'Judul galeri', 'uvasara-kamera' ), 'default' => __( 'Galeri dari Para Tamu', 'uvasara-kamera' ) ),
			'galleryText'  => array( 'type' => 'text', 'label' => __( 'Kalimat ajakan', 'uvasara-kamera' ), 'default' => __( 'Abadikan momen dari tempatmu. Fotonya terkumpul di galeri ini.', 'uvasara-kamera' ) ),
		),
	);
	return $sections;
} );

/**
 * Jendela kamera: tanggal di tab Kamera Tamu (atau tanggal acara), jam buka–tutup,
 * dalam zona WIB/WITA/WIT undangan.
 *
 * @return array{0:int,1:int}
 */
function uvk_udb_window( $post_id ) {
	$d = uvk_udb_data( $post_id );
	if ( empty( $d['event'] ) ) {
		return array( 0, 0 );
	}
	$k       = isset( $d['kamera'] ) ? $d['kamera'] : array();
	$date    = ! empty( $k['date'] ) ? $k['date'] : $d['event']['date'];
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $date ) ) {
		return array( 0, 0 );
	}
	$offsets = array( 'WIB' => '+07:00', 'WITA' => '+08:00', 'WIT' => '+09:00' );
	$tz      = new DateTimeZone( isset( $offsets[ $d['event']['timezone'] ] ) ? $offsets[ $d['event']['timezone'] ] : '+08:00' );
	$start   = ( new DateTime( $date . ' ' . ( ! empty( $k['timeStart'] ) ? $k['timeStart'] : '00:00' ), $tz ) )->getTimestamp();
	$end     = ( new DateTime( $date . ' ' . ( ! empty( $k['timeEnd'] ) ? $k['timeEnd'] : '23:59' ), $tz ) )->getTimestamp() + 59;
	if ( $end <= $start ) {
		$end += DAY_IN_SECONDS; // Jam tutup lewat tengah malam.
	}
	return array( $start, $end );
}

function uvk_udb_frame_text( $post_id ) {
	$d = uvk_udb_data( $post_id );
	return ! empty( $d['cover']['heroNames'] ) ? $d['cover']['heroNames'] : '';
}

/* -------------------------------------------------------------------------
 * Editor: grup tab "Kamera Tamu" berisi Pengaturan Kamera + Galeri Foto
 * ---------------------------------------------------------------------- */

add_filter( 'udb_editor_tab_groups', function ( $groups ) {
	foreach ( $groups as $gid => $g ) {
		unset( $groups[ $gid ]['tabs']['kamera'] );
	}
	$kamera = array(
		'label' => __( 'Kamera Tamu', 'uvasara-kamera' ),
		'tabs'  => array(
			'kamera' => array( 'label' => __( 'Pengaturan Kamera', 'uvasara-kamera' ), 'icon' => 'dashicons-camera' ),
			'galeri' => array( 'label' => __( 'Galeri Foto', 'uvasara-kamera' ), 'icon' => 'dashicons-format-gallery' ),
		),
	);
	$out = array();
	foreach ( $groups as $gid => $g ) {
		if ( 'bagikan' === $gid ) {
			$out['kamera'] = $kamera;
		}
		$out[ $gid ] = $g;
	}
	if ( ! isset( $out['kamera'] ) ) {
		$out['kamera'] = $kamera;
	}
	return $out;
} );

add_action( 'udb_editor_panels', function ( $post, $panel_nav ) {
	?>
	<section class="udb-panel" data-panel="galeri" role="tabpanel">
		<h3 class="udb-panel__title"><?php esc_html_e( 'Galeri Foto', 'uvasara-kamera' ); ?></h3>
		<p class="udb-intro"><?php esc_html_e( 'QR kamera, foto dari tamu, dan unduhan. Perubahan tampil/sembunyi/hapus langsung berlaku tanpa menyimpan undangan.', 'uvasara-kamera' ); ?></p>
		<?php if ( ! uvk_paket_allows( $post->ID ) ) : ?>
			<p class="pt-notice pt-notice--info"><?php esc_html_e( 'Kamera Tamu tersedia mulai paket Gold. Setelah paket undangan ini ditingkatkan, kamera dan galeri aktif otomatis.', 'uvasara-kamera' ); ?>
				<a href="<?php echo esc_url( UDB_Paket::upgrade_url( $post->ID, 'gold' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tingkatkan ke Gold', 'uvasara-kamera' ); ?> ↗</a></p>
		<?php endif; ?>
		<?php echo uvk_manager_html( $post->ID, 'editor' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php
		if ( $panel_nav ) {
			$panel_nav( 'galeri' );
		}
		?>
	</section>
	<?php
	echo uvk_manager_assets(); // phpcs:ignore WordPress.Security.EscapeOutput
}, 10, 2 );

/* -------------------------------------------------------------------------
 * Portal: menu "Galeri Foto" + tombol di kartu & editor
 * ---------------------------------------------------------------------- */

add_filter( 'udb_portal_nav', function ( $nav ) {
	$out = array();
	foreach ( $nav as $route => $label ) {
		$out[ $route ] = $label;
		if ( 'baru' === $route ) {
			$out['galeri'] = __( 'Galeri Foto', 'uvasara-kamera' );
		}
	}
	if ( ! isset( $out['galeri'] ) ) {
		$out['galeri'] = __( 'Galeri Foto', 'uvasara-kamera' );
	}
	return $out;
} );

function uvk_portal_gallery_url( $post_id = 0 ) {
	return UDB_Portal::url( $post_id ? 'galeri/' . (int) $post_id : 'galeri' );
}

add_action( 'udb_portal_route_galeri', function ( $arg ) {
	$post = $arg ? UDB_Portal::owned_post( $arg ) : null;
	UDB_Portal::render_page(
		'galeri',
		$post ? sprintf( /* translators: %s: invitation */ __( 'Galeri Foto · %s', 'uvasara-kamera' ), get_the_title( $post ) ) : __( 'Galeri Foto', 'uvasara-kamera' ),
		array(
			'template' => UVK_DIR . 'templates/portal-galeri.php',
			'post'     => $post,
		)
	);
} );

function uvk_portal_button( $post_id ) {
	if ( ! uvk_is_invitation( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$n = uvk_photo_count( $post_id );
	printf(
		'<a class="pt-btn pt-btn--sm pt-btn--ghost" href="%s">%s</a>',
		esc_url( uvk_portal_gallery_url( $post_id ) ),
		/* translators: %d: photos */
		esc_html( $n ? sprintf( __( 'Galeri Foto (%d)', 'uvasara-kamera' ), $n ) : __( 'Galeri Foto', 'uvasara-kamera' ) )
	);
}

add_action( 'udb_portal_card_actions', 'uvk_portal_button' );
add_action( 'udb_editor_share_actions', function ( $post ) {
	uvk_portal_button( $post->ID );
} );

/* -------------------------------------------------------------------------
 * Halaman undangan: galeri di atas Salam Penutup
 * ---------------------------------------------------------------------- */

add_action( 'udb_invitation_footer', function ( $payload, $args ) {
	$id = ! empty( $args['post'] ) ? (int) $args['post'] : 0;
	if ( ! $id || ! uvk_is_invitation( $id ) || 'publish' !== get_post_status( $id ) || ! uvk_opt( 'auto_gallery' ) ) {
		return;
	}
	echo uvk_udb_section( $id ); // phpcs:ignore WordPress.Security.EscapeOutput
}, 10, 2 );

// Undangan Digital Bali sebelum 2.2: sisipkan sebelum </body>.
add_action( 'template_redirect', function () {
	if ( uvk_udb_hooks() || ! uvk_udb_active() || ! is_singular( UDB_POST_TYPE ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! uvk_is_invitation( $id ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) || ! uvk_opt( 'auto_gallery' ) ) {
		return;
	}
	$section = uvk_udb_section( $id ); // Dibangun di luar callback ob (ob_start dilarang di dalamnya).
	ob_start( function ( $html ) use ( $section ) {
		$pos = strripos( $html, '</body>' );
		if ( false === $pos || false !== strpos( $html, 'data-uvk-galeri' ) ) {
			return $html;
		}
		return substr( $html, 0, $pos ) . $section . substr( $html, $pos );
	} );
}, 4 );

/**
 * Bagian Kamera Tamu + galeri untuk halaman undangan (halaman ini tidak memanggil wp_head).
 */
function uvk_udb_section( $post_id ) {
	if ( ! uvk_udb_enabled( $post_id ) ) {
		return '';
	}
	$state  = uvk_state( $post_id );
	$k      = uvk_udb_camera( $post_id );
	$param  = uvk_opt( 'name_param' );
	$camera = uvk_camera_url( $post_id );
	if ( $param && ! empty( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$camera = add_query_arg( $param, rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) ), $camera ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	list( $start, $end ) = uvk_window( $post_id );
	$title   = ! empty( $k['galleryTitle'] ) ? $k['galleryTitle'] : __( 'Galeri dari Para Tamu', 'uvasara-kamera' );
	$gallery = uvk_gallery_html( $post_id, $title, false );

	ob_start();
	?>
	<link rel="stylesheet" href="<?php echo esc_url( UVK_URL . 'assets/gallery.css?ver=' . UVK_VERSION ); ?>">
	<div class="uvk-udb" data-udb-slot="sebelum-penutup" hidden>
		<div class="uvk-udb__head">
			<p class="uvk-galeri__eyebrow"><?php esc_html_e( 'Kamera Tamu', 'uvasara-kamera' ); ?></p>
			<h2 class="uvk-galeri__title"><?php echo esc_html( $title ); ?></h2>
		</div>
		<?php if ( 'selesai' !== $state ) : ?>
			<div class="uvk-cta">
				<p class="uvk-galeri__lead">
					<?php
					if ( 'belum' === $state && $start ) {
						/* translators: %d: shots */
						printf( esc_html__( 'Saat acara berlangsung, setiap tamu bisa memotret %d foto dari ponselnya.', 'uvasara-kamera' ), (int) uvk_opt( 'shots' ) );
					} else {
						$text = ! empty( $k['galleryText'] ) ? $k['galleryText'] : __( 'Abadikan momen dari tempatmu. Fotonya terkumpul di galeri ini.', 'uvasara-kamera' );
						// Undangan lama menyimpan kalimat bawaan versi sebelumnya.
						echo esc_html( 'Abadikan momen dari tempatmu. Fotonya langsung tampil di galeri ini.' === $text ? __( 'Abadikan momen dari tempatmu. Fotonya terkumpul di galeri ini.', 'uvasara-kamera' ) : $text );
					}
					?>
				</p>
				<?php if ( 'aktif' === $state ) : ?>
					<a class="uvk-cta__btn" href="<?php echo esc_url( $camera ); ?>">
						<svg class="uvk-cta__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
						<?php
						/* translators: %d: shots */
						echo esc_html( sprintf( __( 'Buka Kamera Tamu · %d foto', 'uvasara-kamera' ), (int) uvk_opt( 'shots' ) ) );
						?>
					</a>
					<div class="uvk-cta__qr">
						<div class="uvk-qr__code" data-uvk-qr="<?php echo esc_url( $camera ); ?>"></div>
						<p class="uvk-qr__sub"><?php esc_html_e( 'Membuka undangan di laptop? Pindai QR ini dengan ponsel.', 'uvasara-kamera' ); ?></p>
					</div>
				<?php else : ?>
					<?php // Belum waktunya: tombol nonaktif dengan ikon kamera tertutup. ?>
					<button type="button" class="uvk-cta__btn is-locked" disabled aria-disabled="true" aria-describedby="uvk-cta-info-<?php echo (int) $post_id; ?>"
						data-uvk-open="<?php echo (int) $start * 1000; ?>" data-uvk-close="<?php echo (int) $end * 1000; ?>" data-uvk-href="<?php echo esc_url( $camera ); ?>"
						data-uvk-label="<?php echo esc_attr( sprintf( /* translators: %d: shots */ __( 'Buka Kamera Tamu · %d foto', 'uvasara-kamera' ), (int) uvk_opt( 'shots' ) ) ); ?>">
						<svg class="uvk-cta__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.5 5H15l2 3h3v9.5M17.2 19H4V8h3"/><path d="M10.2 10.4A3.5 3.5 0 0 0 14.6 15"/><path d="M3 3l18 18"/></svg>
						<?php esc_html_e( 'Siapkan Kamera Tamu', 'uvasara-kamera' ); ?>
					</button>
					<?php if ( $start ) : ?>
						<p class="uvk-cta__info" id="uvk-cta-info-<?php echo (int) $post_id; ?>">
							<?php
							/* translators: 1: date, 2: time */
							printf( esc_html__( 'Kamera terkunci sampai %1$s, pukul %2$s.', 'uvasara-kamera' ), esc_html( uvk_fmt( $post_id, $start, 'j F Y' ) ), esc_html( uvk_fmt( $post_id, $start, 'H:i' ) ) );
							?>
						</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php echo $gallery; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<script>window.UVK_GALERI = <?php echo wp_json_encode( array( 'api' => esc_url_raw( rest_url( 'uvk/v1/galeri/' ) ) ) ); ?>;</script>
	<script src="<?php echo esc_url( UVK_URL . 'assets/vendor/qrcode.js?ver=1.4.4' ); ?>"></script>
	<script src="<?php echo esc_url( UVK_URL . 'assets/gallery.js?ver=' . UVK_VERSION ); ?>"></script>
	<?php
	return ob_get_clean();
}
