<?php
/**
 * REST layer: one narrow namespace, every route capability-gated.
 * Reads reuse the existing engines (341 stats, 372 link health) when present.
 *
 * @package TDT_Admin
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class TDTA_REST {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$ns = 'tdt-admin/v1';

		register_rest_route( $ns, '/home', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'home' ),
			'permission_callback' => array( __CLASS__, 'can_edit' ),
			'args'                => array(
				'force' => array( 'type' => 'boolean', 'default' => false ),
			),
		) );

		register_rest_route( $ns, '/search', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'search' ),
			'permission_callback' => array( __CLASS__, 'can_edit' ),
			'args'                => array(
				's' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
			),
		) );

		register_rest_route( $ns, '/screens', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'screens' ),
			'permission_callback' => array( __CLASS__, 'can_edit' ),
		) );

		/* Tool Suggestions queue (snippet_tool_suggestions.php). Every call
		   is function_exists()-guarded: with that snippet off the screen
		   reports itself unavailable instead of fatalling. */
		register_rest_route( $ns, '/suggestions', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'suggestions' ),
			'permission_callback' => array( __CLASS__, 'can_manage' ),
			'args'                => array(
				'state' => array( 'type' => 'string', 'default' => 'pending', 'sanitize_callback' => 'sanitize_key' ),
				'limit' => array( 'type' => 'integer', 'default' => 50 ),
			),
		) );

		register_rest_route( $ns, '/suggestions/decide', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'suggestion_decide' ),
			'permission_callback' => array( __CLASS__, 'can_manage' ),
			'args'                => array(
				'id'       => array( 'type' => 'integer', 'required' => true ),
				'decision' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
				'dry_run'  => array( 'type' => 'boolean', 'default' => false ),
			),
		) );

		register_rest_route( $ns, '/suggestions/ai-check', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'suggestion_ai_check' ),
			'permission_callback' => array( __CLASS__, 'can_manage' ),
			'args'                => array(
				'id' => array( 'type' => 'integer', 'required' => true ),
			),
		) );

		register_rest_route( $ns, '/suggestions/run', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'suggestion_run' ),
			'permission_callback' => array( __CLASS__, 'can_manage' ),
			'args'                => array(
				'dry_run' => array( 'type' => 'boolean', 'default' => false ),
			),
		) );

		register_rest_route( $ns, '/prefs', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_prefs' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_prefs' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
		) );

		/* ------------------------------------------------- Pipeline (P4) -- */
		/* Every route has its own permission callback. Customer accounts are
		   refused by TDTA_Pipeline::is_customer() even after a role collision.
		   No route is public; resend carries an extra user-scoped rate limit. */
		register_rest_route( $ns, '/pipeline', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'pipeline_list' ),
			'permission_callback' => array( __CLASS__, 'can_view_pipeline' ),
			'args'                => array(
				'stage'        => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
				'source'       => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
				'relationship' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
				'language'     => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
				'from'         => array( 'type' => 'string', 'default' => '' ),
				'to'           => array( 'type' => 'string', 'default' => '' ),
				'attention'    => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
				's'            => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'paged'        => array( 'type' => 'integer', 'default' => 1 ),
				'per_page'     => array( 'type' => 'integer', 'default' => 25 ),
			),
		) );

		register_rest_route( $ns, '/pipeline/detail', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'pipeline_detail' ),
			'permission_callback' => array( __CLASS__, 'can_view_pipeline' ),
			'args'                => array( 'id' => array( 'type' => 'integer', 'required' => true ) ),
		) );

		register_rest_route( $ns, '/pipeline/decide', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'pipeline_decide' ),
			'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
			'args'                => array(
				'id' => array( 'type' => 'integer', 'required' => true ),
				'decision' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
				'note' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'_wpnonce' => array( 'type' => 'string', 'required' => true ),
			),
		) );

		register_rest_route( $ns, '/pipeline/bulk-reject', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'pipeline_bulk_reject' ),
			'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
			'args'                => array(
				'ids' => array( 'type' => 'array', 'required' => true, 'items' => array( 'type' => 'integer' ) ),
				'reason' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
				'note' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				'_wpnonce' => array( 'type' => 'string', 'required' => true ),
			),
		) );

		register_rest_route( $ns, '/pipeline/retry', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'pipeline_retry' ),
			'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
			'args'                => array(
				'id' => array( 'type' => 'integer', 'required' => true ),
				'_wpnonce' => array( 'type' => 'string', 'required' => true ),
			),
		) );

		register_rest_route( $ns, '/pipeline/resend', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'pipeline_resend' ),
			'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
			'args'                => array(
				'id' => array( 'type' => 'integer', 'required' => true ),
				'what' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
				'_wpnonce' => array( 'type' => 'string', 'required' => true ),
			),
		) );

		register_rest_route( $ns, '/pipeline/spot-check', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'pipeline_spot_check' ),
			'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
			'args'                => array(
				'id' => array( 'type' => 'integer', 'required' => true ),
				'_wpnonce' => array( 'type' => 'string', 'required' => true ),
			),
		) );

		register_rest_route( $ns, '/pipeline/funnel', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'pipeline_funnel' ),
			'permission_callback' => array( __CLASS__, 'can_view_pipeline' ),
			'args'                => array( 'days' => array( 'type' => 'integer', 'default' => 30 ) ),
		) );

		register_rest_route( $ns, '/pipeline/settings', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'pipeline_settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'pipeline_save_settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage_pipeline' ),
				'args'                => array( '_wpnonce' => array( 'type' => 'string', 'required' => true ) ),
			),
		) );
	}

	/* -------------------------------------------------- Pipeline gates --- */

	public static function can_view_pipeline() {
		return class_exists( 'TDTA_Pipeline' ) && TDTA_Pipeline::can_view();
	}

	public static function can_manage_pipeline() {
		return class_exists( 'TDTA_Pipeline' ) && TDTA_Pipeline::can_manage();
	}

	/** Per-action nonce; a missing or stale nonce never reaches the action layer. */
	public static function pipeline_nonce_ok( $req, $action ) {
		$nonce = (string) $req->get_param( '_wpnonce' );
		return '' !== $nonce && function_exists( 'wp_verify_nonce' ) && (bool) wp_verify_nonce( $nonce, 'tdta_pipeline_' . $action );
	}

	private static function pipeline_off() {
		return new WP_Error( 'tdta_pipeline_off', 'The Pipeline is off.', array( 'status' => 404 ) );
	}

	private static function pipeline_guard( $req, $action ) {
		if ( ! class_exists( 'TDTA_Pipeline' ) || ! TDTA_Pipeline::is_on() ) { return self::pipeline_off(); }
		if ( ! self::pipeline_nonce_ok( $req, $action ) ) {
			return new WP_Error( 'tdta_pipeline_nonce', 'Session expired — reload the Pipeline and try again.', array( 'status' => 403 ) );
		}
		return null;
	}

	/* ------------------------------------------------ Pipeline callbacks - */

	public static function pipeline_list( WP_REST_Request $req ) {
		if ( ! class_exists( 'TDTA_Pipeline' ) || ! TDTA_Pipeline::is_on() ) { return self::pipeline_off(); }
		return rest_ensure_response( TDTA_Pipeline::query( array(
			'stage' => (string) $req->get_param( 'stage' ),
			'source' => (string) $req->get_param( 'source' ),
			'relationship' => (string) $req->get_param( 'relationship' ),
			'language' => (string) $req->get_param( 'language' ),
			'from' => (string) $req->get_param( 'from' ),
			'to' => (string) $req->get_param( 'to' ),
			'attention' => (string) $req->get_param( 'attention' ),
			's' => (string) $req->get_param( 's' ),
			'paged' => (int) $req->get_param( 'paged' ) ?: 1,
			'per_page' => (int) $req->get_param( 'per_page' ) ?: 25,
		) ) );
	}

	public static function pipeline_detail( WP_REST_Request $req ) {
		if ( ! class_exists( 'TDTA_Pipeline' ) || ! TDTA_Pipeline::is_on() ) { return self::pipeline_off(); }
		$detail = TDTA_Pipeline::detail( (int) $req->get_param( 'id' ) );
		return is_wp_error( $detail ) ? $detail : rest_ensure_response( $detail );
	}

	public static function pipeline_decide( WP_REST_Request $req ) {
		$bad = self::pipeline_guard( $req, 'decide' );
		if ( $bad ) { return $bad; }
		// Bulk rejection is a separate action; this endpoint only ever decides one.
		return rest_ensure_response( TDTA_Pipeline::decide( (int) $req->get_param( 'id' ), (string) $req->get_param( 'decision' ), (string) $req->get_param( 'note' ) ) );
	}

	public static function pipeline_bulk_reject( WP_REST_Request $req ) {
		$bad = self::pipeline_guard( $req, 'bulk-reject' );
		if ( $bad ) { return $bad; }
		return rest_ensure_response( TDTA_Pipeline::bulk_reject(
			(array) $req->get_param( 'ids' ),
			(string) $req->get_param( 'reason' ),
			(string) $req->get_param( 'note' )
		) );
	}

	public static function pipeline_retry( WP_REST_Request $req ) {
		$bad = self::pipeline_guard( $req, 'retry' );
		if ( $bad ) { return $bad; }
		return rest_ensure_response( TDTA_Pipeline::retry( (int) $req->get_param( 'id' ) ) );
	}

	public static function pipeline_resend( WP_REST_Request $req ) {
		$bad = self::pipeline_guard( $req, 'resend' );
		if ( $bad ) { return $bad; }
		return rest_ensure_response( TDTA_Pipeline::resend( (int) $req->get_param( 'id' ), (string) $req->get_param( 'what' ) ) );
	}

	public static function pipeline_spot_check( WP_REST_Request $req ) {
		$bad = self::pipeline_guard( $req, 'spot-check' );
		if ( $bad ) { return $bad; }
		return rest_ensure_response( TDTA_Pipeline::spot_check( (int) $req->get_param( 'id' ) ) );
	}

	public static function pipeline_funnel( WP_REST_Request $req ) {
		if ( ! class_exists( 'TDTA_Pipeline' ) || ! TDTA_Pipeline::is_on() ) { return self::pipeline_off(); }
		return rest_ensure_response( TDTA_Pipeline::funnel( (int) $req->get_param( 'days' ) ) );
	}

	public static function pipeline_settings() {
		if ( ! class_exists( 'TDTA_Pipeline' ) ) { return self::pipeline_off(); }
		return rest_ensure_response( TDTA_Pipeline::settings() );
	}

	public static function pipeline_save_settings( WP_REST_Request $req ) {
		if ( ! class_exists( 'TDTA_Pipeline' ) ) { return self::pipeline_off(); }
		// Settings must work while the flag is OFF so staff can switch it on.
		if ( ! self::pipeline_nonce_ok( $req, 'settings' ) ) {
			return new WP_Error( 'tdta_pipeline_nonce', 'Session expired — reload the Pipeline and try again.', array( 'status' => 403 ) );
		}
		$body = (array) $req->get_json_params();
		return rest_ensure_response( TDTA_Pipeline::save_settings( $body ) );
	}

	private static function sugg_unavailable() {
		return new WP_Error( 'tdt_sugg_off', __( 'Tool Suggestions are off — the suggestions snippet is not active.', 'tdt-admin' ), array( 'status' => 503 ) );
	}

	/** Suggestions queue + counts + run status (one screen load). */
	public static function suggestions( WP_REST_Request $req ) {
		if ( ! function_exists( 'tdt_sg_list' ) ) { return self::sugg_unavailable(); }
		$list = tdt_sg_list(
			(string) $req->get_param( 'state' ),
			(int) $req->get_param( 'limit' )
		);
		$s = function_exists( 'tdt_sg_settings' ) ? tdt_sg_settings() : array();
		$list['status'] = array(
			'enabled'       => ! empty( $s['enabled'] ),
			'approve_score' => isset( $s['approve_score'] ) ? (int) $s['approve_score'] : 60,
			'test_email'    => (string) ( $s['test_email'] ?? '' ),
			'cron_next'     => ( defined( 'TDT_SG_HOOK' ) && wp_next_scheduled( TDT_SG_HOOK ) ) ? wp_date( 'Y-m-d H:i', (int) wp_next_scheduled( TDT_SG_HOOK ) ) : '',
			'ai_on'         => function_exists( 'tdt_ca_llm' ),
			'classic_url'   => admin_url( 'edit.php?post_type=tdt_suggestion' ),
		);
		return rest_ensure_response( $list );
	}

	public static function suggestion_decide( WP_REST_Request $req ) {
		if ( ! function_exists( 'tdt_sg_decide' ) ) { return self::sugg_unavailable(); }
		$r = tdt_sg_decide(
			(int) $req->get_param( 'id' ),
			(string) $req->get_param( 'decision' ),
			'tdt-admin',
			(bool) $req->get_param( 'dry_run' )
		);
		return rest_ensure_response( $r );
	}

	/** Score only — never decides, never emails. */
	public static function suggestion_ai_check( WP_REST_Request $req ) {
		if ( ! function_exists( 'tdt_sg_ai_review' ) ) { return self::sugg_unavailable(); }
		return rest_ensure_response( tdt_sg_ai_review( (int) $req->get_param( 'id' ), false, 'tdt-admin-ai-check' ) );
	}

	public static function suggestion_run( WP_REST_Request $req ) {
		if ( ! function_exists( 'tdt_sg_run' ) ) { return self::sugg_unavailable(); }
		return rest_ensure_response( tdt_sg_run( 'tdt-admin', (bool) $req->get_param( 'dry_run' ) ) );
	}

	public static function can_edit() {
		// Mirror the pipeline gate (class-tdta-pipeline.php): a customer
		// account is refused even if some plugin grants it edit_posts.
		// Routes behind this return draft/pending titles + edit links.
		return class_exists( 'TDTA_Pipeline' ) && ! TDTA_Pipeline::is_customer() && current_user_can( 'edit_posts' );
	}

	/* Suggestions decide by email — stricter than the read screens. */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public static function home( WP_REST_Request $req ) {
		return rest_ensure_response( TDTA_Home::data( (bool) $req->get_param( 'force' ) ) );
	}

	/** Tool search for the command palette. Top 8, published first. */
	public static function search( WP_REST_Request $req ) {
		$s = trim( (string) $req->get_param( 's' ) );
		if ( '' === $s ) { return rest_ensure_response( array( 'tools' => array() ) ); }

		$q = new WP_Query( array(
			'post_type'      => 'tool',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			's'              => $s,
			'posts_per_page' => 8,
			'orderby'        => 'relevance',
			'no_found_rows'  => true,
		) );

		$tools = array();
		foreach ( $q->posts as $p ) {
			$tools[] = array(
				'id'     => $p->ID,
				'title'  => get_the_title( $p ),
				'status' => $p->post_status,
				'edit'   => get_edit_post_link( $p->ID, 'raw' ),
				'view'   => 'publish' === $p->post_status ? get_permalink( $p ) : '',
			);
		}
		return rest_ensure_response( array( 'tools' => $tools ) );
	}

	/**
	 * Every admin destination, grouped. Reuses snippet 341's task list — the
	 * site's single registry of admin screens — so new screens appear here
	 * automatically. Falls back to a small curated list if 341 is off.
	 */
	public static function screens() {
		$groups = array();
		if ( function_exists( 'tdt_dash_tasks' ) ) {
			foreach ( tdt_dash_tasks() as $group => $rows ) {
				$items = array();
				foreach ( (array) $rows as $row ) {
					$items[] = array(
						'label' => html_entity_decode( wp_strip_all_tags( $row[0] ), ENT_QUOTES ),
						'url'   => $row[1],
						'hint'  => isset( $row[3] ) ? html_entity_decode( wp_strip_all_tags( $row[3] ), ENT_QUOTES ) : '',
						'keys'  => isset( $row[2] ) ? $row[2] : '',
					);
				}
				$groups[] = array(
					'label' => html_entity_decode( wp_strip_all_tags( $group ), ENT_QUOTES ),
					'items' => $items,
				);
			}
		} else {
			$groups[] = array(
				'label' => __( 'Classic admin', 'tdt-admin' ),
				'items' => array(
					array( 'label' => __( 'TDT Dashboard', 'tdt-admin' ), 'url' => admin_url( 'admin.php?page=tdt-dashboard' ), 'hint' => '', 'keys' => 'dashboard' ),
					array( 'label' => __( 'Tool Directory', 'tdt-admin' ), 'url' => admin_url( 'edit.php?post_type=tool' ), 'hint' => '', 'keys' => 'tools' ),
					array( 'label' => __( 'WordPress dashboard', 'tdt-admin' ), 'url' => admin_url( 'index.php' ), 'hint' => '', 'keys' => 'wp dashboard' ),
				),
			);
		}
		return rest_ensure_response( array( 'groups' => $groups ) );
	}

	public static function get_prefs() {
		$prefs = get_user_meta( get_current_user_id(), 'tdta_prefs', true );
		return rest_ensure_response( is_array( $prefs ) ? $prefs : array() );
	}

	/** Only whitelisted keys, only the current user's own meta. */
	public static function save_prefs( WP_REST_Request $req ) {
		$body  = (array) $req->get_json_params();
		$prefs = get_user_meta( get_current_user_id(), 'tdta_prefs', true );
		$prefs = is_array( $prefs ) ? $prefs : array();

		if ( isset( $body['theme'] ) && in_array( $body['theme'], array( 'light', 'dark' ), true ) ) {
			$prefs['theme'] = $body['theme'];
		}
		update_user_meta( get_current_user_id(), 'tdta_prefs', $prefs );
		return rest_ensure_response( $prefs );
	}
}
