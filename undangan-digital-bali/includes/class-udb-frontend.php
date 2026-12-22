<?php
/**
 * Public invitation page and invitation rendering (also used for previews and demos).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Frontend {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 5 );
	}

	public static function maybe_render() {
		if ( ! is_singular( UDB_POST_TYPE ) ) {
			return;
		}
		$post_id = get_queried_object_id();
		$payload = UDB_Schema::payload( $post_id );
		// Bagian yang tidak ditampilkan (rekening, foto) tidak ikut dicetak di sumber halaman.
		foreach ( array( 'hadiah', 'slide' ) as $part ) {
			if ( isset( $payload[ $part ] ) && ( empty( $payload[ $part ]['show'] ) || ! UDB_Tamu::lengkap( $post_id ) ) ) {
				$payload[ $part ] = array( 'show' => false );
			}
		}
		self::render(
			$payload,
			array(
				'url'    => get_permalink( $post_id ),
				'locked' => post_password_required( $post_id ),
				'post'   => $post_id,
			)
		);
		exit;
	}

	/** Guest name from ?kepada= (plain text). */
	public static function guest_name() {
		// phpcs:ignore WordPress.Security.NonceVerification -- public read-only parameter.
		return isset( $_GET['kepada'] ) ? sanitize_text_field( wp_unslash( $_GET['kepada'] ) ) : '';
	}

	public static function asset( $path ) {
		$file = UDB_DIR . 'assets/' . $path;
		$ver  = file_exists( $file ) ? filemtime( $file ) : UDB_VERSION;
		return add_query_arg( 'ver', $ver, UDB_URL . 'assets/' . $path );
	}

	/**
	 * Output a full invitation page.
	 *
	 * @param array $payload Data for the app (UDB_Schema::payload*).
	 * @param array $args    url, locked, post, options (array for window.UDB_OPTIONS), noindex.
	 */
	public static function render( $payload, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'url'     => home_url( '/' ),
				'locked'  => false,
				'post'    => 0,
				'options' => array(),
				'noindex' => (int) UDB_Settings::get( 'noindex', 1 ),
			)
		);
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );

		/**
		 * Plugin lain (mis. Uvasara Studio Tema) boleh merender undangan dengan templatnya sendiri.
		 * Callback mencetak halaman lengkap lalu mengembalikan true.
		 */
		if ( empty( $args['locked'] ) && apply_filters( 'udb_render_custom', false, $payload, $args ) ) {
			return;
		}

		$udb_payload = $payload;
		$udb_args    = $args;
		$custom      = locate_template( 'undangan-digital-bali/invitation.php' ); // Theme override.
		include $custom ? $custom : UDB_DIR . 'templates/invitation.php';
	}
}
