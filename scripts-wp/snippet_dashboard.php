/**
 * TDT Dashboard — one screen for running the site.
 *
 * Everything here is read from this site's own database. Where a number is NOT
 * available (real visitor counts need Search Console or GA4 credentials that
 * are not configured) the card says so and links to the fix, rather than
 * showing a plausible-looking zero. A dashboard that quietly invents numbers is
 * worse than no dashboard.
 *
 * Expensive counts are cached for an hour; "Refresh" clears that cache.
 */

if ( ! defined( 'TDT_DASH_CACHE' ) ) { define( 'TDT_DASH_CACHE', 'tdt_dash_stats' ); }

add_action( 'admin_menu', function () {
	add_menu_page(
		'TDT Dashboard',
		'TDT Dashboard',
		'edit_posts',
		'tdt-dashboard',
		'tdt_dash_render',
		'dashicons-chart-area',
		// 3, not 2: core's own Dashboard occupies position 2, and two menu items
		// claiming the same position can silently overwrite one another. 3 is the
		// free slot between Dashboard (2) and Posts (5).
		3
	);
} );

/* ------------------------------------------------------------- data ------- */

function tdt_dash_stats( $force = false ) {
	if ( ! $force ) {
		$cached = get_transient( TDT_DASH_CACHE );
		if ( is_array( $cached ) ) { return $cached; }
	}
	global $wpdb;
	$s = array();

	// --- catalogue -----------------------------------------------------------
	foreach ( array( 'tool', 'prompt', 'post', 'tdt_newsletter_issue', 'tdt_trend' ) as $type ) {
		$counts = (array) wp_count_posts( $type );
		$s[ $type ] = array(
			'publish' => (int) ( $counts['publish'] ?? 0 ),
			'draft'   => (int) ( $counts['draft'] ?? 0 ),
			'future'  => (int) ( $counts['future'] ?? 0 ),
		);
	}

	// Next scheduled post, so "is the queue about to run dry" is visible.
	$next = get_posts( array(
		'post_type' => 'post', 'post_status' => 'future', 'posts_per_page' => 1,
		'orderby' => 'date', 'order' => 'ASC', 'fields' => 'ids',
	) );
	$s['next_post'] = $next ? get_the_date( 'j M Y', $next[0] ) : '';
	$last = get_posts( array(
		'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1,
		'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids',
	) );
	$s['last_post'] = $last ? get_the_date( 'j M Y', $last[0] ) : '';

	// --- audience ------------------------------------------------------------
	// Platform accounts (added 1 Oct 2026): people who signed up with email or
	// Google. Snippet 406 creates them as WordPress users with the subscriber
	// role, so staff (admin/editor/author) are excluded on purpose — they are
	// not users of the platform. Makers who claimed a page are counted
	// separately: claiming stores an email on the tool, not an account.
	$member_rows = get_users( array( 'role' => 'subscriber', 'fields' => array( 'ID', 'user_registered', 'user_email' ) ) );
	$s['members'] = array( 'accounts' => count( $member_rows ), 'new_30d' => 0, 'staff' => 0, 'claimed' => 0 );
	$cut = strtotime( '-30 days' );
	foreach ( (array) $member_rows as $mrow ) {
		if ( strtotime( (string) $mrow->user_registered ) >= $cut ) { $s['members']['new_30d']++; }
	}
	foreach ( array( 'administrator', 'editor', 'author', 'contributor' ) as $role ) {
		$s['members']['staff'] += count( get_users( array( 'role' => $role, 'fields' => 'ID' ) ) );
	}
	global $wpdb;
	$s['members']['claimed'] = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT pm.meta_value) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish'",
		'_tdt_mk_claim'
	) );
	$s['members']['linked'] = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT pm.meta_value) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish'",
		'_tdt_mk_account'
	) );
	$s['subscribers'] = (int) wp_count_posts( 'tdt_subscriber' )->publish;
	$s['subs_30d'] = (int) count( get_posts( array(
		'post_type' => 'tdt_subscriber', 'post_status' => 'publish', 'posts_per_page' => -1,
		'fields' => 'ids', 'date_query' => array( array( 'after' => '30 days ago' ) ),
	) ) );
	// One count_users() call: it runs a query per role, so calling it twice is
	// real work on every cache miss. Roles come back for the KPI's sub-line.
	$cu = count_users();
	$s['users'] = (int) ( $cu['total_users'] ?? 0 );
	$s['users_by_role'] = array();
	foreach ( (array) ( $cu['avail_roles'] ?? array() ) as $role => $n ) {
		if ( (int) $n > 0 ) { $s['users_by_role'][ 'none' === $role ? 'no role' : $role ] = (int) $n; }
	}
	arsort( $s['users_by_role'] );

	// Real visitor counts, from wp-statistics' own daily rollup table — unlike
	// GA4 (consent-gated, so undercounts), wp-statistics logs every visit with
	// no cookie banner in front of it, so this table is a complete count, not
	// a sample of the ones who said yes.
	$stats_table = $wpdb->prefix . 'statistics_summary_totals';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $stats_table ) ) === $stats_table ) {
		$s['visitors_today'] = (int) $wpdb->get_var( "SELECT SUM(visitors) FROM {$stats_table} WHERE date = CURDATE()" );
		$s['visitors_7d']    = (int) $wpdb->get_var( "SELECT SUM(visitors) FROM {$stats_table} WHERE date >= CURDATE() - INTERVAL 6 DAY" );
		$s['visitors_30d']   = (int) $wpdb->get_var( "SELECT SUM(visitors) FROM {$stats_table} WHERE date >= CURDATE() - INTERVAL 29 DAY" );
		$s['visitors_365d']  = (int) $wpdb->get_var( "SELECT SUM(visitors) FROM {$stats_table} WHERE date >= CURDATE() - INTERVAL 364 DAY" );
	} else {
		$s['visitors_today'] = $s['visitors_7d'] = $s['visitors_30d'] = $s['visitors_365d'] = null;
	}

	// --- submissions queue ---------------------------------------------------
	$s['sub'] = array( 'tool_pending' => 0, 'prompt_pending' => 0, 'trend_image_pending' => 0, 'approved' => 0, 'denied' => 0 );
	if ( post_type_exists( 'tdt_submission' ) ) {
		$ids = get_posts( array(
			'post_type' => 'tdt_submission', 'post_status' => 'publish',
			'posts_per_page' => -1, 'fields' => 'ids',
		) );
		foreach ( (array) $ids as $pid ) {
			$state = (string) get_post_meta( $pid, '_tdt_sub_state', true );
			$raw_k = (string) get_post_meta( $pid, '_tdt_sub_kind', true );
			$kind  = in_array( $raw_k, array( 'prompt', 'trend_image' ), true ) ? $raw_k : 'tool';
			if ( 'pending' === $state )       { $s['sub'][ $kind . '_pending' ]++; }
			elseif ( 'approved' === $state )  { $s['sub']['approved']++; }
			elseif ( 'denied' === $state )    { $s['sub']['denied']++; }
		}
	}

	// --- listing change requests --------------------------------------------
	// A paying instant-listing buyer can ask for edits to their own tool page.
	// The queue is a marker on the submission — the same one the "Listing
	// changes" admin screen filters on — counted with a real COUNT so it is not
	// capped at that screen's 50-row page size. Guarded so the dashboard never
	// fatals if the instant-listing snippet is off.
	$s['ia_pending'] = 0;
	if ( post_type_exists( 'tdt_submission' ) ) {
		$s['ia_pending'] = (int) $wpdb->get_var(
			"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
			 WHERE p.post_type = 'tdt_submission' AND p.post_status = 'publish'
			   AND m.meta_key = '_tdt_sub_ia_has_pending' AND m.meta_value = '1'"
		);
	}

	// --- ad inquiries (advertise page) ---------------------------------------
	// Email-only meant a swallowed mail = a lost paying lead. Inquiries are now
	// stored as tdt_adv_inquiry (see snippet 329), so count them here like the
	// submissions queue above. function_exists-guarded so the dashboard never
	// fatals if that snippet is off.
	$s['adv'] = array( 'new' => 0, 'contacted' => 0, 'closed' => 0, 'total' => 0 );
	if ( function_exists( 'tdt_adv_summary' ) ) {
		$s['adv'] = tdt_adv_summary();
	} elseif ( post_type_exists( 'tdt_adv_inquiry' ) ) {
		$adv_ids = get_posts( array( 'post_type' => 'tdt_adv_inquiry', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
		foreach ( (array) $adv_ids as $pid ) {
			$st = (string) get_post_meta( $pid, '_tdt_adv_state', true ) ?: 'new';
			if ( ! isset( $s['adv'][ $st ] ) ) { $s['adv'][ $st ] = 0; }
			$s['adv'][ $st ]++;
			$s['adv']['total']++;
		}
	}

	/* --- editorial health ---------------------------------------------------
	   The directory's whole claim is that every tool lists its real drawbacks.
	   A listing without them is not a small formatting gap, it is the promise
	   being quietly broken, so it belongs on the dashboard rather than in a
	   report nobody runs. */
	$s['tools_no_drawbacks'] = (int) $wpdb->get_var(
		"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
		 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_drawbacks'
		 WHERE p.post_type = 'tool' AND p.post_status = 'publish'
		   AND ( m.meta_id IS NULL OR TRIM(COALESCE(m.meta_value,'')) = '' )"
	);
	$s['tools_no_url'] = (int) $wpdb->get_var(
		"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
		 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_url'
		 WHERE p.post_type = 'tool' AND p.post_status = 'publish'
		   AND ( m.meta_id IS NULL OR TRIM(COALESCE(m.meta_value,'')) = '' )"
	);
	$s['tools_in_house'] = (int) $wpdb->get_var(
		"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_in_house'
		 WHERE p.post_type = 'tool' AND p.post_status = 'publish' AND m.meta_value = '1'"
	);

	// --- autopilot -----------------------------------------------------------
	$s['ap'] = array( 'available' => false );
	if ( function_exists( 'tdt_ca_table' ) ) {
		$table = tdt_ca_table();
		$rows = $wpdb->get_results( "SELECT status, run_date FROM {$table} ORDER BY id DESC LIMIT 20", ARRAY_A );
		if ( is_array( $rows ) ) {
			$mix = array();
			foreach ( $rows as $r ) {
				$st = (string) $r['status'];
				if ( 0 === strpos( $st, 'published' ) ) { $st = 'published'; }
				$mix[ $st ] = ( $mix[ $st ] ?? 0 ) + 1;
			}
			arsort( $mix );
			$s['ap'] = array(
				'available' => true,
				'mix'       => $mix,
				'last'      => $rows[0]['status'] ?? '',
				'last_at'   => $rows[0]['run_date'] ?? '',
				'next'      => function_exists( 'wp_next_scheduled' ) && wp_next_scheduled( 'tdt_ca_daily_event' )
					? wp_date( 'j M, H:i', wp_next_scheduled( 'tdt_ca_daily_event' ) ) : '',
			);
		}
	}

	// --- job board (Job Board snippet) ---------------------------------------
	$s['jobs'] = function_exists( 'tdt_jobs_summary' ) ? tdt_jobs_summary() : array( 'available' => false );

	// --- link health (Link Health snippet 372) --------------------------------
	$s['lh'] = function_exists( 'tdt_lh_summary' ) ? tdt_lh_summary() : array( 'available' => false );

	// --- affiliate scout (snippet 344) ---------------------------------------
	$s['aff_scout'] = function_exists( 'tdt_al_summary' )
		? tdt_al_summary()
		: array( 'to_verify' => 0, 'applied' => 0, 'remaining' => 0 );

	// --- content opportunities / GSC (snippet 345) ---------------------------
	$s['seo_opp'] = function_exists( 'tdt_seo_summary' )
		? tdt_seo_summary()
		: array( 'connected' => false, 'reason' => '', 'striking' => 0, 'low_ctr' => 0, 'pulled_at' => '' );

	/* --- the single AI API (snippet 339's tdt_ca_llm / tdt_ca_settings) ------
	   Every AI-powered feature on the site — Content Autopilot, Affiliate
	   Scout, Content Opportunities — calls this ONE connection. Managed here
	   so there is one place to see and change it, instead of three settings
	   screens that could quietly drift out of sync. */
	$s['ai'] = array( 'available' => false );
	if ( function_exists( 'tdt_ca_settings' ) && function_exists( 'tdt_ca_secret' ) ) {
		$ca_s = tdt_ca_settings();
		$s['ai'] = array(
			'available'      => true,
			'provider'       => (string) ( $ca_s['provider'] ?? '' ),
			'model'          => (string) ( $ca_s['model'] ?? '' ),
			'endpoint'       => (string) ( $ca_s['endpoint'] ?? '' ),
			'has_key'        => (bool) tdt_ca_secret( 'llm_api_key', 'TDT_CA_LLM_API_KEY' ),
			'from_constant'  => defined( 'TDT_CA_LLM_API_KEY' ) && constant( 'TDT_CA_LLM_API_KEY' ),
		);
	}

	/* --- monetisation -------------------------------------------------------
	   Every doc in this project names affiliate signups as the single thing
	   blocking revenue, and it has stayed at zero for a month. A number you see
	   every time you log in is harder to keep postponing than a line in a plan. */
	$s['tools_with_affiliate'] = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_affiliate_url'
		 WHERE p.post_type = 'tool' AND p.post_status = 'publish' AND TRIM(COALESCE(m.meta_value,'')) <> ''"
	);
	$s['tools_with_discount'] = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
		 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_discount_code'
		 WHERE p.post_type = 'tool' AND p.post_status = 'publish' AND TRIM(COALESCE(m.meta_value,'')) <> ''"
	);

	/* --- staleness ----------------------------------------------------------
	   Prices and licence terms rot faster than anything else on the site, and
	   the plan already commits to a quarterly audit that nothing currently
	   reminds anyone to run. */
	$s['tools_stale'] = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts}
		 WHERE post_type = 'tool' AND post_status = 'publish'
		   AND post_modified < DATE_SUB(NOW(), INTERVAL 6 MONTH)"
	);

	// --- referrals & revenue -------------------------------------------------
	$s['clicks30'] = function_exists( 'tdt_clicks_summary' ) ? tdt_clicks_summary( 30 ) : array( 'total' => 0, 'by_host' => array() );
	$s['clicks7']  = function_exists( 'tdt_clicks_summary' ) ? tdt_clicks_summary( 7 )['total'] : 0;
	// Outbound = every click that left the site (first-party, no consent needed).
	// Read with defaults: the 1-hour stats cache may predate this key.
	$s['out30']    = function_exists( 'tdt_out_summary' ) ? tdt_out_summary( 30 ) : array( 'total' => 0, 'today' => 0, 'by_host' => array() );
	$s['out7']     = function_exists( 'tdt_out_summary' ) ? tdt_out_summary( 7 )['total'] : 0;
	$s['out_today'] = (int) ( $s['out30']['today'] ?? 0 );
	$s['out_test'] = function_exists( 'tdt_out_summary' ) ? tdt_out_summary( 90, true )['total'] : 0;
	// Which channel sent each outbound click (utm_source, referring host or
	// direct). 'since' marks when source tracking began; older clicks have
	// no source and are reported as unknown rather than guessed.
	$s['out_src30'] = function_exists( 'tdt_out_src_summary' )
		? tdt_out_src_summary( 30 )
		: array( 'total' => 0, 'today' => 0, 'by_source' => array(), 'since' => '' );
	$s['out_src7'] = function_exists( 'tdt_out_src_summary' )
		? tdt_out_src_summary( 7 )
		: array( 'total' => 0, 'today' => 0, 'by_source' => array(), 'since' => '' );
	$s['revenue_total'] = function_exists( 'tdt_revenue_total' ) ? tdt_revenue_total() : 0.0;
	$s['revenue_month'] = function_exists( 'tdt_revenue_total' ) ? tdt_revenue_total( current_time( 'Y-m' ) ) : 0.0;

	/* Ads: a projection, kept in its own keys and never folded into the two
	   figures above. Views are measured (snippet 342); the euros are those
	   views times an RPM the owner sets, which is why the card says so. */
	$s['ad_views30'] = function_exists( 'tdt_ad_views_days' )
		? tdt_ad_views_days( 30 )
		: array( 'views' => 0, 'consented' => 0 );
	$s['ad_rpm']  = function_exists( 'tdt_ad_rpm' ) ? tdt_ad_rpm() : 0.0;
	$s['ad_proj'] = function_exists( 'tdt_ad_projection' )
		? tdt_ad_projection( $s['ad_views30']['consented'] )
		: 0.0;

	// --- conversion events (snippet 368) ------------------------------------
	$s['conv'] = function_exists( 'tdt_conv_summary' )
		? tdt_conv_summary()
		: array( 'available' => false );

	// --- growth engine (Growth snippet: weekly briefing data, read-only) -----
	$s['growth'] = function_exists( 'tdt_growth_summary' )
		? tdt_growth_summary()
		: array( 'available' => false );

	// --- coverage debt: which disciplines the blog is not serving -------------
	$s['coverage'] = function_exists( 'tdt_ca_discipline_coverage' )
		? array_slice( (array) tdt_ca_discipline_coverage(), 0, 4 )
		: array();

	/* --- recent activity ----------------------------------------------------
	   "What changed since I last looked?" is the question a dashboard is
	   actually opened to answer, and nothing here answered it. */
	$s['recent'] = array();
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 4, 'fields' => 'ids' ) ) as $pid ) {
		$s['recent'][] = array(
			'when'  => (int) get_post_time( 'U', true, $pid ),
			'what'  => 'Published',
			'title' => get_the_title( $pid ),
			'url'   => (string) get_permalink( $pid ),
		);
	}
	if ( post_type_exists( 'tdt_submission' ) ) {
		foreach ( get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 4, 'fields' => 'ids' ) ) as $pid ) {
			$state = (string) get_post_meta( $pid, '_tdt_sub_state', true );
			$s['recent'][] = array(
				'when'  => (int) get_post_time( 'U', true, $pid ),
				'what'  => 'pending' === $state ? 'Submitted' : ucfirst( $state ),
				'title' => get_the_title( $pid ),
				'url'   => (string) get_edit_post_link( $pid, 'raw' ),
			);
		}
	}
	if ( post_type_exists( 'tdt_adv_inquiry' ) ) {
		foreach ( get_posts( array( 'post_type' => 'tdt_adv_inquiry', 'post_status' => 'publish', 'posts_per_page' => 4, 'fields' => 'ids' ) ) as $pid ) {
			$st = (string) get_post_meta( $pid, '_tdt_adv_state', true ) ?: 'new';
			$s['recent'][] = array(
				'when'  => (int) get_post_time( 'U', true, $pid ),
				'what'  => 'new' === $st ? 'Ad inquiry' : 'Ad: ' . $st,
				'title' => get_the_title( $pid ),
				'url'   => (string) get_edit_post_link( $pid, 'raw' ),
			);
		}
	}
	usort( $s['recent'], function ( $a, $b ) { return $b['when'] <=> $a['when']; } );
	$s['recent'] = array_slice( $s['recent'], 0, 6 );

	// --- moderation ----------------------------------------------------------
	$s['comments_pending'] = (int) wp_count_comments()->moderated;

	$s['generated_at'] = current_time( 'mysql' );
	set_transient( TDT_DASH_CACHE, $s, HOUR_IN_SECONDS );
	return $s;
}

add_action( 'admin_post_tdt_dash_refresh', function () {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_dash_refresh' );
	delete_transient( TDT_DASH_CACHE );
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-dashboard' ) );
	exit;
} );

/* Health check for the data layer. The deploy script's probes only hit public
   pages, so without this a fatal in the stats query would sit unnoticed until
   someone opened the dashboard. It also reports the live maker-request queue
   (outside the stats cache) and, with ?mkreq=1, prints the exact decisions
   block the dashboard renders — proving the whole maker path without a login. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt-dash/v1', '/stats', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function ( WP_REST_Request $req ) {
			$out = tdt_dash_stats( true );
			$mk  = tdt_dash_maker_pending();
			$out['maker'] = array(
				'changes' => count( $mk['changes'] ),
				'claims'  => count( $mk['claims'] ),
				'titles'  => array_map( function ( $c ) { return wp_specialchars_decode( get_the_title( (int) ( $c['tool'] ?? 0 ) ) ); }, $mk['changes'] ),
			);
			if ( $req->get_param( 'mkreq' ) ) { $out['mkreq_html'] = tdt_dash_mkreq_block( $mk ); }
			return $out;
		},
	) );
} );

/* Queue an autopilot run from the dashboard. It only queues — the pipeline
   still researches, drafts and passes QC on its own schedule, and a run that
   fails QC is still never published. */
add_action( 'admin_post_tdt_dash_run_ap', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_dash_run_ap' );
	if ( function_exists( 'tdt_ca_queue_run' ) ) { tdt_ca_queue_run( true, true ); }
	delete_transient( TDT_DASH_CACHE );
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-dashboard&tdt_ap=queued' ) );
	exit;
} );

add_action( 'admin_notices', function () {
	if ( empty( $_GET['tdt_ap'] ) || 'tdt-dashboard' !== ( $_GET['page'] ?? '' ) ) { return; }
	echo '<div class="notice notice-success is-dismissible"><p>Autopilot run queued. It publishes only if it passes quality control.</p></div>';
} );

add_action( 'admin_notices', function () {
	if ( 'purged' !== ( $_GET['tdt_done'] ?? '' ) || 'tdt-dashboard' !== ( $_GET['page'] ?? '' ) ) { return; }
	echo '<div class="notice notice-success is-dismissible"><p>Cache purged. Visitors now get the current version.</p></div>';
} );

add_action( 'admin_post_tdt_dash_purge', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_dash_purge' );
	// LiteSpeed caches pages for 7 days here, so a change is invisible to real
	// visitors until this runs — the single most common "it didn't work" cause.
	do_action( 'litespeed_purge_all' );
	delete_transient( TDT_DASH_CACHE );
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-dashboard&tdt_done=purged' ) );
	exit;
} );

/* --------------------------------------------------------- AI API (shared) -- */

/* Writes into the SAME option Content Autopilot reads (tdt_ca_settings /
   TDT_CA_OPTION) — merged, never replaced, so YouTube/Bluesky/Notion/feed
   settings that live in that same option are never touched by this form.
   This is the ONLY place the shared provider/model/key are editable — the
   Autopilot screen itself has no API fields, it only reads this connection. */
add_action( 'admin_post_tdt_dash_ai_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_dash_ai_save' );
	if ( ! defined( 'TDT_CA_OPTION' ) ) { wp_die( 'Content Autopilot is not active — nothing to save.' ); }

	$opt = (array) get_option( TDT_CA_OPTION, array() );

	$provider = sanitize_text_field( wp_unslash( $_POST['provider'] ?? '' ) );
	if ( 'xiaomi' === $provider ) { $provider = 'mimo'; }
	if ( in_array( $provider, array( 'deepseek', 'openai', 'openrouter', 'gemini', 'groq', 'mimo', 'custom' ), true ) ) {
		$old_provider = (string) ( $opt['provider'] ?? '' );
		$opt['provider'] = $provider;
		/* The endpoint must follow the provider — otherwise switching from
		   DeepSeek to OpenRouter keeps calling the old URL with the new key
		   and every AI feature fails. tdt_ca_endpoint() is the same map the
		   Autopilot settings use. A pasted Endpoint always wins (needed for
		   Custom and for Xiaomi token-plan Base URLs). */
		$posted_ep = esc_url_raw( trim( (string) wp_unslash( $_POST['endpoint'] ?? '' ) ) );
		if ( '' !== $posted_ep ) {
			$opt['endpoint'] = $posted_ep;
		} elseif ( $old_provider !== $provider && function_exists( 'tdt_ca_endpoint' ) ) {
			$mapped = tdt_ca_endpoint( $provider );
			if ( '' !== $mapped ) { $opt['endpoint'] = $mapped; }
		}
	}

	$model = sanitize_text_field( wp_unslash( $_POST['model'] ?? '' ) );
	if ( '' !== $model ) { $opt['model'] = $model; }

	$key = trim( (string) wp_unslash( $_POST['llm_api_key'] ?? '' ) );
	if ( '' !== $key && ! ( defined( 'TDT_CA_LLM_API_KEY' ) && constant( 'TDT_CA_LLM_API_KEY' ) ) ) {
		$opt['llm_api_key'] = sanitize_text_field( $key );
	}

	update_option( TDT_CA_OPTION, $opt );
	delete_transient( TDT_DASH_CACHE );
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-dashboard&tdt_ai=saved' ) );
	exit;
} );

/* Same connection test the Autopilot settings screen already offers
   (tdt_ca_test_llm), duplicated here narrowly so it can redirect back to the
   dashboard instead of the Autopilot page. */
add_action( 'admin_post_tdt_dash_ai_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_dash_ai_test' );
	$notice = 'test_fail';
	if ( function_exists( 'tdt_ca_llm' ) ) {
		try {
			$raw = tdt_ca_llm( 'Return exactly JSON: {"ok":true}.', 'Connection test.', true );
			$result = function_exists( 'tdt_ca_extract_json' ) ? tdt_ca_extract_json( $raw ) : json_decode( $raw, true );
			if ( ! empty( $result['ok'] ) ) { $notice = 'test_ok'; }
		} catch ( Throwable $e ) {
			$notice = 'test_fail';
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-dashboard&tdt_ai=' . $notice ) );
	exit;
} );

add_action( 'admin_notices', function () {
	if ( empty( $_GET['tdt_ai'] ) || 'tdt-dashboard' !== ( $_GET['page'] ?? '' ) ) { return; }
	$n = sanitize_text_field( wp_unslash( $_GET['tdt_ai'] ) );
	if ( 'saved' === $n ) {
		echo '<div class="notice notice-success is-dismissible"><p>AI API settings saved — Content Autopilot, Affiliate Scout and Content Opportunities all use this connection immediately.</p></div>';
	} elseif ( 'test_ok' === $n ) {
		echo '<div class="notice notice-success is-dismissible"><p>AI API connection OK.</p></div>';
	} elseif ( 'test_fail' === $n ) {
		echo '<div class="notice notice-error"><p>AI API connection test failed — check the provider, model and key.</p></div>';
	}
} );

/* ---------------------------------------------------- maker decisions ---- */

/* Approve or deny a maker request straight from the dashboard. The work is
   done by the Maker Hub's own tdt_mk_decide() / tdt_mk_claim_decide(), so a
   decision here and on the Makers screen are the same operation: the page is
   updated (or not), caches are purged, and the maker is emailed. */
add_action( 'admin_post_tdt_dash_mk', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_dash_mk' );
	if ( ! function_exists( 'tdt_mk_decide' ) ) { wp_die( 'The Maker Hub snippet is switched off.' ); }
	$do  = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
	$tid = absint( $_POST['tool'] ?? 0 );
	$cid = sanitize_text_field( wp_unslash( $_POST['cid'] ?? '' ) );
	$msg = 'mk_failed';
	if ( 'mk_allow' === $do ) {
		$msg = tdt_mk_decide( $tid, $cid, true ) ? 'mk_applied' : 'mk_failed';
	} elseif ( 'mk_allow_reply' === $do ) {
		$msg = tdt_mk_decide( $tid, $cid, true, '', wp_unslash( $_POST['reply_text'] ?? '' ) ) ? 'mk_reply' : 'mk_failed';
	} elseif ( 'mk_deny' === $do ) {
		$msg = tdt_mk_decide( $tid, $cid, false, 'it did not meet our guidelines for listings' ) ? 'mk_denied' : 'mk_failed';
	} elseif ( 'mk_claim_yes' === $do || 'mk_claim_no' === $do ) {
		if ( function_exists( 'tdt_mk_claim_decide' ) ) {
			tdt_mk_claim_decide( $tid, sanitize_text_field( wp_unslash( $_POST['rid'] ?? '' ) ), 'mk_claim_yes' === $do );
			$msg = 'mk_claim_yes' === $do ? 'mk_claim_yes' : 'mk_claim_no';
		}
	}
	delete_transient( TDT_DASH_CACHE );
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-dashboard&tdt_mk=' . $msg ) . '#tdt-mk-reqs' );
	exit;
} );

add_action( 'admin_notices', function () {
	if ( empty( $_GET['tdt_mk'] ) || 'tdt-dashboard' !== ( $_GET['page'] ?? '' ) ) { return; }
	$map = array(
		'mk_applied'   => array( 'success', 'Approved and applied — the page now shows the new values and the maker has been emailed.' ),
		'mk_reply'     => array( 'success', 'Reply approved and published under your review; the maker has been emailed.' ),
		'mk_denied'    => array( 'success', 'Denied — the page has not changed and the maker has been emailed.' ),
		'mk_claim_yes' => array( 'success', 'Claim approved — they can now manage the page from the maker dashboard.' ),
		'mk_claim_no'  => array( 'success', 'Claim denied — they have been emailed.' ),
		'mk_failed'    => array( 'error', 'Nothing was changed: the request is no longer pending, or its fields are not valid. Open Makers to see what is left.' ),
	);
	$n = sanitize_key( wp_unslash( $_GET['tdt_mk'] ) );
	if ( isset( $map[ $n ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $map[ $n ][0] ) . ' is-dismissible"><p>' . esc_html( $map[ $n ][1] ) . '</p></div>';
	}
} );

/* ------------------------------------------------------------ rendering --- */

/* v6 (14 Sep 2026) — rebuilt after a synthetic usability test with a
   non-technical owner. The old screen answered every question at once: 16
   equally loud cards, an API-key form above the to-do list, and words like
   "coverage debt", "RPM" and "purge". The new order follows what someone
   actually opens the dashboard to do:

     1. "What do you want to do?" — one search box over every admin task,
        in plain words, so nobody has to know which menu hides what.
     2. To do — sentences with one button each, not numbers to decode.
     3. Edit your site — every editable thing, grouped the way a site owner
        thinks (pages, directory, inbox, money), not the way plugins register.
     4. How the site is doing — six numbers with a plain sub-line.
     5. Everything else (the detailed cards, the AI connection) is still here,
        folded away under "More detail" so it costs nothing until needed.

   All data still comes from tdt_dash_stats(); every action URL is unchanged. */

function tdt_dash_ap_label( $status ) {
	$map = array(
		'published'           => 'Published',
		'published_no_social' => 'Published',
		'published_x_not_configured' => 'Published',
		'quality_hold'        => 'Held on quality',
		'skipped'             => 'Skipped — nothing worth writing',
		'failed'              => 'Failed',
		'researching'         => 'Researching now',
		'generating'          => 'Writing now',
		'qc_review'           => 'In quality check',
		'audience'            => 'Choosing a topic',
		'queued'              => 'Queued',
		'dry_run'             => 'Dry run (not published)',
	);
	$s = (string) $status;
	if ( isset( $map[ $s ] ) ) { return $map[ $s ]; }
	if ( 0 === strpos( $s, 'published' ) ) { return 'Published'; }
	return ucfirst( str_replace( '_', ' ', $s ) );
}

/* $tone gives a card an accent edge: 'act' when it needs a decision, 'warn'
   when something is off. */
function tdt_dash_card( $title, $body, $foot = '', $tone = '', $col = '' ) {
	$col_class = in_array( $col, array( '2col', '3col' ), true ) ? ' tdt-card--' . $col : '';
	printf(
		'<div class="tdt-card%s%s"><div class="tdt-card__hd"><h3>%s</h3></div><div class="tdt-card__body">%s</div>%s</div>',
		$tone ? ' tdt-card--' . esc_attr( $tone ) : '',
		$col_class,
		esc_html( $title ),
		$body,
		$foot ? '<div class="tdt-card__foot">' . $foot . '</div>' : ''
	);
}

function tdt_dash_stat( $value, $label, $tone = '' ) {
	return sprintf(
		'<div class="tdt-stat %s"><span class="tdt-stat__n">%s</span><span class="tdt-stat__l">%s</span></div>',
		esc_attr( $tone ? 'is-' . $tone : '' ),
		esc_html( (string) $value ),
		esc_html( $label )
	);
}

/* ----------------------------------------------------- maker requests ---- */

/* Maker field-change proposals, public replies and claims waiting for a
   decision (snippet 438 "Maker Hub"). Read live, never from the hour-long
   stats cache: a request that arrived a minute ago must show on the dashboard
   now, and a faked zero is worse than a slow page. Empty — not an error —
   when the Maker Hub is switched off. */
function tdt_dash_maker_pending() {
	if ( ! function_exists( 'tdt_mk_admin_pending' ) ) { return array( 'claims' => array(), 'changes' => array() ); }
	$p = tdt_mk_admin_pending();
	return array( 'claims' => (array) ( $p['claims'] ?? array() ), 'changes' => (array) ( $p['changes'] ?? array() ) );
}

/* The decisions block: the same facts the Tool editor meta box and the Makers
   screen show, so approve/deny happens without leaving the dashboard. Returns
   HTML (rather than echoing) so the tdt-dash/v1/stats health route can render
   the exact block a deploy would print. */
function tdt_dash_mkreq_block( $mk ) {
	$changes = (array) ( $mk['changes'] ?? array() );
	$claims  = (array) ( $mk['claims'] ?? array() );
	if ( ! $changes && ! $claims ) { return ''; }

	$nonce = wp_nonce_field( 'tdt_dash_mk', '_wpnonce', true, false );
	$repo  = admin_url( 'admin-post.php' );
	$max   = function_exists( 'tdt_mk_cfg' ) ? (int) tdt_mk_cfg()['reply_max'] : 600;
	$disp  = function ( $key, $value ) {
		if ( function_exists( 'tdt_mk_field_display' ) ) { return (string) tdt_mk_field_display( $key, $value ); }
		return is_scalar( $value ) ? (string) $value : wp_json_encode( $value );
	};
	$hidden = function ( $do, $fields ) {
		$h = '<input type="hidden" name="action" value="tdt_dash_mk"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		foreach ( (array) $fields as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
		return $h;
	};

	$counts = array();
	if ( $changes ) { $counts[] = count( $changes ) . ' change ' . ( 1 === count( $changes ) ? 'request' : 'requests' ); }
	if ( $claims ) { $counts[] = count( $claims ) . ' ' . ( 1 === count( $claims ) ? 'claim' : 'claims' ); }

	$h  = '<div class="tdt-decide tdt-mkreq" id="tdt-mk-reqs">';
	$h .= '<div class="tdt-mkreq__title"><strong>Maker requests waiting for you</strong><span class="tdt-mkreq__count">' . esc_html( implode( ' · ', $counts ) ) . '</span><a href="' . esc_url( admin_url( 'admin.php?page=tdt-makers&tab=needs' ) ) . '">Full Makers screen →</a></div>';
	$h .= '<p class="tdt-mkreq__sub">Nothing is live until you approve it, and the maker is emailed either way.</p>';

	foreach ( $changes as $c ) {
		$tool = (int) ( $c['tool'] ?? 0 );
		$edit = (string) get_edit_post_link( $tool, 'raw' );
		$kind = 'reply' === ( $c['kind'] ?? '' ) ? 'Public reply' : 'Field-change proposal';
		$h .= '<div class="tdt-mkreq__row">';
		$h .= '<p class="tdt-mkreq__hd"><strong>' . esc_html( $kind ) . '</strong> for <a href="' . esc_url( $edit ) . '">' . esc_html( wp_specialchars_decode( get_the_title( $tool ) ) ) . '</a>'
			. ( ! empty( $c['email'] ) ? ' · from ' . esc_html( (string) $c['email'] ) : '' )
			. ' · sent ' . esc_html( human_time_diff( (int) ( $c['created'] ?? time() ) ) ) . ' ago</p>';
		$flags = array_values( array_filter( (array) ( $c['flags'] ?? array() ), function ( $f ) {
			return ! in_array( $f, array( 'maker field edits — approval required', 'public maker reply — approval required' ), true );
		} ) );
		if ( $flags ) { $h .= '<p class="tdt-mkreq__meta"><span class="tdt-mkreq__flag">Please look:</span> ' . esc_html( implode( ' · ', $flags ) ) . '</p>'; }

		if ( 'reply' === ( $c['kind'] ?? '' ) ) {
			$h .= '<p class="tdt-mkreq__meta">This is a public response under your review, not a request to edit the listing fields. Edit it if you like, then approve to publish.</p>'
				. '<form method="post" action="' . esc_url( $repo ) . '">' . $nonce
				. $hidden( 'mk_allow_reply', array( 'tool' => $tool, 'cid' => (string) $c['id'] ) )
				. '<label style="font-size:12px;color:var(--tdt-text-sec)">Reply text (20–' . (int) $max . ' characters)<textarea name="reply_text" rows="4" maxlength="' . (int) $max . '">' . esc_textarea( (string) ( $c['payload'] ?? '' ) ) . '</textarea></label>'
				. '<div class="tdt-mkreq__acts"><button class="tdt-btn tdt-btn--primary">Approve and publish reply</button></div></form>'
				. '<div class="tdt-mkreq__acts"><form method="post" action="' . esc_url( $repo ) . '">' . $nonce . $hidden( 'mk_deny', array( 'tool' => $tool, 'cid' => (string) $c['id'] ) ) . '<button class="tdt-btn">Deny reply</button></form>'
				. '<a class="tdt-mkreq__open" href="' . esc_url( $edit ) . '">Open in the tool editor →</a></div>';
		} else {
			$h .= '<table class="tdt-mkreq__table"><thead><tr><th>Field</th><th>On the page now</th><th>Maker proposes</th></tr></thead><tbody>';
			foreach ( (array) ( $c['payload'] ?? array() ) as $key => $proposed ) {
				$definition = function_exists( 'tdt_mk_fields' ) ? ( tdt_mk_fields()[ $key ] ?? array() ) : array();
				$group = (string) ( $definition['group'] ?? '' );
				$label = ( $group !== '' ? '<span class="tdt-mkreq__grp">' . esc_html( $group ) . '</span>' : '' ) . esc_html( $definition['label'] ?? $key );
				$has_before = isset( $c['before'] ) && is_array( $c['before'] ) && array_key_exists( $key, $c['before'] );
				$before  = $has_before ? $c['before'][ $key ] : '';
				$current = function_exists( 'tdt_mk_field_value' ) ? tdt_mk_field_value( $tool, $key ) : '';
				$stale   = $has_before && wp_json_encode( $before ) !== wp_json_encode( $current );
				$h .= '<tr><th>' . $label . '</th><td>' . esc_html( $has_before ? $disp( $key, $before ) : '(not captured in this request)' )
					. ( $stale ? '<br><span class="tdt-mkreq__stale">changed since the maker sent this</span>' : '' )
					. '</td><td>' . esc_html( $disp( $key, $proposed ) ) . '</td></tr>';
			}
			$h .= '</tbody></table>';
			if ( ! empty( $c['note'] ) ) { $h .= '<p class="tdt-mkreq__note"><strong>Maker note:</strong> ' . esc_html( (string) $c['note'] ) . '</p>'; }
			$h .= '<div class="tdt-mkreq__acts">'
				. '<form method="post" action="' . esc_url( $repo ) . '">' . $nonce . $hidden( 'mk_allow', array( 'tool' => $tool, 'cid' => (string) $c['id'] ) ) . '<button class="tdt-btn tdt-btn--primary">Approve and apply</button></form>'
				. '<form method="post" action="' . esc_url( $repo ) . '">' . $nonce . $hidden( 'mk_deny', array( 'tool' => $tool, 'cid' => (string) $c['id'] ) ) . '<button class="tdt-btn">Deny</button></form>'
				. '<a class="tdt-mkreq__open" href="' . esc_url( $edit ) . '">Open in the tool editor →</a></div>';
		}
		$h .= '</div>';
	}

	foreach ( $claims as $c ) {
		$tool = (int) ( $c['tool'] ?? 0 );
		$h .= '<div class="tdt-mkreq__row"><p class="tdt-mkreq__hd"><strong>Claim to check</strong> — <a href="' . esc_url( (string) get_permalink( $tool ) ) . '" target="_blank" rel="noopener">' . esc_html( wp_specialchars_decode( get_the_title( $tool ) ) ) . '</a></p>'
			. '<p class="tdt-mkreq__meta">' . esc_html( (string) ( $c['email'] ?? '' ) ) . ' says they manage this page' . ( ! empty( $c['note'] ) ? ' — “' . esc_html( (string) $c['note'] ) . '”' : '' ) . '. Claims from the tool’s own web address confirm themselves; this one needs you.</p>'
			. '<div class="tdt-mkreq__acts">'
			. '<form method="post" action="' . esc_url( $repo ) . '">' . $nonce . $hidden( 'mk_claim_yes', array( 'tool' => $tool, 'rid' => (string) ( $c['id'] ?? '' ) ) ) . '<button class="tdt-btn tdt-btn--primary">Approve claim</button></form>'
			. '<form method="post" action="' . esc_url( $repo ) . '">' . $nonce . $hidden( 'mk_claim_no', array( 'tool' => $tool, 'rid' => (string) ( $c['id'] ?? '' ) ) ) . '<button class="tdt-btn">Deny claim</button></form>'
			. '</div></div>';
	}
	$h .= '</div>';
	return $h;
}

/* ----------------------------------------------------- tool suggestions ---- */

/* Free /suggest-tool/ leads waiting for a decision (snippet 568). Read live,
   like maker requests: approve emails the paid-listing link and creates
   nothing; reject emails the reason; anything left pending is swept by the
   5-day AI review. Empty when 568 is off or nothing is pending — the
   dedicated queue screen keeps the full history. */
function tdt_dash_sugg_block() {
	if ( ! function_exists( 'tdt_sg_counts' ) || ! function_exists( 'tdt_sg_nonce_action' ) || ! current_user_can( 'manage_options' ) ) { return ''; }
	$counts  = tdt_sg_counts();
	$pending = (int) ( $counts['pending'] ?? 0 );
	if ( ! $pending || ! function_exists( 'tdt_sg_list' ) ) { return ''; }
	$list  = tdt_sg_list( 'pending', 10 );
	$items = (array) ( $list['items'] ?? array() );
	if ( ! $items ) { return ''; }

	$queue = admin_url( 'edit.php?post_type=tdt_suggestion' );
	$post  = admin_url( 'admin-post.php' );
	/* Journey v2 Phase 4: this block stays a live summary; the Pipeline is
	   the single place to follow a suggestion all the way to a live listing. */
	$pipeline = admin_url( 'admin.php?page=tdt-pipeline' );
	$h  = '<div class="tdt-decide tdt-mkreq tdt-sugg" id="tdt-sugg-queue">';
	$h .= '<div class="tdt-mkreq__title"><strong>Tool suggestions waiting for you</strong><span class="tdt-mkreq__count">'
		. $pending . ' pending</span><a href="' . esc_url( $queue ) . '">Full suggestions queue →</a>'
		. ' <a href="' . esc_url( $pipeline ) . '">Open Pipeline →</a></div>';
	$h .= '<p class="tdt-mkreq__sub">Summary only — the Pipeline shows the full suggested → approved → paid → live journey, the audit log and the funnel.</p>';
	$h .= '<p class="tdt-mkreq__sub">Free leads from /suggest-tool/ and agents. Approve emails the maker the paid instant-listing link — a suggestion never publishes anything. Reject emails the reason. Anything you leave is decided by the 5-day AI review.</p>';

	foreach ( $items as $it ) {
		$id    = (int) $it['id'];
		$host  = $it['url'] ? wp_parse_url( $it['url'], PHP_URL_HOST ) : '';
		$ai    = (array) ( $it['ai'] ?? array() );
		$h .= '<div class="tdt-mkreq__row">';
		$h .= '<p class="tdt-mkreq__hd"><strong>' . esc_html( (string) $it['name'] ) . '</strong>'
			. ( $host ? ' · <a href="' . esc_url( (string) $it['url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $host ) . '</a>' : '' )
			. ' · ' . esc_html( (string) $it['email'] )
			. ( ! empty( $it['source'] ) ? ' · via ' . esc_html( 'agent-rest' === $it['source'] ? 'agent' : 'form' ) : '' )
			. ' · ' . esc_html( (string) $it['date'] ) . '</p>';
		$h .= '<p class="tdt-mkreq__meta">' . esc_html( wp_trim_words( (string) $it['desc'], 30, '…' ) ) . '</p>';
		if ( ! empty( $it['category'] ) ) { $h .= '<p class="tdt-mkreq__meta">Category: ' . esc_html( (string) $it['category'] ) . '</p>'; }
		if ( (int) ( $ai['score'] ?? 0 ) > 0 ) {
			$h .= '<p class="tdt-mkreq__meta"><span class="tdt-mkreq__flag">AI:</span> ' . (int) $ai['score'] . '/100 · fit ' . esc_html( (string) ( $ai['fit'] ?? '' ) )
				. ' · recommends ' . esc_html( (string) ( $ai['advice'] ?? '' ) )
				. ( ! empty( $ai['reason'] ) ? ' — ' . esc_html( (string) $ai['reason'] ) : '' ) . '</p>';
		}
		if ( ! empty( $it['dupes'] ) ) { $h .= '<p class="tdt-mkreq__meta"><span class="tdt-mkreq__flag">Possible duplicate:</span> ' . esc_html( (string) $it['dupes'] ) . '</p>'; }

		$approve = wp_nonce_url( $post . '?action=tdt_sg_decide&decision=approve&id=' . $id . '&back=dashboard', tdt_sg_nonce_action( 'approve', $id ) );
		$reject  = wp_nonce_url( $post . '?action=tdt_sg_decide&decision=reject&id=' . $id . '&back=dashboard', tdt_sg_nonce_action( 'reject', $id ) );
		$check   = wp_nonce_url( $post . '?action=tdt_sg_ai_check&id=' . $id . '&back=dashboard', 'tdt_sg_ai_check_' . $id );
		$h .= '<div class="tdt-mkreq__acts">'
			. '<a class="tdt-btn tdt-btn--primary" href="' . esc_url( $approve ) . '" onclick="return confirm(\'' . esc_js( 'Approve “' . (string) $it['name'] . '”? The maker gets the paid-listing email. No listing is created.' ) . '\')">Approve → paid-form email</a> '
			. '<a class="tdt-btn" href="' . esc_url( $reject ) . '" onclick="return confirm(\'' . esc_js( 'Reject “' . (string) $it['name'] . '”? The maker gets the reason email.' ) . '\')">Reject</a> '
			. '<a class="tdt-btn" href="' . esc_url( $check ) . '">AI check (score only)</a> '
			. '<a class="tdt-mkreq__open" href="' . esc_url( (string) ( $it['edit'] ?? $queue ) ) . '">Open suggestion →</a>'
			. '</div>';
		$h .= '</div>';
	}

	if ( $pending > count( $items ) ) {
		$h .= '<p class="tdt-mkreq__note">+ ' . ( $pending - count( $items ) ) . ' more in the <a href="' . esc_url( $queue ) . '">queue</a>.</p>';
	}
	$run  = wp_nonce_url( $post . '?action=tdt_sg_run&back=dashboard', 'tdt_sg_run' );
	$dry  = wp_nonce_url( $post . '?action=tdt_sg_run&dry_run=1&back=dashboard', 'tdt_sg_run' );
	$h .= '<div class="tdt-mkreq__acts">'
		. '<a class="tdt-btn" href="' . esc_url( $run ) . '" onclick="return confirm(\'AI-review pending suggestions now and DECIDE them all?\')">AI review pending now</a> '
		. '<a class="tdt-btn" href="' . esc_url( $dry ) . '" onclick="return confirm(\'Dry run: test mail only, nothing is decided.\')">Dry-run test</a>';
	if ( defined( 'TDT_SG_HOOK' ) && wp_next_scheduled( TDT_SG_HOOK ) ) {
		$h .= '<span style="font-size:12px;color:var(--tdt-muted)">Next 5-day auto-review: ' . esc_html( wp_date( 'D j M, H:i', (int) wp_next_scheduled( TDT_SG_HOOK ) ) ) . '</span>';
	}
	$h .= '</div></div>';
	return $h;
}

/**
 * Every admin task, in the owner's words. One list feeds both the search box
 * and the "Edit your site" groups, so the two can never disagree.
 *
 * 'k'   extra search words (synonyms people actually type)
 * 'h'   one-line hint shown under the link
 * 'ask' true = there is no visual editor for this yet; the link goes to the
 *       Site Manual and the row says so honestly instead of pretending.
 */
function tdt_dash_tasks() {
	$a      = 'admin_url';
	$manual = 'https://app.notion.com/p/3b7c84d8df1e8196b68ce6861ed410da';
	$t = array(
		'Inbox' => array(
			array( 'Read &amp; answer email (hello@)', $a( 'admin.php?page=tdt-mail' ), 'email mail inbox hostinger reply send write message webmail contact', 'Your hello@ mailbox, right here' ),
			array( 'Review pending submissions', $a( 'edit.php?post_type=tdt_submission&tdt_state=pending' ), 'approve deny queue submission prompt image legacy', 'Earlier tool submissions, prompts and images awaiting a decision. New paid tools publish automatically.' ),
			array( 'Advertiser inquiries', $a( 'edit.php?post_type=tdt_adv_inquiry' ), 'ads sponsor lead contact advertise', 'People asking to buy a placement' ),
			array( 'Paid listing change requests', $a( 'edit.php?post_type=tdt_submission&page=tdt-ia-changes' ), 'instant listing buyer edit update change request approve', 'Buyers asking to update their page — approve or deny' ),
			array( 'Comments', $a( 'edit-comments.php' ), 'moderate spam reply', '' ),
			array( 'Newsletter subscribers', $a( 'edit.php?post_type=tdt_subscriber' ), 'email list brevo audience', '' ),
			array( 'Emails sent to submitters', $a( 'edit.php?post_type=tdt_submission&page=tdt-sub-settings' ), 'approval denial email wording template', 'Change the wording of approve / deny emails' ),
		),
		'Pages &amp; design' => array(
			array( 'Edit the homepage', $a( 'post.php?post=34&action=elementor' ), 'home front page hero sections layout elementor', 'Opens the drag-and-drop editor' ),
			array( 'Edit any page (About, Contact, Advertise…)', $a( 'edit.php?post_type=page' ), 'about contact privacy terms alternatives page text elementor', 'Hover a page and click “Edit visually”' ),
			array( 'Edit tool and discipline page sections', $a( 'edit.php?post_type=tool&page=tdt-editable-sections' ), 'tool category discipline archive page banner announcement block elementor section', 'Manage shared banners and sections in Elementor' ),
			array( 'Images &amp; files', $a( 'upload.php' ), 'media upload photo logo picture', '' ),
			array( 'Top menu links', $a( 'edit.php?post_type=page&page=tdt-site-links#desktop' ), 'navigation nav header menu link dropdown top bar phone mobile drawer hamburger rename reorder', 'Add, rename or reorder the links at the top — computers and phones' ),
			array( 'Footer links &amp; text', $a( 'edit.php?post_type=page&page=tdt-site-links#footer' ), 'footer bottom links copyright columns small print', 'The link columns and small print at the bottom of every page' ),
			array( 'Site-wide colours &amp; fonts', $manual, 'colour color font typography style brand design system', 'Set in code for consistency — ask Claude', true ),
		),
		'Tool directory' => array(
			array( 'Add a tool', $a( 'post-new.php?post_type=tool' ), 'new listing create', 'Fill in the form, including drawbacks' ),
			array( 'Edit or feature a tool', $a( 'edit.php?post_type=tool' ), 'listing price description drawbacks url change update homepage featured promote', 'Find a listing by name. Open it to edit details or feature it on the homepage.' ),
			array( 'Disciplines (categories)', $a( 'edit-tags.php?taxonomy=tool_category&post_type=tool' ), 'category discipline intro description', '' ),
			array( 'Personas (“Tools for…”)', $a( 'edit-tags.php?taxonomy=tool_persona&post_type=tool' ), 'persona audience who', '' ),
			array( 'Fix or remove dead tool links', $a( 'edit.php?post_type=tool&page=tdt-link-health' ), 'dead broken 404 link health url growth seo', 'Checked automatically every day' ),
			array( 'FAQ questions', $a( 'edit.php?post_type=tdt_faq' ), 'faq question answer', '' ),
			array( 'Open-source swaps', $a( 'edit.php?post_type=tdt_alt' ), 'open source alternative oss swap', '' ),
			array( 'AI prompts library', $a( 'edit.php?post_type=prompt' ), 'prompt midjourney chatgpt', '' ),
		),
		'Blog &amp; content' => array(
			array( 'Write a blog post', $a( 'post-new.php' ), 'article post write new blog', '' ),
			array( 'Scheduled posts', $a( 'edit.php?post_status=future&post_type=post' ), 'queue calendar scheduled future upcoming', 'What goes live next' ),
			array( 'All blog posts', $a( 'edit.php' ), 'articles blog edit', '' ),
			array( 'Newsletter issues', $a( 'edit.php?post_type=tdt_newsletter_issue' ), 'newsletter issue email campaign', '' ),
			array( 'Trend submissions', $a( 'edit.php?post_type=tdt_submission&tdt_kind=trend_image' ), 'review approve deny inspiration images', 'Review submitted trend images and see past decisions' ),
			array( 'Inspiration gallery', $a( 'edit.php?post_type=tdt_trend&page=tdt-trend-gallery' ), 'trend image inspiration gallery wall', 'Reorder, edit or hide images' ),
			array( 'Job board', $a( 'edit.php?post_type=tdt_job' ), 'jobs careers hiring', 'Filled automatically; edit or remove a job here' ),
		),
		'Customers &amp; money' => array(
			array( 'Customer overview', $a( 'admin.php?page=tdt-premium' ), 'premium paid customers buyers what needs me products sold overview', 'What paying customers need from you, and every paid product' ),
			array( 'Manage ad campaigns', $a( 'admin.php?page=tdt-premium&tab=ads' ), 'ad campaign advertiser approve deny edit change launch first check sponsor slot homepage discipline newsletter blog', 'Approve edits, check new advertisers, launch for them' ),
			array( 'Paying customers', $a( 'admin.php?page=tdt-premium&tab=customers' ), 'customer account vendor advertiser buyer instant listing subscribed plan status override stripe', 'Advertisers and listing buyers in one list' ),
			array( 'Sales from Stripe', $a( 'admin.php?page=tdt-premium&tab=sales' ), 'sales payments stripe income paid orders revenue', 'Every completed payment' ),
			array( 'Prices, Stripe &amp; sponsor slot settings', $a( 'admin.php?page=tdt-premium&tab=setup' ), 'price cost how much ad prices booking pause sales stripe key webhook payment link live test mode go live google sign in oauth instant listing settings sponsor slot rotate', 'Manage checkout settings and sponsor pricing' ),
			array( 'Clean up test purchases', $a( 'admin.php?page=tdt-premium&tab=tests' ), 'test testing clean cleanup delete remove fake qa trial leftover notification refund', 'Removes everything a test left behind — with Undo' ),
			array( 'Add an offline sponsorship', $a( 'edit.php?post_type=tdt_sponsor' ), 'sponsor advertiser slot rail manual by hand add pause remove card', 'For deals agreed outside the booking page' ),
			array( 'Sponsored cards on the homepage', $a( 'edit.php?post_type=tool&page=tdt-ads' ), 'homepage sponsored placement featured card', '' ),
			array( 'Partner offers &amp; deals', $a( 'edit.php?post_type=tdt_partner' ), 'deal discount partner offer coupon', '' ),
			array( 'Affiliate links', $a( 'edit.php?post_type=tool&page=tdt-affiliate' ), 'affiliate referral commission link', '' ),
			array( 'Affiliate programmes found by AI', $a( 'edit.php?post_type=tdt_aff_lead' ), 'affiliate scout leads programme', 'Check them, then sign up' ),
			array( 'Money log (payments outside Stripe)', $a( 'admin.php?page=tdt-revenue' ), 'revenue income payment earnings log money record affiliate commission', 'Affiliate commissions, bank transfers — Stripe sales are counted on their own' ),
		),
		'Automations &amp; growth' => array(
			array( 'Growth: what improved, what needs you', $a( 'admin.php?page=tdt-growth' ), 'growth marketing seo briefing weekly run links redirects autopilot improve', 'Better titles, links, dead-link fixes — and what needs your eyes' ),
			array( 'Growth history (put anything back)', $a( 'admin.php?page=tdt-growth&tab=history' ), 'growth log history changes undo revert put back every change', 'Everything the site changed on its own, with a Put back button' ),
			array( 'Blog autopilot settings', $a( 'options-general.php?page=tdt-content-autopilot' ), 'autopilot ai writer automatic posts pause', 'Writes and publishes posts that pass quality checks' ),
			array( 'AI connection (which AI writes)', $a( 'admin.php?page=tdt-dashboard#tdt-ai' ), 'ai model api key deepseek openai provider', 'One connection used by every AI feature' ),
			array( 'Search ideas from Google data', $a( 'options-general.php?page=tdt-content-opportunities' ), 'seo search console keywords opportunities retitle', '' ),
			array( 'Files for AI assistants (llms.txt)', $a( 'edit.php?post_type=tool&page=tdt-agent-files' ), 'llms agent ai files chatgpt perplexity', 'Rebuilt monthly on its own' ),
		),
		'Numbers &amp; outside services' => array(
			array( 'Visitors in detail', $a( 'admin.php?page=tdt-visitors' ), 'traffic visitors statistics countries', '' ),
			array( 'Google Search Console', 'https://search.google.com/search-console?resource_id=https://thedesigntools.site/', 'google search ranking clicks impressions gsc', 'Opens Google' ),
			array( 'Google Analytics', 'https://analytics.google.com/', 'ga4 analytics events', 'Opens Google' ),
			array( 'Brevo (newsletter sending)', 'https://app.brevo.com/', 'brevo email send campaign', 'Opens Brevo' ),
			array( 'Site Manual (how-to guide)', $manual, 'help manual guide how instructions notion', 'Plain-language guide in Notion' ),
		),
		'Site settings' => array(
			array( 'Show changes to visitors now (clear cache)', wp_nonce_url( $a( 'admin-post.php?action=tdt_dash_purge' ), 'tdt_dash_purge' ), 'cache purge clear refresh not showing changes old version', 'Use when an edit is saved but visitors still see the old page' ),
			array( 'Google titles &amp; descriptions (Rank Math)', $a( 'admin.php?page=rank-math-options-titles' ), 'seo title meta description rank math', '' ),
			array( 'Cookie banner', $a( 'admin.php?page=complianz' ), 'cookie consent gdpr banner complianz privacy', '' ),
			array( 'Backups', $a( 'options-general.php?page=updraftplus' ), 'backup restore updraft', '' ),
			array( 'Show every technical menu', wp_nonce_url( $a( 'admin-post.php?action=tdt_menu_mode&mode=full' ), 'tdt_menu_mode' ), 'plugins snippets settings advanced technical hidden menu', 'The left menu hides plugin screens by default' ),
		),
	);
	/* Lets a snippet that owns its own editing screen register it here
	   instead of this file having to know about it — snippet 428 (the
	   tool switcher) is the first to use it. */
	$t = apply_filters( 'tdt_dash_tasks', $t );
	return $t;
}

function tdt_dash_trend_queue( $queue, $submissions_url ) {
	?>
	<section class="tdt-trend-queue" id="tdt-trend-queue" aria-labelledby="tdt-trend-heading">
		<h2 id="tdt-trend-heading">Trend submissions <span class="tdt-trend-count"><?php echo esc_html( number_format_i18n( $queue->found_posts ) ); ?> pending</span></h2>
		<nav class="tdt-trend-actions" aria-label="Manage trends">
			<a class="tdt-btn" href="<?php echo esc_url( $submissions_url ); ?>">All trend submissions</a>
			<a class="tdt-btn" href="<?php echo esc_url( admin_url( 'edit.php?post_type=tdt_trend&post_status=draft' ) ); ?>">Trend drafts</a>
			<a class="tdt-btn" href="<?php echo esc_url( admin_url( 'edit.php?post_type=tdt_trend&page=tdt-trend-gallery' ) ); ?>">Manage gallery</a>
		</nav>
		<?php if ( ! $queue->posts ) : ?>
			<p>No trend submissions are waiting for review.</p>
		<?php else : ?>
			<p>Oldest first. Approval creates a draft for you to check before publishing. Both decisions email the submitter.</p>
			<ul class="tdt-trend-list">
				<?php foreach ( $queue->posts as $submission ) :
					$id = $submission->ID;
					if ( ! current_user_can( 'edit_post', $id ) ) { continue; }
					$image_id = absint( get_post_meta( $id, '_tdt_sub_image_id', true ) );
					$description = get_post_meta( $id, '_tdt_sub_desc', true );
					?>
					<li class="tdt-trend-entry">
						<div class="tdt-trend-image">
							<?php echo wp_get_attachment_image( $image_id, 'medium', false, array( 'loading' => 'lazy' ) ) ?: '<span>Image unavailable</span>'; ?>
						</div>
						<div class="tdt-trend-details">
							<h3><?php echo esc_html( $submission->post_title ); ?></h3>
							<p class="description"><?php echo esc_html( get_the_date( '', $submission ) ); ?></p>
							<?php if ( $description ) : ?>
								<p><?php echo esc_html( wp_trim_words( $description, 26 ) ); ?></p>
							<?php endif; ?>
							<div class="tdt-trend-actions">
								<a class="button" href="<?php echo esc_url( get_edit_post_link( $id, 'raw' ) ); ?>">Review details</a>
								<?php echo tdt_sub_action_links( $id, 'pending', true ); ?>
							</div>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $queue->found_posts > count( $queue->posts ) ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'tdt_state', 'pending', $submissions_url ) ); ?>">View all pending trend submissions</a>
			<?php endif; ?>
		<?php endif; ?>
	</section>
	<?php
}

function tdt_dash_render() {
	$trend_queue = null;
	$trend_submissions_url = admin_url( 'edit.php?post_type=tdt_submission&tdt_kind=trend_image' );
	if ( current_user_can( 'manage_options' ) && post_type_exists( 'tdt_submission' )
		&& post_type_exists( 'tdt_trend' ) && function_exists( 'tdt_sub_action_links' ) ) {
		$trend_queue = new WP_Query( array(
			'post_type'      => 'tdt_submission',
			'post_status'    => 'publish',
			'posts_per_page' => 6,
			'orderby'        => array( 'date' => 'ASC', 'ID' => 'ASC' ),
			'meta_query'     => array(
				array( 'key' => '_tdt_sub_kind', 'value' => 'trend_image' ),
				array( 'key' => '_tdt_sub_state', 'value' => 'pending' ),
			),
		) );
	}
	$s = tdt_dash_stats();
	/* Live, not cached: maker requests must appear the moment they arrive. */
	$mk         = tdt_dash_maker_pending();
	/* Tool suggestions (568): same live-read rule — a lead that arrived a
	   minute ago shows now, and the 5-day sweep makes the count time-sensitive. */
	$sg_pend    = function_exists( 'tdt_sg_counts' ) ? (int) ( tdt_sg_counts()['pending'] ?? 0 ) : 0;
	$mk_changes = $mk['changes'];
	$mk_claims  = $mk['claims'];
	$sub_url  = admin_url( 'edit.php?post_type=tdt_submission&tdt_state=pending' );
	$adv_url  = admin_url( 'edit.php?post_type=tdt_adv_inquiry' );
	$pend_t   = (int) $s['sub']['tool_pending'];
	$pend_p   = (int) $s['sub']['prompt_pending'];
	$pend_ti  = $trend_queue ? (int) $trend_queue->found_posts : (int) $s['sub']['trend_image_pending'];
	$pending  = $pend_t + $pend_p + $pend_ti;
	$adv_new  = (int) ( $s['adv']['new'] ?? 0 );
	$aff      = (int) $s['tools_with_affiliate'];
	$nurl     = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_dash_run_ap' ), 'tdt_dash_run_ap' );
	$jobs_run_url = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_jobs_run' ), 'tdt_jobs_run' );
	$lh_run_url   = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_lh_run' ), 'tdt_lh_run' );
	$conv_on_url  = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_conv_toggle&enable=1' ), 'tdt_conv_toggle' );
	$conv_off_url = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_conv_toggle&enable=0' ), 'tdt_conv_toggle' );
	$purge    = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_dash_purge' ), 'tdt_dash_purge' );
	$refresh  = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_dash_refresh' ), 'tdt_dash_refresh' );

	/* ---- To do: sentences, most urgent first, one button each ---------- */
	$todo = array();
	$plural = function ( $n, $one, $many ) { return (int) $n . ' ' . ( 1 === (int) $n ? $one : $many ); };
	if ( $adv_new ) {
		$todo[] = array( 'urgent', $plural( $adv_new, 'advertiser is', 'advertisers are' ) . ' waiting for a reply', 'Paying leads — answer within a day if you can.', 'Open inquiries', $adv_url );
	}
	if ( $trend_queue && $pend_ti ) {
		$todo[] = array( 'urgent', $plural( $pend_ti, 'trend submission is', 'trend submissions are' ) . ' waiting for review', '', 'Review trends', '#tdt-trend-queue' );
	}
	if ( $pend_t || $pend_p || ( ! $trend_queue && $pend_ti ) ) {
		$bits = array();
		if ( $pend_t )  { $bits[] = $plural( $pend_t, 'tool', 'tools' ); }
		if ( $pend_p )  { $bits[] = $plural( $pend_p, 'prompt', 'prompts' ); }
		if ( ! $trend_queue && $pend_ti ) { $bits[] = $plural( $pend_ti, 'image', 'images' ); }
		$todo[] = array( 'urgent', implode( ', ', $bits ) . ' submitted by visitors', 'Each needs a yes or no. The sender is emailed automatically.', 'Review', $sub_url );
	}
	/* Maker requests (snippet 438). Same shape as the email the site sends,
	   and the button jumps to the decisions block further down this page. */
	if ( $mk_changes ) {
		$names = array();
		foreach ( array_slice( $mk_changes, 0, 3 ) as $mk_c ) { $names[] = wp_specialchars_decode( get_the_title( (int) ( $mk_c['tool'] ?? 0 ) ) ); }
		if ( count( $mk_changes ) > 3 ) { $names[] = '…'; }
		$todo[] = array( 'urgent', $plural( count( $mk_changes ), 'maker change request is', 'maker change requests are' ) . ' waiting for you',
			implode( ', ', $names ) . ' — a maker asking to correct their listing. Nothing changes until you approve it.', 'Review and approve', '#tdt-mk-reqs' );
	}
	if ( $mk_claims ) {
		$todo[] = array( 'normal', $plural( count( $mk_claims ), 'maker claim is', 'maker claims are' ) . ' waiting to be checked',
			'Someone says they manage a listed tool. Confirming gives them the maker dashboard for it.', 'Check claims', '#tdt-mk-reqs' );
	}
	/* Tool suggestions (568). Same shape as maker requests: the button jumps
	   to the decisions block further down this page. */
	if ( $sg_pend ) {
		$todo[] = array( 'normal', $plural( $sg_pend, 'tool suggestion is', 'tool suggestions are' ) . ' waiting for a decision',
			'Free /suggest-tool/ leads. Approve emails the paid-listing link; anything left is swept by the 5-day AI review.', 'Review suggestions', '#tdt-sugg-queue' );
	}
	if ( (int) $s['comments_pending'] ) {
		$todo[] = array( 'normal', $plural( $s['comments_pending'], 'comment is', 'comments are' ) . ' waiting for approval', '', 'Moderate', admin_url( 'edit-comments.php?comment_status=moderated' ) );
	}
	if ( ! empty( $s['ai']['available'] ) && empty( $s['ai']['has_key'] ) ) {
		$todo[] = array( 'urgent', 'The AI features are switched off', 'There is no AI key, so the blog autopilot and helpers cannot run.', 'Fix', '#tdt-ai' );
	}
	if ( ! empty( $s['lh']['available'] ) && (int) $s['lh']['broken'] ) {
		$todo[] = array( 'normal', $plural( $s['lh']['broken'], 'tool link is', 'tool links are' ) . ' broken', 'Visitors click them and land on an error page.', 'Review tools', admin_url( 'edit.php?post_type=tool&page=tdt-link-health' ) );
	}
	if ( ! empty( $s['growth']['available'] ) ) {
		$g = $s['growth'];
		if ( (int) ( $g['waiting'] ?? 0 ) ) {
			$todo[] = array( 'normal', (int) $g['waiting'] . ' growth ' . ( 1 === (int) $g['waiting'] ? 'item is' : 'items are' ) . ' waiting for you', 'Automatic finds (404s, schema gaps) that need a human decision.', 'Open Growth', admin_url( 'admin.php?page=tdt-growth' ) );
		}
		if ( empty( $g['gsc_ok'] ) ) {
			$todo[] = array( 'low', 'Google search data is unreadable', 'The SEO fixer waits until Site Kit is reconnected — one click.', 'Fix', admin_url( 'admin.php?page=googlesitekit-settings' ) );
		}
	}
	$future = (int) $s['post']['future'];
	if ( 0 === $future ) {
		$todo[] = array( 'urgent', 'No blog posts are scheduled', 'The blog goes quiet from today. Write one or run the autopilot.', 'Write a post', admin_url( 'post-new.php' ) );
	} elseif ( $future < 3 ) {
		$todo[] = array( 'normal', 'Only ' . $plural( $future, 'blog post is', 'blog posts are' ) . ' scheduled', 'Next one: ' . ( $s['next_post'] ?: '—' ) . '.', 'Scheduled posts', admin_url( 'edit.php?post_status=future&post_type=post' ) );
	}
	if ( (int) $s['tools_no_drawbacks'] ) {
		$todo[] = array( 'normal', $plural( $s['tools_no_drawbacks'], 'tool has', 'tools have' ) . ' no drawbacks listed', 'Honest drawbacks are the promise that makes the directory worth trusting.', 'Review tools', admin_url( 'edit.php?post_type=tool' ) );
	}
	if ( post_type_exists( 'tdt_aff_lead' ) && (int) $s['aff_scout']['to_verify'] ) {
		$todo[] = array( 'low', $plural( $s['aff_scout']['to_verify'], 'affiliate programme', 'affiliate programmes' ) . ' found for you to check', 'Signing up is how tool pages start earning.', 'Check', admin_url( 'edit.php?post_type=tdt_aff_lead' ) );
	}
	$ti_draft = (int) ( $s['tdt_trend']['draft'] ?? 0 );
	if ( $ti_draft ) {
		$todo[] = array( 'low', $plural( $ti_draft, 'inspiration image is', 'inspiration images are' ) . ' unfinished drafts', '', 'Finish', admin_url( 'edit.php?post_type=tdt_trend&post_status=draft' ) );
	}
	/* Paying customers waiting on you (paid listings to finish, change
	   requests, placements that could not go live, sponsored drafts) come
	   from the Customers & premium snippet. Then urgent first; PHP 8's sort
	   is stable, so each tone keeps the order above. */
	if ( function_exists( 'tdt_prem_todo' ) ) {
		foreach ( tdt_prem_todo() as $row ) { $todo[] = $row; }
		$rank = array( 'urgent' => 0, 'normal' => 1, 'low' => 2 );
		usort( $todo, function ( $x, $y ) use ( $rank ) { return ( $rank[ $x[0] ] ?? 1 ) <=> ( $rank[ $y[0] ] ?? 1 ); } );
	}
	$urgent_n = count( array_filter( $todo, function ( $t ) { return 'urgent' === $t[0]; } ) );

	$updated_ago = $s['generated_at'] ? human_time_diff( strtotime( $s['generated_at'] ), current_time( 'timestamp' ) ) . ' ago' : '';
	?>
	<div class="wrap tdt-dash">
	<?php
	/* Result notice from a Tool Suggestions action taken on this page. */
	$sg_msgs = array(
		'approved'   => 'Suggestion approved — the paid-listing email was sent. Nothing was published.',
		'rejected'   => 'Suggestion rejected — the reason email was sent.',
		'ai_checked' => 'AI check done — the score is shown in the suggestions block below. Nothing was decided or emailed.',
		'ran'        => 'AI review run finished — see the suggestions block below.',
		'dry_ran'    => 'Dry run finished — test mail only, nothing was decided.',
		'error'      => 'That suggestion could not be decided (already decided?) — nothing was emailed.',
	);
	$sg_notice = sanitize_key( $_GET['tdt_sg_notice'] ?? '' );
	if ( isset( $sg_msgs[ $sg_notice ] ) ) {
		echo '<div class="notice ' . ( 'error' === $sg_notice ? 'notice-error' : 'notice-success' ) . ' is-dismissible" style="margin:12px 0"><p>' . esc_html( $sg_msgs[ $sg_notice ] ) . '</p></div>';
	}
	?>

	<style>
	*,*::before,*::after{box-sizing:border-box}
	/* Calm palette on purpose: colour is reserved for "this needs you". */
	.tdt-dash{max-width:1180px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",sans-serif;color:#1f2937;
		--tdt-blue:#3b5bcc;--tdt-blue-light:#eef1fb;--tdt-green:#2f7d5b;--tdt-amber:#b26a1d;--tdt-red:#b54242;
		--tdt-text:#1f2937;--tdt-text-sec:#4b5563;--tdt-muted:#8a94a3;--tdt-light:#8a94a3;--tdt-border:#e5e7eb;--tdt-bg:#f7f7f5;
		--tdt-card-bg:#fff;--tdt-radius:12px;--tdt-radius-sm:8px}
	.tdt-dash a{color:var(--tdt-blue)}
	.tdt-dash .screen-reader-text{position:absolute;left:-9999px}

	/* --- Header --- */
	.tdt-dash .tdt-top{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin:6px 0 18px}
	.tdt-dash .tdt-top h1{margin:0;padding:0;font-size:24px;font-weight:650;letter-spacing:-.01em;color:var(--tdt-text)}
	.tdt-dash .tdt-top__sub{flex-basis:100%;margin:-6px 0 0;color:var(--tdt-text-sec);font-size:14px}
	.tdt-dash .tdt-top__btns{margin-left:auto;display:flex;flex-wrap:wrap;gap:8px}
	.tdt-dash .tdt-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:var(--tdt-radius-sm);font-size:13px;font-weight:550;
		text-decoration:none;border:1px solid var(--tdt-border);background:#fff;color:var(--tdt-text);line-height:1.3;white-space:nowrap;cursor:pointer}
	.tdt-dash .tdt-btn:hover{border-color:var(--tdt-blue);color:var(--tdt-blue)}
	.tdt-dash .tdt-btn--primary{background:var(--tdt-blue);border-color:var(--tdt-blue);color:#fff}
	.tdt-dash .tdt-btn--primary:hover{background:#2f4bb0;color:#fff}

	/* --- Finder --- */
	.tdt-dash .tdt-find{position:relative;margin:0 0 26px}
	.tdt-dash .tdt-find input{width:100%;font-size:17px;padding:14px 16px 14px 46px;border:1px solid #d1d5db;border-radius:var(--tdt-radius);background:#fff;
		box-shadow:0 1px 2px rgba(0,0,0,.04)}
	.tdt-dash .tdt-find input:focus{border-color:var(--tdt-blue);box-shadow:0 0 0 3px rgba(59,91,204,.15);outline:none}
	.tdt-dash .tdt-find__icon{position:absolute;left:16px;top:16px;color:var(--tdt-muted);pointer-events:none}
	.tdt-dash .tdt-find__hint{margin:6px 2px 0;font-size:12px;color:var(--tdt-muted)}
	.tdt-dash .tdt-find__none{display:none;margin:10px 0 0;padding:12px 14px;border-radius:var(--tdt-radius-sm);background:#fff;border:1px dashed var(--tdt-border);color:var(--tdt-text-sec)}

	/* --- Section headings --- */
	.tdt-dash h2.tdt-sec{margin:28px 0 12px;font-size:16px;font-weight:650;color:var(--tdt-text)}
	.tdt-dash h2.tdt-sec small{font-weight:400;color:var(--tdt-muted);font-size:13px;margin-left:6px}

	/* --- To do --- */
	.tdt-dash .tdt-todo{list-style:none;margin:0;padding:0;background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius);overflow:hidden}
	.tdt-dash .tdt-todo li{display:flex;align-items:center;gap:14px;padding:14px 16px;margin:0;border-top:1px solid var(--tdt-border)}
	.tdt-dash .tdt-todo li:first-child{border-top:0}
	.tdt-dash .tdt-todo__dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;background:#cbd5e1}
	.tdt-dash .tdt-todo li.is-urgent .tdt-todo__dot{background:var(--tdt-amber)}
	.tdt-dash .tdt-todo li.is-normal .tdt-todo__dot{background:var(--tdt-blue)}
	.tdt-dash .tdt-todo__t{font-size:14px;font-weight:600;color:var(--tdt-text)}
	.tdt-dash .tdt-todo__d{display:block;font-size:13px;color:var(--tdt-text-sec);font-weight:400;margin-top:2px}
	.tdt-dash .tdt-todo .tdt-btn{margin-left:auto}
	.tdt-dash .tdt-todo--clear li{color:var(--tdt-green);font-weight:600}
	.tdt-dash .tdt-todo--clear .tdt-todo__dot{background:var(--tdt-green)}

	/* --- Decisions --- */
	.tdt-dash .tdt-decide{margin-top:12px;background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius);padding:6px 16px}
	.tdt-dash .tdt-decide table{width:100%;border-collapse:collapse;font-size:13px}
	.tdt-dash .tdt-decide td{padding:10px 0;border-top:1px solid var(--tdt-border);vertical-align:middle}
	.tdt-dash .tdt-decide tr:first-child td{border-top:0}
	.tdt-dash .tdt-decide td:last-child{text-align:right;white-space:nowrap}
	.tdt-dash .tdt-decide td:last-child a{margin-left:10px}

	/* --- Maker requests (snippet 438) --- */
	.tdt-dash .tdt-mkreq__title{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;padding:12px 0 0}
	.tdt-dash .tdt-mkreq__title strong{font-size:13.5px;font-weight:650;color:var(--tdt-text)}
	.tdt-dash .tdt-mkreq__title a{margin-left:auto;font-size:12px}
	.tdt-dash .tdt-mkreq__count{font-size:12px;color:var(--tdt-muted)}
	.tdt-dash .tdt-mkreq__sub{margin:2px 0 4px;font-size:12px;color:var(--tdt-text-sec)}
	.tdt-dash .tdt-mkreq__row{padding:12px 0 14px;border-top:1px solid var(--tdt-border)}
	.tdt-dash .tdt-mkreq__hd{margin:0 0 4px;font-size:13px;color:var(--tdt-text)}
	.tdt-dash .tdt-mkreq__meta{margin:0 0 8px;font-size:12px;color:var(--tdt-text-sec)}
	.tdt-dash .tdt-mkreq__flag{color:var(--tdt-amber);font-weight:600}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table{width:100%;max-width:100%;table-layout:fixed;border-collapse:collapse;font-size:13px;margin:8px 0 2px}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table th,
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table td{padding:8px 18px 8px 0;text-align:left;vertical-align:top;white-space:pre-wrap;word-break:break-word;overflow-wrap:anywhere;line-height:1.55;color:var(--tdt-text)}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table th:first-child,
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table td:first-child{width:24%;padding-right:20px}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table tbody th{border-top:1px solid var(--tdt-border);font-weight:600}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table tbody td{border-top:1px solid var(--tdt-border)}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table td:nth-child(2){color:var(--tdt-text-sec)}
	.tdt-dash .tdt-mkreq table.tdt-mkreq__table thead th{padding:0 18px 6px 0;font-size:11px;text-transform:uppercase;letter-spacing:.05em;font-weight:600;color:var(--tdt-muted);border-bottom:1px solid var(--tdt-border)}
	.tdt-dash .tdt-mkreq__grp{display:block;font-size:10.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--tdt-muted)}
	.tdt-dash .tdt-mkreq__stale{color:var(--tdt-red);font-weight:600}
	.tdt-dash .tdt-mkreq__note{margin:6px 0 0;font-size:12px;color:var(--tdt-text-sec)}
	.tdt-dash .tdt-mkreq__acts{margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
	.tdt-dash .tdt-mkreq__acts form{display:inline;margin:0}
	.tdt-dash .tdt-mkreq__open{font-size:12px;margin-left:auto}
	.tdt-dash .tdt-mkreq textarea{width:100%;max-width:100%;font-size:13px;margin-top:4px}
	.tdt-dash .tdt-sugg{scroll-margin-top:65px}

	.tdt-dash .tdt-jump,.tdt-dash .tdt-trend-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
	.tdt-dash .tdt-jump{margin:16px 0}
	.tdt-dash .tdt-trend-queue{margin:20px 0;background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius);padding:16px;scroll-margin-top:65px}
	.tdt-dash .tdt-trend-queue h2{margin:0 0 12px;font-size:19px}
	.tdt-dash .tdt-trend-count{display:inline-block;margin-left:6px;padding:3px 8px;border-radius:20px;background:#eef2ff;color:#263c8d;font-size:12px;vertical-align:middle}
	.tdt-dash .tdt-trend-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,410px),1fr));gap:12px;margin:12px 0 0}
	.tdt-dash .tdt-trend-entry{display:flex;flex-wrap:wrap;gap:12px;padding:12px;border:1px solid var(--tdt-border);border-radius:8px;margin:0}
	.tdt-dash .tdt-trend-image{width:112px;aspect-ratio:4/3;align-self:start;display:grid;place-items:center;overflow:hidden;border-radius:5px;background:#f1f3f5}
	.tdt-dash .tdt-trend-image img{width:100%;height:100%;object-fit:contain}
	.tdt-dash .tdt-trend-details{flex:1 1 190px;overflow-wrap:anywhere}
	.tdt-dash .tdt-trend-details h3,.tdt-dash .tdt-trend-details p{margin:0 0 8px}

	/* --- Edit your site (task groups) --- */
	.tdt-dash .tdt-groups{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:14px}
	.tdt-dash .tdt-group{background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius);padding:14px 16px 10px}
	.tdt-dash .tdt-group h3{margin:0 0 8px;font-size:13px;font-weight:650;color:var(--tdt-text-sec);text-transform:none}
	.tdt-dash .tdt-group ul{margin:0;padding:0;list-style:none}
	.tdt-dash .tdt-group li{margin:0;padding:7px 0;border-top:1px solid #f1f2f4}
	.tdt-dash .tdt-group li:first-child{border-top:0}
	.tdt-dash .tdt-group a{font-size:14px;font-weight:550;text-decoration:none}
	.tdt-dash .tdt-group a:hover{text-decoration:underline}
	.tdt-dash .tdt-group .h{display:block;font-size:12px;color:var(--tdt-muted);margin-top:1px;line-height:1.4}
	.tdt-dash .tdt-group li.is-ask a{color:var(--tdt-text-sec)}
	.tdt-dash .tdt-group li.is-ask .h{color:var(--tdt-amber)}
	.tdt-dash .tdt-groups.is-searching .tdt-group li.is-hit a{background:#fff6d6;border-radius:3px}

	/* --- KPIs --- */
	.tdt-dash .tdt-kpis{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px}
	.tdt-dash .tdt-kpi{background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius);padding:14px 16px;text-decoration:none;color:inherit;display:block}
	.tdt-dash a.tdt-kpi:hover{border-color:var(--tdt-blue)}
	.tdt-dash .tdt-kpi__l{font-size:12px;color:var(--tdt-text-sec);font-weight:550}
	.tdt-dash .tdt-kpi__n{display:block;font-size:26px;font-weight:650;line-height:1.15;margin:4px 0 2px;color:var(--tdt-text);letter-spacing:-.01em}
	.tdt-dash .tdt-kpi__s{font-size:12px;color:var(--tdt-muted)}

	/* --- Folded detail --- */
	.tdt-dash details.tdt-more{margin-top:16px;background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius)}
	.tdt-dash details.tdt-more>summary{cursor:pointer;padding:14px 16px;font-size:14px;font-weight:600;list-style:none;display:flex;align-items:center;gap:8px}
	.tdt-dash details.tdt-more>summary::-webkit-details-marker{display:none}
	.tdt-dash details.tdt-more>summary::before{content:'▸';color:var(--tdt-muted);transition:transform .15s}
	.tdt-dash details.tdt-more[open]>summary::before{transform:rotate(90deg)}
	.tdt-dash details.tdt-more>summary small{font-weight:400;color:var(--tdt-muted)}
	.tdt-dash details.tdt-more>.tdt-more__in{padding:0 16px 16px}
	.tdt-dash .tdt-foot{margin:18px 2px 0;font-size:12px;color:var(--tdt-muted)}

	/* --- Detail cards (unchanged look, quieter) --- */
	.tdt-dash h4.tdt-sub{margin:18px 0 10px;font-size:12px;font-weight:650;color:var(--tdt-muted);text-transform:uppercase;letter-spacing:.05em}
	.tdt-dash .tdt-grid{display:grid;grid-template-columns:repeat(3,1fr);grid-auto-flow:dense;gap:12px;align-items:start}
	.tdt-dash .tdt-card--2col{grid-column:span 2}
	.tdt-dash .tdt-card--3col{grid-column:1/-1}
	.tdt-dash .tdt-card{background:#fff;border:1px solid var(--tdt-border);border-radius:var(--tdt-radius-sm);padding:16px;display:flex;flex-direction:column}
	.tdt-dash .tdt-card--act{border-left:3px solid var(--tdt-blue)}
	.tdt-dash .tdt-card--warn{border-left:3px solid var(--tdt-amber)}
	.tdt-dash .tdt-card__body{flex:1}
	.tdt-dash .tdt-card__hd{margin-bottom:12px}
	.tdt-dash .tdt-card h3{margin:0;font-size:13px;font-weight:600;color:var(--tdt-text)}
	.tdt-dash .tdt-card__foot{margin-top:12px;padding-top:10px;border-top:1px solid var(--tdt-border);font-size:12px}
	.tdt-dash .tdt-card__foot a{text-decoration:none;font-weight:500}
	.tdt-dash .tdt-card__foot a + a{margin-left:12px}
	.tdt-dash .tdt-stats{display:flex;flex-wrap:wrap;gap:12px 22px}
	.tdt-dash .tdt-stat{display:flex;flex-direction:column}
	.tdt-dash .tdt-stat__n{font-size:22px;font-weight:650;line-height:1.1;color:var(--tdt-text)}
	.tdt-dash .tdt-stat__l{font-size:11px;color:var(--tdt-muted);margin-top:2px}
	.tdt-dash .tdt-stat.is-warn .tdt-stat__n{color:var(--tdt-amber)}
	.tdt-dash .tdt-stat.is-bad .tdt-stat__n{color:var(--tdt-red)}
	.tdt-dash .tdt-stat.is-good .tdt-stat__n{color:var(--tdt-green)}
	.tdt-dash .tdt-stats--split{padding-top:10px;margin-top:10px;border-top:1px solid var(--tdt-border)}
	.tdt-dash .tdt-note{margin-top:10px;padding:8px 10px;background:var(--tdt-bg);border-radius:6px;font-size:12px;line-height:1.5;color:var(--tdt-text-sec)}
	.tdt-dash table.tdt-mini{width:100%;font-size:13px;border-collapse:collapse}
	.tdt-dash table.tdt-mini td,.tdt-dash table.tdt-mini th{padding:6px 0;border-bottom:1px solid var(--tdt-border);text-align:left}
	.tdt-dash table.tdt-mini tr:last-child td{border-bottom:none}
	.tdt-dash table.tdt-mini td:last-child{text-align:right;color:var(--tdt-muted);white-space:nowrap}
	.tdt-dash .tdt-feed{font-size:13px;line-height:1.4;margin:0;padding:0}
	.tdt-dash .tdt-feed li{list-style:none;padding:6px 0;margin:0;display:flex;align-items:baseline;gap:8px;border-top:1px solid #f1f2f4}
	.tdt-dash .tdt-feed li:first-child{border-top:0}
	.tdt-dash .tdt-feed .w{min-width:86px;font-size:11px;font-weight:600;color:var(--tdt-muted);flex-shrink:0}
	.tdt-dash .tdt-feed a{color:var(--tdt-text);text-decoration:none}
	.tdt-dash .tdt-feed a:hover{color:var(--tdt-blue);text-decoration:underline}
	.tdt-dash .tdt-ok{color:var(--tdt-green);font-size:13px;font-weight:600;margin:8px 0 0}
	.tdt-dash .is-busy{opacity:.55;pointer-events:none}
	.tdt-dash .tdt-busy-note{margin:6px 0 0;font-size:12px;color:var(--tdt-amber);font-style:italic}

	@media (max-width:1000px){
		.tdt-dash .tdt-grid{grid-template-columns:repeat(2,1fr)}
	}
	@media (max-width:782px){
		.tdt-dash .tdt-grid{grid-template-columns:1fr}
		.tdt-dash .tdt-card--2col,.tdt-dash .tdt-card--3col{grid-column:1}
		.tdt-dash .tdt-top__btns{margin-left:0}
		.tdt-dash .tdt-todo li{flex-wrap:wrap}
		.tdt-dash .tdt-todo .tdt-btn{margin-left:24px}
	}
	</style>

	<div class="tdt-top">
		<h1>Your site today</h1>
		<div class="tdt-top__btns">
			<a class="tdt-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">View site ↗</a>
			<a class="tdt-btn" href="<?php echo esc_url( $purge ); ?>" data-busy="Updating…" title="Saved an edit but visitors still see the old page? This fixes it.">Show my changes to visitors</a>
			<a class="tdt-btn tdt-btn--primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=tool' ) ); ?>">+ Add a tool</a>
		</div>
		<p class="tdt-top__sub">
			<?php if ( $urgent_n ) : ?>
				<strong><?php echo (int) $urgent_n; ?></strong> <?php echo 1 === $urgent_n ? 'thing needs' : 'things need'; ?> you today.
			<?php elseif ( $todo ) : ?>
				Nothing urgent. <?php echo count( $todo ); ?> small <?php echo 1 === count( $todo ) ? 'job' : 'jobs'; ?> when you have time.
			<?php else : ?>
				All clear — nothing needs you today.
			<?php endif; ?>
			<?php echo (int) $s['tool']['publish']; ?> tools live · <?php echo (int) $future; ?> posts scheduled.
		</p>
	</div>
	<?php /* WordPress moves admin notices to just after this marker; without it they land inside the header row. */ ?>
	<hr class="wp-header-end" style="display:none">

	<div class="tdt-find">
		<label for="tdt-find-input" class="screen-reader-text">What do you want to do?</label>
		<svg class="tdt-find__icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
		<input id="tdt-find-input" type="search" autocomplete="off" aria-controls="tdt-groups" aria-describedby="tdt-find-hint" placeholder="Find a task, e.g. sponsor price">
		<p class="tdt-find__hint" id="tdt-find-hint"><kbd>/</kbd> to search · <kbd>Enter</kbd> to select the first result · <kbd>Esc</kbd> to clear</p>
		<p class="tdt-find__hint" id="tdt-find-count" role="status"></p>
		<p class="tdt-find__none" id="tdt-find-none">Nothing matches those words. Try a simpler word (e.g. “price”, “menu”, “email”), or open the <a href="https://app.notion.com/p/3b7c84d8df1e8196b68ce6861ed410da" target="_blank" rel="noopener">Site Manual ↗</a>.</p>
	</div>

	<div id="tdt-home-sections">
	<nav class="tdt-jump" aria-label="Dashboard sections">
		<a class="tdt-btn" href="#tdt-to-do">To do</a>
		<?php if ( $trend_queue ) : ?>
			<a class="tdt-btn tdt-btn--primary" href="#tdt-trend-queue">Trend submissions<?php echo $pend_ti ? ' (' . (int) $pend_ti . ')' : ''; ?></a>
		<?php endif; ?>
		<?php if ( $sg_pend ) : ?>
			<a class="tdt-btn" href="#tdt-sugg-queue">Tool suggestions (<?php echo (int) $sg_pend; ?>)</a>
		<?php endif; ?>
		<a class="tdt-btn" href="#tdt-edit-head">Edit your site</a>
		<a class="tdt-btn" href="#tdt-numbers">Site performance</a>
	</nav>
	<h2 class="tdt-sec" id="tdt-to-do">To do</h2>
	<?php if ( $todo ) : ?>
		<ul class="tdt-todo">
			<?php foreach ( $todo as $t ) : ?>
				<li class="is-<?php echo esc_attr( $t[0] ); ?>">
					<span class="tdt-todo__dot" aria-hidden="true"></span>
					<span class="tdt-todo__t"><?php echo esc_html( $t[1] ); ?><?php if ( $t[2] ) : ?><span class="tdt-todo__d"><?php echo esc_html( $t[2] ); ?></span><?php endif; ?></span>
					<a class="tdt-btn<?php echo 'urgent' === $t[0] ? ' tdt-btn--primary' : ''; ?>" href="<?php echo esc_url( $t[4] ); ?>"><?php echo esc_html( $t[3] ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<ul class="tdt-todo tdt-todo--clear"><li><span class="tdt-todo__dot"></span> All clear — nothing is waiting on you.</li></ul>
	<?php endif; ?>

	<?php
	if ( $trend_queue ) {
		tdt_dash_trend_queue( $trend_queue, $trend_submissions_url );
	}

	/* Approve / deny straight from here for the oldest pending submissions. */
	if ( $pending && current_user_can( 'manage_options' ) && post_type_exists( 'tdt_submission' ) ) {
		$rows = get_posts( array(
			'post_type' => 'tdt_submission', 'post_status' => 'publish', 'posts_per_page' => 5,
			'meta_key' => '_tdt_sub_state', 'meta_value' => 'pending', 'orderby' => 'date', 'order' => 'ASC',
			'meta_query' => $trend_queue ? array(
				'relation' => 'OR',
				array( 'key' => '_tdt_sub_kind', 'value' => 'trend_image', 'compare' => '!=' ),
				array( 'key' => '_tdt_sub_kind', 'compare' => 'NOT EXISTS' ),
			) : array(),
		) );
		if ( $rows ) {
			echo '<div class="tdt-decide"><table><tbody>';
			foreach ( $rows as $p ) {
				$raw_k = (string) get_post_meta( $p->ID, '_tdt_sub_kind', true );
				$kind  = 'prompt' === $raw_k ? 'Prompt' : ( 'trend_image' === $raw_k ? 'Inspiration image' : 'Tool' );
				$flags = (string) get_post_meta( $p->ID, '_tdt_sub_flags', true );
				echo '<tr><td><a href="' . esc_url( (string) get_edit_post_link( $p->ID, 'raw' ) ) . '"><strong>' . esc_html( wp_trim_words( $p->post_title, 8, '…' ) ) . '</strong></a>'
					. '<br><span style="color:var(--tdt-muted);font-size:12px">' . esc_html( $kind ) . ' · sent ' . esc_html( human_time_diff( (int) get_post_time( 'U', true, $p ) ) ) . ' ago'
					. ( $flags ? ' · <span style="color:var(--tdt-amber)">' . esc_html( $flags ) . '</span>' : '' )
					. '</span></td><td>'
					. ( function_exists( 'tdt_sub_action_links' ) ? tdt_sub_action_links( $p->ID, 'pending' ) : '' )
					. '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
	}

	/* Tool suggestions (snippet 568) — approve emails the paid-form link,
	   reject emails the reason, without leaving the dashboard. */
	echo tdt_dash_sugg_block(); // phpcs:ignore -- built and escaped in tdt_dash_sugg_block().

	/* Maker field-change proposals, replies and claims (snippet 438) —
	   approve or deny without leaving the dashboard. */
	echo tdt_dash_mkreq_block( $mk ); // phpcs:ignore -- built and escaped in tdt_dash_mkreq_block().
	?>
	</div>

	<h2 class="tdt-sec" id="tdt-edit-head">Edit your site <small>everything you can change, in one place</small></h2>
	<div class="tdt-groups" id="tdt-groups">
		<?php foreach ( tdt_dash_tasks() as $group => $items ) : ?>
			<div class="tdt-group">
				<h3><?php echo wp_kses_post( $group ); ?></h3>
				<ul>
					<?php foreach ( $items as $it ) :
						$ask   = ! empty( $it[4] );
						$ext   = 0 !== strpos( $it[1], admin_url() ) && false === strpos( $it[1], 'admin-post.php' );
						$words = strtolower( wp_strip_all_tags( html_entity_decode( $it[0] . ' ' . $it[2] . ' ' . $it[3] . ' ' . $group, ENT_QUOTES, 'UTF-8' ) ) );
						?>
						<li class="tdt-find-item<?php echo $ask ? ' is-ask' : ''; ?>" data-k="<?php echo esc_attr( $words ); ?>">
							<a href="<?php echo esc_url( $it[1] ); ?>"<?php echo $ext ? ' target="_blank" rel="noopener"' : ''; ?><?php echo false !== strpos( $it[1], 'tdt_dash_purge' ) ? ' data-busy="Updating…"' : ''; ?>><?php echo wp_kses_post( $it[0] ); ?><?php echo $ext ? ' ↗' : ''; ?></a>
							<?php if ( $it[3] ) : ?><span class="h"><?php echo esc_html( $it[3] ); ?></span><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>

	<div id="tdt-numbers">
	<h2 class="tdt-sec">How the site is doing <small>updated <?php echo esc_html( $updated_ago ); ?> · <a href="<?php echo esc_url( $refresh ); ?>" data-busy="Refreshing…">refresh</a></small></h2>
	<div class="tdt-kpis">
		<?php
		$kpi = function ( $label, $n, $sub, $url = '' ) {
			$tag = $url ? 'a href="' . esc_url( $url ) . '"' : 'div';
			echo '<' . $tag . ' class="tdt-kpi"><span class="tdt-kpi__l">' . esc_html( $label ) . '</span><span class="tdt-kpi__n">' . esc_html( (string) $n ) . '</span><span class="tdt-kpi__s">' . esc_html( $sub ) . '</span></' . ( $url ? 'a' : 'div' ) . '>';
		};
		if ( null !== $s['visitors_7d'] ) {
			$kpi( 'Visitors this week', number_format_i18n( (int) $s['visitors_7d'] ), number_format_i18n( (int) $s['visitors_30d'] ) . ' in the last 30 days', admin_url( 'admin.php?page=tdt-visitors' ) );
		}
		$kpi( 'Newsletter subscribers', (int) $s['subscribers'], '+' . (int) $s['subs_30d'] . ' this month', admin_url( 'edit.php?post_type=tdt_subscriber' ) );
		$roles = array();
		foreach ( (array) ( $s['users_by_role'] ?? array() ) as $role => $n ) { $roles[] = number_format_i18n( $n ) . ' ' . $role; }
		$kpi( 'Users', number_format_i18n( (int) $s['users'] ), $roles ? implode( ' · ', array_slice( $roles, 0, 3 ) ) : 'accounts on this site', admin_url( 'users.php' ) );
		// ?? 0 because the dashboard can render from a stats cache written by an
		// older version of this file, which had no ia_pending key at all.
		$ia_waiting = (int) ( $s['ia_pending'] ?? 0 );
		$kpi(
			$ia_waiting ? 'Listing changes waiting' : 'Listing changes',
			number_format_i18n( $ia_waiting ),
			$ia_waiting ? 'buyers asking to update their tool page — approve or deny' : 'nothing waiting for you',
			admin_url( 'edit.php?post_type=tdt_submission&page=tdt-ia-changes' )
		);
		if ( $mk_changes ) {
			$kpi( 'Maker requests waiting', number_format_i18n( count( $mk_changes ) ),
				'makers asking to correct their listing — review on this page', '#tdt-mk-reqs' );
		}
		if ( $sg_pend ) {
			$kpi( 'Tool suggestions waiting', number_format_i18n( $sg_pend ),
				'free /suggest-tool/ leads — decide on this page, or the 5-day AI review sweeps them', '#tdt-sugg-queue' );
		}
		$kpi( 'Clicks to tools', (int) ( $s['clicks30']['total'] ?? 0 ), 'visitors sent to a tool’s site, 30 days' );
		$kpi( 'Money this month', '€' . number_format( (float) $s['revenue_month'], 2 ), '€' . number_format( (float) $s['revenue_total'], 2 ) . ' logged in total (outside Stripe)', admin_url( 'admin.php?page=tdt-revenue' ) );
		if ( function_exists( 'tdt_prem_counts' ) ) {
			$pc = tdt_prem_counts();
			$kpi( 'Paying customers', (int) $pc['active'], (int) $pc['customers'] . ' have ever paid' . ( 'test' === $pc['mode'] ? ' · Stripe in test mode' : '' ), admin_url( 'admin.php?page=tdt-premium&tab=customers' ) );
		}
		$kpi( 'Tools that can earn', $aff . ' of ' . (int) $s['tool']['publish'], 'have an affiliate link', admin_url( 'edit.php?post_type=tool&page=tdt-affiliate' ) );
		$kpi( 'Blog posts scheduled', $future, $s['next_post'] ? 'next goes live ' . $s['next_post'] : 'nothing queued', admin_url( 'edit.php?post_status=future&post_type=post' ) );
		?>
	</div>

	<?php
	/* ===================== More detail (folded) ===================== */
	?>
	<details class="tdt-more" id="tdt-more-detail">
		<summary>More detail <small>— activity, money, search, automations and site health</small></summary>
		<div class="tdt-more__in">

	<h4 class="tdt-sub">Recent activity</h4>
	<div class="tdt-grid">
	<?php
	$body = '<ul class="tdt-feed">';
	if ( empty( $s['recent'] ) ) {
		$body .= '<li style="color:var(--tdt-light)">Nothing yet.</li>';
	} else {
		foreach ( (array) $s['recent'] as $r ) {
			$title = esc_html( wp_trim_words( $r['title'], 9, '…' ) );
			$body .= '<li><span class="w">' . esc_html( $r['what'] ) . '</span> '
				. ( $r['url'] ? '<a href="' . esc_url( $r['url'] ) . '">' . $title . '</a>' : $title )
				. ' <span style="color:var(--tdt-light);font-size:11px;margin-left:auto;white-space:nowrap">' . esc_html( human_time_diff( $r['when'] ) ) . ' ago</span></li>';
		}
	}
	$body .= '</ul>';
	tdt_dash_card( 'What changed lately', $body, '', '', '2col' );

	if ( post_type_exists( 'tdt_adv_inquiry' ) ) {
		$adv = $s['adv'];
		$body  = '<div class="tdt-stats">';
		$body .= tdt_dash_stat( (int) $adv['new'], 'new', ! empty( $adv['new'] ) ? 'warn' : 'good' );
		$body .= tdt_dash_stat( (int) $adv['contacted'], 'contacted' );
		$body .= tdt_dash_stat( (int) $adv['total'], 'total' );
		$body .= '</div>';
		$latest = get_posts( array( 'post_type' => 'tdt_adv_inquiry', 'post_status' => 'publish', 'posts_per_page' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
		if ( $latest ) {
			$body .= '<table class="tdt-mini" style="margin-top:12px"><tbody>';
			foreach ( $latest as $p ) {
				$st = (string) get_post_meta( $p->ID, '_tdt_adv_state', true ) ?: 'new';
				$body .= '<tr><td><a href="' . esc_url( (string) get_edit_post_link( $p->ID, 'raw' ) ) . '">' . esc_html( wp_trim_words( $p->post_title, 6, '…' ) ) . '</a>'
					. '<br><span style="color:var(--tdt-muted);font-size:11px">' . esc_html( human_time_diff( (int) get_post_time( 'U', true, $p ) ) ) . ' ago · ' . esc_html( $st ) . '</span></td><td></td></tr>';
			}
			$body .= '</tbody></table>';
		} else {
			$body .= '<div class="tdt-note">No inquiries yet. New ones from /advertise/ land here instantly, even if the email fails.</div>';
		}
		tdt_dash_card( 'Advertiser inquiries', $body, '<a href="' . esc_url( $adv_url ) . '">All inquiries</a><a href="' . esc_url( home_url( '/advertise/' ) ) . '" target="_blank" rel="noopener">View page ↗</a>', ! empty( $adv['new'] ) ? 'act' : '' );
	}
	?>
	</div>

	<h4 class="tdt-sub">Money</h4>
	<div class="tdt-grid">
	<?php
	$body  = '<div class="tdt-stats">';
	$body .= tdt_dash_stat( $aff . ' / ' . (int) $s['tool']['publish'], 'tools with an affiliate link', $aff ? 'good' : 'bad' );
	$body .= tdt_dash_stat( (int) $s['tools_with_discount'], 'discount codes' );
	$body .= '</div>';
	if ( $aff < 5 ) {
		$body .= '<div class="tdt-note">Affiliate sign-ups are what stands between the site and its first income. Most programmes approve automatically.</div>';
	}
	$scout_foot = '<a href="' . esc_url( admin_url( 'edit.php?post_type=tool&page=tdt-affiliate' ) ) . '">Affiliate links</a>';
	if ( post_type_exists( 'tdt_aff_lead' ) ) {
		$sc = $s['aff_scout'];
		$body .= '<div class="tdt-note"><strong>Found by AI:</strong> ' . (int) $sc['to_verify'] . ' programme' . ( 1 === (int) $sc['to_verify'] ? '' : 's' ) . ' to check, '
			. (int) $sc['remaining'] . ' tool' . ( 1 === (int) $sc['remaining'] ? '' : 's' ) . ' not searched yet.</div>';
		$scout_foot .= '<a href="' . esc_url( admin_url( 'edit.php?post_type=tdt_aff_lead' ) ) . '">Check programmes</a>';
	}
	tdt_dash_card( 'Affiliate income', $body, $scout_foot, $aff < 5 ? 'warn' : '', '2col' );

	$c30 = (int) ( $s['clicks30']['total'] ?? 0 );
	$o_today = (int) ( $s['out_today'] ?? 0 );
	$o7  = (int) ( $s['out7'] ?? 0 );
	$body  = '<div class="tdt-stats">';
	$body .= tdt_dash_stat( $o_today, 'outbound today', $o_today ? 'good' : '' );
	$body .= tdt_dash_stat( $o7, 'outbound, 7 days', $o7 ? 'good' : '' );
	$body .= tdt_dash_stat( $c30, 'referral clicks, 30 days', $c30 ? 'good' : '' );
	$body .= tdt_dash_stat( (int) $s['clicks7'], 'referral, 7 days' );
	$body .= tdt_dash_stat( '€' . number_format( (float) $s['ad_proj'], 2 ), 'ad estimate' );
	$body .= '</div>';
	$body .= '<div class="tdt-note">Outbound = any click that left the site, counted in the browser without cookies. Referral = the monetised subset of those.</div>';
	if ( ! empty( $s['out30']['by_host'] ) ) {
		$body .= '<div class="tdt-note" style="margin-top:12px"><b>Where they went, 30 days</b></div>';
		$body .= '<table class="tdt-mini" style="margin-top:6px"><tbody>';
		$i = 0;
		foreach ( (array) $s['out30']['by_host'] as $host => $n ) {
			if ( $i++ >= 4 ) { break; }
			$body .= '<tr><td>' . esc_html( $host ) . '</td><td>' . (int) $n . '</td></tr>';
		}
		$body .= '</tbody></table>';
	}
	$src_by = (array) ( $s['out_src30']['by_source'] ?? array() );
	if ( ! empty( $src_by ) ) {
		$since = (string) ( $s['out_src30']['since'] ?? '' );
		$body .= '<div class="tdt-note" style="margin-top:12px"><b>Where they came from, 30 days</b>'
			. ( $since ? ' <small>(source tracking since ' . esc_html( $since ) . ')</small>' : '' ) . '</div>';
		$body .= '<table class="tdt-mini" style="margin-top:6px"><tbody>';
		$i = 0;
		foreach ( $src_by as $sname => $n ) {
			if ( $i++ >= 5 ) { break; }
			$body .= '<tr><td>' . esc_html( $sname ) . '</td><td>' . (int) $n . '</td></tr>';
		}
		$body .= '</tbody></table>';
	}
	if ( ! empty( $s['clicks30']['by_host'] ) ) {
		$body .= '<div class="tdt-note" style="margin-top:12px"><b>Referral (monetised) links, 30 days</b></div>';
		$body .= '<table class="tdt-mini" style="margin-top:6px"><tbody>';
		$i = 0;
		foreach ( (array) $s['clicks30']['by_host'] as $host => $n ) {
			if ( $i++ >= 4 ) { break; }
			$body .= '<tr><td>' . esc_html( $host ) . '</td><td>' . (int) $n . '</td></tr>';
		}
		$body .= '</tbody></table>';
	}
	$av = (array) $s['ad_views30'];
	$body .= '<div class="tdt-note">The ad estimate is a guess, not earnings: ' . (int) $av['consented'] . ' ad views from visitors who accepted cookies × €' . number_format( (float) $s['ad_rpm'], 2 ) . ' per 1,000 views.</div>';
	tdt_dash_card( 'Clicks to tools', $body, '<a href="' . esc_url( admin_url( 'admin.php?page=tdt-revenue' ) ) . '">Record a payment</a>' );
	?>
	</div>

	<h4 class="tdt-sub">Visitors &amp; search</h4>
	<div class="tdt-grid">
	<?php
	$body  = '<div class="tdt-stats">';
	$body .= tdt_dash_stat( $s['subscribers'], 'subscribers' );
	$body .= tdt_dash_stat( '+' . $s['subs_30d'], 'new, 30 days', $s['subs_30d'] ? 'good' : '' );
	$body .= '</div>';
	if ( null === $s['visitors_today'] ) {
		$body .= '<div class="tdt-note">Visitor numbers need the WP Statistics plugin.</div>';
	} else {
		$body .= '<div class="tdt-stats tdt-stats--split">';
		$body .= tdt_dash_stat( (int) $s['visitors_today'], 'today' );
		$body .= tdt_dash_stat( (int) $s['visitors_7d'], '7 days' );
		$body .= tdt_dash_stat( (int) $s['visitors_30d'], '30 days' );
		$body .= tdt_dash_stat( (int) $s['visitors_365d'], 'year' );
		$body .= '</div>';
	}
	tdt_dash_card( 'Audience', $body,
		'<a href="' . esc_url( admin_url( 'admin.php?page=tdt-visitors' ) ) . '">Visitors in detail</a>'
		. '<a href="https://search.google.com/search-console?resource_id=https://thedesigntools.site/" target="_blank" rel="noopener">Search Console ↗</a>'
	);

	if ( ! empty( $s['conv']['available'] ) ) {
		$conv_on = ! empty( $s['conv']['enabled'] );
		$cc      = (array) ( $s['conv']['counts'] ?? array() );
		$have    = ! empty( $cc['ok'] );
		$labels  = array(
			'tool_output'       => array( 'used our free tools', 'downloaded / copied / exported / printed' ),
			'outbound_click'    => array( 'clicked to a tool', 'affiliate + vendor links' ),
			'newsletter_submit' => array( 'signed up', 'newsletter form sent' ),
		);
		$body = '<div class="tdt-stats">';
		if ( $have ) {
			foreach ( $labels as $ev => $l ) {
				$n = (int) ( $cc['d28'][ $ev ] ?? 0 );
				$body .= tdt_dash_stat( $n, $l[0] . ' (28 days)', $n ? 'good' : '' );
			}
		} else {
			$body .= tdt_dash_stat( $conv_on ? 'On' : 'Paused', 'tracking', $conv_on ? 'good' : 'warn' );
			$body .= tdt_dash_stat( '—', 'numbers unavailable', 'warn' );
		}
		$body .= '</div>';
		if ( $have ) {
			$body .= '<table class="tdt-mini" style="margin-top:12px"><thead><tr><th>What visitors did</th><th>7d</th><th>28d</th></tr></thead><tbody>';
			foreach ( $labels as $ev => $l ) {
				$body .= '<tr><td>' . esc_html( $l[1] ) . '</td><td>' . (int) ( $cc['d7'][ $ev ] ?? 0 ) . '</td><td>' . (int) ( $cc['d28'][ $ev ] ?? 0 ) . '</td></tr>';
			}
			$body .= '</tbody></table>';
			$when  = ! empty( $cc['at'] ) ? human_time_diff( (int) $cc['at'] ) . ' ago' : '';
			$body .= '<div class="tdt-note">From Google Analytics, checked ' . esc_html( $when ) . '. Only visitors who accepted cookies are counted, and Google is about a day behind.</div>';
		} else {
			$body .= '<div class="tdt-note">' . esc_html( (string) ( $cc['error'] ?? 'Google Analytics numbers not loaded.' ) ) . ' Tracking still works — only the read-back is missing.</div>';
		}
		$conv_refresh_url = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_conv_refresh' ), 'tdt_conv_refresh' );
		tdt_dash_card( 'What visitors did', $body,
			( $conv_on
				? '<a href="' . esc_url( $conv_off_url ) . '" data-busy="Pausing…">Pause tracking</a>'
				: '<a href="' . esc_url( $conv_on_url ) . '" data-busy="Resuming…">Resume tracking</a>' )
			. '<a href="' . esc_url( $conv_refresh_url ) . '" data-busy="Checking…">Refresh</a>'
			. '<a href="https://analytics.google.com/analytics/web/#/p548116047/reports/intelligenthome" target="_blank" rel="noopener">Analytics ↗</a>',
			$conv_on ? ( $have ? '' : 'warn' ) : 'warn'
		);
	}

	if ( function_exists( 'tdt_seo_summary' ) ) {
		$seo = $s['seo_opp'];
		$opp_url = admin_url( 'options-general.php?page=tdt-content-opportunities' );
		if ( ! empty( $seo['connected'] ) ) {
			$body  = '<div class="tdt-stats">';
			$body .= tdt_dash_stat( (int) $seo['striking'], 'pages close to page 1', $seo['striking'] ? 'good' : '' );
			$body .= tdt_dash_stat( (int) $seo['low_ctr'], 'seen but rarely clicked', $seo['low_ctr'] ? 'warn' : '' );
			$body .= '</div>';
			$body .= '<div class="tdt-note">From Google Search Console' . ( $seo['pulled_at'] ? ', ' . esc_html( $seo['pulled_at'] ) : '' ) . '.</div>';
			tdt_dash_card( 'Search ideas', $body, '<a href="' . esc_url( $opp_url ) . '">Open ideas</a>' );
		} else {
			$body = '<div class="tdt-note">' . esc_html( $seo['reason'] ?: 'Google Search Console is not connected.' ) . '</div>';
			tdt_dash_card( 'Search ideas', $body, '<a href="' . esc_url( $opp_url ) . '">Fix &amp; open</a>', 'warn' );
		}
	}

	if ( ! empty( $s['growth']['available'] ) ) {
		$g = $s['growth'];
		$labels = array( 'seo' => 'SEO fixes', 'links' => 'links added', 'expand' => 'drafts', 'redirect' => 'redirects', 'schema' => 'schema audits', 'indexnow' => 'pings', 'alt' => 'alts' );
		$body  = '<div class="tdt-stats">';
		foreach ( $labels as $f => $l ) {
			$n7 = (int) ( $g['ran'][ $f ]['n'] ?? 0 );
			$body .= tdt_dash_stat( $n7, $l . ', 7d', $n7 ? 'good' : '' );
		}
		$body .= '</div>';
		$body .= '<table class="tdt-mini" style="margin-top:12px"><tbody>'
			. '<tr><td>Waiting on you</td><td>' . (int) $g['waiting'] . '</td></tr>'
			. '<tr><td>Runs on its own</td><td>' . esc_html( (int) ( $g['auto_n'] ?? 0 ) . ' of 6, ' . ( $g['freq_label'] ?? '' ) ) . '</td></tr>'
			. '</tbody></table>';
		if ( empty( $g['gsc_ok'] ) ) {
			$body .= '<div class="tdt-note">Search data unreadable — the SEO fixer waits. Everything else still runs.</div>';
		} else {
			$body .= '<div class="tdt-note">Every change below is logged with before/after and Undo.</div>';
		}
		tdt_dash_card( 'Growth (this week)', $body,
			'<a href="' . esc_url( admin_url( 'admin.php?page=tdt-growth&tab=overview' ) ) . '">Overview</a>'
			. '<a href="' . esc_url( admin_url( 'admin.php?page=tdt-growth&tab=history' ) ) . '">History</a>',
			(int) $g['waiting'] ? 'warn' : ''
		);
	}

	if ( ! empty( $s['coverage'] ) ) {
		$body = '<table class="tdt-mini"><tbody>';
		foreach ( (array) $s['coverage'] as $d ) {
			$body .= '<tr><td>' . esc_html( html_entity_decode( (string) $d['name'], ENT_QUOTES, 'UTF-8' ) )
				. ' <span style="color:var(--tdt-light)">' . (int) $d['tools'] . ' tools</span></td><td>'
				. (int) $d['posts_recent'] . ' posts</td></tr>';
		}
		$body .= '</tbody></table>';
		$body .= '<div class="tdt-note">These disciplines have the fewest blog posts — a new post here helps most.</div>';
		tdt_dash_card( 'Topics that need a blog post', $body );
	}
	?>
	</div>

	<h4 class="tdt-sub">Directory &amp; automations</h4>
	<div class="tdt-grid">
	<?php
	$body  = '<div class="tdt-stats">';
	$body .= tdt_dash_stat( (int) $s['tool']['publish'], 'tools' );
	$body .= tdt_dash_stat( (int) $s['prompt']['publish'], 'prompts' );
	$body .= tdt_dash_stat( (int) $s['post']['publish'], 'posts' );
	$body .= tdt_dash_stat( $future, 'scheduled', $future ? 'good' : 'bad' );
	$body .= '</div>';
	$body .= '<table class="tdt-mini" style="margin-top:12px"><tbody>'
		. '<tr><td>Built by us</td><td>' . (int) $s['tools_in_house'] . '</td></tr>'
		. '<tr><td>Last post published</td><td>' . esc_html( $s['last_post'] ?: '—' ) . '</td></tr>'
		. '<tr><td>Next post goes live</td><td>' . esc_html( $s['next_post'] ?: 'none queued' ) . '</td></tr>'
		. '</tbody></table>';
	tdt_dash_card( 'Everything on the site', $body,
		'<a href="' . esc_url( admin_url( 'edit.php?post_type=tool' ) ) . '">Tools</a>'
		. '<a href="' . esc_url( admin_url( 'edit.php?post_type=prompt' ) ) . '">Prompts</a>'
		. '<a href="' . esc_url( admin_url( 'edit.php' ) ) . '">Posts</a>',
		$future ? '' : 'warn'
	);

	$nd = (int) $s['tools_no_drawbacks'];
	$body  = '<div class="tdt-stats">';
	$body .= tdt_dash_stat( $nd, 'missing drawbacks', $nd ? 'bad' : 'good' );
	$body .= tdt_dash_stat( (int) $s['tools_no_url'], 'missing a website', $s['tools_no_url'] ? 'warn' : 'good' );
	$body .= tdt_dash_stat( (int) $s['tools_stale'], 'not updated in 6 months', $s['tools_stale'] > 50 ? 'warn' : '' );
	$body .= '</div>';
	tdt_dash_card( 'Tool listings to tidy', $body,
		'<a href="' . esc_url( admin_url( 'edit.php?post_type=tool' ) ) . '">Review tools</a>',
		$nd ? 'warn' : ''
	);

	if ( post_type_exists( 'tdt_trend' ) ) {
		$ti_pub  = (int) ( $s['tdt_trend']['publish'] ?? 0 );
		$body  = '<div class="tdt-stats">';
		$body .= tdt_dash_stat( $ti_pub, 'live in the gallery' );
		$body .= tdt_dash_stat( $ti_draft, 'unfinished drafts', $ti_draft ? 'warn' : '' );
		$body .= tdt_dash_stat( $pend_ti, 'waiting for review', $pend_ti ? 'warn' : 'good' );
		$body .= '</div>';
		tdt_dash_card( 'Inspiration gallery', $body,
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=tdt_trend&page=tdt-trend-gallery' ) ) . '">Arrange &amp; edit</a>'
			. '<a href="' . esc_url( home_url( '/inspiration/' ) ) . '" target="_blank" rel="noopener">View ↗</a>'
		);
	}

	if ( ! empty( $s['ap']['available'] ) ) {
		$mix  = (array) $s['ap']['mix'];
		$pub  = (int) ( $mix['published'] ?? 0 );
		$hold = (int) ( $mix['quality_hold'] ?? 0 );
		$body  = '<div class="tdt-stats">';
		$body .= tdt_dash_stat( $pub, 'published', $pub ? 'good' : 'warn' );
		$body .= tdt_dash_stat( $hold, 'held back on quality', $hold ? 'warn' : '' );
		$body .= tdt_dash_stat( (int) ( $mix['failed'] ?? 0 ) + (int) ( $mix['skipped'] ?? 0 ), 'skipped' );
		$body .= '</div>';
		$body .= '<table class="tdt-mini" style="margin-top:12px"><tbody>'
			. '<tr><td>Last run</td><td>' . esc_html( tdt_dash_ap_label( $s['ap']['last'] ) ) . '</td></tr>'
			. '<tr><td>Next run</td><td>' . esc_html( $s['ap']['next'] ?: '—' ) . '</td></tr>'
			. '</tbody></table>';
		$body .= '<div class="tdt-note">Out of the last 20 runs. A post is only published if it passes the quality check.</div>';
		tdt_dash_card( 'Blog autopilot', $body,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=tdt-content-autopilot' ) ) . '">Settings</a>'
			. '<a href="' . esc_url( $nurl ) . '" data-busy="Queueing…">Run now</a>'
		);
	}

	if ( ! empty( $s['jobs']['available'] ) ) {
		$j = $s['jobs'];
		$body  = '<div class="tdt-stats">';
		$body .= tdt_dash_stat( (int) $j['total'], 'jobs live', $j['total'] ? 'good' : 'warn' );
		$body .= '</div>';
		$body .= '<table class="tdt-mini" style="margin-top:12px"><tbody>'
			. '<tr><td>Last update</td><td>' . esc_html( $j['last_run_at'] ?: 'never' ) . '</td></tr>'
			. '<tr><td>Next update</td><td>' . esc_html( $j['next_run'] ?: '—' ) . '</td></tr>'
			. '</tbody></table>';
		$body .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px;display:flex;align-items:flex-end;gap:8px">'
			. '<input type="hidden" name="action" value="tdt_jobs_save_interval">'
			. wp_nonce_field( 'tdt_jobs_save_interval', '_wpnonce', true, false )
			. '<label style="font-size:12px;color:var(--tdt-text-sec);display:block">Look for new jobs every<br>'
			. '<select name="interval_hours" style="min-width:110px;margin-top:3px">';
		foreach ( array( 1 => '1 hour', 2 => '2 hours', 6 => '6 hours', 12 => '12 hours', 24 => '24 hours', 48 => '48 hours', 72 => '72 hours' ) as $val => $label ) {
			$body .= '<option value="' . (int) $val . '"' . selected( (int) $j['interval_hours'], $val, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$body .= '</select></label><button type="submit" class="button">Save</button></form>';
		tdt_dash_card( 'Job board', $body,
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=tdt_job' ) ) . '">All jobs</a>'
			. '<a href="' . esc_url( $jobs_run_url ) . '" data-busy="Updating…" data-busy-note="Checking dozens of job sites — up to a minute.">Update now</a>'
			. '<a href="' . esc_url( home_url( '/jobs/' ) ) . '" target="_blank" rel="noopener">View ↗</a>',
			$j['total'] ? '' : 'warn'
		);
	}

	if ( ! empty( $s['lh']['available'] ) ) {
		$lh = $s['lh'];
		$body  = '<div class="tdt-stats">';
		$body .= tdt_dash_stat( (int) $lh['broken'], 'broken', $lh['broken'] ? 'bad' : 'good' );
		$body .= tdt_dash_stat( (int) $lh['parked'] + (int) $lh['moved'], 'moved or for sale', ( $lh['parked'] + $lh['moved'] ) ? 'warn' : '' );
		$body .= tdt_dash_stat( (int) $lh['coverage'] . '%', 'checked so far' );
		$body .= '</div>';
		$body .= '<table class="tdt-mini" style="margin-top:12px"><tbody>'
			. '<tr><td>Being watched</td><td>' . (int) $lh['watch'] . '</td></tr>'
			. '<tr><td>Sites that block the checker</td><td>' . (int) $lh['blocked'] . '</td></tr>'
			. '<tr><td>Last check</td><td>' . esc_html( $lh['last_run_at'] ?: 'never' ) . '</td></tr>'
			. '</tbody></table>';
		$body .= '<div class="tdt-note">Nothing is unpublished automatically — you decide.</div>';
		tdt_dash_card( 'Tool links', $body,
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=tool&page=tdt-link-health' ) ) . '">Review or remove</a>'
			. '<a href="' . esc_url( $lh_run_url ) . '" data-busy="Checking…" data-busy-note="Up to 45 seconds.">Check now</a>',
			(int) $lh['flagged'] ? 'warn' : ''
		);
	}
	?>
	</div>
		</div>
	</details>

	<?php
	/* ============================== AI connection (folded) ============= */
	$ai_missing = ! empty( $s['ai']['available'] ) && empty( $s['ai']['has_key'] );
	?>
	<details class="tdt-more" id="tdt-ai"<?php echo $ai_missing ? ' open' : ''; ?>>
		<summary>AI connection <small>— which AI writes posts and finds affiliate programmes (rarely needs changing)</small></summary>
		<div class="tdt-more__in">
	<?php if ( ! empty( $s['ai']['available'] ) ) :
		$ai = $s['ai'];
		$ai_test = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_dash_ai_test' ), 'tdt_dash_ai_test' );
		$provider_labels = array( 'deepseek' => 'DeepSeek', 'openai' => 'OpenAI', 'openrouter' => 'OpenRouter', 'gemini' => 'Gemini', 'groq' => 'Groq', 'mimo' => 'MiMo (Xiaomi)', 'custom' => 'Custom' );
		?>
		<div class="tdt-stats">
			<?php
			echo tdt_dash_stat( $provider_labels[ $ai['provider'] ] ?? ( $ai['provider'] ? ucfirst( $ai['provider'] ) : '—' ), 'company' );
			echo tdt_dash_stat( $ai['model'] ?: '—', 'model' );
			echo tdt_dash_stat( $ai['has_key'] ? 'Connected' : 'Missing', 'key', $ai['has_key'] ? 'good' : 'bad' );
			?>
		</div>
		<div class="tdt-note">One connection for every AI feature. Changing it here switches all of them. MiMo = Xiaomi (<code>mimo-…</code> models). Custom = any OpenAI-compatible API — paste its Endpoint URL too. If unsure, leave it — and use <strong>Test</strong> after any change.</div>
		<?php if ( ! empty( $ai['from_constant'] ) ) : ?>
			<div class="tdt-note">The key is locked in the server config file, so it can't be changed here. Company and model still apply.</div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
			<input type="hidden" name="action" value="tdt_dash_ai_save">
			<?php wp_nonce_field( 'tdt_dash_ai_save' ); ?>
			<label style="font-size:12px;color:var(--tdt-text-sec);display:block">AI company<br>
				<select id="tdt-dash-provider" name="provider" style="min-width:150px;margin-top:3px">
					<?php foreach ( array( 'deepseek' => 'DeepSeek', 'openai' => 'OpenAI', 'openrouter' => 'OpenRouter — 400+ models', 'gemini' => 'Gemini — Google', 'groq' => 'Groq — very fast', 'mimo' => 'MiMo — Xiaomi', 'custom' => 'Custom — any OpenAI-compatible API' ) as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $ai['provider'], $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label style="font-size:12px;color:var(--tdt-text-sec);display:block">Model<br>
				<input type="text" id="tdt-dash-model" name="model" value="<?php echo esc_attr( $ai['model'] ); ?>" list="tdt-dash-model-list" autocomplete="off" spellcheck="false" style="min-width:220px;margin-top:3px">
				<datalist id="tdt-dash-model-list"></datalist>
				<button type="button" id="tdt-dash-model-refresh" class="button" title="Reload suggestions" style="margin-top:3px">↻</button>
				<span id="tdt-dash-model-status" style="font-size:11px;color:var(--tdt-muted);margin-left:4px"></span>
			</label>
			<?php if ( empty( $ai['from_constant'] ) ) : ?>
				<label style="font-size:12px;color:var(--tdt-text-sec);display:block">Key<br>
					<input type="password" name="llm_api_key" autocomplete="new-password" placeholder="<?php echo esc_attr( $ai['has_key'] ? 'Leave blank to keep the current key' : 'Paste key' ); ?>" style="min-width:220px;margin-top:3px">
				</label>
			<?php endif; ?>
			<label style="font-size:12px;color:var(--tdt-text-sec);display:block">Endpoint (only for Custom)<br>
				<input type="text" name="endpoint" value="<?php echo esc_attr( $ai['endpoint'] ?? '' ); ?>" placeholder="https://…/v1/chat/completions" style="min-width:260px;margin-top:3px">
			</label>
			<button type="submit" class="button button-primary">Save</button>
			<a href="<?php echo esc_url( $ai_test ); ?>" class="button" data-busy="Testing…" data-busy-note="Asking the AI a test question — usually 10–20 seconds.">Test</a>
		</form>
		<p style="margin:12px 0 0;font-size:12px"><a href="<?php echo esc_url( admin_url( 'options-general.php?page=tdt-content-autopilot' ) ); ?>">Advanced autopilot settings (feeds, social, Notion) →</a></p>
		<script>
		(function () {
			var input = document.getElementById('tdt-dash-model');
			var list = document.getElementById('tdt-dash-model-list');
			var prov = document.getElementById('tdt-dash-provider');
			var refresh = document.getElementById('tdt-dash-model-refresh');
			var st = document.getElementById('tdt-dash-model-status');
			var details = document.getElementById('tdt-ai');
			if (!input || !list || !window.fetch) { return; }
			var loaded = false;
			function load() {
				loaded = true;
				var p = prov ? prov.value : '';
				if (st) { st.textContent = 'loading…'; }
				fetch('<?php echo esc_url_raw( rest_url( 'tdt-ca/v1/models' ) ); ?>' + (p ? '?provider=' + encodeURIComponent(p) : ''), { credentials: 'same-origin', headers: { 'X-WP-Nonce': '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>' } })
					.then(function (r) { return r.json(); })
					.then(function (d) {
						list.innerHTML = '';
						var items = d.models || [];
						items.forEach(function (m) {
							var id = (typeof m === 'string') ? m : String(m.id || '');
							var label = (typeof m === 'string') ? m : String(m.label || m.id || '');
							if (!id) { return; }
							var o = document.createElement('option');
							o.value = id; o.textContent = label; list.appendChild(o);
						});
						if (st) { st.textContent = items.length ? items.length + ' suggestions' : (d.error ? String(d.error).slice(0, 120) : 'no suggestions — just type the name'); }
					})
					.catch(function () { if (st) { st.textContent = 'list unavailable — typing still works'; } });
			}
			if (refresh) { refresh.addEventListener('click', load); }
			if (prov) { prov.addEventListener('change', load); }
			/* Only ask the AI company for its model list when the section is
			   actually opened — no point spending a request on every page load. */
			if (details) {
				if (details.open) { load(); }
				details.addEventListener('toggle', function () { if (details.open && !loaded) { load(); } });
			}
		})();
		</script>
	<?php else : ?>
		<div class="tdt-note">The blog autopilot snippet is switched off, so there is no AI connection to show.</div>
	<?php endif; ?>
		</div>
	</details>
	</div>

	<p class="tdt-foot">Tip: the left menu is in <strong>simple mode</strong> — technical plugin screens are tucked away. Use “Show every technical menu” under Site settings to see them.</p>

	</div>
	<script>
	/* Finder: filter every task link as you type. All words must match, in any
	   order, against the label + hint + synonyms, so "sponsor price" and
	   "price sponsor" both land on the same row. */
	(function () {
		var input = document.getElementById('tdt-find-input');
		var groups = document.getElementById('tdt-groups');
		var none = document.getElementById('tdt-find-none');
		var home = document.getElementById('tdt-home-sections');
		var nums = document.getElementById('tdt-numbers');
		var editHead = document.getElementById('tdt-edit-head');
		if (!input || !groups) { return; }
		var items = groups.querySelectorAll('.tdt-find-item');
		function run() {
			var q = input.value.toLowerCase().trim();
			var words = q.split(/\s+/).filter(Boolean);
			var total = 0;
			groups.classList.toggle('is-searching', words.length > 0);
			items.forEach(function (li) {
				var k = li.getAttribute('data-k') || '';
				var hit = words.every(function (w) {
					if (k.indexOf(w) !== -1) { return true; }
					/* forgiving plurals: "links" matches "link", "prices" → "price" */
					return w.length > 3 && w.slice(-1) === 's' && k.indexOf(w.slice(0, -1)) !== -1;
				});
				li.hidden = words.length > 0 && !hit;
				li.classList.toggle('is-hit', words.length > 0 && hit);
				if (hit) { total++; }
			});
			groups.querySelectorAll('.tdt-group').forEach(function (g) {
				g.hidden = words.length > 0 && !g.querySelector('.tdt-find-item:not([hidden])');
			});
			/* While searching, the results are the page: move them up by hiding
			   the to-do list and numbers, so nothing has to be scrolled past. */
			[home, nums].forEach(function (el) { if (el) { el.hidden = words.length > 0; } });
			if (none) { none.style.display = (words.length && !total) ? 'block' : 'none'; }
			document.getElementById('tdt-find-count').textContent = words.length ? total + (total === 1 ? ' matching task' : ' matching tasks') : '';
			if (editHead) { editHead.hidden = words.length > 0; }
		}
		input.addEventListener('input', run);
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				var first = groups.querySelector('.tdt-find-item:not([hidden]) a');
				if (first && input.value.trim()) { e.preventDefault(); first.focus(); }
			}
			if (e.key === 'Escape') { input.value = ''; run(); }
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey && document.activeElement && !document.activeElement.isContentEditable && document.activeElement && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
				e.preventDefault(); input.focus();
			}
		});
		if (location.hash === '#tdt-ai') {
			var d = document.getElementById('tdt-ai'); if (d) { d.open = true; d.scrollIntoView(); }
		}
	})();

	/* Slow actions look like dead buttons for 10+ seconds. Mark them busy on
	   click so a second click doesn't spend another API call. Deferred a tick:
	   pointer-events:none inside the click handler can cancel the navigation. */
	document.addEventListener( 'click', function ( e ) {
		var el = e.target.closest( '[data-busy]' );
		if ( ! el || el.dataset.busyDone ) { return; }
		el.dataset.busyDone = 1;
		setTimeout( function () {
			el.classList.add( 'is-busy' );
			el.textContent = el.dataset.busy;
			if ( el.dataset.busyNote ) {
				var note = document.createElement( 'p' );
				note.className = 'tdt-busy-note';
				note.textContent = el.dataset.busyNote;
				( el.closest( '.tdt-card__body' ) || el.parentNode ).appendChild( note );
			}
		}, 0 );
	} );
	</script>
	<?php
}

/* A compact version on the normal WordPress dashboard, so a pending submission
   is visible even when logging in for something unrelated. */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'tdt_dash_widget', 'The Design Tools', function () {
		$s = tdt_dash_stats();
		$p = (int) $s['sub']['tool_pending'] + (int) $s['sub']['prompt_pending'] + (int) $s['sub']['trend_image_pending'];
		$adv_new = (int) ( $s['adv']['new'] ?? 0 );
		$mk_n = count( tdt_dash_maker_pending()['changes'] );
		$has_action = $p > 0 || (int) $s['comments_pending'] > 0 || $adv_new > 0 || $mk_n > 0;
		echo '<div style="font-size:13px;color:#1f2937">';
		echo '<p style="margin:0 0 8px">' . ( $has_action
			? '<strong>' . ( $p + $adv_new + (int) $s['comments_pending'] + $mk_n ) . '</strong> waiting for you'
			: 'All clear — nothing waiting.' ) . '</p>';
		if ( $mk_n ) {
			echo '<p style="margin:0 0 8px;color:#b26a1d"><strong>' . (int) $mk_n . '</strong> maker change ' . ( 1 === $mk_n ? 'request' : 'requests' ) . ' waiting for your approval.</p>';
		}
		echo '<p style="margin:0 0 10px;color:#6b7280">' . (int) $s['tool']['publish'] . ' tools · ' . (int) $s['post']['future'] . ' posts scheduled · ' . (int) $s['subscribers'] . ' subscribers</p>';
		echo '<p style="margin:0"><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=tdt-dashboard' ) ) . '">Open your dashboard</a></p>';
		echo '</div>';
	} );
} );
