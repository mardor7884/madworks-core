<?php
/**
 * Plugin Name:       MadWorks Core
 * Plugin URI:        https://github.com/mardor7884/madworks-core
 * Description:       MadWorks üzemeltetési alapréteg: biztonsági és teljesítmény-finomítások, komment-kezelés, mérőkód-réteg (GA4, Meta pixel, GTM). Téma-független, és a GitHub-kiadásokból frissül.
 * Version:           1.0.1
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
 * Az eredményt a `mwc_enable_<modul>` szűrő még felülírhatja. A modulok a
 * bővítmény betöltésekor dőlnek el, ezért a szűrő csak kötelezően betöltődő
 * (mu-plugin) fájlból vagy korábban betöltő bővítményből hat; témából nem.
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

// Két példány egyszerre (pl. a bővítmény két mappában is fent van): az elsőként
// betöltött nyer, a második csendben kilép. Enélkül végzetes hiba lenne.
if ( defined( 'MWC_VERSION' ) ) {
	return;
}

define( 'MWC_VERSION', '1.0.1' );
define( 'MWC_FILE', __FILE__ );
define( 'MWC_DIR', plugin_dir_path( __FILE__ ) );

require_once MWC_DIR . 'inc/modules.php';

// Fájlszerkesztő tiltása a wp-adminban (élesben ideálisan a wp-config.php-ban).
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// A modulok betöltése. Az eredményt feljegyezzük: az állapot-jelentés azt
// mutatja, ami TÉNYLEG betöltött, nem azt, amit egy később érkező szűrő mondana.
$GLOBALS['mwc_loaded'] = array();
foreach (
	array(
		'security'         => array( 'inc/security.php' ),
		'performance'      => array( 'inc/performance.php' ),
		'disable_comments' => array( 'inc/comments.php' ),
		// A GTM ugyanennek a rétegnek a része: közös host-őrt és szerkesztő-kizárást használ.
		'analytics'        => array( 'inc/analytics.php', 'inc/gtm.php' ),
	) as $mwc_module => $mwc_files
) {
	$GLOBALS['mwc_loaded'][ $mwc_module ] = mwc_enabled( $mwc_module );
	if ( $GLOBALS['mwc_loaded'][ $mwc_module ] ) {
		foreach ( $mwc_files as $mwc_file ) {
			require_once MWC_DIR . $mwc_file;
		}
	}
}
unset( $mwc_module, $mwc_files, $mwc_file );

// Üzemeltetés: frissítés a GitHub-kiadásokból, állapot-jelentés, átállási jelzés.
require_once MWC_DIR . 'inc/updater.php';
require_once MWC_DIR . 'inc/status.php';
require_once MWC_DIR . 'inc/legacy-notice.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once MWC_DIR . 'inc/cli.php';
}
