<?php
/**
 * Offline contract tests for snippet_requests.php (Design Tools Requests).
 *
 *   php scripts-wp/test_requests.php <scenario>
 *
 * Runs the snippet body against WordPress stubs — no network, no database.
 * Scenarios: load | validate | token | vote | comment | dev | score |
 *            render | security | list | all
 * Exits non-zero on any FAIL.
 */
error_reporting( E_ALL & ~E_DEPRECATED & ~E_WARNING );
if ( ! function_exists( 'mb_strlen' ) ) { function mb_strlen( $s, $e = null ) { return strlen( (string) $s ); } }
if ( ! function_exists( 'mb_substr' ) ) { function mb_substr( $s, $start, $len = null, $e = null ) { return substr( (string) $s, $start, $len ); } }
define( 'ABSPATH', 'C:/tmp/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'ARRAY_A', 'ARRAY_A' );

$_SERVER['REQUEST_URI']         = '/design-tools-requests/';
$_SERVER['REMOTE_ADDR']         = '203.0.113.9';
$_SERVER['HTTP_USER_AGENT']     = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36';
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
$_SERVER['HTTP_ORIGIN']         = 'https://thedesigntools.site';
$_SERVER['CONTENT_TYPE']        = 'application/json';

$GLOBALS['hooks'] = $GLOBALS['filters'] = $GLOBALS['shortcodes'] = $GLOBALS['routes'] = array();
$GLOBALS['options'] = array( 'tdt_requests_settings' => array( 'page_id' => 15600, 'enabled' => 1, 'auto_publish' => 1 ) );
$GLOBALS['meta'] = $GLOBALS['posts'] = $GLOBALS['transients'] = $GLOBALS['sql'] = $GLOBALS['mails'] = array();
$GLOBALS['caps'] = false;
$GLOBALS['uid'] = 0;
$GLOBALS['next_id'] = 100;
$GLOBALS['fails'] = 0;
$GLOBALS['dbrows'] = array( 'votes' => array(), 'comments' => array(), 'commits' => array(), 'updates' => array() );

class WP_Error {
	public $code; public $message; public $data;
	public function __construct( $c = '', $m = '', $d = array() ) { $this->code = $c; $this->message = $m; $this->data = $d; }
	public function get_error_code() { return $this->code; }
}
class DieException extends Exception {}
class WpdbStub {
	public $prefix = 'wp_'; public $posts = 'wp_posts'; public $postmeta = 'wp_postmeta';
	public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
	public function prepare( $sql, ...$args ) {
		foreach ( $args as $v ) {
			$replacement = is_numeric( $v ) ? (string) (int) $v : "'" . str_replace( "'", "''", (string) $v ) . "'";
			$sql = preg_replace( '/%[dfs]/', $replacement, $sql, 1 );
		}
		return $sql;
	}
	public function query( $sql ) {
		$GLOBALS['sql'][] = $sql;
		foreach ( array( 'votes', 'comments', 'commits', 'updates' ) as $table ) {
			if ( false !== strpos( $sql, 'tdt_req_' . $table ) && false !== stripos( $sql, 'INSERT' ) ) {
				$GLOBALS['dbrows'][ $table ][] = $sql;
			}
		}
		return 1;
	}
	public function get_var( $sql ) {
		$GLOBALS['sql'][] = $sql;
		if ( strpos( $sql, 'COUNT(*)' ) !== false ) {
			$rid = 0;
			if ( preg_match( '/request_id\s*=\s*(\d+)/', $sql, $mm ) ) { $rid = (int) $mm[1]; }
			$count_rows = function ( $table ) use ( $rid ) {
				$n = 0;
				foreach ( $GLOBALS['dbrows'][ $table ] as $row ) {
					if ( $rid && ! preg_match( '/VALUES \(' . $rid . ',/', $row ) ) { continue; }
					$n++;
				}
				return $n;
			};
			if ( strpos( $sql, 'tdt_req_votes' ) !== false ) { return $count_rows( 'votes' ); }
			if ( strpos( $sql, 'tdt_req_comments' ) !== false ) { return $count_rows( 'comments' ); }
			if ( strpos( $sql, 'tdt_req_commits' ) !== false ) { return $count_rows( 'commits' ); }
			if ( strpos( $sql, 'tdt_postmeta' ) !== false || strpos( $sql, 'wp_postmeta' ) !== false ) { return 1; }
			return count( $GLOBALS['posts'] );
		}
		if ( strpos( $sql, 'SELECT id FROM' ) !== false ) { return 301; }
		return null;
	}
	public function get_results( $sql, $out = null ) { $GLOBALS['sql'][] = $sql; return array(); }
	public function get_row( $sql, $out = null ) { $GLOBALS['sql'][] = $sql; return array( 'request_id' => 301 ); }
}
$GLOBALS['wpdb'] = new WpdbStub();

function ok( $cond, $label ) { global $fails; if ( $cond ) { echo "PASS  $label\n"; } else { $fails++; echo "FAIL  $label\n"; } }
function add_action( $t, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $t ][] = $cb; }
function add_filter( $t, $cb, $p = 10, $a = 1 ) { $GLOBALS['filters'][ $t ][] = $cb; }
function add_shortcode( $t, $cb ) { $GLOBALS['shortcodes'][ $t ] = $cb; }
function register_rest_route( $ns, $route, $args ) { $GLOBALS['routes'][ $ns . $route ] = $args; }
function register_post_type( $t, $a ) { $GLOBALS['posts'][ $t ] = $a; return $a; }
function post_type_exists( $t ) { return isset( $GLOBALS['posts'][ $t ] ); }
function do_action_stub( $t ) { foreach ( (array) ( $GLOBALS['hooks'][ $t ] ?? array() ) as $cb ) { $cb(); } }
function dbDelta( $sql ) { $GLOBALS['sql'][] = $sql; return array(); }
function wp_parse_args( $a, $d ) { return array_merge( $d, is_array( $a ) ? $a : array() ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
function home_url( $p = '' ) { return 'https://thedesigntools.site' . $p; }
function admin_url( $p = '' ) { return 'https://thedesigntools.site/wp-admin/' . $p; }
function rest_url( $p = '' ) { return 'https://thedesigntools.site/wp-json/' . $p; }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['options'] ) ? $GLOBALS['options'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function apply_filters( $t, $v, ...$rest ) {
	foreach ( (array) ( $GLOBALS['filters'][ $t ] ?? array() ) as $cb ) { $v = $cb( $v, ...$rest ); }
	return $v;
}
function do_action() {}
function did_action() { return 1; }
function nocache_headers() {}
function is_admin() { return false; }
function is_page( $p = '' ) { return true; }
function is_ssl() { return true; }
function is_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ) ? $s : false; }
function sanitize_email( $s ) { return filter_var( (string) $s, FILTER_SANITIZE_EMAIL ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) ); }
function absint( $n ) { return abs( (int) $n ); }
function wp_unslash( $s ) { return $s; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function esc_url_raw( $s ) { return (string) $s; }
function wp_kses_post( $s ) { return (string) $s; }
function wp_json_encode( $d ) { return json_encode( $d ); }
function wp_salt( $k = 'auth' ) { return 'unit-test-salt-' . $k; }
function current_time( $t ) { return gmdate( 'Y-m-d H:i:s' ); }
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); }
function get_current_user_id() { return (int) $GLOBALS['uid']; }
function current_user_can( $c ) { return (bool) $GLOBALS['caps']; }
function wp_die( $m ) { throw new DieException( $m ); }
function wp_safe_redirect( $u ) { $GLOBALS['redirect'] = $u; }
function is_wp_error( $o ) { return $o instanceof WP_Error; }
function wp_mail( $to, $s, $b, $h = array() ) { $GLOBALS['mails'][] = compact( 'to', 's', 'b' ); return true; }
function get_post_meta( $id, $k, $single = false ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; return true; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); }
function get_post( $id ) {
	$id = (int) $id;
	if ( isset( $GLOBALS['dbposts'][ $id ] ) ) { return $GLOBALS['dbposts'][ $id ]; }
	return null;
}
function get_post_type( $id ) { $p = get_post( $id ); return $p ? $p->post_type : false; }
function get_post_status( $id ) { $p = get_post( $id ); return $p ? $p->post_status : false; }
function get_the_title( $id ) { $p = get_post( $id ); return $p ? $p->post_title : ''; }
function get_post_time( $f, $g = false, $id = 0 ) { $p = get_post( $id ); return $p ? strtotime( $p->post_date ) : time(); }
function get_the_date( $f = 'Y-m-d', $id = 0 ) { return '2026-12-17'; }
function get_permalink( $id ) { return home_url( '/design-tools-requests/' ); }
function wp_insert_post( $a, $e = false ) {
	$id = $GLOBALS['next_id']++;
	$GLOBALS['dbposts'][ $id ] = (object) array(
		'ID' => $id, 'post_type' => $a['post_type'], 'post_title' => $a['post_title'],
		'post_status' => $a['post_status'], 'post_content' => $a['post_content'] ?? '',
		'post_date' => gmdate( 'Y-m-d H:i:s' ),
	);
	return $id;
}
function get_posts( $a ) {
	$type = $a['post_type'] ?? '';
	$ids = array();
	foreach ( (array) $GLOBALS['dbposts'] as $id => $p ) { if ( $p->post_type === $type ) { $ids[] = $id; } }
	return 'ids' === ( $a['fields'] ?? '' ) ? $ids : array_map( function ( $id ) { return get_post( $id ); }, $ids );
}
function get_terms( $a ) { return array( (object) array( 'slug' => 'ui-ux', 'name' => 'UI/UX', 'count' => 12 ) ); }
function taxonomy_exists( $t ) { return false; }
function get_term_by( $k, $v, $t ) { return null; }
function wp_count_posts( $t ) { return (object) array( 'publish' => 0 ); }
function add_query_arg( $a, $u = '' ) { return $u . ( strpos( $u, '?' ) === false ? '?' : '&' ) . http_build_query( $a ); }
function wp_nonce_url( $u, $a ) { return $u . '&_wpnonce=test'; }
function selected( $a, $b, $e = true ) { return $a == $b ? ' selected="selected"' : ''; }
function add_submenu_page( $parent, $title, $menu, $cap, $slug, $cb ) { $GLOBALS['submenus'][ $slug ] = compact( 'parent', 'cap', 'cb' ); }
function wp_nonce_field( $a, $n = '_wpnonce', $r = true, $e = true ) { echo '<input type="hidden" name="' . $n . '" value="test">'; }
function submit_button( $t = 'Save' ) { echo '<button type="submit">' . htmlspecialchars( $t ) . '</button>'; }
function get_current_screen() { return (object) array( 'id' => 'dashboard' ); }
function check_admin_referer( $a ) { return true; }

/* Snippet bodies have no PHP opening tag — wrap before requiring. */
$wrapped = sys_get_temp_dir() . '/tdt_req_snippet_' . getmypid() . '.php';
file_put_contents( $wrapped, "<?php\n" . file_get_contents( __DIR__ . '/snippet_requests.php' ) );
require $wrapped;
unlink( $wrapped );

/* Seed two approved requests so list/score tests have data. */
function seed_request( $title ) {
	$id = wp_insert_post( array( 'post_type' => TDT_REQ_CPT, 'post_title' => $title, 'post_status' => 'publish', 'post_content' => 'A problem worth solving properly.' ) );
	update_post_meta( $id, '_tdt_req_state', 'approved' );
	update_post_meta( $id, '_tdt_req_category', 'ui-ux' );
	update_post_meta( $id, '_tdt_req_problem', 'A problem worth solving properly with a clear proposed direction.' );
	return $id;
}

/* Fire the registration hooks the same way WordPress would. */
do_action_stub( 'init' );
do_action_stub( 'rest_api_init' );

$scenario = $argv[1] ?? 'all';
if ( 'dump_js' === $scenario || 'dump_js_raw' === $scenario ) {
	call_user_func( $GLOBALS['shortcodes']['tdt_requests_board'] ); // mark the board as shown
	ob_start(); ( $GLOBALS['hooks']['wp_footer'][0] )(); $js = ob_get_clean();
	if ( 'dump_js_raw' === $scenario ) {
		$js = preg_replace( '#^.*?<script id="tdt-req-js">#s', '', $js );
		$js = preg_replace( '#</script>\s*$#s', '', $js );
	}
	echo $js; exit;
}
$run = function ( $name ) use ( $scenario ) { return 'all' === $scenario || $name === $scenario; };

if ( $run( 'load' ) ) {
	ok( post_type_exists( TDT_REQ_CPT ) && post_type_exists( TDT_REQ_DEV_CPT ), 'both private CPTs registered' );
	ok( isset( $GLOBALS['hooks']['init'] ) && isset( $GLOBALS['hooks']['rest_api_init'] ), 'init + REST hooks registered' );
	ok( isset( $GLOBALS['shortcodes']['tdt_requests_board'] ), 'board shortcode registered' );
	ok( count( $GLOBALS['routes'] ) >= 15, 'public + admin REST routes registered (' . count( $GLOBALS['routes'] ) . ')' );
	$allSql = implode( "\n", $GLOBALS['sql'] );
	ok( false !== strpos( $allSql, 'tdt_req_votes' ) && false !== strpos( $allSql, 'tdt_req_commits' ), 'migration creates custom tables' );
	ok( get_option( TDT_REQ_DB_VER ) === TDT_REQ_DB_TARGET, 'migration version stamped' );
}

if ( $run( 'validate' ) ) {
	$bad = tdt_req_validate( array( 'title' => 'Short', 'problem' => 'x', 'email' => 'nope' ) );
	ok( ! $bad['ok'] && isset( $bad['errors']['title'] ) && isset( $bad['errors']['problem'] ) && isset( $bad['errors']['email'] ), 'invalid payload rejected on title, problem, email' );
	$good = tdt_req_validate( array(
		'title' => 'Offline design token sync for Figma', 'problem' => 'Designers cannot keep tokens in sync when offline for long periods.',
		'solution' => 'A local cache that merges on reconnect.', 'software' => array( 'Figma', '' ),
		'references' => array( 'https://example.com/thread', 'javascript:alert(1)' ), 'category' => 'ui-ux',
		'email' => 'reader@example.com',
	) );
	ok( $good['ok'], 'valid payload accepted' );
	ok( $good['data']['references'] === array( 'https://example.com/thread' ), 'unsafe reference dropped, safe URL kept (' . json_encode( $good['data']['references'] ) . ')' );
	ok( $good['data']['software'] === array( 'Figma' ), 'empty software names removed' );
	$bcat = tdt_req_validate( array( 'title' => 'A perfectly valid descriptive title', 'problem' => 'This problem is long enough to pass the validator.', 'category' => 'bogus' ) );
	ok( isset( $bcat['errors']['category'] ), 'unknown category rejected' );
}

if ( $run( 'token' ) ) {
	$tok = tdt_req_token_new();
	ok( tdt_req_token_check( $tok ), 'fresh token accepted' );
	ok( ! tdt_req_token_check( $tok ), 'token is single-use' );
	ok( ! tdt_req_token_check( 'garbage' ), 'malformed token rejected' );
	$parts = explode( '.', tdt_req_token_new() );
	$parts[2] = str_repeat( '0', 64 );
	ok( ! tdt_req_token_check( implode( '.', $parts ) ), 'forged signature rejected' );
	$old = bin2hex( random_bytes( 8 ) ) . '.' . ( time() - 900 ) . '.' . tdt_req_token_mac( bin2hex( random_bytes( 8 ) ), (string) ( time() - 900 ) );
	ok( ! tdt_req_token_check( $old ), 'expired token rejected' );
}

if ( $run( 'vote' ) ) {
	$id = seed_request( 'A request that deserves a vote' );
	$r = tdt_req_add_vote( $id );
	ok( ! is_wp_error( $r ) && $r['votes'] === 1, 'first vote counted' );
	$dupe = tdt_req_add_vote( $id );
	ok( is_wp_error( $dupe ) && 'already_voted' === $dupe->get_error_code(), 'second vote from same connection refused' );
	$bad = tdt_req_add_vote( 999999 );
	ok( is_wp_error( $bad ) && 'not_found' === $bad->get_error_code(), 'vote on missing request refused' );
	update_post_meta( $id, '_tdt_req_state', 'pending' );
	$review = tdt_req_add_vote( $id );
	ok( is_wp_error( $review ) && 'not_open' === $review->get_error_code(), 'vote on in-review request refused' );
}

if ( $run( 'comment' ) ) {
	$id = seed_request( 'Comment test request' );
	$c = tdt_req_add_comment( $id, 'This would save my team hours every single week.', 'Reader', 'reader@example.com' );
	ok( ! is_wp_error( $c ) && 'approved' === $c['state'], 'normal comment approved' );
	$spam = tdt_req_add_comment( $id, 'Buy cheap things at https://a.example https://b.example https://c.example now', '', '' );
	ok( ! is_wp_error( $spam ) && 'hidden' === $spam['state'], 'link-heavy comment held for review' );
	$short = tdt_req_add_comment( $id, 'ok', '', '' );
	ok( is_wp_error( $short ) && 'bad_comment' === $short->get_error_code(), 'too-short comment rejected' );
}

if ( $run( 'dev' ) ) {
	$d = tdt_req_register_dev( 'Ada Dev', 'ada@example.com', 'https://github.com/ada', 'I build design tools.', 'PHP, JS' );
	ok( ! is_wp_error( $d ) && $d['ok'], 'developer registration creates profile' );
	ok( count( $GLOBALS['mails'] ) === 1 && false !== strpos( $GLOBALS['mails'][0]['b'], 'req_verify=' ), 'confirmation email contains verification link' );
	$ids = get_posts( array( 'post_type' => TDT_REQ_DEV_CPT, 'fields' => 'ids' ) );
	$dev_id = $ids[0];
	ok( 'pending' === get_post_meta( $dev_id, '_tdt_dev_state', true ), 'new profile is pending' );
	ok( 0 === tdt_req_dev_from_cookie(), 'unverified developer has no session' );
	$token = '';
	preg_match( '/req_verify=([0-9a-f]+)/', $GLOBALS['mails'][0]['b'], $m );
	if ( $m ) { $token = $m[1]; }
	$v = tdt_req_verify_dev( $token );
	ok( ! is_wp_error( $v ) && $v['ok'], 'verification link confirms profile' );
	// CLI has already sent output, so PHP's setcookie() is a no-op here; seed
	// the cookie the browser would have received to test the HMAC validation.
	$_COOKIE[ TDT_REQ_COOKIE ] = tdt_req_dev_cookie_make( $dev_id );
	ok( tdt_req_dev_from_cookie() === (int) $dev_id, 'verified developer session resolves from signed cookie' );
	$rid = seed_request( 'Developer commitment target' );
	$commit = tdt_req_commit( $dev_id, $rid, 'building', 'https://github.com/ada/tool', 'Working on a first version.' );
	ok( ! is_wp_error( $commit ) && $commit['ok'], 'developer can declare Building' );
	ok( 'building' === get_post_meta( $rid, '_tdt_req_state', true ), 'request moves to In progress' );
	$commit2 = tdt_req_commit( $dev_id, $rid, 'shipped', 'https://github.com/ada/tool', 'v1 released.' );
	ok( ! is_wp_error( $commit2 ) && 'shipped' === get_post_meta( $rid, '_tdt_req_state', true ), 'shipped updates request state' );
	$bad = tdt_req_commit( $dev_id, $rid, 'unknown', '', '' );
	ok( is_wp_error( $bad ) && 'bad_status' === $bad->get_error_code(), 'unknown commitment status rejected' );
}

if ( $run( 'score' ) ) {
	$id = seed_request( 'Scored request' );
	$before = tdt_req_score( $id, 'ui-ux', gmdate( 'Y-m-d H:i:s' ) );
	tdt_req_add_vote( $id );
	$after = tdt_req_score( $id, 'ui-ux', gmdate( 'Y-m-d H:i:s' ) );
	ok( $after > $before, 'opportunity score rises with demand (' . $before . ' → ' . $after . ')' );
	ok( $after >= 0 && $after <= 100, 'score stays within 0-100' );
	$stats = tdt_req_stats();
	ok( isset( $stats['underserved'] ) && isset( $stats['requests'] ) && $stats['requests'] >= 1, 'stats returns totals and underserved categories' );
}

if ( $run( 'list' ) ) {
	$a = seed_request( 'Alpha request about tokens' );
	$b = seed_request( 'Beta request about handoff' );
	tdt_req_add_vote( $b );
	$list = tdt_req_list( array( 'sort' => 'top', 'per_page' => 1 ) );
	ok( 1 === count( $list['rows'] ) && $list['total'] >= 2, 'list paginates and reports total' );
	$search = tdt_req_list( array( 'search' => 'handoff' ) );
	ok( count( $search['rows'] ) >= 1, 'search filters requests' );
	$export = tdt_req_list( array( 'per_page' => 60, 'sort' => 'score' ) );
	ok( count( $export['rows'] ) >= 2, 'export path returns public rows' );
}

if ( $run( 'render' ) ) {
	$html = call_user_func( $GLOBALS['shortcodes']['tdt_requests_board'] );
	ok( false !== strpos( $html, 'id="tdt-req-form"' ), 'submit form rendered' );
	ok( false !== strpos( $html, 'id="tdt-req-dev-form"' ), 'developer form rendered' );
	ok( false === stripos( $html, '<script' ), 'no inline script inside shortcode output' );
	// wp_head fires before the_content — prove the page check covers that.
	$GLOBALS['tdt_req_board_shown'] = false;
	ob_start(); ( $GLOBALS['hooks']['wp_head'][0] )(); $css = ob_get_clean();
	ok( false !== strpos( $css, 'id="tdt-req-css"' ) && false !== strpos( $css, 'tdt-req__card' ), 'CSS printed from wp_head before shortcode flag' );
	$GLOBALS['tdt_req_board_shown'] = true;
	ob_start(); ( $GLOBALS['hooks']['wp_footer'][0] )(); $js = ob_get_clean();
	ok( false !== strpos( $js, 'id="tdt-req-js"' ), 'JS printed from wp_footer' );
	ok( false !== strpos( $js, 'function toggle' ) && false !== strpos( $js, 'f.elements' ), 'card detail toggle and safe form access present' );
	ok( false !== strpos( $js, '/developer/verify' ) && false !== strpos( $js, '/commit' ), 'developer verification and commit calls present' );
}

if ( $run( 'security' ) ) {
	ok( tdt_req_origin_ok(), 'same-origin request accepted' );
	$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
	ok( ! tdt_req_origin_ok(), 'cross-site request refused' );
	$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
	$_SERVER['HTTP_ORIGIN'] = 'https://evil.example';
	ok( ! tdt_req_origin_ok(), 'foreign origin refused' );
	$_SERVER['HTTP_ORIGIN'] = 'https://thedesigntools.site';
	ok( tdt_req_json_only(), 'JSON-only guard accepts application/json' );
	$_SERVER['CONTENT_TYPE'] = 'text/plain';
	ok( ! tdt_req_json_only(), 'JSON-only guard refuses form posts' );
	ok( 32 === strlen( tdt_req_voter_key() ), 'voter identity is a fixed-length hash (no raw IP stored)' );
	$GLOBALS['caps'] = false;
	$thrown = false;
	try { ( $GLOBALS['hooks']['admin_post_tdt_req_decide'][0] )(); } catch ( DieException $e ) { $thrown = true; }
	ok( $thrown, 'non-admin moderation action denied' );
}

if ( $run( 'integrate' ) ) {
	// A free /suggest-tool/ lead handed over to the board.
	register_post_type( 'tdt_suggestion', array( 'public' => false ) );
	$sid = wp_insert_post( array( 'post_type' => 'tdt_suggestion', 'post_title' => 'StudioLink', 'post_status' => 'publish', 'post_content' => 'A design tool that already exists.' ) );
	update_post_meta( $sid, '_tdt_sg_name', 'StudioLink' );
	update_post_meta( $sid, '_tdt_sg_desc', 'A real-time collaborative design handoff tool for product teams.' );
	update_post_meta( $sid, '_tdt_sg_url', 'https://studio.example.com' );
	update_post_meta( $sid, '_tdt_sg_category', 'ui-ux' );
	update_post_meta( $sid, '_tdt_sg_email', 'maker@example.com' );
	$rid = tdt_req_from_suggestion( $sid );
	ok( is_int( $rid ) && TDT_REQ_CPT === get_post_type( $rid ), 'suggestion converts into a board request' );
	ok( 'approved' === get_post_meta( $rid, '_tdt_req_state', true ), 'handed-off request is live immediately' );
	ok( (int) get_post_meta( $sid, '_tdt_sg_request_id', true ) === $rid, 'suggestion stores the link back to the request' );
	ok( tdt_req_from_suggestion( $sid ) === $rid, 'hand-off is idempotent' );

	$GLOBALS['caps'] = true;
	$acts = apply_filters( 'post_row_actions', array( 'edit' => 'Edit' ), get_post( $sid ) );
	ok( isset( $acts['tdt_to_request'] ) && false !== strpos( $acts['tdt_to_request'], 'View board request' ), 'suggestion row action becomes "View board request" after hand-off' );
	$html = apply_filters( 'the_content', '<p>Form</p>' );
	ok( false !== strpos( $html, '/design-tools-requests/' ), '/suggest-tool/ points readers to the board' );
	$tasks = apply_filters( 'tdt_dash_tasks', array() );
	ok( count( $tasks['Inbox'] ) === 4, 'dashboard finder has four request-related entries' );
	ok( count( $tasks['GitHub & agents'] ) === 3 && count( $tasks['For makers'] ) === 1, 'dashboard has separate GitHub and paid-listing groups' );
	ok( false !== strpos( $tasks['For makers'][0][0], '$1.99' ), 'paid listing entry states the price' );
	$gh_id = tdt_req_store( array( 'title' => 'A GitHub-submitted request', 'problem' => 'A problem submitted through the public GitHub issue form.', 'solution' => '', 'category' => 'ui-ux', 'software' => array(), 'references' => array(), 'name' => '@agent', 'email' => '' ), 'github' );
	ok( 'github' === get_post_meta( $gh_id, '_tdt_req_source', true ), 'GitHub source is recorded for the admin column' );
	$GLOBALS['caps'] = false;

	// Internal admin form (owner only).
	do_action_stub( 'admin_menu' );
	ok( isset( $GLOBALS['submenus']['tdt-req-new'] ) && 'manage_options' === $GLOBALS['submenus']['tdt-req-new']['cap'], 'internal form submenu registered with manage_options' );
	$GLOBALS['caps'] = true;
	ob_start(); tdt_req_internal_page(); $page = ob_get_clean();
	ok( false !== strpos( $page, 'New request (internal)' ) && false !== strpos( $page, 'name="problem"' ), 'internal form renders all key fields' );
	ok( false !== strpos( $page, 'github.com/thedesigntoolssite/thedesigntools.site/issues/new/choose' ), 'internal form links to the GitHub issue form' );
	ob_start(); ( $GLOBALS['hooks']['admin_notices'][0] )(); $notice = ob_get_clean();
	$GLOBALS['caps'] = false;
	ok( false !== strpos( $notice, 'Design Tools Requests:' ) && false !== strpos( $notice, 'Tool suggestions' ) && false !== strpos( $notice, 'GitHub (free)' ), 'dashboard summary links board, queue, suggestions and GitHub (' . substr( $notice, 0, 160 ) . ')' );
}

if ( $fails ) { echo "\n$fails FAILURE(S)\n"; exit( 1 ); }
echo "\nAll checks passed ($scenario).\n";
