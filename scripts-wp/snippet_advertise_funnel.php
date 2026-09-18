<?php
/**
 * TDT Advertise Funnel — styles and the animated AI-answer demo for /advertise/.
 *
 * The page copy itself is NOT in this file. It lives in the /advertise/
 * Elementor text-editor widget (page 1409), so wording is edited in Elementor.
 * This snippet only supplies:
 *
 *   1. The CSS for the funnel sections (.tdt-adv-*), printed on /advertise/ only.
 *   2. [tdt_ai_demo] — the "someone asks an AI, it cites us, they land on a
 *      sponsored card" illustration. Every visible string is a shortcode
 *      attribute, so it is edited in the same Elementor widget:
 *
 *      [tdt_ai_demo question="…" intro="…"
 *         items="Maze: unmoderated tests|Lyssna: …|Dovetail: …"
 *         page="thedesigntools.site/discipline/digital-product-design/"]
 *
 * Honesty rule: the demo is labelled as an illustration. Never change the
 * caption into a claim that an AI assistant recommends us or a sponsor.
 *
 * Styles only use the site tokens (--ink, --paper, --accent…), so dark mode
 * comes for free from snippet 9.
 *
 * Deploy: python3 scripts-wp/deploy_new_snippet.py --name "Advertise Funnel" \
 *         --file scripts-wp/snippet_advertise_funnel.php \
 *         --probe advertise https://thedesigntools.site/advertise/
 */

if ( ! defined( 'ABSPATH' ) ) { return; }

function tdt_adv_is_page() {
	return is_page( 'advertise' );
}

add_action( 'wp_head', function () {
	if ( ! tdt_adv_is_page() ) { return; }
	?>
<style id="tdt-adv-funnel">
.tdt-adv{--adv-r:14px}
.tdt-adv h1,.tdt-adv h2,.tdt-adv h3{font-family:var(--font-display);letter-spacing:var(--ls-heading,-.022em);line-height:1.2;margin:0;color:var(--ink);text-wrap:balance}
.tdt-adv p{margin:0}
.tdt-adv-eyebrow{display:inline-flex;gap:8px;align-items:center;font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--sub)}
.tdt-adv-tag{background:color-mix(in srgb,var(--sponsored) 10%,transparent);color:var(--sponsored);border-radius:999px;padding:3px 9px;font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
.tdt-adv-sec{padding:64px 0 0;margin-top:64px;border-top:1px solid var(--line-2)}
/* #inquiry and #placements are jump targets (hero CTAs, price cards, the
   slot board). Without this, the sticky header pill (--header-h, set by the
   site's own JS) lands on top of the section heading after the jump —
   confirmed on mobile, where the pill is proportionally taller. */
#inquiry,#placements{scroll-margin-top:calc(var(--header-h,74px) + 16px)}
.tdt-adv-shead{max-width:640px;margin:0 0 32px}
.tdt-adv-shead h2{font-size:clamp(24px,3vw,32px);margin-top:8px}
.tdt-adv-shead p{color:var(--sub);margin-top:10px;font-size:16px;line-height:1.55}
.tdt-adv a.tdt-adv-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 20px;border-radius:999px;font-weight:600;font-size:14px;text-decoration:none;border:1px solid transparent;margin:0;line-height:1.2}
.tdt-adv a.tdt-adv-btn--primary{background:var(--accent);color:var(--accent-ink)}
.tdt-adv a.tdt-adv-btn--ghost{border-color:var(--control-line);color:var(--ink);background:var(--paper)}
.tdt-adv a.tdt-adv-btn:focus-visible{outline:2px solid var(--accent);outline-offset:3px}

/* hero */
.tdt-adv-hero{display:grid;grid-template-columns:1fr 1.05fr;gap:56px;align-items:center;margin-top:12px}
.tdt-adv-hero h1{font-size:clamp(34px,4.6vw,52px);letter-spacing:var(--ls-display,-.035em);line-height:1.06;margin:14px 0 18px}
.tdt-adv-lede{font-size:17px;color:var(--ink-2);max-width:48ch;margin-bottom:26px!important;line-height:1.6}
.tdt-adv-cta{display:flex;flex-wrap:wrap;gap:10px}
.tdt-adv ul.tdt-adv-trust{list-style:none;padding:0;margin:26px 0 0;display:flex;flex-direction:column;gap:6px;font-size:13px;color:var(--sub)}
.tdt-adv-trust li{margin:0}
.tdt-adv-trust li::before{content:"✓";color:var(--free);font-weight:700;margin-right:8px}

/* AI demo */
.tdt-aid{position:relative}
.tdt-aid-stage{position:relative;padding-bottom:170px}
.tdt-aid-chat{background:var(--paper);border:1px solid var(--line);border-radius:18px;box-shadow:0 24px 60px -30px rgba(0,0,0,.28);overflow:hidden}
.tdt-aid-top{display:flex;align-items:center;gap:8px;padding:12px 16px;border-bottom:1px solid var(--line-2);font-size:12px;color:var(--sub)}
.tdt-aid-dots{display:flex;gap:5px}.tdt-aid-dots i{width:9px;height:9px;border-radius:50%;background:var(--line)}
.tdt-aid-top b{font-weight:600;color:var(--ink-2);margin-left:6px}
.tdt-aid-body{padding:20px 20px 64px;min-height:400px;display:flex;flex-direction:column;gap:14px}
.tdt-aid-q{align-self:flex-end;background:var(--wash);border:1px solid var(--line-2);border-radius:16px 16px 4px 16px;padding:10px 14px;max-width:85%;font-size:14px;min-height:42px;color:var(--ink)}
.tdt-aid-caret{display:inline-block;width:2px;height:1em;background:var(--ink);vertical-align:-2px;margin-left:1px;animation:tdtAidBlink 1s steps(1) infinite}
@keyframes tdtAidBlink{50%{opacity:0}}
.tdt-aid-status{font-size:12.5px;color:var(--sub);display:flex;align-items:center;gap:8px;min-height:18px}
.tdt-aid-spin{width:12px;height:12px;border:2px solid var(--line);border-top-color:var(--accent);border-radius:50%;animation:tdtAidSpin .8s linear infinite}
@keyframes tdtAidSpin{to{transform:rotate(360deg)}}
.tdt-aid-status .site{color:var(--ink-2);font-weight:600}
.tdt-aid-a{font-size:14px;color:var(--ink-2);line-height:1.55}
.tdt-aid-a p{margin:0 0 8px}
.tdt-adv ol.tdt-aid-list{margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px}
.tdt-aid-list li{margin:0}
.tdt-aid-list b{color:var(--ink)}
.tdt-aid-cite{display:inline-flex;align-items:center;justify-content:center;min-width:17px;height:17px;padding:0 4px;border-radius:5px;background:color-mix(in srgb,var(--accent) 12%,transparent);color:var(--accent);font-size:10px;font-weight:700;vertical-align:1px;margin-left:4px}
.tdt-aid-sources{display:flex;gap:8px;flex-wrap:wrap}
.tdt-aid-src{display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:10px;padding:7px 10px;font-size:12px;background:var(--paper);color:var(--ink);transition:border-color .3s,box-shadow .3s;line-height:1.3}
.tdt-aid-fav{width:18px;height:18px;border-radius:5px;background:var(--accent);flex:none}
.tdt-aid-fav--g{background:var(--line)}
.tdt-aid-src small{display:block;color:var(--sub);font-size:11px}
.tdt-aid-src.is-hl{border-color:var(--accent);box-shadow:0 0 0 3px color-mix(in srgb,var(--accent) 15%,transparent)}
.tdt-aid-fade{transition:opacity .45s ease,transform .45s ease}
.tdt-aid.is-playing .tdt-aid-fade:not(.is-in){opacity:0;transform:translateY(6px)}
.tdt-aid-landing{position:absolute;right:-24px;bottom:0;width:72%;background:var(--paper);border:1px solid var(--line);border-radius:14px;box-shadow:0 30px 60px -24px rgba(0,0,0,.35);overflow:hidden}
.tdt-aid-bar{font-size:11px;color:var(--sub);padding:8px 12px;border-bottom:1px solid var(--line-2);background:var(--wash);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tdt-aid-inner{padding:12px;display:flex;flex-direction:column;gap:8px}
.tdt-aid-row{height:8px;border-radius:4px;background:var(--line-2)}
.tdt-aid-sp{border:1.5px solid var(--sponsored);border-radius:10px;padding:10px 12px;display:flex;gap:10px;align-items:center;background:color-mix(in srgb,var(--sponsored) 5%,transparent);line-height:1.35}
.tdt-aid-logo{width:30px;height:30px;border-radius:8px;border:1.5px dashed var(--sponsored);flex:none}
.tdt-aid-sp b{font-size:13px;display:block;color:var(--ink)}
.tdt-aid-sp small{font-size:11px;color:var(--sub)}
.tdt-aid-sp .tdt-adv-tag{margin-left:auto}
.tdt-aid-foot{display:flex;justify-content:space-between;align-items:center;margin-top:14px;font-size:12px;color:var(--sub);gap:12px}
.tdt-adv button.tdt-aid-replay{background:none;border:1px solid var(--control-line);border-radius:999px;padding:5px 12px;font:inherit;font-size:12px;color:var(--ink-2);cursor:pointer;margin:0;line-height:1.3;box-shadow:none}

/* three steps */
.tdt-adv-path{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.tdt-adv-step{background:var(--paper);border:1px solid var(--line);border-radius:var(--adv-r);padding:24px}
.tdt-adv-ill{height:70px;margin-bottom:16px;border-radius:10px;background:var(--wash);border:1px solid var(--line-2);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--sub)}
.tdt-adv-pill{border:1px solid var(--line);background:var(--paper);border-radius:999px;padding:4px 10px}
.tdt-adv-pill--sp{border-color:var(--sponsored);color:var(--sponsored)}
.tdt-adv-n{font-family:var(--font-display);font-size:13px;font-weight:700;color:var(--accent)}
.tdt-adv-step h3{font-size:19px;margin:8px 0 6px}
.tdt-adv-step p{color:var(--sub);font-size:14px;line-height:1.55}

/* pillars */
.tdt-adv-pillars{display:grid;grid-template-columns:repeat(3,1fr);gap:28px}
.tdt-adv-ic{width:40px;height:40px;border-radius:10px;background:color-mix(in srgb,var(--accent) 9%,transparent);color:var(--accent);display:flex;align-items:center;justify-content:center;margin-bottom:14px}
/* The three pillar icons are drawn here, in the PHP-owned stylesheet, rather
   than as inline <svg> in the Elementor widget content — the Elementor save
   path silently strips <svg>/<path>/<circle> tags (confirmed 2026-09-18: an
   edit that only added an anchor elsewhere in the same field also erased
   these icons), so raw SVG markup there doesn't survive future edits. A
   mask-image data URI is immune to that and still tints with currentColor. */
.tdt-adv-ic::before{content:"";display:block;width:20px;height:20px;background:currentColor;
  -webkit-mask-size:contain;mask-size:contain;-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;
  -webkit-mask-position:center;mask-position:center}
.tdt-adv-pillar:nth-of-type(1) .tdt-adv-ic::before{-webkit-mask-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>');mask-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>')}
.tdt-adv-pillar:nth-of-type(2) .tdt-adv-ic::before{-webkit-mask-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v3M12 18v3M3 12h3M18 12h3M6 6l2 2M16 16l2 2M6 18l2-2M16 8l2-2"/><circle cx="12" cy="12" r="3"/></svg>');mask-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v3M12 18v3M3 12h3M18 12h3M6 6l2 2M16 16l2 2M6 18l2-2M16 8l2-2"/><circle cx="12" cy="12" r="3"/></svg>')}
.tdt-adv-pillar:nth-of-type(3) .tdt-adv-ic::before{-webkit-mask-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>');mask-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>')}
.tdt-adv-pillar h3{font-size:19px;margin-bottom:8px}
.tdt-adv-pillar p{color:var(--ink-2);font-size:14.5px;line-height:1.6}
/* Hero: quiet text link for a returning advertiser, distinct from the two
   primary CTA pills so first-time visitors still see exactly two choices. */
.tdt-adv-signin{margin:14px 0 0;font-size:13px}
.tdt-adv-signin a{color:var(--sub);text-decoration:underline;text-underline-offset:2px}
.tdt-adv-signin a:hover{color:var(--accent)}
.tdt-adv code{font-size:12px;background:var(--wash);border:1px solid var(--line-2);border-radius:5px;padding:1px 5px;color:var(--ink)}

/* facts */
.tdt-adv-facts{display:grid;grid-template-columns:repeat(4,1fr);background:var(--paper);border:1px solid var(--line);border-radius:var(--adv-r)}
.tdt-adv-fact{padding:24px;border-right:1px solid var(--line-2)}
.tdt-adv-fact:last-child{border-right:0}
.tdt-adv-fact b{display:block;font-family:var(--font-display);font-size:30px;letter-spacing:-.02em;color:var(--ink);font-variant-numeric:tabular-nums}
.tdt-adv-fact span{font-size:13px;color:var(--sub)}
.tdt-adv-honest{margin-top:16px;background:var(--paper);border:1px solid var(--line);border-radius:var(--adv-r);padding:18px 20px;font-size:14.5px;color:var(--ink-2);line-height:1.6}
.tdt-adv-honest b{color:var(--ink)}

/* placements heading inside the existing block */
.tdt-adv-launch{margin-bottom:24px}

/* how it works */
.tdt-adv-how{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid var(--line);border-radius:var(--adv-r);background:var(--paper);overflow:hidden}
.tdt-adv-how > div{padding:24px;border-right:1px solid var(--line-2)}
.tdt-adv-how > div:last-child{border-right:0}
.tdt-adv-t{font-size:11px;color:var(--sub);font-weight:600;text-transform:uppercase;letter-spacing:.06em}
.tdt-adv-how h3{font-size:17px;margin:8px 0 6px}
.tdt-adv-how p{font-size:14px;color:var(--sub);line-height:1.55}

/* faq */
.tdt-adv details{background:var(--paper);border:1px solid var(--line);border-radius:12px;margin:0 0 8px}
.tdt-adv summary{cursor:pointer;padding:16px 20px;font-weight:600;list-style:none;display:flex;justify-content:space-between;gap:12px;color:var(--ink)}
.tdt-adv summary::-webkit-details-marker{display:none}
.tdt-adv summary::after{content:"+";color:var(--sub);font-weight:400;font-size:20px;line-height:1}
.tdt-adv details[open] summary::after{content:"–"}
.tdt-adv details p{padding:0 20px 18px;color:var(--ink-2);font-size:14.5px;max-width:70ch;line-height:1.6}

/* final cta */
.tdt-adv-final{background:var(--solid);color:var(--solid-ink);border-radius:20px;padding:44px;display:flex;justify-content:space-between;align-items:center;gap:24px;flex-wrap:wrap;margin-bottom:28px}
.tdt-adv .tdt-adv-final h2{font-size:clamp(22px,3vw,30px);color:var(--solid-ink)}
.tdt-adv-final p{color:var(--solid-ink);opacity:.72;margin-top:8px!important}

/* Picking a placement card jumps to the form below and pre-selects it —
   the select briefly glows so it's obvious the click actually did something,
   since the scroll itself happens too fast to register as feedback. */
#adv-placement.tdt-adv-picked{animation:tdtAdvPick 1.1s ease-out}
@keyframes tdtAdvPick{0%{box-shadow:0 0 0 4px color-mix(in srgb,var(--accent) 35%,transparent);border-color:var(--accent)}100%{box-shadow:none}}
@media (prefers-reduced-motion:reduce){ #adv-placement.tdt-adv-picked{animation:none} }

@media (max-width:860px){
  .tdt-adv-hero{grid-template-columns:1fr;gap:40px}
  .tdt-adv-path,.tdt-adv-pillars,.tdt-adv-how{grid-template-columns:1fr}
  .tdt-adv-how > div{border-right:0;border-bottom:1px solid var(--line-2)}
  .tdt-adv-how > div:last-child{border-bottom:0}
  .tdt-adv-facts{grid-template-columns:repeat(2,1fr)}
  .tdt-adv-fact:nth-child(2){border-right:0}
  .tdt-adv-fact:nth-child(-n+2){border-bottom:1px solid var(--line-2)}
  .tdt-aid-stage{padding-bottom:0}
  .tdt-aid-landing{position:relative;right:auto;bottom:auto;width:100%;margin-top:12px}
  .tdt-aid-body{padding-bottom:20px;min-height:0}
  .tdt-adv-final{padding:28px}
  .tdt-adv-sec{padding-top:48px;margin-top:48px}
}
@media (prefers-reduced-motion:reduce){
  .tdt-aid-caret,.tdt-aid-spin{animation:none}
  .tdt-aid-fade{transition:none}
}
</style>
	<?php
}, 20 );

/* Live figures for the "Facts" row, so the page never states a stale number:
 * [tdt_adv_count what="tools"] (published tools, same count llms.txt uses),
 * [tdt_adv_count what="disciplines"], [tdt_adv_count what="slots"]. */
add_shortcode( 'tdt_adv_count', function ( $atts ) {
	$what = shortcode_atts( array( 'what' => 'tools' ), $atts, 'tdt_adv_count' )['what'];
	if ( 'slots' === $what ) {
		return function_exists( 'tdt_slots_cfg' ) ? (string) (int) tdt_slots_cfg()['total'] : '6';
	}
	if ( 'disciplines' === $what ) {
		$n = wp_count_terms( array( 'taxonomy' => 'tool_category', 'parent' => 0, 'hide_empty' => true ) );
		return is_wp_error( $n ) ? '9' : (string) (int) $n;
	}
	return number_format_i18n( (int) wp_count_posts( 'tool' )->publish );
} );

add_shortcode( 'tdt_ai_demo', function ( $atts ) {
	$a = shortcode_atts( array(
		'question' => 'What are the best tools for UX research on a small budget?',
		'intro'    => 'For a small team on a budget, these come up most in independent reviews:',
		'items'    => 'Maze: unmoderated tests, has a free plan|Lyssna: quick preference and five-second tests|Dovetail: tagging and synthesis of findings',
		'page'     => 'thedesigntools.site/discipline/digital-product-design/',
		'source'   => 'UX research tools, with drawbacks',
		'caption'  => 'An illustration of how it works, not a recording of a real answer.',
	), $atts, 'tdt_ai_demo' );

	$items = array_filter( array_map( 'trim', explode( '|', $a['items'] ) ) );
	$li    = '';
	$n     = 0;
	foreach ( $items as $item ) {
		$n++;
		$parts = array_map( 'trim', explode( ':', $item, 2 ) );
		$name  = '<b>' . esc_html( $parts[0] ) . '</b>';
		$rest  = isset( $parts[1] ) ? ': ' . esc_html( $parts[1] ) : '';
		$cite  = ( $n === count( $items ) && $n > 1 ) ? 2 : 1;
		$li   .= '<li class="tdt-aid-fade">' . $name . $rest . '<span class="tdt-aid-cite">' . $cite . '</span></li>';
	}

	$site_status = 'Read 2 sources, including <span class="site">thedesigntools.site</span>';

	// Resting state is the finished answer (readable with no JS, and in
	// thumbnails); the script replays it once when it scrolls into view.
	return '<div class="tdt-aid" data-question="' . esc_attr( $a['question'] ) . '" role="img" aria-label="' . esc_attr( 'Illustration: someone asks an AI assistant "' . $a['question'] . '", the assistant cites thedesigntools.site, and the visitor lands on a page with a sponsored card.' ) . '">'
		. '<div class="tdt-aid-stage"><div class="tdt-aid-chat">'
		. '<div class="tdt-aid-top"><span class="tdt-aid-dots"><i></i><i></i><i></i></span><b>AI assistant</b></div>'
		. '<div class="tdt-aid-body">'
		. '<div class="tdt-aid-q"><span class="tdt-aid-qtext">' . esc_html( $a['question'] ) . '</span><span class="tdt-aid-caret" hidden></span></div>'
		. '<div class="tdt-aid-status tdt-aid-fade"><span class="tdt-aid-spin" hidden></span><span class="tdt-aid-stext">' . $site_status . '</span></div>'
		. '<div class="tdt-aid-a tdt-aid-fade"><p>' . esc_html( $a['intro'] ) . '</p><ol class="tdt-aid-list">' . $li . '</ol></div>'
		. '<div class="tdt-aid-sources tdt-aid-fade"><div class="tdt-aid-src is-hl"><span class="tdt-aid-fav"></span><div>thedesigntools.site<small>' . esc_html( $a['source'] ) . '</small></div></div><div class="tdt-aid-src"><span class="tdt-aid-fav tdt-aid-fav--g"></span><div>another-source.com<small>Research ops guide</small></div></div></div>'
		. '</div></div>'
		. '<div class="tdt-aid-landing tdt-aid-fade"><div class="tdt-aid-bar">' . esc_html( $a['page'] ) . '</div><div class="tdt-aid-inner"><div class="tdt-aid-row" style="width:55%;height:10px;background:var(--line)"></div><div class="tdt-aid-row" style="width:90%"></div><div class="tdt-aid-sp"><span class="tdt-aid-logo"></span><div><b>Your product</b><small>Seen by someone comparing tools right now</small></div><span class="tdt-adv-tag">Sponsored</span></div><div class="tdt-aid-row" style="width:80%"></div><div class="tdt-aid-row" style="width:65%"></div></div></div>'
		. '</div>'
		. '<div class="tdt-aid-foot"><span>' . esc_html( $a['caption'] ) . '</span><button class="tdt-aid-replay" type="button">↻ Replay</button></div>'
		. '</div>';
} );

add_action( 'wp_footer', function () {
	if ( ! tdt_adv_is_page() ) { return; }
	?>
<script id="tdt-adv-funnel-js">
(function(){
  document.querySelectorAll('.tdt-aid').forEach(function(demo){
    var Q = demo.getAttribute('data-question') || '';
    var q = demo.querySelector('.tdt-aid-qtext'), caret = demo.querySelector('.tdt-aid-caret');
    var spin = demo.querySelector('.tdt-aid-spin'), stext = demo.querySelector('.tdt-aid-stext');
    var status = demo.querySelector('.tdt-aid-status'), answer = demo.querySelector('.tdt-aid-a');
    var sources = demo.querySelector('.tdt-aid-sources'), src = demo.querySelector('.tdt-aid-src');
    var landing = demo.querySelector('.tdt-aid-landing'), items = demo.querySelectorAll('.tdt-aid-list li');
    var done = 'Read 2 sources, including <span class="site">thedesigntools.site</span>';
    var timers = [];
    function at(ms, fn){ timers.push(setTimeout(fn, ms)); }
    function show(el){ el.classList.add('is-in'); }
    function play(){
      timers.forEach(clearTimeout); timers = [];
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      demo.querySelectorAll('.tdt-aid-fade').forEach(function(e){ e.classList.remove('is-in'); });
      demo.classList.add('is-playing');
      q.textContent = ''; caret.hidden = false; spin.hidden = false;
      stext.textContent = 'Searching the web…'; src.classList.remove('is-hl');
      var t = 400;
      Q.split('').forEach(function(ch, i){ at(t + i * 38, function(){ q.textContent += ch; }); });
      t += Q.length * 38 + 500;
      at(t, function(){ caret.hidden = true; show(status); });
      at(t += 1100, function(){ stext.innerHTML = 'Reading <span class="site">thedesigntools.site</span>…'; });
      at(t += 1300, function(){ spin.hidden = true; stext.innerHTML = done; show(answer); });
      items.forEach(function(li, i){ at(t + 450 + i * 450, function(){ show(li); }); });
      at(t += 1900, function(){ show(sources); });
      at(t += 900, function(){ src.classList.add('is-hl'); });
      at(t += 900, function(){ show(landing); });
      at(t += 600, function(){ demo.classList.remove('is-playing'); });
    }
    demo.querySelector('.tdt-aid-replay').addEventListener('click', play);
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function(es){
        if (es[0].isIntersecting) { play(); io.disconnect(); }
      }, { threshold: .4 });
      io.observe(demo);
    }
  });

  /* Clicking a placement card (or "Claim a slot") should land on the form
     with that placement already chosen — before this, every card scrolled
     to a generic form and made the visitor re-find their choice in an
     8-option dropdown from memory. */
  document.querySelectorAll('[data-tdt-placement]').forEach(function(el){
    el.addEventListener('click', function(e){
      var select = document.getElementById('adv-placement');
      var target = document.getElementById('inquiry');
      if (!select || !target) { return; } // let the plain #anchor jump happen
      e.preventDefault();
      var key = el.getAttribute('data-tdt-placement');
      if (select.querySelector('option[value="' + key + '"]')) {
        select.value = key;
        select.classList.remove('tdt-adv-picked');
        void select.offsetWidth; // restart the highlight animation on repeat clicks
        select.classList.add('tdt-adv-picked');
      }
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (history.replaceState) { history.replaceState(null, '', '#inquiry'); }
    });
  });
})();
</script>
	<?php
}, 30 );
