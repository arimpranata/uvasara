<?php
/**
 * Galeri preset film.
 *
 * @package uvasara
 */
?>
<section class="section section--preset" id="preset">
	<div class="wrap">
		<div class="section__head reveal">
			<?php echo uvasara_label( __( 'Preset film', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Enam warna,', 'uvasara' ); ?> <em><?php esc_html_e( 'satu jiwa Bali.', 'uvasara' ); ?></em></h2>
			<p class="section__lead"><?php esc_html_e( 'Setiap jepretan diolah langsung di ponsel tamu — lengkap dengan butir film, vinyet, dan bingkai polaroid bertuliskan namamu.', 'uvasara' ); ?></p>
		</div>
		<div class="presets">
			<?php foreach ( uvasara_presets() as $key => $p ) : ?>
				<figure class="preset-card reveal">
					<div class="preset-card__photo preset-filter--<?php echo esc_attr( $key ); ?>">
						<img src="<?php echo esc_url( uvasara_img( 'preset-' . $key ) ); ?>" alt="" loading="lazy" width="800" height="600">
					</div>
					<figcaption>
						<strong><?php echo esc_html( $p['name'] ); ?></strong>
						<span><?php echo esc_html( $p['desc'] ); ?></span>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
