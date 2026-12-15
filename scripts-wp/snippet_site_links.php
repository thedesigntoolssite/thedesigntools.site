
/**
 * Header & footer links — a visual editor for the site menu and footer.
 *
 * Why this exists (14 Sep 2026): the header nav (desktop bar + phone drawer)
 * and the footer link columns were hardcoded HTML inside the theme template
 * parts `hostinger-ai-theme//header` and `//footer`. Changing one link meant
 * asking an AI to rewrite HTML over REST. The owner now edits them at
 * Pages → Menu & footer links: add, rename, pick a page, drag to reorder,
 * group under dropdowns / footer columns.
 *
 * How it renders:
 *  - The links live in option `tdt_site_links` (seeded below from the live
 *    markup of 14 Sep 2026, so the first render is identical to before).
 *  - The template parts keep their static HTML, wrapped in marker comments:
 *      <!-- tdt-links:desktop --> … <!-- /tdt-links:desktop -->
 *      <!-- tdt-links:mobile -->  … <!-- /tdt-links:mobile -->
 *      <!-- tdt-links:footer -->  … <!-- /tdt-links:footer -->
 *    A `render_block` filter on core/html swaps each marked region for markup
 *    built from the option. If this snippet is ever switched off, the static
 *    HTML between the markers still renders — the site never shows a broken
 *    or empty header, just the links as they were on the day of the seed.
 *  - Rendered regions start with <!-- tdt-site-links --> so you can tell the
 *    live path from the fallback in View Source.
 *
 * The desktop bar and the phone drawer are deliberately separate lists: the
 * drawer groups things differently ("Read" / "More", Deals and About only on
 * phones). Keep the element classes and ids as they are — snippet 333's CSS
 * and dropdown/accordion JS key on them (ids come from each group's `key`).
 *
 * Admin-only `GET /wp-json/tdt/v1/site-links/preview` returns the three
 * rendered regions, for verification without a browser.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_SL_OPTION' ) ) { define( 'TDT_SL_OPTION', 'tdt_site_links' ); }
if ( ! defined( 'TDT_SL_PREV' ) ) { define( 'TDT_SL_PREV', 'tdt_site_links_prev' ); }
if ( ! defined( 'TDT_SL_PAGE' ) ) { define( 'TDT_SL_PAGE', 'tdt-site-links' ); }

function tdt_sl_seed() {
	$json = <<<'TDTSEED'
{"v":1,"desktop":[{"type":"link","label":"All Tools","url":"/tools/"},{"type":"link","label":"Prompts","url":"/prompts/"},{"type":"group","label":"Browse","key":"disciplines","wide":false,"children":[{"type":"link","label":"Digital Product Design","url":"/discipline/digital-product-design/"},{"type":"link","label":"Design Systems & UI Kits","url":"/discipline/design-systems-ui-kits/"},{"type":"link","label":"Web Builders & No-Code","url":"/discipline/web-builders-no-code/"},{"type":"link","label":"AI & Vibe Coding","url":"/discipline/ai-vibe-coding/"},{"type":"link","label":"Graphic Design","url":"/discipline/graphic-design/"},{"type":"link","label":"Physical Product Design","url":"/discipline/physical-product-design/"},{"type":"link","label":"Architecture","url":"/discipline/architecture/"},{"type":"heading","label":"Across disciplines"},{"type":"link","label":"Cross-Discipline","url":"/discipline/cross-discipline-workflow/"},{"type":"link","label":"Learning & Certification","url":"/discipline/learning-certification/"},{"type":"heading","label":"More ways to browse"},{"type":"link","label":"Open source","url":"/open-source/"},{"type":"link","label":"No sign-up needed","url":"/no-signup/"},{"type":"link","label":"Alternatives","url":"/alternatives/"},{"type":"link","label":"AI models","url":"/ai-models/"},{"type":"link","label":"A–Z index","url":"/all-tools/"}]},{"type":"group","label":"Free Tools","key":"freetools","wide":true,"children":[{"type":"heading","label":"Free in your browser · no sign-up"},{"type":"link","label":"Colour palette generator","url":"/color-palette-generator/"},{"type":"link","label":"Colour contrast checker","url":"/color-contrast-checker/"},{"type":"link","label":"CSS gradient generator","url":"/css-gradient-generator/"},{"type":"link","label":"Image compressor","url":"/image-compressor/"},{"type":"link","label":"Logo Maker","url":"/logo-maker/"},{"type":"link","label":"Favicon generator","url":"/favicon-generator/"},{"type":"link","label":"Icon Maker","url":"/icon-maker/"},{"type":"link","label":"OG image maker","url":"/og-image-maker/"}]},{"type":"group","label":"Discover","key":"discover","wide":false,"children":[{"type":"link","label":"Inspiration","url":"/inspiration/"},{"type":"link","label":"Blog","url":"/blog/"},{"type":"link","label":"Jobs","url":"/jobs/"},{"type":"link","label":"Deals","url":"/deals/"}]},{"type":"group","label":"Submit","key":"submit","wide":false,"children":[{"type":"heading","label":"Share with the community"},{"type":"link","label":"A tool","url":"/submit-tool/"},{"type":"link","label":"An AI prompt","url":"/submit-prompt/"},{"type":"link","label":"An image for Inspiration","url":"/submit-trend/"},{"type":"heading","label":"Your listing"},{"type":"link","label":"Sign in / manage listing","url":"/manage-listing/"}]},{"type":"button","label":"Newsletter","url":"/newsletter/"}],"mobile":[{"type":"link","label":"All Tools","url":"/tools/"},{"type":"link","label":"Prompts","url":"/prompts/"},{"type":"group","label":"Browse","key":"browse","children":[{"type":"heading","label":"Browse by discipline"},{"type":"link","label":"Digital Product Design","url":"/discipline/digital-product-design/"},{"type":"link","label":"Design Systems & UI Kits","url":"/discipline/design-systems-ui-kits/"},{"type":"link","label":"Web Builders & No-Code","url":"/discipline/web-builders-no-code/"},{"type":"link","label":"AI & Vibe Coding","url":"/discipline/ai-vibe-coding/"},{"type":"link","label":"Graphic Design","url":"/discipline/graphic-design/"},{"type":"link","label":"Physical Product Design","url":"/discipline/physical-product-design/"},{"type":"link","label":"Architecture","url":"/discipline/architecture/"},{"type":"heading","label":"Across disciplines"},{"type":"link","label":"Cross-Discipline","url":"/discipline/cross-discipline-workflow/"},{"type":"link","label":"Learning & Certification","url":"/discipline/learning-certification/"},{"type":"heading","label":"More ways to browse"},{"type":"link","label":"Open source","url":"/open-source/"},{"type":"link","label":"No sign-up needed","url":"/no-signup/"},{"type":"link","label":"Alternatives","url":"/alternatives/"},{"type":"link","label":"AI models","url":"/ai-models/"},{"type":"link","label":"A–Z index","url":"/all-tools/"}]},{"type":"group","label":"Free Tools","key":"built","children":[{"type":"heading","label":"Free in your browser · no sign-up"},{"type":"link","label":"Colour palette generator","url":"/color-palette-generator/"},{"type":"link","label":"Colour contrast checker","url":"/color-contrast-checker/"},{"type":"link","label":"CSS gradient generator","url":"/css-gradient-generator/"},{"type":"link","label":"Image compressor","url":"/image-compressor/"},{"type":"link","label":"Logo Maker","url":"/logo-maker/"},{"type":"link","label":"Favicon generator","url":"/favicon-generator/"},{"type":"link","label":"Icon Maker","url":"/icon-maker/"},{"type":"link","label":"OG image maker","url":"/og-image-maker/"}]},{"type":"heading","label":"Discover"},{"type":"link","label":"Inspiration","url":"/inspiration/"},{"type":"link","label":"Blog","url":"/blog/"},{"type":"link","label":"Jobs","url":"/jobs/"},{"type":"link","label":"Deals","url":"/deals/"},{"type":"heading","label":"Contribute"},{"type":"link","label":"Submit a tool","url":"/submit-tool/"},{"type":"link","label":"Submit a prompt","url":"/submit-prompt/"},{"type":"link","label":"Submit to Inspiration","url":"/submit-trend/"},{"type":"link","label":"Sign in / manage listing","url":"/manage-listing/"},{"type":"button","label":"Newsletter","url":"/newsletter/"},{"type":"heading","label":"Company"},{"type":"link","label":"About","url":"/about/"},{"type":"link","label":"Contact","url":"/contact/"},{"type":"link","label":"Advertise","url":"/advertise/"}],"footer":{"brand":"the design tools","blurb":"A hand-curated directory of design tools for product designers, graphic designers, industrial designers, architects, and creative directors. Every listing states its real drawbacks, not just its strengths.","columns":[{"type":"group","label":"Browse by discipline","children":[{"type":"link","label":"Digital Product Design","url":"/discipline/digital-product-design/"},{"type":"link","label":"Graphic Design","url":"/discipline/graphic-design/"},{"type":"link","label":"Physical Product Design","url":"/discipline/physical-product-design/"},{"type":"link","label":"Architecture","url":"/discipline/architecture/"},{"type":"link","label":"AI & Vibe Coding","url":"/discipline/ai-vibe-coding/"},{"type":"link","label":"Web Builders & No-Code","url":"/discipline/web-builders-no-code/"},{"type":"link","label":"Design Systems & UI Kits","url":"/discipline/design-systems-ui-kits/"},{"type":"link","label":"Learning & Certification","url":"/discipline/learning-certification/"},{"type":"link","label":"Cross-Discipline","url":"/discipline/cross-discipline-workflow/"}]},{"type":"group","label":"The directory","children":[{"type":"link","label":"Browse all tools","url":"/tools/"},{"type":"link","label":"Design & creative jobs","url":"/jobs/"},{"type":"link","label":"Browse AI prompts","url":"/prompts/"},{"type":"link","label":"Full A–Z index","url":"/all-tools/"},{"type":"link","label":"Open source alternatives","url":"/open-source/"},{"type":"link","label":"Alternatives guides","url":"/alternatives/"},{"type":"link","label":"No sign-up needed","url":"/no-signup/"},{"type":"link","label":"AI models","url":"/ai-models/"},{"type":"link","label":"Inspiration","url":"/inspiration/"},{"type":"link","label":"Deals & discounts","url":"/deals/"},{"type":"link","label":"Blog","url":"/blog/"}]},{"type":"group","label":"Free tools","children":[{"type":"link","label":"Colour palette generator","url":"/color-palette-generator/"},{"type":"link","label":"Colour contrast checker","url":"/color-contrast-checker/"},{"type":"link","label":"CSS gradient generator","url":"/css-gradient-generator/"},{"type":"link","label":"Image compressor","url":"/image-compressor/"},{"type":"link","label":"Logo maker","url":"/logo-maker/"},{"type":"link","label":"Favicon generator","url":"/favicon-generator/"},{"type":"link","label":"Icon maker","url":"/icon-maker/"},{"type":"link","label":"OG image maker","url":"/og-image-maker/"},{"type":"link","label":"In House Tools","url":"/free-tools/"}]},{"type":"group","label":"Submit something","children":[{"type":"link","label":"Submit a tool","url":"/submit-tool/"},{"type":"link","label":"Submit a prompt","url":"/submit-prompt/"},{"type":"link","label":"Submit to Inspiration","url":"/submit-trend/"},{"type":"link","label":"Advertise with us","url":"/advertise/"},{"type":"heading","label":"About"},{"type":"link","label":"About this directory","url":"/about/"},{"type":"link","label":"Editorial policy","url":"/editorial-policy/"},{"type":"link","label":"Newsletter","url":"/newsletter/"},{"type":"link","label":"Contact us","url":"/contact/"},{"type":"link","label":"Sign in / manage your listing","url":"/manage-listing/"}]}],"bottom_text":"© 2026 The Design Tools · Some links are affiliate or sponsored links.","bottom_links":[{"type":"link","label":"Advertise","url":"/advertise/"},{"type":"link","label":"Privacy Policy","url":"/privacy-policy/"},{"type":"link","label":"Terms of Service","url":"/terms/"},{"type":"cookie","label":"Privacy and cookie settings"}],"ai_label":"For AI agents:","ai_links":[{"type":"link","label":"llms.txt","url":"/llms.txt"},{"type":"link","label":"llms-full.txt","url":"/llms-full.txt"},{"type":"link","label":"index","url":"/index.md"},{"type":"link","label":"directories","url":"/directories.md"},{"type":"link","label":"product-review","url":"/product-review.md"},{"type":"link","label":"sponsor","url":"/sponsor.md"},{"type":"link","label":"about","url":"/about.md"},{"type":"link","label":"submit","url":"/submit.md"},{"type":"link","label":"free-tools","url":"/free-tools.md"}],"tm_text":"All product names, logos and brands are the property of their respective owners, and are used for identification purposes only. Their use does not imply affiliation with or endorsement by them."}}
TDTSEED;
	return json_decode( trim( $json ), true );
}

function tdt_sl_get() {
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) {
		$d = tdt_sl_seed();
	}
	/* Label normalization, done at render time (23 Nov 2026, UI/flow audit):
	   the free tool-submission path no longer exists — /submit-tool/ opens a
	   $1.99 Stripe checkout or says checkout is unavailable (414) — but the
	   saved nav still promised "Submit a tool (free)". A one-shot init
	   migration was tried first (flags v6/v7/v8 in this snippet's history)
	   and never fired: this snippet's code executes after init priority 20,
	   so add_action('init', …, 20) callbacks registered here never run.
	   Doing it here instead is guaranteed: the renderer calls this function
	   on every render. The walk mirrors the verified v8 logic; when a label
	   changes the stored config is written back once (idempotent — after the
	   first write there is nothing left to replace). */
	$walk = function ( $list ) use ( &$walk ) {
		foreach ( $list as $i => $it ) {
			if ( ! is_array( $it ) ) { continue; }
			if ( isset( $it['label'] ) && is_string( $it['label'] ) ) {
				$it['label'] = str_replace( 'Submit a tool (free)', 'Submit a tool ($1.99)', $it['label'] );
			}
			$list[ $i ] = $walk( $it );
		}
		return $list;
	};
	$fixed = $walk( $d );
	if ( wp_json_encode( $fixed ) !== wp_json_encode( $d ) ) {
		update_option( TDT_SL_OPTION, $fixed, true );
		$d = $fixed;
	}
	/* Suggest-a-tool footer link (14 Dec 2026, lead-gen): same render-time
	   pattern — insert once behind the v13 flag right after "Submit a tool"
	   in the footer column that carries it. Footer only, deliberately NOT
	   the header nav; PREV backup + purge like the migrations. */
	if ( ! get_option( 'tdt_site_links_migrated_v13' ) ) {
		$orig    = $d;
		$changed = false;
		foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
			$kids = (array) ( $col['children'] ?? array() );
			$urls = array();
			foreach ( $kids as $k ) { $urls[] = $k['url'] ?? ''; }
			if ( in_array( '/suggest-tool/', $urls, true ) ) { continue; }
			foreach ( $kids as $i => $k ) {
				if ( '/submit-tool/' === ( $k['url'] ?? '' ) ) {
					array_splice( $kids, $i + 1, 0, array( array( 'type' => 'link', 'label' => 'Suggest a tool', 'url' => '/suggest-tool/' ) ) );
					$d['footer']['columns'][ $ci ]['children'] = $kids;
					$changed = true;
					break;
				}
			}
		}
		update_option( 'tdt_site_links_migrated_v13', time(), false );
		if ( $changed ) {
			update_option( TDT_SL_PREV, $orig, false );
			update_option( TDT_SL_OPTION, $d, true );
			if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
		}
	}
	return $d;
}

/* Seed once so the option exists (autoloaded: it is read on every page). */
add_action( 'init', function () {
	if ( false === get_option( TDT_SL_OPTION ) ) {
		add_option( TDT_SL_OPTION, tdt_sl_seed(), '', true );
	}
} );

/* One-time migration (18 Sep 2026): the "Built by Us" submenu and the footer
   "Utilities we built" column were missing the Icon Maker, Freelance Rate
   Calculator and Parametric Vase Maker pages (plus AI text detector in the
   footer), and the "For AI agents" footer row did not link the new
   /free-tools.md briefing. The seed above only runs when the option does not
   exist yet, so live sites keep the old lists without this. Idempotent: runs
   once behind the TDT_SL_MIGRATED_2 flag, inserts before the "See all" /
   "All browser tools" link, then purges the page cache once. */
if ( ! defined( 'TDT_SL_MIGRATED_2' ) ) { define( 'TDT_SL_MIGRATED_2', 'tdt_site_links_migrated_v2' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_2 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$changed = false;
	$add = function ( &$kids, $items ) use ( &$changed ) {
		$urls = array();
		foreach ( (array) $kids as $k ) { $urls[] = $k['url'] ?? ''; }
		$missing = array();
		foreach ( $items as $it ) {
			if ( ! in_array( $it['url'], $urls, true ) ) { $missing[] = $it; }
		}
		if ( ! $missing ) { return; }
		$at = count( $kids );
		foreach ( $kids as $i => $k ) {
			if ( '/free-tools/' === ( $k['url'] ?? '' ) ) { $at = $i; break; }
		}
		array_splice( $kids, $at, 0, $missing );
		$changed = true;
	};
	$nav_items = array(
		array( 'type' => 'link', 'label' => 'Icon Maker', 'url' => '/icon-maker/' ),
		array( 'type' => 'link', 'label' => 'Freelance Rate Calculator', 'url' => '/freelance-rate-calculator/' ),
		array( 'type' => 'link', 'label' => 'Parametric Vase Maker', 'url' => '/parametric-vase-maker/' ),
		array( 'type' => 'link', 'label' => 'Parametric guitar pick maker', 'url' => '/guitar-pick-maker/' ),
	);
	$footer_items = array(
		array( 'type' => 'link', 'label' => 'AI text detector', 'url' => '/ai-text-detector/' ),
		array( 'type' => 'link', 'label' => 'Icon maker', 'url' => '/icon-maker/' ),
		array( 'type' => 'link', 'label' => 'Freelance rate calculator', 'url' => '/freelance-rate-calculator/' ),
		array( 'type' => 'link', 'label' => 'Parametric vase maker', 'url' => '/parametric-vase-maker/' ),
		array( 'type' => 'link', 'label' => 'Parametric guitar pick maker', 'url' => '/guitar-pick-maker/' ),
	);
	foreach ( (array) ( $d['desktop'] ?? array() ) as $gi => $g ) {
		if ( 'group' === ( $g['type'] ?? '' ) && 'freetools' === ( $g['key'] ?? '' ) ) {
			$kids = $g['children'] ?? array();
			$add( $kids, $nav_items );
			$d['desktop'][ $gi ]['children'] = $kids;
		}
	}
	foreach ( (array) ( $d['mobile'] ?? array() ) as $gi => $g ) {
		if ( 'group' === ( $g['type'] ?? '' ) && 'built' === ( $g['key'] ?? '' ) ) {
			$kids = $g['children'] ?? array();
			$add( $kids, $nav_items );
			$d['mobile'][ $gi ]['children'] = $kids;
		}
	}
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		if ( 'Utilities we built' === ( $col['label'] ?? '' ) ) {
			$kids = $col['children'] ?? array();
			$add( $kids, $footer_items );
			$d['footer']['columns'][ $ci ]['children'] = $kids;
		}
	}
	$ai_urls = array();
	foreach ( (array) ( $d['footer']['ai_links'] ?? array() ) as $l ) { $ai_urls[] = $l['url'] ?? ''; }
	if ( ! in_array( '/free-tools.md', $ai_urls, true ) ) {
		$d['footer']['ai_links'][] = array( 'type' => 'link', 'label' => 'free-tools', 'url' => '/free-tools.md' );
		$changed = true;
	}
	update_option( TDT_SL_MIGRATED_2, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 20 );

/* One-time simplification (19 Sep 2026, IA pass): the header had 9 top-level
   items plus search/CTA and the footer utilities column listed all 15 tools,
   which crowded the pill nav on tablets and made the footer very tall.
   - Desktop: Inspiration/Blog/Jobs fold into a new "Discover" dropdown;
     standalone "Sign in" moves inside "Submit" as "Sign in / manage listing";
     "Built by Us" becomes "Free Tools" with the 7 most-used utilities plus
     an "All free tools" hub link (the other 8 live on /free-tools/).
   - Mobile: same trimmed Free Tools group; flat links regrouped under
     Discover / Contribute / Company headings; Contact + Advertise added so
     the drawer matches the footer.
   - Footer: "Utilities we built" becomes "Free tools" with the same 7 plus
     "All browser tools". Discipline/directory/company columns untouched, so
     every URL stays reachable and SEO sitewide links are preserved.
   Idempotent: runs once behind the TDT_SL_MIGRATED_3 flag, backs the current
   value up to TDT_SL_PREV (Undo my last save still works), then purges. */
if ( ! defined( 'TDT_SL_MIGRATED_3' ) ) { define( 'TDT_SL_MIGRATED_3', 'tdt_site_links_migrated_v3' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_3 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	update_option( TDT_SL_PREV, $d, false );
	$free7 = array(
		array( 'type' => 'link', 'label' => 'Colour palette generator', 'url' => '/color-palette-generator/' ),
		array( 'type' => 'link', 'label' => 'Colour contrast checker', 'url' => '/color-contrast-checker/' ),
		array( 'type' => 'link', 'label' => 'CSS gradient generator', 'url' => '/css-gradient-generator/' ),
		array( 'type' => 'link', 'label' => 'Image compressor', 'url' => '/image-compressor/' ),
		array( 'type' => 'link', 'label' => 'Logo Maker', 'url' => '/logo-maker/' ),
		array( 'type' => 'link', 'label' => 'Favicon generator', 'url' => '/favicon-generator/' ),
		array( 'type' => 'link', 'label' => 'Icon Maker', 'url' => '/icon-maker/' ),
	);
	$free_hub = array( 'type' => 'link', 'label' => 'All free tools →', 'url' => '/free-tools/' );
	$find = function ( $items, $key ) {
		foreach ( (array) $items as $it ) {
			if ( 'group' === ( $it['type'] ?? '' ) && $key === ( $it['key'] ?? '' ) ) { return $it; }
		}
		return null;
	};
	$browse = $find( $d['desktop'] ?? array(), 'disciplines' );
	$submit = $find( $d['desktop'] ?? array(), 'submit' );
	$news = null;
	foreach ( (array) ( $d['desktop'] ?? array() ) as $it ) {
		if ( 'button' === ( $it['type'] ?? '' ) ) { $news = $it; break; }
	}
	if ( ! $browse || ! $submit || ! $news ) { update_option( TDT_SL_MIGRATED_3, time(), false ); return; }
	$freetools = array(
		'type' => 'group', 'label' => 'Free Tools', 'key' => 'freetools', 'wide' => true,
		'children' => array_merge(
			array( array( 'type' => 'heading', 'label' => 'Free in your browser · no sign-up' ) ),
			$free7, array( $free_hub )
		),
	);
	$discover = array(
		'type' => 'group', 'label' => 'Discover', 'key' => 'discover',
		'children' => array(
			array( 'type' => 'link', 'label' => 'Inspiration', 'url' => '/inspiration/' ),
			array( 'type' => 'link', 'label' => 'Blog', 'url' => '/blog/' ),
			array( 'type' => 'link', 'label' => 'Jobs', 'url' => '/jobs/' ),
			array( 'type' => 'link', 'label' => 'Deals', 'url' => '/deals/' ),
		),
	);
	$submit2 = array(
		'type' => 'group', 'label' => 'Submit', 'key' => 'submit',
		'children' => array(
			array( 'type' => 'heading', 'label' => 'Share with the community' ),
			array( 'type' => 'link', 'label' => 'A tool', 'url' => '/submit-tool/' ),
			array( 'type' => 'link', 'label' => 'An AI prompt', 'url' => '/submit-prompt/' ),
			array( 'type' => 'link', 'label' => 'An image for Inspiration', 'url' => '/submit-trend/' ),
			array( 'type' => 'heading', 'label' => 'Your listing' ),
			array( 'type' => 'link', 'label' => 'Sign in / manage listing', 'url' => '/manage-listing/' ),
		),
	);
	$d['desktop'] = array(
		array( 'type' => 'link', 'label' => 'All Tools', 'url' => '/tools/' ),
		array( 'type' => 'link', 'label' => 'Prompts', 'url' => '/prompts/' ),
		$browse, $freetools, $discover, $submit2, $news,
	);
	$m_browse = $find( $d['mobile'] ?? array(), 'browse' );
	$m_news = null;
	foreach ( (array) ( $d['mobile'] ?? array() ) as $it ) {
		if ( 'button' === ( $it['type'] ?? '' ) ) { $m_news = $it; break; }
	}
	if ( $m_browse && $m_news ) {
		$m_free = array(
			'type' => 'group', 'label' => 'Free Tools', 'key' => 'built',
			'children' => array_merge(
				array( array( 'type' => 'heading', 'label' => 'Free in your browser · no sign-up' ) ),
				$free7, array( $free_hub )
			),
		);
		$d['mobile'] = array(
			array( 'type' => 'link', 'label' => 'All Tools', 'url' => '/tools/' ),
			array( 'type' => 'link', 'label' => 'Prompts', 'url' => '/prompts/' ),
			$m_browse, $m_free,
			array( 'type' => 'heading', 'label' => 'Discover' ),
			array( 'type' => 'link', 'label' => 'Inspiration', 'url' => '/inspiration/' ),
			array( 'type' => 'link', 'label' => 'Blog', 'url' => '/blog/' ),
			array( 'type' => 'link', 'label' => 'Jobs', 'url' => '/jobs/' ),
			array( 'type' => 'link', 'label' => 'Deals', 'url' => '/deals/' ),
			array( 'type' => 'heading', 'label' => 'Contribute' ),
			array( 'type' => 'link', 'label' => 'Submit a tool', 'url' => '/submit-tool/' ),
			array( 'type' => 'link', 'label' => 'Submit a prompt', 'url' => '/submit-prompt/' ),
			array( 'type' => 'link', 'label' => 'Submit to Inspiration', 'url' => '/submit-trend/' ),
			array( 'type' => 'link', 'label' => 'Sign in / manage listing', 'url' => '/manage-listing/' ),
			$m_news,
			array( 'type' => 'heading', 'label' => 'Company' ),
			array( 'type' => 'link', 'label' => 'About', 'url' => '/about/' ),
			array( 'type' => 'link', 'label' => 'Contact', 'url' => '/contact/' ),
			array( 'type' => 'link', 'label' => 'Advertise', 'url' => '/advertise/' ),
		);
	}
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		if ( 'Utilities we built' === ( $col['label'] ?? '' ) || 'Free tools' === ( $col['label'] ?? '' ) ) {
			$kids = array();
			foreach ( $free7 as $f ) {
				$lbl = $f['label'];
				if ( 'Logo Maker' === $lbl ) { $lbl = 'Logo maker'; }
				if ( 'Icon Maker' === $lbl ) { $lbl = 'Icon maker'; }
				$kids[] = array( 'type' => 'link', 'label' => $lbl, 'url' => $f['url'] );
			}
			$kids[] = array( 'type' => 'link', 'label' => 'All browser tools', 'url' => '/free-tools/' );
			$d['footer']['columns'][ $ci ]['label'] = 'Free tools';
			$d['footer']['columns'][ $ci ]['children'] = $kids;
		}
	}
	update_option( TDT_SL_OPTION, $d, true );
	update_option( TDT_SL_MIGRATED_3, time(), false );
	if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
}, 20 );

/* The 23 Nov 2026 "(free)" label fix was first written here as init
   migrations v6/v7/v8 (see git history of this file). None of them ever
   ran: this snippet executes after init priority 20, so callbacks
   registered on init at priority 20 are never reached. The fix now lives
   in tdt_sl_get() above, which runs on every render. */


/* One-time tidy (19 Sep 2026): Icon Maker and Logo Maker are one family (the
   Logo Maker is the Icon Maker plus text layers) but sat apart in every tools
   list, split by Favicon generator, and in Title Case beside sentence-case
   neighbours. In every group or footer column that lists /icon-maker/, the
   icon / logo / favicon links are regrouped in that order at the position of
   the first of them, and the three "maker" labels become sentence case.
   Idempotent: runs once behind the TDT_SL_MIGRATED_4 flag, backs the current
   value up to TDT_SL_PREV (Undo my last save still works), then purges. */
if ( ! defined( 'TDT_SL_MIGRATED_4' ) ) { define( 'TDT_SL_MIGRATED_4', 'tdt_site_links_migrated_v4' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_4 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$family = array( '/icon-maker/', '/logo-maker/', '/favicon-generator/' );
	$labels = array(
		'/icon-maker/'            => 'Icon maker',
		'/logo-maker/'            => 'Logo maker',
		'/parametric-vase-maker/' => 'Parametric vase maker',
	);
	$changed = false;
	$tidy = function ( $kids ) use ( $family, $labels, &$changed ) {
		$urls = array();
		foreach ( (array) $kids as $k ) { $urls[] = $k['url'] ?? ''; }
		if ( ! in_array( '/icon-maker/', $urls, true ) ) { return $kids; }
		$at = null;
		$pulled = array();
		$rest = array();
		foreach ( $kids as $k ) {
			$u = $k['url'] ?? '';
			if ( in_array( $u, $family, true ) ) {
				if ( null === $at ) { $at = count( $rest ); }
				$pulled[ $u ] = $k;
			} else {
				$rest[] = $k;
			}
		}
		$group = array();
		foreach ( $family as $u ) {
			if ( isset( $pulled[ $u ] ) ) { $group[] = $pulled[ $u ]; }
		}
		array_splice( $rest, $at, 0, $group );
		foreach ( $rest as $i => $k ) {
			$u = $k['url'] ?? '';
			if ( isset( $labels[ $u ] ) ) { $rest[ $i ]['label'] = $labels[ $u ]; }
		}
		if ( $rest !== $kids ) { $changed = true; }
		return $rest;
	};
	foreach ( array( 'desktop', 'mobile' ) as $region ) {
		foreach ( (array) ( $d[ $region ] ?? array() ) as $gi => $g ) {
			if ( 'group' === ( $g['type'] ?? '' ) ) {
				$d[ $region ][ $gi ]['children'] = $tidy( $g['children'] ?? array() );
			}
		}
	}
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		$d['footer']['columns'][ $ci ]['children'] = $tidy( $col['children'] ?? array() );
	}
	update_option( TDT_SL_MIGRATED_4, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_PREV, get_option( TDT_SL_OPTION ), false );
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 20 );

/* One-time addition (20 Sep 2026): the OG Image Maker shipped after the v3
   menu curation, so it sits on /free-tools/ but is missing from the header
   "Free Tools" menu (desktop + mobile drawer) and the footer "Free tools"
   column. Inserts it directly before the free-tools hub link in all three
   places. Idempotent: runs once behind the TDT_SL_MIGRATED_5 flag, backs the
   current value up to TDT_SL_PREV (Undo my last save still works), then
   purges. */
if ( ! defined( 'TDT_SL_MIGRATED_5' ) ) { define( 'TDT_SL_MIGRATED_5', 'tdt_site_links_migrated_v5' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_5 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$changed = false;
	$add = function ( &$kids, $items ) use ( &$changed ) {
		$urls = array();
		foreach ( (array) $kids as $k ) { $urls[] = $k['url'] ?? ''; }
		$missing = array();
		foreach ( $items as $it ) {
			if ( ! in_array( $it['url'], $urls, true ) ) { $missing[] = $it; }
		}
		if ( ! $missing ) { return; }
		$at = count( $kids );
		foreach ( $kids as $i => $k ) {
			if ( '/free-tools/' === ( $k['url'] ?? '' ) ) { $at = $i; break; }
		}
		array_splice( $kids, $at, 0, $missing );
		$changed = true;
	};
	$og = array( array( 'type' => 'link', 'label' => 'OG image maker', 'url' => '/og-image-maker/' ) );
	foreach ( (array) ( $d['desktop'] ?? array() ) as $gi => $g ) {
		if ( 'group' === ( $g['type'] ?? '' ) && 'freetools' === ( $g['key'] ?? '' ) ) {
			$kids = $g['children'] ?? array();
			$add( $kids, $og );
			$d['desktop'][ $gi ]['children'] = $kids;
		}
	}
	foreach ( (array) ( $d['mobile'] ?? array() ) as $gi => $g ) {
		if ( 'group' === ( $g['type'] ?? '' ) && 'built' === ( $g['key'] ?? '' ) ) {
			$kids = $g['children'] ?? array();
			$add( $kids, $og );
			$d['mobile'][ $gi ]['children'] = $kids;
		}
	}
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		if ( 'Utilities we built' === ( $col['label'] ?? '' ) || 'Free tools' === ( $col['label'] ?? '' ) ) {
			$kids = $col['children'] ?? array();
			$add( $kids, $og );
			$d['footer']['columns'][ $ci ]['children'] = $kids;
		}
	}
	update_option( TDT_SL_MIGRATED_5, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_PREV, get_option( TDT_SL_OPTION ), false );
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 20 );

/* One-time addition (22 Sep 2026): the Parametric Guitar Pick Maker shipped
   after the v3 menu curation, so it sits on /free-tools/ but is missing from
   the header "Free Tools" menu (desktop + mobile drawer) and the footer
   "Free tools" column. Inserts it directly before the free-tools hub link in
   all three places. Idempotent: runs once behind the TDT_SL_MIGRATED_6 flag,
   backs the current value up to TDT_SL_PREV (Undo my last save still works),
   then purges. */
if ( ! defined( 'TDT_SL_MIGRATED_6' ) ) { define( 'TDT_SL_MIGRATED_6', 'tdt_site_links_migrated_v6' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_6 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$changed = false;
	$add = function ( &$kids, $items ) use ( &$changed ) {
		$urls = array();
		foreach ( (array) $kids as $k ) { $urls[] = $k['url'] ?? ''; }
		$missing = array();
		foreach ( $items as $it ) {
			if ( ! in_array( $it['url'], $urls, true ) ) { $missing[] = $it; }
		}
		if ( ! $missing ) { return; }
		$at = count( $kids );
		foreach ( $kids as $i => $k ) {
			if ( '/free-tools/' === ( $k['url'] ?? '' ) ) { $at = $i; break; }
		}
		array_splice( $kids, $at, 0, $missing );
		$changed = true;
	};
	$pick = array( array( 'type' => 'link', 'label' => 'Parametric guitar pick maker', 'url' => '/guitar-pick-maker/' ) );
	foreach ( (array) ( $d['desktop'] ?? array() ) as $gi => $g ) {
		if ( 'group' === ( $g['type'] ?? '' ) && 'freetools' === ( $g['key'] ?? '' ) ) {
			$kids = $g['children'] ?? array();
			$add( $kids, $pick );
			$d['desktop'][ $gi ]['children'] = $kids;
		}
	}
	foreach ( (array) ( $d['mobile'] ?? array() ) as $gi => $g ) {
		if ( 'group' === ( $g['type'] ?? '' ) && 'built' === ( $g['key'] ?? '' ) ) {
			$kids = $g['children'] ?? array();
			$add( $kids, $pick );
			$d['mobile'][ $gi ]['children'] = $kids;
		}
	}
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		if ( 'Utilities we built' === ( $col['label'] ?? '' ) || 'Free tools' === ( $col['label'] ?? '' ) ) {
			$kids = $col['children'] ?? array();
			$add( $kids, $pick );
			$d['footer']['columns'][ $ci ]['children'] = $kids;
		}
	}
	update_option( TDT_SL_MIGRATED_6, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_PREV, get_option( TDT_SL_OPTION ), false );
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 20 );


/* One-time menu restructure (26 Sep 2026, after a phone usability test).
   The phone drawer had grown to 26 rows + 5 grey headings (1,348px with every
   section closed, almost two screens) mixing two patterns: two fold-open
   sections, then flat lists under headings. "Sign in" sat under "Contribute",
   maker/business links were split across "Contribute" and "Company", and the
   loudest thing in the drawer was the Dark mode row.
   New drawer: 4 big shortcuts (the four things most visits are for) + 5
   fold-open sections + Sign in + Newsletter — it fits one phone screen.
   Desktop: Launch Week becomes a top-level link, Prompts moves into Discover
   (it was the only top-level link to a single content type), "Submit" becomes
   "For makers" with the account link in it, the duplicate "In house tools"
   heading goes. Children of the discipline and free-tool lists are carried
   over from the live option, so edits made in the screen are kept.
   Idempotent: runs once behind TDT_SL_MIGRATED_7, backs the current value up
   to TDT_SL_PREV ("Undo my last save" puts the old menu back), then purges. */
if ( ! defined( 'TDT_SL_MIGRATED_7' ) ) { define( 'TDT_SL_MIGRATED_7', 'tdt_site_links_migrated_v7' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_7 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$find = function ( $items, $key ) {
		foreach ( (array) $items as $it ) {
			if ( 'group' === ( $it['type'] ?? '' ) && $key === ( $it['key'] ?? '' ) ) { return $it; }
		}
		return null;
	};
	$L = function ( $label, $url ) { return array( 'type' => 'link', 'label' => $label, 'url' => $url ); };
	$H = function ( $label ) { return array( 'type' => 'heading', 'label' => $label ); };
	$T = function ( $label, $url ) { return array( 'type' => 'tile', 'label' => $label, 'url' => $url ); };
	$G = function ( $label, $key, $kids, $wide = false ) {
		$g = array( 'type' => 'group', 'label' => $label, 'key' => $key, 'children' => $kids );
		if ( $wide ) { $g['wide'] = true; }
		return $g;
	};

	$d_browse = $find( $d['desktop'] ?? array(), 'disciplines' );
	$d_free   = $find( $d['desktop'] ?? array(), 'freetools' );
	$m_browse = $find( $d['mobile'] ?? array(), 'browse' );
	$m_free   = $find( $d['mobile'] ?? array(), 'built' );
	if ( ! $d_browse || ! $d_free || ! $m_browse || ! $m_free ) { update_option( TDT_SL_MIGRATED_7, time(), false ); return; }
	update_option( TDT_SL_PREV, $d, false );

	// Same name on computers and phones. "In house tools" is our word, not a visitor's.
	$d_free['label'] = 'Free Tools';
	$d_free['children'] = array_values( array_filter( $d_free['children'], function ( $c ) {
		return ! ( 'heading' === $c['type'] && 'in house tools' === strtolower( trim( $c['label'] ) ) );
	} ) );

	$d['desktop'] = array(
		$L( 'All Tools', '/tools/' ),
		$d_browse,
		$d_free,
		$L( 'Launch Week', '/launch-week/' ),
		$G( 'Discover', 'discover', array(
			$L( 'AI prompts', '/prompts/' ),
			$L( 'Inspiration', '/inspiration/' ),
			$L( 'Designers & agencies', '/designers/' ),
			$L( 'New tools this week', '/new-tools/' ),
			$L( 'Blog', '/blog/' ),
			$L( 'Jobs', '/jobs/' ),
			$L( 'Deals', '/deals/' ),
		) ),
		$G( 'For makers', 'submit', array(
			$H( 'Get listed' ),
			$L( 'Submit a tool ($1.99)', '/submit-tool/' ),
			$L( 'Book a Launch Week spot', '/launch-week/#join' ),
			$L( 'List your design studio', '/submit-designer/' ),
			$H( 'Grow' ),
			$L( 'For tool makers', '/for-makers/' ),
			$L( 'Advertise', '/advertise/' ),
			$H( 'Share with the community' ),
			$L( 'An AI prompt', '/submit-prompt/' ),
			$L( 'An image for Inspiration', '/submit-trend/' ),
			$H( 'Your account' ),
			$L( 'Sign in', '/account/' ),
		) ),
		array( 'type' => 'button', 'label' => 'Newsletter', 'url' => '/newsletter/' ),
	);

	$m_browse['label'] = 'Tools by discipline';
	$m_browse['children'] = array_values( array_filter( $m_browse['children'], function ( $c ) {
		return ! ( 'heading' === $c['type'] && 'browse by discipline' === strtolower( trim( $c['label'] ) ) );
	} ) );
	$m_free['label'] = 'Free browser tools';
	$m_free['children'] = array_values( array_filter( $m_free['children'], function ( $c ) {
		return 'heading' !== $c['type'];
	} ) );

	$d['mobile'] = array(
		$T( 'All tools', '/tools/' ),
		$T( 'Free tools', '/free-tools/' ),
		$T( 'Launch Week', '/launch-week/' ),
		$T( 'AI prompts', '/prompts/' ),
		$m_browse,
		$m_free,
		$G( 'Explore', 'discover', array(
			$L( 'Inspiration', '/inspiration/' ),
			$L( 'Designers & agencies', '/designers/' ),
			$L( 'New tools this week', '/new-tools/' ),
			$L( 'Blog', '/blog/' ),
			$L( 'Jobs', '/jobs/' ),
			$L( 'Deals', '/deals/' ),
		) ),
		$G( 'For makers & studios', 'makers', array(
			$L( 'Submit a tool ($1.99)', '/submit-tool/' ),
			$L( 'Book a Launch Week spot', '/launch-week/#join' ),
			$L( 'List your design studio', '/submit-designer/' ),
			$L( 'For tool makers', '/for-makers/' ),
			$L( 'Advertise', '/advertise/' ),
			$H( 'Share with the community' ),
			$L( 'Submit a prompt', '/submit-prompt/' ),
			$L( 'Submit to Inspiration', '/submit-trend/' ),
		) ),
		$G( 'About', 'about', array(
			$L( 'About this directory', '/about/' ),
			$L( 'How we review tools', '/editorial-policy/' ),
			$L( 'Contact', '/contact/' ),
		) ),
		$L( 'Sign in', '/account/' ),
		array( 'type' => 'button', 'label' => 'Newsletter', 'url' => '/newsletter/' ),
	);

	// Footer: Launch Week next to "Browse all tools".
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		$urls = wp_list_pluck( (array) $col['children'], 'url' );
		if ( in_array( '/tools/', $urls, true ) && ! in_array( '/launch-week/', $urls, true ) ) {
			$pos = array_search( '/tools/', $urls, true );
			array_splice( $d['footer']['columns'][ $ci ]['children'], $pos + 1, 0, array( $L( 'Launch Week', '/launch-week/' ) ) );
			break;
		}
	}

	update_option( TDT_SL_OPTION, $d, true );
	update_option( TDT_SL_MIGRATED_7, time(), false );
	if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
}, 21 );

/* One-time addition (1 Oct 2026): the AI Models hub gets its own top-level
   "AI Models" dropdown — it had been buried inside Browse → "More ways to
   browse", one link among five, for a section we are now making a flagship.
   The dropdown is organised the way a non-engineer thinks about it: by what
   you are making (text/image/speech/music/video), then by job (best AI for X,
   compare, price changes, submit). Compare is the highlighted link because
   comparison is the highest-intent action on the section.

   The group carries a self-expiring "New" badge (60 days) so the flag that
   drives clicks now does not become noise later. The old Browse entry is
   removed rather than duplicated — two nav routes to one page reads as an
   editing mistake.

   Idempotent behind TDT_SL_MIGRATED_8; backs the previous menu up to
   TDT_SL_PREV so "Undo my last save" still works; purges the page cache. */
if ( ! defined( 'TDT_SL_MIGRATED_8' ) ) { define( 'TDT_SL_MIGRATED_8', 'tdt_site_links_migrated_v8' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_8 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	update_option( TDT_SL_PREV, $d, false );

	$L = function ( $label, $url, $hi = false ) {
		$row = array( 'type' => 'link', 'label' => $label, 'url' => $url );
		if ( $hi ) { $row['hi'] = true; }
		return $row;
	};
	$H = function ( $label ) { return array( 'type' => 'heading', 'label' => $label ); };
	$badge_until = time() + 60 * DAY_IN_SECONDS;

	/* Desktop: a wide dropdown, same shape as Free Tools. */
	$ai_desktop = array(
		'type' => 'group', 'label' => 'AI Models', 'key' => 'aimodels', 'wide' => true,
		'badge' => 'New', 'badge_until' => $badge_until,
		'children' => array(
			$L( 'All models', '/ai-models/', true ),
			$H( 'Best AI for…' ),
			$L( 'Logo design', '/ai-models/best/best-for-logo-design/' ),
			$L( 'Voiceover & podcast', '/ai-models/best/best-for-voiceover/' ),
			$L( 'Product video', '/ai-models/best/best-for-product-video/' ),
			$H( 'Do more' ),
			$L( 'Pricing changes', '/ai-models/changelog/' ),
			$L( 'Submit an AI model', '/ai-models/submit/' ),
		),
	);

	/* Phone: one fold-open section, right after the four big shortcuts —
	   it is a destination, not a footnote, so it sits above the discipline
       list. Use cases collapse into the /ai-models/best/ hub here; the
       drawer has to fit one screen. */
	$ai_mobile = array(
		'type' => 'group', 'label' => 'AI Models', 'key' => 'aimodels',
		'badge' => 'New', 'badge_until' => $badge_until,
		'children' => array(
			$L( 'All models', '/ai-models/', true ),
			$L( 'Best AI for…', '/ai-models/best/' ),
			$L( 'Pricing changes', '/ai-models/changelog/' ),
			$L( 'Submit an AI model', '/ai-models/submit/' ),
		),
	);

	/* Drop the old Browse → "AI models" link wherever it appears (desktop
	   discipline group, phone discipline group), then insert the new group:
	   desktop after "Browse", phone after the four shortcut tiles. */
	$strip = function ( $items ) {
		return array_values( array_filter( (array) $items, function ( $c ) {
			return ! ( 'link' === ( $c['type'] ?? '' ) && '/ai-models/' === ( $c['url'] ?? '' ) );
		} ) );
	};
	$changed = false;

	foreach ( (array) ( $d['desktop'] ?? array() ) as $i => $it ) {
		if ( 'group' === ( $it['type'] ?? '' ) ) {
			$before = $it['children'] ?? array();
			$after  = $strip( $before );
			if ( $after !== $before ) { $d['desktop'][ $i ]['children'] = $after; $changed = true; }
		}
	}
	$has_desktop = false;
	foreach ( (array) ( $d['desktop'] ?? array() ) as $it ) {
		if ( 'group' === ( $it['type'] ?? '' ) && 'aimodels' === ( $it['key'] ?? '' ) ) { $has_desktop = true; }
	}
	if ( ! $has_desktop ) {
		$at = 1; // right after "All Tools", before "Browse" — maximum visibility
		foreach ( (array) ( $d['desktop'] ?? array() ) as $i => $it ) {
			if ( 'group' === ( $it['type'] ?? '' ) && 'disciplines' === ( $it['key'] ?? '' ) ) { $at = $i + 1; break; }
		}
		array_splice( $d['desktop'], $at, 0, array( $ai_desktop ) );
		$changed = true;
	}

	foreach ( (array) ( $d['mobile'] ?? array() ) as $i => $it ) {
		if ( 'group' === ( $it['type'] ?? '' ) ) {
			$before = $it['children'] ?? array();
			$after  = $strip( $before );
			if ( $after !== $before ) { $d['mobile'][ $i ]['children'] = $after; $changed = true; }
		}
	}
	$has_mobile = false;
	foreach ( (array) ( $d['mobile'] ?? array() ) as $it ) {
		if ( 'group' === ( $it['type'] ?? '' ) && 'aimodels' === ( $it['key'] ?? '' ) ) { $has_mobile = true; }
	}
	if ( ! $has_mobile ) {
		$at = 0; $tiles = 0;
		foreach ( (array) ( $d['mobile'] ?? array() ) as $i => $it ) {
			if ( 'tile' === ( $it['type'] ?? '' ) ) { $tiles = $i + 1; }
		}
		if ( $tiles ) { $at = $tiles; }
		array_splice( $d['mobile'], $at, 0, array( $ai_mobile ) );
		$changed = true;
	}

	update_option( TDT_SL_OPTION, $d, true );
	update_option( TDT_SL_MIGRATED_8, time(), false );
	if ( $changed && function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
}, 21 );

/* One-time relocation (2 Oct 2026): the /free-tools/ hub had four routes to
   it — the desktop "Free Tools" dropdown ("All free tools →"), the phone
   drawer shortcut tile ("Free tools"), the phone "Free browser tools"
   section ("All free tools →") and the footer column ("All browser tools").
   Owner decision: exactly one route, in the footer, and it is called
   "In House Tools".
   - Desktop + phone: every item whose url is /free-tools/ is dropped, at the
     top level and inside groups. The individual tool links in those groups
     are untouched — only the hub route goes. Tool URLs that merely sit under
     the path (e.g. /free-tools/qr-code-generator/) are not matched.
   - Footer: the hub link stays where it is and is renamed "In House Tools".
   Idempotent behind TDT_SL_MIGRATED_9; the current value is backed up to
   TDT_SL_PREV so "Undo my last save" still works; the page cache is purged. */
if ( ! defined( 'TDT_SL_MIGRATED_9' ) ) { define( 'TDT_SL_MIGRATED_9', 'tdt_site_links_migrated_v9' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_9 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$orig = $d;
	$changed = false;
	$HUB = '/free-tools/';

	/* Drops hub links/tiles from a list, recursing into nested groups. */
	$strip = function ( $items ) use ( $HUB, &$strip, &$changed ) {
		$out = array();
		foreach ( (array) $items as $it ) {
			if ( ! is_array( $it ) ) { continue; }
			$hit = in_array( $it['type'] ?? '', array( 'link', 'tile', 'button' ), true )
				&& $HUB === ( $it['url'] ?? '' );
			if ( $hit ) { $changed = true; continue; }
			if ( 'group' === ( $it['type'] ?? '' ) && isset( $it['children'] ) ) {
				$it['children'] = $strip( $it['children'] );
			}
			$out[] = $it;
		}
		return $out;
	};

	foreach ( array( 'desktop', 'mobile' ) as $region ) {
		$d[ $region ] = $strip( $d[ $region ] ?? array() );
	}

	/* Footer: keep the route, rename it. */
	foreach ( (array) ( $d['footer']['columns'] ?? array() ) as $ci => $col ) {
		foreach ( (array) ( $col['children'] ?? array() ) as $k => $it ) {
			if ( 'link' !== ( $it['type'] ?? '' ) || $HUB !== ( $it['url'] ?? '' ) ) { continue; }
			if ( 'In House Tools' !== ( $it['label'] ?? '' ) ) {
				$d['footer']['columns'][ $ci ]['children'][ $k ]['label'] = 'In House Tools';
				$changed = true;
			}
		}
	}

	update_option( TDT_SL_MIGRATED_9, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_PREV, $orig, false );
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 21 );


/* ---------------------------------------------- mobile tile row (v10)

   The mobile menu's tile row is a two-column grid. Migration 9 deliberately
   removed the /free-tools/ tile, which left the row with three cells — the
   third tile sits alone on its own line and reads as a layout bug. This adds
   an "AI Models" tile (a top-level section, /ai-models/) directly after the
   existing tile run, so the user's current order is untouched and the grid
   fills to 2x2.

   Insert-only, idempotent behind TDT_SL_MIGRATED_10: if a tile/link/button
   pointing at /ai-models/ already exists (e.g. re-added by hand in the
   visual editor) nothing is written. The previous value goes to TDT_SL_PREV
   so "Undo my last save" still works, and the page cache is purged. */
if ( ! defined( 'TDT_SL_MIGRATED_10' ) ) { define( 'TDT_SL_MIGRATED_10', 'tdt_site_links_migrated_v10' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_10 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$orig   = $d;
	$AI     = '/ai-models/';
	$mobile = is_array( $d['mobile'] ?? null ) ? $d['mobile'] : array();

	$has       = false;
	$last_tile = -1;
	foreach ( $mobile as $i => $it ) {
		if ( ! is_array( $it ) ) { continue; }
		$type = (string) ( $it['type'] ?? '' );
		if ( ! in_array( $type, array( 'tile', 'link', 'button' ), true ) ) { continue; }
		if ( $AI === ( $it['url'] ?? '' ) ) { $has = true; }
		if ( 'tile' === $type ) { $last_tile = $i; }
	}

	update_option( TDT_SL_MIGRATED_10, time(), false );
	if ( $has ) { return; }

	array_splice(
		$mobile,
		$last_tile + 1,
		0,
		array( array( 'type' => 'tile', 'label' => 'AI Models', 'url' => $AI ) )
	);
	$d['mobile'] = $mobile;
	update_option( TDT_SL_PREV, $orig, false );
	update_option( TDT_SL_OPTION, $d, true );
	if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
}, 22 );


/* ---------------------------------- AI Models nav consolidation (v11)

   /ai-models/compare/ and the five modality pages are gone: the hub's type
   chips and filters do that work now, and all six URLs 301 to the hub
   (snippet 143). The stored menu was written by v8 and still links to all
   six, so the header would advertise pages that only redirect. This drops
   them from every region and nested group, removes headings left with
   nothing under them, and makes sure the AI Models group opens with a link
   to the hub itself. Previous value -> TDT_SL_PREV ("Undo my last save"
   still works); the page cache is purged. */
if ( ! defined( 'TDT_SL_MIGRATED_11' ) ) { define( 'TDT_SL_MIGRATED_11', 'tdt_site_links_migrated_v11' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_11 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$orig    = $d;
	$changed = false;
	$HUB     = '/ai-models/';
	$gone    = array( '/ai-models/compare/', '/ai-models/text/', '/ai-models/image/', '/ai-models/speech/', '/ai-models/music/', '/ai-models/video/' );

	$fix = function ( $items ) use ( $gone, $HUB, &$fix, &$changed ) {
		$kept = array();
		foreach ( (array) $items as $it ) {
			if ( ! is_array( $it ) ) { continue; }
			$type = (string) ( $it['type'] ?? '' );
			if ( in_array( $type, array( 'link', 'tile', 'button' ), true )
				&& in_array( (string) ( $it['url'] ?? '' ), $gone, true ) ) {
				$changed = true;
				continue;
			}
			if ( 'group' === $type && isset( $it['children'] ) ) {
				$it['children'] = $fix( $it['children'] );
				if ( 'aimodels' === ( $it['key'] ?? '' ) ) {
					$has = false;
					foreach ( $it['children'] as $c ) {
						if ( in_array( (string) ( $c['type'] ?? '' ), array( 'link', 'tile', 'button' ), true )
							&& $HUB === (string) ( $c['url'] ?? '' ) ) { $has = true; break; }
					}
					if ( ! $has ) {
						array_unshift( $it['children'], array( 'type' => 'link', 'label' => 'All models', 'url' => $HUB, 'hi' => true ) );
						$changed = true;
					}
				}
			}
			$kept[] = $it;
		}

		/* A heading is only worth keeping when a link follows it. */
		$out = array();
		foreach ( $kept as $i => $it ) {
			if ( 'heading' === ( $it['type'] ?? '' ) ) {
				$has = false;
				for ( $j = $i + 1; $j < count( $kept ); $j++ ) {
					$t = (string) ( $kept[ $j ]['type'] ?? '' );
					if ( 'heading' === $t ) { break; }
					if ( in_array( $t, array( 'link', 'tile', 'button' ), true ) ) { $has = true; break; }
				}
				if ( ! $has ) { $changed = true; continue; }
			}
			$out[] = $it;
		}
		return $out;
	};

	foreach ( array( 'desktop', 'mobile' ) as $region ) {
		$d[ $region ] = $fix( $d[ $region ] ?? array() );
	}

	update_option( TDT_SL_MIGRATED_11, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_PREV, $orig, false );
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 23 );


/* ------------------------- IA rebuild v12 (approved Oct 2026)

   What was wrong: 7 top-level entries + Newsletter + search + theme (10
   targets, tight at 1024px). Browse had 14 links, Free Tools 11, Discover
   was a vague grab-bag, AI lived in 3 places, and For makers mixed makers /
   advertisers / community / account with Sign in buried last — and when
   logged in the Account pill rendered INSIDE the For makers dropdown.

   What this does (idempotent behind TDT_SL_MIGRATED_12, PREV backup, purge):
   - Desktop: All Tools folds into a renamed "Tools" dropdown (first child,
     highlighted); standalone All Tools link goes. Launch Week moves into a
     renamed "Community" group (was Discover); standalone Launch Week link
     goes. AI prompts moves into AI Models (kept as tile + footer route, so
     no dead end). For makers loses "Your account" + Sign in entirely.
     A top-level "Sign in" link is added after For makers (renderer tags it
     data-tdt-signin, so snippet 466 hides it when logged in and shows the
     top-level Account pill instead).
   - Mobile: "Tools by discipline" → "Tools", "Explore" → "Community" (+
     Launch Week if missing), maker groups stripped of account links,
     standalone Sign in kept (already top-level).
   Children are carried over from the live option — hand edits are kept. */
if ( ! defined( 'TDT_SL_MIGRATED_12' ) ) { define( 'TDT_SL_MIGRATED_12', 'tdt_site_links_migrated_v12' ); }
add_action( 'init', function () {
	if ( get_option( TDT_SL_MIGRATED_12 ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$orig = $d;
	$changed = false;
	$L = function ( $label, $url, $hi = false ) {
		$row = array( 'type' => 'link', 'label' => $label, 'url' => $url );
		if ( $hi ) { $row['hi'] = true; }
		return $row;
	};
	$H = function ( $label ) { return array( 'type' => 'heading', 'label' => $label ); };
	$G = function ( $label, $key, $kids, $wide = false ) {
		$g = array( 'type' => 'group', 'label' => $label, 'key' => $key, 'children' => $kids );
		if ( $wide ) { $g['wide'] = true; }
		return $g;
	};
	$find_group = function ( $items, $key ) {
		foreach ( (array) $items as $it ) {
			if ( 'group' === ( $it['type'] ?? '' ) && $key === ( $it['key'] ?? '' ) ) { return $it; }
		}
		return null;
	};
	$has_url = function ( $items, $url ) {
		foreach ( (array) $items as $it ) {
			if ( in_array( $it['type'] ?? '', array( 'link', 'tile', 'button' ), true ) && $url === ( $it['url'] ?? '' ) ) { return true; }
		}
		return false;
	};
	$strip_urls = function ( $items, $urls ) {
		return array_values( array_filter( (array) $items, function ( $c ) use ( $urls ) {
			return ! ( in_array( $c['type'] ?? '', array( 'link', 'tile', 'button' ), true ) && in_array( $c['url'] ?? '', $urls, true ) );
		} ) );
	};
	/* Drop trailing headings left with no link under them. */
	$tidy_headings = function ( $items ) {
		$kept = array_values( (array) $items );
		$out = array();
		foreach ( $kept as $i => $it ) {
			if ( 'heading' === ( $it['type'] ?? '' ) ) {
				$has = false;
				for ( $j = $i + 1; $j < count( $kept ); $j++ ) {
					$t = (string) ( $kept[ $j ]['type'] ?? '' );
					if ( 'heading' === $t ) { break; }
					if ( in_array( $t, array( 'link', 'tile', 'button' ), true ) ) { $has = true; break; }
				}
				if ( ! $has ) { continue; }
			}
			$out[] = $it;
		}
		return $out;
	};

	/* ---------- desktop ---------- */
	$d_browse = $find_group( $d['desktop'] ?? array(), 'disciplines' );
	$d_ai     = $find_group( $d['desktop'] ?? array(), 'aimodels' );
	$d_free   = $find_group( $d['desktop'] ?? array(), 'freetools' );
	$d_disc   = $find_group( $d['desktop'] ?? array(), 'discover' );
	$d_submit = $find_group( $d['desktop'] ?? array(), 'submit' );
	if ( $d_browse && $d_ai && $d_free && $d_disc && $d_submit ) {
		/* Tools: Browse children + All tools on top (dedupe). */
		$tools_kids = $strip_urls( $d_browse['children'] ?? array(), array( '/tools/', '/ai-models/' ) );
		array_unshift( $tools_kids, $L( 'All tools', '/tools/', true ) );
		$tools = $G( 'Tools', 'disciplines', $tools_kids, false );

		/* AI: keep, add AI prompts if missing. */
		$ai_kids = (array) ( $d_ai['children'] ?? array() );
		if ( ! $has_url( $ai_kids, '/prompts/' ) ) { $ai_kids[] = $L( 'AI prompts', '/prompts/' ); $changed = true; }
		$d_ai['children'] = $ai_kids;

		/* Community: Discover minus prompts, plus Launch Week. */
		$com_kids = $strip_urls( $d_disc['children'] ?? array(), array( '/prompts/' ) );
		if ( ! $has_url( $com_kids, '/launch-week/' ) ) { $com_kids[] = $L( 'Launch Week', '/launch-week/' ); }
		$community = $G( 'Community', 'discover', $com_kids, false );

		/* For makers: strip every account route + its heading. */
		$mk_kids = array();
		foreach ( (array) ( $d_submit['children'] ?? array() ) as $c ) {
			$u = (string) ( $c['url'] ?? '' );
			$lab = strtolower( trim( (string) ( $c['label'] ?? '' ) ) );
			if ( in_array( $c['type'] ?? '', array( 'link', 'tile', 'button' ), true )
				&& ( false !== strpos( $u, '/account' ) || false !== strpos( $u, '/manage-listing' ) ) ) { $changed = true; continue; }
			if ( 'heading' === ( $c['type'] ?? '' ) && 'your account' === $lab ) { $changed = true; continue; }
			$mk_kids[] = $c;
		}
		$mk_kids = $tidy_headings( $mk_kids );
		$makers = $G( 'For makers', 'submit', $mk_kids, false );

		/* Keep Newsletter / other buttons, drop standalone All Tools + Launch Week links. */
		$buttons = array();
		foreach ( (array) ( $d['desktop'] ?? array() ) as $it ) {
			if ( 'button' === ( $it['type'] ?? '' ) ) { $buttons[] = $it; }
		}
		if ( ! $buttons ) { $buttons[] = array( 'type' => 'button', 'label' => 'Newsletter', 'url' => '/newsletter/' ); }

		$d['desktop'] = array_merge(
			array( $tools, $d_ai, $d_free, $community, $makers, $L( 'Sign in', '/account/' ) ),
			$buttons
		);
		$changed = true;
	}

	/* ---------- mobile ---------- */
	foreach ( (array) ( $d['mobile'] ?? array() ) as $i => $it ) {
		if ( 'group' !== ( $it['type'] ?? '' ) ) { continue; }
		$key = $it['key'] ?? '';
		if ( 'browse' === $key && 'Tools' !== ( $it['label'] ?? '' ) ) { $d['mobile'][ $i ]['label'] = 'Tools'; $changed = true; }
		if ( 'discover' === $key ) {
			if ( 'Community' !== ( $it['label'] ?? '' ) ) { $d['mobile'][ $i ]['label'] = 'Community'; $changed = true; }
			$kids = (array) ( $it['children'] ?? array() );
			if ( ! $has_url( $kids, '/launch-week/' ) ) { $kids[] = $L( 'Launch Week', '/launch-week/' ); $d['mobile'][ $i ]['children'] = $kids; $changed = true; }
		}
		if ( in_array( $key, array( 'makers', 'submit' ), true ) ) {
			$kids = array();
			foreach ( (array) ( $it['children'] ?? array() ) as $c ) {
				$u = (string) ( $c['url'] ?? '' );
				$lab = strtolower( trim( (string) ( $c['label'] ?? '' ) ) );
				if ( in_array( $c['type'] ?? '', array( 'link', 'tile', 'button' ), true )
					&& ( false !== strpos( $u, '/account' ) || false !== strpos( $u, '/manage-listing' ) ) ) { $changed = true; continue; }
				if ( 'heading' === ( $c['type'] ?? '' ) && 'your account' === $lab ) { $changed = true; continue; }
				$kids[] = $c;
			}
			$d['mobile'][ $i ]['children'] = $tidy_headings( $kids );
		}
	}
	/* Mobile standalone Sign in must exist (already top-level, not a submenu). */
	$mob_has_signin = false;
	foreach ( (array) ( $d['mobile'] ?? array() ) as $it ) {
		if ( in_array( $it['type'] ?? '', array( 'link', 'tile', 'button' ), true ) && false !== strpos( (string) ( $it['url'] ?? '' ), '/account' ) ) { $mob_has_signin = true; break; }
	}
	if ( ! $mob_has_signin ) {
		$at = count( $d['mobile'] ?? array() );
		foreach ( (array) ( $d['mobile'] ?? array() ) as $i => $it ) {
			if ( 'button' === ( $it['type'] ?? '' ) ) { $at = $i; break; }
		}
		$mob = (array) ( $d['mobile'] ?? array() );
		array_splice( $mob, $at, 0, array( $L( 'Sign in', '/account/' ) ) );
		$d['mobile'] = $mob;
		$changed = true;
	}

	update_option( TDT_SL_MIGRATED_12, time(), false );
	if ( $changed ) {
		update_option( TDT_SL_PREV, $orig, false );
		update_option( TDT_SL_OPTION, $d, true );
		if ( function_exists( 'tdt_sl_purge' ) ) { tdt_sl_purge(); }
	}
}, 24 );

/* The suggest-a-tool footer link (14 Dec 2026) lives in tdt_sl_get() at
   render time, behind the tdt_site_links_migrated_v13 flag — same reason
   as the label fix above: init callbacks from this snippet don't run. */


/* ------------------------------------------------------------ sanitising */

function tdt_sl_clean_url( $u ) {
	$u = trim( wp_strip_all_tags( (string) $u ) );
	if ( '' === $u ) { return '/'; }
	if ( '#' === $u[0] ) { return preg_replace( '/[^A-Za-z0-9_\-#]/', '', $u ); }
	if ( '/' === $u[0] && ( ! isset( $u[1] ) || '/' !== $u[1] ) ) {
		return preg_replace( '/[\s"\'<>`]/', '', $u );
	}
	if ( preg_match( '#^(https?:|mailto:)#i', $u ) ) { return esc_url_raw( $u ); }
	if ( preg_match( '/^[a-z0-9-]+(\.[a-z0-9-]+)+(\/.*)?$/i', $u ) ) { return esc_url_raw( 'https://' . $u ); }
	// "blog" or "submit-tool/" → a path on this site.
	return '/' . trim( preg_replace( '/[\s"\'<>`]/', '', $u ), '/' ) . '/';
}

function tdt_sl_clean_text( $s, $max = 200 ) {
	return mb_substr( sanitize_text_field( (string) $s ), 0, $max );
}

/**
 * @param array  $items   raw items
 * @param array  $allow   item types allowed at this level
 * @param array  $child   types allowed inside a group (empty = no groups)
 */
function tdt_sl_clean_list( $items, $allow, $child = array(), &$keys = array() ) {
	$out = array();
	foreach ( array_slice( (array) $items, 0, 200 ) as $it ) {
		if ( ! is_array( $it ) ) { continue; }
		$type = (string) ( $it['type'] ?? '' );
		if ( ! in_array( $type, $allow, true ) ) { continue; }
		$label = tdt_sl_clean_text( $it['label'] ?? '' );
		if ( '' === $label && 'cookie' !== $type ) { continue; }
		$row = array( 'type' => $type, 'label' => $label );
		if ( 'link' === $type || 'button' === $type || 'tile' === $type ) {
			$row['url'] = tdt_sl_clean_url( $it['url'] ?? '' );
		}
		/* "New" flag on a nav item. badge_until (unix ts) makes it self-
		   expiring — the AI Models launch badge disappears 60 days after the
		   migration without anyone remembering to remove it. A badge with no
		   expiry stays until it is deleted by hand. */
		$badge = tdt_sl_clean_text( $it['badge'] ?? '', 12 );
		if ( '' !== $badge ) {
			$row['badge'] = $badge;
			$until = (int) ( $it['badge_until'] ?? 0 );
			if ( $until > 0 ) { $row['badge_until'] = $until; }
		}
		if ( ! empty( $it['hi'] ) && 'link' === $type ) { $row['hi'] = true; }
		if ( 'cookie' === $type && '' === $label ) {
			$row['label'] = 'Privacy and cookie settings';
		}
		if ( 'group' === $type ) {
			$key = sanitize_key( $it['key'] ?? '' );
			if ( '' === $key ) { $key = sanitize_key( sanitize_title( $label ) ) ?: 'group'; }
			$base = $key; $n = 2;
			while ( in_array( $key, $keys, true ) ) { $key = $base . '-' . $n++; }
			$keys[] = $key;
			$row['key'] = $key;
			if ( ! empty( $it['wide'] ) ) { $row['wide'] = true; }
			$row['children'] = tdt_sl_clean_list( $it['children'] ?? array(), $child );
		}
		$out[] = $row;
	}
	return $out;
}

function tdt_sl_clean( $in ) {
	$k1 = array(); $k2 = array(); $k3 = array();
	$f  = (array) ( $in['footer'] ?? array() );
	return array(
		'v'       => 1,
		'desktop' => tdt_sl_clean_list( $in['desktop'] ?? array(), array( 'link', 'button', 'group' ), array( 'link', 'heading' ), $k1 ),
		'mobile'  => tdt_sl_clean_list( $in['mobile'] ?? array(), array( 'tile', 'link', 'button', 'heading', 'group' ), array( 'link', 'heading' ), $k2 ),
		'footer'  => array(
			'brand'        => tdt_sl_clean_text( $f['brand'] ?? '' ),
			'blurb'        => mb_substr( sanitize_textarea_field( (string) ( $f['blurb'] ?? '' ) ), 0, 1000 ),
			'columns'      => tdt_sl_clean_list( $f['columns'] ?? array(), array( 'group' ), array( 'link', 'heading' ), $k3 ),
			'bottom_text'  => tdt_sl_clean_text( $f['bottom_text'] ?? '', 400 ),
			'bottom_links' => tdt_sl_clean_list( $f['bottom_links'] ?? array(), array( 'link', 'cookie' ) ),
			'ai_label'     => tdt_sl_clean_text( $f['ai_label'] ?? '' ),
			'ai_links'     => tdt_sl_clean_list( $f['ai_links'] ?? array(), array( 'link' ) ),
			'tm_text'      => mb_substr( sanitize_textarea_field( (string) ( $f['tm_text'] ?? '' ) ), 0, 1000 ),
		),
	);
}

/* ------------------------------------------------------------- rendering */

/* The path being rendered, normalised to "/section/sub" (no trailing slash,
   "/" for the front page). Used for the active state on nav links — a menu
   with no idea where you are can never show where you are. */
function tdt_sl_current_path() {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return ''; }
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$path = (string) parse_url( $uri, PHP_URL_PATH );
	return '/' . trim( $path, '/' );
}

/* Local path of a link, or '' when it points off-site (external links are
   never "current"). Hash-only and query-only URLs count as the page itself. */
function tdt_sl_rel_path( $url ) {
	$url = (string) $url;
	if ( '' === $url || '/' !== $url[0] ) { return ''; }
	$p = (string) parse_url( $url, PHP_URL_PATH );
	return '/' . trim( $p, '/' );
}

function tdt_sl_badge_html( $it ) {
	$b = trim( (string) ( $it['badge'] ?? '' ) );
	if ( '' === $b ) { return ''; }
	$until = (int) ( $it['badge_until'] ?? 0 );
	if ( $until && time() > $until ) { return ''; }
	return '<span class="tdt-nav-badge">' . esc_html( $b ) . '</span>';
}

/* Inject a class into whatever attrs the caller passed (they may already
   carry class="tdt-cta" etc.). */
function tdt_sl_with_class( $attrs, $extra ) {
	if ( preg_match( '/\sclass="([^"]*)"/', $attrs, $m ) ) {
		return str_replace( $m[0], ' class="' . trim( $m[1] . ' ' . $extra ) . '"', $attrs );
	}
	return $attrs . ' class="' . trim( $extra ) . '"';
}

function tdt_sl_a( $it, $attrs = '' ) {
	$url  = $it['url'] ?? '/';
	$rel  = tdt_sl_rel_path( $url );
	$here = tdt_sl_current_path();
	$exact = ( '' !== $rel && $here === $rel );
	/* Section match: you are somewhere inside what this link points at, so
	   the link lights up — e.g. /ai-models/image/ marks "AI Models". */
	$section = ( '' !== $rel && '/' !== $rel && '' !== $here && 0 === strpos( $here, $rel . '/' ) );
	if ( ! empty( $it['hi'] ) ) { $attrs = tdt_sl_with_class( $attrs, 'tdt-nav-hi' ); }
	if ( $exact || $section ) { $attrs = tdt_sl_with_class( $attrs, 'is-current' ); }
	if ( $exact ) { $attrs .= ' aria-current="page"'; }
	/* Sign-in links hide the moment the logged-in cookie stamps <html>
	   (snippet 466 CSS), so logged-in visitors see the top-level Account
	   pill instead — no flash, no duplicate. */
	if ( false !== strpos( (string) $url, '/account' ) || false !== strpos( (string) $url, '/manage-listing' ) ) {
		$attrs .= ' data-tdt-signin';
	}
	return '<a' . $attrs . ' href="' . esc_url( $url ) . '">'
		. esc_html( $it['label'] ) . tdt_sl_badge_html( $it ) . '</a>';
}

/* True when any link inside a group points at (or into) the current page —
   or, just as important, when the current page IS the section a child link
   lives under. /ai-models/ has no child that links back to itself, so without
   the reverse check the "AI Models" group never lit up on its own hub. The
   front page is excluded: '/' is an ancestor of everything. */
function tdt_sl_group_has_current( $it ) {
	$here = tdt_sl_current_path();
	if ( '' === $here || '/' === $here ) { return false; }
	foreach ( (array) ( $it['children'] ?? array() ) as $c ) {
		$rel = tdt_sl_rel_path( $c['url'] ?? '' );
		if ( '' === $rel ) { continue; }
		if ( $here === $rel ) { return true; }
		/* child page under what this link points at … */
		if ( '/' !== $rel && 0 === strpos( $here, $rel . '/' ) ) { return true; }
		/* … or this link lives under the page we are on (the hub case) */
		if ( '/' !== $rel && 0 === strpos( $rel, $here . '/' ) ) { return true; }
	}
	return false;
}

/* The MCP plugin also appends its link to headers without a site-links
   region. Its class marks this menu entry as already rendered. */
function tdt_sl_mcp_link() {
	if ( ! shortcode_exists( 'tdt_mcp' ) ) { return ''; }
	return '<a class="tdt-mcp-nav" href="' . esc_url( home_url( '/mcp/' ) ) . '">MCP</a>';
}

function tdt_sl_render_desktop( $items ) {
	$chev   = '<svg width="9" height="6" viewBox="0 0 9 6" fill="none" aria-hidden="true"><path d="M1 1L4.5 5L8 1" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	/* Reference-UI (10 Oct 2026): the toggle doubles as the search field —
	   icon + placeholder + Ctrl-K hint on wide screens (CSS), icon only
	   below. Classes/ids/aria stay identical so the panel JS keeps working. */
	$search = '<button type="button" class="tdt-search-toggle" aria-label="Search tools, prompts and articles" title="Search (press /)"' . "\n" .
		'              aria-expanded="false" aria-controls="tdt-search-panel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></svg><span class="tdt-search-toggle__ph" aria-hidden="true">Search tools, prompts and articles…</span><kbd aria-hidden="true">Ctrl K</kbd></button>';
	$theme  = '<button type="button" class="tdt-theme" aria-label="Switch to dark theme" title="Switch theme"><svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg></button>';

	// The dropdown nearest the right edge opens right-aligned so it cannot run
	// off the header: the last group, when only buttons follow it.
	$last_group = -1;
	foreach ( $items as $i => $it ) {
		if ( 'group' === $it['type'] ) { $last_group = $i; }
		elseif ( 'link' === $it['type'] ) { $last_group = -1; }
	}

	$i6  = "\n      ";
	/* Reference-UI: search sits right after the logo (first in the row),
	   then groups/links, then CTA buttons, theme toggle and account avatar. */
	$out = $i6 . $search;
	$has_submit = false;
	foreach ( $items as $i => $it ) {
		if ( 'button' === $it['type'] ) {
			if ( '/submit-tool' === tdt_sl_rel_path( $it['url'] ?? '' ) ) { $has_submit = true; }
			$out .= $i6 . tdt_sl_a( $it, ' class="tdt-cta"' );
		} elseif ( 'link' === $it['type'] ) {
			/* Desktop sign-in lives on the avatar now; mobile keeps its link. */
			if ( '/account' === tdt_sl_rel_path( $it['url'] ?? '' ) ) { continue; }
			$out .= $i6 . tdt_sl_a( $it );
		} elseif ( 'group' === $it['type'] ) {
			$k     = esc_attr( $it['key'] );
			$cls   = 'tdt-nav-dropdown__menu' . ( ! empty( $it['wide'] ) ? ' tdt-nav-dropdown__menu--utilities' : '' );
			$style = $i === $last_group ? ' style="left:auto;right:0"' : '';
			$tcls  = 'tdt-nav-dropdown__trigger' . ( tdt_sl_group_has_current( $it ) ? ' is-current' : '' );
			$out  .= $i6 . '<div class="tdt-nav-dropdown">'
				. $i6 . '  <button type="button" class="' . $tcls . '" id="tdt-' . $k . '-trigger" aria-expanded="false" aria-controls="tdt-' . $k . '-menu">'
				. $i6 . '    ' . esc_html( $it['label'] ) . tdt_sl_badge_html( $it )
				. $i6 . '    ' . $chev
				. $i6 . '  </button>'
				. $i6 . '  <div class="' . $cls . '" id="tdt-' . $k . '-menu" role="menu"' . $style . '>';
			foreach ( $it['children'] as $c ) {
				$out .= $i6 . '    ' . ( 'heading' === $c['type']
					? '<p class="tdt-nav-dropdown__label">' . esc_html( $c['label'] ) . '</p>'
					: tdt_sl_a( $c, ' role="menuitem"' ) );
			}
			$out .= $i6 . '  </div>' . $i6 . '</div>';
		}
	}
	/* Reference-UI: standalone Submit Tool button unless the saved menu
	   already has one (dedup keeps the visual editor authoritative). */
	if ( ! $has_submit ) {
		$out .= $i6 . tdt_sl_a( array( 'label' => 'Submit Tool', 'url' => '/submit-tool/' ), ' class="tdt-cta"' );
	}
	/* Reference-UI: account avatar closes the header row (covers desktop
	   sign-in; mobile keeps its own Sign in link). Plain <a>, no JS. */
	$avatar = '<a class="tdt-avatar" href="/account/" aria-label="Account"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c1.2-3.4 4-5 7-5s5.8 1.6 7 5"/></svg></a>';
	return '<!-- tdt-site-links -->' . $out . $i6 . $theme . $i6 . $avatar . $i6 . tdt_sl_mcp_link() . "\n";
}

function tdt_sl_render_mobile( $items ) {
	$chev  = '<svg class="tdt-mobile-nav__chevron" width="10" height="6" viewBox="0 0 10 6" fill="none" aria-hidden="true"><path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$i4    = "\n    ";
	$out   = '';
	$tiles = false;
	foreach ( $items as $it ) {
		// Consecutive big shortcuts share one 2-column grid.
		if ( 'tile' === $it['type'] && ! $tiles ) { $out .= $i4 . '<div class="tdt-mobile-nav__tiles">'; $tiles = true; }
		if ( 'tile' !== $it['type'] && $tiles ) { $out .= $i4 . '</div>'; $tiles = false; }
		switch ( $it['type'] ) {
			case 'tile':    $out .= $i4 . tdt_sl_a( $it, ' class="tdt-mobile-nav__tile"' ); break;
			case 'link':    $out .= $i4 . tdt_sl_a( $it ); break;
			case 'button':  $out .= $i4 . tdt_sl_a( $it, ' class="tdt-mobile-nav__cta"' ); break;
			case 'heading': $out .= $i4 . '<p class="tdt-mobile-nav__label">' . esc_html( $it['label'] ) . '</p>'; break;
			case 'group':
				$id   = 'tdt-mnav-' . esc_attr( $it['key'] );
				$tcls = 'tdt-mobile-nav__group-trigger' . ( tdt_sl_group_has_current( $it ) ? ' has-current' : '' );
				$out .= $i4 . '<button type="button" class="' . $tcls . '" aria-expanded="false" aria-controls="' . $id . '">' . esc_html( $it['label'] ) . tdt_sl_badge_html( $it ) . $chev . '</button>'
					. $i4 . '<div class="tdt-mobile-nav__group-panel" id="' . $id . '">';
				foreach ( $it['children'] as $c ) {
					$out .= $i4 . ( 'heading' === $c['type']
						? '<p class="tdt-mobile-nav__label">' . esc_html( $c['label'] ) . '</p>'
						: tdt_sl_a( $c ) );
				}
				$out .= $i4 . '</div>';
				break;
		}
	}
	if ( $tiles ) { $out .= $i4 . '</div>'; }
	$theme = $i4 . '<button type="button" class="tdt-theme tdt-theme--mobile" aria-label="Switch to dark theme" title="Switch theme">'
		. $i4 . '  <svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>'
		. $i4 . '  <svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>'
		. $i4 . '  <span class="tdt-theme__label">Dark mode</span>'
		. $i4 . '</button>';
	return '<!-- tdt-site-links -->' . $out . $theme . $i4 . tdt_sl_mcp_link() . "\n";
}

function tdt_sl_render_footer( $f ) {
	$n   = "\n";
	$out = '<!-- tdt-site-links -->' . $n . '  <div class="tdt-footer-inner">'
		. $n . '    <div class="tdt-footer-col">'
		. $n . '      <div class="tdt-footer-logo">' . esc_html( $f['brand'] ) . '</div>'
		. $n . '      <p>' . esc_html( $f['blurb'] ) . '</p>'
		. $n . '    </div>';
	foreach ( $f['columns'] as $col ) {
		$out .= $n . '    <div class="tdt-footer-col">' . $n . '      <h3>' . esc_html( $col['label'] ) . '</h3>';
		foreach ( $col['children'] as $c ) {
			$out .= $n . '      ' . ( 'heading' === $c['type']
				? '<h3 class="tdt-footer-h3--spaced">' . esc_html( $c['label'] ) . '</h3>'
				: tdt_sl_a( $c ) );
		}
		$out .= $n . '    </div>';
	}
	$out .= $n . '  </div>' . $n . '  <div class="tdt-footer-bottom">';

	$bits = array();
	if ( '' !== $f['bottom_text'] ) { $bits[] = esc_html( $f['bottom_text'] ); }
	foreach ( $f['bottom_links'] as $l ) {
		$bits[] = 'cookie' === $l['type']
			? '<a href="#" id="tdt-cookie-prefs">' . esc_html( $l['label'] ) . '</a>'
			: tdt_sl_a( $l );
	}
	$out .= $n . '    <p>' . implode( ' &middot; ', $bits ) . '</p>';

	if ( $f['ai_links'] ) {
		$ai = array();
		foreach ( $f['ai_links'] as $l ) { $ai[] = tdt_sl_a( $l ); }
		$out .= $n . '    <p class="tdt-footer-ai">' . esc_html( $f['ai_label'] ) . ' ' . implode( ' &middot; ', $ai ) . '</p>';
	}
	if ( '' !== $f['tm_text'] ) {
		$out .= $n . '    <p class="tdt-footer-tm">' . esc_html( $f['tm_text'] ) . '</p>';
	}
	return $out . $n . '  </div>' . $n;
}

function tdt_sl_render_region( $name, $d = null ) {
	$d = $d ?: tdt_sl_get();
	switch ( $name ) {
		case 'desktop': return tdt_sl_render_desktop( $d['desktop'] );
		case 'mobile':  return tdt_sl_render_mobile( $d['mobile'] );
		case 'footer':  return tdt_sl_render_footer( $d['footer'] );
	}
	return null;
}

function tdt_sl_swap_regions( $html ) {
	if ( false === strpos( $html, '<!-- tdt-links:' ) ) { return $html; }
	return preg_replace_callback(
		'#<!-- tdt-links:(desktop|mobile|footer) -->.*?<!-- /tdt-links:\1 -->#s',
		function ( $m ) {
			$r = tdt_sl_render_region( $m[1] );
			return null === $r ? $m[0] : $r;
		},
		$html
	);
}

add_filter( 'render_block', function ( $html, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'core/html' !== $name && 'core/template-part' !== $name ) { return $html; }
	return tdt_sl_swap_regions( (string) $html );
}, 10, 2 );

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/site-links/preview', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'edit_theme_options' ); },
		'callback'            => function () {
			return array(
				'saved'   => false !== get_option( TDT_SL_OPTION ),
				'desktop' => tdt_sl_render_region( 'desktop' ),
				'mobile'  => tdt_sl_render_region( 'mobile' ),
				'footer'  => tdt_sl_render_region( 'footer' ),
			);
		},
	) );
} );

/* ---------------------------------------------- phone drawer: look + feel */
/* Added 26 Sep 2026 with the "big shortcut" item type. 333 owns the drawer's
   base CSS/JS; this only styles what 333 does not know about (the shortcut
   grid) and fixes three things the phone test found:
   - Dark mode was a full-width saturated blue bar, the loudest thing in the
     menu. It is now a quiet row like the others.
   - Several sections could be open at once, so the list kept growing. Opening
     one now closes the others.
   - Nothing showed where you are. The link to the current page is marked, and
     the section holding it gets a small dot. */
add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	echo '<style id="tdt-sl-drawer">'
		. '.tdt-mobile-nav__tiles{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 12px}'
		. '.tdt-mobile-nav a.tdt-mobile-nav__tile{display:flex;align-items:flex-end;justify-content:space-between;gap:6px;min-height:64px;margin:0;padding:12px 14px;border:1px solid var(--line);border-radius:14px;background:var(--paper);font-weight:600;font-size:15px;line-height:1.25}'
		. '.tdt-mobile-nav a.tdt-mobile-nav__tile::after{content:"\2192";color:var(--faint);font-weight:400}'
		. '.tdt-mobile-nav a.tdt-mobile-nav__tile:hover,.tdt-mobile-nav a.tdt-mobile-nav__tile:active{background:var(--header-hover);border-color:var(--control-line)}'
		. '.tdt-mobile-nav a.tdt-mobile-nav__tile[aria-current="page"]{border-color:var(--ink)}'
		. '.tdt-mobile-nav a[aria-current="page"]:not(.tdt-mobile-nav__tile){font-weight:700;box-shadow:inset 3px 0 0 var(--ink)}'
		. '.tdt-mobile-nav__group-trigger.has-current::after{content:"";width:6px;height:6px;border-radius:50%;background:var(--ink);margin:0 10px 0 auto;order:1}'
		. '.tdt-mobile-nav__group-trigger.has-current .tdt-mobile-nav__chevron{order:2}'
		. '.tdt-mobile-nav__group-panel.is-open{border-bottom:1px solid var(--line)}'
		. '.tdt-mobile-nav .tdt-theme--mobile,.tdt-mobile-nav .tdt-theme--mobile:hover,[data-theme="dark"] .tdt-mobile-nav .tdt-theme--mobile,[data-theme="dark"] .tdt-mobile-nav .tdt-theme--mobile:hover{'
		. 'margin:8px 0 0!important;padding:12px 16px!important;background:transparent!important;color:var(--sub)!important;box-shadow:none!important;border:0!important;border-top:1px solid var(--line)!important;border-radius:0!important;font-size:14px!important;transform:none!important}'
		. '.tdt-mobile-nav .tdt-theme--mobile .tdt-theme__label{font-weight:500}'
		. '</style>';
}, 130 );

add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	?>
<script id="tdt-sl-drawer-js">
(function () {
	var nav = document.querySelector('.tdt-mobile-nav');
	if (!nav) { return; }
	var here = location.pathname.replace(/\/+$/, '') || '/';
	nav.querySelectorAll('a[href]').forEach(function (a) {
		var u;
		try { u = new URL(a.getAttribute('href'), location.href); } catch (e) { return; }
		if (u.host !== location.host || u.hash) { return; }
		if ((u.pathname.replace(/\/+$/, '') || '/') !== here) { return; }
		a.setAttribute('aria-current', 'page');
		var panel = a.closest('.tdt-mobile-nav__group-panel');
		var trig = panel && nav.querySelector('[aria-controls="' + panel.id + '"]');
		if (trig) { trig.classList.add('has-current'); }
	});
	// One open section at a time. 333 toggles the clicked one; this runs after it.
	nav.addEventListener('click', function (e) {
		var t = e.target.closest('.tdt-mobile-nav__group-trigger');
		if (!t) { return; }
		setTimeout(function () {
			if (t.getAttribute('aria-expanded') !== 'true') { return; }
			nav.querySelectorAll('.tdt-mobile-nav__group-trigger[aria-expanded="true"]').forEach(function (o) {
				if (o === t) { return; }
				o.setAttribute('aria-expanded', 'false');
				var p = document.getElementById(o.getAttribute('aria-controls'));
				if (p) { p.classList.remove('is-open'); }
			});
			var top = t.getBoundingClientRect().top - nav.getBoundingClientRect().top;
			var pad = parseFloat(getComputedStyle(nav).paddingTop) || 0;
			if (top < pad || top > nav.clientHeight * 0.6) { nav.scrollTo({ top: nav.scrollTop + top - pad, behavior: 'smooth' }); }
		}, 0);
	});
})();
</script>
	<?php
}, 40 );

/* ------------------------------------------------------------ admin page */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=page',
		'Menu & footer links',
		'Menu &amp; footer links',
		'edit_theme_options',
		TDT_SL_PAGE,
		'tdt_sl_admin_page'
	);
} );

function tdt_sl_purge() {
	// LiteSpeed caches pages for days; the header is baked into every one.
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }
}

add_action( 'admin_post_tdt_sl_save', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_sl_save' );
	$raw = json_decode( wp_unslash( (string) ( $_POST['tdt_sl_json'] ?? '' ) ), true );
	$tab = sanitize_key( $_POST['tdt_sl_tab'] ?? '' );
	$back = admin_url( 'edit.php?post_type=page&page=' . TDT_SL_PAGE ) . ( $tab ? '#' . $tab : '' );
	if ( ! is_array( $raw ) ) {
		wp_safe_redirect( add_query_arg( 'tdt_sl', 'bad', $back ) );
		exit;
	}
	$clean = tdt_sl_clean( $raw );
	if ( ! $clean['desktop'] && ! $clean['mobile'] ) {
		wp_safe_redirect( add_query_arg( 'tdt_sl', 'empty', $back ) );
		exit;
	}
	update_option( TDT_SL_PREV, tdt_sl_get(), false );
	update_option( TDT_SL_OPTION, $clean, true );
	tdt_sl_purge();
	wp_safe_redirect( add_query_arg( 'tdt_sl', 'saved', $back ) );
	exit;
} );

add_action( 'admin_post_tdt_sl_undo', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'tdt_sl_undo' );
	$prev = get_option( TDT_SL_PREV );
	if ( is_array( $prev ) && ! empty( $prev['v'] ) ) {
		update_option( TDT_SL_PREV, tdt_sl_get(), false );
		update_option( TDT_SL_OPTION, $prev, true );
		tdt_sl_purge();
	}
	wp_safe_redirect( add_query_arg( 'tdt_sl', 'undone', admin_url( 'edit.php?post_type=page&page=' . TDT_SL_PAGE ) ) );
	exit;
} );

/* Pages and discipline archives for the "Pick a page" menu. */
function tdt_sl_page_choices() {
	$rel  = function ( $u ) { return wp_make_link_relative( $u ); };
	$opts = array(
		'Main sections' => array(
			'/'           => 'Homepage',
			'/tools/'     => 'All tools',
			'/prompts/'   => 'Prompts',
			'/blog/'      => 'Blog',
			'/inspiration/' => 'Inspiration',
			'/jobs/'      => 'Jobs',
		),
		'Pages'       => array(),
		'Disciplines' => array(),
	);
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
	foreach ( $pages as $p ) {
		$opts['Pages'][ $rel( get_permalink( $p ) ) ] = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	}
	$terms = get_terms( array( 'taxonomy' => 'tool_category', 'hide_empty' => false, 'parent' => 0 ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$l = get_term_link( $t );
			if ( ! is_wp_error( $l ) ) { $opts['Disciplines'][ $rel( $l ) ] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ); }
		}
	}
	return $opts;
}

function tdt_sl_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) { return; }
	wp_enqueue_script( 'jquery-ui-sortable' );
	$data   = tdt_sl_get();
	$notice = sanitize_key( $_GET['tdt_sl'] ?? '' );
	$msgs   = array(
		'saved'  => array( 'success', 'Saved. Visitors see the new links right away (the page cache was cleared).' ),
		'undone' => array( 'success', 'Your last save was undone.' ),
		'bad'    => array( 'error', 'Nothing was saved — the form did not send its data. Please try again.' ),
		'empty'  => array( 'error', 'Nothing was saved — the menu would have been empty.' ),
	);
	$has_prev = is_array( get_option( TDT_SL_PREV ) );
	?>
	<div class="wrap tdt-sl">
		<h1>Menu &amp; footer links</h1>
		<p class="tdt-sl-intro">Change the links at the top and bottom of every page. Drag <span class="tdt-sl-grip-demo">⋮⋮</span> to reorder — you can drag a link into or out of a dropdown or column. Nothing changes on the site until you press <strong>Save</strong>.</p>
		<?php if ( isset( $msgs[ $notice ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $msgs[ $notice ][0] ); ?> is-dismissible"><p><?php echo esc_html( $msgs[ $notice ][1] ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">View the site ↗</a></p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper tdt-sl-tabs">
			<a href="#desktop" class="nav-tab" data-tab="desktop">Top menu — computers</a>
			<a href="#mobile" class="nav-tab" data-tab="mobile">Top menu — phones</a>
			<a href="#footer" class="nav-tab" data-tab="footer">Footer</a>
		</nav>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tdt-sl-form">
			<input type="hidden" name="action" value="tdt_sl_save">
			<input type="hidden" name="tdt_sl_json" id="tdt-sl-json" value="">
			<input type="hidden" name="tdt_sl_tab" id="tdt-sl-tab" value="">
			<?php wp_nonce_field( 'tdt_sl_save' ); ?>

			<section class="tdt-sl-panel" data-panel="desktop">
				<p class="tdt-sl-help">The bar across the top on computers and tablets. <strong>Dropdowns</strong> open a list when clicked. A <strong>highlighted button</strong> (like Newsletter) sits at the right, after the search icon. The phone menu is a separate list — if you add a link here, add it on the <em>phones</em> tab too.</p>
				<ul class="tdt-sl-list" data-list="desktop" data-allow="link,button,group"></ul>
				<p class="tdt-sl-add">
					<button type="button" class="button" data-add="link" data-to="desktop">+ Link</button>
					<button type="button" class="button" data-add="group" data-to="desktop">+ Dropdown</button>
					<button type="button" class="button" data-add="button" data-to="desktop">+ Highlighted button</button>
				</p>
			</section>

			<section class="tdt-sl-panel" data-panel="mobile">
				<p class="tdt-sl-help">The menu that slides out when someone taps ☰ on a phone. <strong>Big shortcuts</strong> are the large boxes at the top, two per row — keep them to the 4 places most people want. <strong>Sections</strong> fold open when tapped (only one is open at a time). <strong>Small headings</strong> (like “Read” or “More”) are grey labels that split the list.</p>
				<ul class="tdt-sl-list" data-list="mobile" data-allow="tile,link,button,heading,group"></ul>
				<p class="tdt-sl-add">
					<button type="button" class="button" data-add="tile" data-to="mobile">+ Big shortcut</button>
					<button type="button" class="button" data-add="link" data-to="mobile">+ Link</button>
					<button type="button" class="button" data-add="group" data-to="mobile">+ Fold-open section</button>
					<button type="button" class="button" data-add="heading" data-to="mobile">+ Small heading</button>
					<button type="button" class="button" data-add="button" data-to="mobile">+ Highlighted button</button>
				</p>
			</section>

			<section class="tdt-sl-panel" data-panel="footer">
				<h2>Left column</h2>
				<p><label>Name<br><input type="text" class="regular-text" data-f="brand"></label></p>
				<p><label>Short description<br><textarea rows="3" class="large-text" data-f="blurb"></textarea></label></p>

				<h2>Link columns</h2>
				<p class="tdt-sl-help">Each column has a title. A <strong>small heading</strong> inside a column starts a second group lower down (like “About”).</p>
				<ul class="tdt-sl-list tdt-sl-cols" data-list="columns" data-allow="group"></ul>
				<p class="tdt-sl-add"><button type="button" class="button" data-add="group" data-to="columns">+ Column</button></p>

				<h2>Bottom line</h2>
				<p><label>Text before the links<br><input type="text" class="large-text" data-f="bottom_text"></label></p>
				<ul class="tdt-sl-list" data-list="bottom_links" data-allow="link,cookie"></ul>
				<p class="tdt-sl-add"><button type="button" class="button" data-add="link" data-to="bottom_links">+ Link</button></p>

				<h2>Links for AI assistants</h2>
				<p><label>Label<br><input type="text" class="regular-text" data-f="ai_label"></label></p>
				<ul class="tdt-sl-list" data-list="ai_links" data-allow="link"></ul>
				<p class="tdt-sl-add"><button type="button" class="button" data-add="link" data-to="ai_links">+ Link</button></p>

				<h2>Small print</h2>
				<p><textarea rows="3" class="large-text" data-f="tm_text"></textarea></p>
			</section>

			<div class="tdt-sl-bar">
				<button type="submit" class="button button-primary button-hero">Save</button>
				<span class="tdt-sl-dirty" hidden>You have unsaved changes</span>
			</div>
		</form>
		<?php if ( $has_prev ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tdt-sl-undo" onsubmit="return confirm('Put the links back the way they were before your last save?');">
				<input type="hidden" name="action" value="tdt_sl_undo">
				<?php wp_nonce_field( 'tdt_sl_undo' ); ?>
				<button type="submit" class="button-link">Undo my last save</button>
			</form>
		<?php endif; ?>
	</div>

	<datalist id="tdt-sl-pages"></datalist>
	<script type="application/json" id="tdt-sl-data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	<script type="application/json" id="tdt-sl-choices"><?php echo wp_json_encode( tdt_sl_page_choices(), JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>

	<style>
	.tdt-sl{max-width:980px}
	.tdt-sl-intro{font-size:14px;max-width:720px}
	.tdt-sl-tabs{margin-bottom:0}
	.tdt-sl-panel[hidden]{display:none}
	.tdt-sl-panel{background:#fff;border:1px solid #dcdcde;border-top:0;padding:16px 20px 8px}
	.tdt-sl-panel h2{margin:22px 0 8px;font-size:15px}
	.tdt-sl-panel h2:first-child{margin-top:4px}
	.tdt-sl-help{color:#50575e;max-width:760px;margin-top:0}
	.tdt-sl-list{margin:0;padding:0;min-height:8px}
	.tdt-sl-list .tdt-sl-list{margin:6px 0 4px 34px;padding:6px;border:1px dashed #c3c4c7;border-radius:6px;min-height:36px;background:#fafafa}
	.tdt-sl-item{list-style:none;margin:0 0 6px;background:#fff;border:1px solid #dcdcde;border-radius:6px}
	.tdt-sl-item.is-group{background:#f6f7f7}
	.tdt-sl-row{display:flex;flex-wrap:wrap;gap:6px;align-items:center;padding:6px 8px}
	.tdt-sl-grip,.tdt-sl-grip-demo{cursor:grab;color:#8c8f94;font-size:16px;letter-spacing:-3px;padding:0 6px 0 0;user-select:none}
	.tdt-sl-type{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#50575e;background:#f0f0f1;border-radius:3px;padding:2px 6px;min-width:62px;text-align:center}
	.is-group>.tdt-sl-row .tdt-sl-type{background:#e5edff;color:#1d3fbf}
	.tdt-sl-row input.tdt-sl-label{flex:1 1 200px;min-width:140px}
	.tdt-sl-row input.tdt-sl-badge{flex:0 0 auto;max-width:96px}
	.tdt-sl-row input.tdt-sl-url{flex:1 1 200px;min-width:140px}
	.tdt-sl-row select.tdt-sl-pick{max-width:130px}
	.tdt-sl-tools{margin-left:auto;display:flex;gap:2px}
	.tdt-sl-tools .button{min-width:30px;padding:0 6px}
	.tdt-sl-tools .tdt-sl-del{color:#b32d2e;border-color:#e3a5a5}
	.tdt-sl-inner-add{margin:0 0 6px 34px}
	.tdt-sl-note{color:#50575e;font-style:italic;flex:1 1 200px}
	.tdt-sl-placeholder{list-style:none;height:36px;margin:0 0 6px;border:2px dashed #2271b1;border-radius:6px;background:#f0f6fc}
	.tdt-sl-bar{position:sticky;bottom:0;background:#f0f0f1;padding:12px 0;display:flex;gap:14px;align-items:center;z-index:5}
	.tdt-sl-dirty{color:#996800;font-weight:600}
	.tdt-sl-undo{margin-top:4px}
	@media (max-width:782px){.tdt-sl-list .tdt-sl-list{margin-left:10px}.tdt-sl-inner-add{margin-left:10px}.tdt-sl-tools{margin-left:0}}
	</style>

	<script>
	jQuery(function ($) {
		var data = JSON.parse(document.getElementById('tdt-sl-data').textContent);
		var choices = JSON.parse(document.getElementById('tdt-sl-choices').textContent);
		var TYPE = { link: 'Link', button: 'Button', heading: 'Heading', group: 'Dropdown', cookie: 'Special', tile: 'Shortcut' };
		var dirty = false;

		function markDirty() { dirty = true; $('.tdt-sl-dirty').prop('hidden', false); }
		window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

		/* "Pick a page" select, built once and cloned. */
		var $pick = $('<select class="tdt-sl-pick" aria-label="Pick a page"><option value="">Pick a page…</option></select>');
		Object.keys(choices).forEach(function (g) {
			var $og = $('<optgroup>').attr('label', g);
			Object.keys(choices[g]).forEach(function (u) { $og.append($('<option>').val(u).text(choices[g][u])); });
			if ($og.children().length) { $pick.append($og); }
		});

		function groupWord(list) {
			if (list === 'columns') { return 'Column'; }
			if (list === 'mobile') { return 'Section'; }
			return 'Dropdown';
		}

		function item(it, list, inside) {
			var $li = $('<li class="tdt-sl-item">').attr('data-type', it.type);
			var $row = $('<div class="tdt-sl-row">').appendTo($li);
			$row.append('<span class="tdt-sl-grip" title="Drag to move" aria-hidden="true">⋮⋮</span>');
			var word = it.type === 'group' ? groupWord(list) : TYPE[it.type];
			$row.append($('<span class="tdt-sl-type">').text(word));
			if (it.type === 'cookie') {
				$row.append($('<input type="text" class="tdt-sl-label" aria-label="Link text">').val(it.label));
				$row.append('<span class="tdt-sl-note">Opens the cookie settings — Google requires this link</span>');
			} else {
				var ph = it.type === 'group' ? (list === 'columns' ? 'Column title' : 'Name shown in the menu') : (it.type === 'heading' ? 'Heading text' : 'Link text');
				$row.append($('<input type="text" class="tdt-sl-label">').attr({ placeholder: ph, 'aria-label': ph }).val(it.label || ''));
			}
			if (it.type === 'link' || it.type === 'button' || it.type === 'tile') {
				$row.append($('<input type="text" class="tdt-sl-url" placeholder="/page-address/ or https://…" aria-label="Where it goes">').attr('list', 'tdt-sl-pages').val(it.url || ''));
				$row.append($pick.clone());
			}
			/* Badge (e.g. "New") is kept even though it has no always-on
			   editor — it is set by a migration with an expiry, and losing it
			   on the next save would silently kill a launch flag. */
			if (it.badge) {
				$row.append($('<input type="text" class="tdt-sl-badge" aria-label="Badge text" title="Small flag shown next to this item">').val(it.badge));
				if (it.badge_until) { $li.attr('data-badge-until', String(it.badge_until)); }
			}
			if (it.hi) { $li.attr('data-hi', '1'); }
			var $tools = $('<span class="tdt-sl-tools">').appendTo($row);
			$tools.append('<button type="button" class="button tdt-sl-up" title="Move up" aria-label="Move up">↑</button>');
			$tools.append('<button type="button" class="button tdt-sl-down" title="Move down" aria-label="Move down">↓</button>');
			if (it.type !== 'cookie') {
				$tools.append('<button type="button" class="button tdt-sl-del" title="Remove" aria-label="Remove">✕</button>');
			}
			if (it.type === 'group') {
				$li.addClass('is-group');
				if (it.key) { $li.attr('data-key', it.key); }
				if (it.wide) { $li.attr('data-wide', '1'); }
				var $kids = $('<ul class="tdt-sl-list">').attr({ 'data-list': list + '-child', 'data-allow': 'link,heading' }).appendTo($li);
				(it.children || []).forEach(function (c) { $kids.append(item(c, list, true)); });
				$li.append(
					$('<p class="tdt-sl-inner-add">')
						.append('<button type="button" class="button button-small" data-inner="link">+ Link inside</button> ')
						.append('<button type="button" class="button button-small" data-inner="heading">+ Small heading inside</button>')
				);
			}
			return $li;
		}

		function fill(list, items) {
			var $ul = $('.tdt-sl-list[data-list="' + list + '"]').empty();
			(items || []).forEach(function (it) { $ul.append(item(it, list, false)); });
		}

		fill('desktop', data.desktop);
		fill('mobile', data.mobile);
		fill('columns', data.footer.columns);
		fill('bottom_links', data.footer.bottom_links);
		fill('ai_links', data.footer.ai_links);
		$('[data-f]').each(function () { $(this).val(data.footer[$(this).data('f')] || ''); });

		/* Drag: links move freely between a panel's lists; dropdowns and
		   headings-at-top-level stay where they are allowed. */
		function sortable() {
			$('.tdt-sl-panel').each(function () {
				var $lists = $(this).find('.tdt-sl-list');
				$lists.each(function () {
					var $l = $(this);
					if ($l.data('ui-sortable')) { $l.sortable('destroy'); }
				});
				$lists.sortable({
					handle: '.tdt-sl-grip',
					items: '> li',
					connectWith: $lists.not('.tdt-sl-cols'),
					placeholder: 'tdt-sl-placeholder',
					tolerance: 'pointer',
					stop: function (e, ui) {
						var allow = String(ui.item.parent().data('allow')).split(',');
						if (allow.indexOf(ui.item.attr('data-type')) === -1) {
							$(this).sortable('cancel');
							return;
						}
						markDirty();
					}
				});
			});
		}
		sortable();

		$(document).on('input change', '.tdt-sl input, .tdt-sl textarea', function () { markDirty(); });

		$(document).on('change', '.tdt-sl-pick', function () {
			var u = this.value; if (!u) { return; }
			var $row = $(this).closest('.tdt-sl-row');
			$row.find('.tdt-sl-url').val(u);
			var $label = $row.find('.tdt-sl-label');
			if (!$label.val()) { $label.val($(this).find('option:selected').text()); }
			this.value = '';
			markDirty();
		});

		$(document).on('click', '[data-add]', function () {
			var list = $(this).data('to'), type = $(this).data('add');
			var it = { type: type, label: '', url: '' };
			if (type === 'group') { it.children = []; }
			var $li = item(it, list, false);
			$('.tdt-sl-list[data-list="' + list + '"]').append($li);
			sortable();
			$li.find('.tdt-sl-label').first().trigger('focus');
			markDirty();
		});

		$(document).on('click', '[data-inner]', function () {
			var $g = $(this).closest('.tdt-sl-item');
			var top = $g.parent().data('list');
			var $li = item({ type: $(this).data('inner'), label: '', url: '' }, top, true);
			$g.children('.tdt-sl-list').append($li);
			$li.find('.tdt-sl-label').trigger('focus');
			markDirty();
		});

		$(document).on('click', '.tdt-sl-up, .tdt-sl-down', function () {
			var $li = $(this).closest('.tdt-sl-item');
			if ($(this).hasClass('tdt-sl-up')) { $li.prev().before($li); } else { $li.next().after($li); }
			markDirty();
		});

		$(document).on('click', '.tdt-sl-del', function () {
			var $li = $(this).closest('.tdt-sl-item');
			var name = $li.find('.tdt-sl-label').first().val() || 'this item';
			var extra = $li.hasClass('is-group') ? ' and everything inside it' : '';
			if (confirm('Remove "' + name + '"' + extra + '?')) { $li.remove(); markDirty(); }
		});

		function read($ul) {
			return $ul.children('li').map(function () {
				var $li = $(this), $row = $li.children('.tdt-sl-row');
				var it = { type: $li.attr('data-type'), label: $.trim($row.find('.tdt-sl-label').val() || '') };
				if (it.type === 'link' || it.type === 'button' || it.type === 'tile') { it.url = $.trim($row.find('.tdt-sl-url').val() || ''); }
				var badge = $.trim($li.find('.tdt-sl-badge').first().val() || '');
				if (badge) {
					it.badge = badge;
					var until = $li.attr('data-badge-until');
					if (until) { it.badge_until = parseInt(until, 10); }
				}
				if ($li.attr('data-hi')) { it.hi = true; }
				if (it.type === 'group') {
					if ($li.attr('data-key')) { it.key = $li.attr('data-key'); }
					if ($li.attr('data-wide')) { it.wide = true; }
					it.children = read($li.children('.tdt-sl-list'));
				}
				return it;
			}).get();
		}

		$('#tdt-sl-form').on('submit', function (e) {
			var missing = $('.tdt-sl-item[data-type="link"], .tdt-sl-item[data-type="button"], .tdt-sl-item[data-type="tile"]').filter(function () {
				return !$.trim($(this).children('.tdt-sl-row').find('.tdt-sl-url').val());
			});
			if (missing.length) {
				e.preventDefault();
				var $first = missing.first();
				var panel = $first.closest('.tdt-sl-panel').data('panel');
				showTab(panel);
				$first.children('.tdt-sl-row').find('.tdt-sl-url').trigger('focus');
				alert('Some links have no address yet. Pick a page or type one in.');
				return;
			}
			var footer = { columns: read($('[data-list="columns"]')), bottom_links: read($('[data-list="bottom_links"]')), ai_links: read($('[data-list="ai_links"]')) };
			$('[data-f]').each(function () { footer[$(this).data('f')] = $(this).val(); });
			$('#tdt-sl-json').val(JSON.stringify({ v: 1, desktop: read($('[data-list="desktop"]')), mobile: read($('[data-list="mobile"]')), footer: footer }));
			$('#tdt-sl-tab').val(location.hash.replace('#', ''));
			dirty = false;
		});

		function showTab(t) {
			if (['desktop', 'mobile', 'footer'].indexOf(t) === -1) { t = 'desktop'; }
			$('.tdt-sl-tabs .nav-tab').removeClass('nav-tab-active').filter('[data-tab="' + t + '"]').addClass('nav-tab-active');
			$('.tdt-sl-panel').prop('hidden', true).filter('[data-panel="' + t + '"]').prop('hidden', false);
			if (history.replaceState) { history.replaceState(null, '', '#' + t); }
		}
		$('.tdt-sl-tabs').on('click', '.nav-tab', function (e) { e.preventDefault(); showTab($(this).data('tab')); });
		showTab(location.hash.replace('#', ''));

		/* Typing an address also suggests pages. */
		var $dl = $('#tdt-sl-pages');
		Object.keys(choices).forEach(function (g) {
			Object.keys(choices[g]).forEach(function (u) { $dl.append($('<option>').val(u).text(choices[g][u])); });
		});
	});
	</script>
	<?php
}

/**
 * Journey v2: add "Suggest a tool" to the "Get listed" dropdown group.
 * One-shot, flag-gated; never touches the intentional top-level CTA.
 */
add_action( 'init', function () {
	if ( ! function_exists( 'tdt_journey_flag' ) || ! tdt_journey_flag( 'three_step_form' ) ) { return; }
	if ( get_option( 'tdt_journey_nav_v1' ) ) { return; }
	$d = get_option( TDT_SL_OPTION );
	if ( ! is_array( $d ) || empty( $d['v'] ) ) { return; }
	$changed = false;
	foreach ( array( 'desktop' => 'submit', 'mobile' => 'makers' ) as $surface => $key ) {
		if ( ! isset( $d[ $surface ] ) || ! is_array( $d[ $surface ] ) ) { continue; }
		foreach ( $d[ $surface ] as $i => $it ) {
			if ( 'group' !== ( $it['type'] ?? '' ) || $key !== ( $it['key'] ?? '' ) ) { continue; }
			$kids = (array) ( $it['children'] ?? array() );
			foreach ( $kids as $kid ) {
				if ( '/suggest-tool/' === ( $kid['url'] ?? '' ) ) { continue 2; }
			}
			$new = array();
			foreach ( $kids as $kid ) {
				$new[] = $kid;
				if ( '/submit-tool/' === ( $kid['url'] ?? '' ) ) {
					$new[] = array( 'type' => 'link', 'label' => 'Suggest a tool', 'url' => '/suggest-tool/' );
				}
			}
			$d[ $surface ][ $i ]['children'] = $new;
			$changed = true;
		}
	}
	if ( $changed ) { update_option( TDT_SL_OPTION, $d, false ); }
	update_option( 'tdt_journey_nav_v1', time(), false );
}, 20 );
