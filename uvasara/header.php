<?php
/**
 * Header.
 *
 * @package uvasara
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#fffaf3">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#isi"><?php esc_html_e( 'Lompat ke isi', 'uvasara' ); ?></a>

<?php $uvasara_bar = uvasara_promo_bar(); ?>
<?php if ( $uvasara_bar ) : ?>
	<div class="promo" data-promo>
		<span class="promo__text"><?php echo esc_html( $uvasara_bar['label'] ); ?></span>
		<span class="promo__badge"><?php echo esc_html( $uvasara_bar['badge'] ); ?></span>
		<?php if ( $uvasara_bar['end'] ) : ?><span class="promo__timer"><?php esc_html_e( 'Berakhir dalam', 'uvasara' ); ?> <b data-promo-timer>--:--:--</b></span><?php endif; ?>
		<a class="promo__cta" href="<?php echo esc_url( uvasara_harga_url() ); ?>"><?php echo esc_html( uvasara_opt( 'promo_cta' ) ); ?> <?php echo uvasara_icon( 'arrow' ); // phpcs:ignore ?></a>
	</div>
<?php endif; ?>

<header class="site-header" data-header>
	<div class="wrap site-header__inner">
		<?php uvasara_brand(); ?>

		<nav class="nav" aria-label="<?php esc_attr_e( 'Menu utama', 'uvasara' ); ?>" data-nav>
			<?php uvasara_menu( 'primary', 'nav__menu' ); ?>
			<div class="nav__mobile-extra">
				<?php if ( is_user_logged_in() ) : ?>
					<a class="btn btn--ghost" href="<?php echo esc_url( uvasara_account_url() ); ?>"><?php echo esc_html( uvasara_account_label() ); ?></a>
				<?php else : ?>
					<a class="btn btn--ghost" href="<?php echo esc_url( uvasara_login_url() ); ?>"><?php esc_html_e( 'Masuk', 'uvasara' ); ?></a>
				<?php endif; ?>
			</div>
		</nav>

		<div class="site-header__actions">
			<?php uvasara_language_switcher(); ?>
			<?php if ( is_user_logged_in() ) : ?>
				<a class="link-quiet hide-sm" href="<?php echo esc_url( uvasara_account_url() ); ?>"><?php echo esc_html( uvasara_account_label() ); ?></a>
			<?php else : ?>
				<a class="link-quiet hide-sm" href="<?php echo esc_url( uvasara_login_url() ); ?>"><?php esc_html_e( 'Masuk', 'uvasara' ); ?></a>
			<?php endif; ?>
			<a class="btn btn--gold btn--sm" href="<?php echo esc_url( uvasara_cta_url() ); ?>"><?php echo esc_html( uvasara_opt( 'cta_text' ) ); ?></a>
			<button class="nav-toggle" type="button" aria-expanded="false" aria-label="<?php esc_attr_e( 'Buka menu', 'uvasara' ); ?>" data-nav-toggle><?php echo uvasara_icon( 'menu' ); // phpcs:ignore ?></button>
		</div>
	</div>
</header>

<main id="isi" class="site-main">
