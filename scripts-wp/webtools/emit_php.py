"""Emit the Code Snippets PHP for the three interactive tools."""
import json, re

built = {b['slug']: b for b in json.load(open('built.json'))}

META = {
    'color-wheel': {
        'title': 'Colour Wheel & Palette Generator',
        'h1': 'Colour wheel and palette generator',
        'desc': 'Build harmonious palettes on an interactive colour wheel. Harmony rules, '
                'contrast data and copy-ready CSS. Free, browser-based, no signup.',
        'lede': 'Pick a base colour, choose a harmony rule, and get a balanced palette with '
                'contrast data and copy-ready CSS. Everything runs in your browser.',
    },
    'contrast-checker': {
        'title': 'Color Contrast Checker',
        'h1': 'Colour contrast checker',
        'desc': 'Check any colour pair against WCAG AA and AAA, for normal and large text. '
                'Live ratio, pass/fail badges and suggested fixes. Free, no signup.',
        'lede': 'Enter a foreground and background colour to get the exact contrast ratio and '
                'whether it clears WCAG AA and AAA. Everything runs in your browser.',
    },
    'gradient-generator': {
        'title': 'CSS Gradient Generator',
        'h1': 'CSS gradient generator',
        'desc': 'Build linear, radial and conic CSS gradients visually and copy the code. '
                'Multiple stops, live preview, no signup.',
        'lede': 'Build a gradient visually, adjust the stops and angle, and copy production-'
                'ready CSS. Everything runs in your browser.',
    },
    'cmf-spec-generator': {
        'title': 'CMF Spec Sheet Generator',
        'h1': 'CMF spec sheet generator',
        'desc': 'Build a colour, material and finish spec sheet for manufacturing. Grain, '
                'draft angle, hardness, Ra, gloss, UL94 and UV stability per part. Free, '
                'print-ready, no signup.',
        'lede': 'Specify colour, material and finish for every part, down to draft angle, '
                'Shore hardness, surface roughness and flammability rating, then print the '
                'sheet or save it as a PDF. Everything runs in your browser.',
    },
    'invoice-generator': {
        'title': 'Invoice Generator',
        'h1': 'Invoice generator',
        'desc': 'Create and print a freelance design invoice in the browser. Line items, '
                'per-item tax, discounts and your own logo. Nothing is uploaded and no '
                'account is needed.',
        'lede': 'Fill in your details, add line items with their own tax rates, and print '
                'the invoice or save it as a PDF. Nothing is uploaded and nothing is stored '
                '— close the tab and it is gone.',
    },
}

PHP_HEAD = r'''<?php
/**
 * Interactive tools — palette generator, contrast checker, gradient generator,
 * CMF spec sheet generator, invoice generator.
 *
 * All of them run entirely client-side: no uploads, no file inputs, no network
 * calls, nothing persisted server-side. The only storage any of them touches is
 * the visitor's own localStorage (palette history), which never leaves the
 * device. That claim is load-bearing — it is stated on the tool pages, so any
 * future edit that adds a network call has to change the copy too.
 *
 * Integration notes that matter if you edit this:
 *
 *  - The first three tools were authored against this site's design tokens, so
 *    their own :root / [data-theme] blocks were stripped at build time and they
 *    inherit --font-sans, --fs-*, --accent and the rest from snippet 9.
 *  - The CMF and invoice tools were NOT. They ship their own vocabulary
 *    (--bg-sidebar, --text-white, --primary …) and, in the invoice tool's case,
 *    an --accent that would have overwritten the site's. scope_css() strips the
 *    custom properties, and *_enhance.css restates them against site tokens.
 *    Deleting one of those enhance files does not degrade the tool gracefully —
 *    it renders it unstyled.
 *  - Every selector is scoped under .tdt-app. Nothing leaks into the site.
 *  - JavaScript is emitted in wp_footer, NEVER inside shortcode output.
 *    wpautop() injects <p> and <br> into script blocks that flow through
 *    the_content and silently breaks them — this has broken this site three
 *    times before. See gotcha 1 in the handoff.
 *  - .tdt-app has a fixed height rather than min-height so the space is
 *    reserved before the JS runs. That keeps CLS near zero.
 */
if ( ! defined( 'ABSPATH' ) ) { return; }

function tdt_apps() {
	static $apps = null;
	if ( null !== $apps ) { return $apps; }
	$apps = array(
'''


def php_str(s):
    """Single-quoted PHP string, escaping only backslash and quote."""
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


parts = [PHP_HEAD]
for slug, m in META.items():
    b = built[slug]
    parts.append(f"\t\t{php_str(slug)} => array(\n")
    parts.append(f"\t\t\t'title' => {php_str(m['title'])},\n")
    parts.append(f"\t\t\t'h1'    => {php_str(m['h1'])},\n")
    parts.append(f"\t\t\t'desc'  => {php_str(m['desc'])},\n")
    parts.append(f"\t\t\t'lede'  => {php_str(m['lede'])},\n")
    for key in ('css', 'html', 'js'):
        delim = f"TDT_{slug.upper().replace('-', '_')}_{key.upper()}"
        assert delim not in b[key], f"heredoc delimiter collision in {slug}/{key}"
        parts.append(f"\t\t\t'{key}' => <<<'{delim}'\n{b[key]}\n{delim}\n,\n")
    parts.append("\t\t),\n")

parts.append(r'''	);
	return $apps;
}

/* ------------------------------------------------------------- rendering */

function tdt_app_queue( $slug = null ) {
	static $queued = array();
	if ( $slug && ! in_array( $slug, $queued, true ) ) { $queued[] = $slug; }
	return $queued;
}

add_shortcode( 'tdt_app', function ( $atts ) {
	$a    = shortcode_atts( array( 'slug' => '' ), $atts );
	$apps = tdt_apps();
	$slug = $a['slug'];
	if ( ! isset( $apps[ $slug ] ) ) { return ''; }

	tdt_app_queue( $slug );
	$app = $apps[ $slug ];

	/* Fullscreen. Requesting fullscreen on this wrapper rather than <html>
	   means the browser's own Fullscreen API does the isolation for free —
	   everything outside this element (header, footer, the copy below the
	   tool) simply isn't part of what's shown, no CSS hide-list to maintain
	   in step with the page like the print fix needed. Behaviour lives in
	   tdt_fullscreen_js() below. */
	$out = '<div class="tdt-fullscreen-root" id="tdt-fullscreen-root">';
	/* Its own row, in normal flow, above the switcher — not absolutely
	   positioned over it. The switcher wraps to a second line on some pages
	   and fits on one on others depending on viewport and how many pills it
	   holds; an absolutely-positioned corner button overlapped the last
	   pill ("Invoice generator") whenever the switcher fit on one row.
	   Confirmed live across all five tools before landing on this instead
	   of trying to special-case the overlap away. */
	$out .= '<div class="tdt-fullscreen-bar">';
	$out .= '<button type="button" class="tdt-fullscreen-toggle" id="tdt-fullscreen-toggle" aria-label="Enter fullscreen" title="Fullscreen">'
		. '<svg class="tdt-fullscreen-icon--enter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 00-2 2v3M16 3h3a2 2 0 012 2v3M8 21H5a2 2 0 01-2-2v-3M16 21h3a2 2 0 002-2v-3"/></svg>'
		. '<svg class="tdt-fullscreen-icon--exit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M9 3v3a2 2 0 01-2 2H4M15 3v3a2 2 0 002 2h3M9 21v-3a2 2 0 00-2-2H4M15 21v-3a2 2 0 012-2h3"/></svg>'
		. '</button>';
	$out .= '</div>';

	/* Tool switcher. Someone who came for the contrast checker very often wants
	   the palette generator next, and vice versa — leaving them to find the
	   footer for that is a wasted hop. Rendered here rather than in page
	   content so all three stay in sync automatically when a tool is added. */
	$nav = array(
		'color-wheel'        => array( 'Colour wheel',       '/color-palette-generator/' ),
		'contrast-checker'   => array( 'Contrast checker',   '/color-contrast-checker/' ),
		'gradient-generator' => array( 'Gradient generator', '/css-gradient-generator/' ),
		'cmf-spec-generator' => array( 'CMF spec sheet',     '/cmf-spec-sheet-generator/' ),
		'invoice-generator'  => array( 'Invoice generator',  '/invoice-generator/' ),
	);

	$out .= '<nav class="tdt-app-switch" aria-label="Free browser tools">';
	foreach ( $nav as $s => $item ) {
		$is_current = ( $s === $slug );
		$out .= sprintf(
			'<a class="tdt-app-switch__item%s" href="%s"%s>%s</a>',
			$is_current ? ' is-current' : '',
			esc_url( $item[1] ),
			$is_current ? ' aria-current="page"' : '',
			esc_html( $item[0] )
		);
	}
	$out .= '</nav>';

	/* Shared swatch tray. Empty and hidden until JS populates it — a designer
	   who picks a blue in the wheel should be able to reach for that same
	   blue in the contrast checker or the CMF sheet without retyping a hex
	   every time they cross a tool boundary. Markup lives here so it renders
	   once per page regardless of which tool is embedded; the storage,
	   rendering and click handling live in tdt_swatch_tray_js() below, and
	   each tool supplies its own small "how do I accept an incoming colour"
	   hook — this shortcode does not know or care how any given tool applies
	   one.

	   Invoice is the one tool with no colour concept at all — nothing on
	   that page reads or writes a hex value, so the tray would only ever
	   fall back to "copy to clipboard", which isn't what it's for. Skipped
	   entirely there rather than rendered empty. */
	if ( 'invoice-generator' !== $slug ) {
		$out .= '<div class="tdt-swatch-tray" id="tdt-swatch-tray" hidden>'
			. '<span class="tdt-swatch-tray__label" title="Colours are added automatically when you pick one in any tool">Recent colours</span>'
			. '<div class="tdt-swatch-tray__list" id="tdt-swatch-tray-list" role="list"></div>'
			. '<button type="button" class="tdt-swatch-tray__clear" id="tdt-swatch-tray-clear">Clear all</button>'
			. '</div>';
	}

	$out .= '<div class="tdt-app tdt-app--' . esc_attr( $slug ) . '"';
	$out .= ' data-app="' . esc_attr( $slug ) . '">';
	$out .= $app['html'];
	$out .= '</div>';

	/* A no-JS fallback keeps the page honest for crawlers and for anyone with
	   scripting off, rather than showing an empty box. */
	$out .= '<noscript><p class="tdt-app-noscript">This tool runs in your browser '
		. 'and needs JavaScript enabled. Nothing is uploaded or stored on our '
		. 'servers either way.</p></noscript>';

	$out .= '</div>'; // closes .tdt-fullscreen-root

	return $out;
} );

/* CSS goes in wp_head only on pages that actually use a tool, so the other
   473 pages carry none of this weight. */
add_action( 'wp_head', function () {
	$post = get_post();
	if ( ! $post ) { return; }
	$apps = tdt_apps();
	$used = array();
	foreach ( $apps as $slug => $app ) {
		/* Match the shortcode attribute exactly. A bare strpos( $content, $slug )
		   also matched ordinary links — the palette page links to
		   /color-contrast-checker/ in its FAQ, which contains "contrast-checker",
		   so every page shipped all three tools' CSS instead of its own. */
		if ( false !== strpos( (string) $post->post_content, 'slug="' . $slug . '"' ) ) {
			$used[] = $slug;
		}
	}
	if ( ! $used ) { return; }
	echo "<style id=\"tdt-apps-css\">\n";
	echo tdt_app_chrome_css();
	foreach ( $used as $slug ) { echo $apps[ $slug ]['css'] . "\n"; }
	echo "</style>\n";
}, 11 );

/**
 * Page chrome around the app: the tool switcher and the lede/privacy lines.
 * Kept separate from the generated per-tool CSS so it is hand-editable.
 */
function tdt_app_chrome_css() {
	return <<<'CSS'
/* Fullscreen. requestFullscreen() targets this wrapper (switcher + swatch
   tray + the tool itself), so the browser's own fullscreen isolation does
   the work of hiding site header/footer/copy — nothing here has to track
   what "everything else on the page" currently is. :fullscreen only
   matches while active; the rest is just giving the tool room to breathe
   once it owns the whole screen instead of a content column. */
/* This div is now the direct child of WordPress's own .entry-content on
   the two plain-page tools (CMF, invoice) — and WordPress's core block
   layout caps any direct child of .is-layout-constrained that isn't
   .alignwide/.alignfull at its theme's configured content width (700px
   here), via `.is-layout-constrained > :where(...){ max-width:... }`.
   :where() gives that rule zero specificity, so any ordinary class
   selector overrides its max-width outright — confirmed live: without
   this, .tdt-app's own max-width:1376px (shared_tool_layout.css) never
   got a chance to bind, because ITS parent was already capped at 700px
   regardless of what .tdt-app itself allowed. Elementor pages never had
   this wrapper in a .is-layout-constrained context to begin with, so
   this is a no-op there. */
.tdt-fullscreen-root{ position:relative; max-width:100%; }
.tdt-fullscreen-root:fullscreen{
  background:var(--paper); padding:var(--s-6); overflow:auto;
  display:flex; flex-direction:column;
}
.tdt-fullscreen-root:fullscreen .tdt-app{ max-width:1600px; margin-inline:auto; }
/* Normal flow, right-aligned, its own row above the switcher — not
   absolutely positioned over it. The switcher wraps to two lines on some
   pages and fits on one on others, and an absolutely-positioned corner
   button overlapped the last pill whenever it fit on one row. */
.tdt-fullscreen-bar{ display:flex; justify-content:flex-end; margin-bottom:var(--s-2); }
.tdt-fullscreen-toggle{
  width:36px; height:36px; padding:0; flex:0 0 auto;
  display:flex; align-items:center; justify-content:center;
  background:var(--paper); border:1px solid var(--line); border-radius:var(--r-sm);
  color:var(--ink-2); cursor:pointer;
  transition:background .15s, color .15s;
}
.tdt-fullscreen-toggle:hover{ background:var(--wash); color:var(--ink); }
.tdt-fullscreen-toggle:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }
.tdt-fullscreen-toggle svg{ width:16px; height:16px; }
/* Only while actually fullscreen does it float free of the flow, staying
   put in the corner regardless of scroll position within the fullscreened
   content. */
.tdt-fullscreen-root:fullscreen .tdt-fullscreen-toggle{ position:fixed; top:var(--s-4); right:var(--s-4); z-index:5; }
/* Removed on phones by request: the Fullscreen API is inconsistently
   supported there (older iOS Safari lacks it for arbitrary elements
   entirely — the JS feature-detect already hides it on those), and on
   the ones where it does work, the tool is already using the full
   width of the screen, so the control adds a target without adding
   room. */
@media(max-width:640px){
  .tdt-fullscreen-bar{ display:none; }
}

/* Tool switcher — same glass treatment as the site header, so it reads as
   site chrome rather than something bolted on. */
.tdt-app-switch{
  display:flex; flex-wrap:wrap; gap:var(--s-2);
  /* Container-relative, like the app itself. Measuring against 100vw put the
     switcher on a different grid to the text and counted the scrollbar. */
  width:100%;
  max-width:100%;
  margin:var(--s-6) 0 var(--s-3);
  padding:var(--s-2);
  border-radius:var(--r-xl);
  background:var(--glass-fill);
  border:1px solid var(--glass-border);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  box-shadow:inset 0 1px 0 var(--glass-hi);
}
.tdt-app-switch__item{
  flex:1 1 auto; text-align:center;
  padding:10px var(--s-4); min-height:44px;
  display:inline-flex; align-items:center; justify-content:center;
  font-size:var(--fs-sm); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-body);
  color:var(--ink-2); text-decoration:none;
  border-radius:var(--r-sm);
  transition:background .18s var(--ease-spring), color .18s var(--ease-spring);
}
.tdt-app-switch__item:hover{ background:var(--header-hover); color:var(--ink); }
.tdt-app-switch__item.is-current{
  background:var(--solid); color:var(--solid-ink);
  box-shadow:var(--shadow);
}
.tdt-app-lede{
  font-size:var(--fs-md); line-height:var(--lh-prose);
  color:var(--sub); max-width:68ch;
}
.tdt-app-privacy{
  font-size:var(--fs-sm); color:var(--faint);
  max-width:68ch; margin-top:var(--s-3);
}
.tdt-app-noscript p{ padding:var(--s-5); text-align:center; color:var(--sub); }

/* Shared swatch tray — see the shortcode comment for what this is for.
   [hidden] until JS has at least one swatch to show, so a first-time visitor
   never sees an empty bar between the switcher and the tool. */
.tdt-swatch-tray{
  display:flex; align-items:center; flex-wrap:wrap; gap:var(--s-3);
  margin:0 0 var(--s-4);
  padding:var(--s-2) var(--s-3);
  border-radius:var(--r-lg);
  background:var(--wash);
  border:1px solid var(--line);
}
.tdt-swatch-tray[hidden]{ display:none; }
.tdt-swatch-tray__label{
  font-size:var(--fs-2xs); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-caps); text-transform:uppercase;
  color:var(--faint); flex:0 0 auto;
}
.tdt-swatch-tray__list{ display:flex; flex-wrap:wrap; gap:8px; }
.tdt-swatch-tray__item{ position:relative; display:inline-flex; }
.tdt-swatch-tray__swatch{
  width:28px; height:28px; border-radius:999px; padding:0;
  border:1px solid var(--control-line); cursor:pointer;
  box-shadow:0 1px 2px rgba(23,23,23,.06);
  transition:transform .15s var(--ease-spring), border-color .15s;
}
.tdt-swatch-tray__swatch:hover{ transform:scale(1.12); border-color:var(--ink); }
.tdt-swatch-tray__swatch:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }
/* Always visible, not hover-only — a hover-only delete control is invisible
   on touch, which is exactly the "not clear or simple" complaint this is
   fixing. Small enough to stay out of the way of the swatch itself. */
.tdt-swatch-tray__remove{
  position:absolute; top:-5px; right:-5px; z-index:1;
  width:15px; height:15px; padding:0; border-radius:999px;
  background:var(--paper); border:1px solid var(--control-line);
  color:var(--faint); font-size:10px; line-height:1;
  display:flex; align-items:center; justify-content:center;
  cursor:pointer;
}
.tdt-swatch-tray__remove:hover{ background:var(--red,#B42318); border-color:var(--red,#B42318); color:#fff; }
.tdt-swatch-tray__remove:focus-visible{ outline:2px solid var(--accent); outline-offset:1px; }
.tdt-swatch-tray__clear{
  margin-left:auto; flex:0 0 auto;
  font-size:var(--fs-2xs); color:var(--faint);
  background:none; border:none; cursor:pointer;
  text-decoration:underline; text-underline-offset:2px; padding:4px;
}
.tdt-swatch-tray__clear:hover{ color:var(--ink); }

@media(max-width:900px){
  .tdt-app-switch{ margin-top:var(--s-5); }
  /* Was flex:1 1 100% — one full-width pill per row, five rows deep, ~550px
     of pure navigation before any tool content on a phone. Sizing to content
     instead lets the same wrap behaviour desktop already uses kick in here:
     2-3 pills per row instead of 1, cutting that to roughly a third. */
  .tdt-app-switch__item{ flex:0 1 auto; padding:8px var(--s-3); font-size:var(--fs-xs); }
  .tdt-swatch-tray{ padding:var(--s-2); }
}
CSS;
}

/**
 * Shared swatch tray behaviour: storage, rendering, click handling.
 * Deliberately tool-agnostic — it does not know how to apply a colour to any
 * given tool. Each tool defines its own window.tdtApplySwatch(hex); this
 * script only calls it if present, and falls back to copying the hex to the
 * clipboard for tools that have no colour concept (the invoice generator).
 */
function tdt_swatch_tray_js() {
	return <<<'JS'
(function(){
  var KEY = 'tdt-suite-swatches';
  var MAX = 10;
  var tray = document.getElementById('tdt-swatch-tray');
  var list = document.getElementById('tdt-swatch-tray-list');
  if (!tray || !list) { return; }

  function read(){
    try {
      var arr = JSON.parse(localStorage.getItem(KEY) || '[]');
      return Array.isArray(arr) ? arr.filter(function(h){ return /^#[0-9a-f]{6}$/i.test(h); }) : [];
    } catch(e){ return []; }
  }
  function write(arr){ try { localStorage.setItem(KEY, JSON.stringify(arr)); } catch(e){} }

  function render(){
    var swatches = read();
    list.innerHTML = '';
    swatches.forEach(function(hex){
      var item = document.createElement('span');
      item.className = 'tdt-swatch-tray__item';

      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'tdt-swatch-tray__swatch';
      b.style.background = hex;
      b.title = hex + ' — click to use';
      b.setAttribute('aria-label', 'Use colour ' + hex);
      b.dataset.hex = hex;
      item.appendChild(b);

      var rm = document.createElement('button');
      rm.type = 'button';
      rm.className = 'tdt-swatch-tray__remove';
      rm.title = 'Remove ' + hex;
      rm.setAttribute('aria-label', 'Remove ' + hex + ' from recent colours');
      rm.dataset.hex = hex;
      rm.textContent = '×';
      item.appendChild(rm);

      list.appendChild(item);
    });
    tray.hidden = swatches.length === 0;
  }

  /* Public entry point every tool calls after a colour is deliberately
     committed — a slider release, a confirmed hex, a stop finalised. Never
     on every drag frame/keystroke, or the tray fills with noise instead of
     favourites. */
  window.tdtAddSwatch = function(hex){
    if (!/^#[0-9a-f]{6}$/i.test(hex)) { return; }
    hex = hex.toLowerCase();
    var swatches = read().filter(function(h){ return h !== hex; });
    swatches.unshift(hex);
    if (swatches.length > MAX) { swatches.length = MAX; }
    write(swatches);
    render();
  };

  list.addEventListener('click', function(e){
    var rm = e.target.closest('.tdt-swatch-tray__remove');
    if (rm) {
      write(read().filter(function(h){ return h !== rm.dataset.hex; }));
      render();
      return;
    }
    var btn = e.target.closest('.tdt-swatch-tray__swatch');
    if (!btn) { return; }
    var hex = btn.dataset.hex;
    if (typeof window.tdtApplySwatch === 'function') {
      window.tdtApplySwatch(hex);
    } else if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(hex).catch(function(){});
    }
  });

  var clearBtn = document.getElementById('tdt-swatch-tray-clear');
  if (clearBtn) {
    clearBtn.addEventListener('click', function(){
      write([]);
      render();
    });
  }

  // A swatch added on another tool's tab shows up here without a reload.
  window.addEventListener('storage', function(e){
    if (e.key === KEY) { render(); }
  });

  render();
})();
JS;
}

/**
 * Fullscreen toggle for #tdt-fullscreen-root. Feature-detected: iOS Safari
 * (and any other browser without Fullscreen API support for arbitrary
 * elements, as opposed to just <video>) hides the button entirely rather
 * than show a control that does nothing when pressed.
 */
function tdt_fullscreen_js() {
	return <<<'JS'
(function(){
  var root = document.getElementById('tdt-fullscreen-root');
  var btn = document.getElementById('tdt-fullscreen-toggle');
  if (!root || !btn) { return; }

  var supported = !!(document.fullscreenEnabled || document.webkitFullscreenEnabled);
  if (!supported) { btn.hidden = true; return; }

  var enterIcon = btn.querySelector('.tdt-fullscreen-icon--enter');
  var exitIcon = btn.querySelector('.tdt-fullscreen-icon--exit');

  function isFullscreen(){
    return (document.fullscreenElement || document.webkitFullscreenElement) === root;
  }

  function updateUI(){
    var active = isFullscreen();
    enterIcon.hidden = active;
    exitIcon.hidden = !active;
    btn.setAttribute('aria-label', active ? 'Exit fullscreen' : 'Enter fullscreen');
    btn.title = active ? 'Exit fullscreen' : 'Fullscreen';
  }

  btn.addEventListener('click', function(){
    if (isFullscreen()) {
      if (document.exitFullscreen) { document.exitFullscreen(); }
      else if (document.webkitExitFullscreen) { document.webkitExitFullscreen(); }
      return;
    }
    /* Older Safari's webkitRequestFullscreen() returns undefined rather
       than a promise — calling .catch() unconditionally throws on it. */
    if (root.requestFullscreen) {
      var p = root.requestFullscreen();
      if (p && p.catch) { p.catch(function(){}); }
    } else if (root.webkitRequestFullscreen) {
      root.webkitRequestFullscreen();
    }
  });

  document.addEventListener('fullscreenchange', updateUI);
  document.addEventListener('webkitfullscreenchange', updateUI);
})();
JS;
}

/**
 * Per-tool working-state persistence: window.tdtSaveState/tdtLoadState/
 * tdtClearState, namespaced under one localStorage key per tool slug.
 * Deliberately minimal — no debouncing, since every call site already saves
 * on a settled 'change' event rather than per keystroke, so writes are
 * already infrequent and cheap.
 */
function tdt_persist_js() {
	return <<<'JS'
(function(){
  var PREFIX = 'tdt-state-';
  window.tdtSaveState = function(slug, obj){
    try { localStorage.setItem(PREFIX + slug, JSON.stringify(obj)); } catch(e){}
  };
  window.tdtLoadState = function(slug){
    try {
      var raw = localStorage.getItem(PREFIX + slug);
      return raw ? JSON.parse(raw) : null;
    } catch(e){ return null; }
  };
  window.tdtClearState = function(slug){
    try { localStorage.removeItem(PREFIX + slug); } catch(e){}
  };
})();
JS;
}

/* JS in wp_footer. Never in shortcode output — see the header comment.

   Order matters here and is easy to get backwards: the shared helpers
   (persistence, then the swatch tray) are echoed BEFORE the per-tool loop,
   not after. The swatch tray's own "push a colour" hooks guard themselves
   at call time — checked when the user actually acts, by which point
   everything has loaded regardless of order — so they would have tolerated
   either order. Persistence cannot: a tool's restore check has to run
   synchronously during its own init, at page load, with no later user
   action to defer to. Emitting the helper after the tool that needs it
   would mean window.tdtLoadState is undefined at the exact moment a tool
   asks whether saved state exists, and every restore would silently no-op
   — the feature would appear completely broken despite every other part of
   it being correct. */
add_action( 'wp_footer', function () {
	$queued = tdt_app_queue();
	if ( ! $queued ) { return; }
	$apps = tdt_apps();
	echo "<script id=\"tdt-persist-js\">\n" . tdt_persist_js() . "\n</script>\n";
	echo "<script id=\"tdt-swatch-tray-js\">\n" . tdt_swatch_tray_js() . "\n</script>\n";
	echo "<script id=\"tdt-fullscreen-js\">\n" . tdt_fullscreen_js() . "\n</script>\n";
	foreach ( $queued as $slug ) {
		if ( ! isset( $apps[ $slug ] ) ) { continue; }
		echo "<script id=\"tdt-app-js-" . esc_attr( $slug ) . "\">\n";
		echo $apps[ $slug ]['js'];
		echo "\n</script>\n";
	}
}, 20 );
''')

open('snippet_apps.php', 'w', encoding='utf-8').write(''.join(parts))
print("wrote snippet_apps.php:", len(''.join(parts)), "bytes")
