<?php
/**
 * Tanya jawab (accordion).
 *
 * @package uvasara
 */

$group = isset( $args['group'] ) ? $args['group'] : 'umum';
$faq   = uvasara_get_faq( $group );
?>
<section class="section section--faq" id="tanya">
	<div class="wrap faq">
		<div class="faq__head reveal">
			<?php echo uvasara_label( __( 'Tanya jawab', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title">
				<?php if ( 'harga' === $group ) : ?>
					<?php esc_html_e( 'Seputar', 'uvasara' ); ?> <em><?php esc_html_e( 'harga.', 'uvasara' ); ?></em>
				<?php else : ?>
					<?php esc_html_e( 'Ada pertanyaan?', 'uvasara' ); ?> <em><?php esc_html_e( 'Ngiring, kami bantu.', 'uvasara' ); ?></em>
				<?php endif; ?>
			</h2>
			<a class="link-arrow" href="mailto:<?php echo esc_attr( uvasara_opt( 'contact_email' ) ); ?>"><?php esc_html_e( 'Hubungi kami', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="faq__list reveal">
			<?php foreach ( $faq as $i => $item ) : ?>
				<details class="faq__item" <?php echo 0 === $i ? 'open' : ''; ?>>
					<summary><?php echo esc_html( $item['q'] ); ?><span class="faq__plus" aria-hidden="true"></span></summary>
					<div class="faq__answer"><?php echo wp_kses_post( wpautop( $item['a'] ) ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<script type="application/ld+json"><?php
echo wp_json_encode( array(
	'@context'   => 'https://schema.org',
	'@type'      => 'FAQPage',
	'mainEntity' => array_map( function ( $item ) {
		return array(
			'@type'          => 'Question',
			'name'           => $item['q'],
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $item['a'] ) ),
		);
	}, $faq ),
) );
?></script>
