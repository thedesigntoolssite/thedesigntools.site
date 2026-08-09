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

