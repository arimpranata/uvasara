<?php
/**
 * Template Name: Fitur
 *
 * Penjelasan lengkap fitur: undangan, Kamera Tamu, RAB Pernikahan & Wariga, portal, privasi,
 * dan perbandingan paket.
 *
 * @package uvasara
 */

get_header();

$udb    = class_exists( 'UDB_Types' );
$kamera = function_exists( 'uvk_opt' );
$biaya  = function_exists( 'uvc_app_url' );
$jenis  = $udb ? count( UDB_Types::all() ) : 0;
$shots  = $kamera ? (int) uvk_opt( 'shots' ) : 15;
$img    = function ( $type, $fallback ) {
	return class_exists( 'UDB_Types_Acara' ) ? UDB_Types_Acara::image_url( $type ) : uvasara_img( $fallback );
};

$blocks = array(
	array(
		'id'    => 'undangan',
		'badge' => __( 'Undangan, RSVP & tema', 'uvasara' ),
		/* translators: %d: number of invitation types */
		'title' => $jenis ? sprintf( __( '%d jenis acara, masing-masing bertema sendiri', 'uvasara' ), $jenis ) : __( 'Undangan digital untuk setiap acara', 'uvasara' ),
		'text'  => __( 'Dari pawiwahan, Otonan, dan Ngaben sampai wisuda, grand opening, dan pameran. Setiap jenis sudah berisi susunan bagian, teks pembuka, salam, dan doa yang sesuai, lalu bisa Anda ubah sesuka hati.', 'uvasara' ),
		'img'   => $img( 'wiwaha', 'ragam-bali' ),
		'items' => array(
			__( 'Tema unik per jenis: palet warna, motif, ikon, dan gaya huruf berbeda', 'uvasara' ),
			__( 'Sampul beranimasi: amplop untuk pernikahan, lambang ikon untuk acara lain', 'uvasara' ),
			__( 'Profil mempelai atau peserta, keluarga, rangkaian acara, dan agenda', 'uvasara' ),
			__( 'Hitung mundur, tombol "Simpan ke Kalender", dan peta Google Maps', 'uvasara' ),
			__( 'Musik latar dari MP3 atau YouTube', 'uvasara' ),
			__( 'RSVP untuk mencatat konfirmasi kehadiran, plus buku tamu dan ucapan', 'uvasara' ),
			__( 'Tautan personal per tamu (?kepada=Nama) dan konfirmasi lewat WhatsApp', 'uvasara' ),
			__( 'Undangan bisa dikunci dengan kata sandi', 'uvasara' ),
		),
	),
);
if ( $kamera ) {
	$blocks[] = array(
		'id'    => 'kamera',
		'badge' => __( 'Kamera Tamu', 'uvasara' ),
		'title' => __( 'Momen acara dari sudut pandang para tamu', 'uvasara' ),
		'text'  => __( 'Tamu dapat membuka kamera acara melalui QR dan mengirim foto dari ponsel, langsung dari peramban tanpa aplikasi. Paket yang menyertakan Kamera Tamu memiliki batas penggunaan; lihat batas peserta dan foto pada halaman harga.', 'uvasara' ),
		'img'   => $img( 'reuni', 'ragam-modern' ),
		'visual' => 'kamera',
		'items' => array(
			/* translators: %d: photos per guest */
			sprintf( __( '%d jepretan per tamu dengan enam filter film bernuansa Bali dan bingkai polaroid', 'uvasara' ), $shots ),
			__( 'Kamera hanya terbuka pada tanggal dan jam yang Anda tentukan (WIB/WITA/WIT)', 'uvasara' ),
			__( 'Foto terkumpul di galeri halaman undangan, terbuka setelah kamera ditutup', 'uvasara' ),
			__( 'Tampilkan, sembunyikan, atau hapus foto; unduh semuanya sekaligus (.zip)', 'uvasara' ),
			__( 'QR siap cetak untuk meja tamu', 'uvasara' ),
		),
	);
}
if ( $biaya ) {
	$blocks[] = array(
		'id'    => 'rencana-biaya',
		'badge' => __( 'RAB Pernikahan & Wariga', 'uvasara' ),
		'title' => __( 'Panduan persiapan untuk acara dan tradisi Bali', 'uvasara' ),
		'text'  => __( 'Fitur tambahan, bukan keharusan: untuk pawiwahan dan upacara di Bali, rencanakan biaya dari templat RAB, catat vendor dan pembayaran, cek hari baik dengan kalender Wariga, dan ikuti checklist persiapan. Gunakan bila acara Anda memerlukannya.', 'uvasara' ),
		'img'   => $img( 'ngenteg-linggih', 'preset-prada' ),
		'visual' => 'rab',
		'items' => array(
			__( 'Templat anggaran Rp50, 85, dan 150 juta dengan 11 kategori biaya pawiwahan Bali', 'uvasara' ),
			__( 'Catat vendor, harga, DP, dan pelunasan; lihat sisa anggaran langsung', 'uvasara' ),
			__( 'Kalender wariga: eka wara sampai dasa wara, wuku, urip, sasih, penanggal/pangelong, purnama & tilem', 'uvasara' ),
			__( 'Tautan langsung ke ala ayuning dewasa kalenderbali.com untuk tanggal yang dipilih', 'uvasara' ),
			__( 'Checklist persiapan 12 bulan yang tercentang otomatis saat undangan dibuat & dibagikan', 'uvasara' ),
			__( 'Cashback dari vendor partner dan ekspor ke CSV', 'uvasara' ),
		),
	);
}
$blocks[] = array(
	'id'    => 'portal',
	'badge' => __( 'Editor visual & portal', 'uvasara' ),
	'title' => __( 'Isi sendiri, lihat hasilnya seketika', 'uvasara' ),
	'text'  => __( 'Semua dikerjakan dari portal Uvasara tanpa masuk ke dasbor WordPress.', 'uvasara' ),
	'img'   => $img( 'rapat', 'ragam-taman' ),
	'visual' => 'editor',
	'items' => array(
		__( 'Editor bertab dengan pratinjau langsung di bingkai ponsel', 'uvasara' ),
		__( 'Simpan draf, publikasikan, atau tarik kembali kapan saja', 'uvasara' ),
		__( 'Daftar tamu dan templat pesan WhatsApp untuk membagikan tautan personal', 'uvasara' ),
		__( 'Impor & ekspor data undangan', 'uvasara' ),
		__( 'Masuk dengan email, atau Google/Facebook/Apple bila diaktifkan', 'uvasara' ),
	),
);
if ( class_exists( 'UDB_Bayar' ) ) {
	$disc     = UDB_Bayar::addon_rate();
	$blocks[] = array(
		'id'     => 'addon',
		'badge'  => __( 'Add-on undangan', 'uvasara' ),
		/* translators: %d: discount */
		'title'  => sprintf( __( 'Undangan berikutnya hemat %d%%', 'uvasara' ), $disc ),
		'text'   => __( 'Satu paket berlaku untuk satu undangan. Untuk acara berikutnya, misalnya Otonan setelah pernikahan, tambahkan undangan sebagai add-on dengan harga paket dikurangi diskon.', 'uvasara' ),
		'visual' => 'addon',
		'items'  => array(
			/* translators: 1: discount, 2: example price */
			sprintf( __( 'Diskon %1$d%% untuk setiap undangan tambahan, mis. Tige menjadi %2$s', 'uvasara' ), $disc, UDB_Paket::rupiah( UDB_Bayar::price( 'gold', 'addon' ) ) ),
			__( 'Pilih paket berbeda untuk setiap undangan', 'uvasara' ),
			__( 'Naik paket kapan saja, cukup bayar selisihnya', 'uvasara' ),
			__( 'Paket yang sudah dibayar langsung terpasang ke undangan berikutnya', 'uvasara' ),
		),
	);
}
if ( class_exists( 'UDB_Mitra' ) ) {
	$kom      = UDB_Mitra::rate();
	$blocks[] = array(
		'id'     => 'mitra',
		'badge'  => __( 'Program Mitra', 'uvasara' ),
		/* translators: %d: commission */
		'title'  => sprintf( __( 'Jual undangan Uvasara, dapat %d%% komisi', 'uvasara' ), $kom ),
		'text'   => __( 'Cocok untuk wedding organizer, fotografer, sanggar rias, percetakan, atau siapa saja yang punya jaringan. Gabung gratis lewat halaman Mitra.', 'uvasara' ),
		'visual' => 'reseller',
		'items'  => array(
			__( 'Tautan dan kode mitra sendiri; rujukan berlaku 30 hari', 'uvasara' ),
			/* translators: %d: commission */
			sprintf( __( 'Komisi %d%% dari paket dan add-on yang dibayar klien rujukan Anda.', 'uvasara' ), $kom ) . uvasara_mitra_exclude_text(),
			__( 'Pesankan undangan untuk klien dari akun Anda sendiri, komisi tetap tercatat', 'uvasara' ),
			__( 'Pantau kunjungan, pendaftar, dan komisi di dasbor; komisi ditransfer ke rekening Anda', 'uvasara' ),
		),
	);
}
$blocks[] = array(
	'id'    => 'privasi',
	'badge' => __( 'Privasi & keamanan', 'uvasara' ),
	'title' => __( 'Data Anda dan para tamu terlindungi', 'uvasara' ),
	'text'  => __( 'Dirancang dengan mengacu pada UU Pelindungan Data Pribadi (UU 27/2022).', 'uvasara' ),
	'img'   => $img( 'exhibition', 'ragam-modern' ),
	'items' => array(
		__( 'Setiap akun hanya bisa membuka undangan dan rencana miliknya', 'uvasara' ),
		__( 'Foto tamu ditulis ulang tanpa metadata lokasi, nama berkas acak', 'uvasara' ),
		__( 'Persetujuan orang tua/wali untuk undangan anak (Otonan, Sweet Seventeen, Mepandes)', 'uvasara' ),
		__( 'Halaman kamera menjelaskan siapa yang dapat melihat foto dan cara meminta penghapusan', 'uvasara' ),
	),
);
?>
<section class="page-hero page-hero--center">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( __( 'Fitur', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php esc_html_e( 'Fitur undangan digital', 'uvasara' ); ?> <em><?php esc_html_e( 'untuk membantu acara lebih tertata.', 'uvasara' ); ?></em></h1>
		<p class="section__lead page-hero__lead"><?php esc_html_e( 'Uvasara membantu Anda menyampaikan informasi acara, membagikan undangan, mengelola RSVP, dan mengumpulkan foto tamu. Pilih fitur yang sesuai dengan jenis acara dan paket Anda.', 'uvasara' ); ?></p>
		<nav class="fitur-toc" aria-label="<?php esc_attr_e( 'Daftar fitur', 'uvasara' ); ?>">
			<?php foreach ( $blocks as $b ) : ?>
				<a href="#<?php echo esc_attr( $b['id'] ); ?>"><?php echo esc_html( $b['badge'] ); ?></a>
			<?php endforeach; ?>
			<a href="#paket"><?php esc_html_e( 'Perbandingan paket', 'uvasara' ); ?></a>
		</nav>
	</div>
</section>

<?php get_template_part( 'template-parts/section', 'cara-kerja' ); ?>

<section class="section section--fitur">
	<div class="wrap fitur">
		<?php foreach ( $blocks as $i => $b ) : ?>
			<article class="fitur__row reveal<?php echo $i % 2 ? ' fitur__row--flip' : ''; ?>" id="<?php echo esc_attr( $b['id'] ); ?>">
				<?php if ( ! empty( $b['visual'] ) ) : ?>
					<div class="fitur__art fitur__art--visual"><?php get_template_part( 'template-parts/visual', null, array( 'v' => $b['visual'] ) ); ?></div>
				<?php else : ?>
					<div class="fitur__art fitur__art--photo"><img src="<?php echo esc_url( $b['img'] ); ?>" alt="" loading="lazy" width="800" height="600"></div>
				<?php endif; ?>
				<div>
					<p class="fitur__badge"><?php echo esc_html( $b['badge'] ); ?></p>
					<h2 class="fitur__title"><?php echo esc_html( $b['title'] ); ?></h2>
					<p class="fitur__text"><?php echo esc_html( $b['text'] ); ?></p>
					<ul class="checklist">
						<?php foreach ( $b['items'] as $it ) : ?>
							<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php echo esc_html( $it ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<?php
get_template_part( 'template-parts/section', 'preset' );
// Perbandingan dengan "undangan online umumnya" dihapus (klaim tanpa riset); yang dibandingkan hanya paket Uvasara di bawah.
?>

<?php get_template_part( 'template-parts/paket-tabel' ); ?>

<?php
get_template_part( 'template-parts/section', 'faq', array( 'group' => 'umum' ) );
get_template_part( 'template-parts/section', 'cta' );
get_footer();
