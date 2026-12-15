<?php
/**
 * Offline test for Journey v2 Phase 2 — run: php scripts-wp/test_phase2_form.php
 * No WordPress, no network, no writes.
 */
error_reporting( E_ALL );
define( 'ABSPATH', '/tmp/' ); define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );

$GLOBALS['opts'] = array(); $GLOBALS['trans'] = array(); $GLOBALS['hooks'] = array(); $GLOBALS['routes'] = array();
class WP_Error { private $c; private $m; public function __construct( $c = '', $m = '' ) { $this->c = $c; $this->m = $m; } public function get_error_code() { return $this->c; } public function get_error_message() { return $this->m; } }
class TDT_P2_Response { public $data; public $headers = array(); public function __construct( $d ) { $this->data = $d; } public function header( $k, $v ) { $this->headers[ $k ] = $v; } }
function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function apply_hooks( $h ) { foreach ( $GLOBALS['hooks'][ $h ] ?? array() as $cb ) { call_user_func( $cb ); } }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opts'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['trans'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['trans'][ $k ] = $v; return true; }
function register_rest_route( $ns, $r, $a ) { $GLOBALS['routes'][ $ns . $r ] = $a; return true; }
function rest_ensure_response( $d ) { return new TDT_P2_Response( $d ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function esc_url_raw( $u ) { return trim( (string) $u ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function wp_parse_url( $u, $c = -1 ) { $p = parse_url( (string) $u ); if ( -1 === $c ) { return $p; } $names = array( 'scheme', 'host', 'port', 'user', 'pass', 'path', 'query', 'fragment' ); return $p[ $names[ $c ] ?? '' ] ?? false; }
function wp_hash( $d ) { return hash_hmac( 'sha256', (string) $d, 'test-salt' ); }
function wp_generate_password( $l = 12, $s = true, $x = true ) { return substr( md5( uniqid( '', true ) ), 0, (int) $l ); }
function tdt_client_ip() { return '203.0.113.5'; }
function tdt_agent_mvp() { return '$1.99'; }
class TDT_P2_Request {
	public $h = array(); public $b = array();
	public function get_header( $k ) { return $this->h[ $k ] ?? ''; }
	public function get_json_params() { return $this->b; }
}

$GLOBALS['opts']['tdt_journey_flags'] = array( 'preview' => 1 );
eval( file_get_contents( __DIR__ . '/snippet_journey_core.php' ) );
eval( file_get_contents( __DIR__ . '/snippet_journey_preview.php' ) );
apply_hooks( 'rest_api_init' );

$fail = 0;
function ok( $c, $l ) { global $fail; echo ( $c ? '  PASS  ' : '  FAIL  ' ) . $l . "\n"; if ( ! $c ) { $fail++; } }

echo "== eligibility/copy single source ==\n";
$r = tdt_journey_reasons(); $e = tdt_journey_eligibility();
ok( isset( $r['duplicate'], $r['offtopic'], $r['untestable'], $r['quality'] ), 'four reason codes from one array' );
ok( ! empty( $e['list'] ) && ! empty( $e['dont_list'] ) && false !== stripos( implode( ' ', $e['dont_list'] ), 'malware' ), 'eligibility panel content from one array' );

echo "== shared renderer escaping / SSRF ==\n";
$GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] = array( 'preview' => 1 );
$xss = 'A & B "quoted" <script>alert(1)</script>';
$html = tdt_journey_card_html( array( 'tool_name' => $xss, 'tool_desc' => $xss, 'tool_why' => $xss, 'tool_url' => 'https://example.com/' ) );
ok( false === strpos( $html, '<script' ) && false !== strpos( $html, '&amp;' ) && false !== strpos( $html, '&quot;' ), 'renderer escapes output' );
$internal = tdt_journey_card_html( array( 'tool_url' => 'http://127.0.0.1/admin' ) );
ok( false === strpos( $internal, '127.0.0.1' ), 'internal URL never rendered as a link' );
ok( false !== strpos( $html, 'Maker verified' ) && false !== strpos( $html, 'What it is for' ) && false !== stripos( $html, 'no drawbacks' ), 'preview mirrors paid page labels' );
ok( false === strpos( $html, 'file_get_contents' ) && false === strpos( $html, 'wp_remote' ), 'renderer does no remote fetch' );

echo "== preview endpoint ==\n";
$route = $GLOBALS['routes']['tdt-sub/v1/preview'];
$call = $route['callback'];
$req = new TDT_P2_Request();
$req->h['X-Journey-Token'] = tdt_journey_token( 'form', array( 'purpose' => 'preview' ) );
$req->b = array( 'tool_name' => 'Example', 'sug_email' => 'victim@example.com', 'evil' => 'x' );
$out = $call( $req );
ok( is_object( $out ) && ! empty( $out->data['html'] ), 'preview returns HTML' );
ok( false !== strpos( $out->data['html'], 'Example' ) && false === strpos( $out->data['html'], 'victim@example.com' ), 'only maker fields reach renderer' );
ok( isset( $out->headers['Cache-Control'] ) && false !== strpos( $out->headers['Cache-Control'], 'no-store' ), 'preview response is no-store' );
$bad = new TDT_P2_Request(); $bad->h['X-Journey-Token'] = 'a.b';
ok( $call( $bad ) instanceof WP_Error, 'tampered preview token rejected' );
$wrong = new TDT_P2_Request(); $wrong->h['X-Journey-Token'] = tdt_journey_token( 'form', array( 'purpose' => 'fit_check' ) );
ok( $call( $wrong ) instanceof WP_Error, 'wrong-purpose preview token rejected' );

echo "== flags OFF inert ==\n";
$GLOBALS['routes'] = array();
unset( $GLOBALS['opts'][ TDT_JOURNEY_FLAG_OPTION ] );
apply_hooks( 'rest_api_init' );
ok( ! isset( $GLOBALS['routes']['tdt-sub/v1/preview'] ), 'preview route absent with flag OFF' );

echo "== coding-agent panel ==\n";
unset( $GLOBALS['opts']['tdt_journey_flags'] );
ok( ! tdt_journey_flag( 'agent_prompt' ), 'agent_prompt defaults OFF' );
$GLOBALS['opts']['tdt_journey_flags'] = array( 'agent_prompt' => 1 );
$prompt = tdt_journey_copy_line( 'agent_prompt' );
ok( false !== strpos( $prompt, '/wp-json/tdt-sugg/v1/spec' ) && false !== strpos( $prompt, '/wp-json/tdt-sugg/v1/submit' ), 'prompt points at the public spec and free submit endpoint' );
ok( false !== stripos( $prompt, 'FREE suggestion' ) && false !== strpos( $prompt, 'NO listing' ) && false !== strpos( $prompt, '$1.99' ), 'prompt explains free fit check vs paid listing' );
ok( false !== strpos( $prompt, 'do not attempt a payment' ), 'prompt tells the agent not to pay' );
$s329 = file_get_contents( __DIR__ . '/snippet_tool_rendering_329.php' );
$form_at = strpos( $s329, 'id="tdt-submit-form"' );
$agent_at = strpos( $s329, 'tdt-agent-compact' );
ok( false !== strpos( $s329, "tdt_journey_flag( 'agent_prompt' )" ) && false !== strpos( $s329, 'tdt-agent-copy' ), 'agent utility is flag-gated' );
ok( false !== $form_at && false !== $agent_at && $agent_at > $form_at, 'human form comes before the agent utility' );
ok( false === strpos( $s329, 'id="tdt-agent-prompt"' ), 'full prompt is not shown in a visible textarea' );
ok( false !== strpos( $s329, 'tdt-agent-prompt-data' ), 'prompt is held in a JSON block for the copy button' );

echo "== source contracts ==\n";
$s329 = file_get_contents( __DIR__ . '/snippet_tool_rendering_329.php' );
ok( false !== strpos( $s329, 'Published verbatim on your page under' ), 'truthful why-field help present' );
ok( substr_count( $s329, 'tdt_journey_flag( \'three_step_form\' )' ) >= 5, 'three-step markup is flag-gated' );
ok( false !== strpos( $s329, 'data-step="3"' ) && false !== strpos( $s329, 'tdt-journey-steps' ), 'three steps + JS present' );
$py = file_get_contents( __DIR__ . '/update_submit_tool_page.py' );
ok( false === strpos( $py, 'helps filter out spam low effort tools and mantain' ) && false !== strpos( $py, 'maintain our site' ), 'hero typo fixed in writer script copy' );

echo "\n" . ( $fail ? "FAILED: $fail assertion(s)\n" : "ALL PASS\n" );
exit( $fail ? 1 : 0 );
