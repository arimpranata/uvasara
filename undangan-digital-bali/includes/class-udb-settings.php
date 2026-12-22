<?php
/**
 * Plugin settings (administrators only).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Settings {

	const OPTION = 'udb_settings';

	/** Secret fields keep their stored value when submitted empty. */
	const SECRETS = array( 'google_client_secret', 'facebook_app_secret', 'apple_private_key' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'after_update' ), 10, 2 );
	}

	public static function defaults() {
		return array(
			'slug'                 => 'undangan',
			'portal_slug'          => 'akun',
			'max_per_user'         => 0,
			'harga_bronze'         => 99000,
			'harga_silver'         => 299000,
			'harga_gold'           => 599000,
			'harga_titanium'       => 1500000,
			'bank_nama'            => 'BCA',
			'bank_nomor'           => '4160199712',
			'bank_atas_nama'       => 'IB Putu Arim Pranata',
			'wa_admin'             => '087769642500',
			'email_admin'          => '',
			'persen_addon'         => 30,
			'persen_komisi'        => 30,
			'noindex'              => 1,
			'allow_register'       => 1,
			'portal_only'          => 1,
			'google_enabled'       => 0,
			'google_client_id'     => '',
			'google_client_secret' => '',
			'facebook_enabled'     => 0,
			'facebook_app_id'      => '',
			'facebook_app_secret'  => '',
			'apple_enabled'        => 0,
			'apple_client_id'      => '',
			'apple_team_id'        => '',
			'apple_key_id'         => '',
			'apple_private_key'    => '',
		);
	}

	public static function all() {
		$opts = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $opts ) ? $opts : array() );
	}

	public static function get( $key, $default = null ) {
		$all = self::all();
		return ( isset( $all[ $key ] ) && '' !== $all[ $key ] ) ? $all[ $key ] : $default;
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . UDB_POST_TYPE,
			__( 'Pengaturan Undangan', 'undangan-digital-bali' ),
			__( 'Pengaturan', 'undangan-digital-bali' ),
			'manage_options',
			'udb-settings',
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting(
			'udb_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$old = self::all();
		$out = array();

		$out['slug']           = sanitize_title( $in['slug'] ?? 'undangan' ) ?: 'undangan';
		$out['portal_slug']    = sanitize_title( $in['portal_slug'] ?? 'akun' ) ?: 'akun';
		if ( $out['portal_slug'] === $out['slug'] ) {
			$out['portal_slug'] = 'akun';
		}
		$out['max_per_user']   = max( 0, absint( $in['max_per_user'] ?? 0 ) );
		foreach ( array( 'harga_bronze', 'harga_silver', 'harga_gold', 'harga_titanium' ) as $f ) {
			$out[ $f ] = absint( preg_replace( '/\D/', '', (string) ( $in[ $f ] ?? '' ) ) );
		}
		foreach ( array( 'bank_nama', 'bank_atas_nama' ) as $f ) {
			$out[ $f ] = sanitize_text_field( $in[ $f ] ?? '' );
		}
		$out['bank_nomor']    = preg_replace( '/[^0-9\-\s]/', '', (string) ( $in['bank_nomor'] ?? '' ) );
		$out['wa_admin']      = preg_replace( '/[^0-9+]/', '', (string) ( $in['wa_admin'] ?? '' ) );
		$out['email_admin']   = sanitize_email( $in['email_admin'] ?? '' );
		$out['persen_addon']  = min( 99, absint( $in['persen_addon'] ?? 30 ) );
		$out['persen_komisi'] = min( 100, absint( $in['persen_komisi'] ?? 30 ) );
		foreach ( array( 'noindex', 'allow_register', 'portal_only', 'google_enabled', 'facebook_enabled', 'apple_enabled' ) as $flag ) {
			$out[ $flag ] = ! empty( $in[ $flag ] ) ? 1 : 0;
		}
		foreach ( array( 'google_client_id', 'facebook_app_id', 'apple_client_id', 'apple_team_id', 'apple_key_id' ) as $f ) {
			$out[ $f ] = sanitize_text_field( $in[ $f ] ?? '' );
		}
		foreach ( self::SECRETS as $f ) {
			$val = isset( $in[ $f ] ) ? trim( (string) $in[ $f ] ) : '';
			if ( 'apple_private_key' === $f ) {
				$val = preg_replace( "/[^A-Za-z0-9+\/=\-\s]/", '', $val );
			} else {
				$val = sanitize_text_field( $val );
			}
			$out[ $f ] = '' !== $val ? $val : ( $old[ $f ] ?? '' );
			if ( ! empty( $in[ $f . '_clear' ] ) ) {
				$out[ $f ] = '';
			}
		}
		return $out;
	}

	public static function after_update( $old, $new ) {
		$old = is_array( $old ) ? $old : array();
		if ( ( $old['slug'] ?? 'undangan' ) !== ( $new['slug'] ?? '' ) || ( $old['portal_slug'] ?? 'akun' ) !== ( $new['portal_slug'] ?? '' ) ) {
			update_option( 'udb_flush_rewrite', 1 );
		}
	}

	private static function text( $key, $value, $attrs = '' ) {
		printf( '<input type="text" class="regular-text" name="%1$s[%2$s]" value="%3$s" %4$s>', esc_attr( self::OPTION ), esc_attr( $key ), esc_attr( $value ), $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private static function secret( $key, $value ) {
		printf(
			'<input type="password" class="regular-text" autocomplete="new-password" name="%1$s[%2$s]" value="" placeholder="%3$s">',
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			$value ? esc_attr__( '•••••• tersimpan (isi untuk mengganti)', 'undangan-digital-bali' ) : ''
		);
		if ( $value ) {
			printf( ' <label><input type="checkbox" name="%1$s[%2$s_clear]" value="1"> %3$s</label>', esc_attr( self::OPTION ), esc_attr( $key ), esc_html__( 'Hapus', 'undangan-digital-bali' ) );
		}
	}

	private static function flag( $key, $value, $label ) {
		printf(
			'<input type="hidden" name="%1$s[%2$s]" value="0"><label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>',
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( (int) $value, 1, false ),
			esc_html( $label )
		);
	}

	private static function copy_field( $value ) {
		printf( '<input type="text" readonly class="large-text code" value="%s" onfocus="this.select()">', esc_attr( $value ) );
	}

	public static function render() {
		if ( get_option( 'udb_flush_rewrite' ) ) {
			UDB_Post_Type::register();
			UDB_Portal::rewrite();
			flush_rewrite_rules();
			delete_option( 'udb_flush_rewrite' );
		}
		$s = self::all();
		?>
		<div class="wrap udb-settings">
			<h1><?php esc_html_e( 'Pengaturan Undangan', 'undangan-digital-bali' ); ?></h1>
			<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
				<div class="notice notice-warning"><p><?php echo wp_kses_post( sprintf( __( 'Disarankan memakai permalink selain "Plain" di <a href="%s">Pengaturan → Permalink</a> agar alamat undangan dan portal lebih rapi.', 'undangan-digital-bali' ), esc_url( admin_url( 'options-permalink.php' ) ) ) ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'udb_settings_group' ); ?>

				<h2><?php esc_html_e( 'Umum', 'undangan-digital-bali' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Alamat undangan', 'undangan-digital-bali' ); ?></th>
						<td><code><?php echo esc_html( home_url( '/' ) ); ?></code><?php self::text( 'slug', $s['slug'], 'style="width:140px"' ); ?><code>/nama-undangan/</code></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Alamat portal pengguna', 'undangan-digital-bali' ); ?></th>
						<td><code><?php echo esc_html( home_url( '/' ) ); ?></code><?php self::text( 'portal_slug', $s['portal_slug'], 'style="width:140px"' ); ?><code>/</code>
						<p class="description"><?php echo wp_kses_post( sprintf( __( 'Halaman masuk: <a href="%1$s" target="_blank">%1$s</a>', 'undangan-digital-bali' ), esc_url( UDB_Portal::url( 'masuk' ) ) ) ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Pendaftaran', 'undangan-digital-bali' ); ?></th>
						<td><?php self::flag( 'allow_register', $s['allow_register'], __( 'Izinkan pengunjung mendaftar akun baru (peran "Pemilik Undangan")', 'undangan-digital-bali' ) ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Dashboard pengguna', 'undangan-digital-bali' ); ?></th>
						<td><?php self::flag( 'portal_only', $s['portal_only'], __( 'Arahkan Pemilik Undangan ke portal depan (tanpa wp-admin)', 'undangan-digital-bali' ) ); ?></td></tr>
					<tr><th scope="row"><label for="udb-limit"><?php esc_html_e( 'Batas undangan per pengguna', 'undangan-digital-bali' ); ?></label></th>
						<td><input id="udb-limit" name="<?php echo esc_attr( self::OPTION ); ?>[max_per_user]" type="number" min="0" class="small-text" value="<?php echo esc_attr( $s['max_per_user'] ); ?>">
						<p class="description"><?php esc_html_e( '0 = tanpa batas.', 'undangan-digital-bali' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Harga paket (Rp)', 'undangan-digital-bali' ); ?></th>
						<td>
							<?php foreach ( array( 'harga_bronze' => 'Bronze', 'harga_silver' => 'Silver', 'harga_gold' => 'Gold', 'harga_titanium' => 'Titanium' ) as $udb_f => $udb_n ) : ?>
								<label style="display:inline-block;margin-right:14px"><?php echo esc_html( $udb_n ); ?> <input name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $udb_f ); ?>]" type="number" min="0" step="1000" style="width:120px" value="<?php echo esc_attr( $s[ $udb_f ] ); ?>"></label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Pratinjau selalu gratis. Bronze membuka publikasi (tanpa komisi mitra), Silver menambah amplop digital, galeri slide, dan pantauan kunjungan, Gold menambah Kamera Tamu, Titanium menambah bantuan tim. Atur paket tiap undangan di editor portal setelah pembayaran diterima.', 'undangan-digital-bali' ); ?></p>
						</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Mesin pencari', 'undangan-digital-bali' ); ?></th>
						<td><?php self::flag( 'noindex', $s['noindex'], __( 'Sembunyikan undangan dari Google (noindex)', 'undangan-digital-bali' ) ); ?></td></tr>
				</table>

				<h2><?php esc_html_e( 'Pembayaran & Reseller', 'undangan-digital-bali' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Rekening tujuan transfer', 'undangan-digital-bali' ); ?></th>
						<td><?php self::text( 'bank_nama', $s['bank_nama'], 'style="width:90px" placeholder="BCA"' ); ?> <?php self::text( 'bank_nomor', $s['bank_nomor'], 'style="width:170px"' ); ?> <?php self::text( 'bank_atas_nama', $s['bank_atas_nama'], 'placeholder="Atas nama"' ); ?>
						<p class="description"><?php esc_html_e( 'Ditampilkan di halaman pembayaran setelah pengguna memilih paket.', 'undangan-digital-bali' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'WhatsApp admin', 'undangan-digital-bali' ); ?></th>
						<td><?php self::text( 'wa_admin', $s['wa_admin'], 'style="width:170px" placeholder="08xxxxxxxxxx"' ); ?>
						<p class="description"><?php esc_html_e( 'Untuk tombol konfirmasi pembayaran, request tampilan, dan revisi.', 'undangan-digital-bali' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Email notifikasi bukti transfer', 'undangan-digital-bali' ); ?></th>
						<td><?php self::text( 'email_admin', $s['email_admin'], 'placeholder="' . esc_attr( get_option( 'admin_email' ) ) . '"' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Diskon undangan tambahan', 'undangan-digital-bali' ); ?></th>
						<td><input name="<?php echo esc_attr( self::OPTION ); ?>[persen_addon]" type="number" min="0" max="99" class="small-text" value="<?php echo esc_attr( $s['persen_addon'] ); ?>"> %
						<p class="description"><?php esc_html_e( 'Satu paket = satu undangan. Undangan berikutnya (add-on) dibayar seharga paket dikurangi persentase ini. Contoh: diskon 30% → Gold Rp599.000 menjadi Rp419.300.', 'undangan-digital-bali' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Komisi mitra', 'undangan-digital-bali' ); ?></th>
						<td><input name="<?php echo esc_attr( self::OPTION ); ?>[persen_komisi]" type="number" min="0" max="100" class="small-text" value="<?php echo esc_attr( $s['persen_komisi'] ); ?>"> %
						<p class="description"><?php esc_html_e( 'Dari setiap pembayaran lunas oleh pengguna yang dirujuk reseller, dan dari pesanan reseller sendiri. Paket Bronze tidak menghasilkan komisi.', 'undangan-digital-bali' ); ?></p></td></tr>
				</table>

				<h2><?php esc_html_e( 'Masuk dengan Google', 'undangan-digital-bali' ); ?></h2>
				<p class="description"><?php echo wp_kses_post( __( 'Buat OAuth Client ID (Web application) di <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud Console</a>, lalu tambahkan Authorized redirect URI berikut.', 'undangan-digital-bali' ) ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Aktifkan', 'undangan-digital-bali' ); ?></th><td><?php self::flag( 'google_enabled', $s['google_enabled'], __( 'Tampilkan tombol Google', 'undangan-digital-bali' ) ); ?></td></tr>
					<tr><th scope="row">Redirect URI</th><td><?php self::copy_field( UDB_OAuth::redirect_uri( 'google' ) ); ?></td></tr>
					<tr><th scope="row">Client ID</th><td><?php self::text( 'google_client_id', $s['google_client_id'] ); ?></td></tr>
					<tr><th scope="row">Client Secret</th><td><?php self::secret( 'google_client_secret', $s['google_client_secret'] ); ?></td></tr>
				</table>

				<h2><?php esc_html_e( 'Masuk dengan Facebook', 'undangan-digital-bali' ); ?></h2>
				<p class="description"><?php echo wp_kses_post( __( 'Buat aplikasi di <a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">Meta for Developers</a>, tambahkan produk "Facebook Login", lalu isi Valid OAuth Redirect URI berikut. Izin yang dipakai: email, public_profile.', 'undangan-digital-bali' ) ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Aktifkan', 'undangan-digital-bali' ); ?></th><td><?php self::flag( 'facebook_enabled', $s['facebook_enabled'], __( 'Tampilkan tombol Facebook', 'undangan-digital-bali' ) ); ?></td></tr>
					<tr><th scope="row">Redirect URI</th><td><?php self::copy_field( UDB_OAuth::redirect_uri( 'facebook' ) ); ?></td></tr>
					<tr><th scope="row">App ID</th><td><?php self::text( 'facebook_app_id', $s['facebook_app_id'] ); ?></td></tr>
					<tr><th scope="row">App Secret</th><td><?php self::secret( 'facebook_app_secret', $s['facebook_app_secret'] ); ?></td></tr>
				</table>

				<h2><?php esc_html_e( 'Masuk dengan Apple', 'undangan-digital-bali' ); ?></h2>
				<p class="description"><?php echo wp_kses_post( __( 'Butuh Apple Developer Program. Di <a href="https://developer.apple.com/account/resources/identifiers/list/serviceId" target="_blank" rel="noopener">Certificates, Identifiers &amp; Profiles</a> buat Services ID dengan "Sign in with Apple", daftarkan domain dan Return URL berikut, lalu buat Key (.p8) untuk Sign in with Apple. Situs wajib memakai HTTPS.', 'undangan-digital-bali' ) ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Aktifkan', 'undangan-digital-bali' ); ?></th><td><?php self::flag( 'apple_enabled', $s['apple_enabled'], __( 'Tampilkan tombol Apple', 'undangan-digital-bali' ) ); ?></td></tr>
					<tr><th scope="row">Return URL</th><td><?php self::copy_field( UDB_OAuth::redirect_uri( 'apple' ) ); ?></td></tr>
					<tr><th scope="row">Services ID</th><td><?php self::text( 'apple_client_id', $s['apple_client_id'], 'placeholder="com.domainanda.undangan"' ); ?></td></tr>
					<tr><th scope="row">Team ID</th><td><?php self::text( 'apple_team_id', $s['apple_team_id'] ); ?></td></tr>
					<tr><th scope="row">Key ID</th><td><?php self::text( 'apple_key_id', $s['apple_key_id'] ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Private key (.p8)', 'undangan-digital-bali' ); ?></th>
						<td><textarea class="large-text code" rows="5" name="<?php echo esc_attr( self::OPTION ); ?>[apple_private_key]" placeholder="<?php echo $s['apple_private_key'] ? esc_attr__( 'Tersimpan. Tempel isi file .p8 untuk mengganti.', 'undangan-digital-bali' ) : '-----BEGIN PRIVATE KEY-----'; ?>"></textarea>
						<?php if ( $s['apple_private_key'] ) : ?><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[apple_private_key_clear]" value="1"> <?php esc_html_e( 'Hapus', 'undangan-digital-bali' ); ?></label><?php endif; ?></td></tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Status metode masuk', 'undangan-digital-bali' ); ?></h2>
			<ul>
				<li><?php echo esc_html__( 'Email & kata sandi: aktif', 'undangan-digital-bali' ); ?></li>
				<?php foreach ( UDB_OAuth::providers() as $k => $label ) : ?>
					<li><?php echo esc_html( $label . ': ' . ( UDB_OAuth::enabled( $k ) ? __( 'aktif', 'undangan-digital-bali' ) : __( 'belum aktif', 'undangan-digital-bali' ) ) ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p class="description"><?php esc_html_e( 'Email lupa sandi dan selamat datang dikirim lewat wp_mail(). Gunakan plugin SMTP bila email dari hosting sering masuk spam.', 'undangan-digital-bali' ); ?></p>
		</div>
		<?php
	}
}
