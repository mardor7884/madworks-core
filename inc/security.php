<?php
/**
 * MadWorks Core – biztonsági réteg.
 *
 * Elv: ami PHP-ból biztonságosan adható, az itt van; ami a szerver-réteg dolga
 * (HSTS, rate-limit, WAF), az szándékosan NINCS itt.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// XML-RPC letiltva (Jetpack/távoli posztolás igénye esetén: a modul kikapcsolása
// helyett célzottan add vissza a szűrőt az oldal saját bővítményében).
add_filter( 'xmlrpc_enabled', '__return_false' );

// REST: fejléc-linkek eltávolítása.
remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );

// /wp/v2/users végpontok tiltása kijelentkezett látogatónak (user-enumeration).
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	foreach ( array( '/wp/v2/users', '/wp/v2/users/(?P<id>[\d]+)' ) as $route ) {
		if ( isset( $endpoints[ $route ] ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
} );

// Verzióinformáció elrejtése.
add_filter( 'the_generator', '__return_empty_string' );
remove_action( 'wp_head', 'wp_generator' );

/*
 * User enumeration: a szerző-archívum és a ?author=N átirányítása a főoldalra.
 *
 * MIÉRT template_redirect ÉS MIÉRT 1-ES PRIORITÁS:
 * - A template_redirect csak valódi frontend oldalbetöltésnél fut. A korábbi
 *   változat az `init`-en nézte az ?author paramétert, így a REST-kéréseket is
 *   elkapta (pl. a szerkesztő /wp/v2/posts?author=1 lekérdezését) — ez hiba volt.
 * - A WordPress saját canonical-átirányítása 10-es prioritáson a ?author=N
 *   kérést /author/<felhasználónév>/ címre vinné, vagyis a Location fejlécben
 *   kiadná a felhasználónevet. Ezt meg kell előzni.
 */
add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

/**
 * Login-hiba általánosítása (ne árulja el, user vagy jelszó hibás-e).
 *
 * Csak a WordPress saját, név- vagy jelszóhibát eláruló üzeneteit cseréli.
 * Minden más üzenet (pl. a Wordfence kétlépcsős kódja vagy zárolása, a
 * jelszó-visszaállítás visszajelzései) változatlan marad, különben a
 * felhasználó nem tudná meg, miért nem jut be.
 *
 * @param string $message A megjelenő hibaüzenet.
 * @return string
 */
function mwc_security_login_errors( $message ) {
	global $errors;

	if ( ! is_wp_error( $errors ) ) {
		return $message;
	}

	$codes   = $errors->get_error_codes();
	$generic = array( 'invalid_username', 'incorrect_password', 'invalid_email', 'invalidcombo' );

	// Csak akkor általánosítunk, ha MINDEN hiba a fenti körbe tartozik.
	if ( ! $codes || array_diff( $codes, $generic ) ) {
		return $message;
	}

	return __( 'Hibás bejelentkezési adatok.', 'madworks-core' );
}
add_filter( 'login_errors', 'mwc_security_login_errors' );

// Biztonsági fejlécek. CSP szándékosan nincs default — oldalanként
// a 'mwc_security_headers' szűrővel adható (előbb Report-Only módban).
add_action( 'send_headers', function () {
	if ( headers_sent() ) {
		return;
	}

	$headers = apply_filters( 'mwc_security_headers', array(
		'X-Content-Type-Options'            => 'nosniff',
		'X-Frame-Options'                   => 'SAMEORIGIN',
		'Referrer-Policy'                   => 'strict-origin-when-cross-origin',
		'Permissions-Policy'                => 'geolocation=(), microphone=(), camera=()',
		'X-Permitted-Cross-Domain-Policies' => 'none',
	) );
	foreach ( (array) $headers as $name => $value ) {
		header( $name . ': ' . $value );
	}
	header_remove( 'X-Powered-By' );
} );

// Yoast SEO: a szerzői oldaltérkép (author-sitemap.xml) a szerzői URL-eken át
// felhasználóneveket adna ki, miközben a szerzői archívumot fent átirányítjuk.
// Üres listával a térkép az indexből is kikerül. Yoast nélkül a szűrő nem fut.
add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array', 99 );

// Admin bar elrejtése a fronton (ügyfél-oldali "mi ez a csík" kérdések ellen).
add_filter( 'show_admin_bar', '__return_false' );
