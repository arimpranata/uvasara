<?php
/**
 * Pembaruan otomatis dari GitHub (arimpranata/uvasara) untuk tema dan plugin Uvasara.
 *
 * Membaca updates.json di cabang main, lalu menampilkan "Pembaruan tersedia" di Dasbor → Pembaruan
 * bila versinya lebih baru. Berkas zip diunduh dari GitHub Release.
 *
 * V2: cukup satu paket (tema atau plugin mana pun) yang memuat berkas ini; semua paket Uvasara yang
 * terpasang ikut ditawarkan pembaruannya, termasuk versi lama yang belum punya pembaru sendiri.
 * Kelas hanya dimuat sekali dan boleh berdampingan dengan V1.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Uvasara_Updater_V2' ) ) {

	class Uvasara_Updater_V2 {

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
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'widget' ) );
		}

		/** Semua paket Uvasara yang terpasang: yang terdaftar + yang ada di manifest dan di situs ini. */
		private static function installed() {
			$items = self::$items;
			$m     = self::manifest();
			if ( empty( $m['packages'] ) || ! is_array( $m['packages'] ) ) {
				return $items;
			}
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugins = array();
			foreach ( get_plugins() as $file => $data ) {
				$plugins[ dirname( $file ) ] = array( $file, $data['Version'] );
			}
			foreach ( $m['packages'] as $slug => $e ) {
				if ( isset( $items[ $slug ] ) || empty( $e['type'] ) ) {
					continue;
				}
				if ( 'plugin' === $e['type'] && isset( $plugins[ $slug ] ) ) {
					$items[ $slug ] = array( 'slug' => $slug, 'type' => 'plugin', 'version' => $plugins[ $slug ][1], 'file' => $plugins[ $slug ][0] );
				} elseif ( 'theme' === $e['type'] ) {
					$t = wp_get_theme( $slug );
					if ( $t->exists() ) {
						$items[ $slug ] = array( 'slug' => $slug, 'type' => 'theme', 'version' => $t->get( 'Version' ) );
					}
				}
			}
			return $items;
		}

		/* ---------------------------- Dasbor ---------------------------- */

		public static function widget() {
			if ( current_user_can( 'update_plugins' ) && current_user_can( 'update_themes' ) ) {
				wp_add_dashboard_widget( 'uvasara_pembaruan', 'Pembaruan Uvasara', array( __CLASS__, 'widget_html' ) );
			}
		}

		public static function widget_html() {
			$new = 0;
			echo '<table class="widefat striped" style="border:0"><thead><tr><th>Paket</th><th>Terpasang</th><th>Terbaru</th></tr></thead><tbody>';
			foreach ( self::installed() as $slug => $it ) {
				$e    = self::entry( $slug );
				$more = $e && version_compare( $e['version'], $it['version'], '>' );
				$new += $more ? 1 : 0;
				echo '<tr><td>' . esc_html( $e && ! empty( $e['name'] ) ? $e['name'] : $slug ) . '</td><td>' . esc_html( $it['version'] ) . '</td><td>' . ( $e ? ( $more ? '<strong>' . esc_html( $e['version'] ) . '</strong>' : esc_html( $e['version'] ) . ' ✓' ) : '—' ) . '</td></tr>';
			}
			echo '</tbody></table>';
			if ( ! self::manifest() ) {
				echo '<p>Daftar versi di GitHub belum bisa dibaca. Coba "Periksa pembaruan".</p>';
			}
			$url = self_admin_url( 'update-core.php?force-check=1' );
			echo '<p><a class="button' . ( $new ? ' button-primary' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $new ? sprintf( 'Pasang %d pembaruan', $new ) : 'Periksa pembaruan' ) . '</a></p>';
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
			foreach ( self::installed() as $slug => $it ) {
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
			foreach ( self::installed() as $slug => $it ) {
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
			if ( 'plugin_information' !== $action || empty( $args->slug ) || ! isset( self::installed()[ $args->slug ] ) ) {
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
