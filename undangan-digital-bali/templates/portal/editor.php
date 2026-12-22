<?php
/**
 * Editor with live preview.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

$udb_post      = $udb_vars['post'];
$udb_status    = $udb_post->post_status;
$udb_published = 'publish' === $udb_status;
$udb_tdef      = UDB_Types::get( UDB_Types::of( $udb_post->ID ) );
$udb_preview   = UDB_Portal::url( 'pratinjau/' . $udb_post->ID );
$udb_link      = get_permalink( $udb_post );
$udb_paket     = UDB_Paket::get( $udb_post->ID );
$udb_can_pub   = current_user_can( 'manage_options' ) || ( current_user_can( 'publish_udb_undangans' ) && UDB_Paket::allows( $udb_post->ID, 'publish' ) );
?>
<form id="udb-edit-form" class="ed" method="post" action="<?php echo esc_url( UDB_Portal::url( 'edit/' . $udb_post->ID ) ); ?>" data-preview="<?php echo esc_attr( $udb_preview ); ?>">
	<input type="hidden" name="udb_tab" value="">
	<div class="ed__bar">
		<a class="ed__back" href="<?php echo esc_url( UDB_Portal::url( '' ) ); ?>" title="<?php esc_attr_e( 'Kembali ke dashboard', 'undangan-digital-bali' ); ?>">←</a>
		<div class="ed__title">
			<input type="text" name="post_title" value="<?php echo esc_attr( $udb_post->post_title ); ?>" aria-label="<?php esc_attr_e( 'Judul undangan', 'undangan-digital-bali' ); ?>" maxlength="120">
			<span class="ed__meta">
				<span class="pt-badge"><?php echo esc_html( $udb_tdef['short'] ); ?></span>
				<span class="pt-status pt-status--<?php echo esc_attr( $udb_status ); ?>"><?php echo esc_html( UDB_Portal::status_label( $udb_status ) ); ?></span>
				<span class="pt-badge pt-badge--paket"><?php echo esc_html( sprintf( __( 'Paket %s', 'undangan-digital-bali' ), $udb_paket['nama'] ) ); ?></span>
			</span>
		</div>
		<div class="ed__actions">
			<button type="submit" name="udb_action" value="save" class="pt-btn pt-btn--ghost"><?php esc_html_e( 'Simpan', 'undangan-digital-bali' ); ?></button>
			<button type="button" class="pt-btn pt-btn--ghost ed__preview-open"><?php esc_html_e( 'Pratinjau', 'undangan-digital-bali' ); ?></button>
			<?php if ( $udb_published ) : ?>
				<button type="submit" name="udb_action" value="publish" class="pt-btn pt-btn--primary"><?php esc_html_e( 'Perbarui', 'undangan-digital-bali' ); ?></button>
			<?php elseif ( $udb_can_pub ) : ?>
				<button type="submit" name="udb_action" value="publish" class="pt-btn pt-btn--primary"><?php esc_html_e( 'Publikasikan', 'undangan-digital-bali' ); ?></button>
			<?php else : ?>
				<button type="submit" name="udb_action" value="publish" class="pt-btn pt-btn--primary"><?php esc_html_e( 'Publikasikan', 'undangan-digital-bali' ); ?></button>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $udb_published ) : ?>
		<div class="ed__share">
			<span><?php esc_html_e( 'Link undangan:', 'undangan-digital-bali' ); ?></span>
			<input type="text" readonly id="udb-sharelink" value="<?php echo esc_attr( $udb_link ); ?>">
			<button type="button" class="pt-btn pt-btn--sm" data-copy="<?php echo esc_attr( $udb_link ); ?>"><?php esc_html_e( 'Salin', 'undangan-digital-bali' ); ?></button>
			<a class="pt-btn pt-btn--sm pt-btn--ghost" href="<?php echo esc_url( $udb_link ); ?>" target="_blank"><?php esc_html_e( 'Buka', 'undangan-digital-bali' ); ?> ↗</a>
			<?php do_action( 'udb_editor_share_actions', $udb_post ); ?>
			<button type="submit" name="udb_action" value="unpublish" class="pt-link"><?php esc_html_e( 'Batalkan publikasi', 'undangan-digital-bali' ); ?></button>
		</div>
	<?php endif; ?>

	<div class="ed__paket">
		<?php do_action( 'udb_galeri_opsi', $udb_post ); ?>
		<span>
			<?php
			$udb_on = array();
			foreach ( array( 'publish' => __( 'Publikasi', 'undangan-digital-bali' ), 'lengkap' => __( 'Amplop digital, galeri slide & pantauan', 'undangan-digital-bali' ), 'kamera' => __( 'Kamera Tamu', 'undangan-digital-bali' ), 'bantuan' => __( 'Bantuan tim', 'undangan-digital-bali' ) ) as $udb_f => $udb_label ) {
				$udb_on[] = ( UDB_Paket::allows( $udb_post->ID, $udb_f ) ? '✓ ' : '✕ ' ) . $udb_label;
			}
			/* translators: 1: package, 2: features */
			echo esc_html( sprintf( __( 'Paket %1$s · %2$s', 'undangan-digital-bali' ), $udb_paket['nama'], implode( '  ·  ', $udb_on ) ) );
			?>
		</span>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<label class="ed__paket-admin"><?php esc_html_e( 'Atur paket (admin):', 'undangan-digital-bali' ); ?>
				<select name="udb_paket">
					<?php foreach ( UDB_Paket::all() as $udb_k => $udb_p ) : ?>
						<option value="<?php echo esc_attr( $udb_k ); ?>" <?php selected( UDB_Paket::of( $udb_post->ID ), $udb_k ); ?>><?php echo esc_html( $udb_p['nama'] . ' · ' . UDB_Paket::rupiah( $udb_p['harga'] ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php elseif ( 'titanium' !== UDB_Paket::of( $udb_post->ID ) ) : ?>
			<?php $udb_open = UDB_Bayar::open_for( (int) $udb_post->post_author, $udb_post->ID ); ?>
			<?php if ( $udb_open && 'menunggu' !== $udb_open->status ) : ?>
				<a class="pt-link" href="<?php echo esc_url( UDB_Bayar::url( $udb_open ) ); ?>"><?php echo esc_html( UDB_Bayar::status_labels()[ $udb_open->status ] ); ?> · <?php echo esc_html( $udb_open->kode ); ?></a>
			<?php else : ?>
				<a class="pt-link" href="<?php echo esc_url( UDB_Paket::upgrade_url( $udb_post->ID, UDB_Paket::allows( $udb_post->ID, 'publish' ) ? ( UDB_Paket::allows( $udb_post->ID, 'lengkap' ) ? 'gold' : 'silver' ) : 'silver' ) ); ?>"><?php echo UDB_Paket::allows( $udb_post->ID, 'publish' ) ? esc_html__( 'Naik paket', 'undangan-digital-bali' ) : esc_html__( 'Pilih paket', 'undangan-digital-bali' ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<div class="ed__body">
		<div class="ed__form">
			<?php UDB_Form::render_editor( $udb_post ); ?>
		</div>
		<aside class="ed__preview" aria-label="<?php esc_attr_e( 'Pratinjau', 'undangan-digital-bali' ); ?>">
			<div class="ed__preview-bar">
				<strong><?php esc_html_e( 'Pratinjau langsung', 'undangan-digital-bali' ); ?></strong>
				<label class="pt-check"><input type="checkbox" class="ed__skip" checked> <?php esc_html_e( 'Lewati amplop', 'undangan-digital-bali' ); ?></label>
				<button type="button" class="pt-link ed__refresh"><?php esc_html_e( 'Muat ulang', 'undangan-digital-bali' ); ?></button>
				<a class="pt-link" href="<?php echo esc_url( $udb_preview ); ?>" target="_blank"><?php esc_html_e( 'Tab baru', 'undangan-digital-bali' ); ?> ↗</a>
				<button type="button" class="pt-link ed__preview-close"><?php esc_html_e( 'Tutup', 'undangan-digital-bali' ); ?></button>
			</div>
			<div class="ed__phone">
				<iframe name="udb-preview" title="<?php esc_attr_e( 'Pratinjau undangan', 'undangan-digital-bali' ); ?>" src="<?php echo esc_url( add_query_arg( 'skip', 1, $udb_preview ) ); ?>"></iframe>
				<span class="ed__loading" hidden><?php esc_html_e( 'Memperbarui…', 'undangan-digital-bali' ); ?></span>
			</div>
		</aside>
	</div>

	<div class="ed__dock" role="toolbar" aria-label="<?php esc_attr_e( 'Aksi undangan', 'undangan-digital-bali' ); ?>">
		<button type="button" class="ed__dock-btn ed__preview-open"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php esc_html_e( 'Pratinjau', 'undangan-digital-bali' ); ?></button>
		<button type="submit" name="udb_action" value="save" class="ed__dock-btn"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Simpan', 'undangan-digital-bali' ); ?></button>
		<?php if ( current_user_can( 'edit_post', $udb_post->ID ) ) : ?>
			<button type="submit" name="udb_action" value="publish" class="ed__dock-btn ed__dock-btn--primary"><span class="dashicons dashicons-megaphone" aria-hidden="true"></span><?php echo $udb_published ? esc_html__( 'Perbarui', 'undangan-digital-bali' ) : esc_html__( 'Publikasikan', 'undangan-digital-bali' ); ?></button>
		<?php endif; ?>
	</div>
</form>
