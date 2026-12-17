/**
 * Launch Week — a weekly launch board with public upvotes (built 26 Sep 2026).
 *
 * Why this exists: Product Hunt's traffic does not come from people browsing.
 * It comes from every maker sending their own followers to one page on one
 * day to "vote for us". A board with a deadline and a ranking turns every
 * launching maker into a promoter of the site. /new-tools/ (snippet 438)
 * already listed new tools with an all-time vote count, but it had no
 * deadline, no fair ranking (old tools carry old votes) and no way for a maker
 * to pick a launch date. Launch Week adds exactly that and nothing else.
 *
 * How a week works (ISO weeks, Monday 00:00 → Sunday 23:59, site timezone —
 * the same week /new-tools/ uses, so the two pages never disagree):
 *  - Entries = tools a maker scheduled for that week (meta `_tdt_lw_week`)
 *    + every tool first published that week (setting `auto_new`, default on,
 *    so the board is never empty just because nobody signed up).
 *  - Votes count for that week only (meta `_tdt_lw_v_<week>`). One vote per
 *    connection per tool per week, the same honesty level as the tool-vote
 *    route in snippet_tool_votes.php (transient per IP hash, no IP is stored). A Launch Week vote also
 *    counts once toward the tool's normal "Useful" counter (`tool_votes`),
 *    unless that connection already voted there.
 *  - Paid listings (Maker Verified) are labelled but NEVER boosted here: the
 *    ranking is votes only. That is what makes a win worth sharing.
 *  - Monday: an hourly cron closes last week, stores the top 10 in option
 *    `tdt_lw_results`, gives the top 3 an award (`_tdt_lw_award` = "2026-W40|1"),
 *    emails each maker who scheduled a launch their result (+ badge code for
 *    the top 3) and emails the owner a summary with a ready-to-paste newsletter
 *    paragraph.
 *  - Below `min_entries` the public board shows a "starting soon" state
 *    instead of a near-empty list (admins still see the board).
 *
 * Makers enter from /launch-week/#join (or the box this adds to their /maker/
 * dashboard). They must be signed in through the Maker Hub (438) and manage
 * the tool (claimed or paid listing) — so no new account system, no password.
 *
 * Owner screen: TDT Dashboard → Launch Week (admin.php?page=tdt-launch-week):
 * this week's board, add/remove a tool for any week, upcoming weeks, results,
 * settings. Everything else runs by itself.
 *
 * Public routes (all personal/live answers call litespeed_control_set_nocache,
 * because LiteSpeed caches REST GETs for a week otherwise):
 *   GET  tdt-lw/v1/board[?week=2026-W40]   live counts for a week
 *   POST tdt-lw/v1/vote   {id}              JSON only, rate limited
 *   GET  tdt-lw/v1/me                        signed-in maker's tools + open weeks
 *   POST tdt-lw/v1/enter  {tool, week}       schedule a launch
 *   POST tdt-lw/v1/withdraw {tool}           cancel a future launch
 *   GET  tdt-lw/v1/badge?tool=&theme=dark    SVG badge for the maker's site
 * Admin: GET tdt-lw/v1/admin/status, POST tdt-lw/v1/admin/finalize {week}.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_LW_OPT' ) ) { define( 'TDT_LW_OPT', 'tdt_lw_settings' ); }
if ( ! defined( 'TDT_LW_RESULTS' ) ) { define( 'TDT_LW_RESULTS', 'tdt_lw_results' ); }
if ( ! defined( 'TDT_LW_SINCE' ) ) { define( 'TDT_LW_SINCE', 'tdt_lw_since' ); } // first week that counts; older weeks are never closed or emailed

/* =============================================================== settings */

function tdt_lw_defaults() {
	return array(
		'enabled'       => 1,
		'auto_new'      => 1,  // tools first published in a week join that week's board
		'min_entries'   => 3,  // fewer than this and the public sees "starting soon"
		'max_per_week'  => 30, // scheduled launches per week (auto entries not counted)
		'cooldown_days' => 90, // one launch per tool per this many days
		'weeks_ahead'   => 4,  // how far ahead a maker can book
		'page_id'       => 0,
	);
}

function tdt_lw_cfg() {
	$in = get_option( TDT_LW_OPT, array() );
	$c  = array_merge( tdt_lw_defaults(), is_array( $in ) ? $in : array() );
	foreach ( array_keys( tdt_lw_defaults() ) as $k ) { $c[ $k ] = max( 0, (int) $c[ $k ] ); }
	return apply_filters( 'tdt_lw_cfg', $c );
}

function tdt_lw_page_url( $args = array() ) {
	$pid = tdt_lw_cfg()['page_id'];
	$url = $pid && 'publish' === get_post_status( $pid ) ? get_permalink( $pid ) : home_url( '/launch-week/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

function tdt_lw_owner_email() {
	return function_exists( 'tdt_mk_owner_email' ) ? tdt_mk_owner_email() : 'hello@thedesigntools.site';
}

function tdt_lw_send( $to, $subject, $body ) {
	if ( function_exists( 'tdt_mk_send' ) ) { return tdt_mk_send( $to, $subject, $body ); }
	return wp_mail( $to, $subject, $body, array( 'Reply-To: hello@thedesigntools.site' ) ) ? 'wp_mail' : '';
}

function tdt_lw_nocache() {
	do_action( 'litespeed_control_set_nocache', 'tdt launch week, live' );
	nocache_headers();
}

function tdt_lw_ip_hash() {
	$ip = function_exists( 'tdt_client_ip' ) ? tdt_client_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	return md5( $ip );
}

/* ================================================================= weeks */

/** [start, end, key] for a week key like "2026-W40" (default: this week). */
function tdt_lw_week_bounds( $key = '' ) {
	$tz = wp_timezone();
	if ( $key && preg_match( '/^(\d{4})-W?(\d{1,2})$/', $key, $m ) ) {
		$start = ( new DateTimeImmutable( 'now', $tz ) )->setISODate( (int) $m[1], (int) $m[2] )->setTime( 0, 0 );
	} else {
		$start = ( new DateTimeImmutable( 'monday this week', $tz ) )->setTime( 0, 0 );
	}
	return array( $start, $start->modify( '+7 days' ), $start->format( 'o-\WW' ) );
}

function tdt_lw_this_week() { return tdt_lw_week_bounds()[2]; }

function tdt_lw_shift( $key, $weeks ) {
	list( $start ) = tdt_lw_week_bounds( $key );
	return $start->modify( ( $weeks >= 0 ? '+' : '' ) . ( 7 * $weeks ) . ' days' )->format( 'o-\WW' );
}

function tdt_lw_valid_key( $key ) { return is_string( $key ) && preg_match( '/^\d{4}-W\d{2}$/', $key ); }

function tdt_lw_week_label( $key ) {
	list( $start, $end ) = tdt_lw_week_bounds( $key );
	return wp_date( 'j M', $start->getTimestamp() ) . ' – ' . wp_date( 'j M Y', $end->modify( '-1 day' )->getTimestamp() );
}

function tdt_lw_week_short( $key ) {
	return preg_replace( '/^(\d{4})-W0?(\d{1,2})$/', 'Week $2, $1', $key );
}

/* =============================================================== entries */

/** Tools a maker (or the owner) scheduled for this week. */
function tdt_lw_scheduled( $key ) {
	return array_map( 'intval', (array) get_posts( array(
		'post_type' => 'tool', 'post_status' => 'publish', 'posts_per_page' => 100, 'fields' => 'ids',
		'meta_key' => '_tdt_lw_week', 'meta_value' => $key, 'no_found_rows' => true,
	) ) );
}

/** Tools first published this week. */
function tdt_lw_new_in_week( $key ) {
	list( $start, $end ) = tdt_lw_week_bounds( $key );
	return array_map( 'intval', (array) get_posts( array(
		'post_type' => 'tool', 'post_status' => 'publish', 'posts_per_page' => 100, 'fields' => 'ids', 'no_found_rows' => true,
		'date_query' => array( array( 'after' => $start->format( 'Y-m-d H:i:s' ), 'before' => $end->format( 'Y-m-d H:i:s' ), 'inclusive' => false ) ),
	) ) );
}

/** Every entry of a week, ranked: votes, then scheduled launches, then newest. */
function tdt_lw_entries( $key ) {
	$sched = tdt_lw_scheduled( $key );
	$ids   = $sched;
	if ( tdt_lw_cfg()['auto_new'] ) {
		// Our own browser tools are not entered automatically: the site's own
		// tool winning its own board would make every win look staged.
		$ids = array_merge( $ids, array_filter( tdt_lw_new_in_week( $key ), function ( $id ) { return ! get_post_meta( $id, 'tool_in_house', true ); } ) );
	}
	$ids = array_values( array_unique( $ids ) );
	$ids = array_values( array_filter( $ids, function ( $id ) { return ! get_post_meta( $id, '_tdt_lw_hidden', true ); } ) );
	usort( $ids, function ( $a, $b ) use ( $key, $sched ) {
		$va = tdt_lw_votes( $a, $key ); $vb = tdt_lw_votes( $b, $key );
		if ( $va !== $vb ) { return $vb - $va; }
		$sa = in_array( $a, $sched, true ) ? 1 : 0; $sb = in_array( $b, $sched, true ) ? 1 : 0;
		if ( $sa !== $sb ) { return $sb - $sa; }
		return strcmp( get_post_field( 'post_date', $b ), get_post_field( 'post_date', $a ) );
	} );
	return $ids;
}

function tdt_lw_votes( $id, $key ) { return (int) get_post_meta( (int) $id, '_tdt_lw_v_' . $key, true ); }

function tdt_lw_is_entry( $id, $key ) { return in_array( (int) $id, tdt_lw_entries( $key ), true ); }

/** A board is shown to visitors (and takes votes) once it has min_entries tools. */
function tdt_lw_is_public( $key ) { return count( tdt_lw_entries( $key ) ) >= tdt_lw_cfg()['min_entries']; }

/** The running week can be booked Monday–Wednesday only, so a launch always gets 4+ days of votes. */
function tdt_lw_current_bookable() { return (int) wp_date( 'N' ) <= 3; }

function tdt_lw_summary( $id ) {
	$sum = (string) get_post_meta( $id, 'tool_summary', true );
	if ( '' === $sum ) { $sum = wp_trim_words( wp_strip_all_tags( get_post_field( 'post_excerpt', $id ) ?: get_post_field( 'post_content', $id ) ), 20 ); }
	return $sum;
}

function tdt_lw_logo( $id ) {
	$thumb = get_the_post_thumbnail_url( $id, 'thumbnail' );
	if ( $thumb ) { return $thumb; }
	if ( get_post_meta( $id, 'tool_in_house', true ) ) { return ''; }
	$url = (string) get_post_meta( $id, 'tool_url', true );
	return ( $url && function_exists( 'tdt_logo_url' ) ) ? tdt_logo_url( $url ) : '';
}

function tdt_lw_discipline( $id ) {
	$terms = get_the_terms( $id, 'tool_category' );
	return ( $terms && ! is_wp_error( $terms ) ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
}

function tdt_lw_is_paid( $id ) { return function_exists( 'tdt_mk_is_verified' ) && tdt_mk_is_verified( $id ); }

/** Awards as [ ['week' => '2026-W40', 'rank' => 1], … ], newest first. */
function tdt_lw_awards( $id ) {
	$out = array();
	foreach ( (array) get_post_meta( (int) $id, '_tdt_lw_award', false ) as $a ) {
		if ( preg_match( '/^(\d{4}-W\d{2})\|(\d)$/', (string) $a, $m ) ) { $out[] = array( 'week' => $m[1], 'rank' => (int) $m[2] ); }
	}
	usort( $out, function ( $a, $b ) { return strcmp( $b['week'], $a['week'] ); } );
	return $out;
}

function tdt_lw_rank_word( $r ) { return array( 1 => '#1', 2 => '#2', 3 => '#3' )[ $r ] ?? '#' . (int) $r; }

/* ============================================================== results */

function tdt_lw_results() {
	$r = get_option( TDT_LW_RESULTS, array() );
	return is_array( $r ) ? $r : array();
}

/** Close a week: store the top 10, award the top 3, email makers + owner. */
function tdt_lw_finalize( $key, $force = false ) {
	$all = tdt_lw_results();
	if ( isset( $all[ $key ] ) && ! $force ) { return $all[ $key ]; }
	$ids   = tdt_lw_entries( $key );
	$sched = tdt_lw_scheduled( $key );
	$rows  = array();
	$rank  = 0;
	foreach ( array_slice( $ids, 0, 10 ) as $id ) {
		$rank++;
		$rows[] = array( 'id' => $id, 'votes' => tdt_lw_votes( $id, $key ), 'rank' => $rank );
	}
	if ( $force ) {
		foreach ( $ids as $id ) {
			foreach ( (array) get_post_meta( $id, '_tdt_lw_award', false ) as $a ) {
				if ( 0 === strpos( (string) $a, $key . '|' ) ) { delete_post_meta( $id, '_tdt_lw_award', $a ); }
			}
		}
	}
	// A board that never reached min_entries was never shown to visitors, so
	// any votes on it came from admin previews: no awards, no results emails.
	$opened = count( $ids ) >= tdt_lw_cfg()['min_entries'];
	foreach ( $rows as $row ) {
		if ( $opened && $row['rank'] <= 3 && $row['votes'] > 0 ) { add_post_meta( $row['id'], '_tdt_lw_award', $key . '|' . $row['rank'] ); }
		do_action( 'litespeed_purge_post', $row['id'] );
	}
	$all[ $key ] = array( 'rows' => $rows, 'entries' => count( $ids ), 'opened' => $opened, 'closed' => time() );
	krsort( $all );
	update_option( TDT_LW_RESULTS, array_slice( $all, 0, 104, true ), false );
	if ( function_exists( 'tdt_mk_log' ) ) { tdt_mk_log( 'launch week closed', array( 'week' => $key, 'entries' => count( $ids ) ) ); }

	if ( $force ) { return $all[ $key ]; } // a re-run never re-sends email

	if ( ! $opened ) {
		// Booked makers are moved to the week that has just started (once), so
		// nobody who booked is left with nothing.
		$next = tdt_lw_shift( $key, 1 );
		foreach ( $sched as $id ) {
			$email = sanitize_email( (string) get_post_meta( $id, '_tdt_lw_email', true ) );
			$name  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
			if ( get_post_meta( $id, '_tdt_lw_moved', true ) ) {
				delete_post_meta( $id, '_tdt_lw_last' ); // free to book again straight away
				if ( $email ) {
					tdt_lw_send( $email, 'Launch Week: the board did not open again', "Hi,\n\nFor the second week in a row, fewer than " . tdt_lw_cfg()['min_entries'] . " tools launched, so the board did not open and {$name} was not shown.\n\nSorry about that. Your launch does not count against you: you can book any week again right away at " . tdt_lw_page_url() . "#join\n\nThe Design Tools\n" );
				}
				continue;
			}
			update_post_meta( $id, '_tdt_lw_week', $next );
			update_post_meta( $id, '_tdt_lw_last', tdt_lw_week_bounds( $next )[0]->getTimestamp() );
			update_post_meta( $id, '_tdt_lw_moved', 1 );
			do_action( 'litespeed_purge_post', $id );
			if ( $email ) {
				tdt_lw_send( $email, 'Your Launch Week moved to ' . tdt_lw_week_short( $next ), "Hi,\n\nFewer than " . tdt_lw_cfg()['min_entries'] . " tools launched in " . tdt_lw_week_short( $key ) . ", so that board did not open. We moved {$name} to the board that starts today: " . tdt_lw_week_short( $next ) . ' (' . tdt_lw_week_label( $next ) . ").\n\nNothing to do. Your share link still works:\n" . tdt_lw_page_url() . '#t-' . get_post_field( 'post_name', $id ) . "\n\nThe Design Tools\n" );
			}
		}
		return $all[ $key ];
	}

	// Results to every maker who scheduled a launch that week.
	$pos = array_flip( $ids );
	foreach ( $sched as $id ) {
		$email = sanitize_email( (string) get_post_meta( $id, '_tdt_lw_email', true ) );
		if ( ! $email ) { continue; }
		$place = isset( $pos[ $id ] ) ? $pos[ $id ] + 1 : 0;
		$votes = tdt_lw_votes( $id, $key );
		$name  = get_the_title( $id );
		$body  = "Hi,\n\n{$name} launched on The Design Tools during " . tdt_lw_week_short( $key ) . " (" . tdt_lw_week_label( $key ) . ").\n\n"
			. "Final result: place {$place} of " . count( $ids ) . " with {$votes} vote" . ( 1 === $votes ? '' : 's' ) . ".\n\n";
		if ( $place && $place <= 3 && $votes > 0 ) {
			$badge = tdt_lw_badge_url( $id );
			$body .= "Congratulations, that is a top-3 finish. You can show it on your site with this badge:\n\n"
				. '<a href="' . get_permalink( $id ) . '"><img src="' . $badge . '" alt="' . tdt_lw_rank_word( $place ) . ' on Launch Week at The Design Tools" width="250" height="54"></a>' . "\n\n"
				. "Your tool page now shows the award too.\n\n";
		}
		$body .= "Your page: " . get_permalink( $id ) . "\nThe results: " . tdt_lw_page_url( array( 'lw' => $key ) ) . "\n\n"
			. "You can launch again after " . tdt_lw_cfg()['cooldown_days'] . " days, for example when you ship a big update.\n\nThanks for launching with us,\nThe Design Tools\n";
		tdt_lw_send( $email, 'Launch Week result: ' . $name . ( $place ? ' finished #' . $place : '' ), $body );
	}

	// Summary + newsletter paragraph to the owner.
	if ( $ids ) {
		tdt_lw_send( tdt_lw_owner_email(), 'Launch Week closed: ' . tdt_lw_week_short( $key ), "Launch Week " . tdt_lw_week_short( $key ) . " is closed. " . count( $ids ) . " tools, " . count( $sched ) . " scheduled by makers.\n\n"
			. "Ready to paste into the newsletter:\n\n" . tdt_lw_newsletter_text( $key ) . "\n\nFull board: " . admin_url( 'admin.php?page=tdt-launch-week' ) . "\n" );
	}
	return $all[ $key ];
}

function tdt_lw_newsletter_text( $key ) {
	$res = tdt_lw_results()[ $key ] ?? null;
	if ( ! $res || empty( $res['rows'] ) ) { return 'No results for ' . tdt_lw_week_short( $key ) . ' yet.'; }
	$lines = array( 'This week on Launch Week (' . tdt_lw_week_label( $key ) . '), you voted for:' );
	foreach ( array_slice( $res['rows'], 0, 3 ) as $r ) {
		if ( $r['votes'] < 1 ) { continue; }
		$lines[] = tdt_lw_rank_word( $r['rank'] ) . ' ' . get_the_title( $r['id'] ) . ': ' . tdt_lw_summary( $r['id'] ) . ' ' . get_permalink( $r['id'] );
	}
	$lines[] = 'See the full board and vote on the next one: ' . tdt_lw_page_url();
	return implode( "\n", $lines );
}

/* Hourly: close last week once it is over. */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'tdt_lw_hourly' ) ) { wp_schedule_event( time() + 300, 'hourly', 'tdt_lw_hourly' ); }
} );
add_action( 'init', function () {
	if ( ! get_option( TDT_LW_SINCE ) ) { update_option( TDT_LW_SINCE, tdt_lw_this_week(), false ); }
	// Remember the page once it exists, so purges and links use its real address.
	if ( ! tdt_lw_cfg()['page_id'] && ! get_transient( 'tdt_lw_page_probe' ) ) {
		set_transient( 'tdt_lw_page_probe', 1, HOUR_IN_SECONDS );
		$p = get_page_by_path( 'launch-week' );
		if ( $p ) { $c = tdt_lw_cfg(); $c['page_id'] = (int) $p->ID; update_option( TDT_LW_OPT, $c, false ); }
	}
}, 5 );
add_action( 'tdt_lw_hourly', function () {
	if ( ! tdt_lw_cfg()['enabled'] ) { return; }
	$prev = tdt_lw_shift( tdt_lw_this_week(), -1 );
	if ( strcmp( $prev, (string) get_option( TDT_LW_SINCE, $prev ) ) < 0 ) { return; }
	if ( ! isset( tdt_lw_results()[ $prev ] ) ) { tdt_lw_finalize( $prev ); }
} );

/* ================================================================ badge */

function tdt_lw_badge_url( $id, $theme = '' ) {
	$args = array( 'tool' => (int) $id );
	if ( 'dark' === $theme ) { $args['theme'] = 'dark'; }
	return add_query_arg( $args, rest_url( 'tdt-lw/v1/badge' ) );
}

function tdt_lw_badge_svg( $id, $dark ) {
	$aw   = tdt_lw_awards( $id );
	$best = null;
	foreach ( $aw as $a ) { if ( ! $best || $a['rank'] < $best['rank'] ) { $best = $a; } }
	$bg = $dark ? '#171717' : '#FFFFFF'; $fg = $dark ? '#FFFFFF' : '#171717'; $ln = $dark ? '#3F3F42' : '#E6E6E6';
	$medal = array( 1 => '#B8860B', 2 => '#8A8F98', 3 => '#A0522D' );
	if ( $best ) {
		$line1 = tdt_lw_rank_word( $best['rank'] ) . ' on Launch Week · ' . tdt_lw_week_short( $best['week'] );
		$mark  = '<text x="16" y="35" font-family="Arial,Helvetica,sans-serif" font-size="20" fill="' . $medal[ $best['rank'] ] . '">&#9733;</text>';
	} else {
		$line1 = 'Launched on Launch Week';
		$mark  = '<text x="17" y="34" font-family="Arial,Helvetica,sans-serif" font-size="18" fill="#6B7BB8">&#9650;</text>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" width="250" height="54" viewBox="0 0 250 54" role="img" aria-label="' . esc_attr( $line1 . ' at The Design Tools' ) . '">'
		. '<rect x="0.5" y="0.5" width="249" height="53" rx="12" fill="' . $bg . '" stroke="' . $ln . '"/>' . $mark
		. '<text x="44" y="23" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $fg . '" opacity=".7">' . esc_html( $line1 ) . '</text>'
		. '<text x="44" y="40" font-family="Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="' . $fg . '">The Design Tools</text></svg>';
}

/* ================================================================= REST */

function tdt_lw_json_only( $req ) {
	if ( false === stripos( (string) $req->get_header( 'content-type' ), 'application/json' ) ) {
		return new WP_Error( 'bad_type', 'JSON required.', array( 'status' => 415 ) );
	}
	return true;
}

function tdt_lw_maker_email() { return (string) apply_filters( 'tdt_lw_maker_email', function_exists( 'tdt_mk_session_email' ) ? tdt_mk_session_email() : '' ); }
function tdt_lw_maker_tools( $email ) {
	return array_map( 'intval', (array) apply_filters( 'tdt_lw_maker_tools', function_exists( 'tdt_mk_email_tools' ) ? tdt_mk_email_tools( $email ) : array(), $email ) );
}

/** Weeks a maker may book now: this week + the next N, with seats left. */
function tdt_lw_open_weeks() {
	$c = tdt_lw_cfg();
	$out = array();
	$now = tdt_lw_this_week();
	for ( $i = tdt_lw_current_bookable() ? 0 : 1; $i <= max( 1, $c['weeks_ahead'] ); $i++ ) {
		$k    = tdt_lw_shift( $now, $i );
		$left = max( 0, $c['max_per_week'] - count( tdt_lw_scheduled( $k ) ) );
		$out[] = array( 'week' => $k, 'label' => tdt_lw_week_label( $k ), 'short' => tdt_lw_week_short( $k ), 'left' => $left, 'now' => 0 === $i );
	}
	return $out;
}

/** Why this tool cannot be booked right now ('' = it can). */
function tdt_lw_block_reason( $id ) {
	$cur = (string) get_post_meta( $id, '_tdt_lw_week', true );
	if ( $cur && strcmp( $cur, tdt_lw_this_week() ) >= 0 ) { return 'Booked for ' . tdt_lw_week_short( $cur ); }
	$last = (int) get_post_meta( $id, '_tdt_lw_last', true );
	$cool = tdt_lw_cfg()['cooldown_days'] * DAY_IN_SECONDS;
	if ( $last && time() - $last < $cool ) { return 'Launched recently. Next launch possible from ' . wp_date( 'j M Y', $last + $cool ); }
	return '';
}

function tdt_lw_board_payload( $key ) {
	$rows = array();
	foreach ( tdt_lw_entries( $key ) as $id ) { $rows[] = array( 'id' => $id, 'votes' => tdt_lw_votes( $id, $key ) ); }
	list( , $end ) = tdt_lw_week_bounds( $key );
	return array( 'week' => $key, 'open' => $key === tdt_lw_this_week(), 'closes' => $end->getTimestamp(), 'entries' => $rows );
}

add_action( 'rest_api_init', function () {
	$pub = function () { return true; };

	register_rest_route( 'tdt-lw/v1', '/board', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function ( $req ) {
		tdt_lw_nocache();
		$k = (string) $req->get_param( 'week' );
		return tdt_lw_board_payload( tdt_lw_valid_key( $k ) ? $k : tdt_lw_this_week() );
	} ) );

	register_rest_route( 'tdt-lw/v1', '/vote', array( 'methods' => 'POST', 'permission_callback' => 'tdt_lw_json_only', 'callback' => function ( $req ) {
		tdt_lw_nocache();
		$id  = absint( $req->get_param( 'id' ) );
		$key = tdt_lw_this_week();
		if ( ! tdt_lw_cfg()['enabled'] || ! $id || 'publish' !== get_post_status( $id ) || ! tdt_lw_is_entry( $id, $key ) ) {
			return new WP_Error( 'not_entry', 'This tool is not on this week\'s board.', array( 'status' => 400 ) );
		}
		if ( ! tdt_lw_is_public( $key ) ) {
			return new WP_Error( 'not_open', 'Voting opens when ' . tdt_lw_cfg()['min_entries'] . ' tools have joined this week.', array( 'status' => 403 ) );
		}
		if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'lw_vote', 40, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', 'Too many votes from this connection. Please try again later.', array( 'status' => 429 ) );
		}
		$ip    = tdt_lw_ip_hash();
		$dedup = 'tdt_lw_vd_' . md5( $key . '|' . $id . '|' . $ip );
		if ( get_transient( $dedup ) ) {
			return new WP_Error( 'already_voted', 'You already voted for this tool this week.', array( 'status' => 409, 'votes' => tdt_lw_votes( $id, $key ) ) );
		}
		set_transient( $dedup, 1, 8 * DAY_IN_SECONDS );
		$votes = tdt_lw_votes( $id, $key ) + 1;
		update_post_meta( $id, '_tdt_lw_v_' . $key, $votes );
		// Also one "Useful" vote on the tool page, sharing snippet_tool_votes.php's dedup key.
		$tv = 'tdt_voted_' . $id . '_' . $ip;
		if ( ! get_transient( $tv ) ) {
			set_transient( $tv, 1, 30 * DAY_IN_SECONDS );
			update_post_meta( $id, 'tool_votes', (int) get_post_meta( $id, 'tool_votes', true ) + 1 );
		}
		return array( 'ok' => true, 'votes' => $votes );
	} ) );

	register_rest_route( 'tdt-lw/v1', '/me', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function () {
		tdt_lw_nocache();
		$email = tdt_lw_maker_email();
		if ( ! $email ) { return array( 'signed_in' => false ); }
		$tools = array();
		$ids   = tdt_lw_maker_tools( $email );
		foreach ( $ids as $id ) {
			$tools[] = array(
				'id' => $id, 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $id ),
				'booked' => (string) get_post_meta( $id, '_tdt_lw_week', true ), 'blocked' => tdt_lw_block_reason( $id ),
			);
		}
		return array( 'signed_in' => true, 'email' => $email, 'tools' => $tools, 'weeks' => tdt_lw_open_weeks() );
	} ) );

	register_rest_route( 'tdt-lw/v1', '/enter', array( 'methods' => 'POST', 'permission_callback' => 'tdt_lw_json_only', 'callback' => function ( $req ) {
		tdt_lw_nocache();
		$email = tdt_lw_maker_email();
		$id    = absint( $req->get_param( 'tool' ) );
		$week  = (string) $req->get_param( 'week' );
		if ( ! tdt_lw_cfg()['enabled'] ) { return new WP_Error( 'off', 'Launch Week is paused right now.', array( 'status' => 403 ) ); }
		if ( ! $email ) { return new WP_Error( 'signed_out', 'Please sign in as the maker first.', array( 'status' => 401 ) ); }
		if ( ! $id || ! in_array( $id, tdt_lw_maker_tools( $email ), true ) ) {
			return new WP_Error( 'not_yours', 'You can only launch a tool you manage.', array( 'status' => 403 ) );
		}
		$open = wp_list_pluck( tdt_lw_open_weeks(), 'left', 'week' );
		if ( ! isset( $open[ $week ] ) ) { return new WP_Error( 'bad_week', 'Pick one of the weeks shown.', array( 'status' => 400 ) ); }
		if ( $open[ $week ] < 1 ) { return new WP_Error( 'full', 'That week is full. Please pick another week.', array( 'status' => 409 ) ); }
		$why = tdt_lw_block_reason( $id );
		if ( $why ) { return new WP_Error( 'blocked', $why . '.', array( 'status' => 409 ) ); }
		update_post_meta( $id, '_tdt_lw_week', $week );
		update_post_meta( $id, '_tdt_lw_email', $email );
		update_post_meta( $id, '_tdt_lw_last', tdt_lw_week_bounds( $week )[0]->getTimestamp() );
		do_action( 'litespeed_purge_post', $id );
		if ( function_exists( 'tdt_mk_log' ) ) { tdt_mk_log( 'launch booked', array( 'tool' => $id, 'week' => $week, 'email' => $email ) ); }
		$share = tdt_lw_page_url() . '#t-' . get_post_field( 'post_name', $id );
		$name  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		tdt_lw_send( $email, 'You are on Launch Week: ' . $name . ', ' . tdt_lw_week_short( $week ),
			"Hi,\n\n{$name} is booked for Launch Week " . tdt_lw_week_short( $week ) . ' (' . tdt_lw_week_label( $week ) . ").\n\n"
			. "Voting opens Monday and closes Sunday at midnight. The top 3 get a badge for their site and a spot in our newsletter.\n\n"
			. "The one thing that decides the result: share your link on launch day.\n{$share}\n\n"
			. "A post you can copy:\nWe just launched {$name} on The Design Tools Launch Week. If you find it useful, a vote would mean a lot: {$share}\n\n"
			. "Changed your mind? Cancel any time before the week starts from " . tdt_lw_page_url() . "#join\n\nThe Design Tools\n" );
		return array( 'ok' => true, 'week' => $week, 'short' => tdt_lw_week_short( $week ), 'label' => tdt_lw_week_label( $week ), 'share' => $share, 'name' => $name );
	} ) );

	register_rest_route( 'tdt-lw/v1', '/withdraw', array( 'methods' => 'POST', 'permission_callback' => 'tdt_lw_json_only', 'callback' => function ( $req ) {
		tdt_lw_nocache();
		$email = tdt_lw_maker_email();
		$id    = absint( $req->get_param( 'tool' ) );
		if ( ! $email || ! in_array( $id, tdt_lw_maker_tools( $email ), true ) ) {
			return new WP_Error( 'not_yours', 'You can only change a tool you manage.', array( 'status' => 403 ) );
		}
		$week = (string) get_post_meta( $id, '_tdt_lw_week', true );
		if ( ! $week || strcmp( $week, tdt_lw_this_week() ) <= 0 ) {
			return new WP_Error( 'started', 'A launch that has started cannot be cancelled.', array( 'status' => 409 ) );
		}
		delete_post_meta( $id, '_tdt_lw_week' );
		delete_post_meta( $id, '_tdt_lw_last' );
		do_action( 'litespeed_purge_post', $id );
		return array( 'ok' => true );
	} ) );

	register_rest_route( 'tdt-lw/v1', '/badge', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => function ( $req ) {
		$id = absint( $req->get_param( 'tool' ) );
		if ( 'tool' !== get_post_type( $id ) ) { $id = 0; }
		header( 'Content-Type: image/svg+xml; charset=utf-8' );
		header( 'Cache-Control: public, max-age=86400' );
		header( 'Access-Control-Allow-Origin: *' );
		echo tdt_lw_badge_svg( $id, 'dark' === $req->get_param( 'theme' ) ); // phpcs:ignore -- built from escaped parts
		exit;
	} ) );

	$admin = function () { return current_user_can( 'manage_options' ); };
	register_rest_route( 'tdt-lw/v1', '/admin/status', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => function () {
		$k = tdt_lw_this_week();
		$b = tdt_lw_board_payload( $k );
		foreach ( $b['entries'] as &$e ) { $e['name'] = get_the_title( $e['id'] ); $e['scheduled'] = get_post_meta( $e['id'], '_tdt_lw_week', true ) === $k; }
		return array( 'cfg' => tdt_lw_cfg(), 'page' => tdt_lw_page_url(), 'this_week' => $b, 'next_week' => tdt_lw_scheduled( tdt_lw_shift( $k, 1 ) ), 'results' => array_slice( tdt_lw_results(), 0, 4, true ), 'cron' => wp_next_scheduled( 'tdt_lw_hourly' ) );
	} ) );
	/* Set a tool's vote count for a week (removing fake votes, or undoing a test). */
	register_rest_route( 'tdt-lw/v1', '/admin/adjust', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$id = absint( $req->get_param( 'id' ) ); $k = (string) $req->get_param( 'week' );
		if ( 'tool' !== get_post_type( $id ) || ! tdt_lw_valid_key( $k ) ) { return new WP_Error( 'bad', 'Need a tool id and a week.', array( 'status' => 400 ) ); }
		update_post_meta( $id, '_tdt_lw_v_' . $k, max( 0, (int) $req->get_param( 'votes' ) ) );
		return array( 'ok' => true, 'votes' => tdt_lw_votes( $id, $k ) );
	} ) );
	/* End-to-end check through the real routes, then puts everything back:
	   vote on this week's first entry, book it for next week as a pretend maker
	   (hello@ gets the real booking email), cancel, render every view. */
	register_rest_route( 'tdt-lw/v1', '/admin/selftest', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function () {
		$out = array(); $k = tdt_lw_this_week();
		$ids = tdt_lw_entries( $k );
		if ( ! $ids ) { return array( 'ok' => false, 'why' => 'no entries this week' ); }
		$id  = $ids[0]; $ip = tdt_lw_ip_hash();
		$v0  = tdt_lw_votes( $id, $k ); $tv0 = (int) get_post_meta( $id, 'tool_votes', true );
		$tvk = 'tdt_voted_' . $id . '_' . $ip; $had_tv = (bool) get_transient( $tvk );
		$dd  = 'tdt_lw_vd_' . md5( $k . '|' . $id . '|' . $ip ); delete_transient( $dd );
		$small = function ( $c ) { $c['min_entries'] = 1; return $c; }; // lets the test vote on a board that is still "opening soon"
		add_filter( 'tdt_lw_cfg', $small );
		$call = function ( $route, $body ) {
			$r = new WP_REST_Request( 'POST', '/tdt-lw/v1/' . $route );
			$r->set_header( 'content-type', 'application/json' ); $r->set_body( wp_json_encode( $body ) );
			$res = rest_do_request( $r ); return array( $res->get_status(), $res->get_data() );
		};
		$out['vote']       = $call( 'vote', array( 'id' => $id ) );
		$out['vote_again'] = $call( 'vote', array( 'id' => $id ) )[0];
		$out['vote_bad']   = $call( 'vote', array( 'id' => 1 ) )[0];
		$out['counted']    = tdt_lw_votes( $id, $k ) === $v0 + 1;
		update_post_meta( $id, '_tdt_lw_v_' . $k, $v0 ); update_post_meta( $id, 'tool_votes', $tv0 );
		delete_transient( $dd ); if ( ! $had_tv ) { delete_transient( $tvk ); }
		$out['vote_reverted'] = tdt_lw_votes( $id, $k ) === $v0;
		remove_filter( 'tdt_lw_cfg', $small );
		$out['vote_when_not_open'] = count( $ids ) < tdt_lw_cfg()['min_entries'] ? $call( 'vote', array( 'id' => $id ) )[0] : 'board is open';

		$keep = array( '_tdt_lw_week' => get_post_meta( $id, '_tdt_lw_week', true ), '_tdt_lw_email' => get_post_meta( $id, '_tdt_lw_email', true ), '_tdt_lw_last' => get_post_meta( $id, '_tdt_lw_last', true ) );
		$me = function () { return 'hello@thedesigntools.site'; };
		$tools = function () use ( $id ) { return array( $id ); };
		add_filter( 'tdt_lw_maker_email', $me ); add_filter( 'tdt_lw_maker_tools', $tools );
		foreach ( $keep as $mk => $mv ) { delete_post_meta( $id, $mk ); }
		$next = tdt_lw_shift( $k, 1 );
		$out['enter']       = $call( 'enter', array( 'tool' => $id, 'week' => $next ) );
		$out['on_next']     = in_array( $id, tdt_lw_scheduled( $next ), true );
		$out['enter_twice'] = $call( 'enter', array( 'tool' => $id, 'week' => $next ) )[0];
		$out['withdraw']    = $call( 'withdraw', array( 'tool' => $id ) )[0];
		$out['off_next']    = ! in_array( $id, tdt_lw_scheduled( $next ), true );
		remove_filter( 'tdt_lw_maker_email', $me ); remove_filter( 'tdt_lw_maker_tools', $tools );
		$out['enter_signed_out'] = $call( 'enter', array( 'tool' => $id, 'week' => $next ) )[0];
		foreach ( $keep as $mk => $mv ) { delete_post_meta( $id, $mk ); if ( '' !== $mv ) { update_post_meta( $id, $mk, $mv ); } }

		$out['board_html'] = strlen( do_shortcode( '[tdt_launch_week]' ) );
		$out['badge']      = false !== strpos( tdt_lw_badge_svg( $id, false ), '<svg' );
		$out['newsletter'] = tdt_lw_newsletter_text( tdt_lw_shift( $k, -1 ) );
		$out['tool']       = get_the_title( $id );
		return $out;
	} ) );
	register_rest_route( 'tdt-lw/v1', '/admin/finalize', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => function ( $req ) {
		$k = (string) $req->get_param( 'week' );
		if ( ! tdt_lw_valid_key( $k ) || strcmp( $k, tdt_lw_this_week() ) >= 0 ) { return new WP_Error( 'bad_week', 'Only a finished week can be closed.', array( 'status' => 400 ) ); }
		return tdt_lw_finalize( $k, (bool) $req->get_param( 'force' ) );
	} ) );
} );

/* ============================================================ the board */
/* Page design v2 (26 Sep 2026, after Diego: "ui looks bad"). v1 was a
   two-column layout, left-aligned under the theme's centred H1, with text
   sizes fighting the theme's `.entry-content p, li {16px}` rule. v2 follows
   the site's other pages (/for-makers/, /free-tools/): one centred column,
   centred intro, cards with the site's tokens. Every text rule is scoped
   `.tdt-lw .tdt-lw__x` (two classes) so it outranks `.entry-content p/li`
   without !important, and links/buttons reset the theme's margins. */

function tdt_lw_monogram( $id ) {
	$name  = wp_strip_all_tags( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) );
	return mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) );
}

function tdt_lw_logo_html( $id, $size = 'lg' ) {
	$hue  = function_exists( 'tdt_tool_hue' ) ? (int) tdt_tool_hue( $id ) : ( crc32( (string) $id ) % 360 );
	$logo = tdt_lw_logo( $id );
	$alt  = '';
	if ( $logo && ! get_the_post_thumbnail_url( $id, 'thumbnail' ) && function_exists( 'tdt_logo_url_alt' ) ) {
		$alt = tdt_logo_url_alt( (string) get_post_meta( $id, 'tool_url', true ) );
	}
	$img = $logo ? '<img src="' . esc_url( $logo ) . '" alt="" width="32" height="32" loading="lazy" decoding="async"' . ( $alt ? ' data-fb="' . esc_url( $alt ) . '"' : '' )
		. ' onerror="if(this.dataset.fb){this.src=this.dataset.fb;this.dataset.fb=\'\';}else{this.parentNode.classList.add(\'is-mono\');this.remove();}">' : '';
	return '<span class="tdt-lw__logo tdt-lw__logo--' . esc_attr( $size ) . ( $logo ? '' : ' is-mono' ) . '" style="--tint:' . $hue . '" aria-hidden="true">' . $img . '<b>' . esc_html( tdt_lw_monogram( $id ) ) . '</b></span>';
}

function tdt_lw_entry_html( $id, $key, $rank, $open, $sched ) {
	$name  = get_the_title( $id );
	$slug  = get_post_field( 'post_name', $id );
	$votes = tdt_lw_votes( $id, $key );
	$disc  = tdt_lw_discipline( $id );
	$tag   = in_array( $id, $sched, true )
		? '<span class="tdt-lw__tag tdt-lw__tag--launch" title="The maker booked this week to launch">Maker launch</span>'
		: '<span class="tdt-lw__tag" title="Added to the directory this week">New listing</span>';
	$paid  = tdt_lw_is_paid( $id ) ? '<span class="tdt-lw__tag" title="The maker paid for a Maker Verified listing. It does not move them up this board.">Verified maker</span>' : '';
	$medal = ( ! $open && $rank <= 3 && $votes > 0 ) ? ' tdt-lw__rank--' . (int) $rank : '';
	$share = '<button type="button" class="tdt-lw__share" data-url="' . esc_url( tdt_lw_page_url() . '#t-' . $slug ) . '" data-name="' . esc_attr( html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) ) . '">'
		. '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"/><path d="M16 6l-4-4-4 4"/><path d="M12 2v13"/></svg>Share</button>';
	$vote  = $open
		? '<button type="button" class="tdt-lw__vote" data-id="' . (int) $id . '" aria-label="Vote for ' . esc_attr( $name ) . ', ' . (int) $votes . ' votes"><span class="tdt-lw__arrow" aria-hidden="true">&#9650;</span><b>' . (int) $votes . '</b></button>'
		: '<span class="tdt-lw__vote is-closed" aria-label="' . (int) $votes . ' votes"><span class="tdt-lw__arrow" aria-hidden="true">&#9650;</span><b>' . (int) $votes . '</b></span>';
	return '<li class="tdt-lw__item" id="t-' . esc_attr( $slug ) . '" data-id="' . (int) $id . '">'
		. '<span class="tdt-lw__rank' . $medal . '">' . (int) $rank . '</span>'
		. '<a class="tdt-lw__logolink" href="' . esc_url( get_permalink( $id ) ) . '" tabindex="-1" aria-hidden="true">' . tdt_lw_logo_html( $id ) . '</a>'
		. '<div class="tdt-lw__main">'
		. '<p class="tdt-lw__nameline"><a class="tdt-lw__name" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $name ) . '</a>' . $tag . $paid . '</p>'
		. '<p class="tdt-lw__sum">' . esc_html( tdt_lw_summary( $id ) ) . '</p>'
		. '<p class="tdt-lw__meta">' . ( $disc ? '<span>' . esc_html( $disc ) . '</span><span class="tdt-lw__sep" aria-hidden="true">·</span>' : '' ) . $share . '</p>'
		. '</div>' . $vote . '</li>';
}

function tdt_lw_chips_html( $ids ) {
	$h = '<ul class="tdt-lw__chips">';
	foreach ( array_slice( $ids, 0, 8 ) as $id ) {
		$h .= '<li><a class="tdt-lw__chip" href="' . esc_url( get_permalink( $id ) ) . '">' . tdt_lw_logo_html( $id, 'sm' ) . '<span>' . esc_html( get_the_title( $id ) ) . '</span></a></li>';
	}
	return $h . '</ul>';
}

function tdt_lw_winners_html( $key, $title ) {
	$res = tdt_lw_results()[ $key ] ?? null;
	if ( ! $res || ( isset( $res['opened'] ) && ! $res['opened'] ) ) { return ''; }
	$rows = array_values( array_filter( $res['rows'], function ( $r ) { return $r['rank'] <= 3 && $r['votes'] > 0 && 'publish' === get_post_status( $r['id'] ); } ) );
	if ( ! $rows ) { return ''; }
	$h = '<section class="tdt-lw__section"><div class="tdt-lw__shead"><h2 class="tdt-lw__h2">' . esc_html( $title ) . '</h2><a class="tdt-lw__textlink" href="' . esc_url( tdt_lw_page_url( array( 'lw' => $key ) ) ) . '">Full results</a></div><ol class="tdt-lw__winners">';
	foreach ( $rows as $r ) {
		$h .= '<li class="tdt-lw__winner"><span class="tdt-lw__medal tdt-lw__rank--' . (int) $r['rank'] . '">' . esc_html( tdt_lw_rank_word( $r['rank'] ) ) . '</span>'
			. tdt_lw_logo_html( $r['id'], 'sm' ) . '<a class="tdt-lw__wname" href="' . esc_url( get_permalink( $r['id'] ) ) . '">' . esc_html( get_the_title( $r['id'] ) ) . '</a>'
			. '<span class="tdt-lw__wvotes">' . (int) $r['votes'] . ' votes</span></li>';
	}
	return $h . '</ol></section>';
}

/** The sign-in box a visitor sees (server-rendered so there is no "checking…" flash; JS swaps it for a maker). */
function tdt_lw_join_signed_out() {
	return '<div class="tdt-lw__joinrow"><div class="tdt-lw__jtext"><p class="tdt-lw__jt">Already listed here?</p>'
		. '<p class="tdt-lw__js">Sign in with the email you use for your tool. We email you a link, no password.</p></div>'
		. '<a class="tdt-lw__btn tdt-lw__btn--solid" href="' . esc_url( home_url( '/maker/' ) ) . '">Sign in to book</a></div>'
		. '<p class="tdt-lw__js tdt-lw__jfoot">Not listed yet? <a href="/submit-tool/">Submit your tool ($1.99)</a>. You can book a week once its page is live.</p>';
}

add_shortcode( 'tdt_launch_week', function () {
	$GLOBALS['tdt_lw_on_page'] = true;
	$c       = tdt_lw_cfg();
	$now     = tdt_lw_this_week();
	$req     = isset( $_GET['lw'] ) ? sanitize_text_field( wp_unslash( $_GET['lw'] ) ) : ''; // phpcs:ignore
	$key     = ( tdt_lw_valid_key( $req ) && strcmp( $req, $now ) < 0 ) ? $req : $now;
	$current = $key === $now;
	$open    = $current && $c['enabled'];
	$ids     = tdt_lw_entries( $key );
	$sched   = tdt_lw_scheduled( $key );
	list( , $end ) = tdt_lw_week_bounds( $key );
	$next    = tdt_lw_shift( $now, 1 );

	if ( $current ) {
		$public_ok = count( $ids ) >= $c['min_entries'];
	} else {
		$res       = tdt_lw_results()[ $key ] ?? null;
		$public_ok = $res ? ( ! isset( $res['opened'] ) || $res['opened'] ) : count( $ids ) >= $c['min_entries'];
	}
	$as_public = isset( $_GET['lw_view'] ) && 'public' === $_GET['lw_view']; // phpcs:ignore
	$preview   = ! $public_ok && current_user_can( 'edit_posts' ) && ! $as_public;
	$show      = $ids && ( $public_ok || $preview );
	$late      = ! tdt_lw_current_bookable(); // Thursday–Sunday

	$h = '<div class="tdt-lw" data-week="' . esc_attr( $key ) . '" data-rest="' . esc_url( rest_url( 'tdt-lw/v1/' ) ) . '">';

	/* ---- intro */
	if ( ! $c['enabled'] ) {
		$status = '<span class="tdt-lw__dot is-off"></span>Taking a short break';
		$lead   = 'Launch Week is paused for now. The directory and every tool page work as usual.';
	} elseif ( ! $current ) {
		$status = '<span class="tdt-lw__dot is-off"></span>Final results';
		$lead   = 'How visitors voted in ' . esc_html( tdt_lw_week_short( $key ) ) . '.';
	} elseif ( $show && $public_ok ) {
		$status = '<span class="tdt-lw__dot is-live"></span>Voting open<span class="tdt-lw__left" data-until="' . (int) $end->getTimestamp() . '"></span>';
		$lead   = 'New design tools launch here every week. Vote for the ones you would actually use. The top 3 get a badge for their site.';
	} elseif ( $late ) {
		$status = '<span class="tdt-lw__dot is-soon"></span>Next board opens Monday ' . esc_html( wp_date( 'j M', $end->getTimestamp() ) );
		$lead   = 'Every week, makers launch their design tools here and visitors vote. The top 3 get a badge for their site.';
	} else {
		$status = '<span class="tdt-lw__dot is-soon"></span>Opening soon';
		$lead   = 'Every week, makers launch their design tools here and visitors vote. The top 3 get a badge for their site.';
	}
	$h .= '<header class="tdt-lw__hero"><p class="tdt-lw__status">' . $status . '</p>'
		. '<p class="tdt-lw__lead">' . $lead . '</p>'
		. ( ( $show || ! $current || ! $late ) ? '<p class="tdt-lw__when">' . esc_html( tdt_lw_week_short( $key ) ) . ' · ' . esc_html( tdt_lw_week_label( $key ) ) . '</p>' : '' );
	if ( $c['enabled'] ) {
		$h .= '<p class="tdt-lw__actions">';
		if ( ! $current ) {
			$h .= '<a class="tdt-lw__btn tdt-lw__btn--solid" href="' . esc_url( tdt_lw_page_url() ) . '">See this week\'s board</a>';
		} elseif ( $show && $public_ok ) {
			$h .= '<a class="tdt-lw__btn tdt-lw__btn--solid" href="#board">Vote now</a><a class="tdt-lw__btn" href="#join">Launch your tool</a>';
		} else {
			$h .= '<a class="tdt-lw__btn tdt-lw__btn--solid" href="#join">Launch your tool</a><a class="tdt-lw__btn" href="/new-tools/">See new tools</a>';
		}
		$h .= '</p>';
	}
	$h .= '</header>';

	/* ---- the board, or the "starting soon" card */
	if ( $show ) {
		if ( $preview ) {
			$h .= '<p class="tdt-lw__note">Admin preview: visitors see "opening soon" until ' . (int) $c['min_entries'] . ' tools are on the board. <a href="' . esc_url( add_query_arg( 'lw_view', 'public' ) ) . '">See what visitors see</a></p>';
		}
		$h .= '<section class="tdt-lw__section" id="board"><div class="tdt-lw__shead"><h2 class="tdt-lw__h2">' . ( $current ? 'This week\'s launches' : 'Final ranking' ) . '</h2>'
			. '<span class="tdt-lw__count">' . count( $ids ) . ' tools</span></div><ol class="tdt-lw__list">';
		$rank = 0;
		foreach ( $ids as $id ) { $h .= tdt_lw_entry_html( $id, $key, ++$rank, $open && $public_ok, $sched ); }
		$h .= '</ol><p class="tdt-lw__fine">One vote per person per tool each week. Votes decide this board only: they never change a review, a drawback or a tool\'s place in the directory, and paid listings get no boost.</p></section>';
	} elseif ( $current && $c['enabled'] ) {
		$ghost = '<div class="tdt-lw__ghost" aria-hidden="true">';
		for ( $g = 1; $g <= 3; $g++ ) { $ghost .= '<div class="tdt-lw__grow"><span class="tdt-lw__gn">' . $g . '</span><span class="tdt-lw__glogo"></span><span class="tdt-lw__glines"><i></i><i></i></span><span class="tdt-lw__gvote">&#9650;</span></div>'; }
		$ghost .= '</div>';
		$h .= '<section class="tdt-lw__empty" id="board">' . $ghost;
		if ( $late ) {
			$booked = tdt_lw_scheduled( $next );
			$h .= '<p class="tdt-lw__ekicker">' . esc_html( tdt_lw_week_short( $next ) . ' · ' . tdt_lw_week_label( $next ) ) . '</p>'
				. '<h2 class="tdt-lw__eh">The next board opens Monday</h2>'
				. '<p class="tdt-lw__etext">Voting runs for the whole week, so launching early gives you the most time to collect votes.</p>'
				. '<p class="tdt-lw__etext tdt-lw__estrong"><span class="tdt-lw__opens" data-until="' . (int) $end->getTimestamp() . '"></span></p>'
				. ( $booked ? '<p class="tdt-lw__elabel">Already booked</p>' . tdt_lw_chips_html( $booked ) : '<p class="tdt-lw__etext tdt-lw__estrong">No tools booked yet. Be one of the first on it.</p>' )
				. '<p class="tdt-lw__actions"><a class="tdt-lw__btn tdt-lw__btn--solid" href="#join">Book ' . esc_html( preg_replace( '/, \d{4}$/', '', tdt_lw_week_short( $next ) ) ) . '</a></p>';
		} else {
			$need = max( 0, $c['min_entries'] - count( $ids ) );
			$pct  = $c['min_entries'] ? min( 100, (int) round( 100 * count( $ids ) / $c['min_entries'] ) ) : 100;
			$h .= '<p class="tdt-lw__ekicker">' . esc_html( tdt_lw_week_short( $key ) . ' · ' . tdt_lw_week_label( $key ) ) . '</p>'
				. '<h2 class="tdt-lw__eh">Voting opens at ' . (int) $c['min_entries'] . ' tools</h2>'
				. '<div class="tdt-lw__progress" role="img" aria-label="' . count( $ids ) . ' of ' . (int) $c['min_entries'] . ' tools"><span style="width:' . $pct . '%"></span></div>'
				. '<p class="tdt-lw__etext">' . count( $ids ) . ' of ' . (int) $c['min_entries'] . ' tools have joined. ' . ( 1 === $need ? 'One more and voting starts.' : $need . ' more and voting starts.' ) . '</p>'
				. ( $ids ? tdt_lw_chips_html( $ids ) : '' )
				. '<p class="tdt-lw__actions"><a class="tdt-lw__btn tdt-lw__btn--solid" href="#join">Add your tool</a></p>';
		}
		$h .= '</section>';
	} else {
		$h .= '<section class="tdt-lw__empty" id="board"><h2 class="tdt-lw__eh">Nothing launched that week</h2></section>';
	}

	/* ---- how it works + booking */
	if ( $c['enabled'] ) {
		$h .= '<section class="tdt-lw__section" id="join"><div class="tdt-lw__shead" id="how"><h2 class="tdt-lw__h2">Launch your tool</h2><span class="tdt-lw__count">Booking free · about 2 minutes</span></div>'
			. '<ol class="tdt-lw__steps">'
			. '<li class="tdt-lw__step"><span class="tdt-lw__n">1</span><p class="tdt-lw__st">Get a page</p><p class="tdt-lw__sd"><a href="/submit-tool/">Submit your tool</a> ($1.99), or <a href="/maker/">claim its page</a> if it is already listed.</p></li>'
			. '<li class="tdt-lw__step"><span class="tdt-lw__n">2</span><p class="tdt-lw__st">Pick a week</p><p class="tdt-lw__sd">Any week in the next month. One launch every ' . (int) $c['cooldown_days'] . ' days, so come back when you ship an update.</p></li>'
			. '<li class="tdt-lw__step"><span class="tdt-lw__n">3</span><p class="tdt-lw__st">Share your link</p><p class="tdt-lw__sd">Your own audience decides the result. We send you a ready-made post.</p></li>'
			. '</ol><div class="tdt-lw__join" data-maker-url="' . esc_url( home_url( '/maker/' ) ) . '">' . tdt_lw_join_signed_out() . '</div></section>';
	}

	/* ---- last week, archive */
	$h .= tdt_lw_winners_html( tdt_lw_shift( $now, -1 ), 'Last week\'s winners' );
	$past = array_keys( array_filter( tdt_lw_results(), function ( $w ) { return ! empty( $w['entries'] ) && ( ! isset( $w['opened'] ) || $w['opened'] ); } ) );
	if ( $past ) {
		$h .= '<nav class="tdt-lw__section tdt-lw__weeks" aria-label="Earlier weeks"><h2 class="tdt-lw__h2">Earlier weeks</h2><p class="tdt-lw__pills">';
		foreach ( array_slice( $past, 0, 8 ) as $pk ) {
			$h .= '<a href="' . esc_url( tdt_lw_page_url( array( 'lw' => $pk ) ) ) . '"' . ( $pk === $key ? ' aria-current="page"' : '' ) . '>' . esc_html( tdt_lw_week_short( $pk ) ) . '</a>';
		}
		$h .= '</p></nav>';
	}
	$h .= '<p class="tdt-lw__also">Looking for everything added to the directory this week? See <a href="/new-tools/">New tools this week</a>.</p>';
	return $h . '</div>';
} );

/* ================================================= CSS + JS for the board */

add_action( 'wp_head', function () {
	if ( ! is_page() ) { return; }
	$post = get_post();
	if ( ! $post || false === strpos( (string) $post->post_content . (string) get_post_meta( $post->ID, '_elementor_data', true ), 'tdt_launch_week' ) ) { return; }
	?>
<style id="tdt-lw-css">
.tdt-lw{--lw-ok:#3F8A68;--lw-soon:#A7823A;--lw-r:16px;max-width:760px;margin:0 auto 24px;color:var(--ink,#171717);font-size:15px;line-height:1.5}
.tdt-lw a,.tdt-lw button{margin:0!important} /* the theme gives every link and button a bottom margin */
.tdt-lw .tdt-lw__h2{margin:0;font-family:var(--font-display);font-size:var(--fs-xl,22px);line-height:1.25;font-weight:700;letter-spacing:-.01em}
.tdt-lw .tdt-lw__section{margin:40px 0 0}
.tdt-lw .tdt-lw__shead{display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin:0 0 14px}
.tdt-lw .tdt-lw__count{font-size:var(--fs-sm,13px);color:var(--sub,#5A5A63);white-space:nowrap}
.tdt-lw .tdt-lw__textlink{font-size:var(--fs-sm,13px);font-weight:600;color:var(--ink,#171717);text-decoration:underline;text-underline-offset:3px}

/* intro */
.tdt-lw .tdt-lw__hero{max-width:600px;margin:0 auto;text-align:center}
.tdt-lw .tdt-lw__status{display:inline-flex;align-items:center;gap:8px;margin:0;padding:6px 14px;border:1px solid var(--line,#E6E6E6);border-radius:999px;background:var(--paper,#fff);font-size:var(--fs-sm,13px);font-weight:600;line-height:1.3;color:var(--ink-2,#3F3F42)}
.tdt-lw .tdt-lw__left{font-weight:500;color:var(--sub,#5A5A63)}
.tdt-lw .tdt-lw__left:not(:empty)::before{content:"·";margin:0 6px 0 0}
.tdt-lw__dot{width:8px;height:8px;border-radius:50%;background:var(--faint,#71717A);flex:none}
.tdt-lw__dot.is-live{background:var(--lw-ok);box-shadow:0 0 0 3px color-mix(in srgb,var(--lw-ok) 18%,transparent)}
.tdt-lw__dot.is-soon{background:var(--lw-soon);box-shadow:0 0 0 3px color-mix(in srgb,var(--lw-soon) 18%,transparent)}
.tdt-lw .tdt-lw__lead{margin:16px 0 6px;font-size:var(--fs-lg,19px);line-height:1.5;color:var(--ink-2,#3F3F42)}
.tdt-lw .tdt-lw__when{margin:0;font-size:var(--fs-sm,13px);color:var(--sub,#5A5A63)}
.tdt-lw .tdt-lw__actions{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin:20px 0 0}
.tdt-lw .tdt-lw__btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 20px;border-radius:999px;border:1px solid var(--line,#E6E6E6);background:var(--paper,#fff)!important;color:var(--ink,#171717)!important;font:inherit;font-size:15px;font-weight:600;line-height:1;text-decoration:none!important;cursor:pointer;transition:border-color .15s,opacity .15s}
.tdt-lw .tdt-lw__btn:hover{border-color:var(--ink,#171717)}
.tdt-lw .tdt-lw__btn--solid{background:var(--solid,#171717)!important;border-color:var(--solid,#171717);color:var(--solid-ink,#fff)!important}
.tdt-lw .tdt-lw__btn--solid:hover{opacity:.88}
.tdt-lw .tdt-lw__note{margin:28px 0 0;padding:10px 14px;border-radius:12px;background:var(--wash,#FAFAFB);border:1px dashed var(--line,#E6E6E6);font-size:var(--fs-sm,13px);color:var(--sub,#5A5A63)}
.tdt-lw .tdt-lw__note a{color:var(--ink,#171717);text-decoration:underline}

/* board rows */
.tdt-lw .tdt-lw__list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
.tdt-lw .tdt-lw__item{display:grid;grid-template-columns:20px 52px minmax(0,1fr) 64px;gap:14px;align-items:center;margin:0;padding:14px 14px 14px 12px;border:1px solid var(--line,#E6E6E6);border-radius:var(--lw-r);background:var(--paper,#fff);font-size:15px;line-height:1.5;scroll-margin-top:120px;transition:border-color .15s,box-shadow .15s}
.tdt-lw .tdt-lw__item:hover{border-color:color-mix(in srgb,var(--ink,#171717) 22%,var(--line,#E6E6E6));box-shadow:0 2px 12px rgba(0,0,0,.04)}
.tdt-lw .tdt-lw__item:target{border-color:var(--ink,#171717)}
.tdt-lw .tdt-lw__rank{font-family:var(--font-display);font-size:15px;font-weight:700;color:var(--faint,#71717A);text-align:center;font-variant-numeric:tabular-nums}
.tdt-lw .tdt-lw__rank--1{color:#9A7B2F}.tdt-lw .tdt-lw__rank--2{color:#6E7480}.tdt-lw .tdt-lw__rank--3{color:#8C5A3C}
.tdt-lw .tdt-lw__logolink{display:block;text-decoration:none!important;line-height:0}
.tdt-lw__logo{position:relative;display:inline-flex;align-items:center;justify-content:center;flex:none;overflow:hidden;border:1px solid var(--line,#E6E6E6);background:color-mix(in srgb,hsl(var(--tint,220) 45% 55%) 12%,var(--paper,#fff))}
.tdt-lw__logo--lg{width:52px;height:52px;border-radius:14px}
.tdt-lw__logo--sm{width:24px;height:24px;border-radius:7px}
.tdt-lw__logo img{width:60%;height:60%;object-fit:contain;margin:0!important;border-radius:4px}
.tdt-lw__logo b{display:none;font-family:var(--font-display);font-weight:700;color:hsl(var(--tint,220) 30% 42%)}
.tdt-lw__logo--lg b{font-size:20px}.tdt-lw__logo--sm b{font-size:11px}
.tdt-lw__logo.is-mono b{display:block}
.tdt-lw .tdt-lw__main{min-width:0}
.tdt-lw .tdt-lw__nameline{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;margin:0;font-size:15px;line-height:1.3}
.tdt-lw .tdt-lw__name{font-family:var(--font-display);font-size:17px;font-weight:700;color:var(--ink,#171717)!important;text-decoration:none!important}
.tdt-lw .tdt-lw__name:hover{text-decoration:underline!important;text-underline-offset:3px}
.tdt-lw .tdt-lw__tag{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:var(--wash,#FAFAFB);border:1px solid var(--line,#E6E6E6);font-size:11px;font-weight:600;line-height:1.4;color:var(--sub,#5A5A63);white-space:nowrap}
.tdt-lw .tdt-lw__tag--launch{color:var(--ink-2,#3F3F42);border-color:color-mix(in srgb,var(--ink,#171717) 25%,var(--line,#E6E6E6))}
.tdt-lw .tdt-lw__sum{margin:4px 0 0;font-size:14px;line-height:1.5;color:var(--ink-2,#3F3F42);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.tdt-lw .tdt-lw__meta{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;margin:6px 0 0;font-size:12px;line-height:1.4;color:var(--sub,#5A5A63)}
.tdt-lw .tdt-lw__sep{color:var(--faint,#71717A)}
.tdt-lw .tdt-lw__share{display:inline-flex;align-items:center;gap:4px;padding:0;border:0;background:none!important;box-shadow:none!important;color:var(--sub,#5A5A63)!important;font:inherit;font-size:12px;font-weight:600;cursor:pointer}
.tdt-lw .tdt-lw__share:hover{color:var(--ink,#171717)!important}
.tdt-lw .tdt-lw__vote{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;width:64px;height:64px;padding:0;border:1px solid var(--line,#E6E6E6);border-radius:14px;background:var(--paper,#fff)!important;box-shadow:none!important;color:var(--ink,#171717)!important;font:inherit;cursor:pointer;transition:border-color .15s,background .15s,transform .15s}
.tdt-lw .tdt-lw__vote b{font-family:var(--font-display);font-size:17px;font-weight:700;line-height:1;font-variant-numeric:tabular-nums}
.tdt-lw .tdt-lw__arrow{font-size:11px;line-height:1;color:var(--faint,#71717A)}
.tdt-lw button.tdt-lw__vote:hover{border-color:var(--ink,#171717)}
.tdt-lw button.tdt-lw__vote:focus-visible{outline:2px solid var(--ink,#171717);outline-offset:2px}
.tdt-lw .tdt-lw__vote.is-voted{border-color:var(--ink,#171717);background:var(--wash,#FAFAFB)!important;cursor:default}
.tdt-lw .tdt-lw__vote.is-voted .tdt-lw__arrow{color:var(--ink,#171717)}
.tdt-lw .tdt-lw__vote.is-closed{cursor:default;background:var(--wash,#FAFAFB)!important}
.tdt-lw .tdt-lw__vote.is-bump{transform:scale(1.07)}
.tdt-lw .tdt-lw__fine{margin:14px 0 0;font-size:var(--fs-sm,13px);line-height:1.55;color:var(--sub,#5A5A63);text-align:center}

/* "opening soon" */
.tdt-lw .tdt-lw__empty{margin:36px 0 0;padding:32px 24px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-lg,20px);background:var(--paper,#fff);text-align:center}
.tdt-lw .tdt-lw__ekicker{margin:0 0 6px;font-size:var(--fs-sm,13px);font-weight:600;color:var(--sub,#5A5A63)}
.tdt-lw .tdt-lw__eh{margin:0 0 10px;font-family:var(--font-display);font-size:var(--fs-2xl,28px);line-height:1.2;font-weight:700;letter-spacing:-.01em}
.tdt-lw .tdt-lw__etext{max-width:460px;margin:0 auto;font-size:15px;line-height:1.55;color:var(--ink-2,#3F3F42)}
.tdt-lw .tdt-lw__estrong{margin-top:14px;font-weight:600}
.tdt-lw .tdt-lw__opens{font-weight:600;color:var(--ink,#171717);white-space:nowrap}
.tdt-lw .tdt-lw__ghost{display:flex;flex-direction:column;gap:6px;max-width:420px;margin:0 auto 22px}
.tdt-lw .tdt-lw__grow{display:grid;grid-template-columns:14px 30px minmax(0,1fr) 30px;gap:10px;align-items:center;padding:8px 10px;border:1px dashed color-mix(in srgb,var(--ink,#171717) 18%,var(--line,#E6E6E6));border-radius:12px;text-align:left}
.tdt-lw .tdt-lw__grow:nth-child(2){opacity:.7}.tdt-lw .tdt-lw__grow:nth-child(3){opacity:.45}
.tdt-lw .tdt-lw__gn{font-family:var(--font-display);font-size:12px;font-weight:700;color:var(--faint,#71717A);text-align:center}
.tdt-lw .tdt-lw__glogo{width:30px;height:30px;border-radius:8px;background:var(--line,#E6E6E6)}
.tdt-lw .tdt-lw__glines{display:flex;flex-direction:column;gap:5px}
.tdt-lw .tdt-lw__glines i{display:block;height:7px;border-radius:4px;background:var(--line,#E6E6E6)}
.tdt-lw .tdt-lw__glines i:first-child{width:45%;background:color-mix(in srgb,var(--ink,#171717) 16%,var(--line,#E6E6E6))}
.tdt-lw .tdt-lw__glines i:last-child{width:80%}
.tdt-lw .tdt-lw__gvote{display:flex;align-items:center;justify-content:center;width:30px;height:30px;border:1px solid var(--line,#E6E6E6);border-radius:8px;font-size:9px;font-style:normal;color:var(--faint,#71717A)}
.tdt-lw .tdt-lw__elabel{margin:20px 0 8px;font-size:12px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--faint,#71717A)}
.tdt-lw .tdt-lw__progress{width:min(280px,100%);height:8px;margin:6px auto 12px;border-radius:999px;background:var(--line,#E6E6E6);overflow:hidden}
.tdt-lw .tdt-lw__progress span{display:block;height:100%;border-radius:999px;background:var(--lw-soon)}
.tdt-lw .tdt-lw__chips{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:14px 0 0;padding:0;list-style:none}
.tdt-lw .tdt-lw__chips li{margin:0;font-size:14px;line-height:1.3}
.tdt-lw .tdt-lw__chip{display:inline-flex;align-items:center;gap:8px;padding:5px 12px 5px 6px;border:1px solid var(--line,#E6E6E6);border-radius:999px;background:var(--wash,#FAFAFB);font-size:14px;font-weight:600;color:var(--ink,#171717)!important;text-decoration:none!important}
.tdt-lw .tdt-lw__chip:hover{border-color:var(--ink,#171717)}

/* how it works + booking */
.tdt-lw .tdt-lw__steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0;padding:0;list-style:none;counter-reset:none}
.tdt-lw .tdt-lw__step{margin:0;padding:16px;border:1px solid var(--line,#E6E6E6);border-radius:var(--lw-r);background:var(--paper,#fff);font-size:14px;line-height:1.5}
.tdt-lw .tdt-lw__n{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;margin:0 0 10px;border-radius:50%;border:1px solid var(--line,#E6E6E6);background:var(--wash,#FAFAFB);font-family:var(--font-display);font-size:14px;font-weight:700}
.tdt-lw .tdt-lw__st{margin:0 0 4px;font-family:var(--font-display);font-size:16px;font-weight:700;line-height:1.3;color:var(--ink,#171717)}
.tdt-lw .tdt-lw__sd{margin:0;font-size:14px;line-height:1.5;color:var(--ink-2,#3F3F42)}
.tdt-lw .tdt-lw__sd a,.tdt-lw .tdt-lw__js a,.tdt-lw .tdt-lw__also a,.tdt-lw .tdt-lw__msg a{color:var(--ink,#171717)!important;text-decoration:underline!important;text-underline-offset:3px;text-decoration-color:color-mix(in srgb,var(--ink,#171717) 35%,transparent)!important}
.tdt-lw .tdt-lw__join{margin:10px 0 0;padding:18px 20px;border:1px solid var(--line,#E6E6E6);border-radius:var(--lw-r);background:var(--wash,#FAFAFB)}
.tdt-lw .tdt-lw__joinrow{display:flex;align-items:center;justify-content:space-between;gap:16px}
.tdt-lw .tdt-lw__jt{margin:0 0 2px;font-size:15px;font-weight:700;line-height:1.35;color:var(--ink,#171717)}
.tdt-lw .tdt-lw__js{margin:0;font-size:14px;line-height:1.5;color:var(--ink-2,#3F3F42)}
.tdt-lw .tdt-lw__jfoot{margin:12px 0 0;padding:12px 0 0;border-top:1px solid var(--line,#E6E6E6)}
.tdt-lw .tdt-lw__joinrow .tdt-lw__btn{flex:none}
.tdt-lw .tdt-lw__form{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr) auto;gap:10px;align-items:end;margin:0}
.tdt-lw .tdt-lw__field{margin:0}
.tdt-lw .tdt-lw__field label{display:block;margin:0 0 4px;font-size:12px;font-weight:600;color:var(--sub,#5A5A63)}
.tdt-lw .tdt-lw__field select{width:100%;min-height:44px;margin:0;padding:0 10px;border:1px solid var(--control-line,#8A8A94);border-radius:10px;background:var(--paper,#fff);color:var(--ink,#171717);font:inherit;font-size:16px}
.tdt-lw .tdt-lw__msg{margin:10px 0 0;font-size:14px;line-height:1.5;color:var(--ink-2,#3F3F42)}
.tdt-lw .tdt-lw__msg:empty{display:none}
.tdt-lw .tdt-lw__msg.is-bad{color:#9B3B3B}
.tdt-lw .tdt-lw__booked{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;margin:0 0 10px;padding:0 0 10px;border-bottom:1px solid var(--line,#E6E6E6);font-size:14px}
.tdt-lw .tdt-lw__kit textarea{width:100%;min-height:88px;margin:6px 0 10px;padding:10px 12px;border:1px solid var(--line,#E6E6E6);border-radius:10px;background:var(--paper,#fff);color:var(--ink,#171717);font:inherit;font-size:14px;line-height:1.5}
.tdt-lw .tdt-lw__kitlinks{display:flex;flex-wrap:wrap;gap:8px;margin:0}

/* winners + archive */
.tdt-lw .tdt-lw__winners{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0;padding:0;list-style:none}
.tdt-lw .tdt-lw__winner{display:flex;align-items:center;gap:8px;margin:0;padding:12px 14px;border:1px solid var(--line,#E6E6E6);border-radius:var(--lw-r);background:var(--paper,#fff);font-size:14px;line-height:1.3;min-width:0}
.tdt-lw .tdt-lw__medal{font-family:var(--font-display);font-weight:700;font-size:15px}
.tdt-lw .tdt-lw__wname{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600;color:var(--ink,#171717)!important;text-decoration:none!important}
.tdt-lw .tdt-lw__wvotes{font-size:12px;color:var(--sub,#5A5A63);white-space:nowrap}
.tdt-lw .tdt-lw__weeks .tdt-lw__h2{margin:0 0 12px}
.tdt-lw .tdt-lw__pills{display:flex;flex-wrap:wrap;gap:8px;margin:0}
.tdt-lw .tdt-lw__pills a{padding:6px 12px;border:1px solid var(--line,#E6E6E6);border-radius:999px;background:var(--paper,#fff);font-size:13px;font-weight:600;color:var(--ink,#171717)!important;text-decoration:none!important}
.tdt-lw .tdt-lw__pills a[aria-current]{border-color:var(--ink,#171717)}
.tdt-lw .tdt-lw__also{margin:40px 0 0;font-size:var(--fs-sm,13px);color:var(--sub,#5A5A63);text-align:center}
.tdt-lw__toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:99999;padding:10px 18px;border-radius:999px;background:var(--solid,#171717);color:var(--solid-ink,#fff);font-size:14px;font-weight:600;box-shadow:0 8px 28px rgba(0,0,0,.18)}

@media (max-width:640px){
 .tdt-lw .tdt-lw__lead{font-size:17px}
 .tdt-lw .tdt-lw__section{margin-top:32px}
 .tdt-lw .tdt-lw__item{grid-template-columns:44px minmax(0,1fr) 56px;gap:12px;padding:12px}
 .tdt-lw .tdt-lw__rank{display:none}
 .tdt-lw__logo--lg{width:44px;height:44px;border-radius:12px}
 .tdt-lw .tdt-lw__name{font-size:16px}
 .tdt-lw .tdt-lw__vote{width:56px;height:60px}
 .tdt-lw .tdt-lw__steps,.tdt-lw .tdt-lw__winners{grid-template-columns:1fr}
 .tdt-lw .tdt-lw__step{display:grid;grid-template-columns:28px minmax(0,1fr);column-gap:12px;padding:14px}
 .tdt-lw .tdt-lw__n{grid-row:span 2;margin:0}
 .tdt-lw .tdt-lw__joinrow{flex-direction:column;align-items:stretch;text-align:left}
 .tdt-lw .tdt-lw__form{grid-template-columns:1fr}
 .tdt-lw .tdt-lw__empty{padding:26px 16px}
 .tdt-lw .tdt-lw__eh{font-size:24px}
}
</style>
	<?php
} );

add_action( 'wp_footer', function () {
	if ( empty( $GLOBALS['tdt_lw_on_page'] ) ) { return; }
	?>
<script id="tdt-lw-js">
(function () {
	var root = document.querySelector('.tdt-lw');
	if (!root) { return; }
	var api = root.getAttribute('data-rest'), week = root.getAttribute('data-week');
	var store = {
		get: function () { try { return JSON.parse(localStorage.getItem('tdt_lw_voted') || '{}'); } catch (e) { return {}; } },
		add: function (id) { try { var s = this.get(); s[week] = (s[week] || []).concat([id]); localStorage.setItem('tdt_lw_voted', JSON.stringify(s)); } catch (e) {} }
	};
	function toast(msg) {
		var t = document.createElement('div'); t.className = 'tdt-lw__toast'; t.setAttribute('role', 'status'); t.textContent = msg;
		document.body.appendChild(t); setTimeout(function () { t.remove(); }, 2600);
	}
	function post(path, body) {
		return fetch(api + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
	}
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

	/* Countdowns: "1 day 10 h left" in the status pill, "Opens in …" on the soon card. */
	function span(s) {
		var d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
		if (d > 0) { return d + (d === 1 ? ' day ' : ' days ') + h + ' h'; }
		if (h > 0) { return h + ' h ' + m + ' min'; }
		return Math.max(1, m) + ' min';
	}
	function tick() {
		var now = Math.floor(Date.now() / 1000);
		root.querySelectorAll('[data-until]').forEach(function (el) {
			var s = Math.max(0, parseInt(el.getAttribute('data-until'), 10) - now);
			el.textContent = el.classList.contains('tdt-lw__opens') ? 'Opens in ' + span(s) + '.' : span(s) + ' left';
		});
	}
	tick(); setInterval(tick, 30000);

	/* Voted state from this browser */
	var mine = store.get()[week] || [];
	root.querySelectorAll('button.tdt-lw__vote').forEach(function (b) {
		if (mine.indexOf(+b.dataset.id) > -1) { b.classList.add('is-voted'); b.setAttribute('aria-pressed', 'true'); }
	});

	/* Live counts (the page itself is cached) */
	if (root.querySelector('.tdt-lw__list')) {
		fetch(api + 'board?week=' + encodeURIComponent(week) + '&_=' + Date.now(), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); }).then(function (d) {
				(d.entries || []).forEach(function (e) {
					var b = root.querySelector('.tdt-lw__item[data-id="' + e.id + '"] .tdt-lw__vote b');
					if (b) { b.textContent = e.votes; }
				});
			}).catch(function () {});
	}

	/* Voting + sharing */
	root.addEventListener('click', function (ev) {
		var b = ev.target.closest('button.tdt-lw__vote');
		if (b) {
			if (b.classList.contains('is-voted') || b.disabled) { return; }
			b.disabled = true;
			post('vote', { id: +b.dataset.id }).then(function (res) {
				b.disabled = false;
				if (res.ok || (res.j && res.j.code === 'already_voted')) {
					b.classList.add('is-voted', 'is-bump'); b.setAttribute('aria-pressed', 'true');
					setTimeout(function () { b.classList.remove('is-bump'); }, 180);
					if (res.ok) { b.querySelector('b').textContent = res.j.votes; toast('Thanks for voting'); }
					else { toast('You already voted for this one'); }
					store.add(+b.dataset.id);
				} else { toast((res.j && res.j.message) || 'Could not vote right now. Please try again.'); }
			}).catch(function () { b.disabled = false; toast('Could not vote right now. Please try again.'); });
			return;
		}
		var s = ev.target.closest('.tdt-lw__share');
		if (s) {
			var url = s.dataset.url, text = 'Vote for ' + s.dataset.name + ' on Launch Week at The Design Tools';
			if (navigator.share) { navigator.share({ title: s.dataset.name, text: text, url: url }).catch(function () {}); }
			else if (navigator.clipboard) { navigator.clipboard.writeText(url).then(function () { toast('Link copied'); }); }
			else { window.prompt('Copy this link', url); }
		}
	});

	/* Booking box: the signed-out version is in the page; a signed-in maker gets the form. */
	var join = root.querySelector('.tdt-lw__join');
	function kit(r) {
		var text = 'We just launched ' + r.name + ' on The Design Tools Launch Week. If you find it useful, a vote would mean a lot: ' + r.share;
		return '<div class="tdt-lw__kit"><p class="tdt-lw__jt">' + esc(r.name) + ' is booked for ' + esc(r.short) + '</p>'
			+ '<p class="tdt-lw__js">' + esc(r.label) + '. We emailed you the details. Share this on launch day:</p>'
			+ '<textarea id="tdt-lw-post" readonly aria-label="Your launch post">' + esc(text) + '</textarea>'
			+ '<p class="tdt-lw__kitlinks"><button type="button" class="tdt-lw__btn tdt-lw__btn--solid" data-copy="#tdt-lw-post">Copy post</button>'
			+ '<a class="tdt-lw__btn" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text=' + encodeURIComponent(text) + '">Post on X</a>'
			+ '<a class="tdt-lw__btn" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(r.share) + '">LinkedIn</a></p></div>';
	}
	function renderJoin(me) {
		if (!me || !me.signed_in) { return; } // keep the server-rendered sign-in box
		if (!me.tools.length) {
			join.innerHTML = '<p class="tdt-lw__jt">No tool page is linked to ' + esc(me.email) + ' yet</p>'
				+ '<p class="tdt-lw__js"><a href="/submit-tool/">Submit your tool</a> or <a href="' + esc(join.dataset.makerUrl) + '">claim its page</a>, then come back here to pick a week.</p>';
			return;
		}
		var booked = me.tools.filter(function (t) { return t.booked && t.blocked; });
		var free = me.tools.filter(function (t) { return !t.blocked; });
		var h = '';
		booked.forEach(function (t) {
			h += '<p class="tdt-lw__booked"><strong>' + esc(t.name) + '</strong><span>' + esc(t.blocked) + '</span>'
				+ (t.booked > week ? '<button type="button" class="tdt-lw__share" data-withdraw="' + t.id + '">Cancel</button>' : '') + '</p>';
		});
		if (free.length) {
			h += '<p class="tdt-lw__jt">Book a launch week</p><p class="tdt-lw__js" style="margin-bottom:12px">Signed in as ' + esc(me.email) + '.</p>'
				+ '<form class="tdt-lw__form"><p class="tdt-lw__field"><label for="tdt-lw-tool">Tool</label><select id="tdt-lw-tool" required>'
				+ free.map(function (t) { return '<option value="' + t.id + '">' + esc(t.name) + '</option>'; }).join('')
				+ '</select></p><p class="tdt-lw__field"><label for="tdt-lw-week">Week</label><select id="tdt-lw-week" required>'
				+ me.weeks.map(function (w) { return '<option value="' + esc(w.week) + '"' + (w.left < 1 ? ' disabled' : '') + '>' + esc(w.label) + (w.now ? ' (this week)' : '') + (w.left < 1 ? ' · full' : '') + '</option>'; }).join('')
				+ '</select></p><button type="submit" class="tdt-lw__btn tdt-lw__btn--solid">Book my launch</button></form><p class="tdt-lw__msg" aria-live="polite"></p>';
		} else if (!booked.length) {
			h += me.tools.map(function (t) { return '<p class="tdt-lw__booked"><strong>' + esc(t.name) + '</strong><span>' + esc(t.blocked) + '</span></p>'; }).join('');
		}
		join.innerHTML = h;
	}
	function loadMe() {
		fetch(api + 'me?_=' + Date.now(), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
			.then(renderJoin).catch(function () {});
	}
	if (join) {
		loadMe();
		join.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var f = ev.target, msg = join.querySelector('.tdt-lw__msg'), btn = f.querySelector('button[type=submit]');
			btn.disabled = true; msg.className = 'tdt-lw__msg'; msg.textContent = 'Booking…';
			post('enter', { tool: +f.querySelector('#tdt-lw-tool').value, week: f.querySelector('#tdt-lw-week').value }).then(function (res) {
				btn.disabled = false;
				if (res.ok) { join.innerHTML = kit(res.j); }
				else { msg.className = 'tdt-lw__msg is-bad'; msg.textContent = (res.j && res.j.message) || 'Could not book. Please try again.'; }
			}).catch(function () { btn.disabled = false; msg.className = 'tdt-lw__msg is-bad'; msg.textContent = 'Could not book. Please try again.'; });
		});
		join.addEventListener('click', function (ev) {
			var c = ev.target.closest('[data-copy]');
			if (c) { var t = join.querySelector(c.dataset.copy); t.select(); try { navigator.clipboard.writeText(t.value); } catch (e) { document.execCommand('copy'); } toast('Copied'); return; }
			var w = ev.target.closest('[data-withdraw]');
			if (w && window.confirm('Cancel this launch?')) {
				post('withdraw', { tool: +w.dataset.withdraw }).then(function (res) {
					if (res.ok) { toast('Launch cancelled'); loadMe(); } else { toast((res.j && res.j.message) || 'Could not cancel.'); }
				});
			}
		});
	}
})();
</script>
	<?php
}, 30 );

/* ======================================================= tool page note */

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'tool' ) || ! in_the_loop() || ! is_main_query() || ! tdt_lw_cfg()['enabled'] ) { return $content; }
	$id  = get_the_ID();
	$now = tdt_lw_this_week();
	$note = '';
	if ( tdt_lw_is_entry( $id, $now ) ) {
		$note = '<a class="tdt-lw-note" href="' . esc_url( tdt_lw_page_url() . '#t-' . get_post_field( 'post_name', $id ) ) . '"><span aria-hidden="true">&#9650;</span> On Launch Week right now. <strong>Vote for it</strong></a>';
	} else {
		$aw = tdt_lw_awards( $id );
		if ( $aw ) {
			$a    = $aw[0];
			$note = '<a class="tdt-lw-note" href="' . esc_url( tdt_lw_page_url( array( 'lw' => $a['week'] ) ) ) . '"><span aria-hidden="true">&#9733;</span> <strong>' . esc_html( tdt_lw_rank_word( $a['rank'] ) ) . ' on Launch Week</strong>, ' . esc_html( tdt_lw_week_short( $a['week'] ) ) . '</a>';
		}
	}
	if ( ! $note ) { return $content; }
	return '<style>.tdt-lw-note{display:inline-flex;gap:6px;align-items:center;margin:0 0 14px;padding:6px 14px;border:1px solid var(--line,#E6E6E6);border-radius:999px;font-size:14px;color:var(--ink,#171717)!important;text-decoration:none!important;background:var(--wash,#F7F7F8)}.tdt-lw-note:hover{border-color:var(--ink,#171717)}</style>' . $note . $content;
}, 17 );

/* On the maker dashboard (/maker/), a short pointer to Launch Week. */
add_filter( 'do_shortcode_tag', function ( $out, $tag ) {
	if ( 'tdt_maker' !== $tag || ! tdt_lw_cfg()['enabled'] ) { return $out; }
	return $out . '<div style="margin:24px 0 0;padding:16px 18px;border:1px solid var(--line,#E6E6E6);border-radius:14px"><strong>Launch Week</strong>: put your tool on a weekly board where people vote. The top 3 get a badge and a newsletter spot. <a href="' . esc_url( tdt_lw_page_url() . '#join' ) . '">Book a week</a></div>';
}, 10, 2 );

/* ======================================================== admin screen */

add_action( 'admin_menu', function () {
	add_submenu_page( 'tdt-dashboard', 'Launch Week', 'Launch Week', 'manage_options', 'tdt-launch-week', 'tdt_lw_admin_page' );
}, 20 );

add_filter( 'tdt_dash_tasks', function ( $t ) {
	$row = array( 'Launch Week (weekly vote board)', admin_url( 'admin.php?page=tdt-launch-week' ), 'launch week vote board product hunt makers winners badge upvote', 'See this week\'s board, add a tool, change the rules' );
	if ( isset( $t['Automations &amp; growth'] ) ) { $t['Automations &amp; growth'][] = $row; } else { $t['Launch Week'] = array( $row ); }
	return $t;
} );

add_action( 'admin_post_tdt_lw_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_lw_admin' );
	$do   = sanitize_key( $_POST['do'] ?? '' );
	$note = 'saved';
	if ( 'settings' === $do ) {
		$c = tdt_lw_cfg();
		foreach ( array( 'min_entries', 'max_per_week', 'cooldown_days', 'weeks_ahead' ) as $k ) { $c[ $k ] = max( 0, (int) ( $_POST[ $k ] ?? $c[ $k ] ) ); }
		$c['enabled']  = empty( $_POST['enabled'] ) ? 0 : 1;
		$c['auto_new'] = empty( $_POST['auto_new'] ) ? 0 : 1;
		update_option( TDT_LW_OPT, $c, false );
		do_action( 'litespeed_purge_post', $c['page_id'] );
	} elseif ( 'add' === $do ) {
		$title = sanitize_text_field( wp_unslash( $_POST['tool'] ?? '' ) );
		$week  = sanitize_text_field( wp_unslash( $_POST['week'] ?? '' ) );
		$found = get_posts( array( 'post_type' => 'tool', 'post_status' => 'publish', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( ! $found && ctype_digit( $title ) && 'tool' === get_post_type( (int) $title ) ) { $found = array( (int) $title ); }
		if ( $found && tdt_lw_valid_key( $week ) ) {
			update_post_meta( $found[0], '_tdt_lw_week', $week );
			update_post_meta( $found[0], '_tdt_lw_last', tdt_lw_week_bounds( $week )[0]->getTimestamp() );
			delete_post_meta( $found[0], '_tdt_lw_hidden' );
			do_action( 'litespeed_purge_post', $found[0] );
		} else { $note = 'notfound'; }
	} elseif ( 'remove' === $do || 'hide' === $do || 'unhide' === $do ) {
		$id = absint( $_POST['id'] ?? 0 );
		if ( 'remove' === $do ) { delete_post_meta( $id, '_tdt_lw_week' ); delete_post_meta( $id, '_tdt_lw_last' ); }
		elseif ( 'hide' === $do ) { update_post_meta( $id, '_tdt_lw_hidden', 1 ); }
		else { delete_post_meta( $id, '_tdt_lw_hidden' ); }
		do_action( 'litespeed_purge_post', $id );
	}
	do_action( 'litespeed_purge_post', tdt_lw_cfg()['page_id'] );
	wp_safe_redirect( admin_url( 'admin.php?page=tdt-launch-week&lw_note=' . $note ) );
	exit;
} );

function tdt_lw_admin_form( $do, $fields, $label, $class = 'button' ) {
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'tdt_lw_admin', '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="tdt_lw_admin"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
	foreach ( $fields as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
}

function tdt_lw_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$c    = tdt_lw_cfg();
	$now  = tdt_lw_this_week();
	$ids  = tdt_lw_entries( $now );
	$sch  = tdt_lw_scheduled( $now );
	$note = sanitize_key( $_GET['lw_note'] ?? '' );
	echo '<div class="wrap"><h1>Launch Week</h1>';
	echo '<p style="max-width:760px;font-size:14px">A weekly board where visitors vote for new tools. It runs by itself: new tools join the week they are published, makers book a week at <a href="' . esc_url( tdt_lw_page_url() ) . '" target="_blank">' . esc_html( wp_make_link_relative( tdt_lw_page_url() ) ) . '</a>, and every Monday the week closes, the top 3 get a badge and you get an email with a newsletter paragraph.</p>';
	if ( 'saved' === $note ) { echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>'; }
	if ( 'notfound' === $note ) { echo '<div class="notice notice-error is-dismissible"><p>No published tool with that exact name. Type it as it appears in the Tool Directory.</p></div>'; }
	if ( ! $c['enabled'] ) { echo '<div class="notice notice-warning"><p>Launch Week is <strong>paused</strong>. Visitors cannot vote or book.</p></div>'; }

	echo '<h2>This week: ' . esc_html( tdt_lw_week_short( $now ) . ' (' . tdt_lw_week_label( $now ) . ')' ) . '</h2>';
	if ( count( $ids ) < $c['min_entries'] ) { echo '<p><strong>Visitors see "filling up"</strong>: ' . count( $ids ) . ' of the ' . (int) $c['min_entries'] . ' tools needed are on the board.</p>'; }
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>#</th><th>Tool</th><th>How it joined</th><th>Votes</th><th></th></tr></thead><tbody>';
	if ( ! $ids ) { echo '<tr><td colspan="5">Nothing on the board yet.</td></tr>'; }
	$r = 0;
	foreach ( $ids as $id ) {
		$r++;
		$how = in_array( $id, $sch, true ) ? 'Booked' . ( get_post_meta( $id, '_tdt_lw_email', true ) ? ' by ' . esc_html( get_post_meta( $id, '_tdt_lw_email', true ) ) : ' by you' ) : 'New this week (automatic)';
		echo '<tr><td>' . $r . '</td><td><a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank">' . esc_html( get_the_title( $id ) ) . '</a></td><td>' . $how . '</td><td>' . tdt_lw_votes( $id, $now ) . '</td><td>'
			. ( in_array( $id, $sch, true ) ? tdt_lw_admin_form( 'remove', array( 'id' => $id ), 'Remove' ) : tdt_lw_admin_form( 'hide', array( 'id' => $id ), 'Hide from board' ) ) . '</td></tr>';
	}
	echo '</tbody></table>';

	echo '<h2 style="margin-top:28px">Add a tool to a week</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tdt_lw_admin', '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="tdt_lw_admin"><input type="hidden" name="do" value="add">'
		. '<input type="text" name="tool" list="tdt-lw-tools" placeholder="Start typing a tool name" class="regular-text" required> <select name="week">';
	for ( $i = 0; $i <= max( 1, $c['weeks_ahead'] ); $i++ ) { $k = tdt_lw_shift( $now, $i ); echo '<option value="' . esc_attr( $k ) . '">' . esc_html( tdt_lw_week_short( $k ) . ' · ' . tdt_lw_week_label( $k ) ) . '</option>'; }
	echo '</select> <button class="button button-primary">Add</button></form><datalist id="tdt-lw-tools">';
	foreach ( get_posts( array( 'post_type' => 'tool', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) ) as $tid ) { echo '<option value="' . esc_attr( html_entity_decode( get_the_title( $tid ), ENT_QUOTES, 'UTF-8' ) ) . '">'; }
	echo '</datalist>';

	echo '<h2 style="margin-top:28px">Coming up</h2><ul>';
	for ( $i = 1; $i <= max( 1, $c['weeks_ahead'] ); $i++ ) {
		$k = tdt_lw_shift( $now, $i ); $s = tdt_lw_scheduled( $k );
		echo '<li><strong>' . esc_html( tdt_lw_week_short( $k ) ) . '</strong> (' . esc_html( tdt_lw_week_label( $k ) ) . '): ' . ( $s ? implode( ', ', array_map( function ( $x ) { return esc_html( get_the_title( $x ) ); }, $s ) ) : '<em>nobody booked yet</em>' ) . '</li>';
	}
	echo '</ul>';

	$hidden = get_posts( array( 'post_type' => 'tool', 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids', 'meta_key' => '_tdt_lw_hidden', 'meta_value' => '1' ) );
	if ( $hidden ) {
		echo '<h2 style="margin-top:28px">Hidden from the board</h2><ul>';
		foreach ( $hidden as $hid ) { echo '<li>' . esc_html( get_the_title( $hid ) ) . ' ' . tdt_lw_admin_form( 'unhide', array( 'id' => $hid ), 'Show again', 'button-link' ) . '</li>'; }
		echo '</ul>';
	}

	$res = tdt_lw_results();
	echo '<h2 style="margin-top:28px">Results</h2>';
	if ( ! $res ) { echo '<p>No finished weeks yet. The first results arrive the Monday after the first week with entries.</p>'; }
	foreach ( array_slice( $res, 0, 6, true ) as $k => $w ) {
		echo '<details' . ( $k === array_key_first( $res ) ? ' open' : '' ) . ' style="max-width:900px;margin:0 0 10px"><summary><strong>' . esc_html( tdt_lw_week_short( $k ) ) . '</strong>, ' . (int) $w['entries'] . ' tools</summary><ol>';
		foreach ( $w['rows'] as $row ) { echo '<li>' . esc_html( get_the_title( $row['id'] ) ) . ', ' . (int) $row['votes'] . ' votes</li>'; }
		echo '</ol><p><label>For the newsletter<br><textarea readonly rows="6" class="large-text" onclick="this.select()">' . esc_textarea( tdt_lw_newsletter_text( $k ) ) . '</textarea></label></p></details>';
	}

	echo '<h2 style="margin-top:28px">Settings</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tdt_lw_admin', '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="tdt_lw_admin"><input type="hidden" name="do" value="settings"><table class="form-table" role="presentation">'
		. '<tr><th>Launch Week is on</th><td><label><input type="checkbox" name="enabled" value="1"' . checked( $c['enabled'], 1, false ) . '> Visitors can vote and makers can book</label></td></tr>'
		. '<tr><th>New tools join automatically</th><td><label><input type="checkbox" name="auto_new" value="1"' . checked( $c['auto_new'], 1, false ) . '> Every tool published during a week is on that week\'s board</label></td></tr>'
		. '<tr><th>Show the board from</th><td><input type="number" min="0" name="min_entries" value="' . (int) $c['min_entries'] . '" class="small-text"> tools (fewer, and visitors see "filling up")</td></tr>'
		. '<tr><th>Bookings per week</th><td><input type="number" min="0" name="max_per_week" value="' . (int) $c['max_per_week'] . '" class="small-text"></td></tr>'
		. '<tr><th>Time between launches</th><td><input type="number" min="0" name="cooldown_days" value="' . (int) $c['cooldown_days'] . '" class="small-text"> days per tool</td></tr>'
		. '<tr><th>Book ahead</th><td><input type="number" min="0" max="12" name="weeks_ahead" value="' . (int) $c['weeks_ahead'] . '" class="small-text"> weeks</td></tr>'
		. '</table><p><button class="button button-primary">Save settings</button></p></form></div>';
}
