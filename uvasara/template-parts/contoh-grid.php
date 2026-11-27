<?php
/**
 * Grid contoh undangan per kategori, dengan saringan. Dipakai di beranda dan halaman Contoh Undangan.
 *
 * @package uvasara
 */

if ( ! class_exists( 'UDB_Types_Acara' ) ) {
	return;
}

$flat   = ! empty( $args['flat'] ); // Satu grid rapat (beranda) alih-alih per kelompok kategori.
$cats   = UDB_Types_Acara::categories();
$groups = array();
foreach ( UDB_Types::all() as $key => $t ) {
	$groups[ isset( $t['kategori'] ) ? $t['kategori'] : 'perayaan' ][ $key ] = $t;
}
?>
<div class="section--contoh" data-contoh>
	<div class="wrap">
		<div class="contoh-filter" role="group" aria-label="<?php esc_attr_e( 'Saring kategori', 'uvasara' ); ?>">
			<button type="button" class="contoh-filter__btn is-active" data-filter="" aria-pressed="true"><?php esc_html_e( 'Semua', 'uvasara' ); ?></button>
			<?php foreach ( $cats as $ck => $c ) : ?>
				<?php if ( ! empty( $groups[ $ck ] ) ) : ?>
					<button type="button" class="contoh-filter__btn" data-filter="<?php echo esc_attr( $ck ); ?>" aria-pressed="false"><?php echo esc_html( $c['label'] ); ?> <span><?php echo count( $groups[ $ck ] ); ?></span></button>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<?php if ( $flat ) : ?>
			<ul class="contoh-grid contoh-grid--flat">
		<?php endif; ?>
		<?php foreach ( $cats as $ck => $c ) : ?>
			<?php if ( empty( $groups[ $ck ] ) ) { continue; } ?>
			<?php if ( ! $flat ) : ?>
			<div class="contoh-group" id="<?php echo esc_attr( $ck ); ?>" data-kat="<?php echo esc_attr( $ck ); ?>">
				<div class="contoh-group__head">
					<h3 class="section__title contoh-group__title"><?php echo esc_html( $c['label'] ); ?></h3>
					<p class="muted"><?php echo esc_html( $c['desc'] ); ?></p>
				</div>
				<ul class="contoh-grid">
			<?php endif; ?>
					<?php foreach ( $groups[ $ck ] as $key => $t ) : ?>
						<?php $pal = UDB_Types::palettes()[ $t['defaults']['design']['theme'] ?? 'emas' ] ?? array( 'accent' => '#8e6730', 'ink' => '#2f2620', 'light' => '#e9d8c4' ); ?>
						<li class="contoh-card"<?php echo $flat ? ' data-kat="' . esc_attr( $ck ) . '"' : ''; ?> style="--k-accent:<?php echo esc_attr( $pal['accent'] ); ?>;--k-ink:<?php echo esc_attr( $pal['ink'] ); ?>;--k-light:<?php echo esc_attr( $pal['light'] ); ?>">
							<div class="contoh-card__media">
								<img src="<?php echo esc_url( UDB_Types_Acara::image_url( $key ) ); ?>" alt="" loading="lazy" width="600" height="450">
								<span class="contoh-card__icon"><?php echo UDB_Types::icon_svg( $key, $pal['light'] ); // phpcs:ignore ?></span>
							</div>
							<div class="contoh-card__body">
								<?php if ( $flat ) : ?><span class="contoh-card__kat"><?php echo esc_html( $c['label'] ); ?></span><?php endif; ?>
								<h4 class="contoh-card__name"><?php echo esc_html( $t['label'] ); ?></h4>
								<p><?php echo esc_html( $t['description'] ); ?></p>
								<div class="contoh-card__actions">
									<a class="btn btn--sm btn--ghost" href="<?php echo esc_url( UDB_Portal::url( 'contoh/' . $key ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Lihat contoh', 'uvasara' ); ?> ↗</a>
									<a class="btn btn--sm btn--gold" href="<?php echo esc_url( add_query_arg( 'tipe', $key, uvasara_cta_url() ) ); ?>"><?php esc_html_e( 'Gunakan tema ini', 'uvasara' ); ?></a>
								</div>
							</div>
						</li>
					<?php endforeach; ?>
			<?php if ( ! $flat ) : ?>
				</ul>
			</div>
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( $flat ) : ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
<script>
(function () {
	var roots = document.querySelectorAll('[data-contoh]');
	var root = roots[roots.length - 1];
	if (!root || root.dataset.ready) return;
	root.dataset.ready = '1';
	root.addEventListener('click', function (e) {
		var b = e.target.closest('[data-filter]');
		if (!b) return;
		var f = b.getAttribute('data-filter');
		root.querySelectorAll('[data-filter]').forEach(function (x) { x.classList.toggle('is-active', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
		root.querySelectorAll('[data-kat]').forEach(function (g) { g.hidden = !!f && g.getAttribute('data-kat') !== f; });
	});
})();
</script>
