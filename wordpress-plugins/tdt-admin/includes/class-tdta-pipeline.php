<?php
/**
 * Journey v2 — Phase 4: the internal Pipeline read + action layer.
 *
 * One read model over suggestions, submissions, tools and change requests,
 * joined by the Phase 1 linkage meta. Read-only: every stage is derived, no
 * legacy record is ever rewritten just because it is displayed here.
 *
 * Every public entry point is capability-gated by the REST layer; the methods
 * below also refuse non-staff callers so a direct PHP call cannot bypass it.
 *
 * @package TDT_Admin
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class TDTA_Pipeline {

	const AUDIT_OPTION   = 'tdta_pipeline_audit';
	const SETTINGS_OPTION = 'tdta_pipeline_settings';
	const CACHE_OPTION   = 'tdta_pipeline_cache_keys';
	const CACHE_TTL      = 60;
	const FUNNEL_TTL     = 300;
	const QUERY_CAP      = 2000;
	const PAGE_CAP       = 50;
	const AUDIT_CAP      = 300;
	const RESEND_LIMIT   = 5;
	const RESEND_WINDOW  = 3600;

	/** The customer role names seen on this site; a role collision must not grant access. */
	private static $customer_roles = array( 'customer', 'subscriber', 'member', 'tdt_customer', 'tdt_member' );

	/* ------------------------------------------------------------ gates ---- */

	public static function stages() {
		return array(
			'suggested'       => 'Suggested',
			'approved'        => 'Approved',
			'converted'       => 'Converted',
			'awaiting_payment'=> 'Awaiting payment',
			'abandoned'       => 'Abandoned',
			'checkout_failed' => 'Checkout failed',
			'paid'            => 'Paid',
			'draft_pending'   => 'Draft pending',
			'live'            => 'Live',
			'changes_pending' => 'Changes pending',
			'rejected'        => 'Rejected',
			'expired'         => 'Expired',
		);
	}

	public static function is_on() {
		return function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'pipeline' );
	}

	public static function off_error() {
		return new WP_Error( 'tdta_pipeline_off', 'The Pipeline is off. Enable the pipeline flag in its Settings tab.', array( 'status' => 404 ) );
	}

	/** Customer/anonymous accounts are refused even if a plugin grants them edit_posts. */
	public static function is_customer() {
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) { return true; }
		$user = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
		if ( ! ( $user instanceof WP_User ) ) { return true; }
		if ( user_can( $user, 'manage_options' ) ) { return false; }
		$roles = (array) $user->roles;
		return (bool) array_intersect( $roles, self::$customer_roles );
	}

	public static function can_view() {
		return ! self::is_customer() && current_user_can( 'edit_posts' );
	}

	public static function can_manage() {
		return ! self::is_customer() && current_user_can( 'manage_options' );
	}

	/* ------------------------------------------------------ redaction ---- */

	/** Display-only. Never put a full address or a signed token in a response or log. */
	public static function mask_email( $email ) {
		$email = trim( (string) $email );
		if ( false === strpos( $email, '@' ) ) { return $email ? '[redacted]' : ''; }
		list( $local, $domain ) = explode( '@', $email, 2 );
		$parts = explode( '.', $domain );
		$tail  = count( $parts ) > 1 ? '.' . end( $parts ) : '';
		return substr( $local, 0, 1 ) . '***@' . substr( $parts[0], 0, 1 ) . '***' . $tail;
	}

	public static function redact( $text ) {
		$text = (string) $text;
		$text = preg_replace_callback( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', function ( $m ) {
			return TDTA_Pipeline::mask_email( $m[0] );
		}, $text );
		// Signed links carry a raw bearer token; keep the link shape, drop the value.
		return preg_replace( '/([?&](?:sg|token|ia_t|pay_token)=)[^&\s"\'<>]+/i', '$1[REDACTED]', $text );
	}

	private static function ts( $value ) {
		if ( is_numeric( $value ) ) { return (int) $value; }
		$value = trim( (string) $value );
		return '' === $value ? 0 : (int) strtotime( $value );
	}

	private static function age( $value ) {
		$t = self::ts( $value );
		return $t ? max( 0, time() - $t ) : 0;
	}

	private static function decision_days() {
		return defined( 'TDT_JOURNEY_DECISION_DAYS' ) ? (int) TDT_JOURNEY_DECISION_DAYS : 5;
	}

	private static function meta( $id, $key ) {
		return (string) get_post_meta( (int) $id, $key, true );
	}

	private static function post_time( $id ) {
		if ( function_exists( 'get_post_time' ) ) {
			$t = (int) get_post_time( 'U', false, (int) $id );
			if ( $t ) { return $t; }
		}
		return self::ts( get_the_date( 'Y-m-d H:i:s', (int) $id ) );
	}

	/* ---------------------------------------------------------- stages ---- */

	public static function stage_of( $id ) {
		$type = get_post_type( (int) $id );
		if ( 'tdt_suggestion' === $type ) { return self::suggestion_stage( (int) $id ); }
		if ( 'tdt_submission' === $type ) { return self::submission_stage( (int) $id ); }
		if ( 'tool' === $type ) { return self::tool_stage( (int) $id ); }
		return '';
	}

	/** A converted suggestion follows the linked submission, never the other way around. */
	private static function suggestion_stage( $id ) {
		$sub = (int) self::meta( $id, '_tdt_sg_converted_submission' );
		if ( $sub && 'tdt_submission' === get_post_type( $sub ) ) {
			$stage = self::submission_stage( $sub );
			if ( in_array( $stage, array( 'awaiting_payment', 'abandoned', 'checkout_failed', 'paid', 'draft_pending', 'live', 'changes_pending', 'rejected' ), true ) ) {
				return $stage;
			}
			return 'converted';
		}
		switch ( self::meta( $id, '_tdt_sg_state' ) ) {
			case 'approved':  return 'approved';
			case 'rejected':  return 'rejected';
			case 'expired':   return 'expired';
			case 'converted': return 'converted';
			default:          return 'suggested'; // pending AND legacy-with-no-state
		}
	}

	private static function submission_stage( $id ) {
		$ia   = self::meta( $id, '_tdt_sub_ia_state' );
		$paid = (bool) self::meta( $id, '_tdt_sub_ia_paid' );
		$paid_time = self::meta( $id, '_tdt_sub_ia_paid_at' );

		if ( self::meta( $id, '_tdt_sub_ia_has_pending' ) ) {
			return 'changes_pending';
		}
		switch ( $ia ) {
			case 'live':              return 'live';
			case 'draft_pending':
			case 'needs_manual_draft':return 'draft_pending';
			case 'checkout_failed':   return 'checkout_failed';
			case 'abandoned':         return 'abandoned';
			case 'paid':              return 'paid';
			case 'awaiting_payment':
				$start = $paid_time ? self::ts( $paid_time ) : self::post_time( $id );
				return ( $start && time() - $start >= 7 * DAY_IN_SECONDS ) ? 'abandoned' : 'awaiting_payment';
		}
		if ( $paid ) {
			$tool = (int) self::meta( $id, '_tdt_sub_created_post' );
			if ( $tool && 'publish' === get_post_status( $tool ) ) { return 'live'; }
			return 'paid';
		}
		$state = self::meta( $id, '_tdt_sub_state' );
		if ( 'denied' === $state ) { return 'rejected'; }
		if ( 'approved' === $state ) {
			$tool = (int) self::meta( $id, '_tdt_sub_created_post' );
			if ( $tool && 'publish' === get_post_status( $tool ) ) { return 'live'; }
			return 'draft_pending';
		}
		// Legacy, unlinked submission: a sensible read-only stage, never rewritten.
		return self::meta( $id, '_tdt_sub_instant' ) ? 'awaiting_payment' : 'draft_pending';
	}

	private static function tool_stage( $id ) {
		if ( 'publish' !== get_post_status( $id ) ) { return 'draft_pending'; }
		return 'live';
	}

	/* ------------------------------------------------------- cache ------- */

	private static function cache_keys() {
		$keys = get_option( self::CACHE_OPTION, array() );
		return is_array( $keys ) ? $keys : array();
	}

	private static function cache_get( $key ) {
		return get_transient( $key );
	}

	private static function cache_set( $key, $value, $ttl ) {
		set_transient( $key, $value, $ttl );
		$keys = self::cache_keys();
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			update_option( self::CACHE_OPTION, array_slice( $keys, -50 ) );
		}
		return $value;
	}

	public static function flush() {
		foreach ( self::cache_keys() as $key ) { delete_transient( $key ); }
		update_option( self::CACHE_OPTION, array() );
	}

	/* ------------------------------------------------------ read layer --- */

	public static function query( $args = array() ) {
		$defaults = array(
			'stage' => '', 'source' => '', 'relationship' => '', 'language' => '',
			'from' => '', 'to' => '', 's' => '', 'attention' => '',
			'paged' => 1, 'per_page' => 25,
		);
		$args = function_exists( 'wp_parse_args' ) ? wp_parse_args( $args, $defaults ) : array_merge( $defaults, (array) $args );
		$per  = max( 1, min( self::PAGE_CAP, (int) $args['per_page'] ) );
		$page = max( 1, (int) $args['paged'] );
		$key  = 'tdta_pipe_q_' . md5( ( function_exists( 'wp_json_encode' ) ? wp_json_encode( $args ) : json_encode( $args ) ) . '|p4' );
		$hit  = self::cache_get( $key );
		if ( is_array( $hit ) ) { return $hit; }

		$all = array();
		foreach ( self::collect_ids( $args ) as $pick ) {
			$row = self::row( (int) $pick['id'], (string) $pick['type'] );
			if ( ! $row ) { continue; }
			if ( '' !== (string) $args['stage'] && $row['stage'] !== (string) $args['stage'] ) { continue; }
			if ( '' !== (string) $args['source'] && $row['source'] !== (string) $args['source'] ) { continue; }
			if ( '' !== (string) $args['relationship'] && $row['relationship'] !== (string) $args['relationship'] ) { continue; }
			if ( '' !== (string) $args['language'] && $row['language'] !== (string) $args['language'] ) { continue; }
			if ( '' !== (string) $args['attention'] && empty( $row['flags'][ (string) $args['attention'] ] ) ) { continue; }
			$day = gmdate( 'Y-m-d', $row['created'] );
			if ( '' !== (string) $args['from'] && $day < (string) $args['from'] ) { continue; }
			if ( '' !== (string) $args['to'] && $day > (string) $args['to'] ) { continue; }
			$all[] = $row;
		}

		usort( $all, function ( $a, $b ) { return $b['created'] - $a['created']; } );
		$total = count( $all );
		$pages = max( 1, (int) ceil( $total / $per ) );
		$page  = min( $page, $pages );
		$result = array(
			'items'  => array_slice( $all, ( $page - 1 ) * $per, $per ),
			'total'  => $total,
			'page'   => $page,
			'pages'  => $pages,
			'per_page' => $per,
			'counts' => self::stage_counts( $all ),
			'attention' => self::attention( $all ),
			'stages' => self::stages(),
			'reasons' => function_exists( 'tdt_journey_reasons' ) ? tdt_journey_reasons() : array(),
			'languages' => self::languages( $all ),
			'generated_at' => time(),
		);
		return self::cache_set( $key, $result, self::CACHE_TTL );
	}

	/** Bounded, one WP_Query per CPT; derived state is filtered in PHP. */
	private static function collect_ids( $args ) {
		$s = trim( (string) $args['s'] );
		$picks = array();
		$meta_for = array();
		if ( '' !== (string) $args['source'] ) { $meta_for[] = array( 'key' => '_tdt_sg_source', 'value' => (string) $args['source'], 'compare' => '=' ); }
		if ( '' !== (string) $args['relationship'] ) { $meta_for[] = array( 'key' => '_tdt_sg_relationship', 'value' => (string) $args['relationship'], 'compare' => '=' ); }
		if ( '' !== (string) $args['language'] ) { $meta_for[] = array( 'key' => '_tdt_sg_language', 'value' => (string) $args['language'], 'compare' => '=' ); }

		$base = array( 'post_status' => 'any', 'posts_per_page' => self::QUERY_CAP, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true );
		if ( '' !== $s ) { $base['s'] = $s; }

		$sugs = get_posts( array_merge( $base, array( 'post_type' => 'tdt_suggestion' ) + ( $meta_for ? array( 'meta_query' => $meta_for ) : array() ) ) );
		foreach ( (array) $sugs as $sid ) {
			$sid = (int) $sid;
			// A converted suggestion and its submission are ONE lineage row.
			if ( (int) self::meta( $sid, '_tdt_sg_converted_submission' ) ) { continue; }
			$picks[] = array( 'type' => 'tdt_suggestion', 'id' => $sid );
		}
		$subs = get_posts( array_merge( $base, array( 'post_type' => 'tdt_submission' ) ) );
		$tools = array();
		foreach ( (array) $subs as $subid ) {
			$subid = (int) $subid;
			$picks[] = array( 'type' => 'tdt_submission', 'id' => $subid );
			$tool = (int) self::meta( $subid, '_tdt_sub_created_post' );
			if ( $tool ) { $tools[ $tool ] = true; }
		}
		// Only tools that are part of a payment lineage or carry a review marker.
		$tool_posts = get_posts( array_merge( $base, array(
			'post_type'  => 'tool',
			'meta_query' => array( 'relation' => 'OR',
				array( 'key' => '_tdt_instant_listing', 'compare' => 'EXISTS' ),
				array( 'key' => '_tdt_review_state', 'compare' => 'EXISTS' ),
			),
		) ) );
		foreach ( (array) $tool_posts as $tid ) {
			$tid = (int) $tid;
			if ( isset( $tools[ $tid ] ) ) { continue; } // the submission row owns this tool
			$picks[] = array( 'type' => 'tool', 'id' => $tid );
		}
		return $picks;
	}

	private static function row( $id, $type ) {
		// The read model includes the team's private drafts too, so no status gate here.
		if ( ! in_array( $type, array( 'tdt_suggestion', 'tdt_submission', 'tool' ), true ) ) { return null; }
		$stage = self::stage_of( $id );
		if ( '' === $stage ) { return null; }

		if ( 'tdt_suggestion' === $type ) {
			$source  = self::meta( $id, '_tdt_sg_source' );
			$rel     = self::meta( $id, '_tdt_sg_relationship' );
			$email   = self::meta( $id, '_tdt_sg_email' );
			$sub_id  = (int) self::meta( $id, '_tdt_sg_converted_submission' );
		} elseif ( 'tdt_submission' === $type ) {
			$source  = self::meta( $id, '_tdt_sub_source' );
			$rel     = self::meta( $id, '_tdt_sg_relationship' );
			$email   = self::meta( $id, '_tdt_sub_email' );
			$sg      = (int) self::meta( $id, '_tdt_sub_from_suggestion' );
			if ( $sg && 'tdt_suggestion' === get_post_type( $sg ) ) { $rel = self::meta( $sg, '_tdt_sg_relationship' ); }
			$sub_id  = $id;
		} else {
			$source  = 'paid-tool';
			$rel     = '';
			$email   = '';
			$sub_id  = 0;
		}
		if ( '' === $rel ) { $rel = 'unknown'; }
		$lang = self::meta( $id, '_tdt_sg_language' ) ?: self::meta( $id, '_tdt_sub_language' );
		if ( '' === $lang ) { $lang = 'en'; }

		$created   = self::post_time( $id );
		$paid_at   = self::meta( $id, '_tdt_sub_ia_paid_at' );
		if ( '' === $paid_at && (bool) self::meta( $id, '_tdt_sub_ia_paid' ) ) { $paid_at = $created; }
		$decided   = self::meta( $id, '_tdt_sg_decided_at' );
		$opened    = self::meta( $id, '_tdt_sg_opened_at' );
		$review    = self::meta( $id, '_tdt_review_state' );
		$deny      = self::meta( $id, '_tdt_sg_deny_reason' );
		$tool_ref  = 'tool' === $type ? (int) $id : (int) self::meta( $id, '_tdt_sub_created_post' );
		$instant   = (bool) self::meta( $id, '_tdt_instant_listing' ) || ( $tool_ref && (bool) self::meta( $tool_ref, '_tdt_instant_listing' ) );
		$no_draw   = $tool_ref && '' === trim( (string) get_post_meta( $tool_ref, 'tool_drawbacks', true ) );
		$flags = array(
			'sla'        => 'suggested' === $stage && ! $decided && $created && time() - $created >= self::decision_days() * DAY_IN_SECONDS,
			'paid_slow'  => in_array( $stage, array( 'paid', 'draft_pending' ), true ) && $paid_at && time() - self::ts( $paid_at ) >= 15 * MINUTE_IN_SECONDS,
			'checkout_failed' => 'checkout_failed' === $stage,
			'payment_slow'=> 'awaiting_payment' === $stage && $created && time() - $created >= DAY_IN_SECONDS,
			'abandoned'  => 'abandoned' === $stage,
			'no_drawbacks' => 'live' === $stage && $instant && $no_draw,
			'changes_pending' => 'changes_pending' === $stage,
			'non_maker'  => in_array( $rel, array( 'iuse', 'agent', 'unknown' ), true ) && in_array( $stage, array( 'suggested', 'approved' ), true ),
			'review_unreviewed' => 'tool' === $type && '' === $review,
		);

		return array(
			'id'           => (int) $id,
			'type'         => $type,
			'title'        => get_the_title( $id ),
			'ref'          => 'tdt_suggestion' === $type && function_exists( 'tdt_journey_ref' ) ? tdt_journey_ref( $id ) : 'TDT-' . strtoupper( substr( md5( $type . (int) $id ), 0, 6 ) ),
			'stage'        => $stage,
			'source'       => $source ?: ( 'tool' === $type ? 'paid-tool' : 'form' ),
			'relationship' => $rel,
			'language'     => $lang,
			'email'        => self::mask_email( $email ),
			'date'         => $created ? gmdate( 'Y-m-d H:i', $created ) : '',
			'created'      => $created,
			'flags'        => $flags,
			'submission_id'=> $sub_id,
			'tool_id'      => 'tool' === $type ? (int) $id : (int) self::meta( $id, '_tdt_sub_created_post' ),
			'duplicate'    => self::meta( $id, '_tdt_sg_dupes' ),
			'deny_reason'  => $deny,
			'edit'         => function_exists( 'get_edit_post_link' ) ? get_edit_post_link( $id, 'raw' ) : '',
		);
	}

	private static function stage_counts( $rows ) {
		$counts = array();
		foreach ( self::stages() as $key => $label ) { $counts[ $key ] = 0; }
		foreach ( $rows as $row ) { if ( isset( $counts[ $row['stage'] ] ) ) { $counts[ $row['stage'] ]++; } }
		return $counts;
	}

	private static function languages( $rows ) {
		$langs = array();
		foreach ( $rows as $row ) { $langs[ $row['language'] ] = true; }
		$langs = array_keys( $langs );
		sort( $langs );
		return $langs;
	}

	/** Needs-attention strip: counts + filter links, never raw addresses. */
	public static function attention( $rows = null ) {
		if ( null === $rows ) {
			$rows = array();
			foreach ( self::collect_ids( array( 's' => '', 'source' => '', 'relationship' => '', 'language' => '' ) ) as $pick ) {
				$row = self::row( (int) $pick['id'], (string) $pick['type'] );
				if ( $row ) { $rows[] = $row; }
			}
		}
		$defs = array(
			'sla'        => array( 'Suggestions past the ' . self::decision_days() . '-day decision promise', array( 'attention' => 'sla' ) ),
			'paid_slow'  => array( 'Paid but not live after 15 minutes', array( 'attention' => 'paid_slow' ) ),
			'checkout_failed' => array( 'Checkout failed', array( 'attention' => 'checkout_failed' ) ),
			'payment_slow'=> array( 'Awaiting payment over 24 hours', array( 'attention' => 'payment_slow' ) ),
			'abandoned'  => array( 'Abandoned checkouts (7 days, no email sent)', array( 'attention' => 'abandoned' ) ),
			'no_drawbacks' => array( 'Paid live tools with no drawbacks', array( 'attention' => 'no_drawbacks' ) ),
			'changes_pending' => array( 'Change requests awaiting a decision', array( 'attention' => 'changes_pending' ) ),
			'non_maker'  => array( 'Non-maker suggestions needing editorial review', array( 'attention' => 'non_maker' ) ),
		);
		$out = array();
		foreach ( $defs as $key => $def ) {
			$count = 0;
			foreach ( $rows as $row ) { if ( ! empty( $row['flags'][ $key ] ) ) { $count++; } }
			$out[] = array( 'key' => $key, 'label' => $def[0], 'count' => $count, 'filter' => $def[1] );
		}
		return $out;
	}

	/* ---------------------------------------------------------- funnel --- */

	public static function funnel( $days = 30 ) {
		$days = in_array( (int) $days, array( 7, 30, 90 ), true ) ? (int) $days : 30;
		$key  = 'tdta_pipe_funnel_' . $days;
		$hit  = self::cache_get( $key );
		if ( is_array( $hit ) ) { return $hit; }

		$since = time() - $days * DAY_IN_SECONDS;
		$steps = array( 'suggested' => 0, 'approved' => 0, 'form_opened' => 0, 'checkout_started' => 0, 'paid' => 0, 'live' => 0 );
		$reasons = array();
		$decision_times = array();
		$payment_times = array();

		$sugs = get_posts( array( 'post_type' => 'tdt_suggestion', 'post_status' => 'any', 'posts_per_page' => self::QUERY_CAP, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) );
		foreach ( (array) $sugs as $sid ) {
			$sid = (int) $sid;
			$created = self::post_time( $sid );
			if ( $created >= $since ) { $steps['suggested']++; }
			$decided = self::ts( self::meta( $sid, '_tdt_sg_decided_at' ) );
			$state   = self::meta( $sid, '_tdt_sg_state' );
			if ( $decided >= $since && in_array( $state, array( 'approved', 'rejected', 'converted', 'expired' ), true ) ) {
				$steps['approved']++;
				if ( $created && $decided >= $created ) { $decision_times[] = $decided - $created; }
			}
			if ( 'rejected' === $state && $decided >= $since ) {
				$rkey = self::meta( $sid, '_tdt_sg_deny_reason' );
				if ( '' === $rkey ) { $rkey = 'unknown'; }
				$reasons[ $rkey ] = ( $reasons[ $rkey ] ?? 0 ) + 1;
			}
			$opened = self::ts( self::meta( $sid, '_tdt_sg_opened_at' ) );
			if ( $opened >= $since ) { $steps['form_opened']++; }
		}

		$subs = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => self::QUERY_CAP, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) );
		foreach ( (array) $subs as $subid ) {
			$subid = (int) $subid;
			if ( self::meta( $subid, '_tdt_sub_ia_checkout_session' ) && self::post_time( $subid ) >= $since ) { $steps['checkout_started']++; }
			$paid_at = self::ts( self::meta( $subid, '_tdt_sub_ia_paid_at' ) );
			if ( ! $paid_at && (bool) self::meta( $subid, '_tdt_sub_ia_paid' ) ) { $paid_at = self::post_time( $subid ); }
			if ( $paid_at >= $since ) { $steps['paid']++; }
			if ( 'live' === self::submission_stage( $subid ) && $paid_at >= $since ) {
				$steps['live']++;
				$tool = (int) self::meta( $subid, '_tdt_sub_created_post' );
				$live_at = $tool ? self::post_time( $tool ) : 0;
				if ( $live_at && $paid_at && $live_at >= $paid_at ) { $payment_times[] = $live_at - $paid_at; }
			}
		}

		$out = array(
			'days'        => $days,
			'steps'       => $steps,
			'rejections'  => $reasons,
			'median_decision_hours' => $decision_times ? round( self::median( $decision_times ) / HOUR_IN_SECONDS, 1 ) : null,
			'median_payment_to_live_minutes' => $payment_times ? round( self::median( $payment_times ) / MINUTE_IN_SECONDS, 1 ) : null,
			'generated_at' => time(),
			'no_denormalized_meta' => true,
		);
		return self::cache_set( $key, $out, self::FUNNEL_TTL );
	}

	private static function median( $values ) {
		sort( $values );
		$n = count( $values );
		if ( ! $n ) { return 0; }
		return 0 === $n % 2 ? ( $values[ $n / 2 - 1 ] + $values[ $n / 2 ] ) / 2 : $values[ (int) floor( $n / 2 ) ];
	}

	/* ---------------------------------------------------------- drawer --- */

	public static function detail( $id ) {
		$id   = (int) $id;
		$type = get_post_type( $id );
		if ( ! in_array( $type, array( 'tdt_suggestion', 'tdt_submission', 'tool' ), true ) ) {
			return new WP_Error( 'tdta_pipeline_id', 'Unknown record.', array( 'status' => 404 ) );
		}
		$row = self::row( $id, $type );
		if ( ! $row ) { return new WP_Error( 'tdta_pipeline_id', 'Unknown record.', array( 'status' => 404 ) ); }

		$submitted = array();
		$prefix = 'tdt_suggestion' === $type ? '_tdt_sg_' : ( 'tdt_submission' === $type ? '_tdt_sub_' : '' );
		$keys = 'tool' === $type
			? array( 'tool_url' => 'Website', 'tool_summary' => 'Description', 'tool_pricing_model' => 'Pricing' )
			: array( 'name' => 'Tool', 'url' => 'Website', 'desc' => 'Description', 'category' => 'Category', 'email' => 'Email', 'relationship' => 'Connection' );
		foreach ( $keys as $key => $label ) {
			$meta_key = 'tool' === $type ? $key : $prefix . $key;
			$value = trim( (string) get_post_meta( $id, $meta_key, true ) );
			if ( 'email' === $key ) { $value = self::mask_email( $value ); }
			if ( '' !== $value ) { $submitted[] = array( 'label' => $label, 'value' => self::redact( mb_substr( $value, 0, 500 ) ) ); }
		}

		$reasons = function_exists( 'tdt_journey_reasons' ) ? tdt_journey_reasons() : array();
		$preview = array( 'approve' => array( 'subject' => '', 'body' => '' ), 'reject' => array( 'subject' => '', 'body' => '' ) );
		if ( 'tdt_suggestion' === $type && function_exists( 'tdt_sg_compose_email' ) ) {
			foreach ( array( 'approve', 'reject' ) as $decision ) {
				$mail = tdt_sg_compose_email( $id, $decision );
				$preview[ $decision ] = array(
					'subject' => self::redact( (string) ( $mail['subject'] ?? '' ) ),
					'body'    => self::redact( (string) ( $mail['body'] ?? '' ) ),
				);
			}
		}

		$card = '';
		if ( function_exists( 'tdt_journey_card_html' ) ) {
			$html = (string) tdt_journey_card_html( $id );
			$card = function_exists( 'wp_kses_post' ) ? wp_kses_post( $html ) : strip_tags( $html, '<a><strong><em><p><br><ul><li><span><div><img>' );
		}

		$session = self::meta( $id, '_tdt_sub_ia_checkout_session' );
		$stripe  = '';
		if ( $session && preg_match( '/^[A-Za-z0-9_-]+$/', $session ) ) {
			$stripe = 'https://dashboard.stripe.com/checkout/sessions/' . rawurlencode( $session );
		}

		return array(
			'row'        => $row,
			'submitted'  => $submitted,
			'duplicates' => self::redact( self::meta( $id, '_tdt_sg_dupes' ) ),
			'ai'         => array(
				'score'  => (int) self::meta( $id, '_tdt_sg_ai_score' ),
				'fit'    => self::meta( $id, '_tdt_sg_ai_fit' ),
				'advice' => self::meta( $id, '_tdt_sg_ai_advice' ),
				'reason' => self::redact( self::meta( $id, '_tdt_sg_ai_reason' ) ),
			),
			'card_html'  => $card,
			'email_preview' => $preview,
			'reasons'    => $reasons,
			'review_state' => self::meta( $id, '_tdt_review_state' ) ?: 'unreviewed',
			'stripe_url' => $stripe,
			'can_decide' => 'tdt_suggestion' === $type && 'suggested' === $row['stage'],
			'can_retry'  => 'tdt_submission' === $type && (bool) self::meta( $id, '_tdt_sub_instant' ) && ( 'draft_pending' !== $row['stage'] ),
			'can_spot_check' => 'tool' === $type && 'publish' === get_post_status( $id ),
			'audit'      => self::audit_for( $id ),
		);
	}

	/* ---------------------------------------------------------- audit ---- */

	public static function audit_add( $action, $id, $detail ) {
		if ( ! self::can_manage() && ! ( defined( 'DOING_CRON' ) && DOING_CRON ) ) { return false; }
		$log = get_option( self::AUDIT_OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift( $log, array(
			'at'     => time(),
			'user'   => (int) get_current_user_id(),
			'action' => sanitize_key( (string) $action ),
			'id'     => (int) $id,
			'detail' => mb_substr( self::redact( sanitize_text_field( (string) $detail ) ), 0, 300 ),
		) );
		update_option( self::AUDIT_OPTION, array_slice( $log, 0, self::AUDIT_CAP ) );
		return true;
	}

	public static function audit_for( $id ) {
		$log = get_option( self::AUDIT_OPTION, array() );
		$out = array();
		foreach ( ( is_array( $log ) ? $log : array() ) as $entry ) {
			if ( is_array( $entry ) && (int) ( $entry['id'] ?? 0 ) === (int) $id ) { $out[] = $entry; }
		}
		return array_slice( $out, 0, 40 );
	}

	/* -------------------------------------------------------- actions ---- */

	/** Single approval/rejection only. Delegates to the existing decision engines. */
	public static function decide( $id, $decision, $note = '' ) {
		$id = (int) $id;
		$decision = in_array( (string) $decision, array( 'approve', 'reject' ), true ) ? (string) $decision : '';
		if ( ! $id || '' === $decision || ! self::can_manage() ) {
			return array( 'ok' => false, 'message' => 'Not allowed.' );
		}
		$type = get_post_type( $id );
		if ( 'tdt_suggestion' === $type && function_exists( 'tdt_sg_decide' ) ) {
			$result = tdt_sg_decide( $id, $decision, 'tdta-pipeline' );
		} elseif ( 'tdt_submission' === $type && function_exists( 'tdt_sub_process_decision' ) ) {
			$raw = tdt_sub_process_decision( $id, $decision, 'tdta-pipeline' );
			$result = array( 'ok' => 'error' !== ( $raw['notice'] ?? '' ), 'message' => (string) ( $raw['message'] ?? ucfirst( (string) ( $raw['notice'] ?? 'done' ) ) ), 'state' => (string) ( $raw['notice'] ?? '' ) );
		} else {
			return array( 'ok' => false, 'message' => 'Decision engine unavailable or wrong record type.' );
		}
		self::audit_add( 'decide_' . $decision, $id, ( $note ? 'Note: ' . $note . '. ' : '' ) . (string) ( $result['message'] ?? '' ) );
		self::flush();
		return $result;
	}

	/** Reject-with-reason is the ONLY bulk action. Approvals stay one at a time. */
	public static function bulk_reject( $ids, $reason, $note = '' ) {
		if ( ! self::can_manage() || ! function_exists( 'tdt_sg_decide' ) ) { return array( 'ok' => false, 'done' => 0, 'message' => 'Not allowed.' ); }
		$keys = function_exists( 'tdt_journey_reasons' ) ? array_keys( tdt_journey_reasons() ) : array();
		$reason = sanitize_key( (string) $reason );
		if ( ! in_array( $reason, $keys, true ) ) { return array( 'ok' => false, 'done' => 0, 'message' => 'Pick a reason.' ); }
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( ! $ids || count( $ids ) > 50 ) { return array( 'ok' => false, 'done' => 0, 'message' => 'Select between 1 and 50 suggestions.' ); }
		$done = 0;
		foreach ( $ids as $id ) {
			if ( 'tdt_suggestion' !== get_post_type( $id ) || 'suggested' !== self::suggestion_stage( (int) $id ) ) { continue; }
			update_post_meta( $id, '_tdt_sg_deny_reason', $reason );
			$result = tdt_sg_decide( $id, 'reject', 'tdta-pipeline' );
			if ( ! empty( $result['ok'] ) ) { $done++; }
			self::audit_add( 'bulk_reject', $id, 'Reason: ' . $reason . ( $note ? '. Note: ' . $note : '' ) );
		}
		self::flush();
		return array( 'ok' => $done > 0, 'done' => $done, 'message' => $done . ' suggestion(s) rejected with reason “' . $reason . '”.' );
	}

	/** Reuses 414's instant-retry path; no second publication implementation. */
	public static function retry( $id ) {
		$id = (int) $id;
		if ( ! self::can_manage() || ! $id || 'tdt_submission' !== get_post_type( $id ) ) {
			return array( 'ok' => false, 'message' => 'Not allowed.' );
		}
		if ( ! self::meta( $id, '_tdt_sub_instant' ) || ! self::meta( $id, '_tdt_sub_ia_paid' ) ) {
			return array( 'ok' => false, 'message' => 'Not a paid instant submission.' );
		}
		if ( ! function_exists( 'tdt_ia_generate_draft_run' ) ) { return array( 'ok' => false, 'message' => 'Instant publication is unavailable.' ); }
		update_post_meta( $id, '_tdt_sub_ia_state', 'draft_pending' );
		delete_post_meta( $id, '_tdt_sub_ia_error' );
		tdt_ia_generate_draft_run( $id );
		$state = self::meta( $id, '_tdt_sub_ia_state' );
		self::audit_add( 'retry_publish', $id, 'Publication retried; state now ' . $state . '.' );
		self::flush();
		return array( 'ok' => true, 'state' => $state, 'message' => 'Publication retried. Current state: ' . $state . '.' );
	}

	/** Resend a receipt or a decision email, using the existing composers/senders. */
	public static function resend( $id, $what ) {
		$id = (int) $id;
		$what = in_array( (string) $what, array( 'receipt', 'approval' ), true ) ? (string) $what : '';
		if ( ! self::can_manage() || ! $id || '' === $what || 'tdt_suggestion' !== get_post_type( $id ) ) {
			return array( 'ok' => false, 'message' => 'Not allowed.' );
		}
		if ( function_exists( 'tdt_journey_rate_ok' ) && ! tdt_journey_rate_ok( 'tdta_pipeline_resend', self::RESEND_LIMIT, self::RESEND_WINDOW, get_current_user_id() ) ) {
			return array( 'ok' => false, 'message' => 'Resend limit reached. Try again later.' );
		}
		if ( 'receipt' === $what ) {
			if ( ! function_exists( 'tdt_sg_receipt' ) ) { return array( 'ok' => false, 'message' => 'Receipt sender unavailable.' ); }
			$sent = tdt_sg_receipt( $id );
		} else {
			if ( ! function_exists( 'tdt_sg_compose_email' ) || ! function_exists( 'tdt_sg_send_mail' ) ) { return array( 'ok' => false, 'message' => 'Approval sender unavailable.' ); }
			$state = self::meta( $id, '_tdt_sg_state' );
			if ( ! in_array( $state, array( 'approved', 'converted', 'rejected' ), true ) ) {
				return array( 'ok' => false, 'message' => 'Only a decided suggestion can have its decision email resent.' );
			}
			$decision = 'rejected' === $state ? 'reject' : 'approve';
			$mail = tdt_sg_compose_email( $id, $decision );
			$to = self::meta( $id, '_tdt_sg_mail_to' ) ?: self::meta( $id, '_tdt_sg_email' );
			$sent = is_email( $to ) ? (bool) tdt_sg_send_mail( $to, (string) ( $mail['subject'] ?? '' ), (string) ( $mail['body'] ?? '' ) ) : false;
			if ( $sent && function_exists( 'tdt_sub_log_mail' ) ) {
				tdt_sub_log_mail( array( 'to' => $to, 'subject' => (string) ( $mail['subject'] ?? '' ), 'decision' => 'suggestion_resend', 'post_id' => $id, 'via' => 'tdta-pipeline' ) );
			}
		}
		self::audit_add( 'resend_' . $what, $id, $sent ? 'Resent successfully.' : 'Resend failed.' );
		self::flush();
		return array( 'ok' => (bool) $sent, 'message' => $sent ? 'Email resent.' : 'Email could not be sent.' );
	}

	/** Post-publication spot check. Legacy tools with no linkage are left untouched. */
	public static function spot_check( $id ) {
		$id = (int) $id;
		if ( ! self::can_manage() || ! $id || 'tool' !== get_post_type( $id ) ) {
			return array( 'ok' => false, 'message' => 'Not allowed.' );
		}
		if ( 'publish' !== get_post_status( $id ) ) { return array( 'ok' => false, 'message' => 'Only a live tool can be spot-checked.' ); }
		$linked = get_posts( array( 'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids',
			'meta_query' => array( array( 'key' => '_tdt_sub_created_post', 'value' => (string) $id, 'compare' => '=' ) ) ) );
		if ( ! $linked ) { return array( 'ok' => false, 'message' => 'Legacy tool: no payment lineage — use the classic editor instead.' ); }
		$state = (string) get_post_meta( $id, '_tdt_review_state', true );
		if ( 'spot_checked' === $state ) { return array( 'ok' => true, 'message' => 'Already spot-checked.', 'state' => $state ); }
		update_post_meta( $id, '_tdt_review_state', 'spot_checked' );
		update_post_meta( $id, '_tdt_reviewed_at', time() );
		self::audit_add( 'spot_check', $id, 'Published tool marked as spot-checked.' );
		self::flush();
		return array( 'ok' => true, 'state' => 'spot_checked', 'message' => 'Marked as spot-checked.' );
	}

	/* --------------------------------------------------------- cron ------ */

	/** Daily sweep: mark stale v2 checkouts abandoned. Sends NO email. */
	public static function abandon_stale() {
		$ids = get_posts( array(
			'post_type' => 'tdt_submission', 'post_status' => 'any', 'posts_per_page' => 100,
			'fields' => 'ids', 'date_query' => array( array( 'before' => gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) ),
			'meta_query' => array(
				'relation' => 'AND',
				array( 'key' => '_tdt_sub_ia_state', 'value' => 'awaiting_payment', 'compare' => '=' ),
				array( 'key' => '_tdt_sub_from_suggestion', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ),
			),
		) );
		$n = 0;
		foreach ( (array) $ids as $id ) {
			if ( self::post_time( $id ) > time() - 7 * DAY_IN_SECONDS ) { continue; }
			update_post_meta( $id, '_tdt_sub_ia_state', 'abandoned' );
			self::audit_add( 'abandon_stale', $id, 'Checkout abandoned after 7 days; no email sent.' );
			$n++;
		}
		if ( $n ) { self::flush(); }
		return $n;
	}

	/* ------------------------------------------------------- settings ---- */

	public static function settings() {
		$defaults = array(
			'timing_days' => self::decision_days(),
			'expiry_days' => defined( 'TDT_JOURNEY_EXPIRY_DAYS' ) ? (int) TDT_JOURNEY_EXPIRY_DAYS : 30,
			'run_cap'     => defined( 'TDT_JOURNEY_RUN_CAP' ) ? (int) TDT_JOURNEY_RUN_CAP : 10,
			'llm_cap'     => 60,
			'llm_kill_switch' => 0,
			'relationship_flow' => 0,
		);
		$saved = get_option( self::SETTINGS_OPTION, array() );
		$out = function_exists( 'wp_parse_args' ) ? wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults ) : array_merge( $defaults, is_array( $saved ) ? $saved : array() );
		$flags = function_exists( 'tdt_journey_flags' ) ? tdt_journey_flags() : array( 'pipeline' => 0 );
		$pending = (int) ( function_exists( 'tdt_sg_counts' ) ? ( tdt_sg_counts()['pending'] ?? 0 ) : 0 );
		$warning = function_exists( 'tdt_journey_backlog_warning' ) ? tdt_journey_backlog_warning( $pending, (int) $out['run_cap'] ) : '';
		return array(
			'flags' => $flags,
			'values' => $out,
			'backlog_warning' => self::redact( $warning ),
			'pending' => $pending,
			'constant_backed' => array( 'timing_days' => 'TDT_JOURNEY_DECISION_DAYS', 'expiry_days' => 'TDT_JOURNEY_EXPIRY_DAYS', 'run_cap' => 'TDT_JOURNEY_RUN_CAP' ),
			'ai_available' => function_exists( 'tdt_ca_llm' ),
		);
	}

	public static function save_settings( $body ) {
		if ( ! self::can_manage() ) { return array( 'ok' => false, 'message' => 'Not allowed.' ); }
		$body = (array) $body;
		$flag_option = defined( 'TDT_JOURNEY_FLAG_OPTION' ) ? TDT_JOURNEY_FLAG_OPTION : 'tdt_journey_flags';
		$flags = function_exists( 'tdt_journey_flags' ) ? tdt_journey_flags() : array();
		$in_flags = isset( $body['flags'] ) && is_array( $body['flags'] ) ? $body['flags'] : array();
		foreach ( $flags as $key => $old ) {
			if ( array_key_exists( $key, $in_flags ) ) { $flags[ $key ] = empty( $in_flags[ $key ] ) ? 0 : 1; }
		}
		update_option( $flag_option, $flags );

		$cur = self::settings();
		$vals = $cur['values'];
		$in_values = isset( $body['values'] ) && is_array( $body['values'] ) ? $body['values'] : $body;
		$map = array(
			'timing_days' => 90, 'expiry_days' => 365, 'run_cap' => 200,
			'llm_cap' => 100, 'llm_kill_switch' => 1, 'relationship_flow' => 1,
		);
		foreach ( $map as $key => $cap ) {
			if ( array_key_exists( $key, $in_values ) ) { $vals[ $key ] = max( 0, min( $cap, (int) $in_values[ $key ] ) ); }
		}
		update_option( self::SETTINGS_OPTION, $vals );
		self::audit_add( 'settings', 0, 'Pipeline settings saved.' );
		self::flush();
		return array( 'ok' => true, 'message' => 'Settings saved.', 'flags' => $flags, 'values' => $vals );
	}
}
