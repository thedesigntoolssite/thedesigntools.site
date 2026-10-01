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

	/* The hub's sidebar filters read these two. Explicit schemas for the same
	   reason as aim_use_cases — bare show_in_rest on a non-string type gets
	   dropped from the endpoint args. aim_monthly is USD per seat per month
	   (0 = free, blank = unknown / API-priced); aim_quality is the editorial
	   0–100 score, 0 = not rated yet (never invent a score to fill the UI). */
	foreach ( array(
		'aim_quality' => 'number',
		'aim_monthly' => 'number',
	) as $aim_k => $aim_t ) {
		register_post_meta( 'tdt_ai_model', $aim_k, array(
			'type'              => $aim_t,
			'single'            => true,
			/* No 'default': get_metadata() honours it, so an unset key would
			   read back as 0 and every unpriced model would look free. An
			   unset key reads as '' instead, which each caller checks. */
			'show_in_rest'      => array( 'schema' => array( 'type' => $aim_t ) ),
			'auth_callback'     => function () { return current_user_can( 'edit_posts' ); },
		) );
	}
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
			array(
				'key' => 'field_aim_monthly', 'label' => 'Seat price (per month, USD)',
				'name' => 'aim_monthly', 'type' => 'number', 'min' => 0, 'step' => 0.5,
				'instructions' => 'What one seat costs per month, e.g. 10. Use 0 for '
					. 'free-to-run models. Leave blank when the model is API-only or '
					. 'the price is not published — blank never shows as "free".',
			),
			array(
				'key' => 'field_aim_quality', 'label' => 'Quality score (0–100)',
				'name' => 'aim_quality', 'type' => 'number', 'min' => 0, 'max' => 100, 'step' => 1,
				'instructions' => 'Editorial score, labelled as our own opinion on the '
					. 'page. Leave blank until it has actually been rated — the '
					. 'directory never shows an invented number.',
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
			'per_second'   => $row['output_cost_per_video_per_second']
				?? ( $row['output_cost_per_second'] ?? ( $row['input_cost_per_second'] ?? null ) ),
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

		$rates = array_filter( array(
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
		), function ( $v ) { return null !== $v && '' !== $v; } );
		$price = tdt_aim_format_price( $rates );
		if ( '' === $price ) { continue; }
		$auto[ $cat ][] = array(
			'key'      => $k,
			'provider' => $row['litellm_provider'] ?? '',
			'price'    => $price,
			/* Raw rates ride along so the hub can compute cost-per-task for
			   these rows too — without them only curated models could show a
			   task cost and auto rows sank to the bottom of every sort. */
			'rates'    => $rates,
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

/* ---------------------------------------------------------------- helpers */

/* Cost of one standard task, computed from published per-unit rates.
   The assumptions are fixed and editable here, and the methodology page
   states them — an estimate whose arithmetic you cannot see is a guess.
   Returns array( cost|null, task key, label ):

     cost null  → nothing honest to compute (seat-priced product, a unit we
                  do not model, or an unpublished rate). The UI says
                  "Not disclosed" rather than inventing a number. */
function tdt_aim_task_cost( $rates, $cat ) {
	$tasks = array(
		'llm'    => array( 'article', '1,000-word article' ),
		'image'  => array( 'image', '1 image, 1024 px' ),
		'video'  => array( 'video', '10 s video clip' ),
		'speech' => array( 'voice', '1 min of voiceover' ),
		'music'  => array( 'music', '1 full music track' ),
	);
	$task = $tasks[ $cat ] ?? array( 'task', 'standard task' );
	$r    = is_array( $rates ) ? $rates : array();
	if ( ! $r ) { return array( null, $task[0], $task[1] ); }

	$mode = (string) ( $r['mode'] ?? '' );

	/* Language: 1,500 input + 500 output tokens ≈ a 1,000-word article.
	   (The methodology page quotes the same numbers.) */
	if ( ( isset( $r['in_tok'] ) || isset( $r['out_tok'] ) ) && ! in_array( $mode, array( 'image_generation', 'image_edit', 'video_generation', 'audio_speech', 'audio_transcription' ), true ) ) {
		$in  = isset( $r['in_tok'] ) ? (float) $r['in_tok'] * 1500 : 0;
		$out = isset( $r['out_tok'] ) ? (float) $r['out_tok'] * 500 : 0;
		$c   = $in + $out;
		return array( $c > 0 ? $c : null, $task[0], $task[1] );
	}
	if ( isset( $r['per_image'] ) ) {
		return array( (float) $r['per_image'], $task[0], $task[1] );
	}
	if ( isset( $r['out_img_tok'] ) ) {
		/* Image-token pricing (GPT Image and family) has no published
		   "per image" rate — the provider bills output tokens. OpenAI
		   documents 1,056 tokens for a medium-quality 1024 px image, so that
		   is the assumption this calculation uses, and it is labelled as one
		   on the methodology page. */
		return array( (float) $r['out_img_tok'] * 1056, $task[0], $task[1] );
	}
	if ( isset( $r['per_second'] ) && 'video_generation' === $mode ) {
		return array( (float) $r['per_second'] * 10, $task[0], $task[1] );
	}
	if ( isset( $r['per_second'] ) && 'audio_speech' === $mode ) {
		return array( (float) $r['per_second'] * 60, $task[0], $task[1] );
	}
	if ( isset( $r['per_char'] ) ) {
		/* 750 characters ≈ one minute of narration. */
		return array( (float) $r['per_char'] * 750, $task[0], $task[1] );
	}
	/* audio_transcription and anything else with a unit this page does not
	   model: no task cost, shown as "Not disclosed". */
	return array( null, $task[0], $task[1] );
}

function tdt_aim_fmt_cost( $c ) {
	if ( null === $c ) { return ''; }
	$dec = $c >= 1 ? 2 : ( $c >= 0.1 ? 3 : 4 );
	return '$' . rtrim( rtrim( number_format( (float) $c, $dec ), '0' ), '.' );
}

/* Monthly seat price: aim_monthly meta wins (editorial, explicit), then the
   "From $10/mo" / "Free …" pattern in the manual price string. Returns
   float, or null when unknown — null is NOT zero and must never render or
   filter as "free". */
function tdt_aim_parse_monthly( $pid ) {
	$meta = get_post_meta( $pid, 'aim_monthly', true );
	if ( '' !== $meta && null !== $meta && false !== $meta ) {
		return (float) $meta;
	}
	$s = trim( (string) get_post_meta( $pid, 'aim_price', true ) );
	if ( '' === $s ) { return null; }
	if ( preg_match( '/free\b/i', $s ) && ! preg_match( '/from|\$|\/mo/i', $s ) ) { return 0.0; }
	if ( preg_match( '/(?:from\s*)?\$\s*([\d.]+)\s*(?:\/|per\s*)mo/i', $s, $m ) ) {
		return (float) $m[1];
	}
	return null;
}

/* Normalised name for deduplicating the Hugging Face merge: org prefix
   dropped, case and punctuation gone, so "FLUX.1 dev" matches
   "black-forest-labs/FLUX.1-dev". */
function tdt_aim_norm_name( $n ) {
	$n = strtolower( (string) $n );
	if ( false !== strpos( $n, '/' ) ) {
		$n = substr( $n, strrpos( $n, '/' ) + 1 );
	}
	return preg_replace( '/[^a-z0-9]/', '', $n );
}

/* Editorial review window behind the "Last updated / Next update" line.
   The dates are editorial data, not machine state: the hub launched
   2 Oct 2026 with a 14-day window, and only a review that actually
   happened may move them (write the option then). A seed older than
   launch — the UTC/local midnight race on first render — is rebuilt
   from the launch constants exactly once. */
function tdt_aim_review_dates() {
	$d = get_option( 'tdt_aim_review_dates' );
	if ( is_array( $d ) && ! empty( $d['last'] ) && $d['last'] < '2026-10-02' ) {
		$d = null;
	}
	if ( ! is_array( $d ) || empty( $d['last'] ) || empty( $d['next'] ) ) {
		$d = array(
			'last' => '2026-10-02',
			'next' => '2026-10-16',
		);
		update_option( 'tdt_aim_review_dates', $d, false );
	}
	return $d;
}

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
		$cat   = (string) get_post_meta( $p->ID, 'aim_category', true );
		$open  = (bool) get_post_meta( $p->ID, 'aim_open', true );
		list( $cost, $task, $task_label ) = tdt_aim_task_cost( $row, $cat );
		if ( null === $cost && $open ) {
			$cost = 0.0;  // self-hosted: the marginal cost really is zero
			$task_label = 'Free, self-hosted';
		}
		$out[] = array(
			'name'  => get_the_title( $p ),
			'cat'   => $cat,
			'maker' => (string) get_post_meta( $p->ID, 'aim_maker', true ),
			'note'  => (string) get_post_meta( $p->ID, 'aim_note', true ),
			'url'   => (string) get_post_meta( $p->ID, 'aim_url', true ),
			'open'  => $open,
			'price' => $price,
			'live'  => $live,
			/* Use-case slugs ("logo-design", "voiceover"…) — what the
			   /ai-models/best/* pages filter on. Empty until a model is
			   tagged in wp-admin. */
			'use'   => (array) get_post_meta( $p->ID, 'aim_use_cases', true ),
			/* Sidebar/sort data for the hub filters (mockup, 2 Oct 2026). */
			'monthly'  => tdt_aim_parse_monthly( $p->ID ),
			'quality'  => (int) get_post_meta( $p->ID, 'aim_quality', true ),
			'cost'     => $cost,
			'task'     => $task,
			'task_label' => $task_label,
			'new'      => false,
			'date'     => (string) $p->post_date,
			/* Context window is only a meaningful spec for language models. The
			   dataset carries a max_input_tokens for video models too (Veo
			   reports 1,024), which rendered as "1K context" on a video
			   generator and read as a limitation rather than a prompt length. */
			'ctx'   => ( isset( $row['ctx'] ) && 'llm' === $cat )
				? tdt_aim_format_ctx( $row['ctx'] ) . ' context' : '',
			'ctx_num' => ( 'llm' === $cat && isset( $row['ctx'] ) ) ? (int) $row['ctx'] : 0,
			'auto'  => false,
		);
	}

	/* Append anything the dataset carries that nobody has written up yet.
	   Flagged 'auto' so the template can mark it — these have real pricing but
	   no hand-written verdict, and presenting them as reviewed would break the
	   promise the rest of the directory makes. */
	foreach ( (array) ( $prices['auto'] ?? array() ) as $cat => $list ) {
		foreach ( $list as $a ) {
			list( $cost, $task, $task_label ) = tdt_aim_task_cost( $a['rates'] ?? array(), $cat );
			$out[] = array(
				'name'  => $a['key'],
				'cat'   => $cat,
				'maker' => $a['provider'],
				'note'  => '',
				'url'   => '',
				'open'  => false,
				'price' => $a['price'],
				'live'  => true,
				'use'   => array(),
				'monthly'    => null,
				'quality'    => 0,
				'cost'       => $cost,
				'task'       => $task,
				'task_label' => $task_label,
				'new'        => true,  // only surfaced within 30 days of first sighting
				'date'       => '',
				'ctx'        => '',
				'ctx_num'    => 0,
				'auto'       => true,
			);
		}
	}

	/* One list, not two: the top Hugging Face open-weight models join the
	   same rows as everything else (they used to live in a separate section
	   below the fold, which meant "open models" could never be sorted or
	   filtered alongside the rest). Deduped by normalised name so the
	   curated FLUX/SDXL/Hunyuan entries don't appear twice. */
	$seen_names = array();
	foreach ( $out as $o ) {
		$seen_names[ tdt_aim_norm_name( $o['name'] ) ] = true;
	}
	$hf = tdt_aim_hf();
	foreach ( (array) ( $hf['cats'] ?? array() ) as $cat => $list ) {
		foreach ( $list as $h ) {
			$short = ( false !== strpos( $h['id'], '/' ) )
				? substr( $h['id'], strrpos( $h['id'], '/' ) + 1 ) : $h['id'];
			$norm  = tdt_aim_norm_name( $short );
			if ( '' === $norm || isset( $seen_names[ $norm ] ) ) { continue; }
			$seen_names[ $norm ] = true;
			list( $lic_state, $lic_note ) = tdt_aim_licence_status( $h['licence'] ?? '' );
			$out[] = array(
				'name'  => $short,
				'cat'   => $cat,
				'maker' => ( false !== strpos( $h['id'], '/' ) )
					? substr( $h['id'], 0, strpos( $h['id'], '/' ) ) : '',
				'note'  => '',
				'url'   => 'https://huggingface.co/' . $h['id'],
				'open'  => true,
				'price' => 'Free (open weights)',
				'live'  => false,
				'use'   => array(),
				'monthly'    => 0.0,
				'quality'    => 0,
				'cost'       => 0.0,
				'task'       => tdt_aim_task_cost( array(), $cat )[1],
				'task_label' => 'Free, self-hosted',
				'new'        => false,
				'date'       => '',
				'ctx'        => '',
				'ctx_num'    => 0,
				/* Licence is verified from the HF tag list — that part IS
				   checked — but there is no hand-written verdict yet, so the
				   "not reviewed" marker stays honest. */
				'auto'       => true,
				'lic_state'  => $lic_state,
				'lic_note'   => $lic_note,
				'lic_slug'   => (string) ( $h['licence'] ?? '' ),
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
	     [ai_models modality="video" limit="8"]  → a top-picks block

	   The hub ([ai_models]) renders the full comparison desk from the design
	   mockup: search, modality tabs, a sticky filter sidebar, removable
	   filter chips, sort control and the four-model compare dock. */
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
	$is_hub = ( ! $modality && ! $use_case && ! $limit );

	/* Which tab starts active. A modality page opens on its own tab so its
	   type-specific filters are visible immediately; a use-case page only
	   does when every match is the same type; the hub opens on All. */
	$def_cat = 'all';
	if ( $modality ) {
		$def_cat = $modality;
	} elseif ( $use_case ) {
		$ucats = array();
		foreach ( $models as $m ) { $ucats[ $m['cat'] ] = true; }
		if ( 1 === count( $ucats ) ) { $def_cat = array_keys( $ucats )[0]; }
	}

	$makers = array();
	foreach ( $models as $m ) {
		if ( '' !== trim( (string) $m['maker'] ) ) { $makers[ $m['maker'] ] = true; }
	}
	$makers = array_keys( $makers );
	usort( $makers, 'strcasecmp' );

	/* The sidebar "Cost per task" select. The first entry keeps each model on
	   its own natural task (the default — nothing is filtered out by it);
	   picking a task groups the models that can do it first, so it acts as a
	   sort modifier with a chip, never as a filter that hides results. */
	$task_opts = array(
		''        => 'Any task (standard cost)',
		'article' => '1,000-word article',
		'image'   => '1 image, 1024 px',
		'voice'   => '1 min of voiceover',
		'music'   => '1 full music track',
		'video'   => '10 s video clip',
	);

	$any_use = false;
	$any_ctx = false;
	foreach ( $models as $m ) {
		if ( ! empty( $m['use'] ) ) { $any_use = true; }
		if ( (int) ( $m['ctx_num'] ?? 0 ) >= 100000 ) { $any_ctx = true; }
	}

	/* Rows ---------------------------------------------------------------- */
	$rows_html = '';
	foreach ( $models as $m ) {
		$cat   = (string) $m['cat'];
		$name  = (string) $m['name'];
		$mo    = $m['monthly'] ?? null;      // float|null — null means unknown, NOT free
		$q     = (int) ( $m['quality'] ?? 0 ); // 0 = not rated yet (shown as —)
		$cost  = $m['cost'] ?? null;          // null = nothing honest to compute
		$open  = ! empty( $m['open'] );
		$auto  = ! empty( $m['auto'] );
		$ppu   = ! empty( $m['live'] );
		$sub   = ( null !== $mo && (float) $mo > 0 );
		$free  = $open || ( null !== $mo && (float) $mo <= 0 );

		$price_html = wp_kses( (string) $m['price'], array( 'span' => array( 'class' => array() ) ) );
		$price_text = wp_strip_all_tags( (string) $m['price'] );

		if ( null === $cost ) {
			$cost_b = '—';
			$cost_span = 'Not disclosed';
			$cost_text = 'Not disclosed';
		} elseif ( 'Free, self-hosted' === $m['task_label'] ) {
			$cost_b = tdt_aim_fmt_cost( $cost );
			$cost_span = 'Free, self-hosted';
			$cost_text = 'Free, self-hosted';
		} else {
			$cost_b = tdt_aim_fmt_cost( $cost );
			$cost_span = 'per ' . $m['task_label'];
			$cost_text = $cost_b . ' per ' . $m['task_label'];
		}

		/* Middle "key spec" line: the context window for language models (the
		   only place a raw token count reads as a spec), otherwise the
		   verified licence id, otherwise nothing — the quality line still
		   renders. Never an invented figure. */
		$spec = trim( (string) ( $m['ctx'] ?? '' ) );
		if ( '' === $spec ) { $spec = trim( (string) ( $m['lic_slug'] ?? '' ) ); }
		$compare_spec = '' !== $spec ? $spec
			: ( trim( (string) ( $m['note'] ?? '' ) ) ?: '—' );

		$badges = '';
		if ( $open ) { $badges .= '<span class="tdt-aim-badge tdt-aim-badge--oss">Open weights</span>'; }
		elseif ( $free ) { $badges .= '<span class="tdt-aim-badge tdt-aim-badge--free">Free to run</span>'; }
		if ( $sub ) { $badges .= '<span class="tdt-aim-badge">Subscription</span>'; }
		$lic_state = $m['lic_state'] ?? '';
		if ( $lic_state ) {
			$badges .= '<span class="tdt-aim-badge tdt-aim-badge--' . esc_attr( $lic_state ) . '">'
				. esc_html( $m['lic_note'] ?? '' ) . '</span>';
		}
		if ( $auto ) {
			$badges .= '<span class="tdt-aim-badge tdt-aim-badge--warn">Not reviewed yet</span>';
		}

		$byline = $m['maker']
			? $m['maker'] . ' · ' . ( $cats[ $cat ] ?? $cat )
			: ( $cats[ $cat ] ?? $cat );

		$hay = strtolower( $name . ' ' . $m['maker'] . ' ' . $m['note'] . ' '
			. ( $cats[ $cat ] ?? $cat ) . ' ' . implode( ' ', (array) $m['use'] ) . ' '
			. $price_text . ' ' . $m['task_label'] . ' ' . $compare_spec );

		$rows_html .= '<article class="tdt-aim__row"'
			. ' data-cat="' . esc_attr( $cat ) . '"'
			. ' data-open="' . ( $open ? '1' : '0' ) . '"'
			. ' data-monthly="' . ( null === $mo ? '' : (string) (float) $mo ) . '"'
			. ' data-quality="' . $q . '"'
			. ' data-maker="' . esc_attr( $m['maker'] ) . '"'
			. ' data-cost="' . ( null === $cost ? '' : (string) $cost ) . '"'
			. ' data-costtext="' . esc_attr( $cost_text ) . '"'
			. ' data-task="' . esc_attr( $m['task'] ) . '"'
			. ' data-new="' . ( ! empty( $m['new'] ) ? '1' : '0' ) . '"'
			. ' data-date="' . esc_attr( $m['date'] ?? '' ) . '"'
			. ' data-sub="' . ( $sub ? '1' : '0' ) . '"'
			. ' data-ppu="' . ( $ppu ? '1' : '0' ) . '"'
			. ' data-free="' . ( $free ? '1' : '0' ) . '"'
			. ' data-uses="' . esc_attr( implode( ' ', (array) $m['use'] ) ) . '"'
			. ' data-ctx="' . (int) ( $m['ctx_num'] ?? 0 ) . '"'
			. ' data-pricetext="' . esc_attr( $price_text ) . '"'
			. ' data-spec="' . esc_attr( $compare_spec ) . '"'
			. ' data-name="' . esc_attr( $name ) . '"'
			. ' data-hay="' . esc_attr( $hay ) . '">'
			. '<div class="tdt-aim__id">'
			. '<h3 class="tdt-aim__name">'
			. ( $m['url']
				? '<a href="' . esc_url( $m['url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $name ) . '</a>'
				: esc_html( $name ) )
			. '</h3>'
			. '<small class="tdt-aim__by">' . esc_html( $byline ) . '</small>'
			. ( $badges ? '<div class="tdt-aim__badges">' . $badges . '</div>' : '' )
			. ( $m['note'] ? '<p class="tdt-aim__note">' . esc_html( $m['note'] ) . '</p>' : '' )
			. '</div>'
			. '<div class="tdt-aim__cost"><b>' . esc_html( $cost_b ) . '</b>'
			. '<span>' . esc_html( $cost_span ) . '</span></div>'
			. '<div class="tdt-aim__spec"><b>' . $price_html . '</b>'
			. ( '' !== $spec ? '<br>' . esc_html( $spec ) : '' )
			. '<br>Quality <b>' . ( $q > 0 ? $q . '/100' : '—' ) . '</b></div>'
			. '<input type="checkbox" class="tdt-aim__pick" aria-label="Compare ' . esc_attr( $name ) . '">'
			. '</article>';
	}

	/* Tabs (hero pills) --------------------------------------------------- */
	$pills = '<button type="button" class="tdt-aim__fbtn'
		. ( 'all' === $def_cat ? ' is-active' : '' ) . '" data-cat="all"'
		. ' aria-pressed="' . ( 'all' === $def_cat ? 'true' : 'false' ) . '">'
		. 'All <span>' . count( $models ) . '</span></button>';
	foreach ( $cats as $key => $label ) {
		if ( empty( $counts[ $key ] ) ) { continue; }
		$on = ( $def_cat === $key );
		$pills .= '<button type="button" class="tdt-aim__fbtn' . ( $on ? ' is-active' : '' )
			. '" data-cat="' . esc_attr( $key ) . '"'
			. ' aria-pressed="' . ( $on ? 'true' : 'false' ) . '">'
			. esc_html( $label ) . ' <span>' . (int) $counts[ $key ] . '</span></button>';
	}

	$prov_html = '<option value="">All providers</option>';
	foreach ( $makers as $mk ) {
		$prov_html .= '<option>' . esc_html( $mk ) . '</option>';
	}
	$task_html = '';
	foreach ( $task_opts as $tk => $tl ) {
		$task_html .= '<option value="' . esc_attr( $tk ) . '">' . esc_html( $tl ) . '</option>';
	}

	/* Sidebar capability groups. Only data we actually back is offered — no
	   "voice cloning" checkbox until a model has been tagged with it. */
	$groups = array(
		array(
			'g'  => 'Price',
			'o'  => 1,
			'i'  => array(
				array( 'sub', 'Subscription' ),
				array( 'ppu', 'Pay per use' ),
				array( 'free', 'Free to run' ),
			),
		),
		array(
			'g'  => 'Licence',
			'o'  => 1,
			'i'  => array( array( 'open', 'Open source or open weights' ) ),
		),
	);
	if ( $any_use ) {
		$groups[] = array(
			'g' => 'Use case',
			'i' => array(
				array( 'u-logo', 'Logo and branding' ),
				array( 'u-voice', 'Voiceover and podcast' ),
				array( 'u-video', 'Product video' ),
			),
		);
	}
	if ( $any_ctx ) {
		$groups[] = array(
			'g' => 'Text options',
			'm' => 'llm',
			'i' => array( array( 'ctx', '100K+ context window' ) ),
		);
	}

	$review = tdt_aim_review_dates();
	$fresh  = number_format_i18n( count( $models ) ) . ' models tracked. Last updated '
		. date( 'j M Y', strtotime( $review['last'] ) ) . '. Next update '
		. date( 'j M Y', strtotime( $review['next'] ) ) . '.';

	$watching  = (int) ( $prices['watching'] ?? 0 );
	$new_count = count( array_filter( $models, function ( $m ) { return ! empty( $m['auto'] ); } ) );
	$source    = '<p class="tdt-aim__source">'
		. '<span class="tdt-aim__pulse" aria-hidden="true"></span>'
		. 'Prices checked hourly against the '
		. '<a href="https://github.com/BerriAI/litellm" target="_blank" rel="noopener nofollow">LiteLLM</a> dataset'
		. ( ! empty( $prices['fetched_at'] )
			? ' &middot; last updated ' . esc_html( human_time_diff( $prices['fetched_at'] ) ) . ' ago'
			: '' )
		. '. API rates, not seat subscriptions.'
		. ( $watching
			? ' Watching ' . esc_html( number_format_i18n( $watching ) ) . ' models for new releases'
				. ( $new_count
					? ' &mdash; ' . (int) $new_count . ' added in the last 30 days, marked <em>not reviewed yet</em>.'
					: '.' )
			: '' )
		. '</p>';

	$js_cfg = wp_json_encode( array(
		'cats'   => $cats,
		'tasks'  => $task_opts,
		'groups' => $groups,
		'def'    => $def_cat,
	) );

	ob_start(); ?>
	<div class="tdt-aim<?php echo $is_hub ? ' tdt-aim--hub' : ''; ?>"
		data-total="<?php echo (int) count( $models ); ?>"
		data-default-cat="<?php echo esc_attr( $def_cat ); ?>">
		<?php if ( $is_hub ) : ?>
		<form class="tdt-aim__search" role="search" onsubmit="return false">
			<input type="search" id="tdt-aim-q" placeholder="Search models, e.g. logo, voiceover, text to speech" aria-label="Search models" autocomplete="off">
			<button class="tdt-aim-btn" type="submit">Search</button>
		</form>
		<?php endif; ?>

		<div class="tdt-aim__tabs" role="group" aria-label="Filter models by category">
			<?php echo $pills; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php if ( $is_hub ) : ?>
		<p class="tdt-aim__fval tdt-aim__fresh"><?php echo esc_html( $fresh ); ?></p>
		<?php endif; ?>

		<div class="tdt-aim__layout">
			<aside class="tdt-aim__side" aria-label="Filters">
				<div class="tdt-aim__fh">
					<strong>Filters</strong>
					<button type="button" class="tdt-aim__lnk" id="tdt-aim-rst">Reset all</button>
				</div>
				<fieldset class="tdt-aim__fs">
					<legend>Max monthly price</legend>
					<input type="range" id="tdt-aim-price" min="0" max="100" value="100" aria-label="Max monthly price">
					<div class="tdt-aim__fval" id="tdt-aim-pv">Up to $100/mo</div>
				</fieldset>
				<fieldset class="tdt-aim__fs">
					<legend>Minimum quality</legend>
					<input type="range" id="tdt-aim-qmin" min="0" max="100" value="0" aria-label="Minimum quality score">
					<div class="tdt-aim__fval" id="tdt-aim-qv">Any quality</div>
				</fieldset>
				<fieldset class="tdt-aim__fs">
					<legend>Provider</legend>
					<select id="tdt-aim-prov" aria-label="Provider"><?php echo $prov_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></select>
				</fieldset>
				<fieldset class="tdt-aim__fs">
					<legend>Cost per task</legend>
					<select id="tdt-aim-task" aria-label="Cost per task"><?php echo $task_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></select>
				</fieldset>
				<div class="tdt-aim__groups" id="tdt-aim-groups"></div>
				<p class="tdt-aim__fval" id="tdt-aim-hint" hidden>Pick a type above to see filters for it, like context window for text models.</p>
			</aside>

			<section class="tdt-aim__results">
				<div class="tdt-aim__bar">
					<div class="tdt-aim__chips" id="tdt-aim-chips" aria-live="polite"></div>
					<label class="tdt-aim__sort">Sort
						<select id="tdt-aim-sort" aria-label="Sort models">
							<option value="cost">Cheapest per task</option>
							<option value="q">Highest quality</option>
							<option value="new">Newest</option>
						</select>
					</label>
				</div>

				<div class="tdt-aim__list" id="tdt-aim-list">
					<?php echo $rows_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>

				<div class="tdt-aim__emptybox" id="tdt-aim-empty" hidden>
					<b>No models match these filters.</b>
					<p>Remove a filter, or <a href="/ai-models/submit/">submit the model you are looking for</a>.</p>
				</div>

				<div class="tdt-aim-cmp" id="tdt-aim-cmp" aria-live="polite" hidden></div>

				<?php echo $source; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</section>
		</div>

		<?php if ( $is_hub ) : ?>
		<div class="tdt-aim__submit">
			<div>
				<h2>Don't see a model?</h2>
				<p>Submit it with its pricing page. We review and add it within a few days.</p>
			</div>
			<a class="tdt-aim-btn" href="/ai-models/submit/">Submit an AI model</a>
		</div>
		<?php endif; ?>

		<div class="tdt-aim-dock" id="tdt-aim-dock" hidden>
			<div class="tdt-aim-dock__in">
				<strong id="tdt-aim-cnt"></strong>
				<div class="tdt-aim-dock__sel" id="tdt-aim-sel"></div>
				<button class="tdt-aim-btn alt" id="tdt-aim-clr" type="button">Clear</button>
				<button class="tdt-aim-btn" id="tdt-aim-go" type="button">Compare</button>
			</div>
		</div>

	<script id="tdt-aim-js">
	(function(){
		/* Printed from wp_footer, never inline in page content
		   (4-AI-HANDOFF gotcha 1): the_content's filters rewrite a bare
		   && inside an inline script to a literal ampersand entity and
		   the script never parses. Footer output is untouched, and by
		   then the whole .tdt-aim wrapper is in the DOM.
		   Hiding also relies on .tdt-aim [hidden]{display:none!important}
		   in the stylesheet: row.hidden alone loses to the row's own
		   display:grid rule. */
		var wrap = document.querySelector('.tdt-aim');
		if (!wrap) { return; }
		var $ = function (id) { return wrap.querySelector('#' + id); };
		var listEl = $('tdt-aim-list');
		if (!listEl) { return; }

		var CFG = <?php echo $js_cfg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
		var G = CFG.groups || [], L = {};
		var gi, ii, pi;
		for (gi = 0; gi < G.length; gi++) {
			for (ii = 0; ii < G[gi].i.length; ii++) { L[G[gi].i[ii][0]] = G[gi].i[ii][1]; }
		}

		var rows = Array.prototype.slice.call(listEl.querySelectorAll('.tdt-aim__row'));
		var pills = Array.prototype.slice.call(wrap.querySelectorAll('.tdt-aim__fbtn'));
		var chipsEl = $('tdt-aim-chips'), emptyEl = $('tdt-aim-empty'), cmpEl = $('tdt-aim-cmp');
		var groupsEl = $('tdt-aim-groups'), hintEl = $('tdt-aim-hint');
		var priceEl = $('tdt-aim-price'), pvEl = $('tdt-aim-pv');
		var qEl = $('tdt-aim-qmin'), qvEl = $('tdt-aim-qv');
		var provEl = $('tdt-aim-prov'), taskEl = $('tdt-aim-task'), sortEl = $('tdt-aim-sort');
		var searchEl = $('tdt-aim-q'), rstEl = $('tdt-aim-rst');
		var dockEl = $('tdt-aim-dock'), cntEl = $('tdt-aim-cnt'), selEl = $('tdt-aim-sel');
		var clrEl = $('tdt-aim-clr'), goEl = $('tdt-aim-go');
		var st = { cat: wrap.getAttribute('data-default-cat') || CFG.def || 'all', f: {} };

		for (ii = 0; ii < rows.length; ii++) { rows[ii]._i = ii; }

		function esc(s) {
			return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;')
				.replace(/>/g, '&gt;').replace(/"/g, '&quot;');
		}
		function hasCap(r, k) {
			var d = r.dataset;
			if (k === 'sub')  { return d.monthly !== '' && +d.monthly > 0; }
			if (k === 'ppu')  { return d.ppu === '1'; }
			if (k === 'free') { return d.free === '1'; }
			if (k === 'open') { return d.open === '1'; }
			if (k === 'ctx')  { return +d.ctx >= 100000; }
			if (k === 'u-logo')  { return d.uses.indexOf('logo-design') > -1; }
			if (k === 'u-voice') { return d.uses.indexOf('voiceover') > -1; }
			if (k === 'u-video') { return d.uses.indexOf('product-video') > -1; }
			return true;
		}
		function side() {
			/* Group counts are recomputed against the active tab, matching the
			   mockup: an always-0 filter on the wrong tab reads as a bug. */
			var h = '', g, it, n, r, ri;
			for (gi = 0; gi < G.length; gi++) {
				g = G[gi];
				if (g.m && g.m !== st.cat) { continue; }
				h += '<details' + ((g.o || g.m) ? ' open' : '') + '><summary>' + esc(g.g) + '</summary>';
				for (ii = 0; ii < g.i.length; ii++) {
					it = g.i[ii];
					n = 0;
					for (ri = 0; ri < rows.length; ri++) {
						r = rows[ri];
						if (st.cat !== 'all' && r.dataset.cat !== st.cat) { continue; }
						if (hasCap(r, it[0])) { n++; }
					}
					h += '<label><input type="checkbox" data-k="' + it[0] + '"'
						+ (st.f[it[0]] ? ' checked' : '') + '> ' + esc(it[1])
						+ '<span class="ct">' + n + '</span></label>';
				}
				h += '</details>';
			}
			groupsEl.innerHTML = h;
			if (hintEl) { hintEl.hidden = st.cat !== 'all'; }
		}
		function ckey(r) {
			/* Unknown prices sort last rather than first: null must never be
			   treated as $0 in a "cheapest" ordering. */
			return r.dataset.cost === '' ? Number.POSITIVE_INFINITY : +r.dataset.cost;
		}
		function order(a, b) {
			var task = taskEl ? taskEl.value : '';
			var sort = sortEl ? sortEl.value : 'cost';
			var x, y;
			if (task && a.dataset.task !== b.dataset.task) {
				return (a.dataset.task === task ? 0 : 1) - (b.dataset.task === task ? 0 : 1);
			}
			if (sort === 'q') {
				x = +b.dataset.quality;
				y = +a.dataset.quality;
			} else if (sort === 'new') {
				x = +b.dataset.new - +a.dataset.new;
				if (x) { return x; }
				return a.dataset.date < b.dataset.date ? 1
					: (a.dataset.date > b.dataset.date ? -1 : 0);
			} else {
				x = ckey(a);
				y = ckey(b);
			}
			if (x !== y) { return x - y; }
			return a._i - b._i;
		}
		function list() {
			var q = searchEl ? searchEl.value.toLowerCase().replace(/^\s+|\s+$/g, '') : '';
			var mx = priceEl ? +priceEl.value : 100;
			var qm = qEl ? +qEl.value : 0;
			var pv = provEl ? provEl.value : '';
			var task = taskEl ? taskEl.value : '';
			var sorted = rows.slice().sort(order);
			var ch = [], vis = 0, r, d, ok, k, mo, i;
			for (i = 0; i < sorted.length; i++) {
				r = sorted[i];
				d = r.dataset;
				ok = true;
				if (st.cat !== 'all' && d.cat !== st.cat) { ok = false; }
				if (ok && q && d.hay.indexOf(q) < 0) { ok = false; }
				if (ok) {
					/* Unknown monthly price passes only the widest setting:
					   "up to $50/mo" must not quietly include models whose
					   seat price we have never published. */
					mo = d.monthly === '' ? null : +d.monthly;
					ok = (mo === null) ? mx >= 100 : mo <= mx;
				}
				if (ok && +d.quality < qm) { ok = false; }
				if (ok && pv && d.maker !== pv) { ok = false; }
				if (ok) {
					for (k in st.f) {
						if (st.f[k] && !hasCap(r, k)) { ok = false; break; }
					}
				}
				r.hidden = !ok;
				if (ok) { vis++; }
				listEl.appendChild(r);
			}
			if (st.cat !== 'all') {
				ch.push('<span class="tdt-aim-chip">' + esc(CFG.cats[st.cat] || st.cat) + '</span>');
			}
			if (mx < 100) { ch.push('<span class="tdt-aim-chip">Up to $' + mx + '/mo</span>'); }
			if (qm > 0) { ch.push('<span class="tdt-aim-chip">Quality ' + qm + '+</span>'); }
			if (pv) { ch.push('<span class="tdt-aim-chip">' + esc(pv) + '</span>'); }
			if (task) {
				ch.push('<button class="tdt-aim-chip" type="button" data-r="__task">'
					+ esc(CFG.tasks[task] || task) + ' &times;</button>');
			}
			for (k in st.f) {
				if (st.f[k]) {
					ch.push('<button class="tdt-aim-chip" type="button" data-r="' + k + '">'
						+ esc(L[k] || k) + ' &times;</button>');
				}
			}
			if (chipsEl) {
				chipsEl.innerHTML = '<span class="tdt-aim__fval">' + vis + ' result'
					+ (vis === 1 ? '' : 's') + '</span>' + ch.join('');
			}
			if (emptyEl) { emptyEl.hidden = vis > 0; }
			dock();
		}
		function setCat(cat) {
			var p;
			st.cat = cat;
			/* Type-specific filters (Text options) only make sense on their own
			   tab — clearing them here stops a stale "100K+ context" chip from
			   silently zeroing the image tab. Group-wide ones (Price, Licence)
			   persist across tabs, as in the mockup. */
			for (gi = 0; gi < G.length; gi++) {
				if (G[gi].m) {
					for (ii = 0; ii < G[gi].i.length; ii++) { delete st.f[G[gi].i[ii][0]]; }
				}
			}
			for (pi = 0; pi < pills.length; pi++) {
				p = pills[pi];
				var on = p.dataset.cat === cat;
				p.classList.toggle('is-active', on);
				p.setAttribute('aria-pressed', on ? 'true' : 'false');
			}
			side();
			list();
		}
		function picked() {
			var out = [], i, r;
			for (i = 0; i < rows.length; i++) {
				r = rows[i];
				if (r.querySelector('.tdt-aim__pick').checked) { out.push(r); }
			}
			return out;
		}
		function dock() {
			var sel = picked(), picks = '', i;
			for (i = 0; i < sel.length; i++) {
				picks += '<span class="tdt-aim-chip">' + esc(sel[i].dataset.name) + '</span>';
			}
			if (dockEl) { dockEl.hidden = sel.length === 0; }
			if (cntEl) { cntEl.textContent = sel.length + ' of 4 selected'; }
			if (selEl) { selEl.innerHTML = picks; }
			if (goEl) { goEl.disabled = sel.length < 2; }
			if (sel.length < 2 && cmpEl) { cmpEl.hidden = true; }
		}
		function cmp() {
			var sel = picked(), i, di;
			if (sel.length < 2) { return; }
			/* Only rows we have real data for. "Commercial use", "Free tier"
			   and the like stay out until an editorial field backs them —
			   a fabricated Yes in a comparison table is worse than a gap. */
			var defs = [
				['Type', function (r) { return CFG.cats[r.dataset.cat] || r.dataset.cat; }],
				['Pricing', function (r) { return r.dataset.pricetext || 'Not published'; }],
				['Cost per task', function (r) { return r.dataset.costtext; }],
				['Quality', function (r) { return +r.dataset.quality > 0 ? r.dataset.quality + '/100' : 'Not rated'; }],
				['Key spec', function (r) { return r.dataset.spec || '—'; }],
				['Open weights', function (r) { return r.dataset.open === '1' ? 'Yes' : 'No'; }],
				['API pricing published', function (r) { return r.dataset.ppu === '1' ? 'Yes' : 'Not disclosed'; }]
			];
			var h = '<h2>Side by side</h2><table><thead><tr><th></th>';
			for (i = 0; i < sel.length; i++) {
				h += '<th>' + esc(sel[i].dataset.name)
					+ (sel[i].dataset.maker ? '<br><small>' + esc(sel[i].dataset.maker) + '</small>' : '')
					+ '</th>';
			}
			h += '</tr></thead><tbody>';
			for (di = 0; di < defs.length; di++) {
				var vals = sel.map(defs[di][1]);
				var best = -1, n;
				if (defs[di][0] === 'Quality') {
					for (i = 0; i < vals.length; i++) {
						n = parseInt(vals[i], 10);
						if (!isNaN(n) && n > best) { best = n; }
					}
				}
				h += '<tr><th>' + esc(defs[di][0]) + '</th>';
				for (i = 0; i < vals.length; i++) {
					n = parseInt(vals[i], 10);
					var hit = (best >= 0 && !isNaN(n) && n === best);
					h += '<td' + (hit ? ' class="best"' : '') + '>' + esc(vals[i]) + '</td>';
				}
				h += '</tr>';
			}
			cmpEl.innerHTML = h + '</tbody></table>';
			cmpEl.hidden = false;
			if (cmpEl.scrollIntoView) { cmpEl.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}

		for (pi = 0; pi < pills.length; pi++) {
			pills[pi].onclick = (function (btn) {
				return function () { setCat(btn.dataset.cat); };
			})(pills[pi]);
		}
		if (groupsEl) {
			groupsEl.onchange = function (e) {
				var k = e.target.getAttribute('data-k');
				if (k) { st.f[k] = e.target.checked; list(); }
			};
		}
		if (chipsEl) {
			chipsEl.onclick = function (e) {
				var b = e.target.closest ? e.target.closest('[data-r]') : null;
				if (!b) { return; }
				if (b.getAttribute('data-r') === '__task') {
					if (taskEl) { taskEl.value = ''; }
				} else {
					delete st.f[b.getAttribute('data-r')];
				}
				side();
				list();
			};
		}
		if (searchEl) { searchEl.oninput = list; }
		if (priceEl) {
			priceEl.oninput = function () {
				if (pvEl) { pvEl.textContent = 'Up to $' + this.value + '/mo'; }
				list();
			};
		}
		if (qEl) {
			qEl.oninput = function () {
				if (qvEl) {
					qvEl.textContent = this.value > 0 ? this.value + '/100 or higher' : 'Any quality';
				}
				list();
			};
		}
		if (provEl) { provEl.onchange = list; }
		if (taskEl) { taskEl.onchange = list; }
		if (sortEl) { sortEl.onchange = list; }
		if (rstEl) {
			rstEl.onclick = function () {
				st.f = {};
				if (priceEl) { priceEl.value = 100; }
				if (pvEl) { pvEl.textContent = 'Up to $100/mo'; }
				if (qEl) { qEl.value = 0; }
				if (qvEl) { qvEl.textContent = 'Any quality'; }
				if (provEl) { provEl.value = ''; }
				if (taskEl) { taskEl.value = ''; }
				if (searchEl) { searchEl.value = ''; }
				setCat('all');
			};
		}
		if (listEl) {
			listEl.onchange = function (e) {
				var t = e.target;
				if (!t.classList || !t.classList.contains('tdt-aim__pick')) { return; }
				if (t.checked && picked().length > 4) { t.checked = false; return; }
				dock();
			};
		}
		if (clrEl) {
			clrEl.onclick = function () {
				var picks = listEl.querySelectorAll('.tdt-aim__pick'), i;
				for (i = 0; i < picks.length; i++) { picks[i].checked = false; }
				dock();
			};
		}
		if (goEl) { goEl.onclick = cmp; }

		side();
		list();
	})();
	</script>
	</div>
	<?php
	$html = ob_get_clean();
	/* Ship the behaviour from wp_footer, not inside the returned HTML —
	   inline <script> text in page content gets its && rewritten to an
	   ampersand entity by the content filters (4-AI-HANDOFF gotcha 1)
	   and the whole hub silently stops working. Registered once even if
	   the shortcode renders twice; each copy drops its own script. */
	if ( preg_match( '#<script id="tdt-aim-js">(.*?)</script>#s', $html, $m ) ) {
		$html = str_replace( $m[0], '', $html );
		$js   = $m[1];
		if ( empty( $GLOBALS['tdt_aim_js'] ) ) {
			$GLOBALS['tdt_aim_js'] = true;
			add_action( 'wp_footer', function () use ( $js ) {
				echo '<script id="tdt-aim-js">' . $js . '</script>';
			}, 50 );
		}
	}
	return $html;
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

/* ======================================================== hub breadcrumb */

/* Mockup: "Home / AI Models" above the H1 on the hub and every page under
   it. The theme renders page titles through core/post-title, so a
   render_block filter is the one place that can sit above the title without
   a template edit. (Rank Math already emits the BreadcrumbList schema —
   this is the visible trail, not the structured data.) */
add_filter( 'render_block', function ( $block_content, $block ) {
	if ( 'core/post-title' !== ( $block['blockName'] ?? '' ) || ! is_page() ) {
		return $block_content;
	}
	$q = get_queried_object();
	if ( ! $q instanceof WP_Post ) { return $block_content; }
	$hub = get_page_by_path( 'ai-models' );
	if ( ! $hub ) { return $block_content; }
	$hub_id = (int) $hub->ID;
	if ( (int) $q->ID !== $hub_id && ! in_array( $hub_id, (array) get_post_ancestors( $q ), true ) ) {
		return $block_content;
	}

	/* Short crumb labels. The page titles are long marketing H1s ("AI Text
	   Models: Writing, Chat & Summarising") — dumping those into a crumb
	   turns a one-line trail into a paragraph. */
	static $labels = array(
		'ai-models'   => 'AI Models',
		'text'        => 'Text models',
		'image'       => 'Image models',
		'speech'      => 'Speech & voice',
		'music'       => 'Music',
		'video'       => 'Video',
		'best'        => 'Best AI for…',
		'compare'     => 'Compare',
		'submit'      => 'Submit a model',
		'changelog'   => 'Pricing changes',
		'methodology' => 'Methodology',
	);
	$label_for = function ( $pid ) use ( $labels ) {
		$slug = get_post_field( 'post_name', $pid );
		if ( isset( $labels[ $slug ] ) ) { return $labels[ $slug ]; }
		if ( 0 === strpos( $slug, 'best-for-' ) ) {
			return 'Best for ' . str_replace( '-', ' ', substr( $slug, 9 ) );
		}
		return ucwords( str_replace( '-', ' ', $slug ) );
	};

	/* Ancestors come back closest-first; the trail reads top-down. */
	$chain = array_reverse( (array) get_post_ancestors( $q ) );
	$chain[] = (int) $q->ID;

	$parts = array( '<a href="/">Home</a>' );
	foreach ( $chain as $pid ) {
		$url   = ( (int) $pid === (int) $q->ID ) ? '' : get_permalink( $pid );
		$label = $label_for( $pid );
		$parts[] = $url
			? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>'
			: '<span aria-current="page">' . esc_html( $label ) . '</span>';
	}
	return '<nav class="tdt-aim-crumb" aria-label="Breadcrumb">'
		. implode( ' <span aria-hidden="true">/</span> ', $parts )
		. '</nav>' . $block_content;
}, 10, 2 );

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
	   setting display will beat. .tdt-aim__row{display:grid} (and the dock's
	   fixed display) silently won that fight, so filtering ran correctly and
	   changed nothing on screen. One scoped rule covers every hidden element
	   in the widget — rows, empty state, compare table, dock, sidebar hint —
	   do not drop it, and do not give any of them a display value in a later
	   rule without re-stating it. */
	.tdt-aim [hidden],.tdt-aimo__panel[hidden]{display:none!important}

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

	/* Breadcrumb above the H1 (hub + descendants, see render_block filter) */
	.tdt-aim-crumb{font-size:.85rem;opacity:.55;margin:0 0 .7rem}
	.tdt-aim-crumb a{color:inherit;text-decoration:none}
	.tdt-aim-crumb a:hover{text-decoration:underline;text-underline-offset:3px}

	/* Small green dot on the "checked hourly" lines, matching the per-row
	   live-price marker so the two read as the same signal. */
	.tdt-aim__pulse{
		display:inline-block;width:.42rem;height:.42rem;border-radius:50%;
		background:var(--aim-ok);margin-right:.4rem;vertical-align:middle;
		box-shadow:0 0 0 .16rem var(--aim-ok-line)}

	/* Hero search (hub only) */
	.tdt-aim__search{display:flex;gap:.6rem;max-width:640px;margin:1.1rem 0 0}
	.tdt-aim__search input{
		flex:1;min-width:0;padding:.72rem .85rem;font:inherit;font-size:.92rem;
		border:1px solid var(--rule,rgba(128,128,128,.35));border-radius:10px;
		background:var(--aim-raised,#fff);color:inherit}
	.tdt-aim__search input::placeholder{opacity:.5}
	.tdt-aim-btn{
		display:inline-block;background:var(--accent,#2454ff);color:#fff;
		border:1px solid var(--accent,#2454ff);border-radius:10px;
		padding:.6rem 1.1rem;font:inherit;font-size:.88rem;font-weight:600;
		cursor:pointer;text-decoration:none;white-space:nowrap;transition:.15s}
	.tdt-aim-btn:hover{filter:brightness(1.08)}
	.tdt-aim-btn.alt{background:transparent;color:inherit;border-color:var(--rule,rgba(128,128,128,.45))}
	.tdt-aim-btn[disabled]{opacity:.45;cursor:default;filter:none}

	/* Modality tabs (hero pills — same shape as before, new container) */
	.tdt-aim__tabs,.tdt-aimo__tabs{display:flex;flex-wrap:wrap;gap:.45rem;margin:1.25rem 0 .5rem}
	.tdt-aim__fbtn,.tdt-aimo__tab{
		font:inherit;font-size:.875rem;font-weight:600;cursor:pointer;
		display:inline-flex;align-items:center;gap:.45rem;
		padding:.45rem .85rem;border-radius:999px;
		border:1px solid var(--rule,rgba(128,128,128,.3));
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

	/* Small gray helper text (freshness line, slider values, hint) */
	.tdt-aim__fval{font-size:.78rem;color:inherit;opacity:.55;line-height:1.5}
	.tdt-aim__fresh{margin:.15rem 0 0}

	/* Layout: sticky filter sidebar + results column (mockup, 2 Oct 2026) */
	.tdt-aim__layout{
		display:grid;grid-template-columns:260px minmax(0,1fr);gap:2rem;
		padding:.75rem 0 5rem;align-items:start}
	.tdt-aim__side{
		align-self:start;position:sticky;top:5.5rem;
		max-height:calc(100vh - 7rem);overflow:auto;padding-right:.4rem}
	.tdt-aim__fh{display:flex;justify-content:space-between;align-items:center;
		padding-bottom:.5rem;font-size:.88rem}
	.tdt-aim__lnk{
		background:none;border:0;padding:0;color:var(--accent,#2454ff);
		font:inherit;font-size:.8rem;cursor:pointer;text-decoration:underline;
		text-underline-offset:3px}
	.tdt-aim__fs{
		border:0;border-top:1px solid var(--rule,rgba(128,128,128,.22));
		margin:0;padding:.85rem 0}
	.tdt-aim__fs legend{font-size:.85rem;font-weight:600;padding:0}
	.tdt-aim__fs input[type=range]{
		width:100%;margin:.55rem 0 .3rem;accent-color:var(--accent,#2454ff)}
	.tdt-aim__fs select{
		width:100%;margin-top:.5rem;padding:.45rem .5rem;font:inherit;font-size:.85rem;
		border:1px solid var(--rule,rgba(128,128,128,.35));border-radius:8px;
		background:var(--aim-raised,#fff);color:inherit}
	.tdt-aim__groups details{
		border-top:1px solid var(--rule,rgba(128,128,128,.22));padding:.7rem 0}
	.tdt-aim__groups summary{
		cursor:pointer;list-style:none;display:flex;justify-content:space-between;
		align-items:center;font-size:.85rem;font-weight:600;margin-bottom:.25rem}
	.tdt-aim__groups summary::-webkit-details-marker{display:none}
	.tdt-aim__groups summary::after{content:"+";color:var(--sub,rgba(128,128,128,.7));font-weight:400}
	.tdt-aim__groups details[open] summary::after{content:"\2013"}
	.tdt-aim__groups label{
		display:flex;gap:.5rem;align-items:center;padding:.18rem 0;
		font-size:.84rem;cursor:pointer}
	.tdt-aim__groups input[type=checkbox],
	.tdt-aim__pick{accent-color:var(--accent,#2454ff);width:16px;height:16px;flex:0 0 auto}
	.tdt-aim__groups .ct{margin-left:auto;font-size:.72rem;opacity:.5;
		font-variant-numeric:tabular-nums}
	.tdt-aim__hint{margin:.65rem 0 0}

	/* Results bar: chips left, sort right */
	.tdt-aim__bar{
		display:flex;justify-content:space-between;align-items:center;gap:.75rem;
		flex-wrap:wrap;margin-bottom:.8rem}
	.tdt-aim__chips{display:flex;gap:.35rem;flex-wrap:wrap;align-items:center}
	.tdt-aim-chip{
		font-size:.72rem;line-height:1.6;padding:.15rem .6rem;border-radius:999px;
		border:1px solid var(--rule,rgba(128,128,128,.35));
		background:var(--aim-raised,#fff);color:inherit;white-space:nowrap}
	button.tdt-aim-chip{cursor:pointer}
	button.tdt-aim-chip:hover{border-color:var(--ink,#111)}
	.tdt-aim__sort{display:flex;align-items:center;gap:.45rem;font-size:.82rem;
		opacity:.75;white-space:nowrap}
	.tdt-aim__sort select{
		font:inherit;font-size:.82rem;padding:.35rem .5rem;border-radius:8px;
		border:1px solid var(--rule,rgba(128,128,128,.35));
		background:var(--aim-raised,#fff);color:inherit}

	/* Rows: identity / cost / spec / compare checkbox (mockup grid) */
	.tdt-aim__list{display:flex;flex-direction:column;gap:.6rem}
	.tdt-aim__row{
		display:grid;grid-template-columns:1.6fr 1.2fr 1fr 40px;gap:1rem;
		align-items:center;
		padding:1rem 1rem 1rem 1.4rem;border-radius:14px;
		border:1px solid var(--rule,rgba(128,128,128,.2));
		background:var(--surface,rgba(128,128,128,.025));
		transition:border-color .15s}
	.tdt-aim__row:hover{border-color:rgba(128,128,128,.42)}
	.tdt-aim__id{min-width:0}
	.tdt-aim__name{margin:0;font-size:.98rem;font-weight:650;line-height:1.3}
	.tdt-aim__name a{text-decoration:none;color:inherit}
	.tdt-aim__name a:hover{text-decoration:underline;text-underline-offset:3px}
	.tdt-aim__by{display:block;font-size:.78rem;opacity:.55;margin-top:.15rem}
	.tdt-aim__badges{display:flex;flex-wrap:wrap;gap:.3rem;margin-top:.4rem}
	.tdt-aim-badge{
		font-size:.66rem;font-weight:600;line-height:1.6;
		border:1px solid var(--rule,rgba(128,128,128,.3));
		background:var(--aim-face,rgba(128,128,128,.1));
		color:inherit;opacity:.85;border-radius:6px;padding:.1rem .45rem}
	.tdt-aim-badge--oss,.tdt-aim-badge--free,.tdt-aim-badge--ok{
		color:var(--aim-ok);border-color:var(--aim-ok-line);background:transparent;opacity:1}
	.tdt-aim-badge--warn{
		color:var(--aim-warn);border-color:rgba(180,83,9,.45);
		background:transparent;opacity:1;font-weight:700}
	.tdt-aim-badge--no{
		color:var(--aim-no);border-color:rgba(185,28,28,.45);
		background:transparent;opacity:1}
	.tdt-aim__note{margin:.4rem 0 0;font-size:.78rem;line-height:1.5;opacity:.7;
		max-width:56ch}
	.tdt-aim__cost{text-align:left;min-width:0}
	.tdt-aim__cost b{
		display:block;font-size:1.4rem;font-weight:700;line-height:1.15;
		font-variant-numeric:tabular-nums;letter-spacing:-.01em}
	.tdt-aim__cost span{font-size:.7rem;opacity:.6;line-height:1.4;display:block}
	.tdt-aim__spec{font-size:.76rem;line-height:1.55;opacity:.65;min-width:0}
	.tdt-aim__spec b{color:var(--ink,inherit);opacity:1;font-weight:600}
	.tdt-aim__pick{width:20px;height:20px;justify-self:end;cursor:pointer}
	.tdt-aim-na{font-weight:500;opacity:.45}

	/* Empty state, comparison table, source line, submit card */
	.tdt-aim__emptybox{
		padding:2rem 1.5rem;text-align:center;border-radius:14px;
		border:1px dashed var(--rule,rgba(128,128,128,.35))}
	.tdt-aim__emptybox p{margin:.5rem 0 0;font-size:.9rem;opacity:.75}
	.tdt-aim-cmp{margin:1rem 0 2.5rem;overflow-x:auto}
	.tdt-aim-cmp h2{font-size:1.15rem;margin:0 0 .7rem}
	.tdt-aim-cmp table{
		border-collapse:separate;border-spacing:0;width:100%;min-width:620px;
		background:var(--aim-raised,#fff);border:1px solid var(--rule,rgba(128,128,128,.25));
		border-radius:14px;overflow:hidden;font-size:.85rem}
	.tdt-aim-cmp th,.tdt-aim-cmp td{
		padding:.6rem .8rem;border-bottom:1px solid var(--rule,rgba(128,128,128,.14));
		text-align:left;vertical-align:top;font-weight:400}
	.tdt-aim-cmp thead th{font-weight:650}
	.tdt-aim-cmp th:first-child{opacity:.6;font-weight:500;width:150px}
	.tdt-aim-cmp td.best{font-weight:650;background:var(--aim-face,rgba(128,128,128,.07))}
	.tdt-aim__source{font-size:.8rem;opacity:.6;margin:1.25rem 0 0;line-height:1.55;max-width:70ch}
	/* Kept although the shortcode no longer emits it: stored page content
	   (e.g. the AI discipline pages) may still carry the class, and those
	   pages load this same stylesheet. */
	.tdt-aim-moved{font-size:.92rem;opacity:.8;padding:.9rem 1.1rem;border-radius:12px;
		border:1px dashed var(--rule,rgba(128,128,128,.35));max-width:70ch}
	.tdt-aim__submit{
		display:flex;justify-content:space-between;align-items:center;gap:1rem;
		flex-wrap:wrap;margin:2rem 0 0;padding:1.6rem 1.75rem;
		border:1px solid var(--rule,rgba(128,128,128,.22));border-radius:16px;
		background:var(--surface,rgba(128,128,128,.025))}
	.tdt-aim__submit h2{margin:0 0 .2rem;font-size:1.1rem}
	.tdt-aim__submit p{margin:0;font-size:.9rem;opacity:.75}

	/* Fixed compare dock — never let it cover the last row: the layout's
	   bottom padding (5rem) is the dock's clearance, keep them in sync. */
	.tdt-aim-dock{
		position:fixed;left:0;right:0;bottom:0;z-index:30;
		background:var(--aim-raised,#fff);
		border-top:1px solid var(--rule,rgba(128,128,128,.25));
		box-shadow:0 -2px 12px var(--aim-raised-shadow,rgba(0,0,0,.06))}
	.tdt-aim-dock__in{
		display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;
		max-width:1100px;margin:0 auto;padding:.7rem 20px}
	.tdt-aim-dock__in strong{font-size:.78rem;font-weight:600;opacity:.7;
		font-variant-numeric:tabular-nums;white-space:nowrap}
	.tdt-aim-dock__sel{flex:1;display:flex;gap:.35rem;flex-wrap:wrap;min-width:0}

	.tdt-aim-empty{font-size:.95rem;opacity:.75;max-width:62ch;margin:0 0 1.5rem;
		padding:.9rem 1.1rem;border:1px dashed var(--aim-raised-line,rgba(128,128,128,.35));
		border-radius:12px}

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

	@media(max-width:860px){
		.tdt-aim__layout{grid-template-columns:1fr;gap:1.25rem;padding-bottom:6.5rem}
		.tdt-aim__side{position:static;max-height:none;overflow:visible;padding-right:0}
		.tdt-aim__row{grid-template-columns:1fr 40px}
		.tdt-aim__cost,.tdt-aim__spec{grid-column:1}
	}
	@media(max-width:640px){
		.tdt-aim-log__row{grid-template-columns:1fr}
		.tdt-aim-log__row time{grid-row:auto}
		.tdt-aim__row{padding:.85rem .85rem .85rem 1.1rem;gap:.6rem .75rem}
		.tdt-aim__cost b{font-size:1.2rem}
		.tdt-aim__note{max-width:none}
		.tdt-aim__search{flex-wrap:wrap}
		.tdt-aim-dock__in{padding:.6rem 14px}
	}
	</style>
	<?php
}, 20 );
