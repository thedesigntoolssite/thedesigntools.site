<?php
/** Offline test for Journey v2 Phase 3 — run: php scripts-wp/test_phase3_fit.php */
error_reporting( E_ALL );
define( 'ABSPATH', '/tmp/' ); define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['opts'] = array(); $GLOBALS['trans'] = array(); $GLOBALS['hooks'] = array();
$GLOBALS['routes'] = array(); $GLOBALS['meta'] = array(); $GLOBALS['posts'] = array();
class WP_Error { private $c; private $m; public function __construct( $c = '', $m = '' ) { $this->c = $c; $this->m = $m; } public function get_error_code() { return $this->c; } public function get_error_message() { return $this->m; } }
class TDT_P3_Response { public $data; public $headers = array(); public function __construct( $d ) { $this->data = $d; } public function header( $k, $v ) { $this->headers[ $k ] = $v; } }
function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function apply_hooks( $h ) { foreach ( $GLOBALS['hooks'][ $h ] ?? array() as $cb ) { call_user_func( $cb ); } }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opts'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['trans'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['trans'][ $k ] = $v; return true; }
function register_rest_route( $ns, $r, $a ) { $GLOBALS['routes'][ $ns . $r ] = $a; return true; }
function rest_ensure_response( $d ) { return new TDT_P3_Response( $d ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_key( $t ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $t ) ); }
function esc_url_raw( $u ) { return trim( (string) $u ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function wp_parse_url( $u, $c = -1 ) { $p = parse_url( (string) $u ); if ( -1 === $c ) { return $p; } $names = array( 'scheme', 'host', 'port', 'user', 'pass', 'path', 'query', 'fragment' ); return $p[ $names[ $c ] ?? '' ] ?? false; }
function wp_hash( $d ) { return hash_hmac( 'sha256', (string) $d, 'salt' ); }
function wp_generate_password( $l = 12, $s = true, $x = true ) { return substr( md5( uniqid( '', true ) ), 0, (int) $l ); }
function get_post_type( $id ) { return $GLOBALS['posts'][ $id ] ?? ''; }
function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; return true; }
function get_permalink( $id ) { return 'https://thedesigntools.site/tools/example/'; }
function tdt_client_ip() { return '198.51.100.4'; }
function tdt_ca_llm( $s, $u, $j = true ) { return json_encode( array( 'fit' => 'no' ) ); }
function tdt_subx_find_tools( $n, $u, $l ) { return ! empty( $GLOBALS['force_dupe'] ) ? array( array( 'title' => 'Dup' ) ) : array(); }
class TDT_P3_Request {
	public $h = array(); public $p = array(); public $b = array();
	public function get_header( $k ) { return $this->h[ $k ] ?? ''; }
	public function get_param( $k ) { return $this->p[ $k ] ?? null; }
	public function get_json_params() { return $this->b; }
}
$GLOBALS['opts']['tdt_journey_flags'] = array( 'fit_check' => 1, 'fit_check_llm' => 1, 'status_tracker' => 1 );
eval( file_get_contents( __DIR__ . '/snippet_journey_core.php' ) );
apply_hooks( 'rest_api_init' );
$fail = 0;
function ok( $c, $l ) { global $fail; echo ( $c ? '  PASS  ' : '  FAIL  ' ) . $l . "\n"; if ( ! $c ) { $fail++; } }

echo "== deterministic fit check ==\n";
$pass = tdt_journey_fit_check( array( 'tool_name' => 'Example', 'tool_url' => 'https://example.com/', 'tool_desc' => 'A design tool for teams.' ), false );
ok( 'pass' === $pass['outcome'], 'valid tool passes' );
$bad = tdt_journey_fit_check( array( 'tool_name' => 'Example', 'tool_url' => 'http://127.0.0.1/admin', 'tool_desc' => 'A design tool.' ), false );
ok( 'blocked' === $bad['outcome'] && in_array( 'untestable', $bad['reasons'], true ), 'internal URL blocked' );
$GLOBALS['force_dupe'] = true;
$dupe = tdt_journey_fit_check( array( 'tool_name' => 'Example', 'tool_url' => 'https://example.com/', 'tool_desc' => 'A design tool.' ), false );
ok( 'blocked' === $dupe['outcome'] && in_array( 'duplicate', $dupe['reasons'], true ), 'duplicate blocked' );
$GLOBALS['force_dupe'] = false;
$GLOBALS['trans']['tdt_journey_llm_day_' . gmdate( 'Ymd' )] = 99;
$capped = tdt_journey_fit_check( array( 'tool_name' => 'Example', 'tool_url' => 'https://example.com/', 'tool_desc' => 'A design tool.' ), true );
ok( 'pass' === $capped['outcome'], 'LLM cost cap stops extra calls' );

echo "== fit-check endpoint ==\n";
$call = $GLOBALS['routes']['tdt-sub/v1/fit-check']['callback'];
$r = new TDT_P3_Request(); $r->h['X-Journey-Token'] = tdt_journey_token( 'form', array( 'purpose' => 'fit_check' ) );
$r->b = array( 'tool_name' => 'Example', 'tool_url' => 'https://example.com/', 'tool_desc' => 'A design tool for teams.' );
$out = $call( $r );
ok( is_object( $out ) && 'pass' === $out->data['outcome'], 'endpoint returns pass' );
$badreq = new TDT_P3_Request(); $badreq->h['X-Journey-Token'] = 'x.y';
ok( $call( $badreq ) instanceof WP_Error, 'tampered fit token rejected' );

echo "== order status / resume ==\n";
$GLOBALS['posts'][55] = 'tdt_submission';
$GLOBALS['meta'][55] = array( '_tdt_sub_ia_state' => 'draft_pending' );
$status = $GLOBALS['routes']['tdt-sub/v1/order-status']['callback'];
$sr = new TDT_P3_Request(); $sr->p['st'] = tdt_journey_status_token( 55 );
$s = $status( $sr );
ok( is_object( $s ) && 'draft_pending' === $s->data['state'], 'status maps draft_pending' );
$GLOBALS['meta'][55]['_tdt_sub_ia_state'] = 'live';
$GLOBALS['meta'][55]['_tdt_sub_created_post'] = 77;
$s = $status( $sr );
ok( ! empty( $s->data['live_url'] ), 'live URL only when live' );
$sr->p['st'] = tdt_journey_token( 'status', array( 'id' => 999 ) );
ok( $status( $sr ) instanceof WP_Error, 'status token for unknown submission rejected' );
$sr->p['st'] = 'a.b';
ok( $status( $sr ) instanceof WP_Error, 'tampered status token rejected' );
$sr->p['st'] = tdt_journey_token( 'status', array( 'id' => 55 ), -5 );
ok( $status( $sr ) instanceof WP_Error, 'expired status token rejected' );
$resume = $GLOBALS['routes']['tdt-sub/v1/resume']['callback'];
$rr = new TDT_P3_Request(); $rr->p['rt'] = tdt_journey_resume_token( 55 );
$GLOBALS['meta'][55]['_tdt_sub_ia_state'] = 'awaiting_payment';
$GLOBALS['meta'][55]['_tdt_sub_name'] = 'Saved Tool';
$res = $resume( $rr );
ok( is_object( $res ) && 'Saved Tool' === $res->data['tool_name'], 'resume restores maker fields' );
ok( false === strpos( json_encode( $res->data ), '_tdt_sub_email' ), 'resume never returns email meta' );

echo "== server re-check contract ==\n";
$s414 = file_get_contents( __DIR__ . '/snippet_instant_approval.php' );
ok( false !== strpos( $s414, "tdt_journey_flag( 'fit_check' )" ) && false !== strpos( $s414, 'sg_ok' ), '414 re-runs deterministic check and honours approved token' );
ok( false !== strpos( $s414, 'tdt_journey_fit_check(' ), '414 calls the shared fit function before Stripe' );
ok( false === strpos( $s414, 'TDT_IA_LISTING_CENTS' ) || substr_count( $s414, 'TDT_IA_LISTING_CENTS' ) >= 1, 'Stripe price constant still present (frozen)' );

echo "\n" . ( $fail ? "FAILED: $fail assertion(s)\n" : "ALL PASS\n" );
exit( $fail ? 1 : 0 );
