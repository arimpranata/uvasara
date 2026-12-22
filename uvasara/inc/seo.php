<?php
/**
 * SEO dengan Rank Math: judul, deskripsi, dan kata kunci fokus untuk setiap halaman, schema harga,
 * serta pengecualian halaman berisi data pribadi (undangan & album foto tamu) dari sitemap/indeks.
 *
 * Menu: Alat → SEO Uvasara. Tombol "Terapkan ke Rank Math" menulis meta ke halaman; isian yang sudah
 * diubah sendiri di Rank Math tidak ditimpa kecuali dicentang.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

function uvasara_rank_math_active() {
	return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/**
 * Rekomendasi meta per halaman.
 *
 * Kata kunci pertama = kata kunci fokus utama; berikutnya kata kunci pendukung (Rank Math menerima
 * beberapa kata kunci dipisah koma). Judul ≤ 60 karakter, deskripsi 140–160 karakter.
 *
 * @return array[] key => { label, id (0 = beranda tanpa halaman statis), url, title, desc, keywords[] }
 */
function uvasara_seo_plan() {
	$min   = class_exists( 'UDB_Paket' ) ? UDB_Paket::rupiah( UDB_Paket::all()[ UDB_Paket::min_for( 'publish' ) ]['harga'] ) : 'Rp99.000';
	$front = (int) get_option( 'page_on_front' );
	$plan  = array(
		'beranda' => array(
			'label'    => __( 'Beranda', 'uvasara' ),
			'id'       => 'page' === get_option( 'show_on_front' ) && $front ? $front : 0,
			'url'      => home_url( '/' ),
			'title'    => 'Undangan Digital untuk Beragam Acara | Uvasara',
			'desc'     => 'Buat undangan digital untuk pawiwahan, upacara adat, ulang tahun, komunitas, dan bisnis. Kelola RSVP dan kumpulkan momen tamu lewat QR Kamera Tamu.',
			'keywords' => array( 'undangan digital', 'undangan acara', 'undangan pawiwahan', 'undangan upacara', 'QR Kamera Tamu' ),
		),
		'fitur'   => array(
			'label'    => __( 'Fitur', 'uvasara' ),
			'template' => 'page-templates/fitur.php',
			'title'    => 'Fitur Undangan Digital untuk Berbagai Acara | Uvasara',
			'desc'     => 'Buat undangan digital untuk pawiwahan, upacara, perayaan keluarga, komunitas, dan acara bisnis. Kelola RSVP, gunakan QR Kamera Tamu, dan pilih fitur sesuai kebutuhan.',
			'keywords' => array( 'fitur undangan digital', 'undangan digital RSVP', 'QR Kamera Tamu', 'galeri foto tamu', 'RAB pernikahan adat Bali', 'Wariga' ),
		),
		'harga'   => array(
			'label'    => __( 'Harga', 'uvasara' ),
			'template' => 'page-templates/harga.php',
			/* translators: %s: lowest price */
			'title'    => 'Harga Undangan Digital untuk Berbagai Acara | Uvasara',
			'desc'     => 'Bandingkan paket undangan digital Uvasara untuk berbagai acara. Lihat fitur, harga, Kamera Tamu, dan bantuan yang termasuk sebelum mempublikasikan undangan.',
			'keywords' => array( 'harga undangan digital', 'paket undangan digital', 'undangan digital murah', 'harga undangan online', 'paket undangan Bali' ),
		),
		'contoh'  => array(
			'label'    => __( 'Contoh Undangan', 'uvasara' ),
			'template' => 'page-templates/contoh.php',
			'title'    => 'Contoh Undangan Digital Pernikahan, Upacara & Acara | Uvasara',
			'desc'     => 'Temukan contoh undangan digital per jenis acara, dari pawiwahan dan upacara adat hingga ulang tahun, reuni, dan acara bisnis, lalu pilih tema yang sesuai.',
			'keywords' => array( 'contoh undangan digital', 'contoh undangan pawiwahan', 'undangan upacara adat', 'template undangan digital', 'undangan acara' ),
		),
	);
	$plan['mitra'] = array(
		'label'    => __( 'Mitra', 'uvasara' ),
		'template' => 'page-templates/mitra.php',
		'title'    => sprintf( 'Program Mitra Undangan Digital, Komisi %d%% | Uvasara', class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30 ),
		'desc'     => sprintf( 'Jadi mitra Uvasara: bagikan undangan digital kepada klien dan jaringan Anda, gratis bergabung, komisi %d%% tercatat otomatis dan ditransfer ke rekening Anda.', class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30 ),
		'keywords' => array( 'mitra undangan digital', 'reseller undangan digital', 'program mitra', 'komisi undangan digital' ),
	);
	$plan['kerja-sama'] = array(
		'label'    => __( 'Kerja Sama B2B', 'uvasara' ),
		'template' => 'page-templates/kerja-sama.php',
		'title'    => 'Undangan Digital untuk WO, EO & Vendor Acara | Uvasara',
		'desc'     => 'Kerja sama undangan digital untuk wedding organizer, event organizer, venue, fotografer, percetakan, dan instansi. Ceritakan kebutuhan Anda, kami balas dengan penawaran.',
		'keywords' => array( 'undangan digital untuk wedding organizer', 'undangan digital event organizer', 'kerja sama undangan digital', 'vendor undangan digital Bali' ),
	);
	$blog = (int) get_option( 'page_for_posts' );
	if ( $blog ) {
		$plan['kabar'] = array(
			'label'    => __( 'Blog / Kabar', 'uvasara' ),
			'id'       => $blog,
			'title'    => 'Tips Pernikahan & Upacara Adat Bali | Uvasara',
			'desc'     => 'Panduan menyiapkan pernikahan dan upacara adat Bali: rincian biaya, hari baik (dewasa ayu), susunan acara, sampai tips menyebar undangan digital ke tamu.',
			'keywords' => array( 'tips pernikahan Bali', 'biaya pernikahan adat Bali', 'dewasa ayu pernikahan', 'susunan acara pernikahan Bali' ),
		);
	}
	// Halaman "Untuk Acara" (templat acara.php), satu per jenis.
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 30, 'meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/acara.php' ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$t    = wp_strip_all_tags( $p->post_title );
		$low  = mb_strtolower( $t );
		$plan[ 'acara-' . $p->ID ] = array(
			'label'    => $t,
			'id'       => $p->ID,
			'title'    => mb_substr( sprintf( 'Undangan Digital %s | Uvasara', $t ), 0, 60 ),
			'desc'     => mb_substr( sprintf( 'Buat undangan digital %s dengan tema khusus, RSVP, amplop digital, dan galeri foto tamu. Coba gratis, bagikan lewat WhatsApp dengan nama tamu.', $low ), 0, 160 ),
			'keywords' => array( 'undangan ' . $low, 'undangan digital ' . $low, 'undangan online ' . $low ),
		);
	}
	foreach ( $plan as $k => $row ) {
		if ( ! isset( $row['id'] ) && ! empty( $row['template'] ) ) {
			$plan[ $k ]['id'] = function_exists( 'uvasara_page_by_template' ) ? (int) uvasara_page_by_template( $row['template'] ) : 0;
		}
		if ( empty( $plan[ $k ]['url'] ) ) {
			$plan[ $k ]['url'] = $plan[ $k ]['id'] ? get_permalink( $plan[ $k ]['id'] ) : '';
		}
	}
	return apply_filters( 'uvasara_seo_plan', $plan );
}

/** Nilai Rank Math yang sedang tersimpan untuk satu baris rencana. */
function uvasara_seo_current( $row ) {
	if ( $row['id'] ) {
		return array(
			'title'    => (string) get_post_meta( $row['id'], 'rank_math_title', true ),
			'desc'     => (string) get_post_meta( $row['id'], 'rank_math_description', true ),
			'keywords' => (string) get_post_meta( $row['id'], 'rank_math_focus_keyword', true ),
		);
	}
	$o = get_option( 'rank-math-options-titles', array() );
	return array( 'title' => (string) ( $o['homepage_title'] ?? '' ), 'desc' => (string) ( $o['homepage_description'] ?? '' ), 'keywords' => '' );
}

/** Tulis rencana ke Rank Math. */
function uvasara_seo_apply( $overwrite = false ) {
	$done = 0;
	foreach ( uvasara_seo_plan() as $row ) {
		$cur = uvasara_seo_current( $row );
		$kw  = implode( ',', $row['keywords'] );
		if ( $row['id'] ) {
			$map = array(
				'rank_math_title'                => $row['title'],
				'rank_math_description'          => $row['desc'],
				'rank_math_focus_keyword'        => $kw,
				'rank_math_facebook_title'       => $row['title'],
				'rank_math_facebook_description' => $row['desc'],
				'rank_math_twitter_use_facebook' => 'on',
			);
			foreach ( $map as $key => $val ) {
				if ( $overwrite || '' === (string) get_post_meta( $row['id'], $key, true ) ) {
					update_post_meta( $row['id'], $key, $val );
				}
			}
			$done++;
		} elseif ( ! empty( $row['url'] ) ) {
			// Beranda berupa daftar tulisan: Rank Math menyimpan meta beranda di pengaturan Judul & Meta.
			$o = get_option( 'rank-math-options-titles', array() );
			$o = is_array( $o ) ? $o : array();
			foreach ( array( 'homepage_title' => $row['title'], 'homepage_description' => $row['desc'], 'homepage_facebook_title' => $row['title'], 'homepage_facebook_description' => $row['desc'] ) as $key => $val ) {
				// Templat bawaan Rank Math (mis. "%sitename% %page% %sep% %sitedesc%") dianggap belum diisi.
				$is_default = empty( $o[ $key ] ) || preg_match( '/^\s*(%[a-z_]+%\s*)+$/', (string) $o[ $key ] );
				if ( $overwrite || $is_default ) {
					$o[ $key ] = $val;
				}
			}
			update_option( 'rank-math-options-titles', $o );
			update_option( 'uvasara_seo_home_keywords', $kw );
			$done++;
		}
		unset( $cur );
	}
	update_option( 'uvasara_seo_applied', time() );
	return $done;
}

/* ---------------------------------------------------------------------- */
/* Halaman admin: Alat → SEO Uvasara                                       */
/* ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_management_page( __( 'SEO Uvasara', 'uvasara' ), __( 'SEO Uvasara', 'uvasara' ), 'manage_options', 'uvasara-seo', 'uvasara_seo_page' );
	}
);

add_action(
	'admin_post_uvasara_seo_apply',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'uvasara' ), 403 );
		}
		check_admin_referer( 'uvasara_seo_apply' );
		$n = uvasara_rank_math_active() ? uvasara_seo_apply( ! empty( $_POST['overwrite'] ) ) : 0;
		wp_safe_redirect( add_query_arg( array( 'page' => 'uvasara-seo', 'done' => $n ), admin_url( 'tools.php' ) ) );
		exit;
	}
);

function uvasara_seo_page() {
	$rm   = uvasara_rank_math_active();
	$plan = uvasara_seo_plan();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SEO Uvasara (Rank Math)', 'uvasara' ); ?></h1>
		<?php if ( isset( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( __( 'Meta diterapkan ke %d halaman. Periksa skornya di daftar Halaman (kolom SEO Rank Math).', 'uvasara' ), absint( $_GET['done'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<?php if ( ! $rm ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Plugin Rank Math SEO belum aktif. Pasang dan aktifkan Rank Math, lalu kembali ke halaman ini.', 'uvasara' ); ?></p></div>
		<?php endif; ?>
		<p style="max-width:860px"><?php esc_html_e( 'Rekomendasi judul, deskripsi, dan kata kunci untuk setiap halaman publik. Kata kunci pertama menjadi kata kunci fokus utama di Rank Math, sisanya kata kunci pendukung. Halaman undangan dan album foto tamu berisi data pribadi, jadi otomatis dikeluarkan dari sitemap dan diberi noindex.', 'uvasara' ); ?></p>
		<table class="widefat striped" style="max-width:1200px">
			<thead><tr><th style="width:140px"><?php esc_html_e( 'Halaman', 'uvasara' ); ?></th><th><?php esc_html_e( 'Rekomendasi', 'uvasara' ); ?></th><th style="width:30%"><?php esc_html_e( 'Tersimpan di Rank Math', 'uvasara' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $plan as $row ) : ?>
				<?php $cur = uvasara_seo_current( $row ); ?>
				<tr>
					<td><strong><?php echo esc_html( $row['label'] ); ?></strong><?php if ( $row['url'] ) : ?><br><a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat', 'uvasara' ); ?> ↗</a><?php endif; ?><?php if ( ! $row['id'] && ! $row['url'] ) : ?><br><em><?php esc_html_e( 'Halaman belum ada', 'uvasara' ); ?></em><?php endif; ?></td>
					<td>
						<p style="margin:0 0 4px;color:#1a0dab;font-size:15px"><?php echo esc_html( $row['title'] ); ?> <small style="color:#646970">(<?php echo (int) mb_strlen( $row['title'] ); ?>)</small></p>
						<p style="margin:0 0 6px;color:#4d5156"><?php echo esc_html( $row['desc'] ); ?> <small style="color:#646970">(<?php echo (int) mb_strlen( $row['desc'] ); ?>)</small></p>
						<p style="margin:0"><?php foreach ( $row['keywords'] as $i => $k ) : ?><code style="<?php echo $i ? '' : 'background:#e7f5ea;'; ?>"><?php echo esc_html( $k ); ?></code> <?php endforeach; ?></p>
					</td>
					<td><small><?php echo $cur['title'] ? esc_html( $cur['title'] ) : '<em>' . esc_html__( 'judul kosong', 'uvasara' ) . '</em>'; ?><br><?php echo $cur['desc'] ? esc_html( wp_trim_words( $cur['desc'], 18 ) ) : '<em>' . esc_html__( 'deskripsi kosong', 'uvasara' ) . '</em>'; ?><br><?php echo esc_html( $cur['keywords'] ); ?></small></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px">
			<?php wp_nonce_field( 'uvasara_seo_apply' ); ?>
			<input type="hidden" name="action" value="uvasara_seo_apply">
			<p><label><input type="checkbox" name="overwrite" value="1"> <?php esc_html_e( 'Timpa juga judul/deskripsi/kata kunci yang sudah diisi di Rank Math', 'uvasara' ); ?></label></p>
			<?php submit_button( __( 'Terapkan ke Rank Math', 'uvasara' ), 'primary', 'submit', false, $rm ? array() : array( 'disabled' => 'disabled' ) ); ?>
		</form>
		<h2><?php esc_html_e( 'Langkah lanjutan yang disarankan', 'uvasara' ); ?></h2>
		<ol style="max-width:860px">
			<li><?php esc_html_e( 'Rank Math → Pengaturan Umum → Webmaster Tools: hubungkan Google Search Console, lalu kirim sitemap /sitemap_index.xml.', 'uvasara' ); ?></li>
			<li><?php esc_html_e( 'Rank Math → Judul & Meta → Local SEO: isi nama bisnis Uvasara, logo, dan kontak agar tampil sebagai Organization.', 'uvasara' ); ?></li>
			<li><?php esc_html_e( 'Cek tren tiap kata kunci dengan tombol "Trends" di kotak Focus Keyword Rank Math, lalu sesuaikan bila ada kata yang sedang naik.', 'uvasara' ); ?></li>
			<li><?php esc_html_e( 'Tulis artikel blog untuk kata kunci informasi, mis. "rincian biaya pernikahan adat Bali", "dewasa ayu menikah 2027", "cara membuat undangan digital", lalu tautkan ke halaman Harga dan Fitur.', 'uvasara' ); ?></li>
		</ol>
	</div>
	<?php
}

/* ---------------------------------------------------------------------- */
/* Integrasi Rank Math di depan                                            */
/* ---------------------------------------------------------------------- */

/** Undangan dan album foto tamu berisi data pribadi: keluar dari sitemap. */
add_filter(
	'rank_math/sitemap/exclude_post_type',
	function ( $exclude, $type ) {
		return in_array( $type, array( 'udb_undangan', 'uvasara_album', 'uvs_tema', 'uvc_rencana', 'uvc_vendor' ), true ) ? true : $exclude;
	},
	10,
	2
);

/** ...dan noindex bila halaman tersebut melewati Rank Math. */
add_filter(
	'rank_math/frontend/robots',
	function ( $robots ) {
		if ( is_singular( array( 'udb_undangan', 'uvasara_album' ) ) ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'nofollow';
		}
		return $robots;
	}
);

/** Kata kunci beranda (bila beranda bukan halaman statis) sebagai meta keywords Rank Math. */
add_filter(
	'rank_math/frontend/keywords',
	function ( $kw ) {
		return ( is_front_page() && ! $kw ) ? (string) get_option( 'uvasara_seo_home_keywords', '' ) : $kw;
	}
);

/** Halaman Harga: schema Product dengan penawaran per paket (harga tampil di hasil Google). */
add_filter(
	'rank_math/json_ld',
	function ( $data ) {
		if ( ! class_exists( 'UDB_Paket' ) || ! is_page_template( 'page-templates/harga.php' ) ) {
			return $data;
		}
		$offers = array();
		$prices = array();
		foreach ( UDB_Paket::all() as $key => $p ) {
			if ( (int) $p['harga'] <= 0 ) {
				continue;
			}
			$harga    = uvasara_paket_price( $key );
			$harga    = $harga['akhir'] ? $harga['akhir'] : (int) $p['harga'];
			$prices[] = $harga;
			$offers[] = array(
				'@type'         => 'Offer',
				'name'          => 'Paket ' . $p['nama'],
				'price'         => (string) $harga,
				'priceCurrency' => 'IDR',
				'availability'  => 'https://schema.org/InStock',
				'url'           => get_permalink() . '#harga',
				'description'   => $p['ringkas'],
			);
		}
		if ( ! $offers ) {
			return $data;
		}
		$data['UvasaraProduct'] = array(
			'@type'       => 'Product',
			'name'        => 'Undangan Digital Uvasara',
			'description' => 'Undangan digital untuk beragam acara: pawiwahan, upacara adat, perayaan keluarga, komunitas, dan bisnis, dengan RSVP, QR Kamera Tamu, serta panduan RAB dan Wariga untuk acara di Bali.',
			'brand'       => array( '@type' => 'Brand', 'name' => 'Uvasara' ),
			'image'       => function_exists( 'uvasara_img' ) ? uvasara_img( 'hero' ) : '',
			'offers'      => array(
				'@type'         => 'AggregateOffer',
				'priceCurrency' => 'IDR',
				'lowPrice'      => (string) min( $prices ),
				'highPrice'     => (string) max( $prices ),
				'offerCount'    => (string) count( $offers ),
				'offers'        => $offers,
			),
		);
		return $data;
	},
	20
);

/*
 * Sekali jalan (copy v3): terapkan judul & deskripsi SEO baru ke Rank Math, menimpa yang lama,
 * agar sesuai dengan copy halaman. Setelah itu pemilik bebas mengubahnya di Rank Math.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'uvasara_seo_copy_v4' ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'uvasara_rank_math_active' ) || ! uvasara_rank_math_active() ) {
		return;
	}
	uvasara_seo_apply( true );
	update_option( 'uvasara_seo_copy_v4', 1 );
} );
