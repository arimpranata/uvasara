<?php
/**
 * Social sign-in: Google, Facebook and Apple (OAuth 2.0 / OpenID Connect).
 *
 * Tokens are exchanged server-to-server over TLS, so the ID token claims
 * (iss, aud, exp) are validated without a separate signature check, as
 * allowed by OpenID Connect Core §3.1.3.7.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_OAuth {

	const STATE_COOKIE = 'udb_oauth_state';
	const META_PREFIX  = 'udb_oauth_';

	public static function providers() {
		return array(
			'google'   => 'Google',
			'facebook' => 'Facebook',
			'apple'    => 'Apple',
		);
	}

	public static function enabled( $provider ) {
		$s = UDB_Settings::all();
		switch ( $provider ) {
			case 'google':
				return ! empty( $s['google_enabled'] ) && ! empty( $s['google_client_id'] ) && ! empty( $s['google_client_secret'] );
			case 'facebook':
				return ! empty( $s['facebook_enabled'] ) && ! empty( $s['facebook_app_id'] ) && ! empty( $s['facebook_app_secret'] );
			case 'apple':
				return ! empty( $s['apple_enabled'] ) && ! empty( $s['apple_client_id'] ) && ! empty( $s['apple_team_id'] ) && ! empty( $s['apple_key_id'] ) && ! empty( $s['apple_private_key'] );
		}
		return false;
	}

	public static function enabled_providers() {
		return array_filter(
			self::providers(),
			function ( $label, $key ) {
				return self::enabled( $key );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	public static function redirect_uri( $provider ) {
		return UDB_Portal::url( 'oauth/' . $provider . '/callback' );
	}

	public static function start_url( $provider, $redirect_to = '' ) {
		return UDB_Portal::url( 'oauth/' . $provider, $redirect_to ? array( 'redirect_to' => rawurlencode( $redirect_to ) ) : array() );
	}

	private static function fail( $code ) {
		$route = is_user_logged_in() ? 'profil' : 'masuk';
		UDB_Portal::redirect( $route, array( 'pesan' => $code ) );
	}

	/* ------------------------------------------------------------------ */
	/* Step 1: redirect to the provider                                    */
	/* ------------------------------------------------------------------ */

	public static function start( $provider ) {
		if ( ! isset( self::providers()[ $provider ] ) || ! self::enabled( $provider ) ) {
			self::fail( 'oauth-disabled' );
		}
		$s     = UDB_Settings::all();
		$state = wp_generate_password( 40, false, false );
		set_transient(
			'udb_oauth_' . $state,
			array(
				'provider' => $provider,
				'redirect' => UDB_Auth::safe_redirect_target(),
				'link'     => get_current_user_id(),
			),
			10 * MINUTE_IN_SECONDS
		);

		// Bind the state to this browser. Apple returns with a cross-site POST, so its cookie must be SameSite=None.
		$apple = 'apple' === $provider;
		setcookie(
			self::STATE_COOKIE,
			$state,
			array(
				'expires'  => time() + 10 * MINUTE_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => ( $apple && is_ssl() ) ? 'None' : 'Lax',
			)
		);

		$redirect = self::redirect_uri( $provider );
		switch ( $provider ) {
			case 'google':
				$url = add_query_arg(
					array(
						'client_id'     => rawurlencode( $s['google_client_id'] ),
						'redirect_uri'  => rawurlencode( $redirect ),
						'response_type' => 'code',
						'scope'         => rawurlencode( 'openid email profile' ),
						'state'         => $state,
						'prompt'        => 'select_account',
					),
					'https://accounts.google.com/o/oauth2/v2/auth'
				);
				break;
			case 'facebook':
				$url = add_query_arg(
					array(
						'client_id'     => rawurlencode( $s['facebook_app_id'] ),
						'redirect_uri'  => rawurlencode( $redirect ),
						'response_type' => 'code',
						'scope'         => rawurlencode( 'email,public_profile' ),
						'state'         => $state,
					),
					'https://www.facebook.com/v19.0/dialog/oauth'
				);
				break;
			case 'apple':
			default:
				$url = add_query_arg(
					array(
						'client_id'     => rawurlencode( $s['apple_client_id'] ),
						'redirect_uri'  => rawurlencode( $redirect ),
						'response_type' => 'code',
						'response_mode' => 'form_post',
						'scope'         => rawurlencode( 'name email' ),
						'state'         => $state,
					),
					'https://appleid.apple.com/auth/authorize'
				);
		}
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- external provider.
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Step 2: provider redirects back                                     */
	/* ------------------------------------------------------------------ */

	public static function callback( $provider ) {
		// phpcs:disable WordPress.Security.NonceVerification -- OAuth state is verified below.
		$src   = 'apple' === $provider ? $_POST : $_GET;
		$state = isset( $src['state'] ) ? sanitize_text_field( wp_unslash( $src['state'] ) ) : '';
		$code  = isset( $src['code'] ) ? sanitize_text_field( wp_unslash( $src['code'] ) ) : '';
		$error = isset( $src['error'] ) ? sanitize_text_field( wp_unslash( $src['error'] ) ) : '';
		$user_json = ( 'apple' === $provider && isset( $_POST['user'] ) ) ? json_decode( wp_unslash( $_POST['user'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decoded and sanitized below.
		// phpcs:enable

		$cookie = isset( $_COOKIE[ self::STATE_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::STATE_COOKIE ] ) ) : '';
		$saved  = $state ? get_transient( 'udb_oauth_' . $state ) : false;
		if ( $state ) {
			delete_transient( 'udb_oauth_' . $state );
		}
		setcookie( self::STATE_COOKIE, '', time() - 3600, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN );

		if ( $error ) {
			self::fail( 'oauth-cancel' );
		}
		if ( ! $saved || $saved['provider'] !== $provider || '' === $cookie || ! hash_equals( $cookie, $state ) ) {
			self::fail( 'oauth-state' );
		}
		if ( '' === $code || ! self::enabled( $provider ) ) {
			self::fail( 'oauth-error' );
		}

		$profile = self::fetch_profile( $provider, $code, $user_json );
		if ( is_wp_error( $profile ) ) {
			self::fail( 'oauth-error' );
		}
		self::complete( $provider, $profile, $saved );
	}

	/**
	 * Exchange the code and return a normalized profile.
	 *
	 * @return array|WP_Error sub, email, email_verified, name.
	 */
	public static function fetch_profile( $provider, $code, $apple_user = null ) {
		$s        = UDB_Settings::all();
		$redirect = self::redirect_uri( $provider );

		if ( 'google' === $provider ) {
			$token = self::post_json(
				'https://oauth2.googleapis.com/token',
				array(
					'client_id'     => $s['google_client_id'],
					'client_secret' => $s['google_client_secret'],
					'code'          => $code,
					'grant_type'    => 'authorization_code',
					'redirect_uri'  => $redirect,
				)
			);
			if ( is_wp_error( $token ) || empty( $token['id_token'] ) ) {
				return new WP_Error( 'token' );
			}
			$claims = self::jwt_claims( $token['id_token'] );
			if ( ! $claims || ! in_array( $claims['iss'] ?? '', array( 'accounts.google.com', 'https://accounts.google.com' ), true )
				|| ( $claims['aud'] ?? '' ) !== $s['google_client_id'] || (int) ( $claims['exp'] ?? 0 ) < time() - 60 || empty( $claims['sub'] ) ) {
				return new WP_Error( 'claims' );
			}
			return array(
				'sub'            => (string) $claims['sub'],
				'email'          => isset( $claims['email'] ) ? sanitize_email( $claims['email'] ) : '',
				'email_verified' => ! empty( $claims['email_verified'] ) && 'false' !== $claims['email_verified'],
				'name'           => isset( $claims['name'] ) ? sanitize_text_field( $claims['name'] ) : '',
			);
		}

		if ( 'facebook' === $provider ) {
			$token = self::get_json(
				add_query_arg(
					array(
						'client_id'     => rawurlencode( $s['facebook_app_id'] ),
						'client_secret' => rawurlencode( $s['facebook_app_secret'] ),
						'redirect_uri'  => rawurlencode( $redirect ),
						'code'          => rawurlencode( $code ),
					),
					'https://graph.facebook.com/v19.0/oauth/access_token'
				)
			);
			if ( is_wp_error( $token ) || empty( $token['access_token'] ) ) {
				return new WP_Error( 'token' );
			}
			$me = self::get_json(
				add_query_arg(
					array(
						'fields'          => 'id,name,email',
						'access_token'    => rawurlencode( $token['access_token'] ),
						'appsecret_proof' => hash_hmac( 'sha256', $token['access_token'], $s['facebook_app_secret'] ),
					),
					'https://graph.facebook.com/v19.0/me'
				)
			);
			if ( is_wp_error( $me ) || empty( $me['id'] ) ) {
				return new WP_Error( 'profile' );
			}
			return array(
				'sub'            => (string) $me['id'],
				'email'          => isset( $me['email'] ) ? sanitize_email( $me['email'] ) : '',
				'email_verified' => ! empty( $me['email'] ), // Facebook only returns confirmed emails.
				'name'           => isset( $me['name'] ) ? sanitize_text_field( $me['name'] ) : '',
			);
		}

		if ( 'apple' === $provider ) {
			$secret = self::apple_client_secret();
			if ( is_wp_error( $secret ) ) {
				return $secret;
			}
			$token = self::post_json(
				'https://appleid.apple.com/auth/token',
				array(
					'client_id'     => $s['apple_client_id'],
					'client_secret' => $secret,
					'code'          => $code,
					'grant_type'    => 'authorization_code',
					'redirect_uri'  => $redirect,
				)
			);
			if ( is_wp_error( $token ) || empty( $token['id_token'] ) ) {
				return new WP_Error( 'token' );
			}
			$claims = self::jwt_claims( $token['id_token'] );
			if ( ! $claims || ( $claims['iss'] ?? '' ) !== 'https://appleid.apple.com' || ( $claims['aud'] ?? '' ) !== $s['apple_client_id']
				|| (int) ( $claims['exp'] ?? 0 ) < time() - 60 || empty( $claims['sub'] ) ) {
				return new WP_Error( 'claims' );
			}
			$name = '';
			if ( is_array( $apple_user ) && ! empty( $apple_user['name'] ) ) {
				$name = trim( ( $apple_user['name']['firstName'] ?? '' ) . ' ' . ( $apple_user['name']['lastName'] ?? '' ) );
			}
			return array(
				'sub'            => (string) $claims['sub'],
				'email'          => isset( $claims['email'] ) ? sanitize_email( $claims['email'] ) : '',
				'email_verified' => isset( $claims['email_verified'] ) && ( true === $claims['email_verified'] || 'true' === $claims['email_verified'] ),
				'name'           => sanitize_text_field( $name ),
			);
		}
		return new WP_Error( 'provider' );
	}

	/** Find, link or create the WordPress user, then sign in. */
	public static function complete( $provider, $profile, $saved ) {
		$meta  = self::META_PREFIX . $provider;
		$found = get_users(
			array(
				'meta_key'   => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => $profile['sub'], // phpcs:ignore WordPress.DB.SlowDBQuery
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		$user_id = $found ? (int) $found[0] : 0;

		// Linking from the profile page.
		if ( ! empty( $saved['link'] ) ) {
			if ( $user_id && $user_id !== (int) $saved['link'] ) {
				UDB_Portal::redirect( 'profil', array( 'pesan' => 'oauth-taken' ) );
			}
			update_user_meta( (int) $saved['link'], $meta, $profile['sub'] );
			UDB_Portal::redirect( 'profil', array( 'pesan' => 'linked' ) );
		}

		if ( ! $user_id && $profile['email'] && $profile['email_verified'] ) {
			$existing = get_user_by( 'email', $profile['email'] );
			if ( $existing ) {
				if ( user_can( $existing, 'manage_options' ) ) {
					self::fail( 'oauth-admin' );
				}
				$user_id = (int) $existing->ID;
				update_user_meta( $user_id, $meta, $profile['sub'] );
			}
		}

		if ( ! $user_id ) {
			if ( ! UDB_Auth::registration_open() ) {
				self::fail( 'oauth-closed' );
			}
			if ( ! $profile['email'] ) {
				self::fail( 'oauth-no-email' );
			}
			$new = UDB_Auth::create_user( $profile['email'], $profile['name'] );
			if ( is_wp_error( $new ) ) {
				self::fail( 'oauth-error' );
			}
			$user_id = (int) $new;
			update_user_meta( $user_id, $meta, $profile['sub'] );
			update_user_meta( $user_id, UDB_Auth::HAS_PASSWORD, 0 );
			$saved['redirect'] = UDB_Portal::url( 'baru' );
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		do_action( 'wp_login', get_userdata( $user_id )->user_login, get_userdata( $user_id ) );
		$target = ! empty( $saved['redirect'] ) ? $saved['redirect'] : UDB_Portal::url( '' );
		wp_safe_redirect( add_query_arg( 'pesan', 'welcome', $target ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function post_json( $url, $body ) {
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/json' ),
				'body'    => $body,
			)
		);
		return self::decode( $res );
	}

	private static function get_json( $url ) {
		return self::decode( wp_remote_get( $url, array( 'timeout' => 15 ) ) );
	}

	private static function decode( $res ) {
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $json ) ) {
			return new WP_Error( 'http', 'HTTP ' . $code );
		}
		return $json;
	}

	public static function b64url_decode( $data ) {
		$data .= str_repeat( '=', ( 4 - strlen( $data ) % 4 ) % 4 );
		return base64_decode( strtr( $data, '-_', '+/' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	public static function b64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/** Claims of a JWT (payload only). */
	public static function jwt_claims( $jwt ) {
		$parts = explode( '.', (string) $jwt );
		if ( 3 !== count( $parts ) ) {
			return null;
		}
		$claims = json_decode( self::b64url_decode( $parts[1] ), true );
		return is_array( $claims ) ? $claims : null;
	}

	/** ES256-signed client secret required by Sign in with Apple. */
	public static function apple_client_secret() {
		$s   = UDB_Settings::all();
		$key = openssl_pkey_get_private( $s['apple_private_key'] );
		if ( ! $key ) {
			return new WP_Error( 'apple_key', 'Invalid Apple private key' );
		}
		$now    = time();
		$header = self::b64url_encode( wp_json_encode( array( 'alg' => 'ES256', 'kid' => $s['apple_key_id'] ) ) );
		$claims = self::b64url_encode(
			wp_json_encode(
				array(
					'iss' => $s['apple_team_id'],
					'iat' => $now,
					'exp' => $now + 5 * MINUTE_IN_SECONDS,
					'aud' => 'https://appleid.apple.com',
					'sub' => $s['apple_client_id'],
				)
			)
		);
		$input = $header . '.' . $claims;
		$der   = '';
		if ( ! openssl_sign( $input, $der, $key, OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'apple_sign', 'Signing failed' );
		}
		$raw = self::der_to_raw( $der, 32 );
		if ( ! $raw ) {
			return new WP_Error( 'apple_sign', 'Bad signature' );
		}
		return $input . '.' . self::b64url_encode( $raw );
	}

	/** Convert an ASN.1 DER ECDSA signature to the raw R||S form used by JWS. */
	public static function der_to_raw( $der, $size ) {
		$pos = 0;
		if ( "\x30" !== $der[ $pos++ ] ) {
			return false;
		}
		$len = ord( $der[ $pos++ ] );
		if ( $len & 0x80 ) {
			$pos += $len & 0x7f;
		}
		$out = '';
		for ( $i = 0; $i < 2; $i++ ) {
			if ( "\x02" !== $der[ $pos++ ] ) {
				return false;
			}
			$l    = ord( $der[ $pos++ ] );
			$int  = substr( $der, $pos, $l );
			$pos += $l;
			$int  = ltrim( $int, "\x00" );
			if ( strlen( $int ) > $size ) {
				return false;
			}
			$out .= str_pad( $int, $size, "\x00", STR_PAD_LEFT );
		}
		return $out;
	}

	/** Providers linked to a user. */
	public static function linked( $user_id ) {
		$out = array();
		foreach ( self::providers() as $k => $label ) {
			if ( get_user_meta( $user_id, self::META_PREFIX . $k, true ) ) {
				$out[ $k ] = $label;
			}
		}
		return $out;
	}
}
