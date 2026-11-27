<?php
/**
 * Slider contoh undangan per jenis.
 *
 * @package uvasara
 */

if ( ! class_exists( 'UDB_Types_Acara' ) ) {
	return;
}
$cats = UDB_Types_Acara::categories();
?>
<div class="uv-slider uv-slider--contoh reveal" data-slider>
	<div class="uv-slider__head">
		<div>
			<?php echo uvasara_label( __( 'Contoh undangan', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title section__title--sm"><?php esc_html_e( 'Satu platform untuk', 'uvasara' ); ?> <em><?php esc_html_e( 'berbagai jenis acara.', 'uvasara' ); ?></em></h2>
			<p class="section__lead jenis-lead"><?php esc_html_e( 'Pilih jenis acara dan tema yang paling sesuai. Uvasara dapat digunakan untuk momen keluarga, tradisi, perayaan, pertemuan komunitas, maupun acara bisnis.', 'uvasara' ); ?></p>
		</div>
		<div class="uv-slider__nav"><a class="link-arrow" href="<?php echo esc_url( uvasara_contoh_url() ); ?>"><?php esc_html_e( 'Semua contoh', 'uvasara' ); ?></a><button type="button" data-prev aria-label="<?php esc_attr_e( 'Sebelumnya', 'uvasara' ); ?>">‹</button><button type="button" data-next aria-label="<?php esc_attr_e( 'Berikutnya', 'uvasara' ); ?>">›</button></div>
	</div>
	<?php
	$jenis_kat = array(
		array( 'pernikahan', __( 'Pernikahan dan pawiwahan', 'uvasara' ), __( 'Undangan untuk hari istimewa bersama keluarga dan kerabat.', 'uvasara' ) ),
		array( 'upacara', __( 'Upacara adat dan keagamaan', 'uvasara' ), __( 'Otonan, metatah, hingga ngaben: sampaikan waktu, lokasi, dan informasi acara dengan jelas.', 'uvasara' ) ),
		array( 'perayaan', __( 'Perayaan keluarga', 'uvasara' ), __( 'Ulang tahun, sweet seventeen, wisuda, dan momen kebersamaan lainnya.', 'uvasara' ) ),
		array( 'perayaan', __( 'Acara komunitas', 'uvasara' ), __( 'Reuni dan arisan: kumpulkan informasi acara dan RSVP dalam satu tautan.', 'uvasara' ) ),
		array( 'bisnis', __( 'Acara bisnis', 'uvasara' ), __( 'Bagikan undangan untuk pertemuan, peresmian, atau acara perusahaan.', 'uvasara' ) ),
	);
	?>
	<ul class="jenis-kat">
		<?php foreach ( $jenis_kat as $jk ) : ?>
			<?php if ( isset( $cats[ $jk[0] ] ) ) : ?>
				<li><a href="<?php echo esc_url( uvasara_contoh_url() . '#' . $jk[0] ); ?>"><strong><?php echo esc_html( $jk[1] ); ?></strong><span><?php echo esc_html( $jk[2] ); ?></span></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
	<ul class="uv-slider__track">
		<?php foreach ( UDB_Types::all() as $key => $t ) : ?>
			<?php $pal = UDB_Types::palettes()[ $t['defaults']['design']['theme'] ?? 'emas' ] ?? array( 'accent' => '#8e6730', 'ink' => '#2f2620', 'light' => '#e9d8c4' ); ?>
			<li class="uv-slider__item contoh-card contoh-card--slide" style="--k-accent:<?php echo esc_attr( $pal['accent'] ); ?>;--k-ink:<?php echo esc_attr( $pal['ink'] ); ?>;--k-light:<?php echo esc_attr( $pal['light'] ); ?>">
				<div class="contoh-card__media">
					<img src="<?php echo esc_url( UDB_Types_Acara::image_url( $key ) ); ?>" alt="" loading="lazy" width="600" height="450">
					<span class="contoh-card__icon"><?php echo UDB_Types::icon_svg( $key, $pal['light'] ); // phpcs:ignore ?></span>
				</div>
				<div class="contoh-card__body">
					<span class="contoh-card__kat"><?php echo esc_html( $cats[ $t['kategori'] ?? '' ]['label'] ?? '' ); ?></span>
					<h3 class="contoh-card__name"><?php echo esc_html( $t['label'] ); ?></h3>
					<div class="contoh-card__actions">
						<a class="btn btn--sm btn--ghost" href="<?php echo esc_url( UDB_Portal::url( 'contoh/' . $key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat contoh', 'uvasara' ); ?> ↗</a>
						<a class="btn btn--sm btn--gold" href="<?php echo esc_url( add_query_arg( 'tipe', $key, uvasara_cta_url() ) ); ?>"><?php esc_html_e( 'Gunakan tema', 'uvasara' ); ?></a>
					</div>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
