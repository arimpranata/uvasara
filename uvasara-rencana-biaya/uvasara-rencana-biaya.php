<?php
/**
 * Plugin Name: Uvasara RAB Pernikahan
 * Description: Template costing pernikahan Bali: anggaran & distribusi biaya, vendor, Kalender Dewasa Ayu (wuku & wewaran dihitung otomatis), cashback vendor partner, dan checklist 12 bulan. Terhubung dengan tema Uvasara, Undangan Digital Bali, dan Uvasara Kamera Tamu.
 * Version:     1.4.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author:      Uvasara
 * License:     GPL-2.0-or-later
 * Text Domain: uvasara-biaya
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

define( 'UVC_VERSION', '1.4.1' );
define( 'UVC_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-uvasara-updater.php';
Uvasara_Updater_V1::register( array( 'slug' => 'uvasara-rencana-biaya', 'type' => 'plugin', 'version' => UVC_VERSION, 'file' => plugin_basename( __FILE__ ) ) );
define( 'UVC_DIR', plugin_dir_path( __FILE__ ) );
define( 'UVC_URL', plugin_dir_url( __FILE__ ) );

require UVC_DIR . 'includes/pawukon.php';
require UVC_DIR . 'includes/data.php';
require UVC_DIR . 'includes/post-types.php';
require UVC_DIR . 'includes/plan.php';
require UVC_DIR . 'includes/rest.php';
require UVC_DIR . 'includes/app.php';
require UVC_DIR . 'includes/admin.php';
require UVC_DIR . 'includes/integrations.php';

register_activation_hook( __FILE__, 'uvc_activate' );
