<?php
/**
 * Portal Undangan Digital Bali: /akun/biaya/ dan /akun/biaya/{id}/.
 *
 * @package uvasara-biaya
 *
 * @var array $udb_vars
 */

defined( 'ABSPATH' ) || exit;

echo uvc_app_html( 'portal', ! empty( $udb_vars['rencana'] ) ? (int) $udb_vars['rencana'] : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput
