<?php
/**
 * Dasbor admin: ringkasan Pesanan, Reseller, dan Voucher dengan saringan periode.
 * Grafik dibuat sebagai SVG di server (tanpa pustaka eksternal, tanpa data keluar situs).
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Dasbor {

	const SLUG = 'udb-dasbor';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . UDB_POST_TYPE, __( 'Dasbor Penjualan', 'undangan-digital-bali' ), __( 'Dasbor', 'undangan-digital-bali' ), 'manage_options', self::SLUG, array( __CLASS__, 'page' ), 0 );
	}

	/** Gaya dasbor juga dipakai halaman Pesanan, Reseller, dan Voucher. */
	public static function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $page, array( self::SLUG, 'udb-mitra', 'udb-pesanan', 'udb-voucher', 'udb-promo', 'udb-leads' ), true ) ) {
			wp_enqueue_style( 'udb-dasbor', UDB_URL . 'assets/admin/dasbor.css', array(), UDB_VERSION . '.' . filemtime( UDB_DIR . 'assets/admin/dasbor.css' ) );
		}
	}

	public static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'post_type' => UDB_POST_TYPE, 'page' => self::SLUG ), $args ), admin_url( 'edit.php' ) );
	}

	private static function rp( $n ) {
		return 'Rp' . number_format( (int) $n, 0, ',', '.' );
	}

	private static function rp_short( $n ) {
		$n = (int) $n;
		if ( $n >= 1000000000 ) {
			return 'Rp' . rtrim( rtrim( number_format( $n / 1000000000, 1, ',', '.' ), '0' ), ',' ) . ' M';
		}
		if ( $n >= 1000000 ) {
			return 'Rp' . rtrim( rtrim( number_format( $n / 1000000, 1, ',', '.' ), '0' ), ',' ) . ' jt';
		}
		if ( $n >= 1000 ) {
			return 'Rp' . number_format( $n / 1000, 0, ',', '.' ) . ' rb';
		}
		return 'Rp' . $n;
	}

	/* ------------------------------------------------------------------ */
	/* Periode                                                              */
	/* ------------------------------------------------------------------ */

	private static function periods() {
		return array(
			'7'   => __( '7 hari', 'undangan-digital-bali' ),
			'30'  => __( '30 hari', 'undangan-digital-bali' ),
			'90'  => __( '90 hari', 'undangan-digital-bali' ),
			'365' => __( '12 bulan', 'undangan-digital-bali' ),
			'all' => __( 'Semua', 'undangan-digital-bali' ),
		);
	}

	/**
	 * Rentang periode dalam GMT (kolom tabel disimpan GMT) dan pengelompokan grafik.
	 *
	 * @return array { from, to, prev_from, unit: day|month, buckets: [key => label] }
	 */
	private static function range( $p ) {
		global $wpdb;
		$now  = time();
		$off  = (int) round( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		$days = 'all' === $p ? 0 : (int) $p;
		if ( ! $days ) {
			$first = $wpdb->get_var( 'SELECT MIN(dibuat) FROM ' . UDB_Bayar::table() ); // phpcs:ignore WordPress.DB
			$start = $first ? strtotime( $first . ' UTC' ) : $now - 30 * DAY_IN_SECONDS;
			$days  = max( 30, (int) ceil( ( $now - $start ) / DAY_IN_SECONDS ) + 1 );
		}
		$local_today = strtotime( gmdate( 'Y-m-d', $now + $off ) . ' 00:00:00 UTC' ); // Tengah malam lokal, dinyatakan sebagai detik "lokal".
		$from_local  = $local_today - ( $days - 1 ) * DAY_IN_SECONDS;
		$unit        = $days <= 92 ? 'day' : 'month';
		$buckets     = array();
		if ( 'day' === $unit ) {
			for ( $t = $from_local; $t <= $local_today; $t += DAY_IN_SECONDS ) {
				$buckets[ gmdate( 'Y-m-d', $t ) ] = date_i18n( $days <= 7 ? 'D j' : 'j M', $t );
			}
		} else {
			$m   = (int) gmdate( 'n', $from_local );
			$y   = (int) gmdate( 'Y', $from_local );
			$end = gmdate( 'Y-m', $local_today );
			for ( $i = 0; $i < 60; $i++ ) {
				$key             = sprintf( '%04d-%02d', $y, $m );
				$buckets[ $key ] = date_i18n( 'M y', gmmktime( 0, 0, 0, $m, 1, $y ) );
				if ( $key === $end ) {
					break;
				}
				if ( ++$m > 12 ) {
					$m = 1;
					++$y;
				}
			}
		}
		return array(
			'from'      => gmdate( 'Y-m-d H:i:s', $from_local - $off ),
			'to'        => gmdate( 'Y-m-d H:i:s', $now ),
			'prev_from' => gmdate( 'Y-m-d H:i:s', $from_local - $off - $days * DAY_IN_SECONDS ),
			'unit'      => $unit,
			'off'       => $off,
			'buckets'   => $buckets,
			'days'      => $days,
			'all'       => 'all' === $p,
		);
	}

	/** Ekspresi SQL pengelompokan tanggal lokal untuk sebuah kolom GMT. */
	private static function bucket_sql( $col, $r ) {
		// Selalu dipakai di dalam $wpdb->prepare(), jadi tanda % ditulis ganda (%d akan dianggap placeholder).
		$fmt = 'day' === $r['unit'] ? '%%Y-%%m-%%d' : '%%Y-%%m';
		return "DATE_FORMAT(DATE_ADD($col, INTERVAL " . (int) $r['off'] . " SECOND), '$fmt')";
	}

	/** Isi deret grafik dari hasil query (kunci bucket => nilai). */
	private static function series( $rows, $r ) {
		$out = array_fill_keys( array_keys( $r['buckets'] ), 0 );
		foreach ( $rows as $row ) {
			if ( isset( $out[ $row->b ] ) ) {
				$out[ $row->b ] = (int) $row->v;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Komponen tampilan                                                    */
	/* ------------------------------------------------------------------ */

	/** Perubahan dibanding periode sebelumnya, mis. "▲ 12%". */
	private static function delta( $now, $prev ) {
		if ( ! $prev ) {
			return $now ? '<em class="udb-delta udb-delta--up">' . esc_html__( 'baru', 'undangan-digital-bali' ) . '</em>' : '';
		}
		$pct = (int) round( ( $now - $prev ) / $prev * 100 );
		$cls = $pct >= 0 ? 'up' : 'down';
		/* translators: %d: percent change vs previous period */
		return '<em class="udb-delta udb-delta--' . $cls . '" title="' . esc_attr__( 'dibanding periode sebelumnya', 'undangan-digital-bali' ) . '">' . ( $pct >= 0 ? '▲' : '▼' ) . ' ' . abs( $pct ) . '%</em>';
	}

	private static function kpi( $label, $value, $sub = '', $tone = '' ) {
		echo '<div class="udb-kpi' . ( $tone ? ' udb-kpi--' . esc_attr( $tone ) : '' ) . '"><span>' . esc_html( $label ) . '</span><b>' . wp_kses_post( $value ) . '</b>' . ( $sub ? '<small>' . wp_kses_post( $sub ) . '</small>' : '' ) . '</div>';
	}

	/**
	 * Grafik batang SVG.
	 *
	 * @param array  $data  label-kunci => nilai.
	 * @param array  $labels kunci => label sumbu.
	 * @param string $kind  money|count.
	 */
	private static function chart( $data, $labels, $kind = 'money', $title = '' ) {
		$vals = array_values( $data );
		$max  = max( 1, max( $vals ? $vals : array( 0 ) ) );
		$n    = max( 1, count( $vals ) );
		$w    = 760;
		$h    = 220;
		$pad  = array( 'l' => 54, 'r' => 8, 't' => 12, 'b' => 26 );
		$cw   = $w - $pad['l'] - $pad['r'];
		$ch   = $h - $pad['t'] - $pad['b'];
		$step = $cw / $n;
		$bw   = max( 2, min( 34, $step * .64 ) );
		// Garis bantu dengan nilai bulat.
		$mag  = pow( 10, floor( log10( $max ) ) );
		$nice = ceil( $max / $mag ) * $mag;
		$fmt  = function ( $v ) use ( $kind ) {
			return 'money' === $kind ? self::rp_short( $v ) : number_format_i18n( $v );
		};
		$svg  = '<svg class="udb-chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr( $title ) . '" preserveAspectRatio="none">';
		$svg .= '<defs><linearGradient id="udbBar" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b0604d"/><stop offset="1" stop-color="#7b5ca6"/></linearGradient></defs>';
		for ( $i = 0; $i <= 4; $i++ ) {
			$y    = $pad['t'] + $ch - $ch * $i / 4;
			$svg .= '<line x1="' . $pad['l'] . '" x2="' . ( $w - $pad['r'] ) . '" y1="' . round( $y, 1 ) . '" y2="' . round( $y, 1 ) . '" class="udb-chart__grid"/>';
			$svg .= '<text x="' . ( $pad['l'] - 6 ) . '" y="' . round( $y + 4, 1 ) . '" text-anchor="end" class="udb-chart__axis">' . esc_html( $fmt( $nice * $i / 4 ) ) . '</text>';
		}
		$keys  = array_keys( $data );
		$every = max( 1, (int) ceil( $n / 10 ) );
		foreach ( $vals as $i => $v ) {
			$bh  = $nice ? $ch * $v / $nice : 0;
			$x   = $pad['l'] + $step * $i + ( $step - $bw ) / 2;
			$lab = $labels[ $keys[ $i ] ] ?? $keys[ $i ];
			$svg .= '<rect x="' . round( $x, 1 ) . '" y="' . round( $pad['t'] + $ch - $bh, 1 ) . '" width="' . round( $bw, 1 ) . '" height="' . round( max( $v ? 2 : 0, $bh ), 1 ) . '" rx="' . min( 6, $bw / 3 ) . '" fill="url(#udbBar)"><title>' . esc_html( $lab . ': ' . ( 'money' === $kind ? self::rp( $v ) : number_format_i18n( $v ) ) ) . '</title></rect>';
			if ( 0 === $i % $every ) {
				$svg .= '<text x="' . round( $x + $bw / 2, 1 ) . '" y="' . ( $h - 8 ) . '" text-anchor="middle" class="udb-chart__axis">' . esc_html( $lab ) . '</text>';
			}
		}
		$svg .= '</svg>';
		$sum = array_sum( $vals );
		echo '<div class="udb-card udb-card--chart"><div class="udb-card__head"><h3>' . esc_html( $title ) . '</h3><span>' . esc_html( 'money' === $kind ? self::rp( $sum ) : number_format_i18n( $sum ) ) . '</span></div>' . $svg . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG dibangun dari nilai yang sudah di-escape.
	}

	/** Daftar batang horizontal (label, nilai, keterangan). */
	private static function bars( $title, $items, $kind = 'money' ) {
		$max = 1;
		foreach ( $items as $it ) {
			$max = max( $max, (int) $it[1] );
		}
		echo '<div class="udb-card"><div class="udb-card__head"><h3>' . esc_html( $title ) . '</h3></div>';
		if ( ! $items ) {
			echo '<p class="udb-empty">' . esc_html__( 'Belum ada data di periode ini.', 'undangan-digital-bali' ) . '</p></div>';
			return;
		}
		echo '<ul class="udb-bars">';
		foreach ( $items as $it ) {
			$pct = round( (int) $it[1] / $max * 100 );
			echo '<li><span class="udb-bars__label">' . esc_html( $it[0] ) . '</span><span class="udb-bars__track"><i style="width:' . (int) $pct . '%"></i></span><span class="udb-bars__val">' . esc_html( 'money' === $kind ? self::rp_short( $it[1] ) : number_format_i18n( $it[1] ) ) . ( isset( $it[2] ) ? ' <small>' . esc_html( $it[2] ) . '</small>' : '' ) . '</span></li>';
		}
		echo '</ul></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Halaman                                                              */
	/* ------------------------------------------------------------------ */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = array(
			'pesanan'  => __( 'Pesanan', 'undangan-digital-bali' ),
			'reseller' => __( 'Reseller', 'undangan-digital-bali' ),
			'voucher'  => __( 'Voucher', 'undangan-digital-bali' ),
		);
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'pesanan'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'pesanan';
		$p   = isset( $_GET['p'] ) ? sanitize_key( wp_unslash( $_GET['p'] ) ) : '30'; // phpcs:ignore WordPress.Security.NonceVerification
		$p   = isset( self::periods()[ $p ] ) ? $p : '30';
		$r   = self::range( $p );
		?>
		<div class="wrap udb-adm udb-dash">
			<div class="udb-dash__top">
				<div>
					<p class="udb-dash__kicker"><?php esc_html_e( 'Undangan Digital · Dasbor', 'undangan-digital-bali' ); ?></p>
					<h1><?php esc_html_e( 'Dasbor penjualan', 'undangan-digital-bali' ); ?></h1>
				</div>
				<nav class="udb-seg" aria-label="<?php esc_attr_e( 'Periode', 'undangan-digital-bali' ); ?>">
					<?php foreach ( self::periods() as $k => $l ) : ?>
						<a href="<?php echo esc_url( self::url( array( 'tab' => $tab, 'p' => $k ) ) ); ?>" class="<?php echo $p === (string) $k ? 'is-on' : ''; ?>"><?php echo esc_html( $l ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<nav class="udb-dtabs">
				<?php foreach ( $tabs as $k => $l ) : ?>
					<a href="<?php echo esc_url( self::url( array( 'tab' => $k, 'p' => $p ) ) ); ?>" class="<?php echo $tab === $k ? 'is-on' : ''; ?>"><?php echo esc_html( $l ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'reseller' === $tab ) {
				self::tab_reseller( $r );
			} elseif ( 'voucher' === $tab ) {
				self::tab_voucher( $r );
			} else {
				self::tab_pesanan( $r );
			}
			?>
		</div>
		<?php
	}

	/* ------------------------------ Pesanan ----------------------------- */

	private static function tab_pesanan( $r ) {
		global $wpdb;
		$t    = UDB_Bayar::table();
		$date = 'COALESCE(diputus, dibuat)';
		// phpcs:disable WordPress.DB
		$cur  = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(jumlah),0) s, COALESCE(SUM(diskon),0) d, COALESCE(SUM(promo_diskon),0) p FROM $t WHERE status = 'lunas' AND $date >= %s", $r['from'] ) );
		$prev = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(jumlah),0) s FROM $t WHERE status = 'lunas' AND $date >= %s AND $date < %s", $r['prev_from'], $r['from'] ) );
		$made = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE dibuat >= %s", $r['from'] ) );
		$made_paid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE dibuat >= %s AND status = 'lunas'", $r['from'] ) );
		$wait = $wpdb->get_row( "SELECT COUNT(*) n, COALESCE(SUM(jumlah),0) s FROM $t WHERE status = 'verifikasi'" );
		$open = $wpdb->get_row( "SELECT COUNT(*) n, COALESCE(SUM(jumlah),0) s FROM $t WHERE status = 'menunggu'" );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . self::bucket_sql( $date, $r ) . " b, SUM(jumlah) v FROM $t WHERE status = 'lunas' AND $date >= %s GROUP BY b", $r['from'] ) );
		$cnt  = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . self::bucket_sql( 'dibuat', $r ) . " b, COUNT(*) v FROM $t WHERE dibuat >= %s GROUP BY b", $r['from'] ) );
		$pkt  = $wpdb->get_results( $wpdb->prepare( "SELECT paket k, COUNT(*) n, SUM(jumlah) s FROM $t WHERE status = 'lunas' AND $date >= %s GROUP BY paket ORDER BY s DESC", $r['from'] ) );
		$jns  = $wpdb->get_results( $wpdb->prepare( "SELECT jenis k, COUNT(*) n, SUM(jumlah) s FROM $t WHERE status = 'lunas' AND $date >= %s GROUP BY jenis ORDER BY s DESC", $r['from'] ) );
		$sts  = wp_list_pluck( $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) n FROM $t WHERE dibuat >= %s GROUP BY status", $r['from'] ) ), 'n', 'status' );
		$need = $wpdb->get_results( "SELECT * FROM $t WHERE status = 'verifikasi' ORDER BY diunggah ASC, id ASC LIMIT 6" );
		// phpcs:enable
		$paket  = UDB_Paket::all();
		$labels = UDB_Bayar::status_labels();
		$avg    = $cur->n ? (int) round( $cur->s / $cur->n ) : 0;
		$conv   = $made ? round( $made_paid / $made * 100 ) : 0;
		$link   = admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-pesanan' );
		?>
		<div class="udb-kpis">
			<?php
			self::kpi( __( 'Pendapatan', 'undangan-digital-bali' ), esc_html( self::rp( $cur->s ) ) . ( $r['all'] ? '' : self::delta( (int) $cur->s, (int) $prev->s ) ), esc_html( sprintf( _n( '%d pesanan lunas', '%d pesanan lunas', (int) $cur->n, 'undangan-digital-bali' ), (int) $cur->n ) ), 'hero' );
			self::kpi( __( 'Rata-rata per pesanan', 'undangan-digital-bali' ), esc_html( self::rp( $avg ) ) );
			self::kpi( __( 'Konversi pembayaran', 'undangan-digital-bali' ), esc_html( $conv . '%' ), esc_html( sprintf( __( '%1$d dari %2$d pesanan dibuat', 'undangan-digital-bali' ), $made_paid, $made ) ) );
			self::kpi( __( 'Menunggu verifikasi', 'undangan-digital-bali' ), esc_html( number_format_i18n( (int) $wait->n ) ), esc_html( self::rp( $wait->s ) ), (int) $wait->n ? 'warn' : '' );
			self::kpi( __( 'Belum dibayar', 'undangan-digital-bali' ), esc_html( number_format_i18n( (int) $open->n ) ), esc_html( self::rp( $open->s ) ) );
			self::kpi( __( 'Diskon diberikan', 'undangan-digital-bali' ), esc_html( self::rp( $cur->d + $cur->p ) ), esc_html( sprintf( __( 'promo %1$s · voucher %2$s', 'undangan-digital-bali' ), self::rp( $cur->p ), self::rp( $cur->d ) ) ) );
			?>
		</div>
		<div class="udb-dgrid udb-dgrid--2-1">
			<?php self::chart( self::series( $rows, $r ), $r['buckets'], 'money', __( 'Pendapatan lunas', 'undangan-digital-bali' ) ); ?>
			<div class="udb-card">
				<div class="udb-card__head"><h3><?php esc_html_e( 'Perlu diverifikasi', 'undangan-digital-bali' ); ?></h3><a href="<?php echo esc_url( add_query_arg( 'status', 'verifikasi', $link ) ); ?>"><?php esc_html_e( 'Buka semua →', 'undangan-digital-bali' ); ?></a></div>
				<?php if ( ! $need ) : ?>
					<p class="udb-empty"><?php esc_html_e( 'Tidak ada bukti transfer yang menunggu. 🎉', 'undangan-digital-bali' ); ?></p>
				<?php else : ?>
					<ul class="udb-list">
						<?php foreach ( $need as $o ) : ?>
							<?php $u = get_userdata( $o->user_id ); ?>
							<li><div><strong><?php echo esc_html( $o->kode ); ?></strong><small><?php echo esc_html( ( $u ? $u->display_name : '—' ) . ' · ' . ( $paket[ $o->paket ]['nama'] ?? $o->paket ) ); ?></small></div><b><?php echo esc_html( self::rp( $o->jumlah ) ); ?></b></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<div class="udb-dgrid udb-dgrid--3">
			<?php
			self::bars(
				__( 'Pendapatan per paket', 'undangan-digital-bali' ),
				array_map( function ( $x ) use ( $paket ) { return array( $paket[ $x->k ]['nama'] ?? $x->k, $x->s, sprintf( '· %d', $x->n ) ); }, $pkt )
			);
			self::bars(
				__( 'Jenis pesanan', 'undangan-digital-bali' ),
				array_map( function ( $x ) { return array( UDB_Bayar::jenis_label( $x->k ), $x->s, sprintf( '· %d', $x->n ) ); }, $jns )
			);
			$st_items = array();
			foreach ( $labels as $k => $l ) {
				if ( ! empty( $sts[ $k ] ) ) {
					$st_items[] = array( $l, (int) $sts[ $k ] );
				}
			}
			self::bars( __( 'Status pesanan yang dibuat', 'undangan-digital-bali' ), $st_items, 'count' );
			?>
		</div>
		<?php self::chart( self::series( $cnt, $r ), $r['buckets'], 'count', __( 'Pesanan dibuat', 'undangan-digital-bali' ) ); ?>
		<?php
	}

	/* ------------------------------ Reseller ---------------------------- */

	private static function tab_reseller( $r ) {
		global $wpdb;
		$k    = UDB_Mitra::table();
		$t    = UDB_Bayar::table();
		$date = 'COALESCE(p.diputus, p.dibuat)';
		$all  = get_users( array( 'meta_key' => UDB_Mitra::CODE_META, 'fields' => array( 'ID' ), 'number' => 2000 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$act  = 0;
		$clk  = 0;
		foreach ( $all as $u ) {
			$act += UDB_Mitra::is_active( $u->ID ) ? 1 : 0;
			$clk += (int) get_user_meta( $u->ID, UDB_Mitra::CLICK_META, true );
		}
		$refs = (int) ( new WP_User_Query( array( 'meta_key' => UDB_Mitra::REF_META, 'meta_compare' => 'EXISTS', 'fields' => 'ID', 'count_total' => true, 'number' => 1 ) ) )->get_total(); // phpcs:ignore WordPress.DB.SlowDBQuery
		// phpcs:disable WordPress.DB
		$rev  = $wpdb->get_row( $wpdb->prepare( "SELECT COALESCE(SUM(p.jumlah),0) s, COALESCE(SUM(CASE WHEN p.mitra_id > 0 THEN p.jumlah ELSE 0 END),0) m FROM $t p WHERE p.status = 'lunas' AND $date >= %s", $r['from'] ) );
		$kom  = $wpdb->get_row( $wpdb->prepare( "SELECT COALESCE(SUM(jumlah),0) s, COUNT(*) n FROM $k WHERE status <> 'batal' AND dibuat >= %s", $r['from'] ) );
		$kprev = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(jumlah),0) FROM $k WHERE status <> 'batal' AND dibuat >= %s AND dibuat < %s", $r['prev_from'], $r['from'] ) );
		$pend = (int) $wpdb->get_var( "SELECT COALESCE(SUM(jumlah),0) FROM $k WHERE status = 'tertunda'" );
		$paid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(jumlah),0) FROM $k WHERE status = 'dibayar' AND dibayar >= %s", $r['from'] ) );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . self::bucket_sql( 'dibuat', $r ) . " b, SUM(jumlah) v FROM $k WHERE status <> 'batal' AND dibuat >= %s GROUP BY b", $r['from'] ) );
		$top  = $wpdb->get_results( $wpdb->prepare( "SELECT mitra_id, COUNT(*) n, SUM(nilai) omzet, SUM(jumlah) komisi, SUM(CASE WHEN status = 'tertunda' THEN jumlah ELSE 0 END) tertunda FROM $k WHERE status <> 'batal' AND dibuat >= %s GROUP BY mitra_id ORDER BY omzet DESC LIMIT 10", $r['from'] ) );
		// phpcs:enable
		$share = $rev->s ? round( $rev->m / $rev->s * 100 ) : 0;
		$mlink = admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-mitra' );
		?>
		<div class="udb-kpis">
			<?php
			self::kpi( __( 'Penjualan lewat reseller', 'undangan-digital-bali' ), esc_html( self::rp( $rev->m ) ), esc_html( sprintf( __( '%d%% dari total pendapatan', 'undangan-digital-bali' ), $share ) ), 'hero' );
			self::kpi( __( 'Komisi periode ini', 'undangan-digital-bali' ), esc_html( self::rp( $kom->s ) ) . ( $r['all'] ? '' : self::delta( (int) $kom->s, $kprev ) ), esc_html( sprintf( _n( '%d transaksi', '%d transaksi', (int) $kom->n, 'undangan-digital-bali' ), (int) $kom->n ) ) );
			self::kpi( __( 'Komisi belum dibayar', 'undangan-digital-bali' ), esc_html( self::rp( $pend ) ), esc_html__( 'semua waktu', 'undangan-digital-bali' ), $pend ? 'warn' : '' );
			self::kpi( __( 'Komisi dibayar', 'undangan-digital-bali' ), esc_html( self::rp( $paid ) ), esc_html__( 'di periode ini', 'undangan-digital-bali' ) );
			self::kpi( __( 'Reseller aktif', 'undangan-digital-bali' ), esc_html( number_format_i18n( $act ) ), esc_html( sprintf( __( 'dari %d terdaftar', 'undangan-digital-bali' ), count( $all ) ) ) );
			self::kpi( __( 'Klik · pendaftar', 'undangan-digital-bali' ), esc_html( number_format_i18n( $clk ) . ' · ' . number_format_i18n( $refs ) ), esc_html( $clk ? sprintf( __( 'konversi %s%%', 'undangan-digital-bali' ), number_format_i18n( $refs / $clk * 100, 1 ) ) : __( 'semua waktu', 'undangan-digital-bali' ) ) );
			?>
		</div>
		<?php self::chart( self::series( $rows, $r ), $r['buckets'], 'money', __( 'Komisi tercatat', 'undangan-digital-bali' ) ); ?>
		<div class="udb-card">
			<div class="udb-card__head"><h3><?php esc_html_e( 'Reseller teratas', 'undangan-digital-bali' ); ?></h3><a href="<?php echo esc_url( $mlink ); ?>"><?php esc_html_e( 'Kelola reseller →', 'undangan-digital-bali' ); ?></a></div>
			<?php if ( ! $top ) : ?>
				<p class="udb-empty"><?php esc_html_e( 'Belum ada penjualan lewat reseller di periode ini.', 'undangan-digital-bali' ); ?></p>
			<?php else : ?>
				<table class="udb-table">
					<thead><tr><th>#</th><th><?php esc_html_e( 'Reseller', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pesanan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Penjualan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Komisi', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Belum dibayar', 'undangan-digital-bali' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $top as $i => $x ) : ?>
						<?php $u = get_userdata( $x->mitra_id ); ?>
						<tr>
							<td><span class="udb-rank"><?php echo (int) $i + 1; ?></span></td>
							<td><strong><?php echo esc_html( $u ? $u->display_name : '#' . $x->mitra_id ); ?></strong><?php $m = UDB_Mitra::get( $x->mitra_id ); echo $m ? ' <code>' . esc_html( $m['kode'] ) . '</code>' : ''; ?></td>
							<td><?php echo (int) $x->n; ?></td>
							<td><?php echo esc_html( self::rp( $x->omzet ) ); ?></td>
							<td><?php echo esc_html( self::rp( $x->komisi ) ); ?></td>
							<td><?php echo $x->tertunda ? '<strong>' . esc_html( self::rp( $x->tertunda ) ) . '</strong>' : '—'; ?></td>
							<td><a class="button button-small" href="<?php echo esc_url( add_query_arg( 'user', $x->mitra_id, $mlink ) ); ?>"><?php esc_html_e( 'Kelola', 'undangan-digital-bali' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------ Voucher ----------------------------- */

	private static function tab_voucher( $r ) {
		global $wpdb;
		$v    = UDB_Voucher::table();
		$t    = UDB_Bayar::table();
		$date = 'COALESCE(diputus, dibuat)';
		$now  = current_time( 'mysql', true );
		// phpcs:disable WordPress.DB
		$active = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $v WHERE aktif = 1 AND (akhir IS NULL OR akhir > %s) AND (mulai IS NULL OR mulai <= %s)", $now, $now ) );
		$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $v" );
		$use    = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(diskon),0) d, COALESCE(SUM(jumlah),0) s FROM $t WHERE status = 'lunas' AND voucher <> '' AND $date >= %s", $r['from'] ) );
		$prev   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE status = 'lunas' AND voucher <> '' AND $date >= %s AND $date < %s", $r['prev_from'], $r['from'] ) );
		$all    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE status = 'lunas' AND $date >= %s", $r['from'] ) );
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . self::bucket_sql( $date, $r ) . " b, SUM(diskon) v FROM $t WHERE status = 'lunas' AND voucher <> '' AND $date >= %s GROUP BY b", $r['from'] ) );
		$top    = $wpdb->get_results( $wpdb->prepare( "SELECT o.voucher kode, COUNT(*) n, SUM(o.diskon) d, SUM(o.jumlah) s, v.id, v.nama, v.kuota, v.akhir, v.aktif FROM $t o LEFT JOIN $v v ON v.kode = o.voucher WHERE o.status = 'lunas' AND o.voucher <> '' AND COALESCE(o.diputus, o.dibuat) >= %s GROUP BY o.voucher ORDER BY n DESC LIMIT 10", $r['from'] ) );
		$soon   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $v WHERE aktif = 1 AND akhir IS NOT NULL AND akhir > %s AND akhir <= %s ORDER BY akhir ASC LIMIT 6", $now, gmdate( 'Y-m-d H:i:s', time() + 14 * DAY_IN_SECONDS ) ) );
		// phpcs:enable
		$vlink = admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-voucher' );
		$rate  = $all ? round( $use->n / $all * 100 ) : 0;
		?>
		<div class="udb-kpis">
			<?php
			self::kpi( __( 'Pesanan bervoucher', 'undangan-digital-bali' ), esc_html( number_format_i18n( (int) $use->n ) ) . ( $r['all'] ? '' : self::delta( (int) $use->n, $prev ) ), esc_html( sprintf( __( '%d%% dari pesanan lunas', 'undangan-digital-bali' ), $rate ) ), 'hero' );
			self::kpi( __( 'Total diskon diberikan', 'undangan-digital-bali' ), esc_html( self::rp( $use->d ) ) );
			self::kpi( __( 'Pendapatan dari pesanan bervoucher', 'undangan-digital-bali' ), esc_html( self::rp( $use->s ) ) );
			self::kpi( __( 'Rata-rata diskon', 'undangan-digital-bali' ), esc_html( self::rp( $use->n ? $use->d / $use->n : 0 ) ) );
			self::kpi( __( 'Voucher aktif', 'undangan-digital-bali' ), esc_html( number_format_i18n( $active ) ), esc_html( sprintf( __( 'dari %d voucher', 'undangan-digital-bali' ), $total ) ) );
			self::kpi( __( 'Berakhir ≤ 14 hari', 'undangan-digital-bali' ), esc_html( number_format_i18n( count( $soon ) ) ), '', count( $soon ) ? 'warn' : '' );
			?>
		</div>
		<div class="udb-dgrid udb-dgrid--2-1">
			<?php self::chart( self::series( $rows, $r ), $r['buckets'], 'money', __( 'Diskon voucher', 'undangan-digital-bali' ) ); ?>
			<div class="udb-card">
				<div class="udb-card__head"><h3><?php esc_html_e( 'Segera berakhir', 'undangan-digital-bali' ); ?></h3><a href="<?php echo esc_url( $vlink ); ?>"><?php esc_html_e( 'Semua voucher →', 'undangan-digital-bali' ); ?></a></div>
				<?php if ( ! $soon ) : ?>
					<p class="udb-empty"><?php esc_html_e( 'Tidak ada voucher aktif yang berakhir dalam 14 hari.', 'undangan-digital-bali' ); ?></p>
				<?php else : ?>
					<ul class="udb-list">
						<?php foreach ( $soon as $s ) : ?>
							<li><div><strong><a href="<?php echo esc_url( add_query_arg( 'edit', $s->id, $vlink ) ); ?>"><?php echo esc_html( $s->kode ); ?></a></strong><small><?php echo esc_html( UDB_Voucher::describe( $s ) ); ?></small></div><b><?php echo esc_html( get_date_from_gmt( $s->akhir, 'j M' ) ); ?></b></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<div class="udb-card">
			<div class="udb-card__head"><h3><?php esc_html_e( 'Voucher paling banyak dipakai', 'undangan-digital-bali' ); ?></h3></div>
			<?php if ( ! $top ) : ?>
				<p class="udb-empty"><?php esc_html_e( 'Belum ada pesanan lunas yang memakai voucher di periode ini.', 'undangan-digital-bali' ); ?></p>
			<?php else : ?>
				<table class="udb-table">
					<thead><tr><th><?php esc_html_e( 'Kode', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Dipakai', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Diskon', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pendapatan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Sisa kuota', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $top as $x ) : ?>
						<?php
						$left  = $x->id && (int) $x->kuota ? max( 0, (int) $x->kuota - UDB_Voucher::used( $x->kode ) ) : null;
						$state = ! $x->id ? __( 'Dihapus', 'undangan-digital-bali' ) : ( ! (int) $x->aktif ? __( 'Nonaktif', 'undangan-digital-bali' ) : ( $x->akhir && $x->akhir < $now ? __( 'Berakhir', 'undangan-digital-bali' ) : __( 'Aktif', 'undangan-digital-bali' ) ) );
						?>
						<tr>
							<td><strong><?php echo $x->id ? '<a href="' . esc_url( add_query_arg( 'edit', $x->id, $vlink ) ) . '">' . esc_html( $x->kode ) . '</a>' : esc_html( $x->kode ); ?></strong><?php echo $x->nama ? '<br><small>' . esc_html( $x->nama ) . '</small>' : ''; ?></td>
							<td><?php echo (int) $x->n; ?></td>
							<td><?php echo esc_html( self::rp( $x->d ) ); ?></td>
							<td><?php echo esc_html( self::rp( $x->s ) ); ?></td>
							<td><?php echo null === $left ? '∞' : (int) $left; ?></td>
							<td><span class="udb-pill udb-pill--<?php echo esc_attr( sanitize_title( $state ) ); ?>"><?php echo esc_html( $state ); ?></span></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}

UDB_Dasbor::init();
