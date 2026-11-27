<?php
/**
 * Email sign-in, registration, password reset, logout and profile updates.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Auth {

	const HAS_PASSWORD = 'udb_has_password';

	public static function registration_open() {
		return (bool) (int) UDB_Settings::get( 'allow_register', 1 );
	}

	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	}

	/** Simple rate limiting. Returns true when the bucket is exhausted. */
	public static function throttled( $bucket, $max, $window, $hit = false ) {
		$key   = 'udb_rl_' . md5( $bucket . '|' . self::ip() );
		$count = (int) get_transient( $key );
		if ( $hit ) {
			set_transient( $key, $count + 1, $window );
			$count++;
		}
		return $count >= $max;
	}

	private static function clear_throttle( $bucket ) {
		delete_transient( 'udb_rl_' . md5( $bucket . '|' . self::ip() ) );
	}

	private static function check_nonce( $action ) {
		return isset( $_POST['_udbnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_udbnonce'] ) ), $action );
	}

	public static function safe_redirect_target() {
		$to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( rawurldecode( wp_unslash( $_REQUEST['redirect_to'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return wp_validate_redirect( $to, UDB_Portal::url( '' ) );
	}

	/** Route POST handlers. Returns a list of error messages (empty on redirect). */
	public static function handle( $page ) {
		switch ( $page ) {
			case 'masuk':
				return self::login();
			case 'daftar':
				return self::register();
			case 'lupa-sandi':
				return self::forgot();
			case 'reset-sandi':
				return self::reset();
		}
		return array();
	}

	private static function login() {
		if ( ! self::check_nonce( 'udb_login' ) ) {
			return array( __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
		}
		$login    = isset( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- passwords are not sanitized.
		$bucket   = 'login|' . strtolower( $login );

		if ( self::throttled( $bucket, 5, 15 * MINUTE_IN_SECONDS ) ) {
			return array( __( 'Terlalu banyak percobaan. Silakan coba lagi dalam 15 menit atau atur ulang kata sandi.', 'undangan-digital-bali' ) );
		}
		if ( '' === $login || '' === $password ) {
			return array( __( 'Isi email dan kata sandi.', 'undangan-digital-bali' ) );
		}
		if ( is_email( $login ) ) {
			$u = get_user_by( 'email', $login );
			if ( $u ) {
				$login = $u->user_login;
			}
		}
		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => $password,
				'remember'      => ! empty( $_POST['remember'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			self::throttled( $bucket, 5, 15 * MINUTE_IN_SECONDS, true );
			return array( __( 'Email atau kata sandi salah.', 'undangan-digital-bali' ) );
		}
		self::clear_throttle( $bucket );
		wp_safe_redirect( add_query_arg( 'pesan', 'welcome', self::safe_redirect_target() ) );
		exit;
	}

	private static function register() {
		if ( ! self::registration_open() ) {
			return array( __( 'Pendaftaran akun baru sedang ditutup.', 'undangan-digital-bali' ) );
		}
		if ( ! self::check_nonce( 'udb_register' ) ) {
			return array( __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
		}
		if ( ! empty( $_POST['website'] ) ) { // Honeypot.
			return array( __( 'Pendaftaran gagal.', 'undangan-digital-bali' ) );
		}
		if ( self::throttled( 'register', 5, HOUR_IN_SECONDS ) ) {
			return array( __( 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi nanti.', 'undangan-digital-bali' ) );
		}
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pass2 = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		$errors = array();
		if ( '' === $name ) {
			$errors[] = __( 'Isi nama lengkap.', 'undangan-digital-bali' );
		}
		if ( ! is_email( $email ) ) {
			$errors[] = __( 'Alamat email tidak valid.', 'undangan-digital-bali' );
		} elseif ( email_exists( $email ) ) {
			$errors[] = __( 'Email sudah terdaftar. Silakan masuk atau atur ulang kata sandi.', 'undangan-digital-bali' );
		}
		if ( strlen( $pass ) < 8 ) {
			$errors[] = __( 'Kata sandi minimal 8 karakter.', 'undangan-digital-bali' );
		} elseif ( $pass !== $pass2 ) {
			$errors[] = __( 'Konfirmasi kata sandi tidak sama.', 'undangan-digital-bali' );
		}
		$ref = isset( $_POST['ref'] ) ? UDB_Mitra::sanitize_code( wp_unslash( $_POST['ref'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $ref && ! UDB_Mitra::find( $ref ) ) {
			$errors[] = __( 'Kode reseller tidak ditemukan. Periksa kembali atau kosongkan.', 'undangan-digital-bali' );
		}
		if ( $errors ) {
			return $errors;
		}

		$user_id = self::create_user( $email, $name, $pass );
		if ( is_wp_error( $user_id ) ) {
			return array( $user_id->get_error_message() );
		}
		update_user_meta( $user_id, self::HAS_PASSWORD, 1 );
		self::throttled( 'register', 5, HOUR_IN_SECONDS, true );
		self::send_welcome( $user_id );

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() ); // Undangan pratinjau tanpa akun ikut pindah ke akun ini.
		if ( ! empty( $_REQUEST['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( add_query_arg( 'pesan', 'registered', self::safe_redirect_target() ) );
			exit;
		}
		UDB_Portal::redirect( UDB_Access::count_for_user( $user_id, array( 'publish', 'draft' ) ) ? '' : 'baru', array( 'pesan' => 'registered' ) );
	}

	/** Create an owner account (used by email and social sign-up). */
	public static function create_user( $email, $name, $password = '' ) {
		$base  = sanitize_user( current( explode( '@', $email ) ), true );
		$base  = $base ? substr( $base, 0, 40 ) : 'pengguna';
		$login = $base;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . ( ++$i );
		}
		$parts = explode( ' ', $name, 2 );
		return wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $password ? $password : wp_generate_password( 24, true, true ),
				'display_name' => $name ? $name : $login,
				'first_name'   => $parts[0],
				'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
				'role'         => apply_filters( 'udb_new_user_role', UDB_ROLE ),
			)
		);
	}

	private static function send_welcome( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$subject = sprintf( __( 'Selamat datang di %s', 'undangan-digital-bali' ), $site );
		$body    = sprintf(
			/* translators: 1: name, 2: dashboard url */
			__( "Halo %1\$s,\n\nAkun Anda sudah aktif. Buat dan kelola undangan Anda di:\n%2\$s\n\nTerima kasih.", 'undangan-digital-bali' ),
			$user->display_name,
			UDB_Portal::url( '' )
		);
		wp_mail( $user->user_email, $subject, $body );
	}

	private static function forgot() {
		if ( ! self::check_nonce( 'udb_forgot' ) ) {
			return array( __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
		}
		if ( self::throttled( 'forgot', 3, 15 * MINUTE_IN_SECONDS ) ) {
			return array( __( 'Terlalu banyak permintaan. Coba lagi dalam 15 menit.', 'undangan-digital-bali' ) );
		}
		self::throttled( 'forgot', 3, 15 * MINUTE_IN_SECONDS, true );
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$user  = is_email( $email ) ? get_user_by( 'email', $email ) : false;
		if ( $user ) {
			$key = get_password_reset_key( $user );
			if ( ! is_wp_error( $key ) ) {
				$url  = UDB_Portal::url(
					'reset-sandi',
					array(
						'key'   => $key,
						'login' => rawurlencode( $user->user_login ),
					)
				);
				$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
				/* translators: %s: site name */
				$subject = sprintf( __( 'Atur ulang kata sandi %s', 'undangan-digital-bali' ), $site );
				$body    = sprintf(
					/* translators: 1: name, 2: reset url */
					__( "Halo %1\$s,\n\nKami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Klik link berikut untuk membuat kata sandi baru:\n\n%2\$s\n\nLink berlaku 24 jam. Abaikan email ini bila Anda tidak memintanya.", 'undangan-digital-bali' ),
					$user->display_name,
					$url
				);
				wp_mail( $user->user_email, $subject, $body );
			}
		}
		// Same answer whether or not the email exists.
		UDB_Portal::redirect( 'masuk', array( 'pesan' => 'reset-sent' ) );
	}

	/** Validate ?key=&login= for the reset form. */
	public static function reset_user() {
		$key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$login = isset( $_REQUEST['login'] ) ? sanitize_user( rawurldecode( wp_unslash( $_REQUEST['login'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $key || '' === $login ) {
			return new WP_Error( 'invalid' );
		}
		return check_password_reset_key( $key, $login );
	}

	private static function reset() {
		if ( ! self::check_nonce( 'udb_reset' ) ) {
			return array( __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
		}
		$user = self::reset_user();
		if ( is_wp_error( $user ) ) {
			return array( __( 'Link atur ulang tidak valid atau sudah kedaluwarsa. Silakan minta link baru.', 'undangan-digital-bali' ) );
		}
		$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pass2 = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( strlen( $pass ) < 8 ) {
			return array( __( 'Kata sandi minimal 8 karakter.', 'undangan-digital-bali' ) );
		}
		if ( $pass !== $pass2 ) {
			return array( __( 'Konfirmasi kata sandi tidak sama.', 'undangan-digital-bali' ) );
		}
		reset_password( $user, $pass );
		update_user_meta( $user->ID, self::HAS_PASSWORD, 1 );
		UDB_Portal::redirect( 'masuk', array( 'pesan' => 'reset-ok' ) );
	}

	public static function logout() {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( is_user_logged_in() && wp_verify_nonce( $nonce, 'udb_logout' ) ) {
			wp_logout();
			UDB_Portal::redirect( 'masuk', array( 'pesan' => 'logged-out' ) );
		}
		UDB_Portal::redirect( '' );
	}

	public static function logout_url() {
		return wp_nonce_url( UDB_Portal::url( 'keluar' ), 'udb_logout' );
	}

	/** Profile form: name, email, password. */
	public static function handle_profile() {
		if ( ! self::check_nonce( 'udb_profile' ) ) {
			return array( __( 'Sesi kedaluwarsa, silakan coba lagi.', 'undangan-digital-bali' ) );
		}
		$user    = wp_get_current_user();
		$has_pw  = (bool) get_user_meta( $user->ID, self::HAS_PASSWORD, true );
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$current = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pass    = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pass2   = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		$errors        = array();
		$email_changed = $email && strtolower( $email ) !== strtolower( $user->user_email );
		$sensitive     = $email_changed || '' !== $pass;

		if ( '' === $name ) {
			$errors[] = __( 'Isi nama lengkap.', 'undangan-digital-bali' );
		}
		if ( $email_changed ) {
			if ( ! is_email( $email ) ) {
				$errors[] = __( 'Alamat email tidak valid.', 'undangan-digital-bali' );
			} elseif ( email_exists( $email ) ) {
				$errors[] = __( 'Email sudah dipakai akun lain.', 'undangan-digital-bali' );
			}
		}
		if ( '' !== $pass ) {
			if ( strlen( $pass ) < 8 ) {
				$errors[] = __( 'Kata sandi baru minimal 8 karakter.', 'undangan-digital-bali' );
			} elseif ( $pass !== $pass2 ) {
				$errors[] = __( 'Konfirmasi kata sandi tidak sama.', 'undangan-digital-bali' );
			}
		}
		if ( $sensitive && $has_pw && ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
			$errors[] = __( 'Kata sandi saat ini salah.', 'undangan-digital-bali' );
		}
		if ( $errors ) {
			return $errors;
		}

		$update = array(
			'ID'           => $user->ID,
			'display_name' => $name,
		);
		if ( $email_changed ) {
			$update['user_email'] = $email;
		}
		if ( '' !== $pass ) {
			$update['user_pass'] = $pass;
		}
		$result = wp_update_user( $update );
		if ( is_wp_error( $result ) ) {
			return array( $result->get_error_message() );
		}
		if ( '' !== $pass ) {
			update_user_meta( $user->ID, self::HAS_PASSWORD, 1 );
			wp_set_auth_cookie( $user->ID, true, is_ssl() ); // Keep the session after a password change.
		}
		UDB_Portal::redirect( 'profil', array( 'pesan' => 'profile-saved' ) );
	}
}
