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
	return array(
		'id' => (int) $id, 'title' => get_the_title( $id ),
		'type' => (string) $g( '_tdt_req_type' ), 'tool_id' => (int) $g( '_tdt_req_tool' ),
		'submission_id' => (int) $g( '_tdt_req_sub' ), 'user_id' => (int) $g( '_tdt_req_user' ),
		'email' => (string) $g( '_tdt_req_email' ), 'status' => (string) $g( '_tdt_req_status' ) ?: 'pending',
		'payload' => json_decode( (string) $g( '_tdt_req_payload' ), true ) ?: array(),
		'feedback' => (string) $g( '_tdt_req_feedback' ),
		'history' => is_array( $history ) ? $history : array(),
		'date' => get_the_date( 'Y-m-d H:i', $id ),
	);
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
	update_post_meta( $id, '_tdt_req_history', wp_json_encode( array_slice( $h, -50 ) ) );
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
	return $c;
}

/* ================================================================= REST === */

add_action( 'rest_api_init', function () {

	register_rest_route( 'tdt/acct/v1', '/me', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
			tdt_acct_nocache();
			$uid = tdt_acct_rest_user( $req );
			if ( is_wp_error( $uid ) ) { return array( 'signed_in' => false ); }
			$u = wp_get_current_user();
			tdt_acct_link( $uid, $u->user_email );
			return array(
				'signed_in' => true, 'id' => $uid, 'name' => $u->display_name, 'email' => $u->user_email,
				'initials' => tdt_acct_initials( $u->display_name, $u->user_email ),
				'avatar' => get_avatar_url( $uid, array( 'size' => 64 ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ), 'counts' => tdt_acct_counts_for( $uid ),
				'unread' => tdt_acct_unread_count( $uid ),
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
			return array( 'ok' => true, 'items' => array_values( $rows ) );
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
			$out = array();
			foreach ( (array) $ids as $rid ) {
				$r = tdt_acct_req_get( $rid );
				if ( $r['tool_id'] ) { $r['tool_name'] = get_the_title( $r['tool_id'] ); $r['tool_link'] = get_permalink( $r['tool_id'] ); }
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
			$title = ( 'claim' === $type ? 'Claim: ' : 'Edit: ' ) . ( $tool_id ? get_the_title( $tool_id ) : 'tool page' );
			$rid = wp_insert_post( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'publish', 'post_title' => $title ?: 'Request' ), true );
			if ( is_wp_error( $rid ) || ! $rid ) { return new WP_Error( 'create_failed', 'Could not create the request.', array( 'status' => 500 ) ); }
			update_post_meta( $rid, '_tdt_req_type', $type );
			update_post_meta( $rid, '_tdt_req_tool', $tool_id );
			update_post_meta( $rid, '_tdt_req_user', (int) $uid );
			update_post_meta( $rid, '_tdt_req_email', strtolower( $u->user_email ) );
			update_post_meta( $rid, '_tdt_req_status', 'pending' );
			update_post_meta( $rid, '_tdt_req_payload', wp_json_encode( array( 'fields' => $payload, 'note' => mb_substr( $note, 0, 2000 ), 'proof' => sanitize_textarea_field( mb_substr( (string) $req->get_param( 'proof' ), 0, 2000 ) ) ) ) );
			update_post_meta( $rid, '_tdt_req_history', wp_json_encode( array( array( 'at' => current_time( 'mysql' ), 'to' => 'pending', 'note' => '', 'by' => 'user' ) ) ) );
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
			update_post_meta( $id, '_tdt_req_payload', wp_json_encode( $p ) );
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

/* Admin columns for the Requests list. */
add_filter( 'manage_' . TDT_REQ_CPT . '_posts_columns', function ( $cols ) {
	return array( 'cb' => $cols['cb'] ?? '', 'title' => 'Request', 'tdt_type' => 'Type', 'tdt_status' => 'Status', 'tdt_user' => 'User', 'date' => 'Submitted' );
} );
add_action( 'manage_' . TDT_REQ_CPT . '_posts_custom_column', function ( $col, $pid ) {
	$r = tdt_acct_req_get( $pid );
	if ( ! $r ) { return; }
	if ( 'tdt_type' === $col ) { echo esc_html( ucfirst( $r['type'] ) . ( $r['tool_id'] ? ' — ' . get_the_title( $r['tool_id'] ) : '' ) ); }
	if ( 'tdt_status' === $col ) { echo esc_html( tdt_acct_req_status_label( $r['status'] ) ); }
	if ( 'tdt_user' === $col ) { echo esc_html( $r['email'] ); }
}, 10, 2 );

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
	?>
	<style>
	.tdt-profile{position:relative;display:inline-flex;align-items:center;gap:8px}
	.tdt-profile>button{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--control-line,#C9C9CF);background:var(--paper,#fff);color:var(--ink,#171717);border-radius:999px;padding:4px 12px 4px 4px;font:500 13px/1.4 Inter,system-ui,sans-serif;cursor:pointer}
	.tdt-profile>button:focus-visible,.tdt-profile a:focus-visible,.tdt-bell:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:2px}
	.tdt-profile .tdt-avatar{width:24px;height:24px;border-radius:50%;background:var(--solid,#171717);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex:none;overflow:hidden}
	.tdt-profile .tdt-avatar img{width:24px;height:24px;border-radius:50%}
	.tdt-profile .tdt-menu{position:absolute;right:0;top:calc(100% + 8px);min-width:230px;background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.12);padding:6px;z-index:60}
	.tdt-profile .tdt-menu a{display:flex;padding:9px 12px;border-radius:8px;color:var(--ink,#171717)!important;text-decoration:none;font-size:14px}
	.tdt-profile .tdt-menu a:hover{background:var(--wash,#FAFAFB)}
	.tdt-profile .tdt-menu hr{border:0;border-top:1px solid var(--line,#E6E6E6);margin:6px 4px}
	.tdt-profile .tdt-menu .tdt-menu-h{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--sub,#5A5A63);padding:8px 12px 2px}
	.tdt-bell{position:relative;border:1px solid var(--control-line,#C9C9CF);background:var(--paper,#fff);border-radius:999px;width:32px;height:32px;cursor:pointer;color:var(--ink,#171717);display:inline-flex;align-items:center;justify-content:center}
	.tdt-bell svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
	.tdt-bell .tdt-count{position:absolute;top:-6px;right:-6px;background:#B42318;color:#fff;font-size:10px;font-weight:700;min-width:18px;height:18px;border-radius:999px;display:flex;align-items:center;justify-content:center;padding:0 4px}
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
	</style>
	<script>
	(function(){
		var API='/wp-json/tdt/acct/v1', V3='/wp-json/tdt/v3';
		var MY={
			submissions:{label:'Your submissions',icon:'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 12h8M8 8h8M8 16h5"/>'},
			requests:{label:'Requests',icon:'<path d="M4 6h16M4 12h16M4 18h10"/>'},
			notifications:{label:'Notifications',icon:'<path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/>'}
		};
		var ORDER=['submissions','requests','notifications'];
		var state={me:null,counts:null,unread:0,tools:null,reqs:null,notes:null,gotoTheirs:'',filter:'',q:'',painted:'',drafts:{}};
		var BELL_SVG='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/></svg>';
		function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
		function icon(k){return '<svg viewBox="0 0 24 24" aria-hidden="true">'+MY[k].icon+'</svg>';}
		function dash(){return document.getElementById('tdt-dash');}
		function myTab(){var h=String(location.hash||'').replace('#','');return MY[h]?h:null;}
		function call(path,opts){opts=opts||{};opts.credentials='same-origin';opts.headers=opts.headers||{};if(state.me&&state.me.nonce){opts.headers['X-WP-Nonce']=state.me.nonce;}return fetch(API+path,opts).then(function(r){return r.json();});}
		function post(path,body){return call(path,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body||{})});}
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
		/* ---------- header: one profile menu for the whole account ---------- */
		function upgradeHeader(me){
			document.documentElement.classList.toggle('tdt-is-in',!!(me&&me.signed_in));
			if(!me||!me.signed_in){return;}
			var links=Array.prototype.slice.call(document.querySelectorAll('a[href*="/account"],a[href*="/manage-listing"]'));
			if(!links.length||document.querySelector('[data-tdt-profile]')){return;}
			var first=links[0];
			var wrap=document.createElement('span');
			wrap.setAttribute('data-tdt-profile','');wrap.className='tdt-profile';
			var u=me.unread? ' ('+me.unread+')':'';
			wrap.innerHTML='<button aria-haspopup="true" aria-expanded="false" aria-label="Your account"><span class="tdt-avatar">'+esc(me.initials)+'</span><span>'+esc(me.name)+'</span></button>'
				+'<span class="tdt-menu" hidden>'
				+'<span class="tdt-menu-h">Account</span>'
				+'<a href="/account/#overview">Overview</a><a href="/account/#listing">Directory listing</a><a href="/account/#ads">Advertising</a><a href="/account/#tools">Tool pages</a>'
				+'<a href="/account/#submissions">Your submissions</a><a href="/account/#requests">Requests</a><a href="/account/#notifications">Notifications'+esc(u)+'</a>'
				+'<a href="/account/#settings">Account settings</a><hr><a href="#" data-tdt-logout>Log out</a></span>';
			first.parentNode.insertBefore(wrap,first);
			links.forEach(function(a){a.setAttribute('data-tdt-signin','');a.style.display='none';});
			var btn=wrap.querySelector('button'),menu=wrap.querySelector('.tdt-menu');
			function close(){menu.hidden=true;btn.setAttribute('aria-expanded','false');}
			btn.addEventListener('click',function(){menu.hidden=!menu.hidden;btn.setAttribute('aria-expanded',String(!menu.hidden));});
			document.addEventListener('click',function(e){if(!wrap.contains(e.target)){close();}});
			document.addEventListener('keydown',function(e){if(e.key==='Escape'){close();}});
			var bell=document.createElement('button');
			bell.className='tdt-bell';bell.setAttribute('aria-label','Notifications'+(me.unread?', '+me.unread+' unread':''));
			bell.innerHTML=BELL_SVG+(me.unread?'<span class="tdt-count">'+me.unread+'</span>':'');
			bell.addEventListener('click',function(){location.hash='#notifications';});
			wrap.parentNode.insertBefore(bell,wrap.nextSibling);
			wrap.querySelector('[data-tdt-logout]').addEventListener('click',function(e){e.preventDefault();
				fetch(V3+'/auth/logout',{method:'POST',credentials:'same-origin'}).then(function(){
					try{document.cookie='tdt_acct=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';}catch(err){}
					location.hash='';location.href='/';
				});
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
			var menu=document.querySelector('[data-tdt-profile] .tdt-menu');
			if(menu){
				var nl=menu.querySelector('a[href$="#notifications"]');
				if(nl){nl.textContent='Notifications'+(state.unread?' ('+state.unread+')':'');}
			}
		}
		/* ---------- dashboard injection ---------- */
		function badgeFor(k){
			if(k==='notifications'){return state.unread;}
			if(k==='requests'){return state.counts?state.counts.req_pending:0;}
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
					b.addEventListener('click',function(){if(location.hash==='#'+k){paint(true);}else{location.hash='#'+k;}});
				}
				var n=badgeFor(k),c=b.querySelector('.td-count');
				if(n>0){if(!c){c=document.createElement('span');c.className='td-count';b.appendChild(c);}c.textContent=n;}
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
			if(!state.tools.length){return '<div class="td-card td-empty" style="border:0"><h4>No submissions yet</h4><p class="td-muted">Tell us about a design tool that belongs in the directory — it takes about two minutes.</p><div class="td-row" style="justify-content:center"><a class="td-btn td-btn--go" href="/submit-tool/">Submit your first tool</a></div></div>';}
			return '<ul class="td-list">'+state.tools.map(function(r){
				var meta=[r.host,r.category,r.date].filter(Boolean).join(' · ');
				var acts='';
				if(r.link){acts+='<a class="td-btn td-btn--sm" href="'+esc(r.link)+'" target="_blank" rel="noopener">View</a>';}
				if(r.managed){acts+='<a class="td-btn td-btn--sm" href="#tools">Manage</a>';}
				else if(r.tool_id>0){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtedit="'+r.tool_id+'">Request edit</button>';}
				if(r.source==='submission'&&r.state==='pending'){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtwd="'+r.id+'">Withdraw</button>';}
				return '<li><div><b>'+esc(r.name)+' '+toolChip(r)+'</b>'+(meta?'<span>'+esc(meta)+'</span>':'')+(r.managed?'<span>Managed page — facts and replies under <a href="#tools">Tool pages</a></span>':'')+'</div><div class="tdt-acts">'+acts+'</div></li>';
			}).join('')+'</ul>';
		}
		function viewRequests(){
			var h='<div class="td-pagehead"><div><h3>Requests</h3><p class="td-muted">Edit and claim requests with their status. We email you on every change — nothing happens silently.</p></div><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm" type="button" data-tdtnew="edit">Request an edit</button><button class="td-btn td-btn--sm" type="button" data-tdtnew="claim">Claim a tool</button></div></div>';
			h+='<div id="tdt-newreq"></div><div id="tdt-reqs">'+reqsList()+'</div>';
			return h;
		}
		function reqsList(){
			if(!state.reqs){refreshReqs();return loading();}
			if(!state.reqs.length){return '<div class="td-card td-empty"><h4>No requests yet</h4><p class="td-muted">Ask for a correction on a tool page, or claim a page you own. Both land here with their status.</p></div>';}
			return state.reqs.map(function(r){
				var tl=(r.history||[]).map(function(x){return '<li>'+esc(x.at)+' — '+esc(x.to)+(x.note?' — '+esc(x.note):'')+'</li>';}).join('');
				var acts='';
				if(r.tool_link){acts+='<a class="td-btn td-btn--sm" href="'+esc(r.tool_link)+'" target="_blank" rel="noopener">See the page</a>';}
				if(r.status==='pending'||r.status==='info_needed'){acts+='<button class="td-btn td-btn--sm" type="button" data-tdtcancel="'+r.id+'">Cancel request</button>';}
				return '<section class="td-card"><div class="td-head"><h4>'+esc(r.title)+'</h4>'+reqChip(r.status)+'</div>'
					+'<p class="td-small td-muted">'+esc(r.type)+' · '+esc(r.date)+'</p>'
					+(r.feedback?'<div class="td-note td-note--info">'+esc(r.feedback)+'</div>':'')
					+(tl?'<details><summary class="td-small">Status timeline</summary><ul class="tdt-timeline">'+tl+'</ul></details>':'')
					+(r.status==='info_needed'?'<form class="tdt-form" data-tdtresp="'+r.id+'"><label>Your reply <input name="message" required placeholder="The info we asked for…" aria-label="Reply with the requested info"></label><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--sm td-btn--go" type="submit">Send reply</button></div></form>':'')
					+(acts?'<div class="td-row">'+acts+'</div>':'')+'</section>';
			}).join('');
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
		function refreshTools(){
			var url='/tools?q='+encodeURIComponent(state.q)+'&status='+encodeURIComponent(state.filter);
			call(url).then(function(d){
				if(d&&d.items){state.drafts={};state.tools=d.items;var el=document.getElementById('tdt-tools');if(el){el.innerHTML=toolsList();bindPanel(el,'submissions');}}
				else{var el2=document.getElementById('tdt-tools');if(el2){el2.innerHTML=errBox();}}
			}).catch(function(){var el3=document.getElementById('tdt-tools');if(el3){el3.innerHTML=errBox();}});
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
			scope.querySelectorAll('[data-tdtfilter]').forEach(function(b){b.addEventListener('click',function(){var qi=scope.querySelector('#tdt-q');if(qi){state.q=qi.value;}state.filter=b.getAttribute('data-tdtfilter');paint(true);});});
			var q=scope.querySelector('#tdt-q');
			if(q){var t; q.addEventListener('input',function(){clearTimeout(t);t=setTimeout(function(){state.q=q.value;refreshTools();},250);});}
			var fs=scope.querySelector('#tdt-fstatus');
			if(fs){fs.addEventListener('change',function(){state.filter=fs.value;refreshTools();});}
			scope.querySelectorAll('[data-tdtwd]').forEach(function(b){b.addEventListener('click',function(){
				if(!confirm('Withdraw this submission?')){return;}
				post('/withdraw',{id:b.getAttribute('data-tdtwd')}).then(function(){state.tools=null;refreshCounts();paint(true);});
			});});
			scope.querySelectorAll('[data-tdtedit]').forEach(function(b){b.addEventListener('click',function(){
				location.hash='#requests';setTimeout(function(){openNewForm('edit',b.getAttribute('data-tdtedit'));},50);
			});});
			scope.querySelectorAll('[data-tdtnew]').forEach(function(b){b.addEventListener('click',function(){openNewForm(b.getAttribute('data-tdtnew'),'');});});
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
			var slot=document.getElementById('tdt-newreq');if(!slot){return;}
			slot.innerHTML='<section class="td-card"><div class="td-head"><h4>'+(kind==='claim'?'Claim a tool page':'Request an edit')+'</h4></div>'
				+(kind==='claim'
					?'<p class="td-small td-muted">Fastest when you write from an address at the tool\u2019s own domain, or the address that submitted it. Anything else goes to a quick manual check.</p>'
					:'<p class="td-small td-muted">Tell us what is wrong and what it should say. Nothing changes until it passes the usual review.</p>')
				+'<form class="tdt-form" id="tdt-newreqform" data-tdttype="'+kind+'"><label>Tool ID <small>(the number in the tool page\u2019s address)</small><input id="tdt-ntool" type="number" min="1" required value="'+esc(tool||'')+'"></label><label>'+(kind==='claim'?'Proof of ownership':'What should change, and why?')+'<textarea id="tdt-nnote" rows="3" required></textarea></label><div class="td-row" style="margin-top:0"><button class="td-btn td-btn--go" type="submit">Send request</button></div><p class="td-msg" id="tdt-newreqmsg" role="status"></p></form></section>';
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
			var html=t==='submissions'?viewSubmissions():(t==='requests'?viewRequests():viewNotifications());
			main.innerHTML='<div data-tdt-panel="'+t+'" aria-live="polite">'+html+'</div>';
			restoreInputs(main,stash);
			bindPanel(main,t);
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
				div.innerHTML='<div data-tdt-panel="'+t+'">'+(t==='submissions'?viewSubmissions():(t==='requests'?viewRequests():viewNotifications()))+'</div>';
				host.appendChild(div);bindPanel(div,t);
			}).catch(function(){});
		}
		function boot(){
			try{
				var qp=new URLSearchParams(location.search);
				var map={tools:'submissions',submissions:'submissions',requests:'requests',notifications:'notifications',dashboard:'overview',overview:'overview',listing:'listing',ads:'ads',settings:'settings'};
				var qtab=qp.get('tab');
				if(qtab&&map[qtab]){
					if(map[qtab]==='overview'||map[qtab]==='listing'||map[qtab]==='ads'||map[qtab]==='settings'){state.gotoTheirs=map[qtab];}
					else if(location.hash===''||location.hash==='#'){try{history.replaceState(null,'#'+map[qtab]);}catch(e){}}
				}
				var nq=qp.get('new');if(nq==='edit'||nq==='claim'){state.pendingNew=nq;}
			}catch(e){}
			call('/me').then(function(me){upgradeHeader(me);if(me&&me.signed_in){state.me=me;state.counts=me.counts;state.unread=me.unread;ensureNav();paint(false);maybeNew();}else{upgradeHeader(me);}}).catch(function(){});
			var root=dash();
			if(root){new MutationObserver(function(){ensureNav();paint(false);}).observe(root,{childList:true,subtree:true});}
			window.addEventListener('hashchange',function(){
				state.painted='';ensureNav();
				var h=String(location.hash||'').replace('#','');
				if(MY[h]){paint(true);maybeNew();}
			});
			setTimeout(function(){if(!dash()&&(myTab())){fallback();}},4000);
		}
		function maybeNew(){
			try{
				var qp=new URLSearchParams(location.search);
				var nq=qp.get('new');if(nq!=='edit'&&nq!=='claim'){return;}
				if(myTab()!=='requests'){return;}
				setTimeout(function(){openNewForm(nq,qp.get('tool')||'');},300);
			}catch(e){}
		}
		if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',boot);}else{boot();}
	})();
	</script>
	<?php
} );

/* ============================================================ shortcode === */

/* Hidden mount only: the visible UI is injected into the #tdt-dash shell by
   the footer script, so there is exactly one dashboard on the page. */
add_shortcode( 'tdt_account_hub', function () {
	tdt_acct_nocache();
	ob_start();
	?>
	<span data-tdt-hub hidden></span>
	<?php
	return ob_get_clean();
} );
