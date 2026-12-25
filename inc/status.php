<?php
/**
 * MadWorks Core — állapot-jelentés.
 *
 * Megmondja, melyik verzió fut, mely modulok élnek, és honnan jön az állapotuk
 * (konstans, távoli kapcsoló, alapérték, szűrő). Két helyen olvasható:
 *   - Eszközök → Honlap egészség → Info → „MadWorks Core";
 *   - `wp mwc status` (lásd inc/cli.php).
 * Ebből készül a flotta-tábla.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A teljes állapot egy tömbben.
 *
 * Az alap moduljainál az `enabled` azt mutatja, ami a betöltéskor TÉNYLEG
 * történt. Ha a most számolt állapot ettől eltér, a `differs` igaz. Ennek több
 * oka lehet: egy később érkező szűrő (pl. témából; az nem hat), a távoli
 * kapcsoló átállítása ugyanazon a kérésen belül (a következő kéréstől hat),
 * vagy multisite-on váltás egy másik aloldalra.
 *
 * @return array{version:string,modules:array<string,array{enabled:bool,source:string,differs:bool}>}
 */
function mwc_status() {
	$loaded  = isset( $GLOBALS['mwc_loaded'] ) && is_array( $GLOBALS['mwc_loaded'] ) ? $GLOBALS['mwc_loaded'] : array();
	$modules = array();
	foreach ( array_keys( mwc_modules() ) as $module ) {
		list( $enabled, $source ) = mwc_module_state( $module );
		$late                     = false;
		if ( array_key_exists( $module, $loaded ) && (bool) $loaded[ $module ] !== $enabled ) {
			$enabled = (bool) $loaded[ $module ];
			$late    = true;
		}
		$modules[ $module ] = array(
			'enabled'     => $enabled,
			'source'      => $source,
			'differs'     => $late,
		);
	}

	return array(
		'version' => MWC_VERSION,
		'modules' => $modules,
	);
}

/**
 * A távoli kapcsoló írása. Csak ismert modult fogad el.
 *
 * @param string    $module A modul neve.
 * @param bool|null $value  true/false, vagy null = vissza az alapértékre.
 * @return bool Sikerült-e.
 */
function mwc_set_module( $module, $value ) {
	if ( ! array_key_exists( $module, mwc_modules() ) ) {
		return false;
	}

	$remote = get_option( 'mwc_modules', array() );
	if ( ! is_array( $remote ) ) {
		$remote = array();
	}

	if ( null === $value ) {
		unset( $remote[ $module ] );
	} else {
		$remote[ $module ] = (bool) $value;
	}

	if ( ! $remote ) {
		delete_option( 'mwc_modules' );
		return true;
	}

	update_option( 'mwc_modules', $remote, true );
	return true;
}

/**
 * Honlap egészség → Info: saját szakasz.
 *
 * @param array $info A meglévő szakaszok.
 * @return array
 */
function mwc_status_site_health( $info ) {
	$status = mwc_status();
	$forras = array(
		'konstans' => 'wp-config konstans',
		'tavoli'   => 'távoli kapcsoló',
		'alap'     => 'alapérték',
		'szuro'    => 'szűrő',
	);

	$fields = array(
		'version' => array(
			'label' => 'Verzió',
			'value' => $status['version'],
		),
	);
	foreach ( $status['modules'] as $module => $state ) {
		$fields[ 'module_' . $module ] = array(
			'label' => 'Modul: ' . $module,
			'value' => ( $state['enabled'] ? 'be' : 'ki' ) . ' (' . ( $state['differs'] ? 'a betöltéskori állapot; a mostani beállítás eltér' : $forras[ $state['source'] ] ) . ')',
		);
	}

	$info['madworks-core'] = array(
		'label'  => 'MadWorks Core',
		'fields' => $fields,
	);

	return $info;
}
add_filter( 'debug_information', 'mwc_status_site_health' );
