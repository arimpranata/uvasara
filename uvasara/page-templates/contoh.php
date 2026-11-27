<?php
/**
 * Template Name: Contoh Undangan
 *
 * Semua jenis undangan, dikelompokkan per kategori, dengan tautan ke contoh desainnya.
 *
 * @package uvasara
 */

get_header();
?>
<section class="page-hero page-hero--center">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( __( 'Contoh undangan', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php esc_html_e( 'Temukan contoh undangan', 'uvasara' ); ?> <em><?php esc_html_e( 'untuk acara Anda.', 'uvasara' ); ?></em></h1>
		<p class="section__lead page-hero__lead"><?php esc_html_e( 'Lihat contoh berdasarkan jenis acara, lalu pilih tema yang paling sesuai untuk mulai membuat undangan.', 'uvasara' ); ?></p>
	</div>
</section>

<?php if ( class_exists( 'UDB_Galeri' ) && UDB_Galeri::items( 12 ) ) : ?>
	<section class="section section--live-top"><div class="wrap"><?php get_template_part( 'template-parts/live-slider' ); ?></div></section>
<?php endif; ?>

<section class="section">
	<?php if ( class_exists( 'UDB_Types_Acara' ) ) : ?>
		<?php get_template_part( 'template-parts/contoh-grid' ); ?>
	<?php else : ?>
		<div class="wrap"><p class="center muted"><?php esc_html_e( 'Aktifkan plugin Undangan Digital Bali untuk menampilkan contoh undangan.', 'uvasara' ); ?></p></div>
	<?php endif; ?>
</section>

<?php
get_template_part( 'template-parts/section', 'kisah' );
get_template_part( 'template-parts/section', 'cta' );
get_footer();
