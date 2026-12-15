/**
 * Tool Compare — a real, server-rendered "X vs Y" table between any two
 * tools, plus a small "Compare" control on every tool page to reach it.
 *
 * Written 15 Sep 2026 alongside the Platforms standardization
 * (snippet_platform_standardize.php), which this depends on: Price,
 * Pricing model, Platforms, Open source and No sign-up are already
 * structured meta on every tool, so the table is assembled from data that
 * already exists rather than hand-written per pair.
 *
 * Page: a real WordPress Page at /compare/ holding [tdt_tool_compare].
 * URL shape: /compare/?a=<slug-or-id>&b=<slug-or-id>. Query-string rather
 * than a pretty /compare/figma-vs-penpot/ rewrite on purpose for v1 — it
 * needs no new rewrite rules, no flush, and no per-pair page to create;
 * a curated set of pretty URLs can redirect into this later once specific
 * pairs prove they get searched for (see 8-SEO-STRATEGY.md).
 *
 * Entry point: tdt_tc_button( $id ) is called from the single-tool hero in
 * snippet_ui.php (329) and the matching Elementor widget in
 * snippet_elementor.php, guarded by function_exists() so both keep working
 * if this snippet is ever deactivated.
 */

/* ============================================================ the button */

function tdt_tc_button( $id ) {
	$slug = get_post_field( 'post_name', $id );
	if ( ! $slug ) { return; }
	?>
	<div class="tdt-compare" data-tool-slug="<?php echo esc_attr( $slug ); ?>" data-tool-title="<?php echo esc_attr( get_the_title( $id ) ); ?>">
		<button type="button" class="tdt-compare__btn" aria-expanded="false">
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3v14M7 17l-4-4M7 17l4-4M17 21V7M17 7l4 4M17 7l-4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
			Compare
		</button>
		<div class="tdt-compare__panel" hidden>
			<label for="tdt-compare-input-<?php echo (int) $id; ?>">Compare <?php echo esc_html( get_the_title( $id ) ); ?> with…</label>
			<input type="text" id="tdt-compare-input-<?php echo (int) $id; ?>" class="tdt-compare__input" placeholder="Search a tool…" autocomplete="off">
			<ul class="tdt-compare__results" hidden></ul>
		</div>
	</div>
	<style>
	.tdt-compare{position:relative;display:inline-block}
	.tdt-compare__btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line,#E6E6E6);background:var(--paper,#fff);color:var(--ink-2,#3F3F42);border-radius:var(--r-sm,8px);padding:6px 12px;font-size:var(--fs-sm,13px);font-weight:var(--fw-semi,600);cursor:pointer}
	.tdt-compare__btn:hover{border-color:var(--accent,#2454FF);color:var(--accent,#2454FF)}
	.tdt-compare__panel{position:absolute;z-index:20;top:calc(100% + 6px);left:0;width:280px;max-width:80vw;background:var(--paper,#fff);border:1px solid var(--line,#E6E6E6);border-radius:var(--r-md,12px);box-shadow:0 8px 24px rgba(0,0,0,.12);padding:12px}
	.tdt-compare__panel label{display:block;font-size:12px;color:var(--ink-2,#3F3F42);margin-bottom:6px}
	.tdt-compare__input{width:100%;box-sizing:border-box;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-sm,8px);padding:8px 10px;font-size:14px}
	.tdt-compare__results{list-style:none;margin:8px 0 0;padding:0;max-height:220px;overflow-y:auto}
	.tdt-compare__results li a{display:flex;align-items:center;gap:8px;padding:7px 6px;border-radius:6px;color:var(--ink,#171717);text-decoration:none;font-size:13px}
	.tdt-compare__results li a:hover{background:var(--wash,#FAFAFB);color:var(--accent,#2454FF)}
	.tdt-compare__results li img{width:18px;height:18px;border-radius:4px;flex:0 0 auto}
	.tdt-compare__empty{font-size:12px;color:var(--ink-2,#3F3F42);padding:6px}
	</style>
	<?php
	tdt_tc_script_once();
}

/* One shared <script> block no matter how many buttons render on the page
   (an archive/related-tools grid could plausibly show several). */
function tdt_tc_script_once() {
	static $done = false;
	if ( $done ) { return; }
	$done = true;
	?>
	<script>
	(function () {
		var endpoint = <?php echo wp_json_encode( esc_url_raw( rest_url( 'tdt/v1/tool-search' ) ) ); ?>;
		var submitUrl = <?php echo wp_json_encode( esc_url_raw( home_url( '/submit-tool/' ) ) ); ?>;
		/* Corrections must never reach the paid form. Flag-off keeps legacy. */
		var suggestUrl = <?php echo wp_json_encode( esc_url_raw( function_exists( 'tdt_journey_flag' ) && tdt_journey_flag( 'correction_links' ) ? home_url( '/suggest-tool/' ) : home_url( '/submit-tool/?suggest=' ) ) ); ?>;

		// Shared by the tool-page popover (.tdt-compare__results, one slot —
		// picking a row jumps straight to /compare/) and the /compare/ picker
		// (.tdt-compare-picker__results, two slots filled by clicking twice).
		// A cold empty box suggests tools worth comparing (same discipline as
		// likeSlug — the current tool page, or slot A once it's picked),
		// falling back to the directory's most-voted when there's no anchor
		// yet; a query with zero matches offers Submit a Tool instead of a
		// dead end, since "the tool I want isn't here" is exactly when that
		// form is useful.
		function query(list, q, excludeSlug, likeSlug) {
			var url = endpoint + '?q=' + encodeURIComponent(q)
				+ (excludeSlug ? '&exclude=' + encodeURIComponent(excludeSlug) : '')
				+ (likeSlug ? '&like=' + encodeURIComponent(likeSlug) : '');
			list.dataset.loading = '1';
			fetch(url).then(function (r) { return r.json(); }).then(function (d) {
				if (list.dataset.loading !== '1') { return; } // a newer keystroke already replaced this request
				render(list, d, q);
			}).catch(function () {
				list.hidden = false;
				list.innerHTML = '<li class="tdt-compare__empty">Couldn’t search right now.</li>';
			});
		}
		function render(list, d, q) {
			var rows = (d && d.results) || [];
			list.hidden = false;
			var html = '';
			if (d && d.suggested && rows.length) {
				html += '<li class="tdt-compare__label">' + (d.basis === 'similar' ? 'Tools like this' : 'Popular tools') + '</li>';
			}
			html += rows.map(function (t) {
				return '<li><a href="#" data-slug="' + t.slug + '" data-title="' + t.title.replace(/"/g, '&quot;') + '">'
					+ (t.thumb ? '<img src="' + t.thumb + '" alt="" loading="lazy">' : '') + '<span>' + t.title.replace(/</g, '&lt;') + '</span></a></li>';
			}).join('');
			if (!rows.length && !d.suggested) {
				html += '<li class="tdt-compare__empty">No match for “' + q.replace(/</g, '&lt;') + '”.'
					+ ' <a href="' + suggestUrl + encodeURIComponent(q) + '">Suggest it for the directory &rarr;</a></li>';
			} else if (!rows.length) {
				html += '<li class="tdt-compare__empty">Nothing to suggest yet.</li>';
			}
			list.innerHTML = html;
		}

		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.tdt-compare__btn');
			document.querySelectorAll('.tdt-compare__panel').forEach(function (p) {
				if (!btn || p !== btn.nextElementSibling) { p.hidden = true; p.closest('.tdt-compare').querySelector('.tdt-compare__btn').setAttribute('aria-expanded', 'false'); }
			});
			if (!btn) { return; }
			var panel = btn.nextElementSibling;
			var open = panel.hidden;
			panel.hidden = !open;
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			// input.focus() below fires the focusin listener just underneath
			// this one, which loads the popular-tools suggestions — no need
			// to also query() here, that would just fire the same request twice.
			if (open) {
				var input = panel.querySelector('.tdt-compare__input');
				if (input) { input.focus(); }
			}
		});
		document.addEventListener('focusin', function (e) {
			if (!e.target.classList.contains('tdt-compare__input') || e.target.value.trim()) { return; }
			var wrap = e.target.closest('.tdt-compare');
			query(wrap.querySelector('.tdt-compare__results'), '', wrap.dataset.toolSlug, wrap.dataset.toolSlug);
		});
		document.addEventListener('input', function (e) {
			if (!e.target.classList.contains('tdt-compare__input')) { return; }
			var input = e.target;
			var wrap = input.closest('.tdt-compare');
			var list = wrap.querySelector('.tdt-compare__results');
			var q = input.value.trim();
			clearTimeout(input._tdtT);
			list.dataset.loading = '0';
			input._tdtT = setTimeout(function () { query(list, q, wrap.dataset.toolSlug, wrap.dataset.toolSlug); }, 220);
		});
		document.addEventListener('click', function (e) {
			var link = e.target.closest('.tdt-compare__results a[data-slug]');
			if (link) {
				e.preventDefault();
				var wrap = link.closest('.tdt-compare');
				window.location.href = '/compare/?a=' + encodeURIComponent(wrap.dataset.toolSlug) + '&b=' + encodeURIComponent(link.dataset.slug);
				return;
			}
			if (e.target.closest('.tdt-compare')) { return; }
			document.querySelectorAll('.tdt-compare__panel:not([hidden])').forEach(function (p) {
				p.hidden = true; p.closest('.tdt-compare').querySelector('.tdt-compare__btn').setAttribute('aria-expanded', 'false');
			});
		});

		// ---- the /compare/ page's own two-box picker (picker markup is
		// printed by the [tdt_tool_compare] shortcode; this file is the one
		// shared script for both surfaces) ----
		var picks = {};
		document.addEventListener('focusin', function (e) {
			if (!e.target.classList.contains('tdt-compare-picker__input') || e.target.value.trim()) { return; }
			var list = document.querySelector('.tdt-compare-picker__results');
			list.dataset.slot = e.target.dataset.slot;
			// Slot B suggests tools like whatever was already picked for slot
			// A; slot A has no anchor yet, so it falls back to popular.
			query(list, '', null, e.target.dataset.slot === 'b' ? picks.a : null);
		});
		document.addEventListener('input', function (e) {
			if (!e.target.classList.contains('tdt-compare-picker__input')) { return; }
			var input = e.target;
			var list = document.querySelector('.tdt-compare-picker__results');
			var q = input.value.trim();
			clearTimeout(input._tdtT);
			list.dataset.loading = '0';
			list.dataset.slot = input.dataset.slot;
			input._tdtT = setTimeout(function () { query(list, q, null, null); }, 220);
		});
		document.addEventListener('click', function (e) {
			var link = e.target.closest('.tdt-compare-picker__results a[data-slug]');
			if (!link) { return; }
			e.preventDefault();
			var list = link.closest('.tdt-compare-picker__results');
			var slot = list.dataset.slot || 'a';
			picks[slot] = link.dataset.slug;
			var input = document.querySelector('.tdt-compare-picker__input[data-slot="' + slot + '"]');
			if (input) { input.value = link.dataset.title; }
			list.hidden = true;
			if (picks.a && picks.b) { window.location.search = '?a=' + encodeURIComponent(picks.a) + '&b=' + encodeURIComponent(picks.b); }
		});
	})();
	</script>
	<style>
	.tdt-compare__label{padding:4px 6px;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--ink-2,#3F3F42)}
	</style>
	<?php
}

/* ============================================================ REST search */

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/tool-search', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$q         = sanitize_text_field( (string) $req->get_param( 'q' ) );
			$exclude   = sanitize_title( (string) $req->get_param( 'exclude' ) );
			$like_ref  = sanitize_text_field( (string) $req->get_param( 'like' ) );
			$not_in    = $exclude ? array_filter( array( tdt_tc_resolve_id( $exclude ) ) ) : array();
			$searching = mb_strlen( $q ) >= 2;
			$basis     = 'popular';
			$out       = array();

			if ( $searching ) {
				$query = new WP_Query( array(
					'post_type'      => 'tool',
					'post_status'    => 'publish',
					's'              => $q,
					'tdt_title_only' => true, // reuses the posts_search filter from snippet_ui.php (329)
					'posts_per_page' => 8,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'post__not_in'   => $not_in,
				) );
				$out = $query->posts;
			} else {
				// Nothing typed yet: suggest tools actually worth comparing
				// rather than an empty box or (previously) just whatever is
				// most-voted sitewide regardless of relevance. "Worth
				// comparing" = shares a discipline with the tool the search
				// was opened from ($like_ref — the current tool page, or
				// slot A once it's picked on /compare/), falling back to
				// the directory's own "Trending" sort only when there's no
				// such anchor yet (e.g. slot A, cold) or it has no siblings.
				$like_id = $like_ref ? tdt_tc_resolve_id( $like_ref ) : 0;
				if ( $like_id ) {
					$terms = get_the_terms( $like_id, 'tool_category' );
					if ( $terms && ! is_wp_error( $terms ) ) {
						$query = new WP_Query( array(
							'post_type'      => 'tool',
							'post_status'    => 'publish',
							'posts_per_page' => 6,
							'tax_query'      => array( array( 'taxonomy' => 'tool_category', 'field' => 'term_id', 'terms' => wp_list_pluck( $terms, 'term_id' ) ) ),
							'meta_key'       => 'tool_votes',
							'orderby'        => array( 'meta_value_num' => 'DESC', 'title' => 'ASC' ),
							'post__not_in'   => array_merge( $not_in, array( $like_id ) ),
						) );
						$out = $query->posts;
						if ( $out ) { $basis = 'similar'; }
					}
				}
				if ( ! $out ) { // no anchor, or its discipline turned up nothing else
					$query = new WP_Query( array(
						'post_type'      => 'tool',
						'post_status'    => 'publish',
						'posts_per_page' => 6,
						'meta_key'       => 'tool_votes',
						'orderby'        => array( 'meta_value_num' => 'DESC', 'title' => 'ASC' ),
						'post__not_in'   => $not_in,
					) );
					$out = $query->posts;
				}
			}
			$rows = array();
			foreach ( $out as $p ) {
				$thumb  = get_the_post_thumbnail_url( $p->ID, 'thumbnail' );
				$rows[] = array(
					'id'    => $p->ID,
					'slug'  => $p->post_name,
					'title' => wp_specialchars_decode( html_entity_decode( get_the_title( $p ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), ENT_QUOTES ),
					'thumb' => $thumb ? $thumb : ( function_exists( 'tdt_logo_url' ) ? tdt_logo_url( get_post_meta( $p->ID, 'tool_url', true ) ) : '' ),
				);
			}
			return array( 'query' => $q, 'suggested' => ! $searching, 'basis' => $basis, 'results' => $rows );
		},
	) );
} );

/* Accepts a numeric ID or a slug — every link this feature generates uses
   slugs, but IDs are accepted too since that's what post__not_in needs and
   what a hand-typed URL might reasonably contain. */
function tdt_tc_resolve_id( $ref ) {
	if ( ctype_digit( (string) $ref ) ) { return (int) $ref; }
	$post = get_page_by_path( sanitize_title( $ref ), OBJECT, 'tool' );
	return $post ? $post->ID : 0;
}

/* ============================================================ unified search
   One endpoint behind the header CMD+K dropdown (and anything else that wants
   instant results): top tools + top posts + top prompts for one query, plus
   the two "see everything" URLs. Title-only matching, same as /tool-search —
   the query here is almost always a product name, and title matching is the
   cheapest predictable way to honour that. No accounts data, no drafts. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/search', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			$q = sanitize_text_field( (string) $req->get_param( 'q' ) );
			if ( mb_strlen( $q ) < 2 ) {
				return array( 'query' => $q, 'tools' => array(), 'posts' => array(), 'prompts' => array() );
			}

			$tools = new WP_Query( array(
				'post_type'      => 'tool',
				'post_status'    => 'publish',
				's'              => $q,
				'tdt_title_only' => true, // posts_search filter from snippet_ui.php (329)
				'posts_per_page' => 5,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			) );
			$tool_rows = array();
			foreach ( $tools->posts as $p ) {
				$thumb = get_the_post_thumbnail_url( $p->ID, 'thumbnail' );
				if ( ! $thumb && function_exists( 'tdt_logo_url' ) ) {
					$thumb = tdt_logo_url( get_post_meta( $p->ID, 'tool_url', true ) );
				}
				$tool_rows[] = array(
					'title' => wp_specialchars_decode( html_entity_decode( get_the_title( $p ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), ENT_QUOTES ),
					'url'   => get_permalink( $p ),
					'thumb' => $thumb ? $thumb : '',
				);
			}

			$posts = new WP_Query( array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				's'              => $q,
				'tdt_title_only' => true,
				'posts_per_page' => 3,
				'no_found_rows'  => true,
			) );
			$post_rows = array();
			foreach ( $posts->posts as $p ) {
				$post_rows[] = array( 'title' => wp_specialchars_decode( html_entity_decode( get_the_title( $p ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), ENT_QUOTES ), 'url' => get_permalink( $p ) );
			}

			$prompts = array();
			if ( post_type_exists( 'prompt' ) ) {
				$pr = new WP_Query( array(
					'post_type'      => 'prompt',
					'post_status'    => 'publish',
					's'              => $q,
					'tdt_title_only' => true,
					'posts_per_page' => 3,
					'no_found_rows'  => true,
				) );
				foreach ( $pr->posts as $p ) {
					$prompts[] = array( 'title' => wp_specialchars_decode( html_entity_decode( get_the_title( $p ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), ENT_QUOTES ), 'url' => get_permalink( $p ) );
				}
			}

			return array(
				'query'         => $q,
				'tools'         => $tool_rows,
				'posts'         => $post_rows,
				'prompts'       => $prompts,
				'tools_url'     => home_url( '/tools/?q=' . rawurlencode( $q ) ),
				'search_url'    => home_url( '/?s=' . rawurlencode( $q ) ),
			);
		},
	) );
} );

/* ============================================================= the page */

add_shortcode( 'tdt_tool_compare', function () {
	$a_ref = sanitize_text_field( wp_unslash( $_GET['a'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$b_ref = sanitize_text_field( wp_unslash( $_GET['b'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$a_id  = $a_ref ? tdt_tc_resolve_id( $a_ref ) : 0;
	$b_id  = $b_ref ? tdt_tc_resolve_id( $b_ref ) : 0;

	ob_start();

	if ( $a_id && $b_id && $a_id !== $b_id && 'publish' === get_post_status( $a_id ) && 'publish' === get_post_status( $b_id ) ) {
		echo tdt_tc_render_table( $a_id, $b_id ); // phpcs:ignore
	} else {
		?>
		<div class="tdt-compare-picker">
			<p>Pick two tools to compare price, platforms, open source status and drawbacks side by side.</p>
			<div class="tdt-compare-picker__row">
				<input type="text" class="tdt-compare-picker__input" data-slot="a" placeholder="First tool…" autocomplete="off">
				<span>vs</span>
				<input type="text" class="tdt-compare-picker__input" data-slot="b" placeholder="Second tool…" autocomplete="off">
			</div>
			<ul class="tdt-compare-picker__results" hidden></ul>
		</div>
		<style>
		.tdt-compare-picker{max-width:640px;margin:0 auto;text-align:center}
		.tdt-compare-picker__row{display:flex;align-items:center;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:16px}
		.tdt-compare-picker__input{flex:1 1 220px;border:1px solid var(--line,#E6E6E6);border-radius:var(--r-sm,8px);padding:10px 12px;font-size:15px}
		.tdt-compare-picker__results{list-style:none;margin:16px 0 0;padding:0;text-align:left}
		.tdt-compare-picker__results li a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:8px;text-decoration:none;color:var(--ink,#171717)}
		.tdt-compare-picker__results li a:hover{background:var(--wash,#FAFAFB);color:var(--accent,#2454FF)}
		.tdt-compare-picker__results li a img{width:18px;height:18px;border-radius:4px}
		</style>
		<?php
		// Wiring lives in tdt_tc_script_once() (printed once below) so both
		// this two-box picker and every tool-page "Compare" button share one
		// fetch/render/suggest-a-tool implementation instead of two copies.
		tdt_tc_script_once();
	}
	return ob_get_clean();
} );

/* ==================================================== the table itself */

function tdt_tc_row( $label, $a_html, $b_html ) {
	return '<div class="tdt-tc-row"><div class="tdt-tc-row__label">' . esc_html( $label ) . '</div>'
		. '<div class="tdt-tc-row__cell">' . $a_html . '</div>'
		. '<div class="tdt-tc-row__cell">' . $b_html . '</div></div>';
}

function tdt_tc_list( $meta ) {
	$items = array_filter( array_map( 'trim', explode( "\n", (string) $meta ) ) );
	if ( ! $items ) { return '<span class="tdt-tc-none">—</span>'; }
	return '<ul>' . implode( '', array_map( function ( $i ) { return '<li>' . esc_html( $i ) . '</li>'; }, $items ) ) . '</ul>';
}

function tdt_tc_yesno( $v ) {
	return $v ? '<span class="tdt-tc-yes">Yes</span>' : '<span class="tdt-tc-no">No</span>';
}

function tdt_tc_render_table( $a_id, $b_id ) {
	$get_all = function ( $id ) {
		return (object) array(
			'id'        => $id,
			'title'     => get_the_title( $id ),
			'url'       => get_permalink( $id ),
			'target'    => function_exists( 'tdt_outbound_url' ) ? tdt_outbound_url( $id ) : get_post_meta( $id, 'tool_url', true ),
			'monetised' => function_exists( 'tdt_is_monetised' ) ? tdt_is_monetised( $id ) : (bool) get_post_meta( $id, 'tool_affiliate_url', true ),
			'thumb'     => get_the_post_thumbnail_url( $id, 'medium' ) ?: ( function_exists( 'tdt_logo_url' ) ? tdt_logo_url( get_post_meta( $id, 'tool_url', true ) ) : '' ),
			'price'     => get_post_meta( $id, 'tool_price', true ),
			'model'     => get_post_meta( $id, 'tool_pricing_model', true ),
			'platforms' => get_post_meta( $id, 'tool_platforms', true ),
			'oss'       => (bool) get_post_meta( $id, 'tool_open_source', true ),
			'nosignup'  => (bool) get_post_meta( $id, 'tool_no_signup', true ),
			'strengths' => get_post_meta( $id, 'tool_strengths', true ),
			'drawbacks' => get_post_meta( $id, 'tool_drawbacks', true ),
			'summary'   => get_post_meta( $id, 'tool_summary', true ),
			'category'  => get_the_terms( $id, 'tool_category' ),
		);
	};
	$a = $get_all( $a_id ); $b = $get_all( $b_id );

	ob_start(); ?>
	<div class="tdt-tc">
		<div class="tdt-tc-head">
			<div></div>
			<div class="tdt-tc-head__tool">
				<?php if ( $a->thumb ) : ?><img src="<?php echo esc_url( $a->thumb ); ?>" alt="" width="48" height="48"><?php endif; ?>
				<h2><a href="<?php echo esc_url( $a->url ); ?>"><?php echo esc_html( $a->title ); ?></a></h2>
				<?php if ( $a->summary ) : ?><p><?php echo esc_html( $a->summary ); ?></p><?php endif; ?>
				<?php if ( $a->target ) : ?><a class="tdt-btn" href="<?php echo esc_url( $a->target ); ?>" target="_blank" rel="<?php echo esc_attr( function_exists( 'tdt_mk_link_rel' ) ? tdt_mk_link_rel( $a->id, $a->monetised ) : 'noopener nofollow sponsored' ); ?>">Visit <?php echo esc_html( $a->title ); ?> &rarr;</a><?php if ( function_exists( 'tdt_affiliate_notice' ) ) { echo tdt_affiliate_notice( $a->monetised ); } // phpcs:ignore ?><?php endif; ?>
			</div>
			<div class="tdt-tc-head__tool">
				<?php if ( $b->thumb ) : ?><img src="<?php echo esc_url( $b->thumb ); ?>" alt="" width="48" height="48"><?php endif; ?>
				<h2><a href="<?php echo esc_url( $b->url ); ?>"><?php echo esc_html( $b->title ); ?></a></h2>
				<?php if ( $b->summary ) : ?><p><?php echo esc_html( $b->summary ); ?></p><?php endif; ?>
				<?php if ( $b->target ) : ?><a class="tdt-btn" href="<?php echo esc_url( $b->target ); ?>" target="_blank" rel="<?php echo esc_attr( function_exists( 'tdt_mk_link_rel' ) ? tdt_mk_link_rel( $b->id, $b->monetised ) : 'noopener nofollow sponsored' ); ?>">Visit <?php echo esc_html( $b->title ); ?> &rarr;</a><?php if ( function_exists( 'tdt_affiliate_notice' ) ) { echo tdt_affiliate_notice( $b->monetised ); } // phpcs:ignore ?><?php endif; ?>
			</div>
		</div>

		<?php
		echo tdt_tc_row( 'Price', $a->price ? esc_html( $a->price ) : '<span class="tdt-tc-none">—</span>', $b->price ? esc_html( $b->price ) : '<span class="tdt-tc-none">—</span>' ); // phpcs:ignore
		echo tdt_tc_row( 'Pricing model', esc_html( ucfirst( $a->model ) ) ?: '<span class="tdt-tc-none">—</span>', esc_html( ucfirst( $b->model ) ) ?: '<span class="tdt-tc-none">—</span>' ); // phpcs:ignore
		echo tdt_tc_row( 'Platforms', $a->platforms ? esc_html( $a->platforms ) : '<span class="tdt-tc-none">Not checked yet</span>', $b->platforms ? esc_html( $b->platforms ) : '<span class="tdt-tc-none">Not checked yet</span>' ); // phpcs:ignore
		echo tdt_tc_row( 'Open source', tdt_tc_yesno( $a->oss ), tdt_tc_yesno( $b->oss ) ); // phpcs:ignore
		echo tdt_tc_row( 'No sign-up required', tdt_tc_yesno( $a->nosignup ), tdt_tc_yesno( $b->nosignup ) ); // phpcs:ignore
		echo tdt_tc_row( 'Strengths', tdt_tc_list( $a->strengths ), tdt_tc_list( $b->strengths ) ); // phpcs:ignore
		echo tdt_tc_row( 'Keep in mind', tdt_tc_list( $a->drawbacks ), tdt_tc_list( $b->drawbacks ) ); // phpcs:ignore — matches the single-tool page's relabelled heading, 16 Sep 2026
		?>
	</div>
	<div class="tdt-tc-swap"><a href="<?php echo esc_url( add_query_arg( array( 'a' => '' ), remove_query_arg( array( 'a', 'b' ) ) ) ); ?>compare/">Compare different tools</a></div>
	<style>
	.tdt-tc{border:1px solid var(--line,#E6E6E6);border-radius:var(--r-lg,16px);overflow:hidden;background:var(--paper,#fff)}
	.tdt-tc-head{display:grid;grid-template-columns:140px 1fr 1fr;border-bottom:1px solid var(--line,#E6E6E6)}
	.tdt-tc-head__tool{padding:20px;text-align:center;border-left:1px solid var(--line,#E6E6E6)}
	.tdt-tc-head__tool img{border-radius:10px;margin-bottom:8px}
	.tdt-tc-head__tool h2{margin:0 0 6px;font-size:18px}
	.tdt-tc-head__tool h2 a{color:var(--ink,#171717);text-decoration:none}
	.tdt-tc-head__tool p{margin:0 0 10px;font-size:13px;color:var(--ink-2,#3F3F42)}
	.tdt-tc-row{display:grid;grid-template-columns:140px 1fr 1fr;border-bottom:1px solid var(--line,#E6E6E6)}
	.tdt-tc-row:last-child{border-bottom:none}
	.tdt-tc-row__label{padding:14px 16px;font-size:13px;font-weight:var(--fw-semi,600);color:var(--ink-2,#3F3F42);background:var(--wash,#FAFAFB)}
	.tdt-tc-row__cell{padding:14px 16px;font-size:14px;border-left:1px solid var(--line,#E6E6E6)}
	.tdt-tc-row__cell ul{margin:0;padding-left:18px}
	.tdt-tc-row__cell li{margin-bottom:4px}
	.tdt-tc-yes{color:#1a7f37;font-weight:600}
	.tdt-tc-no{color:var(--ink-2,#3F3F42)}
	.tdt-tc-none{color:var(--ink-2,#3F3F42)}
	.tdt-tc-swap{text-align:center;margin-top:16px}
	.tdt-tc-swap a{color:var(--accent,#2454FF);font-size:14px}
	@media (max-width:640px){
	.tdt-tc-head,.tdt-tc-row{grid-template-columns:1fr 1fr}
	.tdt-tc-row__label{grid-column:1/-1;background:var(--ink,#171717);color:#fff}
	}
	</style>
	<?php
	return ob_get_clean();
}

/* ==================================================== SEO title override */

add_filter( 'pre_get_document_title', function ( $title ) {
	if ( ! is_page() || ! has_shortcode( get_post()->post_content ?? '', 'tdt_tool_compare' ) ) { return $title; }
	$a = tdt_tc_resolve_id( sanitize_text_field( wp_unslash( $_GET['a'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$b = tdt_tc_resolve_id( sanitize_text_field( wp_unslash( $_GET['b'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $a && $b ) {
		return get_the_title( $a ) . ' vs ' . get_the_title( $b ) . ' — compare price, platforms & drawbacks | The Design Tools';
	}
	return $title;
}, 20 );
