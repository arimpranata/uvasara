<?php
/**
 * Promo otomatis: diskon musiman (mis. Galungan) yang langsung memotong harga tanpa kode.
 *
 * Berbeda dari voucher (kode yang diketik pembeli), promo berlaku untuk semua orang selama masa
 * berlakunya. Bila beberapa promo aktif, pembeli mendapat potongan terbesar. Potongan dicatat di
 * pesanan (kolom promo, promo_diskon) sehingga perubahan promo tidak mengubah pesanan lunas.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Promo {

	const OPTION     = 'udb_promo';
	const SEEDED     = 'udb_promo_galungan';
	const GRACE_DAYS = 2;  // Kelonggaran unggah bukti setelah promo berakhir.
	const MAX_PERCENT = 90; // Promo publik tidak pernah menggratiskan paket; untuk itu pakai voucher.

	public static function init() {
		add_action( 'init', array( __CLASS__, 'seed' ), 25 );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_udb_promo', array( __CLASS__, 'admin_action' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	/** @return array[] id => promo */
	public static function all() {
		$p = get_option( self::OPTION, array() );
		return is_array( $p ) ? $p : array();
	}

	private static function save( $all ) {
		update_option( self::OPTION, $all );
		// Halaman harga di-cache: bersihkan sekarang, saat promo mulai, dan saat berakhir.
		wp_unschedule_hook( 'udb_promo_berubah' );
		foreach ( $all as $p ) {
			foreach ( array( 'mulai', 'akhir' ) as $k ) {
				$ts = ! empty( $p[ $k ] ) ? strtotime( $p[ $k ] . ' UTC' ) : 0;
				if ( ! empty( $p['aktif'] ) && $ts > time() ) {
					wp_schedule_single_event( $ts + 5, 'udb_promo_berubah', array( $p['id'] . '-' . $k ) );
				}
			}
		}
		/** Harga tampil berubah (tema membersihkan cache halaman). */
		do_action( 'udb_promo_berubah', 'simpan' );
	}

	public static function state( $p ) {
		$now = current_time( 'mysql', true );
		if ( empty( $p['aktif'] ) ) {
			return 'nonaktif';
		}
		if ( ! empty( $p['akhir'] ) && $now > $p['akhir'] ) {
			return 'berakhir';
		}
		return ! empty( $p['mulai'] ) && $now < $p['mulai'] ? 'terjadwal' : 'aktif';
	}

	public static function active() {
		return array_filter( self::all(), function ( $p ) { return 'aktif' === self::state( $p ); } );
	}

	public static function describe( $p ) {
		return 'nominal' === $p['tipe'] ? UDB_Paket::rupiah( $p['nilai'] ) : (int) $p['nilai'] . '%';
	}

	private static function amount( $p, $base ) {
		$d = 'nominal' === $p['tipe'] ? (int) $p['nilai'] : (int) floor( $base * (int) $p['nilai'] / 100 );
		return max( 0, min( $d, (int) floor( $base * self::MAX_PERCENT / 100 ) ) );
	}

	private static function applies( $p, $key, $jenis ) {
		return ( empty( $p['paket'] ) || in_array( $key, $p['paket'], true ) ) && ( empty( $p['jenis'] ) || in_array( $jenis, $p['jenis'], true ) );
	}

	/** Promo aktif dengan potongan terbesar untuk sebuah harga, atau null. @return array|null { promo, diskon } */
	public static function best( $key, $jenis, $base ) {
		$best = null;
		foreach ( self::active() as $p ) {
			if ( ! self::applies( $p, $key, $jenis ) ) {
				continue;
			}
			$d = self::amount( $p, (int) $base );
			if ( $d > 0 && ( ! $best || $d > $best['diskon'] ) ) {
				$best = array( 'promo' => $p, 'diskon' => $d );
			}
		}
		return $best;
	}

	/** Harga tampil. @return array { normal, akhir, diskon, nama } */
	public static function price( $key, $jenis = 'paket', $post_id = 0 ) {
		$n = UDB_Bayar::price( $key, $jenis, $post_id );
		$b = self::best( $key, $jenis, $n );
		return array( 'normal' => $n, 'akhir' => $n - ( $b ? $b['diskon'] : 0 ), 'diskon' => $b ? $b['diskon'] : 0, 'nama' => $b ? $b['promo']['nama'] : '' );
	}

	/** Promo untuk bilah pengumuman tema: { nama, label, akhir (timestamp ms, 0 = tanpa batas) } atau null. */
	public static function bar() {
		$best = null;
		foreach ( self::active() as $p ) {
			if ( ! empty( $p['bar'] ) && ( ! $best || (int) $p['nilai'] > (int) $best['nilai'] ) ) {
				$best = $p;
			}
		}
		return $best ? array(
			'nama'  => $best['nama'],
			'label' => '−' . self::describe( $best ),
			'akhir' => $best['akhir'] ? strtotime( $best['akhir'] . ' UTC' ) * 1000 : 0,
		) : null;
	}

	/* ------------------------------------------------------------------ */
	/* Pesanan                                                             */
	/* ------------------------------------------------------------------ */

	/** Kolom pesanan untuk harga normal tertentu. */
	public static function columns( $key, $jenis, $base ) {
		$b = self::best( $key, $jenis, $base );
		return array(
			'promo'        => $b ? mb_substr( $b['promo']['nama'], 0, 80 ) : '',
			'promo_diskon' => $b ? $b['diskon'] : 0,
			'promo_gabung' => $b && ! empty( $b['promo']['gabung'] ) ? 1 : 0,
			'promo_akhir'  => $b && ! empty( $b['promo']['akhir'] ) ? $b['promo']['akhir'] : null,
		);
	}

	/**
	 * Selaraskan pesanan yang belum dibayar: pesanan lama ikut promo yang baru mulai, dan harga promo
	 * tidak berlaku lagi beberapa hari setelah promo berakhir.
	 */
	public static function sync( $order ) {
		if ( 'menunggu' !== $order->status ) {
			return $order;
		}
		global $wpdb;
		$base = (int) $order->harga;
		if ( (int) $order->promo_diskon > 0 ) {
			if ( ! $order->promo_akhir || strtotime( $order->promo_akhir . ' UTC' ) + self::GRACE_DAYS * DAY_IN_SECONDS > time() ) {
				return $order;
			}
			$c = self::columns( $order->paket, $order->jenis, $base );
		} elseif ( $order->voucher ) {
			return $order;
		} else {
			$c = self::columns( $order->paket, $order->jenis, $base );
			if ( ! $c['promo_diskon'] ) {
				return $order;
			}
		}
		$c['jumlah'] = max( 0, $base - $c['promo_diskon'] - (int) $order->diskon );
		$wpdb->update( UDB_Bayar::table(), $c, array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return UDB_Bayar::get( $order->id );
	}

	/* ------------------------------------------------------------------ */
	/* Galungan                                                            */
	/* ------------------------------------------------------------------ */

	/** Galungan berikutnya (Y-m-d): Buda Kliwon Dungulan, siklus 210 hari dari 28 Februari 2024. */
	public static function next_galungan( $from = '' ) {
		$d = new DateTime( '2024-02-28', new DateTimeZone( 'UTC' ) );
		$n = new DateTime( $from ? $from : current_time( 'Y-m-d' ), new DateTimeZone( 'UTC' ) );
		while ( $d < $n ) {
			$d->modify( '+210 days' );
		}
		return $d->format( 'Y-m-d' );
	}

	/** Rancangan promo Galungan s.d. akhir Hari Raya Kuningan (10 hari setelah Galungan). */
	private static function galungan( $persen = 10 ) {
		$g = self::next_galungan();
		$k = ( new DateTime( $g, new DateTimeZone( 'UTC' ) ) )->modify( '+10 days' )->format( 'Y-m-d' );
		return array(
			'id'     => 'galungan-' . str_replace( '-', '', $g ),
			'nama'   => __( 'Promo Galungan & Kuningan', 'undangan-digital-bali' ),
			'tipe'   => 'persen',
			'nilai'  => $persen,
			'paket'  => array(),
			'jenis'  => array( 'paket', 'addon' ),
			'mulai'  => null,
			'akhir'  => get_gmt_from_date( $k . ' 23:59:59' ),
			'aktif'  => 0,
			'gabung' => 0,
			'bar'    => 1,
		);
	}

	/** Sekali jalan: siapkan rancangan promo Galungan (belum aktif, menunggu keputusan admin). */
	public static function seed() {
		if ( get_option( self::SEEDED ) ) {
			return;
		}
		update_option( self::SEEDED, 1 );
		$all = self::all();
		$g   = self::galungan();
		if ( ! isset( $all[ $g['id'] ] ) ) {
			$all[ $g['id'] ] = $g;
			update_option( self::OPTION, $all );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Admin                                                               */
	/* ------------------------------------------------------------------ */

	public static function admin_menu() {
		add_submenu_page( 'edit.php?post_type=' . UDB_POST_TYPE, __( 'Promo Otomatis', 'undangan-digital-bali' ), __( 'Promo', 'undangan-digital-bali' ), 'manage_options', 'udb-promo', array( __CLASS__, 'admin_page' ) );
	}

	private static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'post_type' => UDB_POST_TYPE, 'page' => 'udb-promo' ), $args ), admin_url( 'edit.php' ) );
	}

	private static function from_post() {
		// phpcs:disable WordPress.Security.NonceVerification -- diperiksa admin_action().
		$p     = wp_unslash( $_POST );
		$date  = function ( $k ) use ( $p ) {
			$v = trim( (string) ( $p[ $k ] ?? '' ) );
			return preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $v ) ? get_gmt_from_date( str_replace( 'T', ' ', substr( $v, 0, 16 ) ) . ':00' ) : null;
		};
		$paid  = array_keys( array_filter( UDB_Paket::all(), function ( $x ) { return (int) $x['harga'] > 0; } ) );
		$tipe  = 'nominal' === ( $p['tipe'] ?? '' ) ? 'nominal' : 'persen';
		$nilai = absint( preg_replace( '/\D/', '', (string) ( $p['nilai'] ?? 0 ) ) );
		// phpcs:enable
		return array(
			'nama'   => mb_substr( sanitize_text_field( $p['nama'] ?? '' ), 0, 80 ),
			'tipe'   => $tipe,
			'nilai'  => 'persen' === $tipe ? min( self::MAX_PERCENT, $nilai ) : $nilai,
			'paket'  => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $p['paket'] ?? array() ) ), $paid ) ),
			'jenis'  => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $p['jenis'] ?? array() ) ), array( 'paket', 'addon', 'upgrade' ) ) ),
			'mulai'  => $date( 'mulai' ),
			'akhir'  => $date( 'akhir' ),
			'aktif'  => empty( $p['aktif'] ) ? 0 : 1,
			'gabung' => empty( $p['gabung'] ) ? 0 : 1,
			'bar'    => empty( $p['bar'] ) ? 0 : 1,
		);
	}

	public static function admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'undangan-digital-bali' ), 403 );
		}
		check_admin_referer( 'udb_promo' );
		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$id  = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$all = self::all();
		$msg = 'disimpan';
		if ( 'simpan' === $op ) {
			$d = self::from_post();
			if ( ! $d['nama'] || ! $d['nilai'] || ( $d['mulai'] && $d['akhir'] && $d['mulai'] >= $d['akhir'] ) ) {
				wp_safe_redirect( self::url( array( 'msg' => $d['nama'] && $d['nilai'] ? 'tanggal' : 'kurang', 'edit' => isset( $all[ $id ] ) ? $id : 'baru' ) ) );
				exit;
			}
			$id         = isset( $all[ $id ] ) ? $id : 'p' . strtolower( wp_generate_password( 8, false ) );
			$d['id']    = $id;
			$all[ $id ] = $d;
		} elseif ( 'galungan' === $op ) {
			$g = self::galungan();
			if ( ! isset( $all[ $g['id'] ] ) ) {
				$all[ $g['id'] ] = $g;
				self::save( $all );
			}
			wp_safe_redirect( self::url( array( 'edit' => $g['id'] ) ) );
			exit;
		} elseif ( isset( $all[ $id ] ) && in_array( $op, array( 'aktif', 'nonaktif' ), true ) ) {
			$all[ $id ]['aktif'] = 'aktif' === $op ? 1 : 0;
			$msg = $op;
		} elseif ( isset( $all[ $id ] ) && 'hapus' === $op ) {
			unset( $all[ $id ] );
			$msg = 'dihapus';
		}
		self::save( $all );
		wp_safe_redirect( self::url( array( 'msg' => $msg ) ) );
		exit;
	}

	private static function button( $op, $id, $label, $class = 'button button-small', $confirm = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"' . ( $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>';
		wp_nonce_field( 'udb_promo' );
		echo '<input type="hidden" name="action" value="udb_promo"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="id" value="' . esc_attr( $id ) . '"><button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form> ';
	}

	private static function preview( $p ) {
		echo '<table class="udb-table"><thead><tr><th>' . esc_html__( 'Paket', 'undangan-digital-bali' ) . '</th><th>' . esc_html__( 'Harga normal', 'undangan-digital-bali' ) . '</th><th>' . esc_html__( 'Harga promo', 'undangan-digital-bali' ) . '</th></tr></thead><tbody>';
		foreach ( UDB_Paket::all() as $k => $pk ) {
			if ( (int) $pk['harga'] <= 0 ) {
				continue;
			}
			$d = self::applies( $p, $k, 'paket' ) ? self::amount( $p, (int) $pk['harga'] ) : 0;
			echo '<tr><td>' . esc_html( $pk['nama'] ) . '</td><td>' . esc_html( UDB_Paket::rupiah( $pk['harga'] ) ) . '</td><td>' . ( $d ? '<strong>' . esc_html( UDB_Paket::rupiah( $pk['harga'] - $d ) ) . '</strong>' : '—' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function admin_page() {
		// phpcs:disable WordPress.Security.NonceVerification
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$msg  = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
		// phpcs:enable
		$all  = self::all();
		$msgs = array(
			'disimpan' => array( 'success', __( 'Promo disimpan.', 'undangan-digital-bali' ) ),
			'aktif'    => array( 'success', __( 'Promo diaktifkan. Harga di situs dan halaman pembayaran langsung menyesuaikan.', 'undangan-digital-bali' ) ),
			'nonaktif' => array( 'success', __( 'Promo dimatikan. Harga kembali normal.', 'undangan-digital-bali' ) ),
			'dihapus'  => array( 'success', __( 'Promo dihapus. Pesanan yang sudah memakainya tidak berubah.', 'undangan-digital-bali' ) ),
			'kurang'   => array( 'error', __( 'Isi nama promo dan besar diskon.', 'undangan-digital-bali' ) ),
			'tanggal'  => array( 'error', __( 'Tanggal berakhir harus setelah tanggal mulai.', 'undangan-digital-bali' ) ),
		);
		$lab  = array( 'aktif' => __( 'Aktif', 'undangan-digital-bali' ), 'terjadwal' => __( 'Terjadwal', 'undangan-digital-bali' ), 'berakhir' => __( 'Berakhir', 'undangan-digital-bali' ), 'nonaktif' => __( 'Nonaktif', 'undangan-digital-bali' ) );
		$dt   = function ( $g, $f ) { return $g ? get_date_from_gmt( $g, $f ) : ''; };
		?>
		<div class="wrap udb-adm">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Promo Otomatis', 'undangan-digital-bali' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( self::url( array( 'edit' => 'baru' ) ) ); ?>"><?php esc_html_e( 'Tambah promo', 'undangan-digital-bali' ); ?></a>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . UDB_POST_TYPE . '&page=udb-voucher' ) ); ?>"><?php esc_html_e( 'Voucher (pakai kode)', 'undangan-digital-bali' ); ?></a>
			<hr class="wp-header-end">
			<?php if ( isset( $msgs[ $msg ] ) ) : ?><div class="notice notice-<?php echo esc_attr( $msgs[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $msgs[ $msg ][1] ); ?></p></div><?php endif; ?>
			<p><?php esc_html_e( 'Promo memotong harga untuk semua orang tanpa kode: harga coret di halaman Harga dan pembayaran, plus bilah pengumuman di atas situs. Bila beberapa promo aktif, pembeli mendapat potongan terbesar.', 'undangan-digital-bali' ); ?></p>

			<?php if ( $edit ) : ?>
				<?php
				$p    = $all[ $edit ] ?? array( 'id' => '', 'nama' => '', 'tipe' => 'persen', 'nilai' => 10, 'paket' => array(), 'jenis' => array( 'paket', 'addon' ), 'mulai' => null, 'akhir' => null, 'aktif' => 0, 'gabung' => 0, 'bar' => 1 );
				$paid = array_filter( UDB_Paket::all(), function ( $x ) { return (int) $x['harga'] > 0; } );
				?>
				<div class="udb-adm__grid">
				<div class="udb-adm__card">
				<h2><?php echo esc_html( $p['id'] ? $p['nama'] : __( 'Promo baru', 'undangan-digital-bali' ) ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'udb_promo' ); ?>
					<input type="hidden" name="action" value="udb_promo"><input type="hidden" name="op" value="simpan"><input type="hidden" name="id" value="<?php echo esc_attr( $p['id'] ); ?>">
					<table class="form-table" role="presentation">
						<tr><th><label for="udb-pr-n"><?php esc_html_e( 'Nama promo', 'undangan-digital-bali' ); ?></label></th><td><input id="udb-pr-n" name="nama" class="regular-text" maxlength="80" required value="<?php echo esc_attr( $p['nama'] ); ?>"><p class="description"><?php esc_html_e( 'Tampil di bilah promo dan di rincian pembayaran.', 'undangan-digital-bali' ); ?></p></td></tr>
						<tr><th><?php esc_html_e( 'Diskon', 'undangan-digital-bali' ); ?></th><td><select name="tipe" aria-label="<?php esc_attr_e( 'Jenis diskon', 'undangan-digital-bali' ); ?>"><option value="persen" <?php selected( $p['tipe'], 'persen' ); ?>><?php esc_html_e( 'Persen (%)', 'undangan-digital-bali' ); ?></option><option value="nominal" <?php selected( $p['tipe'], 'nominal' ); ?>><?php esc_html_e( 'Nominal (Rp)', 'undangan-digital-bali' ); ?></option></select> <input type="number" name="nilai" min="1" required value="<?php echo esc_attr( $p['nilai'] ); ?>" style="width:120px" aria-label="<?php esc_attr_e( 'Besar diskon', 'undangan-digital-bali' ); ?>"><p class="description"><?php echo esc_html( sprintf( __( 'Paling banyak %d%% dari harga. Untuk menggratiskan paket, pakai voucher.', 'undangan-digital-bali' ), self::MAX_PERCENT ) ); ?></p></td></tr>
						<tr><th><?php esc_html_e( 'Masa berlaku', 'undangan-digital-bali' ); ?></th><td><input type="datetime-local" name="mulai" value="<?php echo esc_attr( $dt( $p['mulai'], 'Y-m-d\TH:i' ) ); ?>" aria-label="<?php esc_attr_e( 'Mulai', 'undangan-digital-bali' ); ?>"> – <input type="datetime-local" name="akhir" value="<?php echo esc_attr( $dt( $p['akhir'], 'Y-m-d\TH:i' ) ); ?>" aria-label="<?php esc_attr_e( 'Berakhir', 'undangan-digital-bali' ); ?>"><p class="description"><?php echo esc_html( sprintf( __( 'Mulai kosong = langsung berlaku saat diaktifkan. Waktu situs. Galungan berikutnya: %s.', 'undangan-digital-bali' ), UDB_Types::date_id( self::next_galungan() ) ) ); ?></p></td></tr>
						<tr><th><?php esc_html_e( 'Paket', 'undangan-digital-bali' ); ?></th><td><?php foreach ( $paid as $k => $pk ) : ?><label style="margin-right:14px"><input type="checkbox" name="paket[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $p['paket'], true ) ); ?>> <?php echo esc_html( $pk['nama'] ); ?></label><?php endforeach; ?><p class="description"><?php esc_html_e( 'Kosongkan = semua paket.', 'undangan-digital-bali' ); ?></p></td></tr>
						<tr><th><?php esc_html_e( 'Jenis pesanan', 'undangan-digital-bali' ); ?></th><td><?php foreach ( array( 'paket' => __( 'Undangan pertama', 'undangan-digital-bali' ), 'addon' => __( 'Undangan tambahan', 'undangan-digital-bali' ), 'upgrade' => __( 'Naik paket', 'undangan-digital-bali' ) ) as $k => $l ) : ?><label style="margin-right:14px"><input type="checkbox" name="jenis[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $p['jenis'], true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></td></tr>
						<tr><th><?php esc_html_e( 'Pengaturan', 'undangan-digital-bali' ); ?></th><td>
							<p><label><input type="checkbox" name="aktif" value="1" <?php checked( ! empty( $p['aktif'] ) ); ?>> <strong><?php esc_html_e( 'Aktifkan promo', 'undangan-digital-bali' ); ?></strong></label></p>
							<p><label><input type="checkbox" name="bar" value="1" <?php checked( ! empty( $p['bar'] ) ); ?>> <?php esc_html_e( 'Tampilkan bilah promo dengan hitung mundur di atas situs', 'undangan-digital-bali' ); ?></label></p>
							<p><label><input type="checkbox" name="gabung" value="1" <?php checked( ! empty( $p['gabung'] ) ); ?>> <?php esc_html_e( 'Boleh digabung dengan voucher', 'undangan-digital-bali' ); ?></label><br><span class="description"><?php esc_html_e( 'Bila tidak, voucher hanya bisa dipakai kalau potongannya lebih besar, dan menggantikan promo.', 'undangan-digital-bali' ); ?></span></p>
						</td></tr>
					</table>
					<p><button class="button button-primary"><?php esc_html_e( 'Simpan promo', 'undangan-digital-bali' ); ?></button> <a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Kembali', 'undangan-digital-bali' ); ?></a></p>
				</form>
				</div>
				<?php if ( $p['id'] ) : ?><div class="udb-adm__card"><h2><?php esc_html_e( 'Harga dengan promo ini', 'undangan-digital-bali' ); ?></h2><?php self::preview( $p ); ?></div><?php endif; ?>
				</div>
			<?php else : ?>
				<?php if ( ! isset( $all[ self::galungan()['id'] ] ) ) : ?>
					<p><?php self::button( 'galungan', '', sprintf( __( 'Siapkan promo Galungan %s', 'undangan-digital-bali' ), UDB_Types::date_id( self::next_galungan(), false ) ), 'button button-primary' ); ?></p>
				<?php endif; ?>
				<table class="widefat striped udb-adm__table">
					<thead><tr><th><?php esc_html_e( 'Promo', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Diskon', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Berlaku untuk', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Masa berlaku', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Aksi', 'undangan-digital-bali' ); ?></th></tr></thead>
					<tbody>
					<?php if ( ! $all ) : ?><tr><td colspan="6"><?php esc_html_e( 'Belum ada promo.', 'undangan-digital-bali' ); ?></td></tr><?php endif; ?>
					<?php foreach ( array_reverse( $all ) as $p ) : ?>
						<?php $st = self::state( $p ); ?>
						<tr>
							<td><a href="<?php echo esc_url( self::url( array( 'edit' => $p['id'] ) ) ); ?>"><strong><?php echo esc_html( $p['nama'] ); ?></strong></a></td>
							<td><?php echo esc_html( self::describe( $p ) ); ?></td>
							<td><?php echo esc_html( $p['paket'] ? implode( ', ', array_map( function ( $k ) { return UDB_Paket::all()[ $k ]['nama'] ?? $k; }, $p['paket'] ) ) : __( 'Semua paket', 'undangan-digital-bali' ) ); ?></td>
							<td><?php echo esc_html( ( $p['mulai'] ? $dt( $p['mulai'], 'j M Y H:i' ) : __( 'saat diaktifkan', 'undangan-digital-bali' ) ) . ' – ' . ( $p['akhir'] ? $dt( $p['akhir'], 'j M Y H:i' ) : __( 'tanpa batas', 'undangan-digital-bali' ) ) ); ?></td>
							<td><span class="udb-pill udb-pill--<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $lab[ $st ] ); ?></span></td>
							<td class="udb-adm__actions">
								<a class="button button-small" href="<?php echo esc_url( self::url( array( 'edit' => $p['id'] ) ) ); ?>"><?php esc_html_e( 'Ubah', 'undangan-digital-bali' ); ?></a>
								<?php
								if ( empty( $p['aktif'] ) ) {
									self::button( 'aktif', $p['id'], __( 'Aktifkan', 'undangan-digital-bali' ), 'button button-small button-primary', sprintf( __( 'Aktifkan "%1$s"? Harga di situs langsung dipotong %2$s.', 'undangan-digital-bali' ), $p['nama'], self::describe( $p ) ) );
								} else {
									self::button( 'nonaktif', $p['id'], __( 'Matikan', 'undangan-digital-bali' ) );
								}
								self::button( 'hapus', $p['id'], __( 'Hapus', 'undangan-digital-bali' ), 'button-link button-link-delete', __( 'Hapus promo ini?', 'undangan-digital-bali' ) );
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}

UDB_Promo::init();
