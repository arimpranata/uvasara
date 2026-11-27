<?php
/**
 * Pembaruan otomatis dari GitHub (arimpranata/uvasara) untuk tema dan plugin Uvasara.
 *
 * Membaca updates.json di cabang main, lalu menampilkan "Pembaruan tersedia" di Dasbor → Pembaruan
 * bila versinya lebih baru. Berkas zip diunduh dari GitHub Release. Berkas ini identik di semua
 * paket Uvasara; kelas hanya dimuat sekali.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Uvasara_Updater_V1' ) ) {

	class Uvasara_Updater_V1 {

		const MANIFEST = 'https://raw.githubusercontent.com/arimpranata/uvasara/main/updates.json';
		const CACHE    = 'uvasara_updates_manifest';

		private static $items  = array();
		private static $booted = false;

		/**
		 * Daftarkan satu paket.
		 *
		 * @param array $args { slug, type: plugin|theme, version, file (basename plugin, mis. folder/file.php) }.
		 */
		public static function register( $args ) {
			self::$items[ $args['slug'] ] = $args;
			if ( self::$booted ) {
				return;
			}
			self::$booted = true;
			add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'plugins' ) );
			add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'themes' ) );
			add_filter( 'plugins_api', array( __CLASS__, 'info' ), 20, 3 );
			add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ) );
		}

		public static function flush() {
			delete_site_transient( self::CACHE );
		}

		private static function manifest() {
			$force = is_admin() && ! empty( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification -- tombol "Periksa lagi" bawaan WordPress.
			$m     = $force ? false : get_site_transient( self::CACHE );
			if ( false === $m ) {
				$r  = wp_remote_get( self::MANIFEST, array( 'timeout' => 10, 'headers' => array( 'Accept' => 'application/json' ) ) );
				$ok = ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r );
				$m  = $ok ? json_decode( wp_remote_retrieve_body( $r ), true ) : array();
				$m  = is_array( $m ) ? $m : array();
				set_site_transient( self::CACHE, $m, $m ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
			}
			return is_array( $m ) ? $m : array();
		}

		private static function entry( $slug ) {
			$m = self::manifest();
			$e = isset( $m['packages'][ $slug ] ) ? $m['packages'][ $slug ] : null;
			return is_array( $e ) && ! empty( $e['version'] ) && ! empty( $e['download_url'] ) ? $e : null;
		}

		public static function plugins( $transient ) {
			if ( ! is_object( $transient ) ) {
				return $transient;
			}
			foreach ( self::$items as $slug => $it ) {
				if ( 'plugin' !== $it['type'] ) {
					continue;
				}
				$e = self::entry( $slug );
				if ( ! $e ) {
					continue;
				}
				$o = (object) array(
					'id'           => 'github.com/arimpranata/uvasara/' . $slug,
					'slug'         => $slug,
					'plugin'       => $it['file'],
					'new_version'  => $e['version'],
					'url'          => isset( $e['homepage'] ) ? $e['homepage'] : '',
					'package'      => $e['download_url'],
					'requires'     => isset( $e['requires'] ) ? $e['requires'] : '',
					'requires_php' => isset( $e['requires_php'] ) ? $e['requires_php'] : '',
					'tested'       => isset( $e['tested'] ) ? $e['tested'] : '',
					'icons'        => array(),
				);
				if ( version_compare( $e['version'], $it['version'], '>' ) ) {
					$transient->response[ $it['file'] ] = $o;
				} else {
					$transient->no_update[ $it['file'] ] = $o;
				}
			}
			return $transient;
		}

		public static function themes( $transient ) {
			if ( ! is_object( $transient ) ) {
				return $transient;
			}
			foreach ( self::$items as $slug => $it ) {
				if ( 'theme' !== $it['type'] ) {
					continue;
				}
				$e = self::entry( $slug );
				if ( ! $e ) {
					continue;
				}
				$o = array(
					'theme'        => $slug,
					'new_version'  => $e['version'],
					'url'          => isset( $e['homepage'] ) ? $e['homepage'] : '',
					'package'      => $e['download_url'],
					'requires'     => isset( $e['requires'] ) ? $e['requires'] : '',
					'requires_php' => isset( $e['requires_php'] ) ? $e['requires_php'] : '',
				);
				if ( version_compare( $e['version'], $it['version'], '>' ) ) {
					$transient->response[ $slug ] = $o;
				} else {
					$transient->no_update[ $slug ] = $o;
				}
			}
			return $transient;
		}

		/** Jendela "Lihat detail versi" untuk plugin. */
		public static function info( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) || ! isset( self::$items[ $args->slug ] ) ) {
				return $result;
			}
			$e = self::entry( $args->slug );
			if ( ! $e ) {
				return $result;
			}
			return (object) array(
				'name'          => isset( $e['name'] ) ? $e['name'] : $args->slug,
				'slug'          => $args->slug,
				'version'       => $e['version'],
				'author'        => 'Uvasara',
				'homepage'      => isset( $e['homepage'] ) ? $e['homepage'] : '',
				'requires'      => isset( $e['requires'] ) ? $e['requires'] : '',
				'requires_php'  => isset( $e['requires_php'] ) ? $e['requires_php'] : '',
				'tested'        => isset( $e['tested'] ) ? $e['tested'] : '',
				'last_updated'  => isset( $e['released'] ) ? $e['released'] : '',
				'download_link' => $e['download_url'],
				'sections'      => array(
					'changelog' => isset( $e['changelog'] ) ? wp_kses_post( $e['changelog'] ) : '',
				),
			);
		}
	}
}
