<?php
/**
 * Beranda bagian 3: fitur unggulan dengan ilustrasi (Kamera Tamu, RAB Pernikahan, editor visual,
 * add-on, mitra).
 *
 * @package uvasara
 */

$kamera = function_exists( 'uvk_opt' );
$rab    = function_exists( 'uvc_app_url' );
$udb    = class_exists( 'UDB_Paket' );
$shots  = $kamera ? (int) uvk_opt( 'shots' ) : 15;
$disc   = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::addon_rate() : 30;
$kom    = class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30;
$check  = uvasara_icon( 'check' );
$li     = function ( $items ) use ( $check ) {
	echo '<ul class="checklist">';
	foreach ( $items as $it ) {
		echo '<li>' . $check . '<span>' . esc_html( $it ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- ikon internal.
	}
	echo '</ul>';
};
?>
<section class="section section--unggulan" id="fitur">
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Fitur unggulan', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Undangan yang membantu', 'uvasara' ); ?> <em><?php esc_html_e( 'acara lebih tertata.', 'uvasara' ); ?></em></h2>
			<p class="section__lead"><?php esc_html_e( 'Sampaikan informasi acara, kelola RSVP, kumpulkan foto tamu, dan gunakan panduan khas Bali bila acara Anda memerlukannya — semuanya dari satu akun.', 'uvasara' ); ?></p>
		</div>

		<div class="bento">
			<?php if ( $kamera ) : ?>
				<article class="bento__card bento__card--wide bento__card--dark reveal">
					<div class="bento__copy">
						<p class="fitur__badge"><?php esc_html_e( 'Kamera Tamu', 'uvasara' ); ?></p>
						<h3 class="bento__title"><?php esc_html_e( 'Momen acara dari sudut pandang para tamu', 'uvasara' ); ?></h3>
						<p><?php esc_html_e( 'Bagikan QR Kamera Tamu agar tamu dapat mengirim foto acara melalui ponsel. Foto yang terkumpul membantu tuan rumah melihat lebih banyak momen dari acara.', 'uvasara' ); ?></p>
						<?php
						$li(
							array(
								/* translators: %d: photos per guest */
								sprintf( __( '%d jepretan per tamu, filter film bernuansa Bali', 'uvasara' ), $shots ),
								__( 'Buka-tutup otomatis sesuai jam acara', 'uvasara' ),
								__( 'Galeri foto tamu & unduh semua (.zip)', 'uvasara' ),
							)
						);
						?>
					</div>
					<?php get_template_part( 'template-parts/visual', null, array( 'v' => 'kamera' ) ); ?>
				</article>
			<?php endif; ?>

			<?php if ( $rab ) : ?>
				<article class="bento__card reveal">
					<div class="bento__copy">
						<p class="fitur__badge"><?php esc_html_e( 'Fitur khas Bali · RAB & Wariga', 'uvasara' ); ?></p>
						<h3 class="bento__title"><?php esc_html_e( 'Fitur tambahan untuk persiapan acara di Bali', 'uvasara' ); ?></h3>
						<p><?php esc_html_e( 'Untuk acara yang memerlukannya, gunakan panduan RAB pernikahan adat Bali, Wariga, dan checklist persiapan. Fitur ini melengkapi undangan digital dan dapat digunakan sesuai kebutuhan acara Anda.', 'uvasara' ); ?></p>
					</div>
					<?php get_template_part( 'template-parts/visual', null, array( 'v' => 'rab' ) ); ?>
				</article>
			<?php endif; ?>

			<article class="bento__card reveal">
				<div class="bento__copy">
					<p class="fitur__badge"><?php esc_html_e( 'Editor visual', 'uvasara' ); ?></p>
					<h3 class="bento__title"><?php esc_html_e( 'Ketik di kiri, lihat hasilnya di kanan', 'uvasara' ); ?></h3>
					<p><?php esc_html_e( 'Isi nama, acara, lokasi, dan foto; pratinjau di bingkai ponsel berubah seketika. Pilih gaya desain dan warna dengan sekali klik.', 'uvasara' ); ?></p>
				</div>
				<?php get_template_part( 'template-parts/visual', null, array( 'v' => 'editor' ) ); ?>
			</article>

			<?php if ( $udb ) : ?>
				<article class="bento__card bento__card--soft reveal">
					<div class="bento__copy">
						<p class="fitur__badge"><?php esc_html_e( 'Add-on', 'uvasara' ); ?></p>
						<h3 class="bento__title"><?php echo esc_html( sprintf( __( 'Undangan berikutnya hemat %d%%', 'uvasara' ), $disc ) ); ?></h3>
						<p><?php esc_html_e( 'Satu paket untuk satu undangan. Pernikahan lalu Otonan si kecil? Undangan tambahan cukup bayar harga paket dikurangi diskon.', 'uvasara' ); ?></p>
					</div>
					<?php get_template_part( 'template-parts/visual', null, array( 'v' => 'addon' ) ); ?>
				</article>
			<?php endif; ?>

			<?php if ( class_exists( 'UDB_Mitra' ) ) : ?>
				<article class="bento__card bento__card--gold reveal">
					<div class="bento__copy">
						<p class="fitur__badge"><?php esc_html_e( 'Mitra', 'uvasara' ); ?></p>
						<h3 class="bento__title"><?php echo esc_html( sprintf( __( 'Jual undangan, dapat %d%% komisi', 'uvasara' ), $kom ) ); ?></h3>
						<p><?php esc_html_e( 'Untuk WO, fotografer, sanggar, atau siapa saja. Bagikan tautan atau pesankan undangan untuk klien; komisi tercatat otomatis.', 'uvasara' ); ?></p>
						<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( uvasara_mitra_url() ); ?>"><?php esc_html_e( 'Gabung jadi mitra', 'uvasara' ); ?></a>
						<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( uvasara_b2b_url() ); ?>"><?php esc_html_e( 'Kerja sama WO & EO', 'uvasara' ); ?></a>
					</div>
					<?php get_template_part( 'template-parts/visual', null, array( 'v' => 'reseller' ) ); ?>
				</article>
			<?php endif; ?>
		</div>

		<p class="center bento__more"><a class="btn btn--gold" href="<?php echo esc_url( uvasara_fitur_url() ); ?>"><?php esc_html_e( 'Lihat semua fitur', 'uvasara' ); ?></a> <a class="btn btn--ghost" href="<?php echo esc_url( uvasara_harga_url() ); ?>"><?php esc_html_e( 'Lihat harga', 'uvasara' ); ?></a></p>
	</div>
</section>
