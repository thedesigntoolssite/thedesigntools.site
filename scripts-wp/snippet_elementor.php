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

/**
 * Render a shortcode for a widget, failing loudly instead of silently
 * leaking the raw "[shortcode ...]" text into the Elementor canvas.
 *
 * This happened because the snippet registering the shortcodes was scoped
 * "front-end", while Elementor builds its widget preview in an admin
 * context — so do_shortcode() found nothing registered and echoed the tag
 * back verbatim.
 */
function tdt_widget_shortcode( $tag, $shortcode ) {
	if ( ! shortcode_exists( $tag ) ) {
		return '<div style="padding:16px;border:1px dashed #d4d4d8;border-radius:12px;'
			. 'color:#71717A;font-size:13px;line-height:1.5">'
			. 'This block can\'t render right now: the <strong>Tool rendering</strong> snippet '
			. 'is not loaded. In wp-admin go to <strong>Snippets</strong>, open '
			. '"Tool rendering (cards, single, shortcodes)" and set its scope to '
			. '<strong>Run everywhere</strong>.</div>';
	}
	return do_shortcode( $shortcode );
}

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
					'default'     => "Every tool.
Every discipline.
One place.",
					'description' => 'Press Enter for a line break — each line renders on its own row.',
				) );
				$this->add_control( 'subtitle', array(
					'label'   => 'Supporting text',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'rows'    => 3,
					'default' => 'A hand-curated directory of design tools for product designers, '
						. 'graphic designers, industrial designers, architects, and creative directors.',
				) );

				$this->add_control( 'show_pill', array(
					'label'       => 'Show tool-count pill',
					'type'        => \Elementor\Controls_Manager::SWITCHER,
					'label_on'    => 'Show',
					'label_off'   => 'Hide',
					'default'     => 'yes',
					'description' => 'The "N design tools" badge above the headline.',
				) );

				$this->add_control( 'ctas_heading', array(
					'label'     => 'Call-to-action buttons',
					'type'      => \Elementor\Controls_Manager::HEADING,
					'separator' => 'before',
				) );
				for ( $i = 1; $i <= 3; $i++ ) {
					$this->add_control( 'cta_' . $i . '_text', array(
						'label'       => 'Button ' . $i . ' label',
						'type'        => \Elementor\Controls_Manager::TEXT,
						'description' => 'Use {count} for the live tool count. Leave empty with a URL set and the first button auto-labels "Browse all N tools".',
					) );
					$this->add_control( 'cta_' . $i . '_url', array(
						'label'       => 'Button ' . $i . ' link',
						'type'        => \Elementor\Controls_Manager::URL,
						'placeholder' => 'https://... or /tools/',
					) );
				}

				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();
				$n = wp_count_posts( 'tool' );
				$n = $n ? (int) $n->publish : 0;
				echo '<div class="tdt-hero-wrap"><div class="tdt-hero">';
				if ( $n && 'no' !== ( $s['show_pill'] ?? 'yes' ) ) {
					echo '<span class="tdt-pill tdt-pill--live">'
						. '<span class="tdt-pill__dot"></span>'
						. esc_html( $n ) . ' design tools</span>';
				}
				if ( ! empty( $s['title'] ) ) {
					// nl2br so the editor's Enter key maps to a visual line break.
					echo '<h1>' . nl2br( esc_html( $s['title'] ) ) . '</h1>';
				}
				if ( ! empty( $s['subtitle'] ) ) {
					echo '<p class="tdt-hero__lede">' . esc_html( $s['subtitle'] ) . '</p>';
				}
				// Task-centred call-to-actions. Rendered only when at least one
				// button URL is set, so other pages keep the plain hero.
				// {count} in a label becomes the live published-tool count.
				$ctas = array();
				for ( $i = 1; $i <= 3; $i++ ) {
					$v    = $s[ 'cta_' . $i . '_url' ] ?? '';
					$url  = is_array( $v ) ? ( isset( $v['url'] ) ? $v['url'] : '' ) : (string) $v;
					$text = isset( $s[ 'cta_' . $i . '_text' ] ) ? trim( (string) $s[ 'cta_' . $i . '_text' ] ) : '';
					if ( '' === trim( (string) $url ) ) { continue; }
					if ( '' === $text ) {
						if ( 1 !== $i || ! $n ) { continue; }
						$text = 'Browse all ' . $n . ' tools';
					}
					$text = str_replace( '{count}', (string) $n, $text );
					$ext  = is_array( $v ) && ! empty( $v['is_external'] );
					// The three buttons used to render identically — same solid
					// fill, same size, same arrow — so the row offered three
					// equal choices and pointed at none. Stacked on a phone they
					// filled the screen. The first button set here is the
					// primary one and keeps the fill and the arrow; the rest
					// drop to the ghost style, which still reads as a button but
					// stops competing. $ctas is empty only on the first one that
					// actually renders, so a blank Button 1 promotes Button 2
					// rather than leaving the row with no primary.
					$primary = empty( $ctas );
					$ctas[]  = '<a class="tdt-btn tdt-btn--lg' . ( $primary ? '' : ' tdt-btn--ghost' ) . '" href="' . esc_url( $url ) . '"'
						. ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>'
						. esc_html( $text ) . ( $primary ? ' &rarr;' : '' ) . '</a>';
				}
				if ( ! empty( $ctas ) ) {
									// Inline styles: the design-system rule (.tdt-hero__ctas) can lag
				// in LiteSpeed's CSS-optimizer cache after a deploy, which would
				// leave the buttons colliding. The attribute guarantees the row
				// layout regardless of that cache.
				echo '<div class="tdt-hero__ctas" style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:28px;">' . implode( '', $ctas ) . '</div>';
				}
				echo '</div></div>';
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
				echo tdt_widget_shortcode( 'tools_grid', sprintf(
					'[tools_grid discipline="%s" limit="%d" orderby="%s" order="%s"]',
					esc_attr( $s['discipline'] ), $limit, esc_attr( $s['orderby'] ), $order
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Tool_Grid() );
	}

	/* ------------------------------------- 1b. Category tiles
	   A grid of rounded discipline tiles (icon + name + tool count), inspired by
	   the toools.design discover grid. Rendered as a real Elementor widget so
	   the output flows through Elementor's own render, unlike a shortcode in a
	   text-editor widget which Elementor does not expand. */
	if ( ! class_exists( 'TDT_Widget_CategoryTiles' ) ) {
		class TDT_Widget_CategoryTiles extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_category_tiles'; }
			public function get_title() { return 'Category Tiles'; }
			public function get_icon() { return 'eicon-gallery-grid'; }
			public function get_categories() { return array( 'tdt' ); }
			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Tiles' ) );
				$this->add_control( 'limit', array( 'label' => 'Number of tiles', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 12, 'min' => 3, 'max' => 45 ) );
				$this->end_controls_section();
			}
			protected function render() {
				$s = $this->get_settings_for_display();
				$limit = (int) ( $s['limit'] ?? 12 );
				/* Without parent => 0 this pulled the twelve biggest terms at any
				   level, so the homepage's main browse grid mixed disciplines
				   with subcategories: "3D CAD & Modeling" sat beside
				   "Architecture" as if they were peers, and three tiles led to
				   categories that appear nowhere in the nav, the footer or the
				   browse filter. Top-level only, so every surface offers the
				   same set. */
				$cats = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => true, 'number' => $limit, 'orderby' => 'count', 'order' => 'DESC' ) );
				if ( ! $cats || is_wp_error( $cats ) ) { return; }
				$icons = array(
					'graphic-design' => '✦', 'web-builders-no-code' => '◆', 'digital-product-design' => '◈',
					'design-systems-ui-kits' => '▣', 'physical-product-design' => '⬡', 'architecture' => '⌂',
					'ai-vibe-coding' => '⌘', '3d-cad-modeling' => '∿', 'motion-graphics-animation' => '▶',
					'typography-font-tools' => 'T', 'vector-graphics-illustration' => '✎',
					'learning-certification' => '✦', 'user-research-testing' => '◉', 'wireframing-prototyping' => '▭',
					'cross-discipline-workflow' => '⇄', 'collaboration-whiteboarding' => '❖',
					'color-palette-tools' => '◐', 'mockup-presentation-tools' => '▤', 'visual-site-builders' => '◫',
					'parametric-generative-design' => '∿', 'materials-cmf' => '◧', 'image-editing-raster-art' => '▧',
				);
				echo '<div class="tdt-cat-tiles" style="max-width:var(--max);margin-left:auto;margin-right:auto;padding:0 var(--gutter)">';
				$i = 0;
				foreach ( $cats as $t ) {
					$hue = 200 + ( $i * 26 );
					echo '<a class="tdt-cat-tile" href="' . esc_url( home_url( '/discipline/' . $t->slug . '/' ) ) . '" style="--tint:' . (int) $hue . '">';
					$icon = function_exists( 'tdt_cat_icon_svg' ) ? tdt_cat_icon_svg( $t->slug ) : ( $icons[ $t->slug ] ?? '●' );
					echo '<span class="tdt-cat-tile__icon" aria-hidden="true">' . $icon . '</span>';
					echo '<span class="tdt-cat-tile__label">' . esc_html( $t->name ) . '</span>';
					// $t->count is the term's own count, which undercuts any
					// discipline whose tools were only ever tagged with a
					// subcategory. The shared helper in snippet 329 counts the
					// way the discipline archive counts, so this tile and the
					// page it links to always agree.
					$tile_count = function_exists( 'tdt_discipline_tool_count' ) ? tdt_discipline_tool_count( $t ) : (int) $t->count;
					echo '<span class="tdt-cat-tile__count">' . (int) $tile_count . ' tools</span></a>';
					$i++;
				}
				echo '</div>';
			}
		}
		$widgets_manager->register( new TDT_Widget_CategoryTiles() );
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
						'show_partner_pick' => 'Top Partner Picks',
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
				$key    = $s['which'];
				// Partner picks are referrals, not sponsored placements: no
				// Sponsored badge, and cards link straight to the referral
				// URL where one exists (direct="yes" keeps non-monetised
				// tools on their directory page).
				$spons  = 'no';
				$direct = ( 'show_partner_pick' === $key ) ? 'yes' : 'no';
				echo tdt_widget_shortcode( 'curated_section', sprintf(
					'[curated_section meta_key="%s" title="%s" sponsored="%s" direct="%s" limit="%d" min_filled="%d"]',
					esc_attr( $key ), esc_attr( $titles[ $key ] ?? '' ), $spons, $direct, $limit, $min
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Curated() );
	}

	/* ---------------------------------------------- 2b. Latest Jobs */
	if ( ! class_exists( 'TDT_Widget_Jobs_Preview' ) ) {
		class TDT_Widget_Jobs_Preview extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_jobs_preview'; }
			public function get_title() { return 'Latest Jobs'; }
			public function get_icon() { return 'eicon-person'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'jobs', 'careers', 'hiring' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Jobs' ) );
				$this->add_control( 'limit', array(
					'label'   => 'Maximum jobs',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 1, 'max' => 12, 'step' => 1 ) ),
					'default' => array( 'size' => 6 ),
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s     = $this->get_settings_for_display();
				$limit = isset( $s['limit']['size'] ) ? (int) $s['limit']['size'] : 6;
				echo tdt_widget_shortcode( 'tdt_jobs_preview', sprintf( '[tdt_jobs_preview limit="%d"]', $limit ) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Jobs_Preview() );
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
				echo tdt_widget_shortcode( 'discipline_grid', '[discipline_grid]' );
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
				echo tdt_widget_shortcode( 'deals_section', sprintf( '[deals_section limit="%d" min_filled="%d"]', $limit, $min ) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Deals() );
	}

	/* ---------------------------------------------- 5b. Partner Offers */
	// Separate from Partner Discounts above: this pulls from the Partner
	// Offers CPT (referral/affiliate links the owner personally holds, e.g.
	// hosting or freelance marketplaces) rather than from Tool discount
	// codes. Kept as its own widget so it can be dropped on any page
	// independently of the tool directory.
	if ( ! class_exists( 'TDT_Widget_Partners' ) ) {
		class TDT_Widget_Partners extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_partners'; }
			public function get_title() { return 'Partner Offers'; }
			public function get_icon() { return 'eicon-price-list'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Partner Offers' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Shows your referral/affiliate partners (hosting, freelance marketplaces &mdash; things you personally get a commission from, not directory tools). Manage them under <strong>Partner Offers</strong> in the left admin menu.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->add_control( 'limit', array(
					'label'   => 'Maximum offers',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 1, 'max' => 12, 'step' => 1 ) ),
					'default' => array( 'size' => 6 ),
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s     = $this->get_settings_for_display();
				$limit = isset( $s['limit']['size'] ) ? (int) $s['limit']['size'] : 6;
				echo tdt_widget_shortcode( 'partner_offers', sprintf( '[partner_offers limit="%d"]', $limit ) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Partners() );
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
					'default' => 'New tools, worth knowing about',
				) );
				$this->add_control( 'note', array(
					'label'   => 'Supporting text',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'rows'    => 3,
					'default' => 'An occasional email when something genuinely good lands — with its drawbacks, not just the pitch.',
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
				echo tdt_widget_shortcode( 'newsletter_form', sprintf(
					'[newsletter_form title="%s" note="%s"]',
					esc_attr( $s['title'] ), esc_attr( $s['note'] )
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Newsletter() );
	}

	/* ------------------------------------- 6b. Editorial trust statement */
	if ( ! class_exists( 'TDT_Widget_Quality_Note' ) ) {
		class TDT_Widget_Quality_Note extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_quality_note'; }
			public function get_title() { return 'Curation Standard'; }
			public function get_icon() { return 'eicon-check-circle'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Curation Standard' ) );
				$this->add_control( 'text', array(
					'label'       => 'Statement',
					'type'        => \Elementor\Controls_Manager::TEXTAREA,
					'rows'        => 5,
					'default'     => 'Every tool here was assessed individually and written up with its <strong>drawbacks as well as its strengths</strong>. Nobody can buy a listing. Sponsored placements exist, but they are labelled <em>Sponsored</em> and kept separate from the directory itself.',
					'description' => 'The trust statement under the stats. &lt;strong&gt; and &lt;em&gt; are allowed.',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();

				/* This statement is the only editable copy on the site that
				   carries markup, and routing it through a shortcode *string*
				   broke it: esc_attr() turned <strong> into &lt;strong&gt;
				   before the shortcode's wp_kses() ever saw it, so visitors
				   read the literal tags on the front page.

				   Shortcode attributes cannot safely carry HTML anyway — the
				   quotes alone would terminate the attribute. So render it
				   directly here, applying the same wp_kses allowlist the
				   shortcode uses. The shortcode still exists unchanged for
				   anyone who placed [quality_note] by hand. */
				if ( ! shortcode_exists( 'quality_note' ) ) {
					echo tdt_widget_shortcode( 'quality_note', '[quality_note]' );
					return;
				}

				$text = (string) ( $s['text'] ?? '' );
				if ( '' === trim( $text ) ) {
					echo do_shortcode( '[quality_note]' ); // fall back to the default wording
					return;
				}

				$allowed = array(
					'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(),
					'a'      => array( 'href' => array() ),
				);
				echo '<p class="tdt-quality-note">' . wp_kses( $text, $allowed ) . '</p>';
			}
		}
		$widgets_manager->register( new TDT_Widget_Quality_Note() );
	}

	/* ------------------------------------------------- 6c. FAQ Accordion */
	if ( ! class_exists( 'TDT_Widget_FAQ' ) ) {
		class TDT_Widget_FAQ extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_faq'; }
			public function get_title() { return 'FAQ Accordion'; }
			public function get_icon() { return 'eicon-help-o'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'FAQ' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Questions and answers are edited in Snippets \u2192 Tool rendering \u2192 faq_section.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				echo tdt_widget_shortcode( 'faq_section', '[faq_section]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_FAQ() );
	}

	/* ------------------------------------------- 6d. Submit a Tool form */
	if ( ! class_exists( 'TDT_Widget_Submit_Form' ) ) {
		class TDT_Widget_Submit_Form extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_submit_form'; }
			public function get_title() { return 'Submit-a-Tool Form'; }
			public function get_icon() { return 'eicon-form-horizontal'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Submit a Tool' ) );
				$this->add_control( 'intro', array(
					'label'   => 'Intro paragraph',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'rows'    => 3,
					'default' => 'Tell us about a design tool. A one-time $1.99 USD fee covers publication: every submission is reviewed by a person, and approved listings go live within minutes with a Maker Verified label.',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();
				echo tdt_widget_shortcode( 'submit_tool_form',
					'[submit_tool_form intro="' . esc_attr( $s['intro'] ?? '' ) . '"]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_Submit_Form() );
	}

	/* -------------------------------------- 6e. Open-source alternatives */
	if ( ! class_exists( 'TDT_Widget_OSS_Alternatives' ) ) {
		class TDT_Widget_OSS_Alternatives extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_open_source_alternatives'; }
			public function get_title() { return 'Open-Source Alternatives'; }
			public function get_icon() { return 'eicon-exchange'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Alternatives' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'The swap pairs are edited in Snippets \u2192 Tool rendering \u2192 open_source_alternatives.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				echo tdt_widget_shortcode( 'open_source_alternatives', '[open_source_alternatives]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_OSS_Alternatives() );
	}

	/* --------------------------------------------- 6f. Open-source stats */
	if ( ! class_exists( 'TDT_Widget_OSS_Stats' ) ) {
		class TDT_Widget_OSS_Stats extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_open_source_stats'; }
			public function get_title() { return 'Open-Source Stats'; }
			public function get_icon() { return 'eicon-counter'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Stats' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'Counts are calculated live from the directory \u2014 nothing to configure.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				echo tdt_widget_shortcode( 'open_source_stats', '[open_source_stats]' );
			}
		}
		$widgets_manager->register( new TDT_Widget_OSS_Stats() );
	}

	/* ------------------------------------------------------- 7. Stats */
	if ( ! class_exists( 'TDT_Widget_Stats' ) ) {
		class TDT_Widget_Stats extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_stats'; }
			public function get_title() { return 'Directory Stats'; }
			public function get_icon() { return 'eicon-counter'; }
			public function get_categories() { return array( 'tdt' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Directory Stats' ) );
				$this->add_control( 'note', array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => 'The tool count and discipline count are counted live from the database and cannot be edited &mdash; that is deliberate, so they can never claim more than is really there. Only the labels below are editable.',
					'content_classes' => 'elementor-descriptor',
				) );
				$this->add_control( 'label_tools', array(
					'label' => 'Label under the tool count',
					'type' => \Elementor\Controls_Manager::TEXT,
					'default' => 'Hand-reviewed tools',
				) );
				$this->add_control( 'label_disciplines', array(
					'label' => 'Label under the discipline count',
					'type' => \Elementor\Controls_Manager::TEXT,
					'default' => 'Disciplines covered',
				) );
				$this->add_control( 'third_value', array(
					'label' => 'Third stat &mdash; big text',
					'type' => \Elementor\Controls_Manager::TEXT,
					'default' => 'Zero',
				) );
				$this->add_control( 'third_label', array(
					'label' => 'Third stat &mdash; label',
					'type' => \Elementor\Controls_Manager::TEXT,
					'default' => 'Pay-to-list entries',
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$s = $this->get_settings_for_display();
				echo tdt_widget_shortcode( 'tool_stats', sprintf(
					'[tool_stats label_tools="%s" label_disciplines="%s" third_value="%s" third_label="%s"]',
					esc_attr( $s['label_tools'] ?? '' ), esc_attr( $s['label_disciplines'] ?? '' ),
					esc_attr( $s['third_value'] ?? '' ), esc_attr( $s['third_label'] ?? '' )
				) );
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
				$this->add_control( 'only', array(
					'label'   => 'Show only',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => '',
					'options' => array(
						''            => 'All tools',
						'open_source' => 'Open-source tools',
						'no_signup'   => 'No sign-up tools',
					),
				) );
				$this->end_controls_section();
			}

			protected function render() {
				$only = (string) ( $this->get_settings_for_display( 'only' ) ?? '' );
				$sc   = '[tools_browse]';
				if ( 'open_source' === $only ) { $sc = '[tools_browse open_source="1"]'; }
				elseif ( 'no_signup' === $only ) { $sc = '[tools_browse no_signup="1"]'; }
				echo tdt_widget_shortcode( 'tools_browse', $sc );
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
				echo tdt_widget_shortcode( 'persona_grid', sprintf(
					'[persona_grid persona="%s" limit="%d"]', esc_attr( $s['persona'] ), $limit
				) );
			}
		}
		$widgets_manager->register( new TDT_Widget_Persona() );
	}
	/* ------------------------------------------- 10. Tool Spotlight */
	// One tool's full detail card — the same content a tool page shows,
	// rebuilt as a draggable widget so any Elementor page can feature a
	// tool without code. Every markup class matches the tool-page template
	// (snippet 7), so the design system styles it identically for free.
	if ( ! class_exists( 'TDT_Widget_Tool_Spotlight' ) ) {
		class TDT_Widget_Tool_Spotlight extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_tool_spotlight'; }
			public function get_title() { return 'Tool Spotlight'; }
			public function get_icon() { return 'eicon-post-content'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'tool', 'spotlight', 'featured', 'review', 'single' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Which tool' ) );

				$this->add_control( 'tool_id', array(
					'label'       => 'Tool',
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => tdt_tool_options(),
					'default'     => '',
					'description' => 'Start typing the name to search the directory.',
				) );

				$this->add_control( 'title_tag', array(
					'label'   => 'Name heading size',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array( 'h2' => 'H2 - normal', 'h3' => 'H3', 'h4' => 'H4' ),
					'default' => 'h2',
				) );

				$this->end_controls_section();

				$this->start_controls_section( 'sections', array( 'label' => 'What to show' ) );

				$this->add_control( 'show_facts', array(
					'label'   => 'Price / platforms / best-for facts',
					'type'    => \Elementor\Controls_Manager::SWITCHER,
					'default' => 'yes',
				) );
				$this->add_control( 'show_pros_cons', array(
					'label'   => 'Strengths and drawbacks',
					'type'    => \Elementor\Controls_Manager::SWITCHER,
					'default' => 'yes',
				) );
				$this->add_control( 'show_faq', array(
					'label'   => 'FAQ accordion',
					'type'    => \Elementor\Controls_Manager::SWITCHER,
					'default' => 'yes',
				) );
				$this->add_control( 'show_related', array(
					'label'   => 'Related tools grid',
					'type'    => \Elementor\Controls_Manager::SWITCHER,
					'default' => 'yes',
				) );
				$this->add_control( 'related_count', array(
					'label'     => 'How many related tools',
					'type'      => \Elementor\Controls_Manager::SLIDER,
					'range'     => array( 'px' => array( 'min' => 2, 'max' => 8, 'step' => 1 ) ),
					'default'   => array( 'size' => 4 ),
					'condition' => array( 'show_related' => 'yes' ),
				) );
				$this->add_control( 'show_cta', array(
					'label'   => 'Visit button',
					'type'    => \Elementor\Controls_Manager::SWITCHER,
					'default' => 'yes',
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s  = $this->get_settings_for_display();
				$id = isset( $s['tool_id'] ) ? (int) $s['tool_id'] : 0;
				if ( ! $id || 'publish' !== get_post_status( $id ) || 'tool' !== get_post_type( $id ) ) {
					echo tdt_widget_missing( 'Tool Spotlight',
						'Pick a tool in the widget\'s "Tool" dropdown - the spotlight can\'t render without one.' );
					return;
				}
				echo tdt_render_tool_spotlight( $id, $s ); // phpcs:ignore
			}
		}
		$widgets_manager->register( new TDT_Widget_Tool_Spotlight() );
	}

	/* ---------------------------------------------------- 11. Tool FAQ */
	if ( ! class_exists( 'TDT_Widget_Tool_Faq' ) ) {
		class TDT_Widget_Tool_Faq extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_tool_faq'; }
			public function get_title() { return 'Tool FAQ'; }
			public function get_icon() { return 'eicon-help-o'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'faq', 'questions', 'tool' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Which tool' ) );

				$this->add_control( 'tool_id', array(
					'label'       => 'Tool',
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => tdt_tool_options(),
					'default'     => '',
					'description' => 'Shows the FAQ questions this tool answers on its own page.',
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s  = $this->get_settings_for_display();
				$id = isset( $s['tool_id'] ) ? (int) $s['tool_id'] : 0;
				if ( ! $id || 'publish' !== get_post_status( $id ) || 'tool' !== get_post_type( $id ) ) {
					echo tdt_widget_missing( 'Tool FAQ',
						'Pick a tool in the widget\'s "Tool" dropdown - the FAQ can\'t render without one.' );
					return;
				}
				echo tdt_render_tool_faq( $id ); // phpcs:ignore
			}
		}
		$widgets_manager->register( new TDT_Widget_Tool_Faq() );
	}

	/* ------------------------------------------------ 12. Related Tools */
	if ( ! class_exists( 'TDT_Widget_Related_Tools' ) ) {
		class TDT_Widget_Related_Tools extends \Elementor\Widget_Base {
			public function get_name() { return 'tdt_related_tools'; }
			public function get_title() { return 'Related Tools'; }
			public function get_icon() { return 'eicon-gallery-grid'; }
			public function get_categories() { return array( 'tdt' ); }
			public function get_keywords() { return array( 'related', 'alternatives', 'similar', 'tools' ); }

			protected function register_controls() {
				$this->start_controls_section( 'content', array( 'label' => 'Which tool' ) );

				$this->add_control( 'tool_id', array(
					'label'       => 'Tool',
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => tdt_tool_options(),
					'default'     => '',
					'description' => 'Related tools are pulled from the same discipline.',
				) );

				$this->add_control( 'count', array(
					'label'   => 'How many tools',
					'type'    => \Elementor\Controls_Manager::SLIDER,
					'range'   => array( 'px' => array( 'min' => 2, 'max' => 8, 'step' => 1 ) ),
					'default' => array( 'size' => 4 ),
				) );

				$this->add_control( 'heading', array(
					'label'       => 'Heading',
					'type'        => \Elementor\Controls_Manager::TEXT,
					'default'     => 'alternatives and related tools',
					'description' => 'The tool name is placed in front automatically, e.g. "Figma alternatives and related tools".',
				) );

				$this->add_control( 'show_alt_guide', array(
					'label'       => 'Link to the alternatives guide',
					'type'        => \Elementor\Controls_Manager::SWITCHER,
					'default'     => 'yes',
					'description' => 'Adds "See the full X alternatives guide" when that page exists.',
				) );

				$this->end_controls_section();
			}

			protected function render() {
				$s  = $this->get_settings_for_display();
				$id = isset( $s['tool_id'] ) ? (int) $s['tool_id'] : 0;
				if ( ! $id || 'publish' !== get_post_status( $id ) || 'tool' !== get_post_type( $id ) ) {
					echo tdt_widget_missing( 'Related Tools',
						'Pick a tool in the widget\'s "Tool" dropdown - related tools can\'t render without one.' );
					return;
				}
				echo tdt_render_related_tools( $id, $s ); // phpcs:ignore
			}
		}
		$widgets_manager->register( new TDT_Widget_Related_Tools() );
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


/* ======================================================== shared helpers */

/**
 * Fail-loud placeholder for widgets whose required control is empty.
 * Same dashed-box language as tdt_widget_shortcode() so a misconfigured
 * widget is obvious in the editor instead of silently showing nothing.
 */
function tdt_widget_missing( $what, $hint ) {
	return '<div style="padding:16px;border:1px dashed #d4d4d8;border-radius:12px;'
		. 'color:#71717A;font-size:13px;line-height:1.5">'
		. esc_html( $what ) . ' can\'t render right now: ' . esc_html( $hint ) . '</div>';
}

/**
 * Dropdown options for every published tool. Called only when the Elementor
 * editor registers controls, so the 490-odd tools are cheap enough here.
 */
function tdt_tool_options() {
	static $out = null;
	if ( null !== $out ) { return $out; }
	$ids = get_posts( array(
		'post_type'      => 'tool',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	$out = array();
	foreach ( $ids as $id ) { $out[ $id ] = get_the_title( $id ); }
	return $out;
}

/* ---------------------------------------------------- tool renderers */
// These mirror the single-tool page template (snippet 7's the_content
// filter) so the same CSS classes style them identically. Every helper
// they call is guarded with function_exists() and degrades to a visible
// message instead of a white screen.

function tdt_render_tool_spotlight( $id, $settings = array() ) {
	$show_facts     = ! isset( $settings['show_facts'] ) || 'yes' === $settings['show_facts'];
	$show_pros_cons = ! isset( $settings['show_pros_cons'] ) || 'yes' === $settings['show_pros_cons'];
	$show_faq       = ! isset( $settings['show_faq'] ) || 'yes' === $settings['show_faq'];
	$show_related   = ! isset( $settings['show_related'] ) || 'yes' === $settings['show_related'];
	$show_cta       = ! isset( $settings['show_cta'] ) || 'yes' === $settings['show_cta'];
	$title_tag      = isset( $settings['title_tag'] ) ? $settings['title_tag'] : 'h2';
	if ( ! in_array( $title_tag, array( 'h2', 'h3', 'h4' ), true ) ) { $title_tag = 'h2'; }
	$related_count  = isset( $settings['related_count']['size'] ) ? (int) $settings['related_count']['size'] : 4;

	$summary   = get_post_meta( $id, 'tool_summary', true );
	$why       = get_post_meta( $id, 'tool_why', true );
	$price     = get_post_meta( $id, 'tool_price', true );
	$model     = get_post_meta( $id, 'tool_pricing_model', true );
	$url       = get_post_meta( $id, 'tool_url', true );
	$aff       = get_post_meta( $id, 'tool_affiliate_url', true );
	// Central resolver (snippet 24) applies domain-level affiliate rules on
	// top of the hand-set field. Guarded so this still renders if that
	// snippet is ever deactivated.
	$resolved  = function_exists( 'tdt_outbound_url' ) ? tdt_outbound_url( $id ) : '';
	$oss       = get_post_meta( $id, 'tool_open_source', true );
	$license   = get_post_meta( $id, 'tool_license', true );
	$repo      = get_post_meta( $id, 'tool_repo_url', true );
	$deal      = get_post_meta( $id, 'tool_discount_code', true );
	$platforms = get_post_meta( $id, 'tool_platforms', true );
	$strengths = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_strengths', true ) ) ) );
	$drawbacks = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_drawbacks', true ) ) ) );
	$target    = $resolved ? $resolved : ( $aff ? $aff : $url );
	// Rel + disclosure follow the RESOLVED link (hand-set field or a domain
	// rule, snippet 24) — same flag the tool page uses, so the click beacon's
	// ref:1 and the disclosure agree on every surface.
	$monetised = function_exists( 'tdt_is_monetised' ) ? tdt_is_monetised( $id ) : (bool) $aff;

	$thumb = get_the_post_thumbnail_url( $id, 'medium' );
	$logo  = $thumb ? $thumb : ( function_exists( 'tdt_logo_url' ) ? tdt_logo_url( $url ) : '' );

	ob_start(); ?>
	<div class="tdt-tool" data-tool-id="<?php echo (int) $id; ?>">
		<div class="tdt-tool__hero">
			<?php if ( $logo ) : ?>
				<span class="tdt-tool__logo"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_the_title( $id ) ); ?> logo" width="64" height="64" loading="lazy" decoding="async"></span>
			<?php endif; ?>
			<div class="tdt-tool__heading">
				<<?php echo $title_tag; ?> class="tdt-tool__title"><?php echo esc_html( get_the_title( $id ) ); ?></<?php echo $title_tag; ?>>
				<div class="tdt-tool__meta">
					<?php
					if ( function_exists( 'tdt_price_badge' ) ) { echo tdt_price_badge( $model, $price ); } // phpcs:ignore
					$terms = get_the_terms( $id, 'tool_category' );
					if ( $terms && ! is_wp_error( $terms ) ) {
						foreach ( $terms as $t ) {
							echo '<a class="tdt-tag tdt-tag--tax" href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
						}
					}
					?>
				</div>
			</div>
			<?php if ( $show_cta && $target ) : ?>
				<a class="tdt-btn" href="<?php echo esc_url( $target ); ?>" target="_blank" rel="<?php echo esc_attr( function_exists( 'tdt_mk_link_rel' ) ? tdt_mk_link_rel( $id, $monetised ) : 'noopener nofollow sponsored' ); ?>">
					Visit <?php echo esc_html( get_the_title( $id ) ); ?> &nbsp;&rarr;
				</a>
				<?php if ( function_exists( 'tdt_affiliate_notice' ) ) { echo tdt_affiliate_notice( $monetised ); } // phpcs:ignore ?>
			<?php endif; ?>
			<?php if ( function_exists( 'tdt_tc_button' ) ) { tdt_tc_button( $id ); } ?>
		</div>

		<?php if ( $oss ) : ?>
			<div class="tdt-oss-panel">
				<span class="tdt-oss-panel__label">Open source</span>
				<div class="tdt-oss-panel__body">
					<?php if ( $license ) : ?><span class="tdt-oss-panel__lic"><?php echo esc_html( $license ); ?></span><?php endif; ?>
					<?php if ( $repo ) : ?><a href="<?php echo esc_url( $repo ); ?>" target="_blank" rel="noopener">View source &rarr;</a><?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $deal ) : ?>
			<div class="tdt-deal"><strong>Discount</strong><span><?php echo esc_html( $deal ); ?></span></div>
		<?php endif; ?>

		<?php if ( $summary ) : ?>
			<p class="tdt-tool__lede"><?php echo esc_html( $summary ); ?></p>
		<?php endif; ?>

		<?php if ( $show_facts ) : ?>
			<div class="tdt-tool__facts">
				<?php if ( $price ) : ?><div><span>Price</span><b><?php echo esc_html( $price ); ?></b></div><?php endif; ?>
				<?php if ( $platforms ) : ?><div><span>Platforms</span><b><?php echo esc_html( $platforms ); ?></b></div><?php endif; ?>
				<?php
				$personas = get_the_terms( $id, 'tool_persona' );
				if ( $personas && ! is_wp_error( $personas ) ) :
					$names = wp_list_pluck( $personas, 'name' ); ?>
					<div><span>Best for</span><b><?php echo esc_html( implode( ', ', $names ) ); ?></b></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $why ) : ?>
			<h2>Why we recommend it</h2>
			<p><?php echo esc_html( $why ); ?></p>
		<?php endif; ?>

		<?php if ( $show_pros_cons && ( $strengths || $drawbacks ) ) : ?>
			<div class="tdt-pros-cons">
				<?php if ( $strengths ) : ?>
					<div class="tdt-pros"><h3>Strengths</h3><ul><?php foreach ( $strengths as $s ) { echo '<li>' . esc_html( $s ) . '</li>'; } ?></ul></div>
				<?php endif; ?>
				<?php if ( $drawbacks ) : ?>
					<?php // "Drawbacks" → "Keep in mind" 16 Sep 2026, matching snippet_ui.php (329) — see that file's comment. ?>
					<div class="tdt-cons"><h3>Keep in mind</h3><ul><?php foreach ( $drawbacks as $d ) { echo '<li>' . esc_html( $d ) . '</li>'; } ?></ul></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $show_faq && function_exists( 'tdt_tool_faq_items' ) ) { echo tdt_render_tool_faq( $id ); } // phpcs:ignore ?>

		<?php if ( $show_related && function_exists( 'tdt_tool_card' ) ) {
			echo tdt_render_related_tools( $id, array( 'count' => $related_count, 'show_alt_guide' => 'yes' ) ); // phpcs:ignore
		} ?>

		<?php if ( $show_cta && $target ) : ?>
			<div class="tdt-tool__cta">
				<a class="tdt-btn tdt-btn--lg" href="<?php echo esc_url( $target ); ?>" target="_blank" rel="<?php echo esc_attr( function_exists( 'tdt_mk_link_rel' ) ? tdt_mk_link_rel( $id, $monetised ) : 'noopener nofollow sponsored' ); ?>">
					Visit <?php echo esc_html( get_the_title( $id ) ); ?> &nbsp;&rarr;
				</a>
				<?php if ( function_exists( 'tdt_affiliate_notice' ) ) { echo tdt_affiliate_notice( $monetised ); } // phpcs:ignore ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

function tdt_render_tool_faq( $id ) {
	if ( ! function_exists( 'tdt_tool_faq_items' ) ) {
		return tdt_widget_missing( 'Tool FAQ', 'the Tool rendering snippet (7) is not loaded.' );
	}
	$faq_items = tdt_tool_faq_items( $id );
	if ( ! $faq_items ) { return ''; }
	ob_start(); ?>
	<h2>Frequently asked questions</h2>
	<div class="tdt-faq">
		<?php foreach ( $faq_items as $i => $f ) : ?>
			<div class="tdt-faq-item<?php echo 0 === $i ? ' is-open' : ''; ?>">
				<button type="button" class="tdt-faq-trigger" aria-expanded="<?php echo 0 === $i ? 'true' : 'false'; ?>">
					<?php echo esc_html( $f['q'] ); ?>
				</button>
				<div class="tdt-faq-answer"><p><?php echo esc_html( $f['a'] ); ?></p></div>
			</div>
		<?php endforeach; ?>
	</div>
	<script>
	(function(){
		document.currentScript.previousElementSibling.querySelectorAll('.tdt-faq-trigger').forEach(function(btn){
			btn.addEventListener('click', function(){
				var item = btn.closest('.tdt-faq-item');
				var open = item.classList.contains('is-open');
				item.classList.toggle('is-open', ! open);
				btn.setAttribute('aria-expanded', open ? 'false' : 'true');
			});
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}

function tdt_render_related_tools( $id, $settings = array() ) {
	if ( ! function_exists( 'tdt_tool_card' ) || ! function_exists( 'tdt_discipline_slug' ) ) {
		return tdt_widget_missing( 'Related Tools', 'the Tool rendering snippet (7) is not loaded.' );
	}
	$count = isset( $settings['count']['size'] ) ? (int) $settings['count']['size'] : 4;
	if ( $count < 2 || $count > 8 ) { $count = 4; }
	$show_alt_guide = ! isset( $settings['show_alt_guide'] ) || 'yes' === $settings['show_alt_guide'];
	$heading        = isset( $settings['heading'] ) && '' !== trim( $settings['heading'] )
		? trim( $settings['heading'] ) : 'alternatives and related tools';

	$disc = tdt_discipline_slug( $id );
	if ( ! $disc ) { return ''; }

	$rel = new WP_Query( array(
		'post_type'      => 'tool',
		'posts_per_page' => $count,
		'post__not_in'   => array( $id ),
		'orderby'        => 'rand',
		'tax_query'      => array( array(
			'taxonomy' => 'tool_category',
			'field'    => 'slug',
			'terms'    => $disc,
		) ),
	) );
	if ( ! $rel->have_posts() ) { return ''; }

	ob_start(); ?>
	<h2 class="tdt-related-title"><?php echo esc_html( get_the_title( $id ) ); ?> <?php echo esc_html( $heading ); ?></h2>
	<?php
	if ( $show_alt_guide ) {
		// Same slug mapping as the tool page: the Adobe family lives under
		// adobe-<product> slugs while their alternatives pages use the
		// natural name (adobe-photoshop -> photoshop-alternatives).
		$alt_slug  = '';
		$tool_slug = get_post_field( 'post_name', $id );
		if ( $tool_slug ) {
			foreach ( array( $tool_slug . '-alternatives', preg_replace( '/^adobe-/', '', $tool_slug ) . '-alternatives' ) as $cand ) {
				$alt_page = get_page_by_path( $cand );
				if ( $alt_page && 'publish' === $alt_page->post_status ) { $alt_slug = $cand; break; }
			}
		}
		if ( $alt_slug ) : ?>
			<p class="tdt-related-alt">
				<a href="<?php echo esc_url( home_url( '/' . $alt_slug . '/' ) ); ?>">
					See the full <?php echo esc_html( get_the_title( $id ) ); ?> alternatives guide &rarr;
				</a>
			</p>
		<?php endif;
	}
	?>
	<div class="tdt-grid">
		<?php while ( $rel->have_posts() ) { $rel->the_post(); echo tdt_tool_card( get_the_ID() ); } wp_reset_postdata(); // phpcs:ignore ?>
	</div>
	<?php
	return ob_get_clean();
}

/* ==================================================== editable sections
 * Tool pages and discipline archives are rendered by PHP + the theme's
 * block templates, so Elementor's drag-and-drop can't touch them. This
 * bridges the gap: the owner builds a section once in Elementor
 * (Templates -> Add New), then assigns it to a slot in wp-admin under
 * Tools -> Editable Sections. The section then renders in that spot on
 * every matching page. Nothing renders until a template is assigned, so
 * deploying this snippet changes no existing page.
 * ---------------------------------------------------------------------- */

function tdt_editable_section_slots() {
	return array(
		'tool_top'       => array(
			'label' => 'Above tool content',
			'where' => 'Shown at the top of every tool page (/tools/...), above the tool details.',
		),
		'tool_bottom'    => array(
			'label' => 'Below tool content',
			'where' => 'Shown at the bottom of every tool page, after the FAQ and related tools.',
		),
		'archive_top'    => array(
			'label' => 'Top of discipline pages',
			'where' => 'Shown on every discipline page (/discipline/...) and persona page, above the tool grid.',
		),
		'archive_bottom' => array(
			'label' => 'Bottom of discipline pages',
			'where' => 'Shown on every discipline page, under the tool grid.',
		),
	);
}

function tdt_editable_sections() {
	static $v = null;
	if ( null === $v ) {
		$v = wp_parse_args(
			(array) get_option( 'tdt_editable_sections', array() ),
			array_fill_keys( array_keys( tdt_editable_section_slots() ), '' )
		);
	}
	return $v;
}

/**
 * Elementor templates the owner can assign to slots. 'elementor_library'
 * is Elementor's post type for templates of every kind (section, page,
 * container).
 */
function tdt_elementor_template_options() {
	$out = array();
	$ids = get_posts( array(
		'post_type'      => 'elementor_library',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	foreach ( $ids as $id ) {
		$type        = get_post_meta( $id, '_elementor_template_type', true );
		$label       = $type ? ucfirst( $type ) : 'Template';
		$out[ $id ]  = get_the_title( $id ) . ' (' . $label . ')';
	}
	return $out;
}

function tdt_render_editable_section( $slot ) {
	$slots = tdt_editable_section_slots();
	if ( ! isset( $slots[ $slot ] ) ) { return ''; }
	$s  = tdt_editable_sections();
	$id = isset( $s[ $slot ] ) ? (int) $s[ $slot ] : 0;
	if ( ! $id || 'publish' !== get_post_status( $id ) || 'elementor_library' !== get_post_type( $id ) ) {
		return '';
	}
	if ( ! class_exists( '\Elementor\Plugin' ) ) { return ''; }
	$frontend = \Elementor\Plugin::$instance->frontend;
	$html     = '';
	if ( method_exists( $frontend, 'get_builder_content_for_display' ) ) {
		$html = $frontend->get_builder_content_for_display( $id, true );
	} elseif ( method_exists( $frontend, 'get_builder_content' ) ) {
		$html = $frontend->get_builder_content( $id, true );
	}
	if ( '' === trim( (string) $html ) ) { return ''; }
	return '<div class="tdt-editable-section tdt-editable-section--' . esc_attr( $slot ) . '">' . $html . '</div>';
}

/* Tool pages: slot above the tool block (before snippet 7's priority-20
   renderer) and below it (after). The guards mirror snippet 7's own. */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'tool' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	return tdt_render_editable_section( 'tool_top' ) . $content;
}, 5 );

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'tool' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	return $content . tdt_render_editable_section( 'tool_bottom' );
}, 25 );

/* Discipline pages: the grid is a [tools_archive] shortcode inside the
   theme's block template, so wrap that block's output. Skipped in the
   Elementor editor preview so a preview iframe never shows the slots. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/shortcode' !== ( $block['blockName'] ?? '' ) ) { return $html; }
	if ( ! is_tax( array( 'tool_category', 'tool_persona' ) ) ) { return $html; }
	if ( ! is_main_query() || is_admin() ) { return $html; }
	if ( isset( $_GET['elementor-preview'] ) ) { return $html; }
	// The grid on a discipline page can be either the [tools_archive]
	// shortcode (taxonomy templates) or the [tools_browse] shortcode
	// (the archive-tool template this site actually renders through);
	// browse blocks can also arrive pre-rendered by the site editor.
	$raw = isset( $block['innerHTML'] ) ? (string) $block['innerHTML'] : '';
	if ( false === strpos( $raw, 'tools_archive' )
		&& false === strpos( $raw, 'tools_browse' )
		&& false === strpos( $raw, 'tdt-browse' ) ) {
		return $html;
	}
	return tdt_render_editable_section( 'archive_top' ) . $html . tdt_render_editable_section( 'archive_bottom' );
}, 10, 2 );


/**
 * Also register the option with the Settings API so it can be read and
 * written through /wp-json/wp/v2/settings (used by automation) and shows
 * up in the settings REST schema. The admin screen writes it directly
 * with update_option(), which stays fully compatible with this
 * registration. The sanitize callback is the single place that decides
 * what counts as a valid slot value.
 */
add_action( 'init', function () {
	register_setting( 'tdt_editable_sections_group', 'tdt_editable_sections', array(
		'type'              => 'object',
		'default'           => array_fill_keys( array_keys( tdt_editable_section_slots() ), '' ),
		'sanitize_callback' => function ( $value ) {
			$out = array();
			foreach ( array_keys( tdt_editable_section_slots() ) as $slot ) {
				$v = isset( $value[ $slot ] ) ? (int) $value[ $slot ] : 0;
				$out[ $slot ] = ( $v && 'publish' === get_post_status( $v ) && 'elementor_library' === get_post_type( $v ) ) ? $v : '';
			}
			return $out;
		},
		'show_in_rest'      => array(
			'schema' => array(
				'type'       => 'object',
				'properties' => array(
					'tool_top'       => array( 'type' => 'integer' ),
					'tool_bottom'    => array( 'type' => 'integer' ),
					'archive_top'    => array( 'type' => 'integer' ),
					'archive_bottom' => array( 'type' => 'integer' ),
				),
			),
		),
	) );
} );

/* Admin screen: Tools -> Editable Sections. */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=tool',
		'Editable Sections',
		'Editable Sections',
		'manage_options',
		'tdt-editable-sections',
		'tdt_editable_sections_screen'
	);
} );

function tdt_editable_sections_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	if ( isset( $_POST['tdt_editable_sections_submit'] )
		&& check_admin_referer( 'tdt_editable_sections_save', 'tdt_editable_sections_nonce' ) ) {
		$in  = isset( $_POST['tdt_editable_sections'] ) && is_array( $_POST['tdt_editable_sections'] )
			? (array) $_POST['tdt_editable_sections'] : array();
		$out = array();
		foreach ( array_keys( tdt_editable_section_slots() ) as $slot ) {
			$v = isset( $in[ $slot ] ) ? (int) $in[ $slot ] : 0;
			$out[ $slot ] = ( $v && 'publish' === get_post_status( $v ) && 'elementor_library' === get_post_type( $v ) ) ? $v : '';
		}
		update_option( 'tdt_editable_sections', $out );
		// The slots render into cached pages — purge or the change is
		// invisible to visitors (LiteSpeed holds HTML for a week).
		do_action( 'litespeed_purge_all' );
		echo '<div class="notice notice-success is-dismissible"><p><strong>Saved.</strong> '
			. 'The new sections are live on every matching page.</p></div>';
	}

	$s         = tdt_editable_sections();
	$templates = tdt_elementor_template_options();
	$slots     = tdt_editable_section_slots();
	?>
	<div class="wrap">
		<h1>Editable Sections</h1>
		<p>Tool pages and discipline pages are built by PHP, so Elementor can't edit them directly.
			This screen is the bridge: build a section <strong>once</strong> in
			<strong>Elementor &rarr; Templates &rarr; Add New</strong> (a Section or Container works best),
			publish it, then assign it to a slot below. It will render in that spot on every matching page.
			Leave a slot on <em>&mdash; None &mdash;</em> to keep that spot empty.</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'tdt_editable_sections_save', 'tdt_editable_sections_nonce' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $slots as $slot => $info ) : ?>
					<tr>
						<th scope="row"><label for="tdt-es-<?php echo esc_attr( $slot ); ?>"><?php echo esc_html( $info['label'] ); ?></label></th>
						<td>
							<select name="tdt_editable_sections[<?php echo esc_attr( $slot ); ?>]" id="tdt-es-<?php echo esc_attr( $slot ); ?>" style="min-width:320px">
								<option value="">&mdash; None &mdash;</option>
								<?php foreach ( $templates as $tid => $tlabel ) : ?>
									<option value="<?php echo (int) $tid; ?>" <?php selected( (int) $s[ $slot ], $tid ); ?>><?php echo esc_html( $tlabel ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html( $info['where'] ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<p class="submit">
				<button type="submit" name="tdt_editable_sections_submit" class="button button-primary">Save sections</button>
			</p>
		</form>

		<?php if ( ! $templates ) : ?>
			<div class="notice notice-info"><p>No Elementor templates yet.
				Create one first: <strong>Elementor &rarr; Templates &rarr; Add New</strong>.</p></div>
		<?php endif; ?>
	</div>
	<?php
}


