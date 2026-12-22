<?php
/**
 * Plugin Name:       Undangan Digital Bali
 * Description:       Undangan digital beranimasi (Wiwaha, Ulang Tahun, Mepandes, Rapat) dengan portal pengguna: daftar, masuk (email, Google, Facebook, Apple), dashboard, editor dengan pratinjau langsung, dan publikasi.
 * Version:           2.11.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Undangan Digital Bali
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       undangan-digital-bali
 */

defined( 'ABSPATH' ) || exit;

define( 'UDB_VERSION', '2.11.0' );
define( 'UDB_FILE', __FILE__ );
define( 'UDB_DIR', plugin_dir_path( __FILE__ ) );
define( 'UDB_URL', plugin_dir_url( __FILE__ ) );
define( 'UDB_POST_TYPE', 'udb_undangan' );

require_once __DIR__ . '/includes/class-uvasara-updater.php';
Uvasara_Updater_V2::register( array( 'slug' => 'undangan-digital-bali', 'type' => 'plugin', 'version' => UDB_VERSION, 'file' => plugin_basename( __FILE__ ) ) );
define( 'UDB_ROLE', 'udb_owner' );

require_once UDB_DIR . 'includes/class-udb-types.php';
require_once UDB_DIR . 'includes/class-udb-types-acara.php';
require_once UDB_DIR . 'includes/class-udb-schema.php';
require_once UDB_DIR . 'includes/class-udb-form.php';
require_once UDB_DIR . 'includes/class-udb-post-type.php';
require_once UDB_DIR . 'includes/class-udb-access.php';
require_once UDB_DIR . 'includes/class-udb-admin.php';
require_once UDB_DIR . 'includes/class-udb-settings.php';
require_once UDB_DIR . 'includes/class-udb-paket.php';
require_once UDB_DIR . 'includes/class-udb-tamu.php';
require_once UDB_DIR . 'includes/class-udb-bayar.php';
require_once UDB_DIR . 'includes/class-udb-mitra.php';
require_once UDB_DIR . 'includes/class-udb-voucher.php';
require_once UDB_DIR . 'includes/class-udb-promo.php';
require_once UDB_DIR . 'includes/class-udb-leads.php';
require_once UDB_DIR . 'includes/class-udb-dasbor.php';
require_once UDB_DIR . 'includes/class-udb-galeri.php';
require_once UDB_DIR . 'includes/class-udb-frontend.php';
require_once UDB_DIR . 'includes/class-udb-portal.php';
require_once UDB_DIR . 'includes/class-udb-auth.php';
require_once UDB_DIR . 'includes/class-udb-oauth.php';

register_activation_hook( __FILE__, array( 'UDB_Post_Type', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'UDB_Post_Type', 'deactivate' ) );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'udb_bayar_harian' );
	wp_unschedule_hook( 'udb_promo_berubah' );
} );

add_action(
	'plugins_loaded',
	function () {
		UDB_Post_Type::init();
		UDB_Access::init();
		UDB_Admin::init();
		UDB_Settings::init();
		UDB_Frontend::init();
		UDB_Portal::init();
	}
);
