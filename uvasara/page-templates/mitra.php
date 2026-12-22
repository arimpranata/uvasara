<?php
/**
 * Template Name: Mitra
 *
 * Program Mitra: siapa yang cocok, cara kerja, komisi per paket, tanya jawab, dan tombol daftar.
 *
 * @package uvasara
 */

get_header();

$udb   = class_exists( 'UDB_Paket' ) && class_exists( 'UDB_Mitra' );
$kom   = class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30;
$disc  = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::addon_rate() : 30;
$paket = $udb ? array_filter( UDB_Paket::all(), function ( $p ) { return (int) $p['harga'] > 0; } ) : array();
$join  = uvasara_mitra_join_url();
$rp    = function ( $n ) {
	return 'Rp' . number_format( (int) $n, 0, ',', '.' );
};
$siapa = array(
	array( 'users', __( 'Wedding organizer & EO', 'uvasara' ), __( 'Tawarkan undangan digital sebagai bagian dari paket acara klien.', 'uvasara' ) ),
	array( 'camera', __( 'Fotografer & videografer', 'uvasara' ), __( 'Lengkapi dokumentasi dengan Kamera Tamu dan galeri foto dari tamu.', 'uvasara' ) ),
	array( 'image', __( 'Sanggar rias & MUA', 'uvasara' ), __( 'Rekomendasikan undangan kepada pengantin dan keluarga yang Anda rias.', 'uvasara' ) ),
	array( 'list', __( 'Percetakan & toko suvenir', 'uvasara' ), __( 'Tambahkan pilihan undangan digital di samping undangan cetak.', 'uvasara' ) ),
	array( 'link', __( 'Komunitas & perorangan', 'uvasara' ), __( 'Banjar, sekaa, alumni, atau siapa saja yang sering diminta membantu acara.', 'uvasara' ) ),
);
$faq = array(
	array( __( 'Apakah bergabung menjadi mitra dipungut biaya?', 'uvasara' ), __( 'Tidak. Bergabung gratis; Anda cukup memiliki akun Uvasara dan mengisi rekening untuk pembayaran komisi.', 'uvasara' ) ),
	/* translators: %d: commission percentage */
	array( __( 'Komisi dihitung dari apa saja?', 'uvasara' ), sprintf( __( 'Komisi %d%% dari setiap pembayaran lunas paket atau add-on oleh pengguna yang mendaftar lewat tautan atau kode Anda, serta dari pesanan yang Anda bayar sendiri untuk klien.', 'uvasara' ), $kom ) . uvasara_mitra_exclude_text() ),
	array( __( 'Berapa lama tautan mitra berlaku?', 'uvasara' ), __( 'Pengunjung yang membuka tautan Anda tercatat sebagai rujukan selama 30 hari. Kode mitra juga bisa diketik saat mendaftar.', 'uvasara' ) ),
	array( __( 'Kapan komisi dibayarkan?', 'uvasara' ), __( 'Komisi tercatat di dasbor Mitra begitu pembayaran klien terverifikasi. Admin mentransfer komisi ke rekening Anda, lalu statusnya berubah menjadi Dibayar.', 'uvasara' ) ),
	array( __( 'Bisakah saya berhenti menjadi mitra?', 'uvasara' ), __( 'Bisa, kapan saja dari halaman Mitra di portal. Data rekening Anda dihapus, sedangkan riwayat komisi disimpan untuk pembukuan.', 'uvasara' ) ),
);
?>
<section class="page-hero page-hero--center page-hero--mitra">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( __( 'Program Mitra', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php esc_html_e( 'Jadi mitra Uvasara,', 'uvasara' ); ?> <em><?php echo esc_html( sprintf( /* translators: %d: commission */ __( 'dapat %d%% komisi.', 'uvasara' ), $kom ) ); ?></em></h1>
		<p class="section__lead page-hero__lead"><?php esc_html_e( 'Bagikan undangan digital Uvasara kepada klien dan jaringan Anda. Gratis bergabung, komisi tercatat otomatis, dan dibayarkan ke rekening Anda.', 'uvasara' ); ?></p>
		<div class="mitra-cta">
			<a class="btn btn--gold btn--lg" href="<?php echo esc_url( $join ); ?>"><?php esc_html_e( 'Daftar jadi mitra', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
			<a class="btn btn--ghost btn--lg" href="#cara-kerja-mitra"><?php esc_html_e( 'Lihat cara kerjanya', 'uvasara' ); ?></a>
		</div>
		<p class="mitra-note"><?php esc_html_e( 'Sudah punya akun? Masuk, lalu buka menu Mitra di portal.', 'uvasara' ); ?> <?php esc_html_e( 'Punya kebutuhan rutin untuk usaha?', 'uvasara' ); ?> <a href="<?php echo esc_url( uvasara_b2b_url() ); ?>"><?php esc_html_e( 'Kerja sama B2B', 'uvasara' ); ?></a></p>
	</div>
</section>

<section class="section section--mitra-siapa">
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Untuk siapa', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Cocok untuk Anda yang', 'uvasara' ); ?> <em><?php esc_html_e( 'dekat dengan acara.', 'uvasara' ); ?></em></h2>
		</div>
		<ul class="manfaat mitra-siapa reveal">
			<?php foreach ( $siapa as $s ) : ?>
				<li>
					<span class="manfaat__icon" aria-hidden="true"><?php echo uvasara_icon( $s[0] ); // phpcs:ignore ?></span>
					<strong><?php echo esc_html( $s[1] ); ?></strong>
					<span><?php echo esc_html( $s[2] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section section--bayar" id="cara-kerja-mitra">
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Cara kerja', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Empat langkah,', 'uvasara' ); ?> <em><?php esc_html_e( 'komisi tercatat otomatis.', 'uvasara' ); ?></em></h2>
		</div>
		<ol class="paysteps reveal">
			<li><b>1</b><strong><?php esc_html_e( 'Daftar & gabung', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Buat akun atau masuk, buka menu Mitra di portal, lalu isi rekening untuk pembayaran komisi.', 'uvasara' ); ?></span></li>
			<li><b>2</b><strong><?php esc_html_e( 'Bagikan atau pesankan', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Bagikan tautan atau kode mitra Anda, atau buat dan bayar undangan klien dari akun Anda.', 'uvasara' ); ?></span></li>
			<li><b>3</b><strong><?php esc_html_e( 'Komisi tercatat', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Setiap pembayaran paket berkomisi yang terverifikasi langsung tercatat di dasbor Mitra.', 'uvasara' ); ?></span></li>
			<li><b>4</b><strong><?php esc_html_e( 'Komisi ditransfer', 'uvasara' ); ?></strong><span><?php esc_html_e( 'Admin mentransfer komisi ke rekening Anda; statusnya berubah menjadi Dibayar.', 'uvasara' ); ?></span></li>
		</ol>
	</div>
</section>

<?php if ( $paket ) : ?>
<section class="section section--mitra-komisi" id="komisi">
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Komisi', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Berapa yang', 'uvasara' ); ?> <em><?php esc_html_e( 'Anda dapatkan?', 'uvasara' ); ?></em></h2>
			<p class="section__lead"><?php echo esc_html( sprintf( /* translators: 1: commission, 2: add-on discount */ __( 'Komisi %1$d%% dari harga yang dibayar klien. Undangan tambahan (add-on) mendapat diskon %2$d%%, dan komisinya dihitung dari harga setelah diskon.', 'uvasara' ), $kom, $disc ) . uvasara_mitra_exclude_text() ); ?></p>
		</div>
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
	</div>
</section>
<?php endif; ?>

<section class="section section--faq" id="tanya-mitra">
	<div class="wrap faq">
		<div class="faq__head reveal">
			<?php echo uvasara_label( __( 'Tanya jawab', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Seputar', 'uvasara' ); ?> <em><?php esc_html_e( 'program mitra.', 'uvasara' ); ?></em></h2>
			<a class="link-arrow" href="<?php echo esc_url( $join ); ?>"><?php esc_html_e( 'Daftar jadi mitra', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="faq__list reveal">
			<?php foreach ( $faq as $i => $item ) : ?>
				<details class="faq__item" <?php echo 0 === $i ? 'open' : ''; ?>>
					<summary><?php echo esc_html( $item[0] ); ?><span class="faq__plus" aria-hidden="true"></span></summary>
					<div class="faq__answer"><?php echo wp_kses_post( wpautop( $item[1] ) ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="section section--cta">
	<div class="wrap">
		<div class="cta-card framed reveal">
			<?php echo uvasara_corners(); // phpcs:ignore ?>
			<div class="cta-card__gunungan" aria-hidden="true"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
			<?php echo uvasara_ornament(); // phpcs:ignore ?>
			<h2 class="cta-card__title"><?php esc_html_e( 'Siap tumbuh bersama', 'uvasara' ); ?> <em><?php esc_html_e( 'Uvasara?', 'uvasara' ); ?></em></h2>
			<p><?php esc_html_e( 'Daftar sekarang, dapatkan tautan mitra Anda, dan mulai bagikan hari ini.', 'uvasara' ); ?></p>
			<a class="btn btn--gold btn--lg" href="<?php echo esc_url( $join ); ?>"><?php esc_html_e( 'Daftar jadi mitra', 'uvasara' ); ?></a>
			<?php if ( get_privacy_policy_url() ) : ?>
				<p class="cta-card__note"><?php esc_html_e( 'Data rekening hanya dipakai untuk pembayaran komisi.', 'uvasara' ); ?> <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'uvasara' ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php
get_footer();
