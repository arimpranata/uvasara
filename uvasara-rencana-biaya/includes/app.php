<?php
/**
 * Aplikasi RAB Pernikahan: wadah HTML + data awal. Dipakai di portal /akun/biaya/,
 * shortcode [rencana_biaya], dan wp-admin.
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Alamat aplikasi untuk tautan dari tema & plugin lain.
 */
function uvc_app_url( $plan_id = 0 ) {
	if ( uvc_udb_active() && class_exists( 'UDB_Portal' ) && version_compare( UDB_VERSION, '2.2.0', '>=' ) ) {
		return UDB_Portal::url( $plan_id ? 'biaya/' . (int) $plan_id : 'biaya' );
	}
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => '[rencana_biaya', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	$base  = $pages ? get_permalink( $pages[0] ) : admin_url( 'admin.php?page=uvc-rencana' );
	return $plan_id ? add_query_arg( 'rencana', (int) $plan_id, $base ) : $base;
}

function uvc_login_url() {
	return uvc_udb_active() && class_exists( 'UDB_Portal' ) ? UDB_Portal::url( 'masuk', array( 'redirect_to' => rawurlencode( uvc_app_url() ) ) ) : wp_login_url( uvc_app_url() );
}

/**
 * HTML aplikasi. $plan_id membuka rencana itu langsung.
 */
function uvc_app_html( $context = 'shortcode', $plan_id = 0 ) {
	if ( ! is_user_logged_in() ) {
		ob_start();
		?>
		<div class="uvc-app uvc-guest">
			<p class="uvc-eyebrow"><?php esc_html_e( 'RAB Pernikahan Bali', 'uvasara-biaya' ); ?></p>
			<h2 class="uvc-h1"><?php esc_html_e( 'Atur anggaran, vendor & hari baik di satu tempat.', 'uvasara-biaya' ); ?></h2>
			<p class="uvc-muted"><?php esc_html_e( 'Masuk untuk membuat rencana dari templat biaya pernikahan Bali.', 'uvasara-biaya' ); ?></p>
			<a class="uvc-btn" href="<?php echo esc_url( uvc_login_url() ); ?>"><?php esc_html_e( 'Masuk & mulai', 'uvasara-biaya' ); ?></a>
		</div>
		<?php
		return uvc_app_assets() . ob_get_clean();
	}

	$user   = wp_get_current_user();
	$name   = $user->first_name ? $user->first_name : $user->display_name;
	$boot   = array(
		'api'        => esc_url_raw( rest_url( 'uvc/v1/' ) ),
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'context'    => $context,
		'buka'       => (int) $plan_id,
		'inisial'    => strtoupper( mb_substr( $name, 0, 1 ) . mb_substr( (string) strstr( $name, ' ' ), 1, 1 ) ),
		'nama'       => $name,
		'rencana'    => uvc_rest_list(),
		'undangan'   => uvc_user_invitations( get_current_user_id() ),
		'kategori'   => uvc_categories(),
		'paket'      => uvc_packages(),
		'status'     => uvc_vendor_statuses(),
		'direktori'  => uvc_vendor_directory(),
		'dewasa'     => uvc_dewasa_list(),
		'voucher'    => uvc_settings()['voucher'],
		'buatUndangan' => uvc_udb_active() && class_exists( 'UDB_Portal' ) ? UDB_Portal::url( 'baru' ) : '',
		'appUrl'     => uvc_app_url(),
	);
	return uvc_app_assets()
		. '<div class="uvc-app" data-uvc-app><p class="uvc-loading">' . esc_html__( 'Memuat rencana…', 'uvasara-biaya' ) . '</p></div>'
		. '<script>window.UVC = ' . wp_json_encode( $boot ) . ';</script>'
		. '<script src="' . esc_url( UVC_URL . 'assets/app.js?ver=' . UVC_VERSION ) . '" defer></script>';
}

/**
 * CSS & huruf sebagai tag langsung (portal dan halaman undangan tidak memanggil wp_head).
 */
function uvc_app_assets() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	// Huruf di-host sendiri di assets/fonts (dimuat dari app.css), tanpa Google Fonts.
	return '<link rel="stylesheet" href="' . esc_url( UVC_URL . 'assets/app.css?ver=' . UVC_VERSION ) . '">';
}

add_shortcode( 'rencana_biaya', function () {
	$plan = isset( $_GET['rencana'] ) ? absint( $_GET['rencana'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return uvc_app_html( 'shortcode', $plan && uvc_can_edit_plan( $plan ) ? $plan : 0 );
} );

// Halaman berisi aplikasi pribadi tidak boleh di-cache.
add_action( 'template_redirect', function () {
	if ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'rencana_biaya' ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
} );
