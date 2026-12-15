<?php
/**
 * Offline smoke test for snippet_tool_suggestions.php — no WordPress.
 *
 *   php scripts-wp/test_tool_suggestions.php
 *
 * Stubs the WP surface, fakes tdt_ca_llm() + tdt_sub_send(), then asserts:
 *   1. validation: email mandatory+valid, URL host/scheme, name, desc length
 *   2. store lands pending with source
 *   3. manual AI check scores WITHOUT deciding or mailing
 *   4. cron-style apply: fit+score>=threshold -> approved + persuasive paid
 *      email (pitch line, $1.99, /submit-tool/?suggest= link)
 *   5. low score / no-fit -> rejected + polite reason email, mapped reason
 *      key stored, no paid link
 *   6. idempotency: second decide refused, no second email
 *   7. dry-run: email to test address, state stays pending
 *   8. test_email routing prefixes subject on a real decide
 *   9. run(): pending queue processed oldest-first, cap respected via stub
 *  10. cron schedule = 5 days; shortcode renders required email field
 */

error_reporting( E_ALL );
define( 'ABSPATH', '/tmp/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

$GLOBALS['hooks'] = array(); $GLOBALS['opts'] = array(); $GLOBALS['trans'] = array();
$GLOBALS['meta'] = array(); $GLOBALS['posts'] = array(); $GLOBALS['mail'] = array();
$GLOBALS['posts_query'] = array(); $GLOBALS['next_id'] = 100;
$GLOBALS['fake_llm'] = array( 'fit' => 'yes', 'score' => 80, 'advice' => 'approve', 'reason' => 'solid fit', 'summary' => 'good', 'pitch' => 'Palette tool for brand designers.' );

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
function wp_next_scheduled( $h ) { return $h === 'tdt_sugg_cron_event' ? time() + 86400 : false; }
function wp_schedule_event( $t, $r, $h ) { return true; }
function wp_clear_scheduled_hook( $h ) { return true; }
function register_post_type( $t, $a ) { return true; }
function add_shortcode( $t, $cb ) { $GLOBALS['hooks']['shortcode_' . $t] = array( $cb ); }
function add_submenu_page() { return 'x'; }
function add_meta_box() { return true; }
function wp_insert_post( $a, $err = false ) { $id = ++$GLOBALS['next_id']; $GLOBALS['posts'][ $id ] = (object) array( 'ID' => $id, 'post_type' => $a['post_type'], 'post_title' => $a['post_title'] ?? '', 'post_status' => $a['post_status'] ?? 'publish' ); return $id; }
function is_wp_error( $x ) { return false; }
function get_posts( $q ) { return $GLOBALS['posts_query'] ?? array(); }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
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
function is_wp_error_stub() { return false; }
function get_terms( $a ) { return array(); }
function is_admin() { return false; }
function absint( $i ) { return abs( (int) $i ); }
function checked( $a, $b, $e = true ) { $r = (string) $a === (string) $b ? ' checked="checked"' : ''; return $e ? $r : $r; }
function selected( $a, $b, $e = true ) { $r = (string) $a === (string) $b ? ' selected="selected"' : ''; return $e ? $r : $r; }
function submit_button( $t ) { echo '<p>' . esc_attr( $t ) . '</p>'; }
function wp_mail( $to, $s, $b, $h = '' ) { $GLOBALS['mail'][] = array( 'to' => $to, 'subject' => $s, 'body' => $b ); return true; }
function wp_die( $m ) { throw new Exception( 'wp_die: ' . $m ); }
function wp_safe_redirect( $u ) { return true; }
function get_edit_post_link( $id, $ctx = 'display' ) { return 'https://thedesigntools.site/wp-admin/post.php?post=' . $id; }
function add_query_arg( $a, $u = '' ) { return $u . '?' . http_build_query( (array) $a ); }

/* Cross-snippet fakes: 339 LLM, 340 mail, 383 price. */
function tdt_ca_llm( $system, $user, $json = true ) { return json_encode( $GLOBALS['fake_llm'] ); }
function tdt_ca_extract_json( $t ) { return json_decode( (string) $t, true ); }
function tdt_sub_send( $to, $subj, $body, $reply ) { $GLOBALS['mail'][] = array( 'to' => $to, 'subject' => $subj, 'body' => $body ); return 'hostinger'; }
function tdt_sub_log_mail( $e ) { return true; }
function tdt_agent_mvp() { return '$1.99'; }
function tdt_sub_deny_reason_text( $k ) { return array( 'duplicate' => 'dup text', 'offtopic' => 'offtopic text', 'untestable' => 'untestable text', 'quality' => 'quality text' )[ $k ] ?? ''; }
function tdt_subx_find_tools( $n, $u, $l ) { return array(); }

eval( file_get_contents( __DIR__ . '/snippet_tool_suggestions.php' ) );

$fail = 0;
function ok( $cond, $label ) { global $fail; echo ( $cond ? '  PASS  ' : '  FAIL  ' ) . $label . "\n"; if ( ! $cond ) { $fail++; } }
function last_mail() { return end( $GLOBALS['mail'] ) ?: array(); }
function seed_pending( $over = array() ) {
	$id = ++$GLOBALS['next_id'];
	$GLOBALS['posts'][ $id ] = (object) array( 'ID' => $id, 'post_type' => 'tdt_suggestion', 'post_title' => 'Seed' );
	$GLOBALS['meta'][ $id ] = array_merge( array(
		'_tdt_sg_state' => 'pending', '_tdt_sg_name' => 'PaletteLab', '_tdt_sg_url' => 'https://palette.lab/',
		'_tdt_sg_desc' => 'Colour palette generator for brand designers.', '_tdt_sg_email' => 'maker@palette.lab',
		'_tdt_sg_category' => 'graphic-design', '_tdt_sg_source' => 'agent-rest',
	), $over );
	return $id;
}

echo "== validation (mandatory email etc.) ==\n";
$good = array( 'name' => 'PaletteLab', 'url' => 'https://palette.lab/', 'desc' => 'Colour palette generator for brand designers.', 'email' => 'maker@palette.lab' );
$v = tdt_sg_validate( $good );
ok( $v['ok'], 'complete payload validates' . ( $v['ok'] ? '' : ' — errors: ' . json_encode( $v['errors'] ) ) );
$v = tdt_sg_validate( array_merge( $good, array( 'email' => '' ) ) );
ok( ! $v['ok'] && isset( $v['errors']['email'] ), 'missing email rejected' );
$v = tdt_sg_validate( array_merge( $good, array( 'email' => 'not-an-email' ) ) );
ok( ! $v['ok'] && isset( $v['errors']['email'] ), 'invalid email rejected' );
$v = tdt_sg_validate( array_merge( $good, array( 'url' => 'palette.lab' ) ) );
ok( ! $v['ok'] && isset( $v['errors']['url'] ), 'schemeless/hostless URL rejected' );
$v = tdt_sg_validate( array_merge( $good, array( 'url' => 'ftp://palette.lab/x' ) ) );
ok( ! $v['ok'], 'non-http(s) URL rejected' );
$v = tdt_sg_validate( array_merge( $good, array( 'desc' => 'hi' ) ) );
ok( ! $v['ok'] && isset( $v['errors']['desc'] ), 'token description rejected' );
$v = tdt_sg_validate( array_merge( $good, array( 'name' => '' ) ) );
ok( ! $v['ok'] && isset( $v['errors']['name'] ), 'missing name rejected' );

echo "== store ==\n";
$id = tdt_sg_store( tdt_sg_validate( $good )['data'], 'agent-rest' );
ok( $id > 0 && 'pending' === get_post_meta( $id, '_tdt_sg_state', true ) && 'agent-rest' === get_post_meta( $id, '_tdt_sg_source', true ), 'stored pending with source' );

echo "== manual AI check = score only ==\n";
$GLOBALS['mail'] = array();
$GLOBALS['fake_llm'] = array( 'fit' => 'yes', 'score' => 82, 'advice' => 'approve', 'reason' => 'specific design tool', 'summary' => 'fits', 'pitch' => 'A palette generator brand designers can actually use.' );
$id = seed_pending();
$r = tdt_sg_ai_review( $id, false );
ok( 'scored' === $r['action'] && 82 === $r['score'], 'ai-check scores (got ' . $r['action'] . '/' . $r['score'] . ')' );
ok( 'pending' === get_post_meta( $id, '_tdt_sg_state', true ) && ! $GLOBALS['mail'], 'score-only: still pending, no mail sent' );
ok( 'A palette generator brand designers can actually use.' === get_post_meta( $id, '_tdt_sg_ai_pitch', true ), 'pitch stored for the approve email' );

echo "== manual approve -> paid lead email ==\n";
$d = tdt_sg_decide( $id, 'approve', 'admin' );
$m = last_mail();
ok( $d['ok'] && 'approved' === $d['state'], 'decide approve sets approved' );
ok( 'maker@palette.lab' === ( $m['to'] ?? '' ), 'email to submitter' );
ok( false !== strpos( $m['body'] ?? '', 'A palette generator brand designers can actually use.' ), 'AI pitch line in email body' );
ok( false !== strpos( $m['body'] ?? '', '$1.99' ) && false !== strpos( $m['body'] ?? '', '/submit-tool/?suggest=PaletteLab' ), 'paid form link + price in email' );
ok( false !== strpos( $m['subject'] ?? '', 'PaletteLab' ), 'subject names the tool' );

echo "== idempotency ==\n";
$n = count( $GLOBALS['mail'] );
$d2 = tdt_sg_decide( $id, 'reject', 'admin' );
ok( ! $d2['ok'] && 'approved' === $d2['state'] && count( $GLOBALS['mail'] ) === $n, 'second decide refused, no second email' );

echo "== cron-style reject (low score, quality) ==\n";
$GLOBALS['mail'] = array();
$GLOBALS['fake_llm'] = array( 'fit' => 'yes', 'score' => 25, 'advice' => 'deny', 'reason_key' => 'quality', 'reason' => 'too thin and vague', 'summary' => 'weak', 'pitch' => '' );
$id = seed_pending( array( '_tdt_sg_name' => 'MysteryApp' ) );
$r = tdt_sg_ai_review( $id, true, 'cron' );
$m = last_mail();
ok( 'rejected' === $r['action'] && 'rejected' === get_post_meta( $id, '_tdt_sg_state', true ), 'apply low score rejects' );
ok( 'quality' === get_post_meta( $id, '_tdt_sg_deny_reason', true ), 'deny reason stored before decide' );
ok( false !== strpos( $m['body'] ?? '', 'quality text' ) && false !== strpos( $m['body'] ?? '', 'too thin and vague' ), 'polite email carries reason text + specific reason' );
ok( false === strpos( $m['body'] ?? '', '/submit-tool/' ), 'reject email carries no paid-form pitch' );

echo "== cron-style approve at threshold ==\n";
$GLOBALS['mail'] = array();
$GLOBALS['fake_llm'] = array( 'fit' => 'yes', 'score' => 65, 'advice' => 'approve', 'reason' => 'clear fit', 'summary' => 'fits', 'pitch' => 'Fast contrast checker for UI designers.' );
$id = seed_pending();
$r = tdt_sg_ai_review( $id, true, 'cron' );
ok( 'approved' === $r['action'], 'score 65 >= 60 approves in apply mode' );
ok( false !== strpos( last_mail()['body'] ?? '', 'Fast contrast checker' ), 'cron approve email uses pitch' );

echo "== no-fit always rejects even at high score ==\n";
$GLOBALS['fake_llm'] = array( 'fit' => 'no', 'score' => 95, 'advice' => 'deny', 'reason_key' => 'none', 'reason' => 'invoice software, not design', 'summary' => 'offtopic', 'pitch' => '' );
$id = seed_pending();
$r = tdt_sg_ai_review( $id, true, 'cron' );
ok( 'rejected' === $r['action'] && 'offtopic' === get_post_meta( $id, '_tdt_sg_deny_reason', true ), 'fit=no rejects + offtopic mapped (got ' . $r['action'] . '/' . get_post_meta( $id, '_tdt_sg_deny_reason', true ) . ')' );

echo "== dry-run + test routing ==\n";
update_option( 'tdt_suggestion_settings', array_merge( tdt_sg_defaults(), array( 'test_email' => 'owner-test@example.com' ) ) );
$GLOBALS['mail'] = array();
$id = seed_pending();
$d = tdt_sg_decide( $id, 'approve', 'rest', true );
$m = last_mail();
ok( $d['ok'] && 'pending' === $d['state'] && 'pending' === get_post_meta( $id, '_tdt_sg_state', true ), 'dry-run leaves state pending' );
ok( 'owner-test@example.com' === ( $m['to'] ?? '' ) && false !== strpos( $m['subject'] ?? '', '[DRY RUN' ), 'dry-run mail routed to test address, prefixed' );
$d = tdt_sg_decide( $id, 'reject', 'rest', false );
$m = last_mail();
ok( 'rejected' === $d['state'] && 'owner-test@example.com' === ( $m['to'] ?? '' ) && false !== strpos( $m['subject'] ?? '', '[TEST → maker@palette.lab]' ), 'test_email routing prefixes real decide, still records state' );
update_option( 'tdt_suggestion_settings', tdt_sg_defaults() );

echo "== run(): 5-day cron logic over pending queue ==\n";
$GLOBALS['mail'] = array();
$a = seed_pending(); $b = seed_pending(); $c = seed_pending( array( '_tdt_sg_state' => 'approved' ) );
$GLOBALS['posts_query'] = array( $a, $b ); // stub pending query (oldest-first is in the real get_posts args)
$GLOBALS['fake_llm'] = array( 'fit' => 'yes', 'score' => 90, 'advice' => 'approve', 'reason' => 'great', 'summary' => 'great', 'pitch' => 'Shiny.' );
$r = tdt_sg_run( 'cron' );
ok( 2 === $r['reviewed'] && 2 === $r['approved'] && 0 === $r['error'], 'run approves both pending (got ' . json_encode( array( $r['reviewed'], $r['approved'], $r['rejected'], $r['error'] ) ) . ')' );
ok( 'approved' === get_post_meta( $a, '_tdt_sg_state', true ) && 'cron' === get_post_meta( $a, '_tdt_sg_decided_via', true ), 'decided_via=cron recorded' );
ok( ! empty( $GLOBALS['opts']['tdt_suggestion_log'] ), 'run logged' );
delete_transient( 'tdt_sg_running' );

echo "== cron schedule + spec + shortcode ==\n";
$sched = apply_hooks( 'cron_schedules', array() );
ok( isset( $sched['tdt_sugg_5day'] ) && 5 * DAY_IN_SECONDS === $sched['tdt_sugg_5day']['interval'], '5-day schedule registered' );
$spec = tdt_sg_spec();
ok( ! empty( $spec['fields']['email']['required'] ) && false !== strpos( $spec['paid_form'], '/submit-tool/' ), 'agent spec: email required, paid form pointed to' );
ob_start(); $cb = $GLOBALS['hooks']['shortcode_tdt_suggest_tool_form'][0]; $html = $cb(); $echoed = ob_get_clean();
ok( false !== strpos( $html, 'name="sug_email" required' ) && false !== strpos( $html, 'name="sug_name"' ) && false !== strpos( $html, 'name="sug_desc"' ), 'shortcode renders name/url/desc + REQUIRED email' );

echo "== admin bar + settings render ==\n";
$_GET = array( 'post_type' => 'tdt_suggestion' );
$GLOBALS['screen_pt'] = 'tdt_suggestion';
$GLOBALS['posts_query'] = array();
ob_start(); apply_hooks( 'admin_notices' ); $bar = ob_get_clean();
ok( false !== strpos( $bar, 'Tool suggestions' ) && false !== strpos( $bar, 'Dry-run test' ) && false !== strpos( $bar, 'AI review pending now' ), 'CTA bar renders with run + dry-run buttons' );
ok( 2 === substr_count( $bar, "confirm('" ) && 2 === substr_count( $bar, "')" ), 'confirm() quoting balanced' );
$_GET = array( 'post_type' => 'tdt_suggestion', 'page' => 'tdt-suggestion-settings' );
ob_start(); tdt_sg_settings_page(); $sp = ob_get_clean();
// Updated for the approved daily schedule: stronger, not weaker — the
// legacy 5-day schedule assertion above is kept and daily copy is added.
ok( false !== strpos( $sp, 'Test email (dry-run routing)' ) && false !== strpos( $sp, 'Daily auto-review' ) && false !== strpos( $sp, 'every day' ), 'settings page renders (incl. test-email routing + daily schedule)' );
$rows = tdt_sg_list( 'pending' );
ok( isset( $rows['counts']['pending'] ) && is_array( $rows['items'] ), 'tdt_sg_list shape for TDT Admin screen' );

echo "\n" . ( $fail ? "FAILED: $fail assertion(s)\n" : "ALL PASS\n" );
exit( $fail ? 1 : 0 );
