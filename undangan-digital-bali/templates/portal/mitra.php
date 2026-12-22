<?php
/**
 * Program Reseller di portal.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_m      = $udb_vars['mitra'];
$udb_status = $udb_m ? ( $udb_m['status'] ?? 'aktif' ) : '';
$udb_rate   = UDB_Mitra::rate();
$udb_priv   = get_privacy_policy_url();
$udb_v      = function ( $k ) use ( $udb_m ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- mengisi ulang formulir.
	return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ( $udb_m[ $k ] ?? '' );
};
$udb_bank_fields = function () use ( $udb_v ) {
	?>
	<div class="pt-row">
		<label class="pt-field"><span><?php esc_html_e( 'Nama bank', 'undangan-digital-bali' ); ?></span><input type="text" name="bank" maxlength="40" required value="<?php echo esc_attr( $udb_v( 'bank' ) ); ?>" placeholder="BCA"></label>
		<label class="pt-field"><span><?php esc_html_e( 'Nomor rekening', 'undangan-digital-bali' ); ?></span><input type="text" name="nomor" inputmode="numeric" maxlength="30" required value="<?php echo esc_attr( $udb_v( 'nomor' ) ); ?>"></label>
	</div>
	<div class="pt-row">
		<label class="pt-field"><span><?php esc_html_e( 'Nama pemilik rekening', 'undangan-digital-bali' ); ?></span><input type="text" name="nama" maxlength="100" required value="<?php echo esc_attr( $udb_v( 'nama' ) ); ?>"></label>
		<label class="pt-field"><span><?php esc_html_e( 'WhatsApp (opsional)', 'undangan-digital-bali' ); ?></span><input type="tel" name="wa" maxlength="20" value="<?php echo esc_attr( $udb_v( 'wa' ) ); ?>"></label>
	</div>
	<?php
};
?>
<section class="pt-hero">
	<div>
		<p class="pt-kicker"><?php esc_html_e( 'Program Reseller', 'undangan-digital-bali' ); ?></p>
		<h1 class="pt-h1"><?php echo esc_html( sprintf( __( 'Dapatkan komisi %d%%', 'undangan-digital-bali' ), $udb_rate ) ); ?></h1>
		<p class="pt-lead"><?php esc_html_e( 'Jual undangan Uvasara ke klien Anda atau bagikan tautan Anda. Anda mendapat komisi dari setiap pembayaran paket dan add-on oleh orang yang mendaftar lewat tautan itu, juga dari pesanan yang Anda bayar sendiri untuk klien.', 'undangan-digital-bali' ); ?> <?php if ( UDB_Mitra::excluded() ) { echo esc_html( sprintf( __( 'Paket %s tidak menghasilkan komisi.', 'undangan-digital-bali' ), UDB_Mitra::excluded() ) ); } ?></p>
	</div>
</section>

<?php if ( 'aktif' === $udb_status ) : ?>
	<?php
	$udb_link = UDB_Mitra::link( $udb_m['kode'] );
	$udb_tot  = UDB_Mitra::totals( get_current_user_id() );
	$udb_rows = UDB_Mitra::rows( get_current_user_id() );
	$udb_all  = UDB_Paket::all();
	?>
	<section class="pt-pay__card">
		<h2><?php esc_html_e( 'Tautan reseller Anda', 'undangan-digital-bali' ); ?></h2>
		<div class="ed__share pt-share">
			<input type="text" readonly value="<?php echo esc_attr( $udb_link ); ?>" aria-label="<?php esc_attr_e( 'Tautan reseller', 'undangan-digital-bali' ); ?>">
			<button type="button" class="pt-btn pt-btn--sm" data-copy="<?php echo esc_attr( $udb_link ); ?>"><?php esc_html_e( 'Salin tautan', 'undangan-digital-bali' ); ?></button>
		</div>
		<p class="pt-hint"><?php echo esc_html( sprintf( __( 'Kode: %1$s. Bisa juga diketik di kolom "Kode reseller" saat daftar. Rujukan berlaku %2$d hari sejak tautan dibuka.', 'undangan-digital-bali' ), $udb_m['kode'], UDB_Mitra::COOKIE_DAYS ) ); ?></p>
	</section>

	<div class="udb-stats">
		<div><strong><?php echo (int) get_user_meta( get_current_user_id(), UDB_Mitra::CLICK_META, true ); ?></strong><span><?php esc_html_e( 'Kunjungan lewat tautan', 'undangan-digital-bali' ); ?></span></div>
		<div><strong><?php echo (int) UDB_Mitra::referrals( get_current_user_id() ); ?></strong><span><?php esc_html_e( 'Pendaftar', 'undangan-digital-bali' ); ?></span></div>
		<div><strong><?php echo esc_html( UDB_Paket::rupiah( $udb_tot['tertunda'] ) ); ?></strong><span><?php esc_html_e( 'Komisi menunggu dibayar', 'undangan-digital-bali' ); ?></span></div>
		<div><strong><?php echo esc_html( UDB_Paket::rupiah( $udb_tot['dibayar'] ) ); ?></strong><span><?php esc_html_e( 'Komisi sudah dibayar', 'undangan-digital-bali' ); ?></span></div>
	</div>

	<h2 class="udb-subtitle"><?php esc_html_e( 'Riwayat komisi', 'undangan-digital-bali' ); ?></h2>
	<?php if ( ! $udb_rows ) : ?>
		<p class="udb-empty"><?php esc_html_e( 'Belum ada komisi. Komisi tercatat begitu pembayaran pembeli diverifikasi.', 'undangan-digital-bali' ); ?></p>
	<?php else : ?>
		<div class="udb-table-wrap">
			<table class="udb-table">
				<thead><tr><th><?php esc_html_e( 'Tanggal', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pembeli', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pesanan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Nilai', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Komisi', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $udb_rows as $udb_r ) : ?>
					<tr>
						<td><?php echo esc_html( get_date_from_gmt( $udb_r->dibuat, 'j M Y' ) ); ?></td>
						<td><?php echo (int) $udb_r->pembeli_id === get_current_user_id() ? esc_html__( 'Pesanan Anda', 'undangan-digital-bali' ) : esc_html( UDB_Mitra::mask( $udb_r->pembeli_id ) ); ?></td>
						<td><?php echo esc_html( UDB_Bayar::jenis_label( $udb_r->jenis ) . ' · ' . ( $udb_all[ $udb_r->paket ]['nama'] ?? $udb_r->paket ) ); ?></td>
						<td><?php echo esc_html( UDB_Paket::rupiah( $udb_r->nilai ) ); ?></td>
						<td><strong><?php echo esc_html( UDB_Paket::rupiah( $udb_r->jumlah ) ); ?></strong></td>
						<?php $udb_ks = array( 'dibayar' => array( 'lunas', __( 'Dibayar', 'undangan-digital-bali' ) ), 'batal' => array( 'batal', __( 'Dibatalkan', 'undangan-digital-bali' ) ) ); $udb_k = $udb_ks[ $udb_r->status ] ?? array( 'verifikasi', __( 'Menunggu', 'undangan-digital-bali' ) ); ?>
						<td><span class="pt-pill pt-pill--<?php echo esc_attr( $udb_k[0] ); ?>"><?php echo esc_html( $udb_k[1] ); ?></span></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<section class="pt-pay__card">
		<h2><?php esc_html_e( 'Rekening pembayaran komisi', 'undangan-digital-bali' ); ?></h2>
		<form method="post" class="pt-form">
			<?php wp_nonce_field( 'udb_mitra', '_udbnonce' ); ?>
			<?php $udb_bank_fields(); ?>
			<button type="submit" name="op" value="simpan" class="pt-btn pt-btn--primary"><?php esc_html_e( 'Simpan rekening', 'undangan-digital-bali' ); ?></button>
		</form>
		<form method="post" class="pt-pay__cancel" onsubmit="return confirm('<?php echo esc_js( __( 'Berhenti menjadi reseller? Tautan Anda tidak berlaku lagi dan data rekening dihapus. Komisi yang sudah tercatat tetap dibayarkan setelah Anda menghubungi admin.', 'undangan-digital-bali' ) ); ?>')">
			<?php wp_nonce_field( 'udb_mitra', '_udbnonce' ); ?>
			<button type="submit" name="op" value="berhenti" class="pt-link"><?php esc_html_e( 'Berhenti menjadi reseller', 'undangan-digital-bali' ); ?></button>
		</form>
	</section>

<?php elseif ( 'nonaktif' === $udb_status ) : ?>
	<div class="pt-notice pt-notice--info"><?php esc_html_e( 'Akun reseller Anda sedang dinonaktifkan admin. Hubungi kami untuk informasi lebih lanjut.', 'undangan-digital-bali' ); ?></div>

<?php else : ?>
	<ol class="pt-howto">
		<li><strong><?php esc_html_e( 'Gabung gratis', 'undangan-digital-bali' ); ?></strong><span><?php esc_html_e( 'Isi rekening untuk menerima komisi.', 'undangan-digital-bali' ); ?></span></li>
		<li><strong><?php esc_html_e( 'Bagikan tautan', 'undangan-digital-bali' ); ?></strong><span><?php esc_html_e( 'Di media sosial, grup, atau ke klien Anda.', 'undangan-digital-bali' ); ?></span></li>
		<li><strong><?php echo esc_html( sprintf( __( 'Terima %d%%', 'undangan-digital-bali' ), $udb_rate ) ); ?></strong><span><?php esc_html_e( 'Dari setiap pembayaran paket dan add-on yang terverifikasi.', 'undangan-digital-bali' ); ?></span></li>
	</ol>
	<section class="pt-pay__card">
		<h2><?php esc_html_e( 'Gabung menjadi reseller', 'undangan-digital-bali' ); ?></h2>
		<form method="post" class="pt-form">
			<?php wp_nonce_field( 'udb_mitra', '_udbnonce' ); ?>
			<?php $udb_bank_fields(); ?>
			<div class="pt-pdp">
				<input type="hidden" name="pdp_context" value="daftar-mitra">
				<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( UDB_Mitra::PDP_VERSION ); ?>">
				<p class="pt-pdp__lead"><?php echo esc_html( sprintf( __( '%s memakai data rekening dan WhatsApp Anda hanya untuk mencatat penjualan dan membayar komisi.', 'undangan-digital-bali' ), get_bloginfo( 'name' ) ) ); ?>
					<?php if ( $udb_priv ) : ?><a href="<?php echo esc_url( $udb_priv ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'undangan-digital-bali' ); ?></a><?php endif; ?></p>
				<details class="pt-pdp__details">
					<summary><?php esc_html_e( 'Ketentuan reseller & rincian pemrosesan data pribadi', 'undangan-digital-bali' ); ?></summary>
					<ul>
						<li><?php echo esc_html( sprintf( __( 'Komisi %d%% dari nilai setiap pembayaran yang terverifikasi lunas, dari pengguna yang mendaftar lewat tautan atau kode Anda, dan dari pesanan yang Anda bayar sendiri. Pesanan yang dibatalkan tidak menghasilkan komisi.', 'undangan-digital-bali' ), $udb_rate ) ); ?> <?php if ( UDB_Mitra::excluded() ) { echo esc_html( sprintf( __( 'Paket %s tidak menghasilkan komisi.', 'undangan-digital-bali' ), UDB_Mitra::excluded() ) ); } ?></li>
						<li><?php esc_html_e( 'Komisi ditransfer admin ke rekening Anda; statusnya berubah menjadi Dibayar di halaman ini.', 'undangan-digital-bali' ); ?></li>
						<li><?php esc_html_e( 'Dasar pemrosesan: perjanjian reseller dan persetujuan Anda untuk data keuangan (UU 27/2022 Pasal 20).', 'undangan-digital-bali' ); ?></li>
						<li><?php esc_html_e( 'Data: nama bank, nomor dan nama pemilik rekening, WhatsApp (opsional), kode reseller, jumlah kunjungan dan pendaftar, serta riwayat komisi.', 'undangan-digital-bali' ); ?></li>
						<li><?php echo esc_html( sprintf( __( 'Tautan Anda menyimpan cookie berisi kode reseller (bukan data pengunjung) di perangkat pengunjung selama %d hari.', 'undangan-digital-bali' ), UDB_Mitra::COOKIE_DAYS ) ); ?></li>
						<li><?php esc_html_e( 'Penyimpanan: selama Anda menjadi reseller. Saat berhenti, data rekening dihapus; riwayat komisi disimpan untuk pembukuan.', 'undangan-digital-bali' ); ?></li>
						<li><?php esc_html_e( 'Penerima: hanya admin pengelola situs. Nama pembeli ditampilkan tersamar kepada Anda.', 'undangan-digital-bali' ); ?></li>
						<li><?php esc_html_e( 'Hak Anda: akses, perbaikan, penghapusan, dan menarik persetujuan lewat halaman ini atau kontak di Kebijakan Privasi. Kami menanggapi dalam 3 × 24 jam.', 'undangan-digital-bali' ); ?></li>
					</ul>
				</details>
				<label class="pt-check"><input type="checkbox" name="pdp_consent_mitra" value="1" required> <?php esc_html_e( 'Saya menyetujui ketentuan reseller dan pemrosesan data rekening saya untuk pembayaran komisi.', 'undangan-digital-bali' ); ?></label>
			</div>
			<button type="submit" name="op" value="daftar" class="pt-btn pt-btn--primary pt-btn--block"><?php esc_html_e( 'Gabung menjadi reseller', 'undangan-digital-bali' ); ?></button>
		</form>
	</section>
<?php endif; ?>
