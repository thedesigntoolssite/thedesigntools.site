<?php
/**
 * The Design Tools — Account Hub (v1).
 *
 * Single logged-in home for the directory: /account/ becomes Dashboard,
 * My Tools, Requests, Notifications and Settings. /maker/ and
 * /manage-listing/ stay live as thin redirects into /account/ tabs so no
 * bookmark or email link breaks.
 *
 * Why a new snippet (not an edit of 406 vendor accounts or the maker hub):
 * both are live money/auth paths. A fatal here must never take down sign-in
 * or checkout. This file only READS their data (user meta, tdt_submission,
 * tool claim meta) and adds the missing middle: request tracking + status
 * history + notifications. Degrades to the old pages if deactivated.
 *
 * Data added (everything else is read from existing stores):
 *   CPT tdt_request (private) — unified Edit / Claim / Submission tracking
 *     meta: _tdt_req_type, _tdt_req_tool, _tdt_req_sub, _tdt_req_user,
 *           _tdt_req_email, _tdt_req_status, _tdt_req_payload (json),
 *           _tdt_req_feedback, _tdt_req_history (json list)
 *   user meta tdt_acct_notifications (last 50, newest first)
 *   user meta tdt_acct_email_notif ('1'/''), tdt_acct_marketing ('1'/'')
 *   submission link _tdt_sub_user_id (email -> user, see tdt_acct_link())
 *
 * REST namespace tdt/acct/v1 (cookie + X-WP-Nonce, users see own data only).
 * Front end: shortcode [tdt_account_hub] + header profile/bell via wp_footer.
 * JS lives in wp_footer/wp_head actions only — never inside shortcode HTML
 * (wpautop corrupts inline <script>, the three-times-learned lesson).
 *
 * Deploy: python3 scripts-wp/deploy_new_snippet.py --name "Account Hub" \
 *   --file scripts-wp/snippet_account_hub.php --scope global
 * Then purge twice and verify plain URLs (7-DESIGN-SYSTEM.md s7).
 *
 * Live: Code Snippets id 466 ("Account Hub", scope global), active since
 * 2026-10-10. [tdt_account_hub] appended to page 11450 (/en/account/).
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
				home_url( '/account/?tab=requests' ) );
		}
	}
	return true;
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
	if ( '1' !== (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ) && '' !== (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ) ) { return count( $list ); }
	$u = get_userdata( $uid );
	if ( $u && is_email( $u->user_email ) ) {
		$subject = '[The Design Tools] ' . sanitize_text_field( $title );
		$text = sanitize_textarea_field( (string) $body ) . ( $link ? "\n\nSee it here: " . esc_url_raw( $link ) : '' )
			. "\n\nTurn these emails off in Account → Settings.";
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

/* Notify on submission decisions without touching snippet 329/438: the state
   lives in post meta, so watch the meta — never the admin button. */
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
		tdt_acct_notify( $uid, 'submission_approved', 'Submission accepted', $name . ' was accepted. You will get its live link by email when published.', home_url( '/account/?tab=tools' ) );
	} elseif ( 'denied' === $meta_value ) {
		tdt_acct_notify( $uid, 'submission_rejected', 'Update on your submission', $name . ' was not accepted this time. Open Requests to read why — you can reply to the email to ask for a second look.', home_url( '/account/?tab=requests' ) );
	}
}, 10, 4 );

/* Claim confirmations live in tool meta (_tdt_mk_claim): surface them too. */
add_action( 'added_post_meta', function ( $mid, $oid, $key, $val ) {
	if ( '_tdt_mk_claim' !== $key || 'tool' !== get_post_type( $oid ) ) { return; }
	$u = get_user_by( 'email', strtolower( (string) $val ) );
	if ( $u ) { tdt_acct_notify( $u->ID, 'claim_confirmed', 'Tool claimed', get_the_title( $oid ) . ' is now linked to your account.', home_url( '/account/?tab=tools' ) ); }
}, 10, 4 );

/* ============================================================ my tools === */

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

/** One row per submission + one per claimed tool. Sorted newest first. */
function tdt_acct_tools_for( $uid ) {
	$uid = (int) $uid;
	$u = get_userdata( $uid );
	$email = $u ? strtolower( $u->user_email ) : '';
	if ( $email ) { tdt_acct_link( $uid, $email ); }
	$subs = get_posts( array(
		'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 200,
		'fields' => 'ids', 'meta_key' => '_tdt_sub_user_id', 'meta_value' => $uid, 'orderby' => 'date', 'order' => 'DESC',
	) );
	$rows = array();
	foreach ( (array) $subs as $sid ) {
		$g = function ( $k ) use ( $sid ) { return (string) get_post_meta( $sid, $k, true ); };
		$state = $g( '_tdt_sub_state' ) ?: 'pending';
		$created = (int) get_post_meta( $sid, '_tdt_sub_created_post', true );
		$live = $created && 'publish' === get_post_status( $created );
		$is_draft = $created && 'draft' === get_post_status( $created );
		if ( 'cancelled' === $state ) { $badge = array( 'Withdrawn', 'st-cancelled' ); }
		elseif ( 'denied' === $state ) {
			$badge = ( 'quality' === $g( '_tdt_sub_deny_reason' ) ) ? array( 'Needs changes', 'st-changes' ) : array( 'Rejected', 'st-rejected' );
		} elseif ( 'approved' === $state && $live ) { $badge = array( 'Published', 'st-live' ); }
		elseif ( 'approved' === $state && $is_draft ) { $badge = array( 'In review', 'st-review' ); }
		elseif ( 'approved' === $state ) { $badge = array( 'Accepted', 'st-live' ); }
		else { $badge = array( 'Pending review', 'st-pending' ); }
		$url = $g( '_tdt_sub_url' );
		$rows[] = array(
			'source' => 'submission', 'id' => $sid, 'name' => $g( '_tdt_sub_name' ) ?: get_the_title( $sid ),
			'url' => $url, 'host' => $url ? (string) wp_parse_url( $url, PHP_URL_HOST ) : '',
			'category' => $g( '_tdt_sub_category' ), 'date' => get_the_date( 'Y-m-d', $sid ),
			'status' => $badge[0], 'status_class' => $badge[1], 'state' => $state,
			'tool_id' => $created, 'link' => $live ? get_permalink( $created ) : '',
		);
	}
	$claimed = get_posts( array(
		'post_type' => 'tool', 'post_status' => 'publish', 'posts_per_page' => 100,
		'fields' => 'ids', 'meta_key' => '_tdt_mk_claim', 'meta_value' => $email,
	) );
	foreach ( (array) $claimed as $tid ) {
		$dup = false;
		foreach ( $rows as $r ) { if ( ! empty( $r['tool_id'] ) && (int) $r['tool_id'] === (int) $tid ) { $dup = true; break; } }
		if ( $dup ) { continue; }
		$cats = wp_get_object_terms( $tid, 'tool_category', array( 'fields' => 'names' ) );
		$rows[] = array(
			'source' => 'claim', 'id' => $tid, 'name' => get_the_title( $tid ),
			'url' => (string) get_post_meta( $tid, 'tool_url', true ),
			'host' => (string) wp_parse_url( (string) get_post_meta( $tid, 'tool_url', true ), PHP_URL_HOST ),
			'category' => is_array( $cats ) && $cats ? $cats[0] : '', 'date' => get_the_date( 'Y-m-d', $tid ),
			'status' => 'Published', 'status_class' => 'st-live', 'state' => 'approved',
			'tool_id' => $tid, 'link' => get_permalink( $tid ),
		);
	}
	return $rows;
}

function tdt_acct_counts_for( $uid ) {
	$tools = tdt_acct_tools_for( $uid );
	$reqs = get_posts( array(
		'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 200,
		'fields' => 'ids', 'meta_key' => '_tdt_req_user', 'meta_value' => (int) $uid,
	) );
	$c = array( 'tools' => count( $tools ), 'pending' => 0, 'approved' => 0, 'rejected' => 0 );
	foreach ( $tools as $t ) {
		if ( in_array( $t['status'], array( 'Pending review', 'In review' ), true ) ) { $c['pending']++; }
		elseif ( in_array( $t['status'], array( 'Published', 'Accepted' ), true ) ) { $c['approved']++; }
		elseif ( in_array( $t['status'], array( 'Rejected', 'Needs changes' ), true ) ) { $c['rejected']++; }
	}
	foreach ( (array) $reqs as $rid ) {
		$s = (string) get_post_meta( $rid, '_tdt_req_status', true );
		if ( in_array( $s, array( 'pending', 'in_review', 'info_needed' ), true ) ) { $c['pending']++; }
	}
	return $c;
}

/* ================================================================= REST === */

add_action( 'rest_api_init', function () {

	$me = function () {
		if ( ! is_user_logged_in() ) { nocache_headers(); return array( 'signed_in' => false ); }
		$uid = get_current_user_id(); $u = wp_get_current_user();
		tdt_acct_link( $uid, $u->user_email );
		nocache_headers();
		return array(
			'signed_in' => true, 'id' => $uid, 'name' => $u->display_name, 'email' => $u->user_email,
			'initials' => tdt_acct_initials( $u->display_name, $u->user_email ),
			'avatar' => get_avatar_url( $uid, array( 'size' => 64 ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ), 'counts' => tdt_acct_counts_for( $uid ),
			'unread' => tdt_acct_unread_count( $uid ),
			'email_notif' => '' === (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ) ? true : '1' === (string) get_user_meta( $uid, 'tdt_acct_email_notif', true ),
		);
	};
	register_rest_route( 'tdt/acct/v1', '/me', array(
		'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => $me,
	) );

	$own = function ( $uid ) {
		return is_user_logged_in() && ( (int) $uid === get_current_user_id() || current_user_can( 'manage_options' ) );
	};

	register_rest_route( 'tdt/acct/v1', '/tools', array(
		'methods' => 'GET', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			nocache_headers();
			$rows = tdt_acct_tools_for( get_current_user_id() );
			$q = strtolower( trim( (string) $req->get_param( 'q' ) ) );
			$f = sanitize_key( (string) $req->get_param( 'status' ) );
			if ( $q ) { $rows = array_values( array_filter( $rows, function ( $r ) use ( $q ) { return false !== stripos( $r['name'] . ' ' . $r['host'] . ' ' . $r['category'], $q ); } ) ); }
			if ( $f ) {
				$map = array( 'pending' => array( 'Pending review', 'In review' ), 'approved' => array( 'Published', 'Accepted' ), 'rejected' => array( 'Rejected', 'Needs changes' ) );
				if ( isset( $map[ $f ] ) ) { $rows = array_values( array_filter( $rows, function ( $r ) use ( $map, $f ) { return in_array( $r['status'], $map[ $f ], true ); } ) ); }
			}
			return array( 'ok' => true, 'items' => array_values( $rows ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/withdraw', array(
		'methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			$id = absint( $req->get_param( 'id' ) );
			if ( 'tdt_submission' !== get_post_type( $id ) ) { return new WP_Error( 'bad_id', 'Not a submission.', array( 'status' => 404 ) ); }
			$owner = (int) get_post_meta( $id, '_tdt_sub_user_id', true );
			if ( $owner !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( 'pending' !== ( (string) get_post_meta( $id, '_tdt_sub_state', true ) ?: 'pending' ) ) { return new WP_Error( 'locked', 'Only pending submissions can be withdrawn.', array( 'status' => 409 ) ); }
			update_post_meta( $id, '_tdt_sub_state', 'cancelled' );
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests', array(
		'methods' => 'GET', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function () {
			nocache_headers();
			$uid = get_current_user_id();
			$ids = get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 200, 'fields' => 'ids', 'meta_key' => '_tdt_req_user', 'meta_value' => $uid, 'orderby' => 'date', 'order' => 'DESC' ) );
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
		'methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'acct_req_' . get_current_user_id(), 20, HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'rate_limited', 'Too many requests — try again later.', array( 'status' => 429 ) );
			}
			$uid = get_current_user_id(); $u = wp_get_current_user();
			$type = sanitize_key( $req->get_param( 'type' ) );
			if ( ! in_array( $type, array( 'edit', 'claim', 'submission' ), true ) ) { return new WP_Error( 'bad_type', 'type must be edit, claim or submission.', array( 'status' => 400 ) ); }
			$tool_id = absint( $req->get_param( 'tool_id' ) );
			$note = sanitize_textarea_field( (string) $req->get_param( 'note' ) );
			$payload = $req->get_param( 'fields' );
			if ( ! is_array( $payload ) ) { $payload = array(); }
			$title = ( 'claim' === $type ? 'Claim: ' : ( 'edit' === $type ? 'Edit: ' : 'Submission: ' ) ) . ( $tool_id ? get_the_title( $tool_id ) : sanitize_text_field( (string) $req->get_param( 'name' ) ) );
			$rid = wp_insert_post( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'publish', 'post_title' => $title ?: 'Request' ), true );
			if ( is_wp_error( $rid ) || ! $rid ) { return new WP_Error( 'create_failed', 'Could not create the request.', array( 'status' => 500 ) ); }
			update_post_meta( $rid, '_tdt_req_type', $type );
			update_post_meta( $rid, '_tdt_req_tool', $tool_id );
			update_post_meta( $rid, '_tdt_req_user', $uid );
			update_post_meta( $rid, '_tdt_req_email', strtolower( $u->user_email ) );
			update_post_meta( $rid, '_tdt_req_status', 'pending' );
			update_post_meta( $rid, '_tdt_req_payload', wp_json_encode( array( 'fields' => $payload, 'note' => mb_substr( $note, 0, 2000 ), 'proof' => sanitize_textarea_field( mb_substr( (string) $req->get_param( 'proof' ), 0, 2000 ) ) ) ) );
			update_post_meta( $rid, '_tdt_req_history', wp_json_encode( array( array( 'at' => current_time( 'mysql' ), 'to' => 'pending', 'note' => '', 'by' => 'user' ) ) ) );
			/* Claim fast path: domain or submitter match auto-approves, mirroring maker-hub rules. */
			if ( 'claim' === $type && $tool_id && function_exists( 'tdt_mk_domain_matches' ) && function_exists( 'tdt_mk_submitter_email' ) ) {
				$tool_url = (string) get_post_meta( $tool_id, 'tool_url', true );
				$auto = tdt_mk_domain_matches( $u->user_email, $tool_url ) || strtolower( (string) tdt_mk_submitter_email( $tool_id ) ) === strtolower( $u->user_email );
				if ( $auto ) {
					add_post_meta( $tool_id, '_tdt_mk_claim', strtolower( $u->user_email ) );
					tdt_acct_req_transition( $rid, 'approved', 'Ownership verified automatically.', 'system' );
				}
			}
			return array( 'ok' => true, 'id' => (int) $rid, 'status' => (string) get_post_meta( $rid, '_tdt_req_status', true ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests/cancel', array(
		'methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			$id = absint( $req->get_param( 'id' ) );
			$r = tdt_acct_req_get( $id );
			if ( ! $r ) { return new WP_Error( 'bad_id', 'Not found.', array( 'status' => 404 ) ); }
			if ( $r['user_id'] !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( ! in_array( $r['status'], array( 'pending', 'info_needed' ), true ) ) { return new WP_Error( 'locked', 'Only pending requests can be cancelled.', array( 'status' => 409 ) ); }
			tdt_acct_req_transition( $id, 'cancelled', '', 'user' );
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/requests/respond', array(
		'methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			$id = absint( $req->get_param( 'id' ) );
			$msg = sanitize_textarea_field( mb_substr( (string) $req->get_param( 'message' ), 0, 2000 ) );
			if ( '' === $msg ) { return new WP_Error( 'bad_msg', 'Write a short reply first.', array( 'status' => 400 ) ); }
			$r = tdt_acct_req_get( $id );
			if ( ! $r ) { return new WP_Error( 'bad_id', 'Not found.', array( 'status' => 404 ) ); }
			if ( $r['user_id'] !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) ); }
			if ( 'info_needed' !== $r['status'] ) { return new WP_Error( 'locked', 'This request is not waiting for info.', array( 'status' => 409 ) ); }
			$p = $r['payload']; $p['user_reply'] = $msg;
			update_post_meta( $id, '_tdt_req_payload', wp_json_encode( $p ) );
			tdt_acct_req_transition( $id, 'pending', 'You replied: ' . $msg, 'user' );
			if ( function_exists( 'tdt_vendor_notify_admin' ) ) { tdt_vendor_notify_admin( 'Request reply #' . $id, $msg ); }
			else { wp_mail( 'hello@thedesigntools.site', '[Requests] reply #' . $id, $msg ); }
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/notifications', array(
		'methods' => 'GET', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function () { nocache_headers(); return array( 'ok' => true, 'items' => tdt_acct_notifications_for( get_current_user_id() ) ); },
	) );

	register_rest_route( 'tdt/acct/v1', '/notifications/read', array(
		'methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			$uid = get_current_user_id();
			$list = tdt_acct_notifications_for( $uid );
			$id = (string) $req->get_param( 'id' );
			if ( 'all' === $id || '' === $id ) { foreach ( $list as &$it ) { $it['read'] = 1; } unset( $it ); }
			else { foreach ( $list as &$it ) { if ( ( $it['id'] ?? '' ) === $id ) { $it['read'] = 1; } } unset( $it ); }
			update_user_meta( $uid, 'tdt_acct_notifications', array_slice( $list, 0, 50 ) );
			return array( 'ok' => true, 'unread' => tdt_acct_unread_count( $uid ) );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/settings', array(
		'methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function ( $req ) {
			$uid = get_current_user_id();
			$name = sanitize_text_field( (string) $req->get_param( 'name' ) );
			if ( '' !== $name ) { wp_update_user( array( 'ID' => $uid, 'display_name' => $name ) ); }
			if ( null !== $req->get_param( 'email_notif' ) ) { update_user_meta( $uid, 'tdt_acct_email_notif', $req->get_param( 'email_notif' ) ? '1' : '' ); }
			if ( null !== $req->get_param( 'marketing' ) ) { update_user_meta( $uid, 'tdt_acct_marketing', $req->get_param( 'marketing' ) ? '1' : '' ); }
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'tdt/acct/v1', '/activity', array(
		'methods' => 'GET', 'permission_callback' => function () { return is_user_logged_in(); },
		'callback' => function () {
			nocache_headers();
			$uid = get_current_user_id();
			$feed = array();
			foreach ( array_slice( tdt_acct_tools_for( $uid ), 0, 5 ) as $t ) {
				$feed[] = array( 'at' => $t['date'], 'text' => $t['name'] . ' — ' . $t['status'], 'link' => $t['link'] ?: home_url( '/account/?tab=tools' ) );
			}
			foreach ( array_slice( tdt_acct_notifications_for( $uid ), 0, 8 ) as $n ) {
				$feed[] = array( 'at' => $n['at'], 'text' => $n['title'], 'link' => $n['link'] ?: '' );
			}
			usort( $feed, function ( $a, $b ) { return strcmp( (string) $b['at'], (string) $a['at'] ); } );
			return array( 'ok' => true, 'items' => array_slice( $feed, 0, 8 ) );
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

/* ================================================== redirects + robots === */

/* /maker/ and /manage-listing/ become tabs. 302 until the owner confirms the
   consolidation, then switch to 301. Query (?claim=, ?mk_t=) passes through. */
add_action( 'template_redirect', function () {
	if ( is_admin() ) { return; }
	if ( function_exists( 'is_page' ) && ( is_page( 'maker' ) || is_page( 'manage-listing' ) ) ) {
		$tab = is_page( 'maker' ) ? 'tools' : 'requests';
		$url = add_query_arg( array_merge( array( 'tab' => $tab ), $_GET ), home_url( '/account/' ) );
		wp_safe_redirect( esc_url_raw( $url ), 302 );
		exit;
	}
} );

add_filter( 'wp_robots', function ( $robots ) {
	if ( function_exists( 'is_page' ) && ( is_page( 'account' ) || is_page( 'maker' ) || is_page( 'manage-listing' ) ) ) {
		$robots['noindex'] = true; $robots['nofollow'] = true;
	}
	return $robots;
} );

add_action( 'litespeed_control_set_nocache', function () {} );
function tdt_acct_nocache() {
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'tdt account hub, personal' );
}

/* ============================================================== header === */

/* Pre-paint boot (priority 0): a tdt_acct=1 cookie means "signed in here
   before". Stamp <html> before first paint so CSS can hide the logged-out
   Sign-in link — no flash, no layout shift. Verified server-side on load. */
add_action( 'wp_head', function () {
	echo '<script>(function(){try{if(/(?:^|;\\s*)tdt_acct=1/.test(document.cookie)){document.documentElement.classList.add("tdt-is-in");}}catch(e){}})();</script>';
	echo '<style>html.tdt-is-in [data-tdt-signin]{display:none!important}html:not(.tdt-is-in) [data-tdt-profile]{display:none!important}.tdt-acct-skel{display:inline-block;min-width:96px;height:32px;border-radius:999px;background:var(--wash,#f4f4f5);vertical-align:middle}html:not(.tdt-is-in) .tdt-acct-skel{display:none}</style>';
}, 0 );

/* Header profile + bell. Finds existing Sign-in links and upgrades them, so
   desktop AND the separate mobile menu both work with no menu rebuild. */
add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	?>
	<style>
	.tdt-profile{position:relative;display:inline-flex;align-items:center;gap:8px}
	.tdt-profile>button{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--control-line,#8A8A94);background:var(--paper,#fff);color:var(--ink,#171717);border-radius:999px;padding:4px 12px 4px 4px;font:500 13px/1.4 Inter,system-ui,sans-serif;cursor:pointer}
	.tdt-profile>button:focus-visible,.tdt-profile a:focus-visible,.tdt-bell:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:2px}
	.tdt-avatar{width:24px;height:24px;border-radius:50%;background:var(--solid,#171717);color:var(--solid-ink,#fff);display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex:none}
	.tdt-avatar img{width:24px;height:24px;border-radius:50%}
	.tdt-menu{position:absolute;right:0;top:calc(100% + 8px);min-width:220px;background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.12);padding:6px;z-index:60}
	.tdt-menu a{display:flex;padding:9px 12px;border-radius:8px;color:var(--ink,#171717);text-decoration:none;font-size:14px}
	.tdt-menu a:hover{background:var(--wash,#FAFAFB)}
	.tdt-bell{position:relative;border:1px solid var(--control-line,#8A8A94);background:var(--paper,#fff);border-radius:999px;width:32px;height:32px;cursor:pointer;color:var(--ink,#171717)}
	.tdt-bell .tdt-count{position:absolute;top:-6px;right:-6px;background:#B42318;color:#fff;font-size:10px;font-weight:700;min-width:18px;height:18px;border-radius:999px;display:flex;align-items:center;justify-content:center;padding:0 4px}
	.tdt-st-pending{background:#FEF3C7;color:#92400E}.tdt-st-review{background:#DBEAFE;color:#1E40AF}
	.tdt-st-live{background:#D1FAE5;color:#076B43}.tdt-st-rejected{background:#FEE2E2;color:#B42318}
	.tdt-st-changes{background:#FFEDD5;color:#9A4708}.tdt-st-cancelled{background:#F3F4F6;color:#4B5563}
	.tdt-badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap}
	.tdt-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:16px 0}
	.tdt-card{border:1px solid var(--line,#E6E6E6);border-radius:12px;padding:14px;background:var(--paper,#fff)}
	.tdt-card strong{font-size:22px;display:block;font-family:"Space Grotesk",Inter,sans-serif}
	.tdt-card span{font-size:12px;color:var(--sub,#71717A)}
	.tdt-row{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}
	.tdt-btn{display:inline-block;padding:10px 16px;border-radius:8px;border:1px solid var(--solid,#171717);background:var(--solid,#171717);color:var(--solid-ink,#fff);text-decoration:none;font-size:14px;font-weight:600}
	.tdt-btn--ghost{background:transparent;color:var(--ink,#171717)}
	.tdt-table{width:100%;border-collapse:collapse;font-size:14px}
	.tdt-table th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--sub,#71717A);padding:8px;border-bottom:1px solid var(--line,#E6E6E6)}
	.tdt-table td{padding:10px 8px;border-bottom:1px solid var(--line-2,#EFEFEF);vertical-align:middle}
	.tdt-tools-search{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}
	.tdt-tools-search input,.tdt-tools-search select{padding:9px 12px;border:1px solid var(--control-line,#8A8A94);border-radius:8px;font-size:14px;background:var(--paper,#fff);color:var(--ink,#171717)}
	.tdt-skel{border-radius:8px;background:linear-gradient(90deg,var(--wash,#FAFAFB) 25%,var(--line-2,#EFEFEF) 50%,var(--wash,#FAFAFB) 75%);background-size:200% 100%;animation:tdt-sh 1.2s infinite;min-height:18px}
	@keyframes tdt-sh{to{background-position:-200% 0}}
	@media (max-width:640px){.tdt-table thead{display:none}.tdt-table tr{display:block;border:1px solid var(--line,#E6E6E6);border-radius:12px;margin-bottom:10px;padding:8px}.tdt-table td{display:flex;justify-content:space-between;border:0;padding:6px 4px}.tdt-table td::before{content:attr(data-l);font-weight:600;color:var(--sub,#71717A);margin-right:12px}}
	</style>
	<script>
	(function(){
		var API = '/wp-json/tdt/acct/v1', V3 = '/wp-json/tdt/v3';
		function esc(s){var d=document.createElement('div');d.textContent=(s==null?'':s);return d.innerHTML;}
		function upgradeHeader(me){
			document.documentElement.classList.toggle('tdt-is-in', !!(me && me.signed_in));
			if(!me || !me.signed_in) return;
			var links = Array.prototype.slice.call(document.querySelectorAll('a[href*="/account"],a[href*="/manage-listing"]'));
			if(!links.length) return;
			var first = links[0];
			if(first.closest('[data-tdt-profile]')) return;
			var wrap = document.createElement('span');
			wrap.setAttribute('data-tdt-profile','');
			wrap.className = 'tdt-profile';
			wrap.innerHTML = '<button aria-haspopup="true" aria-expanded="false" aria-label="Your account"><span class="tdt-avatar">'+esc(me.initials)+'</span><span>'+esc(me.name)+'</span></button>'
				+ '<span class="tdt-menu" hidden><a href="/account/">Dashboard</a><a href="/account/?tab=tools">My Tools</a><a href="/account/?tab=requests">Requests</a><a href="/account/?tab=notifications">Notifications'+(me.unread? ' ('+me.unread+')':'')+'</a><a href="/account/?tab=settings">Settings</a><a href="#" data-tdt-logout>Log out</a></span>';
			first.parentNode.insertBefore(wrap, first);
			links.forEach(function(a){ a.setAttribute('data-tdt-signin',''); a.style.display='none'; });
			var btn = wrap.querySelector('button'), menu = wrap.querySelector('.tdt-menu');
			function close(){ menu.hidden = true; btn.setAttribute('aria-expanded','false'); }
			btn.addEventListener('click', function(){ menu.hidden = !menu.hidden; btn.setAttribute('aria-expanded', String(!menu.hidden)); });
			document.addEventListener('click', function(e){ if(!wrap.contains(e.target)) close(); });
			document.addEventListener('keydown', function(e){ if(e.key==='Escape') close(); });
			var bell = document.createElement('button');
			bell.className = 'tdt-bell'; bell.setAttribute('aria-label','Notifications'+(me.unread? ', '+me.unread+' unread':''));
			bell.innerHTML = '&#128276;'+(me.unread? '<span class="tdt-count">'+me.unread+'</span>':'');
			bell.addEventListener('click', function(){ window.location.href='/account/?tab=notifications'; });
			wrap.parentNode.insertBefore(bell, wrap.nextSibling);
			var out = wrap.querySelector('[data-tdt-logout]');
			out.addEventListener('click', function(e){ e.preventDefault();
				fetch(V3 + '/auth/logout', {method:'POST', credentials:'same-origin'}).then(function(){
					try{document.cookie='tdt_acct=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';}catch(err){}
					window.location.href='/';
				});
			});
		}
		fetch(API + '/me', {credentials:'same-origin'}).then(function(r){return r.json();}).then(upgradeHeader).catch(function(){});
		/* Account hub app mount. */
		var root = document.querySelector('[data-tdt-hub]');
		if(!root) return;
		var tab = root.getAttribute('data-tab') || 'dashboard';
		var mount = root.querySelector('[data-tdt-hub-app]') || root;
		root = mount;
		function setHtml(h){ mount.innerHTML = h; }
		function api(path, opts){
			opts = opts || {}; opts.credentials = 'same-origin';
			opts.headers = opts.headers || {};
			if(window.TDT_ACCT_NONCE) opts.headers['X-WP-Nonce'] = window.TDT_ACCT_NONCE;
			return fetch(API + path, opts).then(function(r){return r.json();});
		}
		function skel(n){ var h=''; for(var i=0;i<(n||3);i++) h+='<div class="tdt-skel" style="margin:8px 0">&nbsp;</div>'; return h; }
		function badge(t, c){ return '<span class="tdt-badge '+esc(c||'')+'">'+esc(t)+'</span>'; }
		function emptyState(t, b, cta, href){
			return '<div class="tdt-card" role="status"><p><strong>'+esc(t)+'</strong></p><p style="color:var(--sub)">'+esc(b)+'</p><p><a class="tdt-btn" href="'+esc(href)+'">'+esc(cta)+'</a></p></div>';
		}
		function errBox(msg){ return '<div class="tdt-card" role="alert"><p><strong>Something did not load</strong></p><p>'+esc(msg||'Please reload the page.')+'</p></div>'; }
		var views = {
			dashboard: function(){
				root.innerHTML = '<div aria-live="polite">'+skel(4)+'</div>';
				Promise.all([api('/me'), api('/activity')]).then(function(res){
					var me = res[0]||{}, feed = (res[1]&&res[1].items)||[];
					if(!me.signed_in){ root.innerHTML = emptyState('Sign in to see your dashboard','Your tools, requests and notifications live here.','Sign in','/account/'); return; }
					window.TDT_ACCT_NONCE = me.nonce;
					var c = me.counts||{};
					var h = '<h2>Welcome back, '+esc(me.name)+'</h2>'
						+ '<div class="tdt-cards" role="list">'
						+ '<div class="tdt-card" role="listitem"><strong>'+(c.tools||0)+'</strong><span>Tools submitted</span></div>'
						+ '<div class="tdt-card" role="listitem"><strong>'+(c.pending||0)+'</strong><span>Pending requests</span></div>'
						+ '<div class="tdt-card" role="listitem"><strong>'+(c.approved||0)+'</strong><span>Approved</span></div>'
						+ '<div class="tdt-card" role="listitem"><strong>'+(c.rejected||0)+'</strong><span>Rejected / needs changes</span></div></div>'
						+ '<div class="tdt-row"><a class="tdt-btn" href="/submit-tool/">Submit a tool</a><a class="tdt-btn tdt-btn--ghost" href="/account/?tab=requests&new=claim">Claim a tool</a><a class="tdt-btn tdt-btn--ghost" href="/account/?tab=requests&new=edit">Request an edit</a></div>'
						+ '<h3>Recent activity</h3><div>'+ (feed.length? feed.map(function(f){ return '<div class="tdt-card" style="margin-bottom:8px"><a href="'+esc(f.link||'#')+'">'+esc(f.text)+'</a><br><small style="color:var(--faint)">'+esc(f.at||'')+'</small></div>'; }).join('') : '<p style="color:var(--sub)">Nothing yet — submit your first tool to get started.</p>') + '</div>';
					root.innerHTML = h;
				}).catch(function(){ root.innerHTML = errBox(); });
			},
			tools: function(){
				root.innerHTML = '<div class="tdt-tools-search"><input id="tq" type="search" placeholder="Search your tools…" aria-label="Search your tools"><select id="tstatus" aria-label="Filter by status"><option value="">All statuses</option><option value="pending">Pending review</option><option value="approved">Approved / published</option><option value="rejected">Rejected / needs changes</option></select></div><div id="tlist" aria-live="polite">'+skel(5)+'</div>';
				var q = document.getElementById('tq'), s = document.getElementById('tstatus'), list = document.getElementById('tlist'), t;
				function load(){
					api('/tools?q='+encodeURIComponent(q.value)+'&status='+encodeURIComponent(s.value)).then(function(d){
						var items = (d&&d.items)||[];
						if(!items.length){ list.innerHTML = emptyState('No tools yet','Submit your first tool — it takes about two minutes.','Submit your first tool','/submit-tool/'); return; }
						var h = '<table class="tdt-table"><thead><tr><th>Tool</th><th>Category</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
						items.forEach(function(r){
							h += '<tr><td data-l="Tool"><strong>'+esc(r.name)+'</strong><br><small>'+esc(r.host||'')+'</small></td><td data-l="Category">'+esc(r.category||'—')+'</td><td data-l="Date">'+esc(r.date||'')+'</td><td data-l="Status">'+badge(r.status, r.status_class)+'</td><td data-l="Actions">'
								+ (r.link? '<a href="'+esc(r.link)+'">View</a> · ':'')
								+ '<a href="/account/?tab=requests&new=edit&tool='+r.tool_id+'">Request edit</a>'
								+ ('pending'===r.state&&'submission'===r.source? ' · <a href="#" data-wd="'+r.id+'">Withdraw</a>':'') + '</td></tr>';
						});
						list.innerHTML = h + '</tbody></table>';
						list.querySelectorAll('[data-wd]').forEach(function(a){ a.addEventListener('click', function(e){ e.preventDefault();
							if(!confirm('Withdraw this submission?')) return;
							fetch(API+'/withdraw',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({id:a.getAttribute('data-wd')})}).then(function(){load();});
						});});
					}).catch(function(){ list.innerHTML = errBox(); });
				}
				q.addEventListener('input', function(){ clearTimeout(t); t=setTimeout(load, 250); });
				s.addEventListener('change', load);
				api('/me').then(function(me){ window.TDT_ACCT_NONCE = me.nonce; load(); });
			},
			requests: function(){
				root.innerHTML = '<div class="tdt-row"><a class="tdt-btn tdt-btn--ghost" href="/account/?tab=requests&new=edit">Request an edit</a><a class="tdt-btn tdt-btn--ghost" href="/account/?tab=requests&new=claim">Claim this tool</a></div><div id="rlist" aria-live="polite">'+skel(4)+'</div><div id="rform"></div>';
				var list = document.getElementById('rlist'), form = document.getElementById('rform');
				function statusBadge(st){
					var map = {pending:'st-pending', in_review:'st-review', approved:'st-live', rejected:'st-rejected', info_needed:'st-changes', cancelled:'st-cancelled'};
					var labels = {pending:'Pending', in_review:'In review', approved:'Approved', rejected:'Rejected', info_needed:'Info needed', cancelled:'Cancelled'};
					return badge(labels[st]||st, map[st]||'');
				}
				function load(){
					api('/requests').then(function(d){
						var items = (d&&d.items)||[];
						if(!items.length){ list.innerHTML = emptyState('No requests yet','Edits, claims and submissions will all appear here with their status.','Submit a tool','/submit-tool/'); return; }
						list.innerHTML = items.map(function(r){
							var tl = (r.history||[]).map(function(h){ return '<li>'+esc(h.at)+' — '+esc(h.to)+(h.note? ' — '+esc(h.note):'')+'</li>'; }).join('');
							return '<div class="tdt-card" style="margin-bottom:10px"><p><strong>'+esc(r.title)+'</strong> '+statusBadge(r.status)+'</p>'
								+ '<p><small>'+esc(r.type)+' · '+esc(r.date)+'</small></p>'
								+ (r.feedback? '<p>'+esc(r.feedback)+'</p>':'')
								+ (tl? '<details><summary>Status timeline</summary><ul>'+tl+'</ul></details>':'')
								+ ((r.status==='pending'||r.status==='info_needed')? '<p><a href="#" data-cancel="'+r.id+'">Cancel request</a></p>':'')
								+ (r.status==='info_needed'? '<form data-resp="'+r.id+'"><input name="message" required placeholder="Your reply…" aria-label="Reply with the requested info" style="width:70%;padding:8px;border:1px solid var(--control-line);border-radius:8px"><button class="tdt-btn" type="submit">Send</button></form>':'')
								+ '</div>';
						}).join('');
						list.querySelectorAll('[data-cancel]').forEach(function(a){ a.addEventListener('click', function(e){ e.preventDefault();
							fetch(API+'/requests/cancel',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({id:a.getAttribute('data-cancel')})}).then(function(){load();});
						});});
						list.querySelectorAll('[data-resp]').forEach(function(f){ f.addEventListener('submit', function(e){ e.preventDefault();
							var msg = f.message.value;
							fetch(API+'/requests/respond',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({id:f.getAttribute('data-resp'),message:msg})}).then(function(){load();});
						});});
					}).catch(function(){ list.innerHTML = errBox(); });
				}
				api('/me').then(function(me){ window.TDT_ACCT_NONCE = me.nonce; load(); });
				var params = new URLSearchParams(window.location.search);
				if(params.get('new')){
					var kind = params.get('new'), tool = params.get('tool')||'';
					form.innerHTML = '<div class="tdt-card"><h3>'+(kind==='claim'?'Claim this tool':'Request an edit')+'</h3>'
						+ '<form id="newreq"><input id="ntool" type="number" min="1" placeholder="Tool ID (from the tool page)" value="'+esc(tool)+'" aria-label="Tool ID" style="padding:8px;border:1px solid var(--control-line);border-radius:8px;width:100%;margin-bottom:8px">'
						+ '<textarea id="nnote" placeholder="What should change, and why? (or proof of ownership for claims)" aria-label="Details" style="width:100%;min-height:90px;padding:8px;border:1px solid var(--control-line);border-radius:8px"></textarea>'
						+ '<p><button class="tdt-btn" type="submit">Send request</button></p><p id="nmsg" role="status"></p></form></div>';
					document.getElementById('newreq').addEventListener('submit', function(e){ e.preventDefault();
						var m = document.getElementById('nmsg'); m.textContent = 'Sending…';
						fetch(API+'/requests/create',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({type:kind==='claim'?'claim':'edit',tool_id:document.getElementById('ntool').value,note:document.getElementById('nnote').value})})
						.then(function(r){return r.json();}).then(function(d){ m.textContent = d.ok? 'Received — track it on this page.' : ('Could not send: '+(d.message||'error')); load(); });
					});
				}
			},
			notifications: function(){
				root.innerHTML = '<div class="tdt-row"><button class="tdt-btn tdt-btn--ghost" id="markall">Mark all as read</button></div><div id="nlist" aria-live="polite">'+skel(4)+'</div>';
				function load(){
					api('/notifications').then(function(d){
						var items = (d&&d.items)||[];
						document.getElementById('nlist').innerHTML = items.length? items.map(function(n){
							return '<div class="tdt-card" style="margin-bottom:8px;'+(n.read?'opacity:.7':'')+'"><strong>'+esc(n.title)+'</strong><p>'+esc(n.body)+'</p><p><small>'+esc(n.at)+'</small> '+(n.link? '<a href="'+esc(n.link)+'">Open</a> ':'')+(n.read?'':' · <a href="#" data-read="'+esc(n.id)+'">Mark as read</a>')+'</p></div>';
						}).join('') : emptyState('All caught up','Approvals, rejections and info requests will appear here.','Back to dashboard','/account/');
						document.querySelectorAll('[data-read]').forEach(function(a){ a.addEventListener('click', function(e){ e.preventDefault();
							fetch(API+'/notifications/read',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({id:a.getAttribute('data-read')})}).then(function(){load();});
						});});
					}).catch(function(){ document.getElementById('nlist').innerHTML = errBox(); });
				}
				api('/me').then(function(me){ window.TDT_ACCT_NONCE = me.nonce;
					document.getElementById('markall').addEventListener('click', function(){
						fetch(API+'/notifications/read',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({id:'all'})}).then(function(){load();});
					});
					load();
				});
			},
			settings: function(){
				root.innerHTML = '<div aria-live="polite">'+skel(3)+'</div>';
				api('/me').then(function(me){
					window.TDT_ACCT_NONCE = me.nonce;
					root.innerHTML = '<div class="tdt-card"><h3>Settings</h3><form id="sform">'
						+ '<p><label>Display name<br><input id="sname" value="'+esc(me.name||'')+'" style="padding:8px;border:1px solid var(--control-line);border-radius:8px;width:100%"></label></p>'
						+ '<p><label><input id="semail" type="checkbox" '+(me.email_notif?'checked':'')+'> Email me when a request changes status</label></p>'
						+ '<p><button class="tdt-btn" type="submit">Save</button> <span id="smsg" role="status"></span></p></form>'
						+ '<p><a href="#" id="slogout">Log out</a></p></div>';
					document.getElementById('sform').addEventListener('submit', function(e){ e.preventDefault();
						fetch(API+'/settings',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':window.TDT_ACCT_NONCE},body:JSON.stringify({name:document.getElementById('sname').value,email_notif:document.getElementById('semail').checked?1:0})})
						.then(function(){ document.getElementById('smsg').textContent = 'Saved.'; });
					});
					document.getElementById('slogout').addEventListener('click', function(e){ e.preventDefault();
						fetch(V3+'/auth/logout',{method:'POST',credentials:'same-origin'}).then(function(){ try{document.cookie='tdt_acct=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';}catch(err){} window.location.href='/'; });
					});
				}).catch(function(){ root.innerHTML = errBox(); });
			}
		};
		(views[tab] || views.dashboard)();
	})();
	</script>
	<?php
} );

/* ============================================================ shortcode === */

add_shortcode( 'tdt_account_hub', function () {
	tdt_acct_nocache();
	$tab = sanitize_key( $_GET['tab'] ?? 'dashboard' );
	if ( ! in_array( $tab, array( 'dashboard', 'tools', 'requests', 'notifications', 'settings' ), true ) ) { $tab = 'dashboard'; }
	ob_start();
	?>
	<div class="tdt-account-hub" data-tdt-hub data-tab="<?php echo esc_attr( $tab ); ?>">
		<nav aria-label="Account" class="tdt-row" style="margin-top:0">
			<a class="tdt-btn<?php echo 'dashboard' === $tab ? '' : ' tdt-btn--ghost'; ?>" href="/account/" aria-current="<?php echo 'dashboard' === $tab ? 'page' : 'false'; ?>">Dashboard</a>
			<a class="tdt-btn<?php echo 'tools' === $tab ? '' : ' tdt-btn--ghost'; ?>" href="/account/?tab=tools">My Tools</a>
			<a class="tdt-btn<?php echo 'requests' === $tab ? '' : ' tdt-btn--ghost'; ?>" href="/account/?tab=requests">Requests</a>
			<a class="tdt-btn<?php echo 'notifications' === $tab ? '' : ' tdt-btn--ghost'; ?>" href="/account/?tab=notifications">Notifications</a>
			<a class="tdt-btn<?php echo 'settings' === $tab ? '' : ' tdt-btn--ghost'; ?>" href="/account/?tab=settings">Settings</a>
		</nav>
		<div data-tdt-hub-app aria-live="polite">
			<div class="tdt-skel">&nbsp;</div><div class="tdt-skel">&nbsp;</div><div class="tdt-skel">&nbsp;</div>
		</div>
	</div>
	<?php
	/* Move the app mount into the JS hook: the static shell above is what
	   caches and crawlers see; the footer script hydrates [data-tdt-hub]. */
	return ob_get_clean();
} );
