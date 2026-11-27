<?php
/**
 * Sign in, register, forgot password and reset password pages.
 *
 * Available: $udb_page, $udb_errors, $udb_notice.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_site      = get_bloginfo( 'name' );
$udb_providers = UDB_OAuth::enabled_providers();
$udb_redirect  = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( rawurldecode( wp_unslash( $_REQUEST['redirect_to'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$udb_old       = function ( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- repopulating a form after a failed submit.
	return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
};

$udb_titles = array(
	'masuk'       => array( __( 'Masuk', 'undangan-digital-bali' ), __( 'Kelola undangan digital Anda.', 'undangan-digital-bali' ) ),
	'daftar'      => array( __( 'Buat akun', 'undangan-digital-bali' ), __( 'Gratis. Buat undangan pertama Anda dalam beberapa menit.', 'undangan-digital-bali' ) ),
	'lupa-sandi'  => array( __( 'Lupa kata sandi', 'undangan-digital-bali' ), __( 'Masukkan email akun Anda. Kami akan mengirim link untuk membuat kata sandi baru.', 'undangan-digital-bali' ) ),
	'reset-sandi' => array( __( 'Kata sandi baru', 'undangan-digital-bali' ), __( 'Buat kata sandi baru untuk akun Anda.', 'undangan-digital-bali' ) ),
);
list( $udb_h1, $udb_sub ) = $udb_titles[ $udb_page ];

$udb_reset_user = 'reset-sandi' === $udb_page ? UDB_Auth::reset_user() : null;
$udb_types      = UDB_Types::all();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1F1611">
<title><?php echo esc_html( $udb_h1 . ' · ' . $udb_site ); ?></title>
<?php wp_site_icon(); ?>
<link rel="stylesheet" href="<?php echo esc_url( UDB_Portal::asset( 'portal/portal.css' ) ); ?>">
</head>
<body class="udb-portal udb-auth">
<div class="au">
	<aside class="au__art" aria-hidden="true">
		<a class="au__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo function_exists( 'uvasara_mark' ) ? uvasara_mark() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- logo situs ?><?php echo esc_html( $udb_site ); ?></a>
		<ul class="au__icons">
			<?php foreach ( $udb_types as $udb_key => $udb_t ) : ?>
				<li style="--accent:<?php echo esc_attr( UDB_Types::palettes()[ $udb_t['defaults']['design']['theme'] ?? 'emas' ]['accent'] ?? '#8F6B00' ); ?>"><?php echo UDB_Portal::type_icon_svg( $udb_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $udb_t['short'] ); ?></span></li>
			<?php endforeach; ?>
		</ul>
		<div class="au__copy">
			<p class="au__kicker"><?php esc_html_e( 'Undangan Digital', 'undangan-digital-bali' ); ?></p>
			<p class="au__headline"><?php esc_html_e( 'Satu tempat untuk setiap upacara dan acara.', 'undangan-digital-bali' ); ?></p>
			<p class="au__lead"><?php esc_html_e( 'Pernikahan, Otonan, Ngaben, Ngenteg Linggih, wisuda, reuni, hingga grand opening. Setiap jenis punya tema sendiri.', 'undangan-digital-bali' ); ?></p>
		</div>
	</aside>

	<main class="au__main">
		<div class="au__card">
			<a class="au__brand au__brand--mobile" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $udb_site ); ?></a>
			<h1><?php echo esc_html( $udb_h1 ); ?></h1>
			<p class="au__sub"><?php echo esc_html( $udb_sub ); ?></p>

			<?php if ( $udb_notice ) : ?>
				<div class="pt-notice pt-notice--<?php echo esc_attr( $udb_notice['type'] ); ?>" role="status"><?php echo esc_html( $udb_notice['message'] ); ?></div>
			<?php endif; ?>
			<?php if ( $udb_errors ) : ?>
				<div class="pt-notice pt-notice--error" role="alert">
					<?php foreach ( $udb_errors as $udb_e ) : ?>
						<div><?php echo esc_html( $udb_e ); ?></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( in_array( $udb_page, array( 'masuk', 'daftar' ), true ) && ( 'masuk' === $udb_page || UDB_Auth::registration_open() ) && $udb_providers ) : ?>
				<div class="au__social">
					<?php foreach ( $udb_providers as $udb_key => $udb_label ) : ?>
						<a class="sbtn sbtn--<?php echo esc_attr( $udb_key ); ?>" href="<?php echo esc_url( UDB_OAuth::start_url( $udb_key, $udb_redirect ) ); ?>">
							<?php
							/* translators: %s: provider name */
							echo esc_html( sprintf( __( 'Lanjutkan dengan %s', 'undangan-digital-bali' ), $udb_label ) );
							?>
						</a>
					<?php endforeach; ?>
				</div>
				<div class="au__divider"><span><?php esc_html_e( 'atau dengan email', 'undangan-digital-bali' ); ?></span></div>
			<?php endif; ?>

			<?php if ( 'masuk' === $udb_page ) : ?>
				<form method="post" class="pt-form" novalidate>
					<?php wp_nonce_field( 'udb_login', '_udbnonce' ); ?>
					<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $udb_redirect ); ?>">
					<label class="pt-field"><span><?php esc_html_e( 'Email', 'undangan-digital-bali' ); ?></span>
						<input type="text" name="login" autocomplete="username" inputmode="email" required value="<?php echo esc_attr( $udb_old( 'login' ) ); ?>"></label>
					<label class="pt-field"><span><?php esc_html_e( 'Kata sandi', 'undangan-digital-bali' ); ?> <a href="<?php echo esc_url( UDB_Portal::url( 'lupa-sandi' ) ); ?>"><?php esc_html_e( 'Lupa?', 'undangan-digital-bali' ); ?></a></span>
						<input type="password" name="password" autocomplete="current-password" required></label>
					<label class="pt-check"><input type="checkbox" name="remember" value="1" checked> <?php esc_html_e( 'Tetap masuk', 'undangan-digital-bali' ); ?></label>
					<button class="pt-btn pt-btn--primary pt-btn--block" type="submit"><?php esc_html_e( 'Masuk', 'undangan-digital-bali' ); ?></button>
				</form>
				<?php if ( UDB_Auth::registration_open() ) : ?>
					<p class="au__alt"><?php esc_html_e( 'Belum punya akun?', 'undangan-digital-bali' ); ?> <a href="<?php echo esc_url( UDB_Portal::url( 'daftar', $udb_redirect ? array( 'redirect_to' => rawurlencode( $udb_redirect ) ) : array() ) ); ?>"><?php esc_html_e( 'Daftar gratis', 'undangan-digital-bali' ); ?></a></p>
				<?php endif; ?>

			<?php elseif ( 'daftar' === $udb_page ) : ?>
				<?php if ( ! UDB_Auth::registration_open() ) : ?>
					<div class="pt-notice pt-notice--info"><?php esc_html_e( 'Pendaftaran akun baru sedang ditutup. Hubungi admin untuk dibuatkan akun.', 'undangan-digital-bali' ); ?></div>
				<?php else : ?>
					<form method="post" class="pt-form" novalidate>
						<?php wp_nonce_field( 'udb_register', '_udbnonce' ); ?>
						<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $udb_redirect ); ?>">
						<div class="pt-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
						<label class="pt-field"><span><?php esc_html_e( 'Nama lengkap', 'undangan-digital-bali' ); ?></span>
							<input type="text" name="name" autocomplete="name" required value="<?php echo esc_attr( $udb_old( 'name' ) ); ?>"></label>
						<label class="pt-field"><span><?php esc_html_e( 'Email', 'undangan-digital-bali' ); ?></span>
							<input type="email" name="email" autocomplete="email" required value="<?php echo esc_attr( $udb_old( 'email' ) ); ?>"></label>
						<div class="pt-row">
							<label class="pt-field"><span><?php esc_html_e( 'Kata sandi', 'undangan-digital-bali' ); ?></span>
								<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
							<label class="pt-field"><span><?php esc_html_e( 'Ulangi kata sandi', 'undangan-digital-bali' ); ?></span>
								<input type="password" name="password2" autocomplete="new-password" minlength="8" required></label>
						</div>
						<p class="pt-hint"><?php esc_html_e( 'Minimal 8 karakter.', 'undangan-digital-bali' ); ?></p>
						<?php $udb_ref = '' !== $udb_old( 'ref' ) ? $udb_old( 'ref' ) : ( class_exists( 'UDB_Mitra' ) ? UDB_Mitra::cookie_code() : '' ); ?>
						<label class="pt-field"><span><?php esc_html_e( 'Kode reseller (opsional)', 'undangan-digital-bali' ); ?></span>
							<input type="text" name="ref" maxlength="16" autocomplete="off" value="<?php echo esc_attr( $udb_ref ); ?>"></label>
						<?php $udb_priv = get_privacy_policy_url(); ?>
						<div class="pt-pdp">
							<input type="hidden" name="pdp_context" value="daftar-akun">
							<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( UDB_Bayar::PDP_VERSION ); ?>">
							<p class="pt-pdp__lead"><?php echo esc_html( sprintf( __( 'Nama dan email dipakai %s untuk membuat akun, mengirim info pesanan, dan memulihkan kata sandi.', 'undangan-digital-bali' ), $udb_site ) ); ?>
								<?php if ( $udb_priv ) : ?><a href="<?php echo esc_url( $udb_priv ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'undangan-digital-bali' ); ?></a><?php endif; ?></p>
							<details class="pt-pdp__details">
								<summary><?php esc_html_e( 'Rincian pemrosesan data pribadi', 'undangan-digital-bali' ); ?></summary>
								<ul>
									<li><?php esc_html_e( 'Dasar pemrosesan: perjanjian layanan akun (UU 27/2022 Pasal 20 ayat 2 huruf b).', 'undangan-digital-bali' ); ?></li>
									<li><?php esc_html_e( 'Tujuan: akun, undangan, pesanan, dan email layanan (bukan promosi).', 'undangan-digital-bali' ); ?></li>
									<li><?php esc_html_e( 'Data: nama, email, kata sandi (tersimpan terenkripsi), kode referal bila diisi.', 'undangan-digital-bali' ); ?></li>
									<li><?php esc_html_e( 'Penyimpanan: selama akun aktif; hapus akun kapan saja lewat kontak di Kebijakan Privasi.', 'undangan-digital-bali' ); ?></li>
									<li><?php esc_html_e( 'Penerima: admin pengelola situs; mitra perujuk hanya melihat nama Anda dalam bentuk tersamar dan nilai pesanan.', 'undangan-digital-bali' ); ?></li>
									<li><?php esc_html_e( 'Hak Anda: akses, perbaikan, penghapusan, dan pembatasan pemrosesan; ditanggapi dalam 3 × 24 jam.', 'undangan-digital-bali' ); ?></li>
								</ul>
							</details>
						</div>
						<button class="pt-btn pt-btn--primary pt-btn--block" type="submit"><?php esc_html_e( 'Buat akun', 'undangan-digital-bali' ); ?></button>
						<p class="pt-hint"><?php esc_html_e( 'Dengan menekan "Buat akun", Anda meminta kami membuat akun dengan data di atas.', 'undangan-digital-bali' ); ?></p>
					</form>
				<?php endif; ?>
				<p class="au__alt"><?php esc_html_e( 'Sudah punya akun?', 'undangan-digital-bali' ); ?> <a href="<?php echo esc_url( UDB_Portal::url( 'masuk', $udb_redirect ? array( 'redirect_to' => rawurlencode( $udb_redirect ) ) : array() ) ); ?>"><?php esc_html_e( 'Masuk', 'undangan-digital-bali' ); ?></a></p>

			<?php elseif ( 'lupa-sandi' === $udb_page ) : ?>
				<form method="post" class="pt-form" novalidate>
					<?php wp_nonce_field( 'udb_forgot', '_udbnonce' ); ?>
					<label class="pt-field"><span><?php esc_html_e( 'Email', 'undangan-digital-bali' ); ?></span>
						<input type="email" name="email" autocomplete="email" required value="<?php echo esc_attr( $udb_old( 'email' ) ); ?>"></label>
					<button class="pt-btn pt-btn--primary pt-btn--block" type="submit"><?php esc_html_e( 'Kirim link atur ulang', 'undangan-digital-bali' ); ?></button>
				</form>
				<p class="au__alt"><a href="<?php echo esc_url( UDB_Portal::url( 'masuk' ) ); ?>">← <?php esc_html_e( 'Kembali ke halaman masuk', 'undangan-digital-bali' ); ?></a></p>

			<?php elseif ( 'reset-sandi' === $udb_page ) : ?>
				<?php if ( is_wp_error( $udb_reset_user ) ) : ?>
					<div class="pt-notice pt-notice--error"><?php esc_html_e( 'Link atur ulang tidak valid atau sudah kedaluwarsa.', 'undangan-digital-bali' ); ?></div>
					<a class="pt-btn pt-btn--primary pt-btn--block" href="<?php echo esc_url( UDB_Portal::url( 'lupa-sandi' ) ); ?>"><?php esc_html_e( 'Minta link baru', 'undangan-digital-bali' ); ?></a>
				<?php else : ?>
					<form method="post" class="pt-form" novalidate>
						<?php wp_nonce_field( 'udb_reset', '_udbnonce' ); ?>
						<input type="hidden" name="key" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['key'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>">
						<input type="hidden" name="login" value="<?php echo esc_attr( $udb_reset_user->user_login ); ?>">
						<p class="pt-hint"><?php echo esc_html( sprintf( __( 'Akun: %s', 'undangan-digital-bali' ), $udb_reset_user->user_email ) ); ?></p>
						<label class="pt-field"><span><?php esc_html_e( 'Kata sandi baru', 'undangan-digital-bali' ); ?></span>
							<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
						<label class="pt-field"><span><?php esc_html_e( 'Ulangi kata sandi baru', 'undangan-digital-bali' ); ?></span>
							<input type="password" name="password2" autocomplete="new-password" minlength="8" required></label>
						<button class="pt-btn pt-btn--primary pt-btn--block" type="submit"><?php esc_html_e( 'Simpan kata sandi', 'undangan-digital-bali' ); ?></button>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<p class="au__foot"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">← <?php echo esc_html( $udb_site ); ?></a></p>
	</main>
</div>
</body>
</html>
