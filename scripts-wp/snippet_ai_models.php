// The Design Tools — AI Models directory.
//
// Two things live here:
//
//   1. A curated list of AI models, editable in wp-admin like any other post
//      (Dashboard -> AI Models). You control WHICH models appear and what the
//      honest one-line take says. You do NOT have to maintain pricing by hand.
//
//   2. Live data from two free, unauthenticated APIs, refreshed twice a day:
//        - LiteLLM's public pricing dataset -> real API pricing per model
//          https://github.com/BerriAI/litellm (model_prices_and_context_window.json)
//        - Hugging Face Hub API -> top open-weight models per category
//
// WHY THIS SPLIT: pricing changes constantly and hand-maintained price tables
// rot within weeks. Editorial judgement (which models matter, what each is
// bad at) does not rot, and that is the part worth writing by hand. So the
// judgement is a CPT and the numbers are fetched.
//
// If a model is not in the LiteLLM dataset (Midjourney and Suno sell seats,
// not API tokens), fill in the "Price (manual)" field and that is shown
// instead. Nothing breaks either way.
//
// Shortcodes:
//   [ai_models]        curated table, filterable by category
//   [ai_models_open]   live top open-weight models, tabbed by category

if ( ! defined( 'ABSPATH' ) ) { return; }

const TDT_AIM_PRICE_OPTION = 'tdt_aim_price_cache';
const TDT_AIM_HF_OPTION    = 'tdt_aim_hf_cache';
const TDT_AIM_SEEN_OPTION  = 'tdt_aim_seen_models';
const TDT_AIM_PRICE_URL    = 'https://raw.githubusercontent.com/BerriAI/litellm/main/model_prices_and_context_window.json';

/* The five categories, in the order they appear in the UI. Keys are stored in
   post meta, so renaming a label here is safe but renaming a key is not. */
function tdt_aim_categories() {
	return array(
		'llm'    => 'Language',
		'image'  => 'Image',
		'video'  => 'Video',
		'speech' => 'Speech & Voice',
		'music'  => 'Music & Audio',
	);
}

/* Hugging Face pipeline tag per category. Music has no dedicated tag —
   text-to-audio is where the open music models actually live. */
function tdt_aim_hf_pipelines() {
	return array(
		'llm'    => 'text-generation',
		'image'  => 'text-to-image',
		'video'  => 'text-to-video',
		'speech' => 'text-to-speech',
		'music'  => 'text-to-audio',
	);
}

/* ============================================================ the CPT */

add_action( 'init', function () {
	register_post_type( 'tdt_ai_model', array(
		'labels' => array(
			'name'          => 'AI Models',
			'singular_name' => 'AI Model',
			'add_new_item'  => 'Add AI Model',
			'edit_item'     => 'Edit AI Model',
			'all_items'     => 'AI Models',
			'menu_name'     => 'AI Models',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-superhero',
		'supports'     => array( 'title', 'custom-fields', 'page-attributes' ),
		'show_in_rest' => true,
	) );

	$meta = array(
		'aim_key'      => 'string',  // LiteLLM key, e.g. "claude-opus-4-5"
		'aim_category' => 'string',  // one of tdt_aim_categories()
		'aim_maker'    => 'string',  // "Anthropic"
		'aim_note'     => 'string',  // the honest one-liner
		'aim_url'      => 'string',
		'aim_price'    => 'string',  // manual fallback when not in LiteLLM
		'aim_open'     => 'boolean', // open weights?
		// aim_use_cases is registered below with an explicit REST schema.
	);
	foreach ( $meta as $key => $type ) {
		register_post_meta( 'tdt_ai_model', $key, array(
			'type' => $type, 'single' => true, 'show_in_rest' => true,
			'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
		) );
	}

	/* aim_use_cases needs an explicit REST schema: a bare type=>"array" is
	   dropped from the endpoint args, which made the key silently unwritable
	   through the REST API (verified 1 Oct 2026 — other meta saved, this one
	   vanished). The task pages filter on it, so it has to round-trip. */
	register_post_meta( 'tdt_ai_model', 'aim_use_cases', array(
		'type'    => 'array',
		'single'  => true,
		'default' => array(),
		'show_in_rest' => array(
			'schema' => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
		),
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
} );

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }

	$choices = tdt_aim_categories();

	acf_add_local_field_group( array(
		'key'      => 'group_tdt_ai_model',
		'title'    => 'Model details',
		'location' => array( array( array(
			'param' => 'post_type', 'operator' => '==', 'value' => 'tdt_ai_model',
		) ) ),
		'fields'   => array(
			array(
				'key' => 'field_aim_category', 'label' => 'Category',
				'name' => 'aim_category', 'type' => 'select',
				'choices' => $choices, 'default_value' => 'llm', 'required' => 1,
			),
			array(
				'key' => 'field_aim_maker', 'label' => 'Made by',
				'name' => 'aim_maker', 'type' => 'text',
				'instructions' => 'Anthropic, OpenAI, Google, Black Forest Labs…',
			),
			array(
				'key' => 'field_aim_note', 'label' => 'The honest one-liner',
				'name' => 'aim_note', 'type' => 'textarea', 'rows' => 2,
				'instructions' => 'What it is genuinely best at, or the catch. '
					. 'Same standard as the tool listings: say the weakness out loud.',
			),
			array(
				'key' => 'field_aim_key', 'label' => 'Pricing lookup key',
				'name' => 'aim_key', 'type' => 'text',
				'instructions' => 'Optional. The model id used by the LiteLLM pricing '
					. 'dataset, e.g. claude-opus-4-5, gpt-5.5, dall-e-3, '
					. 'gemini/veo-3.1-generate-001. If this matches, pricing updates '
					. 'itself twice a day and you never touch it. Leave blank for '
					. 'seat-priced products like Midjourney.',
			),
			array(
				'key' => 'field_aim_price', 'label' => 'Price (manual)',
				'name' => 'aim_price', 'type' => 'text',
				'instructions' => 'Only used when the lookup key above is blank or '
					. 'not found. e.g. "From $10/mo".',
			),
			array(
				'key' => 'field_aim_open', 'label' => 'Open weights',
				'name' => 'aim_open', 'type' => 'true_false', 'ui' => 1,
				'instructions' => 'Can you download the weights and run it yourself?',
			),
			array(
				'key' => 'field_aim_url', 'label' => 'Official URL',
				'name' => 'aim_url', 'type' => 'url',
			),
		),
	) );
} );

/* ================================================== live pricing (LiteLLM) */

function tdt_aim_price_fetch() {
	$resp = wp_remote_get( TDT_AIM_PRICE_URL, array(
		'timeout' => 20,
		'headers' => array( 'Accept' => 'application/json' ),
	) );
	if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
		return false;
	}
	$all = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( ! is_array( $all ) ) { return false; }

	/* The full dataset is ~1.8MB and 3,000+ entries, the vast majority of them
	   provider-prefixed duplicates. Storing all of it in wp_options would be
	   irresponsible, so only the keys actually referenced by a published model
	   are kept — typically a few dozen rows. */
	$wanted = array();
	$posts  = get_posts( array(
		'post_type' => 'tdt_ai_model', 'post_status' => 'publish',
		'numberposts' => -1, 'fields' => 'ids',
	) );
	foreach ( $posts as $pid ) {
		$k = trim( (string) get_post_meta( $pid, 'aim_key', true ) );
		if ( '' !== $k ) { $wanted[ $k ] = true; }
	}

	$keep = array();
	foreach ( array_keys( $wanted ) as $k ) {
		if ( ! isset( $all[ $k ] ) || ! is_array( $all[ $k ] ) ) { continue; }
		$row = $all[ $k ];
		$keep[ $k ] = array_filter( array(
			'mode'         => $row['mode'] ?? '',
			'provider'     => $row['litellm_provider'] ?? '',
			'in_tok'       => $row['input_cost_per_token'] ?? null,
			'out_tok'      => $row['output_cost_per_token'] ?? null,
			'per_image'    => $row['input_cost_per_image'] ?? null,
			'out_img_tok'  => $row['output_cost_per_image_token'] ?? null,
			'per_second'   => $row['output_cost_per_second'] ?? ( $row['input_cost_per_second'] ?? null ),
			'per_char'     => $row['input_cost_per_character'] ?? null,
			'ctx'          => $row['max_input_tokens'] ?? null,
		), function ( $v ) { return null !== $v && '' !== $v; } );
	}

	/* Auto-discovery. The curated rows above are hand-written and will always
	   lag a launch; this pass picks up anything new the dataset carries so a
	   model like sora-2 appears the hour it lands rather than whenever someone
	   remembers to add it.

	   An allowlist of first-party providers, not a blocklist: resellers
	   (azure, bedrock, openrouter, deepinfra…) republish the same models under
	   prefixed ids and would otherwise flood the list with duplicates —
	   "chat" alone has 2,390 rows, most of them the same few dozen models. */
	$allow = array(
		'openai', 'anthropic', 'gemini', 'xai', 'deepseek', 'mistral',
		'elevenlabs', 'runwayml', 'black_forest_labs', 'minimax', 'groq',
	);
	$mode_map = array(
		'chat'                => 'llm',
		'image_generation'    => 'image',
		'video_generation'    => 'video',
		'audio_speech'        => 'speech',
		'audio_transcription' => 'speech',
	);
	/* Surfacing every uncurated model was the wrong instinct: it filled the
	   page with gpt-4, dall-e-2 and four near-identical tts-1 variants —
	   legacy, not news. What "keeps itself up to date" should mean is that a
	   model nobody has written up yet APPEARS, not that the back catalogue
	   does.

	   So: remember every model id ever seen, and surface only ids that show up
	   for the first time after this list was established. On the very first
	   run everything is recorded silently — otherwise the entire back
	   catalogue would masquerade as new. */
	$seen      = get_option( TDT_AIM_SEEN_OPTION, array() );
	$first_run = empty( $seen );
	$now       = time();
	$auto      = array();

	foreach ( $all as $k => $row ) {
		if ( ! is_array( $row ) ) { continue; }
		$cat = $mode_map[ $row['mode'] ?? '' ] ?? '';
		if ( ! $cat ) { continue; }
		if ( ! in_array( $row['litellm_provider'] ?? '', $allow, true ) ) { continue; }
		// Size-prefixed variants, fine-tunes, dated snapshots, previews and
		// deprecations are all noise next to the canonical model id.
		if ( preg_match( '#^\d+-x-\d+/|ft:|::|deprecated|preview|-\d{4}-\d{2}-\d{2}|-\d{4}$#', $k ) ) { continue; }
		if ( substr_count( $k, '/' ) > 1 ) { continue; }

		$is_new = ! isset( $seen[ $k ] );
		if ( $is_new ) { $seen[ $k ] = $now; }
		if ( isset( $wanted[ $k ] ) ) { continue; } // already curated by hand

		// Show for 30 days from first sighting, then let it settle into the
		// background unless someone writes it up properly.
		$age = $now - (int) $seen[ $k ];
		if ( $first_run || $age > 30 * DAY_IN_SECONDS ) { continue; }

		$price = tdt_aim_format_price( array(
			'mode'        => $row['mode'] ?? '',
			'in_tok'      => $row['input_cost_per_token'] ?? null,
			'out_tok'     => $row['output_cost_per_token'] ?? null,
			'per_image'   => $row['input_cost_per_image'] ?? null,
			'out_img_tok' => $row['output_cost_per_image_token'] ?? null,
			// Video models price per second of output under three different
			// field names depending on provider; sora-2 uses the third and was
			// silently dropped until this covered it.
			'per_second'  => $row['output_cost_per_video_per_second']
				?? ( $row['output_cost_per_second'] ?? ( $row['input_cost_per_second'] ?? null ) ),
			'per_char'    => $row['input_cost_per_character'] ?? null,
		) );
		if ( '' === $price ) { continue; }
		$auto[ $cat ][] = array(
			'key'      => $k,
			'provider' => $row['litellm_provider'] ?? '',
			'price'    => $price,
		);
	}
	update_option( TDT_AIM_SEEN_OPTION, $seen, false );

	// Shortest ids first — canonical names beat long variant strings.
	foreach ( $auto as $cat => $list ) {
		usort( $list, function ( $a, $b ) { return strlen( $a['key'] ) - strlen( $b['key'] ); } );
		$auto[ $cat ] = array_slice( $list, 0, 6 );
	}
	$watching = count( $seen );

	$payload = array( 'prices' => $keep, 'auto' => $auto, 'watching' => $watching, 'fetched_at' => time() );
	update_option( TDT_AIM_PRICE_OPTION, $payload, false );
	return $payload;
}

function tdt_aim_prices() {
	$c = get_option( TDT_AIM_PRICE_OPTION );
	// Backstop for cron: if a visitor arrives with the cache over an hour old,
	// refresh in-band so a quiet site still shows current numbers.
	if ( ! $c || ( time() - ( $c['fetched_at'] ?? 0 ) ) > HOUR_IN_SECONDS ) {
		$fresh = tdt_aim_price_fetch();
		if ( $fresh ) { return $fresh; }
	}
	return $c ?: array( 'prices' => array(), 'fetched_at' => 0 );
}

/* Turn raw per-token/per-image/per-second costs into something a human reads
   without doing arithmetic. Deliberately shows the unit, because "$5" means
   nothing without "per million tokens" attached. */
function tdt_aim_format_price( $row ) {
	if ( ! is_array( $row ) || ! $row ) { return ''; }
	$mode = $row['mode'] ?? '';

	/* Order matters. Image/video/audio models often ALSO carry a text
	   input_cost_per_token for the prompt itself — quoting that on an image
	   model reads as "$5 per 1M tokens" next to DALL-E's "$0.04 per image",
	   which invites a comparison between two unrelated numbers. So anything
	   that isn't a chat model is priced by its own unit first. */
	$non_chat = array( 'image_generation', 'image_edit', 'video_generation', 'audio_speech', 'audio_transcription' );

	if ( isset( $row['in_tok'] ) && ! in_array( $mode, $non_chat, true ) ) {
		$in  = (float) $row['in_tok'] * 1000000;
		$out = isset( $row['out_tok'] ) ? (float) $row['out_tok'] * 1000000 : null;
		$fmt = function ( $n ) {
			return '$' . ( $n >= 10 ? number_format( $n, 0 ) : rtrim( rtrim( number_format( $n, 2 ), '0' ), '.' ) );
		};
		return null !== $out
			? $fmt( $in ) . ' in / ' . $fmt( $out ) . ' out <span>per 1M tokens</span>'
			: $fmt( $in ) . ' <span>per 1M tokens</span>';
	}
	if ( isset( $row['per_image'] ) ) {
		return '$' . rtrim( rtrim( number_format( (float) $row['per_image'], 3 ), '0' ), '.' ) . ' <span>per image</span>';
	}
	if ( isset( $row['out_img_tok'] ) ) {
		return '$' . rtrim( rtrim( number_format( (float) $row['out_img_tok'] * 1000000, 2 ), '0' ), '.' ) . ' <span>per 1M image tokens</span>';
	}
	if ( isset( $row['per_second'] ) ) {
		/* Transcription bills fractions of a cent per second, which rounds to a
		   meaningless "$0". Per minute is accurate and is the unit people
		   actually think in for audio length. */
		$ps = (float) $row['per_second'];
		if ( 'audio_transcription' === $mode || $ps < 0.01 ) {
			return '$' . rtrim( rtrim( number_format( $ps * 60, 4 ), '0' ), '.' ) . ' <span>per minute</span>';
		}
		return '$' . rtrim( rtrim( number_format( $ps, 3 ), '0' ), '.' ) . ' <span>per second</span>';
	}
	if ( isset( $row['per_char'] ) ) {
		return '$' . rtrim( rtrim( number_format( (float) $row['per_char'] * 1000, 3 ), '0' ), '.' ) . ' <span>per 1K characters</span>';
	}
	return '';
}

/* Classify a Hugging Face licence id into plain language. "Open weights" and
   "free to use commercially" are NOT the same thing, and conflating them is
   how people end up shipping client work on a non-commercial model. Anything
   not clearly permissive is flagged for reading rather than guessed at. */
function tdt_aim_licence_status( $lic ) {
	$lic = strtolower( trim( (string) $lic ) );
	if ( '' === $lic ) { return array( '', '' ); }

	$permissive = array(
		'apache-2.0', 'mit', 'bsd', 'bsd-2-clause', 'bsd-3-clause',
		'cc0-1.0', 'cc-by-4.0', 'unlicense', 'mpl-2.0', 'gpl-3.0', 'agpl-3.0',
	);
	if ( in_array( $lic, $permissive, true ) ) {
		return array( 'ok', 'Commercial use OK' );
	}
	if ( false !== strpos( $lic, '-nc' ) ) {
		return array( 'no', 'Non-commercial' );
	}
	if ( false !== strpos( $lic, 'openrail' ) ) {
		return array( 'warn', 'Use restrictions' );
	}
	// "other" is the catch-all HF uses for bespoke vendor licences (FLUX.1-dev,
	// Llama community licence). Those genuinely have to be read.
	return array( 'warn', 'Read the licence' );
}

function tdt_aim_format_ctx( $n ) {
	$n = (int) $n;
	if ( $n <= 0 ) { return ''; }
	if ( $n >= 1000000 ) { return rtrim( rtrim( number_format( $n / 1000000, 1 ), '0' ), '.' ) . 'M'; }
	return round( $n / 1000 ) . 'K';
}

/* ============================================== live open models (HF Hub) */

function tdt_aim_hf_fetch() {
	$out = array();
	foreach ( tdt_aim_hf_pipelines() as $cat => $tag ) {
		/* Sorted by likes, not downloads. Downloads is dominated by tiny CI
		   test models and 125M-parameter stubs that no designer will ever
		   use — the old table led with trl-internal-testing/tiny-Qwen2.
		   Likes tracks what people actually rate. */
		$resp = wp_remote_get(
			'https://huggingface.co/api/models?pipeline_tag=' . rawurlencode( $tag )
				. '&sort=likes&direction=-1&limit=8',
			array( 'timeout' => 15, 'headers' => array( 'Accept' => 'application/json' ) )
		);
		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) { continue; }
		$data = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( ! is_array( $data ) ) { continue; }

		$rows = array();
		foreach ( $data as $m ) {
			if ( empty( $m['id'] ) ) { continue; }
			/* The licence is the single most consequential fact about an open
			   model and the one people skip. It arrives as a "license:apache-2.0"
			   entry in the tag list rather than its own field. */
			$licence = '';
			foreach ( (array) ( $m['tags'] ?? array() ) as $tag ) {
				if ( 0 === strpos( (string) $tag, 'license:' ) ) {
					$licence = substr( (string) $tag, 8 );
					break;
				}
			}
			$rows[] = array(
				'id'        => (string) $m['id'],
				'likes'     => (int) ( $m['likes'] ?? 0 ),
				'downloads' => (int) ( $m['downloads'] ?? 0 ),
				'licence'   => $licence,
			);
		}
		if ( $rows ) { $out[ $cat ] = $rows; }
	}
	if ( ! $out ) { return false; }

	$payload = array( 'cats' => $out, 'fetched_at' => time() );
	update_option( TDT_AIM_HF_OPTION, $payload, false );
	return $payload;
}

function tdt_aim_hf() {
	$c = get_option( TDT_AIM_HF_OPTION );
	if ( ! $c || ( time() - ( $c['fetched_at'] ?? 0 ) ) > HOUR_IN_SECONDS ) {
		$fresh = tdt_aim_hf_fetch();
		if ( $fresh ) { return $fresh; }
	}
	return $c ?: false;
}

/* Both feeds refresh on one cron tick. A failed fetch keeps the previous
   cache rather than blanking the section — a GitHub or HF outage should
   never empty the page. */
add_action( 'tdt_aim_refresh', function () {
	tdt_aim_price_fetch();
	tdt_aim_hf_fetch();
} );

/* Hourly rather than twice daily. Note WP-Cron is triggered by page visits,
   not a real system timer, so on a quiet site the gap can exceed an hour —
   which is exactly why the page prints the real "last checked" time from the
   cache instead of promising an interval it cannot guarantee. An existing
   twicedaily registration has to be cleared first; wp_schedule_event() will
   not change the interval of a hook that is already scheduled. */
$tdt_aim_next = wp_next_scheduled( 'tdt_aim_refresh' );
if ( $tdt_aim_next && 'hourly' !== wp_get_schedule( 'tdt_aim_refresh' ) ) {
	wp_clear_scheduled_hook( 'tdt_aim_refresh' );
	$tdt_aim_next = false;
}
if ( ! $tdt_aim_next ) {
	wp_schedule_event( time() + 120, 'hourly', 'tdt_aim_refresh' );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/refresh-ai-models', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function () {
			$p = tdt_aim_price_fetch();
			$h = tdt_aim_hf_fetch();
			return array(
				'prices' => $p ? count( $p['prices'] ) : 0,
				'hf'     => $h ? array_map( 'count', $h['cats'] ) : array(),
			);
		},
	) );
} );

/* ============================================= shortcode: curated models */

function tdt_aim_get_models() {
	$posts = get_posts( array(
		'post_type'   => 'tdt_ai_model',
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
	$prices = tdt_aim_prices();
	$out    = array();

	foreach ( $posts as $p ) {
		$key   = trim( (string) get_post_meta( $p->ID, 'aim_key', true ) );
		$row   = ( '' !== $key && isset( $prices['prices'][ $key ] ) ) ? $prices['prices'][ $key ] : array();
		$price = tdt_aim_format_price( $row );
		$live  = '' !== $price;
		if ( ! $live ) {
			$manual = trim( (string) get_post_meta( $p->ID, 'aim_price', true ) );
			$price  = $manual !== '' ? esc_html( $manual ) : '<span class="tdt-aim-na">Not published</span>';
		}
		$out[] = array(
			'name'  => get_the_title( $p ),
			'cat'   => (string) get_post_meta( $p->ID, 'aim_category', true ),
			'maker' => (string) get_post_meta( $p->ID, 'aim_maker', true ),
			'note'  => (string) get_post_meta( $p->ID, 'aim_note', true ),
			'url'   => (string) get_post_meta( $p->ID, 'aim_url', true ),
			'open'  => (bool) get_post_meta( $p->ID, 'aim_open', true ),
			'price' => $price,
			'live'  => $live,
			/* Use-case slugs ("logo-design", "voiceover"…) — what the
			   /ai-models/best/* pages filter on. Empty until a model is
			   tagged in wp-admin. */
			'use'   => (array) get_post_meta( $p->ID, 'aim_use_cases', true ),
			/* Context window is only a meaningful spec for language models. The
			   dataset carries a max_input_tokens for video models too (Veo
			   reports 1,024), which rendered as "1K context" on a video
			   generator and read as a limitation rather than a prompt length. */
			'ctx'   => ( isset( $row['ctx'] ) && 'llm' === (string) get_post_meta( $p->ID, 'aim_category', true ) )
				? tdt_aim_format_ctx( $row['ctx'] ) : '',
			'auto'  => false,
		);
	}

	/* Append anything the dataset carries that nobody has written up yet.
	   Flagged 'auto' so the template can mark it — these have real pricing but
	   no hand-written verdict, and presenting them as reviewed would break the
	   promise the rest of the directory makes. */
	foreach ( (array) ( $prices['auto'] ?? array() ) as $cat => $list ) {
		foreach ( $list as $a ) {
			$out[] = array(
				'name'  => $a['key'],
				'cat'   => $cat,
				'maker' => $a['provider'],
				'note'  => '',
				'url'   => '',
				'open'  => false,
				'price' => $a['price'],
				'live'  => true,
				'ctx'   => '',
				'auto'  => true,
			);
		}
	}
	return $out;
}

add_shortcode( 'ai_models', function ( $atts = array() ) {
	/* Sub-pages of the hub pre-filter the list server-side so a crawler (and
	   a visitor with JS off) sees only what the page is about:
	     [ai_models modality="image"]            → /ai-models/image/
	     [ai_models use_case="logo-design"]      → /ai-models/best/…
	     [ai_models modality="video" limit="8"]  → a top-picks block */
	$atts = shortcode_atts( array(
		'modality' => '',   // text|image|speech|music|video (or the stored key llm)
		'use_case' => '',
		'limit'    => 0,
	), $atts, 'ai_models' );
	$modality = strtolower( trim( $atts['modality'] ) );
	if ( 'text' === $modality ) { $modality = 'llm'; }
	$use_case = sanitize_title( $atts['use_case'] );
	$limit    = (int) $atts['limit'];

	$models = tdt_aim_get_models();
	if ( $modality || $use_case ) {
		$models = array_values( array_filter( $models, function ( $m ) use ( $modality, $use_case ) {
			if ( $modality && ( $m['cat'] ?? '' ) !== $modality ) { return false; }
			if ( $use_case && ! in_array( $use_case, (array) ( $m['use'] ?? array() ), true ) ) { return false; }
			return true;
		} ) );
	}
	if ( $limit > 0 && count( $models ) > $limit ) {
		$models = array_slice( $models, 0, $limit );
	}
	if ( ! $models ) {
		/* Filter matched nothing (e.g. a use-case page before the models are
		   tagged) — a blank section reads as a broken page, so point at the
		   full list instead. Distinguish it from a genuinely empty database. */
		if ( $modality || $use_case ) {
			return '<p class="tdt-aim-empty">No models are tagged for this '
				. 'combination yet. <a href="/ai-models/">Browse every model</a> '
				. '— or <a href="/ai-models/submit/">tell us which one belongs here</a>.</p>';
		}
		return '';
	}
	$cats    = tdt_aim_categories();
	$prices  = tdt_aim_prices();
	$counts  = array();
	foreach ( $models as $m ) {
		$counts[ $m['cat'] ] = ( $counts[ $m['cat'] ] ?? 0 ) + 1;
	}

	$open_total = count( array_filter( $models, function ( $m ) { return $m['open']; } ) );

	ob_start(); ?>
	<div class="tdt-aim">
		<div class="tdt-aim__controls">
			<div class="tdt-aim__filters" role="group" aria-label="Filter models by category">
				<button type="button" class="tdt-aim__fbtn is-active" data-cat="all" aria-pressed="true">
					All <span><?php echo count( $models ); ?></span>
				</button>
				<?php foreach ( $cats as $key => $label ) :
					if ( empty( $counts[ $key ] ) ) { continue; } ?>
					<button type="button" class="tdt-aim__fbtn" data-cat="<?php echo esc_attr( $key ); ?>" aria-pressed="false">
						<?php echo esc_html( $label ); ?> <span><?php echo (int) $counts[ $key ]; ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<?php if ( $open_total ) : ?>
				<button type="button" class="tdt-aim__oss" data-oss="0" aria-pressed="false">
					<span class="tdt-aim__ossbox" aria-hidden="true"></span>
					Open weights only <span class="tdt-aim__osscount"><?php echo (int) $open_total; ?></span>
				</button>
			<?php endif; ?>
		</div>
		<?php
		/* Spell out the refresh cycle rather than just stamping a time. The
		   "next" figure comes from the real cron registration, so if WP-Cron
		   has drifted the page says "due now" instead of quietly implying a
		   promptness it cannot deliver. */
		$next    = wp_next_scheduled( 'tdt_aim_refresh' );
		$fetched = $prices['fetched_at'] ?? 0;
		?>
		<?php
		$watching  = (int) ( $prices['watching'] ?? 0 );
		$new_count = count( array_filter( $models, function ( $m ) { return ! empty( $m['auto'] ); } ) );
		?>
		<p class="tdt-aim__status">
			<span class="tdt-aim__pulse" aria-hidden="true"></span>
			<strong>Prices update every hour.</strong>
			<?php if ( $fetched ) : ?>
				Last checked <?php echo esc_html( human_time_diff( $fetched ) ); ?> ago<?php
				if ( $next ) {
					echo $next > time()
						? ', next in ' . esc_html( human_time_diff( time(), $next ) )
						: ', next check due now';
				}
			?>.
			<?php endif; ?>
			<?php if ( $watching ) : ?>
				Watching <?php echo esc_html( number_format_i18n( $watching ) ); ?> models for new releases &mdash;
				<?php echo $new_count
					? esc_html( $new_count ) . ' added in the last 30 days, marked <em>not reviewed yet</em>.'
					: 'none have appeared in the last 30 days.'; ?>
			<?php endif; ?>
		</p>
		<p class="tdt-aim__count" aria-live="polite" data-total="<?php echo count( $models ); ?>"></p>

		<div class="tdt-aim__list">
			<?php foreach ( $models as $m ) : ?>
				<article class="tdt-aim__row" data-cat="<?php echo esc_attr( $m['cat'] ); ?>" data-open="<?php echo $m['open'] ? '1' : '0'; ?>">
					<div class="tdt-aim__main">
						<h3 class="tdt-aim__name">
							<?php if ( $m['url'] ) : ?>
								<a href="<?php echo esc_url( $m['url'] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $m['name'] ); ?></a>
							<?php else : echo esc_html( $m['name'] ); endif; ?>
						</h3>
						<div class="tdt-aim__tags">
							<?php if ( $m['maker'] ) : ?><span class="tdt-aim__maker"><?php echo esc_html( $m['maker'] ); ?></span><?php endif; ?>
							<span class="tdt-aim__cat"><?php echo esc_html( $cats[ $m['cat'] ] ?? $m['cat'] ); ?></span>
							<?php if ( $m['open'] ) : ?><span class="tdt-aim__open">Open weights</span><?php endif; ?>
							<?php if ( $m['ctx'] ) : ?><span class="tdt-aim__ctx"><?php echo esc_html( $m['ctx'] ); ?> context</span><?php endif; ?>
							<?php if ( ! empty( $m['auto'] ) ) : ?><span class="tdt-aim__auto">Not reviewed yet</span><?php endif; ?>
						</div>
						<?php if ( $m['note'] ) : ?><p class="tdt-aim__note"><?php echo esc_html( $m['note'] ); ?></p><?php endif; ?>
					</div>
					<div class="tdt-aim__price">
						<?php echo wp_kses( $m['price'], array( 'span' => array( 'class' => array() ) ) ); ?>
						<?php if ( $m['live'] ) : ?><em class="tdt-aim__live">live price</em><?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<p class="tdt-aim__source">
			<span class="tdt-aim__pulse" aria-hidden="true"></span>
			Checked hourly against the
			<a href="https://github.com/BerriAI/litellm" target="_blank" rel="noopener nofollow">LiteLLM</a>
			dataset<?php
			if ( ! empty( $prices['fetched_at'] ) ) {
				echo ' &middot; last updated ' . esc_html( human_time_diff( $prices['fetched_at'] ) ) . ' ago';
			} ?>. API rates, not subscription prices.
		</p>
	<script>
	(function(){
		/* Must stay INSIDE .tdt-aim — closest() walks up from this script
		   element, so moving it after the closing div silently breaks the
		   filters (wrap resolves to null and every listener is skipped).
		   Note also that hiding relies on .tdt-aim__row[hidden]{display:none}
		   in the stylesheet: row.hidden alone loses to the row's own
		   display:grid rule. */
		var wrap = document.currentScript.closest('.tdt-aim');
		if (!wrap) { return; }
		var rows    = Array.prototype.slice.call(wrap.querySelectorAll('.tdt-aim__row'));
		var pills   = Array.prototype.slice.call(wrap.querySelectorAll('.tdt-aim__fbtn'));
		var ossBtn  = wrap.querySelector('.tdt-aim__oss');
		var counter = wrap.querySelector('.tdt-aim__count');
		var cat = 'all', ossOnly = false;

		function apply(){
			var shown = 0;
			rows.forEach(function(row){
				var okCat = (cat === 'all' || row.dataset.cat === cat);
				var okOss = (!ossOnly || row.dataset.open === '1');
				var show  = okCat && okOss;
				row.hidden = !show;
				if (show) { shown++; }
			});
			if (counter) {
				var total = counter.dataset.total;
				counter.textContent = (shown === Number(total))
					? total + ' models'
					: shown + ' of ' + total + ' models';
			}
			wrap.classList.toggle('is-empty', shown === 0);
		}

		pills.forEach(function(btn){
			btn.addEventListener('click', function(){
				cat = btn.dataset.cat;
				pills.forEach(function(b){
					var on = b === btn;
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				apply();
			});
		});

		if (ossBtn) {
			ossBtn.addEventListener('click', function(){
				ossOnly = !ossOnly;
				ossBtn.classList.toggle('is-active', ossOnly);
				ossBtn.setAttribute('aria-pressed', ossOnly ? 'true' : 'false');
				apply();
			});
		}

		apply();
	})();
	</script>
	</div>
	<?php
	return ob_get_clean();
} );

/* ========================================= shortcode: live open models */

add_shortcode( 'ai_models_open', function () {
	$data = tdt_aim_hf();
	if ( ! $data || empty( $data['cats'] ) ) { return ''; }
	$cats = tdt_aim_categories();
	$fmt  = function ( $n ) {
		if ( $n >= 1000000 ) { return round( $n / 1000000, 1 ) . 'M'; }
		if ( $n >= 1000 ) { return round( $n / 1000, 1 ) . 'K'; }
		return (string) $n;
	};
	$first = true;

	ob_start(); ?>
	<div class="tdt-aimo">
		<div class="tdt-aimo__tabs" role="tablist">
			<?php foreach ( $cats as $key => $label ) :
				if ( empty( $data['cats'][ $key ] ) ) { continue; } ?>
				<button type="button" role="tab" class="tdt-aimo__tab<?php echo $first ? ' is-active' : ''; ?>"
					data-cat="<?php echo esc_attr( $key ); ?>"
					aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
			<?php $first = false; endforeach; ?>
		</div>
		<?php $first = true; foreach ( $cats as $key => $label ) :
			if ( empty( $data['cats'][ $key ] ) ) { continue; } ?>
			<div class="tdt-aimo__panel<?php echo $first ? ' is-active' : ''; ?>" data-cat="<?php echo esc_attr( $key ); ?>"<?php echo $first ? '' : ' hidden'; ?>>
				<ol class="tdt-aimo__list">
					<?php foreach ( $data['cats'][ $key ] as $i => $m ) :
						list( $lic_state, $lic_note ) = tdt_aim_licence_status( $m['licence'] ?? '' ); ?>
						<li>
							<a href="<?php echo esc_url( 'https://huggingface.co/' . $m['id'] ); ?>" target="_blank" rel="noopener nofollow">
								<span class="tdt-aimo__rank"><?php echo (int) $i + 1; ?></span>
								<span class="tdt-aimo__body">
									<span class="tdt-aimo__id"><?php echo esc_html( $m['id'] ); ?></span>
									<?php if ( $lic_note ) : ?>
										<span class="tdt-aimo__lic tdt-aimo__lic--<?php echo esc_attr( $lic_state ); ?>">
											<?php echo esc_html( $m['licence'] ); ?> &middot; <?php echo esc_html( $lic_note ); ?>
										</span>
									<?php endif; ?>
								</span>
								<span class="tdt-aimo__likes">&#9733; <?php echo esc_html( $fmt( $m['likes'] ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		<?php $first = false; endforeach; ?>
		<p class="tdt-aimo__legend">
			<span><b class="tdt-aimo__lic--ok">Commercial use OK</b> — permissive licence</span>
			<span><b class="tdt-aimo__lic--warn">Read the licence</b> — vendor terms or use limits</span>
			<span><b class="tdt-aimo__lic--no">Non-commercial</b> — personal projects only</span>
		</p>
		<p class="tdt-aim__source">
			<span class="tdt-aim__pulse" aria-hidden="true"></span>
			Checked hourly against
			<a href="https://huggingface.co/models" target="_blank" rel="noopener nofollow">Hugging Face</a><?php
			if ( ! empty( $data['fetched_at'] ) ) {
				echo ' &middot; last updated ' . esc_html( human_time_diff( $data['fetched_at'] ) ) . ' ago';
			} ?>. Ranked by likes &mdash; what people use, not a quality score.
		</p>
	<script>
	(function(){
		/* Same constraint as .tdt-aim above: this script must stay inside the
		   wrapper or closest() returns null and the tabs stop working. */
		var wrap = document.currentScript.closest('.tdt-aimo');
		if (!wrap) { return; }
		wrap.querySelectorAll('.tdt-aimo__tab').forEach(function(tab){
			tab.addEventListener('click', function(){
				var cat = tab.dataset.cat;
				wrap.querySelectorAll('.tdt-aimo__tab').forEach(function(t){
					var on = t === tab;
					t.classList.toggle('is-active', on);
					t.setAttribute('aria-selected', on ? 'true' : 'false');
				});
				wrap.querySelectorAll('.tdt-aimo__panel').forEach(function(p){
					var on = p.dataset.cat === cat;
					p.classList.toggle('is-active', on);
					p.hidden = !on;
				});
			});
		});
	})();
	</script>
	</div>
	<?php
	return ob_get_clean();
} );

/* ============================================ models <-> tools switcher */

/* One control, rendered on both sides, so the pair reads as two views of the
   same subject rather than two unrelated pages. Whichever side you are on is
   the inactive-looking half, and one click gets you to the other. */
function tdt_aim_switcher( $current = 'models' ) {
	$tabs = array(
		'models' => array( 'Models',  '/ai-models/',                 'The engines' ),
		'tools'  => array( 'Tools',   '/discipline/ai-vibe-coding/', 'Built on them' ),
	);
	/* The block theme constrains DIRECT children of .is-layout-constrained to
	   the content column. An inline-level box (the switcher is inline-grid so
	   it hugs its tabs) is skipped by that rule and lands against the padding
	   edge instead, ~265px left of every sibling. The block wrapper takes the
	   constraint; the nav keeps its shrink-to-fit width inside it. */
	$out = '<div class="tdt-aiswitch-wrap">'
		. '<nav class="tdt-aiswitch" aria-label="AI models or AI tools">';
	foreach ( $tabs as $key => $t ) {
		list( $label, $url, $hint ) = $t;
		$is = ( $key === $current );
		$out .= '<a class="tdt-aiswitch__tab' . ( $is ? ' is-active' : '' ) . '" href="' . esc_url( $url ) . '"'
			. ( $is ? ' aria-current="page"' : '' ) . '>'
			. '<span class="tdt-aiswitch__label">' . esc_html( $label ) . '</span>'
			. '<span class="tdt-aiswitch__hint">' . esc_html( $hint ) . '</span>'
			. '</a>';
	}
	return $out . '</nav></div>';
}

add_shortcode( 'ai_nav', function () { return tdt_aim_switcher( 'models' ); } );

/* ==========================================================================
   [ai_model_changelog] — the /ai-models/changelog/ page.

   Reads the price-history table created by the data pipeline (Phase 2).
   Until the table exists this renders an honest empty state rather than a
   blank hole, because the page and the nav link ship before the pipeline
   does. Once rows exist it lists what changed, when we noticed, and the
   source we checked — newest first. */
add_shortcode( 'ai_model_changelog', function ( $atts = array() ) {
	$atts = shortcode_atts( array( 'limit' => 30 ), $atts, 'ai_model_changelog' );
	global $wpdb;
	$table = $wpdb->prefix . 'tdt_model_price_history';

	$found = $wpdb->get_var(
		$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) )
	);
	if ( ! $found ) {
		return '<p class="tdt-aim-log tdt-aim-log--empty">'
			. 'No changes recorded yet — hourly checks are running and every price '
			. 'currently listed is on its normal verification cycle. '
			. '<a href="/ai-models/methodology/">How verification works</a>.</p>';
	}

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT model_name, maker, field, old_value, new_value, change_pct, kind, source_url, created_at
			 FROM {$table}
			 WHERE status = %s
			 ORDER BY created_at DESC
			 LIMIT %d",
			'verified',
			max( 1, min( 100, (int) $atts['limit'] ) )
		),
		ARRAY_A
	);
	if ( ! $rows ) {
		return '<p class="tdt-aim-log tdt-aim-log--empty">'
			. 'No price changes have been recorded in this cycle. '
			. 'Every model on the <a href="/ai-models/">main list</a> is within its '
			. 'normal verification window.</p>';
	}

	$out = '<ol class="tdt-aim-log">';
	foreach ( $rows as $r ) {
		$when = $r['created_at'] ? date( 'j M Y', strtotime( $r['created_at'] ) ) : '';
		$name = esc_html( $r['model_name'] );
		$who  = $r['maker'] ? '<span class="tdt-aim-log__maker">' . esc_html( $r['maker'] ) . '</span>' : '';

		if ( 'price' === $r['kind'] ) {
			$delta = '' !== (string) $r['change_pct'] && null !== $r['change_pct']
				? ' <em class="tdt-aim-log__delta' . ( (float) $r['change_pct'] > 0 ? ' is-up' : ' is-down' ) . '">'
					. ( (float) $r['change_pct'] > 0 ? '+' : '' ) . (float) $r['change_pct'] . '%</em>'
				: '';
			$what = esc_html( $r['field'] ) . ': <s>' . esc_html( $r['old_value'] ) . '</s> &rarr; <strong>'
				. esc_html( $r['new_value'] ) . '</strong>' . $delta;
		} elseif ( 'new' === $r['kind'] ) {
			$what = 'Added to the directory';
		} elseif ( 'removed' === $r['kind'] ) {
			$what = 'Removed — no longer available';
		} else {
			$what = esc_html( $r['field'] ) . ': <strong>' . esc_html( $r['new_value'] ) . '</strong>';
		}

		$src = $r['source_url']
			? ' <a class="tdt-aim-log__src" href="' . esc_url( $r['source_url'] ) . '" rel="nofollow noopener">source</a>'
			: '';
		$out .= '<li class="tdt-aim-log__row"><time>' . $when . '</time>'
			. '<span class="tdt-aim-log__model">' . $name . $who . '</span>'
			. '<span class="tdt-aim-log__what">' . $what . $src . '</span></li>';
	}
	return $out . '</ol>';
} );

/* ======================================== retire the old LLM-only table */

/* The AI discipline page carried its own "Trending language models" table,
   ranked by Hugging Face DOWNLOADS. Downloads are dominated by CI stubs and
   125M-parameter test models, so it led with entries like
   trl-internal-testing/tiny-Qwen2 and facebook/opt-125m — useless to a
   designer, and it covered text models only.
   /ai-models/ now does that job across all five modalities, ranked by likes
   and paired with real pricing. Running two contradictory rankings on one
   site is worse than running one, so the old shortcode is replaced with a
   pointer instead of being left to rot. Priority 99 so this runs after the
   original registration in the "Tool rendering" snippet. */
add_action( 'init', function () {
	if ( ! shortcode_exists( 'llm_ranking' ) ) { return; }
	remove_shortcode( 'llm_ranking' );
	/* The old table's slot is reused for the switcher, so every AI discipline
	   page (the parent and all three children) has a one-click route to the
	   models page and back. */
	add_shortcode( 'llm_ranking', function () {
		if ( ! is_tax( 'tool_category' ) ) { return ''; }
		/* 19 Sep 2026: the archive template is shared by every discipline,
		   so without this check Architecture, Graphic Design etc. all showed
		   "Models / Tools" with Tools marked current and linking to AI &
		   Vibe Coding. Only the AI discipline and its children get it. */
		$t  = get_queried_object();
		$ai = get_term_by( 'slug', 'ai-vibe-coding', 'tool_category' );
		if ( ! $t || ! $ai || ( (int) $t->term_id !== (int) $ai->term_id && (int) $t->parent !== (int) $ai->term_id ) ) { return ''; }
		return tdt_aim_switcher( 'tools' );
	} );
}, 99 );

/* ==================================================================== CSS */

add_action( 'wp_head', function () {
	/* Serves the hub AND every child page (/ai-models/image/, /ai-models/best/…).
	   The hub is matched by slug; children by ancestor, so new sub-pages need
	   no code change — the guard would otherwise strip all styling from them. */
	$css_pages = is_tax( 'tool_category' );
	if ( is_page() && ! $css_pages ) {
		$q = get_queried_object();
		if ( $q instanceof WP_Post ) {
			if ( 'ai-models' === $q->post_name ) {
				$css_pages = true;
			} else {
				$hub = get_page_by_path( 'ai-models' );
				$css_pages = $hub && in_array( (int) $hub->ID, (array) get_post_ancestors( $q ), true );
			}
		}
	}
	if ( ! $css_pages ) { return; }
	?>
	<style id="tdt-aim-css">
	/* Theme tokens. The accent colours were hardcoded at first and measured
	   1.27:1 on the dark canvas — the "live price" marker was effectively
	   invisible. Dark mode needs the lighter end of each hue, not the same
	   ink that works on white.
	   Three states to cover: explicit light, explicit dark (the site sets
	   data-theme on <html>), and the OS default where no attribute is set. */
	:root{
		--aim-ok:#15803d; --aim-warn:#b45309; --aim-no:#b91c1c;
		--aim-ok-bg:rgba(21,128,61,.08); --aim-ok-line:rgba(21,128,61,.2);
		--aim-raised:#fff; --aim-raised-shadow:rgba(0,0,0,.09); --aim-raised-line:rgba(0,0,0,.06);
		--aim-face:rgba(128,128,128,.1); --aim-hover:rgba(128,128,128,.12);
	}
	@media (prefers-color-scheme: dark){
		:root:not([data-theme="light"]){
			--aim-ok:#4ade80; --aim-warn:#fbbf24; --aim-no:#f87171;
			--aim-ok-bg:rgba(74,222,128,.09); --aim-ok-line:rgba(74,222,128,.24);
			--aim-raised:rgba(255,255,255,.2); --aim-raised-shadow:rgba(0,0,0,.5);
			--aim-raised-line:rgba(255,255,255,.24);
			--aim-face:rgba(255,255,255,.06); --aim-hover:rgba(255,255,255,.1);
		}
	}
	:root[data-theme="dark"]{
		--aim-ok:#4ade80; --aim-warn:#fbbf24; --aim-no:#f87171;
		--aim-ok-bg:rgba(74,222,128,.09); --aim-ok-line:rgba(74,222,128,.24);
		--aim-raised:rgba(255,255,255,.2); --aim-raised-shadow:rgba(0,0,0,.5);
			--aim-raised-line:rgba(255,255,255,.24);
		--aim-face:rgba(255,255,255,.06); --aim-hover:rgba(255,255,255,.1);
	}

	/* CRITICAL: the JS filter sets row.hidden = true, but the browser's own
	   [hidden]{display:none} is a single-attribute rule that ANY class rule
	   setting display will beat. .tdt-aim__row{display:grid} silently won
	   that fight, so filtering ran correctly and changed nothing on screen.
	   These two rules are what actually make the filters work — do not drop
	   them, and do not give .tdt-aim__row a display value in a later rule
	   without re-stating them. */
	.tdt-aim__row[hidden],.tdt-aimo__panel[hidden]{display:none!important}

	/* Models <-> Tools switcher */
	.tdt-aiswitch-wrap{margin:0 0 1.75rem}
	.tdt-aiswitch{
		display:inline-grid;grid-auto-flow:column;gap:.25rem;padding:.25rem;
		border-radius:14px;background:var(--aim-face)}
	.tdt-aiswitch__tab{
		display:flex;flex-direction:column;gap:.1rem;text-decoration:none;color:inherit;
		padding:.5rem 1.1rem;border-radius:11px;transition:.15s;min-width:8.5rem;
		/* transparent edge so gaining a real border on .is-active does not
		   shift the tab by a pixel */
		border:1px solid transparent}
	.tdt-aiswitch__tab:hover{background:var(--aim-hover)}
	.tdt-aiswitch__tab.is-active{
		background:var(--aim-raised);box-shadow:0 1px 3px var(--aim-raised-shadow);
		border:1px solid var(--aim-raised-line)}
	.tdt-aiswitch__label{font-weight:700;font-size:.95rem;line-height:1.2}
	.tdt-aiswitch__hint{font-size:.72rem;opacity:.55;line-height:1.2}
	.tdt-aiswitch__tab.is-active .tdt-aiswitch__hint{opacity:.7}

	/* Small green dot on the "checked hourly" lines, matching the per-row
	   live-price marker so the two read as the same signal. */
	.tdt-aim__pulse{
		display:inline-block;width:.42rem;height:.42rem;border-radius:50%;
		background:var(--aim-ok);margin-right:.4rem;vertical-align:middle;
		box-shadow:0 0 0 .16rem var(--aim-ok-line)}

	.tdt-aim__controls{display:flex;flex-wrap:wrap;align-items:center;gap:.75rem 1.25rem;margin:0 0 .8rem}
	.tdt-aim__controls .tdt-aim__filters{margin:0}
	.tdt-aim__status{
		font-size:.82rem;line-height:1.55;margin:0 0 .55rem;opacity:1;max-width:72ch;
		padding:.6rem .85rem;border-radius:10px;background:var(--aim-ok-bg);
		border:1px solid var(--aim-ok-line)}
	.tdt-aim__status strong{font-weight:700}
	.tdt-aim__count{font-size:.8rem;opacity:.5;margin:0 0 1rem;font-variant-numeric:tabular-nums}
	.tdt-aim__auto{color:var(--aim-warn);font-weight:700;opacity:1!important}
	.tdt-aim.is-empty .tdt-aim__list::after{
		content:"No models match those filters.";display:block;padding:1.5rem;
		font-size:.9rem;opacity:.55;text-align:center;
		border:1px dashed var(--rule,rgba(128,128,128,.3));border-radius:14px}

	/* Open-weights toggle. Deliberately a different shape from the category
	   pills — it stacks WITH a category rather than replacing it, and looking
	   identical would imply it was another mutually-exclusive option. */
	.tdt-aim__oss{
		font:inherit;font-size:.85rem;font-weight:600;cursor:pointer;
		display:inline-flex;align-items:center;gap:.5rem;
		padding:.42rem .8rem .42rem .6rem;border-radius:10px;
		border:1px solid var(--rule,rgba(128,128,128,.25));
		background:transparent;color:var(--ink,inherit);transition:.15s}
	.tdt-aim__oss:hover{border-color:var(--aim-ok)}
	.tdt-aim__ossbox{
		width:1rem;height:1rem;border-radius:5px;flex:0 0 auto;
		border:1.5px solid var(--rule,rgba(128,128,128,.5));transition:.15s;position:relative}
	.tdt-aim__oss.is-active{border-color:var(--aim-ok);background:var(--aim-ok-bg);color:var(--aim-ok)}
	.tdt-aim__oss.is-active .tdt-aim__ossbox{background:var(--aim-ok);border-color:var(--aim-ok)}
	.tdt-aim__oss.is-active .tdt-aim__ossbox::after{
		content:"";position:absolute;left:.29rem;top:.11rem;width:.24rem;height:.48rem;
		border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
	.tdt-aim__osscount{font-size:.72rem;font-weight:700;opacity:.6;font-variant-numeric:tabular-nums}

	.tdt-aim__filters,.tdt-aimo__tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1.4rem}
	.tdt-aim__fbtn,.tdt-aimo__tab{
		font:inherit;font-size:.875rem;font-weight:600;cursor:pointer;
		display:inline-flex;align-items:center;gap:.45rem;
		padding:.45rem .85rem;border-radius:999px;
		border:1px solid var(--rule,rgba(128,128,128,.25));
		background:transparent;color:var(--ink,inherit);
		transition:background .15s,border-color .15s,color .15s}
	.tdt-aim__fbtn span{
		font-size:.7rem;font-weight:700;font-variant-numeric:tabular-nums;
		padding:.08rem .38rem;border-radius:999px;
		background:rgba(128,128,128,.16);opacity:.8}
	.tdt-aim__fbtn:hover,.tdt-aimo__tab:hover{border-color:var(--ink,#111)}
	.tdt-aim__fbtn.is-active,.tdt-aimo__tab.is-active{
		background:var(--ink,#111);color:var(--canvas,#fff);border-color:var(--ink,#111)}
	.tdt-aim__fbtn.is-active span{background:rgba(255,255,255,.22);opacity:1}

	.tdt-aim__list{display:flex;flex-direction:column;gap:.5rem}
	.tdt-aim__row{
		display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.5rem 1.75rem;align-items:center;
		padding:1rem 1.15rem;border-radius:14px;
		border:1px solid var(--rule,rgba(128,128,128,.2));
		background:var(--surface,rgba(128,128,128,.025));
		transition:border-color .15s,transform .15s}
	.tdt-aim__row:hover{border-color:rgba(128,128,128,.42);transform:translateY(-1px)}
	.tdt-aim__name{margin:0 0 .3rem;font-size:1.03rem;font-weight:700;line-height:1.25}
	.tdt-aim__name a{text-decoration:none;color:inherit}
	.tdt-aim__name a:hover{text-decoration:underline;text-underline-offset:3px}
	.tdt-aim__tags{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin-bottom:.4rem;
		font-size:.75rem;line-height:1.4}
	.tdt-aim__tags span{opacity:.8}
	/* Separator dots instead of a row of grey chips — the chips competed with
	   the filter pills directly above and made every row look like a toolbar. */
	.tdt-aim__tags span+span::before{content:"·";margin-right:.5rem;opacity:.5}
	.tdt-aim__open{color:var(--aim-ok);font-weight:700;opacity:1!important}
	.tdt-aim__note{margin:0;font-size:.9rem;line-height:1.5;opacity:.88;max-width:62ch}
	.tdt-aim__price{
		text-align:right;font-weight:700;font-size:1rem;white-space:nowrap;
		font-variant-numeric:tabular-nums;line-height:1.3}
	.tdt-aim__price span{
		display:block;font-weight:500;font-size:.7rem;opacity:.55;
		text-transform:uppercase;letter-spacing:.04em;margin-top:.2rem;white-space:normal}
	.tdt-aim__live{
		display:inline-flex;align-items:center;gap:.28rem;margin-top:.35rem;
		font-size:.66rem;font-style:normal;font-weight:700;letter-spacing:.04em;
		text-transform:uppercase;color:var(--aim-ok)}
	.tdt-aim__live::before{
		content:"";width:.42rem;height:.42rem;border-radius:50%;background:var(--aim-ok);
		box-shadow:0 0 0 .18rem var(--aim-ok-line)}
	.tdt-aim-na{font-weight:500;opacity:.45}
	.tdt-aim__source{font-size:.8rem;opacity:.6;margin-top:1.25rem;line-height:1.55;max-width:70ch}
	.tdt-aim-moved{font-size:.92rem;opacity:.8;padding:.9rem 1.1rem;border-radius:12px;
		border:1px dashed var(--rule,rgba(128,128,128,.35));max-width:70ch}

	.tdt-aimo__list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.15rem}
	.tdt-aimo__list a{
		display:flex;align-items:center;gap:.9rem;text-decoration:none;color:inherit;
		padding:.6rem .8rem;border-radius:10px;border:1px solid transparent;transition:.15s}
	.tdt-aimo__list a:hover{border-color:var(--rule,rgba(128,128,128,.28));background:rgba(128,128,128,.05)}
	.tdt-aimo__rank{font-variant-numeric:tabular-nums;font-weight:700;opacity:.35;min-width:1.3rem;font-size:.85rem}
	.tdt-aimo__body{flex:1;min-width:0;display:flex;flex-direction:column;gap:.2rem}
	.tdt-aimo__id{font-family:var(--font-mono,ui-monospace,monospace);font-size:.84rem;word-break:break-word}
	.tdt-aimo__lic{font-size:.72rem;font-weight:600;letter-spacing:.01em}
	.tdt-aimo__lic--ok{color:var(--aim-ok)}
	.tdt-aimo__lic--warn{color:var(--aim-warn)}
	.tdt-aimo__lic--no{color:var(--aim-no)}
	.tdt-aimo__likes{font-size:.78rem;opacity:.55;white-space:nowrap;font-variant-numeric:tabular-nums}
	.tdt-aimo__legend{
		display:flex;flex-wrap:wrap;gap:.35rem 1.1rem;margin:.9rem 0 0;
		font-size:.75rem;opacity:.7}
	.tdt-aimo__legend b{font-weight:700}

	/* Changelog rows ([ai_model_changelog]) */
	.tdt-aim-log{list-style:none;margin:0 0 1.5rem;padding:0;display:flex;
		flex-direction:column;gap:.35rem;max-width:78ch}
	.tdt-aim-log__row{display:grid;grid-template-columns:7.5rem 1fr;gap:.15rem .9rem;
		padding:.65rem .85rem;border:1px solid var(--aim-raised-line,rgba(128,128,128,.18));
		border-radius:10px;background:var(--aim-raised,#fff);
		box-shadow:0 1px 3px var(--aim-raised-shadow,rgba(0,0,0,.06))}
	.tdt-aim-log__row time{grid-row:span 2;font-size:.78rem;opacity:.6;
		font-variant-numeric:tabular-nums}
	.tdt-aim-log__model{font-weight:650;font-size:.95rem}
	.tdt-aim-log__maker{font-weight:400;font-size:.8rem;opacity:.55;margin-left:.45rem}
	.tdt-aim-log__what{font-size:.88rem;opacity:.85}
	.tdt-aim-log__what s{opacity:.65}
	.tdt-aim-log__delta{font-style:normal;font-weight:700;color:var(--aim-no)}
	.tdt-aim-log__delta.is-down{color:var(--aim-ok)}
	.tdt-aim-log__src{font-size:.75rem;white-space:nowrap;margin-left:.4rem;opacity:.7}
	.tdt-aim-log--empty{font-size:.9rem;opacity:.75;max-width:62ch}
	.tdt-aim-empty{font-size:.95rem;opacity:.75;max-width:62ch;margin:0 0 1.5rem;
		padding:.9rem 1.1rem;border:1px dashed var(--aim-raised-line,rgba(128,128,128,.35));
		border-radius:12px}

	/* Jump links under the lede on /ai-models/ — the five modality pages plus
	   Compare / Best / Changelog, so a visitor who does not want the full table
	   is one tap from a shortlist. Plain HTML in the page content, styled here
	   with the rest of the section. */
	.tdt-aim-jump{display:flex;flex-wrap:wrap;gap:.4rem .55rem;align-items:center;
		margin:0 0 1.6rem;font-size:.86rem}
	.tdt-aim-jump a{
		display:inline-block;padding:.3rem .7rem;border-radius:999px;text-decoration:none;
		color:inherit;border:1px solid var(--aim-raised-line,rgba(128,128,128,.28));
		transition:.15s}
	.tdt-aim-jump a:hover{background:var(--aim-face,rgba(128,128,128,.1));
		border-color:var(--aim-ok)}
	.tdt-aim-jump span{opacity:.3}
	@media(max-width:640px){
		.tdt-aim-log__row{grid-template-columns:1fr}
		.tdt-aim-log__row time{grid-row:auto}
	}

	@media(max-width:640px){
		.tdt-aim__row{grid-template-columns:1fr;gap:.6rem}
		.tdt-aim__price{text-align:left;font-size:.95rem}
		.tdt-aim__price span{display:inline;margin-left:.35rem}
		.tdt-aim__live{margin-top:.25rem}
	}
	</style>
	<?php
}, 20 );
