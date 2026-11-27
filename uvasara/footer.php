<?php
/**
 * Footer.
 *
 * @package uvasara
 */

$phone = uvasara_contact_phone();
$email = uvasara_opt( 'contact_email' );
?>
</main>

<footer class="site-footer">
	<div class="site-footer__gunungan" aria-hidden="true"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
	<div class="wrap">
		<div class="site-footer__top">
			<div class="site-footer__brand">
				<?php uvasara_brand(); ?>
				<p class="site-footer__tagline"><?php echo esc_html( uvasara_opt( 'footer_tagline' ) ); ?></p>
				<h2 class="footer-title"><?php esc_html_e( 'Kontak', 'uvasara' ); ?></h2>
				<ul class="contact-list">
					<?php if ( $phone ) : ?>
						<li><a href="<?php echo esc_url( uvasara_whatsapp_url() ); ?>" rel="noopener"><?php echo uvasara_icon( 'phone' ); // phpcs:ignore ?><?php echo esc_html( $phone ); ?></a></li>
					<?php endif; ?>
					<?php if ( $email ) : ?>
						<li><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo uvasara_icon( 'mail' ); // phpcs:ignore ?><?php echo esc_html( $email ); ?></a></li>
					<?php endif; ?>
					<?php if ( uvasara_opt( 'contact_addr' ) ) : ?>
						<li class="muted"><?php echo esc_html( uvasara_opt( 'contact_addr' ) ); ?></li>
					<?php endif; ?>
				</ul>
			</div>

			<div class="site-footer__col">
				<h2 class="footer-title"><?php esc_html_e( 'Produk', 'uvasara' ); ?></h2>
				<?php uvasara_menu( 'footer_produk', 'footer-menu' ); ?>
			</div>
			<div class="site-footer__col">
				<h2 class="footer-title"><?php esc_html_e( 'Untuk Acara', 'uvasara' ); ?></h2>
				<?php uvasara_menu( 'footer_acara', 'footer-menu' ); ?>
			</div>
			<div class="site-footer__col">
				<h2 class="footer-title"><?php esc_html_e( 'Sumber', 'uvasara' ); ?></h2>
				<?php uvasara_menu( 'footer_sumber', 'footer-menu' ); ?>
			</div>
		</div>

		<?php if ( uvasara_opt( 'payments_enabled' ) ) : ?>
			<div class="payments">
				<span class="muted"><?php esc_html_e( 'Pembayaran aman melalui', 'uvasara' ); ?></span>
				<ul>
					<li>QRIS</li><li>GoPay</li><li><?php esc_html_e( 'Transfer Bank', 'uvasara' ); ?></li><li>Visa / Mastercard</li>
				</ul>
			</div>
		<?php endif; ?>

		<?php echo uvasara_ornament( 'site-footer__ornament' ); // phpcs:ignore ?>

		<div class="site-footer__bottom">
			<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> · <?php esc_html_e( 'Suksma, dibuat dengan bakti di Bali.', 'uvasara' ); ?></p>
			<?php uvasara_menu( 'footer_legal', 'legal-menu' ); ?>
		</div>
	</div>
</footer>

<div class="sticky-cta" data-sticky-cta>
	<a class="btn btn--gold btn--block" href="<?php echo esc_url( uvasara_cta_url() ); ?>"><?php echo esc_html( uvasara_opt( 'cta_text' ) ); ?></a>
	<small><?php esc_html_e( 'Gratis dicoba · tamu tanpa aplikasi', 'uvasara' ); ?></small>
</div>

<?php if ( uvasara_opt( 'cookie_enabled' ) ) : ?>
	<div class="cookie" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Persetujuan cookie', 'uvasara' ); ?>" data-cookie hidden>
		<p class="cookie__title"><?php esc_html_e( 'Kami memakai cookie', 'uvasara' ); ?></p>
		<p><?php
			printf(
				/* translators: %s: privacy policy link */
				esc_html__( 'Sebagian cookie wajib agar kamu tetap masuk dan tidak terhitung dua kali sebagai tamu. Sisanya (analitik) hanya aktif bila kamu izinkan. %s', 'uvasara' ),
				'<a href="' . esc_url( uvasara_opt( 'privacy_url' ) ? uvasara_opt( 'privacy_url' ) : get_privacy_policy_url() ) . '">' . esc_html__( 'Kebijakan Privasi', 'uvasara' ) . '</a>'
			);
		?></p>
		<div class="cookie__actions">
			<button type="button" class="btn btn--gold btn--sm" data-cookie-choice="all"><?php esc_html_e( 'Terima semua', 'uvasara' ); ?></button>
			<button type="button" class="btn btn--ghost btn--sm" data-cookie-choice="essential"><?php esc_html_e( 'Hanya yang perlu', 'uvasara' ); ?></button>
		</div>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
