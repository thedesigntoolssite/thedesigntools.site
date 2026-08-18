// Search-engine ownership verification files.
//
// Google (and any future verifier, e.g. Bing) hands out a static file that
// must be served byte-for-byte at the site root. WordPress routes every
// request through index.php, so there's no real file to drop there — this
// intercepts the exact request early, on 'init', and serves the raw content
// with no theme wrapper, then exits before WP does anything else.

if ( ! defined( 'ABSPATH' ) ) { return; }

add_action( 'init', function () {
	$path = parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );

	$verification_files = array(
		'/googleb252d32fb370a762.html' => 'google-site-verification: googleb252d32fb370a762.html',
	);

	if ( isset( $verification_files[ $path ] ) ) {
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $verification_files[ $path ]; // phpcs:ignore
		exit;
	}
}, 1 );


/* ============================================================
   DISCOVERY: IndexNow, llms.txt, robots.txt
   Added 18 Aug 2026 after a crawl audit found the site technically
   indexable but passively waiting to be discovered.

   Context for whoever reads this next: the site was ~2 weeks old and not
   yet in Google. Nothing was blocking it — index,follow everywhere, no
   X-Robots-Tag, sitemap serving 551 URLs, Googlebot fetching fine. It
   simply had not been crawled yet, which is normal for a new domain with
   no backlinks. These three additions shorten that wait where it can be
   shortened, and make the site legible to AI crawlers.
   ============================================================ */

/* ------------------------------------------------------------- IndexNow
   Bing and Yandex accept a push notification when a URL changes, instead
   of waiting to re-crawl. DuckDuckGo's results are largely Bing's, so
   this is the fastest route to being findable outside Google — and unlike
   Google Search Console it needs no account, just a self-generated key
   hosted at the domain root to prove ownership. */
define( 'TDT_INDEXNOW_KEY', 'cc7fe5fa3ed9b262e49a2f8db3d83cf6' );

add_action( 'init', function () {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( '/' . TDT_INDEXNOW_KEY . '.txt' !== $path ) { return; }
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo TDT_INDEXNOW_KEY; // phpcs:ignore
	exit;
}, 0 );

/* Ping on publish/update. Deliberately not on every save: IndexNow asks
   that you submit changed URLs, not the same URL repeatedly, and abusing
   it gets the key ignored. Drafts, autosaves and revisions are skipped. */
function tdt_indexnow_submit( $urls ) {
	$urls = array_values( array_filter( (array) $urls ) );
	if ( ! $urls ) { return; }

	$body = wp_json_encode( array(
		'host'        => wp_parse_url( home_url(), PHP_URL_HOST ),
		'key'         => TDT_INDEXNOW_KEY,
		'keyLocation' => home_url( '/' . TDT_INDEXNOW_KEY . '.txt' ),
		'urlList'     => array_slice( $urls, 0, 10000 ),
	) );

	/* Single URL goes as a GET, which is what IndexNow documents for the
	   one-at-a-time case and what this site was actually accepted with — the
	   bulk POST returned 403 until the host had been seen once. Bulk stays a
	   POST. Both are non-blocking: an editor never waits on a third party. */
	if ( 1 === count( $urls ) ) {
		wp_remote_get( add_query_arg( array(
			'url'         => rawurlencode( $urls[0] ),
			'key'         => TDT_INDEXNOW_KEY,
			'keyLocation' => rawurlencode( home_url( '/' . TDT_INDEXNOW_KEY . '.txt' ) ),
		), 'https://api.indexnow.org/indexnow' ), array(
			'timeout' => 8, 'blocking' => false,
		) );
		return;
	}

	wp_remote_post( 'https://api.indexnow.org/IndexNow', array(
		'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'     => $body,
		'timeout'  => 8,
		'blocking' => false,
	) );
}

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new ) { return; }
	if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) { return; }
	if ( ! in_array( $post->post_type, array( 'post', 'page', 'tool' ), true ) ) { return; }
	tdt_indexnow_submit( array( get_permalink( $post->ID ) ) );
}, 10, 3 );

/* ------------------------------------------------------------- llms.txt
   An emerging convention (llmstxt.org) for telling language models what a
   site is and where its useful content lives, in plain markdown. Support
   is not universal and it is not a ranking factor — but it costs one
   request to serve, and the alternative is leaving models to infer the
   site's purpose from whatever page they happen to land on. */
add_action( 'init', function () {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( '/llms.txt' !== $path ) { return; }

	$counts = wp_count_posts( 'tool' );
	$n      = $counts ? (int) $counts->publish : 0;

	header( 'Content-Type: text/plain; charset=utf-8' );
	echo "# The Design Tools\n\n";
	echo "> A hand-curated directory of {$n} design tools across nine disciplines. "
	   . "Every listing states the tool's real drawbacks, not just its strengths — "
	   . "that is the point of the site and what separates it from vendor marketing "
	   . "pages and affiliate round-ups.\n\n";
	echo "Independent, run by one person. Some outbound links are affiliate links; "
	   . "they never affect whether a tool is listed or what its drawbacks section says.\n\n";
	echo "## Browse\n\n";
	echo "- [All tools](" . home_url( '/tools/' ) . "): the full directory, filterable by discipline and pricing\n";
	echo "- [A-Z index](" . home_url( '/all-tools/' ) . "): every tool as a plain list\n";
	echo "- [Open source alternatives](" . home_url( '/open-source/' ) . "): free replacements for paid software, with what you give up\n";
	echo "- [Alternatives guides](" . home_url( '/alternatives/' ) . "): comparisons for specific paid tools\n\n";
	echo "## Disciplines\n\n";
	$terms = get_terms( array( 'taxonomy' => 'tool_category', 'hide_empty' => true, 'parent' => 0 ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			/* Decoded: get_terms() returns HTML-encoded names, and this file
			   is served as text/plain, where "&amp;" is just wrong. */
			echo '- [' . html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) . ']('
			   . home_url( '/discipline/' . $t->slug . '/' ) . '): '
			   . (int) $t->count . " tools\n";
		}
	}
	echo "\n## Free browser tools\n\n";
	echo "Built and hosted here, no signup, nothing uploaded:\n\n";
	foreach ( array(
		'/color-palette-generator/'  => 'Colour palette generator — harmony rules with contrast data',
		'/color-contrast-checker/'   => 'Colour contrast checker — WCAG AA and AAA',
		'/css-gradient-generator/'   => 'CSS gradient generator — linear, radial, conic',
		'/cmf-spec-sheet-generator/' => 'CMF spec sheet generator — colour, material and finish for manufacturing',
		'/invoice-generator/'        => 'Invoice generator — freelance invoices, printable',
	) as $p => $label ) {
		echo '- [' . $label . '](' . home_url( $p ) . ")\n";
	}
	echo "\n## Writing\n\n";
	echo "- [Blog](" . home_url( '/blog/' ) . "): tool comparisons that state where each option loses\n";
	echo "\n## Sitemap\n\n- " . home_url( '/sitemap_index.xml' ) . "\n";
	exit;
}, 20 );   /* NOT priority 0. The tool CPT and its taxonomy are registered on
              init by snippet 5; at priority 0 neither exists yet, so the file
              rendered "0 design tools" and an empty discipline list. Verified
              after the fix. */

/* ------------------------------------------------------------ robots.txt
   The default was permissive by omission (`User-agent: *`), which already
   allowed every crawler. These lines make the intent explicit rather than
   accidental: AI crawlers are welcome, and the commercial SEO scrapers
   blocked in snippet 23 are told so here too, so they need not waste a
   request finding out. */
add_filter( 'robots_txt', function ( $output ) {
	$extra  = "\n# AI and answer-engine crawlers are welcome.\n";
	$extra .= "# The directory is meant to be cited; attribution is appreciated.\n";
	foreach ( array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot',
		'Claude-Web', 'anthropic-ai', 'PerplexityBot', 'Google-Extended',
		'Applebot-Extended', 'CCBot', 'Bytespider', 'Amazonbot', 'meta-externalagent' ) as $bot ) {
		$extra .= "User-agent: {$bot}\nAllow: /\n\n";
	}
	$extra .= "# Commercial backlink/SEO scrapers. Blocked at the application layer\n";
	$extra .= "# too; this is the polite notice.\n";
	foreach ( array( 'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'BLEXBot',
		'rogerbot', 'dataforseo', 'PetalBot' ) as $bot ) {
		$extra .= "User-agent: {$bot}\nDisallow: /\n\n";
	}
	return $output . $extra;
}, 10 );
