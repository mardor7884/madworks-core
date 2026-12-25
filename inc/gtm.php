<?php
/**
 * MadWorks Core — Google Tag Manager konténer.
 *
 * Miért nem GTM4WP plugin: a konténer-snippet két hook, és így ugyanaz a host-őr
 * védi, mint a GA4-et — a local és a staging nem mér az éles konténerbe. Plugin-úton
 * ezt külön blokkoló triggerrel kellene megoldani a GTM-ben, és eggyel több bővítmény
 * futna az élesen. (A GTM4WP igazi értéke a WooCommerce dataLayer; ahol az kell, ott
 * vagy a plugin, vagy egy célzott modul viszi — lásd inc/wpbs-ga4-purchase.php.)
 *
 * Azonosító nincs beleégetve — a wp-config.php-ból jön:
 *
 *   define( 'MWC_GTM_ID', 'GTM-XXXXXXX' );
 *
 * A mérés-út KIZÁRÓLAGOS: ha a GTM viszi a GA4-et, az MWC_GA4_ID-t ne definiáld.
 * Ha mégis mindkettő be van állítva, a GTM nyer (a gtag.js kimarad), és a modul
 * admin-értesítővel szól — a duplikált mérés kettőzött oldalmegtekintést okozna,
 * és az adat visszamenőleg nem tisztítható.
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A konténer-azonosító, ha érvényes alakú. Egyébként üres string.
 *
 * @return string
 */
function mwc_gtm_id() {
	$id = defined( 'MWC_GTM_ID' ) ? trim( (string) MWC_GTM_ID ) : '';

	return preg_match( '/^GTM-[A-Z0-9]{5,12}$/i', $id ) ? $id : '';
}

/**
 * Kimehet-e a konténer ezen a kérésen?
 *
 * Ugyanaz a szabály, mint a mérőkód-rétegé (host-őr, admin/REST/cron kizárás,
 * bejelentkezett szerkesztő). A függvény az inc/analytics.php-ban él, ami ezzel
 * együtt töltődik; ha valaki mégis külön töltené ezt a fájlt, inkább nem mérünk.
 *
 * @return bool
 */
function mwc_gtm_should_output() {
	if ( ! mwc_gtm_id() ) {
		return false;
	}
	if ( ! function_exists( 'mwc_analytics_should_track' ) ) {
		return false;
	}

	return mwc_analytics_should_track();
}

/**
 * A konténer-snippet a <head> elejére.
 *
 * Prioritás 2: a GTM-nek minden más mérőkód ELŐTT kell betöltenie, mert a
 * consent-állapotot a konténerben futó CMP-tag (Cookiebot, Consent Initialization
 * triggerrel) állítja be — ha később fut, a tagek hozzájárulás előtt tüzelhetnek.
 */
function mwc_gtm_head() {
	if ( ! mwc_gtm_should_output() ) {
		return;
	}
	?>
<!-- MadWorks Core: Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer',<?php echo wp_json_encode( mwc_gtm_id() ); ?>);</script>
	<?php
}
add_action( 'wp_head', 'mwc_gtm_head', 2 );

/**
 * A noscript-változat a <body> elejére.
 */
function mwc_gtm_body_open() {
	if ( ! mwc_gtm_should_output() ) {
		return;
	}
	printf(
		'<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n",
		esc_attr( mwc_gtm_id() )
	);
}
add_action( 'wp_body_open', 'mwc_gtm_body_open' );

/**
 * Admin-értesítő, ha a GTM és a GA4 azonosító EGYSZERRE van beállítva.
 *
 * Ilyenkor a gtag.js kimarad (lásd inc/analytics.php), tehát tényleges duplikáció
 * nem keletkezik — de a wp-config.php félreérthető állapotban van, és a következő
 * ember ebből dolgozna. Ezért látható jelzés, nem néma feloldás.
 */
function mwc_gtm_duplicate_notice() {
	if ( ! mwc_gtm_id() || ! defined( 'MWC_GA4_ID' ) || ! trim( (string) MWC_GA4_ID ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-warning"><p><strong>MadWorks Core:</strong> %s</p></div>',
		esc_html__( 'A wp-config.php-ban egyszerre van MWC_GTM_ID és MWC_GA4_ID. A közvetlen GA4-betöltés (gtag.js) ilyenkor kimarad, hogy ne mérjen duplán. Ellenőrizd, hogy a GTM-konténer küldi-e a GA4-mérést: ha igen, törölhető az MWC_GA4_ID sor; ha nem, a GA4 most nem mér.', 'madworks-core' )
	);
}
add_action( 'admin_notices', 'mwc_gtm_duplicate_notice' );
