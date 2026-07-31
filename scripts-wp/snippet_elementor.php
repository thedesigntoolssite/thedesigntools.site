// The Design Tools — native Elementor widgets.
//
// Everything the site can render is exposed here as a real Elementor widget
// with visual dropdowns and sliders, so you never have to type or recognise a
// shortcode. In the Elementor panel look for the "The Design Tools" category.
//
// Each widget renders through the matching shortcode internally, so the two
// stay in sync — anything you fix in one is fixed in both.

if ( ! defined( 'ABSPATH' ) ) { return; }

/* --------------------------------------------------------------- helpers */

function tdt_discipline_options( $include_all = true ) {
	$out   = $include_all ? array( '' => '— All disciplines —' ) : array();
	$terms = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => 0,
		'hide_empty' => false,
		'orderby'    => 'name',
	) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) { $out[ $t->slug ] = $t->name; }
	}
	return $out;
}

function tdt_persona_options() {
	$out   = array();
	$terms = get_terms( array( 'taxonomy' => 'tool_persona', 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) { $out[ $t->slug ] = $t->name; }
	}
	return $out;
}

/* ----------------------------------------------------- widget category */

add_action( 'elementor/elements/categories_registered', function ( $elements_manager ) {
	$elements_manager->add_category( 'tdt', array(
		'title' => 'The Design Tools',
		'icon'  => 'eicon-nerd',
	) );
} );

/* ------------------------------------------------------------- widgets */

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {

	if ( ! class_exists( '\Elementor\Widget_Base' ) ) { return; }

	/* ---------------------------------------------------- 0. Page Hero */
	if ( ! class_exists( 'TDT_Widget_Hero' ) ) {
		class TDT_Widget_Hero extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_hero'; }
			public function get_title() { return 'Page Hero'; }
			public function get_icon() { return 'eicon-t-letter'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'hero', 'headline', 'banner', 'title' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Hero' ) );

				$this->add_control( 'title', array(
					'label'       => 'Headline',
					'type'        => \Elementor\Controls_Manager::TEXTAREA,
					'rows'        => 3,
					'default'     => "Every tool.\nEvery discipline.\nOne place.",
					'description' => 'Press Enter for a line break — each line renders on its own row.',
				) );
				$this->add_control( 'subtitle', array(
					'label'   => 'Supporting text',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'rows'    => 3,
					'default' => 'A hand-curated directory of design tools for product designers, '
						. 'graphic designers, industrial designers, architects, and creative directors.',
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();
				echo '<div class="tdt-hero">';
				if ( ! empty( $s['title'] ) ) {
					// nl2br so the editor's Enter key maps to a visual line break.
					echo '<h1>' . nl2br( esc_html( $s['title'] ) ) . '</h1>';
				}
				if ( ! empty( $s['subtitle'] ) ) {
					echo '<p class="tdt-hero__lede">' . esc_html( $s['subtitle'] ) . '</p>';
				}
				echo '</div>';
			}
		}
		$widgets_manager->register( new TDT_Widget_Hero() );
	}

	/* ---------------------------------------------- 1. Tool Grid */
	if ( ! class_exists( 'TDT_Widget_Tool_Grid' ) ) {
		class TDT_Widget_Tool_Grid extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_tool_grid'; }
			public function get_title() { return 'Tool Grid'; }
			public function get_icon() { return 'eicon-gallery-grid'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'tool', 'grid', 'directory', 'cards' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Tools to show' ) );

				$this->add_control( 'discipline', array(
					'label'       => 'Discipline',
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => tdt_discipline_options(),
					'default'     => '',
					'description' => 'Leave on "All disciplines" to pull from the whole directory.',
				) );

				$this->add_control( 'limit', array(
					'label'   => 'How many tools',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 1, 'max' => 24, 'step' => 1 ) ),
					'default' => array( 'size' => 8 ),
				) );

				$this->add_control( 'orderby', array(
					'label'   => 'Sort by',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array(
						'title'    => 'Name (A–Z)',
						'date'     => 'Newest first',
						'modified' => 'Recently updated',
						'rand'     => 'Random',
					),
					'default' => 'title',
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s     = $this->get_settings_for_display();
				$limit = isset( $s['limit']['size'] ) ? (int) $s['limit']['size'] : 8;
				$order = ( 'title' === $s['orderby'] ) ? 'ASC' : 'DESC';
				echo do_shortcode( sprintf(
					'[tools_grid discipline="%s" limit="%d" orderby="%s" order="%s"]',
					esc_attr( $s['discipline'] ), $limit, esc_attr( $s['orderby'] ), $order
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Tool_Grid() );
	}

	/* ------------------------------------- 2. Curated (hand-picked) Section */
	if ( ! class_exists( 'TDT_Widget_Curated' ) ) {
		class TDT_Widget_Curated extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_curated'; }
			public function get_title() { return 'Hand-Picked Tools'; }
			public function get_icon() { return 'eicon-star'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'featured', 'partner', 'sponsored', 'ai', 'curated' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Which picks' ) );

				$this->add_control( 'which', array(
					'label'       => 'Section',
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => array(
						'show_featured'     => 'Featured Design Tools',
						'show_essential_ai' => 'Essential AI Tools',
						'show_partner_pick' => 'Top Partner Picks (sponsored)',
					),
					'default'     => 'show_featured',
					'description' => 'Tools opt in from their own edit screen: Tools → open a tool → "Show on Homepage" panel on the right.',
				) );

				$this->add_control( 'limit', array(
					'label'   => 'Maximum tools',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 1, 'max' => 24, 'step' => 1 ) ),
					'default' => array( 'size' => 6 ),
				) );

				$this->add_control( 'min_filled', array(
					'label'       => 'Empty "open for sponsorship" slots',
					'type'        => \Elementor\Controls_Manager::SLIDER,
					'range'       => array( 'px' => array( 'min' => 0, 'max' => 6, 'step' => 1 ) ),
					'default'     => array( 'size' => 0 ),
					'description' => 'Pads the row with placeholder cards inviting partner enquiries. Set 0 to only ever show real tools.',
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s     = $this->get_settings_for_display();
				$limit = isset( $s['limit']['size'] ) ? (int) $s['limit']['size'] : 6;
				$min   = isset( $s['min_filled']['size'] ) ? (int) $s['min_filled']['size'] : 0;
				$titles = array(
					'show_featured'     => 'Featured Design Tools',
					'show_essential_ai' => 'Essential AI Tools',
					'show_partner_pick' => 'Top Partner Picks',
				);
				$key   = $s['which'];
				$spons = ( 'show_partner_pick' === $key ) ? 'yes' : 'no';
				echo do_shortcode( sprintf(
					'[curated_section meta_key="%s" title="%s" sponsored="%s" limit="%d" min_filled="%d"]',
					esc_attr( $key ), esc_attr( $titles[ $key ] ?? '' ), $spons, $limit, $min
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Curated() );
	}

	/* ---------------------------------------------- 3. Section Heading */
	if ( ! class_exists( 'TDT_Widget_Heading' ) ) {
		class TDT_Widget_Heading extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_section_heading'; }
			public function get_title() { return 'Section Heading'; }
			public function get_icon() { return 'eicon-heading'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Heading' ) );

				$this->add_control( 'title', array(
					'label'   => 'Title',
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => 'Featured Design Tools',
				) );
				$this->add_control( 'subtitle', array(
					'label'   => 'Subtitle',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'rows'    => 2,
					'default' => '',
				) );
				$this->add_control( 'link_text', array(
					'label'   => '"See all" text',
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => '',
				) );
				$this->add_control( 'link_url', array(
					'label'       => '"See all" link',
					'type'        => \Elementor\Controls_Manager::URL,
					'placeholder' => '/tools/',
					'default'     => array( 'url' => '' ),
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();
				echo '<div class="tdt-section-head"><div>';
				if ( ! empty( $s['title'] ) ) {
					echo '<h2>' . esc_html( $s['title'] ) . '</h2>';
				}
				if ( ! empty( $s['subtitle'] ) ) {
					echo '<p class="tdt-section-note">' . esc_html( $s['subtitle'] ) . '</p>';
				}
				echo '</div>';
				$url = $s['link_url']['url'] ?? '';
				if ( $url && ! empty( $s['link_text'] ) ) {
					echo '<a class="tdt-see-all" href="' . esc_url( $url ) . '">'
						. esc_html( $s['link_text'] ) . ' &rarr;</a>';
				}
				echo '</div>';
			}
		}
		$widgets_manager->register( new TDT_Widget_Heading() );
	}

	/* --------------------------------------------- 4. Discipline Picker */
	if ( ! class_exists( 'TDT_Widget_Disciplines' ) ) {
		class TDT_Widget_Disciplines extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_discipline_picker'; }
			public function get_title() { return 'Discipline Picker'; }
			public function get_icon() { return 'eicon-apps'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Discipline Picker' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Shows every top-level discipline as a card with its live tool count. Updates automatically when you add a discipline — nothing to configure.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				echo do_shortcode( '[discipline_grid]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_Disciplines() );
	}

	/* ------------------------------------------------ 5. Partner Deals */
	if ( ! class_exists( 'TDT_Widget_Deals' ) ) {
		class TDT_Widget_Deals extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_deals'; }
			public function get_title() { return 'Partner Discounts'; }
			public function get_icon() { return 'eicon-price-tag'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Discounts' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Automatically shows any tool that has a <strong>Discount code</strong> filled in on its edit screen. No separate list to maintain.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->add_control( 'limit', array(
					'label'   => 'Maximum deals',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 1, 'max' => 12, 'step' => 1 ) ),
					'default' => array( 'size' => 6 ),
				) );
				$this->add_control( 'min_filled', array(
					'label'       => '"Coming soon" placeholder cards',
					'type'        => \Elementor\Controls_Manager::SLIDER,
					'range'       => array( 'px' => array( 'min' => 0, 'max' => 6, 'step' => 1 ) ),
					'default'     => array( 'size' => 3 ),
					'description' => 'Keeps the row from looking broken before you have real codes. Drop to 0 once you do.',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s     = $this->get_settings_for_display();
				$limit = isset( $s['limit']['size'] ) ? (int) $s['limit']['size'] : 6;
				$min   = isset( $s['min_filled']['size'] ) ? (int) $s['min_filled']['size'] : 3;
				echo do_shortcode( sprintf( '[deals_section limit="%d" min_filled="%d"]', $limit, $min ) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Deals() );
	}

	/* --------------------------------------------------- 6. Newsletter */
	if ( ! class_exists( 'TDT_Widget_Newsletter' ) ) {
		class TDT_Widget_Newsletter extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_newsletter'; }
			public function get_title() { return 'Newsletter Signup'; }
			public function get_icon() { return 'eicon-email-field'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Newsletter' ) );
				$this->add_control( 'title', array(
					'label'   => 'Heading',
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => 'Never miss a new tool',
				) );
				$this->add_control( 'note', array(
					'label'   => 'Supporting text',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'rows'    => 3,
					'default' => 'Weekly roundups, deep-dive comparisons, and exclusive discounts across every design discipline.',
				) );
				$this->add_control( 'where', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Signups are stored on this site. Read and export them at <strong>Tools → Subscribers</strong>.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();
				echo do_shortcode( sprintf(
					'[newsletter_form title="%s" note="%s"]',
					esc_attr( $s['title'] ), esc_attr( $s['note'] )
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Newsletter() );
	}

	/* ------------------------------------------------------- 7. Stats */
	if ( ! class_exists( 'TDT_Widget_Stats' ) ) {
		class TDT_Widget_Stats extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_stats'; }
			public function get_title() { return 'Directory Stats'; }
			public function get_icon() { return 'eicon-counter'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Stats' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Live counts of published tools and disciplines. Updates itself as the directory grows.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				echo do_shortcode( '[tool_stats]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_Stats() );
	}

	/* ------------------------------------------- 8. Searchable directory */
	if ( ! class_exists( 'TDT_Widget_Browse' ) ) {
		class TDT_Widget_Browse extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_browse'; }
			public function get_title() { return 'Searchable Directory'; }
			public function get_icon() { return 'eicon-search-results'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Directory' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'The full directory with a live search box and discipline filter chips. Best used on its own page — it already lists every tool.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				echo do_shortcode( '[tools_browse]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_Browse() );
	}

	/* ------------------------------------------------ 9. Tools for persona */
	if ( ! class_exists( 'TDT_Widget_Persona' ) ) {
		class TDT_Widget_Persona extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_persona_grid'; }
			public function get_title() { return 'Tools For…'; }
			public function get_icon() { return 'eicon-person'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Audience' ) );
				$this->add_control( 'persona', array(
					'label'   => 'Made for',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => tdt_persona_options(),
					'default' => 'industrial-designer',
				) );
				$this->add_control( 'limit', array(
					'label'   => 'How many tools',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 1, 'max' => 24, 'step' => 1 ) ),
					'default' => array( 'size' => 8 ),
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s     = $this->get_settings_for_display();
				$limit = isset( $s['limit']['size'] ) ? (int) $s['limit']['size'] : 8;
				echo do_shortcode( sprintf(
					'[persona_grid persona="%s" limit="%d"]', esc_attr( $s['persona'] ), $limit
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Persona() );
	}

} );

/* ------------------------------------------------------------------------
 * Let Elementor build Tool pages too, not just Pages.
 * ---------------------------------------------------------------------- */

add_filter( 'elementor/utils/get_public_post_types', function ( $types ) {
	$types['tool'] = 'Tools';
	return $types;
} );

/* ------------------------------------------------------------------------
 * Admin-only endpoint used once to seed a page's Elementor layout.
 * `_elementor_data` is protected meta, so the standard REST meta route
 * refuses it — this narrow route exists so the homepage could be built
 * programmatically. Requires edit_pages.
 * ---------------------------------------------------------------------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/elementor/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'edit_pages' ); },
		'callback'            => function ( $req ) {
			$id   = (int) $req['id'];
			$data = $req->get_param( 'data' );
			if ( ! is_array( $data ) ) {
				return new WP_Error( 'bad_data', 'data must be an array', array( 'status' => 400 ) );
			}
			// wp_slash is required: update_post_meta strips slashes, which
			// would corrupt the stored JSON.
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'wp-page' );
			if ( defined( 'ELEMENTOR_VERSION' ) ) {
				update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
			}
			delete_post_meta( $id, '_elementor_css' );

			// Elementor caches generated per-post CSS on disk.
			if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			}
			// LiteSpeed caches the rendered HTML for a week — without this the
			// change is invisible to visitors no matter what we write.
			do_action( 'litespeed_purge_all' );
			if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }

			return array( 'ok' => true, 'id' => $id, 'purged' => true );
		},
	) );

	// Manual cache purge — LiteSpeed holds rendered HTML for a week, so any
	// change made outside wp-admin needs this to become visible.
	//
	// Pass {"flush_permalinks": true} after changing post-type or taxonomy
	// registration. NOTE: never call flush_rewrite_rules() from an `init`
	// hook that runs on every request — doing so repeatedly rewrites
	// .htaccess on concurrent requests and intermittently 404s the whole
	// site. It belongs behind a deliberate, authenticated call like this one.
	register_rest_route( 'tdt/v1', '/purge', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function ( $req ) {
			if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			}
			do_action( 'litespeed_purge_all' );
			if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }

			$flushed = false;
			if ( $req->get_param( 'flush_permalinks' ) && current_user_can( 'manage_options' ) ) {
				flush_rewrite_rules( true );
				$flushed = true;
			}
			return array( 'ok' => true, 'permalinks_flushed' => $flushed );
		},
	) );
} );
