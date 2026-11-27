<?php
/**
 * Per-user access: owners only see their own invitations and media.
 *
 * WordPress core already blocks editing other people's invitations because
 * owners lack the edit_others_udb_undangans capability; the filters below
 * also hide them from lists, counts and the media library.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Access {

	public static function init() {
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_admin_lists' ) );
		add_filter( 'ajax_query_attachments_args', array( __CLASS__, 'filter_media_modal' ) );
		add_filter( 'views_edit-' . UDB_POST_TYPE, array( __CLASS__, 'filter_views' ) );
		add_action( 'load-post-new.php', array( __CLASS__, 'enforce_limit' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'load-index.php', array( __CLASS__, 'dashboard_redirect' ) );
		add_action( 'admin_menu', array( __CLASS__, 'simplify_menu' ), 999 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_action( 'admin_init', array( __CLASS__, 'portal_redirect' ), 1 );
	}

	/** Owners use the front-end portal instead of wp-admin (media uploads still work). */
	public static function portal_redirect() {
		if ( ! self::is_owner_only() || ! (int) UDB_Settings::get( 'portal_only', 1 ) || wp_doing_ajax() ) {
			return;
		}
		global $pagenow;
		if ( in_array( $pagenow, array( 'async-upload.php', 'admin-post.php', 'media-upload.php' ), true ) ) {
			return;
		}
		wp_safe_redirect( UDB_Portal::url( '' ) );
		exit;
	}

	public static function limit_reached( $user_id ) {
		if ( user_can( $user_id, 'edit_others_udb_undangans' ) ) {
			return false;
		}
		$limit = (int) UDB_Settings::get( 'max_per_user', 0 );
		return $limit > 0 && self::count_for_user( $user_id, array( 'publish', 'draft', 'pending', 'future', 'private' ) ) >= $limit;
	}

	/** Can the current user manage everyone's invitations? */
	public static function is_manager() {
		return current_user_can( 'edit_others_udb_undangans' );
	}

	/** Is the current user a restricted invitation owner? */
	public static function is_owner_only() {
		return is_user_logged_in() && current_user_can( 'edit_udb_undangans' ) && ! current_user_can( 'edit_posts' );
	}

	public static function filter_admin_lists( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		global $pagenow;
		$type = $query->get( 'post_type' );

		// Invitation list.
		if ( 'edit.php' === $pagenow && UDB_POST_TYPE === $type && ! self::is_manager() ) {
			$query->set( 'author', get_current_user_id() );
		}

		// Media library list view.
		if ( 'upload.php' === $pagenow && ! current_user_can( 'edit_others_posts' ) ) {
			$query->set( 'author', get_current_user_id() );
		}
	}

	public static function filter_media_modal( $args ) {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$args['author'] = get_current_user_id();
		}
		return $args;
	}

	/** Status tabs with counts limited to the owner's own invitations. */
	public static function filter_views( $views ) {
		if ( self::is_manager() ) {
			return $views;
		}
		$uid    = get_current_user_id();
		$base   = admin_url( 'edit.php?post_type=' . UDB_POST_TYPE );
		$labels = array(
			'publish' => __( 'Terbit', 'undangan-digital-bali' ),
			'draft'   => __( 'Draf', 'undangan-digital-bali' ),
			'pending' => __( 'Menunggu', 'undangan-digital-bali' ),
			'trash'   => __( 'Sampah', 'undangan-digital-bali' ),
		);
		$current = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
		$total   = self::count_for_user( $uid, array( 'publish', 'draft', 'pending', 'future', 'private' ) );
		$out     = array(
			'all' => sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( $base ),
				'all' === $current ? ' class="current"' : '',
				esc_html__( 'Semua', 'undangan-digital-bali' ),
				$total
			),
		);
		foreach ( $labels as $status => $label ) {
			$n = self::count_for_user( $uid, array( $status ) );
			if ( ! $n ) {
				continue;
			}
			$out[ $status ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( add_query_arg( 'post_status', $status, $base ) ),
				$status === $current ? ' class="current"' : '',
				esc_html( $label ),
				$n
			);
		}
		return $out;
	}

	public static function count_for_user( $user_id, $statuses ) {
		$q = new WP_Query(
			array(
				'post_type'      => UDB_POST_TYPE,
				'author'         => $user_id,
				'post_status'    => $statuses,
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => false,
			)
		);
		return (int) $q->found_posts;
	}

	/** Maximum number of invitations per owner (0 = unlimited). */
	public static function enforce_limit() {
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification
		if ( UDB_POST_TYPE !== $type || self::is_manager() ) {
			return;
		}
		$limit = (int) UDB_Settings::get( 'max_per_user', 0 );
		if ( $limit <= 0 ) {
			return;
		}
		$count = self::count_for_user( get_current_user_id(), array( 'publish', 'draft', 'pending', 'future', 'private' ) );
		if ( $count >= $limit ) {
			wp_die(
				sprintf(
					/* translators: %d: limit */
					esc_html__( 'Batas jumlah undangan untuk akun Anda adalah %d. Hapus undangan lama atau hubungi admin.', 'undangan-digital-bali' ),
					(int) $limit
				) . '<p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . UDB_POST_TYPE ) ) . '">' . esc_html__( 'Kembali ke daftar undangan', 'undangan-digital-bali' ) . '</a></p>',
				esc_html__( 'Batas undangan tercapai', 'undangan-digital-bali' ),
				array( 'response' => 403 )
			);
		}
	}

	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User && $user->has_cap( 'edit_udb_undangans' ) && ! $user->has_cap( 'edit_posts' ) ) {
			return (int) UDB_Settings::get( 'portal_only', 1 ) ? UDB_Portal::url( '' ) : admin_url( 'edit.php?post_type=' . UDB_POST_TYPE );
		}
		return $redirect_to;
	}

	public static function dashboard_redirect() {
		if ( self::is_owner_only() ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . UDB_POST_TYPE ) );
			exit;
		}
	}

	/** Owners get a clean menu: Undangan, Media, Profil. */
	public static function simplify_menu() {
		if ( ! self::is_owner_only() ) {
			return;
		}
		remove_menu_page( 'index.php' );
		remove_menu_page( 'edit-comments.php' );
		remove_menu_page( 'tools.php' );
	}

	public static function admin_bar( $show ) {
		return self::is_owner_only() ? false : $show;
	}
}
