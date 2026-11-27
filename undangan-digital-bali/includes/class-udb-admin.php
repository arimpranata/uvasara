<?php
/**
 * Invitation editor in wp-admin (uses the shared UDB_Form).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Admin {

	public static function init() {
		add_action( 'add_meta_boxes_' . UDB_POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . UDB_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'manage_' . UDB_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . UDB_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'admin_notices', array( __CLASS__, 'import_notice' ) );
	}

	public static function title_placeholder( $text, $post ) {
		return UDB_POST_TYPE === $post->post_type ? __( 'Judul undangan', 'undangan-digital-bali' ) : $text;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || UDB_POST_TYPE !== $screen->post_type ) {
			return;
		}
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			UDB_Form::enqueue();
		} else {
			wp_enqueue_style( 'udb-editor', UDB_URL . 'assets/admin/admin.css', array(), UDB_VERSION );
		}
	}

	public static function meta_boxes( $post ) {
		// New invitation: remember the chosen type on the auto-draft.
		if ( 'auto-draft' === $post->post_status ) {
			$type = isset( $_GET['udb_type'] ) ? sanitize_key( wp_unslash( $_GET['udb_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( UDB_Types::exists( $type ) ) {
				update_post_meta( $post->ID, UDB_Types::META_KEY, $type );
			}
		}
		add_meta_box( 'udb-editor', __( 'Isi Undangan', 'undangan-digital-bali' ), array( __CLASS__, 'render_editor' ), UDB_POST_TYPE, 'normal', 'high' );
		add_meta_box( 'udb-type', __( 'Tipe Undangan', 'undangan-digital-bali' ), array( __CLASS__, 'render_type_box' ), UDB_POST_TYPE, 'side', 'high' );
		add_meta_box( 'udb-share', __( 'Bagikan', 'undangan-digital-bali' ), array( __CLASS__, 'render_share_box' ), UDB_POST_TYPE, 'side', 'high' );
	}

	public static function render_editor( $post ) {
		UDB_Form::render_editor( $post );
	}

	public static function render_type_box( $post ) {
		$current = UDB_Types::of( $post->ID );
		if ( 'auto-draft' !== $post->post_status ) {
			echo '<p><strong>' . esc_html( UDB_Types::label( $current ) ) . '</strong></p>';
			echo '<p class="description">' . esc_html__( 'Tipe ditentukan saat undangan dibuat.', 'undangan-digital-bali' ) . '</p>';
			return;
		}
		$base = admin_url( 'post-new.php?post_type=' . UDB_POST_TYPE );
		echo '<select class="widefat" onchange="if(confirm(\'' . esc_js( __( 'Ganti tipe? Isian yang belum disimpan akan diganti teks bawaan tipe baru.', 'undangan-digital-bali' ) ) . '\')){location.href=\'' . esc_js( $base ) . '&udb_type=\'+this.value}">';
		foreach ( UDB_Types::all() as $k => $t ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $current, $k, false ) . '>' . esc_html( $t['label'] ) . '</option>';
		}
		echo '</select>';
	}

	public static function render_share_box( $post ) {
		$link = get_permalink( $post );
		if ( 'publish' !== $post->post_status ) {
			echo '<p>' . esc_html__( 'Publikasikan undangan untuk mendapatkan link yang bisa dibagikan.', 'undangan-digital-bali' ) . '</p>';
			if ( 'auto-draft' !== $post->post_status ) {
				echo '<p><a class="button" target="_blank" href="' . esc_url( UDB_Portal::url( 'pratinjau/' . $post->ID ) ) . '">' . esc_html__( 'Pratinjau', 'undangan-digital-bali' ) . '</a></p>';
			}
			return;
		}
		?>
		<p><input type="text" readonly class="widefat udb-sharelink" id="udb-sharelink" value="<?php echo esc_attr( $link ); ?>"></p>
		<p>
			<a class="button button-primary" target="_blank" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Lihat undangan', 'undangan-digital-bali' ); ?></a>
			<button type="button" class="button udb-copy" data-target="#udb-sharelink"><?php esc_html_e( 'Salin', 'undangan-digital-bali' ); ?></button>
		</p>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! is_admin() ) {
			return; // Portal saves on its own.
		}
		$status = UDB_Form::save_request( $post_id );
		if ( $status ) {
			set_transient( 'udb_notice_' . get_current_user_id(), $status, 60 );
		}
	}

	public static function import_notice() {
		$key    = 'udb_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! $notice ) {
			return;
		}
		delete_transient( $key );
		if ( 'import_ok' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Data undangan berhasil diimpor.', 'undangan-digital-bali' ) . '</p></div>';
		} elseif ( 'import_fail' === $notice ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Impor gagal: format data tidak valid. Isi undangan tidak diubah.', 'undangan-digital-bali' ) . '</p></div>';
		}
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			if ( 'date' === $k ) {
				$new['udb_type']  = __( 'Tipe', 'undangan-digital-bali' );
				$new['udb_event'] = __( 'Tanggal Acara', 'undangan-digital-bali' );
				$new['udb_link']  = __( 'Link', 'undangan-digital-bali' );
			}
			$new[ $k ] = $v;
		}
		if ( UDB_Access::is_manager() ) {
			$new['author'] = __( 'Pemilik', 'undangan-digital-bali' );
		} else {
			unset( $new['author'] );
		}
		return $new;
	}

	public static function column_content( $col, $post_id ) {
		if ( 'udb_type' === $col ) {
			$t = UDB_Types::get( UDB_Types::of( $post_id ) );
			echo esc_html( $t['short'] );
		}
		if ( 'udb_event' === $col ) {
			$d    = UDB_Schema::get( $post_id );
			$date = $d['event']['date'];
			echo $date ? esc_html( UDB_Types::date_id( $date, false ) . ' · ' . $d['event']['timeStart'] . ' ' . $d['event']['timezone'] ) : '—';
		}
		if ( 'udb_link' === $col ) {
			if ( 'publish' === get_post_status( $post_id ) ) {
				echo '<a href="' . esc_url( get_permalink( $post_id ) ) . '" target="_blank">' . esc_html__( 'Buka', 'undangan-digital-bali' ) . ' ↗</a>';
			} else {
				echo '<span class="udb-muted">' . esc_html__( 'Belum terbit', 'undangan-digital-bali' ) . '</span>';
			}
		}
	}

	public static function messages( $messages ) {
		global $post;
		$link                      = $post ? get_permalink( $post ) : '';
		$view                      = $link ? ' <a href="' . esc_url( $link ) . '" target="_blank">' . esc_html__( 'Lihat undangan', 'undangan-digital-bali' ) . '</a>' : '';
		$messages[ UDB_POST_TYPE ] = array(
			0  => '',
			1  => __( 'Undangan diperbarui.', 'undangan-digital-bali' ) . $view,
			4  => __( 'Undangan diperbarui.', 'undangan-digital-bali' ),
			6  => __( 'Undangan dipublikasikan.', 'undangan-digital-bali' ) . $view,
			7  => __( 'Undangan disimpan.', 'undangan-digital-bali' ),
			8  => __( 'Undangan dikirim.', 'undangan-digital-bali' ),
			10 => __( 'Draf undangan diperbarui.', 'undangan-digital-bali' ),
		);
		return $messages;
	}
}
