<?php
/**
 * Hero: judul, CTA, foto pengantin dalam bingkai lengkung dan mockup ponsel.
 *
 * @package uvasara
 */

$args  = isset( $args ) ? $args : array();
$title = isset( $args['title'] ) ? $args['title'] : '';
$photo = isset( $args['photo'] ) ? $args['photo'] : uvasara_img( 'ragam-taman' );
?>
<section class="hero" data-hero>
	<div class="hero__glow" aria-hidden="true"></div>
	<div class="hero__petals" aria-hidden="true">
		<?php foreach ( array( array( 6, 16, 0, 1 ), array( 18, 21, 4, .7 ), array( 31, 18, 9, .9 ), array( 47, 24, 2, .6 ), array( 58, 17, 12, 1.1 ), array( 69, 22, 6, .8 ), array( 81, 19, 14, .95 ), array( 92, 25, 3, .7 ) ) as $pt ) : ?>
			<i style="--x:<?php echo (int) $pt[0]; ?>%;--d:<?php echo (int) $pt[1]; ?>s;--w:-<?php echo (int) $pt[2]; ?>s;--s:<?php echo esc_attr( $pt[3] ); ?>"></i>
		<?php endforeach; ?>
	</div>
	<div class="wrap hero__inner">
		<div class="hero__copy reveal">
			<?php $eyebrow = ! empty( $args['eyebrow'] ) ? $args['eyebrow'] : ( is_front_page() ? uvasara_opt( 'hero_eyebrow' ) : '' ); ?>
			<?php if ( $eyebrow ) : ?>
				<?php echo uvasara_label( $eyebrow ); // phpcs:ignore ?>
			<?php endif; ?>
			<h1 class="hero__title">
				<?php if ( $title ) : ?>
					<span class="hero__line"><span><?php echo esc_html( $title ); ?></span></span>
				<?php else : ?>
					<span class="hero__line"><span><?php echo esc_html( uvasara_opt( 'hero_title_1' ) ); ?></span></span>
					<em class="hero__line"><span><?php echo esc_html( uvasara_opt( 'hero_title_2' ) ); ?></span></em>
				<?php endif; ?>
			</h1>
			<p class="hero__text"><?php echo esc_html( isset( $args['text'] ) ? $args['text'] : uvasara_opt( 'hero_text' ) ); ?></p>
			<div class="hero__actions">
				<a class="btn btn--gold btn--lg hero-btn hero-btn--main" href="<?php echo esc_url( uvasara_cta_url() ); ?>">
					<span class="hero-btn__text"><?php echo esc_html( uvasara_opt( 'cta_text' ) ); ?></span>
					<span class="hero-btn__chip" aria-hidden="true"><?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></span>
				</a>
				<?php if ( uvasara_udb_active() ) : ?>
					<a class="btn btn--ghost btn--lg hero-btn hero-btn--alt" href="<?php echo esc_url( is_front_page() ? '#contoh' : uvasara_contoh_url() ); ?>">
						<span class="hero-btn__play" aria-hidden="true"><?php echo uvasara_icon( 'play' ); // phpcs:ignore ?></span>
						<span class="hero-btn__text"><?php esc_html_e( 'Lihat contoh', 'uvasara' ); ?><span class="hero-btn__more"> <?php esc_html_e( 'undangan', 'uvasara' ); ?></span></span>
					</a>
				<?php else : ?>
					<a class="btn btn--ghost btn--lg hero-btn hero-btn--alt" href="#cara-kerja">
						<span class="hero-btn__play" aria-hidden="true"><?php echo uvasara_icon( 'play' ); // phpcs:ignore ?></span>
						<span class="hero-btn__text"><?php esc_html_e( 'Lihat cara kerjanya', 'uvasara' ); ?></span>
					</a>
				<?php endif; ?>
			</div>
			<?php if ( uvasara_udb_active() ) : ?>
				<p class="hero__help"><?php esc_html_e( 'Mulai buat pratinjau tanpa biaya. Pilih paket saat undangan siap dipublikasikan.', 'uvasara' ); ?></p>
			<?php endif; ?>
			<?php if ( uvasara_opt( 'proof_text' ) ) : ?>
			<div class="proof">
				<span class="proof__faces" aria-hidden="true">
					<i style="background-image:url(<?php echo esc_url( uvasara_img( 'pasangan-1' ) ); ?>)"></i>
					<i style="background-image:url(<?php echo esc_url( uvasara_img( 'pasangan-2' ) ); ?>)"></i>
					<i style="background-image:url(<?php echo esc_url( uvasara_img( 'pasangan-3' ) ); ?>)"></i>
				</span>
				<span><?php echo esc_html( uvasara_opt( 'proof_text' ) ); ?></span>
			</div>
			<?php endif; ?>
		</div>

		<div class="hero__visual reveal" aria-hidden="true">
			<div class="hero__gunungan"><?php echo uvasara_gunungan(); // phpcs:ignore ?></div>
			<?php
			$slides = array( $photo );
			if ( ! isset( $args['photo'] ) && class_exists( 'UDB_Types_Acara' ) ) {
				foreach ( array( 'otonan', 'graduation', 'grand-opening', 'sweet-sixteen' ) as $k ) {
					if ( UDB_Types::exists( $k ) ) {
						$slides[] = UDB_Types_Acara::image_url( $k );
					}
				}
			}
			?>
			<figure class="arch<?php echo count( $slides ) > 1 ? ' arch--slides' : ''; ?>" style="--n:<?php echo count( $slides ); ?>">
				<span class="arch__frame" aria-hidden="true"><svg class="arch__peak" viewBox="0 0 40 24" aria-hidden="true"><path d="M2 23 20 2l18 21" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg></span>
				<span class="arch__clip">
					<?php foreach ( $slides as $i => $src ) : ?>
						<img src="<?php echo esc_url( $src ); ?>" alt="" width="1200" height="1800" style="--i:<?php echo (int) $i; ?>"<?php echo $i ? ' loading="lazy"' : ' fetchpriority="high"'; ?>>
					<?php endforeach; ?>
				</span>
			</figure>

			<div class="hero__toasts" aria-hidden="true">
				<?php
				$toasts = array(
					array( '📸', __( 'Wayan menambah 3 foto', 'uvasara' ) ),
					array( '✅', __( 'Bu Made konfirmasi hadir', 'uvasara' ) ),
					array( '💌', __( 'Komang mengirim ucapan', 'uvasara' ) ),
					array( '🎁', __( 'Amplop digital diterima', 'uvasara' ) ),
					array( '👀', __( '128 tamu membuka undangan', 'uvasara' ) ),
				);
				foreach ( $toasts as $ti => $t ) :
					?>
					<span class="hero__toast" style="--t:<?php echo (int) $ti; ?>"><b><?php echo esc_html( $t[0] ); ?></b><?php echo esc_html( $t[1] ); ?></span>
				<?php endforeach; ?>
			</div>

			<div class="phone">
				<div class="phone__screen">
					<div class="mock-album">
						<p class="mock-album__eyebrow"><?php esc_html_e( 'Galeri Tamu', 'uvasara' ); ?></p>
						<p class="mock-album__title"><?php esc_html_e( 'Reuni 2010', 'uvasara' ); ?></p>
						<div class="mock-album__grid">
							<?php
							$tiles = class_exists( 'UDB_Types_Acara' )
								? array_map( array( 'UDB_Types_Acara', 'image_url' ), array( 'reuni', 'ulang-tahun', 'graduation', 'wiwaha', 'exhibition', 'otonan' ) )
								: array_map( 'uvasara_img', array( 'ragam-bali', 'ragam-agung', 'ragam-modern', 'ragam-pantai', 'pasangan-1', 'ragam-taman' ) );
							foreach ( $tiles as $tile ) :
								?>
								<i style="background-image:url(<?php echo esc_url( $tile ); ?>)"></i>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>

			<div class="hero__qr-card">
				<?php echo uvasara_icon( 'qr' ); // phpcs:ignore ?>
				<span><?php esc_html_e( 'Tamu pindai QR', 'uvasara' ); ?><small><?php esc_html_e( 'langsung memotret', 'uvasara' ); ?></small></span>
			</div>
		</div>
	</div>
</section>
