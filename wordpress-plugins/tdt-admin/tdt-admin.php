<?php
/**
 * Plugin Name: TDT Admin
 * Description: A calm, visual command centre for The Design Tools directory. A React shell over the site's existing engines (dashboard stats, link health, submissions). Deactivate to return to the classic admin instantly — nothing is migrated or deleted.
 * Version: 0.3.0
 * Author: The Design Tools
 * Text Domain: tdt-admin
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 *
 * House rules honoured (see docs/tdt-admin/PHASE-1-AUDIT.md):
 * - Every route and screen is capability-gated; customer accounts never see any of it.
 * - /wp/v2/ stays locked (snippet 23); this plugin adds only tdt-admin/v1 routes.
 * - Admin REST reads are cache-busted client-side (LiteSpeed caches authenticated GETs).
 * - No snippet is edited. Snippet 388/341 resume the moment this plugin is off.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( defined( 'TDTA_LOADED' ) ) { return; } // unique constant — grep-checked against wp_snippets 11 Dec 2026
define( 'TDTA_LOADED', true );

define( 'TDTA_VERSION', '0.3.0' );
define( 'TDTA_DIR', plugin_dir_path( __FILE__ ) );
define( 'TDTA_URL', plugin_dir_url( __FILE__ ) );

require_once TDTA_DIR . 'includes/class-tdta-home.php';
require_once TDTA_DIR . 'includes/class-tdta-rest.php';
require_once TDTA_DIR . 'includes/class-tdta-menu.php';
require_once TDTA_DIR . 'includes/class-tdta-pipeline.php';

TDTA_REST::init();
if ( is_admin() ) {
	TDTA_Menu::init();
}

/* Journey v2 Phase 4: idle paid checkouts become 'abandoned' after 7 days.
   This is a state read by Pipeline — it never sends a reminder email. */
add_action( 'tdta_pipeline_daily', array( 'TDTA_Pipeline', 'abandon_stale' ) );
if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'pipeline' ) ) {
	if ( ! wp_next_scheduled( 'tdta_pipeline_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'tdta_pipeline_daily' );
	}
} else {
	wp_clear_scheduled_hook( 'tdta_pipeline_daily' );
}

/**
 * Which admin experience this user wants: 'new' (default) or 'classic'.
 * Only meaningful for users who can edit posts — customers never reach wp-admin.
 */
function tdta_mode( $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) { return 'classic'; }
	$mode = get_user_meta( $user_id, 'tdta_mode', true );
	return 'classic' === $mode ? 'classic' : 'new';
}

function tdta_is_new( $user_id = 0 ) {
	return 'new' === tdta_mode( $user_id );
}

/** The screens + Advanced. Single source of truth for menu, assets and routing. */
function tdta_screens() {
	return array(
		'tdt-admin'       => array( 'label' => __( 'Home', 'tdt-admin' ),        'cap' => 'edit_posts',      'icon' => 'dashicons-admin-home',     'phase' => 2 ),
		'tdt-tools'       => array( 'label' => __( 'Tools', 'tdt-admin' ),       'cap' => 'edit_posts',      'icon' => 'dashicons-admin-generic',  'phase' => 3 ),
		'tdt-categories'  => array( 'label' => __( 'Categories', 'tdt-admin' ),  'cap' => 'edit_posts',      'icon' => 'dashicons-category',       'phase' => 4 ),
		'tdt-submissions' => array( 'label' => __( 'Submissions', 'tdt-admin' ), 'cap' => 'edit_posts',      'icon' => 'dashicons-inbox',          'phase' => 4 ),
		/* Lead-gen suggestion queue: decisions send email, so manage_options. */
		'tdt-suggestions' => array( 'label' => __( 'Suggestions', 'tdt-admin' ), 'cap' => 'manage_options',  'icon' => 'dashicons-megaphone',      'phase' => 4 ),
		/* Journey v2 Phase 4: the one internal view of the whole journey. */
		'tdt-pipeline'    => array( 'label' => __( 'Pipeline', 'tdt-admin' ),    'cap' => 'manage_options',  'icon' => 'dashicons-filter',        'phase' => 4 ),
		'tdt-health'      => array( 'label' => __( 'Health', 'tdt-admin' ),      'cap' => 'edit_posts',      'icon' => 'dashicons-heart',          'phase' => 5 ),
		'tdt-settings'    => array( 'label' => __( 'Settings', 'tdt-admin' ),    'cap' => 'manage_options',  'icon' => 'dashicons-admin-settings', 'phase' => 5 ),
		'tdt-advanced'    => array( 'label' => __( 'Advanced', 'tdt-admin' ),    'cap' => 'edit_posts',      'icon' => 'dashicons-menu-alt3',      'phase' => 2 ),
	);
}

/** Classic fallback URL for each screen (used by placeholders and the palette). */
function tdta_classic_url( $slug ) {
	$map = array(
		'tdt-admin'       => admin_url( 'admin.php?page=tdt-dashboard' ),
		'tdt-tools'       => admin_url( 'edit.php?post_type=tool' ),
		'tdt-categories'  => admin_url( 'edit-tags.php?taxonomy=tool_category&post_type=tool' ),
		'tdt-submissions' => admin_url( 'edit.php?post_type=tdt_submission&tdt_state=pending' ),
		'tdt-suggestions' => admin_url( 'edit.php?post_type=tdt_suggestion' ),
		'tdt-pipeline'    => admin_url( 'admin.php?page=tdt-pipeline' ),
		'tdt-health'      => admin_url( 'edit.php?post_type=tool&page=tdt-link-health' ),
		'tdt-settings'    => admin_url( 'options-general.php' ),
		'tdt-advanced'    => admin_url( 'index.php' ),
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : admin_url();
}
