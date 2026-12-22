<?php
/**
 * Voucher / kupon diskon untuk pesanan paket, add-on, dan naik paket.
 *
 * - Tipe: persen (dengan batas maksimum opsional) atau nominal rupiah.
 * - Aturan: minimum pembelian, paket & jenis pesanan yang berlaku, khusus pelanggan baru,
 *   masa berlaku (mulai/berakhir), kuota total, dan batas per pengguna.
 * - Voucher milik reseller: pembeli yang memakainya tercatat sebagai rujukan reseller itu.
 * - Buat massal: banyak kode sekali pakai dengan awalan yang sama, bisa diekspor CSV.
 * - Diskon 100%: pesanan langsung lunas tanpa bukti transfer.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Voucher {

	const DB_VERSION = '1';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'install' ), 6 );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_udb_voucher', array( __CLASS__, 'admin_action' ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'udb_voucher';
	}

	public static function install() {
		if ( get_option( 'udb_voucher_db' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			kode varchar(32) NOT NULL,
			nama varchar(120) NOT NULL DEFAULT '',
			tipe varchar(10) NOT NULL DEFAULT 'persen',
			nilai int(10) unsigned NOT NULL DEFAULT 0,
			maks_diskon int(10) unsigned NOT NULL DEFAULT 0,
			min_belanja int(10) unsigned NOT NULL DEFAULT 0,
			paket varchar(120) NOT NULL DEFAULT '',
			jenis varchar(60) NOT NULL DEFAULT '',
			kuota int(10) unsigned NOT NULL DEFAULT 0,
			per_user int(10) unsigned NOT NULL DEFAULT 1,
			hanya_baru tinyint(1) unsigned NOT NULL DEFAULT 0,
			mulai datetime NULL,
			akhir datetime NULL,
			aktif tinyint(1) unsigned NOT NULL DEFAULT 1,
			mitra_id bigint(20) unsigned NOT NULL DEFAULT 0,
			grup varchar(40) NOT NULL DEFAULT '',
			catatan varchar(255) NOT NULL DEFAULT '',
			dibuat datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY kode (kode),
			KEY grup (grup)
		) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'udb_voucher_db', self::DB_VERSION );
	}

	public static function sanitize_code( $code ) {
		return substr( strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $code ) ), 0, 32 );
	}

	public static function get( $id_or_code ) {
		global $wpdb;
		if ( is_numeric( $id_or_code ) ) {
			return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id_or_code ) ); // phpcs:ignore WordPress.DB
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE kode = %s', self::sanitize_code( $id_or_code ) ) ); // phpcs:ignore WordPress.DB
	}

	/** Jumlah pemakaian (pesanan yang tidak dibatalkan), total atau oleh satu pengguna. */
	public static function used( $code, $user_id = 0, $except_order = 0 ) {
		global $wpdb;
		$sql = 'SELECT COUNT(*) FROM ' . UDB_Bayar::table() . " WHERE voucher = %s AND status IN ('menunggu','verifikasi','lunas','ditolak') AND id <> %d";
		$arg = array( $code, (int) $except_order );
		if ( $user_id ) {
			$sql  .= ' AND user_id = %d';
			$arg[] = (int) $user_id;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $arg ) ); // phpcs:ignore WordPress.DB
	}

	public static function lunas_count( $code ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . UDB_Bayar::table() . " WHERE voucher = %s AND status = 'lunas'", $code ) ); // phpcs:ignore WordPress.DB
	}

	/** Besar diskon voucher untuk harga dasar tertentu. */
	public static function discount( $v, $base ) {
		$base = (int) $base;
		if ( 'nominal' === $v->tipe ) {
			$d = (int) $v->nilai;
		} else {
			$d = (int) floor( $base * min( 100, (int) $v->nilai ) / 100 );
			if ( (int) $v->maks_diskon > 0 ) {
				$d = min( $d, (int) $v->maks_diskon );
			}
		}
		return max( 0, min( $base, $d ) );
	}

	public static function describe( $v ) {
		$txt = 'nominal' === $v->tipe ? UDB_Paket::rupiah( $v->nilai ) : sprintf( '%d%%', (int) $v->nilai );
		if ( 'persen' === $v->tipe && (int) $v->maks_diskon > 0 ) {
			/* translators: %s: max discount */
			$txt .= ' ' . sprintf( __( '(maks. %s)', 'undangan-digital-bali' ), UDB_Paket::rupiah( $v->maks_diskon ) );
		}
		return $txt;
	}

	/**
	 * Periksa voucher untuk sebuah pesanan.
	 *
	 * @return object|WP_Error Baris voucher bila berlaku.
	 */
	public static function check( $code, $order ) {
		$v = self::get( $code );
		if ( ! $v ) {
			return new WP_Error( 'none', __( 'Kode voucher tidak ditemukan.', 'undangan-digital-bali' ) );
		}
		$now = current_time( 'mysql', true );
		if ( ! (int) $v->aktif ) {
			return new WP_Error( 'off', __( 'Voucher ini sudah tidak aktif.', 'undangan-digital-bali' ) );
		}
		if ( $v->mulai && $now < $v->mulai ) {
			/* translators: %s: start date */
			return new WP_Error( 'early', sprintf( __( 'Voucher ini baru berlaku mulai %s.', 'undangan-digital-bali' ), get_date_from_gmt( $v->mulai, 'j M Y H:i' ) ) );
		}
		if ( $v->akhir && $now > $v->akhir ) {
			return new WP_Error( 'late', __( 'Masa berlaku voucher ini sudah berakhir.', 'undangan-digital-bali' ) );
		}
		$paket = array_filter( explode( ',', (string) $v->paket ) );
		if ( $paket && ! in_array( $order->paket, $paket, true ) ) {
			$all = UDB_Paket::all();
			$nm  = array_map( function ( $k ) use ( $all ) { return $all[ $k ]['nama'] ?? $k; }, $paket );
			/* translators: %s: packages */
			return new WP_Error( 'paket', sprintf( __( 'Voucher ini hanya berlaku untuk paket %s.', 'undangan-digital-bali' ), implode( ', ', $nm ) ) );
		}
		$jenis = array_filter( explode( ',', (string) $v->jenis ) );
		if ( $jenis && ! in_array( $order->jenis, $jenis, true ) ) {
			return new WP_Error( 'jenis', __( 'Voucher ini tidak berlaku untuk jenis pesanan ini.', 'undangan-digital-bali' ) );
		}
		$base = (int) ( $order->harga ? $order->harga : $order->jumlah );
		if ( (int) $v->min_belanja > 0 && $base < (int) $v->min_belanja ) {
			/* translators: %s: minimum */
			return new WP_Error( 'min', sprintf( __( 'Minimal pembelian untuk voucher ini %s.', 'undangan-digital-bali' ), UDB_Paket::rupiah( $v->min_belanja ) ) );
		}
		if ( (int) $v->kuota > 0 && self::used( $v->kode, 0, $order->id ) >= (int) $v->kuota ) {
			return new WP_Error( 'kuota', __( 'Kuota voucher ini sudah habis.', 'undangan-digital-bali' ) );
		}
		if ( (int) $v->per_user > 0 && self::used( $v->kode, $order->user_id, $order->id ) >= (int) $v->per_user ) {
			return new WP_Error( 'user', __( 'Anda sudah memakai voucher ini.', 'undangan-digital-bali' ) );
		}
		if ( (int) $v->hanya_baru ) {
			global $wpdb;
			$paid = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . UDB_Bayar::table() . " WHERE user_id = %d AND status = 'lunas' AND id <> %d", $order->user_id, $order->id ) ); // phpcs:ignore WordPress.DB
			if ( $paid > 0 ) {
				return new WP_Error( 'baru', __( 'Voucher ini khusus pembelian pertama.', 'undangan-digital-bali' ) );
			}
		}
		return $v;
	}

	/** Pasang voucher ke pesanan. Mengembalikan pesanan terbaru atau WP_Error. */
	public static function apply( $order, $code ) {
		$v = self::check( $code, $order );
		if ( is_wp_error( $v ) ) {
			return $v;
		}
		global $wpdb;
		$base  = (int) ( $order->harga ? $order->harga : $order->jumlah );
		$set   = array( 'voucher' => $v->kode, 'harga' => $base );
		$promo = (int) $order->promo_diskon;
		if ( $promo && (int) $order->promo_gabung ) {
			$disc = self::discount( $v, $base - $promo ); // Digabung: voucher dihitung dari harga promo.
		} else {
			$disc = self::discount( $v, $base );
			if ( $promo && $disc <= $promo ) {
				/* translators: 1: promo name, 2: promo discount */
				return new WP_Error( 'promo', sprintf( __( 'Pesanan ini sudah mendapat %1$s (hemat %2$s), lebih besar atau sama dengan voucher ini. Keduanya tidak bisa digabung.', 'undangan-digital-bali' ), $order->promo, UDB_Paket::rupiah( $promo ) ) );
			}
			if ( $promo ) {
				$set  += array( 'promo' => '', 'promo_diskon' => 0, 'promo_gabung' => 0, 'promo_akhir' => null );
				$promo = 0; // Voucher lebih besar: menggantikan promo.
			}
		}
		$wpdb->update( UDB_Bayar::table(), $set + array( 'diskon' => $disc, 'jumlah' => $base - $promo - $disc ), array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		// Voucher milik reseller: pembeli dicatat sebagai rujukannya (bila belum punya perujuk).
		if ( (int) $v->mitra_id && class_exists( 'UDB_Mitra' ) && (int) $v->mitra_id !== (int) $order->user_id && ! get_user_meta( $order->user_id, UDB_Mitra::REF_META, true ) && UDB_Mitra::is_active( $v->mitra_id ) ) {
			update_user_meta( $order->user_id, UDB_Mitra::REF_META, (int) $v->mitra_id );
		}
		return UDB_Bayar::get( $order->id );
	}

	public static function remove( $order ) {
		global $wpdb;
		$base = (int) ( $order->harga ? $order->harga : $order->jumlah );
		$set  = (int) $order->promo_diskon ? array( 'promo_diskon' => (int) $order->promo_diskon ) : UDB_Promo::columns( $order->paket, $order->jenis, $base );
		$wpdb->update( UDB_Bayar::table(), $set + array( 'voucher' => '', 'diskon' => 0, 'jumlah' => $base - $set['promo_diskon'] ), array( 'id' => $order->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return UDB_Bayar::get( $order->id );
	}

	/* ------------------------------------------------------------------ */
	/* Admin                                                               */
	/* ------------------------------------------------------------------ */

	public static function admin_menu() {
		add_submenu_page( 'edit.php?post_type=' . UDB_POST_TYPE, __( 'Voucher & Kupon', 'undangan-digital-bali' ), __( 'Voucher', 'undangan-digital-bali' ), 'manage_options', 'udb-voucher', array( __CLASS__, 'admin_page' ) );
	}

	private static function base_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'post_type' => UDB_POST_TYPE, 'page' => 'udb-voucher' ), $args ), admin_url( 'edit.php' ) );
	}

	private static function from_post() {
		// phpcs:disable WordPress.Security.NonceVerification -- diperiksa admin_action().
		$p     = wp_unslash( $_POST );
		$paket = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $p['paket'] ?? array() ) ), array_keys( UDB_Paket::all() ) ) );
		$jenis = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $p['jenis'] ?? array() ) ), array( 'paket', 'addon', 'upgrade' ) ) );
		$date  = function ( $k ) use ( $p ) {
			$v = trim( (string) ( $p[ $k ] ?? '' ) );
			return $v ? get_gmt_from_date( str_replace( 'T', ' ', $v ) . ( strlen( $v ) <= 16 ? ':00' : '' ) ) : null;
		};
		$tipe = 'nominal' === ( $p['tipe'] ?? '' ) ? 'nominal' : 'persen';
		$nilai = absint( preg_replace( '/\D/', '', (string) ( $p['nilai'] ?? 0 ) ) );
		// phpcs:enable
		return array(
			'nama'        => sanitize_text_field( $p['nama'] ?? '' ),
			'tipe'        => $tipe,
			'nilai'       => 'persen' === $tipe ? min( 100, $nilai ) : $nilai,
			'maks_diskon' => absint( preg_replace( '/\D/', '', (string) ( $p['maks_diskon'] ?? 0 ) ) ),
			'min_belanja' => absint( preg_replace( '/\D/', '', (string) ( $p['min_belanja'] ?? 0 ) ) ),
			'paket'       => implode( ',', $paket ),
			'jenis'       => implode( ',', $jenis ),
			'kuota'       => absint( $p['kuota'] ?? 0 ),
			'per_user'    => absint( $p['per_user'] ?? 1 ),
			'hanya_baru'  => empty( $p['hanya_baru'] ) ? 0 : 1,
			'mulai'       => $date( 'mulai' ),
			'akhir'       => $date( 'akhir' ),
			'aktif'       => empty( $p['aktif'] ) ? 0 : 1,
			'mitra_id'    => absint( $p['mitra_id'] ?? 0 ),
			'catatan'     => sanitize_text_field( $p['catatan'] ?? '' ),
		);
	}

	public static function admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Tidak diizinkan.', 'undangan-digital-bali' ), 403 );
		}
		check_admin_referer( 'udb_voucher' );
		global $wpdb;
		$op  = isset( $_REQUEST['op'] ) ? sanitize_key( wp_unslash( $_REQUEST['op'] ) ) : '';
		$id  = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		$msg = '';
		if ( 'simpan' === $op ) {
			$d    = self::from_post();
			$code = self::sanitize_code( wp_unslash( $_POST['kode'] ?? '' ) );
			if ( '' === $code || ( ! $d['nilai'] ) ) {
				wp_safe_redirect( self::base_url( array( 'msg' => 'kurang', 'edit' => $id ? $id : 'baru' ) ) );
				exit;
			}
			$other = self::get( $code );
			if ( $other && (int) $other->id !== $id ) {
				wp_safe_redirect( self::base_url( array( 'msg' => 'ganda', 'edit' => $id ? $id : 'baru' ) ) );
				exit;
			}
			$d['kode'] = $code;
			if ( $id ) {
				$wpdb->update( self::table(), $d, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$d['dibuat'] = current_time( 'mysql', true );
				$wpdb->insert( self::table(), $d ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			$msg = 'disimpan';
		} elseif ( 'massal' === $op ) {
			$d      = self::from_post();
			$prefix = self::sanitize_code( wp_unslash( $_POST['awalan'] ?? 'UVS' ) );
			$n      = min( 500, max( 1, absint( $_POST['jumlah'] ?? 10 ) ) );
			if ( ! $d['nilai'] ) {
				wp_safe_redirect( self::base_url( array( 'msg' => 'kurang', 'edit' => 'massal' ) ) );
				exit;
			}
			$grup          = $prefix . '-' . gmdate( 'ymdHi' );
			$d['grup']     = $grup;
			$d['kuota']    = 1;
			$d['per_user'] = 1;
			$d['dibuat']   = current_time( 'mysql', true );
			for ( $i = 0; $i < $n; $i++ ) {
				do {
					$code = self::sanitize_code( $prefix . '-' . wp_generate_password( 6, false ) );
				} while ( self::get( $code ) );
				$wpdb->insert( self::table(), array_merge( $d, array( 'kode' => $code ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			wp_safe_redirect( self::base_url( array( 'msg' => 'massal', 'grup' => $grup ) ) );
			exit;
		} elseif ( in_array( $op, array( 'aktif', 'nonaktif' ), true ) && $id ) {
			$wpdb->update( self::table(), array( 'aktif' => 'aktif' === $op ? 1 : 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$msg = 'disimpan';
		} elseif ( 'hapus' === $op && $id ) {
			$wpdb->delete( self::table(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$msg = 'dihapus';
		} elseif ( 'salin' === $op && $id ) {
			$v = (array) self::get( $id );
			if ( $v ) {
				unset( $v['id'] );
				do {
					$v['kode'] = self::sanitize_code( substr( $v['kode'], 0, 24 ) . '-' . wp_generate_password( 3, false ) );
				} while ( self::get( $v['kode'] ) );
				$v['dibuat'] = current_time( 'mysql', true );
				$v['grup']   = '';
				$wpdb->insert( self::table(), $v ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				wp_safe_redirect( self::base_url( array( 'edit' => $wpdb->insert_id, 'msg' => 'disalin' ) ) );
				exit;
			}
		} elseif ( 'csv' === $op ) {
			$grup = isset( $_REQUEST['grup'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['grup'] ) ) : '';
			$rows = $grup ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE grup = %s ORDER BY id', $grup ) ) : $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC' ); // phpcs:ignore WordPress.DB
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="voucher-' . sanitize_file_name( $grup ? $grup : 'semua' ) . '.csv"' );
			$out = fopen( 'php://output', 'w' );
			fputcsv( $out, array( 'kode', 'nama', 'diskon', 'berlaku_sampai', 'kuota', 'terpakai', 'aktif' ) );
			foreach ( $rows as $v ) {
				fputcsv( $out, array( $v->kode, $v->nama, self::describe( $v ), $v->akhir ? get_date_from_gmt( $v->akhir, 'Y-m-d H:i' ) : '', $v->kuota ? $v->kuota : 'tak terbatas', self::used( $v->kode ), $v->aktif ? 'ya' : 'tidak' ) );
			}
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			exit;
		}
		wp_safe_redirect( self::base_url( array( 'msg' => $msg ) ) );
		exit;
	}

	private static function field_checks( $name, $options, $selected ) {
		foreach ( $options as $k => $l ) {
			printf( '<label style="margin-right:12px"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label>', esc_attr( $name ), esc_attr( $k ), checked( in_array( $k, $selected, true ), true, false ), esc_html( $l ) );
		}
	}

	private static function form( $v, $mode ) {
		$v      = $v ? $v : (object) array( 'id' => 0, 'kode' => '', 'nama' => '', 'tipe' => 'persen', 'nilai' => 10, 'maks_diskon' => 0, 'min_belanja' => 0, 'paket' => '', 'jenis' => '', 'kuota' => 0, 'per_user' => 1, 'hanya_baru' => 0, 'mulai' => null, 'akhir' => null, 'aktif' => 1, 'mitra_id' => 0, 'catatan' => '' );
		$paket  = array();
		foreach ( UDB_Paket::all() as $k => $p ) {
			if ( (int) $p['harga'] > 0 ) {
				$paket[ $k ] = $p['nama'];
			}
		}
		$mitra  = class_exists( 'UDB_Mitra' ) ? get_users( array( 'meta_key' => UDB_Mitra::CODE_META, 'number' => 300 ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		$dt     = function ( $g ) { return $g ? get_date_from_gmt( $g, 'Y-m-d\TH:i' ) : ''; };
		$massal = 'massal' === $mode;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="udb-vform">
			<?php wp_nonce_field( 'udb_voucher' ); ?>
			<input type="hidden" name="action" value="udb_voucher"><input type="hidden" name="op" value="<?php echo $massal ? 'massal' : 'simpan'; ?>"><input type="hidden" name="id" value="<?php echo (int) $v->id; ?>">
			<table class="form-table" role="presentation">
				<?php if ( $massal ) : ?>
					<tr><th><?php esc_html_e( 'Jumlah kode', 'undangan-digital-bali' ); ?></th><td><input type="number" name="jumlah" min="1" max="500" value="20" class="small-text"> <?php esc_html_e( 'kode sekali pakai', 'undangan-digital-bali' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Awalan kode', 'undangan-digital-bali' ); ?></th><td><input type="text" name="awalan" value="PROMO" class="regular-text" style="text-transform:uppercase"><p class="description"><?php esc_html_e( 'Contoh hasil: PROMO-A7K2QX', 'undangan-digital-bali' ); ?></p></td></tr>
				<?php else : ?>
					<tr><th><?php esc_html_e( 'Kode voucher', 'undangan-digital-bali' ); ?></th><td><input type="text" name="kode" value="<?php echo esc_attr( $v->kode ); ?>" required class="regular-text" style="text-transform:uppercase" placeholder="NIKAHHEMAT"><p class="description"><?php esc_html_e( 'Huruf, angka, tanda hubung. Tidak membedakan huruf besar/kecil.', 'undangan-digital-bali' ); ?></p></td></tr>
				<?php endif; ?>
				<tr><th><?php esc_html_e( 'Nama promo', 'undangan-digital-bali' ); ?></th><td><input type="text" name="nama" value="<?php echo esc_attr( $v->nama ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'mis. Promo Akhir Tahun', 'undangan-digital-bali' ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Diskon', 'undangan-digital-bali' ); ?></th><td>
					<select name="tipe"><option value="persen" <?php selected( $v->tipe, 'persen' ); ?>><?php esc_html_e( 'Persen (%)', 'undangan-digital-bali' ); ?></option><option value="nominal" <?php selected( $v->tipe, 'nominal' ); ?>><?php esc_html_e( 'Nominal (Rp)', 'undangan-digital-bali' ); ?></option></select>
					<input type="number" name="nilai" min="1" value="<?php echo esc_attr( $v->nilai ); ?>" style="width:130px" required>
					<label style="margin-left:12px"><?php esc_html_e( 'Maks. diskon (Rp, untuk persen)', 'undangan-digital-bali' ); ?> <input type="number" name="maks_diskon" min="0" step="1000" value="<?php echo esc_attr( $v->maks_diskon ); ?>" style="width:130px"></label>
					<p class="description"><?php esc_html_e( 'Diskon 100% (atau nominal ≥ harga) membuat pesanan langsung lunas tanpa bukti transfer.', 'undangan-digital-bali' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Minimum pembelian', 'undangan-digital-bali' ); ?></th><td><input type="number" name="min_belanja" min="0" step="1000" value="<?php echo esc_attr( $v->min_belanja ); ?>" style="width:150px"> <span class="description"><?php esc_html_e( '0 = tanpa minimum', 'undangan-digital-bali' ); ?></span></td></tr>
				<tr><th><?php esc_html_e( 'Berlaku untuk paket', 'undangan-digital-bali' ); ?></th><td><?php self::field_checks( 'paket', $paket, array_filter( explode( ',', (string) $v->paket ) ) ); ?><p class="description"><?php esc_html_e( 'Kosongkan = semua paket.', 'undangan-digital-bali' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Jenis pesanan', 'undangan-digital-bali' ); ?></th><td><?php self::field_checks( 'jenis', array( 'paket' => __( 'Undangan pertama', 'undangan-digital-bali' ), 'addon' => __( 'Add-on', 'undangan-digital-bali' ), 'upgrade' => __( 'Naik paket', 'undangan-digital-bali' ) ), array_filter( explode( ',', (string) $v->jenis ) ) ); ?><p class="description"><?php esc_html_e( 'Kosongkan = semua jenis.', 'undangan-digital-bali' ); ?></p></td></tr>
				<?php if ( ! $massal ) : ?>
					<tr><th><?php esc_html_e( 'Kuota', 'undangan-digital-bali' ); ?></th><td><input type="number" name="kuota" min="0" value="<?php echo esc_attr( $v->kuota ); ?>" class="small-text"> <?php esc_html_e( 'pemakaian total (0 = tak terbatas)', 'undangan-digital-bali' ); ?> &nbsp; <input type="number" name="per_user" min="0" value="<?php echo esc_attr( $v->per_user ); ?>" class="small-text"> <?php esc_html_e( 'per pengguna (0 = tak terbatas)', 'undangan-digital-bali' ); ?></td></tr>
				<?php endif; ?>
				<tr><th><?php esc_html_e( 'Masa berlaku', 'undangan-digital-bali' ); ?></th><td><input type="datetime-local" name="mulai" value="<?php echo esc_attr( $dt( $v->mulai ) ); ?>"> – <input type="datetime-local" name="akhir" value="<?php echo esc_attr( $dt( $v->akhir ) ); ?>"> <span class="description"><?php esc_html_e( 'Kosongkan untuk tanpa batas. Waktu situs.', 'undangan-digital-bali' ); ?></span></td></tr>
				<tr><th><?php esc_html_e( 'Syarat', 'undangan-digital-bali' ); ?></th><td><label><input type="checkbox" name="hanya_baru" value="1" <?php checked( (int) $v->hanya_baru, 1 ); ?>> <?php esc_html_e( 'Khusus pembelian pertama (pengguna yang belum pernah lunas)', 'undangan-digital-bali' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Milik reseller', 'undangan-digital-bali' ); ?></th><td><select name="mitra_id"><option value="0"><?php esc_html_e( '— Tidak —', 'undangan-digital-bali' ); ?></option><?php foreach ( $mitra as $u ) : ?><option value="<?php echo (int) $u->ID; ?>" <?php selected( (int) $v->mitra_id, (int) $u->ID ); ?>><?php echo esc_html( $u->display_name . ' (' . get_user_meta( $u->ID, UDB_Mitra::CODE_META, true ) . ')' ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Pembeli yang memakai voucher ini tercatat sebagai rujukan reseller tersebut, dan reseller mendapat komisi dari pembayarannya.', 'undangan-digital-bali' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th><td><label><input type="checkbox" name="aktif" value="1" <?php checked( (int) $v->aktif, 1 ); ?>> <?php esc_html_e( 'Aktif', 'undangan-digital-bali' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Catatan internal', 'undangan-digital-bali' ); ?></th><td><input type="text" name="catatan" value="<?php echo esc_attr( $v->catatan ); ?>" class="large-text"></td></tr>
			</table>
			<?php submit_button( $massal ? __( 'Buat kode', 'undangan-digital-bali' ) : __( 'Simpan voucher', 'undangan-digital-bali' ) ); ?>
		</form>
		<?php
	}

	public static function admin_page() {
		global $wpdb;
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$msg  = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$grup = isset( $_GET['grup'] ) ? sanitize_text_field( wp_unslash( $_GET['grup'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$msgs = array(
			'disimpan' => array( 'success', __( 'Voucher disimpan.', 'undangan-digital-bali' ) ),
			'dihapus'  => array( 'success', __( 'Voucher dihapus. Pesanan yang sudah memakainya tidak berubah.', 'undangan-digital-bali' ) ),
			'disalin'  => array( 'success', __( 'Salinan voucher dibuat. Ubah kodenya bila perlu.', 'undangan-digital-bali' ) ),
			'massal'   => array( 'success', __( 'Kode voucher massal dibuat. Unduh CSV untuk dibagikan.', 'undangan-digital-bali' ) ),
			'kurang'   => array( 'error', __( 'Isi kode dan nilai diskon.', 'undangan-digital-bali' ) ),
			'ganda'    => array( 'error', __( 'Kode voucher sudah dipakai voucher lain.', 'undangan-digital-bali' ) ),
		);
		$csv  = wp_nonce_url( add_query_arg( array( 'action' => 'udb_voucher', 'op' => 'csv', 'grup' => $grup ), admin_url( 'admin-post.php' ) ), 'udb_voucher' );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Voucher & Kupon', 'undangan-digital-bali' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( self::base_url( array( 'edit' => 'baru' ) ) ); ?>"><?php esc_html_e( 'Tambah voucher', 'undangan-digital-bali' ); ?></a>
			<a class="page-title-action" href="<?php echo esc_url( self::base_url( array( 'edit' => 'massal' ) ) ); ?>"><?php esc_html_e( 'Buat massal', 'undangan-digital-bali' ); ?></a>
			<a class="page-title-action" href="<?php echo esc_url( UDB_Dasbor::url( array( 'tab' => 'voucher' ) ) ); ?>"><?php esc_html_e( 'Lihat dasbor voucher', 'undangan-digital-bali' ); ?></a>
			<a class="page-title-action" href="<?php echo esc_url( $csv ); ?>"><?php echo $grup ? esc_html__( 'Unduh CSV grup ini', 'undangan-digital-bali' ) : esc_html__( 'Unduh CSV', 'undangan-digital-bali' ); ?></a>
			<?php if ( isset( $msgs[ $msg ] ) ) : ?><div class="notice notice-<?php echo esc_attr( $msgs[ $msg ][0] ); ?>"><p><?php echo esc_html( $msgs[ $msg ][1] ); ?></p></div><?php endif; ?>
			<p><?php esc_html_e( 'Pembeli memasukkan kode di halaman pilih paket atau halaman pembayaran pesanan. Diskon dihitung dari harga pesanan (setelah diskon add-on bila ada).', 'undangan-digital-bali' ); ?></p>

			<?php if ( $edit ) : ?>
				<h2><?php echo 'massal' === $edit ? esc_html__( 'Buat kode massal', 'undangan-digital-bali' ) : ( 'baru' === $edit ? esc_html__( 'Voucher baru', 'undangan-digital-bali' ) : esc_html__( 'Edit voucher', 'undangan-digital-bali' ) ); ?></h2>
				<?php self::form( is_numeric( $edit ) ? self::get( (int) $edit ) : null, $edit ); ?>
				<?php if ( is_numeric( $edit ) && ( $v = self::get( (int) $edit ) ) ) : ?>
					<?php $orders = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . UDB_Bayar::table() . ' WHERE voucher = %s ORDER BY id DESC LIMIT 100', $v->kode ) ); // phpcs:ignore WordPress.DB ?>
					<h2><?php esc_html_e( 'Pemakaian', 'undangan-digital-bali' ); ?></h2>
					<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Pesanan', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Pembeli', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Diskon', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th></tr></thead><tbody>
					<?php if ( ! $orders ) : ?><tr><td colspan="4"><?php esc_html_e( 'Belum dipakai.', 'undangan-digital-bali' ); ?></td></tr><?php endif; ?>
					<?php foreach ( $orders as $o ) : ?><?php $u = get_userdata( $o->user_id ); ?><tr><td><?php echo esc_html( $o->kode ); ?></td><td><?php echo esc_html( $u ? $u->display_name : '—' ); ?></td><td><?php echo esc_html( UDB_Paket::rupiah( $o->diskon ) ); ?></td><td><?php echo esc_html( UDB_Bayar::status_labels()[ $o->status ] ?? $o->status ); ?></td></tr><?php endforeach; ?>
					</tbody></table>
				<?php endif; ?>
			<?php else : ?>
				<?php
				$where = $grup ? $wpdb->prepare( 'WHERE grup = %s', $grup ) : '';
				$rows  = $wpdb->get_results( 'SELECT * FROM ' . self::table() . " $where ORDER BY id DESC LIMIT 500" ); // phpcs:ignore WordPress.DB
				$now   = current_time( 'mysql', true );
				$act   = function ( $op, $id ) { return wp_nonce_url( add_query_arg( array( 'action' => 'udb_voucher', 'op' => $op, 'id' => $id ), admin_url( 'admin-post.php' ) ), 'udb_voucher' ); };
				?>
				<?php if ( $grup ) : ?><p><?php echo esc_html( sprintf( __( 'Menampilkan grup %s.', 'undangan-digital-bali' ), $grup ) ); ?> <a href="<?php echo esc_url( self::base_url() ); ?>"><?php esc_html_e( 'Tampilkan semua', 'undangan-digital-bali' ); ?></a></p><?php endif; ?>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Kode', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Diskon', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Berlaku untuk', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Masa berlaku', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Terpakai', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Status', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Aksi', 'undangan-digital-bali' ); ?></th></tr></thead>
					<tbody>
					<?php if ( ! $rows ) : ?><tr><td colspan="7"><?php esc_html_e( 'Belum ada voucher.', 'undangan-digital-bali' ); ?></td></tr><?php endif; ?>
					<?php foreach ( $rows as $v ) : ?>
						<?php
						$state = ! (int) $v->aktif ? __( 'Nonaktif', 'undangan-digital-bali' ) : ( $v->akhir && $now > $v->akhir ? __( 'Kedaluwarsa', 'undangan-digital-bali' ) : ( $v->mulai && $now < $v->mulai ? __( 'Terjadwal', 'undangan-digital-bali' ) : ( (int) $v->kuota && self::used( $v->kode ) >= (int) $v->kuota ? __( 'Habis', 'undangan-digital-bali' ) : __( 'Aktif', 'undangan-digital-bali' ) ) ) );
						$scope = array();
						if ( $v->paket ) { $scope[] = strtoupper( str_replace( ',', ', ', $v->paket ) ); }
						if ( $v->jenis ) { $scope[] = str_replace( array( 'paket', 'addon', 'upgrade', ',' ), array( __( 'pertama', 'undangan-digital-bali' ), 'add-on', __( 'naik paket', 'undangan-digital-bali' ), ', ' ), $v->jenis ); }
						if ( (int) $v->min_belanja ) { $scope[] = sprintf( __( 'min. %s', 'undangan-digital-bali' ), UDB_Paket::rupiah( $v->min_belanja ) ); }
						if ( (int) $v->hanya_baru ) { $scope[] = __( 'pelanggan baru', 'undangan-digital-bali' ); }
						?>
						<tr>
							<td><strong><code><?php echo esc_html( $v->kode ); ?></code></strong><?php echo $v->nama ? '<br><small>' . esc_html( $v->nama ) . '</small>' : ''; ?><?php echo (int) $v->mitra_id && ( $mu = get_userdata( $v->mitra_id ) ) ? '<br><small>' . esc_html( sprintf( __( 'Reseller: %s', 'undangan-digital-bali' ), $mu->display_name ) ) . '</small>' : ''; ?></td>
							<td><?php echo esc_html( self::describe( $v ) ); ?></td>
							<td><?php echo esc_html( $scope ? implode( ' · ', $scope ) : __( 'Semua', 'undangan-digital-bali' ) ); ?></td>
							<td><?php echo esc_html( ( $v->mulai ? get_date_from_gmt( $v->mulai, 'j M Y' ) : '…' ) . ' – ' . ( $v->akhir ? get_date_from_gmt( $v->akhir, 'j M Y' ) : '…' ) ); ?></td>
							<td><?php echo (int) self::lunas_count( $v->kode ); ?> <?php esc_html_e( 'lunas', 'undangan-digital-bali' ); ?> / <?php echo (int) self::used( $v->kode ); ?> <?php esc_html_e( 'dipakai', 'undangan-digital-bali' ); ?><br><small><?php echo (int) $v->kuota ? esc_html( sprintf( __( 'kuota %d', 'undangan-digital-bali' ), $v->kuota ) ) : esc_html__( 'tanpa kuota', 'undangan-digital-bali' ); ?></small></td>
							<td><?php echo esc_html( $state ); ?></td>
							<td><a href="<?php echo esc_url( self::base_url( array( 'edit' => $v->id ) ) ); ?>"><?php esc_html_e( 'Edit', 'undangan-digital-bali' ); ?></a> · <a href="<?php echo esc_url( $act( (int) $v->aktif ? 'nonaktif' : 'aktif', $v->id ) ); ?>"><?php echo (int) $v->aktif ? esc_html__( 'Nonaktifkan', 'undangan-digital-bali' ) : esc_html__( 'Aktifkan', 'undangan-digital-bali' ); ?></a> · <a href="<?php echo esc_url( $act( 'salin', $v->id ) ); ?>"><?php esc_html_e( 'Salin', 'undangan-digital-bali' ); ?></a> · <a class="submitdelete" style="color:#b32d2e" href="<?php echo esc_url( $act( 'hapus', $v->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Hapus voucher ini?', 'undangan-digital-bali' ) ); ?>')"><?php esc_html_e( 'Hapus', 'undangan-digital-bali' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}

UDB_Voucher::init();
