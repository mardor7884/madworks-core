<?php
/**
 * MadWorks Core — a modul-kapcsoló réteg.
 *
 * Külön fájlban él, hogy a főfájl a függvények bejelentése ELŐTT ki tudjon
 * lépni, ha a bővítmény egy másik példánya már betöltött (a főfájlban
 * bejelentett függvényt a PHP a korai `return` ellenére is bejelentené).
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
