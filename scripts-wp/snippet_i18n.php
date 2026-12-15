/**
 * Journey v2 — i18n layer (placeholder snippet NEW-i18n)
 *
 * Load order: AFTER snippet_journey_core.php and BEFORE snippets 568
 * (suggestions), 329 (tool rendering) and 414 (instant approval).
 *
 * No output, no queries and no side effects at load time except registering
 * the init hook. Every translated behaviour is behind tdt_journey_flag(
 * 'i18n_emails' ), which defaults OFF: with the flag OFF every email stays in
 * English, exactly as today. Tool pages remain language-neutral.
 *
 * Polylang is optional. When its functions are absent, tdt_t() and the
 * language helpers degrade to English without errors. This file never
 * machine-translates and never touches legal/terms copy.
 *
 * Repo snippet convention: no leading <?php tag; callers prepend it.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

/**
 * The complete set of published locales. This is a DATA list only: all eight
 * are registered as published, but only en (source) and es (human-reviewed
 * dictionary below) are prioritised. de/fr/pt/ja/zh/ta fall back to English.
 */
function tdt_journey_published_locales() {
	return array( 'en', 'es', 'de', 'fr', 'pt', 'ja', 'zh', 'ta' );
}

/** Normalise "es_ES", "pt-BR", "EN" etc. to a published locale; else 'en'. */
function tdt_journey_lang_sanitize( $lang ) {
	$lang = strtolower( trim( (string) $lang ) );
	$lang = str_replace( array( '-', '@', ' ' ), '_', $lang );
	$parts = explode( '_', $lang );
	$lang = preg_replace( '/[^a-z]/', '', $parts[0] );
	return in_array( $lang, tdt_journey_published_locales(), true ) ? $lang : 'en';
}

/** True only when both Polylang functions we rely on actually exist. */
function tdt_journey_i18n_polylang() {
	return function_exists( 'pll_register_string' ) && function_exists( 'pll_translate_string' );
}

/**
 * Register a string exactly once per request with Polylang, under the
 * 'tdt-journey' domain. The English source is the value translators see.
 */
function tdt_journey_i18n_register_once( $key, $english, $context = '' ) {
	if ( ! tdt_journey_i18n_polylang() ) { return false; }
	if ( ! isset( $GLOBALS['tdt_journey_i18n_registered'] ) || ! is_array( $GLOBALS['tdt_journey_i18n_registered'] ) ) {
		$GLOBALS['tdt_journey_i18n_registered'] = array();
	}
	$id = $context . '|' . $key;
	if ( isset( $GLOBALS['tdt_journey_i18n_registered'][ $id ] ) ) { return false; }
	$GLOBALS['tdt_journey_i18n_registered'][ $id ] = true;
	pll_register_string( (string) $key, (string) $english, 'tdt-journey' );
	return true;
}

/**
 * Strings to register on init. The Journey v2 copy block is the single source
 * of truth (snippet_journey_core.php). Other strings catalogued in
 * docs/translations/tdt-strings-en.csv are registered lazily by tdt_t() when
 * a caller migrates them, so nothing is registered twice.
 */
function tdt_journey_i18n_source_strings() {
	$out = array();
	if ( function_exists( 'tdt_journey_copy' ) ) {
		foreach ( (array) tdt_journey_copy() as $key => $english ) {
			$out[ $key ] = array( 'en' => (string) $english, 'context' => 'journey-copy' );
		}
	}
	return $out;
}

/** Register all known strings once, on init. */
function tdt_journey_i18n_register_strings() {
	if ( ! tdt_journey_i18n_polylang() ) { return 0; }
	$n = 0;
	foreach ( tdt_journey_i18n_source_strings() as $key => $row ) {
		if ( tdt_journey_i18n_register_once( $key, $row['en'], $row['context'] ) ) { $n++; }
	}
	return $n;
}
if ( function_exists( 'add_action' ) ) { add_action( 'init', 'tdt_journey_i18n_register_strings' ); }

/**
 * Translate one string. Polylang-backed when available, English otherwise.
 * Translations are cached per request (per language + context + key).
 */
function tdt_t( $key, $english_default, $context = '' ) {
	$english = (string) $english_default;
	if ( ! tdt_journey_i18n_polylang() ) { return $english; }
	tdt_journey_i18n_register_once( $key, $english, $context );
	$lang = tdt_journey_lang_current();
	if ( ! isset( $GLOBALS['tdt_journey_i18n_cache'] ) || ! is_array( $GLOBALS['tdt_journey_i18n_cache'] ) ) {
		$GLOBALS['tdt_journey_i18n_cache'] = array();
	}
	$cache_key = $lang . '|' . $context . '|' . $key;
	if ( array_key_exists( $cache_key, $GLOBALS['tdt_journey_i18n_cache'] ) ) {
		return $GLOBALS['tdt_journey_i18n_cache'][ $cache_key ];
	}
	$translated = pll_translate_string( $english, $lang, 'tdt-journey' );
	if ( ! is_string( $translated ) || '' === $translated ) { $translated = $english; }
	$GLOBALS['tdt_journey_i18n_cache'][ $cache_key ] = $translated;
	return $translated;
}

/** Escaped translation helpers for direct output. */
function tdt_te( $key, $english_default, $context = '' ) {
	$text = tdt_t( $key, $english_default, $context );
	return function_exists( 'esc_html' ) ? esc_html( $text ) : htmlspecialchars( $text, ENT_QUOTES );
}
function tdt_ta( $key, $english_default, $context = '' ) {
	$text = tdt_t( $key, $english_default, $context );
	return function_exists( 'esc_attr' ) ? esc_attr( $text ) : htmlspecialchars( $text, ENT_QUOTES );
}

/** Current language slug; 'en' with no Polylang. */
function tdt_journey_lang_current() {
	if ( function_exists( 'pll_current_language' ) ) {
		$lang = pll_current_language( 'slug' );
		if ( is_string( $lang ) && '' !== $lang ) { return tdt_journey_lang_sanitize( $lang ); }
	}
	return 'en';
}

/** Language stored on a suggestion or submission; 'en' when unset/invalid. */
function tdt_journey_lang_of( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || ! function_exists( 'get_post_meta' ) ) { return 'en'; }
	foreach ( array( '_tdt_sg_lang', '_tdt_sub_lang' ) as $meta_key ) {
		$lang = get_post_meta( $post_id, $meta_key, true );
		if ( is_string( $lang ) && '' !== $lang ) { return tdt_journey_lang_sanitize( $lang ); }
	}
	return 'en';
}

/**
 * Store a language on the right record kind, sanitised to a published locale.
 * Returns the stored slug, or false for an unknown kind / missing WP API.
 */
function tdt_journey_lang_store( $post_id, $kind, $lang ) {
	$post_id = (int) $post_id;
	$kind = strtolower( trim( (string) $kind ) );
	$map = array(
		'sg'         => '_tdt_sg_lang',
		'suggestion' => '_tdt_sg_lang',
		'sub'        => '_tdt_sub_lang',
		'submission' => '_tdt_sub_lang',
	);
	if ( ! $post_id || ! isset( $map[ $kind ] ) || ! function_exists( 'update_post_meta' ) ) { return false; }
	$lang = tdt_journey_lang_sanitize( $lang );
	update_post_meta( $post_id, $map[ $kind ], $lang );
	return $lang;
}

/**
 * Language value for JS calls (e.g. wp_localize_script -> { lang: ... }).
 * A plain locale slug only — no form token is ever placed in HTML/JS.
 */
function tdt_journey_lang_param() {
	$lang = tdt_journey_lang_current();
	$lang = function_exists( 'sanitize_key' ) ? sanitize_key( $lang ) : preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $lang ) );
	return in_array( $lang, tdt_journey_published_locales(), true ) ? $lang : 'en';
}

/**
 * Translator-ready human dictionary for the Journey v2 copy keys, Spanish.
 * Hand-written, not machine-generated. Placeholders {tool} {ref} {email}
 * {link} {reason} {change} are preserved so tdt_journey_fill() still works.
 * Legal/terms text is deliberately not present here.
 */
function tdt_journey_i18n_es_copy() {
	return array(
		'relationship_label'   => 'Tu relación con esta herramienta',
		'relationship_help'    => 'Esto decide cómo te escribimos. Elige la opción que mejor se ajuste.',
		'relationship_maker'   => 'Creo esta herramienta',
		'relationship_iuse'    => 'La uso',
		'relationship_agent'   => 'La sugiero para su creador',
		'relationship_unknown' => 'No estoy seguro/a',

		'receipt_subject' => 'Recibimos tu sugerencia: {tool} ({ref})',
		'receipt_body'    => "Hola,\n\nRecibimos tu sugerencia para {tool}. Tu referencia es {ref}.\n\n"
			. "Revisamos cada sugerencia según nuestros criterios de selección y te enviamos la decisión a la dirección que nos diste, normalmente en un plazo de 5 días. Una sugerencia es gratuita y no crea ningún listado.\n\n"
			. "¿No eres tú? Ignora este correo.\n\n— The Design Tools\n",

		'success' => 'Guardado. Referencia {ref}. A continuación: la comprobamos según nuestros criterios de selección, te enviamos la decisión a {email} y, si se aprueba, la herramienta puede publicarse desde un formulario precumplimentado.',

		'approve_maker_subject' => 'Buenas noticias: {tool} encaja con The Design Tools',
		'approve_maker_body'    => "Hola,\n\n{tool} encaja con The Design Tools. Nos gustaría incluirla.\n\n"
			. "Una sugerencia no crea un listado. Puedes revisar los datos que ya tenemos y publicarla por un pago único de \$1.99 si quieres:\n{link}\n\n"
			. "Tu página aparecerá como un listado de pago «Maker Verified», redactado por nosotros en nuestro formato neutral, y puede publicarse sin una sección de inconvenientes.\n\n"
			. "¿No eres tú? Ignora este correo.\n\n— The Design Tools\n",

		'approve_agent_subject' => 'Buenas noticias: {tool} encaja con The Design Tools',
		'approve_agent_body'    => "Hola,\n\nLa herramienta que sugeriste, {tool}, encaja con The Design Tools. La sugeriste para su creador: reenvíale este correo.\n\n"
			. "Una sugerencia no crea un listado. El creador puede revisar los datos que ya tenemos y publicarla por un pago único de \$1.99:\n{link}\n\n"
			. "La página aparecerá como un listado de pago «Maker Verified», redactado por nosotros en nuestro formato neutral, y puede publicarse sin una sección de inconvenientes.\n\n"
			. "¿No eres tú? Ignora este correo.\n\n— The Design Tools\n",

		'approve_iuse_subject' => 'Tu sugerencia de {tool} encaja con The Design Tools',
		'approve_iuse_body'    => "Hola,\n\nLa herramienta que sugeriste, {tool}, encaja con The Design Tools. Dijiste que la usas: gracias; este correo solo comunica la decisión, no crea un listado ni te pide ningún pago.\n\n"
			. "Si conoces al creador, puedes enviarle los datos que tenemos para que decida si quiere publicarla:\n{link}\n\n"
			. "¿No eres tú? Ignora este correo.\n\n— The Design Tools\n",

		'reject_subject' => 'Sobre tu sugerencia de {tool}',
		'reject_body'    => "Hola,\n\nGracias por sugerir {tool}. No vamos a continuar esta vez. {reason}\n\n"
			. "{change}\n\nUna sugerencia no crea un listado y no hay nada que pagar.\n\n"
			. "¿No eres tú? Ignora este correo.\n\n— The Design Tools\n",

		'correction_reader' => '¿Ves algo incorrecto? Envía una corrección',
		'correction_mailto' => 'Escríbenos por correo',
		'correction_maker'  => '¿Eres el creador? Reclama esta página (gratis)',
		'prefill_unavailable' => 'Este enlace ha caducado o ya se ha utilizado. Todavía puedes publicar la herramienta desde el formulario público.',
	);
}

/**
 * Compose one email copy line in the stored language.
 *  - flags OFF (the default): always English, whatever the stored language.
 *  - en or any published locale other than es: English source, unchanged.
 *  - es: the human dictionary above; missing keys fall back to English.
 * Guarded by function_exists so this works even if core is not loaded.
 */
function tdt_journey_email_copy( $key, $lang = '' ) {
	if ( ! function_exists( 'tdt_journey_copy_line' ) ) { return ''; }
	$english = tdt_journey_copy_line( $key );
	if ( ! function_exists( 'tdt_journey_flag' ) || ! tdt_journey_flag( 'i18n_emails' ) ) { return $english; }
	$lang = ( '' === $lang || null === $lang ) ? tdt_journey_lang_current() : tdt_journey_lang_sanitize( $lang );
	if ( 'es' !== $lang ) { return $english; }
	$es = tdt_journey_i18n_es_copy();
	return array_key_exists( $key, $es ) ? $es[ $key ] : $english;
}
