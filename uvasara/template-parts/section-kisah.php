<?php
/**
 * Contoh album / kisah tamu (slider geser).
 *
 * @package uvasara
 */

$kisah = uvasara_get_kisah();
if ( ! $kisah ) {
	return; // Hanya kisah nyata dari menu Kisah Tamu yang ditampilkan.
}
?>
<section class="section section--kisah" id="kisah">
	<div class="wrap">
		<div class="section__head section__head--row reveal">
			<div>
				<?php echo uvasara_label( __( 'Lihat contoh', 'uvasara' ) ); // phpcs:ignore ?>
				<h2 class="section__title"><?php esc_html_e( 'Kisah dari', 'uvasara' ); ?> <em><?php esc_html_e( 'banyak upacara.', 'uvasara' ); ?></em></h2>
			</div>
			<div class="slider-nav">
				<button type="button" class="icon-btn" data-slide="-1" aria-label="<?php esc_attr_e( 'Sebelumnya', 'uvasara' ); ?>"><?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></button>
				<button type="button" class="icon-btn" data-slide="1" aria-label="<?php esc_attr_e( 'Berikutnya', 'uvasara' ); ?>"><?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></button>
			</div>
		</div>
	</div>

	<div class="slider" data-slider tabindex="0">
		<?php foreach ( $kisah as $i => $k ) : ?>
			<article class="kisah-card framed">
				<?php echo uvasara_corners(); // phpcs:ignore ?>
				<div class="kisah-card__media kisah-card__media--<?php echo esc_attr( $i % 4 + 1 ); ?>" <?php echo $k['image'] ? 'style="background-image:url(' . esc_url( $k['image'] ) . ')"' : ''; ?>>
					<?php if ( $k['label'] ) : ?><span class="tag"><?php echo esc_html( $k['label'] ); ?></span><?php endif; ?>
				</div>
				<blockquote>
					<p>“<?php echo esc_html( $k['quote'] ); ?>”</p>
					<footer>
						<cite><?php echo esc_html( $k['name'] ); ?></cite>
						<?php if ( $k['link'] ) : ?>
							<a href="<?php echo esc_url( $k['link'] ); ?>" class="link-arrow"><?php esc_html_e( 'Lihat album', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
						<?php endif; ?>
					</footer>
				</blockquote>
			</article>
		<?php endforeach; ?>
	</div>
	<p class="swipe-hint"><?php esc_html_e( 'Geser', 'uvasara' ); ?> <span aria-hidden="true">⟶</span></p>
</section>
