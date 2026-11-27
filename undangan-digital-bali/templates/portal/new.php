<?php
/**
 * Choose an invitation type.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_selected = isset( $_REQUEST['tipe'] ) ? sanitize_key( wp_unslash( $_REQUEST['tipe'] ) ) : ( isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
$udb_selected = UDB_Types::exists( $udb_selected ) ? $udb_selected : '';
$udb_palettes = UDB_Types::palettes();
$udb_styles   = UDB_Schema::sections()['design']['fields']['style']['options'];
?>
<section class="pt-hero pt-hero--center">
	<div>
		<p class="pt-kicker"><?php esc_html_e( 'Langkah 1 dari 2', 'undangan-digital-bali' ); ?></p>
		<h1 class="pt-h1"><?php esc_html_e( 'Pilih jenis undangan', 'undangan-digital-bali' ); ?></h1>
		<p class="pt-lead"><?php esc_html_e( 'Setiap jenis sudah berisi teks, susunan bagian, dan warna yang sesuai. Semuanya bisa Anda ubah nanti.', 'undangan-digital-bali' ); ?></p>
	</div>
</section>

<form method="post" class="pt-new">
	<?php wp_nonce_field( 'udb_create', '_udbnonce' ); ?>
	<?php
	$udb_groups = array();
	foreach ( UDB_Types::all() as $udb_key => $udb_t ) {
		$udb_groups[ $udb_t['kategori'] ?? 'lainnya' ][ $udb_key ] = $udb_t;
	}
	$udb_cats = class_exists( 'UDB_Types_Acara' ) ? UDB_Types_Acara::categories() : array();
	$udb_cats['lainnya'] = array( 'label' => __( 'Lainnya', 'undangan-digital-bali' ), 'desc' => '' );
	?>
	<nav class="pt-catnav" aria-label="<?php esc_attr_e( 'Kategori undangan', 'undangan-digital-bali' ); ?>">
		<?php foreach ( $udb_cats as $udb_ck => $udb_c ) : ?>
			<?php if ( ! empty( $udb_groups[ $udb_ck ] ) ) : ?>
				<a href="#kat-<?php echo esc_attr( $udb_ck ); ?>"><?php echo esc_html( $udb_c['label'] ); ?> <span><?php echo count( $udb_groups[ $udb_ck ] ); ?></span></a>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>
	<?php foreach ( $udb_cats as $udb_ck => $udb_c ) : ?>
		<?php if ( empty( $udb_groups[ $udb_ck ] ) ) { continue; } $udb_group = $udb_groups[ $udb_ck ]; ?>
		<section class="pt-cat" id="kat-<?php echo esc_attr( $udb_ck ); ?>">
			<h2 class="pt-cat__title"><?php echo esc_html( $udb_c['label'] ); ?></h2>
			<?php if ( $udb_c['desc'] ) : ?><p class="pt-cat__desc"><?php echo esc_html( $udb_c['desc'] ); ?></p><?php endif; ?>
			<div class="pt-types pt-types--pick">
			<?php foreach ( $udb_group as $udb_key => $udb_t ) : ?>
			<?php
			$udb_theme = $udb_t['defaults']['design']['theme'] ?? 'emas';
			$udb_p     = $udb_palettes[ $udb_theme ];
			?>
			<label class="pt-type pt-type--card" title="<?php echo esc_attr( $udb_t['description'] ); ?>" data-minor="<?php echo UDB_Types::is_minor( $udb_key ) ? '1' : '0'; ?>" style="--ink:<?php echo esc_attr( $udb_p['ink'] ); ?>;--accent:<?php echo esc_attr( $udb_p['accent'] ); ?>;--light:<?php echo esc_attr( $udb_p['light'] ); ?>">
				<input type="radio" name="type" value="<?php echo esc_attr( $udb_key ); ?>" <?php checked( $udb_selected, $udb_key ); ?> required>
				<span class="pt-type__art"><?php echo UDB_Portal::type_icon_svg( $udb_key, $udb_theme ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="pt-type__body">
					<span class="pt-type__name"><?php echo esc_html( $udb_t['label'] ); ?></span>
					<a class="pt-type__demo" href="<?php echo esc_url( UDB_Portal::url( 'contoh/' . $udb_key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat contoh', 'undangan-digital-bali' ); ?> ↗</a>
				</span>
				<span class="pt-type__check" aria-hidden="true"></span>
			</label>
		<?php endforeach; ?>
			</div>
		</section>
	<?php endforeach; ?>


	<?php $udb_privacy = get_privacy_policy_url(); ?>
	<div class="pt-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
	<?php if ( ! is_user_logged_in() ) : ?>
		<div class="pt-notice pt-notice--info"><?php echo esc_html( sprintf( __( 'Coba gratis tanpa daftar. Undangan pratinjau disimpan di perangkat ini selama %d hari. Saat ingin mempublikasikan, Anda akan diminta membuat akun dan memilih paket.', 'undangan-digital-bali' ), UDB_Bayar::GUEST_DAYS ) ); ?> <a href="<?php echo esc_url( UDB_Portal::url( 'masuk', array( 'redirect_to' => rawurlencode( UDB_Portal::url( 'baru' ) ) ) ) ); ?>"><?php esc_html_e( 'Sudah punya akun? Masuk', 'undangan-digital-bali' ); ?></a></div>
	<?php endif; ?>
	<div class="pt-pdp">
		<input type="hidden" name="pdp_context" value="buat-undangan">
		<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( UDB_Portal::PDP_NOTICE_VERSION ); ?>">
		<p class="pt-pdp__lead">
			<?php esc_html_e( 'Nama, foto, dan data lain yang Anda isikan di undangan akan tampil untuk siapa pun yang membuka tautannya. Cantumkan data orang lain hanya bila mereka mengizinkan.', 'undangan-digital-bali' ); ?>
			<?php if ( $udb_privacy ) : ?>
				<a href="<?php echo esc_url( $udb_privacy ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Kebijakan Privasi', 'undangan-digital-bali' ); ?></a>
			<?php endif; ?>
		</p>
		<details class="pt-pdp__details">
			<summary><?php esc_html_e( 'Rincian pemrosesan data pribadi', 'undangan-digital-bali' ); ?></summary>
			<ul>
				<li><b><?php esc_html_e( 'Dasar pemrosesan:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'perjanjian layanan dengan Anda; untuk data anak, persetujuan orang tua/wali.', 'undangan-digital-bali' ); ?></li>
				<li><b><?php esc_html_e( 'Tujuan:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'menampilkan undangan digital Anda kepada tamu.', 'undangan-digital-bali' ); ?></li>
				<li><b><?php esc_html_e( 'Jenis data:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'nama, foto, nama keluarga, alamat acara, nomor WhatsApp narahubung, dan teks yang Anda tulis.', 'undangan-digital-bali' ); ?></li>
				<li><b><?php esc_html_e( 'Penyimpanan:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'disimpan selama undangan atau akun Anda ada; terhapus saat Anda menghapus undangan.', 'undangan-digital-bali' ); ?></li>
				<li><b><?php esc_html_e( 'Penerima:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'siapa pun yang memiliki tautan undangan; WhatsApp bila tamu menekan tombol konfirmasi.', 'undangan-digital-bali' ); ?></li>
				<li><b><?php esc_html_e( 'Peran:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'Anda menentukan isi undangan (pengendali data); kami memproses atas nama Anda.', 'undangan-digital-bali' ); ?></li>
				<li><b><?php esc_html_e( 'Hak Anda:', 'undangan-digital-bali' ); ?></b> <?php esc_html_e( 'mengakses, memperbaiki, menyembunyikan, atau menghapus undangan kapan saja dari portal, serta menarik persetujuan.', 'undangan-digital-bali' ); ?></li>
			</ul>
		</details>
		<label class="pt-check pt-pdp__minor" data-pdp-minor hidden>
			<input type="checkbox" name="pdp_consent_anak" value="1">
			<span><?php esc_html_e( 'Saya orang tua/wali sah dari anak yang namanya dan fotonya akan dicantumkan, dan saya menyetujui data tersebut ditampilkan di undangan ini.', 'undangan-digital-bali' ); ?></span>
		</label>
	</div>

	<div class="pt-new__name">
		<label class="pt-field"><span><?php esc_html_e( 'Beri nama undangan Anda (hanya terlihat oleh Anda dan di judul halaman)', 'undangan-digital-bali' ); ?></span>
			<input type="text" name="title" maxlength="120" placeholder="<?php esc_attr_e( 'mis. Pernikahan Putu & Made', 'undangan-digital-bali' ); ?>" value="<?php echo esc_attr( isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification ?>"></label>
		<button type="submit" class="pt-btn pt-btn--primary pt-btn--lg"><?php esc_html_e( 'Buat & mulai mengisi', 'undangan-digital-bali' ); ?> →</button>
	</div>
	<p class="pt-hint pt-pdp__note"><?php esc_html_e( 'Dengan menekan "Buat & mulai mengisi", Anda meminta kami membuat dan menyimpan undangan beserta data yang Anda isikan.', 'undangan-digital-bali' ); ?></p>
</form>
<script>
(function () {
	var box = document.querySelector('[data-pdp-minor]');
	if (!box) return;
	var input = box.querySelector('input');
	function sync() {
		var sel = document.querySelector('.pt-new input[name="type"]:checked');
		var minor = !!sel && sel.closest('[data-minor]').getAttribute('data-minor') === '1';
		box.hidden = !minor;
		input.required = minor;
		if (!minor) input.checked = false;
	}
	document.querySelectorAll('.pt-new input[name="type"]').forEach(function (r) { r.addEventListener('change', sync); });
	sync();
})();
/* Setelah memilih jenis undangan, langsung gulir ke kolom nama undangan. */
(function () {
	var name = document.querySelector('.pt-new__name');
	if (!name) return;
	document.querySelectorAll('.pt-new input[name="type"]').forEach(function (r) {
		r.addEventListener('change', function () {
			var minor = document.querySelector('[data-pdp-minor]');
			var target = minor && !minor.hidden ? minor : name;
			var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			setTimeout(function () {
				target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
				var input = name.querySelector('input[name="title"]');
				if (input && target === name) setTimeout(function () { input.focus({ preventScroll: true }); }, reduce ? 0 : 450);
			}, 120);
		});
	});
})();
</script>
