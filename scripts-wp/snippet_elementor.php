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
				$n = wp_count_posts( 'tool' );
				$n = $n ? (int) $n->publish : 0;
				echo '<div class="tdt-hero-wrap"><div class="tdt-hero">';
				if ( $n ) {
					echo '<span class="tdt-pill tdt-pill--live">'
						. '<span class="tdt-pill__dot"></span>'
						. esc_html( $n ) . '+ tools, reviewed by hand</span>';
				}
				if ( ! empty( $s['title'] ) ) {
					// nl2br so the editor's Enter key maps to a visual line break.
					echo '<h1>' . nl2br( esc_html( $s['title'] ) ) . '</h1>';
				}
				if ( ! empty( $s['subtitle'] ) ) {
					echo '<p class="tdt-hero__lede">' . esc_html( $s['subtitle'] ) . '</p>';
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
				echo tdt_widget_shortcode( 'curated_section', sprintf(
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
					'default' => 'Tell us about a tool that belongs in the directory. We read every submission by hand — there is no pay-to-list option and no automatic acceptance.',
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
				$this->end_controls_section();
			}

			protected function render() {
				echo tdt_widget_shortcode( 'tools_browse', '[tools_browse]' );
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


