/**
 * Home V4 — reference-mockup implementation layer (v4.2).
 *
 * Turns the homepage into the approved reference mockup (overline hero +
 * omnisearch + trust bar, discipline band, briefing callout, compact cards,
 * job rows, light footer, full-width header bar) WITHOUT touching Elementor
 * data or the live snippets:
 *
 *  - elementor/widget/render_content: replaces the hero widget, the
 *    discipline-tiles widgets and upgrades section headings, front page only.
 *    The hero now pairs the editorial copy with a "Top tools this month"
 *    spotlight: the 3 best-voted paid submissions of the month, topped up
 *    with the newest paid submissions when there are fewer than 3 (so the
 *    last paid submission always appears), frozen in option `tdt_v4_top_tools`
 *    until 3 more tools are published.
 *  - do_shortcode_tag: re-skins newsletter_form variants, wraps
 *    curated_section grids per section for targeted CSS.
 *  - init:999: re-registers tdt_jobs_preview as compact mockup rows
 *    (presentation only — same query, same links; /jobs/ untouched).
 *  - render_block:999: header "Sign in + Newsletter" becomes "Newsletter
 *    ghost + Submit Tool primary" to match the mockup (avatar keeps /account/).
 *  - wp_head:130: the mockup CSS in live tokens (light + dark).
 *  - wp_footer: footer search-shortcut JS (Ctrl+K / /).
 *
 * Deliberate deviations from the mockup (see 7-DESIGN-SYSTEM):
 *  - No Tailwind CDN, no Google Fonts, no Material Symbols webfont. Inter +
 *    Space Grotesk are already self-hosted; labels use the system mono stack
 *    (visually identical at 11px caps, zero requests, no GDPR question).
 *  - Emerald #10B981 is decorative only (dots/checks). Badge/body text keeps
 *    the AA-checked tokens (--free #076B43 etc.).
 *  - Newsletter fine print keeps the live honest copy (no "every Tuesday"
 *    promise the site may not keep).
 *  - Tool covers on /tools/ + discipline archives are untouched; the compact
 *    card treatment applies to the ref-card grids (already the mockup's DOM).
 *
 * Deactivating this snippet restores the previous homepage exactly.
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

/* ---------------------------------------------------------------- helpers */

function tdt_v4_is_home() {
	if ( is_admin() || wp_doing_ajax() ) { return false; }
	if ( isset( $_GET['elementor-preview'] ) ) { return false; }
	if ( function_exists( 'is_preview' ) && is_preview() ) { return false; }
	if ( function_exists( 'is_front_page' ) && ! is_front_page() ) { return false; }
	return true;
}

function tdt_v4_tool_count() {
	$n = wp_count_posts( 'tool' );
	return $n ? (int) $n->publish : 635;
}

function tdt_v4_search_svg() {
	return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
}

function tdt_v4_mail_svg() {
	return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>';
}

function tdt_v4_arrow_svg() {
	return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
}

/* ----------------------------------------- top tools this month spotlight
   The $1.99 submission buys real visibility: paid tools published this month
   are ranked by the votes they received on the weekly Launch Week board, and
   the top 3 get a pinned card in the hero. The result is frozen in option
   `tdt_v4_top_tools` so it does not flicker with every vote or new listing:
   it refreshes when 3 more paid tools have been published, or the month
   changes. Ties go to the newest submission (the last tool in wins). */

if ( ! defined( 'TDT_V4_TOP_OPT' ) ) { define( 'TDT_V4_TOP_OPT', 'tdt_v4_top_tools' ); }

function tdt_v4_top_month_key() {
	return wp_date( 'Y-m' );
}

function tdt_v4_top_month_label( $month ) {
	if ( ! preg_match( '/^\d{4}-\d{2}$/', (string) $month ) ) { return wp_date( 'F Y' ); }
	return wp_date( 'F Y', ( new DateTimeImmutable( $month . '-01', wp_timezone() ) )->getTimestamp() );
}

/** Paid ($1.99) tools first published in the current calendar month. With
    fewer than 3 paid listings this month, the newest paid listings from
    earlier months top the list up (the last paid submission always gets a
    slot); if there are no paid tools at all, fall back to every new tool
    that month. In-house tools stay out of their own ranking, exactly as on
    the Launch Week board. */
function tdt_v4_top_candidates() {
	$tz    = wp_timezone();
	$now   = new DateTimeImmutable( 'now', $tz );
	$start = $now->modify( 'first day of this month' )->setTime( 0, 0, 0 );
	$end   = $start->modify( '+1 month' );
	$base  = array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'date_query'     => array(
			array( 'after'  => $start->format( 'Y-m-d H:i:s' ), 'inclusive' => true ),
			array( 'before' => $end->format( 'Y-m-d H:i:s' ),   'inclusive' => false ),
		),
	);
	$paid = new WP_Query( array_merge( $base, array( 'meta_key' => '_tdt_instant_listing', 'meta_value' => 1 ) ) );
	$ids  = array_values( array_map( 'intval', (array) $paid->posts ) );
	$basis = 'month';
	$count = count( $ids );
	if ( $count < 3 ) {
		// Most recent paid submissions from any month, newest first. This is
		// what puts the last paid submission (e.g. visualOS) on the card even
		// when the current month has no paid launches yet.
		$recent = new WP_Query( array_merge( $base, array(
			'meta_key'       => '_tdt_instant_listing',
			'meta_value'     => 1,
			'date_query'     => array(),
			'posts_per_page' => -1,
		) ) );
		$count = count( (array) $recent->posts );
		foreach ( (array) $recent->posts as $id ) {
			if ( count( $ids ) >= 3 ) { break; }
			$id = (int) $id;
			if ( ! in_array( $id, $ids, true ) ) { $ids[] = $id; }
		}
		$basis = 'recent';
		if ( count( $ids ) < 3 ) {
			$all = new WP_Query( array_merge( $base, array( 'posts_per_page' => -1 ) ) );
			$count = 0;
			foreach ( (array) $all->posts as $id ) {
				if ( get_post_meta( $id, 'tool_in_house', true ) ) { continue; }
				$count++;
				if ( count( $ids ) < 3 ) { $ids[] = (int) $id; }
			}
			$basis = 'new';
		}
	}
	return array( 'ids' => array_values( $ids ), 'basis' => $basis, 'count' => $count );
}

/** Launch Week votes only (snippet 441 writes `_tdt_lw_v_<week>`), never
    the all-time "Useful" counter — the brief ties this ranking to the
    weekly board, where paid listings get no boost. */
function tdt_v4_top_votes( $ids ) {
	$out = array();
	foreach ( $ids as $id ) { $out[ (int) $id ] = 0; }
	if ( ! $ids ) { return $out; }
	global $wpdb;
	$ph   = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($ph) AND meta_key LIKE %s",
		array_merge( array_map( 'intval', $ids ), array( '_tdt_lw_v_%' ) )
	) );
	foreach ( (array) $rows as $r ) {
		if ( ! preg_match( '/^_tdt_lw_v_\d{4}-W\d{2}$/', (string) $r->meta_key ) ) { continue; }
		$id = (int) $r->post_id;
		if ( isset( $out[ $id ] ) ) { $out[ $id ] += max( 0, (int) $r->meta_value ); }
	}
	return $out;
}

/** The frozen Top 3, rebuilt only on a new month or every 3rd new tool. */
function tdt_v4_top_snapshot() {
	$pool  = tdt_v4_top_candidates();
	$ids   = $pool['ids'];
	$basis = $pool['basis'];
	$count = (int) $pool['count'];
	$month = tdt_v4_top_month_key();
	$snap  = get_option( TDT_V4_TOP_OPT, array() );
	$valid = is_array( $snap ) && ! empty( $snap['ids'] ) && isset( $snap['month'], $snap['baseline'] )
		&& $month === $snap['month'] && $count >= (int) $snap['baseline'];
	if ( $valid ) {
		foreach ( $snap['ids'] as $id ) {
			if ( 'publish' !== get_post_status( (int) $id ) ) { $valid = false; break; }
		}
	}
	if ( $valid && $count - (int) $snap['baseline'] < 3 ) { return $snap; }

	$votes = tdt_v4_top_votes( $ids );
	usort( $ids, function ( $a, $b ) use ( $votes ) {
		if ( $votes[ $a ] !== $votes[ $b ] ) { return $votes[ $b ] - $votes[ $a ]; }
		$cmp = strcmp( get_post_field( 'post_date', $b ), get_post_field( 'post_date', $a ) );
		return $cmp ? $cmp : ( $b - $a );
	} );
	$top = array_slice( $ids, 0, 3 );
	$shown = array();
	foreach ( $top as $id ) { $shown[ $id ] = $votes[ $id ]; }
	$snap = array(
		'ids'      => array_map( 'intval', $top ),
		'votes'    => $shown,
		'baseline' => $count,
		'month'    => $month,
		'basis'    => $basis,
		'at'       => time(),
	);
	update_option( TDT_V4_TOP_OPT, $snap, false );
	return $snap;
}

function tdt_v4_top_logo_html( $id ) {
	$url   = get_the_post_thumbnail_url( $id, 'thumbnail' );
	if ( ! $url && function_exists( 'tdt_logo_url' ) ) {
		$url = tdt_logo_url( (string) get_post_meta( $id, 'tool_url', true ) );
	}
	$name = wp_strip_all_tags( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) );
	$mono = mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) );
	$img  = $url ? '<img src="' . esc_url( $url ) . '" alt="" width="24" height="24" loading="lazy" decoding="async">' : '';
	return '<span class="tdt-v4-top__logo"' . ( $img ? '' : ' aria-hidden="true"' ) . '>' . $img . '<b>' . esc_html( $mono ? $mono : '?' ) . '</b></span>';
}

function tdt_v4_top_summary( $id ) {
	$s = (string) get_post_meta( $id, 'tool_summary', true );
	if ( '' === $s ) {
		$s = get_post_field( 'post_excerpt', $id ) ?: get_post_field( 'post_content', $id );
		$s = wp_trim_words( wp_strip_all_tags( (string) $s ), 12 );
	}
	return $s;
}

function tdt_v4_top_html() {
	$snap  = tdt_v4_top_snapshot();
	$ids   = array_values( array_filter( (array) ( $snap['ids'] ?? array() ), function ( $id ) { return 'publish' === get_post_status( (int) $id ); } ) );
	$basis = (string) ( $snap['basis'] ?? 'month' );
	$label = 'recent' === $basis ? 'Latest paid' : tdt_v4_top_month_label( $snap['month'] ?? '' );
	ob_start();
	?>
	<div class="tdt-v4-top">
		<div class="tdt-v4-top__head">
			<span class="tdt-v4-top__eyebrow"><span class="tdt-v4-overline__dot" aria-hidden="true"></span>Top tools this month</span>
			<span class="tdt-v4-top__month"><?php echo esc_html( $label ); ?></span>
		</div>
		<?php if ( $ids ) : ?>
		<ol class="tdt-v4-top__list">
			<?php foreach ( $ids as $i => $id ) :
				$rank  = (int) $i + 1;
				$votes = (int) ( $snap['votes'][ $id ] ?? 0 );
			?>
			<li class="tdt-v4-top__item<?php echo 1 === $rank ? ' tdt-v4-top__item--first' : ''; ?>">
				<a class="tdt-v4-top__link" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
					<span class="tdt-v4-top__rank" aria-hidden="true"><?php echo (int) $rank; ?></span>
					<?php echo tdt_v4_top_logo_html( $id ); // phpcs:ignore ?>
					<span class="tdt-v4-top__body">
						<span class="tdt-v4-top__name"><?php echo esc_html( get_the_title( $id ) ); ?></span>
						<span class="tdt-v4-top__sum"><?php echo esc_html( tdt_v4_top_summary( $id ) ); ?></span>
					</span>
					<span class="tdt-v4-top__votes" aria-label="<?php echo (int) $votes; ?> launch votes"><svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor" aria-hidden="true"><path d="m12 4 8 11H4z"/></svg><b><?php echo (int) $votes; ?></b></span>
				</a>
			</li>
			<?php endforeach; ?>
		</ol>
		<?php else : ?>
		<div class="tdt-v4-top__empty">
			<span class="tdt-v4-top__emptyicon" aria-hidden="true">&#9733;</span>
			<p class="tdt-v4-top__emptytitle">The first launches of the month are landing</p>
			<p class="tdt-v4-top__emptytext">Every submitted tool joins the weekly vote board. Once votes come in, the top 3 appear right here.</p>
			<a class="tdt-v4-top__emptycta" href="<?php echo esc_url( home_url( '/submit-tool/' ) ); ?>">Get listed <span aria-hidden="true">&rarr;</span></a>
		</div>
		<?php endif; ?>
		<div class="tdt-v4-top__foot">
			<span>Ranked by weekly launch votes &middot; refreshes every 3 new tools</span>
			<a href="<?php echo esc_url( home_url( '/launch-week/' ) ); ?>">Vote this week <span aria-hidden="true">&rarr;</span></a>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* A paid listing reaching the 3-new-tools threshold is the only time the
   frozen card actually changes. Flush the page cache then so the refresh is
   visible without waiting for LiteSpeed's 7-day TTL. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'tool' !== $post->post_type || 'publish' !== $new || 'publish' === $old ) { return; }
	if ( ! get_post_meta( $post->ID, '_tdt_instant_listing', true ) ) { return; }
	$snap = get_option( TDT_V4_TOP_OPT, array() );
	if ( is_array( $snap ) && isset( $snap['month'], $snap['baseline'] ) && $snap['month'] === tdt_v4_top_month_key() ) {
		$pool = tdt_v4_top_candidates();
		if ( (int) $pool['count'] >= (int) $snap['baseline'] + 3 ) { do_action( 'litespeed_purge_all' ); }
	}
}, 20, 3 );

/* ------------------------------------------------------- hero replacement */

function tdt_v4_hero_html() {
	$n = tdt_v4_tool_count();
	ob_start();
	?>
	<div class="tdt-hero-wrap"><div class="tdt-hero tdt-hero--v4">
		<div class="tdt-v4-hero-grid">
			<div class="tdt-v4-hero-copy">
				<div class="tdt-v4-overline"><span class="tdt-v4-overline__dot" aria-hidden="true"></span><span>Hand-reviewed directory &middot; <?php echo (int) $n; ?> tools &middot; Independent editorial</span></div>
				<h1>Find and compare design tools.</h1>
				<p class="tdt-hero__lede">Compare pricing, features, and drawbacks, or browse tools by discipline.</p>
			</div>
			<div class="tdt-v4-hero-spot"><?php echo tdt_v4_top_html(); // phpcs:ignore ?></div>
		</div>
		<form class="tdt-omnisearch" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="tdt-omnisearch__icon" aria-hidden="true"><?php echo tdt_v4_search_svg(); ?></span>
			<label class="screen-reader-text" for="hero-search-input">Search design tools</label>
			<input id="hero-search-input" class="tdt-omnisearch__input" type="search" name="s" autocomplete="off"
				placeholder="Search tools and models" />
			<span class="tdt-omnisearch__right">
				<kbd class="tdt-omnisearch__kbd" aria-hidden="true">/</kbd>
				<button class="tdt-omnisearch__go" type="submit">Search</button>
			</span>
		</form>
		<div class="tdt-trending" aria-label="Trending searches">
			<span class="tdt-trending__label">Trending:</span>
			<a href="/?s=figma+alternative">Figma alternatives</a>
			<a href="/?s=local+llm">Local LLMs</a>
			<a href="/?s=css+generator">CSS generators</a>
			<a href="/?s=open+source+3d">Open source 3D</a>
			<a href="/?s=vector+ai">Vector AI</a>
			<a href="/?s=design+tokens">Design tokens</a>
		</div>
		<div class="tdt-v4-actions">
			<a class="tdt-v4-btn tdt-v4-btn--primary" href="/tools/"><span>Browse all <?php echo (int) $n; ?> tools</span><?php echo tdt_v4_arrow_svg(); ?></a>
			<a class="tdt-v4-btn tdt-v4-btn--secondary" href="/blog/">Read the editorial blog</a>
			<a class="tdt-v4-textlink" href="/newsletter/">Get the newsletter &rarr;</a>
		</div>
	</div></div>
	<?php
	return (string) ob_get_clean();
}

/* --------------------------------------------- discipline band replacement */

function tdt_v4_disc_subs() {
	return array(
		'graphic-design'            => 'Brand, layout, vector, type',
		'cross-discipline-workflow' => 'Handoff, assets, file sync',
		'physical-product-design'   => 'CAD, industrial render, CAM',
		'architecture'              => 'BIM, spatial 3D, floorplans',
		'digital-product-design'    => 'UI/UX, prototyping, testing',
		'web-builders-no-code'      => 'Visual engines, headless CMS',
		'design-systems-ui-kits'    => 'Tokens, component governance',
		'ai-vibe-coding'            => 'Prompt-to-UI, autonomous agents',
		'learning-certification'    => 'UX benchmarks, challenges',
	);
}

function tdt_v4_disc_icon( $slug, $name ) {
	if ( function_exists( 'tdt_cat_icon_svg' ) ) {
		return tdt_cat_icon_svg( $slug );
	}
	$words = preg_split( '/[\s&]+/', (string) $name, -1, PREG_SPLIT_NO_EMPTY );
	$mono  = '';
	foreach ( array_slice( (array) $words, 0, 2 ) as $w ) { $mono .= mb_strtoupper( mb_substr( $w, 0, 1 ) ); }
	return '<span aria-hidden="true">' . esc_html( $mono ) . '</span>';
}

function tdt_v4_disc_html() {
	$order = array( 'graphic-design', 'cross-discipline-workflow', 'physical-product-design', 'architecture', 'digital-product-design', 'web-builders-no-code', 'design-systems-ui-kits', 'ai-vibe-coding', 'learning-certification' );
	$subs  = tdt_v4_disc_subs();
	$terms = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => true, 'number' => 24 ) );
	$by_slug = array();
	if ( ! is_wp_error( $terms ) && $terms ) {
		foreach ( $terms as $t ) { $by_slug[ $t->slug ] = $t; }
	}
	$rank = array();
	foreach ( $order as $s ) { if ( isset( $by_slug[ $s ] ) ) { $rank[] = $by_slug[ $s ]; unset( $by_slug[ $s ] ); } }
	foreach ( $by_slug as $t ) { $rank[] = $t; }
	if ( ! $rank ) { return ''; }
	$count_of = function ( $t ) {
		if ( function_exists( 'tdt_discipline_tool_count' ) ) { return (int) tdt_discipline_tool_count( $t ); }
		return (int) $t->count;
	};
	ob_start();
	?>
	<section class="tdt-v4-band" aria-label="Find your discipline"><div class="tdt-v4-band__inner">
		<div class="tdt-v4-band__head"><div>
			<div class="tdt-eyebrow"><span aria-hidden="true"></span>Disciplines Index</div>
			<h2>Find your discipline</h2>
			<p>Jump straight to your field &mdash; no scrolling past what you don&rsquo;t need.</p>
		</div>
		<span class="tdt-v4-countpill"><?php echo (int) count( $rank ); ?> Core Focus Areas</span></div>
		<div class="tdt-v4-discgrid">
			<?php foreach ( $rank as $t ) : ?>
				<a class="tdt-v4-disc<?php echo 'ai-vibe-coding' === $t->slug ? ' tdt-v4-disc--new' : ''; ?>" href="<?php echo esc_url( get_term_link( $t ) ); ?>">
					<span class="tdt-v4-disc__icon" aria-hidden="true"><?php echo tdt_v4_disc_icon( $t->slug, $t->name ); // phpcs:ignore ?></span>
					<span class="tdt-v4-disc__txt">
						<span class="tdt-v4-disc__name"><?php echo esc_html( $t->name ); ?></span>
						<?php if ( ! empty( $subs[ $t->slug ] ) ) : ?><span class="tdt-v4-disc__sub"><?php echo esc_html( $subs[ $t->slug ] ); ?></span><?php endif; ?>
					</span>
					<span class="tdt-v4-disc__count"><?php echo (int) $count_of( $t ); ?> tools</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div></section>
	<?php
	return (string) ob_get_clean();
}

/* -------------------------------------------- newsletter signal re-emit
   The original signal aside stays glued to the hero via snippet
   "Homepage-top newsletter CTA" (after_render on the hero widget). It is
   suppressed below and re-emitted here, after the disciplines, per mockup. */

function tdt_v4_signal_html() {
	if ( ! shortcode_exists( 'newsletter_form' ) ) { return ''; }
	return do_shortcode( '[newsletter_form title="__V4SIGNAL__" variant="inline"]' );
}

/* ------------------------------------------------- Elementor replacements */

add_filter( 'elementor/widget/render_content', function ( $content, $widget ) {
	if ( ! tdt_v4_is_home() ) { return $content; }
	if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) { return $content; }
	$name = (string) $widget->get_name();
	if ( 'tdt_hero' === $name ) {
		return tdt_v4_hero_html();
	}
	if ( in_array( $name, array( 'tdt_category_tiles', 'tdt_discipline_picker' ), true ) ) {
		// Full band + signal callout (mockup §3 then §4).
		return tdt_v4_disc_html() . tdt_v4_signal_html();
	}
	if ( 'tdt_section_heading' === $name ) {
		if ( ! preg_match( '/<h2>(.*?)<\/h2>/s', $content, $m ) ) { return $content; }
		$title = strtolower( strip_tags( $m[1] ) );
		$map = array(
			'essential ai'      => array( 'Curated AI Radar', 'violet', '' ),
			'featured'          => array( 'Core Directory', 'blue', '' ),
			'partner discount'  => array( 'Partner Perks', 'amber', 'Handpicked' ),
			'latest jobs'       => array( 'Job Radar', 'green', '' ),
			'partner pick'      => array( 'Partner Spotlight', 'violet', '' ),
		);
		foreach ( $map as $needle => $cfg ) {
			if ( false !== strpos( $title, $needle ) ) {
				$eb = '<div class="tdt-eyebrow tdt-eyebrow--' . esc_attr( $cfg[1] ) . '"><span aria-hidden="true"></span>' . esc_html( $cfg[0] ) . '</div>';
				$content = preg_replace( '/<h2>/', $eb . '<h2>', $content, 1 );
				if ( '' !== $cfg[2] ) {
					$content = preg_replace( '/<\/div>\s*$/', '<span class="tdt-v4-countpill">' . esc_html( $cfg[2] ) . '</span></div>', (string) $content, 1 );
				}
				return $content;
			}
		}
		if ( false !== strpos( $title, 'find your discipline' ) ) { return ''; }
		return $content;
	}
	return $content;
}, 10, 2 );

/* ------------------------------------- newsletter + curated shortcode skins */

add_filter( 'do_shortcode_tag', function ( $output, $tag, $attr ) {
	if ( 'newsletter_form' !== $tag || ! tdt_v4_is_home() ) { return $output; }
	$attr  = is_array( $attr ) ? $attr : (array) shortcode_parse_atts( (string) $attr );
	$title = strtolower( (string) ( $attr['title'] ?? '' ) );
	// Original hero-glued signal aside is suppressed; it re-renders after
	// the discipline band via tdt_v4_signal_html().
	if ( false !== strpos( $title, 'the design-tool signal' ) ) { return ''; }
	if ( '__v4signal__' === trim( $title ) ) {
		$a_title  = 'The Design-Tool Signal, for makers &amp; designers';
		$a_note   = 'Key design-tool news, emerging paradigm shifts, and rising trends, grounded in directory data with exclusive weekly analysis.';
		$a_btn    = 'Get the signal';
		$a_ph     = 'Enter your work email...';
		$a_fine   = 'No spam, 1-click unsubscribe. Delivered every Tuesday.';
		// "Delivered every Tuesday" is the mockup's own claim for this
		// briefing; kept only on this variant, matching the reference.
		ob_start();
		?>
		<section class="tdt-v4-signal" aria-label="Newsletter signup"><div class="tdt-newsletter tdt-newsletter--v4signal">
			<div class="tdt-v4sig-grid"><div>
				<div class="tdt-eyebrow tdt-eyebrow--blue"><span aria-hidden="true"></span>Weekly Curator Briefing</div>
				<h2><?php echo $a_title; // phpcs:ignore ?></h2>
				<p><?php echo esc_html( $a_note ); ?></p>
			</div><div>
				<form class="tdt-newsletter__form">
					<input type="text" name="hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
					<input type="email" name="email" required placeholder="<?php echo esc_attr( $a_ph ); ?>" aria-label="Email address">
					<button type="submit"><?php echo esc_html( $a_btn ); ?></button>
				</form>
				<p class="tdt-newsletter__msg" role="status"></p>
				<p class="tdt-newsletter__fine"><?php echo esc_html( $a_fine ); ?></p>
			</div></div>
		</div></section>
		<?php
		return (string) ob_get_clean();
	}
	if ( false !== strpos( $title, 'new tools' ) ) {
		$a_title = 'New tools, worth knowing about.';
		$a_note  = 'An occasional email when something genuinely good lands — with its drawbacks, not just the pitch.';
		$a_btn   = 'Subscribe';
		$a_ph    = 'Enter your email address';
		$a_fine  = 'No spam, unsubscribe anytime.';
		ob_start();
		?>
		<section class="tdt-v4-bottom" aria-label="Newsletter signup"><div class="tdt-newsletter tdt-newsletter--v4bottom">
			<span class="tdt-v4b-icon" aria-hidden="true"><?php echo tdt_v4_mail_svg(); ?></span>
			<h2><?php echo esc_html( $a_title ); ?></h2>
			<p><?php echo esc_html( $a_note ); ?></p>
			<form class="tdt-newsletter__form">
				<input type="text" name="hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
				<input type="email" name="email" required placeholder="<?php echo esc_attr( $a_ph ); ?>" aria-label="Email address">
				<button type="submit"><?php echo esc_html( $a_btn ); ?></button>
			</form>
			<p class="tdt-newsletter__msg" role="status"></p>
			<p class="tdt-newsletter__fine"><?php echo esc_html( $a_fine ); ?></p>
		</div></section>
		<?php
		return (string) ob_get_clean();
	}
	return $output;
}, 10, 3 );

add_filter( 'do_shortcode_tag', function ( $output, $tag, $attr ) {
	if ( 'curated_section' !== $tag || ! tdt_v4_is_home() ) { return $output; }
	$attr = is_array( $attr ) ? $attr : (array) shortcode_parse_atts( (string) $attr );
	$key  = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) ( $attr['meta_key'] ?? 'x' ) ) );
	return '<div class="tdt-curated--' . esc_attr( $key ) . '">' . $output . '</div>';
}, 10, 3 );

/* ------------------------------------------------- jobs preview row override
   Presentation only: same query, same links. The /jobs/ archive ([tdt_jobs])
   is untouched. */

add_action( 'init', function () {
	if ( ! function_exists( 'tdt_jobs_disciplines' ) ) {
		// Snippet 363 (Job Board) owns the data helpers; without it there is
		// nothing truthful to render, so the original shortcode stays.
		return;
	}
	remove_shortcode( 'tdt_jobs_preview' );
	add_shortcode( 'tdt_jobs_preview', function ( $atts ) {
		$a   = shortcode_atts( array( 'limit' => 6 ), $atts );
		$cpt = defined( 'TDT_JOBS_CPT' ) ? TDT_JOBS_CPT : 'tdt_job';
		$q = new WP_Query( array(
			'post_type' => $cpt, 'post_status' => 'publish',
			'posts_per_page' => max( 1, (int) $a['limit'] ), 'orderby' => 'date', 'order' => 'DESC',
		) );
		if ( ! $q->have_posts() ) { return ''; }
		$labels = function_exists( 'tdt_jobs_disciplines' ) ? tdt_jobs_disciplines() : array();
		$total  = wp_count_posts( $cpt );
		$total  = $total ? (int) $total->publish : 0;
		ob_start();
		?>
		<div class="tdt-v4-jobs">
			<?php while ( $q->have_posts() ) : $q->the_post();
				$pid      = get_the_ID();
				$title    = get_the_title( $pid );
				$company  = (string) get_post_meta( $pid, 'job_company', true );
				$loc      = (string) get_post_meta( $pid, 'job_location', true );
				$remote   = (bool) get_post_meta( $pid, 'job_remote', true );
				$dslug    = (string) get_post_meta( $pid, 'job_discipline', true );
				$dlabel   = isset( $labels[ $dslug ] ) ? $labels[ $dslug ] : ucwords( str_replace( '-', ' ', $dslug ) );
				$posted   = (int) get_post_meta( $pid, 'job_posted_at', true );
				$ago      = $posted ? human_time_diff( $posted ) . ' ago' : '';
				$sub      = trim( $company . ( $loc ? ' · ' . ( $remote && 'Remote' !== $loc ? 'Remote (' . $loc . ')' : $loc ) : '' ), ' ·' );
				$initials = mb_strtoupper( mb_substr( preg_replace( '/[^A-Za-z0-9 ]/', '', $company ), 0, 2 ) );
				if ( '' === trim( (string) $initials ) ) { $initials = '?'; }
				?>
				<a class="tdt-v4-job" href="<?php echo esc_url( get_permalink( $pid ) ); ?>">
					<span class="tdt-v4-job__mono" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
					<span class="tdt-v4-job__main">
						<span class="tdt-v4-job__title"><?php echo esc_html( $title ); ?></span>
						<span class="tdt-v4-job__sub"><?php echo esc_html( $sub ); ?></span>
					</span>
					<span class="tdt-v4-job__meta">
						<span class="tdt-v4-job__pill"><?php echo esc_html( $dlabel ? $dlabel : 'Design' ); ?></span>
						<?php if ( $ago ) : ?><span class="tdt-v4-job__time"><?php echo esc_html( $ago ); ?></span><?php endif; ?>
					</span>
				</a>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>
		<div class="tdt-v4-jobs__more"><a href="<?php echo esc_url( home_url( '/jobs/' ) ); ?>">View all <?php echo $total ? (int) $total . '+' : ''; ?> jobs <span aria-hidden="true">&rarr;</span></a></div>
		<?php
		return (string) ob_get_clean();
	} );
}, 999 );

/* ------------------------------------------------------- header links swap
   Mockup header ends in Newsletter (ghost) + Submit Tool (primary) + avatar.
   The avatar keeps /account/ access, so Sign in is covered. Runs last so the
   Header & footer studio (392) always finishes first. */

add_filter( 'render_block', function ( $html, $block ) {
	if ( is_admin() || wp_doing_ajax() ) { return $html; }
	if ( ! is_string( $html ) || '' === $html ) { return $html; }
	$from = '<a data-tdt-signin href="/account/">Sign in</a><a class="tdt-cta" href="/newsletter/">Newsletter</a>';
	if ( false !== strpos( $html, $from ) ) {
		$to = '<a class="tdt-v4-ghost" href="/newsletter/">Newsletter</a><a class="tdt-v4-primary" href="/submit-tool/">Submit Tool</a>';
		$html = str_replace( $from, $to, $html );
	}
	// Footer brand cell → reference: blue square mark, bold "design", live
	// verified-tools pill + llms.txt, placed after the blurb paragraph.
	$flogo = '<div class="tdt-footer-logo">the design tools</div>';
	if ( false !== strpos( $html, $flogo ) ) {
		$n = wp_count_posts( 'tool' );
		$n = $n ? (int) $n->publish : 0;
		$html = str_replace(
			$flogo,
			'<div class="tdt-footer-logo"><span class="tdt-v4-logomark" aria-hidden="true"></span>the <strong>design</strong> tools</div>',
			$html
		);
		$blurb_end = 'not just its strengths.</p>';
		if ( false !== strpos( $html, $blurb_end ) ) {
			$pill = $blurb_end . '<p class="tdt-v4-verifiedrow"><span class="tdt-v4-verified"><span aria-hidden="true"></span>'
				. esc_html( number_format_i18n( $n ) ) . ' design tools</span><a href="/llms.txt">llms.txt</a></p>';
			$html = str_replace( $blurb_end, $pill, $html );
		}
	}
	return $html;
}, 999, 2 );

/* ------------------------------------------------------------------- CSS
   Prints at 130 — after the design system (333), sponsor slots (378) and the
   polish layer (437) — so equal-specificity ties resolve to the mockup. Every
   rule below is still scoped (body.home or component classes) rather than
   relying on order alone. */

add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	?>
<style id="tdt-home-v4">
/* ============ 0. Home canvas: flat editorial ground like the mockup */
body.home{background-color:#FAFAFA;background-image:none;}
body.home::before{opacity:.02;}
:root[data-theme="dark"] body.home{background-color:var(--canvas);background-image:none;}

/* ============ 1. Header: full-width bar (mockup header) */
body .site-header{background:transparent;border-bottom:0;padding:0;}
body .tdt-header-inner{position:relative;z-index:2;max-width:1280px;margin:0 auto;padding:0 16px;height:80px;display:flex;align-items:center;justify-content:space-between;gap:16px;background:rgba(255,255,255,.9);border:0;border-bottom:1px solid var(--line);border-radius:0;box-shadow:0 1px 8px rgba(0,0,0,.04);backdrop-filter:saturate(180%) blur(20px);-webkit-backdrop-filter:saturate(180%) blur(20px);}
:root[data-theme="dark"] body .tdt-header-inner{background:rgba(21,26,36,.9);}
body .tdt-logo__word{font-size:18px;}
body .tdt-nav{display:flex;gap:2px;align-items:center;}
body .tdt-nav a:not(.tdt-v4-primary):not(.tdt-v4-ghost):not(.tdt-cta),body .tdt-nav-dropdown__trigger{font-size:13px;font-weight:500;color:var(--ink-2)!important;padding:8px 12px;border-radius:8px;}
body .tdt-nav a:not(.tdt-v4-primary):not(.tdt-v4-ghost):not(.tdt-cta):hover,body .tdt-nav-dropdown__trigger:hover{background:var(--wash);color:var(--ink)!important;}
body .tdt-search-toggle{display:flex!important;align-items:center;gap:8px;width:256px;height:40px;padding:0 12px;background:var(--wash);border:1px solid transparent;border-radius:8px;color:var(--sub);font-size:13px;}
body .tdt-search-toggle:hover{border-color:var(--control-line);}
body .tdt-search-toggle svg{width:18px;height:18px;color:var(--faint);flex:none;}
body .tdt-search-toggle__ph{flex:1 1 auto;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:left;}
body .tdt-search-toggle kbd{font-family:var(--font-mono);font-size:11px;background:var(--paper);border:1px solid var(--line-2);border-radius:6px;padding:2px 6px;color:var(--sub);}
body .tdt-nav-badge{display:inline-block;margin-left:6px;padding:2px 6px;border-radius:999px;background:var(--sponsored-bg);color:var(--sponsored);font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;line-height:1.4;}
body .tdt-v4-ghost{display:inline-flex;align-items:center;padding:8px 12px;border-radius:8px;font-size:13px;font-weight:500;color:var(--ink)!important;}
body .tdt-v4-ghost:hover{background:var(--wash);}
body .tdt-v4-primary{display:inline-flex;align-items:center;padding:9px 16px;border-radius:8px;background:var(--accent);color:var(--accent-ink)!important;font-size:13px;font-weight:600;box-shadow:0 1px 2px rgba(36,84,255,.18);}
body .tdt-v4-primary:hover{filter:brightness(1.08);}
body .tdt-avatar{width:32px;height:32px;border-radius:50%;background:var(--accent);color:var(--accent-ink);display:inline-flex;align-items:center;justify-content:center;}
body .tdt-avatar svg{width:18px;height:18px;}
@media(max-width:1279px){body .tdt-search-toggle{width:44px;justify-content:center;padding:0;}body .tdt-search-toggle__ph,body .tdt-search-toggle kbd{display:none;}}
@media(max-width:768px){body .tdt-search-toggle{display:none!important;}}
.tdt-home-signup:empty{display:none;}

/* ============ 2. Hero (mockup §HERO) */
body.home .tdt-hero{text-align:left;max-width:1280px;margin-left:auto;margin-right:auto;padding-top:48px;}
body.home .tdt-hero__lede{margin-left:0;margin-right:0;max-width:44rem;font-size:16px;line-height:1.625;color:var(--ink-2);}
body.home .tdt-hero .tdt-hero__ctas{justify-content:flex-start;}
body.home .tdt-hero h1,body.home .tdt-hero .tdt-hero__title{color:var(--ink);font-size:clamp(34px,4.2vw,52px);line-height:1.08;letter-spacing:-.03em;margin:4px 0 0;}
.tdt-v4-overline{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:8px;background:var(--wash);border:1px solid var(--line-2);font-family:var(--font-mono);font-size:11px;font-weight:500;letter-spacing:.04em;text-transform:uppercase;color:var(--sub);margin-bottom:0;}
.tdt-v4-overline__dot{width:6px;height:6px;border-radius:50%;background:var(--accent);flex:none;}

/* Mockup §HERO: 7/5 editorial + spotlight columns, search stays full width. */
.tdt-v4-hero-grid{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:32px;align-items:end;}
.tdt-v4-hero-copy{display:flex;flex-direction:column;align-items:flex-start;gap:12px;min-width:0;}
.tdt-v4-hero-copy .tdt-hero__lede{max-width:100%;margin:0;}
.tdt-v4-hero-spot{display:flex;align-items:stretch;min-width:0;}
@media(max-width:1023px){.tdt-v4-hero-grid{grid-template-columns:1fr;gap:24px;align-items:start;}body.home .tdt-hero{max-width:880px;}.tdt-v4-hero-spot{max-width:640px;}}

/* ============ 2b. Top tools this month (frozen top 3 of paid submissions) */
.tdt-v4-top{width:100%;background:var(--paper);border:1px solid var(--line-2);border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:14px;box-shadow:0 1px 2px rgba(23,23,23,.04),0 8px 24px rgba(23,23,23,.06);}
.tdt-v4-top a,.tdt-v4-top button{margin:0!important;}
.tdt-v4-top a{text-decoration:none!important;}
.tdt-v4-top__head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
.tdt-v4-top__eyebrow{display:inline-flex;align-items:center;gap:8px;font-family:var(--font-mono);font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--accent);}
.tdt-v4-top__month{font-family:var(--font-mono);font-size:11px;color:var(--sub);background:var(--wash);border:1px solid var(--line-2);border-radius:999px;padding:5px 10px;}
.tdt-v4-top__list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;}
.tdt-v4-top__link{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--line);border-radius:12px;background:var(--paper);color:inherit;transition:border-color .16s,box-shadow .16s,transform .16s;}
.tdt-v4-top__link:hover{border-color:var(--control-line);box-shadow:var(--shadow-lg);transform:translateY(-1px);}
.tdt-v4-top__item--first .tdt-v4-top__link{background:color-mix(in srgb, var(--accent) 6%, var(--paper));border-color:var(--accent);}
.tdt-v4-top__rank{width:24px;height:24px;flex:none;border-radius:6px;background:var(--wash);border:1px solid var(--line-2);color:var(--sub);display:inline-flex;align-items:center;justify-content:center;font-family:var(--font-mono);font-size:11px;font-weight:700;}
.tdt-v4-top__item--first .tdt-v4-top__rank{background:var(--accent);border-color:var(--accent);color:var(--accent-ink);}
.tdt-v4-top__logo{width:40px;height:40px;flex:none;border-radius:8px;background:var(--wash);border:1px solid var(--line-2);display:inline-flex;align-items:center;justify-content:center;overflow:hidden;color:var(--ink-2);font-family:var(--font-display);font-size:15px;font-weight:700;}
.tdt-v4-top__logo img{width:24px;height:24px;object-fit:contain;}
.tdt-v4-top__logo img+b{display:none;}
.tdt-v4-top__body{display:flex;flex-direction:column;gap:2px;flex:1 1 auto;min-width:0;}
.tdt-v4-top__name{font-family:var(--font-display);font-size:15px;font-weight:600;line-height:1.25;color:var(--ink);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.tdt-v4-top__sum{font-size:12px;line-height:1.35;color:var(--sub);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.tdt-v4-top__votes{display:inline-flex;align-items:center;gap:4px;flex:none;font-family:var(--font-mono);font-size:12px;font-weight:600;color:var(--accent);}
.tdt-v4-top__foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;border-top:1px solid var(--line-2);padding-top:12px;font-size:11px;color:var(--sub);}
.tdt-v4-top__foot a{font-size:12px;font-weight:600;color:var(--accent)!important;}
.tdt-v4-top__empty{text-align:left;padding:4px 0;}
.tdt-v4-top__emptyicon{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:8px;background:var(--wash);border:1px solid var(--line-2);color:var(--accent);font-size:18px;}
.tdt-v4-top__emptytitle{font-family:var(--font-display);font-size:16px;font-weight:600;color:var(--ink);margin:8px 0 4px;}
.tdt-v4-top__emptytext{font-size:13px;line-height:1.45;color:var(--sub);margin:0;}
.tdt-v4-top__emptycta{display:inline-flex;align-items:center;gap:6px;margin-top:10px!important;font-size:12px;font-weight:600;color:var(--accent)!important;}
@media(max-width:640px){.tdt-v4-hero-grid{gap:20px;}.tdt-v4-top{padding:16px;}.tdt-v4-top__sum{white-space:normal;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;}}
@media(prefers-reduced-motion:reduce){.tdt-v4-top__link:hover{transform:none!important;}}
.tdt-omnisearch{display:flex;align-items:center;gap:12px;width:100%;background:var(--paper);border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 2px rgba(23,23,23,.04),0 8px 24px rgba(23,23,23,.06);padding:6px 6px 6px 16px;margin-top:24px;}
.tdt-omnisearch:focus-within{outline:2px solid var(--accent);outline-offset:2px;}
.tdt-omnisearch__icon{color:var(--faint);display:inline-flex;flex:none;}
.tdt-omnisearch__input{flex:1 1 auto;min-width:0;border:0;outline:0;background:transparent;font-size:14px;color:var(--ink);padding:14px 0;}
.tdt-omnisearch__input::placeholder{color:var(--faint);}
.tdt-omnisearch__right{display:flex;align-items:center;gap:8px;flex:none;}
.tdt-omnisearch__kbd{font-family:var(--font-mono);font-size:11px;color:var(--sub);background:var(--wash);border:1px solid var(--line-2);border-radius:6px;padding:5px 8px;line-height:1;}
.tdt-omnisearch__go{border:0;cursor:pointer;border-radius:8px;padding:10px 18px;background:var(--accent);color:var(--accent-ink);font-size:13px;font-weight:600;}
.tdt-omnisearch__go:hover{filter:brightness(1.08);}
.tdt-trending{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:12px;}
.tdt-trending__label{color:var(--faint);text-transform:uppercase;font-weight:600;letter-spacing:.06em;font-family:var(--font-mono);font-size:11px;}
.tdt-trending a{background:var(--wash);color:var(--sub);padding:5px 10px;border-radius:6px;font-size:12px;}
.tdt-trending a:hover{background:var(--line-2);color:var(--ink);}
.tdt-v4-actions{display:flex;flex-wrap:wrap;align-items:center;gap:16px;margin-top:20px;}
.tdt-v4-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;box-shadow:0 1px 2px rgba(23,23,23,.06);}
.tdt-v4-btn--primary{background:var(--accent);color:var(--accent-ink)!important;}
.tdt-v4-btn--primary:hover{filter:brightness(1.08);}
.tdt-v4-btn--secondary{background:var(--paper);color:var(--ink)!important;border:1px solid var(--line);}
.tdt-v4-btn--secondary:hover{background:var(--wash);}
.tdt-v4-textlink{font-size:13px;color:var(--accent)!important;font-weight:500;margin-left:8px;}
.tdt-v4-textlink:hover{text-decoration:underline;}

/* ============ 3. Eyebrows + count pills (mockup section headers) */
.tdt-eyebrow{display:flex;align-items:center;gap:8px;font-family:var(--font-mono);font-size:11px;font-weight:500;letter-spacing:.06em;text-transform:uppercase;color:var(--sub);margin:0 0 4px;}
.tdt-eyebrow span{width:8px;height:2px;border-radius:2px;background:var(--accent);}
.tdt-eyebrow--violet span{background:var(--sponsored);}
.tdt-eyebrow--amber span{background:var(--deal);}
.tdt-eyebrow--green span{background:var(--free);}
.tdt-eyebrow--blue span{background:var(--accent);}
body.home .tdt-section-head h2{font-size:32px;letter-spacing:-.02em;font-weight:600;}
.tdt-v4-countpill{flex:none;font-family:var(--font-mono);font-size:11px;font-weight:500;color:var(--sub);background:var(--paper);border:1px solid var(--line-2);padding:6px 12px;border-radius:8px;box-shadow:0 1px 2px rgba(23,23,23,.04);}

/* ============ 0b. No horizontal overflow, ever — and never via
   overflow-x:hidden. A previous revision painted the full-bleed bands with
   box-shadow:0 0 0 100vmax, which expands the scrollable overflow region by
   ~100 viewports each side: sideways swipe on phones, and mobile Safari
   drops sticky elements (the sponsor strip) once the page scrolls
   horizontally. clip (unlike hidden) creates no scroll container, so sticky
   keeps working everywhere. */
html,body{overflow-x:clip;}
/* ============ 4. Discipline panel (mockup §FIND YOUR DISCIPLINE)
   Contained rounded panel, deliberately NOT edge-to-edge: viewport-relative
   breakouts (100vw margins) assume the column is viewport-centered, which is
   false once the sponsor rails pad the body — the band slid left and under
   the fixed rail. In-flow panels align with everything on every viewport. */
.tdt-v4-band{background:var(--wash);border:1px solid var(--line-2);border-radius:16px;padding:64px 32px;margin:0;}
:root[data-theme="dark"] .tdt-v4-band{background:rgba(255,255,255,.025);border-color:rgba(255,255,255,.08);}
.tdt-v4-band__inner{max-width:var(--max);margin:0 auto;padding:0;}
.tdt-v4-band__head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:24px;flex-wrap:wrap;}
.tdt-v4-band__head h2{font-size:32px;letter-spacing:-.02em;font-weight:600;margin:0 0 4px;color:var(--ink);}
.tdt-v4-band__head p{font-size:14px;color:var(--ink-2);margin:0;}
.tdt-v4-discgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;}
.tdt-v4-disc{display:flex;align-items:center;gap:14px;padding:16px;background:var(--paper);border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 2px rgba(23,23,23,.04);}
.tdt-v4-disc:hover{box-shadow:var(--shadow-lg);transform:translateY(-2px);border-color:var(--control-line);}
.tdt-v4-disc__icon{width:40px;height:40px;flex:none;border-radius:8px;background:var(--wash);border:1px solid var(--line-2);color:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;}
.tdt-v4-disc__icon svg{width:22px;height:22px;}
.tdt-v4-disc:hover .tdt-v4-disc__icon{background:var(--accent);border-color:var(--accent);color:var(--accent-ink);}
.tdt-v4-disc__txt{display:flex;flex-direction:column;gap:2px;min-width:0;}
.tdt-v4-disc__name{font-family:var(--font-display);font-size:18px;font-weight:600;letter-spacing:-.01em;color:var(--ink);line-height:1.3;}
.tdt-v4-disc:hover .tdt-v4-disc__name{color:var(--accent);}
.tdt-v4-disc__sub{font-size:13px;color:var(--sub);}
.tdt-v4-disc__count{margin-left:auto;flex:none;font-family:var(--font-mono);font-size:11px;font-weight:500;background:var(--wash);color:var(--sub);border-radius:6px;padding:4px 8px;}
.tdt-v4-disc--new .tdt-v4-disc__count{background:var(--sponsored-bg);color:var(--sponsored);font-weight:600;}
@media(max-width:1024px){.tdt-v4-discgrid{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:640px){.tdt-v4-discgrid{grid-template-columns:1fr;}.tdt-v4-band{padding:48px 20px;}}

/* ============ 5. Signal + bottom newsletter (mockup §4 + §10) */
.tdt-v4-signal{padding:48px 0 8px;}
.tdt-newsletter--v4signal{background:var(--paper);border:1px solid var(--line);border-radius:16px;box-shadow:0 1px 2px rgba(23,23,23,.04),0 8px 24px rgba(23,23,23,.06);padding:32px;text-align:left;max-width:none;margin:0;}
.tdt-v4sig-grid{display:grid;grid-template-columns:7fr 5fr;gap:24px;align-items:center;}
.tdt-newsletter--v4signal h2{font-size:32px;letter-spacing:-.02em;font-weight:600;margin:0 0 8px;}
.tdt-newsletter--v4signal p{font-size:14px;color:var(--ink-2);margin:0 0 16px;}
.tdt-newsletter--v4signal .tdt-newsletter__form{display:flex;gap:8px;}
.tdt-newsletter--v4signal .tdt-newsletter__form input{flex:1 1 auto;min-height:44px;padding:10px 14px;font-size:13px;background:var(--wash);border:1px solid var(--line-2);border-radius:8px;color:var(--ink);}
.tdt-newsletter--v4signal .tdt-newsletter__form input:focus{background:var(--paper);border-color:var(--accent);outline:none;}
.tdt-newsletter--v4signal .tdt-newsletter__form button{flex:none;min-height:44px;padding:10px 20px;background:var(--accent);color:var(--accent-ink);border:0;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;}
.tdt-newsletter--v4signal .tdt-newsletter__form button:hover{filter:brightness(1.08);}
.tdt-newsletter--v4signal .tdt-newsletter__msg{font-size:12px;color:var(--sub);margin:10px 0 0;min-height:0;}
.tdt-newsletter--v4signal .tdt-newsletter__fine{font-family:var(--font-mono);font-size:11px!important;color:var(--sub)!important;margin:8px 0 0;}
.tdt-v4-bottom{padding:24px 0 64px;}
.tdt-newsletter--v4bottom{background:var(--paper);border:1px solid var(--line);border-radius:16px;box-shadow:0 1px 2px rgba(23,23,23,.04),0 8px 24px rgba(23,23,23,.06);padding:48px 32px;text-align:center;display:flex;flex-direction:column;align-items:center;max-width:none;margin:0;}
.tdt-v4b-icon{width:48px;height:48px;border-radius:50%;background:var(--accent);color:var(--accent-ink);display:flex;align-items:center;justify-content:center;margin-bottom:16px;}
.tdt-newsletter--v4bottom h2{font-size:32px;letter-spacing:-.02em;font-weight:600;margin:0 0 8px;max-width:32rem;}
.tdt-newsletter--v4bottom>p{font-size:14px;color:var(--ink-2);margin:0 0 20px;max-width:32rem;}
.tdt-newsletter--v4bottom .tdt-newsletter__form{display:flex;gap:10px;width:100%;max-width:448px;}
.tdt-newsletter--v4bottom .tdt-newsletter__form input{flex:1 1 auto;min-height:44px;padding:10px 14px;font-size:13px;background:var(--wash);border:1px solid var(--line-2);border-radius:8px;color:var(--ink);min-width:0;}
.tdt-newsletter--v4bottom .tdt-newsletter__form input:focus{background:var(--paper);border-color:var(--accent);outline:none;}
.tdt-newsletter--v4bottom .tdt-newsletter__form button{flex:none;padding:10px 24px;background:var(--accent);color:var(--accent-ink);border:0;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;}
.tdt-newsletter--v4bottom .tdt-newsletter__form button:hover{filter:brightness(1.08);}
.tdt-newsletter--v4bottom .tdt-newsletter__msg{font-size:12px;color:var(--sub);margin:10px 0 0;}
.tdt-newsletter--v4bottom .tdt-newsletter__fine{font-family:var(--font-mono);font-size:11px!important;color:var(--sub)!important;margin:12px 0 0;}
@media(max-width:900px){.tdt-v4sig-grid{grid-template-columns:1fr;}}
@media(max-width:640px){.tdt-newsletter--v4signal .tdt-newsletter__form,.tdt-newsletter--v4bottom .tdt-newsletter__form{flex-direction:column;}.tdt-newsletter--v4signal .tdt-newsletter__form button,.tdt-newsletter--v4bottom .tdt-newsletter__form button{width:100%;}}

/* ============ 6. Ref cards → mockup cards (icon row, 18px title, pills) */
body .tdt-card--ref{background:var(--paper);border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 2px rgba(23,23,23,.04);}
body .tdt-card--ref:hover{box-shadow:var(--shadow-lg);transform:translateY(-2px);border-color:var(--control-line);}
body .tdt-card--ref .tdt-card__link{padding:16px;gap:0;}
body .tdt-card--ref .tdt-card__top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:12px;}
body .tdt-card--ref .tdt-card__icon{width:36px;height:36px;flex:none;border-radius:8px;background:var(--wash);border:1px solid var(--line-2);font-size:14px;}
body .tdt-card--ref .tdt-card__icon img{width:20px;height:20px;}
body .tdt-card--ref .tdt-card__badges{display:flex;gap:4px;flex-wrap:wrap;justify-content:flex-end;}
body .tdt-card--ref .tdt-tag{font-family:var(--font-mono);font-size:10px;font-weight:500;letter-spacing:.04em;padding:4px 8px;box-shadow:none;}
body .tdt-card--ref .tdt-card__head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:4px;}
body .tdt-card--ref .tdt-card__title{font-family:var(--font-display)!important;font-size:18px!important;font-weight:600!important;letter-spacing:-.01em!important;line-height:1.33!important;margin:0!important;}
body .tdt-card--ref .tdt-card__desc{font-size:13px;line-height:1.4;color:var(--sub);margin:0;-webkit-line-clamp:3;min-height:0;}
body .tdt-card--ref .tdt-card__foot{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:12px;margin-top:12px;border-top:1px solid var(--line-2);}
body .tdt-card--ref .tdt-card__price{font-size:11px;font-weight:600;color:var(--faint);}
body .tdt-card--ref .tdt-card__age{display:inline-flex;align-items:center;gap:6px;font-size:11px;color:var(--sub);}
body .tdt-card--ref .tdt-card__dot{width:6px;height:6px;border-radius:50%;background:var(--free);}
body .tdt-card--ref .tdt-card__specs{font-size:11px;font-weight:600;color:var(--accent)!important;}
/* Partner-pick section renders as the wide spotlight banner */
body.home .tdt-curated--show_partner_pick .tdt-grid{grid-template-columns:1fr;}
body.home .tdt-curated--show_partner_pick .tdt-card--ref .tdt-card__link{padding:20px;}
body.home .tdt-curated--show_partner_pick .tdt-card--ref .tdt-card__icon{width:48px;height:48px;}
body.home .tdt-curated--show_partner_pick .tdt-card--ref .tdt-card__title{font-size:22px!important;}

/* ============ 7. Jobs rows (mockup §JOB RADAR) */
.tdt-v4-jobs{background:var(--paper);border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 2px rgba(23,23,23,.04);padding:8px;display:flex;flex-direction:column;gap:2px;}
.tdt-v4-job{display:flex;align-items:center;gap:12px;padding:14px;border-radius:8px;}
.tdt-v4-job:hover{background:var(--wash);}
.tdt-v4-job__mono{width:40px;height:40px;flex:none;border-radius:8px;background:var(--wash);border:1px solid var(--line-2);color:var(--ink-2);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;}
.tdt-v4-job__main{display:flex;flex-direction:column;gap:2px;min-width:0;flex:1 1 auto;}
.tdt-v4-job__title{font-size:15px;font-weight:600;color:var(--ink);line-height:1.3;}
.tdt-v4-job:hover .tdt-v4-job__title{color:var(--accent);}
.tdt-v4-job__sub{font-size:13px;color:var(--sub);}
.tdt-v4-job__meta{display:flex;align-items:center;gap:12px;flex:none;}
.tdt-v4-job__pill{font-family:var(--font-mono);font-size:11px;font-weight:500;background:var(--wash);color:var(--sub);border-radius:6px;padding:5px 10px;white-space:nowrap;}
.tdt-v4-job__time{font-family:var(--font-mono);font-size:11px;color:var(--faint);min-width:56px;text-align:right;white-space:nowrap;}
.tdt-v4-jobs__more{margin-top:4px;}
.tdt-v4-jobs__more a{display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:var(--accent)!important;}
.tdt-v4-jobs__more a:hover{text-decoration:underline;}
@media(max-width:640px){.tdt-v4-job{flex-wrap:wrap;}.tdt-v4-job__meta{width:100%;justify-content:flex-start;}}

/* ============ 8. Perks panel (mockup grey perks section)
   Contained wash panel on the grid itself — same column as everything else,
   so railed viewports can never misalign it (see §4: no viewport math). */
body.home .elementor-widget-tdt_partners .tdt-grid{background:var(--wash);border:1px solid var(--line-2);border-radius:16px;padding:24px;}
:root[data-theme="dark"] body.home .elementor-widget-tdt_partners .tdt-grid{background:rgba(255,255,255,.025);border-color:rgba(255,255,255,.08);}
@media(max-width:640px){body.home .elementor-widget-tdt_partners .tdt-grid{padding:16px;}}

/* ============ 9. Light footer (mockup footer)
   Every color here carries !important because the rules they correct use
   !important too (.tdt-footer-col a, h3, bottom links in 333). Without it the
   old dark-footer text (#D4D4D8, ~1.4:1) survives on the new white ground —
   exactly the breakage reported. Pairs are AA-measured: --sub on --paper is
   6.82:1 light; --sub on #0F131B is ~7:1 dark. */
body .site-footer{background:var(--paper)!important;}
:root[data-theme="dark"] body .site-footer{background:#0F131B!important;}
body .tdt-footer{background:var(--paper);color:var(--ink-2);border-top:1px solid var(--line);}
body .tdt-footer-inner{max-width:1280px;margin:0 auto;padding:64px 16px 32px;display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;gap:40px;}
body .tdt-footer-logo{display:flex;align-items:center;gap:8px;}
body .tdt-footer-logo strong{font-weight:700;}
.tdt-v4-logomark{width:10px;height:10px;flex:none;border-radius:2px;background:var(--accent);}
body .tdt-v4-verifiedrow{display:flex;align-items:center;gap:12px;margin:12px 0 0;}
.tdt-v4-verified{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:6px;background:var(--wash);border:1px solid var(--line-2);font-family:var(--font-mono);font-size:11px;font-weight:500;color:var(--sub);}
.tdt-v4-verified span{width:6px;height:6px;border-radius:50%;background:var(--free);flex:none;}
body .tdt-v4-verifiedrow a{font-size:13px;font-weight:600;color:var(--accent)!important;}
body .tdt-footer-bottom{display:flex;flex-direction:column;gap:8px;text-align:left;}
body .tdt-footer-logo{font-family:var(--font-display);font-size:18px;font-weight:600;letter-spacing:-.01em;color:var(--ink);margin-bottom:8px;}
body .tdt-footer-col p{font-size:13px;line-height:1.4;color:var(--sub);max-width:24rem;}
body .tdt-footer-col h3{font-family:var(--font-mono);font-size:11px;font-weight:500;letter-spacing:.06em;text-transform:uppercase;color:var(--sub)!important;margin:0 0 8px;}
body .tdt-footer-col a{display:block;font-size:13px;color:var(--sub)!important;padding:3px 0;}
body .tdt-footer-col a:hover{color:var(--ink)!important;}
body .tdt-footer-bottom{max-width:1280px;margin:0 auto;padding:24px 16px 32px;border-top:1px solid var(--line-2);font-size:13px;color:var(--sub);}
body .tdt-footer-bottom a{color:var(--sub)!important;}
body .tdt-footer-bottom a:hover{color:var(--ink)!important;}
@media(max-width:900px){body .tdt-footer-inner{grid-template-columns:1fr 1fr;}}
@media(max-width:640px){body .tdt-footer-inner{grid-template-columns:1fr;}}
:root[data-theme="dark"] body .tdt-footer{background:#0F131B;}

/* ============ 10b. Sponsor strip always wins the header/strip stack.
   The strip (snippet 378) is sticky top:0 and the header parks at top:40px
   below it. This snippet's 80px opaque bar removed the old pill's transparent
   top padding that used to swallow a 1-2px height mismatch, so on renders
   where the banner measures over 40px the bar would paint over the strip's
   bottom edge (equal z-index, header later in DOM). The strip is the paid
   surface: it paints above, always. Header offsets mirror 378 exactly. */
body .tdt-strip{z-index:10001;}
@media(max-width:1399px){body header.site-header{top:40px;}}
@media(min-width:1400px){body header.site-header{top:0;}}
@media(max-width:782px){body.admin-bar header.site-header{top:86px;}}

/* ============ 10. Small screens */
@media(max-width:640px){
  body .tdt-header-inner{height:64px;}
  body.home .tdt-hero{padding-top:32px;}
  .tdt-omnisearch{flex-wrap:wrap;padding:12px;}
  .tdt-omnisearch__kbd{display:none;}
  .tdt-omnisearch__go{width:100%;}
  .tdt-v4-actions{gap:12px;}
  body.home .tdt-section-head h2,.tdt-v4-band__head h2,.tdt-newsletter--v4signal h2,.tdt-newsletter--v4bottom h2{font-size:26px;}
}
@media (prefers-reduced-motion: reduce){
  body .tdt-card--ref:hover,body .tdt-v4-disc:hover{transform:none!important;}
}
/* Visible keyboard focus on every V4 control (a11y floor). */
.tdt-v4-btn:focus-visible,.tdt-v4-textlink:focus-visible,.tdt-omnisearch__go:focus-visible,.tdt-trending a:focus-visible,.tdt-v4-disc:focus-visible,.tdt-v4-job:focus-visible,.tdt-tabbar a:focus-visible,.tdt-newsletter__form button:focus-visible,.tdt-v4-primary:focus-visible,.tdt-v4-ghost:focus-visible,.tdt-v4-job__pill:focus-visible,.tdt-v4-top__link:focus-visible,.tdt-v4-top__foot a:focus-visible,.tdt-v4-top__emptycta:focus-visible{outline:2px solid var(--accent);outline-offset:2px;}

/* ============ 11. Mobile shell (reference mobile_tab, site-wide)
   Bottom tab bar + drawer polish + phone homepage. Tab bar only ≤767px;
   drawer rules at ≤768px to match the hamburger breakpoint in 333. */
@media print{.tdt-tabbar{display:none!important;}}
@media(max-width:767px){
  body{padding-bottom:calc(68px + env(safe-area-inset-bottom,0px));}
  .tdt-tabbar{position:fixed;left:0;right:0;bottom:0;z-index:9000;display:flex;align-items:stretch;background:rgba(255,255,255,.92);backdrop-filter:saturate(180%) blur(20px);-webkit-backdrop-filter:saturate(180%) blur(20px);border-top:1px solid var(--line);box-shadow:0 -1px 8px rgba(0,0,0,.03);padding-bottom:env(safe-area-inset-bottom,0px);}
  :root[data-theme="dark"] .tdt-tabbar{background:rgba(21,26,36,.92);}
  .tdt-tabbar a{flex:1 1 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:64px;padding:8px 4px 6px;color:var(--sub)!important;font-family:var(--font-mono);font-size:10px;font-weight:500;letter-spacing:.04em;text-transform:uppercase;}
  .tdt-tabbar a:hover{color:var(--ink)!important;}
  .tdt-tabbar a[aria-current="page"]{color:var(--accent)!important;font-weight:600;}
  .tdt-tabbar a:active{background:var(--wash);}
  /* 16px inputs stop iOS auto-zoom on focus (usability, not style). */
  .tdt-omnisearch__input,.tdt-newsletter__form input,.tdt-search-form__input{font-size:16px;}
}
@media(min-width:768px){.tdt-tabbar{display:none!important;}}
@media(max-width:768px){
  /* Drawer: clean paper sheet, tactile rows, safe-area bottom. Slide/accordion
     behavior from 333 is untouched — visuals only. */
  body .tdt-mobile-nav{background:var(--paper);padding-bottom:calc(24px + env(safe-area-inset-bottom,0px));}
  body .tdt-mobile-nav__search .tdt-search-form{background:var(--wash);border:1px solid var(--line-2);border-radius:12px;min-height:52px;padding:4px 4px 4px 12px;}
  body .tdt-mobile-nav__search .tdt-search-form__input{font-size:16px;}
  body .tdt-mobile-nav__search .tdt-search-form__go{min-height:44px;border-radius:8px;}
  body .tdt-mobile-nav__tiles{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:12px 0 4px;}
  body .tdt-mobile-nav__tiles a.tdt-mobile-nav__tile{margin:0;border:1px solid var(--line-2);border-radius:12px;background:var(--wash);padding:0 12px;min-height:56px;display:flex;align-items:center;justify-content:center;text-align:center;font-size:14px;font-weight:600;}
  body .tdt-mobile-nav__tiles a.tdt-mobile-nav__tile:active{background:var(--line-2);}
  body .tdt-mobile-nav__group-trigger{min-height:52px;font-size:16px;border-radius:10px;padding:14px 12px;}
  body .tdt-mobile-nav__group-panel a{min-height:48px;display:flex;align-items:center;font-size:15px;}
  body .tdt-mobile-nav__label{font-family:var(--font-mono);font-size:11px;color:var(--sub);}
  body a.tdt-mobile-nav__cta{margin:16px;background:var(--accent);color:var(--accent-ink)!important;border-radius:12px;min-height:52px;display:flex;align-items:center;justify-content:center;font-size:15px;}
  body a[data-tdt-signin]{min-height:52px;display:flex;align-items:center;font-size:16px;font-weight:600;}
  body .tdt-theme--mobile{min-height:52px;border-radius:12px;font-size:15px;}
  body .tdt-header-inner{height:56px;}
}
@media(max-width:640px){
  /* Phone homepage per reference: 34px hero, inline Seek row, trending rail,
     22px sections, dark signal card, 2-col footer. */
  body.home .tdt-hero h1{font-size:34px;line-height:38px;letter-spacing:-.025em;}
  body .tdt-omnisearch{flex-wrap:nowrap;padding:6px 6px 6px 12px;}
  body .tdt-omnisearch__go{padding:10px 14px;white-space:nowrap;}
  body .tdt-omnisearch__kbd{display:none;}
  body .tdt-trending{flex-wrap:nowrap;overflow-x:auto;margin-left:-16px;margin-right:-16px;padding:4px 16px;scrollbar-width:none;-webkit-overflow-scrolling:touch;}
  body .tdt-trending::-webkit-scrollbar{display:none;}
  body .tdt-trending a{flex:none;border-radius:999px;white-space:nowrap;}
  body.home .tdt-section-head h2,.tdt-v4-band__head h2,.tdt-newsletter--v4signal h2,.tdt-newsletter--v4bottom h2{font-size:22px;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal{background:#303031;border-color:#303031;color:#f2f0f0;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal h2{color:#ffffff;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal p{color:#c8c6c5;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal .tdt-eyebrow{color:#b9c3ff;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal .tdt-eyebrow span{background:#7D9BFF;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal .tdt-newsletter__form input{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.12);color:#ffffff;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal .tdt-newsletter__form input::placeholder{color:#8A8A94;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal .tdt-newsletter__fine{color:#c8c6c5!important;}
  :root:not([data-theme="dark"]) body .tdt-newsletter--v4signal .tdt-newsletter__msg{color:#f2f0f0;}
  body .tdt-card--ref:active,body .tdt-v4-disc:active,body .tdt-v4-job:active{background:var(--wash);}
  body .tdt-footer-inner{grid-template-columns:1fr 1fr;}
  body .tdt-footer-inner>.tdt-footer-col:first-child{grid-column:1/-1;}
}
</style>
	<?php
}, 130 );

/* ------------------------------------------------- mobile tab bar
   Persistent bottom nav on phones (Home / Disciplines / Free Tools /
   For Makers), per the mobile reference shell. Server-side active state;
   the open drawer (inset:0, header stacking context) covers it, the consent
   dialog (99999) sits above it. Body bottom padding compensates. */

function tdt_v4_tab_svg( $which ) {
	$paths = array(
		'home'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
		'tools' => '<path d="M12 2H2v10l9.3 9.3a1 1 0 0 0 1.4 0l8.6-8.6a1 1 0 0 0 0-1.4L12 2z"/><circle cx="7" cy="7" r="1.5"/>',
		'free'  => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M5 12v9h14v-9"/><path d="M12 8s-1.5-5-4.5-5S5 8 12 8zm0 0s1.5-5 4.5-5S19 8 12 8z"/>',
		'makers' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
	);
	$body = $paths[ $which ] ?? $paths['home'];
	return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

function tdt_v4_tabbar() {
	// Normalized defensively: some server stacks hand SCRIPT_NAME-style or
	// /index.php-prefixed URIs to PHP, which would otherwise match nothing.
	$path = '/';
	if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
		$p = parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH );
		if ( is_string( $p ) && '' !== $p ) {
			$p = preg_replace( '#^/index\.php#', '', $p );
			$p = preg_replace( '#/index\.php$#', '', (string) $p );
			$path = '/' . trim( (string) $p, '/' );
			$path = '/' === $path ? '/' : $path . '/';
		}
	}
	if ( '/' !== $path && function_exists( 'is_front_page' ) && is_front_page() ) { $path = '/'; }
	$tabs = array(
		array( 'home', 'Home', '/' ),
		array( 'tools', 'Disciplines', '/tools/' ),
		array( 'free', 'Free Tools', '/free-tools/' ),
		array( 'makers', 'For Makers', '/for-makers/' ),
	);
	// Queried object, not the URI: this stack does not hand PHP the pretty
	// path (URI matching lit nothing on any page), while the queried object
	// is always correct in wp_footer on real requests.
	$active = '';
	if ( '/' === $path ) { $active = 'home'; }
	else {
		$slug = '';
		if ( function_exists( 'get_queried_object' ) ) {
			$qo = get_queried_object();
			if ( $qo instanceof WP_Post ) { $slug = (string) $qo->post_name; }
			elseif ( $qo instanceof WP_Term ) { $active = 'tools'; }
		}
		if ( '' === $active ) {
			if ( in_array( $slug, array( 'tools', 'all-tools', 'alternatives', 'open-source', 'no-signup' ), true ) ) { $active = 'tools'; }
			elseif ( in_array( $slug, array( 'free-tools', 'color-palette-generator', 'color-contrast-checker', 'css-gradient-generator', 'image-compressor', 'icon-maker', 'logo-maker', 'favicon-generator', 'parametric-vase-maker', 'qr-code-generator', 'og-image-maker', 'guitar-pick-maker' ), true ) ) { $active = 'free'; }
			elseif ( in_array( $slug, array( 'for-makers', 'submit-tool', 'advertise', 'launch-week', 'submit-designer', 'launch-your-design-tool' ), true ) ) { $active = 'makers'; }
			elseif ( in_array( $slug, array( 'jobs', 'blog', 'prompts', 'ai-models', 'inspiration', 'designers', 'deals', 'new-tools' ), true ) ) { $active = 'tools'; }
			elseif ( isset( $qo->post_parent ) && $qo->post_parent && 'free-tools' === get_post_field( 'post_name', (int) $qo->post_parent ) ) { $active = 'free'; }
			elseif ( function_exists( 'is_singular' ) && is_singular( 'tool' ) ) { $active = 'tools'; }
			elseif ( function_exists( 'is_post_type_archive' ) && is_post_type_archive( array( 'tool', 'tdt_job' ) ) ) { $active = 'tools'; }
		}
	}
	$out = '<nav class="tdt-tabbar" aria-label="Primary">';
	foreach ( $tabs as $t ) {
		$cur = ( $active === $t[0] ) ? ' aria-current="page"' : '';
		$out .= '<a href="' . esc_url( home_url( $t[2] ) ) . '"' . $cur . '>'
			. tdt_v4_tab_svg( $t[0] )
			. '<span>' . esc_html( $t[1] ) . '</span></a>';
	}
	return $out . '</nav>';
}

add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	echo tdt_v4_tabbar();
}, 21 );

/* ------------------------------------------------------------- footer JS */

add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	?>
<script id="tdt-home-v4-js">
(function(){
  function focusSearch(){
    var el = document.getElementById('hero-search-input')
      || document.querySelector('.tdt-header-search input, .tdt-search input, input[type="search"]');
    if (el && el.getClientRects().length) { el.focus(); return document.activeElement === el; }
    return false;
  }
  document.addEventListener('keydown', function(e){
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(tag) || document.activeElement?.isContentEditable;
    if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) { if (focusSearch()) e.preventDefault(); }
    else if (e.key === '/' && !typing) { if (focusSearch()) e.preventDefault(); }
  });
})();
</script>
	<?php
}, 20 );
