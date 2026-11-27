<?php
/**
 * Komentar tulisan.
 *
 * @package uvasara
 */

if ( post_password_required() ) {
	return;
}
?>
<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments__title">
			<?php
			/* translators: %s: number of comments */
			printf( esc_html( _n( '%s tanggapan', '%s tanggapan', get_comments_number(), 'uvasara' ) ), esc_html( number_format_i18n( get_comments_number() ) ) );
			?>
		</h2>
		<ol class="comment-list">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 40 ) ); ?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php
	comment_form( array(
		'title_reply'  => __( 'Tinggalkan tanggapan', 'uvasara' ),
		'label_submit' => __( 'Kirim', 'uvasara' ),
		'class_submit' => 'btn btn--gold',
	) );
	?>
</section>
