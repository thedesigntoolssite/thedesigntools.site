// The Design Tools — SEO fundamentals: meta description, Open Graph, Twitter
// Card, and JSON-LD structured data. Works independently of Rank Math (which
// needs its setup wizard run once in wp-admin to start outputting its own
// tags — until then, or even alongside it, this covers the essentials).

if ( ! defined( 'ABSPATH' ) ) { return; }

function tdt_seo_description() {
	if ( is_singular( 'tool' ) ) {
		$id      = get_the_ID();
		$summary = get_post_meta( $id, 'tool_summary', true );
		$summary = $summary ? $summary : get_the_excerpt();
		if ( get_post_meta( $id, 'tool_open_source', true ) ) {
			$lic     = get_post_meta( $id, 'tool_license', true );
			$summary = trim( $summary ) . ( $lic ? ' Open source under ' . $lic . '.' : ' Open source.' );
		}
		return wp_strip_all_tags( $summary );
	}
	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->description ) ) { return wp_strip_all_tags( $term->description ); }
		if ( $term ) { return 'Curated ' . $term->name . ' design tools — hand-picked, kept current, no fluff.'; }
	}
	if ( is_front_page() ) {
		$counts = wp_count_posts( 'tool' );
		$n      = $counts ? (int) $counts->publish : 0;
		return 'A hand-reviewed directory of ' . $n . '+ design tools for product designers, '
			. 'graphic designers, industrial designers, architects, and creative directors — '
			. 'every entry assessed individually, strengths and drawbacks both.';
	}
	if ( is_singular( 'post' ) ) {
		$ex = get_the_excerpt();
		if ( $ex ) { return wp_strip_all_tags( $ex ); }
	}
	if ( is_page() ) {
		$ex = get_the_excerpt();
		if ( $ex ) { return wp_strip_all_tags( $ex ); }
	}
	return get_bloginfo( 'description' );
}

function tdt_seo_title() {
	if ( is_singular( 'tool' ) ) {
		$id    = get_the_ID();
		$price = get_post_meta( $id, 'tool_price', true );
		$bit   = $price ? ' — ' . $price : '';
		// "open source" is a high-intent search modifier; surfacing it in the
		// title is worth more than the few characters it costs.
		if ( get_post_meta( $id, 'tool_open_source', true ) ) {
			$bit = ' — Open Source' . ( $price ? ', ' . $price : '' );
		}
		return get_the_title() . $bit . ' | The Design Tools';
	}
	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		$term = get_queried_object();
		return ( $term ? $term->name : '' ) . ' Tools | The Design Tools';
	}
	if ( is_singular( 'post' ) ) {
		return get_the_title() . ' | The Design Tools Blog';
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
		return $n . ' Free Open Source Design Tools (Alternatives to Photoshop, Figma & More)';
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

add_action( 'wp_head', function () {
	$desc  = tdt_seo_description();
	$title = tdt_seo_title();
	$image = tdt_seo_image();
	$url   = ( is_ssl() ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; // phpcs:ignore
	?>
	<meta name="description" content="<?php echo esc_attr( wp_trim_words( $desc, 30 ) ); ?>">
	<meta property="og:type" content="<?php echo is_singular( 'tool' ) ? 'product' : ( is_singular( 'post' ) ? 'article' : 'website' ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( wp_trim_words( $desc, 30 ) ); ?>">
	<meta property="og:site_name" content="The Design Tools">
	<?php if ( $image ) : ?>
	<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
	<?php endif; ?>
	<meta name="twitter:card" content="<?php echo $image ? 'summary_large_image' : 'summary'; ?>">
	<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( wp_trim_words( $desc, 30 ) ); ?>">
	<?php
}, 5 );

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
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore
	}

	if ( is_singular( 'post' ) ) {
		$id     = get_the_ID();
		$image  = get_the_post_thumbnail_url( $id, 'large' );
		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'BlogPosting',
			'headline'      => get_the_title(),
			'description'   => wp_strip_all_tags( get_the_excerpt() ),
			'datePublished' => get_the_date( 'c', $id ),
			'dateModified'  => get_the_modified_date( 'c', $id ),
			'author'        => array( '@type' => 'Organization', 'name' => 'The Design Tools' ),
			'publisher'     => array( '@type' => 'Organization', 'name' => 'The Design Tools' ),
			'mainEntityOfPage' => get_permalink( $id ),
		);
		if ( $image ) { $schema['image'] = $image; }
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore
	}

	if ( is_front_page() ) {
		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => 'WebSite',
			'name'     => 'The Design Tools',
			'url'      => home_url( '/' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/tools/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n"; // phpcs:ignore
	}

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

/* ------------------------------------------------------ title tag override */

add_filter( 'pre_get_document_title', function ( $title ) {
	return tdt_seo_title();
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

