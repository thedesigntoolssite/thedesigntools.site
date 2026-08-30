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

	ob_start(); ?>
	<article class="tdt-card<?php echo $sponsored ? ' tdt-card--sponsored' : ''; ?>" data-discipline="<?php echo esc_attr( $disc ); ?>"
	         data-oss="<?php echo get_post_meta( $post_id, 'tool_open_source', true ) ? '1' : '0'; ?>"
	         data-no-signup="<?php echo get_post_meta( $post_id, 'tool_no_signup', true ) ? '1' : '0'; ?>"
	         data-model="<?php echo esc_attr( $model ); ?>"
	         data-name="<?php echo esc_attr( strtolower( $title ) ); ?>">
		<a class="tdt-card__link" href="<?php echo esc_url( $link ); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener nofollow sponsored"' : ''; ?>>
			<div class="tdt-card__cover" style="--tint:<?php echo (int) tdt_tool_hue( $post_id ); ?>">
				<?php $initial = mb_strtoupper( mb_substr( $title, 0, 1 ) ); ?>
				<span class="tdt-card__logo<?php echo $logo ? '' : ' no-logo'; ?>"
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
					?>
				</span>
			</div>
			<div class="tdt-card__body">
				<h3 class="tdt-card__title"><?php echo esc_html( $title ); ?></h3>
				<p class="tdt-card__desc"><?php echo esc_html( wp_trim_words( $summary, 18 ) ); ?></p>
				<span class="tdt-card__foot">
					<?php echo tdt_price_badge( $model, $price ); // phpcs:ignore ?>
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
				<span class="tdt-cat-tile__count"><?php echo (int) $t->count; ?> tools</span>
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
	foreach ( (array) $cats as $c ) { $tiles[] = array( 'name' => $c->name, 'slug' => $c->slug, 'count' => $c->count ); }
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

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/browse', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$page       = max( 1, (int) $req->get_param( 'page' ) );
			$q_str      = sanitize_text_field( (string) $req->get_param( 'q' ) );
			$discipline = sanitize_title( (string) $req->get_param( 'discipline' ) );
			$pricing    = sanitize_key( (string) $req->get_param( 'pricing' ) );
			$oss        = '1' === (string) $req->get_param( 'open_source' );
			$no_signup  = '1' === (string) $req->get_param( 'no_signup' );

			$args = array(
				'post_type'      => 'tool',
				'post_status'    => 'publish',
				'posts_per_page' => 48,
				'paged'          => $page,
				'orderby'        => 'title',
				'order'          => 'ASC',
			);
			if ( $q_str ) { $args['s'] = $q_str; $args['tdt_title_only'] = true; }
			if ( $discipline && 'all' !== $discipline ) {
				$args['tax_query'] = array( array(
					'taxonomy' => 'tool_category', 'field' => 'slug', 'terms' => $discipline,
				) );
			}
			$meta = array();
			if ( $pricing && 'all' !== $pricing ) {
				$meta[] = array( 'key' => 'tool_pricing_model', 'value' => $pricing );
			}
			if ( $oss ) {
				$meta[] = array( 'key' => 'tool_open_source', 'value' => '1' );
			}
			if ( $no_signup ) {
				$meta[] = array( 'key' => 'tool_no_signup', 'value' => '1' );
			}
			if ( $meta ) {
				$meta['relation'] = 'AND';
				$args['meta_query'] = $meta;
			}

			$query = new WP_Query( $args );
			$html  = '';
			while ( $query->have_posts() ) {
				$query->the_post();
				$html .= tdt_tool_card( get_the_ID(), false, $discipline );
			}
			wp_reset_postdata();

			return array(
				'html'       => $html,
				'total'      => (int) $query->found_posts,
				'page'       => $page,
				'totalPages' => (int) $query->max_num_pages,
			);
		},
	) );
} );

add_shortcode( 'tools_browse', function ( $atts ) {
	// no_signup="1" locks the grid to tool_no_signup tools, the same way a
	// discipline archive locks to its taxonomy term below — used by the
	// /no-signup/ page so the page's indexable content is the filtered set,
	// not a copy of the full directory.
	$a                = shortcode_atts( array( 'no_signup' => '' ), $atts );
	$locked_no_signup = ( '1' === (string) $a['no_signup'] );

	// Context-aware: on a discipline archive (e.g. /discipline/web-builders-no-code/)
	// this scopes to that discipline instead of the whole catalogue, and skips
	// the discipline chip row entirely — [tools_subnav] above it already
	// covers moving between disciplines, so repeating that choice here would
	// just be the same decision asked twice on one page.
	$locked_discipline = '';
	if ( is_tax( 'tool_category' ) ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) { $locked_discipline = $term->slug; }
	}

	$disciplines = array();
	if ( ! $locked_discipline ) {
		$disciplines = get_terms( array(
			'taxonomy'   => 'tool_category',
			'parent'     => 0,
			'hide_empty' => true,
			'orderby'    => 'name',
		) );
	}

	// First 48 tools, unfiltered, render server-side — a real, crawlable,
	// no-JS baseline. Everything past that (search, filters, "load more")
	// is fetched from /tdt/v1/browse instead of shipping all 421+ cards in
	// the initial page weight.
	$q_args = array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => 48,
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	if ( $locked_discipline ) {
		$q_args['tax_query'] = array( array(
			'taxonomy' => 'tool_category', 'field' => 'slug', 'terms' => $locked_discipline,
		) );
	}
	if ( $locked_no_signup ) {
		$q_args['meta_query'] = array( array( 'key' => 'tool_no_signup', 'value' => '1' ) );
	}
	$q = new WP_Query( $q_args );
	if ( ! $q->have_posts() ) { return ''; }
	if ( $locked_discipline || $locked_no_signup ) {
		$total_count = (int) $q->found_posts;
	} else {
		$total_all   = wp_count_posts( 'tool' );
		$total_count = $total_all ? (int) $total_all->publish : 0;
	}
	$has_more = $q->max_num_pages > 1;

	$pricing = array(
		'free'         => 'Free',
		'freemium'     => 'Freemium',
		'subscription' => 'Paid',
		'one-time'     => 'One-time',
		'quote'        => 'Quote',
	);

	ob_start(); ?>
	<div class="tdt-browse" data-locked-discipline="<?php echo esc_attr( $locked_discipline ); ?>" data-locked-no-signup="<?php echo $locked_no_signup ? '1' : '0'; ?>">
		<?php /* The bar used to be a bordered, shadowed glass panel wrapping a
		   single fully-rounded search pill with no horizontal padding — a pill
		   inside a square, two containers doing one job. Search is now global
		   in the header, so the input is gone and the panel wraps what it
		   should have wrapped all along: the filters. */ ?>
		<div class="tdt-browse__bar">
		<?php if ( $locked_discipline ) : ?>
		<div class="tdt-filter-group tdt-filter-group--discipline-switch">
			<span class="tdt-filter-group__label">Discipline</span>
			<div class="tdt-filters">
				<?php
				$switch_discs = get_terms( array(
					'taxonomy'   => 'tool_category',
					'parent'     => 0,
					'hide_empty' => true,
					'orderby'    => 'count',
					'order'      => 'DESC',
				) );
				if ( ! is_wp_error( $switch_discs ) ) :
					foreach ( $switch_discs as $d ) :
						$switch_active = $d->slug === $locked_discipline; ?>
						<a class="tdt-chip<?php echo $switch_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/discipline/' . $d->slug . '/' ) ); ?>"><?php echo esc_html( $d->name ); ?><?php if ( $d->count ) : ?><span class="tdt-chip__count"><?php echo (int) $d->count; ?></span><?php endif; ?></a>
				<?php endforeach; endif; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if ( ! $locked_discipline ) : ?>
		<div class="tdt-filter-group">
			<span class="tdt-filter-group__label">Discipline</span>
			<div class="tdt-filters" id="tdt-filters-discipline" data-group="discipline">
				<button class="tdt-chip is-active" data-filter="all">All</button>
				<?php if ( ! is_wp_error( $disciplines ) ) : foreach ( $disciplines as $d ) : ?>
					<button class="tdt-chip" data-filter="<?php echo esc_attr( $d->slug ); ?>"><?php echo esc_html( $d->name ); ?></button>
				<?php endforeach; endif; ?>
			</div>
		</div>
		<?php endif; ?>
		<div class="tdt-filter-group">
			<span class="tdt-filter-group__label">Pricing</span>
			<div class="tdt-filters" id="tdt-filters-pricing" data-group="pricing">
				<button class="tdt-chip is-active" data-filter="all">All</button>
				<?php foreach ( $pricing as $slug => $label ) : ?>
					<button class="tdt-chip" data-filter="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="tdt-filter-row">
			<button type="button" class="tdt-toggle" id="tdt-oss-toggle" aria-pressed="false">
				<span class="tdt-toggle__dot" aria-hidden="true"></span>
				Open source only
			</button>
			<button type="button" class="tdt-clear" id="tdt-clear" hidden>Clear filters</button>
		</div>
		</div><?php /* /.tdt-browse__bar */ ?>
		<p class="tdt-count" id="tdt-count" role="status" aria-live="polite"><?php echo (int) $total_count; ?> tools</p>
		<div class="tdt-grid" id="tdt-browse-grid">
			<?php while ( $q->have_posts() ) : $q->the_post(); echo tdt_tool_card( get_the_ID(), false, $locked_discipline ); endwhile; wp_reset_postdata(); ?>
		</div>
		<div class="tdt-empty" id="tdt-empty" hidden>
			<p class="tdt-empty__title">No tools match those filters</p>
			<p class="tdt-empty__hint">Try removing a filter, or search the whole site from the header.</p>
			<button type="button" class="tdt-empty__reset" id="tdt-empty-reset">Clear all filters</button>
		</div>
		<button class="tdt-load-more" id="tdt-load-more"<?php echo $has_more ? '' : ' hidden'; ?>>Load more tools</button>
	</div>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

add_action( 'wp_footer', function () {
	?>
	<script id="tdt-browse-script">
	(function(){
		var search = document.getElementById('tdt-search');
		var grid = document.getElementById('tdt-browse-grid');
		var count = document.getElementById('tdt-count');
		var empty = document.getElementById('tdt-empty');
		var loadMore = document.getElementById('tdt-load-more');
		if (!grid) { return; }
		var lockedDiscipline = document.querySelector('.tdt-browse').dataset.lockedDiscipline || '';
		var lockedNoSignup = document.querySelector('.tdt-browse').dataset.lockedNoSignup === '1';
		var groups = Array.prototype.slice.call(document.querySelectorAll('.tdt-filters'));
		var state = { q: '', discipline: lockedDiscipline || 'all', pricing: 'all', oss: false, page: 1 };
		var ossToggle = document.getElementById('tdt-oss-toggle');
		var clearBtn = document.getElementById('tdt-clear');
		var reqToken = 0;
		var endpoint = '<?php echo esc_url_raw( rest_url( 'tdt/v1/browse' ) ); ?>';

		function fetchPage(page, append){
			var token = ++reqToken;
			var url = endpoint + '?page=' + page
				+ '&q=' + encodeURIComponent(state.q)
				+ '&discipline=' + encodeURIComponent(state.discipline)
				+ '&pricing=' + encodeURIComponent(state.pricing)
				+ (state.oss ? '&open_source=1' : '')
				+ (lockedNoSignup ? '&no_signup=1' : '');
			loadMore.textContent = 'Loading\u2026';
			loadMore.disabled = true;
			if (! append) { grid.classList.add('is-loading'); }
			fetch(url).then(function(r){ return r.json(); }).then(function(data){
				grid.classList.remove('is-loading');
				if (token !== reqToken) { return; } // a newer request superseded this one
				if (append) {
					grid.insertAdjacentHTML('beforeend', data.html);
				} else {
					grid.innerHTML = data.html;
				}
				state.page = data.page;
				count.textContent = data.total + (1 === data.total ? ' tool' : ' tools');
				empty.hidden = 0 !== data.total;
				var more = data.page < data.totalPages;
				loadMore.hidden = ! more;
				loadMore.disabled = false;
				loadMore.textContent = 'Load more tools';
			}).catch(function(){
				grid.classList.remove('is-loading');
				loadMore.disabled = false;
				loadMore.textContent = 'Load more tools';
			});
		}

		var debounceTimer;
		function debouncedSearch(){
			clearTimeout(debounceTimer);
			debounceTimer = setTimeout(function(){
				state.q = search.value.trim();
				syncClearVisibility();
				fetchPage(1, false);
			}, 300);
		}

		if (search) { search.addEventListener('input', debouncedSearch); }

		groups.forEach(function(wrap){
			var key = wrap.dataset.group === 'pricing' ? 'pricing' : 'discipline';
			wrap.addEventListener('click', function(e){
				var btn = e.target.closest('.tdt-chip');
				if (! btn || ! wrap.contains(btn)) { return; }
				wrap.querySelectorAll('.tdt-chip').forEach(function(c){ c.classList.remove('is-active'); });
				btn.classList.add('is-active');
				state[key] = btn.dataset.filter;
				syncClearVisibility();
				fetchPage(1, false);
			});
		});

		function syncClearVisibility(){
			var disciplineChanged = state.discipline !== (lockedDiscipline || 'all');
			var active = state.q || state.oss || disciplineChanged || state.pricing !== 'all';
			if (clearBtn) { clearBtn.hidden = ! active; }
		}

		if (ossToggle) {
			ossToggle.addEventListener('click', function(){
				state.oss = ! state.oss;
				ossToggle.classList.toggle('is-active', state.oss);
				ossToggle.setAttribute('aria-pressed', state.oss ? 'true' : 'false');
				syncClearVisibility();
				fetchPage(1, false);
			});
		}

		function resetAll(){
			state.q = ''; state.discipline = lockedDiscipline || 'all'; state.pricing = 'all'; state.oss = false;
			if (search) { search.value = ''; }
			ossToggle.classList.remove('is-active');
			ossToggle.setAttribute('aria-pressed', 'false');
			groups.forEach(function(wrap){
				wrap.querySelectorAll('.tdt-chip').forEach(function(c, i){
					c.classList.toggle('is-active', 0 === i);
				});
			});
			syncClearVisibility();
			fetchPage(1, false);
		}
		var emptyReset = document.getElementById('tdt-empty-reset');
		if (emptyReset) { emptyReset.addEventListener('click', resetAll); }

		if (clearBtn) {
			clearBtn.addEventListener('click', resetAll);
		}

		if (loadMore) {
			loadMore.addEventListener('click', function(){
				fetchPage(state.page + 1, true);
			});
		}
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
		$items[] = array(
			'q' => 'What are the main drawbacks of ' . $name . '?',
			'a' => implode( ' ', array_slice( array_values( $drawbacks ), 0, 3 ) ),
		);
	}

	$personas = get_the_terms( $id, 'tool_persona' );
	if ( $personas && ! is_wp_error( $personas ) && count( $items ) < 4 ) {
		$names = wp_list_pluck( $personas, 'name' );
		$items[] = array(
			'q' => 'Who is ' . $name . ' best for?',
			'a' => $name . ' is best suited for ' . implode( ', ', $names ) . '.',
		);
	}

	return array_slice( $items, 0, 4 );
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
					$terms = get_the_terms( $id, 'tool_category' );
					if ( $terms && ! is_wp_error( $terms ) ) {
						foreach ( $terms as $t ) {
							echo '<a class="tdt-tag tdt-tag--tax" href="' . esc_url( get_term_link( $t ) ) . '">'
								. esc_html( $t->name ) . '</a>';
						}
					}
					?>
				</div>
			</div>
			<?php if ( $target ) : ?>
				<a class="tdt-btn" href="<?php echo esc_url( $target ); ?>" target="_blank" rel="noopener nofollow sponsored">
					Visit <?php echo esc_html( get_the_title() ); ?> &nbsp;&rarr;
				</a>
				<?php echo tdt_affiliate_notice( (bool) $aff ); // phpcs:ignore ?>
			<?php endif; ?>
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

		<?php if ( $why ) : ?>
			<h2>Why we recommend it</h2>
			<p><?php echo esc_html( $why ); ?></p>
		<?php endif; ?>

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
						<h3>Drawbacks</h3>
						<ul><?php foreach ( $drawbacks as $d ) { echo '<li>' . esc_html( $d ) . '</li>'; } ?></ul>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php echo $content ? '<div class="tdt-tool__extra">' . $content . '</div>' : ''; // phpcs:ignore ?>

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

		<?php
		$disc = tdt_discipline_slug( $id );
		if ( $disc ) :
			$rel = new WP_Query( array(
				'post_type'      => 'tool',
				'posts_per_page' => 4,
				'post__not_in'   => array( $id ),
				'orderby'        => 'rand',
				'tax_query'      => array( array(
					'taxonomy' => 'tool_category',
					'field'    => 'slug',
					'terms'    => $disc,
				) ),
			) );
			if ( $rel->have_posts() ) : ?>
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
					<?php while ( $rel->have_posts() ) { $rel->the_post(); echo tdt_tool_card( get_the_ID() ); } wp_reset_postdata(); ?>
				</div>
			<?php endif;
		endif; ?>

		<?php if ( $target ) : ?>
			<div class="tdt-tool__cta">
				<a class="tdt-btn tdt-btn--lg" href="<?php echo esc_url( $target ); ?>" target="_blank" rel="noopener nofollow sponsored">
					Visit <?php echo esc_html( get_the_title() ); ?> &nbsp;&rarr;
				</a>
				<?php echo tdt_affiliate_notice( (bool) $aff ); // phpcs:ignore ?>
			</div>
		<?php endif; ?>

		<?php echo do_shortcode( '[trademark_notice]' ); // phpcs:ignore ?>
	</div>
	<?php
	return ob_get_clean();
}, 20 );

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

	$parent = get_term( $parent_id, 'tool_category' );
	$out    = '<div class="tdt-filters">';
	$out   .= '<a class="tdt-chip' . ( $term->term_id === $parent_id ? ' is-active' : '' ) . '" href="'
		. esc_url( get_term_link( $parent ) ) . '">All ' . esc_html( $parent->name ) . '</a>';
	foreach ( $children as $c ) {
		$active = ( $c->term_id === $term->term_id ) ? ' is-active' : '';
		$out   .= '<a class="tdt-chip' . $active . '" href="' . esc_url( get_term_link( $c ) ) . '">'
			. esc_html( $c->name ) . '</a>';
	}
	return $out . '</div>';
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
   { "show_featured":     { "tool_id": 123, "show_open": false },
     "show_essential_ai": { "tool_id": 0,   "show_open": true  } } */
function tdt_ad_slots() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }

	$raw   = (string) get_option( TDT_ADS_OPTION, '' );
	$slots = $raw ? json_decode( $raw, true ) : array();
	if ( ! is_array( $slots ) ) { $slots = array(); }

	foreach ( array( 'show_featured', 'show_essential_ai' ) as $key ) {
		if ( ! isset( $slots[ $key ] ) || ! is_array( $slots[ $key ] ) ) {
			$slots[ $key ] = array( 'tool_id' => 0, 'show_open' => false );
		} else {
			$slots[ $key ]['tool_id']   = (int) ( $slots[ $key ]['tool_id'] ?? 0 );
			$slots[ $key ]['show_open'] = ! empty( $slots[ $key ]['show_open'] );
		}
	}
	$cache = $slots;
	return $slots;
}

/* The published tool ID sponsoring this section, or 0 when there is none. */
function tdt_ad_tool_for( $meta_key ) {
	$slots = tdt_ad_slots();
	if ( ! isset( $slots[ $meta_key ] ) ) { return 0; }
	$id = (int) $slots[ $meta_key ]['tool_id'];
	if ( $id <= 0 ) { return 0; }
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status || 'tool' !== $post->post_type ) { return 0; }
	return $id;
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
		$out .= '</div><p class="tdt-deals-empty">No partner discounts are live right now. '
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

function tdt_partner_card( $post_id ) {
	$title   = get_the_title( $post_id );
	$tagline = get_post_meta( $post_id, 'partner_tagline', true );
	$url     = get_post_meta( $post_id, 'partner_url', true );
	$cta     = get_post_meta( $post_id, 'partner_cta', true );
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
			<span class="tdt-code-chip tdt-code-chip--link"><?php echo esc_html( $cta ); ?> &rarr;</span>
		</div>
	</a>
	<?php
	return ob_get_clean();
}

add_shortcode( 'partner_offers', function ( $atts ) {
	$a = shortcode_atts( array( 'limit' => 6 ), $atts );
	$q = new WP_Query( array(
		'post_type'      => 'tdt_partner',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $a['limit'],
		'meta_key'       => 'partner_order',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	) );
	if ( ! $q->have_posts() ) { wp_reset_postdata(); return ''; }

	$out = '<div class="tdt-grid tdt-deal-grid">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$out .= tdt_partner_card( get_the_ID() );
	}
	wp_reset_postdata();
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
	// Every tool is tagged with both its parent discipline and its
	// subcategory, so the parent's own term count already reflects the
	// full total — adding children on top would double-count.
	return (int) $term->count;
}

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
	ob_start(); ?>
	<div class="tdt-section-head"><div><h2>What makes this list different</h2><p class="tdt-section-note">Not just a list of links.</p></div></div>
	<p>Most no-sign-up tool lists stop at the link. Every tool here is reviewed individually &mdash; strengths and drawbacks both &mdash; the same editorial standard as the rest of this directory. Five of these tools are ours: built, hosted and maintained by The Design Tools, marked with an <strong>In-House</strong> badge so you always know exactly who is behind the tool you are about to use.</p>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

/* ------------------------------------------------ trademark attribution */
// Displaying several hundred third-party marks relies on nominative /
// referential fair use (US: the three-part test; EU: Art. 14(1)(c) EUTMR).
// Two of the three prongs are satisfied by design here — the tools cannot be
// identified without naming them, and only a small site icon is shown rather
// than full brand artwork. This notice addresses the third: making explicit
// that no endorsement or affiliation is claimed.
add_shortcode( 'trademark_notice', function () {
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
		'intro' => 'Tell us about a tool that belongs in the directory. We read every submission by hand — there is no pay-to-list option and no automatic acceptance.',
	), $atts );
	$cats = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'name' ) );

	ob_start(); ?>
	<div class="tdt-form-section">
	<p class="tdt-form-intro"><?php echo esc_html( $a['intro'] ); ?></p>
	<form class="tdt-form" id="tdt-submit-form" novalidate>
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
		<div class="tdt-form-group">
			<label for="tsf-price">Pricing <span class="req">*</span></label>
			<select id="tsf-price" name="tool_price" required>
				<option value="">Choose one&hellip;</option>
				<option value="free">Free</option>
				<option value="freemium">Freemium</option>
				<option value="subscription">Paid / Subscription</option>
				<option value="one-time">One-time purchase</option>
			</select>
		</div>
		<div class="tdt-form-group">
			<label for="tsf-why">Why it deserves a listing <span class="req">*</span></label>
			<textarea id="tsf-why" name="tool_why" rows="3" required
				placeholder="What makes it worth including?"></textarea>
		</div>
		<div class="tdt-form-group">
			<label for="tsf-email">Your email <span class="tdt-form-hint">(optional — in case we have questions)</span></label>
			<input type="email" id="tsf-email" name="submitter_email" autocomplete="off">
		</div>
		<input type="text" name="tsf_hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
		<button type="submit" class="tdt-form-submit">Submit for review</button>
		<p class="tdt-form-note">We read every submission by hand and reply only if it's a fit.</p>
		<div class="tdt-form-msg" id="tdt-form-msg" hidden></div>
	</form>
	</div>
	<script>
	(function(){
		var form = document.getElementById('tdt-submit-form');
		if (!form) return;
		var msg = document.getElementById('tdt-form-msg');
		form.addEventListener('submit', function(e){
			e.preventDefault();
			if (form.tsf_hp.value) return; // honeypot tripped, silently drop
			var btn = form.querySelector('.tdt-form-submit');
			btn.disabled = true; btn.textContent = 'Sending…';
			var body = new URLSearchParams();
			body.set('action', 'tdt_submit_tool');
			new FormData(form).forEach(function(v,k){ body.set(k, v); });
			fetch('<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			}).then(function(r){ return r.json(); }).then(function(d){
				msg.hidden = false;
				if (d && d.success) {
					msg.className = 'tdt-form-msg tdt-form-msg--ok';
					msg.textContent = "Thanks — we'll take a look and follow up if it's a fit.";
					form.reset();
					form.hidden = true;
				} else {
					msg.className = 'tdt-form-msg tdt-form-msg--err';
					msg.textContent = (d && d.data) ? d.data : 'Something went wrong — please try again.';
					btn.disabled = false; btn.textContent = 'Submit for review';
				}
			}).catch(function(){
				msg.hidden = false;
				msg.className = 'tdt-form-msg tdt-form-msg--err';
				msg.textContent = 'Network error — please try again.';
				btn.disabled = false; btn.textContent = 'Submit for review';
			});
		});
	})();
	</script>
	<?php
	return tdt_no_autop( ob_get_clean() );
} );

add_action( 'wp_ajax_tdt_submit_tool', 'tdt_handle_tool_submission' );
add_action( 'wp_ajax_nopriv_tdt_submit_tool', 'tdt_handle_tool_submission' );
function tdt_handle_tool_submission() {
	if ( ! empty( $_POST['tsf_hp'] ) ) {
		wp_send_json_error( 'Rejected', 400 );
	}
	// Rate limit: 3 tool submissions per IP per hour. Submissions are
	// reviewed by hand, so there is no legitimate reason to send more than
	// a handful — but without this, one script could flood the inbox.
	if ( function_exists( 'tdt_rate_limit_ok' ) && ! tdt_rate_limit_ok( 'submit_tool', 3, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( 'Too many submissions from this connection. Please try again later.', 429 );
	}
	$name  = sanitize_text_field( wp_unslash( $_POST['tool_name'] ?? '' ) );
	$url   = esc_url_raw( wp_unslash( $_POST['tool_url'] ?? '' ) );
	$cat   = sanitize_text_field( wp_unslash( $_POST['tool_category'] ?? '' ) );
	$desc  = sanitize_textarea_field( wp_unslash( $_POST['tool_desc'] ?? '' ) );
	$price = sanitize_text_field( wp_unslash( $_POST['tool_price'] ?? '' ) );
	$why   = sanitize_textarea_field( wp_unslash( $_POST['tool_why'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['submitter_email'] ?? '' ) );

	if ( ! $name || ! $url || ! $cat || ! $desc || ! $price || ! $why ) {
		wp_send_json_error( 'Please fill in all the required fields.', 400 );
	}

	$body = "New tool submission for thedesigntools.site\n\n"
		. "Tool: {$name}\nWebsite: {$url}\nCategory: {$cat}\nPricing: {$price}\n\n"
		. "Description:\n{$desc}\n\nWhy it deserves a listing:\n{$why}\n\n"
		. 'Submitter email: ' . ( $email ?: '(not provided)' );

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

