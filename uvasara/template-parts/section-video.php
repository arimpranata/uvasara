<?php
/**
 * Video penjelasan + statistik.
 *
 * @package uvasara
 */

$video = uvasara_opt( 'video_url' );
$embed = '';
if ( $video && preg_match( '~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $video, $m ) ) {
	$embed = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
}
$stats = array_filter( array( 1, 2, 3 ), function ( $i ) {
	return '' !== (string) uvasara_opt( "stat_{$i}_num" );
} );
if ( ! $embed && ! $stats ) {
	return;
}
?>
<section class="section section--video" id="tonton">
	<div class="wrap">
		<div class="section__head reveal">
			<?php echo uvasara_label( __( 'Tonton', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php echo esc_html( uvasara_opt( 'video_title' ) ); ?></h2>
			<p class="section__lead"><?php echo esc_html( uvasara_opt( 'video_text' ) ); ?></p>
		</div>

		<?php if ( $embed ) : ?>
		<div class="video-card framed reveal">
			<?php echo uvasara_corners(); // phpcs:ignore ?>
			<div class="video-card__stage" style="background-image:url(<?php echo esc_url( uvasara_img( 'pasangan-3' ) ); ?>)">
				<button class="play" type="button" data-video="<?php echo esc_url( $embed ); ?>" aria-label="<?php esc_attr_e( 'Putar video', 'uvasara' ); ?>"><?php echo uvasara_icon( 'play' ); // phpcs:ignore ?></button>
				<p class="video-card__caption"><?php esc_html_e( 'Kenangan dari setiap sudut, bukan hanya dari juru foto.', 'uvasara' ); ?></p>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $stats ) : ?>
		<dl class="stats reveal">
			<?php foreach ( $stats as $i ) : ?>
				<div class="stats__item">
					<dt><?php echo esc_html( uvasara_opt( "stat_{$i}_label" ) ); ?></dt>
					<dd data-count="<?php echo esc_attr( uvasara_opt( "stat_{$i}_num" ) ); ?>"><?php echo esc_html( uvasara_opt( "stat_{$i}_num" ) ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
		<?php endif; ?>
	</div>
</section>
