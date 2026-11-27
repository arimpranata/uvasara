<?php
/**
 * Dashboard: the user's invitations.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_q = new WP_Query(
	array(
		'post_type'      => UDB_POST_TYPE,
		'author'         => get_current_user_id(),
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => 100,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	)
);
$udb_first_name = $udb_user->first_name ? $udb_user->first_name : $udb_user->display_name;
?>
<section class="pt-hero">
	<div>
		<p class="pt-kicker"><?php esc_html_e( 'Dashboard', 'undangan-digital-bali' ); ?></p>
		<h1 class="pt-h1">
			<?php
			/* translators: %s: first name */
			echo esc_html( sprintf( __( 'Halo, %s', 'undangan-digital-bali' ), $udb_first_name ) );
			?>
		</h1>
		<p class="pt-lead"><?php esc_html_e( 'Kelola undangan, lihat pratinjau, dan bagikan link ke tamu.', 'undangan-digital-bali' ); ?></p>
	</div>
	<a class="pt-btn pt-btn--primary" href="<?php echo esc_url( UDB_Portal::url( 'baru' ) ); ?>">+ <?php esc_html_e( 'Buat Undangan', 'undangan-digital-bali' ); ?></a>
</section>

<?php if ( ! $udb_q->have_posts() ) : ?>
	<section class="pt-empty">
		<h2><?php esc_html_e( 'Belum ada undangan', 'undangan-digital-bali' ); ?></h2>
		<p><?php esc_html_e( 'Undangan yang Anda buat akan muncul di sini.', 'undangan-digital-bali' ); ?></p>
		<a class="pt-btn pt-btn--primary pt-btn--lg" href="<?php echo esc_url( UDB_Portal::url( 'baru' ) ); ?>">+ <?php esc_html_e( 'Buat Undangan', 'undangan-digital-bali' ); ?></a>
	</section>
<?php else : ?>
	<section class="pt-cards">
		<?php
		while ( $udb_q->have_posts() ) :
			$udb_q->the_post();
			$udb_id      = get_the_ID();
			$udb_type    = UDB_Types::of( $udb_id );
			$udb_tdef    = UDB_Types::get( $udb_type );
			$udb_data    = UDB_Schema::get( $udb_id );
			$udb_status  = get_post_status( $udb_id );
			$udb_link    = get_permalink( $udb_id );
			$udb_all_pal = UDB_Types::palettes();
			$udb_palette = $udb_all_pal[ $udb_data['design']['theme'] ] ?? $udb_all_pal['emas'];
			$udb_date    = UDB_Types::date_id( $udb_data['event']['date'] );
			$udb_guests  = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $udb_id, UDB_Form::GUESTS_KEY, true ) ) ) );
			?>
			<article class="pt-card">
				<a class="pt-card__art" href="<?php echo esc_url( UDB_Portal::url( 'edit/' . $udb_id ) ); ?>" style="--ink:<?php echo esc_attr( $udb_palette['ink'] ); ?>;--accent:<?php echo esc_attr( $udb_palette['accent'] ); ?>">
					<?php echo UDB_Portal::type_icon_svg( $udb_type, $udb_data['design']['theme'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="pt-card__names"><?php echo esc_html( $udb_data['cover']['heroNames'] ); ?></span>
				</a>
				<div class="pt-card__body">
					<div class="pt-card__meta">
						<span class="pt-badge"><?php echo esc_html( $udb_tdef['short'] ); ?></span>
						<span class="pt-status pt-status--<?php echo esc_attr( $udb_status ); ?>"><?php echo esc_html( UDB_Portal::status_label( $udb_status ) ); ?></span>
						<span class="pt-badge pt-badge--paket"><?php echo esc_html( UDB_Paket::get( $udb_id )['nama'] ); ?></span>
					</div>
					<h2 class="pt-card__title"><a href="<?php echo esc_url( UDB_Portal::url( 'edit/' . $udb_id ) ); ?>"><?php echo esc_html( get_the_title() ); ?></a></h2>
					<p class="pt-card__info">
						<?php echo esc_html( $udb_date ); ?>
						<?php if ( $udb_guests ) : ?>
							· <?php echo esc_html( sprintf( _n( '%d tamu', '%d tamu', count( $udb_guests ), 'undangan-digital-bali' ), count( $udb_guests ) ) ); ?>
						<?php endif; ?>
					</p>
					<div class="pt-card__actions">
						<a class="pt-btn pt-btn--sm" href="<?php echo esc_url( UDB_Portal::url( 'edit/' . $udb_id ) ); ?>"><?php esc_html_e( 'Edit', 'undangan-digital-bali' ); ?></a>
						<a class="pt-btn pt-btn--sm pt-btn--ghost" target="_blank" href="<?php echo esc_url( UDB_Portal::url( 'pratinjau/' . $udb_id ) ); ?>"><?php esc_html_e( 'Pratinjau', 'undangan-digital-bali' ); ?></a>
						<?php if ( 'publish' === $udb_status ) : ?>
							<button type="button" class="pt-btn pt-btn--sm pt-btn--ghost" data-copy="<?php echo esc_attr( $udb_link ); ?>"><?php esc_html_e( 'Salin link', 'undangan-digital-bali' ); ?></button>
							<a class="pt-btn pt-btn--sm pt-btn--ghost" target="_blank" href="<?php echo esc_url( $udb_link ); ?>"><?php esc_html_e( 'Buka', 'undangan-digital-bali' ); ?> ↗</a>
						<?php endif; ?>
						<?php do_action( 'udb_portal_card_actions', $udb_id ); ?>
						<form method="post" action="<?php echo esc_url( UDB_Portal::url( 'hapus/' . $udb_id ) ); ?>" class="pt-card__delete" data-confirm="<?php echo esc_attr( sprintf( __( 'Hapus undangan "%s"?', 'undangan-digital-bali' ), get_the_title() ) ); ?>">
							<?php wp_nonce_field( 'udb_delete_' . $udb_id, '_udbnonce' ); ?>
							<button type="submit" class="pt-link pt-link--danger"><?php esc_html_e( 'Hapus', 'undangan-digital-bali' ); ?></button>
						</form>
					</div>
				</div>
			</article>
			<?php
		endwhile;
		wp_reset_postdata();
		?>
	</section>
<?php endif; ?>
