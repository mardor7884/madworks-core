<?php
/**
 * MadWorks Core – teljesítmény-réteg.
 *
 * Csak mérhetően felesleges terhet vesz le; agresszív trükkök (heartbeat
 * teljes kilövése, jQuery-dereg) szándékosan nincsenek — azok oldal-függők.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Emoji-detektor script + stílus ki (a natív emoji így is megjelenik).
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'tiny_mce_plugins', function ( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
	} );
} );

// Heartbeat: a FRONTON nem kell (adminban igen: autosave + poszt-zárolás).
add_action( 'wp_enqueue_scripts', function () {
	wp_deregister_script( 'heartbeat' );
}, 1 );

// wp_head takarítás.
add_action( 'init', function () {
	remove_action( 'wp_head', 'rsd_link' );                               // EditURI
	remove_action( 'wp_head', 'wlwmanifest_link' );                       // Windows Live Writer
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );                   // shortlink
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );    // prev/next
} );

// Felesleges globális SVG-filter kimenet.
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );

// Feedek: alapból ki (brochure-oldal). Ha kell (blog + hírlevél-aggregátor):
// add_filter( 'mwc_disable_feeds', '__return_false' );
add_action( 'init', function () {
	if ( ! apply_filters( 'mwc_disable_feeds', true ) ) {
		return;
	}
	$redirect = function () {
		wp_safe_redirect( home_url(), 301 );
		exit;
	};
	foreach ( array( 'do_feed', 'do_feed_rdf', 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rss2_comments', 'do_feed_atom_comments' ) as $hook ) {
		add_action( $hook, $redirect, 1 );
	}
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'feed_links', 2 );
} );
