// The Design Tools — front-end rendering & design system.
// Everything visual lives here: card markup, single-tool layout, shortcodes, CSS.
// Safe to edit. Shortcodes available:
//   [tools_grid discipline="digital-product-design" limit="8"]
//   [tools_browse]   — full directory with live filtering
//   [tool_stats]

if ( ! defined( 'ABSPATH' ) ) { return; }

/* ------------------------------------------------------------------ helpers */

function tdt_logo_url( $site_url, $size = 128 ) {
	$host = wp_parse_url( $site_url, PHP_URL_HOST );
	if ( ! $host ) { return ''; }
	// Strip www. — it materially improves the hit rate.
	$host = preg_replace( '/^www\./i', '', $host );
	// DuckDuckGo returns real icon data for domains where Google's service
	// answers with a 301 to a generic globe (napkin.ai, notion.so, otter.ai,
	// perplexity.ai and many more all failed on Google).
	return 'https://icons.duckduckgo.com/ip3/' . rawurlencode( $host ) . '.ico';
}

/* Second-choice icon source, used only when the first one fails in the browser.
   DuckDuckGo is right far more often, but it fails *silently* on some domains —
   adobe.com and color.adobe.com both answer 200 with a zero-byte body, which
   decodes as a broken image rather than a 404. Google covers exactly those, so
   the two together leave very few tools on the monogram fallback. Checking
   server-side would mean an HTTP request per tool per page render, so the
   chain is resolved in the browser instead (see the img onerror in the card). */
function tdt_logo_url_alt( $site_url, $size = 128 ) {
	$host = wp_parse_url( $site_url, PHP_URL_HOST );
	if ( ! $host ) { return ''; }
	$host = preg_replace( '/^www\./i', '', $host );
	return 'https://www.google.com/s2/favicons?sz=' . (int) $size . '&domain=' . rawurlencode( $host );
}

function tdt_price_badge( $model, $price ) {
	$map = array(
		'free'         => array( 'Free', 'free' ),
		'freemium'     => array( 'Freemium', 'freemium' ),
		'subscription' => array( 'Paid', 'paid' ),
		'one-time'     => array( 'One-time', 'onetime' ),
		'quote'        => array( 'Quote', 'paid' ),
	);
	if ( isset( $map[ $model ] ) ) {
		return '<span class="tdt-tag tdt-tag--' . esc_attr( $map[ $model ][1] ) . '">'
			. esc_html( $map[ $model ][0] ) . '</span>';
	}
	return $price ? '<span class="tdt-tag tdt-tag--paid">' . esc_html( $price ) . '</span>' : '';
}

function tdt_discipline_slug( $post_id, $prefer_top_slug = '' ) {
	$terms = get_the_terms( $post_id, 'tool_category' );
	if ( ! $terms || is_wp_error( $terms ) ) { return ''; }

	if ( $prefer_top_slug ) {
		foreach ( $terms as $t ) {
			$top = $t->parent ? get_term( $t->parent, 'tool_category' ) : $t;
			if ( $top && ! is_wp_error( $top ) && $top->slug === $prefer_top_slug ) {
				return $t->slug;
			}
		}
	}

	foreach ( $terms as $t ) {
		if ( 0 === (int) $t->parent ) { return $t->slug; }
	}

	/* No top-level term is assigned, only sub-categories. Returning the child
	   slug here — which is what this used to do — put values like
	   "motion-graphics-animation" and "component-libraries" into the card's
	   data-discipline attribute. The browse filter matches against the nine
	   top-level disciplines, so those 39 tools matched no filter button at all
	   and silently vanished whenever a visitor narrowed by discipline.

	   Walk up to the top-level ancestor instead, so a tool tagged only
	   "motion-graphics-animation" still filters correctly under its parent
	   discipline. Guarded against a malformed term loop. */
	$t    = $terms[0];
	$hops = 0;
	while ( $t && ! is_wp_error( $t ) && (int) $t->parent && $hops < 10 ) {
		$parent = get_term( (int) $t->parent, 'tool_category' );
		if ( ! $parent || is_wp_error( $parent ) ) { break; }
		$t = $parent;
		$hops++;
	}
	return ( $t && ! is_wp_error( $t ) ) ? $t->slug : $terms[0]->slug;
}

/* ------------------------------------------- suppress duplicate page title */
/* The Hostinger theme's block template prints a core/post-title <h1> above the
   content. Every Elementor page here already supplies its own <h1> via the
   Page Hero widget, so the template title is both a visible duplicate heading
   ("All Tools" sitting above "Browse every tool") and a second <h1> competing
   with the real one for ranking. Scoped to Elementor-built pages only —
   blog posts, tool pages and taxonomy archives all render a single correct
   <h1> already and must keep it. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/post-title' !== ( $block['blockName'] ?? '' ) ) { return $html; }
	if ( ! is_singular( 'page' ) ) { return $html; }
	if ( ! get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) { return $html; }
	return '';
}, 10, 2 );

/* -------------------------------------------------------------- card markup */

/* Deterministic pastel hue per tool, so every card gets its own cover tint and
   the grid reads as colourful rather than 400 identical white rectangles.
   Derived from the slug via crc32, so a given tool always keeps the same
   colour across page loads and pagination — a random hue would make cards
   appear to "change colour" as you browse, which reads as a bug.
   Values are nudged away from the 55-90 band (muddy yellow-greens at these
   light levels) to keep every tint looking deliberate. */
function tdt_tool_hue( $post_id ) {
	$h = crc32( get_post_field( 'post_name', $post_id ) ?: (string) $post_id ) % 360;
	if ( $h >= 55 && $h <= 90 ) { $h = ( $h + 60 ) % 360; }
	return $h;
}

function tdt_tool_card( $post_id, $sponsored = false, $context_discipline = '', $direct = false, $force_out = false ) {
	$title   = get_the_title( $post_id );
	$link    = get_permalink( $post_id );
	$summary = get_post_meta( $post_id, 'tool_summary', true );
	if ( ! $summary ) { $summary = get_the_excerpt( $post_id ); }
	$price   = get_post_meta( $post_id, 'tool_price', true );
	$model   = get_post_meta( $post_id, 'tool_pricing_model', true );
	$url     = get_post_meta( $post_id, 'tool_url', true );
	$deal    = get_post_meta( $post_id, 'tool_discount_code', true );
	$disc    = tdt_discipline_slug( $post_id, $context_discipline );

	// Referral picks: when the card is asked for a DIRECT link, a monetised
	// tool links straight to its outbound (affiliate) URL instead of the
	// directory page. Non-monetised tools keep their directory link, so the
	// section still works when a tool has no referral programme.
	$is_external = false;
	if ( $direct ) {
		$out = function_exists( 'tdt_outbound_url' ) ? tdt_outbound_url( $post_id ) : '';
		if ( $out && ( $force_out || $out !== $url ) ) {
			$link        = $out;
			$is_external = true;
		}
	}

	$thumb = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
	$logo  = $thumb ? $thumb : tdt_logo_url( $url );

	// Our own tools all point at thedesigntools.site, so the favicon chain
	// returns THIS site's icon for every one of them — ten cards on
	// /free-tools/ wearing the same purple mark, which tells the reader
	// nothing and makes the row unscannable. Fall through to the monogram
	// instead: tdt_tool_hue() already gives each tool its own stable tint, so
	// the letter tiles read as ten different tools. A featured image set on
	// the tool still wins, as it does everywhere else.
	$in_house = (bool) get_post_meta( $post_id, 'tool_in_house', true );
	if ( ! $thumb && $in_house ) { $logo = ''; }

	ob_start(); ?>
	<article class="tdt-card<?php echo $sponsored ? ' tdt-card--sponsored' : ''; ?>" data-discipline="<?php echo esc_attr( $disc ); ?>"
	         data-oss="<?php echo get_post_meta( $post_id, 'tool_open_source', true ) ? '1' : '0'; ?>"
	         data-no-signup="<?php echo get_post_meta( $post_id, 'tool_no_signup', true ) ? '1' : '0'; ?>"
	         data-model="<?php echo esc_attr( $model ); ?>"
	         data-name="<?php echo esc_attr( strtolower( $title ) ); ?>">
		<a class="tdt-card__link" href="<?php echo esc_url( $link ); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener nofollow sponsored"' : ''; ?>>
			<div class="tdt-card__cover" style="--tint:<?php echo (int) tdt_tool_hue( $post_id ); ?>">
				<?php
				$initial = mb_strtoupper( mb_substr( $title, 0, 1 ) );
				// One letter is enough to tell 550 third-party tools apart,
				// because almost all of them keep a real favicon. Ours never
				// do, so they all fall to the monogram — and four of the ten
				// are "C" (CMF, Colour Contrast, Colour Palette, CSS), which
				// is no better than the identical favicons it replaced. Two
				// initials separate them: CM, CC, CP, CS.
				if ( $in_house ) {
					$words = preg_split( '/[\s\-–—]+/u', trim( $title ), -1, PREG_SPLIT_NO_EMPTY );
					if ( count( $words ) > 1 ) {
						$initial = mb_strtoupper( mb_substr( $words[0], 0, 1 ) . mb_substr( $words[1], 0, 1 ) );
					}
				}
				?>
				<span class="tdt-card__logo<?php echo $logo ? '' : ' no-logo'; ?><?php echo mb_strlen( $initial ) > 1 ? ' tdt-card__logo--duo' : ''; ?>"
				      data-initial="<?php echo esc_attr( $initial ); ?>">
					<?php if ( $logo ) : ?>
						<?php // Falls back to the alternate icon service once, then to the monogram. ?>
						<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $title ); ?> logo"
						     width="40" height="40" loading="lazy" decoding="async"
						     <?php if ( ! $thumb && $url ) : ?>data-fb="<?php echo esc_url( tdt_logo_url_alt( $url ) ); ?>"<?php endif; ?>
						     onerror="if(this.dataset.fb){this.src=this.dataset.fb;this.dataset.fb='';}else{this.parentNode.classList.add('no-logo');this.remove();}">
					<?php endif; ?>
				</span>
				<span class="tdt-card__tags">
					<?php
					if ( $sponsored ) { echo '<span class="tdt-tag tdt-tag--sponsored">Sponsored</span>'; }
					if ( get_post_meta( $post_id, 'tool_in_house', true ) ) {
						echo '<span class="tdt-tag tdt-tag--inhouse" title="Built and run by The Design Tools">In-House</span>';
					}
					if ( get_post_meta( $post_id, 'tool_open_source', true ) ) {
						$lic = get_post_meta( $post_id, 'tool_license', true );
						echo '<span class="tdt-tag tdt-tag--oss" title="' . esc_attr( $lic ? 'Open source — ' . $lic : 'Open source' ) . '">Open source</span>';
					}
				if ( $deal ) { echo '<span class="tdt-tag tdt-tag--deal">Deal</span>'; }
				// Step 1: verified / price-changed badge from Link Health +
				// price-verify data. Guarded so cards keep rendering if that
				// snippet is ever deactivated.
				if ( function_exists( 'tdt_verified_badge' ) ) { echo tdt_verified_badge( $post_id ); } // phpcs:ignore
				?>
				</span>
			</div>
			<div class="tdt-card__body">
				<h3 class="tdt-card__title"><?php echo esc_html( $title ); ?></h3>
				<p class="tdt-card__desc"><?php echo esc_html( wp_trim_words( $summary, 18 ) ); ?></p>
				<span class="tdt-card__foot">
					<?php echo tdt_price_badge( $model, $price ); // phpcs:ignore ?>
					<?php
					// Read-only here: the whole card is already one big <a>, so a
					// clickable vote control can't live inside it — that's on the
					// single tool page instead (snippet_tool_votes.php). Hidden at
					// zero rather than showing "0" on every one of 578 cards.
					$votes = (int) get_post_meta( $post_id, 'tool_votes', true );
					if ( $votes > 0 ) : ?>
						<span class="tdt-tag tdt-tag--votes" title="<?php echo esc_attr( $votes . ' vote' . ( 1 === $votes ? '' : 's' ) ); ?>">&#9650; <?php echo (int) $votes; ?></span>
					<?php endif; ?>
					<span class="tdt-card__arrow" aria-hidden="true">&rarr;</span>
				</span>
			</div>
		</a>
	</article>
	<?php
	return ob_get_clean();
}

/* --------------------------------------------------------------- shortcodes */


/* ---- Toools.design-inspired landing hero + category tiles ----
   Left-aligned headline + floating logo cluster + a grid of category tiles.
   Used by the homepage to mirror the discover-first layout of toools.design
   while keeping the site's own type system and WCAG-tuned tokens. */

/* ---- Discipline category tile grid (the card UI kept from the landing refresh) ----
   A clean grid of rounded tiles, each with an icon + name + tool count, linking to
   its discipline. Kept standalone so it can be dropped anywhere without the hero. */

/* ---- Homepage: append category tiles after the hero ----
   Elementor replaces the_content with its rendered HTML, and its internal
   document cache made a tiles widget added via REST unreliable to render.
   Appending at priority 100 guarantees the tile grid appears right after the
   hero on the front page without depending on Elementor's widget cache. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! is_front_page() || ! in_the_loop() || ! is_main_query() ) { return $content; }
	// The homepage renders the tiles via the Elementor widget (tdt_category_tiles).
	// When the widget is present in the page's Elementor data, skip the append
	// here so the grid is not rendered a second time at the end of the content.
	if ( is_singular() ) {
		$edata = get_post_meta( get_the_ID(), '_elementor_data', true );
		if ( is_string( $edata ) && strpos( $edata, 'tdt_category_tiles' ) !== false ) { return $content; }
	}
	$tiles = do_shortcode( '[tdt_category_tiles]' );
	if ( $tiles ) { $content .= $tiles; }
	return $content;
}, 100 );

add_shortcode( 'tdt_category_tiles', function () {
	$cats = get_terms( array( 'taxonomy' => 'tool_category', 'hide_empty' => true, 'number' => 12, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( ! $cats ) { return ''; }
	ob_start(); ?>
	<div class="tdt-cat-tiles" style="max-width:var(--max);margin-left:auto;margin-right:auto;padding:0 var(--gutter)">
		<?php foreach ( $cats as $i => $t ) : $hue = 200 + ( $i * 26 ); ?>
			<a class="tdt-cat-tile" href="<?php echo esc_url( home_url( '/discipline/' . $t->slug . '/' ) ); ?>" style="--tint:<?php echo (int) $hue; ?>">
				<span class="tdt-cat-tile__icon" aria-hidden="true"><?php echo tdt_cat_icon_svg( $t->slug ); ?></span>
				<span class="tdt-cat-tile__label"><?php echo esc_html( $t->name ); ?></span>
				<span class="tdt-cat-tile__count"><?php echo (int) tdt_discipline_tool_count( $t ); ?> tools</span>
			</a>
		<?php endforeach; ?>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

add_shortcode( 'toools_hero', function () {
	$tools = get_posts( array( 'post_type' => 'tool', 'post_status' => 'publish', 'posts_per_page' => 9, 'orderby' => 'rand' ) );
	$logos = array();
	foreach ( (array) $tools as $t ) {
		$icon = get_the_post_thumbnail_url( $t->ID, 'thumbnail' );
		$logos[] = array( 'url' => get_permalink( $t->ID ), 'img' => $icon, 'name' => get_the_title( $t->ID ) );
	}
	$cats = get_terms( array( 'taxonomy' => 'tool_category', 'hide_empty' => true, 'number' => 12, 'orderby' => 'count', 'order' => 'DESC' ) );
	$tiles = array();
	foreach ( (array) $cats as $c ) { $tiles[] = array( 'name' => $c->name, 'slug' => $c->slug, 'count' => tdt_discipline_tool_count( $c ) ); }
	$n = wp_count_posts( 'tool' ); $n = $n ? (int) $n->publish : 0;
	ob_start(); ?>
	<div class="tdt-hero-wrap">
	<div class="tdt-hero tdt-hero--toools">
		<div class="tdt-hero-copy">
			<span class="tdt-pill tdt-pill--live"><span class="tdt-pill__dot"></span><?php echo (int) $n; ?>+ tools, reviewed by hand</span>
			<h1>Every tool.<br>Every discipline.<br>One place.</h1>
			<p class="tdt-hero-lede">A hand-curated directory for product, graphic and industrial designers, architects and creative directors — every tool reviewed honestly, with its drawbacks, not just its strengths.</p>
			<div class="tdt-hero-ctas">
				<a class="tdt-btn tdt-btn--lg" href="/tools/">Browse all <?php echo (int) $n; ?> tools</a>
				<a class="tdt-btn tdt-btn--ghost" href="/blog/">Read the blog</a>
			</div>
		</div>
		<div class="tdt-hero-logo-cluster">
			<?php foreach ( $logos as $l ) : ?>
				<a class="tdt-mini-logo" href="<?php echo esc_url( $l['url'] ); ?>" title="<?php echo esc_attr( $l['name'] ); ?>">
					<?php if ( $l['img'] ) : ?><img src="<?php echo esc_url( $l['img'] ); ?>" alt="" loading="lazy"><?php else : ?><?php echo esc_html( mb_substr( $l['name'], 0, 2 ) ); ?><?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php if ( $tiles ) : ?>
	<div class="tdt-cat-tiles" style="max-width:var(--max);margin-left:auto;margin-right:auto;padding:0 var(--gutter)">
		<?php foreach ( $tiles as $i => $t ) : $hue = 200 + ( $i * 26 ); ?>
			<a class="tdt-cat-tile" href="<?php echo esc_url( home_url( '/discipline/' . $t['slug'] . '/' ) ); ?>" data-hue="<?php echo (int) $hue; ?>" style="--tint:<?php echo (int) $hue; ?>">
				<span class="tdt-cat-tile__icon" aria-hidden="true"><?php echo tdt_cat_icon_svg( $t['slug'] ); ?></span>
				<span class="tdt-cat-tile__label"><?php echo esc_html( $t['name'] ); ?></span>
				<span class="tdt-cat-tile__count"><?php echo (int) $t['count']; ?> tools</span>
			</a>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

function tdt_cat_icon( $slug ) {
	$map = array(
		'graphic-design' => '✦', 'web-builders-no-code' => '◆', 'digital-product-design' => '◈',
		'design-systems-ui-kits' => '▣', 'physical-product-design' => '⬡', 'architecture' => '⌂',
		'ai-vibe-coding' => '⌘', '3d-cad-modeling' => '∿', 'motion-graphics-animation' => '▶',
		'typography-font-tools' => 'T', 'vector-graphics-illustration' => '✎',
		'learning-certification' => '✦', 'user-research-testing' => '◉', 'wireframing-prototyping' => '▭',
		'cross-discipline-workflow' => '⇄', 'collaboration-whiteboarding' => '❖',
		'color-palette-tools' => '◐', 'mockup-presentation-tools' => '▤', 'visual-site-builders' => '◫',
		'parametric-generative-design' => '∿', 'materials-cmf' => '◧', 'image-editing-raster-art' => '▧',
	);
	return $map[ $slug ] ?? '●';
}

function tdt_cat_icon_svg( $slug ) {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>';
	$icons = array(
		'graphic-design' => '<path d="M15.707 21.293a1 1 0 0 1-1.414 0l-1.586-1.586a1 1 0 0 1 0-1.414l5.586-5.586a1 1 0 0 1 1.414 0l1.586 1.586a1 1 0 0 1 0 1.414z"/><path d="m18 13-1.375-6.874a1 1 0 0 0-.746-.776L3.235 2.028a1 1 0 0 0-1.207 1.207L5.35 15.879a1 1 0 0 0 .776.746L13 18"/><path d="m2.3 2.3 7.286 7.286"/><circle cx="11" cy="11" r="2"/>',
		'cross-discipline-workflow' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'physical-product-design' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
		'digital-product-design' => '<rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><path d="M12 18h.01"/>',
		'design-systems-ui-kits' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
		'learning-certification' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
		'ai-vibe-coding' => '<path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>',
		'web-builders-no-code' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><path d="M2 12h20"/>',
		'architecture' => '<line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/>',
		'courses-tutorials' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
		'3d-cad-modeling' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
		'ai-image-video' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
		'motion-graphics-animation' => '<polygon points="6 3 20 12 6 21 6 3"/>',
		'typography-font-tools' => '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
		'vector-graphics-illustration' => '<path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/>',
		'user-research-testing' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
		'wireframing-prototyping' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
		'collaboration-whiteboarding' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'color-palette-tools' => '<path d="M18.37 2.63 14 7l-1.59-1.59a2 2 0 0 0-2.82 0L8 7l9 9 1.59-1.59a2 2 0 0 0 0-2.82L17 10l4.37-4.37a2.12 2.12 0 1 0-3-3Z"/><path d="M9 8c-2 3-4 3.5-7 4l8 10c2-1 6-5 6-7"/><path d="M14.5 17.5 4.5 15"/>',
		'mockup-presentation-tools' => '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>',
		'visual-site-builders' => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
		'parametric-generative-design' => '<path d="M8.3 10a.7.7 0 0 1-.626-1.079L11.4 3a.7.7 0 0 1 1.198-.043L16.3 8.9a.7.7 0 0 1-.572 1.1Z"/><rect x="3" y="14" width="7" height="7" rx="1"/><circle cx="17.5" cy="17.5" r="3.5"/>',
		'materials-cmf' => '<path d="M7.5 4.27l9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
		'image-editing-raster-art' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
	);
	$body = $icons[ $slug ] ?? '<circle cx="12" cy="12" r="9"/>';
	return sprintf( $svg, $body );
}


add_shortcode( 'tools_grid', function ( $atts ) {
	$a = shortcode_atts( array(
		'discipline' => '',
		'limit'      => 8,
		'orderby'    => 'title',
		'order'      => 'ASC',
	), $atts );

	$args = array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $a['limit'],
		'orderby'        => $a['orderby'],
		'order'          => $a['order'],
	);
	if ( $a['discipline'] ) {
		$args['tax_query'] = array( array(
			'taxonomy' => 'tool_category',
			'field'    => 'slug',
			'terms'    => explode( ',', $a['discipline'] ),
		) );
	}
	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) { return ''; }

	$out = '<div class="tdt-grid">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$out .= tdt_tool_card( get_the_ID() );
	}
	wp_reset_postdata();
	return $out . '</div>';
} );

/* Six page bodies (invoice generator, CMF sheet, colour tools, alternatives,
   newsletter) hand-wrote "browse the directory of 473 tools" as a literal
   number in a link. Every one of those went stale the moment the directory
   grew, silently, since nothing about editing a tool trips a check on prose
   elsewhere on the site. This shortcode is the fix going forward: drop
   [tool_count] into copy instead of a number, and it can't rot again. */
add_shortcode( 'tool_count', function () {
	$tools = wp_count_posts( 'tool' );
	return (string) ( $tools ? (int) $tools->publish : 0 );
} );

add_shortcode( 'tool_stats', function ( $atts ) {
	$tools = wp_count_posts( 'tool' );
	$n     = $tools ? (int) $tools->publish : 0;
	$terms = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => false ) );
	$d     = is_wp_error( $terms ) ? 5 : count( $terms );

	// Framed around the curation standard rather than raw volume — anyone
	// can scrape a bigger list; the promise here is that a person actually
	// assessed each entry and wrote down its downsides.
	// Numbers stay computed — they must never drift from reality. Only the
	// labels and the third stat are editable.
	$a = shortcode_atts( array(
		'label_tools'       => 'Hand-reviewed tools',
		'label_disciplines' => 'Disciplines covered',
		'third_value'       => 'Zero',
		'third_label'       => 'Pay-to-list entries',
	), $atts );
	return '<div class="tdt-stats">'
		. '<div class="tdt-stat"><b>' . $n . '</b><span>' . esc_html( $a['label_tools'] ) . '</span></div>'
		. '<div class="tdt-stat"><b>' . $d . '</b><span>' . esc_html( $a['label_disciplines'] ) . '</span></div>'
		. '<div class="tdt-stat"><b>' . esc_html( $a['third_value'] ) . '</b><span>' . esc_html( $a['third_label'] ) . '</span></div>'
		. '</div>';
} );

// Short trust statement for the homepage — states the editorial standard
// plainly so the quality claim is verifiable rather than just asserted.
add_shortcode( 'quality_note', function ( $atts ) {
	// Editable from the Elementor widget rather than locked in code. The
	// default is the exact previous wording, so existing pages are unchanged
	// until someone deliberately edits them.
	$a = shortcode_atts( array(
		'text' => 'Every tool here was assessed individually and written up with its '
			. '<strong>drawbacks as well as its strengths</strong>. Nobody can buy a listing. '
			. 'Sponsored placements exist, but they are labelled <em>Sponsored</em> and kept '
			. 'separate from the directory itself.',
	), $atts );
	// Limited tags only — this is a trust statement, not a place for markup.
	$allowed = array( 'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'a' => array( 'href' => array() ) );
	return '<p class="tdt-quality-note">' . wp_kses( $a['text'], $allowed ) . '</p>';
} );

// Full browsable directory with client-side filtering.
/* --------------------------------------------- AJAX-paginated browse API */
// The full directory used to render all 421+ cards into every page load
// (500KB+ of markup most visitors never scrolled to). This serves cards in
// pages of 48 so the initial load is light; [tools_browse] below calls it
// on search/filter and "load more" instead of filtering a giant pre-rendered
// DOM client-side.
add_filter( 'posts_search', function ( $search, $query ) {
	if ( ! $query->get( 'tdt_title_only' ) || empty( $search ) ) { return $search; }
	global $wpdb;
	$term = $query->get( 's' );
	return $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s ", '%' . $wpdb->esc_like( $term ) . '%' );
}, 10, 2 );

// Sort by a numeric meta value without dropping tools that lack it: they
// sort last (empty string counts as missing, so "quote" tools with a blank
// price no longer pose as $0). Title breaks ties. Used by /tdt/v1/browse.
add_filter( 'posts_orderby', function ( $orderby, $query ) {
	$om = $query->get( 'tdt_order_meta' );
	if ( ! is_array( $om ) || 2 !== count( $om ) ) { return $orderby; }
	global $wpdb;
	$dir = ( 'DESC' === strtoupper( (string) $om[1] ) ) ? 'DESC' : 'ASC';
	$sub = $wpdb->prepare(
		"(SELECT CAST(NULLIF(pm.meta_value, '') AS DECIMAL(20,4)) FROM {$wpdb->postmeta} pm WHERE pm.post_id = {$wpdb->posts}.ID AND pm.meta_key = %s LIMIT 1)",
		(string) $om[0]
	);
	return "{$sub} IS NULL ASC, {$sub} {$dir}, {$wpdb->posts}.post_title ASC";
}, 10, 2 );

/* ----------------------------------------------- browse v2 (19 Sep 2026)
   The directory filters were rebuilt after a usability audit. What was wrong:
   search matched tool NAMES only ("heatmap" found 0 tools on Digital Product
   Design, where 13 are about heatmaps); price was three overlapping controls
   (Free chip 14, "Has free plan" toggle 45, slider at $0 also 45); counts
   never reflected the other filters, so a choice leading to zero results
   looked the same as one leading to 40.

   One state shape now feeds the result query, the option counts in the
   filter panel and the "13 of 62 tools" line, so none of them can disagree.
   tdt_bx_state() also folds every older URL form (?free_plan=1,
   ?has_free_plan=1, ?pricing=freemium / subscription / one-time / quote)
   into the new one, so shared links keep working. */
function tdt_bx_state( $src ) {
	$src = is_array( $src ) ? $src : array();
	$get = function ( $k ) use ( $src ) {
		return isset( $src[ $k ] ) && is_scalar( $src[ $k ] ) ? (string) $src[ $k ] : '';
	};
	$disc = array_values( array_filter( array_map( 'sanitize_title', explode( ',', sanitize_text_field( $get( 'discipline' ) ) ) ) ) );
	if ( in_array( 'all', $disc, true ) ) { $disc = array(); }
	$pricing = sanitize_key( $get( 'pricing' ) );
	if ( '1' === $get( 'has_free_plan' ) || '1' === $get( 'free_plan' ) || 'freemium' === $pricing ) { $pricing = 'freeplan'; }
	if ( in_array( $pricing, array( 'subscription', 'one-time', 'quote' ), true ) ) { $pricing = 'paid'; }
	if ( ! in_array( $pricing, array( 'free', 'freeplan', 'paid' ), true ) ) { $pricing = 'all'; }
	// Price slider: 100 is its top stop ("Any"), i.e. no cap.
	$pm = $get( 'price_max' );
	$pm = ( '' === $pm ) ? null : max( 0, (float) $pm );
	if ( null !== $pm && $pm >= 100 ) { $pm = null; }
	$plat = array_values( array_filter( array_map( 'trim', array_map( 'sanitize_text_field', explode( ',', $get( 'platform' ) ) ) ) ) );
	return array(
		'q'           => trim( sanitize_text_field( $get( 'q' ) ) ),
		'disciplines' => $disc,
		'pricing'     => $pricing,
		'price_max'   => $pm,
		'platforms'   => $plat,
		'oss'         => '1' === $get( 'open_source' ),
		'no_signup'   => '1' === $get( 'no_signup' ),
		'sort'        => sanitize_key( $get( 'sort' ) ),
		'page'        => max( 1, (int) $get( 'page' ) ),
	);
}

// Search words, lower-cased, at most six. A trailing "s" is dropped from
// longer words so "heatmaps" finds "heatmap" and the reverse — cheap and
// predictable, which matters more here than clever.
function tdt_bx_words( $q ) {
	$words = preg_split( '/\s+/u', mb_strtolower( trim( (string) $q ) ), -1, PREG_SPLIT_NO_EMPTY );
	$out   = array();
	foreach ( array_slice( (array) $words, 0, 6 ) as $w ) {
		if ( mb_strlen( $w ) > 4 && 's' === mb_substr( $w, -1 ) ) { $w = mb_substr( $w, 0, -1 ); }
		if ( mb_strlen( $w ) >= 2 ) { $out[] = $w; }
	}
	return $out;
}

// Every word must appear in the name, the card summary, the excerpt or one
// of the tool's category names. Hooked on posts_search, which WP_Query runs
// even without "s" set, so WordPress's own search ordering never kicks in.
add_filter( 'posts_search', function ( $search, $query ) {
	$q = $query->get( 'tdt_bx_search' );
	if ( ! $q ) { return $search; }
	$words = tdt_bx_words( $q );
	if ( ! $words ) { return $search; }
	global $wpdb;
	$sql = '';
	foreach ( $words as $w ) {
		$like = '%' . $wpdb->esc_like( $w ) . '%';
		$sql .= $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s"
			. " OR {$wpdb->posts}.ID IN ( SELECT bxm.post_id FROM {$wpdb->postmeta} bxm WHERE bxm.meta_key = 'tool_summary' AND bxm.meta_value LIKE %s )"
			. " OR {$wpdb->posts}.ID IN ( SELECT bxr.object_id FROM {$wpdb->term_relationships} bxr"
			. " INNER JOIN {$wpdb->term_taxonomy} bxt ON bxt.term_taxonomy_id = bxr.term_taxonomy_id"
			. " INNER JOIN {$wpdb->terms} bxn ON bxn.term_id = bxt.term_id"
			// Term names are stored HTML-encoded ("Audit &amp; Tools"), so
			// decode the ampersand or "amp" matches every such category.
			. " WHERE bxt.taxonomy = 'tool_category' AND REPLACE(bxn.name, '&amp;', '&') LIKE %s ) )",
			$like, $like, $like, $like
		);
	}
	return $sql;
}, 10, 2 );

// "Best match": exact name, name starts with, name contains, summary
// contains, then everything else (category-only matches); A–Z inside each.
add_filter( 'posts_orderby', function ( $orderby, $query ) {
	$q = $query->get( 'tdt_bx_relevance' );
	if ( ! $q ) { return $orderby; }
	global $wpdb;
	$q    = mb_strtolower( trim( (string) $q ) );
	$like = $wpdb->esc_like( $q );
	return $wpdb->prepare(
		"CASE WHEN LOWER({$wpdb->posts}.post_title) = %s THEN 0"
		. " WHEN {$wpdb->posts}.post_title LIKE %s THEN 1"
		. " WHEN {$wpdb->posts}.post_title LIKE %s THEN 2"
		. " WHEN ( SELECT bxs.meta_value FROM {$wpdb->postmeta} bxs WHERE bxs.post_id = {$wpdb->posts}.ID AND bxs.meta_key = 'tool_summary' LIMIT 1 ) LIKE %s THEN 3"
		. " ELSE 4 END ASC, {$wpdb->posts}.post_title ASC",
		$q, $like . '%', '%' . $like . '%', '%' . $like . '%'
	);
}, 10, 2 );

function tdt_bx_query_args( $st, $per_page = 48 ) {
	$args = array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $st['page'],
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	$sort = $st['sort'];
	if ( tdt_bx_words( $st['q'] ) ) {
		$args['tdt_bx_search'] = $st['q'];
		// Rank on the stemmed words, so "heatmaps" ranks like "heatmap".
		if ( '' === $sort || 'relevance' === $sort ) { $args['tdt_bx_relevance'] = implode( ' ', tdt_bx_words( $st['q'] ) ); }
	}
	// Meta sorts go through tdt_order_meta (posts_orderby filter above):
	// nothing is dropped, tools without the value sort last.
	if ( 'trending' === $sort ) {
		$args['tdt_order_meta'] = array( 'tool_votes', 'DESC' );
	} elseif ( 'newest' === $sort ) {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	} elseif ( 'price_asc' === $sort ) {
		$args['tdt_order_meta'] = array( 'tool_starting_price', 'ASC' );
	} elseif ( 'verified' === $sort ) {
		$args['tdt_order_meta'] = array( 'tdt_lh_checked', 'DESC' );
	}
	if ( $st['disciplines'] ) {
		$args['tax_query'] = array( array(
			'taxonomy' => 'tool_category', 'field' => 'slug', 'terms' => $st['disciplines'],
		) );
	}
	$meta = array();
	if ( 'free' === $st['pricing'] ) {
		$meta[] = array( 'key' => 'tool_pricing_model', 'value' => 'free' );
	} elseif ( 'freeplan' === $st['pricing'] ) {
		$meta[] = array( 'key' => 'tool_has_free_plan', 'value' => '1' );
	} elseif ( 'paid' === $st['pricing'] ) {
		$meta[] = array( 'key' => 'tool_pricing_model', 'value' => array( 'subscription', 'one-time', 'quote' ), 'compare' => 'IN' );
	}
	if ( $st['oss'] )       { $meta[] = array( 'key' => 'tool_open_source', 'value' => '1' ); }
	if ( $st['no_signup'] ) { $meta[] = array( 'key' => 'tool_no_signup', 'value' => '1' ); }
	if ( null !== $st['price_max'] ) {
		$meta[] = array( 'key' => 'tool_starting_price', 'value' => $st['price_max'], 'compare' => '<=', 'type' => 'NUMERIC' );
	}
	if ( $st['platforms'] ) {
		$plat = array( 'relation' => 'OR' );
		foreach ( $st['platforms'] as $p ) {
			$plat[] = array( 'key' => 'tool_platforms', 'value' => $p, 'compare' => 'LIKE' );
		}
		$meta[] = $plat;
	}
	if ( $meta ) {
		$meta['relation']   = 'AND';
		$args['meta_query'] = $meta;
	}
	return $args;
}

/* Option counts for the filter panel. Standard faceting: each option's count
   applies every OTHER filter, so it answers "how many would I see if I picked
   this". Computed in PHP over the search/lock base set (never more than the
   ~600 tools) with the same rules as tdt_bx_query_args() — including
   include_children for disciplines. Its "total" must equal the result
   query's found_posts for the same state; if the two ever differ, one of
   the two rule sets has drifted. */
function tdt_bx_facets( $st, $with_disc ) {
	$plats = function_exists( 'tdt_platform_choices' ) ? array_keys( tdt_platform_choices() ) : array( 'Web' );
	$out   = array(
		'price'      => array( 'all' => 0, 'free' => 0, 'freeplan' => 0, 'paid' => 0 ),
		'platform'   => array_fill_keys( $plats, 0 ),
		'oss'        => 0,
		'discipline' => array(),
		'total'      => 0,
	);
	$base = array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	);
	if ( tdt_bx_words( $st['q'] ) ) { $base['tdt_bx_search'] = $st['q']; }
	if ( $st['no_signup'] ) { $base['meta_query'] = array( array( 'key' => 'tool_no_signup', 'value' => '1' ) ); }
	$bq  = new WP_Query( $base );
	$ids = array_map( 'intval', (array) $bq->posts );
	if ( $with_disc ) {
		$top = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => true ) );
		if ( ! is_wp_error( $top ) ) { foreach ( $top as $t ) { $out['discipline'][ $t->slug ] = 0; } }
	}
	if ( ! $ids ) { return $out; }

	update_meta_cache( 'post', $ids );
	$by_id = array();
	$all_t = get_terms( array( 'taxonomy' => 'tool_category', 'hide_empty' => false ) );
	if ( ! is_wp_error( $all_t ) ) { foreach ( $all_t as $t ) { $by_id[ (int) $t->term_id ] = $t; } }
	$slugs = array();
	$rels  = wp_get_object_terms( $ids, 'tool_category', array( 'fields' => 'all_with_object_id' ) );
	if ( ! is_wp_error( $rels ) ) {
		foreach ( $rels as $r ) {
			$tid   = (int) $r->term_id;
			$guard = 0;
			while ( $tid && isset( $by_id[ $tid ] ) && $guard++ < 8 ) {
				$slugs[ (int) $r->object_id ][ $by_id[ $tid ]->slug ] = true;
				$tid = (int) $by_id[ $tid ]->parent;
			}
		}
	}

	$paid_models = array( 'subscription', 'one-time', 'quote' );
	foreach ( $ids as $id ) {
		$model = (string) get_post_meta( $id, 'tool_pricing_model', true );
		$os    = '1' === (string) get_post_meta( $id, 'tool_open_source', true );
		$pl    = (string) get_post_meta( $id, 'tool_platforms', true );
		$s     = isset( $slugs[ $id ] ) ? $slugs[ $id ] : array();
		$m     = array(
			'all'      => true,
			'free'     => 'free' === $model,
			'freeplan' => '1' === (string) get_post_meta( $id, 'tool_has_free_plan', true ),
			'paid'     => in_array( $model, $paid_models, true ),
		);

		$ok_price = ! empty( $m[ $st['pricing'] ] );
		$ok_disc  = ! $st['disciplines'];
		foreach ( $st['disciplines'] as $d ) { if ( isset( $s[ $d ] ) ) { $ok_disc = true; break; } }
		// Same as the NUMERIC meta compare: the key must exist, '' reads as 0.
		$ok_pm = ( null === $st['price_max'] )
			|| ( metadata_exists( 'post', $id, 'tool_starting_price' ) && (float) get_post_meta( $id, 'tool_starting_price', true ) <= $st['price_max'] );
		$ok_plat = ! $st['platforms'];
		foreach ( $st['platforms'] as $p ) { if ( false !== stripos( $pl, $p ) ) { $ok_plat = true; break; } }
		$ok_oss = ! $st['oss'] || $os;

		if ( $ok_disc && $ok_pm && $ok_plat && $ok_oss ) {
			foreach ( $m as $k => $v ) { if ( $v ) { $out['price'][ $k ]++; } }
		}
		if ( $ok_disc && $ok_price && $ok_pm && $ok_oss ) {
			foreach ( $plats as $p ) { if ( false !== stripos( $pl, $p ) ) { $out['platform'][ $p ]++; } }
		}
		if ( $os && $ok_disc && $ok_price && $ok_pm && $ok_plat ) { $out['oss']++; }
		if ( $with_disc && $ok_price && $ok_pm && $ok_plat && $ok_oss ) {
			foreach ( array_keys( $out['discipline'] ) as $d ) { if ( isset( $s[ $d ] ) ) { $out['discipline'][ $d ]++; } }
		}
		if ( $ok_disc && $ok_price && $ok_pm && $ok_plat && $ok_oss ) { $out['total']++; }
	}
	return $out;
}

// A tool card that also says WHY it matched a search, when the name alone
// does not explain it, and marks the matched words in its description.
function tdt_bx_card( $id, $ctx, $words ) {
	$html = tdt_tool_card( $id, false, $ctx );
	if ( ! $words ) { return $html; }
	$title = mb_strtolower( get_the_title( $id ) );
	$miss  = array();
	foreach ( $words as $w ) { if ( false === mb_strpos( $title, $w ) ) { $miss[] = $w; } }
	if ( ! $miss ) { return $html; }

	$summary = (string) get_post_meta( $id, 'tool_summary', true );
	if ( '' === $summary ) { $summary = (string) get_post_field( 'post_excerpt', $id ); }
	$sum_l   = mb_strtolower( $summary );
	$in_desc = true;
	foreach ( $miss as $w ) { if ( false === mb_strpos( $sum_l, $w ) ) { $in_desc = false; break; } }
	$why = '';
	if ( $in_desc ) {
		$why = 'Found in the description';
	} else {
		$terms = wp_get_post_terms( $id, 'tool_category' );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$tname = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
				foreach ( $miss as $w ) {
					if ( false !== mb_stripos( $tname, $w ) ) { $why = 'In ' . $tname; break 2; }
				}
			}
		}
		if ( '' === $why ) { $why = 'Matches your search'; }
	}

	$alt = implode( '|', array_map( function ( $w ) { return preg_quote( $w, '/' ); }, $miss ) );
	return preg_replace_callback( '#(<p class="tdt-card__desc">)(.*?)(</p>)#s', function ( $m ) use ( $alt, $why ) {
		// Split out HTML entities first so a word can never be marked inside
		// "&amp;" and friends — the text here is already esc_html()'d.
		$parts = preg_split( '/(&[#a-zA-Z0-9]+;)/', $m[2], -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $i => $part ) {
			if ( $i % 2 ) { continue; }
			$parts[ $i ] = preg_replace( '/((?:' . $alt . ')[\p{L}\p{N}]*)/iu', '<mark>$1</mark>', $part );
		}
		return $m[1] . implode( '', $parts ) . $m[3] . '<span class="tdt-card__why">' . esc_html( $why ) . '</span>';
	}, $html, 1 );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/browse', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$st    = tdt_bx_state( $req->get_params() );
			$query = new WP_Query( tdt_bx_query_args( $st ) );
			$words = tdt_bx_words( $st['q'] );
			$ctx   = $st['disciplines'] ? $st['disciplines'][0] : '';
			$html  = '';
			foreach ( $query->posts as $p ) { $html .= tdt_bx_card( $p->ID, $ctx, $words ); }
			$out = array(
				'html'       => $html,
				'total'      => (int) $query->found_posts,
				'page'       => $st['page'],
				'totalPages' => (int) $query->max_num_pages,
			);
			if ( '1' === (string) $req->get_param( 'facets' ) ) {
				$out['facets'] = tdt_bx_facets( $st, '1' === (string) $req->get_param( 'facet_discipline' ) );
			}
			return $out;
		},
	) );
} );

add_shortcode( 'tools_browse', function ( $atts ) {
	// no_signup="1" / open_source="1" lock the grid to that set (the /no-signup/
	// and /open-source/ pages), the same way a discipline archive locks to its
	// term below. The lock is not a filter the visitor can remove.
	$a                 = shortcode_atts( array( 'no_signup' => '', 'open_source' => '' ), $atts );
	$locked_no_signup  = ( '1' === (string) $a['no_signup'] );
	$locked_oss        = ( '1' === (string) $a['open_source'] );
	$locked_discipline = '';
	$term              = null;
	if ( is_tax( 'tool_category' ) ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) { $locked_discipline = $term->slug; } else { $term = null; }
	}

	$st = tdt_bx_state( array(
		'discipline'  => $locked_discipline,
		'no_signup'   => $locked_no_signup ? '1' : '',
		'open_source' => $locked_oss ? '1' : '',
	) );
	// First 48 render server-side A–Z: a real, crawlable, no-JS baseline.
	// Search, filters and "load more" go through /tdt/v1/browse.
	$q = new WP_Query( tdt_bx_query_args( $st ) );
	if ( ! $q->have_posts() ) { return ''; }
	$facets     = tdt_bx_facets( $st, ! $locked_discipline );
	$base_total = max( (int) $facets['total'], (int) $q->found_posts );
	$has_more   = $q->max_num_pages > 1;

	$price_opts = array(
		'all'      => 'Any price',
		'free'     => 'Free',
		'freeplan' => 'Has a free plan',
		'paid'     => 'Paid only',
	);
	$platform_choices = function_exists( 'tdt_platform_choices' ) ? tdt_platform_choices() : array( 'Web' => 'Web' );
	// Most-used platforms first so the five shown before "Show more" are the
	// useful ones; the rest keep their original order.
	$plat_keys = array_keys( $platform_choices );
	usort( $plat_keys, function ( $x, $y ) use ( $facets, $plat_keys ) {
		$d = (int) $facets['platform'][ $y ] - (int) $facets['platform'][ $x ];
		return $d ? $d : array_search( $x, $plat_keys, true ) - array_search( $y, $plat_keys, true );
	} );

	$disciplines = array();
	if ( ! $locked_discipline ) {
		$disciplines = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => true, 'orderby' => 'name' ) );
		if ( is_wp_error( $disciplines ) ) { $disciplines = array(); }
	}
	$x_svg   = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
	// Block themes render the template (and so this shortcode) BEFORE
	// wp_head, so "did wp_head already link it" cannot be asked here. Ask
	// instead whether wp_head WILL link it on this page type.
	$css_now = empty( $GLOBALS['tdt_bx_css_done'] ) && ! tdt_bx_head_links_css();
	$GLOBALS['tdt_bx_css_done'] = true;

	ob_start();
	if ( $css_now ) { echo '<style id="tdt-browse-v2-inline">' . tdt_bx_css() . '</style>'; } // phpcs:ignore
	?>
	<div class="tdt-browse tdt-browse--v2"
	     data-endpoint="<?php echo esc_url( rest_url( 'tdt/v1/browse' ) ); ?>"
	     data-locked-discipline="<?php echo esc_attr( $locked_discipline ); ?>"
	     data-locked-no-signup="<?php echo $locked_no_signup ? '1' : '0'; ?>"
	     data-locked-oss="<?php echo $locked_oss ? '1' : '0'; ?>"
	     data-base-total="<?php echo (int) $base_total; ?>">
	<div class="tdt-bx-scrim" hidden></div>
	<div class="tdt-bx-layout">

	<aside class="tdt-bx-panel" id="tdt-bx-panel" aria-labelledby="tdt-bx-title" tabindex="-1">
		<div class="tdt-bx-panel__head">
			<h2 class="tdt-bx-panel__title" id="tdt-bx-title">Filters</h2>
			<button type="button" class="tdt-bx-linkbtn" data-bx-clear hidden>Clear all</button>
			<button type="button" class="tdt-bx-iconbtn" data-bx-close aria-label="Close filters"><?php echo $x_svg; // phpcs:ignore ?></button>
		</div>
		<div class="tdt-bx-panel__body">

			<div class="tdt-bx-group">
				<label class="tdt-bx-label" for="tdt-search">Search</label>
				<div class="tdt-bx-search">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
					<input type="search" id="tdt-search" placeholder="Try &ldquo;heatmap&rdquo; or &ldquo;Figma&rdquo;" autocomplete="off" aria-describedby="tdt-bx-search-hint">
				</div>
				<p class="tdt-bx-hint" id="tdt-bx-search-hint">Looks in names, descriptions and categories</p>
			</div>

			<?php if ( $disciplines ) : ?>
			<fieldset class="tdt-bx-group">
				<legend class="tdt-bx-label">Discipline</legend>
				<?php foreach ( $disciplines as $d ) : $n = (int) ( $facets['discipline'][ $d->slug ] ?? 0 ); ?>
				<label class="tdt-bx-opt<?php echo $n ? '' : ' is-zero'; ?>">
					<input type="checkbox" name="discipline" value="<?php echo esc_attr( $d->slug ); ?>" data-label="<?php echo esc_attr( $d->name ); ?>">
					<span class="tdt-bx-opt__name"><?php echo esc_html( $d->name ); ?></span>
					<span class="tdt-bx-opt__n" data-bx-count="discipline:<?php echo esc_attr( $d->slug ); ?>"><?php echo $n; ?></span>
				</label>
				<?php endforeach; ?>
			</fieldset>
			<?php endif; ?>

			<fieldset class="tdt-bx-group tdt-bx-group--price">
				<legend class="tdt-bx-label">Price</legend>
				<div class="tdt-bx-opts">
				<?php foreach ( $price_opts as $slug => $label ) : $n = (int) $facets['price'][ $slug ]; ?>
				<label class="tdt-bx-opt<?php echo $n ? '' : ' is-zero'; ?>">
					<input type="radio" name="tdt-price" value="<?php echo esc_attr( $slug ); ?>"<?php checked( 'all', $slug ); ?>>
					<span class="tdt-bx-opt__name"><?php echo esc_html( $label ); ?></span>
					<span class="tdt-bx-opt__n" data-bx-count="price:<?php echo esc_attr( $slug ); ?>"><?php echo $n; ?></span>
				</label>
				<?php endforeach; ?>
				</div>
				<div class="tdt-bx-range">
					<div class="tdt-bx-range__top">
						<label for="tdt-price-max">Max monthly price</label>
						<span id="tdt-price-max-val">Any</span>
					</div>
					<input type="range" id="tdt-price-max" min="0" max="100" step="5" value="100" aria-describedby="tdt-price-max-val">
				</div>
			</fieldset>

			<fieldset class="tdt-bx-group" data-bx-more-group>
				<legend class="tdt-bx-label">Works on</legend>
				<?php foreach ( $plat_keys as $i => $slug ) : $n = (int) $facets['platform'][ $slug ]; ?>
				<label class="tdt-bx-opt<?php echo $n ? '' : ' is-zero'; ?><?php echo $i >= 5 ? ' tdt-bx-opt--more' : ''; ?>">
					<input type="checkbox" name="platform" value="<?php echo esc_attr( $slug ); ?>">
					<span class="tdt-bx-opt__name"><?php echo esc_html( $platform_choices[ $slug ] ); ?></span>
					<span class="tdt-bx-opt__n" data-bx-count="platform:<?php echo esc_attr( $slug ); ?>"><?php echo $n; ?></span>
				</label>
				<?php endforeach; ?>
				<?php if ( count( $plat_keys ) > 5 ) : ?>
				<button type="button" class="tdt-bx-linkbtn tdt-bx-more" aria-expanded="false" data-more="Show <?php echo count( $plat_keys ) - 5; ?> more">Show <?php echo count( $plat_keys ) - 5; ?> more</button>
				<?php endif; ?>
			</fieldset>

			<?php if ( ! $locked_oss ) : ?>
			<div class="tdt-bx-group">
				<span class="tdt-bx-label" aria-hidden="true">Licence</span>
				<label class="tdt-bx-opt tdt-bx-switch<?php echo $facets['oss'] ? '' : ' is-zero'; ?>">
					<input type="checkbox" id="tdt-oss" role="switch">
					<span class="tdt-bx-switch__track" aria-hidden="true"></span>
					<span class="tdt-bx-opt__name">Open source only</span>
					<span class="tdt-bx-opt__n" data-bx-count="oss"><?php echo (int) $facets['oss']; ?></span>
				</label>
			</div>
			<?php endif; ?>

			<?php if ( $locked_discipline ) :
				$others = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => true, 'orderby' => 'name' ) );
				$here   = ( $term && $term->parent ) ? (int) $term->parent : ( $term ? (int) $term->term_id : 0 );
				if ( ! is_wp_error( $others ) && $others ) : ?>
			<div class="tdt-bx-group tdt-bx-group--other">
				<span class="tdt-bx-label" aria-hidden="true">Other disciplines</span>
				<details class="tdt-bx-pick">
					<summary>Pick a discipline<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
					<ul>
					<?php foreach ( $others as $o ) : $cur = ( (int) $o->term_id === $here ); ?>
						<li><a href="<?php echo esc_url( get_term_link( $o ) ); ?>"<?php echo $cur ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $o->name ); ?><span><?php echo (int) tdt_discipline_tool_count( $o ); ?></span></a></li>
					<?php endforeach; ?>
					</ul>
				</details>
			</div>
			<?php endif; endif; ?>

		</div>
		<div class="tdt-bx-panel__foot">
			<button type="button" class="tdt-bx-show" data-bx-close>Show <?php echo (int) $base_total; ?> tools</button>
		</div>
	</aside>

	<div class="tdt-bx-main">
		<div class="tdt-bx-head">
			<button type="button" class="tdt-bx-open" aria-controls="tdt-bx-panel" aria-expanded="false">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
				Filters<span class="tdt-bx-open__n" hidden></span>
			</button>
			<p class="tdt-count tdt-bx-count" id="tdt-count" role="status" aria-live="polite"><strong><?php echo (int) $base_total; ?></strong> tools</p>
			<div class="tdt-bx-sort">
				<label for="tdt-sort">Sort by</label>
				<span class="tdt-bx-select">
					<select id="tdt-sort">
						<option value="az">A–Z</option>
						<option value="newest">Newest</option>
						<option value="trending">Most popular</option>
						<option value="price_asc">Price: low to high</option>
						<option value="verified">Recently checked</option>
					</select>
				</span>
			</div>
		</div>
		<div class="tdt-bx-tags" hidden></div>
		<div class="tdt-grid" id="tdt-browse-grid">
			<?php
			$i = 0;
			foreach ( $q->posts as $p ) {
				echo tdt_tool_card( $p->ID, false, $locked_discipline ); // phpcs:ignore
				if ( 3 === ++$i ) { echo '<!--tdt-bx-sponsor-->'; }
			}
			if ( $i < 3 ) { echo '<!--tdt-bx-sponsor-->'; }
			?>
		</div>
		<div class="tdt-empty" id="tdt-empty" hidden>
			<p class="tdt-empty__title">No tools found</p>
			<p class="tdt-empty__hint" id="tdt-empty-hint">Try removing a filter, or search the whole site from the header.</p>
			<button type="button" class="tdt-empty__reset" data-bx-reset>Clear all filters</button>
		</div>
		<button class="tdt-load-more" id="tdt-load-more"<?php echo $has_more ? '' : ' hidden'; ?>>Load more tools</button>
	</div>

	</div>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

/* The discipline sponsor band (snippet 418) prepends itself to this
   shortcode's output, which put a tall box between the category chips and
   the first tool — on a phone the first card started 959px down. It now sits
   inside the list after the third tool (and full width), moved here so 418
   itself is untouched. The browse script keeps it in that spot when the grid
   re-renders. Priority 20: runs after 418's filter at 10. */
add_filter( 'do_shortcode_tag', function ( $out, $tag ) {
	if ( 'tools_browse' !== $tag || false === strpos( (string) $out, '<!--tdt-bx-sponsor-->' ) ) { return $out; }
	$start = strpos( $out, '<div class="tdt-browse tdt-browse--v2"' );
	$band  = '';
	if ( false !== $start && $start > 0 ) {
		$head = substr( $out, 0, $start );
		if ( preg_match( '#<aside class="tdt-dsp.*?</aside>#s', $head, $m ) ) {
			$style = preg_match( '#<style id="tdt-dsp-css">.*?</style>#s', $head, $sm ) ? $sm[0] : '';
			$band  = '<div class="tdt-bx-sponsor">' . $style . $m[0] . '</div>';
			$head  = str_replace( array( $m[0], $style ), '', $head );
			$out   = $head . substr( $out, $start );
		}
	}
	return str_replace( '<!--tdt-bx-sponsor-->', $band, $out );
}, 20, 2 );

// Stylesheet for the v2 directory. Linked as a cached file on the pages that
// carry the directory; the shortcode prints it inline only if that did not
// happen (a page type not listed here).
function tdt_bx_head_links_css() {
	return function_exists( 'tdt_emit_css' )
		&& ( is_tax( 'tool_category' ) || is_post_type_archive( 'tool' ) || is_page( array( 'tools', 'open-source', 'no-signup' ) ) );
}
add_action( 'wp_head', function () {
	if ( ! tdt_bx_head_links_css() ) { return; }
	tdt_emit_css( 'browse-v2', tdt_bx_css() );
	$GLOBALS['tdt_bx_css_done'] = true;
}, 30 );

function tdt_bx_css() {
	return <<<'CSS'
.tdt-browse--v2{--bx-top:var(--tdt-bx-top,74px)}
/* The page template wraps shortcode output in wpautop, which drops empty <p>
   and <br> into flex rows (it pushed the result count to mid-row) and an
   empty <p> atop every card. None of them carry content. */
.tdt-browse--v2 :is(.tdt-bx-layout,.tdt-bx-head,.tdt-bx-main,.tdt-bx-panel,.tdt-bx-panel__head,.tdt-bx-panel__foot,.tdt-bx-panel__body,.tdt-bx-group,.tdt-bx-opts,.tdt-card__link,.tdt-card__body)>:is(br,p:empty){display:none}
.tdt-browse.tdt-browse--v2{padding-top:8px}
.tdt-browse--v2 :is(.tdt-bx-panel__head,.tdt-bx-head,.tdt-bx-panel__foot)>p{display:contents}
.tdt-browse--v2 :is(.tdt-bx-panel__head,.tdt-bx-head,.tdt-bx-panel__foot) br{display:none}
.tdt-section:has(.tdt-browse--v2){padding-top:24px}
.tdt-bx-count{margin-right:auto}
.tdt-bx-layout{display:flex;gap:24px;align-items:flex-start}
.tdt-bx-panel{flex:0 0 250px;box-sizing:border-box;position:sticky;top:calc(var(--bx-top) + 12px);max-height:calc(100vh - var(--bx-top) - 24px);display:flex;flex-direction:column;background:var(--paper);border:1px solid var(--line);border-radius:16px;box-shadow:0 1px 2px rgba(23,23,23,.04);overflow:hidden;outline:none}
.tdt-bx-panel__head,.tdt-bx-panel__foot{display:none}
.tdt-bx-panel__body{overflow-y:auto;overscroll-behavior:contain;padding:18px;display:flex;flex-direction:column;gap:20px;scrollbar-width:thin}
.tdt-bx-group{border:0;margin:0;padding:0;min-width:0;display:flex;flex-direction:column}
.tdt-bx-label{display:block;float:none;width:auto;font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--sub);margin:0 0 8px;padding:0}
.tdt-bx-search{display:flex;align-items:center;gap:8px;height:40px;box-sizing:border-box;padding:0 12px;border:1px solid var(--control-line);border-radius:10px;background:var(--paper);color:var(--sub)}
.tdt-bx-search:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px color-mix(in srgb,var(--accent) 18%,transparent)}
.tdt-browse--v2 .tdt-bx-search input{flex:1 1 auto;min-width:0;height:100%!important;border:0!important;outline:0!important;box-shadow:none!important;background:transparent!important;padding:0!important;margin:0;font:inherit;font-size:14px;color:var(--ink);border-radius:0!important}
.tdt-bx-search input::placeholder{color:var(--faint)}
.tdt-bx-hint{margin:6px 0 0;font-size:12px;line-height:1.4;color:var(--sub)}
.tdt-bx-opts{display:flex;flex-direction:column}
.tdt-bx-opt{position:relative;display:flex;align-items:center;gap:10px;min-height:34px;font-size:14px;line-height:1.3;color:var(--ink);cursor:pointer}
.tdt-bx-opt input[type=radio],.tdt-bx-opt input[type=checkbox]{width:18px;height:18px;margin:0;flex:none;accent-color:var(--cta);cursor:pointer}
.tdt-bx-opt__name{flex:1 1 auto;min-width:0}
.tdt-bx-opt__n{font-size:12px;color:var(--sub);font-variant-numeric:tabular-nums}
.tdt-bx-opt.is-zero .tdt-bx-opt__name,.tdt-bx-opt.is-zero .tdt-bx-opt__n{color:var(--faint)}
.tdt-bx-opt--more{display:none}
.is-expanded .tdt-bx-opt--more{display:flex}
.tdt-browse--v2 button.tdt-bx-linkbtn{align-self:flex-start;border:0;background:none;box-shadow:none;padding:6px 0;margin:0;font:inherit;font-size:13px;font-weight:500;color:var(--accent);cursor:pointer;text-decoration:underline;text-underline-offset:2px;border-radius:4px}
.tdt-browse--v2 button.tdt-bx-linkbtn[hidden]{display:none}
.tdt-bx-range{margin-top:10px;display:flex;flex-direction:column;gap:6px}
.tdt-bx-range__top{display:flex;justify-content:space-between;gap:8px;font-size:13px;color:var(--ink-2)}
.tdt-bx-range__top span{color:var(--ink);font-weight:500}
.tdt-bx-range input[type=range]{width:100%;margin:0;accent-color:var(--cta)}
.tdt-bx-switch input{position:absolute;opacity:0;width:1px;height:1px;margin:0}
.tdt-bx-switch__track{position:relative;flex:none;width:34px;height:20px;border-radius:999px;background:var(--control-line);transition:background .15s}
.tdt-bx-switch__track::after{content:"";position:absolute;left:2px;top:2px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.25);transition:transform .15s}
.tdt-bx-switch input:checked+.tdt-bx-switch__track{background:var(--cta)}
.tdt-bx-switch input:checked+.tdt-bx-switch__track::after{transform:translateX(14px)}
.tdt-bx-switch input:focus-visible+.tdt-bx-switch__track{outline:2px solid var(--accent);outline-offset:2px}
.tdt-bx-group--other{border-top:1px solid var(--line);padding-top:16px}
.tdt-bx-pick summary{list-style:none;display:flex;align-items:center;justify-content:space-between;gap:8px;height:40px;box-sizing:border-box;padding:0 12px;border:1px solid var(--control-line);border-radius:10px;font-size:14px;color:var(--ink);cursor:pointer}
.tdt-bx-pick summary::-webkit-details-marker{display:none}
.tdt-bx-pick summary:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.tdt-bx-pick[open] summary svg{transform:rotate(180deg)}
.tdt-bx-pick ul{list-style:none;margin:6px 0 0;padding:4px;border:1px solid var(--line);border-radius:10px;background:var(--paper)}
.tdt-bx-pick li{margin:0}
.tdt-bx-pick a{display:flex;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;font-size:14px;color:var(--ink);text-decoration:none}
.tdt-bx-pick a:hover{background:var(--wash)}
.tdt-bx-pick a[aria-current]{font-weight:600;background:color-mix(in srgb,var(--cta) 9%,transparent)}
.tdt-bx-pick a span{font-size:12px;font-weight:400;color:var(--sub)}
.tdt-bx-main{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:12px}
.tdt-bx-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.tdt-browse--v2 .tdt-bx-count{margin:0;font-size:15px;font-weight:400;color:var(--ink)}
.tdt-bx-count strong{font-weight:600}
.tdt-bx-sort{display:flex;align-items:center;gap:8px;font-size:14px;color:var(--ink-2)}
.tdt-bx-select{position:relative;display:inline-block;color:var(--ink-2)}
.tdt-bx-select::after{content:"";position:absolute;right:13px;top:50%;width:6px;height:6px;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;transform:translateY(-70%) rotate(45deg);pointer-events:none}
.tdt-browse--v2 .tdt-bx-select select{-webkit-appearance:none;appearance:none;height:38px;box-sizing:border-box;padding:0 34px 0 12px!important;border:1px solid var(--control-line)!important;border-radius:10px!important;background:var(--paper)!important;box-shadow:none!important;font:inherit;font-size:14px;color:var(--ink);cursor:pointer;width:100%}
.tdt-bx-select select:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.tdt-browse--v2 button.tdt-bx-open{display:none}
.tdt-bx-tags{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.tdt-bx-tags[hidden]{display:none}
.tdt-browse--v2 button.tdt-bx-tag{display:inline-flex;align-items:center;gap:6px;min-height:30px;padding:4px 10px 4px 12px;border-radius:999px;border:1px solid color-mix(in srgb,var(--cta) 30%,var(--line));background:color-mix(in srgb,var(--cta) 8%,var(--paper));color:var(--ink);box-shadow:none;font:inherit;font-size:13px;line-height:1.3;cursor:pointer}
.tdt-browse--v2 button.tdt-bx-tag:hover{border-color:var(--cta);background:color-mix(in srgb,var(--cta) 12%,var(--paper));color:var(--ink)}
.tdt-browse--v2 button.tdt-bx-tag svg{width:12px;height:12px}
.tdt-browse--v2 button.tdt-bx-tag:focus-visible,.tdt-browse--v2 button.tdt-bx-linkbtn:focus-visible,.tdt-browse--v2 button.tdt-bx-open:focus-visible,.tdt-browse--v2 button.tdt-bx-show:focus-visible,.tdt-browse--v2 button.tdt-bx-iconbtn:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.tdt-browse--v2 .tdt-grid{grid-template-columns:repeat(auto-fill,minmax(200px,1fr))!important;gap:14px}
.tdt-browse--v2 .tdt-grid.is-loading{opacity:.55;transition:opacity .15s}
.tdt-browse--v2 .tdt-card__cover{height:72px!important;min-height:0!important;aspect-ratio:auto!important}
.tdt-browse--v2 .tdt-card__logo{width:42px!important;height:42px!important}
.tdt-browse--v2 .tdt-card__logo img{width:28px;height:28px}
.tdt-browse--v2 .tdt-card__desc{flex:0 0 auto!important;min-height:0!important;max-height:4.5em;overflow:hidden;margin:0 0 auto!important}
.tdt-browse--v2 .tdt-card__cover{display:flex!important;align-items:center;justify-content:space-between;gap:8px;padding:0 12px!important}
.tdt-browse--v2 .tdt-card__tags{position:static!important;flex:1 1 auto;max-width:none!important;justify-content:flex-end}
.tdt-browse--v2 .tdt-card__body>p{margin:0}
.tdt-browse--v2 .tdt-card__desc mark{background:color-mix(in srgb,#D9A441 30%,transparent);color:inherit;border-radius:3px;padding:0 1px}
.tdt-browse--v2 .tdt-card__why{display:block;margin-top:6px;font-size:12px;color:var(--sub)}
.tdt-bx-sponsor{grid-column:1/-1;min-width:0}
.tdt-bx-sponsor .tdt-dsp{margin:0!important;padding:10px 14px;gap:6px 12px}
.tdt-bx-sponsor .tdt-dsp--open p{flex:1 1 240px;font-size:13px;line-height:1.45}
.tdt-bx-sponsor .tdt-dsp__go{margin-left:0}
/* Above the sticky site header and offer strip (both z-index 10000), below
   the consent banner (99999). */
.tdt-bx-scrim{position:fixed;inset:0;z-index:10001;background:rgba(12,12,16,.45)}
.tdt-bx-scrim[hidden]{display:none}
html.tdt-bx-lock{overflow:hidden}
@media (max-width:1023px){
.tdt-bx-layout{display:block}
.tdt-bx-panel{position:fixed;left:0;right:0;bottom:0;top:auto;z-index:10002;height:88vh;height:88dvh;max-height:none;border:0;border-radius:20px 20px 0 0;box-shadow:0 -12px 40px rgba(0,0,0,.18);transform:translateY(105%);visibility:hidden;transition:transform .25s ease,visibility 0s linear .25s}
.is-sheet-open .tdt-bx-panel{transform:none;visibility:visible;transition:transform .25s ease}
.tdt-bx-panel__head{display:flex;align-items:center;gap:4px;padding:8px 8px 8px 20px;border-bottom:1px solid var(--line)}
.tdt-browse--v2 h2.tdt-bx-panel__title{flex:1 1 auto;margin:0!important;padding:0;line-height:1.2;font-family:var(--font-display,inherit);font-size:20px;font-weight:700;color:var(--ink)}
.tdt-browse--v2 .tdt-bx-panel__head button.tdt-bx-linkbtn{align-self:center;padding:10px 12px}
.tdt-browse--v2 button.tdt-bx-iconbtn{width:44px;height:44px;display:flex;align-items:center;justify-content:center;border:0;background:none;box-shadow:none;padding:0;color:var(--ink);cursor:pointer;border-radius:10px}
.tdt-bx-panel__body{flex:1 1 auto;padding:18px 20px}
.tdt-bx-panel__foot{display:block;padding:12px 20px calc(16px + env(safe-area-inset-bottom));border-top:1px solid var(--line)}
.tdt-browse--v2 button.tdt-bx-show{width:100%;height:52px;border:0;border-radius:14px;background:var(--cta);color:var(--cta-ink);box-shadow:none;font:inherit;font-size:16px;font-weight:600;cursor:pointer}
.tdt-bx-opt{min-height:44px;font-size:15px}
.tdt-browse--v2 .tdt-bx-search{height:44px}
.tdt-browse--v2 .tdt-bx-search input{font-size:16px}
.tdt-bx-group--price .tdt-bx-opts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.tdt-bx-group--price .tdt-bx-opt{justify-content:center;gap:6px;padding:0 8px;border:1px solid var(--control-line);border-radius:10px;text-align:center}
.tdt-bx-group--price .tdt-bx-opt__name{flex:0 1 auto}
.tdt-bx-group--price .tdt-bx-opt input{position:absolute;opacity:0;width:1px;height:1px}
.tdt-bx-group--price .tdt-bx-opt:has(input:checked){background:var(--cta);border-color:var(--cta);color:var(--cta-ink)}
.tdt-bx-group--price .tdt-bx-opt:has(input:checked) .tdt-bx-opt__name,.tdt-bx-group--price .tdt-bx-opt:has(input:checked) .tdt-bx-opt__n{color:var(--cta-ink)}
.tdt-bx-group--price .tdt-bx-opt:has(input:focus-visible){outline:2px solid var(--accent);outline-offset:2px}
.tdt-bx-head{position:sticky;top:var(--bx-top);z-index:20;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 -16px;padding:10px 16px;background:var(--canvas);border-bottom:1px solid var(--line)}
.tdt-browse--v2 button.tdt-bx-open{display:flex;align-items:center;justify-content:center;gap:8px;height:44px;border:1px solid var(--control-line);border-radius:12px;background:var(--paper);color:var(--ink);box-shadow:none;font:inherit;font-size:14px;font-weight:600;cursor:pointer}
.tdt-bx-open__n{min-width:20px;height:20px;padding:0 6px;box-sizing:border-box;border-radius:999px;background:var(--cta);color:var(--cta-ink);font-size:12px;display:inline-flex;align-items:center;justify-content:center}
.tdt-bx-open__n[hidden]{display:none}
.tdt-bx-sort label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.tdt-bx-sort,.tdt-bx-select{display:block;width:100%}
.tdt-browse--v2 .tdt-bx-select select{height:44px;border-radius:12px!important}
.tdt-browse--v2 button.tdt-bx-open{order:1}
.tdt-bx-sort{order:2}
.tdt-browse--v2 .tdt-bx-count{order:3;grid-column:1/-1;font-size:14px}
}
@media (max-width:480px){.tdt-browse--v2 .tdt-grid{grid-template-columns:minmax(0,1fr)!important}}
@media (prefers-reduced-motion:reduce){.tdt-bx-panel,.tdt-bx-switch__track,.tdt-bx-switch__track::after{transition:none!important}}
/* ---- mobile filter sheet: escape the Elementor/AOS containing block -------
   The sheet is position:fixed, but the browse root sits inside
   .hostinger-elementor-aos (data-aos="fade-up"), whose settled state is
   transform:matrix(1,0,0,1,0,0). ANY transform on an ancestor makes a
   position:fixed descendant resolve against that ancestor instead of the
   viewport: measured at 390x844, the sheet landed ~11.7k px down the
   document, so tapping "Filters" scrolled the page there and the filters
   were never on screen. Neutralising the transform only while the sheet is
   open (html.tdt-bx-lock is added by the sheet JS) pins it to the viewport
   again; identity -> none is visually identical. */
html.tdt-bx-lock [data-aos]{transform:none!important}
/* The cookie banner (.tdt-consent, snippet css_v2) is z-index 99999 — above
   the sheet's 10001/10002 — so it covered the sheet's lower half and
   swallowed its taps. Lift the sheet while it is open; the banner returns
   to the front when the sheet closes (consent state is untouched). */
html.tdt-bx-lock .tdt-bx-scrim{z-index:100000}
html.tdt-bx-lock .tdt-bx-panel{z-index:100001}
CSS;
}

/* ----------------------------------------- mobile: filters out of the way

   Measured on a 375x812 phone before this existed: the first tool card on
   /discipline/graphic-design/ started 968px down the page — 1.2 screens of
   breadcrumb, heading, subcategory chips, a discipline chip row repeating
   what the nav already offers, a pricing row and an open-source toggle, 24
   chips in all, before a single tool was visible. Someone who tapped
   "Graphic Design" had to scroll past the filters to reach the thing they
   asked for.

   The bar is folded behind one button on phones only; the button carries the
   number of filters currently applied so a narrowed list never looks like a
   short one. Desktop is untouched — there the bar costs nothing. If this
   script never runs the bar simply renders open, exactly as before. */
add_action( 'wp_footer', function () {
	?>
	<script id="tdt-browse-filters-mobile">
	(function(){
		// v2 directories (tools_browse) have their own sheet; this now only
		// serves the prompts library's bar.
		var browse = document.querySelector('.tdt-browse:not(.tdt-browse--v2)');
		var bar    = browse && browse.querySelector('.tdt-browse__bar');
		if (!bar) { return; }

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'tdt-filters-toggle';
		btn.setAttribute('aria-expanded', 'false');
		btn.innerHTML = '<span class="tdt-filters-toggle__label">Filters</span>'
			+ '<span class="tdt-filters-toggle__n" hidden></span>'
			+ '<span class="tdt-filters-toggle__caret" aria-hidden="true">\u203A</span>';
		bar.parentNode.insertBefore(btn, bar);
		bar.id = bar.id || 'tdt-browse-bar';
		btn.setAttribute('aria-controls', bar.id);
		browse.classList.add('is-filters-collapsed');

		btn.addEventListener('click', function(){
			var open = browse.classList.toggle('is-filters-open');
			browse.classList.toggle('is-filters-collapsed', !open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});

		// The chips are re-rendered by the browse script, so read the live DOM
		// rather than mirroring its state — one source of truth, and this stays
		// correct if a filter is ever added.
		function refresh(){
			var n = 0;
			browse.querySelectorAll('.tdt-filters[data-group]').forEach(function(g){
				// Multi-select groups (discipline, platform) can hold several
				// active chips but still count as one applied filter group.
				var actives = g.querySelectorAll('.tdt-chip.is-active');
				var filtered = false;
				actives.forEach(function(a){
					if (a.dataset.filter && a.dataset.filter !== 'all') { filtered = true; }
				});
				if (filtered) { n++; }
			});
			var oss = document.getElementById('tdt-oss-toggle');
			if (oss && oss.getAttribute('aria-pressed') === 'true') { n++; }
			var free = document.getElementById('tdt-free-toggle');
			if (free && free.getAttribute('aria-pressed') === 'true') { n++; }
			var pm = document.getElementById('tdt-price-max');
			if (pm && parseInt(pm.value, 10) < 100) { n++; }
			var badge = btn.querySelector('.tdt-filters-toggle__n');
			badge.textContent = n;
			badge.hidden = 0 === n;
		}
		refresh();
		browse.addEventListener('click', function(){ setTimeout(refresh, 0); });
		browse.addEventListener('input', function(){ setTimeout(refresh, 0); });
	})();
	</script>
	<?php
} );

add_action( 'wp_footer', function () {
	?>
	<script id="tdt-browse-script">
	/* Directory filters, v2 (19 Sep 2026). State lives here; the panel's
	   inputs, the removable tags, the URL and the request are all drawn from
	   it. Filters are written to the URL on every page (discipline archives
	   included), so Back from a tool page lands on the same filtered list. */
	(function(){
		var root = document.querySelector('.tdt-browse--v2');
		if (!root) { return; }
		function one(sel){ return root.querySelector(sel); }
		function all(sel){ return Array.prototype.slice.call(root.querySelectorAll(sel)); }

		var endpoint = root.getAttribute('data-endpoint');
		var lockedDiscipline = root.getAttribute('data-locked-discipline') || '';
		var lockedNoSignup = root.getAttribute('data-locked-no-signup') === '1';
		var lockedOss = root.getAttribute('data-locked-oss') === '1';
		var baseTotal = parseInt(root.getAttribute('data-base-total'), 10) || 0;

		var grid = one('#tdt-browse-grid'), count = one('#tdt-count'), empty = one('#tdt-empty'),
			emptyHint = one('#tdt-empty-hint'), loadMore = one('#tdt-load-more'), search = one('#tdt-search'),
			sortSel = one('#tdt-sort'), slider = one('#tdt-price-max'), sliderVal = one('#tdt-price-max-val'),
			oss = one('#tdt-oss'), panel = one('#tdt-bx-panel'), openBtn = one('.tdt-bx-open'),
			openN = one('.tdt-bx-open__n'), tags = one('.tdt-bx-tags'), showBtn = one('.tdt-bx-show'),
			scrim = one('.tdt-bx-scrim'), moreBtn = one('.tdt-bx-more');
		if (!grid) { return; }
		var sponsor = grid.querySelector('.tdt-bx-sponsor');
		var X = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
		var PRICE = { free: 'Free', freeplan: 'Has a free plan', paid: 'Paid only' };

		// sort '' = automatic: Best match while searching, otherwise A–Z.
		var state = { q: '', disciplines: [], pricing: 'all', priceMax: 100, platforms: [], oss: false, sort: '', page: 1 };
		var lastTotal = baseTotal, reqToken = 0;

		function esc(s){ return String(s).replace(/[&<>"]/g, function(c){ return { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[c]; }); }
		function discLabel(slug){
			var i = root.querySelector('input[name="discipline"][value="' + slug + '"]');
			return i ? i.getAttribute('data-label') : slug;
		}
		function without(arr, v){ return arr.filter(function(x){ return x !== v; }); }
		function isFiltered(){
			return !!(state.disciplines.length || state.pricing !== 'all' || state.priceMax < 100 || state.platforms.length || state.oss);
		}

		function params(page, withFacets){
			var p = new URLSearchParams();
			p.set('page', page);
			if (state.q) { p.set('q', state.q); }
			var d = lockedDiscipline ? [lockedDiscipline] : state.disciplines;
			if (d.length) { p.set('discipline', d.join(',')); }
			if (state.pricing !== 'all') { p.set('pricing', state.pricing); }
			if (state.priceMax < 100) { p.set('price_max', state.priceMax); }
			if (state.platforms.length) { p.set('platform', state.platforms.join(',')); }
			if (state.oss || lockedOss) { p.set('open_source', '1'); }
			if (lockedNoSignup) { p.set('no_signup', '1'); }
			if (state.sort) { p.set('sort', state.sort); }
			if (withFacets) { p.set('facets', '1'); if (!lockedDiscipline) { p.set('facet_discipline', '1'); } }
			return p;
		}

		function writeUrl(){
			if (!window.history || !history.replaceState) { return; }
			var p = new URLSearchParams();
			if (state.q) { p.set('q', state.q); }
			if (!lockedDiscipline && state.disciplines.length) { p.set('discipline', state.disciplines.join(',')); }
			if (state.pricing !== 'all') { p.set('pricing', state.pricing); }
			if (state.priceMax < 100) { p.set('price_max', state.priceMax); }
			if (state.platforms.length) { p.set('platform', state.platforms.join(',')); }
			if (state.oss && !lockedOss) { p.set('open_source', '1'); }
			if (state.sort) { p.set('sort', state.sort); }
			var qs = p.toString();
			try { history.replaceState(history.state, '', location.pathname + (qs ? '?' + qs : '') + location.hash); } catch (e) {}
		}

		function setCount(key, n){
			all('[data-bx-count="' + key + '"]').forEach(function(el){
				el.textContent = n;
				var opt = el.closest('.tdt-bx-opt');
				if (opt) { opt.classList.toggle('is-zero', 0 === n); }
			});
		}
		function paintFacets(f){
			['price', 'platform', 'discipline'].forEach(function(g){
				if (!f[g]) { return; }
				Object.keys(f[g]).forEach(function(k){ setCount(g + ':' + k, f[g][k]); });
			});
			if ('number' === typeof f.oss) { setCount('oss', f.oss); }
		}

		function paintCount(){
			var n = lastTotal, word = 1 === n ? ' tool' : ' tools';
			if (state.q) { count.innerHTML = '<strong>' + n + '</strong>' + word + ' match “' + esc(state.q) + '”'; }
			else if (isFiltered()) { count.innerHTML = '<strong>' + n + '</strong> of ' + baseTotal + ' tools'; }
			else { count.innerHTML = '<strong>' + n + '</strong>' + word; }
			if (showBtn) { showBtn.textContent = 0 === n ? 'No tools match' : 'Show ' + n + word; }
		}

		function tagList(){
			var t = [];
			if (state.q) { t.push({ label: '“' + state.q + '”', off: function(){ state.q = ''; if (search) { search.value = ''; } } }); }
			state.disciplines.forEach(function(d){ t.push({ label: discLabel(d), off: function(){ state.disciplines = without(state.disciplines, d); } }); });
			if (state.pricing !== 'all') { t.push({ label: PRICE[state.pricing], off: function(){ state.pricing = 'all'; } }); }
			if (state.priceMax < 100) { t.push({ label: 'Up to $' + state.priceMax + '/mo', off: function(){ state.priceMax = 100; } }); }
			state.platforms.forEach(function(p){ t.push({ label: p, off: function(){ state.platforms = without(state.platforms, p); } }); });
			if (state.oss) { t.push({ label: 'Open source', off: function(){ state.oss = false; } }); }
			return t;
		}

		function paintTags(){
			var list = tagList();
			tags.innerHTML = '';
			list.forEach(function(t, i){
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'tdt-bx-tag';
				b.setAttribute('aria-label', 'Remove filter: ' + t.label);
				b.innerHTML = '<span></span>' + X;
				b.firstChild.textContent = t.label;
				b.addEventListener('click', function(){
					t.off();
					changed();
					// Keep keyboard focus in the row instead of dropping it on <body>.
					var next = tags.querySelectorAll('.tdt-bx-tag')[Math.max(0, i - 1)];
					if (next) { next.focus(); } else if (search) { search.focus(); }
				});
				tags.appendChild(b);
			});
			if (list.length) {
				var c = document.createElement('button');
				c.type = 'button';
				c.className = 'tdt-bx-linkbtn';
				c.textContent = 'Clear all';
				c.addEventListener('click', function(){ resetAll(); if (search) { search.focus(); } });
				tags.appendChild(c);
			}
			tags.hidden = !list.length;
			var n = list.length - (state.q ? 1 : 0);
			if (openN) { openN.textContent = n; openN.hidden = 0 === n; }
			all('[data-bx-clear]').forEach(function(b){ b.hidden = !list.length; });
		}

		function paintControls(){
			if (search && document.activeElement !== search && search.value.trim() !== state.q) { search.value = state.q; }
			all('input[name="discipline"]').forEach(function(i){ i.checked = state.disciplines.indexOf(i.value) !== -1; });
			all('input[name="tdt-price"]').forEach(function(i){ i.checked = i.value === state.pricing; });
			all('input[name="platform"]').forEach(function(i){ i.checked = state.platforms.indexOf(i.value) !== -1; });
			if (oss) { oss.checked = state.oss; }
			if (slider) {
				slider.value = state.priceMax;
				sliderVal.textContent = state.priceMax >= 100 ? 'Any' : 'Up to $' + state.priceMax + '/mo';
			}
			if (sortSel) {
				var rel = sortSel.querySelector('option[value="relevance"]');
				if (state.q && !rel) {
					rel = document.createElement('option');
					rel.value = 'relevance';
					rel.textContent = 'Best match';
					sortSel.insertBefore(rel, sortSel.firstChild);
				} else if (!state.q && rel) {
					sortSel.removeChild(rel);
					if ('az' === state.sort) { state.sort = ''; }
				}
				sortSel.value = state.sort ? state.sort : (state.q ? 'relevance' : 'az');
			}
			// A checked platform hidden behind "Show more" must stay visible.
			var hiddenOn = all('.tdt-bx-opt--more input:checked').length > 0;
			if (hiddenOn && moreBtn && !moreBtn.parentNode.classList.contains('is-expanded')) { toggleMore(true); }
			paintTags();
		}

		function emptySuggestion(){
			if (state.q) { return 'Nothing matches “' + state.q + '” with these filters. Try fewer words, or remove a filter.'; }
			if (state.priceMax < 100) { return 'Nothing starts under $' + state.priceMax + '/mo with these filters. Try raising the price cap.'; }
			if (state.platforms.length) { return 'Nothing works on ' + state.platforms.join(' or ') + ' with these filters. Try another platform.'; }
			if (state.oss) { return 'Nothing open source matches. Try turning “Open source only” off.'; }
			return 'Try removing a filter, or search the whole site from the header.';
		}

		function load(page, append){
			var token = ++reqToken;
			loadMore.disabled = true;
			if (append) { loadMore.textContent = 'Loading…'; }
			else { grid.classList.add('is-loading'); }
			fetch(endpoint + '?' + params(page, !append).toString(), { credentials: 'same-origin' })
				.then(function(r){ return r.json(); })
				.then(function(data){
					if (token !== reqToken) { return; }
					grid.classList.remove('is-loading');
					if (append) {
						grid.insertAdjacentHTML('beforeend', data.html);
					} else {
						grid.innerHTML = data.html;
						if (sponsor && data.total > 0) { grid.insertBefore(sponsor, grid.children[3] || null); }
					}
					state.page = data.page;
					lastTotal = data.total;
					if (data.facets) { paintFacets(data.facets); }
					paintCount();
					empty.hidden = 0 !== data.total;
					if (0 === data.total && emptyHint) { emptyHint.textContent = emptySuggestion(); }
					loadMore.hidden = !(data.page < data.totalPages);
					loadMore.disabled = false;
					loadMore.textContent = 'Load more tools';
				})
				.catch(function(){
					if (token !== reqToken) { return; }
					grid.classList.remove('is-loading');
					loadMore.disabled = false;
					loadMore.textContent = 'Load more tools';
				});
		}

		function changed(){ paintControls(); writeUrl(); load(1, false); }

		function resetAll(){
			state.q = ''; state.disciplines = []; state.pricing = 'all'; state.priceMax = 100;
			state.platforms = []; state.oss = false; state.sort = '';
			if (search) { search.value = ''; }
			changed();
		}

		/* ---- inputs ---- */
		var typing;
		if (search) {
			search.addEventListener('input', function(){
				clearTimeout(typing);
				typing = setTimeout(function(){
					var v = search.value.trim();
					if (v === state.q) { return; }
					state.q = v;
					changed();
				}, 300);
			});
			search.addEventListener('keydown', function(e){
				if ('Enter' === e.key) { e.preventDefault(); clearTimeout(typing); state.q = search.value.trim(); changed(); }
			});
		}
		root.addEventListener('change', function(e){
			var t = e.target;
			if ('discipline' === t.name) {
				state.disciplines = all('input[name="discipline"]:checked').map(function(i){ return i.value; });
			} else if ('tdt-price' === t.name) {
				state.pricing = t.value;
			} else if ('platform' === t.name) {
				state.platforms = all('input[name="platform"]:checked').map(function(i){ return i.value; });
			} else if (t === oss) {
				state.oss = oss.checked;
			} else if (t === sortSel) {
				var v = sortSel.value;
				state.sort = ('relevance' === v || ('az' === v && !state.q)) ? '' : v;
			} else { return; }
			changed();
		});
		var sliding;
		if (slider) {
			slider.addEventListener('input', function(){
				var v = parseInt(slider.value, 10);
				state.priceMax = isNaN(v) ? 100 : v;
				sliderVal.textContent = state.priceMax >= 100 ? 'Any' : 'Up to $' + state.priceMax + '/mo';
				clearTimeout(sliding);
				sliding = setTimeout(changed, 250);
			});
		}
		function toggleMore(force){
			var g = moreBtn.parentNode;
			var on = 'boolean' === typeof force ? force : !g.classList.contains('is-expanded');
			g.classList.toggle('is-expanded', on);
			moreBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
			moreBtn.textContent = on ? 'Show fewer' : moreBtn.getAttribute('data-more');
		}
		if (moreBtn) { moreBtn.addEventListener('click', function(){ toggleMore(); }); }
		all('[data-bx-clear],[data-bx-reset]').forEach(function(b){ b.addEventListener('click', resetAll); });
		loadMore.addEventListener('click', function(){ load(state.page + 1, true); });

		/* ---- phones and tablets: the panel is a bottom sheet ---- */
		var mq = window.matchMedia('(max-width: 1023px)');
		var lastFocus = null;
		function isOpen(){ return root.classList.contains('is-sheet-open'); }
		function openSheet(){
			lastFocus = document.activeElement;
			root.classList.add('is-sheet-open');
			document.documentElement.classList.add('tdt-bx-lock');
			openBtn.setAttribute('aria-expanded', 'true');
			panel.setAttribute('role', 'dialog');
			panel.setAttribute('aria-modal', 'true');
			scrim.hidden = false;
			setTimeout(function(){ panel.focus(); }, 30);
		}
		function closeSheet(){
			if (!isOpen()) { return; }
			root.classList.remove('is-sheet-open');
			document.documentElement.classList.remove('tdt-bx-lock');
			openBtn.setAttribute('aria-expanded', 'false');
			panel.removeAttribute('role');
			panel.removeAttribute('aria-modal');
			scrim.hidden = true;
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		}
		openBtn.addEventListener('click', openSheet);
		scrim.addEventListener('click', closeSheet);
		all('[data-bx-close]').forEach(function(b){ b.addEventListener('click', closeSheet); });
		document.addEventListener('keydown', function(e){
			if (!isOpen()) { return; }
			if ('Escape' === e.key) { closeSheet(); return; }
			if ('Tab' !== e.key) { return; }
			var f = Array.prototype.slice.call(panel.querySelectorAll('button:not([hidden]),input,select,summary,a[href]'))
				.filter(function(el){ return el.offsetParent !== null; });
			if (!f.length) { return; }
			if (e.shiftKey && (document.activeElement === f[0] || document.activeElement === panel)) { e.preventDefault(); f[f.length - 1].focus(); }
			else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
		});
		var onMq = function(){ if (!mq.matches) { closeSheet(); } };
		if (mq.addEventListener) { mq.addEventListener('change', onMq); } else if (mq.addListener) { mq.addListener(onMq); }

		// Stick below the site header, whatever height it has at this width.
		function setTop(){
			var h = document.querySelector('.site-header');
			var top = h && 'sticky' === getComputedStyle(h).position ? h.offsetHeight : 0;
			root.style.setProperty('--tdt-bx-top', top + 'px');
		}
		setTop();
		window.addEventListener('resize', setTop);

		/* ---- restore from the URL (shared links, Back button) ---- */
		(function(){
			var p = null, applied = false;
			try { p = new URLSearchParams(location.search); } catch (e) {}
			if (p) {
				var q = (p.get('q') || '').trim();
				if (q) { state.q = q; applied = true; }
				var d = p.get('discipline');
				if (!lockedDiscipline && d && 'all' !== d) {
					state.disciplines = d.split(',').map(function(s){ return s.trim(); }).filter(Boolean);
					applied = applied || state.disciplines.length > 0;
				}
				var pr = p.get('pricing');
				if ('1' === p.get('free_plan') || '1' === p.get('has_free_plan') || 'freemium' === pr) { pr = 'freeplan'; }
				if ('subscription' === pr || 'one-time' === pr || 'quote' === pr) { pr = 'paid'; }
				if (PRICE[pr]) { state.pricing = pr; applied = true; }
				var pm = parseInt(p.get('price_max'), 10);
				if (!isNaN(pm) && pm < 100) { state.priceMax = Math.max(0, pm); applied = true; }
				var pl = p.get('platform');
				if (pl) {
					state.platforms = pl.split(',').map(function(s){ return s.trim(); }).filter(Boolean);
					applied = applied || state.platforms.length > 0;
				}
				if (!lockedOss && '1' === p.get('open_source')) { state.oss = true; applied = true; }
				var so = p.get('sort');
				if (so && 'relevance' !== so) { state.sort = ('all' === so) ? 'az' : so; applied = true; }
			}
			paintControls();
			if (applied) { load(1, false); }
		})();
	})();
	</script>
	<?php
}, 20 );

/* Shared by the tool-page template (visible FAQ block) and the FAQPage
   schema emitter in snippet_seo.php, so the two can never drift apart —
   Google's structured-data policy is explicit that schema must never
   describe a question/answer pair a visitor cannot actually see on the
   page, and building both from one function is what guarantees that
   rather than just documenting the intent. Every answer here is derived
   straight from fields the tool page already renders elsewhere (price,
   open-source status, drawbacks, personas) — nothing new is written or
   invented per tool, so this costs nothing to keep in sync as tools are
   added or edited. Returns at most 4 items, skipping any question a
   given tool doesn't have real data for. */
function tdt_tool_faq_items( $id ) {
	/* Switched off 13 Sep 2026 (AdSense "low value content" pass). Every answer
	   here restated a field shown a few lines higher on the same page — "Is
	   Unsplash free? Unsplash is free to use." under a price badge reading Free,
	   the drawbacks list word for word, the Best for row — on all 566 tool
	   pages. Google's AdSense guidance names repeated text across pages as low
	   value, and the FAQ rich result it was meant to earn has not been shown for
	   non-government sites since 2023. The visible block, the Elementor widget
	   and the FAQPage schema all read this function, so returning nothing
	   removes all three together and they cannot drift. Delete this return to
	   bring it back. */
	return array();

	$name  = get_the_title( $id );
	$items = array();

	$model = get_post_meta( $id, 'tool_pricing_model', true );
	$price = get_post_meta( $id, 'tool_price', true );
	if ( 'free' === $model ) {
		$items[] = array(
			'q' => 'Is ' . $name . ' free?',
			'a' => $name . ' is free to use.',
		);
	} elseif ( 'freemium' === $model ) {
		/* "is not free" was contradicting the price string on the same
		   page for every freemium tool — Figma's own $price reads "Free –
		   $75/editor/mo", so the FAQ was answering "is Figma free?" with
		   "no" one paragraph below a badge saying it has a free tier. That
		   kind of self-contradiction is exactly what undermines the
		   accuracy this feature exists to demonstrate. */
		$items[] = array(
			'q' => 'Is ' . $name . ' free?',
			'a' => $name . ' has a free tier, with paid plans available.'
				. ( $price ? ' Pricing: ' . $price . '.' : '' ),
		);
	} elseif ( $price ) {
		$items[] = array(
			'q' => 'Is ' . $name . ' free?',
			'a' => $name . ' is not free. Pricing: ' . $price . '.',
		);
	}

	/* "Is X free?" and "How much is X?" are two different searches, and the
	   second is the bigger one: "clo 3d price", "how much is adobe indesign",
	   "procreate dreams price", "vectorworks architect pricing" and dozens
	   more arrive every month and land on pages that answer only the first.
	   The price string already carries the range, so it is stated rather
	   than paraphrased — paraphrasing "Free – $600/yr" into prose is how a
	   page ends up contradicting its own badge. */
	if ( $price ) {
		if ( 'free' === $model ) {
			$cost = $name . ' is free. There is no paid plan.';
		} elseif ( 'freemium' === $model ) {
			$cost = $name . ' is priced at ' . $price . ', and the free tier is usable without a subscription.';
		} else {
			$cost = $name . ' is priced at ' . $price . '.';
		}
		$items[] = array(
			'q' => 'How much does ' . $name . ' cost?',
			'a' => $cost,
		);
	}

	if ( get_post_meta( $id, 'tool_open_source', true ) ) {
		$license = get_post_meta( $id, 'tool_license', true );
		$items[] = array(
			'q' => 'Is ' . $name . ' open source?',
			'a' => 'Yes, ' . $name . ' is open source'
				. ( $license ? ' under the ' . $license . ' licence' : '' ) . '.',
		);
	}

	$drawbacks = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_drawbacks', true ) ) ) );
	if ( $drawbacks ) {
		/* Each drawback is authored as its own bullet, so joining them with a
		   bare space produced run-on answers — "Requires stable internet
		   connection Can get expensive for larger teams" — both on the page
		   and inside the FAQPage schema Google reads. Give every bullet its
		   own sentence, without doubling punctuation on ones that already
		   end in some. */
		$sentences = array();
		foreach ( array_slice( array_values( $drawbacks ), 0, 3 ) as $d ) {
			$d = rtrim( $d, " \t\n\r\0\x0B;,-" );
			if ( '' === $d ) {
				continue;
			}
			if ( ! preg_match( '/[.!?]$/u', $d ) ) {
				$d .= '.';
			}
			$sentences[] = $d;
		}
		if ( $sentences ) {
			$items[] = array(
				'q' => 'What are the main drawbacks of ' . $name . '?',
				'a' => implode( ' ', $sentences ),
			);
		}
	}

	$personas = get_the_terms( $id, 'tool_persona' );
	if ( $personas && ! is_wp_error( $personas ) && count( $items ) < 4 ) {
		$names = wp_list_pluck( $personas, 'name' );
		$items[] = array(
			'q' => 'Who is ' . $name . ' best for?',
			'a' => $name . ' is best suited for ' . implode( ', ', $names ) . '.',
		);
	}

	/* Was 4. The pricing question is additive, so the cap moves with it —
	   at 4 it would have silently pushed the persona question off every
	   priced tool. */
	return array_slice( $items, 0, 5 );
}

function tdt_affiliate_notice( $is_affiliate ) {
	if ( ! $is_affiliate ) { return ''; }
	return '<p class="tdt-aff-notice">Affiliate link &mdash; we may earn a commission '
		. 'if you subscribe, at no extra cost to you. It does not affect our review.</p>';
}

/* ------------------------------------------------- single tool page content */

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'tool' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id        = get_the_ID();
	$summary   = get_post_meta( $id, 'tool_summary', true );
	$why       = get_post_meta( $id, 'tool_why', true );
	$price     = get_post_meta( $id, 'tool_price', true );
	$model     = get_post_meta( $id, 'tool_pricing_model', true );
	$url       = get_post_meta( $id, 'tool_url', true );
	$aff       = get_post_meta( $id, 'tool_affiliate_url', true );
	// Central resolver (snippet 24) applies domain-level affiliate rules on
	// top of the hand-set field. Guarded so this template still renders if
	// that snippet is ever deactivated.
	$resolved  = function_exists( 'tdt_outbound_url' ) ? tdt_outbound_url( $id ) : '';
	$oss       = get_post_meta( $id, 'tool_open_source', true );
	$license   = get_post_meta( $id, 'tool_license', true );
	$repo      = get_post_meta( $id, 'tool_repo_url', true );
	$deal      = get_post_meta( $id, 'tool_discount_code', true );
	$platforms = get_post_meta( $id, 'tool_platforms', true );
	$strengths = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_strengths', true ) ) ) );
	$drawbacks = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_drawbacks', true ) ) ) );
	$target    = $resolved ? $resolved : ( $aff ? $aff : $url );

	// Monetisation can come from a hand-set affiliate URL or from a domain rule
	// (snippet 24), so rel + disclosure follow the RESOLVED link: a rule-monetised
	// Visit button must still read rel="sponsored" (the click beacon keys off it)
	// and must still show the affiliate disclosure.
	$monetised = function_exists( 'tdt_is_monetised' ) ? tdt_is_monetised( $id ) : (bool) $aff;

	$thumb = get_the_post_thumbnail_url( $id, 'medium' );
	$logo  = $thumb ? $thumb : tdt_logo_url( $url );

	ob_start(); ?>
	<div class="tdt-tool">
		<div class="tdt-tool__hero">
			<?php if ( $logo ) : ?>
				<span class="tdt-tool__logo"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?> logo" width="64" height="64"></span>
			<?php endif; ?>
			<div class="tdt-tool__heading">
				<h1 class="tdt-tool__title"><?php echo esc_html( get_the_title() ); ?></h1>
				<div class="tdt-tool__meta">
					<?php
					echo tdt_price_badge( $model, $price ); // phpcs:ignore
					// Step 1: verified / price-changed badge + last-checked
					// date, from Link Health + price-verify data. Guarded so
					// the template keeps rendering if that snippet is off.
					if ( function_exists( 'tdt_verified_badge' ) ) { echo tdt_verified_badge( $id ); } // phpcs:ignore
					if ( function_exists( 'tdt_mk_verified_badge' ) ) { echo tdt_mk_verified_badge( $id ); } // phpcs:ignore -- paid Maker Verified label (438)
					$terms = get_the_terms( $id, 'tool_category' );
					if ( $terms && ! is_wp_error( $terms ) ) {
						foreach ( $terms as $t ) {
							echo '<a class="tdt-tag tdt-tag--tax" href="' . esc_url( get_term_link( $t ) ) . '">'
								. esc_html( $t->name ) . '</a>';
						}
					}
					?>
				</div>
				<?php
				// tdt_lh_checked is a unix timestamp (Link Health stores
				// time()), with a strtotime fallback for any legacy format.
				$tdt_ts = function_exists( 'tdt_verified_ts' ) ? tdt_verified_ts( $id ) : 0;
				if ( ! $tdt_ts ) {
					$tdt_raw = trim( (string) get_post_meta( $id, 'tdt_lh_checked', true ) );
					$tdt_ts  = is_numeric( $tdt_raw ) ? (int) $tdt_raw : (int) strtotime( $tdt_raw );
				}
				if ( $tdt_ts ) : ?>
					<p class="tdt-tool__checked">Link last checked <?php echo esc_html( date_i18n( get_option( 'date_format' ), $tdt_ts ) ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $target ) : ?>
				<a class="tdt-btn" href="<?php echo esc_url( $target ); ?>" target="_blank" rel="<?php echo esc_attr( function_exists( 'tdt_mk_link_rel' ) ? tdt_mk_link_rel( $id, $monetised ) : 'noopener nofollow sponsored' ); ?>">
					Visit <?php echo esc_html( get_the_title() ); ?> &nbsp;&rarr;
				</a>
				<?php echo tdt_affiliate_notice( $monetised ); // phpcs:ignore ?>
			<?php endif; ?>
			<?php if ( function_exists( 'tdt_tc_button' ) ) { tdt_tc_button( $id ); } ?>
		</div>

		<?php if ( $oss ) : ?>
			<div class="tdt-oss-panel">
				<span class="tdt-oss-panel__label">Open source</span>
				<div class="tdt-oss-panel__body">
					<?php if ( $license ) : ?>
						<span class="tdt-oss-panel__lic"><?php echo esc_html( $license ); ?></span>
					<?php endif; ?>
					<?php if ( $repo ) : ?>
						<a href="<?php echo esc_url( $repo ); ?>" target="_blank" rel="noopener">View source &rarr;</a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $deal ) : ?>
			<div class="tdt-deal">
				<strong>Discount</strong>
				<span><?php echo esc_html( $deal ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( $summary ) : ?>
			<p class="tdt-tool__lede"><?php echo esc_html( $summary ); ?></p>
		<?php endif; ?>

		<div class="tdt-tool__facts">
			<?php if ( $price ) : ?>
				<div><span>Price</span><b><?php echo esc_html( $price ); ?></b></div>
			<?php endif; ?>
			<?php if ( $platforms ) : ?>
				<div><span>Platforms</span><b><?php echo esc_html( $platforms ); ?></b></div>
			<?php endif; ?>
			<?php
			$personas = get_the_terms( $id, 'tool_persona' );
			if ( $personas && ! is_wp_error( $personas ) ) :
				$names = wp_list_pluck( $personas, 'name' ); ?>
				<div><span>Best for</span><b><?php echo esc_html( implode( ', ', $names ) ); ?></b></div>
			<?php endif; ?>
		</div>

		<?php
		// Step 1: "At a glance" box — one scannable row of the facts a
		// comparison shopper wants, plus the correction path. With the
		// correction_links flag OFF this is the legacy paid-form link,
		// byte-for-byte; with it ON, readers use the free Report widget and
		// makers get a separate free claim link.
		$tdt_votes = (int) get_post_meta( $id, 'tool_votes', true );
		$tdt_model_labels = array(
			'free' => 'Free', 'freemium' => 'Freemium', 'subscription' => 'Paid subscription',
			'one-time' => 'One-time purchase', 'quote' => 'Quote / custom',
		);
		?>
		<aside class="tdt-glance" aria-label="At a glance">
			<span class="tdt-glance__title">At a glance</span>
			<ul>
				<?php if ( $price ) : ?><li><span>Price</span><b><?php echo esc_html( $price ); ?></b></li><?php endif; ?>
				<?php if ( $model && isset( $tdt_model_labels[ $model ] ) ) : ?><li><span>Model</span><b><?php echo esc_html( $tdt_model_labels[ $model ] ); ?></b></li><?php endif; ?>
				<?php if ( $platforms ) : ?><li><span>Runs on</span><b><?php echo esc_html( $platforms ); ?></b></li><?php endif; ?>
				<?php if ( $oss ) : ?><li><span>Licence</span><b><?php echo esc_html( $license ? $license . ' (open source)' : 'Open source' ); ?></b></li><?php endif; ?>
				<?php if ( ! empty( $tdt_ts ) ) : ?><li><span>Link checked</span><b><?php echo esc_html( date_i18n( get_option( 'date_format' ), $tdt_ts ) ); ?></b></li><?php endif; ?>
				<?php if ( $tdt_votes > 0 ) : ?><li><span>Useful votes</span><b><?php echo (int) $tdt_votes; ?></b></li><?php endif; ?>
			</ul>
			<?php
			$tdt_fix = '<a class="tdt-glance__fix" href="' . esc_url( home_url( '/submit-tool/?suggest=' . rawurlencode( get_the_title( $id ) ) ) ) . '">Spot something wrong? Submit a correction &rarr;</a>';
			if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'correction_links' ) ) {
				$tdt_tool_url = (string) get_post_meta( $id, 'tool_url', true );
				$tdt_mailto   = 'mailto:hello@thedesigntools.site?subject=' . rawurlencode( 'Correction for ' . get_the_title( $id ) . ' — ' . $tdt_tool_url );
				$tdt_fix = '<button type="button" class="tdt-glance__fix" data-tdt-bug-open>'
					. esc_html( function_exists( 'tdt_journey_copy_line' ) ? tdt_journey_copy_line( 'correction_reader' ) : 'Spot something wrong? Submit a correction' ) . ' &rarr;</button>'
					. '<a class="tdt-glance__fix" href="' . esc_url( $tdt_mailto ) . '">'
					. esc_html( function_exists( 'tdt_journey_copy_line' ) ? tdt_journey_copy_line( 'correction_mailto' ) : 'Email us instead' ) . '</a>';
				if ( function_exists( 'tdt_mk_is_claimed' ) ) {
					$tdt_claimed = tdt_mk_is_claimed( $id ) || ( function_exists( 'tdt_mk_is_verified' ) && tdt_mk_is_verified( $id ) );
					$tdt_fix .= $tdt_claimed
						? '<a class="tdt-glance__fix" href="' . esc_url( home_url( '/maker/' ) ) . '">Maker sign-in</a>'
						: '<a class="tdt-glance__fix" href="' . esc_url( home_url( '/maker/?claim=' . (int) $id ) ) . '">'
							. esc_html( function_exists( 'tdt_journey_copy_line' ) ? tdt_journey_copy_line( 'correction_maker' ) : 'Are you the maker? Claim this page (free)' ) . '</a>';
				}
			}
			echo $tdt_fix; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — assembled from escaped parts above
			?>
		</aside>

		<?php
		/* A large share of imported tools carry tool_why identical to
		   tool_summary, which printed the same paragraph twice — once as the
		   lede above the facts table and again under this heading. Show the
		   section only when it genuinely adds something. */
		$why_norm     = trim( preg_replace( '/\s+/u', ' ', (string) $why ) );
		$summary_norm = trim( preg_replace( '/\s+/u', ' ', (string) $summary ) );
		$why_is_new   = ( '' !== $why_norm && 0 !== strcasecmp( $why_norm, $summary_norm ) );
		?>
		<?php $tdt_fast = function_exists( 'tdt_ia_is_instant_tool' ) && tdt_ia_is_instant_tool( $id ); ?>
		<?php if ( $tdt_fast ) : // paid Maker Verified listing (was the $5 fast track): say so, and don't call it a recommendation ?>
			<p class="tdt-fasttrack-note" style="font-size:13px;color:var(--sub,#555);border:1px solid var(--line,#ddd);border-radius:10px;padding:8px 12px;display:inline-block"><strong>Maker Verified listing.</strong> The maker paid to be listed without waiting for our review queue. We wrote this page in our usual neutral format; the maker can ask for changes, and we check each one. <a href="/editorial-policy/">How listings work</a></p>
		<?php endif; ?>
		<?php
		// Step 1 tabs: Overview | Pricing | Alternatives. All panels stay in
		// the DOM (SEO + no-JS keep everything visible); the footer script
		// only hides the inactive ones and the nav unhides itself with it.
		// No "Stacks using it" tab — no data source exists for it yet.
		?>
		<div class="tdt-tabs" role="tablist" aria-label="About <?php echo esc_attr( get_the_title( $id ) ); ?>" hidden>
			<button type="button" class="tdt-tab is-active" role="tab" aria-selected="true" data-tab="overview">Overview</button>
			<button type="button" class="tdt-tab" role="tab" aria-selected="false" data-tab="pricing">Pricing</button>
			<button type="button" class="tdt-tab" role="tab" aria-selected="false" data-tab="alternatives">Alternatives</button>
		</div>
		<div class="tdt-tabpanel" data-panel="overview">
		<?php if ( $why_is_new ) : ?>
			<h2><?php echo $tdt_fast ? 'What it is for' : 'Why we recommend it'; ?></h2>
			<p><?php echo esc_html( $why ); ?></p>
		<?php endif; ?>

		<?php $maker_reply_html = function_exists( 'tdt_mk_reply_html' ) ? tdt_mk_reply_html( $id ) : ''; ?>
		<?php if ( $strengths || $drawbacks ) : ?>
			<div class="tdt-pros-cons">
				<?php if ( $strengths ) : ?>
					<div class="tdt-pros">
						<h3>Strengths</h3>
						<ul><?php foreach ( $strengths as $s ) { echo '<li>' . esc_html( $s ) . '</li>'; } ?></ul>
					</div>
				<?php endif; ?>
				<?php if ( $drawbacks ) : ?>
					<div class="tdt-cons">
						<?php /* "Drawbacks" → "Keep in mind" 16 Sep 2026: same honest content
						   (tool_drawbacks is untouched), softer first impression for the tool
						   makers who read their own page — see 2-BUSINESS-PLAN.md ("the moat")
						   for why the substance itself didn't change, only the framing. */ ?>
						<h3>Keep in mind</h3>
						<ul><?php foreach ( $drawbacks as $d ) { echo '<li>' . esc_html( $d ) . '</li>'; } ?></ul>
						<?php if ( $maker_reply_html ) { echo $maker_reply_html; } // phpcs:ignore -- helper escapes maker-provided text ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( ! $drawbacks && $maker_reply_html ) { echo $maker_reply_html; } // phpcs:ignore -- show standalone if there is no Keep in mind card ?>

		<?php echo $content ? '<div class="tdt-tool__extra">' . $content . '</div>' : ''; // phpcs:ignore ?>
		</div><?php /* /.tdt-tabpanel overview */ ?>
		<div class="tdt-tabpanel" data-panel="pricing">

		<?php
		/* The price was only ever shown as a badge in the spec row, which is
		   not something a search engine can read as an answer and not where a
		   reader looks for one. This states it under a heading that matches
		   what people actually type. */
		if ( $price ) :
			$model_label = array(
				'free'         => 'Free',
				'freemium'     => 'Free tier, with paid plans',
				'subscription' => 'Subscription',
				'one-time'     => 'One-time purchase',
				'paid'         => 'Paid',
				'quote'        => 'Quote only',
			);
			?>
			<h2>How much does <?php echo esc_html( get_the_title( $id ) ); ?> cost?</h2>
			<p class="tdt-tool__price-answer"><strong><?php echo esc_html( $price ); ?></strong><?php
				if ( $model && isset( $model_label[ $model ] ) ) {
					echo ' &mdash; ' . esc_html( $model_label[ $model ] );
				}
			?>.</p>
			<p class="tdt-tool__price-note">List price, excluding tax. <a href="/design-tool-pricing/">Compare prices across the directory</a>.</p>
		<?php endif; ?>

		<?php $faq_items = tdt_tool_faq_items( $id ); ?>
		<?php if ( $faq_items ) : ?>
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
		<?php endif; ?>

		</div><?php /* /.tdt-tabpanel pricing */ ?>
		<div class="tdt-tabpanel" data-panel="alternatives">
		<?php
		$disc = tdt_discipline_slug( $id );
		if ( $disc ) :
			/* This used to be one random draw from the whole discipline, which
			   in a 50-tool discipline like Digital Product Design put analytics
			   tools under Figma — a section headed "alternatives" showing
			   things that are not alternatives reads as broken, not curated.
			   Match the narrow subcategory first (Figma's "Wireframing &
			   Prototyping"), fall back to the discipline only to fill the row,
			   and order deterministically so the same page does not show a
			   different set on every load. */
			$rel_terms  = get_the_terms( $id, 'tool_category' );
			$rel_narrow = array();
			if ( $rel_terms && ! is_wp_error( $rel_terms ) ) {
				foreach ( $rel_terms as $rel_term ) {
					if ( $rel_term->slug !== $disc ) {
						$rel_narrow[] = $rel_term->slug;
					}
				}
			}
			// Step 1: three competitors from the same (sub)discipline.
			$rel_base = array(
				'post_type'      => 'tool',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => array( $id ),
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			);
			$rel_ids = array();
			if ( $rel_narrow ) {
				$rel_ids = get_posts( array_merge( $rel_base, array(
					'tax_query' => array( array(
						'taxonomy' => 'tool_category',
						'field'    => 'slug',
						'terms'    => $rel_narrow,
					) ),
				) ) );
			}
			if ( count( $rel_ids ) < 3 ) {
				$rel_ids = array_merge( $rel_ids, get_posts( array_merge( $rel_base, array(
					'posts_per_page' => 3 - count( $rel_ids ),
					'post__not_in'   => array_merge( array( $id ), $rel_ids ),
					'tax_query'      => array( array(
						'taxonomy' => 'tool_category',
						'field'    => 'slug',
						'terms'    => $disc,
					) ),
				) ) ) );
			}
			if ( $rel_ids ) : ?>
				<?php /* "Figma alternatives" is a real, high-intent query with far
				   more volume than "Figma related tools" — nobody searches the
				   latter. Naming the tool in the heading also makes the section
				   self-describing when Google lifts it as a jump-to link. */ ?>
				<h2 class="tdt-related-title"><?php
					/* translators: %s: tool name */
					echo esc_html( get_the_title( $id ) ); ?> alternatives and related tools</h2>
				<?php
				/* The /X-alternatives/ pages exist to win the "X alternatives"
				   query — the one pattern where a curated directory can outrank
				   the vendor. They were built (957-1154 words) but no tool page
				   linked to them, so they started with zero internal link equity
				   from the very pages that rank for the tool's name. Each tool
				   page now links its own alternatives guide when one exists.
				   Slug mapping: the Adobe family lives under adobe-<product>
				   slugs while their alternatives pages use the natural name
				   (adobe-photoshop -> photoshop-alternatives). */
				$alt_slug = '';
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
				<?php endif; ?>
				<div class="tdt-grid">
					<?php foreach ( $rel_ids as $rel_id ) { echo tdt_tool_card( $rel_id ); } ?>
				</div>
			<?php endif;
		endif; ?>
		</div><?php /* /.tdt-tabpanel alternatives */ ?>

		<?php if ( $target ) : ?>
			<div class="tdt-tool__cta">
				<a class="tdt-btn tdt-btn--lg" href="<?php echo esc_url( $target ); ?>" target="_blank" rel="<?php echo esc_attr( function_exists( 'tdt_mk_link_rel' ) ? tdt_mk_link_rel( $id, $monetised ) : 'noopener nofollow sponsored' ); ?>">
					Visit <?php echo esc_html( get_the_title() ); ?> &nbsp;&rarr;
				</a>
				<?php echo tdt_affiliate_notice( $monetised ); // phpcs:ignore ?>
			</div>
		<?php endif; ?>

		<?php echo do_shortcode( '[trademark_notice]' ); // phpcs:ignore ?>
	</div>
	<?php
	return ob_get_clean();
}, 20 );

/* Step 1 tabs behaviour: footer script (never inside the template output —
   gotcha #1). All panels are in the DOM for SEO/no-JS; this hides the
   inactive ones, unhides the nav, and honours #overview/#pricing/
   #alternatives deep links. */
add_action( 'wp_footer', function () {
	if ( ! is_singular( 'tool' ) ) { return; }
	?>
<script id="tdt-tool-tabs-js">
(function(){
	var root = document.querySelector('.tdt-tool');
	if (!root) { return; }
	var nav = root.querySelector('.tdt-tabs');
	var tabs = Array.prototype.slice.call(root.querySelectorAll('.tdt-tab'));
	var panels = Array.prototype.slice.call(root.querySelectorAll('.tdt-tabpanel'));
	if (!nav || !tabs.length || !panels.length) { return; }
	root.classList.add('is-tabs');
	nav.hidden = false;
	function show(name, push){
		var found = false;
		tabs.forEach(function(t){
			var on = t.getAttribute('data-tab') === name;
			if (on) { found = true; }
			t.classList.toggle('is-active', on);
			t.setAttribute('aria-selected', on ? 'true' : 'false');
		});
		if (!found) { name = 'overview'; }
		panels.forEach(function(p){
			var on = p.getAttribute('data-panel') === name;
			p.classList.toggle('is-active', on);
			if (on) { p.removeAttribute('hidden'); } else { p.setAttribute('hidden', ''); }
		});
		if (push !== false && window.history && window.history.replaceState) {
			var url = window.location.pathname + ('overview' === name ? '' : '#' + name);
			window.history.replaceState(null, '', url);
		}
	}
	tabs.forEach(function(t){
		t.addEventListener('click', function(){ show(t.getAttribute('data-tab')); });
	});
	var initial = (window.location.hash || '').replace('#', '');
	if ('pricing' !== initial && 'alternatives' !== initial) { initial = 'overview'; }
	show(initial, false);
})();
</script>
	<?php
}, 99 );

/* ------------------------------------- archive listing for tool taxonomies */

add_filter( 'the_content', function ( $content ) {
	if ( ! is_tax( array( 'tool_category', 'tool_persona' ) ) ) { return $content; }
	return $content;
} );

add_action( 'loop_start', function ( $query ) {
	if ( ! is_tax( array( 'tool_category', 'tool_persona' ) ) || ! $query->is_main_query() ) { return; }
}, 5 );

/* ------------------------------------------- archive grid for tool listings */

// Renders the current archive query (taxonomy or post-type archive) as cards.
add_shortcode( 'tools_archive', function () {
	global $wp_query;
	if ( empty( $wp_query->posts ) ) {
		return '<p class="tdt-empty">No tools here yet.</p>';
	}
	$out = '<div class="tdt-grid">';
	foreach ( $wp_query->posts as $p ) {
		$out .= tdt_tool_card( $p->ID );
	}
	$out .= '</div>';

	$total = (int) $wp_query->found_posts;
	$label = $total . ( 1 === $total ? ' tool' : ' tools' );
	return '<p class="tdt-count">' . esc_html( $label ) . '</p>' . $out;
} );

// Child disciplines shown as chips at the top of a parent discipline archive.
add_shortcode( 'tools_subnav', function () {
	if ( ! is_tax( 'tool_category' ) ) { return ''; }
	$term = get_queried_object();
	if ( ! $term || is_wp_error( $term ) ) { return ''; }

	$parent_id = $term->parent ? $term->parent : $term->term_id;
	$children  = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => $parent_id,
		'hide_empty' => true,
		'orderby'    => 'name',
	) );
	if ( is_wp_error( $children ) || ! $children ) { return ''; }

	// Counts on every chip (19 Sep 2026) so a 4-tool category is not a
	// surprise after the click. Same counter as the tiles and archive headers.
	$parent   = get_term( $parent_id, 'tool_category' );
	$on_child = ( (int) $term->term_id !== (int) $parent_id );
	$chip     = function ( $t, $label, $active ) {
		$n = function_exists( 'tdt_discipline_tool_count' ) ? (int) tdt_discipline_tool_count( $t ) : 0;
		return '<a class="tdt-chip' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( get_term_link( $t ) ) . '"'
			. ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $label )
			. ( $n ? '<span class="tdt-chip__count">' . $n . '</span>' : '' ) . '</a>';
	};
	$out  = '<nav class="tdt-subnav" aria-label="' . esc_attr( 'Categories in ' . $parent->name ) . '"><div class="tdt-filters">';
	$out .= $chip( $parent, $on_child ? 'All ' . $parent->name : 'All', ! $on_child );
	foreach ( $children as $c ) {
		$out .= $chip( $c, $c->name, (int) $c->term_id === (int) $term->term_id );
	}
	$out .= '</div>';

	// Open jobs for this discipline: moved here from inside the filter panel,
	// where it read as a filter. Hidden at 0 and if the Job Board is off.
	if ( ! $on_child && function_exists( 'tdt_jobs_get_facets' ) ) {
		$jf = tdt_jobs_get_facets();
		$jn = (int) ( $jf['disciplines'][ $term->slug ]['count'] ?? 0 );
		if ( $jn > 0 ) {
			$out .= '<a class="tdt-subnav__jobs" href="' . esc_url( home_url( '/jobs/?discipline=' . $term->slug ) ) . '">'
				. (int) $jn . ' ' . esc_html( $term->name ) . ' job' . ( 1 === $jn ? '' : 's' ) . ' open &rarr;</a>';
		}
	}
	$out .= '</nav>';
	$out .= '<style id="tdt-subnav-css">.tdt-subnav{display:flex;flex-direction:column;gap:10px}'
		. '.tdt-subnav .tdt-chip__count{margin-left:6px;font-size:12px;opacity:.75;font-variant-numeric:tabular-nums}'
		. '.tdt-subnav__jobs{align-self:flex-start;font-size:13px;color:var(--accent);text-decoration:underline;text-underline-offset:2px}'
		. '</style>';
	return $out;
} );

// Show more tools per page on tool archives.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) { return; }
	if ( $q->is_tax( array( 'tool_category', 'tool_persona' ) ) || $q->is_post_type_archive( 'tool' ) ) {
		$q->set( 'posts_per_page', 60 );
		$q->set( 'orderby', 'title' );
		$q->set( 'order', 'ASC' );
	}
} );

/* ------------------------------------------------- search relevance
   Site search ranked by date, so the exact tool someone typed lost to
   whatever was published most recently. Measured before the fix:
   searching "figma" put /tools/figma/ NINTH, behind three blog posts and
   five lesser Figma-adjacent entries; "blender" put Blender Cycles above
   Blender. On a directory whose entire job is "find me a tool", that is
   the search failing at the one thing it exists to do.

   Ordering is now: exact title match, then title starts-with, then title
   contains, then everything else — date only breaks ties inside a band.
   Deliberately not a relevance score over post_content: the query here is
   almost always a product name, and title matching is both the cheapest
   and the most predictable way to honour that. */
add_filter( 'posts_orderby', function ( $orderby, $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) { return $orderby; }
	$s = trim( (string) $q->get( 's' ) );
	if ( '' === $s ) { return $orderby; }
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $s ) . '%';
	return $wpdb->prepare(
		"CASE
			WHEN {$wpdb->posts}.post_title = %s THEN 0
			WHEN {$wpdb->posts}.post_title LIKE %s THEN 1
			WHEN {$wpdb->posts}.post_title LIKE %s THEN 2
			ELSE 3
		END ASC, {$wpdb->posts}.post_date DESC",
		$s,
		$wpdb->esc_like( $s ) . '%',
		$like
	);
}, 10, 2 );

/* --------------------------------------------------- curated sections */
// Cards for the hand-picked homepage sections (Top Partner Picks, Featured
// Design Tools, Essential AI Tools). Reads its list from the "Homepage
// Curation" options page — see snippet_cpt.php. Falls back to an elegant
// "open for partnership" placeholder when nothing has been picked yet.

function tdt_get_option( $key, $default = '' ) {
	if ( function_exists( 'get_field' ) ) {
		$v = get_field( $key, 'option' );
		if ( $v ) { return $v; }
	}
	return $default;
}

function tdt_sponsor_placeholder( $title ) {
	ob_start(); ?>
	<article class="tdt-card tdt-card--placeholder">
		<div class="tdt-card__link">
			<div class="tdt-card__cover">
				<span class="tdt-card__logo tdt-card__logo--dash">+</span>
			</div>
			<div class="tdt-card__body">
				<h3 class="tdt-card__title">This slot is open</h3>
				<p class="tdt-card__desc">Sponsor this <?php echo esc_html( $title ); ?> section and reach designers at the moment of decision. Limited to one partner per section.</p>
				<span class="tdt-card__foot">
					<a class="tdt-tag tdt-tag--sponsored" href="/advertise/">Advertise here &rarr;</a>
				</span>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

add_shortcode( 'curated_section', function ( $atts ) {
	$a = shortcode_atts( array(
		'meta_key'   => '',   // show_featured | show_partner_pick | show_essential_ai
		'title'      => '',
		'sponsored'  => 'no',
		'direct'     => 'no', // yes = cards link straight to referral URLs
		'min_filled' => 3,
		'limit'      => 8,
	), $atts );

	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $a['limit'],
		'orderby'        => 'modified',
		'order'          => 'DESC',
		'meta_query'     => array( array(
			'key'   => $a['meta_key'],
			'value' => '1',
		) ),
	) );

	$cards = array();
	$ids   = array();
	if ( $q->have_posts() ) {
		while ( $q->have_posts() ) {
			$q->the_post();
			$ids[]   = (int) get_the_ID();
			$cards[] = tdt_tool_card( get_the_ID(), 'yes' === $a['sponsored'], '', 'yes' === $a['direct'] );
		}
		wp_reset_postdata();
	}
	$found = count( $cards );

	// Sponsored placement (see tdt_ad_* below): the owner assigns one tool
	// per section on the "Sponsored Placements" admin screen. It renders as a
	// normal card with the Sponsored badge, inserted at a FIXED position so
	// organic ordering never moves. One sponsor per section, always labelled,
	// and skipped if the sponsored tool already appears organically in the
	// same grid — no dupes, no editorial slot stolen.
	$slots   = function_exists( 'tdt_ad_slots' ) ? tdt_ad_slots() : array();
	$ad_id   = function_exists( 'tdt_ad_tool_for' ) ? tdt_ad_tool_for( $a['meta_key'] ) : 0;
	$show_ad = $ad_id && ! in_array( $ad_id, $ids, true );
	if ( $show_ad ) {
		$at = min( 3, count( $cards ) ); // after the 3rd organic card
		array_splice( $cards, $at, 0, array( tdt_tool_card( $ad_id, true, '', true, true ) ) );
	} elseif ( ! $ad_id && ! empty( $slots[ $a['meta_key'] ]['show_open'] ) ) {
		// No sponsor set yet but the owner wants the slot advertised as open.
		$cards[] = tdt_sponsor_placeholder( $a['title'] );
	}

	$out = '<div class="tdt-grid">' . implode( '', $cards );
	$need = max( 0, (int) $a['min_filled'] - $found );
	for ( $i = 0; $i < $need; $i++ ) {
		$out .= tdt_sponsor_placeholder( $a['title'] );
	}
	$out .= '</div>';
	return $out;
} );

add_shortcode( 'curated_note', function ( $atts ) {
	$a = shortcode_atts( array( 'key' => '' ), $atts );
	$note = tdt_get_option( $a['key'] . '_note', '' );
	return $note ? '<p class="tdt-section-note">' . esc_html( $note ) . '</p>' : '';
} );
/* ----------------------------------------------------- sponsored slots */
// The /advertise/ page promises exactly one sponsored card inside the
// homepage "Featured Design Tools" and "Essential AI Tools" sections. This is
// the engine behind that promise: one tool per section, picked by the owner
// on Tools → Sponsored Placements, rendered as a normal card with the
// Sponsored badge and an outbound link (affiliate where one exists). The
// card is inserted at a fixed position by curated_section, so the organic
// tools never reorder and nobody can buy a position in the rankings.

const TDT_ADS_OPTION = 'tdt_ad_slots';

/* Read the sponsored-slot configuration. Shape (JSON option):
   { "show_featured":     { "tool_id": 123, "show_open": false, "expires": 0 },
     "show_essential_ai": { "tool_id": 0,   "show_open": true,  "expires": 0 } }
   "expires" is a unix timestamp, only ever set by a paid placement (see
   tdt_ad_slots_set() / snippet_vendor_accounts.php) — 0 means "no expiry",
   which is what every manually-picked slot has, same as before this field
   existed. Saving the admin form below always clears it: a manual choice in
   wp-admin is a deliberate, standing choice, not a timed one. */
function tdt_ad_slots( $bypass_cache = false ) {
	static $cache = null;
	if ( null !== $cache && ! $bypass_cache ) { return $cache; }

	$raw   = (string) get_option( TDT_ADS_OPTION, '' );
	$slots = $raw ? json_decode( $raw, true ) : array();
	if ( ! is_array( $slots ) ) { $slots = array(); }

	foreach ( array( 'show_featured', 'show_essential_ai' ) as $key ) {
		if ( ! isset( $slots[ $key ] ) || ! is_array( $slots[ $key ] ) ) {
			$slots[ $key ] = array( 'tool_id' => 0, 'show_open' => false, 'expires' => 0 );
		} else {
			$slots[ $key ]['tool_id']   = (int) ( $slots[ $key ]['tool_id'] ?? 0 );
			$slots[ $key ]['show_open'] = ! empty( $slots[ $key ]['show_open'] );
			$slots[ $key ]['expires']   = (int) ( $slots[ $key ]['expires'] ?? 0 );
		}
	}
	$cache = $slots;
	return $slots;
}

/* The published tool ID sponsoring this section, or 0 when there is none
   (including a paid placement whose "expires" timestamp has passed). */
function tdt_ad_tool_for( $meta_key ) {
	$slots = tdt_ad_slots();
	if ( ! isset( $slots[ $meta_key ] ) ) { return 0; }
	if ( $slots[ $meta_key ]['expires'] && $slots[ $meta_key ]['expires'] < time() ) { return 0; }
	$id = (int) $slots[ $meta_key ]['tool_id'];
	if ( $id <= 0 ) { return 0; }
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status || 'tool' !== $post->post_type ) { return 0; }
	return $id;
}

/* The first homepage slot that's empty or has expired, or '' if both are
   taken by a live placement. Used by snippet_vendor_accounts.php to place a
   just-purchased homepage feature without displacing an existing sponsor. */
function tdt_ad_slots_next_free() {
	$slots = tdt_ad_slots();
	foreach ( array( 'show_featured', 'show_essential_ai' ) as $key ) {
		$expired = $slots[ $key ]['expires'] && $slots[ $key ]['expires'] < time();
		if ( ! $slots[ $key ]['tool_id'] || $expired ) { return $key; }
	}
	return '';
}

/* Set a slot to a tool with an expiry timestamp (0 = never). Used for paid
   placements; the admin screen below never calls this — it saves without an
   expiry, which is the "no timer, my deliberate choice" case. */
function tdt_ad_slots_set( $key, $tool_id, $expires = 0 ) {
	if ( ! in_array( $key, array( 'show_featured', 'show_essential_ai' ), true ) ) { return false; }
	$slots = tdt_ad_slots();
	$slots[ $key ] = array( 'tool_id' => (int) $tool_id, 'show_open' => $slots[ $key ]['show_open'], 'expires' => (int) $expires );
	update_option( TDT_ADS_OPTION, wp_json_encode( $slots ) );
	wp_cache_flush();
	tdt_ad_slots( true ); // refresh this request's static cache so any later read in the same request sees it
	return true;
}

/* --------------------------------------------------- admin screen */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=tool',
		'Sponsored Placements',
		'Sponsored Placements',
		'manage_options',
		'tdt-ads',
		'tdt_ads_screen'
	);
} );

function tdt_ads_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	if ( isset( $_POST['tdt_ads_nonce'] ) && wp_verify_nonce( $_POST['tdt_ads_nonce'], 'tdt_ads_save' ) ) {
		$in    = ( isset( $_POST['tdt_ad_slots'] ) && is_array( $_POST['tdt_ad_slots'] ) ) ? $_POST['tdt_ad_slots'] : array();
		$slots = array();
		foreach ( array( 'show_featured', 'show_essential_ai' ) as $key ) {
			$slots[ $key ] = array(
				'tool_id'   => (int) ( $in[ $key ]['tool_id'] ?? 0 ),
				'show_open' => ! empty( $in[ $key ]['show_open'] ),
			);
		}
		update_option( TDT_ADS_OPTION, wp_json_encode( $slots ) );
		wp_cache_flush();
		echo '<div class="notice notice-success is-dismissible"><p>Saved. The homepage updates as soon as its page cache refreshes.</p></div>';
	}

	$slots = tdt_ad_slots();

	// One dropdown of every published tool, grouped by discipline, so a
	// non-technical owner can pick a sponsor without knowing its post ID.
	$groups = array();
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	while ( $q->have_posts() ) {
		$q->the_post();
		$terms = get_the_terms( get_the_ID(), 'tool_category' );
		$group = ( $terms && ! is_wp_error( $terms ) && $terms[0] ) ? $terms[0]->name : 'Other';
		$groups[ $group ][] = array( (int) get_the_ID(), get_the_title() );
	}
	wp_reset_postdata();
	ksort( $groups );

	$sections = array(
		'show_featured'     => array( 'Featured Design Tools', 'The first thing every visitor sees on the homepage.' ),
		'show_essential_ai' => array( 'Essential AI Tools', 'The AI-focused section, high search intent.' ),
	);
	?>
	<div class="wrap">
		<h1>Sponsored Placements</h1>
		<p style="max-width:70ch">Pick the one tool that sponsors each homepage section. It appears as a normal
		card in that section with a visible <strong>Sponsored</strong> badge, at a fixed position — organic
		ordering never changes, and a sponsor never gets a better ranking, a softer drawbacks section, or a
		competitor removed. That is the deal /advertise/ promises, and it is enforced here.</p>

		<form method="post">
			<?php wp_nonce_field( 'tdt_ads_save', 'tdt_ads_nonce' ); ?>
			<?php foreach ( $sections as $key => $meta ) : ?>
				<h2 style="margin-bottom:4px"><?php echo esc_html( $meta[0] ); ?></h2>
				<p style="margin-top:0;color:#646970;max-width:70ch"><?php echo esc_html( $meta[1] ); ?></p>
				<p>
					<select name="tdt_ad_slots[<?php echo esc_attr( $key ); ?>][tool_id]" style="max-width:560px">
						<option value="0">— No sponsor for this section —</option>
						<?php foreach ( $groups as $group => $tools ) : ?>
							<optgroup label="<?php echo esc_attr( $group ); ?>">
								<?php foreach ( $tools as $t ) : ?>
									<option value="<?php echo (int) $t[0]; ?>"<?php selected( (int) $slots[ $key ]['tool_id'], (int) $t[0] ); ?>>
										<?php echo esc_html( $t[1] ); ?>
									</option>
								<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label>
						<input type="checkbox" name="tdt_ad_slots[<?php echo esc_attr( $key ); ?>][show_open]" value="1"<?php checked( $slots[ $key ]['show_open'] ); ?>>
						Show a &ldquo;This slot is open &mdash; Advertise here&rdquo; card when no sponsor is set
					</label>
				</p>
				<?php
				$pick = (int) $slots[ $key ]['tool_id'];
				if ( $pick ) :
					$name = get_the_title( $pick );
					$url  = function_exists( 'tdt_outbound_url' ) ? tdt_outbound_url( $pick ) : '';
					if ( ! $url ) { $url = get_permalink( $pick ); }
					?>
					<p style="color:#2271b1">Currently showing: <strong><?php echo esc_html( $name ); ?></strong>
					&mdash; the card links out to <?php echo esc_url( $url ); ?></p>
				<?php endif; ?>
			<?php endforeach; ?>
			<p><button type="submit" class="button button-primary">Save placements</button></p>
		</form>

		<hr style="max-width:760px">
		<p style="max-width:70ch;color:#646970">For the full menu of placements (discipline pages, articles, newsletter)
		see the <a href="<?php echo esc_url( home_url( '/advertise/' ) ); ?>" target="_blank" rel="noopener">advertise page</a>.
		Every placement is always labelled <em>Sponsored</em> — no native ads disguised as editorial.</p>
	</div>
	<?php
}


/* ------------------------------------------------------------- deal cards */

function tdt_deal_card( $post_id ) {
	$title = get_the_title( $post_id );
	$code  = get_post_meta( $post_id, 'tool_discount_code', true );
	$why   = get_post_meta( $post_id, 'tool_summary', true );
	$url = function_exists( 'tdt_outbound_url' ) ? tdt_outbound_url( $post_id ) : '';
	if ( ! $url ) { $url = get_post_meta( $post_id, 'tool_affiliate_url', true ); }
	if ( ! $url ) { $url = get_post_meta( $post_id, 'tool_url', true ); }
	$logo  = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
	if ( ! $logo ) { $logo = tdt_logo_url( $url ); }

	ob_start(); ?>
	<a class="tdt-deal-card" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener nofollow sponsored">
		<div class="tdt-deal-card__banner">
			<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $title ); ?> logo"><?php endif; ?>
		</div>
		<div class="tdt-deal-card__body">
			<h3><?php echo esc_html( $title ); ?></h3>
			<p><?php echo esc_html( wp_trim_words( $why, 16 ) ); ?></p>
			<?php if ( $code ) : ?>
				<span class="tdt-code-chip"><?php echo esc_html( $code ); ?></span>
			<?php else : ?>
				<span class="tdt-code-chip tdt-code-chip--link">Get the deal &rarr;</span>
			<?php endif; ?>
		</div>
	</a>
	<?php
	return ob_get_clean();
}

function tdt_deal_placeholder() {
	ob_start(); ?>
	<div class="tdt-deal-card tdt-deal-card--placeholder">
		<div class="tdt-deal-card__banner tdt-deal-card__banner--dash">%</div>
		<div class="tdt-deal-card__body">
			<h3>Partner discount coming soon</h3>
			<p>We're finalizing exclusive codes with tool partners &mdash; check back soon.</p>
			<span class="tdt-code-chip tdt-code-chip--soon">Soon</span>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode( 'deals_section', function ( $atts ) {
	$a = shortcode_atts( array( 'min_filled' => 3, 'limit' => 8 ), $atts );

	// Any tool with a Discount Code filled in automatically qualifies —
	// no separate checkbox to remember.
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $a['limit'],
		'meta_query'     => array( array(
			'key'     => 'tool_discount_code',
			'value'   => '',
			'compare' => '!=',
		) ),
	) );

	$out = '<div class="tdt-deal-grid">';
	$found = 0;
	if ( $q->have_posts() ) {
		while ( $q->have_posts() ) {
			$q->the_post();
			$out .= tdt_deal_card( get_the_ID() );
			$found++;
		}
		wp_reset_postdata();
	}
	// With zero real deals, padding the grid with three identical "exclusive
	// codes coming soon" cards advertised something that did not exist — on a
	// site whose entire moat is not overselling. One honest empty state is
	// better than three fake shelves. Placeholders still pad a PARTIALLY
	// filled row, where they read as "more to come" rather than as an offer.
	if ( 0 === $found ) {
		$out .= '</div><p class="tdt-deals-empty">No exclusive discount codes are live right now. '
			. 'When one is, it will be here &mdash; and not before. In the meantime the '
			. '<a href="/free-tools/">tools we built</a> and the '
			. '<a href="/open-source/">open-source options</a> are free anyway.</p>';
		return $out;
	}
	$need = max( 0, (int) $a['min_filled'] - $found );
	for ( $i = 0; $i < $need; $i++ ) {
		$out .= tdt_deal_placeholder();
	}
	$out .= '</div>';
	return $out;
} );

/* ------------------------------------------------------- partner offers */
// Referral/affiliate links the owner has personally signed up for (hosting,
// freelance marketplaces, etc.) — not directory tools, so this deliberately
// reuses the deal-card visual language rather than tdt_tool_card. A small
// "Referral" badge and a disclosure line are baked in here rather than left
// to be remembered per-page: FTC/EU rules require the disclosure to sit near
// the link, not just once somewhere on the site.

/* Published, and either evergreen (no partner_expires) or still inside it. */
function tdt_partner_is_live( $post_id ) {
	if ( 'publish' !== get_post_status( $post_id ) ) { return false; }
	$expires = (string) get_post_meta( $post_id, 'partner_expires', true );
	return ! $expires || $expires >= current_time( 'Y-m-d' );
}

function tdt_partner_card( $post_id ) {
	$title   = get_the_title( $post_id );
	$tagline = get_post_meta( $post_id, 'partner_tagline', true );
	$url     = get_post_meta( $post_id, 'partner_url', true );
	$cta     = get_post_meta( $post_id, 'partner_cta', true );
	$code    = get_post_meta( $post_id, 'partner_discount_code', true );
	if ( ! $cta ) { $cta = 'Get started'; }
	// A Featured Image, if set, is a real banner and can fill the frame.
	// Otherwise we fall back to the site's favicon, which is typically 32px —
	// far too small to stretch across the banner, so it gets the tile treatment
	// below instead. The two cases are styled differently on purpose.
	$thumb   = get_the_post_thumbnail_url( $post_id, 'medium' );
	$logo    = $thumb ? $thumb : tdt_logo_url( $url );
	$initial = mb_strtoupper( mb_substr( $title, 0, 1 ) );

	ob_start(); ?>
	<a class="tdt-deal-card tdt-partner-card" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener nofollow sponsored">
		<div class="tdt-deal-card__banner tdt-partner-card__banner" style="--tint:<?php echo (int) tdt_tool_hue( $post_id ); ?>">
			<?php if ( $thumb ) : ?>
				<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" decoding="async">
			<?php else : ?>
				<span class="tdt-partner-card__logo<?php echo $logo ? '' : ' no-logo'; ?>" data-initial="<?php echo esc_attr( $initial ); ?>">
					<?php if ( $logo ) : ?>
						<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $title ); ?> logo"
						     width="40" height="40" loading="lazy" decoding="async"
						     <?php if ( $url ) : ?>data-fb="<?php echo esc_url( tdt_logo_url_alt( $url ) ); ?>"<?php endif; ?>
						     onerror="if(this.dataset.fb){this.src=this.dataset.fb;this.dataset.fb='';}else{this.parentNode.classList.add('no-logo');this.remove();}">
					<?php endif; ?>
				</span>
			<?php endif; ?>
			<span class="tdt-tag tdt-tag--sponsored tdt-partner-card__badge">Referral</span>
		</div>
		<div class="tdt-deal-card__body">
			<h3><?php echo esc_html( $title ); ?></h3>
			<p><?php echo esc_html( $tagline ); ?></p>
			<?php if ( $code ) : ?>
				<span class="tdt-code-chip"><?php echo esc_html( $code ); ?></span>
			<?php endif; ?>
			<span class="tdt-code-chip tdt-code-chip--link"><?php echo esc_html( $cta ); ?> &rarr;</span>
		</div>
	</a>
	<?php
	return ob_get_clean();
}

add_shortcode( 'partner_offers', function ( $atts ) {
	$a = shortcode_atts( array( 'limit' => 6 ), $atts );
	// posts_per_page is padded and filtered in PHP rather than trusted
	// straight from the query, because an expired-but-still-published offer
	// (partner_expires in the past) must not count toward or fill a slot.
	$q = new WP_Query( array(
		'post_type'      => 'tdt_partner',
		'post_status'    => 'publish',
		'posts_per_page' => max( 20, (int) $a['limit'] * 3 ),
		'meta_key'       => 'partner_order',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	) );
	if ( ! $q->have_posts() ) { wp_reset_postdata(); return ''; }

	$shown = 0;
	$out   = '<div class="tdt-grid tdt-deal-grid">';
	while ( $q->have_posts() && $shown < (int) $a['limit'] ) {
		$q->the_post();
		if ( ! tdt_partner_is_live( get_the_ID() ) ) { continue; }
		$out .= tdt_partner_card( get_the_ID() );
		$shown++;
	}
	wp_reset_postdata();
	if ( ! $shown ) { return ''; }
	$out .= '</div>';
	$out .= '<p class="tdt-partner-disclosure">Referral links: if you sign up through one of these, '
		. 'thedesigntools.site may earn a commission at no extra cost to you. '
		. 'We only link services we actually use ourselves.</p>';
	return $out;
} );

/* --------------------------------------------------------------- newsletter */

add_shortcode( 'newsletter_form', function ( $atts ) {
	$a = shortcode_atts( array(
		// Copy deliberately makes no frequency promise and no discount claim.
		// The previous line ("Weekly roundups ... exclusive discounts") offered
		// two things the site cannot currently deliver: nothing has been sent
		// on a schedule yet, and there are zero discount codes in the
		// directory. Overclaiming at the point of signup is the fastest route
		// to unsubscribes, and it contradicts the drawbacks-first standard the
		// whole directory is built on.
		'title'   => 'New tools, worth knowing about',
		'note'    => 'An occasional email when something genuinely good lands — with its drawbacks, not just the pitch.',
		'button'  => 'Subscribe',
		'variant' => '',
	), $atts );

	$classes = 'tdt-newsletter';
	if ( 'inline' === $a['variant'] ) { $classes .= ' tdt-newsletter--inline'; }

	// No element IDs: the form can now legitimately appear more than once on a
	// page (in-article plus a section further down). Duplicate IDs are invalid
	// HTML and, more practically, the old getElementById handler bound to only
	// the first one — the second form would fall through to a native submit
	// and reload the page. Handler now binds by class and scopes its status
	// message to the closest wrapper.
	ob_start(); ?>
	<div class="<?php echo esc_attr( $classes ); ?>">
		<h2><?php echo esc_html( $a['title'] ); ?></h2>
		<p><?php echo esc_html( $a['note'] ); ?></p>
		<form class="tdt-newsletter__form">
			<input type="text" name="hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<input type="email" name="email" required placeholder="you@studio.com" aria-label="Email address">
			<button type="submit"><?php echo esc_html( $a['button'] ); ?></button>
		</form>
		<p class="tdt-newsletter__msg" role="status"></p>
		<p class="tdt-newsletter__fine">No spam, unsubscribe in one click. <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy</a>.</p>
	</div>
	<?php
	return ob_get_clean();
} );

/* Signup after every blog post.
   Added with a the_content filter rather than pasted into each post: it then
   appears on every future post automatically with nothing to remember at
   publish time, and the wording lives in exactly one place. Scoped to single
   blog posts — tool pages, archives and static pages are untouched. Priority
   20 puts it after wpautop (10) so the markup is never reflowed. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) { return $content; }
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }

	return $content . do_shortcode(
		'[newsletter_form variant="inline"'
		. ' title="Get the next one by email"'
		. ' note="Occasional, honest write-ups on design tools — including where they fall short."'
		. ' button="Send it"]'
	);
}, 20 );

/* ------------------------------------------------------- persona spotlight */

add_shortcode( 'persona_grid', function ( $atts ) {
	$a = shortcode_atts( array( 'persona' => '', 'limit' => 8 ), $atts );
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $a['limit'],
		'orderby'        => 'title',
		'order'          => 'ASC',
		'tax_query'      => array( array(
			'taxonomy' => 'tool_persona', 'field' => 'slug', 'terms' => $a['persona'],
		) ),
	) );
	if ( ! $q->have_posts() ) { return '<p class="tdt-empty">No tools tagged yet.</p>'; }
	$out = '<div class="tdt-grid">';
	while ( $q->have_posts() ) { $q->the_post(); $out .= tdt_tool_card( get_the_ID() ); }
	wp_reset_postdata();
	return $out . '</div>';
} );

/* --------------------------------------------------- discipline picker */
// A monogram-badge grid of all disciplines, for the homepage — lets people
// jump straight to what they need instead of scrolling past every section.

function tdt_discipline_monogram( $name, $slug = '' ) {
	// Auto-derived initials looked inconsistent — a single-word discipline
	// like "Architecture" produced one letter while everything else got two,
	// and "AI & Vibe Coding" derived to "AV" rather than the more readable
	// "AI". A fixed map keeps every badge the same two-character shape.
	$map = array(
		'architecture'               => 'AR',
		'ai-vibe-coding'             => 'AI',
		'cross-discipline-workflow'  => 'CD',
		'design-systems-ui-kits'     => 'DS',
		'digital-product-design'     => 'DP',
		'graphic-design'             => 'GD',
		'learning-certification'     => 'LC',
		'physical-product-design'    => 'PP',
		'web-builders-no-code'       => 'WB',
	);
	if ( $slug && isset( $map[ $slug ] ) ) { return $map[ $slug ]; }

	// Fallback for any future discipline added without a map entry — always
	// returns exactly two characters so new badges stay visually consistent.
	$words   = preg_split( '/[\s&]+/', $name, -1, PREG_SPLIT_NO_EMPTY );
	$letters = array_map( function ( $w ) { return mb_strtoupper( mb_substr( $w, 0, 1 ) ); }, array_slice( $words, 0, 2 ) );
	$mono    = implode( '', $letters );
	return mb_substr( $mono . mb_strtoupper( $name ), 0, 2 );
}

add_shortcode( 'discipline_grid', function () {
	$terms = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'count',
		'order'      => 'DESC',
	) );
	if ( is_wp_error( $terms ) || ! $terms ) { return ''; }

	// Hue is assigned by rank, not by hashing. A hash (or golden-angle stepping
	// off term_id) spreads fine across 450+ tool cards, but across only nine
	// disciplines both left near-duplicate pairs — a hash put five of nine in
	// the greens, golden-angle still produced 35°/51° and 343°/358° pairs that
	// are indistinguishable at this lightness. Dividing the wheel by the actual
	// term count guarantees the maximum possible separation. Ordered by term_id
	// so the assignment is stable across page loads; adding a tenth discipline
	// re-spaces all nine, which is the correct trade for a set that changes
	// roughly never.
	$ordered = wp_list_pluck( $terms, 'term_id' );
	sort( $ordered );
	$positions = array_flip( $ordered );
	$step      = 360 / max( 1, count( $ordered ) );

	$out = '<div class="tdt-disc-grid">';
	foreach ( $terms as $t ) {
		$count = tdt_discipline_tool_count( $t );
		$hue   = (int) round( $positions[ $t->term_id ] * $step ) % 360;
		$out  .= '<a class="tdt-disc-card" href="' . esc_url( get_term_link( $t ) ) . '" style="--tint:' . (int) $hue . '">'
			. '<span class="tdt-disc-card__mono">' . esc_html( tdt_discipline_monogram( $t->name, $t->slug ) ) . '</span>'
			. '<span class="tdt-disc-card__name">' . esc_html( $t->name ) . '</span>'
			. '<span class="tdt-disc-card__count">' . (int) $count . ' tools</span>'
			. '</a>';
	}
	$out .= '</div>';
	return $out;
} );

function tdt_discipline_tool_count( $term ) {
	// The parent term's own count is NOT the full total, and the comment that
	// used to sit here claiming otherwise was measurably wrong. Some tools
	// carry only a subcategory term and never had the parent added, so
	// $term->count undercounts: on 11 Sep 2026 the Graphic Design homepage
	// tile read 102 while its own archive header read 129, because the
	// archive query uses include_children and a term count does not. A
	// visitor sees both numbers within one click of each other.
	//
	// Every surface now counts the way the archive counts, so the two can
	// never disagree again — and no tool data has to be corrected for the
	// numbers to be true. Cached for an hour because the homepage calls this
	// nine times; tdt_flush_discipline_counts() clears it whenever a tool is
	// saved or deleted.
	$term = is_object( $term ) ? $term : get_term( $term, 'tool_category' );
	if ( ! $term || is_wp_error( $term ) ) { return 0; }

	$key    = 'tdt_disc_count_' . (int) $term->term_id;
	$cached = get_transient( $key );
	if ( false !== $cached ) { return (int) $cached; }

	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'tax_query'      => array( array(
			'taxonomy'         => 'tool_category',
			'field'            => 'term_id',
			'terms'            => (int) $term->term_id,
			'include_children' => true,
		) ),
	) );
	$n = (int) $q->found_posts;
	wp_reset_postdata();

	set_transient( $key, $n, HOUR_IN_SECONDS );
	return $n;
}

function tdt_flush_discipline_counts() {
	$ids = get_terms( array( 'taxonomy' => 'tool_category', 'hide_empty' => false, 'fields' => 'ids' ) );
	if ( is_wp_error( $ids ) ) { return; }
	foreach ( (array) $ids as $id ) { delete_transient( 'tdt_disc_count_' . (int) $id ); }
	// Step 1: the /tools/ ItemList schema (snippet_seo.php) caches the first
	// 20 tools — a new/renamed tool must invalidate it too.
	delete_transient( 'tdt_tools_index_itemlist' );
}
add_action( 'save_post_tool', 'tdt_flush_discipline_counts' );
add_action( 'deleted_post', 'tdt_flush_discipline_counts' );
add_action( 'set_object_terms', 'tdt_flush_discipline_counts' );

function tdt_no_autop( $html ) {
	// The old version only collapsed whitespace strictly BETWEEN two tags
	// (>\s+<). That misses whitespace/newlines sitting around a TEXT node
	// inside a tag — e.g. "<button>\n\tOpen source only\n</button>" — and
	// wpautop() keys off exactly those leftover newlines to insert stray
	// <p>/<br> tags, which is what broke the open-source toggle button on
	// discipline archive pages (a <br> landed inside it, and the injected
	// closing/opening <p> around it desynced the DOM from what the click
	// handler expected).
	//
	// Fix: collapse ALL whitespace runs to a single space everywhere,
	// except inside <script> blocks, where JS can rely on ASI and a
	// collapsed newline could silently glue two statements together.
	$parts = preg_split( '/(<script\b[^>]*>.*?<\/script>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i % 2 ) { // even index = HTML outside <script>...</script>
			$part = preg_replace( '/\s+/', ' ', trim( $part ) );
			$parts[ $i ] = preg_replace( '/>\s+</', '><', $part );
		}
	}
	return implode( '', $parts );
}

/* ================================================ open-source landing page

   Two shortcodes powering /open-source/. The alternatives table is the
   reason this page exists: "open source alternative to X" is a high-intent
   query a new domain can realistically compete on, unlike head terms such
   as "design tools" where established directories are unassailable.

   Pairs are written honestly — where the open-source option is genuinely
   weaker, the note says so. A swap table that oversells is worthless to
   the reader and gets bounced, which defeats the SEO purpose anyway. */

add_shortcode( 'open_source_alternatives', function () {
	// Pulled from the tdt_alt CPT (Editable content snippet) instead of a
	// hardcoded array — see /wp-admin/edit.php?post_type=tdt_alt to edit.
	// Paid/alt tools are ACF post_object links to the Tool CPT, so a slug
	// change on either side never silently breaks this table.
	$q = new WP_Query( array(
		'post_type'      => 'tdt_alt',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => 'alt_order',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	) );

	$pairs = array();
	foreach ( $q->posts as $post ) {
		$alts = array();
		foreach ( array( 'alt_option_1', 'alt_option_2', 'alt_option_3' ) as $key ) {
			$id = (int) get_post_meta( $post->ID, $key, true );
			if ( $id ) {
				$alts[] = array( get_the_title( $id ), get_permalink( $id ) );
			}
		}
		if ( ! $alts ) { continue; }

		$paid_tool_id = (int) get_post_meta( $post->ID, 'alt_paid_tool', true );
		$pairs[]      = array(
			'paid_name' => get_post_meta( $post->ID, 'alt_paid_name', true ),
			'paid_url'  => $paid_tool_id ? get_permalink( $paid_tool_id ) : '',
			'alts'      => $alts,
			'note'      => get_post_meta( $post->ID, 'alt_note', true ),
		);
	}
	wp_reset_postdata();

	if ( ! $pairs ) { return ''; }

	ob_start(); ?>
	<div class="tdt-swap">
		<?php foreach ( $pairs as $p ) : ?>
			<div class="tdt-swap__row">
				<div class="tdt-swap__from">
					<span class="tdt-swap__label">Instead of</span>
					<?php if ( $p['paid_url'] ) : ?>
						<a href="<?php echo esc_url( $p['paid_url'] ); ?>"><?php echo esc_html( $p['paid_name'] ); ?></a>
					<?php else : ?>
						<span class="tdt-swap__plain"><?php echo esc_html( $p['paid_name'] ); ?></span>
					<?php endif; ?>
				</div>
				<div class="tdt-swap__arrow" aria-hidden="true">&rarr;</div>
				<div class="tdt-swap__to">
					<span class="tdt-swap__label">Try</span>
					<span class="tdt-swap__alts">
						<?php foreach ( $p['alts'] as $i => $a ) : ?><?php echo $i ? '<span class="tdt-swap__sep">or</span>' : ''; ?><a href="<?php echo esc_url( $a[1] ); ?>"><?php echo esc_html( $a[0] ); ?></a><?php endforeach; ?>
					</span>
					<p class="tdt-swap__note"><?php echo esc_html( $p['note'] ); ?></p>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

add_shortcode( 'open_source_stats', function () {
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => 'tool_open_source', 'value' => '1' ) ),
	) );
	$total    = count( $q->posts );
	$licenses = array();
	foreach ( $q->posts as $id ) {
		$l = get_post_meta( $id, 'tool_license', true );
		if ( $l ) { $licenses[ $l ] = ( $licenses[ $l ] ?? 0 ) + 1; }
	}
	arsort( $licenses );
	wp_reset_postdata();

	ob_start(); ?>
	<div class="tdt-oss-stats">
		<div class="tdt-oss-stat">
			<span class="tdt-oss-stat__n"><?php echo (int) $total; ?></span>
			<span class="tdt-oss-stat__l">open-source tools</span>
		</div>
		<div class="tdt-oss-stat">
			<span class="tdt-oss-stat__n"><?php echo count( $licenses ); ?></span>
			<span class="tdt-oss-stat__l">different licences</span>
		</div>
		<div class="tdt-oss-stat">
			<span class="tdt-oss-stat__n">&euro;0</span>
			<span class="tdt-oss-stat__l">to use any of them</span>
		</div>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

/* ---------------------------------------------------------- no sign-up */

add_shortcode( 'no_signup_hero', function () {
	$n = tdt_no_signup_count();
	ob_start(); ?>
	<div class="tdt-hero-wrap"><div class="tdt-hero">
		<span class="tdt-pill tdt-pill--live"><span class="tdt-pill__dot"></span><?php echo (int) $n; ?>+ tools, zero sign-ups</span>
		<p class="tdt-hero__title">Design tools that don&rsquo;t need an account</p>
		<p class="tdt-hero__lede">No email, no account, no paywall behind the first click. Every tool below works the moment you open it &mdash; hand-reviewed like everything else in this directory, with our own tools marked so you always know who built what.</p>
	</div></div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

function tdt_no_signup_count() {
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => 'tool_no_signup', 'value' => '1' ) ),
	) );
	$n = count( $q->posts );
	wp_reset_postdata();
	return $n;
}

add_shortcode( 'no_signup_stats', function () {
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => 'tool_no_signup', 'value' => '1' ) ),
	) );
	$total    = count( $q->posts );
	$in_house = 0;
	foreach ( $q->posts as $id ) {
		if ( get_post_meta( $id, 'tool_in_house', true ) ) { $in_house++; }
	}
	wp_reset_postdata();

	ob_start(); ?>
	<div class="tdt-oss-stats">
		<div class="tdt-oss-stat">
			<span class="tdt-oss-stat__n"><?php echo (int) $total; ?></span>
			<span class="tdt-oss-stat__l">no sign-up tools</span>
		</div>
		<div class="tdt-oss-stat">
			<span class="tdt-oss-stat__n"><?php echo (int) $in_house; ?></span>
			<span class="tdt-oss-stat__l">built and hosted by us</span>
		</div>
		<div class="tdt-oss-stat">
			<span class="tdt-oss-stat__n">0</span>
			<span class="tdt-oss-stat__l">accounts required</span>
		</div>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

add_shortcode( 'no_signup_explainer', function () {
	/* The count was hardcoded as "Five" while the stat block directly above
	   it counted the same tools live and said ten. Two different numbers for
	   one fact, on one page, is exactly the kind of thing that makes a
	   directory look unmaintained — so read it from the same meta the badge
	   and the stat already use. */
	$in_house = count( get_posts( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => 'tool_no_signup', 'value' => '1' ),
			array( 'key' => 'tool_in_house', 'value' => '1' ),
		),
	) ) );
	$words = array( 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve' );
	$count_word = isset( $words[ $in_house ] ) ? $words[ $in_house ] : (string) $in_house;
	ob_start(); ?>
	<div class="tdt-section-head"><div><h2>What makes this list different</h2><p class="tdt-section-note">Not just a list of links.</p></div></div>
	<p>Most no-sign-up tool lists stop at the link. Every tool here is reviewed individually &mdash; strengths and drawbacks both &mdash; the same editorial standard as the rest of this directory.<?php if ( $in_house ) : ?> <?php echo esc_html( $count_word ); ?> of these tools are ours: built, hosted and maintained by The Design Tools, marked with an <strong>In-House</strong> badge so you always know exactly who is behind the tool you are about to use.<?php endif; ?></p>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

/* ---------------------------------------------- the tools we built ------

   /free-tools/ used to carry a hand-written <ul> of the in-house tools. It
   drifted the way hand-written lists do: the intro said "Ten tools" above a
   list of eleven, and the page that sells the site's only original software
   was plain blue text links while every third-party tool in the directory
   got a logo, a pricing badge and a tinted card. The hub for what we
   actually built looked less finished than the listings for things we did
   not.

   This renders the same tdt_tool_card() the directory uses, from the same
   tool posts, so the set is edited where every other tool is edited (set
   "In-house" on the tool) and the count can never contradict the list. */

add_shortcode( 'tdt_in_house_tools', function ( $atts ) {
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => 'tool_in_house', 'value' => '1' ) ),
	) );
	if ( ! $q->have_posts() ) { wp_reset_postdata(); return ''; }

	$out = '<div class="tdt-grid tdt-grid--in-house">';
	while ( $q->have_posts() ) { $q->the_post(); $out .= tdt_tool_card( get_the_ID(), false ); }
	wp_reset_postdata();
	$out .= '</div>';
	return $out;
} );

/* The same set, counted. Lets the page's prose say how many there are
   without anyone having to remember to update it. */
add_shortcode( 'tdt_in_house_count', function () {
	$ids = get_posts( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => 'tool_in_house', 'value' => '1' ) ),
	) );
	$n     = count( $ids );
	$words = array( 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve' );
	return isset( $words[ $n ] ) ? $words[ $n ] : (string) $n;
} );

/* ------------------------------------------------ trademark attribution */
// Displaying several hundred third-party marks relies on nominative /
// referential fair use (US: the three-part test; EU: Art. 14(1)(c) EUTMR).
// Two of the three prongs are satisfied by design here — the tools cannot be
// identified without naming them, and only a small site icon is shown rather
// than full brand artwork. This notice addresses the third: making explicit
// that no endorsement or affiliation is claimed.
add_shortcode( 'trademark_notice', function () {
	/* The footer carries the same notice on every page, so on tool pages this
	   was the same 50 words twice (13 Sep 2026). Kept elsewhere. */
	if ( is_singular( 'tool' ) ) { return ''; }
	return '<p class="tdt-tm-notice">'
		. 'All product names, logos and brands referenced on this site are the property of '
		. 'their respective owners. They are used here for identification purposes only, to '
		. 'describe the tools being reviewed. Their use does not imply any affiliation with, '
		. 'endorsement by, or sponsorship of The Design Tools by those owners.'
		. '</p>';
} );

/* ------------------------------------------------------ FAQ accordion */

add_shortcode( 'faq_section', function () {
	// Pulled from the tdt_faq CPT (Editable content snippet) instead of a
	// hardcoded array — see /wp-admin/edit.php?post_type=tdt_faq to edit.
	$q = new WP_Query( array(
		'post_type'      => 'tdt_faq',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => 'faq_order',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	) );

	$faqs = array();
	foreach ( $q->posts as $post ) {
		$faqs[] = array(
			'q' => get_the_title( $post ),
			'a' => get_post_meta( $post->ID, 'faq_answer', true ),
		);
	}
	wp_reset_postdata();

	if ( ! $faqs ) { return ''; }

	ob_start(); ?>
	<div class="tdt-faq">
		<?php foreach ( $faqs as $i => $f ) : ?>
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
		document.querySelectorAll('.tdt-faq-trigger').forEach(function(btn){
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
	return tdt_no_autop( ob_get_clean() );
} );

/* -------------------------------------------------------- submit a tool */

add_shortcode( 'submit_tool_form', function ( $atts ) {
	$a = shortcode_atts( array(
		'intro' => 'Publish your tool for a one-time $1.99 USD payment.',
	), $atts );
	$cats = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'name' ) );
	// Review time and the confirmation line follow the auto-reply settings
	// (snippet 424, TDT Dashboard -> Auto-reply to new tools) when it is on.
	$tdt_sar_s       = function_exists( 'tdt_sar_settings' ) ? tdt_sar_settings() : array();
	$tdt_review_days = (int) ( $tdt_sar_s['review_days'] ?? 7 ) ?: 7;
	$tdt_ack_line    = ! empty( $tdt_sar_s['enabled'] )
		? 'We have just emailed you a confirmation from hello@thedesigntools.site (check your spam folder if you cannot see it). We will email you again with our decision within ' . $tdt_review_days . ' days.'
		: 'Your submission is in the queue. The decision comes from hello@thedesigntools.site within ' . $tdt_review_days . ' days — check your spam folder if it stays quiet.';

	ob_start(); ?>
	<div class="tdt-form-section">
	<p class="tdt-form-intro"><?php echo esc_html( $a['intro'] ); ?></p>
	<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
	<?php
	$jr = function_exists( 'tdt_journey_copy' ) ? tdt_journey_copy() : array();
	$eligibility = function_exists( 'tdt_journey_eligibility' ) ? tdt_journey_eligibility() : array();
	?>
	<nav class="tdt-journey-entries" aria-label="Choose how to proceed">
		<a class="tdt-journey-entry" href="<?php echo esc_url( home_url( '/suggest-tool/' ) ); ?>">
			<strong>Not sure it fits? Suggest it (free)</strong>
			<span>We check it against our curation standards and email the decision. Nothing is created or paid.</span>
		</a>
		<div class="tdt-journey-entry is-current" aria-current="step">
			<strong>Ready? Publish for $1.99</strong>
			<span>Pay once, we write the page and email the live link. You can preview before paying.</span>
		</div>
	</nav>
	<section class="tdt-journey-disclosure" aria-label="What you get">
		<h2>What you get</h2>
		<ul>
			<li>Your page carries a paid <strong>Maker verified</strong> label with a disclosure box.</li>
			<li>We write the page in our neutral format; you provide the facts below.</li>
			<li>It may be published without a drawbacks section.</li>
			<li>You get up to 3 edit requests per month.</li>
			<li>If we cannot publish your tool, we refund the full fee.</li>
		</ul>
		<?php if ( $eligibility ) : ?>
		<div class="tdt-journey-eligibility">
			<h3>What we list</h3>
			<ul><?php foreach ( (array) ( $eligibility['list'] ?? array() ) as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul>
			<h3>What we don't list</h3>
			<ul><?php foreach ( (array) ( $eligibility['dont_list'] ?? array() ) as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul>
		</div>
		<?php endif; ?>
	</section>
	<?php endif; ?>
	<form class="tdt-form" id="tdt-submit-form" novalidate>
	<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
	<div class="tdt-step" data-step="1" aria-label="Step 1: the basics">
		<div class="tdt-form-group">
			<label for="tsf-name">Tool name <span class="req">*</span></label>
			<input type="text" id="tsf-name" name="tool_name" required autocomplete="off">
		</div>
		<div class="tdt-form-group">
			<label for="tsf-url">Website <span class="req">*</span></label>
			<input type="url" id="tsf-url" name="tool_url" placeholder="https://" required>
		</div>
		<div class="tdt-form-group">
			<label for="tsf-cat">Category <span class="req">*</span></label>
			<select id="tsf-cat" name="tool_category" required>
				<option value="">Choose a discipline&hellip;</option>
				<?php if ( ! is_wp_error( $cats ) ) foreach ( $cats as $c ) : ?>
					<option value="<?php echo esc_attr( $c->slug ); ?>"><?php echo esc_html( $c->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="tdt-form-group">
			<label for="tsf-desc">Short description <span class="req">*</span></label>
			<textarea id="tsf-desc" name="tool_desc" rows="2" required
				placeholder="One or two sentences on what it does."></textarea>
		</div>
		<?php endif; // close the step 1 wrapper opened above ?>
		<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
		</div>
		<?php endif; ?>
		<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
		<div class="tdt-step" data-step="2" aria-label="Step 2: details" hidden>
		<?php endif; ?>
		<div class="tdt-form-group">
			<label for="tsf-price">Pricing <span class="req">*</span></label>
			<select id="tsf-price" name="tool_price" required>
				<option value="">Choose one&hellip;</option>
				<option value="free">Free</option>
				<option value="freemium">Freemium</option>
				<option value="subscription">Paid / Subscription</option>
				<option value="one-time">One-time purchase</option>
				<option value="quote">Quote / custom pricing</option>
			</select>
		</div>
		<?php
		// Step 1 extras: everything here is optional and only helps the
		// reviewer — starting price powers the directory's price slider,
		// platforms power its platform filter. Left empty, both get filled
		// during review (or guessed by the directory's own helpers).
		$tsf_platforms = function_exists( 'tdt_platform_choices' ) ? tdt_platform_choices() : array();
		?>
		<div class="tdt-form-group">
			<label for="tsf-starting">Starting price <span class="tdt-form-hint">(optional — USD per month, 0 = free)</span></label>
			<input type="number" id="tsf-starting" name="tool_starting_price" min="0" step="0.01" inputmode="decimal" placeholder="e.g. 12">
		</div>
		<div class="tdt-form-group tdt-form-checks">
			<label class="tdt-check" for="tsf-freeplan">
				<input type="checkbox" id="tsf-freeplan" name="tool_free_plan" value="1">
				<span>It has a free plan <span class="tdt-form-hint">(tick if any free tier exists)</span></span>
			</label>
		</div>
		<?php if ( $tsf_platforms ) : ?>
		<div class="tdt-form-group">
			<span class="tdt-form-label">Where does it run? <span class="tdt-form-hint">(optional — tick all that apply)</span></span>
			<div class="tdt-form-platforms">
				<?php foreach ( $tsf_platforms as $slug => $label ) : ?>
					<label class="tdt-check" for="tsf-plat-<?php echo esc_attr( sanitize_title( $slug ) ); ?>">
						<input type="checkbox" id="tsf-plat-<?php echo esc_attr( sanitize_title( $slug ) ); ?>" name="tool_platforms[]" value="<?php echo esc_attr( $slug ); ?>">
						<span><?php echo esc_html( $label ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<div class="tdt-form-group">
			<label for="tsf-why">Why it deserves a listing <span class="req">*</span></label>
			<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
			<span class="tdt-form-hint">Published verbatim on your page under &ldquo;What it is for&rdquo;. Write it for readers, not as a pitch.</span>
			<?php endif; ?>
			<textarea id="tsf-why" name="tool_why" rows="3" required
				placeholder="What makes it worth including?"></textarea>
		</div>
		<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
		</div>
		<div class="tdt-step" data-step="3" aria-label="Step 3: review and pay" hidden>
		<div class="tdt-journey-preview" id="tdt-journey-preview" aria-live="polite">
			<strong>Preview, not live yet</strong>
			<p>We add our neutral write-up after payment. The page will carry a paid Maker verified label and may have no drawbacks section.</p>
			<div class="tdt-journey-preview__card" id="tdt-journey-preview-card">Fill the fields to see a preview.</div>
		</div>
		<?php endif; ?>
		<div class="tdt-form-group">
			<label for="tsf-email">Your email <span class="req">*</span>&nbsp;<span class="tdt-form-hint">(required &mdash; your live link is emailed here)</span></label>
			<input type="email" id="tsf-email" name="submitter_email" required autocomplete="email" placeholder="you@studio.com">
		</div>
		<div class="tdt-form-group tdt-form-checks">
			<label class="tdt-check" for="tsf-terms">
				<input type="checkbox" id="tsf-terms" name="tsf_terms" value="1" required>
				<span>I accept the <a href="/terms/#paid-tool-publication" target="_blank" rel="noopener">publication terms</a>, confirm I may submit this tool, and request immediate publication. I understand that any applicable withdrawal right ends upon full performance where permitted by law. <span class="req">*</span></span>
			</label>
			<p class="tdt-form-hint" style="margin:6px 0 0">Want extra visibility as well? <a href="/advertise/">See sponsored placements</a> (separate from your submission, and it never affects whether your tool is accepted).</p>
		</div>
		<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
		</div>
		<div class="tdt-journey-nav" role="group" aria-label="Form steps">
			<button type="button" class="tdt-step-back" hidden>Back</button>
			<button type="button" class="tdt-step-next">Next</button>
		</div>
		<?php endif; ?>
		<input type="text" name="tsf_hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
		<button type="submit" class="tdt-form-submit">Continue to payment ($1.99)</button>
		<p class="tdt-form-note">Stripe confirms your payment, then we publish your tool and email you the link.</p>
		<details class="tdt-submit-terms" id="tdt-submit-terms">
			<summary>Submission terms</summary>
			<p>By submitting you confirm that you have the right to share this tool and the information you provide, and that the tool contains no malware, spyware, cryptominers, pirated or cracked software, adult content, or anything unlawful.</p>
			<p>Your $1.99 USD total covers initial publication. There is no minimum listing period. We may remove a listing that violates our terms or take listings offline if the directory closes. If we cannot publish your tool, we refund the full fee. Read the <a href="/terms/#paid-tool-publication">paid tool publication terms</a>.</p>
		</details>
		<div class="tdt-form-msg" id="tdt-form-msg" hidden></div>
	</form>
	<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'agent_prompt' ) ) : ?>
	<section class="tdt-agent-compact" aria-labelledby="tdt-agent-compact-title">
		<div class="tdt-agent-compact__row">
			<div>
				<h2 id="tdt-agent-compact-title"><?php echo esc_html( tdt_journey_copy_line( 'agent_panel_title' ) ); ?></h2>
				<p><?php echo esc_html( tdt_journey_copy_line( 'agent_compact_intro' ) ); ?></p>
			</div>
			<button type="button" class="tdt-agent-copy" id="tdt-agent-copy" aria-describedby="tdt-agent-compact-title"><?php echo esc_html( tdt_journey_copy_line( 'agent_button' ) ); ?></button>
		</div>
		<details class="tdt-agent-compact__details" id="tdt-agent-note">
			<summary><?php echo esc_html( tdt_journey_copy_line( 'agent_summary' ) ); ?></summary>
			<ol>
				<li><?php echo esc_html( tdt_journey_copy_line( 'agent_step1' ) ); ?></li>
				<li><?php echo esc_html( tdt_journey_copy_line( 'agent_step2' ) ); ?></li>
				<li><?php echo esc_html( tdt_journey_copy_line( 'agent_step3' ) ); ?></li>
			</ol>
			<p class="tdt-form-hint"><?php echo esc_html( tdt_journey_copy_line( 'agent_note' ) ); ?></p>
			<p class="tdt-form-hint">Instructions: <a href="<?php echo esc_url( home_url( '/submit.md' ) ); ?>">/submit.md</a> · <a href="<?php echo esc_url( rest_url( 'tdt-sugg/v1/spec' ) ); ?>">machine-readable spec</a></p>
		</details>
		<script type="application/json" id="tdt-agent-prompt-data"><?php echo wp_json_encode( tdt_journey_copy_line( 'agent_prompt' ), JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
		<script id="tdt-agent-copy-js">
		(function () {
			var btn = document.getElementById('tdt-agent-copy');
			var raw = document.getElementById('tdt-agent-prompt-data');
			if (!btn || !raw) return;
			var text = raw.textContent || '';
			btn.addEventListener('click', function () {
				var label = <?php echo wp_json_encode( tdt_journey_copy_line( 'agent_button' ) ); ?>;
				function done() { btn.textContent = 'Copied'; window.setTimeout(function () { btn.textContent = label; }, 1800); }
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(done, function () { done(); });
				} else {
					var ta = document.createElement('textarea');
					ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
					document.body.appendChild(ta); ta.select();
					try { document.execCommand('copy'); } catch (e) {}
					document.body.removeChild(ta);
					done();
				}
			});
		})();
		</script>
	</section>
	<?php endif; ?>
	</div>
	<style>
	/* Check-row rules were scoped to .tdt-form-checks, but the platforms
	   group never carried that class — its inputs fell through to the
	   generic .tdt-form-group input rule (width:100% + field padding/border)
	   and rendered as full-width boxes with the label dumped underneath.
	   Unscoped to label.tdt-check so every check row behaves, and the input
	   fully resets the field chrome (border/padding/box-shadow) that the
	   generic rule applies. */
	.tdt-form-label{display:block;font-size:13px;font-weight:650;color:var(--ink-2);margin-bottom:7px;letter-spacing:-.005em}
	.tdt-form-group label.tdt-check{display:flex;gap:10px;align-items:flex-start;font-size:var(--fs-sm,13px);line-height:1.5;color:var(--ink-2,#3F3F42);cursor:pointer;margin:0}
	.tdt-form-group label.tdt-check input[type=checkbox]{margin:2px 0 0;flex:0 0 auto;width:16px;height:16px;padding:0;border:0;border-radius:3px;background:none;box-shadow:none;accent-color:var(--accent,#2454FF);cursor:pointer}
	.tdt-form-group label.tdt-check input[type=checkbox]:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:2px}
	.tdt-form-group label.tdt-check a{color:var(--accent,#2454FF)}
	.tdt-form-checks.is-missing label.tdt-check span{color:var(--deal,#9A4708)}
	.tdt-form-platforms{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px 14px;align-items:start}
	.tdt-submit-terms{margin-top:14px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-sm,8px);padding:10px 14px;font-size:var(--fs-sm,13px);color:var(--ink-2,#3F3F42);background:var(--wash,#FAFAFB)}
	.tdt-submit-terms summary{cursor:pointer;font-weight:var(--fw-semi,600);color:var(--ink,#171717)}
	.tdt-submit-terms p{margin:10px 0 0;line-height:1.55}
	.tdt-agent-compact{margin:26px 0 0;padding:16px 0 0;border-top:1px solid var(--line,#E6E6E6);font-size:13px;line-height:1.6;color:var(--sub,#71717A)}
	.tdt-agent-compact__row{display:flex;gap:18px;align-items:center;justify-content:space-between;flex-wrap:wrap}
	.tdt-agent-compact h2{margin:0 0 4px;font-size:14px;font-weight:650;color:var(--ink-2,#3F3F42)}
	.tdt-agent-compact p{margin:0;max-width:68ch}
	.tdt-agent-compact__details{margin-top:12px}
	.tdt-agent-compact__details summary{cursor:pointer;font-weight:600;color:var(--ink-2,#3F3F42)}
	.tdt-agent-compact__details ol{margin:10px 0;padding-left:22px}
	.tdt-agent-copy{flex:none;min-height:40px;padding:9px 18px;border-radius:999px;border:1px solid var(--control-line,#8A8A94);background:var(--paper,#fff);color:var(--ink,#171717);font:inherit;font-weight:650;cursor:pointer}
	.tdt-agent-copy:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:2px}
	.tdt-journey-entries{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin:0 0 18px}
	.tdt-journey-entry{display:block;padding:14px 16px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-sm,10px);background:var(--paper,#fff);font-size:13px;line-height:1.5;color:var(--ink-2,#3F3F42);text-decoration:none}
	.tdt-journey-entry strong{display:block;margin-bottom:4px;color:var(--ink,#171717);font-size:14px}
	.tdt-journey-entry.is-current{border-color:var(--accent,#2454FF);background:var(--wash,#F5F8FF)}
	.tdt-journey-disclosure{margin:0 0 22px;padding:16px 18px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-sm,10px);background:var(--wash,#FAFAFB);font-size:13px;line-height:1.55;color:var(--ink-2,#3F3F42)}
	.tdt-journey-disclosure h2,.tdt-journey-disclosure h3{margin:0 0 8px;font-size:15px;color:var(--ink,#171717)}
	.tdt-journey-disclosure ul{margin:0 0 12px;padding-left:20px}
	.tdt-journey-eligibility h3{margin-top:12px;font-size:13px}
	.tdt-journey-nav{display:flex;justify-content:space-between;gap:12px;margin:16px 0 0}
	.tdt-journey-nav button{min-height:44px;padding:10px 20px;border-radius:999px;border:1px solid var(--control-line,#8A8A94);background:var(--paper,#fff);color:var(--ink,#171717);font:inherit;font-weight:650;cursor:pointer}
	.tdt-journey-nav .tdt-step-next{background:var(--solid,#171717);border-color:var(--solid,#171717);color:var(--solid-ink,#fff)}
	.tdt-journey-preview{margin:0 0 18px;padding:14px 16px;border:1px dashed var(--control-line,#8A8A94);border-radius:var(--r-sm,10px);font-size:13px;color:var(--ink-2,#3F3F42)}
	.tdt-journey-preview__card{margin-top:10px;font-size:14px}
	@media (max-width:700px){.tdt-journey-entries{grid-template-columns:1fr}}
	.tdt-success{text-align:center;padding:28px 20px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-lg,16px);background:var(--paper,#fff)}
	.tdt-success__mark{width:56px;height:56px;margin:0 auto 14px;display:block}
	.tdt-success__circle{stroke:var(--accent,#2454FF);stroke-width:2;stroke-dasharray:151;stroke-dashoffset:151;animation:tdt-draw .55s cubic-bezier(.16,1,.3,1) forwards}
	.tdt-success__check{stroke:var(--accent,#2454FF);stroke-width:3;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:36;stroke-dashoffset:36;animation:tdt-draw .3s ease-out .42s forwards}
	@keyframes tdt-draw{to{stroke-dashoffset:0}}
	.tdt-success__body>*{opacity:0;animation:tdt-rise .35s cubic-bezier(.16,1,.3,1) forwards}
	.tdt-success__body>*:nth-child(1){animation-delay:.30s}
	.tdt-success__body>*:nth-child(2){animation-delay:.38s}
	.tdt-success__body>*:nth-child(3){animation-delay:.46s}
	.tdt-success__body>*:nth-child(4){animation-delay:.54s}
	@keyframes tdt-rise{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
	.tdt-success h3{font-family:var(--font-display,inherit);font-size:var(--fs-xl,22px);margin:0 0 8px;color:var(--ink,#171717)}
	.tdt-success p{margin:0 auto 10px;max-width:46ch;font-size:var(--fs-base,15px);line-height:1.55;color:var(--ink-2,#3F3F42)}
	.tdt-success__meta{font-size:var(--fs-sm,13px);color:var(--sub,#71717A)}
	.tdt-success__actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:20px}
	.tdt-success__actions .tdt-success__action{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:12px 24px;border-radius:999px;font:inherit;font-size:14px;font-weight:650;line-height:1.2;text-decoration:none;cursor:pointer;transition:transform .28s var(--ease-spring,cubic-bezier(.16,1,.3,1)),background .16s,box-shadow .16s,border-color .16s,color .16s}
	.tdt-success__actions .tdt-success__action--primary{background:var(--solid,#171717);border:1px solid var(--solid,#171717);color:var(--solid-ink,#fff)}
	.tdt-success__actions .tdt-success__action--primary:hover{background:var(--accent,#2454FF);border-color:var(--accent,#2454FF);color:var(--accent-ink,#fff);transform:translateY(-1px);box-shadow:0 8px 20px rgba(23,23,23,.16)}
	.tdt-success__actions .tdt-success__action--primary:active{transform:translateY(0) scale(.985)}
	.tdt-success__actions .tdt-success__action--secondary{background:transparent;border:1px solid var(--control-line,#8A8A94);color:var(--ink,#171717)}
	.tdt-success__actions .tdt-success__action--secondary:hover{border-color:var(--accent,#2454FF);color:var(--accent,#2454FF)}
	.tdt-success__actions .tdt-success__action:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:3px}
	/* Anchors acting as buttons must never inherit prose link styling: the
	   theme's .page .wp-block-post-content p a rule (0,2,2) outranks the
	   classes above and turned the primary label blue + underlined on a black
	   background. Pinned with !important — same guard pattern as the nav. */
	.tdt-success__actions a.tdt-success__action--primary,.tdt-success__actions a.tdt-success__action--primary:link,.tdt-success__actions a.tdt-success__action--primary:visited{color:var(--solid-ink,#fff)!important;text-decoration:none!important}
	.tdt-success__actions a.tdt-success__action--primary:hover,.tdt-success__actions a.tdt-success__action--primary:active{color:var(--accent-ink,#fff)!important;text-decoration:none!important}
	.tdt-success__actions a.tdt-success__action--secondary,.tdt-success__actions a.tdt-success__action--secondary:link,.tdt-success__actions a.tdt-success__action--secondary:visited{color:var(--ink,#171717)!important;text-decoration:none!important}
	.tdt-success__actions a.tdt-success__action--secondary:hover,.tdt-success__actions a.tdt-success__action--secondary:active{color:var(--accent,#2454FF)!important;text-decoration:none!important}
	@media (prefers-reduced-motion:reduce){
	.tdt-success__circle,.tdt-success__check,.tdt-success__body>*{animation:none;opacity:1;stroke-dashoffset:0;transform:none}
	}
	</style>
	<script>
	(function(){
		var form = document.getElementById('tdt-submit-form');
		if (!form) return;
		var msg = document.getElementById('tdt-form-msg');
		// A search that found nothing in the directory (Compare's tool
		// picker, currently) can link here with ?suggest=<what they typed>
		// so the form doesn't ask them to type it twice. Deliberately not
		// called "name" — that collides with WordPress's own reserved
		// "name" query var (post-slug lookup) and 404s the page. Only fills
		// an empty box — if 391's sessionStorage draft-restore already put
		// something there (whichever of the two footer scripts happens to
		// run first), that wins.
		try {
			var presetName = new URLSearchParams(window.location.search).get('suggest');
			if (presetName && form.tool_name && !form.tool_name.value) { form.tool_name.value = presetName.slice(0, 200); }
		} catch (err) {}
		form.addEventListener('submit', function(e){
			e.preventDefault();
			if (form.tsf_hp.value) return; // honeypot tripped, silently drop
			var msgEl = document.getElementById('tdt-form-msg');
			if (form.tsf_terms && !form.tsf_terms.checked) {
				msgEl.hidden = false;
				msgEl.className = 'tdt-form-msg tdt-form-msg--err';
				msgEl.textContent = 'Please confirm the submission terms before sending.';
				var box = form.tsf_terms ? form.tsf_terms.closest('.tdt-form-checks') : null;
				if (box) { box.classList.add('is-missing'); }
				if (form.tsf_terms.focus) { form.tsf_terms.focus(); }
				return;
			}
			var btn = form.querySelector('.tdt-form-submit');
			btn.disabled = true; btn.textContent = 'Sending…';
			var toolName = (form.tool_name.value || '').trim();
			var body = new URLSearchParams();
			body.set('action', 'tdt_submit_tool');
			// FormData.forEach + set() keeps only the LAST value of a repeated
			// key — the platform checkboxes (tool_platforms[]) would arrive as
			// one platform instead of all ticked ones. Collect those first.
			var fd = new FormData(form);
			var plats = fd.getAll('tool_platforms[]');
			fd.forEach(function(v,k){ if (k !== 'tool_platforms[]') { body.set(k, v); } });
			plats.forEach(function(v){ body.append('tool_platforms[]', v); });
			fetch('<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			}).then(function(r){ return r.json(); }).then(function(d){
				msg.hidden = false;
				if (d && d.success) {
					msg.className = 'tdt-form-msg';
					msg.innerHTML =
						'<div class="tdt-success">' +
						'<svg class="tdt-success__mark" viewBox="0 0 52 52" aria-hidden="true">' +
						'<circle class="tdt-success__circle" cx="26" cy="26" r="24" fill="none"/>' +
						'<path class="tdt-success__check" fill="none" d="M15 27l7.5 7.5L37 20"/>' +
						'</svg>' +
						'<div class="tdt-success__body">' +
						'<h3>Submission received</h3>' +
						'<p>Thanks for sending' + (toolName ? ' <strong>' + toolName.replace(/</g,'&lt;') + '</strong>' : ' that') + '. A person reads every submission &mdash; there is no automatic acceptance.</p>' +
						'<p class="tdt-success__meta"><?php echo esc_js( $tdt_ack_line ); ?></p>' +
						'<div class="tdt-success__actions">' +
						'<a class="tdt-success__action tdt-success__action--primary" href="/tools/">Browse the directory</a>' +
						'<button type="button" class="tdt-success__action tdt-success__action--secondary" data-tdt-again>Submit another</button>' +
						'</div></div></div>';
					var again = msg.querySelector('[data-tdt-again]');
					if (again) { again.addEventListener('click', function(){
						form.reset(); form.hidden = false; msg.hidden = true; msg.innerHTML = '';
						form.appendChild(msg);
						btn.disabled = false; btn.textContent = 'Continue to payment ($1.99)';
						form.scrollIntoView({behavior:'smooth', block:'center'});
					}); }
					form.reset();
					// The message box lives inside the form; hiding the form
					// hid the success card with it (19 Sep 2026). Lift it out.
					if (msg.parentNode === form) { form.parentNode.insertBefore(msg, form); }
					form.hidden = true;
					msg.scrollIntoView({behavior:'smooth', block:'center'});
				} else {
					msg.className = 'tdt-form-msg tdt-form-msg--err';
					msg.textContent = (d && d.data) ? d.data : 'Something went wrong — please try again.';
					btn.disabled = false; btn.textContent = 'Continue to payment ($1.99)';
				}
			}).catch(function(){
				msg.hidden = false;
				msg.className = 'tdt-form-msg tdt-form-msg--err';
				msg.textContent = 'Network error — please try again.';
				btn.disabled = false; btn.textContent = 'Continue to payment ($1.99)';
			});
		});
	})();
	</script>
	<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'signed_prefill' ) ) : ?>
	<script id="tdt-journey-prefill">
	(function () {
		var form = document.getElementById('tdt-submit-form');
		if (!form) return;
		var token = new URLSearchParams(window.location.search).get('sg');
		if (!token) return;
		var hidden = document.createElement('input');
		hidden.type = 'hidden'; hidden.name = 'sg'; hidden.value = token;
		form.appendChild(hidden);
		fetch(<?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/prefill' ) ) ); ?> + '?sg=' + encodeURIComponent(token), { cache: 'no-store' })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (d) {
				if (!d) return;
				var map = {
					tool_name: 'tool_name', tool_url: 'tool_url', tool_category: 'tool_category', tool_desc: 'tool_desc',
					tool_price: 'tool_price', tool_why: 'tool_why', tool_starting_price: 'tool_starting_price'
				};
				Object.keys(map).forEach(function (k) {
					var el = form.elements[map[k]];
					if (el && !el.value && d[k]) { el.value = d[k]; }
				});
				if (d.tool_free_plan && form.elements.tool_free_plan) { form.elements.tool_free_plan.checked = true; }
				if (Array.isArray(d.tool_platforms)) {
					d.tool_platforms.forEach(function (v) {
						var box = form.querySelector('[name="tool_platforms[]"][value="' + v + '"]');
						if (box) { box.checked = true; }
					});
				}
			}).catch(function () {});
	})();
	</script>
	<?php endif; ?>
	<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'status_tracker' ) ) : ?>
	<script id="tdt-journey-resume">
	(function () {
		var form = document.getElementById('tdt-submit-form');
		if (!form) return;
		var rt = new URLSearchParams(window.location.search).get('rt');
		if (!rt) return;
		fetch(<?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/resume' ) ) ); ?> + '?rt=' + encodeURIComponent(rt), { cache: 'no-store' })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (d) {
				if (!d) return;
				var map = { tool_name: 'tool_name', tool_url: 'tool_url', tool_category: 'tool_category', tool_desc: 'tool_desc', tool_price: 'tool_price', tool_why: 'tool_why' };
				Object.keys(map).forEach(function (k) { var el = form.elements[map[k]]; if (el && d[k] && !el.value) { el.value = d[k]; } });
			}).catch(function () {});
	})();
	</script>
	<?php endif; ?>
	<?php if ( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'three_step_form' ) ) : ?>
	<script id="tdt-journey-steps">
	(function () {
		var form = document.getElementById('tdt-submit-form');
		if (!form) return;
		var steps = Array.prototype.slice.call(form.querySelectorAll('.tdt-step'));
		if (steps.length < 2) return;
		var next = form.querySelector('.tdt-step-next');
		var back = form.querySelector('.tdt-step-back');
		var submit = form.querySelector('.tdt-form-submit');
		var live = document.getElementById('tdt-journey-preview-card');
		var msg = document.getElementById('tdt-form-msg');
		var fitOn = <?php echo function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'fit_check' ) ? 'true' : 'false'; ?>;
		var i = 0;
		function show(n) {
			i = n;
			steps.forEach(function (s, k) { s.hidden = k !== n; });
			if (back) back.hidden = n === 0;
			if (next) next.hidden = n === steps.length - 1;
			if (submit) submit.hidden = n !== steps.length - 1;
			var first = steps[n].querySelector('input:not([type=hidden]),select,textarea');
			if (first && first.focus) first.focus();
			if (n === steps.length - 1 && live) preview();
		}
		if (next) next.addEventListener('click', function () {
			if (i >= steps.length - 1) return;
			if (i === 0 && fitOn) { fitThenNext(); return; }
			show(i + 1);
		});
		function fitThenNext() {
			var url = form.elements.tool_url ? form.elements.tool_url.value : '';
			var name = form.elements.tool_name ? form.elements.tool_name.value : '';
			var desc = form.elements.tool_desc ? form.elements.tool_desc.value : '';
			fetch(<?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/form-token' ) ) ); ?> + '?purpose=fit_check', { cache: 'no-store' })
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (t) {
					if (!t || !t.token) { show(1); return; }
					return fetch(<?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/fit-check' ) ) ); ?>, {
						method: 'POST',
						headers: { 'Content-Type': 'application/json', 'X-Journey-Token': t.token },
						body: JSON.stringify({ tool_name: name, tool_url: url, tool_desc: desc })
					}).then(function (r) { return r.ok ? r.json() : null; });
				})
				.then(function (d) {
					if (!d) { show(1); return; }
					if ('blocked' === d.outcome) {
						if (msg) { msg.hidden = false; msg.className = 'tdt-form-msg tdt-form-msg--err'; msg.textContent = 'We would not list this tool yet. Suggest it free first at /suggest-tool/.'; }
						return;
					}
					if ('borderline' === d.outcome && msg) {
						msg.hidden = false; msg.className = 'tdt-form-msg'; msg.textContent = 'Borderline fit — suggesting it free first is worth a try. You can still publish below.';
					}
					show(1);
				}).catch(function () { show(1); });
		}
		if (back) back.addEventListener('click', function () { if (i > 0) show(i - 1); });
		form.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && i < steps.length - 1 && e.target.tagName !== 'TEXTAREA') {
				e.preventDefault(); show(i + 1);
			}
		});
		function preview() {
			var fields = ['tool_name','tool_url','tool_category','tool_desc','tool_price','tool_platforms[]','tool_why'];
			var data = {};
			fields.forEach(function (k) {
				var el = form.elements[k];
				if (!el) return;
				if (k === 'tool_platforms[]') {
					data.platforms = Array.prototype.slice.call(form.querySelectorAll('[name="tool_platforms[]"]:checked')).map(function (x) { return x.value; });
				} else { data[k] = el.value; }
			});
			fetch(<?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/form-token' ) ) ); ?> + '?purpose=preview', { cache: 'no-store' })
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (t) {
					if (!t || !t.token) { return; }
					return fetch(<?php echo wp_json_encode( esc_url( rest_url( 'tdt-sub/v1/preview' ) ) ); ?>, {
						method: 'POST',
						headers: { 'Content-Type': 'application/json', 'X-Journey-Token': t.token },
						body: JSON.stringify(data)
					}).then(function (r) { return r.ok ? r.json() : null; });
				})
				.then(function (d) { if (d && d.html && live) { live.innerHTML = d.html; } })
				.catch(function () {});
		}
		show(0);
	})();
	</script>
	<?php endif; ?>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

add_action( 'wp_ajax_tdt_submit_tool', 'tdt_handle_tool_submission' );
add_action( 'wp_ajax_nopriv_tdt_submit_tool', 'tdt_handle_tool_submission' );
function tdt_handle_tool_submission() {
	if ( ! empty( $_POST['tsf_hp'] ) ) {
		wp_send_json_error( 'Rejected', 400 );
	}
	// Rate limit: 8 tool submissions per IP per hour (relaxed Sep 2026 — 3
	// blocked legitimate re-tests from shared IPs). Submissions are reviewed
	// by hand, and the honeypot still catches naive bots.
	if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'submit_tool', 8, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( 'Too many submissions from this connection. Please try again later.', 429 );
	}
	$name  = sanitize_text_field( wp_unslash( $_POST['tool_name'] ?? '' ) );
	$url   = esc_url_raw( wp_unslash( $_POST['tool_url'] ?? '' ) );
	$cat   = sanitize_text_field( wp_unslash( $_POST['tool_category'] ?? '' ) );
	$desc  = sanitize_textarea_field( wp_unslash( $_POST['tool_desc'] ?? '' ) );
	$price = sanitize_text_field( wp_unslash( $_POST['tool_price'] ?? '' ) );
	$why   = sanitize_textarea_field( wp_unslash( $_POST['tool_why'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['submitter_email'] ?? '' ) );
	// Step 1 extras: all optional. Starting price must be numeric >= 0;
	// anything else is treated as "not provided" rather than an error.
	$starting_raw = trim( (string) wp_unslash( $_POST['tool_starting_price'] ?? '' ) );
	$starting = ( '' !== $starting_raw && is_numeric( $starting_raw ) && (float) $starting_raw >= 0 )
		? (string) (float) $starting_raw : '';
	$free_plan = ! empty( $_POST['tool_free_plan'] ) ? '1' : '';
	$plat_choices = function_exists( 'tdt_platform_choices' ) ? array_keys( tdt_platform_choices() ) : array();
	$plats_in = isset( $_POST['tool_platforms'] ) ? (array) wp_unslash( $_POST['tool_platforms'] ) : array();
	$plats = array();
	foreach ( $plats_in as $p ) {
		$p = sanitize_text_field( $p );
		if ( in_array( $p, $plat_choices, true ) && ! in_array( $p, $plats, true ) ) { $plats[] = $p; }
	}
	$plats_str = implode( ', ', $plats );

	// Email became a required field on 25 Oct 2026: the whole flow —
	// confirmation, decision, claim link — is email-first, and a submission
	// with no address is a queue entry nobody can answer. Checked here as well
	// as in the markup so a scripted POST cannot skip it.
	if ( ! $name || ! $url || ! $cat || ! $desc || ! $price || ! $why || ! $email || ! is_email( $email ) ) {
		wp_send_json_error( 'Please fill in all the required fields, including a valid email address so we can send you the decision.', 400 );
	}

	$body = "New tool submission for thedesigntools.site\n\n"
		. "Tool: {$name}\nWebsite: {$url}\nCategory: {$cat}\nPricing: {$price}\n"
		. 'Starting price: ' . ( '' !== $starting ? '$' . $starting . '/mo' : '(not provided)' ) . "\n"
		. 'Free plan: ' . ( $free_plan ? 'yes' : '(not stated)' ) . "\n"
		. 'Platforms: ' . ( $plats_str ?: '(not provided)' ) . "\n\n"
		. "Description:\n{$desc}\n\nWhy it deserves a listing:\n{$why}\n\n"
		. 'Submitter email: ' . ( $email ?: '(not provided)' );

	/* This used to be the entire submission: an email and nothing else — no
	   record, no review queue, no Approve/Deny, no notification back to the
	   submitter. snippet_tool_submissions.php (id 340) already fully supports
	   kind=tool (admin columns, meta box, approve/deny, drafts), it just never
	   received data from this form until now — the prompt and trend-image
	   forms were already wired to it, tool was the one left behind. */
	if ( function_exists( 'tdt_sub_store' ) ) {
		tdt_sub_store( array(
			'kind'           => 'tool',
			'name'           => $name,
			'url'            => $url,
			'category'       => $cat,
			'desc'           => $desc,
			'price'          => $price,
			'starting_price' => $starting,
			'free_plan'      => $free_plan,
			'platforms'      => $plats_str,
			'why'            => $why,
			'email'          => $email,
			'ip'         => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
			'ua'         => sanitize_text_field( mb_substr( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 200 ) ),
			'consent_at' => current_time( 'mysql' ),
		) );
	}

	// A submitter ticking "also interested in paid Sponsored placement" never
	// affects whether the tool gets in — that decision stays entirely with
	// the review queue above. This just drops a lead into the exact same
	// Ad Inquiries pipeline the /advertise/ form already feeds, so it shows
	// up alongside every other Sponsor Slots lead for manual follow-up.
	if ( ! empty( $_POST['tsf_priority'] ) && function_exists( 'tdt_adv_store' ) ) {
		tdt_adv_store(
			$name ?: 'Tool submitter',
			$email,
			$url,
			'tool_submission',
			'Sponsored placement interest (from tool submission)',
			"Flagged interest in paid Sponsored placement while submitting \"{$name}\" to the directory."
		);
	}

	wp_mail( 'hello@thedesigntools.site', 'Tool submission: ' . $name, $body );

	wp_send_json_success();
}

/* =============================================== LLM ranking (AI page) =====
   Pulls trending text-generation models from the public, unauthenticated
   Hugging Face Hub API (https://huggingface.co/api/models). This is real
   model-trending data, not editorial opinion — the "strengths/drawbacks"
   promise made elsewhere on the site doesn't apply to this table, so it is
   labelled as third-party data with a source link and a last-updated stamp.
   Refreshed twice a day by WP-Cron; a stale cache is served (not hidden) if
   the API call ever fails, so one outage never blanks the section. */

if ( ! defined( 'TDT_LLM_OPTION' ) ) { define( 'TDT_LLM_OPTION', 'tdt_llm_ranking_cache' ); }

function tdt_llm_ranking_fetch() {
	$resp = wp_remote_get(
		'https://huggingface.co/api/models?pipeline_tag=text-generation&sort=downloads&direction=-1&limit=20',
		array( 'timeout' => 12, 'headers' => array( 'Accept' => 'application/json' ) )
	);
	if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
		return false;
	}
	$data = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( ! is_array( $data ) ) { return false; }

	$models = array();
	foreach ( $data as $m ) {
		if ( empty( $m['id'] ) ) { continue; }
		$models[] = array(
			'id'        => $m['id'],
			'likes'     => (int) ( $m['likes'] ?? 0 ),
			'downloads' => (int) ( $m['downloads'] ?? 0 ),
			'tags'      => array_slice( (array) ( $m['tags'] ?? array() ), 0, 3 ),
		);
	}
	if ( ! $models ) { return false; }

	$payload = array( 'models' => $models, 'fetched_at' => time() );
	update_option( TDT_LLM_OPTION, $payload, false );
	return $payload;
}

add_action( 'tdt_refresh_llm_ranking', 'tdt_llm_ranking_fetch' );

// Manual override for the twice-daily cron — lets an editor force a refresh
// (e.g. right after changing the fetch query) instead of waiting up to 12h.
add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/refresh-llm-ranking', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function () {
			$result = tdt_llm_ranking_fetch();
			return array( 'ok' => (bool) $result, 'count' => $result ? count( $result['models'] ) : 0 );
		},
	) );
} );
if ( ! wp_next_scheduled( 'tdt_refresh_llm_ranking' ) ) {
	wp_schedule_event( time() + 300, 'twicedaily', 'tdt_refresh_llm_ranking' );
}

function tdt_llm_ranking_get() {
	$cached = get_option( TDT_LLM_OPTION );
	// Refresh in-band if the cache is missing or older than 12 hours —
	// covers the case where cron hasn't fired yet on a fresh install.
	if ( ! $cached || ( time() - ( $cached['fetched_at'] ?? 0 ) ) > 12 * HOUR_IN_SECONDS ) {
		$fresh = tdt_llm_ranking_fetch();
		if ( $fresh ) { return $fresh; }
	}
	return $cached ?: false;
}

function tdt_format_count( $n ) {
	if ( $n >= 1000000 ) { return round( $n / 1000000, 1 ) . 'M'; }
	if ( $n >= 1000 ) { return round( $n / 1000, 1 ) . 'K'; }
	return (string) $n;
}

add_shortcode( 'llm_ranking', function () {
	// Scoped to the AI discipline only — everywhere else this renders nothing.
	if ( is_tax( 'tool_category' ) ) {
		$term = get_queried_object();
		$slug = $term ? $term->slug : '';
		$is_ai = ( 'ai-vibe-coding' === $slug );
		if ( ! $is_ai && $term && $term->parent ) {
			$parent = get_term( $term->parent, 'tool_category' );
			$is_ai  = $parent && 'ai-vibe-coding' === $parent->slug;
		}
		if ( ! $is_ai ) { return ''; }
	} else {
		return '';
	}

	$data = tdt_llm_ranking_get();
	if ( ! $data || empty( $data['models'] ) ) { return ''; }

	$rows_json = wp_json_encode( array_map( function ( $m ) {
		return array(
			'id'        => $m['id'],
			'downloads' => $m['downloads'],
			'likes'     => $m['likes'],
		);
	}, $data['models'] ) );

	ob_start(); ?>
	<div class="tdt-llm-ranking">
		<div class="tdt-llm-ranking__head">
			<h2>Trending language models</h2>
			<p>Live from the Hugging Face Hub API — the top 20 text-generation models by downloads, re-sortable by either real metric below. Updated automatically twice a day. This is community usage data, not a benchmark of model quality — Hugging Face doesn't publish a live, free "intelligence" score, so this table doesn't claim to rank capability.</p>
			<div class="tdt-llm-sort" role="group" aria-label="Sort by">
				<button type="button" class="tdt-llm-sort-btn is-active" data-sort="downloads">Sort by downloads</button>
				<button type="button" class="tdt-llm-sort-btn" data-sort="likes">Sort by likes</button>
			</div>
		</div>
		<div class="tdt-llm-table">
			<div class="tdt-llm-row tdt-llm-row--head">
				<span>#</span><span>Model</span><span>Downloads</span><span>Likes</span>
			</div>
			<div id="tdt-llm-rows" data-models="<?php echo esc_attr( $rows_json ); ?>">
				<?php foreach ( array_slice( $data['models'], 0, 12 ) as $i => $m ) : ?>
					<a class="tdt-llm-row" href="<?php echo esc_url( 'https://huggingface.co/' . $m['id'] ); ?>" target="_blank" rel="noopener nofollow">
						<span class="tdt-llm-rank">#<?php echo (int) $i + 1; ?></span>
						<span class="tdt-llm-name"><?php echo esc_html( $m['id'] ); ?></span>
						<span class="tdt-llm-stat"><?php echo esc_html( tdt_format_count( $m['downloads'] ) ); ?></span>
						<span class="tdt-llm-stat">&#9733; <?php echo esc_html( tdt_format_count( $m['likes'] ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<p class="tdt-llm-source">
			Source: <a href="https://huggingface.co/models?pipeline_tag=text-generation&sort=downloads" target="_blank" rel="noopener nofollow">Hugging Face Hub</a>
			&middot; last updated <?php echo esc_html( human_time_diff( $data['fetched_at'] ) ); ?> ago
		</p>
	</div>
	<script>
	(function(){
		var wrap = document.getElementById('tdt-llm-rows');
		if (!wrap) { return; }
		var models = JSON.parse(wrap.dataset.models || '[]');
		var buttons = document.querySelectorAll('.tdt-llm-sort-btn');
		function fmt(n){
			if (n >= 1000000) { return (Math.round(n/100000)/10) + 'M'; }
			if (n >= 1000) { return (Math.round(n/100)/10) + 'K'; }
			return String(n);
		}
		function render(key){
			var sorted = models.slice().sort(function(a,b){ return b[key] - a[key]; }).slice(0, 12);
			wrap.innerHTML = sorted.map(function(m, i){
				return '<a class="tdt-llm-row" href="https://huggingface.co/' + m.id + '" target="_blank" rel="noopener nofollow">'
					+ '<span class="tdt-llm-rank">#' + (i+1) + '</span>'
					+ '<span class="tdt-llm-name">' + m.id + '</span>'
					+ '<span class="tdt-llm-stat">' + fmt(m.downloads) + '</span>'
					+ '<span class="tdt-llm-stat">\u2605 ' + fmt(m.likes) + '</span>'
					+ '</a>';
			}).join('');
		}
		buttons.forEach(function(btn){
			btn.addEventListener('click', function(){
				buttons.forEach(function(b){ b.classList.remove('is-active'); });
				btn.classList.add('is-active');
				render(btn.dataset.sort);
			});
		});
	})();
	</script>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );


/* Signup at the end of the blog archive.
   The posts page is WordPress's own Posts page (theme block template), not an
   Elementor layout, so there is no visual canvas to drop a widget onto. This
   appends the form after the query block instead — automatic, and it survives
   any future change to how many posts are listed. Scoped to the blog archive
   itself so query blocks elsewhere are untouched. */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/query' !== ( $block['blockName'] ?? '' ) ) { return $html; }
	if ( ! is_home() || is_admin() ) { return $html; }

	return $html . do_shortcode(
		'[newsletter_form'
		. ' title="Get new write-ups by email"'
		. ' note="Occasional, honest posts on design tools — including where they fall short."'
		. ' button="Subscribe"]'
	);
}, 10, 2 );


/* ------------------------------------------------------ crawlable index */
/* Why this exists: /tools/ and the discipline archives render 48 tools and
   load the rest over AJAX, and there are no /page/2/ URLs. A crawler
   therefore reaches 48 of 458 tool pages and stops. The XML sitemap helps
   Google *discover* the rest, but internal links are what actually drive
   crawling and pass authority — without them the directory's main asset is
   close to invisible.

   This renders every published tool as a plain <a>, grouped by discipline,
   with no JavaScript involved. Linked from the footer so it is reachable
   from every page on the site. */

add_shortcode( 'tools_index', function () {
	$terms = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );
	if ( is_wp_error( $terms ) || ! $terms ) { return ''; }

	$out  = '<div class="tdt-index">';
	$seen = array(); // a tool can sit in more than one discipline

	foreach ( $terms as $t ) {
		$q = new WP_Query( array(
			'post_type'      => 'tool',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'tax_query'      => array( array(
				'taxonomy'         => 'tool_category',
				'field'            => 'term_id',
				'terms'            => $t->term_id,
				'include_children' => true,
			) ),
		) );
		if ( ! $q->have_posts() ) { wp_reset_postdata(); continue; }

		$out .= '<section class="tdt-index__group">'
			. '<h2 class="tdt-index__head"><a href="' . esc_url( get_term_link( $t ) ) . '">'
			. esc_html( $t->name ) . '</a> <span>' . (int) $q->post_count . '</span></h2>'
			. '<ul class="tdt-index__list">';

		while ( $q->have_posts() ) {
			$q->the_post();
			$seen[ get_the_ID() ] = true;
			$out .= '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></li>';
		}
		wp_reset_postdata();
		$out .= '</ul></section>';
	}

	$out .= '</div>';
	return '<p class="tdt-index__count">' . count( $seen ) . ' tools, every one reviewed by hand.</p>' . $out;
} );


/* ------------------------------------------------------ pricing comparison

   "How much is X" is the single largest coherent query family arriving at
   this site and, before this, nothing answered it in one place: the price
   lived in a badge on 565 separate pages. This renders it as one sortable
   table built from the same tool_price meta those badges use, so it can
   never drift out of step with them, and so a price correction on a tool
   updates here without anyone remembering to. */
add_shortcode( 'tools_pricing', function ( $atts ) {
	$a = shortcode_atts( array( 'discipline' => '' ), $atts, 'tools_pricing' );

	$terms = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );
	if ( is_wp_error( $terms ) || ! $terms ) { return ''; }
	if ( $a['discipline'] ) {
		$terms = array_filter( $terms, function ( $t ) use ( $a ) { return $t->slug === $a['discipline']; } );
	}

	$labels = array(
		'free'         => 'Free',
		'freemium'     => 'Free tier',
		'subscription' => 'Subscription',
		'one-time'     => 'One-time',
		'paid'         => 'Paid',
		'quote'        => 'Quote',
	);

	$out  = '';
	$seen = array();
	$free = 0;

	foreach ( $terms as $t ) {
		$q = new WP_Query( array(
			'post_type'      => 'tool',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'tax_query'      => array( array(
				'taxonomy'         => 'tool_category',
				'field'            => 'term_id',
				'terms'            => $t->term_id,
				'include_children' => true,
			) ),
		) );
		if ( ! $q->have_posts() ) { wp_reset_postdata(); continue; }

		$rows = '';
		while ( $q->have_posts() ) {
			$q->the_post();
			$id    = get_the_ID();
			$price = trim( (string) get_post_meta( $id, 'tool_price', true ) );
			if ( '' === $price ) { continue; }
			$model = (string) get_post_meta( $id, 'tool_pricing_model', true );
			if ( 'free' === $model || 'freemium' === $model ) { $free++; }
			$seen[ $id ] = true;
			$rows .= '<tr><td><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></td>'
				. '<td>' . esc_html( $price ) . '</td>'
				. '<td>' . esc_html( isset( $labels[ $model ] ) ? $labels[ $model ] : '&mdash;' ) . '</td></tr>';
		}
		wp_reset_postdata();
		if ( '' === $rows ) { continue; }

		$out .= '<section class="tdt-pricing__group">'
			. '<h2><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></h2>'
			. '<div class="tdt-pricing__scroll"><table class="tdt-pricing__table">'
			. '<thead><tr><th>Tool</th><th>Price</th><th>Model</th></tr></thead><tbody>'
			. $rows . '</tbody></table></div></section>';
	}

	if ( '' === $out ) { return ''; }

	$intro = '<p class="tdt-pricing__count">' . count( $seen ) . ' tools with a published price, '
		. $free . ' of which are free or have a free tier. Vendor list prices, excluding tax.</p>';

	return '<div class="tdt-pricing">' . $intro . $out . '</div>';
} );


/* --------------------------------------------------------- share the post */
/* Appended to every single post, so there is nothing to remember at publish
   time and the wording lives in one place.

   These are plain share-intent links, not the networks' official buttons. The
   official SDKs set third-party cookies on page load — before the reader has
   clicked anything — which drags the site into consent-banner territory and
   costs a script round-trip per network. Nothing here loads until the reader
   actually chooses to share.

   Text pills rather than brand-coloured logo icons: it matches the
   typographic restraint of the rest of the site and avoids shipping
   trademarked artwork.

   Priority 19 so this lands above the newsletter form at 20 — sharing is the
   low-commitment ask and belongs first; the email signup closes. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) { return $content; }
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	return $content . tdt_share_strip( get_the_ID() );
}, 19 );

function tdt_share_strip( $post_id ) {
	$url = get_permalink( $post_id );
	if ( ! $url ) { return ''; }

	$u = rawurlencode( $url );
	$t = rawurlencode( get_the_title( $post_id ) );

	/* Chosen for who actually reads this site. Copy link leads because
	   designers share in Slack, Discord and Notion far more than on any
	   public network. X and Reddit are where tool round-ups travel; LinkedIn
	   is where the B2B readers are. Facebook is deliberately absent — it
	   sends close to nothing for B2B tooling content and would only add
	   another cold button to the row. */
	$links = array(
		array( 'X',        'https://x.com/intent/tweet?text=' . $t . '&url=' . $u ),
		array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u ),
		array( 'Reddit',   'https://www.reddit.com/submit?url=' . $u . '&title=' . $t ),
		array( 'Email',    'mailto:?subject=' . $t . '&body=' . $u ),
	);

	$out  = '<aside class="tdt-share" aria-labelledby="tdt-share-h">';
	$out .= '<h2 class="tdt-share__h" id="tdt-share-h">Found this useful? Pass it on.</h2>';
	$out .= '<div class="tdt-share__row">';
	$out .= '<button type="button" class="tdt-share__btn tdt-share__btn--copy"'
	      . ' data-url="' . esc_attr( $url ) . '">Copy link</button>';

	foreach ( $links as $l ) {
		$ext  = ( 0 === strpos( $l[1], 'mailto:' ) )
			? '' : ' target="_blank" rel="noopener noreferrer"';
		$out .= '<a class="tdt-share__btn" href="' . esc_url( $l[1] ) . '"' . $ext
		      . ' aria-label="Share this post on ' . esc_attr( $l[0] ) . '">'
		      . esc_html( $l[0] ) . '</a>';
	}

	$out .= '</div>';
	$out .= '<p class="tdt-share__status" role="status" aria-live="polite"></p>';
	$out .= '</aside>';

	return $out;
}

add_action( 'wp_footer', function () {
	if ( ! is_singular( 'post' ) ) { return; }
	?>
<script id="tdt-share-js">
(function(){
  var box = document.querySelector('.tdt-share');
  if (!box) { return; }
  var row    = box.querySelector('.tdt-share__row');
  var status = box.querySelector('.tdt-share__status');
  var copy   = box.querySelector('.tdt-share__btn--copy');
  var url    = copy ? copy.getAttribute('data-url') : location.href;

  function say(m){ if (status) { status.textContent = m; } }

  /* Where the OS offers a share sheet, one tap reaches any app the reader
     already uses — which beats every link in this row on a phone. Added in
     JS so it only appears where it actually works. */
  if (navigator.share) {
    var nat = document.createElement('button');
    nat.type = 'button';
    nat.className = 'tdt-share__btn tdt-share__btn--native';
    nat.textContent = 'Share…';
    nat.addEventListener('click', function(){
      navigator.share({ title: document.title, url: url })
        .catch(function(){ /* the reader dismissed the sheet; not an error */ });
    });
    row.insertBefore(nat, row.firstChild);
  }

  if (!copy) { return; }

  copy.addEventListener('click', function(){
    /* Clipboard writes fail on an unfocused window and on any non-secure
       origin. Every branch reports what actually happened — a share button
       that claims success it did not achieve is worse than none at all. */
    function done(){
      copy.textContent = 'Copied';
      say('Link copied to clipboard.');
      setTimeout(function(){ copy.textContent = 'Copy link'; }, 2000);
    }
    function failed(){ say('Could not copy automatically. The link is: ' + url); }
    function legacy(){
      try {
        var ta = document.createElement('textarea');
        ta.value = url;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-1000px';
        document.body.appendChild(ta);
        ta.select();
        var ok = document.execCommand('copy');
        document.body.removeChild(ta);
        if (ok) { done(); } else { failed(); }
      } catch (e) { failed(); }
    }

    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url).then(done, legacy);
    } else {
      legacy();
    }
  });
})();
</script>
	<?php
}, 99 );

/* ==================== SEARCH RESULTS: SAY WHAT WAS SEARCHED ====================
   No dedicated search results template exists -- the search page reuses the
   homepage's "Latest posts" query-loop block as-is, heading and all. A
   visitor who searches gets no on-page confirmation their query ran or what
   for: the H1 still reads "Latest posts" regardless of the query, and the
   browser tab title doesn't change either. Only the URL's ?s= shows a search
   happened, which most people never look at.

   Fixed client-side because the heading is theme-template markup this
   snippet has no server-side hook into (rewriting it via output buffering
   would be far more fragile than a two-line query-string check). Gated to
   is_search() so this script never loads on the 473 ordinary pages. */
add_action( 'wp_footer', function () {
	if ( ! is_search() ) { return; }
	?>
<script id="tdt-search-heading-js">
(function(){
  var q = <?php echo wp_json_encode( get_search_query() ); ?>;
  var h1 = document.querySelector('h1.wp-block-heading');
  if (h1 && h1.textContent.trim() === 'Latest posts') {
    h1.textContent = q ? 'Search results for ‘' + q + '’' : 'Search results';
  }
  document.title = (q ? 'Search results for ‘' + q + '’' : 'Search results') + ' – The Design Tools';
})();
</script>
	<?php
}, 99 );

/* ==================== SEARCH RESULTS: SAY WHAT EACH RESULT IS ====================
   The search page reuses the blog archive's query loop, so a tool listing, an
   AI prompt and a news post all render as the same card: title, date, excerpt,
   "Read more". Searching "figma" returned the Figma listing first and then
   seven articles about Figma's share price, every one of them looking exactly
   like the listing. Nothing on the page said which result was the tool.

   Worse, the tool carried a publish date — the day the row was created, not
   anything a searcher wants — so the directory's own entry read as the oldest,
   stalest item on the page.

   post_class() already puts type-tool / type-prompt / type-post on every <li>,
   so the type is in the DOM; it was simply never shown. A badge is added from
   that class, and the date is dropped from anything that is not an article.
   Gated to is_search() so the blog archive keeps its dates. */
add_action( 'wp_footer', function () {
	if ( ! is_search() ) { return; }
	?>
<script id="tdt-search-result-types-js">
(function(){
  var LABELS = { tool: 'Tool', prompt: 'Prompt', post: 'Article' };
  document.querySelectorAll('.wp-block-post').forEach(function(item){
    if (item.querySelector('.tdt-restype')) { return; }

    var type = '';
    Array.prototype.forEach.call(item.classList, function(cls){
      if (0 === cls.indexOf('type-')) { type = cls.slice(5); }
    });
    var label = LABELS[type];
    if (!label) { return; }

    var title = item.querySelector('.wp-block-post-title');
    if (!title) { return; }

    var badge = document.createElement('span');
    badge.className = 'tdt-restype tdt-restype--' + type;
    badge.textContent = label;
    title.parentNode.insertBefore(badge, title);

    if ('post' !== type) {
      var date = item.querySelector('.wp-block-post-date');
      if (date) {
        // The date sits inside a wrapper group of its own. Remove the wrapper
        // when that is all it holds, so no empty flex row is left behind.
        var group = date.closest('.wp-block-group');
        var kill  = (group && group.parentNode === item && !group.querySelector('a')) ? group : date;
        kill.remove();
      }
    }
  });
})();
</script>
	<?php
}, 99 );

/* ==================== SEARCH RESULTS: FILTER BY TYPE + DISCIPLINE ====================
   Search had no way to narrow "post" vs "tool" results, and with roughly
   ten times as many blog posts (including auto-published stock-market
   articles about companies that happen to make design tools) as tool
   listings, a search for a tool name got buried under unrelated posts --
   e.g. "figma" surfaced eight stock-news posts before either Figma tool
   page. WordPress's own search already includes the 'tool' CPT (it is
   registered public with no exclude_from_search override), so this is a
   filtering-UI gap, not a missing-data one.

   post_type is whitelisted server-side to ('post','tool') only -- never
   trust the raw querystring value, since an unfiltered post_type could be
   used to search non-public CPTs (e.g. tdt_subscriber) through the search
   template. A tool_category value implies post_type=tool, since the
   taxonomy only ever applies to tools. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) { return; }

	$allowed_types = array( 'post', 'tool', 'prompt' );
	$req_type      = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
	$cat_slug      = isset( $_GET['tool_category'] ) ? sanitize_title( wp_unslash( $_GET['tool_category'] ) ) : '';

	if ( $cat_slug ) {
		$q->set( 'post_type', 'tool' );
		$q->set( 'tax_query', array( array(
			'taxonomy' => 'tool_category',
			'field'    => 'slug',
			'terms'    => $cat_slug,
		) ) );
	} elseif ( in_array( $req_type, $allowed_types, true ) ) {
		$q->set( 'post_type', $req_type );
	} else {
		$q->set( 'post_type', $allowed_types );
	}
} );

/* Same no-server-template-access constraint as the heading fix above: the
   filter bar is inserted client-side, right after the H1, using the query
   loop's own reused-homepage markup as the anchor point. Reads state from
   the URL rather than tracking it separately, so a shared/bookmarked
   search+filter link renders with the right chips already active. */
add_action( 'wp_footer', function () {
	if ( ! is_search() ) { return; }

	$disciplines = array();
	$terms       = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'name',
	) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			// Term names are stored HTML-entity-encoded ("AI &amp; Vibe Coding")
			// — that's correct for direct HTML output, but this value goes into
			// a JS string via wp_json_encode() and is rendered as plain text
			// there, so left encoded it showed a literal "&amp;" on screen.
			$disciplines[] = array( 'slug' => $t->slug, 'name' => wp_specialchars_decode( $t->name, ENT_QUOTES ) );
		}
	}
	?>
<script id="tdt-search-filters-js">
(function(){
  var params = new URLSearchParams(location.search);
  var s = params.get('s') || '';
  var activeType = params.get('post_type') || '';
  var activeCat  = params.get('tool_category') || '';
  var disciplines = <?php echo wp_json_encode( $disciplines ); ?>;

  function link(extra) {
    var p = new URLSearchParams();
    p.set('s', s);
    Object.keys(extra).forEach(function(k){ if (extra[k]) { p.set(k, extra[k]); } });
    return '/?' + p.toString();
  }

  function chip(label, href, active) {
    var a = document.createElement('a');
    a.className = 'tdt-chip' + (active ? ' is-active' : '');
    a.href = href;
    a.textContent = label;
    return a;
  }

  var wrap = document.createElement('div');
  wrap.className = 'tdt-filters tdt-search-filters';

  var typeRow = document.createElement('div');
  typeRow.className = 'tdt-filters';
  typeRow.appendChild(chip('All', link({}), !activeType && !activeCat));
  typeRow.appendChild(chip('Tools', link({post_type: 'tool'}), activeType === 'tool' && !activeCat));
  typeRow.appendChild(chip('Prompts', link({post_type: 'prompt'}), activeType === 'prompt'));
  typeRow.appendChild(chip('Posts', link({post_type: 'post'}), activeType === 'post'));
  wrap.appendChild(typeRow);

  if (disciplines.length) {
    var catRow = document.createElement('div');
    catRow.className = 'tdt-filters';
    catRow.appendChild(chip('All disciplines', link({post_type: 'tool'}), activeType === 'tool' && !activeCat));
    disciplines.forEach(function(d){
      catRow.appendChild(chip(d.name, link({tool_category: d.slug}), activeCat === d.slug));
    });
    wrap.appendChild(catRow);
  }

  var h1 = document.querySelector('h1.wp-block-heading');
  if (h1 && h1.parentNode) {
    h1.parentNode.insertBefore(wrap, h1.nextSibling);
  }
})();
</script>
	<?php
}, 99 );

/* ==================== NAV: DISCIPLINE LABEL PARITY ====================
   The main nav menu is a native WordPress Navigation block, configured in
   the Site Editor rather than rendered by any snippet here — so there's no
   PHP hook into its link text. One of its nine discipline links is out of
   step with every other surface naming the same category: nav says
   "Cross-Discipline", while the archive page's own H1/title, and the
   browse page's filter chip, all say "Cross-Discipline & Workflow". A
   visitor scanning the nav for the label they saw on the filter chip (or
   vice versa) has to notice these are the same thing under two names.
   Fixed the same way as the search heading above — a direct text swap,
   run everywhere since the nav appears on every page. */
add_action( 'wp_footer', function () {
	?>
<script id="tdt-nav-label-parity-js">
(function(){
  document.querySelectorAll('a[href="/discipline/cross-discipline-workflow/"]').forEach(function(a){
    if (a.textContent.trim() === 'Cross-Discipline') {
      a.textContent = 'Cross-Discipline & Workflow';
    }
  });
})();
</script>
	<?php
}, 99 );

/* ==================== INTERNAL LINK ARCHITECTURE ====================
   Tool pages already cross-link to related tools. Posts did not link to the
   directory at all — a comparison of Penpot and Figma mentioned both by name
   and linked to neither listing. That is the whole content library failing to
   pass authority to the pages meant to rank, and readers hitting a dead end
   where the obvious next step was a tool page.

   Two additions: tool names in post bodies become links to their listings, and
   every post ends with related reading. */

/* Title -> permalink for every published tool, longest name first so
   "Adobe Illustrator" is matched before "Illustrator". Cached for a day
   because it is one query for ~473 posts and the result only changes when a
   tool is added or renamed. */
function tdt_tool_link_map() {
	$map = get_transient( 'tdt_tool_link_map' );
	if ( false !== $map ) { return $map; }

	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );

	$map = array();
	foreach ( $q->posts as $id ) {
		$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		// Very short names ("Zed", "Rive") collide with ordinary words far too
		// often to be worth matching automatically.
		if ( mb_strlen( $name ) < 5 ) { continue; }
		$map[ $name ] = get_permalink( $id );
	}
	wp_reset_postdata();

	uksort( $map, function ( $a, $b ) { return mb_strlen( $b ) - mb_strlen( $a ); } );
	set_transient( 'tdt_tool_link_map', $map, DAY_IN_SECONDS );
	return $map;
}

// Adding or editing a tool invalidates the map rather than waiting a day.
add_action( 'save_post_tool', function () { delete_transient( 'tdt_tool_link_map' ); } );

/* Priority 12: after wpautop (10) so paragraph markup already exists, and
   before the related-posts block (18) and share strip (19) so it never rewrites
   their markup. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) { return $content; }
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }

	$map = tdt_tool_link_map();
	if ( ! $map ) { return $content; }

	/* A cap matters. Linking every mention of every tool reads as keyword
	   stuffing to a search engine and as noise to a reader, and it dilutes the
	   value of each link. First mention only, ten per post. */
	$max   = 10;
	$used  = array();
	$slots = array();

	$skip  = 0;
	$parts = preg_split( '/(<[^>]+>)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE );

	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) { continue; }

		if ( '<' === $part[0] ) {
			// Never link inside an existing anchor, a heading, or code.
			if ( preg_match( '#^<\s*(a|h1|h2|h3|h4|h5|h6|code|pre|script|style)\b#i', $part ) ) {
				$skip++;
			} elseif ( preg_match( '#^<\s*/\s*(a|h1|h2|h3|h4|h5|h6|code|pre|script|style)\b#i', $part ) && $skip > 0 ) {
				$skip--;
			}
			continue;
		}

		if ( $skip > 0 || count( $used ) >= $max ) { continue; }

		foreach ( $map as $name => $url ) {
			if ( count( $used ) >= $max ) { break; }
			if ( isset( $used[ $name ] ) ) { continue; }

			// Case-sensitive: tool names are proper nouns, and matching
			// case-insensitively turns "sketch" the verb into a product link.
			$pattern = '/(?<![\w-])' . preg_quote( $name, '/' ) . '(?![\w-])/u';
			if ( ! preg_match( $pattern, $part ) ) { continue; }

			/* Substitute a placeholder rather than the anchor itself. Writing
			   the <a> in immediately would let a later, shorter tool name match
			   the text inside the anchor we just inserted. */
			$token           = "\x00tdt" . count( $slots ) . "\x00";
			$slots[ $token ] = '<a href="' . esc_url( $url ) . '" class="tdt-autolink">'
				. esc_html( $name ) . '</a>';
			$part            = preg_replace( $pattern, $token, $part, 1 );
			$used[ $name ]   = true;
		}

		$parts[ $i ] = $part;
	}

	$out = implode( '', $parts );
	return $slots ? str_replace( array_keys( $slots ), array_values( $slots ), $out ) : $out;
}, 12 );

/* Related reading, so no post is a dead end. Same category first, then any
   recent post, so a lone post in a category still gets links out. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || wp_doing_ajax() ) { return $content; }
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }

	$id  = get_the_ID();
	$cat = wp_get_post_categories( $id );

	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'post__not_in'        => array( $id ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	/* Same category first. Most categories here hold only one or two published
	   posts, so a category-only query returned a single card and the block
	   looked broken; top up with recent posts until there are three. */
	$ids = array();
	if ( $cat ) {
		$in = new WP_Query( $args + array( 'category__in' => $cat ) );
		$ids = wp_list_pluck( $in->posts, 'ID' );
		wp_reset_postdata();
	}
	if ( count( $ids ) < 3 ) {
		$fill = new WP_Query( $args + array(
			'posts_per_page' => 3 - count( $ids ),
			'post__not_in'   => array_merge( array( $id ), $ids ),
		) );
		$ids = array_merge( $ids, wp_list_pluck( $fill->posts, 'ID' ) );
		wp_reset_postdata();
	}
	if ( ! $ids ) { return $content; }

	$q = new WP_Query( array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'post__in'            => $ids,
		'orderby'             => 'post__in',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );
	if ( ! $q->have_posts() ) { return $content; }

	$out = '<aside class="tdt-related-posts" aria-labelledby="tdt-related-h">'
		. '<h2 class="tdt-related-posts__h" id="tdt-related-h">Keep reading</h2>'
		. '<div class="tdt-related-posts__grid">';

	while ( $q->have_posts() ) {
		$q->the_post();
		$thumb = get_the_post_thumbnail_url( get_the_ID(), 'medium' );
		$out  .= '<a class="tdt-related-post" href="' . esc_url( get_permalink() ) . '">';
		if ( $thumb ) {
			$out .= '<span class="tdt-related-post__img"><img src="' . esc_url( $thumb )
				. '" alt="" loading="lazy" width="300" height="158"></span>';
		}
		$out .= '<span class="tdt-related-post__body">'
			. '<span class="tdt-related-post__title">' . esc_html( get_the_title() ) . '</span>'
			. '<span class="tdt-related-post__date">' . esc_html( get_the_date() ) . '</span>'
			. '</span></a>';
	}
	wp_reset_postdata();

	$out .= '</div></aside>';
	return $content . $out;
}, 18 );


/* ------------------------------------------------ advertise inquiries CPT
   Before this, an advertise inquiry was an email to hello@ and nothing else:
   no record, no queue, no dashboard row. If Brevo was unconfigured or the
   mail was swallowed by the receiver, the lead vanished silently with
   wp_mail() still returning true. Same lesson as tool submissions: store
   first, email second, surface in TDT Dashboard. Private CPT, state in meta
   (_tdt_adv_state: new/contacted/closed), default new. */

if ( ! defined( 'TDT_ADV_CPT' ) ) { define( 'TDT_ADV_CPT', 'tdt_adv_inquiry' ); }

add_action( 'init', function () {
	register_post_type( TDT_ADV_CPT, array(
		'labels' => array(
			'name'          => 'Ad Inquiries',
			'singular_name' => 'Ad Inquiry',
			'menu_name'     => 'Ad Inquiries',
			'edit_item'     => 'Review Inquiry',
			'all_items'     => 'All Inquiries',
			'not_found'     => 'No inquiries yet.',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=tool',
		'menu_position'       => 28,
		'capability_type'     => 'post',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => true,
		'supports'            => array( 'title', 'editor', 'custom-fields' ),
		'has_archive'         => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_in_rest'        => false,
	) );
} );

/* Store one inquiry. Returns post ID or 0 — the caller keeps emailing either
   way, so a storage problem never loses a lead. */
function tdt_adv_store( $name, $email, $product, $placement, $placement_label, $message ) {
	$post_id = wp_insert_post( array(
		'post_type'    => TDT_ADV_CPT,
		// Title carries who + what so the list screen reads without opening.
		'post_title'   => sanitize_text_field( $name . ' — ' . $placement_label ),
		'post_content' => $message ? sanitize_textarea_field( $message ) : '',
		'post_status'  => 'publish', // CPT is private; this just means "recorded"
		'meta_input'   => array(
			'_tdt_adv_state'     => 'new',
			'_tdt_adv_name'      => sanitize_text_field( $name ),
			'_tdt_adv_email'     => sanitize_email( $email ),
			'_tdt_adv_product'   => esc_url_raw( $product ),
			'_tdt_adv_placement' => sanitize_text_field( $placement ),
			'_tdt_adv_ip'        => sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
		),
	), true );
	if ( is_wp_error( $post_id ) || ! $post_id ) { return 0; }
	// Dashboard stats are cached for an hour — a new lead must show now.
	delete_transient( 'tdt_dash_stats' );
	if ( defined( 'TDT_DASH_CACHE' ) ) { delete_transient( TDT_DASH_CACHE ); }
	return (int) $post_id;
}

function tdt_adv_state_label( $state ) {
	$map = array( 'new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed' );
	return $map[ $state ] ?? ucfirst( (string) $state );
}

/* List-screen columns: who, where, what — no need to open each row. */
add_filter( 'manage_' . 'tdt_adv_inquiry' . '_posts_columns', function ( $cols ) {
	return array(
		'cb'        => $cols['cb'] ?? '<input type="checkbox" />',
		'title'     => 'Inquiry',
		'adv_email' => 'Email',
		'adv_prod'  => 'Product',
		'adv_place' => 'Placement',
		'adv_state' => 'Status',
		'date'      => 'Date',
	);
} );

add_action( 'manage_tdt_adv_inquiry_posts_custom_column', function ( $col, $post_id ) {
	if ( 'adv_email' === $col ) {
		$e = (string) get_post_meta( $post_id, '_tdt_adv_email', true );
		echo $e ? '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>' : '—';
	} elseif ( 'adv_prod' === $col ) {
		$u = (string) get_post_meta( $post_id, '_tdt_adv_product', true );
		echo $u ? '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $u, PHP_URL_HOST ) ?: $u ) . '</a>' : '—';
	} elseif ( 'adv_place' === $col ) {
		echo esc_html( (string) get_post_meta( $post_id, '_tdt_adv_placement', true ) );
	} elseif ( 'adv_state' === $col ) {
		$st = (string) get_post_meta( $post_id, '_tdt_adv_state', true ) ?: 'new';
		$colors = array( 'new' => '#2454FF', 'contacted' => '#d97706', 'closed' => '#059669' );
		$c = $colors[ $st ] ?? '#475569';
		echo '<span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;color:#fff;background:' . esc_attr( $c ) . '">' . esc_html( tdt_adv_state_label( $st ) ) . '</span>';
		if ( 'new' === $st ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_adv_state&id=' . (int) $post_id . '&to=contacted' ), 'tdt_adv_state_' . (int) $post_id );
			echo '<br><a href="' . esc_url( $url ) . '" style="font-size:12px;white-space:nowrap">Mark contacted</a>';
		}
	}
}, 10, 2 );

/* Row actions: mark an inquiry without opening it. */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( TDT_ADV_CPT !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) { return $actions; }
	$st = (string) get_post_meta( $post->ID, '_tdt_adv_state', true ) ?: 'new';
	foreach ( array( 'contacted', 'closed', 'new' ) as $target ) {
		if ( $target === $st ) { continue; }
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_adv_state&id=' . (int) $post->ID . '&to=' . $target ), 'tdt_adv_state_' . (int) $post->ID );
		$actions[ 'tdt_' . $target ] = '<a href="' . esc_url( $url ) . '">Mark ' . esc_html( tdt_adv_state_label( $target ) ) . '</a>';
	}
	return $actions;
}, 10, 2 );

/* Bulk actions: select several inquiries and mark them in one go. */
add_filter( 'bulk_actions-edit-tdt_adv_inquiry', function ( $actions ) {
	$actions['tdt_mark_contacted'] = 'Mark contacted';
	$actions['tdt_mark_closed']    = 'Mark closed';
	$actions['tdt_mark_new']       = 'Mark new';
	return $actions;
} );

add_filter( 'handle_bulk_actions-edit-tdt_adv_inquiry', function ( $redirect, $action, $ids ) {
	if ( 0 !== strpos( (string) $action, 'tdt_mark_' ) || ! current_user_can( 'edit_posts' ) ) { return $redirect; }
	$to = substr( $action, 9 );
	if ( ! in_array( $to, array( 'new', 'contacted', 'closed' ), true ) ) { return $redirect; }
	$n = 0;
	foreach ( (array) $ids as $id ) {
		if ( TDT_ADV_CPT === get_post_type( $id ) ) {
			update_post_meta( (int) $id, '_tdt_adv_state', $to );
			$n++;
		}
	}
	delete_transient( 'tdt_dash_stats' );
	if ( defined( 'TDT_DASH_CACHE' ) ) { delete_transient( TDT_DASH_CACHE ); }
	return add_query_arg( 'tdt_adv_updated', $n, $redirect );
}, 10, 3 );

add_action( 'admin_notices', function () {
	if ( ! isset( $_GET['tdt_adv_updated'] ) || TDT_ADV_CPT !== ( $_GET['post_type'] ?? '' ) ) { return; }
	$n = (int) $_GET['tdt_adv_updated'];
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d inquiry updated.', '%d inquiries updated.', $n ), $n ) ) . '</p></div>';
} );

/* Status quick links (All / New / Contacted / Closed) — the CPT review state
   lives in meta, not post_status, so core's own views are meaningless here. */
add_filter( 'views_edit-tdt_adv_inquiry', function ( $views ) {
	unset( $views['all'], $views['publish'] );
	$counts = array( 'new' => 0, 'contacted' => 0, 'closed' => 0 );
	$ids = get_posts( array( 'post_type' => TDT_ADV_CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( (array) $ids as $pid ) {
		$s = (string) get_post_meta( $pid, '_tdt_adv_state', true ) ?: 'new';
		if ( isset( $counts[ $s ] ) ) { $counts[ $s ]++; }
	}
	$base = admin_url( 'edit.php?post_type=' . TDT_ADV_CPT );
	$current = sanitize_key( $_GET['tdt_adv_state'] ?? '' );
	$new = array();
	$new['tdt_all'] = sprintf( '<a href="%s"%s>All <span class="count">(%d)</span></a>', esc_url( $base ), $current ? '' : ' class="current"', array_sum( $counts ) );
	foreach ( array( 'new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed' ) as $key => $label ) {
		$new[ 'tdt_' . $key ] = sprintf( '<a href="%s"%s>%s <span class="count">(%d)</span></a>', esc_url( add_query_arg( 'tdt_adv_state', $key, $base ) ), $current === $key ? ' class="current"' : '', esc_html( $label ), (int) $counts[ $key ] );
	}
	return $new;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || TDT_ADV_CPT !== $q->get( 'post_type' ) ) { return; }
	$st = sanitize_key( $_GET['tdt_adv_state'] ?? '' );
	if ( in_array( $st, array( 'new', 'contacted', 'closed' ), true ) ) {
		$q->set( 'meta_key', '_tdt_adv_state' );
		$q->set( 'meta_value', $st );
	}
} );

/* Detail box on the edit screen + one-click state changes. */
add_action( 'add_meta_boxes_' . 'tdt_adv_inquiry', function () {
	add_meta_box( 'tdt_adv_box', 'Inquiry details', function ( $post ) {
		$name = (string) get_post_meta( $post->ID, '_tdt_adv_name', true );
		$email = (string) get_post_meta( $post->ID, '_tdt_adv_email', true );
		$prod = (string) get_post_meta( $post->ID, '_tdt_adv_product', true );
		$place = (string) get_post_meta( $post->ID, '_tdt_adv_placement', true );
		$st = (string) get_post_meta( $post->ID, '_tdt_adv_state', true ) ?: 'new';
		echo '<p><strong>From:</strong> ' . esc_html( $name ) . ' &lt;<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>&gt;</p>';
		echo '<p><strong>Product:</strong> <a href="' . esc_url( $prod ) . '" target="_blank" rel="noopener">' . esc_html( $prod ) . '</a></p>';
		echo '<p><strong>Placement key:</strong> ' . esc_html( $place ) . '</p>';
		echo '<p><strong>Status:</strong> ' . esc_html( tdt_adv_state_label( $st ) ) . '</p>';
		foreach ( array( 'contacted', 'closed', 'new' ) as $target ) {
			if ( $target === $st ) { continue; }
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=tdt_adv_state&id=' . (int) $post->ID . '&to=' . $target ), 'tdt_adv_state_' . (int) $post->ID );
			echo '<a class="button" style="margin-right:8px" href="' . esc_url( $url ) . '">Mark ' . esc_html( tdt_adv_state_label( $target ) ) . '</a>';
		}
	}, TDT_ADV_CPT, 'normal', 'high' );
} );

add_action( 'admin_post_tdt_adv_state', function () {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Permission denied.' ); }
	$id = (int) ($_GET['id'] ?? 0);
	check_admin_referer( 'tdt_adv_state_' . $id );
	$to = sanitize_key( $_GET['to'] ?? '' );
	if ( $id && in_array( $to, array( 'new', 'contacted', 'closed' ), true ) && TDT_ADV_CPT === get_post_type( $id ) ) {
		update_post_meta( $id, '_tdt_adv_state', $to );
		delete_transient( 'tdt_dash_stats' );
		if ( defined( 'TDT_DASH_CACHE' ) ) { delete_transient( TDT_DASH_CACHE ); }
	}
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=' . TDT_ADV_CPT ) );
	exit;
} );

/* Counts for the dashboard. function_exists-guarded on the dashboard side so
   either snippet can be off without fataling the other. */
function tdt_adv_summary() {
	$out = array( 'new' => 0, 'contacted' => 0, 'closed' => 0, 'total' => 0 );
	if ( ! post_type_exists( TDT_ADV_CPT ) ) { return $out; }
	$ids = get_posts( array( 'post_type' => TDT_ADV_CPT, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( (array) $ids as $pid ) {
		$s = (string) get_post_meta( $pid, '_tdt_adv_state', true ) ?: 'new';
		if ( ! isset( $out[ $s ] ) ) { $out[ $s ] = 0; }
		$out[ $s ]++;
		$out['total']++;
	}
	return $out;
}


/* ------------------------------------------------ advertise contact form


/* ------------------------------------------------ advertise contact form
   Replaces the mailto: link on /advertise/ with a real form. Includes a
   hidden honeypot field and server-side validation to block spam bots. */

add_shortcode( 'tdt_advertise_form', function () {
	ob_start(); ?>
	<div class="tdt-adv-contact" id="tdt-adv-contact">
		<noscript><p class="tdt-adv-form__noscript">JavaScript is switched off. You can still send this form &mdash; you will get a plain confirmation page &mdash; or email <a href="mailto:hello@thedesigntools.site?subject=Advertise%20inquiry">hello@thedesigntools.site</a> with your name, your product link and the placement you want. We reply within 24 hours.</p></noscript>
		<form class="tdt-adv-form" id="tdt-adv-form" action="/wp-admin/admin-ajax.php" method="post">
			<input type="hidden" name="action" value="tdt_adv_contact">
			<div class="tdt-adv-form__row tdt-adv-form__row--2col">
				<div class="tdt-form-group">
					<label for="adv-name">Your name</label>
					<input type="text" id="adv-name" name="adv_name" required placeholder="Jane Smith" autocomplete="name">
				</div>
				<div class="tdt-form-group">
					<label for="adv-email">Email address</label>
					<input type="email" id="adv-email" name="adv_email" required placeholder="jane@studio.com" autocomplete="email">
				</div>
			</div>
			<div class="tdt-form-group">
				<label for="adv-product">Product URL</label>
				<input type="url" id="adv-product" name="adv_product" required placeholder="https://yourproduct.com">
			</div>
			<div class="tdt-form-group">
				<label for="adv-placement">Placement you're interested in</label>
				<select id="adv-placement" name="adv_placement" required>
					<option value="" disabled selected>Select a placement&hellip;</option>
					<?php if ( function_exists( 'tdt_adv_catalog' ) ) : // same names, prices and units as the booking page
						foreach ( tdt_adv_catalog() as $pk => $pp ) : ?>
					<option value="<?php echo esc_attr( $pk ); ?>"><?php echo esc_html( $pp['label'] . ' ($' . (int) $pp['price'] . ' ' . $pp['unit'] . ')' ); ?></option>
					<?php endforeach; else : ?>
					<option value="launch">Launch package ($199 one 4-week run)</option>
					<option value="slot">Sitewide sponsor slot ($79 per 4 weeks)</option>
					<option value="homepage">Homepage featured placement ($59 per 4 weeks)</option>
					<option value="blog">Blog article sponsorship ($39 per article)</option>
					<option value="discipline">Discipline page sponsorship ($29 per 4 weeks)</option>
					<option value="deals">Partner Discounts card ($29 per 4 weeks)</option>
					<option value="newsletter">Newsletter spotlight ($19 per send)</option>
					<?php endif; ?>
					<option value="bespoke">Bespoke / custom</option>
				</select>
			</div>
			<div class="tdt-form-group">
				<label for="adv-message">Anything else?</label>
				<textarea id="adv-message" name="adv_message" rows="3" optional placeholder="Tell us about your product or any questions."></textarea>
			</div>
			<!-- Honeypot: hidden from humans, visible to bots -->
			<input type="text" name="adv_hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<?php wp_nonce_field( 'tdt_adv_contact', 'tdt_adv_nonce' ); ?>
			<button type="submit" class="tdt-adv-form__submit tdt-form-submit">Send inquiry</button>
		</form>
		<p class="tdt-adv-form__msg" role="status"></p>
	</div>
	<style>
	/* Same confirmation-card pattern as Submit a Prompt — a plain text line
	   here left "did this actually go through?" unclear, especially since
	   this form asks about a paid placement rather than a free listing. */
	.tdt-success{text-align:center;padding:28px 20px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-lg,16px);background:var(--paper,#fff)}
	.tdt-success__mark{width:56px;height:56px;margin:0 auto 14px;display:block}
	.tdt-success__circle{stroke:var(--accent,#2454FF);stroke-width:2;stroke-dasharray:151;stroke-dashoffset:151;animation:tdt-draw .55s cubic-bezier(.16,1,.3,1) forwards}
	.tdt-success__check{stroke:var(--accent,#2454FF);stroke-width:3;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:36;stroke-dashoffset:36;animation:tdt-draw .3s ease-out .42s forwards}
	@keyframes tdt-draw{to{stroke-dashoffset:0}}
	.tdt-success__body>*{opacity:0;animation:tdt-rise .35s cubic-bezier(.16,1,.3,1) forwards}
	.tdt-success__body>*:nth-child(1){animation-delay:.30s}
	.tdt-success__body>*:nth-child(2){animation-delay:.38s}
	.tdt-success__body>*:nth-child(3){animation-delay:.46s}
	.tdt-success__body>*:nth-child(4){animation-delay:.54s}
	@keyframes tdt-rise{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
	.tdt-success h3{font-family:var(--font-display,inherit);font-size:var(--fs-xl,22px);margin:0 0 8px;color:var(--ink,#171717)}
	.tdt-success p{margin:0 auto 10px;max-width:46ch;font-size:var(--fs-base,15px);line-height:1.55;color:var(--ink-2,#3F3F42)}
	.tdt-success__meta{font-size:var(--fs-sm,13px);color:var(--sub,#71717A)}
	.tdt-success__actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:20px}
	.tdt-success__actions .tdt-success__action{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:12px 24px;border-radius:999px;font:inherit;font-size:14px;font-weight:650;line-height:1.2;text-decoration:none;cursor:pointer;transition:transform .28s var(--ease-spring,cubic-bezier(.16,1,.3,1)),background .16s,box-shadow .16s,border-color .16s,color .16s}
	.tdt-success__actions .tdt-success__action--primary{background:var(--solid,#171717);border:1px solid var(--solid,#171717);color:var(--solid-ink,#fff)}
	.tdt-success__actions .tdt-success__action--primary:hover{background:var(--accent,#2454FF);border-color:var(--accent,#2454FF);color:var(--accent-ink,#fff);transform:translateY(-1px);box-shadow:0 8px 20px rgba(23,23,23,.16)}
	.tdt-success__actions .tdt-success__action--primary:active{transform:translateY(0) scale(.985)}
	.tdt-success__actions .tdt-success__action--secondary{background:transparent;border:1px solid var(--control-line,#8A8A94);color:var(--ink,#171717)}
	.tdt-success__actions .tdt-success__action--secondary:hover{border-color:var(--accent,#2454FF);color:var(--accent,#2454FF)}
	.tdt-success__actions .tdt-success__action:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:3px}
	/* Anchors acting as buttons must never inherit prose link styling: the
	   theme's .page .wp-block-post-content p a rule (0,2,2) outranks the
	   classes above and turned the primary label blue + underlined on a black
	   background. Pinned with !important — same guard pattern as the nav. */
	.tdt-success__actions a.tdt-success__action--primary,.tdt-success__actions a.tdt-success__action--primary:link,.tdt-success__actions a.tdt-success__action--primary:visited{color:var(--solid-ink,#fff)!important;text-decoration:none!important}
	.tdt-success__actions a.tdt-success__action--primary:hover,.tdt-success__actions a.tdt-success__action--primary:active{color:var(--accent-ink,#fff)!important;text-decoration:none!important}
	.tdt-success__actions a.tdt-success__action--secondary,.tdt-success__actions a.tdt-success__action--secondary:link,.tdt-success__actions a.tdt-success__action--secondary:visited{color:var(--ink,#171717)!important;text-decoration:none!important}
	.tdt-success__actions a.tdt-success__action--secondary:hover,.tdt-success__actions a.tdt-success__action--secondary:active{color:var(--accent,#2454FF)!important;text-decoration:none!important}
	@media (prefers-reduced-motion:reduce){
	.tdt-success__circle,.tdt-success__check,.tdt-success__body>*{animation:none;opacity:1;stroke-dashoffset:0;transform:none}
	}
	</style>
	<script>
	(function(){
		var form = document.getElementById('tdt-adv-form');
		if (!form) return;
		var msg = document.querySelector('.tdt-adv-form__msg');
		var placementSelect = document.getElementById('adv-placement');
		form.addEventListener('submit', function(e){
			e.preventDefault();
			if (form.adv_hp.value) return;
			var btn = form.querySelector('.tdt-adv-form__submit');
			btn.disabled = true; btn.textContent = 'Sending\u2026';
			// Read the chosen placement's visible label before the form resets \u2014
			// it's gone from the DOM the moment form.reset() runs below.
			var placementLabel = (placementSelect && placementSelect.selectedIndex > 0)
				? placementSelect.options[placementSelect.selectedIndex].text
				: '';
			var body = new URLSearchParams();
			body.set('action', 'tdt_adv_contact');
			new FormData(form).forEach(function(v,k){ body.set(k, v); });
			fetch('<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			}).then(function(r){ return r.json(); }).then(function(d){
				msg.hidden = false;
				if (d && d.success) {
					msg.className = 'tdt-adv-form__msg';
					msg.innerHTML =
						'<div class="tdt-success">' +
						'<svg class="tdt-success__mark" viewBox="0 0 52 52" aria-hidden="true">' +
						'<circle class="tdt-success__circle" cx="26" cy="26" r="24" fill="none"/>' +
						'<path class="tdt-success__check" fill="none" d="M15 27l7.5 7.5L37 20"/>' +
						'</svg>' +
						'<div class="tdt-success__body">' +
						'<h3>Inquiry sent</h3>' +
						'<p>' + (placementLabel ? 'You requested: <strong>' + placementLabel.replace(/</g,'&lt;') + '</strong>.' : 'Your inquiry is in.') + '</p>' +
						'<p class="tdt-success__meta">We reply within 24 hours with availability. Look out for a message from hello@thedesigntools.site, and check your spam folder if it stays quiet.</p>' +
						'<div class="tdt-success__actions">' +
						'<a class="tdt-success__action tdt-success__action--primary" href="/tools/">Browse the directory</a>' +
						'<button type="button" class="tdt-success__action tdt-success__action--secondary" data-tdt-again>Send another inquiry</button>' +
						'</div></div></div>';
					var again = msg.querySelector('[data-tdt-again]');
					if (again) { again.addEventListener('click', function(){
						form.reset(); form.hidden = false; msg.hidden = true; msg.innerHTML = '';
						btn.disabled = false; btn.textContent = 'Send inquiry';
						form.scrollIntoView({behavior:'smooth', block:'center'});
					}); }
					form.reset();
					form.hidden = true;
					msg.scrollIntoView({behavior:'smooth', block:'center'});
				} else {
					msg.className = 'tdt-adv-form__msg tdt-adv-form__msg--err';
					msg.textContent = (d && d.data) ? d.data : 'Something went wrong — please try again.';
					btn.disabled = false; btn.textContent = 'Send inquiry';
				}
			}).catch(function(){
				msg.hidden = false;
				msg.className = 'tdt-adv-form__msg tdt-adv-form__msg--err';
				msg.textContent = 'Network error — please try again.';
				btn.disabled = false; btn.textContent = 'Send inquiry';
			});
		});
	})();
	</script>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

/* wp_mail() on this host is plain PHP mail() with no authenticated relay —
   see scripts-wp/snippet_mail_identity.php's own comment: header alignment
   is not the same as authentication, and mail this route sends can be
   silently swallowed by the receiving server with wp_mail() still
   returning true. Brevo is already configured for the newsletter
   (tdt_brevo_api_key), so transactional mail reuses that same authenticated
   account instead of the host's bare mail(). Falls back to wp_mail() if no
   key is set or the API call fails, so a misconfigured key never means a
   dropped inquiry. */
function tdt_send_via_brevo( $to, $subject, $text_body, $reply_to_email = '', $reply_to_name = '' ) {
	$api_key = get_option( 'tdt_brevo_api_key' );
	if ( ! $api_key ) {
		return false;
	}
	$from_email = defined( 'TDT_MAIL_FROM' ) ? TDT_MAIL_FROM : 'hello@thedesigntools.site';
	$from_name  = defined( 'TDT_MAIL_FROM_NAME' ) ? TDT_MAIL_FROM_NAME : 'The Design Tools';
	$payload    = array(
		'sender'      => array( 'name' => $from_name, 'email' => $from_email ),
		'to'          => array( array( 'email' => $to ) ),
		'subject'     => $subject,
		'textContent' => $text_body,
	);
	if ( $reply_to_email && is_email( $reply_to_email ) ) {
		$payload['replyTo'] = array( 'email' => $reply_to_email, 'name' => $reply_to_name ?: $reply_to_email );
	}
	$resp = wp_remote_post( 'https://api.brevo.com/v3/smtp/email', array(
		'headers' => array(
			'api-key'      => $api_key,
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		),
		'body'    => wp_json_encode( $payload ),
		'timeout' => 15,
	) );
	if ( is_wp_error( $resp ) ) {
		return false;
	}
	$code = (int) wp_remote_retrieve_response_code( $resp );
	return $code >= 200 && $code < 300;
}

add_action( 'wp_ajax_tdt_adv_contact', 'tdt_handle_adv_contact' );
add_action( 'wp_ajax_nopriv_tdt_adv_contact', 'tdt_handle_adv_contact' );
function tdt_handle_adv_contact() {
	if ( ! empty( $_POST['adv_hp'] ) ) {
		wp_send_json_error( 'Rejected', 400 );
	}
	if ( ! isset( $_POST['tdt_adv_nonce'] ) || ! wp_verify_nonce( $_POST['tdt_adv_nonce'], 'tdt_adv_contact' ) ) {
		wp_send_json_error( 'Security check failed — please refresh the page and try again.', 403 );
	}
	// Relaxed Sep 2026: was 3/hour, which blocked legitimate re-tests and
	// shared-office IPs. Honeypot + manual review remain the real defences.
	if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'adv_contact', 10, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( 'Too many submissions from this connection. Please try again later.', 429 );
	}
	$name     = sanitize_text_field( wp_unslash( $_POST['adv_name'] ?? '' ) );
	$email    = sanitize_email( wp_unslash( $_POST['adv_email'] ?? '' ) );
	$product  = esc_url_raw( wp_unslash( $_POST['adv_product'] ?? '' ) );
	$placement = sanitize_text_field( wp_unslash( $_POST['adv_placement'] ?? '' ) );
	$message  = sanitize_textarea_field( wp_unslash( $_POST['adv_message'] ?? '' ) );

	if ( ! $name || ! $email || ! $product || ! $placement ) {
		wp_send_json_error( 'Please fill in all required fields.', 400 );
	}
	if ( ! is_email( $email ) ) {
		wp_send_json_error( 'Please enter a valid email address.', 400 );
	}

	$placement_labels = array(
		'launch'     => 'Launch package — everything, one 4-week run ($199)',
		'slot'       => 'Sitewide sponsor slot (rotating rail, every page)',
		'homepage'   => 'Homepage featured placement',
		'deals'      => 'Partner Discounts card',
		'discipline' => 'Discipline page sponsorship',
		'blog'       => 'Blog article sponsorship',
		'newsletter' => 'Newsletter spotlight',
		'bespoke'    => 'Bespoke / custom',
	);
	$placement_label = $placement_labels[ $placement ] ?? $placement;

	$subject = 'Advertise inquiry — ' . $name;
	$body    = "New advertising inquiry from thedesigntools.site/advertise/\n\n"
		. "Name: {$name}\n"
		. "Email: {$email}\n"
		. "Product: {$product}\n"
		. "Placement: {$placement_label}\n";
	if ( $message ) {
		$body .= "\nMessage:\n{$message}\n";
	}
	$body .= "\n---\nSent from the advertise page contact form.";

	// Store first so the lead survives even if mail fails — this is what
	// puts it in Tools → Ad Inquiries and on the TDT Dashboard.
	if ( function_exists( 'tdt_adv_store' ) ) {
		tdt_adv_store( $name, $email, $product, $placement, $placement_label, $message );
	}

	$sent = tdt_send_via_brevo( 'hello@thedesigntools.site', $subject, $body, $email, $name );
	if ( ! $sent ) {
		// Brevo not configured or the API call failed — fall back to the
		// host's own mail() rather than dropping the inquiry entirely.
		$headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $name . ' <' . $email . '>' );
		$sent    = wp_mail( 'hello@thedesigntools.site', $subject, $body, $headers );
	}

	if ( $sent ) {
		wp_send_json_success();
	} else {
		wp_send_json_error( 'Email failed to send — please email us directly at hello@thedesigntools.site.', 500 );
	}
}


/* Admin-only read API for warm advertiser follow-up. Never expose message or IP. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt-dash/v1', '/advertiser-inquiries', array(
		'methods' => WP_REST_Server::READABLE,
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'args' => array(
			'page' => array( 'default' => 1, 'sanitize_callback' => 'absint' ),
			'per_page' => array( 'default' => 25, 'sanitize_callback' => 'absint' ),
			'status' => array( 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
		),
		'callback' => function ( WP_REST_Request $request ) {
			$status = (string) $request->get_param( 'status' );
			if ( $status && ! in_array( $status, array( 'new', 'contacted', 'closed' ), true ) ) {
				return new WP_Error( 'invalid_status', 'Status must be new, contacted, or closed.', array( 'status' => 400 ) );
			}
			$page = max( 1, (int) $request->get_param( 'page' ) );
			$per_page = min( 25, max( 1, (int) $request->get_param( 'per_page' ) ) );
			$args = array( 'post_type' => TDT_ADV_CPT, 'post_status' => 'publish', 'posts_per_page' => $per_page, 'paged' => $page, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => false );
			if ( $status ) { $args['meta_query'] = array( array( 'key' => '_tdt_adv_state', 'value' => $status ) ); }
			$query = new WP_Query( $args );
			$items = array();
			foreach ( $query->posts as $post ) {
				$items[] = array( 'id' => (int) $post->ID, 'date' => get_post_time( DATE_ATOM, true, $post ), 'status' => (string) ( get_post_meta( $post->ID, '_tdt_adv_state', true ) ?: 'new' ), 'name' => (string) get_post_meta( $post->ID, '_tdt_adv_name', true ), 'email' => (string) get_post_meta( $post->ID, '_tdt_adv_email', true ), 'product_url' => (string) get_post_meta( $post->ID, '_tdt_adv_product', true ), 'placement' => (string) get_post_meta( $post->ID, '_tdt_adv_placement', true ) );
			}
			return rest_ensure_response( array( 'items' => $items, 'page' => $page, 'per_page' => $per_page, 'total' => (int) $query->found_posts, 'total_pages' => (int) $query->max_num_pages ) );
		},
	) );
} );
