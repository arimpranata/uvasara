<?php
/**
 * Uvasara — functions.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

define( 'UVASARA_VERSION', '1.19.0' );
define( 'UVASARA_DIR', get_template_directory() );
define( 'UVASARA_URI', get_template_directory_uri() );

require UVASARA_DIR . '/inc/setup.php';
require UVASARA_DIR . '/inc/template-tags.php';
require UVASARA_DIR . '/inc/customizer.php';
require UVASARA_DIR . '/inc/content-types.php';
require UVASARA_DIR . '/inc/album.php';
require UVASARA_DIR . '/inc/seo.php';
require UVASARA_DIR . '/inc/blog.php';
require UVASARA_DIR . '/inc/cache.php';
require UVASARA_DIR . '/inc/images.php';
require UVASARA_DIR . '/inc/mitra.php';
require UVASARA_DIR . '/inc/kerja-sama.php';
require UVASARA_DIR . '/inc/class-uvasara-updater.php';
Uvasara_Updater_V2::register( array( 'slug' => 'uvasara', 'type' => 'theme', 'version' => UVASARA_VERSION ) );
