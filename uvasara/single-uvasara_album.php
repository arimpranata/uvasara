<?php
/**
 * Halaman album: gabung, kamera tamu, galeri, doa restu, QR untuk penyelenggara.
 *
 * @package uvasara
 */

get_header();

$id        = get_queried_object_id();
$s         = uvasara_album_settings( $id );
$presets   = uvasara_presets();
$is_owner  = uvasara_album_is_owner( $id );
$access    = uvasara_album_has_access( $id );
$guest     = $access ? uvasara_album_guest( $id ) : null;
$revealed  = uvasara_album_is_revealed( $id );
$photo_ids = uvasara_album_photo_ids( $id );
$guests    = uvasara_album_guest_count( $id );
$full      = $s['max_guests'] > 0 && $guests >= $s['max_guests'];
$remaining = uvasara_album_remaining( $id, $guest );
$cover     = get_the_post_thumbnail_url( $id, 'large' );
$error     = isset( $_GET['galat'] ) ? sanitize_key( $_GET['galat'] ) : ''; // phpcs:ignore
$errors    = array(
	'kode'  => __( 'Kode akses tidak cocok. Coba lagi, ya.', 'uvasara' ),
	'nama'  => __( 'Tuliskan namamu dulu agar gambarmu bertanda.', 'uvasara' ),
	'penuh' => __( 'Kuota tamu album ini sudah penuh. Hubungi penyelenggara acara.', 'uvasara' ),
	'sesi'  => __( 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'uvasara' ),
	'ucapan'=> __( 'Ucapan tidak boleh kosong.', 'uvasara' ),
);
?>
<section class="album-hero <?php echo $cover ? 'has-cover' : ''; ?>" <?php echo $cover ? 'style="--cover:url(' . esc_url( $cover ) . ')"' : ''; ?>>
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="album-hero__gunungan" aria-hidden="true"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
	<div class="wrap">
		<?php echo uvasara_label( sprintf( /* translators: %s: preset */ __( 'Album · %s', 'uvasara' ), isset( $presets[ $s['preset'] ] ) ? $presets[ $s['preset'] ]['name'] : '' ) ); // phpcs:ignore ?>
		<h1 class="album-hero__title"><?php the_title(); ?></h1>
		<?php if ( $s['event_start'] ) : ?>
			<p class="album-hero__date"><?php echo esc_html( date_i18n( 'l, j F Y · H:i', strtotime( $s['event_start'] ) ) ); ?></p>
		<?php endif; ?>
		<?php if ( $access ) : ?>
			<dl class="album-hero__stats">
				<div><dt><?php esc_html_e( 'Gambar', 'uvasara' ); ?></dt><dd><?php echo esc_html( number_format_i18n( count( $photo_ids ) ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Tamu', 'uvasara' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $guests ) ); ?></dd></div>
				<div><dt><?php echo $revealed ? esc_html__( 'Status', 'uvasara' ) : esc_html__( 'Tersingkap dalam', 'uvasara' ); ?></dt>
					<dd <?php echo $revealed ? '' : 'data-countdown'; ?>><?php echo $revealed ? esc_html__( 'Tersingkap', 'uvasara' ) : '…'; ?></dd></div>
			</dl>
		<?php endif; ?>
	</div>
</section>

<section class="section section--album">
	<div class="wrap">
		<?php if ( $error && isset( $errors[ $error ] ) ) : ?>
			<p class="notice notice--error"><?php echo esc_html( $errors[ $error ] ); ?></p>
		<?php elseif ( isset( $_GET['sambut'] ) && $guest ) : // phpcs:ignore ?>
			<p class="notice"><?php printf( esc_html__( 'Rahajeng rauh, %s! Kamera siap — selamat mengabadikan.', 'uvasara' ), esc_html( $guest['name'] ) ); ?></p>
		<?php elseif ( isset( $_GET['tersimpan'] ) && $is_owner ) : // phpcs:ignore ?>
			<p class="notice"><?php esc_html_e( 'Album tersimpan. Bagikan QR di bawah kepada para tamu.', 'uvasara' ); ?></p>
		<?php endif; ?>

		<?php if ( ! $access ) : ?>
			<form class="panel framed panel--narrow" method="post">
				<?php echo uvasara_corners(); // phpcs:ignore ?>
				<?php echo uvasara_icon( 'lock' ); // phpcs:ignore ?>
				<h2 class="panel__title"><?php esc_html_e( 'Album ini dikunci', 'uvasara' ); ?></h2>
				<p class="muted"><?php esc_html_e( 'Masukkan kode akses dari penyelenggara acara.', 'uvasara' ); ?></p>
				<input type="hidden" name="uvs_action" value="akses">
				<?php wp_nonce_field( 'uvasara_album_' . $id, '_uvs_nonce' ); ?>
				<input type="text" name="uvs_code" required autocomplete="off" placeholder="<?php esc_attr_e( 'Kode akses', 'uvasara' ); ?>">
				<button class="btn btn--gold btn--block" type="submit"><?php esc_html_e( 'Buka album', 'uvasara' ); ?></button>
			</form>
		<?php else : ?>

			<div class="album-layout">
				<aside class="album-side">
					<?php if ( $is_owner ) : ?>
						<div class="panel framed share" id="bagikan">
							<?php echo uvasara_corners(); // phpcs:ignore ?>
							<p class="eyebrow eyebrow--plain"><?php esc_html_e( 'Untuk penyelenggara', 'uvasara' ); ?></p>
							<h2 class="panel__title"><?php esc_html_e( 'Undang para tamu', 'uvasara' ); ?></h2>
							<div class="share__qr" data-qr></div>
							<div class="share__link">
								<input type="text" readonly value="<?php echo esc_url( get_permalink( $id ) ); ?>" data-share-url aria-label="<?php esc_attr_e( 'Tautan album', 'uvasara' ); ?>">
								<button class="icon-btn" type="button" data-copy aria-label="<?php esc_attr_e( 'Salin tautan', 'uvasara' ); ?>"><?php echo uvasara_icon( 'link' ); // phpcs:ignore ?></button>
							</div>
							<?php if ( $s['access_code'] ) : ?>
								<p class="small muted"><?php printf( esc_html__( 'Kode akses: %s', 'uvasara' ), '<b>' . esc_html( $s['access_code'] ) . '</b>' ); ?></p>
							<?php endif; ?>
							<div class="share__actions">
								<button class="btn btn--ghost btn--sm" type="button" data-qr-download><?php echo uvasara_icon( 'download' ); // phpcs:ignore ?><?php esc_html_e( 'Unduh QR', 'uvasara' ); ?></button>
								<button class="btn btn--ghost btn--sm" type="button" data-print><?php esc_html_e( 'Cetak kartu meja', 'uvasara' ); ?></button>
								<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( add_query_arg( 'ubah', $id, uvasara_cta_url() ) ); ?>"><?php esc_html_e( 'Atur album', 'uvasara' ); ?></a>
								<?php if ( $photo_ids ) : ?>
									<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( uvasara_zip_url( $id ) ); ?>"><?php esc_html_e( 'Unduh semua (.zip)', 'uvasara' ); ?></a>
								<?php endif; ?>
							</div>
							<p class="small muted"><?php printf( esc_html__( 'Kuota tamu: %1$s / %2$s', 'uvasara' ), esc_html( $guests ), $s['max_guests'] ? esc_html( $s['max_guests'] ) : '∞' ); ?></p>
						</div>
					<?php endif; ?>

					<div class="panel framed guest-card">
						<?php echo uvasara_corners(); // phpcs:ignore ?>
						<?php if ( $guest ) : ?>
							<p class="eyebrow eyebrow--plain"><?php printf( esc_html__( 'Rahajeng, %s', 'uvasara' ), esc_html( $guest['name'] ) ); ?></p>
							<p class="guest-card__count"><b data-remaining><?php echo (int) $remaining; ?></b> <span><?php printf( esc_html__( 'dari %d jepretan tersisa', 'uvasara' ), (int) $s['shots'] ); ?></span></p>
							<button class="btn btn--gold btn--lg btn--block" type="button" data-camera-open <?php disabled( $remaining < 1 ); ?>>
								<?php echo uvasara_icon( 'camera' ); // phpcs:ignore ?><?php esc_html_e( 'Buka kamera', 'uvasara' ); ?>
							</button>
							<label class="upload-alt">
								<input type="file" accept="image/*" capture="environment" data-file-fallback <?php disabled( $remaining < 1 ); ?>>
								<span><?php esc_html_e( 'atau unggah dari galeri ponsel', 'uvasara' ); ?></span>
							</label>
						<?php elseif ( $full ) : ?>
							<h2 class="panel__title"><?php esc_html_e( 'Kuota tamu penuh', 'uvasara' ); ?></h2>
							<p class="muted"><?php esc_html_e( 'Album ini sudah mencapai batas tamu. Mohon hubungi penyelenggara acara.', 'uvasara' ); ?></p>
						<?php else : ?>
							<p class="eyebrow eyebrow--plain"><?php esc_html_e( 'Ikut memotret', 'uvasara' ); ?></p>
							<h2 class="panel__title"><?php esc_html_e( 'Siapa namamu?', 'uvasara' ); ?></h2>
							<p class="muted small"><?php esc_html_e( 'Nama tercantum di setiap gambar yang kamu ambil. Tanpa daftar, tanpa aplikasi.', 'uvasara' ); ?></p>
							<form method="post" class="join-form">
								<input type="hidden" name="uvs_action" value="gabung">
								<?php wp_nonce_field( 'uvasara_album_' . $id, '_uvs_nonce' ); ?>
								<input type="text" name="uvs_name" required maxlength="40" autocomplete="nickname" placeholder="<?php esc_attr_e( 'mis. Bli Wayan', 'uvasara' ); ?>">
								<button class="btn btn--gold btn--block" type="submit"><?php esc_html_e( 'Gabung & mulai memotret', 'uvasara' ); ?></button>
							</form>
						<?php endif; ?>
					</div>
				</aside>

				<div class="album-main">
					<?php if ( $revealed || $is_owner ) : ?>
						<?php if ( ! $revealed ) : ?>
							<p class="notice notice--soft"><?php echo uvasara_icon( 'lock' ); // phpcs:ignore ?><?php esc_html_e( 'Pratinjau penyelenggara — tamu belum bisa melihat gambar-gambar ini.', 'uvasara' ); ?></p>
						<?php endif; ?>
						<div class="gallery" data-gallery>
							<?php foreach ( $photo_ids as $pid ) : ?>
								<?php $p = uvasara_photo_data( $pid ); ?>
								<figure class="gallery__item" data-id="<?php echo (int) $pid; ?>">
									<a href="<?php echo esc_url( $p['full'] ); ?>" data-lightbox data-guest="<?php echo esc_attr( $p['guest'] ); ?>">
										<img src="<?php echo esc_url( $p['thumb'] ); ?>" alt="<?php echo esc_attr( sprintf( __( 'Gambar dari %s', 'uvasara' ), $p['guest'] ) ); ?>" loading="lazy" width="360" height="270">
									</a>
									<figcaption><?php echo esc_html( $p['guest'] ); ?> <span><?php echo esc_html( $p['time'] ); ?></span></figcaption>
								</figure>
							<?php endforeach; ?>
						</div>
						<?php if ( ! $photo_ids ) : ?>
							<div class="empty framed" data-gallery-empty>
								<?php echo uvasara_corners(); // phpcs:ignore ?>
								<?php echo uvasara_gunungan( 'empty__art' ); // phpcs:ignore ?>
								<p><?php esc_html_e( 'Kelir masih kosong. Gambar pertama akan muncul di sini.', 'uvasara' ); ?></p>
							</div>
						<?php endif; ?>
					<?php else : ?>
						<div class="kelir framed">
							<?php echo uvasara_corners(); // phpcs:ignore ?>
							<div class="kelir__screen">
								<div class="kelir__shadow" aria-hidden="true"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
							</div>
							<h2 class="kelir__title"><?php esc_html_e( 'Lakon masih di balik kelir.', 'uvasara' ); ?></h2>
							<p class="muted"><?php printf( esc_html( _n( '%s gambar sudah tersimpan.', '%s gambar sudah tersimpan.', count( $photo_ids ), 'uvasara' ) ), esc_html( number_format_i18n( count( $photo_ids ) ) ) ); ?> <?php esc_html_e( 'Semuanya tersingkap bersamaan dalam:', 'uvasara' ); ?></p>
							<p class="kelir__countdown" data-countdown>…</p>
							<?php if ( $guest ) : ?>
								<p class="small muted"><?php printf( esc_html__( 'Kamu sudah mengambil %d gambar.', 'uvasara' ), (int) ( $s['shots'] - $remaining ) ); ?></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php get_template_part( 'template-parts/album', 'doa-restu', array( 'id' => $id, 'guest' => $guest, 'is_owner' => $is_owner ) ); ?>
				</div>
			</div>

			<?php if ( $is_owner ) : ?>
				<div class="print-card" aria-hidden="true">
					<?php echo uvasara_ornament(); // phpcs:ignore ?>
					<p class="print-card__eyebrow"><?php esc_html_e( 'Ikut abadikan momen ini', 'uvasara' ); ?></p>
					<h2><?php the_title(); ?></h2>
					<div class="print-card__qr" data-qr-print></div>
					<p><?php esc_html_e( 'Pindai dengan kamera ponsel · tanpa aplikasi', 'uvasara' ); ?></p>
					<?php echo uvasara_ornament(); // phpcs:ignore ?>
					<p class="print-card__brand"><?php bloginfo( 'name' ); ?></p>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>

<?php if ( $guest ) : ?>
	<div class="camera" data-camera hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Kamera', 'uvasara' ); ?>">
		<div class="camera__top">
			<button class="icon-btn icon-btn--glass" type="button" data-camera-close aria-label="<?php esc_attr_e( 'Tutup kamera', 'uvasara' ); ?>"><?php echo uvasara_icon( 'close' ); // phpcs:ignore ?></button>
			<span class="camera__preset" data-camera-preset-name></span>
			<button class="icon-btn icon-btn--glass" type="button" data-camera-flip aria-label="<?php esc_attr_e( 'Balik kamera', 'uvasara' ); ?>"><?php echo uvasara_icon( 'flip' ); // phpcs:ignore ?></button>
		</div>
		<div class="camera__view">
			<video playsinline muted autoplay data-camera-video></video>
			<div class="camera__frame" aria-hidden="true"></div>
			<div class="camera__flash" data-camera-flash></div>
			<p class="camera__msg" data-camera-msg hidden></p>
		</div>
		<div class="camera__bottom">
			<div class="camera__presets" data-camera-presets></div>
			<div class="camera__controls">
				<span class="camera__thumb" data-camera-thumb></span>
				<button class="shutter" type="button" data-camera-shutter aria-label="<?php esc_attr_e( 'Jepret', 'uvasara' ); ?>"><span></span></button>
				<span class="camera__count"><b data-remaining><?php echo (int) $remaining; ?></b><small><?php esc_html_e( 'sisa', 'uvasara' ); ?></small></span>
			</div>
		</div>
		<canvas data-camera-canvas hidden></canvas>
	</div>
<?php endif; ?>

<div class="lightbox" data-lightbox-box hidden>
	<button class="icon-btn icon-btn--glass lightbox__close" type="button" data-lightbox-close aria-label="<?php esc_attr_e( 'Tutup', 'uvasara' ); ?>"><?php echo uvasara_icon( 'close' ); // phpcs:ignore ?></button>
	<button class="icon-btn icon-btn--glass lightbox__prev" type="button" data-lightbox-step="-1" aria-label="<?php esc_attr_e( 'Sebelumnya', 'uvasara' ); ?>"><?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></button>
	<figure>
		<img alt="" data-lightbox-img>
		<figcaption><span data-lightbox-guest></span> <a href="#" download data-lightbox-download><?php echo uvasara_icon( 'download' ); // phpcs:ignore ?><?php esc_html_e( 'Unduh', 'uvasara' ); ?></a></figcaption>
	</figure>
	<button class="icon-btn icon-btn--glass lightbox__next" type="button" data-lightbox-step="1" aria-label="<?php esc_attr_e( 'Berikutnya', 'uvasara' ); ?>"><?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></button>
</div>
<?php
get_footer();
