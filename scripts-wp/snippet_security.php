// The Design Tools — security hardening.
//
// Written against an actual audit of this site rather than a generic
// checklist. Each block notes the specific thing it found and fixes.
//
// Deliberately NOT included: a strict Content-Security-Policy. A tight CSP
// would break Elementor's inline styles and the GA4 loader, and a CSP that
// allows 'unsafe-inline' to avoid that provides little real protection —
// worth doing properly later with testing, not bolted on blind.

if ( ! defined( 'ABSPATH' ) ) { return; }

/* ============================================================ 1. XML-RPC
   AUDIT FINDING: xmlrpc.php was fully enabled and exposed system.multicall.
   That method lets an attacker test hundreds of username/password pairs in
   a single HTTP request, which turns a slow brute-force into a fast one and
   sidesteps most login-attempt limiters. It's also a known DDoS reflection
   vector via pingbacks. Nothing on this site uses XML-RPC (no Jetpack, no
   WordPress mobile app publishing), so it's dead weight with a real cost. */

add_filter( 'xmlrpc_enabled', '__return_false' );

add_filter( 'xmlrpc_methods', function ( $methods ) {
	unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
	return $methods;
} );

// Also strip the advertisement header so scanners stop being told it exists.
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

/* ================================================ 2. User enumeration
   AUDIT FINDING: /?author=1 redirected to /author/editorial/, and
   /wp-json/wp/v2/users returned the same slug publicly. Between them they
   hand an attacker a confirmed valid username — which is half of a
   brute-force attempt, before they've guessed anything. Blocked for
   anonymous visitors; authenticated editors are unaffected. */

// Runs at `init` deliberately: WordPress's redirect_canonical() turns
// /?author=1 into /author/<slug>/ and that 301's Location header leaks the
// username before template_redirect ever fires. This gets in front of it.
add_action( 'init', function () {
	if ( is_admin() || is_user_logged_in() ) { return; }
	if ( ! empty( $_GET['author'] ) ) { // phpcs:ignore
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

add_action( 'template_redirect', function () {
	if ( is_admin() || is_user_logged_in() ) { return; }
	// Author archives serve no purpose here — the directory has one
	// editorial voice, not per-author pages.
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );

add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( is_user_logged_in() ) { return $endpoints; }
	unset( $endpoints['/wp/v2/users'] );
	unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	return $endpoints;
} );

/* ============================================== 3. Version disclosure
   AUDIT FINDING: the page source announced "WordPress 7.0.2". Telling
   scanners the exact version means they can go straight to the exploits
   that work on it. This is obscurity, not security — it doesn't patch
   anything — but it does remove a free targeting hint. */

remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/* ================================== 4. readme.html / license.txt exposure
   AUDIT FINDING: both returned HTTP 200. readme.html states the WordPress
   version in plain text, which defeats the point of hiding the generator
   tag above. Intercepted early, before WordPress renders anything. */

add_action( 'init', function () {
	$path = strtolower( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) );
	if ( in_array( $path, array( '/xmlrpc.php', '/readme.html', '/license.txt', '/wp-admin/install.php' ), true ) ) {
		status_header( 404 );
		nocache_headers();
		exit;
	}
}, 0 );

add_filter( 'mod_rewrite_rules', function ( $rules ) {
	$extra = "# BEGIN TDT hardening\n"
		. "<IfModule mod_rewrite.c>\n"
		. "RewriteEngine On\n"
		// Static files PHP never sees; both disclose the WP version.
		. "RewriteRule ^(readme\\.html|license\\.txt|wp-config-sample\\.php)$ - [F,L]\n"
		// Block direct execution of PHP inside uploads — the standard
		// route from "someone uploaded a file" to "someone ran code".
		. "RewriteRule ^wp-content/uploads/.*\\.(php|phtml|php[0-9])$ - [F,L]\n"
		. "</IfModule>\n"
		. "# END TDT hardening\n\n";
	return $extra . $rules;
} );

/* ================================================== 5. Security headers
   AUDIT FINDING: only "content-security-policy: upgrade-insecure-requests"
   was present. Missing the standard set that mitigates clickjacking, MIME
   sniffing and referrer leakage. */

add_action( 'send_headers', function () {
	if ( is_admin() ) { return; }

	// Stop the site being framed by another origin (clickjacking / UI redress).
	header( 'X-Frame-Options: SAMEORIGIN' );

	// Stop browsers guessing a file is a script when we said it isn't.
	header( 'X-Content-Type-Options: nosniff' );

	// Send the origin but not the full path to third parties — keeps
	// referrer analytics working without leaking which page someone was on.
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );

	// This site needs none of these; denying them means a compromised
	// script can't silently reach for them either.
	header( 'Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=()' );

	// HSTS: the site already redirects HTTP->HTTPS and has a valid cert, so
	// this only tells browsers to skip the insecure first hop. No "preload"
	// directive on purpose — preload is very hard to undo.
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	}
} );

/* =========================================== 6. Public form rate limiting
   AUDIT FINDING: five newsletter signups fired back-to-back from one IP all
   returned 200. Nothing stopped a script inflating the subscriber list,
   burning the Brevo sending quota, or flooding the submissions inbox. The
   honeypot only catches naive bots that fill every field.

   Deliberately fails OPEN if the object cache misbehaves — a legitimate
   subscriber is never blocked by an infrastructure hiccup. */

function tdt_client_ip() {
	// Only trust REMOTE_ADDR. Forwarded-For headers are attacker-controlled
	// unless a known proxy is in front, and treating them as truth would
	// let anyone bypass the limiter by spoofing a header.
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	return $ip ? preg_replace( '/[^0-9a-fA-F:.]/', '', $ip ) : 'unknown';
}

function tdt_rate_limit_ok( $bucket, $max, $window_seconds ) {
	$key   = 'tdt_rl_' . $bucket . '_' . md5( tdt_client_ip() );
	$count = get_transient( $key );
	if ( false === $count ) {
		set_transient( $key, 1, $window_seconds );
		return true;
	}
	if ( (int) $count >= $max ) { return false; }
	set_transient( $key, (int) $count + 1, $window_seconds );
	return true;
}

/* ============================================ 7. Login attempt throttling
   wp-login.php is publicly reachable (normal, and needed). Combined with
   the username leak that used to exist, unlimited guesses were the real
   risk. Five failures per IP buys a 15-minute cooldown — enough to make
   brute-forcing impractical, short enough that a genuine mistyped password
   isn't a crisis. */

add_filter( 'authenticate', function ( $user, $username ) {
	if ( empty( $username ) ) { return $user; }
	// Scope the throttle to interactive wp-login.php sign-ins only.
	// Application Passwords authenticate over REST and are 24 characters of
	// generated entropy — infeasible to brute-force, and throttling them
	// would risk locking this site's own deploy tooling out of its API.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return $user; }
	$key   = 'tdt_login_fail_' . md5( tdt_client_ip() );
	$fails = (int) get_transient( $key );
	if ( $fails >= 5 ) {
		return new WP_Error(
			'tdt_too_many_attempts',
			'<strong>Too many failed sign-in attempts.</strong> Please wait 15 minutes and try again.'
		);
	}
	return $user;
}, 30, 2 );

add_action( 'wp_login_failed', function () {
	$key   = 'tdt_login_fail_' . md5( tdt_client_ip() );
	$fails = (int) get_transient( $key );
	set_transient( $key, $fails + 1, 15 * MINUTE_IN_SECONDS );
} );

add_action( 'wp_login', function () {
	// Clean slate on a genuine success so a user who fumbled their password
	// twice isn't carrying that against them.
	delete_transient( 'tdt_login_fail_' . md5( tdt_client_ip() ) );
} );

// Don't tell an attacker WHICH half they got right.
add_filter( 'login_errors', function () {
	return 'The username or password you entered is not correct.';
} );

/* ================================================ 8. Misc admin hardening */

// Block the in-dashboard plugin/theme file editor. If an admin account is
// ever phished, that editor is a direct route from "logged in" to "running
// arbitrary PHP on the server".
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// Application Passwords stay ON — the deploy tooling for this site depends
// on them. Noting it explicitly so a future hardening pass doesn't disable
// them without realising what breaks.

