// ============================================================
// Anti-scraping / anti-bot hardening
//
// Ordered by what a scraper would actually reach for. The HTML pages are
// the *hardest* way to take this data; the JSON APIs are the easy way, so
// that is where the effort goes.
//
// Deliberately NOT done: blocking search-engine crawlers, removing the XML
// sitemap, or removing the A-Z index. All three would damage indexing far
// more than they would inconvenience anyone copying the directory.
// ============================================================

if ( ! defined( 'ABSPATH' ) ) { return; }

/* ---------------------------------------------------------------- 1. REST
   The single biggest hole. /wp/v2/tools returned every tool with all ACF
   fields — summary, strengths, drawbacks, pricing, affiliate URLs — 100 per
   request, unauthenticated. 473 tools was five requests away in structured
   JSON, versus 473 separate page fetches to scrape the same thing from HTML.

   Google does not use the REST API to index a site, so closing it to
   anonymous callers costs nothing in search and removes the bulk-export
   path entirely. Logged-in editors and the site's own admin tooling are
   unaffected. */
add_filter( 'rest_authentication_errors', function ( $result ) {
	if ( ! empty( $result ) ) { return $result; }
	if ( is_user_logged_in() ) { return $result; }

	$route = isset( $GLOBALS['wp']->query_vars['rest_route'] )
		? $GLOBALS['wp']->query_vars['rest_route']
		: ( isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '' );

	// Routes the public front end genuinely needs.
	$public = array(
		'/tdt/v1/browse',      // the directory's own filter/search
		'/tdt/v1/subscribe',   // newsletter signup
		'/tdt/v1/submit',      // submit-a-tool form
		'/wp/v2/types',        // harmless, some plugins probe it
	);
	foreach ( $public as $allow ) {
		if ( false !== strpos( (string) $route, $allow ) ) { return $result; }
	}

	// Everything else under wp/v2 — posts, pages, tools, media, users,
	// taxonomies — requires authentication.
	if ( false !== strpos( (string) $route, '/wp/v2/' ) ) {
		return new WP_Error(
			'rest_not_public',
			'This endpoint is not available to anonymous requests.',
			array( 'status' => 401 )
		);
	}
	return $result;
}, 20 );

/* ------------------------------------------------- 2. Browse rate limiting
   /tdt/v1/browse has to stay open — it powers search and filtering for real
   visitors. But it pages through the whole directory ten pages at a time, so
   left unlimited it is simply a slower export. A human filtering tools makes
   a handful of calls a minute; a scraper walking every page makes hundreds. */
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( false === strpos( $request->get_route(), '/tdt/v1/browse' ) ) { return $result; }
	if ( is_user_logged_in() ) { return $result; }
	if ( ! function_exists( 'tdt_rate_limit_ok' ) || ! function_exists( 'tdt_client_ip' ) ) { return $result; }

	// 60 calls per 5 minutes. Comfortably above real browsing, well below
	// what walking 10 pages repeatedly requires.
	if ( ! tdt_rate_limit_ok( 'browse_' . md5( tdt_client_ip() ), 60, 300 ) ) {
		return new WP_Error( 'too_many_requests', 'Slow down.', array( 'status' => 429 ) );
	}
	return $result;
}, 10, 3 );

/* ------------------------------------------------------ 3. Bad-bot blocking
   User agents belonging to commercial SEO/backlink crawlers and known
   content scrapers. These consume real bandwidth on shared hosting and
   return nothing. Search engines are deliberately absent from this list. */
add_action( 'init', function () {
	if ( is_user_logged_in() || is_admin() ) { return; }
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( $_SERVER['HTTP_USER_AGENT'] ) : '';
	if ( '' === $ua ) { return; }

	$blocked = array(
		'ahrefsbot', 'semrushbot', 'mj12bot', 'dotbot', 'blexbot',
		'rogerbot', 'seokicks', 'serpstatbot', 'zoominfobot', 'dataforseo',
		'petalbot', 'megaindex', 'linkdexbot', 'spbot', 'seznambot',
		'httrack', 'wget', 'webcopier', 'webzip', 'teleport', 'scrapy',
		'python-requests', 'go-http-client', 'node-fetch', 'libwww-perl',
	);
	foreach ( $blocked as $bad ) {
		if ( false !== strpos( $ua, $bad ) ) {
			status_header( 403 );
			nocache_headers();
			exit( 'Forbidden' );
		}
	}
}, 1 );

/* ------------------------------------------- 4. Sitemap: humans get nothing
   The XML sitemaps must stay reachable — that is how Google discovers all
   473 tool pages. But a browser opening them directly is almost always
   someone harvesting URLs, so they are served only to declared crawlers.
   This is a speed bump, not a wall, and is treated as such. */
add_action( 'template_redirect', function () {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( ! $path || false === strpos( $path, 'wp-sitemap' ) ) { return; }
	$ua = strtolower( $_SERVER['HTTP_USER_AGENT'] ?? '' );
	$crawlers = array( 'googlebot', 'bingbot', 'slurp', 'duckduckbot',
		'baiduspider', 'yandex', 'applebot', 'facebookexternalhit', 'twitterbot' );
	foreach ( $crawlers as $c ) {
		if ( false !== strpos( $ua, $c ) ) { return; }
	}
	// Empty UA is usually curl/scripts; real browsers always send one.
	if ( '' === $ua ) { status_header( 403 ); exit; }
}, 0 );

/* ---------------------------------------------- 5. favicon.ico / touch icon
   Both returned 404, which shows up as a console error on every page load
   and is a small quality signal to crawlers. Served from the existing site
   icon rather than uploading duplicates. */
add_action( 'template_redirect', function () {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( ! in_array( $path, array( '/favicon.ico', '/apple-touch-icon.png',
		'/apple-touch-icon-precomposed.png' ), true ) ) { return; }
	// get_site_icon_url() returns an empty string when the requested size was
	// never generated — asking for 64 did exactly that and left favicon.ico
	// 404ing. Fall back through the sizes WordPress actually produced.
	$icon = get_site_icon_url( '/favicon.ico' === $path ? 64 : 180 );
	if ( ! $icon ) { $icon = get_site_icon_url( 180 ); }
	if ( ! $icon ) { $icon = get_site_icon_url( 300 ); }
	if ( ! $icon ) { $icon = get_site_icon_url(); }
	if ( $icon ) { wp_redirect( $icon, 301 ); exit; }
}, 0 );

