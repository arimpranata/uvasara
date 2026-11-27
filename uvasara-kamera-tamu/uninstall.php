<?php
/**
 * Hapus tabel & pengaturan saat plugin dihapus. Foto di Media tetap ada.
 *
 * @package uvasara-kamera
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}uvk_foto, {$wpdb->prefix}uvk_tamu" ); // phpcs:ignore
delete_option( 'uvk_settings' );
delete_option( 'uvk_db_version' );
delete_post_meta_by_key( '_uvk_kunci' );
