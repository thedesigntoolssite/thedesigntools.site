/**
 * Design Tools Requests — a live developer opportunity board.
 *
 * Designers submit a problem, a proposed solution, the software it affects and
 * references. The community votes and comments; developers with a verified
 * profile declare a commitment (Interested / Investigating / Building / Shipped)
 * and post project updates. Everything is ranked by an opportunity score and
 * exposed as public JSON for developers and AI agents.
 *
 * Inspired by remade.wiki's request flow, but the data model, copy and design
 * are original. A request is a wish, not a promise that anyone will build it.
 *
 * Self-contained Code Snippet (body only — Code Snippets adds the PHP open tag).
 * Deploy: python3 scripts-wp/deploy_new_snippet.py \
 *           --name "Design Tools Requests" --file scripts-wp/snippet_requests.php \
 *           --scope global --probe /design-tools-requests/
 *
 * Safety / conventions inherited from this repository:
 *  - No WordPress user is created and no capability is granted to visitors.
 *    Developer profiles are private CPTs, not user accounts. Verified
 *    developers get an HMAC-signed, HttpOnly cookie — never wp-admin access.
 *    (See .cursor/rules/customer-account-security.mdc and AGENTS.md.)
 *  - All public writes are origin-checked, honeypotted, rate limited and
 *    server-side validated. Page-embedded nonces are deliberately NOT used:
 *    LiteSpeed caches pages for days, so a baked nonce goes stale. A short-lived
 *    HMAC token is minted by an uncached REST round trip instead (bug-report
 *    pattern). Votes rely on a per-connection HMAC identity, dedup and rate
 *    limits; a vote has no privilege payoff.
 *  - Admin actions are manage_options + a per-record nonce, idempotent.
 *  - Markup comes from a shortcode; CSS is printed in wp_head and JS in
 *    wp_footer — never a <script> inside shortcode output (gotcha 1).
 *  - Every custom table query is prepared; every value is escaped on output.
 *  - Deactivating this snippet removes the board; existing data stays in the
 *    database and can be restored by reactivating it.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_REQ_CPT' ) )      { define( 'TDT_REQ_CPT', 'tdt_request' ); }
if ( ! defined( 'TDT_REQ_DEV_CPT' ) )   { define( 'TDT_REQ_DEV_CPT', 'tdt_request_dev' ); }
if ( ! defined( 'TDT_REQ_OPT' ) )       { define( 'TDT_REQ_OPT', 'tdt_requests_settings' ); }
if ( ! defined( 'TDT_REQ_DB_VER' ) )    { define( 'TDT_REQ_DB_VER', 'tdt_requests_db_version' ); }
if ( ! defined( 'TDT_REQ_DB_TARGET' ) ) { define( 'TDT_REQ_DB_TARGET', '1' ); }
if ( ! defined( 'TDT_REQ_COOKIE' ) )    { define( 'TDT_REQ_COOKIE', 'tdt_req_dev' ); }
if ( ! defined( 'TDT_REQ_TOK_TTL' ) )   { define( 'TDT_REQ_TOK_TTL', 600 ); }
if ( ! defined( 'TDT_REQ_SESSION_DAYS' ) ) { define( 'TDT_REQ_SESSION_DAYS', 30 ); }

/* ============================================================== settings == */

function tdt_req_defaults() {
	return array(
		'enabled'      => 1,
		'page_id'      => 0,
		'auto_publish' => 1, // low-risk requests appear immediately; others queue
		'vote_limit'   => 40, // votes per connection per hour
		'write_limit'  => 8,  // submissions/comments per connection per hour
		'show_scores'  => 1,  // publish the opportunity score on cards
		'from_email'   => 'hello@thedesigntools.site',
	);
}

function tdt_req_cfg() {
	$in = get_option( TDT_REQ_OPT, array() );
	$c  = array_merge( tdt_req_defaults(), is_array( $in ) ? $in : array() );
	foreach ( array( 'enabled', 'auto_publish', 'show_scores' ) as $k ) { $c[ $k ] = (int) ! empty( $c[ $k ] ); }
	foreach ( array( 'page_id', 'vote_limit', 'write_limit' ) as $k )   { $c[ $k ] = max( 0, (int) $c[ $k ] ); }
	$c['vote_limit']  = max( 1, min( 500, $c['vote_limit'] ) );
	$c['write_limit'] = max( 1, min( 100, $c['write_limit'] ) );
	return apply_filters( 'tdt_req_cfg', $c );
}

/** Board URL — the page is auto-created once, but the fallback is stable. */
function tdt_req_board_url( $args = array() ) {
	$pid = (int) tdt_req_cfg()['page_id'];
	$url = $pid && 'publish' === get_post_status( $pid ) ? get_permalink( $pid ) : home_url( '/design-tools-requests/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/** wp_head runs BEFORE the_content, so the shortcode flag is not set yet. */
function tdt_req_is_board_page() {
	if ( ! empty( $GLOBALS['tdt_req_board_shown'] ) ) { return true; }
	if ( function_exists( 'is_page' ) && is_page( 'design-tools-requests' ) ) { return true; }
	$pid = (int) tdt_req_cfg()['page_id'];
	return $pid && function_exists( 'is_page' ) && is_page( $pid );
}

function tdt_req_nocache() {
	if ( function_exists( 'litespeed_control_set_nocache' ) || did_action( 'litespeed_control_set_nocache' ) ) {
		do_action( 'litespeed_control_set_nocache', 'tdt requests, live' );
	}
	nocache_headers();
}

function tdt_req_from_email() {
	$email = sanitize_email( (string) tdt_req_cfg()['from_email'] );
	return is_email( $email ) ? $email : 'hello@thedesigntools.site';
}

function tdt_req_send( $to, $subject, $body ) {
	if ( function_exists( 'tdt_sub_send' ) ) {
		$via = tdt_sub_send( $to, $subject, $body, tdt_req_from_email() );
		if ( $via ) { return (string) $via; }
	}
	return wp_mail( $to, $subject, $body, array( 'From: The Design Tools <' . tdt_req_from_email() . '>', 'Reply-To: ' . tdt_req_from_email() ) ) ? 'wp_mail' : '';
}

/* ============================================================== database == */

function tdt_req_tables() {
	global $wpdb;
	return array(
		'votes'   => $wpdb->prefix . 'tdt_req_votes',
		'comments'=> $wpdb->prefix . 'tdt_req_comments',
		'commits' => $wpdb->prefix . 'tdt_req_commits',
		'updates' => $wpdb->prefix . 'tdt_req_updates',
	);
}

/** Schema migration. dbDelta is additive and safe to run on every version bump. */
function tdt_req_migrate() {
	if ( (string) get_option( TDT_REQ_DB_VER, '' ) === TDT_REQ_DB_TARGET ) { return; }
	if ( ! function_exists( 'dbDelta' ) ) {
		if ( defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/upgrade.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		if ( ! function_exists( 'dbDelta' ) ) { return; }
	}
	global $wpdb;
	$t = tdt_req_tables();
	$charset = $wpdb->get_charset_collate();
	$sql = "CREATE TABLE {$t['votes']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		request_id bigint(20) unsigned NOT NULL,
		voter varchar(64) NOT NULL,
		created datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY request_voter (request_id, voter),
		KEY request_id (request_id)
	) $charset;
	CREATE TABLE {$t['comments']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		request_id bigint(20) unsigned NOT NULL,
		parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
		author_name varchar(120) NOT NULL DEFAULT '',
		author_email varchar(190) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		body text NOT NULL,
		state varchar(20) NOT NULL DEFAULT 'approved',
		flags varchar(255) NOT NULL DEFAULT '',
		created datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY request_state (request_id, state)
	) $charset;
	CREATE TABLE {$t['commits']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		request_id bigint(20) unsigned NOT NULL,
		dev_id bigint(20) unsigned NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'interested',
		repo_url varchar(500) NOT NULL DEFAULT '',
		note text NOT NULL,
		created datetime NOT NULL,
		updated datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY request_dev (request_id, dev_id),
		KEY request_id (request_id)
	) $charset;
	CREATE TABLE {$t['updates']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		commit_id bigint(20) unsigned NOT NULL,
		request_id bigint(20) unsigned NOT NULL,
		dev_id bigint(20) unsigned NOT NULL,
		body text NOT NULL,
		url varchar(500) NOT NULL DEFAULT '',
		created datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY request_id (request_id)
	) $charset;";
	dbDelta( $sql );
	update_option( TDT_REQ_DB_VER, TDT_REQ_DB_TARGET, false );
}

add_action( 'init', 'tdt_req_migrate', 1 );
add_action( 'admin_init', 'tdt_req_migrate', 1 );

/* ================================================================== CPTs == */

add_action( 'init', function () {
	register_post_type( TDT_REQ_CPT, array(
		'labels' => array(
			'name' => 'Design Requests', 'singular_name' => 'Request',
			'menu_name' => 'Design Requests', 'all_items' => 'All requests',
			'edit_item' => 'Review request', 'add_new' => 'Add New',
			'not_found' => 'No requests yet.',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-lightbulb',
		'menu_position'       => 26,
		'capability_type'     => 'post',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
		'supports'            => array( 'title', 'editor' ),
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
	) );
	register_post_type( TDT_REQ_DEV_CPT, array(
		'labels' => array(
			'name' => 'Request Developers', 'singular_name' => 'Developer',
			'menu_name' => 'Request Developers', 'all_items' => 'Developers',
			'edit_item' => 'Review developer',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-groups',
		'menu_position'       => 27,
		'capability_type'     => 'post',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
		'supports'            => array( 'title' ),
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
	) );
} );

/** Auto-create the public board page exactly once. wp_loaded, not init. */
add_action( 'wp_loaded', function () {
	if ( ! empty( tdt_req_cfg()['page_id'] ) || get_option( 'tdt_req_page_v1' ) ) { return; }
	update_option( 'tdt_req_page_v1', 1, false );
	$existing = get_posts( array(
		'post_type' => 'page', 'post_status' => 'any', 'name' => 'design-tools-requests',
		'posts_per_page' => 1, 'fields' => 'ids',
	) );
	if ( $existing ) {
		update_option( TDT_REQ_OPT, array_merge( tdt_req_cfg(), array( 'page_id' => (int) $existing[0] ) ), false );
		return;
	}
	$id = wp_insert_post( array(
		'post_type' => 'page', 'post_status' => 'publish',
		'post_title' => 'Design Tools Requests', 'post_name' => 'design-tools-requests',
		'post_content' => "A live board of what designers actually need built.\n\n"
			. "Describe a problem, propose a solution, and vote for what matters to you. A request is a wish, not a promise that it will be built — but when developers see validated demand, they can declare what they are building.\n\n"
			. "[tdt_requests_board]",
	), true );
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( TDT_REQ_OPT, array_merge( tdt_req_cfg(), array( 'page_id' => (int) $id ) ), false );
	}
} );

/* ============================================================== helpers === */

function tdt_req_states() {
	return array(
		'approved' => 'Open',
		'building' => 'In progress',
		'shipped'  => 'Shipped',
		'pending'  => 'Needs review',
		'rejected' => 'Declined',
	);
}

function tdt_req_commit_statuses() {
	return array(
		'interested'    => 'Interested',
		'investigating' => 'Investigating',
		'building'      => 'Building',
		'shipped'       => 'Shipped',
	);
}

function tdt_req_categories() {
	$out = array();
	if ( taxonomy_exists( 'tool_category' ) ) {
		$terms = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'name' ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			foreach ( $terms as $term ) { $out[ $term->slug ] = $term->name; }
			return $out;
		}
	}
	$fallback = array( 'ui-ux' => 'UI/UX', 'graphic-design' => 'Graphic design', 'web-design' => 'Web design', 'motion' => 'Motion & 3D', 'ai-design' => 'AI design', 'productivity' => 'Productivity', 'other' => 'Other' );
	return apply_filters( 'tdt_req_categories', $fallback );
}

function tdt_req_ip() {
	return function_exists( 'tdt_client_ip' )
		? tdt_client_ip()
		: sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
}

/** No raw IP is ever stored. One identity per connection, stable across pages. */
function tdt_req_voter_key() {
	$uid = get_current_user_id();
	$seed = tdt_req_ip() . '|' . ( $uid ? 'u' . $uid : 'anon' );
	return substr( hash_hmac( 'sha256', $seed, wp_salt( 'auth' ) ), 0, 32 );
}

function tdt_req_origin_ok() {
	$site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$fetch = strtolower( (string) ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '' ) );
	if ( '' !== $fetch && 'same-origin' !== $fetch ) { return false; }
	$origin = (string) ( $_SERVER['HTTP_ORIGIN'] ?? '' );
	if ( '' !== $origin ) {
		$host = (string) wp_parse_url( $origin, PHP_URL_HOST );
		if ( ! $host || 0 !== strcasecmp( $host, $site_host ) ) { return false; }
	}
	return true;
}

function tdt_req_rate_ok( $bucket, $max, $window ) {
	if ( function_exists( 'tdt_rate_limit_ok' ) ) {
		return (bool) tdt_rate_limit_ok( 'req_' . $bucket, $max, $window );
	}
	$key = 'tdt_req_rl_' . md5( $bucket . '|' . tdt_req_voter_key() );
	$n = (int) get_transient( $key );
	if ( $n >= $max ) { return false; }
	set_transient( $key, $n + 1, $window );
	return true;
}

function tdt_req_json_only() {
	$ct = strtolower( (string) ( $_SERVER['CONTENT_TYPE'] ?? '' ) );
	return false !== strpos( $ct, 'application/json' );
}

/* --- one-time write token (minted uncached, never baked into a cached page) - */

function tdt_req_token_mac( $nonce, $iat ) {
	return hash_hmac( 'sha256', $nonce . '|' . $iat . '|' . tdt_req_voter_key(), wp_salt( 'auth' ) );
}

/** A fresh single-use write token (minted by an uncached REST round trip). */
function tdt_req_token_new() {
	$nonce = bin2hex( random_bytes( 8 ) );
	$iat   = (string) time();
	return $nonce . '.' . $iat . '.' . tdt_req_token_mac( $nonce, $iat );
}

function tdt_req_token_check( $raw ) {
	$raw = sanitize_text_field( (string) $raw );
	if ( ! preg_match( '#^([a-f0-9]{16})\.([0-9]{10})\.([a-f0-9]{64})$#', $raw, $m ) ) { return false; }
	if ( ! hash_equals( tdt_req_token_mac( $m[1], $m[2] ), $m[3] ) ) { return false; }
	$age = time() - (int) $m[2];
	if ( $age < -5 || $age > TDT_REQ_TOK_TTL ) { return false; }
	$used = 'tdt_req_tok_' . md5( $raw );
	if ( get_transient( $used ) ) { return false; }
	set_transient( $used, 1, TDT_REQ_TOK_TTL );
	return true;
}

/* --- developer session cookie (never a WordPress login / admin capability) -- */

function tdt_req_dev_cookie_make( $dev_id ) {
	$exp = time() + ( TDT_REQ_SESSION_DAYS * DAY_IN_SECONDS );
	return (int) $dev_id . '.' . $exp . '.' . hash_hmac( 'sha256', (int) $dev_id . '|' . $exp, wp_salt( 'auth' ) );
}

function tdt_req_dev_from_cookie() {
	$raw = sanitize_text_field( wp_unslash( $_COOKIE[ TDT_REQ_COOKIE ] ?? '' ) );
	if ( ! preg_match( '#^(\d+)\.(\d{10})\.([a-f0-9]{64})$#', $raw, $m ) ) { return 0; }
	if ( (int) $m[2] < time() ) { return 0; }
	if ( ! hash_equals( hash_hmac( 'sha256', $m[1] . '|' . $m[2], wp_salt( 'auth' ) ), $m[3] ) ) { return 0; }
	$dev = get_post( (int) $m[1] );
	if ( ! $dev || TDT_REQ_DEV_CPT !== $dev->post_type ) { return 0; }
	if ( 'verified' !== (string) get_post_meta( $dev->ID, '_tdt_dev_state', true ) ) { return 0; }
	return (int) $dev->ID;
}

function tdt_req_dev_set_cookie( $dev_id ) {
	$value = tdt_req_dev_cookie_make( $dev_id );
	if ( headers_sent() ) { return false; }
	setcookie( TDT_REQ_COOKIE, $value, array(
		'expires'  => time() + ( TDT_REQ_SESSION_DAYS * DAY_IN_SECONDS ),
		'path'     => '/',
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	) );
	$_COOKIE[ TDT_REQ_COOKIE ] = $value;
	return true;
}

function tdt_req_dev_public( $id ) {
	$id = (int) $id;
	return array(
		'id'     => $id,
		'name'   => (string) get_post_meta( $id, '_tdt_dev_name', true ),
		'github' => (string) get_post_meta( $id, '_tdt_dev_github', true ),
		'bio'    => (string) get_post_meta( $id, '_tdt_dev_bio', true ),
		'skills' => (string) get_post_meta( $id, '_tdt_dev_skills', true ),
	);
}

/* --- validation & duplicate detection ------------------------------------ */

function tdt_req_clean_url( $raw ) {
	$url = esc_url_raw( trim( (string) $raw ) );
	if ( ! $url ) { return ''; }
	$host = wp_parse_url( $url, PHP_URL_HOST );
	$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
	if ( ! $host || false === strpos( (string) $host, '.' ) || ! in_array( $scheme, array( 'http', 'https' ), true ) ) { return ''; }
	return $url;
}

function tdt_req_normalize( $s ) {
	$s = strtolower( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) );
	$s = preg_replace( '/[^a-z0-9]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

function tdt_req_similarity( $a, $b ) {
	$a = tdt_req_normalize( $a ); $b = tdt_req_normalize( $b );
	if ( '' === $a || '' === $b ) { return 0; }
	if ( $a === $b ) { return 100; }
	$pct = 0; similar_text( $a, $b, $pct );
	$ta = array_filter( explode( ' ', $a ), 'strlen' );
	$tb = array_filter( explode( ' ', $b ), 'strlen' );
	$inter = count( array_intersect( $ta, $tb ) );
	$union = count( array_unique( array_merge( $ta, $tb ) ) );
	$jaccard = $union ? ( 100 * $inter / $union ) : 0;
	return (int) round( max( $pct, $jaccard ) );
}

/** Candidate duplicates: existing requests plus (when available) live tools. */
function tdt_req_duplicates( $title, $refs = array(), $limit = 4 ) {
	$out = array();
	$ids = get_posts( array(
		'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => 150, 'fields' => 'ids',
	) );
	foreach ( (array) $ids as $id ) {
		$score = tdt_req_similarity( $title, get_the_title( $id ) );
		if ( $score >= 80 ) {
			$out[] = array( 'id' => (int) $id, 'title' => get_the_title( $id ), 'score' => $score );
		}
	}
	usort( $out, function ( $a, $b ) { return $b['score'] - $a['score']; } );
	// A request for a tool already in the directory is not a new opportunity.
	if ( function_exists( 'tdt_subx_find_tools' ) ) {
		$tools = tdt_subx_find_tools( $title, ( is_array( $refs ) && $refs ) ? $refs[0] : '', 3 );
		foreach ( (array) $tools as $t ) {
			$name = is_array( $t ) ? ( $t['title'] ?? '' ) : (string) $t;
			$out[] = array( 'id' => 0, 'title' => $name, 'score' => 100, 'listed' => true );
		}
	}
	return array_slice( $out, 0, max( 1, (int) $limit ) );
}

function tdt_req_validate( $in ) {
	$in = is_array( $in ) ? $in : array();
	$errors = array();
	$title = sanitize_text_field( (string) ( $in['title'] ?? '' ) );
	$problem = sanitize_textarea_field( (string) ( $in['problem'] ?? '' ) );
	$solution = sanitize_textarea_field( (string) ( $in['solution'] ?? '' ) );
	$category = sanitize_key( (string) ( $in['category'] ?? '' ) );
	$software = array();
	foreach ( (array) ( $in['software'] ?? array() ) as $s ) {
		$s = sanitize_text_field( (string) $s );
		if ( '' !== $s && strlen( $s ) <= 120 ) { $software[] = $s; }
	}
	$software = array_values( array_unique( array_slice( $software, 0, 8 ) ) );
	$refs = array();
	foreach ( (array) ( $in['references'] ?? array() ) as $r ) {
		$u = tdt_req_clean_url( $r );
		if ( $u ) { $refs[] = $u; }
	}
	$refs = array_values( array_unique( array_slice( $refs, 0, 6 ) ) );
	$references = $refs; // public field name used by the REST payload and storage
	$name  = sanitize_text_field( (string) ( $in['name'] ?? '' ) );
	$email = sanitize_email( (string) ( $in['email'] ?? '' ) );
	$cats = tdt_req_categories();
	if ( '' === $title || mb_strlen( $title ) < 8 ) { $errors['title'] = 'Give the request a descriptive title (at least 8 characters).'; }
	if ( mb_strlen( $title ) > 120 ) { $errors['title'] = 'Keep the title under 120 characters.'; }
	if ( mb_strlen( $problem ) < 20 ) { $errors['problem'] = 'Describe the problem in at least a sentence or two.'; }
	if ( mb_strlen( $problem ) > 3000 ) { $errors['problem'] = 'The problem is too long (max 3000 characters).'; }
	if ( mb_strlen( $solution ) > 3000 ) { $errors['solution'] = 'The proposed solution is too long (max 3000 characters).'; }
	if ( '' !== $category && ! isset( $cats[ $category ] ) ) { $errors['category'] = 'Pick one of the listed categories.'; }
	if ( '' !== $email && ! is_email( $email ) ) { $errors['email'] = 'That email address does not look right.'; }
	if ( strlen( $name ) > 120 ) { $errors['name'] = 'Your name is too long.'; }
	return array(
		'ok' => ! $errors, 'errors' => $errors,
		'data' => compact( 'title', 'problem', 'solution', 'category', 'software', 'references', 'name', 'email' ),
	);
}

/* --- counts, ranking and payloads ---------------------------------------- */

function tdt_req_counts( $id ) {
	global $wpdb;
	$t = tdt_req_tables();
	$id = (int) $id;
	$votes = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['votes']} WHERE request_id = %d", $id ) );
	$comments = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['comments']} WHERE request_id = %d AND state = %s", $id, 'approved' ) );
	$commits = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['commits']} WHERE request_id = %d", $id ) );
	$building = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['commits']} WHERE request_id = %d AND status IN (%s,%s)", $id, 'investigating', 'building' ) );
	$shipped = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['commits']} WHERE request_id = %d AND status = %s", $id, 'shipped' ) );
	return compact( 'votes', 'comments', 'commits', 'building', 'shipped' );
}

/** Votes cast in the last 7 days — the trending signal. */
function tdt_req_votes_recent( $id, $days = 7 ) {
	global $wpdb;
	$t = tdt_req_tables();
	$since = gmdate( 'Y-m-d H:i:s', time() - ( (int) $days * DAY_IN_SECONDS ) );
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['votes']} WHERE request_id = %d AND created >= %s", (int) $id, $since ) );
}

/**
 * Opportunity score 0-100. Deliberately explainable (no black box):
 *   45% demand  = 1 - e^(-votes/10)
 *   20% discussion = 1 - e^(-comments/5)
 *   20% underserved category (fewer listed tools = more room)
 *   15% freshness = e^(-age days / 90)
 */
function tdt_req_score( $id, $category = '', $created = '' ) {
	$c = tdt_req_counts( $id );
	$demand = 1 - exp( - $c['votes'] / 10 );
	$talk = 1 - exp( - $c['comments'] / 5 );
	$supply = tdt_req_supply( $category );
	$gap = 1 - $supply['ratio'];
	$ts = $created ? strtotime( $created ) : (int) get_post_time( 'U', true, (int) $id );
	$age = max( 0, ( time() - $ts ) / DAY_IN_SECONDS );
	$fresh = exp( - $age / 90 );
	return (int) round( 100 * ( 0.45 * $demand + 0.20 * $talk + 0.20 * $gap + 0.15 * $fresh ) );
}

/** Category supply: how much of the directory already covers this category. */
function tdt_req_supply( $category = '' ) {
	$cats = tdt_req_categories();
	$total = 0; $in_cat = 0;
	if ( taxonomy_exists( 'tool_category' ) && $category && isset( $cats[ $category ] ) ) {
		$term = get_term_by( 'slug', $category, 'tool_category' );
		if ( $term && ! is_wp_error( $term ) ) {
			$in_cat = (int) $term->count;
			$tool_type = function_exists( 'tdt_tool_cpt' ) ? tdt_tool_cpt() : 'tool';
			if ( post_type_exists( $tool_type ) ) {
				$all = wp_count_posts( $tool_type );
				$total = isset( $all->publish ) ? (int) $all->publish : 0;
			}
		}
	}
	$ratio = $total > 0 ? min( 1, $in_cat / $total ) : 0;
	return array( 'tools' => $in_cat, 'total' => $total, 'ratio' => $ratio );
}

function tdt_req_row( $id ) {
	$id = (int) $id;
	$post = get_post( $id );
	if ( ! $post || TDT_REQ_CPT !== $post->post_type ) { return null; }
	$get = function ( $k ) use ( $id ) { return (string) get_post_meta( $id, '_tdt_req_' . $k, true ); };
	$state = $get( 'state' ) ?: 'approved';
	$counts = tdt_req_counts( $id );
	$category = $get( 'category' );
	return array(
		'id'          => $id,
		'title'       => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'problem'     => $get( 'problem' ),
		'solution'    => $get( 'solution' ),
		'software'    => array_values( array_filter( (array) json_decode( $get( 'software' ), true ) ) ),
		'references'  => array_values( array_filter( (array) json_decode( $get( 'refs' ), true ) ) ),
		'category'    => $category,
		'category_label' => tdt_req_categories()[ $category ] ?? ucwords( str_replace( '-', ' ', $category ) ),
		'state'       => $state,
		'votes'       => $counts['votes'],
		'comments'    => $counts['comments'],
		'commits'     => $counts['commits'],
		'building'    => $counts['building'],
		'shipped'     => $counts['shipped'],
		'trending'    => tdt_req_votes_recent( $id ),
		'score'       => tdt_req_score( $id, $category, $post->post_date ),
		'date'        => $post->post_date,
		'timestamp'   => (int) get_post_time( 'U', true, $id ),
	);
}

/** Public list. Only approved/shipped requests are ever returned. */
function tdt_req_list( $args = array() ) {
	$args = wp_parse_args( $args, array(
		'search' => '', 'category' => '', 'status' => 'all', 'sort' => 'trending',
		'page' => 1, 'per_page' => 12,
	) );
	$per = max( 1, min( 60, (int) $args['per_page'] ) );
	$q = array(
		'post_type' => TDT_REQ_CPT, 'post_status' => 'publish',
		'posts_per_page' => 200, 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC',
		'meta_query' => array( array( 'key' => '_tdt_req_state', 'value' => array( 'approved', 'shipped' ), 'compare' => 'IN' ) ),
	);
	if ( '' !== (string) $args['search'] ) { $q['s'] = sanitize_text_field( (string) $args['search'] ); }
	$cat = sanitize_key( (string) $args['category'] );
	if ( $cat ) { $q['meta_query'][] = array( 'key' => '_tdt_req_category', 'value' => $cat, 'compare' => '=' ); }
	$ids = get_posts( array_merge( $q, array( 'fields' => 'ids' ) ) );
	$rows = array();
	foreach ( (array) $ids as $id ) {
		$row = tdt_req_row( (int) $id );
		if ( ! $row ) { continue; }
		if ( 'building' === $args['status'] && ! $row['building'] ) { continue; }
		if ( 'shipped' === $args['status'] && ! $row['shipped'] ) { continue; }
		if ( 'open' === $args['status'] && ( $row['building'] || $row['shipped'] ) ) { continue; }
		$rows[] = $row;
	}
	$sort = sanitize_key( (string) $args['sort'] );
	usort( $rows, function ( $a, $b ) use ( $sort ) {
		if ( 'top' === $sort ) { return $b['votes'] - $a['votes'] ?: $b['score'] - $a['score']; }
		if ( 'new' === $sort ) { return $b['timestamp'] - $a['timestamp']; }
		if ( 'score' === $sort ) { return $b['score'] - $a['score']; }
		return $b['trending'] - $a['trending'] ?: $b['score'] - $a['score'] ?: $b['timestamp'] - $a['timestamp'];
	} );
	$total = count( $rows );
	$page = max( 1, (int) $args['page'] );
	return array(
		'rows' => array_slice( $rows, ( $page - 1 ) * $per, $per ),
		'total' => $total, 'pages' => (int) ceil( $total / $per ), 'page' => $page,
	);
}

function tdt_req_comments( $id, $limit = 100 ) {
	global $wpdb;
	$t = tdt_req_tables();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT id, parent_id, author_name, body, created FROM {$t['comments']} WHERE request_id = %d AND state = %s ORDER BY id ASC LIMIT %d",
		(int) $id, 'approved', max( 1, min( 300, (int) $limit ) ) ), ARRAY_A );
	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[] = array(
			'id' => (int) $r['id'], 'parent' => (int) $r['parent_id'],
			'name' => (string) $r['author_name'], 'body' => (string) $r['body'],
			'date' => (string) $r['created'],
		);
	}
	return $out;
}

function tdt_req_commitments( $id ) {
	global $wpdb;
	$t = tdt_req_tables();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT c.id, c.dev_id, c.status, c.repo_url, c.note, c.updated FROM {$t['commits']} c WHERE c.request_id = %d ORDER BY c.updated DESC LIMIT 20",
		(int) $id ), ARRAY_A );
	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[] = array(
			'id' => (int) $r['id'], 'dev' => tdt_req_dev_public( (int) $r['dev_id'] ),
			'status' => (string) $r['status'], 'repo_url' => (string) $r['repo_url'],
			'note' => (string) $r['note'], 'date' => (string) $r['updated'],
		);
	}
	return $out;
}

function tdt_req_updates( $id, $limit = 30 ) {
	global $wpdb;
	$t = tdt_req_tables();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT u.id, u.dev_id, u.body, u.url, u.created FROM {$t['updates']} u WHERE u.request_id = %d ORDER BY u.id DESC LIMIT %d",
		(int) $id, max( 1, min( 100, (int) $limit ) ) ), ARRAY_A );
	$out = array();
	foreach ( (array) $rows as $r ) {
		$dev = tdt_req_dev_public( (int) $r['dev_id'] );
		$out[] = array( 'id' => (int) $r['id'], 'name' => $dev['name'] ?: 'Developer', 'body' => (string) $r['body'], 'url' => (string) $r['url'], 'date' => (string) $r['created'] );
	}
	return $out;
}

function tdt_req_stats() {
	global $wpdb;
	$t = tdt_req_tables();
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = '" . TDT_REQ_CPT . "' AND post_status = 'publish'" );
	$votes = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t['votes']}" );
	$comments = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t['comments']} WHERE state = 'approved'" );
	$devs = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_tdt_dev_state' AND meta_value = 'verified'" );
	$underserved = array();
	$cats = tdt_req_categories();
	foreach ( array_keys( $cats ) as $slug ) {
		$ids = get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids',
			'meta_query' => array( array( 'key' => '_tdt_req_state', 'value' => array( 'approved', 'shipped' ), 'compare' => 'IN' ),
				array( 'key' => '_tdt_req_category', 'value' => $slug, 'compare' => '=' ) ) ) );
		$supply = tdt_req_supply( $slug );
		$underserved[] = array( 'category' => $slug, 'label' => $cats[ $slug ], 'requests' => count( (array) $ids ), 'listed_tools' => $supply['tools'], 'gap' => round( 1 - $supply['ratio'], 3 ) );
	}
	usort( $underserved, function ( $a, $b ) { return ( $b['requests'] * ( 0.5 + $b['gap'] ) ) <=> ( $a['requests'] * ( 0.5 + $a['gap'] ) ); } );
	return array(
		'requests' => $total, 'votes' => $votes, 'comments' => $comments, 'developers' => $devs,
		'categories' => array_map( function ( $s, $l ) { return array( 'slug' => $s, 'label' => $l ); }, array_keys( $cats ), array_values( $cats ) ),
		'underserved' => array_slice( $underserved, 0, 5 ),
	);
}

/* =============================================================== writes === */

function tdt_req_store( array $data, $source = 'form' ) {
	$post_id = wp_insert_post( array(
		'post_type' => TDT_REQ_CPT, 'post_title' => $data['title'],
		'post_content' => wp_kses_post( $data['problem'] . "\n\n" . $data['solution'] ),
		'post_status' => 'publish',
	), true );
	if ( is_wp_error( $post_id ) || ! $post_id ) { return 0; }
	$dupes = tdt_req_duplicates( $data['title'], $data['references'] );
	$risky = count( $dupes ) > 0 || count( $data['references'] ) > 3;
	$state = ( ! empty( tdt_req_cfg()['auto_publish'] ) && ! $risky ) ? 'approved' : 'pending';
	update_post_meta( $post_id, '_tdt_req_state', $state );
	update_post_meta( $post_id, '_tdt_req_problem', $data['problem'] );
	update_post_meta( $post_id, '_tdt_req_solution', $data['solution'] );
	update_post_meta( $post_id, '_tdt_req_software', wp_json_encode( $data['software'] ) );
	update_post_meta( $post_id, '_tdt_req_refs', wp_json_encode( $data['references'] ) );
	update_post_meta( $post_id, '_tdt_req_category', sanitize_key( $data['category'] ) );
	update_post_meta( $post_id, '_tdt_req_name', $data['name'] );
	update_post_meta( $post_id, '_tdt_req_email', $data['email'] );
	update_post_meta( $post_id, '_tdt_req_dupes', wp_json_encode( $dupes ) );
	update_post_meta( $post_id, '_tdt_req_source', sanitize_key( $source ) );
	update_post_meta( $post_id, '_tdt_req_ip', tdt_req_ip() );
	update_post_meta( $post_id, '_tdt_req_created', current_time( 'mysql' ) );
	return (int) $post_id;
}

function tdt_req_add_vote( $id ) {
	global $wpdb;
	$t = tdt_req_tables();
	$id = (int) $id;
	if ( 'publish' !== get_post_status( $id ) || TDT_REQ_CPT !== get_post_type( $id ) ) {
		return new WP_Error( 'not_found', 'That request is not available.', array( 'status' => 404 ) );
	}
	$state = (string) get_post_meta( $id, '_tdt_req_state', true ) ?: 'approved';
	if ( ! in_array( $state, array( 'approved', 'shipped' ), true ) ) {
		return new WP_Error( 'not_open', 'This request is still in review.', array( 'status' => 403 ) );
	}
	if ( ! tdt_req_rate_ok( 'vote', (int) tdt_req_cfg()['vote_limit'], HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'rate_limited', 'Too many votes from this connection. Try again later.', array( 'status' => 429 ) );
	}
	$voter = tdt_req_voter_key();
	$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['votes']} WHERE request_id = %d AND voter = %s", $id, $voter ) );
	if ( $exists ) {
		return new WP_Error( 'already_voted', 'You have already voted for this request.', array( 'status' => 409, 'votes' => tdt_req_counts( $id )['votes'] ) );
	}
	$ok = $wpdb->query( $wpdb->prepare( "INSERT INTO {$t['votes']} (request_id, voter, created) VALUES (%d, %s, %s)", $id, $voter, current_time( 'mysql' ) ) );
	if ( false === $ok ) {
		return new WP_Error( 'duplicate', 'You have already voted for this request.', array( 'status' => 409, 'votes' => tdt_req_counts( $id )['votes'] ) );
	}
	return array( 'ok' => true, 'votes' => tdt_req_counts( $id )['votes'] );
}

function tdt_req_add_comment( $id, $body, $name, $email, $parent = 0 ) {
	global $wpdb;
	$t = tdt_req_tables();
	$id = (int) $id;
	$raw = (string) $body;
	$body = sanitize_textarea_field( $raw );
	if ( mb_strlen( $raw ) > 2000 || mb_strlen( $body ) < 5 ) {
		return new WP_Error( 'bad_comment', 'Write a comment of at least a few words (max 2000 characters).', array( 'status' => 400 ) );
	}
	$links = (int) preg_match_all( '#https?://|www\.[^\s]+#i', $body );
	$flags = array();
	if ( $links > 2 ) { $flags[] = 'link heavy'; }
	if ( preg_match( '/(.)\1{9,}/u', $body ) ) { $flags[] = 'repeated characters'; }
	if ( preg_match( '/[\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}]/u', $body ) ) { $flags[] = 'invisible characters'; }
	$state = ( $links > 2 || count( $flags ) >= 2 ) ? 'hidden' : 'approved';
	$ok = $wpdb->query( $wpdb->prepare(
		"INSERT INTO {$t['comments']} (request_id, parent_id, author_name, author_email, user_id, body, state, flags, created) VALUES (%d,%d,%s,%s,%d,%s,%s,%s,%s)",
		$id, max( 0, (int) $parent ), sanitize_text_field( (string) $name ), sanitize_email( (string) $email ),
		get_current_user_id(), $body, $state, implode( ', ', $flags ), current_time( 'mysql' ) ) );
	if ( false === $ok ) { return new WP_Error( 'db', 'Could not save the comment.', array( 'status' => 500 ) ); }
	return array( 'ok' => true, 'state' => $state, 'comments' => tdt_req_counts( $id )['comments'] );
}

function tdt_req_register_dev( $name, $email, $github, $bio, $skills ) {
	$name = sanitize_text_field( (string) $name );
	$email = sanitize_email( (string) $email );
	$github = tdt_req_clean_url( $github );
	$bio = sanitize_textarea_field( (string) $bio );
	$skills = sanitize_text_field( (string) $skills );
	if ( mb_strlen( $name ) < 2 || ! is_email( $email ) ) {
		return new WP_Error( 'bad_dev', 'A name and a valid email address are required.', array( 'status' => 400 ) );
	}
	if ( $github && 0 !== strcasecmp( (string) wp_parse_url( $github, PHP_URL_HOST ), 'github.com' ) ) {
		return new WP_Error( 'bad_github', 'Please use a github.com profile or repository URL.', array( 'status' => 400 ) );
	}
	$hash = hash( 'sha256', strtolower( $email ) );
	$existing = get_posts( array( 'post_type' => TDT_REQ_DEV_CPT, 'post_status' => 'any', 'posts_per_page' => 1,
		'meta_query' => array( array( 'key' => '_tdt_dev_email_hash', 'value' => $hash, 'compare' => '=' ) ), 'fields' => 'ids' ) );
	if ( $existing ) {
		$id = (int) $existing[0];
		if ( 'verified' === (string) get_post_meta( $id, '_tdt_dev_state', true ) ) {
			return new WP_Error( 'exists', 'This email is already registered. Check your inbox or ask for a new link below.', array( 'status' => 409 ) );
		}
	} else {
		$id = wp_insert_post( array( 'post_type' => TDT_REQ_DEV_CPT, 'post_status' => 'publish',
			'post_title' => $name, 'post_content' => $bio ), true );
		if ( is_wp_error( $id ) || ! $id ) { return new WP_Error( 'db', 'Could not register the profile.', array( 'status' => 500 ) ); }
		update_post_meta( $id, '_tdt_dev_email_hash', $hash );
	}
	update_post_meta( $id, '_tdt_dev_name', $name );
	update_post_meta( $id, '_tdt_dev_email', $email );
	update_post_meta( $id, '_tdt_dev_github', $github );
	update_post_meta( $id, '_tdt_dev_bio', $bio );
	update_post_meta( $id, '_tdt_dev_skills', $skills );
	update_post_meta( $id, '_tdt_dev_state', 'pending' );
	$token = bin2hex( random_bytes( 24 ) );
	update_post_meta( $id, '_tdt_dev_token_hash', hash( 'sha256', $token ) );
	update_post_meta( $id, '_tdt_dev_token_at', time() );
	$link = tdt_req_board_url( array( 'req_verify' => $token ) );
	$sent = tdt_req_send( $email, 'Confirm your developer profile — The Design Tools Requests',
		"Hi {$name},\n\nConfirm this address to publish your developer profile on the Requests board:\n{$link}\n\n"
		. "The link expires in 48 hours. You will not receive marketing email from this.\n\n— The Design Tools\n" . home_url( '/' ) . "\n" );
	return array( 'ok' => true, 'sent' => (bool) $sent, 'message' => 'Check your inbox for a confirmation link.' );
}

function tdt_req_verify_dev( $token ) {
	$token = sanitize_text_field( (string) $token );
	if ( '' === $token || strlen( $token ) > 80 ) { return new WP_Error( 'bad_token', 'That confirmation link is not valid.', array( 'status' => 400 ) ); }
	$hash = hash( 'sha256', $token );
	$ids = get_posts( array( 'post_type' => TDT_REQ_DEV_CPT, 'post_status' => 'any', 'posts_per_page' => 1,
		'meta_query' => array( array( 'key' => '_tdt_dev_token_hash', 'value' => $hash, 'compare' => '=' ) ), 'fields' => 'ids' ) );
	if ( ! $ids ) { return new WP_Error( 'bad_token', 'That confirmation link has expired or was already used.', array( 'status' => 400 ) ); }
	$id = (int) $ids[0];
	$iat = (int) get_post_meta( $id, '_tdt_dev_token_at', true );
	if ( $iat < time() - ( 2 * DAY_IN_SECONDS ) ) { return new WP_Error( 'expired', 'That link has expired. Register again to get a new one.', array( 'status' => 400 ) ); }
	update_post_meta( $id, '_tdt_dev_state', 'verified' );
	delete_post_meta( $id, '_tdt_dev_token_hash' );
	tdt_req_dev_set_cookie( $id );
	return array( 'ok' => true, 'developer' => tdt_req_dev_public( $id ) );
}

function tdt_req_commit( $dev_id, $request_id, $status, $repo, $note ) {
	global $wpdb;
	$t = tdt_req_tables();
	$request_id = (int) $request_id; $dev_id = (int) $dev_id;
	$status = sanitize_key( (string) $status );
	if ( ! isset( tdt_req_commit_statuses()[ $status ] ) ) {
		return new WP_Error( 'bad_status', 'Choose one of the four commitment states.', array( 'status' => 400 ) );
	}
	if ( TDT_REQ_CPT !== get_post_type( $request_id ) ) {
		return new WP_Error( 'not_found', 'That request is not available.', array( 'status' => 404 ) );
	}
	$repo = tdt_req_clean_url( $repo );
	$note = sanitize_textarea_field( (string) $note );
	if ( mb_strlen( $note ) > 1000 ) { return new WP_Error( 'long_note', 'Keep the note under 1000 characters.', array( 'status' => 400 ) ); }
	$now = current_time( 'mysql' );
	$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t['commits']} WHERE request_id = %d AND dev_id = %d", $request_id, $dev_id ) );
	if ( $existing ) {
		$wpdb->query( $wpdb->prepare( "UPDATE {$t['commits']} SET status=%s, repo_url=%s, note=%s, updated=%s WHERE id=%d", $status, $repo, $note, $now, $existing ) );
	} else {
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$t['commits']} (request_id, dev_id, status, repo_url, note, created, updated) VALUES (%d,%d,%s,%s,%s,%s,%s)", $request_id, $dev_id, $status, $repo, $note, $now, $now ) );
	}
	if ( 'shipped' === $status ) { update_post_meta( $request_id, '_tdt_req_state', 'shipped' ); }
	elseif ( in_array( $status, array( 'investigating', 'building' ), true ) ) { update_post_meta( $request_id, '_tdt_req_state', 'building' ); }
	return array( 'ok' => true, 'status' => $status, 'commitments' => tdt_req_commitments( $request_id ) );
}

/* ================================================================ REST === */

add_action( 'rest_api_init', function () {
	$pub = function () { return true; };
	$admin = function () { return current_user_can( 'manage_options' ); };
	$ns = 'tdt-req/v1';

	register_rest_route( $ns, '/requests', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function ( $req ) {
		tdt_req_nocache();
		$list = tdt_req_list( array(
			'search' => $req->get_param( 'search' ), 'category' => $req->get_param( 'category' ),
			'status' => $req->get_param( 'status' ) ?: 'all', 'sort' => $req->get_param( 'sort' ) ?: 'trending',
			'page' => $req->get_param( 'page' ) ?: 1, 'per_page' => $req->get_param( 'per_page' ) ?: 12,
		) );
		return array_merge( $list, array( 'categories' => tdt_req_categories(), 'nonce' => tdt_req_token_new() ) );
	} ) );

	register_rest_route( $ns, '/request/(?P<id>\d+)', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function ( $req ) {
		tdt_req_nocache();
		$row = tdt_req_row( (int) $req->get_param( 'id' ) );
		if ( ! $row || ! in_array( $row['state'], array( 'approved', 'shipped' ), true ) ) {
			return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) );
		}
		return array_merge( $row, array(
			'comments' => tdt_req_comments( $row['id'] ),
			'commitments' => tdt_req_commitments( $row['id'] ),
			'updates' => tdt_req_updates( $row['id'] ),
			'nonce' => tdt_req_token_new(),
		) );
	} ) );

	register_rest_route( $ns, '/stats', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function () {
		tdt_req_nocache(); return tdt_req_stats();
	} ) );

	register_rest_route( $ns, '/token', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function () {
		tdt_req_nocache();
		if ( ! tdt_req_rate_ok( 'token', 60, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many attempts. Try again later.', array( 'status' => 429 ) );
		}
		return array( 'token' => tdt_req_token_new() );
	} ) );

	register_rest_route( $ns, '/spec', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function () {
		tdt_req_nocache();
		return array(
			'name' => 'Design Tools Requests API', 'version' => '1',
			'base' => esc_url_raw( rest_url( $ns ) ),
			'note' => 'A request is a wish, not a promise that it will be built. Data is CC-by attribution to The Design Tools.',
			'endpoints' => array(
				'GET /requests' => 'search, category, status (all|open|building|shipped), sort (trending|top|new|score), page, per_page',
				'GET /request/<id>' => 'full request with comments, commitments and updates',
				'GET /stats' => 'totals, categories and underserved categories',
				'GET /export' => 'all public requests with scores and commitments (JSON)',
				'POST /submit' => 'title, problem, solution, software[], references[], category, name, email, token',
				'POST /vote' => 'id — one per connection per request',
				'POST /comment' => 'id, body, parent, name, email, token',
				'POST /developer' => 'name, email, github, bio, skills, token — sends a confirmation email',
				'POST /developer/verify' => 'token — verifies the email and starts a developer session',
				'POST /commit' => 'request_id, status, repo_url, note — verified developers only',
				'POST /update' => 'commit_id, body, url — verified developers only',
			),
		);
	} ) );

	register_rest_route( $ns, '/export', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function () {
		tdt_req_nocache();
		$list = tdt_req_list( array( 'per_page' => 60, 'page' => 1, 'sort' => 'score', 'status' => 'all' ) );
		$all = $list['rows'];
		for ( $p = 2; $p <= $list['pages']; $p++ ) {
			$more = tdt_req_list( array( 'per_page' => 60, 'page' => $p, 'sort' => 'score', 'status' => 'all' ) );
			$all = array_merge( $all, $more['rows'] );
		}
		return array( 'source' => 'The Design Tools', 'license' => 'CC BY 4.0', 'exported_at' => current_time( 'mysql' ), 'count' => count( $all ), 'requests' => $all );
	} ) );

	/* --- writes: origin checked, honeypotted, token/rate limited, validated - */

	register_rest_route( $ns, '/submit', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$p = $req->get_json_params();
		if ( ! empty( $p['hp'] ) ) { return new WP_Error( 'rejected', 'Rejected.', array( 'status' => 400 ) ); }
		if ( ! tdt_req_token_check( $p['token'] ?? '' ) ) { return new WP_Error( 'token', 'Your form session expired. Please try again.', array( 'status' => 403 ) ); }
		if ( ! tdt_req_rate_ok( 'write', (int) tdt_req_cfg()['write_limit'], HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many submissions from this connection.', array( 'status' => 429 ) );
		}
		$v = tdt_req_validate( $p );
		if ( ! $v['ok'] ) { return new WP_Error( 'invalid', 'Please check the highlighted fields.', array( 'status' => 400, 'errors' => $v['errors'] ) ); }
		$dupes = tdt_req_duplicates( $v['data']['title'], $v['data']['references'] );
		$source = ( 'github' === sanitize_key( (string) ( $p['source'] ?? '' ) ) ) ? 'github' : 'form';
		$id = tdt_req_store( $v['data'], $source );
		if ( ! $id ) { return new WP_Error( 'db', 'Could not save the request.', array( 'status' => 500 ) ); }
		return array( 'ok' => true, 'id' => $id, 'state' => (string) get_post_meta( $id, '_tdt_req_state', true ),
			'message' => 'pending' === (string) get_post_meta( $id, '_tdt_req_state', true ) ? 'Saved for review — thank you.' : 'Request published — thank you.',
			'duplicates' => $dupes, 'url' => tdt_req_board_url( array( 'req' => $id ) ) );
	} ) );

	register_rest_route( $ns, '/vote', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$p = $req->get_json_params();
		if ( ! empty( $p['hp'] ) ) { return new WP_Error( 'rejected', 'Rejected.', array( 'status' => 400 ) ); }
		$id = absint( $p['id'] ?? 0 );
		if ( ! $id ) { return new WP_Error( 'bad_id', 'No request selected.', array( 'status' => 400 ) ); }
		$r = tdt_req_add_vote( $id );
		return is_wp_error( $r ) ? $r : $r;
	} ) );

	register_rest_route( $ns, '/comment', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$p = $req->get_json_params();
		if ( ! empty( $p['hp'] ) ) { return new WP_Error( 'rejected', 'Rejected.', array( 'status' => 400 ) ); }
		if ( ! tdt_req_token_check( $p['token'] ?? '' ) ) { return new WP_Error( 'token', 'Your form session expired. Please try again.', array( 'status' => 403 ) ); }
		if ( ! tdt_req_rate_ok( 'write', (int) tdt_req_cfg()['write_limit'], HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many comments from this connection.', array( 'status' => 429 ) );
		}
		$id = absint( $p['id'] ?? 0 );
		if ( TDT_REQ_CPT !== get_post_type( $id ) ) { return new WP_Error( 'not_found', 'Request not found.', array( 'status' => 404 ) ); }
		return tdt_req_add_comment( $id, $p['body'] ?? '', $p['name'] ?? '', $p['email'] ?? '', (int) ( $p['parent'] ?? 0 ) );
	} ) );

	register_rest_route( $ns, '/developer', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$p = $req->get_json_params();
		if ( ! empty( $p['hp'] ) ) { return new WP_Error( 'rejected', 'Rejected.', array( 'status' => 400 ) ); }
		if ( ! tdt_req_token_check( $p['token'] ?? '' ) ) { return new WP_Error( 'token', 'Your form session expired. Please try again.', array( 'status' => 403 ) ); }
		if ( ! tdt_req_rate_ok( 'write', (int) tdt_req_cfg()['write_limit'], HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many attempts from this connection.', array( 'status' => 429 ) );
		}
		return tdt_req_register_dev( $p['name'] ?? '', $p['email'] ?? '', $p['github'] ?? '', $p['bio'] ?? '', $p['skills'] ?? '' );
	} ) );

	register_rest_route( $ns, '/developer/verify', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$p = $req->get_json_params();
		return tdt_req_verify_dev( $p['token'] ?? '' );
	} ) );

	register_rest_route( $ns, '/me', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function () {
		tdt_req_nocache();
		$id = tdt_req_dev_from_cookie();
		return $id ? array( 'signed_in' => true, 'developer' => tdt_req_dev_public( $id ) ) : array( 'signed_in' => false );
	} ) );

	register_rest_route( $ns, '/commit', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$dev = tdt_req_dev_from_cookie();
		if ( ! $dev ) { return new WP_Error( 'auth', 'Confirm your developer email first.', array( 'status' => 401 ) ); }
		$p = $req->get_json_params();
		if ( ! tdt_req_rate_ok( 'commit', 30, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many updates from this developer.', array( 'status' => 429 ) );
		}
		return tdt_req_commit( $dev, $p['request_id'] ?? 0, $p['status'] ?? '', $p['repo_url'] ?? '', $p['note'] ?? '' );
	} ) );

	register_rest_route( $ns, '/update', array( 'methods' => 'POST', 'permission_callback' => 'tdt_req_json_only', 'callback' => function ( $req ) {
		tdt_req_nocache();
		if ( ! tdt_req_origin_ok() ) { return new WP_Error( 'origin', 'This request did not come from this site.', array( 'status' => 403 ) ); }
		$dev = tdt_req_dev_from_cookie();
		if ( ! $dev ) { return new WP_Error( 'auth', 'Confirm your developer email first.', array( 'status' => 401 ) ); }
		global $wpdb;
		$t = tdt_req_tables();
		$p = $req->get_json_params();
		$cid = absint( $p['commit_id'] ?? 0 );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT request_id FROM {$t['commits']} WHERE id = %d AND dev_id = %d", $cid, $dev ), ARRAY_A );
		if ( ! $row ) { return new WP_Error( 'not_yours', 'You can only update your own commitment.', array( 'status' => 403 ) ); }
		$body = sanitize_textarea_field( (string) ( $p['body'] ?? '' ) );
		$url = tdt_req_clean_url( $p['url'] ?? '' );
		if ( mb_strlen( $body ) < 5 || mb_strlen( $body ) > 1000 ) { return new WP_Error( 'bad_body', 'Write an update of 5-1000 characters.', array( 'status' => 400 ) ); }
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$t['updates']} (commit_id, request_id, dev_id, body, url, created) VALUES (%d,%d,%d,%s,%s,%s)", $cid, (int) $row['request_id'], $dev, $body, $url, current_time( 'mysql' ) ) );
		return array( 'ok' => true, 'updates' => tdt_req_updates( (int) $row['request_id'] ) );
	} ) );

	/* --- owner moderation / diagnostics --- */

	register_rest_route( $ns, '/admin/moderate', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$p = $req->get_json_params();
		$id = absint( $p['id'] ?? 0 ); $state = sanitize_key( $p['state'] ?? '' );
		if ( ! $id || ! isset( tdt_req_states()[ $state ] ) || TDT_REQ_CPT !== get_post_type( $id ) ) {
			return new WP_Error( 'bad', 'Unknown request or state.', array( 'status' => 400 ) );
		}
		update_post_meta( $id, '_tdt_req_state', $state );
		return array( 'ok' => true, 'state' => $state );
	} ) );

	register_rest_route( $ns, '/admin/comment', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		global $wpdb;
		$t = tdt_req_tables();
		$p = $req->get_json_params();
		$id = absint( $p['id'] ?? 0 ); $state = sanitize_key( $p['state'] ?? '' );
		if ( ! $id || ! in_array( $state, array( 'approved', 'hidden', 'spam' ), true ) ) {
			return new WP_Error( 'bad', 'Unknown comment or state.', array( 'status' => 400 ) );
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$t['comments']} SET state = %s WHERE id = %d", $state, $id ) );
		return array( 'ok' => true );
	} ) );

	register_rest_route( $ns, '/admin/selftest', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function () {
		global $wpdb;
		$t = tdt_req_tables();
		$out = array();
		foreach ( $t as $name => $table ) {
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			$out[ $name ] = ( $exists === $table ) ? 'ok' : 'missing';
		}
		$out['cpt'] = post_type_exists( TDT_REQ_CPT ) && post_type_exists( TDT_REQ_DEV_CPT ) ? 'ok' : 'missing';
		$out['page'] = (int) tdt_req_cfg()['page_id'] ? 'ok' : 'fallback';
		return $out;
	} ) );
} );

/* ============================================================ shortcode == */

$GLOBALS['tdt_req_board_shown'] = false;

add_shortcode( 'tdt_requests_board', function () {
	$GLOBALS['tdt_req_board_shown'] = true;
	if ( empty( tdt_req_cfg()['enabled'] ) ) {
		return '<p>The Requests board is temporarily unavailable.</p>';
	}
	$cats = tdt_req_categories();
	ob_start();
	?>
	<div class="tdt-req" id="tdt-req" data-api="<?php echo esc_attr( esc_url_raw( rest_url( 'tdt-req/v1' ) ) ); ?>">
		<header class="tdt-req__head">
			<p class="tdt-req__kicker">Live opportunity board</p>
			<h2>Build what designers actually need</h2>
			<p class="tdt-req__lede">Describe a problem, propose a solution, and vote for what matters. A request is a wish, not a promise that it will be built — developers declare what they are working on below.</p>
			<div class="tdt-req__stats" id="tdt-req-stats" aria-live="polite"></div>
		</header>

		<div class="tdt-req__grid">
			<main class="tdt-req__main">
				<div class="tdt-req__tools">
					<label class="tdt-req__search">
						<span>Search requests</span>
						<input type="search" id="tdt-req-search" placeholder="e.g. design tokens, handoff, offline export" autocomplete="off">
					</label>
					<label><span>Category</span><select id="tdt-req-category"><option value="">All categories</option>
						<?php foreach ( $cats as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></label>
					<label><span>Status</span><select id="tdt-req-status">
						<option value="all">All requests</option><option value="open">Open</option>
						<option value="building">In progress</option><option value="shipped">Shipped</option>
					</select></label>
					<label><span>Sort</span><select id="tdt-req-sort">
						<option value="trending">Trending</option><option value="top">Most voted</option>
						<option value="score">Opportunity score</option><option value="new">Newest</option>
					</select></label>
				</div>
				<div class="tdt-req__hint" id="tdt-req-dupes" hidden></div>
				<div class="tdt-req__list" id="tdt-req-list" aria-live="polite"></div>
				<div class="tdt-req__pager" id="tdt-req-pager"></div>

				<section class="tdt-req__panel" id="tdt-req-submit-panel">
					<h3>Request a design tool</h3>
					<p class="tdt-req__small">Two minutes. We check duplicates and obvious spam before a request goes live.
					Looking for a tool that already exists? <a href="<?php echo esc_url( home_url( '/suggest-tool/' ) ); ?>">Suggest it instead</a>.</p>
					<form class="tdt-req__form" id="tdt-req-form" novalidate>
						<label>Title <span class="tdt-req__req">*</span><input type="text" name="title" maxlength="120" required placeholder="What is missing?"></label>
						<label>The problem <span class="tdt-req__req">*</span><textarea name="problem" rows="3" maxlength="3000" required placeholder="What are you trying to do and why is it hard today?"></textarea></label>
						<label>Proposed solution <textarea name="solution" rows="3" maxlength="3000" placeholder="What would a good tool do? (optional)"></textarea></label>
						<label>Affected software <input type="text" name="software" maxlength="400" placeholder="e.g. Figma, Adobe XD (comma separated)"></label>
						<label>References <input type="text" name="references" maxlength="600" placeholder="Links to discussions, docs or examples (comma separated)"></label>
						<label>Category <select name="category"><option value="">Not sure</option>
							<?php foreach ( $cats as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select></label>
						<div class="tdt-req__row">
							<label>Your name <input type="text" name="name" maxlength="120" autocomplete="name"></label>
							<label>Your email <span class="tdt-req__small">(optional)</span><input type="email" name="email" maxlength="190" autocomplete="email"></label>
						</div>
						<input type="text" name="hp" class="tdt-req__hp" tabindex="-1" autocomplete="off" aria-hidden="true">
						<button type="submit" class="tdt-req__btn">Publish request</button>
						<p class="tdt-req__msg" id="tdt-req-form-msg" role="status" hidden></p>
					</form>
				</section>
			</main>

			<aside class="tdt-req__aside">
				<section class="tdt-req__panel">
					<h3>Where demand is unmet</h3>
					<p class="tdt-req__small">Categories with the most requests relative to tools already listed.</p>
					<ol class="tdt-req__gaps" id="tdt-req-gaps"></ol>
				</section>
				<section class="tdt-req__panel" id="tdt-req-dev-panel">
					<h3>Build something</h3>
					<p class="tdt-req__small">Verified developers can declare interest, link a repository and post updates. We never create a WordPress login or give developers admin access.</p>
					<div id="tdt-req-dev-state">Loading…</div>
					<form class="tdt-req__form" id="tdt-req-dev-form" novalidate hidden>
						<label>Name <span class="tdt-req__req">*</span><input type="text" name="name" maxlength="120" required></label>
						<label>Email <span class="tdt-req__req">*</span><input type="email" name="email" maxlength="190" required></label>
						<label>GitHub profile <input type="url" name="github" maxlength="500" placeholder="https://github.com/you"></label>
						<label>What do you build? <textarea name="bio" rows="2" maxlength="600"></textarea></label>
						<label>Skills / stack <input type="text" name="skills" maxlength="200" placeholder="React, Rust, Figma plugins"></label>
						<input type="text" name="hp" class="tdt-req__hp" tabindex="-1" autocomplete="off" aria-hidden="true">
						<button type="submit" class="tdt-req__btn">Create developer profile</button>
						<p class="tdt-req__msg" id="tdt-req-dev-msg" role="status" hidden></p>
					</form>
				</section>
				<section class="tdt-req__panel">
					<h3>Open data</h3>
					<p class="tdt-req__small">Build with the board. No key, no login, no rate limits on reads.</p>
					<p><a href="<?php echo esc_url( esc_url_raw( rest_url( 'tdt-req/v1/export' ) ) ); ?>" rel="noopener">Download all requests (JSON)</a><br>
					<a href="<?php echo esc_url( esc_url_raw( rest_url( 'tdt-req/v1/spec' ) ) ); ?>" rel="noopener">API specification for agents</a></p>
				</section>
			</aside>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

/* ============================================================== CSS / JS = */

add_action( 'wp_head', function () {
	if ( is_admin() || ! tdt_req_is_board_page() ) { return; }
	?>
	<style id="tdt-req-css">
	.tdt-req{--rq-line:var(--line,#E6E6E6);--rq-ink:var(--ink,#171717);--rq-sub:var(--sub,#71717A);--rq-accent:var(--accent,#2454FF);--rq-paper:var(--paper,#fff);--rq-wash:var(--wash,#FAFAFB);color:var(--rq-ink);max-width:1240px;margin:0 auto;padding:8px 0 40px}
	.tdt-req *{box-sizing:border-box}
	.tdt-req__head{padding:18px 0 26px;border-bottom:1px solid var(--rq-line);margin-bottom:24px}
	.tdt-req__kicker{font:600 11px/1.4 var(--font-mono,ui-monospace,monospace);letter-spacing:.08em;text-transform:uppercase;color:var(--rq-accent);margin:0 0 8px}
	.tdt-req h2,.tdt-req h3{font-family:var(--font-display,"Space Grotesk",sans-serif);font-weight:600;letter-spacing:-.022em;color:var(--rq-ink);margin:0 0 10px}
	.tdt-req h2{font-size:clamp(28px,4vw,40px);line-height:1.12}
	.tdt-req h3{font-size:18px}
	.tdt-req__lede{max-width:70ch;font-size:16px;line-height:1.6;color:var(--ink-2,#3F3F42);margin:0 0 18px}
	.tdt-req__stats{display:flex;flex-wrap:wrap;gap:10px}
	.tdt-req__stat{border:1px solid var(--rq-line);border-radius:8px;background:var(--rq-wash);padding:10px 14px;min-width:108px}
	.tdt-req__stat b{display:block;font:600 22px/1.2 var(--font-display,"Space Grotesk",sans-serif)}
	.tdt-req__stat span{font:500 11px/1.4 var(--font-mono,ui-monospace,monospace);letter-spacing:.04em;text-transform:uppercase;color:var(--rq-sub)}
	.tdt-req__grid{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:28px;align-items:start}
	.tdt-req__tools{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:10px;margin-bottom:16px}
	.tdt-req__tools label,.tdt-req__form label{display:flex;flex-direction:column;gap:5px;font-size:13px;font-weight:600;color:var(--ink-2,#3F3F42)}
	.tdt-req__tools input,.tdt-req__tools select,.tdt-req__form input,.tdt-req__form textarea,.tdt-req__form select{width:100%;padding:10px 11px;font:inherit;font-size:15px;color:var(--rq-ink);background:var(--rq-paper);border:1px solid var(--control-line,#8A8A94);border-radius:8px}
	.tdt-req__form textarea{resize:vertical;line-height:1.5}
	.tdt-req__list{display:grid;gap:12px}
	.tdt-req__card{border:1px solid var(--rq-line);border-radius:12px;background:var(--rq-paper);padding:16px 18px;display:grid;grid-template-columns:64px minmax(0,1fr);gap:16px}
	.tdt-req__card.is-flash{box-shadow:0 0 0 3px color-mix(in srgb,var(--rq-accent) 40%,transparent)}
	.tdt-req__vote{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:64px;border:1px solid var(--control-line,#8A8A94);border-radius:8px;background:var(--rq-wash);color:var(--rq-ink);font:inherit;cursor:pointer}
	.tdt-req__vote:hover,.tdt-req__vote:focus-visible{border-color:var(--rq-accent);color:var(--rq-accent)}
	.tdt-req__vote[disabled]{opacity:.6;cursor:default}
	.tdt-req__vote b{font:600 18px/1 var(--font-display,"Space Grotesk",sans-serif)}
	.tdt-req__vote span{font:500 10px/1.2 var(--font-mono,ui-monospace,monospace);text-transform:uppercase;letter-spacing:.05em;color:var(--rq-sub)}
	.tdt-req__card h4{margin:0 0 6px;font:600 18px/1.3 var(--font-sans,Inter,sans-serif);letter-spacing:-.01em}
	.tdt-req__card h4 a{color:var(--rq-ink);text-decoration:none}
	.tdt-req__card h4 a:hover{color:var(--rq-accent)}
	.tdt-req__meta{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px}
	.tdt-req__tag{font:500 11px/1.3 var(--font-mono,ui-monospace,monospace);padding:3px 7px;border:1px solid var(--rq-line);border-radius:4px;color:var(--rq-sub)}
	.tdt-req__tag.is-state{border-color:var(--rq-accent);color:var(--rq-accent)}
	.tdt-req__tag.is-building{border-color:#9A4708;color:#9A4708}
	.tdt-req__tag.is-shipped{border-color:#076B43;color:#076B43}
	.tdt-req__desc{margin:0 0 10px;font-size:14px;line-height:1.55;color:var(--ink-2,#3F3F42)}
	.tdt-req__actions{display:flex;flex-wrap:wrap;gap:12px;align-items:center;font-size:13px}
	.tdt-req__link{border:0;background:none;padding:0;color:var(--rq-accent);font:inherit;cursor:pointer}
	.tdt-req__link:hover{text-decoration:underline}
	.tdt-req__detail{border-top:1px solid var(--rq-line);margin-top:12px;padding-top:12px;display:grid;gap:12px}
	.tdt-req__detail h5{margin:0;font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:var(--rq-sub)}
	.tdt-req__comment{border-left:2px solid var(--rq-line);padding:2px 0 2px 10px;font-size:14px;line-height:1.5}
	.tdt-req__comment b{display:block;font-size:12px;color:var(--rq-sub);font-weight:600}
	.tdt-req__commit{display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:13px}
	.tdt-req__form-inline{display:grid;grid-template-columns:1fr 1fr;gap:8px}
	.tdt-req__form-inline textarea{grid-column:1/-1}
	.tdt-req__panel{border:1px solid var(--rq-line);border-radius:12px;background:var(--rq-paper);padding:18px;margin-bottom:16px}
	.tdt-req__aside .tdt-req__panel{position:sticky;top:16px}
	.tdt-req__aside .tdt-req__panel + .tdt-req__panel{position:static}
	.tdt-req__small,.tdt-req__msg{font-size:13px;line-height:1.5;color:var(--rq-sub);margin:0 0 12px}
	.tdt-req__msg{padding:8px 10px;border-radius:8px;background:var(--rq-wash)}
	.tdt-req__msg.is-err{color:#B3261E;background:color-mix(in srgb,#B3261E 6%,transparent)}
	.tdt-req__msg.is-ok{color:#076B43;background:color-mix(in srgb,#076B43 6%,transparent)}
	.tdt-req__form{display:grid;gap:12px}
	.tdt-req__row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
	.tdt-req__btn{justify-self:start;padding:11px 18px;border:1px solid var(--solid,#171717);border-radius:8px;background:var(--solid,#171717);color:var(--solid-ink,#fff);font:600 14px/1 var(--font-sans,Inter,sans-serif);cursor:pointer}
	.tdt-req__btn:hover{background:var(--rq-accent);border-color:var(--rq-accent)}
	.tdt-req__btn[disabled]{opacity:.6;pointer-events:none}
	.tdt-req__hp{position:absolute!important;left:-9999px!important;width:1px!important;height:1px!important}
	.tdt-req__gaps{margin:0;padding-left:20px;font-size:14px;line-height:1.9}
	.tdt-req__pager{display:flex;gap:8px;justify-content:center;margin:20px 0}
	.tdt-req__pager button{padding:8px 14px;border:1px solid var(--control-line,#8A8A94);border-radius:8px;background:var(--rq-paper);color:var(--rq-ink);font:inherit;cursor:pointer}
	.tdt-req__empty{border:1px dashed var(--control-line,#8A8A94);border-radius:12px;padding:32px;text-align:center;color:var(--rq-sub)}
	.tdt-req__hrefs{display:flex;flex-wrap:wrap;gap:8px}
	.tdt-req__hrefs a{font-size:12px;word-break:break-all}
	@media (max-width:900px){.tdt-req__grid{grid-template-columns:1fr}.tdt-req__aside .tdt-req__panel{position:static}.tdt-req__tools{grid-template-columns:1fr 1fr}}
	@media (max-width:600px){.tdt-req__tools,.tdt-req__row,.tdt-req__form-inline{grid-template-columns:1fr}.tdt-req__card{grid-template-columns:52px 1fr;padding:14px}.tdt-req__vote{min-height:56px}}
	</style>
	<?php
}, 120 );

add_action( 'wp_footer', function () {
	if ( is_admin() || empty( $GLOBALS['tdt_req_board_shown'] ) ) { return; }
	$cfg = array(
		'api' => esc_url_raw( rest_url( 'tdt-req/v1' ) ),
		'board' => tdt_req_board_url(),
		'showScores' => (int) tdt_req_cfg()['show_scores'],
		'verify' => sanitize_text_field( wp_unslash( $_GET['req_verify'] ?? '' ) ),
		'focus' => absint( $_GET['req'] ?? 0 ),
	);
	?>
	<script id="tdt-req-js">
	(function(){
	var cfg = <?php echo wp_json_encode( $cfg ); ?>;
	var root = document.getElementById('tdt-req');
	if (!root) return;
	var list = document.getElementById('tdt-req-list');
	var pager = document.getElementById('tdt-req-pager');
	var state = {page:1, sort:'trending', category:'', status:'all', search:'', open:{}, token:'', dev:null};
	var timer = null;

	function el(tag, cls, text){ var n=document.createElement(tag); if(cls) n.className=cls; if(text!=null) n.textContent=text; return n; }
	function msg(node, text, kind){ node.hidden=false; node.className='tdt-req__msg'+(kind?' is-'+kind:''); node.textContent=text; }
	function api(path, method, body){
		var opt={method:method||'GET', headers:{}};
		if (method && method!=='GET'){ opt.headers['Content-Type']='application/json'; opt.body=JSON.stringify(body||{}); }
		return fetch(cfg.api+path, opt).then(function(r){ return r.json().then(function(d){ if(!r.ok){ var e=new Error((d&&d.message)||'Request failed'); e.data=d; e.status=r.status; throw e; } return d; }); });
	}
	function token(){ return api('/token').then(function(d){ state.token=d.token||''; return state.token; }); }
	function safeUrl(u){ try{ var p=new URL(u,location.href); return (p.protocol==='http:'||p.protocol==='https:')?u:''; }catch(e){ return ''; } }

	function stats(d){
		var box=document.getElementById('tdt-req-stats'); box.textContent='';
		[['Requests',d.requests],['Votes',d.votes],['Comments',d.comments],['Developers',d.developers]].forEach(function(p){
			var s=el('div','tdt-req__stat'), b=el('b','',String(p[1])), l=el('span','',p[0]); s.appendChild(b); s.appendChild(l); box.appendChild(s);
		});
		var gaps=document.getElementById('tdt-req-gaps'); gaps.textContent='';
		(d.underserved||[]).forEach(function(g){
			var li=el('li','',g.label+' — '+g.requests+' requests'+(g.listed_tools?', '+g.listed_tools+' tools listed':', no tool listed yet'));
			gaps.appendChild(li);
		});
	}
	function render(d){
		list.textContent='';
		if(!d.rows||!d.rows.length){ list.appendChild(el('div','tdt-req__empty','Nothing here yet. Be the first to describe this problem.')); }
		d.rows.forEach(function(r){ list.appendChild(card(r)); });
		pager.textContent='';
		if(d.pages>1){
			var prev=el('button','','← Previous'); prev.disabled=d.page<=1; prev.onclick=function(){state.page--;load();};
			var next=el('button','','Next →'); next.disabled=d.page>=d.pages; next.onclick=function(){state.page++;load();};
			pager.appendChild(prev); pager.appendChild(el('span','tdt-req__small',' Page '+d.page+' of '+d.pages+' ')); pager.appendChild(next);
		}
		if(cfg.focus) setTimeout(function(){ var n=document.querySelector('[data-id="'+cfg.focus+'"]'); if(n){n.scrollIntoView({block:'center'}); n.classList.add('is-flash');} },150);
	}
	function toggle(c,r){
		if(state.open[r.id]){ delete state.open[r.id]; load(); return; }
		api('/request/'+r.id).then(function(d){ state.open[r.id]=Object.assign({},r,d); load(); }).catch(function(){ alertUser('Could not load this request.'); });
	}
	function card(r){
		var c=el('article','tdt-req__card'); c.dataset.id=r.id;
		var v=el('button','tdt-req__vote'); v.type='button'; v.innerHTML='<b>'+r.votes+'</b><span>Votes</span>';
		v.setAttribute('aria-label','Vote for '+r.title);
		v.onclick=function(){ token().then(function(){ api('/vote','POST',{id:r.id,hp:''}).then(function(x){ v.querySelector('b').textContent=x.votes; v.disabled=true; c.classList.add('is-flash'); setTimeout(function(){c.classList.remove('is-flash');},900); }).catch(function(e){ if(e.status===409&&e.data&&e.data.votes){v.querySelector('b').textContent=e.data.votes; v.disabled=true;} alertUser(e.message||'Could not vote.'); }); }); };
		var main=el('div','tdt-req__maincard');
		var h=el('h4'); var a=el('a','',r.title); a.href=cfg.board.split('?')[0]+'?req='+r.id; a.onclick=function(e){e.preventDefault();toggle(c,r);}; h.appendChild(a); main.appendChild(h);
		var meta=el('div','tdt-req__meta');
		meta.appendChild(el('span','tdt-req__tag',r.category_label||'Other'));
		if(r.shipped) meta.appendChild(el('span','tdt-req__tag is-shipped','Shipped'));
		else if(r.building) meta.appendChild(el('span','tdt-req__tag is-building','In progress'));
		else meta.appendChild(el('span','tdt-req__tag is-state','Open'));
		if(cfg.showScores) meta.appendChild(el('span','tdt-req__tag','Score '+r.score));
		if(r.trending) meta.appendChild(el('span','tdt-req__tag','+'+r.trending+' this week'));
		main.appendChild(meta);
		main.appendChild(el('p','tdt-req__desc',(r.problem||'').slice(0,260)+((r.problem||'').length>260?'…':'')));
		var acts=el('div','tdt-req__actions');
		var dc=el('button','tdt-req__link',(r.comments||0)+' comments'); dc.type='button'; dc.onclick=function(){toggle(c,r);}; acts.appendChild(dc);
		if(r.software&&r.software.length) acts.appendChild(el('span','tdt-req__small','Affects: '+r.software.join(', ')));
		main.appendChild(acts);
		if(state.open[r.id]) main.appendChild(detail(state.open[r.id]));
		c.appendChild(v); c.appendChild(main); return c;
	}
	function detail(r){
		var d=el('div','tdt-req__detail');
		if(r.solution){ d.appendChild(el('h5','','Proposed solution')); d.appendChild(el('p','tdt-req__desc',r.solution)); }
		if(r.references&&r.references.length){ var hs=el('div','tdt-req__hrefs'); r.references.forEach(function(u){ var a=el('a','',u); a.href=safeUrl(u); a.target='_blank'; a.rel='nofollow noopener'; hs.appendChild(a); }); d.appendChild(hs); }
		if((r.commitments||[]).length){ d.appendChild(el('h5','','Developer commitments')); r.commitments.forEach(function(x){
			var row=el('div','tdt-req__commit'); row.appendChild(el('span','tdt-req__tag is-state',x.status));
			row.appendChild(el('span','',x.dev.name||'Developer'));
			if(x.dev.github){ var g=el('a','','GitHub ↗'); g.href=safeUrl(x.dev.github); g.target='_blank'; g.rel='nofollow noopener'; row.appendChild(g); }
			if(x.repo_url){ var p=el('a','','Repository ↗'); p.href=safeUrl(x.repo_url); p.target='_blank'; p.rel='nofollow noopener'; row.appendChild(p); }
			if(x.note) row.appendChild(el('span','tdt-req__small',x.note)); d.appendChild(row);
		}); }
		if((r.updates||[]).length){ d.appendChild(el('h5','','Project updates')); r.updates.forEach(function(u){
			var p=el('p','tdt-req__comment'); p.appendChild(el('b','',u.name+' · '+u.date)); p.appendChild(document.createTextNode(u.body)); d.appendChild(p);
		}); }
		d.appendChild(el('h5','','Comments'));
		(r.comments||[]).forEach(function(x){ var p=el('p','tdt-req__comment'); p.appendChild(el('b','',(x.name||'Anonymous')+' · '+x.date)); p.appendChild(document.createTextNode(x.body)); d.appendChild(p); });
		var f=el('form','tdt-req__form-inline');
		var name=el('input',''); name.type='text'; name.name='name'; name.placeholder='Your name (optional)'; name.maxLength=120;
		var body=el('textarea',''); body.name='body'; body.placeholder='Add a comment…'; body.maxLength=2000; body.rows=2;
		var hp=el('input','tdt-req__hp'); hp.name='hp'; hp.tabIndex=-1;
		var send=el('button','tdt-req__btn','Post comment'); send.type='submit';
		var m=el('p','tdt-req__msg'); m.hidden=true;
		f.appendChild(name); f.appendChild(hp); f.appendChild(body); f.appendChild(send); f.appendChild(m);
		f.onsubmit=function(e){ e.preventDefault(); send.disabled=true; token().then(function(){ return api('/comment','POST',{id:r.id,body:body.value,name:name.value,hp:hp.value}); }).then(function(x){
			if(x.state==='hidden'){ msg(m,'Thanks — this comment is waiting for review.','ok'); }
			else { delete state.open[r.id]; load(); } body.value=''; send.disabled=false;
		}).catch(function(err){ msg(m,err.message||'Could not post.','err'); send.disabled=false; }); };
		d.appendChild(f);
		if(state.dev){
			var cf=el('form','tdt-req__form-inline');
			var sel=el('select',''); ['interested','investigating','building','shipped'].forEach(function(s){ var o=el('option','',s); o.value=s; sel.appendChild(o); });
			var repo=el('input',''); repo.type='url'; repo.placeholder='Repository URL (optional)';
			var note=el('textarea',''); note.placeholder='What are you doing? (optional)'; note.maxLength=1000; note.rows=2;
			var cb=el('button','tdt-req__btn','Update commitment'); cb.type='submit'; var cm=el('p','tdt-req__msg'); cm.hidden=true;
			cf.appendChild(sel); cf.appendChild(repo); cf.appendChild(note); cf.appendChild(cb); cf.appendChild(cm);
			cf.onsubmit=function(e){ e.preventDefault(); cb.disabled=true; api('/commit','POST',{request_id:r.id,status:sel.value,repo_url:repo.value,note:note.value}).then(function(){ msg(cm,'Commitment saved.','ok'); cb.disabled=false; load(); }).catch(function(err){ msg(cm,err.message,'err'); cb.disabled=false; }); };
			d.appendChild(el('h5','','Your commitment')); d.appendChild(cf);
		}
		return d;
	}
	function alertUser(t){ var m=document.getElementById('tdt-req-form-msg'); msg(m,t,'err'); }
	function load(){ var q='?search='+encodeURIComponent(state.search)+'&category='+encodeURIComponent(state.category)+'&status='+encodeURIComponent(state.status)+'&sort='+encodeURIComponent(state.sort)+'&page='+state.page+'&per_page=12';
		api('/requests'+q).then(function(d){ state.token=d.token||state.token; render(d); }).catch(function(e){ list.textContent=''; list.appendChild(el('div','tdt-req__empty','Could not load requests. Please refresh.')); }); }
	function devState(){
		var box=document.getElementById('tdt-req-dev-state'); var form=document.getElementById('tdt-req-dev-form');
		api('/me').then(function(d){
			box.textContent=''; form.hidden=true;
			if(d.signed_in){ state.dev=d.developer; box.appendChild(el('p','tdt-req__small','Signed in as '+d.developer.name+(d.developer.github?' · '+d.developer.github:''))); }
			else { box.appendChild(el('p','tdt-req__small','Confirm your email to declare what you are building.')); form.hidden=false; }
		}).catch(function(){ box.textContent='Could not load developer state.'; });
	}
	function wire(){
		var s=document.getElementById('tdt-req-search'); s.oninput=function(){ clearTimeout(timer); timer=setTimeout(function(){ state.search=s.value; state.page=1; load(); },250); };
		['category','status','sort'].forEach(function(k){ var n=document.getElementById('tdt-req-'+k); n.onchange=function(){ state[k]=n.value; state.page=1; load(); }; });
		var f=document.getElementById('tdt-req-form');
		f.onsubmit=function(e){ e.preventDefault(); var m=document.getElementById('tdt-req-form-msg'), b=f.querySelector('button[type=submit]'); b.disabled=true;
			var e=f.elements;
			var p={title:e.title.value,problem:e.problem.value,solution:e.solution.value,software:e.software.value.split(','),references:e.references.value.split(','),category:e.category.value,name:e.name.value,email:e.email.value,hp:e.hp.value};
			token().then(function(){ p.token=state.token; return api('/submit','POST',p); }).then(function(x){ msg(m,x.message||'Request published — thank you.','ok'); f.reset(); load(); b.disabled=false;
				if(x.duplicates&&x.duplicates.length){ var d=document.getElementById('tdt-req-dupes'); d.hidden=false; d.textContent='Similar requests already on the board: '+x.duplicates.map(function(v){return v.title;}).join(', '); }
			}).catch(function(err){ msg(m,(err.data&&err.data.errors&&Object.values(err.data.errors)[0])||err.message||'Could not submit.','err'); b.disabled=false; }); };
		var df=document.getElementById('tdt-req-dev-form');
		df.onsubmit=function(e){ e.preventDefault(); var m=document.getElementById('tdt-req-dev-msg'), b=df.querySelector('button[type=submit]'); b.disabled=true;
			var de=df.elements;
			var p={name:de.name.value,email:de.email.value,github:de.github.value,bio:de.bio.value,skills:de.skills.value,hp:de.hp.value};
			token().then(function(){ p.token=state.token; return api('/developer','POST',p); }).then(function(x){ msg(m,x.message,'ok'); b.disabled=false; }).catch(function(err){ msg(m,err.message,'err'); b.disabled=false; }); };
	}
	api('/stats').then(stats).catch(function(){});
	wire(); load(); devState();
	if(cfg.verify){ api('/developer/verify','POST',{token:cfg.verify}).then(function(x){ devState(); var m=document.getElementById('tdt-req-dev-msg'); msg(m,'Email confirmed — you are signed in as '+x.developer.name+'.','ok'); }).catch(function(e){ var m=document.getElementById('tdt-req-dev-msg'); msg(m,e.message,'err'); }); }
	})();
	</script>
	<?php
}, 99 );

/* ================================================================ admin === */

add_filter( 'views_edit-' . TDT_REQ_CPT, function ( $views ) {
	unset( $views['all'], $views['publish'] );
	$counts = array_fill_keys( array_keys( tdt_req_states() ), 0 );
	$ids = get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( (array) $ids as $pid ) {
		$s = (string) get_post_meta( $pid, '_tdt_req_state', true ) ?: 'approved';
		if ( isset( $counts[ $s ] ) ) { $counts[ $s ]++; }
	}
	$base = admin_url( 'edit.php?post_type=' . TDT_REQ_CPT );
	$cur = sanitize_key( $_GET['tdt_req_state'] ?? '' );
	$out = array( 'tdt_req_all' => sprintf( '<a href="%s"%s>All <span class="count">(%d)</span></a>', esc_url( $base ), $cur ? '' : ' class="current"', array_sum( $counts ) ) );
	foreach ( tdt_req_states() as $key => $label ) {
		$out[ 'tdt_req_' . $key ] = sprintf( '<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( add_query_arg( 'tdt_req_state', $key, $base ) ), $cur === $key ? ' class="current"' : '', esc_html( $label ), $counts[ $key ] );
	}
	return $out + $views;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || TDT_REQ_CPT !== $q->get( 'post_type' ) ) { return; }
	$state = sanitize_key( $_GET['tdt_req_state'] ?? '' );
	if ( $state && isset( tdt_req_states()[ $state ] ) ) {
		$m = (array) $q->get( 'meta_query' );
		$m[] = array( 'key' => '_tdt_req_state', 'value' => $state, 'compare' => '=' );
		$q->set( 'meta_query', $m );
	}
} );

add_filter( 'manage_' . TDT_REQ_CPT . '_posts_columns', function ( $cols ) {
	unset( $cols['date'] );
	return array( 'cb' => $cols['cb'] ?? '', 'title' => 'Request', 'tdt_state' => 'State', 'tdt_cat' => 'Category', 'tdt_source' => 'From', 'tdt_votes' => 'Votes', 'tdt_comments' => 'Comments', 'tdt_devs' => 'Developers', 'tdt_when' => 'Received' );
} );

add_action( 'manage_' . TDT_REQ_CPT . '_posts_custom_column', function ( $col, $id ) {
	$state = (string) get_post_meta( $id, '_tdt_req_state', true ) ?: 'approved';
	$cat = (string) get_post_meta( $id, '_tdt_req_category', true );
	$c = tdt_req_counts( $id );
	switch ( $col ) {
		case 'tdt_state': echo esc_html( tdt_req_states()[ $state ] ?? $state ); break;
		case 'tdt_cat': echo esc_html( tdt_req_categories()[ $cat ] ?? $cat ); break;
		case 'tdt_source':
			$src = (string) get_post_meta( $id, '_tdt_req_source', true );
			echo esc_html( array( 'github' => 'GitHub (free)', 'suggestion-handoff' => 'Suggestion (free)', 'internal-admin' => 'Internal' )[ $src ] ?? ucfirst( $src ?: 'Form (free)' ) );
			break;
		case 'tdt_votes': echo (int) $c['votes']; break;
		case 'tdt_comments': echo (int) $c['comments']; break;
		case 'tdt_devs': echo (int) $c['commits']; break;
		case 'tdt_when': echo esc_html( get_the_date( 'Y-m-d', $id ) ); break;
	}
}, 10, 2 );

add_filter( 'manage_' . TDT_REQ_DEV_CPT . '_posts_columns', function ( $cols ) {
	unset( $cols['date'] );
	return array( 'cb' => $cols['cb'] ?? '', 'title' => 'Developer', 'tdt_email' => 'Email', 'tdt_github' => 'GitHub', 'tdt_state' => 'State' );
} );

add_action( 'manage_' . TDT_REQ_DEV_CPT . '_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'tdt_email': echo esc_html( (string) get_post_meta( $id, '_tdt_dev_email', true ) ); break;
		case 'tdt_github': echo esc_html( (string) get_post_meta( $id, '_tdt_dev_github', true ) ); break;
		case 'tdt_state': echo esc_html( (string) get_post_meta( $id, '_tdt_dev_state', true ) ); break;
	}
}, 10, 2 );

/** Per-record decision links — capability + nonce checked in admin-post. */
function tdt_req_admin_links( $id, $type ) {
	$states = TDT_REQ_CPT === $type ? tdt_req_states() : array( 'verified' => 'Verified', 'pending' => 'Pending', 'revoked' => 'Revoked' );
	$current = (string) get_post_meta( $id, '_tdt_req_state', true ) ?: 'approved';
	if ( TDT_REQ_DEV_CPT === $type ) { $current = (string) get_post_meta( $id, '_tdt_dev_state', true ); }
	$out = array();
	foreach ( $states as $key => $label ) {
		if ( $key === $current ) { continue; }
		$url = add_query_arg( array( 'action' => 'tdt_req_decide', 'id' => (int) $id, 'type' => $type, 'state' => $key ), admin_url( 'admin-post.php' ) );
		$out[] = sprintf( '<a href="%s">%s</a>', esc_url( wp_nonce_url( $url, 'tdt_req_decide_' . (int) $id ) ), esc_html( $label ) );
	}
	return implode( ' · ', $out );
}

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( TDT_REQ_CPT !== $post->post_type && TDT_REQ_DEV_CPT !== $post->post_type ) { return $actions; }
	$actions['tdt_decide'] = tdt_req_admin_links( $post->ID, $post->post_type );
	unset( $actions['inline hide-if-no-js'], $actions['trash'] );
	return $actions;
}, 10, 2 );

add_action( 'admin_post_tdt_req_decide', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'tdt_req_decide_' . $id );
	$type = (string) ( $_GET['type'] ?? '' );
	$state = sanitize_key( wp_unslash( $_GET['state'] ?? '' ) );
	$valid = TDT_REQ_CPT === $type ? tdt_req_states() : ( TDT_REQ_DEV_CPT === $type ? array( 'verified' => 1, 'pending' => 1, 'revoked' => 1 ) : array() );
	if ( ! $id || ! isset( $valid[ $state ] ) ) { wp_die( 'Unknown state — nothing changed.' ); }
	update_post_meta( $id, TDT_REQ_CPT === $type ? '_tdt_req_state' : '_tdt_dev_state', $state );
	wp_safe_redirect( add_query_arg( array( 'post_type' => $type, 'tdt_req_notice' => '1' ), admin_url( 'edit.php' ) ) );
	exit;
} );

/* =========================================== linked internal workflows ===== */

/**
 * Turn a free /suggest-tool/ lead (snippet 568, CPT tdt_suggestion) into a
 * board request. The two queues stay separate: a suggestion is a lead about a
 * tool that EXISTS; a request is a wish for something that does not. This is a
 * deliberate hand-off for the "I can't find a tool for this" case.
 */
function tdt_req_from_suggestion( $suggestion_id ) {
	$suggestion_id = (int) $suggestion_id;
	$post = get_post( $suggestion_id );
	if ( ! $post || 'tdt_suggestion' !== $post->post_type ) {
		return new WP_Error( 'not_suggestion', 'That is not a tool suggestion.' );
	}
	$existing = (int) get_post_meta( $suggestion_id, '_tdt_sg_request_id', true );
	if ( $existing && TDT_REQ_CPT === get_post_type( $existing ) ) {
		return $existing; // idempotent — a second click does nothing
	}
	$get = function ( $k ) use ( $suggestion_id ) { return trim( (string) get_post_meta( $suggestion_id, '_tdt_sg_' . $k, true ) ); };
	$name = $get( 'name' ) ?: get_the_title( $suggestion_id );
	$url  = tdt_req_clean_url( $get( 'url' ) );
	$desc = $get( 'desc' );
	$cat  = sanitize_key( $get( 'category' ) );
	if ( ! isset( tdt_req_categories()[ $cat ] ) ) { $cat = ''; }
	$data = array(
		'title' => mb_substr( $name, 0, 120 ),
		'problem' => mb_substr( $desc ?: 'Requested from a /suggest-tool/ lead: ' . $name, 0, 3000 ),
		'solution' => $url ? 'An existing tool: ' . $url : '',
		'category' => $cat,
		'software' => array(),
		'references' => $url ? array( $url ) : array(),
		'name' => $get( 'submitter' ),
		'email' => sanitize_email( $get( 'email' ) ),
	);
	$v = tdt_req_validate( $data );
	// A short suggestion description is fine in the lead queue; pad it for the
	// board's stricter problem rule rather than blocking the hand-off.
	if ( ! $v['ok'] && isset( $v['errors']['problem'] ) && count( $v['errors'] ) === 1 ) {
		$data['problem'] = mb_substr( $desc . ' — a tool for this already exists: ' . $name . '.', 0, 3000 );
		$v = tdt_req_validate( $data );
	}
	if ( ! $v['ok'] ) { return new WP_Error( 'invalid', 'This suggestion cannot be converted as-is.' ); }
	$id = tdt_req_store( $v['data'], 'suggestion-handoff' );
	if ( ! $id ) { return new WP_Error( 'db', 'Could not create the board request.' ); }
	update_post_meta( $id, '_tdt_req_state', 'approved' ); // owner-initiated, already triaged
	update_post_meta( $id, '_tdt_req_from_suggestion', $suggestion_id );
	update_post_meta( $suggestion_id, '_tdt_sg_request_id', $id );
	return $id;
}

/** Row action in the existing Tool Suggestions queue → board. */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'tdt_suggestion' !== $post->post_type || ! current_user_can( 'manage_options' ) ) { return $actions; }
	$url = add_query_arg( array( 'action' => 'tdt_req_from_suggestion', 'id' => (int) $post->ID ), admin_url( 'admin-post.php' ) );
	$actions['tdt_to_request'] = sprintf(
		'<a href="%s">%s</a>',
		esc_url( wp_nonce_url( $url, 'tdt_req_from_suggestion_' . (int) $post->ID ) ),
		esc_html( get_post_meta( $post->ID, '_tdt_sg_request_id', true ) ? 'View board request' : 'Send to Requests board' )
	);
	return $actions;
}, 20, 2 );

add_action( 'admin_post_tdt_req_from_suggestion', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'tdt_req_from_suggestion_' . $id );
	$result = tdt_req_from_suggestion( $id );
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( add_query_arg( array( 'post_type' => 'tdt_suggestion', 'tdt_req_error' => '1' ), admin_url( 'edit.php' ) ) );
		exit;
	}
	wp_safe_redirect( tdt_req_board_url( array( 'req' => $result ) ) );
	exit;
} );

/** Cross-link on /suggest-tool/: if it does not exist, request it instead. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! is_page( 'suggest-tool' ) || empty( tdt_req_cfg()['enabled'] ) ) { return $content; }
	$note = '<p class="tdt-req-crosslink"><strong>Can’t find the tool at all?</strong> '
		. 'Suggestions are for tools that exist. If what you need does <em>not</em> exist yet, '
		. '<a href="' . esc_url( tdt_req_board_url() ) . '">request it on the Design Tools Requests board</a> '
		. '— designers vote, and developers can say what they are building.</p>';
	return $content . $note;
}, 20 );

/** Internal form under the Requests CPT: owner creates a request directly. */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=' . TDT_REQ_CPT,
		'New request (internal)', 'New request (internal)', 'manage_options',
		'tdt-req-new', 'tdt_req_internal_page'
	);
} );

function tdt_req_internal_page() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$done = 0;
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! empty( $_POST['tdt_req_internal'] ) ) {
		check_admin_referer( 'tdt_req_internal' );
		$v = tdt_req_validate( wp_unslash( $_POST ) );
		if ( ! $v['ok'] ) {
			echo '<div class="notice notice-error"><p>Please check: ' . esc_html( implode( ' ', $v['errors'] ) ) . '</p></div>';
		} else {
			$done = tdt_req_store( $v['data'], 'internal-admin' );
			if ( $done ) {
				update_post_meta( $done, '_tdt_req_state', 'approved' );
				echo '<div class="notice notice-success"><p>Request published. '
					. '<a href="' . esc_url( tdt_req_board_url( array( 'req' => $done ) ) ) . '">View it on the board ↗</a></p></div>';
			}
		}
	}
	$cats = tdt_req_categories();
	?>
	<div class="wrap">
		<h1>New request (internal)</h1>
		<p>Create a request on behalf of a designer, or seed a request you have validated elsewhere. It goes live immediately and is labelled as an internal entry in the queue.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'edit.php?post_type=' . TDT_REQ_CPT . '&page=tdt-req-new' ) ); ?>">
			<?php wp_nonce_field( 'tdt_req_internal' ); ?>
			<input type="hidden" name="tdt_req_internal" value="1">
			<table class="form-table">
				<tr><th><label for="ri-title">Title</label></th><td><input type="text" id="ri-title" name="title" class="regular-text" maxlength="120" required></td></tr>
				<tr><th><label for="ri-problem">Problem</label></th><td><textarea id="ri-problem" name="problem" rows="4" class="large-text" required></textarea></td></tr>
				<tr><th><label for="ri-solution">Proposed solution</label></th><td><textarea id="ri-solution" name="solution" rows="3" class="large-text"></textarea></td></tr>
				<tr><th><label for="ri-software">Affected software</label></th><td><input type="text" id="ri-software" name="software" class="regular-text" placeholder="Figma, Adobe XD (comma separated)"></td></tr>
				<tr><th><label for="ri-refs">References</label></th><td><input type="text" id="ri-refs" name="references" class="regular-text" placeholder="https://… (comma separated)"></td></tr>
				<tr><th><label for="ri-cat">Category</label></th><td><select id="ri-cat" name="category"><option value="">Not sure</option>
					<?php foreach ( $cats as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></td></tr>
				<tr><th><label for="ri-name">Submitter name</label></th><td><input type="text" id="ri-name" name="name" class="regular-text"></td></tr>
				<tr><th><label for="ri-email">Submitter email</label></th><td><input type="email" id="ri-email" name="email" class="regular-text"></td></tr>
			</table>
			<?php submit_button( 'Publish request' ); ?>
		</form>
		<p><a href="<?php echo esc_url( tdt_req_board_url() ); ?>">View the public board ↗</a> ·
		<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . TDT_REQ_CPT ) ); ?>">Review all requests</a> ·
		<a href="https://github.com/<?php echo esc_attr( 'thedesigntoolssite/thedesigntools.site' ); ?>/issues/new/choose">GitHub issue form ↗</a></p>
	</div>
	<?php
}

add_filter( 'tdt_dash_tasks', function ( $t ) {
	$rows = array(
		array( 'Design Tools Requests board', tdt_req_board_url(), 'requests board developer opportunity demand vote comments build github wishlist', 'See what designers are asking for and what developers are building' ),
		array( 'Review incoming requests', admin_url( 'edit.php?post_type=' . TDT_REQ_CPT . '&tdt_req_state=pending' ), 'requests moderation pending review new board', 'Requests flagged as duplicates or link-heavy wait here' ),
		array( 'Add a request internally', admin_url( 'edit.php?post_type=' . TDT_REQ_CPT . '&page=tdt-req-new' ), 'new request internal form seed create board', 'Publish a request on behalf of a designer from inside wp-admin' ),
		array( 'Tool suggestions waiting for a decision', admin_url( 'edit.php?post_type=tdt_suggestion' ), 'suggest tool leads /suggest-tool/ maker existing tool', 'Free leads from /suggest-tool/ — send a missing tool to the Requests board from each row' ),
	);
	foreach ( $rows as $row ) {
		if ( isset( $t['Inbox'] ) ) { $t['Inbox'][] = $row; } else { $t['Inbox'] = array( $row ); }
	}
	/* GitHub is a free entry point, not a paid one — say so in the labels.
	   Modelled on remade.wiki: public issues, maintainer review, no private data. */
	$gh = array(
		array( 'GitHub: free tool request ("I wish this existed")', 'https://github.com/thedesigntoolssite/thedesigntools.site/issues/new?template=tool-request.yml', 'github issue request free wish missing build agent remade', 'Public issue → Requests board after review. Free; never publishes a listing.' ),
		array( 'GitHub: free tool suggestion ("this tool exists")', 'https://github.com/thedesigntoolssite/thedesigntools.site/issues/new?template=tool-suggestion.yml', 'github issue suggest existing tool free lead agent', 'Public issue → free lead queue. Free; listing is a separate paid step.' ),
		array( 'Agent API specs (requests + suggestions)', 'https://github.com/thedesigntoolssite/thedesigntools.site/blob/main/docs/GITHUB-SUBMISSIONS.md', 'api agent llms json spec endpoints free request suggestion', 'Machine-readable fields for agents that submit through the API or GitHub.' ),
	);
	foreach ( $gh as $row ) {
		if ( isset( $t['GitHub & agents'] ) ) { $t['GitHub & agents'][] = $row; } else { $t['GitHub & agents'] = array( $row ); }
	}
	if ( ! isset( $t['For makers'] ) ) { $t['For makers'] = array(); }
	$t['For makers'][] = array( 'Publish a listing — $1.99 (paid)', home_url( '/submit-tool/' ), 'paid listing publish price submit tool maker 1.99', 'The only paid path. Suggestions and requests are free.' );
	return $t;
} );

/** Dashboard home: a plain, honest summary with the three entry points. */
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$is_dash = $screen && 'dashboard' === ( $screen->id ?? '' );
	$is_tdt  = ! empty( $_GET['page'] ) && 'tdt-dashboard' === $_GET['page'];
	if ( ! $is_dash && ! $is_tdt ) {
		if ( ! empty( $_GET['tdt_req_notice'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>Request state updated.</p></div>';
		}
		return;
	}
	if ( ! current_user_can( 'edit_posts' ) ) { return; }
	$stats = tdt_req_stats();
	$pending = 0;
	$ids = get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_tdt_req_state', 'value' => 'pending', 'compare' => '=' ) ) ) );
	$pending = count( (array) $ids );
	$waiting = $pending ? sprintf( ' · <strong>%d waiting for review</strong>', (int) $pending ) : '';
	$suggest = post_type_exists( 'tdt_suggestion' )
		? ' · <a href="' . esc_url( admin_url( 'edit.php?post_type=tdt_suggestion' ) ) . '">Tool suggestions</a>' : '';
	$gh_requests = count( (array) get_posts( array( 'post_type' => TDT_REQ_CPT, 'post_status' => 'any', 'posts_per_page' => -1,
		'fields' => 'ids', 'meta_query' => array( array( 'key' => '_tdt_req_source', 'value' => 'github', 'compare' => '=' ) ) ) ) );
	$gh_suggestions = post_type_exists( 'tdt_suggestion' ) ? count( (array) get_posts( array( 'post_type' => 'tdt_suggestion',
		'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_tdt_sg_source', 'value' => 'agent-rest', 'compare' => '=' ) ) ) ) ) : 0;
	$github = ' · GitHub (free): ' . (int) $gh_requests . ' requests, ' . (int) $gh_suggestions
		. ' suggestions — <a href="https://github.com/thedesigntoolssite/thedesigntools.site/issues">open issues ↗</a>';
	printf(
		'<div class="notice notice-info"><p><strong>Design Tools Requests:</strong> %d public requests · %d votes · %d developers%s'
		. ' — <a href="%s">Board ↗</a> · <a href="%s">Review queue</a> · <a href="%s">Add internally</a>%s%s</p></div>',
		(int) $stats['requests'], (int) $stats['votes'], (int) $stats['developers'], $waiting,
		esc_url( tdt_req_board_url() ),
		esc_url( admin_url( 'edit.php?post_type=' . TDT_REQ_CPT ) ),
		esc_url( admin_url( 'edit.php?post_type=' . TDT_REQ_CPT . '&page=tdt-req-new' ) ),
		$suggest, $github
	);
} );
