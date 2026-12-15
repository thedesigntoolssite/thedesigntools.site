<?php
/**
 * Offline smoke test for Journey v2 Phase 1 (no WordPress, no network).
 *
 * Run from the repo root:
 *   php scripts-wp/test_phase1_linkage.php
 *
 * Covers: kill-switch defaults, token sign/tamper/expiry/wrong purpose,
 * per-email/IP limits, receipt content, relationship branching, prefill
 * privacy, legacy records, daily cron and the spec category hint.
 */

error_reporting( E_ALL );
define( 'ABSPATH', '/tmp/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

$GLOBALS['hooks'] = array(); $GLOBALS['opts'] = array(); $GLOBALS['trans'] = array();
$GLOBALS['meta'] = array(); $GLOBALS['posts'] = array(); $GLOBALS['mail'] = array();
$GLOBALS['posts_query'] = array(); $GLOBALS['next_id'] = 100; $GLOBALS['routes'] = array();
$GLOBALS['scheduled'] = array(); $GLOBALS['cleared'] = array();
$GLOBALS['fake_llm'] = array( 'fit' => 'yes', 'score' => 80, 'advice' => 'approve', 'reason' => 'fit', 'summary' => 's', 'pitch' => 'p' );

class WP_Error {
	private $code; private $message;
	public function __construct( $c = '', $m = '', $d = array() ) { $this->code = $c; $this->message = $m; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}
class TDT_Test_Response {
	public $data; public $headers = array();
	public function __construct( $d ) { $this->data = $d; }
	public function header( $k, $v ) { $this->headers[ $k ] = $v; }
}

function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function apply_hooks( $h ) { $args = array_slice( func_get_args(), 1 ); $out = null; foreach ( $GLOBALS['hooks'][ $h ] ?? array() as $cb ) { $out = call_user_func_array( $cb, $args ); } return $out; }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opts'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['trans'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['trans'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['trans'][ $k ] ); return true; }
function wp_parse_args( $a, $d ) { return array_merge( (array) $d, (array) $a ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function wp_date( $f, $ts = null ) { return date( $f, $ts ?: time() ); }
function wp_next_scheduled( $h ) { return ( $h === 'tdt_sugg_cron_event' && ! in_array( $h, $GLOBALS['cleared'] ?? array(), true ) ) ? time() + 86400 : false; }
function wp_get_schedule( $h ) { return 'tdt_sugg_5day'; }
function wp_schedule_event( $t, $r, $h ) { $GLOBALS['scheduled'][] = array( $t, $r, $h ); return true; }
function wp_clear_scheduled_hook( $h ) { $GLOBALS['cleared'][] = $h; return true; }
function register_post_type( $t, $a ) { return true; }
function add_shortcode( $t, $cb ) { $GLOBALS['hooks']['shortcode_' . $t] = array( $cb ); }
function add_submenu_page() { return 'x'; }
function add_meta_box() { return true; }
function register_rest_route( $ns, $route, $args ) { $GLOBALS['routes'][ $ns . $route ] = $args; return true; }
function rest_ensure_response( $d ) { return new TDT_Test_Response( $d ); }
function wp_insert_post( $a, $err = false ) { $id = ++$GLOBALS['next_id']; $GLOBALS['posts'][ $id ] = (object) array( 'ID' => $id, 'post_type' => $a['post_type'], 'post_title' => $a['post_title'] ?? '', 'post_status' => $a['post_status'] ?? 'publish' ); return $id; }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function get_posts( $q ) { return $GLOBALS['posts_query'] ?? array(); }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function get_post_type( $id ) { return $GLOBALS['posts'][ $id ]->post_type ?? ''; }
function get_post_status( $id ) { return $GLOBALS['posts'][ $id ]->post_status ?? 'publish'; }
function get_the_title( $p ) { return is_object( $p ) ? $p->post_title : ( $GLOBALS['posts'][ $p ]->post_title ?? '' ); }
function get_the_date( $f, $id ) { return date( $f ); }
function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; return true; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); return true; }
function current_time( $t ) { return date( 'Y-m-d H:i:s' ); }
function current_user_can( $c ) { return true; }
function get_current_screen() { return (object) array( 'post_type' => $GLOBALS['screen_pt'] ?? '' ); }
function admin_url( $p = '' ) { return 'https://thedesigntools.site/wp-admin/' . $p; }
function home_url( $p = '/' ) { return 'https://thedesigntools.site' . $p; }
function rest_url( $p = '' ) { return 'https://thedesigntools.site/wp-json/' . $p; }
function wp_nonce_url( $u, $a ) { return $u . '&_wpnonce=test'; }
function wp_nonce_field( $a ) { echo '<input name="_wpnonce" value="test">'; }
function check_admin_referer( $a ) { return true; }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : stripslashes( (string) $v ); }
function sanitize_text_field( $t ) { return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( (string) $t ); }
function sanitize_email( $t ) { return filter_var( (string) $t, FILTER_SANITIZE_EMAIL ); }
function sanitize_key( $t ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $t ) ); }
function esc_url_raw( $u ) { return trim( (string) $u ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_js( $t ) { return addslashes( (string) $t ); }
function wp_parse_url( $u, $c = -1 ) { $p = parse_url( (string) $u ); if ( -1 === $c ) { return $p; } $names = array( 'scheme', 'host', 'port', 'user', 'pass', 'path', 'query', 'fragment' ); return $p[ $names[ $c ] ?? '' ] ?? false; }
function wp_json_encode( $a ) { return json_encode( $a ); }
function is_email( $t ) { return (bool) filter_var( (string) $t, FILTER_VALIDATE_EMAIL ); }
function get_terms( $a ) { return array(); }
function is_admin() { return false; }
function absint( $i ) { return abs( (int) $i ); }
function checked( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' checked="checked"' : ''; }
function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected="selected"' : ''; }
function submit_button( $t ) { echo '<p>' . esc_attr( $t ) . '</p>'; }
function wp_mail( $to, $s, $b, $h = '' ) { $GLOBALS['mail'][] = array( 'to' => $to, 'subject' => $s, 'body' => $b ); return true; }
function wp_die( $m ) { throw new Exception( 'wp_die: ' . $m ); }
function wp_safe_redirect( $u ) { return true; }
function get_edit_post_link( $id, $ctx = 'display' ) { return 'https://thedesigntools.site/wp-admin/post.php?post=' . $id; }
function add_query_arg( $a, $u = '' ) { return $u . '?' . http_build_query( (array) $a ); }
function wp_hash( $d ) { return hash_hmac( 'sha256', (string) $d, 'test-salt' ); }
function wp_generate_password( $len = 12, $sp = true, $x = true ) { return substr( md5( uniqid( '', true ) ), 0, (int) $len ); }

/* Cross-snippet fakes. */
function tdt_client_ip() { return '203.0.113.10'; }
function tdt_rate_limit_ok( $b, $l, $w ) { return true; }
function tdt_ca_llm( $s, $u, $j = true ) { return json_encode( $GLOBALS['fake_llm'] ); }
function tdt_ca_extract_json( $t ) { return json_decode( (string) $t, true ); }
function tdt_sub_send( $to, $subj, $body, $reply ) { $GLOBALS['mail'][] = array( 'to' => $to, 'subject' => $subj, 'body' => $body ); return 'hostinger'; }
function tdt_sub_log_mail( $e ) { $GLOBALS['mail_log'][] = $e; return true; }
function tdt_agent_mvp() { return '$1.99'; }
function tdt_sub_deny_reason_text( $k ) { return array( 'duplicate' => 'dup text', 'offtopic' => 'offtopic text', 'untestable' => 'untestable text', 'quality' => 'quality text' )[ $k ] ?? ''; }
function tdt_subx_find_tools( $n, $u, $l ) { return array( array( 'title' => 'PaletteLab', 'url' => 'https://thedesigntools.site/tools/palettelab/' ) ); }
function tdt_sub_turnstile_enabled() { return false; }
function tdt_sub_turnstile_verify( $t ) { return true; }
function tdt_sub_settings() { return array( 'turnstile_site_key' => '' ); }

eval( file_get_contents( __DIR__ . '/snippet_journey_core.php' ) );
eval( file_get_contents( __DIR__ . '/snippet_tool_suggestions.php' ) );
apply_hooks( 'rest_api_init' );

$fail = 0;
function ok( $cond, $label ) { global $fail; echo ( $cond ? '  PASS  ' : '  FAIL  ' ) . $label . "\n"; if ( ! $cond ) { $fail++; } }
function last_mail() { return end( $GLOBALS['mail'] ) ?: array(); }
function seed( $over = array() ) {
	$id = ++$GLOBALS['next_id'];
	$GLOBALS['posts'][ $id ] = (object) array( 'ID' => $id, 'post_type' => 'tdt_suggestion', 'post_title' => 'Seed' );
	$GLOBALS['meta'][ $id ] = array_merge( array(
		'_tdt_sg_state' => 'approved', '_tdt_sg_name' => 'PaletteLab', '_tdt_sg_url' => 'https://palette.lab/',
		'_tdt_sg_desc' => 'Colour palette generator for brand designers.', '_tdt_sg_email' => 'maker@palette.lab',
		'_tdt_sg_category' => 'graphic-design', '_tdt_sg_source' => 'human-form',
		'_tdt_sg_relationship' => 'maker', '_tdt_sg_journey_v2' => '1', '_tdt_sg_ref' => tdt_journey_ref( $id ),
	), $over );
	return $id;
}
function flags_on() {
	$GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] = array(
		'receipt_email' => 1, 'relationship_flow' => 1, 'signed_prefill' => 1,
		'correction_links' => 1, 'fit_check' => 1, 'fit_check_llm' => 1,
	);
}

echo "== kill switches (default OFF) ==\n";
unset( $GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] );
$f = tdt_journey_flags();
$all_off = true; foreach ( $f as $v ) { if ( $v ) { $all_off = false; } }
ok( $all_off, 'every new flag defaults OFF' );
flags_on();
ok( tdt_journey_flag( 'signed_prefill' ) && ! tdt_journey_flag( 'i18n_emails' ), 'flags are independent' );

echo "== signed tokens ==\n";
$tok = tdt_journey_token( 'approval', array( 'id' => 7 ), 3600 );
ok( is_array( tdt_journey_token_read( $tok, 'approval' ) ), 'valid token round-trips' );
ok( 7 === (int) ( tdt_journey_token_read( $tok, 'approval' )['id'] ?? 0 ), 'token carries suggestion id' );
ok( null === tdt_journey_token_read( $tok . 'x', 'approval' ), 'tampered token rejected' );
ok( null === tdt_journey_token_read( $tok, 'preview' ), 'wrong purpose rejected' );
$expired = tdt_journey_token( 'approval', array( 'id' => 7 ), -10 );
ok( null === tdt_journey_token_read( $expired, 'approval' ), 'expired token rejected' );

echo "== rate limits ==\n";
$GLOBALS['trans'] = array();
ok( tdt_journey_email_ok( 'someone@example.com' ), 'receipt 1 allowed' );
ok( tdt_journey_email_ok( 'someone@example.com' ), 'receipt 2 allowed' );
ok( ! tdt_journey_email_ok( 'someone@example.com' ), 'receipt 3 refused (2/day)' );
ok( tdt_journey_email_ok( 'other@example.com' ), 'per-email buckets independent' );

echo "== receipt content ==\n";
$GLOBALS['mail'] = array(); $rid = seed();
ok( tdt_sg_receipt( $rid ), 'receipt sent' );
$m = last_mail();
ok( false !== strpos( $m['body'], tdt_journey_ref( $rid ) ), 'receipt carries reference' );
ok( false !== strpos( $m['body'], 'PaletteLab' ), 'receipt carries tool name' );
ok( false !== strpos( $m['body'], 'Not you? Ignore this email.' ), 'receipt has the ignore line' );
ok( false === strpos( $m['body'], '/submit-tool/' ) && false === strpos( $m['body'], 'maker@palette.lab' ), 'receipt has no action link or personal email' );

echo "== relationship branching ==\n";
$mid = seed( array( '_tdt_sg_relationship' => 'maker' ) );
$iid = seed( array( '_tdt_sg_relationship' => 'iuse' ) );
$aid = seed( array( '_tdt_sg_relationship' => 'agent' ) );
$mk = tdt_sg_compose_email( $mid, 'approve' );
$iu = tdt_sg_compose_email( $iid, 'approve' );
$ag = tdt_sg_compose_email( $aid, 'approve' );
ok( false !== strpos( $mk['body'], '?sg=' ), 'maker approval uses signed link' );
ok( false === strpos( $iu['body'], '$1.99' ) && false !== strpos( $iu['body'], '?sg=' ) && false !== strpos( $iu['body'], 'does not create a listing or ask you to pay' ), 'fan approval makes no payment ask but gets the forward-to-maker token link' );
ok( false !== strpos( $ag['body'], 'forward this' ), 'agent approval asks to forward' );

echo "== prefill endpoint privacy ==\n";
$route = $GLOBALS['routes']['tdt-sub/v1/prefill'];
$call = $route['callback'];
class TDT_Test_Request {
	public $p; public function __construct( $p ) { $this->p = $p; }
	public function get_param( $k ) { return $this->p[ $k ] ?? null; }
}
$good = $call( new TDT_Test_Request( array( 'sg' => tdt_journey_token( 'approval', array( 'id' => $mid ) ) ) ) );
ok( is_object( $good ) && empty( $good->data['email'] ) && empty( $good->data['submitter_email'] ), 'prefill returns no email' );
ok( isset( $good->data['tool_name'] ) && 'PaletteLab' === $good->data['tool_name'], 'prefill returns maker tool fields' );
ok( false !== strpos( json_encode( $good->data ), 'PaletteLab' ) && false === strpos( json_encode( $good->data ), 'maker@palette.lab' ), 'prefill never leaks suggester email on fan path' );
ok( isset( $good->headers['Cache-Control'] ) && false !== strpos( $good->headers['Cache-Control'], 'no-store' ), 'prefill is no-store' );
$bad = $call( new TDT_Test_Request( array( 'sg' => tdt_journey_token( 'preview', array( 'id' => $mid ) ) ) ) );
ok( is_wp_error( $bad ), 'prefill rejects wrong-purpose token' );
$tampered = $call( new TDT_Test_Request( array( 'sg' => 'garbage.token' ) ) );
ok( is_wp_error( $tampered ), 'prefill rejects tampered token' );
ok( ! empty( $GLOBALS['meta'][ $mid ]['_tdt_sg_opened_at'] ), 'opening the link records opened_at' );

echo "== linkage and legacy ==\n";
$sub = ++$GLOBALS['next_id'];
$GLOBALS['posts'][ $sub ] = (object) array( 'ID' => $sub, 'post_type' => 'tdt_submission' );
ok( tdt_journey_link_conversion( $mid, $sub ), 'conversion links both records' );
ok( 'converted' === get_post_meta( $mid, '_tdt_sg_state', true ), 'suggestion state becomes converted' );
ok( $sub === (int) get_post_meta( $mid, '_tdt_sg_converted_submission', true ), 'suggestion points at submission' );
ok( $mid === (int) get_post_meta( $sub, '_tdt_sub_from_suggestion', true ), 'submission points at suggestion' );
unset( $GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] );
$legacy = ++$GLOBALS['next_id'];
$GLOBALS['posts'][ $legacy ] = (object) array( 'ID' => $legacy, 'post_type' => 'tdt_suggestion' );
$GLOBALS['meta'][ $legacy ] = array( '_tdt_sg_state' => 'approved', '_tdt_sg_name' => 'OldTool', '_tdt_sg_email' => 'old@example.com' );
$legacy_mail = tdt_sg_compose_email( $legacy, 'approve' );
ok( false !== strpos( $legacy_mail['body'], '?suggest=OldTool' ), 'legacy record keeps legacy approve email with flags OFF' );
ok( false !== strpos( $legacy_mail['subject'], 'publish it in minutes' ), 'legacy wording unchanged with flags OFF' );

echo "== stale approval expiry ==\n";
flags_on();
$old = seed( array( '_tdt_sg_state' => 'approved', '_tdt_sg_decided_at' => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ) ) );
$legacy_old = seed( array( '_tdt_sg_state' => 'approved', '_tdt_sg_decided_at' => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ), '_tdt_sg_journey_v2' => '' ) );
unset( $GLOBALS['meta'][ $legacy_old ]['_tdt_sg_journey_v2'] );
$GLOBALS['posts_query'] = array( $old ); // stub get_posts cannot evaluate meta_query
ok( 1 === tdt_journey_expire_stale(), 'stale v2 approval expires' );
$GLOBALS['posts_query'] = array();
ok( 'expired' === get_post_meta( $old, '_tdt_sg_state', true ), 'expired state recorded' );
ok( 'approved' === get_post_meta( $legacy_old, '_tdt_sg_state', true ), 'legacy approval never mutated' );
ok( ! empty( $GLOBALS['hooks']['tdt_sugg_cron_event'] ), 'expiry hooked to the daily suggestion cron' );

echo "== daily cron and spec ==\n";
$GLOBALS['scheduled'] = array(); $GLOBALS['cleared'] = array();
flags_on();
tdt_sg_schedule();
ok( ! empty( $GLOBALS['scheduled'] ) && 'daily' === $GLOBALS['scheduled'][0][1], 'cron now schedules daily' );
ok( ! empty( $GLOBALS['cleared'] ) && in_array( 'tdt_sugg_cron_event', $GLOBALS['cleared'], true ), 'legacy 5-day event is cleared' );
$spec = tdt_sg_spec();
ok( false === strpos( json_encode( $spec ), 'ui-ux' ), 'stale ui-ux category hint removed' );
ok( false !== strpos( $spec['decision_by'], '5 days' ), 'single timing promise in spec' );

echo "== source contracts (corrections never reach paid form) ==\n";
$src329 = file_get_contents( __DIR__ . '/snippet_tool_rendering_329.php' );
$srccompare = file_get_contents( __DIR__ . '/snippet_tool_compare.php' );
ok( false !== strpos( $src329, 'data-tdt-bug-open' ) && false !== strpos( $src329, '/maker/?claim=' ), '329 has free correction + claim paths' );
ok( false !== strpos( $srccompare, "home_url( '/suggest-tool/' )" ), 'compare routes to free suggest form' );

echo "== field handoff (suggest -> paid form) ==\n";
$stored = tdt_sg_store( array( 'name' => 'Array Test', 'url' => 'https://example.com/', 'desc' => 'A design tool for teams.', 'email' => 'x@example.com', 'platforms' => array( 'web', 'mac' ) ), 'human-form' );
ok( is_string( get_post_meta( $stored, '_tdt_sg_platforms', true ) ) && '["web","mac"]' === get_post_meta( $stored, '_tdt_sg_platforms', true ), 'store keeps platform arrays as JSON' );
$hand = seed( array(
	'_tdt_sg_price' => 'freemium', '_tdt_sg_why' => 'Built for brand designers.',
	'_tdt_sg_starting_price' => '12', '_tdt_sg_free_plan' => '1',
	'_tdt_sg_platforms' => array( 'web', 'mac' ), '_tdt_sg_state' => 'pending',
) );
$hand_call = $GLOBALS['routes']['tdt-sub/v1/prefill']['callback'];
$hand_out = $hand_call( new TDT_Test_Request( array( 'sg' => tdt_journey_token( 'approval', array( 'id' => $hand ) ) ) ) );
ok( 'freemium' === $hand_out->data['tool_price'] && 'Built for brand designers.' === $hand_out->data['tool_why'], 'prefill carries pricing and why' );
ok( array( 'web', 'mac' ) === $hand_out->data['tool_platforms'], 'prefill carries platforms' );
ok( false === strpos( json_encode( $hand_out->data ), '@' ), 'handoff still carries no email' );
$s568b = file_get_contents( __DIR__ . '/snippet_tool_suggestions.php' );
$s329b = file_get_contents( __DIR__ . '/snippet_tool_rendering_329.php' );
ok( false !== strpos( $s568b, 'handoff_url' ) && false !== strpos( $s568b, 'sug_why' ), 'suggest form collects publish fields and returns handoff URL' );
ok( false !== strpos( $s329b, "tool_price: 'tool_price'" ) && false !== strpos( $s329b, 'tool_platforms' ), 'paid form prefills the handed-over fields' );

echo "== suggest-page disclosure ==\n";
unset( $GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] );
ok( ! tdt_journey_flag( 'suggest_disclosure' ), 'suggest_disclosure defaults OFF' );
$scb = $GLOBALS['hooks']['shortcode_tdt_suggest_tool_form'][0];
ob_start(); $off_html = $scb(); ob_get_clean();
ok( false === strpos( $off_html, 'How this works' ) && false !== strpos( $off_html, 'A suggestion is free and creates no listing' ), 'flags OFF keeps legacy suggest form' );
$GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] = array( 'suggest_disclosure' => 1 );
ob_start(); $on_html = $scb(); ob_get_clean();
ok( false !== strpos( $on_html, 'How this works' ) && false !== strpos( $on_html, 'A suggestion never creates a listing' ), 'disclosure explains suggestion is only a fit check' );
ok( false !== strpos( $on_html, 'one-time $1.99' ) && false !== strpos( $on_html, '/submit-tool/' ), 'disclosure states $1.99 and links to instant listing' );
ok( false !== strpos( $on_html, 'Suggesting is free; publishing is not' ), 'form note makes the paid step explicit' );
ok( false === strpos( $on_html, '/submit-tool/?suggest=' ), 'disclosure does not send corrections to the paid form' );
$s568 = file_get_contents( __DIR__ . '/snippet_tool_suggestions.php' );
ok( false !== strpos( $s568, 'Suggesting is free and is only a fit check' ), 'auto-created page intro updated for fresh installs' );

echo "\n" . ( $fail ? "FAILED: $fail assertion(s)\n" : "ALL PASS\n" );
exit( $fail ? 1 : 0 );
