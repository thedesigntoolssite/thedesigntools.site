// The Design Tools — SEO fundamentals: meta description, Open Graph, Twitter
// Card, and JSON-LD structured data. Works independently of Rank Math (which
// needs its setup wizard run once in wp-admin to start outputting its own
// tags — until then, or even alongside it, this covers the essentials).

if ( ! defined( 'ABSPATH' ) ) { return; }

function tdt_seo_description() {
	if ( is_singular( 'tool' ) ) {
		$summary = get_post_meta( get_the_ID(), 'tool_summary', true );
		if ( $summary ) { return wp_strip_all_tags( $summary ); }
		return wp_strip_all_tags( get_the_excerpt() );
	}
	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->description ) ) { return wp_strip_all_tags( $term->description ); }
		if ( $term ) { return 'Curated ' . $term->name . ' design tools — hand-picked, kept current, no fluff.'; }
	}
	if ( is_front_page() ) {
		return 'A hand-curated directory of design tools for product designers, graphic designers, industrial designers, architects, and creative directors. 125+ tools, updated weekly.';
	}
	if ( is_page() ) {
		$ex = get_the_excerpt();
		if ( $ex ) { return wp_strip_all_tags( $ex ); }
	}
	return get_bloginfo( 'description' );
}

function tdt_seo_title() {
	if ( is_singular( 'tool' ) ) {
		$price = get_post_meta( get_the_ID(), 'tool_price', true );
		$bit   = $price ? ' — ' . $price : '';
		return get_the_title() . $bit . ' | The Design Tools';
	}
	if ( is_tax( 'tool_category' ) || is_tax( 'tool_persona' ) ) {
		$term = get_queried_object();
		return ( $term ? $term->name : '' ) . ' Tools | The Design Tools';
	}
	return get_bloginfo( 'name' ) . ' — ' . get_bloginfo( 'description' );
}

function tdt_seo_image() {
	if ( is_singular( 'tool' ) ) {
		$thumb = get_the_post_thumbnail_url( get_the_ID(), 'medium' );
		if ( $thumb ) { return $thumb; }
		$url = get_post_meta( get_the_ID(), 'tool_url', true );
		return tdt_logo_url( $url, 256 );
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
	<meta property="og:type" content="<?php echo is_singular( 'tool' ) ? 'product' : 'website'; ?>">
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
