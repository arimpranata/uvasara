<?php
/**
 * Tautan ke halaman lain (fitur lengkap, harga, RAB pernikahan, tanya jawab).
 * Kartu bernomor dengan foto berbingkai lengkung, senada dengan hero.
 *
 * @package uvasara
 */

$jl_img = static function ( $type, $fallback ) {
	return class_exists( 'UDB_Types_Acara' ) ? UDB_Types_Acara::image_url( $type ) : uvasara_img( $fallback );
};
$links = array(
	array( 'film', __( 'Fitur lengkap', 'uvasara' ), __( 'Penjelasan detail undangan, Kamera Tamu, editor, dan privasi.', 'uvasara' ), uvasara_fitur_url(), uvasara_img( 'ragam-bali' ) ),
	array( 'check', __( 'Harga & paket', 'uvasara' ), __( 'Pratinjau gratis, lalu pilih paket Bronze sampai Titanium.', 'uvasara' ), uvasara_harga_url(), $jl_img( 'ulang-tahun', 'ragam-modern' ) ),
	array( 'list', __( 'RAB Pernikahan & Wariga', 'uvasara' ), __( 'Anggaran pawiwahan, vendor, dan kalender hari baik Bali.', 'uvasara' ), uvasara_fitur_url() . '#rencana-biaya', $jl_img( 'wiwaha', 'ragam-agung' ) ),
	array( 'users', __( 'Cara kerja & tanya jawab', 'uvasara' ), __( 'Tiga langkah dari undangan sampai foto tamu.', 'uvasara' ), uvasara_fitur_url() . '#cara-kerja', $jl_img( 'otonan', 'ragam-taman' ) ),
);
?>
<section class="section section--jelajah">
	<div class="wrap">
		<div class="jelajah-head reveal">
			<?php echo uvasara_label( __( 'Jelajahi Uvasara', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title section__title--sm"><?php esc_html_e( 'Semua yang perlu Anda tahu,', 'uvasara' ); ?> <em><?php esc_html_e( 'sebelum mulai.', 'uvasara' ); ?></em></h2>
		</div>
		<ul class="jelajah reveal">
			<?php foreach ( $links as $i => $l ) : ?>
				<li><a class="jelajah__card" href="<?php echo esc_url( $l[3] ); ?>">
					<span class="jelajah__media" aria-hidden="true">
						<img src="<?php echo esc_url( $l[4] ); ?>" alt="" loading="lazy" width="300" height="200">
						<span class="jelajah__icon"><?php echo uvasara_icon( $l[0] ); // phpcs:ignore ?></span>
					</span>
					<span class="jelajah__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
					<strong><?php echo esc_html( $l[1] ); ?></strong>
					<span class="jelajah__text"><?php echo esc_html( $l[2] ); ?></span>
					<span class="jelajah__go"><?php esc_html_e( 'Buka', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></span>
				</a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
