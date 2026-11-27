<?php
/**
 * Standalone invitation page (the theme is not loaded so the design stays intact).
 * Copy to yourtheme/undangan-digital-bali/invitation.php to override.
 *
 * Available: $udb_payload (array), $udb_args (url, locked, post, options, noindex).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_guest  = UDB_Frontend::guest_name();
$udb_title  = $udb_payload['meta']['title'];
$udb_desc   = $udb_guest
	/* translators: 1: guest name, 2: description */
	? sprintf( __( 'Kepada Yth. %1$s — %2$s', 'undangan-digital-bali' ), $udb_guest, $udb_payload['meta']['description'] )
	: $udb_payload['meta']['description'];
$udb_locked = ! empty( $udb_args['locked'] );
$udb_image  = UDB_Schema::share_image( $udb_payload );
$udb_ink    = UDB_Types::palettes();
$udb_ink    = isset( $udb_ink[ $udb_payload['design']['theme'] ] ) ? $udb_ink[ $udb_payload['design']['theme'] ]['ink'] : '#1F1611';
?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-udb-type="<?php echo esc_attr( $udb_payload['type'] ?? '' ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
<meta name="theme-color" content="<?php echo esc_attr( $udb_ink ); ?>">
<title><?php echo esc_html( $udb_title ); ?></title>
<meta name="description" content="<?php echo esc_attr( $udb_desc ); ?>">
<?php if ( ! empty( $udb_args['noindex'] ) ) : ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<link rel="canonical" href="<?php echo esc_url( $udb_args['url'] ); ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo esc_attr( $udb_title ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $udb_desc ); ?>">
<meta property="og:url" content="<?php echo esc_url( $udb_args['url'] ); ?>">
<meta property="og:image" content="<?php echo esc_url( $udb_image ); ?>">
<meta name="twitter:card" content="summary_large_image">
<?php wp_site_icon(); ?>
<?php if ( ! $udb_locked ) : ?>
	<?php if ( $udb_payload['media']['heroImage'] ) : ?>
<link rel="preload" href="<?php echo esc_url( $udb_payload['media']['heroImage'] ); ?>" as="image">
	<?php endif; ?>
<link rel="preload" href="<?php echo esc_url( UDB_URL . 'assets/fonts/plus-jakarta-sans-latin-500-normal.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<?php endif; ?>
<link rel="stylesheet" href="<?php echo esc_url( UDB_Frontend::asset( 'app/app.css' ) ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( UDB_Frontend::asset( 'app/gaya.css' ) ); ?>">
<?php $udb_theme_css = UDB_Types::theme_css( $udb_payload['type'] ?? '' ); ?>
<?php if ( $udb_theme_css ) : ?>
<style id="udb-type-theme"><?php echo $udb_theme_css; // phpcs:ignore WordPress.Security.EscapeOutput -- dibangun dari data internal. ?></style>
<?php endif; ?>
<?php do_action( 'udb_invitation_head', $udb_payload, $udb_args ); ?>
<?php if ( ! $udb_locked ) : ?>
<script>window.UDB_DATA = <?php echo wp_json_encode( $udb_payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;window.UDB_OPTIONS = <?php echo wp_json_encode( (object) $udb_args['options'] ); ?>;</script>
<script src="<?php echo esc_url( UDB_Frontend::asset( 'app/app.js' ) ); ?>" defer></script>
<script src="<?php echo esc_url( UDB_Frontend::asset( 'app/gaya.js' ) ); ?>" defer></script>
<?php endif; ?>
</head>
<body class="antialiased min-h-screen">
<?php if ( $udb_locked ) : ?>
	<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:<?php echo esc_attr( $udb_ink ); ?>;padding:24px;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#F5ECE1">
		<div style="max-width:340px;width:100%;text-align:center">
			<p style="font-size:11px;letter-spacing:.35em;text-transform:uppercase;opacity:.8;margin:0 0 12px"><?php echo esc_html( $udb_payload['cover']['label'] ); ?></p>
			<p style="font-family:'Cormorant Garamond',Georgia,serif;font-style:italic;font-size:18px;margin:0 0 20px"><?php esc_html_e( 'Undangan ini dilindungi kata sandi.', 'undangan-digital-bali' ); ?></p>
			<?php echo get_the_password_form( (int) $udb_args['post'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</div>
<?php else : ?>
	<div id="root"><div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:<?php echo esc_attr( $udb_ink ); ?>;color:#eee;font-family:Georgia,serif;letter-spacing:.08em"><?php esc_html_e( 'Memuat Undangan...', 'undangan-digital-bali' ); ?></div></div>
	<noscript><p style="text-align:center;padding:2rem;font-family:sans-serif"><?php esc_html_e( 'Aktifkan JavaScript untuk membuka undangan ini.', 'undangan-digital-bali' ); ?></p></noscript>
	<?php
	/**
	 * Konten tambahan dari plugin lain. Elemen dengan atribut data-udb-slot="sebelum-penutup"
	 * dipindahkan ke slot di atas Salam Penutup setelah undangan dirender.
	 */
	do_action( 'udb_invitation_footer', $udb_payload, $udb_args );
	?>
<?php endif; ?>
</body>
</html>
