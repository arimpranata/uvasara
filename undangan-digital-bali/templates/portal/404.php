<?php
/**
 * Not found.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="pt-empty">
	<h1 class="pt-h1"><?php echo esc_html( $udb_title ); ?></h1>
	<p><?php esc_html_e( 'Halaman atau undangan yang Anda cari tidak ada, atau bukan milik akun Anda.', 'undangan-digital-bali' ); ?></p>
	<a class="pt-btn pt-btn--primary" href="<?php echo esc_url( UDB_Portal::url( '' ) ); ?>"><?php esc_html_e( 'Ke dashboard', 'undangan-digital-bali' ); ?></a>
</section>
