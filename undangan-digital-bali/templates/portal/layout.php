<?php
/**
 * Portal layout for signed-in pages.
 *
 * Available: $udb_view, $udb_title, $udb_vars, $udb_wp_head, $udb_notice, $udb_user.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_site    = get_bloginfo( 'name' );
$udb_is_edit = 'editor' === $udb_view;
$udb_nav     = array(
	''      => __( 'Undangan Saya', 'undangan-digital-bali' ),
	'baru'  => __( 'Buat Undangan', 'undangan-digital-bali' ),
	'profil' => __( 'Profil', 'undangan-digital-bali' ),
);
/** Menu portal tambahan, mis. array( 'galeri' => 'Galeri Foto' ). */
$udb_nav     = apply_filters( 'udb_portal_nav', $udb_nav );
$udb_anon    = ! is_user_logged_in();
$udb_guest   = ! $udb_anon && class_exists( 'UDB_Bayar' ) && UDB_Bayar::is_guest();
if ( $udb_anon ) {
	$udb_nav = array( 'baru' => __( 'Buat Undangan', 'undangan-digital-bali' ) );
}
$udb_signup  = UDB_Portal::url( 'daftar', array( 'redirect_to' => rawurlencode( UDB_Portal::url( '' ) ) ) );
$udb_current = strtok( trim( (string) get_query_var( 'udb_route' ), '/' ), '/' );
$udb_current = false === $udb_current ? '' : $udb_current;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1F1611">
<title><?php echo esc_html( $udb_title . ' · ' . $udb_site ); ?></title>
<?php
if ( $udb_wp_head ) {
	wp_head();
} else {
	wp_site_icon();
	echo '<link rel="stylesheet" href="' . esc_url( UDB_Portal::asset( 'portal/portal.css' ) ) . '">' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
}
?>
</head>
<body class="udb-portal udb-portal--<?php echo esc_attr( $udb_view ); ?>">
<header class="pt-bar">
	<div class="pt-bar__inner<?php echo $udb_is_edit ? ' is-wide' : ''; ?>">
		<a class="pt-brand" href="<?php echo esc_url( UDB_Portal::url( '' ) ); ?>">
			<?php echo function_exists( 'uvasara_mark' ) ? uvasara_mark() : UDB_Portal::envelope_svg( 'emas', 'pt-brand__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput -- logo situs ?>
			<span><?php echo esc_html( $udb_site ); ?></span>
		</a>
		<div class="pt-navwrap" data-navwrap>
		<button type="button" class="pt-navwrap__btn pt-navwrap__btn--prev" data-nav-prev aria-label="<?php esc_attr_e( 'Geser menu ke kiri', 'undangan-digital-bali' ); ?>" tabindex="-1">‹</button>
		<nav class="pt-nav" aria-label="<?php esc_attr_e( 'Menu', 'undangan-digital-bali' ); ?>">
			<?php foreach ( $udb_nav as $udb_route => $udb_label ) : ?>
				<a href="<?php echo esc_url( UDB_Portal::url( $udb_route ) ); ?>" class="<?php echo $udb_current === $udb_route ? 'is-active' : ''; ?>"><?php echo esc_html( $udb_label ); ?></a>
			<?php endforeach; ?>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . UDB_POST_TYPE ) ); ?>"><?php esc_html_e( 'Admin', 'undangan-digital-bali' ); ?></a>
			<?php endif; ?>
		</nav>
		<button type="button" class="pt-navwrap__btn pt-navwrap__btn--next" data-nav-next aria-label="<?php esc_attr_e( 'Geser menu ke kanan', 'undangan-digital-bali' ); ?>" tabindex="-1">›</button>
		<span class="pt-navwrap__hint" aria-hidden="true"><?php esc_html_e( 'Geser', 'undangan-digital-bali' ); ?> →</span>
		</div>
		<script>
		(function () {
			var w = document.querySelector('[data-navwrap]');
			if (!w) return;
			var n = w.querySelector('.pt-nav');
			var nudging = false;
			function upd() {
				var max = n.scrollWidth - n.clientWidth;
				w.classList.toggle('can-left', n.scrollLeft > 4);
				w.classList.toggle('can-right', n.scrollLeft < max - 4);
				if (!nudging && n.scrollLeft > 12) w.classList.add('is-swiped');
			}
			w.addEventListener('click', function (e) {
				if (e.target.closest('[data-nav-prev]')) n.scrollBy({ left: -160, behavior: 'smooth' });
				if (e.target.closest('[data-nav-next]')) n.scrollBy({ left: 160, behavior: 'smooth' });
			});
			n.addEventListener('scroll', upd, { passive: true });
			window.addEventListener('resize', upd);
			var act = n.querySelector('.is-active');
			if (act && n.scrollWidth > n.clientWidth) n.scrollLeft = Math.max(0, act.offsetLeft - (n.clientWidth - act.offsetWidth) / 2);
			upd();
			/* Sekali per sesi: menu bergeser sedikit lalu kembali, agar terlihat bisa digeser. */
			var seen = false;
			try { seen = sessionStorage.getItem('udbNavHint') === '1'; sessionStorage.setItem('udbNavHint', '1'); } catch (er) {}
			if (!seen && w.classList.contains('can-right') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				var x = n.scrollLeft;
				nudging = true;
				setTimeout(function () { n.scrollTo({ left: x + 56, behavior: 'smooth' }); }, 500);
				setTimeout(function () { n.scrollTo({ left: x, behavior: 'smooth' }); }, 1150);
				setTimeout(function () { nudging = false; }, 1900);
			}
		})();
		</script>
		<?php if ( $udb_anon || $udb_guest ) : ?>
		<div class="pt-user">
			<?php if ( $udb_anon ) : ?>
				<a class="pt-user__out" href="<?php echo esc_url( UDB_Portal::url( 'masuk' ) ); ?>"><?php esc_html_e( 'Masuk', 'undangan-digital-bali' ); ?></a>
			<?php endif; ?>
			<a class="pt-btn pt-btn--sm pt-btn--primary" href="<?php echo esc_url( $udb_signup ); ?>"><?php esc_html_e( 'Daftar gratis', 'undangan-digital-bali' ); ?></a>
		</div>
		<?php else : ?>
		<div class="pt-user">
			<span class="pt-avatar" aria-hidden="true"><?php echo esc_html( strtoupper( mb_substr( $udb_user->display_name, 0, 1 ) ) ); ?></span>
			<span class="pt-user__name"><?php echo esc_html( $udb_user->display_name ); ?></span>
			<a class="pt-user__out" href="<?php echo esc_url( UDB_Auth::logout_url() ); ?>"><?php esc_html_e( 'Keluar', 'undangan-digital-bali' ); ?></a>
		</div>
		<?php endif; ?>
	</div>
</header>

<?php if ( $udb_guest ) : ?>
	<div class="pt-guestbar"><span><?php echo esc_html( sprintf( __( 'Mode pratinjau tanpa akun: undangan disimpan di perangkat ini selama %d hari.', 'undangan-digital-bali' ), UDB_Bayar::GUEST_DAYS ) ); ?></span> <a href="<?php echo esc_url( $udb_signup ); ?>"><?php esc_html_e( 'Daftar untuk menyimpan permanen', 'undangan-digital-bali' ); ?> →</a></div>
<?php endif; ?>
<main class="pt-main<?php echo $udb_is_edit ? ' is-wide' : ''; ?>">
	<?php if ( $udb_notice ) : ?>
		<div class="pt-notice pt-notice--<?php echo esc_attr( $udb_notice['type'] ); ?>" role="status"><?php echo esc_html( $udb_notice['message'] ); ?></div>
	<?php endif; ?>
	<?php include ! empty( $udb_vars['template'] ) ? $udb_vars['template'] : UDB_DIR . 'templates/portal/' . $udb_view . '.php'; // Plugin lain boleh memberi templatnya sendiri. ?>
</main>

<?php
if ( $udb_wp_head ) {
	wp_footer();
} else {
	echo '<script src="' . esc_url( UDB_Portal::asset( 'portal/portal.js' ) ) . '" defer></script>'; // phpcs:ignore WordPress.WP.EnqueuedResources
}
?>
</body>
</html>
