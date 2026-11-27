<?php
/**
 * Uninstall: removes the role, capabilities and settings.
 * Invitations (posts) and uploaded media are kept so nothing is lost by accident.
 *
 * @package UndanganDigitalBali
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$udb_caps = array(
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

remove_role( 'udb_owner' );
foreach ( wp_roles()->role_objects as $udb_role ) {
	foreach ( $udb_caps as $udb_cap ) {
		$udb_role->remove_cap( $udb_cap );
	}
}
delete_option( 'udb_settings' );
delete_option( 'udb_caps_version' );
delete_option( 'udb_flush_rewrite' );
