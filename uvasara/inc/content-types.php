<?php
/**
 * Kisah (testimoni/contoh album) and Tanya Jawab (FAQ) content types.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'uvasara_kisah', array(
		'labels'       => array(
			'name'          => __( 'Kisah Tamu', 'uvasara' ),
			'singular_name' => __( 'Kisah', 'uvasara' ),
			'add_new_item'  => __( 'Tambah Kisah', 'uvasara' ),
			'edit_item'     => __( 'Ubah Kisah', 'uvasara' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-format-quote',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		'show_in_rest' => true,
	) );

	register_post_type( 'uvasara_faq', array(
		'labels'       => array(
			'name'          => __( 'Tanya Jawab', 'uvasara' ),
			'singular_name' => __( 'Pertanyaan', 'uvasara' ),
			'add_new_item'  => __( 'Tambah Pertanyaan', 'uvasara' ),
			'edit_item'     => __( 'Ubah Pertanyaan', 'uvasara' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-editor-help',
		'supports'     => array( 'title', 'editor', 'page-attributes' ),
		'show_in_rest' => true,
	) );

	register_post_meta( 'uvasara_kisah', '_uvasara_label', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
	register_post_meta( 'uvasara_kisah', '_uvasara_link', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
	register_post_meta( 'uvasara_faq', '_uvasara_group', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'uvasara_kisah_meta', __( 'Detail Kisah', 'uvasara' ), function ( $post ) {
		wp_nonce_field( 'uvasara_cpt_meta', 'uvasara_cpt_nonce' );
		?>
		<p><label><?php esc_html_e( 'Jenis acara (mis. Pawiwahan)', 'uvasara' ); ?><br>
			<input type="text" class="widefat" name="uvasara_label" value="<?php echo esc_attr( get_post_meta( $post->ID, '_uvasara_label', true ) ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Tautan contoh album (opsional)', 'uvasara' ); ?><br>
			<input type="url" class="widefat" name="uvasara_link" value="<?php echo esc_attr( get_post_meta( $post->ID, '_uvasara_link', true ) ); ?>"></label></p>
		<p class="description"><?php esc_html_e( 'Judul = nama tamu/penyelenggara, isi = kutipan, gambar unggulan = foto latar.', 'uvasara' ); ?></p>
		<?php
	}, 'uvasara_kisah', 'side' );

	add_meta_box( 'uvasara_faq_meta', __( 'Kelompok', 'uvasara' ), function ( $post ) {
		wp_nonce_field( 'uvasara_cpt_meta', 'uvasara_cpt_nonce' );
		$group = get_post_meta( $post->ID, '_uvasara_group', true );
		?>
		<select name="uvasara_group" class="widefat">
			<option value="umum" <?php selected( $group, 'umum' ); ?>><?php esc_html_e( 'Umum (beranda)', 'uvasara' ); ?></option>
			<option value="harga" <?php selected( $group, 'harga' ); ?>><?php esc_html_e( 'Harga', 'uvasara' ); ?></option>
		</select>
		<?php
	}, 'uvasara_faq', 'side' );
} );

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['uvasara_cpt_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['uvasara_cpt_nonce'] ), 'uvasara_cpt_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['uvasara_label'] ) ) {
		update_post_meta( $post_id, '_uvasara_label', sanitize_text_field( wp_unslash( $_POST['uvasara_label'] ) ) );
	}
	if ( isset( $_POST['uvasara_link'] ) ) {
		update_post_meta( $post_id, '_uvasara_link', esc_url_raw( wp_unslash( $_POST['uvasara_link'] ) ) );
	}
	if ( isset( $_POST['uvasara_group'] ) ) {
		update_post_meta( $post_id, '_uvasara_group', 'harga' === $_POST['uvasara_group'] ? 'harga' : 'umum' );
	}
} );

/**
 * Testimonials / contoh album from the Kisah Tamu menu. Empty when there are none yet.
 */
function uvasara_get_kisah() {
	$posts = get_posts( array(
		'post_type'      => 'uvasara_kisah',
		'posts_per_page' => 12,
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
	) );

	if ( $posts ) {
		return array_map( function ( $p ) {
			return array(
				'label' => get_post_meta( $p->ID, '_uvasara_label', true ),
				'quote' => wp_strip_all_tags( $p->post_content ),
				'name'  => get_the_title( $p ),
				'image' => get_the_post_thumbnail_url( $p, 'uvasara-card' ),
				'link'  => get_post_meta( $p->ID, '_uvasara_link', true ),
			);
		}, $posts );
	}

	return array();
}

/**
 * FAQ items by group. Falls back to sample answers.
 */
function uvasara_get_faq( $group = 'umum' ) {
	$posts = get_posts( array(
		'post_type'      => 'uvasara_faq',
		'posts_per_page' => 30,
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
		'meta_query'     => 'umum' === $group
			? array( 'relation' => 'OR', array( 'key' => '_uvasara_group', 'value' => 'umum' ), array( 'key' => '_uvasara_group', 'compare' => 'NOT EXISTS' ) )
			: array( array( 'key' => '_uvasara_group', 'value' => $group ) ),
	) );

	if ( $posts ) {
		return array_map( function ( $p ) {
			return array( 'q' => get_the_title( $p ), 'a' => apply_filters( 'the_content', $p->post_content ) );
		}, $posts );
	}

	if ( 'harga' === $group ) {
		return array(
			array( 'q' => __( 'Berlangganan atau sekali bayar?', 'uvasara' ), 'a' => __( 'Sekali bayar untuk satu acara. Tak ada biaya bulanan.', 'uvasara' ) ),
			array( 'q' => __( 'Apa yang bisa dicoba gratis?', 'uvasara' ), 'a' => __( 'Anda bisa membuat undangan dan melihat pratinjaunya tanpa biaya sebelum memilih paket.', 'uvasara' ) ),
			array( 'q' => __( 'Paket mana yang berisi album foto tamu?', 'uvasara' ), 'a' => __( 'Paket Gold dan Titanium. Paket Bronze dan Silver berisi undangan saja.', 'uvasara' ) ),
			array( 'q' => __( 'Apakah tamu perlu memasang aplikasi?', 'uvasara' ), 'a' => __( 'Tidak. Tamu memindai QR dan langsung memotret dari peramban ponsel.', 'uvasara' ) ),
			array( 'q' => __( 'Kapan dan bagaimana saya membayar?', 'uvasara' ), 'a' => __( 'Pratinjau dapat dibuat sebelum memilih paket berbayar. Saat undangan siap dipublikasikan, pilih paket, transfer ke rekening yang tertera, lalu unggah bukti transfer di halaman pesanan. Pembayaran diverifikasi oleh tim, lalu paket aktif.', 'uvasara' ) ),
		);
	}

	$shots   = function_exists( 'uvk_opt' ) ? (int) uvk_opt( 'shots' ) : 15;
	$tamu    = function_exists( 'uvk_opt' ) ? number_format_i18n( (int) uvk_opt( 'max_tamu' ) ) : '500';
	$foto    = function_exists( 'uvk_opt' ) ? number_format_i18n( (int) uvk_opt( 'max_foto' ) ) : '5.000';
	$kontak  = uvasara_contact_phone() ? __( 'WhatsApp', 'uvasara' ) : __( 'email', 'uvasara' );
	$addon   = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::addon_rate() : 30;
	$bank    = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::bank() : array( 'bank' => 'BCA', 'nama' => '' );
	/* translators: 1: bank, 2: WhatsApp or email */
	$pesan   = sprintf( __( 'Coba gratis tanpa daftar: pilih jenis undangan dan isi di portal. Saat menekan Publikasikan, Anda membuat akun lalu memilih paket. Transfer ke rekening %1$s yang tertera, unggah bukti transfer, dan paket aktif setelah kami verifikasi (biasanya kurang dari 1 × 24 jam). Konfirmasi pembayaran, request tampilan, dan revisi bisa lewat %2$s; paket Titanium sudah termasuk satu putaran revisi konten.', 'uvasara' ), $bank['bank'], $kontak );
	$beda    = __( 'Bronze untuk undangan hemat yang siap dibagikan, Silver menambah amplop digital, galeri slide, dan pantauan kunjungan, Gold menambah Kamera Tamu dan galeri foto tamu, Titanium menambah pengisian undangan oleh tim kami.', 'uvasara' );
	if ( class_exists( 'UDB_Paket' ) ) {
		$parts = array();
		foreach ( UDB_Paket::all() as $key => $pk ) {
			if ( 'pratinjau' !== $key ) {
				$parts[] = $pk['nama'] . ' (' . UDB_Paket::rupiah( $pk['harga'] ) . '): ' . implode( ', ', array_slice( $pk['poin'], 1 ) ) . '.';
			}
		}
		/* translators: %d: add-on percentage */
		$beda = implode( ' ', $parts ) . ' ' . __( 'Pratinjau gratis untuk mencoba sebelum memilih.', 'uvasara' ) . ' ' . sprintf( __( 'Satu paket berlaku untuk satu undangan; undangan tambahan mendapat diskon %d%% dari harga paket.', 'uvasara' ), $addon );
	}
	$cats = class_exists( 'UDB_Types_Acara' ) ? implode( ', ', wp_list_pluck( UDB_Types_Acara::categories(), 'label' ) ) : '';
	$limit = uvasara_kamera_limit_text();
	return array(
		array( 'q' => __( 'Acara apa saja yang bisa dibuat dengan Uvasara?', 'uvasara' ), 'a' => __( 'Uvasara menyediakan pilihan undangan untuk berbagai jenis acara, termasuk pernikahan atau pawiwahan, upacara adat, perayaan keluarga seperti ulang tahun dan wisuda, acara komunitas seperti reuni dan arisan, serta acara bisnis seperti peresmian, peluncuran produk, pameran, dan rapat.', 'uvasara' ) . ( $cats ? ' ' . sprintf( /* translators: %s: category list */ __( 'Pilihan yang tersedia mengikuti jenis acara pada editor: %s.', 'uvasara' ), $cats ) : '' ) ),
		array( 'q' => __( 'Apakah tamu harus memasang aplikasi untuk mengirim foto?', 'uvasara' ), 'a' => __( 'Bisa. Undangan dan Kamera Tamu berjalan langsung di peramban ponsel (Safari di iPhone, Chrome di Android) tanpa memasang aplikasi. Saat kamera dibuka, ponsel meminta izin; pilih Izinkan. Bila izin ditolak, tamu tetap bisa mengunggah foto dari galeri ponsel atau mengaktifkan izin kamera di pengaturan peramban.', 'uvasara' ) ),
		array( 'q' => __( 'Bagaimana keamanan data dan foto tamu?', 'uvasara' ), 'a' => __( 'Setiap akun hanya bisa membuka undangan miliknya. Foto tamu disimpan tanpa data lokasi, dengan nama berkas acak, dan baru terlihat publik setelah kamera ditutup. Ucapan di buku tamu hanya tampil bila tamu menyetujuinya. Anda bisa menyembunyikan atau menghapus foto dan ucapan kapan saja. Kami mengacu pada UU Pelindungan Data Pribadi.', 'uvasara' ) ),
		array( 'q' => __( 'Berapa lama undangan aktif?', 'uvasara' ), 'a' => uvasara_opt( 'kebijakan_aktif' ) ),
		array( 'q' => __( 'Berapa lama foto disimpan setelah acara?', 'uvasara' ), 'a' => uvasara_opt( 'kebijakan_foto' ) ),
		/* translators: 1: max camera guests, 2: max photos, 3: photos per guest */
		array( 'q' => __( 'Berapa batas Kamera Tamu?', 'uvasara' ), 'a' => ( $limit ? sprintf( /* translators: %s: limit sentence */ __( 'Untuk paket yang menyertakan Kamera Tamu (Gold dan Titanium): %s', 'uvasara' ), $limit ) . ' ' : '' ) . __( 'Jumlah tamu undangan tidak dibatasi; tautan bisa dibagikan ke siapa saja, termasuk tautan personal per tamu.', 'uvasara' ) ),
		array( 'q' => __( 'Siapa yang bisa melihat foto yang dikirim?', 'uvasara' ), 'a' => __( 'Foto dari tamu tampil di galeri halaman undangan, sehingga dapat dilihat oleh siapa pun yang membuka tautan undangan. Secara bawaan galeri baru terbuka setelah kamera ditutup; pemilik undangan bisa memilih menampilkannya langsung selama acara. Pemilik undangan selalu dapat melihat, menyembunyikan, atau menghapus foto kapan saja. Untuk meminta foto Anda dihapus, hubungi pemilik undangan atau tim Uvasara.', 'uvasara' ) ),
		array( 'q' => __( 'Kapan saya membayar?', 'uvasara' ), 'a' => __( 'Pratinjau dapat dibuat sebelum memilih paket berbayar. Pembayaran dilakukan saat Anda siap mempublikasikan undangan.', 'uvasara' ) ),
		/* translators: %s: WhatsApp or email */
		array( 'q' => __( 'Bagaimana cara pesan, dan apakah request tampilan dan revisi bisa lewat WhatsApp?', 'uvasara' ), 'a' => $pesan ),
		array( 'q' => __( 'Berapa lama proses pengerjaan undangan?', 'uvasara' ), 'a' => uvasara_opt( 'kebijakan_kerja' ) ),
		array( 'q' => __( 'Apa beda paket Bronze, Silver, Gold, dan Titanium?', 'uvasara' ), 'a' => $beda ),
		array( 'q' => __( 'Apakah Uvasara hanya untuk acara di Bali?', 'uvasara' ), 'a' => __( 'Tidak. Uvasara memiliki fitur yang relevan untuk acara di Bali, seperti panduan RAB pernikahan adat Bali dan Wariga, tetapi undangan digitalnya dapat dipakai di mana saja dengan zona waktu WIB, WITA, atau WIT, untuk semua jenis acara yang tersedia di editor.', 'uvasara' ) ),
		array( 'q' => __( 'Bagaimana kebijakan refund?', 'uvasara' ), 'a' => uvasara_opt( 'kebijakan_refund' ) ),
		/* translators: %d: commission percentage */
		array( 'q' => __( 'Apakah ada program mitra?', 'uvasara' ), 'a' => sprintf( __( 'Ada. Daftar akun, buka menu Mitra di portal, isi rekening, lalu bagikan tautan Anda atau pesankan undangan untuk klien. Anda mendapat komisi %d%% dari setiap pembayaran paket atau add-on oleh pengguna yang mendaftar lewat tautan Anda, juga dari pesanan yang Anda bayar sendiri.', 'uvasara' ), class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30 ) . uvasara_mitra_exclude_text() ),
	);
}
