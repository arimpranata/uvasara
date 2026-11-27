<?php
/**
 * Invitation editor form, shared by wp-admin and the front-end portal.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Form {

	const GUESTS_KEY = '_udb_guests';
	const WA_KEY     = '_udb_wa_template';

	public static function default_wa() {
		return "Halo,\n\nKepada Yth. {nama}\n\nTanpa mengurangi rasa hormat, kami mengundang Bapak/Ibu/Saudara/i untuk hadir pada acara kami. Informasi lengkap dapat dilihat melalui undangan berikut:\n\n{link}\n\nMerupakan suatu kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.\n\nTerima kasih.";
	}

	/** Enqueue editor assets (wp.media + editor JS/CSS). */
	public static function enqueue() {
		wp_enqueue_media();
		wp_enqueue_style( 'udb-editor', UDB_URL . 'assets/admin/admin.css', array(), UDB_VERSION );
		wp_enqueue_script( 'udb-editor', UDB_URL . 'assets/admin/admin.js', array(), UDB_VERSION, true );
	}

	private static function field_id( $name ) {
		return 'udb-' . trim( preg_replace( '/[^a-z0-9]+/i', '-', $name ), '-' );
	}

	public static function render_input( $field, $name, $value ) {
		$id   = self::field_id( $name );
		$ph   = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
		$type = $field['type'];

		$key = preg_match( '/\[([A-Za-z0-9_]+)\]$/', $name, $km ) ? $km[1] : '';
		echo '<div class="udb-field udb-field--' . esc_attr( $type ) . '" data-key="' . esc_attr( $key ) . '">';

		if ( 'checkbox' === $type ) {
			echo '<label class="udb-check"><input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
			echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $value ), true, false ) . '> ';
			echo '<span>' . esc_html( $field['label'] ) . '</span></label>';
		} elseif ( 'style' === $type ) {
			echo '<span class="udb-label">' . esc_html( $field['label'] ) . '</span><div class="udb-styles">';
			foreach ( $field['options'] as $k => $label ) {
				printf(
					'<label class="udb-style udb-style--%1$s"><input type="radio" name="%2$s" value="%1$s" %3$s><span class="udb-style__art" aria-hidden="true"%5$s><i></i><i></i><i></i></span><span class="udb-style__name">%4$s</span></label>',
					esc_attr( $k ),
					esc_attr( $name ),
					checked( $value, $k, false ),
					esc_html( $label ),
					/** Gaya tambahan (mis. Studio Tema) boleh memberi warna kartu pilihannya. */
					( $udb_art = (string) apply_filters( 'udb_style_art_style', '', $k ) ) ? ' style="' . esc_attr( $udb_art ) . '"' : ''
				);
			}
			echo '</div>';
		} elseif ( 'theme' === $type ) {
			echo '<span class="udb-label">' . esc_html( $field['label'] ) . '</span><div class="udb-themes">';
			foreach ( UDB_Types::palettes() as $k => $p ) {
				printf(
					'<label class="udb-theme"><input type="radio" name="%1$s" value="%2$s" %3$s><span class="udb-theme__swatch" style="--a:%4$s;--l:%5$s;--i:%6$s;--s:%7$s"><i></i><i></i><i></i></span><span class="udb-theme__name">%8$s</span></label>',
					esc_attr( $name ),
					esc_attr( $k ),
					checked( $value, $k, false ),
					esc_attr( $p['accent'] ),
					esc_attr( $p['light'] ),
					esc_attr( $p['ink'] ),
					esc_attr( $p['seal'] ),
					esc_html( $p['label'] )
				);
			}
			echo '</div>';
		} else {
			echo '<label class="udb-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
			switch ( $type ) {
				case 'textarea':
					$rows = isset( $field['rows'] ) ? (int) $field['rows'] : 3;
					echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $rows ) . '" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
					break;
				case 'select':
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
					foreach ( $field['options'] as $k => $label ) {
						echo '<option value="' . esc_attr( $k ) . '" ' . selected( $value, $k, false ) . '>' . esc_html( $label ) . '</option>';
					}
					echo '</select>';
					break;
				case 'image':
				case 'audio':
					self::render_media( $field, $name, (int) $value, $id );
					break;
				case 'date':
				case 'time':
				case 'url':
					echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $ph ) . '">';
					break;
				default:
					echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $ph ) . '">';
			}
		}

		if ( ! empty( $field['help'] ) ) {
			echo '<p class="udb-help">' . esc_html( $field['help'] ) . '</p>';
		}
		echo '</div>';
	}

	private static function render_media( $field, $name, $value, $id ) {
		$is_image = 'image' === $field['type'];
		$preview  = '';
		$fallback = ! empty( $field['fallback'] ) ? UDB_URL . 'assets/' . $field['fallback'] : '';
		if ( $value ) {
			if ( $is_image ) {
				$src     = wp_get_attachment_image_url( $value, 'medium' );
				$preview = $src ? '<img src="' . esc_url( $src ) . '" alt="">' : '';
			} else {
				$preview = '<span class="dashicons dashicons-format-audio"></span> <span>' . esc_html( basename( (string) get_attached_file( $value ) ) ) . '</span>';
			}
		} elseif ( $fallback ) {
			$preview = '<img src="' . esc_url( $fallback ) . '" alt="" class="is-fallback"><em>' . esc_html__( 'Bawaan', 'undangan-digital-bali' ) . '</em>';
		}
		?>
		<div class="udb-media" data-type="<?php echo esc_attr( $field['type'] ); ?>" data-fallback="<?php echo esc_attr( $fallback ); ?>">
			<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ? $value : '' ); ?>">
			<div class="udb-media__preview<?php echo $is_image ? '' : ' is-audio'; ?>"><?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></div>
			<div class="udb-media__actions">
				<button type="button" class="button udb-media__select"><?php echo $is_image ? esc_html__( 'Pilih gambar', 'undangan-digital-bali' ) : esc_html__( 'Pilih musik', 'undangan-digital-bali' ); ?></button>
				<button type="button" class="button-link udb-media__remove"<?php echo $value ? '' : ' hidden'; ?>><?php esc_html_e( 'Hapus', 'undangan-digital-bali' ); ?></button>
			</div>
		</div>
		<?php
	}

	private static function render_row( $sid, $rep, $key, $row, $index_label ) {
		$name_base = 'udb[' . $sid . '][' . $rep['key'] . '][' . $key . ']';
		$tf        = $rep['title_field'];
		$title     = ! empty( $row[ $tf ] ) ? $row[ $tf ] : __( 'Baru', 'undangan-digital-bali' );
		?>
		<div class="udb-row" data-title-field="<?php echo esc_attr( $tf ); ?>">
			<div class="udb-row__head">
				<span class="udb-row__num"><?php echo esc_html( $index_label ); ?></span>
				<strong class="udb-row__title"><?php echo esc_html( $title ); ?></strong>
				<span class="udb-row__tools">
					<button type="button" class="button-link udb-row__up" title="<?php esc_attr_e( 'Naikkan', 'undangan-digital-bali' ); ?>"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
					<button type="button" class="button-link udb-row__down" title="<?php esc_attr_e( 'Turunkan', 'undangan-digital-bali' ); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
					<button type="button" class="button-link udb-row__toggle" title="<?php esc_attr_e( 'Buka / tutup', 'undangan-digital-bali' ); ?>"><span class="dashicons dashicons-edit"></span></button>
					<button type="button" class="button-link udb-row__remove" title="<?php esc_attr_e( 'Hapus', 'undangan-digital-bali' ); ?>"><span class="dashicons dashicons-trash"></span></button>
				</span>
			</div>
			<div class="udb-row__body"><div class="udb-grid">
			<?php
			foreach ( $rep['fields'] as $fk => $fdef ) {
				$val = isset( $row[ $fk ] ) ? $row[ $fk ] : $fdef['default'];
				self::render_input( $fdef, $name_base . '[' . $fk . ']', $val );
			}
			?>
			</div></div>
		</div>
		<?php
	}

	private static function render_repeater( $sid, $rep, $rows ) {
		$rows = array_values( (array) $rows );
		echo '<div class="udb-repeater" data-next="' . esc_attr( count( $rows ) ) . '">';
		if ( ! empty( $rep['label'] ) ) {
			echo '<h4 class="udb-repeater__label">' . esc_html( $rep['label'] ) . '</h4>';
		}
		echo '<div class="udb-repeater__rows">';
		foreach ( $rows as $i => $row ) {
			self::render_row( $sid, $rep, $i, $row, $i + 1 );
		}
		echo '</div>';
		echo '<button type="button" class="button udb-repeater__add"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html( ! empty( $rep['add_label'] ) ? $rep['add_label'] : __( 'Tambah', 'undangan-digital-bali' ) ) . '</button>';
		echo '<script type="text/template" class="udb-repeater__tpl">';
		ob_start();
		self::render_row( $sid, $rep, '__KEY__', array(), '+' );
		echo str_replace( '</script', '<\/script', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</script></div>';
	}

	/** Full tabbed editor. */
	public static function render_editor( $post, $data = null ) {
		$type     = UDB_Types::of( $post->ID );
		$data     = $data ? $data : UDB_Schema::get( $post->ID );
		$sections = UDB_Schema::sections( $type );

		wp_nonce_field( 'udb_save_' . $post->ID, 'udb_nonce' );

		$groups = self::tab_groups( $sections );
		$order  = array();
		foreach ( $groups as $g ) {
			foreach ( $g['tabs'] as $tid => $t ) {
				$order[] = array( 'id' => $tid, 'label' => $t['label'] );
			}
		}
		$first_id = $order[0]['id'];
		?>
		<div class="udb-editor" data-post="<?php echo esc_attr( $post->ID ); ?>">
			<nav class="udb-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Bagian undangan', 'undangan-digital-bali' ); ?>">
				<?php foreach ( $groups as $g ) : ?>
					<div class="udb-tabgroup">
						<span class="udb-tabgroup__label"><?php echo esc_html( $g['label'] ); ?></span>
						<?php
						foreach ( $g['tabs'] as $tid => $t ) {
							printf(
								'<button type="button" role="tab" class="udb-tab%1$s" data-tab="%2$s" aria-selected="%3$s"><span class="dashicons %4$s" aria-hidden="true"></span><span class="udb-tab__text">%5$s</span></button>',
								$tid === $first_id ? ' is-active' : '',
								esc_attr( $tid ),
								$tid === $first_id ? 'true' : 'false',
								esc_attr( $t['icon'] ),
								esc_html( $t['label'] )
							);
						}
						?>
					</div>
				<?php endforeach; ?>
			</nav>
			<div class="udb-panels">
			<?php
			$panel_nav = function ( $id ) use ( $order ) {
				$ids = wp_list_pluck( $order, 'id' );
				$i   = array_search( $id, $ids, true );
				echo '<div class="udb-panel__nav">';
				if ( $i > 0 ) {
					echo '<button type="button" class="button udb-go" data-go="' . esc_attr( $order[ $i - 1 ]['id'] ) . '">← ' . esc_html( $order[ $i - 1 ]['label'] ) . '</button>';
				} else {
					echo '<span></span>';
				}
				if ( false !== $i && $i < count( $order ) - 1 ) {
					echo '<button type="button" class="button udb-go udb-go--next" data-go="' . esc_attr( $order[ $i + 1 ]['id'] ) . '">' . esc_html( $order[ $i + 1 ]['label'] ) . ' →</button>';
				}
				echo '</div>';
			};
			foreach ( $sections as $sid => $section ) {
				echo '<section class="udb-panel' . ( $sid === $first_id ? ' is-active' : '' ) . '" data-panel="' . esc_attr( $sid ) . '" role="tabpanel">';
				echo '<h3 class="udb-panel__title">' . esc_html( $section['title'] ) . '</h3>';
				if ( ! empty( $section['intro'] ) ) {
					echo '<p class="udb-intro">' . esc_html( $section['intro'] ) . '</p>';
				}
				echo '<div class="udb-grid">';
				foreach ( $section['fields'] as $key => $field ) {
					self::render_input( $field, 'udb[' . $sid . '][' . $key . ']', $data[ $sid ][ $key ] );
				}
				echo '</div>';
				if ( ! empty( $section['repeater'] ) ) {
					self::render_repeater( $sid, $section['repeater'], $data[ $sid ][ $section['repeater']['key'] ] );
				}
				$panel_nav( $sid );
				echo '</section>';
			}
			self::render_guests_panel( $post, $panel_nav );
			self::render_tools_panel( $post, $panel_nav );
			/** Panel tambahan; pasangkan dengan tab dari filter udb_editor_tab_groups. */
			do_action( 'udb_editor_panels', $post, $panel_nav );
			?>
			</div>
		</div>
		<?php
	}

	/** Tabs grouped for the editor navigation. */
	public static function tab_groups( $sections ) {
		$icons  = array(
			'cover'        => 'dashicons-email-alt',
			'letter'       => 'dashicons-media-text',
			'participants' => 'dashicons-groups',
			'families'     => 'dashicons-heart',
			'mantra'       => 'dashicons-format-quote',
			'closing'      => 'dashicons-edit-page',
			'event'        => 'dashicons-calendar-alt',
			'agenda'       => 'dashicons-list-view',
			'location'     => 'dashicons-location',
			'contact'      => 'dashicons-whatsapp',
			'design'       => 'dashicons-art',
			'media'        => 'dashicons-format-image',
			'guests'       => 'dashicons-share',
			'tools'        => 'dashicons-database-export',
		);
		$layout = array(
			'isi'      => array( __( 'Isi', 'undangan-digital-bali' ), array( 'cover', 'letter', 'participants', 'families', 'mantra', 'closing' ) ),
			'acara'    => array( __( 'Acara', 'undangan-digital-bali' ), array( 'event', 'agenda', 'location', 'contact' ) ),
			'tampilan' => array( __( 'Tampilan', 'undangan-digital-bali' ), array( 'design', 'media' ) ),
			'bagikan'  => array( __( 'Bagikan', 'undangan-digital-bali' ), array( 'guests', 'tools' ) ),
		);
		$extra  = array(
			'guests' => __( 'Tamu & Link', 'undangan-digital-bali' ),
			'tools'  => __( 'Impor / Ekspor', 'undangan-digital-bali' ),
		);
		$used   = array();
		$groups = array();
		foreach ( $layout as $gid => list( $glabel, $ids ) ) {
			$tabs = array();
			foreach ( $ids as $id ) {
				if ( isset( $sections[ $id ] ) ) {
					$tabs[ $id ] = array( 'label' => $sections[ $id ]['title'], 'icon' => $icons[ $id ] ?? 'dashicons-admin-generic' );
				} elseif ( isset( $extra[ $id ] ) ) {
					$tabs[ $id ] = array( 'label' => $extra[ $id ], 'icon' => $icons[ $id ] );
				}
				$used[] = $id;
			}
			$groups[ $gid ] = array( 'label' => $glabel, 'tabs' => $tabs );
		}
		foreach ( $sections as $id => $section ) { // Sections added through filters.
			if ( ! in_array( $id, $used, true ) ) {
				$groups['isi']['tabs'][ $id ] = array( 'label' => $section['title'], 'icon' => 'dashicons-admin-generic' );
			}
		}
		/** Tambah atau ubah grup tab editor (mis. dari plugin lain). */
		return apply_filters( 'udb_editor_tab_groups', $groups, $sections );
	}

	private static function render_guests_panel( $post, $panel_nav = null ) {
		$guests   = (string) get_post_meta( $post->ID, self::GUESTS_KEY, true );
		$template = (string) get_post_meta( $post->ID, self::WA_KEY, true );
		if ( '' === $template ) {
			$template = self::default_wa();
		}
		$link = get_permalink( $post );
		?>
		<section class="udb-panel" data-panel="guests" role="tabpanel">
			<h3 class="udb-panel__title"><?php esc_html_e( 'Tamu & Link', 'undangan-digital-bali' ); ?></h3>
			<p class="udb-intro"><?php esc_html_e( 'Tulis satu nama tamu per baris. Link pribadi dibuat otomatis, siap disalin atau dikirim lewat WhatsApp.', 'undangan-digital-bali' ); ?></p>
			<?php if ( 'publish' !== $post->post_status ) : ?>
				<div class="udb-note"><?php esc_html_e( 'Undangan belum dipublikasikan. Link tamu baru bisa dibuka orang lain setelah undangan dipublikasikan.', 'undangan-digital-bali' ); ?></div>
			<?php endif; ?>
			<div class="udb-guests" data-base="<?php echo esc_attr( $link ); ?>">
				<div class="udb-guests__inputs">
					<div class="udb-field">
						<label class="udb-label" for="udb-guests"><?php esc_html_e( 'Daftar tamu', 'undangan-digital-bali' ); ?></label>
						<textarea id="udb-guests" name="udb_guests" rows="10" placeholder="I Gusti Ngurah Putra&#10;Ida Bagus Made Oka &amp; Keluarga"><?php echo esc_textarea( $guests ); ?></textarea>
					</div>
					<div class="udb-field">
						<label class="udb-label" for="udb-wa"><?php esc_html_e( 'Pesan WhatsApp', 'undangan-digital-bali' ); ?></label>
						<textarea id="udb-wa" name="udb_wa_template" rows="10"><?php echo esc_textarea( $template ); ?></textarea>
						<p class="udb-help"><?php echo wp_kses_post( __( 'Gunakan <code>{nama}</code> untuk nama tamu dan <code>{link}</code> untuk link undangan.', 'undangan-digital-bali' ) ); ?></p>
					</div>
				</div>
				<div class="udb-guests__toolbar">
					<strong class="udb-guests__count"></strong>
					<button type="button" class="button udb-guests__copyall"><?php esc_html_e( 'Salin semua link', 'undangan-digital-bali' ); ?></button>
				</div>
				<table class="widefat striped udb-guests__table">
					<thead><tr><th><?php esc_html_e( 'Nama', 'undangan-digital-bali' ); ?></th><th><?php esc_html_e( 'Link', 'undangan-digital-bali' ); ?></th><th></th></tr></thead>
					<tbody></tbody>
				</table>
			</div>
			<?php
			if ( $panel_nav ) {
				$panel_nav( 'guests' );
			}
			?>
		</section>
		<?php
	}

	private static function render_tools_panel( $post, $panel_nav = null ) {
		$json = wp_json_encode( UDB_Schema::export( $post->ID ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		?>
		<section class="udb-panel" data-panel="tools" role="tabpanel">
			<h3 class="udb-panel__title"><?php esc_html_e( 'Impor / Ekspor', 'undangan-digital-bali' ); ?></h3>
			<p class="udb-intro"><?php esc_html_e( 'Salin data undangan ini untuk dipakai di undangan lain, atau tempel data dari undangan lain. Gambar, foto dan musik tidak ikut disalin.', 'undangan-digital-bali' ); ?></p>
			<div class="udb-grid udb-grid--2">
				<div class="udb-field">
					<label class="udb-label" for="udb-export"><?php esc_html_e( 'Ekspor', 'undangan-digital-bali' ); ?></label>
					<textarea id="udb-export" rows="14" readonly class="code"><?php echo esc_textarea( $json ); ?></textarea>
					<p><button type="button" class="button udb-copy" data-target="#udb-export"><?php esc_html_e( 'Salin data', 'undangan-digital-bali' ); ?></button></p>
				</div>
				<div class="udb-field">
					<label class="udb-label" for="udb-import"><?php esc_html_e( 'Impor', 'undangan-digital-bali' ); ?></label>
					<textarea id="udb-import" name="udb_import" rows="14" class="code" placeholder="{ ... }"></textarea>
					<p class="udb-help"><?php esc_html_e( 'Tempel data lalu simpan. Teks undangan ini akan diganti.', 'undangan-digital-bali' ); ?></p>
				</div>
			</div>
			<?php
			if ( $panel_nav ) {
				$panel_nav( 'tools' );
			}
			?>
		</section>
		<?php
	}

	/**
	 * Read the submitted form (nonce + capability checked).
	 *
	 * @return array|null Sanitized data, or null when the request is not valid.
	 */
	public static function data_from_request( $post_id, &$import_status = null ) {
		if ( ! isset( $_POST['udb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['udb_nonce'] ) ), 'udb_save_' . $post_id ) ) {
			return null;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return null;
		}
		$type    = UDB_Types::of( $post_id );
		$current = UDB_Schema::get( $post_id );

		$import = isset( $_POST['udb_import'] ) ? trim( wp_unslash( $_POST['udb_import'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decoded and sanitized via schema.
		if ( '' !== $import ) {
			$decoded = json_decode( $import, true );
			if ( is_array( $decoded ) ) {
				$import_status = 'import_ok';
				return UDB_Schema::sanitize( $decoded, $current, $type, true );
			}
			$import_status = 'import_fail';
			return $current;
		}
		if ( isset( $_POST['udb'] ) && is_array( $_POST['udb'] ) ) {
			$raw = wp_unslash( $_POST['udb'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized via schema.
			return UDB_Schema::sanitize( $raw, $current, $type );
		}
		return $current;
	}

	/** Save the submitted form. Returns the import status ('', import_ok, import_fail) or false. */
	public static function save_request( $post_id ) {
		$status = '';
		$data   = self::data_from_request( $post_id, $status );
		if ( null === $data ) {
			return false;
		}
		update_post_meta( $post_id, UDB_Schema::META_KEY, $data );
		do_action( 'udb_editor_saved', $post_id, $data );

		if ( isset( $_POST['udb_guests'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verified in data_from_request().
			update_post_meta( $post_id, self::GUESTS_KEY, sanitize_textarea_field( wp_unslash( $_POST['udb_guests'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_POST['udb_wa_template'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_post_meta( $post_id, self::WA_KEY, sanitize_textarea_field( wp_unslash( $_POST['udb_wa_template'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		return $status;
	}
}
