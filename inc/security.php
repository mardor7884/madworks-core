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
 * Login-hiba általánosítása: ne árulja el, hogy a név vagy a jelszó hibás-e.
 *
 * Három réteg, mert a hiba több úton juthat a képernyőre:
 *   1. `wp_login_errors` és `lostpassword_errors`: a wp-login.php a MEGJELENÍTENDŐ
 *      hibalistát adja át. Itt hibánként dolgozunk: a négy árulkodó hibát
 *      kivesszük, a helyükre egy általános kerül. Minden más hiba (pl. a
 *      Wordfence kétlépcsős kódja vagy zárolása) érintetlen marad, vegyes
 *      esetben is.
 *   2. `wp_login_failed`: megjegyezzük a legutóbbi sikertelen belépés hibáját.
 *   3. `login_errors`: a kész szöveget kapó szűrő. A wp-login.php-n az 1. réteg
 *      után már nincs teendője. Más belépő-űrlapok (pl. a WooCommerce Fiókom
 *      oldala) viszont csak ezt hívják: ott a 2. rétegben megjegyzett hiba
 *      alapján döntünk.
 *
 * @package MadWorks_Core
 */

/**
 * Azok a WordPress-hibakódok, amelyek elárulják, hogy a név vagy a jelszó hibás.
 *
 * @return string[]
 */
function mwc_security_generic_error_codes() {
	return array( 'invalid_username', 'incorrect_password', 'invalid_email', 'invalidcombo' );
}

/**
 * 1. réteg: a megjelenítendő hibalista általánosítása, hibánként.
 *
 * @param mixed $errors A hibalista (WP_Error), vagy bármi más.
 * @return mixed
 */
function mwc_security_generalize_errors( $errors ) {
	if ( ! is_wp_error( $errors ) ) {
		return $errors;
	}

	$found = false;
	foreach ( array_intersect( $errors->get_error_codes(), mwc_security_generic_error_codes() ) as $code ) {
		$errors->remove( $code );
		$found = true;
	}
	if ( $found ) {
		$errors->add( 'mwc_login_failed', __( 'Hibás bejelentkezési adatok.', 'madworks-core' ) );
	}

	return $errors;
}
add_filter( 'wp_login_errors', 'mwc_security_generalize_errors', 20 );
add_filter( 'lostpassword_errors', 'mwc_security_generalize_errors', 20 );

// Az általános hibára is rázkódjon a belépő-űrlap, ahogy a WordPress saját hibáira.
add_filter( 'shake_error_codes', function ( $codes ) {
	$codes   = (array) $codes;
	$codes[] = 'mwc_login_failed';

	return $codes;
} );

/**
 * 2. réteg: a legutóbbi sikertelen belépés hibája (ugyanazon a kérésen belül).
 *
 * @param mixed $set Ha WP_Error, megjegyezzük.
 * @return mixed A megjegyzett hiba, vagy null.
 */
function mwc_security_last_login_error( $set = null ) {
	static $last = null;
	if ( is_wp_error( $set ) ) {
		$last = $set;
	}

	return $last;
}
add_action( 'wp_login_failed', function ( $username, $error = null ) {
	mwc_security_last_login_error( $error );
}, 10, 2 );

/**
 * 3. réteg: a kész hibaszöveg szűrője.
 *
 * Csak akkor cserél, ha a hiba forrása ismert, és MINDEN hibája a négy árulkodó
 * kód közül való. Ha a forrás ismeretlen vagy vegyes, a szöveg változatlan:
 * inkább maradjon meg egy más bővítménytől jövő teendő, mint hogy elnyeljük.
 *
 * @param string $message A megjelenő hibaüzenet.
 * @return string
 */
function mwc_security_login_errors( $message ) {
	global $errors;

	// A wp-login.php-n a globális $errors a megjelenített lista (az 1. réteg után);
	// máshol a legutóbbi sikertelen belépés hibájából dolgozunk.
	$source = is_wp_error( $errors ) ? $errors : mwc_security_last_login_error();
	if ( ! is_wp_error( $source ) ) {
		return $message;
	}

	$codes = $source->get_error_codes();
	if ( ! $codes || array_diff( $codes, mwc_security_generic_error_codes() ) ) {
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
