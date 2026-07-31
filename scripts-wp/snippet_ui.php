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
	return 'https://www.google.com/s2/favicons?domain=' . rawurlencode( $host ) . '&sz=' . (int) $size;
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

function tdt_discipline_slug( $post_id ) {
	$terms = get_the_terms( $post_id, 'tool_category' );
	if ( ! $terms || is_wp_error( $terms ) ) { return ''; }
	foreach ( $terms as $t ) {
		if ( 0 === (int) $t->parent ) { return $t->slug; }
	}
	return $terms[0]->slug;
}

/* -------------------------------------------------------------- card markup */

function tdt_tool_card( $post_id, $sponsored = false ) {
	$title   = get_the_title( $post_id );
	$link    = get_permalink( $post_id );
	$summary = get_post_meta( $post_id, 'tool_summary', true );
	if ( ! $summary ) { $summary = get_the_excerpt( $post_id ); }
	$price   = get_post_meta( $post_id, 'tool_price', true );
	$model   = get_post_meta( $post_id, 'tool_pricing_model', true );
	$url     = get_post_meta( $post_id, 'tool_url', true );
	$deal    = get_post_meta( $post_id, 'tool_discount_code', true );
	$disc    = tdt_discipline_slug( $post_id );

	$thumb = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
	$logo  = $thumb ? $thumb : tdt_logo_url( $url );

	ob_start(); ?>
	<article class="tdt-card<?php echo $sponsored ? ' tdt-card--sponsored' : ''; ?>" data-discipline="<?php echo esc_attr( $disc ); ?>"
	         data-model="<?php echo esc_attr( $model ); ?>"
	         data-name="<?php echo esc_attr( strtolower( $title ) ); ?>">
		<a class="tdt-card__link" href="<?php echo esc_url( $link ); ?>">
			<div class="tdt-card__top">
				<span class="tdt-card__logo">
					<?php if ( $logo ) : ?>
						<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $title ); ?> logo" loading="lazy" width="40" height="40">
					<?php else : ?>
						<span class="tdt-card__initial"><?php echo esc_html( mb_substr( $title, 0, 1 ) ); ?></span>
					<?php endif; ?>
				</span>
				<span class="tdt-card__tags">
					<?php
					if ( $sponsored ) { echo '<span class="tdt-tag tdt-tag--sponsored">Partner</span>'; }
					echo tdt_price_badge( $model, $price ); // phpcs:ignore
					if ( $deal ) { echo '<span class="tdt-tag tdt-tag--deal">Deal</span>'; }
					?>
				</span>
			</div>
			<h3 class="tdt-card__title"><?php echo esc_html( $title ); ?></h3>
			<p class="tdt-card__desc"><?php echo esc_html( wp_trim_words( $summary, 18 ) ); ?></p>
			<span class="tdt-card__foot">
				<span class="tdt-card__price"><?php echo esc_html( $price ); ?></span>
				<span class="tdt-card__arrow" aria-hidden="true">&rarr;</span>
			</span>
		</a>
	</article>
	<?php
	return ob_get_clean();
}

/* --------------------------------------------------------------- shortcodes */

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

add_shortcode( 'tool_stats', function () {
	$tools = wp_count_posts( 'tool' );
	$n     = $tools ? (int) $tools->publish : 0;
	$terms = get_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => false ) );
	$d     = is_wp_error( $terms ) ? 5 : count( $terms );
	return '<div class="tdt-stats">'
		. '<div class="tdt-stat"><b>' . $n . '</b><span>Tools curated</span></div>'
		. '<div class="tdt-stat"><b>' . $d . '</b><span>Disciplines</span></div>'
		. '<div class="tdt-stat"><b>Weekly</b><span>New additions</span></div>'
		. '</div>';
} );

// Full browsable directory with client-side filtering.
add_shortcode( 'tools_browse', function () {
	$disciplines = get_terms( array(
		'taxonomy'   => 'tool_category',
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'name',
	) );
	$q = new WP_Query( array(
		'post_type'      => 'tool',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	if ( ! $q->have_posts() ) { return ''; }

	ob_start(); ?>
	<div class="tdt-browse">
		<div class="tdt-browse__bar">
			<input type="search" class="tdt-search" id="tdt-search" placeholder="Search tools&hellip;" autocomplete="off">
			<div class="tdt-filters" id="tdt-filters">
				<button class="tdt-chip is-active" data-filter="all">All</button>
				<?php if ( ! is_wp_error( $disciplines ) ) : foreach ( $disciplines as $d ) : ?>
					<button class="tdt-chip" data-filter="<?php echo esc_attr( $d->slug ); ?>"><?php echo esc_html( $d->name ); ?></button>
				<?php endforeach; endif; ?>
				<button class="tdt-chip" data-filter="free" data-type="model">Free</button>
			</div>
		</div>
		<p class="tdt-count" id="tdt-count"></p>
		<div class="tdt-grid" id="tdt-browse-grid">
			<?php while ( $q->have_posts() ) : $q->the_post(); echo tdt_tool_card( get_the_ID() ); endwhile; wp_reset_postdata(); ?>
		</div>
		<p class="tdt-empty" id="tdt-empty" hidden>No tools match that search.</p>
	</div>
	<?php
	return ob_get_clean();
} );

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
	$deal      = get_post_meta( $id, 'tool_discount_code', true );
	$platforms = get_post_meta( $id, 'tool_platforms', true );
	$strengths = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_strengths', true ) ) ) );
	$drawbacks = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'tool_drawbacks', true ) ) ) );
	$target    = $aff ? $aff : $url;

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
			<?php endif; ?>
		</div>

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
				<h2 class="tdt-related-title">Related tools</h2>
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
			</div>
		<?php endif; ?>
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
			<div class="tdt-card__top">
				<span class="tdt-card__logo tdt-card__logo--dash">+</span>
			</div>
			<h3 class="tdt-card__title">This slot is open</h3>
			<p class="tdt-card__desc">Want <?php echo esc_html( $title ); ?> placement? We feature a small number of partners per section.</p>
			<span class="tdt-card__foot">
				<a class="tdt-tag tdt-tag--freemium" href="mailto:hello@thedesigntools.site?subject=Partner%20inquiry">Inquire &rarr;</a>
			</span>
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

	$out = '<div class="tdt-grid">';
	$found = 0;
	if ( $q->have_posts() ) {
		while ( $q->have_posts() ) {
			$q->the_post();
			$out .= tdt_tool_card( get_the_ID(), 'yes' === $a['sponsored'] );
			$found++;
		}
		wp_reset_postdata();
	}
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

/* ------------------------------------------------------------- deal cards */

function tdt_deal_card( $post_id ) {
	$title = get_the_title( $post_id );
	$code  = get_post_meta( $post_id, 'tool_discount_code', true );
	$why   = get_post_meta( $post_id, 'tool_summary', true );
	$url   = get_post_meta( $post_id, 'tool_affiliate_url', true );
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
	$need = max( 0, (int) $a['min_filled'] - $found );
	for ( $i = 0; $i < $need; $i++ ) {
		$out .= tdt_deal_placeholder();
	}
	$out .= '</div>';
	return $out;
} );

/* --------------------------------------------------------------- newsletter */

add_shortcode( 'newsletter_form', function ( $atts ) {
	$a = shortcode_atts( array(
		'title' => 'Never miss a new tool',
		'note'  => 'Weekly roundups, deep-dive comparisons, and exclusive discounts across every design discipline.',
	), $atts );
	ob_start(); ?>
	<div class="tdt-newsletter">
		<h2><?php echo esc_html( $a['title'] ); ?></h2>
		<p><?php echo esc_html( $a['note'] ); ?></p>
		<form class="tdt-newsletter__form" id="tdt-newsletter-form">
			<input type="text" name="hp" class="tdt-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<input type="email" name="email" required placeholder="you@studio.com" aria-label="Email address">
			<button type="submit">Subscribe</button>
		</form>
		<p class="tdt-newsletter__msg" id="tdt-newsletter-msg" role="status"></p>
	</div>
	<?php
	return ob_get_clean();
} );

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

function tdt_discipline_monogram( $name ) {
	$words = preg_split( '/[\s&]+/', $name, -1, PREG_SPLIT_NO_EMPTY );
	$letters = array_map( function ( $w ) { return mb_substr( $w, 0, 1 ); }, array_slice( $words, 0, 2 ) );
	return implode( '', $letters );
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

	$out = '<div class="tdt-disc-grid">';
	foreach ( $terms as $t ) {
		$count = tdt_discipline_tool_count( $t );
		$out  .= '<a class="tdt-disc-card" href="' . esc_url( get_term_link( $t ) ) . '">'
			. '<span class="tdt-disc-card__mono">' . esc_html( tdt_discipline_monogram( $t->name ) ) . '</span>'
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
