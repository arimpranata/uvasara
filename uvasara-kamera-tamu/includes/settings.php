<?php
/**
 * Pengaturan → Kamera Tamu.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

function uvk_defaults() {
	return array(
		'post_types'   => array(),
		'shots'        => 15,
		'date_key'     => '',
		'end_key'      => '',
		'duration'     => 6,
		'before_min'   => 0,
		'auto_gallery' => 1,
		'moderation'   => 0,
		'live_gallery' => 0,
		'max_tamu'     => 25,
		'max_foto'     => 150,
		'preset'       => 'kamasan',
		'preset_free'  => 1,
		'frame'        => 1,
		'name_param'   => 'to',
	);
}

function uvk_opt( $key ) {
	$opts     = get_option( 'uvk_settings', array() );
	$defaults = uvk_defaults();
	$value    = isset( $opts[ $key ] ) ? $opts[ $key ] : $defaults[ $key ];
	if ( 'name_param' === $key && ! isset( $opts[ $key ] ) && defined( 'UDB_POST_TYPE' ) ) {
		$value = 'kepada'; // Undangan Digital Bali memakai ?kepada=Nama.
	}
	if ( 'post_types' === $key && ! $value ) {
		$value = uvk_guess_post_types();
	}
	return $value;
}

/**
 * Tebak jenis konten undangan: cari post type publik bernama "undangan"/"invitation".
 */
function uvk_guess_post_types() {
	if ( defined( 'UDB_POST_TYPE' ) && post_type_exists( UDB_POST_TYPE ) ) {
		return array( UDB_POST_TYPE );
	}
	$found = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
		$hay = strtolower( $pt->name . ' ' . $pt->label );
		if ( preg_match( '/undang|invit|wedding|nikah|pawiwahan/', $hay ) ) {
			$found[] = $pt->name;
		}
	}
	return $found;
}

function uvk_presets() {
	return array(
		'asli'    => __( 'Asli (tanpa filter)', 'uvasara-kamera' ),
		'kamasan' => 'Kamasan',
		'prada'   => 'Prada',
		'batuan'  => 'Batuan',
		'kelir'   => 'Kelir',
		'segara'  => 'Segara',
		'senja'   => 'Senja Ubud',
	);
}

add_action( 'admin_menu', function () {
	add_options_page( __( 'Kamera Tamu', 'uvasara-kamera' ), __( 'Kamera Tamu', 'uvasara-kamera' ), 'manage_options', 'uvk-settings', 'uvk_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'uvk_settings', 'uvk_settings', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$in  = is_array( $in ) ? $in : array();
			$out = array(
				'post_types'   => array_values( array_filter( array_map( 'sanitize_key', isset( $in['post_types'] ) ? (array) $in['post_types'] : array() ), 'post_type_exists' ) ),
				'shots'        => max( 1, min( 100, absint( isset( $in['shots'] ) ? $in['shots'] : 15 ) ) ),
				'date_key'     => sanitize_text_field( isset( $in['date_key'] ) ? $in['date_key'] : '' ),
				'end_key'      => sanitize_text_field( isset( $in['end_key'] ) ? $in['end_key'] : '' ),
				'duration'     => max( 1, min( 72, absint( isset( $in['duration'] ) ? $in['duration'] : 6 ) ) ),
				'before_min'   => min( 1440, absint( isset( $in['before_min'] ) ? $in['before_min'] : 0 ) ),
				'auto_gallery' => empty( $in['auto_gallery'] ) ? 0 : 1,
				'moderation'   => empty( $in['moderation'] ) ? 0 : 1,
				'live_gallery' => empty( $in['live_gallery'] ) ? 0 : 1,
				'max_tamu'     => max( 1, absint( isset( $in['max_tamu'] ) ? $in['max_tamu'] : 25 ) ),
				'max_foto'     => max( 1, absint( isset( $in['max_foto'] ) ? $in['max_foto'] : 150 ) ),
				'preset'       => isset( $in['preset'] ) && array_key_exists( $in['preset'], uvk_presets() ) ? $in['preset'] : 'kamasan',
				'preset_free'  => empty( $in['preset_free'] ) ? 0 : 1,
				'frame'        => empty( $in['frame'] ) ? 0 : 1,
				'name_param'   => sanitize_key( isset( $in['name_param'] ) ? $in['name_param'] : 'to' ),
			);
			return $out;
		},
	) );
} );

function uvk_settings_page() {
	$chosen = uvk_opt( 'post_types' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Kamera Tamu', 'uvasara-kamera' ); ?></h1>
		<p><?php esc_html_e( 'Hubungkan kamera tamu dengan halaman undangan digital. Setiap undangan otomatis mendapat QR di layar ubah undangan.', 'uvasara-kamera' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'uvk_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Jenis konten undangan', 'uvasara-kamera' ); ?></th>
					<td>
						<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) : ?>
							<?php if ( 'attachment' === $pt->name ) { continue; } ?>
							<label style="display:block;margin-bottom:4px">
								<input type="checkbox" name="uvk_settings[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, $chosen, true ) ); ?>>
								<?php echo esc_html( $pt->label ); ?> <code><?php echo esc_html( $pt->name ); ?></code>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Pilih jenis konten yang dibuat plugin Undangan Digital Bali (biasanya "Undangan"). Bila belum dipilih, plugin menebak dari nama.', 'uvasara-kamera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="uvk-shots"><?php esc_html_e( 'Jatah foto per tamu', 'uvasara-kamera' ); ?></label></th>
					<td><input id="uvk-shots" type="number" min="1" max="100" name="uvk_settings[shots]" value="<?php echo esc_attr( uvk_opt( 'shots' ) ); ?>" class="small-text"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Batas per undangan', 'uvasara-kamera' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Tamu maksimal', 'uvasara-kamera' ); ?> <input type="number" min="1" name="uvk_settings[max_tamu]" value="<?php echo esc_attr( uvk_opt( 'max_tamu' ) ); ?>" class="small-text"></label><br>
						<label><?php esc_html_e( 'Foto maksimal', 'uvasara-kamera' ); ?> <input type="number" min="1" name="uvk_settings[max_foto]" value="<?php echo esc_attr( uvk_opt( 'max_foto' ) ); ?>" class="small-text"></label>
						<p class="description"><?php esc_html_e( 'Melindungi kapasitas penyimpanan dari unggahan berlebihan.', 'uvasara-kamera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Waktu acara dari plugin undangan', 'uvasara-kamera' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Meta key tanggal & jam mulai', 'uvasara-kamera' ); ?><br>
							<input type="text" name="uvk_settings[date_key]" value="<?php echo esc_attr( uvk_opt( 'date_key' ) ); ?>" class="regular-text" placeholder="mis. tanggal_resepsi"></label><br><br>
						<label><?php esc_html_e( 'Meta key jam selesai (opsional)', 'uvasara-kamera' ); ?><br>
							<input type="text" name="uvk_settings[end_key]" value="<?php echo esc_attr( uvk_opt( 'end_key' ) ); ?>" class="regular-text"></label><br><br>
						<label><?php esc_html_e( 'Bila jam selesai tidak ada, kamera aktif selama', 'uvasara-kamera' ); ?>
							<input type="number" min="1" max="72" name="uvk_settings[duration]" value="<?php echo esc_attr( uvk_opt( 'duration' ) ); ?>" class="small-text"> <?php esc_html_e( 'jam', 'uvasara-kamera' ); ?></label><br>
						<label><?php esc_html_e( 'Kamera dibuka', 'uvasara-kamera' ); ?>
							<input type="number" min="0" max="1440" name="uvk_settings[before_min]" value="<?php echo esc_attr( uvk_opt( 'before_min' ) ); ?>" class="small-text"> <?php esc_html_e( 'menit sebelum acara dimulai', 'uvasara-kamera' ); ?></label>
						<p class="description"><?php esc_html_e( 'Kosongkan meta key bila waktu acara diisi manual di kotak "Kamera Tamu" pada tiap undangan. Waktu manual selalu didahulukan.', 'uvasara-kamera' ); ?></p>
						<?php if ( defined( 'UDB_POST_TYPE' ) ) : ?>
							<p class="description"><strong><?php esc_html_e( 'Undangan Digital Bali terdeteksi:', 'uvasara-kamera' ); ?></strong> <?php esc_html_e( 'tanggal & jam kamera diatur per undangan di tab editor "Kamera Tamu → Pengaturan Kamera" (bawaan: tanggal acara, pukul 00:00–23:59, zona WIB/WITA/WIT undangan). Kamera hanya bisa dibuka pada tanggal itu. Meta key dan durasi di atas tidak dipakai.', 'uvasara-kamera' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Galeri', 'uvasara-kamera' ); ?></th>
					<td>
						<label><input type="checkbox" name="uvk_settings[auto_gallery]" value="1" <?php checked( uvk_opt( 'auto_gallery' ) ); ?>> <?php esc_html_e( 'Tampilkan galeri otomatis di akhir halaman undangan', 'uvasara-kamera' ); ?></label><br>
						<label><input type="checkbox" name="uvk_settings[moderation]" value="1" <?php checked( uvk_opt( 'moderation' ) ); ?>> <?php esc_html_e( 'Foto baru menunggu persetujuan sebelum tampil', 'uvasara-kamera' ); ?></label><br>
						<label><input type="checkbox" name="uvk_settings[live_gallery]" value="1" <?php checked( uvk_opt( 'live_gallery' ) ); ?>> <?php esc_html_e( 'Tampilkan foto langsung selama acara (bawaan: terbuka setelah kamera ditutup)', 'uvasara-kamera' ); ?></label>
						<p class="description"><?php esc_html_e( 'Bila undangan dibuat dengan Elementor/page builder, tempel shortcode [galeri_tamu] di posisi yang diinginkan, dan [qr_kamera_tamu] untuk menampilkan QR.', 'uvasara-kamera' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="uvk-preset"><?php esc_html_e( 'Filter kamera', 'uvasara-kamera' ); ?></label></th>
					<td>
						<select id="uvk-preset" name="uvk_settings[preset]">
							<?php foreach ( uvk_presets() as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( uvk_opt( 'preset' ), $k ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select><br>
						<label><input type="checkbox" name="uvk_settings[preset_free]" value="1" <?php checked( uvk_opt( 'preset_free' ) ); ?>> <?php esc_html_e( 'Tamu boleh mengganti filter', 'uvasara-kamera' ); ?></label><br>
						<label><input type="checkbox" name="uvk_settings[frame]" value="1" <?php checked( uvk_opt( 'frame' ) ); ?>> <?php esc_html_e( 'Cetak foto dalam bingkai polaroid bertuliskan nama mempelai', 'uvasara-kamera' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="uvk-name-param"><?php esc_html_e( 'Parameter nama tamu', 'uvasara-kamera' ); ?></label></th>
					<td>
						<input id="uvk-name-param" type="text" name="uvk_settings[name_param]" value="<?php echo esc_attr( uvk_opt( 'name_param' ) ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Bila tautan undangan memakai ?to=Nama+Tamu, nama itu otomatis terisi di kamera.', 'uvasara-kamera' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/*
 * Sekali jalan (3.3.1): batas Kamera Tamu sesuai paket Gold & Titanium — maksimal 25 peserta dan
 * 150 foto per acara, 15 foto per peserta. Setelah ini admin tetap bisa mengubahnya di pengaturan.
 */
add_action( 'init', function () {
	if ( get_option( 'uvk_limits_v331' ) ) {
		return;
	}
	$opts = get_option( 'uvk_settings', array() );
	if ( is_array( $opts ) && $opts ) {
		$opts['max_tamu'] = 25;
		$opts['max_foto'] = 150;
		$opts['shots']    = 15;
		update_option( 'uvk_settings', $opts );
	}
	update_option( 'uvk_limits_v331', 1 );
}, 5 );
