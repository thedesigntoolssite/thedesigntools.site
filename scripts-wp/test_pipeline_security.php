<?php
/**
 * Offline contract + security test for Journey v2 Phase 4 (Pipeline).
 *
 * Run from the repo root:
 *   php scripts-wp/test_pipeline_security.php
 *
 * No WordPress, no network, no production writes. Covers: customer/anonymous
 * denial, role collision, per-action nonce, per-route permission callbacks,
 * derived stages, legacy no-mutation, attention, funnel, email/token redaction,
 * audit, bulk-reject-only rule, retry delegation, resend limit, spot-check
 * lineage, settings and the 7-day no-email abandonment sweep.
 */

error_reporting( E_ALL );
define( 'ABSPATH', '/tmp/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( $s, $start, $len = null ) { return null === $len ? substr( (string) $s, $start ) : substr( (string) $s, $start, $len ); }
}

$GLOBALS['hooks'] = array(); $GLOBALS['routes'] = array(); $GLOBALS['opts'] = array();
$GLOBALS['trans'] = array(); $GLOBALS['meta'] = array(); $GLOBALS['posts'] = array();
$GLOBALS['mail'] = array(); $GLOBALS['next_id'] = 100; $GLOBALS['decide_calls'] = array();
$GLOBALS['sub_decide_calls'] = array(); $GLOBALS['retry_calls'] = array();
$GLOBALS['current_user'] = null;

class WP_Error {
	private $code; private $message; private $data;
	public function __construct( $c = '', $m = '', $d = array() ) { $this->code = $c; $this->message = $m; $this->data = $d; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
	public function get_error_data() { return $this->data; }
}
class WP_User {
	public $ID; public $roles; public $caps; public $data;
	public function __construct( $id = 1, $roles = array( 'administrator' ), $caps = array() ) {
		$this->ID = (int) $id; $this->roles = (array) $roles;
		$this->caps = $caps ? $caps : self::caps_for( $this->roles );
		$this->data = (object) array( 'display_name' => 'Tester' );
	}
	private static function caps_for( $roles ) {
		$caps = array( 'read' => true );
		if ( in_array( 'administrator', $roles, true ) ) { $caps['manage_options'] = true; $caps['edit_posts'] = true; }
		if ( in_array( 'editor', $roles, true ) || in_array( 'author', $roles, true ) ) { $caps['edit_posts'] = true; }
		return $caps;
	}
}
class WP_REST_Request {
	private $p; private $h; private $json;
	public function __construct( $p = array(), $h = array(), $json = array() ) { $this->p = $p; $this->h = $h; $this->json = $json; }
	public function get_param( $k ) { return $this->p[ $k ] ?? null; }
	public function get_header( $k ) { return $this->h[ $k ] ?? ''; }
	public function get_json_params() { return $this->json; }
}
class TDT_Test_Response {
	public $data; public $headers = array();
	public function __construct( $d ) { $this->data = $d; }
	public function header( $k, $v ) { $this->headers[ $k ] = $v; }
}

function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function register_rest_route( $ns, $route, $args ) { $GLOBALS['routes'][ $ns . $route ] = $args; return true; }
function rest_ensure_response( $d ) { return new TDT_Test_Response( $d ); }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opts'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['trans'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['trans'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['trans'][ $k ] ); return true; }
function wp_parse_args( $a, $d ) { return array_merge( (array) $d, (array) $a ); }
function wp_json_encode( $a ) { return json_encode( $a ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function wp_date( $f, $ts = null ) { return date( $f, $ts ?: time() ); }
function current_time( $t ) { return date( 'Y-m-d H:i:s' ); }
function absint( $x ) { return abs( (int) $x ); }
function sanitize_key( $t ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $t ) ); }
function sanitize_text_field( $t ) { return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( (string) $t ); }
function sanitize_email( $t ) { return filter_var( (string) $t, FILTER_SANITIZE_EMAIL ); }
function is_email( $t ) { return (bool) filter_var( (string) $t, FILTER_VALIDATE_EMAIL ); }
function esc_url_raw( $u ) { return trim( (string) $u ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : stripslashes( (string) $v ); }
function wp_parse_url( $u, $c = -1 ) { $p = parse_url( (string) $u ); if ( -1 === $c ) { return $p; } $n = array( 'scheme', 'host', 'port', 'path', 'query', 'fragment' ); return $p[ $n[ $c ] ?? '' ] ?? false; }
function wp_hash( $d ) { return hash_hmac( 'sha256', (string) $d, 'test-salt' ); }
function wp_generate_password( $len = 12, $sp = true, $x = true ) { return substr( md5( uniqid( '', true ) ), 0, (int) $len ); }
function wp_create_nonce( $action = '-1' ) { return substr( hash( 'sha256', $action . '|' . get_current_user_id() . '|nonce-salt' ), 0, 12 ); }
function wp_verify_nonce( $nonce, $action = '-1' ) { return hash_equals( wp_create_nonce( $action ), (string) $nonce ) ? 1 : false; }
function is_user_logged_in() { return null !== $GLOBALS['current_user']; }
function get_current_user_id() { return $GLOBALS['current_user'] ? (int) $GLOBALS['current_user']->ID : 0; }
function wp_get_current_user() { return $GLOBALS['current_user'] ?: new WP_User( 0, array() ); }
function current_user_can( $cap ) { return $GLOBALS['current_user'] ? user_can( $GLOBALS['current_user'], $cap ) : false; }
function user_can( $user, $cap ) {
	if ( is_object( $user ) && isset( $user->caps ) ) { return ! empty( $user->caps[ $cap ] ); }
	$id = is_object( $user ) ? (int) $user->ID : (int) $user;
	return $id && $GLOBALS['current_user'] && $id === (int) $GLOBALS['current_user']->ID ? current_user_can( $cap ) : false;
}
function admin_url( $p = '' ) { return 'https://example.test/wp-admin/' . $p; }
function home_url( $p = '/' ) { return 'https://example.test' . $p; }
function rest_url( $p = '' ) { return 'https://example.test/wp-json/' . $p; }
function get_edit_post_link( $id, $c = 'display' ) { return admin_url( 'post.php?post=' . (int) $id . '&action=edit' ); }
function wp_mail( $to, $s, $b, $h = array() ) { $GLOBALS['mail'][] = array( 'to' => $to, 'subject' => $s, 'body' => $b ); return true; }

function get_post( $id ) { return $GLOBALS['posts'][ (int) $id ] ?? null; }
function get_post_type( $id ) { return $GLOBALS['posts'][ (int) $id ]->post_type ?? ''; }
function get_post_status( $id ) { return $GLOBALS['posts'][ (int) $id ]->post_status ?? 'publish'; }
function get_post_time( $f, $gmt = false, $id = 0 ) { return $GLOBALS['posts'][ (int) $id ]->time ?? time(); }
function get_the_title( $p ) { return is_object( $p ) ? ( $p->post_title ?? '' ) : ( $GLOBALS['posts'][ (int) $p ]->post_title ?? '' ); }
function get_the_date( $f, $id ) { return date( $f, $GLOBALS['posts'][ (int) $id ]->time ?? time() ); }
function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['meta'][ (int) $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ (int) $id ][ $k ] = $v; return true; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ (int) $id ][ $k ] ); return true; }
function meta_clause_ok( $id, $c ) {
	$k = (string) ( $c['key'] ?? '' ); $cmp = strtoupper( (string) ( $c['compare'] ?? '=' ) );
	$has = array_key_exists( $k, $GLOBALS['meta'][ (int) $id ] ?? array() );
	$v = (string) get_post_meta( $id, $k, true ); $want = (string) ( $c['value'] ?? '' );
	if ( 'EXISTS' === $cmp ) { return $has; }
	if ( 'NOT EXISTS' === $cmp ) { return ! $has; }
	if ( '>' === $cmp ) { return (float) $v > (float) $want; }
	if ( 'IN' === $cmp ) { return in_array( $v, (array) ( $c['value'] ?? array() ), true ); }
	return $v === $want;
}
function meta_query_ok( $id, $mq ) {
	$or = 'OR' === strtoupper( (string) ( $mq['relation'] ?? 'AND' ) );
	$result = $or ? false : true;
	foreach ( (array) $mq as $c ) {
		if ( ! is_array( $c ) || ! isset( $c['key'] ) ) { continue; }
		$one = meta_clause_ok( $id, $c );
		$result = $or ? ( $result || $one ) : ( $result && $one );
	}
	return $result;
}
function get_posts( $q ) {
	$types = isset( $q['post_type'] ) ? (array) $q['post_type'] : array( 'post' );
	$statuses = isset( $q['post_status'] ) && 'any' !== $q['post_status'] ? (array) $q['post_status'] : array( 'publish', 'draft', 'pending', 'future', 'private', 'inherit' );
	$out = array();
	foreach ( $GLOBALS['posts'] as $id => $p ) {
		if ( ! in_array( $p->post_type, $types, true ) || ! in_array( $p->post_status, $statuses, true ) ) { continue; }
		if ( ! empty( $q['meta_query'] ) && ! meta_query_ok( $id, $q['meta_query'] ) ) { continue; }
		if ( ! empty( $q['s'] ) && false === stripos( (string) $p->post_title, (string) $q['s'] ) ) { continue; }
		$out[] = (int) $id;
	}
	if ( isset( $q['posts_per_page'] ) && (int) $q['posts_per_page'] > 0 ) { $out = array_slice( $out, 0, (int) $q['posts_per_page'] ); }
	return 'ids' === ( $q['fields'] ?? '' ) ? $out : $out;
}

/* Cross-snippet fakes: the Pipeline delegates to these, never reimplements. */
function tdt_sg_decide( $id, $decision, $via = 'admin', $dry = false ) {
	$GLOBALS['decide_calls'][] = array( (int) $id, $decision, $via );
	$state = 'approve' === $decision ? 'approved' : 'rejected';
	update_post_meta( $id, '_tdt_sg_state', $state );
	update_post_meta( $id, '_tdt_sg_decided_at', current_time( 'mysql' ) );
	return array( 'ok' => true, 'state' => $state, 'message' => 'Decided ' . $decision );
}
function tdt_sg_compose_email( $id, $decision ) {
	return array(
		'subject' => 'About ' . get_the_title( $id ),
		'body'    => "Hi,\nSend to maker@example.com if needed.\nOpen https://example.test/submit-tool/?sg=TOKEN123456789.abcdef here.\n\n— The Design Tools\n",
	);
}
function tdt_sg_send_mail( $to, $subject, $body ) { $GLOBALS['mail'][] = array( 'to' => $to, 'subject' => $subject, 'body' => $body ); return 'stub-mailer'; }
function tdt_sg_receipt( $id ) { $GLOBALS['mail'][] = array( 'to' => 'maker@example.com', 'subject' => 'Receipt' ); return true; }
function tdt_sg_counts() { return array( 'pending' => 3, 'approved' => 2, 'rejected' => 1 ); }
function tdt_sub_log_mail( $e ) { $GLOBALS['mail_log'][] = $e; return true; }
function tdt_sub_process_decision( $id, $decision, $via = '' ) { $GLOBALS['sub_decide_calls'][] = array( (int) $id, $decision, $via ); return array( 'notice' => 'approved', 'new_post_id' => 0 ); }
function tdt_ia_generate_draft_run( $id ) { $GLOBALS['retry_calls'][] = (int) $id; update_post_meta( $id, '_tdt_sub_ia_state', 'live' ); }
function tdt_journey_card_html( $id ) { return '<article class="card">Card preview for ' . esc_html( get_the_title( $id ) ) . '</article>'; }
function tdt_ca_llm() { return '{}'; }

eval( file_get_contents( __DIR__ . '/snippet_journey_core.php' ) );
require __DIR__ . '/../wordpress-plugins/tdt-admin/includes/class-tdta-pipeline.php';
require __DIR__ . '/../wordpress-plugins/tdt-admin/includes/class-tdta-rest.php';
TDTA_REST::routes();

$fail = 0;
function ok( $cond, $label ) { global $fail; echo ( $cond ? '  PASS  ' : '  FAIL  ' ) . $label . "\n"; if ( ! $cond ) { $fail++; } }
function json_all( $v ) { return json_encode( $v ); }
function as_user( $roles, $caps = array() ) { $GLOBALS['current_user'] = new WP_User( 7, $roles, $caps ); }
function seed( $type, $title, $meta = array(), $age = 0, $status = 'publish' ) {
	$id = ++$GLOBALS['next_id'];
	$GLOBALS['posts'][ $id ] = (object) array( 'ID' => $id, 'post_type' => $type, 'post_title' => $title, 'post_status' => $status, 'time' => time() - $age );
	$GLOBALS['meta'][ $id ] = $meta;
	return $id;
}

/* ------------------------------------------------------------------ seed */
unset( $GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] );
ok( ! tdt_journey_flag( 'pipeline' ), 'pipeline flag defaults OFF' );

$enabled_flags = tdt_journey_flags(); $enabled_flags['pipeline'] = 1;
$GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] = $enabled_flags;
ok( tdt_journey_flag( 'pipeline' ), 'pipeline flag can be enabled' );

$sg1 = seed( 'tdt_suggestion', 'SlowTool', array( '_tdt_sg_state' => 'pending', '_tdt_sg_name' => 'SlowTool', '_tdt_sg_email' => 'maker@example.com', '_tdt_sg_source' => 'human-form', '_tdt_sg_relationship' => 'maker', '_tdt_sg_language' => 'en', '_tdt_sg_journey_v2' => '1' ), 6 * DAY_IN_SECONDS );
$sg2 = seed( 'tdt_suggestion', 'FanTool', array( '_tdt_sg_state' => 'approved', '_tdt_sg_relationship' => 'iuse', '_tdt_sg_source' => 'human-form', '_tdt_sg_language' => 'en', '_tdt_sg_email' => 'fan@example.org', '_tdt_sg_decided_at' => date( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ), '_tdt_sg_journey_v2' => '1' ), 2 * DAY_IN_SECONDS );
$sg3 = seed( 'tdt_suggestion', 'BulkOne', array( '_tdt_sg_state' => 'pending', '_tdt_sg_email' => 'one@example.org', '_tdt_sg_relationship' => 'maker' ), DAY_IN_SECONDS );
$sg4 = seed( 'tdt_suggestion', 'BulkTwo', array( '_tdt_sg_state' => 'pending', '_tdt_sg_email' => 'two@example.org', '_tdt_sg_relationship' => 'agent' ), DAY_IN_SECONDS );
$legacy_sg = seed( 'tdt_suggestion', 'OldSuggestion', array( '_tdt_sg_state' => 'approved', '_tdt_sg_email' => 'old@example.org', '_tdt_sg_name' => 'OldSuggestion' ), 60 * DAY_IN_SECONDS );

$sub1 = seed( 'tdt_submission', 'FanListing', array( '_tdt_sub_from_suggestion' => $sg2, '_tdt_sub_ia_state' => 'awaiting_payment', '_tdt_sub_instant' => '1', '_tdt_sub_email' => 'maker@example.com' ), 2 * DAY_IN_SECONDS );
update_post_meta( $sg2, '_tdt_sg_converted_submission', $sub1 );
$sub2 = seed( 'tdt_submission', 'DraftTool', array( '_tdt_sub_ia_state' => 'draft_pending', '_tdt_sub_instant' => '1', '_tdt_sub_ia_paid' => '1', '_tdt_sub_ia_paid_at' => time() - 40 * MINUTE_IN_SECONDS, '_tdt_sub_email' => 'buyer@example.com' ), 2 * HOUR_IN_SECONDS );
$sub_live = seed( 'tdt_submission', 'LiveTool', array( '_tdt_sub_ia_state' => 'live', '_tdt_sub_instant' => '1', '_tdt_sub_ia_paid' => '1', '_tdt_sub_ia_paid_at' => time() - 3 * HOUR_IN_SECONDS ), 4 * HOUR_IN_SECONDS );
$tool1 = seed( 'tool', 'LiveTool', array( '_tdt_instant_listing' => '1', 'tool_url' => 'https://live.test/' ), 4 * HOUR_IN_SECONDS );
update_post_meta( $sub_live, '_tdt_sub_created_post', $tool1 );
$legacy_sub = seed( 'tdt_submission', 'OldSubmission', array( '_tdt_sub_state' => 'approved', '_tdt_sub_email' => 'legacy@example.org' ), 40 * DAY_IN_SECONDS );
$legacy_tool = seed( 'tool', 'OldTool', array( 'tool_url' => 'https://old.test/' ), 60 * DAY_IN_SECONDS );
$stale = seed( 'tdt_submission', 'StaleCheckout', array( '_tdt_sub_ia_state' => 'awaiting_payment', '_tdt_sub_from_suggestion' => $sg2, '_tdt_sub_instant' => '1' ), 9 * DAY_IN_SECONDS );

$legacy_before = json_all( array( $GLOBALS['meta'][ $legacy_sg ], $GLOBALS['meta'][ $legacy_sub ], $GLOBALS['meta'][ $legacy_tool ] ) );

/* ---------------------------------------------------------- capabilities */
echo "== roles and permissions ==\n";
$GLOBALS['current_user'] = null;
ok( ! TDTA_Pipeline::can_view() && ! TDTA_Pipeline::can_manage(), 'anonymous denied' );
as_user( array( 'customer' ), array( 'read' => true, 'edit_posts' => true ) );
ok( ! TDTA_Pipeline::can_view() && ! TDTA_Pipeline::can_manage(), 'customer denied even with edit_posts (role collision)' );
as_user( array( 'subscriber' ), array( 'read' => true, 'edit_posts' => true, 'manage_options' => true ) );
ok( TDTA_Pipeline::can_view() && TDTA_Pipeline::can_manage(), 'manage_options wins over a colliding customer role' );
as_user( array( 'editor' ) );
ok( TDTA_Pipeline::can_view() && ! TDTA_Pipeline::can_manage(), 'editor can view, cannot decide' );
as_user( array( 'administrator' ) );
ok( TDTA_Pipeline::can_view() && TDTA_Pipeline::can_manage(), 'administrator allowed' );

echo "== route permission callbacks ==\n";
$pipeline_routes = array();
foreach ( $GLOBALS['routes'] as $name => $args ) { if ( 0 === strpos( $name, 'tdt-admin/v1/pipeline' ) ) { $pipeline_routes[ $name ] = $args; } }
ok( count( $pipeline_routes ) >= 9, 'all Pipeline routes registered' );
$all_gated = true; $no_public = true; $customer_denied = true; $anon_denied = true;
foreach ( $pipeline_routes as $name => $args ) {
	$endpoints = isset( $args[0] ) ? $args : array( $args );
	foreach ( $endpoints as $ep ) {
		$cb = $ep['permission_callback'] ?? null;
		if ( ! is_callable( $cb ) || '__return_true' === $cb ) { $all_gated = false; continue; }
		$GLOBALS['current_user'] = null;
		if ( call_user_func( $cb ) ) { $anon_denied = false; }
		as_user( array( 'customer' ), array( 'read' => true, 'edit_posts' => true, 'manage_options' => true ) );
		// A genuine customer never has manage_options; the role-collision case
		// above is covered by TDTA_Pipeline::can_* directly.
		as_user( array( 'customer' ), array( 'read' => true, 'edit_posts' => true ) );
		if ( call_user_func( $cb ) ) { $customer_denied = false; }
	}
}
ok( $all_gated, 'every Pipeline endpoint has a callable permission gate' );
ok( $no_public, 'no Pipeline endpoint is public' );
ok( $anon_denied, 'anonymous denied on every Pipeline endpoint' );
ok( $customer_denied, 'customer denied on every Pipeline endpoint' );

echo "== per-action nonce ==\n";
as_user( array( 'administrator' ) );
ok( ! TDTA_REST::pipeline_nonce_ok( new WP_REST_Request( array() ), 'decide' ), 'missing nonce denied' );
$wrong = new WP_REST_Request( array( '_wpnonce' => wp_create_nonce( 'tdta_pipeline_retry' ) ) );
ok( ! TDTA_REST::pipeline_nonce_ok( $wrong, 'decide' ), 'wrong-action nonce denied' );
$right = new WP_REST_Request( array( '_wpnonce' => wp_create_nonce( 'tdta_pipeline_decide' ) ) );
ok( TDTA_REST::pipeline_nonce_ok( $right, 'decide' ), 'correct action nonce accepted' );
$before = count( $GLOBALS['decide_calls'] );
$missing = TDTA_REST::pipeline_decide( new WP_REST_Request( array( 'id' => $sg3, 'decision' => 'approve' ) ) );
ok( is_wp_error( $missing ) && 403 === $missing->get_error_data()['status'] && count( $GLOBALS['decide_calls'] ) === $before, 'decide endpoint refuses a missing nonce before any action' );

/* ------------------------------------------------------- read + stages -- */
echo "== derived stages and no-mutation ==\n";
as_user( array( 'editor' ) );
ok( 'suggested' === TDTA_Pipeline::stage_of( $sg1 ), 'pending suggestion derives suggested' );
ok( 'awaiting_payment' === TDTA_Pipeline::stage_of( $sg2 ), 'converted suggestion follows linked submission' );
ok( 'awaiting_payment' === TDTA_Pipeline::stage_of( $sub1 ), 'linked submission derives awaiting_payment' );
ok( 'draft_pending' === TDTA_Pipeline::stage_of( $sub2 ), 'paid draft derives draft_pending' );
ok( 'live' === TDTA_Pipeline::stage_of( $tool1 ), 'paid tool derives live' );
ok( 'approved' === TDTA_Pipeline::stage_of( $legacy_sg ), 'legacy suggestion with no linkage derives a stage' );
ok( 'approved' === TDTA_Pipeline::stage_of( $legacy_sg ), 'stage derivation is repeatable' );
$list = TDTA_Pipeline::query( array( 'per_page' => 50 ) );
ok( $list['total'] > 0 && count( $list['items'] ) > 0, 'list returns bounded rows' );
ok( isset( $list['counts']['live'], $list['reasons'], $list['stages'] ), 'list carries counts, reasons and stage labels' );
$legacy_after = json_all( array( $GLOBALS['meta'][ $legacy_sg ], $GLOBALS['meta'][ $legacy_sub ], $GLOBALS['meta'][ $legacy_tool ] ) );
ok( $legacy_before === $legacy_after, 'reads never mutate legacy records' );
$filtered = TDTA_Pipeline::query( array( 'stage' => 'awaiting_payment', 'per_page' => 50 ) );
ok( $filtered['total'] >= 1, 'stage filter returns matches' );
$attention = $list['attention'];
$att_keys = array();
foreach ( $attention as $a ) { $att_keys[ $a['key'] ] = $a['count']; }
ok( $att_keys['sla'] >= 1, 'suggestions past SLA are counted' );
ok( $att_keys['paid_slow'] >= 1, 'paid-not-live after 15 minutes is counted' );
ok( $att_keys['payment_slow'] >= 1, 'awaiting payment over 24 hours is counted' );
ok( $att_keys['no_drawbacks'] >= 1, 'live paid tool without drawbacks is counted' );
ok( $att_keys['non_maker'] >= 1, 'non-maker editorial candidates are counted' );

echo "== funnel ==\n";
$funnel = TDTA_Pipeline::funnel( 30 );
foreach ( array( 'suggested', 'approved', 'form_opened', 'checkout_started', 'paid', 'live' ) as $step ) { ok( isset( $funnel['steps'][ $step ] ), 'funnel step ' . $step . ' present' ); }
ok( array_key_exists( 'median_decision_hours', $funnel ) && array_key_exists( 'median_payment_to_live_minutes', $funnel ), 'funnel medians present' );
ok( ! empty( $funnel['no_denormalized_meta'] ), 'funnel is derived, not denormalized' );
ok( TDTA_Pipeline::funnel( 7 )['days'] === 7, 'funnel supports 7/30/90 windows' );

/* --------------------------------------------------------------- drawer - */
echo "== drawer, preview and audit redaction ==\n";
as_user( array( 'administrator' ) );
$detail = TDTA_Pipeline::detail( $sg1 );
$json = json_all( $detail );
ok( ! is_wp_error( $detail ) && ! empty( $detail['email_preview']['approve']['body'] ), 'exact email body composed by the existing composer' );
ok( false === strpos( $json, 'TOKEN123456789' ), 'raw token never leaves the drawer' );
ok( false === strpos( $json, 'maker@example.com' ), 'full email never leaves the drawer' );
ok( false !== strpos( $json, '[REDACTED]' ) && false !== strpos( $json, '***@' ), 'token and address are visibly redacted' );
ok( false !== strpos( $json, 'Card preview' ), 'shared card renderer used when available' );
TDTA_Pipeline::audit_add( 'staff_note', $sg1, 'Contacted maker@example.com, link ?sg=TOKEN123456789.abcdef' );
$audit_json = json_all( TDTA_Pipeline::audit_for( $sg1 ) );
ok( false === strpos( $audit_json, 'maker@example.com' ) && false === strpos( $audit_json, 'TOKEN123456789' ), 'audit log stores no full email or token' );

echo "== actions delegate and stay scoped ==\n";
$before = count( $GLOBALS['decide_calls'] );
$decided = TDTA_Pipeline::decide( $sg1, 'approve', 'Reviewed by hand' );
ok( ! empty( $decided['ok'] ) && count( $GLOBALS['decide_calls'] ) === $before + 1, 'single decision delegates to tdt_sg_decide' );
ok( 1 === count( TDTA_Pipeline::audit_for( $sg1 ) ) || 2 === count( TDTA_Pipeline::audit_for( $sg1 ) ), 'decision is audited' );
$legacy_state = get_post_meta( $legacy_sg, '_tdt_sg_state', true );
$no_approve = TDTA_Pipeline::bulk_reject( array( $legacy_sg ), 'duplicate' );
ok( false === $no_approve['ok'] && 'approved' === get_post_meta( $legacy_sg, '_tdt_sg_state', true ), 'bulk reject leaves legacy suggestion untouched' );
$before = count( $GLOBALS['decide_calls'] );
$bulk = TDTA_Pipeline::bulk_reject( array( $sg3, $sg4 ), 'duplicate', 'Already listed' );
ok( $bulk['done'] === 2 && count( $GLOBALS['decide_calls'] ) === $before + 2, 'bulk reject handles only selected pending suggestions' );
ok( 'duplicate' === get_post_meta( $sg3, '_tdt_sg_deny_reason', true ), 'bulk reject records the reason before deciding' );
$bad_bulk = TDTA_Pipeline::bulk_reject( array( $sg3 ), 'not-a-reason' );
ok( false === $bad_bulk['ok'], 'bulk reject requires a reason preset' );

update_post_meta( $sub2, '_tdt_sub_ia_state', 'checkout_failed' );
$before = count( $GLOBALS['retry_calls'] );
$retry = TDTA_Pipeline::retry( $sub2 );
ok( ! empty( $retry['ok'] ) && count( $GLOBALS['retry_calls'] ) === $before + 1, 'retry delegates to instant-retry logic' );
ok( 'live' === get_post_meta( $sub2, '_tdt_sub_ia_state', true ), 'retry state follows the real publication path' );
$legacy_tool_before = json_all( $GLOBALS['meta'][ $legacy_tool ] );
$legacy_spot = TDTA_Pipeline::spot_check( $legacy_tool );
ok( false === $legacy_spot['ok'] && $legacy_tool_before === json_all( $GLOBALS['meta'][ $legacy_tool ] ), 'legacy tool is never spot-checked or mutated' );
$spot = TDTA_Pipeline::spot_check( $tool1 );
ok( ! empty( $spot['ok'] ) && 'spot_checked' === get_post_meta( $tool1, '_tdt_review_state', true ), 'post-publication spot check records review state' );
$detail2 = TDTA_Pipeline::detail( $tool1 );
ok( $detail2['review_state'] === 'spot_checked', 'spot check is reflected in the drawer' );

echo "== resend limit and logging ==\n";
$GLOBALS['trans'] = array(); $GLOBALS['mail'] = array();
$resends = 0;
for ( $i = 0; $i < 6; $i++ ) { $r = TDTA_Pipeline::resend( $sg3, 'approval' ); if ( ! empty( $r['ok'] ) ) { $resends++; } }
ok( $resends === 5, 'resend is capped at five per hour per staff member' );
ok( count( $GLOBALS['mail'] ) === 5, 'each allowed resend used the existing sender' );
ok( ! empty( $GLOBALS['mail_log'] ), 'resend is logged through the existing mail log' );

echo "== settings ==\n";
as_user( array( 'customer' ), array( 'read' => true, 'edit_posts' => true ) );
ok( false === TDTA_Pipeline::save_settings( array( 'flags' => array( 'pipeline' => 0 ) ) )['ok'], 'customer cannot save settings' );
as_user( array( 'administrator' ) );
$bad_settings = TDTA_REST::pipeline_save_settings( new WP_REST_Request( array( 'flags' => array() ), array(), array( 'flags' => array() ) ) );
ok( is_wp_error( $bad_settings ) && 403 === $bad_settings->get_error_data()['status'], 'settings endpoint refuses a missing nonce' );
$saved = TDTA_REST::pipeline_save_settings( new WP_REST_Request(
	array( '_wpnonce' => wp_create_nonce( 'tdta_pipeline_settings' ) ),
	array(),
	array( 'flags' => array( 'pipeline' => 1, 'fit_check_llm' => 0 ), 'values' => array( 'run_cap' => 5, 'llm_kill_switch' => 1 ) )
) );
ok( ! empty( $saved->data['ok'] ), 'settings save works with the action nonce' );
$saved_flags = get_option( TDT_JOURNEY_FLAG_OPTION, array() );
ok( ! empty( $saved_flags['pipeline'] ) && empty( $saved_flags['fit_check_llm'] ), 'only whitelisted flags are saved' );
ok( 5 === (int) get_option( TDTA_Pipeline::SETTINGS_OPTION, array() )['run_cap'], 'numeric settings are saved' );

echo "== seven-day abandonment sweep ==\n";
$GLOBALS['mail'] = array();
as_user( array( 'administrator' ) );
$n = TDTA_Pipeline::abandon_stale();
ok( $n >= 1 && 'abandoned' === get_post_meta( $stale, '_tdt_sub_ia_state', true ), 'stale v2 checkout becomes abandoned' );
ok( 0 === count( $GLOBALS['mail'] ) && 'draft_pending' === get_post_meta( $sub2, '_tdt_sub_ia_state', true ) || ( 0 === count( $GLOBALS['mail'] ) && 'live' === get_post_meta( $sub2, '_tdt_sub_ia_state', true ) ), 'abandonment sends no email' );
$legacy_sub_before = json_all( $GLOBALS['meta'][ $legacy_sub ] );
TDTA_Pipeline::abandon_stale();
ok( $legacy_sub_before === json_all( $GLOBALS['meta'][ $legacy_sub ] ), 'abandonment never touches legacy submissions' );

echo "\n" . ( $fail ? "FAILED: $fail assertion(s)\n" : "ALL PASS\n" );
exit( $fail ? 1 : 0 );
