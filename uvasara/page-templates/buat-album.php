<?php
/**
 * Template Name: Buat Album
 *
 * Formulir buat/ubah album untuk pengguna yang sudah masuk. Tambahkan ?ubah=ID untuk mengubah.
 *
 * @package uvasara
 */

get_header();

$edit_id = isset( $_GET['ubah'] ) ? absint( $_GET['ubah'] ) : 0; // phpcs:ignore
if ( $edit_id && ( 'uvasara_album' !== get_post_type( $edit_id ) || ! uvasara_album_is_owner( $edit_id ) ) ) {
	$edit_id = 0;
}
?>
<section class="page-hero">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( $edit_id ? __( 'Atur album', 'uvasara' ) : __( 'Album baru', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title">
			<?php if ( $edit_id ) : ?>
				<?php echo esc_html( get_the_title( $edit_id ) ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Mulai menyurat', 'uvasara' ); ?> <em><?php esc_html_e( 'lontar acaramu.', 'uvasara' ); ?></em>
			<?php endif; ?>
		</h1>
	</div>
</section>

<section class="section section--form">
	<div class="wrap wrap--narrow">
		<?php if ( ! is_user_logged_in() ) : ?>
			<div class="panel framed">
				<?php echo uvasara_corners(); // phpcs:ignore ?>
				<h2 class="panel__title"><?php esc_html_e( 'Masuk dulu, ya.', 'uvasara' ); ?></h2>
				<p class="muted"><?php esc_html_e( 'Penyelenggara perlu akun agar bisa mengatur album dan mengunduh gambar. Tamu tidak perlu mendaftar.', 'uvasara' ); ?></p>
				<?php
				wp_login_form( array(
					'redirect'       => get_permalink(),
					'label_username' => __( 'Email atau nama pengguna', 'uvasara' ),
					'label_password' => __( 'Kata sandi', 'uvasara' ),
					'label_remember' => __( 'Ingat saya', 'uvasara' ),
					'label_log_in'   => __( 'Masuk', 'uvasara' ),
				) );
				?>
				<?php if ( get_option( 'users_can_register' ) ) : ?>
					<p class="center"><?php esc_html_e( 'Belum punya akun?', 'uvasara' ); ?> <a href="<?php echo esc_url( wp_registration_url() ); ?>"><?php esc_html_e( 'Daftar gratis', 'uvasara' ); ?></a></p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<form class="panel framed album-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php echo uvasara_corners(); // phpcs:ignore ?>
				<input type="hidden" name="action" value="uvasara_save_album">
				<input type="hidden" name="uvs_id" value="<?php echo esc_attr( $edit_id ); ?>">
				<?php wp_nonce_field( 'uvasara_save_album', '_uvs_nonce' ); ?>

				<label class="field-lg"><span><?php esc_html_e( 'Nama album', 'uvasara' ); ?></span>
					<input type="text" name="uvs_title" required maxlength="80" value="<?php echo esc_attr( $edit_id ? get_the_title( $edit_id ) : '' ); ?>" placeholder="<?php esc_attr_e( 'mis. Pawiwahan Gede & Ayu', 'uvasara' ); ?>"></label>

				<label><span><?php esc_html_e( 'Foto sampul (opsional)', 'uvasara' ); ?></span>
					<input type="file" name="uvs_cover" accept="image/jpeg,image/png,image/webp"></label>

				<?php uvasara_album_fields( $edit_id, current_user_can( 'manage_options' ) ); ?>

				<button class="btn btn--gold btn--lg btn--block" type="submit"><?php echo $edit_id ? esc_html__( 'Simpan perubahan', 'uvasara' ) : esc_html__( 'Buat album', 'uvasara' ); ?></button>
				<?php if ( ! $edit_id ) : ?>
					<p class="muted small center"><?php printf( esc_html__( 'Album gratis menampung 5 tamu. Butuh lebih? %s', 'uvasara' ), '<a href="' . esc_url( uvasara_template_url( 'page-templates/harga.php' ) ) . '">' . esc_html__( 'Lihat harga', 'uvasara' ) . '</a>' ); // phpcs:ignore ?></p>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
