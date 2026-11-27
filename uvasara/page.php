<?php
/**
 * Halaman biasa (Privasi, Syarat, Bantuan, dll.).
 *
 * @package uvasara
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="page-hero">
		<div class="hero__glow" aria-hidden="true"></div>
		<div class="wrap wrap--narrow">
			<h1 class="page-hero__title"><?php the_title(); ?></h1>
		</div>
	</section>
	<section class="section section--tight">
		<div class="wrap wrap--narrow">
			<div class="entry-content"><?php the_content(); ?></div>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
