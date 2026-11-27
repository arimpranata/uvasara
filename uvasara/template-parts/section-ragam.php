<?php
/**
 * Ragam acara: foto per kategori undangan (atau ragam pasangan bila plugin undangan tidak aktif).
 *
 * @package uvasara
 */

if ( class_exists( 'UDB_Types_Acara' ) ) {
	$items = array();
	foreach ( array( 'wiwaha', 'otonan', 'ngenteg-linggih', 'graduation', 'sweet-sixteen', 'reuni', 'grand-opening', 'exhibition' ) as $key ) {
		if ( UDB_Types::exists( $key ) ) {
			$t       = UDB_Types::get( $key );
			$items[] = array( UDB_Types_Acara::image_url( $key ), $t['short'], uvasara_contoh_url() . '#' . ( $t['kategori'] ?? '' ) );
		}
	}
} else {
	$items = array(
		array( uvasara_img( 'ragam-bali' ), __( 'Pawiwahan Bali', 'uvasara' ), '' ),
		array( uvasara_img( 'ragam-agung' ), __( 'Payas agung', 'uvasara' ), '' ),
		array( uvasara_img( 'ragam-modern' ), __( 'Gaya modern', 'uvasara' ), '' ),
		array( uvasara_img( 'ragam-taman' ), __( 'Acara di taman', 'uvasara' ), '' ),
		array( uvasara_img( 'ragam-pantai' ), __( 'Di tepi pantai', 'uvasara' ), '' ),
	);
}
?>
<section class="section section--ragam" id="ragam">
	<div class="wrap">
		<div class="section__head section__head--row reveal">
			<div>
				<?php echo uvasara_label( __( 'Untuk setiap acara', 'uvasara' ) ); // phpcs:ignore ?>
				<h2 class="section__title"><?php esc_html_e( 'Satu tempat untuk', 'uvasara' ); ?> <em><?php esc_html_e( 'beragam acara dan adat.', 'uvasara' ); ?></em></h2>
			</div>
			<?php if ( class_exists( 'UDB_Types_Acara' ) ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( uvasara_contoh_url() ); ?>"><?php esc_html_e( 'Lihat semua contoh', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</div>
		<ul class="ragam ragam--<?php echo count( $items ); ?> reveal">
			<?php foreach ( $items as $it ) : ?>
				<li>
					<?php if ( $it[2] ) : ?><a href="<?php echo esc_url( $it[2] ); ?>"><?php endif; ?>
					<img src="<?php echo esc_url( $it[0] ); ?>" alt="<?php echo esc_attr( $it[1] ); ?>" loading="lazy" width="500" height="667"><span><?php echo esc_html( $it[1] ); ?></span>
					<?php if ( $it[2] ) : ?></a><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
