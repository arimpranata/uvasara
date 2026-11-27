<?php
/**
 * Beranda bagian 2: undangan yang sudah tayang (slider), lalu contoh undangan (slider).
 *
 * @package uvasara
 */

if ( ! class_exists( 'UDB_Types_Acara' ) ) {
	get_template_part( 'template-parts/section', 'ragam' );
	return;
}
?>
<section class="section section--portfolio" id="contoh">
	<div class="wrap">
		<?php get_template_part( 'template-parts/live-slider' ); ?>
		<?php get_template_part( 'template-parts/contoh-slider' ); ?>
	</div>
</section>
