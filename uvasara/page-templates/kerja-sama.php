<?php
/**
 * Template Name: Kerja Sama B2B
 *
 * Kerja sama untuk WO, EO, venue, fotografer, percetakan, dan instansi, dengan formulir permintaan penawaran.
 *
 * @package uvasara
 */

get_header();

$form = class_exists( 'UDB_Leads' );
$kom  = class_exists( 'UDB_Mitra' ) ? UDB_Mitra::rate() : 30;
$disc = class_exists( 'UDB_Bayar' ) ? UDB_Bayar::addon_rate() : 30;
$to   = $form ? '#form-kerja-sama' : uvasara_whatsapp_url( __( 'Halo Uvasara, saya ingin membahas kerja sama untuk usaha saya.', 'uvasara' ) );
$cara = array(
	/* translators: %d: commission */
	array( 'users', __( 'Rujuk klien sebagai mitra', 'uvasara' ), sprintf( __( 'Bagikan tautan mitra. Klien memesan sendiri, Anda mendapat komisi %d%%.', 'uvasara' ), $kom ) . uvasara_mitra_exclude_text(), uvasara_mitra_url(), __( 'Lihat program mitra', 'uvasara' ) ),
	/* translators: %d: add-on discount */
	array( 'list', __( 'Pesankan dari akun Anda', 'uvasara' ), sprintf( __( 'Buat dan kelola undangan beberapa klien dari satu akun. Setelah undangan pertama, undangan berikutnya hemat %d%%.', 'uvasara' ), $disc ), uvasara_harga_url() . '#addon', __( 'Lihat harga add-on', 'uvasara' ) ),
	array( 'mail', __( 'Minta penawaran khusus', 'uvasara' ), __( 'Untuk kebutuhan rutin, banyak acara sekaligus, atau acara instansi, ceritakan kebutuhannya lewat formulir.', 'uvasara' ), $to, __( 'Isi formulir', 'uvasara' ) ),
);
?>
<section class="page-hero page-hero--center">
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="wrap">
		<?php echo uvasara_label( __( 'Kerja sama usaha', 'uvasara' ) ); // phpcs:ignore ?>
		<h1 class="page-hero__title"><?php esc_html_e( 'Undangan digital untuk', 'uvasara' ); ?> <em><?php esc_html_e( 'klien WO dan EO Anda.', 'uvasara' ); ?></em></h1>
		<p class="section__lead page-hero__lead"><?php esc_html_e( 'Tambahkan undangan digital, RSVP, dan Kamera Tamu ke layanan acara Anda. Cocok untuk wedding organizer, event organizer, venue, fotografer, percetakan, dan instansi.', 'uvasara' ); ?></p>
		<div class="mitra-cta">
			<a class="btn btn--gold btn--lg" href="<?php echo esc_url( $to ); ?>"><?php esc_html_e( 'Minta penawaran', 'uvasara' ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
			<a class="btn btn--ghost btn--lg" href="<?php echo esc_url( uvasara_contoh_url() ); ?>"><?php esc_html_e( 'Lihat contoh undangan', 'uvasara' ); ?></a>
		</div>
	</div>
</section>

<section class="section">
	<div class="wrap">
		<div class="section__head section__head--center reveal">
			<?php echo uvasara_label( __( 'Pilihan kerja sama', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Tiga cara', 'uvasara' ); ?> <em><?php esc_html_e( 'bekerja bersama.', 'uvasara' ); ?></em></h2>
		</div>
		<ul class="manfaat b2b-cara reveal">
			<?php foreach ( $cara as $c ) : ?>
				<li>
					<span class="manfaat__icon" aria-hidden="true"><?php echo uvasara_icon( $c[0] ); // phpcs:ignore ?></span>
					<strong><?php echo esc_html( $c[1] ); ?></strong>
					<span><?php echo esc_html( $c[2] ); ?></span>
					<a href="<?php echo esc_url( $c[3] ); ?>"><?php echo esc_html( $c[4] ); ?> →</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<?php if ( $form ) : ?>
<section class="section" id="penawaran">
	<div class="wrap b2b">
		<div class="reveal">
			<?php echo uvasara_label( __( 'Minta penawaran', 'uvasara' ) ); // phpcs:ignore ?>
			<h2 class="section__title"><?php esc_html_e( 'Ceritakan kebutuhan', 'uvasara' ); ?> <em><?php esc_html_e( 'usaha Anda.', 'uvasara' ); ?></em></h2>
			<p class="section__lead"><?php esc_html_e( 'Tim kami membaca setiap permintaan dan membalas lewat WhatsApp atau email yang Anda isi.', 'uvasara' ); ?></p>
			<ul class="checklist">
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Undangan untuk pernikahan, upacara adat, perayaan, komunitas, dan acara bisnis', 'uvasara' ); ?></span></li>
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'RSVP, buku tamu, dan tautan personal per tamu', 'uvasara' ); ?></span></li>
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Kamera Tamu lewat QR pada paket Gold dan Titanium', 'uvasara' ); ?></span></li>
				<li><?php echo uvasara_icon( 'check' ); // phpcs:ignore ?><span><?php esc_html_e( 'Pada paket Titanium, tim kami yang mengisi undangannya', 'uvasara' ); ?></span></li>
			</ul>
		</div>
		<?php echo UDB_Leads::form(); // phpcs:ignore WordPress.Security.EscapeOutput -- sudah di-escape di plugin. ?>
	</div>
</section>
<?php endif; ?>

<?php
while ( have_posts() ) :
	the_post();
	if ( get_the_content() ) :
		?>
		<section class="section"><div class="wrap"><div class="entry-content entry-content--narrow"><?php the_content(); ?></div></div></section>
		<?php
	endif;
endwhile;
get_footer();
