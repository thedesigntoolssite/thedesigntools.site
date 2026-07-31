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
