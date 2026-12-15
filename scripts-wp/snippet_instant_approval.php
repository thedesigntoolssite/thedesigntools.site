
/**
 * Instant tool listings — pay the one-time listing price, the page goes live automatically.
 *
 * Flow:
 *   1. Tick "instant listing" on the tool form -> JS posts to wp_ajax
 *      tdt_ia_submit (this file): the submission is stored (340's
 *      tdt_sub_store) and the visitor is sent to a Stripe Payment Link with
 *      client_reference_id = a one-time payment token.
 *   2. Stripe webhook (checkout.session.completed) verifies the token, marks
 *      the submission paid and schedules an async job.
 *   3. The job creates the draft (340's tdt_sub_process_decision), completes
 *      the page with neutral, professional copy (393's tdt_dwf_generate, plus a
 *      summary), and PUBLISHES it. No approval step.
 *   4. On publish the buyer is emailed the live link, told they can request
 *      changes, and given the sign-in address.
 *   5. Buyers sign in (one-time link or 6-digit code by email) at
 *      /manage-listing/ and can request changes to their own listing: at most
 *      3 per month per listing, each reviewed by the admin before it goes
 *      live, with a confirmation email on approval.
 *
 * Drawbacks are NOT required here (owner's decision, 18 Sep 2026): the AI
 * tries to write them (twice, the second time grounded in the tool's own
 * website), but a listing goes live either way. Gaps are only reported to the
 * admin by email. A publish that itself fails (draft could not be created) is
 * still flagged for a manual finish and the buyer is told.
 *
 * Own snippet, deployed independently of 329/340/393: a fatal here must never
 * take down the free submit form. Every reused function is function_exists()
 * guarded.
 *
 * Sign-in is a lightweight signed cookie (not a WordPress login): buyers get no
 * WordPress account and no capabilities. Google sign-in is not built: it needs
 * a Google OAuth client, see the note in the admin settings screen.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_IA_OPTION' ) ) { define( 'TDT_IA_OPTION', 'tdt_ia_settings' ); }
if ( ! defined( 'TDT_IA_PRICE_USD' ) ) {
	$tdt_ia_o = get_option( 'tdt_mk_settings', array() );
	define( 'TDT_IA_PRICE_USD', max( 1, (int) ( is_array( $tdt_ia_o ) && isset( $tdt_ia_o['verified_price'] ) ? $tdt_ia_o['verified_price'] : 5 ) ) );
}
const TDT_IA_LISTING_CENTS = 199;
const TDT_IA_LISTING_USD = '1.99';
if ( ! defined( 'TDT_IA_MONTHLY_LIMIT' ) ) { define( 'TDT_IA_MONTHLY_LIMIT', 3 ); }
if ( ! defined( 'TDT_IA_COOKIE' ) ) { define( 'TDT_IA_COOKIE', 'tdt_ia_sess' ); }

/* ============================================================ settings === */

function tdt_ia_settings() {
	return wp_parse_args( (array) get_option( TDT_IA_OPTION, array() ), array(
		'payment_link_url'      => '',
		'stripe_webhook_secret' => '',
	) );
}

/* Stripe mode. Payments only count when the saved secret key is a LIVE key. */
if ( ! function_exists( 'tdt_stripe_is_live' ) ) {
	function tdt_stripe_is_live() {
		$k = trim( (string) get_option( 'tdt_stripe_secret_key', '' ) );
		return 0 === strpos( $k, 'sk_live_' ) || 0 === strpos( $k, 'rk_live_' );
	}
}
if ( ! function_exists( 'tdt_stripe_accepts_test_events' ) ) {
	function tdt_stripe_accepts_test_events() {
		return ! empty( $GLOBALS['tdt_stripe_selftest'] ) || (bool) get_option( 'tdt_stripe_allow_test', 0 );
	}
}

function tdt_ia_link_is_test( $url ) { return false !== stripos( (string) $url, 'buy.stripe.com/test_' ); }

/**
 * Is the paid (Maker Verified) listing on sale right now? Only with a LIVE Stripe key:
 * a sandbox key would show buyers a "sandbox" checkout that cannot take real money. Admins
 * still see it, so the owner can test. Since 24 Sep 2026 the checkout is a Checkout Session
 * built here (price from settings), not a Payment Link, so no link is needed any more.
 */
function tdt_ia_sales_open() {
	if ( ! trim( (string) get_option( 'tdt_stripe_secret_key', '' ) ) ) { return false; }
	if ( current_user_can( 'manage_options' ) ) { return true; }
	return tdt_ia_public_on_sale();
}

/** The public answer (no admin override): used by the auto-reply (424) too. */
function tdt_ia_public_on_sale() {
	$o = get_option( 'tdt_mk_settings', array() );
	if ( is_array( $o ) && isset( $o['verified_on_sale'] ) && ! $o['verified_on_sale'] ) { return false; }
	return trim( (string) get_option( 'tdt_stripe_secret_key', '' ) ) && tdt_stripe_is_live();
}

/** Stripe Checkout Session for a paid listing. The token comes back as client_reference_id. */
function tdt_ia_create_session( $sub_id, $token, $email, $name ) {
	$key = trim( (string) get_option( 'tdt_stripe_secret_key', '' ) );
	if ( ! $key ) { return new WP_Error( 'no_key', 'Stripe is not connected.' ); }
	$success_url = home_url( '/submit-tool/' ) . '?paid=1&session_id={CHECKOUT_SESSION_ID}';
	$cancel_url  = home_url( '/submit-tool/' ) . '?instant=1';
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'status_tracker' ) && function_exists( 'tdt_journey_status_token' ) ) {
		$success_url .= '&st=' . rawurlencode( tdt_journey_status_token( (int) $sub_id ) );
		$cancel_url  .= '&rt=' . rawurlencode( tdt_journey_resume_token( (int) $sub_id ) );
	}
	$body = array(
		'mode' => 'payment', 'customer_email' => $email, 'client_reference_id' => $token, 'submit_type' => 'pay',
		'success_url' => $success_url,
		'cancel_url'  => $cancel_url,
		'expires_at'  => time() + 32 * MINUTE_IN_SECONDS,
		'line_items[0][quantity]' => 1,
		'line_items[0][price_data][currency]' => 'usd',
		'line_items[0][price_data][unit_amount]' => TDT_IA_LISTING_CENTS,
		'line_items[0][price_data][tax_behavior]' => 'inclusive',
		'line_items[0][price_data][product_data][name]' => 'Maker Verified listing: ' . mb_substr( wp_specialchars_decode( $name ), 0, 80 ),
		'line_items[0][price_data][product_data][tax_code]' => sanitize_text_field( (string) get_option( 'tdt_adv_tax_code', 'txcd_10000000' ) ),
		'line_items[0][price_data][product_data][description]' => 'Your tool page published within minutes with a Maker verified label (marked as paid). One-time payment, delivered at once.',
		'payment_intent_data[description]' => 'Maker Verified listing: ' . mb_substr( wp_specialchars_decode( $name ), 0, 80 ),
		'metadata[tdt_ia]' => '1', 'metadata[sub_id]' => (string) (int) $sub_id,
	);
	$r = wp_remote_post( 'https://api.stripe.com/v1/checkout/sessions', array( 'timeout' => 25, 'headers' => array( 'Authorization' => 'Bearer ' . $key ), 'body' => $body ) );
	if ( is_wp_error( $r ) ) { return $r; }
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $j ) ) { return new WP_Error( 'bad_stripe', 'Unreadable answer from Stripe.' ); }
	if ( ! empty( $j['error'] ) ) { return new WP_Error( 'stripe_error', (string) ( $j['error']['message'] ?? 'Stripe error' ) ); }
	return $j;
}

/** Tool pages bought through the paid fast track carry this flag, so they can say so. */
function tdt_ia_is_instant_tool( $tool_id ) {
	return (bool) get_post_meta( (int) $tool_id, '_tdt_instant_listing', true );
}

/* One-time backfill of that flag for listings published before it existed. */
add_action( 'init', function () {
	if ( get_option( 'tdt_ia_tool_flag_v1' ) ) { return; }
	update_option( 'tdt_ia_tool_flag_v1', 1, false );
	$ids = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_tdt_sub_instant', 'value' => '1' ), array( 'key' => '_tdt_sub_ia_paid', 'compare' => 'EXISTS' ) ) ) );
	foreach ( (array) $ids as $sid ) {
		$tid = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
		if ( $tid ) { update_post_meta( $tid, '_tdt_instant_listing', 1 ); }
	}
}, 99 );

/**
 * Start a paid listing that was bought as part of another order (the advertising checkout's
 * "add a paid listing" option or the Launch package). Same pipeline as a paid Payment Link purchase,
 * minus the token: the payment is already confirmed by the caller. Returns the submission id.
 */
function tdt_ia_start_paid_listing( $a ) {
	if ( ! function_exists( 'tdt_sub_store' ) ) { return 0; }
	$sub_id = tdt_sub_store( array(
		'kind' => 'tool', 'name' => sanitize_text_field( $a['name'] ?? '' ), 'url' => esc_url_raw( $a['url'] ?? '' ),
		'category' => sanitize_title( $a['category'] ?? '' ), 'desc' => sanitize_textarea_field( $a['desc'] ?? '' ),
		'price' => sanitize_text_field( $a['price'] ?? '' ), 'why' => sanitize_textarea_field( $a['why'] ?? '' ),
		'email' => sanitize_email( $a['email'] ?? '' ), 'consent_at' => current_time( 'mysql' ),
	) );
	if ( ! $sub_id ) { return 0; }
	update_post_meta( $sub_id, '_tdt_sub_instant', '1' );
	update_post_meta( $sub_id, '_tdt_sub_ia_paid', time() );
	update_post_meta( $sub_id, '_tdt_sub_ia_stripe_session_id', sanitize_text_field( $a['session'] ?? '' ) );
	update_post_meta( $sub_id, '_tdt_sub_ia_withdrawal_consent_at', current_time( 'mysql' ) );
	update_post_meta( $sub_id, '_tdt_sub_ia_state', 'draft_pending' );
	wp_schedule_single_event( time(), 'tdt_ia_generate_draft', array( (int) $sub_id ) );
	if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	return (int) $sub_id;
}

function tdt_ia_notify_email() {
	return function_exists( 'tdt_sub_settings' ) ? tdt_sub_settings()['notify_email'] : 'hello@thedesigntools.site';
}

function tdt_ia_manage_url() {
	return home_url( '/manage-listing/' );
}

function tdt_ia_send( $to, $subject, $body ) {
	if ( function_exists( 'tdt_sub_send' ) ) { return (string) tdt_sub_send( $to, $subject, $body, tdt_ia_notify_email() ); }
	return wp_mail( $to, $subject, $body ) ? 'wp_mail' : '';
}

function tdt_ia_log_mail( $sub_id, $what, $email, $subject, $via ) {
	if ( function_exists( 'tdt_sub_log_mail' ) ) {
		tdt_sub_log_mail( array( 'post_id' => $sub_id, 'decision' => $what, 'email' => $email, 'subject' => $subject, 'sent' => '' !== $via, 'via' => $via ) );
	}
}

function tdt_ia_nocache() {
	do_action( 'litespeed_control_set_nocache', 'tdt instant listing portal, always live' );
	nocache_headers();
}

/* ================================================================ tokens == */

function tdt_ia_new_token() {
	return wp_generate_password( 32, false );
}

function tdt_ia_find_submission_by_pay_token( $token ) {
	if ( ! $token ) { return 0; }
	$ids = get_posts( array(
		'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
		'meta_key' => '_tdt_sub_ia_pay_token_hash', 'meta_value' => wp_hash( $token ),
	) );
	return $ids ? (int) $ids[0] : 0;
}

/* =========================================================== 1. the form == */
/* The checkbox is injected client-side (same trick as the "already listed"
   hint in snippet_submission_helpers.php); the free path's own handler
   (tdt_handle_tool_submission in snippet_ui.php) is untouched. */

add_action( 'wp_footer', function () {
	if ( ! is_page( 'submit-tool' ) && false === has_shortcode( get_post()->post_content ?? '', 'submit_tool_form' ) ) { return; }
	$s = tdt_ia_settings();
	if ( ! tdt_ia_sales_open() ) { // not configured, or Stripe still in sandbox mode: don't offer what can't be paid for
		echo '<script>(function(){var f=document.getElementById("tdt-submit-form");if(f){var n=document.createElement("p");n.textContent="Checkout is temporarily unavailable. Please come back later.";f.replaceWith(n);}})();</script>';
		return;
	}
	$label = 'Continue to payment ($' . TDT_IA_LISTING_USD . ')';
	?>
<script id="tdt-ia-js">
(function () {
	var form = document.getElementById( 'tdt-submit-form' );
	if ( ! form ) { return; }
	var LABEL = <?php echo wp_json_encode( $label ); ?>;
	var submitBtn = form.querySelector( '.tdt-form-submit' );
	var terms = form.querySelector( '#tsf-terms' );
	var email = form.querySelector( '[name="submitter_email"]' );
	if ( email ) { email.required = true; }
	if ( submitBtn ) { submitBtn.textContent = LABEL; }
	var note = form.querySelector( '.tdt-form-note' );
	if ( note ) { note.textContent = 'Pay once through Stripe. We publish automatically and email you the live link.'; }

	/* Capture phase, registered after snippet 391's validator (priority 30;
	   this one attaches at 31) so required-field checks still run first. */
	document.addEventListener( 'submit', function ( e ) {
		if ( e.target !== form ) { return; }
		e.preventDefault();
		e.stopImmediatePropagation();
		if ( ! terms || ! terms.reportValidity() ) { return; }

		var msg = document.getElementById( 'tdt-form-msg' );
		var btn = form.querySelector( '.tdt-form-submit' );
		if ( email && ! email.value.trim() ) {
			msg.hidden = false;
			msg.className = 'tdt-form-msg tdt-form-msg--err';
			msg.textContent = 'Please add your email: your live link and receipt go there.';
			email.focus();
			return;
		}
		btn.disabled = true; btn.textContent = 'Redirecting to payment…';

		var body = new URLSearchParams();
		body.set( 'action', 'tdt_ia_submit' );
		new FormData( form ).forEach( function ( v, k ) { body.set( k, v ); } );
		<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'i18n_emails' ) && function_exists( 'tdt_journey_lang_param' ) ) : ?>
		body.set( 'lang', <?php echo wp_json_encode( tdt_journey_lang_param() ); ?> );
		<?php endif; ?>

		fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		} ).then( function ( r ) { return r.json(); } ).then( function ( d ) {
			if ( d && d.success && d.data && d.data.redirect_url ) {
				window.location = d.data.redirect_url;
				return;
			}
			msg.hidden = false;
			msg.className = 'tdt-form-msg tdt-form-msg--err';
			msg.textContent = ( d && d.data && d.data.message ) ? d.data.message : 'Something went wrong. Please try again.';
			btn.disabled = false; btn.textContent = LABEL;
		} ).catch( function () {
			msg.hidden = false;
			msg.className = 'tdt-form-msg tdt-form-msg--err';
			msg.textContent = 'Network error. Please try again.';
			btn.disabled = false; btn.textContent = LABEL;
		} );
	}, true );
})();
</script>
	<?php
}, 31 );

/* Stripe sends buyers back to /submit-tool/?paid=1. */
/** Ask Stripe whether a checkout session was paid. true | false | null (could not tell). */
function tdt_ia_session_is_paid( $sid ) {
	$sid = (string) $sid;
	if ( ! preg_match( '/^cs_(test|live)_[A-Za-z0-9_]{10,}$/', $sid ) ) { return null; }
	$key = trim( (string) get_option( 'tdt_stripe_secret_key', '' ) );
	if ( ! $key ) { return null; }
	$r = wp_remote_get( 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode( $sid ), array( 'timeout' => 8, 'headers' => array( 'Authorization' => 'Bearer ' . $key ) ) );
	if ( is_wp_error( $r ) ) { return null; }
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $j ) || empty( $j['id'] ) ) { return null; }
	return 'paid' === ( $j['payment_status'] ?? '' );
}

add_action( 'wp_footer', function () {
	if ( ! is_page( 'submit-tool' ) ) { return; }

	// Journey v2: status tracker replaces the static ?paid=1 banner.
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'status_tracker' ) && ! empty( $_GET['st'] ) ) {
		$st = sanitize_text_field( wp_unslash( $_GET['st'] ) ); // phpcs:ignore
		?>
	<div class="tdt-status" id="tdt-status" role="status" aria-live="polite">
		<h3>Your listing</h3>
		<ol class="tdt-status__steps">
			<li data-state="paid">Payment confirmed</li>
			<li data-state="writing">Writing your listing</li>
			<li data-state="live">Live</li>
		</ol>
		<p class="tdt-status__msg" id="tdt-status-msg">Checking your order…</p>
		<div class="tdt-status__actions" id="tdt-status-actions" hidden></div>
	</div>
	<script>
	(function () {
		var root = document.getElementById('tdt-status');
		var msg = document.getElementById('tdt-status-msg');
		var actions = document.getElementById('tdt-status-actions');
		var url = <?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/order-status' ) ) ); ?> + '?st=' + encodeURIComponent(<?php echo wp_json_encode( $st ); ?>);
		var waited = 0;
		var delays = [2000, 4000, 8000, 16000, 30000, 30000, 30000, 30000, 30000, 30000];
		function step(state) {
			var names = { awaiting_payment: 'paid', checkout_failed: 'paid', draft_pending: 'writing', needs_manual_draft: 'writing', paid: 'paid', live: 'live' };
			var at = names[state] || 'paid';
			Array.prototype.forEach.call(root.querySelectorAll('.tdt-status__steps li'), function (li) {
				var order = { paid: 0, writing: 1, live: 2 };
				li.classList.toggle('is-done', order[li.dataset.state] <= order[at]);
			});
		}
		function poll(i) {
			if (i >= delays.length || waited > 600000) {
				msg.textContent = 'We are still working on it. We will email you the live link.';
				return;
			}
			waited += delays[i];
			setTimeout(function () {
				fetch(url, { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
					if (!d) { poll(i + 1); return; }
					step(d.state);
					if ('live' === d.state && d.live_url) {
						msg.textContent = 'Your page is live.';
						actions.hidden = false;
						actions.innerHTML = '<a href="' + d.live_url + '">View your live page</a>'
							+ '<a href="/manage-listing/">Manage listing</a>'
							+ '<a href="' + d.live_url + '">Get a badge for your site</a>'
							+ '<a href="/launch-week/">Launch Week</a>';
						if (root.querySelector('form')) { root.querySelector('form').hidden = true; }
						return;
					}
					msg.textContent = 'draft_pending' === d.state ? 'We are writing your listing.' : 'Payment confirmed. We are preparing your listing.';
					poll(i + 1);
				}).catch(function () { poll(i + 1); });
			}, delays[i]);
		}
		poll(0);
	})();
	</script>
	<style>
	.tdt-status{max-width:680px;margin:24px 0;padding:20px;border:1px solid var(--line,#E6E6E6);border-radius:14px;background:var(--paper,#fff)}
	.tdt-status__steps{display:flex;gap:18px;flex-wrap:wrap;padding:0;margin:0 0 12px;list-style:none;font-size:14px;color:var(--sub,#71717A)}
	.tdt-status__steps li.is-done{color:var(--ok,#2f7d5b);font-weight:650}
	.tdt-status__actions{display:flex;gap:14px;flex-wrap:wrap;margin-top:12px}
	</style>
	<?php
		return;
	}

	if ( empty( $_GET['paid'] ) ) { return; }
	$paid = tdt_ia_session_is_paid( sanitize_text_field( wp_unslash( $_GET['session_id'] ?? '' ) ) ); // phpcs:ignore
	$head = true === $paid ? 'Payment received' : 'Thank you';
	$body = true === $paid
		? 'Your listing is being written and published now. Check your email in a few minutes for the link to your live page.'
		: 'If your payment went through, your listing is being written and published now, and we email you the live link within a few minutes. Nothing after 30 minutes? Write to hello@thedesigntools.site.';
	?>
<script>
(function () {
	var form = document.getElementById( 'tdt-submit-form' );
	if ( ! form ) { return; }
	var n = document.createElement( 'div' );
	n.className = 'tdt-success';
	n.setAttribute( 'role', 'status' );
	// Same animated check as the free submission's success card (329's CSS).
	n.innerHTML = <?php echo wp_json_encode( '<svg class="tdt-success__mark" viewBox="0 0 52 52" aria-hidden="true"><circle class="tdt-success__circle" cx="26" cy="26" r="24" fill="none"/><path class="tdt-success__check" fill="none" d="M15 27l7.5 7.5L37 20"/></svg><div class="tdt-success__body"><h3>' . esc_html( $head ) . '</h3><p>' . esc_html( $body ) . '</p></div>' ); ?>;
	form.hidden = true;
	form.insertAdjacentElement( 'beforebegin', n );
	document.querySelectorAll( '.tdt-hero__lede, .tdt-form-intro, .tdt-pill--live' ).forEach( function ( el ) { el.style.display = 'none'; } );
})();
</script>
	<?php
}, 32 );

add_filter( 'rest_pre_dispatch', static function ( $result, $server, $request ) {
	$route = strtolower( untrailingslashit( $request->get_route() ) );
	if ( ! in_array( $route, array( '/tdt-agent/v1/submit', '/tdt-agent/v1/spec' ), true ) ) { return $result; }
	return new WP_REST_Response( array( 'message' => 'Direct agent publication is disabled — tool publication requires the one-time $1.99 USD payment. Free route: suggest the tool (name, url, desc, email required); approved suggestions get the paid-listing link by email.',
		'suggestion_page' => home_url( '/suggest-tool/' ),
		'suggestion_spec' => rest_url( 'tdt-sugg/v1/spec' ),
		'suggestion_submit' => rest_url( 'tdt-sugg/v1/submit' ),
		'checkout_page' => home_url( '/submit-tool/' ), 'amount_cents' => 199, 'currency' => 'usd' ),
		'/tdt-agent/v1/submit' === $route ? 402 : 200 );
}, 10, 3 );

foreach ( array( 'wp_ajax_tdt_submit_tool', 'wp_ajax_nopriv_tdt_submit_tool' ) as $legacy_action ) {
	add_action( $legacy_action, static function () {
		wp_send_json_error( 'Tool submission requires a $1.99 payment. Reload the submission page to continue.', 402 );
	}, -100 );
}

add_action( 'wp_ajax_tdt_ia_submit', 'tdt_ia_handle_submit' );
add_action( 'wp_ajax_nopriv_tdt_ia_submit', 'tdt_ia_handle_submit' );
function tdt_ia_handle_submit() {
	if ( ! function_exists( 'tdt_sub_store' ) ) {
		wp_send_json_error( array( 'message' => 'Instant listings are temporarily unavailable. Please try again later.' ), 503 );
	}
	if ( ! empty( $_POST['tsf_hp'] ) ) { wp_send_json_error( array( 'message' => 'Rejected' ), 400 ); }
	if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'submit_tool_instant', 6, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => 'Too many submissions from this connection. Please try again later.' ), 429 );
	}
	$s = tdt_ia_settings();
	if ( ! tdt_ia_sales_open() ) {
		wp_send_json_error( array( 'message' => 'Instant listings are paused for a short while. Please write to hello@thedesigntools.site.' ), 503 );
	}

	$name  = sanitize_text_field( wp_unslash( $_POST['tool_name'] ?? '' ) );
	$url   = esc_url_raw( wp_unslash( $_POST['tool_url'] ?? '' ) );
	$cat   = sanitize_text_field( wp_unslash( $_POST['tool_category'] ?? '' ) );
	$desc  = sanitize_textarea_field( wp_unslash( $_POST['tool_desc'] ?? '' ) );
	$price = sanitize_text_field( wp_unslash( $_POST['tool_price'] ?? '' ) );
	$why   = sanitize_textarea_field( wp_unslash( $_POST['tool_why'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['submitter_email'] ?? '' ) );

	if ( ! $name || ! $url || ! $cat || ! $desc || ! $price || ! $why ) {
		wp_send_json_error( array( 'message' => 'Please fill in all the required fields.' ), 400 );
	}
	if ( empty( $_POST['tsf_terms'] ) ) {
		wp_send_json_error( array( 'message' => 'Please confirm the submission terms before sending.' ), 400 );
	}
	if ( ! $email || ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => 'An email address is required for the instant listing: it is where we send your live link.' ), 400 );
	}
	// Journey v2 fit check: server-side, authoritative. An approved
	// suggestion token skips this check; nothing from the client is trusted.
	$sg_ok = false;
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'fit_check' ) && ! empty( $_POST['sg'] ) && function_exists( 'tdt_journey_token_read' ) ) {
		$sgd = tdt_journey_token_read( sanitize_text_field( wp_unslash( $_POST['sg'] ) ), 'approval' );
		if ( is_array( $sgd ) && ! empty( $sgd['id'] ) && in_array( (string) get_post_meta( (int) $sgd['id'], '_tdt_sg_state', true ), array( 'approved', 'converted' ), true ) ) {
			$sg_ok = true;
		}
	}
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'fit_check' ) && ! $sg_ok && function_exists( 'tdt_journey_fit_check' ) ) {
		$fit = tdt_journey_fit_check( array( 'tool_name' => $name, 'tool_url' => $url, 'tool_desc' => $desc ), true );
		if ( 'blocked' === ( $fit['outcome'] ?? '' ) ) {
			$rc = function_exists( 'tdt_journey_reasons' ) ? tdt_journey_reasons() : array();
			$why = isset( $fit['reasons'][0], $rc[ $fit['reasons'][0] ] ) ? $rc[ $fit['reasons'][0] ] : 'It does not meet our listing criteria yet.';
			wp_send_json_error( array( 'message' => 'We would not list this tool yet: ' . $why . ' You can suggest it free first at /suggest-tool/.' ), 400 );
		}
	}
	// Don't take money for a tool that is already in the directory.
	if ( function_exists( 'tdt_subx_find_tools' ) ) {
		$dups = tdt_subx_find_tools( $name, $url, 1 );
		if ( $dups ) {
			wp_send_json_error( array( 'message' => 'This tool is already in the directory (' . $dups[0]['title'] . '). If its listing is wrong or out of date, email hello@thedesigntools.site.' ), 400 );
		}
	}

	$sub_id = tdt_sub_store( array(
		'awaiting_payment' => true, 'kind' => 'tool', 'name' => $name, 'url' => $url, 'category' => $cat, 'desc' => $desc, 'price' => $price, 'why' => $why, 'email' => $email,
		'ip' => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
		'ua' => sanitize_text_field( mb_substr( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 200 ) ),
		'consent_at' => current_time( 'mysql' ),
	) );
	if ( ! $sub_id ) {
		wp_send_json_error( array( 'message' => 'Could not record the submission. Please try again.' ), 500 );
	}
	// Journey v2 lineage: an approved suggestion may accompany the form.
	// The token is only a linkage hint — never an authorization or a price
	// bypass. No meta is written when the feature flag is off.
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'signed_prefill' ) && function_exists( 'tdt_journey_token_read' ) && ! empty( $_POST['sg'] ) ) {
		$sg = tdt_journey_token_read( sanitize_text_field( wp_unslash( $_POST['sg'] ) ), 'approval' );
		if ( is_array( $sg ) && ! empty( $sg['id'] ) && function_exists( 'tdt_journey_link_conversion' ) ) {
			tdt_journey_link_conversion( (int) $sg['id'], $sub_id );
		}
	}
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'i18n_emails' ) && function_exists( 'tdt_journey_lang_store' ) ) {
		tdt_journey_lang_store( $sub_id, 'submission', (string) wp_unslash( $_POST['lang'] ?? '' ) );
	}
	update_post_meta( $sub_id, '_tdt_sub_instant', '1' );
	update_post_meta( $sub_id, '_tdt_sub_ia_state', 'awaiting_payment' );
	update_post_meta( $sub_id, '_tdt_sub_ia_terms_version', '2026-11-23' );
	update_post_meta( $sub_id, '_tdt_sub_ia_expected_cents', TDT_IA_LISTING_CENTS );
	update_post_meta( $sub_id, '_tdt_sub_ia_withdrawal_consent_at', current_time( 'mysql' ) );

	$token = tdt_ia_new_token();
	update_post_meta( $sub_id, '_tdt_sub_ia_pay_token_hash', wp_hash( $token ) );
	update_post_meta( $sub_id, '_tdt_sub_ia_pay_token_expiry', time() + DAY_IN_SECONDS ); // informational only: a PAID session is never refused for being late

	$sess = tdt_ia_create_session( $sub_id, $token, $email, $name );
	if ( is_wp_error( $sess ) || empty( $sess['url'] ) ) {
		update_post_meta( $sub_id, '_tdt_sub_ia_state', 'checkout_failed' );
		update_post_meta( $sub_id, '_tdt_sub_ia_error', is_wp_error( $sess ) ? $sess->get_error_message() : 'no checkout address' );
		wp_send_json_error( array( 'message' => 'We could not open the payment page just now. Please try again in a minute or write to hello@thedesigntools.site.' ), 502 );
	}
	update_post_meta( $sub_id, '_tdt_sub_ia_checkout_session', sanitize_text_field( $sess['id'] ?? '' ) );
	wp_send_json_success( array( 'redirect_url' => $sess['url'] ) );
}

/* ============================================================ 2. webhook == */
/* Stripe's documented manual HMAC check, same as snippet_vendor_accounts.php,
   copied so this snippet deploys independently. */

function tdt_ia_stripe_verify_sig( $payload, $sig_header, $secret ) {
	if ( ! $sig_header || ! $secret ) { return false; }
	$parts = array();
	foreach ( explode( ',', $sig_header ) as $part ) {
		$kv = array_pad( explode( '=', trim( $part ), 2 ), 2, '' );
		$parts[ $kv[0] ][] = $kv[1];
	}
	$timestamp = isset( $parts['t'][0] ) ? $parts['t'][0] : '';
	$sigs      = isset( $parts['v1'] ) ? $parts['v1'] : array();
	if ( ! $timestamp || ! $sigs ) { return false; }
	if ( abs( time() - (int) $timestamp ) > 5 * MINUTE_IN_SECONDS ) { return false; } // replay guard
	$expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
	foreach ( $sigs as $sig ) {
		if ( hash_equals( $expected, (string) $sig ) ) { return true; }
	}
	return false;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt-sub/v1', '/instant-stripe-webhook', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', // authenticated by the Stripe signature
		'callback' => 'tdt_ia_stripe_webhook',
	) );
} );

function tdt_ia_stripe_webhook( $req ) {
	$s = tdt_ia_settings();
	$payload = $req->get_body();
	if ( ! tdt_ia_stripe_verify_sig( $payload, $req->get_header( 'stripe-signature' ), $s['stripe_webhook_secret'] ) ) {
		return new WP_Error( 'bad_signature', 'Signature verification failed.', array( 'status' => 400 ) );
	}
	$event = json_decode( $payload, true );
	if ( ! is_array( $event ) || empty( $event['type'] ) ) {
		return new WP_Error( 'bad_payload', 'Could not parse event.', array( 'status' => 400 ) );
	}
	if ( ! in_array( $event['type'], array( 'checkout.session.completed', 'checkout.session.async_payment_succeeded' ), true ) ) {
		return array( 'ok' => true, 'skipped' => 'not a completed checkout' );
	}
	$object     = isset( $event['data']['object'] ) ? $event['data']['object'] : array();
	/* This endpoint receives EVERY checkout on the account (ads, designer profiles, Maker Hub).
	   Only paid-listing checkouts are ours: built here (metadata.tdt_ia) or the old Payment Link.
	   Before 24 Sep 2026 every ad sale would have emailed a false "PAID listing with no
	   submission attached" alarm. */
	if ( empty( $object['metadata']['tdt_ia'] ) && empty( $object['payment_link'] ) ) {
		return array( 'ok' => true, 'skipped' => 'not a paid-listing checkout' );
	}
	if ( empty( $event['livemode'] ) && ! tdt_stripe_accepts_test_events() ) {
		if ( function_exists( 'tdt_stripe_refused_test_event' ) ) { tdt_stripe_refused_test_event( 'Maker Verified listing', $object ); }
		return array( 'ok' => true, 'ignored' => 'test-mode event' );
	}
	$ps = isset( $object['payment_status'] ) ? (string) $object['payment_status'] : '';
	if ( 'paid' !== $ps ) { return array( 'ok' => true, 'skipped' => 'payment not arrived yet' ); }
	$token      = isset( $object['client_reference_id'] ) ? (string) $object['client_reference_id'] : '';
	$session_id = isset( $object['id'] ) ? (string) $object['id'] : '';
	$sub_id     = tdt_ia_find_submission_by_pay_token( $token );
	if ( ! $sub_id ) {
		// Money taken but nothing to attach it to (token already used, or a payment made straight on
		// the Payment Link). Never drop that silently: the owner must finish it or refund it.
		$already = $session_id ? get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_tdt_sub_ia_stripe_session_id', 'meta_value' => $session_id ) ) : array();
		if ( $already ) { return tdt_ia_publish_confirmed( (int) $already[0] ); }
		$em = (string) ( $object['customer_details']['email'] ?? ( $object['customer_email'] ?? '' ) );
		tdt_ia_send( tdt_ia_notify_email(), 'PAID Maker Verified listing with no submission attached',
			"Stripe took a $" . TDT_IA_LISTING_USD . " instant-listing payment that does not match any submission form.\n\n"
			. "Session: {$session_id}\nBuyer email: {$em}\n\nWrite to the buyer to get the tool details and publish it by hand, or refund it in Stripe.\n" );
		return array( 'ok' => true, 'skipped' => 'no matching submission; owner emailed' );
	}
	$expected = (int) get_post_meta( $sub_id, '_tdt_sub_ia_expected_cents', true );
	if ( $expected && ( $expected !== ( $object['amount_total'] ?? null )
		|| 'usd' !== ( $object['currency'] ?? '' ) || 'payment' !== ( $object['mode'] ?? '' )
		|| (string) $sub_id !== ( $object['metadata']['sub_id'] ?? '' )
		|| ! $session_id || $session_id !== get_post_meta( $sub_id, '_tdt_sub_ia_checkout_session', true ) ) ) {
		return new WP_Error( 'checkout_mismatch', 'Checkout does not match the submission.', array( 'status' => 409 ) );
	}
	$already = (string) get_post_meta( $sub_id, '_tdt_sub_ia_stripe_session_id', true );
	if ( $already && $already === $session_id ) { return tdt_ia_publish_confirmed( $sub_id ); }

	update_post_meta( $sub_id, '_tdt_sub_ia_paid', time() );
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'status_tracker' ) ) {
		update_post_meta( $sub_id, '_tdt_sub_paid_at', time() );
	}
	update_post_meta( $sub_id, '_tdt_sub_ia_stripe_session_id', $session_id );
	update_post_meta( $sub_id, '_tdt_sub_ia_state', 'draft_pending' );
	delete_post_meta( $sub_id, '_tdt_sub_ia_pay_token_hash' ); // one-time use
	delete_post_meta( $sub_id, '_tdt_sub_ia_pay_token_expiry' );

	return tdt_ia_publish_confirmed( $sub_id );
}

function tdt_ia_publish_confirmed( $sub_id ) {
	if ( 'live' === get_post_meta( $sub_id, '_tdt_sub_ia_state', true ) ) {
		return array( 'ok' => true, 'skipped' => 'already processed' );
	}
	if ( 'needs_manual_draft' === get_post_meta( $sub_id, '_tdt_sub_ia_state', true ) ) {
		update_post_meta( $sub_id, '_tdt_sub_ia_state', 'draft_pending' );
	}
	tdt_ia_generate_draft_run( $sub_id );
	if ( 'live' !== get_post_meta( $sub_id, '_tdt_sub_ia_state', true ) ) {
		return new WP_Error( 'publication_pending', 'Publication needs another attempt.', array( 'status' => 503 ) );
	}
	return array( 'ok' => true );
}

/* ================================================ 3. write + publish (async) == */

add_action( 'tdt_ia_generate_draft', 'tdt_ia_generate_draft_run' );
function tdt_ia_generate_draft_run( $sub_id ) {
	$sub_id = (int) $sub_id;
	if ( 'draft_pending' !== get_post_meta( $sub_id, '_tdt_sub_ia_state', true ) ) { return; }

	$lock = 'tdt_ia_publish_lock_' . $sub_id;
	$token = tdt_sub_acquire_live_lock( $lock, 600 );
	if ( ! $token ) { return; }
	if ( 'draft_pending' !== get_post_meta( $sub_id, '_tdt_sub_ia_state', true ) ) {
		tdt_sub_release_live_lock( $lock, $token );
		return;
	}
	// A fatal/timeout can't be caught below and would leave draft_pending with no trace.
	register_shutdown_function( function () use ( $sub_id ) {
		$e = error_get_last();
		if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) && 'draft_pending' === get_post_meta( $sub_id, '_tdt_sub_ia_state', true ) ) {
			tdt_ia_flag_manual( $sub_id, 'Fatal while drafting: ' . $e['message'] );
		}
	} );

	try {
		if ( ! function_exists( 'tdt_sub_process_decision' ) ) { throw new Exception( 'The submissions queue (snippet 340) is off.' ); }

		$tool_id = (int) get_post_meta( $sub_id, '_tdt_sub_created_post', true );
		if ( ! $tool_id || ! get_post( $tool_id ) ) {
			$result = tdt_sub_process_decision( $sub_id, 'approve', 'stripe' );
			$tool_id = (int) ( $result['new_post_id'] ?? 0 );
			if ( ! $tool_id ) { throw new Exception( 'Could not create the tool draft.' ); }
		}

		// Publish. The transition hook below sends the buyer the live link.
		wp_update_post( array( 'ID' => $tool_id, 'post_status' => 'publish' ) );
		if ( 'publish' !== get_post_status( $tool_id ) ) { throw new Exception( 'Publishing did not take effect.' ); }
		wp_schedule_single_event( time(), 'tdt_ia_enrich_published', array( $sub_id, $tool_id ) );
	} catch ( Throwable $e ) {
		tdt_ia_flag_manual( $sub_id, $e->getMessage() );
	} finally {
		tdt_sub_release_live_lock( $lock, $token );
	}
}

add_action( 'tdt_ia_enrich_published', function ( $sub_id, $tool_id ) {
	if ( 'publish' !== get_post_status( $tool_id ) ) { return; }
	// AI completion is best-effort: a listing without drawbacks (or even
	// without AI copy) still goes live. The gap is only noted for the admin.
	$gaps = array();
	$facts = function_exists( 'tdt_dw_facts_from_post' ) ? tdt_dw_facts_from_post( $tool_id ) : array();
	if ( ! function_exists( 'tdt_dwf_generate' ) || ! $facts ) {
		$gaps[] = 'AI writing unavailable (snippet 393 is off)';
	} else {
		$neutral = '';
		try {
			$neutral = tdt_dwf_generate( $facts );
			if ( ! $neutral || empty( $neutral['drawbacks'] ) ) {
				$extra = tdt_ia_site_context( (string) get_post_meta( $tool_id, 'tool_url', true ) ); // second try, grounded in the tool's own site
				if ( $extra ) {
					$facts['summary'] = trim( mb_substr( (string) $facts['summary'], 0, 120 ) . ' ' . $extra );
					$retry = tdt_dwf_generate( $facts );
					if ( $retry ) { $neutral = $retry; }
				}
			}
		} catch ( Throwable $e ) {
			$gaps[] = 'AI call failed: ' . $e->getMessage();
		}
		if ( is_array( $neutral ) ) {
			foreach ( array( 'why' => 'tool_why', 'strengths' => 'tool_strengths', 'drawbacks' => 'tool_drawbacks' ) as $k => $meta ) {
				if ( ! empty( $neutral[ $k ] ) ) { tdt_ia_save_field( $tool_id, $meta, $neutral[ $k ] ); }
			}
			update_post_meta( $tool_id, '_tdt_dw_ai', time() );
			if ( empty( $neutral['drawbacks'] ) ) { $gaps[] = 'no drawbacks written'; }
		} elseif ( ! $gaps ) {
			$gaps[] = 'the AI could not write this listing (unknown tool), so the submitter\'s own text was kept';
		}
		if ( function_exists( 'tdt_dw_llm' ) && is_array( $neutral ) ) {
			try {
				$sum = tdt_ia_generate_summary( $facts );
				if ( $sum ) { tdt_ia_save_field( $tool_id, 'tool_summary', $sum ); }
			} catch ( Throwable $e ) { /* the submitter's own description stays */ }
		}
	}
	if ( $gaps ) {
		update_post_meta( $sub_id, '_tdt_sub_ia_note', implode( '; ', $gaps ) );
		tdt_ia_send( tdt_ia_notify_email(), 'Instant listing published with gaps: ' . get_the_title( $tool_id ),
			"A paid instant listing went live automatically, but: " . implode( '; ', $gaps ) . ".\n\nEdit it if you want to fill the gap: " . get_edit_post_link( $tool_id, 'raw' ) . "\n" );
	}

}, 10, 2 );

function tdt_ia_save_field( $post_id, $key, $value ) {
	if ( function_exists( 'update_field' ) ) { update_field( $key, $value, $post_id ); }
	else { update_post_meta( $post_id, $key, $value ); }
}

function tdt_ia_flag_manual( $sub_id, $reason ) {
	update_post_meta( $sub_id, '_tdt_sub_ia_state', 'needs_manual_draft' );
	update_post_meta( $sub_id, '_tdt_sub_ia_error', $reason );
	$link = get_edit_post_link( $sub_id, 'raw' );
	tdt_ia_send( tdt_ia_notify_email(), 'A paid instant listing needs a manual finish',
		"A paid ($" . TDT_IA_LISTING_USD . ") instant listing could not be completed automatically.\n\nReason: {$reason}\n\nSubmission: {$link}\n\n"
		. "The payment is already collected. Finish and publish the linked tool draft; the buyer is emailed the live link when you publish." );
	if ( get_post_meta( $sub_id, '_tdt_sub_ia_manual_email', true ) ) { return; }
	$email = sanitize_email( (string) get_post_meta( $sub_id, '_tdt_sub_email', true ) );
	$name  = (string) get_post_meta( $sub_id, '_tdt_sub_name', true );
	if ( ! $email || ! is_email( $email ) ) { return; }
	update_post_meta( $sub_id, '_tdt_sub_ia_manual_email', time() );
	$subject = 'Your listing is being finished by hand: ' . ( $name ?: 'The Design Tools' );
	$body = "Hi,\n\nThanks for the instant listing. Your payment went through and {$name} is guaranteed a place in the directory.\n\n"
		. "Something stopped us from publishing it automatically, so a person is finishing it by hand. You do not need to do anything: you will get an email with the live link as soon as it is published.\n\n"
		. "If you would like to add anything that helps us write it accurately, just reply to this email.\n\n— The Design Tools\nhttps://thedesigntools.site/\n";
	tdt_ia_log_mail( $sub_id, 'manual finish', $email, $subject, tdt_ia_send( $email, $subject, $body ) );
}

/* A short sample of the tool's own website (title + meta description), used only
   as a second-try grounding. Safe fetch: refuses private/internal addresses. */
function tdt_ia_site_context( $url ) {
	if ( ! $url ) { return ''; }
	$res = wp_safe_remote_get( $url, array( 'timeout' => 8, 'redirection' => 3, 'limit_response_size' => 200000, 'user-agent' => 'TheDesignTools-Listing/1.0' ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) { return ''; }
	$html = (string) wp_remote_retrieve_body( $res );
	$bits = array();
	if ( preg_match( '#<title[^>]*>(.*?)</title>#is', $html, $m ) ) { $bits[] = trim( wp_strip_all_tags( html_entity_decode( $m[1] ) ) ); }
	if ( preg_match( '#<meta[^>]+name=["\']description["\'][^>]*content=["\']([^"\']+)#i', $html, $m ) ) { $bits[] = trim( html_entity_decode( $m[1] ) ); }
	return mb_substr( implode( '. ', array_filter( $bits ) ), 0, 130 );
}

function tdt_ia_generate_summary( $facts ) {
	$system = 'You write one neutral, factual sentence summarising a design tool for a directory. No marketing, no superlatives, no invented facts. '
		. 'Reply with only the sentence, under 160 characters.';
	$ctx = array( 'Tool: ' . ( $facts['name'] ?? '' ) );
	if ( ! empty( $facts['category'] ) ) { $ctx[] = 'Category: ' . $facts['category']; }
	if ( ! empty( $facts['summary'] ) ) { $ctx[] = 'Description: ' . mb_substr( $facts['summary'], 0, 300 ); }
	$out = trim( tdt_dw_llm( $system, implode( "\n", $ctx ), 120 ), " \t\"" );
	return ( $out && false === stripos( $out, 'UNKNOWN' ) ) ? mb_substr( $out, 0, 300 ) : '';
}

/* ===================================================== 4. live email (once) == */
/* Runs before 340's own "it's live" hook (priority 10) and marks it done, so a
   paid buyer gets exactly one email: the live link plus how to request changes.
   Also covers a tool Diego finishes and publishes by hand. */

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new || 'publish' === $old || 'tool' !== $post->post_type ) { return; }
	$subs = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids',
		'meta_key' => '_tdt_sub_created_post', 'meta_value' => (int) $post->ID ) );
	if ( ! $subs ) { return; }
	$sid = (int) $subs[0];
	if ( ! get_post_meta( $sid, '_tdt_sub_instant', true ) || ! get_post_meta( $sid, '_tdt_sub_ia_paid', true ) ) { return; }
	update_post_meta( $post->ID, '_tdt_instant_listing', 1 ); // the tool page says it is a paid fast-track listing
	update_post_meta( $sid, '_tdt_sub_ia_state', 'live' );
	if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'status_tracker' ) ) {
		update_post_meta( $sid, '_tdt_sub_live_at', time() );
	}
	if ( get_post_meta( $sid, '_tdt_sub_live_notified', true ) ) { return; }
	update_post_meta( $sid, '_tdt_sub_live_notified', current_time( 'mysql' ) ); // 340 skips its generic email
	$email = sanitize_email( (string) get_post_meta( $sid, '_tdt_sub_email', true ) );
	if ( ! $email || ! is_email( $email ) ) { return; }
	$name = get_the_title( $post );
	$subject = $name . ' is now live on The Design Tools';
	$body = "Hi,\n\nYour listing is live:\n" . get_permalink( $post ) . "\n\n"
		. "You can view your published tool at the link above.\n\n"
		. "Need something changed? Your instant listing includes up to " . (int) TDT_IA_MONTHLY_LIMIT . " update requests per month. "
		. "Sign in with just your email address (we send a one-time link or code) at:\n" . tdt_ia_manage_url() . "\n"
		. "There you can review your listing and request edits. Every change is checked first. Most go live by themselves within 2 hours, and we email you when it does.\n\n"
		. ( function_exists( 'tdt_mk_url' ) ? "Your page carries the Maker verified label and is pinned in this week's new tools list:\n" . home_url( '/new-tools/' ) . "\nYou can also reply to our review from your maker dashboard:\n" . tdt_mk_url() . "\n\n" : '' )
		. "Thanks for listing with us.\n\n— The Design Tools\nhttps://thedesigntools.site/\n";
	if ( get_post_meta( $sid, '_tdt_sub_ia_terms_version', true ) ) {
		$body .= "\nOrder terms (23 November 2026): $1.99 USD total for initial publication. You requested immediate publication and acknowledged that any applicable withdrawal right ends upon full performance where permitted by law. There is no minimum display period. We may remove listings for terms violations or if the directory closes. If we cannot publish, we refund the fee. Mandatory rights remain available. Questions: hello@thedesigntools.site.\n";
	}
	tdt_ia_log_mail( $sid, 'live', $email, $subject, tdt_ia_send( $email, $subject, $body ) );
}, 5, 3 );

/* Safety net: a paid submission whose job never ran (WP-Cron is visit-driven
   and can lag) is re-run here instead of being left waiting. */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'tdt_ia_hourly_sweep' ) ) { wp_schedule_event( time() + 300, 'hourly', 'tdt_ia_hourly_sweep' ); }
} );
add_action( 'tdt_ia_hourly_sweep', function () {
	$stale = get_posts( array(
		'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 20, 'fields' => 'ids',
		'meta_query' => array(
			array( 'key' => '_tdt_sub_ia_state', 'value' => 'draft_pending' ),
			array( 'key' => '_tdt_sub_ia_paid', 'value' => time() - 10 * MINUTE_IN_SECONDS, 'compare' => '<', 'type' => 'NUMERIC' ),
		),
	) );
	foreach ( (array) $stale as $sid ) { tdt_ia_generate_draft_run( $sid ); }
} );

/* ========================================= 5. buyer sign-in (link or code) == */

function tdt_ia_listing_submissions( $email ) {
	if ( ! $email ) { return array(); }
	$ids = get_posts( array(
		'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 30, 'fields' => 'ids',
		'meta_query' => array(
			array( 'key' => '_tdt_sub_instant', 'value' => '1' ),
			array( 'key' => '_tdt_sub_email', 'value' => $email ),
			array( 'key' => '_tdt_sub_ia_paid', 'compare' => 'EXISTS' ),
			array( 'key' => '_tdt_sub_created_post', 'compare' => 'EXISTS' ),
		),
	) );
	$out = array();
	foreach ( (array) $ids as $sid ) {
		$tid = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
		if ( $tid && 'publish' === get_post_status( $tid ) ) { $out[ (int) $sid ] = $tid; }
	}
	return $out;
}

function tdt_ia_session_sign( $email, $exp ) {
	$payload = base64_encode( wp_json_encode( array( 'e' => $email, 'x' => $exp ) ) );
	return $payload . '.' . hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
}

function tdt_ia_session_email() {
	$e = tdt_ia_cookie_email();
	if ( $e ) { return $e; }
	// Signed in through Google (Vendor Accounts, /wp-json/tdt/v3/auth/google): that login
	// is a normal WordPress cookie. REST calls without a nonce ignore it, so read it directly.
	$uid = wp_validate_auth_cookie( '', 'logged_in' );
	$u = $uid ? get_userdata( $uid ) : false;
	return $u ? sanitize_email( $u->user_email ) : '';
}

function tdt_ia_cookie_email() {
	$raw = isset( $_COOKIE[ TDT_IA_COOKIE ] ) ? (string) wp_unslash( $_COOKIE[ TDT_IA_COOKIE ] ) : '';
	if ( false === strpos( $raw, '.' ) ) { return ''; }
	list( $payload, $sig ) = explode( '.', $raw, 2 );
	if ( ! hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), $sig ) ) { return ''; }
	$d = json_decode( base64_decode( $payload ), true );
	if ( ! is_array( $d ) || empty( $d['e'] ) || empty( $d['x'] ) || time() > (int) $d['x'] ) { return ''; }
	return sanitize_email( $d['e'] );
}

function tdt_ia_set_cookie( $value, $expires ) {
	setcookie( TDT_IA_COOKIE, $value, array( 'expires' => $expires, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	if ( $value ) { $_COOKIE[ TDT_IA_COOKIE ] = $value; } else { unset( $_COOKIE[ TDT_IA_COOKIE ] ); }
}

/* JSON body only: a cross-site form post cannot send this content type without a
   CORS preflight, which is the CSRF protection for these cookie-authenticated routes. */
function tdt_ia_require_json( $req ) {
	if ( false === stripos( (string) $req->get_header( 'content-type' ), 'application/json' ) ) {
		return new WP_Error( 'bad_type', 'JSON required.', array( 'status' => 415 ) );
	}
	return true;
}

function tdt_ia_editable_fields() {
	return array(
		'tool_summary'       => array( 'label' => 'Short summary', 'type' => 'text', 'max' => 300 ),
		'tool_why'           => array( 'label' => 'Why it is listed', 'type' => 'textarea', 'max' => 600 ),
		'tool_strengths'     => array( 'label' => 'Strengths (one per line)', 'type' => 'lines', 'max' => 120, 'lines' => 6 ),
		'tool_drawbacks'     => array( 'label' => 'Drawbacks (one per line, optional)', 'type' => 'lines', 'max' => 140, 'lines' => 5 ),
		'tool_pricing_model' => array( 'label' => 'Pricing model', 'type' => 'select', 'options' => array( 'free', 'freemium', 'subscription', 'one-time' ) ),
		'tool_price'         => array( 'label' => 'Price (e.g. $12/month)', 'type' => 'text', 'max' => 60 ),
		'tool_url'           => array( 'label' => 'Website', 'type' => 'url' ),
	);
}

function tdt_ia_clean_value( $key, $val ) {
	$def = tdt_ia_editable_fields()[ $key ];
	$val = is_string( $val ) ? $val : '';
	switch ( $def['type'] ) {
		case 'url':    return esc_url_raw( trim( $val ), array( 'http', 'https' ) );
		case 'select': $v = sanitize_text_field( $val ); return in_array( $v, $def['options'], true ) ? $v : '';
		case 'lines':
			$lines = array();
			foreach ( preg_split( '/\r?\n/', $val ) as $l ) {
				$l = trim( sanitize_text_field( $l ) );
				if ( '' !== $l ) { $lines[] = mb_substr( $l, 0, $def['max'] ); }
			}
			return implode( "\n", array_slice( $lines, 0, $def['lines'] ) );
		case 'textarea': return mb_substr( trim( sanitize_textarea_field( $val ) ), 0, $def['max'] );
		default:       return mb_substr( trim( sanitize_text_field( $val ) ), 0, $def['max'] );
	}
}

function tdt_ia_changes( $sub_id ) {
	// get_post_meta(..., true) returns '' when nothing is stored. Casting that to an array gave ONE
	// empty-string "change", and reading $c['created'] on a string is a fatal error in PHP 8, which
	// crashed the portal for every listing that had never had an edit request (i.e. every new buyer).
	$v = get_post_meta( $sub_id, '_tdt_sub_ia_changes', true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

function tdt_ia_used_this_month( $sub_id ) {
	$start = strtotime( gmdate( 'Y-m-01 00:00:00' ) );
	$n = 0;
	foreach ( tdt_ia_changes( $sub_id ) as $c ) {
		if ( in_array( $c['status'] ?? '', array( 'pending', 'approved' ), true ) && (int) ( $c['created'] ?? 0 ) >= $start ) { $n++; }
	}
	return $n; // denied requests do not count against the limit
}

add_action( 'rest_api_init', function () {
	$json = array( 'methods' => 'POST', 'permission_callback' => '__return_true' );

	register_rest_route( 'tdt-sub/v1', '/portal/request-link', $json + array( 'callback' => function ( $req ) {
		tdt_ia_nocache();
		if ( is_wp_error( $ok = tdt_ia_require_json( $req ) ) ) { return $ok; }
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		$generic = array( 'ok' => true, 'message' => 'If that address has an instant listing, a sign-in link and code are on their way.' );
		if ( ! $email || ! is_email( $email ) ) { return $generic; }
		if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'ia_signin', 20, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many requests. Please try again later.', array( 'status' => 429 ) );
		}
		$ekey = 'tdt_ia_rl_' . md5( strtolower( $email ) );
		$n = (int) get_transient( $ekey );
		if ( $n >= 10 ) { return $generic; } // per-address cap, silently
		set_transient( $ekey, $n + 1, HOUR_IN_SECONDS );
		if ( ! tdt_ia_listing_submissions( $email ) ) { return $generic; } // never reveal whether an address is known

		$token = tdt_ia_new_token();
		$code  = (string) wp_rand( 100000, 999999 );
		set_transient( 'tdt_ia_ml_' . md5( $token ), array( 'email' => $email ), 15 * MINUTE_IN_SECONDS );
		set_transient( 'tdt_ia_code_' . md5( strtolower( $email ) ), array( 'hash' => wp_hash( $code . '|' . strtolower( $email ) ), 'tries' => 0 ), 15 * MINUTE_IN_SECONDS );
		$link = add_query_arg( 'ia_t', rawurlencode( $token ), tdt_ia_manage_url() );
		$subject = 'Your sign-in link for The Design Tools';
		$body = "Hi,\n\nSign in to manage your instant listing:\n{$link}\n\nOr enter this code on the sign-in page: {$code}\n\n"
			. "Both work once and expire in 15 minutes. If you did not ask for this, ignore this email.\n\n— The Design Tools\nhttps://thedesigntools.site/\n";
		tdt_ia_send( $email, $subject, $body );
		return $generic;
	} ) );

	register_rest_route( 'tdt-sub/v1', '/portal/verify', $json + array( 'callback' => function ( $req ) {
		tdt_ia_nocache();
		if ( is_wp_error( $ok = tdt_ia_require_json( $req ) ) ) { return $ok; }
		if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'ia_verify', 60, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many attempts. Please try again later.', array( 'status' => 429 ) );
		}
		$email = '';
		$token = sanitize_text_field( (string) $req->get_param( 'token' ) );
		if ( $token ) {
			$rec = get_transient( 'tdt_ia_ml_' . md5( $token ) );
			if ( is_array( $rec ) && ! empty( $rec['email'] ) ) { $email = $rec['email']; delete_transient( 'tdt_ia_ml_' . md5( $token ) ); }
		} else {
			$e = strtolower( sanitize_email( (string) $req->get_param( 'email' ) ) );
			$code = preg_replace( '/\D/', '', (string) $req->get_param( 'code' ) );
			$key = 'tdt_ia_code_' . md5( $e );
			$rec = $e ? get_transient( $key ) : false;
			if ( is_array( $rec ) && $rec['tries'] < 10 ) {
				if ( hash_equals( $rec['hash'], wp_hash( $code . '|' . $e ) ) ) { $email = $e; delete_transient( $key ); }
				else { $rec['tries']++; set_transient( $key, $rec, 15 * MINUTE_IN_SECONDS ); }
			}
		}
		if ( ! $email ) { return new WP_Error( 'bad_code', 'That link or code is invalid or has expired.', array( 'status' => 401 ) ); }
		tdt_ia_set_cookie( tdt_ia_session_sign( $email, time() + 14 * DAY_IN_SECONDS ), time() + 14 * DAY_IN_SECONDS );
		return array( 'ok' => true );
	} ) );

	register_rest_route( 'tdt-sub/v1', '/portal/logout', $json + array( 'callback' => function ( $req ) {
		tdt_ia_nocache();
		if ( is_wp_error( $ok = tdt_ia_require_json( $req ) ) ) { return $ok; }
		$source = (string) ( $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '' );
		$home = wp_parse_url( home_url( '/' ) ); $origin = wp_parse_url( $source );
		if ( ! is_array( $home ) || ! is_array( $origin )
			|| strtolower( $home['scheme'] ?? '' ) !== strtolower( $origin['scheme'] ?? '' )
			|| strtolower( $home['host'] ?? '' ) !== strtolower( $origin['host'] ?? '' )
			|| (int) ( $home['port'] ?? 0 ) !== (int) ( $origin['port'] ?? 0 ) ) {
			return new WP_Error( 'origin', 'Please reload and try again.', array( 'status' => 403 ) );
		}
		tdt_ia_set_cookie( '', time() - DAY_IN_SECONDS );
		if ( wp_validate_auth_cookie( '', 'logged_in' ) ) { wp_clear_auth_cookie(); }
		return array( 'ok' => true );
	} ) );

	register_rest_route( 'tdt-sub/v1', '/portal/me', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
		tdt_ia_nocache();
		$email = tdt_ia_session_email();
		if ( ! $email ) { return new WP_Error( 'signed_out', 'Not signed in.', array( 'status' => 401 ) ); }
		$defs = tdt_ia_editable_fields();
		$out = array();
		foreach ( tdt_ia_listing_submissions( $email ) as $sid => $tid ) { tdt_ia_sweep( $sid ); }
		foreach ( tdt_ia_listing_submissions( $email ) as $sid => $tid ) {
			$fields = array();
			foreach ( $defs as $k => $d ) {
				$fields[ $k ] = array( 'label' => $d['label'], 'type' => $d['type'], 'options' => $d['options'] ?? null, 'value' => (string) get_post_meta( $tid, $k, true ) );
			}
			$reqs = array();
			foreach ( array_slice( array_reverse( tdt_ia_changes( $sid ) ), 0, 5 ) as $c ) {
				$reqs[] = array( 'created' => wp_date( 'M j, Y', (int) $c['created'] ), 'status' => $c['status'], 'reason' => (string) ( $c['reason'] ?? '' ) );
			}
			$used = tdt_ia_used_this_month( $sid );
			$pending = false;
			foreach ( tdt_ia_changes( $sid ) as $c ) { if ( 'pending' === ( $c['status'] ?? '' ) ) { $pending = true; } }
			$out[] = array( 'id' => $sid, 'title' => get_the_title( $tid ), 'url' => get_permalink( $tid ), 'fields' => $fields,
				'used' => $used, 'limit' => (int) TDT_IA_MONTHLY_LIMIT, 'pending' => $pending, 'requests' => $reqs );
		}
		return array( 'ok' => true, 'email' => $email, 'listings' => $out );
	} ) );

	register_rest_route( 'tdt-sub/v1', '/portal/change', $json + array( 'callback' => function ( $req ) {
		tdt_ia_nocache();
		if ( is_wp_error( $ok = tdt_ia_require_json( $req ) ) ) { return $ok; }
		$email = tdt_ia_session_email();
		if ( ! $email ) { return new WP_Error( 'signed_out', 'Please sign in again.', array( 'status' => 401 ) ); }
		if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'ia_change', 30, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many requests. Please try again later.', array( 'status' => 429 ) );
		}
		$sid = absint( $req->get_param( 'submission_id' ) );
		$mine = tdt_ia_listing_submissions( $email );
		if ( ! $sid || ! isset( $mine[ $sid ] ) ) { return new WP_Error( 'forbidden', 'That listing is not yours.', array( 'status' => 403 ) ); }
		$tid = $mine[ $sid ];
		foreach ( tdt_ia_changes( $sid ) as $c ) {
			if ( 'pending' === ( $c['status'] ?? '' ) ) { return new WP_Error( 'pending', 'You already have a change waiting for review.', array( 'status' => 409 ) ); }
		}
		if ( tdt_ia_used_this_month( $sid ) >= TDT_IA_MONTHLY_LIMIT ) {
			return new WP_Error( 'limit', 'You have used all ' . (int) TDT_IA_MONTHLY_LIMIT . ' update requests for this month.', array( 'status' => 429 ) );
		}
		$in = (array) $req->get_param( 'fields' );
		$changed = array();
		foreach ( tdt_ia_editable_fields() as $k => $d ) {
			if ( ! array_key_exists( $k, $in ) ) { continue; }
			$new = tdt_ia_clean_value( $k, $in[ $k ] );
			$cur = (string) get_post_meta( $tid, $k, true );
			if ( 'tool_url' === $k && '' === $new ) { return new WP_Error( 'bad_url', 'Please enter a valid website address.', array( 'status' => 400 ) ); }
			if ( 'tool_pricing_model' === $k && '' === $new ) { continue; }
			if ( $new !== trim( $cur ) ) { $changed[ $k ] = $new; }
		}
		if ( ! $changed ) { return new WP_Error( 'nochange', 'Nothing was changed.', array( 'status' => 400 ) ); }
		// Timer rule: a clean change goes live by itself after 2 hours unless the owner acts first.
		// A flagged one (new website, links or emails in the text, blocked words) gets an AI second
		// opinion: rejected at once, cleared = 24 hours, nobody able to judge it = declined after 3 days.
		$flags = tdt_ia_change_flags( $tid, $changed );
		$due = time() + TDT_IA_AUTO_SECS; $mod = '';
		if ( $flags ) {
			$mod = 'unknown'; $reason = '';
			if ( function_exists( 'tdt_camp_moderate' ) ) { list( $mod, $reason ) = tdt_camp_moderate( array( 'host' => tdt_ia_host( (string) get_post_meta( $tid, 'tool_url', true ) ) ), $changed ); }
			if ( 'reject' === $mod ) { return new WP_Error( 'rejected', 'We cannot publish that change' . ( $reason ? ': ' . rtrim( $reason, '. ' ) : '' ) . '. Your listing has not changed. You can try different wording.', array( 'status' => 400 ) ); }
			$due = time() + ( 'ok' === $mod ? DAY_IN_SECONDS : 3 * DAY_IN_SECONDS );
		}
		$all = tdt_ia_changes( $sid );
		$all[] = array( 'id' => wp_generate_password( 10, false ), 'created' => time(), 'status' => 'pending', 'fields' => $changed,
			'due' => $due, 'flags' => $flags, 'mod' => $mod,
			'note' => mb_substr( sanitize_textarea_field( (string) $req->get_param( 'note' ) ), 0, 500 ) );
		update_post_meta( $sid, '_tdt_sub_ia_changes', $all );
		update_post_meta( $sid, '_tdt_sub_ia_has_pending', '1' );
		$auto = ( ! $flags || 'ok' === $mod );
		tdt_ia_send( tdt_ia_notify_email(), 'Listing change from a buyer' . ( $flags ? ' (flagged)' : '' ) . ': ' . get_the_title( $tid ),
			"A paying instant-listing buyer asked to change \"" . get_the_title( $tid ) . "\".\n"
			. ( $flags ? "Flagged: " . implode( ' ', $flags ) . "\nAI check: " . $mod . "\n" : "It looks clean.\n" )
			. ( $auto ? "It goes live by itself at " . wp_date( 'j M, g:ia', $due ) . " unless you deny it." : "Nothing has cleared it, so it will NOT go live by itself. It is declined at " . wp_date( 'j M, g:ia', $due ) . " if you do nothing." )
			. "\n\nApprove or deny it here:\n" . admin_url( 'edit.php?post_type=tdt_submission&page=tdt-ia-changes' ) . "\n" );
		return array( 'ok' => true, 'message' => $auto
			? 'Thanks. Your change goes live automatically by ' . wp_date( 'j M, g:ia', $due ) . '. Until then your listing stays as it is, and we email you when it is done.'
			: 'Thanks. This one needs a slightly closer check, so it can take up to a day. Your listing stays as it is until then, and we email you when it is decided.' );
	} ) );

	/* Admin-only utilities (same manage_options gate as every other admin route here). */
	$admin = function () { return current_user_can( 'manage_options' ); };
	register_rest_route( 'tdt-sub/v1', '/instant-retry', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$sid = absint( $req->get_param( 'id' ) );
		if ( ! $sid || ! get_post_meta( $sid, '_tdt_sub_instant', true ) || ! get_post_meta( $sid, '_tdt_sub_ia_paid', true ) ) {
			return new WP_Error( 'bad_id', 'Not a paid instant submission.', array( 'status' => 400 ) );
		}
		update_post_meta( $sid, '_tdt_sub_ia_state', 'draft_pending' );
		delete_post_meta( $sid, '_tdt_sub_ia_error' );
		tdt_ia_generate_draft_run( $sid );
		return array( 'ok' => true, 'state' => get_post_meta( $sid, '_tdt_sub_ia_state', true ), 'error' => get_post_meta( $sid, '_tdt_sub_ia_error', true ) );
	} ) );
	register_rest_route( 'tdt-sub/v1', '/instant-status', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function () {
		$s = tdt_ia_settings();
		$counts = array();
		$ids = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_tdt_sub_instant', 'meta_value' => '1' ) );
		foreach ( (array) $ids as $pid ) { $st = (string) get_post_meta( $pid, '_tdt_sub_ia_state', true ) ?: 'unknown'; $counts[ $st ] = ( $counts[ $st ] ?? 0 ) + 1; }
		$pending = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_tdt_sub_ia_has_pending', 'meta_value' => '1' ) );
		return array( 'ok' => true, 'configured' => (bool) trim( (string) get_option( 'tdt_stripe_secret_key', '' ) ) && $s['stripe_webhook_secret'], 'price' => TDT_IA_LISTING_USD, 'public_on_sale' => tdt_ia_public_on_sale(), 'total' => count( (array) $ids ), 'counts' => $counts, 'changes_pending' => count( (array) $pending ) );
	} ) );
	register_rest_route( 'tdt-sub/v1', '/instant-settings', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$cur = tdt_ia_settings();
		$link = $req->get_param( 'payment_link_url' ); $whsec = $req->get_param( 'stripe_webhook_secret' );
		if ( null !== $link ) { $cur['payment_link_url'] = esc_url_raw( (string) $link ); }
		if ( null !== $whsec && '' !== $whsec ) { $cur['stripe_webhook_secret'] = sanitize_text_field( (string) $whsec ); }
		update_option( TDT_IA_OPTION, $cur, false );
		return array( 'ok' => true );
	} ) );
} );

/* ---------------------------------------------------- the /manage-listing/ page */

add_shortcode( 'tdt_instant_portal', function () {
	ob_start(); ?>
	<div class="tdt-form-section" id="tdt-ia-portal" style="max-width:720px">
		<p>Loading…</p>
	</div>
	<style>
	#tdt-ia-portal .ia-card{border:1px solid var(--line,#E6E6E6);border-radius:12px;padding:18px;margin:0 0 18px;background:var(--paper,#fff)}
	#tdt-ia-portal label{display:block;font-weight:600;margin:14px 0 4px;font-size:14px}
	#tdt-ia-portal input,#tdt-ia-portal textarea,#tdt-ia-portal select{width:100%;padding:10px 12px;border:1px solid var(--line,#D4D4D8);border-radius:8px;font:inherit;font-size:16px;box-sizing:border-box}
	#tdt-ia-portal button.ia-btn{margin-top:14px;padding:12px 22px;border-radius:999px;border:0;background:var(--solid,#171717);color:var(--solid-ink,#fff);font:inherit;font-weight:650;cursor:pointer}
	#tdt-ia-portal a.ia-btn{display:inline-block;margin-top:6px;padding:12px 22px;border-radius:999px;border:1px solid var(--line,#D4D4D8);background:var(--paper,#fff);color:inherit;font-weight:650;text-decoration:none}
	#tdt-ia-portal button.ia-btn[disabled]{opacity:.5}
	#tdt-ia-portal button.ia-link{background:none;border:0;padding:0;color:var(--accent,#2454FF);text-decoration:underline;cursor:pointer;font:inherit}
	#tdt-ia-portal .ia-msg{margin:12px 0;padding:10px 12px;border-radius:8px;background:var(--wash,#F5F6F8);font-size:14px}
	#tdt-ia-portal .ia-err{background:rgba(181,71,8,.08);color:#9A4708}
	#tdt-ia-portal .ia-meta{color:var(--ink-2,#3F3F42);font-size:13px}
	</style>
	<script>
	(function () {
		var root = document.getElementById( 'tdt-ia-portal' );
		var GOOGLE = <?php echo wp_json_encode( get_option( 'tdt_oauth_google_id' ) ? esc_url_raw( rest_url( 'tdt/v3/auth/google' ) . '?next=' . rawurlencode( tdt_ia_manage_url() ) ) : '' ); ?>;
		var API = <?php echo wp_json_encode( esc_url_raw( rest_url( 'tdt-sub/v1/portal' ) ) ); ?>;
		function esc( s ) { return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }
		function api( path, body ) {
			var opt = { credentials: 'same-origin', headers: { 'Content-Type': 'application/json' } };
			if ( body ) { opt.method = 'POST'; opt.body = JSON.stringify( body ); }
			return fetch( API + path, opt ).then( function ( r ) { return r.json().then( function ( d ) { d._status = r.status; return d; } ); } );
		}
		function msg( html, err ) { var m = root.querySelector( '.ia-msg' ); if ( ! m ) { m = document.createElement( 'div' ); root.prepend( m ); } m.className = 'ia-msg' + ( err ? ' ia-err' : '' ); m.innerHTML = html; }

		function signedOut( note ) {
			root.innerHTML = '<div class="ia-card"><h2 style="margin-top:0">Manage your instant listing</h2>'
				+ '<p>Enter the email you used for the instant listing. We will send a one-time sign-in link and a 6-digit code.</p><p class="ia-meta">This page is only for people who bought an instant listing. Codes are sent only to the email used at checkout.</p><p class="ia-meta"><strong>Bought advertising?</strong> Your placements are in <a href="/account/">your account</a>. Sign in there with the same email.</p>'
				+ ( GOOGLE ? '<a class="ia-btn ia-google" href="' + GOOGLE + '">Continue with Google</a><p class="ia-meta" style="margin:14px 0 0">Use the Google account that has the same email as your listing. Or use an email code:</p>' : '' )
				+ '<label for="ia-email">Email</label><input id="ia-email" type="email" autocomplete="email">'
				+ '<button class="ia-btn" id="ia-send">Send me a link and code</button>'
				+ '<div id="ia-code-box" hidden><label for="ia-code">6-digit code</label><input id="ia-code" inputmode="numeric" maxlength="6" autocomplete="one-time-code"><button class="ia-btn" id="ia-verify">Sign in</button></div></div>';
			if ( note ) { msg( note, true ); }
			document.getElementById( 'ia-send' ).onclick = function () {
				var em = document.getElementById( 'ia-email' ).value.trim(); if ( ! em ) { return; }
				this.disabled = true;
				api( '/request-link', { email: em } ).then( function ( d ) {
					document.getElementById( 'ia-send' ).disabled = false;
					if ( d.ok ) { msg( esc( d.message ) + '<br><small>Nothing after a couple of minutes? Check your spam folder and the spelling of the address. If it still does not arrive, that address has no paid instant listing, so try the email you used at checkout or write to <a href="mailto:hello@thedesigntools.site">hello@thedesigntools.site</a>.</small>' ); document.getElementById( 'ia-code-box' ).hidden = false; }
					else { msg( esc( d.message || 'Something went wrong.' ), true ); }
				} );
			};
			document.getElementById( 'ia-verify' ).onclick = function () {
				api( '/verify', { email: document.getElementById( 'ia-email' ).value.trim(), code: document.getElementById( 'ia-code' ).value } ).then( function ( d ) {
					if ( d.ok ) { load(); } else { msg( esc( d.message || 'That code did not work.' ), true ); }
				} );
			};
		}

		function fieldHtml( id, k, f ) {
			var name = 'f_' + id + '_' + k, v = esc( f.value );
			if ( f.type === 'textarea' || f.type === 'lines' ) { return '<label for="' + name + '">' + esc( f.label ) + '</label><textarea id="' + name + '" data-k="' + k + '" rows="' + ( f.type === 'lines' ? 4 : 3 ) + '">' + v + '</textarea>'; }
			if ( f.type === 'select' ) { return '<label for="' + name + '">' + esc( f.label ) + '</label><select id="' + name + '" data-k="' + k + '">' + f.options.map( function ( o ) { return '<option' + ( o === f.value ? ' selected' : '' ) + '>' + esc( o ) + '</option>'; } ).join( '' ) + '</select>'; }
			return '<label for="' + name + '">' + esc( f.label ) + '</label><input id="' + name + '" data-k="' + k + '" type="' + ( f.type === 'url' ? 'url' : 'text' ) + '" value="' + v + '">';
		}

		function signedIn( d ) {
			var html = '<p class="ia-meta">Signed in as ' + esc( d.email ) + ' · <a href="/account/">Your account and advertising</a> · <button class="ia-link" id="ia-out">Sign out</button></p>';
			if ( ! d.listings.length ) { html += '<div class="ia-card"><h2 style="margin-top:0">No instant listing found for ' + esc( d.email ) + '</h2><p>You are signed in, but this email has no live instant listing. Sign out and use the email you gave at checkout. If you just paid, your page will be ready in a few minutes. Still stuck? Write to <a href="mailto:hello@thedesigntools.site">hello@thedesigntools.site</a>.</p></div>'; }
			d.listings.forEach( function ( L ) {
				var left = Math.max( 0, L.limit - L.used );
				html += '<div class="ia-card" data-id="' + L.id + '"><h2 style="margin-top:0">' + esc( L.title ) + '</h2>'
					+ '<p class="ia-meta"><a href="' + esc( L.url ) + '" target="_blank" rel="noopener">View live page</a> · ' + left + ' of ' + L.limit + ' update requests left this month. Each request is checked first, and most go live by themselves within 2 hours.</p>';
				if ( L.pending ) { html += '<div class="ia-msg">You have a change waiting for review. You can send another once it is decided.</div>'; }
				else if ( left <= 0 ) { html += '<div class="ia-msg">You have used this month’s update requests. They reset on the 1st.</div>'; }
				else {
					Object.keys( L.fields ).forEach( function ( k ) { html += fieldHtml( L.id, k, L.fields[ k ] ); } );
					html += '<label for="n_' + L.id + '">Note for us (optional)</label><input id="n_' + L.id + '" maxlength="500" data-note="1">'
						+ '<button class="ia-btn" data-send="' + L.id + '">Send change for review</button>';
				}
				if ( L.requests.length ) { html += '<p class="ia-meta" style="margin-top:16px"><strong>Recent requests:</strong> ' + L.requests.map( function ( r ) { return esc( r.created ) + ' — ' + esc( r.status ) + ( r.reason ? ' (' + esc( r.reason ) + ')' : '' ); } ).join( '; ' ) + '</p>'; }
				html += '</div>';
			} );
			root.innerHTML = html;
			document.getElementById( 'ia-out' ).onclick = function () { api( '/logout', {} ).then( function ( d ) { if ( d.ok ) { signedOut(); } else { msg( 'Could not sign out. Please reload and try again.', true ); } } ); };
			root.querySelectorAll( '[data-send]' ).forEach( function ( b ) {
				b.onclick = function () {
					var card = b.closest( '.ia-card' ), fields = {};
					card.querySelectorAll( '[data-k]' ).forEach( function ( el ) { fields[ el.getAttribute( 'data-k' ) ] = el.value; } );
					b.disabled = true;
					api( '/change', { submission_id: parseInt( b.getAttribute( 'data-send' ), 10 ), fields: fields, note: card.querySelector( '[data-note]' ).value } ).then( function ( r ) {
						if ( r.ok ) { load( r.message ); } else { b.disabled = false; msg( esc( r.message || 'Could not send.' ), true ); }
					} );
				};
			} );
		}

		function load( note ) {
			api( '/me' ).then( function ( d ) {
				if ( d.ok ) { signedIn( d ); if ( note ) { msg( esc( note ) ); } } else { signedOut(); }
			} );
		}

		var t = new URLSearchParams( location.search ).get( 'ia_t' );
		if ( t ) {
			history.replaceState( null, '', location.pathname );
			api( '/verify', { token: t } ).then( function ( d ) { if ( d.ok ) { load(); } else { signedOut( 'That sign-in link is invalid or has expired. Request a new one below.' ); } } );
		} else { load(); }
	})();
	</script>
	<?php
	return ob_get_clean();
} );

add_filter( 'wp_robots', function ( $r ) { if ( is_page( 'manage-listing' ) ) { $r['noindex'] = true; $r['nofollow'] = true; unset( $r['index'], $r['follow'] ); } return $r; }, 99 );
add_filter( 'rank_math/frontend/robots', function ( $r ) { return is_page( 'manage-listing' ) ? array( 'index' => 'noindex', 'follow' => 'nofollow' ) : $r; }, 99 );

/* ============================================ 6. admin: approve buyer changes == */

add_action( 'admin_menu', function () {
	$n = count( (array) get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 50, 'fields' => 'ids', 'meta_key' => '_tdt_sub_ia_has_pending', 'meta_value' => '1' ) ) );
	add_submenu_page( 'edit.php?post_type=tdt_submission', 'Listing changes', 'Listing changes' . ( $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '' ), 'manage_options', 'tdt-ia-changes', 'tdt_ia_changes_page' );
	add_submenu_page( 'edit.php?post_type=tdt_submission', 'Paid tool submissions', 'Paid tool submissions', 'manage_options', 'tdt-ia-settings', 'tdt_ia_settings_page' );
} );

function tdt_ia_changes_page() {
	$ids = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 50, 'fields' => 'ids', 'meta_key' => '_tdt_sub_ia_has_pending', 'meta_value' => '1' ) );
	$defs = tdt_ia_editable_fields();
	?>
	<div class="wrap"><h1>Listing changes</h1>
	<p>Paying instant-listing buyers can ask for updates (max <?php echo (int) TDT_IA_MONTHLY_LIMIT; ?> a month). Do nothing and it still works: clean changes go live by themselves after 2 hours, flagged ones are checked by the AI first. Approve or deny here any time to decide sooner; the buyer is emailed either way.</p>
	<?php if ( ! empty( $_GET['done'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Decision saved and the buyer has been emailed.</p></div><?php endif; ?>
	<?php if ( ! $ids ) : ?><p>No changes waiting.</p><?php endif; ?>
	<?php foreach ( (array) $ids as $sid ) :
		$tid = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
		foreach ( tdt_ia_changes( $sid ) as $c ) :
			if ( 'pending' !== ( $c['status'] ?? '' ) ) { continue; } ?>
		<div class="card" style="max-width:900px;margin:14px 0">
			<h2 style="margin-top:0"><a href="<?php echo esc_url( get_edit_post_link( $tid ) ); ?>"><?php echo esc_html( get_the_title( $tid ) ); ?></a>
				<small style="font-weight:400;color:#646970"> · <?php echo esc_html( (string) get_post_meta( $sid, '_tdt_sub_email', true ) ); ?> · <?php echo esc_html( wp_date( 'M j, H:i', (int) $c['created'] ) ); ?></small></h2>
			<?php if ( ! empty( $c['note'] ) ) : ?><p><em>Note: <?php echo esc_html( $c['note'] ); ?></em></p><?php endif; ?>
			<table class="widefat striped"><thead><tr><th style="width:160px">Field</th><th>Now</th><th>Requested</th></tr></thead><tbody>
			<?php foreach ( $c['fields'] as $k => $new ) : ?>
				<tr><td><?php echo esc_html( $defs[ $k ]['label'] ?? $k ); ?></td>
					<td><?php echo nl2br( esc_html( (string) get_post_meta( $tid, $k, true ) ) ); ?></td>
					<td><strong><?php echo nl2br( esc_html( (string) $new ) ); ?></strong></td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<?php wp_nonce_field( 'tdt_ia_change_' . $sid . '_' . $c['id'] ); ?>
				<input type="hidden" name="action" value="tdt_ia_change_decide">
				<input type="hidden" name="sid" value="<?php echo (int) $sid; ?>">
				<input type="hidden" name="cid" value="<?php echo esc_attr( $c['id'] ); ?>">
				<button class="button button-primary" name="decision" value="approve">Approve and publish</button>
				<input type="text" name="reason" placeholder="Reason if denying (shown to the buyer)" style="width:280px">
				<button class="button" name="decision" value="deny" style="color:#b54242">Deny</button>
			</form>
		</div>
	<?php endforeach; endforeach; ?>
	</div>
	<?php
}

if ( ! defined( 'TDT_IA_AUTO_SECS' ) ) { define( 'TDT_IA_AUTO_SECS', 2 * HOUR_IN_SECONDS ); }

function tdt_ia_host( $url ) { return preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) ) ); }

/** Reasons a listing change must not go live on a timer without a second look. */
function tdt_ia_change_flags( $tid, $changed ) {
	$flags = array();
	if ( isset( $changed['tool_url'] ) && '' !== $changed['tool_url'] ) {
		$old = tdt_ia_host( (string) get_post_meta( $tid, 'tool_url', true ) ); $new = tdt_ia_host( $changed['tool_url'] );
		if ( $old && $new && $old !== $new && substr( $new, -strlen( $old ) - 1 ) !== '.' . $old && substr( $old, -strlen( $new ) - 1 ) !== '.' . $new ) { $flags[] = 'The website changed to a different domain (' . $new . ').'; }
	}
	$words = function_exists( 'tdt_camp_block_words' ) ? tdt_camp_block_words() : array( 'casino', 'betting', 'gambling', 'porn', 'viagra', 'escort', 'giveaway' );
	foreach ( $changed as $k => $v ) {
		if ( 'tool_url' === $k ) { continue; }
		$low = mb_strtolower( (string) $v );
		if ( preg_match( '#https?://|www\.|[\w.+-]+@[\w-]+\.[\w.]+#i', (string) $v ) ) { $flags[] = 'A text field contains a link or email address.'; }
		foreach ( $words as $w ) { if ( false !== mb_strpos( $low, $w ) ) { $flags[] = 'Contains a blocked word ("' . $w . '").'; break; } }
	}
	return array_values( array_unique( $flags ) );
}

/** Approve or deny one change request. Used by the admin buttons and by the timer. Returns true if it acted. */
function tdt_ia_decide_change( $sid, $cid, $approve, $reason = '' ) {
	$tid = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
	$all = tdt_ia_changes( $sid );
	$has_pending = false; $acted = false;
	foreach ( $all as $i => $c ) {
		if ( ( $c['id'] ?? '' ) === $cid && 'pending' === ( $c['status'] ?? '' ) && $tid && get_post( $tid ) ) {
			$acted = true;
			if ( $approve ) {
				foreach ( $c['fields'] as $k => $v ) {
					if ( isset( tdt_ia_editable_fields()[ $k ] ) ) { tdt_ia_save_field( $tid, $k, tdt_ia_clean_value( $k, $v ) ); }
				}
				wp_update_post( array( 'ID' => $tid ) ); // touch: refreshes the modified date and page cache
				$all[ $i ]['status'] = 'approved';
			} else {
				$all[ $i ]['status'] = 'denied';
				$all[ $i ]['reason'] = $reason;
			}
			$all[ $i ]['decided'] = time();
			$email = sanitize_email( (string) get_post_meta( $sid, '_tdt_sub_email', true ) );
			if ( $email && is_email( $email ) ) {
				$name = get_the_title( $tid );
				if ( $approve ) {
					$subject = 'Your changes to ' . $name . ' are live';
					$body = "Hi,\n\nYour requested changes are approved and now live:\n" . get_permalink( $tid ) . "\n\nYou can send another update request any time (up to " . (int) TDT_IA_MONTHLY_LIMIT . " per month) at " . tdt_ia_manage_url() . "\n\n— The Design Tools\nhttps://thedesigntools.site/\n";
				} else {
					$subject = 'About your requested changes to ' . $name;
					$body = "Hi,\n\nWe could not publish your requested changes to {$name} this time." . ( $reason ? "\n\nReason: {$reason}" : '' )
						. "\n\nThis request does not count against your monthly limit. You are welcome to send a revised one at " . tdt_ia_manage_url() . " or reply to this email.\n\n— The Design Tools\nhttps://thedesigntools.site/\n";
				}
				tdt_ia_log_mail( $sid, $approve ? 'change approved' : 'change denied', $email, $subject, tdt_ia_send( $email, $subject, $body ) );
			}
		}
		if ( 'pending' === ( $all[ $i ]['status'] ?? '' ) ) { $has_pending = true; }
	}
	update_post_meta( $sid, '_tdt_sub_ia_changes', $all );
	if ( $has_pending ) { update_post_meta( $sid, '_tdt_sub_ia_has_pending', '1' ); } else { delete_post_meta( $sid, '_tdt_sub_ia_has_pending' ); }
	return $acted;
}

/** Timer: decide every change whose wait is over. Runs from cron, and for a buyer whenever they open their page. */
function tdt_ia_sweep( $only_sid = 0 ) {
	$ids = $only_sid ? array( (int) $only_sid ) : get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 100, 'fields' => 'ids', 'meta_key' => '_tdt_sub_ia_has_pending', 'meta_value' => '1' ) );
	foreach ( (array) $ids as $sid ) {
		$tid = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
		foreach ( tdt_ia_changes( $sid ) as $c ) {
			if ( 'pending' !== ( $c['status'] ?? '' ) ) { continue; }
			$due   = (int) ( $c['due'] ?? ( (int) ( $c['created'] ?? 0 ) + TDT_IA_AUTO_SECS ) );
			if ( $due > time() ) { continue; }
			$flags = isset( $c['flags'] ) ? (array) $c['flags'] : tdt_ia_change_flags( $tid, (array) ( $c['fields'] ?? array() ) );
			$mod   = (string) ( $c['mod'] ?? '' );
			if ( $flags && 'ok' !== $mod ) { tdt_ia_decide_change( $sid, $c['id'], false, 'It could not be checked automatically. Please try again or write to us.' ); }
			else { tdt_ia_decide_change( $sid, $c['id'], true ); }
		}
	}
}
add_filter( 'cron_schedules', function ( $s ) { $s['tdt_ia_10min'] = array( 'interval' => 600, 'display' => 'Every 10 minutes (listing changes)' ); return $s; } );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'tdt_ia_sweep_tick' ) ) { wp_schedule_event( time() + 120, 'tdt_ia_10min', 'tdt_ia_sweep_tick' ); } } );
add_action( 'tdt_ia_sweep_tick', 'tdt_ia_sweep' );

add_action( 'admin_post_tdt_ia_change_decide', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$sid = absint( $_POST['sid'] ?? 0 );
	$cid = sanitize_text_field( wp_unslash( $_POST['cid'] ?? '' ) );
	check_admin_referer( 'tdt_ia_change_' . $sid . '_' . $cid );
	$approve = 'approve' === ( $_POST['decision'] ?? '' );
	$reason  = mb_substr( sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) ), 0, 200 );
	tdt_ia_decide_change( $sid, $cid, $approve, $reason );
	wp_safe_redirect( admin_url( 'edit.php?post_type=tdt_submission&page=tdt-ia-changes&done=1' ) );
	exit;
} );

/* Submissions list: an "Instant" column with the state. */
add_filter( 'manage_tdt_submission_posts_columns', function ( $cols ) { $cols['tdt_ia'] = 'Instant'; return $cols; } );
add_action( 'manage_tdt_submission_posts_custom_column', function ( $col, $post_id ) {
	if ( 'tdt_ia' !== $col ) { return; }
	if ( ! get_post_meta( $post_id, '_tdt_sub_instant', true ) ) { echo '—'; return; }
	$state  = (string) get_post_meta( $post_id, '_tdt_sub_ia_state', true ) ?: 'awaiting_payment';
	$colors = array( 'awaiting_payment' => '#71717A', 'draft_pending' => '#71717A', 'needs_manual_draft' => '#c0392b', 'live' => '#067a52', 'approved_live' => '#067a52', 'awaiting_review' => '#b45309', 'changes_requested' => '#9A4708' );
	printf( '<span title="Listing payment %s USD" style="color:%s;font-weight:600">&#9889; %s</span>', TDT_IA_LISTING_USD, esc_attr( $colors[ $state ] ?? '#555' ), esc_html( str_replace( '_', ' ', $state ) ) );
}, 10, 2 );

/* ============================================================ settings UI = */

add_action( 'admin_init', function () {
	register_setting( 'tdt_ia_group', TDT_IA_OPTION, array( 'sanitize_callback' => function ( $in ) {
		$cur = tdt_ia_settings();
		return array(
			'payment_link_url'      => esc_url_raw( $in['payment_link_url'] ?? $cur['payment_link_url'] ),
			'stripe_webhook_secret' => ( $in['stripe_webhook_secret'] ?? '' ) ? sanitize_text_field( $in['stripe_webhook_secret'] ) : $cur['stripe_webhook_secret'],
		);
	} ) );
} );

function tdt_ia_settings_page() {
	$s = tdt_ia_settings();
	?>
	<div class="wrap">
		<h1>Paid tool submissions</h1>
		<p>New submissions cost $<?php echo TDT_IA_LISTING_USD; ?> USD. The tool goes live when Stripe confirms payment. Buyers can request edits through <a href="<?php echo esc_url( tdt_ia_manage_url() ); ?>">Manage listing</a>. Track requests under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=tdt_submission&page=tdt-ia-changes' ) ); ?>">Listing changes</a>.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'tdt_ia_group' ); ?>
			<table class="form-table">
				<tr><th><label for="tdt-ia-whsec">Stripe webhook signing secret</label></th><td>
					<input type="password" id="tdt-ia-whsec" autocomplete="new-password" class="regular-text" name="<?php echo esc_attr( TDT_IA_OPTION ); ?>[stripe_webhook_secret]" placeholder="<?php echo $s['stripe_webhook_secret'] ? 'Configured, leave blank to keep' : 'whsec_…'; ?>">
					<p class="description">From the Stripe webhook pointed at <code><?php echo esc_html( rest_url( 'tdt-sub/v1/instant-stripe-webhook' ) ); ?></code> for <code>checkout.session.completed</code> and <code>checkout.session.async_payment_succeeded</code>.</p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>Sign-in</h2>
		<p>Buyers sign in with a one-time link or 6-digit code sent to their email. Google sign-in is not enabled: it needs a Google OAuth client ID (free, created in Google Cloud Console) and is a separate step.</p>
		<h2>Status</h2>
		<?php
		$ids = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_tdt_sub_instant', 'meta_value' => '1' ) );
		$counts = array();
		foreach ( (array) $ids as $pid ) { $st = (string) get_post_meta( $pid, '_tdt_sub_ia_state', true ) ?: 'unknown'; $counts[ $st ] = ( $counts[ $st ] ?? 0 ) + 1; }
		?>
		<p><?php echo count( (array) $ids ); ?> instant listings so far.</p>
		<?php if ( $counts ) : ?><ul><?php foreach ( $counts as $st => $n ) : ?><li><?php echo esc_html( str_replace( '_', ' ', $st ) ); ?>: <strong><?php echo (int) $n; ?></strong></li><?php endforeach; ?></ul><?php endif; ?>
	</div>
	<?php
}

/* ============================================ 7. make Sign in findable (once) == */
/* Adds "Sign in" to the header, the phone menu and the footer. Same idempotent
   one-time migration pattern snippet 392 uses; edit or remove the links later
   in Pages > Menu & footer links like any other. */
add_action( 'init', function () {
	if ( ! defined( 'TDT_SL_OPTION' ) || get_option( 'tdt_ia_signin_link_v1' ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; } // 392 not seeded yet; try again next load
	$has = function ( $list ) {
		foreach ( (array) $list as $it ) { if ( ( $it['url'] ?? '' ) === '/manage-listing/' ) { return true; } }
		return false;
	};
	$link = array( 'type' => 'link', 'label' => 'Sign in', 'url' => '/manage-listing/' );
	$before_button = function ( $list ) use ( $link ) {
		$list = array_values( (array) $list );
		foreach ( $list as $i => $it ) {
			if ( 'button' === ( $it['type'] ?? '' ) ) { array_splice( $list, $i, 0, array( $link ) ); return $list; }
		}
		$list[] = $link;
		return $list;
	};
	if ( ! $has( $d['desktop'] ?? array() ) ) { $d['desktop'] = $before_button( $d['desktop'] ?? array() ); }
	if ( ! $has( $d['mobile'] ?? array() ) ) { $d['mobile'] = $before_button( $d['mobile'] ?? array() ); }
	if ( isset( $d['footer']['columns'] ) ) {
		foreach ( $d['footer']['columns'] as $ci => $col ) {
			if ( 'Submit something' === ( $col['label'] ?? '' ) && ! $has( $col['children'] ?? array() ) ) {
				$d['footer']['columns'][ $ci ]['children'][] = array( 'type' => 'link', 'label' => 'Sign in / manage your listing', 'url' => '/manage-listing/' );
			}
		}
	}
	update_option( TDT_SL_OPTION, $d );
	update_option( 'tdt_ia_signin_link_v1', time(), false );
	do_action( 'litespeed_purge_all' );
}, 30 );
