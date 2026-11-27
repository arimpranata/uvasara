<?php
/**
 * Data tema studio dan sambungannya ke Undangan Digital Bali.
 *
 * Setiap tema studio menjadi satu "Gaya desain" (design.style = "studio-{kunci}"), sehingga
 * pemilik undangan memilihnya seperti Klasik atau Pointilis dan semua isian undangan tetap dipakai.
 *
 * Mode:
 * - skin : CSS (dan JS opsional) di atas tata letak undangan standar. Semua fitur tetap jalan.
 * - html : tata letak ditulis sendiri dengan placeholder {{isian}}; blok interaktif lewat partial.
 *
 * @package UvasaraStudio
 */

defined( 'ABSPATH' ) || exit;

class UVS_Tema {

	const CPT    = 'uvs_tema';
	const META   = '_uvs_data';
	const PREFIX = 'studio-';

	/** Tema yang sedang dipratinjau admin (belum tentu tersimpan/terbit). */
	public static $force = null;

	private static $published = null;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'udb_schema_sections', array( __CLASS__, 'style_options' ), 20, 2 );
		add_action( 'udb_invitation_head', array( __CLASS__, 'head' ), 20, 2 );
		add_action( 'udb_invitation_footer', array( __CLASS__, 'footer' ), 50, 2 );
		add_filter( 'udb_render_custom', array( __CLASS__, 'render_custom' ), 10, 3 );
		add_filter( 'udb_style_art_style', array( __CLASS__, 'art' ), 10, 2 );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'label'           => __( 'Tema Studio', 'uvasara-studio' ),
				'public'          => false,
				'show_ui'         => false,
				'supports'        => array( 'title' ),
				'rewrite'         => false,
				'query_var'       => false,
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	public static function defaults() {
		return array(
			'key'     => '',
			'mode'    => 'skin',
			'desc'    => '',
			'css'     => '',
			'html'    => '',
			'js'      => '',
			'fonts'   => '',
			'colors'  => array( 'use' => 0, 'accent' => '#8F6B00', 'light' => '#E9D8C4', 'ink' => '#1F1611', 'seal' => '#6F2A1E' ),
			'types'   => array(),
			'version' => 0,
			'history' => array(),
		);
	}

	/** Tema dari post (id atau WP_Post). */
	public static function get( $post ) {
		$post = get_post( $post );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		$d = get_post_meta( $post->ID, self::META, true );
		$d = array_merge( self::defaults(), is_array( $d ) ? $d : array() );
		$d['colors'] = array_merge( self::defaults()['colors'], (array) $d['colors'] );
		$d['id']     = $post->ID;
		$d['name']   = $post->post_title;
		$d['status'] = $post->post_status;
		return $d;
	}

	public static function save_data( $id, $data ) {
		$keep = array_intersect_key( $data, self::defaults() );
		update_post_meta( $id, self::META, wp_slash( $keep ) );
		self::$published = null;
	}

	public static function all() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::CPT, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 200, 'orderby' => 'modified', 'order' => 'DESC' ) ) as $p ) {
			$out[] = self::get( $p );
		}
		return $out;
	}

	/** Tema terbit: kunci => data. */
	public static function published() {
		if ( null === self::$published ) {
			self::$published = array();
			foreach ( get_posts( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
				$t = self::get( $p );
				if ( $t['key'] ) {
					self::$published[ $t['key'] ] = $t;
				}
			}
		}
		return self::$published;
	}

	public static function style_of( $t ) {
		return self::PREFIX . $t['key'];
	}

	/** Tema untuk nilai design.style tertentu (tema pratinjau didahulukan). */
	public static function by_style( $style ) {
		$style = (string) $style;
		if ( self::$force && self::style_of( self::$force ) === $style ) {
			return self::$force;
		}
		if ( 0 !== strpos( $style, self::PREFIX ) ) {
			return null;
		}
		$all = self::published();
		$key = substr( $style, strlen( self::PREFIX ) );
		return $all[ $key ] ?? null;
	}

	public static function key_taken( $key, $except_id = 0 ) {
		foreach ( get_posts( array( 'post_type' => self::CPT, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			if ( (int) $id !== (int) $except_id ) {
				$d = get_post_meta( $id, self::META, true );
				if ( is_array( $d ) && ( $d['key'] ?? '' ) === $key ) {
					return true;
				}
			}
		}
		return in_array( $key, array( 'bali', 'klasik', 'pointilis', 'postmodern' ), true );
	}

	public static function unique_key( $base, $except_id = 0 ) {
		$base = substr( sanitize_title( $base ), 0, 30 );
		$base = $base ? $base : 'tema';
		$key  = $base;
		$i    = 2;
		while ( self::key_taken( $key, $except_id ) ) {
			$key = substr( $base, 0, 27 ) . '-' . $i++;
		}
		return $key;
	}

	/** Jumlah undangan yang memakai gaya tema ini. */
	public static function usage( $t ) {
		global $wpdb;
		if ( ! $t['key'] || ! class_exists( 'UDB_Schema' ) ) {
			return 0;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s", UDB_Schema::META_KEY, '%' . $wpdb->esc_like( '"' . self::style_of( $t ) . '"' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/* ------------------------------------------------------------------ */
	/* Warna & CSS                                                         */
	/* ------------------------------------------------------------------ */

	private static function rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	private static function mix( $a, $b, $t ) {
		return array( (int) round( $a[0] + ( $b[0] - $a[0] ) * $t ), (int) round( $a[1] + ( $b[1] - $a[1] ) * $t ), (int) round( $a[2] + ( $b[2] - $a[2] ) * $t ) );
	}

	/** Variabel warna --udb-* (format "r g b") dari empat warna dasar. */
	public static function color_vars( $c ) {
		$acc   = self::rgb( $c['accent'] );
		$light = self::rgb( $c['light'] );
		$ink   = self::rgb( $c['ink'] );
		$vars  = array(
			'accent'       => $acc,
			'accent-dark'  => self::mix( $acc, array( 0, 0, 0 ), 0.2 ),
			'accent-light' => $light,
			'accent-soft'  => self::mix( $light, array( 255, 255, 255 ), 0.8 ),
			'gild'         => self::mix( $acc, $light, 0.5 ),
			'ink'          => $ink,
			'seal'         => self::rgb( $c['seal'] ),
		);
		$out = '';
		foreach ( $vars as $k => $v ) {
			$out .= '--udb-' . $k . ':' . implode( ' ', $v ) . '!important;';
		}
		return $out;
	}

	/** Warna dari palet Undangan Digital Bali (untuk mode HTML bila tema tidak memakai warna sendiri). */
	public static function palette_colors( $key ) {
		$p = class_exists( 'UDB_Types' ) ? UDB_Types::palettes() : array();
		$p = $p[ $key ] ?? ( $p['emas'] ?? array( 'accent' => '#8F6B00', 'light' => '#E9D8C4', 'ink' => '#1F1611', 'seal' => '#6F2A1E' ) );
		return array( 'accent' => $p['accent'], 'light' => $p['light'], 'ink' => $p['ink'], 'seal' => $p['seal'] ?? $p['accent'] );
	}

	/** CSS tema dengan @tema diganti selektor gaya, dan tanpa penutup </style>. */
	public static function css( $t ) {
		$css = str_replace( '@tema', '[data-style="' . self::style_of( $t ) . '"]', (string) $t['css'] );
		return str_ireplace( '</style', '<\/style', $css );
	}

	public static function fonts_tag( $t ) {
		return $t['fonts'] ? '<link rel="stylesheet" href="' . esc_url( $t['fonts'] ) . '">' . "\n" : '';
	}

	/* ------------------------------------------------------------------ */
	/* Sambungan ke Undangan Digital Bali                                  */
	/* ------------------------------------------------------------------ */

	public static function allowed_for( $t, $type ) {
		return empty( $t['types'] ) || in_array( $type, (array) $t['types'], true );
	}

	/** Tambahkan tema terbit (dan tema pratinjau) ke pilihan "Gaya desain". */
	public static function style_options( $sections, $type = '' ) {
		if ( ! isset( $sections['design']['fields']['style']['options'] ) ) {
			return $sections;
		}
		$list = self::published();
		if ( self::$force ) {
			$list[ self::$force['key'] ] = self::$force;
		}
		foreach ( $list as $t ) {
			if ( ! $type || self::allowed_for( $t, $type ) ) {
				$sections['design']['fields']['style']['options'][ self::style_of( $t ) ] = $t['name'];
			}
		}
		return $sections;
	}

	/** Mode skin: muat font, warna, dan CSS tema di kepala undangan standar. */
	public static function head( $payload, $args ) {
		$t = self::by_style( $payload['design']['style'] ?? '' );
		if ( ! $t || 'skin' !== $t['mode'] ) {
			return;
		}
		echo self::fonts_tag( $t ); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url di dalam.
		echo '<style id="uvs-tema">';
		if ( ! empty( $t['colors']['use'] ) ) {
			echo 'html{' . self::color_vars( $t['colors'] ) . '}'; // phpcs:ignore WordPress.Security.EscapeOutput -- dibangun dari warna hex tervalidasi.
		}
		echo self::css( $t ); // phpcs:ignore WordPress.Security.EscapeOutput -- CSS ditulis administrator.
		echo "</style>\n";
	}

	/** Mode skin: JS tema (opsional) di akhir halaman. */
	public static function footer( $payload, $args ) {
		$t = self::by_style( $payload['design']['style'] ?? '' );
		if ( $t && 'skin' === $t['mode'] && '' !== trim( $t['js'] ) ) {
			echo '<script id="uvs-tema-js">' . str_ireplace( '</script', '<\/script', $t['js'] ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- JS ditulis administrator.
		}
	}

	/** Mode HTML: render seluruh halaman dengan templat tema. */
	public static function render_custom( $handled, $payload, $args ) {
		if ( $handled ) {
			return $handled;
		}
		$t = self::by_style( $payload['design']['style'] ?? '' );
		if ( ! $t || 'html' !== $t['mode'] || '' === trim( $t['html'] ) ) {
			return false;
		}
		UVS_Render::page( $t, $payload, $args );
		return true;
	}

	/** Warna kartu pilihan gaya di editor portal. */
	public static function art( $style, $key ) {
		$t = self::by_style( $key );
		if ( ! $t ) {
			return $style;
		}
		$c = ! empty( $t['colors']['use'] ) ? $t['colors'] : array( 'accent' => '#8F6B00', 'light' => '#E9D8C4', 'ink' => '#2f2620' );
		return sprintf( 'background:linear-gradient(135deg,%1$s 0 34%%,%2$s 34%% 67%%,%3$s 67%%)', sanitize_hex_color( $c['ink'] ), sanitize_hex_color( $c['accent'] ), sanitize_hex_color( $c['light'] ) );
	}
}
