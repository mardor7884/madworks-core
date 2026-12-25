<?php
/**
 * MadWorks Core — átállási jelzés az 1.0 előtti telepítésekhez.
 *
 * Az 1.0 előtt a foglalás-, számlázás- és utalvány-modulok, valamint a Flexi
 * foglalás-mérés ebben a bővítményben éltek. Az 1.0-tól külön bővítményben
 * vannak. Ha egy oldalon a régi kapcsolók be vannak állítva, de az új helyük
 * nincs telepítve, az adminisztrátor figyelmeztetést kap — hogy egy elhibázott
 * frissítési sorrend ne némán kapcsoljon ki egy funkciót.
 *
 * A jelzés magától eltűnik, amint a megfelelő bővítmény aktív.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$messages = array();

	// Kiköltözött opt-in modulok: konstans be van kapcsolva, de a kísérő nem fut.
	$moved = array(
		'MWC_WPBS_TAX_FEE',
		'MWC_WPBS_HU',
		'MWC_WPBS_GA4_PURCHASE',
		'MWC_WOO_BOOKING_COPY',
		'MWC_SZAMLAZZ_NO_ORDER_NUMBER',
		'MWC_SZAMLAZZ_AJANDEKUTALVANY',
		'MWC_WOO_UTALVANY_TERMEKOLDAL',
	);
	$active = array();
	foreach ( $moved as $constant ) {
		if ( defined( $constant ) && constant( $constant ) ) {
			$active[] = $constant;
		}
	}
	if ( $active && ! defined( 'MWF_VERSION' ) ) {
		$messages[] = sprintf(
			/* translators: %s: konstansok listája */
			__( 'A wp-config.php-ban be vannak kapcsolva olyan modulok (%s), amelyek az 1.0-tól a MadWorks Foglalás bővítményben élnek. Az a bővítmény nincs aktiválva, ezért ezek a funkciók most nem futnak.', 'madworks-core' ),
			implode( ', ', $active )
		);
	}

	// Flexi foglaló fut, de a mérése (ami a MadWorks Flexi bővítménybe költözött) nincs betöltve.
	if ( defined( 'FLEXI_PUBLIC_API_HOST' ) && ! function_exists( 'mwc_flexi_booking_listener' ) ) {
		$messages[] = __( 'Ezen az oldalon Flexi foglaló fut, de a foglalás-mérés nincs betöltve. A mérés az 1.0-tól a MadWorks Flexi bővítményben él, amely nincs aktiválva.', 'madworks-core' );
	}

	foreach ( $messages as $message ) {
		printf(
			'<div class="notice notice-error"><p><strong>MadWorks Core:</strong> %s</p></div>',
			esc_html( $message )
		);
	}
} );
