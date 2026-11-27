<?php
/**
 * Blog ("Kabar"), arsip dan hasil pencarian.
 *
 * @package uvasara
 */

get_header();

if ( is_search() ) {
	/* translators: %s: search query */
	$heading = sprintf( __( 'Hasil untuk “%s”', 'uvasara' ), get_search_query() );
} elseif ( is_archive() ) {
	$heading = wp_strip_all_tags( get_the_archive_title() );
} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
	$heading = get_the_title( get_option( 'page_for_posts' ) );
} else {
	$heading = __( 'Blog', 'uvasara' );
}
?>
<section class="page-hero">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( __( 'Blog & panduan', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php echo esc_html( $heading ); ?></h1>
		<?php the_archive_description( '<div class="page-hero__lead">', '</div>' ); ?>
	</div>
</section>

<section class="section">
	<div class="wrap">
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'post-card framed' ); ?>>
						<a class="post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'uvasara-card' ); ?>
							<?php else : ?>
								<span class="post-card__placeholder"><?php echo uvasara_gunungan(); // phpcs:ignore ?></span>
							<?php endif; ?>
						</a>
						<div class="post-card__body">
							<?php uvasara_post_meta(); ?>
							<h2 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( get_the_excerpt() ); ?></p>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<?php
			the_posts_pagination( array(
				'prev_text' => __( '← Sebelumnya', 'uvasara' ),
				'next_text' => __( 'Berikutnya →', 'uvasara' ),
			) );
			?>
		<?php else : ?>
			<div class="empty framed">
				<?php echo uvasara_corners(); // phpcs:ignore ?>
				<?php echo uvasara_gunungan( 'empty__art' ); // phpcs:ignore ?>
				<p><?php esc_html_e( 'Belum ada tulisan di sini.', 'uvasara' ); ?></p>
				<?php get_search_form(); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
