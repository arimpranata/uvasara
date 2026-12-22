<?php
/**
 * Template Name: Harga
 *
 * Paket, perbandingan fitur, add-on, program mitra, dan cara bayar.
 *
 * @package uvasara
 */

get_header();

$udb   = class_exists( 'UDB_Paket' );
$paket = $udb ? array_filter( UDB_Paket::all(), function ( $p ) { return (int) $p['harga'] > 0; } ) : array();
$disc  = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::addon_rate() : 30;
$kom   = class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30;
$bank  = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::bank() : array( 'bank' => 'BCA', 'nomor' => '', 'nama' => '' );
$rp    = function ( $n ) {
	return 'Rp' . number_format( (int) $n, 0, ',', '.' );
};
?>
<section class="page-hero page-hero--center">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( __( 'Harga', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php esc_html_e( 'Pilih paket sesuai', 'uvasara' ); ?> <em><?php esc_html_e( 'kebutuhan acara Anda.', 'uvasara' ); ?></em></h1>
		<p class="section__lead page-hero__lead"><?php esc_html_e( 'Mulai dengan membuat pratinjau. Bayar saat undangan siap dipublikasikan. Setiap paket berlaku untuk satu undangan.', 'uvasara' ); ?></p>
		<nav class="fitur-toc" aria-label="<?php esc_attr_e( 'Isi halaman', 'uvasara' ); ?>">
			<a href="#harga"><?php esc_html_e( 'Paket', 'uvasara' ); ?></a>
			<a href="#paket"><?php esc_html_e( 'Perbandingan', 'uvasara' ); ?></a>
			<a href="#addon"><?php esc_html_e( 'Add-on', 'uvasara' ); ?></a>
			<a href="#mitra"><?php esc_html_e( 'Mitra', 'uvasara' ); ?></a>
			<a href="#cara-bayar"><?php esc_html_e( 'Cara bayar', 'uvasara' ); ?></a>
		</nav>
	</div>
</section>

<?php
get_template_part( 'template-parts/section', 'harga', array( 'head' => false ) );
get_template_part( 'template-parts/paket-tabel', null, array( 'cta' => false ) );
?>

<?php if ( $paket ) : ?>
<section class="section section--addon" id="addon">
	<div class="wrap harga-split">
		<div class="reveal">
			<?php echo uvasara_label( __( 'Add-on undangan', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Undangan berikutnya', 'uvasara' ); ?> <em><?php echo esc_html( sprintf( __( 'hemat %d%%.', 'uvasara' ), $disc ) ); ?></em></h2>
			<p class="section__lead"><?php esc_html_e( 'Satu paket berlaku untuk satu undangan. Setelah undangan pertama dibayar, setiap undangan tambahan cukup membayar harga paket dikurangi diskon. Pilih paket yang berbeda pun boleh.', 'uvasara' ); ?></p>
			<ul class="checklist">
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Cocok untuk keluarga dengan beberapa upacara, mis. pawiwahan lalu Otonan', 'uvasara' ); ?></span></li>
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Naik paket kapan saja, cukup bayar selisihnya (untuk add-on, selisih juga didiskon)', 'uvasara' ); ?></span></li>
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Pilih "Buat Undangan" di portal; halaman add-on terbuka otomatis bila kuota terpakai', 'uvasara' ); ?></span></li>
			</ul>
		</div>
		<div class="reveal banding-wrap">
			<table class="banding harga-tabel">
				<thead><tr><th scope="col"><?php esc_html_e( 'Paket', 'uvasara' ); ?></th><th scope="col"><?php esc_html_e( 'Undangan pertama', 'uvasara' ); ?></th><th scope="col"><?php esc_html_e( 'Undangan tambahan', 'uvasara' ); ?></th><th scope="col"><?php esc_html_e( 'Hemat', 'uvasara' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $paket as $key => $p ) : ?>
						<?php $add = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::price( $key, 'addon' ) : (int) round( $p['harga'] * ( 100 - $disc ) / 100 ); ?>
						<tr><th scope="row"><?php echo esc_html( $p['nama'] ); ?></th><td><?php echo uvasara_paket_price_html( $key ); // phpcs:ignore ?></td><td><strong><?php echo uvasara_paket_price_html( $key, 'addon' ); // phpcs:ignore ?></strong></td><td class="is-yes"><?php echo esc_html( $rp( $p['harga'] - $add ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( class_exists( 'UDB_Mitra' ) && $paket ) : ?>
<section class="section section--reseller" id="mitra">
	<span id="reseller" aria-hidden="true"></span>
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Program Mitra', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Jual undangan Uvasara,', 'uvasara' ); ?> <em><?php echo esc_html( sprintf( __( 'dapat %d%% komisi.', 'uvasara' ), $kom ) ); ?></em></h2>
			<p class="section__lead"><?php esc_html_e( 'Gratis bergabung. Untuk wedding organizer, fotografer, sanggar rias, percetakan, atau siapa saja yang punya jaringan.', 'uvasara' ); ?></p>
		</div>
		<ol class="paysteps reveal">
			<li><b>1</b><strong><?php esc_html_e( 'Daftar & gabung', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Buka menu Mitra di portal, isi rekening untuk pembayaran komisi.', 'uvasara' ); ?></span></li>
			<li><b>2</b><strong><?php esc_html_e( 'Bagikan atau pesankan', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Bagikan tautan/kode Anda, atau buat dan bayar undangan klien dari akun Anda.', 'uvasara' ); ?></span></li>
			<li><b>3</b><strong><?php esc_html_e( 'Komisi tercatat', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Setiap pembayaran paket berkomisi yang terverifikasi langsung tercatat di dasbor Mitra.', 'uvasara' ); ?></span></li>
			<li><b>4</b><strong><?php esc_html_e( 'Komisi ditransfer', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Admin mentransfer komisi ke rekening Anda; statusnya berubah menjadi Dibayar.', 'uvasara' ); ?></span></li>
		</ol>
		<div class="reveal banding-wrap">
			<table class="banding harga-tabel">
				<thead><tr><th scope="col"><?php esc_html_e( 'Paket terjual', 'uvasara' ); ?></th><th scope="col"><?php esc_html_e( 'Harga', 'uvasara' ); ?></th><th scope="col"><?php echo esc_html( sprintf( __( 'Komisi %d%%', 'uvasara' ), $kom ) ); ?></th><th scope="col"><?php esc_html_e( 'Komisi add-on', 'uvasara' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $paket as $key => $p ) : ?>
						<?php $add = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::price( $key, 'addon' ) : (int) round( $p['harga'] * ( 100 - $disc ) / 100 ); ?>
						<tr><th scope="row"><?php echo esc_html( $p['nama'] ); ?></th><td><?php echo esc_html( $rp( $p['harga'] ) ); ?></td><?php if ( uvasara_paket_komisi( $key ) ) : ?><td class="is-yes"><strong><?php echo esc_html( $rp( $p['harga'] * $kom / 100 ) ); ?></strong></td><td><?php echo esc_html( $rp( $add * $kom / 100 ) ); ?></td><?php else : ?><td colspan="2"><?php esc_html_e( 'Tanpa komisi (harga hemat)', 'uvasara' ); ?></td><?php endif; ?></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="center"><a class="btn btn--gold" href="<?php echo esc_url( uvasara_mitra_join_url() ); ?>"><?php esc_html_e( 'Daftar jadi mitra', 'uvasara' ); ?></a> <a class="btn btn--ghost" href="<?php echo esc_url( uvasara_mitra_url() ); ?>"><?php esc_html_e( 'Pelajari program mitra', 'uvasara' ); ?></a></p>
		<p class="packages__note"><?php esc_html_e( 'WO, EO, atau instansi dengan kebutuhan rutin?', 'uvasara' ); ?> <a href="<?php echo esc_url( uvasara_b2b_url() ); ?>"><?php esc_html_e( 'Lihat kerja sama B2B', 'uvasara' ); ?> →</a></p>
	</div>
</section>
<?php endif; ?>

<section class="section section--bayar" id="cara-bayar">
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Cara bayar', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Transfer bank,', 'uvasara' ); ?> <em><?php esc_html_e( 'aktif setelah diverifikasi.', 'uvasara' ); ?></em></h2>
		</div>
		<ol class="paysteps reveal">
			<li><b>1</b><strong><?php esc_html_e( 'Coba & isi undangan', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Gratis tanpa daftar. Saat menekan Publikasikan, buat akun lalu pilih paket.', 'uvasara' ); ?></span></li>
			<li><b>2</b><strong><?php echo esc_html( sprintf( __( 'Transfer ke %s', 'uvasara' ), $bank['bank'] ) ); ?></strong><span><?php echo esc_html( $bank['nama'] ? sprintf( __( 'Rekening a.n. %s. Tulis kode pesanan di berita transfer.', 'uvasara' ), $bank['nama'] ) : __( 'Tulis kode pesanan di berita transfer.', 'uvasara' ) ); ?></span></li>
			<li><b>3</b><strong><?php esc_html_e( 'Unggah bukti', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Foto atau PDF bukti transfer, langsung dari halaman pesanan.', 'uvasara' ); ?></span></li>
			<li><b>4</b><strong><?php esc_html_e( 'Paket aktif', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Pembayaran diverifikasi oleh tim; aktivasi biasanya kurang dari 1 × 24 jam setelah verifikasi. Anda menerima email dan bisa langsung publikasi.', 'uvasara' ); ?></span></li>
		</ol>
		<div class="paynote reveal">
			<?php if ( uvasara_opt( 'kebijakan_refund' ) ) : ?>
				<p><strong><?php esc_html_e( 'Kebijakan refund:', 'uvasara' ); ?></strong> <?php echo esc_html( uvasara_opt( 'kebijakan_refund' ) ); ?></p>
			<?php endif; ?>
			<?php if ( get_privacy_policy_url() ) : ?>
				<p><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Baca Kebijakan Privasi', 'uvasara' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php $wa = uvasara_whatsapp_url( __( 'Halo Uvasara, saya ingin bertanya tentang paket undangan.', 'uvasara' ) ); ?>
		<?php if ( $wa ) : ?><p class="center"><a class="btn btn--ghost" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tanya lewat WhatsApp', 'uvasara' ); ?></a></p><?php endif; ?>
	</div>
</section>

<?php
while ( have_posts() ) :
	the_post();
	if ( get_the_content() ) :
		?>
		<section class="section"><div class="wrap"><div class="entry-content entry-content--narrow"><?php the_content(); ?></div></div></section>
		<?php
	endif;
endwhile;

get_template_part( 'template-parts/section', 'faq', array( 'group' => 'harga' ) );
get_template_part( 'template-parts/section', 'cta' );
get_footer();
