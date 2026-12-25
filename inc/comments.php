<?php
/**
 * MadWorks Core – kommentek teljes kikapcsolása (brochure-oldal default).
 * Blog + kommentelés igénye esetén: define( 'MWC_DISABLE_COMMENTS', false );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Post type support levétele.
add_action( 'admin_init', function () {
	foreach ( get_post_types() as $post_type ) {
		if ( post_type_supports( $post_type, 'comments' ) ) {
			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}
} );

// Frontend: minden zárva, meglévő kommentek rejtve.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 10 );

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
