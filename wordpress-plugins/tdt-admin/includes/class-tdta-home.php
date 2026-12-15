<?php
/**
 * Home screen data. Reads the site's existing engines where they exist:
 * snippet 341 (tdt_dash_stats) for the submission queue and editorial health,
 * snippet 372 (tdt_lh_summary) for link verdicts. Everything else is a cheap
 * direct query. Cached 10 minutes; ?force=1 rebuilds.
 *
 * @package TDT_Admin
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class TDTA_Home {

	const CACHE = 'tdta_home_v2';

	public static function data( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::CACHE );
			if ( is_array( $cached ) ) { return $cached; }
		}

		global $wpdb;
		$out = array();

		/* --- catalogue counts ------------------------------------------- */
		$counts = (array) wp_count_posts( 'tool' );
		$live   = (int) ( $counts['publish'] ?? 0 );
		$draft  = (int) ( $counts['draft'] ?? 0 );
		$pend   = (int) ( $counts['pending'] ?? 0 );
		$future = (int) ( $counts['future'] ?? 0 );

		$out['counts'] = array(
			'total'     => $live + $draft + $pend + $future,
			'published' => $live,
			'drafts'    => $draft + $future,
			'pending'   => $pend,
		);

		/* Added in the last 7 days (any live status, not trash). */
		$week = new WP_Query( array(
			'post_type'      => 'tool',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'date_query'     => array( array( 'after' => '7 days ago' ) ),
		) );
		$out['counts']['added_week'] = (int) $week->found_posts;

		/* --- 30-day growth: tools created per day ------------------------ */
		$rows = $wpdb->get_results(
			"SELECT DATE(post_date) AS d, COUNT(*) AS n
			   FROM {$wpdb->posts}
			  WHERE post_type = 'tool'
			    AND post_status IN ('publish','draft','pending','future')
			    AND post_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
			  GROUP BY DATE(post_date) ORDER BY d ASC"
		);
		$by_day = array();
		foreach ( (array) $rows as $r ) { $by_day[ $r->d ] = (int) $r->n; }
		$series = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$day      = gmdate( 'Y-m-d', strtotime( "-$i days" ) );
			$series[] = array( 'date' => $day, 'added' => isset( $by_day[ $day ] ) ? $by_day[ $day ] : 0 );
		}
		$out['growth'] = array(
			'series' => $series,
			'added'  => array_sum( wp_list_pluck( $series, 'added' ) ),
		);

		/* --- submission queue + editorial health (reuse 341) ------------- */
		$stats = function_exists( 'tdt_dash_stats' ) ? tdt_dash_stats() : array();
		$sub   = isset( $stats['sub'] ) ? $stats['sub'] : array();
		$out['submissions_pending'] = (int) ( $sub['tool_pending'] ?? 0 ) + (int) ( $sub['prompt_pending'] ?? 0 ) + (int) ( $sub['trend_image_pending'] ?? 0 );

		/* Tool Suggestions lead queue (separate CPT/snippet; 0 when off). */
		$sg_counts = function_exists( 'tdt_sg_counts' ) ? tdt_sg_counts() : array();
		$out['suggestions_pending'] = (int) ( $sg_counts['pending'] ?? 0 );

		$out['no_drawbacks'] = isset( $stats['tools_no_drawbacks'] )
			? (int) $stats['tools_no_drawbacks']
			: (int) $wpdb->get_var(
				"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
				 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_drawbacks'
				 WHERE p.post_type = 'tool' AND p.post_status = 'publish'
				   AND ( m.meta_id IS NULL OR TRIM(COALESCE(m.meta_value,'')) = '' )"
			);

		/* Published tools with neither a summary nor body text. */
		$out['no_description'] = (int) $wpdb->get_var(
			"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_summary'
			 WHERE p.post_type = 'tool' AND p.post_status = 'publish'
			   AND TRIM(COALESCE(p.post_content,'')) = ''
			   AND ( m.meta_id IS NULL OR TRIM(COALESCE(m.meta_value,'')) = '' )"
		);

		/* Published tools with no discipline (tool_category term). */
		$out['no_category'] = (int) $wpdb->get_var(
			"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
			 WHERE p.post_type = 'tool' AND p.post_status = 'publish'
			   AND NOT EXISTS (
			     SELECT 1 FROM {$wpdb->term_relationships} tr
			     INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			     WHERE tr.object_id = p.ID AND tt.taxonomy = 'tool_category'
			   )"
		);

		/* --- link health (reuse 372) ------------------------------------- */
		$lh = function_exists( 'tdt_lh_summary' ) ? tdt_lh_summary() : null;
		$out['links'] = is_array( $lh ) ? array(
			'available' => true,
			'broken'    => (int) $lh['broken'],
			'parked'    => (int) $lh['parked'],
			'flagged'   => (int) $lh['flagged'],
			'watch'     => (int) $lh['watch'],
			'coverage'  => (int) $lh['coverage'],
		) : array( 'available' => false );

		/* --- needs attention: one row per problem, each with a fix link --- */
		$attention = array();
		if ( $out['submissions_pending'] > 0 ) {
			$attention[] = array(
				'key'   => 'submissions',
				'count' => $out['submissions_pending'],
				'label' => __( 'submissions waiting for a decision', 'tdt-admin' ),
				'url'   => admin_url( 'edit.php?post_type=tdt_submission&tdt_state=pending' ),
				'cta'   => __( 'Review', 'tdt-admin' ),
			);
		}
		if ( $out['suggestions_pending'] > 0 ) {
			$attention[] = array(
				'key'   => 'suggestions',
				'count' => $out['suggestions_pending'],
				'label' => __( 'tool suggestions waiting (5-day AI review sweeps these)', 'tdt-admin' ),
				'url'   => admin_url( 'admin.php?page=tdt-suggestions' ),
				'cta'   => __( 'Review', 'tdt-admin' ),
			);
		}
		if ( $out['no_drawbacks'] > 0 ) {
			$attention[] = array(
				'key'   => 'drawbacks',
				'count' => $out['no_drawbacks'],
				'label' => __( 'published tools without drawbacks', 'tdt-admin' ),
				'url'   => admin_url( 'edit.php?post_type=tool' ),
				'cta'   => __( 'Fix', 'tdt-admin' ),
			);
		}
		if ( is_array( $lh ) && (int) $lh['flagged'] > 0 ) {
			$attention[] = array(
				'key'   => 'links',
				'count' => (int) $lh['flagged'],
				'label' => __( 'tool links broken, parked or moved', 'tdt-admin' ),
				'url'   => admin_url( 'edit.php?post_type=tool&page=tdt-link-health' ),
				'cta'   => __( 'Fix', 'tdt-admin' ),
			);
		}
		if ( $out['no_description'] > 0 ) {
			$attention[] = array(
				'key'   => 'description',
				'count' => $out['no_description'],
				'label' => __( 'tools missing a description', 'tdt-admin' ),
				'url'   => admin_url( 'edit.php?post_type=tool' ),
				'cta'   => __( 'Fix', 'tdt-admin' ),
			);
		}
		if ( $out['no_category'] > 0 ) {
			$attention[] = array(
				'key'   => 'category',
				'count' => $out['no_category'],
				'label' => __( 'tools without a category', 'tdt-admin' ),
				'url'   => admin_url( 'edit.php?post_type=tool' ),
				'cta'   => __( 'Fix', 'tdt-admin' ),
			);
		}
		$out['attention'] = $attention;

		/* --- recently edited --------------------------------------------- */
		$recent = get_posts( array(
			'post_type'      => 'tool',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => 6,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		) );
		$out['recent'] = array();
		foreach ( $recent as $p ) {
			$terms = get_the_terms( $p, 'tool_category' );
			$cat   = ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';
			$out['recent'][] = array(
				'id'       => $p->ID,
				'title'    => get_the_title( $p ),
				'status'   => $p->post_status,
				'category' => $cat,
				'pricing'  => (string) get_post_meta( $p->ID, 'tool_pricing_model', true ),
				'edited'   => human_time_diff( strtotime( $p->post_modified_gmt ), time() ) . ' ' . __( 'ago', 'tdt-admin' ),
				'edit'     => get_edit_post_link( $p->ID, 'raw' ),
				'view'     => 'publish' === $p->post_status ? get_permalink( $p ) : '',
			);
		}

		$out['generated'] = time();
		set_transient( self::CACHE, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}
}
