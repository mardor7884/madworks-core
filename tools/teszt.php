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
function __( $s ) { return $s; }
function is_wp_error( $e ) { return $e instanceof WP_Error; }
function get_post_type( $p ) { return $GLOBALS['post_types'][ $p ] ?? false; }
class WP_Error {
	public $e = array();
	public function __construct( $codes = array() ) { foreach ( (array) $codes as $c ) { $this->e[ $c ] = 'uzenet:' . $c; } }
	public function get_error_codes() { return array_keys( $this->e ); }
	public function remove( $c ) { unset( $this->e[ $c ] ); }
	public function add( $c, $m ) { $this->e[ $c ] = $m; }
	public function get_error_message( $c ) { return $this->e[ $c ] ?? ''; }
	public function get_error_messages( $c ) { return isset( $this->e[ $c ] ) ? array( $this->e[ $c ] ) : array(); }
}
function do_action( $h, ...$a ) { foreach ( $GLOBALS['filters'][ $h ] ?? array() as $cb ) { $cb( ...$a ); } }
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

echo "Javítások (1.0.1)\n";
if ( ! defined( 'MWC_SECURITY' ) ) {
	ok( 'betöltött modulok feljegyezve', array( 'security', 'performance', 'disable_comments', 'analytics' ) === array_keys( $GLOBALS['mwc_loaded'] ) && ! in_array( false, $GLOBALS['mwc_loaded'], true ) );
	$s = mwc_status();
	ok( 'eltérő beállítás: az állapot a betöltöttet mutatja és jelzi', true === $s['modules']['performance']['enabled'] && true === $s['modules']['performance']['differs'] );
	ok( 'ahol nincs eltérés, nincs jelzés', false === $s['modules']['analytics']['differs'] );

	// 1. réteg: a megjelenítendő hibalista, hibánként.
	$e = apply_filters( 'wp_login_errors', new WP_Error( array( 'incorrect_password' ) ) );
	ok( 'belépés: rossz jelszó általánosítva (hibalista)', array( 'mwc_login_failed' ) === $e->get_error_codes() && 'Hibás bejelentkezési adatok.' === $e->get_error_message( 'mwc_login_failed' ) );
	$e = apply_filters( 'wp_login_errors', new WP_Error( array( 'invalid_username' ) ) );
	$f = apply_filters( 'wp_login_errors', new WP_Error( array( 'incorrect_password' ) ) );
	ok( 'belépés: rossz név és rossz jelszó kimenete azonos', $e->e === $f->e );
	$e = apply_filters( 'wp_login_errors', new WP_Error( array( 'incorrect_password', 'wfls_locked' ) ) );
	ok( 'belépés: vegyes hibánál az árulkodó kikerül, a másik megmarad', array( 'wfls_locked', 'mwc_login_failed' ) === $e->get_error_codes() && 'uzenet:wfls_locked' === $e->get_error_message( 'wfls_locked' ) );
	$e = apply_filters( 'wp_login_errors', new WP_Error( array( 'wfls_twofactor_invalid' ) ) );
	ok( 'belépés: más bővítmény hibája érintetlen', array( 'wfls_twofactor_invalid' ) === $e->get_error_codes() );
	$e = apply_filters( 'wp_login_errors', new WP_Error() );
	ok( 'belépés: üres hibalista üres marad', array() === $e->get_error_codes() );
	ok( 'belépés: nem hibalista változatlan', 'x' === apply_filters( 'wp_login_errors', 'x' ) );
	$e = apply_filters( 'lostpassword_errors', new WP_Error( array( 'invalidcombo' ) ) );
	ok( 'elfelejtett jelszó: a nincs-ilyen-fiók hiba általánosítva, és hiba marad', array( 'mwc_login_failed' ) === $e->get_error_codes() );
	ok( 'a belépő-űrlap az általános hibára is rázkódik', in_array( 'mwc_login_failed', apply_filters( 'shake_error_codes', array( 'a' ) ), true ) );

	// 3. réteg: a kész szöveg szűrője.
	$GLOBALS['errors'] = apply_filters( 'wp_login_errors', new WP_Error( array( 'incorrect_password', 'wfls_locked' ) ) );
	ok( 'wp-login: az 1. réteg után a szöveg-szűrő nem nyúl a szöveghez', 'Zárolva. Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'Zárolva. Hibás bejelentkezési adatok.' ) );
	$GLOBALS['errors'] = null;
	ok( 'más űrlap: ismeretlen forrásnál a szöveg változatlan', 'X' === mwc_security_login_errors( 'X' ) );
	// A pótlék-hibaobjektum üzenete: 'uzenet:<kód>'. A Woo Fiókom oldala pontosan a hiba üzenetét adja át.
	do_action( 'wp_login_failed', 'valaki', new WP_Error( array( 'incorrect_password' ) ) );
	ok( 'más űrlap (pl. Woo Fiókom): rossz jelszó általánosítva', 'Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'uzenet:incorrect_password' ) );
	ok( 'a megjegyzett hiba felhasználás után törlődik', null === mwc_security_last_login_error() );
	do_action( 'wp_login_failed', 'valaki', new WP_Error( array( 'invalid_username' ) ) );
	ok( 'más űrlap: rossz név általánosítva', 'Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'uzenet:invalid_username' ) );
	do_action( 'wp_login_failed', 'valaki', new WP_Error( array( 'wfls_twofactor_invalid' ) ) );
	ok( 'más űrlap: más bővítmény üzenete megmarad', 'uzenet:wfls_twofactor_invalid' === mwc_security_login_errors( 'uzenet:wfls_twofactor_invalid' ) );
	do_action( 'wp_login_failed', 'valaki' );
	ok( 'hiba nélküli jelzés törli a megjegyzett hibát', null === mwc_security_last_login_error() );

	// A Codex második körének két esete.
	do_action( 'wp_login_failed', 'valaki', new WP_Error( array( 'incorrect_password' ) ) );
	ok( 'jelszóhiba után egy MÁSIK űrlap eltérő üzenete megmarad', 'Add meg a kódot.' === mwc_security_login_errors( 'Add meg a kódot.' ) );
	ok( 'utána a jelszóhiba szövege még általánosítható', 'Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'uzenet:incorrect_password' ) );
	ok( 'ugyanaz a szöveg másodszor már nem cserélődik (a hiba elhasználódott)', 'uzenet:incorrect_password' === mwc_security_login_errors( 'uzenet:incorrect_password' ) );
	do_action( 'wp_login_failed', 'valaki', new WP_Error( array( 'incorrect_password' ) ) );
	$GLOBALS['errors'] = new WP_Error();
	ok( 'Woo Fiókom üres globális hibalista mellett: a jelszóhiba általánosítva', 'Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'uzenet:incorrect_password' ) );
	do_action( 'wp_login_failed', 'valaki', new WP_Error( array( 'incorrect_password' ) ) );
	$GLOBALS['errors'] = new WP_Error( array( 'idegen_hiba' ) );
	ok( 'Woo Fiókom idegen globális hibalista mellett: a jelszóhiba általánosítva', 'Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'uzenet:incorrect_password' ) );
	ok( 'idegen globális hibalista: az idegen üzenet megmarad', 'uzenet:idegen_hiba' === mwc_security_login_errors( 'uzenet:idegen_hiba' ) );
	$GLOBALS['errors'] = new WP_Error( array( 'incorrect_password' ) );
	ok( 'egyedi belépőoldal (az 1. réteg nem futott): a globális jelszóhiba általánosítva', 'Hibás bejelentkezési adatok.' === mwc_security_login_errors( 'Bármilyen szöveg.' ) );
	$GLOBALS['errors'] = new WP_Error();
	ok( 'üres globális hibalista, megjegyzett hiba nélkül: a szöveg változatlan', 'X' === mwc_security_login_errors( 'X' ) );
	$GLOBALS['errors'] = null;

	$GLOBALS['post_types'] = array( 1 => 'post', 2 => 'product' );
	ok( 'kommentek: alapból semmi nem marad', array() === mwc_comments_keep_post_types() && false === mwc_comments_is_kept( 2 ) );
	ok( 'kommentek: alapból a termék is zárva', false === apply_filters( 'comments_open', true, 2 ) && array() === apply_filters( 'comments_array', array( 'a' ), 2 ) );
	add_filter( 'mwc_comments_keep_post_types', function () { return array( 'product' ); } );
	ok( 'kommentek: szűrővel a termék megmarad', true === apply_filters( 'comments_open', true, 2 ) && array( 'a' ) === apply_filters( 'comments_array', array( 'a' ), 2 ) );
	ok( 'kommentek: a bejegyzés ettől még zárva', false === apply_filters( 'comments_open', true, 1 ) && array() === apply_filters( 'comments_array', array( 'a' ), 1 ) );
	ok( 'kommentek: hibás szűrő-érték nem tör', ( function () { add_filter( 'mwc_comments_keep_post_types', function () { return 'product'; } ); return array() === mwc_comments_keep_post_types(); } )() );
	ok( 'kommentek: objektum és üres elem a listában nem tör', ( function () { add_filter( 'mwc_comments_keep_post_types', function () { return array( new stdClass(), '', 'product', 5 ); } ); return array( 'product' ) === mwc_comments_keep_post_types(); } )() );
}

echo "Frissítés-válasz\n";
ok( 'más bővítményre nem felelünk', 'x' === mwc_update_check( 'x', array(), 'masik/masik.php' ) );

echo $hiba ? "\n$hiba HIBA\n" : "\nMinden próba rendben.\n";
exit( $hiba ? 1 : 0 );
