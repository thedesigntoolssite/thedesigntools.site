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
		'suggest_disclosure' => 0,
		'agent_prompt'       => 0,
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

		// Suggest-page disclosure — plain and specific, no hype.
		'suggest_disclosure_title' => 'How this works',
		'suggest_step1'            => '1. Send a free suggestion. We check whether the tool fits our directory.',
		'suggest_step2'            => '2. We email the decision. A suggestion never creates a listing.',
		'suggest_step3'            => '3. If it fits, you can publish it yourself for a one-time ' . $price . ' with instant listing. We publish the page and email you the live link.',
		'suggest_now'              => 'Ready now? Publish your tool for ' . $price . ' (instant listing)',
		'suggest_now_help'         => 'Skip the fit check. The page is labelled as a paid Maker Verified listing; payment is what makes it live.',
		'suggest_success_extra'    => 'If approved, publishing is a one-time ' . $price . ' instant listing. This suggestion alone does not create a listing.',
		'suggest_publish_fields'   => 'Going straight to publishing? Add these now (optional)',
		'suggest_publish_hint'     => 'These are the fields the paid form asks for. Fill them once here and we will carry them over — nothing is paid or published by this suggestion.',
		'suggest_handoff_link'     => 'Publish this tool now for ' . $price . ' (details carried over) →',

		// Submit-page "coding agent" panel — free suggestion vs paid listing.
		'agent_panel_title'  => 'Use a coding agent (optional)',
		'agent_panel_intro'  => 'Paste this into your coding agent. It reads our instructions, drafts the submission and sends you a free suggestion you can review. If it is approved, we email you the link to review and pay ' . $price . ' to publish.',
		'agent_prompt'       => "Read https://thedesigntools.site/submit.md and GET https://thedesigntools.site/wp-json/tdt-sugg/v1/spec first.\n"
			. "Collect these fields about the tool: name, official URL, a specific description, an optional discipline slug, and the maker's email (required).\n"
			. "POST them as JSON to https://thedesigntools.site/wp-json/tdt-sugg/v1/submit and report the reference ID to me.\n"
			. "Explain both lanes clearly: this is a FREE suggestion — it only checks whether the tool fits our directory and creates NO listing. Publishing is a separate one-time " . $price . " instant listing done by the maker in a browser after approval. Never claim the tool is listed, and do not attempt a payment.\n",
		'agent_step1'        => '1. Copy the prompt below.',
		'agent_step2'        => '2. Paste it into your coding agent and give it the tool URL and your email.',
		'agent_step3'        => '3. Check your inbox: a free suggestion gets a fit decision; if approved, the email has the link to review and pay ' . $price . ' to publish.',
		'agent_note'         => 'A free suggestion only checks fit — it does not publish anything. Payment in the browser is what makes a page live. To publish now without waiting, use the form above.',
		'agent_compact_intro' => 'Prefer to let a coding agent draft the details? Copy the prompt and they will submit a free suggestion for you. If it fits, we email you the link to review and pay ' . $price . ' to publish.',
		'agent_button'        => 'Copy prompt for your agent',
		'agent_summary'       => 'How it works',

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

/** Short-lived tokens for checkout resume and the order tracker. */
function tdt_journey_resume_token( $sub_id ) {
	return tdt_journey_token( 'resume', array( 'id' => (int) $sub_id ), HOUR_IN_SECONDS );
}
function tdt_journey_status_token( $sub_id ) {
	return tdt_journey_token( 'status', array( 'id' => (int) $sub_id ), 2 * DAY_IN_SECONDS );
}

/**
 * Deterministic fit check. Cheapest first, no network write, no publish.
 * The LLM layer (when enabled and under its daily cap) can only soften a
 * pass into borderline — it can never emit "blocked".
 */
function tdt_journey_fit_check( $data, $allow_llm = false ) {
	$data   = is_array( $data ) ? $data : array();
	$name   = sanitize_text_field( (string) ( $data['tool_name'] ?? '' ) );
	$url    = esc_url_raw( (string) ( $data['tool_url'] ?? '' ) );
	$desc   = sanitize_textarea_field( (string) ( $data['tool_desc'] ?? '' ) );
	$reasons = array();
	if ( ! $name || ! $desc ) { $reasons[] = 'quality'; }
	if ( ! tdt_journey_allowed_url( $url ) ) { $reasons[] = 'untestable'; }
	if ( function_exists( 'tdt_subx_find_tools' ) && tdt_subx_find_tools( $name, $url, 1 ) ) { $reasons[] = 'duplicate'; }
	if ( $reasons ) {
		return array( 'outcome' => 'blocked', 'reasons' => array_values( array_unique( $reasons ) ) );
	}
	if ( $allow_llm && tdt_journey_flag( 'fit_check_llm' ) && function_exists( 'tdt_ca_llm' ) ) {
		$cap = max( 0, (int) get_option( 'tdt_journey_llm_cap', 20 ) );
		$key = 'tdt_journey_llm_day_' . gmdate( 'Ymd' );
		if ( (int) get_transient( $key ) < $cap ) {
			set_transient( $key, (int) get_transient( $key ) + 1, DAY_IN_SECONDS );
			$raw = tdt_ca_llm( 'Reply JSON only: {"fit":"yes|no","reason":""}', mb_substr( $desc, 0, 800 ) );
			$parsed = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
			if ( is_array( $parsed ) && 'no' === ( $parsed['fit'] ?? '' ) ) {
				return array( 'outcome' => 'borderline', 'reasons' => array( 'quality' ), 'advice' => 'Suggest it free first.' );
			}
		}
	}
	return array( 'outcome' => 'pass', 'reasons' => array() );
}

/** Expire stale approvals on the same daily suggestion cron. */
add_action( 'tdt_sugg_cron_event', function () {
	tdt_journey_expire_stale();
}, 5 );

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
			// A handoff token is issued to the person who just submitted (or
			// to an approved suggester). The token is signed and bound to the
			// suggestion id; pending is allowed only for this handoff path.
			if ( ! in_array( $state, array( 'pending', 'approved', 'converted' ), true ) ) {
				return new WP_Error( 'tdt_journey_token', tdt_journey_copy_line( 'prefill_unavailable' ), array( 'status' => 403 ) );
			}
			$get = function ( $key ) use ( $id ) { return (string) get_post_meta( $id, '_tdt_sg_' . $key, true ); };
			// Maker-supplied tool fields only. The suggester's email and name
			// are never returned, including on the "I use it" path.
			$out = array(
				'reference'      => tdt_journey_ref( $id ),
				'tool_name'      => $get( 'name' ),
				'tool_url'       => $get( 'url' ),
				'tool_category'  => $get( 'category' ),
				'tool_desc'      => $get( 'desc' ),
				'tool_price'     => $get( 'price' ),
				'tool_why'       => $get( 'why' ),
				'tool_starting_price' => $get( 'starting_price' ),
				'tool_free_plan' => $get( 'free_plan' ),
			);
			$platforms = get_post_meta( $id, '_tdt_sg_platforms', true );
			if ( is_string( $platforms ) ) {
				$decoded = json_decode( $platforms, true );
				$platforms = is_array( $decoded ) ? $decoded : array();
			}
			$out['tool_platforms'] = is_array( $platforms ) ? array_values( $platforms ) : array();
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

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt-sub/v1', '/fit-check', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $request ) {
			if ( ! tdt_journey_flag( 'fit_check' ) ) {
				return new WP_Error( 'tdt_journey_off', 'Not available.', array( 'status' => 404 ) );
			}
			$data = tdt_journey_token_read( (string) $request->get_header( 'X-Journey-Token' ), 'form' );
			if ( ! $data || ( $data['purpose'] ?? '' ) !== 'fit_check' ) {
				return new WP_Error( 'tdt_journey_token', 'Fit-check token is invalid or expired.', array( 'status' => 403 ) );
			}
			if ( ! tdt_journey_rate_ok( 'fit_check', 20, HOUR_IN_SECONDS, tdt_journey_client_ip() ) ) {
				return new WP_Error( 'tdt_journey_rate', 'Too many checks. Please try again later.', array( 'status' => 429 ) );
			}
			$body = (array) $request->get_json_params();
			$url  = esc_url_raw( (string) ( $body['tool_url'] ?? '' ) );
			$cache_key = 'tdt_journey_fit_' . md5( strtolower( $url ) );
			$cached = get_transient( $cache_key );
			if ( false !== $cached ) { return rest_ensure_response( $cached ); }
			$result = tdt_journey_fit_check( $body, true );
			set_transient( $cache_key, $result, 6 * HOUR_IN_SECONDS );
			return rest_ensure_response( $result );
		},
	) );

	register_rest_route( 'tdt-sub/v1', '/order-status', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $request ) {
			if ( ! tdt_journey_flag( 'status_tracker' ) ) {
				return new WP_Error( 'tdt_journey_off', 'Not available.', array( 'status' => 404 ) );
			}
			$data = tdt_journey_token_read( (string) $request->get_param( 'st' ), 'status' );
			if ( ! $data || empty( $data['id'] ) || 'tdt_submission' !== get_post_type( (int) $data['id'] ) ) {
				return new WP_Error( 'tdt_journey_token', 'Status link is invalid or expired.', array( 'status' => 403 ) );
			}
			if ( ! tdt_journey_rate_ok( 'order_status', 120, HOUR_IN_SECONDS, tdt_journey_client_ip() ) ) {
				return new WP_Error( 'tdt_journey_rate', 'Too many requests. Please try again later.', array( 'status' => 429 ) );
			}
			$id    = (int) $data['id'];
			$state = (string) get_post_meta( $id, '_tdt_sub_ia_state', true );
			$live  = (int) get_post_meta( $id, '_tdt_sub_created_post', true );
			$out   = array( 'state' => $state ?: 'awaiting_payment' );
			if ( 'live' === $state && $live ) { $out['live_url'] = get_permalink( $live ); }
			$response = rest_ensure_response( $out );
			if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
				$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			}
			return $response;
		},
	) );

	register_rest_route( 'tdt-sub/v1', '/resume', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $request ) {
			if ( ! tdt_journey_flag( 'status_tracker' ) ) {
				return new WP_Error( 'tdt_journey_off', 'Not available.', array( 'status' => 404 ) );
			}
			$data = tdt_journey_token_read( (string) $request->get_param( 'rt' ), 'resume' );
			if ( ! $data || empty( $data['id'] ) || 'tdt_submission' !== get_post_type( (int) $data['id'] ) ) {
				return new WP_Error( 'tdt_journey_token', 'Resume link is invalid or expired.', array( 'status' => 403 ) );
			}
			if ( 'awaiting_payment' !== (string) get_post_meta( (int) $data['id'], '_tdt_sub_ia_state', true ) ) {
				return new WP_Error( 'tdt_journey_state', 'This submission can no longer be resumed.', array( 'status' => 409 ) );
			}
			$id  = (int) $data['id'];
			$get = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, '_tdt_sub_' . $k, true ); };
			$response = rest_ensure_response( array(
				'tool_name' => $get( 'name' ), 'tool_url' => $get( 'url' ),
				'tool_category' => $get( 'category' ), 'tool_desc' => $get( 'desc' ),
				'tool_price' => $get( 'price' ), 'tool_why' => $get( 'why' ),
			) );
			if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
				$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			}
			return $response;
		},
	) );
} );
