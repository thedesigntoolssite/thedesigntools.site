<?php
/**
 * Offline smoke test for snippet_i18n.php — no WordPress.
 *
 *   php scripts-wp/test_i18n.php
 *
 * Stubs the WP surface and a minimal Journey core, then asserts:
 *   1. English fallback with no Polylang functions at all
 *   2. escaping helpers
 *   3. strings registered once on init under the 'tdt-journey' domain
 *   4. translation lookup through Polylang + per-request cache
 *   5. current language / JS lang param sanitised to a published locale
 *   6. language storage on _tdt_sg_lang / _tdt_sub_lang, sanitised
 *   7. email copy: flag OFF stays English; flag ON honours en/es stored
 *      language with an English fallback for the other published locales
 *
 * Polylang stubs are installed only after phase 1, so the function_exists()
 * fallback is exercised for real in the same process.
 */

error_reporting( E_ALL );
define( 'ABSPATH', '/tmp/' );

$GLOBALS['hooks']          = array();
$GLOBALS['meta']           = array();
$GLOBALS['flags']          = array(); // every flag OFF by default
$GLOBALS['pll_strings']    = array();
$GLOBALS['pll_translations'] = array();
$GLOBALS['pll_lang']       = 'en';

function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function apply_hooks( $h ) { $args = array_slice( func_get_args(), 1 ); $out = null; foreach ( $GLOBALS['hooks'][ $h ] ?? array() as $cb ) { $out = call_user_func_array( $cb, $args ); } return $out; }
function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; return true; }
function sanitize_key( $t ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $t ) ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }

/* Minimal Journey core stand-in (flags default OFF, English copy). */
function tdt_journey_flag( $key ) { return ! empty( $GLOBALS['flags'][ $key ] ); }
function tdt_journey_copy() {
	return array(
		'relationship_label'  => 'Your connection to this tool',
		'receipt_subject'     => 'We received your suggestion: {tool} ({ref})',
		'receipt_body'        => "Hi,\n\nWe received your suggestion for {tool}. Your reference is {ref}.\n\n— The Design Tools\n",
		'success'             => 'Saved. Reference {ref}. Next: we check it against our curation standards, we email the decision to {email}, then an approved tool can be published from a prefilled form.',
		'approve_maker_subject' => 'Good news: {tool} fits The Design Tools',
		'reject_subject'      => 'About your suggestion of {tool}',
		'correction_reader'   => 'Spot something wrong? Submit a correction',
		'prefill_unavailable' => 'This link has expired or has already been used. You can still publish the tool from the public form.',
	);
}
function tdt_journey_copy_line( $key ) {
	$copy = tdt_journey_copy();
	return isset( $copy[ $key ] ) ? (string) $copy[ $key ] : '';
}

eval( file_get_contents( __DIR__ . '/snippet_i18n.php' ) );

$fail = 0;
function ok( $cond, $label ) { global $fail; echo ( $cond ? '  PASS  ' : '  FAIL  ' ) . $label . "\n"; if ( ! $cond ) { $fail++; } }

/** Nested declarations become global only when this runs — keeps phase 1 real. */
function install_polylang_stubs() {
	if ( function_exists( 'pll_translate_string' ) ) { return; }
	function pll_register_string( $name, $string, $domain = 'polylang', $multiline = false ) {
		$GLOBALS['pll_strings'][] = array( 'name' => (string) $name, 'string' => (string) $string, 'domain' => (string) $domain );
	}
	function pll_translate_string( $string, $lang, $domain = 'polylang' ) {
		$key = $lang . '|' . $string;
		return array_key_exists( $key, $GLOBALS['pll_translations'] ) ? $GLOBALS['pll_translations'][ $key ] : $string;
	}
	function pll_current_language( $type = 'slug' ) { return $GLOBALS['pll_lang']; }
}

echo "== English fallback, no Polylang ==\n";
ok( ! function_exists( 'pll_translate_string' ), 'Polylang stubs absent in phase 1' );
ok( 'Hello world' === tdt_t( 'fallback_key', 'Hello world' ), 'tdt_t returns English with no Polylang' );
ok( 'en' === tdt_journey_lang_current(), 'current language is en with no Polylang' );
ok( 'en' === tdt_journey_lang_param(), 'JS lang param is en with no Polylang' );
ok( 0 === tdt_journey_i18n_register_strings(), 'nothing registered with no Polylang' );
ok( 'I make this tool' === tdt_t( 'relationship_maker', 'I make this tool', 'journey-copy' ), 'context argument does not change English fallback' );
ok( '&lt;b&gt;A&lt;/b&gt;' === tdt_te( 'esc_key', '<b>A</b>' ), 'tdt_te escapes HTML' );
ok( 'a&quot;b' === tdt_ta( 'attr_key', 'a"b' ), 'tdt_ta escapes attributes' );
ok( 'We received your suggestion: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'es' ), 'flag OFF keeps English even with es stored' );

echo "== Polylang present: registration + translation ==\n";
install_polylang_stubs();
$GLOBALS['pll_lang'] = 'es_ES'; // a locale variant, must sanitise to 'es'
$GLOBALS['pll_translations']['es|Hello world'] = 'Hola mundo';
$GLOBALS['pll_translations']['es|Receipt subject'] = 'Asunto de recibo';
apply_hooks( 'init' );
ok( count( $GLOBALS['pll_strings'] ) >= 5, 'init registered the core copy strings' );
$registered_ok = false;
foreach ( $GLOBALS['pll_strings'] as $row ) {
	if ( 'receipt_subject' === $row['name'] && 'tdt-journey' === $row['domain'] ) { $registered_ok = true; }
}
ok( $registered_ok, 'registered under the tdt-journey domain' );
$before = count( $GLOBALS['pll_strings'] );
apply_hooks( 'init' );
ok( $before === count( $GLOBALS['pll_strings'] ), 'strings registered once (second init is a no-op)' );
ok( 'Hola mundo' === tdt_t( 'greeting', 'Hello world' ), 'translation lookup uses current es language' );
$GLOBALS['pll_translations']['es|Hello world'] = 'OTRO VALOR';
ok( 'Hola mundo' === tdt_t( 'greeting', 'Hello world' ), 'translation cached per request' );
ok( 'Untranslated source' === tdt_t( 'untranslated', 'Untranslated source' ), 'missing translation falls back to English source' );

echo "== language param + storage ==\n";
ok( 'es' === tdt_journey_lang_param(), 'JS lang param is the sanitised slug es' );
ok( false === strpos( tdt_journey_lang_param(), '|' ), 'lang param carries no token' );
foreach ( array( 'en', 'es', 'de', 'fr', 'pt', 'ja', 'zh', 'ta' ) as $locale ) {
	ok( $locale === tdt_journey_lang_sanitize( $locale ), "published locale $locale accepted" );
}
ok( 'zh' === tdt_journey_lang_sanitize( 'zh_CN' ), 'zh_CN -> zh' );
ok( 'pt' === tdt_journey_lang_sanitize( 'pt-BR' ), 'pt-BR -> pt' );
ok( 'en' === tdt_journey_lang_sanitize( 'xx' ), 'unknown locale -> en' );
ok( 'es' === tdt_journey_lang_store( 1, 'suggestion', 'es_ES' ), 'suggestion lang stored + sanitised' );
ok( 'es' === get_post_meta( 1, '_tdt_sg_lang', true ), 'wrote _tdt_sg_lang' );
ok( 'de' === tdt_journey_lang_store( 1, 'sub', 'de_AT' ), 'submission lang stored + sanitised' );
ok( 'de' === get_post_meta( 1, '_tdt_sub_lang', true ), 'wrote _tdt_sub_lang' );
ok( 'es' === tdt_journey_lang_of( 1 ), 'lang_of reads suggestion meta first' );
tdt_journey_lang_store( 2, 'submission', 'fr' );
ok( 'fr' === tdt_journey_lang_of( 2 ), 'lang_of reads submission meta when no suggestion meta' );
ok( 'en' === tdt_journey_lang_of( 3 ), 'lang_of defaults to en for a record with no lang meta' );
ok( 'en' === tdt_journey_lang_store( 3, 'sg', 'xx' ), 'store of invalid locale falls back to en' );
ok( false === tdt_journey_lang_store( 1, 'bogus', 'es' ), 'unknown kind is refused' );

echo "== email copy: stored language + flags ==\n";
$GLOBALS['flags'] = array(); // OFF again
ok( 'We received your suggestion: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'es' ), 'flag OFF: emails stay English' );
ok( 0 === strpos( tdt_journey_email_copy( 'receipt_body', 'es' ), 'Hi,' ), 'flag OFF: body stays English' );
$GLOBALS['flags']['i18n_emails'] = 1;
ok( 'We received your suggestion: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'en' ), 'en returns core line unchanged' );
ok( 'Recibimos tu sugerencia: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'es' ), 'es uses the human dictionary' );
ok( 'Recibimos tu sugerencia: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'es_ES' ), 'stored locale variant resolves to es' );
ok( 'We received your suggestion: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'de' ), 'de falls back to English (no machine translation)' );
ok( 'We received your suggestion: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', 'xx' ), 'unknown lang falls back to English' );
$es_body = tdt_journey_email_copy( 'receipt_body', 'es' );
ok( false !== strpos( $es_body, 'Hola' ) && false !== strpos( $es_body, '{tool}' ) && false !== strpos( $es_body, '{ref}' ), 'es body uses dictionary and preserves placeholders' );
ok( false !== strpos( tdt_journey_email_copy( 'success', 'es' ), '{email}' ), 'es success preserves the {email} placeholder' );
ok( 'Spot something wrong? Submit a correction' === tdt_journey_email_copy( 'correction_reader', 'de' ), 'locale without a dictionary keeps English' );
$GLOBALS['pll_lang'] = 'es';
ok( 'Recibimos tu sugerencia: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', '' ), 'empty lang uses the stored/current language' );
$GLOBALS['pll_lang'] = 'en';
ok( 'We received your suggestion: {tool} ({ref})' === tdt_journey_email_copy( 'receipt_subject', '' ), 'empty lang follows current en' );

echo "\n" . ( $fail ? "FAILED: $fail assertion(s)\n" : "ALL PASS\n" );
exit( $fail ? 1 : 0 );
