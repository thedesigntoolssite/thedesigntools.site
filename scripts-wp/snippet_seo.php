// The Design Tools — SEO fundamentals: meta description, Open Graph, Twitter
// Card, and JSON-LD structured data. Works independently of Rank Math (which
// needs its setup wizard run once in wp-admin to start outputting its own
// tags — until then, or even alongside it, this covers the essentials).

if ( ! defined( 'ABSPATH' ) ) { return; }

/* Pages whose title and description embed the live tool count. Their
   hand-typed Rank Math values are literal numbers that rot silently every
   time a tool is added, so for these — and only these — the computed value
   wins over the manual one. Every other page still lets a hand-written
   title or description through untouched. */
function tdt_seo_owns_live_count() {
	return is_front_page() || is_page( 'tools' );
}

function tdt_seo_description() {
	if ( is_singular( 'tool' ) ) {
		$id      = get_the_ID();
		$summary = get_post_meta( $id, 'tool_summary', true );
		$summary = $summary ? $summary : get_the_excerpt();
		if ( get_post_meta( $id, 'tool_open_source', true ) ) {
			$lic     = get_post_meta( $id, 'tool_license', true );
			$summary = trim( $summary ) . ( $lic ? ' Open source under ' . $lic . '.' : ' Open source.' );
		}
		// Google shows roughly 155-160 characters. Anything longer is cut
		// mid-sentence in the result, which reads as sloppy and wastes the
		// space that should be persuading someone to click. Summaries are
		// written for the tool page body first, so they are trimmed here at
		// a word boundary rather than being shortened at the source.
		return tdt_truncate_at_word( wp_strip_all_tags( $summary ), 158 );
	}
	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->description ) ) {
			/* The term description does double duty: it is the on-page intro
			   AND the meta description. Those want different lengths — the
			   intro needs ~200 words to not read as a thin category page,
			   the meta tag gets cut by Google at ~160 characters. Returning
			   it whole meant a 200-word meta tag, most of it discarded and
			   the useful part buried. Truncated here at a word boundary so
			   the intro can be as long as it needs to be. */
			$d = trim( wp_strip_all_tags( $term->description ) );
			/* Some terms carry a one-line blurb ("Vector, raster, typography,
			   motion, and visual communication tools." — 67 chars). That is a fine
			   on-page intro but less than half the ~158 characters Google renders,
			   so the snippet said nothing about why this directory is worth the
			   click. Short ones get topped up with the count and the
			   differentiator; long ones are untouched. */
			if ( mb_strlen( $d ) < 120 ) {
				$n = (int) $term->count;
				$d = rtrim( $d, ' .' ) . '. ' . ( $n ? $n . ' tools, ' : '' )
					. 'each reviewed by hand with its real drawbacks, not just the strengths.';
			}
			return tdt_truncate_at_word( $d, 158 );
		}
		if ( $term ) {
			/* The old fallback ran to 63 characters, wasting roughly half the
			   space Google renders and saying nothing a searcher could act on.
			   The tool count is the useful, differentiating fact, and it comes
			   free from the term object. */
			$n = (int) $term->count;
			return ( $n ? $n . ' ' : '' ) . $term->name
				. ' tools, each reviewed by hand with its real drawbacks — not just the '
				. 'strengths. Free and paid options compared, kept current.';
		}
	}
	if ( is_page( 'tools' ) ) {
		$counts = wp_count_posts( 'tool' );
		$n      = $counts ? (int) $counts->publish : 0;
		return 'Filter ' . $n . ' hand-reviewed design tools by discipline, price and '
			. 'licence. Every listing says where the tool falls short, not just what it does well.';
	}
	if ( is_front_page() ) {
		$counts = wp_count_posts( 'tool' );
		$n      = $counts ? (int) $counts->publish : 0;
		// Kept under ~158 characters and front-loaded. The previous version ran
		// to 214, so Google cut it mid-list and the differentiator — reviewed by
		// hand, drawbacks included — was the part that never got shown.
		return $n . ' design tools, each reviewed by hand with its real drawbacks, not just '
			. 'the strengths. For product and graphic designers, architects and creative directors.';
	}
	if ( is_singular( 'post' ) ) {
		$ex = get_the_excerpt();
		if ( $ex ) { return tdt_truncate_at_word( wp_strip_all_tags( $ex ), 158 ); }
	}
	if ( is_home() && ! is_front_page() ) {
		return 'Honest head-to-head comparisons and reviews of design tools — '
			. 'including where the cheaper option genuinely falls short.';
	}
	if ( is_page() ) {
		$ex = get_the_excerpt();
		if ( $ex ) { return tdt_truncate_at_word( wp_strip_all_tags( $ex ), 158 ); }
	}
	return get_bloginfo( 'description' );
}

function tdt_truncate_at_word( $text, $max_chars ) {
	$text = trim( $text );
	if ( mb_strlen( $text ) <= $max_chars ) { return $text; }
	$cut = mb_substr( $text, 0, $max_chars );
	$sp  = mb_strrpos( $cut, ' ' );
	if ( false !== $sp && $sp > 0 ) { $cut = mb_substr( $cut, 0, $sp ); }
	return rtrim( $cut, ' ;,.-–—' );
}

function tdt_seo_title() {
	if ( is_singular( 'tool' ) ) {
		$id    = get_the_ID();
		$name  = get_the_title();
		$price = get_post_meta( $id, 'tool_price', true );
		$os    = get_post_meta( $id, 'tool_open_source', true );

		$prefix = $os ? ' — Open Source' . ( $price ? ', ' : '' ) : ( $price ? ' — ' : '' );
		$suffix = ' | The Design Tools';

		// The price field is meant for the tool page body, where a full
		// sentence like "Free Apprentice for non-commercial; Indie and
		// commercial licences paid" reads fine. In a title tag it doesn't:
		// Google truncates around ~60 characters, and a title cut mid-word
		// looks broken in search results and hurts click-through. So the
		// price bit gets its own budget and is trimmed at a word boundary —
		// the tool's actual name is never truncated, since matching the
		// searcher's query is worth more than showing the full price.
		$budget = 60 - mb_strlen( $name . $prefix . $suffix );
		if ( $price && $budget > 8 ) {
			$price = tdt_truncate_at_word( $price, $budget );
		} else {
			$price = '';
		}

		$bit = $os ? ' — Open Source' . ( $price ? ', ' . $price : '' ) : ( $price ? ' — ' . $price : '' );
		return $name . $bit . $suffix;
	}
	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		$term = get_queried_object();
		return ( $term ? $term->name : '' ) . ' Tools | The Design Tools';
	}
	if ( is_singular( 'post' ) ) {
		return get_the_title() . ' | The Design Tools Blog';
	}
	// The posts page is is_home(), not is_page(), so it fell through to the
	// generic site-name branch and shipped a title identical to the homepage.
	// Two pages competing on one title wastes both.
	if ( is_home() && ! is_front_page() ) {
		return 'Design Tool Comparisons & Reviews | The Design Tools';
	}
	// The homepage title was set once in Rank Math's options as a literal
	// "473 Design Tools, ..." and then rotted as the directory grew — the
	// single most-seen title on the site, 25 tools out of date. Computed
	// from the live count instead, so it can never drift again.
	if ( is_front_page() ) {
		$counts = wp_count_posts( 'tool' );
		$n      = $counts ? (int) $counts->publish : 0;
		return ( $n ? $n . ' ' : '' ) . 'Design Tools, Curated by Discipline';
	}
	// Same rot as the homepage: saved once in Rank Math as "Browse 473 …"
	// and 26 tools out of date by the time it was measured. Computed now.
	if ( is_page( 'tools' ) ) {
		$counts = wp_count_posts( 'tool' );
		$n      = $counts ? (int) $counts->publish : 0;
		return 'Browse ' . $n . ' Design Tools by Discipline';
	}
	// "Make It Pretty" is a brand name, and a brand nobody is searching for
	// yet earns nothing in a title tag on a month-old domain. The name is
	// kept for recognition but paired with the terms people actually type —
	// "photo editor", "no sign up" — which is where the traffic is. The slug
	// stays /screenshot-beautifier/ deliberately: it carries its own keyword
	// and changing it would break the nav, /free-tools/, the blog post and
	// the directory entry for no gain.
	if ( is_page( 'screenshot-beautifier' ) ) {
		return 'Make It Pretty — Free Photo Editor, No Sign-Up';
	}
	// Targets "no sign up design tools" / "tools without account" queries —
	// the count plus the qualifier is the part people actually search for,
	// so it leads rather than just repeating the H1.
	if ( is_page( 'no-signup' ) ) {
		$q = new WP_Query( array(
			'post_type' => 'tool', 'post_status' => 'publish', 'posts_per_page' => -1,
			'fields' => 'ids',
			'meta_query' => array( array( 'key' => 'tool_no_signup', 'value' => '1' ) ),
		) );
		$n = count( $q->posts );
		wp_reset_postdata();
		return $n . ' Design Tools You Can Use Without Signing Up';
	}
	// This page targets "open source alternative to X" queries, so the title
	// carries the modifier and the count rather than repeating the H1.
	if ( is_page( 'open-source' ) ) {
		$q = new WP_Query( array(
			'post_type' => 'tool', 'post_status' => 'publish', 'posts_per_page' => -1,
			'fields' => 'ids',
			'meta_query' => array( array( 'key' => 'tool_open_source', 'value' => '1' ) ),
		) );
		$n = count( $q->posts );
		wp_reset_postdata();
		// Was 74 characters and truncated in results, cutting the "alternatives
		// to" phrase — which is the high-intent part people actually search.
		return $n . ' Open Source Alternatives to Figma, Photoshop & More';
	}
	// Every ordinary WP Page (/tools/, /about/, /submit-tool/, /deals/...)
	// was falling through to this generic branch and sharing one title with
	// the homepage — the single biggest on-page SEO defect on the site.
	if ( is_page() && ! is_front_page() ) {
		return get_the_title() . ' | The Design Tools';
	}
	return get_bloginfo( 'name' ) . ' — ' . get_bloginfo( 'description' );
}

function tdt_seo_image() {
	// Deliberately does NOT fall back to the reviewed tool's own logo.
	// Serving e.g. Figma's mark as the og:image made a shared link preview
	// look like something Figma published, which risks implying an
	// affiliation we don't have — and a 32px favicon renders badly as a
	// social card anyway. An editor-set featured image wins; otherwise we
	// use our own site icon.
	if ( is_singular( 'tool' ) || is_singular( 'post' ) ) {
		$thumb = get_the_post_thumbnail_url( get_the_ID(), 'large' );
		if ( $thumb ) { return $thumb; }
	}
	$icon_id = (int) get_option( 'site_icon' );
	if ( $icon_id ) {
		$icon = wp_get_attachment_image_url( $icon_id, 'full' );
		if ( $icon ) { return $icon; }
	}
	return '';
}

/* Rank Math is active and emits its own description and og:title. The values
   computed above are better — they know the live tool count, the price field
   and the length caps — but BOTH were firing, so the homepage and every
   Elementor-built page shipped two meta descriptions and two og:titles.
   Google takes the first tag it sees, which was Rank Math's generic
   tagline-derived version, so the weaker copy was the copy being served.

   Fix: when Rank Math is present, hand it these values through its own
   filters and emit nothing directly. One set of tags, the better copy, and
   Rank Math's per-page editor still wins whenever someone types a value in
   by hand — which is what keeps this editable without touching code.

   Every filter falls back to Rank Math's own value when the computed one is
   empty, so the worst case is the previous behaviour, never a blank tag. */

function tdt_rank_math_active() {
	return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/* A value typed into Rank Math's own editor is an explicit human choice and
   beats anything computed here. Only singular views can carry one. */
function tdt_rm_has_manual( $key ) {
	if ( ! is_singular() ) { return false; }
	$id = get_queried_object_id();
	return $id ? '' !== (string) get_post_meta( $id, 'rank_math_' . $key, true ) : false;
}

function tdt_seo_description_short() {
	return wp_trim_words( tdt_seo_description(), 30 );
}

if ( tdt_rank_math_active() ) {

	add_filter( 'rank_math/frontend/description', function ( $desc ) {
		if ( ! tdt_seo_owns_live_count() && tdt_rm_has_manual( 'description' ) ) { return $desc; }
		$ours = tdt_seo_description_short();
		return $ours ? $ours : $desc;
	}, 20 );

	add_filter( 'rank_math/frontend/title', function ( $title ) {
		/* Blog posts are hand-written and now carry hand-written Rank Math
		   titles — shorter, keyword-led, and under the ~60 characters Google
		   shows. The computed version here is only ever "post title | The
		   Design Tools Blog", which was longer and buried the keyword, and it
		   was winning because the manual-value guard was not catching post
		   titles. The computed path exists for the 473 generated tool pages
		   and the archives, which have no manual titles and never will. */
		/* The front page is the one deliberate exception to honouring a
		   hand-typed Rank Math title. The value saved there is a literal
		   tool count ("473 Design Tools, ...") which silently rots every
		   time a tool is added — it was 25 out of date on the site's
		   single most-seen title. The computed version is the same
		   wording with a live number, so overriding loses nothing and
		   fixes it permanently. Every other page still wins by hand. */
		/* Posts keep their hand-written Rank Math title. Without one, Rank
		   Math's template appends " - The Design Tools", which pushed the
		   no-signup post to 65 characters and cut its last words in results.
		   The bare post title is already keyword-led and front-loaded, so
		   dropping the suffix costs a little branding and keeps the whole
		   phrase visible. Only applies when the bare title actually fits. */
		if ( is_singular( 'post' ) ) {
			if ( tdt_rm_has_manual( 'title' ) ) { return $title; }
			$bare = trim( wp_strip_all_tags( get_the_title() ) );
			if ( mb_strlen( $title ) > 60 && $bare && mb_strlen( $bare ) <= 60 ) {
				return $bare;
			}
			return $title;
		}
		if ( ! tdt_seo_owns_live_count() && tdt_rm_has_manual( 'title' ) ) {
			return $title;
		}
		$ours = tdt_seo_title();
		return $ours ? $ours : $title;
	}, 20 );

	/* Both loops below previously had no manual-value guard at all, so a
	   description or title typed into Rank Math by hand was honoured in the
	   search snippet but silently discarded on social cards — the same page
	   describing itself two different ways depending on where it was seen. */
	foreach ( array( 'facebook/og_description', 'twitter/twitter_description' ) as $hook ) {
		add_filter( 'rank_math/opengraph/' . $hook, function ( $desc ) {
			if ( is_singular( 'post' ) || tdt_rm_has_manual( 'description' ) ) { return $desc; }
			$ours = tdt_seo_description_short();
			return $ours ? $ours : $desc;
		}, 20 );
	}

	foreach ( array( 'facebook/og_title', 'twitter/twitter_title' ) as $hook ) {
		add_filter( 'rank_math/opengraph/' . $hook, function ( $title ) {
			if ( is_singular( 'post' ) || tdt_rm_has_manual( 'title' ) ) { return $title; }
			/* A social card carries the bare headline. The "| The Design
			   Tools" suffix earns its place in a search result, where the
			   site name tells you who is answering; in a shared card it only
			   eats width that the headline needs. */
			$ours = preg_replace( '/\s*\|\s*The Design Tools.*$/', '', tdt_seo_title() );
			return $ours ? $ours : $title;
		}, 20 );
	}

	/* og:type — Rank Math defaults everything to "website"; a tool listing is
	   closer to a product and a blog post is an article. */
	add_filter( 'rank_math/opengraph/facebook/type', function ( $type ) {
		if ( is_singular( 'tool' ) ) { return 'product'; }
		if ( is_singular( 'post' ) ) { return 'article'; }
		return $type;
	}, 20 );

} else {

	/* Fallback path: no Rank Math, so emit the tags directly as before. */
	add_action( 'wp_head', function () {
		$desc  = tdt_seo_description_short();
		$title = tdt_seo_title();
		$image = tdt_seo_image();
		?>
		<meta name="description" content="<?php echo esc_attr( $desc ); ?>">
		<meta property="og:type" content="<?php echo is_singular( 'tool' ) ? 'product' : ( is_singular( 'post' ) ? 'article' : 'website' ); ?>">
		<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
		<meta property="og:description" content="<?php echo esc_attr( $desc ); ?>">
		<meta property="og:site_name" content="The Design Tools">
		<?php if ( $image ) : ?>
		<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
		<?php endif; ?>
		<meta name="twitter:card" content="<?php echo $image ? 'summary_large_image' : 'summary'; ?>">
		<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
		<meta name="twitter:description" content="<?php echo esc_attr( $desc ); ?>">
		<?php
	}, 5 );
}

/* ------------------------------------------------------------- JSON-LD */

add_action( 'wp_head', function () {
	if ( is_singular( 'tool' ) ) {
		$id      = get_the_ID();
		$price   = get_post_meta( $id, 'tool_price', true );
		$model   = get_post_meta( $id, 'tool_pricing_model', true );
		$summary = get_post_meta( $id, 'tool_summary', true );
		$url     = get_post_meta( $id, 'tool_url', true );

		$offers = array( '@type' => 'Offer' );
		if ( 'free' === $model ) {
			$offers['price']         = '0';
			$offers['priceCurrency'] = 'USD';
		} elseif ( preg_match( '/\$([0-9.]+)/', (string) $price, $m ) ) {
			$offers['price']         = $m[1];
			$offers['priceCurrency'] = 'USD';
		} else {
			$offers['price']         = '0';
			$offers['priceCurrency'] = 'USD';
		}

		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'SoftwareApplication',
			'name'          => get_the_title(),
			'description'   => wp_strip_all_tags( $summary ? $summary : get_the_excerpt() ),
			'url'           => $url ? $url : get_permalink(),
			'applicationCategory' => 'DesignApplication',
			'offers'        => $offers,
		);
		if ( get_post_meta( $id, 'tool_open_source', true ) ) {
			$schema['isAccessibleForFree'] = true;
			$lic  = get_post_meta( $id, 'tool_license', true );
			$repo = get_post_meta( $id, 'tool_repo_url', true );
			if ( $lic )  { $schema['license'] = $lic; }
			if ( $repo ) { $schema['codeRepository'] = $repo; }
		}
		/* Rank Math's @graph (Organization/Person/WebSite/WebPage) only runs
		   on 'post' and 'page' — verified live, it is entirely absent on
		   /tools/figma/ and the other 498 tool pages. Those are the site's
		   highest-volume page type and the one carrying its actual claim to
		   trust, so they were the one place with zero publisher attribution
		   for search engines or AI crawlers to key off. A minimal inline
		   Organization node fills that gap without touching Rank Math's own
		   output, so there is nothing to conflict with. */
		$schema['publisher'] = array(
			'@type' => 'Organization',
			'name'  => 'The Design Tools',
			'url'   => home_url( '/' ),
		);
		/* The site's stated differentiator — real drawbacks stated, not just
		   strengths — has never been machine-readable before. A Review node
		   built straight from the same tool_strengths/tool_drawbacks fields
		   the page itself renders makes that structured and quotable: this
		   is exactly the shape an AI answer engine looks for when a query is
		   "is X good" or "X vs Y", and it costs nothing new to maintain since
		   it reads fields that already exist and are already filled in for
		   every published tool. */
		$strengths = trim( wp_strip_all_tags( (string) get_post_meta( $id, 'tool_strengths', true ) ) );
		$drawbacks = trim( wp_strip_all_tags( (string) get_post_meta( $id, 'tool_drawbacks', true ) ) );
		if ( $strengths || $drawbacks ) {
			$review_body = '';
			if ( $strengths ) { $review_body .= 'Strengths: ' . $strengths; }
			if ( $drawbacks ) { $review_body .= ( $review_body ? ' ' : '' ) . 'Drawbacks: ' . $drawbacks; }
			$schema['review'] = array(
				'@type'      => 'Review',
				'reviewBody' => $review_body,
				'author'     => array(
					'@type' => 'Organization',
					'name'  => 'The Design Tools',
				),
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore
	}

	/* No BlogPosting here on purpose. Rank Math already emits one inside its
	   @graph for every single post, and describing the same article twice
	   with two different node shapes is worse than describing it once: Google
	   has to pick a winner, and conflicting markup is a known way to lose the
	   rich result entirely. Verified on a live post — the page was declaring
	   the article three times (Article + BlogPosting + BlogPosting) while
	   Yoast was also installed.

	   The FAQPage and WebApplication emitters further down stay, because Rank
	   Math emits neither. */

	/* Removed a second, standalone WebSite node that duplicated Rank Math's
	   own @graph node (verified live: name, url and an @id of
	   home_url('/').'#website' already present there) — the same class of
	   issue the BlogPosting comment above documents, and the same fix:
	   defer to Rank Math rather than run two nodes of the same @type for
	   one URL. The only thing unique to this node was the SearchAction
	   (sitelinks search box); Rank Math has its own toggle for that under
	   Titles & Meta -> Local SEO / Sitelinks Search Box in wp-admin if it's
	   wanted back, which avoids re-introducing the duplication to get it. */

	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		global $wp_query;
		$items = array();
		$pos   = 1;
		if ( ! empty( $wp_query->posts ) ) {
			foreach ( array_slice( $wp_query->posts, 0, 20 ) as $p ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $pos++,
					'url'      => get_permalink( $p ),
					'name'     => get_the_title( $p ),
				);
			}
		}
		if ( $items ) {
			$schema = array(
				'@context'        => 'https://schema.org',
				'@type'           => 'ItemList',
				'itemListElement' => $items,
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore
		}
	}
}, 6 );

/* ---------------------------------------------------- social share image
   Every post was shipping without an og:image, so a shared link rendered as
   a bare text row on every platform — the single biggest lever on whether a
   share gets clicked. Rank Math derives og:image from the featured image, so
   this only fills in when there is no featured image, and never competes
   with a tag Rank Math is already emitting. */
add_action( 'wp_head', function () {
	if ( is_404() || is_feed() ) { return; }
	// Rank Math derives og:image from the featured image, so stand back when
	// there is one. Everything else — archives, the posts page, singulars with
	// no thumbnail — was shipping no og:image at all.
	if ( is_singular() && has_post_thumbnail() ) { return; }

	$img = 'https://thedesigntools.site/wp-content/uploads/2026/08/og-default.png';
	echo '<meta property="og:image" content="' . esc_url( $img ) . '" />' . "\n";
	echo '<meta property="og:image:width" content="1200" />' . "\n";
	echo '<meta property="og:image:height" content="630" />' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $img ) . '" />' . "\n";
}, 5 );

/* ------------------------------------------------------- BreadcrumbList

   Nothing on the site emitted breadcrumb markup, so every result showed the
   bare URL. With it, Google can render the "Home › Tools › Figma" trail in
   the result instead, which is a visible click-through gain on 473 tool
   pages and every taxonomy archive at no content cost.

   Built from the real hierarchy rather than a plugin's guess, and skipped
   entirely on the front page, where a one-item trail says nothing.

   Shared with tdt_render_breadcrumb_nav() below, which puts the identical
   trail on the page itself for actual visitors — the schema described the
   hierarchy to Google alone for a while, with nothing on-page for a human
   landing on a deep tool page to orient by or click back up through. One
   function computing the trail keeps both from ever disagreeing. */
function tdt_get_breadcrumbs() {
	if ( is_front_page() || is_404() || is_search() ) { return array(); }

	$crumbs = array( array( 'name' => 'Home', 'url' => home_url( '/' ) ) );

	/* get_the_title() and a term's ->name come back with WordPress's own
	   HTML-entity escaping already applied (an "&" is literally the string
	   "&#038;") — correct for dropping straight into markup via the_title(),
	   but wrong here: the JSON-LD puts it in a JSON string value, and the
	   visible nav sets it via .textContent, neither of which decodes HTML
	   entities. Both rendered the raw "&#038;" on screen instead of "&".
	   wp_specialchars_decode() reverses exactly that escaping. */
	if ( is_singular( 'tool' ) ) {
		$crumbs[] = array( 'name' => 'All Tools', 'url' => home_url( '/tools/' ) );
		$crumbs[] = array( 'name' => wp_specialchars_decode( get_the_title(), ENT_QUOTES ), 'url' => get_permalink() );
	} elseif ( is_singular( 'post' ) ) {
		$blog     = (int) get_option( 'page_for_posts' );
		$crumbs[] = array( 'name' => 'Blog', 'url' => $blog ? get_permalink( $blog ) : home_url( '/blog/' ) );
		$crumbs[] = array( 'name' => wp_specialchars_decode( get_the_title(), ENT_QUOTES ), 'url' => get_permalink() );
	} elseif ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) || is_tax() ) {
		$term = get_queried_object();
		if ( ! $term || is_wp_error( $term ) ) { return array(); }
		$link     = get_term_link( $term );
		$crumbs[] = array( 'name' => 'All Tools', 'url' => home_url( '/tools/' ) );
		$crumbs[] = array( 'name' => wp_specialchars_decode( $term->name, ENT_QUOTES ), 'url' => is_wp_error( $link ) ? '' : $link );
	} elseif ( is_home() ) {
		$blog     = (int) get_option( 'page_for_posts' );
		$crumbs[] = array( 'name' => 'Blog', 'url' => $blog ? get_permalink( $blog ) : home_url( '/blog/' ) );
	} elseif ( is_page() ) {
		$crumbs[] = array( 'name' => wp_specialchars_decode( get_the_title(), ENT_QUOTES ), 'url' => get_permalink() );
	} else {
		return array();
	}

	return count( $crumbs ) >= 2 ? $crumbs : array();
}

add_action( 'wp_head', function () {
	$crumbs = tdt_get_breadcrumbs();
	if ( ! $crumbs ) { return; }

	$items = array();
	$pos   = 1;
	foreach ( $crumbs as $c ) {
		$item = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $c['name'] );
		if ( ! empty( $c['url'] ) ) { $item['item'] = $c['url']; }
		$items[] = $item;
	}

	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	) ) . '</script>' . "\n"; // phpcs:ignore
}, 7 );

/* ------------------------------------------------------- visible breadcrumb nav
   Same trail as the JSON-LD above, rendered as an actual, clickable nav
   element for the person reading the page. Inserted client-side, right
   before the H1: page templates vary too much across this site (Elementor
   tool pages, block-editor posts, taxonomy archive templates) for one
   server-side "before the content" hook to reliably land in the right
   spot on all of them, the same constraint the search-results heading fix
   ran into. The trail itself is still computed once, server-side, from the
   real page hierarchy — only its placement is client-side. */
add_action( 'wp_footer', function () {
	$crumbs = tdt_get_breadcrumbs();
	if ( ! $crumbs ) { return; }
	?>
<script id="tdt-breadcrumb-nav-js">
(function(){
  var crumbs = <?php echo wp_json_encode( $crumbs ); ?>;
  var h1 = document.querySelector('h1');
  if (!h1 || !h1.parentNode) { return; }
  var nav = document.createElement('nav');
  nav.className = 'tdt-breadcrumb';
  nav.setAttribute('aria-label', 'Breadcrumb');
  var ol = document.createElement('ol');
  crumbs.forEach(function(c, i){
    var li = document.createElement('li');
    if (i < crumbs.length - 1 && c.url) {
      var a = document.createElement('a');
      a.href = c.url;
      a.textContent = c.name;
      li.appendChild(a);
    } else {
      var span = document.createElement('span');
      span.setAttribute('aria-current', 'page');
      span.textContent = c.name;
      li.appendChild(span);
    }
    ol.appendChild(li);
  });
  nav.appendChild(ol);
  /* Matched to the H1's own alignment rather than hardcoded: most of the
     tool titles this sits above are centred (.tdt-tool-h1 and the theme's
     default page title both are), but the tool custom-post-type pages
     (e.g. /tools/figma/) are left-aligned. A left-aligned breadcrumb
     stacked above a centred headline read as two unrelated pieces of
     content rather than one unit — reported directly as looking wrong. */
  if (getComputedStyle(h1).textAlign === 'center') {
    nav.classList.add('tdt-breadcrumb--center');
  }
  h1.parentNode.insertBefore(nav, h1);
})();
</script>
	<?php
}, 99 );

/* ------------------------------------------------------------- FAQPage

   The About page renders the FAQ accordion but carried no FAQ markup, so the
   answers were invisible to search. Emitted only on pages that actually
   contain the shortcode, so it can never describe questions a visitor
   cannot see — which is what Google's structured-data guidelines require. */
add_action( 'wp_head', function () {
	if ( ! is_page() ) { return; }

	$post = get_post();
	if ( ! $post ) { return; }

	/* The FAQ reaches a page two ways and both must be detected, or the schema
	   silently never fires. /about/ is built in Elementor and renders the
	   accordion through the tdt_faq *widget*, so the questions live in the
	   _elementor_data JSON, not in post_content — checking only for the
	   shortcode matched nothing there. */
	$has_shortcode = has_shortcode( (string) $post->post_content, 'faq_section' );
	$has_widget    = false;
	$eldata        = get_post_meta( $post->ID, '_elementor_data', true );
	if ( is_string( $eldata ) && '' !== $eldata ) {
		$has_widget = ( false !== strpos( $eldata, '"widgetType":"tdt_faq"' ) );
	}
	if ( ! $has_shortcode && ! $has_widget ) { return; }

	$faqs = get_posts( array(
		'post_type'      => 'tdt_faq',
		'posts_per_page' => 50,
		'post_status'    => 'publish',
		'meta_key'       => 'faq_order',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	) );
	if ( ! $faqs ) { return; }

	$items = array();
	foreach ( $faqs as $faq ) {
		$answer = (string) get_post_meta( $faq->ID, 'faq_answer', true );
		if ( '' === trim( $answer ) ) { continue; }
		$items[] = array(
			'@type'          => 'Question',
			'name'           => get_the_title( $faq ),
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => wp_strip_all_tags( $answer ),
			),
		);
	}
	if ( ! $items ) { return; }

	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $items,
	) ) . '</script>' . "\n"; // phpcs:ignore
}, 8 );

/* --------------------------------------------------- FAQPage: tool pages

   The 499 tool pages had no FAQ of any kind, visible or in schema — the
   FAQPage hook above only fires on 'page', not the tool CPT. This one
   builds both the FAQ block on the page and this schema from the exact
   same tdt_tool_faq_items() call (defined in the UI snippet), so it is
   not possible for the schema to describe a question the page itself
   does not show — the same guarantee the hook above documents. Emitted
   only when that function actually returns something, which happens
   only for tools with real price/open-source/drawbacks/persona data. */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'tool' ) || ! function_exists( 'tdt_tool_faq_items' ) ) { return; }

	$faq_items = tdt_tool_faq_items( get_the_ID() );
	if ( ! $faq_items ) { return; }

	$items = array();
	foreach ( $faq_items as $f ) {
		$items[] = array(
			'@type'          => 'Question',
			'name'           => $f['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $f['a'],
			),
		);
	}

	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $items,
	) ) . '</script>' . "\n"; // phpcs:ignore
}, 8 );

/* --------------------------------------------------------- WebApplication

   The three interactive tools are applications, not articles, and Google's
   rich results treat them differently. Emitted only on pages that actually
   embed a tool, and only describing what is genuinely true of them: free,
   browser-based, no login. offers/price 0 is what makes the "Free" annotation
   eligible — but it is also simply accurate, so there is nothing to defend. */
add_action( 'wp_head', function () {
	if ( ! is_page() || ! function_exists( 'tdt_apps' ) ) { return; }

	$post = get_post();
	if ( ! $post || ! has_shortcode( (string) $post->post_content, 'tdt_app' ) ) { return; }

	$slug = '';
	foreach ( array_keys( tdt_apps() ) as $s ) {
		if ( false !== strpos( (string) $post->post_content, 'slug="' . $s . '"' ) ) {
			$slug = $s;
			break;
		}
	}
	if ( ! $slug ) { return; }

	$apps = tdt_apps();
	$app  = $apps[ $slug ];

	$schema = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'WebApplication',
		'name'                => get_the_title( $post ),
		'url'                 => get_permalink( $post ),
		'description'         => $app['desc'],
		'applicationCategory' => 'DesignApplication',
		'operatingSystem'     => 'Any',
		'browserRequirements' => 'Requires JavaScript',
		'isAccessibleForFree' => true,
		'offers'              => array(
			'@type'         => 'Offer',
			'price'         => '0',
			'priceCurrency' => 'USD',
		),
		'publisher'           => array(
			'@type' => 'Organization',
			'name'  => 'The Design Tools',
			'url'   => home_url( '/' ),
		),
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore
}, 8 );

/* ------------------------------------------- FAQPage for the tool pages

   The FAQPage emitter above reads the tdt_faq post type. The three tool pages
   carry their FAQ as plain h3/p pairs in page content instead, so this parses
   those into the same schema.

   Worth being straight about the payoff: since 2023 Google has restricted FAQ
   *rich results* to authoritative government and health sites, so this will
   almost certainly not draw an expanded snippet. It is still accurate
   structured data, and it is the form both Google and the AI crawlers parse
   most reliably when deciding what a page actually answers — which is the
   real reason it is here. */
add_action( 'wp_head', function () {
	if ( ! is_page() ) { return; }

	$post = get_post();
	if ( ! $post || false === strpos( (string) $post->post_content, '<!--tdt-seo-->' ) ) { return; }

	$html = (string) $post->post_content;
	$pos  = stripos( $html, 'Frequently asked questions' );
	if ( false === $pos ) { return; }

	$tail = substr( $html, $pos );

	/* Each FAQ is an <h3>question</h3> followed by one or more <p>answer</p>. */
	if ( ! preg_match_all( '#<h3[^>]*>(.*?)</h3>\s*((?:<p[^>]*>.*?</p>\s*)+)#is', $tail, $m, PREG_SET_ORDER ) ) {
		return;
	}

	$items = array();
	foreach ( $m as $pair ) {
		$q = trim( wp_strip_all_tags( $pair[1] ) );
		$a = trim( wp_strip_all_tags( $pair[2] ) );
		if ( '' === $q || '' === $a ) { continue; }
		$items[] = array(
			'@type'          => 'Question',
			'name'           => $q,
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ),
		);
	}
	if ( ! $items ) { return; }

	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $items,
	) ) . '</script>' . "\n"; // phpcs:ignore
}, 9 );

/* ------------------------------------------------------ title tag override */

add_filter( 'pre_get_document_title', function ( $title ) {
	/* This is the tag that actually ships, and it used to override everything
	   unconditionally — including a title typed into Rank Math by hand, which
	   is why the og:title and the <title> on the same post disagreed.

	   Rank Math filters this at priority 10, so by the time we run at 20 the
	   hand-written title is already sitting in $title. Posts all carry one
	   now, and they beat the computed "post title | The Design Tools Blog":
	   shorter, keyword-led, and inside the ~60 characters Google renders.
	   The computed path stays for the 473 generated tool pages and the
	   archives, which have no manual titles and never will. */
	if ( is_singular( 'post' ) || tdt_rm_has_manual( 'title' ) ) {
		if ( '' !== trim( (string) $title ) ) { return $title; }
	}
	$ours = tdt_seo_title();
	return $ours ? $ours : $title;
}, 20 );

/* --------------------------------------------- retired-listing redirects
   Affinity Photo and Affinity Publisher were merged into a single "Affinity"
   listing (Canva unified the three apps in Oct 2025); InVision shut down
   entirely on 31 Dec 2024. Rather than 404 anyone arriving via an old
   bookmark or a search engine that still has the page indexed, send them
   somewhere useful. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) { return; }
	$path = untrailingslashit( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) );
	$map  = array(
		'/tools/affinity-photo'      => '/tools/affinity/',
		'/tools/affinity-publisher'  => '/tools/affinity/',
		// InVision shut down; Figma is the tool that replaced it industry-wide.
		'/tools/invision'            => '/tools/figma/',
	);
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
} );

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );




/* ---------------------------------------------- canonical for archive views */
/* WordPress core's rel_canonical() only fires on singular views. That left the
   posts page and all 46 taxonomy archives with no canonical at all — indexable,
   in the sitemap, but with nothing telling Google which URL is authoritative.
   Any variant (tracking parameters, pagination) could then be treated as a
   separate page competing with the original.

   Scoped to non-singular views only, so core keeps ownership of everything it
   already handles and no page ends up with two canonical tags. */
add_action( 'wp_head', function () {
	if ( is_singular() || is_404() || is_search() || is_feed() ) { return; }

	/* The note above reasoned that core's rel_canonical() only fires on
	   singular views, so nothing else could double up. That was true of core
	   and false of Rank Math, which emits archive canonicals of its own — so
	   every taxonomy archive shipped two. Rank Math wins when present; this
	   stays as the fallback for a site without it. */
	if ( function_exists( 'tdt_rank_math_active' ) && tdt_rank_math_active() ) { return; }

	$url = '';
	if ( is_home() && ! is_front_page() ) {
		$pid = (int) get_option( 'page_for_posts' );
		$url = $pid ? get_permalink( $pid ) : home_url( '/' );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) { $url = get_term_link( $term ); }
	}
	if ( ! $url || is_wp_error( $url ) ) { return; }

	// Page 2+ of an archive is its own page and should point at itself, not at
	// page 1 — pointing them all at page 1 hides the deeper posts from indexing.
	$paged = (int) get_query_var( 'paged' );
	if ( $paged > 1 ) { $url = trailingslashit( $url ) . 'page/' . $paged . '/'; }

	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
}, 9 );



/* ------------------------------------------------------- heading hierarchy */
/* The three browser-tool pages render their app through a shortcode and start
   their prose at h2, so they shipped with no h1 at all — the strongest single
   on-page signal, absent from the three pages built to rank for high-intent
   queries. The text is the page title, so it stays editable in the admin. */
/* Priority 20, not 8. The three tool pages are Elementor pages: Elementor
   filters the_content at priority 9 and REPLACES it wholesale with what it
   renders from _elementor_data. Anything prepended before that is discarded,
   which is exactly what happened on the first attempt — the h1 was added and
   the page still shipped with none. Running last means prepending to the
   finished markup. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || ! in_the_loop() || ! is_main_query() ) { return $content; }

	$tools = array( 'color-palette-generator', 'color-contrast-checker', 'css-gradient-generator' );
	if ( ! is_page( $tools ) ) { return $content; }

	return '<h1 class="tdt-tool-h1">' . esc_html( get_the_title() ) . '</h1>' . $content;
}, 20 );

/* /alternatives/ carries an h1 in its content and gets a second from the
   theme's title block. Two h1s means neither is unambiguously the page
   subject; the content one becomes an h2 so the theme title stands alone.
   This one is not Elementor-built, so priority 8 is fine. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || ! in_the_loop() || ! is_main_query() ) { return $content; }
	if ( ! is_page( 'alternatives' ) ) { return $content; }
	return preg_replace( '#<h1(\s[^>]*)?>(.*?)</h1>#is', '<h2$1>$2</h2>', $content, 1 );
}, 8 );


/* ------------------------------------------------- sitemap cache invalidation
   Rank Math caches each sitemap in the database and does not always drop that
   cache when a page is created through the REST API rather than the editor.
   The symptom is silent and easy to miss: the page is live, indexable and
   linked, but absent from page-sitemap.xml, so Google finds it only by
   crawling. Two pages published today (/newsletter/ and the two tool pages)
   were missing for exactly this reason.

   Invalidating on save costs nothing — the sitemap regenerates on next
   request — and it removes a failure mode that otherwise needs someone to
   notice a URL missing from an XML file. */
add_action( 'save_post', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) { return; }
	if ( class_exists( '\\RankMath\\Sitemap\\Cache' ) ) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
}, 20 );
