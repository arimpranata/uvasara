<?php
/**
 * Integrasi: portal Undangan Digital Bali (menu, rute, tombol), Uvasara Kamera Tamu
 * (lihat plan.php: uvc_plan_context), dan tema Uvasara (menu & tautan).
 *
 * @package uvasara-biaya
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Portal /akun/ (Undangan Digital Bali 2.2+)
 * ---------------------------------------------------------------------- */

add_filter( 'udb_portal_nav', function ( $nav ) {
	$out = array();
	foreach ( $nav as $route => $label ) {
		$out[ $route ] = $label;
		if ( 'baru' === $route ) {
			$out['biaya'] = __( 'RAB Pernikahan', 'uvasara-biaya' );
		}
	}
	if ( ! isset( $out['biaya'] ) ) {
		$out['biaya'] = __( 'RAB Pernikahan', 'uvasara-biaya' );
	}
	return $out;
}, 5 );

add_action( 'udb_portal_route_biaya', function ( $arg ) {
	$plan = absint( $arg );
	if ( $plan && ! uvc_can_edit_plan( $plan ) ) {
		$plan = 0;
	}
	UDB_Portal::render_page( 'biaya', __( 'RAB Pernikahan', 'uvasara-biaya' ), array(
		'template' => UVC_DIR . 'templates/portal.php',
		'rencana'  => $plan,
	) );
} );

/** Rencana yang terkait dengan sebuah undangan milik pengguna ini. */
function uvc_plan_for_invitation( $invitation_id ) {
	foreach ( uvc_user_plans( get_current_user_id() ) as $p ) {
		$d = uvc_get_plan( $p->ID );
		if ( $d && (int) $d['undangan'] === (int) $invitation_id ) {
			return (int) $p->ID;
		}
	}
	return 0;
}

function uvc_invitation_button( $invitation_id ) {
	if ( ! current_user_can( 'edit_post', $invitation_id ) ) {
		return;
	}
	$plan = uvc_plan_for_invitation( $invitation_id );
	$url  = $plan ? uvc_app_url( $plan ) : add_query_arg( 'undangan', (int) $invitation_id, uvc_app_url() );
	printf(
		'<a class="pt-btn pt-btn--sm pt-btn--ghost" href="%s">%s</a>',
		esc_url( $url ),
		esc_html( $plan ? __( 'RAB Pernikahan', 'uvasara-biaya' ) : __( '+ RAB Pernikahan', 'uvasara-biaya' ) )
	);
}

add_action( 'udb_portal_card_actions', 'uvc_invitation_button', 20 );
add_action( 'udb_editor_share_actions', function ( $post ) {
	uvc_invitation_button( $post->ID );
}, 20 );
