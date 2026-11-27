<?php
/**
 * Halaman kelola mandiri (untuk jenis undangan selain Undangan Digital Bali).
 *
 * @package uvasara-kamera
 *
 * @var int $id
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( sprintf( /* translators: %s: names */ __( 'Galeri Foto · %s', 'uvasara-kamera' ), uvk_frame_text( $id ) ) ); ?></title>
	<style>@font-face{font-family:"Plus Jakarta Sans";font-weight:200 800;font-display:swap;src:url(<?php echo esc_url( UVK_URL . 'assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2' ); ?>) format("woff2")}@font-face{font-family:"Playfair Display";font-weight:400 900;font-display:swap;src:url(<?php echo esc_url( UVK_URL . 'assets/fonts/playfair-display-latin-wght-normal.woff2' ); ?>) format("woff2")}@font-face{font-family:"Playfair Display";font-style:italic;font-weight:400 900;font-display:swap;src:url(<?php echo esc_url( UVK_URL . 'assets/fonts/playfair-display-latin-wght-italic.woff2' ); ?>) format("woff2")}</style>
	<style>body{margin:0;background:#fffaf4;color:#2f2620;font:400 16px/1.6 "Plus Jakarta Sans",system-ui,sans-serif}.uvk-page{max-width:980px;margin:0 auto;padding:32px max(20px,env(safe-area-inset-right)) 64px max(20px,env(safe-area-inset-left))}.uvk-page h1{font:600 clamp(28px,5vw,40px)/1.2 "Playfair Display",Georgia,serif;margin:8px 0 20px}.uvk-page a.back{color:#443930}</style>
</head>
<body>
<main class="uvk-page">
	<a class="back" href="<?php echo esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ); ?>">← <?php esc_html_e( 'Kembali ke undangan', 'uvasara-kamera' ); ?></a>
	<h1><?php echo esc_html( uvk_frame_text( $id ) ); ?></h1>
	<?php echo uvk_manager_html( $id, 'mandiri' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</main>
<?php echo uvk_manager_assets(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</body>
</html>
