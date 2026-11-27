<?php
/**
 * Template Name: Album Saya
 *
 * @package uvasara
 */

if ( ! is_user_logged_in() ) {
	auth_redirect();
}

get_header();

$albums = get_posts( array(
	'post_type'      => 'uvasara_album',
	'author'         => get_current_user_id(),
	'posts_per_page' => -1,
	'post_status'    => 'publish',
) );
?>
<section class="page-hero">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap page-hero__row">
		<div>
			<?php /* translators: %s: display name */ echo uvasara_label( sprintf( __( 'Rahajeng rauh, %s', 'uvasara' ), wp_get_current_user()->display_name ) ); // phpcs:ignore ?>
			<h1 class="page-hero__title"><?php esc_html_e( 'Album', 'uvasara' ); ?> <em><?php esc_html_e( 'milikmu.', 'uvasara' ); ?></em></h1>
		</div>
		<a class="btn btn--gold" href="<?php echo esc_url( uvasara_cta_url() ); ?>"><?php esc_html_e( '+ Album baru', 'uvasara' ); ?></a>
	</div>
</section>

<section class="section">
	<div class="wrap">
		<?php if ( ! $albums ) : ?>
			<div class="empty framed">
				<?php echo uvasara_corners(); // phpcs:ignore ?>
				<?php echo uvasara_gunungan( 'empty__art' ); // phpcs:ignore ?>
				<p><?php esc_html_e( 'Belum ada album. Kelir masih kosong — saatnya memulai lakon pertamamu.', 'uvasara' ); ?></p>
				<a class="btn btn--gold" href="<?php echo esc_url( uvasara_cta_url() ); ?>"><?php esc_html_e( 'Buat album gratis', 'uvasara' ); ?></a>
			</div>
		<?php else : ?>
			<div class="album-list">
				<?php foreach ( $albums as $album ) : ?>
					<?php
					$s      = uvasara_album_settings( $album->ID );
					$photos = count( uvasara_album_photo_ids( $album->ID ) );
					$guests = uvasara_album_guest_count( $album->ID );
					?>
					<article class="album-item framed">
						<a class="album-item__cover" href="<?php echo esc_url( get_permalink( $album ) ); ?>" <?php echo has_post_thumbnail( $album ) ? 'style="background-image:url(' . esc_url( get_the_post_thumbnail_url( $album, 'uvasara-card' ) ) . ')"' : ''; ?>>
							<span class="tag"><?php echo esc_html( uvasara_presets()[ $s['preset'] ]['name'] ?? '' ); ?></span>
						</a>
						<div class="album-item__body">
							<h2><a href="<?php echo esc_url( get_permalink( $album ) ); ?>"><?php echo esc_html( get_the_title( $album ) ); ?></a></h2>
							<p class="muted small"><?php echo esc_html( $s['event_start'] ? date_i18n( 'j F Y, H:i', strtotime( $s['event_start'] ) ) : '' ); ?></p>
							<p class="album-item__stats">
								<span><?php echo uvasara_icon( 'image' ); // phpcs:ignore ?><?php echo (int) $photos; ?></span>
								<span><?php echo uvasara_icon( 'users' ); // phpcs:ignore ?><?php echo (int) $guests; ?> / <?php echo $s['max_guests'] ? (int) $s['max_guests'] : '∞'; ?></span>
								<span><?php echo uvasara_icon( uvasara_album_is_revealed( $album->ID ) ? 'check' : 'lock' ); // phpcs:ignore ?><?php echo uvasara_album_is_revealed( $album->ID ) ? esc_html__( 'Tersingkap', 'uvasara' ) : esc_html__( 'Terkunci', 'uvasara' ); ?></span>
							</p>
							<div class="album-item__actions">
								<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( add_query_arg( 'ubah', $album->ID, uvasara_cta_url() ) ); ?>"><?php esc_html_e( 'Atur', 'uvasara' ); ?></a>
								<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( get_permalink( $album ) ); ?>#bagikan"><?php esc_html_e( 'QR & tautan', 'uvasara' ); ?></a>
								<?php if ( $photos ) : ?>
									<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( uvasara_zip_url( $album->ID ) ); ?>"><?php esc_html_e( 'Unduh .zip', 'uvasara' ); ?></a>
								<?php endif; ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
