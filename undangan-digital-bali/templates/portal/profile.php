<?php
/**
 * Profile: name, email, password and connected sign-in methods.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_errors    = isset( $udb_vars['errors'] ) ? $udb_vars['errors'] : array();
$udb_has_pw    = (bool) get_user_meta( $udb_user->ID, UDB_Auth::HAS_PASSWORD, true );
$udb_linked    = UDB_OAuth::linked( $udb_user->ID );
$udb_providers = UDB_OAuth::enabled_providers();
?>
<section class="pt-hero">
	<div>
		<p class="pt-kicker"><?php esc_html_e( 'Akun', 'undangan-digital-bali' ); ?></p>
		<h1 class="pt-h1"><?php esc_html_e( 'Profil', 'undangan-digital-bali' ); ?></h1>
	</div>
</section>

<div class="pt-grid2">
	<form method="post" class="pt-panel pt-form" novalidate>
		<h2><?php esc_html_e( 'Data akun', 'undangan-digital-bali' ); ?></h2>
		<?php if ( $udb_errors ) : ?>
			<div class="pt-notice pt-notice--error" role="alert"><?php foreach ( $udb_errors as $udb_e ) { echo '<div>' . esc_html( $udb_e ) . '</div>'; } ?></div>
		<?php endif; ?>
		<?php wp_nonce_field( 'udb_profile', '_udbnonce' ); ?>
		<label class="pt-field"><span><?php esc_html_e( 'Nama lengkap', 'undangan-digital-bali' ); ?></span>
			<input type="text" name="name" required value="<?php echo esc_attr( $udb_user->display_name ); ?>"></label>
		<label class="pt-field"><span><?php esc_html_e( 'Email', 'undangan-digital-bali' ); ?></span>
			<input type="email" name="email" required value="<?php echo esc_attr( $udb_user->user_email ); ?>"></label>
		<h3><?php echo $udb_has_pw ? esc_html__( 'Ganti kata sandi', 'undangan-digital-bali' ) : esc_html__( 'Buat kata sandi', 'undangan-digital-bali' ); ?></h3>
		<?php if ( ! $udb_has_pw ) : ?>
			<p class="pt-hint"><?php esc_html_e( 'Anda masuk lewat akun sosial. Buat kata sandi agar juga bisa masuk dengan email.', 'undangan-digital-bali' ); ?></p>
		<?php endif; ?>
		<div class="pt-row">
			<label class="pt-field"><span><?php esc_html_e( 'Kata sandi baru', 'undangan-digital-bali' ); ?></span>
				<input type="password" name="password" autocomplete="new-password" minlength="8"></label>
			<label class="pt-field"><span><?php esc_html_e( 'Ulangi', 'undangan-digital-bali' ); ?></span>
				<input type="password" name="password2" autocomplete="new-password" minlength="8"></label>
		</div>
		<?php if ( $udb_has_pw ) : ?>
			<label class="pt-field"><span><?php esc_html_e( 'Kata sandi saat ini (wajib bila mengganti email atau kata sandi)', 'undangan-digital-bali' ); ?></span>
				<input type="password" name="current_password" autocomplete="current-password"></label>
		<?php endif; ?>
		<button class="pt-btn pt-btn--primary" type="submit"><?php esc_html_e( 'Simpan profil', 'undangan-digital-bali' ); ?></button>
	</form>

	<div class="pt-panel">
		<h2><?php esc_html_e( 'Metode masuk', 'undangan-digital-bali' ); ?></h2>
		<ul class="pt-methods">
			<li><span><?php esc_html_e( 'Email & kata sandi', 'undangan-digital-bali' ); ?></span>
				<span class="pt-status <?php echo $udb_has_pw ? 'pt-status--publish' : 'pt-status--draft'; ?>"><?php echo $udb_has_pw ? esc_html__( 'Aktif', 'undangan-digital-bali' ) : esc_html__( 'Belum diatur', 'undangan-digital-bali' ); ?></span></li>
			<?php foreach ( UDB_OAuth::providers() as $udb_key => $udb_label ) : ?>
				<?php
				if ( ! isset( $udb_providers[ $udb_key ] ) && ! isset( $udb_linked[ $udb_key ] ) ) {
					continue;
				}
				?>
				<li><span><?php echo esc_html( $udb_label ); ?></span>
					<?php if ( isset( $udb_linked[ $udb_key ] ) ) : ?>
						<span class="pt-status pt-status--publish"><?php esc_html_e( 'Terhubung', 'undangan-digital-bali' ); ?></span>
					<?php else : ?>
						<a class="pt-btn pt-btn--sm pt-btn--ghost" href="<?php echo esc_url( UDB_OAuth::start_url( $udb_key ) ); ?>"><?php esc_html_e( 'Hubungkan', 'undangan-digital-bali' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
