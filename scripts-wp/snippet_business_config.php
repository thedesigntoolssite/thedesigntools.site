<?php
/**
 * TDT Business Config — one authoritative read-only view of commercial prices,
 * live counts, approved business rules and AI spend, plus a daily drift check.
 *
 * Deployed as a Code Snippet (global scope). Created 11 Dec 2026.
 *
 * WHY: prices, counts and commercial rules were being restated in pages,
 * excerpts and the AI-facing files, and those copies drifted (661 / 642 / 473
 * tools, "free listing", "$5 Maker Verified", "from $19"). This snippet does
 * NOT define a second price list: every value is READ from the code/options
 * that actually charge the customer or publish the number:
 *   - 414  TDT_IA_LISTING_USD / TDT_IA_LISTING_CENTS  ($1.99 publication)
 *   - 418  tdt_adv_catalog()                          (advertising prices)
 *   - 378  tdt_slots_cfg() / tdt_slots_availability() (sitewide slot price)
 *   - 432  tdt_pro_price_cents()                      (pro directory / mo)
 *   - 488  tdt_jobpost_cfg()                          (job posting)
 *   - 438  tdt_mk_cfg()                              (Maker Verified upgrade)
 *   - 339  tdt_ca_llm_usage option                   (AI spend, no new calls)
 *   - $wpdb                                          (live counts)
 * If one of those sources is unavailable the field is null, never guessed.
 *
 * ENDPOINTS
 *   GET  /wp-json/tdt/v1/business             public read-only canonical view
 *   GET  /wp-json/tdt/v1/business/drift       admin: last drift report
 *   POST /wp-json/tdt/v1/business/drift/run   admin: run the drift check now
 *   POST /wp-json/tdt/v1/business/settings    admin: pause / budget ceiling
 *   GET  /wp-json/tdt/v1/business/stripe      admin: sanitized Stripe price list
 *
 * AUTOMATION "BC-DRIFT" (D8 business analytics + priority-zero consistency):
 *   hook tdt_bc_daily_drift, daily, idempotent (transient lock + minimum gap),
 *   25s execution ceiling, no AI calls and no external HTTP (own site only),
 *   logged to tdt_bc_state, manually runnable, pausable via settings.
 *   It REPORTS drift; it never edits a page, price, order or customer record.
 *
 * SECURITY: no secret value is ever returned by any endpoint. The Stripe
 * diagnostic uses the existing tdt_stripe_secret_key option server-side and
 * returns product/price facts only. All mutating/settings endpoints require
 * manage_options. Nothing here touches wp-admin access, login or roles.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_BC_HOOK' ) )     { define( 'TDT_BC_HOOK', 'tdt_bc_daily_drift' ); }
if ( ! defined( 'TDT_BC_STATE' ) )    { define( 'TDT_BC_STATE', 'tdt_bc_state' ); }
if ( ! defined( 'TDT_BC_SETTINGS' ) ) { define( 'TDT_BC_SETTINGS', 'tdt_bc_settings' ); }
if ( ! defined( 'TDT_BC_BUDGET' ) )   { define( 'TDT_BC_BUDGET', 25 ); } // seconds, well under the host gateway timeout
if ( ! defined( 'TDT_BC_MIN_GAP' ) )  { define( 'TDT_BC_MIN_GAP', 300 ); } // seconds: duplicate-execution guard
if ( ! defined( 'TDT_BC_UA' ) )      { define( 'TDT_BC_UA', 'TDT-BusinessConfig/1.0 (+https://thedesigntools.site/llms.txt)' ); }

function tdt_bc_settings() {
	$saved = get_option( TDT_BC_SETTINGS, array() );
	return array_merge( array(
		'paused'        => 0,
		'ai_budget_eur' => 10, // provisional ceiling from the approved operating brief
	), is_array( $saved ) ? $saved : array() );
}

/* ------------------------------------------------------------- live facts -- */

function tdt_bc_count( $post_type ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'", $post_type
	) );
}

function tdt_bc_usd( $cents ) { return round( ( (int) $cents ) / 100, 2 ); }

/** Canonical prices: read from the code that actually charges the customer. */
function tdt_bc_prices() {
	$out = array(
		'currency'         => 'USD',
		'tool_publication' => null,
		'placements'       => array(),
		'maker_upgrade'    => null,
		'pro_directory'    => null,
		'job_post'         => null,
		'terms'            => home_url( '/terms/#paid-tool-publication' ),
	);

	if ( defined( 'TDT_IA_LISTING_USD' ) ) {
		$out['tool_publication'] = array(
			'usd'    => (float) TDT_IA_LISTING_USD,
			'cents'  => defined( 'TDT_IA_LISTING_CENTS' ) ? (int) TDT_IA_LISTING_CENTS : (int) round( (float) TDT_IA_LISTING_USD * 100 ),
			'label'  => '$' . TDT_IA_LISTING_USD . ' one-time',
			'type'   => 'one-time',
			'source' => 'snippet 414 (instant approval checkout)',
		);
	}
	if ( function_exists( 'tdt_adv_catalog' ) ) {
		foreach ( (array) tdt_adv_catalog() as $key => $p ) {
			if ( ! is_array( $p ) || ! isset( $p['price'] ) ) { continue; }
			$out['placements'][ $key ] = array(
				'label'  => (string) ( $p['label'] ?? $key ),
				'usd'    => (int) $p['price'],
				'unit'   => (string) ( $p['unit'] ?? '' ),
				'source' => 'snippet 418 (advertise checkout)' . ( function_exists( 'tdt_slots_cfg' ) && 'slot' === $key ? ' + snippet 378 (slot settings)' : '' ),
			);
		}
	}
	if ( function_exists( 'tdt_mk_cfg' ) ) {
		$c = tdt_mk_cfg();
		$out['maker_upgrade'] = array( 'usd' => (int) $c['verified_price'], 'source' => 'snippet 438 (Makers → Settings)' );
	}
	if ( function_exists( 'tdt_pro_price_cents' ) ) {
		$out['pro_directory'] = array( 'usd' => tdt_bc_usd( tdt_pro_price_cents() ), 'period' => 'month', 'source' => 'snippet 432 (pro directory)' );
	}
	if ( function_exists( 'tdt_jobpost_cfg' ) ) {
		$c = tdt_jobpost_cfg();
		$out['job_post'] = array( 'usd' => tdt_bc_usd( $c['price'] ?? 0 ), 'source' => 'snippet 488 (job posting checkout)' );
	}
	return $out;
}

function tdt_bc_counts() {
	global $wpdb;
	$disc = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'tool_category' AND parent = 0 AND count > 0" );
	$oss  = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
		 WHERE m.meta_key = %s AND m.meta_value = %s AND p.post_type = %s AND p.post_status = %s",
		'tool_open_source', '1', 'tool', 'publish'
	) );
	$av = function_exists( 'tdt_slots_availability' ) ? tdt_slots_availability() : array( 'left' => null, 'total' => null );
	return array(
		'tools'              => tdt_bc_count( 'tool' ),
		'disciplines'        => $disc,
		'open_source_tools'  => $oss,
		'jobs'               => tdt_bc_count( 'tdt_job' ),
		'prompts'            => tdt_bc_count( 'prompt' ),
		'blog_posts'         => tdt_bc_count( 'post' ),
		'sponsor_slots'      => array( 'total' => isset( $av['total'] ) ? (int) $av['total'] : null, 'available' => isset( $av['left'] ) ? (int) $av['left'] : null ),
	);
}

/** Approved, non-contractual business rules (references, not a second policy). */
function tdt_bc_rules() {
	return array(
		'publication'       => 'New tool submissions cost a one-time $1.99 USD publication fee; pages publish automatically after Stripe confirms payment and are marked as paid Maker Verified listings.',
		'editorial'         => 'Payment never changes a review, a ranking or a drawback. AI may draft and verify, but must not claim hands-on testing or publish unreviewed editorial articles.',
		'sponsorship'       => 'Sponsored placements are labelled, one-time, and never promise traffic, rankings, indexing, sales or AI-assistant recommendations.',
		'launch_week'       => 'Votes alone set the order. No fake votes, no paid boosts.',
		'authority'         => array(
			'contractual_terms' => home_url( '/terms/' ),
			'paid_publication'  => home_url( '/terms/#paid-tool-publication' ),
			'prices'            => 'the code and settings that charge the customer (see /wp-json/tdt/v1/business)',
		),
	);
}

/** Month-to-date AI spend from the existing gateway's own usage log (339). */
function tdt_bc_ai() {
	$usage = (array) get_option( 'tdt_ca_llm_usage', array() );
	$month = gmdate( 'Y-m' );
	$usd = 0.0; $calls = 0; $failed = 0; $in = 0; $out = 0;
	foreach ( $usage as $day => $row ) {
		if ( 0 !== strpos( (string) $day, $month ) || ! is_array( $row ) ) { continue; }
		$usd   += (float) ( $row['usd'] ?? 0 );
		$calls += (int) ( $row['calls'] ?? 0 );
		$failed += (int) ( $row['failed'] ?? 0 );
		$in    += (int) ( $row['in'] ?? ( $row['input'] ?? 0 ) );
		$out   += (int) ( $row['out'] ?? ( $row['output'] ?? 0 ) );
	}
	$cfg     = function_exists( 'tdt_ca_settings' ) ? tdt_ca_settings() : array();
	$budget  = (float) tdt_bc_settings()['ai_budget_eur'];
	$eur_rate = 0.92; // indicative USD→EUR for the provisional ceiling; documented, not an accounting rate
	$used_eur = $usd * $eur_rate;
	$pct      = $budget > 0 ? round( 100 * $used_eur / $budget, 1 ) : 0;
	return array(
		'provider'        => $cfg ? (string) ( $cfg['provider'] ?? '' ) : null,
		'model'           => $cfg ? (string) ( $cfg['model'] ?? '' ) : null,
		'month'           => $month,
		'mtd_usd'         => round( $usd, 4 ),
		'mtd_eur_approx'  => round( $used_eur, 4 ),
		'calls'           => $calls,
		'failed_calls'    => $failed,
		'input_tokens'    => $in,
		'output_tokens'   => $out,
		'budget_eur'      => $budget,
		'budget_pct'      => $pct,
		'warning'         => $pct >= 90 ? '90%' : ( $pct >= 70 ? '70%' : '' ),
		'over_budget'     => $pct >= 100,
		'note'            => 'Read from the existing tdt_ca_llm_usage log; EUR is indicative, not booked accounting. No AI calls are made by this snippet.',
		'source'          => 'snippet 339 (AI content autopilot gateway)',
	);
}

function tdt_bc_payload() {
	return array(
		'id'           => 'TDT-BUSINESS-CONFIG',
		'generated_at' => gmdate( 'c' ),
		'prices'       => tdt_bc_prices(),
		'counts'       => tdt_bc_counts(),
		'rules'        => tdt_bc_rules(),
		'ai'           => tdt_bc_ai(),
		'automation'   => array(
			'id'          => 'BC-DRIFT',
			'hook'        => TDT_BC_HOOK,
			'schedule'    => 'daily',
			'paused'      => (bool) tdt_bc_settings()['paused'],
			'next'        => wp_next_scheduled( TDT_BC_HOOK ) ? gmdate( 'c', (int) wp_next_scheduled( TDT_BC_HOOK ) ) : null,
			'max_seconds' => TDT_BC_BUDGET,
			'cost'        => 'no AI inference; own-site HTTP only',
		),
	);
}

/* --------------------------------------------------------------- drift ---- */

function tdt_bc_targets() {
	return array(
		'home'         => home_url( '/' ),
		'advertise'    => home_url( '/advertise/' ),
		'submit-tool'  => home_url( '/submit-tool/' ),
		'terms'        => home_url( '/terms/' ),
		'llms.txt'     => home_url( '/llms.txt' ),
		'llms-full.txt'=> home_url( '/llms-full.txt' ),
		'sponsor.md'   => home_url( '/sponsor.md' ),
		'submit.md'    => home_url( '/submit.md' ),
		'about.md'     => home_url( '/about.md' ),
		'product-review.md' => home_url( '/product-review.md' ),
	);
}

/** Known-good price labels. Anything else numeric is reported, not assumed wrong. */
function tdt_bc_allowed_prices() {
	$allowed = array( '$1.99', '$19', '$29', '$39', '$59', '$79', '$99', '$199', '$235', '$149', '$49', '$9', '$10', '$12.99', '$22.99' );
	if ( function_exists( 'tdt_adv_catalog' ) ) {
		foreach ( tdt_adv_catalog() as $p ) { if ( is_array( $p ) && isset( $p['price'] ) ) { $allowed[] = '$' . (int) $p['price']; } }
	}
	if ( function_exists( 'tdt_mk_cfg' ) ) { $allowed[] = '$' . (int) tdt_mk_cfg()['verified_price']; }
	if ( function_exists( 'tdt_pro_price_cents' ) ) { $allowed[] = '$' . number_format( tdt_bc_usd( tdt_pro_price_cents() ), 2 ); }
	return array_values( array_unique( $allowed ) );
}

function tdt_bc_forbidden() {
	return array(
		// phrase => [finding type, canonical rule / required action]
		'free hand-reviewed, or'                 => array( 'stale_rule', 'New tool publication costs $1.99; there is no free review path.' ),
		'A free listing puts your tool'          => array( 'stale_rule', 'New tool publication costs $1.99; there is no free listing path.' ),
		'Free and hand-reviewed'                 => array( 'stale_rule', 'Free hand-reviewed tool submissions were replaced by $1.99 paid publication on 23 Nov 2026.' ),
		'Free submissions are hand-reviewed'     => array( 'stale_rule', 'Free hand-reviewed tool submissions were replaced by $1.99 paid publication on 23 Nov 2026.' ),
		'skips the review queue'                 => array( 'stale_rule', 'There is no review queue for new tool submissions; payment publishes automatically.' ),
		'Skip the review queue'                  => array( 'stale_rule', 'There is no review queue for new tool submissions; payment publishes automatically.' ),
		'Reviewed by a person, published within minutes' => array( 'stale_rule', 'Paid publication is automatic and AI-drafted; do not claim a person reviewed it.' ),
		'$5 Maker Verified'                      => array( 'stale_rule', 'Current tool publication price is $1.99.' ),
		'permanent review page'                  => array( 'stale_rule', 'Terms of sale explicitly make no promise of permanent hosting.' ),
		'our first 3 sponsors get their first 4 weeks free' => array( 'approval_required', 'Founder approval required: this offer conflicts with the self-serve checkout that always charges. Do not change a commercial commitment autonomously.' ),
	);
}

/** Counts that are legitimately printed (totals, disciplines, prompts, posts). */
function tdt_bc_allowed_counts( $counts ) {
	$allowed = array( (int) $counts['tools'], (int) $counts['jobs'], (int) $counts['prompts'],
		(int) $counts['blog_posts'], (int) $counts['open_source_tools'] );
	if ( function_exists( 'tdt_discipline_tool_count' ) ) {
		$terms = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) { $allowed[] = (int) tdt_discipline_tool_count( $t ); }
		}
	}
	return array_values( array_unique( array_filter( $allowed ) ) );
}

/** Record a suppressed run so "scheduled execution" can be verified later. */
function tdt_bc_log_skip( $reason, $trigger ) {
	$state = (array) get_option( TDT_BC_STATE, array() );
	update_option( TDT_BC_STATE, array(
		'at'      => $state['at'] ?? time(),
		'last'    => $state['last'] ?? null,
		'runs'    => (int) ( $state['runs'] ?? 0 ),
		'last_ok' => (int) ( $state['last_ok'] ?? 0 ),
		'recent'  => array_slice( array_merge( array( array(
			'at' => gmdate( 'c' ), 'ok' => null, 'trigger' => $trigger,
			'skipped' => $reason, 'findings' => 0, 'errors' => 0,
		) ), (array) ( $state['recent'] ?? array() ) ), 0, 20 ),
	), false );
}

/** One deterministic drift report. No writes except the state/log option. */
function tdt_bc_run_drift( $trigger = 'manual' ) {
	$started = microtime( true );
	$lock    = 'tdt_bc_drift_lock';
	if ( get_transient( $lock ) ) {
		tdt_bc_log_skip( 'already running', $trigger );
		return array( 'ok' => false, 'skipped' => 'already running', 'at' => gmdate( 'c' ) );
	}
	set_transient( $lock, 1, 60 );
	$state = (array) get_option( TDT_BC_STATE, array() );
	if ( 'manual' !== $trigger && ! empty( $state['at'] ) && time() - (int) $state['at'] < TDT_BC_MIN_GAP ) {
		delete_transient( $lock );
		tdt_bc_log_skip( 'minimum gap not elapsed', $trigger );
		return array( 'ok' => false, 'skipped' => 'minimum gap not elapsed', 'at' => gmdate( 'c' ) );
	}

	$findings = array();
	$counts   = tdt_bc_counts();
	$prices   = tdt_bc_allowed_prices();
	$banned   = tdt_bc_forbidden();
	$allowed_counts = tdt_bc_allowed_counts( $counts );
	$price_pages = array( 'advertise', 'submit-tool', 'terms', 'sponsor.md' );
	$checked  = 0;
	$errors   = array();

	foreach ( tdt_bc_targets() as $name => $url ) {
		if ( microtime( true ) - $started > TDT_BC_BUDGET ) { $errors[] = 'execution ceiling reached'; break; }
		$r = wp_remote_get( $url, array( 'timeout' => 10, 'redirection' => 2, 'user-agent' => TDT_BC_UA ) );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			$errors[] = $name . ': HTTP ' . ( is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ) );
			continue;
		}
		$checked++;
		$text = html_entity_decode( wp_strip_all_tags( (string) wp_remote_retrieve_body( $r ) ), ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( '/\s+/', ' ', $text );

		// Hard counts: any "NNN tools/jobs/..." claim that disagrees with live
		// data. Discipline counts and rounded "800+" marketing copy are allowed.
		preg_match_all( '/\b(\d{3,5})(\+?)\s*(tools|design tools|jobs|open jobs|roles|listings)\b/i', $text, $m, PREG_SET_ORDER );
		foreach ( $m as $hit ) {
			$claimed = (int) $hit[1];
			$key     = false !== stripos( $hit[3], 'job' ) || false !== stripos( $hit[3], 'role' ) ? 'jobs' : 'tools';
			$live    = (int) $counts[ $key ];
			$plus    = '+' === $hit[2];
			$plausible = $plus ? ( $claimed <= $live && ( $live - $claimed ) <= 100 )
				: ( $claimed === $live || in_array( $claimed, $allowed_counts, true ) );
			if ( $plausible ) { continue; }
			$findings[] = array(
				'file' => $name, 'type' => 'stale_count', 'claimed' => $claimed . ( $plus ? '+' : '' ),
				'canonical' => $live, 'key' => $key,
				'context' => tdt_bc_context( $text, $hit[0] ),
			);
		}

		// Price labels on commercial pages only: article excerpts quote third-
		// party software prices, which are not our product prices.
		if ( in_array( $name, $price_pages, true ) ) {
			preg_match_all( '/\$\d+(?:[,.]\d+)*/', $text, $pm );
			foreach ( array_unique( $pm[0] ) as $p ) {
				$p = rtrim( $p, '.,' );
				if ( in_array( $p, $prices, true ) ) { continue; }
				$findings[] = array(
					'file' => $name, 'type' => 'unverified_price', 'claimed' => $p,
					'canonical' => 'no matching price in tdt_adv_catalog() / 414 / 432 / 438 / 488',
					'context' => tdt_bc_context( $text, $p ),
				);
			}
		}

		foreach ( $banned as $phrase => $rule ) {
			if ( false !== stripos( $text, $phrase ) ) {
				$findings[] = array( 'file' => $name, 'type' => $rule[0], 'claimed' => $phrase,
					'canonical' => $rule[1], 'context' => tdt_bc_context( $text, $phrase ) );
			}
		}
	}

	/* Dedicated health checks for the two assets that were broken on 11 Dec 2026:
	   the Hostinger plugin's auto-llms.txt overriding the curated file, and the
	   paid checkout interceptor going missing from /submit-tool/. */
	$llms = wp_remote_get( home_url( '/llms.txt' ), array( 'timeout' => 10, 'user-agent' => TDT_BC_UA ) );
	if ( ! is_wp_error( $llms ) && 200 === (int) wp_remote_retrieve_response_code( $llms ) ) {
		$lt = (string) wp_remote_retrieve_body( $llms );
		if ( false === strpos( $lt, '/wp-json/tdt/v1/business' ) ) {
			$findings[] = array( 'file' => 'llms.txt', 'type' => 'duplicate_source',
				'claimed' => 'another llms.txt generator (e.g. Hostinger enable_llms_txt)',
				'canonical' => 'snippet 383 must serve the curated file; disable the other generator' );
		}
	}
	$st = wp_remote_get( home_url( '/submit-tool/' ), array( 'timeout' => 10, 'user-agent' => TDT_BC_UA ) );
	if ( ! is_wp_error( $st ) && 200 === (int) wp_remote_retrieve_response_code( $st ) ) {
		if ( false === strpos( (string) wp_remote_retrieve_body( $st ), 'id="tdt-ia-js"' ) ) {
			$findings[] = array( 'file' => 'submit-tool', 'type' => 'checkout_unavailable',
				'claimed' => 'paid checkout interceptor (snippet 414) missing',
				'canonical' => 'the $1.99 publication flow requires tdt-ia-js on /submit-tool/' );
		}
	}

	$report = array(
		'ok'          => empty( $errors ) && empty( $findings ),
		'id'          => 'BC-DRIFT',
		'trigger'     => $trigger,
		'at'          => gmdate( 'c' ),
		'epoch'       => time(),
		'duration_ms' => (int) round( 1000 * ( microtime( true ) - $started ) ),
		'checked'     => $checked,
		'targets'     => count( tdt_bc_targets() ),
		'findings'    => $findings,
		'errors'      => $errors,
		'counts'      => $counts,
	);
	update_option( TDT_BC_STATE, array(
		'at'          => time(),
		'last'        => $report,
		'runs'        => (int) ( $state['runs'] ?? 0 ) + 1,
		'last_ok'     => $report['ok'] ? time() : (int) ( $state['last_ok'] ?? 0 ),
		'recent'      => array_slice( array_merge( array( array( 'at' => $report['at'], 'ok' => $report['ok'], 'trigger' => $trigger, 'findings' => count( $findings ), 'errors' => count( $errors ) ) ), (array) ( $state['recent'] ?? array() ) ), 0, 20 ),
	), false );
	delete_transient( $lock );
	return $report;
}

function tdt_bc_context( $text, $needle, $pad = 90 ) {
	$pos = stripos( $text, $needle );
	if ( false === $pos ) { return ''; }
	return '…' . trim( substr( $text, max( 0, $pos - $pad ), strlen( $needle ) + 2 * $pad ) ) . '…';
}

add_action( TDT_BC_HOOK, function () {
	if ( ! empty( tdt_bc_settings()['paused'] ) ) { return; }
	tdt_bc_run_drift( 'cron' );
} );
if ( ! wp_next_scheduled( TDT_BC_HOOK ) ) {
	wp_schedule_event( time() + 600, 'daily', TDT_BC_HOOK );
}

/* ------------------------------------------------------------ endpoints -- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/business', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () { return rest_ensure_response( tdt_bc_payload() ); },
	) );

	register_rest_route( 'tdt/v1', '/business/drift', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function () {
			$state = (array) get_option( TDT_BC_STATE, array() );
			return rest_ensure_response( array(
				'ok'      => true,
				'paused'  => (bool) tdt_bc_settings()['paused'],
				'last'    => $state['last'] ?? null,
				'runs'    => (int) ( $state['runs'] ?? 0 ),
				'recent'  => (array) ( $state['recent'] ?? array() ),
				'next'    => wp_next_scheduled( TDT_BC_HOOK ) ? gmdate( 'c', (int) wp_next_scheduled( TDT_BC_HOOK ) ) : null,
			) );
		},
	) );

	register_rest_route( 'tdt/v1', '/business/drift/run', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function () { return rest_ensure_response( tdt_bc_run_drift( 'manual' ) ); },
	) );

	register_rest_route( 'tdt/v1', '/business/settings', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function ( $req ) {
			$s = tdt_bc_settings();
			if ( null !== $req->get_param( 'paused' ) ) { $s['paused'] = $req->get_param( 'paused' ) ? 1 : 0; }
			if ( null !== $req->get_param( 'ai_budget_eur' ) ) {
				$s['ai_budget_eur'] = max( 1, min( 100, (float) $req->get_param( 'ai_budget_eur' ) ) );
			}
			update_option( TDT_BC_SETTINGS, $s, false );
			return rest_ensure_response( array( 'ok' => true, 'settings' => $s ) );
		},
	) );

	/* Read-only Stripe verification. The key is used server-side and never
	   returned; only product/price facts come back. Admin-only. */
	register_rest_route( 'tdt/v1', '/business/stripe', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function () {
			$key = trim( (string) get_option( 'tdt_stripe_secret_key', '' ) );
			if ( ! $key ) { return rest_ensure_response( array( 'ok' => false, 'reason' => 'no key configured' ) ); }
			$r = wp_remote_get( 'https://api.stripe.com/v1/prices?limit=100&active=true&expand[]=data.product', array(
				'timeout' => 12, 'headers' => array( 'Authorization' => 'Bearer ' . $key ),
			) );
			if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
				return rest_ensure_response( array( 'ok' => false, 'reason' => 'Stripe prices request failed', 'http' => is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r ) ) );
			}
			$j = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( ! is_array( $j ) ) { return rest_ensure_response( array( 'ok' => false, 'reason' => 'unreadable response' ) ); }
			$prices = array();
			foreach ( (array) ( $j['data'] ?? array() ) as $p ) {
				if ( ! is_array( $p ) ) { continue; }
				$product = $p['product'] ?? '';
				$prices[] = array(
					'id'       => (string) ( $p['id'] ?? '' ),
					'product'  => is_array( $product ) ? (string) ( $product['name'] ?? '' ) : (string) $product,
					'currency' => strtoupper( (string) ( $p['currency'] ?? '' ) ),
					'amount'   => isset( $p['unit_amount'] ) ? (int) $p['unit_amount'] / 100 : null,
					'interval' => (string) ( $p['recurring']['interval'] ?? 'one-time' ),
					'livemode' => (bool) ( $p['livemode'] ?? false ),
				);
			}
			return rest_ensure_response( array( 'ok' => true, 'count' => count( $prices ), 'prices' => $prices,
				'webhook_secret_configured' => (bool) ( function_exists( 'tdt_ia_settings' ) ? tdt_ia_settings()['stripe_webhook_secret'] : false ) ) );
		},
	) );
} );
