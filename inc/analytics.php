<?php
/**
 * MadWorks Core — mérőkód-réteg (GA4 + Meta pixel).
 *
 * Miért plugin és nem téma: a mérés a site tulajdona, nem a megjelenésé.
 * Témaváltáskor nem szabad elveszni, és nem szabad a téma frissítésével felülíródnia.
 *
 * SEMMILYEN azonosító nincs beleégetve — a modul kizárólag konstansokból dolgozik,
 * mert ez a plugin több ügyfélnél fut ugyanabból a repóból. A site-specifikus
 * értékek a wp-config.php-ba valók:
 *
 *   define( 'MWC_GA4_ID',           'G-XXXXXXXXXX' );
 *   define( 'MWC_FB_PIXEL_ID',      '1234567890' );
 *   define( 'MWC_ANALYTICS_HOSTS',  'pelda.hu,www.pelda.hu' );
 *
 * A HOSTS a legfontosabb védelem: mérőkód csak a felsorolt hostokon jelenik meg.
 * Enélkül a local és a staging is az éles property-be mérne — az adat pedig
 * visszamenőleg nem tisztítható.
 *
 * Opcionális kapcsolók:
 *   define( 'MWC_ANALYTICS_TRACK_ADMINS', true );  // bejelentkezett szerkesztők is mérve (alap: nem)
 *   add_filter( 'mwc_enable_analytics', '__return_false' );
 *
 * @package MadWorks_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Szabad-e mérni ezen a kérésen?
 */
function mwc_analytics_should_track() {
	// Admin, REST, cron, feed, login: soha.
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() ) {
		return false;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return false;
	}

	// Host-őr: csak a kijelölt (éles) hostokon.
	$hosts = defined( 'MWC_ANALYTICS_HOSTS' ) ? (string) MWC_ANALYTICS_HOSTS : '';
	if ( '' === trim( $hosts ) ) {
		return false;
	}
	// Vessző ÉS szóköz is elválaszthat — a wp-config-ba kézzel írt lista sokféle lehet.
	$allowed = array_filter( preg_split( '/[\s,]+/', strtolower( trim( $hosts ) ) ) );
	$current = strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? '' ) );
	if ( ! in_array( $current, $allowed, true ) ) {
		return false;
	}

	// Bejelentkezett szerkesztők kizárása (a saját forgalom torzítja a statisztikát).
	$track_admins = defined( 'MWC_ANALYTICS_TRACK_ADMINS' ) ? (bool) MWC_ANALYTICS_TRACK_ADMINS : false;
	if ( ! $track_admins && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		return false;
	}

	return (bool) apply_filters( 'mwc_analytics_should_track', true );
}

/**
 * GA4 (gtag.js) + Meta pixel a <head>-be.
 */
function mwc_analytics_head() {
	if ( ! mwc_analytics_should_track() ) {
		return;
	}

	$ga4 = defined( 'MWC_GA4_ID' ) ? trim( (string) MWC_GA4_ID ) : '';
	$fb  = defined( 'MWC_FB_PIXEL_ID' ) ? trim( (string) MWC_FB_PIXEL_ID ) : '';

	// A mérés-út kizárólagos: ha érvényes GTM-konténer van beállítva, a GA4-et az
	// viszi, a gtag.js kimarad (különben minden oldalmegtekintés duplán mérődne).
	$gtm = function_exists( 'mwc_gtm_id' ) ? mwc_gtm_id() : '';

	if ( ! $gtm && $ga4 && preg_match( '/^G-[A-Z0-9]{6,14}$/i', $ga4 ) ) {
		?>
<!-- MadWorks Core: GA4 -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga4 ); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', <?php echo wp_json_encode( $ga4 ); ?>);
</script>
		<?php
	}

	if ( $fb && ctype_digit( $fb ) ) {
		?>
<!-- MadWorks Core: Meta pixel -->
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', <?php echo wp_json_encode( $fb ); ?>);
fbq('track', 'PageView');
</script>
		<?php
	}
}
add_action( 'wp_head', 'mwc_analytics_head', 5 );

/**
 * Meta pixel noscript-változat — a <body> elejére.
 */
function mwc_analytics_body_open() {
	if ( ! mwc_analytics_should_track() ) {
		return;
	}
	$fb = defined( 'MWC_FB_PIXEL_ID' ) ? trim( (string) MWC_FB_PIXEL_ID ) : '';
	if ( ! $fb || ! ctype_digit( $fb ) ) {
		return;
	}
	printf(
		'<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=%s&ev=PageView&noscript=1" /></noscript>' . "\n",
		esc_attr( $fb )
	);
}
add_action( 'wp_body_open', 'mwc_analytics_body_open' );
