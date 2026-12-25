<?php
/**
 * MadWorks Core – kommentek teljes kikapcsolása (brochure-oldal default).
 * Blog + kommentelés igénye esetén: define( 'MWC_DISABLE_COMMENTS', false );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Azok a tartalomtípusok, amelyeken a kommentek (értékelések) megmaradnak.
 *
 * Alapból üres: minden zárva. Webshopnál, ahol kell a termékértékelés:
 *   add_filter( 'mwc_comments_keep_post_types', function () { return array( 'product' ); } );
 * A szűrő az oldal saját bővítményéből VAGY a témából is adható.
 *
 * @return string[]
 */
function mwc_comments_keep_post_types() {
	$keep = apply_filters( 'mwc_comments_keep_post_types', array() );

	if ( ! is_array( $keep ) ) {
		return array();
	}

	// Csak nem üres szöveg maradhat; egy hibás szűrő (pl. objektummal) ne állítsa meg az oldalt.
	return array_values(
		array_filter(
			$keep,
			function ( $type ) {
				return is_string( $type ) && '' !== $type;
			}
		)
	);
}

/**
 * Megtartandó típusú-e a bejegyzés?
 *
 * @param int|WP_Post|null $post A bejegyzés vagy az azonosítója.
 * @return bool
 */
function mwc_comments_is_kept( $post ) {
	$keep = mwc_comments_keep_post_types();
	if ( ! $keep ) {
		return false;
	}
	$type = get_post_type( $post );

	return $type && in_array( $type, $keep, true );
}

// Post type support levétele.
add_action( 'admin_init', function () {
	$keep = mwc_comments_keep_post_types();
	foreach ( get_post_types() as $post_type ) {
		if ( in_array( $post_type, $keep, true ) ) {
			continue;
		}
		if ( post_type_supports( $post_type, 'comments' ) ) {
			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}
} );

// Frontend: minden zárva, meglévő kommentek rejtve.
add_filter( 'comments_open', function ( $open, $post_id ) {
	return mwc_comments_is_kept( $post_id ) ? $open : false;
}, 20, 2 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', function ( $comments, $post_id ) {
	return mwc_comments_is_kept( $post_id ) ? $comments : array();
}, 10, 2 );

// Admin: komment-menü + dashboard-widget + admin bar ikon el.
add_action( 'admin_menu', function () {
	remove_menu_page( 'edit-comments.php' );
} );
add_action( 'wp_dashboard_setup', function () {
	remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
} );
add_action( 'admin_bar_menu', function ( $wp_admin_bar ) {
	$wp_admin_bar->remove_node( 'comments' );
}, 999 );

// A komment-list oldal közvetlen megnyitása → vissza a vezérlőpultra.
add_action( 'admin_init', function () {
	global $pagenow;
	if ( 'edit-comments.php' === $pagenow ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
} );
