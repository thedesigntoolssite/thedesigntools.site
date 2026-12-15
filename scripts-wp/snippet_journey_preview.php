/**
 * Journey v2 — shared card renderer + stateless preview (NEW-journey_preview)
 *
 * Load AFTER snippet_journey_core.php and BEFORE snippets 329, 537 and the
 * TDT Admin plugin. Every feature is behind tdt_journey_flag('preview').
 * The server never fetches a remote URL and never writes to the database.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

/**
 * One renderer for the card shown in the form preview and the admin drawer.
 * Accepts only maker-supplied fields. Everything is escaped. The logo is a
 * client-side <img> from the validated host with an initial-letter fallback;
 * the server does no HTTP request (no SSRF).
 */
function tdt_journey_card_html( $data ) {
	$data  = is_array( $data ) ? $data : array();
	$name  = sanitize_text_field( (string) ( $data['tool_name'] ?? '' ) );
	$url   = esc_url_raw( (string) ( $data['tool_url'] ?? '' ) );
	$cat   = sanitize_text_field( (string) ( $data['tool_category'] ?? '' ) );
	$desc  = sanitize_textarea_field( (string) ( $data['tool_desc'] ?? '' ) );
	$price = sanitize_text_field( (string) ( $data['tool_price'] ?? '' ) );
	$why   = sanitize_textarea_field( (string) ( $data['tool_why'] ?? '' ) );
	$plats = isset( $data['platforms'] ) && is_array( $data['platforms'] ) ? array_map( 'sanitize_text_field', $data['platforms'] ) : array();
	if ( '' === $name ) { $name = 'Your tool'; }
	$safe_url  = function_exists( 'tdt_journey_allowed_url' ) ? tdt_journey_allowed_url( $url ) : ( 0 === strpos( $url, 'https://' ) || 0 === strpos( $url, 'http://' ) );
	$init      = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 );
	$labels    = array(
		'free' => 'Free', 'freemium' => 'Freemium', 'subscription' => 'Paid subscription',
		'one-time' => 'One-time purchase', 'quote' => 'Quote / custom',
	);
	$price_label = $labels[ $price ] ?? ( $price ?: 'Not stated yet' );

	$h  = '<article class="tdt-card tdt-journey-card">';
	$h .= '<div class="tdt-card__cover" aria-hidden="true">' . esc_html( $init ) . '</div>';
	$h .= '<div class="tdt-card__body"><h3 class="tdt-card__title">' . esc_html( $name ) . '</h3>';
	$h .= '<p class="tdt-card__desc">' . esc_html( $desc ?: 'Your short description appears here.' ) . '</p>';
	$h .= '<p class="tdt-card__meta">';
	$h .= '<span class="tdt-tag tdt-tag--mkv" title="A paid listing; it does not change our review">&#10003; Maker verified</span>';
	if ( $cat ) { $h .= ' <span class="tdt-tag">' . esc_html( str_replace( '-', ' ', $cat ) ) . '</span>'; }
	$h .= ' <span class="tdt-tag">' . esc_html( $price_label ) . '</span>';
	$h .= '</p>';
	if ( $safe_url ) {
		$h .= '<p><a class="tdt-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener nofollow">Visit ' . esc_html( $name ) . ' &rarr;</a></p>';
	} else {
		$h .= '<p><span class="tdt-form-hint">Your website link appears here once it is a valid http(s) address.</span></p>';
	}
	$h .= '<div class="tdt-glance"><span class="tdt-glance__title">At a glance</span><ul>';
	$h .= '<li><span>Model</span><b>' . esc_html( $price_label ) . '</b></li>';
	if ( $plats ) { $h .= '<li><span>Runs on</span><b>' . esc_html( implode( ', ', $plats ) ) . '</b></li>'; }
	$h .= '<li><span>Useful votes</span><b>0</b></li></ul></div>';
	$h .= '<div class="tdt-journey-card__disclosure"><strong>Maker Verified listing.</strong> The maker paid to be listed without waiting for our review queue. We wrote this page in our usual neutral format; the maker can ask for changes, and we check each one.</div>';
	$h .= '<h2>What it is for</h2><p>' . esc_html( $why ?: 'Our neutral write-up is added after payment. The text you provide in “Why it deserves a listing” is published here verbatim.' ) . '</p>';
	$h .= '<p class="tdt-form-hint">No drawbacks section is guaranteed on a paid page.</p>';
	$h .= '</div></article>';
	return $h;
}

add_action( 'rest_api_init', function () {
	if ( ! function_exists( 'tdt_journey_flag' ) || ! tdt_journey_flag( 'preview' ) ) { return; }
	register_rest_route( 'tdt-sub/v1', '/preview', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $request ) {
			if ( ! function_exists( 'tdt_journey_token_read' ) || ! function_exists( 'tdt_journey_rate_ok' ) ) {
				return new WP_Error( 'tdt_journey_off', 'Preview is unavailable.', array( 'status' => 503 ) );
			}
			$token = (string) $request->get_header( 'X-Journey-Token' );
			$data  = tdt_journey_token_read( $token, 'form' );
			if ( ! $data || ( $data['purpose'] ?? '' ) !== 'preview' ) {
				return new WP_Error( 'tdt_journey_token', 'Preview token is invalid or expired.', array( 'status' => 403 ) );
			}
			$ip = function_exists( 'tdt_journey_client_ip' ) ? tdt_journey_client_ip() : '';
			if ( ! tdt_journey_rate_ok( 'preview', 30, HOUR_IN_SECONDS, $ip ) ) {
				return new WP_Error( 'tdt_journey_rate', 'Too many previews. Please try again later.', array( 'status' => 429 ) );
			}
			$body = (array) $request->get_json_params();
			$allowed = array( 'tool_name', 'tool_url', 'tool_category', 'tool_desc', 'tool_price', 'tool_why', 'platforms' );
			$clean = array();
			foreach ( $allowed as $key ) { if ( array_key_exists( $key, $body ) ) { $clean[ $key ] = $body[ $key ]; } }
			if ( ! empty( $clean['tool_url'] ) && function_exists( 'tdt_journey_allowed_url' ) && ! tdt_journey_allowed_url( (string) $clean['tool_url'] ) ) {
				$clean['tool_url'] = '';
			}
			$response = rest_ensure_response( array( 'html' => tdt_journey_card_html( $clean ), 'label' => 'Preview, not live yet' ) );
			if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
				$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
				$response->header( 'X-Content-Type-Options', 'nosniff' );
			}
			return $response;
		},
	) );
} );
