<?php
/**
 * Web app kamera tamu (tanpa tema, layar penuh di ponsel).
 *
 * @package uvasara-kamera
 *
 * @var bool  $invalid
 * @var array $data
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="#fffaf4">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<title><?php echo esc_html( $invalid ? __( 'Kamera Tamu', 'uvasara-kamera' ) : sprintf( /* translators: %s: invitation title */ __( 'Kamera Tamu · %s', 'uvasara-kamera' ), $data['judul'] ) ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( UVK_URL . 'assets/camera.css?ver=' . UVK_VERSION ); ?>">
</head>
<body>
<?php if ( $invalid ) : ?>
	<main class="screen screen--center">
		<?php include UVK_DIR . 'templates/gunungan.svg.php'; ?>
		<h1 class="title"><?php esc_html_e( 'QR tidak dikenali', 'uvasara-kamera' ); ?></h1>
		<p class="muted"><?php esc_html_e( 'Pindai ulang QR dari undangan, atau minta tautan baru kepada keluarga mempelai.', 'uvasara-kamera' ); ?></p>
	</main>
<?php else : ?>
	<main class="screen screen--center" data-screen="sambut">
		<?php include UVK_DIR . 'templates/gunungan.svg.php'; ?>
		<p class="eyebrow"><?php esc_html_e( 'Kamera Tamu', 'uvasara-kamera' ); ?></p>
		<h1 class="title"><?php echo esc_html( $data['bingkai'] ); ?></h1>
		<p class="muted" data-intro><?php
			if ( uvk_reveal_ts( $data['id'] ) ) {
				/* translators: %d: shots */
				printf( esc_html__( 'Abadikan momen dari tempatmu. Kamu punya %d jepretan; foto terbuka di galeri undangan setelah kamera ditutup.', 'uvasara-kamera' ), (int) $data['state']['jatah'] );
			} else {
				/* translators: %d: shots */
				printf( esc_html__( 'Abadikan momen dari tempatmu. Kamu punya %d jepretan; setiap foto langsung tampil di galeri undangan.', 'uvasara-kamera' ), (int) $data['state']['jatah'] );
			}
			?></p>

		<form class="join" data-join>
			<label for="uvk-nama"><?php esc_html_e( 'Nama kamu', 'uvasara-kamera' ); ?></label>
			<input id="uvk-nama" name="nama" type="text" maxlength="60" autocomplete="name" required placeholder="<?php esc_attr_e( 'mis. Bli Wayan', 'uvasara-kamera' ); ?>">
			<button class="btn" type="submit"><?php esc_html_e( 'Mulai memotret', 'uvasara-kamera' ); ?></button>
			<p class="consent">
				<?php esc_html_e( 'Dengan memotret, kamu setuju nama dan fotomu tersimpan dan tampil di galeri undangan, yang bisa dilihat siapa pun yang punya tautan undangan. Pemilik undangan bisa menyembunyikan atau menghapus foto; hubungi mereka bila ingin fotomu dihapus.', 'uvasara-kamera' ); ?>
				<?php if ( get_privacy_policy_url() ) : ?>
					<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'uvasara-kamera' ); ?></a>
				<?php endif; ?>
			</p>
		</form>

		<div class="ready" data-ready hidden>
			<p class="ready__hi"><?php esc_html_e( 'Rahajeng,', 'uvasara-kamera' ); ?> <b data-nama></b></p>
			<p class="count"><b data-sisa></b><span><?php esc_html_e( 'jepretan tersisa', 'uvasara-kamera' ); ?></span></p>
			<button class="btn" type="button" data-open><?php esc_html_e( 'Buka kamera', 'uvasara-kamera' ); ?></button>
			<label class="alt"><input type="file" accept="image/*" capture="environment" data-file> <?php esc_html_e( 'atau unggah dari galeri ponsel', 'uvasara-kamera' ); ?></label>
		</div>

		<div class="notice" data-wait hidden>
			<p><?php
			$uvk_open = uvk_window( $data['id'] )[0];
			/* translators: 1: date, 2: time */
			printf( esc_html__( 'Kamera dibuka %1$s pukul %2$s, dalam', 'uvasara-kamera' ), esc_html( uvk_fmt( $data['id'], $uvk_open, 'j F Y' ) ), esc_html( uvk_fmt( $data['id'], $uvk_open, 'H:i' ) ) );
			?></p>
			<p class="countdown" data-countdown>…</p>
		</div>
		<div class="notice" data-ended hidden>
			<p><?php esc_html_e( 'Waktu memotret sudah usai. Suksma sudah ikut mengabadikan!', 'uvasara-kamera' ); ?></p>
		</div>
		<div class="notice" data-off hidden>
			<p><?php esc_html_e( 'Kamera tamu tidak diaktifkan untuk undangan ini.', 'uvasara-kamera' ); ?></p>
		</div>
		<div class="notice" data-done hidden>
			<p><?php esc_html_e( 'Semua jepretanmu sudah terpakai. Suksma!', 'uvasara-kamera' ); ?></p>
		</div>
		<p class="notice notice--test" data-test hidden><?php esc_html_e( 'Mode uji: kamu pengelola undangan, jadi bisa memotret di luar tanggal yang ditentukan.', 'uvasara-kamera' ); ?></p>

		<a class="link" href="<?php echo esc_url( $data['undangan'] ); ?>#galeri-tamu"><?php esc_html_e( 'Lihat galeri di undangan →', 'uvasara-kamera' ); ?></a>
		<p class="error" data-error role="alert" hidden></p>
	</main>

	<section class="camera" data-camera hidden aria-label="<?php esc_attr_e( 'Kamera', 'uvasara-kamera' ); ?>">
		<div class="camera__top">
			<button class="round" type="button" data-close aria-label="<?php esc_attr_e( 'Tutup kamera', 'uvasara-kamera' ); ?>">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
			<span class="camera__preset" data-preset-name></span>
			<button class="round" type="button" data-flip aria-label="<?php esc_attr_e( 'Balik kamera', 'uvasara-kamera' ); ?>">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3M18 3v4h-4M6 21v-4h4"/></svg>
			</button>
		</div>
		<div class="camera__view">
			<video playsinline muted autoplay data-video></video>
			<div class="camera__frame" aria-hidden="true"></div>
			<div class="camera__flash" data-flash></div>
			<p class="toast" data-toast hidden></p>
		</div>
		<div class="camera__bottom">
			<div class="camera__presets" data-presets></div>
			<div class="camera__controls">
				<span class="camera__thumb" data-thumb></span>
				<button class="shutter" type="button" data-shutter aria-label="<?php esc_attr_e( 'Jepret', 'uvasara-kamera' ); ?>"><span></span></button>
				<span class="camera__count"><b data-sisa></b><small>/ <?php echo (int) $data['state']['jatah']; ?></small></span>
			</div>
		</div>
	</section>

	<script>window.UVK = <?php echo wp_json_encode( $data ); ?>;</script>
	<script src="<?php echo esc_url( UVK_URL . 'assets/camera.js?ver=' . UVK_VERSION ); ?>"></script>
<?php endif; ?>
</body>
</html>
