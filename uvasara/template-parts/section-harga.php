<?php
/**
 * Paket & harga (beranda dan halaman Harga).
 *
 * @package uvasara
 */

$packages = uvasara_packages();
if ( ! $packages ) {
	return;
}
$head = ! isset( $args['head'] ) || $args['head'];
?>
<section class="section section--harga" id="harga">
	<div class="wrap">
		<?php if ( $head ) : ?>
			<div class="section__head reveal">
				<?php echo uvasara_label( __( 'Harga', 'uvasara' ) ); // phpcs:ignore ?>
				<h2 class="section__title"><?php esc_html_e( 'Pilih paket sesuai', 'uvasara' ); ?> <em><?php esc_html_e( 'kebutuhan acara Anda.', 'uvasara' ); ?></em></h2>
				<p class="section__lead"><?php esc_html_e( 'Mulai dengan membuat pratinjau. Bayar saat undangan siap dipublikasikan. Setiap paket berlaku untuk satu undangan.', 'uvasara' ); ?></p>
			</div>
		<?php endif; ?>
		<ul class="packages">
			<?php foreach ( $packages as $p ) : ?>
				<?php $pr = $p['price'] && ! empty( $p['key'] ) ? uvasara_paket_price( $p['key'] ) : null; ?>
				<li class="package reveal<?php echo ( $p['featured'] ? ' package--featured' : '' ) . ( $p['price'] ? '' : ' package--free' ); ?>">
					<?php if ( $p['featured'] ) : ?>
						<span class="tag package__tag"><?php esc_html_e( 'Paling lengkap untuk acara', 'uvasara' ); ?></span>
					<?php endif; ?>
					<h3 class="package__name"><?php echo esc_html( $p['name'] ); ?></h3>
					<p class="package__price">
						<?php if ( $pr && $pr['akhir'] < $pr['normal'] ) : ?><s class="package__was"><span class="screen-reader-text"><?php esc_html_e( 'Harga normal', 'uvasara' ); ?></span> <?php echo esc_html( uvasara_rupiah( $pr['normal'] ) ); ?></s><?php endif; ?>
						<?php echo esc_html( $p['price'] ? uvasara_rupiah( $pr ? $pr['akhir'] : $p['price'] ) : __( 'Gratis', 'uvasara' ) ); ?>
					</p>
					<?php if ( $pr && $pr['akhir'] < $pr['normal'] ) : ?><p class="package__promo"><?php echo esc_html( $pr['nama'] ); ?></p><?php endif; ?>
					<?php if ( $p['text'] ) : ?>
						<p class="package__text"><?php echo esc_html( $p['text'] ); ?></p>
					<?php endif; ?>
					<ul class="checklist">
						<?php foreach ( $p['features'] as $f ) : ?>
							<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php echo esc_html( $f ); ?></span></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( ! empty( $p['key'] ) && uvasara_paket_has_kamera( $p['key'] ) && uvasara_kamera_limit_text() ) : ?>
						<p class="package__limit"><?php echo uvasara_icon( 'camera' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Batas Kamera Tamu:', 'uvasara' ); ?></strong> <?php echo esc_html( uvasara_kamera_limit_text() ); ?></span></p>
					<?php endif; ?>
					<?php if ( $p['price'] ) : ?>
						<?php /* translators: %s: package name */ ?>
						<a class="btn btn--block <?php echo $p['featured'] ? 'btn--gold' : 'btn--ghost'; ?>" href="<?php echo esc_url( uvasara_order_url( ! empty( $p['key'] ) ? $p['key'] : $p['name'] ) ); ?>" rel="noopener"><?php echo esc_html( sprintf( __( 'Pilih %s', 'uvasara' ), $p['name'] ) ); ?></a>
					<?php else : ?>
						<a class="btn btn--block btn--ghost" href="<?php echo esc_url( uvasara_cta_url() ); ?>"><?php esc_html_e( 'Buat pratinjau gratis', 'uvasara' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( class_exists( 'UDB_Bayar' ) ) : ?>
			<p class="packages__note">
				<?php
				/* translators: %d: add-on percentage */
				echo esc_html( sprintf( __( 'Satu paket berlaku untuk satu undangan. Butuh undangan lagi? Tambahkan sebagai add-on dengan diskon %d%% dari harga paket. Pembayaran lewat transfer bank, aktif setelah bukti transfer diverifikasi.', 'uvasara' ), UDB_Bayar::addon_rate() ) );
				?>
				<?php if ( class_exists( 'UDB_Mitra' ) ) : ?>
					<a href="<?php echo esc_url( uvasara_mitra_url() ); ?>"><?php echo esc_html( sprintf( __( 'Jadi mitra & dapatkan %d%% komisi', 'uvasara' ), UDB_Mitra::rate() ) ); ?> →</a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( uvasara_opt( 'pricing_note' ) ) : ?>
			<p class="packages__note"><?php echo esc_html( uvasara_opt( 'pricing_note' ) ); ?></p>
		<?php endif; ?>
	</div>
</section>
