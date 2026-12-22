<?php
/**
 * Daftar pesanan, atau rincian satu pesanan: transfer, unggah bukti, status verifikasi.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_labels = UDB_Bayar::status_labels();
$udb_all    = UDB_Paket::all();

if ( ! isset( $udb_vars['order'] ) ) :
	$udb_orders = $udb_vars['orders'];
	?>
	<section class="pt-hero">
		<div>
			<p class="pt-kicker"><?php esc_html_e( 'Pembayaran', 'undangan-digital-bali' ); ?></p>
			<h1 class="pt-h1"><?php esc_html_e( 'Pesanan Anda', 'undangan-digital-bali' ); ?></h1>
			<p class="pt-lead"><?php esc_html_e( 'Status pembayaran paket dan undangan tambahan.', 'undangan-digital-bali' ); ?></p>
		</div>
		<a class="pt-btn pt-btn--primary" href="<?php echo esc_url( UDB_Bayar::order_url() ); ?>"><?php esc_html_e( 'Pesan paket', 'undangan-digital-bali' ); ?></a>
	</section>
	<?php if ( ! $udb_orders ) : ?>
		<p class="udb-empty"><?php esc_html_e( 'Belum ada pesanan.', 'undangan-digital-bali' ); ?></p>
	<?php else : ?>
		<div class="udb-table-wrap">
			<table class="udb-table">
				<thead><tr><th><?php esc_html_e( 'Kode', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pesanan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Jumlah', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $udb_orders as $udb_o ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $udb_o->kode ); ?></strong><br><span class="udb-muted"><?php echo esc_html( get_date_from_gmt( $udb_o->dibuat, 'j M Y' ) ); ?></span></td>
						<td><?php echo esc_html( UDB_Bayar::jenis_label( $udb_o->jenis ) . ' · ' . ( $udb_all[ $udb_o->paket ]['nama'] ?? $udb_o->paket ) ); ?><?php echo $udb_o->post_id ? '<br><span class="udb-muted">' . esc_html( get_the_title( $udb_o->post_id ) ) . '</span>' : ''; ?></td>
						<td><?php echo esc_html( UDB_Paket::rupiah( $udb_o->jumlah ) ); ?></td>
						<td><span class="pt-pill pt-pill--<?php echo esc_attr( $udb_o->status ); ?>"><?php echo esc_html( $udb_labels[ $udb_o->status ] ?? $udb_o->status ); ?></span></td>
						<td><a class="pt-btn pt-btn--sm pt-btn--ghost" href="<?php echo esc_url( UDB_Bayar::url( $udb_o ) ); ?>"><?php esc_html_e( 'Buka', 'undangan-digital-bali' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<?php
	return;
endif;

$udb_o     = $udb_vars['order'];
$udb_bank  = UDB_Bayar::bank();
$udb_pname = $udb_all[ $udb_o->paket ]['nama'] ?? $udb_o->paket;
$udb_open  = in_array( $udb_o->status, array( 'menunggu', 'ditolak' ), true );
$udb_wa    = UDB_Bayar::wa_url(
	/* translators: 1: order code, 2: package, 3: amount */
	sprintf( __( 'Halo Uvasara, saya sudah transfer untuk pesanan %1$s (%2$s, %3$s). Mohon dicek. Terima kasih.', 'undangan-digital-bali' ), $udb_o->kode, $udb_pname, UDB_Paket::rupiah( $udb_o->jumlah ) )
);
$udb_step  = array( 'menunggu' => 2, 'ditolak' => 2, 'verifikasi' => 3, 'lunas' => 4, 'batal' => 0 );
$udb_step  = $udb_step[ $udb_o->status ] ?? 2;
$udb_priv  = get_privacy_policy_url();
?>
<section class="pt-hero">
	<div>
		<p class="pt-kicker"><?php echo esc_html( sprintf( __( 'Pesanan %s', 'undangan-digital-bali' ), $udb_o->kode ) ); ?></p>
		<h1 class="pt-h1"><?php echo esc_html( UDB_Bayar::jenis_label( $udb_o->jenis ) . ' ' . $udb_pname ); ?></h1>
		<p class="pt-lead"><span class="pt-pill pt-pill--<?php echo esc_attr( $udb_o->status ); ?>"><?php echo esc_html( $udb_labels[ $udb_o->status ] ?? $udb_o->status ); ?></span>
			<?php if ( $udb_o->post_id ) : ?> · <?php echo esc_html( get_the_title( $udb_o->post_id ) ); ?><?php endif; ?></p>
	</div>
</section>

<?php if ( $udb_step ) : ?>
<ol class="pt-steps">
	<?php foreach ( array( 1 => __( 'Pilih paket', 'undangan-digital-bali' ), 2 => __( 'Transfer & unggah bukti', 'undangan-digital-bali' ), 3 => __( 'Verifikasi admin', 'undangan-digital-bali' ), 4 => __( 'Paket aktif', 'undangan-digital-bali' ) ) as $udb_n => $udb_l ) : ?>
		<li class="<?php echo $udb_n < $udb_step || 4 === $udb_step ? 'is-done' : ( $udb_n === $udb_step ? 'is-now' : '' ); ?>"><span><?php echo (int) $udb_n; ?></span><?php echo esc_html( $udb_l ); ?></li>
	<?php endforeach; ?>
</ol>
<?php endif; ?>

<?php if ( 'ditolak' === $udb_o->status ) : ?>
	<div class="pt-notice pt-notice--error"><?php echo esc_html( sprintf( __( 'Bukti sebelumnya belum dapat diverifikasi: %s. Silakan unggah ulang.', 'undangan-digital-bali' ), rtrim( $udb_o->catatan, '. ' ) ) ); ?></div>
<?php endif; ?>

<?php if ( $udb_open ) : ?>
	<div class="pt-pay">
		<section class="pt-pay__card">
			<h2><?php esc_html_e( '1. Transfer', 'undangan-digital-bali' ); ?></h2>
			<dl class="pt-pay__rows">
				<?php if ( (int) $udb_o->diskon > 0 || (int) $udb_o->promo_diskon > 0 ) : ?>
					<div><dt><?php esc_html_e( 'Harga', 'undangan-digital-bali' ); ?></dt><dd><s><?php echo esc_html( UDB_Paket::rupiah( $udb_o->harga ) ); ?></s></dd></div>
				<?php endif; ?>
				<?php if ( (int) $udb_o->promo_diskon > 0 ) : ?>
					<div><dt><?php echo esc_html( $udb_o->promo ); ?></dt><dd class="pt-pay__disc">−<?php echo esc_html( UDB_Paket::rupiah( $udb_o->promo_diskon ) ); ?></dd></div>
				<?php endif; ?>
				<?php if ( (int) $udb_o->diskon > 0 ) : ?>
					<div><dt><?php echo esc_html( sprintf( __( 'Voucher %s', 'undangan-digital-bali' ), $udb_o->voucher ) ); ?></dt><dd class="pt-pay__disc">−<?php echo esc_html( UDB_Paket::rupiah( $udb_o->diskon ) ); ?></dd></div>
				<?php endif; ?>
				<div><dt><?php esc_html_e( 'Jumlah', 'undangan-digital-bali' ); ?></dt><dd><strong class="pt-pay__amount"><?php echo esc_html( UDB_Paket::rupiah( $udb_o->jumlah ) ); ?></strong> <button type="button" class="pt-link" data-copy="<?php echo esc_attr( $udb_o->jumlah ); ?>"><?php esc_html_e( 'Salin', 'undangan-digital-bali' ); ?></button></dd></div>
				<div><dt><?php esc_html_e( 'Bank', 'undangan-digital-bali' ); ?></dt><dd><?php echo esc_html( $udb_bank['bank'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Nomor rekening', 'undangan-digital-bali' ); ?></dt><dd><strong><?php echo esc_html( $udb_bank['nomor'] ); ?></strong> <button type="button" class="pt-link" data-copy="<?php echo esc_attr( $udb_bank['nomor'] ); ?>"><?php esc_html_e( 'Salin', 'undangan-digital-bali' ); ?></button></dd></div>
				<div><dt><?php esc_html_e( 'Atas nama', 'undangan-digital-bali' ); ?></dt><dd><?php echo esc_html( $udb_bank['nama'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Berita transfer', 'undangan-digital-bali' ); ?></dt><dd><strong><?php echo esc_html( $udb_o->kode ); ?></strong> <button type="button" class="pt-link" data-copy="<?php echo esc_attr( $udb_o->kode ); ?>"><?php esc_html_e( 'Salin', 'undangan-digital-bali' ); ?></button></dd></div>
			</dl>
			<?php if ( (int) $udb_o->promo_diskon > 0 && $udb_o->promo_akhir ) : ?>
				<p class="pt-hint"><?php echo esc_html( sprintf( __( 'Harga promo berlaku untuk transfer sampai %s.', 'undangan-digital-bali' ), UDB_Types::date_id( get_date_from_gmt( $udb_o->promo_akhir, 'Y-m-d' ), false ) ) ); ?></p>
			<?php endif; ?>
			<p class="pt-hint"><?php esc_html_e( 'Transfer sesuai jumlah di atas dan tulis kode pesanan di berita transfer agar cepat kami cocokkan.', 'undangan-digital-bali' ); ?></p>
			<?php if ( class_exists( 'UDB_Voucher' ) ) : ?>
				<form method="post" class="pt-voucher">
					<?php wp_nonce_field( 'udb_pesanan_' . $udb_o->id, '_udbnonce' ); ?>
					<?php if ( $udb_o->voucher ) : ?>
						<span class="pt-voucher__on">🏷 <?php echo esc_html( $udb_o->voucher ); ?></span>
						<button type="submit" name="op" value="hapus_voucher" class="pt-link"><?php esc_html_e( 'Lepas voucher', 'undangan-digital-bali' ); ?></button>
					<?php else : ?>
						<input type="text" name="voucher" maxlength="32" autocomplete="off" placeholder="<?php esc_attr_e( 'Kode voucher', 'undangan-digital-bali' ); ?>" aria-label="<?php esc_attr_e( 'Kode voucher', 'undangan-digital-bali' ); ?>">
						<button type="submit" name="op" value="voucher" class="pt-btn pt-btn--sm pt-btn--ghost"><?php esc_html_e( 'Pakai', 'undangan-digital-bali' ); ?></button>
					<?php endif; ?>
				</form>
			<?php endif; ?>
		</section>

		<section class="pt-pay__card">
			<h2><?php esc_html_e( '2. Unggah bukti transfer', 'undangan-digital-bali' ); ?></h2>
			<form method="post" enctype="multipart/form-data" class="pt-form">
				<?php wp_nonce_field( 'udb_pesanan_' . $udb_o->id, '_udbnonce' ); ?>
				<input type="hidden" name="op" value="bukti">
				<label class="pt-field"><span><?php esc_html_e( 'Foto atau PDF bukti transfer', 'undangan-digital-bali' ); ?></span>
					<input type="file" name="bukti" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
				<p class="pt-hint"><?php esc_html_e( 'JPG, PNG, WEBP, atau PDF, maksimal 5 MB.', 'undangan-digital-bali' ); ?></p>
				<label class="pt-field"><span><?php esc_html_e( 'Nama pemilik rekening pengirim', 'undangan-digital-bali' ); ?></span>
					<input type="text" name="pengirim" maxlength="100" required autocomplete="name"></label>

				<div class="pt-pdp">
					<input type="hidden" name="pdp_context" value="bukti-transfer">
					<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( UDB_Bayar::PDP_VERSION ); ?>">
					<p class="pt-pdp__lead"><?php echo esc_html( sprintf( __( 'Bukti transfer memuat data keuangan Anda (nama, rekening, nominal). %s memakainya hanya untuk memverifikasi pembayaran pesanan ini.', 'undangan-digital-bali' ), get_bloginfo( 'name' ) ) ); ?>
						<?php if ( $udb_priv ) : ?><a href="<?php echo esc_url( $udb_priv ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'undangan-digital-bali' ); ?></a><?php endif; ?></p>
					<details class="pt-pdp__details">
						<summary><?php esc_html_e( 'Rincian pemrosesan data pribadi', 'undangan-digital-bali' ); ?></summary>
						<ul>
							<li><?php esc_html_e( 'Dasar pemrosesan: pelaksanaan perjanjian pembelian paket dan persetujuan Anda untuk data keuangan (UU 27/2022 Pasal 20).', 'undangan-digital-bali' ); ?></li>
							<li><?php esc_html_e( 'Tujuan: mencocokkan transfer dengan pesanan dan mengaktifkan paket.', 'undangan-digital-bali' ); ?></li>
							<li><?php esc_html_e( 'Data: gambar/PDF bukti transfer, nama pemilik rekening pengirim, kode dan nominal pesanan.', 'undangan-digital-bali' ); ?></li>
							<li><?php echo esc_html( sprintf( __( 'Penyimpanan: berkas bukti disimpan tertutup (tidak bisa dibuka publik) dan dihapus otomatis %d hari setelah pesanan diputuskan. Catatan pesanan (kode, paket, nominal, tanggal) disimpan untuk pembukuan.', 'undangan-digital-bali' ), UDB_Bayar::PROOF_DAYS ) ); ?></li>
							<li><?php esc_html_e( 'Penerima: hanya admin pengelola situs. Tidak dibagikan ke pihak lain.', 'undangan-digital-bali' ); ?></li>
							<li><?php esc_html_e( 'Hak Anda: meminta akses, perbaikan, atau penghapusan bukti, serta menarik persetujuan, lewat kontak di Kebijakan Privasi. Kami menanggapi dalam 3 × 24 jam.', 'undangan-digital-bali' ); ?></li>
						</ul>
					</details>
					<label class="pt-check"><input type="checkbox" name="pdp_consent_bukti" value="1" required> <?php esc_html_e( 'Saya setuju bukti transfer saya diproses untuk verifikasi pembayaran.', 'undangan-digital-bali' ); ?></label>
				</div>
				<button type="submit" class="pt-btn pt-btn--primary pt-btn--block"><?php esc_html_e( 'Kirim bukti transfer', 'undangan-digital-bali' ); ?></button>
			</form>
		</section>
	</div>
	<?php if ( 'menunggu' === $udb_o->status ) : ?>
		<form method="post" class="pt-pay__cancel">
			<?php wp_nonce_field( 'udb_pesanan_' . $udb_o->id, '_udbnonce' ); ?>
			<input type="hidden" name="op" value="batal">
			<a class="pt-btn pt-btn--ghost" href="<?php echo esc_url( UDB_Bayar::order_url( $udb_o->paket, $udb_o->post_id ) ); ?>">⇄ <?php esc_html_e( 'Ganti paket', 'undangan-digital-bali' ); ?></a>
			<button type="submit" class="pt-btn pt-btn--danger" onclick="return confirm('<?php echo esc_js( __( 'Batalkan pesanan ini? Bila sudah transfer, unggah bukti saja, jangan dibatalkan.', 'undangan-digital-bali' ) ); ?>')">✕ <?php esc_html_e( 'Batalkan pesanan', 'undangan-digital-bali' ); ?></button>
		</form>
	<?php endif; ?>

<?php elseif ( 'verifikasi' === $udb_o->status ) : ?>
	<section class="pt-pay__card pt-pay__card--center">
		<h2><?php esc_html_e( 'Bukti transfer sudah kami terima', 'undangan-digital-bali' ); ?></h2>
		<p><?php esc_html_e( 'Admin sedang memverifikasi pembayaran, biasanya kurang dari 1 × 24 jam. Anda akan menerima email begitu paket aktif. Sambil menunggu, undangan tetap bisa diisi dan dipratinjau.', 'undangan-digital-bali' ); ?></p>
		<p><a href="<?php echo esc_url( UDB_Portal::url( 'bukti/' . $udb_o->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat bukti yang dikirim', 'undangan-digital-bali' ); ?></a></p>
	</section>

<?php elseif ( 'lunas' === $udb_o->status ) : ?>
	<section class="pt-pay__card pt-pay__card--center">
		<h2><?php esc_html_e( 'Pembayaran diterima, paket aktif', 'undangan-digital-bali' ); ?></h2>
		<?php if ( $udb_o->post_id ) : ?>
			<p><?php esc_html_e( 'Undangan Anda sekarang bisa dipublikasikan.', 'undangan-digital-bali' ); ?></p>
			<a class="pt-btn pt-btn--primary" href="<?php echo esc_url( UDB_Portal::url( 'edit/' . $udb_o->post_id ) ); ?>"><?php esc_html_e( 'Buka undangan', 'undangan-digital-bali' ); ?></a>
		<?php else : ?>
			<p><?php esc_html_e( 'Paket ini akan terpasang otomatis pada undangan yang Anda buat berikutnya.', 'undangan-digital-bali' ); ?></p>
			<a class="pt-btn pt-btn--primary" href="<?php echo esc_url( UDB_Portal::url( 'baru' ) ); ?>"><?php esc_html_e( 'Buat undangan', 'undangan-digital-bali' ); ?></a>
		<?php endif; ?>
	</section>
<?php else : ?>
	<p class="udb-empty"><?php esc_html_e( 'Pesanan ini dibatalkan.', 'undangan-digital-bali' ); ?> <a href="<?php echo esc_url( UDB_Bayar::order_url() ); ?>"><?php esc_html_e( 'Buat pesanan baru', 'undangan-digital-bali' ); ?></a></p>
<?php endif; ?>

<?php if ( $udb_wa && 'batal' !== $udb_o->status ) : ?>
	<div class="pt-pay__wa">
		<a class="pt-btn pt-btn--ghost" href="<?php echo esc_url( $udb_wa ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Konfirmasi atau tanya lewat WhatsApp', 'undangan-digital-bali' ); ?></a>
		<p class="pt-hint"><?php esc_html_e( 'Membuka WhatsApp (layanan Meta, server di luar negeri) dengan pesan berisi kode pesanan. Request tampilan dan revisi juga bisa lewat sini.', 'undangan-digital-bali' ); ?></p>
	</div>
<?php endif; ?>
