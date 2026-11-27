<?php
/**
 * Galeri undangan yang sudah tayang (beranda & halaman Contoh Undangan).
 *
 * Hanya undangan yang pemiliknya mencentang "Tampilkan di galeri" (UU PDP: persetujuan eksplisit,
 * karena nama, tanggal, dan foto sampul jadi terlihat di situs utama). Persetujuan dicatat dan bisa
 * ditarik kapan saja dengan menghapus centang.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Galeri {

	const META        = '_udb_galeri';
	const PDP_META    = '_udb_galeri_pdp';
	const PDP_VERSION = '2026-11-12';

	public static function init() {
		add_action( 'udb_galeri_opsi', array( __CLASS__, 'checkbox' ) );
	}

	public static function is_on( $post_id ) {
		return (bool) get_post_meta( $post_id, self::META, true );
	}

	/** Kotak persetujuan di editor (tidak tercentang bawaan). */
	public static function checkbox( $post ) {
		?>
		<label class="pt-check ed__galeri" title="<?php esc_attr_e( 'Nama acara, tanggal, jenis, dan foto sampul tampil di beranda dan halaman Contoh Undangan, dengan tautan ke undangan ini. Hapus centang kapan saja untuk menarik persetujuan.', 'undangan-digital-bali' ); ?>">
			<input type="hidden" name="udb_galeri_form" value="1">
			<input type="checkbox" name="udb_galeri" value="1" <?php checked( self::is_on( $post->ID ) ); ?>>
			<?php esc_html_e( 'Tampilkan di galeri Uvasara (beranda) setelah terbit', 'undangan-digital-bali' ); ?>
		</label>
		<?php
	}

	/** Simpan pilihan dari formulir editor (nonce sudah diperiksa pemanggil). */
	public static function save( $post_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- diperiksa UDB_Form::save_request().
		if ( empty( $_POST['udb_galeri_form'] ) ) {
			return;
		}
		$on = ! empty( $_POST['udb_galeri'] );
		// phpcs:enable
		if ( $on && ! self::is_on( $post_id ) ) {
			update_post_meta( $post_id, self::PDP_META, array( 'tujuan' => 'galeri-publik', 'versi' => self::PDP_VERSION, 'waktu' => current_time( 'mysql', true ), 'user' => get_current_user_id() ) );
		}
		if ( $on ) {
			update_post_meta( $post_id, self::META, 1 );
		} else {
			delete_post_meta( $post_id, self::META );
		}
		self::flush();
	}

	/**
	 * Undangan tayang yang boleh ditampilkan.
	 *
	 * @return array[] { title, names, url, type, type_label, date, image }
	 */
	public static function items( $limit = 12 ) {
		$cache = get_transient( 'udb_galeri_' . $limit );
		if ( is_array( $cache ) ) {
			return $cache;
		}
		$out = array();
		$q   = get_posts(
			array(
				'post_type'      => UDB_POST_TYPE,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $q as $p ) {
			$pay  = UDB_Schema::payload( $p->ID );
			$type = UDB_Types::of( $p->ID );
			$out[] = array(
				'title'      => get_the_title( $p ),
				'names'      => (string) ( $pay['cover']['heroNames'] ?? '' ),
				'url'        => get_permalink( $p ),
				'type'       => $type,
				'type_label' => UDB_Types::get( $type )['label'],
				'date'       => UDB_Types::date_id( $pay['event']['date'] ?? '', false ),
				'image'      => (string) ( $pay['media']['heroImage'] ?? '' ),
			);
		}
		set_transient( 'udb_galeri_' . $limit, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	public static function flush() {
		foreach ( array( 6, 8, 12, 16, 24 ) as $n ) {
			delete_transient( 'udb_galeri_' . $n );
		}
	}
}

UDB_Galeri::init();
add_action( 'save_post_' . UDB_POST_TYPE, array( 'UDB_Galeri', 'flush' ) );
add_action( 'deleted_post', array( 'UDB_Galeri', 'flush' ) );
