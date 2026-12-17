/**
 * Price Verify — numeric starting price + free-plan flag + verified-date surfacing.
 *
 * Phase 1 of the /tools filter upgrade. tool_price is free text
 * ("Free – $75/editor/mo", "$269/yr or $549 one-time") and cannot drive a
 * price slider or a low-high sort. This adds the machine-readable layer
 * next to it without touching the human string:
 *
 *  - tool_starting_price (number, USD/mo; 0 = free, missing = unknown)
 *  - tool_has_free_plan (bool)
 *  - tool_price_checked (mysql datetime of the last parse/verify)
 *  - tool_price_prev (previous tool_price string, for the "Price changed" badge)
 *
 * verified_at is NOT duplicated here: Link Health (snippet 372) already
 * stores tdt_lh_checked / tdt_lh_status per tool. tdt_verified_badge() below
 * reads those so cards and single pages never drift from the checker.
 *
 * Rules, same as the Platforms (snippet_platform_standardize) and Drawbacks
 * (snippet 393) writers:
 *  - Deterministic parse first, no AI cost. AI only later, if ever.
 *  - Never overwrite a hand-set starting_price (unless ?force=1).
 *  - Never auto-edit published tool_price. Backfill fills the NEW numeric
 *    fields only; the human string is only ever changed by a person.
 *  - Scope is global (cron + admin list views need it everywhere).
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

/* ------------------------------------------------------- deterministic parse */

function tdt_price_parse_starting( $price_str, $model = '' ) {
	$s = trim( (string) $price_str );
	$model = strtolower( trim( (string) $model ) );

	if ( '' === $s ) {
		// Empty string with a free/freemium model still means "starts at 0".
		if ( in_array( $model, array( 'free', 'freemium' ), true ) ) { return 0.0; }
		return null;
	}

	// Explicit free signals win over any number later in the string.
	if ( preg_match( '/^\s*free\b/i', $s ) ) { return 0.0; }
	if ( 'free' === $model && ! preg_match( '/\$/', $s ) ) { return 0.0; }

	// First $ amount in the string. Ranges ("$9 – $25/user/mo") use the low end.
	if ( ! preg_match( '/\$([0-9][0-9,]*(?:\.[0-9]+)?)/', $s, $m ) ) {
		if ( preg_match( '/custom|quote|contact/i', $s ) ) { return null; }
		return null;
	}
	$amount = (float) str_replace( ',', '', $m[1] );

	// Yearly figures are normalised to monthly so the slider compares like
	// with like. One-time prices are kept as-is (documented limitation:
	// a $79 one-time tool sorts next to a $79/mo tool until the plans CPT
	// lands in phase 2).
	if ( preg_match( '/\/\s*y(r|ear)/i', $s ) ) { $amount = round( $amount / 12, 2 ); }

	return $amount;
}

function tdt_price_derive_free_plan( $price_str, $model = '' ) {
	$model = strtolower( trim( (string) $model ) );
	if ( in_array( $model, array( 'free', 'freemium' ), true ) ) { return true; }
	if ( preg_match( '/^\s*free\b/i', (string) $price_str ) ) { return true; }
	return false;
}

/* ------------------------------------------------------- audit counts */

function tdt_price_missing_starting_count() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_starting_price'
		WHERE p.post_type = 'tool' AND p.post_status IN ('publish','draft','pending','future')
		AND ( m.meta_value IS NULL OR TRIM(m.meta_value) = '' )" );
}

function tdt_price_missing_freeplan_count() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_has_free_plan'
		WHERE p.post_type = 'tool' AND p.post_status IN ('publish','draft','pending','future')
		AND ( m.meta_value IS NULL OR TRIM(m.meta_value) = '' )" );
}

/* Link Health stores tdt_lh_checked as a UNIX TIMESTAMP (time()), not a
   mysql datetime — compare numerically or every tool reads as stale. */
function tdt_verified_ts( $id ) {
	$raw = trim( (string) get_post_meta( (int) $id, 'tdt_lh_checked', true ) );
	if ( '' === $raw ) { return 0; }
	if ( is_numeric( $raw ) ) { return (int) $raw; }
	$ts = strtotime( $raw );
	return $ts ? (int) $ts : 0;
}

/* Stale = never checked by Link Health, or checked >30 days ago. Reads the
   checker's own meta so the two can never disagree about what "verified"
   means. */
function tdt_price_stale_verified_count() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tdt_lh_checked'
		WHERE p.post_type = 'tool' AND p.post_status = 'publish'
		AND ( m.meta_value IS NULL OR m.meta_value = '' OR CAST(m.meta_value AS UNSIGNED) < %d )",
		time() - 30 * DAY_IN_SECONDS ) );
}

function tdt_price_audit_counts() {
	return array(
		'no_starting_price' => tdt_price_missing_starting_count(),
		'no_free_plan'      => tdt_price_missing_freeplan_count(),
		'stale_verified'    => tdt_price_stale_verified_count(),
	);
}

/* ------------------------------------------------------- fill one tool (empty-only) */

function tdt_price_fill_empty( $id, $force = false ) {
	$id = (int) $id;
	if ( 'tool' !== get_post_type( $id ) ) { return array( 'id' => $id, 'skipped' => 'not-a-tool' ); }

	$price = (string) get_post_meta( $id, 'tool_price', true );
	$model = (string) get_post_meta( $id, 'tool_pricing_model', true );
	$out   = array( 'id' => $id );

	$cur_start = get_post_meta( $id, 'tool_starting_price', true );
	if ( $force || '' === trim( (string) $cur_start ) ) {
		$parsed = tdt_price_parse_starting( $price, $model );
		if ( null !== $parsed ) {
			update_post_meta( $id, 'tool_starting_price', $parsed );
			$out['starting_price'] = $parsed;
		} else {
			$out['starting_price'] = 'unknown';
		}
	}

	$cur_free = get_post_meta( $id, 'tool_has_free_plan', true );
	if ( $force || '' === trim( (string) $cur_free ) ) {
		// REST booleans must be real true/false (gotcha #13): store '1'/'0'
		// via update_post_meta so the boolean registration stays happy.
		$free = tdt_price_derive_free_plan( $price, $model ) ? '1' : '0';
		update_post_meta( $id, 'tool_has_free_plan', $free );
		$out['has_free_plan'] = $free;
	}

	update_post_meta( $id, 'tool_price_checked', current_time( 'mysql' ) );
	update_post_meta( $id, '_tdt_price_auto', time() ); // deterministic parse, not AI
	// Tried-stamp (success or unknown alike): the batch query skips tried
	// tools so unparseable ones (quote/custom/bundled strings) don't get
	// reprocessed forever. They stay in the audit + "No starting price" view
	// for hand review — the stamp only stops the robot from retrying them.
	update_post_meta( $id, '_tdt_price_tried', time() );
	return $out;
}

/* Going forward: derive on save when the new fields are still empty. Never
   overwrites an explicit value — same rule as the backfill. Also snapshots
   tool_price into tool_price_prev the first time it changes, which is what
   the "Price changed" badge reads (UI phase, not this snippet's display). */
add_action( 'save_post_tool', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_doing_ajax() ) { return; }
	$price = (string) get_post_meta( $post_id, 'tool_price', true );
	$model = (string) get_post_meta( $post_id, 'tool_pricing_model', true );

	if ( '' === trim( (string) get_post_meta( $post_id, 'tool_starting_price', true ) ) && '' !== trim( $price . $model ) ) {
		$parsed = tdt_price_parse_starting( $price, $model );
		if ( null !== $parsed ) { update_post_meta( $post_id, 'tool_starting_price', $parsed ); }
	}
	if ( '' === trim( (string) get_post_meta( $post_id, 'tool_has_free_plan', true ) ) ) {
		update_post_meta( $post_id, 'tool_has_free_plan', tdt_price_derive_free_plan( $price, $model ) ? '1' : '0' );
	}
	$prev = (string) get_post_meta( $post_id, 'tool_price_prev', true );
	if ( '' === $prev && '' !== trim( $price ) ) {
		update_post_meta( $post_id, 'tool_price_prev', $price );
	} elseif ( '' !== $prev && '' !== trim( $price ) && $prev !== $price ) {
		// Keep the FIRST seen value as prev so the badge persists until a
		// human confirms the new price (clears tool_price_prev manually).
		update_post_meta( $post_id, 'tool_price_changed_at', current_time( 'mysql' ) );
	}
} );

/* ------------------------------------------------------- verified badge helper
   Reads Link Health meta directly. UI snippet (329) calls this behind
   function_exists() so cards keep rendering if this snippet is off. */

function tdt_verified_badge( $id ) {
	$status  = (string) get_post_meta( $id, 'tdt_lh_status', true );
	$ts = tdt_verified_ts( $id );
	if ( ! $ts ) { return ''; }
	$days = (int) floor( ( time() - $ts ) / DAY_IN_SECONDS );
	$ago  = 0 === $days ? 'today' : ( 1 === $days ? '1d ago' : $days . 'd ago' );
	if ( in_array( $status, array( 'broken', 'parked', 'moved' ), true ) ) {
		return '<span class="tdt-tag tdt-tag--warn">⚠️ Link ' . esc_html( $status ) . '</span>';
	}
	if ( get_post_meta( $id, 'tool_price_changed_at', true ) ) {
		return '<span class="tdt-tag tdt-tag--warn">⚠️ Price changed</span>';
	}
	return '<span class="tdt-tag tdt-tag--verified">✅ Link checked ' . esc_html( $ago ) . '</span>';
}

/* ------------------------------------------------------- admin REST */

add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt-price/v1', '/audit', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function () {
			return array( 'ok' => true ) + tdt_price_audit_counts();
		},
	) );

	// Bounded batch backfill, same shape as tdt-pf/v1/backfill-batch:
	// processes N tools per call so one request never times out. Fills the
	// NEW numeric fields only; never touches tool_price itself.
	register_rest_route( 'tdt-price/v1', '/backfill-batch', array(
		'methods'             => 'POST',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function ( $r ) {
			$limit = max( 1, min( 25, (int) ( $r['limit'] ?: 15 ) ) );
			$force = ! empty( $r['force'] );
			global $wpdb;
			// Without ?force=1, tools already tried (parsed or unknown) are
			// skipped — otherwise quote/custom strings that will never parse
			// get reprocessed on every call forever.
			$tried_join = $force ? '' : "LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_tdt_price_tried'";
			$tried_where = $force ? '' : 'AND t.meta_value IS NULL';
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_starting_price'
				{$tried_join}
				WHERE p.post_type = 'tool' AND p.post_status IN ('publish','draft','pending','future')
				AND ( m.meta_value IS NULL OR TRIM(m.meta_value) = '' )
				{$tried_where}
				ORDER BY p.ID ASC LIMIT %d", $limit ) );
			$done = array();
			foreach ( $ids as $id ) { $done[] = tdt_price_fill_empty( (int) $id, $force ); }

			// Free-plan flag lags behind on tools that already have a price
			// number but predate the flag: sweep those in the same call.
			$free_ids = array();
			if ( count( $done ) < $limit ) {
				$need = $limit - count( $done );
				$free_ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p
					LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tool_has_free_plan'
					{$tried_join}
					WHERE p.post_type = 'tool' AND p.post_status IN ('publish','draft','pending','future')
					AND ( m.meta_value IS NULL OR TRIM(m.meta_value) = '' )
					{$tried_where}
					ORDER BY p.ID ASC LIMIT %d", $need ) );
				foreach ( $free_ids as $id ) { $done[] = tdt_price_fill_empty( (int) $id, $force ); }
			}
			return array(
				'ok' => true, 'processed' => count( $done ), 'done' => $done,
				'remaining' => tdt_price_audit_counts(),
			);
		},
	) );

	// Single-tool suggest: used by the "Suggest price" button under the
	// Price field. Reads unsaved form values first so it works pre-save.
	register_rest_route( 'tdt-price/v1', '/suggest', array(
		'methods'             => 'POST',
		'permission_callback' => function ( $r ) { return current_user_can( 'edit_post', (int) $r['id'] ) || ( ! $r['id'] && current_user_can( 'edit_posts' ) ); },
		'callback'            => function ( $r ) {
			$price = sanitize_text_field( (string) $r['price'] );
			$model = sanitize_key( (string) $r['model'] );
			if ( '' === $price && '' === $model ) {
				return new WP_Error( 'tdt_price', 'Add the price string or model first.', array( 'status' => 400 ) );
			}
			return array(
				'starting_price' => tdt_price_parse_starting( $price, $model ),
				'has_free_plan'  => tdt_price_derive_free_plan( $price, $model ),
			);
		},
	) );
} );

/* ------------------------------------------------------- admin list views */

add_filter( 'views_edit-tool', function ( $views ) {
	$n = tdt_price_missing_starting_count();
	if ( $n ) {
		$on = ! empty( $_GET['tdt_price_missing'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$views['tdt_price'] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=tool&tdt_price_missing=1' ) ) . '"' . ( $on ? ' class="current"' : '' ) . '>No starting price <span class="count">(' . $n . ')</span></a>';
	}
	return $views;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'tool' !== $q->get( 'post_type' ) || empty( $_GET['tdt_price_missing'] ) ) { return; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$q->set( 'meta_query', array( 'relation' => 'OR',
		array( 'key' => 'tool_starting_price', 'compare' => 'NOT EXISTS' ),
		array( 'key' => 'tool_starting_price', 'value' => '' ),
	) );
} );

/* "Suggest price" button under the Price field. Mirrors tdt_pf_button():
   fills the box for review, owner still presses Update. */
add_action( 'admin_footer-post.php', 'tdt_price_suggest_button' );
add_action( 'admin_footer-post-new.php', 'tdt_price_suggest_button' );
function tdt_price_suggest_button() {
	$s = get_current_screen();
	if ( ! $s || 'tool' !== $s->post_type ) { return; }
	?>
<style>
#tdt-price-suggest{margin-top:8px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
#tdt-price-suggest button{border:1px solid #c3c4c7;background:#fff;border-radius:6px;padding:5px 12px;font-size:13px;cursor:pointer}
#tdt-price-suggest button:hover{border-color:#8c8f94;background:#f6f7f7}
#tdt-price-suggest span{color:#646970;font-size:12px}
</style>
<script>
(function () {
	var priceField = document.querySelector('.acf-field[data-name="tool_price"]');
	var startField = document.querySelector('.acf-field[data-name="tool_starting_price"]');
	var freeField = document.querySelector('.acf-field[data-name="tool_has_free_plan"]');
	if (!priceField || !startField) { return; }
	function val(n) {
		var f = document.querySelector('.acf-field[data-name="' + n + '"]'), el = f && f.querySelector('textarea, input, select');
		return el ? el.value : '';
	}
	var wrap = document.createElement('div'); wrap.id = 'tdt-price-suggest';
	var btn = document.createElement('button'); btn.type = 'button'; btn.textContent = 'Suggest starting price';
	var note = document.createElement('span');
	wrap.appendChild(btn); wrap.appendChild(note);
	(priceField.querySelector('.acf-input') || priceField).appendChild(wrap);
	btn.addEventListener('click', function () {
		btn.disabled = true; note.textContent = 'Parsing…';
		fetch(<?php echo wp_json_encode( esc_url_raw( rest_url( 'tdt-price/v1/suggest' ) ) ); ?>, {
			method: 'POST', credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': <?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?> },
			body: JSON.stringify({ id: <?php echo (int) get_the_ID(); ?>, price: val('tool_price'), model: val('tool_pricing_model') })
		}).then(function (r) { return r.json(); }).then(function (d) {
			if (d && (d.starting_price !== undefined)) {
				var input = startField.querySelector('input');
				if (input && d.starting_price !== null) { input.value = d.starting_price; }
				if (freeField) {
					var toggle = freeField.querySelector('input[type=checkbox]');
					if (toggle) { toggle.checked = !!d.has_free_plan; toggle.dispatchEvent(new Event('change', { bubbles: true })); }
				}
				note.textContent = d.starting_price === null ? 'Could not parse — enter it by hand.' : 'Done — check it, then save.';
			} else { note.textContent = (d && d.message) || 'Something went wrong.'; }
		}).catch(function () { note.textContent = 'Couldn’t reach the site. Try again.'; })
		.finally(function () { btn.disabled = false; });
	});
})();
</script>
	<?php
}
