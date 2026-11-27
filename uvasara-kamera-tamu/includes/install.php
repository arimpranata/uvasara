<?php
/**
 * Tabel database: tamu & foto.
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

const UVK_DB_VERSION = '1';

function uvk_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'uvk_' . $name;
}

function uvk_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();

	dbDelta( 'CREATE TABLE ' . uvk_table( 'tamu' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		token char(32) NOT NULL,
		nama varchar(80) NOT NULL,
		dibuat datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY token (token),
		KEY post_id (post_id)
	) $charset;" );

	dbDelta( 'CREATE TABLE ' . uvk_table( 'foto' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		tamu_id bigint(20) unsigned NOT NULL,
		attachment_id bigint(20) unsigned NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'tampil',
		dibuat datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY post_status (post_id, status),
		KEY tamu_id (tamu_id)
	) $charset;" );

	update_option( 'uvk_db_version', UVK_DB_VERSION );
}

/**
 * Sekali jalan: pindahkan data Adsterra Kamera Tamu (prefix akt_) ke Uvasara Kamera Tamu (uvk_).
 * Tabel tamu & foto, pengaturan, kunci QR (agar QR yang sudah tercetak tetap berlaku),
 * jadwal & tulisan bingkai per undangan, serta penanda tamu pada foto.
 */
function uvk_migrate_from_akt() {
	if ( get_option( 'uvk_migrated_from_akt' ) ) {
		return;
	}
	global $wpdb;
	$exists = function ( $table ) use ( $wpdb ) {
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	};
	// Salin isi tabel lama ke tabel baru (ID tetap sama). Menyalin, bukan mengganti nama tabel,
	// agar berjalan di semua basis data; tabel lama dibiarkan sebagai cadangan.
	uvk_install_tables();
	$columns = array(
		'tamu' => 'id, post_id, token, nama, dibuat',
		'foto' => 'id, post_id, tamu_id, attachment_id, status, dibuat',
	);
	foreach ( $columns as $name => $cols ) {
		$old = $wpdb->prefix . 'akt_' . $name;
		$new = $wpdb->prefix . 'uvk_' . $name;
		if ( ! $exists( $old ) || (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$new`" ) ) { // phpcs:ignore
			continue; // Tidak ada data lama, atau tabel baru sudah berisi data Uvasara.
		}
		$wpdb->query( "INSERT INTO `$new` ( $cols ) SELECT $cols FROM `$old`" ); // phpcs:ignore
	}

	$settings = get_option( 'akt_settings' );
	if ( is_array( $settings ) && false === get_option( 'uvk_settings' ) ) {
		update_option( 'uvk_settings', $settings );
	}
	$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = CONCAT( '_uvk_', SUBSTRING( meta_key, 6 ) ) WHERE meta_key LIKE '\\_akt\\_%'" ); // phpcs:ignore

	update_option( 'uvk_migrated_from_akt', 1 );
}

function uvk_activate() {
	uvk_migrate_from_akt();
	uvk_install_tables();
	uvk_register_rewrite();
	flush_rewrite_rules();
}

// Jaga tabel tetap ada setelah pembaruan plugin.
add_action( 'plugins_loaded', function () {
	uvk_migrate_from_akt();
	if ( get_option( 'uvk_db_version' ) !== UVK_DB_VERSION ) {
		uvk_install_tables();
	}
} );

// Hapus baris foto bila lampirannya dihapus dari Media.
add_action( 'delete_attachment', function ( $attachment_id ) {
	global $wpdb;
	$wpdb->delete( uvk_table( 'foto' ), array( 'attachment_id' => (int) $attachment_id ), array( '%d' ) );
} );
