/**
 * TDT Sponsor Slots — a fixed, sellable inventory of sitewide sponsor spots.
 *
 * The model is the one verifymrrnow.com and trustmrr.com run, adapted to a
 * light content site: instead of selling one card inside one section, the site
 * sells N identical slots (default 6) that appear on EVERY page — two fixed
 * side rails on wide screens, one horizontal banner on narrow ones. Two things
 * make it sell better than the per-section placements:
 *
 *   1. Scarcity is visible. The last rail card always reads "X/6 spots left"
 *      and opens a panel with the price and the claim link. The inventory sells
 *      itself on every page view, including to the sponsors already in it.
 *   2. Six slots all fit on screen, so nobody waits their turn. Sell more than
 *      fit and the cards rotate every `rotate` seconds instead; the copy checks
 *      which of the two is true (tdt_slots_rotates) rather than assuming.
 *
 * The trust rules from /advertise/ are enforced here, not just promised:
 * every rail is labelled "Sponsored", every link carries rel="nofollow
 * sponsored", the rails live OUTSIDE the content column so nothing editorial
 * moves, and buying a slot never touches rankings, drawbacks, or listings.
 *
 * Self-contained like snippet_jobs.php: own post type, own settings screen,
 * own CSS and JS. Deactivating it removes the feature and nothing else — no
 * other snippet calls into this file.
 *
 * Where things live:
 *   Sponsors            wp-admin → Tools → Sponsor Slots  (post type tdt_sponsor)
 *   Price/slots/timing  wp-admin → Tools → Slot Settings  (option tdt_sponsor_slots_cfg)
 *   Inventory board     [tdt_sponsor_slots] — put it on /advertise/
 *
 * Deploy: python3 scripts-wp/deploy_new_snippet.py --name "Sponsor Slots" \
 *         --file scripts-wp/snippet_sponsor_slots.php
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

if ( ! defined( 'TDT_SLOT_CPT' ) ) { define( 'TDT_SLOT_CPT', 'tdt_sponsor' ); }
if ( ! defined( 'TDT_SLOT_CFG' ) ) { define( 'TDT_SLOT_CFG', 'tdt_sponsor_slots_cfg' ); }

/* ------------------------------------------------------------------ config */

function tdt_slots_defaults() {
	return array(
		'enabled'   => 1,
		'total'     => 6,       // slots for sale — the denominator in "X/6 left".
		                        // Six is deliberate: a number a buyer can believe,
		                        // and few enough that every slot stays on screen.
		'per_rail'  => 4,       // cards visible per side rail
		'rotate'    => 10,      // seconds between rotations (0 = never rotate)
		'currency'  => '$',
		'price'     => 79,
		'unit'      => 'per 4 weeks',
		'cta_url'   => '/advertise/#sponsor-slot',
		'strip'     => 1,       // the narrow-screen strip
		'min_width' => 1400,    // px at which the side rails appear
	);
}

function tdt_slots_cfg() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }

	$raw = get_option( TDT_SLOT_CFG, '' );
	$in  = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : $raw;
	if ( ! is_array( $in ) ) { $in = array(); }

	$cfg = array_merge( tdt_slots_defaults(), $in );

	$cfg['enabled']   = ! empty( $cfg['enabled'] ) ? 1 : 0;
	$cfg['strip']     = ! empty( $cfg['strip'] ) ? 1 : 0;
	$cfg['total']     = max( 1, min( 60, (int) $cfg['total'] ) );
	$cfg['per_rail']  = max( 2, min( 8, (int) $cfg['per_rail'] ) );
	$cfg['rotate']    = max( 0, min( 120, (int) $cfg['rotate'] ) );
	$cfg['price']     = max( 0, (int) $cfg['price'] );
	$cfg['min_width'] = max( 1100, min( 1900, (int) $cfg['min_width'] ) );
	$cfg['currency']  = substr( (string) $cfg['currency'], 0, 3 );
	$cfg['unit']      = sanitize_text_field( (string) $cfg['unit'] );
	$cfg['cta_url']   = (string) $cfg['cta_url'];

	$cache = $cfg;
	return $cfg;
}

/* Card positions on screen at once: a full left rail, plus a right rail whose
   last card is always the open slot. */
function tdt_slots_visible() {
	$cfg = tdt_slots_cfg();
	return $cfg['per_rail'] + max( 1, $cfg['per_rail'] - 1 );
}

/* Rotation only happens when more slots are sold than fit on screen. With the
   default six it never does — every sponsor is visible the whole time, which is
   a better thing to sell than a turn every ten seconds. The copy has to follow
   the setting rather than claim rotation that will not occur. */
function tdt_slots_rotates() {
	$cfg = tdt_slots_cfg();
	return $cfg['rotate'] > 0 && $cfg['total'] > tdt_slots_visible();
}

function tdt_slots_price_label() {
	$c = tdt_slots_cfg();
	return $c['currency'] . number_format_i18n( $c['price'] ) . ' ' . $c['unit'];
}

/* -------------------------------------------------------------- post type */

add_action( 'init', function () {
	register_post_type( TDT_SLOT_CPT, array(
		'labels' => array(
			'name'               => 'Sponsor Slots',
			'singular_name'      => 'Sponsor',
			'add_new'            => 'Add sponsor',
			'add_new_item'       => 'Add sponsor',
			'edit_item'          => 'Edit sponsor',
			'new_item'           => 'New sponsor',
			'view_item'          => 'View sponsor',
			'search_items'       => 'Search sponsors',
			'not_found'          => 'No sponsors yet — the slots show as open until you add one.',
			'not_found_in_trash' => 'Nothing in the trash',
			'menu_name'          => 'Sponsor Slots',
		),
		'public'              => false,          // sponsors have no front-end page
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=tool',
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'hierarchical'        => false,
		'menu_icon'           => 'dashicons-megaphone',
		'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
	) );
} );

/* The order field is the only place "Order" appears, so name it for what it
   does: rail position, not menu position. */
add_filter( 'enter_title_here', function ( $text, $post ) {
	return ( $post && TDT_SLOT_CPT === $post->post_type ) ? 'Sponsor name (shown on the card)' : $text;
}, 10, 2 );

/* ------------------------------------------------------------- edit screen */

add_action( 'add_meta_boxes', function () {
	add_meta_box(
		'tdt-sponsor-fields',
		'Slot details',
		'tdt_slots_meta_box',
		TDT_SLOT_CPT,
		'normal',
		'high'
	);
} );

function tdt_slots_meta_box( $post ) {
	wp_nonce_field( 'tdt_slot_save', 'tdt_slot_nonce' );

	$url     = (string) get_post_meta( $post->ID, 'sponsor_url', true );
	$tagline = (string) get_post_meta( $post->ID, 'sponsor_tagline', true );
	$colour  = (string) get_post_meta( $post->ID, 'sponsor_color', true );
	$starts  = (string) get_post_meta( $post->ID, 'sponsor_starts', true );
	$ends    = (string) get_post_meta( $post->ID, 'sponsor_ends', true );
	$note    = (string) get_post_meta( $post->ID, 'sponsor_note', true );
	?>
	<style>
		.tdt-slot-field{margin:0 0 18px}
		.tdt-slot-field label{display:block;font-weight:600;margin-bottom:4px}
		.tdt-slot-field .desc{color:#646970;font-size:12px;margin:4px 0 0;max-width:64ch}
		.tdt-slot-field input[type=text],.tdt-slot-field input[type=url]{width:100%;max-width:560px}
	</style>

	<div class="tdt-slot-field">
		<label for="tdt-slot-url">Website the card links to</label>
		<input type="url" id="tdt-slot-url" name="sponsor_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://example.com">
		<p class="desc">Required. The link is always <code>rel="nofollow sponsored"</code> and opens in a new tab, and a
		<code>utm_source=thedesigntools</code> tag is added so the sponsor can see the traffic in their own analytics.</p>
	</div>

	<div class="tdt-slot-field">
		<label for="tdt-slot-tagline">One line about them</label>
		<input type="text" id="tdt-slot-tagline" name="sponsor_tagline" value="<?php echo esc_attr( $tagline ); ?>" maxlength="90" placeholder="What the product does, in a few words">
		<p class="desc">Keep it under about 60 characters — the card clamps it to two lines.</p>
	</div>

	<div class="tdt-slot-field">
		<label for="tdt-slot-color">Brand colour (optional)</label>
		<input type="text" id="tdt-slot-color" name="sponsor_color" value="<?php echo esc_attr( $colour ); ?>" placeholder="#2454FF" style="max-width:140px">
		<p class="desc">Used as a very faint card tint so sponsors stay distinguishable without shouting. Leave empty for the plain card.</p>
	</div>

	<div class="tdt-slot-field">
		<label>Run dates (optional)</label>
		<label style="display:inline-block;font-weight:400;margin-right:18px">From
			<input type="date" name="sponsor_starts" value="<?php echo esc_attr( $starts ); ?>">
		</label>
		<label style="display:inline-block;font-weight:400">Until
			<input type="date" name="sponsor_ends" value="<?php echo esc_attr( $ends ); ?>">
		</label>
		<p class="desc">The card appears and disappears on its own. Leave both empty to run until you unpublish it.
		A sponsor whose end date has passed frees its slot automatically, and the "spots left" counter updates with it.</p>
	</div>

	<div class="tdt-slot-field">
		<label for="tdt-slot-note">Private note</label>
		<input type="text" id="tdt-slot-note" name="sponsor_note" value="<?php echo esc_attr( $note ); ?>" placeholder="Paid 49 on 12 Sep, invoice #14, contact: name@example.com">
		<p class="desc">Never shown on the site. Admin-only reminder of what was agreed.</p>
	</div>

	<p class="desc" style="color:#646970;font-size:12px;max-width:64ch">
		<strong>Logo:</strong> set a Featured image on the right for the sharpest result. Without one the card falls back to
		the site's favicon, which is fine for most products.<br>
		<strong>Position:</strong> the "Order" box on the right decides rail position — lower numbers show first.
	</p>
	<?php
}

add_action( 'save_post_' . TDT_SLOT_CPT, function ( $post_id ) {
	if ( ! isset( $_POST['tdt_slot_nonce'] ) || ! wp_verify_nonce( $_POST['tdt_slot_nonce'], 'tdt_slot_save' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }

	$url = isset( $_POST['sponsor_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['sponsor_url'] ) ) ) : '';
	update_post_meta( $post_id, 'sponsor_url', $url );

	$tagline = isset( $_POST['sponsor_tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['sponsor_tagline'] ) ) : '';
	update_post_meta( $post_id, 'sponsor_tagline', mb_substr( $tagline, 0, 90 ) );

	$colour = isset( $_POST['sponsor_color'] ) ? trim( wp_unslash( $_POST['sponsor_color'] ) ) : '';
	$colour = preg_match( '/^#?[0-9a-f]{6}$/i', $colour ) ? '#' . ltrim( $colour, '#' ) : '';
	update_post_meta( $post_id, 'sponsor_color', $colour );

	foreach ( array( 'sponsor_starts', 'sponsor_ends' ) as $key ) {
		$val = isset( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
		update_post_meta( $post_id, $key, preg_match( '/^\d{4}-\d{2}-\d{2}$/', $val ) ? $val : '' );
	}

	$note = isset( $_POST['sponsor_note'] ) ? sanitize_text_field( wp_unslash( $_POST['sponsor_note'] ) ) : '';
	update_post_meta( $post_id, 'sponsor_note', $note );

	// Rails are baked into every cached page, so a saved sponsor is invisible
	// until the page cache is dropped. Gotcha 26 in the handoff doc.
	do_action( 'litespeed_purge_all' );
} );

/* ---------------------------------------------------------- adminlist   */

add_filter( 'manage_' . TDT_SLOT_CPT . '_posts_columns', function ( $cols ) {
	$out = array(
		'cb'           => isset( $cols['cb'] ) ? $cols['cb'] : '',
		'tdt_logo'     => 'Logo',
		'title'        => 'Sponsor',
		'tdt_link'     => 'Links to',
		'tdt_run'      => 'Runs',
		'tdt_live'     => 'On the site',
		'menu_order'   => 'Order',
	);
	return $out;
} );

add_action( 'manage_' . TDT_SLOT_CPT . '_posts_custom_column', function ( $col, $post_id ) {
	if ( 'tdt_logo' === $col ) {
		$logo = tdt_slots_logo( $post_id );
		echo $logo
			? '<img src="' . esc_url( $logo ) . '" alt="" width="28" height="28" style="border-radius:6px;object-fit:cover">'
			: '—';
	} elseif ( 'tdt_link' === $col ) {
		$url = (string) get_post_meta( $post_id, 'sponsor_url', true );
		if ( $url ) {
			echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener nofollow">'
				. esc_html( preg_replace( '#^https?://(www\.)?#i', '', untrailingslashit( $url ) ) ) . '</a>';
		} else {
			echo '<span style="color:#d63638">no URL — card hidden</span>';
		}
	} elseif ( 'tdt_run' === $col ) {
		$from = (string) get_post_meta( $post_id, 'sponsor_starts', true );
		$to   = (string) get_post_meta( $post_id, 'sponsor_ends', true );
		if ( ! $from && ! $to ) { echo 'open-ended'; return; }
		echo esc_html( ( $from ? $from : 'now' ) . ' → ' . ( $to ? $to : 'no end' ) );
	} elseif ( 'tdt_live' === $col ) {
		echo tdt_slots_is_live( $post_id )
			? '<span style="color:#00733c;font-weight:600">● showing</span>'
			: '<span style="color:#646970">○ not showing</span>';
	} elseif ( 'menu_order' === $col ) {
		echo (int) get_post_field( 'menu_order', $post_id );
	}
}, 10, 2 );

add_filter( 'manage_edit-' . TDT_SLOT_CPT . '_sortable_columns', function ( $cols ) {
	$cols['menu_order'] = 'menu_order';
	return $cols;
} );

/* ------------------------------------------------------------------- data */

function tdt_slots_logo( $post_id ) {
	$logo = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
	if ( $logo ) { return $logo; }

	$url = (string) get_post_meta( $post_id, 'sponsor_url', true );
	if ( ! $url ) { return ''; }

	// Reuse the directory's favicon resolver when it is loaded (snippet 329),
	// so sponsor logos and tool logos come from the same source.
	if ( function_exists( 'tdt_logo_url' ) ) { return tdt_logo_url( $url ); }

	$host = wp_parse_url( $url, PHP_URL_HOST );
	return $host ? 'https://icons.duckduckgo.com/ip3/' . rawurlencode( preg_replace( '/^www\./i', '', $host ) ) . '.ico' : '';
}

/* Published, inside its run dates, and pointing somewhere. */
function tdt_slots_is_live( $post_id ) {
	if ( 'publish' !== get_post_status( $post_id ) ) { return false; }
	if ( ! get_post_meta( $post_id, 'sponsor_url', true ) ) { return false; }

	$today = current_time( 'Y-m-d' );
	$from  = (string) get_post_meta( $post_id, 'sponsor_starts', true );
	$to    = (string) get_post_meta( $post_id, 'sponsor_ends', true );

	if ( $from && $from > $today ) { return false; }
	if ( $to && $to < $today ) { return false; }
	return true;
}

/* Every sponsor currently entitled to a slot, in rail order. */
function tdt_slots_sponsors() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }

	$cfg = tdt_slots_cfg();
	$q   = new WP_Query( array(
		'post_type'      => TDT_SLOT_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => $cfg['total'],
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
		'no_found_rows'  => true,
	) );

	$out = array();
	foreach ( $q->posts as $p ) {
		if ( ! tdt_slots_is_live( $p->ID ) ) { continue; }
		$url = (string) get_post_meta( $p->ID, 'sponsor_url', true );
		$out[] = array(
			'id'   => (int) $p->ID,
			'name' => get_the_title( $p ),
			'tag'  => (string) get_post_meta( $p->ID, 'sponsor_tagline', true ),
			'url'  => tdt_slots_outbound( $url ),
			'logo' => tdt_slots_logo( $p->ID ),
			'tint' => (string) get_post_meta( $p->ID, 'sponsor_color', true ),
			'slug' => sanitize_title( get_the_title( $p ) ),
		);
	}

	$cache = $out;
	return $out;
}

/* UTM so the sponsor can prove the traffic in their own analytics — the single
   most common reason a slot does not get renewed is that nobody could tell it
   worked. Never overwrite parameters the sponsor already set themselves. */
function tdt_slots_outbound( $url ) {
	if ( ! $url ) { return ''; }
	if ( false !== stripos( $url, 'utm_source=' ) ) { return $url; }
	return add_query_arg( array(
		'utm_source'   => 'thedesigntools',
		'utm_medium'   => 'referral',
		'utm_campaign' => 'sponsor_slot',
	), $url );
}

/* total / taken / left — the numbers the whole pitch rests on. */
function tdt_slots_availability() {
	$cfg   = tdt_slots_cfg();
	$taken = count( tdt_slots_sponsors() );
	return array(
		'total' => $cfg['total'],
		'taken' => min( $taken, $cfg['total'] ),
		'left'  => max( 0, $cfg['total'] - $taken ),
	);
}

function tdt_slots_cta_url() {
	$cfg = tdt_slots_cfg();
	$url = trim( $cfg['cta_url'] );
	if ( ! $url ) { $url = '/advertise/'; }
	return ( 0 === strpos( $url, 'http' ) ) ? $url : home_url( $url );
}

/* ------------------------------------------------------------- where to show */

function tdt_slots_should_render() {
	$cfg = tdt_slots_cfg();
	if ( empty( $cfg['enabled'] ) ) { return false; }
	if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() ) { return false; }
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return false; }
	if ( is_customize_preview() ) { return false; }

	// Never inside the Elementor canvas: fixed rails make the editor unusable.
	if ( class_exists( '\Elementor\Plugin' ) ) {
		$el = \Elementor\Plugin::$instance;
		if ( isset( $el->preview ) && method_exists( $el->preview, 'is_preview_mode' ) && $el->preview->is_preview_mode() ) { return false; }
		if ( isset( $el->editor ) && method_exists( $el->editor, 'is_edit_mode' ) && $el->editor->is_edit_mode() ) { return false; }
	}

	/* Filter for one-off exclusions, e.g. a landing page that must stay clean:
	   add_filter( 'tdt_sponsor_slots_render', '__return_false' ) inside a
	   template condition. */
	return (bool) apply_filters( 'tdt_sponsor_slots_render', true );
}

add_filter( 'body_class', function ( $classes ) {
	if ( ! tdt_slots_should_render() ) { return $classes; }
	// The gutter is reserved whether or not anything is sold. That is the whole
	// point of the layout: the rails are their own column, never a floating
	// card over the content, so nothing is ever covered or pushed under them.
	$classes[] = 'tdt-has-rails';
	return $classes;
} );

/* -------------------------------------------------------------- rendering */

function tdt_slots_card( $s, $index ) {
	$tint = $s['tint'] ? ' style="--slot-tint:' . esc_attr( $s['tint'] ) . '"' : '';
	ob_start(); ?>
	<a class="tdt-slot" data-slot="<?php echo (int) $index; ?>" data-app="sponsor/<?php echo esc_attr( $s['slug'] ); ?>"
	   href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="nofollow sponsored noopener"<?php echo $tint; ?>>
		<?php if ( $s['logo'] ) : ?>
			<img class="tdt-slot__logo" src="<?php echo esc_url( $s['logo'] ); ?>" alt="" width="28" height="28" loading="lazy" decoding="async">
		<?php endif; ?>
		<span class="tdt-slot__name"><?php echo esc_html( $s['name'] ); ?></span>
		<?php if ( $s['tag'] ) : ?>
			<span class="tdt-slot__tag"><?php echo esc_html( $s['tag'] ); ?></span>
		<?php endif; ?>
	</a>
	<?php
	return trim( ob_get_clean() );
}

/* The card that sells the remaining inventory. */
function tdt_slots_open_card() {
	$a = tdt_slots_availability();
	ob_start(); ?>
	<button type="button" class="tdt-slot tdt-slot--open" data-tdt-slots-open="1">
		<span class="tdt-slot__spark" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
				<path d="M12 3v3M12 18v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M3 12h3M18 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>
			</svg>
		</span>
		<span class="tdt-slot__name">Your product here</span>
		<span class="tdt-slot__tag"><?php echo (int) $a['left']; ?>/<?php echo (int) $a['total']; ?> spots left</span>
	</button>
	<?php
	return trim( ob_get_clean() );
}

/* The two fixed rails, printed in the footer so nothing blocks the page. */
add_action( 'wp_footer', function () {
	if ( ! tdt_slots_should_render() ) { return; }

	$cfg       = tdt_slots_cfg();
	$sponsors  = tdt_slots_sponsors();
	$per_rail  = $cfg['per_rail'];
	$avail     = tdt_slots_availability();

	// Left rail takes the even positions, right rail the odd ones, so a run of
	// two or three sponsors reads as a frame around the page rather than a
	// lopsided column. The right rail always ends with the open-slot card.
	$left = $right = array();
	foreach ( $sponsors as $i => $s ) {
		if ( $i % 2 === 0 ) {
			if ( count( $left ) < $per_rail ) { $left[] = $s; }
		} elseif ( count( $right ) < $per_rail - 1 ) {
			$right[] = $s;
		}
	}
	?>
	<aside class="tdt-rail tdt-rail--l" aria-label="<?php echo $left ? 'Sponsored links' : 'Advertising'; ?>">
		<?php if ( $left ) : ?>
			<p class="tdt-rail__label">Sponsored</p>
			<?php foreach ( $left as $i => $s ) { echo tdt_slots_card( $s, $i * 2 ); } ?>
		<?php else : ?>
			<?php echo tdt_slots_open_card(); ?>
		<?php endif; ?>
	</aside>
	<aside class="tdt-rail tdt-rail--r" aria-label="<?php echo $sponsors ? 'Sponsored links' : 'Advertising'; ?>">
		<?php if ( $right ) : ?><p class="tdt-rail__label">Sponsored</p><?php endif; ?>
		<?php foreach ( $right as $i => $s ) { echo tdt_slots_card( $s, $i * 2 + 1 ); } ?>
		<?php echo tdt_slots_open_card(); ?>
	</aside>

	<div class="tdt-slots-panel" id="tdt-slots-panel" role="dialog" aria-modal="true" aria-labelledby="tdt-slots-panel-t" hidden>
		<div class="tdt-slots-panel__scrim" data-tdt-slots-close="1"></div>
		<div class="tdt-slots-panel__box">
			<button type="button" class="tdt-slots-panel__x" data-tdt-slots-close="1" aria-label="Close">&times;</button>
			<p class="tdt-slots-panel__eyebrow">Sitewide sponsor slot</p>
			<h2 id="tdt-slots-panel-t">Reach designers while they choose what to buy</h2>
			<p class="tdt-slots-panel__lede">Your product sits in the sponsor rail on every page of the site — the directory,
			every tool page, the free tools and the blog.
			Not a banner in one corner of one page.</p>
			<dl class="tdt-slots-panel__facts">
				<div><dt>How it works</dt><dd>Logo, name and one line, in a fixed card outside the content.<?php
					echo tdt_slots_rotates()
						? ' Sponsors take turns every ' . (int) $cfg['rotate'] . ' seconds, so every slot gets the same exposure.'
						: ' There are only ' . (int) $avail['total'] . ' slots, so your card is on screen the whole time, not one of dozens taking turns.';
				?></dd></div>
				<div><dt>What it never does</dt><dd>It never changes a ranking, softens a drawback, buys a listing or removes a competitor.
					Every card is labelled <em>Sponsored</em>. That rule is why the recommendations are worth sponsoring.</dd></div>
				<div><dt>Availability</dt><dd><strong><?php echo (int) $avail['left']; ?> of <?php echo (int) $avail['total']; ?></strong> slots open right now.</dd></div>
			</dl>
			<p class="tdt-slots-panel__price"><strong><?php echo esc_html( tdt_slots_price_label() ); ?></strong><span>founding rate</span></p>
			<a class="tdt-slots-panel__cta" href="<?php echo esc_url( tdt_slots_cta_url() ); ?>">Claim a slot &rarr;</a>
		</div>
	</div>

	<script type="application/json" id="tdt-slots-data"><?php echo wp_json_encode( $sponsors ); ?></script>
	<?php
}, 20 );

/* The narrow-screen strip, above the header where it is seen before anything
   is scrolled. wp_body_open fires immediately after <body>. */
add_action( 'wp_body_open', function () {
	$cfg = tdt_slots_cfg();
	if ( empty( $cfg['strip'] ) || ! tdt_slots_should_render() ) { return; }

	$sponsors = tdt_slots_sponsors();
	$avail    = tdt_slots_availability();

	/* Nothing sold yet: the band is the offer itself, one horizontal banner
	   across the width of the phone. This is the only sponsor surface a phone
	   gets, so it has to be there before the first sponsor is, not after. */
	if ( ! $sponsors ) : ?>
	<div class="tdt-strip tdt-strip--offer">
		<button type="button" class="tdt-banner" data-tdt-slots-open="1">
			<span class="tdt-banner__dot" aria-hidden="true"></span>
			<span class="tdt-banner__main">Your product here</span>
			<span class="tdt-banner__meta"><?php echo (int) $avail['left']; ?> of <?php echo (int) $avail['total']; ?> slots &middot; <?php echo esc_html( tdt_slots_price_label() ); ?></span>
			<span class="tdt-banner__go" aria-hidden="true">&rarr;</span>
		</button>
	</div>
	<?php return; endif; ?>

	<div class="tdt-strip" aria-label="Sponsored links">
		<div class="tdt-strip__track">
			<?php for ( $pass = 0; $pass < 2; $pass++ ) : // duplicated once for a seamless loop ?>
				<button type="button" class="tdt-pill tdt-pill--open" data-tdt-slots-open="1"<?php echo $pass ? ' aria-hidden="true" tabindex="-1"' : ''; ?>>
					<?php echo $avail['left']
						? 'Advertise here &middot; ' . (int) $avail['left'] . ' of ' . (int) $avail['total'] . ' left'
						: 'Sponsored &middot; all ' . (int) $avail['total'] . ' slots taken'; ?>
				</button>
				<?php foreach ( $sponsors as $s ) : ?>
					<a class="tdt-pill" href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="nofollow sponsored noopener"
					   data-app="sponsor/<?php echo esc_attr( $s['slug'] ); ?>"<?php echo $pass ? ' aria-hidden="true" tabindex="-1"' : ''; ?>>
						<?php if ( $s['logo'] ) : ?>
							<img src="<?php echo esc_url( $s['logo'] ); ?>" alt="" width="16" height="16" loading="lazy" decoding="async">
						<?php endif; ?>
						<span><?php echo esc_html( $s['name'] ); ?></span>
					</a>
				<?php endforeach; ?>
			<?php endfor; ?>
		</div>
	</div>
	<?php
} );

/* -------------------------------------------------------------------- CSS */

add_action( 'wp_head', function () {
	if ( ! tdt_slots_should_render() ) { return; }
	$cfg = tdt_slots_cfg();
	?>
<style id="tdt-sponsor-slots">
/* Rails are a column of their own, not an overlay. The body is padded by
   exactly the rail width, so the content narrows and nothing is ever covered
   or scrolled underneath. The width grows with the viewport (a 1600px screen
   can spare more than a 1400px one) and stops at 250px so the cards never turn
   into billboards. Below the breakpoint there are no rails and no padding. */
:root{--tdt-rail:clamp(170px,14%,250px)}
.tdt-rail{display:none}
.tdt-slots-panel[hidden]{display:none}

@media (min-width:<?php echo (int) $cfg['min_width']; ?>px){
  body.tdt-has-rails{padding-left:var(--tdt-rail);padding-right:var(--tdt-rail)}
  .tdt-rail{
    display:flex;flex-direction:column;justify-content:center;gap:10px;
    position:fixed;top:0;bottom:0;width:var(--tdt-rail);z-index:4;
    padding:14px 12px;box-sizing:border-box;
    background:var(--canvas,#F7F7F7);
  }
  /* The reCAPTCHA badge is fixed to the bottom-right corner by Google's own
     stylesheet, which knows nothing about the rail. Move it inside the content. */
  body.tdt-has-rails .grecaptcha-badge{right:calc(var(--tdt-rail) + 10px)!important}
  .tdt-rail--l{left:0;border-right:1px solid var(--line,#E6E6E6)}
  .tdt-rail--r{right:0;border-left:1px solid var(--line,#E6E6E6)}
}

.tdt-rail__label{
  margin:2px 0 0;text-align:center;font-size:9px;font-weight:600;
  letter-spacing:.1em;text-transform:uppercase;color:var(--faint,#71717A);
}

.tdt-rail .tdt-slot,.tdt-rail .tdt-rail__label{margin:0}
.tdt-slot{
  flex:1 1 0;min-height:74px;max-height:186px;
  display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;
  padding:10px 8px;text-align:center;text-decoration:none;cursor:pointer;
  background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:14px;
  font:inherit;color:inherit;
  transition:opacity .3s ease,border-color .18s ease,transform .25s ease,box-shadow .18s ease;
}
.tdt-slot[style*="--slot-tint"]{
  background:
    linear-gradient(0deg,color-mix(in srgb,var(--slot-tint) 5%,transparent),color-mix(in srgb,var(--slot-tint) 5%,transparent)),
    var(--paper,#fff);
}
.tdt-slot:hover,.tdt-slot:focus-visible{
  border-color:var(--accent,#2454FF);transform:translateY(-1px);
  box-shadow:0 6px 16px rgba(17,17,17,.07);
}
.tdt-slot__logo{width:28px;height:28px;border-radius:7px;object-fit:cover;flex:none}
.tdt-slot__name{font-size:12px;font-weight:650;line-height:1.25;color:var(--ink,#171717)}
.tdt-slot__tag{
  font-size:10.5px;line-height:1.3;color:var(--sub,#5A5A63);
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}
.tdt-slot--open{
  border:1.5px dashed var(--sponsored,#7C3AED);
  background:var(--sponsored-bg,#F3E8FF);
}
.tdt-slot--open .tdt-slot__name{color:var(--ink,#171717)}
.tdt-slot--open .tdt-slot__tag{color:var(--ink-2,#3F3F42)}
.tdt-slot--open:hover{border-color:var(--sponsored,#7C3AED);border-style:solid;background:var(--sponsored-bg,#F3E8FF)}
.tdt-slot--open:focus-visible{outline:2px solid var(--sponsored,#7C3AED);outline-offset:2px}
.tdt-slot__spark{color:var(--sponsored,#7C3AED);display:flex}
.tdt-slot--fade{opacity:.15;transform:translateY(3px)}

/* ---- narrow-screen strip — sticky on phones ----
   Always in the flow above the header with position:sticky, so the
   "Your product here" offer (or the sponsor marquee) stays pinned to the top
   while scrolling. It used to sit absolute in the Hostinger theme's empty
   75px band and scroll away; sticky costs ~40px of layout height but keeps
   the only phone sponsor surface visible, which is the point of the
   inventory. Hidden entirely once the side rails take over. */
.tdt-strip{
  background:var(--canvas,#F7F7F7);border-bottom:1px solid var(--line,#E6E6E6);
  overflow:hidden;position:sticky;top:0;z-index:10000;
}
body.hostinger-ai-builder-elementor .tdt-strip,
body.hostinger-ai-builder-gutenberg .tdt-strip{
  position:sticky;top:0;left:0;right:0;z-index:10000;
}
body.admin-bar .tdt-strip{top:32px}
@media (max-width:782px){body.admin-bar .tdt-strip{top:46px}}
@media (min-width:<?php echo (int) $cfg['min_width']; ?>px){.tdt-strip{display:none}}
/* The pill header is itself sticky at top:0 — without an offset it would
   slide underneath the pinned strip. Park it just below the strip on narrow
   screens only (the strip is display:none above the breakpoint). 40px covers
   both the offer banner (~39px) and the marquee (~42px); a 1-2px mismatch
   lands in the header's transparent top padding, so it never covers the pill.
   Specificity beats the design-system .site-header rule; snippet 378 also
   prints later (wp_head 30 vs 10), so this wins on ties too. */
@media (max-width:<?php echo (int) $cfg['min_width'] - 1; ?>px){
  header.site-header{top:40px}
  body.admin-bar header.site-header{top:72px}
}
@media (max-width:782px){
  body.admin-bar header.site-header{top:86px}
}
.tdt-strip__track{
  display:flex;gap:8px;padding:7px 12px;width:max-content;
  animation:tdt-slots-marquee 46s linear infinite;
}
.tdt-strip:hover .tdt-strip__track,.tdt-strip:focus-within .tdt-strip__track{animation-play-state:paused}
@keyframes tdt-slots-marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
/* Scoped, and margins zeroed on purpose: the theme sets a 22px bottom margin on
   every link and button, which otherwise makes this strip half again as tall. */
.tdt-strip .tdt-pill{
  display:inline-flex;align-items:center;gap:6px;flex:none;margin:0;
  padding:5px 11px;border-radius:999px;white-space:nowrap;text-decoration:none;
  background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);
  font-size:11.5px;line-height:1.3;font-weight:600;color:var(--ink,#171717);cursor:pointer;font-family:inherit;
}
.tdt-strip .tdt-pill img{width:16px;height:16px;border-radius:4px;object-fit:cover;margin:0}
.tdt-strip .tdt-pill--open{
  color:var(--ink,#171717);
  border:1.5px solid var(--sponsored,#7C3AED);
  background:var(--sponsored-bg,#F3E8FF);
}
/* The offer banner: one row, full width, tappable anywhere. Sized to sit inside
   the reserved band, and laid out so the meta text is the first thing to go on a
   very narrow phone rather than wrapping the banner onto two lines. */
.tdt-strip--offer{background:var(--sponsored-bg,#F3E8FF);border-bottom:1px solid var(--sponsored,#7C3AED)}
.tdt-strip .tdt-banner{
  display:flex;align-items:center;gap:8px;width:100%;margin:0;
  padding:11px 14px;border:0;background:none;cursor:pointer;
  font-family:inherit;font-size:12.5px;line-height:1.25;text-align:left;color:var(--ink,#171717);
}
.tdt-banner__dot{
  width:7px;height:7px;border-radius:50%;flex:none;
  background:var(--sponsored,#7C3AED);box-shadow:0 0 0 3px color-mix(in srgb,var(--sponsored,#7C3AED) 18%,transparent);
}
.tdt-banner__main{font-weight:700;white-space:nowrap;color:var(--ink,#171717)}
.tdt-banner__meta{
  color:var(--ink-2,#3F3F42);font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1 1 auto;
}
.tdt-banner__go{margin-left:auto;font-weight:700;flex:none;color:var(--sponsored,#7C3AED)}
@media (max-width:359px){ .tdt-banner__meta{display:none} }

@media (prefers-reduced-motion:reduce){
  .tdt-strip{overflow-x:auto}
  .tdt-strip__track{animation:none;width:auto}
  .tdt-slot,.tdt-slot--fade{transition:none;transform:none}
}

/* ---- claim panel ---- */
.tdt-slots-panel{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px}
.tdt-slots-panel__scrim{position:absolute;inset:0;background:rgba(17,17,17,.42);backdrop-filter:blur(2px)}
.tdt-slots-panel__box{
  position:relative;max-width:470px;width:100%;max-height:88vh;overflow:auto;
  background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:20px;
  padding:26px 26px 24px;box-shadow:0 24px 60px rgba(17,17,17,.18);
}
.tdt-slots-panel__x{
  position:absolute;top:12px;right:14px;border:0;background:none;cursor:pointer;
  font-size:26px;line-height:1;color:var(--faint,#71717A);padding:4px 8px;border-radius:8px;
}
.tdt-slots-panel__x:hover{background:var(--canvas,#F7F7F7);color:var(--ink,#171717)}
.tdt-slots-panel__eyebrow{
  margin:0 0 6px;font-size:10.5px;font-weight:700;letter-spacing:.1em;
  text-transform:uppercase;color:var(--sponsored,#7C3AED);
}
.tdt-slots-panel h2{margin:0 0 10px;font-size:21px;line-height:1.25;color:var(--ink,#171717)}
.tdt-slots-panel__lede{margin:0 0 16px;font-size:13.5px;line-height:1.55;color:var(--sub,#5A5A63)}
.tdt-slots-panel__facts{margin:0 0 16px;display:grid;gap:11px}
.tdt-slots-panel__facts dt{font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--sub,#5A5A63);margin-bottom:2px}
.tdt-slots-panel__facts dd{margin:0;font-size:13px;line-height:1.5;color:var(--ink-2,#3F3F42)}
.tdt-slots-panel__facts em{font-style:normal;color:var(--sponsored,#7C3AED);font-weight:600}
.tdt-slots-panel__price{
  margin:0 0 16px;padding:12px 14px;border-radius:12px;background:var(--canvas,#F7F7F7);
  display:flex;flex-direction:column;gap:2px;
}
.tdt-slots-panel__price strong{font-size:19px;color:var(--ink,#171717)}
.tdt-slots-panel__price span{font-size:11.5px;color:var(--sub,#5A5A63)}
.tdt-slots-panel__cta{
  display:flex;align-items:center;justify-content:center;min-height:44px;text-align:center;text-decoration:none;font-weight:650;font-size:14px;line-height:1.2;
  padding:13px 28px;border-radius:999px;background:var(--accent,#2454FF);color:var(--accent-ink,#fff);border:1px solid var(--accent,#2454FF);
  transition:transform .28s var(--ease-spring,cubic-bezier(.16,1,.3,1)),filter .16s,box-shadow .16s;
}
.tdt-slots-panel__cta:hover{filter:brightness(.94);transform:translateY(-1px);box-shadow:0 8px 20px rgba(23,23,23,.16)}
.tdt-slots-panel__cta:active{transform:translateY(0) scale(.985)}
.tdt-slots-panel__cta:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:3px}

/* ---- inventory board ([tdt_sponsor_slots]) ---- */
.tdt-board{margin:28px 0}
.tdt-board__head{display:flex;flex-wrap:wrap;align-items:baseline;gap:10px 16px;margin-bottom:14px}
.tdt-board__count{font-size:14px;font-weight:650;color:var(--ink,#171717)}
.tdt-board__price{font-size:13px;color:var(--sub,#5A5A63)}
.tdt-board__bar{height:6px;border-radius:999px;background:var(--canvas,#F7F7F7);overflow:hidden;margin-bottom:16px}
.tdt-board__bar i{display:block;height:100%;background:var(--sponsored,#7C3AED)}
.tdt-board__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(126px,1fr));gap:10px}
.tdt-board__cell{
  min-height:82px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;
  padding:10px 8px;text-align:center;border-radius:13px;border:1px solid var(--line,#E6E6E6);
  background:var(--paper,#fff);text-decoration:none;
}
.tdt-board__cell--free{
  border:1.5px dashed var(--sponsored,#7C3AED);
  background:var(--sponsored-bg,#F3E8FF);
}
.tdt-board__cell--free small{color:var(--ink-2,#3F3F42)!important}
.tdt-board__cell img{width:26px;height:26px;border-radius:6px;object-fit:cover}
.tdt-board__cell b{font-size:12px;font-weight:650;color:var(--ink,#171717);line-height:1.2}
.tdt-board__cell small{font-size:10.5px;color:var(--sub,#5A5A63);font-weight:600}
.tdt-board__cta{
  display:inline-flex;align-items:center;justify-content:center;min-height:44px;margin-top:16px;padding:13px 28px;border-radius:999px;
  background:var(--accent,#2454FF);color:var(--accent-ink,#fff);border:1px solid var(--accent,#2454FF);text-decoration:none;font-weight:650;font-size:14px;line-height:1.2;
  transition:transform .28s var(--ease-spring,cubic-bezier(.16,1,.3,1)),filter .16s,box-shadow .16s;
}
.tdt-board__cta:hover{filter:brightness(.94);transform:translateY(-1px);box-shadow:0 8px 20px rgba(23,23,23,.16)}
.tdt-board__cta:active{transform:translateY(0) scale(.985)}
.tdt-board__cta:focus-visible{outline:2px solid var(--accent,#2454FF);outline-offset:3px}
	/* Same prose-link leak as the success actions: the board CTA sits inside
	   page content, so pin it off the accent-underline prose link style. */
	.tdt-board__cta,.tdt-board__cta:link,.tdt-board__cta:visited{color:var(--accent-ink,#fff)!important;text-decoration:none!important}
	.tdt-board__cta:hover,.tdt-board__cta:active{color:var(--accent-ink,#fff)!important;text-decoration:none!important}
	.tdt-slots-panel__cta,.tdt-slots-panel__cta:link,.tdt-slots-panel__cta:visited{color:var(--accent-ink,#fff)!important;text-decoration:none!important}
	.tdt-slots-panel__cta:hover,.tdt-slots-panel__cta:active{color:var(--accent-ink,#fff)!important;text-decoration:none!important}
</style>
	<?php
}, 30 );

/* --------------------------------------------------------------------- JS */

add_action( 'wp_footer', function () {
	if ( ! tdt_slots_should_render() ) { return; }
	$cfg = tdt_slots_cfg();
	?>
<script id="tdt-sponsor-slots-js">
(function(){
  var el = document.getElementById('tdt-slots-data');
  var list = [];
  try { list = JSON.parse(el ? el.textContent : '[]') || []; } catch (e) { list = []; }

  /* ---- claim panel ---- */
  var panel = document.getElementById('tdt-slots-panel');
  var lastFocus = null;
  function openPanel(){
    if (!panel) { location.href = '<?php echo esc_js( tdt_slots_cta_url() ); ?>'; return; }
    lastFocus = document.activeElement;
    panel.hidden = false;
    var cta = panel.querySelector('.tdt-slots-panel__cta');
    if (cta) { cta.focus(); }
  }
  function closePanel(){
    if (!panel) { return; }
    panel.hidden = true;
    if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
  }
  document.addEventListener('click', function(e){
    if (e.target.closest('[data-tdt-slots-open]')) { e.preventDefault(); openPanel(); return; }
    if (e.target.closest('[data-tdt-slots-close]')) { e.preventDefault(); closePanel(); }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && panel && !panel.hidden) { closePanel(); }
  });

  /* ---- rotation ----
     Slots outnumber the cards on screen, which is the whole point: 20 can be
     sold against 10 visible. Each tick advances the window by the number of
     visible cards so everyone is seen equally often, and the swap is staggered
     so the rails do not all blink at once. */
  var cards = [].slice.call(document.querySelectorAll('.tdt-rail .tdt-slot:not(.tdt-slot--open)'));
  var every = <?php echo (int) $cfg['rotate']; ?> * 1000;
  if (!cards.length || !every || list.length <= cards.length) { return; }

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var offset = 0;

  function paint(card, s){
    var img  = card.querySelector('.tdt-slot__logo');
    var name = card.querySelector('.tdt-slot__name');
    var tag  = card.querySelector('.tdt-slot__tag');
    card.href = s.url;
    card.setAttribute('data-app', 'sponsor/' + s.slug);
    if (img) { if (s.logo) { img.src = s.logo; img.style.display = ''; } else { img.style.display = 'none'; } }
    if (name) { name.textContent = s.name; }
    if (tag) { tag.textContent = s.tag || ''; }
    if (s.tint) { card.style.setProperty('--slot-tint', s.tint); } else { card.style.removeProperty('--slot-tint'); }
  }

  function tick(){
    if (document.hidden) { return; }              // no work in a background tab
    offset = (offset + cards.length) % list.length;
    cards.forEach(function(card, i){
      var next = list[(offset + i) % list.length];
      if (!next) { return; }
      if (reduce) { paint(card, next); return; }
      setTimeout(function(){
        card.classList.add('tdt-slot--fade');
        setTimeout(function(){
          paint(card, next);
          card.classList.remove('tdt-slot--fade');
        }, 300);
      }, i * 70);
    });
  }

  setInterval(tick, every);
})();
</script>
	<?php
}, 21 );

/* ------------------------------------------------- inventory board shortcode */

/* [tdt_sponsor_slots] — the sales view of the same inventory, for /advertise/.
   Every slot is drawn, taken ones with the sponsor in them, so a vendor can
   see at a glance both what they would be next to and how little is left. */
add_shortcode( 'tdt_sponsor_slots', function ( $atts ) {
	$a = shortcode_atts( array(
		'title' => 'Sitewide sponsor slots',
		'cta'   => 'Claim a slot',
		'href'  => '#tdt-adv-contact',  // the board sits above the inquiry form, so its button scrolls down to it
		'view'  => 'board',   // board = the 20 tiles; card = one price card for the placements grid
	), $atts, 'tdt_sponsor_slots' );

	$cfg      = tdt_slots_cfg();
	$avail    = tdt_slots_availability();
	$sponsors = tdt_slots_sponsors();
	$pct      = $avail['total'] ? round( $avail['taken'] / $avail['total'] * 100 ) : 0;

	/* One price card, shaped like the other placements on /advertise/, so the
	   price is written in exactly one place: the settings screen. */
	if ( 'card' === $a['view'] ) {
		ob_start(); ?>
		<div class="tdt-card tdt-card--sponsored">
			<a class="tdt-card__link" href="#inquiry" data-tdt-placement="slot" style="display:flex;flex-direction:column;height:100%">
				<div class="tdt-card__body">
					<h3 class="tdt-card__title">Sitewide sponsor slot</h3>
					<p class="tdt-card__desc">A card in the sponsor rail on every page of the site &mdash; directory, tool pages, free tools and blog.
					<?php echo tdt_slots_rotates() ? 'Sponsors take turns on screen.' : 'Only ' . (int) $avail['total'] . ' slots exist, so yours is on screen the whole time.'; ?>
					<?php echo (int) $avail['left']; ?> of <?php echo (int) $avail['total']; ?> are open.</p>
					<div class="tdt-stat" style="text-align:left;border-top:1px solid var(--line-2);margin-top:12px;padding-top:12px">
						<b><?php echo esc_html( $cfg['currency'] . number_format_i18n( $cfg['price'] ) ); ?></b><span><?php echo esc_html( $cfg['unit'] ); ?></span>
					</div>
				</div>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}

	ob_start(); ?>
	<div class="tdt-board" id="sponsor-slot">
		<div class="tdt-board__head">
			<span class="tdt-board__count"><?php echo (int) $avail['taken']; ?> of <?php echo (int) $avail['total']; ?> slots taken
				&middot; <?php echo (int) $avail['left']; ?> open</span>
			<span class="tdt-board__price"><?php echo esc_html( tdt_slots_price_label() ); ?> &middot; every page of the site &middot; <?php
				echo tdt_slots_rotates() ? 'rotates every ' . (int) $cfg['rotate'] . 's' : 'always on screen';
			?></span>
		</div>
		<div class="tdt-board__bar"><i style="width:<?php echo (int) $pct; ?>%"></i></div>
		<div class="tdt-board__grid">
			<?php
			for ( $i = 0; $i < $avail['total']; $i++ ) :
				if ( isset( $sponsors[ $i ] ) ) :
					$s = $sponsors[ $i ]; ?>
					<a class="tdt-board__cell" href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="nofollow sponsored noopener">
						<?php if ( $s['logo'] ) : ?><img src="<?php echo esc_url( $s['logo'] ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
						<b><?php echo esc_html( $s['name'] ); ?></b>
						<small>Taken</small>
					</a>
				<?php else : ?>
					<span class="tdt-board__cell tdt-board__cell--free">
						<b>Slot <?php echo (int) ( $i + 1 ); ?></b>
						<small>Available</small>
					</span>
				<?php endif;
			endfor; ?>
		</div>
		<a class="tdt-board__cta" href="<?php echo esc_attr( $a['href'] ); ?>" data-tdt-placement="slot"><?php echo esc_html( $a['cta'] ); ?> &rarr;</a>
	</div>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------ status route */

/* GET /wp-json/tdt/v1/slots — what is sold, what is open, what it costs.
   Everything here is already printed on every page, so it is public: it exists
   so availability can be checked without loading a page, by a buyer, by an AI
   agent reading the site, or by a deploy that needs to prove the post type
   registered. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/slots', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			// Live inventory must never be served from the page cache.
			do_action( 'litespeed_control_set_nocache', 'tdt sponsor slot availability' );

			$cfg  = tdt_slots_cfg();
			$out  = tdt_slots_availability();
			$list = array();
			foreach ( tdt_slots_sponsors() as $s ) {
				$list[] = array( 'name' => $s['name'], 'url' => $s['url'] );
			}
			return array(
				'total'     => $out['total'],
				'taken'     => $out['taken'],
				'left'      => $out['left'],
				'price'     => tdt_slots_price_label(),
				'rotate'    => $cfg['rotate'],
				'enabled'   => (bool) $cfg['enabled'],
				'post_type' => post_type_exists( TDT_SLOT_CPT ),
				'claim'     => tdt_slots_cta_url(),
				'sponsors'  => $list,
			);
		},
	) );
} );

/* ------------------------------------------------------- settings screen */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=tool',
		'Slot Settings',
		'Slot Settings',
		'manage_options',
		'tdt-slot-settings',
		'tdt_slots_settings_screen'
	);
} );

function tdt_slots_settings_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	if ( isset( $_POST['tdt_slots_nonce'] ) && wp_verify_nonce( $_POST['tdt_slots_nonce'], 'tdt_slots_save' ) ) {
		$in  = isset( $_POST['cfg'] ) && is_array( $_POST['cfg'] ) ? wp_unslash( $_POST['cfg'] ) : array();
		$cfg = array(
			'enabled'   => ! empty( $in['enabled'] ) ? 1 : 0,
			'strip'     => ! empty( $in['strip'] ) ? 1 : 0,
			'total'     => (int) ( $in['total'] ?? 6 ),
			'per_rail'  => (int) ( $in['per_rail'] ?? 4 ),
			'rotate'    => (int) ( $in['rotate'] ?? 10 ),
			'currency'  => sanitize_text_field( $in['currency'] ?? '$' ),
			'price'     => (int) ( $in['price'] ?? 79 ),
			'unit'      => sanitize_text_field( $in['unit'] ?? 'per 4 weeks' ),
			'cta_url'   => sanitize_text_field( $in['cta_url'] ?? '/advertise/#sponsor-slot' ),
			'min_width' => (int) ( $in['min_width'] ?? 1400 ),
		);
		update_option( TDT_SLOT_CFG, wp_json_encode( $cfg ) );
		do_action( 'litespeed_purge_all' );
		echo '<div class="notice notice-success is-dismissible"><p>Saved, and the page cache was cleared.</p></div>';
		wp_cache_flush();
	}

	// Read fresh after a save.
	$raw = get_option( TDT_SLOT_CFG, '' );
	$in  = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : $raw;
	$cfg = array_merge( tdt_slots_defaults(), is_array( $in ) ? $in : array() );
	$taken = count( tdt_slots_sponsors() );
	$av = array(
		'total' => (int) $cfg['total'],
		'taken' => min( $taken, (int) $cfg['total'] ),
		'left'  => max( 0, (int) $cfg['total'] - $taken ),
	);
	?>
	<div class="wrap">
		<h1>Sponsor slot settings</h1>
		<p style="max-width:72ch">One product, sold <?php echo (int) $cfg['total']; ?> times: a card in the sponsor rail that shows on
		every page of the site and takes turns with the other sponsors. Right now
		<strong><?php echo (int) $av['taken']; ?></strong> are taken and <strong><?php echo (int) $av['left']; ?></strong> are open.
		Add or remove sponsors under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . TDT_SLOT_CPT ) ); ?>">Sponsor Slots</a>.</p>

		<form method="post">
			<?php wp_nonce_field( 'tdt_slots_save', 'tdt_slots_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Show the rails</th>
					<td>
						<label><input type="checkbox" name="cfg[enabled]" value="1" <?php checked( ! empty( $cfg['enabled'] ) ); ?>> Sponsor rails are live on the site</label>
						<p class="description">Unticking this hides every rail and strip at once, without deleting a single sponsor.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Phone &amp; tablet strip</th>
					<td>
						<label><input type="checkbox" name="cfg[strip]" value="1" <?php checked( ! empty( $cfg['strip'] ) ); ?>> Show the scrolling strip above the header on narrow screens</label>
						<p class="description">There is no room for side rails on a phone. This is how a sponsor is still seen there.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="s-total">Slots for sale</label></th>
					<td>
						<input id="s-total" type="number" name="cfg[total]" min="1" max="60" value="<?php echo (int) $cfg['total']; ?>" class="small-text">
						<p class="description">The denominator in &ldquo;<?php echo (int) $av['left']; ?>/<?php echo (int) $cfg['total']; ?> spots left&rdquo;. Sell more than fit on screen — they rotate.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="s-rail">Cards per rail</label></th>
					<td>
						<input id="s-rail" type="number" name="cfg[per_rail]" min="2" max="8" value="<?php echo (int) $cfg['per_rail']; ?>" class="small-text">
						<p class="description">Visible at once on each side. 5 fits a laptop screen without the cards getting cramped.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="s-rot">Rotate every</label></th>
					<td>
						<input id="s-rot" type="number" name="cfg[rotate]" min="0" max="120" value="<?php echo (int) $cfg['rotate']; ?>" class="small-text"> seconds
						<p class="description">0 stops rotation, and then only the first cards ever show. Rotation is what makes slot 20 worth the same as slot 1.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Price shown</th>
					<td>
						<input type="text" name="cfg[currency]" value="<?php echo esc_attr( $cfg['currency'] ); ?>" size="2">
						<input type="number" name="cfg[price]" min="0" value="<?php echo (int) $cfg['price']; ?>" class="small-text">
						<input type="text" name="cfg[unit]" value="<?php echo esc_attr( $cfg['unit'] ); ?>" size="18">
						<p class="description">Shown in the claim panel and on the /advertise/ board. Currently: <strong><?php echo esc_html( tdt_slots_price_label() ); ?></strong>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="s-cta">Claim link</label></th>
					<td>
						<input id="s-cta" type="text" name="cfg[cta_url]" value="<?php echo esc_attr( $cfg['cta_url'] ); ?>" class="regular-text">
						<p class="description">Where &ldquo;Claim a slot&rdquo; goes. Default is the advertise page, at the board anchor.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="s-mw">Rails appear from</label></th>
					<td>
						<input id="s-mw" type="number" name="cfg[min_width]" min="1100" max="1900" step="20" value="<?php echo (int) $cfg['min_width']; ?>" class="small-text"> px wide
						<p class="description">Below this the rails are not rendered at all, so the content column is never squeezed on a laptop.</p>
					</td>
				</tr>
			</table>
			<p><button type="submit" class="button button-primary">Save settings</button></p>
		</form>

		<hr style="max-width:860px;margin:28px 0 18px">
		<h2>Put the board on the advertise page</h2>
		<p style="max-width:72ch">Paste this shortcode into an Elementor shortcode block on
		<a href="<?php echo esc_url( home_url( '/advertise/' ) ); ?>" target="_blank" rel="noopener">/advertise/</a>. It draws all
		<?php echo (int) $cfg['total']; ?> slots, marks which are taken, and links to the inquiry form.</p>
		<p><code style="padding:8px 12px;display:inline-block;background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px">[tdt_sponsor_slots]</code></p>
		<p style="max-width:72ch;color:#646970">The rules on /advertise/ still hold and are enforced in this code: every card says
		<em>Sponsored</em>, every link is <code>nofollow sponsored</code>, and a slot buys none of the editorial —
		no ranking, no softened drawbacks, no removed competitor.</p>
	</div>
	<?php
}
