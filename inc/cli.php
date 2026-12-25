<?php
/**
 * MadWorks Core — WP-CLI parancsok a távoli kapcsolóhoz.
 *
 *   wp mwc status                 állapot (táblázat; --format=json a gépi olvasáshoz)
 *   wp mwc disable <modul>        modul kikapcsolása ezen az oldalon
 *   wp mwc enable <modul>         modul bekapcsolása
 *   wp mwc reset <modul>          vissza a kiadás alapértékére
 *
 * A wp-config konstans erősebb a távoli kapcsolónál: ha egy modulra konstans
 * van, a parancs figyelmeztet, mert a beírt érték nem fog érvényesülni.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'WP_CLI' ) ) {
	return;
}

/**
 * A MadWorks Core moduljainak állapota és kapcsolása.
 */
class MWC_CLI {

	/**
	 * Kiírja a verziót és a modulok állapotát.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table (alap) vagy json.
	 *
	 * @param array $args       Nem használt.
	 * @param array $assoc_args Kapcsolók.
	 */
	public function status( $args, $assoc_args ) {
		$status = mwc_status();

		if ( 'json' === ( $assoc_args['format'] ?? 'table' ) ) {
			WP_CLI::line( wp_json_encode( $status ) );
			return;
		}

		WP_CLI::line( 'MadWorks Core ' . $status['version'] );
		$rows = array();
		foreach ( $status['modules'] as $module => $state ) {
			$rows[] = array(
				'modul'  => $module,
				'allapot' => $state['enabled'] ? 'be' : 'ki',
				'forras' => $state['late_filter'] ? 'kesoi-szuro' : $state['source'],
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'modul', 'allapot', 'forras' ) );
	}

	/**
	 * Modul bekapcsolása távoli kapcsolóval.
	 *
	 * ## OPTIONS
	 *
	 * <modul>
	 * : A modul neve (lásd: wp mwc status).
	 *
	 * @param array $args A modul neve.
	 */
	public function enable( $args ) {
		$this->set( $args[0], true );
	}

	/**
	 * Modul kikapcsolása távoli kapcsolóval.
	 *
	 * ## OPTIONS
	 *
	 * <modul>
	 * : A modul neve (lásd: wp mwc status).
	 *
	 * @param array $args A modul neve.
	 */
	public function disable( $args ) {
		$this->set( $args[0], false );
	}

	/**
	 * A távoli kapcsoló törlése: a modul visszaáll a kiadás alapértékére.
	 *
	 * ## OPTIONS
	 *
	 * <modul>
	 * : A modul neve (lásd: wp mwc status).
	 *
	 * @param array $args A modul neve.
	 */
	public function reset( $args ) {
		$this->set( $args[0], null );
	}

	/**
	 * Közös írás, ellenőrzéssel és visszajelzéssel.
	 *
	 * @param string    $module A modul neve.
	 * @param bool|null $value  Az új érték.
	 */
	private function set( $module, $value ) {
		if ( ! mwc_set_module( $module, $value ) ) {
			WP_CLI::error( 'Ismeretlen modul: ' . $module . '. Ismert: ' . implode( ', ', array_keys( mwc_modules() ) ) );
		}

		if ( defined( 'MWC_' . strtoupper( $module ) ) ) {
			WP_CLI::warning( 'Erre a modulra wp-config konstans van, az erősebb: a távoli kapcsoló nem érvényesül.' );
		}

		list( $enabled, $source ) = mwc_module_state( $module );
		WP_CLI::success( $module . ': ' . ( $enabled ? 'be' : 'ki' ) . ' (' . $source . '). A változás a következő oldalbetöltéstől él.' );
	}
}

WP_CLI::add_command( 'mwc', 'MWC_CLI' );
