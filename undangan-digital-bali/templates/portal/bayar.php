<?php
/**
 * Pilih paket sebelum membayar.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_post  = $udb_vars['post'];
$udb_jenis = $udb_vars['jenis'];
$udb_all   = UDB_Paket::all();
$udb_rate  = UDB_Bayar::addon_rate();
$udb_heads = array(
	/* translators: %s: invitation title */
	'paket'   => array( __( 'Pilih paket untuk undangan Anda', 'undangan-digital-bali' ), __( 'Satu paket berlaku untuk satu undangan. Setelah pembayaran terverifikasi, fitur paket langsung aktif dan undangan bisa dipublikasikan.', 'undangan-digital-bali' ) ),
	/* translators: %d: add-on percentage */
	'addon'   => array( __( 'Tambah undangan (add-on)', 'undangan-digital-bali' ), sprintf( __( 'Setiap paket berlaku untuk satu undangan. Undangan berikutnya mendapat diskon %d%% dari harga paket yang dipilih.', 'undangan-digital-bali' ), $udb_rate ) ),
	'upgrade' => array( __( 'Naik paket', 'undangan-digital-bali' ), __( 'Anda cukup membayar selisih harga dengan paket saat ini.', 'undangan-digital-bali' ) ),
);
?>
<section class="pt-hero">
	<div>
		<p class="pt-kicker"><?php esc_html_e( 'Langkah 1 dari 3 · Pilih paket', 'undangan-digital-bali' ); ?></p>
		<h1 class="pt-h1"><?php echo esc_html( $udb_heads[ $udb_jenis ][0] ); ?></h1>
		<p class="pt-lead"><?php echo esc_html( $udb_heads[ $udb_jenis ][1] ); ?></p>
		<?php if ( $udb_post ) : ?>
			<p class="pt-hint">
				<?php
				/* translators: 1: invitation title, 2: current package */
				echo esc_html( sprintf( __( 'Untuk undangan: %1$s (paket saat ini: %2$s)', 'undangan-digital-bali' ), $udb_post->post_title, UDB_Paket::get( $udb_post->ID )['nama'] ) );
				?>
			</p>
		<?php endif; ?>
	</div>
</section>

<form method="post" class="pt-plans-form">
	<?php wp_nonce_field( 'udb_bayar', '_udbnonce' ); ?>
	<div class="pt-plans">
		<?php foreach ( $udb_vars['options'] as $udb_key => $udb_price ) : ?>
				<?php
				$udb_p  = $udb_all[ $udb_key ];
				$udb_pr = UDB_Promo::best( $udb_key, $udb_jenis, $udb_price );
				$udb_price = (int) $udb_price - ( $udb_pr ? $udb_pr['diskon'] : 0 );
				?>
			<label class="pt-plan<?php echo ! empty( $udb_p['unggulan'] ) ? ' is-featured' : ''; ?>">
				<input type="radio" name="paket" value="<?php echo esc_attr( $udb_key ); ?>" <?php checked( $udb_vars['selected'], $udb_key ); ?> required>
				<span class="pt-plan__name"><?php echo esc_html( $udb_p['nama'] ); ?></span>
				<span class="pt-plan__price"><?php echo esc_html( UDB_Paket::rupiah( $udb_price ) ); ?></span>
				<?php if ( (int) $udb_price !== (int) $udb_p['harga'] ) : ?>
					<span class="pt-plan__was"><?php echo esc_html( UDB_Paket::rupiah( $udb_p['harga'] ) ); ?></span>
				<?php endif; ?>
					<?php if ( $udb_pr ) : ?><span class="pt-plan__promo"><?php echo esc_html( sprintf( __( '%1$s −%2$s', 'undangan-digital-bali' ), $udb_pr['promo']['nama'], UDB_Promo::describe( $udb_pr['promo'] ) ) ); ?></span><?php endif; ?>
					<span class="pt-plan__text"><?php echo esc_html( $udb_p['ringkas'] ); ?></span>
				<ul>
					<?php foreach ( $udb_p['poin'] as $udb_poin ) : ?>
						<li><?php echo esc_html( $udb_poin ); ?></li>
					<?php endforeach; ?>
				</ul>
			</label>
		<?php endforeach; ?>
	</div>
	<div class="pt-plans__foot">
		<?php if ( class_exists( 'UDB_Voucher' ) ) : ?>
			<label class="pt-field pt-voucher-field"><span><?php esc_html_e( 'Punya kode voucher? (opsional)', 'undangan-digital-bali' ); ?></span>
				<input type="text" name="voucher" maxlength="32" autocomplete="off" style="text-transform:uppercase" placeholder="<?php esc_attr_e( 'mis. NIKAHHEMAT', 'undangan-digital-bali' ); ?>"></label>
		<?php endif; ?>
		<button type="submit" class="pt-btn pt-btn--primary pt-btn--lg"><?php esc_html_e( 'Lanjut ke pembayaran', 'undangan-digital-bali' ); ?> →</button>
		<p class="pt-hint">
			<?php
			$udb_bank = UDB_Bayar::bank();
			/* translators: 1: bank, 2: account name */
			echo esc_html( sprintf( __( 'Pembayaran dengan transfer ke rekening %1$s a.n. %2$s. Anda akan mendapat kode pesanan untuk ditulis di berita transfer.', 'undangan-digital-bali' ), $udb_bank['bank'], $udb_bank['nama'] ) );
			?>
		</p>
	</div>
</form>
