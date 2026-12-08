<?php
/**
 * The Design Tools — Account Hub (v2).
 *
 * The missing middle of /account/: submissions tracking, edit/claim
 * requests with status history, and notifications. Everything else —
 * Overview, Directory listing, Advertising, Tool pages, Account settings —
 * already lives in the #tdt-dash dashboard on this same page, so this
 * snippet adds ONLY what is missing, rendered INSIDE that same shell with
 * its own td-* classes. One dashboard, not a second one underneath.
 * (v1 stacked a separate pill-nav dashboard below it and is gone.)
 *
 * Data added (everything else is read from existing stores):
 *   CPT tdt_request (private) — unified Edit / Claim tracking
 *     meta: _tdt_req_type, _tdt_req_tool, _tdt_req_sub, _tdt_req_user,
 *           _tdt_req_email, _tdt_req_status, _tdt_req_payload (json),
 *           _tdt_req_feedback, _tdt_req_history (json list)
 *   user meta tdt_acct_notifications (last 50, newest first)
 *   user meta tdt_acct_email_notif ('1'/'' — default on)
 *   submission link _tdt_sub_user_id (email -> user, see tdt_acct_link())
 *
 * Managed tool pages come from tdt_mk_email_tools() — the exact source the
 * dashboard's Tool pages tab uses (claims AND paid instant listings). Never
 * re-query claim meta by hand; that silently drops paid listings.
 *
 * REST namespace tdt/acct/v1. Cookie auth on REST needs the same restore
 * the dashboard uses (WP ignores the login cookie on REST without a nonce):
 * tdt_acct_rest_user() reads the cookie directly for GETs, writes still
 * require X-WP-Nonce. JS lives in wp_footer/wp_head actions only — never
 * inside shortcode HTML (wpautop corrupts inline <script>).
 *
 * Event-collision rules with the #tdt-dash shell (its listeners are
 * delegated on the root): never emit class "td-form" (its submit handler
 * would POST our forms to campaign/edit), never data-act / data-pro
 * attributes, never id td-out / td-out-nav. Ours: tdt-form, data-tdt*.
 *
 * Live: Code Snippets id 466 ("Account Hub", scope global).
 * Shortcode [tdt_account_hub] on page 11450 renders a hidden mount only;
 * the footer script injects tabs+panels into #tdt-dash when it exists.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_REQ_CPT' ) ) { define( 'TDT_REQ_CPT', 'tdt_request' ); }
if ( ! defined( 'TDT_ACCT_COOKIE' ) ) { define( 'TDT_ACCT_COOKIE', 'tdt_acct' ); }

/* ================================================================ CPT === */

add_action( 'init', function () {
	register_post_type( TDT_REQ_CPT, array(
		'labels' => array(
			'name' => 'Requests', 'singular_name' => 'Request',
			'menu_name' => 'Requests', 'edit_item' => 'Review Request',
			'all_items' => 'All Requests', 'not_found' => 'No requests yet.',
		),
		'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=tdt_submission',
		'capability_type' => 'post', 'map_meta_cap' => true,
		'supports' => array( 'title' ), 'has_archive' => false,
		'publicly_queryable' => false, 'exclude_from_search' => true,
	) );
} );

function tdt_acct_req_statuses() {
	return array( 'pending', 'in_review', 'approved', 'rejected', 'info_needed', 'cancelled' );
}

function tdt_acct_req_status_label( $s ) {
	$map = array(
		'pending' => 'Pending', 'in_review' => 'In review', 'approved' => 'Approved',
		'rejected' => 'Rejected', 'info_needed' => 'Info needed', 'cancelled' => 'Cancelled',
	);
	return $map[ $s ] ?? ucfirst( (string) $s );
}

function tdt_acct_req_get( $id ) {
	$p = get_post( (int) $id );
	if ( ! $p || TDT_REQ_CPT !== $p->post_type ) { return null; }
	$g = function ( $k ) use ( $id ) { return get_post_meta( (int) $id, $k, true ); };
	$history = json_decode( (string) $g( '_tdt_req_history' ), true );
	$payload = json_decode( (string) $g( '_tdt_req_payload' ), true );
	return array(
		'id' => (int) $id, 'title' => get_the_title( $id ),
		'type' => (string) $g( '_tdt_req_type' ), 'tool_id' => (int) $g( '_tdt_req_tool' ),
		'submission_id' => (int) $g( '_tdt_req_sub' ), 'user_id' => (int) $g( '_tdt_req_user' ),
		'email' => (string) $g( '_tdt_req_email' ), 'status' => (string) $g( '_tdt_req_status' ) ?: 'pending',
		'payload' => is_array( $payload ) ? $payload : array(),
		'feedback' => (string) $g( '_tdt_req_feedback' ),
		'history' => is_array( $history ) ? $history : array(),
		'date' => get_the_date( 'Y-m-d H:i', $id ),
	);
}

/**
 * JSON for post meta. update_metadata() unslashes everything it stores, which
 * eats the backslashes in "\u2014" or "\"quote\"" — an em dash comes back as
 * "u2014" and a double quote breaks the JSON outright. Slash it going in.
 */
function tdt_acct_req_json( $data ) {
	return wp_slash( wp_json_encode( $data ) );
}

function tdt_acct_req_transition( $id, $to, $note = '', $actor = 'system' ) {
	$to = sanitize_key( $to );
	if ( ! in_array( $to, tdt_acct_req_statuses(), true ) ) { return false; }
	$id = (int) $id;
	update_post_meta( $id, '_tdt_req_status', $to );
	if ( '' !== $note ) { update_post_meta( $id, '_tdt_req_feedback', sanitize_textarea_field( $note ) ); }
	$h = json_decode( (string) get_post_meta( $id, '_tdt_req_history', true ), true );
	if ( ! is_array( $h ) ) { $h = array(); }
	$h[] = array( 'at' => current_time( 'mysql' ), 'to' => $to, 'note' => sanitize_textarea_field( (string) $note ), 'by' => sanitize_key( $actor ) );
	update_post_meta( $id, '_tdt_req_history', tdt_acct_req_json( array_slice( $h, -50 ) ) );
	delete_transient( 'tdt_acct_req_menu_counts' );
	$r = tdt_acct_req_get( $id );
	if ( $r && $r['user_id'] ) {
		$titles = array(
			'approved' => 'Request approved', 'rejected' => 'Request needs your attention',
			'info_needed' => 'We need a little more info', 'in_review' => 'Request in review',
			'cancelled' => 'Request cancelled',
		);
		if ( isset( $titles[ $to ] ) ) {
			tdt_acct_notify( $r['user_id'], 'request_' . $to, $titles[ $to ],
				( $r['title'] ?: 'Your request' ) . ' — ' . tdt_acct_req_status_label( $to ) . ( $note ? '. ' . $note : '' ),
				home_url( '/account/#requests' ) );
		}
	}
	return true;
}

/* ================================================================ auth === */

/**
 * Same restore the dashboard's tdt_camp_rest_user() uses: WordPress treats a
 * login cookie as anonymous on REST calls without a security token, so read
 * the cookie directly for reads; writes still require the nonce. Without
 * this every logged-in GET returns signed-out/401 and all panels go empty.
 */
function tdt_acct_rest_user( $req, $need_nonce = false ) {
	if ( ! get_current_user_id() ) {
		$cookie_uid = (int) wp_validate_auth_cookie( '', 'logged_in' );
		if ( $cookie_uid ) { wp_set_current_user( $cookie_uid ); }
	}
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'not_logged_in', 'Please sign in.', array( 'status' => 401 ) );
	}
	if ( $need_nonce ) {
		$nonce = $req->get_header( 'X-WP-Nonce' ) ?: (string) $req->get_param( '_wpnonce' );
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error( 'bad_nonce', 'Your session expired. Please reload the page.', array( 'status' => 403 ) );
		}
	}
	return get_current_user_id();
}

function tdt_acct_nocache() {
	nocache_headers();
	if ( ! headers_sent() ) { header( 'X-LiteSpeed-Cache-Control: no-cache' ); }
	do_action( 'litespeed_control_set_nocache', 'tdt account hub, personal' );
}

/* ======================================================== notifications == */

function tdt_acct_notifications_for( $uid ) {
	$v = get_user_meta( (int) $uid, 'tdt_acct_notifications', true );
	return is_array( $v ) ? array_values( $v ) : array();
}

function tdt_acct_unread_count( $uid ) {
	$n = 0;
	foreach ( tdt_acct_notifications_for( $uid ) as $item ) { if ( empty( $item['read'] ) ) { $n++; } }
	return $n;
}

function tdt_acct_notify( $uid, $kind, $title, $body, $link = '' ) {
	$uid = (int) $uid;
	if ( ! $uid ) { return 0; }
	$list = tdt_acct_notifications_for( $uid );
	array_unshift( $list, array(
		'id' => 'n_' . time() . '_' . wp_generate_password( 6, false, false ),
		'kind' => sanitize_key( $kind ), 'title' => sanitize_text_field( $title ),
		'body' => sanitize_textarea_field( mb_substr( (string) $body, 0, 500 ) ),
		'link' => esc_url_raw( (string) $link ), 'at' => current_time( 'mysql' ), 'read' => 0,
	) );
	update_user_meta( $uid, 'tdt_acct_notifications', array_slice( $list, 0, 50 ) );
	if ( '' !== (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ) && '1' !== (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ) ) { return count( $list ); }
	$u = get_userdata( $uid );
	if ( $u && is_email( $u->user_email ) ) {
		$subject = '[The Design Tools] ' . sanitize_text_field( $title );
		$text = sanitize_textarea_field( (string) $body ) . ( $link ? "\n\nSee it here: " . esc_url_raw( $link ) : '' )
			. "\n\nTurn these emails off under Account → Notifications.";
		if ( function_exists( 'tdt_sub_send' ) ) { tdt_sub_send( $u->user_email, $subject, $text, 'hello@thedesigntools.site' ); }
		else { wp_mail( $u->user_email, $subject, $text ); }
	}
	return count( $list );
}

/* ============================================== submission <-> user link == */

/** Attach every unlinked tdt_submission with this email to this user. Lazy + idempotent. */
function tdt_acct_link( $uid, $email ) {
	$uid = (int) $uid; $email = strtolower( sanitize_email( $email ) );
	if ( ! $uid || ! is_email( $email ) ) { return 0; }
	$ids = get_posts( array(
		'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 100,
		'fields' => 'ids', 'meta_key' => '_tdt_sub_email', 'meta_value' => $email,
	) );
	$n = 0;
	foreach ( (array) $ids as $sid ) {
		if ( ! get_post_meta( $sid, '_tdt_sub_user_id', true ) ) {
			update_post_meta( $sid, '_tdt_sub_user_id', $uid );
			$n++;
		}
	}
	return $n;
}

function tdt_acct_set_cookie() {
	setcookie( TDT_ACCT_COOKIE, '1', array( 'expires' => time() + 14 * DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => false, 'samesite' => 'Lax' ) );
	$_COOKIE[ TDT_ACCT_COOKIE ] = '1';
}

function tdt_acct_clear_cookie() {
	setcookie( TDT_ACCT_COOKIE, '', array( 'expires' => time() - DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => false, 'samesite' => 'Lax' ) );
	unset( $_COOKIE[ TDT_ACCT_COOKIE ] );
}

add_action( 'wp_login', function ( $login, $user ) {
	tdt_acct_set_cookie();
	tdt_acct_link( $user->ID, $user->user_email );
}, 10, 2 );
add_action( 'wp_logout', function () { tdt_acct_clear_cookie(); } );

/* Notify on submission decisions without touching the submissions snippets:
   the state lives in post meta, so watch the meta — never the admin button. */
add_action( 'updated_post_meta', function ( $meta_id, $object_id, $meta_key, $meta_value ) {
	if ( '_tdt_sub_state' !== $meta_key || 'tdt_submission' !== get_post_type( $object_id ) ) { return; }
	$uid = (int) get_post_meta( $object_id, '_tdt_sub_user_id', true );
	if ( ! $uid ) {
		$email = strtolower( sanitize_email( (string) get_post_meta( $object_id, '_tdt_sub_email', true ) ) );
		$u = $email ? get_user_by( 'email', $email ) : false;
		if ( $u ) { $uid = $u->ID; update_post_meta( $object_id, '_tdt_sub_user_id', $uid ); }
	}
	if ( ! $uid ) { return; }
	$name = (string) get_post_meta( $object_id, '_tdt_sub_name', true ) ?: 'Your submission';
	if ( 'approved' === $meta_value ) {
		tdt_acct_notify( $uid, 'submission_approved', 'Submission accepted', $name . ' was accepted. You will get its live link by email when published.', home_url( '/account/#submissions' ) );
	} elseif ( 'denied' === $meta_value ) {
		tdt_acct_notify( $uid, 'submission_rejected', 'Update on your submission', $name . ' was not accepted this time. Open Requests to read why — you can reply to the email to ask for a second look.', home_url( '/account/#requests' ) );
	}
}, 10, 4 );

/* Claim confirmations live in tool meta (_tdt_mk_claim): surface them too. */
add_action( 'added_post_meta', function ( $mid, $oid, $key, $val ) {
	if ( '_tdt_mk_claim' !== $key || 'tool' !== get_post_type( $oid ) ) { return; }
	$u = get_user_by( 'email', strtolower( (string) $val ) );
	if ( $u ) { tdt_acct_notify( $u->ID, 'claim_confirmed', 'Tool claimed', get_the_title( $oid ) . ' is now linked to your account.', home_url( '/account/#submissions' ) ); }
}, 10, 4 );

/* ============================================================ my tools === */

/** Managed tool ids — the exact source the dashboard's Tool pages tab uses
    (claims AND paid instant listings). Same function, same address. */
function tdt_acct_managed_ids( $email ) {
	$email = strtolower( sanitize_email( (string) $email ) );
	if ( ! $email ) { return array(); }
	if ( function_exists( 'tdt_mk_email_tools' ) ) {
		return array_values( array_unique( array_map( 'intval', (array) tdt_mk_email_tools( $email ) ) ) );
	}
	if ( function_exists( 'tdt_ia_listing_submissions' ) ) {
		return array_values( array_unique( array_map( 'intval', array_values( (array) tdt_ia_listing_submissions( $email ) ) ) ) );
	}
	return array();
}

function tdt_acct_initials( $name, $email ) {
	$name = trim( (string) $name );
	if ( '' !== $name ) {
		$parts = preg_split( '/\s+/', $name );
		$ini = mb_substr( (string) $parts[0], 0, 1 );
		if ( count( $parts ) > 1 ) { $ini .= mb_substr( (string) end( $parts ), 0, 1 ); }
		return mb_strtoupper( $ini );
	}
	return mb_strtoupper( mb_substr( (string) $email, 0, 1 ) ?: '•' );
}

/** One row per managed page + one per submission. Newest first. */
function tdt_acct_tools_for( $uid ) {
	$uid = (int) $uid;
	$u = get_userdata( $uid );
	$email = $u ? strtolower( $u->user_email ) : '';
	if ( $email ) { tdt_acct_link( $uid, $email ); }
	$rows = array();
	$seen_tools = array();
	foreach ( tdt_acct_managed_ids( $email ) as $tid ) {
		if ( 'tool' !== get_post_type( $tid ) ) { continue; }
		$seen_tools[ (int) $tid ] = true;
		$verified = function_exists( 'tdt_mk_is_verified' ) && tdt_mk_is_verified( $tid );
		$cats = wp_get_object_terms( $tid, 'tool_category', array( 'fields' => 'names' ) );
		$tool_url = (string) get_post_meta( $tid, 'tool_url', true );
		$rows[] = array(
			'source' => 'managed', 'id' => $tid, 'name' => get_the_title( $tid ),
			'url' => $tool_url, 'host' => $tool_url ? (string) wp_parse_url( $tool_url, PHP_URL_HOST ) : '',
			'category' => is_array( $cats ) && $cats ? $cats[0] : '', 'date' => get_the_date( 'Y-m-d', $tid ),
			'status' => $verified ? 'Maker verified' : 'Published',
			'chip' => 'live', 'state' => 'approved', 'managed' => true, 'verified' => $verified,
			'tool_id' => $tid, 'link' => get_permalink( $tid ),
		);
	}
	$subs = get_posts( array(
		'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 200,
		'fields' => 'ids', 'meta_key' => '_tdt_sub_user_id', 'meta_value' => $uid, 'orderby' => 'date', 'order' => 'DESC',
	) );
	foreach ( (array) $subs as $sid ) {
		$g = function ( $k ) use ( $sid ) { return (string) get_post_meta( $sid, $k, true ); };
		$state = $g( '_tdt_sub_state' ) ?: 'pending';
		$created = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
		if ( $created && isset( $seen_tools[ $created ] ) ) { continue; } // shown as managed above
		$live = $created && 'publish' === get_post_status( $created );
		$is_draft = $created && 'draft' === get_post_status( $created );
		if ( 'cancelled' === $state ) { $badge = array( 'Withdrawn', 'end' ); }
		elseif ( 'denied' === $state ) {
			$badge = ( 'quality' === $g( '_tdt_sub_deny_reason' ) ) ? array( 'Needs changes', 'wait' ) : array( 'Rejected', 'end' );
		} elseif ( 'approved' === $state && $live ) { $badge = array( 'Published', 'live' ); }
		elseif ( 'approved' === $state && $is_draft ) { $badge = array( 'In review', 'wait' ); }
		elseif ( 'approved' === $state ) { $badge = array( 'Accepted', 'ready' ); }
		else { $badge = array( 'Pending review', 'wait' ); }
		$url = $g( '_tdt_sub_url' );
		$rows[] = array(
			'source' => 'submission', 'id' => $sid, 'name' => $g( '_tdt_sub_name' ) ?: get_the_title( $sid ),
			'url' => $url, 'host' => $url ? (string) wp_parse_url( $url, PHP_URL_HOST ) : '',
			'category' => $g( '_tdt_sub_category' ), 'date' => get_the_date( 'Y-m-d', $sid ),
			'status' => $badge[0], 'chip' => $badge[1], 'state' => $state,
			'managed' => false, 'verified' => false,
			'tool_id' => $created, 'link' => $live ? get_permalink( $created ) : '',
		);
	}
	return $rows;
}

function tdt_acct_counts_for( $uid ) {
	$tools = tdt_acct_tools_for( $uid );
	$c = array( 'submitted' => count( $tools ), 'pending' => 0, 'published' => 0, 'attention' => 0, 'req_pending' => 0 );
	foreach ( $tools as $t ) {
		if ( in_array( $t['status'], array( 'Pending review', 'In review', 'Accepted' ), true ) ) { $c['pending']++; }
		elseif ( in_array( $t['status'], array( 'Published', 'Maker verified' ), true ) ) { $c['published']++; }
		elseif ( in_array( $t['status'], array( 'Rejected', 'Needs changes' ), true ) ) { $c['attention']++; }
		/* Withdrawn / cancelled rows count toward Submitted only — they need nothing. */
	}
	$reqs = get_posts( array(
		'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 200,
		'fields' => 'ids', 'meta_key' => '_tdt_req_user', 'meta_value' => (int) $uid,
	) );
	foreach ( (array) $reqs as $rid ) {
		if ( in_array( (string) get_post_meta( $rid, '_tdt_req_status', true ), array( 'pending', 'in_review', 'info_needed' ), true ) ) { $c['req_pending']++; }
	}
	/* Paid job postings. The row builder lives in the paid-posting snippet; if
	   that is switched off these stay at zero and the panel shows its empty
	   state rather than erroring. */
	$c['jobs_live'] = 0; $c['jobs_unpaid'] = 0; $c['jobs_ended'] = 0;
	if ( function_exists( 'tdt_jp_rows_for' ) ) {
		foreach ( tdt_jp_rows_for( $uid ) as $j ) {
			if ( ! $j['paid'] ) { $c['jobs_unpaid']++; }
			elseif ( 'Live' === $j['status'] ) { $c['jobs_live']++; }
			else { $c['jobs_ended']++; }
		}
	}
	return $c;
}

/* ====================================== editing a tool page (proposals) === */

/**
 * The account editor is a proposal form: nothing is written to the live tool
 * until someone on staff approves the request. Snippet 438 (Maker Hub) already
 * owns the canonical field list, sanitisation and apply rules, so reuse those
 * when present. The fallbacks below are a complete copy of those rules so the
 * editor and the review queue keep working if 438 is ever switched off.
 */
function tdt_acct_edit_fallback_fields() {
	$platforms = array( 'Web' => 'Web', 'Windows' => 'Windows', 'Mac' => 'Mac', 'Linux' => 'Linux', 'iOS' => 'iOS', 'Android' => 'Android', 'Browser extension' => 'Browser extension', 'Figma plugin' => 'Figma plugin' );
	return array(
		'post_title' => array( 'label' => 'Tool name', 'group' => 'Identity and description', 'type' => 'text', 'storage' => 'post_title', 'max' => 160, 'required' => true ),
		'post_excerpt' => array( 'label' => 'Page excerpt', 'group' => 'Identity and description', 'type' => 'textarea', 'storage' => 'post_excerpt', 'max' => 1000, 'hint' => 'Used in search results and social previews.' ),
		'tool_summary' => array( 'label' => 'Short summary', 'group' => 'Identity and description', 'type' => 'textarea', 'max' => 300, 'hint' => 'One or two sentences shown at the top of the page.' ),
		'tool_price' => array( 'label' => 'Price', 'group' => 'Pricing', 'type' => 'text', 'max' => 60, 'hint' => 'Free text, e.g. “From $12/month”.' ),
		'tool_starting_price' => array( 'label' => 'Starting price (USD/month)', 'group' => 'Pricing', 'type' => 'number', 'max' => 12 ),
		'tool_has_free_plan' => array( 'label' => 'Has a free plan', 'group' => 'Pricing', 'type' => 'boolean' ),
		'tool_pricing_model' => array( 'label' => 'Pricing model', 'group' => 'Pricing', 'type' => 'select', 'options' => array( '' => 'Not specified', 'free' => 'Free', 'freemium' => 'Freemium', 'subscription' => 'Subscription', 'one-time' => 'One-time purchase', 'quote' => 'Quote / usage based' ) ),
		'tool_discount_code' => array( 'label' => 'Discount code', 'group' => 'Pricing', 'type' => 'text', 'max' => 120 ),
		'tool_url' => array( 'label' => 'Official website', 'group' => 'Links', 'type' => 'url', 'max' => 500, 'required' => true ),
		'tool_affiliate_url' => array( 'label' => 'Affiliate / tracking URL', 'group' => 'Links', 'type' => 'url', 'max' => 500 ),
		'tool_open_source' => array( 'label' => 'Open source', 'group' => 'Platforms and source', 'type' => 'boolean' ),
		'tool_license' => array( 'label' => 'Licence', 'group' => 'Platforms and source', 'type' => 'text', 'max' => 120 ),
		'tool_repo_url' => array( 'label' => 'Source repository', 'group' => 'Platforms and source', 'type' => 'url', 'max' => 500 ),
		'tool_platforms' => array( 'label' => 'Platforms', 'group' => 'Platforms and source', 'type' => 'multi', 'options' => $platforms ),
		'tool_why' => array( 'label' => 'Why we recommend it', 'group' => 'Editorial copy', 'type' => 'textarea', 'max' => 2000, 'hint' => 'Leave this to us unless something is factually wrong — it is our editorial opinion.' ),
		'tool_strengths' => array( 'label' => 'Strengths (one per line)', 'group' => 'Editorial copy', 'type' => 'textarea', 'max' => 2000 ),
		'tool_drawbacks' => array( 'label' => 'Drawbacks (one per line)', 'group' => 'Editorial copy', 'type' => 'textarea', 'max' => 2000 ),
		'tool_no_signup' => array( 'label' => 'No sign-up required', 'group' => 'Access and ownership', 'type' => 'boolean' ),
		'tool_in_house' => array( 'label' => 'In-house', 'group' => 'Access and ownership', 'type' => 'boolean' ),
		'tool_category' => array( 'label' => 'Disciplines', 'group' => 'Categories and audiences', 'type' => 'terms', 'taxonomy' => 'tool_category' ),
		'tool_persona' => array( 'label' => 'Personas', 'group' => 'Categories and audiences', 'type' => 'terms', 'taxonomy' => 'tool_persona' ),
		'show_featured' => array( 'label' => 'Featured Design Tools', 'group' => 'Homepage placements', 'type' => 'boolean', 'hint' => 'Placement requests are reviewed — paid placements are labelled.' ),
		'show_partner_pick' => array( 'label' => 'Top Partner Picks (paid placement)', 'group' => 'Homepage placements', 'type' => 'boolean' ),
		'show_essential_ai' => array( 'label' => 'Essential AI Tools', 'group' => 'Homepage placements', 'type' => 'boolean' ),
	);
}

/** True when the Maker Hub's field engine is loaded. */
function tdt_acct_edit_mk() {
	static $ok = null;
	if ( null === $ok ) {
		$ok = function_exists( 'tdt_mk_fields' ) && function_exists( 'tdt_mk_field_value' ) && function_exists( 'tdt_mk_clean' )
			&& function_exists( 'tdt_mk_field_display' ) && function_exists( 'tdt_mk_apply_field' )
			&& function_exists( 'tdt_mk_flags' ) && function_exists( 'tdt_mk_field_options' ) && function_exists( 'tdt_mk_host' );
	}
	return $ok;
}

function tdt_acct_edit_fields() {
	static $fields = null;
	if ( null !== $fields ) { return $fields; }
	$fields = tdt_acct_edit_mk() ? (array) tdt_mk_fields() : tdt_acct_edit_fallback_fields();
	/* The body copy under “Overview”. This is rendered inside .tdt-tool__extra
	   on the public page; it was missing from the maker field editor. */
	$fields['post_content'] = array(
		'label' => 'More about this tool', 'group' => 'Identity and description', 'type' => 'textarea',
		'max' => 8000, 'storage' => 'post_content', 'hint' => 'Shown under Overview on the tool page. Line breaks and simple HTML are kept.',
	);
	return $fields;
}

function tdt_acct_edit_options( $definition ) {
	static $cache = array();
	$type = (string) ( $definition['type'] ?? '' );
	$key = 'terms' === $type ? 'tax:' . (string) ( $definition['taxonomy'] ?? '' ) : 'opts:' . md5( wp_json_encode( $definition['options'] ?? array() ) );
	if ( isset( $cache[ $key ] ) ) { return $cache[ $key ]; }
	if ( 'terms' === $type ) {
		if ( tdt_acct_edit_mk() ) { return $cache[ $key ] = tdt_mk_field_options( $definition ); }
		$terms = get_terms( array( 'taxonomy' => $definition['taxonomy'], 'hide_empty' => false ) );
		$out = array();
		foreach ( (array) $terms as $term ) { if ( $term instanceof WP_Term ) { $out[ (string) $term->term_id ] = $term->name; } }
		return $cache[ $key ] = $out;
	}
	return $cache[ $key ] = (array) ( $definition['options'] ?? array() );
}

function tdt_acct_edit_value( $tool_id, $key ) {
	$fields = tdt_acct_edit_fields();
	if ( ! isset( $fields[ $key ] ) ) { return ''; }
	if ( 'post_content' === $key ) { return (string) get_post_field( 'post_content', (int) $tool_id ); }
	if ( tdt_acct_edit_mk() ) { return tdt_mk_field_value( (int) $tool_id, $key ); }
	$definition = $fields[ $key ];
	if ( 'post_title' === ( $definition['storage'] ?? '' ) ) { return (string) get_the_title( $tool_id ); }
	if ( 'post_excerpt' === ( $definition['storage'] ?? '' ) ) { return (string) get_post_field( 'post_excerpt', $tool_id ); }
	if ( 'terms' === $definition['type'] ) {
		$ids = wp_get_object_terms( (int) $tool_id, $definition['taxonomy'], array( 'fields' => 'ids' ) );
		if ( is_wp_error( $ids ) ) { return array(); }
		return array_values( array_intersect( array_keys( tdt_acct_edit_options( $definition ) ), array_map( 'strval', (array) $ids ) ) );
	}
	$value = get_post_meta( (int) $tool_id, $key, true );
	if ( 'boolean' === $definition['type'] ) { return $value ? '1' : '0'; }
	if ( 'multi' === $definition['type'] ) {
		$values = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
		return array_values( array_intersect( array_keys( tdt_acct_edit_options( $definition ) ), array_map( 'strval', $values ) ) );
	}
	return is_scalar( $value ) ? (string) $value : '';
}

function tdt_acct_edit_clean( $key, $value ) {
	$fields = tdt_acct_edit_fields();
	if ( ! isset( $fields[ $key ] ) ) { return new WP_Error( 'field', 'That field cannot be changed.' ); }
	if ( 'post_content' === $key ) {
		if ( ! is_scalar( $value ) ) { return new WP_Error( 'field_value', 'Enter valid page content.' ); }
		return mb_substr( wp_kses_post( (string) $value ), 0, (int) $fields[ $key ]['max'] );
	}
	if ( tdt_acct_edit_mk() ) { return tdt_mk_clean( $key, $value ); }

	$definition = $fields[ $key ];
	$type = $definition['type'];
	if ( in_array( $type, array( 'multi', 'terms' ), true ) ) {
		if ( ! is_array( $value ) ) { return new WP_Error( 'field_value', 'Choose valid options for ' . $definition['label'] . '.' ); }
		$allowed = tdt_acct_edit_options( $definition ); $clean = array();
		foreach ( $value as $item ) {
			if ( ! is_scalar( $item ) ) { return new WP_Error( 'field_value', 'Choose valid options for ' . $definition['label'] . '.' ); }
			$item = sanitize_text_field( (string) $item );
			if ( ! array_key_exists( $item, $allowed ) ) { return new WP_Error( 'field_value', 'Choose an available option for ' . $definition['label'] . '.' ); }
			$clean[] = $item;
		}
		return array_values( array_intersect( array_keys( $allowed ), array_unique( $clean ) ) );
	}
	if ( 'boolean' === $type ) {
		if ( in_array( $value, array( true, 1, '1', 'true', 'yes' ), true ) ) { return '1'; }
		if ( in_array( $value, array( false, 0, '0', 'false', 'no', '' ), true ) ) { return '0'; }
		return new WP_Error( 'field_value', 'Choose Yes or No for ' . $definition['label'] . '.' );
	}
	if ( ! is_scalar( $value ) ) { return new WP_Error( 'field_value', 'Enter a valid value for ' . $definition['label'] . '.' ); }
	$value = trim( (string) $value );
	if ( 'select' === $type ) {
		$allowed = tdt_acct_edit_options( $definition );
		if ( ! array_key_exists( $value, $allowed ) ) { return new WP_Error( 'field_value', 'Choose an available option for ' . $definition['label'] . '.' ); }
		return $value;
	}
	if ( 'number' === $type ) {
		if ( '' === $value ) { return ''; }
		if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 || (float) $value > 10000000 ) { return new WP_Error( 'field_value', 'Enter a non-negative number for ' . $definition['label'] . '.' ); }
		return rtrim( rtrim( number_format( (float) $value, 2, '.', '' ), '0' ), '.' );
	}
	if ( 'url' === $type ) {
		if ( '' === $value ) { return 'tool_url' === $key ? new WP_Error( 'field_value', 'The official website cannot be empty.' ) : ''; }
		$url = esc_url_raw( $value, array( 'http', 'https' ) );
		$scheme = $url ? wp_parse_url( $url, PHP_URL_SCHEME ) : '';
		if ( ! $url || ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) || mb_strlen( $url ) > (int) ( $definition['max'] ?? 500 ) ) { return new WP_Error( 'field_value', 'Enter a valid http or https address for ' . $definition['label'] . '.' ); }
		return $url;
	}
	$value = 'textarea' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	$value = mb_substr( trim( $value ), 0, (int) $definition['max'] );
	if ( ! empty( $definition['required'] ) && '' === $value ) { return new WP_Error( 'field_value', $definition['label'] . ' cannot be empty.' ); }
	return $value;
}

function tdt_acct_edit_display( $key, $value ) {
	$fields = tdt_acct_edit_fields();
	if ( 'post_content' === $key ) {
		$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $value ) ) );
		if ( '' === $text ) { return '(empty)'; }
		return mb_strlen( $text ) > 220 ? mb_substr( $text, 0, 220 ) . '…' : $text;
	}
	if ( ! isset( $fields[ $key ] ) ) { return is_scalar( $value ) ? (string) $value : wp_json_encode( $value ); }
	if ( tdt_acct_edit_mk() ) { return tdt_mk_field_display( $key, $value ); }
	$definition = $fields[ $key ];
	if ( 'boolean' === $definition['type'] ) { return (string) $value ? 'Yes' : 'No'; }
	if ( in_array( $definition['type'], array( 'multi', 'terms' ), true ) ) {
		$map = tdt_acct_edit_options( $definition ); $labels = array();
		foreach ( (array) $value as $item ) { $labels[] = $map[ (string) $item ] ?? (string) $item; }
		return $labels ? implode( ', ', $labels ) : '(none)';
	}
	return '' === (string) $value ? '(empty)' : (string) $value;
}

function tdt_acct_edit_apply( $tool_id, $key, $value ) {
	$fields = tdt_acct_edit_fields();
	if ( ! isset( $fields[ $key ] ) ) { return false; }
	if ( 'post_content' === $key ) {
		$result = wp_update_post( array( 'ID' => (int) $tool_id, 'post_content' => (string) $value ), true );
		return ! is_wp_error( $result );
	}
	if ( tdt_acct_edit_mk() ) { return (bool) tdt_mk_apply_field( (int) $tool_id, $key, $value ); }
	$definition = $fields[ $key ];
	if ( 'terms' === $definition['type'] ) {
		$result = wp_set_object_terms( (int) $tool_id, array_map( 'intval', (array) $value ), $definition['taxonomy'], false );
		return ! is_wp_error( $result );
	}
	if ( in_array( $definition['storage'] ?? '', array( 'post_title', 'post_excerpt' ), true ) ) {
		$result = wp_update_post( array( 'ID' => (int) $tool_id, $definition['storage'] => (string) $value ), true );
		return ! is_wp_error( $result );
	}
	if ( 'multi' === $definition['type'] && 'tool_platforms' === $key ) { $value = implode( ', ', array_map( 'sanitize_text_field', (array) $value ) ); }
	if ( 'boolean' === $definition['type'] ) { $value = '1' === (string) $value ? '1' : '0'; }
	update_post_meta( (int) $tool_id, $key, $value );
	return true;
}

function tdt_acct_edit_flags( $tool_id, $fields ) {
	if ( tdt_acct_edit_mk() ) {
		$flags = (array) tdt_mk_flags( (int) $tool_id, (array) $fields );
	} else {
		$flatten = function ( $value ) use ( &$flatten ) {
			if ( is_array( $value ) ) { return implode( ' ', array_map( $flatten, $value ) ); }
			return is_scalar( $value ) ? (string) $value : '';
		};
		$text = $flatten( $fields );
		$flags = array();
		$host = function ( $url ) { $h = wp_parse_url( (string) $url, PHP_URL_HOST ); return strtolower( preg_replace( '/^www\./i', '', (string) $h ) ); };
		if ( isset( $fields['tool_url'] ) && $host( $fields['tool_url'] ) !== $host( get_post_meta( $tool_id, 'tool_url', true ) ) ) { $flags[] = 'new website domain'; }
		if ( isset( $fields['tool_affiliate_url'] ) && $host( $fields['tool_affiliate_url'] ) !== $host( get_post_meta( $tool_id, 'tool_affiliate_url', true ) ) ) { $flags[] = 'affiliate / tracking URL changed'; }
		if ( ! empty( $fields['show_partner_pick'] ) && ! get_post_meta( $tool_id, 'show_partner_pick', true ) ) { $flags[] = 'paid homepage placement requested'; }
		if ( preg_match( '#https?://|www\.|\b[a-z0-9-]+\.(com|io|ai|app|co|net|org|dev)\b#i', isset( $fields['tool_url'] ) ? str_replace( $fields['tool_url'], '', $text ) : $text ) ) { $flags[] = 'contains a link'; }
		if ( preg_match( '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text ) ) { $flags[] = 'contains an email'; }
		if ( preg_match( '/\b(best|#1|number one|guarantee|free money|casino|crypto|viagra|porn|loan)\b/i', $text ) ) { $flags[] = 'promotional or blocked words'; }
		if ( preg_match( '/(.)\1{6,}/u', $text ) ) { $flags[] = 'looks like junk'; }
	}
	if ( ! get_post_meta( (int) $tool_id, '_tdt_mk_claim', true ) && ! get_post_meta( (int) $tool_id, '_tdt_mk_account', true ) ) { $flags[] = 'page is not claimed yet'; }
	return array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $flags ) ) ) );
}

function tdt_acct_edit_norm( $key, $value ) {
	$fields = tdt_acct_edit_fields();
	$type = $fields[ $key ]['type'] ?? '';
	if ( 'boolean' === $type ) { return ( $value && '0' !== (string) $value ) ? '1' : '0'; }
	if ( in_array( $type, array( 'multi', 'terms' ), true ) ) {
		$list = array_map( 'strval', (array) $value ); sort( $list ); return implode( ',', $list );
	}
	if ( 'number' === $type ) { $v = trim( (string) $value ); return '' === $v ? '' : (string) (float) $v; }
	return trim( (string) $value );
}

/** Sanitise the submitted fields; returns clean values plus per-field errors. */
function tdt_acct_edit_clean_fields( $raw, $strict = true ) {
	$definitions = tdt_acct_edit_fields(); $clean = array(); $errors = array();
	foreach ( (array) $raw as $key => $value ) {
		$key = (string) $key;
		if ( ! isset( $definitions[ $key ] ) ) { continue; }
		/* A draft may clear a required field while its owner is still working;
		   dropping it keeps the live value until the field is filled again. */
		if ( ! $strict && in_array( $key, array( 'post_title', 'tool_url' ), true ) && is_scalar( $value ) && '' === trim( (string) $value ) ) { continue; }
		$result = tdt_acct_edit_clean( $key, $value );
		if ( is_wp_error( $result ) ) { $errors[ $key ] = $result->get_error_message(); continue; }
		$clean[ $key ] = $result;
	}
	return array( 'fields' => $clean, 'errors' => $errors );
}

/** Only the fields that actually differ from the live page. */
function tdt_acct_edit_diff( $tool_id, $fields ) {
	$out = array();
	foreach ( (array) $fields as $key => $value ) {
		if ( tdt_acct_edit_norm( $key, $value ) === tdt_acct_edit_norm( $key, tdt_acct_edit_value( $tool_id, $key ) ) ) { continue; }
		$out[ $key ] = $value;
	}
	return $out;
}

/** May this account propose changes to this page? Staff always can. */
function tdt_acct_can_edit_tool( $uid, $tool_id ) {
	if ( current_user_can( 'manage_options' ) ) { return true; }
	if ( 'tool' !== get_post_type( (int) $tool_id ) ) { return false; }
	foreach ( tdt_acct_tools_for( (int) $uid ) as $row ) {
		if ( ! empty( $row['managed'] ) && (int) $row['tool_id'] === (int) $tool_id ) { return true; }
	}
	return false;
}

/* ---- drafts: one per tool per account, diffed against the live page ---- */

function tdt_acct_edit_drafts( $uid ) {
	$drafts = get_user_meta( (int) $uid, 'tdt_acct_edit_drafts', true );
	return is_array( $drafts ) ? $drafts : array();
}

function tdt_acct_edit_draft_get( $uid, $tool_id ) {
	$drafts = tdt_acct_edit_drafts( $uid );
	$row = $drafts[ (int) $tool_id ] ?? null;
	if ( ! is_array( $row ) || empty( $row['updated'] ) || ( time() - (int) $row['updated'] ) > 30 * DAY_IN_SECONDS ) { return null; }
	return array(
		'fields' => isset( $row['fields'] ) && is_array( $row['fields'] ) ? $row['fields'] : array(),
		'note' => (string) ( $row['note'] ?? '' ),
		'updated' => (int) $row['updated'],
		'updated_at' => wp_date( 'Y-m-d H:i', (int) $row['updated'] ),
	);
}

function tdt_acct_edit_draft_save( $uid, $tool_id, $fields, $note ) {
	$drafts = tdt_acct_edit_drafts( $uid );
	foreach ( $drafts as $k => $row ) {
		if ( time() - (int) ( $row['updated'] ?? 0 ) > 30 * DAY_IN_SECONDS ) { unset( $drafts[ $k ] ); }
	}
	$drafts[ (int) $tool_id ] = array( 'fields' => (array) $fields, 'note' => (string) $note, 'updated' => time() );
	if ( count( $drafts ) > 25 ) {
		uasort( $drafts, function ( $a, $b ) { return (int) ( $b['updated'] ?? 0 ) <=> (int) ( $a['updated'] ?? 0 ); } );
		$drafts = array_slice( $drafts, 0, 25, true );
	}
	update_user_meta( (int) $uid, 'tdt_acct_edit_drafts', $drafts );
}

function tdt_acct_edit_draft_delete( $uid, $tool_id ) {
	$drafts = tdt_acct_edit_drafts( $uid );
	if ( ! isset( $drafts[ (int) $tool_id ] ) ) { return; }
	unset( $drafts[ (int) $tool_id ] );
	update_user_meta( (int) $uid, 'tdt_acct_edit_drafts', $drafts );
}

/** One open edit request per page: later submissions update it, not clone it. */
function tdt_acct_req_open_for( $uid, $tool_id ) {
	$ids = get_posts( array(
		'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 30, 'fields' => 'ids',
		'meta_key' => '_tdt_req_user', 'meta_value' => (int) $uid, 'orderby' => 'date', 'order' => 'DESC',
	) );
	foreach ( (array) $ids as $rid ) {
		if ( (int) get_post_meta( $rid, '_tdt_req_tool', true ) !== (int) $tool_id ) { continue; }
		if ( 'edit' !== (string) get_post_meta( $rid, '_tdt_req_type', true ) ) { continue; }
		$status = (string) get_post_meta( $rid, '_tdt_req_status', true ) ?: 'pending';
		if ( in_array( $status, array( 'pending', 'info_needed', 'in_review' ), true ) ) {
			return array( 'id' => (int) $rid, 'status' => $status );
		}
	}
	return null;
}

/** Untruncated text for the staff comparison table. */
function tdt_acct_edit_admin_value( $key, $value ) {
	if ( is_array( $value ) ) { return tdt_acct_edit_display( $key, $value ); }
	$text = (string) $value;
	if ( 'post_content' === $key ) { $text = wp_strip_all_tags( $text ); }
	return '' === trim( $text ) ? '(empty)' : $text;
}

/** Field-by-field comparison for the account list and the staff queue. */
function tdt_acct_req_changes( $request, $full = false ) {
	$definitions = tdt_acct_edit_fields();
	$fields = isset( $request['payload']['fields'] ) && is_array( $request['payload']['fields'] ) ? $request['payload']['fields'] : array();
	$before = isset( $request['payload']['before'] ) && is_array( $request['payload']['before'] ) ? $request['payload']['before'] : array();
	$out = array();
	foreach ( $fields as $key => $value ) {
		if ( ! isset( $definitions[ $key ] ) ) { continue; }
		$live = tdt_acct_edit_value( (int) $request['tool_id'], $key );
		/* The account list is a record of what was asked for; the staff queue
		   must compare against the page as it is now, because approving writes
		   to the live post. */
		$current = $full ? $live : ( array_key_exists( $key, $before ) ? $before[ $key ] : $live );
		$stale = $full && array_key_exists( $key, $before )
			&& tdt_acct_edit_norm( $key, $before[ $key ] ) !== tdt_acct_edit_norm( $key, $live );
		$out[] = array(
			'key' => $key,
			'label' => (string) $definitions[ $key ]['label'],
			'group' => (string) ( $definitions[ $key ]['group'] ?? 'Other' ),
			'current' => $full ? tdt_acct_edit_admin_value( $key, $current ) : tdt_acct_edit_display( $key, $current ),
			'proposed' => $full ? tdt_acct_edit_admin_value( $key, $value ) : tdt_acct_edit_display( $key, $value ),
			'changed' => tdt_acct_edit_norm( $key, $current ) !== tdt_acct_edit_norm( $key, $value ),
			'stale' => $stale,
		);
	}
	return $out;
}

/* ================================================================= REST === */

add_action( 'rest_api_init', function () {

	register_rest_route( 'tdt/acct/v1', '/me', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return array( 'signed_in' => false ); }
			$u = wp_get_current_user();
			$profile = array(
				'signed_in' => true, 'name' => $u->display_name,
				'initials' => tdt_acct_initials( $u->display_name, $u->user_email ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'unread' => tdt_acct_unread_count( $uid ),
			);
			if ( 'header' === $req->get_param( 'view' ) ) { return $profile; }
			return $profile + array(
				'id' => $uid, 'email' => $u->user_email,
				'avatar' => get_avatar_url( $uid, array( 'size' => 64 ) ),
				'counts' => tdt_acct_counts_for( $uid ),
				'email_notif' => '' === (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ) ? true : '1' === (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ),
			);
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/tools', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$rows = tdt_acct_tools_for( $uid );
			$q = strtolower( trim( (string) $req->get_param( 'q' ) ) );
			$f = sanitize_key( (string) $req->get_param( 'status' ) );
			if ( $q ) { $rows = array_values( array_filter( $rows, function ( $r ) use ( $q ) { return false !== stripos( $r['name'] . ' ' . $r['host'] . ' ' . $r['category'], $q ); } ) ); }
			if ( $f ) {
				$map = array(
					'pending' => array( 'Pending review', 'In review', 'Accepted' ),
					'published' => array( 'Published', 'Maker verified' ),
					'attention' => array( 'Rejected', 'Needs changes', 'Withdrawn' ),
				);
				if ( isset( $map[ $f ] ) ) { $rows = array_values( array_filter( $rows, function ( $r ) use ( $map, $f ) { return in_array( $r['status'], $map[ $f ], true ); } ) ); }
			}
			$drafts = tdt_acct_edit_drafts( $uid );
			foreach ( $rows as &$row ) { $row['has_draft'] = ! empty( $row['managed'] ) && isset( $drafts[ (int) $row['tool_id'] ] ); }
			unset( $row );
			return array( 'ok' => true, 'items' => array_values( $rows ) );
		},
	) );

	/* ---- full-page editor: load, save a draft, submit for review ---- */

	register_rest_route( 'tdt/acct/v1', '/tools/(?P<id>\d+)/edit', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req['id'] );
			if ( ! tdt_acct_can_edit_tool( $uid, $id ) ) { return new WP_Error( 'forbidden', 'You do not manage this page.', array( 'status' => 403 ) ); }
			$definitions = tdt_acct_edit_fields();
			$groups = array(); $values = array();
			foreach ( $definitions as $key => $definition ) {
				$value = tdt_acct_edit_value( $id, $key );
				$values[ $key ] = $value;
				$group = (string) ( $definition['group'] ?? 'Other' );
				if ( ! isset( $groups[ $group ] ) ) { $groups[ $group ] = array( 'name' => $group, 'fields' => array() ); }
				$groups[ $group ]['fields'][] = array(
					'key' => $key, 'label' => (string) $definition['label'], 'type' => (string) $definition['type'],
					'options' => tdt_acct_edit_options( $definition ), 'max' => (int) ( $definition['max'] ?? 0 ),
					'required' => ! empty( $definition['required'] ), 'hint' => (string) ( $definition['hint'] ?? '' ),
					'value' => $value, 'display' => tdt_acct_edit_display( $key, $value ),
				);
			}
			$draft = tdt_acct_edit_draft_get( $uid, $id );
			$url = (string) get_post_meta( $id, 'tool_url', true );
			$thumb = get_the_post_thumbnail_url( $id, 'medium' );
			if ( ! $thumb && $url && function_exists( 'tdt_logo_url' ) ) { $thumb = tdt_logo_url( $url ); }
			return array(
				'ok' => true,
				'tool' => array(
					'id' => $id, 'name' => get_the_title( $id ), 'link' => get_permalink( $id ),
					'edit_link' => get_edit_post_link( $id, 'raw' ), 'thumb' => $thumb ?: '', 'url' => $url,
					'claimed' => (bool) ( get_post_meta( $id, '_tdt_mk_claim', true ) || get_post_meta( $id, '_tdt_mk_account', true ) ),
				),
				'groups' => array_values( $groups ), 'values' => $values,
				'draft' => $draft, 'note' => $draft ? $draft['note'] : '',
				'flags' => tdt_acct_edit_flags( $id, $draft ? (array) $draft['fields'] : array() ),
			);
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/tools/(?P<id>\d+)/draft', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req['id'] );
			if ( ! tdt_acct_can_edit_tool( $uid, $id ) ) { return new WP_Error( 'forbidden', 'You do not manage this page.', array( 'status' => 403 ) ); }
			if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'acct_draft_' . $uid, 120, HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'rate_limited', 'Too many saves — try again in a little while.', array( 'status' => 429 ) );
			}
			$raw = $req->get_param( 'fields' );
			$result = tdt_acct_edit_clean_fields( is_array( $raw ) ? $raw : array(), false );
			if ( $result['errors'] ) {
				return new WP_Error( 'invalid_fields', 'Some fields need attention before this can be saved.', array( 'status' => 400, 'fields' => $result['errors'] ) );
			}
			$diff = tdt_acct_edit_diff( $id, $result['fields'] );
			$note = sanitize_textarea_field( mb_substr( (string) $req->get_param( 'note' ), 0, 2000 ) );
			if ( ! $diff && '' === $note ) {
				tdt_acct_edit_draft_delete( $uid, $id );
				return array( 'ok' => true, 'saved' => false, 'count' => 0, 'message' => 'Draft cleared.' );
			}
			tdt_acct_edit_draft_save( $uid, $id, $diff, $note );
			return array( 'ok' => true, 'saved' => true, 'count' => count( $diff ), 'fields' => $diff, 'at' => wp_date( 'Y-m-d H:i' ), 'flags' => tdt_acct_edit_flags( $id, $diff ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/tools/(?P<id>\d+)/submit', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req['id'] );
			if ( ! tdt_acct_can_edit_tool( $uid, $id ) ) { return new WP_Error( 'forbidden', 'You do not manage this page.', array( 'status' => 403 ) ); }
			if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'acct_editreq_' . $uid, 30, HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'rate_limited', 'Too many requests — try again later.', array( 'status' => 429 ) );
			}
			$raw = $req->get_param( 'fields' );
			$result = tdt_acct_edit_clean_fields( is_array( $raw ) ? $raw : array(), true );
			if ( $result['errors'] ) {
				return new WP_Error( 'invalid_fields', 'Some fields need attention before this can be sent.', array( 'status' => 400, 'fields' => $result['errors'] ) );
			}
			$diff = tdt_acct_edit_diff( $id, $result['fields'] );
			if ( ! $diff ) {
				return new WP_Error( 'no_changes', 'Nothing has changed yet. Edit at least one field, or save a draft to come back later.', array( 'status' => 400 ) );
			}
			$open = tdt_acct_req_open_for( $uid, $id );
			if ( $open && 'in_review' === $open['status'] ) {
				return new WP_Error( 'in_review', 'This page already has a request in review. Reply on that request instead of opening a second one.', array( 'status' => 409 ) );
			}
			$before = array();
			foreach ( $diff as $key => $value ) { $before[ $key ] = tdt_acct_edit_value( $id, $key ); }
			$note = sanitize_textarea_field( mb_substr( (string) $req->get_param( 'note' ), 0, 2000 ) );
			$flags = tdt_acct_edit_flags( $id, $diff );
			$payload = array( 'fields' => $diff, 'before' => $before, 'note' => $note, 'flags' => $flags, 'via' => 'account editor' );
			$u = wp_get_current_user();
			if ( $open ) {
				$rid = (int) $open['id'];
				update_post_meta( $rid, '_tdt_req_payload', tdt_acct_req_json( $payload ) );
				update_post_meta( $rid, '_tdt_req_email', strtolower( $u->user_email ) );
				tdt_acct_req_transition( $rid, 'pending', 'Updated by the account holder.', 'user' );
			} else {
				$rid = wp_insert_post( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'publish', 'post_title' => 'Edit: ' . get_the_title( $id ) ), true );
				if ( is_wp_error( $rid ) || ! $rid ) { return new WP_Error( 'create_failed', 'Could not create the request.', array( 'status' => 500 ) ); }
				update_post_meta( $rid, '_tdt_req_type', 'edit' );
				update_post_meta( $rid, '_tdt_req_tool', $id );
				update_post_meta( $rid, '_tdt_req_user', (int) $uid );
				update_post_meta( $rid, '_tdt_req_email', strtolower( $u->user_email ) );
				update_post_meta( $rid, '_tdt_req_status', 'pending' );
				update_post_meta( $rid, '_tdt_req_payload', tdt_acct_req_json( $payload ) );
				update_post_meta( $rid, '_tdt_req_history', tdt_acct_req_json( array( array( 'at' => current_time( 'mysql' ), 'to' => 'pending', 'note' => '', 'by' => 'user' ) ) ) );
			}
			tdt_acct_edit_draft_delete( $uid, $id );
			delete_transient( 'tdt_acct_req_menu_counts' );
			return array( 'ok' => true, 'id' => (int) $rid, 'updated' => (bool) $open, 'status' => 'pending', 'count' => count( $diff ), 'flags' => $flags );
		},
	) );

	/* ---- paid job postings (needs snippet "Job board phase 3") ---- */

	register_rest_route( 'tdt/acct/v1', '/jobs', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return $uid; }
			if ( ! function_exists( 'tdt_jp_rows_for' ) ) { return array( 'ok' => true, 'items' => array(), 'available' => false ); }
			return array( 'ok' => true, 'available' => true, 'price' => function_exists( 'tdt_jp_price_label' ) ? tdt_jp_price_label() : '', 'items' => tdt_jp_rows_for( $uid ) );
		},
	) );

	/* Discard an unpaid draft. Paid listings are never destroyed from the
	   front end — they run their 30 days and the owner chooses to re-post. */
	register_rest_route( 'tdt/acct/v1', '/jobs/drop', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req->get_param( 'id' ) );
			if ( 'tdt_job' !== get_post_type( $id ) ) { return new WP_Error( 'bad_id', 'Not a job.', array( 'status' => 404 ) ); }
			$owner = (int) get_post_meta( $id, 'job_owner_user_id', true );
			if ( $owner !== (int) $uid && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( (int) get_post_meta( $id, 'job_paid_at', true ) ) { return new WP_Error( 'locked', 'This role has been paid for, so it cannot be deleted here.', array( 'status' => 409 ) ); }
			wp_delete_post( $id, true );
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/withdraw', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req->get_param( 'id' ) );
			if ( 'tdt_submission' !== get_post_type( $id ) ) { return new WP_Error( 'bad_id', 'Not a submission.', array( 'status' => 404 ) ); }
			$owner = (int) get_post_meta( $id, '_tdt_sub_user_id', true );
			if ( $owner !== (int) $uid && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( 'pending' !== ( (string) get_post_meta( $id, '_tdt_sub_state', true ) ?: 'pending' ) ) { return new WP_Error( 'locked', 'Only pending submissions can be withdrawn.', array( 'status' => 409 ) ); }
			update_post_meta( $id, '_tdt_sub_state', 'cancelled' );
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$ids = get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 200, 'fields' => 'ids', 'meta_key' => '_tdt_req_user', 'meta_value' => (int) $uid, 'orderby' => 'date', 'order' => 'DESC' ) );
			$manageable = array();
			foreach ( tdt_acct_tools_for( $uid ) as $row ) { if ( ! empty( $row['managed'] ) ) { $manageable[] = (int) $row['tool_id']; } }
			$out = array();
			foreach ( (array) $ids as $rid ) {
				$r = tdt_acct_req_get( $rid );
				if ( $r['tool_id'] ) { $r['tool_name'] = get_the_title( $r['tool_id'] ); $r['tool_link'] = get_permalink( $r['tool_id'] ); }
				$r['changes'] = tdt_acct_req_changes( $r );
				$r['flags'] = array_values( (array) ( $r['payload']['flags'] ?? array() ) );
				$r['note'] = (string) ( $r['payload']['note'] ?? '' );
				$r['can_edit'] = (bool) ( $r['tool_id'] && in_array( (int) $r['tool_id'], $manageable, true ) );
				unset( $r['payload'] );
				$out[] = $r;
			}
			return array( 'ok' => true, 'items' => $out );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests/create', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'acct_req_' . $uid, 20, HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'rate_limited', 'Too many requests — try again later.', array( 'status' => 429 ) );
			}
			$u = wp_get_current_user();
			$type = sanitize_key( $req->get_param( 'type' ) );
			if ( ! in_array( $type, array( 'edit', 'claim' ), true ) ) { return new WP_Error( 'bad_type', 'type must be edit or claim.', array( 'status' => 400 ) ); }
			$tool_id = absint( $req->get_param( 'tool_id' ) );
			$note = sanitize_textarea_field( (string) $req->get_param( 'note' ) );
			$payload = $req->get_param( 'fields' );
			if ( ! is_array( $payload ) ) { $payload = array(); }
			/* Only registered tool fields, cleaned by the same rules the full
			   editor uses. An unknown key is dropped, never stored. */
			if ( $payload ) { $payload = tdt_acct_edit_clean_fields( $payload, true ); $payload = $payload['fields']; }
			$title = ( 'claim' === $type ? 'Claim: ' : 'Edit: ' ) . ( $tool_id ? get_the_title( $tool_id ) : 'tool page' );
			$rid = wp_insert_post( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'publish', 'post_title' => $title ?: 'Request' ), true );
			if ( is_wp_error( $rid ) || ! $rid ) { return new WP_Error( 'create_failed', 'Could not create the request.', array( 'status' => 500 ) ); }
			update_post_meta( $rid, '_tdt_req_type', $type );
			update_post_meta( $rid, '_tdt_req_tool', $tool_id );
			update_post_meta( $rid, '_tdt_req_user', (int) $uid );
			update_post_meta( $rid, '_tdt_req_email', strtolower( $u->user_email ) );
			update_post_meta( $rid, '_tdt_req_status', 'pending' );
			update_post_meta( $rid, '_tdt_req_payload', tdt_acct_req_json( array( 'fields' => $payload, 'note' => mb_substr( $note, 0, 2000 ), 'proof' => sanitize_textarea_field( mb_substr( (string) $req->get_param( 'proof' ), 0, 2000 ) ) ) ) );
			update_post_meta( $rid, '_tdt_req_history', tdt_acct_req_json( array( array( 'at' => current_time( 'mysql' ), 'to' => 'pending', 'note' => '', 'by' => 'user' ) ) ) );
			/* Claim fast path: the maker hub's own check decides; its add()
			   also creates the platform account and queues the confirmation. */
			if ( 'claim' === $type && $tool_id && function_exists( 'tdt_mk_can_self_claim' ) && function_exists( 'tdt_mk_claim_add' ) ) {
				if ( tdt_mk_can_self_claim( $tool_id, $u->user_email ) ) {
					tdt_mk_claim_add( $tool_id, $u->user_email, 'account request' );
					tdt_acct_req_transition( $rid, 'approved', 'Ownership verified automatically.', 'system' );
				}
			}
			return array( 'ok' => true, 'id' => (int) $rid, 'status' => (string) get_post_meta( $rid, '_tdt_req_status', true ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests/cancel', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req->get_param( 'id' ) );
			$r = tdt_acct_req_get( $id );
			if ( ! $r ) { return new WP_Error( 'bad_id', 'Not found.', array( 'status' => 404 ) ); }
			if ( (int) $r['user_id'] !== (int) $uid && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( ! in_array( $r['status'], array( 'pending', 'info_needed' ), true ) ) { return new WP_Error( 'locked', 'Only pending requests can be cancelled.', array( 'status' => 409 ) ); }
			tdt_acct_req_transition( $id, 'cancelled', '', 'user' );
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests/respond', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$id = absint( $req->get_param( 'id' ) );
			$msg = sanitize_textarea_field( mb_substr( (string) $req->get_param( 'message' ), 0, 2000 ) );
			if ( '' === $msg ) { return new WP_Error( 'bad_msg', 'Write a short reply first.', array( 'status' => 400 ) ); }
			$r = tdt_acct_req_get( $id );
			if ( ! $r ) { return new WP_Error( 'bad_id', 'Not found.', array( 'status' => 404 ) ); }
			if ( (int) $r['user_id'] !== (int) $uid && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( 'info_needed' !== $r['status'] ) { return new WP_Error( 'locked', 'This request is not waiting for info.', array( 'status' => 409 ) ); }
			$p = $r['payload']; $p['user_reply'] = $msg;
			update_post_meta( $id, '_tdt_req_payload', tdt_acct_req_json( $p ) );
			tdt_acct_req_transition( $id, 'pending', 'You replied: ' . $msg, 'user' );
			wp_mail( 'hello@thedesigntools.site', '[Requests] reply #' . $id, $msg );
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/notifications', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return $uid; }
			return array( 'ok' => true, 'items' => tdt_acct_notifications_for( $uid ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/notifications/read', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			$list = tdt_acct_notifications_for( $uid );
			$id = (string) $req->get_param( 'id' );
			if ( 'all' === $id || '' === $id ) { foreach ( $list as &$it ) { $it['read'] = 1; } unset( $it ); }
			else { foreach ( $list as &$it ) { if ( ( $it['id'] ?? '' ) === $id ) { $it['read'] = 1; } } unset( $it ); }
			update_user_meta( $uid, 'tdt_acct_notifications', array_slice( $list, 0, 50 ) );
			return array( 'ok' => true, 'unread' => tdt_acct_unread_count( $uid ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/settings', array(
		'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			$uid = tdt_acct_rest_user( $req, true );
			if ( is_wp_error( $uid ) ) { return $uid; }
			if ( null !== $req->get_param( 'email_notif' ) ) { update_user_meta( $uid, 'tdt_acct_email_notif', $req->get_param( 'email_notif' ) ? '1' : '' ); }
			return array( 'ok' => true );
		},
	) );

} );

/* ============================================ requests: staff tooling === */

/** URL of the review queue (a submenu under Submissions, next to Requests). */
function tdt_acct_req_review_page_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'post_type' => 'tdt_submission', 'page' => 'tdt-req-review' ), $args ), admin_url( 'edit.php' ) );
}

function tdt_acct_req_admin_counts() {
	$counts = array( 'all' => 0, 'open' => 0 );
	foreach ( tdt_acct_req_statuses() as $status ) { $counts[ $status ] = 0; }
	$ids = get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 500, 'fields' => 'ids' ) );
	foreach ( (array) $ids as $rid ) {
		$status = (string) get_post_meta( $rid, '_tdt_req_status', true ) ?: 'pending';
		$counts['all']++;
		if ( isset( $counts[ $status ] ) ) { $counts[ $status ]++; }
		if ( in_array( $status, array( 'pending', 'in_review', 'info_needed' ), true ) ) { $counts['open']++; }
	}
	return $counts;
}

function tdt_acct_req_menu_count() {
	$count = get_transient( 'tdt_acct_req_menu_counts' );
	if ( false === $count ) {
		$counts = tdt_acct_req_admin_counts();
		$count = (int) ( $counts['open'] ?? 0 );
		set_transient( 'tdt_acct_req_menu_counts', $count, 120 );
	}
	return (int) $count;
}

function tdt_acct_req_admin_query_args( $status, $paged = 1 ) {
	$args = array(
		'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 30,
		'paged' => max( 1, (int) $paged ), 'orderby' => 'date', 'order' => 'DESC',
	);
	if ( 'open' === $status ) {
		$args['meta_query'] = array(
			'relation' => 'OR',
			array( 'key' => '_tdt_req_status', 'value' => array( 'pending', 'in_review', 'info_needed' ), 'compare' => 'IN' ),
			array( 'key' => '_tdt_req_status', 'compare' => 'NOT EXISTS' ),
		);
	} elseif ( 'all' !== $status && in_array( $status, tdt_acct_req_statuses(), true ) ) {
		$args['meta_query'] = array( array( 'key' => '_tdt_req_status', 'value' => $status ) );
	}
	return $args;
}

/** Apply (or refuse) one request. Shared by the queue and the quick action. */
function tdt_acct_req_handle_decision( $id, $decision, $note = '' ) {
	$request = tdt_acct_req_get( (int) $id );
	if ( ! $request ) { return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) ); }
	$decision = sanitize_key( (string) $decision );
	if ( ! in_array( $decision, array( 'approve', 'reject', 'info', 'review' ), true ) ) {
		return new WP_Error( 'bad_decision', 'Unknown action.', array( 'status' => 400 ) );
	}
	$note = sanitize_textarea_field( (string) $note );
	if ( in_array( $decision, array( 'reject', 'info' ), true ) && '' === $note ) {
		return new WP_Error( 'note_required', 'Add a short note so the account holder knows what to do.', array( 'status' => 400 ) );
	}
	$applied = 0; $failed = array();
	if ( 'approve' === $decision ) {
		if ( 'tool' !== get_post_type( (int) $request['tool_id'] ) ) {
			return new WP_Error( 'no_tool', 'The tool page this request points at no longer exists.', array( 'status' => 400 ) );
		}
		if ( 'claim' === $request['type'] ) {
			$email = strtolower( sanitize_email( (string) $request['email'] ) );
			if ( $email && function_exists( 'tdt_mk_claim_add' ) ) {
				tdt_mk_claim_add( (int) $request['tool_id'], $email, 'admin review' );
				$applied = 1;
			} elseif ( $email ) {
				add_post_meta( (int) $request['tool_id'], '_tdt_mk_claim', $email );
				if ( ! get_post_meta( (int) $request['tool_id'], '_tdt_mk_claimed_at', true ) ) { update_post_meta( (int) $request['tool_id'], '_tdt_mk_claimed_at', time() ); }
				$applied = 1;
			}
		} else {
			$payload = is_array( $request['payload'] ) ? $request['payload'] : array();
			$before = isset( $payload['before'] ) && is_array( $payload['before'] ) ? $payload['before'] : array();
			foreach ( (array) ( $payload['fields'] ?? array() ) as $key => $value ) {
				$clean = tdt_acct_edit_clean( $key, $value );
				if ( is_wp_error( $clean ) ) { $failed[] = $key; continue; }
				/* Never clobber an edit made after this request was sent. */
				if ( array_key_exists( $key, $before )
					&& tdt_acct_edit_norm( $key, tdt_acct_edit_value( (int) $request['tool_id'], $key ) ) !== tdt_acct_edit_norm( $key, $before[ $key ] ) ) {
					$failed[] = $key;
					continue;
				}
				if ( ! tdt_acct_edit_apply( (int) $request['tool_id'], $key, $clean ) ) { $failed[] = $key; continue; }
				$applied++;
			}
		}
		/* The status itself already says "Approved" in the timeline and the
		   email, so the feedback only adds what actually happened. */
		$bits = $note ? array( rtrim( $note, '.' ) . '.' ) : array();
		if ( 'claim' === $request['type'] ) {
			if ( $applied ) { $bits[] = 'Ownership confirmed — the page is now linked to this account.'; }
		} else {
			if ( $applied ) { $bits[] = $applied . ' change' . ( 1 === $applied ? '' : 's' ) . ' applied to the live page.'; }
			if ( $failed ) {
				$definitions = tdt_acct_edit_fields(); $names = array();
				foreach ( $failed as $key ) { $names[] = (string) ( $definitions[ $key ]['label'] ?? $key ); }
				$bits[] = 'Not applied: ' . implode( ', ', $names ) . '.';
			}
		}
		$message = $bits ? implode( ' ', $bits ) : 'Approved.';
		tdt_acct_req_transition( (int) $id, 'approved', $message, 'admin' );
	} elseif ( 'reject' === $decision ) {
		tdt_acct_req_transition( (int) $id, 'rejected', $note, 'admin' );
	} elseif ( 'info' === $decision ) {
		tdt_acct_req_transition( (int) $id, 'info_needed', $note, 'admin' );
	} else {
		tdt_acct_req_transition( (int) $id, 'in_review', $note ? $note : 'Review started.', 'admin' );
	}
	delete_transient( 'tdt_acct_req_menu_counts' );
	return array( 'ok' => true, 'applied' => $applied, 'failed' => $failed );
}

function tdt_acct_req_action_redirect( $id, $done ) {
	$back = wp_get_referer();
	if ( ! $back || false === strpos( $back, 'page=tdt-req-review' ) ) { $back = tdt_acct_req_review_page_url( array( 'status' => 'all' ) ); }
	$back = remove_query_arg( array( 'tdt_done', 'tdt_req', 'tdt_failed' ), $back );
	$url = add_query_arg( array( 'tdt_done' => $done, 'tdt_req' => (int) $id ), $back );
	return $url . '#req-' . (int) $id;
}

add_action( 'admin_post_tdt_acct_req_action', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.', 403 ); }
	$id = absint( $_POST['id'] ?? 0 );
	check_admin_referer( 'tdt_acct_req_action_' . $id );
	$decision = sanitize_key( $_POST['decision'] ?? '' );
	$note = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
	$result = tdt_acct_req_handle_decision( $id, $decision, $note );
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( add_query_arg( array( 'tdt_done' => 'error', 'tdt_req' => $id, 'tdt_msg' => $result->get_error_message() ), tdt_acct_req_review_page_url( array( 'status' => 'all' ) ) ) . '#req-' . $id );
		exit;
	}
	$done = 'review' === $decision ? 'review' : ( 'approve' === $decision ? 'approved' : ( 'reject' === $decision ? 'rejected' : 'info' ) );
	$url = tdt_acct_req_action_redirect( $id, $done );
	if ( $result['failed'] ) { $url = add_query_arg( 'tdt_failed', implode( ',', (array) $result['failed'] ), $url ); }
	wp_safe_redirect( $url );
	exit;
} );

add_action( 'admin_post_tdt_acct_req_quick', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.', 403 ); }
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'tdt_acct_req_quick_' . $id );
	$result = tdt_acct_req_handle_decision( $id, sanitize_key( $_GET['decision'] ?? 'approve' ), '' );
	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . TDT_REQ_CPT );
	$args = array( 'tdt_done' => is_wp_error( $result ) ? 'error' : 'approved' );
	if ( ! is_wp_error( $result ) && ! empty( $result['failed'] ) ) { $args['tdt_partial'] = count( (array) $result['failed'] ); }
	wp_safe_redirect( add_query_arg( $args, remove_query_arg( array( 'tdt_done', 'tdt_partial', '_wpnonce', 'id', 'decision' ), $back ) ) );
	exit;
} );

/* ---- menu entry, pending bubble ---- */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=tdt_submission',
		'Request review queue',
		'Request review',
		'manage_options',
		'tdt-req-review',
		'tdt_acct_req_admin_page'
	);
}, 20 );

add_action( 'admin_menu', function () {
	$count = tdt_acct_req_menu_count();
	if ( $count < 1 ) { return; }
	$badge = ' <span class="update-plugins count-' . $count . '"><span class="plugin-count">' . $count . '</span></span>';
	global $menu, $submenu;
	foreach ( (array) $menu as $i => $item ) {
		if ( isset( $item[2] ) && 'edit.php?post_type=' . TDT_REQ_CPT === $item[2] ) { $menu[ $i ][0] .= $badge; }
	}
	$parent = 'edit.php?post_type=tdt_submission';
	if ( isset( $submenu[ $parent ] ) ) {
		foreach ( $submenu[ $parent ] as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=' . TDT_REQ_CPT === $item[2] ) { $submenu[ $parent ][ $i ][0] .= $badge; }
		}
	}
}, 999 );

/* ---- list table: useful columns, status filter, quick actions ---- */

add_filter( 'manage_' . TDT_REQ_CPT . '_posts_columns', function ( $cols ) {
	return array( 'cb' => $cols['cb'] ?? '', 'title' => 'Request', 'tdt_type' => 'Type', 'tdt_status' => 'Status', 'tdt_user' => 'Account', 'tdt_flags' => 'Flags', 'date' => 'Submitted' );
} );

add_action( 'manage_' . TDT_REQ_CPT . '_posts_custom_column', function ( $col, $pid ) {
	$r = tdt_acct_req_get( $pid );
	if ( ! $r ) { return; }
	if ( 'tdt_type' === $col ) {
		echo esc_html( ucfirst( $r['type'] ) );
		if ( $r['tool_id'] ) { echo '<br><span class="tdt-req-sub">' . esc_html( get_the_title( $r['tool_id'] ) ) . '</span>'; }
	}
	if ( 'tdt_status' === $col ) {
		echo '<span class="tdt-req-pill tdt-req-pill--' . esc_attr( $r['status'] ) . '">' . esc_html( tdt_acct_req_status_label( $r['status'] ) ) . '</span>';
	}
	if ( 'tdt_user' === $col ) { echo esc_html( $r['email'] ); }
	if ( 'tdt_flags' === $col ) {
		$flags = array_values( (array) ( $r['payload']['flags'] ?? array() ) );
		if ( ! $flags ) { echo '<span class="tdt-req-sub">—</span>'; }
		else {
			echo '<span class="tdt-req-flagcount" title="' . esc_attr( implode( ' · ', $flags ) ) . '">' . count( $flags ) . '</span> ';
			echo esc_html( $flags[0] );
			if ( count( $flags ) > 1 ) { echo ' <span class="tdt-req-sub">+' . ( count( $flags ) - 1 ) . '</span>'; }
		}
	}
}, 10, 2 );

add_action( 'restrict_manage_posts', function ( $type ) {
	if ( TDT_REQ_CPT !== $type ) { return; }
	$current = sanitize_key( $_GET['tdt_status'] ?? '' );
	echo '<select name="tdt_status" aria-label="Filter requests by status"><option value="">All statuses</option>';
	echo '<option value="open"' . selected( $current, 'open', false ) . '>Open — needs a decision</option>';
	foreach ( tdt_acct_req_statuses() as $status ) {
		echo '<option value="' . esc_attr( $status ) . '"' . selected( $current, $status, false ) . '>' . esc_html( tdt_acct_req_status_label( $status ) ) . '</option>';
	}
	echo '</select>';
} );

add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || TDT_REQ_CPT !== $query->get( 'post_type' ) ) { return; }
	$status = sanitize_key( $_GET['tdt_status'] ?? '' );
	if ( '' === $status ) { return; }
	if ( 'open' === $status ) {
		$query->set( 'meta_query', array(
			'relation' => 'OR',
			array( 'key' => '_tdt_req_status', 'value' => array( 'pending', 'in_review', 'info_needed' ), 'compare' => 'IN' ),
			array( 'key' => '_tdt_req_status', 'compare' => 'NOT EXISTS' ),
		) );
	} elseif ( in_array( $status, tdt_acct_req_statuses(), true ) ) {
		$query->set( 'meta_query', array( array( 'key' => '_tdt_req_status', 'value' => $status ) ) );
	}
} );

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( TDT_REQ_CPT !== $post->post_type || ! current_user_can( 'manage_options' ) ) { return $actions; }
	$r = tdt_acct_req_get( $post->ID );
	if ( ! $r ) { return $actions; }
	$actions['tdt_review'] = '<a href="' . esc_url( add_query_arg( 'tdt_req', $post->ID, tdt_acct_req_review_page_url( array( 'status' => 'all' ) ) ) . '#req-' . $post->ID ) . '"><strong>Review</strong></a>';
	if ( in_array( $r['status'], array( 'pending', 'in_review', 'info_needed' ), true ) ) {
		$url = wp_nonce_url( add_query_arg( array( 'action' => 'tdt_acct_req_quick', 'id' => $post->ID, 'decision' => 'approve' ), admin_url( 'admin-post.php' ) ), 'tdt_acct_req_quick_' . $post->ID );
		$actions['tdt_approve'] = '<a href="' . esc_url( $url ) . '" onclick="return confirm(\'Apply this request to the live page now?\')">Approve</a>';
	}
	return $actions;
}, 10, 2 );

add_action( 'admin_head', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ( 'edit-' . TDT_REQ_CPT !== $screen->id && false === strpos( (string) $screen->id, 'tdt-req-review' ) ) ) { return; }
	echo '<style>
	.tdt-req-pill{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:650;line-height:1.5;background:#f0f0f1;color:#3c434a}
	.tdt-req-pill--pending{background:#fcf0e4;color:#8a4b08}
	.tdt-req-pill--in_review{background:#e8f0fe;color:#1d4ed8}
	.tdt-req-pill--info_needed{background:#fdf2d5;color:#7a5c00}
	.tdt-req-pill--approved{background:#e6f4ea;color:#146c2e}
	.tdt-req-pill--rejected,.tdt-req-pill--cancelled{background:#fbe9e7;color:#a12a1e}
	.tdt-req-sub{color:#646970;font-size:12px}
	.tdt-req-flagcount{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;border-radius:9px;background:#fcf0e4;color:#8a4b08;font-size:11px;font-weight:700}
	</style>';
} );

add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-' . TDT_REQ_CPT !== $screen->id ) { return; }
	$done = sanitize_key( $_GET['tdt_done'] ?? '' );
	if ( $done ) {
		$partial = absint( $_GET['tdt_partial'] ?? 0 );
		$text = 'approved' === $done
			? 'Approved and applied to the live page.' . ( $partial ? ' ' . $partial . ' field' . ( 1 === $partial ? ' was' : 's were' ) . ' not applied because the page changed since the request was sent.' : '' )
			: ( 'error' === $done ? 'The action could not be completed.' : 'Request updated.' );
		echo '<div class="notice ' . ( 'error' === $done ? 'notice-error' : 'notice-success' ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
	}
	$counts = tdt_acct_req_admin_counts();
	if ( empty( $counts['open'] ) ) { return; }
	echo '<div class="notice notice-info"><p><strong>' . (int) $counts['open'] . ' request' . ( 1 === (int) $counts['open'] ? '' : 's' ) . ' need a decision.</strong> Review field changes side by side, then approve, ask for info, or decline. <a class="button button-primary" href="' . esc_url( tdt_acct_req_review_page_url( array( 'status' => 'open' ) ) ) . '" style="margin-left:8px">Open review queue</a></p></div>';
} );

/* ---- the review queue screen ---- */

function tdt_acct_req_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.', 403 ); }
	$statuses = tdt_acct_req_statuses();
	$status = sanitize_key( $_GET['status'] ?? 'open' );
	if ( 'all' !== $status && 'open' !== $status && ! in_array( $status, $statuses, true ) ) { $status = 'open'; }
	$paged = max( 1, absint( $_GET['paged'] ?? 1 ) );
	$counts = tdt_acct_req_admin_counts();
	$query = new WP_Query( tdt_acct_req_admin_query_args( $status, $paged ) );
	$done = sanitize_key( $_GET['tdt_done'] ?? '' );
	$request_id = absint( $_GET['tdt_req'] ?? 0 );
	$failed = sanitize_text_field( wp_unslash( $_GET['tdt_failed'] ?? '' ) );
	$message = sanitize_text_field( wp_unslash( $_GET['tdt_msg'] ?? '' ) );
	$definitions = tdt_acct_edit_fields();
	?>
	<div class="wrap tdt-rq">
		<style>
			.tdt-rq{max-width:1180px;margin-right:auto}
			.tdt-rq__head{display:flex;gap:16px;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;margin:14px 0 6px}
			.tdt-rq__head h1{margin:0;font-size:23px}
			.tdt-rq__head p{margin:6px 0 0;color:#50575e;max-width:62ch}
			.tdt-rq__tabs{display:flex;gap:6px;flex-wrap:wrap;margin:16px 0 18px}
			.tdt-rq__tab{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border:1px solid #c3c4c7;border-radius:999px;background:#fff;color:#1d2327;text-decoration:none;font-weight:600;font-size:13px}
			.tdt-rq__tab:hover{border-color:#2271b1;color:#2271b1}
			.tdt-rq__tab.is-on{background:#1d2327;border-color:#1d2327;color:#fff}
			.tdt-rq__tab span{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 5px;border-radius:10px;background:#f0f0f1;color:#3c434a;font-size:11px}
			.tdt-rq__tab.is-on span{background:#fff;color:#1d2327}
			.tdt-rq-card{background:#fff;border:1px solid #dcdcde;border-left:4px solid #c3c4c7;border-radius:10px;margin:0 0 16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
			.tdt-rq-card--pending{border-left-color:#dba617}
			.tdt-rq-card--in_review{border-left-color:#2271b1}
			.tdt-rq-card--info_needed{border-left-color:#b26200}
			.tdt-rq-card--approved{border-left-color:#00a32a}
			.tdt-rq-card--rejected,.tdt-rq-card--cancelled{border-left-color:#d63638}
			.tdt-rq-card__head{padding:16px 20px 10px}
			.tdt-rq-card__top{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
			.tdt-rq-card__id{font-weight:700;color:#646970}
			.tdt-rq-card__meta{color:#646970;font-size:12px}
			.tdt-rq-card__title{margin:8px 0 2px;font-size:18px;line-height:1.3}
			.tdt-rq-card__by{margin:0;color:#50575e;font-size:13px}
			.tdt-rq-card__by a{color:#2271b1;text-decoration:none}
			.tdt-rq__flags{display:flex;gap:6px;flex-wrap:wrap;padding:4px 20px 12px}
			.tdt-rq__flag{display:inline-flex;align-items:center;gap:4px;background:#fcf0e4;color:#8a4b08;border-radius:999px;padding:3px 10px;font-size:11px;font-weight:650}
			.tdt-rq__flag--calm{background:#eef2ff;color:#29345b}
			.tdt-rq-diff{margin:0 20px 14px;border:1px solid #dcdcde;border-radius:8px;overflow:auto;max-height:440px}
			.tdt-rq-diff table{width:100%;border-collapse:collapse;font-size:13px}
			.tdt-rq-diff th,.tdt-rq-diff td{padding:9px 12px;text-align:left;vertical-align:top;border-top:1px solid #f0f0f1}
			.tdt-rq-diff thead th{position:sticky;top:0;background:#f6f7f7;border-top:0;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#646970}
			.tdt-rq-diff tbody th{width:26%;font-weight:600}
			.tdt-rq-diff tbody th span{display:block;font-weight:400;font-size:11px;color:#646970;text-transform:uppercase;letter-spacing:.03em}
			.tdt-rq-diff td{width:37%;white-space:pre-wrap;overflow-wrap:anywhere;color:#3c434a;max-height:160px;overflow:auto}
			.tdt-rq-diff td.old{background:#fcf0f1;color:#8a2424}
			.tdt-rq-diff td.new{background:#edfaef;color:#0a4b1c;font-weight:500}
			.tdt-rq-diff tr.is-stale td.old{background:#fdf2d5;color:#6a4a00}
			.tdt-rq-stale{display:block;margin-top:5px;font-size:11px;font-weight:650;color:#8a4b08}
			.tdt-rq-diff tr:not(.is-changed) td{opacity:.6}
			.tdt-rq__body{padding:0 20px 16px;color:#3c434a;font-size:13px}
			.tdt-rq__body h3{margin:8px 0 4px;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#646970}
			.tdt-rq__body p{margin:0 0 8px;white-space:pre-wrap}
			.tdt-rq__body details{margin-top:8px}
			.tdt-rq__body summary{cursor:pointer;color:#2271b1}
			.tdt-rq__foot{display:flex;gap:14px;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;padding:12px 20px 16px;border-top:1px solid #f0f0f1;background:#fafafa;border-radius:0 0 9px 9px}
			.tdt-rq-actions{flex:1;min-width:260px}
			.tdt-rq-actions textarea{width:100%;min-height:52px;margin:0 0 8px}
			.tdt-rq-actions__buttons{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
			.tdt-rq-actions__buttons .button-link{color:#646970;text-decoration:underline}
			.tdt-rq-actions--done{display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}
			.tdt-rq-actions--done p{margin:0;color:#50575e}
			.tdt-rq__empty{background:#fff;border:1px dashed #c3c4c7;border-radius:10px;padding:46px 24px;text-align:center;color:#50575e}
			.tdt-rq__empty h2{margin:0 0 6px}
			.tdt-rq__page{display:flex;gap:10px;justify-content:center;margin:20px 0}
			.tdt-rq__page .page-numbers{padding:5px 11px;border:1px solid #c3c4c7;border-radius:6px;text-decoration:none;background:#fff}
			.tdt-rq__page .page-numbers.current{background:#1d2327;border-color:#1d2327;color:#fff}
			@media (max-width:782px){.tdt-rq-diff tbody th,.tdt-rq-diff td{display:block;width:auto}.tdt-rq-diff thead{display:none}.tdt-rq-diff tbody th{border-top:1px solid #f0f0f1;padding-bottom:0}}
		</style>
		<div class="tdt-rq__head">
			<div>
				<h1>Request review</h1>
				<p>Every edit and claim request, with the live value beside the proposed one. Approving an edit writes the fields to the tool page immediately; the account holder is emailed on every decision.</p>
			</div>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . TDT_REQ_CPT ) ); ?>">Open plain list</a>
		</div>

		<?php if ( $done ) : ?>
			<div class="notice <?php echo 'error' === $done ? 'notice-error' : 'notice-success'; ?> is-dismissible"><p>
				<?php
				$texts = array(
					'approved' => 'Approved — the proposed changes are live.',
					'rejected' => 'Declined — the account holder has been emailed your note.',
					'info' => 'Asked for more information — the account holder has been emailed.',
					'review' => 'Marked as in review.',
					'error' => 'The action could not be completed.',
				);
				echo esc_html( $texts[ $done ] ?? 'Request updated.' );
				if ( $failed ) {
					$labels = array();
					foreach ( explode( ',', $failed ) as $key ) { $labels[] = $definitions[ $key ]['label'] ?? $key; }
					echo ' ' . esc_html( 'Not applied: ' . implode( ', ', $labels ) . '.' );
				}
				if ( $message ) { echo ' ' . esc_html( $message ); }
				?>
			</p></div>
		<?php endif; ?>

		<nav class="tdt-rq__tabs" aria-label="Filter requests">
			<?php
			$tabs = array( 'open' => 'Needs a decision' );
			foreach ( $statuses as $key ) {
				if ( in_array( $key, array( 'cancelled' ), true ) ) { continue; }
				$tabs[ $key ] = tdt_acct_req_status_label( $key );
			}
			$tabs['all'] = 'All';
			foreach ( $tabs as $key => $label ) {
				$count = (int) ( $counts[ $key ] ?? 0 );
				printf(
					'<a class="tdt-rq__tab%s" href="%s">%s <span>%d</span></a>',
					$key === $status ? ' is-on' : '',
					esc_url( tdt_acct_req_review_page_url( array( 'status' => $key ) ) ),
					esc_html( $label ),
					$count
				);
			}
			?>
		</nav>

		<?php if ( ! $query->posts ) : ?>
			<div class="tdt-rq__empty"><h2>Nothing here</h2><p>No requests match this filter. Try “All” to see the archive.</p></div>
		<?php endif; ?>

		<?php
		foreach ( $query->posts as $post ) :
			$r = tdt_acct_req_get( $post->ID );
			if ( ! $r ) { continue; }
			$changes = tdt_acct_req_changes( $r, true );
			$flags = array_values( array_unique( array_merge(
				(array) ( $r['payload']['flags'] ?? array() ),
				tdt_acct_edit_flags( (int) $r['tool_id'], (array) ( $r['payload']['fields'] ?? array() ) )
			) ) );
			$stale = false;
			foreach ( $changes as $change ) { if ( ! empty( $change['stale'] ) ) { $stale = true; break; } }
			if ( $stale ) { $flags[] = 'live page changed since this was sent'; }
			$is_open = in_array( $r['status'], array( 'pending', 'in_review', 'info_needed' ), true );
			$tool_link = $r['tool_id'] ? get_edit_post_link( (int) $r['tool_id'], 'raw' ) : '';
			$public_link = $r['tool_id'] ? get_permalink( (int) $r['tool_id'] ) : '';
			$note = (string) ( $r['payload']['note'] ?? '' );
			$proof = (string) ( $r['payload']['proof'] ?? '' );
			?>
			<article class="tdt-rq-card tdt-rq-card--<?php echo esc_attr( $r['status'] ); ?>" id="req-<?php echo (int) $post->ID; ?>">
				<header class="tdt-rq-card__head">
					<div class="tdt-rq-card__top">
						<span class="tdt-req-pill tdt-req-pill--<?php echo esc_attr( $r['status'] ); ?>"><?php echo esc_html( tdt_acct_req_status_label( $r['status'] ) ); ?></span>
						<span class="tdt-rq-card__id">#<?php echo (int) $post->ID; ?></span>
						<span class="tdt-rq-card__meta"><?php echo esc_html( ucfirst( $r['type'] ) ); ?> · <?php echo esc_html( $r['date'] ); ?> · <?php echo esc_html( human_time_diff( get_the_time( 'U', $post->ID ), current_time( 'timestamp' ) ) ); ?> ago</span>
					</div>
					<h2 class="tdt-rq-card__title"><?php echo esc_html( $r['title'] ); ?></h2>
					<p class="tdt-rq-card__by">
						<?php echo esc_html( $r['email'] ?: 'unknown account' ); ?>
						<?php if ( $tool_link ) : ?> · <a href="<?php echo esc_url( $tool_link ); ?>">Edit the tool</a><?php endif; ?>
						<?php if ( $public_link ) : ?> · <a href="<?php echo esc_url( $public_link ); ?>" target="_blank" rel="noopener">View the live page</a><?php endif; ?>
					</p>
				</header>

				<?php if ( $flags ) : ?>
					<div class="tdt-rq__flags">
						<?php foreach ( $flags as $flag ) : ?>
							<span class="tdt-rq__flag<?php echo false !== strpos( $flag, 'not claimed' ) ? ' tdt-rq__flag--calm' : ''; ?>"><?php echo esc_html( $flag ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $changes ) : ?>
					<div class="tdt-rq-diff">
						<table>
							<thead><tr><th scope="col">Field</th><th scope="col">Live page</th><th scope="col">Proposed</th></tr></thead>
							<tbody>
								<?php foreach ( $changes as $change ) : ?>
									<tr class="<?php echo $change['changed'] ? 'is-changed' : ''; ?><?php echo ! empty( $change['stale'] ) ? ' is-stale' : ''; ?>">
										<th scope="row"><span><?php echo esc_html( $change['group'] ); ?></span><?php echo esc_html( $change['label'] ); ?></th>
										<td class="old"><?php echo esc_html( $change['current'] ); ?><?php if ( ! empty( $change['stale'] ) ) : ?><span class="tdt-rq-stale">Changed on the live page since this request was sent</span><?php endif; ?></td>
										<td class="new"><?php echo esc_html( $change['proposed'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<div class="tdt-rq__body">
					<?php if ( 'claim' === $r['type'] ) : ?>
						<h3>Ownership proof</h3>
						<p><?php echo esc_html( $proof ?: 'No proof supplied.' ); ?></p>
					<?php endif; ?>
					<?php if ( $note ) : ?>
						<h3>Note from the account holder</h3>
						<p><?php echo esc_html( $note ); ?></p>
					<?php endif; ?>
					<?php if ( $r['history'] ) : ?>
						<details>
							<summary>History (<?php echo count( (array) $r['history'] ); ?>)</summary>
							<ol>
								<?php foreach ( (array) $r['history'] as $entry ) : ?>
									<li><?php echo esc_html( ( $entry['at'] ?? '' ) . ' — ' . tdt_acct_req_status_label( $entry['to'] ?? '' ) . ( ! empty( $entry['note'] ) ? ': ' . $entry['note'] : '' ) . ' (' . ( $entry['by'] ?? 'system' ) . ')' ); ?></li>
								<?php endforeach; ?>
							</ol>
						</details>
					<?php endif; ?>
				</div>

				<div class="tdt-rq__foot">
					<?php if ( $is_open ) : ?>
						<form class="tdt-rq-actions" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="tdt_acct_req_action">
							<input type="hidden" name="id" value="<?php echo (int) $post->ID; ?>">
							<?php wp_nonce_field( 'tdt_acct_req_action_' . $post->ID ); ?>
							<label class="screen-reader-text" for="tdt-rq-note-<?php echo (int) $post->ID; ?>">Note to the account holder</label>
							<textarea id="tdt-rq-note-<?php echo (int) $post->ID; ?>" name="note" rows="2" placeholder="Note to the account holder — required to ask for info or decline, optional when approving."></textarea>
							<div class="tdt-rq-actions__buttons">
								<button type="submit" name="decision" value="approve" class="button button-primary" onclick="return confirm('Apply these changes to the live page now?')">Approve &amp; apply</button>
								<button type="submit" name="decision" value="info" class="button">Ask for info</button>
								<button type="submit" name="decision" value="reject" class="button">Decline</button>
								<?php if ( 'pending' === $r['status'] ) : ?>
									<button type="submit" name="decision" value="review" class="button-link">Mark in review</button>
								<?php endif; ?>
							</div>
						</form>
					<?php else : ?>
						<div class="tdt-rq-actions tdt-rq-actions--done">
							<p><?php echo esc_html( $r['feedback'] ?: 'No decision note.' ); ?></p>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="tdt_acct_req_action">
								<input type="hidden" name="id" value="<?php echo (int) $post->ID; ?>">
								<?php wp_nonce_field( 'tdt_acct_req_action_' . $post->ID ); ?>
								<button type="submit" name="decision" value="review" class="button">Reopen for review</button>
							</form>
						</div>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>

		<?php if ( $query->max_num_pages > 1 ) : ?>
			<div class="tdt-rq__page">
				<?php
				echo wp_kses_post( paginate_links( array(
					'base' => add_query_arg( 'paged', '%#%', tdt_acct_req_review_page_url( array( 'status' => $status ) ) ),
					'format' => '', 'current' => $paged, 'total' => (int) $query->max_num_pages,
					'prev_text' => '← Newer', 'next_text' => 'Older →',
				) ) );
				?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/* ================================================== robots (no hijack) === */

/* NOTE: v1 redirected /maker/ and /manage-listing/ into /account/. Removed
   in v2 — those pages carry working flows (maker claim/reply/verified
   purchase, listing edits) linked from the dashboard itself. Stealing them
   broke "Open maker dashboard". This hub links to them instead. */

add_filter( 'wp_robots', function ( $robots ) {
	if ( function_exists( 'is_page' ) && ( is_page( 'account' ) || is_page( 'maker' ) || is_page( 'manage-listing' ) ) ) {
		$robots['noindex'] = true; $robots['nofollow'] = true;
	}
	return $robots;
} );

/* ============================================================== header === */

/* Pre-paint boot (priority 0): a tdt_acct=1 cookie means "signed in here
   before". Stamp <html> before first paint so CSS can hide the logged-out
   Sign-in link — no flash, no layout shift. Verified server-side on load. */
add_action( 'wp_head', function () {
	echo '<script>(function(){try{if(/(?:^|;\\s*)tdt_acct=1/.test(document.cookie)){document.documentElement.classList.add("tdt-is-in");}}catch(e){}})();</script>';
	echo '<style>html.tdt-is-in [data-tdt-signin]{display:none!important}html:not(.tdt-is-in) [data-tdt-profile]{display:none!important}</style>';
}, 0 );

/* Header profile + bell + dashboard injection. Upgrades existing Sign-in
   links so desktop AND the separate mobile menu both work, no menu rebuild.
   The dashboard script runs at wp_footer priority 20; ours hooks earlier so
   the MutationObserver is in place before its async load() draws. */
add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	$dashboard = did_action( 'tdt_account_dashboard_rendered' ) || is_page( 'account' );
	?>
	<style>
	.tdt-account-slot{display:none!important}
	.tdt-mcp-link{display:inline-flex!important;align-items:center;gap:5px;padding:6px 11px!important;border-radius:999px!important;background:var(--inhouse-bg,#EEF2FF)!important;color:var(--ink-2,#29345B)!important;font-size:12px!important;font-weight:650!important;text-decoration:none!important}
	.tdt-mcp-link:hover{filter:brightness(.97);color:var(--ink,#171717)!important}
	.tdt-profile{position:relative;display:inline-flex;align-items:center;gap:8px}
	.tdt-profile>button{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border:1px solid var(--control-line,#C9C9CF);background:var(--paper,#fff);color:var(--ink,#171717);border-radius:50%;padding:3px;cursor:pointer}
	.tdt-profile>button:focus-visible,.tdt-profile a:focus-visible,.tdt-bell:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:2px}
	.tdt-profile .tdt-avatar{width:28px;height:28px;border-radius:50%;background:var(--solid,#171717);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex:none;overflow:hidden}
	.tdt-profile .tdt-avatar img{width:24px;height:24px;border-radius:50%}
	.tdt-profile .tdt-menu{position:absolute;right:0;top:calc(100% + 8px);min-width:230px;background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.12);padding:6px;z-index:60}
	.tdt-profile .tdt-menu a{display:flex;padding:9px 12px;border-radius:8px;color:var(--ink,#171717)!important;text-decoration:none;font-size:14px}
	.tdt-profile .tdt-menu a:hover{background:var(--wash,#FAFAFB)}
	.tdt-profile .tdt-menu hr{border:0;border-top:1px solid var(--line,#E6E6E6);margin:6px 4px}
	.tdt-profile .tdt-menu .tdt-menu-h{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--sub,#5A5A63);padding:8px 12px 2px}
	.tdt-bell{position:relative;border:1px solid var(--control-line,#C9C9CF);background:var(--paper,#fff);border-radius:999px;width:36px;height:36px;cursor:pointer;color:var(--ink,#171717);display:inline-flex;align-items:center;justify-content:center}
	.tdt-bell svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
	.tdt-bell .tdt-count{position:absolute;top:-6px;right:-6px;background:#B42318;color:#fff;font-size:10px;font-weight:700;min-width:18px;height:18px;border-radius:999px;display:flex;align-items:center;justify-content:center;padding:0 4px}
	/* Account as top-level (not inside For makers): keep the pill + bell on the nav row. */
	nav.tdt-nav>.tdt-profile,nav.tdt-nav>.tdt-bell{flex:none}
	.tdt-mobile-profile{display:grid;gap:8px;padding:12px;border:1px solid var(--line,#E6E6E6);border-radius:14px;margin:12px 0;background:var(--paper,#fff)}
	.tdt-mobile-profile__btn{display:flex;align-items:center;gap:10px;font-weight:650;font-size:15px;color:var(--ink,#171717)!important;text-decoration:none}
	.tdt-mobile-profile__btn .tdt-avatar{width:28px;height:28px;border-radius:50%;background:var(--solid,#171717);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700}
	.tdt-mobile-profile__sub{font-size:13.5px;color:var(--sub,#5A5A63)!important;text-decoration:none}
	<?php if ( $dashboard ) : ?>
	/* Injected panels reuse the dashboard's own td-* classes. Only the bits
	   the shell does not define (our form + action cluster + timeline) need
	   paint of their own, mirroring td-form/td-row/td-list line for line. */
	[data-tdt-panel] .tdt-form{display:grid;gap:12px;margin-top:14px;border-top:1px solid var(--line-2,#EFEFEF);padding-top:14px}
	[data-tdt-panel] .tdt-form label{font-weight:600;font-size:13.5px;display:block;color:var(--ink,#171717)}
	[data-tdt-panel] .tdt-form label small{font-weight:400;color:var(--sub,#5A5A63)}
	[data-tdt-panel] .tdt-form input,[data-tdt-panel] .tdt-form textarea,[data-tdt-panel] .tdt-form select{width:100%;margin-top:5px;padding:10px 12px;border:1px solid var(--control-line,#C9C9CF);border-radius:10px;background:var(--paper,#fff);color:var(--ink,#171717);font:inherit;font-size:15px}
	[data-tdt-panel] .tdt-form input:focus-visible,[data-tdt-panel] .tdt-form textarea:focus-visible,[data-tdt-panel] .tdt-form select:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:2px}
	[data-tdt-panel] .tdt-acts{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:flex-end;flex:none}
	[data-tdt-panel] .tdt-timeline{margin:10px 0 0;padding-left:18px;font-size:13px;color:var(--sub,#5A5A63)}
	[data-tdt-panel] [data-tdtfilter][aria-pressed="true"]{border-color:var(--accent,#2454FF);box-shadow:0 0 0 1px var(--accent,#2454FF);}
	[data-tdt-panel] .tdt-timeline li{margin:3px 0}
	[data-tdt-panel] .tdt-filterbar{display:flex;gap:8px;flex-wrap:wrap;padding:14px 20px;border-bottom:1px solid var(--line-2,#EFEFEF)}
	[data-tdt-panel] .tdt-filterbar input,[data-tdt-panel] .tdt-filterbar select{padding:9px 12px;border:1px solid var(--control-line,#C9C9CF);border-radius:10px;font-size:14px;background:var(--paper,#fff);color:var(--ink,#171717);font:inherit}
	[data-tdt-panel] .tdt-filterbar input{flex:1;min-width:160px}
	/* ---------- full-page editor ---------- */
	[data-tdt-panel] .tdt-flash{background:var(--free-bg,#E7F6EF);color:var(--free,#076B43)}
	[data-tdt-panel] .tdt-flags{display:flex;gap:6px;flex-wrap:wrap;margin:10px 0 2px}
	[data-tdt-panel] .tdt-flag{display:inline-flex;align-items:center;padding:3px 9px;border-radius:999px;background:var(--deal-bg,#FDF0E3);color:var(--deal,#9A4708);font-size:11px;font-weight:650}
	[data-tdt-panel] .tdt-reqdiff{margin:10px 0 0;font-size:13px}
	[data-tdt-panel] .tdt-reqdiff summary{cursor:pointer;font-weight:600;font-size:13px}
	[data-tdt-panel] .tdt-reqdiff ul{list-style:none;margin:8px 0 0;padding:0;display:grid;gap:6px}
	[data-tdt-panel] .tdt-reqdiff li{display:flex;gap:8px;align-items:baseline;flex-wrap:wrap;padding:7px 10px;border:1px solid var(--line-2,#EFEFEF);border-radius:9px;background:var(--wash,#FAFAFB)}
	[data-tdt-panel] .tdt-reqdiff li b{flex:none;min-width:120px}
	[data-tdt-panel] .tdt-reqdiff__old{color:var(--sub,#5A5A63);text-decoration:line-through;max-width:42%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
	[data-tdt-panel] .tdt-reqdiff__new{font-weight:600;max-width:42%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
	[data-tdt-panel] .tdt-reqdiff__arrow{color:var(--sub,#5A5A63)}
	[data-tdt-panel] .tdt-ed__head{display:flex;gap:14px;align-items:flex-start;justify-content:space-between;flex-wrap:wrap}
	[data-tdt-panel] .tdt-ed__head h4{margin:0;font-size:17px}
	[data-tdt-panel] .tdt-ed__head p{margin:4px 0 0}
	[data-tdt-panel] .tdt-ed__links{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
	[data-tdt-panel] .tdt-ed__bar{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin:14px 0 4px;padding:10px 12px;border:1px solid var(--line,#E6E6E6);border-radius:12px;background:var(--wash,#FAFAFB);position:sticky;top:8px;z-index:6}
	[data-tdt-panel] .tdt-ed__draft{font-size:12.5px;color:var(--sub,#5A5A63)}
	[data-tdt-panel] .tdt-ed__count{font-size:12.5px;font-weight:650;color:var(--ink-2,#29345B);background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);padding:4px 10px;border-radius:999px;white-space:nowrap}
	[data-tdt-panel] .tdt-ed__buttons{display:flex;gap:8px;flex-wrap:wrap}
	[data-tdt-panel] .tdt-ed__form{border-top:0;padding-top:0;margin-top:6px}
	[data-tdt-panel] .tdt-ed__group{border:1px solid var(--line,#E6E6E6);border-radius:12px;margin:0 0 12px;background:var(--paper,#fff);overflow:hidden}
	[data-tdt-panel] .tdt-ed__group>summary{display:flex;gap:10px;align-items:center;justify-content:space-between;cursor:pointer;padding:13px 16px;font-weight:650;background:var(--wash,#FAFAFB);border-bottom:1px solid var(--line-2,#EFEFEF);list-style:none}
	[data-tdt-panel] .tdt-ed__group>summary::-webkit-details-marker{display:none}
	[data-tdt-panel] .tdt-ed__group>summary:before{content:'▸';display:inline-block;margin-right:2px;color:var(--sub,#5A5A63);transition:transform .15s ease}
	[data-tdt-panel] .tdt-ed__group[open]>summary:before{transform:rotate(90deg)}
	[data-tdt-panel] .tdt-ed__gcount{font-size:11px;font-weight:650;color:var(--deal,#9A4708);background:var(--deal-bg,#FDF0E3);border-radius:999px;padding:2px 8px}
	[data-tdt-panel] .tdt-ed__gcount:empty{display:none}
	[data-tdt-panel] .tdt-ed__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;padding:16px}
	[data-tdt-panel] .tdt-ed__field{position:relative;display:flex;flex-direction:column;gap:0;padding:8px 10px;border:1px solid transparent;border-radius:10px;min-width:0}
	[data-tdt-panel] .tdt-ed__field--wide{grid-column:1/-1}
	[data-tdt-panel] .tdt-ed__field.is-changed{background:var(--deal-bg,#FDF0E3);border-color:color-mix(in srgb,var(--deal,#9A4708) 25%,transparent)}
	[data-tdt-panel] .tdt-ed__field.has-error{background:#FEF3F2;border-color:#D92D20}
	[data-tdt-panel] .tdt-ed__label{font-weight:600;font-size:13.5px;color:var(--ink,#171717)}
	[data-tdt-panel] .tdt-ed__field em{color:#B42318;font-style:normal}
	[data-tdt-panel] .tdt-ed__live{display:block;margin-top:5px;font-size:12px;color:var(--sub,#5A5A63);overflow-wrap:anywhere}
	[data-tdt-panel] .tdt-ed__live b{font-weight:500;color:var(--ink-2,#3F3F42)}
	[data-tdt-panel] .tdt-ed__hint{display:block;margin-top:3px;font-size:12px;color:var(--sub,#5A5A63)}
	[data-tdt-panel] .tdt-ed__err{display:block;margin-top:5px;font-size:12px;font-weight:600;color:#B42318}
	[data-tdt-panel] .tdt-ed__checks{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
	[data-tdt-panel] .tdt-ed__check{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border:1px solid var(--control-line,#C9C9CF);border-radius:999px;font-weight:500!important;font-size:13px!important;cursor:pointer}
	[data-tdt-panel] .tdt-ed__check input{width:auto!important;margin:0!important}
	[data-tdt-panel] .tdt-ed__note{display:block;margin-top:2px}
	[data-tdt-panel] .tdt-ed__note small{font-weight:400;color:var(--sub,#5A5A63)}
	[data-tdt-panel] .tdt-ed__pick{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:8px}
	[data-tdt-panel] .tdt-ed__pick li{display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;padding:12px 14px;border:1px solid var(--line-2,#EFEFEF);border-radius:10px}
	[data-tdt-panel] .tdt-ed__pick b{display:block;font-size:14.5px}
	[data-tdt-panel] .tdt-ed__pick span{display:block;font-size:12.5px;color:var(--sub,#5A5A63);margin-top:2px}
	[data-tdt-panel] .tdt-ed__drafttag{font-style:normal;font-weight:650;color:var(--deal,#9A4708)}
	/* ---------- editor preview ---------- */
	[data-tdt-panel] .tdt-pvw{margin:14px 0 4px;border:1px dashed var(--control-line,#C9C9CF);border-radius:14px;padding:12px;background:var(--wash,#FAFAFB)}
	[data-tdt-panel] .tdt-pv{background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:12px;padding:20px 22px;color:var(--ink,#171717)}
	[data-tdt-panel] .tdt-pv__hero{display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid var(--line-2,#EFEFEF)}
	[data-tdt-panel] .tdt-pv__logo{width:64px;height:64px;border-radius:14px;background:var(--solid,#171717);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:24px;font-weight:650;overflow:hidden;flex:none}
	[data-tdt-panel] .tdt-pv__logo img{width:100%;height:100%;object-fit:cover}
	[data-tdt-panel] .tdt-pv__head{flex:1;min-width:200px}
	[data-tdt-panel] .tdt-pv__head h1{font-size:26px;line-height:1.15;margin:0 0 6px;letter-spacing:-.02em}
	[data-tdt-panel] .tdt-pv__meta{display:flex;gap:6px;flex-wrap:wrap}
	[data-tdt-panel] .tdt-pv__tag{display:inline-flex;padding:3px 9px;border-radius:999px;background:var(--ink,#171717);color:#fff;font-size:11px;font-weight:650}
	[data-tdt-panel] .tdt-pv__tag--soft{background:var(--wash,#F1F1F3);color:var(--ink-2,#3F3F42)}
	[data-tdt-panel] .tdt-pv__visit{display:inline-flex;padding:8px 14px;border-radius:10px;background:var(--accent,#2454FF);color:#fff;font-weight:650;font-size:13px}
	[data-tdt-panel] .tdt-pv__lede{font-size:16.5px;line-height:1.5;color:var(--ink-2,#29345B);margin:14px 0}
	[data-tdt-panel] .tdt-pv__facts{display:flex;gap:10px;flex-wrap:wrap;margin:10px 0 16px}
	[data-tdt-panel] .tdt-pv__facts div{border:1px solid var(--line,#E6E6E6);border-radius:10px;padding:8px 12px;min-width:120px}
	[data-tdt-panel] .tdt-pv__facts span{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--sub,#5A5A63)}
	[data-tdt-panel] .tdt-pv__facts b{font-size:13.5px;font-weight:600}
	[data-tdt-panel] .tdt-pv__sec{margin:16px 0}
	[data-tdt-panel] .tdt-pv__sec h2{font-size:19px;margin:0 0 6px}
	[data-tdt-panel] .tdt-pv__sec h3{font-size:15px;margin:0 0 6px}
	[data-tdt-panel] .tdt-pv__sec p{margin:0;line-height:1.6}
	[data-tdt-panel] .tdt-pv__sec ul{margin:0;padding-left:18px;line-height:1.6}
	[data-tdt-panel] .tdt-pv__cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
	[data-tdt-panel] .tdt-pv__sec--pro,[data-tdt-panel] .tdt-pv__sec--con{border:1px solid var(--line,#E6E6E6);border-radius:12px;padding:12px 14px}
	[data-tdt-panel] .tdt-pv__sec--pro{background:var(--free-bg,#E7F6EF)}
	[data-tdt-panel] .tdt-pv__sec--con{background:var(--deal-bg,#FDF0E3)}
	[data-tdt-panel] .tdt-pv__plain{list-style:none;padding:0}
	[data-tdt-panel] .tdt-pv__note{margin:18px 0 0;padding-top:12px;border-top:1px solid var(--line-2,#EFEFEF);font-size:12px;color:var(--sub,#5A5A63)}
	/* Fallback shell (only when #tdt-dash itself is missing): the same td-*
	   look on our own root so the panels never render unstyled. */
	#tdt-acct-fallback{max-width:1080px;margin:24px auto;color:var(--ink,#171717);font-size:15px;line-height:1.5}
	#tdt-acct-fallback .td-pagehead{display:flex;gap:12px;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;margin:0 0 18px}
	#tdt-acct-fallback .td-pagehead h3{font-size:21px;font-weight:650;margin:0}
	#tdt-acct-fallback .td-card{border:1px solid var(--line,#E6E6E6);background:var(--paper,#fff);border-radius:14px;padding:20px 22px;margin:0 0 16px}
	#tdt-acct-fallback .td-card--flush{padding:0;overflow:hidden}
	#tdt-acct-fallback .td-cardtitle{padding:14px 20px;border-bottom:1px solid var(--line,#E6E6E6);font-size:14px;font-weight:650}
	#tdt-acct-fallback .td-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:0 0 22px}
	#tdt-acct-fallback .td-stat{display:flex;flex-direction:column;gap:6px;text-align:left;border:1px solid var(--line,#E6E6E6);background:var(--paper,#fff);border-radius:14px;padding:16px 18px;font:inherit;color:inherit;cursor:pointer}
	#tdt-acct-fallback .td-stat span{font-size:12.5px;font-weight:600;color:var(--sub,#5A5A63)}
	#tdt-acct-fallback .td-stat strong{font-size:22px;font-weight:650;letter-spacing:-.02em;line-height:1.2}
	#tdt-acct-fallback .td-stat small{font-size:13px;color:var(--sub,#5A5A63)}
	#tdt-acct-fallback .td-list{list-style:none;margin:0;padding:0}
	#tdt-acct-fallback .td-list li{display:flex;gap:14px;align-items:center;justify-content:space-between;padding:14px 20px;border-top:1px solid var(--line-2,#EFEFEF)}
	#tdt-acct-fallback .td-list li:first-child{border-top:0}
	#tdt-acct-fallback .td-list b{display:block;font-size:14.5px;font-weight:600}
	#tdt-acct-fallback .td-list span{font-size:13.5px;color:var(--sub,#5A5A63)}
	#tdt-acct-fallback .td-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:9px 16px;border-radius:10px;border:1px solid var(--control-line,#C9C9CF);background:var(--paper,#fff);color:var(--ink,#171717);font:inherit;font-weight:600;font-size:14px;cursor:pointer;text-decoration:none;line-height:1.2;white-space:nowrap}
	#tdt-acct-fallback .td-btn--go{background:var(--accent,#2454FF);border-color:var(--accent,#2454FF);color:#fff}
	#tdt-acct-fallback .td-btn--sm{padding:6px 12px;font-size:13px}
	#tdt-acct-fallback .td-chip{display:inline-flex;align-items:center;font-size:12px;font-weight:650;padding:3px 10px;border-radius:999px;background:var(--wash,#F1F1F3);color:var(--ink-2,#3F3F42);white-space:nowrap}
	#tdt-acct-fallback .td-chip--live{background:var(--free-bg,#E7F6EF);color:var(--free,#076B43)}
	#tdt-acct-fallback .td-chip--wait{background:var(--deal-bg,#FDF0E3);color:var(--deal,#9A4708)}
	#tdt-acct-fallback .td-muted{color:var(--sub,#5A5A63)}
	#tdt-acct-fallback .td-small{font-size:13px}
	#tdt-acct-fallback .td-note{border-radius:10px;padding:10px 14px;margin:12px 0;font-size:14px;background:var(--deal-bg,#FDF0E3);color:var(--deal,#9A4708)}
	#tdt-acct-fallback .td-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:16px}
	#tdt-acct-fallback .td-empty{text-align:center;padding:36px 22px}
	#tdt-acct-fallback a{color:var(--accent,#2454FF)}
	<?php endif; ?>
	</style>
	<script>
	(function(){
		var API='/wp-json/tdt/acct/v1', V3='/wp-json/tdt/v3';
		var MY={
			submissions:{label:'Your submissions',icon:'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 12h8M8 8h8M8 16h5"/>'},
			jobs:{label:'My Jobs',icon:'<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2"/>'},
			requests:{label:'Requests',icon:'<path d="M4 6h16M4 12h16M4 18h10"/>'},
			notifications:{label:'Notifications',icon:'<path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/>'}
		};
		var ORDER=['submissions','jobs','requests','notifications'];
		var state={me:null,counts:null,unread:0,tools:null,jobs:null,reqs:null,notes:null,gotoTheirs:'',filter:'',q:'',painted:'',drafts:{},editorTools:null,pendingEdit:null,pendingClaim:null,flash:''};
		var BELL_SVG='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/></svg>';
		function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
		function icon(k){return '<svg viewBox="0 0 24 24" aria-hidden="true">'+MY[k].icon+'</svg>';}
		function dash(){return document.getElementById('tdt-dash');}
		function myTab(){var h=String(location.hash||'').replace('#','');return MY[h]?h:null;}
		function call(path,opts){opts=opts||{};opts.credentials='same-origin';opts.headers=opts.headers||{};if(state.me&&state.me.nonce){opts.headers['X-WP-Nonce']=state.me.nonce;}return fetch(API+path,opts).then(function(r){return r.json();});}
		function post(path,body){return call(path,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body||{})});}
		/* Same as post(), for a full path outside this snippet's namespace. */
		function postFull(url,body){var h={'Content-Type':'application/json'};if(state.me&&state.me.nonce){h['X-WP-Nonce']=state.me.nonce;}return fetch(url,{method:'POST',credentials:'same-origin',headers:h,body:JSON.stringify(body||{})}).then(function(r){return r.json().catch(function(){return {};});});}
		function chip(label,kind){return '<span class="td-chip td-chip--'+kind+'">'+esc(label)+'</span>';}
		function toolChip(r){
			if(r.status==='Maker verified'||r.status==='Published'){return chip(r.status,'live');}
			if(r.status==='Accepted'){return chip(r.status,'ready');}
			if(r.status==='Rejected'||r.status==='Withdrawn'){return chip(r.status,'end');}
			return chip(r.status,'wait');
		}
		function reqChip(st){
			var map={pending:['Pending','wait'],in_review:['In review','wait'],approved:['Approved','live'],rejected:['Rejected','end'],info_needed:['Info needed','wait'],cancelled:['Cancelled','end']};
			var m=map[st]||[st,'end'];return chip(m[0],m[1]);
		}
		/* ---------- header: Account as a top-level menu (never inside For makers) ---------- */
		function tagAccountHeadings(){
			var labels=document.querySelectorAll('.tdt-nav-dropdown__label,.tdt-mobile-nav__label');
			for(var i=0;i<labels.length;i++){
				var t=(labels[i].textContent||'').trim().toLowerCase();
				if(t==='your account'){labels[i].setAttribute('data-tdt-signin','');}
			}
		}
		function upgradeHeader(me){
			tagAccountHeadings();
			document.documentElement.classList.toggle('tdt-is-in',!!(me&&me.signed_in));
			if(!me||!me.signed_in){return;}
			if(document.querySelector('[data-tdt-profile-desktop]')){return;}
			var links=Array.from(document.querySelectorAll('nav.tdt-nav a, #tdt-mobile-nav a')).filter(function(a){
				return a.origin===location.origin && ['/account','/manage-listing'].includes(a.pathname.replace(/\/$/,''));
			});
			links.forEach(function(a){a.setAttribute('data-tdt-signin','');a.style.display='none';});
			var desktopNav=document.querySelector('nav.tdt-nav');
			if(!desktopNav&&!links.length){return;}
			var makersTrigger=document.getElementById('tdt-submit-trigger');
			var makersDrop=(makersTrigger&&makersTrigger.closest)?makersTrigger.closest('.tdt-nav-dropdown'):null;
			var wrap=document.createElement('span');
			wrap.setAttribute('data-tdt-profile','');wrap.setAttribute('data-tdt-profile-desktop','');wrap.className='tdt-profile';
			var u=me.unread? ' ('+me.unread+')':'';
			wrap.innerHTML='<button type="button" aria-controls="tdt-profile-links" aria-expanded="false" aria-label="Your account for '+esc(me.name)+'"><span class="tdt-avatar">'+esc(me.initials)+'</span></button>'
				+'<span id="tdt-profile-links" class="tdt-menu" hidden>'
				+'<span class="tdt-menu-h">Account</span>'
				+'<a href="/account/#overview">Overview</a><a href="/account/#listing">Directory listing</a><a href="/account/#ads">Advertising</a><a href="/account/#tools">Tool pages</a>'
				+'<a href="/account/#submissions">Your submissions</a><a href="/account/#jobs">My Jobs</a><a href="/account/#requests">Requests</a><a href="/account/#notifications">Notifications'+esc(u)+'</a>'
				+'<a href="/account/#settings">Account settings</a><hr><a href="#" data-tdt-logout>Log out</a></span>';
			var btn=wrap.querySelector('button'),menu=wrap.querySelector('.tdt-menu');
			function close(){menu.hidden=true;btn.setAttribute('aria-expanded','false');}
			btn.addEventListener('click',function(){menu.hidden=!menu.hidden;btn.setAttribute('aria-expanded',String(!menu.hidden));});
			document.addEventListener('click',function(e){if(!wrap.contains(e.target)){close();}});
			wrap.addEventListener('keydown',function(e){if(e.key==='Escape'&&!menu.hidden){close();btn.focus();}});
			wrap.addEventListener('focusout',function(e){if(!wrap.contains(e.relatedTarget)){close();}});
			menu.addEventListener('click',function(e){if(e.target.closest('a')){close();btn.focus();}});
			var bell=document.createElement('a');
			bell.href='/account/#notifications';
			bell.className='tdt-bell';bell.setAttribute('aria-label','Notifications'+(me.unread?', '+me.unread+' unread':''));
			bell.innerHTML=BELL_SVG+(me.unread?'<span class="tdt-count">'+me.unread+'</span>':'');
			if(desktopNav){
				var accountSlot=desktopNav.querySelector('.tdt-account-slot');
				var accountEnd=accountSlot||desktopNav.querySelector('.tdt-cta[href*="/submit-tool"],.tdt-theme');
				if(accountEnd){
					desktopNav.insertBefore(bell,accountEnd);
					desktopNav.insertBefore(wrap,accountEnd);
					if(accountSlot){accountSlot.remove();}
				}else if(makersDrop&&makersDrop.parentNode===desktopNav){
					desktopNav.insertBefore(bell,makersDrop.nextSibling);
					desktopNav.insertBefore(wrap,bell);
				}else{desktopNav.appendChild(bell);desktopNav.appendChild(wrap);}
			}else if(links.length){
				links[0].parentNode.insertBefore(bell,links[0]);
				links[0].parentNode.insertBefore(wrap,bell.nextSibling);
			}
			var mobileNav=document.getElementById('tdt-mobile-nav');
			if(mobileNav&&!document.querySelector('[data-tdt-profile-mobile]')){
				var mwrap=document.createElement('div');
				mwrap.setAttribute('data-tdt-profile','');mwrap.setAttribute('data-tdt-profile-mobile','');mwrap.className='tdt-mobile-profile';
				mwrap.innerHTML='<a href="/account/#overview" class="tdt-mobile-profile__btn"><span class="tdt-avatar">'+esc(me.initials)+'</span><span>'+esc(me.name)+' — My account</span></a>'
					+'<a href="/account/#notifications" class="tdt-mobile-profile__sub" data-tdt-mobile-notif>Notifications'+esc(u)+'</a>';
				var msearch=mobileNav.querySelector('.tdt-mobile-nav__search');
				if(msearch&&msearch.nextSibling){mobileNav.insertBefore(mwrap,msearch.nextSibling);}
				else if(mobileNav.firstChild){mobileNav.insertBefore(mwrap,mobileNav.firstChild);}
				else{mobileNav.appendChild(mwrap);}
			}
			wrap.querySelector('[data-tdt-logout]').addEventListener('click',function(e){e.preventDefault();
				fetch(V3+'/auth/logout',{method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':me.nonce}}).then(function(r){
					if(!r.ok){throw new Error('Sign out failed');}
					try{document.cookie='tdt_acct=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';}catch(err){}
					location.hash='';location.href='/';
				}).catch(function(){alert('Session expired. Please reload and try again.');});
			});
		}
		/* Bell + menu counts stay live without a reload. */
		function updateHeaderCounts(){
			if(!state.me||!state.me.signed_in){return;}
			var bell=document.querySelector('.tdt-bell');
			if(bell){
				bell.setAttribute('aria-label','Notifications'+(state.unread?', '+state.unread+' unread':''));
				var c=bell.querySelector('.tdt-count');
				if(state.unread>0){if(!c){c=document.createElement('span');c.className='tdt-count';bell.appendChild(c);}c.textContent=state.unread;}
				else if(c){c.remove();}
			}
			var menu=document.querySelector('[data-tdt-profile-desktop] .tdt-menu');
			if(menu){
				var nl=menu.querySelector('a[href$="#notifications"]');
				if(nl){nl.textContent='Notifications'+(state.unread?' ('+state.unread+')':'');}
			}
			var mnl=document.querySelector('[data-tdt-mobile-notif]');
			if(mnl){mnl.textContent='Notifications'+(state.unread?' ('+state.unread+')':'');}
		}
		<?php if ( $dashboard ) : ?>
		/* ---------- dashboard injection ---------- */
		function badgeFor(k){
			if(k==='notifications'){return state.unread;}
			if(k==='requests'){return state.counts?state.counts.req_pending:0;}
			if(k==='jobs'){return state.counts?state.counts.jobs_live:0;}
			return state.counts?state.counts.pending:0;
		}
		function ensureNav(){
			var root=dash();if(!root){return false;}
			var nav=root.querySelector('.td-nav');if(!nav){return false;}
			var t=myTab();
			ORDER.forEach(function(k){
				var b=nav.querySelector('[data-tdtgo="'+k+'"]');
				if(!b){
					b=document.createElement('button');
					b.type='button';b.setAttribute('data-tdtgo',k);
					b.innerHTML=icon(k)+'<span>'+MY[k].label+'</span>';
					var anchor=nav.querySelector('hr')||nav.querySelector('.td-navout');
					nav.insertBefore(b,anchor);
					b.addEventListener('click',function(){
						if(location.hash==='#'+k){
							if(editor&&edDirtyCount()&&!window.confirm('Reload this tab? Unsaved changes in the open editor will be lost.')){return;}
							paint(true);
						}else{location.hash='#'+k;}
					});
				}
				var n=badgeFor(k),c=b.querySelector('.td-count');
				if(n>0){if(!c){c=document.createElement('span');c.className='td-count';b.appendChild(c);}if(c.textContent!==String(n)){c.textContent=n;}}
				else if(c){c.remove();}
				if(t===k){b.setAttribute('aria-current','page');}else{b.removeAttribute('aria-current');}
			});
			if(t){nav.querySelectorAll('[data-go]').forEach(function(b){b.removeAttribute('aria-current');});}
			if(state.gotoTheirs){
				var g=nav.querySelector('[data-go="'+state.gotoTheirs+'"]');
				if(g){state.gotoTheirs='';g.click();}
			}
			return true;
		}
		function stashInputs(main){var s={};main.querySelectorAll('input,textarea,select').forEach(function(el){if(el.id){s[el.id]=el.type==='checkbox'?el.checked:el.value;}});return s;}
		function restoreInputs(main,s){
			/* Their redraws (e.g. the drafting poll) wipe our panel without
			   warning; the live draft cache below survives those, the stash
			   wins when both have a value. */
			var merged={};Object.keys(state.drafts).forEach(function(k){merged[k]=state.drafts[k];});Object.keys(s||{}).forEach(function(k){merged[k]=s[k];});
			Object.keys(merged).forEach(function(id){if(id==='tdt-q'||id==='tdt-fstatus'){return;}try{var el=main.querySelector('#'+CSS.escape(id));if(el){if(el.type==='checkbox'){el.checked=!!merged[id];}else{el.value=merged[id];}}}catch(e){}});
		}
		/* Cache keystrokes as they happen so an async wipe never eats a reply. */
		document.addEventListener('input',function(e){
			var t=e.target;
			if(!t||!t.id||t.id==='tdt-q'||t.id==='tdt-fstatus'){return;}
			if(!t.closest||!t.closest('[data-tdt-panel]')){return;}
			state.drafts[t.id]=t.type==='checkbox'?t.checked:t.value;
		});
		function loading(){return '<p class="td-muted td-loading">Loading…</p>';}
		function errBox(){return '<div class="td-card"><p><strong>Something did not load.</strong></p><p class="td-muted">Please reload the page — and if it keeps happening, write to <a href="mailto:hello@thedesigntools.site">hello@thedesigntools.site</a>.</p></div>';}
		function viewSubmissions(){
			var c=state.counts||{submitted:0,pending:0,published:0,attention:0};
			var h='<div class="td-pagehead"><div><h3>Your submissions</h3><p class="td-muted">Every tool you have submitted and its review status. Pages you manage live under <a href="#tools">Tool pages</a>.</p></div><div class="td-row" style="margin-top:0"><a class="td-btn td-btn--go" href="/submit-tool/">Submit a tool</a></div></div>';
			h+='<div class="td-stats">'
				+'<button class="td-stat" type="button" data-tdtfilter=""'+(state.filter===''?' aria-pressed="true"':'')+'><span>Submitted</span><strong>'+c.submitted+'</strong><small>all tools</small></button>'
				+'<button class="td-stat" type="button" data-tdtfilter="pending"'+(state.filter==='pending'?' aria-pressed="true"':'')+'><span>Pending review</span><strong>'+c.pending+'</strong><small>waiting on us</small></button>'
				+'<button class="td-stat" type="button" data-tdtfilter="published"'+(state.filter==='published'?' aria-pressed="true"':'')+'><span>Published</span><strong>'+c.published+'</strong><small>live in the directory</small></button>'
				+'<button class="td-stat" type="button" data-tdtfilter="attention"'+(state.filter==='attention'?' aria-pressed="true"':'')+'><span>Needs attention</span><strong>'+c.attention+'</strong><small>rejected or changes asked</small></button></div>';
			h+='<section class="td-card td-card--flush"><div class="td-cardtitle">All submissions</div><div class="tdt-filterbar"><input id="tdt-q" type="search" placeholder="Search your tools…" aria-label="Search your tools" value="'+esc(state.q)+'"><select id="tdt-fstatus" aria-label="Filter by status"><option value="">All statuses</option><option value="pending"'+(state.filter==='pending'?' selected':'')+'>Pending review</option><option value="published"'+(state.filter==='published'?' selected':'')+'>Published</option><option value="attention"'+(state.filter==='attention'?' selected':'')+'>Needs attention</option></select></div><div id="tdt-tools">'+toolsList()+'</div></section>';
			return h;
		}
		function toolsList(){
			if(!state.tools){refreshTools();return loading();}
			if(!state.tools.length&&(state.q||state.filter)){return '<div class="td-card td-empty"><h4>No matching submissions</h4><p class="td-muted">Try another search or choose a different status.</p></div>';}
			if(!state.tools.length){return '<div class="td-card td-empty" style="border:0"><h4>No submissions yet</h4><p class="td-muted">Tell us about a design tool that belongs in the directory — it takes about two minutes.</p><div class="td-row" style="justify-content:center"><a class="td-btn td-btn--go" href="/submit-tool/">Submit your first tool</a></div></div>';}
			return '<ul class="td-list">'+state.tools.map(function(r){
				var meta=[r.host,r.category,r.date].filter(Boolean).join(' · ');
				var acts='';
				if(r.link){acts+='<a class="td-btn td-btn--sm" href="'+esc(r.link)+'" target="_blank" rel="noopener">View</a>';}
				if(r.managed){acts+='<button class="td-btn td-btn--sm td-btn--go" type="button" data-tdtopen="'+r.tool_id+'">Edit page</button>';}
				else if(r.tool_id>0){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtclaimtool="'+r.tool_id+'">Claim this page</button>';}
				if(r.source==='submission'&&r.state==='pending'){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtwd="'+r.id+'">Withdraw</button>';}
				return '<li><div><b>'+esc(r.name)+' '+toolChip(r)+'</b>'+(meta?'<span>'+esc(meta)+'</span>':'')+(r.managed?'<span>Managed page — facts and replies under <a href="#tools">Tool pages</a></span>':'')+'</div><div class="tdt-acts">'+acts+'</div></li>';
			}).join('')+'</ul>';
		}
		/* My Jobs — the $29 paid postings (snippet "Job board phase 3"). Same
		   td-* vocabulary as every other panel here, deliberately. */
		function viewJobs(){
			var c=state.counts||{jobs_live:0,jobs_unpaid:0,jobs_ended:0};
			var h='<div class="td-pagehead"><div><h3>My Jobs</h3><p class="td-muted">Every design role you have posted here, and how long it has left on the board. Posting costs '+esc(state.jobsPrice||'$29')+' — nothing is charged until you complete checkout.</p></div><div class="td-row" style="margin-top:0"><a class="td-btn td-btn--go" href="/post-a-job/">Post a job</a></div></div>';
			h+='<div class="td-stats">'
				+'<div class="td-stat"><span>Live</span><strong>'+c.jobs_live+'</strong><small>on the job board</small></div>'
				+'<div class="td-stat"><span>Awaiting payment</span><strong>'+c.jobs_unpaid+'</strong><small>not published yet</small></div>'
				+'<div class="td-stat"><span>Ended</span><strong>'+c.jobs_ended+'</strong><small>run their course</small></div></div>';
			h+='<section class="td-card td-card--flush"><div class="td-cardtitle">Your postings</div><div id="tdt-jobs">'+jobsList()+'</div></section>';
			return h;
		}
		function jobsList(){
			if(!state.jobs){refreshJobs();return loading();}
			if(!state.jobs.length){return '<div class="td-card td-empty" style="border:0"><h4>No jobs posted yet</h4><p class="td-muted">A paid posting goes live the moment checkout completes — no waiting for a review queue.</p><div class="td-row" style="justify-content:center"><a class="td-btn td-btn--go" href="/post-a-job/">Post your first job</a></div></div>';}
			return '<ul class="td-list">'+state.jobs.map(function(j){
				var meta=[j.company,j.location,j.type].filter(Boolean).join(' · ');
				if(j.remote&&j.location){meta+=' · Remote';}
				var acts='';
				if(j.link){acts+='<a class="td-btn td-btn--sm" href="'+esc(j.link)+'" target="_blank" rel="noopener">View listing</a>';}
				if(!j.paid){
					acts+='<button class="td-btn td-btn--sm td-btn--go" type="button" data-tdtjpay="'+j.id+'">Finish payment</button>';
					acts+='<button class="td-btn td-btn--sm" type="button" data-tdtjdrop="'+j.id+'">Discard</button>';
				}else if(j.feature_url&&!j.featured){
					acts+='<a class="td-btn td-btn--sm td-btn--go" href="'+esc(j.feature_url)+'">Feature it</a>';
				}
				var note='';
				if(j.paid&&j.until_date&&j.expires>0){
					var d=Math.ceil(j.expires/86400);
					note='<span>'+(d<=1?'Ends tomorrow':'Ends in '+d+' days')+' · '+esc(j.until_date)+'</span>';
				}else if(j.paid&&j.until_date){
					note='<span>Ended '+esc(j.until_date)+'</span>';
				}else if(!j.paid){
					note='<span>Saved — publish it by completing checkout.</span>';
				}
				if(j.featured){note+='<span>Featured at the top of the board.</span>';}
				return '<li><div><b>'+esc(j.title)+' '+chip(j.status,j.chip)+'</b>'+(meta?'<span>'+esc(meta)+'</span>':'')+note+'</div><div class="tdt-acts">'+acts+'</div></li>';
			}).join('')+'</ul>';
		}
		function viewRequests(){
			var flash=state.flash||'';state.flash='';
			var h='<div class="td-pagehead"><div><h3>Requests</h3><p class="td-muted">Change a page you manage, or claim a page that is yours. Every edit is reviewed before it goes live — we email you on each status change.</p></div><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm td-btn--go" type="button" data-tdtnew="edit">Edit a tool page</button><button class="td-btn td-btn--sm" type="button" data-tdtnew="claim">Claim a tool</button></div></div>';
			if(flash){h+='<div class="td-note tdt-flash" role="status">'+esc(flash)+'</div>';}
			h+='<div id="tdt-newreq"></div><div id="tdt-reqs">'+reqsList()+'</div>';
			return h;
		}
		function reqsList(){
			if(!state.reqs){refreshReqs();return loading();}
			if(!state.reqs.length){return '<div class="td-card td-empty"><h4>No requests yet</h4><p class="td-muted">Change a page you manage, or claim a page you own. Both land here with their status and history.</p></div>';}
			return state.reqs.map(function(r){
				var tl=(r.history||[]).map(function(x){return '<li>'+esc(x.at)+' — '+esc(tdtStatusLabel(x.to))+(x.note?' — '+esc(x.note):'')+'</li>';}).join('');
				var acts='';
				if(r.can_edit){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtopen="'+r.tool_id+'">Edit page again</button>';}
				if(r.tool_link){acts+='<a class="td-btn td-btn--sm" href="'+esc(r.tool_link)+'" target="_blank" rel="noopener">See the page</a>';}
				if(r.status==='pending'||r.status==='info_needed'){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtcancel="'+r.id+'">Cancel request</button>';}
				var flags=(r.flags&&r.flags.length)?'<div class="tdt-flags">'+r.flags.map(function(f){return '<span class="tdt-flag">'+esc(f)+'</span>';}).join('')+'</div>':'';
				var diff='';
				if(r.changes&&r.changes.length){
					diff='<details class="tdt-reqdiff"><summary>'+r.changes.length+' page change'+(r.changes.length===1?'':'s')+'</summary><ul>'+r.changes.map(function(c){
						return '<li><b>'+esc(c.label)+'</b><span class="tdt-reqdiff__old">'+esc(c.current)+'</span><span class="tdt-reqdiff__arrow" aria-hidden="true">→</span><span class="tdt-reqdiff__new">'+esc(c.proposed)+'</span></li>';
					}).join('')+'</ul></details>';
				}
				var note=r.note?'<div class="td-note td-note--info">'+esc(r.note)+'</div>':'';
				return '<section class="td-card"><div class="td-head"><h4>'+esc(r.title)+'</h4>'+reqChip(r.status)+'</div>'
					+'<p class="td-small td-muted">'+esc(r.type)+' · '+esc(r.date)+'</p>'
					+(r.feedback?'<div class="td-note td-note--info">'+esc(r.feedback)+'</div>':'')
					+flags+note+diff
					+(tl?'<details><summary class="td-small">Status timeline</summary><ul class="tdt-timeline">'+tl+'</ul></details>':'')
					+(r.status==='info_needed'?'<form class="tdt-form" data-tdtresp="'+r.id+'"><label>Your reply <input name="message" required placeholder="The info we asked for…" aria-label="Reply with the requested info"></label><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm td-btn--go" type="submit">Send reply</button></div></form>':'')
					+(acts?'<div class="td-row">'+acts+'</div>':'')+'</section>';
			}).join('');
		}
		function tdtStatusLabel(s){
			var map={pending:'Pending',in_review:'In review',approved:'Approved',rejected:'Rejected',info_needed:'Info needed',cancelled:'Cancelled'};
			return map[s]||s;
		}
		function viewNotifications(){
			var h='<div class="td-pagehead"><div><h3>Notifications</h3><p class="td-muted">Approvals, rejections and info requests, newest first.</p></div><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm" type="button" data-tdtmarkall>Mark all as read</button></div></div>';
			h+='<div id="tdt-notes">'+notesList()+'</div>';
			h+='<section class="td-card"><div class="td-head"><h4>Email preferences</h4></div><form class="tdt-form" id="tdt-prefs" style="border-top:0;padding-top:0;margin-top:0"><label style="font-weight:400"><input id="tdt-emailnotif" type="checkbox"'+(state.me&&state.me.email_notif?' checked':'')+' style="width:auto;margin-right:8px">Email me when a request changes status</label><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm" type="submit">Save</button> <span class="td-msg" id="tdt-prefsmsg" role="status"></span></div></form></section>';
			return h;
		}
		function notesList(){
			if(!state.notes){refreshNotes();return loading();}
			if(!state.notes.length){return '<div class="td-card td-empty"><h4>All caught up</h4><p class="td-muted">Approvals, rejections and info requests will appear here.</p></div>';}
			return '<section class="td-card td-card--flush"><div class="td-cardtitle">Latest</div><ul class="td-list">'+state.notes.map(function(n){
				return '<li'+(n.read?' style="opacity:.65"':'')+'><div><b>'+esc(n.title)+'</b><span>'+esc(n.body)+'</span><span>'+esc(n.at)+'</span></div><div class="tdt-acts">'
					+(n.link?'<a class="td-btn td-btn--sm" href="'+esc(n.link)+'">Open</a>':'')
					+(n.read?'':'<button class="td-btn td-btn--sm" type="button" data-tdtread="'+esc(n.id)+'">Mark as read</button>')+'</div></li>';
			}).join('')+'</ul></section>';
		}
		var toolsRequest=0;
		function refreshTools(){
			var request=++toolsRequest;
			var url='/tools?q='+encodeURIComponent(state.q)+'&status='+encodeURIComponent(state.filter);
			call(url).then(function(d){
				if(request!==toolsRequest){return;}
				if(d&&d.items){state.drafts={};state.tools=d.items;var el=document.getElementById('tdt-tools');if(el){el.innerHTML=toolsList();bindPanel(el,'submissions');}}
				else{var el2=document.getElementById('tdt-tools');if(el2){el2.innerHTML=errBox();}}
			}).catch(function(){if(request!==toolsRequest){return;}var el3=document.getElementById('tdt-tools');if(el3){el3.innerHTML=errBox();}});
		}
		function refreshJobs(){
			call('/jobs').then(function(d){
				if(d&&d.items){state.jobs=d.items;if(typeof d.price==='string'){state.jobsPrice=d.price;}var el=document.getElementById('tdt-jobs');if(el){el.innerHTML=jobsList();bindPanel(el,'jobs');}refreshCounts();}
				else{var el2=document.getElementById('tdt-jobs');if(el2){el2.innerHTML=errBox();}}
			}).catch(function(){var el3=document.getElementById('tdt-jobs');if(el3){el3.innerHTML=errBox();}});
		}
		function refreshReqs(){
			call('/requests').then(function(d){
				if(d&&d.items){state.drafts={};state.reqs=d.items;var el=document.getElementById('tdt-reqs');if(el){el.innerHTML=reqsList();bindPanel(el,'requests');}refreshCounts();}
				else{var el2=document.getElementById('tdt-reqs');if(el2){el2.innerHTML=errBox();}}
			}).catch(function(){var el3=document.getElementById('tdt-reqs');if(el3){el3.innerHTML=errBox();}});
		}
		function refreshNotes(){
			call('/notifications').then(function(d){
				if(d&&d.items){state.notes=d.items;var el=document.getElementById('tdt-notes');if(el){el.innerHTML=notesList();bindPanel(el,'notifications');}refreshCounts();}
				else{var el2=document.getElementById('tdt-notes');if(el2){el2.innerHTML=errBox();}}
			}).catch(function(){var el3=document.getElementById('tdt-notes');if(el3){el3.innerHTML=errBox();}});
		}
		function refreshCounts(){
			call('/me').then(function(me){
				if(me&&me.signed_in){state.me=me;state.counts=me.counts;state.unread=me.unread;upgradeHeader(me);updateHeaderCounts();ensureNav();}
			}).catch(function(){});
		}
		function bindPanel(scope,tab){
			scope.querySelectorAll('[data-tdtjpay]').forEach(function(b){b.addEventListener('click',function(){
				var id=b.getAttribute('data-tdtjpay');
				b.disabled=true;b.textContent='Opening checkout…';
				/* Checkout lives in the paid-posting snippet, which owns its own
				   namespace. Absent that snippet this degrades to a plain link
				   rather than throwing. */
				postFull('/wp-json/tdt-jobpost/v1/checkout',{job_id:+id}).then(function(d){
					if(d&&d.ok&&d.url){location.href=d.url;return;}
					b.disabled=false;b.textContent='Finish payment';
					if(d&&d.message){window.alert(d.message);}
				}).catch(function(){b.disabled=false;b.textContent='Finish payment';window.alert('Could not start checkout. Please try again.');});
			});});
			scope.querySelectorAll('[data-tdtjdrop]').forEach(function(b){b.addEventListener('click',function(){
				if(!confirm('Discard this job posting? Nothing was charged.')){return;}
				post('/jobs/drop',{id:b.getAttribute('data-tdtjdrop')}).then(function(){state.jobs=null;refreshCounts();paint(true);});
			});});
			var filters=scope.querySelectorAll('[data-tdtfilter]');
			var q=scope.querySelector('#tdt-q');
			var fs=scope.querySelector('#tdt-fstatus');
			var timer;
			function setStatus(status){
				clearTimeout(timer);
				state.filter=status;
				state.q=q.value;
				fs.value=status;
				filters.forEach(function(button){
					button.setAttribute('aria-pressed',String(button.getAttribute('data-tdtfilter')===status));
				});
				refreshTools();
			}
			filters.forEach(function(button){button.addEventListener('click',function(){setStatus(button.getAttribute('data-tdtfilter'));});});
			if(q){q.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(function(){state.q=q.value;refreshTools();},250);});}
			if(fs){fs.addEventListener('change',function(){setStatus(fs.value);});}
			scope.querySelectorAll('[data-tdtwd]').forEach(function(b){b.addEventListener('click',function(){
				if(!confirm('Withdraw this submission?')){return;}
				post('/withdraw',{id:b.getAttribute('data-tdtwd')}).then(function(){state.tools=null;refreshCounts();paint(true);});
			});});
			scope.querySelectorAll('[data-tdtedit]').forEach(function(b){b.addEventListener('click',function(){
				var id=b.getAttribute('data-tdtedit');
				if(myTab()==='requests'){openEditorFor(id);}
				else{state.pendingEdit=id;location.hash='#requests';}
			});});
			scope.querySelectorAll('[data-tdtclaimtool]').forEach(function(b){b.addEventListener('click',function(){
				var id=b.getAttribute('data-tdtclaimtool');
				if(myTab()==='requests'){openNewForm('claim',id);}
				else{state.pendingClaim=id;location.hash='#requests';}
			});});
			scope.querySelectorAll('[data-tdtopen]').forEach(function(b){b.addEventListener('click',function(){
				var id=b.getAttribute('data-tdtopen');
				if(document.getElementById('tdt-newreq')){openEditorFor(id);}
				else{state.pendingEdit=id;location.hash='#requests';}
			});});
			scope.querySelectorAll('[data-tdtnew]').forEach(function(b){b.addEventListener('click',function(){
				var kind=b.getAttribute('data-tdtnew');
				if(kind==='edit'){openToolPicker();}else{openNewForm(kind,'');}
			});});
			scope.querySelectorAll('[data-tdtcancel]').forEach(function(b){b.addEventListener('click',function(){
				post('/requests/cancel',{id:b.getAttribute('data-tdtcancel')}).then(function(){state.reqs=null;refreshCounts();paint(true);});
			});});
			scope.querySelectorAll('[data-tdtresp]').forEach(function(f){f.addEventListener('submit',function(e){
				e.preventDefault();e.stopPropagation();
				var msg=f.message.value;
				post('/requests/respond',{id:f.getAttribute('data-tdtresp'),message:msg}).then(function(){state.reqs=null;refreshCounts();paint(true);});
			});});
			scope.querySelectorAll('[data-tdtread]').forEach(function(b){b.addEventListener('click',function(){
				post('/notifications/read',{id:b.getAttribute('data-tdtread')}).then(function(){state.notes=null;refreshCounts();paint(true);});
			});});
			var ma=scope.querySelector('[data-tdtmarkall]');
			if(ma){ma.addEventListener('click',function(){post('/notifications/read',{id:'all'}).then(function(){state.notes=null;refreshCounts();paint(true);});});}
			var pf=scope.querySelector('#tdt-prefs');
			if(pf){pf.addEventListener('submit',function(e){
				e.preventDefault();e.stopPropagation();
				post('/settings',{email_notif:scope.querySelector('#tdt-emailnotif').checked?1:0}).then(function(){
					var m=scope.querySelector('#tdt-prefsmsg');if(m){m.className='td-msg td-msg--ok';m.textContent='Saved.';}
				});
			});}
			var nf=scope.querySelector('#tdt-newreqform');
			if(nf){nf.addEventListener('submit',function(e){
				e.preventDefault();e.stopPropagation();
				var m=scope.querySelector('#tdt-newreqmsg');if(m){m.textContent='Sending…';}
				post('/requests/create',{type:nf.getAttribute('data-tdttype'),tool_id:scope.querySelector('#tdt-ntool').value,note:scope.querySelector('#tdt-nnote').value}).then(function(d){
					if(m){m.textContent=(d&&d.ok)?'Received — track it below.':'Could not send. Please try again.';}
					if(d&&d.ok){state.reqs=null;refreshCounts();setTimeout(function(){paint(true);},600);}
				});
			});}
		}
		function openNewForm(kind,tool){
			if(kind==='edit'){openToolPicker();return;}
			var slot=document.getElementById('tdt-newreq');if(!slot){return;}
			slot.innerHTML='<section class="td-card"><div class="td-head"><h4>Claim a tool page</h4></div>'
				+'<p class="td-small td-muted">Fastest when you write from an address at the tool\u2019s own domain, or the address that submitted it. Anything else goes to a quick manual check.</p>'
				+'<form class="tdt-form" id="tdt-newreqform" data-tdttype="claim"><label>Tool ID <small>(the number in the tool page\u2019s address)</small><input id="tdt-ntool" type="number" min="1" required value="'+esc(tool||'')+'"></label><label>Proof of ownership<textarea id="tdt-nnote" rows="3" required placeholder="Your role, the email on the domain, or the address that submitted the page…"></textarea></label><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--go" type="submit">Send claim</button></div><p class="td-msg" id="tdt-newreqmsg" role="status"></p></form></section>';
			bindPanel(slot,'requests');
			slot.scrollIntoView({behavior:'smooth',block:'nearest'});
		}

		/* ---------- full-page editor for the pages this account manages ---------- */
		var editor=null;
		function edId(key){return 'tdt-ed-'+((editor&&editor.tool)?editor.tool.id:'0')+'-'+String(key).replace(/_/g,'-');}
		function edRoot(){return document.getElementById('tdt-editor');}
		function edField(key){
			if(!editor){return null;}
			for(var i=0;i<editor.groups.length;i++){
				var fs=editor.groups[i].fields;
				for(var j=0;j<fs.length;j++){if(fs[j].key===key){return fs[j];}}
			}
			return null;
		}
		function edControls(key){
			var root=edRoot();
			return root?Array.prototype.slice.call(root.querySelectorAll('[data-edkey="'+key+'"]')):[];
		}
		function edOptions(f){
			var out=[],o=f.options||{};
			Object.keys(o).forEach(function(k){out.push([k,o[k]]);});
			out.sort(function(a,b){return String(a[1]).localeCompare(String(b[1]));});
			return out;
		}
		function edRead(key){
			var f=edField(key),c=edControls(key);
			if(!f||!c.length){return editor?editor.values[key]:'';}
			if(f.type==='multi'){return c.filter(function(x){return x.checked;}).map(function(x){return x.value;});}
			if(f.type==='terms'){
				var sel=c[0].selectedOptions||c[0].options,out=[];
				for(var i=0;i<sel.length;i++){if(sel[i].selected){out.push(sel[i].value);}}
				return out;
			}
			return c[0].value;
		}
		function edNorm(key,v){
			var f=edField(key),type=f?f.type:'text';
			if(type==='boolean'){return (v==='1'||v===1||v===true)?'1':'0';}
			if(type==='multi'||type==='terms'){var a=(Array.isArray(v)?v:[]).map(String);a.sort();return a.join('|');}
			if(type==='number'){var s=String(v==null?'':v).trim();return s===''?'':String(parseFloat(s));}
			return String(v==null?'':v).trim();
		}
		function edChanged(key){return !!editor&&edNorm(key,edRead(key))!==edNorm(key,editor.current[key]);}
		function edDirtyCount(){
			var n=0;if(!editor){return 0;}
			editor.groups.forEach(function(g){g.fields.forEach(function(f){if(edChanged(f.key)){n++;}});});
			return n;
		}
		function edNote(){var el=document.querySelector('[data-tdt-ed-note]');return el?el.value:'';}
		function edCollect(){
			var out={};if(!editor){return out;}
			editor.groups.forEach(function(g){g.fields.forEach(function(f){out[f.key]=edRead(f.key);});});
			return out;
		}
		function edTrim(s,n){s=String(s==null?'':s);return s.length>n?s.slice(0,n-1)+'\u2026':s;}
		function edDisplay(f,v){
			if(f.type==='boolean'){return String(v)==='1'?'Yes':'No';}
			if(f.type==='multi'||f.type==='terms'){
				var a=Array.isArray(v)?v:[],opts=edOptions(f);
				if(!a.length){return 'None';}
				return a.map(function(x){for(var i=0;i<opts.length;i++){if(opts[i][0]===String(x)){return opts[i][1];}}return x;}).join(', ');
			}
			var s=String(v==null?'':v);
			return s===''?'Empty':s;
		}
		function edControl(f){
			var v=editor.values[f.key],id=edId(f.key),attrs=' id="'+esc(id)+'" data-edkey="'+esc(f.key)+'"';
			if(f.type==='textarea'){
				return '<textarea'+attrs+' rows="'+(f.key==='post_content'?7:(f.key==='tool_why'?4:3))+'"'+(f.max?' maxlength="'+f.max+'"':'')+'>'+esc(v)+'</textarea>';
			}
			if(f.type==='select'){
				var opts=edOptions(f),h='<select'+attrs+'>';
				opts.forEach(function(o){h+='<option value="'+esc(o[0])+'"'+(String(v)===String(o[0])?' selected':'')+'>'+esc(o[1])+'</option>';});
				return h+'</select>';
			}
			if(f.type==='boolean'){
				return '<select'+attrs+'><option value="1"'+(String(v)==='1'?' selected':'')+'>Yes</option><option value="0"'+(String(v)==='0'?' selected':'')+'>No</option></select>';
			}
			if(f.type==='multi'){
				var mo=edOptions(f),mv=Array.isArray(v)?v.map(String):[];
				return '<div class="tdt-ed__checks" role="group" aria-label="'+esc(f.label)+'">'+mo.map(function(o){
					return '<label class="tdt-ed__check"><input type="checkbox" data-edkey="'+esc(f.key)+'" value="'+esc(o[0])+'"'+(mv.indexOf(String(o[0]))>=0?' checked':'')+'> <span>'+esc(o[1])+'</span></label>';
				}).join('')+'</div>';
			}
			if(f.type==='terms'){
				var to=edOptions(f),tv=Array.isArray(v)?v.map(String):[],size=Math.min(8,Math.max(4,to.length));
				return '<select'+attrs+' multiple size="'+size+'">'+to.map(function(o){
					return '<option value="'+esc(o[0])+'"'+(tv.indexOf(String(o[0]))>=0?' selected':'')+'>'+esc(o[1])+'</option>';
				}).join('')+'</select>';
			}
			var type=f.type==='number'?'number':(f.type==='url'?'url':'text');
			return '<input type="'+type+'"'+attrs+' value="'+esc(v)+'"'+(type==='text'&&f.max?' maxlength="'+f.max+'"':'')+(type==='number'?' step="any" min="0"':'')+(type==='url'?' placeholder="https://"':'')+'>';
		}
		function edFieldHtml(f){
			var changed=edNorm(f.key,editor.values[f.key])!==edNorm(f.key,editor.current[f.key]);
			var wide=f.type==='textarea';
			var label=(f.type==='multi'||f.type==='terms')
				?'<span class="tdt-ed__label">'+esc(f.label)+(f.required?' <em aria-hidden="true">*</em>':'')+'</span>'
				:'<label for="'+esc(edId(f.key))+'">'+esc(f.label)+(f.required?' <em aria-hidden="true">*</em>':'')+'</label>';
			return '<div class="tdt-ed__field'+(wide?' tdt-ed__field--wide':'')+(changed?' is-changed':'')+'" data-edfield="'+esc(f.key)+'">'
				+label+edControl(f)
				+'<span class="tdt-ed__live">Live: <b>'+esc(edTrim(edDisplay(f,editor.current[f.key]),180))+'</b></span>'
				+(f.hint?'<span class="tdt-ed__hint">'+esc(f.hint)+'</span>':'')
				+'</div>';
		}
		function editorSync(){
			if(!editor){return 0;}
			var total=0;
			editor.groups.forEach(function(g,gi){
				var n=0;
				g.fields.forEach(function(f){
					var on=edChanged(f.key);
					if(on){n++;total++;}
					var holder=document.querySelector('[data-edfield="'+f.key+'"]');
					if(holder){
						holder.classList.toggle('is-changed',on);
						if(on){holder.classList.remove('has-error');var err=holder.querySelector('.tdt-ed__err');if(err){err.remove();}}
					}
				});
				var det=document.querySelector('[data-edgroup="'+gi+'"]');
				if(det){var gc=det.querySelector('[data-edgcount]');if(gc){gc.textContent=n?n+' changed':'';}}
			});
			var count=document.getElementById('tdt-ed-count');
			if(count){count.textContent=total?total+' unsaved change'+(total===1?'':'s'):'No changes yet';}
			var pv=document.getElementById('tdt-ed-preview');
			if(pv&&!pv.hasAttribute('hidden')){pv.innerHTML=previewHtml();}
			return total;
		}
		function editorInput(e){
			if(!editor){return;}
			var el=e.target;
			if(!el||!el.getAttribute||!el.closest||!el.closest('[data-edkey]')){return;}
			var key=el.getAttribute('data-edkey');
			if(!key||!edField(key)){return;}
			editor.values[key]=edRead(key);
			editorSync();
		}
		function edError(d,fallback){
			var msg=document.getElementById('tdt-ed-msg');
			if(msg){msg.className='td-msg td-msg--err';msg.textContent=(d&&d.message)?d.message:fallback;}
			var errs=(d&&d.data&&d.data.fields)||{};
			Object.keys(errs).forEach(function(k){
				var holder=document.querySelector('[data-edfield="'+k+'"]');
				if(!holder){return;}
				holder.classList.add('has-error');
				var e=holder.querySelector('.tdt-ed__err');
				if(!e){e=document.createElement('span');e.className='tdt-ed__err';holder.appendChild(e);}
				e.textContent=errs[k];
			});
			var first=document.querySelector('.tdt-ed__field.has-error');
			if(first&&first.scrollIntoView){first.scrollIntoView({behavior:'smooth',block:'center'});}
		}
		function editorDiscardDraft(){
			if(!editor||!editor.draft){return;}
			if(!window.confirm('Discard the saved draft? The live page is unchanged either way.')){return;}
			var toolId=editor.tool.id,msg=document.getElementById('tdt-ed-msg');
			post('/tools/'+toolId+'/draft',{fields:{},note:''}).then(function(d){
				if(!(d&&d.ok)){edError(d,'Could not discard the draft. Please try again.');return;}
				var slot=document.getElementById('tdt-newreq');
				editor.draft=null;editor.note='';editor.values={};
				editor.groups.forEach(function(g){g.fields.forEach(function(f){editor.values[f.key]=editor.current[f.key];});});
				if(slot){renderEditor(slot);}
				var m=document.getElementById('tdt-ed-msg');
				if(m){m.className='td-msg td-msg--ok';m.textContent='Draft discarded. Your page is unchanged.';}
				state.editorTools=null;
			}).catch(function(){edError(null,'Could not discard the draft. Please try again.');});
		}
		function editorSaveDraft(){
			if(!editor){return;}
			var btn=document.querySelector('[data-tdt-ed-save]'),msg=document.getElementById('tdt-ed-msg');
			var toolId=editor.tool.id;
			if(btn){btn.disabled=true;}
			if(msg){msg.className='td-msg';msg.textContent='Saving draft…';}
			post('/tools/'+toolId+'/draft',{fields:edCollect(),note:edNote()}).then(function(d){
				if(btn){btn.disabled=false;}
				if(d&&d.ok){
					if(msg){msg.className='td-msg td-msg--ok';msg.textContent=d.saved?('Draft saved — '+d.count+' change'+(d.count===1?'':'s')+' kept for you.'):'Draft cleared.';}
					var dm=document.getElementById('tdt-ed-draftmsg');
					if(dm){dm.textContent=d.saved?'Draft saved just now':'No draft saved';}
					state.editorTools=null;
				}else{edError(d,'Could not save the draft. Please try again.');}
			}).catch(function(){if(btn){btn.disabled=false;}edError(null,'Could not save the draft. Please try again.');});
		}
		function editorSubmit(){
			if(!editor){return;}
			var n=edDirtyCount(),msg=document.getElementById('tdt-ed-msg');
			if(!n){if(msg){msg.className='td-msg';msg.textContent='Nothing has changed yet — edit at least one field.';}return;}
			var toolId=editor.tool.id,toolName=editor.tool.name;
			if(!window.confirm('Send '+n+' change'+(n===1?'':'s')+' on \u201c'+toolName+'\u201d for review?\n\nThe live page stays as it is until a person approves it.')){return;}
			var btn=document.querySelector('[data-tdt-ed-submit]');
			if(btn){btn.disabled=true;}
			if(msg){msg.className='td-msg';msg.textContent='Sending for review…';}
			post('/tools/'+toolId+'/submit',{fields:edCollect(),note:edNote()}).then(function(d){
				if(btn){btn.disabled=false;}
				if(d&&d.ok){
					state.flash='Request #'+d.id+' '+(d.updated?'updated':'sent')+' for review. We will email you when it is decided.';
					editor=null;state.editorTools=null;state.painted='';state.reqs=null;
					paint(true);refreshCounts();
				}else{edError(d,'Could not send the request. Please try again.');}
			}).catch(function(){if(btn){btn.disabled=false;}edError(null,'Could not send the request. Please try again.');});
		}
		function pvNames(f,value){
			var a=Array.isArray(value)?value:[],opts=edOptions(f);
			return a.map(function(x){for(var i=0;i<opts.length;i++){if(String(opts[i][0])===String(x)){return opts[i][1];}}return x;});
		}
		function pvPara(text){return esc(String(text==null?'':text)).replace(/\n/g,'<br>');}
		function pvList(text){
			return String(text==null?'':text).split(/\n+/).map(function(s){return s.trim();}).filter(Boolean).map(function(s){return '<li>'+esc(s)+'</li>';}).join('');
		}
		function previewHtml(){
			var v=edCollect(),f={};
			editor.groups.forEach(function(g){g.fields.forEach(function(x){f[x.key]=x;});});
			var title=v.post_title||editor.tool.name,summary=v.tool_summary||v.post_excerpt||'';
			var model=v.tool_pricing_model||'',price=v.tool_price||'';
			var badge={free:'Free',freemium:'Freemium',subscription:'Paid','one-time':'One-time',quote:'Quote'}[model]||price;
			var modelLabel={free:'Free',freemium:'Freemium',subscription:'Paid subscription','one-time':'One-time purchase',quote:'Quote / custom'}[model]||'';
			var cats=f.tool_category?pvNames(f.tool_category,v.tool_category):[];
			var personas=f.tool_persona?pvNames(f.tool_persona,v.tool_persona):[];
			var platforms=f.tool_platforms?pvNames(f.tool_platforms,v.tool_platforms):[];
			var logo=editor.tool.thumb?'<img src="'+esc(editor.tool.thumb)+'" alt="" width="64" height="64">':esc(String(title).charAt(0).toUpperCase());
			var facts='';
			if(price){facts+='<div><span>Price</span><b>'+esc(price)+'</b></div>';}
			if(modelLabel){facts+='<div><span>Model</span><b>'+esc(modelLabel)+'</b></div>';}
			if(platforms.length){facts+='<div><span>Runs on</span><b>'+esc(platforms.join(', '))+'</b></div>';}
			if(personas.length){facts+='<div><span>Best for</span><b>'+esc(personas.join(', '))+'</b></div>';}
			if(v.tool_open_source==='1'){facts+='<div><span>Licence</span><b>'+esc(v.tool_license||'Open source')+'</b></div>';}
			var h='<div class="tdt-pv">';
			h+='<div class="tdt-pv__hero"><span class="tdt-pv__logo">'+logo+'</span><div class="tdt-pv__head"><h1>'+esc(title)+'</h1><div class="tdt-pv__meta">'+(badge?'<span class="tdt-pv__tag">'+esc(badge)+'</span>':'')+cats.map(function(c){return '<span class="tdt-pv__tag tdt-pv__tag--soft">'+esc(c)+'</span>';}).join('')+'</div></div><span class="tdt-pv__visit">Visit \u2192</span></div>';
			if(summary){h+='<p class="tdt-pv__lede">'+esc(summary)+'</p>';}
			if(facts){h+='<div class="tdt-pv__facts">'+facts+'</div>';}
			if(v.tool_why){h+='<section class="tdt-pv__sec"><h2>Why we recommend it</h2><p>'+pvPara(v.tool_why)+'</p></section>';}
			if(v.tool_strengths||v.tool_drawbacks){
				h+='<div class="tdt-pv__cols">';
				if(v.tool_strengths){h+='<section class="tdt-pv__sec tdt-pv__sec--pro"><h3>Strengths</h3><ul>'+pvList(v.tool_strengths)+'</ul></section>';}
				if(v.tool_drawbacks){h+='<section class="tdt-pv__sec tdt-pv__sec--con"><h3>Keep in mind</h3><ul>'+pvList(v.tool_drawbacks)+'</ul></section>';}
				h+='</div>';
			}
			if(v.post_content){h+='<section class="tdt-pv__sec"><h2>More about this tool</h2><p>'+pvPara(v.post_content)+'</p></section>';}
			if(v.tool_discount_code||v.tool_starting_price||v.tool_has_free_plan==='1'){
				h+='<section class="tdt-pv__sec"><h3>Pricing</h3><ul class="tdt-pv__plain">';
				if(v.tool_starting_price){h+='<li>Starting at <b>$'+esc(v.tool_starting_price)+'</b> / month</li>';}
				h+='<li>Free plan: <b>'+(v.tool_has_free_plan==='1'?'Yes':'No')+'</b></li>';
				if(v.tool_discount_code){h+='<li>Discount code: <b>'+esc(v.tool_discount_code)+'</b></li>';}
				h+='</ul></section>';
			}
			h+='<p class="tdt-pv__note">Preview only — the live page stays exactly as it is until we approve the request.</p></div>';
			return h;
		}
		function editorTogglePreview(){
			var box=document.getElementById('tdt-ed-preview'),btn=document.querySelector('[data-tdt-ed-preview]');
			if(!box){return;}
			if(box.hasAttribute('hidden')){box.innerHTML=previewHtml();box.removeAttribute('hidden');if(btn){btn.textContent='Hide preview';}}
			else{box.setAttribute('hidden','');if(btn){btn.textContent='Preview changes';}}
		}
		function bindEditor(slot){
			var form=slot.querySelector('#tdt-ed-form');
			if(!slot.getAttribute('data-tdt-edevents')){
				slot.setAttribute('data-tdt-edevents','1');
				slot.addEventListener('input',editorInput);
				slot.addEventListener('change',editorInput);
			}
			if(form){form.addEventListener('submit',function(e){e.preventDefault();editorSubmit();});}
			var save=slot.querySelector('[data-tdt-ed-save]');if(save){save.addEventListener('click',editorSaveDraft);}
			var disc=slot.querySelector('[data-tdt-ed-discard]');if(disc){disc.addEventListener('click',editorDiscardDraft);}
			var pv=slot.querySelector('[data-tdt-ed-preview]');if(pv){pv.addEventListener('click',editorTogglePreview);}
			var cl=slot.querySelector('[data-tdt-ed-close]');if(cl){cl.addEventListener('click',function(){
				if(edDirtyCount()&&!window.confirm('Close without saving? Save a draft first if you want to come back to these changes.')){return;}
				editor=null;slot.innerHTML='';
			});}
		}
		function renderEditor(slot){
			var t=editor.tool;
			var h='<section class="td-card tdt-ed" id="tdt-editor">';
			h+='<div class="tdt-ed__head"><div><h4>Editing \u201c'+esc(t.name)+'\u201d</h4><p class="td-small td-muted">Nothing here is live yet. Save a draft to come back later, or send the changes for review. Logos and featured images are handled by our team — mention them in the note.</p></div><div class="tdt-ed__links">'+(t.link?'<a class="td-btn td-btn--sm" href="'+esc(t.link)+'" target="_blank" rel="noopener">View live page</a>':'')+'<button class="td-btn td-btn--sm" type="button" data-tdt-ed-close>Close</button></div></div>';
			h+='<div class="tdt-ed__bar"><span class="tdt-ed__draft" id="tdt-ed-draftmsg">'+(editor.draft&&editor.draft.updated_at?'Draft restored · saved '+esc(editor.draft.updated_at):'No draft saved')+'</span><span class="tdt-ed__count" id="tdt-ed-count">No changes yet</span><div class="tdt-ed__buttons"><button class="td-btn td-btn--sm" type="button" data-tdt-ed-preview>Preview changes</button>'+((editor.draft&&editor.draft.fields)?'<button class="td-btn td-btn--sm" type="button" data-tdt-ed-discard>Discard draft</button>':'')+'<button class="td-btn td-btn--sm" type="button" data-tdt-ed-save>Save draft</button><button class="td-btn td-btn--sm td-btn--go" type="submit" id="tdt-ed-submit" form="tdt-ed-form">Submit for review</button></div></div>';
			h+='<p class="td-msg" id="tdt-ed-msg" role="status"></p>';
			h+='<div id="tdt-ed-preview" class="tdt-pvw" hidden></div>';
			h+='<form class="tdt-form tdt-ed__form" id="tdt-ed-form">';
			editor.groups.forEach(function(g,gi){
				var changed=0;
				g.fields.forEach(function(f){if(edNorm(f.key,editor.values[f.key])!==edNorm(f.key,editor.current[f.key])){changed++;}});
				h+='<details class="tdt-ed__group" data-edgroup="'+gi+'" open><summary><span>'+esc(g.name)+'</span><span class="tdt-ed__gcount" data-edgcount>'+(changed?changed+' changed':'')+'</span></summary><div class="tdt-ed__grid">';
				g.fields.forEach(function(f){h+=edFieldHtml(f);});
				h+='</div></details>';
			});
			h+='<label class="tdt-ed__note">Note for the reviewer <small>(optional — say what changed and why)</small><textarea data-tdt-ed-note rows="3">'+esc(editor.note||'')+'</textarea></label>';
			h+='</form></section>';
			slot.innerHTML=h;
			bindEditor(slot);
			editorSync();
			slot.scrollIntoView({behavior:'smooth',block:'nearest'});
		}
		function openEditorFor(toolId){
			var slot=document.getElementById('tdt-newreq');if(!slot){return;}
			if(editor&&edDirtyCount()&&!window.confirm('Discard the changes in the open editor?')){return;}
			editor=null;
			slot.innerHTML='<section class="td-card"><div class="td-head"><h4>Edit a tool page</h4></div><p class="td-muted td-small">Loading the page…</p></section>';
			call('/tools/'+encodeURIComponent(toolId)+'/edit').then(function(d){
				if(!d||!d.ok){slot.innerHTML='<div class="td-card"><p><strong>Could not open that page.</strong></p><p class="td-muted">'+esc((d&&d.message)||'Please reload and try again.')+'</p></div>';return;}
				editor={tool:d.tool,groups:d.groups||[],values:{},current:{},note:d.note||'',draft:d.draft||null};
				editor.groups.forEach(function(g){(g.fields||[]).forEach(function(f){editor.current[f.key]=f.value;editor.values[f.key]=f.value;});});
				if(d.draft&&d.draft.fields){Object.keys(d.draft.fields).forEach(function(k){if(Object.prototype.hasOwnProperty.call(editor.values,k)){editor.values[k]=d.draft.fields[k];}});}
				renderEditor(slot);
			}).catch(function(){slot.innerHTML='<div class="td-card"><p><strong>Could not open that page.</strong></p><p class="td-muted">Check your connection and try again.</p></div>';});
		}
		function openToolPicker(){
			var slot=document.getElementById('tdt-newreq');if(!slot){return;}
			if(editor&&edDirtyCount()&&!window.confirm('Discard the changes in the open editor?')){return;}
			editor=null;
			if(state.editorTools){renderPicker(slot,state.editorTools);return;}
			slot.innerHTML='<section class="td-card"><div class="td-head"><h4>Edit a tool page</h4></div><p class="td-muted td-small">Loading your pages…</p></section>';
			call('/tools').then(function(d){
				if(!d||!d.items){slot.innerHTML=errBox();return;}
				state.editorTools=d.items.filter(function(r){return r.managed&&r.tool_id;});
				renderPicker(slot,state.editorTools);
			}).catch(function(){slot.innerHTML=errBox();});
		}
		function renderPicker(slot,rows){
			var h='<section class="td-card"><div class="td-head"><h4>Edit a tool page</h4><button class="td-btn td-btn--sm" type="button" data-tdt-ed-pickclose>Close</button></div>';
			if(!rows.length){
				h+='<p class="td-muted">You do not manage a published page yet. Claim your tool first — once it is linked to your account you can edit the full page here.</p><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm td-btn--go" type="button" data-tdtnew="claim">Claim a tool</button></div>';
			}else{
				h+='<p class="td-small td-muted">Pick the page you want to change. You can edit the name, description, pricing, links, categories and the page content. We check every change before it goes live.</p><ul class="tdt-ed__pick">';
				rows.forEach(function(r){
					h+='<li><div><b>'+esc(r.name)+'</b><span>'+esc([r.host,r.category].filter(Boolean).join(' · '))+(r.has_draft?' · <em class="tdt-ed__drafttag">Draft saved</em>':'')+'</span></div><div class="tdt-acts"><button class="td-btn td-btn--sm td-btn--go" type="button" data-tdtopen="'+r.tool_id+'">Edit page</button>'+(r.link?'<a class="td-btn td-btn--sm" href="'+esc(r.link)+'" target="_blank" rel="noopener">View</a>':'')+'</div></li>';
				});
				h+='</ul>';
			}
			h+='</section>';
			slot.innerHTML=h;
			var cl=slot.querySelector('[data-tdt-ed-pickclose]');
			if(cl){cl.addEventListener('click',function(){slot.innerHTML='';});}
			bindPanel(slot,'requests');
			slot.scrollIntoView({behavior:'smooth',block:'nearest'});
		}
		function paint(force){
			var root=dash();if(!root){fallback();return;}
			var main=root.querySelector('.td-main');if(!main){return;}
			var t=myTab();if(!t){return;}
			/* Signed-out visitors get the shell's own sign-in card — never paint
			   our panels (their fetches would 401 into error boxes). */
			if(!state.me||!state.me.signed_in){return;}
			if(!force&&main.querySelector('[data-tdt-panel="'+t+'"]')){return;}
			var stash=stashInputs(main);
			var changed=state.painted!==t;
			var html=t==='submissions'?viewSubmissions():(t==='jobs'?viewJobs():(t==='requests'?viewRequests():viewNotifications()));
			main.innerHTML='<div data-tdt-panel="'+t+'" aria-live="polite">'+html+'</div>';
			/* The editor is created after paint, inside #tdt-newreq; any repaint
			   replaces it, so drop the in-memory form state with it. */
			editor=null;
			restoreInputs(main,stash);
			bindPanel(main,t);
			if(t==='requests'&&state.pendingEdit){var pe=state.pendingEdit;state.pendingEdit=null;setTimeout(function(){openEditorFor(pe);},60);}
			if(t==='requests'&&state.pendingClaim){var pc=state.pendingClaim;state.pendingClaim=null;setTimeout(function(){openNewForm('claim',pc);},60);}
			if(changed){
				state.painted=t;
				try{var y=root.getBoundingClientRect().top+window.scrollY-100;if(window.scrollY>y){window.scrollTo({top:y,behavior:'smooth'});}}catch(e){}
				try{var h3=main.querySelector('h3');if(h3){h3.setAttribute('tabindex','-1');h3.focus({preventScroll:true});}}catch(e2){}
			}
		}
		function fallback(){
			/* No #tdt-dash shell (signed out, or its shortcode off): only render
			   a standalone block when one of our views was explicitly asked for. */
			var t=myTab();if(!t){return;}
			if(document.getElementById('tdt-acct-fallback')){return;}
			call('/me').then(function(me){
				if(!me||!me.signed_in){return;}
				state.me=me;state.counts=me.counts;state.unread=me.unread;
				var host=document.querySelector('[data-tdt-hub]')||document.body;
				var div=document.createElement('div');div.id='tdt-acct-fallback';
				div.innerHTML='<div data-tdt-panel="'+t+'">'+(t==='submissions'?viewSubmissions():(t==='jobs'?viewJobs():(t==='requests'?viewRequests():viewNotifications())))+'</div>';
				host.appendChild(div);bindPanel(div,t);
			}).catch(function(){});
		}
		function boot(){
			try{
				var qp=new URLSearchParams(location.search);
				var map={tools:'submissions',submissions:'submissions',jobs:'jobs',requests:'requests',notifications:'notifications',dashboard:'overview',overview:'overview',listing:'listing',ads:'ads',settings:'settings'};
				var qtab=qp.get('tab');
				if(qtab&&map[qtab]){
					if(map[qtab]==='overview'||map[qtab]==='listing'||map[qtab]==='ads'||map[qtab]==='settings'){state.gotoTheirs=map[qtab];}
					else if(location.hash===''||location.hash==='#'){try{history.replaceState(null,'#'+map[qtab]);}catch(e){}}
				}
				var nq=qp.get('new');if(nq==='edit'||nq==='claim'){state.pendingNew=nq;}
			}catch(e){}
			var root=dash();
			function loadAccount(){
				call('/me').then(function(me){
					state.me=me;upgradeHeader(me);
					if(me&&me.signed_in){state.counts=me.counts;state.unread=me.unread;ensureNav();paint(false);maybeNew();}
				}).catch(function(){});
			}
			if(root&&root.tdtAccountSession&&!document.body.classList.contains('logged-in')&&!document.documentElement.classList.contains('tdt-is-in')){
				root.tdtAccountSession.then(function(signedIn){if(signedIn===false){upgradeHeader(null);}else{loadAccount();}});
			}else{loadAccount();}
			if(root){new MutationObserver(function(){ensureNav();paint(false);}).observe(root,{childList:true,subtree:true});}
			window.addEventListener('hashchange',function(){
				var h=String(location.hash||'').replace('#','');
				if(editor&&edDirtyCount()&&h!=='requests'&&MY[h]
					&&!window.confirm('Leave the editor? Unsaved changes will be lost — save a draft first if you want to keep them.')){
					var cur=document.querySelector('[data-tdt-panel]');
					try{history.replaceState(null,'','#'+(cur?cur.getAttribute('data-tdt-panel'):'requests'));}catch(e){}
					return;
				}
				state.painted='';ensureNav();
				if(MY[h]){paint(true);maybeNew();}
			});
			setTimeout(function(){if(!dash()&&(myTab())){fallback();}},4000);
		}
		function maybeNew(){
			try{
				var qp=new URLSearchParams(location.search);
				var nq=qp.get('new');if(nq!=='edit'&&nq!=='claim'){return;}
				if(myTab()!=='requests'){return;}
				var tool=qp.get('tool')||'';
				setTimeout(function(){
					if(!document.getElementById('tdt-newreq')){return;}
					if(nq==='claim'){openNewForm('claim',tool);}
					else if(tool){openEditorFor(tool);}
					else{openToolPicker();}
				},350);
			}catch(e){}
		}
		if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',boot);}else{boot();}
		<?php else : ?>
		function loadHeader(){
			call('/me?view=header').then(function(me){state.me=me;upgradeHeader(me);}).catch(function(){});
		}
		function afterLoad(){
			if(window.requestIdleCallback){window.requestIdleCallback(loadHeader,{timeout:2000});}
			else{setTimeout(loadHeader,0);}
		}
		if(document.documentElement.classList.contains('tdt-is-in')||document.body.classList.contains('logged-in')){loadHeader();}
		else if(document.readyState==='complete'){afterLoad();}
		else{window.addEventListener('load',afterLoad,{once:true});}
		<?php endif; ?>
	})();
	</script>
	<?php
} );

/* ============================================================ shortcode === */

/* Hidden mount only: the visible UI is injected into the #tdt-dash shell by
   the footer script, so there is exactly one dashboard on the page. */
add_shortcode( 'tdt_account_hub', function () {
	do_action( 'tdt_account_dashboard_rendered' );
	tdt_acct_nocache();
	ob_start();
	?>
	<span data-tdt-hub hidden></span>
	<?php
	return ob_get_clean();
} );
