<?php
/**
 * Cara kerja — tiga babak, di atas latar lontar.
 *
 * @package uvasara
 */

$steps = array(
	array(
		'babak' => __( 'Babak I', 'uvasara' ),
		'title' => __( 'Pilih jenis acara dan tema', 'uvasara' ),
		'text'  => __( 'Pilih jenis acara dan tema yang sesuai dengan suasana acara Anda.', 'uvasara' ),
		'icon'  => 'film',
	),
	array(
		'babak' => __( 'Babak II', 'uvasara' ),
		'title' => __( 'Isi informasi dan buat pratinjau', 'uvasara' ),
		'text'  => __( 'Isi informasi acara dan lihat pratinjaunya di ponsel sebelum undangan dibagikan.', 'uvasara' ),
		'icon'  => 'phone',
	),
	array(
		'babak' => __( 'Babak III', 'uvasara' ),
		'title' => __( 'Pilih paket dan publikasikan', 'uvasara' ),
		'text'  => __( 'Pilih paket dan publikasikan saat undangan siap digunakan, lalu bagikan tautannya ke tamu.', 'uvasara' ),
		'icon'  => 'check',
	),
);
?>
<section class="section section--lontar" id="cara-kerja">
	<div class="wrap">
		<div class="section__head reveal">
			<?php echo uvasara_label( __( 'Cara kerja', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Tiga langkah', 'uvasara' ); ?> <em><?php esc_html_e( 'sampai undangan dibagikan.', 'uvasara' ); ?></em></h2>
		</div>

		<ol class="steps" data-slider>
			<?php foreach ( $steps as $i => $s ) : ?>
				<li class="step reveal">
					<div class="step__art step__art--<?php echo (int) $i + 1; ?>" aria-hidden="true">
						<span class="step__num"><?php echo esc_html( str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<?php echo uvasara_icon( $s['icon'] ); // phpcs:ignore ?>
					</div>
					<p class="step__babak"><?php echo esc_html( $s['babak'] ); ?></p>
					<h3 class="step__title"><?php echo esc_html( $s['title'] ); ?></h3>
					<p><?php echo esc_html( $s['text'] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
		<p class="swipe-hint swipe-hint--dark"><?php esc_html_e( 'Geser', 'uvasara' ); ?> <span aria-hidden="true">⟶</span></p>
		<?php echo uvasara_ornament( 'section__ornament' ); // phpcs:ignore ?>
	</div>
</section>
