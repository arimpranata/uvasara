<?php
/**
 * Plugin Name: Uvasara Studio Tema
 * Description: Studio khusus administrator untuk mengembangkan tema undangan secara manual (CSS, HTML, JS) dengan pratinjau langsung, tetap memakai semua isian undangan dari Undangan Digital Bali. Tema yang diterbitkan langsung muncul sebagai pilihan "Gaya desain" bagi pemilik undangan.
 * Version:     1.0.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: undangan-digital-bali
 * Author:      Uvasara
 * License:     GPL-2.0-or-later
 * Text Domain: uvasara-studio
 *
 * @package UvasaraStudio
 */

defined( 'ABSPATH' ) || exit;

define( 'UVS_VERSION', '1.0.2' );
define( 'UVS_DIR', plugin_dir_path( __FILE__ ) );
define( 'UVS_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-uvasara-updater.php';
Uvasara_Updater_V1::register( array( 'slug' => 'uvasara-studio-tema', 'type' => 'plugin', 'version' => UVS_VERSION, 'file' => plugin_basename( __FILE__ ) ) );

require_once UVS_DIR . 'includes/class-uvs-tema.php';
require_once UVS_DIR . 'includes/class-uvs-engine.php';
require_once UVS_DIR . 'includes/class-uvs-render.php';
require_once UVS_DIR . 'includes/starters.php';
require_once UVS_DIR . 'includes/class-uvs-admin.php';

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'UDB_Schema' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-warning"><p>' . esc_html__( 'Uvasara Studio Tema membutuhkan plugin Undangan Digital Bali (versi 2.7.0 atau lebih baru) yang aktif.', 'uvasara-studio' ) . '</p></div>';
				}
			);
			return;
		}
		UVS_Tema::init();
		UVS_Admin::init();
	}
);
