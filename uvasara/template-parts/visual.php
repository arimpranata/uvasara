<?php
/**
 * Ilustrasi fitur (HTML + CSS, tanpa foto): kamera, rab, editor, reseller, addon.
 * Pemakaian: get_template_part( 'template-parts/visual', null, array( 'v' => 'kamera' ) ).
 *
 * @package uvasara
 */

$v     = isset( $args['v'] ) ? $args['v'] : '';
$photo = function ( $type, $fallback ) {
	return class_exists( 'UDB_Types_Acara' ) ? UDB_Types_Acara::image_url( $type ) : uvasara_img( $fallback );
};
$rp    = function ( $n ) {
	return 'Rp' . number_format( (int) $n, 0, ',', '.' );
};
$cam_open   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13" r="4"/></svg>';
$cam_closed = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><path d="M3 3l18 18"/></svg>';
$lock       = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>';

switch ( $v ) :
	case 'kamera':
		$shots = function_exists( 'uvk_opt' ) ? (int) uvk_opt( 'shots' ) : 15;
		$pics  = array( 'reuni', 'ulang-tahun', 'wiwaha', 'graduation', 'exhibition', 'otonan' );
		?>
		<div class="vz vz-kamera" aria-hidden="true">
			<div class="vz-phone vz-phone--closed">
				<div class="vz-phone__screen">
					<span class="vz-state vz-state--off"><?php echo $cam_closed; // phpcs:ignore ?></span>
					<strong><?php esc_html_e( 'Kamera tertutup', 'uvasara' ); ?></strong>
					<small><?php echo $lock; // phpcs:ignore ?> <?php esc_html_e( 'Dibuka 12 Des · 18.00 WITA', 'uvasara' ); ?></small>
				</div>
				<p class="vz-cap">1 · <?php esc_html_e( 'Terkunci sampai jam acara', 'uvasara' ); ?></p>
			</div>
			<div class="vz-phone vz-phone--open">
				<div class="vz-phone__screen" style="background-image:url(<?php echo esc_url( $photo( 'reuni', 'ragam-modern' ) ); ?>)">
					<span class="vz-cam-top"><span class="vz-state vz-state--on"><?php echo $cam_open; // phpcs:ignore ?></span><b>3 / <?php echo (int) $shots; ?></b></span>
					<span class="vz-frame"></span>
					<span class="vz-filters"><i class="is-on"><?php esc_html_e( 'Prada', 'uvasara' ); ?></i><i><?php esc_html_e( 'Senja', 'uvasara' ); ?></i><i><?php esc_html_e( 'Kopi', 'uvasara' ); ?></i><i><?php esc_html_e( 'Sawah', 'uvasara' ); ?></i></span>
					<span class="vz-shutter"></span>
				</div>
				<p class="vz-cap">2 · <?php esc_html_e( 'Tamu memotret + filter film', 'uvasara' ); ?></p>
			</div>
			<div class="vz-phone vz-phone--galeri">
				<div class="vz-phone__screen">
					<strong class="vz-galeri__title"><?php esc_html_e( 'Galeri Tamu', 'uvasara' ); ?></strong>
					<span class="vz-galeri">
						<?php foreach ( $pics as $i => $p ) : ?>
							<i style="background-image:url(<?php echo esc_url( $photo( $p, 'ragam-bali' ) ); ?>);--r:<?php echo (int) ( ( $i % 3 ) - 1 ) * 3; ?>deg"></i>
						<?php endforeach; ?>
					</span>
					<small>⤓ <?php esc_html_e( 'Unduh semua (.zip)', 'uvasara' ); ?></small>
				</div>
				<p class="vz-cap">3 · <?php esc_html_e( 'Terkumpul di galeri undangan', 'uvasara' ); ?></p>
			</div>
		</div>
		<?php
		break;

	case 'rab':
		$rows = array(
			array( __( 'Banten & Upakara', 'uvasara' ), 18000000, 'lunas', '#8e6730' ),
			array( __( 'Catering 400 pax', 'uvasara' ), 30000000, 'dp', '#c47d66' ),
			array( __( 'Dekorasi & tenda', 'uvasara' ), 15000000, 'dp', '#9ba48c' ),
			array( __( 'Busana & rias', 'uvasara' ), 9000000, 'lunas', '#d9b885' ),
			array( __( 'Dokumentasi', 'uvasara' ), 8000000, 'belum', '#6b5c50' ),
			array( __( 'Lain-lain', 'uvasara' ), 5000000, 'belum', '#e5cdb6' ),
		);
		$total = array_sum( wp_list_pluck( $rows, 1 ) );
		$stops = array();
		$acc   = 0;
		foreach ( $rows as $r ) {
			$from    = $acc;
			$acc    += $r[1] / $total * 100;
			$stops[] = $r[3] . ' ' . round( $from, 2 ) . '% ' . round( $acc, 2 ) . '%';
		}
		$status = array( 'lunas' => __( 'Lunas', 'uvasara' ), 'dp' => __( 'DP', 'uvasara' ), 'belum' => __( 'Belum', 'uvasara' ) );
		?>
		<div class="vz vz-rab" aria-hidden="true">
			<div class="vz-rab__top">
				<div class="vz-donut" style="background:conic-gradient(<?php echo esc_attr( implode( ',', $stops ) ); ?>)"><span><small><?php esc_html_e( 'Total', 'uvasara' ); ?></small><b><?php echo esc_html( $rp( $total ) ); ?></b></span></div>
				<div class="vz-rab__sum">
					<p class="vz-kicker"><?php esc_html_e( 'RAB Pernikahan Bali', 'uvasara' ); ?></p>
					<p class="vz-rab__paid"><b>62%</b> <?php esc_html_e( 'sudah dibayar', 'uvasara' ); ?></p>
					<span class="vz-bar"><i style="width:62%"></i></span>
					<p class="vz-rab__meta"><?php esc_html_e( 'Sisa anggaran', 'uvasara' ); ?> <b><?php echo esc_html( $rp( $total * 0.38 ) ); ?></b></p>
				</div>
			</div>
			<table class="vz-table">
				<thead><tr><th><?php esc_html_e( 'Kategori', 'uvasara' ); ?></th><th><?php esc_html_e( 'Anggaran', 'uvasara' ); ?></th><th><?php esc_html_e( 'Status', 'uvasara' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr><td><i style="background:<?php echo esc_attr( $r[3] ); ?>"></i><?php echo esc_html( $r[0] ); ?></td><td><?php echo esc_html( $rp( $r[1] ) ); ?></td><td><span class="vz-pill vz-pill--<?php echo esc_attr( $r[2] ); ?>"><?php echo esc_html( $status[ $r[2] ] ); ?></span></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<ul class="vz-check">
				<li class="is-done"><?php esc_html_e( 'Tentukan dewasa ayu', 'uvasara' ); ?></li>
				<li class="is-done"><?php esc_html_e( 'Pesan banten', 'uvasara' ); ?></li>
				<li><?php esc_html_e( 'Sebar undangan', 'uvasara' ); ?></li>
			</ul>
		</div>
		<?php
		break;

	case 'editor':
		?>
		<div class="vz vz-editor" aria-hidden="true">
			<div class="vz-win">
				<div class="vz-win__bar"><i></i><i></i><i></i><span><?php esc_html_e( 'Editor undangan', 'uvasara' ); ?></span><b><?php esc_html_e( 'Publikasikan', 'uvasara' ); ?></b></div>
				<div class="vz-win__body">
					<div class="vz-form">
						<span class="vz-tabs"><i class="is-on"><?php esc_html_e( 'Sampul', 'uvasara' ); ?></i><i><?php esc_html_e( 'Acara', 'uvasara' ); ?></i><i><?php esc_html_e( 'Lokasi', 'uvasara' ); ?></i><i><?php esc_html_e( 'Galeri', 'uvasara' ); ?></i></span>
						<label><?php esc_html_e( 'Nama mempelai', 'uvasara' ); ?><span class="vz-input is-typing">Gede &amp; Ayu</span></label>
						<label><?php esc_html_e( 'Tanggal acara', 'uvasara' ); ?><span class="vz-input">12 Desember 2026</span></label>
						<label><?php esc_html_e( 'Gaya desain', 'uvasara' ); ?><span class="vz-swatches"><i style="--c:#5b1f2a"></i><i class="is-on" style="--c:#8e6730"></i><i style="--c:#1f3a68"></i><i style="--c:#1d7874"></i></span></label>
						<label><?php esc_html_e( 'Foto sampul', 'uvasara' ); ?><span class="vz-upload">+ <?php esc_html_e( 'Pilih foto', 'uvasara' ); ?></span></label>
					</div>
					<div class="vz-preview">
						<span class="vz-live"><i></i><?php esc_html_e( 'Pratinjau langsung', 'uvasara' ); ?></span>
						<div class="vz-mini" style="background-image:url(<?php echo esc_url( $photo( 'wiwaha', 'pasangan-1' ) ); ?>)">
							<small><?php esc_html_e( 'Pawiwahan', 'uvasara' ); ?></small>
							<b>Gede &amp; Ayu</b>
							<span><?php esc_html_e( 'Buka Undangan', 'uvasara' ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		break;

	case 'reseller':
		$rate  = class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30;
		$gold  = class_exists( 'UDB_Paket' ) ? (int) UDB_Paket::all()['gold']['harga'] : 599000;
		?>
		<div class="vz vz-reseller" aria-hidden="true">
			<div class="vz-card">
				<p class="vz-kicker"><?php esc_html_e( 'Tautan mitra Anda', 'uvasara' ); ?></p>
				<span class="vz-link">uvasara.com/?ref=KOMANG7Q <b><?php esc_html_e( 'Salin', 'uvasara' ); ?></b></span>
				<div class="vz-stats">
					<span><b>128</b><?php esc_html_e( 'Kunjungan', 'uvasara' ); ?></span>
					<span><b>14</b><?php esc_html_e( 'Pendaftar', 'uvasara' ); ?></span>
					<span><b><?php echo esc_html( $rp( $gold * $rate / 100 * 6 ) ); ?></b><?php esc_html_e( 'Komisi', 'uvasara' ); ?></span>
				</div>
			</div>
			<ul class="vz-feed">
				<li><span>Wa*** Pe***</span><em><?php esc_html_e( 'Gold', 'uvasara' ); ?></em><b>+<?php echo esc_html( $rp( $gold * $rate / 100 ) ); ?></b></li>
				<li><span><?php esc_html_e( 'Pesanan Anda (klien)', 'uvasara' ); ?></span><em><?php esc_html_e( 'Silver', 'uvasara' ); ?></em><b>+<?php echo esc_html( $rp( 299000 * $rate / 100 ) ); ?></b></li>
				<li><span>Ad*** Ma***</span><em><?php esc_html_e( 'Add-on', 'uvasara' ); ?></em><b>+<?php echo esc_html( $rp( $gold * 0.7 * $rate / 100 ) ); ?></b></li>
			</ul>
			<span class="vz-badge"><?php echo esc_html( sprintf( __( 'Komisi %d%%', 'uvasara' ), $rate ) ); ?></span>
		</div>
		<?php
		break;

	case 'addon':
		$disc = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::addon_rate() : 30;
		$gold = class_exists( 'UDB_Paket' ) ? (int) UDB_Paket::all()['gold']['harga'] : 599000;
		$add  = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::price( 'gold', 'addon' ) : (int) round( $gold * ( 100 - $disc ) / 100 );
		?>
		<div class="vz vz-addon" aria-hidden="true">
			<div class="vz-inv" style="background-image:url(<?php echo esc_url( $photo( 'wiwaha', 'pasangan-1' ) ); ?>)"><small><?php esc_html_e( 'Undangan 1', 'uvasara' ); ?></small><b><?php esc_html_e( 'Pawiwahan', 'uvasara' ); ?></b><span><?php esc_html_e( 'Gold', 'uvasara' ); ?> · <?php echo esc_html( $rp( $gold ) ); ?></span></div>
			<span class="vz-plus">+</span>
			<div class="vz-inv vz-inv--add" style="background-image:url(<?php echo esc_url( $photo( 'otonan', 'ragam-bali' ) ); ?>)"><small><?php esc_html_e( 'Undangan 2 · add-on', 'uvasara' ); ?></small><b><?php esc_html_e( 'Otonan', 'uvasara' ); ?></b><span><s><?php echo esc_html( $rp( $gold ) ); ?></s> <?php echo esc_html( $rp( $add ) ); ?></span><em><?php echo esc_html( sprintf( __( 'Hemat %d%%', 'uvasara' ), $disc ) ); ?></em></div>
		</div>
		<?php
		break;
endswitch;
