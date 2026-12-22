<?php
/**
 * Plugin Name: Uvasara Kamera Tamu
 * Description: Setiap undangan digital mendapat QR. Tamu yang memindainya bisa memotret 15 foto dari ponsel selama acara berlangsung; foto langsung tampil sebagai galeri di halaman undangan. Terhubung otomatis dengan plugin Undangan Digital Bali, dan bisa dipakai untuk jenis konten undangan lain.
 * Version:     3.3.3
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author:      Uvasara
 * License:     GPL-2.0-or-later
 * Text Domain: uvasara-kamera
 *
 * @package uvasara-kamera
 */

defined( 'ABSPATH' ) || exit;

// Adsterra Kamera Tamu (nama lama plugin ini) masih aktif: tunggu sampai dinonaktifkan,
// agar tab editor, rute kamera & galeri tidak tampil dobel. Datanya dipindah setelah itu.
if ( defined( 'AKT_VERSION' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-warning"><p><strong>Uvasara Kamera Tamu</strong> menggantikan <strong>Adsterra Kamera Tamu</strong>. Nonaktifkan Adsterra Kamera Tamu; foto, QR, dan pengaturannya akan dipindahkan otomatis. Setelah itu Adsterra Kamera Tamu boleh dihapus.</p></div>';
	} );
	return;
}

define( 'UVK_VERSION', '3.3.3' );
define( 'UVK_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-uvasara-updater.php';
Uvasara_Updater_V1::register( array( 'slug' => 'uvasara-kamera-tamu', 'type' => 'plugin', 'version' => UVK_VERSION, 'file' => plugin_basename( __FILE__ ) ) );
define( 'UVK_DIR', plugin_dir_path( __FILE__ ) );
define( 'UVK_URL', plugin_dir_url( __FILE__ ) );

require UVK_DIR . 'includes/install.php';
require UVK_DIR . 'includes/settings.php';
require UVK_DIR . 'includes/invitation.php';
require UVK_DIR . 'includes/rest.php';
require UVK_DIR . 'includes/camera-page.php';
require UVK_DIR . 'includes/gallery.php';
require UVK_DIR . 'includes/admin.php';
require UVK_DIR . 'includes/manage.php';
require UVK_DIR . 'includes/udb.php';

register_activation_hook( __FILE__, 'uvk_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
