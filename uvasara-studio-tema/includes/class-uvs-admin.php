<?php
/**
 * Halaman admin Studio Tema: daftar, editor kode dengan pratinjau langsung, terbitkan, salin, ekspor/impor.
 *
 * @package UvasaraStudio
 */

defined( 'ABSPATH' ) || exit;

class UVS_Admin {

	const SLUG    = 'uvs-studio';
	const HISTORY = 10;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'baru', 'simpan', 'pratinjau', 'salin', 'hapus', 'ekspor', 'impor', 'pulihkan' ) as $op ) {
			add_action( 'admin_post_uvs_' . $op, array( __CLASS__, 'do_' . $op ) );
		}
	}

	public static function menu() {
		add_menu_page( __( 'Studio Tema', 'uvasara-studio' ), __( 'Studio Tema', 'uvasara-studio' ), 'manage_options', self::SLUG, array( __CLASS__, 'page' ), 'dashicons-art', 27 );
	}

	public static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	private static function action_url( $op, $id, $extra = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'uvs_' . $op, 'id' => (int) $id ), $extra ), admin_url( 'admin-post.php' ) ), 'uvs_' . $op . '_' . (int) $id );
	}

	private static function guard( $nonce_action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Studio Tema hanya untuk administrator.', 'uvasara-studio' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	private static function back( $args ) {
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'uvs-studio', UVS_URL . 'assets/studio.css', array(), UVS_VERSION );
		if ( isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$editors = array(
				'css'  => wp_enqueue_code_editor( array( 'type' => 'text/css' ) ),
				// Placeholder {{ }} bukan HTML valid, jadi penanda kesalahan HTMLHint dimatikan.
				'html' => wp_enqueue_code_editor( array( 'type' => 'text/html', 'codemirror' => array( 'lint' => false, 'gutters' => array() ) ) ),
				'js'   => wp_enqueue_code_editor( array( 'type' => 'application/javascript' ) ),
			);
			wp_enqueue_media();
			wp_enqueue_script( 'uvs-studio', UVS_URL . 'assets/studio.js', array( 'jquery', 'wp-util' ), UVS_VERSION, true );
			wp_localize_script( 'uvs-studio', 'UVS_STUDIO', array( 'editors' => $editors ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Aksi                                                                */
	/* ------------------------------------------------------------------ */

	/** Data tema dari formulir editor (dipakai Simpan dan Pratinjau). */
	private static function from_post( $base ) {
		// phpcs:disable WordPress.Security.NonceVerification -- diperiksa pemanggil.
		$p    = wp_unslash( $_POST );
		$raw  = current_user_can( 'unfiltered_html' );
		$t    = $base;
		$t['name']  = sanitize_text_field( $p['name'] ?? $base['name'] );
		$t['desc']  = sanitize_textarea_field( $p['desc'] ?? '' );
		$t['mode']  = in_array( $p['mode'] ?? '', array( 'skin', 'html' ), true ) ? $p['mode'] : $base['mode'];
		$t['css']   = str_ireplace( '</style', '', (string) ( $p['css'] ?? '' ) );
		$t['html']  = $raw ? (string) ( $p['html'] ?? '' ) : wp_kses_post( (string) ( $p['html'] ?? '' ) );
		$t['js']    = $raw ? (string) ( $p['js'] ?? '' ) : '';
		$fonts      = esc_url_raw( trim( (string) ( $p['fonts'] ?? '' ) ) );
		$t['fonts'] = 0 === strpos( $fonts, 'https://' ) ? $fonts : '';
		$t['colors'] = array( 'use' => empty( $p['colors_use'] ) ? 0 : 1 );
		foreach ( array( 'accent', 'light', 'ink', 'seal' ) as $c ) {
			$t['colors'][ $c ] = sanitize_hex_color( $p[ 'color_' . $c ] ?? '' ) ? sanitize_hex_color( $p[ 'color_' . $c ] ) : $base['colors'][ $c ];
		}
		$valid      = class_exists( 'UDB_Types' ) ? array_keys( UDB_Types::all() ) : array();
		$t['types'] = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $p['types'] ?? array() ) ), $valid ) );
		if ( empty( $base['version'] ) && ! empty( $p['key'] ) ) { // Kunci hanya bisa diubah sebelum pertama kali terbit.
			$t['key'] = UVS_Tema::unique_key( $p['key'], $base['id'] ?? 0 );
		}
		// phpcs:enable
		return $t;
	}

	public static function do_baru() {
		self::guard( 'uvs_baru' );
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$mode = isset( $_POST['mode'] ) && 'html' === $_POST['mode'] ? 'html' : 'skin';
		$name = $name ? $name : __( 'Tema baru', 'uvasara-studio' );
		$id   = wp_insert_post( array( 'post_type' => UVS_Tema::CPT, 'post_status' => 'draft', 'post_title' => $name ) );
		$st   = uvs_starter( $mode );
		UVS_Tema::save_data( $id, array_merge( UVS_Tema::defaults(), array( 'key' => UVS_Tema::unique_key( $name, $id ), 'mode' => $mode, 'css' => $st['css'], 'html' => $st['html'] ) ) );
		self::back( array( 'id' => $id, 'msg' => 'dibuat' ) );
	}

	public static function do_simpan() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		self::guard( 'uvs_simpan_' . $id );
		$old = UVS_Tema::get( $id );
		if ( ! $old ) {
			self::back( array( 'msg' => 'tidak-ada' ) );
		}
		$t  = self::from_post( $old );
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : 'simpan';

		if ( $old['css'] !== $t['css'] || $old['html'] !== $t['html'] || $old['js'] !== $t['js'] ) {
			array_unshift( $t['history'], array( 'waktu' => time(), 'user' => get_current_user_id(), 'css' => $old['css'], 'html' => $old['html'], 'js' => $old['js'] ) );
			$t['history'] = array_slice( $t['history'], 0, self::HISTORY );
		}
		$status = $old['status'];
		$msg    = 'disimpan';
		if ( 'terbitkan' === $op ) {
			if ( 'html' === $t['mode'] && '' === trim( $t['html'] ) ) {
				$msg = 'html-kosong';
			} else {
				$status = 'publish';
				$t['version'] = (int) $t['version'] + 1;
				$msg = 'terbit';
			}
		} elseif ( 'draf' === $op ) {
			$status = 'draft';
			$msg    = 'ditarik';
		}
		wp_update_post( array( 'ID' => $id, 'post_title' => $t['name'], 'post_excerpt' => $t['desc'], 'post_status' => $status ) );
		UVS_Tema::save_data( $id, $t );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		self::back( array( 'id' => $id, 'msg' => $msg, 'tab' => $tab ) );
	}

	/** Pratinjau: tema dari formulir (belum disimpan) dengan data contoh atau undangan nyata. */
	public static function do_pratinjau() {
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Studio Tema hanya untuk administrator.', 'uvasara-studio' ), 403 );
		}
		check_admin_referer( 'uvs_pratinjau_' . $id, '_uvsprev' );
		$t = UVS_Tema::get( $id );
		if ( ! $t ) {
			wp_die( esc_html__( 'Tema tidak ditemukan.', 'uvasara-studio' ) );
		}
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$t = self::from_post( $t );
		}
		UVS_Tema::$force = $t;
		$type   = isset( $_REQUEST['jenis'] ) ? sanitize_key( wp_unslash( $_REQUEST['jenis'] ) ) : '';
		$source = isset( $_REQUEST['sumber'] ) ? absint( $_REQUEST['sumber'] ) : 0;
		if ( $source && UDB_POST_TYPE === get_post_type( $source ) ) {
			$payload = UDB_Schema::payload( $source );
			$url     = get_permalink( $source );
		} else {
			$type    = UDB_Types::exists( $type ) ? $type : ( $t['types'][0] ?? UDB_Types::DEFAULT );
			$label   = UDB_Types::get( $type )['label'];
			$payload = UDB_Schema::payload_from_data( UDB_Schema::defaults( $type ), $type, sprintf( 'Contoh Undangan %s', $label ) );
			$url     = UDB_Portal::url( 'contoh/' . $type );
		}
		$payload['design']['style'] = UVS_Tema::style_of( $t );
		remove_action( 'admin_init', 'send_frame_options_header' );
		UDB_Frontend::render(
			$payload,
			array(
				'url'     => $url,
				'noindex' => 1,
				'options' => empty( $_REQUEST['sampul'] ) ? array( 'skipCover' => true ) : array(),
			)
		);
		exit;
	}

	public static function do_salin() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'uvs_salin_' . $id );
		$t = UVS_Tema::get( $id );
		if ( ! $t ) {
			self::back( array( 'msg' => 'tidak-ada' ) );
		}
		/* translators: %s: theme name */
		$name = sprintf( __( '%s (salinan)', 'uvasara-studio' ), $t['name'] );
		$new  = wp_insert_post( array( 'post_type' => UVS_Tema::CPT, 'post_status' => 'draft', 'post_title' => $name, 'post_excerpt' => $t['desc'] ) );
		$t['key']     = UVS_Tema::unique_key( $t['key'] . '-salinan', $new );
		$t['version'] = 0;
		$t['history'] = array();
		UVS_Tema::save_data( $new, $t );
		self::back( array( 'id' => $new, 'msg' => 'disalin' ) );
	}

	public static function do_hapus() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'uvs_hapus_' . $id );
		if ( UVS_Tema::CPT === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
		}
		self::back( array( 'msg' => 'dihapus' ) );
	}

	public static function do_pulihkan() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'uvs_pulihkan_' . $id );
		$t = UVS_Tema::get( $id );
		$i = isset( $_GET['v'] ) ? absint( $_GET['v'] ) : 0;
		if ( $t && isset( $t['history'][ $i ] ) ) {
			$h = $t['history'][ $i ];
			array_unshift( $t['history'], array( 'waktu' => time(), 'user' => get_current_user_id(), 'css' => $t['css'], 'html' => $t['html'], 'js' => $t['js'] ) );
			$t['history'] = array_slice( $t['history'], 0, self::HISTORY );
			$t['css']     = $h['css'];
			$t['html']    = $h['html'];
			$t['js']      = $h['js'];
			UVS_Tema::save_data( $id, $t );
		}
		self::back( array( 'id' => $id, 'msg' => 'dipulihkan' ) );
	}

	public static function do_ekspor() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'uvs_ekspor_' . $id );
		$t = UVS_Tema::get( $id );
		if ( ! $t ) {
			self::back( array( 'msg' => 'tidak-ada' ) );
		}
		$out = array( 'format' => 'uvasara-studio-tema', 'versi' => 1, 'name' => $t['name'] ) + array_intersect_key( $t, array_flip( array( 'key', 'desc', 'mode', 'css', 'html', 'js', 'fonts', 'colors', 'types' ) ) );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="tema-' . $t['key'] . '.json"' );
		echo wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function do_impor() {
		self::guard( 'uvs_impor' );
		$f = $_FILES['berkas'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $f || UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) || $f['size'] > 2 * MB_IN_BYTES ) {
			self::back( array( 'msg' => 'impor-gagal' ) );
		}
		$d = json_decode( (string) file_get_contents( $f['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $d ) || 'uvasara-studio-tema' !== ( $d['format'] ?? '' ) ) {
			self::back( array( 'msg' => 'impor-gagal' ) );
		}
		$name = sanitize_text_field( $d['name'] ?? __( 'Tema impor', 'uvasara-studio' ) );
		$id   = wp_insert_post( array( 'post_type' => UVS_Tema::CPT, 'post_status' => 'draft', 'post_title' => $name ) );
		// Pakai jalur sanitasi yang sama dengan formulir editor.
		$_POST = wp_slash(
			array(
				'name'       => $name,
				'desc'       => $d['desc'] ?? '',
				'mode'       => $d['mode'] ?? 'skin',
				'css'        => $d['css'] ?? '',
				'html'       => $d['html'] ?? '',
				'js'         => $d['js'] ?? '',
				'fonts'      => $d['fonts'] ?? '',
				'colors_use' => ! empty( $d['colors']['use'] ),
				'color_accent' => $d['colors']['accent'] ?? '',
				'color_light'  => $d['colors']['light'] ?? '',
				'color_ink'    => $d['colors']['ink'] ?? '',
				'color_seal'   => $d['colors']['seal'] ?? '',
				'types'      => (array) ( $d['types'] ?? array() ),
				'key'        => $d['key'] ?? $name,
			)
		);
		$t = self::from_post( array_merge( UVS_Tema::defaults(), array( 'id' => $id, 'name' => $name ) ) );
		UVS_Tema::save_data( $id, $t );
		self::back( array( 'id' => $id, 'msg' => 'diimpor' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Tampilan                                                            */
	/* ------------------------------------------------------------------ */

	private static function notice() {
		$msgs = array(
			'dibuat'      => array( 'success', __( 'Tema dibuat dari kerangka awal. Ubah kodenya, lihat pratinjau, lalu terbitkan.', 'uvasara-studio' ) ),
			'disimpan'    => array( 'success', __( 'Tema disimpan.', 'uvasara-studio' ) ),
			'terbit'      => array( 'success', __( 'Tema diterbitkan. Pemilik undangan kini bisa memilihnya di Gaya desain.', 'uvasara-studio' ) ),
			'ditarik'     => array( 'warning', __( 'Tema dikembalikan ke draf. Undangan yang memakainya kembali ke tampilan bawaan sampai tema diterbitkan lagi.', 'uvasara-studio' ) ),
			'html-kosong' => array( 'error', __( 'Templat HTML masih kosong. Tema disimpan sebagai draf.', 'uvasara-studio' ) ),
			'disalin'     => array( 'success', __( 'Salinan tema dibuat sebagai draf.', 'uvasara-studio' ) ),
			'dihapus'     => array( 'success', __( 'Tema dihapus.', 'uvasara-studio' ) ),
			'dipulihkan'  => array( 'success', __( 'Versi lama dipulihkan. Versi sebelumnya tersimpan di riwayat.', 'uvasara-studio' ) ),
			'diimpor'     => array( 'success', __( 'Tema diimpor sebagai draf.', 'uvasara-studio' ) ),
			'impor-gagal' => array( 'error', __( 'Berkas bukan ekspor Studio Tema yang valid.', 'uvasara-studio' ) ),
			'tidak-ada'   => array( 'error', __( 'Tema tidak ditemukan.', 'uvasara-studio' ) ),
		);
		$k = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $msgs[ $k ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $msgs[ $k ][0] ), esc_html( $msgs[ $k ][1] ) );
		}
	}

	public static function page() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $id ) {
			$t = UVS_Tema::get( $id );
			if ( $t ) {
				self::editor( $t );
				return;
			}
		}
		self::listing();
	}

	private static function listing() {
		$themes = UVS_Tema::all();
		?>
		<div class="wrap uvs">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Studio Tema', 'uvasara-studio' ); ?></h1>
			<p class="uvs-lead"><?php esc_html_e( 'Kembangkan tema undangan secara manual. Semua isian undangan (nama, acara, lokasi, foto, RSVP, dll.) tetap tersambung. Tema yang diterbitkan muncul sebagai pilihan "Gaya desain" di editor pemilik undangan.', 'uvasara-studio' ); ?></p>
			<?php self::notice(); ?>
			<div class="uvs-new">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uvs-card">
					<h2><?php esc_html_e( 'Tema baru', 'uvasara-studio' ); ?></h2>
					<?php wp_nonce_field( 'uvs_baru' ); ?>
					<input type="hidden" name="action" value="uvs_baru">
					<p><label><?php esc_html_e( 'Nama tema', 'uvasara-studio' ); ?><br><input type="text" name="name" class="regular-text" required placeholder="<?php esc_attr_e( 'mis. Senja Tropis', 'uvasara-studio' ); ?>"></label></p>
					<fieldset class="uvs-modes">
						<label><input type="radio" name="mode" value="skin" checked> <strong><?php esc_html_e( 'Skin (CSS)', 'uvasara-studio' ); ?></strong><span><?php esc_html_e( 'Ubah warna, huruf, bentuk, dan ornamen di atas tata letak standar. Semua fitur (amplop, musik, hitung mundur, RSVP, Kamera Tamu) tetap jalan.', 'uvasara-studio' ); ?></span></label>
						<label><input type="radio" name="mode" value="html"> <strong><?php esc_html_e( 'Templat HTML', 'uvasara-studio' ); ?></strong><span><?php esc_html_e( 'Tulis tata letak sendiri dengan placeholder {{isian}}. Blok interaktif (RSVP, galeri, amplop, Kamera Tamu, musik, peta, hitung mundur) disisipkan lewat partial.', 'uvasara-studio' ); ?></span></label>
					</fieldset>
					<?php submit_button( __( 'Buat tema', 'uvasara-studio' ), 'primary', 'submit', false ); ?>
				</form>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uvs-card">
					<h2><?php esc_html_e( 'Impor tema', 'uvasara-studio' ); ?></h2>
					<?php wp_nonce_field( 'uvs_impor' ); ?>
					<input type="hidden" name="action" value="uvs_impor">
					<p><?php esc_html_e( 'Pilih berkas .json hasil Ekspor dari situs lain. Tema masuk sebagai draf.', 'uvasara-studio' ); ?></p>
					<p><input type="file" name="berkas" accept="application/json,.json" required></p>
					<?php submit_button( __( 'Impor', 'uvasara-studio' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<table class="widefat striped uvs-table">
				<thead><tr><th><?php esc_html_e( 'Tema', 'uvasara-studio' ); ?></th><th><?php esc_html_e( 'Mode', 'uvasara-studio' ); ?></th><th><?php esc_html_e( 'Status', 'uvasara-studio' ); ?></th><th><?php esc_html_e( 'Jenis undangan', 'uvasara-studio' ); ?></th><th><?php esc_html_e( 'Dipakai', 'uvasara-studio' ); ?></th><th><?php esc_html_e( 'Aksi', 'uvasara-studio' ); ?></th></tr></thead>
				<tbody>
				<?php if ( ! $themes ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'Belum ada tema. Buat tema pertama di atas.', 'uvasara-studio' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $themes as $t ) : ?>
					<?php $used = UVS_Tema::usage( $t ); ?>
					<tr>
						<td><a class="row-title" href="<?php echo esc_url( self::url( array( 'id' => $t['id'] ) ) ); ?>"><?php echo esc_html( $t['name'] ); ?></a><br><code><?php echo esc_html( UVS_Tema::style_of( $t ) ); ?></code></td>
						<td><?php echo 'html' === $t['mode'] ? esc_html__( 'Templat HTML', 'uvasara-studio' ) : esc_html__( 'Skin (CSS)', 'uvasara-studio' ); ?></td>
						<td><?php echo 'publish' === $t['status'] ? '<span class="uvs-pill uvs-pill--on">' . esc_html( sprintf( __( 'Terbit v%d', 'uvasara-studio' ), $t['version'] ) ) . '</span>' : '<span class="uvs-pill">' . esc_html__( 'Draf', 'uvasara-studio' ) . '</span>'; ?></td>
						<td><?php echo $t['types'] ? esc_html( implode( ', ', array_map( array( 'UDB_Types', 'label' ), $t['types'] ) ) ) : esc_html__( 'Semua', 'uvasara-studio' ); ?></td>
						<td><?php echo esc_html( sprintf( _n( '%d undangan', '%d undangan', $used, 'uvasara-studio' ), $used ) ); ?></td>
						<td class="uvs-actions">
							<a href="<?php echo esc_url( self::url( array( 'id' => $t['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'uvasara-studio' ); ?></a> ·
							<a href="<?php echo esc_url( self::action_url( 'salin', $t['id'] ) ); ?>"><?php esc_html_e( 'Salin', 'uvasara-studio' ); ?></a> ·
							<a href="<?php echo esc_url( self::action_url( 'ekspor', $t['id'] ) ); ?>"><?php esc_html_e( 'Ekspor', 'uvasara-studio' ); ?></a> ·
							<a class="uvs-danger" href="<?php echo esc_url( self::action_url( 'hapus', $t['id'] ) ); ?>" onclick="return confirm('<?php echo esc_js( $used ? sprintf( __( 'Tema ini dipakai %d undangan. Setelah dihapus, undangan tersebut kembali ke tampilan bawaan. Hapus permanen?', 'uvasara-studio' ), $used ) : __( 'Hapus tema ini secara permanen?', 'uvasara-studio' ) ); ?>')"><?php esc_html_e( 'Hapus', 'uvasara-studio' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/** Daftar isian untuk panel referensi, dari skema jenis undangan. */
	private static function reference( $type ) {
		$sections = UDB_Schema::sections( $type );
		$groups   = array();
		$photos   = array(
			'participants' => array( 'photo' => __( 'Foto (URL)', 'uvasara-studio' ) ),
			'families'     => array( 'fatherPhoto' => __( 'Foto ayah (URL)', 'uvasara-studio' ), 'motherPhoto' => __( 'Foto ibu (URL)', 'uvasara-studio' ) ),
		);
		foreach ( $sections as $sid => $sec ) {
			if ( 'design' === $sid ) {
				continue;
			}
			$rows = array();
			foreach ( (array) ( $sec['fields'] ?? array() ) as $fk => $f ) {
				if ( in_array( $f['type'] ?? '', array( 'heading', 'note' ), true ) ) {
					continue;
				}
				$rows[] = array( 'tag' => '{{ ' . $sid . '.' . $fk . ( 'date' === ( $f['type'] ?? '' ) ? ' | tanggal' : '' ) . ' }}', 'label' => $f['label'] ?? $fk, 'type' => $f['type'] ?? '' );
			}
			if ( ! empty( $sec['repeater'] ) ) {
				$rk   = $sec['repeater']['key'];
				$sub  = array();
				foreach ( (array) $sec['repeater']['fields'] as $fk => $f ) {
					if ( isset( $photos[ $sid ] ) && 'image' === ( $f['type'] ?? '' ) ) {
						continue;
					}
					$sub[] = array( 'tag' => '{{ ' . $fk . ' }}', 'label' => $f['label'] ?? $fk );
				}
				foreach ( $photos[ $sid ] ?? array() as $fk => $label ) {
					$sub[] = array( 'tag' => '{{ ' . $fk . ' }}', 'label' => $label );
				}
				$rows[] = array( 'loop' => $sid . '.' . $rk, 'label' => $sec['repeater']['label'] ?? $rk, 'sub' => $sub );
			}
			$groups[ $sid ] = array( 'title' => $sec['title'] ?? $sid, 'rows' => $rows );
		}
		return $groups;
	}

	private static function editor( $t ) {
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ( 'html' === $t['mode'] ? 'html' : 'css' ); // phpcs:ignore WordPress.Security.NonceVerification
		$types   = UDB_Types::all();
		$ptype   = $t['types'][0] ?? UDB_Types::DEFAULT;
		$used    = UVS_Tema::usage( $t );
		$raw     = current_user_can( 'unfiltered_html' );
		$recent  = get_posts( array( 'post_type' => UDB_POST_TYPE, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 20, 'orderby' => 'modified' ) );
		$prev    = add_query_arg( array( 'action' => 'uvs_pratinjau', 'id' => $t['id'], 'jenis' => $ptype, '_uvsprev' => wp_create_nonce( 'uvs_pratinjau_' . $t['id'] ) ), admin_url( 'admin-post.php' ) );
		$ref     = self::reference( $ptype );
		?>
		<div class="wrap uvs uvs-editor-wrap">
			<p><a href="<?php echo esc_url( self::url() ); ?>">← <?php esc_html_e( 'Semua tema', 'uvasara-studio' ); ?></a></p>
			<?php self::notice(); ?>
			<form id="uvs-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-preview="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="uvs_simpan">
				<input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<?php wp_nonce_field( 'uvs_simpan_' . $t['id'] ); ?>
				<input type="hidden" name="_uvsprev" value="<?php echo esc_attr( wp_create_nonce( 'uvs_pratinjau_' . $t['id'] ) ); ?>">

				<div class="uvs-head">
					<div class="uvs-head__title">
						<input type="text" name="name" value="<?php echo esc_attr( $t['name'] ); ?>" class="uvs-name" aria-label="<?php esc_attr_e( 'Nama tema', 'uvasara-studio' ); ?>">
						<span class="uvs-pill<?php echo 'publish' === $t['status'] ? ' uvs-pill--on' : ''; ?>"><?php echo 'publish' === $t['status'] ? esc_html( sprintf( __( 'Terbit v%d', 'uvasara-studio' ), $t['version'] ) ) : esc_html__( 'Draf', 'uvasara-studio' ); ?></span>
						<span class="uvs-muted"><?php echo esc_html( sprintf( _n( 'Dipakai %d undangan', 'Dipakai %d undangan', $used, 'uvasara-studio' ), $used ) ); ?></span>
					</div>
					<div class="uvs-head__actions">
						<button type="submit" name="op" value="simpan" class="button"><?php esc_html_e( 'Simpan draf', 'uvasara-studio' ); ?></button>
						<?php if ( 'publish' === $t['status'] ) : ?>
							<button type="submit" name="op" value="draf" class="button" onclick="return confirm('<?php echo esc_js( __( 'Tarik tema ke draf? Undangan yang memakainya kembali ke tampilan bawaan sementara.', 'uvasara-studio' ) ); ?>')"><?php esc_html_e( 'Tarik ke draf', 'uvasara-studio' ); ?></button>
							<button type="submit" name="op" value="terbitkan" class="button button-primary"><?php esc_html_e( 'Perbarui terbitan', 'uvasara-studio' ); ?></button>
						<?php else : ?>
							<button type="submit" name="op" value="terbitkan" class="button button-primary"><?php esc_html_e( 'Terbitkan', 'uvasara-studio' ); ?></button>
						<?php endif; ?>
					</div>
				</div>

				<div class="uvs-grid">
					<div class="uvs-main">
						<details class="uvs-card uvs-settings" <?php echo $t['version'] ? '' : 'open'; ?>>
							<summary><?php esc_html_e( 'Pengaturan tema', 'uvasara-studio' ); ?></summary>
							<div class="uvs-fields">
								<label><?php esc_html_e( 'Kunci (dipakai di data undangan)', 'uvasara-studio' ); ?>
									<input type="text" name="key" value="<?php echo esc_attr( $t['key'] ); ?>" pattern="[a-z0-9\-]+" maxlength="30" <?php disabled( (bool) $t['version'] ); ?>>
									<small><?php echo $t['version'] ? esc_html__( 'Terkunci setelah terbit agar undangan yang memakainya tidak terputus.', 'uvasara-studio' ) : esc_html__( 'Huruf kecil, angka, tanda hubung.', 'uvasara-studio' ); ?></small></label>
								<label><?php esc_html_e( 'Mode', 'uvasara-studio' ); ?>
									<select name="mode"><option value="skin" <?php selected( $t['mode'], 'skin' ); ?>><?php esc_html_e( 'Skin (CSS di atas tata letak standar)', 'uvasara-studio' ); ?></option><option value="html" <?php selected( $t['mode'], 'html' ); ?>><?php esc_html_e( 'Templat HTML (tata letak sendiri)', 'uvasara-studio' ); ?></option></select></label>
								<label class="uvs-wide"><?php esc_html_e( 'Deskripsi', 'uvasara-studio' ); ?><textarea name="desc" rows="2"><?php echo esc_textarea( $t['desc'] ); ?></textarea></label>
								<label class="uvs-wide"><?php esc_html_e( 'URL stylesheet huruf (opsional)', 'uvasara-studio' ); ?>
									<input type="url" name="fonts" value="<?php echo esc_attr( $t['fonts'] ); ?>" placeholder="https://fonts.googleapis.com/css2?family=...">
									<small><?php esc_html_e( 'Huruf dari Google Fonts mengirim alamat IP tamu ke server Google di luar negeri (UU PDP Pasal 56). Pertimbangkan huruf sistem atau berkas huruf yang diunggah ke situs ini.', 'uvasara-studio' ); ?></small></label>
								<fieldset class="uvs-wide">
									<legend><label><input type="checkbox" name="colors_use" value="1" <?php checked( ! empty( $t['colors']['use'] ) ); ?>> <?php esc_html_e( 'Pakai warna tema ini (abaikan Tema warna pilihan pemilik)', 'uvasara-studio' ); ?></label></legend>
									<div class="uvs-colors">
										<?php foreach ( array( 'accent' => __( 'Aksen', 'uvasara-studio' ), 'light' => __( 'Terang', 'uvasara-studio' ), 'ink' => __( 'Gelap', 'uvasara-studio' ), 'seal' => __( 'Segel', 'uvasara-studio' ) ) as $ck => $cl ) : ?>
											<label><input type="color" name="color_<?php echo esc_attr( $ck ); ?>" value="<?php echo esc_attr( $t['colors'][ $ck ] ); ?>"> <?php echo esc_html( $cl ); ?></label>
										<?php endforeach; ?>
									</div>
								</fieldset>
								<fieldset class="uvs-wide">
									<legend><?php esc_html_e( 'Tersedia untuk jenis undangan (kosongkan = semua)', 'uvasara-studio' ); ?></legend>
									<div class="uvs-types">
										<?php foreach ( $types as $tk => $tt ) : ?>
											<label><input type="checkbox" name="types[]" value="<?php echo esc_attr( $tk ); ?>" <?php checked( in_array( $tk, $t['types'], true ) ); ?>> <?php echo esc_html( $tt['label'] ); ?></label>
										<?php endforeach; ?>
									</div>
								</fieldset>
							</div>
						</details>

						<div class="uvs-card uvs-code">
							<div class="uvs-tabs" role="tablist">
								<button type="button" data-tab="css" class="<?php echo 'css' === $tab ? 'is-on' : ''; ?>">CSS</button>
								<button type="button" data-tab="html" class="<?php echo 'html' === $tab ? 'is-on' : ''; ?>" <?php echo 'html' !== $t['mode'] ? 'data-skin-off' : ''; ?>>HTML</button>
								<button type="button" data-tab="js" class="<?php echo 'js' === $tab ? 'is-on' : ''; ?>">JS</button>
								<button type="button" class="button-link uvs-media"><?php esc_html_e( '+ Sisipkan gambar', 'uvasara-studio' ); ?></button>
							</div>
							<div class="uvs-pane" data-pane="css" <?php echo 'css' === $tab ? '' : 'hidden'; ?>><textarea name="css" id="uvs-css" rows="24"><?php echo esc_textarea( $t['css'] ); ?></textarea></div>
							<div class="uvs-pane" data-pane="html" <?php echo 'html' === $tab ? '' : 'hidden'; ?>>
								<?php if ( 'html' !== $t['mode'] ) : ?><p class="uvs-muted"><?php esc_html_e( 'Templat HTML hanya dipakai pada mode Templat HTML. Ubah mode di Pengaturan tema.', 'uvasara-studio' ); ?></p><?php endif; ?>
								<textarea name="html" id="uvs-html" rows="24" <?php echo $raw ? '' : 'readonly'; ?>><?php echo esc_textarea( $t['html'] ); ?></textarea>
							</div>
							<div class="uvs-pane" data-pane="js" <?php echo 'js' === $tab ? '' : 'hidden'; ?>>
								<?php if ( ! $raw ) : ?><p class="uvs-muted"><?php esc_html_e( 'Akun Anda tidak punya izin unfiltered_html, sehingga JS tidak bisa disimpan.', 'uvasara-studio' ); ?></p><?php endif; ?>
								<textarea name="js" id="uvs-js" rows="16" <?php echo $raw ? '' : 'readonly'; ?>><?php echo esc_textarea( $t['js'] ); ?></textarea>
							</div>
						</div>

						<details class="uvs-card uvs-ref" open>
							<summary><?php esc_html_e( 'Referensi isian & kait', 'uvasara-studio' ); ?></summary>
							<p class="uvs-muted"><?php echo esc_html( sprintf( __( 'Isian dari jenis "%s". Klik untuk menyisipkan ke editor yang sedang terbuka. Label isian bisa berbeda per jenis undangan, kuncinya sama.', 'uvasara-studio' ), UDB_Types::label( $ptype ) ) ); ?></p>
							<div class="uvs-ref__cols">
								<div>
									<h3><?php esc_html_e( 'Bantuan & partial', 'uvasara-studio' ); ?></h3>
									<ul class="uvs-tags">
										<?php
										foreach ( array(
											'{{ _.tamu }}'          => __( 'Nama tamu dari tautan ?kepada=, atau nama tamu bawaan', 'uvasara-studio' ),
											'{{ _.judul }}'         => __( 'Judul undangan', 'uvasara-studio' ),
											'{{ _.peta_url | url }}' => __( 'Tautan Google Maps lokasi', 'uvasara-studio' ),
											'{{ _.kalender_url | url }}' => __( 'Tautan simpan ke Google Calendar', 'uvasara-studio' ),
											'{{ _.jenis_nama }}'    => __( 'Nama jenis undangan', 'uvasara-studio' ),
											'{{> tombol_buka }}'    => __( 'Tombol buka sampul (html.uvs-terbuka + musik mulai)', 'uvasara-studio' ),
											'{{> interaksi }}'      => __( 'RSVP, buku tamu, amplop digital, galeri slide, Kamera Tamu', 'uvasara-studio' ),
											'{{> hitung_mundur }}'  => __( 'Hitung mundur ke acara', 'uvasara-studio' ),
											'{{> musik }}'          => __( 'Tombol & pemutar musik (MP3)', 'uvasara-studio' ),
											'{{> peta }}'           => __( 'Peta tersemat (Google Maps)', 'uvasara-studio' ),
											'{{> kalender }}'       => __( 'Tombol simpan ke kalender', 'uvasara-studio' ),
											'data-uvs-reveal'       => __( 'Atribut: elemen muncul perlahan saat digulir', 'uvasara-studio' ),
											'data-uvs-isi'          => __( 'Atribut: tujuan gulir setelah sampul dibuka', 'uvasara-studio' ),
											'@tema'                 => __( 'Di CSS: diganti selektor gaya tema ini', 'uvasara-studio' ),
										) as $tag => $label ) :
											?>
											<li><button type="button" data-insert="<?php echo esc_attr( $tag ); ?>"><code><?php echo esc_html( $tag ); ?></code></button><span><?php echo esc_html( $label ); ?></span></li>
										<?php endforeach; ?>
									</ul>
									<p class="uvs-muted"><?php esc_html_e( 'Filter: | tanggal, | hari, | tgl, | bulan, | tahun, | jam, | nl2br, | upper, | lower, | url, | atau:teks. Bagian: {{#isian}}…{{/isian}} (ulang/tampil bila ada), {{^isian}}…{{/isian}} (bila kosong). Di dalam ulangan: {{@index}}.', 'uvasara-studio' ); ?></p>
									<p class="uvs-muted"><?php esc_html_e( 'Warna palet di CSS: rgb(var(--udb-accent)), --udb-accent-dark, --udb-accent-light, --udb-accent-soft, --udb-gild, --udb-ink, --udb-seal.', 'uvasara-studio' ); ?></p>
								</div>
								<div class="uvs-ref__fields">
									<?php foreach ( $ref as $sid => $g ) : ?>
										<details>
											<summary><?php echo esc_html( $g['title'] ); ?> <code><?php echo esc_html( $sid ); ?></code></summary>
											<ul class="uvs-tags">
												<?php foreach ( $g['rows'] as $r ) : ?>
													<?php if ( isset( $r['loop'] ) ) : ?>
														<li class="uvs-loop"><button type="button" data-insert="<?php echo esc_attr( '{{#' . $r['loop'] . "}}\n  \n{{/" . $r['loop'] . '}}' ); ?>"><code>{{#<?php echo esc_html( $r['loop'] ); ?>}}</code></button><span><?php echo esc_html( sprintf( __( 'Ulangi: %s', 'uvasara-studio' ), $r['label'] ) ); ?></span>
															<ul>
																<?php foreach ( $r['sub'] as $s ) : ?>
																	<li><button type="button" data-insert="<?php echo esc_attr( $s['tag'] ); ?>"><code><?php echo esc_html( $s['tag'] ); ?></code></button><span><?php echo esc_html( $s['label'] ); ?></span></li>
																<?php endforeach; ?>
															</ul>
														</li>
													<?php else : ?>
														<li><button type="button" data-insert="<?php echo esc_attr( $r['tag'] ); ?>"><code><?php echo esc_html( $r['tag'] ); ?></code></button><span><?php echo esc_html( $r['label'] ); ?></span></li>
													<?php endif; ?>
												<?php endforeach; ?>
											</ul>
										</details>
									<?php endforeach; ?>
								</div>
							</div>
						</details>

						<?php if ( $t['history'] ) : ?>
							<details class="uvs-card">
								<summary><?php esc_html_e( 'Riwayat kode', 'uvasara-studio' ); ?></summary>
								<ul class="uvs-history">
									<?php foreach ( $t['history'] as $i => $h ) : ?>
										<?php $u = get_userdata( $h['user'] ); ?>
										<li><?php echo esc_html( wp_date( 'j M Y H:i', $h['waktu'] ) . ( $u ? ' · ' . $u->display_name : '' ) ); ?> <a href="<?php echo esc_url( self::action_url( 'pulihkan', $t['id'], array( 'v' => $i ) ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Pulihkan kode dari versi ini? Kode sekarang disimpan ke riwayat.', 'uvasara-studio' ) ); ?>')"><?php esc_html_e( 'Pulihkan', 'uvasara-studio' ); ?></a></li>
									<?php endforeach; ?>
								</ul>
							</details>
						<?php endif; ?>
					</div>

					<aside class="uvs-preview">
						<div class="uvs-preview__bar">
							<select name="jenis" aria-label="<?php esc_attr_e( 'Jenis untuk data contoh', 'uvasara-studio' ); ?>">
								<?php foreach ( $types as $tk => $tt ) : ?>
									<option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $ptype, $tk ); ?>><?php echo esc_html( sprintf( __( 'Contoh: %s', 'uvasara-studio' ), $tt['label'] ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<select name="sumber" aria-label="<?php esc_attr_e( 'Data undangan nyata', 'uvasara-studio' ); ?>">
								<option value="0"><?php esc_html_e( 'Data contoh', 'uvasara-studio' ); ?></option>
								<?php foreach ( $recent as $rp ) : ?>
									<option value="<?php echo (int) $rp->ID; ?>"><?php echo esc_html( sprintf( '#%d %s', $rp->ID, $rp->post_title ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<label><input type="checkbox" name="sampul" value="1"> <?php esc_html_e( 'Sampul', 'uvasara-studio' ); ?></label>
							<span class="uvs-devices"><button type="button" data-w="390" class="is-on"><?php esc_html_e( 'Ponsel', 'uvasara-studio' ); ?></button><button type="button" data-w="100%"><?php esc_html_e( 'Lebar', 'uvasara-studio' ); ?></button></span>
							<button type="button" class="button uvs-refresh"><?php esc_html_e( 'Muat ulang', 'uvasara-studio' ); ?></button>
						</div>
						<div class="uvs-frame-wrap"><iframe name="uvs-frame" id="uvs-frame" title="<?php esc_attr_e( 'Pratinjau tema', 'uvasara-studio' ); ?>" src="<?php echo esc_url( $prev ); ?>"></iframe></div>
						<p class="uvs-muted"><?php esc_html_e( 'Pratinjau memakai kode di editor (belum perlu disimpan) dan diperbarui otomatis saat Anda berhenti mengetik. Ctrl/⌘ + S untuk simpan.', 'uvasara-studio' ); ?>
							<?php if ( 'publish' === $t['status'] ) : ?>
								<a href="<?php echo esc_url( UDB_Portal::url( 'contoh/' . $ptype, array( 'gaya' => UVS_Tema::style_of( $t ) ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat halaman contoh publik', 'uvasara-studio' ); ?> ↗</a>
							<?php endif; ?>
						</p>
					</aside>
				</div>
			</form>
		</div>
		<?php
	}
}
