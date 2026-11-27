<?php
/**
 * Buku tamu digital: doa restu para tamu.
 *
 * @package uvasara
 */

$id       = (int) $args['id'];
$guest    = $args['guest'];
$is_owner = $args['is_owner'];
$wishes   = uvasara_album_wishes( $id );
?>
<section class="wishes" id="doa-restu">
	<div class="wishes__head">
		<?php echo uvasara_label( __( 'Buku tamu', 'uvasara' ) ); // phpcs:ignore ?>
		<h2 class="section__title section__title--sm"><?php esc_html_e( 'Doa', 'uvasara' ); ?> <em><?php esc_html_e( 'restu.', 'uvasara' ); ?></em></h2>
	</div>

	<?php if ( $guest || $is_owner ) : ?>
		<form method="post" class="wishes__form">
			<input type="hidden" name="uvs_action" value="ucapan">
			<?php wp_nonce_field( 'uvasara_album_' . $id, '_uvs_nonce' ); ?>
			<label class="screen-reader-text" for="uvs-message"><?php esc_html_e( 'Ucapan', 'uvasara' ); ?></label>
			<textarea id="uvs-message" name="uvs_message" rows="3" maxlength="500" required placeholder="<?php esc_attr_e( 'Tuliskan doa dan ucapanmu…', 'uvasara' ); ?>"></textarea>
			<button class="btn btn--gold" type="submit"><?php esc_html_e( 'Kirim ucapan', 'uvasara' ); ?></button>
		</form>
	<?php else : ?>
		<p class="muted small"><?php esc_html_e( 'Gabung ke album untuk menuliskan doa restu.', 'uvasara' ); ?></p>
	<?php endif; ?>

	<?php if ( $wishes ) : ?>
		<ul class="wishes__list">
			<?php foreach ( $wishes as $w ) : ?>
				<li class="wish">
					<p>“<?php echo esc_html( $w->comment_content ); ?>”</p>
					<span class="wish__by"><?php echo esc_html( $w->comment_author ); ?> · <?php echo esc_html( human_time_diff( strtotime( $w->comment_date_gmt . ' UTC' ) ) ); ?> <?php esc_html_e( 'lalu', 'uvasara' ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
