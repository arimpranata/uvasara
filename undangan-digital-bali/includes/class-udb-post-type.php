<?php
/**
 * Custom post type, capabilities and the "Pemilik Undangan" role.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Post_Type {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade_caps' ) );
	}

	/** Capabilities for full managers (administrators). */
	public static function all_caps() {
		return array(
			'edit_udb_undangans',
			'edit_others_udb_undangans',
			'edit_private_udb_undangans',
			'edit_published_udb_undangans',
			'publish_udb_undangans',
			'read_private_udb_undangans',
			'delete_udb_undangans',
			'delete_others_udb_undangans',
			'delete_private_udb_undangans',
			'delete_published_udb_undangans',
		);
	}

	/** Capabilities for owners: only their own invitations. */
	public static function owner_caps() {
		return array(
			'read'                           => true,
			'upload_files'                   => true,
			'edit_udb_undangans'             => true,
			'edit_published_udb_undangans'   => true,
			'publish_udb_undangans'          => true,
			'delete_udb_undangans'           => true,
			'delete_published_udb_undangans' => true,
		);
	}

	public static function register() {
		$slug = UDB_Settings::get( 'slug', 'undangan' );

		register_post_type(
			UDB_POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Undangan', 'undangan-digital-bali' ),
					'singular_name'      => __( 'Undangan', 'undangan-digital-bali' ),
					'menu_name'          => __( 'Undangan', 'undangan-digital-bali' ),
					'all_items'          => __( 'Semua Undangan', 'undangan-digital-bali' ),
					'add_new'            => __( 'Buat Undangan', 'undangan-digital-bali' ),
					'add_new_item'       => __( 'Buat Undangan Baru', 'undangan-digital-bali' ),
					'edit_item'          => __( 'Edit Undangan', 'undangan-digital-bali' ),
					'new_item'           => __( 'Undangan Baru', 'undangan-digital-bali' ),
					'view_item'          => __( 'Lihat Undangan', 'undangan-digital-bali' ),
					'search_items'       => __( 'Cari Undangan', 'undangan-digital-bali' ),
					'not_found'          => __( 'Belum ada undangan.', 'undangan-digital-bali' ),
					'not_found_in_trash' => __( 'Tidak ada undangan di tempat sampah.', 'undangan-digital-bali' ),
					'item_published'     => __( 'Undangan dipublikasikan.', 'undangan-digital-bali' ),
					'item_updated'       => __( 'Undangan diperbarui.', 'undangan-digital-bali' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'exclude_from_search' => true,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false, // Classic screen with our own editor.
				'has_archive'         => false,
				'menu_icon'           => 'dashicons-email-alt',
				'menu_position'       => 25,
				'supports'            => array( 'title', 'author' ),
				'rewrite'             => array(
					'slug'       => sanitize_title( $slug ),
					'with_front' => false,
				),
				'capability_type'     => array( 'udb_undangan', 'udb_undangans' ),
				'map_meta_cap'        => true,
			)
		);
	}

	public static function add_caps() {
		add_role( UDB_ROLE, __( 'Pemilik Undangan', 'undangan-digital-bali' ), self::owner_caps() );

		$managers = apply_filters( 'udb_manager_roles', array( 'administrator' ) );
		foreach ( $managers as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				foreach ( self::all_caps() as $cap ) {
					$role->add_cap( $cap );
				}
			}
		}
		update_option( 'udb_caps_version', UDB_VERSION );
	}

	public static function remove_caps() {
		remove_role( UDB_ROLE );
		foreach ( wp_roles()->role_objects as $role ) {
			foreach ( self::all_caps() as $cap ) {
				$role->remove_cap( $cap );
			}
		}
		delete_option( 'udb_caps_version' );
	}

	/** Re-apply caps after plugin updates. */
	public static function maybe_upgrade_caps() {
		if ( get_option( 'udb_caps_version' ) !== UDB_VERSION ) {
			self::add_caps();
			flush_rewrite_rules(); // New portal routes after an update.
		}
	}

	public static function activate() {
		self::add_caps();
		self::register();
		UDB_Portal::rewrite();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}
}
