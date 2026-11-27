<?php
/**
 * Render halaman undangan untuk tema mode HTML.
 *
 * @package UvasaraStudio
 */

defined( 'ABSPATH' ) || exit;

class UVS_Render {

	const TZ = array( 'WIB' => '+07:00', 'WITA' => '+08:00', 'WIT' => '+09:00' );

	/** Nama tamu dari ?kepada= atau ?to=. */
	public static function guest() {
		// phpcs:disable WordPress.Security.NonceVerification -- parameter publik, hanya dibaca.
		$g = isset( $_GET['kepada'] ) ? wp_unslash( $_GET['kepada'] ) : ( isset( $_GET['to'] ) ? wp_unslash( $_GET['to'] ) : '' );
		// phpcs:enable
		return sanitize_text_field( (string) $g );
	}

	/**
	 * Data untuk templat: payload undangan + gambar sebagai URL + bantuan di "_".
	 */
	public static function context( $t, $payload, $args ) {
		$type = (string) ( $payload['type'] ?? '' );
		$ctx  = $payload;
		// Isian gambar yang masih berupa ID lampiran diubah menjadi URL.
		foreach ( UDB_Schema::sections( $type ) as $sid => $sec ) {
			foreach ( (array) ( $sec['fields'] ?? array() ) as $fk => $f ) {
				if ( 'image' === ( $f['type'] ?? '' ) && isset( $ctx[ $sid ][ $fk ] ) && is_numeric( $ctx[ $sid ][ $fk ] ) ) {
					$ctx[ $sid ][ $fk ] = (int) $ctx[ $sid ][ $fk ] ? (string) wp_get_attachment_image_url( (int) $ctx[ $sid ][ $fk ], 'large' ) : '';
				}
			}
			if ( ! empty( $sec['repeater'] ) && isset( $ctx[ $sid ][ $sec['repeater']['key'] ] ) && is_array( $ctx[ $sid ][ $sec['repeater']['key'] ] ) ) {
				foreach ( $ctx[ $sid ][ $sec['repeater']['key'] ] as $i => $row ) {
					foreach ( (array) $sec['repeater']['fields'] as $fk => $f ) {
						if ( 'image' === ( $f['type'] ?? '' ) && isset( $row[ $fk ] ) && is_numeric( $row[ $fk ] ) ) {
							$ctx[ $sid ][ $sec['repeater']['key'] ][ $i ][ $fk ] = (int) $row[ $fk ] ? (string) wp_get_attachment_image_url( (int) $row[ $fk ], 'large' ) : '';
						}
					}
				}
			}
		}
		// Nama yang mudah diingat untuk foto yang sudah diubah payload.
		foreach ( (array) ( $ctx['participants']['items'] ?? array() ) as $i => $row ) {
			$ctx['participants']['items'][ $i ]['photo'] = $row['photoUrl'] ?? '';
		}
		foreach ( (array) ( $ctx['families']['items'] ?? array() ) as $i => $row ) {
			$ctx['families']['items'][ $i ]['fatherPhoto'] = $row['fatherPhotoUrl'] ?? '';
			$ctx['families']['items'][ $i ]['motherPhoto'] = $row['motherPhotoUrl'] ?? '';
		}

		$ev    = (array) ( $payload['event'] ?? array() );
		$loc   = (array) ( $payload['location'] ?? array() );
		$off   = self::TZ[ $ev['timezone'] ?? 'WITA' ] ?? '+08:00';
		$start = ! empty( $ev['date'] ) ? $ev['date'] . 'T' . ( ! empty( $ev['timeStart'] ) ? $ev['timeStart'] : '00:00' ) . ':00' . $off : '';
		$end   = ! empty( $ev['date'] ) ? $ev['date'] . 'T' . ( ! empty( $ev['timeEnd'] ) ? $ev['timeEnd'] : ( ! empty( $ev['timeStart'] ) ? gmdate( 'H:i', strtotime( '2000-01-01 ' . $ev['timeStart'] ) + 7200 ) : '23:59' ) ) . ':00' . $off : '';
		$q     = trim( (string) ( $loc['mapQuery'] ?? '' ) ) ? $loc['mapQuery'] : ( $loc['address'] ?? '' );
		$guest = self::guest();
		$types = class_exists( 'UDB_Types' ) ? UDB_Types::all() : array();

		$ctx['_'] = array(
			'tamu'         => $guest ? $guest : (string) ( $payload['cover']['defaultGuestName'] ?? '' ),
			'ada_tamu'     => '' !== $guest,
			'judul'        => (string) ( $payload['meta']['title'] ?? '' ),
			'url'          => (string) ( $args['url'] ?? home_url( '/' ) ),
			'tema'         => $t['key'],
			'jenis'        => $type,
			'jenis_nama'   => (string) ( $types[ $type ]['label'] ?? '' ),
			'mulai_iso'    => $start,
			'tahun'        => gmdate( 'Y' ),
			'peta_url'     => ! empty( $loc['mapUrl'] ) ? $loc['mapUrl'] : ( $q ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q ) : '' ),
			'kalender_url' => $start ? add_query_arg(
				array(
					'action'   => 'TEMPLATE',
					'text'     => rawurlencode( (string) ( $payload['meta']['title'] ?? '' ) ),
					'dates'    => gmdate( 'Ymd\THis\Z', strtotime( $start ) ) . '/' . gmdate( 'Ymd\THis\Z', strtotime( $end ) ),
					'location' => rawurlencode( (string) ( $ev['venue'] ?? $q ) ),
				),
				'https://calendar.google.com/calendar/render'
			) : '',
		);
		return apply_filters( 'uvs_context', $ctx, $t, $payload, $args );
	}

	/** Partial bawaan untuk {{> nama}}. */
	public static function partials( $ctx ) {
		$audio = (string) ( $ctx['media']['audio'] ?? '' );
		$q     = trim( (string) ( $ctx['location']['mapQuery'] ?? '' ) ) ? $ctx['location']['mapQuery'] : ( $ctx['location']['address'] ?? '' );
		$cta   = (string) ( $ctx['cover']['ctaButtonText'] ?? '' );
		$p     = array(
			'interaksi'     => '<div id="udb-slot-sebelum-penutup" class="uvs-slot"></div>',
			'tombol_buka'   => '<button type="button" class="uvs-buka" data-uvs-buka>' . esc_html( $cta ? $cta : __( 'Buka Undangan', 'uvasara-studio' ) ) . '</button>',
			'hitung_mundur' => $ctx['_']['mulai_iso'] ? '<div class="uvs-countdown" data-uvs-countdown="' . esc_attr( $ctx['_']['mulai_iso'] ) . '">'
				. '<span><b data-d>00</b><small>' . esc_html__( 'Hari', 'uvasara-studio' ) . '</small></span>'
				. '<span><b data-h>00</b><small>' . esc_html__( 'Jam', 'uvasara-studio' ) . '</small></span>'
				. '<span><b data-m>00</b><small>' . esc_html__( 'Menit', 'uvasara-studio' ) . '</small></span>'
				. '<span><b data-s>00</b><small>' . esc_html__( 'Detik', 'uvasara-studio' ) . '</small></span></div>' : '',
			'musik'         => $audio ? '<button type="button" class="uvs-musik" data-uvs-musik aria-label="' . esc_attr__( 'Putar atau hentikan musik', 'uvasara-studio' ) . '"><span aria-hidden="true">♪</span></button><audio data-uvs-audio src="' . esc_url( $audio ) . '" loop preload="none"></audio>' : '',
			'peta'          => $q ? '<iframe class="uvs-peta" title="' . esc_attr__( 'Peta lokasi', 'uvasara-studio' ) . '" src="' . esc_url( 'https://maps.google.com/maps?q=' . rawurlencode( $q ) . '&z=15&output=embed' ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>' : '',
			'kalender'      => $ctx['_']['kalender_url'] ? '<a class="uvs-kalender" href="' . esc_url( $ctx['_']['kalender_url'] ) . '" target="_blank" rel="noopener">' . esc_html( (string) ( $ctx['letter']['calendarButtonText'] ?? '' ) ? $ctx['letter']['calendarButtonText'] : __( 'Simpan ke Kalender', 'uvasara-studio' ) ) . '</a>' : '',
		);
		return apply_filters( 'uvs_partials', $p, $ctx );
	}

	/** Cetak halaman lengkap. */
	public static function page( $t, $payload, $args ) {
		$ctx    = self::context( $t, $payload, $args );
		$body   = UVS_Engine::render( $t['html'], $ctx, self::partials( $ctx ) );
		$errors = UVS_Engine::$errors;
		$title  = (string) ( $payload['meta']['title'] ?? '' );
		$desc   = $ctx['_']['ada_tamu'] ? sprintf( 'Kepada Yth. %1$s — %2$s', $ctx['_']['tamu'], $payload['meta']['description'] ?? '' ) : (string) ( $payload['meta']['description'] ?? '' );
		$colors = ! empty( $t['colors']['use'] ) ? $t['colors'] : UVS_Tema::palette_colors( $payload['design']['theme'] ?? 'emas' );
		$open   = ! empty( $args['options']['skipCover'] );
		$image  = method_exists( 'UDB_Schema', 'share_image' ) ? UDB_Schema::share_image( $payload ) : '';
		?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-style="<?php echo esc_attr( UVS_Tema::style_of( $t ) ); ?>" data-udb-type="<?php echo esc_attr( $payload['type'] ?? '' ); ?>" class="uvs<?php echo $open ? ' uvs-terbuka' : ''; ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
<meta name="theme-color" content="<?php echo esc_attr( $colors['ink'] ); ?>">
<title><?php echo esc_html( $title ); ?></title>
<meta name="description" content="<?php echo esc_attr( $desc ); ?>">
<?php if ( ! empty( $args['noindex'] ) ) : ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<link rel="canonical" href="<?php echo esc_url( $args['url'] ?? home_url( '/' ) ); ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $desc ); ?>">
<meta property="og:url" content="<?php echo esc_url( $args['url'] ?? home_url( '/' ) ); ?>">
<?php if ( $image ) : ?><meta property="og:image" content="<?php echo esc_url( $image ); ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<?php wp_site_icon(); ?>
<?php echo UVS_Tema::fonts_tag( $t ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<style id="uvs-dasar">html{<?php echo UVS_Tema::color_vars( $colors ); // phpcs:ignore WordPress.Security.EscapeOutput ?>}[data-uvs-reveal]{opacity:0;transform:translateY(18px);transition:opacity .8s ease,transform .8s ease}[data-uvs-reveal].is-in{opacity:1;transform:none}@media (prefers-reduced-motion:reduce){[data-uvs-reveal]{opacity:1;transform:none;transition:none}}.uvs-peta{display:block;width:100%;min-height:260px;border:0}.uvs-slot:empty{display:none}</style>
<style id="uvs-tema"><?php echo UVS_Tema::css( $t ); // phpcs:ignore WordPress.Security.EscapeOutput -- CSS ditulis administrator. ?></style>
<?php do_action( 'udb_invitation_head', $payload, $args ); ?>
</head>
<body class="uvs-body">
<?php if ( UVS_Tema::$force && $errors ) : ?>
<div style="position:sticky;top:0;z-index:99999;background:#9b2226;color:#fff;font:13px/1.5 system-ui,sans-serif;padding:10px 14px"><strong><?php esc_html_e( 'Periksa templat:', 'uvasara-studio' ); ?></strong> <?php echo esc_html( implode( ' ', array_unique( $errors ) ) ); ?></div>
<?php endif; ?>
<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- templat administrator; nilai isian di-escape oleh UVS_Engine. ?>
<?php do_action( 'udb_invitation_footer', $payload, $args ); ?>
<script src="<?php echo esc_url( UVS_URL . 'assets/runtime.js?ver=' . UVS_VERSION ); ?>"></script>
<?php if ( '' !== trim( $t['js'] ) ) : ?>
<script id="uvs-tema-js"><?php echo str_ireplace( '</script', '<\/script', $t['js'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- JS ditulis administrator. ?></script>
<?php endif; ?>
</body>
</html>
		<?php
	}
}
