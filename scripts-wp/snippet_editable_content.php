// The Design Tools — visually-editable content (FAQ + open-source swaps).
//
// These used to be hardcoded PHP arrays inside snippet_ui.php, which meant
// editing a single FAQ answer required editing code. Both are now real
// Custom Post Types — same pattern as the Tool CPT already in use, so
// there's nothing new to learn: Add New, fill in the fields, Publish.
// ACF Free is what's installed (not PRO), so this deliberately avoids
// Repeater fields and Options Pages — both are PRO-only. A CPT with a
// handful of ACF fields achieves the same outcome for free, and each
// "row" gets its own admin list entry instead of living inside one
// nested repeater UI.

if ( ! defined( 'ABSPATH' ) ) { return; }

/* =============================================================== FAQ CPT */

add_action( 'init', function () {
	register_post_type( 'tdt_faq', array(
		'labels' => array(
			'name'          => 'FAQ',
			'singular_name' => 'FAQ Item',
			'add_new_item'  => 'Add FAQ Question',
			'edit_item'     => 'Edit FAQ Question',
			'all_items'     => 'FAQ',
			'menu_name'     => 'FAQ',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-editor-help',
		'supports'     => array( 'title', 'custom-fields' ), // title field IS the question
		'show_in_rest' => true,
	) );

	register_post_meta( 'tdt_faq', 'faq_answer', array(
		'type' => 'string', 'single' => true, 'show_in_rest' => true,
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
	register_post_meta( 'tdt_faq', 'faq_order', array(
		'type' => 'integer', 'single' => true, 'show_in_rest' => true,
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
} );

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }
	acf_add_local_field_group( array(
		'key'    => 'group_tdt_faq',
		'title'  => 'Answer',
		'fields' => array(
			array(
				'key'          => 'field_faq_answer',
				'label'        => 'Answer',
				'name'         => 'faq_answer',
				'type'         => 'textarea',
				'rows'         => 4,
				'instructions' => 'The question itself is the post title above.',
			),
			array(
				'key'          => 'field_faq_order',
				'label'        => 'Display order',
				'name'         => 'faq_order',
				'type'         => 'number',
				'default_value' => 10,
				'instructions' => 'Lower numbers show first. Leave gaps (10, 20, 30…) so you can insert a question later without renumbering everything.',
			),
		),
		'location' => array( array( array(
			'param' => 'post_type', 'operator' => '==', 'value' => 'tdt_faq',
		) ) ),
	) );
} );

/* ================================================= Open-source swaps CPT */

add_action( 'init', function () {
	register_post_type( 'tdt_alt', array(
		'labels' => array(
			'name'          => 'OSS Alternatives',
			'singular_name' => 'Alternative Pair',
			'add_new_item'  => 'Add Alternative Pair',
			'edit_item'     => 'Edit Alternative Pair',
			'all_items'     => 'OSS Alternatives',
			'menu_name'     => 'OSS Alternatives',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-randomize',
		// Title is just an internal label so the admin list is scannable —
		// it is never shown on the front end.
		'supports'     => array( 'title', 'custom-fields' ),
		'show_in_rest' => true,
	) );

	foreach ( array( 'alt_paid_name', 'alt_note' ) as $key ) {
		register_post_meta( 'tdt_alt', $key, array(
			'type' => 'string', 'single' => true, 'show_in_rest' => true,
			'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
		) );
	}
	foreach ( array( 'alt_paid_tool', 'alt_option_1', 'alt_option_2', 'alt_option_3', 'alt_order' ) as $key ) {
		register_post_meta( 'tdt_alt', $key, array(
			'type' => 'integer', 'single' => true, 'show_in_rest' => true,
			'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
		) );
	}
} );

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }
	acf_add_local_field_group( array(
		'key'    => 'group_tdt_alt',
		'title'  => 'Swap details',
		'fields' => array(
			array(
				'key'          => 'field_alt_paid_name',
				'label'        => 'Paid tool name',
				'name'         => 'alt_paid_name',
				'type'         => 'text',
				'instructions' => 'e.g. "Adobe Photoshop". Shown even if that tool isn\'t in the directory.',
				'required'     => 1,
			),
			array(
				'key'          => 'field_alt_paid_tool',
				'label'        => 'Link to its directory listing',
				'name'         => 'alt_paid_tool',
				'type'         => 'post_object',
				'post_type'    => array( 'tool' ),
				'allow_null'   => 1,
				'return_format' => 'id',
				'ui'           => 1,
				'instructions' => 'Optional — only if this paid tool also has its own page in the directory.',
			),
			array(
				'key'          => 'field_alt_option_1',
				'label'        => 'Open-source option 1',
				'name'         => 'alt_option_1',
				'type'         => 'post_object',
				'post_type'    => array( 'tool' ),
				'allow_null'   => 0,
				'return_format' => 'id',
				'ui'           => 1,
				'required'     => 1,
			),
			array(
				'key'          => 'field_alt_option_2',
				'label'        => 'Open-source option 2',
				'name'         => 'alt_option_2',
				'type'         => 'post_object',
				'post_type'    => array( 'tool' ),
				'allow_null'   => 1,
				'return_format' => 'id',
				'ui'           => 1,
				'instructions' => 'Optional.',
			),
			array(
				'key'          => 'field_alt_option_3',
				'label'        => 'Open-source option 3',
				'name'         => 'alt_option_3',
				'type'         => 'post_object',
				'post_type'    => array( 'tool' ),
				'allow_null'   => 1,
				'return_format' => 'id',
				'ui'           => 1,
				'instructions' => 'Optional.',
			),
			array(
				'key'          => 'field_alt_note',
				'label'        => 'Honest note',
				'name'         => 'alt_note',
				'type'         => 'textarea',
				'rows'         => 2,
				'instructions' => 'Where the free option is genuinely weaker. Keep it honest — this is the whole point of the page.',
			),
			array(
				'key'          => 'field_alt_order',
				'label'        => 'Display order',
				'name'         => 'alt_order',
				'type'         => 'number',
				'default_value' => 10,
				'instructions' => 'Lower numbers show first.',
			),
		),
		'location' => array( array( array(
			'param' => 'post_type', 'operator' => '==', 'value' => 'tdt_alt',
		) ) ),
	) );
} );

/* ============================================ Partner offers CPT (referrals) */
// Deliberately separate from the Tool post type. Tools get the full editorial
// treatment — real drawbacks, no pay-to-list. Partner offers (Fiverr,
// Hostinger, etc.) are the owner's own referral/affiliate links: a different
// kind of content that shouldn't show up in the tool directory, search or
// discipline browsing, and doesn't get a "drawbacks" section. Kept as its own
// small CPT so it stays visually editable without touching code, same reason
// as tdt_faq / tdt_alt above.

add_action( 'init', function () {
	register_post_type( 'tdt_partner', array(
		'labels' => array(
			'name'          => 'Partner Offers',
			'singular_name' => 'Partner Offer',
			'add_new_item'  => 'Add Partner Offer',
			'edit_item'     => 'Edit Partner Offer',
			'all_items'     => 'Partner Offers',
			'menu_name'     => 'Partner Offers',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-megaphone',
		'supports'     => array( 'title', 'thumbnail', 'custom-fields' ), // title = partner name
		'show_in_rest' => true,
	) );

	register_post_meta( 'tdt_partner', 'partner_tagline', array(
		'type' => 'string', 'single' => true, 'show_in_rest' => true,
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
	register_post_meta( 'tdt_partner', 'partner_url', array(
		'type' => 'string', 'single' => true, 'show_in_rest' => true,
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
	register_post_meta( 'tdt_partner', 'partner_cta', array(
		'type' => 'string', 'single' => true, 'show_in_rest' => true,
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
	register_post_meta( 'tdt_partner', 'partner_order', array(
		'type' => 'integer', 'single' => true, 'show_in_rest' => true,
		'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
	) );
} );

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }
	acf_add_local_field_group( array(
		'key'    => 'group_tdt_partner',
		'title'  => 'Offer details',
		'fields' => array(
			array(
				'key'          => 'field_partner_tagline',
				'label'        => 'One-line description',
				'name'         => 'partner_tagline',
				'type'         => 'text',
				'instructions' => 'e.g. "Fast, affordable hosting — the plan this directory runs on."',
				'required'     => 1,
			),
			array(
				'key'          => 'field_partner_url',
				'label'        => 'Referral / affiliate link',
				'name'         => 'partner_url',
				'type'         => 'url',
				'instructions' => 'Your own referral link, exactly as given by the affiliate program.',
				'required'     => 1,
			),
			array(
				'key'          => 'field_partner_cta',
				'label'        => 'Button text',
				'name'         => 'partner_cta',
				'type'         => 'text',
				'instructions' => 'Optional. Defaults to "Get started" if left blank.',
			),
			array(
				'key'          => 'field_partner_logo_note',
				'label'        => 'Logo',
				'name'         => 'partner_logo_note',
				'type'         => 'message',
				'message'      => 'Uses the Featured Image on the right if you set one, otherwise fetches the site\'s own favicon automatically — usually no upload needed.',
			),
			array(
				'key'          => 'field_partner_order',
				'label'        => 'Display order',
				'name'         => 'partner_order',
				'type'         => 'number',
				'default_value' => 10,
				'instructions' => 'Lower numbers show first.',
			),
		),
		'location' => array( array( array(
			'param' => 'post_type', 'operator' => '==', 'value' => 'tdt_partner',
		) ) ),
	) );
} );

