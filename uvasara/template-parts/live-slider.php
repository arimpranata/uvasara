<?php
/**
 * Slider undangan yang sudah tayang (hanya yang pemiliknya setuju tampil di galeri).
 * Panel gelap: teks pengantar di kiri, kartu bergaya layar ponsel di kanan.
 *
 * @package uvasara
 */

if ( ! class_exists( 'UDB_Galeri' ) ) {
	return;
}
$items = UDB_Galeri::items( 12 );
if ( ! $items ) {
	return;
}
$count = count( $items );
?>
<div class="uv-slider uv-slider--live live-panel reveal" data-slider>
	<span class="live-panel__glow" aria-hidden="true"></span>
	<div class="live-panel__intro">
		<p class="live-badge"><i></i><?php esc_html_e( 'Sedang tayang', 'uvasara' ); ?></p>
		<h2 class="section__title section__title--sm"><?php esc_html_e( 'Undangan yang', 'uvasara' ); ?> <em><?php esc_html_e( 'sudah dibagikan.', 'uvasara' ); ?></em></h2>
		<p class="live-panel__lead"><?php esc_html_e( 'Undangan asli dari keluarga yang memakai Uvasara. Ketuk salah satu untuk membukanya seperti yang dilihat tamu.', 'uvasara' ); ?></p>
		<p class="live-panel__count"><strong><?php echo esc_html( number_format_i18n( $count ) ); ?></strong> <?php echo esc_html( _n( 'undangan tampil di galeri', 'undangan tampil di galeri', $count, 'uvasara' ) ); ?></p>
		<div class="uv-slider__nav"><button type="button" data-prev aria-label="<?php esc_attr_e( 'Sebelumnya', 'uvasara' ); ?>">‹</button><button type="button" data-next aria-label="<?php esc_attr_e( 'Berikutnya', 'uvasara' ); ?>">›</button></div>
	</div>
	<div class="live-panel__stage">
		<ul class="uv-slider__track">
			<?php foreach ( $items as $it ) : ?>
				<?php
				$img = $it['image'] ? $it['image'] : ( class_exists( 'UDB_Types_Acara' ) ? UDB_Types_Acara::image_url( $it['type'] ) : '' );
				?>
				<li class="uv-slider__item live-card">
					<a href="<?php echo esc_url( $it['url'] ); ?>" target="_blank" rel="noopener">
						<span class="live-card__phone">
							<span class="live-card__notch" aria-hidden="true"></span>
							<?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy"><?php endif; ?>
							<span class="live-card__kat"><?php echo esc_html( $it['type_label'] ); ?></span>
							<span class="live-card__cover">
								<small><?php esc_html_e( 'Undangan', 'uvasara' ); ?></small>
								<span class="live-card__names"><?php echo esc_html( $it['names'] ? $it['names'] : $it['title'] ); ?></span>
								<?php if ( $it['date'] ) : ?><span class="live-card__date"><?php echo esc_html( $it['date'] ); ?></span><?php endif; ?>
							</span>
						</span>
						<span class="live-card__go"><?php esc_html_e( 'Buka undangan', 'uvasara' ); ?> <b aria-hidden="true">↗</b></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="uv-slider__note"><?php esc_html_e( 'Ditampilkan atas persetujuan pemilik undangan.', 'uvasara' ); ?></p>
	</div>
</div>
