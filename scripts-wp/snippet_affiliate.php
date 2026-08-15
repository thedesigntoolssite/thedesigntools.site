// ============================================================
// Affiliate link automation
//
// The problem this solves: 473 tools each have an outbound link, and
// monetising them by hand means editing 473 rows every time a programme is
// joined — then doing it again when a tracking ID changes.
//
// Most affiliate programmes in this niche track with a URL parameter
// (?ref=, ?via=, ?fpr=, ?aff=). So one rule per programme, matched on the
// tool's domain, monetises every matching tool at once.
//
// Precedence is deliberate: a hand-entered tool_affiliate_url ALWAYS wins.
// Rules only fill in where nothing was set by hand, so a bespoke tracking
// link is never silently overwritten.
// ============================================================

if ( ! defined( 'ABSPATH' ) ) { return; }

const TDT_AFF_OPTION = 'tdt_affiliate_rules';

/* Parse the stored rules. One per line:  domain.com | ?ref=yourid
   Blank lines and lines starting with # are ignored so the owner can leave
   notes to themselves in the box. */
function tdt_affiliate_rules() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }

	$raw   = (string) get_option( TDT_AFF_OPTION, '' );
	$rules = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || 0 === strpos( $line, '#' ) ) { continue; }
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( count( $parts ) !== 2 || '' === $parts[0] || '' === $parts[1] ) { continue; }
		$domain = strtolower( preg_replace( '/^www\./i', '', $parts[0] ) );
		$rules[ $domain ] = $parts[1];
	}
	$cache = $rules;
	return $rules;
}

/* Apply a rule's parameter to a URL, preserving any query string the tool's
   own link already carries. */
function tdt_apply_affiliate( $url, $suffix ) {
	$suffix = ltrim( $suffix, '?&' );
	if ( '' === $suffix ) { return $url; }

	// A rule can also be a full replacement URL (some programmes issue a
	// deep-link of their own rather than a parameter).
	if ( 0 === strpos( $suffix, 'http' ) ) { return $suffix; }

	parse_str( $suffix, $add );
	if ( empty( $add ) ) { return $url; }

	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) ) { return $url; }
	$existing = array();
	if ( ! empty( $parts['query'] ) ) { parse_str( $parts['query'], $existing ); }

	// The tool's own parameters win — never clobber something meaningful
	// that was already in the link.
	$merged = array_merge( $add, $existing );

	$rebuilt  = $parts['scheme'] . '://' . $parts['host'];
	// A bare host with no path yields "https://figma.com?ref=x". That is legal
	// but some affiliate systems parse it badly, so normalise to a root slash.
	$rebuilt .= ( isset( $parts['path'] ) && '' !== $parts['path'] ) ? $parts['path'] : '/';
	$rebuilt .= '?' . http_build_query( $merged );
	if ( ! empty( $parts['fragment'] ) ) { $rebuilt .= '#' . $parts['fragment']; }
	return $rebuilt;
}

/* The single place any outbound tool link is resolved. Both the card and the
   single-tool template call this, so behaviour can never drift between them. */
function tdt_outbound_url( $post_id ) {
	$manual = trim( (string) get_post_meta( $post_id, 'tool_affiliate_url', true ) );
	if ( '' !== $manual ) { return $manual; }   // hand-set always wins

	$url = trim( (string) get_post_meta( $post_id, 'tool_url', true ) );
	if ( '' === $url ) { return ''; }

	$rules = tdt_affiliate_rules();
	if ( empty( $rules ) ) { return $url; }

	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$host = preg_replace( '/^www\./i', '', $host );
	if ( '' === $host ) { return $url; }

	// Exact host first, then walk up subdomains so one rule for "adobe.com"
	// also covers "firefly.adobe.com" and "fonts.adobe.com".
	if ( isset( $rules[ $host ] ) ) { return tdt_apply_affiliate( $url, $rules[ $host ] ); }
	$bits = explode( '.', $host );
	while ( count( $bits ) > 2 ) {
		array_shift( $bits );
		$parent = implode( '.', $bits );
		if ( isset( $rules[ $parent ] ) ) { return tdt_apply_affiliate( $url, $rules[ $parent ] ); }
	}
	return $url;
}

/* Is this tool's outbound link monetised? Used to decide whether the card
   needs a disclosure marker. */
function tdt_is_monetised( $post_id ) {
	$manual = trim( (string) get_post_meta( $post_id, 'tool_affiliate_url', true ) );
	if ( '' !== $manual ) { return true; }
	$plain = trim( (string) get_post_meta( $post_id, 'tool_url', true ) );
	return $plain !== '' && tdt_outbound_url( $post_id ) !== $plain;
}

/* ------------------------------------------------------------ admin screen
   Deliberately a plain textarea rather than a repeater UI: the owner is
   non-technical, and one-rule-per-line is the format that survives being
   copy-pasted out of an affiliate dashboard. */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=tool',
		'Affiliate Links',
		'Affiliate Links',
		'manage_options',
		'tdt-affiliate',
		'tdt_affiliate_screen'
	);
} );

function tdt_affiliate_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	if ( isset( $_POST['tdt_aff_nonce'] ) && wp_verify_nonce( $_POST['tdt_aff_nonce'], 'tdt_aff_save' ) ) {
		update_option( TDT_AFF_OPTION, wp_unslash( $_POST['tdt_aff_rules'] ?? '' ) );
		echo '<div class="notice notice-success is-dismissible"><p>Saved. Links update immediately across the site.</p></div>';
		wp_cache_flush();
	}

	$rules = tdt_affiliate_rules();

	// Show how many tools each rule actually covers — the fastest way to spot
	// a typo in a domain, which otherwise fails silently.
	$counts = array();
	if ( $rules ) {
		$q = new WP_Query( array( 'post_type' => 'tool', 'post_status' => 'publish',
			'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
		foreach ( $q->posts as $pid ) {
			$u = (string) get_post_meta( $pid, 'tool_url', true );
			$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
			$h = preg_replace( '/^www\./i', '', $h );
			foreach ( $rules as $domain => $suffix ) {
				if ( $h === $domain || substr( $h, -strlen( '.' . $domain ) ) === '.' . $domain ) {
					$counts[ $domain ] = ( $counts[ $domain ] ?? 0 ) + 1;
				}
			}
		}
		wp_reset_postdata();
	}
	?>
	<div class="wrap">
		<h1>Affiliate Links</h1>
		<p style="max-width:70ch">One rule per line. When a tool's website matches the domain,
		its outbound links get the tracking added automatically &mdash; no need to edit tools one by one.</p>
		<p style="max-width:70ch"><strong>A tool's own Affiliate URL field always wins.</strong>
		Rules only fill in where you haven't set one by hand, so bespoke links are never overwritten.</p>

		<form method="post">
			<?php wp_nonce_field( 'tdt_aff_save', 'tdt_aff_nonce' ); ?>
			<textarea name="tdt_aff_rules" rows="12" style="width:100%;max-width:760px;font-family:ui-monospace,Menlo,monospace;font-size:13px"
				placeholder="webflow.com | ?via=yourid&#10;framer.com | ?via=yourid&#10;notion.so | ?r=yourid&#10;&#10;# lines starting with # are notes"><?php
				echo esc_textarea( get_option( TDT_AFF_OPTION, '' ) );
			?></textarea>
			<p><button type="submit" class="button button-primary">Save rules</button></p>
		</form>

		<?php if ( $rules ) : ?>
			<h2>What these rules cover</h2>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr><th>Domain</th><th>Tracking added</th><th>Tools matched</th></tr></thead>
				<tbody>
				<?php foreach ( $rules as $domain => $suffix ) :
					$n = $counts[ $domain ] ?? 0; ?>
					<tr>
						<td><code><?php echo esc_html( $domain ); ?></code></td>
						<td><code><?php echo esc_html( $suffix ); ?></code></td>
						<td<?php echo 0 === $n ? ' style="color:#b32d2e;font-weight:600"' : ''; ?>>
							<?php echo 0 === $n ? '0 — check the domain is spelled right' : (int) $n; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
