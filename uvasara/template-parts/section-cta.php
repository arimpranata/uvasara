<?php
/**
 * Ajakan penutup.
 *
 * @package uvasara
 */
?>
<section class="section section--cta">
	<div class="wrap">
		<div class="cta-card framed reveal">
			<?php echo uvasara_corners(); // phpcs:ignore ?>
			<div class="cta-card__gunungan" aria-hidden="true"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
			<?php echo uvasara_ornament(); // phpcs:ignore ?>
			<h2 class="cta-card__title"><?php esc_html_e( 'Hari itu hanya datang sekali.', 'uvasara' ); ?><br><em><?php esc_html_e( 'Abadikan dari setiap sudut.', 'uvasara' ); ?></em></h2>
			<p><?php esc_html_e( 'Buat undangannya, letakkan QR di acara, dan biarkan para tamu menuliskan sisa kisahnya.', 'uvasara' ); ?></p>
			<a class="btn btn--gold btn--lg" href="<?php echo esc_url( uvasara_cta_url() ); ?>"><?php echo esc_html( uvasara_opt( 'cta_text' ) ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
			<p class="cta-card__note"><?php esc_html_e( 'Pratinjau gratis · tamu tanpa akun · tanpa aplikasi', 'uvasara' ); ?></p>
		</div>
	</div>
</section>
