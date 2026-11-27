<?php
/**
 * 404.
 *
 * @package uvasara
 */

get_header();
?>
<section class="page-hero page-hero--center page-hero--404">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<div class="lost-gunungan" aria-hidden="true"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
		<?php echo uvasara_label( '404' ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php esc_html_e( 'Lakon ini tak ditemukan', 'uvasara' ); ?> <em><?php esc_html_e( 'di balik kelir.', 'uvasara' ); ?></em></h1>
		<p class="page-hero__lead"><?php esc_html_e( 'Mungkin tautannya keliru atau album sudah dihapus penyelenggara.', 'uvasara' ); ?></p>
		<a class="btn btn--gold" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Kembali ke beranda', 'uvasara' ); ?></a>
	</div>
</section>
<?php
get_footer();
