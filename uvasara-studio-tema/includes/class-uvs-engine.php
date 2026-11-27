<?php
/**
 * Mesin templat kecil bergaya Mustache untuk tema HTML.
 *
 * Sintaks:
 *   {{ cover.heroNames }}             nilai isian (selalu di-escape)
 *   {{ event.date | tanggal }}        dengan filter: tanggal, hari, tgl, bulan, tahun, jam, nl2br,
 *                                     upper, lower, url, atau:teks-cadangan
 *   {{{ letter.greeting }}}           HTML terbatas (disaring wp_kses_post)
 *   {{#participants.items}}...{{/participants.items}}   ulangi daftar; di dalamnya {{name}}, {{@index}}
 *   {{#location.show}}...{{/location.show}}              tampil bila isian terisi/aktif
 *   {{^event.sessions}}...{{/event.sessions}}            tampil bila kosong
 *   {{> interaksi}}                   partial bawaan (lihat UVS_Render::partials())
 *   {{! komentar }}
 *
 * @package UvasaraStudio
 */

defined( 'ABSPATH' ) || exit;

class UVS_Engine {

	/** Peringatan dari render terakhir (ditampilkan ke admin saat pratinjau). */
	public static $errors = array();

	const DAYS   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
	const MONTHS = array( 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );

	public static function render( $tpl, $ctx, $partials = array() ) {
		self::$errors = array();
		return self::run( self::parse( (string) $tpl ), array( $ctx ), $partials );
	}

	/* ------------------------------------------------------------------ */
	/* Parser                                                              */
	/* ------------------------------------------------------------------ */

	public static function parse( $tpl ) {
		$root  = array( 'children' => array() );
		$stack = array( &$root );
		$pos   = 0;
		preg_match_all( '/\{\{\{\s*(.+?)\s*\}\}\}|\{\{\s*([#^\/>!]?)\s*(.*?)\s*\}\}/s', $tpl, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $m as $tag ) {
			$start = $tag[0][1];
			$top   = &$stack[ count( $stack ) - 1 ];
			if ( $start > $pos ) {
				$top['children'][] = array( 't' => 'text', 'v' => substr( $tpl, $pos, $start - $pos ) );
			}
			$pos = $start + strlen( $tag[0][0] );
			if ( isset( $tag[1] ) && -1 !== $tag[1][1] && '' !== $tag[1][0] ) {
				$top['children'][] = self::var_node( $tag[1][0], true );
				continue;
			}
			$sig  = $tag[2][0];
			$body = $tag[3][0];
			if ( '!' === $sig ) {
				continue;
			}
			if ( '>' === $sig ) {
				$top['children'][] = array( 't' => 'partial', 'name' => sanitize_key( $body ) );
			} elseif ( '#' === $sig || '^' === $sig ) {
				$top['children'][] = array( 't' => 'sec', 'path' => trim( $body ), 'inv' => '^' === $sig, 'children' => array() );
				$stack[]           = &$top['children'][ count( $top['children'] ) - 1 ];
			} elseif ( '/' === $sig ) {
				if ( count( $stack ) > 1 && $stack[ count( $stack ) - 1 ]['path'] === trim( $body ) ) {
					array_pop( $stack );
				} else {
					/* translators: %s: section name */
					self::$errors[] = sprintf( __( 'Penutup {{/%s}} tidak punya pembuka yang cocok.', 'uvasara-studio' ), trim( $body ) );
				}
			} else {
				$top['children'][] = self::var_node( $body, false );
			}
			unset( $top );
		}
		$top = &$stack[ count( $stack ) - 1 ];
		if ( $pos < strlen( $tpl ) ) {
			$top['children'][] = array( 't' => 'text', 'v' => substr( $tpl, $pos ) );
		}
		unset( $top );
		while ( count( $stack ) > 1 ) {
			$open = array_pop( $stack );
			/* translators: %s: section name */
			self::$errors[] = sprintf( __( 'Bagian {{#%s}} belum ditutup.', 'uvasara-studio' ), $open['path'] );
		}
		return $root['children'];
	}

	private static function var_node( $expr, $raw ) {
		$parts = array_map( 'trim', explode( '|', $expr ) );
		return array( 't' => 'var', 'path' => array_shift( $parts ), 'filters' => $parts, 'raw' => $raw );
	}

	/* ------------------------------------------------------------------ */
	/* Render                                                              */
	/* ------------------------------------------------------------------ */

	private static function run( $nodes, $stack, $partials ) {
		$out = '';
		foreach ( $nodes as $n ) {
			switch ( $n['t'] ) {
				case 'text':
					$out .= $n['v'];
					break;
				case 'var':
					$out .= self::output( self::lookup( $n['path'], $stack ), $n['filters'], $n['raw'] );
					break;
				case 'partial':
					if ( isset( $partials[ $n['name'] ] ) ) {
						$p    = $partials[ $n['name'] ];
						$out .= is_callable( $p ) ? (string) call_user_func( $p ) : (string) $p;
					} else {
						/* translators: %s: partial name */
						self::$errors[] = sprintf( __( 'Partial {{> %s}} tidak dikenal.', 'uvasara-studio' ), $n['name'] );
					}
					break;
				case 'sec':
					$v = self::lookup( $n['path'], $stack );
					if ( $n['inv'] ) {
						if ( self::is_empty( $v ) ) {
							$out .= self::run( $n['children'], $stack, $partials );
						}
					} elseif ( is_array( $v ) && $v && array_keys( $v ) === range( 0, count( $v ) - 1 ) ) {
						$count = count( $v );
						foreach ( $v as $i => $item ) {
							$frame           = is_array( $item ) ? $item : array( '.' => $item );
							$frame['@index'] = $i + 1;
							$frame['@first'] = 0 === $i;
							$frame['@last']  = $i === $count - 1;
							$frame['.']      = $frame['.'] ?? $item;
							$out            .= self::run( $n['children'], array_merge( $stack, array( $frame ) ), $partials );
						}
					} elseif ( ! self::is_empty( $v ) ) {
						$out .= self::run( $n['children'], is_array( $v ) ? array_merge( $stack, array( $v ) ) : $stack, $partials );
					}
					break;
			}
		}
		return $out;
	}

	private static function is_empty( $v ) {
		return null === $v || false === $v || '' === $v || '0' === $v || 0 === $v || ( is_array( $v ) && ! $v );
	}

	/** Cari nilai "a.b.c" dari konteks terdalam ke terluar. */
	public static function lookup( $path, $stack ) {
		if ( '.' === $path ) {
			$top = end( $stack );
			return $top['.'] ?? $top;
		}
		$segs  = explode( '.', $path );
		$first = array_shift( $segs );
		for ( $i = count( $stack ) - 1; $i >= 0; $i-- ) {
			if ( is_array( $stack[ $i ] ) && array_key_exists( $first, $stack[ $i ] ) ) {
				$v = $stack[ $i ][ $first ];
				foreach ( $segs as $s ) {
					if ( ! is_array( $v ) || ! array_key_exists( $s, $v ) ) {
						return null;
					}
					$v = $v[ $s ];
				}
				return $v;
			}
		}
		return null;
	}

	private static function output( $v, $filters, $raw ) {
		if ( is_array( $v ) ) {
			$v = '';
		}
		$v      = is_bool( $v ) ? ( $v ? '1' : '' ) : (string) $v;
		$escape = 'html';
		foreach ( $filters as $f ) {
			$arg = '';
			if ( false !== strpos( $f, ':' ) ) {
				list( $f, $arg ) = array_map( 'trim', explode( ':', $f, 2 ) );
			}
			switch ( strtolower( $f ) ) {
				case 'atau':
					$v = '' === trim( $v ) ? $arg : $v;
					break;
				case 'tanggal':
					$v = self::date( $v, 'full' );
					break;
				case 'hari':
					$v = self::date( $v, 'day' );
					break;
				case 'tgl':
					$v = self::date( $v, 'd' );
					break;
				case 'bulan':
					$v = self::date( $v, 'month' );
					break;
				case 'tahun':
					$v = self::date( $v, 'year' );
					break;
				case 'jam':
					$v = preg_match( '/^(\d{2}):(\d{2})/', $v, $mm ) ? $mm[1] . '.' . $mm[2] : $v;
					break;
				case 'upper':
					$v = mb_strtoupper( $v );
					break;
				case 'lower':
					$v = mb_strtolower( $v );
					break;
				case 'nl2br':
					$escape = 'nl2br';
					break;
				case 'url':
					$escape = 'url';
					break;
			}
		}
		if ( $raw ) {
			return wp_kses_post( $v );
		}
		if ( 'url' === $escape ) {
			return esc_url( $v );
		}
		if ( 'nl2br' === $escape ) {
			return nl2br( esc_html( $v ) );
		}
		return esc_html( $v );
	}

	public static function date( $ymd, $part ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', (string) $ymd, $m ) ) {
			return (string) $ymd;
		}
		$w = (int) gmdate( 'w', gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] ) );
		switch ( $part ) {
			case 'day':
				return self::DAYS[ $w ];
			case 'd':
				return (string) (int) $m[3];
			case 'month':
				return self::MONTHS[ (int) $m[2] - 1 ];
			case 'year':
				return $m[1];
			default:
				return self::DAYS[ $w ] . ', ' . (int) $m[3] . ' ' . self::MONTHS[ (int) $m[2] - 1 ] . ' ' . $m[1];
		}
	}
}
