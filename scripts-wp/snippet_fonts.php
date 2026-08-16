<?php
/**
 * Typeface hosting — Inter (text) and Space Grotesk (display).
 *
 * Both are self-hosted rather than loaded from Google. Two reasons: the site
 * makes no third-party requests on first paint, and fonts served from
 * fonts.gstatic.com are a consent question under GDPR that self-hosting simply
 * removes. Both faces are SIL Open Font Licence, so redistribution is fine.
 *
 * These are the *variable* latin subsets: one file per family covering every
 * weight, 69 KB combined, replacing 195 KB of DM Sans TTF the theme shipped.
 */
if ( ! defined( 'ABSPATH' ) ) { return; }

/* WordPress rejects .woff2 uploads by default. Allowed only for users who can
   already manage the site, so this widens nothing that matters. */
add_filter( 'upload_mimes', function ( $mimes ) {
	if ( current_user_can( 'manage_options' ) ) {
		$mimes['woff2'] = 'font/woff2';
	}
	return $mimes;
} );

/* WordPress also sniffs file contents and can disagree with the extension for
   font files, which makes the upload fail with a misleading error. */
add_filter( 'wp_check_filetype_and_ext', function ( $data, $file, $filename, $mimes ) {
	if ( preg_match( '/\.woff2$/i', $filename ) ) {
		$data['ext']  = 'woff2';
		$data['type'] = 'font/woff2';
	}
	return $data;
}, 10, 4 );

/* Fonts are render-critical: the browser cannot know it needs them until it has
   parsed the CSS *and* matched text, which costs a round trip mid-render.
   Preloading both moves that fetch to the start. crossorigin is required even
   same-origin — fonts are always fetched in CORS mode. */
add_action( 'wp_head', function () {
	foreach ( tdt_font_urls() as $url ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( $url )
		);
	}
}, 1 );

/**
 * Resolve the uploaded font URLs once and cache them. Looked up by filename so
 * the media IDs do not have to be hard-coded, and so a re-upload does not
 * silently break the site.
 */
function tdt_font_urls() {
	$cached = get_transient( 'tdt_font_urls' );
	if ( is_array( $cached ) && $cached ) { return $cached; }

	$found = array();
	foreach ( array( 'inter-var-latin', 'space-grotesk-var-latin' ) as $slug ) {
		$q = new WP_Query( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'name'           => $slug,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		if ( ! empty( $q->posts ) ) {
			$url = wp_get_attachment_url( $q->posts[0] );
			if ( $url ) { $found[ $slug ] = $url; }
		}
	}
	if ( $found ) { set_transient( 'tdt_font_urls', $found, DAY_IN_SECONDS ); }
	return $found;
}

/* Elementor's default kit enqueues Roboto and Roboto Slab from Google Fonts,
   every weight 100-900 plus italics. Nothing on this site uses either, and they
   are two render-blocking third-party requests before first paint. */
function tdt_drop_elementor_google_fonts() {
	/* Handles confirmed from the rendered markup: WordPress prints the id as
	   elementor-gf-roboto-css, so the handle is elementor-gf-roboto. */
	foreach ( array( 'elementor-gf-roboto', 'elementor-gf-robotoslab' ) as $handle ) {
		wp_dequeue_style( $handle );
		wp_deregister_style( $handle );
	}
}
/* Elementor registers these while rendering, which is after wp_enqueue_scripts
   on some templates, so wp_print_styles is the backstop that actually catches
   them on every page rather than most of them. */
add_action( 'wp_enqueue_scripts', 'tdt_drop_elementor_google_fonts', 100 );
add_action( 'wp_print_styles', 'tdt_drop_elementor_google_fonts', 100 );
