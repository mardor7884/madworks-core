<?php
/**
 * Plugin Name:       MadWorks Core
 * Plugin URI:        https://github.com/mardor7884/madworks-core
 * Description:       MadWorks üzemeltetési alapréteg: biztonsági és teljesítmény-finomítások, komment-kezelés, mérőkód-réteg (GA4, Meta pixel, GTM). Téma-független, és a GitHub-kiadásokból frissül.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            MadWorks
 * Author URI:        https://madworks.hu
 * License:           GPL-2.0-or-later
 * Text Domain:       madworks-core
 * Update URI:        https://github.com/mardor7884/madworks-core
 *
 * ELV: ebben a bővítményben csak az van, ami MINDEN oldalon ugyanúgy kell.
 * Ami csak néhány oldalra való (foglalás, számlázás, fogászati foglaló), az
 * külön bővítményben él; ami egyetlen ügyfél logikája, az az oldal saját
 * bővítményében.
 *
 * MODUL-KAPCSOLÓK — három szint, ebben az erősorrendben:
 *
 *   1. wp-config.php konstans (végső szó):
 *        define( 'MWC_SECURITY', false );
 *        define( 'MWC_PERFORMANCE', false );
 *        define( 'MWC_DISABLE_COMMENTS', false );   // a kommentek maradjanak
 *        define( 'MWC_ANALYTICS', false );
 *   2. távolról állítható kapcsoló az adatbázisban (`mwc_modules` option):
 *        wp mwc disable security
 *        wp mwc enable security
 *        wp mwc reset security        // vissza az alapértékre
 *   3. alapérték a kódban (lásd mwc_modules()).
 *
 * Az eredményt a `mwc_enable_<modul>` szűrő még felülírhatja (kód-szintű
 * kivétel egy oldal saját bővítményéből).
 *
 * MÉRŐKÓD — az azonosítók oldalanként mások, ezért a wp-config.php-ba valók:
 *   define( 'MWC_GA4_ID',          'G-XXXXXXXXXX' );
 *   define( 'MWC_FB_PIXEL_ID',     '1234567890' );
 *   define( 'MWC_GTM_ID',          'GTM-XXXXXXX' );
 *   define( 'MWC_ANALYTICS_HOSTS', 'pelda.hu,www.pelda.hu' );  // csak itt mér!
 * A GTM és a GA4 kizárja egymást: ha mindkettő be van állítva, a GTM nyer.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MWC_VERSION', '1.0.0' );
define( 'MWC_FILE', __FILE__ );
define( 'MWC_DIR', plugin_dir_path( __FILE__ ) );

/**
 * A modulok és az alapértékük. Új modul ide kerül; új BIZTONSÁGI funkció az
 * első kiadásban `false` alapértékkel érkezik, a kanári-csoporton távolról
 * kapcsoljuk be, és csak a következő kiadás hozza alapból bekapcsolva.
 *
 * A kísérő bővítmények a `mwc_modules` szűrővel jelentik be a saját (opt-in)
 * moduljaikat, így azok is megjelennek az állapot-jelentésben, és távolról
 * kapcsolhatók.
 *
 * @return array<string,bool> modul => alapból bekapcsolt-e
 */
function mwc_modules() {
	$core = array(
		'security'         => true,
		'performance'      => true,
		'disable_comments' => true,
		'analytics'        => true,
	);

	$extra = apply_filters( 'mwc_modules', array() );

	// A kísérők nem írhatják felül az alap moduljait.
	return $core + ( is_array( $extra ) ? array_map( 'boolval', $extra ) : array() );
}

/**
 * Egy modul állapota és az, hogy honnan jön.
 *
 * @param string    $module     A modul neve.
 * @param bool|null $default_on Alapérték; null esetén a mwc_modules() szerinti.
 * @return array{0:bool,1:string} [ bekapcsolt-e, forrás: konstans|tavoli|alap|szuro ]
 */
function mwc_module_state( $module, $default_on = null ) {
	if ( null === $default_on ) {
		$known      = mwc_modules();
		$default_on = isset( $known[ $module ] ) ? $known[ $module ] : true;
	}

	$constant = 'MWC_' . strtoupper( $module );
	if ( defined( $constant ) ) {
		$value  = (bool) constant( $constant );
		$source = 'konstans';
	} else {
		$remote = get_option( 'mwc_modules', array() );
		if ( is_array( $remote ) && array_key_exists( $module, $remote ) ) {
			$value  = (bool) $remote[ $module ];
			$source = 'tavoli';
		} else {
			$value  = (bool) $default_on;
			$source = 'alap';
		}
	}

	$filtered = (bool) apply_filters( 'mwc_enable_' . $module, $value );
	if ( $filtered !== $value ) {
		$source = 'szuro';
	}

	return array( $filtered, $source );
}

/**
 * Be van-e kapcsolva a modul. A kísérő bővítmények is ezt hívják.
 *
 * @param string $module     A modul neve.
 * @param bool   $default_on Alapból bekapcsolt-e (a kísérők opt-in moduljainál false).
 * @return bool
 */
function mwc_enabled( $module, $default_on = true ) {
	$known = mwc_modules();
	$state = mwc_module_state( $module, isset( $known[ $module ] ) ? $known[ $module ] : $default_on );

	return $state[0];
}

// Fájlszerkesztő tiltása a wp-adminban (élesben ideálisan a wp-config.php-ban).
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

if ( mwc_enabled( 'security' ) ) {
	require_once MWC_DIR . 'inc/security.php';
}
if ( mwc_enabled( 'performance' ) ) {
	require_once MWC_DIR . 'inc/performance.php';
}
if ( mwc_enabled( 'disable_comments' ) ) {
	require_once MWC_DIR . 'inc/comments.php';
}
if ( mwc_enabled( 'analytics' ) ) {
	require_once MWC_DIR . 'inc/analytics.php';
	// A GTM ugyanennek a rétegnek a része: közös host-őrt és szerkesztő-kizárást használ.
	require_once MWC_DIR . 'inc/gtm.php';
}

// Üzemeltetés: frissítés a GitHub-kiadásokból, állapot-jelentés, átállási jelzés.
require_once MWC_DIR . 'inc/updater.php';
require_once MWC_DIR . 'inc/status.php';
require_once MWC_DIR . 'inc/legacy-notice.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once MWC_DIR . 'inc/cli.php';
}
