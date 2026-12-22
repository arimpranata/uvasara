<?php
/**
 * Perbandingan fitur per paket (halaman Fitur dan Harga).
 *
 * @package uvasara
 */

$head = ! isset( $args['head'] ) || $args['head'];
$cta  = ! isset( $args['cta'] ) || $args['cta'];
?>
<?php if ( class_exists( 'UDB_Paket' ) ) : ?>
	<?php
	$paket = UDB_Paket::all();
	$rows  = array(
		array( __( 'Buat & pratinjau undangan (semua jenis & gaya)', 'uvasara' ), null ),
		array( __( 'Editor visual dengan pratinjau ponsel', 'uvasara' ), null ),
		array( __( 'RAB Pernikahan & kalender wariga', 'uvasara' ), null ),
		array( __( 'Publikasi dengan tautan sendiri', 'uvasara' ), 'publish' ),
		array( __( 'Tautan personal per tamu (?kepada=)', 'uvasara' ), 'publish' ),
		array( __( 'RSVP, buku tamu & ucapan', 'uvasara' ), 'publish' ),
		array( __( 'Musik, peta & hitung mundur', 'uvasara' ), 'publish' ),
		array( __( 'Amplop digital / QRIS', 'uvasara' ), 'lengkap' ),
		array( __( 'Pelacakan siapa yang membuka undangan', 'uvasara' ), 'lengkap' ),
		array( __( 'Galeri foto slide', 'uvasara' ), 'lengkap' ),
		array( __( 'Kamera Tamu lewat QR & galeri foto tamu', 'uvasara' ), 'kamera' ),
		array( __( 'Unduh semua foto tamu (.zip)', 'uvasara' ), 'kamera' ),
		array( __( 'Pengisian undangan oleh tim + 1x revisi', 'uvasara' ), 'bantuan' ),
		array( __( 'Bantuan prioritas lewat WhatsApp', 'uvasara' ), 'bantuan' ),
	);
	?>
	<section class="section section--banding" id="paket">
		<div class="wrap">
			<?php if ( $head ) : ?>
			<div class="section__head reveal">
				<?php echo uvasara_label( __( 'Perbandingan paket', 'uvasara' ) ); // phpcs:ignore ?>
				<h2 class="section__title"><?php esc_html_e( 'Fitur aktif otomatis', 'uvasara' ); ?> <em><?php esc_html_e( 'sesuai paket.', 'uvasara' ); ?></em></h2>
				<p class="section__lead"><?php esc_html_e( 'Paket berlaku per undangan. Begitu paket diaktifkan, fiturnya langsung terbuka di editor Anda.', 'uvasara' ); ?></p>
			</div>
			<?php endif; ?>
			<div class="reveal banding-wrap">
				<table class="banding banding--paket">
					<thead><tr><th scope="col"><?php esc_html_e( 'Fitur', 'uvasara' ); ?></th>
						<?php foreach ( $paket as $k => $p ) : ?><th scope="col"><?php echo esc_html( $p['nama'] ); ?><small><?php echo (int) $p['harga'] ? uvasara_paket_price_html( $k ) : esc_html( UDB_Paket::rupiah( 0 ) ); // phpcs:ignore ?></small></th><?php endforeach; ?>
					</tr></thead>
					<tbody>
						<?php foreach ( $rows as $r ) : ?>
							<tr><th scope="row"><?php echo esc_html( $r[0] ); ?></th>
								<?php foreach ( $paket as $p ) : ?>
									<?php
									$f  = $p['fitur'];
									$on = null === $r[1] || ( 'lengkap' === $r[1] ? ! empty( $f['publish'] ) && ( ! isset( $f['lengkap'] ) || $f['lengkap'] ) : ! empty( $f[ $r[1] ] ) );
									?>
									<td class="<?php echo $on ? 'is-yes' : ''; ?>"><?php echo $on ? uvasara_icon( 'check' ) . '<span class="screen-reader-text">' . esc_html__( 'Ada', 'uvasara' ) . '</span>' : '–'; // phpcs:ignore ?></td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php if ( $cta ) : ?><p class="center"><a class="btn btn--gold" href="<?php echo esc_url( uvasara_harga_url() ); ?>"><?php esc_html_e( 'Lihat harga & pesan paket', 'uvasara' ); ?></a></p><?php endif; ?>
		</div>
	</section>
<?php endif; ?>
