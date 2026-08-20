// Register the "Tool" post type + its taxonomies + ACF fields.
// Managed by: The Design Tools build. Safe to edit in Snippets > Edit.

add_action( 'init', function () {

	register_post_type( 'tool', array(
		'labels' => array(
			'name'               => 'Tools',
			'singular_name'      => 'Tool',
			'add_new'            => 'Add New Tool',
			'add_new_item'       => 'Add New Tool',
			'edit_item'          => 'Edit Tool',
			'new_item'           => 'New Tool',
			'view_item'          => 'View Tool',
			'search_items'       => 'Search Tools',
			'not_found'          => 'No tools found',
			'all_items'          => 'All Tools',
			'menu_name'          => 'Tools',
		),
		'public'        => true,
		// No CPT archive: /tools/ is a real editable Page holding the
		// searchable directory. With has_archive on, the auto-generated
		// archive shadowed that page and it became unreachable.
		// Single-tool URLs (/tools/figma/) come from 'rewrite' below and
		// are unaffected by this.
		'has_archive'   => false,
		'menu_icon'     => 'dashicons-screenoptions',
		'menu_position' => 5,
		'supports'      => array( 'title', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
		'rewrite'       => array( 'slug' => 'tools', 'with_front' => false ),
		'show_in_rest'  => true,
		'rest_base'     => 'tools',
	) );

	register_taxonomy( 'tool_category', array( 'tool' ), array(
		'labels' => array(
			'name'          => 'Disciplines',
			'singular_name' => 'Discipline',
			'menu_name'     => 'Disciplines',
			'all_items'     => 'All Disciplines',
			'edit_item'     => 'Edit Discipline',
			'add_new_item'  => 'Add New Discipline',
		),
		'hierarchical'      => true,
		'public'            => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rest_base'         => 'tool_category',
		'rewrite'           => array( 'slug' => 'discipline', 'with_front' => false ),
	) );

	register_taxonomy( 'tool_persona', array( 'tool' ), array(
		'labels' => array(
			'name'          => 'Personas',
			'singular_name' => 'Persona',
			'menu_name'     => 'Personas',
			'all_items'     => 'All Personas',
		),
		'hierarchical'      => false,
		'public'            => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rest_base'         => 'tool_persona',
		'rewrite'           => array( 'slug' => 'for', 'with_front' => false ),
	) );

} );

// Expose the tool meta fields to the REST API so they can be read and edited
// programmatically and shown in the block editor sidebar.
add_action( 'init', function () {
	$fields = array(
		'tool_price'        => 'string',
		'tool_url'          => 'string',
		'tool_affiliate_url'=> 'string',
		'tool_pricing_model'=> 'string',
		'tool_platforms'    => 'string',
		'tool_discount_code'=> 'string',
		'tool_why'          => 'string',
		'tool_strengths'    => 'string',
		'tool_drawbacks'    => 'string',
		'tool_summary'      => 'string',
		'show_featured'     => 'boolean',
		'show_partner_pick' => 'boolean',
		'show_essential_ai' => 'boolean',
		// Open source is orthogonal to price: plenty of OSS tools are free,
		// but some (Penpot Cloud, Ghost Pro) charge for hosting while the
		// software itself stays open. Kept as its own flag rather than a
		// pricing_model value so both can be true at once.
		'tool_open_source'  => 'boolean',
		'tool_license'      => 'string',
		'tool_repo_url'     => 'string',
		// No sign-up: usable without creating an account. Same reasoning as
		// open source above — orthogonal to price (plenty of free tools still
		// gate the actual tool behind a login) and orthogonal to open source
		// (a closed tool can still ask nothing of you; an open one can still
		// require an account for its hosted version).
		'tool_no_signup'    => 'boolean',
		// In-house: built and run by thedesigntools.site itself, as opposed
		// to a third-party tool we're linking to. Distinct from tool_url
		// pointing at our own domain (which the five in-house tools already
		// do) because that's an implementation detail, not something meant
		// to be queried or badged — this is the deliberate, explicit flag.
		'tool_in_house'     => 'boolean',
	);
	foreach ( $fields as $key => $type ) {
		register_post_meta( 'tool', $key, array(
			'type'          => $type,
			'single'        => true,
			'show_in_rest'  => true,
			'auth_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
} );

// Register the ACF field group in code so the Tool editor shows clean form
// fields instead of raw HTML. Appears under Custom Fields in the admin.
add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group( array(
		'key'    => 'group_tool_details',
		'title'  => 'Tool Details',
		'fields' => array(
			array(
				'key'   => 'field_tool_summary',
				'label' => 'Short summary',
				'name'  => 'tool_summary',
				'type'  => 'textarea',
				'rows'  => 3,
				'instructions' => 'One or two sentences. Shown on directory cards.',
			),
			array(
				'key'   => 'field_tool_price',
				'label' => 'Price',
				'name'  => 'tool_price',
				'type'  => 'text',
				'instructions' => 'e.g. "Free", "$22.49/mo", "$79.99 one-time"',
			),
			array(
				'key'     => 'field_tool_pricing_model',
				'label'   => 'Pricing model',
				'name'    => 'tool_pricing_model',
				'type'    => 'select',
				'choices' => array(
					'free'         => 'Free',
					'freemium'     => 'Freemium',
					'subscription' => 'Subscription',
					'one-time'     => 'One-time purchase',
					'quote'        => 'Quote / usage based',
				),
				'allow_null' => 1,
			),
			array(
				'key'          => 'field_tool_open_source',
				'label'        => 'Open source',
				'name'         => 'tool_open_source',
				'type'         => 'true_false',
				'ui'           => 1,
				'instructions' => 'Tick if the source code is publicly available under an open licence.',
			),
			array(
				'key'               => 'field_tool_license',
				'label'             => 'Licence',
				'name'              => 'tool_license',
				'type'              => 'text',
				'instructions'      => 'e.g. MIT, GPL-3.0, Apache-2.0',
				'conditional_logic' => array( array( array(
					'field'    => 'field_tool_open_source',
					'operator' => '==',
					'value'    => '1',
				) ) ),
			),
			array(
				'key'               => 'field_tool_repo_url',
				'label'             => 'Source repository',
				'name'              => 'tool_repo_url',
				'type'              => 'url',
				'instructions'      => 'Link to GitHub / GitLab / self-hosted repo.',
				'conditional_logic' => array( array( array(
					'field'    => 'field_tool_open_source',
					'operator' => '==',
					'value'    => '1',
				) ) ),
			),
			array(
				'key'   => 'field_tool_url',
				'label' => 'Official website',
				'name'  => 'tool_url',
				'type'  => 'url',
			),
			array(
				'key'   => 'field_tool_affiliate_url',
				'label' => 'Affiliate / tracking URL',
				'name'  => 'tool_affiliate_url',
				'type'  => 'url',
				'instructions' => 'Optional. If set, the button links here instead of the official site.',
			),
			array(
				'key'   => 'field_tool_discount_code',
				'label' => 'Discount code',
				'name'  => 'tool_discount_code',
				'type'  => 'text',
				'instructions' => 'Optional. Shown as a badge on the tool page.',
			),
			array(
				'key'   => 'field_tool_platforms',
				'label' => 'Platforms',
				'name'  => 'tool_platforms',
				'type'  => 'text',
				'instructions' => 'Comma separated. e.g. "Web, Mac, Windows, iPad"',
			),
			array(
				'key'   => 'field_tool_why',
				'label' => 'Why we recommend it',
				'name'  => 'tool_why',
				'type'  => 'textarea',
				'rows'  => 4,
			),
			array(
				'key'   => 'field_tool_strengths',
				'label' => 'Strengths',
				'name'  => 'tool_strengths',
				'type'  => 'textarea',
				'rows'  => 4,
				'instructions' => 'One per line.',
			),
			array(
				'key'   => 'field_tool_drawbacks',
				'label' => 'Drawbacks',
				'name'  => 'tool_drawbacks',
				'type'  => 'textarea',
				'rows'  => 3,
				'instructions' => 'One per line.',
			),
			array(
				'key'          => 'field_tool_no_signup',
				'label'        => 'No sign-up required',
				'name'         => 'tool_no_signup',
				'type'         => 'true_false',
				'ui'           => 1,
				'instructions' => 'Tick if the tool is usable without creating an account or logging in.',
			),
			array(
				'key'          => 'field_tool_in_house',
				'label'        => 'In-house',
				'name'         => 'tool_in_house',
				'type'         => 'true_false',
				'ui'           => 1,
				'instructions' => 'Tick only for the tools we built and host ourselves. Shows an "In-House" badge on the card.',
			),
		),
		'location' => array(
			array(
				array(
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => 'tool',
				),
			),
		),
		'menu_order'            => 0,
		'position'              => 'normal',
		'style'                 => 'default',
		'hide_on_screen'        => array( 'the_content' ),
		'active'                => true,
		'show_in_rest'          => true,
	) );
} );

/* ------------------------------------------------------------ newsletter */
// Self-contained subscriber capture — works today with zero external
// accounts. Connect Hostinger Reach or another ESP later and this can
// stay as the on-site record, or be swapped out entirely.

add_action( 'init', function () {
	register_post_type( 'tdt_subscriber', array(
		'labels' => array( 'name' => 'Subscribers', 'singular_name' => 'Subscriber', 'menu_name' => 'Subscribers' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'edit.php?post_type=tool',
		'supports'     => array( 'title' ),
		'capability_type' => 'post',
	) );
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/subscribe', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'args'                => array(
			'email' => array( 'required' => true, 'type' => 'string' ),
			'hp'    => array( 'required' => false, 'type' => 'string' ), // honeypot
		),
		'callback' => function ( $req ) {
			$email = sanitize_email( $req->get_param( 'email' ) );
			$hp    = $req->get_param( 'hp' );

			if ( $hp ) { // bot filled the honeypot field
				return new WP_REST_Response( array( 'ok' => true ), 200 );
			}
			// Rate limit: 3 signups per IP per 10 minutes. function_exists
			// so the form still works if the security snippet is ever
			// deactivated — fails open rather than blocking real people.
			if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'subscribe', 3, 10 * MINUTE_IN_SECONDS ) ) {
				return new WP_Error(
					'tdt_rate_limited',
					'Too many signups from this connection. Please try again in a few minutes.',
					array( 'status' => 429 )
				);
			}
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'invalid_email', 'That email does not look right.', array( 'status' => 400 ) );
			}
			$existing = get_page_by_title( $email, OBJECT, 'tdt_subscriber' );
			if ( $existing ) {
				return new WP_REST_Response( array( 'ok' => true, 'already' => true ), 200 );
			}
			// Local record first — this is the backup of record. If the Brevo
			// call below fails for any reason (key revoked, API outage), the
			// signup is never silently lost; it just needs a manual push from
			// the CSV export until whatever broke gets fixed.
			wp_insert_post( array(
				'post_type'   => 'tdt_subscriber',
				'post_title'  => $email,
				'post_status' => 'publish',
			) );
			tdt_push_to_brevo( $email );
			return new WP_REST_Response( array( 'ok' => true ), 200 );
		},
	) );
} );

function tdt_push_to_brevo( $email ) {
	$api_key = get_option( 'tdt_brevo_api_key' );
	$list_id = (int) get_option( 'tdt_brevo_list_id' );
	if ( ! $api_key || ! $list_id ) { return; }

	$resp = wp_remote_post( 'https://api.brevo.com/v3/contacts', array(
		'timeout' => 8,
		'headers' => array(
			'api-key'      => $api_key,
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		),
		'body' => wp_json_encode( array(
			'email'         => $email,
			'listIds'       => array( $list_id ),
			'updateEnabled' => true,
		) ),
	) );

	if ( is_wp_error( $resp ) ) {
		error_log( 'Brevo subscribe failed for ' . $email . ': ' . $resp->get_error_message() );
	}
}

// One-click CSV export from the Subscribers list screen.
add_action( 'admin_init', function () {
	if ( ! isset( $_GET['tdt_export_subscribers'] ) || ! current_user_can( 'manage_options' ) ) { return; }
	$posts = get_posts( array( 'post_type' => 'tdt_subscriber', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC' ) );
	header( 'Content-Type: text/csv' );
	header( 'Content-Disposition: attachment; filename="subscribers.csv"' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'email', 'date' ) );
	foreach ( $posts as $p ) {
		fputcsv( $out, array( $p->post_title, $p->post_date ) );
	}
	fclose( $out );
	exit;
} );

add_filter( 'views_edit-tdt_subscriber', function ( $views ) {
	$url = admin_url( 'edit.php?post_type=tdt_subscriber&tdt_export_subscribers=1' );
	$views['tdt_export'] = '<a href="' . esc_url( $url ) . '">Export CSV</a>';
	return $views;
} );

/* ----------------------------------------------- homepage placement (v2) */
// Instead of a separate "curation" hub page (confusing — you had to leave
// the tool, search for it again elsewhere), placement is now a checkbox
// box right on the tool's own edit screen, in the sidebar next to Publish.
// Tick a box, hit Update, done. Handpicked Discounts needs no checkbox —
// any tool with a Discount Code filled in automatically qualifies.

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }

	acf_add_local_field_group( array(
		'key'    => 'group_tool_homepage',
		'title'  => 'Show on Homepage',
		'fields' => array(
			array(
				'key'     => 'field_homepage_help',
				'type'    => 'message',
				'message' => 'Tick any of these and hit Update — the tool appears in that homepage section immediately. Untick to remove it. No other steps needed.',
			),
			array(
				'key'     => 'field_show_featured',
				'label'   => 'Featured Design Tools',
				'name'    => 'show_featured',
				'type'    => 'true_false',
				'ui'      => 1,
				'instructions' => 'Our editorial picks — no sponsorship involved.',
			),
			array(
				'key'     => 'field_show_partner',
				'label'   => 'Top Partner Picks *',
				'name'    => 'show_partner_pick',
				'type'    => 'true_false',
				'ui'      => 1,
				'instructions' => 'Marks this as a paid/sponsored placement (shows a "Partner" badge).',
			),
			array(
				'key'     => 'field_show_ai',
				'label'   => 'Essential AI Tools',
				'name'    => 'show_essential_ai',
				'type'    => 'true_false',
				'ui'      => 1,
			),
		),
		'location' => array( array( array(
			'param' => 'post_type', 'operator' => '==', 'value' => 'tool',
		) ) ),
		'position' => 'side',
		'style'    => 'default',
	) );
} );

/* --------------------------------------------- homepage section subtitles */
// Just the small intro lines under each section heading — rarely touched,
// kept separate from per-tool placement so that screen stays uncluttered.

add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_options_page' ) ) { return; }
	acf_add_options_page( array(
		'page_title' => 'Homepage Section Text',
		'menu_title' => 'Homepage Section Text',
		'menu_slug'  => 'tdt-curation',
		'icon_url'   => 'dashicons-editor-alignleft',
		'position'   => 3,
	) );
} );

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }

	acf_add_local_field_group( array(
		'key'    => 'group_tdt_section_text',
		'title'  => 'Homepage Section Text',
		'fields' => array(
			array(
				'key'     => 'field_help_intro',
				'type'    => 'message',
				'message' => 'This page only edits the small subtitle line under each homepage heading. To choose which tools appear in a section, open that tool (Tools → All Tools) and tick a box in the "Show on Homepage" panel on the right — much faster than picking from a list here.',
			),
			array(
				'key' => 'field_ft_note', 'label' => 'Featured Design Tools — subtitle',
				'name' => 'featured_tools_note', 'type' => 'text',
				'default_value' => 'Our current favorites, hand-picked by the team.',
			),
			array(
				'key' => 'field_ai_note', 'label' => 'Essential AI Tools — subtitle',
				'name' => 'essential_ai_note', 'type' => 'text',
				'default_value' => 'The AI tools actually worth paying for right now.',
			),
			array(
				'key' => 'field_tpp_note', 'label' => 'Top Partner Picks — subtitle',
				'name' => 'top_partner_picks_note', 'type' => 'text',
				'default_value' => 'Sponsored placements from our partners.',
			),
			array(
				'key' => 'field_deals_note', 'label' => 'Handpicked Partner Discounts — subtitle',
				'name' => 'handpicked_discounts_note', 'type' => 'text',
				'default_value' => 'Exclusive codes from our partners.',
			),
		),
		'location' => array( array( array(
			'param' => 'options_page', 'operator' => '==', 'value' => 'tdt-curation',
		) ) ),
	) );
} );


