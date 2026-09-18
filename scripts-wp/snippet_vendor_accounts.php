<?php
/**
 * The Design Tools — Vendor accounts (v0.1, IN DEVELOPMENT — not deployed)
 *
 * Self-service accounts for businesses that advertise on the site: sponsor
 * slots, the Verified Directory, the Job Board. A vendor signs in with a
 * magic link or Google, and sees their plan/status/renewal date. Nothing
 * else — no bookmarks, no ratings, no public "member" features. That is a
 * separate, still-undeployed idea (see snippet_membership_auth.php /
 * 10-MEMBERSHIP-SIGNIN.md) and this file does not depend on it.
 *
 * Payment is Stripe, but this file never builds a checkout UI. Products and
 * prices are created in the Stripe Dashboard as Payment Links (no code) —
 * see 11-VENDOR-ACCOUNTS.md for the exact steps. This snippet only:
 *   1. signs the vendor in (magic link email / Google OAuth),
 *   2. listens for a Stripe webhook and matches the paying email to a WP
 *      user, storing plan/status/renewal date as user meta,
 *   3. renders that status back to the vendor, and to you in wp-admin.
 *
 * Billing changes (cancel, update card) go through Stripe's own Customer
 * Portal — also no code, just a link. Nothing here ever touches a card
 * number.
 *
 * REST namespace tdt/v3 (deliberately not tdt/v2 — that is the separate,
 * still-draft general-member snippet; keeping them on different namespaces
 * means either can be deployed without the other and they cannot collide).
 *
 * Shares the Google OAuth client (tdt_oauth_google_id/secret) with that
 * other snippet if it's ever deployed too — Google OAuth apps allow more
 * than one redirect URI, so both can register their own callback under the
 * same app. See the settings section at the bottom of this file.
 *
 * Deploy only once Google + Stripe are configured (11-VENDOR-ACCOUNTS.md):
 *   python3 scripts-wp/deploy_new_snippet.py --name "Vendor Accounts" \
 *           --file scripts-wp/snippet_vendor_accounts.php --scope global
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

/* ======================================================================
 * Auth helpers (magic link + Google) — trimmed copy of the pattern in
 * snippet_membership_auth.php: same token/session mechanics, GitHub and the
 * bookmark/rating/submission-limit endpoints dropped as out of scope here.
 * ====================================================================== */

function tdt_vendor_token( $uid ) {
	$token = wp_generate_password( 32, false );
	update_user_meta( $uid, 'tdt_vendor_magic_token', wp_hash( $token ) );
	update_user_meta( $uid, 'tdt_vendor_magic_expiry', time() + 15 * MINUTE_IN_SECONDS );
	return $token;
}

function tdt_vendor_check_token( $uid, $token ) {
	if ( ! $uid || ! $token ) { return false; }
	$hash = get_user_meta( $uid, 'tdt_vendor_magic_token', true );
	$exp  = (int) get_user_meta( $uid, 'tdt_vendor_magic_expiry', true );
	if ( ! $hash || $exp < time() ) { return false; }
	if ( ! hash_equals( (string) $hash, wp_hash( (string) $token ) ) ) { return false; }
	delete_user_meta( $uid, 'tdt_vendor_magic_token' );
	delete_user_meta( $uid, 'tdt_vendor_magic_expiry' );
	return true;
}

/** Find or create a subscriber-role user by email. */
function tdt_vendor_find_or_create_user( $email ) {
	$user = get_user_by( 'email', $email );
	if ( $user ) { return $user; }
	$parts = explode( '@', $email );
	$name  = sanitize_user( $parts[0], true );
	$name  = $name ?: 'vendor';
	$uid   = wp_insert_user( array(
		'user_login'   => $name . '_' . wp_generate_password( 4, false ),
		'user_email'   => $email,
		'user_pass'    => wp_generate_password( 24, true ),
		'display_name' => $parts[0],
		'role'         => 'subscriber',
	) );
	if ( is_wp_error( $uid ) ) { return $uid; }
	update_user_meta( $uid, 'tdt_vendor_since', time() );
	return get_user_by( 'id', $uid );
}

function tdt_vendor_deny( $code, $message, $status ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

function tdt_vendor_logged_in() {
	return is_user_logged_in();
}

function tdt_vendor_nonce_ok( $req ) {
	$nonce = $req->get_header( 'X-WP-Nonce' ) ?: (string) $req->get_param( '_wpnonce' );
	return (bool) wp_verify_nonce( $nonce, 'wp_rest' );
}

/* ======================================================================
 * Vendor status — reads the plan/status a Stripe webhook (below) wrote to
 * user meta, with a manual override for deals arranged outside Stripe
 * (exactly how sponsor slots are sold today — see snippet_sponsor_slots.php).
 * ====================================================================== */

function tdt_vendor_status_for( $uid ) {
	$override = get_user_meta( $uid, 'tdt_vendor_override', true ); // '', 'active', 'canceled'
	$status   = $override ?: get_user_meta( $uid, 'tdt_stripe_status', true );
	$plan     = get_user_meta( $uid, 'tdt_stripe_plan', true );
	$period   = (int) get_user_meta( $uid, 'tdt_stripe_period_end', true );
	return array(
		'plan'          => $plan ?: '',
		'status'        => $status ?: 'none',
		'is_active'     => in_array( $status, array( 'active', 'trialing' ), true ),
		'renews_at'     => $period ? gmdate( 'Y-m-d', $period ) : '',
		'manual'        => (bool) $override,
		'stripe_customer' => get_user_meta( $uid, 'tdt_stripe_customer_id', true ),
	);
}

/** Find the WP user carrying a given Stripe customer id, if any. */
function tdt_vendor_find_by_customer( $customer_id ) {
	if ( ! $customer_id ) { return null; }
	$users = get_users( array(
		'meta_key'   => 'tdt_stripe_customer_id',
		'meta_value' => $customer_id,
		'number'     => 1,
		'fields'     => 'all',
	) );
	return $users ? $users[0] : null;
}

/* ======================================================================
 * REST routes (namespace tdt/v3)
 * ====================================================================== */

add_action( 'rest_api_init', function () {

	/* ------------------------------------------------ magic link */
	register_rest_route( 'tdt/v3', '/auth/magic-link', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'args'                => array(
			'email' => array( 'required' => true, 'type' => 'string' ),
			'next'  => array( 'type' => 'string', 'default' => '/' ),
		),
		'callback' => function ( $req ) {
			$email = sanitize_email( $req->get_param( 'email' ) );
			$next  = esc_url_raw( wp_unslash( $req->get_param( 'next' ) ) );

			if ( ! is_email( $email ) ) {
				return tdt_vendor_deny( 'invalid_email', 'That email does not look right.', 400 );
			}
			if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'vendor_magic_link', 3, 5 * MINUTE_IN_SECONDS ) ) {
				return tdt_vendor_deny( 'tdt_rate_limited', 'Too many sign-in requests. Please try again in a few minutes.', 429 );
			}

			$user = tdt_vendor_find_or_create_user( $email );
			if ( is_wp_error( $user ) ) {
				return tdt_vendor_deny( 'user_create_failed', 'We could not create your account. Please try again.', 500 );
			}

			$token = tdt_vendor_token( $user->ID );
			$link  = add_query_arg(
				array( 'token' => rawurlencode( $token ), 'email' => rawurlencode( $email ), 'next' => rawurlencode( $next ) ),
				home_url( '/wp-json/tdt/v3/auth/verify' )
			);

			$subject = 'Sign in to your The Design Tools vendor account';
			$body    = "Hi " . esc_html( $user->display_name ) . ",\n\n"
				. "Here is your sign-in link (valid for 15 minutes):\n"
				. esc_url( $link ) . "\n\n"
				. "If you did not request this, you can ignore this email.\n\n"
				. "— The Design Tools team";
			wp_mail( $email, $subject, $body );

			return array( 'ok' => true, 'sent' => true, 'hint' => 'Check your inbox — the link is valid for 15 minutes.' );
		},
	) );

	/* ------------------------------------------------ verify (magic link) */
	register_rest_route( 'tdt/v3', '/auth/verify', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'token' => array( 'required' => true, 'type' => 'string' ),
			'email' => array( 'required' => true, 'type' => 'string' ),
			'next'  => array( 'type' => 'string', 'default' => '/' ),
		),
		'callback' => function ( $req ) {
			$token = sanitize_text_field( wp_unslash( $req->get_param( 'token' ) ) );
			$email = sanitize_email( $req->get_param( 'email' ) );
			$next  = esc_url_raw( wp_unslash( $req->get_param( 'next' ) ) );
			if ( ! is_email( $email ) ) {
				return tdt_vendor_deny( 'invalid_email', 'That email does not look right.', 400 );
			}
			$user = get_user_by( 'email', $email );
			if ( ! $user || ! tdt_vendor_check_token( $user->ID, $token ) ) {
				return tdt_vendor_deny( 'invalid_token', 'This sign-in link is invalid or has expired. Request a new one.', 401 );
			}
			wp_set_auth_cookie( $user->ID, true );
			update_user_meta( $user->ID, 'tdt_vendor_last_login', time() );
			wp_safe_redirect( $next ?: home_url( '/' ) );
			exit;
		},
	) );

	/* ------------------------------------------------ me (session + vendor status) */
	register_rest_route( 'tdt/v3', '/auth/me', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback' => function () {
			if ( ! is_user_logged_in() ) {
				return tdt_vendor_deny( 'not_logged_in', 'You are not signed in.', 401 );
			}
			$uid  = get_current_user_id();
			$user = wp_get_current_user();
			return array_merge(
				array(
					'id'    => $uid,
					'name'  => $user->display_name,
					'email' => $user->user_email,
					'nonce' => wp_create_nonce( 'wp_rest' ),
				),
				tdt_vendor_status_for( $uid ),
				array( 'placements' => tdt_vendor_placements_for( $uid ) )
			);
		},
	) );

	/* ------------------------------------------------ logout */
	register_rest_route( 'tdt/v3', '/auth/logout', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback' => function () {
			wp_logout();
			return array( 'ok' => true );
		},
	) );

	/* ------------------------------------------------ Google OAuth */
	register_rest_route( 'tdt/v3', '/auth/google', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'tdt_vendor_social_start',
	) );
	register_rest_route( 'tdt/v3', '/auth/callback/google', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'tdt_vendor_social_callback',
	) );

	/* ------------------------------------------------ Stripe webhook */
	register_rest_route( 'tdt/v3', '/stripe/webhook', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true', // verified by signature inside, not by WP auth
		'callback'            => 'tdt_vendor_stripe_webhook',
	) );
} );

/* ======================================================================
 * Google OAuth — same client credentials as snippet_membership_auth.php
 * (tdt_oauth_google_id/secret), different callback URL, so both snippets
 * can use one Google Cloud OAuth app.
 * ====================================================================== */

function tdt_vendor_social_start() {
	$id  = get_option( 'tdt_oauth_google_id' );
	$sec = get_option( 'tdt_oauth_google_secret' );
	if ( ! $id || ! $sec ) {
		return tdt_vendor_deny( 'not_configured', 'Google sign-in is not configured yet.', 501 );
	}
	$state = wp_generate_password( 24, false );
	set_transient( 'tdt_vendor_oauth_state_' . $state, time(), 10 * MINUTE_IN_SECONDS );
	$next = isset( $_GET['next'] ) ? esc_url_raw( wp_unslash( $_GET['next'] ) ) : home_url( '/' );

	$url = add_query_arg( array(
		'client_id'     => $id,
		'redirect_uri'  => home_url( '/wp-json/tdt/v3/auth/callback/google' ),
		'response_type' => 'code',
		'scope'         => 'openid email profile',
		'state'         => $state . '|' . rawurlencode( $next ),
		'prompt'        => 'select_account',
	), 'https://accounts.google.com/o/oauth2/v2/auth' );
	wp_redirect( $url );
	exit;
}

function tdt_vendor_social_callback( $req ) {
	$code  = sanitize_text_field( wp_unslash( $req->get_param( 'code' ) ) );
	$state = sanitize_text_field( wp_unslash( $req->get_param( 'state' ) ) );
	if ( ! $code || ! $state ) {
		return tdt_vendor_deny( 'bad_callback', 'Missing code or state.', 400 );
	}
	list( $st, $next ) = array_pad( explode( '|', $state, 2 ), 2, '' );
	if ( ! get_transient( 'tdt_vendor_oauth_state_' . $st ) ) {
		return tdt_vendor_deny( 'bad_state', 'State mismatch — start sign-in again.', 403 );
	}
	delete_transient( 'tdt_vendor_oauth_state_' . $st );

	$id  = get_option( 'tdt_oauth_google_id' );
	$sec = get_option( 'tdt_oauth_google_secret' );

	$resp = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
		'timeout' => 15,
		'body'    => array(
			'code'          => $code,
			'client_id'     => $id,
			'client_secret' => $sec,
			'redirect_uri'  => home_url( '/wp-json/tdt/v3/auth/callback/google' ),
			'grant_type'    => 'authorization_code',
		),
	) );
	if ( is_wp_error( $resp ) ) { return tdt_vendor_deny( 'token_failed', 'Could not reach Google.', 502 ); }
	$tok = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( empty( $tok['access_token'] ) ) { return tdt_vendor_deny( 'token_failed', 'Google did not return a token.', 401 ); }

	$info = wp_remote_get( 'https://www.googleapis.com/oauth2/v2/userinfo?alt=json&access_token=' . rawurlencode( $tok['access_token'] ), array( 'timeout' => 15 ) );
	$g    = json_decode( wp_remote_retrieve_body( $info ), true );
	$email = isset( $g['email'] ) ? sanitize_email( $g['email'] ) : '';
	$name  = isset( $g['name'] ) ? sanitize_text_field( $g['name'] ) : '';

	if ( ! is_email( $email ) ) {
		return tdt_vendor_deny( 'no_email', 'We could not get a verified email from Google.', 401 );
	}
	$user = tdt_vendor_find_or_create_user( $email );
	if ( is_wp_error( $user ) ) {
		return tdt_vendor_deny( 'user_create_failed', 'We could not create your account.', 500 );
	}
	if ( $name && ! get_user_meta( $user->ID, 'tdt_vendor_display_name_set', true ) ) {
		wp_update_user( array( 'ID' => $user->ID, 'display_name' => $name ) );
		update_user_meta( $user->ID, 'tdt_vendor_display_name_set', 'yes' );
	}
	wp_set_auth_cookie( $user->ID, true );
	update_user_meta( $user->ID, 'tdt_vendor_last_login', time() );
	wp_safe_redirect( $next ?: home_url( '/' ) );
	exit;
}

/* ======================================================================
 * Stripe webhook — the only place Stripe touches this site. No SDK: the
 * signature check below is Stripe's own documented HMAC scheme
 * (https://stripe.com/docs/webhooks/signatures#verify-manually), so this
 * has no Composer/vendor dependency, matching how every other snippet here
 * is a single self-contained file.
 *
 * Handles just enough to keep an account's plan/status current:
 *   checkout.session.completed / .async_payment_succeeded
 *     -> a payment landed (async fires later for delayed methods like bank
 *        debits). Match the WP user: prefer client_reference_id (an exact
 *        WP user id — set this on any Payment Link URL you show to a
 *        signed-in vendor as "?client_reference_id=123", see
 *        11-VENDOR-ACCOUNTS.md), else find-or-create by the email Stripe
 *        collected. Save the Stripe customer id, then:
 *          - subscription attached -> pull its status/renewal from the API.
 *          - one-time (e.g. a Job Board post) -> no subscription object
 *            exists, so this reads the line item name for a plan label and
 *            marks the account active. It does NOT know how long a one-time
 *            purchase should last (that's product-specific) — see the
 *            "known limitation" note in 11-VENDOR-ACCOUNTS.md.
 *   customer.subscription.updated/deleted -> renewal, plan change,
 *                                    cancellation: find the user by their
 *                                    stored customer id and refresh status.
 * ====================================================================== */

function tdt_vendor_stripe_verify_sig( $payload, $sig_header, $secret ) {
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

/** GET https://api.stripe.com/v1/... with the secret key — the only Stripe API calls this file makes. */
function tdt_vendor_stripe_get( $path ) {
	$key = get_option( 'tdt_stripe_secret_key' );
	if ( ! $key ) { return null; }
	$resp = wp_remote_get( 'https://api.stripe.com/v1/' . ltrim( $path, '/' ), array(
		'timeout' => 15,
		'headers' => array( 'Authorization' => 'Bearer ' . $key ),
	) );
	if ( is_wp_error( $resp ) ) { return null; }
	return json_decode( wp_remote_retrieve_body( $resp ), true );
}

/** Save a subscription object's status/plan/renewal onto a WP user. */
function tdt_vendor_apply_subscription( $uid, $sub ) {
	if ( ! $uid || ! is_array( $sub ) ) { return; }
	update_user_meta( $uid, 'tdt_stripe_subscription_id', isset( $sub['id'] ) ? $sub['id'] : '' );
	update_user_meta( $uid, 'tdt_stripe_status', isset( $sub['status'] ) ? $sub['status'] : '' );
	update_user_meta( $uid, 'tdt_stripe_period_end', isset( $sub['current_period_end'] ) ? (int) $sub['current_period_end'] : 0 );
	$plan = '';
	if ( ! empty( $sub['items']['data'][0]['price'] ) ) {
		$price = $sub['items']['data'][0]['price'];
		$plan  = ! empty( $price['nickname'] ) ? $price['nickname'] : ( isset( $price['id'] ) ? $price['id'] : '' );
	}
	if ( $plan ) { update_user_meta( $uid, 'tdt_stripe_plan', $plan ); }
}

/** Mark a one-time (non-subscription) purchase active, with a best-effort plan label. */
function tdt_vendor_apply_one_time( $uid, $session_id ) {
	if ( ! $uid ) { return; }
	update_user_meta( $uid, 'tdt_stripe_subscription_id', '' );
	update_user_meta( $uid, 'tdt_stripe_status', 'active' );
	// No generic way to know a one-time product's duration from the webhook
	// alone — left at 0 (shown as "—") until a per-product expiry is built.
	update_user_meta( $uid, 'tdt_stripe_period_end', 0 );

	$plan = '';
	if ( $session_id ) {
		$items = tdt_vendor_stripe_get( '/checkout/sessions/' . rawurlencode( $session_id ) . '/line_items' );
		if ( ! empty( $items['data'][0]['description'] ) ) {
			$plan = $items['data'][0]['description'];
		}
	}
	if ( $plan ) { update_user_meta( $uid, 'tdt_stripe_plan', $plan ); }
}

/** Match a checkout session to a WP user: client_reference_id if present and valid, else email. */
function tdt_vendor_match_session_user( $object ) {
	$ref = isset( $object['client_reference_id'] ) ? (string) $object['client_reference_id'] : '';
	if ( ctype_digit( $ref ) ) {
		$user = get_user_by( 'id', (int) $ref );
		if ( $user ) { return $user; }
	}
	$email = '';
	if ( ! empty( $object['customer_details']['email'] ) ) {
		$email = sanitize_email( $object['customer_details']['email'] );
	} elseif ( ! empty( $object['customer_email'] ) ) {
		$email = sanitize_email( $object['customer_email'] );
	}
	if ( ! is_email( $email ) ) { return null; }
	$user = tdt_vendor_find_or_create_user( $email );
	return is_wp_error( $user ) ? null : $user;
}

function tdt_vendor_handle_checkout_session( $object ) {
	// A subscription-mode session always gets a `customer`; a one-time (payment
	// mode) session usually doesn't unless customer_creation is forced — so
	// matching by customer id first would silently skip every one-time
	// purchase (Blog Sponsorship, Job Board later). Match by user first
	// (client_reference_id or email, neither of which need a customer id),
	// then record the customer id if Stripe happened to give us one.
	$user = tdt_vendor_match_session_user( $object );
	if ( ! $user ) {
		return array( 'ok' => true, 'skipped' => 'no matching or creatable vendor' );
	}
	$customer_id = isset( $object['customer'] ) ? $object['customer'] : '';
	if ( $customer_id ) {
		update_user_meta( $user->ID, 'tdt_stripe_customer_id', $customer_id );
	}

	$sub_id = isset( $object['subscription'] ) ? $object['subscription'] : '';
	if ( $sub_id ) {
		$sub = tdt_vendor_stripe_get( '/subscriptions/' . rawurlencode( $sub_id ) );
		if ( $sub ) { tdt_vendor_apply_subscription( $user->ID, $sub ); }
	} else {
		tdt_vendor_apply_one_time( $user->ID, isset( $object['id'] ) ? $object['id'] : '' );
	}
	tdt_vendor_dispatch_fulfillment( $user, $object );
	return array( 'ok' => true );
}

function tdt_vendor_stripe_webhook( $req ) {
	$secret = get_option( 'tdt_stripe_webhook_secret' );
	$payload = $req->get_body();
	$sig     = $req->get_header( 'stripe-signature' );

	if ( ! tdt_vendor_stripe_verify_sig( $payload, $sig, $secret ) ) {
		return tdt_vendor_deny( 'bad_signature', 'Signature verification failed.', 400 );
	}
	$event = json_decode( $payload, true );
	if ( ! is_array( $event ) || empty( $event['type'] ) ) {
		return tdt_vendor_deny( 'bad_payload', 'Could not parse event.', 400 );
	}
	$type   = $event['type'];
	$object = isset( $event['data']['object'] ) ? $event['data']['object'] : array();

	// .completed covers instant methods (cards); .async_payment_succeeded
	// fires later for delayed methods (bank debits, vouchers) — same handling.
	if ( in_array( $type, array( 'checkout.session.completed', 'checkout.session.async_payment_succeeded' ), true ) ) {
		return tdt_vendor_handle_checkout_session( $object );
	}

	if ( in_array( $type, array( 'customer.subscription.updated', 'customer.subscription.deleted' ), true ) ) {
		$customer_id = isset( $object['customer'] ) ? $object['customer'] : '';
		$user = tdt_vendor_find_by_customer( $customer_id );
		if ( ! $user ) {
			return array( 'ok' => true, 'skipped' => 'no matching vendor for this customer' );
		}
		tdt_vendor_apply_subscription( $user->ID, $object );
		return array( 'ok' => true );
	}

	return array( 'ok' => true, 'ignored' => $type );
}

/* ======================================================================
 * Placement fulfillment — the part that turns "paid" into "live on the
 * site". Only fires when the Payment Link used is one you've mapped to a
 * placement type in Settings → General (see 11-VENDOR-ACCOUNTS.md); a plain
 * subscription Payment Link with no mapping just updates status (above) and
 * nothing here runs. Each product writes into the SAME system you already
 * manage by hand today (tdt_sponsor, the ad-slots option, tdt_partner) —
 * nothing here is a parallel structure. Idempotent: a redelivered webhook
 * for a session already fulfilled is a no-op.
 * ====================================================================== */

/** Which Payment Link (by its plink_... id) maps to which placement type. */
function tdt_vendor_placement_map() {
	$pairs = array(
		'tdt_vendor_link_sponsor_slot'     => 'sponsor_slot',
		'tdt_vendor_link_homepage_feature' => 'homepage_feature',
		'tdt_vendor_link_partner_discount' => 'partner_discount',
		'tdt_vendor_link_blog_sponsorship' => 'blog_sponsorship',
	);
	$map = array();
	foreach ( $pairs as $opt => $type ) {
		$id = trim( (string) get_option( $opt ) );
		if ( $id ) { $map[ $id ] = $type; }
	}
	return $map;
}

/** Payment Link "custom fields" (Dashboard → your link → Collect information) as key => value. */
function tdt_vendor_custom_fields( $object ) {
	$out = array();
	if ( empty( $object['custom_fields'] ) || ! is_array( $object['custom_fields'] ) ) { return $out; }
	foreach ( $object['custom_fields'] as $f ) {
		$key = isset( $f['key'] ) ? $f['key'] : '';
		if ( ! $key ) { continue; }
		$type = isset( $f['type'] ) ? $f['type'] : 'text';
		$val  = '';
		if ( 'dropdown' === $type && isset( $f['dropdown']['value'] ) ) { $val = $f['dropdown']['value']; }
		elseif ( 'numeric' === $type && isset( $f['numeric']['value'] ) ) { $val = $f['numeric']['value']; }
		elseif ( isset( $f['text']['value'] ) ) { $val = $f['text']['value']; }
		$out[ $key ] = sanitize_text_field( (string) $val );
	}
	return $out;
}

function tdt_vendor_notify_admin( $subject, $body ) {
	wp_mail( 'hello@thedesigntools.site', '[Vendor accounts] ' . $subject, $body );
}

function tdt_vendor_placements_for( $uid ) {
	$v = get_user_meta( $uid, 'tdt_vendor_placements', true );
	return is_array( $v ) ? $v : array();
}

/** Keep the vendor's last 20 placements (for their account page), newest first. */
function tdt_vendor_log_placement( $uid, $entry ) {
	$list = tdt_vendor_placements_for( $uid );
	$entry['at'] = time();
	array_unshift( $list, $entry );
	update_user_meta( $uid, 'tdt_vendor_placements', array_slice( $list, 0, 20 ) );
}

/* -------------------------------------------------- one fulfiller per placement type */

/** Sponsor slot — writes a live tdt_sponsor post, self-expiring like every other sponsor. */
function tdt_vendor_fulfill_sponsor_slot( $user, $fields ) {
	$name = ! empty( $fields['business_name'] ) ? sanitize_text_field( $fields['business_name'] ) : $user->display_name;
	$url  = ! empty( $fields['sponsor_url'] ) ? esc_url_raw( $fields['sponsor_url'] ) : '';
	$tag  = ! empty( $fields['sponsor_tagline'] ) ? sanitize_text_field( $fields['sponsor_tagline'] ) : '';

	if ( ! $url ) {
		tdt_vendor_notify_admin( 'Sponsor slot purchase missing a URL', "Vendor {$user->user_email} paid for a sponsor slot but no sponsor_url custom field came through on the Payment Link. Handle manually in Sponsor Slots." );
		return array( 'label' => 'Sponsor slot', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'No URL provided' );
	}

	$cap  = function_exists( 'tdt_slots_cfg' ) ? (int) tdt_slots_cfg()['total'] : 0;
	$live = function_exists( 'tdt_slots_sponsors' ) ? count( tdt_slots_sponsors() ) : 0;
	$full = $cap && $live >= $cap;

	$post_id = wp_insert_post( array(
		'post_type'   => 'tdt_sponsor',
		'post_status' => $full ? 'pending' : 'publish',
		'post_title'  => $name,
	) );
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		tdt_vendor_notify_admin( 'Sponsor slot creation failed', "Vendor {$user->user_email} paid for a sponsor slot but the post could not be created. Handle manually." );
		return array( 'label' => 'Sponsor slot', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'Creation failed' );
	}
	$expires = strtotime( current_time( 'Y-m-d' ) . ' +28 days' );
	update_post_meta( $post_id, 'sponsor_url', $url );
	update_post_meta( $post_id, 'sponsor_tagline', $tag );
	update_post_meta( $post_id, 'sponsor_starts', current_time( 'Y-m-d' ) );
	update_post_meta( $post_id, 'sponsor_ends', gmdate( 'Y-m-d', $expires ) );
	update_post_meta( $post_id, '_tdt_vendor_user_id', $user->ID );
	// A one-time payment, not a subscription — Stripe never charges again.
	// This is only how long the placement itself stays live; store it on the
	// account so the vendor sees an accurate "active until", not a renewal.
	update_user_meta( $user->ID, 'tdt_stripe_period_end', $expires );

	if ( $full ) {
		tdt_vendor_notify_admin( 'Sponsor slots full — new purchase waiting', "Vendor {$user->user_email} ({$name}) paid for a sponsor slot but all {$cap} slots are currently taken. Saved as Pending — review in Sponsor Slots." );
		return array( 'label' => 'Sponsor slot', 'status' => 'needs_attention', 'post_id' => (int) $post_id, 'note' => 'Slots full — pending your review' );
	}
	return array( 'label' => 'Sponsor slot', 'status' => 'published', 'post_id' => (int) $post_id, 'note' => 'Live for 4 weeks' );
}

/** Homepage feature — points an existing homepage ad slot at the vendor's own tool listing. */
function tdt_vendor_fulfill_homepage_feature( $user, $fields ) {
	$slug = ! empty( $fields['tool_slug'] ) ? sanitize_title( $fields['tool_slug'] ) : '';
	if ( ! $slug ) {
		tdt_vendor_notify_admin( 'Homepage feature purchase missing a tool', "Vendor {$user->user_email} paid for a homepage feature but no tool_slug custom field came through. Handle manually in Sponsored Placements." );
		return array( 'label' => 'Homepage feature', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'No tool specified' );
	}
	$tool = get_page_by_path( $slug, OBJECT, 'tool' );
	if ( ! $tool || 'publish' !== $tool->post_status ) {
		tdt_vendor_notify_admin( 'Homepage feature: tool not found', "Vendor {$user->user_email} paid for a homepage feature pointing at tool slug '{$slug}', which isn't a published tool on the site. It needs to be submitted/published first — handle manually." );
		return array( 'label' => 'Homepage feature', 'status' => 'needs_attention', 'post_id' => 0, 'note' => "Tool '{$slug}' not found" );
	}
	if ( ! function_exists( 'tdt_ad_slots_next_free' ) || ! function_exists( 'tdt_ad_slots_set' ) ) {
		tdt_vendor_notify_admin( 'Homepage feature: placements system unavailable', "Vendor {$user->user_email} paid for a homepage feature but the Sponsored Placements snippet (tool rendering) isn't active. Handle manually." );
		return array( 'label' => 'Homepage feature', 'status' => 'needs_attention', 'post_id' => $tool->ID, 'note' => 'Placements system unavailable' );
	}
	$key = tdt_ad_slots_next_free();
	if ( ! $key ) {
		tdt_vendor_notify_admin( 'Homepage feature: both slots taken', "Vendor {$user->user_email} paid for a homepage feature but both homepage slots are currently occupied and not yet expired. Handle manually in Sponsored Placements." );
		return array( 'label' => 'Homepage feature', 'status' => 'needs_attention', 'post_id' => $tool->ID, 'note' => 'Both slots occupied' );
	}
	$expires = strtotime( current_time( 'Y-m-d' ) . ' +28 days' );
	tdt_ad_slots_set( $key, $tool->ID, $expires );
	// One-time payment — see the matching note in tdt_vendor_fulfill_sponsor_slot().
	update_user_meta( $user->ID, 'tdt_stripe_period_end', $expires );
	return array( 'label' => 'Homepage feature', 'status' => 'published', 'post_id' => $tool->ID, 'note' => 'Live for 4 weeks' );
}

/** Partner discount — writes a live tdt_partner post with a discount code + expiry. */
function tdt_vendor_fulfill_partner_discount( $user, $fields ) {
	$name = ! empty( $fields['business_name'] ) ? sanitize_text_field( $fields['business_name'] ) : $user->display_name;
	$url  = ! empty( $fields['partner_url'] ) ? esc_url_raw( $fields['partner_url'] ) : '';
	$code = ! empty( $fields['discount_code'] ) ? sanitize_text_field( $fields['discount_code'] ) : '';
	$tag  = ! empty( $fields['partner_tagline'] ) ? sanitize_text_field( $fields['partner_tagline'] ) : '';

	if ( ! $url || ! $tag ) {
		tdt_vendor_notify_admin( 'Partner discount purchase missing details', "Vendor {$user->user_email} paid for a Partner Discounts card but partner_url or partner_tagline is missing from the Payment Link's custom fields. Handle manually in Partner Offers." );
		return array( 'label' => 'Partner discount', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'Missing required fields' );
	}
	$post_id = wp_insert_post( array( 'post_type' => 'tdt_partner', 'post_status' => 'publish', 'post_title' => $name ) );
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		tdt_vendor_notify_admin( 'Partner discount creation failed', "Vendor {$user->user_email} paid for a Partner Discounts card but the post could not be created. Handle manually." );
		return array( 'label' => 'Partner discount', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'Creation failed' );
	}
	$expires = strtotime( current_time( 'Y-m-d' ) . ' +28 days' );
	update_post_meta( $post_id, 'partner_tagline', $tag );
	update_post_meta( $post_id, 'partner_url', $url );
	if ( $code ) { update_post_meta( $post_id, 'partner_discount_code', $code ); }
	update_post_meta( $post_id, 'partner_expires', gmdate( 'Y-m-d', $expires ) );
	update_post_meta( $post_id, '_tdt_vendor_user_id', $user->ID );
	// One-time payment — see the matching note in tdt_vendor_fulfill_sponsor_slot().
	update_user_meta( $user->ID, 'tdt_stripe_period_end', $expires );
	return array( 'label' => 'Partner discount', 'status' => 'published', 'post_id' => (int) $post_id, 'note' => 'Live for 4 weeks' );
}

/**
 * Blog sponsorship — AI-drafts an article from the vendor's brief using the
 * same shared AI connection as the rest of the site (tdt_ca_llm, snippet
 * 339), and ALWAYS saves it as a draft + emails you. It never publishes
 * itself — matching every other AI-written or user-submitted thing on this
 * site (autopilot posts, tool/prompt submissions). A sponsor paying for a
 * placement is not a reason to skip the one human check everything else gets.
 */
function tdt_vendor_fulfill_blog_sponsorship( $user, $fields ) {
	$company = ! empty( $fields['company_name'] ) ? sanitize_text_field( $fields['company_name'] ) : $user->display_name;
	$brief   = ! empty( $fields['blog_brief'] ) ? sanitize_text_field( $fields['blog_brief'] ) : '';

	if ( ! $brief ) {
		tdt_vendor_notify_admin( 'Blog sponsorship purchase missing a brief', "Vendor {$user->user_email} ({$company}) paid for a sponsored blog article but no brief came through. Email them for details, then draft it manually." );
		return array( 'label' => 'Blog sponsorship', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'No brief provided' );
	}
	if ( ! function_exists( 'tdt_ca_llm' ) ) {
		tdt_vendor_notify_admin( 'Blog sponsorship: AI writer unavailable', "Vendor {$user->user_email} ({$company}) paid for a sponsored blog article, but the AI Content Autopilot snippet isn't active so it can't be drafted automatically.\n\nBrief:\n{$brief}" );
		return array( 'label' => 'Blog sponsorship', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'AI writer unavailable' );
	}

	$system = 'You write a single sponsored blog article for The Design Tools, a directory and resource hub for designers. '
		. 'The article is paid content from an advertiser, clearly about their product/company, written in an editorial, '
		. 'genuinely helpful tone — not a press release, no exaggerated claims. '
		. 'Respond ONLY as JSON: {"title": "...", "content_html": "..."}. content_html is the full article body as clean '
		. 'HTML (headings, paragraphs, lists) — no <html>/<body> wrapper, no markdown.';
	$user_prompt = "Sponsor: {$company}\n\nBrief from the sponsor:\n{$brief}\n\nWrite a 500-800 word article a designer would actually want to read.";

	try {
		$raw = tdt_ca_llm( $system, $user_prompt, true );
	} catch ( Exception $e ) {
		tdt_vendor_notify_admin( 'Blog sponsorship: AI draft failed', "Vendor {$user->user_email} ({$company}) paid for a sponsored blog article. AI drafting failed: " . $e->getMessage() . "\n\nBrief:\n{$brief}" );
		return array( 'label' => 'Blog sponsorship', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'AI drafting failed' );
	}
	$data  = json_decode( $raw, true );
	$title = ! empty( $data['title'] ) ? sanitize_text_field( $data['title'] ) : ( $company . ': sponsored feature' );
	$html  = ! empty( $data['content_html'] ) ? wp_kses_post( $data['content_html'] ) : '';
	if ( ! $html ) {
		tdt_vendor_notify_admin( 'Blog sponsorship: AI draft empty', "Vendor {$user->user_email} ({$company}) paid for a sponsored blog article. The AI response didn't parse into usable content — draft it manually.\n\nBrief:\n{$brief}\n\nRaw AI response:\n" . substr( $raw, 0, 2000 ) );
		return array( 'label' => 'Blog sponsorship', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'AI draft unusable' );
	}

	$post_id = wp_insert_post( array(
		'post_type'    => 'post',
		'post_status'  => 'draft', // always human-reviewed — never auto-published
		'post_title'   => $title,
		'post_content' => $html,
	) );
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		tdt_vendor_notify_admin( 'Blog sponsorship: draft could not be saved', "Vendor {$user->user_email} ({$company}) paid and an article was written but could not be saved as a post.\n\nBrief:\n{$brief}\n\nDraft:\n" . substr( $html, 0, 3000 ) );
		return array( 'label' => 'Blog sponsorship', 'status' => 'needs_attention', 'post_id' => 0, 'note' => 'Could not save draft' );
	}
	update_post_meta( $post_id, '_tdt_sponsored_by', $user->ID );
	update_post_meta( $post_id, '_tdt_sponsor_company', $company );
	$edit_link = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	tdt_vendor_notify_admin( 'Sponsored article ready for review: ' . $title, "A sponsored blog article for {$company} (paid by {$user->user_email}) has been AI-drafted and is waiting for your review before it can publish:\n\n{$edit_link}" );
	return array( 'label' => 'Blog sponsorship', 'status' => 'draft_pending_review', 'post_id' => (int) $post_id, 'note' => 'Drafted — awaiting your review' );
}

/** Routes a fulfilled checkout to the right fulfiller, once, by session id. */
function tdt_vendor_dispatch_fulfillment( $user, $object ) {
	$session_id = isset( $object['id'] ) ? $object['id'] : '';
	if ( ! $session_id ) { return; }

	$done = get_user_meta( $user->ID, 'tdt_vendor_fulfilled_sessions', true );
	$done = is_array( $done ) ? $done : array();
	if ( in_array( $session_id, $done, true ) ) { return; } // redelivered webhook — already handled

	$link_id = isset( $object['payment_link'] ) ? $object['payment_link'] : '';
	if ( ! $link_id ) { return; }
	$map = tdt_vendor_placement_map();
	if ( empty( $map[ $link_id ] ) ) { return; } // not a mapped placement — plan/status tracking only

	$fields = tdt_vendor_custom_fields( $object );
	switch ( $map[ $link_id ] ) {
		case 'sponsor_slot':     $result = tdt_vendor_fulfill_sponsor_slot( $user, $fields ); break;
		case 'homepage_feature': $result = tdt_vendor_fulfill_homepage_feature( $user, $fields ); break;
		case 'partner_discount': $result = tdt_vendor_fulfill_partner_discount( $user, $fields ); break;
		case 'blog_sponsorship': $result = tdt_vendor_fulfill_blog_sponsorship( $user, $fields ); break;
		default: return;
	}
	tdt_vendor_log_placement( $user->ID, $result );

	$done[] = $session_id;
	update_user_meta( $user->ID, 'tdt_vendor_fulfilled_sessions', array_slice( $done, -50 ) );
}

/* ======================================================================
 * Front end — [tdt_vendor_account] : sign-in form when logged out, plan
 * status + a link to Stripe's own Customer Portal when logged in. Put this
 * shortcode on an "Account" page. Self-contained CSS/JS, same pattern as
 * the sponsor-slots and submissions front ends elsewhere in this codebase.
 * ====================================================================== */

add_shortcode( 'tdt_vendor_account', function () {
	static $instance = 0;
	$instance++;
	$id = 'tdt-va-' . $instance . '-' . substr( md5( wp_rand() ), 0, 6 );
	ob_start();
	?>
	<div id="<?php echo esc_attr( $id ); ?>" class="tdt-vendor-account" data-rest="<?php echo esc_url( rest_url( 'tdt/v3' ) ); ?>" data-google-configured="<?php echo get_option( 'tdt_oauth_google_id' ) ? '1' : '0'; ?>">
		<div class="tdt-va-loading">Loading your account…</div>
	</div>
	<style>
		.tdt-vendor-account{max-width:420px;margin:0 auto;font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;}
		.tdt-vendor-account .tdt-va-card{border:1px solid #e2e2e2;border-radius:12px;padding:24px;background:#fff;}
		.tdt-vendor-account input[type=email]{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #ccc;border-radius:8px;margin-bottom:10px;font-size:15px;}
		.tdt-vendor-account button, .tdt-vendor-account .tdt-va-btn{display:inline-block;width:100%;box-sizing:border-box;padding:10px 12px;border-radius:8px;border:1px solid #222;background:#222;color:#fff;font-size:15px;cursor:pointer;text-align:center;text-decoration:none;margin-bottom:8px;}
		.tdt-vendor-account .tdt-va-btn--google{background:#fff;color:#222;}
		.tdt-vendor-account .tdt-va-status{display:inline-block;padding:2px 10px;border-radius:999px;font-size:13px;font-weight:600;}
		.tdt-vendor-account .tdt-va-status--active{background:#e6f4ea;color:#1e7e34;}
		.tdt-vendor-account .tdt-va-status--none, .tdt-vendor-account .tdt-va-status--canceled{background:#f4e6e6;color:#a33;}
		.tdt-vendor-account .tdt-va-row{display:flex;justify-content:space-between;margin:8px 0;}
		.tdt-vendor-account .tdt-va-msg{margin-top:10px;font-size:13px;color:#666;}
		.tdt-vendor-account .tdt-va-note{margin:0 0 14px;font-size:13px;color:#666;}
	</style>
	<script>
	(function(){
		var root = document.currentScript.previousElementSibling.previousElementSibling.previousElementSibling
			|| document.querySelector('.tdt-vendor-account');
		if (!root || !root.classList.contains('tdt-vendor-account')) {
			root = document.querySelector('.tdt-vendor-account');
		}
		var api = root.getAttribute('data-rest');
		var googleOn = root.getAttribute('data-google-configured') === '1';

		function esc(s){ var d=document.createElement('div'); d.textContent=s==null?'':s; return d.innerHTML; }

		function renderSignedOut(next){
			root.innerHTML =
				'<div class="tdt-va-card">' +
				'<h3>Sign in to your vendor account</h3>' +
				'<p class="tdt-va-note">New here? Signing in creates your account automatically. No password needed.</p>' +
				(googleOn ? '<a class="tdt-va-btn tdt-va-btn--google" href="' + api + '/auth/google?next=' + encodeURIComponent(next) + '">Sign in with Google</a>' : '') +
				'<form id="tdt-va-magic-form">' +
				'<input type="email" id="tdt-va-email" placeholder="you@company.com" required>' +
				'<button type="submit">Email me a sign-in link</button>' +
				'</form>' +
				'<div class="tdt-va-msg" id="tdt-va-msg"></div>' +
				'</div>';
			var form = root.querySelector('#tdt-va-magic-form');
			form.addEventListener('submit', function(e){
				e.preventDefault();
				var email = root.querySelector('#tdt-va-email').value;
				var msg = root.querySelector('#tdt-va-msg');
				msg.textContent = 'Sending…';
				fetch(api + '/auth/magic-link', {
					method: 'POST',
					headers: {'Content-Type': 'application/json'},
					body: JSON.stringify({ email: email, next: next })
				}).then(function(r){ return r.json(); }).then(function(d){
					msg.textContent = d.hint || (d.message || 'Check your inbox.');
				}).catch(function(){ msg.textContent = 'Something went wrong — please try again.'; });
			});
		}

		function placementLabel(status){
			if (status === 'published') return 'Live';
			if (status === 'draft_pending_review') return 'In review';
			return 'Needs attention';
		}
		function placementClass(status){
			if (status === 'published') return 'tdt-va-status--active';
			if (status === 'draft_pending_review') return 'tdt-va-status--none';
			return 'tdt-va-status--canceled';
		}

		function renderSignedIn(me){
			var statusClass = me.is_active ? 'tdt-va-status--active' : 'tdt-va-status--' + (me.status || 'none');
			var placementsHtml = '';
			if (me.placements && me.placements.length) {
				placementsHtml = '<div style="margin-top:14px;border-top:1px solid #eee;padding-top:10px;">' +
					'<strong style="font-size:13px;">Your placements</strong>';
				me.placements.forEach(function(p){
					placementsHtml += '<div class="tdt-va-row"><span>' + esc(p.label) +
						(p.note ? ' <small style="color:#888;">(' + esc(p.note) + ')</small>' : '') + '</span>' +
						'<span class="tdt-va-status ' + placementClass(p.status) + '">' + esc(placementLabel(p.status)) + '</span></div>';
				});
				placementsHtml += '</div>';
			}
			root.innerHTML =
				'<div class="tdt-va-card">' +
				'<h3>' + esc(me.name || me.email) + '</h3>' +
				'<div class="tdt-va-row"><span>Plan</span><strong>' + esc(me.plan || '—') + '</strong></div>' +
				'<div class="tdt-va-row"><span>Status</span><span class="tdt-va-status ' + statusClass + '">' + esc(me.is_active ? 'Active' : (me.status || 'None')) + '</span></div>' +
				(me.renews_at ? '<div class="tdt-va-row"><span>Active until</span><strong>' + esc(me.renews_at) + '</strong></div>' : '') +
				placementsHtml +
				'<button type="button" id="tdt-va-logout" style="background:#fff;color:#222;margin-top:10px;">Sign out</button>' +
				'<div class="tdt-va-msg">' + (me.is_active ? 'To change your plan or payment method, use the link in your Stripe receipt email, or contact hello@thedesigntools.site.' : 'No active plan yet. See /advertise/ to choose one.') + '</div>' +
				'</div>';
			root.querySelector('#tdt-va-logout').addEventListener('click', function(){
				fetch(api + '/auth/logout', { method: 'POST' }).then(function(){ location.reload(); });
			});
		}

		var next = window.location.pathname;
		fetch(api + '/auth/me').then(function(r){
			if (r.status === 401) { renderSignedOut(next); return null; }
			return r.json();
		}).then(function(me){ if (me) { renderSignedIn(me); } })
		.catch(function(){ renderSignedOut(next); });
	})();
	</script>
	<?php
	return ob_get_clean();
} );

/* ======================================================================
 * Admin — Vendor Accounts list: everyone with a Stripe customer id or a
 * manual override, their plan/status/renewal, a link to Stripe, and a way
 * to set status by hand for deals arranged outside Stripe (same manual
 * pattern sponsor slots already use).
 * ====================================================================== */

add_action( 'admin_menu', function () {
	add_menu_page(
		'Vendor Accounts',
		'Vendor Accounts',
		'manage_options',
		'tdt-vendors',
		'tdt_vendor_admin_page',
		'dashicons-groups',
		58
	);
} );

function tdt_vendor_admin_users() {
	// Three separate lookups, not one: a one-time (guest-checkout) purchase
	// often gets no Stripe customer id at all (see tdt_vendor_handle_checkout_session),
	// so tdt_stripe_status is the only meta guaranteed to exist for every
	// paying vendor — without it, guest one-time buyers would be invisible here.
	$by_customer = get_users( array(
		'meta_key' => 'tdt_stripe_customer_id',
		'number'   => 200,
		'fields'   => 'all',
	) );
	$by_status = get_users( array(
		'meta_key' => 'tdt_stripe_status',
		'number'   => 200,
		'fields'   => 'all',
	) );
	$by_override = get_users( array(
		'meta_key' => 'tdt_vendor_override',
		'number'   => 200,
		'fields'   => 'all',
	) );
	$users = array();
	foreach ( array_merge( $by_customer, $by_status, $by_override ) as $u ) { $users[ $u->ID ] = $u; }
	return $users;
}

function tdt_vendor_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	if ( isset( $_POST['tdt_vendor_override_uid'] ) && check_admin_referer( 'tdt_vendor_override' ) ) {
		$uid  = (int) $_POST['tdt_vendor_override_uid'];
		$val  = sanitize_text_field( wp_unslash( $_POST['tdt_vendor_override_value'] ) );
		$allowed = array( '', 'active', 'canceled' );
		if ( $uid && in_array( $val, $allowed, true ) ) {
			if ( $val ) { update_user_meta( $uid, 'tdt_vendor_override', $val ); }
			else { delete_user_meta( $uid, 'tdt_vendor_override' ); }
			echo '<div class="notice notice-success"><p>Updated.</p></div>';
		}
	}

	$users = tdt_vendor_admin_users();
	?>
	<div class="wrap">
		<h1>Vendor Accounts</h1>
		<p>Everyone who has paid via Stripe, or been marked active by hand for a deal arranged outside Stripe.</p>
		<?php if ( ! $users ) : ?>
			<p><em>No vendor accounts yet.</em></p>
		<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th>Vendor</th><th>Plan</th><th>Status</th><th>Active until</th><th>Stripe</th><th>Manual override</th></tr></thead>
			<tbody>
			<?php foreach ( $users as $u ) :
				$s = tdt_vendor_status_for( $u->ID );
				?>
				<tr>
					<td><?php echo esc_html( $u->display_name ); ?><br><small><?php echo esc_html( $u->user_email ); ?></small></td>
					<td><?php echo esc_html( $s['plan'] ?: '—' ); ?></td>
					<td><?php echo esc_html( $s['is_active'] ? 'Active' : ucfirst( $s['status'] ) ); ?><?php echo $s['manual'] ? ' (manual)' : ''; ?></td>
					<td><?php echo esc_html( $s['renews_at'] ?: '—' ); ?></td>
					<td><?php if ( $s['stripe_customer'] ) : ?>
						<a href="https://dashboard.stripe.com/customers/<?php echo esc_attr( $s['stripe_customer'] ); ?>" target="_blank" rel="noopener">Open</a>
					<?php else : echo '—'; endif; ?></td>
					<td>
						<form method="post" style="display:flex;gap:6px;align-items:center;">
							<?php wp_nonce_field( 'tdt_vendor_override' ); ?>
							<input type="hidden" name="tdt_vendor_override_uid" value="<?php echo esc_attr( $u->ID ); ?>">
							<select name="tdt_vendor_override_value">
								<option value="" <?php selected( ! $s['manual'] ); ?>>— (use Stripe)</option>
								<option value="active" <?php selected( $s['manual'] && 'active' === $s['status'] ); ?>>Active</option>
								<option value="canceled" <?php selected( $s['manual'] && 'canceled' === $s['status'] ); ?>>Canceled</option>
							</select>
							<button class="button">Save</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
	<?php
}

/* ======================================================================
 * Settings — wp-admin Settings → General. tdt_oauth_google_* is shared
 * with snippet_membership_auth.php if that's ever deployed too; the Stripe
 * keys are specific to this file.
 * ====================================================================== */

add_action( 'admin_init', function () {
	add_settings_field( 'tdt_oauth_google_id',     'Google OAuth Client ID',     'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_oauth_google_id' ) );
	add_settings_field( 'tdt_oauth_google_secret', 'Google OAuth Client Secret', 'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_oauth_google_secret' ) );
	add_settings_field( 'tdt_stripe_secret_key',   'Stripe Secret Key',         'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_stripe_secret_key' ) );
	add_settings_field( 'tdt_stripe_webhook_secret', 'Stripe Webhook Signing Secret', 'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_stripe_webhook_secret' ) );

	// Payment Link ID (plink_...) -> placement type, so a purchase auto-fulfills.
	// Leave any of these blank to skip automatic fulfillment for that plan —
	// the vendor's plan/status still tracks normally either way.
	add_settings_field( 'tdt_vendor_link_sponsor_slot',     'Payment Link: Sponsor Slot',           'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_vendor_link_sponsor_slot' ) );
	add_settings_field( 'tdt_vendor_link_homepage_feature', 'Payment Link: Homepage Feature',       'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_vendor_link_homepage_feature' ) );
	add_settings_field( 'tdt_vendor_link_partner_discount', 'Payment Link: Partner Discounts Card', 'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_vendor_link_partner_discount' ) );
	add_settings_field( 'tdt_vendor_link_blog_sponsorship', 'Payment Link: Blog Sponsorship',       'tdt_vendor_option_input', 'general', 'default', array( 'key' => 'tdt_vendor_link_blog_sponsorship' ) );
} );

function tdt_vendor_option_input( $args ) {
	$key = $args['key'];
	$v   = get_option( $key, '' );
	echo '<input type="text" class="regular-text" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '" autocomplete="off" />';
}

foreach ( array(
	'tdt_oauth_google_id', 'tdt_oauth_google_secret', 'tdt_stripe_secret_key', 'tdt_stripe_webhook_secret',
	'tdt_vendor_link_sponsor_slot', 'tdt_vendor_link_homepage_feature', 'tdt_vendor_link_partner_discount', 'tdt_vendor_link_blog_sponsorship',
) as $opt ) {
	register_setting( 'general', $opt, array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
}
