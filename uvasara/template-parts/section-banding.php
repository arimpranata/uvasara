<?php
/**
 * Perbandingan dengan undangan online pada umumnya.
 *
 * @package uvasara
 */

$rows = array(
	array( __( 'Undangan digital dengan tautan bagikan', 'uvasara' ), __( 'Ada', 'uvasara' ) ),
	array( __( 'Tautan personal & konfirmasi WhatsApp', 'uvasara' ), __( 'Ada', 'uvasara' ) ),
	array( __( 'Kamera Tamu lewat QR, tanpa aplikasi', 'uvasara' ), __( 'Jarang', 'uvasara' ) ),
	array( __( 'Galeri foto dari tamu di halaman undangan', 'uvasara' ), __( 'Jarang', 'uvasara' ) ),
	array( __( 'Rencana anggaran biaya nikah', 'uvasara' ), __( 'Jarang', 'uvasara' ) ),
	array( __( 'Kalender Dewasa Ayu & checklist 12 bulan', 'uvasara' ), __( 'Jarang', 'uvasara' ) ),
);
?>
<section class="section section--banding" id="banding">
	<div class="wrap">
		<div class="section__head reveal">
			<?php echo uvasara_label( __( 'Mengapa Uvasara', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Lebih dari', 'uvasara' ); ?> <em><?php esc_html_e( 'undangan online biasa.', 'uvasara' ); ?></em></h2>
		</div>
		<div class="reveal">
			<table class="banding">
				<thead>
					<tr><th scope="col"><?php esc_html_e( 'Fitur', 'uvasara' ); ?></th><th scope="col"><?php esc_html_e( 'Undangan online umumnya', 'uvasara' ); ?></th><th scope="col">Uvasara</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $r[0] ); ?></th>
							<td><?php echo esc_html( $r[1] ); ?></td>
							<td class="is-yes"><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span class="screen-reader-text"><?php esc_html_e( 'Ada', 'uvasara' ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
