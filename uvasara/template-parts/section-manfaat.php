<?php
/**
 * Beranda: ringkasan manfaat (panduan copy "Undangan untuk Beragam Acara").
 *
 * @package uvasara
 */

$items = array(
	array( 'link', __( 'Satu undangan, mudah dibagikan', 'uvasara' ), __( 'Bagikan tautan undangan kepada keluarga, teman, tamu, atau rekan kerja.', 'uvasara' ) ),
	array( 'check', __( 'RSVP lebih tertata', 'uvasara' ), __( 'Bantu tuan rumah mengetahui konfirmasi kehadiran tamu.', 'uvasara' ) ),
);
if ( function_exists( 'uvk_opt' ) ) {
	$items[] = array( 'camera', __( 'QR Kamera Tamu', 'uvasara' ), __( 'Undang tamu untuk mengirim foto acara melalui ponsel mereka.', 'uvasara' ) );
}
$items[] = array( 'image', __( 'Tema untuk beragam acara', 'uvasara' ), __( 'Pilih desain sesuai suasana dan jenis acara.', 'uvasara' ) );
if ( function_exists( 'uvc_app_url' ) ) {
	$items[] = array( 'list', __( 'Panduan khas Bali', 'uvasara' ), __( 'Gunakan RAB, Wariga, dan checklist bila sesuai dengan kebutuhan acara.', 'uvasara' ) );
}
?>
<section class="section section--manfaat" aria-label="<?php esc_attr_e( 'Manfaat Uvasara', 'uvasara' ); ?>">
	<div class="wrap">
		<ul class="manfaat reveal">
			<?php foreach ( $items as $it ) : ?>
				<li>
					<span class="manfaat__icon" aria-hidden="true"><?php echo uvasara_icon( $it[0] ); // phpcs:ignore ?></span>
					<strong><?php echo esc_html( $it[1] ); ?></strong>
					<span><?php echo esc_html( $it[2] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
