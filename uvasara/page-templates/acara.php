<?php
/**
 * Template Name: Untuk Acara (Pawiwahan, Otonan, dll.)
 *
 * Judul halaman = judul hero, kutipan = deskripsi, isi halaman tampil di bawah hero.
 *
 * @package uvasara
 */

get_header();

while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/section', 'hero', array(
		'eyebrow' => __( 'Untuk acara', 'uvasara' ),
		'title'   => get_the_title(),
		'text'    => has_excerpt() ? get_the_excerpt() : uvasara_opt( 'hero_text' ),
	) );

	if ( get_the_content() ) :
		?>
		<section class="section">
			<div class="wrap"><div class="entry-content entry-content--narrow"><?php the_content(); ?></div></div>
		</section>
		<?php
	endif;
endwhile;

get_template_part( 'template-parts/section', 'kisah' );
get_template_part( 'template-parts/section', 'cara-kerja' );
get_template_part( 'template-parts/section', 'preset' );
get_template_part( 'template-parts/section', 'faq', array( 'group' => 'umum' ) );
get_template_part( 'template-parts/section', 'cta' );

get_footer();
