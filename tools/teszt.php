<?php
/**
 * Hálózat és WordPress nélküli logikai próba: a kapcsoló-réteg és a kiadás-
 * értelmező. A WordPress függvényeit minimális pótlékok helyettesítik.
 *
 * Futtatás:  php tools/teszt.php            (alap)
 *            php tools/teszt.php konstans   (MWC_SECURITY konstanssal)
 *
 * @package MadWorks_Core
 */

// phpcs:disable
define( 'ABSPATH', __DIR__ );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['opt']     = array();
$GLOBALS['filters'] = array();
$GLOBALS['loaded']  = array();

function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_basename( $f ) { return 'madworks-core/madworks-core.php'; }
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function update_option( $k, $v ) { $GLOBALS['opt'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['opt'][ $k ] ); return true; }
function add_filter( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['filters'][ $h ][] = $cb; }
function add_action( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['filters'][ $h ][] = $cb; }
function remove_action() {}
function remove_filter() {}
function apply_filters( $h, $v, ...$a ) {
	foreach ( $GLOBALS['filters'][ $h ] ?? array() as $cb ) {
		$v = $cb( $v, ...$a );
	}
	return $v;
}
function get_site_transient() { return false; }
function set_site_transient() {}
function delete_site_transient() {}

if ( 'konstans' === ( $argv[1] ?? '' ) ) {
	define( 'MWC_SECURITY', false );
}

require dirname( __DIR__ ) . '/madworks-core.php';

$hiba = 0;
function ok( $nev, $felt ) {
	global $hiba;
	echo ( $felt ? '  ok   ' : '  HIBA ' ) . $nev . "\n";
	if ( ! $felt ) {
		$hiba++;
	}
}

echo "Kapcsoló-réteg\n";
if ( defined( 'MWC_SECURITY' ) ) {
	ok( 'konstans kikapcsol', array( false, 'konstans' ) === mwc_module_state( 'security' ) );
	mwc_set_module( 'security', true );
	ok( 'a konstans erősebb a távoli kapcsolónál', array( false, 'konstans' ) === mwc_module_state( 'security' ) );
} else {
	ok( 'alapérték: be', array( true, 'alap' ) === mwc_module_state( 'security' ) );
	ok( 'távoli kikapcsolás', mwc_set_module( 'security', false ) && array( false, 'tavoli' ) === mwc_module_state( 'security' ) );
	ok( 'távoli visszakapcsolás', mwc_set_module( 'security', true ) && array( true, 'tavoli' ) === mwc_module_state( 'security' ) );
	ok( 'reset: vissza az alapra, az option törlődik', mwc_set_module( 'security', null ) && array( true, 'alap' ) === mwc_module_state( 'security' ) && ! isset( $GLOBALS['opt']['mwc_modules'] ) );
	ok( 'ismeretlen modul elutasítva', false === mwc_set_module( 'nincs_ilyen', true ) );
	ok( 'opt-in modul alapból ki', false === mwc_enabled( 'wpbs_tax_fee', false ) );
	add_filter( 'mwc_modules', function ( $m ) { $m['wpbs_tax_fee'] = false; $m['security'] = false; return $m; } );
	ok( 'kísérő bejelenti a modulját', array_key_exists( 'wpbs_tax_fee', mwc_modules() ) );
	ok( 'kísérő nem írhatja felül az alap modulját', true === mwc_modules()['security'] );
	ok( 'bejelentett modul távolról kapcsolható', mwc_set_module( 'wpbs_tax_fee', true ) && true === mwc_enabled( 'wpbs_tax_fee', false ) );
	add_filter( 'mwc_enable_performance', function () { return false; } );
	ok( 'szűrő felülír, forrás: szuro', array( false, 'szuro' ) === mwc_module_state( 'performance' ) );
	$s = mwc_status();
	ok( 'állapot-jelentés: verzió és modulok', MWC_VERSION === $s['version'] && isset( $s['modules']['analytics']['enabled'] ) );
}

echo "Kiadás-értelmező\n";
$jo = array(
	'tag_name' => 'v1.2.3',
	'body'     => 'Leírás',
	'assets'   => array(
		array( 'name' => 'forras.zip', 'browser_download_url' => 'https://github.com/mardor7884/madworks-core/releases/download/v1.2.3/forras.zip' ),
		array( 'name' => 'madworks-core.zip', 'browser_download_url' => 'https://github.com/mardor7884/madworks-core/releases/download/v1.2.3/madworks-core.zip' ),
	),
);
$r = mwc_update_parse_release( $jo );
ok( 'jó kiadás: verzió a v nélkül', '1.2.3' === ( $r['version'] ?? '' ) );
ok( 'jó kiadás: a saját ZIP a csomag', 'https://github.com/mardor7884/madworks-core/releases/download/v1.2.3/madworks-core.zip' === ( $r['package'] ?? '' ) );
ok( 'piszkozat elutasítva', array() === mwc_update_parse_release( array( 'draft' => true ) + $jo ) );
ok( 'előzetes kiadás elutasítva', array() === mwc_update_parse_release( array( 'prerelease' => true ) + $jo ) );
ok( 'hibás címke elutasítva', array() === mwc_update_parse_release( array( 'tag_name' => 'legujabb' ) + $jo ) );
$idegen                                     = $jo;
$idegen['assets'][1]['browser_download_url'] = 'https://tamado.example/madworks-core.zip';
ok( 'idegen címről jövő csomag elutasítva', array() === mwc_update_parse_release( $idegen ) );
$hasonlo                                     = $jo;
$hasonlo['assets'][1]['browser_download_url'] = 'https://github.com/mardor7884/madworks-core-hamis/releases/download/v1/madworks-core.zip';
ok( 'hasonló nevű repó csomagja elutasítva', array() === mwc_update_parse_release( $hasonlo ) );
ok( 'ZIP nélküli kiadás elutasítva', array() === mwc_update_parse_release( array( 'assets' => array() ) + $jo ) );
ok( 'nem tömb válasz elutasítva', array() === mwc_update_parse_release( null ) );

echo "Frissítés-válasz\n";
ok( 'más bővítményre nem felelünk', 'x' === mwc_update_check( 'x', array(), 'masik/masik.php' ) );

echo $hiba ? "\n$hiba HIBA\n" : "\nMinden próba rendben.\n";
exit( $hiba ? 1 : 0 );
