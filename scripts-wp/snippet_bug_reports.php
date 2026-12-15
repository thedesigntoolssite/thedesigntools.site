
/**
 * Bugs reported — a one-tap report button on the strategic pages, account
 * area and submit forms, plus an admin section to read what arrives.
 *
 * Why (21 Oct 2026, owner request): the strategy pages (launch guides, for
 * makers, advertise, editorial policy, submit flows) are where the site's
 * thinking lives — and where a reader spots something wrong. Before this,
 * telling the owner meant finding an email address; most people simply left.
 *
 * What it does:
 *  1. Front end: a small floating "Report" button on an allowlist of the
 *     site's strategic surfaces (slug-matched, so translated variants like
 *     /en/... are covered by the base slug): the strategy pages (launch
 *     guides, for-makers, advertise, editorial policy, methodology), every
 *     submit form (tool / prompt / trend / designer / job), the contact and
 *     newsletter forms, /jobs/, and /account/ — so a signed-in member
 *     reaches it from Account settings too (owner request, 22 Oct 2026:
 *     "the report CTA must be available on strategic areas — user settings
 *     when logged in, and the forms"). On /account/ a "Something not
 *     working?" card is additionally injected under "Your details" in the
 *     settings tab; it is a MutationObserver no-op if that dashboard's
 *     markup ever changes (the floating button still covers the page).
 *     The button opens a three-field dialog — type (bug / feedback /
 *     strategy note), what happened, optional email — and posts to
 *     admin-ajax. No account, no CAPTCHA, no page leave.
 *  2. Admin: a private "Bugs reported" list (its own CPT) with a Status
 *     view filter (Open / Waiting on the reporter / Fixed / Dismissed),
 *     type and state columns, one-click state row actions, and bulk state
 *     changes. The TDT Dashboard's find box gains an entry, and the
 *     dashboard home shows a count line when reports are waiting.
 *
 * Safety (defence in depth — nothing trusts the client):
 *  1. Cross-site POST rejection — a request whose Sec-Fetch-Site is anything
 *     other than same-origin (or absent), or whose Origin host is not ours,
 *     is turned away before anything else runs. (Deliberately NOT a
 *     page-embedded nonce: LiteSpeed caches these pages for days, and a
 *     nonce in a cached page dies after 12–24h and would block every real
 *     reporter — proven by the advertise form's frozen nonce. Headers are
 *     never cached, so this check cannot go stale.)
 *  2. One-time signed dialog token (22 Oct 2026) — minted at SUBMIT time by
 *     an uncached admin-ajax round trip, never baked into a cached page:
 *     HMAC-SHA256 over (random nonce + issued-at + client IP) keyed with
 *     wp_salt('auth'), a 10-minute window on the SERVER clock only, IP-bound
 *     so a scraped token is useless elsewhere, and single-use (transient
 *     mark, best effort — a broken object cache degrades to the time window,
 *     never to reporting being down). Minting is itself origin-checked and
 *     rate-limited (20/hour/IP). A blind script that never fetched our
 *     dialog holds no token and is refused at the door — before the rate
 *     limiter, before validation, before the database.
 *  3. Honeypot field — silent drop, no error (bots that fill it learn nothing).
 *  4. Per-IP rate limits — two windows through the site's tdt_rate_limit_ok
 *     helper: 5 per hour (burst floods) and 15 per day (slow drips that
 *     would otherwise renew the hourly bucket all day).
 *  5. Turnstile — tdt_sub_turnstile_verify() when Cloudflare keys are set on
 *     the submissions Settings screen; a no-op today (keys off), activating
 *     with zero changes the moment keys are configured.
 *  6. Server-side validation that mirrors — never merely trusts — the client:
 *     whitelist kind, length caps (2000 chars; a bot posting 10MB is cut),
 *     is_email() only when an address is given, and the reported page must be
 *     a path on THIS site (an external URL can never be stored or linked).
 *     A message under 25 characters with no email address is refused — one
 *     line and no reply path is the shape of a script, not a person — and so
 *     is a message carrying more than two links (comment-spam payload; one
 *     or two links are fine, a reporter often pastes the broken URL).
 *  7. Duplicate suppression — identical report from the same IP within 10
 *     minutes answers success without storing a second copy (double-taps and
 *     naive retry loops leave one row).
 *  8. Bot signals are FLAGGED, never silently dropped (site convention): an
 *     empty/garbage user-agent, link-laden text, ALL-CAPS walls, long
 *     repeated-character runs and invisible (zero-width) characters each add
 *     a flag to the row, and a report claiming a page outside this site
 *     stores no link at all (the Signals column in the list shows every flag).
 *  9. Storage: private CPT (publicly_queryable false, absent from REST and
 *     search), state changes nonce + manage_options, every admin field
 *     escaped on output, reporter email and (for signed-in members) their
 *     user ID kept in post meta only.
 *
 * Mobile: the button is bottom-right, 44px tall, and lifts above the cookie
 * banner (#tdt-consent, z-index 99999) while that banner is visible, so the
 * two never cover each other. The dialog is a full-width bottom sheet under
 * 700px.
 *
 * Own snippet: a fatal here must never take down a strategy page — every
 * front-end print sits behind is_admin()/slug checks, and the admin screen
 * guards its helpers with function_exists().
 *
 * JS and markup print from wp_footer, never inline in content — the_content
 * filters rewrite bare `&&` inside script text (4-AI-HANDOFF gotcha 1).
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_BUG_CPT' ) ) { define( 'TDT_BUG_CPT', 'tdt_bug_report' ); }
/* Server-side caps — the client's maxlength is a courtesy, never a control. */
if ( ! defined( 'TDT_BUG_TEXT_MAX' ) )  { define( 'TDT_BUG_TEXT_MAX', 2000 ); }
if ( ! defined( 'TDT_BUG_EMAIL_MAX' ) ) { define( 'TDT_BUG_EMAIL_MAX', 100 ); }
/* Identical report + same IP inside this window = answered, not stored twice. */
if ( ! defined( 'TDT_BUG_DEDUP_TTL' ) ) { define( 'TDT_BUG_DEDUP_TTL', 600 ); }
/* The dialog token lives this long — issue → one click on "Send". Only the
   server clock measures it, so a cached page can never carry an expired one. */
if ( ! defined( 'TDT_BUG_TOK_TTL' ) ) { define( 'TDT_BUG_TOK_TTL', 600 ); }

/* Which pages get the button: the strategic surfaces — the original strategy
   pages plus, from 22 Oct 2026, the account area (a signed-in member's
   settings) and every form a visitor can submit. Base slugs —
   Polylang serves them as /en/<slug>/, /de/<slug>/ etc, so matching the
   trailing slug segment covers every locale without listing translations. */
function tdt_bug_pages() {
	return array(
		// Strategy pages (21 Oct 2026).
		'launch-your-design-tool',
		'launch-week',
		'product-hunt-alternative',
		'product-hunt-vs-thedesigntools',
		'sites-to-submit-your-tool',
		'figma-plugin-launch-checklist',
		'for-makers',
		'new-tools',
		'advertise',
		'editorial-policy',
		'methodology',
		// Submit forms.
		'submit-tool',
		'submit-prompt',
		'submit-trend',
		'submit-designer',
		'post-a-job',
		'contact',
		'newsletter',
		// The account area: settings, requests, preferences, sign-in trouble.
		'account',
		// Jobs board: search, the sign-in wall and its magic-link form.
		'jobs',
	);
}

function tdt_bug_on_allowed_page() {
	if ( is_admin() || is_feed() || is_404() ) { return false; }
	// Journey v2: tool pages use this same widget for free corrections.
	// Gated so a flag-off install behaves exactly as before.
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'correction_links' ) && is_singular( 'tool' ) ) { return true; }
	$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	if ( '' === $path ) { return false; }
	$segments = explode( '/', $path );
	$last     = end( $segments );
	return $last && in_array( $last, tdt_bug_pages(), true );
}

function tdt_bug_states() {
	return array(
		'open'      => 'Open',
		'waiting'   => 'Waiting on the reporter',
		'fixed'     => 'Fixed',
		'dismissed' => 'Dismissed',
	);
}

/* ============================================================== CPT ===== */

add_action( 'init', function () {
	register_post_type( TDT_BUG_CPT, array(
		'labels' => array(
			'name'          => 'Bugs reported',
			'singular_name' => 'Report',
			'menu_name'     => 'Bugs reported',
			'edit_item'     => 'Read report',
			'all_items'     => 'Bugs reported',
			'not_found'     => 'No reports yet.',
		),
		'public'             => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'menu_icon'          => 'dashicons-flag',
		// 29: submissions (340) sits at 27 and ad inquiries at 28 — the inbox
		// family clusters together instead of floating between unrelated items.
		'menu_position'      => 29,
		'capability_type'    => 'post',
		'capabilities'       => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'       => true,
		'supports'           => array( 'title', 'editor' ),
		'has_archive'        => false,
		'publicly_queryable' => false,
		'exclude_from_search' => true,
	) );
} );

/* The reporter's email never enters post_title/content — meta only, and the
   column below is the one place it is shown. */
function tdt_bug_store( array $d ) {
	$post_id = wp_insert_post( array(
		'post_type'   => TDT_BUG_CPT,
		'post_title'  => sanitize_text_field( $d['title'] ),
		// Full text also lands in post_content so the edit screen (and the
		// "Screen Options → Everything" view) can show it natively — the
		// list column only has room for a trimmed preview. The meta copy
		// below stays the source the column and filters read.
		'post_content' => wp_kses_post( (string) ( $d['detail'] ?? '' ) ),
		'post_status' => 'publish', // private CPT: "recorded", not public
	), true );
	if ( is_wp_error( $post_id ) || ! $post_id ) { return 0; }

	$fields = array( 'kind', 'page', 'detail', 'email', 'ip', 'ua', 'state', 'flags', 'consent_at', 'user_id' );
	foreach ( $fields as $key ) {
		if ( isset( $d[ $key ] ) ) {
			update_post_meta( $post_id, '_tdt_bug_' . $key, (string) $d[ $key ] );
		}
	}
	update_post_meta( $post_id, '_tdt_bug_state', $d['state'] ?: 'open' );
	return (int) $post_id;
}

/* ======================================================= ajax handler ==== */

/**
 * A POST that announces itself as anything but same-origin is not from our
 * own dialog. Checked before anything else so cross-site floods never reach
 * the rate limiter or the database. Headers, not page content — so this can
 * never go stale inside LiteSpeed's cache the way a page-embedded nonce does.
 *
 * Tightened 22 Oct 2026: only Sec-Fetch-Site "same-origin" (what our fetch()
 * sends) or an absent header (old browsers, curl — see below) pass; "cross-
 * site" AND "same-site" (a sibling subdomain — this site has none) are
 * refused.
 *
 * Fail-OPEN only when both signals are absent (curl, very old browsers):
 * creation here has no payoff for a CSRF attacker — the queue is private —
 * and the one-time token (layer 2) plus the honeypot and rate limits still
 * apply to those requests.
 */
function tdt_bug_origin_ok() {
	$site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$fetch     = strtolower( (string) ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '' ) );
	if ( '' !== $fetch && 'same-origin' !== $fetch ) { return false; }
	$origin = (string) ( $_SERVER['HTTP_ORIGIN'] ?? '' );
	if ( '' !== $origin ) {
		// 'null' (sandboxed iframe) and any foreign host are equally hostile.
		$host = (string) wp_parse_url( $origin, PHP_URL_HOST );
		if ( ! $host || 0 !== strcasecmp( $host, $site_host ) ) { return false; }
	}
	return true;
}

/* ============================================ one-time dialog token ====== */

/**
 * Why not a page nonce: LiteSpeed caches these pages for days, a nonce baked
 * into a cached page is shared by every visitor and dies after 12–24h (the
 * advertise form's frozen nonce proved that), and binding it to session or IP
 * at render time would vary the cache for nobody's benefit. So the token is
 * minted at SUBMIT time by an uncached admin-ajax round trip instead:
 *
 *   • HMAC-SHA256 over (random nonce | issued-at | client IP), keyed with
 *     wp_salt('auth') — self-validating, so a broken object cache can never
 *     lock reporting down (the single-use mark below is the best-effort part);
 *   • a 10-minute window measured on the SERVER clock only — issue → submit
 *     is one click, and neither page age nor the visitor's clock matters;
 *   • IP-bound: a token scraped off one connection is useless from another
 *     (mobile networks change IP — the client silently fetches a fresh one);
 *   • single-use: a transient mark refuses the same token twice (within the
 *     window; if transients fail, the time window alone still applies);
 *   • minting itself is origin-checked and rate-limited (20/hour/IP).
 *
 * Net effect: a blind script that never fetched our dialog holds no token and
 * dies at the door — before the rate limiter, before validation, before the
 * database. A bot that drives a real browser can fetch tokens too, but then
 * it is one round trip per attempt and layers 3–6 still cap what it can do.
 */
function tdt_bug_tok_ip() {
	return function_exists( 'tdt_client_ip' )
		? tdt_client_ip()
		: sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
}

function tdt_bug_tok_mac( $nonce, $iat, $ip ) {
	return hash_hmac( 'sha256', $nonce . '|' . $iat . '|' . $ip, wp_salt( 'auth' ) );
}

add_action( 'wp_ajax_tdt_submit_bug_token', 'tdt_issue_bug_token' );
add_action( 'wp_ajax_nopriv_tdt_submit_bug_token', 'tdt_issue_bug_token' );
function tdt_issue_bug_token() {
	if ( ! tdt_bug_origin_ok() ) {
		wp_send_json_error( 'This request did not come from this site.', 403 );
	}
	// Minting is cheaper than submitting, so it gets its own, larger bucket:
	// a person retrying a validation error never notices, a harvester does.
	if ( function_exists( 'tdt_rate_limit_ok' )
		&& ! tdt_rate_limit_ok( 'submit_bug_tok', 20, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( 'Too many attempts from this connection — please try again in a little while.', 429 );
	}
	$nonce = bin2hex( random_bytes( 8 ) );
	$iat   = (string) time();
	$ip    = tdt_bug_tok_ip();
	wp_send_json_success( array(
		'token' => $nonce . '.' . $iat . '.' . tdt_bug_tok_mac( $nonce, $iat, $ip ),
	) );
}

/** Verify (and consume) the token. False = no token, forged, foreign IP,
 *  expired, or already used — the caller answers with a coded error the
 *  client knows how to retry once with a brand-new token. */
function tdt_bug_token_check() {
	$raw = sanitize_text_field( wp_unslash( $_POST['tdt_bug_tok'] ?? '' ) );
	if ( ! preg_match( '#^([a-f0-9]{16})\.([0-9]{10})\.([a-f0-9]{64})$#', $raw, $m ) ) { return false; }
	$nonce = $m[1];
	$iat   = $m[2];
	if ( ! hash_equals( tdt_bug_tok_mac( $nonce, $iat, tdt_bug_tok_ip() ), $m[3] ) ) { return false; }
	$age = time() - (int) $iat;
	if ( $age < -5 || $age > TDT_BUG_TOK_TTL ) { return false; } // future-dated or stale
	$used = 'tdt_bug_toku_' . md5( $raw );
	if ( get_transient( $used ) ) { return false; } // single use
	set_transient( $used, 1, TDT_BUG_TOK_TTL );
	return true;
}

/**
 * Minimal user-agent sanity: a browser always sends one. Empty or sub-20-char
 * UAs are a bot signal — FLAGGED on the row for review, never blocked
 * (site convention: flag, don't drop — a blocked real person is invisible,
 * a flagged one is reviewable).
 */
function tdt_bug_ua_flags( $ua ) {
	$flags = array();
	$ua    = trim( (string) $ua );
	if ( '' === $ua ) {
		$flags[] = 'no user agent';
	} elseif ( strlen( $ua ) < 20 ) {
		$flags[] = 'suspicious user agent';
	}
	return $flags;
}

add_action( 'wp_ajax_tdt_submit_bug', 'tdt_handle_bug_submission' );
add_action( 'wp_ajax_nopriv_tdt_submit_bug', 'tdt_handle_bug_submission' );
function tdt_handle_bug_submission() {
	// 1. Cross-site POSTs stop here — before rate-limit bookkeeping, before
	//    validation, before anything touches the database.
	if ( ! tdt_bug_origin_ok() ) {
		wp_send_json_error( 'This request did not come from this site.', 403 );
	}
	// 2. Honeypot: silent drop (no error text — a bot learns nothing).
	if ( ! empty( $_POST['tdt_bug_hp'] ) ) {
		wp_send_json_error( 'Rejected', 400 );
	}
	// 3. One-time dialog token (22 Oct 2026): a blind script never fetched
	//    one and is refused HERE — before the rate limiter, the validators
	//    and the database. Coded so the real dialog can silently retry once
	//    with a fresh token (IP churn, a tab left open too long).
	if ( ! tdt_bug_token_check() ) {
		wp_send_json_error( array(
			'code'    => 'token',
			'message' => 'Your form session expired — sending it again.',
		), 403 );
	}
	// 4. Two per-IP windows, because they stop different attacks: hourly (5)
	//    kills burst floods; daily (15) kills slow drips that would otherwise
	//    renew the hourly bucket 24× a day. tdt_client_ip() trusts
	//    REMOTE_ADDR only (spoof-proof by design).
	if ( function_exists( 'tdt_rate_limit_ok' ) ) {
		if ( ! tdt_rate_limit_ok( 'submit_bug', 5, HOUR_IN_SECONDS )
			|| ! tdt_rate_limit_ok( 'submit_bug_day', 15, DAY_IN_SECONDS ) ) {
			wp_send_json_error( 'Too many reports from this connection — please try again later.', 429 );
		}
	}
	if ( ! function_exists( 'tdt_bug_store' ) ) {
		wp_send_json_error( 'Reporting is temporarily unavailable — please email hello@thedesigntools.site.', 503 );
	}
	// 5. Cloudflare Turnstile when keys are configured (no-op while unset) —
	//    the same helper the prompt form already verifies with.
	if ( function_exists( 'tdt_sub_turnstile_verify' )
		&& function_exists( 'tdt_sub_turnstile_enabled' )
		&& tdt_sub_turnstile_enabled()
		&& ! tdt_sub_turnstile_verify( sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) ) ) ) {
		wp_send_json_error( 'Please wait a moment and try again.', 400 );
	}

	// 6. Validation — mirrors the client, trusts none of it.
	$raw_text = (string) wp_unslash( $_POST['bug_text'] ?? '' );
	$kind     = sanitize_key( wp_unslash( $_POST['bug_kind'] ?? '' ) );
	$raw_page = (string) wp_unslash( $_POST['bug_page'] ?? '' );
	$email    = sanitize_email( wp_unslash( $_POST['bug_email'] ?? '' ) );
	$ip       = function_exists( 'tdt_client_ip' )
		? tdt_client_ip()
		: sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$ua       = sanitize_text_field( mb_substr( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 200 ) );

	$kind_labels = array(
		'bug'      => 'Bug — something is broken',
		'feedback' => 'Feedback — something feels wrong',
		'strategy' => 'Strategy note — idea for this page',
	);
	if ( ! isset( $kind_labels[ $kind ] ) ) {
		wp_send_json_error( 'Please choose what kind of report this is.', 400 );
	}
	// Length checked on the RAW input: sanitising first would let a 10MB
	// payload through the filter before anyone noticed. Client says 2000.
	if ( '' === $raw_text || mb_strlen( $raw_text ) > TDT_BUG_TEXT_MAX ) {
		wp_send_json_error( 'Please describe it in a sentence or two.', 400 );
	}
	$text = sanitize_textarea_field( $raw_text );
	if ( mb_strlen( $text ) < 12 ) {
		wp_send_json_error( 'Please describe it in a sentence or two (at least a dozen characters).', 400 );
	}
	if ( '' !== $email && ( ! is_email( $email ) || strlen( $email ) > TDT_BUG_EMAIL_MAX ) ) {
		wp_send_json_error( 'That email address does not look right.', 400 );
	}
	// A one-line message AND no way to reply is the shape of a script, not a
	// person: ask for a little more (or an address) instead of storing noise.
	// Real visitors who write one line usually want an answer anyway.
	if ( '' === $email && mb_strlen( $text ) < 25 ) {
		wp_send_json_error( 'A touch more detail helps — or leave your email so we can reply.', 400 );
	}
	// Link hygiene: a reporter often pastes the broken URL — one or two are
	// welcome. Three or more is comment-spam payload (a link drop), refused
	// with a friendly word instead of stored.
	$links = (int) preg_match_all( '#https?://|www\.[^\s]+#i', $text, $lm );
	if ( $links > 2 ) {
		wp_send_json_error( 'That is a lot of links — a report reads better in your own words (up to two links are fine).', 400 );
	}

	// 7. The reported page must be a PATH ON THIS SITE. An external URL is
	//    discarded rather than rejected (the client only ever sends ours) —
	//    a bot posting https://evil.example gets a normal "thank you" and
	//    stores a pathless row it can phish nobody with.
	$slug      = '';
	$page_path = '';
	$path      = (string) wp_parse_url( $raw_page, PHP_URL_PATH );
	if ( $path && ! preg_match( '#\.\.|[a-z]:#i', $path ) ) { // no traversal, no windows paths
		$page_host = (string) wp_parse_url( $raw_page, PHP_URL_HOST );
		$site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! $page_host || 0 === strcasecmp( $page_host, $site_host ) ) {
			$segs      = array_values( array_filter( explode( '/', trim( $path, '/' ) ), 'strlen' ) );
			$page_path = '/' . implode( '/', $segs ) . '/';
			$slug      = (string) end( $segs );
		}
	}

	// 8. Double-tap / retry-loop suppression: same IP + same content inside
	//    the window = the FIRST report already exists; answer success, store
	//    nothing new. (Queue hygiene — layer 4 already caps the rate.)
	$dedupe_key = 'tdt_bug_dd_' . substr( md5( $ip . '|' . $kind . '|' . $text ), 0, 24 );
	if ( get_transient( $dedupe_key ) ) {
		wp_send_json_success();
	}

	// Title: kind + the page path — the list reads "Bug — /en/for-makers/".
	$title = $kind_labels[ $kind ] . ( $slug ? ' — ' . $page_path : '' );

	// Signals for the row (flag, don't drop — a flagged report is reviewable,
	// a blocked one is invisible): UA sanity first, then the shape of the text.
	$flags   = tdt_bug_ua_flags( $ua );
	$letters = (int) preg_match_all( '/[A-Za-z]/', $text, $lm2 );
	$uppers  = (int) preg_match_all( '/[A-Z]/', $text, $lm3 );
	if ( $links ) {
		$flags[] = 'contains link(s)';
	}
	if ( $letters >= 20 && $uppers / $letters > 0.85 ) {
		$flags[] = 'mostly CAPS';
	}
	if ( preg_match( '/(.)\1{9,}/u', $text ) ) {
		$flags[] = 'repeated characters';
	}
	if ( preg_match( '/[\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}]/u', $text ) ) {
		$flags[] = 'invisible characters';
	}
	// Signed-in members attach their account: meta only (never the title or
	// content), shown in the Reporter column beside any email address.
	$uid = get_current_user_id();

	$id = tdt_bug_store( array(
		'title'      => $title,
		'kind'       => $kind,
		'page'       => $page_path,
		'detail'     => $text,
		'email'      => $email,
		'state'      => 'open',
		'flags'      => implode( ', ', $flags ),
		'ip'         => $ip,
		'ua'         => $ua,
		'user_id'    => $uid ? (string) $uid : '',
		'consent_at' => current_time( 'mysql' ),
	) );

	if ( ! $id ) {
		wp_send_json_error( 'We could not save that — please email hello@thedesigntools.site instead.', 500 );
	}
	set_transient( $dedupe_key, $id, TDT_BUG_DEDUP_TTL );
	wp_send_json_success();
}

/* ================================================ front-end (wp_footer) == */

add_action( 'wp_footer', function () {
	if ( is_admin() || ! tdt_bug_on_allowed_page() ) { return; }
	// Logged-in editors get the real admin link instead of the dialog.
	$is_ed = is_user_logged_in() && current_user_can( 'edit_posts' );
	$admin = $is_ed ? admin_url( 'edit.php?post_type=' . TDT_BUG_CPT ) : '';
	// Full URL of the page the report came from (path + query), built from
	// REQUEST_URI — $GLOBALS['wp']->request can be empty this late in the footer.
	$uri   = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$page  = home_url( '/' . ltrim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' ) );
	$qs    = (string) wp_parse_url( $uri, PHP_URL_QUERY );
	$page .= $qs ? '?' . $qs : '';
	// On the account area the settings tab also gets an inline card — the
	// owner asked for the CTA where a signed-in member actually looks.
	$segs       = explode( '/', trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' ) );
	$on_account = 'account' === (string) end( $segs );
	?>
<style id="tdt-bug-css">
.tdt-bug-fab{position:fixed;right:16px;bottom:16px;z-index:99990;display:inline-flex;align-items:center;gap:7px;
	min-height:44px;padding:10px 16px;border:1px solid var(--line,#E6E6E6);border-radius:999px;
	background:var(--paper,#fff);color:var(--ink-2,#3F3F42);font:inherit;font-size:13px;font-weight:650;
	box-shadow:0 6px 20px rgba(23,23,23,.14);cursor:pointer;text-decoration:none;
	transition:transform .18s ease, border-color .18s ease, color .18s ease}
.tdt-bug-fab:hover,.tdt-bug-fab:focus-visible{border-color:var(--accent,#2454FF);color:var(--accent,#2454FF);transform:translateY(-1px)}
.tdt-bug-fab svg{flex:0 0 auto}
/* Lift above the cookie banner while it is visible (z-index 99999). */
body.tdt-bug-consent .tdt-bug-fab{bottom:calc(16px + 150px)}
@media (max-width:699px){ body.tdt-bug-consent .tdt-bug-fab{bottom:calc(16px + 210px)} }
.tdt-bug-sheet{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;
	padding:16px;background:rgba(17,17,17,.5)}
.tdt-bug-sheet[hidden]{display:none}
.tdt-bug-card{width:100%;max-width:440px;max-height:calc(100dvh - 32px);overflow:auto;background:var(--paper,#fff);
	color:var(--ink,#171717);border:1px solid var(--line,#E6E6E6);border-radius:18px;padding:20px;
	box-shadow:0 24px 60px rgba(0,0,0,.3)}
.tdt-bug-card h2{margin:0 0 4px;font-size:18px;letter-spacing:-.01em}
.tdt-bug-card p.tdt-bug-lede{margin:0 0 16px;font-size:13.5px;line-height:1.5;color:var(--ink-2,#3F3F42)}
.tdt-bug-card label{display:block;font-size:13px;font-weight:650;margin:14px 0 6px}
.tdt-bug-card label .req{color:#B3261E}
.tdt-bug-card input[type=email],.tdt-bug-card textarea{width:100%;box-sizing:border-box;padding:11px 12px;
	border:1px solid var(--control-line,#8A8A94);border-radius:10px;background:var(--paper,#fff);
	color:var(--ink,#171717);font:inherit;font-size:16px /* 16px stops iOS from zooming */}
.tdt-bug-card textarea{min-height:96px;resize:vertical;line-height:1.5}
.tdt-bug-card input:focus-visible,.tdt-bug-card textarea:focus-visible,.tdt-bug-card .tdt-bug-opt:focus-within{
	outline:2px solid var(--accent,#2454FF);outline-offset:1px;border-color:var(--accent,#2454FF)}
.tdt-bug-opts{display:grid;gap:8px}
.tdt-bug-opt{display:flex;gap:10px;align-items:flex-start;padding:11px 12px;border:1px solid var(--line,#E6E6E6);
	border-radius:12px;cursor:pointer;font-size:13.5px;line-height:1.45;color:var(--ink-2,#3F3F42)}
.tdt-bug-opt:has(input:checked){border-color:var(--accent,#2454FF);background:color-mix(in srgb,var(--accent,#2454FF) 5%,transparent)}
.tdt-bug-opt input{margin:2px 0 0;accent-color:var(--accent,#2454FF);width:16px;height:16px;flex:0 0 auto}
.tdt-bug-opt b{color:var(--ink,#171717);font-weight:650}
.tdt-bug-actions{display:flex;gap:10px;margin-top:18px}
.tdt-bug-send{flex:1;min-height:46px;border:1px solid var(--solid,#171717);border-radius:999px;
	background:var(--solid,#171717);color:var(--solid-ink,#fff);font:inherit;font-size:14.5px;font-weight:650;cursor:pointer}
.tdt-bug-send:hover{background:var(--accent,#2454FF);border-color:var(--accent,#2454FF)}
.tdt-bug-send[disabled]{opacity:.6;pointer-events:none}
.tdt-bug-cancel{min-height:46px;padding:0 18px;border:1px solid var(--control-line,#8A8A94);border-radius:999px;
	background:transparent;color:var(--ink,#171717);font:inherit;font-size:14.5px;font-weight:600;cursor:pointer}
.tdt-bug-msg{margin:12px 0 0;font-size:13.5px;line-height:1.5}
.tdt-bug-msg.is-err{color:#B3261E}
.tdt-bug-msg.is-ok{color:#15803D}
.tdt-bug-done{text-align:center;padding:10px 4px}
.tdt-bug-done h3{margin:0 0 6px;font-size:17px}
.tdt-bug-done p{margin:0;font-size:13.5px;line-height:1.55;color:var(--ink-2,#3F3F42)}
.tdt-bug-hp{position:absolute;left:-9999px}
@media (max-width:699px){
	.tdt-bug-sheet{align-items:flex-end;padding:0}
	.tdt-bug-card{max-width:none;border-radius:20px 20px 0 0;border-bottom:0;max-height:88dvh;padding:20px 18px calc(20px + env(safe-area-inset-bottom))}
	.tdt-bug-fab{right:14px;bottom:calc(14px + env(safe-area-inset-bottom))}
}
@media (prefers-reduced-motion:reduce){ .tdt-bug-fab{transition:none} }
</style>

<button type="button" class="tdt-bug-fab" id="tdt-bug-fab" aria-haspopup="dialog" aria-controls="tdt-bug-sheet">
	<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
	Report
</button>

<div class="tdt-bug-sheet" id="tdt-bug-sheet" role="dialog" aria-modal="true" aria-labelledby="tdt-bug-title" hidden>
	<div class="tdt-bug-card">
		<form id="tdt-bug-form" novalidate>
			<h2 id="tdt-bug-title">Something off on this page?</h2>
			<p class="tdt-bug-lede">A bug, a feeling, or an idea — it goes straight to Diego. Two fields do it.</p>

			<label id="tdt-bug-kind-l">What kind? <span class="req">*</span></label>
			<div class="tdt-bug-opts" role="radiogroup" aria-labelledby="tdt-bug-kind-l">
				<label class="tdt-bug-opt"><input type="radio" name="bug_kind" value="bug" required><span><b>Bug</b> — something is broken or wrong</span></label>
				<label class="tdt-bug-opt"><input type="radio" name="bug_kind" value="feedback"><span><b>Feedback</b> — something feels off</span></label>
				<label class="tdt-bug-opt"><input type="radio" name="bug_kind" value="strategy"><span><b>Strategy note</b> — an idea for this page</span></label>
			</div>

			<label for="tdt-bug-text">What happened? <span class="req">*</span></label>
			<textarea id="tdt-bug-text" name="bug_text" required maxlength="2000" placeholder="In a sentence or two…"></textarea>

			<label for="tdt-bug-email">Your email <span class="tdt-bug-lede" style="display:inline;font-weight:400">(optional — only if you want a reply)</span></label>
			<input type="email" id="tdt-bug-email" name="bug_email" autocomplete="off" placeholder="you@example.com">

			<input type="text" name="tdt_bug_hp" class="tdt-bug-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<input type="hidden" name="bug_page" id="tdt-bug-page" value="<?php echo esc_attr( (string) ( $page ?? '' ) ); ?>">

			<?php
			// Cloudflare Turnstile — rendered only while keys are configured
			// on the submissions Settings screen (server verifies the same way).
			// Zero footprint today; turns on by itself if keys are ever added.
			if ( function_exists( 'tdt_sub_turnstile_enabled' ) && tdt_sub_turnstile_enabled() ) {
				$ts = function_exists( 'tdt_sub_settings' ) ? tdt_sub_settings() : array();
				?>
			<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( (string) ( $ts['turnstile_site_key'] ?? '' ) ); ?>" data-theme="auto" style="margin:12px 0 2px"></div>
			<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
				<?php
			}
			?>

			<p class="tdt-bug-msg" id="tdt-bug-msg" role="status" hidden></p>

			<div class="tdt-bug-actions">
				<button type="submit" class="tdt-bug-send" id="tdt-bug-send">Send report</button>
				<button type="button" class="tdt-bug-cancel" id="tdt-bug-cancel">Not now</button>
			</div>
		</form>
	</div>
</div>

<script>
(function () {
	var fab = document.getElementById('tdt-bug-fab');
	if (!fab) return;

	/* Lift the button above the cookie banner while that banner is on screen
	   (it is fixed at z-index 99999 — otherwise it would sit over the FAB).
	   Shared by BOTH branches: the dialog and the editors' admin link. */
	var consent = document.getElementById('tdt-consent');
	function syncConsent() {
		var visible = consent && !consent.hidden && consent.offsetParent !== null;
		document.body.classList.toggle('tdt-bug-consent', !!visible);
	}
	if (consent) {
		syncConsent();
		new MutationObserver(syncConsent).observe(consent, { attributes: true, attributeFilter: ['hidden'] });
		setInterval(syncConsent, 2000); // belt and braces if the banner is re-rendered
	}

	<?php if ( $on_account ) : ?>
	/* Account settings: an inline card right under "Your details" — the CTA
	   where a signed-in member actually looks (owner request, 22 Oct 2026).
	   The dashboard re-renders on every tab switch, so a small observer keeps
	   the card in place; if that markup ever changes, the guard turns this
	   into a silent no-op and the floating button still covers the page. */
	function placeAccountCard() {
		if (document.getElementById('tdt-bug-inline')) return;
		var heads = document.querySelectorAll('#tdt-dash h4');
		for (var i = 0; i < heads.length; i++) {
			if (!/your details/i.test(heads[i].textContent)) continue;
			var card = heads[i].closest('section');
			if (!card || !card.parentNode) return;
			var box = document.createElement('section');
			box.className = 'td-card';
			box.innerHTML = '<div class="td-head"><h4>Something not working?</h4></div>'
				+ '<p class="td-small td-muted">In your account, on a form, anywhere — tell us and it goes straight to Diego. '
				+ 'Reports from signed-in members arrive with your account attached, so we know where to reply.</p>'
				+ '<div class="td-row"><button class="td-btn" type="button" id="tdt-bug-inline">Report a bug or leave feedback</button></div>';
			card.parentNode.insertBefore(box, card.nextSibling);
			var b = document.getElementById('tdt-bug-inline');
			if (b) { b.addEventListener('click', function () { fab.click(); }); }
			return;
		}
	}
	var dash = document.getElementById('tdt-dash');
	if (dash) {
		placeAccountCard();
		new MutationObserver(placeAccountCard).observe(dash, { childList: true, subtree: true });
	}
	<?php endif; ?>

	<?php if ( $admin ) : ?>
	fab.addEventListener('click', function () { window.location.href = <?php echo wp_json_encode( $admin ); ?>; });
	<?php else : ?>
	var sheet = document.getElementById('tdt-bug-sheet');
	var form  = document.getElementById('tdt-bug-form');
	var msg   = document.getElementById('tdt-bug-msg');
	var btn   = document.getElementById('tdt-bug-send');
	var lastFocus = null;

	function openSheet() {
		lastFocus = document.activeElement;
		sheet.hidden = false;
		document.body.style.overflow = 'hidden';
		var first = sheet.querySelector('input[name=bug_kind]');
		if (first) first.focus();
	}
	function closeSheet() {
		sheet.hidden = true;
		document.body.style.overflow = '';
		msg.hidden = true; msg.className = 'tdt-bug-msg'; msg.textContent = '';
		btn.disabled = false; btn.textContent = 'Send report';
		if (lastFocus) lastFocus.focus();
	}
	fab.addEventListener('click', openSheet);
	/* Tool-page correction buttons open the same sheet. Delegated on the
	   document because the button is server-rendered by snippet 329. */
	document.addEventListener('click', function (e) {
		if (e.target && e.target.closest && e.target.closest('[data-tdt-bug-open]')) { openSheet(); }
	});
	/* Delegated on the FORM, not the button: a successful send rebuilds the
	   form's innerHTML, and a listener bound to the old button node would
	   die with it (Cancel only worked again via Esc after the first report). */
	form.addEventListener('click', function (e) { if (e.target && e.target.id === 'tdt-bug-cancel') closeSheet(); });
	sheet.addEventListener('click', function (e) { if (e.target === sheet) closeSheet(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !sheet.hidden) closeSheet(); });

	/* Mirror of the server's link rule so a link wall fails before the network. */
	function countLinks(s) { return (s.match(/https?:\/\/|www\./gi) || []).length; }

	var AJAX = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var retriedToken = false;

	function showError(text) {
		msg.hidden = false;
		msg.className = 'tdt-bug-msg is-err';
		msg.textContent = text;
		btn.disabled = false; btn.textContent = 'Send report';
	}
	/* One-time dialog token, minted fresh at every attempt from an uncached
	   admin-ajax endpoint — never baked into the (LiteSpeed-cached) page, so
	   it can never go stale. Single-use, IP-bound and 10-minute window. */
	function fetchToken() {
		return fetch(AJAX, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: 'action=tdt_submit_bug_token'
		}).then(function (r) { return r.json(); }).then(function (d) {
			return (d && d.success && d.data && typeof d.data.token === 'string') ? d.data.token : '';
		}).catch(function () { return ''; });
	}
	function sendReport() {
		fetchToken().then(function (tok) {
			if (!tok) {
				showError('Could not start a secure session — please try again, or email hello@thedesigntools.site.');
				return;
			}
			var body = new URLSearchParams();
			body.set('action', 'tdt_submit_bug');
			body.set('tdt_bug_tok', tok);
			var fd = new FormData(form);
			fd.forEach(function (v, k) { body.set(k, v); });

			fetch(AJAX, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			}).then(function (r) { return r.json(); }).then(function (d) {
				if (d && d.success) {
					retriedToken = false;
					form.innerHTML = '<div class="tdt-bug-done"><h3>Thank you — it\u2019s in the queue</h3>' +
						'<p>Diego reads every report by hand. If you left an email, you\u2019ll hear back.</p></div>';
					setTimeout(function () { closeSheet(); setTimeout(resetSheet, 350); }, 1900);
					return;
				}
				var data = (d && d.data && typeof d.data === 'object') ? d.data : null;
				/* Token expired / already used / connection changed IP: one
				   silent retry with a brand-new token, then trust the server. */
				if (data && data.code === 'token' && !retriedToken) {
					retriedToken = true;
					sendReport();
					return;
				}
				/* String guard: server errors are strings or {code,message}
				   here, but an unexpected object must never render as
				   "[object Object]". */
				var serverMsg = (typeof (d && d.data) === 'string') ? d.data
					: (data && typeof data.message === 'string' ? data.message : '');
				retriedToken = false;
				showError(serverMsg || 'Something went wrong — please try again.');
			}).catch(function () {
				retriedToken = false;
				showError('Network error — please try again.');
			});
		});
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (form.tdt_bug_hp.value) { closeSheet(); return; } // honeypot — silently drop
		var kind = form.querySelector('input[name=bug_kind]:checked');
		var text = form.bug_text.value.trim();
		msg.hidden = false;
		if (!kind) {
			msg.className = 'tdt-bug-msg is-err';
			msg.textContent = 'Please choose what kind of report this is.';
			return;
		}
		if (text.length < 12) {
			msg.className = 'tdt-bug-msg is-err';
			msg.textContent = 'Please describe it in a sentence or two (at least a dozen characters).';
			form.bug_text.focus();
			return;
		}
		var hasEmail = (form.bug_email && form.bug_email.value.trim().length > 3);
		if (!hasEmail && text.length < 25) {
			msg.className = 'tdt-bug-msg is-err';
			msg.textContent = 'A touch more detail helps — or leave your email so we can reply.';
			form.bug_text.focus();
			return;
		}
		if (countLinks(text) > 2) {
			msg.className = 'tdt-bug-msg is-err';
			msg.textContent = 'That is a lot of links — a report reads better in your own words (up to two links are fine).';
			form.bug_text.focus();
			return;
		}
		btn.disabled = true; btn.textContent = 'Sending…';
		msg.hidden = true;
		retriedToken = false;
		sendReport();
	});

	/* Rebuild the form after a successful send so "Report" can be used twice
	   in one visit. The original markup is cloned before it is replaced. */
	var pristine = form.cloneNode(true);
	function resetSheet() { form.innerHTML = pristine.innerHTML; }
	<?php endif; ?>
})();
</script>
	<?php
}, 99 );

/* ==================================================== admin: the list ==== */

/* Status views above the list — the state lives in meta, so core's status
   links (All/Published) do nothing useful here. Same pattern as 340. */
add_filter( 'views_edit-' . TDT_BUG_CPT, function ( $views ) {
	unset( $views['all'], $views['publish'] );
	$counts = array( 'open' => 0, 'waiting' => 0, 'fixed' => 0, 'dismissed' => 0 );
	$ids    = get_posts( array( 'post_type' => TDT_BUG_CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( (array) $ids as $pid ) {
		$s = get_post_meta( $pid, '_tdt_bug_state', true ) ?: 'open';
		if ( isset( $counts[ $s ] ) ) { $counts[ $s ]++; }
	}
	$base    = admin_url( 'edit.php?post_type=' . TDT_BUG_CPT );
	$current = sanitize_key( $_GET['tdt_bug_state'] ?? '' );
	$labels  = tdt_bug_states();
	$new     = array();
	$new['tdt_bug_all'] = sprintf(
		'<a href="%s"%s>All <span class="count">(%d)</span></a>',
		esc_url( $base ), $current ? '' : ' class="current"', array_sum( $counts )
	);
	foreach ( $labels as $key => $label ) {
		$new[ 'tdt_bug_' . $key ] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( add_query_arg( 'tdt_bug_state', $key, $base ) ),
			$current === $key ? ' class="current"' : '',
			esc_html( $label ),
			$counts[ $key ]
		);
	}
	return $new + $views;
} );

add_filter( 'restrict_manage_posts', function ( $post_type ) {
	if ( TDT_BUG_CPT !== $post_type ) { return; }
	$current = sanitize_key( $_GET['tdt_bug_kind'] ?? '' );
	$kinds = array( 'bug' => 'Bug', 'feedback' => 'Feedback', 'strategy' => 'Strategy note' );
	echo '<select name="tdt_bug_kind"><option value="">All types</option>';
	foreach ( $kinds as $key => $label ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
} );

add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || TDT_BUG_CPT !== $query->get( 'post_type' ) ) { return; }
	$meta_query = (array) $query->get( 'meta_query' );
	$state = sanitize_key( $_GET['tdt_bug_state'] ?? '' );
	if ( $state ) {
		$meta_query[] = array( 'key' => '_tdt_bug_state', 'value' => $state, 'compare' => '=' );
	}
	$kind = sanitize_key( $_GET['tdt_bug_kind'] ?? '' );
	if ( $kind ) {
		$meta_query[] = array( 'key' => '_tdt_bug_kind', 'value' => $kind, 'compare' => '=' );
	}
	if ( $meta_query ) { $query->set( 'meta_query', $meta_query ); }
} );

/* Columns: Type · State · Page · Reporter · Detail snippet · Received. */
add_filter( 'manage_' . TDT_BUG_CPT . '_posts_columns', function ( $cols ) {
	unset( $cols['date'] );
	return array(
		'cb'          => $cols['cb'] ?? '',
		'title'       => 'Report',
		'tdt_kind'    => 'Type',
		'tdt_state'   => 'State',
		'tdt_page'    => 'Page',
		'tdt_email'   => 'Reporter',
		'tdt_flags'   => 'Signals',
		'tdt_detail'  => 'What they said',
		'tdt_when'    => 'Received',
	);
} );

add_filter( 'manage_edit-' . TDT_BUG_CPT . '_sortable_columns', function ( $cols ) {
	$cols['tdt_when'] = 'date';
	return $cols;
} );

add_action( 'manage_' . TDT_BUG_CPT . '_posts_custom_column', function ( $col, $post_id ) {
	$kind   = (string) get_post_meta( $post_id, '_tdt_bug_kind', true );
	$state  = (string) get_post_meta( $post_id, '_tdt_bug_state', true ) ?: 'open';
	$page   = (string) get_post_meta( $post_id, '_tdt_bug_page', true );
	$email  = (string) get_post_meta( $post_id, '_tdt_bug_email', true );
	$uid    = (int) get_post_meta( $post_id, '_tdt_bug_user_id', true ); // signed-in reporter
	$detail = (string) get_post_meta( $post_id, '_tdt_bug_detail', true );
	$flags  = (string) get_post_meta( $post_id, '_tdt_bug_flags', true );
	$labels = tdt_bug_states();
	$colors = array( 'open' => '#B45309', 'waiting' => '#2454FF', 'fixed' => '#15803D', 'dismissed' => '#71717A' );

	switch ( $col ) {
		case 'tdt_kind':
			$map = array( 'bug' => 'Bug', 'feedback' => 'Feedback', 'strategy' => 'Strategy note' );
			echo esc_html( $map[ $kind ] ?? ucfirst( $kind ) );
			break;
		case 'tdt_state':
			printf(
				'<span style="font-weight:650;color:%s">%s</span>',
				esc_attr( $colors[ $state ] ?? '#71717A' ),
				esc_html( $labels[ $state ] ?? $state )
			);
			break;
		case 'tdt_page':
			if ( $page ) {
				printf( '<a href="%s" target="_blank" rel="noopener">%s ↗</a>', esc_url( $page ), esc_html( wp_parse_url( $page, PHP_URL_PATH ) ?: $page ) );
			} else {
				echo '—';
			}
			break;
		case 'tdt_email':
			if ( $email ) {
				printf( '<a href="mailto:%s">%s</a>', esc_attr( $email ), esc_html( $email ) );
			} elseif ( $uid ) {
				// Signed-in member with no address typed: their account IS the
				// reply path — show the name instead of a bare "no email".
				$u = get_userdata( $uid );
				printf(
					'<span style="color:#15803D" title="Signed-in member — account attached to this report">%s <span style="color:#71717A">(member)</span></span>',
					esc_html( $u ? $u->display_name : '#' . $uid )
				);
			} else {
				echo '<span style="color:#71717A">no email</span>';
			}
			break;
		case 'tdt_flags':
			if ( $flags ) {
				printf(
					'<span style="color:#B45309;font-weight:650" title="Automatic bot signals — review before acting">%s</span>',
					esc_html( $flags )
				);
			} else {
				echo '<span style="color:#71717A">—</span>';
			}
			break;
		case 'tdt_detail':
			echo esc_html( wp_trim_words( $detail, 40, '…' ) );
			break;
		case 'tdt_when':
			printf(
				'<span title="%s">%s</span>',
				esc_attr( get_the_date( 'Y-m-d H:i', $post_id ) ),
				esc_html( human_time_diff( (int) get_post_time( 'U', true, $post_id ) ) . ' ago' )
			);
			break;
	}
}, 10, 2 );

/* One-click state from the row (like 340's approve/deny links). */
function tdt_bug_state_links( $post_id, $state ) {
	$out = array();
	foreach ( tdt_bug_states() as $key => $label ) {
		if ( $key === $state ) { continue; }
		$out[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tdt_bug_state&id=' . (int) $post_id . '&state=' . $key ), 'tdt_bug_state_' . (int) $post_id ) ),
			esc_html( $label )
		);
	}
	return implode( ' · ', $out );
}

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( TDT_BUG_CPT !== $post->post_type ) { return $actions; }
	$state = get_post_meta( $post->ID, '_tdt_bug_state', true ) ?: 'open';
	$actions['tdt_state'] = tdt_bug_state_links( $post->ID, $state );
	unset( $actions['inline hide-if-no-js'], $actions['trash'] ); // trash = delete report; use Edit → Trash deliberately
	return $actions;
}, 10, 2 );

add_action( 'admin_post_tdt_bug_state', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_bug_state_' . absint( $_GET['id'] ?? 0 ) );
	$id    = absint( $_GET['id'] ?? 0 );
	$state = sanitize_key( wp_unslash( $_GET['state'] ?? '' ) );
	if ( ! $id || ! isset( tdt_bug_states()[ $state ] ) ) { wp_die( 'Unknown state — nothing changed.' ); }
	update_post_meta( $id, '_tdt_bug_state', $state );
	wp_safe_redirect( add_query_arg(
		array( 'post_type' => TDT_BUG_CPT, 'tdt_bug_notice' => 'state_' . $state ),
		admin_url( 'edit.php' )
	) );
	exit;
} );

/* Bulk state changes. */
add_filter( 'bulk_actions-edit-' . TDT_BUG_CPT, function ( $actions ) {
	$actions['tdt_state_open']      = 'Mark open';
	$actions['tdt_state_waiting']   = 'Mark waiting on the reporter';
	$actions['tdt_state_fixed']     = 'Mark fixed';
	$actions['tdt_state_dismissed'] = 'Dismiss';
	return $actions;
} );

add_filter( 'handle_bulk_actions-edit-' . TDT_BUG_CPT, function ( $redirect, $action, $post_ids ) {
	$state = preg_replace( '#^tdt_state_#', '', (string) $action );
	if ( ! isset( tdt_bug_states()[ $state ] ) ) { return $redirect; }
	if ( ! current_user_can( 'manage_options' ) ) { return $redirect; }
	$done = 0;
	foreach ( (array) $post_ids as $pid ) {
		$pid = absint( $pid );
		$p   = get_post( $pid );
		if ( ! $p || TDT_BUG_CPT !== $p->post_type ) { continue; }
		update_post_meta( $pid, '_tdt_bug_state', $state );
		$done++;
	}
	return add_query_arg( array( 'tdt_bug_bulk_state' => $state, 'tdt_bug_bulk_done' => $done ), $redirect );
}, 10, 3 );

add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || TDT_BUG_CPT !== ( $screen->post_type ?? '' ) ) { return; }

	if ( ! empty( $_GET['tdt_bug_state'] ) || ! empty( $_GET['tdt_bug_bulk_state'] ) ) {
		$state  = sanitize_key( wp_unslash( $_GET['tdt_bug_state'] ?? $_GET['tdt_bug_bulk_state'] ?? '' ) );
		$labels = tdt_bug_states();
		if ( isset( $labels[ $state ] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html( sprintf( 'Report marked as “%s”.', $labels[ $state ] ) )
			);
		}
	}
	if ( ! empty( $_GET['tdt_bug_bulk_done'] ) ) {
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html( sprintf( _n( '%d report updated.', '%d reports updated.', absint( $_GET['tdt_bug_bulk_done'] ) ), absint( $_GET['tdt_bug_bulk_done'] ) ) )
		);
	}
} );

/* ==================================================== TDT Dashboard ====== */

/* Find box entry — same registration shape as snippet 414/launch week. */
add_filter( 'tdt_dash_tasks', function ( $t ) {
	$row = array(
		'Bugs reported by visitors',
		admin_url( 'edit.php?post_type=' . TDT_BUG_CPT ),
		'bug report broken feedback strategy note reader problem issue flag form account',
		'What people hit on the strategy pages, forms and account area — mark each one open, fixed or dismissed',
	);
	if ( isset( $t['Inbox'] ) ) { $t['Inbox'][] = $row; } else { $t['Inbox'] = array( $row ); }
	return $t;
} );

/* Count line on the dashboard home while reports are waiting — plain text
   notice, no new markup inside 341's own render. */
add_action( 'admin_notices', function () {
	if ( empty( $_GET['page'] ) || 'tdt-dashboard' !== $_GET['page'] ) { return; }
	if ( ! current_user_can( 'edit_posts' ) || ! post_type_exists( TDT_BUG_CPT ) ) { return; }
	$ids = get_posts( array( 'post_type' => TDT_BUG_CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	$open = 0;
	foreach ( (array) $ids as $pid ) {
		$s = get_post_meta( $pid, '_tdt_bug_state', true ) ?: 'open';
		if ( 'open' === $s ) { $open++; }
	}
	if ( ! $open ) { return; }
	printf(
		'<div class="notice notice-info"><p><strong>%s</strong> %s <a href="%s">Bugs reported</a>.</p></div>',
		esc_html( sprintf( _n( '%d bug report', '%d bug reports', $open ), $open ) ),
		esc_html( 1 === $open ? 'is' : 'are' ) . ' waiting on the site —',
		esc_url( admin_url( 'edit.php?post_type=' . TDT_BUG_CPT . '&tdt_bug_state=open' ) )
	);
} );
