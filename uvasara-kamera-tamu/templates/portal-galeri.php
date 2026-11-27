<?php
/**
 * Portal Undangan Digital Bali: /akun/galeri/ dan /akun/galeri/{id}/.
 * Dirender di dalam layout portal (UDB_Portal::render_page).
 *
 * @package uvasara-kamera
 *
 * @var array $udb_vars
 */

defined( 'ABSPATH' ) || exit;

$uvk_post = ! empty( $udb_vars['post'] ) ? $udb_vars['post'] : null;
?>
<section class="pt-hero">
	<div>
		<p class="pt-kicker"><?php esc_html_e( 'Kamera Tamu', 'uvasara-kamera' ); ?></p>
		<h1 class="pt-h1"><?php echo $uvk_post ? esc_html( get_the_title( $uvk_post ) ) : esc_html__( 'Galeri Foto', 'uvasara-kamera' ); ?></h1>
		<p class="pt-lead">
			<?php
			echo $uvk_post
				? esc_html__( 'Kelola foto dari tamu: tampilkan, sembunyikan, hapus, atau unduh semuanya.', 'uvasara-kamera' )
				: esc_html__( 'Foto yang diambil tamu lewat Kamera Tamu di setiap undangan.', 'uvasara-kamera' );
			?>
		</p>
	</div>
	<?php if ( $uvk_post ) : ?>
		<div class="uvk-portal-actions">
			<a class="pt-btn pt-btn--ghost" href="<?php echo esc_url( uvk_portal_gallery_url() ); ?>">← <?php esc_html_e( 'Semua galeri', 'uvasara-kamera' ); ?></a>
			<a class="pt-btn pt-btn--ghost" href="<?php echo esc_url( UDB_Portal::url( 'edit/' . $uvk_post->ID ) ); ?>"><?php esc_html_e( 'Atur tanggal kamera', 'uvasara-kamera' ); ?></a>
		</div>
	<?php endif; ?>
</section>
<?php
echo $uvk_post ? uvk_manager_html( $uvk_post->ID, 'portal' ) : uvk_gallery_index_html( 'portal' ); // phpcs:ignore WordPress.Security.EscapeOutput
echo uvk_manager_assets(); // phpcs:ignore WordPress.Security.EscapeOutput
