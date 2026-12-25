<?php
/**
 * MadWorks Core — frissítés a nyilvános GitHub-repó KIADÁSAIBÓL.
 *
 * Hogyan működik: a bővítmény fejlécében `Update URI` áll, ezért a WordPress a
 * wordpress.org helyett az `update_plugins_github.com` szűrőn kérdezi meg, van-e
 * új verzió. Itt a GitHub „legutóbbi kiadás" végpontját olvassuk. Ha a kiadás
 * verziója nagyobb a telepítettnél, a WordPress (és így a MainWP is) frissítést
 * kínál. Magától semmi nem települ: a frissítést ember indítja.
 *
 * MIÉRT KIADÁS ÉS NEM ÁG: csak az megy ki a flottára, amit tudatosan kiadásnak
 * jelöltünk. Egy félkész feltöltés az ágra nem jelenik meg frissítésként.
 *
 * MIÉRT NINCS KÜLSŐ KÖNYVTÁR: ez egy biztonsági alapréteg, legyen kicsi és
 * átolvasható. A WordPress 5.8 óta natívan támogatja ezt az utat.
 *
 * A kiadás feltételei (különben nincs frissítés-ajánlat):
 *   - a címke `1.2.3` vagy `v1.2.3` alakú;
 *   - a kiadáshoz fel van töltve a `madworks-core.zip` (tools/kiadas.sh készíti),
 *     benne a `madworks-core/` gyökérmappával;
 *   - nem előzetes (pre-release) és nem piszkozat.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MWC_UPDATE_REPO  = 'mardor7884/madworks-core';
const MWC_UPDATE_ASSET = 'madworks-core.zip';
const MWC_UPDATE_CACHE = 'mwc_update_release';

/**
 * A legutóbbi kiadás adatai, 12 órára gyorsítótárazva.
 *
 * Hiba esetén (nincs hálózat, GitHub-korlát, hibás kiadás) üres tömböt tárol
 * egy órára, hogy ne terhelje se az oldalt, se a GitHubot.
 *
 * @return array{version:string,package:string,url:string,notes:string}|array{} Üres, ha nincs használható kiadás.
 */
function mwc_update_latest_release() {
	$cached = get_site_transient( MWC_UPDATE_CACHE );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$release  = array();
	$response = wp_remote_get(
		'https://api.github.com/repos/' . MWC_UPDATE_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'madworks-core-updater',
			),
		)
	);

	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$release = mwc_update_parse_release( json_decode( wp_remote_retrieve_body( $response ), true ) );
	}

	set_site_transient( MWC_UPDATE_CACHE, $release, $release ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );

	return $release;
}

/**
 * A GitHub válaszából kiveszi, ami kell, és mindent ellenőriz.
 *
 * Külön függvény, hogy hálózat nélkül is tesztelhető legyen.
 *
 * @param mixed $data A dekódolt JSON.
 * @return array{version:string,package:string,url:string,notes:string}|array{}
 */
function mwc_update_parse_release( $data ) {
	if ( ! is_array( $data ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
		return array();
	}

	$version = isset( $data['tag_name'] ) ? ltrim( (string) $data['tag_name'], 'vV' ) : '';
	if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
		return array();
	}

	// A csomag csak a saját repónk kiadás-letöltése lehet, semmi más cím.
	$prefix  = 'https://github.com/' . MWC_UPDATE_REPO . '/releases/download/';
	$package = '';
	foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
		$name = isset( $asset['name'] ) ? (string) $asset['name'] : '';
		$url  = isset( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '';
		if ( MWC_UPDATE_ASSET === $name && 0 === strpos( $url, $prefix ) ) {
			$package = $url;
			break;
		}
	}
	if ( '' === $package ) {
		return array();
	}

	return array(
		'version' => $version,
		'package' => $package,
		'url'     => 'https://github.com/' . MWC_UPDATE_REPO . '/releases/tag/' . rawurlencode( (string) $data['tag_name'] ),
		'notes'   => isset( $data['body'] ) ? (string) $data['body'] : '',
	);
}

/**
 * Válasz a WordPress frissítés-ellenőrzésére.
 *
 * A szűrő minden github.com-os `Update URI`-jú bővítményre lefut, ezért az
 * első lépés: csak a sajátunkra felelünk.
 *
 * @param array|false $update      Eddigi válasz.
 * @param array       $plugin_data A bővítmény fejléc-adatai.
 * @param string      $plugin_file A bővítmény fájlja a plugins mappához képest.
 * @return array|false
 */
function mwc_update_check( $update, $plugin_data, $plugin_file ) {
	if ( plugin_basename( MWC_FILE ) !== $plugin_file ) {
		return $update;
	}

	$release = mwc_update_latest_release();
	if ( ! $release ) {
		return $update;
	}

	return array(
		'slug'         => 'madworks-core',
		'version'      => $release['version'],
		'url'          => $release['url'],
		'package'      => $release['package'],
		'requires'     => '6.6',
		'requires_php' => '7.4',
	);
}
add_filter( 'update_plugins_github.com', 'mwc_update_check', 10, 3 );

/**
 * A „Részletek megtekintése" ablak tartalma a Bővítmények oldalon.
 *
 * @param false|object|array $result Eddigi válasz.
 * @param string             $action A kért művelet.
 * @param object             $args   A kérés adatai.
 * @return false|object|array
 */
function mwc_update_plugin_info( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'madworks-core' !== $args->slug ) {
		return $result;
	}

	$release = mwc_update_latest_release();
	if ( ! $release ) {
		return $result;
	}

	return (object) array(
		'name'          => 'MadWorks Core',
		'slug'          => 'madworks-core',
		'version'       => $release['version'],
		'author'        => '<a href="https://madworks.hu">MadWorks</a>',
		'homepage'      => 'https://github.com/' . MWC_UPDATE_REPO,
		'requires'      => '6.6',
		'requires_php'  => '7.4',
		'download_link' => $release['package'],
		'sections'      => array(
			'changelog' => wpautop( esc_html( $release['notes'] ) ),
		),
	);
}
add_filter( 'plugins_api', 'mwc_update_plugin_info', 10, 3 );

// Frissítés után a gyorsítótár ürül, hogy a következő ellenőrzés friss legyen.
add_action( 'upgrader_process_complete', function () {
	delete_site_transient( MWC_UPDATE_CACHE );
} );
