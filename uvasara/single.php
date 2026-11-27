<?php
/**
 * Tulisan tunggal.
 *
 * @package uvasara
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'article' ); ?>>
		<header class="page-hero page-hero--article">
			<div class="hero__glow" aria-hidden="true"></div>
			<div class="wrap wrap--narrow">
				<?php uvasara_post_meta(); ?>
				<h1 class="page-hero__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="page-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="wrap article__cover"><?php the_post_thumbnail( 'large' ); ?></div>
		<?php endif; ?>

		<div class="wrap wrap--narrow">
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
			<?php echo uvasara_ornament( 'article__ornament' ); // phpcs:ignore ?>
			<?php the_post_navigation( array(
				'prev_text' => '<small>' . esc_html__( 'Sebelumnya', 'uvasara' ) . '</small>%title',
				'next_text' => '<small>' . esc_html__( 'Berikutnya', 'uvasara' ) . '</small>%title',
			) ); ?>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</article>
	<?php
endwhile;

get_template_part( 'template-parts/section', 'cta' );
get_footer();
