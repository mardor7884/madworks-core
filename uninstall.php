<?php
/**
 * MadWorks Core — eltávolítás: a bővítmény saját adatainak törlése.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mwc_modules' );
delete_site_transient( 'mwc_update_release' );
