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
		'has_archive'   => true,
		'menu_icon'     => 'dashicons-screenoptions',
		'menu_position' => 5,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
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
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'invalid_email', 'That email does not look right.', array( 'status' => 400 ) );
			}
			$existing = get_page_by_title( $email, OBJECT, 'tdt_subscriber' );
			if ( $existing ) {
				return new WP_REST_Response( array( 'ok' => true, 'already' => true ), 200 );
			}
			wp_insert_post( array(
				'post_type'   => 'tdt_subscriber',
				'post_title'  => $email,
				'post_status' => 'publish',
			) );
			return new WP_REST_Response( array( 'ok' => true ), 200 );
		},
	) );
} );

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

/* --------------------------------------------------- homepage curation */
// A small ACF options page for hand-picking which tools appear in the
// sponsor / featured / AI-spotlight sections — no code editing required.
// Leave a field empty and that section shows an "open for partnership"
// placeholder instead of nothing.

add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_options_page' ) ) { return; }
	acf_add_options_page( array(
		'page_title' => 'Homepage Curation',
		'menu_title' => 'Homepage Curation',
		'menu_slug'  => 'tdt-curation',
		'icon_url'   => 'dashicons-star-filled',
		'position'   => 3,
	) );
} );

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }

	$relationship = function ( $key, $name, $label ) {
		return array(
			'key'           => $key,
			'label'         => $label,
			'name'          => $name,
			'type'          => 'relationship',
			'post_type'     => array( 'tool' ),
			'filters'       => array( 'search' ),
			'return_format' => 'id',
		);
	};

	acf_add_local_field_group( array(
		'key'    => 'group_tdt_curation',
		'title'  => 'Homepage Curation',
		'fields' => array(
			array(
				'key'          => 'field_tpp_note',
				'label'        => 'Top Partner Picks — subtitle',
				'name'         => 'top_partner_picks_note',
				'type'         => 'text',
				'default_value'=> 'Sponsored placements from our partners.',
			),
			$relationship( 'field_tpp', 'top_partner_picks', 'Top Partner Picks — tools (leave empty to show an "open for sponsorship" placeholder)' ),

			array( 'key' => 'field_ft_divider', 'type' => 'message', 'message' => '<hr>' ),
			array(
				'key'          => 'field_ft_note',
				'label'        => 'Featured Design Tools — subtitle',
				'name'         => 'featured_tools_note',
				'type'         => 'text',
				'default_value'=> 'Our current favorites, hand-picked by the team.',
			),
			$relationship( 'field_ft', 'featured_tools', 'Featured Design Tools — tools' ),

			array( 'key' => 'field_ai_divider', 'type' => 'message', 'message' => '<hr>' ),
			array(
				'key'          => 'field_ai_note',
				'label'        => 'Essential AI Tools — subtitle',
				'name'         => 'essential_ai_note',
				'type'         => 'text',
				'default_value'=> 'The AI tools actually worth paying for right now.',
			),
			$relationship( 'field_ai', 'essential_ai', 'Essential AI Tools — tools' ),

			array( 'key' => 'field_deals_divider', 'type' => 'message', 'message' => '<hr>' ),
			array(
				'key'          => 'field_deals_note',
				'label'        => 'Handpicked Partner Discounts — subtitle',
				'name'         => 'handpicked_discounts_note',
				'type'         => 'text',
				'default_value'=> 'Exclusive codes from our partners.',
			),
			$relationship( 'field_deals', 'handpicked_discounts', 'Handpicked Partner Discounts — tools (pulls each tool\'s Discount Code field)' ),
		),
		'location' => array( array( array(
			'param' => 'options_page', 'operator' => '==', 'value' => 'tdt-curation',
		) ) ),
	) );
} );
