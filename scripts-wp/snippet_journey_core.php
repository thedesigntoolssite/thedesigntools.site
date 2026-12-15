/**
 * Journey v2 — shared core (placeholder snippet NEW-journey_core)
 *
 * Load order: BEFORE snippets 568 (suggestions), 329 (tool rendering),
 * 414 (instant approval), 537 (bug reports), 395 (compare) and the
 * TDT Admin plugin. No output, no queries, no side effects at load time
 * except registering hooks/routes.
 *
 * Every feature is behind tdt_journey_flags(); all flags default OFF.
 * With all flags OFF this file changes nothing for visitors or staff.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_JOURNEY_DECISION_DAYS' ) ) { define( 'TDT_JOURNEY_DECISION_DAYS', 5 ); }
if ( ! defined( 'TDT_JOURNEY_EXPIRY_DAYS' ) )   { define( 'TDT_JOURNEY_EXPIRY_DAYS', 30 ); }
if ( ! defined( 'TDT_JOURNEY_RUN_CAP' ) )       { define( 'TDT_JOURNEY_RUN_CAP', 10 ); }
if ( ! defined( 'TDT_JOURNEY_TOKEN_TTL' ) )     { define( 'TDT_JOURNEY_TOKEN_TTL', 30 * MINUTE_IN_SECONDS ); }
if ( ! defined( 'TDT_JOURNEY_APPROVAL_TTL' ) )  { define( 'TDT_JOURNEY_APPROVAL_TTL', TDT_JOURNEY_EXPIRY_DAYS * DAY_IN_SECONDS ); }
if ( ! defined( 'TDT_JOURNEY_FLAG_OPTION' ) )   { define( 'TDT_JOURNEY_FLAG_OPTION', 'tdt_journey_flags' ); }

/** The independent kill switches. Adding a key here defaults it OFF. */
function tdt_journey_flags() {
	$defaults = array(
		'receipt_email'      => 0,
		'relationship_flow'  => 0,
		'signed_prefill'     => 0,
		'three_step_form'    => 0,
		'preview'            => 0,
		'fit_check'          => 0,
		'fit_check_llm'      => 0,
		'status_tracker'     => 0,
		'correction_links'   => 0,
		'pipeline'           => 0,
		'i18n_emails'        => 0,
	);
	$saved = (array) get_option( TDT_JOURNEY_FLAG_OPTION, array() );
	$out   = array();
	foreach ( $defaults as $key => $off ) {
		$out[ $key ] = empty( $saved[ $key ] ) ? 0 : 1;
	}
	return $out;
}

function tdt_journey_flag( $key ) {
	$flags = tdt_journey_flags();
	return ! empty( $flags[ $key ] );
}

/** One wording source for the decision promise. */
function tdt_journey_decision_text() {
	return 'typically within ' . (int) TDT_JOURNEY_DECISION_DAYS . ' days';
}

/** One wording source for the daily-run SLA warning shown in settings. */
function tdt_journey_backlog_warning( $pending, $run_cap = 0 ) {
	$cap = $run_cap ? (int) $run_cap : (int) TDT_JOURNEY_RUN_CAP;
	if ( (int) $pending <= $cap ) { return ''; }
	return sprintf(
		'There are %d suggestions waiting but one daily run clears at most %d. Some decisions will take longer than %d days.',
		(int) $pending, $cap, (int) TDT_JOURNEY_DECISION_DAYS
	);
}

/**
 * ALL new user-facing and email copy lives here. Mirrored verbatim in
 * docs/journey/COPY.md for editing. Never inline a new string elsewhere.
 */
function tdt_journey_copy() {
	$site  = 'The Design Tools';
	$days  = tdt_journey_decision_text();
	$price = function_exists( 'tdt_agent_mvp' ) ? tdt_agent_mvp() : '$1.99';
	return array(
		'relationship_label' => 'Your connection to this tool',
		'relationship_help'  => 'This decides how we write back. Pick the one that fits.',
		'relationship_maker' => "I make this tool",
		'relationship_iuse'  => "I use it",
		'relationship_agent' => "I'm suggesting for the maker",
		'relationship_unknown' => 'Not sure',

		'receipt_subject'    => 'We received your suggestion: {tool} ({ref})',
		'receipt_body'       => "Hi,\n\nWe received your suggestion for {tool}. Your reference is {ref}.\n\n"
			. "We check every suggestion against our curation standards and email the decision to the address you gave, {$days}. A suggestion is free and creates no listing.\n\n"
			. "Not you? Ignore this email.\n\n— {$site}\n",

		'success'            => 'Saved. Reference {ref}. Next: we check it against our curation standards, we email the decision to {email}, then an approved tool can be published from a prefilled form.',

		'approve_maker_subject' => 'Good news: {tool} fits ' . $site,
		'approve_maker_body'    => "Hi,\n\n{tool} fits {$site}. We would like to list it.\n\n"
			. "A suggestion does not create a listing. You can review the details we already have and publish for a one-time {$price} if you want to:\n{link}\n\n"
			. "Your page will be labelled as a paid Maker Verified listing, written by us in our neutral format, and may be published without a drawbacks section.\n\n"
			. "Not you? Ignore this email.\n\n— {$site}\n",

		'approve_agent_subject' => 'Good news: {tool} fits ' . $site,
		'approve_agent_body'    => "Hi,\n\nThe tool you suggested, {tool}, fits {$site}. You suggested it for the maker — please forward this to them.\n\n"
			. "A suggestion does not create a listing. The maker can review the details we already have and publish for a one-time {$price}:\n{link}\n\n"
			. "The page will be labelled as a paid Maker Verified listing, written by us in our neutral format, and may be published without a drawbacks section.\n\n"
			. "Not you? Ignore this email.\n\n— {$site}\n",

		'approve_iuse_subject'  => 'Your suggestion of {tool} fits ' . $site,
		'approve_iuse_body'     => "Hi,\n\nThe tool you suggested, {tool}, fits {$site}. You said you use it — thank you; this email is only the decision, and it does not create a listing or ask you to pay.\n\n"
			. "If you know the maker, you can send them the details we have so they can choose whether to publish:\n{link}\n\n"
			. "Not you? Ignore this email.\n\n— {$site}\n",

		'reject_subject'        => 'About your suggestion of {tool}',
		'reject_body'           => "Hi,\n\nThanks for suggesting {tool}. We are not going to take it further this time. {reason}\n\n"
			. "{change}\n\nA suggestion does not create a listing, and there is nothing to pay.\n\n"
			. "Not you? Ignore this email.\n\n— {$site}\n",

		'correction_reader'     => 'Spot something wrong? Submit a correction',
		'correction_mailto'     => 'Email us instead',
		'correction_maker'      => 'Are you the maker? Claim this page (free)',
		'prefill_unavailable'   => 'This link has expired or has already been used. You can still publish the tool from the public form.',
	);
}

function tdt_journey_copy_line( $key ) {
	$copy = tdt_journey_copy();
	return isset( $copy[ $key ] ) ? (string) $copy[ $key ] : '';
}

/** Fill {tool}, {ref}, {email}, {link}, {reason}, {change}. */
function tdt_journey_fill( $text, $args ) {
	$text = (string) $text;
	foreach ( array( 'tool', 'ref', 'email', 'link', 'reason', 'change' ) as $key ) {
		$text = str_replace( '{' . $key . '}', (string) ( $args[ $key ] ?? '' ), $text );
	}
	return $text;
}

/** Display-only reference. Never used as authorization. */
function tdt_journey_ref( $id ) {
	return 'TDT-S-' . strtoupper( substr( hash( 'sha256', (int) $id . '|' . wp_hash( 'tdt-journey-ref' ) ), 0, 6 ) );
}

/** Signed, purpose-bound, expiring token. No token is ever logged. */
function tdt_journey_token( $purpose, $payload = array(), $ttl = 0 ) {
	$ttl  = $ttl ? (int) $ttl : (int) TDT_JOURNEY_TOKEN_TTL;
	$data = array(
		'p' => (string) $purpose,
		'e' => time() + $ttl,
		'd' => is_array( $payload ) ? $payload : array(),
		'n' => function_exists( 'wp_generate_password' ) ? wp_generate_password( 10, false, false ) : (string) mt_rand(),
	);
	$json = function_exists( 'wp_json_encode' ) ? wp_json_encode( $data ) : json_encode( $data );
	$b64  = rtrim( strtr( base64_encode( (string) $json ), '+/', '-_' ), '=' );
	return $b64 . '.' . hash_hmac( 'sha256', $b64, (string) wp_hash( 'tdt-journey-token' ) );
}

/** Returns payload array or null on tamper, expiry or wrong purpose. */
function tdt_journey_token_read( $token, $purpose ) {
	if ( ! is_string( $token ) || 1 !== substr_count( $token, '.' ) ) { return null; }
	list( $b64, $sig ) = explode( '.', $token );
	$expected = hash_hmac( 'sha256', $b64, (string) wp_hash( 'tdt-journey-token' ) );
	if ( ! hash_equals( $expected, $sig ) ) { return null; }
	$json = base64_decode( strtr( $b64, '-_', '+/' ), true );
	if ( false === $json ) { return null; }
	$data = json_decode( $json, true );
	if ( ! is_array( $data ) || empty( $data['p'] ) || $data['p'] !== $purpose ) { return null; }
	if ( empty( $data['e'] ) || (int) $data['e'] < time() ) { return null; }
	return isset( $data['d'] ) && is_array( $data['d'] ) ? $data['d'] : array();
}

/** Per-IP and per-email rolling counters. Identity is hashed, never logged. */
function tdt_journey_rate_ok( $bucket, $limit, $window, $identity ) {
	$key = 'tdt_jrn_rl_' . md5( (string) $bucket . '|' . (string) $identity );
	$n   = (int) get_transient( $key );
	if ( $n >= (int) $limit ) { return false; }
	set_transient( $key, $n + 1, (int) $window );
	return true;
}

function tdt_journey_client_ip() {
	if ( function_exists( 'tdt_client_ip' ) ) { return (string) tdt_client_ip(); }
	return sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
}

function tdt_journey_email_ok( $email ) {
	$email = strtolower( (string) $email );
	if ( ! is_email( $email ) ) { return false; }
	return tdt_journey_rate_ok( 'receipt_email', 2, DAY_IN_SECONDS, $email );
}

/**
 * Reason codes and the single eligibility list used by fit check,
 * rejection emails and the public "What we list" panel.
 */
function tdt_journey_reasons() {
	return array(
		'duplicate'  => 'Already listed in the directory — nothing to add.',
		'offtopic'   => 'Outside what the directory covers: tools people use to design things.',
		'untestable' => 'We could not try it properly — unavailable, invite-only, or too early to judge.',
		'quality'    => 'It does not yet meet the bar we hold listings to, though that can change.',
	);
}

function tdt_journey_eligibility() {
	return array(
		'list' => array(
			'A real, working tool with a public website.',
			'A clear design use-case and a specific description.',
			'Pricing and platforms stated plainly.',
		),
		'dont_list' => array(
			'Tools already in the directory.',
			'Malware, spyware, cryptominers, pirated or cracked software.',
			'Adult content, gambling, essay mills, or anything unlawful.',
			'Link-building or marketing schemes with no product.',
			'Placeholder or dead websites.',
		),
	);
}

/** http(s) only; refuse IPs, localhost and internal ranges. No server fetch. */
function tdt_journey_allowed_url( $url ) {
	$parts = wp_parse_url( (string) $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) { return false; }
	if ( ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) { return false; }
	$host = strtolower( $parts['host'] );
	if ( 'localhost' === $host || substr( $host, -6 ) === '.local' || substr( $host, -5 ) === '.test' ) { return false; }
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) { return false; }
	if ( function_exists( 'inet_pton' ) ) {
		$packed = @inet_pton( $host );
		if ( false !== $packed && ( 4 === strlen( $packed ) || 16 === strlen( $packed ) ) ) { return false; }
	}
	$blocked = (array) get_option( 'tdt_journey_url_blocklist', array( '127.0.0.1', '0.0.0.0' ) );
	foreach ( $blocked as $bad ) {
		if ( $bad && false !== stripos( $host, (string) $bad ) ) { return false; }
	}
	return true;
}

/** Link a conversion without touching any other record. */
function tdt_journey_link_conversion( $suggestion_id, $submission_id ) {
	$suggestion_id = (int) $suggestion_id;
	$submission_id = (int) $submission_id;
	if ( ! $suggestion_id || ! $submission_id || 'tdt_suggestion' !== get_post_type( $suggestion_id ) ) { return false; }
	update_post_meta( $submission_id, '_tdt_sub_from_suggestion', $suggestion_id );
	update_post_meta( $suggestion_id, '_tdt_sg_converted_submission', $submission_id );
	update_post_meta( $suggestion_id, '_tdt_sg_state', 'converted' );
	update_post_meta( $suggestion_id, '_tdt_sg_converted_at', current_time( 'mysql' ) );
	return true;
}

/** Stale approvals expire — only for records that carry the v2 marker. */
function tdt_journey_expire_stale() {
	if ( ! tdt_journey_flag( 'signed_prefill' ) ) { return 0; }
	$ids = (array) get_posts( array(
		'post_type'      => 'tdt_suggestion',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => '_tdt_sg_journey_v2', 'compare' => 'EXISTS' ),
			array( 'key' => '_tdt_sg_state', 'value' => 'approved' ),
			array( 'key' => '_tdt_sg_decided_at', 'value' => gmdate( 'Y-m-d H:i:s', time() - TDT_JOURNEY_EXPIRY_DAYS * DAY_IN_SECONDS ), 'compare' => '<' ),
		),
	) );
	$n = 0;
	foreach ( $ids as $id ) {
		if ( get_post_meta( (int) $id, '_tdt_sg_converted_submission', true ) ) { continue; }
		update_post_meta( (int) $id, '_tdt_sg_state', 'expired' );
		$n++;
	}
	return $n;
}

/** Public token issuer for stateless preview/fit-check. Never cached. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt-sub/v1', '/form-token', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $request ) {
			$purpose = sanitize_key( (string) $request->get_param( 'purpose' ) );
			if ( ! in_array( $purpose, array( 'preview', 'fit_check' ), true ) ) {
				return new WP_Error( 'tdt_journey_purpose', 'Unknown token purpose.', array( 'status' => 400 ) );
			}
			if ( ! tdt_journey_rate_ok( 'form_token_' . $purpose, 60, HOUR_IN_SECONDS, tdt_journey_client_ip() ) ) {
				return new WP_Error( 'tdt_journey_rate', 'Too many requests. Please try again later.', array( 'status' => 429 ) );
			}
			$response = rest_ensure_response( array(
				'token'      => tdt_journey_token( 'form', array( 'purpose' => $purpose ), TDT_JOURNEY_TOKEN_TTL ),
				'expires_in' => (int) TDT_JOURNEY_TOKEN_TTL,
			) );
			if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
				$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			}
			return $response;
		},
	) );

	register_rest_route( 'tdt-sub/v1', '/prefill', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $request ) {
			if ( ! tdt_journey_flag( 'signed_prefill' ) ) {
				return new WP_Error( 'tdt_journey_off', 'Not available.', array( 'status' => 404 ) );
			}
			if ( ! tdt_journey_rate_ok( 'prefill', 30, HOUR_IN_SECONDS, tdt_journey_client_ip() ) ) {
				return new WP_Error( 'tdt_journey_rate', 'Too many requests. Please try again later.', array( 'status' => 429 ) );
			}
			$data = tdt_journey_token_read( (string) $request->get_param( 'sg' ), 'approval' );
			if ( ! $data || empty( $data['id'] ) ) {
				return new WP_Error( 'tdt_journey_token', tdt_journey_copy_line( 'prefill_unavailable' ), array( 'status' => 403 ) );
			}
			$id = (int) $data['id'];
			if ( 'tdt_suggestion' !== get_post_type( $id ) ) {
				return new WP_Error( 'tdt_journey_token', tdt_journey_copy_line( 'prefill_unavailable' ), array( 'status' => 403 ) );
			}
			$state = (string) get_post_meta( $id, '_tdt_sg_state', true );
			if ( ! in_array( $state, array( 'approved', 'converted' ), true ) ) {
				return new WP_Error( 'tdt_journey_token', tdt_journey_copy_line( 'prefill_unavailable' ), array( 'status' => 403 ) );
			}
			$get = function ( $key ) use ( $id ) { return (string) get_post_meta( $id, '_tdt_sg_' . $key, true ); };
			// Maker-supplied tool fields only. The suggester's email and name
			// are never returned, including on the "I use it" path.
			$out = array(
				'reference'    => tdt_journey_ref( $id ),
				'tool_name'    => $get( 'name' ),
				'tool_url'     => $get( 'url' ),
				'tool_category' => $get( 'category' ),
				'tool_desc'    => $get( 'desc' ),
			);
			if ( ! get_post_meta( $id, '_tdt_sg_opened_at', true ) ) {
				update_post_meta( $id, '_tdt_sg_opened_at', current_time( 'mysql' ) );
			}
			$response = rest_ensure_response( $out );
			if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
				$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			}
			return $response;
		},
	) );
} );
