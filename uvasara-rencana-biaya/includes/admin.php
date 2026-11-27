<?php
/**
 * wp-admin: menu RAB Pernikahan (aplikasi), Direktori Vendor, serta Hari Baik & Pengaturan.
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( __( 'RAB Pernikahan', 'uvasara-biaya' ), __( 'RAB Pernikahan', 'uvasara-biaya' ), 'edit_posts', 'uvc-rencana', 'uvc_admin_app_page', 'dashicons-chart-pie', 26 );
	add_submenu_page( 'uvc-rencana', __( 'RAB Pernikahan', 'uvasara-biaya' ), __( 'Rencana Saya', 'uvasara-biaya' ), 'edit_posts', 'uvc-rencana', 'uvc_admin_app_page' );
	add_submenu_page( 'uvc-rencana', __( 'Hari Baik & Pengaturan', 'uvasara-biaya' ), __( 'Hari Baik & Pengaturan', 'uvasara-biaya' ), 'manage_options', 'uvc-pengaturan', 'uvc_admin_settings_page' );
} );

function uvc_admin_app_page() {
	$plan = isset( $_GET['rencana'] ) ? absint( $_GET['rencana'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="wrap uvc-admin-wrap">';
	echo uvc_app_html( 'admin', $plan && uvc_can_edit_plan( $plan ) ? $plan : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
}

add_action( 'admin_init', function () {
	register_setting( 'uvc_settings', 'uvc_settings', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$in     = is_array( $in ) ? $in : array();
			$dewasa = array();
			foreach ( preg_split( '/\r\n|\r|\n/', (string) ( isset( $in['dewasa_text'] ) ? $in['dewasa_text'] : '' ) ) as $line ) {
				$parts = array_map( 'trim', explode( '|', $line, 2 ) );
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $parts[0] ) ) {
					$dewasa[] = array( 'tanggal' => $parts[0], 'catatan' => sanitize_text_field( isset( $parts[1] ) ? $parts[1] : '' ) );
				}
			}
			return array(
				'voucher' => strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) ( isset( $in['voucher'] ) ? $in['voucher'] : '' ) ) ),
				'dewasa'  => $dewasa,
			);
		},
	) );
} );

function uvc_admin_settings_page() {
	$s     = uvc_settings();
	$lines = array();
	foreach ( (array) $s['dewasa'] as $row ) {
		$lines[] = $row['tanggal'] . ( '' !== $row['catatan'] ? ' | ' . $row['catatan'] : '' );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Hari Baik & Pengaturan', 'uvasara-biaya' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'uvc_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="uvc-voucher"><?php esc_html_e( 'Kode voucher cashback', 'uvasara-biaya' ); ?></label></th>
					<td><input id="uvc-voucher" class="regular-text" name="uvc_settings[voucher]" value="<?php echo esc_attr( $s['voucher'] ); ?>">
						<p class="description"><?php esc_html_e( 'Ditampilkan di tab Cashback. Tamu memakai kode ini saat booking vendor partner.', 'uvasara-biaya' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="uvc-dewasa"><?php esc_html_e( 'Daftar hari baik (Dewasa Ayu)', 'uvasara-biaya' ); ?></label></th>
					<td>
						<textarea id="uvc-dewasa" class="large-text code" rows="10" name="uvc_settings[dewasa_text]"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Satu tanggal per baris: YYYY-MM-DD | catatan. Saptawara, pancawara & wuku dihitung otomatis. Isi sesuai petunjuk sulinggih/griya; contoh bawaan bertanda "Contoh".', 'uvasara-biaya' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Pratinjau', 'uvasara-biaya' ); ?></h2>
		<table class="widefat striped" style="max-width:720px">
			<thead><tr><th><?php esc_html_e( 'Tanggal', 'uvasara-biaya' ); ?></th><th><?php esc_html_e( 'Wewaran', 'uvasara-biaya' ); ?></th><th><?php esc_html_e( 'Wuku', 'uvasara-biaya' ); ?></th><th><?php esc_html_e( 'Catatan', 'uvasara-biaya' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( uvc_dewasa_list() as $d ) : ?>
					<tr><td><?php echo esc_html( wp_date( 'j F Y', strtotime( $d['tanggal'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) ); ?></td><td><?php echo esc_html( $d['saptawara'] . ' ' . $d['pancawara'] ); ?></td><td><?php echo esc_html( $d['wuku'] ); ?></td><td><?php echo esc_html( $d['catatan'] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
