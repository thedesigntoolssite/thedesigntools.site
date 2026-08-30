// Google AdSense, gated behind the same consent as Google Analytics.
//
// The loader is the whole client side of AdSense: with it present, ad units
// render. We deliberately fetch nothing from Google until the visitor has
// accepted the consent banner — identical rule to the analytics snippet —
// and both snippets share the same stored choice key (tdt_consent), so one
// "yes" loads both and one "no" loads neither. The banner copy in the
// analytics snippet covers "analytics and a small number of clearly-labelled
// ads".
//
// Placement is the owner's call and lives in the AdSense dashboard, not in
// code:
//   - Auto ads (dashboard toggle): Google picks placements. If any of its
//     formats try to inject inside the directory grids (in-feed / in-article),
//     disable those formats there — the site's editorial promise is that paid
//     placements are always labelled and never sit inside the editorial
//     listings.
//   - Manual units: paste the <ins class="adsbygoogle"> block wherever a
//     placement is wanted (e.g. a labelled "Sponsored" slot between sections),
//     then push: (adsbygoogle = window.adsbygoogle || []).push({});

if ( ! defined( 'ABSPATH' ) ) { return; }

define( 'TDT_ADSENSE_CLIENT', 'ca-pub-5640810074240195' );

add_action( 'wp_footer', function () {
	$client = TDT_ADSENSE_CLIENT;
	?>
	<script>
	(function(){
		// Same stored choice as the analytics snippet — one consent for both.
		if ('granted' !== localStorage.getItem('tdt_consent')) { return; }

		var s = document.createElement('script');
		s.async = true;
		s.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='
			+ encodeURIComponent('<?php echo esc_js( $client ); ?>');
		s.setAttribute('crossorigin', 'anonymous');
		document.head.appendChild(s);

		// The analytics snippet's wp_head stub set a default "denied" posture
		// for ad storage; accepting the banner now allows ad features too.
		if (window.gtag) {
			gtag('consent', 'update', {
				'ad_storage': 'granted',
				'ad_user_data': 'granted',
				'ad_personalization': 'granted'
			});
		}
	})();
	</script>
	<?php
}, 98 );
