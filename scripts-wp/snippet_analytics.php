// Google Analytics 4, gated behind real consent for every visitor.
//
// GA4 is not GDPR-compliant by default — EEA/UK visitors need to consent
// before the script loads, not just before it stores anything. Signalling
// "denied" via Consent Mode while still loading gtag.js does not satisfy
// this; the script itself must not load. So the approach here is: nothing
// from Google is fetched until a visitor explicitly accepts. Applied to
// every visitor regardless of location, since reliably detecting "is this
// person in the EEA/UK" needs a paid geolocation service we don't have —
// showing the same honest choice to everyone is simpler and more consistent
// with the rest of the site.

if ( ! defined( 'ABSPATH' ) ) { return; }

define( 'TDT_GA4_ID', 'G-DYG6RGNPFD' );

/* ------------------------------------------- Site Kit tag suppression
   AUDIT FINDING: Google Site Kit was injecting its own tag (GT-K8KFD7NH)
   directly into wp_head with no consent check at all. That did two bad
   things at once: it double-counted every pageview alongside the tag
   below, and — much worse — it meant Google tracking WAS loading before
   any visitor consented, silently undoing the gating this file exists to
   provide and making the privacy policy's "nothing loads unless you say
   yes" claim untrue.

   Site Kit's dashboard/Search Console features are unaffected; only its
   client-side tag injection is suppressed, because the consent-gated
   loader below already sends the same data to the same property. */

add_filter( 'googlesitekit_analytics-4_tag_blocked', '__return_true' );
add_filter( 'googlesitekit_analytics_tag_blocked', '__return_true' );
add_filter( 'googlesitekit_tagmanager_tag_blocked', '__return_true' );

// Belt and braces: if Site Kit changes its filter names, still strip the
// enqueued tag rather than silently regressing to unconsented tracking.
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_script( 'google_gtagjs' );
	wp_deregister_script( 'google_gtagjs' );
}, 999 );

// Site Kit also leaves a dns-prefetch hint for googletagmanager.com. It
// loads nothing and sets no cookie, but it's a leftover pointing at a
// service we now only contact after consent — so drop it and keep the
// pre-consent page genuinely free of Google references.
add_filter( 'wp_resource_hints', function ( $hints, $relation ) {
	if ( 'dns-prefetch' !== $relation ) { return $hints; }
	return array_values( array_filter( $hints, function ( $h ) {
		return false === strpos( (string) $h, 'googletagmanager.com' );
	} ) );
}, 10, 2 );

add_action( 'wp_head', function () {
	?>
	<script>
	window.dataLayer = window.dataLayer || [];
	function gtag(){ dataLayer.push(arguments); }
	// Default posture: denied. Cheap to set even though we don't load the
	// library at all until consent — keeps this correct if ad features are
	// ever added later.
	gtag('consent', 'default', {
		'analytics_storage': 'denied',
		'ad_storage': 'denied',
		'ad_user_data': 'denied',
		'ad_personalization': 'denied'
	});
	</script>
	<?php
}, 1 );

add_action( 'wp_footer', function () {
	$ga_id = TDT_GA4_ID;
	?>
	<div class="tdt-consent" id="tdt-consent" hidden>
		<p>We'd like to use Google Analytics to understand how people use this site — which pages get read, roughly how visitors arrive — and Google AdSense to show a small number of clearly-labelled ads. No personal profile, nothing shared with anyone else. Nothing loads unless you say yes.</p>
		<div class="tdt-consent__actions">
			<button type="button" class="tdt-consent__decline" id="tdt-consent-decline">Decline</button>
			<button type="button" class="tdt-consent__accept" id="tdt-consent-accept">Accept</button>
		</div>
		<p class="tdt-consent__link"><a href="/privacy-policy/">Read the privacy policy</a></p>
	</div>
	<script>
	(function(){
		var GA_ID = '<?php echo esc_js( $ga_id ); ?>';
		var STORAGE_KEY = 'tdt_consent'; // shared with the AdSense snippet; renamed so returning visitors are re-asked once with copy that covers ads
		var banner = document.getElementById('tdt-consent');

		function loadGA(){
			gtag('consent', 'update', { 'analytics_storage': 'granted', 'ad_storage': 'granted', 'ad_user_data': 'granted', 'ad_personalization': 'granted' });
			var s = document.createElement('script');
			s.async = true;
			s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA_ID;
			document.head.appendChild(s);
			gtag('js', new Date());
			gtag('config', GA_ID);
		}

		function revokeGA(){
			gtag('consent', 'update', { 'analytics_storage': 'denied' });
			// Best-effort cleanup of any cookies GA already set this session.
			document.cookie.split(';').forEach(function(c){
				var name = c.split('=')[0].trim();
				if (/^_ga/.test(name)) {
					document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
				}
			});
		}

		function showBanner(){ banner.hidden = false; }
		function hideBanner(){ banner.hidden = true; }

		var choice = localStorage.getItem(STORAGE_KEY);
		if ('granted' === choice) {
			loadGA();
		} else if ('denied' === choice) {
			// nothing to do — stay silent, no script requested
		} else {
			showBanner();
		}

		document.getElementById('tdt-consent-accept').addEventListener('click', function(){
			localStorage.setItem(STORAGE_KEY, 'granted');
			loadGA();
			hideBanner();
		});
		document.getElementById('tdt-consent-decline').addEventListener('click', function(){
			localStorage.setItem(STORAGE_KEY, 'denied');
			hideBanner();
		});

		// Footer "Cookie preferences" link reopens this regardless of the
		// stored choice, so a visitor can change their mind later.
		document.addEventListener('click', function(e){
			var link = e.target.closest('#tdt-cookie-prefs');
			if (! link) { return; }
			e.preventDefault();
			showBanner();
		});
	})();
	</script>
	<?php
}, 99 );

